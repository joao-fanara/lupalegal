import json
import math
import random
import shutil
import subprocess
import sys
from pathlib import Path

import pytest

RAIZ = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(RAIZ / 'tools'))
import modelo_retroativo as m  # noqa: E402

FATORES = ['sancao_vigente', 'sancao_anterior', 'cnpj_divergente', 'concorrente_ligado_dono', 'capital_irrisorio', 'raro']


def _linha(rng, corte, verdade, com_ident=False):
    """Uma linha como a de `teste_retroativo.php --matriz`: R5 e R1 saem de uma logística conhecida sobre os fatores e o volume."""
    n = 1 + int(rng.expovariate(1 / 8))
    valor = math.exp(rng.gauss(12, 2))
    f = {k: int(rng.random() < p) for k, p in zip(FATORES, (0.04, 0.08, 0.10, 0.08, 0.10, 0.002))}
    eta = -4.0 + verdade['n'] * math.log1p(n) + sum(verdade.get(k, 0.0) * v for k, v in f.items())
    y5 = int(rng.random() < 1 / (1 + math.exp(-eta)))
    y1 = int(rng.random() < 1 / (1 + math.exp(-(eta - 0.3))))
    pontos = 30 * f['sancao_vigente'] + 10 * f['sancao_anterior'] + 8 * f['cnpj_divergente']
    d = {'corte': corte, 'faixa': m.faixa(n), 'n_contratos': n, 'valor': round(valor, 2), 'pontos_fila_completo_sem_sancao': pontos - 30 * f['sancao_vigente'] - 10 * f['sancao_anterior'],
         'pontos_fila_completo_com_sancao': pontos, 'f': f, 'f_estrito': dict(f, capital_irrisorio=0), 'R1': y1, 'R5': y5}
    if com_ident:
        d['raiz'] = '12345678'
        d['nome'] = 'EMPRESA TESTE LTDA'
    return d


VERDADE = {'n': 0.35, 'sancao_vigente': 1.5, 'cnpj_divergente': 0.9, 'concorrente_ligado_dono': 0.7, 'capital_irrisorio': 0.0, 'sancao_anterior': 0.5}


def _jsonl(n_por_corte=1500, semente=1, com_ident=False, embaralha_teste=False):
    rng = random.Random(semente)
    saida = []
    for corte in ('2022-01-01', '2023-01-01', '2024-01-01'):
        for _ in range(n_por_corte):
            d = _linha(rng, corte, VERDADE, com_ident)
            if embaralha_teste and corte == '2024-01-01':
                d['R5'], d['R1'] = 1 - d['R5'], 1 - d['R1']
                d['pontos_fila_completo_com_sancao'] = 99 - d['pontos_fila_completo_com_sancao']
                d['n_contratos'] += 3
            saida.append(json.dumps(d))
    return saida


# --- medidas, com valor calculado à mão

def test_auc_a_mao():
    assert m.auc([3, 2, 1, 0], [1, 0, 1, 0]) == 0.75          # pares (3,2) (3,0) (1,0) acertam; (1,2) erra: 3/4
    assert m.auc([1, 1, 1, 1], [1, 0, 1, 0]) == 0.5           # empate total
    assert m.auc([0, 1, 2, 3], [1, 1, 0, 0]) == 0.0 and m.auc([3, 2, 1, 0], [1, 1, 0, 0]) == 1.0
    assert m.auc([1, 2], [0, 0]) is None


def test_auc_por_faixa_a_mao():
    r = m.auc_faixas([3, 2, 1, 0, 1], [1, 0, 0, 1, 0], ['1', '1', '1', '30+', '30+'])
    assert r['faixas']['1']['auc'] == 1.0 and r['faixas']['1']['pares'] == 2
    assert r['faixas']['30+']['auc'] == 0.0 and r['faixas']['30+']['pares'] == 1
    assert r['faixas']['2-3']['auc'] is None and r['faixas']['2-3']['n'] == 0     # faixa vazia não entra
    assert abs(r['media_ponderada'] - 2 / 3) < 1e-12                               # (1*2 + 0*1) / 3


def test_topo_com_empate_na_fronteira_e_wilson():
    assert m.topo([1, 1, 1, 1], [1, 1, 0, 0], 2)['acertos'] == 1.0                 # metade do grupo empatado
    assert m.topo([3, 2, 1, 0], [1, 1, 0, 0], 2)['acertos'] == 2.0
    assert [round(x, 4) for x in m.wilson(5, 10)] == [0.2366, 0.7634] and m.wilson(0, 0) == [None, None]


def test_faixas_nos_limites():
    assert [m.faixa(n) for n in (0, 1, 2, 3, 4, 9, 10, 29, 30, 500)] == ['1', '1', '2-3', '2-3', '4-9', '4-9', '10-29', '10-29', '30+', '30+']


