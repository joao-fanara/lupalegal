"""Trava das listas: o nome continua inteiro, achável pela busca, e com a pessoa certa. Só leitura, só contagens.

Compara a imagem de antes do lote (`doerj_lote.py guardar`) com o banco, por dia e por tipo de lista (o que vem
depois do nome: CPF, nota ou texto). Soma-se às conferências do mês; não substitui nenhuma. Reprova quando:

- sequência: mais de 0,5% dos nomes que o LIKE do site achava deixaram de ser achados;
- cobertura: mais de 0,5% deles não estão no dia nem com outro espaço ou quebra de linha;
- associação: apareceram mais linhas com duas inscrições seguidas de nome.

Tipo com menos de 50 nomes aceita um nome perdido. Reprovação pede leitura humana: o texto antigo às vezes colava o
sobrenome cortado na coluna vizinha, e esse "nome" some com razão (15/12/2022). Não há exceção automática.
Limites fixados em 24/12/2026, antes da medida.

    python tools/doerj_conferir_listas.py --desde 2023-01-01 --ate 2023-01-31 --pasta <pasta dos lotes>
"""
from __future__ import annotations

import argparse
import re
import sys
from collections import defaultdict
from datetime import date
from pathlib import Path

LINHA = re.compile(r"(?<!\S)(\d{5,})\s+((?:[^\W\d_][^\W\d_'´.]*[ \n]+){2,8}?)(?=(\*\*\*|\d|-\s)|$)", re.M)
DUAS_PESSOAS = re.compile(r"(?<!\S)\d{6,}[ ]+(?:[^\W\d_]+[ ]+){0,8}\d{6,}[ ]+[^\W\d_]+[ ]+[^\W\d_]+")


def pares(texto: str):
    """(tipo, nome) de cada linha de lista: número, três ou mais palavras e o que vem depois."""
    for m in LINHA.finditer(texto.lower()):
        nome = " ".join(m[2].split())
        if nome.count(" ") >= 2:
            yield ("CPF" if m[3] == "***" else "nota" if m[3] else "texto"), nome


def indice(textos: list[str]) -> tuple[str, str, set]:
    """O texto do dia, ele com espaço único, e as trincas de palavras: peneira barata antes do LIKE."""
    cru = "\n@\n".join(textos).lower()
    liso = re.sub(r"\s+", " ", cru)
    w = liso.split(" ")
    return cru, liso, set(zip(w, w[1:], w[2:]))


def avaliar(antes: dict[str, list[str]], agora: dict[str, list[str]]) -> tuple[list[tuple], list[tuple]]:
    """Recebe {dia: textos}. Devolve as contagens e as reprovações."""
    contagens, reprovas = [], []
    for dia, velhos in sorted(antes.items()):
        nomes = defaultdict(set)
        for t in velhos:
            for tipo, nome in pares(t):
                nomes[tipo].add(nome)
        if not nomes:
            continue
        novos = agora.get(dia, [])
        v, n = indice(velhos), indice(novos)
        for tipo, ns in sorted(nomes.items()):
            tinha = [x for x in ns if x in v[0]]
            resta = [x for x in tinha if tuple(x.split()[:3]) in n[2]]
            sem_sequencia = len(tinha) - sum(x in n[0] for x in resta)
            sem_cobertura = len(tinha) - sum(x in n[1] for x in resta)
            limite = 0.005 * len(tinha) if len(tinha) >= 50 else 1
            contagens.append((dia, tipo, len(tinha), sem_sequencia, sem_cobertura))
            reprovas += [(dia, tipo, motivo, q, len(tinha)) for motivo, q in
                         (("sequência", sem_sequencia), ("cobertura", sem_cobertura)) if q > limite]
        a, b = (sum(len(DUAS_PESSOAS.findall(t)) for t in x) for x in (velhos, novos))
        if b > a:
            reprovas.append((dia, "todas", "associação", b, a))
    return contagens, reprovas


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--desde", type=date.fromisoformat, required=True)
    p.add_argument("--ate", type=date.fromisoformat, required=True)
    p.add_argument("--pasta", type=Path, required=True)
    o = p.parse_args()
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    from doerj_carregar import ligar
    from doerj_lote import _ler_arquivo

    imagem = _ler_arquivo(o.pasta / f"{o.desde}_{o.ate}-antes.json.gz")
    dia = {r["id"]: str(r["data_pub"]) for r in imagem["atos"]}
    antes, agora = defaultdict(list), defaultdict(list)
    for r in imagem["ato_corpo"]:
        antes[dia[r["ato_id"]]].append(r["texto"] or "")
    ligacao = ligar()
    try:
        with ligacao.cursor() as c:
            c.execute("SELECT a.data_pub, k.texto FROM atos a JOIN ato_corpo k ON k.ato_id = a.id"
                      " WHERE a.data_pub BETWEEN %s AND %s", (o.desde, o.ate))
            for d, t in c.fetchall():
                agora[str(d)].append(t or "")
    finally:
        ligacao.rollback()
        ligacao.close()
    contagens, reprovas = avaliar(antes, agora)
    print(f"listas: {sum(x[2] for x in contagens)} nomes, {sum(x[3] for x in contagens)} fora de sequência,"
          f" {sum(x[4] for x in contagens)} sem cobertura")
    for x in reprovas:
        print("  REPROVA", *x)
    print("LISTAS", "REPROVADO" if reprovas else "ok")
    return 1 if reprovas else 0


if __name__ == "__main__":
    raise SystemExit(main())
