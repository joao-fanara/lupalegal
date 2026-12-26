"""Testes de contrato do adaptador SQL, sem pymysql e sem DB."""
import hashlib,sys,unittest
from pathlib import Path
from unittest.mock import patch
import reversao_t1_cas as rev
from test_reversao_t1_cas import casos,D
ROOT=Path(__file__).resolve().parents[2]
sys.path.insert(0,str(ROOT/'tests/contratacoes_v3_fixtures'))
import provar_reversao_t1_percona57 as fx


class CursorFake:
    def __init__(self,c):
        self.c=c;self.description=None;self.r=();self.rowcount=0
    def __enter__(self): return self
    def __exit__(self,*a): return False
    def execute(self,s,p=()):
        self.c.sql.append((s,tuple(p)))
        self.r=self.c.respostas.get(s,())
        self.description=bool(s.startswith('SELECT'))
        self.rowcount=self.c.rowcount
    def fetchall(self):return self.r


class ConnFake:
    def __init__(self,respostas=None):
        self.respostas=respostas or {};self.sql=[];self.rowcount=1
        self.commits=0;self.rollbacks=0
    def cursor(self):return CursorFake(self)
    def commit(self):self.commits+=1
    def rollback(self):self.rollbacks+=1


class ContratoFixture(unittest.TestCase):
    def test_no_optin_sem_conexao(self):
        with patch.object(fx.t1,'abrir',side_effect=AssertionError('conexão proibida')):
            self.assertEqual(fx.main([],env={}),2)
            with self.assertRaises(RuntimeError):
                fx.main([],env={'LUPA_REVERSAO_PERCONA_DESCARTAVEL':'1'})
            with self.assertRaises(RuntimeError):
                fx.main([],env={'LUPA_REVERSAO_PERCONA_DESCARTAVEL':'1','LUPA_T1_MYSQL_PASSWORD':'fixture',
                                'LUPA_T1_MYSQL_HOST':'example.invalid'})
    def test_script_sha_exato_e_fixture_origem(self):
        self.assertEqual(hashlib.sha256((ROOT/'tools/doerj_contratacoes.py').read_bytes()).hexdigest(),rev.CANDIDATO)
        self.assertEqual(hashlib.sha256((ROOT/'tests/contratacoes_v3_fixtures/provar_t1_concorrencia_percona57.py').read_bytes()).hexdigest(),
                         '8e2d93dfea68c82ef07bd787cbf56f5633839999175e90a165992386e74b9eff')
        self.assertNotIn('pymysql',fx.__dict__)
    def test_texto_seed_gera_vigencia_e_empresa(self):
        ins=fx.candidato.instrumentos(fx.TEXTO_A,fx.D,'',fx.t1.PROC,None)
        self.assertEqual(len(ins),1,ins)
        self.assertEqual(ins[0]['fim'].isoformat(),'2047-12-14')
        e=fx.candidato.empresa_instrumento(ins[0]); self.assertIsNotNone(e)
        self.assertEqual(e['cnpj'],'11222333000181')
        lic=fx.candidato.licitacao(fx.TEXTO_C,'AVISO DE LICITAÇÃO',fx.t1.PROC,None)
        self.assertIsNotNone(lic)
    def test_gate_cnpj_marcado_retem_e_blank_legitimo(self):
        from copy import deepcopy
        candidato=fx.candidato
        n=dict(fonte='instrumento',ordem=1,papel='contratada',nome='XYZ',nome_normalizado='xyz',cnpj='11222333000181',origem_cnpj='texto')
        blank=dict(n,cnpj=None,origem_cnpj=None,cnpj_divergente=None,razao_do_cnpj=None)
        self.assertEqual(candidato._planejar_derivados('contratacao_empresa',[blank],[n]),
                         [('atualizar',{'cnpj':'11222333000181','origem_cnpj':'texto'},('instrumento',1))])
        for nome,cnpj,origem,div,razao in fx.ESTADOS_GATE:
            antiga=dict(blank,cnpj=cnpj,origem_cnpj=origem,cnpj_divergente=div,razao_do_cnpj=razao)
            snapshot=deepcopy(antiga)
            with self.subTest(nome=nome):
                self.assertIsNone(candidato._planejar_derivados('contratacao_empresa',[antiga],[n]))
                self.assertEqual(antiga,snapshot)
                self.assertIsNone(candidato._planejar_derivados('contratacao_empresa',[antiga],[dict(n,ordem=2),n]))
    def test_ddl_dois_schemas_indices_e_curadoria(self):
        for modo in ('minimo','migracoes'):
            s='\n'.join(fx.ddls(modo))
            for item in ('ux_contratacao_ato','ux_empresa_ato','cnpj_divergente','razao_do_cnpj','ato_natureza','origem'):
                self.assertIn(item,s)
            self.assertNotIn('contratacao_selo',s)
    def test_adapter_le_imagem_tipada_e_ordem(self):
        a,b=casos(); ato=next(iter(a)); img=b[ato]
        fonte=img['fonte']; comandos=rev.sql_travas(ato)
        respostas={
            comandos[0][0]:[tuple(fonte[x] for x in ('data_pub','cabecalho','rotulo','processo','entidade_sistema'))],
            comandos[1][0]:[(fonte['texto'],)],
            comandos[2][0]:[tuple(x) for x in img['naturezas']],
        }
        for t,(s,_) in zip(rev.TABELAS,comandos[3:]):
            respostas[s]=[tuple(row[x] for x in rev.TABELAS[t][2]) for row in img['derivados'][t]]
        c=ConnFake(respostas)
        ad=fx.SQLTxn(c,'lupa_t1_'+'0'*24,fx._PERMISSAO);ad.begin()
        self.assertTrue(rev.igual(ad.lock_read(ato),img))
        self.assertEqual(c.sql[2:],comandos)
        ad.rollback();self.assertEqual(c.rollbacks,1)
    def test_adapter_cas_exato_rowcount_e_injecao(self):
        a,b=casos();op=rev.criar_plano(a,b,D)['ops'][0]
        c=ConnFake(); ad=fx.SQLTxn(c,'lupa_t1_'+'0'*24,fx._PERMISSAO)
        self.assertEqual(ad.cas(op),1); self.assertEqual(c.sql[-1],rev.sql_cas(op))
        c.rowcount=0;self.assertEqual(ad.cas(op),0)
        c2=ConnFake();ad2=fx.SQLTxn(c2,'lupa_t1_'+'0'*24,fx._PERMISSAO,falha_na=1)
        with self.assertRaisesRegex(RuntimeError,'fictícia'):ad2.cas(op)
        self.assertEqual(c2.sql,[])
    def test_recusa_permissao_e_api_publica(self):
        c=ConnFake()
        with self.assertRaises(rev.Recusa):fx.SQLTxn(c,'lupa_t1_'+'0'*24,object())
        ad=fx.SQLTxn(c,'lupa_t1_'+'0'*24,fx._PERMISSAO)
        a,b=casos();p=rev.criar_plano(a,b,D)
        with self.assertRaises(rev.Recusa):rev.reverter_sintetico(ad,p,p['sha_plano'])
        self.assertEqual(c.sql,[])
    def test_sem_pai_ou_corpo_recusa(self):
        c=ConnFake()
        a=fx.SQLTxn(c,'lupa_t1_'+'0'*24,fx._PERMISSAO)
        with self.assertRaisesRegex(rev.Recusa,'ausente'):a.lock_read(fx.A)

if __name__=='__main__':unittest.main()
