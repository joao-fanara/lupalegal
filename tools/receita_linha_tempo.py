#!/usr/bin/env python3
"""Linha do tempo societária e cadastral das contratadas e das empresas com benefício fiscal, comparando edições mensais da base aberta da Receita.

    python tools/receita_linha_tempo.py PASTA_EDICOES CNPJS.tsv SAIDA.csv

PASTA_EDICOES tem subpastas AAAA-MM; entram as que têm Socios*.zip (Estabelecimentos*.zip, Empresas*.zip, Municipios.zip,
Naturezas.zip e Qualificacoes.zip são lidos se existirem). CNPJS.tsv é o de `tools/doerj_vinculos.py --exportar`
(`cnpj<TAB>...`; só a raiz, 8 dígitos, importa). Lê os zips em fluxo, só das raízes pedidas.

SAIDA.csv (`;`, UTF-8): raiz;tipo;data;data_min;edicao;pessoa;cpf_mascarado;qualificacao;de;para.
**TEM DADO PESSOAL** (nome de sócio e CPF mascarado pela Receita): fica fora do Git e vai ao servidor só pela entrada
padrão (`tools/doerj_linha_tempo.py -`), sem arquivo lá.

A Receita não publica data de saída: a saída de um sócio só se infere comparando edições (estava na A, não está na B).
Com uma edição só, não há saída nem mudança entre edições.
"""
from __future__ import annotations

import csv
import re
import sys
from pathlib import Path

try:
    from .receita_cnpj import linhas, limpa, SITUACAO
    from .receita_vinculos import socios as chave_socio
    from .municipios_ibge import receita as municipios_receita
except ImportError:
    from receita_cnpj import linhas, limpa, SITUACAO
    from receita_vinculos import socios as chave_socio
    from municipios_ibge import receita as municipios_receita

CAMPOS = ['raiz', 'tipo', 'data', 'data_min', 'edicao', 'pessoa', 'cpf_mascarado', 'qualificacao', 'de', 'para']


def iso(s: str | None) -> str | None:
    """AAAAMMDD -> AAAA-MM-DD; vazio, zeros ou data impossível -> None."""
    s = (s or '').strip()
    if not re.fullmatch(r'\d{8}', s) or s == '00000000' or not ('01' <= s[4:6] <= '12') or not ('01' <= s[6:8] <= '31'):
        return None
    return f'{s[:4]}-{s[4:6]}-{s[6:]}'


def _ev(raiz, tipo, data, edicao, **kw) -> dict:
    return {'raiz': raiz, 'tipo': tipo, 'data': data, 'data_min': kw.get('data_min'), 'edicao': edicao, 'pessoa': kw.get('pessoa'),
            'cpf_mascarado': kw.get('cpf'), 'qualificacao': kw.get('qual'), 'de': kw.get('de'), 'para': kw.get('para')}


def eventos(edicoes: list[tuple[str, dict]]) -> list[dict]:
    """Eventos de todas as raízes. `edicoes` = [(AAAA-MM, {raiz: {'socios': {chave: (nome, cpf, qualificação, entrada ISO)},
    'matriz': {'situacao', 'data_situacao', 'abertura', 'municipio'}, 'empresa': {'razao', 'natureza'}}})], em ordem.
    'matriz' e 'empresa' são opcionais (edição só de sócios)."""
    saida: list[dict] = []
    raizes = sorted({r for _, d in edicoes for r in d})
    for raiz in raizes:
        eds = [(e, d[raiz]) for e, d in edicoes if raiz in d]
        # Sócios. Edição sem nenhum sócio da raiz é falha da edição (proteção 1): não vira ponto de comparação.
        com_quadro = [(e, d['socios']) for e, d in eds if d.get('socios')]
        anterior: dict = {}
        for i, (ed, atual) in enumerate(com_quadro):
            entrou = {k: v for k, v in atual.items() if k not in anterior}
            saiu = {k: v for k, v in anterior.items() if k not in atual} if i else {}
            # proteção 2: sai X, entra Y com o mesmo CPF mascarado na mesma transição = correção de grafia
            cpfs = {v[1] for v in entrou.values() if v[1]} & {v[1] for v in saiu.values() if v[1]}
            entrou = {k: v for k, v in entrou.items() if v[1] not in cpfs}
            saiu = {k: v for k, v in saiu.items() if v[1] not in cpfs}
            for nome, cpf, qual, entrada in entrou.values():
                saida.append(_ev(raiz, 'socio_entrada', entrada, ed, pessoa=nome, cpf=cpf or None, qual=qual or None))
            for nome, cpf, qual, _ in saiu.values():
                saida.append(_ev(raiz, 'socio_saida', ed + '-01', ed, data_min=com_quadro[i - 1][0] + '-01',
                                 pessoa=nome, cpf=cpf or None, qual=qual or None))
            anterior = atual
        # Matriz e empresa
        com_matriz = [(e, d['matriz']) for e, d in eds if d.get('matriz')]
        if com_matriz:
            ed, m = com_matriz[-1]
            ab = m.get('abertura')
            if ab:
                saida.append(_ev(raiz, 'abertura', ab, ed))
            trocas = set()
            for (_, a), (e2, b) in zip(com_matriz, com_matriz[1:]):
                if a.get('situacao') and b.get('situacao') and a['situacao'] != b['situacao']:
                    d = b.get('data_situacao') or e2 + '-01'
                    trocas.add((d, b['situacao']))
                    saida.append(_ev(raiz, 'situacao', d, e2, de=a['situacao'], para=b['situacao']))
                if a.get('municipio') and b.get('municipio') and a['municipio'] != b['municipio']:
                    saida.append(_ev(raiz, 'sede', e2 + '-01', e2, de=a['municipio'], para=b['municipio']))
            ds = m.get('data_situacao')
            if m.get('situacao') and ds and ds != ab and (ds, m['situacao']) not in trocas:
                saida.append(_ev(raiz, 'situacao', ds, ed, para=m['situacao']))
        com_emp = [(e, d['empresa']) for e, d in eds if d.get('empresa')]
        for (_, a), (e2, b) in zip(com_emp, com_emp[1:]):
            for campo in ('natureza', 'razao'):
                # só letras e números contam: "LIGHT S/A -" -> "LIGHT S/A" não é troca de razão (visto em 2026-11)
                if a.get(campo) and b.get(campo) and re.sub(r'[\W_]', '', a[campo]) != re.sub(r'[\W_]', '', b[campo]):
                    saida.append(_ev(raiz, campo, e2 + '-01', e2, de=a[campo], para=b[campo]))
    saida.sort(key=lambda x: (x['raiz'], x['data'] or '9999', x['tipo'], x['pessoa'] or ''))
    return saida


