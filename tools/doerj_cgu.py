"""Sanções federais da CGU: CEIS e CNEP (Portal da Transparência), como ponto de checagem das contratadas e dos sócios.

    python tools/doerj_cgu.py --carregar                       # baixa a lista mais recente (hoje ou até 7 dias atrás)
    python tools/doerj_cgu.py --carregar --zips PASTA          # usa ceis.zip e cnep.zip já baixados

Fonte (verificada em 25/11/2026, sem login): https://portaldatransparencia.gov.br/download-de-dados/{ceis,cnep}/AAAAMMDD,
que redireciona para dadosabertos-download.cgu.gov.br. O arquivo do dia sai ao longo do dia (antes disso, 403).
Aplicar antes a migração 041.

200 NÃO É SUCESSO: só carrega zip com o cabeçalho esperado e o mínimo de linhas; senão mantém os dados anteriores e
não derruba o cron. O CPF completo de pessoa física NUNCA é gravado: vira o formato mascarado da Receita.
"""
from __future__ import annotations

import argparse
import csv
import io
import re
import sys
import urllib.request
import zipfile
from datetime import date, datetime, timedelta
from pathlib import Path

try:
    from .doerj_prazos import ligar
    from .doerj_contratacoes import cnpj_valido
    from .doerj_socios import normalizar_nome
except ImportError:
    from doerj_prazos import ligar
    from doerj_contratacoes import cnpj_valido
    from doerj_socios import normalizar_nome

URL = 'https://portaldatransparencia.gov.br/download-de-dados/{base}/{data}'
MINIMO = {'CEIS': 5000, 'CNEP': 300}
COLUNAS = ['CADASTRO', 'TIPO DE PESSOA', 'CPF OU CNPJ DO SANCIONADO', 'NOME DO SANCIONADO', 'CATEGORIA DA SANÇÃO',
           'DATA INÍCIO SANÇÃO', 'DATA FINAL SANÇÃO', 'ÓRGÃO SANCIONADOR']


def data(s: str | None) -> str | None:
    m = re.fullmatch(r'\s*(\d{2})/(\d{2})/(\d{4})\s*', s or '')
    return f'{m.group(3)}-{m.group(2)}-{m.group(1)}' if m else None


def mascarar_cpf(cpf: str) -> str | None:
    """'12345678901' -> '***456789**', o formato em que a Receita publica o CPF do sócio. O CPF completo não sai daqui."""
    d = re.sub(r'\D', '', cpf or '')
    return f'***{d[3:9]}**' if len(d) == 11 else None


def abrir(zp: Path, cadastro: str) -> tuple[list[dict], str | None]:
    """Linhas do CSV de dentro do zip, conferidas; e a data do arquivo (do nome AAAAMMDD_CEIS.csv)."""
    try:
        z = zipfile.ZipFile(zp)
    except zipfile.BadZipFile:
        raise ValueError(f'{zp.name} não é zip (o servidor pode ter devolvido página de erro)')
    nome = next((n for n in z.namelist() if n.upper().endswith('.CSV')), None)
    if not nome:
        raise ValueError(f'{zp.name} sem CSV dentro')
    with z.open(nome) as f:
        linhas = list(csv.DictReader(io.TextIOWrapper(f, encoding='latin-1', newline=''), delimiter=';'))
    faltam = [c for c in COLUNAS if linhas and c not in linhas[0]]
    if not linhas or faltam:
        raise ValueError(f'{nome}: cabeçalho mudou, faltam {faltam or "todas as colunas"}')
    if len(linhas) < MINIMO[cadastro]:
        raise ValueError(f'{nome}: só {len(linhas)} linhas (mínimo {MINIMO[cadastro]})')
    m = re.match(r'(\d{8})', Path(nome).name)
    return linhas, (f'{m.group(1)[:4]}-{m.group(1)[4:6]}-{m.group(1)[6:]}' if m else None)


def sem_cpf(linha: dict, cpf: str) -> dict:
    """A linha sem os campos que trazem o CPF completo (25/11/2026: a CGU pôs o CPF no número do processo de 1 sanção)."""
    return {k: (None if k != 'CPF OU CNPJ DO SANCIONADO' and cpf in re.sub(r'\D', '', v or '') else v) for k, v in linha.items()}


