"""Lê os anexos dos decretos de crédito suplementar: quanto, para quem e em quê.

    python tools/doerj_creditos.py dados/2026/09/*.pdf --saida extraido
    python tools/doerj_creditos.py --carregar          (lê extraido/creditos/)
    python tools/doerj_creditos.py --autoteste

É a Fase 8: casar cada valor com a natureza de despesa (`3190` folha, `3390`
custeio, `4490` investimento, `3350`/`4450` repasse a terceiro setor).


POR QUE PELA GEOMETRIA, E NÃO PELO TEXTO

No texto achatado, o programa de trabalho, a natureza e o valor ficam em
pedaços distantes, e casar os três por expressão regular produz número errado
com aparência de certo. Na página, eles estão na mesma altura: uma linha do
anexo é o programa de trabalho (`40430.12.364.0442.2258`, cujos cinco primeiros
algarismos são a unidade orçamentária), a esfera (F ou S), a natureza
(`4490.00`), a fonte (`1.500.148`) e o valor, que às vezes desce meia linha.

Há duas colunas de valor, acréscimo e redução. Qual é qual sai da própria
linha TOTAL, que fecha cada anexo com a soma de cada coluna: o valor de cada
linha vai para a coluna do total mais próxima na horizontal.


A PROVA QUE NÃO DEIXA NÚMERO ERRADO PASSAR

A soma das linhas tem de bater, ao centavo, com o TOTAL que o próprio Diário
imprime. Anexo que não bate é gravado como não verificado e não entra em
nenhuma conta. Ao ligar o anexo ao decreto, o total ainda tem de aparecer por
extenso no texto do decreto ("no valor global de R$ 39.520.248,18").


O QUE NÃO LÊ

Anexo publicado como imagem, como em 2019 e em parte de 2020: exigiria OCR, e
OCR em tabela de números troca dígito. Esses decretos ficam sem linhas, e o
portal diz isso em vez de mostrar zero.
"""

from __future__ import annotations

import argparse
import json
import os
import re
import sys
from decimal import Decimal
from pathlib import Path

PROGRAMA = re.compile(r"^\d{5}\.\d{2}\.\d{3}\.\d{4}\.\d{4}$")
NATUREZA = re.compile(r"^\d{4}\.\d{2}$")
# Até 2023 a fonte é um código de três dígitos ("104"); depois, "1.500.100".
FONTE = re.compile(r"^(?:\d\.\d{3}\.\d{3}|\d{3})$")
# Até abril/2026 o anexo escreve "1.234,56"; a partir de maio, em parte dos decretos, "1,234.56". A fonte ("2.759.245") não casa: falta o
# separador seguido de dois dígitos no fim.
VALOR = re.compile(r"^\d{1,3}(?:[.,]\d{3})*[.,]\d{2}$")

# Tolerâncias medidas nas edições de 2024 a 2026, em pontos de PDF.
MESMA_LINHA = 4      # palavras da mesma linha do anexo
VALOR_ABAIXO = 16    # o valor às vezes desce meia linha


def reais(texto: str) -> Decimal:
    """Vale para "3.600.000,00" e para "3,600,000.00": os dois últimos algarismos são sempre os centavos."""
    return Decimal(re.sub(r"\D", "", texto)) / 100


def brl(v: Decimal) -> str:
    """39520248.18 vira '39.520.248,18', como o Diário escreve."""
    inteiro, centavos = f"{v:.2f}".split(".")
    return f"{int(inteiro):,}".replace(",", ".") + "," + centavos


