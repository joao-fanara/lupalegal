"""Compras do Estado do RJ no PNCP (pregão eletrônico e concorrência eletrônica, Lei 14.133), para o prazo de propostas (R003).

    python tools/doerj_pncp.py --carregar                                 # os 2 últimos meses (cron diário)
    python tools/doerj_pncp.py --carregar --desde 2023-01 --ate AAAA-MM   # CARGA INICIAL: a rodar no servidor, uma vez
                                                                          # (--ate = mês atual; uns 140 pedidos a 4 s, ~10 min)

Fonte (verificada em 25/11/2026, sem login):
https://pncp.gov.br/api/consulta/v1/contratacoes/publicacao?dataInicial=AAAAMMDD&dataFinal=AAAAMMDD&codigoModalidadeContratacao=N
&cnpj=42498600000171&pagina=P&tamanhoPagina=50 ; CNPJ 42498600000171 = "ESTADO DO RIO DE JANEIRO" (administração direta e fundos).
Limite de consultas: HTTP 429 depois de ~10 pedidos seguidos; 4 s entre pedidos e, num 429, 60 s e nova tentativa (até 3).
Aplicar antes a migração 048.

200 NÃO É SUCESSO: só vale JSON com `data` (lista) e `totalPaginas`, e com todos os registros que `totalRegistros` promete.
Mês que falha não grava nada e não apaga nada (a carga é UPSERT por numero_controle, uma transação por mês); o cron segue.
"""
from __future__ import annotations

import argparse
import json
import re
import sys
import time
import urllib.error
import urllib.request
from datetime import date, datetime
from typing import Callable

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

URL = ('https://pncp.gov.br/api/consulta/v1/contratacoes/publicacao?dataInicial={ini}&dataFinal={fim}'
       '&codigoModalidadeContratacao={mod}&cnpj=42498600000171&pagina={pag}&tamanhoPagina=50')
MODALIDADES = (6, 4)       # pregão eletrônico, concorrência eletrônica
PAUSA = 4                  # segundos entre pedidos
ESPERA_429 = 60
TENTATIVAS_429 = 3


class Falha(Exception):
    pass


def http_get(url: str) -> tuple[int, bytes]:
    req = urllib.request.Request(url, headers={'User-Agent': 'portal-normas-doerj (carga diaria)', 'Accept': 'application/json'})
    try:
        with urllib.request.urlopen(req, timeout=60) as r:
            return r.status, r.read()
    except urllib.error.HTTPError as e:
        return e.code, b''
    except OSError as e:
        raise Falha(f'rede: {e}')


def pedir(url: str, get: Callable = http_get, dormir: Callable = time.sleep) -> dict:
    """Um pedido, com nova tentativa no 429. Devolve o JSON conferido (tem `data` lista e `totalPaginas`)."""
    for tentativa in range(TENTATIVAS_429 + 1):
        status, corpo = get(url)
        if status == 429 and tentativa < TENTATIVAS_429:
            dormir(ESPERA_429)
            continue
        break
    if status == 204:      # sem compra no período (não verificado em produção: tratado como lista vazia)
        return {'data': [], 'totalPaginas': 0, 'totalRegistros': 0}
    if status != 200:
        raise Falha(f'HTTP {status}')
    try:
        j = json.loads(corpo)
    except ValueError:
        raise Falha('resposta 200 que não é JSON')
    if not isinstance(j, dict) or not isinstance(j.get('data'), list) or not isinstance(j.get('totalPaginas'), int):
        raise Falha('JSON sem data/totalPaginas')
    return j


def coletar(ini: date, fim: date, get: Callable = http_get, dormir: Callable = time.sleep) -> list[dict]:
    """Todas as compras do intervalo nas duas modalidades. Qualquer falha levanta Falha (nada parcial)."""
    compras = []
    primeiro = True
    for mod in MODALIDADES:
        pag, total_pag, prometido, lidos = 1, 1, 0, 0
        while pag <= total_pag:
            if not primeiro:
                dormir(PAUSA)
            primeiro = False
            j = pedir(URL.format(ini=ini.strftime('%Y%m%d'), fim=fim.strftime('%Y%m%d'), mod=mod, pag=pag), get, dormir)
            total_pag = j['totalPaginas']
            prometido = j['totalRegistros'] if isinstance(j.get('totalRegistros'), int) else prometido
            lidos += len(j['data'])
            compras += [c for c in j['data'] if isinstance(c, dict)]
            pag += 1
        if lidos < prometido:
            raise Falha(f'modalidade {mod}: {lidos} de {prometido} registros')
    if compras and not any(c.get('numeroControlePNCP') for c in compras):
        raise Falha('formato mudou: nenhuma compra com numeroControlePNCP')
    return compras


def _dt(s) -> str | None:
    m = re.match(r'(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})', s if isinstance(s, str) else '')
    return f'{m.group(1)} {m.group(2)}' if m else None


