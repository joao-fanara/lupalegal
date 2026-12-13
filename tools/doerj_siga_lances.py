"""Portal de Compras do Estado (SIGA): propostas e lances das licitações eletrônicas, lidos da página de detalhe de cada uma.

    python tools/doerj_siga_lances.py --coletar --limite 600 [--pausa 3]     # cron diário: as licitações pendentes, mais recentes primeiro
    python tools/doerj_siga_lances.py --saida lances.jsonl --zip EDITAIS_E_LICITACOES.zip   # carga inicial, na máquina local, sem banco
    python tools/doerj_siga_lances.py --saida lances.jsonl --ids ids.txt                    # idem, com a lista de ids (um por linha)
    python tools/doerj_siga_lances.py --carregar-jsonl lances.jsonl                         # no servidor: grava o arquivo pronto no banco

Fonte (conferida em 09/12/2026): https://www.compras.rj.gov.br/EditaisLicitacoes/detalhar.action?filtro.idLic=N&idLic=N
(GET, sem login, ~300 KB de HTML em UTF-8). NÃO existe arquivo em massa com os lances. O download dos anexos (anexosLicitacao.action)
pede reCAPTCHA: esta ferramenta não o usa e não tenta contorná-lo. Aplicar antes a migração 061.

Estrutura da página: `PROPOSTAS DE PREÇO` -> blocos `Lote N`/`Item N` com pares (empresa, `R$ 1.234,56`); `ETAPA DE LANCES` -> `Lote N - Encerrado`
com pares em ordem cronológica (as primeiras repetem a proposta de cada participante); `CLASSIFICAÇÃO FINAL`, `HABILITAÇÃO` e
`ADJUDICAÇÃO` encerram as fases. Só vale valor no formato exato `R$ 1.234,56` (há células como "R$ 600000 seria aceitável?").
Cerca de 25% das licitações não têm propostas na página (dispensa, formato antigo): é `sem_dados`, não erro.

200 NÃO É SUCESSO: página com menos de 30 KB ou sem os marcadores do layout de detalhe (`Identificador:` e `Status:`) é falha, tentada
de novo na rodada seguinte; falha nova nunca apaga o que já foi coletado. 5 erros seguidos (rede ou página inválida) param a rodada, e as
licitações não tentadas não ficam marcadas.

CPU: o parse é leve (milissegundos por página); o tempo é de espera entre páginas (--pausa, padrão 3 s), não de CPU. 600 páginas por dia
= cerca de 30 min de relógio e bem menos de 120 s de CPU. Banco só pelo ambiente DOERJ_* (como as outras ferramentas).
"""
from __future__ import annotations

import argparse
import csv
import html
import http.client
import io
import json
import os
import re
import sys
import time
import unicodedata
import urllib.request
import zipfile
from datetime import datetime
from pathlib import Path

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

URL = 'https://www.compras.rj.gov.br/EditaisLicitacoes/detalhar.action?filtro.idLic={0}&idLic={0}'
USER_AGENT = 'Mozilla/5.0 (compatible; portal-normas-doerj; coleta diaria de lances)'
MINIMO_BYTES = 30000
ERROS_SEGUIDOS = 5
FIM_DE_FASE = ('CLASSIFICAÇÃO FINAL', 'HABILITAÇÃO', 'ADJUDICAÇÃO')
VALOR = re.compile(r'R\$\s*([\d.]+,\d{2})')
LOTE = re.compile(r'(LOTE|ITEM)\s*(\d+)')


REDE = (OSError, http.client.HTTPException)


class PaginaInvalida(ValueError):
    """A resposta veio (talvez com 200), mas não é a página de detalhe de uma licitação."""


def norm(s: str) -> str:
    """Nome para casar empresas: sem acento, caixa alta, só letras e números, sem LTDA/S A/EIRELI/ME/EPP."""
    s = unicodedata.normalize('NFKD', html.unescape(s)).encode('ascii', 'ignore').decode().upper()
    return ' '.join(re.sub(r'[^A-Z0-9 ]', ' ', re.sub(r'\b(LTDA|S A|SA|EIRELI|ME|EPP)\b', ' ', s)).split())


def celulas(texto: str) -> list[str]:
    sem_script = re.sub(r'<script.*?</script>', '', texto, flags=re.S)
    cs = (html.unescape(re.sub(r'\s+', ' ', c)).replace('\xa0', ' ').strip() for c in re.split(r'<[^>]+>', sem_script))
    return [c for c in cs if c]


