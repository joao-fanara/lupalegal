#!/usr/bin/env python3
"""Medições que decidiram regras do score (docs/fluxos/18-medicoes.md). Cada uma grava um JSON só com contagens, para
qualquer pessoa ou ferramenta refazer a conta e comparar com o registrado em docs/fluxos/medicoes/.

    python tools/medicoes.py capital                           no servidor (banco de produção)
    python tools/medicoes.py desconto                          no servidor
    python tools/medicoes.py participantes ZIP [VINCULOS.tsv]  local: ZIP = EDITAIS_E_LICITACOES.zip do SIGA
                                                               (https://www.compras.rj.gov.br/siga/imagens/EDITAIS_E_LICITACOES.zip)
    python tools/medicoes.py retroativo                        só imprime como refazer o teste retroativo da fila (roda em PHP, no servidor)

VINCULOS.tsv: raiz_a, raiz_b e tipo, um por linha, de `SELECT raiz_a, raiz_b, tipo FROM empresa_vinculo` (só pares de
pessoas jurídicas e o tipo do vínculo, sem dado pessoal). Sem ele, a parte de concorrentes ligados fica de fora.
Saída: JSON no stdout (grave em docs/fluxos/medicoes/<nome>.json). Nenhum nome, CNPJ ou processo sai daqui.
"""
from __future__ import annotations

import collections
import csv
import io
import json
import os
import re
import sys
import zipfile
from datetime import date
from pathlib import Path

# Naturezas fora do capital irrisório: cooperativa, consórcio, empresa pública, economia mista e sociedades de
# profissionais com capital simbólico (as mesmas de Empresas::capital_irrisorio).
FORA_CAPITAL = {'2143', '2151', '2011', '2038', '2232', '2240', '2321'}
FAIXAS_DESCONTO = ['acima', 'zero', '0-1%', '1-5%', '5-25%', '25-50%', '50-75%', '75%+']


def ligar_producao():
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    from doerj_cron import ler_banco
    b = ler_banco(Path(__file__).resolve().parent.parent / 'config' / 'config.php')
    os.environ.update(DOERJ_HOST=b.host, DOERJ_PORT=str(b.porta), DOERJ_USER=b.usuario, DOERJ_SENHA=b.senha, DOERJ_BANCO=b.nome)
    from doerj_prazos import ligar
    return ligar()


def comando_retroativo() -> str:
    """Como refazer o teste retroativo (docs/indicios/teste-retroativo.md): é PHP, usa o score de Empresas::comCorte e roda no servidor."""
    return ('No servidor (um processo por corte; cada um cabe nos 120 s de CPU):\n'
            '    php <raiz>/tools/teste_retroativo.php > retroativo.json\n'
            '    (um corte só: php <raiz>/tools/teste_retroativo.php --corte 2023-01-01 --janela 24)\n'
            'Traga o JSON (só agregados) e grave em docs/fluxos/medicoes/retroativo-AAAA.json, AAAA = ano da execução.')


def capital(linhas) -> dict:
    """linhas: (natureza, capital_social, maior contrato válido do SIGA), uma por raiz com natureza 2xxx."""
    validas = [(n, float(c or 0), float(m)) for n, c, m in linhas if n and n.startswith('2') and n not in FORA_CAPITAL]
    grandes = [(c, m) for _, c, m in validas if m >= 1_000_000 and c > 0]
    return {'universo': len(validas), 'capital_zero_ou_nulo': sum(1 for _, c, _ in validas if c <= 0),
            'maior_contrato_1mi_ou_mais': len(grandes),
            'abaixo_de': {f'{f:.1%}'.replace('.', ','): sum(1 for c, m in grandes if c < f * m) for f in (0.001, 0.01, 0.1)}}


def faixa_desconto(estimado: float, homologado: float) -> str:
    d = 1 - homologado / estimado
    if d < -0.0001:
        return 'acima'
    if abs(d) <= 0.0001:
        return 'zero'
    for teto, nome in ((0.01, '0-1%'), (0.05, '1-5%'), (0.25, '5-25%'), (0.5, '25-50%'), (0.75, '50-75%')):
        if d < teto:
            return nome
    return '75%+'


def desconto(linhas) -> dict:
    """linhas: (valor_estimado, valor_homologado, srp) de cada compra do PNCP."""
    linhas = list(linhas)
    ok = [(float(e), float(h), s) for e, h, s in linhas if e and h and float(e) > 0 and float(h) > 0]
    faixas = collections.Counter(faixa_desconto(e, h) for e, h, _ in ok)
    return {'compras': len(linhas), 'com_estimado_e_homologado': len(ok), 'faixas': {k: faixas[k] for k in FAIXAS_DESCONTO},
            'zero_em_registro_de_precos': sum(1 for e, h, s in ok if s and faixa_desconto(e, h) == 'zero')}


