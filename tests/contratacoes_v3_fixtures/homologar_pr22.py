"""Prova exclusiva SQLite InMemory com adaptador SQL: nunca é prova MySQL."""
from __future__ import annotations
from datetime import date
from decimal import Decimal
import sqlite3, re, hashlib, json, unittest, sys, importlib.util
from pathlib import Path
RAIZ=Path(__file__).resolve().parents[2]
sys.path.insert(0,str(RAIZ))
def carregar_fixture(nome,arquivo,sha_esperado):
    caminho=Path(__file__).with_name(arquivo)
    if hashlib.sha256(caminho.read_bytes()).hexdigest()!=sha_esperado:
        raise AssertionError('fixture versionada alterada')
    spec=importlib.util.spec_from_file_location('tools.'+nome,caminho)
    m=importlib.util.module_from_spec(spec)
    spec.loader.exec_module(m)
    return m
antigo=carregar_fixture('baseline_pre_pr22','baseline_pre_pr22.py','91414ea4bdf66bd7f916f327ef2d467767fc1d28dedee9a7b18ec607bf7054cd')
novo=carregar_fixture('baseline_pr22','baseline_pr22.py','0dc565917047c042461574e8eb739529e7d283b190dfbf840e06d440026afcc9')
# Inibe qualquer conexão externa; apenas processar/reprocessar com adaptador local.
def proibido(*a,**k): raise AssertionError('conexao ao banco externo proibida')
novo.ligar=antigo.ligar=proibido
D=date(2046,12,14); FORA=date(2046,12,13)
TABELAS=('contratacao_instrumento','licitacao_publicacao','contratacao_empresa')
TEXTOS={
 'A-SIGLA':'INSTRUMENTO: Contrato ABC/XYZ Nº 026/2042. PARTES: Secretaria e Empresa Modelo. OBJETO: consultoria. VALOR: R$ 100,00.',
 'A-LEGADO':'INSTRUMENTO: Contrato nº 026/2042. PROCESSO Nº SEI E-97/001.123/42.',
 'A-RETIF':'RETIFICAÇÃO D.O. 02/02/2043 Onde se lê: INSTRUMENTO: II Termo Aditivo ao Contrato nº 026/2042 Leia-se: INSTRUMENTO: 9º Termo Aditivo ao Contrato nº 026/2042',
 'A-ORDEM':'INSTRUMENTO: Contrato nº 026/2042. PRAZO: 60 meses contados a partir da ordem de serviço. DATA DE ASSINATURA: 01/02/2042.',
 'A-FIM':'INSTRUMENTO: 10º Termo Aditivo ao Contrato ABC/XYZ Nº 026/2042. PRAZO: Prorrogação por 6 meses, com término previsto para 30/06/2047. DATA DA ASSINATURA: 10/12/2046.',
 'A-SEMV':'INSTRUMENTO: 14º Termo de Apostilamento ao Contrato ABC/XYZ nº 026/2042. OBJETO: atualização de reajuste. VALOR: Sem Valor.',
 'A-CONTROLE':'INSTRUMENTO: Contrato nº 55/2042. PRAZO: de 01/02/2042 a 31/01/2043. VALOR: R$ 300,00.',
 'A-LIC':'AVISO DE LICITAÇÃO. Pregão eletrônico nº 123/2042. OBJETO: Serviço fictício.',
}
class Adaptador:
    def __init__(self):
        self.db=sqlite3.connect(':memory:',detect_types=sqlite3.PARSE_DECLTYPES)
        self.db.execute('PRAGMA foreign_keys=ON')
        self.commits=self.rollbacks=self.dml=0; self.falhar=None; self.sql=[]
        self.db.executescript("""
CREATE TABLE atos(id TEXT PRIMARY KEY,data_pub DATE NOT NULL,cabecalho TEXT,rotulo TEXT,processo TEXT,entidade_sistema TEXT);
CREATE TABLE ato_corpo(ato_id TEXT PRIMARY KEY REFERENCES atos(id),texto TEXT);
CREATE TABLE ato_natureza(ato_id TEXT REFERENCES atos(id),natureza TEXT);
CREATE TABLE contratacao_instrumento(id INTEGER PRIMARY KEY AUTOINCREMENT,ato_id TEXT NOT NULL REFERENCES atos(id),ordem INTEGER NOT NULL,tipo TEXT NOT NULL,numero TEXT,instrumento TEXT NOT NULL,partes TEXT,objeto TEXT,valor TEXT,processo TEXT,assinatura DATE,inicio DATE,fim DATE,como TEXT NOT NULL,rescisao INTEGER NOT NULL,quantidade INTEGER,unidade TEXT,valor_num TEXT,UNIQUE(ato_id,ordem));
CREATE TABLE licitacao_publicacao(ato_id TEXT PRIMARY KEY REFERENCES atos(id),fase TEXT NOT NULL,modalidade TEXT,numero TEXT,processo TEXT,objeto TEXT,trecho TEXT NOT NULL,quantidade INTEGER,unidade TEXT,valor TEXT);
CREATE TABLE contratacao_empresa(id INTEGER PRIMARY KEY AUTOINCREMENT,ato_id TEXT REFERENCES atos(id),fonte TEXT,ordem INTEGER,papel TEXT,nome TEXT,nome_normalizado TEXT,cnpj TEXT,origem_cnpj TEXT,UNIQUE(ato_id,fonte,ordem));
""")
    def cursor(self): return Cursor(self)
    def commit(self): self.db.commit(); self.commits+=1
    def rollback(self): self.db.rollback(); self.rollbacks+=1
    def close(self): self.db.close()
