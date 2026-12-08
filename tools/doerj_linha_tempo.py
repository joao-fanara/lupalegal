"""Grava em `empresa_evento` (migração 050) o CSV de tools/receita_linha_tempo.py.

    ssh hostgator-fanara "cd ~/doerj && .../python tools/doerj_linha_tempo.py -" < LINHA-TEMPO.csv

Substitui tudo numa transação. O CSV tem DADO PESSOAL (nome de sócio, CPF mascarado): só é aceito pela entrada padrão
("-"), para ir da máquina local direto ao banco pela conexão SSH, SEM ARQUIVO NO SERVIDOR.
"""
from __future__ import annotations

import csv
import io
import re
import sys

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

TIPOS = ('abertura', 'situacao', 'socio_entrada', 'socio_saida', 'sede', 'natureza', 'razao')
DATA = re.compile(r'\d{4}-\d{2}-\d{2}')


def aplicar(conexao, linhas: list[dict]) -> int:
    def d(v):
        v = (v or '').strip()
        return v if DATA.fullmatch(v) else None

    def t(v, n):
        return (v or '').strip()[:n] or None

    dados = [(l['raiz'], l['tipo'], d(l.get('data')), d(l.get('data_min')), (l.get('edicao') or '')[:10], t(l.get('pessoa'), 255),
              t(l.get('cpf_mascarado'), 20), t(l.get('qualificacao'), 120), t(l.get('de'), 300), t(l.get('para'), 300))
             for l in linhas if re.fullmatch(r'\d{8}', l.get('raiz') or '') and l.get('tipo') in TIPOS and l.get('edicao')]
    try:
        with conexao.cursor() as cur:
            cur.execute('DELETE FROM empresa_evento')
            for i in range(0, len(dados), 2000):
                cur.executemany('INSERT INTO empresa_evento (raiz,tipo,data,data_min,edicao,pessoa,cpf_mascarado,qualificacao,de,para)'
                                ' VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)', dados[i:i + 2000])
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(dados)


def main() -> int:
    if len(sys.argv) != 2 or sys.argv[1] != '-':
        sys.exit(__doc__)
    linhas = list(csv.DictReader(io.TextIOWrapper(sys.stdin.buffer, encoding='utf-8', newline=''), delimiter=';'))
    c = ligar()
    try:
        print(aplicar(c, linhas), 'eventos gravados')
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
