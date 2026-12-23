"""Casos inventados: nenhum processo, empresa ou órgão destes existe."""
import copy
import json
import sys
from pathlib import Path

import pytest

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / 'tools'))
import medir_gabaritos as g  # noqa: E402


def ev(i='E1', em='2020-01-10', relacao='confirmada', no_acervo=True, fonte='DOERJ', prova='edição datada'):
    return {'id': i, 'fonte': fonte, 'referencia': 'SEI-999999/000001/2020', 'disponivel_em': em, 'prova_disponibilidade': prova,
            'relacao': relacao, 'no_acervo': no_acervo}


def fato(evidencias, disparos=(), medido=True, reproduzido=True):
    return {'id': 'F1', 'medido': medido, 'evidencias': evidencias,
            'reproducao': {'regras': 'versão sintética', 'corte': '2020-12-31', 'sinais': ['S1']} if reproduzido else None,
            'disparos': [{'sinal': s, 'evidencias': list(e)} for s, e in disparos]}


def caso(n, fatos, natureza='decisao_definitiva', grupo=None, fonte='TCE-RJ'):
    return {'id': f'C{n}', 'grupo': grupo or f'G{n}', 'natureza': natureza, 'corte': '2020-12-31', 'fatos': fatos,
            'rotulo': {'fonte': fonte, 'referencia': 'documento sintético', 'data': '2021-06-01'}}


def doc(casos, inspirado=()):
    return {'sinais': {'S1': {'inspirado_em': list(inspirado)}}, 'casos': casos}


ACHA = fato([ev()], [('S1', ['E1'])])


@pytest.mark.parametrize('f, esperado', [
    (ACHA, 'identificavel'),
    (fato([ev()]), 'sem_sinal_demonstrado'),
    (fato([ev(em='2021-01-01')], [('S1', ['E1'])]), 'so_depois'),
    (fato([ev(em='2020-12-31')], [('S1', ['E1'])]), 'identificavel'),                                 # o dia do corte conta
    (fato([ev(), ev('E2', '2021-01-01')], [('S1', ['E1', 'E2'])]), 'inconclusivo'),                   # uma evidência do futuro anula o disparo
    (fato([ev(no_acervo=False)]), 'fora_do_acervo'),
    (fato([ev(relacao='inconclusiva')], [('S1', ['E1'])]), 'fora_do_acervo'),
    (fato([ev(), ev('E2', relacao='divergente')], [('S1', ['E1', 'E2'])]), 'inconclusivo'),
    (fato([ev()], reproduzido=False), 'inconclusivo'),                                                # não rodou o detector: não é falha
    (fato([ev(prova=None)]), 'inconclusivo'),                                                         # dado de hoje não prova o dado da época
    (fato([ev(prova=None)], [('S1', ['E1'])]), 'inconclusivo'),                                       # a mesma exigência vale para o acerto
    (fato([ev(), ev('E2', prova=None)], [('S1', ['E1'])]), 'identificavel'),                          # o disparo não depende da que falta
    (fato([ev(), ev('E2', no_acervo=False)]), 'inconclusivo'),                                        # faltou dado necessário: não é falha da regra
    (fato([ev(), ev('E2', '2021-01-01')]), 'inconclusivo'),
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
    assert r['fato']['taxa'] == 0.6 and r['fato']['estados']['sem_sinal_demonstrado'] == 2
    assert r['controle']['taxa'] == 0.2 and 'taxa' not in r['alegacao'] and r['alegacao']['medidos'] == 0
    assert r['fato']['ic95'][0] < 0.6 < r['fato']['ic95'][1]


def test_nao_medido_sai_do_denominador():
    casos = [caso(n, [ACHA]) for n in range(1, 6)] + [caso(6, [fato([], medido=False)])]
    r = g.medir(doc(casos))['validacao']['fato']
    assert (r['grupos'], r['medidos'], r['taxa']) == (6, 5, 1.0)


def test_falha_entra_e_inconclusivo_sai_do_denominador():
    casos = [caso(n, [ACHA]) for n in range(1, 5)] + [caso(5, [fato([ev()])])]
    casos += [caso(6, [fato([ev()], reproduzido=False)]), caso(7, [fato([ev(no_acervo=False)])]), caso(8, [fato([ev(em='2021-01-01')])])]
    r = g.medir(doc(casos))['validacao']['fato']
    assert (r['grupos'], r['medidos'], r['fora_da_conta'], r['taxa']) == (8, 5, 3, 0.8)


def test_inconclusivos_nao_completam_o_minimo():
    casos = [caso(n, [ACHA]) for n in range(1, 5)] + [caso(n, [fato([ev(prova=None)])]) for n in range(5, 12)]
    r = g.medir(doc(casos))['validacao']['fato']
    assert r['medidos'] == 4 and 'taxa' not in r and 'estados' not in r


def test_fato_inconclusivo_nao_apaga_a_falha_do_grupo():
    casos = [caso(1, [fato([ev()]), fato([ev(prova=None)])])]
    assert g.medir(doc(casos))['validacao']['fato']['medidos'] == 1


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
    (['fatos', 0, 'evidencias', 0, 'prova_disponibilidade'], ' '),
    (['fatos', 0, 'evidencias', 0, 'prova_disponibilidade'], True),
    (['fatos', 0, 'reproducao'], None),
    (['fatos', 0, 'reproducao', 'corte'], '2020-12-30'),
    (['fatos', 0, 'reproducao', 'regras'], ''),
    (['fatos', 0, 'reproducao', 'sinais'], []),
    (['fatos', 0, 'reproducao', 'sinais'], ['S9']),
])
def test_recusa_sem_repetir_o_valor(caminho, valor):
    with pytest.raises(g.GabaritoInvalido) as e:
        g.medir(_mexe(caminho, valor))
    assert 'FULANO' not in str(e.value) and '12345678000199' not in str(e.value)