class Cursor:
    def __init__(self,a): self.a=a; self.c=a.db.cursor()
    def __enter__(self): return self
    def __exit__(self,*a): self.c.close()
    def execute(self,sql,params=()):
        self.a.sql.append(sql)
        if sql=='SHOW COUNT(*) WARNINGS':
            # SQLite não tem diagnóstico MySQL; emula somente o caminho limpo.
            return self.c.execute('SELECT 0')
        # Only exact MySQL DELETE JOIN shape from versioned extractor.
        m=re.fullmatch(r'DELETE d FROM (\w+) d JOIN atos a ON a.id=d.ato_id WHERE a.data_pub BETWEEN %s AND %s',sql)
        if m:
            assert m.group(1) in TABELAS
            sql=f'DELETE FROM {m.group(1)} WHERE ato_id IN (SELECT id FROM atos WHERE data_pub BETWEEN ? AND ?)'
        else:
            if not sql.startswith(('SELECT ','INSERT INTO ','UPDATE contratacao_instrumento ')):
                raise AssertionError('SQL nao autorizado no adaptador')
            sql=sql.replace('%s','?').replace('%%','%')
        if sql.startswith(('INSERT','DELETE','UPDATE')):
            self.a.dml+=1
            if self.a.falhar==self.a.dml: raise RuntimeError('falha sintética')
        return self.c.execute(sql,tuple(str(x) if isinstance(x,Decimal) else x for x in params))
    @property
    def rowcount(self): return self.c.rowcount
    def fetchall(self): return self.c.fetchall()
def fonte(a,id,t,pub=D):
    a.db.execute('INSERT INTO atos VALUES (?,?,?,?,?,?)',(id,pub,'','','SEI-999999/000001/2042',None))
    if t is not None:
        a.db.execute('INSERT INTO ato_corpo VALUES (?,?)',(id,t))
    a.db.execute('INSERT INTO ato_natureza VALUES (?,?)',(id,'contratos'))
def snap(a,physical=False):
    result={}
    for t in TABELAS:
        cols=[x[1] for x in a.db.execute('PRAGMA table_info('+t+')')]
        if not physical and 'id' in cols: cols.remove('id')
        order='ato_id'+(',ordem' if 'ordem' in cols else '')+(',fonte' if 'fonte' in cols else '')
        result[t]=a.db.execute('SELECT '+','.join(cols)+' FROM '+t+' ORDER BY '+order).fetchall()
    return result
def sha(x): return hashlib.sha256(json.dumps(x,default=str,sort_keys=True).encode()).hexdigest()
def rows(a,id):
    q=a.db.execute('SELECT ordem,numero,processo,valor,inicio,fim,como FROM contratacao_instrumento WHERE ato_id=? ORDER BY ordem',(id,))
    return q.fetchall()
def prep():
    a=Adaptador()
    for k,v in TEXTOS.items(): fonte(a,k,v)
    fonte(a,'A-FORA',TEXTOS['A-CONTROLE'],FORA)
    a.db.commit()
    antigo.processar(a,FORA,True,D)
    return a
