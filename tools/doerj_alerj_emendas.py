"""Emendas impositivas da ALERJ (portal de transparência novo), com o CNPJ do beneficiário e a execução somada por emenda.

    python tools/doerj_alerj_emendas.py --carregar                    # baixa anos.json, emendas-<ano>.json e a execução do ano
    python tools/doerj_alerj_emendas.py --carregar --arquivos PASTA   # usa os JSONs já baixados (mesmos nomes do site)

Fonte (verificada em 17/12/2026, sem login), https://cgpof.alerj.rj.gov.br/:
  emendas/dados/anos.json                    lista de {ano, arquivo, atualizado, emendas, total, ...}
  emendas/dados/emendas-<ano>.json           uma linha por emenda (colunas por nome, linhas em lista)
  paineis/dados/despesas-emendas-impositivas-<ano>.json  execução do ano corrente (índice paineis/dados/indice.json)
  paineis/dados-fixos/emendas-impositivas-<ano>.json     execução de ano fechado (índice paineis/dados-fixos/indice.json)
O `identificador` da emenda é o `cod_emenda` da execução, que tem várias linhas por emenda: somam-se. A execução é da EMENDA,
não do pagamento ao beneficiário. Aplicar antes a migração 074.

200 NÃO É SUCESSO: um ano só é aceito se o corpo é JSON com `colunas` e `linhas`, as colunas usadas existem, o número de linhas é
o `emendas` declarado em anos.json e a execução cobre ao menos 95% das emendas. Ano recusado mantém os dados anteriores e não
derruba o cron (saída 0, como a CGU). CNPJ só entra com dígito verificador válido; senão fica NULL e é contado no resumo.
"""
from __future__ import annotations

import argparse
import json
import re
import sys
import urllib.request
from datetime import date, datetime
from decimal import ROUND_HALF_UP, Decimal, InvalidOperation
from pathlib import Path

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import cnpj_valido
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import cnpj_valido

BASE = 'https://cgpof.alerj.rj.gov.br/'
URL_ANOS = BASE + 'emendas/dados/anos.json'
PASTA_EMENDAS = BASE + 'emendas/dados/'
PASTA_DIARIA = BASE + 'paineis/dados/'
PASTA_FIXA = BASE + 'paineis/dados-fixos/'
COBERTURA_MINIMA = 0.95
ARQUIVO_OK = re.compile(r'[\w.-]+\.json')
COLUNAS_EMENDA = ['emenda', 'identificador', 'autor', 'valor', 'orgao', 'uo', 'acao', 'objeto', 'beneficiario', 'municipio', 'cnpj',
                  'modalidade', 'categoria']
COLUNAS_EXECUCAO = ['cod_emenda', 'dotacao_atualizada', 'despesas_empenhadas', 'despesas_liquidadas', 'despesas_pagas']
SOMAS = ('dotacao_atualizada', 'despesas_empenhadas', 'despesas_liquidadas', 'despesas_pagas')


def ler_tabela(corpo: bytes | str, usadas: list[str], nome: str) -> list[dict]:
    """Linhas da tabela `{"colunas": [{"chave"}], "linhas": [[...]]}` como dicionários só com as colunas usadas, lidas POR NOME."""
    try:
        d = json.loads(corpo.decode('utf-8-sig') if isinstance(corpo, bytes) else corpo)
    except (ValueError, UnicodeDecodeError):
        raise ValueError(f'{nome}: o corpo não é JSON (o servidor pode ter devolvido página de erro com 200)')
    if not isinstance(d, dict) or not isinstance(d.get('colunas'), list) or not isinstance(d.get('linhas'), list):
        raise ValueError(f'{nome}: JSON sem "colunas" e "linhas"')
    chaves = [c.get('chave') if isinstance(c, dict) else None for c in d['colunas']]
    faltam = [c for c in usadas if c not in chaves]
    if faltam:
        raise ValueError(f'{nome}: faltam as colunas {faltam}')
    pos = {c: chaves.index(c) for c in usadas}
    saida = []
    for linha in d['linhas']:
        if not isinstance(linha, list) or len(linha) < len(chaves):
            raise ValueError(f'{nome}: linha fora do formato das colunas')
        saida.append({c: linha[i] for c, i in pos.items()})
    return saida


def dinheiro(v) -> Decimal | None:
    if v is None or isinstance(v, bool):
        return None
    if isinstance(v, str):
        v = v.strip().replace('R$', '').strip()
        if not v:
            return None
        if ',' in v:
            v = v.replace('.', '').replace(',', '.')
    try:
        return Decimal(str(v)).quantize(Decimal('0.01'), ROUND_HALF_UP)
    except InvalidOperation:
        return None


def texto(v, tamanho: int) -> str | None:
    s = ' '.join(str(v).split()) if v is not None else ''
    return s[:tamanho] or None


