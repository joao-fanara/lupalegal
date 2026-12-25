"""Contratos do Estado do RJ no PNCP, para o indicador "publicação fora do prazo" (art. 94 da Lei 14.133). Fora do score.

    python tools/doerj_pncp_contratos.py --carregar                                 # os 2 últimos meses, por data de PUBLICAÇÃO (cron diário)
    python tools/doerj_pncp_contratos.py --carregar --desde 2024-01 --ate AAAA-MM   # CARGA INICIAL: a rodar no servidor, uma vez

Fonte (verificada em 27/11/2026, sem login):
https://pncp.gov.br/api/consulta/v1/contratos?dataInicial=AAAAMMDD&dataFinal=AAAAMMDD&cnpjOrgao=42498600000171&pagina=P&tamanhoPagina=50
(o filtro é a data de publicação; por isso o cron relê 2 meses, para pegar os atrasados). Limite: HTTP 429 depois de ~10 pedidos
seguidos e HTTP 500 esporádico. 4 s entre pedidos; 429: 60 s; 500: 30 s; até 3 novas tentativas. Aplicar antes a migração 052.

Fornecedor de 11 dígitos (pessoa física): nem o CPF nem o nome são gravados (LGPD).
200 NÃO É SUCESSO: só vale JSON com `data` (lista) e `totalPaginas`, e com todos os registros que `totalRegistros` promete.
Mês que falha não grava nem apaga nada (UPSERT por numero_controle, uma transação por mês); o cron segue.
"""
from __future__ import annotations

import argparse
import json
import re
import sys
import time
from datetime import date, datetime
from typing import Callable

try:
    from .doerj_pncp import Falha, _dt, _int, _num, dois_ultimos, http_get, meses
    from .doerj_prazos import ligar
except ImportError:
    from doerj_pncp import Falha, _dt, _int, _num, dois_ultimos, http_get, meses
    from doerj_prazos import ligar

URL = ('https://pncp.gov.br/api/consulta/v1/contratos?dataInicial={ini}&dataFinal={fim}'
       '&cnpjOrgao=42498600000171&pagina={pag}&tamanhoPagina=50')
PAUSA = 4
ESPERA = {429: 60, 500: 30}   # segundos, por código
TENTATIVAS = 3


def pedir(url: str, get: Callable = http_get, dormir: Callable = time.sleep) -> dict:
    for tentativa in range(TENTATIVAS + 1):
        status, corpo = get(url)
        if status in ESPERA and tentativa < TENTATIVAS:
            dormir(ESPERA[status])
            continue
        break
    if status == 204:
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
    """Todos os contratos publicados no intervalo. Qualquer falha levanta Falha (nada parcial)."""
    itens, pag, total_pag, prometido, lidos = [], 1, 1, 0, 0
    while pag <= total_pag:
        if pag > 1:
            dormir(PAUSA)
        j = pedir(URL.format(ini=ini.strftime('%Y%m%d'), fim=fim.strftime('%Y%m%d'), pag=pag), get, dormir)
        total_pag = j['totalPaginas']
        prometido = j['totalRegistros'] if isinstance(j.get('totalRegistros'), int) else prometido
        lidos += len(j['data'])
        itens += [c for c in j['data'] if isinstance(c, dict)]
        pag += 1
    if lidos < prometido:
        raise Falha(f'{lidos} de {prometido} registros')
    if itens and not any(c.get('numeroControlePNCP') for c in itens):
        raise Falha('formato mudou: nenhum contrato com numeroControlePNCP')
    return itens


def _d(s) -> str | None:
    m = re.match(r'\d{4}-\d{2}-\d{2}', s if isinstance(s, str) else '')
    if not m:
        return None
    try:
        return date.fromisoformat(m.group(0)).isoformat()
    except ValueError:
        return None


def _t(v, n: int) -> str | None:
    return ' '.join(str(v or '').split())[:n] or None


