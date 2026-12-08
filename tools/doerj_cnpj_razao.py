"""Grava em `empresa_cnpj_razao` o arquivo de correspondência de tools/receita_razao.py.

    python tools/doerj_cnpj_razao.py SAIDA.csv 2026-10
    python tools/doerj_cnpj_razao.py --exportar NOMES.tsv

--exportar: grava os nomes ainda sem CNPJ no texto (nome_normalizado<TAB>nome), para a busca local.
Correção manual (origem = 'manual'), do SIGA e 'confirmada' (tools/doerj_confirmar_cnpj.py) não são sobrescritas; a atualização mantém a ordem das colunas para que
`origem` só mude depois de as outras lerem o valor antigo. 'aproximada' (nome limpo ou mesmas palavras) pede
conferência na página e fica fora dos vínculos (a confirmação por outra fonte a promove). Aplicar antes as migrações 036 e 049.
"""
from __future__ import annotations

import csv
import sys

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

SQL = ('INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,razao_receita,situacao,uf,criterio,candidatos,edicao,origem) '
       'VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE '
       + ', '.join(f"{c}=IF(origem IN ('manual','siga','confirmada'),{c},VALUES({c}))" for c in ('cnpj', 'razao_receita', 'situacao', 'uf', 'criterio'))
       + ", candidatos=VALUES(candidatos), edicao=IF(origem IN ('manual','siga','confirmada'),edicao,VALUES(edicao))"
       + ", origem=IF(origem IN ('manual','siga','confirmada'),origem,VALUES(origem))")  # o SIGA e a confirmação vencem a Receita


def aplicar(conexao, linhas: list[dict], edicao: str) -> int:
    try:
        with conexao.cursor() as cur:
            for r in linhas:
                cur.execute(SQL, (r['nome_normalizado'], r['cnpj'] or None, r['razao_receita'] or None,
                                  r['situacao'] or None, r['uf'] or None, r['criterio'], int(r['candidatos'] or 0), edicao,
                                  'aproximada' if r.get('origem') == 'aproximada' else 'razao'))
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(linhas)


def sem_cnpj(conexao) -> list[tuple[str, str]]:
    with conexao.cursor() as cur:
        cur.execute('SELECT nome_normalizado, MIN(nome) FROM contratacao_empresa WHERE cnpj IS NULL GROUP BY nome_normalizado')
        return list(cur.fetchall())


def main() -> int:
    a = sys.argv[1:]
    c = ligar()
    try:
        if len(a) == 2 and a[0] == '--exportar':
            with open(a[1], 'w', encoding='utf-8', newline='') as f:
                for nn, nome in sem_cnpj(c):
                    f.write(f'{nn}\t{nome}\n')
            print('nomes sem CNPJ gravados em', a[1])
        elif len(a) == 2:
            with open(a[0], encoding='utf-8', newline='') as f:
                print(aplicar(c, list(csv.DictReader(f, delimiter=';')), a[1]), 'linhas gravadas')
        else:
            sys.exit(__doc__)
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