@pytest.mark.skipif(shutil.which('php') is None, reason='sem PHP')
def test_bate_com_a_implementacao_php():
    """rt_auc, rt_auc_faixas, rt_topo e rt_wilson do PHP dão o mesmo que o Python em um caso com empates."""
    rng = random.Random(7)
    n = 60
    p = [rng.randint(0, 6) for _ in range(n)]            # muitos empates
    y = [int(rng.random() < 0.3) for _ in range(n)]
    fx = [m.faixa(rng.choice([1, 2, 5, 12, 40])) for _ in range(n)]
    codigo = ('require $argv[1]; $d = json_decode(stream_get_contents(STDIN), true); $p = $y = $f = [];'
              'foreach ($d["p"] as $i => $v) { $p["r$i"] = $v; $y["r$i"] = $d["y"][$i]; $f["r$i"] = $d["f"][$i]; }'
              'echo json_encode(["auc" => rt_auc($p, $y), "faixas" => rt_auc_faixas($p, $y, $f), "topo" => array_map(fn($k) => rt_topo($p, $y, $k), [25, 50]), "w" => rt_wilson(7.5, 40)]);')
    r = subprocess.run(['php', '-r', codigo, str(RAIZ / 'tools' / 'teste_retroativo.php')], input=json.dumps({'p': p, 'y': y, 'f': fx}), capture_output=True, text=True, check=True)
    php = json.loads(r.stdout)
    assert php['auc'] == pytest.approx(m.auc(p, y), abs=1e-12)
    py = m.auc_faixas(p, y, fx)
    assert php['faixas']['media_ponderada'] == pytest.approx(py['media_ponderada'], abs=1e-12)
    for f in m.FAIXAS:
        assert php['faixas']['faixas'][f]['pares'] == py['faixas'][f]['pares']
        assert php['faixas']['faixas'][f]['auc'] == pytest.approx(py['faixas'][f]['auc'], abs=1e-12) if py['faixas'][f]['auc'] is not None else php['faixas']['faixas'][f]['auc'] is None
    for k, t in zip((25, 50), php['topo']):
        assert t['acertos'] == pytest.approx(m.topo(p, y, k)['acertos'], abs=1e-12)
        assert t['ic95'] == pytest.approx(m.topo(p, y, k)['ic95'], abs=1e-12)
    assert php['w'] == pytest.approx(m.wilson(7.5, 40), abs=1e-12)


def test_bootstrap_e_deterministico_e_pareado():
    rng = random.Random(3)
    y = [int(rng.random() < 0.3) for _ in range(300)]
    a = [yi + rng.gauss(0, 1.0) for yi in y]
    b = [yi + rng.gauss(0, 2.0) for yi in y]
    r1 = m.bootstrap({'a': a, 'b': b}, y, [('a', 'b')], 200, 11)
    assert r1 == m.bootstrap({'a': a, 'b': b}, y, [('a', 'b')], 200, 11)
    assert r1 != m.bootstrap({'a': a, 'b': b}, y, [('a', 'b')], 200, 12)
    lo, hi = r1[1][('a', 'b')]
    assert lo > 0 and m.auc(a, y) > m.auc(b, y)            # a é bem melhor que b: a diferença pareada não cruza zero
    assert r1[0]['a'][0] < m.auc(a, y) < r1[0]['a'][1]


# --- logística

def test_logistica_recupera_coeficientes_de_um_conjunto_sintetico():
    rng = random.Random(5)
    linhas = []
    for _ in range(20000):
        d = _linha(rng, '2022-01-01', VERDADE)
        linhas.append(d)
    ld = m.ler((json.dumps(d) for d in linhas), False)
    for l in ld:
        l['y'] = l['R5']
    mod = m.ajustar(ld, ['sancao_vigente', 'cnpj_divergente', 'concorrente_ligado_dono'], 0.01)
    coef = dict(zip(mod['nomes'], mod['coef']))
    assert coef['log1p_contratos'] == pytest.approx(0.35, abs=0.1)
    assert coef['sancao_vigente'] == pytest.approx(1.5, abs=0.5)
    assert coef['cnpj_divergente'] == pytest.approx(0.9, abs=0.25)
    assert coef['concorrente_ligado_dono'] == pytest.approx(0.7, abs=0.25)
    assert mod['b0'] == pytest.approx(-4.0, abs=0.5)
    # lambda grande encolhe tudo para perto de zero (L2 funciona)
    forte = m.ajustar(ld, ['sancao_vigente'], 1e6)
    assert abs(forte['beta'][2]) < 0.01 and abs(forte['coef'][2]) < abs(coef['sancao_vigente'])