def anexos(paginas: list[list[tuple]]) -> list[dict]:
    """Agrupa as palavras das páginas em anexos, cada um fechado por um TOTAL.

    `paginas` é, por página, a lista de palavras do PyMuPDF:
    (x0, y0, x1, y1, texto, ...). Devolve um dict por anexo, com as linhas, os
    totais impressos e se a soma bateu.
    """
    saida: list[dict] = []
    linhas: list[dict] = []
    for num, palavras in enumerate(paginas, 1):
        palavras = sorted(palavras, key=lambda w: (w[1], w[0]))
        usados: set[int] = set()
        for i, w in enumerate(palavras):
            if PROGRAMA.match(w[4]):
                vizinhas = [v for v in palavras if abs(v[1] - w[1]) < MESMA_LINHA]
                natureza = next((v[4] for v in vizinhas if NATUREZA.match(v[4])), None)
                if not natureza:
                    continue
                valor = next(
                    (j for j, v in enumerate(palavras)
                     if j not in usados and VALOR.match(v[4]) and v[0] > w[2]
                     and -MESMA_LINHA < v[1] - w[1] < VALOR_ABAIXO),
                    None,
                )
                if valor is None:
                    continue
                usados.add(valor)
                v = palavras[valor]
                linhas.append({
                    "pagina": num,
                    "programa": w[4],
                    "uo": w[4][:5],
                    "esfera": next((x[4] for x in vizinhas if x[4] in ("F", "S", "I")), None),
                    "natureza": natureza[:4],
                    "fonte": next((x[4] for x in vizinhas if FONTE.match(x[4])), None),
                    "valor": reais(v[4]),
                    "leitura": "ocr" if len(v) > 5 and v[5] == "ocr" else "texto",
                    "_x": (v[0] + v[2]) / 2,
                })
            elif (FONTE.match(w[4]) and linhas and linhas[-1]["fonte"] == w[4]
                  and not any(PROGRAMA.match(v[4]) and abs(v[1] - w[1]) < MESMA_LINHA for v in palavras)):
                # Linha de redução sem programa: só a fonte e o valor, à direita.
                # Herda programa e natureza da linha anterior, e só se a fonte
                # for a mesma; a soma contra o TOTAL impresso é a prova.
                valor = next(
                    (j for j, v in enumerate(palavras)
                     if j not in usados and VALOR.match(v[4]) and v[0] > w[2]
                     and -MESMA_LINHA < v[1] - w[1] < VALOR_ABAIXO),
                    None,
                )
                if valor is None:
                    continue
                usados.add(valor)
                v = palavras[valor]
                linhas.append({**{k: x for k, x in linhas[-1].items() if k != "_x"},
                               "pagina": num, "valor": reais(v[4]), "_x": (v[0] + v[2]) / 2,
                               "leitura": "ocr" if len(v) > 5 and v[5] == "ocr" else "texto"})
            elif w[4] == "TOTAL" and linhas:
                totais = sorted(
                    (v for v in palavras
                     if abs(v[1] - w[1]) < MESMA_LINHA and VALOR.match(v[4]) and v[0] > w[2]),
                    key=lambda v: v[0],
                )
                if not totais:
                    continue
                saida.append(fechar(linhas, totais, num))
                linhas = []
    return saida


def fechar(linhas: list[dict], totais: list[tuple], pagina: int) -> dict:
    colunas = [(t[0] + t[2]) / 2 for t in totais]
    somas = [Decimal(0)] * len(colunas)
    for ln in linhas:
        x = ln.pop("_x")
        c = min(range(len(colunas)), key=lambda k: abs(colunas[k] - x))
        ln["sentido"] = "acrescimo" if c == 0 else "reducao"
        somas[c] += ln["valor"]
    impressos = [reais(t[4]) for t in totais]
    if somas != impressos and len(impressos) == 2:
        _troca_paginas(linhas, impressos)
    _repara_ocr(linhas, impressos)
    acr = sum((l["valor"] for l in linhas if l["sentido"] == "acrescimo"), Decimal(0))
    red = sum((l["valor"] for l in linhas if l["sentido"] == "reducao"), Decimal(0))
    return {
        "pagina_total": pagina,
        "total_acrescimo": impressos[0],
        "total_reducao": impressos[1] if len(impressos) > 1 else None,
        "verificado": [acr, red][: len(impressos)] == impressos,
        "linhas": linhas,
    }


# Dígitos que o OCR troca um pelo outro nas figuras do Diário (medido em 10/09/2026: 96 lido como 98).
CONFUSAO_OCR = {"0": "89", "1": "7", "2": "7", "3": "8", "5": "6", "6": "58", "7": "12", "8": "0369", "9": "8"}


