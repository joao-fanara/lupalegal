"""Prova a carga do SIGA no MySQL descartável doerj_siga_teste, com as extrações reais (outputs/siga-*/).

    DOERJ_PORT=3307 python tests/provar_siga.py

Sem os zips baixados, a prova é pulada (eles não vão para o Git).
"""
import os
from pathlib import Path
import sys
import tempfile
import unittest

import pymysql
from pymysql.constants import CLIENT

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
from tools.doerj_siga import carregar

ZIPS = sorted(RAIZ.glob('outputs/siga-*'))


@unittest.skipUnless(ZIPS and (ZIPS[-1] / 'CONTRATOS.zip').exists(), 'extrações do SIGA não baixadas')
class SigaTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')),
                                user=os.getenv('DOERJ_USER', 'root'), password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4',
                                client_flag=CLIENT.MULTI_STATEMENTS)
        with cls.c.cursor() as cur:
            cur.execute('DROP DATABASE IF EXISTS doerj_siga_teste')
            cur.execute('CREATE DATABASE doerj_siga_teste CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
            cur.execute('USE doerj_siga_teste')
            for m in sorted((RAIZ / 'backend/db').glob('[0-9]*.sql')):
                cur.execute(m.read_text(encoding='utf-8'))
                while cur.nextset():
                    pass
            # Um extrato real do Diário cujo processo está no SIGA (contrato 8, SECTI), sem CNPJ no texto.
            cur.execute("INSERT INTO atos (id,tipo,numero,data_pub,entidade_sistema) VALUES ('secti-1','Extrato','1','2011-01-10','secti')")
            cur.execute("INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,processo,como) "
                        "VALUES ('secti-1',0,'contrato','1/2011','Contrato nº 1/2011','E-26/422/2010','vigência não lida')")
            cur.execute("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado) "
                        "VALUES ('secti-1','instrumento',0,'contratada','Qualyteck Tecnologia em Informática Ltda','qualyteck tecnologia em informatica ltda')")
            # O Diário escreveu para uma padaria o CNPJ da Qualyteck (contrato 8 do SIGA): tem de sair da padaria.
            cur.execute("INSERT INTO atos (id,tipo,numero,data_pub,entidade_sistema) VALUES ('secti-3','Extrato','3','2011-01-10','secti')")
            cur.execute("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) "
                        "VALUES ('secti-3','instrumento',0,'contratada','PADARIA BOM PAO LTDA','padaria bom pao ltda','06210076000128','texto')")
            # Uma conferência manual que o SIGA não pode trocar.
            cur.execute("INSERT INTO atos (id,tipo,numero,data_pub,entidade_sistema) VALUES ('secti-2','Extrato','2','2011-01-10','secti')")
            cur.execute("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado) "
                        "VALUES ('secti-2','instrumento',0,'contratada','Confiance Medical Produtos Medicos S/A','confiance medical produtos medicos s a')")
            cur.execute("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,criterio,origem,edicao) "
                        "VALUES ('confiance medical produtos medicos s a','11111111000100','conferido','manual','2026-11')")
        cls.c.commit()
        cls.zips = {'CONTRATOS': ZIPS[-1] / 'CONTRATOS.zip', 'SANCOES': ZIPS[-1] / 'SANCOES.zip'}

    @classmethod
    def tearDownClass(cls):
        cls.c.close()

    def um(self, sql):
        with self.c.cursor() as cur:
            cur.execute(sql)
            return cur.fetchone()

    def test_1_carga_real_liga_pelo_processo_e_respeita_o_manual(self):
        primeira = None
        for _ in range(2):   # idempotente
            r = carregar(self.c, self.zips)
            primeira = primeira or r
            self.assertGreater(r['contratos'], 100000)
            self.assertGreater(r['sancoes'], 1000)
        self.assertEqual(self.um('SELECT COUNT(*) FROM siga_contrato')[0], r['contratos'])
        self.assertEqual(self.um("SELECT cnpj, origem, criterio FROM empresa_cnpj_razao WHERE nome_normalizado='qualyteck tecnologia em informatica ltda'"),
                         ('06210076000128', 'siga', 'mesmo processo no SIGA'))
        self.assertEqual(self.um("SELECT cnpj, origem FROM empresa_cnpj_razao WHERE nome_normalizado='confiance medical produtos medicos s a'"),
                         ('11111111000100', 'manual'))
        self.assertEqual(self.um("SELECT COUNT(*) FROM siga_contrato WHERE LENGTH(cnpj) <> 14")[0], 0)
        self.assertEqual(self.um("SELECT arquivo FROM siga_extracao WHERE arquivo='SANCOES'"), ('SANCOES',))
        self.assertEqual(self.um("SELECT cnpj, cnpj_divergente, razao_do_cnpj FROM contratacao_empresa WHERE ato_id='secti-3'"),
                         (None, '06210076000128', 'QUALYTECK TECNOLOGIA EM INFORMÁTICA LTDA'))
        self.assertGreaterEqual(primeira['cnpj_divergente'], 1)   # na segunda carga já não há o que tirar
        self.assertEqual(r['cnpj_divergente'], 0)

    def test_2_arquivo_ruim_mantem_o_dado_anterior(self):
        antes = self.um('SELECT COUNT(*) FROM siga_contrato')[0]
        with tempfile.TemporaryDirectory() as d:
            ruim = Path(d) / 'CONTRATOS.zip'
            ruim.write_bytes(b'<html>Erro.</html>')
            r = carregar(self.c, {'CONTRATOS': ruim})
        self.assertNotIn('contratos', r)
        self.assertEqual(self.um('SELECT COUNT(*) FROM siga_contrato')[0], antes)


if __name__ == '__main__':
    unittest.main(verbosity=2)
