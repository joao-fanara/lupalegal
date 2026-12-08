"""Confere o catálogo de indícios: estrutura e cobertura de todos os fatores do score de app/Empresas.php.

Uso: python docs/indicios/validar.py [--json CAMINHO]   (sai com código 1 e lista os problemas, se houver)
Com --json, e só se a validação passar, grava o fundamento de cada fator (app/indicios.json, lido por Empresas::fundamento).
"""
import json
import re
import sys
from pathlib import Path

import yaml

RAIZ = Path(__file__).resolve().parents[2]
GRAUS = {'lei', 'jurisprudencia', 'auditoria', 'estudo', 'opiniao'}
VALIDACAO = {'forte', 'media', 'fraca', 'nenhuma'}
SITUACAO = {'implementado', 'parcial', 'lacuna', 'fora_de_alcance'}
CAMPOS = ['id', 'nome', 'roteiro', 'sinais', 'dados', 'regra', 'falsos_positivos', 'evidencia', 'validacao', 'fatores', 'situacao', 'referencias']


def chaves_do_score(php: str) -> set[str]:
    """Chaves de PESOS e PESOS_CONTRATO (estas com prefixo 'contrato:')."""
    def bloco(nome):
        m = re.search(r'public const ' + nome + r' = \[(.*?)\n    \];', php, re.S)
        return set(re.findall(r"^\s+'([a-z_0-9]+)'\s*=>", m.group(1), re.M))
    return bloco('PESOS') | {'contrato:' + k for k in bloco('PESOS_CONTRATO')}


def problemas(catalogo: dict, score: set[str]) -> list[str]:
    erros, ids, citados = [], set(), set()
    for t in catalogo['tipologias']:
        tid = t.get('id', '?')
        erros += [f'{tid}: falta {c}' for c in CAMPOS if c not in t]
        if tid in ids:
            erros.append(f'{tid}: id repetido')
        ids.add(tid)
        if t.get('evidencia') not in GRAUS: erros.append(f'{tid}: evidencia inválida')
        if t.get('validacao') not in VALIDACAO: erros.append(f'{tid}: validacao inválida')
        if t.get('situacao') not in SITUACAO: erros.append(f'{tid}: situacao inválida')
        if not all(isinstance(x, str) for x in t.get('falsos_positivos') or []):
            erros.append(f'{tid}: falsos_positivos tem item que não é texto (aspas faltando por causa de ":" ou " #"?)')
        for r in t.get('referencias') or []:
            if r.get('grau') not in GRAUS or not isinstance(r.get('conferido'), bool) or not r.get('ref'):
                erros.append(f'{tid}: referência malformada: {r}')
        for f in t.get('fatores') or []:
            if f in citados:
                erros.append(f'{tid}: fator {f} citado em mais de uma tipologia')
            citados.add(f)
            if not f.startswith('tempo:') and f not in score:
                erros.append(f'{tid}: fator {f} não existe em app/Empresas.php')
    erros += [f'fator {f} do score sem tipologia no catálogo' for f in sorted(score - citados)]
    return erros


def fundamentos(catalogo: dict) -> dict:
    """Um item por fator do score (os 'tempo:' ficam fora), com no máximo 3 referências conferidas."""
    saida = {}
    for t in catalogo['tipologias']:
        refs = [{'ref': r['ref'], 'url': r.get('url') or None} for r in t['referencias'] if r['conferido']][:3]
        for f in t['fatores']:
            if not f.startswith('tempo:'):
                saida[f] = {'tipologia': t['id'], 'nome': t['nome'], 'evidencia': t['evidencia'], 'validacao': t['validacao'],
                            'referencias': refs, 'falsos_positivos': list(t['falsos_positivos']), 'nota': t.get('nota') or None}
    return {'fonte': 'docs/indicios/catalogo.yml', 'fatores': saida}


if __name__ == '__main__':
    score = chaves_do_score((RAIZ / 'app' / 'Empresas.php').read_text(encoding='utf-8'))
    assert 'fracionamento' in score and 'contrato:prazo_curto' in score, 'leitura dos pesos falhou'
    # autoteste: um fator inexistente e um fator do score sem tipologia têm de ser acusados
    assert problemas({'tipologias': [{**dict.fromkeys(CAMPOS, []), 'id': 'X', 'evidencia': 'lei', 'validacao': 'fraca',
                                      'situacao': 'lacuna', 'fatores': ['nao_existe']}]}, {'fracionamento'}) == [
        'X: fator nao_existe não existe em app/Empresas.php', 'fator fracionamento do score sem tipologia no catálogo']
    # autoteste da geração: 'contrato:' vira chave, 'tempo:' some, só referência conferida entra
    _g = fundamentos({'tipologias': [{'id': 'X', 'nome': 'n', 'evidencia': 'lei', 'validacao': 'fraca', 'falsos_positivos': ['a'],
                                      'fatores': ['contrato:x', 'tempo:y'], 'referencias': [{'ref': 'r', 'conferido': True}, {'ref': 's', 'conferido': False}]}]})
    assert list(_g['fatores']) == ['contrato:x'] and _g['fatores']['contrato:x']['referencias'] == [{'ref': 'r', 'url': None}]
    catalogo = yaml.safe_load((Path(__file__).parent / 'catalogo.yml').read_text(encoding='utf-8'))
    erros = problemas(catalogo, score)
    print('\n'.join(erros) or f'ok: {len(score)} fatores do score cobertos')
    if not erros and '--json' in sys.argv:
        destino = Path(sys.argv[sys.argv.index('--json') + 1])
        destino.write_text(json.dumps(fundamentos(catalogo), ensure_ascii=False, indent=1, sort_keys=True) + chr(10), encoding='utf-8')
        print(f'gravado: {destino}')
    sys.exit(1 if erros else 0)