def _repara_ocr(linhas: list[dict], impressos: list[Decimal]) -> None:
    """Se o anexo tem linha lida por OCR e a soma não fecha, tenta trocar UM dígito de UM valor lido por OCR por um dígito parecido.

    Só aceita se exatamente uma troca fecha os dois totais impressos ao centavo; com zero ou mais de uma, não mexe em nada, e o anexo
    segue "não verificado". A linha corrigida fica marcada `leitura = "ocr_corrigida"`.
    """
    if len(impressos) != 2:
        return

    def somas() -> list[Decimal]:
        a = sum((l["valor"] for l in linhas if l["sentido"] == "acrescimo"), Decimal(0))
        r = sum((l["valor"] for l in linhas if l["sentido"] == "reducao"), Decimal(0))
        return [a, r]

    if somas() == impressos or not any(l.get("leitura") == "ocr" for l in linhas):
        return
    solucoes = []
    for i, ln in enumerate(linhas):
        if ln.get("leitura") != "ocr":
            continue
        texto = f"{ln['valor']:.2f}".replace(".", "")
        for j, d in enumerate(texto):
            for novo in CONFUSAO_OCR.get(d, ""):
                candidato = Decimal(texto[:j] + novo + texto[j + 1:]) / 100
                antigo, ln["valor"] = ln["valor"], candidato
                if somas() == impressos:
                    solucoes.append((i, candidato))
                ln["valor"] = antigo
    if len(solucoes) == 1:
        i, valor = solucoes[0]
        linhas[i]["valor"] = valor
        linhas[i]["leitura"] = "ocr_corrigida"


def _troca_paginas(linhas: list[dict], impressos: list[Decimal]) -> None:
    """Há anexo em que a coluna de acréscimo muda de lugar de uma página para outra (decreto 50.316, 01/06/2026: numa página os
    acréscimos ficam em x≈690, onde nas outras fica a redução). Tenta trocar o sentido de páginas inteiras e só aceita se UMA única
    combinação (a menos do espelho) fecha os dois totais ao centavo; com mais de uma, não mexe."""
    paginas = sorted({ln["pagina"] for ln in linhas})
    if len(paginas) > 10:
        return
    achadas = []
    for mascara in range(1, 1 << len(paginas)):
        troca = {p for i, p in enumerate(paginas) if mascara >> i & 1}
        acr = red = Decimal(0)
        for ln in linhas:
            acrescimo = (ln["sentido"] == "acrescimo") != (ln["pagina"] in troca)
            if acrescimo:
                acr += ln["valor"]
            else:
                red += ln["valor"]
        if [acr, red] == impressos:
            achadas.append(troca)
    # Os totais impressos são iguais, então toda solução tem a complementar (trocar todas as outras páginas dá o mesmo resultado
    # espelhado). Vale uma classe só, e dentro dela a troca que mexe em menos linhas.
    todas = set(paginas)
    classes = {frozenset(min(t, todas - t, key=lambda x: sum(ln["pagina"] in x for ln in linhas))) for t in achadas}
    if len(classes) == 1:
        escolhida = next(iter(classes))
        for ln in linhas:
            if ln["pagina"] in escolhida:
                ln["sentido"] = "reducao" if ln["sentido"] == "acrescimo" else "acrescimo"


def decreto_do_anexo(anexo: dict, materias: list[dict]) -> dict | None:
    """A matéria cujo texto declara o total do anexo. Sem ela, o anexo fica solto."""
    alvo = "R$ " + brl(anexo["total_acrescimo"])
    for m in materias:
        texto = m.get("texto") or ""
        i = texto.find(alvo)
        if i >= 0:
            trecho = texto[max(0, i - 400):i].lower()
            tipo = ("modalidade" if "modalidade" in trecho.split("crédito")[-1]
                    else "credito" if "crédito" in trecho else "outro")
            return {"id_ioerj": m["id_ioerj"], "tipo": tipo}
    return None


