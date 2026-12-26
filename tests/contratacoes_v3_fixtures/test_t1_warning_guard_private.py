"""Tests of the proposed rowcount/diagnostics guard; fakes only."""
import unittest
from unittest.mock import patch
from pathlib import Path
import sys
ROOT=Path(__file__).resolve().parents[2]
sys.path.insert(0,str(ROOT))
from tools import doerj_contratacoes as t
from tests.test_doerj_contratacoes_fonte_concorrente import ConexaoFalsa, CursorFalso, ato_base

class Cur:
    def __init__(self, rowcount=1, diagnostics=((0,),)):
        self.dml_rowcount=rowcount;self.diagnostics=diagnostics;self.log=[]
    def execute(self,sql,args=()):
        self.log.append(sql)
        self.rowcount=self.dml_rowcount if sql.startswith(('INSERT','UPDATE')) else 1
    def fetchall(self): return self.diagnostics

class Guard(unittest.TestCase):
    def test_modo_fixture_sem_optin_e_sem_conexao(self):
        import provar_t1_modo_real as fx
        with patch.object(fx.t1,'abrir',side_effect=AssertionError('conexao proibida')):
            self.assertEqual(fx.main([],env={}),2)
            with self.assertRaisesRegex(RuntimeError,'senha'):
                fx.main([],env={'LUPA_T1_MODO_REAL_DESCARTAVEL':'1'})
            with self.assertRaisesRegex(RuntimeError,'loopback'):
                fx.main([],env={'LUPA_T1_MODO_REAL_DESCARTAVEL':'1',
                                'LUPA_T1_MYSQL_PASSWORD':'fixture','LUPA_T1_MYSQL_HOST':'example.invalid'})
    def test_modo_parser_sha_e_dois_schemas(self):
        import hashlib, provar_t1_modo_real as fx
        fx.verificar_texto()
        self.assertEqual(hashlib.sha256((ROOT/'tools/doerj_contratacoes.py').read_bytes()).hexdigest(),
                         fx.rev.CANDIDATO)
        self.assertEqual(fx.GUARD_SHA,fx.rev.CANDIDATO)
        for modo in ('minimo','migracoes'):
            s=' '.join(fx.fx.ddls(modo))
            for campo in ('contratacao_instrumento','contratacao_empresa','cnpj_divergente'):
                self.assertIn(campo,s)

    def test_insert_and_update_exact_diagnostic_order(self):
        c=Cur()
        for passos in ([('inserir',{'ordem':1})],[('atualizar',{'fim':None},(1,))]):
            t._aplicar_derivados(c,'contratacao_instrumento','ficticio',passos)
        self.assertEqual(len(c.log),4)
        self.assertTrue(c.log[0].startswith('INSERT'))
        self.assertTrue(c.log[2].startswith('UPDATE'))
        self.assertEqual(c.log[1::2],['SHOW COUNT(*) WARNINGS']*2)
    def test_bad_rowcounts(self):
        for count in (0,2,-1,None):
            with self.subTest(count=count):
                c=Cur(count)
                with self.assertRaisesRegex(RuntimeError,'linhas afetadas'):
                    t._aplicar_derivados(c,'contratacao_instrumento','ficticio',[('atualizar',{'fim':None},(1,))])
                self.assertEqual(len(c.log),1)
    def test_bad_diagnostics(self):
        for diag in (((1,),),(),((None,),),((False,),),(('0',),),((0,0),),((0,),(0,))):
            with self.subTest(diag=diag):
                c=Cur(diagnostics=diag)
                with self.assertRaisesRegex(RuntimeError,'aviso SQL'):
                    t._aplicar_derivados(c,'contratacao_instrumento','ficticio',[('atualizar',{'fim':None},(1,))])
                self.assertEqual(c.log[-1],'SHOW COUNT(*) WARNINGS')
    def test_whole_lot_rollback_after_first_dml(self):
        for modo in ('rowcount','warning','diagnostic-error'):
            class C(CursorFalso):
                def execute(self,sql,params=()):
                    if sql=='SHOW COUNT(*) WARNINGS' and len(self.con.pendentes)>=2 and modo=='diagnostic-error':
                        raise RuntimeError('diagnostics unavailable')
                    super().execute(sql,params)
                    if len(self.con.pendentes)>=2:
                        if sql.startswith('INSERT') and modo=='rowcount': self.rowcount=0
                        if sql=='SHOW COUNT(*) WARNINGS' and modo=='warning': self._linhas=[(1,)]
            class Con(ConexaoFalsa):
                def cursor(self):return C(self)
            con=Con({'FICT-A':ato_base(),'FICT-B':ato_base()})
            with self.subTest(modo=modo), self.assertRaises(RuntimeError):
                t.processar(con,ato_base()['data_pub'],True,ato_base()['data_pub'])
            self.assertEqual((con.commits,con.rollbacks),(0,1))
            self.assertFalse(con.pendentes)
            self.assertTrue(all(not rows for rows in con.derivados.values()))
            self.assertGreaterEqual(len(con.inserts()),2)
    def test_clean_and_replay_dry(self):
        c=ConexaoFalsa({'FICT-A':ato_base()})
        dt=ato_base()['data_pub']
        r=t.processar(c,dt,True,dt)
        self.assertGreater(r['linhas_gravadas'],0)
        self.assertEqual((c.commits,c.rollbacks),(1,0))
        self.assertEqual(sum(s=='SHOW COUNT(*) WARNINGS' for s,_ in c.sql),r['linhas_gravadas'])
        c.sql.clear()
        t.processar(c,dt,False,dt)
        self.assertFalse(any(s.startswith(('INSERT','UPDATE','SHOW')) for s,_ in c.sql))

if __name__=='__main__':unittest.main()