def cnpj_da_linha(v) -> tuple[str | None, bool]:
    """(CNPJ de 14 dígitos com DV válido ou None, havia CNPJ preenchido e ele foi descartado)."""
    d = re.sub(r'\D', '', str(v or ''))
    if not d:
        return None, False
    return (d, False) if len(d) == 14 and cnpj_valido(d) else (None, True)


def somar_execucao(linhas: list[dict]) -> dict[str, dict[str, Decimal]]:
    """cod_emenda -> soma de dotação, empenhado, liquidado e pago (várias linhas por emenda: fonte e natureza)."""
    saida: dict[str, dict[str, Decimal]] = {}
    for l in linhas:
        cod = texto(l['cod_emenda'], 20)
        if not cod:
            continue
        alvo = saida.setdefault(cod, dict.fromkeys(SOMAS, Decimal('0.00')))
        for k in SOMAS:
            alvo[k] += dinheiro(l[k]) or Decimal('0.00')
    return saida


def montar_ano(ano: int, emendas: list[dict], declarado, execucao: dict | None) -> tuple[list[tuple], dict]:
    """Registros do ano prontos para o INSERT e o resumo. Recusa (ValueError) o que a fonte não garante."""
    if declarado is not None and len(emendas) != declarado:
        raise ValueError(f'{ano}: {len(emendas)} linhas, mas anos.json declara {declarado}')
    ids = [texto(e['identificador'], 20) for e in emendas]
    if not all(ids) or len(set(ids)) != len(ids):
        raise ValueError(f'{ano}: identificador vazio ou repetido')
    if execucao is not None and emendas:
        cobertas = sum(1 for i in ids if i in execucao)
        if cobertas / len(ids) < COBERTURA_MINIMA:
            raise ValueError(f'{ano}: a execução cobre só {cobertas} de {len(ids)} emendas (mínimo {COBERTURA_MINIMA:.0%})')
    regs, invalidos, com_cnpj = [], 0, 0
    for e, ident in zip(emendas, ids):
        cnpj, descartado = cnpj_da_linha(e['cnpj'])
        invalidos += descartado
        com_cnpj += cnpj is not None
        valor = dinheiro(e['valor'])
        autor = texto(e['autor'], 200)
        if valor is None or not autor:
            raise ValueError(f'{ano}: emenda {ident} sem autor ou sem valor legível')
        x = (execucao or {}).get(ident)
        numero = e['emenda'] if isinstance(e['emenda'], int) and 0 <= e['emenda'] < 2**32 else None
        regs.append((ident, ano, numero, autor, valor, texto(e['orgao'], 255), texto(e['uo'], 255), texto(e['acao'], 255),
                     (str(e['objeto']).strip() or None) if e['objeto'] is not None else None, texto(e['beneficiario'], 400),
                     texto(e['municipio'], 120), cnpj, texto(e['modalidade'], 60), texto(e['categoria'], 30),
                     *((x[k] for k in SOMAS) if x else (None,) * 4)))
    return regs, {'emendas': len(regs), 'com_cnpj': com_cnpj, 'cnpj_invalido': invalidos,
                  'com_execucao': sum(1 for i in ids if execucao and i in execucao)}


def lista_anos(corpo: bytes | str) -> list[dict]:
    try:
        d = json.loads(corpo.decode('utf-8-sig') if isinstance(corpo, bytes) else corpo)
    except (ValueError, UnicodeDecodeError):
        raise ValueError('anos.json: o corpo não é JSON')
    if not isinstance(d, list):
        raise ValueError('anos.json: não é uma lista de exercícios')
    anos = [a for a in d if isinstance(a, dict) and isinstance(a.get('ano'), int) and 2000 <= a['ano'] <= 2100
            and ARQUIVO_OK.fullmatch(str(a.get('arquivo') or ''))]
    if not anos:
        raise ValueError('anos.json: nenhum exercício reconhecível')
    return anos


def _baixar(url: str) -> bytes:
    req = urllib.request.Request(url, headers={'User-Agent': 'portal-normas-doerj (carga diaria)'})
    # 18/12/2026: o nome da ALERJ resolve para dois IPv4 e um não responde; o urllib tenta um por vez e espera o timeout
    # inteiro no morto (com 120 s, a carga do CADIM passou de 15 min). 15 s por tentativa e por leitura pula logo para o outro.
    with urllib.request.urlopen(req, timeout=15) as r:
        return r.read()