def registros(linhas: list[dict], cadastro: str) -> list[tuple]:
    saida = []
    for l in linhas:
        tipo = (l.get('TIPO DE PESSOA') or '').strip().upper()
        doc = re.sub(r'\D', '', l.get('CPF OU CNPJ DO SANCIONADO') or '')
        if tipo == 'F' and len(doc) == 11:
            l = sem_cpf(l, doc)
        nome = ' '.join((l.get('NOME DO SANCIONADO') or '').split())
        if tipo == 'J' and len(doc) == 14 and cnpj_valido(doc):
            cnpj, cpf = doc, None
        elif tipo == 'F' and len(doc) == 11:
            cnpj, cpf = None, mascarar_cpf(doc)
        else:
            continue
        if not nome:
            continue
        multa = (l.get('VALOR DA MULTA') or '').replace('.', '').replace(',', '.').strip()
        saida.append((cadastro, (l.get('CÓDIGO DA SANÇÃO') or '')[:20] or None, tipo, cnpj, cpf, nome[:300], normalizar_nome(nome)[:300],
                      ' '.join((l.get('CATEGORIA DA SANÇÃO') or '').split())[:200] or None, data(l.get('DATA INÍCIO SANÇÃO')),
                      data(l.get('DATA FINAL SANÇÃO')), data(l.get('DATA PUBLICAÇÃO')), ' '.join((l.get('ÓRGÃO SANCIONADOR') or '').split())[:255] or None,
                      (l.get('UF ÓRGÃO SANCIONADOR') or '').strip()[:2] or None, (l.get('ESFERA ÓRGÃO SANCIONADOR') or '').strip()[:30] or None,
                      ' '.join((l.get('ABRAGÊNCIA DA SANÇÃO') or l.get('ABRANGÊNCIA DA SANÇÃO') or '').split())[:200] or None,
                      ' '.join((l.get('FUNDAMENTAÇÃO LEGAL') or '').split())[:500] or None, (l.get('NÚMERO DO PROCESSO') or '').strip()[:100] or None,
                      float(multa) if re.fullmatch(r'\d+(\.\d+)?', multa) else None))
    return saida


def baixar(pasta: Path, hoje: date | None = None) -> dict[str, Path]:
    """O arquivo mais recente de cada cadastro: hoje, ou até 7 dias atrás (o do dia sai ao longo do dia)."""
    pasta.mkdir(parents=True, exist_ok=True)
    hoje = hoje or date.today()
    zips = {}
    for cadastro in ('CEIS', 'CNEP'):
        for atras in range(8):
            d = (hoje - timedelta(days=atras)).strftime('%Y%m%d')
            req = urllib.request.Request(URL.format(base=cadastro.lower(), data=d), headers={'User-Agent': 'portal-normas-doerj (carga diaria)'})
            try:
                with urllib.request.urlopen(req, timeout=300) as r:
                    corpo = r.read()
            except OSError:
                continue
            if not corpo.startswith(b'PK'):   # 200 não é sucesso: página de erro no lugar do zip; tenta o dia anterior
                continue
            destino = pasta / f'{cadastro.lower()}.zip'
            destino.write_bytes(corpo)
            zips[cadastro] = destino
            break
    return zips


def carregar(conexao, zips: dict[str, Path]) -> dict:
    totais = {}
    lidos = {}
    for cadastro, zp in zips.items():
        try:
            lidos[cadastro] = abrir(zp, cadastro)
        except (ValueError, KeyError, OSError) as erro:
            print(f'CGU {cadastro}: mantidos os dados anteriores. {erro}')
    agora = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    try:
        with conexao.cursor() as cur:
            for cadastro, (linhas, quando) in lidos.items():
                regs = registros(linhas, cadastro)
                cur.execute('DELETE FROM sancao_federal WHERE cadastro = %s', (cadastro,))
                for i in range(0, len(regs), 2000):
                    cur.executemany('INSERT INTO sancao_federal (cadastro,codigo,tipo_pessoa,cnpj,cpf_mascarado,nome,nome_normalizado,categoria,'
                                    'inicio,fim,publicacao,orgao,uf,esfera,abrangencia,fundamentacao,processo,valor_multa) VALUES ('
                                    + ','.join(['%s'] * 18) + ')', regs[i:i + 2000])
                cur.execute('REPLACE INTO siga_extracao VALUES (%s,%s,%s,%s)', (cadastro, quando or date.today().isoformat(), len(regs), agora))
                totais[cadastro] = len(regs)
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return totais


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--zips', type=Path)
    p.add_argument('--trabalho', type=Path, default=Path.home() / 'doerj-var' / 'cgu')
    a = p.parse_args()
    if not a.carregar:
        sys.exit(__doc__)
    zips = {'CEIS': a.zips / 'ceis.zip', 'CNEP': a.zips / 'cnep.zip'} if a.zips else baixar(a.trabalho)
    if not zips:
        print('CGU indisponível; mantidos os dados anteriores.')
        return 0
    c = ligar()
    try:
        print(carregar(c, zips))
    finally:
        c.close()
        if not a.zips:   # o arquivo da CGU traz CPF completo: não fica no servidor depois da carga
            for zp in zips.values():
                zp.unlink(missing_ok=True)
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
