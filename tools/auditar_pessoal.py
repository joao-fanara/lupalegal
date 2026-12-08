"""Auditoria de cobertura do leitor de pessoal: o que ele deixa passar.

    python tools/auditar_pessoal.py dados/materias-2026.jsonl

Entrada: um JSONL privado com uma matéria por linha (id_ioerj, data_pub, pagina,
orgao, texto), no formato que `doerj_extrair` produz. Para cada matéria que
MENCIONA nomear/exonerar em qualquer forma e NÃO gerou candidato, diz de que
tipo é a menção. Não imprime nomes: só contagens e o que é esperado ignorar.

Uma lacuna "inesperada" é menção em forma verbal que nenhuma regra de exclusão
explica. Quem roda deve olhar essas à mão e, se for decisão, ensinar o leitor.
"""

from __future__ import annotations

import collections
import json
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from doerj_pessoal import candidatos  # noqa: E402

AMPLO = re.compile(r"\b(nomea\w*|nomead\w*|exoner\w*)\b", re.I)
VERBAL = re.compile(r"\b(nomead\w*|exonerad\w*|nomear|exonerar|exonera|nomea|exonerou|nomeou|exonero)\b", re.I)

# Menções que NÃO são decisão. Cada uma é uma escolha, e está dita aqui.
IGNORADAS = {
    "negação (deixa de nomear)": re.compile(r"deixa(?:-se)?\s+de\s+nomear", re.I),
    "referência a ato anterior (nomeado pela/no, foi exonerado, exonerado em)": re.compile(
        r"nomead[oa]s?\s+(?:pela|pelo|no|em|através|com\s+validade)|foi\s+(?:exonerad|nomead)"
        r"|exonerad[oa]s?\s+(?:em|a\s+pedido|com|a\s+contar)", re.I),
    "competência/regimento (nomear e exonerar, bem como)": re.compile(r"nomear\s+e\s+exonerar", re.I),
}


def main() -> int:
    origem = Path(sys.argv[1])
    total = com_mencao = com_candidato = 0
    ignoradas = collections.Counter()
    inesperadas = []
    for linha in origem.open(encoding="utf-8"):
        m = json.loads(linha)
        total += 1
        if not AMPLO.search(m["texto"]):
            continue
        com_mencao += 1
        if candidatos(m):
            com_candidato += 1
            continue
        if not VERBAL.search(m["texto"]):
            ignoradas["só substantivo (nomeação/exoneração)"] += 1
            continue
        motivos = [k for k, rx in IGNORADAS.items() if rx.search(m["texto"])]
        if motivos:
            ignoradas[motivos[0]] += 1
        else:
            inesperadas.append(m)
    print(f"{total} matérias; {com_mencao} mencionam; {com_candidato} geraram candidato; "
          f"{com_mencao - com_candidato} sem candidato")
    for k, v in ignoradas.most_common():
        print(f"  ignorada, esperado: {v:5}  {k}")
    print(f"  INESPERADAS (forma verbal sem regra que explique): {len(inesperadas)}")
    for m in inesperadas[:30]:
        x = VERBAL.search(m["texto"])
        print(f"    {m['data_pub']} {m['id_ioerj']}: ...{re.sub(r'[ \n]+', ' ', m['texto'][max(0, x.start() - 60):x.end() + 50])}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
