"""Portal de Compras do Estado (SIGA): licitações e participantes (quem disputou cada item e quem venceu).

    python tools/doerj_siga_licitacoes.py --carregar                      # baixa, confere e carrega (só se a última carga tem 6 dias ou mais)
    python tools/doerj_siga_licitacoes.py --carregar --forcar             # carrega mesmo com carga recente
    python tools/doerj_siga_licitacoes.py --carregar --zip ARQUIVO.zip    # usa o zip já baixado
    python tools/doerj_siga_licitacoes.py --fatia ARQUIVO                 # uso interno: grava uma fatia de PARTICIPANTES

Fonte (conferida em 08/12/2026, sem login, atualizada todo dia):
    https://www.compras.rj.gov.br/siga/imagens/EDITAIS_E_LICITACOES.zip   (56 MB)
      LICITACOES.CSV     34 mil linhas
      PARTICIPANTES.CSV  521 MB, 902 mil linhas (uma por licitante de cada item)
      ITENS_LICITACOES.CSV não é carregado.
latin-1, separador ';', sem aspas. Aplicar antes a migração 058.

200 NÃO É SUCESSO: só se carrega zip válido, com os cabeçalhos esperados e o mínimo de linhas (20.000 licitações e 500.000
participantes). Se qualquer passo falhar, os dados anteriores ficam e a saída diz por quê; o cron não para (o SIGA é um site de fora).

LIMITE DE 120 s DE CPU POR PROCESSO (hospedagem compartilhada). O processo principal só descompacta PARTICIPANTES.CSV em fatias de texto de
cerca de 100.000 linhas (sem interpretar o CSV, o que é barato) e chama um subprocesso Python por fatia, que lê e grava.
TROCA ATÔMICA: tudo vai para siga_*_novo; só no fim, com as contagens acima do mínimo, um RENAME TABLE troca as tabelas.
O site nunca vê a carga pela metade.
"""
from __future__ import annotations

import argparse
import csv
import io
import os
import re
import shutil
import subprocess
import sys
import urllib.request
import zipfile
from datetime import date, datetime, timedelta
from pathlib import Path

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import cnpj_valido
    from .doerj_siga import digitos, valor
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import cnpj_valido
    from doerj_siga import digitos, valor

URL = 'https://www.compras.rj.gov.br/siga/imagens/EDITAIS_E_LICITACOES.zip'
ARQUIVO = 'EDITAIS_E_LICITACOES.zip'
MINIMO_LICITACOES = 20000
MINIMO_PARTICIPANTES = 500000
LINHAS_POR_FATIA = 100000
DIAS_ENTRE_CARGAS = 6
CHAVE = 'LICITACOES'   # em siga_extracao; a de participantes é 'PARTICIPANTES'
COLUNAS_LICITACOES = ['ID Licitação', 'Licitação', 'Unidade', 'Objeto', 'Modalidade', 'Critério de Julgamento', 'SRP',
                      'Data/hora da Publicação', 'Data/Hora Limite de Proposta', 'Data/Hora Abertura de Sessão', 'Data/Hora Homologação',
                      'Status', 'Valor Total Homologado (R$)', 'Valor Total Estimado (R$)', 'Processos', 'Regime']
# Cabeçalho de PARTICIPANTES (sem os espaços à esquerda). Lido pelas pontas: ID_LIC e ID_ITEM da esquerda; o resto da direita,
# que continua certo mesmo se um texto do meio trouxer um ';' a mais.
CAUDA_PARTICIPANTES = ['mpe', 'CNPJ', 'FORNECEDOR_VENCEDOR', 'VALOR_UNIT_OFERTADO', 'TAXA_OFERTADA', 'data_extracao']
POSICAO_ID_ITEM = 12
TABELAS = ('siga_licitacao', 'siga_licitacao_processo', 'siga_participante')
SQL_PARTICIPANTE = ('INSERT INTO siga_participante_novo (id_licitacao,id_item,raiz,cnpj,vencedor,valor_unit,taxa,mpe) VALUES (%s,%s,%s,%s,%s,%s,%s,%s)'
                    ' ON DUPLICATE KEY UPDATE vencedor = GREATEST(vencedor, VALUES(vencedor)),'
                    ' valor_unit = CASE WHEN valor_unit IS NULL THEN VALUES(valor_unit) WHEN VALUES(valor_unit) IS NULL THEN valor_unit'
                    ' ELSE LEAST(valor_unit, VALUES(valor_unit)) END')