def parsear(texto: str) -> dict:
    """Página de detalhe -> {'status', 'propostas', 'lances'}; cada lista tem (lote, fornecedor, 'valor com ponto decimal') na ordem da página.
    PaginaInvalida se não é a página de detalhe (tamanho mínimo e marcadores do layout)."""
    cs = celulas(texto)
    if len(texto) < MINIMO_BYTES or 'Identificador:' not in cs or 'Status:' not in cs:
        raise PaginaInvalida(f'{len(texto)} bytes, sem os marcadores da página de detalhe')
    i = cs.index('Status:') + 1
    out = {'status': (cs[i][:40] if i < len(cs) else None) or None, 'propostas': [], 'lances': []}
    fase = lote = None
    for i, c in enumerate(cs):
        u = c.upper()
        if u in ('PROPOSTAS DE PREÇO', 'PROPOSTAS DE PRECO'):
            fase = 'propostas'
        elif 'ETAPA DE LANCES' in u:
            fase = 'lances'
        elif u in FIM_DE_FASE:
            fase = None
        elif m := LOTE.match(u):
            lote = m.group(2)
        elif fase and lote and i > 0 and (m := VALOR.fullmatch(c)):
            j = i - 1
            while j > 0 and cs[j].upper().startswith('DESCLASSIFICAD'):   # "Desclassificado na avaliação de preço." fica entre o nome e o valor
                j -= 1
            out[fase].append((lote, cs[j], m.group(1).replace('.', '').replace(',', '.')))
    return out


def resolver(reg: dict, nomes: dict[str, str | None]) -> dict:
    """Põe a raiz (ou None) em cada proposta e lance, casando o nome normalizado, igualdade exata, com `nomes` {nome normalizado: raiz}.
    Nome que serve a mais de uma raiz da licitação vem como None em `nomes`."""
    for fase in ('propostas', 'lances'):
        reg[fase] = [[lote, forn, valor, nomes.get(norm(forn))] for lote, forn, valor, *_ in reg[fase]]
    return reg


def registro(id_lic: int, texto: str) -> dict:
    p = parsear(texto)
    return {'id_lic': id_lic, 'situacao': 'ok' if p['propostas'] else 'sem_dados', **p}


def juntar_nomes(pares) -> dict[str, str | None]:
    """(nome, raiz)... -> {nome normalizado: raiz}; o mesmo nome em duas raízes vira None (não adivinha)."""
    nomes: dict[str, str | None] = {}
    for nome, raiz in pares:
        n = norm(nome or '')
        if n:
            nomes[n] = raiz if nomes.get(n, raiz) == raiz else None
    return nomes


# ---------- banco ----------

def nomes_no_banco(c, id_lic: int) -> dict[str, str | None]:
    """Nomes das raízes que participaram da licitação. O banco não guarda o nome do participante (siga_participante só tem o CNPJ):
    usa a razão social da Receita e o nome nos contratos do SIGA. Cobre menos que o nome da página, e o que não casa fica sem raiz."""
    with c.cursor() as cur:
        cur.execute('SELECT DISTINCT raiz FROM siga_participante WHERE id_licitacao = %s', (id_lic,))
        raizes = [r[0] for r in cur.fetchall()]
        pares = []
        for raiz in raizes:
            cur.execute('SELECT razao_social FROM empresa_receita WHERE raiz = %s', (raiz,))
            pares += [(n, raiz) for (n,) in cur.fetchall()]
            cur.execute('SELECT DISTINCT fornecedor FROM siga_contrato WHERE cnpj LIKE %s', (raiz + '%',))
            pares += [(n, raiz) for (n,) in cur.fetchall()]
    return juntar_nomes(pares)


def escolher(c, limite: int) -> list[int]:
    """Licitações eletrônicas sem coleta, com coleta 'falha' ou coletadas antes da homologação, mais recentes primeiro."""
    with c.cursor() as cur:
        cur.execute(
            "SELECT l.id FROM siga_licitacao l LEFT JOIN siga_lance_coleta k ON k.id_lic = l.id"
            " WHERE l.modalidade LIKE '%%Eletr%%'"
            " AND (k.id_lic IS NULL OR k.situacao = 'falha' OR k.coletado_em < l.homologacao)"
            " ORDER BY l.publicacao DESC, l.id DESC LIMIT %s", (int(limite),))
        return [r[0] for r in cur.fetchall()]