def palavras_da_pagina(pagina) -> list[tuple]:
    """As palavras da página, como `get_text("words")`, decodificando fonte sem mapa.

    Nas edições de 2019 a 2023, o anexo vem em fonte `Identity-H` sem tabela de
    Unicode: o PDF guarda o número do glifo, e no Arial o glifo de cada caractere
    ASCII é o código menos 29 ("A" vira "$", "0" vira o caractere de controle
    0x13, espaço vira 0x03). O `get_text("words")` joga os dígitos fora, por
    serem controle. Aqui as palavras saem dos caracteres um a um, e o trecho
    que tem essa cara é decodificado somando 29. Acentos não se recuperam, e não
    precisam: o anexo é lido por números, pontos, vírgulas, F/S e a palavra TOTAL.
    """
    blocos = pagina.get_text("rawdict")["blocks"]
    # Uma fonte é "sem mapa" quando algum trecho dela tem os glifos dos dígitos
    # (0x13 a 0x1c) no lugar dos algarismos; vale para todos os trechos dela.
    sem_mapa = {
        span["font"]
        for b in blocos for ln in b.get("lines", []) for span in ln["spans"]
        if any(0x13 <= ord(c["c"]) <= 0x1C for c in span["chars"])
    }
    saida = []
    for bloco in blocos:
        for linha in bloco.get("lines", []):
            for span in linha["spans"]:
                codificado = span["font"] in sem_mapa
                atual, x0, y0, x1, y1 = "", 0.0, 0.0, 0.0, 0.0
                for c in span["chars"] + [{"c": None, "bbox": (0, 0, 0, 0)}]:
                    ch = c["c"]
                    if ch is not None and codificado and 3 <= ord(ch) <= 97:
                        ch = chr(ord(ch) + 29)
                    if ch is None or ch == " " or ch == " " or (not codificado and ch.isspace()):
                        if atual:
                            saida.append((x0, y0, x1, y1, atual))
                        atual = ""
                        continue
                    b = c["bbox"]
                    if not atual:
                        x0, y0, x1, y1 = b
                    else:
                        x0, y0, x1, y1 = min(x0, b[0]), min(y0, b[1]), max(x1, b[2]), max(y1, b[3])
                    atual += ch
    return saida


def palavras_com_ocr(pagina) -> list[tuple]:
    """As palavras do texto e, se a página tem figura larga sem programa em texto, as do OCR (`doerj_creditos_ocr`; sem o motor, só o texto)."""
    palavras = palavras_da_pagina(pagina)
    try:
        from doerj_creditos_ocr import palavras_de_imagem
    except ImportError:
        return palavras
    return palavras + palavras_de_imagem(pagina, ja_tem_programa=any(PROGRAMA.match(w[4]) for w in palavras))


def extrair(pdf: Path, pasta: Path, ocr: bool = False) -> Path:
    import fitz
    doc = fitz.open(pdf)
    achados = anexos([(palavras_com_ocr if ocr else palavras_da_pagina)(p) for p in doc])
    jsonl = pasta / (pdf.stem + ".jsonl")
    materias = []
    if jsonl.exists():
        materias = [json.loads(x) for x in jsonl.read_text(encoding="utf-8").split("\n") if x.strip()]
    destino = pasta / "creditos" / (pdf.stem + ".jsonl")
    destino.parent.mkdir(parents=True, exist_ok=True)
    with destino.open("w", encoding="utf-8", newline="\n") as f:
        for n, a in enumerate(achados, 1):
            a["ordem"] = n
            a["decreto"] = decreto_do_anexo(a, materias)
            f.write(json.dumps(a, ensure_ascii=False, default=str) + "\n")
    ok = sum(a["verificado"] and a["decreto"] is not None for a in achados)
    print(f"{pdf.name}: {len(achados)} anexo(s), {ok} verificado(s) e ligado(s)")
    return destino


