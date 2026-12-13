"""Preço de medicamento (comprimido e cápsula): SIGA contra o Banco de Preços em Saúde (BPS) e contra o próprio Estado.

    python tools/doerj_preco_medicamento.py --carregar                      # baixa SIGA e BPS, confere e carrega preco_medicamento
    python tools/doerj_preco_medicamento.py --carregar --zip CONTRATOS.zip --bps PASTA
    python tools/doerj_preco_medicamento.py --medir [--zip CONTRATOS.zip] [--bps PASTA]   # mesmo cálculo, sem banco

Contexto das fichas do contrato e da empresa, FORA DO SCORE. Medição que motivou: docs/fluxos/18-medicoes.md, "Piloto de preço:
medicamento contra o Banco de Preços em Saúde". Aplicar antes a migração 059.

Fontes (sem login):
    https://www.compras.rj.gov.br/siga/imagens/CONTRATOS.zip   (CONTRATOS.CSV e ITENS_CONTRATOS.CSV, latin-1, ';')
    https://www.gov.br/saude/pt-br/acesso-a-informacao/banco-de-precos/bases-anuais-compiladas/<base>/@@download/file   (xlsx)

200 NÃO É SUCESSO: o zip do SIGA precisa ser zip, ter os cabeçalhos esperados e o mínimo de linhas; cada base do BPS precisa ter a
assinatura de xlsx (PK), o cabeçalho das colunas e o mínimo de linhas. Base que falha entra no aviso e a carga segue com as outras;
sem nenhuma base, ou com o SIGA inválido, a tabela não é trocada e ficam os dados anteriores.

Só biblioteca padrão (o servidor não tem openpyxl): o xlsx é lido com zipfile e ElementTree em fluxo. Troca atômica: tudo vai para
preco_medicamento_novo e um RENAME TABLE troca no fim.
"""
from __future__ import annotations

import argparse
import csv
import io
import re
import shutil
import statistics
import sys
import tempfile
import unicodedata
import urllib.request
import zipfile
import xml.etree.ElementTree as ET
from collections import Counter, defaultdict
from datetime import datetime, timedelta
from pathlib import Path

try:
    from .doerj_prazos import ligar
except ImportError:
    from doerj_prazos import ligar

URL_SIGA = 'https://www.compras.rj.gov.br/siga/imagens/CONTRATOS.zip'
PAGINA_BPS = 'https://www.gov.br/saude/pt-br/acesso-a-informacao/banco-de-precos/bases-anuais-compiladas'
BASES_BPS = ('registro-de-compras-compilado-ano-base-2019', 'registro-de-compras-compilado-ano-base-2020',
             'registro-de-compras-compilado-ano-base-2021', 'registro-de-compras-compilado-ano-base-2022',
             'registro-de-compras-compilados-ano-base-2023-2024')
MINIMO_LINHAS_BPS = 5000          # linhas de dados por base; abaixo disso a base é recusada
MINIMO_CONTRATOS = 50000
MINIMO_ITENS = 100000
MINIMO_COMPRAS = 5                # compras do BPS na chave e no ano para valer como referência
SUBELEMENTO = '33903007'          # medicamento
COLUNAS_CONTRATOS = ('Código do Contrato', 'Contratação', 'Data Contratação', 'Unidade', 'CPF/CNPJ')
COLUNAS_ITENS = ('Contratação', 'ID Item', 'Item', 'Qtde Original', 'VL. Unit.Original', 'Subelemento')
COLUNAS_BPS = ('UNIDADE DE FORNECIMENTO', 'DESCRICAO CATMAT', 'PRECO UNITARIO', 'COMPRA', 'NOME INSTITUICAO')
# nomes de coluna das bases de 2019-2021 -> nome canônico (cabeçalho já normalizado)
SINONIMOS_BPS = {'DESCRICAO': 'DESCRICAO CATMAT', 'UNIDADE FORNECIMENTO': 'UNIDADE DE FORNECIMENTO', 'DATA COMPRA': 'COMPRA',
                 'NOME DA INSTITUICAO': 'NOME INSTITUICAO', 'UNITARIO': 'PRECO UNITARIO', 'QUANTIDADE': 'QTD ITENS COMPRADOS'}
