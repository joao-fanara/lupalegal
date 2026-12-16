#!/usr/bin/env python3
"""Baixa o quadro de sócios de edições antigas da Receita, já filtrado pelas raízes contratadas.

    python tools/receita_baixar_socios.py PASTA_EDICOES CNPJS.tsv [--cadastro] [--completa] 2023-05 2023-08 ...
    python tools/receita_baixar_socios.py --ultima

`--cadastro` baixa também Estabelecimentos*.zip e Empresas*.zip, filtrados do mesmo jeito (o 1º campo é a raiz nos três).

Para cada edição, baixa Socios0..9.zip do compartilhamento público (arquivos.receitafederal.gov.br, WebDAV), guarda só as
linhas cuja raiz está em CNPJS.tsv em PASTA_EDICOES/AAAA-MM/Socios0.zip (mesmo formato, latin-1) e apaga o zip baixado:
no disco fica um zip grande por vez. Também copia Qualificacoes.zip. Edição já completa (marca `.socios-ok`) é pulada.
O resultado é lido por tools/receita_linha_tempo.py. **TEM DADO PESSOAL** (nome e CPF mascarado): fica fora do Git.
"""
from __future__ import annotations

import base64
import re
import shutil
import sys
import tempfile
import urllib.error
import urllib.request
import zipfile
from pathlib import Path

BASE = 'https://arquivos.receitafederal.gov.br/public.php/webdav/Dados/Cadastros/CNPJ/'
TOKEN = 'gn672Ad4CF8N6TK'   # token do link público (https://arquivos.receitafederal.gov.br/index.php/s/gn672Ad4CF8N6TK), não é senha


def baixar(url: str, destino: Path) -> bool:
    """False se o arquivo não existe (404); outro erro sobe."""
    pedido = urllib.request.Request(url, headers={'Authorization': 'Basic ' + base64.b64encode(f'{TOKEN}:'.encode()).decode()})
    try:
        with urllib.request.urlopen(pedido, timeout=120) as r, open(destino, 'wb') as f:
            shutil.copyfileobj(r, f, 1 << 20)
    except urllib.error.HTTPError as e:
        if e.code == 404:
            return False
        raise
    return True


def filtrar(zip_path: Path, raizes: set[str], saida) -> int:
    """Escreve em `saida` (binário) as linhas cuja raiz (1º campo, entre aspas) está em `raizes`. Devolve quantas."""
    n = 0
    with zipfile.ZipFile(zip_path) as z:
        for nome in z.namelist():
            with z.open(nome) as f:
                for linha in f:
                    if linha[1:9].decode('latin-1') in raizes:
                        saida.write(linha)
                        n += 1
    return n


def edicao(pasta: Path, ed: str, raizes: set[str], cadastro: bool = False, completa: bool = False) -> bool:
    """False se a edição está quebrada na origem (algum zip inválido): a parte quebrada é descartada inteira, porque uma
    edição parcial faria todo sócio da parte que falta parecer ter saído. Com `cadastro`, baixa também Estabelecimentos e
    Empresas filtrados (abertura, situação, sede, natureza, razão), com Municipios.zip e Naturezas.zip."""
    destino = pasta / ed
    partes = [('Socios', ['Qualificacoes.zip'], '.socios-ok')]
    if cadastro:
        partes.append(('Estabelecimentos', ['Municipios.zip'], '.estabelecimentos-ok'))
        partes.append(('Empresas', ['Naturezas.zip'], '.empresas-ok'))
    for prefixo, tabelas, marca in partes:
        if completa:
            marca += '.completa'
        if (destino / marca).exists():
            print(ed, prefixo, 'já baixado', file=sys.stderr)
            continue
        try:
            _parte(destino, pasta, ed, raizes, prefixo, tabelas, marca, completa)
        except zipfile.BadZipFile:
            for p in destino.glob(prefixo + '*.zip'):
                p.unlink()
            if prefixo == 'Socios':
                shutil.rmtree(destino, ignore_errors=True)
            print(f'{ed}: {prefixo} QUEBRADO na origem (zip inválido), descartado', file=sys.stderr)
            return False
    return True


def _parte(destino: Path, pasta: Path, ed: str, raizes: set[str], prefixo: str, tabelas: list[str], marca: str, completa: bool = False) -> None:
    destino.mkdir(parents=True, exist_ok=True)
    tmp = Path(tempfile.mkdtemp(prefix='receita-', dir=pasta))
    try:
        total = 0
        with zipfile.ZipFile(tmp / f'{prefixo}0.zip', 'w', zipfile.ZIP_DEFLATED) as zo, zo.open(f'{prefixo.lower()}-filtrado.csv', 'w') as saida:
            for i in range(10):
                zp = tmp / f'baixado{i}.zip'
                if not baixar(f'{BASE}{ed}/{prefixo}{i}.zip', zp):
                    if i == 0 or completa:
                        raise SystemExit(f'{ed}: {prefixo}{i}.zip não existe')
                    break
                n = filtrar(zp, raizes, saida)
                total += n
                zp.unlink()
                print(f'{ed} {prefixo}{i}: {n} linhas', file=sys.stderr)
        for t in tabelas:
            if not baixar(f'{BASE}{ed}/{t}', tmp / t):
                if completa:
                    raise SystemExit(f'{ed}: {t} não existe')
                print(ed, 'sem', t, file=sys.stderr)
        for p in tmp.glob('*.zip'):
            p.replace(destino / p.name)
        (destino / marca).write_text(f'{total}\n')
        print(f'{ed}: {total} linhas de {prefixo} guardadas', file=sys.stderr)
    finally:
        shutil.rmtree(tmp, ignore_errors=True)


def ultima() -> str:
    """A edição AAAA-MM mais recente do compartilhamento (PROPFIND de profundidade 1)."""
    pedido = urllib.request.Request(BASE, method='PROPFIND', headers={
        'Depth': '1', 'Authorization': 'Basic ' + base64.b64encode(f'{TOKEN}:'.encode()).decode()})
    with urllib.request.urlopen(pedido, timeout=120) as r:
        return max(re.findall(r'CNPJ/(\d{4}-\d{2})/', r.read().decode('utf-8')))


def main() -> int:
    if sys.argv[1:] == ['--ultima']:
        print(ultima())
        return 0
    args = [a for a in sys.argv[1:] if a not in ('--cadastro', '--completa')]
    cadastro = '--cadastro' in sys.argv[1:]
    completa = '--completa' in sys.argv[1:]
    if len(args) < 3:
        sys.exit(__doc__)
    pasta, tsv, eds = Path(args[0]), Path(args[1]), args[2:]
    if not all(re.fullmatch(r'\d{4}-\d{2}', e) for e in eds):
        sys.exit('edições no formato AAAA-MM')
    raizes = {l[:8] for l in tsv.read_text(encoding='utf-8').splitlines() if re.match(r'\d{8}', l)}
    quebradas = [ed for ed in eds if not edicao(pasta, ed, raizes, cadastro, completa)]
    if quebradas:
        print('quebradas:', ' '.join(quebradas), file=sys.stderr)
    return 1 if quebradas else 0


if __name__ == '__main__':
    raise SystemExit(main())