def _ler_edicao(pasta: Path, raizes: set[str]) -> dict:
    """{raiz: {'socios', 'matriz', 'empresa'}} de uma pasta AAAA-MM, só das raízes pedidas."""
    qual = {c[0]: limpa(c[1]) for c in linhas(pasta / 'Qualificacoes.zip')} if (pasta / 'Qualificacoes.zip').exists() else {}
    saida: dict = {}
    for zp in sorted(pasta.glob('Socios*.zip')):
        for c in linhas(zp):
            if c[0] in raizes:
                k, _ = chave_socio(c)
                cpf = c[3] if c[1] in ('1', '2') else ''
                saida.setdefault(c[0], {}).setdefault('socios', {})[k] = (limpa(c[2]), cpf, qual.get(c[4], c[4]), iso(c[5]))
    zs = sorted(pasta.glob('Estabelecimentos*.zip'))
    if zs:
        mun = municipios_receita(pasta) if (pasta / 'Municipios.zip').exists() else {}
        for zp in zs:
            for c in linhas(zp):
                if c[0] in raizes and c[3] == '1':
                    saida.setdefault(c[0], {})['matriz'] = {'situacao': SITUACAO.get(c[5], c[5]), 'data_situacao': iso(c[6]),
                        'abertura': iso(c[10]), 'municipio': mun.get(c[20], c[20])}
    ze = sorted(pasta.glob('Empresas*.zip'))
    if ze:
        nat = {c[0]: limpa(c[1]) for c in linhas(pasta / 'Naturezas.zip')} if (pasta / 'Naturezas.zip').exists() else {}
        for zp in ze:
            for c in linhas(zp):
                if c[0] in raizes:
                    saida.setdefault(c[0], {})['empresa'] = {'razao': limpa(c[1]),
                        'natureza': f'{c[2]} - {nat[c[2]]}' if c[2] in nat else c[2]}
    return saida


def main(pasta: Path, tsv: Path, destino: Path) -> int:
    raizes = {l[:8] for l in tsv.read_text(encoding='utf-8').splitlines() if re.match(r'\d{8}', l)}
    edicoes = []
    for p in sorted(pasta.iterdir()):
        if p.is_dir() and re.fullmatch(r'\d{4}-\d{2}', p.name) and list(p.glob('Socios*.zip')):
            print('lendo', p.name, file=sys.stderr)
            edicoes.append((p.name, _ler_edicao(p, raizes)))
    if not edicoes:
        sys.exit('nenhuma edição AAAA-MM com Socios*.zip em ' + str(pasta))
    ev = eventos(edicoes)
    with open(destino, 'w', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=CAMPOS, delimiter=';')
        w.writeheader()
        w.writerows({k: ('' if v is None else v) for k, v in e.items()} for e in ev)
    print(f'{len(edicoes)} edições, {len(raizes)} raízes pedidas, {len(ev)} eventos -> {destino}')
    return 0


if __name__ == '__main__':
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    raise SystemExit(main(Path(sys.argv[1]), Path(sys.argv[2]), Path(sys.argv[3])))
