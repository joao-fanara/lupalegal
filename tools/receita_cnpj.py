#!/usr/bin/env python3
"""Estabelecimentos e quadro societário de CNPJs, a partir dos dados abertos da Receita Federal.

    python tools/receita_cnpj.py PASTA_ZIPS PREFIXO_SAIDA CNPJ [CNPJ ...]

PASTA_ZIPS: edição mensal com Empresas*, Estabelecimentos*, Socios*, Municipios, Naturezas e Qualificacoes
(.zip), baixada de https://arquivos.receitafederal.gov.br (Dados/Cadastros/CNPJ/AAAA-MM). Não é versionada
(milhares de MB). CNPJ pode vir com ou sem pontuação; só a raiz (8 dígitos) importa: sai matriz e filiais.

Saída: PREFIXO_SAIDA-estabelecimentos.csv e PREFIXO_SAIDA-socios.csv (UTF-8 com BOM, separador ';').
O CSV de sócios traz nomes de pessoas físicas e CPF mascarado pela Receita: é dado pessoal, nunca versionar
(`outputs/` já é ignorado). A base mostra o quadro de hoje, não o histórico.
"""
from __future__ import annotations

import csv
import io
import re
import sys
import zipfile
from pathlib import Path

CORRIGE = {'S�cio': 'Sócio', 'Empres�ria': 'Empresária', 'An�nima': 'Anônima',
           'N�o': 'Não', 'Pres�d': 'Presid'}  # a Receita publica esses textos já com o caractere perdido
SITUACAO = {'01': 'Nula', '02': 'Ativa', '03': 'Suspensa', '04': 'Inapta', '08': 'Baixada'}
IDADE = ['não se aplica', '0 a 12', '13 a 20', '21 a 30', '31 a 40', '41 a 50', '51 a 60', '61 a 70', '71 a 80',
         'mais de 80']


def linhas(zip_path: Path):
    with zipfile.ZipFile(zip_path) as z:
        for nome in z.namelist():
            with z.open(nome) as f:
                for bruto in io.TextIOWrapper(f, encoding='latin-1', newline=''):
                    c = bruto.rstrip('\r\n')[1:-1].split('";"')  # tira UMA aspa de cada ponta: campo final vazio é ""
                    yield c + [''] * (30 - len(c))


def limpa(t: str) -> str:
    for a, b in CORRIGE.items():
        t = t.replace(a, b)
    return t


def data(s: str) -> str:
    return f'{s[6:8]}/{s[4:6]}/{s[:4]}' if len(s) == 8 and s != '00000000' else ''


def dinheiro(s: str) -> str:
    return f'{float(s.replace(",", ".")):,.2f}'.replace(',', 'X').replace('.', ',').replace('X', '.')


def cnpj_fmt(b: str, ordem: str, dv: str) -> str:
    return f'{b[:2]}.{b[2:5]}.{b[5:8]}/{ordem}-{dv}'


def gravar(caminho: str, cabecalho: list[str], linhas_csv: list[list[str]]) -> None:
    with open(caminho, 'w', encoding='utf-8-sig', newline='') as f:
        w = csv.writer(f, delimiter=';')
        w.writerow(cabecalho)
        w.writerows(linhas_csv)


