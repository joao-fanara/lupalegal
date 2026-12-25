"""Itens dos contratos do SIGA (RF-PU-6, AD-PU-2): quantidade e valor unitário do próprio contrato, com o código do item no catálogo.

    python tools/doerj_siga_itens.py --carregar --zip CAMINHO/CONTRATOS.zip

Lê ITENS_CONTRATOS.CSV de dentro do CONTRATOS.zip que o doerj_siga.py já baixou (latin-1, ';', decimal com vírgula), substitui `siga_item`
inteira numa transação e recalcula `siga_item_preco` (mediana do Estado por item e ano). 200 NÃO É SUCESSO: sem o cabeçalho esperado ou com
menos de 100.000 linhas, não grava nada e mantém os dados anteriores. Só csv e statistics, sem pandas (limite de 120 s de CPU por processo).
Aplicar antes a migração 054. Contexto da ficha, fora do score.
"""
from __future__ import annotations

import argparse
import csv
import io
import re
import statistics
import sys
import zipfile
from collections import defaultdict
from decimal import Decimal, InvalidOperation
from pathlib import Path

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

INTERNO = 'ITENS_CONTRATOS.CSV'
MINIMO = 100_000
COLUNAS = ['Contratação', 'ID Item', 'Item', 'Qtde Original', 'VL. Unit.Original', 'Total Aditivada/Suprimida',
           'VL. Unit.Aditivado/Suprimido', 'Elemento', 'Subelemento']
LOTE = 5000


def numero(s: str | None) -> Decimal | None:
    s = (s or '').strip()
    if not s:
        return None
    try:
        return Decimal(s.replace('.', '').replace(',', '.') if ',' in s else s)
    except InvalidOperation:
        return None


def ler(zp: Path, minimo: int = MINIMO) -> list[tuple]:
    """Linhas de siga_item (sem o id) do CSV dentro do zip; ValueError se não for zip, se o cabeçalho mudou ou se vier curto."""
    try:
        z = zipfile.ZipFile(zp)
    except zipfile.BadZipFile:
        raise ValueError(f'{zp.name} não é zip (o servidor pode ter devolvido página de erro com 200)')
    with z:
        nome = next((n for n in z.namelist() if n.upper().endswith(INTERNO)), None)
        if nome is None:
            raise ValueError(f'{INTERNO} não está em {zp.name}')
        with z.open(nome) as f:
            leitor = csv.DictReader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';')
            faltam = [c for c in COLUNAS if c not in (leitor.fieldnames or [])]
            if faltam:
                raise ValueError(f'{INTERNO}: cabeçalho mudou, faltam {faltam}')
            saida = []
            for r in leitor:
                item = re.sub(r'\D', '', r['ID Item'] or '')
                if not item or not (r['Contratação'] or '').strip():
                    continue
                saida.append((r['Contratação'].strip()[:20], int(item), (r['Item'] or '').strip()[:500], numero(r['Qtde Original']),
                              numero(r['VL. Unit.Original']), numero(r['Total Aditivada/Suprimida']), numero(r['VL. Unit.Aditivado/Suprimido']),
                              (r['Elemento'] or '').strip()[:10] or None, (r['Subelemento'] or '').strip()[:10] or None))
    if len(saida) < minimo:
        raise ValueError(f'{INTERNO}: só {len(saida)} linhas (mínimo {minimo}); arquivo incompleto?')
    return saida


def suspeita_unidade(razao: float | Decimal) -> bool:
    """Razão até 15% de 10, 100 ou 1000 (ou do inverso): provável caixa contra unidade."""
    valor = Decimal(str(razao))
    if not valor.is_finite() or valor <= 0:
        return False
    tolerancia = Decimal('0.15')
    return any(abs(valor - p) <= p * tolerancia or abs(valor * p - 1) <= tolerancia
               for p in (10, 100, 1000))


def precos(linhas: list[tuple], minimo_compras: int = 3) -> list[tuple]:
    """Linhas de siga_item_preco de (item_id, contratacao, id_item, ano, vl_unit, qtde): mediana por item e ano, só com n_compras >= minimo."""
    grupos = defaultdict(list)
    for item_id, contratacao, id_item, ano, vl, qtde in linhas:
        if vl is not None and vl > 0 and ano:
            grupos[(id_item, ano)].append((item_id, contratacao, vl, qtde or Decimal(0)))
    saida = []
    for (id_item, ano), ls in grupos.items():
        n = len({c for _, c, _, _ in ls})
        if n < minimo_compras:
            continue
        mediana = statistics.median(v for _, _, v, _ in ls)
        if mediana <= 0:
            continue
        for item_id, contratacao, vl, qtde in ls:
            razao = vl / mediana
            if razao >= Decimal(10) ** 8:
                continue
            saida.append((item_id, contratacao, id_item, ano, vl, mediana, n, round(razao, 2), round((vl - mediana) * qtde, 2),
                          int(suspeita_unidade(razao))))
    return saida


def carregar(conexao, zp: Path) -> dict:
    try:
        linhas = ler(zp)
    except (ValueError, KeyError, OSError) as erro:
        print(f'SIGA itens: mantidos os dados anteriores. {erro}')
        return {'itens': 0, 'precos': 0}
    try:
        with conexao.cursor() as cur:
            cur.execute('DELETE FROM siga_item')
            for i in range(0, len(linhas), LOTE):
                cur.executemany('INSERT INTO siga_item (contratacao,id_item,descricao,qtde,vl_unit,qtde_aditivada,vl_unit_aditivado,elemento,subelemento)'
                                ' VALUES (' + ','.join(['%s'] * 9) + ')', linhas[i:i + LOTE])
            cur.execute('SELECT i.id, i.contratacao, i.id_item, i.vl_unit, i.qtde, YEAR(c.d) FROM siga_item i'
                        ' JOIN (SELECT contratacao, MIN(data_contratacao) AS d FROM siga_contrato GROUP BY contratacao) c ON c.contratacao = i.contratacao')
            calculados = precos([(a, b, c, ano, v, q) for a, b, c, v, q, ano in cur.fetchall()])
            cur.execute('DELETE FROM siga_item_preco')
            for i in range(0, len(calculados), LOTE):
                cur.executemany('INSERT INTO siga_item_preco (item_id,contratacao,id_item,ano,vl_unit,mediana,n_compras,razao,excesso,suspeita_unidade)'
                                ' VALUES (' + ','.join(['%s'] * 10) + ')', calculados[i:i + LOTE])
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return {'itens': len(linhas), 'precos': len(calculados)}


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--zip', type=Path, help='CONTRATOS.zip já baixado pelo doerj_siga.py')
    a = p.parse_args()
    if not a.carregar or not a.zip:
        sys.exit(__doc__)
    c = ligar()
    try:
        print(carregar(c, a.zip))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