def gravar(c, reg: dict, agora: datetime | None = None) -> None:
    """Uma licitação por transação: apaga e reinsere (só chega aqui página válida, já com a raiz resolvida)."""
    agora = agora or datetime.now()
    with c.cursor() as cur:
        cur.execute('DELETE FROM siga_lance WHERE id_lic = %s', (reg['id_lic'],))
        linhas = [(reg['id_lic'], lote, fase, ordem, forn[:300], raiz, valor)
                  for fase, chave in (('proposta', 'propostas'), ('lance', 'lances'))
                  for ordem, (lote, forn, valor, raiz) in enumerate(reg[chave], 1)]
        for i in range(0, len(linhas), 2000):
            cur.executemany('INSERT INTO siga_lance (id_lic,lote,fase,ordem,fornecedor,raiz,valor) VALUES (%s,%s,%s,%s,%s,%s,%s)', linhas[i:i + 2000])
        cur.execute('REPLACE INTO siga_lance_coleta (id_lic,coletado_em,situacao,n_propostas,n_lances,status_licitacao) VALUES (%s,%s,%s,%s,%s,%s)',
                    (reg['id_lic'], agora.strftime('%Y-%m-%d %H:%M:%S'), reg['situacao'], len(reg['propostas']), len(reg['lances']), reg.get('status')))
    c.commit()


def gravar_falha(c, id_lic: int, agora: datetime | None = None) -> None:
    """Marca 'falha' só se a licitação nunca foi coletada: coleta anterior (e seus lances) continua valendo."""
    with c.cursor() as cur:
        cur.execute("INSERT IGNORE INTO siga_lance_coleta (id_lic,coletado_em,situacao) VALUES (%s,%s,'falha')",
                    (id_lic, (agora or datetime.now()).strftime('%Y-%m-%d %H:%M:%S')))
    c.commit()


# ---------- rede ----------

def baixar(id_lic: int) -> str:
    req = urllib.request.Request(URL.format(id_lic), headers={'User-Agent': USER_AGENT})
    with urllib.request.urlopen(req, timeout=60) as r:
        return r.read().decode('utf-8', errors='replace')


def coletar(c, limite: int, pausa: float = 3.0, baixar_fn=baixar, dormir=time.sleep) -> dict:
    ids = escolher(c, limite)
    cont = {'escolhidas': len(ids), 'ok': 0, 'sem_dados': 0, 'falha': 0, 'rede': 0, 'parou': False}
    seguidos = 0
    for n, id_lic in enumerate(ids):
        if n:
            dormir(pausa)
        try:
            texto = baixar_fn(id_lic)
        except REDE:   # rede, HTTP, tempo: não marca a licitação (não foi tentada de verdade)
            cont['rede'] += 1
            seguidos += 1
        else:
            try:
                reg = resolver(registro(id_lic, texto), nomes_no_banco(c, id_lic))
            except PaginaInvalida:
                gravar_falha(c, id_lic)
                cont['falha'] += 1
                seguidos += 1
            else:
                gravar(c, reg)
                cont[reg['situacao']] += 1
                seguidos = 0
        if seguidos >= ERROS_SEGUIDOS:
            cont['parou'] = True
            break
    return cont


# ---------- modo local (sem banco) e carga do arquivo ----------

def ler_zip(zp: Path) -> tuple[list[int], dict[int, dict[str, str | None]]]:
    """Do zip do SIGA: ids das licitações eletrônicas (LICITACOES.CSV, modalidade com 'Eletr') e, por licitação, {nome normalizado: raiz}
    (PARTICIPANTES.CSV, coluna FORNECEDOR_PARTICIPANTE, lida pela cauda como doerj_siga_licitacoes)."""
    with zipfile.ZipFile(zp) as z:
        with z.open('LICITACOES.CSV') as f:
            ids = [int(re.sub(r'\D', '', l['ID Licitação']))
                   for l in csv.DictReader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';')
                   if 'eletr' in (l.get('Modalidade') or '').lower() and re.sub(r'\D', '', l.get('ID Licitação') or '')]
        pares: dict[int, set] = {}
        with z.open('PARTICIPANTES.CSV') as f:
            f.readline()
            for linha in io.TextIOWrapper(f, encoding='latin-1', newline=''):
                p = linha.rstrip('\r\n').split(';')
                cnpj = re.sub(r'\D', '', p[-5]) if len(p) > 14 else ''
                if len(cnpj) == 14 and p[0].strip().isdigit():
                    pares.setdefault(int(p[0]), set()).add((p[-8], cnpj[:8]))
    return sorted(ids, reverse=True), {i: juntar_nomes(v) for i, v in pares.items()}