def data_hora(s: str | None) -> str | None:
    """'19/05/2011 15:00:00' -> '2011-05-19 15:00:00'; data inválida (31/02) vira None em vez de derrubar a carga."""
    s = (s or '').strip()
    for formato in ('%d/%m/%Y %H:%M:%S', '%d/%m/%Y'):
        try:
            return datetime.strptime(s, formato).strftime('%Y-%m-%d %H:%M:%S')
        except ValueError:
            pass
    return None


def sim_nao(s: str | None) -> str | None:
    """'Sim'/'Não' (ou S/N) -> 'S'/'N'."""
    t = (s or '').strip().upper()[:1]
    return t if t in ('S', 'N') else None


def numero(s: str | None, limite: float) -> float | None:
    """Valor com vírgula decimal; fora do que a coluna comporta vira None (a carga não cai por um número absurdo)."""
    v = valor(s)
    return v if v is not None and abs(v) < limite else None


def processos(texto: str | None) -> list[str]:
    """Os dígitos de cada processo do campo Processos (separador '#'), até 40, sem repetir e sem vazios.
    Mesmo recorte de siga_contrato.processo_digitos, para cruzar com ele e com o Diário."""
    vistos: dict[str, None] = {}
    for p in re.split(r'[#;|]', texto or ''):
        d = digitos(p)[:40]
        if d:
            vistos[d] = None
    return list(vistos)


def licitacoes(linhas: list[dict]) -> tuple[list[tuple], list[tuple[int, str]]]:
    """Linhas de LICITACOES.CSV -> (siga_licitacao, siga_licitacao_processo). Linha sem ID numérico fica fora."""
    lics: dict[int, tuple] = {}
    procs: set[tuple[int, str]] = set()
    for l in linhas:
        ident = digitos(l.get('ID Licitação'))
        if not ident:
            continue
        i = int(ident)
        limpa = lambda c, n: ' '.join((l.get(c) or '').split())[:n] or None
        lics[i] = (i, limpa('Licitação', 30), limpa('Unidade', 120), limpa('Objeto', 300), limpa('Modalidade', 80), limpa('Critério de Julgamento', 60),
                   sim_nao(l.get('SRP')), data_hora(l.get('Data/hora da Publicação')), data_hora(l.get('Data/Hora Limite de Proposta')),
                   data_hora(l.get('Data/Hora Abertura de Sessão')), data_hora(l.get('Data/Hora Homologação')), limpa('Status', 40),
                   numero(l.get('Valor Total Homologado (R$)'), 1e16), numero(l.get('Valor Total Estimado (R$)'), 1e16),
                   limpa('Processos', 300), limpa('Regime', 30))
        procs.update((i, d) for d in processos(l.get('Processos')))
    return list(lics.values()), sorted(procs)


def participante(linha: str) -> tuple | None:
    """Uma linha de PARTICIPANTES.CSV -> (id_licitacao, id_item, raiz, cnpj, vencedor, valor_unit, taxa, mpe).
    None para linha curta, sem ID numérico ou sem CNPJ de 14 dígitos válido (pessoa física ou vazio)."""
    p = linha.rstrip('\r\n').split(';')
    if len(p) < len(CAUDA_PARTICIPANTES) + POSICAO_ID_ITEM + 1:
        return None
    cnpj = digitos(p[-5])
    id_lic, id_item = digitos(p[0]), digitos(p[POSICAO_ID_ITEM])
    if not id_lic or not id_item or len(cnpj) != 14 or not cnpj_valido(cnpj):
        return None
    return (int(id_lic), int(id_item), cnpj[:8], cnpj, 1 if p[-4].strip().lower() == 'sim' else 0,
            numero(p[-3], 1e14), numero(p[-2], 1e5), sim_nao(p[-6]))