class Rede:
    """Os arquivos do site. A execução vem pelo índice: diário (ano corrente) ou fixo (ano fechado)."""

    def __init__(self) -> None:
        self._indices: dict[str, list[dict]] = {}

    def anos(self) -> bytes:
        return _baixar(URL_ANOS)

    def emendas(self, arquivo: str) -> bytes:
        return _baixar(PASTA_EMENDAS + arquivo)

    def _indice(self, pasta: str) -> list[dict]:
        if pasta not in self._indices:
            d = json.loads(_baixar(pasta + 'indice.json'))
            if not isinstance(d, list):
                raise ValueError(f'{pasta}indice.json: não é uma lista')
            self._indices[pasta] = [i for i in d if isinstance(i, dict)]
        return self._indices[pasta]

    def execucao(self, ano: int) -> bytes | None:
        for pasta, id_ in ((PASTA_DIARIA, f'despesas-emendas-impositivas-{ano}'), (PASTA_FIXA, f'emendas-impositivas-{ano}')):
            for i in self._indice(pasta):
                if i.get('id') == id_ and ARQUIVO_OK.fullmatch(str(i.get('arquivo') or '')):
                    return _baixar(pasta + i['arquivo'])
        return None


class Pasta:
    """Os mesmos arquivos já baixados, com os nomes do site (teste e carga pela máquina local)."""

    def __init__(self, pasta: Path) -> None:
        self.pasta = pasta

    def anos(self) -> bytes:
        return (self.pasta / 'anos.json').read_bytes()

    def emendas(self, arquivo: str) -> bytes:
        return (self.pasta / arquivo).read_bytes()

    def execucao(self, ano: int) -> bytes | None:
        for nome in (f'despesas-emendas-impositivas-{ano}.json', f'emendas-impositivas-{ano}.json'):
            if (self.pasta / nome).is_file():
                return (self.pasta / nome).read_bytes()
        return None


def ler_anos(origem) -> dict[int, tuple[list[tuple], str, dict]]:
    """ano -> (registros, atualizado, resumo) dos anos aceitos. Ano recusado imprime o motivo e fica de fora."""
    aceitos = {}
    for info in lista_anos(origem.anos()):
        ano = info['ano']
        try:
            emendas = ler_tabela(origem.emendas(info['arquivo']), COLUNAS_EMENDA, info['arquivo'])
            corpo = origem.execucao(ano)
            execucao = somar_execucao(ler_tabela(corpo, COLUNAS_EXECUCAO, f'execução {ano}')) if corpo is not None else None
            if execucao is None:
                print(f'ALERJ {ano}: execução não encontrada nos índices; emendas carregadas com execução nula.')
            declarado = info.get('emendas') if isinstance(info.get('emendas'), int) else None
            regs, resumo = montar_ano(ano, emendas, declarado, execucao)
        except (ValueError, OSError) as erro:
            print(f'ALERJ {ano}: mantidos os dados anteriores. {erro}')
            continue
        quando = str(info.get('atualizado') or '')
        aceitos[ano] = (regs, quando if re.fullmatch(r'\d{4}-\d{2}-\d{2}', quando) else date.today().isoformat(), resumo)
    return aceitos


def carregar(conexao, aceitos: dict[int, tuple[list[tuple], str, dict]]) -> dict:
    """Um ano por transação: apaga só o ano e regrava. Falha num ano desfaz esse ano e segue. Grava siga_extracao ao fim."""
    carregados = {}
    for ano, (regs, quando, resumo) in aceitos.items():
        try:
            with conexao.cursor() as cur:
                cur.execute('DELETE FROM alerj_emenda WHERE ano = %s', (ano,))
                for i in range(0, len(regs), 500):
                    cur.executemany('INSERT INTO alerj_emenda (identificador,ano,numero,autor,valor,orgao,uo,acao,objeto,beneficiario,'
                                    'municipio,cnpj,modalidade,categoria,dotacao,empenhado,liquidado,pago) VALUES ('
                                    + ','.join(['%s'] * 18) + ')', regs[i:i + 500])
            conexao.commit()
            carregados[ano] = (quando, resumo)
        except Exception as erro:
            conexao.rollback()
            print(f'ALERJ {ano}: mantidos os dados anteriores. {erro}')
    if carregados:
        with conexao.cursor() as cur:
            cur.execute('SELECT COUNT(*) FROM alerj_emenda')
            total = cur.fetchone()[0]
            cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)',
                        ('ALERJ-EMENDAS', max(q for q, _ in carregados.values()), total, datetime.now().strftime('%Y-%m-%d %H:%M:%S')))
        conexao.commit()
    return {ano: r for ano, (_, r) in carregados.items()}


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--arquivos', type=Path)
    a = p.parse_args()
    if not a.carregar:
        sys.exit(__doc__)
    try:
        aceitos = ler_anos(Pasta(a.arquivos) if a.arquivos else Rede())
    except (ValueError, OSError) as erro:
        print(f'ALERJ indisponível; mantidos os dados anteriores. {erro}')
        return 0
    if not aceitos:
        return 0
    c = ligar()
    try:
        print(carregar(c, aceitos))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