def test_logistica_igual_a_gradiente_numerico():
    """Newton esparso com padronização: no ótimo, o gradiente penalizado é zero (confere pela derivada numérica da perda)."""
    rng = random.Random(9)
    ld = m.ler((json.dumps(_linha(rng, '2022-01-01', VERDADE)) for _ in range(800)), False)
    for l in ld:
        l['y'] = l['R5']
    fat = ['sancao_vigente', 'cnpj_divergente']
    lam = 1.0
    mod = m.ajustar(ld, fat, lam)

    def perda(coef, b0):
        cs = mod['colunas']
        tot = 0.0
        for l in ld:
            z = b0 + sum(coef[j] * v for j, v in m._entradas(l, cs))
            tot += math.log1p(math.exp(-z)) if l['y'] else math.log1p(math.exp(z))
        return tot + 0.5 * lam * sum((coef[j] * mod['sigma'][j]) ** 2 for j in range(len(coef)))

    base = perda(mod['coef'], mod['b0'])
    for j in range(len(mod['coef'])):
        for d in (1e-3, -1e-3):
            c = list(mod['coef'])
            c[j] += d
            # mexer no coeficiente sem refazer o intercepto sobe a perda: o ajuste está num mínimo
            assert perda(c, mod['b0']) >= base - 1e-6
    for d in (1e-3, -1e-3):
        assert perda(mod['coef'], mod['b0'] + d) >= base - 1e-6


# --- o experimento

def test_separacao_treino_e_teste():
    """Nenhuma linha de 2024 entra no ajuste: embaralhar os rótulos e a fila de 2024 não muda lambda, fatores, coeficientes nem as medidas dos modelos de treino."""
    a = m.rodar(m.ler(_jsonl(), False), B=0)
    b = m.rodar(m.ler(_jsonl(embaralha_teste=True), False), B=0)
    assert a['lambda'] == b['lambda'] and a['fatores_fora'] == b['fatores_fora']
    assert a['coeficientes'] == b['coeficientes']
    assert a['resultados']['R5']['C']['auc'] != b['resultados']['R5']['C']['auc']          # mas a medida em 2024 muda
    assert a['n'] == {'2022-01-01': 1500, '2023-01-01': 1500, '2024-01-01': 1500}


def test_fator_com_poucos_positivos_fica_fora_e_familia_de_sancao_sai_do_b():
    r = m.rodar(m.ler(_jsonl(), False), B=0)
    fora = [x['fator'] for x in r['fatores_fora']['R5']]
    assert 'raro' in fora
    nomes = lambda t: [v['variavel'] for v in r['coeficientes']['R5'][t]['variaveis']]
    assert not set(nomes('B')) & set(m.FAMILIA_SANCAO) and 'sancao_vigente' in nomes('C') and 'raro' not in nomes('C')
    assert set(nomes('B')) >= {'log1p_contratos', 'log1p_valor', 'cnpj_divergente'}
    assert r['lambda']['R5']['A']['escolhido'] in m.LAMBDAS


def test_o_modelo_ordena_melhor_que_o_acaso_e_a_saida_nao_leva_identificador():
    texto = _jsonl(com_ident=True)
    r = m.rodar(m.ler(texto, False), B=50)
    c, a = r['resultados']['R5']['C'], r['resultados']['R5']['A']
    assert c['auc'] > 0.6 and c['auc'] > a['auc']                                         # os fatores da verdade acrescentam ao volume
    assert r['resultados']['R5']['diferencas_auc']['C-A']['ic95_bootstrap_pareado'][0] > 0
    assert set(c['topo']) == {'25', '50', '100', '200'} and len(c['topo']['25']['ic95']) == 2
    bruto = json.dumps(r, ensure_ascii=False)
    assert '12345678' not in bruto and 'EMPRESA TESTE' not in bruto and '"raiz"' not in bruto and '"nome"' not in bruto
    # pontos propostos: a referência é a de maior coeficiente e vale os pontos pedidos
    t = r['coeficientes']['R5']['C']
    ref = [v for v in t['variaveis'] if v['variavel'] == t['referencia']][0]
    assert ref['pontos_propostos'] == pytest.approx(30.0, abs=1e-3)


def test_estrito_usa_f_estrito():
    texto = _jsonl()
    cheio = m.rodar(m.ler(texto, False), B=0)
    estrito = m.rodar(m.ler(texto, True), estrito=True, B=0)
    ve = {v['variavel'] for v in estrito['coeficientes']['R5']['C']['variaveis']}
    vc = {v['variavel'] for v in cheio['coeficientes']['R5']['C']['variaveis']}
    assert 'capital_irrisorio' in vc and 'capital_irrisorio' not in ve and estrito['estrito'] is True


def test_faltando_um_corte_para():
    linhas = [l for l in m.ler(_jsonl(200), False) if l['corte'] != '2024-01-01']
    with pytest.raises(ValueError):
        m.rodar(linhas, B=0)