def main(pasta: Path, prefixo: str, alvos: list[str]) -> None:
    raizes = []
    for a in alvos:
        d = re.sub(r'\D', '', a)
        if len(d) not in (8, 14):
            sys.exit(f'CNPJ inválido: {a}')
        if d[:8] not in raizes:
            raizes.append(d[:8])
    nat = {c[0]: limpa(c[1]) for c in linhas(pasta / 'Naturezas.zip')}
    qual = {c[0]: limpa(c[1]) for c in linhas(pasta / 'Qualificacoes.zip')}
    mun = {c[0]: c[1] for c in linhas(pasta / 'Municipios.zip')}

    emp = {}
    for zp in sorted(pasta.glob('Empresas*.zip')):
        for c in linhas(zp):
            if c[0] in raizes:
                emp[c[0]] = c
    faltam = [r for r in raizes if r not in emp]
    if faltam:
        print('Não achados em Empresas:', ', '.join(faltam), file=sys.stderr)

    est = []
    for zp in sorted(pasta.glob('Estabelecimentos*.zip')):
        for c in linhas(zp):
            e = emp.get(c[0])
            if e is None:
                continue
            est.append([raizes.index(c[0]), c[3] != '1', cnpj_fmt(c[0], c[1], c[2]),
                        'matriz' if c[3] == '1' else 'filial', e[1], c[4],
                        f'{e[2]} - {nat.get(e[2], "")}', qual.get(e[3], e[3]), dinheiro(e[4] or '0'),
                        {'00': 'não informado', '01': 'Micro', '03': 'Pequeno', '05': 'Demais'}.get(e[5], e[5]),
                        SITUACAO.get(c[5], c[5]), data(c[6]), data(c[10]), c[11], c[12].replace(',', ' '),
                        ' '.join(x for x in (c[13], c[14]) if x), c[15], ' '.join(c[16].split()), c[17], c[18],
                        mun.get(c[20], c[20]), c[19], f'{c[21]} {c[22]}'.strip(), f'{c[23]} {c[24]}'.strip(),
                        c[27].lower()])
    est.sort(key=lambda r: (r[0], r[1], r[2]))
    gravar(f'{prefixo}-estabelecimentos.csv',
           ['CNPJ', 'Tipo', 'Razão social', 'Nome fantasia', 'Natureza jurídica', 'Qualificação do responsável',
            'Capital social (R$)', 'Porte', 'Situação cadastral', 'Data da situação', 'Início da atividade',
            'CNAE principal', 'CNAEs secundários', 'Logradouro', 'Número', 'Complemento', 'Bairro', 'CEP',
            'Município', 'UF', 'Telefone 1', 'Telefone 2', 'E-mail'], [r[2:] for r in est])

    soc = []
    for zp in sorted(pasta.glob('Socios*.zip')):
        for c in linhas(zp):
            if c[0] in raizes:
                soc.append([c[0], c])
    pj = {c[3][:8] for _, c in soc if c[1] == '1'}  # sócio pessoa jurídica: razão social pela raiz do CNPJ
    nomes = {}
    if pj:
        for zp in sorted(pasta.glob('Empresas*.zip')):
            for c in linhas(zp):
                if c[0] in pj:
                    nomes[c[0]] = c[1]
    saida = []
    for raiz, c in soc:
        tipo = {'1': 'PJ', '2': 'PF', '3': 'Estrangeiro'}.get(c[1], c[1])
        faixa = int(c[10] or 0)
        saida.append([raiz, emp[raiz][1], tipo, c[2], c[3], qual.get(c[4], c[4]), data(c[5]),
                      IDADE[faixa] if faixa < len(IDADE) else c[10], nomes.get(c[3][:8], '') if tipo == 'PJ' else '',
                      c[8], c[7], qual.get(c[9], c[9])])
    saida.sort(key=lambda r: (raizes.index(r[0]), r[2], r[3]))
    gravar(f'{prefixo}-socios.csv',
           ['Raiz do CNPJ', 'Empresa', 'Tipo de sócio', 'Sócio', 'CPF (mascarado) ou CNPJ', 'Qualificação',
            'Entrada na sociedade', 'Faixa etária', 'Razão social (se PJ)', 'Representante legal',
            'CPF do representante', 'Qualificação do representante'], saida)
    print(f'{len(est)} estabelecimentos, {len(saida)} sócios -> {prefixo}-*.csv')


if __name__ == '__main__':
    if len(sys.argv) < 4:
        sys.exit(__doc__)
    main(Path(sys.argv[1]), sys.argv[2], sys.argv[3:])
