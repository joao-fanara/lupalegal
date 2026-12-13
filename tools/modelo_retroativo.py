#!/usr/bin/env python3
"""Modelo ajustado nos cortes de 2022 e 2023 e conferido no de 2024 (docs/indicios/teste-retroativo.md, seção 9).

    php tools/teste_retroativo.php --matriz > $TRABALHO/matriz.jsonl      # no servidor; o JSONL não sai de lá
    python3 tools/modelo_retroativo.py $TRABALHO/matriz.jsonl [--estrito] [--boot 1000] [--semente 20240101]

Só biblioteca padrão (Python 3.9; o servidor não tem numpy). Lê o JSONL (arquivo ou stdin) com uma linha por empresa e corte, sem identificador, e
imprime JSON só de agregados. Os pesos que sair daqui são PROPOSTA para o usuário decidir; nada entra na fila.

Pergunta: um modelo ajustado em 2022 e 2023 ordena a fraude (R5) e a sanção (R1) de 2024 melhor que o número de contratos, que a fila de hoje e que o
acaso, descontado o volume? Modelos: A só volume; B volume mais fatores sem os de histórico de punição; C volume mais todos os fatores.
"""
from __future__ import annotations

import argparse
import json
import math
import random
import sys

FAIXAS = ['1', '2-3', '4-9', '10-29', '30+']      # as mesmas de RT_FAIXAS (tools/teste_retroativo.php)
TOPOS = (25, 50, 100, 200)
LAMBDAS = (0.01, 0.1, 1.0, 10.0)
MIN_POSITIVOS = 5                                 # fator com menos positivos-com-fator no treino fica fora
# Fatores que existem por causa de uma punição (RT_SANCAO do PHP): saem do modelo B, que mede o que o cadastro e o comportamento dizem sozinhos.
FAMILIA_SANCAO = ('sancao_vigente', 'sancao_anterior', 'sancao_outro_ente', 'condenada_lei_12846', 'socio_sancionado', 'sucede_sancionada')
CORTES_TREINO = ('2022-01-01', '2023-01-01')
CORTE_TESTE = '2024-01-01'
VOLUME = ('log1p_contratos', 'log1p_valor')


def faixa(n):
    """Faixa de volume (rt_faixa)."""
    return '1' if n <= 1 else '2-3' if n <= 3 else '4-9' if n <= 9 else '10-29' if n <= 29 else '30+'


# ---------------------------------------------------------------- medidas (fiéis às rt_* do PHP)

def wilson(k, n):
    """Intervalo de Wilson 95% (rt_wilson); k pode ser fracionário."""
    if n <= 0:
        return [None, None]
    z = 1.96
    p = k / n
    d = 1 + z * z / n
    c = (p + z * z / (2 * n)) / d
    m = z * math.sqrt(p * (1 - p) / n + z * z / (4 * n * n)) / d
    return [max(0.0, c - m), min(1.0, c + m)]


def auc(p, y):
    """Área sob a ROC (Mann-Whitney, posto médio nos empates; rt_auc). None sem os dois grupos."""
    ordem = sorted(range(len(y)), key=lambda i: p[i])
    n = len(ordem)
    soma = 0.0
    pos = 0
    i = 0
    while i < n:
        j = i
        while j + 1 < n and p[ordem[j + 1]] == p[ordem[i]]:
            j += 1
        posto = (i + j) / 2 + 1
        for x in range(i, j + 1):
            if y[ordem[x]]:
                soma += posto
                pos += 1
        i = j + 1
    neg = n - pos
    return (soma - pos * (pos + 1) / 2) / (pos * neg) if pos and neg else None


