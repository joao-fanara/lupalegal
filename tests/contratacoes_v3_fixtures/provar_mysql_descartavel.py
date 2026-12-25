"""Candidata NÃO executada: prova MySQL 8.4 em CI hosted descartável.
Não execute em notebook, servidor, runner self-hosted ou produção.
"""
from __future__ import annotations
import os,re,secrets,sys,argparse
from datetime import date
from decimal import Decimal
from homologar_pr22 import TEXTOS,D,FORA,TABELAS,novo,antigo,sha
from tools import doerj_contratacoes as seguro

def permitido():
    return (os.environ.get('GITHUB_ACTIONS')=='true'
            and os.environ.get('RUNNER_ENVIRONMENT')=='github-hosted'
            and os.environ.get('LUPA_PR22_MYSQL_CI')=='1')
def nome_seguro(n):
    if not re.fullmatch(r'lupa_pr22_[0-9a-f]{24}',n): raise RuntimeError('schema não descartável')
    return n
# DDL mínima para os campos efetivamente utilizados pelo código. Nenhuma migration real.
DDL=[
"""CREATE TABLE atos(id VARCHAR(191) PRIMARY KEY,data_pub DATE NOT NULL,cabecalho TEXT,rotulo TEXT,processo TEXT,entidade_sistema TEXT) ENGINE=InnoDB""",
"""CREATE TABLE ato_corpo(ato_id VARCHAR(191) PRIMARY KEY,texto LONGTEXT,FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE ato_natureza(ato_id VARCHAR(191),natureza VARCHAR(30),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE contratacao_instrumento(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,ato_id VARCHAR(191) NOT NULL,ordem SMALLINT UNSIGNED NOT NULL,tipo VARCHAR(20) NOT NULL,numero VARCHAR(60),instrumento VARCHAR(300) NOT NULL,partes VARCHAR(500),objeto VARCHAR(700),valor VARCHAR(160),processo VARCHAR(100),assinatura DATE,inicio DATE,fim DATE,como VARCHAR(60) NOT NULL,rescisao TINYINT(1) NOT NULL,quantidade INT,unidade VARCHAR(30),valor_num DECIMAL(20,2),UNIQUE(ato_id,ordem),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE licitacao_publicacao(ato_id VARCHAR(191) PRIMARY KEY,fase VARCHAR(30) NOT NULL,modalidade VARCHAR(30),numero VARCHAR(60),processo VARCHAR(100),objeto VARCHAR(700),trecho VARCHAR(1000) NOT NULL,quantidade INT,unidade VARCHAR(30),valor DECIMAL(20,2),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE contratacao_empresa(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,ato_id VARCHAR(191) NOT NULL,fonte VARCHAR(12) NOT NULL,ordem SMALLINT UNSIGNED NOT NULL,papel VARCHAR(20) NOT NULL,nome VARCHAR(300) NOT NULL,nome_normalizado VARCHAR(300) NOT NULL,cnpj CHAR(14),origem_cnpj VARCHAR(10),UNIQUE(ato_id,fonte,ordem),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB"""
]
def exec_(c,s,p=()):
    with c.cursor() as cur:
        cur.execute(s,p)
        return cur.fetchall() if cur.description else ()
def seed(c):
    for k,v in list(TEXTOS.items())+[('A-FORA',TEXTOS['A-CONTROLE'])]:
        exec_(c,'INSERT INTO atos (id,data_pub,cabecalho,rotulo,processo,entidade_sistema) VALUES (%s,%s,%s,%s,%s,%s)',(k,FORA if k=='A-FORA' else D,'','','SEI-999999/000001/2042',None))
        exec_(c,'INSERT INTO ato_corpo (ato_id,texto) VALUES (%s,%s)',(k,v))
        exec_(c,'INSERT INTO ato_natureza (ato_id,natureza) VALUES (%s,%s)',(k,'contratos'))
    c.commit()
def snapshot(c,physical=True):
    out={}
    for t in TABELAS:
        cols=[r[0] for r in exec_(c,'SHOW COLUMNS FROM '+t)]
        if not physical and 'id' in cols: cols.remove('id')
        order='ato_id'+(',ordem' if 'ordem' in cols else '')+(',fonte' if 'fonte' in cols else '')
        out[t]=(cols,exec_(c,'SELECT '+','.join(cols)+' FROM '+t+' ORDER BY '+order))
    return out
def restore(c,b):
    # InnoDB DML only; no TRUNCATE, DDL or implicit commit during restoration.
    try:
        for t in TABELAS:
            exec_(c,'DELETE FROM '+t)
            cols,rr=b[t]
            if rr:
                with c.cursor() as q:
                    q.executemany('INSERT INTO '+t+' ('+','.join(cols)+') VALUES ('+','.join(['%s']*len(cols))+')',rr)
        c.commit()
    except Exception:
        c.rollback(); raise
class Falha:
    def __init__(self,c): self.c=c
    def cursor(self): return CursorFalha(self.c.cursor())
    def commit(self): return self.c.commit()
    def rollback(self): return self.c.rollback()
