"""Linhas nominais dos anexos de decreto (quem consta numa tabela), sem ID funcional.

    python tools/doerj_anexos.py dados/materias-2026.jsonl -o dados/pessoal-anexos.jsonl

Entrada: JSONL de matérias (id_ioerj, data_pub, pagina, orgao, texto), como em
`tools/auditar_pessoal.py`. Só olha matérias que o leitor de pessoal marcou com
pendência de anexo (decisão coletiva, apostila, retificação).

REGRAS
- O ID funcional da pessoa da linha é guardado (decisão do usuário em 2026-10-20: exceção ao
  RNF-11, só para as tabelas do observatório, área restrita de trabalho administrativo). Nunca
  o ID de OUTRA pessoa da mesma linha (o "último ocupante"): nome e cargo não aceitam número de
  4+ dígitos, e a linha que o tiver vai para `ilegiveis`. Os arquivos ficam em `dados/`, fora do git.
- Papel da linha ("nomeado", "exonerado", "ocupante_anterior", "indeterminado") só quando o
  cabeçalho da tabela diz. O texto do decreto manda no resto, e quem decide é o revisor:
  aqui nunca se assume que quem consta de um anexo foi nomeado ou exonerado.
- A coluna ÚLTIMO OCUPANTE nunca vira linha: é quem ocupou antes, não nova exoneração.
- Linha que parece de servidor e não deu para ler inteira (nome partido, cargo desconhecido)
  vai para `ilegiveis`, e é contada. Nada some em silêncio.

Formas de tabela lidas:
  A) ID  Nome  Cargo  Símbolo            (ID primeiro)
  B) Nome  ID  Cargo  Símbolo  ...        (nome primeiro, depois o ID)
"""

from __future__ import annotations

import argparse
import collections
import hashlib
import json
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from doerj_pessoal import normalizar_id  # noqa: E402

ID = r"\d{4,9}(?:[/-]\d)?"  # 51703394/1 e também 5155323-6
SIMBOLO = r"(?:DAS|DAI|DAE|DAT|DG|FG|SS|SE|CG|SA|VP)(?:-?\d+)?|EFETIVO"
RE_ID = re.compile(rf"(?<![\d/]){ID}(?![\d/])")
RE_SIMBOLO_FIM = re.compile(rf"\b({SIMBOLO})\b")
# Início de cargo: palavra de título de cargo em comissão. Aprendida do próprio corpus
# (campo `cargo` dos candidatos), com folga. Um sobrenome nunca é uma destas palavras.
CARGOS = (
    "Assessor", "Assessora", "Assistente", "Ajudante", "Auxiliar", "Chefe", "Coordenador", "Coordenadora",
    "Diretor", "Diretora", "Gerente", "Superintendente", "Subsecretário", "Subsecretária", "Secretário",
    "Secretária", "Supervisor", "Supervisora", "Consultor", "Consultora", "Encarregado", "Presidente",
    "Procurador", "Inspetor", "Gestor", "Analista", "Técnico", "Oficial", "Ouvidor", "Corregedor",
    "Controlador", "Comandante", "Subcomandante", "Ordenador", "Vice-Presidente", "Vice",
)
RE_CARGO = re.compile(r"\b(?:" + "|".join(CARGOS) + r")\b", re.I)  # re.I: a PM publica tudo em caixa alta
RE_SEM_NOME = re.compile(rf"{ID}\s+(?:" + "|".join(CARGOS) + r")\b", re.I)
# Anexo de transferência de cargos: "51667657 (último ocupante) Maria Teste Silva Assessor DAS-6" é o CARGO VAGO, identificado por quem o ocupou
# por último. A pessoa dessa linha não é nomeada nem exonerada pelo decreto, então não vira linha; conta num balde próprio (`vagos`),
# para a cobertura não tratar como "ilegível" o que foi lido e descartado de propósito.
RE_VAGO = re.compile(rf"^\s*{ID}\s*\(\s*[úu]ltimo\s+ocupante\s*\)", re.I)
RE_ID_COLADO = re.compile(rf"(?<![\d/])({ID})(?=[A-ZÀ-Ý])")
PARTICULAS = {"de", "da", "do", "das", "dos", "e", "d'"}


