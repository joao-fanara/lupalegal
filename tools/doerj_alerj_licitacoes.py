"""Licitações da ALERJ (portal de transparência da Assembleia): os editais do Sistema de Controle de Licitações (SCL).

    python tools/doerj_alerj_licitacoes.py --carregar                    # baixa as páginas e grava
    python tools/doerj_alerj_licitacoes.py --carregar --arquivos PASTA   # modalidade-C.html, modalidade-E.html... já baixados
    python tools/doerj_alerj_licitacoes.py --ler --arquivos PASTA        # só lê e imprime o resumo, sem banco

Fonte (verificada em 18/12/2026, sem login): https://transparencia.alerj.rj.gov.br/licitacoes, HTML renderizado no servidor, seção
"Licitações publicadas", 20 cartões (<article>) por página. A paginação NÃO funciona (`?licitacoes=2` responde 200 com "Não foi possível
consultar o SCL neste momento"); o filtro `?modalidade=<letra>` funciona e traz as 20 primeiras de cada modalidade (107 distintas de umas
840). Por isso a tabela guarda o que já foi visto (`visto_primeiro`, `visto_ultimo`). Os arquivos (ZIP) não são baixados: o painel liga
para eles. O nome da modalidade não está na página; o painel mostra a letra e diz que o nome é inferido. Aplicar antes a migração 079.

200 NÃO É SUCESSO: a carga inteira é recusada (nada gravado, motivo impresso, saída 0 como o CADIM) se alguma página trouxer "Não foi
possível consultar o SCL", se faltar a seção "Licitações publicadas" ou o <select name="modalidade">, se um cartão sair do formato (sem id,
sem letra e situação, sem título, data ilegível), se um cartão tiver letra diferente da do filtro, ou se o total distinto for menor que 50
ou que 80% do da carga anterior.
"""
from __future__ import annotations

import argparse
import html
import json
import re
import sys
import time
import urllib.request
from datetime import date, datetime
from decimal import Decimal
from pathlib import Path

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

URL = 'https://transparencia.alerj.rj.gov.br/licitacoes'
MODALIDADES = 'CELOPRT'
MINIMO = 50            # abaixo disto a carga é recusada: a página provavelmente mudou
QUEDA_MAXIMA = 0.80    # e também abaixo desta fração do total da carga anterior
PAUSA = 2.0            # segundos entre pedidos ao site
ARQUIVO = 'ALERJ-LICITACOES'
ERRO_SCL = 'Não foi possível consultar o SCL'

_ARTIGO = re.compile(r'<article\b[^>]*>(.*?)</article>', re.S)
_VALOR = re.compile(r'R\$\s*(\d{1,3}(?:\.\d{3})*|\d+),(\d{2})')
_LETRA_SITUACAO = re.compile(r'^([A-Z])\s*·\s*(.+)$')
_DATA = re.compile(r'^Data:\s*(\d{2}/\d{2}/\d{4}\s+\d{2}:\d{2})')
_ARQUIVO = re.compile(r'<a\b[^>]*href="[^"]*/licitacoes/scl/arquivos/(\d+)"[^>]*>(.*?)</a>', re.S)


def _texto(trecho: str) -> str:
    return ' '.join(html.unescape(re.sub(r'<[^>]+>', ' ', trecho)).split())


def _pagina(corpo: bytes | str) -> str:
    return corpo.decode('utf-8', 'replace') if isinstance(corpo, bytes) else corpo


def letras_da_pagina(corpo: bytes | str) -> set[str]:
    """As letras do <select name="modalidade">, ou ValueError (200 sem o filtro não é sucesso)."""
    m = re.search(r'<select\b[^>]*name="modalidade"[^>]*>(.*?)</select>', _pagina(corpo), re.S)
    if not m:
        raise ValueError('a página não traz o filtro de modalidade')
    return set(re.findall(r'<option\s+value="([A-Z])"', m.group(1)))


