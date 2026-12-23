#!/usr/bin/env python3
"""Mede se o LupaLegal teria identificado, antes de virem a público, os fatos de um conjunto de casos (docs/indicios/gabaritos-metodologia.md).

    python3 tools/medir_gabaritos.py dados/gabaritos.json

Só biblioteca padrão, sem rede e sem banco. O arquivo de casos é privado e fica fora do git. A saída só tem agregados: nenhum id, processo ou nome,
e conta quebrada só com MIN_CELULA grupos ou mais. Só entram na taxa o acerto e a falha demonstrados: disponibilidade na data provada e detector
reproduzido no corte. O resto é inconclusivo e aparece em `fora_da_conta`, nunca como acerto ou erro. "Identificável" quer dizer que o dado e o sinal existiam na data; não quer dizer irregularidade nem culpa.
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
FONTES_ROTULO = ('TCE-RJ', 'MPRJ', 'DOERJ')            # PNCP, SIGA e a sessão do pregão são evidência, nunca rótulo
FONTES_EVIDENCIA = ('DOERJ', 'PNCP', 'SIGA', 'COMPRAS.GOV.BR', 'TCE-RJ', 'MPRJ')
RELACOES = ('confirmada', 'divergente', 'inconclusiva')
MEDIDOS = ('identificavel', 'sem_sinal_demonstrado')   # o denominador: num fato, a segunda é falha de detecção; num controle, é o esperado
ESTADOS = MEDIDOS + ('inconclusivo', 'so_depois', 'fora_do_acervo', 'nao_medido')
CAMPOS = {
    'caso': {'id', 'grupo', 'natureza', 'rotulo', 'corte', 'fatos'},
    'rotulo': {'fonte', 'referencia', 'data'},
    'fato': {'id', 'medido', 'evidencias', 'reproducao', 'disparos'},
    'evidencia': {'id', 'fonte', 'referencia', 'disponivel_em', 'prova_disponibilidade', 'relacao', 'no_acervo'},
    'reproducao': {'regras', 'corte', 'sinais'},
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
                p = e['prova_disponibilidade']
                _exigir(p is None or (isinstance(p, str) and bool(p.strip())), onde, 'prova_disponibilidade é null ou diz qual é a prova')
            r = f['reproducao']
            if r is not None:
                _campos(r, 'reproducao', onde)
                _exigir(isinstance(r['regras'], str) and bool(r['regras'].strip()), onde, 'reprodução sem a versão das regras')
                _exigir(r['corte'] == c['corte'], onde, 'reprodução feita em outro corte')
                _exigir(isinstance(r['sinais'], list) and bool(r['sinais']) and set(r['sinais']) <= set(doc['sinais']), onde, 'reprodução sem sinais do registro')
            _exigir(r is not None or not f['disparos'], onde, 'disparo sem reprodução do detector')
            for d in f['disparos']:
                _campos(d, 'disparo', onde)
                _exigir(d['sinal'] in r['sinais'], onde, 'sinal fora da reprodução')
                _exigir(bool(d['evidencias']) and set(d['evidencias']) <= evidencias, onde, 'disparo sem evidência do próprio fato')
    for sinal, s in doc['sinais'].items():
        _exigir(isinstance(s, dict) and set(s) == {'inspirado_em'} and set(s['inspirado_em']) <= grupos, 'sinais', 'inspirado_em cita grupo que não existe')
    return doc


def estado(fato, corte):
    """O que o sistema mostraria em `corte` sobre este fato. Acerto e falha exigem a mesma prova; faltou prova, é inconclusivo."""
    if not fato['medido']:
        return 'nao_medido'
    confirmadas = [e for e in fato['evidencias'] if e['relacao'] == 'confirmada' and e['no_acervo']]
    if not confirmadas:
        return 'fora_do_acervo'
    antes = [e for e in confirmadas if e['disponivel_em'] <= corte]
    if not antes:
        return 'so_depois'
    if fato['reproducao'] is None:
        return 'inconclusivo'
    provadas = {e['id'] for e in antes if e['prova_disponibilidade']}
    # O disparo só vale se TODA evidência dele já existia, com prova: uma só posterior ao corte é vazamento do futuro.
    if any(set(d['evidencias']) <= provadas for d in fato['disparos']):
        return 'identificavel'
    # Falha só com tudo de que o fato depende nas mãos do detector e nenhum disparo. Disparo sem prova não é acerto nem falha.
    completo = provadas == {e['id'] for e in fato['evidencias']}
    return 'sem_sinal_demonstrado' if completo and not fato['disparos'] else 'inconclusivo'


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
            k = melhor.count('identificavel')
            n = 0 if papel == 'alegacao' else sum(melhor.count(e) for e in MEDIDOS)
            r = {'grupos': len(melhor), 'medidos': n, 'fora_da_conta': len(melhor) - n}
            if papel == 'alegacao':
                r['aviso'] = 'fato ainda indeterminado: não gera acerto, falha nem taxa'
            elif n >= MIN_CELULA:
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