def juntar(linhas) -> list[tuple]:
    """Tira a duplicata da chave (id_licitacao, id_item, cnpj) dentro do lote: vencedor é o OR e fica o menor valor_unit.
    A duplicata entre fatias é resolvida pelo ON DUPLICATE KEY UPDATE do banco, com a mesma regra."""
    saida: dict[tuple, list] = {}
    for p in linhas:
        if p is None:
            continue
        a = saida.get(p[:2] + (p[3],))
        if a is None:
            saida[p[:2] + (p[3],)] = list(p)
            continue
        a[4] = max(a[4], p[4])
        a[5] = p[5] if a[5] is None else (a[5] if p[5] is None else min(a[5], p[5]))
    return [tuple(v) for v in saida.values()]


def precisa_carregar(ultima: datetime | None, agora: datetime, forcar: bool = False) -> bool:
    """A carga completa pesa: só roda se a última tem 6 dias ou mais (ou sem registro, ou com --forcar)."""
    return forcar or ultima is None or agora - ultima >= timedelta(days=DIAS_ENTRE_CARGAS)


def conferir_zip(zp: Path) -> zipfile.ZipFile:
    try:
        z = zipfile.ZipFile(zp)
    except zipfile.BadZipFile:
        raise ValueError(f'{zp.name} não é zip (o servidor pode ter devolvido página de erro com 200)')
    nomes = set(z.namelist())
    faltam = {'LICITACOES.CSV', 'PARTICIPANTES.CSV'} - nomes
    if faltam:
        raise ValueError(f'{zp.name}: faltam {sorted(faltam)} (veio {sorted(nomes)})')
    return z


def cabecalho_participantes(linha: bytes) -> list[str]:
    nomes = [c.strip() for c in linha.decode('latin-1').rstrip('\r\n').split(';')]
    if (len(nomes) < len(CAUDA_PARTICIPANTES) + POSICAO_ID_ITEM + 1 or nomes[0] != 'ID_LIC' or nomes[POSICAO_ID_ITEM] != 'ID_ITEM'
            or nomes[-len(CAUDA_PARTICIPANTES):] != CAUDA_PARTICIPANTES):
        raise ValueError(f'PARTICIPANTES.CSV: cabeçalho mudou ({nomes[:2]} ... {nomes[-6:]})')
    return nomes


def ler_licitacoes(z: zipfile.ZipFile, minimo: int = MINIMO_LICITACOES) -> list[dict]:
    with z.open('LICITACOES.CSV') as f:
        leitor = csv.DictReader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';')
        linhas = [{(k or '').strip(): v for k, v in l.items()} for l in leitor]
    faltam = [c for c in COLUNAS_LICITACOES if linhas and c not in linhas[0]]
    if not linhas or faltam:
        raise ValueError(f'LICITACOES.CSV: cabeçalho mudou, faltam {faltam or "todas as colunas"}')
    if len(linhas) < minimo:
        raise ValueError(f'LICITACOES.CSV: só {len(linhas)} linhas (mínimo {minimo}); arquivo incompleto?')
    return linhas


