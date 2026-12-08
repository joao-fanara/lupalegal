#!/usr/bin/env python3
"""Doações eleitorais do TSE cruzadas com as contratadas do Estado (indícios D e B de docs/doacoes-eleitorais.md).

    python tools/tse_doacoes.py ANOS CNPJS.tsv PASTA_RECEITA [--candidatos ANOS] > SAIDA.csv

    python tools/tse_doacoes.py 2014,2018,2022,2026 outputs/cnpjs.tsv C:/projetos/dados-receita-cnpj \
      | ssh hostgator-fanara 'umask 077; cd ~/doerj/tools && eval "$(~/doerj-var/venv/bin/python doerj_ambiente.py)" \
        && ~/doerj-var/venv/bin/python doerj_doacoes.py -'

ANOS: eleições de doações (padrão 2014,2018,2022,2026). `--candidatos`: eleições de consulta_cand (padrão 2014,2018,2022;
2026 vem sem CPF do candidato, então não gera o tipo `candidato`). PASTA_RECEITA: pastas AAAA-MM com Socios*.zip já filtrados
das contratadas (tools/receita_baixar_socios.py). CNPJS.tsv: um CNPJ por linha (raiz = 8 primeiros dígitos).

Lê do CDN do TSE por HTTP Range, sem baixar o zip inteiro e SEM gravar nada em disco: o diretório central do zip (com ZIP64) e só
o membro do RJ, descomprimido em memória. 200 não é sucesso: confere o tamanho da faixa, a assinatura do zip local, o tamanho
descomprimido, o CRC, as colunas e o mínimo de linhas. Qualquer falha sai com código 1 e sem CSV (a saída só é escrita no fim).

Casamento (docs/doacoes-eleitorais.md §4):
  socio      CPF completo do TSE -> `cpf[3:9]` + nome normalizado iguais aos de um sócio PF da raiz (união de todas as edições
             da Receita). 2014: o doador originário PF também vira `socio`, com origem 'originaria'. Par (nome, 6 dígitos) com
             2 ou mais CPFs completos no TSE é ambíguo (homônimo): o par inteiro é descartado.
  pj         só até 2014: raiz do CNPJ do doador (direta) ou do doador originário (originaria) é de uma contratada.
  candidato  o candidato (consulta_cand) é sócio de contratada: mesmo casamento por CPF, uma linha por candidato, ano e raiz.
era_socio: 'sim' (entrada <= data), 'depois' (entrada > data), 'incerto' (sem data de entrada ou da doação); pj é sempre 'sim'.

LGPD: o CPF completo só existe na memória (para tirar os 6 dígitos e testar a ambiguidade). Nunca vai ao CSV, ao log, ao stderr
nem a arquivo. Doador que não casou não sai. O CSV (UTF-8, `;`) tem DADO PESSOAL (nome do sócio, CPF mascarado): fica fora do Git
e vai direto ao banco pela entrada padrão do ssh. O resumo agregado (sem nomes) vai para o stderr.
"""
from __future__ import annotations

import argparse
import csv
import io
import re
import struct
import sys
import unicodedata
import urllib.request
import zlib
from collections import Counter, defaultdict
from decimal import Decimal, InvalidOperation
from pathlib import Path

try:
    from .receita_cnpj import linhas, limpa
except ImportError:
    from receita_cnpj import linhas, limpa

BASE = 'https://cdn.tse.jus.br/estatistica/sead/odsele/'
COLUNAS = ['raiz', 'ano', 'tipo', 'origem', 'doador_nome', 'cpf_mascarado', 'qualificacao', 'era_socio', 'candidato_nome',
           'candidato_cargo', 'partido', 'eleito', 'situacao', 'data', 'valor']
PARLAMENTAR = ('DEPUTADO ESTADUAL', 'DEPUTADO FEDERAL', 'SENADOR')
MIN_DOACOES = 1000      # RJ tem de 20 mil a 46 mil receitas por eleição; menos que isso é arquivo quebrado
MIN_CANDIDATOS = 500


class Falha(Exception):
    """Fonte externa que respondeu 200 mas não é o que se esperava."""


# ---------------------------------------------------------------- zip remoto (HTTP Range)