def auc_faixas(p, y, fx):
    """AUC em cada faixa de volume e a média ponderada pelos pares positivo x negativo (rt_auc_faixas); faixa sem os dois grupos não entra."""
    saida = {'faixas': {}}
    soma = 0.0
    pares = 0
    for f in FAIXAS:
        idx = [i for i in range(len(y)) if fx[i] == f]
        yf = [y[i] for i in idx]
        pos = sum(yf)
        pp = pos * (len(yf) - pos)
        a = auc([p[i] for i in idx], yf)
        saida['faixas'][f] = {'n': len(idx), 'positivos': pos, 'pares': pp, 'auc': a}
        if a is not None:
            soma += a * pp
            pares += pp
    saida['media_ponderada'] = soma / pares if pares else None
    return saida


def topo(p, y, k):
    """Acertos nos k primeiros por pontuação; o grupo empatado na fronteira entra pela parte esperada (rt_topo)."""
    ordem = sorted(range(len(y)), key=lambda i: -p[i])
    n = len(ordem)
    k = min(k, n)
    acertos = 0.0
    falta = k
    i = 0
    while i < n and falta > 0:
        j = i
        h = 0
        while j < n and p[ordem[j]] == p[ordem[i]]:
            h += y[ordem[j]]
            j += 1
        tam = j - i
        toma = min(tam, falta)
        acertos += h * toma / tam
        falta -= toma
        i = j
    return {'k': k, 'acertos': acertos, 'precisao': acertos / k if k else None, 'ic95': wilson(acertos, k)}


def _grupos(p):
    """Índice de grupo de empate (0, 1, ...) em ordem crescente da pontuação, e o número de grupos."""
    ordem = sorted(range(len(p)), key=lambda i: p[i])
    g = [0] * len(p)
    atual = -1
    ant = None
    for i in ordem:
        if atual < 0 or p[i] != ant:
            atual += 1
            ant = p[i]
        g[i] = atual
    return g, atual + 1


def _auc_grupos(g, ng, y, idx):
    """AUC da reamostra idx pelos grupos de empate (igual a auc() com posto médio)."""
    pos = [0] * ng
    neg = [0] * ng
    for i in idx:
        if y[i]:
            pos[g[i]] += 1
        else:
            neg[g[i]] += 1
    P = sum(pos)
    N = sum(neg)
    if not P or not N:
        return None
    acima = 0.0
    soma = 0.0
    for k in range(ng):
        soma += pos[k] * (acima + neg[k] / 2)
        acima += neg[k]
    return soma / (P * N)


def _pct(v, q):
    v = sorted(v)
    pos = q * (len(v) - 1)
    lo = int(math.floor(pos))
    hi = min(lo + 1, len(v) - 1)
    return v[lo] + (v[hi] - v[lo]) * (pos - lo)


def bootstrap(scores, y, pares, B, semente):
    """IC 95% (percentil) da AUC de cada pontuação e da diferença de cada par, com as MESMAS reamostragens (pareado). Semente fixa."""
    n = len(y)
    rng = random.Random(semente)
    gs = {nome: _grupos(p) for nome, p in scores.items()}
    aucs = {nome: [] for nome in scores}
    difs = {par: [] for par in pares}
    base = list(range(n))
    for _ in range(B):
        idx = rng.choices(base, k=n)
        a = {nome: _auc_grupos(g, ng, y, idx) for nome, (g, ng) in gs.items()}
        if any(v is None for v in a.values()):
            continue
        for nome, v in a.items():
            aucs[nome].append(v)
        for (x, z) in pares:
            difs[(x, z)].append(a[x] - a[z])
    ic = lambda v: [_pct(v, 0.025), _pct(v, 0.975)] if v else [None, None]
    return {nome: ic(v) for nome, v in aucs.items()}, {par: ic(v) for par, v in difs.items()}


# ---------------------------------------------------------------- regressão logística com L2 (Newton, só biblioteca padrão)

def _sigmoide(z):
    if z >= 0:
        return 1.0 / (1.0 + math.exp(-z))
    e = math.exp(z)
    return e / (1.0 + e)