class Prova(unittest.TestCase):
    def setUp(self):
        self.a=prep(); self.addCleanup(self.a.close)
    def apply(self): return novo.processar(self.a,D,True,D)
    def test_01_comparacao(self):
        a=self.a
        base=snap(a); before={k:rows(a,k) for k in TEXTOS}
        self.assertEqual(len(before['A-RETIF']),2)
        self.assertIsNone(before['A-SIGLA'][0][1])
        self.assertIsNotNone(before['A-ORDEM'][0][5])
        totals=self.apply()
        after={k:rows(a,k) for k in TEXTOS}
        self.assertEqual(after['A-SIGLA'][0][1],'26/2042')
        self.assertEqual(after['A-LEGADO'][0][2],'SEI E-97/001.123/42')
        self.assertEqual(after['A-RETIF'],[])
        self.assertEqual(after['A-ORDEM'][0][4:6],(None,None))
        self.assertEqual(after['A-FIM'][0][4:6],(None,date(2047,6,30)))
        self.assertEqual(after['A-SEMV'][0][3],'Sem Valor')
        self.assertEqual(after['A-CONTROLE'],before['A-CONTROLE'])
        self.assertEqual(snap(a)['licitacao_publicacao'],base['licitacao_publicacao'])
        self.assertEqual(snap(a)['contratacao_empresa'],base['contratacao_empresa'])
        self.assertEqual(len(snap(a)['contratacao_instrumento']),len(base['contratacao_instrumento'])-2)
        print('comparacao atos janela=',totals['materias'],'instrumentos base/candidato',len(base['contratacao_instrumento']),len(snap(a)['contratacao_instrumento']),'licitacoes',len(base['licitacao_publicacao']),'empresas',len(base['contratacao_empresa']))
    def test_02_dry_run(self):
        a=self.a; b=snap(a,True); commits,dml=a.commits,a.dml
        t=novo.processar(a,D,False,D)
        self.assertGreater(t['materias'],0); self.assertEqual((a.commits,a.dml),(commits,dml)); self.assertEqual(b,snap(a,True))
    def test_03_idempotencia_semantica(self):
        a=self.a; self.apply(); b=snap(a); p=snap(a,True); self.apply()
        self.assertEqual(b,snap(a)); self.assertNotEqual(p,snap(a,True)) # surrogate IDs are rebuilt
    def test_04_rollback_injetado(self):
        a=self.a; b=snap(a,True); a.falhar=a.dml+4
        with self.assertRaises(RuntimeError): self.apply()
        self.assertEqual(b,snap(a,True)); self.assertEqual(a.rollbacks,1)
    def test_05_restore_descartavel(self):
        a=self.a; b=snap(a,True)
        backup=sqlite3.connect(':memory:'); self.addCleanup(backup.close); a.db.backup(backup)
        self.apply(); self.assertNotEqual(b,snap(a,True))
        backup.backup(a.db); self.assertEqual(b,snap(a,True))
    def test_06_preserva_fora(self):
        a=self.a; b=rows(a,'A-FORA'); self.apply(); self.assertEqual(b,rows(a,'A-FORA'))
    def test_07_preexistente_manual_perdido(self):
        a=self.a
        a.db.execute("UPDATE contratacao_empresa SET cnpj='00000000000000',origem_cnpj='manual' WHERE ato_id='A-SIGLA'")
        a.db.commit()
        self.assertEqual(a.db.execute("SELECT origem_cnpj FROM contratacao_empresa WHERE ato_id='A-SIGLA'").fetchone(),('manual',))
        self.apply()
        self.assertEqual(a.db.execute("SELECT origem_cnpj FROM contratacao_empresa WHERE ato_id='A-SIGLA'").fetchone(),(None,))
    def test_08_perda_ato_sem_corpo(self):
        a=self.a; a.db.execute("DELETE FROM ato_corpo WHERE ato_id='A-CONTROLE'"); a.db.commit()
        self.assertTrue(rows(a,'A-CONTROLE')); self.apply(); self.assertFalse(rows(a,'A-CONTROLE'))
    def test_09_retificacao_valor_nao_resolvida(self):
        t='RETIFICAÇÃO D.O. 02/02/2043 Onde se lê: INSTRUMENTO: Contrato nº 026/2042. VALOR: R$ 100,00. Leia-se: INSTRUMENTO: Contrato nº 026/2042. VALOR: R$ 200,00.'
        self.assertEqual(len(antigo.instrumentos(t,D)),2)
        self.assertEqual(len(novo.instrumentos(t,D)),2)
    def test_10_reprocessar_data_existente_preservada(self):
        a=self.a; self.apply(); b=rows(a,'A-CONTROLE')
        novo.reprocessar(a,True)
        self.assertEqual(rows(a,'A-CONTROLE'),b)
    def test_11_reprocessar_inicio_preexistente_perdido(self):
        a=self.a
        a.db.execute("UPDATE contratacao_instrumento SET inicio=?,fim=NULL WHERE ato_id='A-FIM'",(date(2046,12,1),)); a.db.commit()
        n=novo.reprocessar(a,True); self.assertGreater(n['atualizadas'],0)
        self.assertEqual(rows(a,'A-FIM')[0][4:6],(None,date(2047,6,30)))
    def test_12_reprocessar_titulo_divergente_aceita_ordem(self):
        a=self.a; a.db.execute("UPDATE contratacao_instrumento SET instrumento='Contrato FICTICIO DESATUALIZADO',fim=NULL WHERE ato_id='A-FIM'"); a.db.commit()
        novo.reprocessar(a,True); self.assertEqual(rows(a,'A-FIM')[0][5],date(2047,6,30))
    def test_13_recarregar_empresas_preserva_outros(self):
        a=self.a; self.apply(); b=snap(a,True)
        novo.processar(a,D,True,D,True)
        self.assertEqual(b['contratacao_instrumento'],snap(a,True)['contratacao_instrumento'])
        self.assertEqual(b['licitacao_publicacao'],snap(a,True)['licitacao_publicacao'])
    def test_14_reprocessar_dry_run(self):
        a=self.a; b=snap(a,True); writes=a.dml
        novo.reprocessar(a,False); self.assertEqual(b,snap(a,True)); self.assertEqual(writes,a.dml)
if __name__=='__main__': unittest.main(verbosity=2)