STOP = {'DE', 'DA', 'DO', 'E', 'SAL', 'BASE', 'EQUIVALENTE', 'A'}
FORMAS = {'COMPRIMIDO': 'comprimido', 'CAPSULA': 'cápsula'}
RE_BPS = re.compile(r'\s*([^,:]+),\s*(?:DOSAGEM|CONCENTRACAO)\s*:\s*([\d.,]+)\s*(MG|G|MCG|UI)\s*')
NS = '{http://schemas.openxmlformats.org/spreadsheetml/2006/main}'
SQL_INSERT = ('INSERT INTO preco_medicamento_novo (contratacao,codigo_siga,raiz,unidade,ano,id_item,medicamento,chave,qtde,vl_unit,'
              'bps_n,bps_mediana,bps_p25,bps_p75,estado_n,estado_min,estado_min_unidade,estado_min_contratacao,carregado_em) VALUES ('
              + ','.join(['%s'] * 19) + ')')


# ---------- normalização (regra do piloto) ----------

def sa(s) -> str:
    """Sem acento e em maiúsculas."""
    return unicodedata.normalize('NFKD', str(s or '')).encode('ascii', 'ignore').decode().upper()


def nome(s: str) -> str:
    """Princípio ativo normalizado: sem acento, sem parênteses, só letras, sem DE DA DO E SAL BASE EQUIVALENTE A, palavras ordenadas."""
    t = re.sub(r'\(.*?\)', '', sa(s))
    t = re.sub(r'[^A-Z ]', ' ', t)
    return ' '.join(sorted(p for p in t.split() if p not in STOP))


def dose(n, u) -> str | None:
    """'25' + 'MG' -> '25 MG'; G vira MG (x1000); vírgula decimal. Número ilegível: None."""
    n = sa(n).replace(',', '.').strip()
    u = sa(u).replace(' ', '')
    try:
        v = float(n)
    except ValueError:
        return None
    if u == 'G':
        v, u = v * 1000, 'MG'
    return f'{v:g} {u}'


def forma(s) -> str | None:
    """Só COMPRIMIDO ou CAPSULA exatos: 'COMPRIMIDO REVESTIDO' e afins ficam fora."""
    return sa(s).strip() if sa(s).strip() in FORMAS else None


def chave_bps(descricao, un_fornecimento) -> str | None:
    """Chave do BPS: unidade de fornecimento COMPRIMIDO ou CAPSULA e descrição CATMAT que case INTEIRA com '<nome>, DOSAGEM: <n> <un>'."""
    f = forma(un_fornecimento)
    m = RE_BPS.fullmatch(sa(descricao)) if f else None
    d = dose(m[2], m[3]) if m else None
    return f'{nome(m[1])} | {d} | {f}' if d else None


def ano_de(v) -> int | None:
    """Ano de uma data do xlsx: serial do Excel (número) ou texto dd/mm/aaaa ou aaaa-mm-dd."""
    if isinstance(v, (int, float)):
        try:
            return (datetime(1899, 12, 30) + timedelta(days=float(v))).year
        except (OverflowError, ValueError):
            return None
    m = re.search(r'(\d{4})-\d{2}-\d{2}', str(v or '')) or re.search(r'\d{2}/\d{2}/(\d{4})', str(v or ''))
    return int(m[1]) if m else None


def numero(v) -> float | None:
    if isinstance(v, (int, float)):
        return float(v)
    try:
        return float(str(v).strip().replace(',', '.'))
    except ValueError:
        return None


def numero_siga(t: str | None) -> float:
    """Número do SIGA (1.234,56). Ilegível vira 0."""
    try:
        return float((t or '').strip().replace('.', '').replace(',', '.'))
    except ValueError:
        return 0.0


# ---------- leitor xlsx (zipfile + ElementTree em fluxo) ----------

def coluna(ref: str) -> int:
    """'AB12' -> 27 (índice da coluna, base 0)."""
    n = 0
    for ch in re.match(r'[A-Z]+', ref)[0]:
        n = n * 26 + ord(ch) - 64
    return n - 1


def textos_compartilhados(z: zipfile.ZipFile) -> list[str]:
    if 'xl/sharedStrings.xml' not in z.namelist():
        return []
    saida: list[str] = []
    with z.open('xl/sharedStrings.xml') as f:
        for _, el in ET.iterparse(f):
            if el.tag == NS + 'si':
                # texto simples (<t>) ou rico (<r><t>); a leitura fonética (<rPh>) fica de fora
                saida.append(''.join(t.text or '' for k in el if k.tag in (NS + 't', NS + 'r') for t in ([k] if k.tag == NS + 't' else k.iter(NS + 't'))))
                el.clear()
    return saida


