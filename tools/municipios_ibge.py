#!/usr/bin/env python3
"""Correspondência município da Receita -> código IBGE.

O código de município de Estabelecimentos (coluna 20) é da Receita, não o do IBGE. Casa por (UF, nome normalizado
sem acento e sem pontuação): o nome vem de Municipios.zip (código;nome, sem UF) e a UF vem do estabelecimento.
A lista oficial do IBGE está em tools/dados/municipios_ibge.json (dado público; baixada em 26/11/2026 de
https://servicodados.ibge.gov.br/api/v1/localidades/municipios; para renovar, baixe de novo e grave
[[id, UF, nome], ...] no campo "municipios").

    python tools/municipios_ibge.py PASTA_ZIPS     # lista os nomes da Receita que não casaram, por UF

Não inventa correspondência: o que não casa fica sem código IBGE (o nome da Receita continua valendo).
"""
from __future__ import annotations

import json
import re
import sys
import unicodedata
from pathlib import Path

try:
    from .receita_cnpj import linhas
except ImportError:
    from receita_cnpj import linhas

LISTA = Path(__file__).with_name('dados') / 'municipios_ibge.json'

# Grafias em que a Receita e o IBGE divergem: (UF, nome Receita normalizado) -> nome IBGE normalizado.
# Só entra o que foi conferido caso a caso contra a lista do IBGE.
ALIASES: dict[tuple[str, str], str] = {
    ('BA', 'MUQUEM DE SAO FRANCISCO'): 'MUQUEM DO SAO FRANCISCO',
    ('MG', 'AMPARO DA SERRA'): 'AMPARO DO SERRA',
    ('MG', 'BRASOPOLIS'): 'BRAZOPOLIS',
    ('MT', 'SANTO ANTONIO DO LEVERGER'): 'SANTO ANTONIO DE LEVERGER',
    ('PA', 'ELDORADO DOS CARAJAS'): 'ELDORADO DO CARAJAS',
    ('PA', 'SANTA ISABEL DO PARA'): 'SANTA IZABEL DO PARA',
    ('RJ', 'PARATI'): 'PARATY',
    ('RN', 'ARES'): 'AREZ',
    ('SC', 'BALNEARIO DE PICARRAS'): 'BALNEARIO PICARRAS',
    ('SE', 'AMPARO DE SAO FRANCISCO'): 'AMPARO DO SAO FRANCISCO',
    ('TO', 'COUTO DE MAGALHAES'): 'COUTO MAGALHAES',
}
# Mudança de nome (não de grafia) fica de fora, sem código IBGE, até alguém conferir: Boa Saúde/Januário Cicco (RN),
# São Luiz/São Luiz do Anauá (RR), Fortaleza do Tabocão/Tabocão e São Valério da Natividade/São Valério (TO),
# Governador Edison Lobão e Ribeirãozinho do Maranhão (MA). "EXTERIOR" não é município.


def norm(s: str) -> str:
    s = unicodedata.normalize('NFD', s.upper())
    s = ''.join(c for c in s if unicodedata.category(c) != 'Mn')
    return ' '.join(re.sub(r'[^A-Z0-9]+', ' ', s.replace("'", '')).split())


def ibge() -> dict[tuple[str, str], int]:
    """(UF, nome normalizado) -> código IBGE."""
    dados = json.loads(LISTA.read_text(encoding='utf-8'))['municipios']
    return {(uf, norm(nome)): int(i) for i, uf, nome in dados}


def receita(pasta: Path) -> dict[str, str]:
    """código da Receita -> nome (como veio)."""
    return {c[0]: c[1] for c in linhas(pasta / 'Municipios.zip')}


def codigo(uf: str, nome: str, tabela: dict[tuple[str, str], int]) -> int | None:
    n = norm(nome)
    return tabela.get((uf, n)) or tabela.get((uf, ALIASES.get((uf, n), '')))


def faltas(nomes: dict[str, str], tabela: dict[tuple[str, str], int]) -> tuple[list[str], list[tuple[str, str]]]:
    """(nomes da Receita sem município do IBGE em nenhuma UF, municípios do IBGE sem nome na Receita)."""
    ufs = {u for u, _ in tabela}
    sem_ibge = sorted(n for n in nomes.values() if not any(codigo(u, n, tabela) for u in ufs))
    vistos = {(u, norm(n)) for n in nomes.values() for u in ufs} | {(u, ALIASES[u, norm(n)]) for n in nomes.values() for u in ufs if (u, norm(n)) in ALIASES}
    return sem_ibge, sorted(k for k in tabela if k not in vistos)


def main(pasta: Path) -> None:
    tabela, nomes = ibge(), receita(pasta)
    sem_ibge, sem_receita = faltas(nomes, tabela)
    print(len(nomes), 'nomes na Receita;', len(tabela), 'municípios no IBGE')
    print(len(sem_ibge), 'nomes da Receita sem município do IBGE em nenhuma UF:', *sem_ibge[:60], sep=chr(10) + '  ')
    print(len(sem_receita), 'municípios do IBGE sem nome igual na Receita (UF, nome):', *sem_receita[:60], sep=chr(10) + '  ')


if __name__ == '__main__':
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    main(Path(sys.argv[1]))
