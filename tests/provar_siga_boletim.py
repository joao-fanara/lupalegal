"""Prova do registro de "visto" do boletim diário (RF-CGE-5, migração 073) no MySQL descartável.

    DOERJ_PORT=3307 python tests/provar_siga_boletim.py

Semeadura, novo, simples recarga, reaparição e idempotência no mesmo dia, pela mesma função que a carga do SIGA chama.
"""
import os
from pathlib import Path
import sys
import unittest

import pymysql
from banco_teste import criar as criar_banco_teste

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
from tools.doerj_siga import registrar_visto


class BoletimVistoTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')),
                                user=os.getenv('DOERJ_USER', 'root'), password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4')
        with cls.c.cursor() as cur:
            banco = criar_banco_teste(cur, 'doerj_siga_boletim_teste')
            cur.execute(f'USE {banco}')
            cur.execute((RAIZ / 'backend/db/073-siga-boletim.sql').read_text(encoding='utf-8').split('-- Um boletim por dia')[0])
        cls.c.commit()

    @classmethod
    def tearDownClass(cls):
        cls.c.close()

    def setUp(self):
        with self.c.cursor() as cur:
            cur.execute('DELETE FROM siga_contrato_visto')
        self.c.commit()

    def rodar(self, codigos, dia):
        with self.c.cursor() as cur:
            r = registrar_visto(cur, codigos, dia)
        self.c.commit()
        return r

    def linhas(self):
        with self.c.cursor() as cur:
            cur.execute('SELECT codigo, primeira_carga, ultima_carga, reapareceu_em FROM siga_contrato_visto ORDER BY codigo')
            return [(c, p and p.isoformat(), u.isoformat(), r and r.isoformat()) for c, p, u, r in cur.fetchall()]

    def test_semeadura_nao_gera_novos(self):
        self.assertEqual(self.rodar([1, 2, 3], '2026-12-01'), {'semeados': 3, 'novos': 0, 'reaparecidos': 0})
        self.assertEqual(self.linhas(), [(c, None, '2026-12-01', None) for c in (1, 2, 3)])

    def test_novo_recarga_e_reaparicao(self):
        self.rodar([1, 2, 3], '2026-12-01')                       # semeia: 1, 2, 3 já existiam
        r = self.rodar([1, 2, 4], '2026-12-02')                   # 3 sumiu; 4 é novo; 1 e 2 são recarga
        self.assertEqual(r, {'semeados': 0, 'novos': 1, 'reaparecidos': 0})
        self.assertEqual(self.linhas(), [(1, None, '2026-12-02', None), (2, None, '2026-12-02', None),
                                         (3, None, '2026-12-01', None), (4, '2026-12-02', '2026-12-02', None)])
        r = self.rodar([1, 3, 4], '2026-12-03')                   # 3 voltou depois de faltar em 02/12: reaparição; 2 sumiu
        self.assertEqual(r, {'semeados': 0, 'novos': 0, 'reaparecidos': 1})
        self.assertEqual(self.linhas(), [(1, None, '2026-12-03', None), (2, None, '2026-12-02', None),
                                         (3, None, '2026-12-03', '2026-12-03'), (4, '2026-12-02', '2026-12-03', None)])
        # Quem estava na carga anterior e continua (4) nunca vira reaparição; quem já era novo mantém a primeira carga.

    def test_idempotente_no_mesmo_dia(self):
        self.rodar([1, 2, 3], '2026-12-01')
        self.rodar([1, 2, 4], '2026-12-02')
        self.rodar([1, 3, 4], '2026-12-03')
        antes = self.linhas()
        r = self.rodar([1, 3, 4], '2026-12-03')
        self.assertEqual(r, {'semeados': 0, 'novos': 0, 'reaparecidos': 0})
        self.assertEqual(self.linhas(), antes)

    def test_idempotente_no_dia_da_semeadura(self):
        self.rodar([1, 2], '2026-12-01')
        self.rodar([1, 2], '2026-12-01')
        self.assertEqual(self.linhas(), [(1, None, '2026-12-01', None), (2, None, '2026-12-01', None)])


if __name__ == '__main__':
    unittest.main()
