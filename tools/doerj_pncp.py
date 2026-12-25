"""Compras do Estado do RJ no PNCP (pregão eletrônico e concorrência eletrônica, Lei 14.133), para o prazo de propostas (R003).

    python tools/doerj_pncp.py --carregar                                 # os 2 últimos meses (cron diário)
    python tools/doerj_pncp.py --carregar --desde 2023-01 --ate AAAA-MM   # CARGA INICIAL: a rodar no servidor, uma vez
                                                                          # (--ate = mês atual; uns 140 pedidos a 4 s, ~10 min)

Fonte (verificada em 25/11/2026, sem login):
https://pncp.gov.br/api/consulta/v1/contratacoes/publicacao?dataInicial=AAAAMMDD&dataFinal=AAAAMMDD&codigoModalidadeContratacao=N
&cnpj=42498600000171&pagina=P&tamanhoPagina=50 ; CNPJ 42498600000171 = "ESTADO DO RIO DE JANEIRO" (administração direta e fundos).
Limite de consultas: HTTP 429 depois de ~10 pedidos seguidos; 4 s entre pedidos e, num 429, 60 s e nova tentativa (até 3).
Aplicar antes as migrações 048 e 057 (natureza dos itens: `coletar_itens`, 200 pedidos por execução, só compras de 8 ou 9 dias úteis).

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
from datetime import date, datetime, timedelta
import unicodedata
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
    if not m:
        return None
    candidato = f'{m.group(1)} {m.group(2)}'
    try:
        # O Python 3.14 aceita 24:00:00 como meia-noite do dia seguinte; MySQL nao.
        datetime(*map(int, m.group(1).split("-")), *map(int, m.group(2).split(":")))
        return candidato
    except ValueError:
        return None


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
    for compra in compras:
        if not str(compra.get('numeroControlePNCP') or '').strip():
            continue  # registro() não emitiria a linha
        for campo in ('dataPublicacaoPncp', 'dataAberturaProposta', 'dataEncerramentoProposta'):
            valor_data = compra.get(campo)
            if isinstance(valor_data, str) and re.match(r'\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}', valor_data) and _dt(valor_data) is None:
                raise Falha(f'data/hora civil inválida em {campo}')
    regs = [r for r in (registro(c, agora) for c in compras) if r]
    # A coleta de um mês leva minutos (pausas de 4 s no PNCP) e o MySQL derruba a conexão parada: a carga inicial de 26/11/2026
    # morreu assim em 2024-09. Reconecta antes de gravar.
    if hasattr(conexao, 'ping'):
        conexao.ping(reconnect=True)
    try:
        with conexao.cursor() as cur:
            # REPLACE apaga e recria a linha: guarda a natureza dos itens (migração 057) e devolve depois, para não pedir tudo de novo todo dia.
            cur.execute('SELECT numero_controle, natureza_itens, natureza_coletada FROM pncp_compra WHERE natureza_coletada IS NOT NULL')
            natureza = {r[0]: (r[1], r[2]) for r in cur.fetchall()}
            for i in range(0, len(regs), 500):
                cur.executemany(SQL, regs[i:i + 500])
            volta = [(natureza[r[0]][0], natureza[r[0]][1], r[0]) for r in regs if r[0] in natureza]
            if volta:
                cur.executemany('UPDATE pncp_compra SET natureza_itens=%s, natureza_coletada=%s WHERE numero_controle=%s', volta)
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

# Natureza dos itens (A7, docs/indicios/prazo-curto-servicos.md): pregão só de serviço exige 10 dias úteis de prazo (art. 55, II, a), não 8.
URL_ITENS = 'https://pncp.gov.br/api/pncp/v1/orgaos/{cnpj}/compras/{ano}/{seq}/itens?pagina=1&tamanhoPagina=500'
LIMITE_ITENS = 200


def _feriados(ano: int) -> set[date]:
    """Feriados nacionais, os mesmos de Empresas::feriadosNacionais (PHP): fixos, 20/11 desde 2024, Sexta-feira Santa e Corpus Christi."""
    a, b, c = ano % 19, ano // 100, ano % 100
    d, e, f = b // 4, b % 4, (b + 8) // 25
    g = (b - f + 1) // 3
    h = (19 * a + b - d - g + 15) % 30
    i, k = c // 4, c % 4
    l = (32 + 2 * e + 2 * i - h - k) % 7
    m = (a + 11 * h + 22 * l) // 451
    mes, dia = (h + l - 7 * m + 114) // 31, (h + l - 7 * m + 114) % 31 + 1
    pascoa = date(ano, mes, dia)
    fixos = ['01-01', '04-21', '05-01', '09-07', '10-12', '11-02', '11-15', '12-25'] + (['11-20'] if ano >= 2024 else [])
    return {date.fromisoformat(f'{ano}-{x}') for x in fixos} | {pascoa - timedelta(days=2), pascoa + timedelta(days=60)}


def dias_uteis(de: date, ate: date) -> int:
    """Dias úteis depois de `de` e até `ate` inclusive (sem sábado, domingo e feriado nacional), como Empresas::diasUteis."""
    n, d = 0, de + timedelta(days=1)
    while d <= ate:
        if d.weekday() < 5 and d not in _feriados(d.year):
            n += 1
        d += timedelta(days=1)
    return n


def dias_uteis_da_compra(publicacao, abertura, encerramento, situacao) -> int | None:
    """Como Empresas::diasUteisDaCompra: divulgação = a mais antiga entre publicação e abertura; cancelada, revogada, anulada ou deserta não mede."""
    sit = unicodedata.normalize('NFD', str(situacao or '').lower()).encode('ascii', 'ignore').decode()
    if not encerramento or re.search(r'cancel|revog|anul|desert', sit):
        return None
    datas = [str(x)[:10] for x in (publicacao, abertura) if x]
    ate = str(encerramento)[:10]
    if not datas or ate < min(datas):
        return None
    return dias_uteis(date.fromisoformat(min(datas)), date.fromisoformat(ate))


def natureza_dos_itens(corpo: bytes) -> str | None:
    """'M', 'S' ou 'MS' se a resposta é uma lista não vazia de itens com materialOuServico M/S; senão None (200 não é sucesso)."""
    try:
        j = json.loads(corpo)
    except ValueError:
        return None
    if not isinstance(j, list) or not j or not all(isinstance(i, dict) and i.get('materialOuServico') in ('M', 'S') for i in j):
        return None
    return ''.join(sorted({i['materialOuServico'] for i in j}))


def coletar_itens(conexao, get: Callable = http_get, dormir: Callable = time.sleep, limite: int = LIMITE_ITENS) -> dict:
    """Natureza dos itens das compras com 8 ou 9 dias úteis de prazo (as únicas em que muda o fator). No máximo `limite` pedidos por execução.

    Resposta fora do padrão não grava (a compra fica sem natureza e é tentada de novo). HTTP 429 ou falha de rede para a execução.
    ponytail: só a primeira página de 500 itens; compra com mais itens que isso é rara e a natureza dela sai da amostra.
    """
    with conexao.cursor() as cur:
        cur.execute('SELECT numero_controle, publicacao, abertura, encerramento, situacao FROM pncp_compra '
                    'WHERE natureza_coletada IS NULL AND encerramento IS NOT NULL')
        linhas = cur.fetchall()
    # Seleção fina em Python (a mesma regra do PHP); as mais recentes primeiro.
    fila = sorted((str(l[3]), l[0]) for l in linhas if dias_uteis_da_compra(l[1], l[2], l[3], l[4]) in (8, 9))
    fila = [nc for _, nc in reversed(fila)]
    saida = {'candidatas': len(fila), 'gravadas': 0, 'puladas': 0, 'parou': None}
    pedidos = 0
    for nc in fila:
        m = re.fullmatch(r'(\d{14})-1-(\d+)/(\d{4})', nc)
        if not m:
            saida['puladas'] += 1
            continue
        if pedidos >= limite:
            break
        if pedidos:
            dormir(PAUSA)
        pedidos += 1
        try:
            status, corpo = get(URL_ITENS.format(cnpj=m.group(1), ano=m.group(3), seq=int(m.group(2))))
        except Falha as erro:
            saida['parou'] = str(erro)
            break
        if status == 429:
            saida['parou'] = 'HTTP 429'
            break
        nat = natureza_dos_itens(corpo) if status == 200 else None
        if nat is None:
            saida['puladas'] += 1
            continue
        if hasattr(conexao, 'ping'):
            conexao.ping(reconnect=True)
        with conexao.cursor() as cur:
            cur.execute('UPDATE pncp_compra SET natureza_itens=%s, natureza_coletada=%s WHERE numero_controle=%s',
                        (nat, datetime.now().strftime('%Y-%m-%d %H:%M:%S'), nc))
        conexao.commit()
        saida['gravadas'] += 1
    saida['faltam'] = saida['candidatas'] - saida['gravadas'] - saida['puladas']
    return saida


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
        try:
            print('itens', coletar_itens(c))
        except Falha as erro:
            print(f'PNCP itens: mantidos os dados anteriores. {erro}')
    finally:
        c.close()
    return 0   # como CGU e SIGA: fonte de fora fora do ar não derruba o cron


if __name__ == '__main__':
    raise SystemExit(main())
