#!/usr/bin/env python3
"""Mede se o LupaLegal teria identificado, antes de virem a público, os fatos de um conjunto de casos (docs/indicios/gabaritos-metodologia.md).

    python3 tools/medir_gabaritos.py dados/gabaritos.json

Só biblioteca padrão, sem rede e sem banco. O arquivo de casos é privado e fica fora do git. A saída só tem agregados: nenhum id, processo ou nome,
e conta quebrada só com MIN_CELULA grupos ou mais. "Identificável" quer dizer que o dado e o sinal existiam na data; não quer dizer irregularidade nem culpa.
"""
from __future__ import annotations

import json
import re
import sys
from collections import Counter, defaultdict
from datetime import date

from modelo_retroativo import wilson

MIN_CELULA = 5
NATUREZAS = {
    'decisao_definitiva': 'fato', 'decisao_recorrivel': 'fato', 'achado_tecnico': 'fato',   # o que o documento afirma, com esse grau
    'alegacao': 'alegacao',                                                                 # denúncia, ação ou inquérito: ainda não é fato
    'improcedente': 'controle', 'controle': 'controle',                                     # o sinal não deveria disparar
}
FONTES_ROTULO = ('TCE-RJ', 'MPRJ', 'DOERJ')            # PNCP e SIGA são evidência, nunca rótulo
FONTES_EVIDENCIA = ('DOERJ', 'PNCP', 'SIGA', 'TCE-RJ', 'MPRJ')
RELACOES = ('confirmada', 'divergente', 'inconclusiva')
ESTADOS = ('identificavel', 'dado_sem_sinal', 'so_depois', 'fora_do_acervo', 'nao_medido')
CAMPOS = {
    'caso': {'id', 'grupo', 'natureza', 'rotulo', 'corte', 'fatos'},
    'rotulo': {'fonte', 'referencia', 'data'},
    'fato': {'id', 'medido', 'evidencias', 'disparos'},
    'evidencia': {'id', 'fonte', 'referencia', 'disponivel_em', 'relacao', 'no_acervo'},
    'disparo': {'sinal', 'evidencias'},
}
NEUTRO = re.compile(r'[A-Z]{1,3}\d{1,4}')              # G01, F2, E13: identificador que não diz quem é


class GabaritoInvalido(ValueError):
    pass


def _exigir(condicao, onde, motivo):
    if not condicao:
        raise GabaritoInvalido(f'{onde}: {motivo}')      # nunca repete o valor recusado: pode ser um nome


def _campos(d, tipo, onde):
    _exigir(isinstance(d, dict), onde, f'{tipo} não é objeto')
    _exigir(set(d) == CAMPOS[tipo], onde, f'campos de {tipo} faltando ou sobrando')


def _neutro(v, onde):
    _exigir(isinstance(v, str) and NEUTRO.fullmatch(v), onde, 'identificador não é neutro (use G01, F1, E1)')


def _data(v, onde):
    try:
        return date.fromisoformat(v)
    except (TypeError, ValueError):
        raise GabaritoInvalido(f'{onde}: data inválida (use AAAA-MM-DD)') from None


