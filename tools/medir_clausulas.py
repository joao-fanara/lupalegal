"""Mede tools/clausulas.py num conjunto rotulado e em controles escritos à parte. Só biblioteca padrão; dados ficam fora do Git.

  python tools/medir_clausulas.py corpus TREINO.csv AVALIA.csv [AVALIA.csv ...]   rótulo humano "o documento é citado"
  python tools/medir_clausulas.py controles CONTROLES.json                         [{"rotulo","situacao","texto"}]; situacao "exigida" = positivo

Sai da avaliação a seção que repete o treino ou outra já aceita: metade ou mais das sequências de 5 palavras da menor das duas.
Compara três leituras: antes (regras do piloto), citada (regras novas, sem estado) e exigida (regras novas, só o que o texto exige).
"""
from __future__ import annotations

import csv
import json
import re
import sys
from collections import Counter, defaultdict

import clausulas as c

REPETE = 0.5
ANTES = c.MENCAO | {
    'certidao_protesto': r'\bprotestos?\b',
    'certificado_boas_praticas': r'boas praticas',
    'idoneidade_financeira': c.MENCAO['idoneidade_financeira'].replace('(?<!in)', ''),
    'n_min_max_limitacao_atestados': r'(?:minimo|menos|maximo)(?: de)? (?:<numero>|\d+|dois|duas|tres)(?: \([^)]*\))? (?:atestad|certid)\w+|somatorio de atestad|soma de atestad',
}


def leituras(texto: str) -> dict[str, set[str]]:
    p, a = c.plano(texto), c.achados(texto)
    return {'antes': {k for k, r in ANTES.items() if re.search(r, p)}, 'citada': {x['rotulo'] for x in a},
            'exigida': {x['rotulo'] for x in a if x['estado'] == 'exigida'}}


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


def controles(casos: list[dict]) -> dict:
    r = {}
    for x in casos:
        for m, l in leituras(x['texto']).items():
            chave = r.setdefault(m, {}).setdefault(x['situacao'], {'total': 0, 'lida_como_exigida': 0})
            chave['total'] += 1
            chave['lida_como_exigida'] += x['rotulo'] in l
    return r


if __name__ == '__main__':
    if sys.argv[1] == 'corpus':
        s = corpus(sys.argv[2], sys.argv[3:])
    else:
        with open(sys.argv[2], encoding='utf8') as f:
            s = controles(json.load(f))
    print(json.dumps(s, ensure_ascii=False, indent=1))