def _resolver(A, b):
    """Resolve A x = b por eliminação de Gauss com pivô parcial (A pequena e positiva definida)."""
    n = len(b)
    M = [list(A[i]) + [b[i]] for i in range(n)]
    for c in range(n):
        piv = max(range(c, n), key=lambda r: abs(M[r][c]))
        if abs(M[piv][c]) < 1e-12:
            raise ValueError('matriz singular')
        M[c], M[piv] = M[piv], M[c]
        for r in range(c + 1, n):
            f = M[r][c] / M[c][c]
            if f:
                for k in range(c, n + 1):
                    M[r][k] -= f * M[c][k]
    x = [0.0] * n
    for i in range(n - 1, -1, -1):
        x[i] = (M[i][n] - sum(M[i][k] * x[k] for k in range(i + 1, n))) / M[i][i]
    return x


def _entradas(linha, colunas):
    """Entradas não nulas (índice de coluna, valor) de uma linha: o volume (sempre) e os fatores presentes."""
    e = [(0, linha['_v'][0]), (1, linha['_v'][1])]
    for nome in linha['_f']:
        j = colunas.get(nome)
        if j is not None:
            e.append((j, 1.0))
    return e


def ajustar(linhas, fatores, lam, iteracoes=40):
    """Ajusta a logística com L2 (lam) sobre as colunas padronizadas pela média e desvio das PRÓPRIAS linhas. Intercepto sem penalidade.

    Devolve o modelo {nomes, mu, sigma, b0, beta, coef} (coef na escala original: razão de chances = exp(coef)). Coluna sem variação é descartada ('sem_variacao').
    """
    nomes = list(VOLUME) + list(fatores)
    n = len(linhas)
    y = [l['y'] for l in linhas]
    colunas = {nome: 2 + k for k, nome in enumerate(fatores)}
    ent = [_entradas(l, colunas) for l in linhas]
    p_ = len(nomes)
    mu = [0.0] * p_
    for e in ent:
        for j, v in e:
            mu[j] += v
    mu = [m / n for m in mu]
    var = [0.0] * p_
    for e in ent:
        vistos = {j: v for j, v in e}
        for j in range(p_):
            var[j] += (vistos.get(j, 0.0) - mu[j]) ** 2
    sigma = [math.sqrt(v / n) for v in var]
    ativas = [j for j in range(p_) if sigma[j] > 1e-12]
    pos = {j: 1 + k for k, j in enumerate(ativas)}          # posição na parametrização [intercepto, colunas ativas]
    m = len(ativas) + 1
    taxa = sum(y) / n
    theta = [math.log(taxa / (1 - taxa)) if 0 < taxa < 1 else 0.0] + [0.0] * (m - 1)

    def eta_e_obj(th):
        gam = [th[pos[j]] / sigma[j] for j in ativas]
        c = th[0] - sum(th[pos[j]] * mu[j] / sigma[j] for j in ativas)
        g = dict(zip(ativas, gam))
        etas = [c + sum(g[j] * v for j, v in e if j in g) for e in ent]
        ll = sum(math.log1p(math.exp(-z)) if y[i] else math.log1p(math.exp(z)) for i, z in enumerate(etas)) if all(abs(z) < 700 for z in etas) else float('inf')
        return etas, ll + 0.5 * lam * sum(th[k] ** 2 for k in range(1, m))

    etas, obj = eta_e_obj(theta)
    for _ in range(iteracoes):
        W = R = 0.0
        Wj = [0.0] * p_
        Rj = [0.0] * p_
        Wjk = [[0.0] * p_ for _ in range(p_)]
        for i, e in enumerate(ent):
            pr = _sigmoide(etas[i])
            w = pr * (1 - pr)
            r = y[i] - pr
            W += w
            R += r
            for a, (ja, va) in enumerate(e):
                Wj[ja] += w * va
                Rj[ja] += r * va
                for (jb, vb) in e[a:]:
                    Wjk[min(ja, jb)][max(ja, jb)] += w * va * vb
        H = [[0.0] * m for _ in range(m)]
        grad = [0.0] * m
        H[0][0] = W
        grad[0] = R
        for j in ativas:
            a = pos[j]
            H[0][a] = H[a][0] = (Wj[j] - mu[j] * W) / sigma[j]
            grad[a] = (Rj[j] - mu[j] * R) / sigma[j] - lam * theta[a]
            for k in ativas:
                if k < j:
                    continue
                b = pos[k]
                jk = Wjk[j][k]
                h = (jk - mu[k] * Wj[j] - mu[j] * Wj[k] + mu[j] * mu[k] * W) / (sigma[j] * sigma[k])
                H[a][b] = H[b][a] = h
            H[a][a] += lam
        passo = _resolver(H, grad)
        t = 1.0
        while True:
            novo = [theta[k] + t * passo[k] for k in range(m)]
            etas_n, obj_n = eta_e_obj(novo)
            if obj_n <= obj + 1e-9 or t < 1e-4:
                break
            t /= 2
        theta, etas, obj = novo, etas_n, obj_n
        if max(abs(t * d) for d in passo) < 1e-8:
            break
    beta = [0.0] * p_
    for j in ativas:
        beta[j] = theta[pos[j]]
    coef = [beta[j] / sigma[j] if j in pos else 0.0 for j in range(p_)]
    b0 = theta[0] - sum(beta[j] * mu[j] / sigma[j] for j in ativas)
    return {'nomes': nomes, 'mu': mu, 'sigma': sigma, 'b0': b0, 'beta': beta, 'coef': coef, 'colunas': colunas,
            'sem_variacao': [nomes[j] for j in range(p_) if j not in pos]}


