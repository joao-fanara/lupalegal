"""Recolhe as leis publicadas nas edições do DOERJ e monta o acervo do portal.

    python tools/doerj_leis_acervo.py coletar
    python tools/doerj_leis_acervo.py coletar --anos 2016 --trabalhadores 8
    python tools/doerj_leis_acervo.py montar
    python tools/doerj_leis_acervo.py relatorio

`coletar` relê os PDFs das edições com `doerj_extrair.py` e grava, em
`extraido-leis/`, só os atos das espécies Lei e Lei Complementar. É retomável:
edição já coletada não é lida de novo. `montar` transforma esses JSONL no
catálogo que o PHP lê. `relatorio` compara o acervo com a planilha da SEPLAG.

Por que reler os PDFs, se já existe `extraido/`? Porque essa extração foi feita
antes de `doerj_extrair.py` reconhecer LEI como ato numerado e antes de o corte
da capa respeitar a coluna do sumário: as leis de 2008 a 2019 simplesmente não
estavam lá. O conserto das duas coisas está em `doerj_extrair.py`, e este
coletor aplica a versão corrigida ao mesmo acervo de PDFs.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import os
import re
import shutil
import sys
import unicodedata
from concurrent.futures import ProcessPoolExecutor, as_completed
from datetime import date
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ / "tools"))

from doerj_extrair import extrair  # noqa: E402
from doerj_leis_relacoes import achar  # noqa: E402
from doerj_leis_dispositivos import dispositivos  # noqa: E402

PDFS = RAIZ / "dados"
SAIDA = RAIZ / "extraido-leis"
ANTIGO = RAIZ / "extraido"
CATALOGO = RAIZ / "app" / "dados" / "leis"
PILOTO = RAIZ / "app" / "dados" / "leis-piloto.json"
PLANILHA = RAIZ / "dados" / "seplag" / "leis-seplag.xlsx"
ESPECIES = ("Lei", "Lei Complementar")
MESES = ("JANEIRO", "FEVEREIRO", "MARÇO", "ABRIL", "MAIO", "JUNHO", "JULHO",
         "AGOSTO", "SETEMBRO", "OUTUBRO", "NOVEMBRO", "DEZEMBRO")

INICIO_CORPO = re.compile(
    r"(?im)^\s*(?:O\s+(?:GOVERNADOR|GOVERNADORA)\b|A\s+ASSEMBLEIA\s+LEGISLATIVA\b|O\s+PRESIDENTE\s+DA\s+ASSEMBLEIA\b)")
VETO = re.compile(r"(?im)^\s*RAZÕES\s+(?:DE|DO)\s+VETO\b")
NOTA = re.compile(r"(?im)^\s*\*?\s*Republicad[oa]\s+por ter saído[^\n]*$")


def edicoes(anos: set[int] | None = None) -> list[Path]:
    """Os PDFs das edições, em ordem; ignora as pastas que não são o Diário."""
    saida = []
    for pasta in sorted(PDFS.glob("20[0-9][0-9]")):
        if anos and int(pasta.name) not in anos:
            continue
        for pdf in sorted(pasta.glob("*/*.pdf")):
            saida.append(pdf)
    return saida


def _uma(pdf: Path) -> tuple[str, list[dict] | str]:
    """Extrai as leis de uma edição. Devolve (nome, registros) ou (nome, erro)."""
    try:
        registros = extrair(pdf)
    except Exception as erro:  # uma edição quebrada não derruba o lote
        return pdf.stem, f"{type(erro).__name__}: {erro}"
    leis = []
    for registro in registros:
        leis.extend(_leis_do_registro(registro))
    return pdf.stem, leis


def _leis_do_registro(registro: dict) -> list[dict]:
    """Separa uma matéria em leis, uma por cabeçalho.

    A Parte I publica uma lei por matéria; a Parte II publica um bloco de leis
    dentro de uma matéria só ("Atos do Poder Legislativo"), com um único `Id:`
    no fim. Sem esta separação, o extrator via a primeira lei e perdia as
    outras — e a Parte II é onde está a maior parte das leis de 2016 a 2019.
    """
    texto = registro.get("texto") or ""
    achados = list(CABECALHO_LEI.finditer(texto))
    leis = []
    for i, m in enumerate(achados):
        fim = achados[i + 1].start() if i + 1 < len(achados) else len(texto)
        trecho = texto[m.start():fim].strip()
        data_ato = _data_do_cabecalho(m.group(3), m.group(4), m.group(5), registro.get("data_pub"))
        if len(trecho) < 80 or not data_ato:
            continue
        leis.append({
            "tipo": "Lei Complementar" if m.group(1) else "Lei",
            "numero": m.group(2), "data_ato": data_ato,
            "data_pub": registro.get("data_pub"), "caderno": registro.get("caderno"),
            "sequencia": registro.get("sequencia"), "pagina": registro.get("pagina"),
            "id_ioerj": registro.get("id_ioerj"), "texto": trecho,
            "ementa": None, "cabecalho": " ".join(m.group(0).split()),
            "veto": "", "nota_republicacao": "",
        })
    return leis


def coletar(anos: set[int] | None = None, trabalhadores: int = 10, limite: int | None = None) -> dict:
    SAIDA.mkdir(exist_ok=True)
    fila = []
    puladas = 0
    for pdf in edicoes(anos):
        destino = SAIDA / f"{pdf.stem}.jsonl"
        if destino.exists():
            puladas += 1
            continue
        fila.append(pdf)
    if limite is not None:
        fila = fila[:limite]

    contagem = {"edicoes": 0, "com_lei": 0, "leis": 0, "falhas": 0, "puladas": puladas}
    falhas = []
    with ProcessPoolExecutor(max_workers=max(1, trabalhadores)) as pool:
        futuros = {pool.submit(_uma, pdf): pdf for pdf in fila}
        for i, futuro in enumerate(as_completed(futuros), 1):
            pdf = futuros[futuro]
            nome, resultado = futuro.result()
            contagem["edicoes"] += 1
            if isinstance(resultado, str):
                contagem["falhas"] += 1
                falhas.append((nome, resultado))
                continue
            if resultado:
                contagem["com_lei"] += 1
                contagem["leis"] += len(resultado)
            (SAIDA / f"{nome}.jsonl").write_text(
                "".join(json.dumps(r, ensure_ascii=False) + "\n" for r in resultado),
                encoding="utf-8")
            if i % 100 == 0:
                print(f"  {i}/{len(fila)} edições; {contagem['leis']} leis", file=sys.stderr)
    if falhas:
        (SAIDA / "_falhas.txt").write_text(
            "".join(f"{nome}\t{erro}\n" for nome, erro in falhas), encoding="utf-8")
    return contagem


def _registros() -> list[dict]:
    """As leis dos três corpora: o antigo, o novo e o piloto curado.

    O piloto entra para não perder as 16 fichas conferidas à mão (a 11.381/2026,
    por exemplo, saiu numa edição que o acervo de PDFs não tem) e para preservar
    o link da ALERJ.
    """
    registros = list(_leis_do_antigo())
    for arquivo in sorted(SAIDA.glob("*.jsonl")):
        with arquivo.open(encoding="utf-8") as linhas:
            registros.extend(json.loads(linha) for linha in linhas)
    registros.extend(_leis_do_piloto())
    return registros


def _leis_do_piloto() -> list[dict]:
    if not PILOTO.is_file():
        return []
    saida = []
    for lei in json.loads(PILOTO.read_text(encoding="utf-8")):
        data = lei.get("edicao")
        titulo = lei.get("titulo") or ""
        m = re.search(r"DE\s+(\d{1,2})\s+DE\s+([A-ZÇÃÉÊÓÁÍÚ]+)\s+DE\s+(\d{4})", titulo)
        if m and m.group(2).upper() in MESES:
            data_ato = f"{m.group(3)}-{MESES.index(m.group(2).upper()) + 1:02d}-{int(m.group(1)):02d}"
        else:
            data_ato = data
        saida.append({
            "tipo": "Lei Complementar" if lei["tipo"] == "complementar" else "Lei",
            "numero": str(lei["numero"]), "data_ato": data_ato, "data_pub": data,
            "caderno": "parte-i-poder-executivo", "sequencia": 1,
            "pagina": lei.get("pagina"), "id_ioerj": lei.get("materia"),
            "texto": lei.get("texto") or "", "ementa": lei.get("ementa"),
            "cabecalho": titulo, "veto": lei.get("veto") or "",
            "nota_republicacao": lei.get("nota_republicacao") or "",
            "pdf": lei.get("pdf"), "titulo": titulo,
        })
    return saida


CABECALHO_LEI = re.compile(
    r"(?m)^[ \t]*[*‘'\"]?[ \t]*LEI[ \t]+(?:(COMPLEMEN[A-Z]+)[ \t]+)?N[.\sº°o]*[ \t]*(\d[\d\.]*)"
    r"\s*,?\s*(?:DE\s*)?(\d{1,2})\s*(?:DE\s*)?([A-ZÇÃÉÊÓÁÍÚ]+)\s*(?:DE\s*)?(\d{2,6})\b")

MESES_DO_CABECALHO = {m: i + 1 for i, m in enumerate(MESES)}
MESES_DO_CABECALHO.update({"OUTBRO": 10, "OUTUBO": 10, "SETEMBRO": 9})


def _data_do_cabecalho(dia: str, mes_nome: str, ano: str, data_pub: str | None) -> str | None:
    """Data do cabeçalho, corrigida pelo ano/mês da publicação quando o texto erra.

    O Diário imprime "DE 28 DE NOVEMBRO DE 2177" (ano trocado), "20200",
    "DE 24 DEAGOSTO DE 2022", "14 DE OUTBRO" e "LEI Nº 9832 30 DE AGOSTO";
    sem normalizar, a lei é descartada pela conferência de ano.
    """
    mes = MESES_DO_CABECALHO.get(mes_nome.upper())
    try:
        ano_int = int(ano)
    except ValueError:
        ano_int = 0
    if data_pub:
        ano_pub = int(data_pub[:4])
        if ano_int < 1975 or ano_int > 2026 or abs(ano_int - ano_pub) > 1:
            ano_int = ano_pub
        if not mes:
            mes = int(data_pub[5:7])
    if not mes or ano_int < 1975 or ano_int > 2026:
        return None
    from datetime import date as _date
    try:
        return _date(ano_int, mes, int(dia)).isoformat()
    except ValueError:
        return None


def _leis_do_antigo() -> list[dict]:
    """Lê as leis de `extraido/` pelo cabeçalho, mesmo no meio de outra matéria.

    O reconhecedor antigo não conhecia LEI, então o cabeçalho da lei pode estar
    dentro de uma matéria maior (com a capa ou outro ato na frente). O corte vai
    do cabeçalho até o próximo cabeçalho de lei, e só vale quando o corpo da lei
    aparece perto: cabeçalho citado em caixa alta dentro de outro ato não é
    publicação.
    """
    saida = []
    for arquivo in sorted(ANTIGO.glob("*.jsonl")):
        with arquivo.open(encoding="utf-8") as linhas:
            for linha in linhas:
                registro = json.loads(linha)
                texto = registro.get("texto") or ""
                achados = list(CABECALHO_LEI.finditer(texto))
                for i, m in enumerate(achados):
                    fim = achados[i + 1].start() if i + 1 < len(achados) else len(texto)
                    trecho = texto[m.start():fim].strip()
                    if not INICIO_CORPO.search(trecho[:2500]) and "Art. 1" not in trecho[:2500]:
                        continue
                    data_ato = _data_do_cabecalho(
                        m.group(3), m.group(4), m.group(5), registro.get("data_pub"))
                    if not data_ato:
                        continue
                    saida.append({
                        "tipo": "Lei Complementar" if m.group(1) else "Lei",
                        "numero": m.group(2), "data_ato": data_ato,
                        "data_pub": registro.get("data_pub"), "caderno": registro.get("caderno"),
                        "sequencia": registro.get("sequencia"), "pagina": registro.get("pagina"),
                        "id_ioerj": registro.get("id_ioerj"), "texto": trecho,
                        "ementa": None, "cabecalho": " ".join(m.group(0).split()),
                    })
    return saida


CONTROLE = re.compile(r"[\x00-\x08\x0b\x0c\x0e-\x1f]")
RUIDO = {
    "PODER LEGISLATIVO", "PODER EXECUTIVO",
    "ATOS DO PODER LEGISLATIVO", "ATOS DO PODER EXECUTIVO",
    "DIÁRIO OFICIAL", "IMPRENSA OFICIAL",
    "[]", "[ ]", "□", "▫", "▪", "•",
}
PAGINA = re.compile(r"^P[ÁA]GINA\s+\d+$", re.IGNORECASE)


def _limpar_texto(texto: str) -> str:
    """Remove o que é do jornal, não da lei: controle de PDF, cabeçalho de
    seção e página soltos no meio do texto. Nunca reescreve palavra da lei:
    só some a linha inteira quando ela é exatamente um desses rótulos."""
    linhas = []
    for linha in texto.split("\n"):
        limpa = CONTROLE.sub("", linha).strip()
        if not limpa or limpa in RUIDO or PAGINA.match(limpa):
            continue
        linhas.append(limpa)
    return "\n".join(linhas).strip()


def _promulgacao_de_outra(texto: str, numero: int) -> bool:
    """A ficha diz uma lei, mas o texto é a promulgação de outra.

    Nas edições de 2018 a 2023 o Diário publica o ato do Presidente da
    Assembleia promulgando uma lei; quando a extração associa esse ato ao
    número da planilha, a ficha mostra o texto de outra lei. Melhor ficar sem
    texto e apontar a edição do que exibir a lei errada.
    """
    inicio = texto.lstrip()[:600]
    if not inicio.startswith("O Presidente da Assembleia"):
        return False
    m = re.search(r"promulga a Lei n[ºo°]?\s*([\d\.]+)", inicio, re.IGNORECASE)
    if not m:
        return False
    return int(re.sub(r"\D", "", m.group(1))) != numero


def _transcricao_sem_artigos(texto: str) -> bool:
    """Texto longo sem nenhum artigo é transcrição de sessão, não a lei.

    A 4.733/2019 trazia 23 mil caracteres de debate ("O Governador vetou...",
    "nobres Deputados") e nenhum artigo. Fragmento curto de preâmbulo fica,
    com o aviso "texto parcial"; transcrição longa não é texto da lei.
    """
    return len(texto) > 2000 and not dispositivos(texto)


def _normalizar(texto: str) -> str:
    """Minúsculas e sem acento, para a busca do PHP achar as duas grafias."""
    texto = unicodedata.normalize("NFKD", texto).encode("ascii", "ignore").decode().lower()
    return re.sub(r"\s+", " ", texto).strip()


def _titulo(tipo: str, numero: int, data_ato: str) -> str:
    """O título como o Diário o imprime: sem depender do cabeçalho do PDF.

    O cabeçalho extraído às vezes carrega o número da página colado ("... DE
    05 DE JANEIRO DE 201604"); o título é reconstruído do tipo, número e data.
    """
    rotulo = "LEI COMPLEMENTAR" if tipo == "complementar" else "LEI"
    n = f"{numero:,}".replace(",", ".")
    d = date.fromisoformat(data_ato)
    return f"{rotulo} Nº {n} DE {d.day:02d} DE {MESES[d.month - 1]} DE {d.year}"


def _corpo(registro: dict) -> tuple[str, str, str]:
    """(texto da lei, razões de veto, nota de republicação).

    O registro da edição pode começar com o aviso da capa ou com outro ato da
    mesma matéria. O corte começa no cabeçalho da lei e, dentro dele, em "O
    Governador" — a ficha já mostra título e ementa em cima, e repetir os dois
    no corpo só engorda a página.
    """
    texto = (registro.get("texto") or "").strip()
    cabecalho = (registro.get("cabecalho") or "").strip()
    posicao = texto.find(cabecalho) if cabecalho else -1
    if posicao > 0:
        texto = texto[posicao:]
    inicio = INICIO_CORPO.search(texto)
    corpo = texto[inicio.start():] if inicio else texto

    nota_texto = ""
    nota = NOTA.search(corpo)
    if nota:
        nota_texto = " ".join(nota.group(0).strip().lstrip("*").split())
        corpo = corpo[:nota.start()].rstrip()

    divisao = VETO.search(corpo)
    veto = corpo[divisao.start():].strip() if divisao else ""
    texto_lei = corpo[:divisao.start()].strip() if divisao else corpo.strip()
    return texto_lei, veto, nota_texto


def _ementa(registro: dict) -> str:
    ementa = " ".join((registro.get("ementa") or "").split())
    if ementa:
        return ementa
    # Sem bloco em caixa alta reconhecido, a ementa é o trecho em caixa alta
    # entre o cabeçalho e "O Governador". Se nem isso houver, fica vazia: a
    # ficha diz que a publicação não traz ementa separada.
    cabecalho = (registro.get("cabecalho") or "").strip()
    bruto = (registro.get("texto") or "")
    posicao = bruto.find(cabecalho) if cabecalho else -1
    antes = bruto[posicao + len(cabecalho):] if posicao >= 0 else bruto
    linhas = [l.strip() for l in antes.splitlines() if l.strip()]
    partes = []
    for linha in linhas:
        if FIM_DA_EMENTA.match(linha):
            break
        if linha.isupper() and len(linha) > 3:
            partes.append(linha)
    return " ".join(partes)


def _pdf(registro: dict) -> str | None:
    edicao = registro.get("data_pub") or ""
    caderno = registro.get("caderno") or ""
    if not edicao or not caderno:
        return None
    sequencia = int(registro.get("sequencia") or 1)
    nome = f"{edicao}-{caderno}" + (f"-{sequencia}" if sequencia > 1 else "")
    manifesto = PDFS / edicao[:4] / edicao[5:7] / f"{nome}.json"
    if not manifesto.is_file():
        return None
    try:
        url = json.loads(manifesto.read_text(encoding="utf-8")).get("url_pdf")
    except ValueError:
        return None
    if not url:
        return None
    return f"{url}#page={registro.get('pagina')}"


FIM_DA_EMENTA = re.compile(
    r"^\s*(O|A)\s+(GOVERNADOR|SECRET[ÁA]RI|PRESIDENTE|DIRETOR|CHEFE|MINISTR|"
    r"SUBSECRET|PROCURADOR|CONTROLADOR|CONSELHO|COMISS|ASSEMBLEIA)", re.IGNORECASE)


def _ocorrencia(registro: dict) -> dict:
    return {
        "edicao": registro.get("data_pub"),
        "pagina": registro.get("pagina"),
        "materia": registro.get("id_ioerj"),
        "pdf": registro.get("pdf") or _pdf(registro),
    }


def montar() -> dict:
    """Monta `app/dados/leis/`: índice, um arquivo de texto por lei e a busca."""
    registros = _registros()
    alerj = {}
    if PILOTO.is_file():
        for lei in json.loads(PILOTO.read_text(encoding="utf-8")):
            if lei.get("alerj"):
                alerj[(lei["tipo"], lei["numero"], lei["ano"])] = lei["alerj"]

    # 1) A mesma publicação pode chegar duas vezes — do corpus antigo e do novo
    #    —, com cortes de texto diferentes. Fica a mais completa de cada edição.
    publicacoes: dict[tuple, list[dict]] = {}
    for r in registros:
        tipo = "complementar" if r.get("tipo") == "Lei Complementar" else "ordinaria"
        bruto = re.match(r"\d[\d\.]*", str(r.get("numero") or ""))
        if not bruto:
            continue
        numero = int(bruto.group(0).replace(".", ""))
        # A data do ato é o que separa a lei publicada da lei citada em caixa
        # alta no meio de outro ato. Citação não traz "DE <data>" no cabeçalho.
        data_ato = r.get("data_ato")
        data_pub = r.get("data_pub") or data_ato
        if numero <= 0 or not data_ato:
            continue
        try:
            date.fromisoformat(data_ato)
        except ValueError:
            data_ato = data_pub if data_pub else None
            if not data_ato:
                continue
        # Lei assinada em dezembro e publicada em janeiro é normal; uma "lei de
        # 1990" publicada em 2013 é anexo ou citação, não publicação.
        if abs(int(data_ato[:4]) - int(data_pub[:4])) > 1:
            continue
        texto_lei, veto, nota = _corpo(r)
        texto_lei = _limpar_texto(texto_lei)
        veto = _limpar_texto(veto or (r.get("veto") or ""))
        nota = nota or (r.get("nota_republicacao") or "")
        if len(texto_lei) < 80 or not INICIO_CORPO.match(texto_lei):
            continue  # sem a preamble ("O GOVERNADOR...") não é a publicação
        if _promulgacao_de_outra(texto_lei, numero):
            texto_lei = ""  # a ocorrência e o PDF ficam; o texto de outra lei, não
        if _transcricao_sem_artigos(texto_lei):
            texto_lei = ""  # a ocorrência e o PDF ficam; a transcrição, não
        publicacoes.setdefault((tipo, numero, int(data_ato[:4]), data_pub), []).append({
            "tipo": tipo, "numero": numero, "ano": int(data_ato[:4]), "data_ato": data_ato,
            "titulo": r.get("titulo") or _titulo(tipo, numero, data_ato),
            "ementa": _ementa(r), "texto": texto_lei, "veto": veto,
            "nota_republicacao": nota, "relacoes": None,
            "ocorrencia": _ocorrencia(r),
            "hash": hashlib.sha256(_normalizar(texto_lei).encode("utf-8")).hexdigest()[:16],
        })

    escolhidos = []
    for itens in publicacoes.values():
        melhor = max(itens, key=lambda i: (bool(INICIO_CORPO.match(i["texto"])), len(i["texto"])))
        for outra in itens:
            for campo in ("ementa", "veto", "nota_republicacao"):
                if not melhor[campo] and outra[campo]:
                    melhor[campo] = outra[campo]
        escolhidos.append(melhor)

    # 2) Agrupa por lei (tipo, número e ano). Mesma redação em edições
    #    diferentes vira uma ficha com as ocorrências; redações diferentes
    #    ficam separadas, como manda o plano para a numeração reutilizada.
    grupos: dict[tuple, list[dict]] = {}
    for e in escolhidos:
        grupos.setdefault((e["tipo"], e["numero"], e["ano"]), []).append(e)

    leis = []
    textos = {}
    for (tipo, numero, ano), itens in sorted(grupos.items()):
        hashes = {i["hash"] for i in itens}
        if len(hashes) == 1:
            # Mesma lei, mesma redação, publicada mais de uma vez: uma ficha, com
            # as edições listadas. Fica a que tem a nota de republicação (a
            # redação corrigida); sem nota, a última.
            escolhida = max(itens, key=lambda i: (bool(i["nota_republicacao"]), i["ocorrencia"]["edicao"]))
            escolhida["ocorrencias"] = [i["ocorrencia"] for i in itens]
            entradas = [escolhida]
        else:
            # Mesma numeração com textos diferentes: são duas publicações, e o
            # plano manda preservar as duas. A mais recente fica com o id base.
            entradas = sorted(itens, key=lambda i: i["ocorrencia"]["edicao"], reverse=True)
            for e in entradas:
                e["numero_repetido"] = True
                e["ocorrencias"] = [e["ocorrencia"]]

        for i, e in enumerate(entradas):
            e["relacoes"] = achar(e["ementa"], e["texto"])
            base = f"{tipo}-{numero}-{ano}"
            identificador = base if i == 0 else f"{base}-{e['ocorrencia']['materia']}"
            if identificador in textos:
                identificador = f"{base}-{e['ocorrencia']['materia']}-{i}"
            e["id"] = identificador
            textos[identificador] = {"texto": e["texto"], "veto": e["veto"],
                                     "dispositivos": dispositivos(e["texto"])}
            entrada = {
                "id": identificador, "tipo": tipo, "numero": numero, "ano": ano,
                "data_ato": e.get("data_ato"),
                "titulo": e["titulo"], "ementa": e["ementa"],
                "edicao": e["ocorrencia"]["edicao"], "pagina": e["ocorrencia"]["pagina"],
                "materia": e["ocorrencia"]["materia"], "pdf": e["ocorrencia"]["pdf"],
                "alerj": alerj.get((tipo, numero, ano)),
                "nota_republicacao": e["nota_republicacao"],
                "tem_veto": bool(e["veto"]),
                "texto_chars": len(e["texto"]),
            }
            if e["relacoes"]:
                entrada["relacoes"] = e["relacoes"]
            if len(e["ocorrencias"]) > 1:
                entrada["ocorrencias"] = e["ocorrencias"]
            if e.get("numero_repetido"):
                entrada["numero_repetido"] = True
            leis.append(entrada)

    # 3) As leis que só a planilha da SEPLAG conhece: número, data e ementa, sem
    #    texto. O Diário eletrônico começa em 2008 e a ALERJ está inacessível;
    #    a ficha diz que é só identificação, em vez de inventar texto.
    existentes = {(l["tipo"], l["numero"], l["ano"]) for l in leis}
    por_numero = {(l["tipo"], l["numero"]): l["ano"] for l in leis}
    for tipo, numero, ano, ementa, edicao, materia in _leis_da_seplag():
        if (tipo, numero, ano) in existentes:
            continue
        # A planilha usa a data de publicação; o catálogo usa a da lei. Um ano de
        # diferença é a mesma norma, não outra.
        if (tipo, numero) in por_numero and abs(por_numero[(tipo, numero)] - ano) <= 1:
            continue
        identificador = f"{tipo}-{numero}-{ano}"
        if identificador in textos:
            continue
        existentes.add((tipo, numero, ano))
        rotulo = "LEI COMPLEMENTAR" if tipo == "complementar" else "LEI"
        leis.append({
            "id": identificador, "tipo": tipo, "numero": numero, "ano": ano,
            "titulo": rotulo + " Nº " + f"{numero:,}".replace(",", "."),
            "ementa": ementa, "data_ato": None, "edicao": edicao, "pagina": None, "materia": materia,
            "pdf": None, "alerj": None, "nota_republicacao": "", "fonte": "SEPLAG",
            "tem_veto": False, "texto_chars": 0,
        })
        textos[identificador] = {"texto": "", "veto": "", "dispositivos": []}

    leis.sort(key=lambda l: (l["ano"], l["numero"], l["id"]), reverse=True)
    por_ano: dict[int, int] = {}
    for lei in leis:
        por_ano[lei["ano"]] = por_ano.get(lei["ano"], 0) + 1

    # Um arquivo por ano, e não um por lei: a ficha lê só o ano dela (~1 MB no
    # maior), e o repositório não ganha 5 mil arquivinhos.
    destino_texto = CATALOGO / "texto"
    if destino_texto.exists():
        shutil.rmtree(destino_texto)
    destino_texto.mkdir(parents=True)
    por_ano_texto: dict[int, dict] = {}
    for lei in leis:
        por_ano_texto.setdefault(lei["ano"], {})[lei["id"]] = textos[lei["id"]]
    for ano, conteudo in por_ano_texto.items():
        (destino_texto / f"{ano}.json").write_text(
            json.dumps(conteudo, ensure_ascii=False), encoding="utf-8")

    meta = {
        "gerado_em": date.today().isoformat(),
        "fonte": "DOERJ, Parte I, edições extraídas (2008-2026)",
        "total": len(leis),
        "com_texto": sum(1 for l in leis if l["texto_chars"] > 0),
        "com_veto": sum(1 for l in leis if l["tem_veto"]),
        "com_relacoes": sum(1 for l in leis if l.get("relacoes")),
        "numero_repetido": sum(1 for l in leis if l.get("numero_repetido")),
        "por_ano": dict(sorted(por_ano.items())),
    }
    CATALOGO.mkdir(parents=True, exist_ok=True)
    (CATALOGO / "indice.json").write_text(
        json.dumps({"meta": meta, "leis": leis}, ensure_ascii=False) + "\n",
        encoding="utf-8")
    with (CATALOGO / "busca.txt").open("w", encoding="utf-8", newline="\n") as f:
        for lei in sorted(leis, key=lambda l: l["id"]):
            curto = _normalizar(lei["titulo"] + " " + lei["ementa"])
            conteudo = textos[lei["id"]]["texto"]
            f.write(lei["id"] + "\t" + curto + "\t" + _normalizar(conteudo) + "\n")
    return meta


def _data_edicao(valor):
    """Data da planilha em ISO, tolerando as grafias que ela usa.

    A planilha pública mistura "23.03.2020", "2405/2018", "03/010/2016",
    "17//05/2017", "II-17/12/75-I-26/12/75" e células convertidas para 1900.
    Ler só o formato certo deixava mais de mil leis sem ano e sem ficha.
    """
    from datetime import date as _date, datetime
    if isinstance(valor, datetime):
        valor = valor.date()
    if isinstance(valor, _date):
        return valor.isoformat() if 1975 <= valor.year <= 2026 else None
    if not isinstance(valor, str):
        return None
    s = valor.strip()
    tentativas = (
        (r"\b(\d{4})-(\d{2})-(\d{2})\b", ("ano", "mes", "dia")),
        (r"(?<!\d)(\d{1,3})[/.]+(\d{1,3})[/.]+(\d{4})\b", ("dia", "mes", "ano")),
        (r"(?<!\d)(\d{2})(\d{2})/(\d{4})\b", ("dia", "mes", "ano")),
        (r"(?<!\d)(\d{1,3})[/.]+(\d{1,3})[/.]+(\d{2})(?!\d)", ("dia", "mes", "ano2")),
    )
    for padrao, ordem in tentativas:
        m = re.search(padrao, s)
        if not m:
            continue
        valores = dict(zip(ordem, m.groups()))
        ano = int(valores.get("ano") or 0)
        if "ano2" in valores:
            yy = int(valores["ano2"])
            ano = 1900 + yy if yy >= 75 else 2000 + yy
        try:
            d = _date(ano, int(valores["mes"]), int(valores["dia"]))
        except ValueError:
            continue
        if 1975 <= d.year <= 2026:
            return d.isoformat()
    return None


def _leis_da_seplag(planilha: Path | None = None):
    """As leis da planilha oficial, com o que ela tem: número, data, ementa e ID.

    Devolve (tipo, número, ano, ementa, edição, matéria). A planilha é o
    inventário declarado do Estado e vai até 21/05/2025; o texto dessas leis
    anteriores a 2008 não existe no Diário eletrônico, e o catálogo as guarda
    como identificação, sem inventar texto.
    """
    planilha = planilha or PLANILHA
    if not planilha.is_file():
        return
    try:
        from openpyxl import load_workbook
    except ModuleNotFoundError:
        return
    wb = load_workbook(planilha, read_only=True, data_only=True)
    try:
        for tipo, aba, inicio, cnum, cdata, cid, cementa in (
            ("ordinaria", "LEIS ", 2, 0, 1, 2, 6),
            ("complementar", "LEI COMPLEMENTAR", 3, 1, 2, 3, 6),
        ):
            for linha in wb[aba].iter_rows(min_row=inicio, values_only=True):
                numero = linha[cnum]
                if type(numero) is not int or numero <= 0:
                    continue
                edicao = _data_edicao(linha[cdata])
                if not edicao:
                    continue
                ano = int(edicao[:4])
                if ano < 1975 or ano > 2026:
                    continue
                ementa = " ".join(str(linha[cementa] or "").split())
                materia = str(linha[cid] or "").strip()
                yield (tipo, numero, ano, ementa, edicao,
                       materia if re.fullmatch(r"[1-9][0-9]{5,9}", materia) else None)
    finally:
        wb.close()


def relatorio(planilha: Path | None = None) -> dict:
    """Cobertura do acervo e o que a planilha da SEPLAG tem e ele não tem."""
    planilha = planilha or PLANILHA
    dados = json.loads((CATALOGO / "indice.json").read_text(encoding="utf-8"))
    leis = dados["leis"]
    por_ano: dict[int, int] = {}
    for lei in leis:
        por_ano[lei["ano"]] = por_ano.get(lei["ano"], 0) + 1
    resultado = {
        "catalogo": len(leis),
        "com_texto": sum(1 for l in leis if l["texto_chars"] > 0),
        "por_ano": dict(sorted(por_ano.items())),
    }
    if not planilha.is_file():
        resultado["seplag"] = "planilha ausente"
        return resultado
    try:
        from openpyxl import load_workbook
    except ModuleNotFoundError:
        resultado["seplag"] = "openpyxl ausente"
        return resultado

    def ano(valor):
        if hasattr(valor, "year"):
            return valor.year
        if isinstance(valor, str):
            m = re.search(r"\b(19|20)\d{2}\b", valor)
            return int(m.group(0)) if m else None
        return None

    catalogo: dict[tuple, set] = {}
    with_texto: dict[tuple, set] = {}
    for l in leis:
        catalogo.setdefault((l["tipo"], l["numero"]), set()).add(l["ano"])
        if l["texto_chars"] > 0:
            with_texto.setdefault((l["tipo"], l["numero"]), set()).add(l["ano"])
    faltando: dict[int, list[int]] = {}
    sem_texto: dict[int, list[int]] = {}
    seplag = 0
    wb = load_workbook(planilha, read_only=True, data_only=True)
    try:
        for tipo, aba, inicio, cnum, cdata in (
            ("ordinaria", "LEIS ", 2, 0, 1),
            ("complementar", "LEI COMPLEMENTAR", 3, 1, 2),
        ):
            for linha in wb[aba].iter_rows(min_row=inicio, values_only=True):
                numero = linha[cnum]
                if type(numero) is not int or numero <= 0:
                    continue
                a = ano(linha[cdata])
                if not a or a < 1975 or a > 2026:
                    continue
                seplag += 1
                anos = catalogo.get((tipo, numero), ())
                if not any(abs(x - a) <= 1 for x in anos):
                    faltando.setdefault(a, []).append(numero)
                anos_texto = with_texto.get((tipo, numero), ())
                if not any(abs(x - a) <= 1 for x in anos_texto):
                    sem_texto.setdefault(a, []).append(numero)
    finally:
        wb.close()
    resultado["seplag"] = seplag
    resultado["faltando"] = {a: sorted(n) for a, n in sorted(faltando.items())}
    resultado["faltando_total"] = sum(len(n) for n in faltando.values())
    resultado["sem_texto"] = {a: sorted(n) for a, n in sorted(sem_texto.items())}
    resultado["sem_texto_total"] = sum(len(n) for n in sem_texto.values())
    return resultado


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("acao", choices=("coletar", "montar", "relatorio"))
    p.add_argument("--anos", help="anos separados por vírgula (padrão: todos)")
    p.add_argument("--trabalhadores", type=int, default=min(10, (os.cpu_count() or 2) - 1))
    p.add_argument("--limite", type=int)
    p.add_argument("--planilha", type=Path, default=PLANILHA)
    o = p.parse_args()

    if o.acao == "coletar":
        anos = {int(a) for a in o.anos.split(",")} if o.anos else None
        contagem = coletar(anos, o.trabalhadores, o.limite)
        print(json.dumps(contagem, ensure_ascii=False))
        return 0
    if o.acao == "relatorio":
        print(json.dumps(relatorio(o.planilha), ensure_ascii=False, indent=2))
        return 0
    print(json.dumps(montar(), ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