def ler_xlsx(caminho: Path):
    """Gera (aba, linha) para cada linha de cada aba; linha é uma lista por coluna (None onde a célula é vazia).
    Texto vem como str, número como float, data como o serial do Excel (use ano_de)."""
    with zipfile.ZipFile(caminho) as z:
        textos = textos_compartilhados(z)
        abas = sorted((n for n in z.namelist() if re.fullmatch(r'xl/worksheets/sheet\d+\.xml', n)),
                      key=lambda n: int(re.search(r'(\d+)\.xml', n)[1]))
        for aba in abas:
            with z.open(aba) as f:
                for _, row in ET.iterparse(f):
                    if row.tag != NS + 'row':
                        continue
                    linha: list = []
                    for c in row.iter(NS + 'c'):
                        i = coluna(c.get('r') or 'A1')
                        linha.extend([None] * (i + 1 - len(linha)))
                        tipo, v = c.get('t'), c.find(NS + 'v')
                        if tipo == 'inlineStr':
                            valor = ''.join(t.text or '' for t in c.iter(NS + 't'))
                        elif v is None or v.text is None:
                            valor = None
                        elif tipo == 's':
                            valor = textos[int(v.text)]
                        elif tipo in ('str', 'e'):
                            valor = v.text
                        elif tipo == 'b':
                            valor = float(v.text)
                        else:
                            try:
                                valor = float(v.text)
                            except ValueError:
                                valor = v.text
                        linha[i] = valor
                    yield aba, linha
                    row.clear()


# ---------- BPS ----------

def cabecalho_bps(linha: list) -> list[str] | None:
    """O cabeçalho é a primeira linha cuja 1ª célula contém 'digo BR' ou 'Nome Institui' (sem acento). Colunas normalizadas."""
    primeira = sa(linha[0]) if linha and linha[0] is not None else ''
    if 'DIGO BR' in primeira or 'NOME INSTITUI' in primeira:
        return [' '.join(sa(c).split()) for c in linha]
    return None


def ler_bps(caminho: Path, minimo: int | None = None) -> list[tuple]:
    """Compras de comprimido e cápsula de uma base do BPS: (chave, ano, instituição, preço, quantidade, data). ValueError se a base não serve."""
    minimo = MINIMO_LINHAS_BPS if minimo is None else minimo
    with open(caminho, 'rb') as f:
        if f.read(4) != b'PK\x03\x04':
            raise ValueError(f'{caminho.name} não é xlsx (o servidor pode ter devolvido página de erro com 200)')
    saida, linhas, cab, aba_atual = [], 0, None, None
    try:
        for aba, linha in ler_xlsx(caminho):
            if aba != aba_atual:
                aba_atual, cab = aba, None   # cada aba tem o seu cabeçalho, depois das linhas de aviso
            if cab is None:
                cab = cabecalho_bps(linha)
                if cab is not None:
                    cab = [SINONIMOS_BPS[c] if c in SINONIMOS_BPS and SINONIMOS_BPS[c] not in cab else c for c in cab]   # o nome varia entre as bases
                    faltam = [c for c in COLUNAS_BPS if c not in cab]
                    if faltam:
                        raise ValueError(f'{caminho.name}: cabeçalho mudou, faltam {faltam}')
                continue
            linhas += 1
            d = {k: (linha[i] if i < len(linha) else None) for i, k in enumerate(cab)}
            chave, preco, ano = chave_bps(d.get('DESCRICAO CATMAT'), d.get('UNIDADE DE FORNECIMENTO')), numero(d.get('PRECO UNITARIO')), ano_de(d.get('COMPRA'))
            if chave and preco and preco > 0 and ano:
                saida.append((chave, ano, sa(d.get('NOME INSTITUICAO')), preco, d.get('QTD ITENS COMPRADOS'), d.get('COMPRA')))
    except zipfile.BadZipFile:
        raise ValueError(f'{caminho.name} não é xlsx válido')
    if linhas < minimo:
        raise ValueError(f'{caminho.name}: só {linhas} linhas de dados (mínimo {minimo}); arquivo incompleto ou sem cabeçalho?')
    return saida