def _num(v) -> float | None:
    return float(v) if isinstance(v, (int, float)) and not isinstance(v, bool) else None


def _int(v) -> int | None:
    return v if isinstance(v, int) and not isinstance(v, bool) else None


def registro(c: dict, agora: str) -> tuple | None:
    nc = str(c.get('numeroControlePNCP') or '').strip()
    if not nc:
        return None
    processo = ' '.join(str(c.get('processo') or '').split())
    unidade = c.get('unidadeOrgao') if isinstance(c.get('unidadeOrgao'), dict) else {}
    # processo_digitos: até 40 dígitos, como siga_contrato e Empresas::riscosContratos.
    return (nc[:60], _int(c.get('anoCompra')), _int(c.get('sequencialCompra')), _int(c.get('modalidadeId')),
            str(c.get('modalidadeNome') or '')[:80] or None, processo[:120] or None, re.sub(r'\D', '', processo)[:40] or None,
            ' '.join(str(c.get('objetoCompra') or '').split())[:500] or None,
            ' '.join(str(unidade.get('nomeUnidade') or '').split())[:200] or None,
            _dt(c.get('dataPublicacaoPncp')), _dt(c.get('dataAberturaProposta')), _dt(c.get('dataEncerramentoProposta')),
            _num(c.get('valorTotalEstimado')), _num(c.get('valorTotalHomologado')),
            str(c.get('situacaoCompraNome') or '')[:60] or None, 1 if c.get('srp') else 0, agora)


SQL = ('REPLACE INTO pncp_compra (numero_controle,ano,sequencial,modalidade,modalidade_nome,processo,processo_digitos,objeto,unidade,'
       'publicacao,abertura,encerramento,valor_estimado,valor_homologado,situacao,srp,coletado) VALUES (' + ','.join(['%s'] * 17) + ')')


def gravar(conexao, compras: list[dict], hoje: date | None = None) -> int:
    """UPSERT por numero_controle numa transação só; registra a extração 'PNCP' (como CEIS e CNEP). Devolve as compras gravadas."""
    agora = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    regs = [r for r in (registro(c, agora) for c in compras) if r]
    # A coleta de um mês leva minutos (pausas de 4 s no PNCP) e o MySQL derruba a conexão parada: a carga inicial de 26/11/2026
    # morreu assim em 2024-09. Reconecta antes de gravar.
    if hasattr(conexao, 'ping'):
        conexao.ping(reconnect=True)
    try:
        with conexao.cursor() as cur:
            for i in range(0, len(regs), 500):
                cur.executemany(SQL, regs[i:i + 500])
            cur.execute('SELECT COUNT(*) FROM pncp_compra')
            total = cur.fetchone()[0]
            cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)', ('PNCP', (hoje or date.today()).isoformat(), total, agora))
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(regs)


def meses(desde: str, ate: str) -> list[tuple[date, date]]:
    """'AAAA-MM' a 'AAAA-MM' -> [(1º dia, último dia)] de cada mês."""
    a, m = map(int, desde.split('-'))
    fa, fm = map(int, ate.split('-'))
    saida = []
    while (a, m) <= (fa, fm):
        prox = date(a + (m == 12), m % 12 + 1, 1)
        saida.append((date(a, m, 1), date.fromordinal(prox.toordinal() - 1)))
        a, m = prox.year, prox.month
    return saida


def dois_ultimos(hoje: date) -> tuple[str, str]:
    ant = date(hoje.year - (hoje.month == 1), (hoje.month - 2) % 12 + 1, 1)
    return ant.strftime('%Y-%m'), hoje.strftime('%Y-%m')


def carregar(conexao, periodos: list[tuple[date, date]], get: Callable = http_get, dormir: Callable = time.sleep) -> dict:
    """Mês a mês: o que falha fica de fora e os dados anteriores permanecem."""
    ok, falhas = {}, {}
    for i, (ini, fim) in enumerate(periodos):
        if i:
            dormir(PAUSA)
        chave = ini.strftime('%Y-%m')
        try:
            ok[chave] = gravar(conexao, coletar(ini, fim, get, dormir))
        except Falha as erro:
            falhas[chave] = str(erro)
            print(f'PNCP {chave}: mantidos os dados anteriores. {erro}')
    return {'gravadas': ok, 'falhas': falhas}


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--desde', help='AAAA-MM (padrão: o mês anterior)')
    p.add_argument('--ate', help='AAAA-MM (padrão: o mês atual)')
    a = p.parse_args()
    if not a.carregar:
        sys.exit(__doc__)
    d0, d1 = dois_ultimos(date.today())
    c = ligar()
    try:
        print(carregar(c, meses(a.desde or d0, a.ate or d1)))
    finally:
        c.close()
    return 0   # como CGU e SIGA: fonte de fora fora do ar não derruba o cron


if __name__ == '__main__':
    raise SystemExit(main())