def cartoes(corpo: bytes | str, letra: str) -> list[dict]:
    """Cartões da página da modalidade `letra`: id (int), letra, situacao, titulo, processo, sessao ('AAAA-MM-DD HH:MM:00'), objeto,
    valor (Decimal ou None), documentos ([{'arquivo', 'nome'}]). Página fora do formato: ValueError."""
    texto = _pagina(corpo)
    if ERRO_SCL in texto:
        raise ValueError(f'modalidade {letra}: o SCL respondeu "{ERRO_SCL}"')
    if 'Licitações publicadas' not in texto:
        raise ValueError(f'modalidade {letra}: a página não traz a seção "Licitações publicadas"')
    saida = []
    for interno in _ARTIGO.findall(texto):
        ps = [_texto(p) for p in re.findall(r'<p\b[^>]*>(.*?)</p>', interno, re.S)]
        h3 = re.search(r'<h3\b[^>]*\bid="licitacao-(\d+)"[^>]*>(.*?)</h3>', interno, re.S)
        ls = _LETRA_SITUACAO.match(ps[0]) if ps else None
        titulo = _texto(h3.group(2)) if h3 else ''
        datas = [m for m in (_DATA.match(p) for p in ps) if m]
        if not (h3 and ls and titulo and datas):
            raise ValueError(f'modalidade {letra}: um cartão está sem id, sem letra e situação, sem título ou com data ilegível')
        if ls.group(1) != letra:
            raise ValueError(f'modalidade {letra}: um cartão traz a letra {ls.group(1)}')
        ix = next(i for i, p in enumerate(ps) if _DATA.match(p))
        dl = {_texto(t).lower(): _texto(d) for t, d in re.findall(r'<dt\b[^>]*>(.*?)</dt>\s*<dd\b[^>]*>(.*?)</dd>', interno, re.S)}
        valor = _VALOR.search(dl.get('valor estimado', ''))
        docs = [{'arquivo': int(n), 'nome': _texto(a).replace('(abre em nova aba)', '').strip()} for n, a in _ARQUIVO.findall(interno)]
        saida.append({
            'id': int(h3.group(1)), 'letra': letra, 'situacao': ls.group(2), 'titulo': titulo,
            'processo': ps[1][len('Processo '):].strip() if len(ps) > 1 and ps[1].startswith('Processo ') else None,
            'sessao': datetime.strptime(datas[0].group(1), '%d/%m/%Y %H:%M').strftime('%Y-%m-%d %H:%M:00'),
            'objeto': ps[ix + 1] if ix + 1 < len(ps) else None,
            'valor': Decimal(valor.group(1).replace('.', '') + '.' + valor.group(2)) if valor else None, 'documentos': docs})
    return saida


def ler(origem, minimo: int = MINIMO) -> tuple[list[tuple], dict]:
    """(linhas prontas para o INSERT, resumo). ValueError recusa a carga inteira. O mesmo id em duas modalidades conta uma vez."""
    unicas: dict[int, dict] = {}
    por_letra = {l: {'distintas': 0, 'com_valor': 0, 'com_documento': 0} for l in MODALIDADES}
    avisos = []
    for letra in MODALIDADES:
        corpo = origem.pagina(letra)
        cs = cartoes(corpo, letra)
        for letra_nova in sorted(letras_da_pagina(corpo) - set(MODALIDADES)):
            aviso = f'letra nova no filtro da ALERJ: {letra_nova} (não é lida; acrescente em MODALIDADES)'
            if aviso not in avisos:
                avisos.append(aviso)
        for c in cs:
            if c['id'] not in unicas:
                unicas[c['id']] = c
                p = por_letra[letra]
                p['distintas'] += 1
                p['com_valor'] += c['valor'] is not None
                p['com_documento'] += bool(c['documentos'])
    if len(unicas) < minimo:
        raise ValueError(f'só {len(unicas)} licitações distintas (mínimo {minimo}): a página provavelmente mudou')
    linhas = [(c['id'], c['letra'], c['situacao'][:40], c['titulo'][:120], (c['processo'] or '')[:40] or None, c['sessao'], c['objeto'] or None,
               c['valor'], json.dumps(c['documentos'], ensure_ascii=False)) for c in unicas.values()]
    return linhas, {'distintas': len(unicas), 'por_modalidade': por_letra, 'avisos': avisos}


