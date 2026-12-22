"""Casos inventados: nenhum processo, empresa ou órgão destes existe."""
import copy
import json
import sys
from pathlib import Path

import pytest

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / 'tools'))
import medir_gabaritos as g  # noqa: E402


def ev(i='E1', em='2020-01-10', relacao='confirmada', no_acervo=True, fonte='DOERJ'):
    return {'id': i, 'fonte': fonte, 'referencia': 'SEI-999999/000001/2020', 'disponivel_em': em, 'relacao': relacao, 'no_acervo': no_acervo}


def fato(evidencias, disparos=(), medido=True):
    return {'id': 'F1', 'medido': medido, 'evidencias': evidencias, 'disparos': [{'sinal': s, 'evidencias': list(e)} for s, e in disparos]}


def caso(n, fatos, natureza='decisao_definitiva', grupo=None, fonte='TCE-RJ'):
    return {'id': f'C{n}', 'grupo': grupo or f'G{n}', 'natureza': natureza, 'corte': '2020-12-31', 'fatos': fatos,
            'rotulo': {'fonte': fonte, 'referencia': 'documento sintético', 'data': '2021-06-01'}}


def doc(casos, inspirado=()):
    return {'sinais': {'S1': {'inspirado_em': list(inspirado)}}, 'casos': casos}


ACHA = fato([ev()], [('S1', ['E1'])])


@pytest.mark.parametrize('f, esperado', [
    (ACHA, 'identificavel'),
    (fato([ev()]), 'dado_sem_sinal'),
    (fato([ev(em='2021-01-01')], [('S1', ['E1'])]), 'so_depois'),
    (fato([ev(em='2020-12-31')], [('S1', ['E1'])]), 'identificavel'),                                 # o dia do corte conta
    (fato([ev(), ev('E2', '2021-01-01')], [('S1', ['E1', 'E2'])]), 'dado_sem_sinal'),                 # uma evidência do futuro anula o disparo
    (fato([ev(no_acervo=False)]), 'fora_do_acervo'),
    (fato([ev(relacao='inconclusiva')], [('S1', ['E1'])]), 'fora_do_acervo'),
    (fato([ev(), ev('E2', relacao='divergente')], [('S1', ['E1', 'E2'])]), 'dado_sem_sinal'),
    (fato([], medido=False), 'nao_medido'),
])
def test_estado_do_fato(f, esperado):
    assert g.estado(f, '2020-12-31') == esperado


def test_empresas_do_mesmo_grupo_contam_uma_vez():
    casos = [caso(n, [ACHA], grupo='G1') for n in range(1, 9)]
    r = g.medir(doc(casos))['validacao']['fato']
    assert r['grupos'] == 1 and 'taxa' not in r


def test_caso_que_inspirou_o_sinal_nao_valida():
    casos = [caso(n, [ACHA]) for n in range(1, 7)]
    r = g.medir(doc(casos, inspirado=['G1']))
    assert r['validacao']['fato']['grupos'] == 5 and r['calibracao']['fato']['grupos'] == 1


def test_taxa_controle_e_alegacao_separados():
    casos = [caso(n, [ACHA if n <= 3 else fato([ev()])]) for n in range(1, 6)]
    casos += [caso(n, [ACHA if n == 11 else fato([ev()])], natureza='improcedente') for n in range(11, 16)]
    casos += [caso(n, [ACHA], natureza='alegacao', fonte='MPRJ') for n in range(21, 26)]
    r = g.medir(doc(casos))['validacao']
    assert r['fato']['taxa'] == 0.6 and r['fato']['estados']['dado_sem_sinal'] == 2
    assert r['controle']['taxa'] == 0.2 and r['alegacao']['taxa'] == 1.0
    assert r['fato']['ic95'][0] < 0.6 < r['fato']['ic95'][1]


def test_nao_medido_sai_do_denominador():
    casos = [caso(n, [ACHA]) for n in range(1, 6)] + [caso(6, [fato([], medido=False)])]
    r = g.medir(doc(casos))['validacao']['fato']
    assert (r['grupos'], r['medidos'], r['taxa']) == (6, 5, 1.0)


def test_saida_nao_traz_identificador_nem_referencia():
    casos = [caso(n, [ACHA]) for n in range(1, 7)]
    s = json.dumps(g.medir(doc(casos)))
    assert not any(x in s for x in ('G1', 'C1', 'S1', 'SEI', '999999', 'sintético'))


def _mexe(caminho, valor):
    d = copy.deepcopy(doc([caso(1, [ACHA])]))
    alvo = d['casos'][0]
    for p in caminho[:-1]:
        alvo = alvo[p]
    alvo[caminho[-1]] = valor
    return d


@pytest.mark.parametrize('caminho, valor', [
    (['id'], 'FULANO DE TAL'),
    (['grupo'], '12345678000199'),
    (['nome'], 'FULANO DE TAL'),
    (['natureza'], 'culpado'),
    (['corte'], '2021-06-01'),
    (['corte'], '31/12/2020'),
    (['rotulo', 'fonte'], 'PNCP'),
    (['rotulo', 'referencia'], ''),
    (['fatos'], []),
    (['fatos', 0, 'disparos', 0, 'sinal'], 'S9'),
    (['fatos', 0, 'disparos', 0, 'evidencias'], []),
    (['fatos', 0, 'disparos', 0, 'evidencias'], ['E9']),
    (['fatos', 0, 'evidencias', 0, 'relacao'], 'mesmo valor'),
])
def test_recusa_sem_repetir_o_valor(caminho, valor):
    with pytest.raises(g.GabaritoInvalido) as e:
        g.medir(_mexe(caminho, valor))
    assert 'FULANO' not in str(e.value) and '12345678000199' not in str(e.value)