def juntar_bps(listas: list[list[tuple]]) -> dict[tuple, list[float]]:
    """(chave, ano) -> preços. A mesma compra repetida (mesma instituição, preço, quantidade e data, mesma chave e ano) conta uma vez."""
    vistos: set = set()
    ref: dict[tuple, list[float]] = defaultdict(list)
    for compras in listas:
        for chave, ano, inst, preco, qtd, data in compras:
            if (chave, ano, inst, preco, qtd, data) in vistos:
                continue
            vistos.add((chave, ano, inst, preco, qtd, data))
            ref[(chave, ano)].append(preco)
    return ref


def baixar_arquivo(url: str, destino: Path, agente: str = 'portal-normas-doerj (preço de medicamento)') -> Path:
    destino.parent.mkdir(parents=True, exist_ok=True)
    req = urllib.request.Request(url, headers={'User-Agent': agente})
    with urllib.request.urlopen(req, timeout=600) as r, open(destino, 'wb') as f:
        shutil.copyfileobj(r, f, 1 << 20)   # em disco, sem guardar o arquivo na memória
    return destino


def carregar_bps(pasta: Path | None, trabalho: Path) -> tuple[dict, list[str], int]:
    """Lê as bases do BPS (da pasta, se dada; senão baixa). Devolve (referência, avisos, bases lidas). Base que falha vira aviso."""
    listas, avisos = [], []
    for slug in BASES_BPS:
        try:
            if pasta:
                caminho = pasta / f'{slug}.xlsx'
                if not caminho.exists():
                    raise ValueError(f'{caminho.name} não está na pasta')
            else:
                caminho = baixar_arquivo(f'{PAGINA_BPS}/{slug}/@@download/file', trabalho / f'{slug}.xlsx')
            listas.append(ler_bps(caminho))
        except Exception as erro:   # fonte de fora: uma base ruim não derruba as outras
            avisos.append(f'BPS {slug}: {type(erro).__name__}: {erro}')
        finally:
            if not pasta:
                (trabalho / f'{slug}.xlsx').unlink(missing_ok=True)
    return juntar_bps(listas), avisos, len(listas)


# ---------- SIGA ----------

def ler_zip_siga(zp: Path) -> tuple[list[dict], list[list[str]]]:
    """Contratos (dicts com só o que se usa) e itens de medicamento (linhas cruas) de dentro do CONTRATOS.zip. ValueError se não serve."""
    try:
        z = zipfile.ZipFile(zp)
    except zipfile.BadZipFile:
        raise ValueError(f'{zp.name} não é zip (o servidor pode ter devolvido página de erro com 200)')
    with z:
        faltam = {'CONTRATOS.CSV', 'ITENS_CONTRATOS.CSV'} - set(z.namelist())
        if faltam:
            raise ValueError(f'{zp.name}: faltam {sorted(faltam)}')
        with z.open('CONTRATOS.CSV') as f:
            leitor = csv.reader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';')
            h = [c.strip() for c in next(leitor, [])]
            if [c for c in COLUNAS_CONTRATOS if c not in h]:
                raise ValueError(f'CONTRATOS.CSV: cabeçalho mudou, faltam {[c for c in COLUNAS_CONTRATOS if c not in h]}')
            ix = {c: h.index(c) for c in COLUNAS_CONTRATOS}
            contratos, total = {}, 0
            for r in leitor:
                total += 1
                if len(r) > max(ix.values()):
                    contratos[r[ix['Contratação']]] = {k: r[i] for k, i in ix.items()}
        if total < MINIMO_CONTRATOS:
            raise ValueError(f'CONTRATOS.CSV: só {total} linhas (mínimo {MINIMO_CONTRATOS}); arquivo incompleto?')
        with z.open('ITENS_CONTRATOS.CSV') as f:
            leitor = csv.reader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';')
            h = [c.strip() for c in next(leitor, [])]
            if [c for c in COLUNAS_ITENS if c not in h]:
                raise ValueError(f'ITENS_CONTRATOS.CSV: cabeçalho mudou, faltam {[c for c in COLUNAS_ITENS if c not in h]}')
            ix = {c: h.index(c) for c in COLUNAS_ITENS}
            itens, total = [], 0
            for r in leitor:
                total += 1
                if len(r) > max(ix.values()) and r[ix['Subelemento']] == SUBELEMENTO and r[ix['Contratação']] in contratos:
                    itens.append([r[ix[c]] for c in COLUNAS_ITENS])
        if total < MINIMO_ITENS:
            raise ValueError(f'ITENS_CONTRATOS.CSV: só {total} linhas (mínimo {MINIMO_ITENS}); arquivo incompleto?')
    return contratos, itens