class CursorFalha:
    def __init__(self,q): self.q=q
    def __enter__(self): self.q.__enter__(); return self
    def __exit__(self,*a): return self.q.__exit__(*a)
    def execute(self,s,p=()):
        if s.startswith('INSERT INTO'): raise RuntimeError('falha CI fictícia após deletes')
        return self.q.execute(s,p)
    def fetchall(self): return self.q.fetchall()

class Mutador:
    """CI futuro: segundo escritor real entre SELECT e CAS; nunca executado aqui."""
    def __init__(self,c,outro,sql,params):
        self.c,self.outro,self.sql,self.params=c,outro,sql,params
        self.injetado=False
    def cursor(self): return CursorMutador(self.c.cursor(),self)
    def commit(self): return self.c.commit()
    def rollback(self): return self.c.rollback()

class CursorMutador:
    def __init__(self,q,a): self.q,self.a=q,a
    def __enter__(self): self.q.__enter__(); return self
    def __exit__(self,*a): return self.q.__exit__(*a)
    def execute(self,s,p=()):
        if s.startswith('UPDATE contratacao_instrumento SET inicio=') and not self.a.injetado:
            exec_(self.a.outro,self.a.sql,self.a.params)
            self.a.outro.commit()
            self.a.injetado=True
        return self.q.execute(s,p)
    def fetchall(self): return self.q.fetchall()
    @property
    def rowcount(self): return self.q.rowcount

def provar_cas_concorrente(c,outro):
    # Cada iteração restaura fonte/identidade sintética. Segundo escritor altera
    # após o SELECT de backfill, antes do UPDATE; confirmar recusa em MySQL real.
    mudancas=[
      ("UPDATE atos SET processo=%s WHERE id='A-FIM'",('SEI-999999/000002/2042',)),
      ("UPDATE atos SET entidade_sistema=%s WHERE id='A-FIM'",('FICTICIO alterado',)),
      ("UPDATE atos SET data_pub=%s WHERE id='A-FIM'",(date(2046,12,15),)),
      ("UPDATE contratacao_instrumento SET numero=%s WHERE ato_id='A-FIM'",('99/2042',)),
      ("UPDATE atos SET cabecalho=%s WHERE id='A-FIM'",('FICTICIO alterado',)),
      ("UPDATE atos SET rotulo=%s WHERE id='A-FIM'",('FICTICIO alterado',)),
      ("UPDATE contratacao_instrumento SET tipo=%s WHERE ato_id='A-FIM'",('ata',)),
    ]
    for sql,p in mudancas:
        exec_(c,"UPDATE atos SET processo=%s,entidade_sistema=NULL,data_pub=%s,cabecalho='',rotulo='' WHERE id='A-FIM'",('SEI-999999/000001/2042',D))
        exec_(c,"UPDATE ato_corpo SET texto=%s WHERE ato_id='A-FIM'",(TEXTOS['A-FIM']+' PROCESSO Nº SEI-999999/000001/2042.',))
        exec_(c,"UPDATE contratacao_instrumento SET numero=NULL,tipo='contrato',inicio=NULL,fim=NULL WHERE ato_id='A-FIM'")
        c.commit(); outro.commit()
        m=Mutador(c,outro,sql,p)
        t=seguro.reprocessar(m,True)
        assert m.injetado and t['cas_divergente']==1
        assert exec_(c,"SELECT fim FROM contratacao_instrumento WHERE ato_id='A-FIM'")==((None,),)
        c.commit()
    print('CAS MySQL concorrente: 7 mutações rejeitadas')

