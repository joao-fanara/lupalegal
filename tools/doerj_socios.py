"""Grava em `empresa_socio` (migração 040, só área restrita) o CSV de tools/receita_socios.py.

    ssh hostgator-fanara "cd ~/doerj && .../python tools/doerj_socios.py - 2026-10" < SOCIOS.csv

Substitui tudo numa transação. O CSV tem DADO PESSOAL: só é aceito pela entrada padrão ("-"), para ir da máquina
local direto ao banco pela conexão SSH, SEM ARQUIVO NO SERVIDOR (em 25/11/2026 um pacote com este CSV ficou minutos no
disco da hospedagem por uma falha do script; não pode se repetir).
"""
from __future__ import annotations

import csv
import io
import re
import sys
import unicodedata

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar


def normalizar_nome(nome: str) -> str:
    """A mesma regra de Empresas::nomePessoa (PHP): minúsculas, sem acento, só letras, dígitos e um espaço."""
    s = ''.join(c for c in unicodedata.normalize('NFD', nome.lower()) if unicodedata.category(c) != 'Mn')
    return ' '.join(re.sub(r'[^a-z0-9]+', ' ', s).split())


def aplicar(conexao, linhas: list[dict], edicao: str) -> int:
    dados = [(l['raiz'][:8], l['nome'][:255], normalizar_nome(l['nome'])[:255], (l.get('cpf_mascarado') or '')[:20] or None,
              (l.get('qualificacao') or '')[:120] or None, l.get('entrada') or None, edicao)
             for l in linhas if re.fullmatch(r'\d{8}', l.get('raiz', '')) and l.get('nome')]
    try:
        with conexao.cursor() as cur:
            cur.execute('DELETE FROM empresa_socio')
            for i in range(0, len(dados), 2000):
                cur.executemany('INSERT INTO empresa_socio (raiz,nome,nome_normalizado,cpf_mascarado,qualificacao,entrada,edicao)'
                                ' VALUES (%s,%s,%s,%s,%s,%s,%s)', dados[i:i + 2000])
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(dados)


def main() -> int:
    if len(sys.argv) != 3 or sys.argv[1] != '-':
        sys.exit(__doc__)
    linhas = list(csv.DictReader(io.TextIOWrapper(sys.stdin.buffer, encoding='utf-8', newline=''), delimiter=';'))
    c = ligar()
    try:
        print(aplicar(c, linhas, sys.argv[2]), 'sócios gravados')
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