def itens_medicamento(contratos: dict, itens: list[list[str]]) -> list[dict]:
    """Itens de comprimido e cápsula com princípio ativo, dose e forma legíveis na descrição. Ano = ano da Data Contratação."""
    saida = []
    for contratacao, id_item, desc, qtde, preco, _sub in itens:
        d = sa(desc)
        g = lambda k: (re.search(k + r'\s*:\s*([^,]+)', d) or [None, None])[1]
        pa, ff, un = g('PRINCIPIO ATIVO'), g('FORMA FARMACEUTICA'), g('UNIDADE')
        # a dose pode ter vírgula decimal ('0,5, UNIDADE: MG'): sem isto ela viraria '0' e doses diferentes cairiam na mesma chave
        dz = (re.search(r'CONCENTRACAO / DOSAGEM\s*:\s*([^,]+(?:,\d+)?)', d) or [None, None])[1]
        f = forma(ff)
        ds = dose(dz, un) if dz and un else None
        if not (pa and f and ds):
            continue
        c = contratos[contratacao]
        data = (c['Data Contratação'] or '')
        cnpj = re.sub(r'\D', '', c['CPF/CNPJ'] or '')
        codigo = re.sub(r'\D', '', c['Código do Contrato'] or '')
        try:
            ano = int(data[6:10]) if len(data) >= 10 else None
        except ValueError:
            ano = None
        saida.append({'contratacao': contratacao[:20], 'codigo_siga': int(codigo) if codigo else None,
                      'raiz': cnpj[:8] if len(cnpj) == 14 else None, 'unidade': ' '.join((c['Unidade'] or '').split())[:120], 'ano': ano,
                      'id_item': int(re.sub(r'\D', '', id_item) or 0), 'medicamento': f'{" ".join(pa.split())} {ds}, {FORMAS[f]}'[:200],
                      'chave': f'{nome(pa)} | {ds} | {f}'[:200], 'qtde': numero_siga(qtde), 'vl_unit': numero_siga(preco)})
    return saida


def comparar(itens: list[dict], ref: dict[tuple, list[float]]) -> list[dict]:
    """Junta cada item às duas referências. Fica quem tem bps_n >= 5 ou ao menos uma outra contratação do Estado na chave e no ano.
    vl_unit <= 0, ano ilegível e valores que não cabem na coluna ficam de fora."""
    validos = [i for i in itens if i['ano'] and 0 < i['vl_unit'] < 1e11 and i['qtde'] < 1e13 and i['id_item'] > 0]
    grupos: dict[tuple, list[dict]] = defaultdict(list)
    for i in validos:
        grupos[(i['chave'], i['ano'])].append(i)
    saida = []
    for i in validos:
        rf = ref.get((i['chave'], i['ano']), [])
        outros = [o for o in grupos[(i['chave'], i['ano'])] if o['contratacao'] != i['contratacao']]
        menor = min(outros, key=lambda o: o['vl_unit']) if outros else None
        i = dict(i, bps_n=len(rf), bps_mediana=None, bps_p25=None, bps_p75=None, estado_n=len(outros),
                 estado_min=menor['vl_unit'] if menor else None, estado_min_unidade=menor['unidade'] if menor else None,
                 estado_min_contratacao=menor['contratacao'] if menor else None)
        if len(rf) >= MINIMO_COMPRAS:
            q = statistics.quantiles(rf, n=4)
            i.update(bps_mediana=statistics.median(rf), bps_p25=q[0], bps_p75=q[2])
        if i['bps_n'] >= MINIMO_COMPRAS or i['estado_n'] >= 1:
            saida.append(i)
    return saida


def medidas(linhas: list[dict], elegiveis: int) -> dict:
    """Os agregados do documento 18: casadas (5 ou mais compras no BPS), gasto, gasto à mediana, % acima, distribuição da razão."""
    cas = [l for l in linhas if l['bps_mediana']]
    gasto = sum(l['vl_unit'] * l['qtde'] for l in cas)
    mediana = sum(l['bps_mediana'] * l['qtde'] for l in cas)
    faixas = [('< 0,8', 0.8), ('0,8-1,25', 1.25), ('1,25-2', 2), ('2-5', 5), ('>= 5', float('inf'))]
    cont = Counter()
    for l in cas:
        r = l['vl_unit'] / l['bps_mediana']
        cont[next(n for n, lim in faixas if r < lim)] += 1
    dois = [l for l in cas if l['vl_unit'] >= 2 * l['bps_mediana']]
    return {'casadas': len(cas), 'elegiveis_2022_2024': elegiveis, 'gasto': round(gasto, 2), 'gasto_a_mediana': round(mediana, 2),
            'pct_acima': round((gasto / mediana - 1) * 100, 1) if mediana else None, 'razao': {n: cont[n] for n, _ in faixas},
            'n_2x_ou_mais': len(dois), 'excesso_2x': round(sum((l['vl_unit'] - l['bps_mediana']) * l['qtde'] for l in dois), 2)}


