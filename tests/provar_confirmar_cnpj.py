"""Prova tools/doerj_confirmar_cnpj.py no MySQL descartável doerj_confirmar_cnpj_teste."""
from datetime import date
import os
from pathlib import Path
import sys
import unittest

import pymysql
from banco_teste import criar as criar_banco_teste
from pymysql.constants import CLIENT

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from tools.doerj_confirmar_cnpj import rodar, rodar_abertura, rodar_maioria, rodar_texto
from tools.doerj_contratacoes import processar
from tools.doerj_cnpj_razao import aplicar

BASE = Path(__file__).resolve().parents[1] / 'backend/db'
MATERIAS = {
    'a1': 'INSTRUMENTO: Contrato nº 1/2025. PARTES: SECTI e a empresa ALFA COMERCIO LTDA. OBJETO: papel. PROCESSO: SEI-260002/000123/2023.',
    'a2': 'INSTRUMENTO: Contrato nº 2/2025. PARTES: SECTI e a empresa BETA SERVICOS LTDA. OBJETO: limpeza (CNPJ da filial 29.962.016/0002-48). '
          'PROCESSO: SEI-1/2/2025.',
    'a3': 'INSTRUMENTO: Contrato nº 3/2025. PARTES: SECTI e a empresa GAMA COMERCIO LTDA. OBJETO: papel. PROCESSO: SEI-9/9/2025.',
    'a4': 'INSTRUMENTO: Contrato nº 4/2025. PARTES: SECTI e a empresa DELTA LTDA. OBJETO: papel. PROCESSO: SEI-260002/000123/2023.',
}


class ConfirmarCnpjTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')),
                                user=os.getenv('DOERJ_USER', 'root'), password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4',
                                client_flag=CLIENT.MULTI_STATEMENTS)
        with cls.c.cursor() as cur:
            banco = criar_banco_teste(cur, 'doerj_confirmar_cnpj_teste')
            cur.execute(f'USE {banco}')
            cur.execute('CREATE TABLE atos (id VARCHAR(191) PRIMARY KEY, data_pub DATE, cabecalho TEXT, '
                        'rotulo TEXT, processo VARCHAR(100), entidade_sistema VARCHAR(20)) ENGINE=InnoDB')
            cur.execute('CREATE TABLE ato_corpo (ato_id VARCHAR(191) PRIMARY KEY, texto TEXT) ENGINE=InnoDB')
            cur.execute('CREATE TABLE ato_natureza (ato_id VARCHAR(191), natureza VARCHAR(30)) ENGINE=InnoDB')
            for migracao in ('024-contratacoes.sql', '035-contratacao-empresa.sql', '036-empresa-cnpj-razao.sql',
                             '037-empresa-vinculo.sql', '038-siga.sql', '049-cnpj-confirmada.sql', '066-preco-unidade.sql'):
                cur.execute((BASE / migracao).read_text(encoding='utf8'))
                while cur.nextset():
                    pass
            for id_, texto in MATERIAS.items():
                cur.execute("INSERT INTO atos VALUES (%s,'2025-03-01','','',NULL,'secti')", (id_,))
                cur.execute('INSERT INTO ato_corpo VALUES (%s,%s)', (id_, texto))
            cur.execute("INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj) VALUES "
                        "(1,'SEI-260002/000123/2023','2600020001232023','ALFA COMERCIO LTDA','alfa comercio ltda','11444777000199')")
            cur.execute("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,criterio,origem,edicao) VALUES "
                        "('alfa comercio ltda','11444777000161','única (nome limpo)','aproximada','2026-10'),"
                        "('beta servicos ltda','29962016000167','única (mesmas palavras)','aproximada','2026-10'),"
                        "('gama comercio ltda','39726824000189','única (mesmas palavras)','aproximada','2026-10'),"
                        # mesmo processo no SIGA, mas a origem não é 'aproximada': não se mexe
                        "('delta ltda','11444777000161','única','razao','2026-10')")
        cls.c.commit()
        processar(cls.c, date(2008, 1, 1), True)

    def setUp(self):
        with self.c.cursor() as cur:
            cur.execute("UPDATE empresa_cnpj_razao SET origem='aproximada', criterio='única (nome limpo)', cnpj=IF(nome_normalizado='beta servicos ltda',"
                        "'29962016000167',IF(nome_normalizado='gama comercio ltda','39726824000189','11444777000161')) "
                        "WHERE nome_normalizado <> 'delta ltda'")
        self.c.commit()

    @classmethod
    def tearDownClass(cls):
        cls.c.close()

    def origens(self):
        with self.c.cursor() as cur:
            cur.execute('SELECT nome_normalizado, origem, criterio FROM empresa_cnpj_razao ORDER BY 1')
            return cur.fetchall()

    def test_simulacao_nao_grava_e_aplicar_confirma_so_com_prova(self):
        antes = self.origens()
        total, achados = rodar(self.c)
        self.assertEqual((total, sorted(achados)), (3, ['alfa comercio ltda', 'beta servicos ltda']))
        self.assertEqual(self.origens(), antes)
        rodar(self.c, True)
        self.assertEqual(self.origens(), (
            ('alfa comercio ltda', 'confirmada', 'mesmo processo no SIGA: SEI-260002/000123/2023'),
            ('beta servicos ltda', 'confirmada', 'CNPJ no texto da matéria a2'),
            ('delta ltda', 'razao', 'única'),
            ('gama comercio ltda', 'aproximada', 'única (nome limpo)')))
        self.assertEqual(rodar(self.c, True)[0], 1)   # idempotente: só sobra a gama

    def test_receita_nao_rebaixa_confirmada_nem_aproximada_a_substitui(self):
        linha = {'nome_normalizado': 'alfa comercio ltda', 'cnpj': '99999999000100', 'razao_receita': 'X', 'situacao': 'Ativa',
                 'uf': 'RJ', 'criterio': 'única (nome limpo)', 'candidatos': 1, 'origem': 'aproximada'}
        rodar(self.c, True)
        aplicar(self.c, [linha], '2026-11')
        with self.c.cursor() as cur:
            cur.execute("SELECT cnpj, origem FROM empresa_cnpj_razao WHERE nome_normalizado='alfa comercio ltda'")
            self.assertEqual(cur.fetchone(), ('11444777000161', 'confirmada'))

    def test_mesmo_nome_com_cnpj_no_texto_confirma_o_que_esta_sem(self):
        materias = {
            'b1': 'INSTRUMENTO: Contrato nº 11/2025. PARTES: SECTI e a empresa OMEGA CORREIOS LTDA, CNPJ 11.444.777/0002-42. '
                  'OBJETO: papel. PROCESSO: SEI-260002/000555/2025.',
            'b2': 'INSTRUMENTO: Contrato nº 12/2025. PARTES: SECTI e a empresa OMEGA CORREIOS LTDA. OBJETO: papel. PROCESSO: SEI-260002/000555/2025.',
            'b3': 'INSTRUMENTO: Contrato nº 13/2025. PARTES: SECTI e a empresa SIGMA LTDA, CNPJ 11.444.777/0001-61. OBJETO: papel. PROCESSO: SEI-6/6/2025.',
            'b4': 'INSTRUMENTO: Contrato nº 14/2025. PARTES: SECTI e a empresa SIGMA LTDA. OBJETO: papel. PROCESSO: SEI-7/7/2025.',
        }
        with self.c.cursor() as cur:
            for id_, texto in materias.items():
                cur.execute("INSERT INTO atos VALUES (%s,'2025-03-01','','',NULL,'secti')", (id_,))
                cur.execute('INSERT INTO ato_corpo VALUES (%s,%s)', (id_, texto))
            # SIGMA já tem CNPJ manual: não se mexe
            cur.execute("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,criterio,origem,edicao) VALUES "
                        "('sigma ltda','29962016000167','manual','manual','2026-10')")
        self.c.commit()
        try:
            processar(self.c, date(2008, 1, 1), True)
            achados, amb = rodar_texto(self.c)
            self.assertEqual(achados, {'omega correios ltda': (
                '11444777000242', 'mesmo nome com CNPJ no texto do Diário (1 publicações, mesmo processo)')})
            self.assertEqual(amb, 0)
            rodar_texto(self.c, True)
            with self.c.cursor() as cur:
                cur.execute("SELECT nome_normalizado, cnpj, origem FROM empresa_cnpj_razao WHERE nome_normalizado IN "
                            "('omega correios ltda','sigma ltda') ORDER BY 1")
                self.assertEqual(cur.fetchall(), (('omega correios ltda', '11444777000242', 'confirmada'),
                                                  ('sigma ltda', '29962016000167', 'manual')))
            self.assertEqual(rodar_texto(self.c, True), ({}, 0))   # idempotente
        finally:
            with self.c.cursor() as cur:
                cur.execute("DELETE FROM atos WHERE id IN ('b1','b2','b3','b4')")
                cur.execute("DELETE FROM empresa_cnpj_razao WHERE nome_normalizado IN ('omega correios ltda','sigma ltda')")
            self.c.commit()

    def test_maioria_dos_processos_no_siga_confirma_o_cnpj_mais_frequente(self):
        ids, siga = [], []
        with self.c.cursor() as cur:
            for i in range(1, 5):   # TETA: 4 processos; o SIGA tem a mesma raiz em 3 (2 filiais 0002, 1 matriz)
                cur.execute("INSERT INTO atos VALUES (%s,'2025-03-01','','',NULL,'secti')", (f'c{i}',))
                cur.execute('INSERT INTO ato_corpo VALUES (%s,%s)', (f'c{i}', f'INSTRUMENTO: Contrato nº 2{i}/2025. PARTES: SECTI e a empresa '
                            f'TETA LTDA. OBJETO: papel. PROCESSO: SEI-260002/00077{i}/2025.'))
            for i, cnpj in ((1, '11444777000242'), (2, '11444777000242'), (3, '11444777000161')):
                cur.execute("INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj) VALUES "
                            "(%s,%s,%s,'TETA','teta ltda',%s)", (900 + i, f'SEI-260002/00077{i}/2025', f'26000200077{i}2025', cnpj))
        self.c.commit()
        try:
            processar(self.c, date(2008, 1, 1), True)
            achados, empates = rodar_maioria(self.c)
            self.assertEqual(achados, {'teta ltda': ('11444777000242', 'mesmo CNPJ no SIGA em 3 de 4 processos da empresa')})
            rodar_maioria(self.c, True)
            with self.c.cursor() as cur:
                cur.execute("SELECT cnpj, origem FROM empresa_cnpj_razao WHERE nome_normalizado='teta ltda'")
                self.assertEqual(cur.fetchone(), ('11444777000242', 'confirmada'))
            self.assertEqual(rodar_maioria(self.c, True)[0], {})   # idempotente: agora tem 'confirmada'
        finally:
            with self.c.cursor() as cur:
                cur.execute("DELETE FROM atos WHERE id IN ('c1','c2','c3','c4')")
                cur.execute("DELETE FROM siga_contrato WHERE codigo BETWEEN 901 AND 903")
                cur.execute("DELETE FROM empresa_cnpj_razao WHERE nome_normalizado='teta ltda'")
            self.c.commit()

    def test_empresa_aberta_depois_da_publicacao_perde_o_vinculo_menos_o_manual(self):
        # publicadas em 2025-03-01; as raízes abriram em 2026 (OMEGA e MU) ou em 2020 (NU)
        materias = {f'd{i}': f'INSTRUMENTO: Contrato nº 3{i}/2025. PARTES: SECTI e a empresa {n} LTDA. OBJETO: papel. PROCESSO: SEI-{i}/{i}/2025.'
                    for i, n in enumerate(('OMEGA', 'MU', 'NU'), 1)}
        # Exceções em atos próprios, com fonte textual real da fixture.
        # Antes, as linhas artificiais 90/91 em d1 eram apagadas pela recarga
        # legada e agora provocavam retenção legítima, impedindo a prova de OMEGA.
        materias.update({
            'd4': 'INSTRUMENTO: Contrato nº 34/2025. PARTES: SECTI e o Consórcio XIS. OBJETO: papel. PROCESSO: SEI-4/4/2025.',
            'd5': 'SECRETARIA DE ESTADO DE CIÊNCIA DESPACHO DE 01/02/2025 PROCESSO Nº SEI-5/5/2025 - ADJUDICO e HOMOLOGO '
                  'o resultado da licitação por Pregão Eletrônico nº 5/2025, em favor da empresa PI LTDA, perfazendo o valor de R$ 10,00.',
        })
        with self.c.cursor() as cur:
            for id_, texto in materias.items():
                cur.execute("INSERT INTO atos VALUES (%s,'2025-03-01','','',NULL,'secti')", (id_,))
                cur.execute('INSERT INTO ato_corpo VALUES (%s,%s)', (id_, texto))
                if id_ == 'd5':
                    cur.execute("INSERT INTO ato_natureza VALUES ('d5','compras')")
            cur.execute("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,criterio,origem,edicao) VALUES "
                        "('omega ltda','12345678000100','razão','razao','2026-10'),"
                        "('mu ltda','23456789000100','manual','manual','2026-10'),"
                        "('nu ltda','34567890000100','razão','razao','2026-10')")
            cur.execute("INSERT INTO empresa_receita (raiz, abertura, edicao) VALUES "
                        "('12345678','2026-01-10','2026-10'),('23456789','2026-01-10','2026-10'),('34567890','2020-01-10','2026-10'),"
                        "('45678901','2026-01-10','2026-10'),('56789012','2026-01-10','2026-10')")
            # consórcio (instrumento) e PI (só licitação), ambos anteriores à abertura: ficam
            cur.execute("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,criterio,origem,edicao) VALUES "
                        "('consorcio xis','45678901000100','razão','razao','2026-10'),('pi ltda','56789012000100','razão','razao','2026-10')")
        self.c.commit()
        try:
            processar(self.c, date(2008, 1, 1), True)
            # Provar que TODOS os alvos/controles existem antes de aplicar a regra.
            with self.c.cursor() as cur:
                cur.execute("SELECT ato_id, fonte, ordem, papel, nome_normalizado, cnpj FROM contratacao_empresa "
                            "WHERE ato_id IN ('d1','d2','d3','d4','d5') ORDER BY ato_id")
                self.assertEqual(cur.fetchall(), (
                    ('d1','instrumento',0,'contratada','omega ltda',None),
                    ('d2','instrumento',0,'contratada','mu ltda',None),
                    ('d3','instrumento',0,'contratada','nu ltda',None),
                    ('d4','instrumento',0,'contratada','consorcio xis',None),
                    ('d5','licitacao',0,'adjudicataria','pi ltda',None)))
            achados = rodar_abertura(self.c)
            self.assertEqual(achados, {'omega ltda': 'aberta em 10/01/2026, depois da 1ª publicação do nome em 01/03/2025'})
            with self.c.cursor() as cur:
                cur.execute("SELECT cnpj FROM empresa_cnpj_razao WHERE nome_normalizado='omega ltda'")
                self.assertEqual(cur.fetchone(), ('12345678000100',))   # simulação não grava
            rodar_abertura(self.c, True)
            with self.c.cursor() as cur:
                cur.execute("SELECT nome_normalizado, cnpj, origem, criterio FROM empresa_cnpj_razao WHERE nome_normalizado IN "
                            "('omega ltda','mu ltda','nu ltda','consorcio xis','pi ltda') ORDER BY 1")
                self.assertEqual(cur.fetchall(), (
                    ('consorcio xis', '45678901000100', 'razao', 'razão'),
                    ('mu ltda', '23456789000100', 'manual', 'manual'),
                    ('nu ltda', '34567890000100', 'razao', 'razão'),
                    ('omega ltda', None, 'razao', 'aberta em 10/01/2026, depois da 1ª publicação do nome em 01/03/2025'),
                    ('pi ltda', '56789012000100', 'razao', 'razão')))
            self.assertEqual(rodar_abertura(self.c, True), {})   # idempotente
        finally:
            with self.c.cursor() as cur:
                cur.execute("DELETE FROM ato_natureza WHERE ato_id='d5'")
                cur.execute("DELETE FROM ato_corpo WHERE ato_id IN ('d1','d2','d3','d4','d5')")
                cur.execute("DELETE FROM atos WHERE id IN ('d1','d2','d3','d4','d5')")
                cur.execute("DELETE FROM empresa_cnpj_razao WHERE nome_normalizado IN ('omega ltda','mu ltda','nu ltda','consorcio xis','pi ltda')")
                cur.execute('DELETE FROM empresa_receita')
            self.c.commit()


if __name__ == '__main__':
    unittest.main(verbosity=2)
