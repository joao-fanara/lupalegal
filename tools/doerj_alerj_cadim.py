"""CADIM da ALERJ (Cadastro de Inadimplentes, portal de transparência da Assembleia): sanções de empresas, só pessoa jurídica.

    python tools/doerj_alerj_cadim.py --carregar                    # baixa a página e uma página por tipo de sanção
    python tools/doerj_alerj_cadim.py --carregar --arquivos PASTA   # pagina.html, tipo-<valor>.html e tipo-<valor>-p<n>.html

Fonte (verificada em 18/12/2026, sem login): https://transparencia.alerj.rj.gov.br/licitacoes/empresas-sancionadas, HTML do servidor.
A paginação do site (`?empresas=2`) devolve 200 com o aviso "Não foi possível consultar o CADIM"; o filtro `?sancao=<valor>`, com os
valores do <select name="sancao">, devolve cada tipo inteiro na página 1. Por isso o coletor pede um tipo por vez.

O rótulo "CNPJ" mente: parte dos registros traz CPF de pessoa física. O registro de pessoa física é descartado inteiro, sem gravar,
sem imprimir nome nem documento: só se conta. Aplicar antes a migração 077.

200 NÃO É SUCESSO: a carga inteira é recusada (a tabela fica como está, saída 0 como a CGU) se alguma página não for do portal, trouxer
o aviso de erro ou tiver registro sem nome, documento ou tipo, ou se o total lido (PJ + PF) for menor que 30 ou que 80% da carga anterior.
"""
from __future__ import annotations

import argparse
import html
import re
import sys
import time
import urllib.request
from datetime import date, datetime
from pathlib import Path

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import cnpj_valido
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import cnpj_valido

URL = 'https://transparencia.alerj.rj.gov.br/licitacoes/empresas-sancionadas'
POR_PAGINA = 20
MINIMO = 30            # abaixo disto a carga é recusada: a página provavelmente mudou
QUEDA_MAXIMA = 0.80    # e também abaixo desta fração do total lido na carga anterior
PAUSA = 2.0            # segundos entre pedidos ao site
MAX_PAGINAS = 20       # teto de páginas por tipo (o site traz no máximo 20 por página)
ARQUIVO = 'ALERJ-CADIM'

_ARTIGO = re.compile(r'<article\b[^>]*aria-labelledby="sanctioned-company-(\d+)"[^>]*>(.*?)</article>', re.S)
_SELECT = re.compile(r'<select\b[^>]*\bname="sancao"[^>]*>(.*?)</select>', re.S)


def _texto(trecho: str) -> str:
    return ' '.join(html.unescape(re.sub(r'<[^>]+>', ' ', trecho)).split())


def _data(v: str) -> str | None:
    try:
        return datetime.strptime(v.strip(), '%d/%m/%Y').strftime('%Y-%m-%d')
    except ValueError:
        return None


def _pagina(corpo: bytes | str, nome: str) -> str:
    """O HTML do portal, ou ValueError: 200 com página de erro ou de outro site não é sucesso."""
    pagina = corpo.decode('utf-8', 'replace') if isinstance(corpo, bytes) else corpo
    if 'Não foi possível consultar' in pagina:
        raise ValueError(f'{nome}: o portal devolveu o aviso "Não foi possível consultar o CADIM"')
    if not _SELECT.search(pagina):
        raise ValueError(f'{nome}: a página não é a do portal (sem o filtro de tipo de sanção)')
    return pagina


def tipos(corpo: bytes | str) -> list[str]:
    """Valores do <select name="sancao"> (o vazio é "Todos os tipos" e fica de fora)."""
    achado = _SELECT.search(_pagina(corpo, 'página sem filtro'))
    return [v for v in re.findall(r'<option\b[^>]*\bvalue="(\d+)"', achado.group(1))]


def registros(corpo: bytes | str, nome: str) -> list[dict]:
    """Registros da página: id, nome, doc (só dígitos), tipo, situacao, processo, inicio, fim (texto). Registro incompleto: ValueError."""
    pagina = _pagina(corpo, nome)
    saida = []
    for id_, interno in _ARTIGO.findall(pagina):
        ps = [_texto(p) for p in re.findall(r'<p\b[^>]*>(.*?)</p>', interno, re.S)]
        h3 = re.search(r'<h3\b[^>]*>(.*?)</h3>', interno, re.S)
        span = re.search(r'<span\b[^>]*>(.*?)</span>', interno, re.S)
        dl = {_texto(t).lower(): _texto(d) for t, d in re.findall(r'<dt\b[^>]*>(.*?)</dt>\s*<dd\b[^>]*>(.*?)</dd>', interno, re.S)}
        reg = {'id': int(id_), 'tipo': ps[0] if ps else '', 'nome': _texto(h3.group(1)) if h3 else '',
               'doc': re.sub(r'\D', '', ps[1]) if len(ps) > 1 else '', 'situacao': _texto(span.group(1)) if span else '',
               'processo': dl.get('processo', ''), 'inicio': dl.get('início da vigência', ''), 'fim': dl.get('fim da vigência', '')}
        if not (reg['nome'] and reg['doc'] and reg['tipo']):
            raise ValueError(f'{nome}: o registro {id_} está sem nome, documento ou tipo')
        saida.append(reg)
    return saida