class Http:
    def __init__(self, url: str):
        self.url = url

    def _abrir(self, req):
        ultimo = None
        for _ in range(3):
            try:
                return urllib.request.urlopen(req, timeout=90)
            except Exception as e:   # noqa: BLE001 rede instável: tenta de novo, depois falha com a causa
                ultimo = e
        raise Falha(f'{self.url}: {ultimo}')

    def tamanho(self) -> int:
        with self._abrir(urllib.request.Request(self.url, method='HEAD', headers={'User-Agent': 'Mozilla/5.0'})) as f:
            return int(f.headers['Content-Length'])

    def faixa(self, a: int, b: int) -> bytes:
        with self._abrir(urllib.request.Request(self.url, headers={'Range': f'bytes={a}-{b}', 'User-Agent': 'Mozilla/5.0'})) as f:
            if f.status != 206:
                raise Falha(f'{self.url}: o servidor ignorou o Range (status {f.status})')
            corpo = f.read()
        if len(corpo) != b - a + 1:
            raise Falha(f'{self.url}: faixa {a}-{b} veio com {len(corpo)} bytes')
        return corpo


def membros(fonte) -> dict[str, tuple]:
    """Diretório central do zip (ZIP64 inclusive): nome -> (csz, usz, deslocamento, método, crc)."""
    n = fonte.tamanho()
    fim = fonte.faixa(max(0, n - 70000), n - 1)
    i = fim.rfind(b'PK\x05\x06')
    if i < 0:
        raise Falha('zip sem registro de fim de diretório')
    cd_size, cd_off = struct.unpack('<II', fim[i + 12:i + 20])
    if 0xFFFFFFFF in (cd_size, cd_off):
        j = fim.rfind(b'PK\x06\x06')
        if j < 0:
            raise Falha('zip64 sem registro de fim de diretório')
        cd_size, cd_off = struct.unpack('<QQ', fim[j + 40:j + 56])
    cd = fonte.faixa(cd_off, cd_off + cd_size - 1)
    saida, p = {}, 0
    while cd[p:p + 4] == b'PK\x01\x02':
        metodo = struct.unpack('<H', cd[p + 10:p + 12])[0]
        crc, csz, usz = struct.unpack('<III', cd[p + 16:p + 28])
        nl, el, kl = struct.unpack('<HHH', cd[p + 28:p + 34])
        off = struct.unpack('<I', cd[p + 42:p + 46])[0]
        nome = cd[p + 46:p + 46 + nl].decode('cp437')
        extra, q = cd[p + 46 + nl:p + 46 + nl + el], 0
        while q + 4 <= len(extra):
            hid, hl = struct.unpack('<HH', extra[q:q + 4])
            if hid == 1:
                v = list(struct.unpack('<%dQ' % (hl // 8), extra[q + 4:q + 4 + hl]))
                if usz == 0xFFFFFFFF:
                    usz = v.pop(0)
                if csz == 0xFFFFFFFF:
                    csz = v.pop(0)
                if off == 0xFFFFFFFF:
                    off = v.pop(0)
            q += 4 + hl
        saida[nome] = (csz, usz, off, metodo, crc)
        p += 46 + nl + el + kl
    if not saida:
        raise Falha('zip sem entradas no diretório central')
    return saida


def ler_membro(fonte, m: tuple) -> bytes:
    csz, usz, off, metodo, crc = m
    h = fonte.faixa(off, off + 29)
    if h[:4] != b'PK\x03\x04':
        raise Falha('assinatura do zip local não bate no deslocamento')
    nl, el = struct.unpack('<HH', h[26:30])
    dados = fonte.faixa(off + 30 + nl + el, off + 30 + nl + el + csz - 1) if csz else b''
    if metodo == 8:
        d = zlib.decompressobj(-15)
        dados = d.decompress(dados) + d.flush()
    elif metodo != 0:
        raise Falha(f'método de compressão {metodo} não suportado')
    if len(dados) != usz or zlib.crc32(dados) != crc:
        raise Falha('membro do zip corrompido (tamanho ou CRC)')
    return dados


# ---------------------------------------------------------------- leitura e normalização (puras)

def norm(s: str) -> str:
    """minúsculas, sem acento, só letras e espaço, espaços colapsados."""
    s = unicodedata.normalize('NFKD', s or '').encode('ascii', 'ignore').decode().lower()
    return ' '.join(re.sub(r'[^a-z ]', ' ', s).split())


def chave_cab(h: str) -> str:
    return ' '.join(unicodedata.normalize('NFKD', h).encode('ascii', 'ignore').decode().lower().split())


def ler_csv(dados: bytes, minimo: int, obrigatorias: list[str]) -> list[dict]:
    """CSV do TSE (Latin-1, `;`) -> lista de dicts com o cabeçalho normalizado (sem acento, minúsculo, espaços colapsados)."""
    t = dados.decode('latin-1')
    if t.startswith('ï»¿'):
        t = t[3:]
    leitor = csv.reader(io.StringIO(t, newline=''), delimiter=';')
    cab = [chave_cab(h) for h in next(leitor, [])]
    falta = [c for c in obrigatorias if c not in cab]
    if falta:
        raise Falha('colunas ausentes: ' + ', '.join(falta))
    saida = [dict(zip(cab, r)) for r in leitor if len(r) >= len(cab)]
    if len(saida) < minimo:
        raise Falha(f'só {len(saida)} linhas (mínimo {minimo})')
    return saida


def data_iso(s: str) -> str:
    m = re.match(r'\s*(\d{2})/(\d{2})/(\d{4})', s or '') or re.match(r'\s*(\d{4})-(\d{2})-(\d{2})', s or '')
    if not m:
        return ''
    a, b, c = m.groups()
    d, mo, y = (c, b, a) if len(a) == 4 else (a, b, c)
    return f'{y}-{mo}-{d}' if 1 <= int(mo) <= 12 and 1 <= int(d) <= 31 else ''


def valor_dec(s: str) -> str:
    s = (s or '').strip()
    if ',' in s:
        s = s.replace('.', '').replace(',', '.')
    try:
        return f'{Decimal(s):.2f}' if s else ''
    except InvalidOperation:
        return ''


def digitos(s: str) -> str:
    return re.sub(r'\D', '', s or '')


COLS_2014 = dict(doc='cpf/cnpj do doador', nome='nome do doador (receita federal)', data='data da receita', valor='valor receita', cargo='cargo',
                 candidato='nome candidato', partido='sigla partido', sq='sequencial candidato', doc_orig='cpf/cnpj do doador originario',
                 nome_orig='nome do doador originario (receita federal)')
COLS_NOVO = dict(doc='nr_cpf_cnpj_doador', nome='nm_doador_rfb', data='dt_receita', valor='vr_receita', cargo='ds_cargo', candidato='nm_candidato',
                 partido='sg_partido', sq='sq_candidato')


def normalizar_doacoes(ano: int, linhas_csv: list[dict]) -> list[dict]:
    c = COLS_2014 if ano <= 2014 else COLS_NOVO
    return [{k: (l.get(v) or '').strip() for k, v in c.items()} for l in linhas_csv]


def normalizar_candidatos(linhas_csv: list[dict]) -> list[dict]:
    cols = dict(cpf='nr_cpf_candidato', nome='nm_candidato', cargo='ds_cargo', partido='sg_partido', sq='sq_candidato', sit='ds_sit_tot_turno', data='dt_eleicao')
    return [{k: (l.get(v) or '').strip() for k, v in cols.items()} for l in linhas_csv]


def resultados(cands: list[dict]) -> dict[str, tuple[int, str]]:
    """SQ_CANDIDATO -> (eleito, situação). Eleito se QUALQUER linha (turno) começa por ELEITO."""
    por: dict[str, list[str]] = defaultdict(list)
    for c in cands:
        por[c['sq']].append(c['sit'])
    saida = {}
    for sq, sits in por.items():
        eleitas = [s for s in sits if norm(s).startswith('eleito')]
        neutras = [s for s in sits if norm(s) not in ('2 turno', 'nulo', '')]
        saida[sq] = (1, eleitas[0]) if eleitas else (0, (neutras or sits)[0])
    return saida


# ---------------------------------------------------------------- sócios da Receita

def carregar_socios(pasta: Path, raizes: set[str]) -> dict:
    """(nome normalizado, 6 dígitos) -> {raiz: {nome, mascarado, qualificacao, entrada}}; união de todas as edições AAAA-MM."""
    edicoes = sorted(d for d in pasta.glob('20*') if d.is_dir())
    qual: dict[str, str] = {}
    for d in reversed(edicoes):   # a edição mais recente que tiver Qualificacoes.zip
        if (d / 'Qualificacoes.zip').exists():
            qual = {c[0]: limpa(c[1]) for c in linhas(d / 'Qualificacoes.zip')}
            break
    socios: dict = defaultdict(dict)
    for d in edicoes:
        for z in sorted(d.glob('Socios*.zip')):
            for c in linhas(z):
                if c[1] != '2' or c[0] not in raizes or not c[2].strip():
                    continue
                m6 = digitos(c[3])
                if len(m6) != 6:
                    continue
                entrada = ''
                if re.fullmatch(r'\d{8}', c[5] or '') and c[5] != '00000000':
                    entrada = data_iso(f'{c[5][:4]}-{c[5][4:6]}-{c[5][6:8]}')
                nome = ' '.join(c[2].split())
                s = socios[(norm(nome), m6)].get(c[0])
                socios[(norm(nome), m6)][c[0]] = dict(
                    nome=nome, mascarado=c[3].strip(), qualificacao=qual.get(c[4], c[4]),
                    entrada=min([x for x in (entrada, s['entrada'] if s else '') if x], default=''))
    return socios


# ---------------------------------------------------------------- cruzamento (puro: sem rede, sem disco)

def era_socio(entrada: str, data: str) -> str:
    if not entrada or not data:
        return 'incerto'
    return 'sim' if entrada <= data else 'depois'


def cruzar(raizes: set[str], socios: dict, doacoes: dict[int, list[dict]], candidatos: dict[int, list[dict]]) -> tuple[list[dict], dict]:
    """doacoes: ano -> linhas normalizadas; candidatos: ano -> linhas normalizadas de consulta_cand. Devolve (linhas do CSV, resumo)."""
    cpfs: dict = defaultdict(set)   # chave -> CPFs completos vistos no TSE, só para chaves de sócios; nunca sai daqui
    achados = []                     # (chave, dict da linha sem os campos do sócio)

    def chave(nome: str, doc: str):
        if len(doc) != 11:
            return None
        k = (norm(nome), doc[3:9])
        if k in socios:
            cpfs[k].add(doc)
            return k
        return None

    for ano, rows in doacoes.items():
        res = resultados(candidatos.get(ano, []))
        for r in rows:
            elei, sit = res.get(r['sq'], ('', ''))
            base = dict(ano=ano, candidato_nome=r['candidato'], candidato_cargo=r['cargo'], partido=r['partido'], eleito=elei, situacao=sit[:40],
                        data=data_iso(r['data']), valor=valor_dec(r['valor']))
            for doc, nome, origem in ((digitos(r['doc']), r['nome'], 'direta'), (digitos(r.get('doc_orig', '')), r.get('nome_orig', ''), 'originaria')):
                if origem == 'originaria' and doc == digitos(r['doc']):
                    continue
                if len(doc) == 14 and ano <= 2014 and doc[:8] in raizes:
                    achados.append((None, dict(base, raiz=doc[:8], tipo='pj', origem=origem, era_socio='sim')))
                else:
                    k = chave(nome, doc)
                    if k:
                        achados.append((k, dict(base, tipo='socio', origem=origem)))

    for ano, rows in candidatos.items():
        res = resultados(rows)
        vistos = {}
        for c in rows:
            v = vistos.setdefault(c['sq'], dict(c, datas=[]))
            v['datas'].append(data_iso(c['data']))
        for sq, c in vistos.items():
            k = chave(c['nome'], digitos(c['cpf']))
            if k:
                data = min([d for d in c['datas'] if d], default='')
                achados.append((k, dict(ano=ano, tipo='candidato', origem='', candidato_nome=c['nome'], candidato_cargo=c['cargo'], partido=c['partido'],
                                        eleito=res[sq][0], situacao=res[sq][1][:40], data=data, valor='')))

    ambiguos = {k for k, v in cpfs.items() if len(v) > 1}
    saida = []
    for k, d in achados:
        if k is None:
            saida.append(d)
        elif k not in ambiguos:
            for raiz, s in socios[k].items():
                saida.append(dict(d, raiz=raiz, doador_nome=s['nome'], cpf_mascarado=s['mascarado'], qualificacao=s['qualificacao'],
                                  era_socio=era_socio(s['entrada'], d['data'])))
    saida.sort(key=lambda d: (d['raiz'], d['ano'], d['tipo'], d['candidato_nome'], d['data'], d.get('doador_nome', '')))
    return saida, resumir(saida, len(ambiguos))


def resumir(linhas_out: list[dict], ambiguos: int) -> dict:
    parl = {(d['raiz'], d['ano'], d['candidato_nome']) for d in linhas_out
            if d['tipo'] == 'candidato' and d['eleito'] == 1 and d['candidato_cargo'].upper() in PARLAMENTAR and d['era_socio'] == 'sim'}
    blocos = defaultdict(set)
    for d in linhas_out:
        if d['tipo'] == 'socio' and d['era_socio'] == 'sim':
            blocos[(d['raiz'], d['ano'], d['candidato_nome'])].add((d['doador_nome'], d['cpf_mascarado']))
    return dict(linhas=len(linhas_out), por_ano_tipo=Counter((d['ano'], d['tipo']) for d in linhas_out),
                raizes=len({d['raiz'] for d in linhas_out}), ambiguos=ambiguos, parlamentares_socios=len(parl),
                grupos_b=sum(1 for v in blocos.values() if len(v) >= 2))


def gerar_csv(linhas_out: list[dict]) -> str:
    buf = io.StringIO(newline='')
    w = csv.writer(buf, delimiter=';', lineterminator='\n')
    w.writerow(COLUNAS)
    for d in linhas_out:
        w.writerow([d.get(c, '') for c in COLUNAS])
    texto = buf.getvalue()
    if re.search(r'\d{11}', texto):   # trava final: CPF completo nunca sai
        raise Falha('sequência de 11 dígitos na saída: abortado')
    return texto


# ---------------------------------------------------------------- E/S

def baixar(arquivo: str, membro: str, minimo: int, obrigatorias: list[str]) -> list[dict]:
    fonte = Http(BASE + arquivo)
    m = membros(fonte).get(membro)
    if not m:
        raise Falha(f'{arquivo}: sem o membro {membro}')
    return ler_csv(ler_membro(fonte, m), minimo, obrigatorias)


def main(argv: list[str]) -> int:
    ap = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    ap.add_argument('anos')
    ap.add_argument('cnpjs', type=Path)
    ap.add_argument('pasta', type=Path)
    ap.add_argument('--candidatos', default='2014,2018,2022')
    a = ap.parse_args(argv)
    anos = [int(x) for x in a.anos.split(',')]
    anos_cand = [int(x) for x in a.candidatos.split(',') if x]
    try:
        raizes = {l[:8] for l in a.cnpjs.read_text(encoding='utf-8').splitlines() if re.match(r'\d{8}', l)}
        if len(raizes) < 1000:
            raise Falha(f'lista de CNPJs curta demais ({len(raizes)} raízes)')
        socios = carregar_socios(a.pasta, raizes)
        if not socios:
            raise Falha('nenhum sócio PF nas edições da Receita')
        print(f'{len(raizes)} contratadas, {len(socios)} sócios PF distintos (nome + 6 dígitos)', file=sys.stderr)
        doacoes, cands = {}, {}
        for ano in anos:
            if ano <= 2014:
                arq, mem, cols = f'prestacao_contas/prestacao_final_{ano}.zip', f'receitas_candidatos_{ano}_RJ.txt', COLS_2014
            else:
                arq, mem, cols = f'prestacao_contas/prestacao_de_contas_eleitorais_candidatos_{ano}.zip', f'receitas_candidatos_{ano}_RJ.csv', COLS_NOVO
            doacoes[ano] = normalizar_doacoes(ano, baixar(arq, mem, MIN_DOACOES, list(cols.values())))
            print(f'doações {ano}: {len(doacoes[ano])} receitas', file=sys.stderr)
        for ano in anos_cand:
            obrig = ['nr_cpf_candidato', 'nm_candidato', 'ds_cargo', 'sq_candidato', 'ds_sit_tot_turno', 'dt_eleicao']
            cands[ano] = normalizar_candidatos(baixar(f'consulta_cand/consulta_cand_{ano}.zip', f'consulta_cand_{ano}_RJ.csv', MIN_CANDIDATOS, obrig))
            print(f'candidatos {ano}: {len(cands[ano])} linhas', file=sys.stderr)
        saida, r = cruzar(raizes, socios, doacoes, cands)
        texto = gerar_csv(saida)
    except (Falha, OSError, ValueError) as e:
        # ValueError e OSError podem trazer trecho da linha lida (dado pessoal): só o tipo vai para o stderr
        print(f'ERRO: {e}' if isinstance(e, Falha) else f'ERRO: {type(e).__name__} (detalhe omitido)', file=sys.stderr)
        return 1
    print(f"{r['linhas']} linhas em {r['raizes']} raízes; pares (nome, 6 dígitos) ambíguos descartados: {r['ambiguos']}", file=sys.stderr)
    for (ano, tipo), n in sorted(r['por_ano_tipo'].items()):
        print(f'  {ano} {tipo}: {n}', file=sys.stderr)
    print(f"  candidatos parlamentares eleitos que já eram sócios: {r['parlamentares_socios']} (indício D depende ainda do contrato no mandato)", file=sys.stderr)
    print(f"  grupos de 2 ou mais sócios doando ao mesmo candidato (indício B): {r['grupos_b']}", file=sys.stderr)
    sys.stdout.buffer.write(texto.encode('utf-8'))
    return 0


if __name__ == '__main__':
    raise SystemExit(main(sys.argv[1:]))