def dividir(z: zipfile.ZipFile, pasta: Path, linhas_por_fatia: int = LINHAS_POR_FATIA) -> list[Path]:
    """Descompacta PARTICIPANTES.CSV em fatias de texto (bytes, sem decodificar nem interpretar) e devolve os caminhos.
    A primeira linha (cabeçalho) é conferida e não entra em nenhuma fatia. Uma fatia nunca começa no meio de um grupo de
    mesma licitação, para a duplicata da chave cair quase sempre na mesma fatia."""
    pasta.mkdir(parents=True, exist_ok=True)
    for velha in pasta.glob('fatia-*.csv'):
        velha.unlink()
    fatias: list[Path] = []
    with z.open('PARTICIPANTES.CSV') as f:
        cabecalho_participantes(f.readline())
        saida, n, ultima = None, 0, b''
        for linha in f:
            lic = linha[:linha.find(b';')]
            if saida is None or (n >= linhas_por_fatia and lic != ultima):
                if saida:
                    saida.close()
                fatias.append(pasta / f'fatia-{len(fatias) + 1:03d}.csv')
                saida, n = open(fatias[-1], 'wb'), 0
            saida.write(linha)
            n, ultima = n + 1, lic
        if saida:
            saida.close()
    return fatias


def gravar_fatia(conexao, arquivo: Path, lote: int = 2000) -> int:
    """Lê uma fatia e grava em siga_participante_novo. Devolve quantas linhas viraram participante (antes de juntar duplicatas)."""
    with open(arquivo, encoding='latin-1', newline='') as f:
        linhas = [participante(l) for l in f]
    validas = juntar(linhas)
    with conexao.cursor() as cur:
        for i in range(0, len(validas), lote):
            cur.executemany(SQL_PARTICIPANTE, validas[i:i + lote])
    conexao.commit()
    return sum(1 for l in linhas if l)


def rodar_fatia(arquivo: Path) -> None:
    """Um processo por fatia, por causa do limite de 120 s de CPU da hospedagem compartilhada."""
    subprocess.run([sys.executable, str(Path(__file__).resolve()), '--fatia', str(arquivo)], check=True, env=os.environ.copy())


def baixar(pasta: Path) -> Path:
    pasta.mkdir(parents=True, exist_ok=True)
    destino = pasta / ARQUIVO
    req = urllib.request.Request(URL, headers={'User-Agent': 'portal-normas-doerj (carga a cada 6 dias)'})
    with urllib.request.urlopen(req, timeout=600) as r, open(destino, 'wb') as f:
        shutil.copyfileobj(r, f, 1 << 20)   # em disco, sem guardar 56 MB na memória
    return destino


def ultima_carga(conexao) -> datetime | None:
    with conexao.cursor() as cur:
        cur.execute('SELECT carregado_em FROM siga_extracao WHERE arquivo = %s', (CHAVE,))
        r = cur.fetchone()
    return r[0] if r else None


def preparar(cur) -> None:
    for t in TABELAS:
        cur.execute(f'DROP TABLE IF EXISTS {t}_novo')
        cur.execute(f'CREATE TABLE {t}_novo LIKE {t}')


def descartar_novas(conexao) -> None:
    with conexao.cursor() as cur:
        for t in TABELAS:
            cur.execute(f'DROP TABLE IF EXISTS {t}_novo')
    conexao.commit()


def contar(conexao, tabela: str) -> int:
    with conexao.cursor() as cur:
        cur.execute(f'SELECT COUNT(*) FROM {tabela}')
        return int(cur.fetchone()[0])


def trocar(conexao, extracao: str, n_lic: int, n_part: int, minimo_lic: int = MINIMO_LICITACOES, minimo_part: int = MINIMO_PARTICIPANTES) -> bool:
    """Troca as tabelas de espera pelas atuais (um RENAME TABLE só, atômico), se as contagens passam do mínimo.
    Devolve False, sem tocar em nada, se não passam."""
    if n_lic < minimo_lic or n_part < minimo_part:
        return False
    agora = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    with conexao.cursor() as cur:
        cur.execute('RENAME TABLE ' + ', '.join(f'{t} TO {t}_velho, {t}_novo TO {t}' for t in TABELAS))
        for t in TABELAS:
            cur.execute(f'DROP TABLE {t}_velho')
        cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)', (CHAVE, extracao, n_lic, agora))
        cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)', ('PARTICIPANTES', extracao, n_part, agora))
    conexao.commit()
    return True


