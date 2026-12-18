"""Contratos da ALERJ (portal de transparência da Assembleia): os contratos em vigor, só com CNPJ válido do contratado.

    python tools/doerj_alerj_contratos.py --carregar                    # baixa as páginas e grava
    python tools/doerj_alerj_contratos.py --carregar --arquivos PASTA   # contratos-1.html, contratos-2.html... já baixados
    python tools/doerj_alerj_contratos.py --ler --arquivos PASTA        # só lê e imprime o resumo, sem banco

Fonte (verificada em 18/12/2026, sem login): https://transparencia.alerj.rj.gov.br/orcamento-e-financas/contratos/dados, HTML do Laravel
Livewire. A paginação funciona por GET (`?contratos=2`). O texto "N contratos encontrados" traz o total; cada contrato é um <article>.
Em 18/12/2026 data de início, data de fim, fiscal e documento vinham "-" nos 56 contratos, e todos "Em Vigor": a página mostra os
vigentes, não o histórico (o contrato que sai da lista fica no banco com o `visto_ultimo` antigo). Aplicar antes a migração 078.

O documento do contratado: só 14 dígitos com dígito verificador válido entra. Qualquer outro (pessoa física, número curto) é descartado
sem gravar nem imprimir nome ou documento: só se conta.

200 NÃO É SUCESSO: a carga inteira é recusada (nada gravado, motivo impresso, saída 0 como o CADIM) se faltar o total declarado, se uma
página não trouxer os contratos que deveria, se um cartão sair do formato (sem número, sem nome, valor ilegível), se a soma dos cartões
lidos diferir do total declarado, ou se o total for menor que 20 ou que 80% do total da carga anterior.
"""
from __future__ import annotations

import argparse
import html
import math
import re
import sys
import time
import urllib.request
from datetime import date, datetime
from decimal import Decimal
from pathlib import Path

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import cnpj_valido
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import cnpj_valido

URL = 'https://transparencia.alerj.rj.gov.br/orcamento-e-financas/contratos/dados'
MINIMO = 20            # abaixo disto a carga é recusada: a página provavelmente mudou
QUEDA_MAXIMA = 0.80    # e também abaixo desta fração do total da carga anterior
PAUSA = 2.0            # segundos entre pedidos ao site
MAX_PAGINAS = 40       # teto de páginas (56 contratos = 3 páginas de 25 em 18/12/2026)
ARQUIVO = 'ALERJ-CONTRATOS'

_ARTIGO = re.compile(r'<article\b[^>]*>(.*?)</article>', re.S)
_TOTAL = re.compile(r'(\d[\d.]*)\s+contratos?\s+encontrados?', re.I)
_VALOR = re.compile(r'R\$\s*(\d{1,3}(?:\.\d{3})*|\d+),(\d{2})')


def _texto(trecho: str) -> str:
    return ' '.join(html.unescape(re.sub(r'<[^>]+>', ' ', trecho)).split())


def _data(v: str) -> str | None:
    try:
        return datetime.strptime(v.strip(), '%d/%m/%Y').strftime('%Y-%m-%d')
    except ValueError:
        return None      # "-" e vazio


def _pagina(corpo: bytes | str) -> str:
    return corpo.decode('utf-8', 'replace') if isinstance(corpo, bytes) else corpo


def total_declarado(corpo: bytes | str) -> int:
    """O "N contratos encontrados" da página, ou ValueError (200 sem o total não é sucesso)."""
    m = _TOTAL.search(_texto(_pagina(corpo)))
    if not m:
        raise ValueError('a página não traz o total de contratos encontrados')
    return int(m.group(1).replace('.', ''))


def cartoes(corpo: bytes | str, nome: str) -> list[dict]:
    """Cartões da página: numero, tipo, valor (Decimal), nome, doc (só dígitos, '' se não houver), situacao, objeto, modalidade, inicio, fim.
    Cartão fora do formato: ValueError. Nunca imprime nome nem documento."""
    saida = []
    for interno in _ARTIGO.findall(_pagina(corpo)):
        ps = [_texto(p) for p in re.findall(r'<p\b[^>]*>(.*?)</p>', interno, re.S)]
        h3 = re.search(r'<h3\b[^>]*>(.*?)</h3>', interno, re.S)
        dl = {_texto(t).lower(): _texto(d) for t, d in re.findall(r'<dt\b[^>]*>(.*?)</dt>\s*<dd\b[^>]*>(.*?)</dd>', interno, re.S)}

        def depois(rotulo: str, n: int = 1) -> str:
            return ps[ps.index(rotulo) + n] if rotulo in ps and ps.index(rotulo) + n < len(ps) else ''

        valor = _VALOR.search(depois('Valor do contrato'))
        doc = depois('Nome do contratado', 2)
        reg = {'numero': _texto(h3.group(1)) if h3 else '', 'nome': depois('Nome do contratado'),
               'tipo': depois('Número original', 1), 'situacao': depois('Situação'), 'objeto': depois('Objeto'),
               'doc': re.sub(r'\D', '', doc) if doc not in ('Situação', '') else '',
               'valor': Decimal(valor.group(1).replace('.', '') + '.' + valor.group(2)) if valor else None,
               'modalidade': dl.get('modalidade de licitação', ''), 'inicio': dl.get('data início', ''), 'fim': dl.get('data fim', '')}
        if not (reg['numero'] and reg['nome'] and reg['valor'] is not None):
            raise ValueError(f'{nome}: um cartão está sem número, sem nome ou com valor ilegível')
        saida.append(reg)
    return saida