def prever(modelo, linhas):
    """Log-odds de cada linha (a ordem é tudo o que as medidas usam)."""
    cs = modelo['colunas']
    coef = modelo['coef']
    return [modelo['b0'] + sum(coef[j] * v for j, v in _entradas(l, cs)) for l in linhas]


# ---------------------------------------------------------------- dados

def ler(fonte, estrito):
    """Lê o JSONL e prepara cada linha: volume em log1p, fatores presentes (f ou f_estrito) e os rótulos. Sem identificador em lugar nenhum."""
    chave = 'f_estrito' if estrito else 'f'
    saida = []
    for texto in fonte:
        texto = texto.strip()
        if not texto:
            continue
        d = json.loads(texto)
        saida.append({'corte': d['corte'], 'faixa': d.get('faixa') or faixa(int(d['n_contratos'])), 'n': int(d['n_contratos']),
                      '_v': [math.log1p(d['n_contratos']), math.log1p(d['valor'])], '_f': sorted(k for k, v in d[chave].items() if v),
                      'todos': sorted(d[chave].keys()), 'R1': int(d['R1']), 'R5': int(d['R5']),
                      'fila_com': d['pontos_fila_estrito_com_sancao' if estrito and 'pontos_fila_estrito_com_sancao' in d else 'pontos_fila_completo_com_sancao'],
                      'fila_sem': d['pontos_fila_estrito_sem_sancao' if estrito and 'pontos_fila_estrito_sem_sancao' in d else 'pontos_fila_completo_sem_sancao']})
    return saida


def _com_rotulo(linhas, rotulo):
    return [dict(l, y=l[rotulo]) for l in linhas]


def fatores_do_treino(treino, rotulo):
    """(mantidos, fora): fator com menos de MIN_POSITIVOS positivos-com-fator no treino fica fora (a lista explica por quê)."""
    todos = sorted({f for l in treino for f in l['todos']})
    cont = {f: 0 for f in todos}
    for l in treino:
        if l[rotulo]:
            for f in l['_f']:
                cont[f] += 1
    mantidos = [f for f in todos if cont[f] >= MIN_POSITIVOS]
    fora = [{'fator': f, 'positivos_com_fator': cont[f]} for f in todos if cont[f] < MIN_POSITIVOS]
    return mantidos, fora