def _baixar(url: str) -> bytes:
    req = urllib.request.Request(url, headers={'User-Agent': 'portal-normas-doerj (carga diaria)'})
    # 18/12/2026: o nome da ALERJ resolve para dois IPv4 e um não responde; 15 s por tentativa pula logo para o outro.
    with urllib.request.urlopen(req, timeout=15) as r:
        return r.read()


class Rede:
    """O site, com pausa entre os pedidos."""

    def __init__(self) -> None:
        self._ultimo = 0.0

    def pagina(self, letra: str) -> bytes:
        espera = PAUSA - (time.monotonic() - self._ultimo)
        if espera > 0 and self._ultimo:
            time.sleep(espera)
        try:
            return _baixar(f'{URL}?modalidade={letra}')
        finally:
            self._ultimo = time.monotonic()


class Pasta:
    """Os mesmos HTMLs já salvos (teste e carga pela máquina local). Página ausente: FileNotFoundError, a carga é recusada."""

    def __init__(self, pasta: Path) -> None:
        self.pasta = pasta

    def pagina(self, letra: str) -> bytes:
        return (self.pasta / f'modalidade-{letra}.html').read_bytes()


def carregar(conexao, linhas: list[tuple], resumo: dict) -> dict | None:
    """Grava numa transação (insere ou atualiza por id_scl) e registra siga_extracao. Total abaixo de 80% do anterior: recusa."""
    with conexao.cursor() as cur:
        cur.execute('SELECT linhas FROM siga_extracao WHERE arquivo = %s', (ARQUIVO,))
        anterior = cur.fetchone()
    if anterior and resumo['distintas'] < QUEDA_MAXIMA * anterior[0]:
        print(f"Licitações da ALERJ recusadas, mantidos os dados anteriores: {resumo['distintas']} distintas contra {anterior[0]} na carga anterior.")
        return None
    hoje = date.today().isoformat()
    try:
        with conexao.cursor() as cur:
            cur.execute('SELECT id_scl FROM alerj_licitacao')
            existentes = {i for (i,) in cur.fetchall()}
            novas = {l: 0 for l in MODALIDADES}
            for l in linhas:
                novas[l[1]] += l[0] not in existentes
            cur.executemany(
                'INSERT INTO alerj_licitacao (id_scl,modalidade,situacao,titulo,processo,sessao,objeto,valor_estimado,documentos,visto_primeiro,visto_ultimo)'
                ' VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE modalidade=VALUES(modalidade), situacao=VALUES(situacao),'
                ' titulo=VALUES(titulo), processo=VALUES(processo), sessao=VALUES(sessao), objeto=VALUES(objeto),'
                ' valor_estimado=VALUES(valor_estimado), documentos=VALUES(documentos), visto_ultimo=VALUES(visto_ultimo)',
                [l + (hoje, hoje) for l in linhas])
            cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)',
                        (ARQUIVO, hoje, resumo['distintas'], datetime.now().strftime('%Y-%m-%d %H:%M:%S')))
        conexao.commit()
    except Exception as erro:
        conexao.rollback()
        print(f'Licitações da ALERJ: mantidos os dados anteriores. {type(erro).__name__}')
        return None
    return {**resumo, 'gravadas': len(linhas), 'novas': sum(novas.values()), 'novas_por_modalidade': novas}


def imprimir(resumo: dict, novas: dict | None = None) -> None:
    """O resumo por modalidade: distintas, novas (só com banco), com valor e com documento."""
    for l, p in resumo['por_modalidade'].items():
        nova = f", {novas[l]} novas" if novas is not None else ''
        print(f"{l}: {p['distintas']} distintas{nova}, {p['com_valor']} com valor, {p['com_documento']} com documento")
    print(f"Total: {resumo['distintas']} distintas")
    for a in resumo['avisos']:
        print(f'Aviso: {a}')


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
        print(f'Licitações da ALERJ recusadas, mantidos os dados anteriores. {erro}')
        return 0
    if a.ler and not a.carregar:
        imprimir(resumo)
        return 0
    c = ligar()
    try:
        r = carregar(c, linhas, resumo)
    finally:
        c.close()
    if r:
        imprimir(r, r['novas_por_modalidade'])
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