def _juntar_quebras(texto: str) -> list[str]:
    """Une a linha cujo nome termina em hífen com a linha seguinte ("Figuei-" + "redo ...")."""
    saida: list[str] = []
    for linha in texto.split("\n"):
        linha = linha.rstrip()
        if saida and saida[-1].endswith("-") and linha and linha[0].islower():
            saida[-1] = saida[-1][:-1] + linha
        else:
            saida.append(linha)
    return saida


def _papel(cabecalho: str) -> str:
    h = cabecalho.upper()
    # "NOMEADOS, TRANSFERIDOS E REGRESSADOS": tabela mista, não dá para dizer o papel da linha.
    if re.search(r"TRANSFERID|REGRESS|REMOVID|LOTA[ÇC][ÃA]O", h):
        return "indeterminado"
    if re.search(r"NOMEAD|NOMEA[ÇC][ÃA]O|A SER NOMEAD", h) and not re.search(r"EXONERA", h):
        return "nomeado"
    if re.search(r"EXONERAD|EXONERA[ÇC][ÃA]O", h) and not re.search(r"NOMEA", h):
        return "exonerado"
    return "indeterminado"


def _nome_valido(nome: str) -> bool:
    """Duas palavras ou mais, em caixa de nome, sem nada que não seja nome."""
    palavras = nome.split()
    if len(palavras) < 2 or len(palavras) > 10:
        return False
    for p in palavras:
        if p.lower() in PARTICULAS:
            continue
        if not re.fullmatch(r"[A-ZÀ-Ý][A-Za-zÀ-ÿ'\-]*\.?", p):
            return False
    return not palavras[0].lower() in PARTICULAS and not palavras[-1].lower() in PARTICULAS


def ler_linha(linha: str) -> dict | None:
    """Uma linha de tabela -> {pessoa, cargo, simbolo}, ou None se não for de servidor legível.

    Cargo vazio é legítimo: "ID NOME EFETIVO" é servidor efetivo, sem cargo em comissão.
    """
    linha = RE_ID_COLADO.sub(r"\1 ", linha)  # o PDF cola o ID ao nome: "51667657ALICE"
    ids = list(RE_ID.finditer(linha))
    if not ids:
        return None
    primeiro = ids[0]
    if primeiro.start() == 0:  # forma A: ID  Nome  [Cargo]  Símbolo
        miolo = linha[primeiro.end():].strip()
        s = RE_SIMBOLO_FIM.search(miolo)
        if not s:
            return None
        antes = miolo[:s.start()].strip()
        corte = RE_CARGO.search(antes)
        nome = antes[:corte.start()].strip() if corte else antes
        cargo = antes[corte.start():].strip() if corte else ""
    else:  # forma B: Nome  ID  Cargo  Símbolo ...  (o que vem depois do símbolo não é lido)
        nome = linha[:primeiro.start()].strip()
        resto = linha[primeiro.end():].strip()
        s = RE_SIMBOLO_FIM.search(resto)
        if not s:
            return None
        antes = resto[:s.start()].strip()
        corte = RE_CARGO.search(antes)
        cargo = antes[corte.start():].strip() if corte else antes
    if not nome or not _nome_valido(nome):
        return None
    # Invariante: nome e cargo sem número de 4+ dígitos. Se sobrou algum, é o ID de outra
    # pessoa da mesma linha misturado ao texto, e gravar atribuiria o dado à pessoa errada.
    if re.search(r"\d{4,}", nome + " " + cargo):
        return None
    # O ID da pessoa da linha é o primeiro; o do "último ocupante", quando existe, vem depois.
    return {"pessoa": nome, "id_funcional": normalizar_id(primeiro.group(0)), "cargo": cargo or None,
            "simbolo": s.group(1)}


