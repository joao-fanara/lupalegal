"""Mede tools/clausulas.py num conjunto rotulado e em controles escritos à parte. Só biblioteca padrão; dados ficam fora do Git.

  python tools/medir_clausulas.py corpus TREINO.csv AVALIA.csv [AVALIA.csv ...]   rótulo humano "o documento é citado"
  python tools/medir_clausulas.py casos CASOS.json [CASOS.json ...] [--erros]      [{"id","rotulo","estado","documentos"}]; estados de tools/clausulas.py

Sai da avaliação a seção que repete o treino ou outra já aceita: metade ou mais das sequências de 5 palavras da menor das duas.
Leituras do corpus: antes (regras do piloto), citada (regras novas, sem estado) e exigida (só o que vira alerta).
As contas dos casos estão definidas em docs/indicios/clausulas-criterios.md: positivo mandado para revisão conta como perdido.
"""
from __future__ import annotations

import csv
import json
import re
import sys
from collections import Counter, defaultdict
from math import sqrt
from pathlib import Path

import clausulas as c

REPETE = 0.5
ANTES = c.MENCAO | {
    'certidao_protesto': r'\bprotestos?\b',
    'certificado_boas_praticas': r'boas praticas',
    'idoneidade_financeira': c.MENCAO['idoneidade_financeira'].replace('(?<!in)', ''),
    'n_min_max_limitacao_atestados': r'(?:minimo|menos|maximo)(?: de)? (?:<numero>|\d+|dois|duas|tres)(?: \([^)]*\))? (?:atestad|certid)\w+|somatorio de atestad|soma de atestad',
}


def leituras(texto: str) -> dict[str, set[str]]:
    p, r = c.plano(texto), c.ler_edital([{'nome': 'texto', 'paginas': [texto]}])
    return {'antes': {k for k, x in ANTES.items() if re.search(x, p)}, 'citada': {k for k, v in r['estados'].items() if v['estado'] != c.NAO_CITADO},
            'exigida': {x['exigencia'] for x in r['alertas']}}


def pedacos(texto: str) -> set[int]:
    w = re.findall(r'\w+', c.plano(texto))
    return {hash(tuple(w[i:i + 5])) for i in range(max(len(w) - 4, 1))}


def sem_repeticao(treino: list[str], avalia: list[str]) -> list[int]:
    """Índices de avalia que não repetem o treino nem uma seção já aceita."""
    onde, tam, fica = defaultdict(list), [], []

    def guarda(p):
        for x in p:
            onde[x].append(len(tam))
        tam.append(len(p))
    for t in treino:
        guarda(pedacos(t))
    for i, t in enumerate(avalia):
        p = pedacos(t)
        comum = Counter(d for x in p for d in onde.get(x, ()))
        if all(n < REPETE * min(len(p), tam[d]) for d, n in comum.items()):
            fica.append(i)
            guarda(p)
    return fica


def contar(pares: list[tuple[set[str], set[str]]]) -> dict[str, dict[str, int]]:
    """pares: (certo, lido). Contagem crua por rótulo; taxa com poucos casos engana, por isso não sai daqui."""
    return {k: {'positivos': sum(k in y for y, _ in pares), 'acertos': sum(k in y and k in p for y, p in pares),
                'alarme_falso': sum(k not in y and k in p for y, p in pares), 'nao_viu': sum(k in y and k not in p for y, p in pares)} for k in c.MENCAO}


def ler(caminho: str) -> list[tuple[str, set[str]]]:
    csv.field_size_limit(10**9)
    with open(caminho, encoding='utf8', newline='') as f:
        return [(x['text'], {k for k in c.MENCAO if float(x[k])}) for x in csv.DictReader(f)]


def corpus(treino: str, avalia: list[str]) -> dict:
    a = [x for p in avalia for x in ler(p)]
    fica = sem_repeticao([t for t, _ in ler(treino)], [t for t, _ in a])
    lidas = [(a[i][1], leituras(a[i][0])) for i in fica]
    return {'secoes': len(a), 'sem_repeticao': len(fica), **{m: contar([(y, l[m]) for y, l in lidas]) for m in ('antes', 'citada', 'exigida')}}


