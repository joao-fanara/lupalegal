"""Prova, com o detector de verdade, que a foto datada do SIGA reproduz o sinal que o arquivo do dia daria (docs/indicios/siga-foto-datada.md).

    DOERJ_PORT=3307 python tests/provar_siga_foto.py                              # dados inventados
    DOERJ_PORT=3307 python tests/provar_siga_foto.py CONTRATOS.zip PASTA CORTE    # arquivo real e foto do mesmo dia; imprime só contagens

Cada carga vai para um banco próprio, apagado ao fim. Nunca usa a configuração do site.
"""
import json
import os
import subprocess
import sys
import tempfile
import unittest
import zipfile
from datetime import datetime, timezone
from pathlib import Path
from unittest import mock

import pymysql
from pymysql.constants import CLIENT

RAIZ = Path(__file__).resolve().parents[1]
sys.path[:0] = [str(RAIZ), str(RAIZ / 'tests')]
from banco_teste import criar
from tests.test_doerj_siga import CAB, linha
from tools import doerj_siga, siga_foto as sf

REPRODUZ = {'concentracao', 'escalada'}   # os que não leem o objeto, que a foto não guarda


def da_foto(foto: dict) -> list:
    """As 19 colunas de siga_contrato a partir da foto; nome e objeto ficam vazios."""
    saida = []
    for l in foto.values():
        t = [None] * 19
        t[5] = t[6] = ''
        for c, i in sf.COLUNAS.items():
            t[i] = l[c] or None
        saida.append(tuple(t))
    return saida


def fatores(linhas: list, corte: str) -> dict:
    """{fator: {(raiz, detalhe)}} do detector do sistema, em `corte`, sobre um banco descartável só com estas linhas."""
    c = pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')), user=os.getenv('DOERJ_USER', 'root'),
                        password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4', client_flag=CLIENT.MULTI_STATEMENTS)
    try:
        with c.cursor() as cur:
            banco = criar(cur, 'doerj_siga_foto_teste')
            cur.execute(f'USE {banco}')
            for m in sorted((RAIZ / 'backend/db').glob('[0-9]*.sql')):
                cur.execute(m.read_text(encoding='utf-8'))
                while cur.nextset():
                    pass
            for i in range(0, len(linhas), 2000):
                cur.executemany('INSERT INTO siga_contrato VALUES (' + ','.join(['%s'] * 19) + ')', linhas[i:i + 2000])
        c.commit()
    finally:
        c.close()
    r = subprocess.run(['php', str(RAIZ / 'tests/siga_foto_fatores.php'), banco, corte], capture_output=True, encoding='utf-8')
    if r.returncode:
        raise RuntimeError(r.stdout[-500:] + r.stderr[-500:])
    saida = {}
    for raiz, fator, detalhe in json.loads(r.stdout):
        saida.setdefault(fator, set()).add((raiz, detalhe))
    return saida


def contratos_do_zip(zp: Path) -> list:
    return doerj_siga.contratos(doerj_siga.abrir(zp, 'CONTRATOS'))


class FotoNoDetectorTest(unittest.TestCase):
    def test_valor_preenchido_depois_so_dispara_a_partir_da_foto_que_o_mostra(self):
        cnpjs = ['29.962.016/0001-67', '39.726.824/0001-89', '02.769.555/0001-28']
        def linhas(grande):   # 11 contratos de 10/01/2026 na mesma unidade; o do primeiro fornecedor é o que concentra
            return [linha(1, 'P1', 'ALFA LTDA', cnpjs[0], grande)] + [linha(i, f'P{i}', 'OUTRA LTDA', cnpjs[1 + i % 2], '100000,00') for i in range(2, 12)]
        a = doerj_siga.ARQUIVOS['CONTRATOS']
        with tempfile.TemporaryDirectory() as t, mock.patch.dict(doerj_siga.ARQUIVOS, CONTRATOS=(a[0], a[1], 1, a[3])):
            zp, pasta, do_dia = Path(t) / 'CONTRATOS.zip', Path(t) / 'fotos', {}
            for dia, grande in ((15, ''), (20, '9000000,00')):
                with zipfile.ZipFile(zp, 'w') as z:
                    z.writestr('CONTRATOS.CSV', '\n'.join([CAB, *linhas(grande)]).encode('latin-1'))
                sf.guardar(zp, pasta, datetime(2026, 1, dia, 12, tzinfo=timezone.utc))
                do_dia[dia] = contratos_do_zip(zp)
            foto = {c: da_foto(sf.ler(pasta, sf.vigente(pasta, c))) for c in ('2026-01-16', '2026-01-20')}
        self.assertNotIn('concentracao', fatores(foto['2026-01-16'], '2026-01-16'))          # o que a fonte mostrava: sem valor, sem sinal
        vazado = fatores(do_dia[20], '2026-01-16')                                           # o arquivo de hoje, no mesmo corte: vazamento
        self.assertEqual({r for r, _ in vazado['concentracao']}, {'29962016'})
        self.assertEqual(fatores(foto['2026-01-20'], '2026-01-20')['concentracao'], vazado['concentracao'])


def real(zp: Path, pasta: Path, corte: str) -> int:
    foto = sf.vigente(pasta, corte)
    if foto is None:
        sys.exit('sem foto até essa data: inconclusivo')
    if sf._sha(zp.read_bytes()) != foto['sha256_zip']:
        sys.exit('este zip não é o que gerou a foto vigente no corte')
    a, b = fatores(contratos_do_zip(zp), corte), fatores(da_foto(sf.ler(pasta, foto)), corte)
    for f in sorted(a.keys() | b.keys()):
        x, y = a.get(f, set()), b.get(f, set())
        print(f'{f}: arquivo {len(x)}, foto {len(y)}, iguais {len(x & y)}' + ('' if f in REPRODUZ else ' (lê o objeto: a foto não reproduz)'))
    return 0 if all(a.get(f) and a[f] == b.get(f) for f in REPRODUZ) else 1


if __name__ == '__main__':
    if len(sys.argv) == 4:
        sys.exit(real(Path(sys.argv[1]), Path(sys.argv[2]), sys.argv[3]))
    unittest.main()