def ler(origem, minimo: int = MINIMO) -> tuple[list[tuple], dict]:
    """(linhas válidas prontas para o INSERT, resumo). ValueError recusa a carga inteira. Nunca imprime nome nem documento."""
    corpo = origem.pagina(1)
    total = total_declarado(corpo)
    cartoes1 = cartoes(corpo, 'página 1')
    if total and not cartoes1:
        raise ValueError('página 1 sem nenhum contrato, com total declarado maior que zero')
    todos = list(cartoes1)
    # ponytail: o tamanho da página é o que a página 1 traz (25 no site), para as fixtures poderem ser pequenas.
    for n in range(2, min(MAX_PAGINAS, math.ceil(total / max(len(cartoes1), 1))) + 1):
        c = cartoes(origem.pagina(n), f'página {n}')
        if not c:
            raise ValueError(f'página {n} sem nenhum contrato')
        todos += c
    if len(todos) != total:
        raise ValueError(f'a soma dos cartões lidos ({len(todos)}) difere do total declarado ({total})')
    if total < minimo:
        raise ValueError(f'só {total} contratos (mínimo {minimo}): a página provavelmente mudou')
    validos: dict[tuple, tuple] = {}
    descartados = 0
    for r in todos:
        if len(r['doc']) == 14 and cnpj_valido(r['doc']):
            validos[(r['numero'][:40], r['doc'])] = (
                r['numero'][:40], r['doc'], r['nome'][:300], r['valor'], r['objeto'] or None, r['modalidade'][:120] or None,
                r['situacao'][:40] or None, r['tipo'][:40] or None, _data(r['inicio']), _data(r['fim']))
        else:
            descartados += 1
    return list(validos.values()), {'lidos': len(todos), 'validos': len(validos), 'descartados': descartados, 'total': total}


def _baixar(url: str) -> bytes:
    req = urllib.request.Request(url, headers={'User-Agent': 'portal-normas-doerj (carga diaria)'})
    # 18/12/2026: o nome da ALERJ resolve para dois IPv4 e um não responde; o urllib tenta um por vez e espera o timeout
    # inteiro no morto. 15 s por tentativa e por leitura pula logo para o outro.
    with urllib.request.urlopen(req, timeout=15) as r:
        return r.read()


class Rede:
    """O site, com pausa entre os pedidos."""

    def __init__(self) -> None:
        self._ultimo = 0.0

    def pagina(self, n: int) -> bytes:
        espera = PAUSA - (time.monotonic() - self._ultimo)
        if espera > 0 and self._ultimo:
            time.sleep(espera)
        try:
            return _baixar(URL if n == 1 else f'{URL}?contratos={n}')
        finally:
            self._ultimo = time.monotonic()


class Pasta:
    """Os mesmos HTMLs já salvos (teste e carga pela máquina local). Página ausente: FileNotFoundError, a carga é recusada."""

    def __init__(self, pasta: Path) -> None:
        self.pasta = pasta

    def pagina(self, n: int) -> bytes:
        return (self.pasta / f'contratos-{n}.html').read_bytes()


def carregar(conexao, linhas: list[tuple], resumo: dict) -> dict | None:
    """Grava numa transação (insere ou atualiza por número e CNPJ) e registra siga_extracao. Total abaixo de 80% do anterior: recusa."""
    with conexao.cursor() as cur:
        cur.execute('SELECT linhas FROM siga_extracao WHERE arquivo = %s', (ARQUIVO,))
        anterior = cur.fetchone()
    if anterior and resumo['total'] < QUEDA_MAXIMA * anterior[0]:
        print(f"Contratos da ALERJ recusados, mantidos os dados anteriores: {resumo['total']} contratos contra {anterior[0]} na carga anterior.")
        return None
    hoje = date.today().isoformat()
    try:
        with conexao.cursor() as cur:
            cur.execute('SELECT numero, cnpj FROM alerj_contrato')
            existentes = {(n, c) for n, c in cur.fetchall()}
            novos = sum(1 for l in linhas if (l[0], l[1]) not in existentes)
            if linhas:
                cur.executemany(
                    'INSERT INTO alerj_contrato (numero,cnpj,contratado,valor,objeto,modalidade,situacao,tipo,inicio,fim,visto_primeiro,visto_ultimo)'
                    ' VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE contratado=VALUES(contratado), valor=VALUES(valor),'
                    ' objeto=VALUES(objeto), modalidade=VALUES(modalidade), situacao=VALUES(situacao), tipo=VALUES(tipo), inicio=VALUES(inicio),'
                    ' fim=VALUES(fim), visto_ultimo=VALUES(visto_ultimo)', [l + (hoje, hoje) for l in linhas])
            cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)',
                        (ARQUIVO, hoje, resumo['total'], datetime.now().strftime('%Y-%m-%d %H:%M:%S')))
        conexao.commit()
    except Exception as erro:
        conexao.rollback()
        print(f'Contratos da ALERJ: mantidos os dados anteriores. {type(erro).__name__}')
        return None
    return {**resumo, 'gravados': len(linhas), 'novos': novos}


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--ler', action='store_true', help='só lê e imprime o resumo, sem banco')
    p.add_argument('--arquivos', type=Path)
    a = p.parse_args()
    if not (a.carregar or a.ler):
        sys.exit(__doc__)
    try:
        linhas, resumo = ler(Pasta(a.arquivos) if a.arquivos else Rede())
    except (ValueError, OSError) as erro:
        print(f'Contratos da ALERJ recusados, mantidos os dados anteriores. {erro}')
        return 0
    if a.ler and not a.carregar:
        print(resumo)
        return 0
    c = ligar()
    try:
        print(carregar(c, linhas, resumo))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