def carregar(conexao, zp: Path, trabalho: Path, rodar=None, linhas_por_fatia: int = LINHAS_POR_FATIA,
             minimo_lic: int = MINIMO_LICITACOES, minimo_part: int = MINIMO_PARTICIPANTES) -> dict:
    """Confere o zip, grava nas tabelas de espera e troca. `rodar(arquivo_da_fatia)` grava uma fatia (o padrão é um subprocesso).
    ValueError: o arquivo não serve (nada é trocado). Os dados anteriores só saem na troca final."""
    with conferir_zip(zp) as z:
        linhas = ler_licitacoes(z, minimo_lic)
        lics, procs = licitacoes(linhas)
        extracao = (data_hora((linhas[0].get('Data_extracao') or '').strip()) or date.today().isoformat())[:10]
        with conexao.cursor() as cur:
            preparar(cur)
            for i in range(0, len(lics), 2000):
                cur.executemany('INSERT INTO siga_licitacao_novo VALUES (' + ','.join(['%s'] * 16) + ')', lics[i:i + 2000])
            for i in range(0, len(procs), 2000):
                cur.executemany('INSERT INTO siga_licitacao_processo_novo (id_licitacao,processo_digitos) VALUES (%s,%s)', procs[i:i + 2000])
        conexao.commit()
        fatias = dividir(z, trabalho / 'fatias', linhas_por_fatia)
        try:
            for f in fatias:
                (rodar or rodar_fatia)(f)
        finally:
            for f in fatias:
                f.unlink(missing_ok=True)   # nome de fornecedor pessoa física não fica em disco além da carga
    n_lic, n_part = contar(conexao, 'siga_licitacao_novo'), contar(conexao, 'siga_participante_novo')
    if not trocar(conexao, extracao, n_lic, n_part, minimo_lic, minimo_part):
        raise ValueError(f'só {n_lic} licitações e {n_part} participantes (mínimos {minimo_lic} e {minimo_part}); arquivo incompleto?')
    return {'licitacoes': n_lic, 'processos': len(procs), 'participantes': n_part, 'fatias': len(fatias), 'extracao': extracao}


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--forcar', action='store_true', help='carrega mesmo que a última carga tenha menos de 6 dias')
    p.add_argument('--zip', type=Path, help='zip já baixado (em vez de baixar)')
    p.add_argument('--trabalho', type=Path, default=Path.home() / 'doerj-var' / 'siga-licitacoes')
    p.add_argument('--fatia', type=Path, help='uso interno: grava uma fatia de PARTICIPANTES em siga_participante_novo')
    a = p.parse_args()
    if a.fatia:
        c = ligar()
        try:
            print(f'{a.fatia.name}: {gravar_fatia(c, a.fatia)} participantes lidos')
        finally:
            c.close()
        return 0
    if not a.carregar:
        sys.exit(__doc__)
    c = ligar()
    try:
        ultima = ultima_carga(c)
        if not precisa_carregar(ultima, datetime.now(), a.forcar):
            print(f'SIGA licitações: última carga em {ultima:%d/%m/%Y}; só recarrega com {DIAS_ENTRE_CARGAS} dias ou mais (--forcar ignora).')
            return 0
        try:
            zp = a.zip or baixar(a.trabalho)
            print(carregar(c, zp, a.trabalho))
        except Exception as erro:   # o SIGA é de fora e o cron não para: ficam os dados anteriores
            c.rollback()
            descartar_novas(c)
            print(f'SIGA licitações FALHOU ({type(erro).__name__}: {erro}); mantidos os dados anteriores.', file=sys.stderr)
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