def ja_feitos(arquivo: Path) -> set[int]:
    """Ids já gravados em `arquivo`. Uma última linha cortada por interrupção é descartada do arquivo (a licitação é refeita)."""
    feitos: set[int] = set()
    if not arquivo.exists():
        return feitos
    boas = []
    for l in arquivo.read_text(encoding='utf-8').splitlines():
        try:
            feitos.add(json.loads(l)['id_lic'])
            boas.append(l)
        except (ValueError, KeyError):
            pass
    if len(boas) == len(arquivo.read_text(encoding='utf-8').splitlines()):
        return feitos   # nada a descartar: o arquivo fica como está
    tmp = arquivo.with_name(arquivo.name + '.tmp')   # grava ao lado e troca: uma queda no meio não apaga o que já foi coletado
    with open(tmp, 'w', encoding='utf-8', newline='\n') as f:
        f.write(''.join(l + '\n' for l in boas))
    os.replace(tmp, arquivo)
    return feitos


def coletar_local(ids: list[int], saida: Path, nomes: dict[int, dict] | None = None, pausa: float = 3.0, baixar_fn=baixar, dormir=time.sleep) -> dict:
    """Uma linha JSON por licitação, em `saida`; retoma de onde parou (ids já no arquivo são pulados). Página inválida não grava linha
    (a próxima rodada tenta de novo). Para após 5 erros seguidos."""
    feitos = ja_feitos(saida)
    cont = {'novas': 0, 'puladas': 0, 'falha': 0, 'parou': False}
    seguidos, primeira = 0, True
    with open(saida, 'a', encoding='utf-8', newline='\n') as f:
        for id_lic in ids:
            if id_lic in feitos:
                cont['puladas'] += 1
                continue
            if not primeira:
                dormir(pausa)
            primeira = False
            try:
                reg = resolver(registro(id_lic, baixar_fn(id_lic)), (nomes or {}).get(id_lic, {}))
            except REDE + (PaginaInvalida,):
                cont['falha'] += 1
                seguidos += 1
            else:
                f.write(json.dumps(reg, ensure_ascii=False) + '\n')
                f.flush()
                cont['novas'] += 1
                seguidos = 0
            if seguidos >= ERROS_SEGUIDOS:
                cont['parou'] = True
                break
    return cont


def carregar_jsonl(c, arquivo: Path, agora: datetime | None = None) -> dict:
    """Grava o arquivo no banco. Raiz que veio vazia tenta de novo pelos nomes que o banco tem (razão social e contratos)."""
    cont = {'licitacoes': 0, 'ok': 0, 'sem_dados': 0}
    for linha in arquivo.read_text(encoding='utf-8').splitlines():
        reg = json.loads(linha)
        if any(x[3] is None for fase in ('propostas', 'lances') for x in reg[fase]):
            nomes = nomes_no_banco(c, reg['id_lic'])
            for fase in ('propostas', 'lances'):
                for x in reg[fase]:
                    x[3] = x[3] or nomes.get(norm(x[1]))
        gravar(c, reg, agora)
        cont['licitacoes'] += 1
        cont[reg['situacao']] += 1
    return cont


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--coletar', action='store_true')
    p.add_argument('--limite', type=int, default=600)
    p.add_argument('--pausa', type=float, default=3.0)
    p.add_argument('--saida', type=Path, help='modo local: grava um JSON por licitação neste arquivo (retoma se já existe)')
    p.add_argument('--zip', type=Path, help='com --saida: EDITAIS_E_LICITACOES.zip (ids das eletrônicas e nomes dos participantes)')
    p.add_argument('--ids', type=Path, help='com --saida: arquivo com um id por linha, no lugar do zip')
    p.add_argument('--carregar-jsonl', type=Path, dest='jsonl')
    a = p.parse_args()
    if a.saida:
        if bool(a.zip) == bool(a.ids):
            sys.exit('--saida pede --zip ou --ids (um dos dois)')
        if a.zip:
            ids, nomes = ler_zip(a.zip)
        else:
            ids, nomes = [int(l) for l in a.ids.read_text().split() if l.isdigit()], {}
        print(coletar_local(ids, a.saida, nomes, a.pausa))
        return 0
    if a.jsonl:
        c = ligar()
        try:
            print(carregar_jsonl(c, a.jsonl))
        finally:
            c.close()
        return 0
    if not a.coletar:
        sys.exit(__doc__)
    c = ligar()
    try:
        try:
            print(coletar(c, a.limite, a.pausa))
        except Exception as erro:   # o SIGA é de fora e o cron não para: ficam os dados anteriores
            c.rollback()
            print(f'SIGA lances FALHOU ({type(erro).__name__}: {erro}); mantidos os dados anteriores.', file=sys.stderr)
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
