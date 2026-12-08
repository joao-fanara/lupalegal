"""Grava em `empresa_doacao` (migração 051) o CSV de tools/tse_doacoes.py.

    ssh hostgator-fanara "cd ~/doerj && .../python tools/doerj_doacoes.py -" < DOACOES.csv

Substitui tudo numa transação. O CSV tem DADO PESSOAL (nome de sócio, CPF mascarado): só é aceito pela entrada padrão
("-"), para ir da máquina local direto ao banco pela conexão SSH, SEM ARQUIVO NO SERVIDOR. Qualquer campo com 11 dígitos
seguidos (CPF completo) aborta tudo, sem gravar nada.
"""
from __future__ import annotations

import csv
import io
import re
import sys
from decimal import Decimal, InvalidOperation

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

TIPOS = ('socio', 'pj', 'candidato')
ERA = ('sim', 'depois', 'incerto')
DATA = re.compile(r'\d{4}-\d{2}-\d{2}')
CPF_COMPLETO = re.compile(r'\d{11}')


class CsvInvalido(ValueError):
    pass


def validar(linhas: list[dict]) -> list[tuple]:
    """Valida o CSV inteiro antes de gravar. Qualquer linha ruim aborta tudo (CSV parcial nunca é gravado)."""
    def t(v, n):
        return (v or '').strip()[:n] or None

    dados = []
    for i, l in enumerate(linhas, 2):
        if any(CPF_COMPLETO.search(v or '') for v in l.values() if isinstance(v, str)):
            raise CsvInvalido(f'linha {i}: sequência de 11 dígitos (CPF completo?); nada foi gravado')
        if not re.fullmatch(r'\d{8}', l.get('raiz') or ''):
            raise CsvInvalido(f'linha {i}: raiz inválida')
        if l.get('tipo') not in TIPOS:
            raise CsvInvalido(f'linha {i}: tipo inválido')
        if l.get('era_socio') not in ERA:
            raise CsvInvalido(f'linha {i}: era_socio inválido')
        if not re.fullmatch(r'\d{4}', l.get('ano') or ''):
            raise CsvInvalido(f'linha {i}: ano inválido')
        data = (l.get('data') or '').strip()
        if data and not DATA.fullmatch(data):
            raise CsvInvalido(f'linha {i}: data inválida')
        valor = (l.get('valor') or '').strip()
        try:
            valor = str(Decimal(valor)) if valor else None
        except InvalidOperation:
            raise CsvInvalido(f'linha {i}: valor inválido') from None
        eleito = (l.get('eleito') or '').strip()
        if eleito not in ('', '0', '1'):
            raise CsvInvalido(f'linha {i}: eleito inválido')
        dados.append((l['raiz'], int(l['ano']), l['tipo'], t(l.get('origem'), 10), t(l.get('doador_nome'), 255), t(l.get('cpf_mascarado'), 20),
                      t(l.get('qualificacao'), 120), l['era_socio'], t(l.get('candidato_nome'), 255), t(l.get('candidato_cargo'), 60),
                      t(l.get('partido'), 20), int(eleito) if eleito else None, t(l.get('situacao'), 40), data or None, valor))
    return dados


def aplicar(conexao, linhas: list[dict]) -> int:
    dados = validar(linhas)   # antes de abrir a transação: erro de validação não toca no banco
    try:
        with conexao.cursor() as cur:
            cur.execute('DELETE FROM empresa_doacao')
            for i in range(0, len(dados), 2000):
                cur.executemany('INSERT INTO empresa_doacao (raiz,ano,tipo,origem,doador_nome,cpf_mascarado,qualificacao,era_socio,candidato_nome,'
                                'candidato_cargo,partido,eleito,situacao,data,valor) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)', dados[i:i + 2000])
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(dados)


def main() -> int:
    if len(sys.argv) != 2 or sys.argv[1] != '-':
        sys.exit(__doc__)
    linhas = list(csv.DictReader(io.TextIOWrapper(sys.stdin.buffer, encoding='utf-8', newline=''), delimiter=';'))
    if not linhas:
        sys.exit('CSV vazio: nada foi gravado')
    c = ligar()
    try:
        print(aplicar(c, linhas), 'doações gravadas')
    except CsvInvalido as e:
        sys.exit(f'ERRO: {e}')
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