def anexos_da_materia(materia: dict) -> tuple[list[dict], int, int, int]:
    """(linhas legíveis, ilegíveis, sem nome, vagos).

    Vagos: "ID (último ocupante) Nome Cargo Símbolo", cargo vago de um anexo de transferência (ver RE_VAGO). Não é pessoa do decreto.

    Sem nome: "ID CARGO SÍMBOLO", o anexo identifica o servidor só pelo ID. Conta-se, e não
    entra como linha (sem nome, o revisor não teria o que conferir). Ilegível: parece
    servidor e não deu para ler inteiro."""
    linhas = _juntar_quebras(materia["texto"])
    saida, ilegiveis, sem_nome, vagos = [], 0, 0, 0
    anexo, papel = None, "indeterminado"
    for i, linha in enumerate(linhas):
        m = re.match(r"\s*ANEXO\s+([IVXLC]+|[ÚU]NICO|\d+)\b", linha, re.I)
        if m:
            anexo = m.group(1).upper()
            papel = _papel(" ".join(linhas[i:i + 4]))
            continue
        if anexo is None:
            continue
        tem_id = RE_ID.search(linha) and RE_SIMBOLO_FIM.search(linha)
        if not tem_id:
            continue
        if RE_VAGO.match(linha):
            vagos += 1
            continue
        lido = ler_linha(linha)
        if lido:
            # `papel_sugerido` vem só do cabeçalho; quem vale é o papel que o revisor define.
            linha_lida = {"id_ioerj": materia["id_ioerj"], "data_pub": materia["data_pub"],
                          "pagina_materia": materia.get("pagina"), "anexo": anexo, "ordem": len(saida),
                          "papel_sugerido": papel, **lido}
            base = "|".join(str(linha_lida[k]) for k in ("id_ioerj", "anexo", "ordem", "pessoa", "id_funcional"))
            linha_lida["chave"] = hashlib.sha1(base.encode("utf-8")).hexdigest()
            saida.append(linha_lida)
        elif RE_SEM_NOME.match(RE_ID_COLADO.sub(r"\1 ", linha.strip())):
            sem_nome += 1
        else:
            ilegiveis += 1
    return saida, ilegiveis, sem_nome, vagos


COLUNAS = ("chave", "id_ioerj", "data_pub", "pagina_materia", "anexo", "ordem", "pessoa",
           "id_funcional", "cargo", "simbolo")


def gravar(linhas: list[dict]) -> tuple[int, int]:
    """Grava em `pessoal_anexo_linha` (ligação pelo ambiente, como `doerj_carregar`).

    Idempotente: `ON DUPLICATE KEY UPDATE id = id` não toca linha existente. Devolve
    (novas, já existentes). O papel do anexo não é gravado aqui: é do revisor.
    """
    from doerj_carregar import ligar

    sql = (f"INSERT INTO pessoal_anexo_linha ({', '.join(COLUNAS)}) "
           f"VALUES ({', '.join(['%s'] * len(COLUNAS))}) ON DUPLICATE KEY UPDATE id = id")
    conexao = ligar()
    try:
        with conexao.cursor() as cur:
            novas = sum(cur.execute(sql, [r[k] for k in COLUNAS]) == 1 for r in linhas)
        conexao.commit()
    finally:
        conexao.close()
    return novas, len(linhas) - novas


def main() -> int:
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    from doerj_pessoal import candidatos

    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("materias", type=Path)
    p.add_argument("-o", "--saida", type=Path, default=Path("dados/pessoal-anexos.jsonl"))
    p.add_argument("--gravar", action="store_true", help="grava também no banco (DOERJ_*)")
    a = p.parse_args()
    total = collections.Counter()
    cobertura: list[dict] = []
    todas: list[dict] = []
    with a.saida.open("w", encoding="utf-8") as f:
        for linha in a.materias.open(encoding="utf-8"):
            m = json.loads(linha)
            if not any(c["pendencia"] == "anexo" for c in candidatos(m)):
                continue
            lidas, ileg, sn, vg = anexos_da_materia(m)
            cobertura.append({"id_ioerj": m["id_ioerj"], "data_pub": m["data_pub"], "lidas": len(lidas),
                              "ilegiveis": ileg, "sem_nome": sn, "vagos": vg})
            total["matérias"] += 1
            total["ilegíveis"] += ileg
            total["sem nome (só ID)"] += sn
            total["cargos vagos (último ocupante)"] += vg
            for r in lidas:
                f.write(json.dumps(r, ensure_ascii=False) + "\n")
                total["lidas"] += 1
                total["papel sugerido " + r["papel_sugerido"]] += 1
                todas.append(r)
    a.saida.with_name(a.saida.stem + "-cobertura.json").write_text(
        json.dumps(cobertura, ensure_ascii=False, indent=1), encoding="utf-8")
    print(dict(total))
    if a.gravar:
        novos, existentes = gravar(todas)
        print(f"banco: {novos} novas, {existentes} já existiam")
    return 0


if __name__ == "__main__":
    sys.exit(main())
