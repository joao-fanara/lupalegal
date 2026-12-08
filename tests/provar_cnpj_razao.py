"""Prova a gravação de empresa_cnpj_razao no MySQL descartável doerj_cnpj_razao_teste."""
import os
from pathlib import Path
import sys
import unittest

import pymysql

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from tools.doerj_cnpj_razao import aplicar


def linha(nn, cnpj, criterio='única'):
    return {'nome_normalizado': nn, 'cnpj': cnpj, 'razao_receita': nn.upper(), 'situacao': 'Ativa', 'uf': 'RJ',
            'criterio': criterio, 'candidatos': 1}


class CnpjRazaoTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')),
                                user=os.getenv('DOERJ_USER', 'root'), password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4')
        with cls.c.cursor() as cur:
            cur.execute('DROP DATABASE IF EXISTS doerj_cnpj_razao_teste')
            cur.execute('CREATE DATABASE doerj_cnpj_razao_teste CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
            cur.execute('USE doerj_cnpj_razao_teste')
            cur.execute((Path(__file__).resolve().parents[1] / 'backend/db/036-empresa-cnpj-razao.sql').read_text(encoding='utf8'))

    def setUp(self):
        with self.c.cursor() as cur:
            cur.execute('DELETE FROM empresa_cnpj_razao')
            cur.execute('DROP TABLE IF EXISTS contratacao_empresa')
            cur.execute('DROP TABLE IF EXISTS siga_contrato')
        self.c.commit()

    @classmethod
    def tearDownClass(cls):
        cls.c.close()

    def linhas(self):
        with self.c.cursor() as cur:
            cur.execute('SELECT nome_normalizado,cnpj,criterio,origem,edicao FROM empresa_cnpj_razao ORDER BY 1')
            return cur.fetchall()

    def test_idempotente_e_conferencia_manual_nao_e_sobrescrita(self):
        for _ in range(2):
            aplicar(self.c, [linha('alfa', '11111111000100'), linha('beta', None, 'ambígua')], '2026-10')
        self.assertEqual(self.linhas(), (('alfa', '11111111000100', 'única', 'razao', '2026-10'),
                                         ('beta', None, 'ambígua', 'razao', '2026-10')))
        with self.c.cursor() as cur:
            cur.execute("UPDATE empresa_cnpj_razao SET cnpj='99999999000199', origem='manual' WHERE nome_normalizado='beta'")
        self.c.commit()
        aplicar(self.c, [linha('alfa', '22222222000100'), linha('beta', '33333333000100')], '2026-11')
        self.assertEqual(self.linhas(), (('alfa', '22222222000100', 'única', 'razao', '2026-11'),
                                         ('beta', '99999999000199', 'ambígua', 'manual', '2026-10')))

    def test_origem_aproximada_gravada_e_manual_preservado(self):
        aplicar(self.c, [dict(linha('gama', '44444444000100', 'única (mesmas palavras)'), origem='aproximada')], '2026-10')
        with self.c.cursor() as cur:
            cur.execute("SELECT origem, criterio FROM empresa_cnpj_razao WHERE nome_normalizado='gama'")
            self.assertEqual(cur.fetchone(), ('aproximada', 'única (mesmas palavras)'))
            cur.execute("UPDATE empresa_cnpj_razao SET origem='manual', cnpj='55555555000100' WHERE nome_normalizado='gama'")
        self.c.commit()
        aplicar(self.c, [dict(linha('gama', '44444444000100'), origem='aproximada')], '2026-11')
        with self.c.cursor() as cur:
            cur.execute("SELECT origem, cnpj FROM empresa_cnpj_razao WHERE nome_normalizado='gama'")
            self.assertEqual(cur.fetchone(), ('manual', '55555555000100'))

    def test_cnpj_aproximado_fica_fora_dos_vinculos(self):
        from tools.doerj_vinculos import cnpjs
        with self.c.cursor() as cur:
            cur.execute('CREATE TABLE IF NOT EXISTS contratacao_empresa (nome_normalizado VARCHAR(300), cnpj CHAR(14))')
            cur.execute('CREATE TABLE IF NOT EXISTS siga_contrato (codigo INT PRIMARY KEY, cnpj CHAR(14) NOT NULL)')
            cur.execute("INSERT INTO siga_contrato VALUES (1, '29962016000167'), (2, '55555555000155'), (3, '55555555000155')")   # um repetido do Diário, um só do SIGA (duas vezes)
            cur.execute("INSERT INTO contratacao_empresa VALUES ('texto', '29962016000167'), ('pela razao', NULL), ('aproximado', NULL)")
            cur.execute("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,criterio,origem,edicao) VALUES "
                        "('pela razao','39726824000189','única','razao','2026-10'), ('aproximado','11111111000100','única (nome limpo)','aproximada','2026-10')")
        self.c.commit()
        self.assertEqual(cnpjs(self.c), ['29962016000167', '39726824000189', '55555555000155'])   # Diário + SIGA, sem repetir


if __name__ == '__main__':
    unittest.main(verbosity=2)