def _tabela_coef(modelo, ref, pontos_ref):
    """Coeficiente, razão de chances e a tradução para pontos (coef ÷ coef da referência × pontos_ref), só como proposta."""
    fat = [(nome, c) for nome, c in zip(modelo['nomes'], modelo['coef']) if nome not in VOLUME]
    if ref is None and fat:
        ref = max(fat, key=lambda x: x[1])[0]
    cref = dict(fat).get(ref)
    linhas = []
    for nome, c, b in zip(modelo['nomes'], modelo['coef'], modelo['beta']):
        e = {'variavel': nome, 'coef': c, 'razao_chances': math.exp(c) if abs(c) < 700 else None, 'coef_padronizado': b}
        e['pontos_propostos'] = None if nome in VOLUME or not cref or cref <= 0 else c / cref * pontos_ref
        linhas.append(e)
    return {'referencia': ref, 'pontos_da_referencia': pontos_ref, 'intercepto': modelo['b0'], 'variaveis': linhas,
            'sem_variacao': modelo['sem_variacao']}


def _arredondar(v, casas=4):
    if isinstance(v, float):
        return round(v, casas)
    if isinstance(v, dict):
        return {k: _arredondar(x, casas) for k, x in v.items()}
    if isinstance(v, (list, tuple)):
        return [_arredondar(x, casas) for x in v]
    return v


