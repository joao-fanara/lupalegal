"""Prova a carga real no MySQL descartável doerj_contratacoes_carga_teste."""
from datetime import date
import os
from pathlib import Path
import sys
import unittest

import pymysql
from banco_teste import criar as criar_banco_teste
from pymysql.constants import CLIENT

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from tools.doerj_contratacoes import processar, reprocessar


class CargaTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'),
            port=int(os.getenv('DOERJ_PORT', '3307')), user=os.getenv('DOERJ_USER', 'root'),
            password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4', client_flag=CLIENT.MULTI_STATEMENTS)
        with cls.c.cursor() as cur:
            banco = criar_banco_teste(cur, 'doerj_contratacoes_carga_teste')
            cur.execute(f'USE {banco}')
            cur.execute('CREATE TABLE atos (id VARCHAR(191) PRIMARY KEY, data_pub DATE, cabecalho TEXT, '
                        'rotulo TEXT, processo VARCHAR(100), entidade_sistema VARCHAR(20)) ENGINE=InnoDB')
            cur.execute('CREATE TABLE ato_corpo (ato_id VARCHAR(191) PRIMARY KEY, texto TEXT) ENGINE=InnoDB')
            cur.execute('CREATE TABLE ato_natureza (ato_id VARCHAR(191), natureza VARCHAR(30)) ENGINE=InnoDB')
            for migracao in ('024-contratacoes.sql', '035-contratacao-empresa.sql', '066-preco-unidade.sql'):
                cur.execute((Path(__file__).resolve().parents[1] / 'backend/db' / migracao).read_text(encoding='utf8'))
                while cur.nextset():
                    pass
            for id_, pub, texto in [('contrato', '2025-01-01', 'INSTRUMENTO: Contrato nº 1/2025. OBJETO: papel.'),
                                   ('pregao', '2026-02-01', 'AVISO DE LICITAÇÃO. Pregão eletrônico nº 1/2026. OBJETO: papel.')]:
                cur.execute("INSERT INTO atos VALUES (%s,%s,'','',NULL,'secti')", (id_, pub))
                cur.execute('INSERT INTO ato_corpo VALUES (%s,%s)', (id_, texto))
                cur.execute("INSERT INTO ato_natureza VALUES (%s,'compras')", (id_,))
        cls.c.commit()

    def setUp(self):
        with self.c.cursor() as cur:
            # Reset EXCLUSIVO das tabelas da fixture descartável entre métodos.
            for tabela in ('contratacao_empresa','contratacao_instrumento','licitacao_publicacao'):
                cur.execute('DELETE FROM '+tabela)
            for ato, texto in [('contrato', 'INSTRUMENTO: Contrato nº 1/2025. OBJETO: papel.'),
                               ('pregao', 'AVISO DE LICITAÇÃO. Pregão eletrônico nº 1/2026. OBJETO: papel.')]:
                cur.execute('UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto, ato))
        self.c.commit()
        processar(self.c, date(2008, 1, 1), True)

    @classmethod
    def tearDownClass(cls):
        cls.c.close()

    def contar(self, tabela):
        with self.c.cursor() as cur:
            cur.execute('SELECT COUNT(*) FROM ' + tabela)
            return cur.fetchone()[0]

    def test_carga_idempotente_e_janela_retem_derivado_obsoleto(self):
        for _ in range(2):
            r = processar(self.c, date(2008, 1, 1), True)
            self.assertEqual((r['instrumentos'], r['licitacoes']), (1, 1))
            self.assertEqual(self.contar('contratacao_instrumento'), 1)
            self.assertEqual(self.contar('licitacao_publicacao'), 1)
        with self.c.cursor() as cur:
            cur.execute("UPDATE ato_corpo SET texto='texto corrigido sem licitação' WHERE ato_id='pregao'")
        self.c.commit()
        r = processar(self.c, date(2026, 1, 1), True)
        self.assertEqual(self.contar('contratacao_instrumento'), 1)
        self.assertEqual(self.contar('licitacao_publicacao'), 1)
        self.assertEqual(r['atos_retidos'], 1)

    def test_pasta_fora_da_secti_tambem_e_carregada(self):
        with self.c.cursor() as cur:
            cur.execute("INSERT INTO atos VALUES ('saude','2025-03-01','','',NULL,NULL)")
            cur.execute("INSERT INTO ato_corpo VALUES ('saude','INSTRUMENTO: Contrato nº 9/2025. PARTES: Secretaria de Estado de Saúde e a empresa GAMA LTDA. OBJETO: luvas.')")
        self.c.commit()
        try:
            processar(self.c, date(2008, 1, 1), True)
            with self.c.cursor() as cur:
                cur.execute("SELECT nome FROM contratacao_empresa WHERE ato_id='saude'")
                self.assertEqual(cur.fetchall(), (('GAMA LTDA',),))
        finally:
            with self.c.cursor() as cur:
                cur.execute("DELETE FROM atos WHERE id='saude'")
                cur.execute("DELETE FROM ato_corpo WHERE ato_id='saude'")
            self.c.commit()
            processar(self.c, date(2008, 1, 1), True)

    def test_erro_real_de_insert_reverte_transacao_da_carga(self):
        with self.c.cursor() as cur:
            for id_, texto in [('a-valido', 'INSTRUMENTO: Contrato nº 3/2025. OBJETO: papel.'),
                               ('z-invalido', 'INSTRUMENTO: Contrato nº ' + '9' * 80 + '/2025. OBJETO: papel.')]:
                cur.execute("INSERT INTO atos VALUES (%s,'2025-01-01','','',NULL,'secti')", (id_,))
                cur.execute('INSERT INTO ato_corpo VALUES (%s,%s)', (id_, texto))
        self.c.commit()
        try:
            # Mutation before the error, still in same transaction, proves rollback
            # even if SELECT returns the invalid fixture before the valid fixture.
            with self.c.cursor() as cur:
                cur.execute("INSERT INTO ato_natureza VALUES ('contrato','marcador_rollback')")
            with self.assertRaises(pymysql.err.DataError):
                processar(self.c, date(2008, 1, 1), True)
            self.assertEqual(self.contar('contratacao_instrumento'), 1)
            with self.c.cursor() as cur:
                cur.execute("SELECT COUNT(*) FROM ato_natureza WHERE natureza='marcador_rollback'")
                self.assertEqual(cur.fetchone()[0],0)
                cur.execute('SELECT numero FROM contratacao_instrumento')
                self.assertEqual(cur.fetchone()[0], '1/2025')
        finally:
            with self.c.cursor() as cur:
                cur.execute("DELETE FROM ato_corpo WHERE ato_id IN ('a-valido','z-invalido')")
                cur.execute("DELETE FROM atos WHERE id IN ('a-valido','z-invalido')")
            self.c.commit()

    def test_empresa_gravada_com_cnpj_validado_e_idempotente(self):
        extrato = ('INSTRUMENTO: Contrato nº 7/2025. PARTES: Secretaria de Estado de Ciência e a empresa ALFA LTDA, '
                   'CNPJ 29.962.016/0001-67. OBJETO: papel.')
        homologacao = ('SECRETARIA DE ESTADO DE CIÊNCIA DESPACHO DE 01/02/2026 PROCESSO Nº SEI-1/2/2026 - ADJUDICO e HOMOLOGO '
                       'o resultado da licitação por Pregão Eletrônico nº 1/2026, em favor da empresa BETA LTDA, '
                       'CNPJ 12.345.678/0001-00, perfazendo o valor de R$ 10,00.')
        with self.c.cursor() as cur:
            cur.execute('UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (extrato, 'contrato'))
            cur.execute('UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (homologacao, 'pregao'))
            cur.execute('DELETE FROM contratacao_instrumento WHERE ato_id=%s', ('contrato',))
            cur.execute('DELETE FROM licitacao_publicacao WHERE ato_id=%s', ('pregao',))
        self.c.commit()
        for _ in range(2):
            r = processar(self.c, date(2008, 1, 1), True)
            self.assertEqual((r['empresas'], r['empresas_cnpj']), (2, 1))
            self.assertEqual(self.contar('contratacao_empresa'), 2)
        with self.c.cursor() as cur:
            cur.execute('SELECT fonte,papel,nome,nome_normalizado,cnpj,origem_cnpj FROM contratacao_empresa ORDER BY fonte')
            self.assertEqual(cur.fetchall(), (
                ('instrumento', 'contratada', 'ALFA LTDA', 'alfa ltda', '29962016000167', 'texto'),
                ('licitacao', 'adjudicataria', 'BETA LTDA', 'beta ltda', None, None)))
            cur.execute("UPDATE ato_corpo SET texto='sem empresa' WHERE ato_id='contrato'")
        self.c.commit()
        r = processar(self.c, date(2008, 1, 1), True)
        self.assertEqual(self.contar('contratacao_empresa'), 2)
        self.assertGreaterEqual(r['atos_retidos'], 1)

    def test_backfill_preenche_fim_nulo_sem_sobrescrever_e_idempotente(self):
        texto = ('INSTRUMENTO: Contrato nº 7/2026. PARTES: SECTI e Empresa Fictícia. OBJETO: material. '
                 'PRAZO DE VIGÊNCIA DO CONTRATO: de 02/01/2026 a 02/01/2027. PROCESSO Nº SEI-999999/000001/2042.')
        with self.c.cursor() as cur:
            cur.execute("DELETE FROM contratacao_instrumento WHERE ato_id='backfill'")
            cur.execute("DELETE FROM contratacao_empresa WHERE ato_id='backfill'")
            cur.execute("DELETE FROM ato_corpo WHERE ato_id='backfill'")
            cur.execute("DELETE FROM atos WHERE id='backfill'")
            cur.execute("INSERT INTO atos (id,data_pub,cabecalho,rotulo,processo,entidade_sistema) VALUES ('backfill','2026-01-05','','','SEI-999999/000001/2042','secti')")
            cur.execute("INSERT INTO ato_corpo (ato_id,texto) VALUES ('backfill',%s)", (texto,))
            cur.execute("INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,rescisao) "
                        "VALUES ('backfill',0,'contrato','7/2026','Contrato nº 7/2026','SECTI e Empresa','material',NULL,'SEI-999999/000001/2042',NULL,NULL,NULL,'vigência não lida',0)")
        self.c.commit()
        try:
            seco = reprocessar(self.c, False)
            self.assertGreaterEqual(seco['com_data'], 1)
            with self.c.cursor() as cur:
                cur.execute("SELECT inicio,fim FROM contratacao_instrumento WHERE ato_id='backfill'")
                self.assertEqual(cur.fetchone(), (None, None))   # dry-run não grava
            aplicado = reprocessar(self.c, True)
            self.assertGreaterEqual(aplicado['atualizadas'], 1)
            with self.c.cursor() as cur:
                cur.execute("SELECT inicio,fim,como FROM contratacao_instrumento WHERE ato_id='backfill'")
                self.assertEqual(cur.fetchone(), (date(2026, 1, 2), date(2027, 1, 2), 'datas explícitas'))
            de_novo = reprocessar(self.c, True)
            self.assertEqual(de_novo['atualizadas'], 0)
            with self.c.cursor() as cur:
                cur.execute("SELECT fim FROM contratacao_instrumento WHERE ato_id='backfill'")
                self.assertEqual(cur.fetchone()[0], date(2027, 1, 2))
        finally:
            with self.c.cursor() as cur:
                cur.execute("DELETE FROM contratacao_instrumento WHERE ato_id='backfill'")
                cur.execute("DELETE FROM contratacao_empresa WHERE ato_id='backfill'")
                cur.execute("DELETE FROM ato_corpo WHERE ato_id='backfill'")
                cur.execute("DELETE FROM atos WHERE id='backfill'")
            self.c.commit()

    def test_recarregar_so_empresas_retem_nome_divergente_sem_tocar_instrumentos(self):
        extrato = ('INSTRUMENTO: Contrato nº 7/2025. PARTES: Secretaria de Estado de Ciência e 05 2023 HURHC DBV COMERCIO E IMPORTACAO LTDA. '
                   'OBJETO: papel.')
        with self.c.cursor() as cur:
            cur.execute('UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (extrato, 'contrato'))
            cur.execute("UPDATE contratacao_instrumento SET objeto='marcador'")
            cur.execute("DELETE FROM contratacao_empresa")
            cur.execute("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado) "
                        "VALUES ('contrato','instrumento',0,'contratada','05 2023 HURHC DBV COMERCIO E IMPORTACAO LTDA','05 2023 hurhc dbv comercio e importacao ltda')")
        self.c.commit()
        r = processar(self.c, date(2008, 1, 1), True, so_empresas=True)
        self.assertEqual(r['empresas'], 1)
        with self.c.cursor() as cur:
            cur.execute('SELECT nome, nome_normalizado FROM contratacao_empresa')
            self.assertEqual(cur.fetchall(), (('05 2023 HURHC DBV COMERCIO E IMPORTACAO LTDA','05 2023 hurhc dbv comercio e importacao ltda'),))
            self.assertGreaterEqual(r['atos_retidos'], 1)
            cur.execute('SELECT objeto FROM contratacao_instrumento')
            self.assertEqual(cur.fetchall(), (('marcador',),))   # o instrumento não foi regravado


if __name__ == '__main__':
    unittest.main(verbosity=2)
