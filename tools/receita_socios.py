#!/usr/bin/env python3
"""Sócios pessoa física das contratadas e das empresas com benefício fiscal, na base aberta da Receita (para o cruzamento com servidores, área interna).

    python tools/receita_socios.py PASTA_ZIPS CNPJS.tsv SAIDA.csv

CNPJS.tsv: um CNPJ por linha (tools/doerj_vinculos.py --exportar). SAIDA.csv tem DADO PESSOAL (nome do sócio e CPF
mascarado como a Receita publica): fica fora do Git, vai ao servidor só para ser gravado em `empresa_socio` (lida só
por /interno) e é apagado de lá em seguida. Sócio pessoa jurídica não entra (não é servidor).
"""
from __future__ import annotations

import csv
import re
import sys
from pathlib import Path

try:
    from .receita_cnpj import linhas, limpa
except ImportError:
    from receita_cnpj import linhas, limpa


def socio_pf(c: list[str], qual: dict[str, str]) -> tuple | None:
    """Linha de Socios.zip -> (raiz, nome, cpf mascarado, qualificação, entrada AAAA-MM-DD) ou None se não for pessoa física."""
    if c[1] != '2' or not c[2].strip():
        return None
    entrada = f'{c[5][:4]}-{c[5][4:6]}-{c[5][6:8]}' if re.fullmatch(r'\d{8}', c[5] or '') and c[5] != '00000000' else ''
    return c[0], ' '.join(c[2].split()), c[3].strip(), qual.get(c[4], c[4]), entrada


def main(pasta: Path, entrada: Path, saida: Path) -> None:
    raizes = {l[:8] for l in entrada.read_text(encoding='utf-8').splitlines() if re.match(r'\d{8}', l)}
    qual = {c[0]: limpa(c[1]) for c in linhas(pasta / 'Qualificacoes.zip')}
    n = 0
    with open(saida, 'w', encoding='utf-8', newline='') as f:
        w = csv.writer(f, delimiter=';')
        w.writerow(['raiz', 'nome', 'cpf_mascarado', 'qualificacao', 'entrada'])
        for z in sorted(pasta.glob('Socios*.zip')):
            for c in linhas(z):
                if c[0] in raizes:
                    s = socio_pf(c, qual)
                    if s:
                        w.writerow(s)
                        n += 1
    print(f'{n} sócios pessoa física de {len(raizes)} contratadas -> {saida}')


if __name__ == '__main__':
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    main(Path(sys.argv[1]), Path(sys.argv[2]), Path(sys.argv[3]))
