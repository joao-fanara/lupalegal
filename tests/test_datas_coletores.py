"""Datas civis impossíveis não substituem extrações válidas por registros ambíguos."""
from unittest import TestCase
from unittest.mock import MagicMock, patch
from tools import doerj_siga as sg, doerj_pncp as pn, doerj_pncp_contratos as pc

class DatasColetoresTest(TestCase):
    def test_siga_calendario(self):
        for s in ('31/04/2026', '29/02/2026', '00/12/2026', '01/13/2026', '01/01/0000', '', None):
            with self.subTest(s=s):
                self.assertIsNone(sg.data(s))
        self.assertEqual(sg.data(' 29/02/2024 '), '2024-02-29')
        self.assertEqual(sg.data('31/12/2026'), '2026-12-31')

    def test_pncp_data_calendario(self):
        for s in ('2026-04-31', '2026-02-29', '2026-00-10', '2026-12-00', '0000-01-01', '', None, 123):
            with self.subTest(s=s):
                self.assertIsNone(pc._d(s))
        self.assertEqual(pc._d('2024-02-29'), '2024-02-29')
        self.assertEqual(pc._d('2026-12-31T10:00:00.123'), '2026-12-31')

    def test_pncp_datetime_calendario_e_hora(self):
        for s in ('2026-02-29T10:00:00', '2026-04-31T10:00:00', '0000-01-01T00:00:00', '2026-01-01T24:00:00', '2026-01-01T12:60:00', '2026-01-01T12:00:60', None):
            with self.subTest(s=s):
                self.assertIsNone(pn._dt(s))
        self.assertEqual(pn._dt('2024-02-29T23:59:59.123Z'), '2024-02-29 23:59:59')
        self.assertEqual(pn._dt('2026-01-01 00:00:00'), '2026-01-01 00:00:00')

    def test_siga_sancao_invalida_preserva_snapshot(self):
        row = {'CPF/CNPJ':'21681325000157','Data Final':'31/04/2026','Status':'Vigente'}
        con = MagicMock()
        with patch.object(sg,'abrir',return_value=[row]), patch.object(sg,'ligar_cnpj',return_value=0), patch.object(sg,'conferir_cnpj_texto',return_value=0):
            result=sg.carregar(con,{'SANCOES':'ficticio.zip'})
        self.assertNotIn('sancoes',result)
        cursor=con.cursor.return_value.__enter__.return_value
        cursor.execute.assert_not_called()
        cursor.executemany.assert_not_called()

    def test_siga_ausente_nao_e_impossivel(self):
        row = {'CPF/CNPJ':'21681325000157','Data Final':'','Status':'Vigente'}
        con = MagicMock()
        with patch.object(sg,'abrir',return_value=[row]), patch.object(sg,'ligar_cnpj',return_value=0), patch.object(sg,'conferir_cnpj_texto',return_value=0):
            result=sg.carregar(con,{'SANCOES':'ficticio.zip'})
        self.assertEqual(result['sancoes'],1)
        cursor=con.cursor.return_value.__enter__.return_value
        cursor.execute.assert_any_call('DELETE FROM siga_sancao')

    def test_pncp_contrato_invalido_nao_grava(self):
        for campo,s in [('dataAssinatura','2026-02-29'),('dataPublicacaoPncp','2026-01-01T24:00:00')]:
            with self.subTest(campo=campo):
                con=MagicMock()
                with self.assertRaises(pn.Falha):
                    pc.gravar(con,[{'numeroControlePNCP':'TESTE',campo:s}])
                con.cursor.assert_not_called()

    def test_pncp_compra_invalida_nao_grava(self):
        con=MagicMock()
        with self.assertRaises(pn.Falha):
            pn.gravar(con,[{'numeroControlePNCP':'TESTE','dataAberturaProposta':'2026-02-29T10:00:00'}])
        con.cursor.assert_not_called()

    def test_siga_pessoa_fisica_fora_da_carga_nao_retem(self):
        rows = [{'CPF/CNPJ':'12345678901','Data Final':'31/04/2026'},
                {'CPF/CNPJ':'21681325000157','Data Final':'30/04/2026','Status':'Vigente'}]
        con=MagicMock()
        with patch.object(sg,'abrir',return_value=rows), patch.object(sg,'ligar_cnpj',return_value=0), patch.object(sg,'conferir_cnpj_texto',return_value=0):
            self.assertEqual(sg.carregar(con,{'SANCOES':'ficticio.zip'})['sancoes'],1)

    def test_siga_contrato_descartado_ou_superado_nao_retem(self):
        base={'CPF/CNPJ':'21681325000157','Código do Contrato':'01'}
        rows=[dict(base, **{'Data Contratação':'31/04/2026'}),
              dict(base, **{'Código do Contrato':'1','Data Contratação':'30/04/2026'}),
              {'CPF/CNPJ':'12345678901','Código do Contrato':'2','Data Contratação':'31/04/2026'},
              {'CPF/CNPJ':'21681325000157','Data Contratação':'31/04/2026'}]
        con=MagicMock()
        con.cursor.return_value.__enter__.return_value.fetchone.return_value=None
        with patch.object(sg,'abrir',return_value=rows), patch.object(sg,'ligar_cnpj',return_value=0), patch.object(sg,'conferir_cnpj_texto',return_value=0), patch.object(sg,'registrar_visto',return_value={}):
            self.assertEqual(sg.carregar(con,{'CONTRATOS':'ficticio.zip'})['contratos'],1)
        self.assertEqual(sg.contratos(rows)[0][9],'2026-04-30')

    def test_siga_data_extracao_primeira_linha_nao_pode_ser_fabricada(self):
        rows=[{'CPF/CNPJ':'12345678901','data_extracao':'31/04/2026'},
              {'CPF/CNPJ':'21681325000157','Data Final':'30/04/2026','Status':'Vigente'}]
        con=MagicMock()
        with patch.object(sg,'abrir',return_value=rows), patch.object(sg,'ligar_cnpj',return_value=0), patch.object(sg,'conferir_cnpj_texto',return_value=0):
            self.assertNotIn('sancoes',sg.carregar(con,{'SANCOES':'ficticio.zip'}))
        con.cursor.return_value.__enter__.return_value.execute.assert_not_called()

    def test_pncp_linhas_sem_controle_nao_retem(self):
        from tests.test_doerj_pncp import Lite, compra
        from tests.test_doerj_pncp_contratos import ContratosTest, contrato
        db=Lite()
        self.addCleanup(db.c.close)
        self.assertEqual(pn.gravar(db,[compra(1),{'dataAberturaProposta':'31/04/2026','dataPublicacaoPncp':'2026-04-31T00:00:00'}]),1)
        db2=ContratosTest().lite()
        self.addCleanup(db2.c.close)
        self.assertEqual(pc.gravar(db2,[contrato(1),{'dataAssinatura':'2026-04-31'}]),1)

    def test_pncp_mes_retido_preserva_registro_e_metadados(self):
        from datetime import date
        from tests.test_doerj_pncp import Lite, compra
        from tests.test_doerj_pncp_contratos import ContratosTest, contrato
        for mod,db,cria,tabela,campo,invalido in (
            (pn,Lite(),compra,'pncp_compra','dataAberturaProposta','2026-04-31T10:00:00'),
            (pc,ContratosTest().lite(),contrato,'pncp_contrato','dataAssinatura','2026-04-31')):
            with self.subTest(tabela=tabela):
                self.addCleanup(db.c.close)
                mod.gravar(db,[cria(1)],date(2026,1,1))
                antes=(db.c.execute('SELECT * FROM '+tabela).fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall())
                with patch.object(mod,'coletar',return_value=[cria(1,**{campo:invalido}),cria(2)]):
                    r=mod.carregar(db,[(date(2026,1,1),date(2026,1,31))],dormir=lambda x:None)
                self.assertEqual(list(r['falhas']),['2026-01'])
                self.assertEqual(r['gravadas'],{})
                self.assertEqual((db.c.execute('SELECT * FROM '+tabela).fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall()),antes)

    def test_siga_snapshot_retido_preserva_sqlite(self):
        from tests.test_doerj_pncp import Lite
        db=Lite()
        self.addCleanup(db.c.close)
        db.c.execute('CREATE TABLE siga_sancao(id INTEGER PRIMARY KEY,cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status)')
        db.c.execute("INSERT INTO siga_sancao(cnpj,fornecedor,fim,status) VALUES ('21681325000157','XYZ','2026-04-30','Vigente')")
        db.c.execute("INSERT INTO siga_extracao VALUES ('SANCOES','2026-12-24',1,'2026-12-24 00:00:00')")
        db.c.commit()
        antes=(db.c.execute('SELECT * FROM siga_sancao').fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall())
        rows=[{'CPF/CNPJ':'21681325000157','Data Final':'31/04/2026','Status':'Vigente'}]
        with patch.object(sg,'abrir',return_value=rows),patch.object(sg,'ligar_cnpj',return_value=0),patch.object(sg,'conferir_cnpj_texto',return_value=0):
            self.assertNotIn('sancoes',sg.carregar(db,{'SANCOES':'ficticio.zip'}))
        self.assertEqual((db.c.execute('SELECT * FROM siga_sancao').fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall()),antes)

    def test_rollback_pncp_em_falha_ao_marcar_extracao(self):
        from tests.test_doerj_pncp import Lite, compra
        from tests.test_doerj_pncp_contratos import ContratosTest, contrato
        for mod,db,cria,tabela in ((pn,Lite(),compra,'pncp_compra'),(pc,ContratosTest().lite(),contrato,'pncp_contrato')):
            with self.subTest(tabela=tabela):
                self.addCleanup(db.c.close)
                mod.gravar(db,[cria(1)])
                antes=(db.c.execute('SELECT * FROM '+tabela).fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall())
                orig=db.execute
                def falha(sql,p=()):
                    if sql.startswith('REPLACE INTO siga_extracao'):
                        raise RuntimeError('falha sintética após REPLACE')
                    return orig(sql,p)
                with patch.object(db,'execute',side_effect=falha), self.assertRaises(RuntimeError):
                    mod.gravar(db,[cria(2)])
                self.assertEqual((db.c.execute('SELECT * FROM '+tabela).fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall()),antes)

    def test_rollback_siga_em_falha_apos_delete(self):
        from tests.test_doerj_pncp import Lite
        db=Lite()
        self.addCleanup(db.c.close)
        db.c.execute('CREATE TABLE siga_sancao(id INTEGER PRIMARY KEY,cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status)')
        db.c.execute("INSERT INTO siga_sancao(cnpj,fornecedor,fim,status) VALUES ('21681325000157','XYZ','2026-04-30','Vigente')")
        db.c.execute("INSERT INTO siga_extracao VALUES ('SANCOES','2026-12-24',1,'2026-12-24 00:00:00')")
        db.c.commit()
        antes=(db.c.execute('SELECT * FROM siga_sancao').fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall())
        rows=[{'CPF/CNPJ':'21681325000157','Data Final':'30/04/2027','Status':'Vigente'}]
        with patch.object(sg,'abrir',return_value=rows),patch.object(sg,'ligar_cnpj',return_value=0),patch.object(sg,'conferir_cnpj_texto',return_value=0),patch.object(db,'executemany',side_effect=RuntimeError('falha sintética após DELETE')),self.assertRaises(RuntimeError):
            sg.carregar(db,{'SANCOES':'ficticio.zip'})
        self.assertEqual((db.c.execute('SELECT * FROM siga_sancao').fetchall(),db.c.execute('SELECT * FROM siga_extracao').fetchall()),antes)

    def test_siga_retem_apenas_arquivo_afetado(self):
        con=MagicMock()
        con.cursor.return_value.__enter__.return_value.fetchone.return_value=None
        rows_s=[{'CPF/CNPJ':'21681325000157','Data Final':'31/04/2026'}]
        rows_c=[{'CPF/CNPJ':'21681325000157','Código do Contrato':'1','Data Contratação':'30/04/2026'}]
        with patch.object(sg,'abrir',side_effect=lambda path,chave: rows_s if chave=='SANCOES' else rows_c),patch.object(sg,'ligar_cnpj',return_value=0),patch.object(sg,'conferir_cnpj_texto',return_value=0),patch.object(sg,'registrar_visto',return_value={}):
            result=sg.carregar(con,{'SANCOES':'ficticio.zip','CONTRATOS':'ficticio2.zip'})
        self.assertNotIn('sancoes',result)
        self.assertEqual(result['contratos'],1)
        executed=[call.args[0] for call in con.cursor.return_value.__enter__.return_value.execute.call_args_list]
        self.assertIn('DELETE FROM siga_contrato',executed)
        self.assertNotIn('DELETE FROM siga_sancao',executed)

    def test_pncp_retem_um_mes_e_segue_o_proximo(self):
        from datetime import date
        from tests.test_doerj_pncp import Lite, compra
        from tests.test_doerj_pncp_contratos import ContratosTest, contrato
        for mod,db,cria,tabela,campo,invalido in (
            (pn,Lite(),compra,'pncp_compra','dataAberturaProposta','2026-04-31T10:00:00'),
            (pc,ContratosTest().lite(),contrato,'pncp_contrato','dataAssinatura','2026-04-31')):
            with self.subTest(tabela=tabela):
                self.addCleanup(db.c.close)
                mod.gravar(db,[cria(1)],date(2026,1,1))
                before=db.c.execute('SELECT * FROM '+tabela).fetchone()
                with patch.object(mod,'coletar',side_effect=[[cria(1,**{campo:invalido})],[cria(2)]]):
                    r=mod.carregar(db,[(date(2026,1,1),date(2026,1,31)),(date(2026,2,1),date(2026,2,28))],dormir=lambda x:None)
                self.assertEqual(list(r['falhas']),['2026-01'])
                self.assertEqual(r['gravadas'],{'2026-02':1})
                self.assertEqual(db.c.execute('SELECT * FROM '+tabela+' WHERE numero_controle=?',(before[0],)).fetchone(),before)
                self.assertEqual(db.c.execute('SELECT COUNT(*) FROM '+tabela).fetchone()[0],2)
