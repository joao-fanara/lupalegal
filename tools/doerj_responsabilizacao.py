"""Processos de responsabilização de pessoa jurídica (Lei 12.846) lidos dos atos do Diário, para o rótulo de fraude R5 do teste retroativo.

    python tools/doerj_responsabilizacao.py --doerj     # relê os atos do Diário e troca a parte 'doerj'

Fontes: docs/indicios/fontes-rotulo-fraude.md. Aplicar antes a migração 062 (e a 063, que tira as linhas do CGU-PJ).
  Diário: atos com "processo administrativo de responsabilização"; uma linha por CNPJ válido (dígitos verificadores) achado no texto.
          Ato sem CNPJ não grava raiz (é contado e informado). Fase por palavras; data = publicação do ato.
  CGU-PJ: descartado em 09/12/2026. A coluna Entidade do CGUPJ.csv é o órgão que conduz o processo, não a empresa investigada.

Se a leitura falhar, mantém os dados anteriores e sai com 0 (o cron não para).
Só empresa: nome de pessoa física nunca é gravado (do Diário, só vai o nome com cara de razão social, ao lado do CNPJ).
"""
from __future__ import annotations

import argparse
import re
import sys

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import _CNPJ, cnpj_valido, normalizar
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import _CNPJ, cnpj_valido, normalizar

BUSCA_DOERJ = '"processo administrativo de responsabilização"'
INSERIR = ('INSERT INTO responsabilizacao_pj (fonte,processo,raiz,nome_empresa,assunto,uf,data_instauracao,fase,data_fase,ato_id,casamento)'
           ' VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)')


def fase_ato(texto: str) -> str:
    """Fase do processo pelo texto do ato. Arquivamento e absolvição ganham das outras (o rótulo os exclui)."""
    t = normalizar(texto)
    if re.search(r'arquiv|absolv|improcedencia|extinc[ao]o do processo', t):
        return 'arquivamento'
    if re.search(r'julgamento|penalidade|aplic\w+ (?:a )?(?:multa|sancao)|declar\w+ (?:a )?inidone|condena', t):
        return 'julgamento'
    if re.search(r'instaur|abertura do processo|comissao (?:de )?(?:processante|de inquerito)', t):
        return 'instauracao'
    return 'indefinida'


# Razão social, e não pessoa física (empresário individual tem o nome da pessoa na razão social): só entra o nome com forma de sociedade.
_FORMA_EMPRESA = re.compile(r'\b(?:LTDA|S\.? ?/? ?A\.?|EIRELI|EPP|MEI|CIA|COMPANHIA|SOCIEDADE|ASSOCIA[CÇ][AÃ]O|FUNDA[CÇ][AÃ]O|COOPERATIVA|'
                            r'CONSORCIO|CONS[OÓ]RCIO|INSTITUTO|EMPRESA|COM[EÉ]RCIO|SERVI[CÇ]OS|CONSTRU[CÇ][AÃ]O|ENGENHARIA|EMPREENDIMENTOS)\b', re.I)
_ANTES_DO_CNPJ = re.compile(r'(?:[,;:(\-–]\s*)?(?:inscrit[ao]s?\s+)?(?:(?:no|sob)\s+(?:o\s+)?)?(?:CNPJ(?:/MF)?\s*)?(?:sob\s+(?:o\s+)?)?(?:n[º°o.]*\s*)?:?\s*$', re.I)
_PALAVRA_NOME = re.compile(r"^[A-ZÀ-Ý0-9&.'/-]+$")
_LIGACAO = {'DE', 'DA', 'DO', 'DAS', 'DOS', 'E', '&'}


def razao_antes(texto: str, inicio: int) -> str:
    """O nome em maiúsculas logo antes de um CNPJ (até 8 palavras), só se tiver forma de empresa; senão ''. Nunca nome de pessoa."""
    trecho = texto[max(0, inicio - 160):inicio]
    trecho = _ANTES_DO_CNPJ.sub('', trecho).rstrip(' ,;:-–(')
    palavras = []
    for p in reversed(trecho.split()):
        if _PALAVRA_NOME.match(p) or p.upper() in _LIGACAO and p.isupper():
            palavras.append(p)
            if len(palavras) == 8:
                break
        else:
            break
    nome = ' '.join(reversed(palavras)).strip(' .,;-')
    return nome[:300] if _FORMA_EMPRESA.search(nome) else ''


def linhas_doerj(atos) -> tuple[list[tuple], dict]:
    """atos: (id, data_pub 'AAAA-MM-DD', texto) -> (tuplas de responsabilizacao_pj, contagens). Uma linha por CNPJ válido do ato;
    ato sem CNPJ não grava nada (conta em sem_cnpj). Atos com mais de 5 CNPJs entram, mas contam em muitos_cnpjs, para conferir a mão."""
    saida, c = [], {'atos': 0, 'sem_cnpj': 0, 'muitos_cnpjs': 0, 'cnpjs': 0}
    for ato_id, data_pub, texto in atos:
        c['atos'] += 1
        fase, achados = fase_ato(texto or ''), {}
        for m in _CNPJ.finditer(texto or ''):
            cnpj = ''.join(m.groups())
            if cnpj_valido(cnpj) and cnpj not in achados:
                achados[cnpj] = razao_antes(texto, m.start())
        if not achados:
            c['sem_cnpj'] += 1
            continue
        c['muitos_cnpjs'] += len(achados) > 5
        for cnpj, nome in achados.items():
            c['cnpjs'] += 1
            saida.append(('doerj', str(ato_id)[:60], cnpj[:8], nome, 'Processo administrativo de responsabilização (Lei 12.846)', None,
                          str(data_pub) if fase == 'instauracao' else None, fase, str(data_pub), str(ato_id), 'cnpj'))
    return saida, c


def carregar_doerj(conexao) -> dict:
    """Relê os atos e troca as linhas 'doerj' numa transação só (os dados anteriores ficam se algo falhar)."""
    with conexao.cursor() as cur:
        cur.execute('SELECT a.id, a.data_pub, b.texto FROM atos a JOIN ato_corpo b ON b.ato_id = a.id'
                    ' WHERE MATCH(b.texto) AGAINST (%s IN BOOLEAN MODE)', (BUSCA_DOERJ,))
        atos = cur.fetchall()
    tuplas, c = linhas_doerj(atos)
    with conexao.cursor() as cur:
        cur.execute("DELETE FROM responsabilizacao_pj WHERE fonte = 'doerj'")
        cur.executemany(INSERIR, tuplas)
    conexao.commit()
    c['linhas'] = len(tuplas)
    c['raizes'] = len({t[2] for t in tuplas})
    c['arquivamento'] = sum(1 for t in tuplas if t[7] == 'arquivamento')
    return c


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--doerj', action='store_true')
    a = p.parse_args()
    if not a.doerj:
        sys.exit(__doc__)
    c = ligar()
    try:
        print('Diário:', carregar_doerj(c))
    except Exception as erro:
        c.rollback()
        print(f'Diário (responsabilização) FALHOU ({type(erro).__name__}: {erro}); mantidos os dados anteriores.', file=sys.stderr)
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