def main():
    if not permitido():
        print('RECUSADO: somente CI hosted MySQL descartável, opt-in explícito'); return 2
    parser=argparse.ArgumentParser()
    parser.add_argument('--schema',choices=('minimo','migracoes'),required=True)
    mode=parser.parse_args().schema
    from schema_migracoes import ddl_selecionado
    ddls=DDL if mode=='minimo' else ddl_selecionado()
    import pymysql
    n=nome_seguro('lupa_pr22_'+secrets.token_hex(12))
    args=dict(host='127.0.0.1',port=3306,user='root',password='',charset='utf8mb4',autocommit=False,
              connect_timeout=3,read_timeout=5,write_timeout=5)
    a=pymysql.connect(**args); c=None; criado=False
    try:
        versao=exec_(a,'SELECT VERSION()')[0][0]
        if not versao.startswith('8.4.'): raise RuntimeError('MySQL 8.4 requerido')
        exec_(a,'CREATE DATABASE '+nome_seguro(n)+' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
        criado=True
        c=pymysql.connect(**args,database=nome_seguro(n))
        if exec_(c,'SELECT DATABASE()')[0][0]!=n: raise RuntimeError('schema divergente')
        for ddl in ddls: exec_(c,ddl)
        print('Schema',mode,'DDL',len(ddls),'somente base descartável')
        seed(c)
        antigo.processar(c,FORA,True,D)
        base=snapshot(c)
        # Rollback after deletes (real MySQL). Surrogate auto_increment counter not part of row snapshot.
        try: novo.processar(Falha(c),D,True,D)
        except RuntimeError: pass
        else: raise AssertionError('falha não injetada')
        assert snapshot(c)==base
        novo.processar(c,D,False,D); assert snapshot(c)==base
        novo.processar(c,D,True,D)
        cand=snapshot(c); assert len(base['contratacao_instrumento'][1])-len(cand['contratacao_instrumento'][1])==2
        semantic=snapshot(c,False)
        novo.processar(c,D,True,D); assert snapshot(c,False)==semantic and snapshot(c)!=cand
        restore(c,base); assert snapshot(c)==base
        # Demonstrate known loss (do not claim safety): manual enrichment, missing source.
        exec_(c,"UPDATE contratacao_empresa SET cnpj='00000000000000',origem_cnpj='manual' WHERE ato_id='A-SIGLA'")
        exec_(c,"DELETE FROM ato_corpo WHERE ato_id='A-CONTROLE'"); c.commit()
        novo.processar(c,D,True,D)
        assert exec_(c,"SELECT origem_cnpj FROM contratacao_empresa WHERE ato_id='A-SIGLA'")==((None,),)
        assert not exec_(c,"SELECT id FROM contratacao_instrumento WHERE ato_id='A-CONTROLE'")
        # Candidata conservadora: reconstituir fixture anterior sem DDL e sem tocar outra base.
        exec_(c,'INSERT INTO ato_corpo (ato_id,texto) VALUES (%s,%s)',('A-CONTROLE',TEXTOS['A-CONTROLE'])); c.commit()
        restore(c,base)
        exec_(c,"UPDATE contratacao_empresa SET cnpj='00000000000000',origem_cnpj='manual' WHERE ato_id='A-SIGLA'")
        exec_(c,"DELETE FROM ato_corpo WHERE ato_id='A-CONTROLE'"); c.commit()
        guard_base=snapshot(c)
        g=seguro.processar(c,D,False,D); assert snapshot(c)==guard_base and g['atos_sem_corpo_retidos']==1
        g=seguro.processar(c,D,True,D); assert g['atos_sem_corpo_retidos']==1
        assert exec_(c,"SELECT origem_cnpj FROM contratacao_empresa WHERE ato_id='A-SIGLA'")==(('manual',),)
        assert exec_(c,"SELECT id FROM contratacao_instrumento WHERE ato_id='A-CONTROLE'")
        guard_after=snapshot(c)
        g=seguro.processar(c,D,True,D); assert snapshot(c)==guard_after and g['linhas_gravadas']==0
        assert len(guard_after['contratacao_instrumento'][1])==len(guard_base['contratacao_instrumento'][1])
        exec_(c,"UPDATE contratacao_instrumento SET inicio=%s,fim=NULL WHERE ato_id='A-FIM'",(date(2046,12,1),)); c.commit()
        seguro.reprocessar(c,True)
        assert exec_(c,"SELECT fim FROM contratacao_instrumento WHERE ato_id='A-FIM'")==((None,),)
        exec_(c,"UPDATE ato_corpo SET texto=CONCAT(texto,%s) WHERE ato_id='A-FIM'",(' PROCESSO Nº SEI-999999/000002/2042.',)); c.commit()
        seguro.reprocessar(c,True)
        assert exec_(c,"SELECT fim FROM contratacao_instrumento WHERE ato_id='A-FIM'")==((None,),)
        exec_(c,"UPDATE ato_corpo SET texto=%s WHERE ato_id='A-FIM'",(TEXTOS['A-FIM']+' PROCESSO Nº SEI-999999/000001/2042.',)); c.commit()
        seguro.reprocessar(c,True)
        assert exec_(c,"SELECT inicio,fim FROM contratacao_instrumento WHERE ato_id='A-FIM'")==((date(2046,12,1),date(2047,6,30)),)
        # Numeric material must abstain, not overwrite historical values.
        exec_(c,"UPDATE contratacao_instrumento SET quantidade=20,valor_num=999.00 WHERE ato_id='A-SIGLA'"); c.commit()
        seguro.processar(c,D,True,D)
        assert exec_(c,"SELECT quantidade,valor_num FROM contratacao_instrumento WHERE ato_id='A-SIGLA'")[0]==(20,Decimal('999.00'))
        restore(c,guard_base); assert snapshot(c)==guard_base
        c.commit()
        outro=pymysql.connect(**args,database=nome_seguro(n))
        try:
            if exec_(outro,'SELECT DATABASE()')[0][0]!=n: raise RuntimeError('schema concorrente divergente')
            provar_cas_concorrente(c,outro)
        finally: outro.close()
        print('PASS prova CI fictícia: baseline/PR22 contraprovas e candidata conservadora. NÃO LIBERA produção.')
        return 0
    finally:
        if c: c.close()
        try:
            if criado: exec_(a,'DROP DATABASE '+nome_seguro(n))
        finally: a.close()
if __name__=='__main__': sys.exit(main())