def registro(c: dict, agora: str) -> tuple | None:
    nc = str(c.get('numeroControlePNCP') or '').strip()
    if not nc:
        return None
    unidade = c.get('unidadeOrgao') if isinstance(c.get('unidadeOrgao'), dict) else {}
    tipo = c.get('tipoContrato') if isinstance(c.get('tipoContrato'), dict) else {}
    ni = re.sub(r'\D', '', str(c.get('niFornecedor') or ''))
    # Pessoa física (CPF de 11 dígitos, ou tipoPessoa PF): nem o número nem o nome entram no banco.
    fisica = len(ni) == 11 or c.get('tipoPessoa') == 'PF'
    processo = _t(c.get('processo'), 120)
    return (nc[:60], _t(c.get('numeroControlePncpCompra'), 60), _t(tipo.get('nome'), 80), processo,
            re.sub(r'\D', '', processo or '')[:40] or None, _t(unidade.get('codigoUnidade'), 20), _t(unidade.get('nomeUnidade'), 200),
            None if fisica else (ni[:14] or None), None if fisica else _t(c.get('nomeRazaoSocialFornecedor'), 200),
            _t(c.get('objetoContrato'), 5000), _num(c.get('valorInicial')), _d(c.get('dataAssinatura')), _dt(c.get('dataPublicacaoPncp')),
            _d(c.get('dataVigenciaInicio')), _d(c.get('dataVigenciaFim')), _int(c.get('numeroRetificacao')), agora)


SQL = ('REPLACE INTO pncp_contrato (numero_controle,compra_controle,tipo,processo,processo_digitos,unidade_codigo,unidade_nome,'
       'fornecedor_ni,fornecedor_nome,objeto,valor_inicial,assinatura,publicacao,vigencia_inicio,vigencia_fim,retificacao,coletado) VALUES ('
       + ','.join(['%s'] * 17) + ')')


def gravar(conexao, itens: list[dict], hoje: date | None = None) -> int:
    """UPSERT por numero_controle numa transação só; registra a extração 'PNCP_CONTRATOS'. Devolve os contratos gravados."""
    agora = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    for contrato in itens:
        if not str(contrato.get('numeroControlePNCP') or '').strip():
            continue  # registro() não emitiria a linha
        for campo in ('dataAssinatura', 'dataVigenciaInicio', 'dataVigenciaFim', 'dataPublicacaoPncp'):
            valor_data = contrato.get(campo)
            if not isinstance(valor_data, str):
                continue
            if campo == 'dataPublicacaoPncp':
                if re.match(r'\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}', valor_data) and _dt(valor_data) is None:
                    raise Falha(f'data/hora civil inválida em {campo}')
            elif re.match(r'\d{4}-\d{2}-\d{2}', valor_data) and _d(valor_data) is None:
                raise Falha(f'data civil inválida em {campo}')
    regs = [r for r in (registro(c, agora) for c in itens) if r]
    if hasattr(conexao, 'ping'):   # a coleta do mês leva minutos de pausa e o MySQL derruba a conexão parada
        conexao.ping(reconnect=True)
    try:
        with conexao.cursor() as cur:
            for i in range(0, len(regs), 500):
                cur.executemany(SQL, regs[i:i + 500])
            cur.execute('SELECT COUNT(*) FROM pncp_contrato')
            total = cur.fetchone()[0]
            cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)', ('PNCP_CONTRATOS', (hoje or date.today()).isoformat(), total, agora))
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(regs)


def carregar(conexao, periodos: list[tuple[date, date]], get: Callable = http_get, dormir: Callable = time.sleep) -> dict:
    ok, falhas = {}, {}
    for i, (ini, fim) in enumerate(periodos):
        if i:
            dormir(PAUSA)
        chave = ini.strftime('%Y-%m')
        try:
            ok[chave] = gravar(conexao, coletar(ini, fim, get, dormir))
        except Falha as erro:
            falhas[chave] = str(erro)
            print(f'PNCP contratos {chave}: mantidos os dados anteriores. {erro}')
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
    return 0   # fonte de fora fora do ar não derruba o cron


if __name__ == '__main__':
    raise SystemExit(main())