def rodar(linhas, estrito=False, B=1000, semente=20240101, ref=None, pontos_ref=30.0, lambdas=LAMBDAS):
    """O experimento inteiro. A linha de 2024 só entra nas medidas (depois de tudo ajustado); o treino e a escolha de lambda não a leem."""
    t22 = [l for l in linhas if l['corte'] == CORTES_TREINO[0]]
    t23 = [l for l in linhas if l['corte'] == CORTES_TREINO[1]]
    teste = [l for l in linhas if l['corte'] == CORTE_TESTE]
    if not (t22 and t23 and teste):
        raise ValueError('faltam linhas de algum corte (2022, 2023 ou 2024)')
    treino = t22 + t23
    saida = {'estrito': estrito, 'semente': semente, 'reamostragens': B, 'treino': list(CORTES_TREINO), 'teste': CORTE_TESTE,
             'n': {c: sum(1 for l in linhas if l['corte'] == c) for c in CORTES_TREINO + (CORTE_TESTE,)},
             'familia_sancao': list(FAMILIA_SANCAO), 'lambdas_testados': list(lambdas), 'rotulos': {}, 'fatores_fora': {}, 'lambda': {},
             'resultados': {}, 'coeficientes': {}}
    pares = [('B', 'A'), ('C', 'A'), ('C', 'B'), ('B', 'fila_sem_sancao'), ('C', 'fila_com_sancao'), ('B', 'n_contratos')]
    for rotulo in ('R5', 'R1'):
        saida['rotulos'][rotulo] = {c: sum(l[rotulo] for l in linhas if l['corte'] == c) for c in saida['n']}
        mantidos, fora = fatores_do_treino(treino, rotulo)
        saida['fatores_fora'][rotulo] = fora
        conjuntos = {'A': [], 'B': [f for f in mantidos if f not in FAMILIA_SANCAO], 'C': mantidos}
        lam_esc, modelos = {}, {}
        for nome, fat in conjuntos.items():
            valid = {}
            for lam in lambdas:
                m = ajustar(_com_rotulo(t22, rotulo), fat, lam)
                valid[lam] = auc(prever(m, t23), [l[rotulo] for l in t23])
            utes = [(a, lam) for lam, a in valid.items() if a is not None]
            esc = max(utes, key=lambda x: (x[0], -x[1]))[1] if utes else 1.0     # empate: o menor lambda
            lam_esc[nome] = {'escolhido': esc, 'auc_validacao_2023': {str(k): v for k, v in valid.items()}}
            modelos[nome] = ajustar(_com_rotulo(treino, rotulo), fat, esc)
        saida['lambda'][rotulo] = lam_esc
        # --- a partir daqui, 2024 ---
        y = [l[rotulo] for l in teste]
        fx = [l['faixa'] for l in teste]
        scores = {nome: prever(m, teste) for nome, m in modelos.items()}
        scores['fila_com_sancao'] = [float(l['fila_com']) for l in teste]
        scores['fila_sem_sancao'] = [float(l['fila_sem']) for l in teste]
        scores['n_contratos'] = [float(l['n']) for l in teste]
        ic_auc, ic_dif = bootstrap(scores, y, pares, B, semente) if B > 0 else ({}, {})
        res = {}
        for nome, p in scores.items():
            res[nome] = {'auc': auc(p, y), 'auc_ic95_bootstrap': ic_auc.get(nome), 'auc_dentro_das_faixas': auc_faixas(p, y, fx),
                         'topo': {str(k): topo(p, y, k) for k in TOPOS if k <= len(y)}}
        res['diferencas_auc'] = {x + '-' + z: {'diferenca': (res[x]['auc'] - res[z]['auc']) if res[x]['auc'] is not None and res[z]['auc'] is not None else None,
                                               'ic95_bootstrap_pareado': ic_dif.get((x, z))} for (x, z) in pares}
        res['diferencas_auc_dentro_das_faixas'] = {x + '-' + z: (res[x]['auc_dentro_das_faixas']['media_ponderada'] - res[z]['auc_dentro_das_faixas']['media_ponderada'])
                                                   if None not in (res[x]['auc_dentro_das_faixas']['media_ponderada'], res[z]['auc_dentro_das_faixas']['media_ponderada']) else None
                                                   for (x, z) in pares}
        res['taxa_base'] = sum(y) / len(y)
        saida['resultados'][rotulo] = res
        saida['coeficientes'][rotulo] = {nome: _tabela_coef(modelos[nome], ref, pontos_ref) for nome in ('B', 'C')}
    saida['avisos'] = [
        'Os pontos propostos são proposta para o usuário decidir; este modelo mede, não entra na fila.',
        'Poucos positivos por corte (dezenas): os intervalos são largos e a diferença entre modelos só vale se o IC não cruzar zero.',
        'Rótulos medem punição, não fraude, e são piso. R5 junta sanção com motivo de fraude, responsabilização do Diário e CEIS/CNEP (a fonte d perde as vencidas).',
        'O modo completo traz a foto atual da Receita (vazamento possível); --estrito usa só fatores cortáveis pela data.',
        'Modelo B tira a família de sanção (' + ', '.join(FAMILIA_SANCAO) + '); modelo C a mantém, e os fatores de histórico são em parte circulares com o rótulo.',
        'Fatores com menos de %d positivos-com-fator no treino ficam fora; lambda escolhido treinando em 2022 e avaliando a AUC em 2023.' % MIN_POSITIVOS,
        'Fila de referência: pontos do modo %s da matriz.' % ('estrito' if estrito else 'completo')]
    return _arredondar(saida)


def principal(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    ap.add_argument('arquivo', nargs='?', default='-', help='JSONL da matriz (padrão: entrada padrão)')
    ap.add_argument('--estrito', action='store_true', help='usa f_estrito (sem a foto atual da Receita)')
    ap.add_argument('--boot', type=int, default=1000, help='reamostragens do bootstrap (padrão 1000)')
    ap.add_argument('--semente', type=int, default=20240101)
    ap.add_argument('--ref', default=None, help='fator de referência da tradução em pontos (padrão: o de maior coeficiente)')
    ap.add_argument('--pontos-ref', type=float, default=30.0, help='pontos do fator de referência (padrão 30, o maior peso de hoje)')
    a = ap.parse_args(argv)
    fonte = sys.stdin if a.arquivo == '-' else open(a.arquivo, encoding='utf-8')
    with fonte:
        linhas = ler(fonte, a.estrito)
    r = rodar(linhas, a.estrito, a.boot, a.semente, a.ref, a.pontos_ref)
    if hasattr(sys.stdout, 'reconfigure'):
        sys.stdout.reconfigure(encoding='utf-8')
    print(json.dumps(r, ensure_ascii=False, indent=2))
    return 0


if __name__ == '__main__':
    sys.exit(principal())