ESTADOS = (c.EXIGIDO, c.NEGADO, c.ADIADO, c.INCONCLUSIVO, c.NAO_CITADO)


def wilson(k: int, n: int, z: float = 1.96) -> list[float] | None:
    if not n:
        return None
    p, d = k / n, 1 + z * z / n
    m, h = (p + z * z / 2 / n) / d, z * sqrt(p * (1 - p) / n + z * z / 4 / n / n) / d
    return [round(max(m - h, 0), 4), round(min(m + h, 1), 4)]


def taxa(k: int, n: int) -> dict:
    return {'k': k, 'n': n, 'taxa': round(k / n, 4) if n else None, 'ic95': wilson(k, n)}


def lido(caso: dict) -> tuple[str, bool]:
    """(estado, virou alerta) da exigência perguntada no caso."""
    r = c.ler_edital(caso['documentos'])
    return r['estados'][caso['rotulo']]['estado'], any(x['exigencia'] == caso['rotulo'] for x in r['alertas'])


def resumo(tr: list[tuple[str, str, bool]]) -> dict:
    """tr: (estado certo, estado lido, virou alerta)."""
    pos, neg = [x for x in tr if x[0] == c.EXIGIDO], [x for x in tr if x[0] not in (c.EXIGIDO, c.NAO_CITADO)]
    claros = [x for x in neg if x[0] in (c.NEGADO, c.ADIADO)]
    todos = [x for x in tr if x[0] != c.EXIGIDO]
    tp, fp = sum(x[2] for x in pos), sum(x[2] for x in neg)
    decididos = [x for x in pos if x[1] != c.INCONCLUSIVO]
    return {'tp': tp, 'fn': len(pos) - tp, 'fp': fp, 'tn': len(neg) - fp, 'sensibilidade': taxa(tp, len(pos)), 'alarme_falso': taxa(fp, len(neg)),
            'alarme_falso_negado_adiado': taxa(sum(x[2] for x in claros), len(claros)), 'alarme_falso_com_nao_citado': taxa(sum(x[2] for x in todos), len(todos)),
            'precisao': taxa(tp, tp + sum(x[2] for x in todos)), 'abstencao': taxa(sum(x[1] == c.INCONCLUSIVO for x in tr), len(tr)),
            'sensibilidade_so_decididos': taxa(sum(x[2] for x in decididos), len(decididos)), 'estado_certo': taxa(sum(x[0] == x[1] for x in tr), len(tr))}


def casos(lista: list[dict]) -> dict:
    tr = [(x, *lido(x)) for x in lista]
    trios = [(x['estado'], e, a) for x, e, a in tr]
    por_par = defaultdict(list)
    for x, _, a in tr:
        if x.get('par'):
            por_par[x['par']].append(a == (x['estado'] == c.EXIGIDO))
    return {'total': len(tr), **resumo(trios), 'matriz_certo_lido': {k: {e: sum(t[0] == k and t[1] == e for t in trios) for e in ESTADOS} for k in ESTADOS if any(t[0] == k for t in trios)},
            'por_exigencia': {k: resumo([t for t, x in zip(trios, lista) if x['rotulo'] == k]) for k in c.MENCAO if any(x['rotulo'] == k for x in lista)},
            'pares_inteiros_certos': taxa(sum(all(v) for v in por_par.values()), len(por_par)),
            'erros': [{'id': x['id'], 'rotulo': x['rotulo'], 'certo': x['estado'], 'lido': e, 'alerta': a} for x, e, a in tr if e != x['estado']]}


if __name__ == '__main__':
    if sys.argv[1] == 'corpus':
        s = corpus(sys.argv[2], sys.argv[3:])
    else:
        s = casos([x for p in sys.argv[2:] if p != '--erros' for x in json.loads(Path(p).read_text(encoding='utf8'))])
        if '--erros' not in sys.argv:
            s.pop('erros')
    print(json.dumps(s, ensure_ascii=False, indent=1))
