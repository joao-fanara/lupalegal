"""Coleta o acervo público do SISGED (CGE-RJ): inventário com o id de cada documento e download dos arquivos.

O SISGED é embutido em https://cge.rj.gov.br/sisged/ por um iframe com token público (o mesmo para todo visitante).
    python tools/cge_sisged.py inventario dados/cge/inventario.csv          # todas as páginas da listagem
    python tools/cge_sisged.py baixar dados/cge/inventario.csv dados/cge/docs --tipo Relatórios
Educado com o servidor: uma requisição por vez e pausa entre elas. Arquivo já baixado não é baixado de novo.
200 não é sucesso: o download é conferido pela assinatura do arquivo.
"""
import csv
import html
import re
import sys
import time
import urllib.parse
import urllib.request
from pathlib import Path

BASE = 'https://sisged.cge.rj.gov.br'
TOKEN = '113f7b8d05c03f472ddb40265accb00c3fe97c679259d9b4'   # público, está no HTML de cge.rj.gov.br/sisged/
UA = {'User-Agent': 'Mozilla/5.0 (portal-normas-doerj; consulta de documentos publicos)', 'Referer': 'https://cge.rj.gov.br/sisged/'}
PAUSA = 1.0
CAMPOS = ['id', 'tipo', 'numero', 'ano', 'produto', 'unidade', 'descricao']


def pegar(url: str) -> tuple[bytes, str]:
    for tentativa in range(3):
        try:
            with urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=60) as r:
                return r.read(), r.headers.get('Content-Type', '')
        except OSError:
            if tentativa == 2:
                raise
            time.sleep(5 * (tentativa + 1))


def linhas(pagina: str) -> list[dict]:
    """As linhas da tabela de uma página da listagem: células pelo data-label, id pelo link de download."""
    saida = []
    for tr in re.findall(r'<tr[^>]*>(.*?)</tr>', pagina, re.S):
        doc = re.search(r'/docs/([0-9a-f]{24})/download', tr)
        if not doc:
            continue
        cel = {rot: html.unescape(re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', v))).strip()
               for rot, v in re.findall(r'<td[^>]*data-label="([^"]+)"[^>]*>(.*?)</td>', tr, re.S)}
        saida.append({'id': doc.group(1), 'tipo': cel.get('Tipo de documento', ''), 'numero': cel.get('Número/Identificação', ''),
                      'ano': cel.get('Ano', ''), 'produto': cel.get('Produto', ''), 'unidade': cel.get('Unidade administrativa', ''),
                      'descricao': cel.get('Descrição', '')})
    return saida


def inventario(destino: Path) -> None:
    vistos, todas, pagina = set(), [], 1
    while True:
        q = urllib.parse.urlencode({'token': TOKEN, 'type': 'all', 'limit': 50, 'page': pagina})
        corpo, _ = pegar(f'{BASE}/docs/embed?{q}')
        novas = [l for l in linhas(corpo.decode('utf-8', 'replace')) if l['id'] not in vistos]
        if not novas:
            break
        vistos.update(l['id'] for l in novas)
        todas += novas
        print(f'página {pagina}: +{len(novas)} (total {len(todas)})', flush=True)
        pagina += 1
        time.sleep(PAUSA)
    destino.parent.mkdir(parents=True, exist_ok=True)
    with destino.open('w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, CAMPOS, delimiter=';')
        w.writeheader()
        w.writerows(todas)
    print(len(todas), 'documentos em', destino)


ASSINATURAS = {b'%PDF': '.pdf', b'PK\x03\x04': '.zip', b'\xd0\xcf\x11\xe0': '.doc'}


def baixar(inv: Path, pasta: Path, tipos: list[str]) -> None:
    pasta.mkdir(parents=True, exist_ok=True)
    docs = [l for l in csv.DictReader(inv.open(encoding='utf-8'), delimiter=';') if not tipos or l['tipo'] in tipos]
    ok = falha = 0
    for i, d in enumerate(docs, 1):
        if list(pasta.glob(d['id'] + '.*')):
            continue
        corpo, tipo = pegar(f"{BASE}/docs/{d['id']}/download?token={TOKEN}")
        ext = next((e for a, e in ASSINATURAS.items() if corpo.startswith(a)), None)
        if not ext or len(corpo) < 1000:
            falha += 1
            print(f"[{i}/{len(docs)}] FALHA {d['id']} ({tipo}, {len(corpo)} bytes)", flush=True)
        else:
            (pasta / (d['id'] + ext)).write_bytes(corpo)
            ok += 1
            print(f"[{i}/{len(docs)}] {d['id']}{ext} {len(corpo) // 1024} KB", flush=True)
        time.sleep(PAUSA)
    print(f'{ok} baixados, {falha} falhas')


def _autoteste() -> None:
    tr = ('<tr><td data-label="Tipo de documento">Relatórios</td><td data-label="Número/Identificação"> 20260015 </td>'
          '<td data-label="Descrição"><span>Dispensa &amp; inexigibilidade</span></td>'
          '<td><a href="/docs/6b05b8e79a97e2a8b157d926/download?token=x">Baixar</a></td></tr><tr><td>sem link</td></tr>')
    assert linhas(tr) == [{'id': '6b05b8e79a97e2a8b157d926', 'tipo': 'Relatórios', 'numero': '20260015', 'ano': '', 'produto': '',
                           'unidade': '', 'descricao': 'Dispensa & inexigibilidade'}]


if __name__ == '__main__':
    _autoteste()
    if len(sys.argv) >= 3 and sys.argv[1] == 'inventario':
        inventario(Path(sys.argv[2]))
    elif len(sys.argv) >= 4 and sys.argv[1] == 'baixar':
        baixar(Path(sys.argv[2]), Path(sys.argv[3]), sys.argv[sys.argv.index('--tipo') + 1:] if '--tipo' in sys.argv else [])
    else:
        print(__doc__)