def validar(doc):
    """Confere o arquivo inteiro antes de medir. Erro de preenchimento para tudo: caso descartado em silêncio enviesaria o resultado."""
    _exigir(isinstance(doc, dict) and set(doc) == {'sinais', 'casos'}, 'arquivo', 'esperado {"sinais", "casos"}')
    grupos = set()
    ids = set()
    for i, c in enumerate(doc['casos'], 1):
        onde = f'caso {i}'
        _campos(c, 'caso', onde)
        _neutro(c['id'], onde)
        _neutro(c['grupo'], onde)
        _exigir(c['id'] not in ids, onde, 'id repetido')
        ids.add(c['id'])
        grupos.add(c['grupo'])
        _exigir(c['natureza'] in NATUREZAS, onde, 'natureza desconhecida')
        _campos(c['rotulo'], 'rotulo', onde)
        _exigir(c['rotulo']['fonte'] in FONTES_ROTULO, onde, 'fonte não serve de rótulo')
        _exigir(bool(c['rotulo']['referencia']), onde, 'rótulo sem referência ao documento')
        _exigir(_data(c['corte'], onde) < _data(c['rotulo']['data'], onde), onde, 'o corte tem de ser anterior ao rótulo')
        _exigir(bool(c['fatos']), onde, 'sem fatos')
        for f in c['fatos']:
            _campos(f, 'fato', onde)
            _neutro(f['id'], onde)
            _exigir(isinstance(f['medido'], bool), onde, 'medido é true ou false')
            evidencias = set()
            for e in f['evidencias']:
                _campos(e, 'evidencia', onde)
                _neutro(e['id'], onde)
                _exigir(e['id'] not in evidencias, onde, 'evidência repetida')
                evidencias.add(e['id'])
                _exigir(e['fonte'] in FONTES_EVIDENCIA and e['relacao'] in RELACOES, onde, 'fonte ou relação desconhecida')
                _exigir(isinstance(e['no_acervo'], bool) and bool(e['referencia']), onde, 'evidência sem referência ou no_acervo')
                _data(e['disponivel_em'], onde)
            for d in f['disparos']:
                _campos(d, 'disparo', onde)
                _exigir(d['sinal'] in doc['sinais'], onde, 'sinal fora do registro')
                _exigir(bool(d['evidencias']) and set(d['evidencias']) <= evidencias, onde, 'disparo sem evidência do próprio fato')
    for sinal, s in doc['sinais'].items():
        _exigir(isinstance(s, dict) and set(s) == {'inspirado_em'} and set(s['inspirado_em']) <= grupos, 'sinais', 'inspirado_em cita grupo que não existe')
    return doc


def estado(fato, corte):
    """O que o sistema tinha em `corte` sobre este fato. Só conta evidência de relação confirmada, no acervo e já disponível na data."""
    if not fato['medido']:
        return 'nao_medido'
    confirmadas = [e for e in fato['evidencias'] if e['relacao'] == 'confirmada' and e['no_acervo']]
    if not confirmadas:
        return 'fora_do_acervo'
    antes = {e['id'] for e in confirmadas if e['disponivel_em'] <= corte}
    if not antes:
        return 'so_depois'
    # O disparo só vale se TODA evidência dele já existia: uma só posterior ao corte é vazamento do futuro.
    return 'identificavel' if any(set(d['evidencias']) <= antes for d in fato['disparos']) else 'dado_sem_sinal'


def medir(doc):
    validar(doc)
    calibracao = {g for s in doc['sinais'].values() for g in s['inspirado_em']}
    grupos = defaultdict(list)
    for c in doc['casos']:
        grupos[c['grupo']].append(c)
    saida = {}
    for conjunto in ('validacao', 'calibracao'):
        for papel in ('fato', 'alegacao', 'controle'):
            melhor = []                                  # um estado por grupo: empresas do mesmo caso não são independentes
            for g, casos in grupos.items():
                if (g in calibracao) != (conjunto == 'calibracao'):
                    continue
                es = {estado(f, c['corte']) for c in casos if NATUREZAS[c['natureza']] == papel for f in c['fatos']}
                if es:
                    melhor.append(next(e for e in ESTADOS if e in es))
            n = len(melhor) - melhor.count('nao_medido')
            k = melhor.count('identificavel')
            r = {'grupos': len(melhor), 'medidos': n}
            if n >= MIN_CELULA:
                conta = Counter(melhor)
                r.update(estados={e: conta[e] for e in ESTADOS}, taxa=round(k / n, 3), ic95=[round(x, 3) for x in wilson(k, n)])
            else:
                r['aviso'] = f'menos de {MIN_CELULA} grupos medidos: sem taxa'
            saida.setdefault(conjunto, {})[papel] = r
    return saida


if __name__ == '__main__':
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    try:
        with open(sys.argv[1], encoding='utf-8') as arq:
            print(json.dumps(medir(json.load(arq)), ensure_ascii=False, indent=2))
    except GabaritoInvalido as erro:
        sys.exit(f'gabarito recusado: {erro}')
