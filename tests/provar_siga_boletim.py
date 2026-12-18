"""Prova do registro de "visto" do boletim diário (RF-CGE-5, migração 073) no MySQL descartável.

    DOERJ_PORT=3307 python tests/provar_siga_boletim.py

Semeadura, novo, simples recarga, reaparição e idempotência no mesmo dia, pela mesma função que a carga do SIGA chama.
"""
import os
from pathlib import Path
import sys
import unittest
from unittest import mock

import pymysql
from banco_teste import criar as criar_banco_teste

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
import tools.doerj_siga as siga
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
            sql038 = '\n'.join(l for l in (RAIZ / 'backend/db/038-siga.sql').read_text(encoding='utf-8').splitlines() if not l.startswith('--'))
            for comando in sql038.split(';'):
                if 'CREATE TABLE' in comando:   # siga_contrato e siga_extracao, para a prova da carga com arquivo parado
                    cur.execute(comando)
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

    # Zip do SIGA que não avançou (18/12/2026) não é "dia sem contrato novo": a carga regrava os contratos, mas não marca visto.
    def carga(self, data_extracao, visto):
        with mock.patch.object(siga, 'abrir', return_value=[{'data_extracao': data_extracao}]), \
             mock.patch.object(siga, 'contratos', return_value=[]), \
             mock.patch.object(siga, 'ligar_cnpj', return_value=0), \
             mock.patch.object(siga, 'conferir_cnpj_texto', return_value=0), \
             mock.patch.object(siga, 'registrar_visto', visto):
            return siga.carregar(self.c, {'CONTRATOS': Path('CONTRATOS.zip')})

    def test_mesma_data_ou_mais_velha_nao_registra_visto(self):
        c = self.c
        with c.cursor() as cur:
            cur.execute('DELETE FROM siga_extracao')
            cur.execute('DELETE FROM siga_contrato_visto')
            cur.execute("INSERT INTO siga_contrato_visto (codigo, primeira_carga, ultima_carga) VALUES (1, NULL, '2026-12-17')")
        c.commit()
        visto = mock.Mock(return_value={'semeados': 0, 'novos': 0, 'reaparecidos': 0})
        r = self.carga('17/12/2026', visto)                       # primeira carga: caminho normal
        self.assertEqual((visto.call_count, r['boletim']), (1, {'semeados': 0, 'novos': 0, 'reaparecidos': 0}))
        r = self.carga('17/12/2026', visto)                       # mesma extração: parada
        self.assertEqual((visto.call_count, r['boletim']), (1, {'sem_extracao_nova': '2026-12-17'}))
        r = self.carga('16/12/2026', visto)                       # extração mais velha: parada
        self.assertEqual((visto.call_count, r['boletim']), (1, {'sem_extracao_nova': '2026-12-16'}))
        with c.cursor() as cur:
            cur.execute('SELECT data_extracao FROM siga_extracao WHERE arquivo = %s', ('CONTRATOS',))
            self.assertEqual(cur.fetchone()[0].isoformat(), '2026-12-16')   # os contratos continuam sendo regravados como antes
            cur.execute('SELECT ultima_carga FROM siga_contrato_visto')
            self.assertEqual(cur.fetchone()[0].isoformat(), '2026-12-17')    # ultima_carga não mexeu
        r = self.carga('18/12/2026', visto)                       # extração nova: volta ao normal
        self.assertEqual(visto.call_count, 2)


if __name__ == '__main__':
    unittest.main()
