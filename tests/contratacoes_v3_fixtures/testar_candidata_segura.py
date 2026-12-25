"""Nova proteção proposta, SQLite descartável, sem conexão real."""
import unittest,re
from datetime import date
from decimal import Decimal
from homologar_pr22 import Adaptador,Cursor,TABELAS,TEXTOS,D,FORA,antigo,novo,fonte,snap,rows
from tools import doerj_contratacoes as seguro
seguro.ligar=lambda *a,**k: (_ for _ in ()).throw(AssertionError('banco real proibido'))
class CursorSeguro(Cursor):
    @property
    def description(self): return self.c.description
    def execute(self,sql,params=()):
        # MySQL FOR UPDATE is not simulated; SQLite local single writer only.
        if sql.endswith(' FOR UPDATE'):
            self.a.sql.append(sql); sql=sql[:-len(' FOR UPDATE')]
        if sql.startswith('UPDATE contratacao_instrumento ') and getattr(self.a,'antes_cas',None) and 'BINARY' in sql:
            # Mutation injected in SAME SQLite connection, not real concurrent transaction.
            f=self.a.antes_cas; self.a.antes_cas=None; f(self.a.db)
        sql=re.sub(r'BINARY ([a-z_.]+)=BINARY %s', r'CAST(\1 AS BLOB)=CAST(%s AS BLOB)', sql, flags=re.I)
        # MySQL null-safe binary comparison emulated for single SQLite connection.
        sql=re.sub(r'BINARY ([a-z_.]+) <=> BINARY %s',r'CAST(\1 AS BLOB) IS CAST(%s AS BLOB)',sql,flags=re.I)
        if sql.startswith(('UPDATE licitacao_publicacao ','UPDATE contratacao_empresa ')):
            self.a.sql.append(sql); self.a.dml+=1
            if self.a.falhar==self.a.dml: raise RuntimeError('falha sintética')
            return self.c.execute(sql.replace('%s','?'),tuple(str(x) if isinstance(x,Decimal) else x for x in params))
        return super().execute(sql,params)
class Local(Adaptador):
    def cursor(self): return CursorSeguro(self)
def prep():
    a=Local()
    for k,v in TEXTOS.items(): fonte(a,k,v)
    fonte(a,'A-FORA',TEXTOS['A-CONTROLE'],FORA); a.db.commit()
    antigo.processar(a,FORA,True,D)
    return a