# ---------- banco ----------

def tupla(l: dict, agora: str) -> tuple:
    return (l['contratacao'], l['codigo_siga'], l['raiz'], l['unidade'], l['ano'], l['id_item'], l['medicamento'], l['chave'], l['qtde'],
            l['vl_unit'], l['bps_n'], l['bps_mediana'], l['bps_p25'], l['bps_p75'], l['estado_n'], l['estado_min'], l['estado_min_unidade'],
            l['estado_min_contratacao'], agora)


def gravar(conexao, linhas: list[dict], lote: int = 2000) -> int:
    """Grava em preco_medicamento_novo e troca (RENAME TABLE atômico). Sem linhas, não troca e levanta ValueError."""
    if not linhas:
        raise ValueError('nenhuma linha com comparação; mantidos os dados anteriores')
    agora = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    with conexao.cursor() as cur:
        cur.execute('DROP TABLE IF EXISTS preco_medicamento_novo')
        cur.execute('CREATE TABLE preco_medicamento_novo LIKE preco_medicamento')
        for i in range(0, len(linhas), lote):
            cur.executemany(SQL_INSERT, [tupla(l, agora) for l in linhas[i:i + lote]])
        cur.execute('RENAME TABLE preco_medicamento TO preco_medicamento_velho, preco_medicamento_novo TO preco_medicamento')
        cur.execute('DROP TABLE preco_medicamento_velho')
    conexao.commit()
    return len(linhas)


def calcular(zp: Path, pasta_bps: Path | None, trabalho: Path) -> tuple[list[dict], int, list[str], int]:
    """(linhas com comparação, itens elegíveis em 2022-2024, avisos do BPS, bases do BPS lidas). ValueError se o SIGA não serve."""
    contratos, itens = ler_zip_siga(zp)
    todos = itens_medicamento(contratos, itens)
    ref, avisos, lidas = carregar_bps(pasta_bps, trabalho)
    elegiveis = sum(1 for i in todos if i['ano'] in (2022, 2023, 2024))
    return comparar(todos, ref), elegiveis, avisos, lidas


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--medir', action='store_true', help='mesmo cálculo, sem banco; imprime os agregados do documento 18')
    p.add_argument('--zip', type=Path, help='CONTRATOS.zip já baixado (em vez de baixar)')
    p.add_argument('--bps', type=Path, help='pasta com as bases do BPS já baixadas (<slug>.xlsx); sem ela, baixa')
    p.add_argument('--trabalho', type=Path, default=None, help='pasta de download (padrão: temporária)')
    a = p.parse_args()
    if not (a.carregar or a.medir):
        sys.exit(__doc__)
    with tempfile.TemporaryDirectory(prefix='preco-med-') as tmp:
        trabalho = a.trabalho or Path(tmp)
        try:
            zp = a.zip or baixar_arquivo(URL_SIGA, trabalho / 'CONTRATOS.zip')
            linhas, elegiveis, avisos, lidas = calcular(zp, a.bps, trabalho)
            for aviso in avisos:
                print(aviso, file=sys.stderr)
            if lidas == 0:
                raise ValueError('nenhuma base do BPS veio; mantidos os dados anteriores')
            if a.medir:
                for k, v in medidas(linhas, elegiveis).items():
                    print(f'{k}: {v}')
                return 0
            c = ligar()
            try:
                print({'linhas': gravar(c, linhas), 'bases_bps': lidas, 'avisos': len(avisos)})
            except Exception:
                c.rollback()
                with c.cursor() as cur:
                    cur.execute('DROP TABLE IF EXISTS preco_medicamento_novo')
                c.commit()
                raise
            finally:
                c.close()
        except Exception as erro:   # fonte de fora: o cron não para, ficam os dados anteriores
            print(f'Preço de medicamento FALHOU ({type(erro).__name__}: {erro}); mantidos os dados anteriores.', file=sys.stderr)
            return 0 if a.carregar else 1
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