def carregar(arquivos: list[Path]) -> int:
    sys.path.insert(0, str(Path(__file__).parent))
    from doerj_prazos import ligar
    from doerj_extrair import dados_do_nome
    c = ligar()
    gravadas = anexos_ok = 0
    with c.cursor() as cur:
        for arq in arquivos:
            data_pub, caderno, sequencia = dados_do_nome(Path(arq.name.replace(".jsonl", ".pdf")))
            cur.execute("SELECT id FROM edicoes WHERE data_pub=%s AND caderno_slug=%s AND sequencia=%s",
                        (data_pub, caderno, sequencia))
            edicao = cur.fetchone()
            if not edicao:
                continue
            # Recalcula a edição inteira: a leitura melhora e a linha antiga não pode ficar.
            cur.execute("DELETE FROM credito_linha WHERE edicao_id=%s", (edicao[0],))
            cur.execute("DELETE FROM credito_anexo WHERE edicao_id=%s", (edicao[0],))
            for x in arq.read_text(encoding="utf-8").split("\n"):
                if not x.strip():
                    continue
                a = json.loads(x)
                ato = None
                # Primeiro pelo valor declarado do decreto de crédito da mesma edição (`credito_decreto`): a busca pelo texto
                # falha quando o "R$" vem com outro espaçamento (50.379, 14/07/2026) e acerta a matéria vizinha quando o
                # decreto sai partido em duas (50.072, 02/02/2026).
                cur.execute("SELECT d.ato_id FROM credito_decreto d JOIN atos t ON t.id = d.ato_id"
                            " WHERE t.edicao_id=%s AND ABS(d.valor_declarado - %s) < 0.005",
                            (edicao[0], a["total_acrescimo"]))
                pelo_valor = [r[0] for r in cur.fetchall()]
                if len(pelo_valor) == 1:
                    ato = pelo_valor[0]
                    a["decreto"] = {**(a["decreto"] or {}), "tipo": "credito"}
                elif a["decreto"]:
                    cur.execute("SELECT id FROM atos WHERE edicao_id=%s AND id_ioerj=%s",
                                (edicao[0], a["decreto"]["id_ioerj"]))
                    ato = (cur.fetchone() or [None])[0]
                ok = bool(a["verificado"] and ato)
                anexos_ok += ok
                # O total impresso fica guardado: é a metade da conta que a página do decreto mostra (declarado × impresso × lido).
                cur.execute(
                    "INSERT INTO credito_anexo (edicao_id, anexo, ato_id, tipo, pagina_total, total_acrescimo, total_reducao, verificado)"
                    " VALUES (%s,%s,%s,%s,%s,%s,%s,%s)",
                    (edicao[0], a["ordem"], ato, (a["decreto"] or {}).get("tipo", "outro"), a["pagina_total"],
                     a["total_acrescimo"], a["total_reducao"], int(bool(a["verificado"]))),
                )
                for ln in a["linhas"]:
                    cur.execute(
                        "INSERT INTO credito_linha (edicao_id, ato_id, anexo, tipo, verificado,"
                        " pagina, programa, uo, esfera, natureza, fonte, sentido, valor, leitura)"
                        " VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)",
                        (edicao[0], ato, a["ordem"], (a["decreto"] or {}).get("tipo", "outro"), ok,
                         ln["pagina"], ln["programa"], ln["uo"], ln["esfera"], ln["natureza"],
                         ln["fonte"], ln["sentido"], ln["valor"], ln.get("leitura", "texto")),
                    )
                    gravadas += 1
    c.commit()
    c.close()
    print(f"{gravadas} linhas de crédito gravadas; {anexos_ok} anexos verificados e ligados a decreto")
    return 0