class Test(unittest.TestCase):
    def setUp(self): self.a=prep();self.addCleanup(self.a.close)
    def apply(self,**kw): return seguro.processar(self.a,D,True,D,**kw)
    def test_preserva_enriquecimento(self):
        a=self.a;a.db.execute("UPDATE contratacao_empresa SET cnpj='00000000000000',origem_cnpj='manual' WHERE ato_id='A-SIGLA'");a.db.commit()
        self.apply()
        self.assertEqual(a.db.execute("SELECT origem_cnpj,cnpj FROM contratacao_empresa WHERE ato_id='A-SIGLA'").fetchone(),('manual','00000000000000'))
        self.assertEqual(rows(a,'A-SIGLA')[0][1],'26/2042')
    def test_corpo_ausente(self):
        a=self.a;b=rows(a,'A-CONTROLE');a.db.execute("DELETE FROM ato_corpo WHERE ato_id='A-CONTROLE'");a.db.commit()
        t=self.apply();self.assertEqual(rows(a,'A-CONTROLE'),b);self.assertEqual(t['atos_sem_corpo_retidos'],1)
    def test_ids_estaveis(self):
        a=self.a
        b={t:a.db.execute('SELECT id,ato_id FROM '+t+' ORDER BY id').fetchall() for t in ('contratacao_instrumento','contratacao_empresa')}
        self.apply();self.apply()
        self.assertEqual(b,{t:a.db.execute('SELECT id,ato_id FROM '+t+' ORDER BY id').fetchall() for t in b})
    def test_retificacao_existente_retida_nova_abstida(self):
        a=self.a;b=rows(a,'A-RETIF')
        fonte(a,'A-RETIF-V','RETIFICAÇÃO D.O. 02/02/2043 Onde se lê: INSTRUMENTO: Contrato nº 026/2042. VALOR: R$ 100,00. Leia-se: INSTRUMENTO: Contrato nº 026/2042. VALOR: R$ 200,00.');a.db.commit()
        t=self.apply();self.assertEqual(rows(a,'A-RETIF'),b);self.assertEqual(rows(a,'A-RETIF-V'),[]);self.assertEqual(t['retificacoes_retidas'],2)
    def _processo_explicito(self,valor='SEI-999999/000001/2042'):
        self.a.db.execute("UPDATE ato_corpo SET texto=texto || ? WHERE ato_id='A-FIM'",(' PROCESSO Nº '+valor+'.',))
        self.a.db.commit()
    def test_reprocessar_inicio_preservado(self):
        self._processo_explicito()
        a=self.a;a.db.execute("UPDATE contratacao_instrumento SET inicio=?,fim=NULL WHERE ato_id='A-FIM'",(date(2046,12,1),));a.db.commit()
        seguro.reprocessar(a,True);self.assertEqual(rows(a,'A-FIM')[0][4:6],(date(2046,12,1),date(2047,6,30)))
    def test_reprocessar_titulo_ambiguo(self):
        a=self.a;a.db.execute("UPDATE contratacao_instrumento SET instrumento='Contrato FICTICIO DESATUALIZADO',fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        t=seguro.reprocessar(a,True);self.assertIsNone(rows(a,'A-FIM')[0][5]);self.assertGreater(t['sem_casamento'],0)
    def test_reprocessar_inicio_incompativel(self):
        self._processo_explicito()
        a=self.a;a.db.execute("UPDATE contratacao_instrumento SET inicio=?,fim=NULL WHERE ato_id='A-FIM'",(date(2048,1,1),));a.db.commit()
        t=seguro.reprocessar(a,True);self.assertGreater(t['inicio_conflitante'],0);self.assertEqual(rows(a,'A-FIM')[0][4:6],(date(2048,1,1),None))
    def test_novo_ato(self):
        a=self.a;fonte(a,'NOVO',TEXTOS['A-FIM']);a.db.commit();self.apply()
        self.assertEqual(rows(a,'NOVO')[0][1],'26/2042');self.assertEqual(rows(a,'NOVO')[0][5],date(2047,6,30))
    def test_ato_existente_conflito_retem(self):
        a=self.a;b=rows(a,'A-ORDEM');t=self.apply()
        self.assertEqual(rows(a,'A-ORDEM'),b);self.assertGreater(t['atos_retidos'],0)
    def test_dry_run(self):
        a=self.a;b=snap(a,True);w=a.dml;seguro.processar(a,D,False,D);self.assertEqual(b,snap(a,True));self.assertEqual(w,a.dml)
    def test_rollback(self):
        a=self.a;b=snap(a,True);a.falhar=a.dml+1
        with self.assertRaises(RuntimeError): self.apply()
        self.assertEqual(b,snap(a,True));self.assertEqual(a.rollbacks,1)
    def test_empresa_identidade_divergente_retem_ato(self):
        a=self.a
        a.db.execute("UPDATE contratacao_empresa SET nome_normalizado='ficticio anterior',cnpj='00000000000000',origem_cnpj='razao' WHERE ato_id='A-SIGLA'");a.db.commit()
        b=rows(a,'A-SIGLA');self.apply()
        self.assertEqual(rows(a,'A-SIGLA'),b);self.assertEqual(a.db.execute("SELECT origem_cnpj FROM contratacao_empresa WHERE ato_id='A-SIGLA'").fetchone(),('razao',))
    def test_so_empresas_preserva_outros(self):
        a=self.a;b=snap(a,True);seguro.processar(a,D,True,D,True);self.assertEqual(snap(a,True)['contratacao_instrumento'],b['contratacao_instrumento'])
    def test_material_quantidade_valor_num(self):
        a=self.a
        # Existing material numeric derivations conflict with a newly extracted explicit price.
        t='INSTRUMENTO: Contrato nº 60/2042. OBJETO: 10 vagas de curso fictício. VALOR: R$ 100,00.'
        fonte(a,'NUM',t); a.db.commit(); antigo.processar(a,D,True,D)
        a.db.execute("UPDATE contratacao_instrumento SET quantidade=20,valor_num='999.00' WHERE ato_id='NUM'")
        a.db.commit(); b=snap(a,True); t=self.apply()
        self.assertEqual(a.db.execute("SELECT quantidade,valor_num FROM contratacao_instrumento WHERE ato_id='NUM'").fetchone(),(20,'999.00'))
        self.assertGreater(t['atos_retidos'],0)
    def test_objeto_partes_rescisao_nao_sobrescreve(self):
        a=self.a
        a.db.execute("UPDATE contratacao_instrumento SET objeto='objeto anterior',partes='partes anteriores',rescisao=1 WHERE ato_id='A-SIGLA'"); a.db.commit()
        b=a.db.execute("SELECT objeto,partes,rescisao,numero FROM contratacao_instrumento WHERE ato_id='A-SIGLA'").fetchone()
        self.apply(); self.assertEqual(a.db.execute("SELECT objeto,partes,rescisao,numero FROM contratacao_instrumento WHERE ato_id='A-SIGLA'").fetchone(),b)
    def test_processo_fallback_nao_preenche_lacuna(self):
        a=self.a;a.db.execute("UPDATE contratacao_instrumento SET processo=NULL WHERE ato_id='A-SIGLA'");a.db.commit()
        self.apply();self.assertIsNone(rows(a,'A-SIGLA')[0][2])
    def test_processo_explicito_conflito_backfill(self):
        self._processo_explicito('SEI-999999/000002/2042')
        a=self.a;a.db.execute("UPDATE contratacao_instrumento SET fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        t=seguro.reprocessar(a,True);self.assertIsNone(rows(a,'A-FIM')[0][5]);self.assertGreater(t['processo_conflitante_ou_ausente'],0)
    def test_processo_ausente_sem_fallback_backfill(self):
        a=self.a;a.db.execute("UPDATE contratacao_instrumento SET fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        t=seguro.reprocessar(a,True);self.assertIsNone(rows(a,'A-FIM')[0][5]);self.assertGreater(t['processo_conflitante_ou_ausente'],0)
    def test_simulacao_cas_titulo(self):
        self._processo_explicito();a=self.a;a.db.execute("UPDATE contratacao_instrumento SET fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        a.antes_cas=lambda db: db.execute("UPDATE contratacao_instrumento SET instrumento='Contrato alterado CAS' WHERE ato_id='A-FIM'")
        t=seguro.reprocessar(a,True);self.assertIsNone(rows(a,'A-FIM')[0][5]);self.assertEqual(t['cas_divergente'],1)
    def test_simulacao_cas_processo(self):
        self._processo_explicito();a=self.a;a.db.execute("UPDATE contratacao_instrumento SET fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        a.antes_cas=lambda db: db.execute("UPDATE contratacao_instrumento SET processo='SEI-999999/000002/2042' WHERE ato_id='A-FIM'")
        t=seguro.reprocessar(a,True);self.assertIsNone(rows(a,'A-FIM')[0][5]);self.assertEqual(t['cas_divergente'],1)
    def test_simulacao_cas_corpo(self):
        self._processo_explicito();a=self.a;a.db.execute("UPDATE contratacao_instrumento SET fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        a.antes_cas=lambda db: db.execute("UPDATE ato_corpo SET texto=texto||' ALTERADO' WHERE ato_id='A-FIM'")
        t=seguro.reprocessar(a,True);self.assertIsNone(rows(a,'A-FIM')[0][5]);self.assertEqual(t['cas_divergente'],1)
    def test_cada_campo_material_individual(self):
        from decimal import Decimal
        texto='INSTRUMENTO: Contrato nº 60/2042. PARTES: Secretaria e Empresa Modelo. OBJETO: 10 vagas de curso fictício. VALOR: R$ 100,00. PROCESSO Nº SEI-999999/000001/2042. PRAZO: de 01/02/2042 a 31/01/2043. DATA DA ASSINATURA: 01/02/2042.'
        n=seguro.instrumentos(texto,D)[0]
        self.assertEqual((n['quantidade'],n['valor_num']),(10,Decimal('100.00')))
        casos={'quantidade':20,'valor_num':Decimal('999.00'),'rescisao':True,'objeto':'outro objeto','partes':'outras partes',
               'valor':'R$ 99,00','unidade':'aluno','processo':'SEI-999999/000002/2042','numero':'61/2042',
               'inicio':date(2042,1,1),'fim':date(2044,1,1),'assinatura':date(2042,1,1)}
        for campo,velho_val in casos.items():
            with self.subTest(campo=campo):
                old={**n,campo:velho_val}
                self.assertIsNone(seguro._planejar_derivados('contratacao_instrumento',[old],[n],{0:n['processo']}))
        old={**n,'valor_num':'100.000'}
        self.assertEqual(seguro._planejar_derivados('contratacao_instrumento',[old],[n],{0:n['processo']}),[])
        old={**n,'quantidade':None,'valor_num':None}
        self.assertEqual(seguro._planejar_derivados('contratacao_instrumento',[old],[n],{0:n['processo']}),[('atualizar',{'quantidade':10,'valor_num':Decimal('100.00')},(0,))])
    def test_licitacao_material_e_empresa_nome(self):
        n={'fase':'abertura','modalidade':'pregao','numero':'1/2042','processo':None,'objeto':'objeto novo','trecho':'trecho novo','quantidade':10,'unidade':'vaga','valor':Decimal('100.00')}
        for campo,v in [('objeto','antigo'),('trecho','anterior'),('quantidade',20),('valor',Decimal('999'))]:
            with self.subTest(campo=campo):
                self.assertIsNone(seguro._planejar_derivados('licitacao_publicacao',[{**n,campo:v}],[n]))
        e={'fonte':'instrumento','ordem':0,'papel':'contratada','nome':'Empresa XYZ','nome_normalizado':'empresa xyz','cnpj':None,'origem_cnpj':None}
        self.assertIsNone(seguro._planejar_derivados('contratacao_empresa',[{**e,'nome':'Empresa X Y Z'}],[e]))
    def _mutacao_meta_cas(self, sql):
        self._processo_explicito(); a=self.a
        a.db.execute("UPDATE contratacao_instrumento SET fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        a.antes_cas=lambda db: db.execute(sql)
        t=seguro.reprocessar(a,True)
        self.assertIsNone(rows(a,'A-FIM')[0][5])
        self.assertEqual(t['cas_divergente'],1)
    def test_cas_ato_processo(self):
        self._mutacao_meta_cas("UPDATE atos SET processo='SEI-999999/000002/2042' WHERE id='A-FIM'")
    def test_cas_entidade(self):
        self._mutacao_meta_cas("UPDATE atos SET entidade_sistema='SECTI FICTICIO' WHERE id='A-FIM'")
    def test_cas_data_pub(self):
        self._mutacao_meta_cas("UPDATE atos SET data_pub='2046-12-15' WHERE id='A-FIM'")
    def test_cas_numero(self):
        self._mutacao_meta_cas("UPDATE contratacao_instrumento SET numero='99/2042' WHERE ato_id='A-FIM'")
    def test_cas_cabecalho(self):
        self._mutacao_meta_cas("UPDATE atos SET cabecalho='Cabeçalho fictício alterado' WHERE id='A-FIM'")
    def test_cas_rotulo(self):
        self._mutacao_meta_cas("UPDATE atos SET rotulo='Rótulo fictício alterado' WHERE id='A-FIM'")
    def test_cas_tipo(self):
        self._mutacao_meta_cas("UPDATE contratacao_instrumento SET tipo='ata' WHERE ato_id='A-FIM'")
    def test_numero_ja_conflitante(self):
        self._processo_explicito();a=self.a
        a.db.execute("UPDATE contratacao_instrumento SET numero='99/2042',fim=NULL WHERE ato_id='A-FIM'");a.db.commit()
        t=seguro.reprocessar(a,True)
        self.assertIsNone(rows(a,'A-FIM')[0][5]);self.assertGreater(t['vinculo_conflitante'],0)
if __name__=='__main__': unittest.main(verbosity=2)