def ha_mais(corpo: bytes | str, n: int) -> bool:
    """A página n tem link para uma página depois dela (`empresas=<m>` com m > n)?"""
    pagina = corpo.decode('utf-8', 'replace') if isinstance(corpo, bytes) else corpo
    return any(int(m) > n for m in re.findall(r'empresas=(\d+)', pagina))


def ler(origem, minimo: int = MINIMO) -> tuple[list[tuple], dict]:
    """(linhas PJ prontas para o INSERT, resumo). ValueError recusa a carga inteira. Nunca imprime nome nem documento."""
    valores = tipos(origem.pagina())
    vistos: dict[int, dict] = {}
    for v in valores:
        novos_do_tipo: set[int] = set()
        for n in range(1, MAX_PAGINAS + 1):
            corpo = origem.tipo(v, n)
            if corpo is None:
                break
            regs = registros(corpo, f'tipo {v} página {n}')
            novos = [r for r in regs if r['id'] not in novos_do_tipo]
            novos_do_tipo.update(r['id'] for r in novos)
            vistos.update({r['id']: r for r in regs})
            if not novos or (len(regs) < POR_PAGINA and not ha_mais(corpo, n)):
                break
    pj, pf, invalidos = [], 0, 0
    for r in vistos.values():
        doc = r['doc']
        if len(doc) == 14 and cnpj_valido(doc):
            pj.append((r['id'], doc, r['nome'][:300], r['tipo'][:200], r['situacao'][:20] or None, r['processo'][:60] or None,
                       _data(r['inicio']), _data(r['fim'])))
        elif len(doc) == 11:
            pf += 1
        else:
            invalidos += 1
    lidos = len(vistos)
    if lidos < minimo:
        raise ValueError(f'só {lidos} registros lidos (mínimo {minimo}): a página provavelmente mudou')
    return pj, {'lidos': lidos, 'pj': len(pj), 'pf_descartados': pf, 'invalidos': invalidos, 'tipos': len(valores)}


def _baixar(url: str) -> bytes:
    req = urllib.request.Request(url, headers={'User-Agent': 'portal-normas-doerj (carga diaria)'})
    # 18/12/2026: o nome da ALERJ resolve para dois IPv4 e um não responde; o urllib tenta um por vez e espera o timeout
    # inteiro no morto (com 120 s, a carga do CADIM passou de 15 min). 15 s por tentativa e por leitura pula logo para o outro.
    with urllib.request.urlopen(req, timeout=15) as r:
        return r.read()


class Rede:
    """O site, com pausa entre os pedidos."""

    def __init__(self) -> None:
        self._ultimo = 0.0

    def _pegar(self, url: str) -> bytes:
        espera = PAUSA - (time.monotonic() - self._ultimo)
        if espera > 0 and self._ultimo:
            time.sleep(espera)
        try:
            return _baixar(url)
        finally:
            self._ultimo = time.monotonic()

    def pagina(self) -> bytes:
        return self._pegar(URL)

    def tipo(self, valor: str, n: int) -> bytes:
        return self._pegar(f'{URL}?sancao={valor}' + (f'&empresas={n}' if n > 1 else ''))


class Pasta:
    """Os mesmos HTMLs já salvos (teste e carga pela máquina local). Página ausente = sem mais páginas."""

    def __init__(self, pasta: Path) -> None:
        self.pasta = pasta

    def pagina(self) -> bytes:
        return (self.pasta / 'pagina.html').read_bytes()

    def tipo(self, valor: str, n: int) -> bytes | None:
        arq = self.pasta / (f'tipo-{valor}.html' if n == 1 else f'tipo-{valor}-p{n}.html')
        return arq.read_bytes() if arq.is_file() else None


def carregar(conexao, linhas: list[tuple], resumo: dict) -> dict | None:
    """Troca a tabela numa transação e grava siga_extracao. Total lido abaixo de 80% do anterior: recusa e devolve None."""
    with conexao.cursor() as cur:
        cur.execute('SELECT linhas FROM siga_extracao WHERE arquivo = %s', (ARQUIVO,))
        anterior = cur.fetchone()
    if anterior and resumo['lidos'] < QUEDA_MAXIMA * anterior[0]:
        print(f"CADIM recusado, mantidos os dados anteriores: {resumo['lidos']} lidos contra {anterior[0]} na carga anterior.")
        return None
    try:
        with conexao.cursor() as cur:
            cur.execute('DELETE FROM alerj_sancao')
            if linhas:
                cur.executemany('INSERT INTO alerj_sancao (id_alerj,cnpj,nome,tipo,situacao,processo,inicio,fim) VALUES (%s,%s,%s,%s,%s,%s,%s,%s)', linhas)
            cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)',
                        (ARQUIVO, date.today().isoformat(), resumo['lidos'], datetime.now().strftime('%Y-%m-%d %H:%M:%S')))
        conexao.commit()
    except Exception as erro:
        conexao.rollback()
        print(f'CADIM: mantidos os dados anteriores. {type(erro).__name__}')
        return None
    return resumo


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--arquivos', type=Path)
    a = p.parse_args()
    if not a.carregar:
        sys.exit(__doc__)
    try:
        linhas, resumo = ler(Pasta(a.arquivos) if a.arquivos else Rede())
    except (ValueError, OSError) as erro:
        print(f'CADIM recusado, mantidos os dados anteriores. {erro}')
        return 0
    c = ligar()
    try:
        print(carregar(c, linhas, resumo))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