def autoteste() -> int:
    assert brl(Decimal("39520248.18")) == "39.520.248,18"
    assert brl(Decimal("568.09")) == "568,09"
    assert reais("3.600.000,00") == Decimal("3600000.00")

    # Duas linhas do anexo de 10/09/2026, com o valor de uma descendo meia
    # linha, e o TOTAL com as duas colunas. Coordenadas medidas no PDF.
    pagina = [
        (123, 100, 230, 108, "40430.12.364.0442.2258"), (284, 100, 290, 108, "F"),
        (349, 100, 380, 108, "4490.00"), (494, 100, 530, 108, "1.500.148"),
        (601, 101, 640, 109, "2.090,55"),
        (123, 140, 230, 148, "40430.12.364.0442.2258"), (284, 140, 290, 148, "F"),
        (349, 140, 380, 148, "3390.00"), (494, 140, 530, 148, "1.500.148"),
        (718, 149, 757, 157, "2.090,55"),
        # Texto do corpo com número parecido não é linha: falta a natureza.
        (123, 170, 230, 178, "99999.99.999.9999.9999"), (601, 170, 640, 178, "1,00"),
        (67, 200, 95, 208, "TOTAL"), (589, 200, 640, 208, "2.090,55"),
        (695, 200, 757, 208, "2.090,55"),
    ]
    a = anexos([pagina])
    assert len(a) == 1 and a[0]["verificado"], a
    l1, l2 = a[0]["linhas"]
    assert (l1["uo"], l1["natureza"], l1["sentido"], l1["esfera"]) == ("40430", "4490", "acrescimo", "F")
    assert (l2["natureza"], l2["sentido"]) == ("3390", "reducao"), l2

    # Soma que não bate com o TOTAL impresso: o anexo sai marcado, não some.
    torto = [w if w[4] != "2.090,55" or w[0] != 601 else (601, 101, 640, 109, "2.090,56") for w in pagina]
    a = anexos([torto])
    assert len(a) == 1 and not a[0]["verificado"], a

    # Linha de redução sem programa (só fonte e valor, como em 17/09/2026): herda
    # a linha anterior se a fonte for a mesma; com fonte diferente, não entra e
    # o anexo sai não verificado.
    orfa = [
        (123, 100, 230, 108, "31010.26.453.0510.4906"), (284, 100, 290, 108, "F"),
        (349, 100, 380, 108, "3390.00"), (490, 100, 530, 108, "1.702.212"),
        (581, 101, 640, 109, "6.000.000,00"),
        (490, 140, 530, 148, "1.702.212"), (697, 141, 757, 149, "6.000.000,00"),
        (67, 200, 95, 208, "TOTAL"), (589, 200, 640, 208, "6.000.000,00"),
        (695, 200, 757, 208, "6.000.000,00"),
    ]
    a = anexos([orfa])
    assert len(a) == 1 and a[0]["verificado"], a
    assert [l["sentido"] for l in a[0]["linhas"]] == ["acrescimo", "reducao"]
    assert a[0]["linhas"][1]["natureza"] == "3390"
    outra = [w if w[1] != 140 or w[4] != "1.702.212" else (490, 140, 530, 148, "1.501.101") for w in orfa]
    assert not anexos([outra])[0]["verificado"]

    # Acréscimo que muda de coluna numa página (50.316): a página 2 tem o valor onde nas outras fica a redução; só uma troca de página fecha.
    def lin(pg, x, v, prog="40430.12.364.0442.2258", y=100):
        return [(123, y, 230, y + 8, prog), (284, y, 290, y + 8, "F"), (349, y, 380, y + 8, "3390.00"), (494, y, 530, y + 8, "1.500.148"),
                (x, y + 1, x + 40, y + 9, v)]
    pag1 = lin(1, 700, "50,00", y=100) + lin(1, 590, "30,00", y=140)          # redução 50 (direita), acréscimo 30 (esquerda)
    pag2 = lin(2, 690, "20,00", y=100)                                         # acréscimo 20, mas desenhado à direita
    pag3 = [(67, 200, 95, 208, "TOTAL"), (560, 200, 600, 208, "50,00"), (668, 200, 710, 208, "50,00")]
    a = anexos([pag1, pag2, pag3])
    assert len(a) == 1 and a[0]["verificado"], a
    assert [l["sentido"] for l in a[0]["linhas"]] == ["reducao", "acrescimo", "acrescimo"], a[0]["linhas"]
    # Mesma conta, mas o total impresso não fecha de jeito nenhum: nada é trocado.
    pag3b = [(67, 200, 95, 208, "TOTAL"), (560, 200, 600, 208, "51,00"), (668, 200, 710, 208, "50,00")]
    a = anexos([pag1, pag2, pag3b])
    assert not a[0]["verificado"] and [l["sentido"] for l in a[0]["linhas"]] == ["reducao", "acrescimo", "reducao"], a[0]["linhas"]

    # Valor lido por OCR com um dígito trocado (96 lido como 98): só uma troca de dígito parecido fecha os dois totais, então é aceita e marcada.
    ocr_pag = [(123, 100, 230, 108, "40430.12.364.0442.2258"), (284, 100, 290, 108, "F"), (349, 100, 380, 108, "3390.00"), (494, 100, 530, 108, "1.500.100"),
               (581, 101, 640, 109, "856.438,96"),
               (123, 140, 230, 148, "40430.12.364.0442.2258"), (284, 140, 290, 148, "F"), (349, 140, 380, 148, "4490.00"), (494, 140, 530, 148, "1.500.100"),
               (697, 141, 757, 149, "856.438,98", "ocr"),
               (67, 200, 95, 208, "TOTAL"), (560, 200, 640, 208, "856.438,96"), (668, 200, 757, 208, "856.438,96")]
    a = anexos([ocr_pag])
    assert a[0]["verificado"] and a[0]["linhas"][1]["valor"] == Decimal("856438.96") and a[0]["linhas"][1]["leitura"] == "ocr_corrigida", a[0]
    # Sem figura lida por OCR, a mesma diferença NÃO é "corrigida": o texto é a verdade e a soma que não fecha continua não fechando.
    texto_pag = [w[:5] for w in ocr_pag]
    a = anexos([texto_pag])
    assert not a[0]["verificado"] and a[0]["linhas"][1]["valor"] == Decimal("856438.98"), a[0]
    # Erro grande demais para um dígito: nada é mexido.
    longe = [w if w[4] != "856.438,98" else (697, 141, 757, 149, "100,00", "ocr") for w in ocr_pag]
    a = anexos([longe])
    assert not a[0]["verificado"] and a[0]["linhas"][1]["leitura"] == "ocr", a[0]

    # O decreto é o que declara o total por extenso.
    anexo = {"total_acrescimo": Decimal("39520248.18")}
    mats = [{"id_ioerj": "1", "texto": "Nomeia fulano."},
            {"id_ioerj": "2762611", "texto": "Fica aberto crédito suplementar aos Orçamentos,"
             " no valor global de R$ 39.520.248,18 (trinta e nove milhões...)"}]
    assert decreto_do_anexo(anexo, mats) == {"id_ioerj": "2762611", "tipo": "credito"}
    mats[1]["texto"] = ("Art. 3º - Ficam alteradas as modalidades de aplicação de Entidades,"
                        " no valor global de R$ 39.520.248,18")
    assert decreto_do_anexo(anexo, mats)["tipo"] == "modalidade"
    assert decreto_do_anexo({"total_acrescimo": Decimal("1.00")}, mats) is None

    # Formato americano (maio/2026): 7,128,000.00 vale o mesmo que 7.128.000,00.
    assert reais("7,128,000.00") == Decimal("7128000.00") and reais("2.090,55") == Decimal("2090.55") and reais("1,00") == Decimal("1.00")
    assert VALOR.match("187,871,282.31") and not VALOR.match("2.759.245") and not VALOR.match("1.500.100")

    print("autoteste: tudo certo")
    return 0


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("arquivos", nargs="*", type=Path)
    p.add_argument("--saida", type=Path, default=Path("extraido"))
    p.add_argument("--carregar", action="store_true")
    p.add_argument("--ocr", action="store_true", help="faz OCR das figuras largas sem texto de programa (precisa de rapidocr-onnxruntime)")
    p.add_argument("--autoteste", action="store_true")
    a = p.parse_args()
    if a.autoteste:
        return autoteste()
    if a.carregar:
        # Sem arquivos, a pasta inteira: 2.500 caminhos passam do limite de
        # linha de comando do Windows.
        return carregar(a.arquivos or sorted((a.saida / "creditos").glob("*.jsonl")))
    for pdf in a.arquivos:
        extrair(pdf, a.saida, a.ocr)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