def participantes(zip_path: str, vinculos: dict[frozenset, set] | None) -> dict:
    z = zipfile.ZipFile(zip_path)
    lic = {}
    with z.open('LICITACOES.CSV') as f:
        for r in csv.DictReader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';'):
            m = r['Modalidade']
            lic[r['ID Licitação']] = ('pregao' if 'Preg' in m else 'dispensa' if 'Dispensa' in m else 'outra', r['Data/hora da Publicação'][6:10])
    itens, venc, linhas, sem_cnpj = collections.defaultdict(set), {}, 0, 0
    with z.open('PARTICIPANTES.CSV') as f:
        rd = csv.reader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';')
        ix = {c.strip(): i for i, c in enumerate(next(rd))}
        for r in rd:
            linhas += 1
            cnpj = re.sub(r'\D', '', r[ix['CNPJ']])
            if len(cnpj) != 14:
                sem_cnpj += 1
                continue
            k = (r[ix['ID_LIC']].strip(), r[ix['ID_ITEM']].strip())
            itens[k].add(cnpj[:8])
            if r[ix['FORNECEDOR_VENCEDOR']].strip() == 'Sim':
                venc[k] = cnpj[:8]
    por = collections.defaultdict(lambda: [0, 0])
    for k, rs in itens.items():
        mod, ano = lic.get(k[0], ('outra', '?'))
        if k in venc and mod != 'outra':
            por[(mod, ano)][0] += 1
            por[(mod, ano)][1] += len(rs) == 1
    saida = {'licitacoes': len(lic), 'propostas': linhas, 'propostas_sem_cnpj': sem_cnpj, 'itens': len(itens),
             'um_so_participante_pct': {mod: {ano: round(100 * u / n, 1) for (m, ano), (n, u) in sorted(por.items()) if m == mod and n > 500}
                                        for mod in ('pregao', 'dispensa')}}
    if vinculos is not None:
        tipos, lic_ligadas, venceu = collections.Counter(), set(), set()
        for k, rs in itens.items():
            rs = sorted(rs)
            for i in range(len(rs)):
                for j in range(i + 1, len(rs)):
                    t = vinculos.get(frozenset((rs[i], rs[j])))
                    if t:
                        tipos.update(t)
                        lic_ligadas.add(k[0])
                        if venc.get(k) in (rs[i], rs[j]):
                            venceu.add(k[0])
        saida['concorrentes_ligados'] = {'licitacoes': len(lic_ligadas), 'uma_ligada_venceu': len(venceu),
                                         'itens_por_tipo': dict(tipos.most_common())}
    return saida


def ler_vinculos(caminho: str) -> dict[frozenset, set]:
    pares = collections.defaultdict(set)
    for linha in open(caminho, encoding='utf-8'):
        a, b, t = linha.rstrip('\n').split('\t')
        if a != b:
            pares[frozenset((a, b))].add(t)
    return pares


def main(a: list[str]) -> int:
    if not a or a[0] not in ('capital', 'desconto', 'participantes', 'retroativo'):
        sys.exit(__doc__)
    if a[0] == 'retroativo':
        print(comando_retroativo())
        return 0
    if a[0] == 'participantes':
        if len(a) not in (2, 3):
            sys.exit(__doc__)
        dados = participantes(a[1], ler_vinculos(a[2]) if len(a) == 3 else None)
        fonte = 'SIGA, EDITAIS_E_LICITACOES.zip'
    else:
        cur = ligar_producao().cursor()
        if a[0] == 'capital':
            cur.execute("SELECT r.natureza, r.capital_social, MAX(s.valor_total) FROM siga_contrato s JOIN empresa_receita r ON r.raiz = LEFT(s.cnpj, 8)"
                        " WHERE s.valor_total > 0 AND s.data_contratacao IS NOT NULL AND s.unidade IS NOT NULL"
                        " AND (s.status IS NULL OR s.status NOT IN ('Cancelado', 'Rejeitado')) GROUP BY r.raiz, r.natureza, r.capital_social")
            dados, fonte = capital(cur.fetchall()), 'empresa_receita e siga_contrato válido'
        else:
            cur.execute('SELECT valor_estimado, valor_homologado, srp FROM pncp_compra')
            dados, fonte = desconto(cur.fetchall()), 'pncp_compra'
    print(json.dumps({'medicao': a[0], 'data': date.today().isoformat(), 'fonte': fonte, 'resultado': dados},
                     ensure_ascii=False, indent=1))
    return 0


if __name__ == '__main__':
    raise SystemExit(main(sys.argv[1:]))
