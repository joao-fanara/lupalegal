"""Fixture complementar DESCARTÁVEL; não executada nesta revisão.
Sem conexao no import. Exige opt-in específico, loopback, Percona build exato,
schema sem dados externos; cria/apaga somente schema fictício próprio.
"""
from __future__ import annotations
import argparse, hashlib, os, secrets, sys, unicodedata
from unittest import mock
from datetime import date
from pathlib import Path
import provar_reversao_t1_percona57 as fx

t1, rev, candidato=fx.t1,fx.rev,fx.candidato
MODE='NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'
GUARD_SHA='2da2e8d9de1c6d2bc49856ddae168c8049c73d244f4133f40860dacf276c13b7'
A,D,I,E=fx.A,fx.D,fx.I,fx.E
TEXTO=('INSTRUMENTO: Contrato nº 11/2042. PARTES: Secretaria e Empresa Modelo. '
       'OBJETO: Café. VALOR: R$ 100,00. PRAZO: de 14/12/2046 a 29/02/2048.')

def sql(c,s,p=()):return t1.exec_(c,s,p)

def verificar_build(c):
    v,coment=sql(c,'SELECT VERSION(), @@version_comment')[0]
    normal=''.join(coment.lower().split())
    if not (v.startswith('5.7.44-48') and 'percona' in normal and 'release48' in normal and 'revision497f936a373' in normal):
        raise RuntimeError('build descartavel difere do verificado')
    print('build',v,coment,flush=True)

def sessao(c):
    sql(c,'SET SESSION sql_mode=%s',(MODE,))
    sql(c,'SET NAMES utf8mb4 COLLATE utf8mb4_general_ci')
    sql(c,'SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ')
    row=sql(c,'SELECT @@session.sql_mode, @@character_set_client, @@character_set_connection, @@character_set_results, @@collation_connection, @@session.tx_isolation, @@session.tx_read_only, @@session.foreign_key_checks, @@global.innodb_locks_unsafe_for_binlog, @@session.sql_notes')[0]
    assert row==(MODE,'utf8mb4','utf8mb4','utf8mb4','utf8mb4_general_ci','REPEATABLE-READ',0,1,0,1),row
    # PyMySQL alega affected rows, não matched rows. FOUND_ROWS é bit 1 do protocolo.
    assert c.client_flag & 2 == 0, 'CLIENT_FOUND_ROWS tornaria rowcount ambíguo'
    # leitura de variáveis pode iniciar transação; liberar antes das provas.
    c.rollback()
    print('session verified',row,flush=True)
    return c

def avisos(c):
    rows=sql(c,'SHOW COUNT(*) WARNINGS')
    assert len(rows)==1 and len(rows[0])==1 and type(rows[0][0]) is int,rows
    return rows[0][0]

def img(c,banco,ato=A):
    ad=fx.SQLTxn(c,banco,fx._PERMISSAO);ad.begin()
    try:return rev.normalizar({ato:ad.lock_read(ato)},D)
    finally:ad.rollback()

def verificar_texto():
    ins=candidato.instrumentos(TEXTO,D,'',t1.PROC,None)
    assert len(ins)==1
    assert (ins[0]['inicio'],ins[0]['fim'],ins[0]['como'],ins[0]['objeto'])==(D,date(2048,2,29),'datas explícitas','Café')
    emp=candidato.empresa_instrumento(ins[0])
    assert emp and emp['cnpj'] is None and emp['origem_cnpj'] is None

def prova(c,banco):
    verificar_texto()
    t1.inserir(c,A,11,D)
    sql(c,'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',(TEXTO,A))
    c.commit()
    candidato.processar(c,D,True,D)  # criação fictícia do estado anterior
    sql(c,"UPDATE contratacao_instrumento SET inicio=NULL,fim=NULL,como='vigência não lida' WHERE ato_id=%s",(A,))
    assert avisos(c)==0;c.commit()
    antes=img(c,banco)
    assert len(antes[A]['derivados'][I])==1 and len(antes[A]['derivados'][E])==1
    ant=antes[A]['derivados'][I][0]
    assert ant['inicio'] is None and ant['fim'] is None
    assert antes[A]['derivados'][E][0]['cnpj'] is None
    # Prova da única escrita real planejada: 3 campos da mesma linha existente.
    class Obs:
        def __init__(self): self.dml=[]
        def tenta(self,s,p):
            if s.startswith(('INSERT','UPDATE','DELETE')):
                self.dml.append((s,tuple(p)))
                # Nunca executar outra SQL aqui: o guard deve examinar diagnóstico imediatamente.
    o=Obs();g=t1.Gancho(c,depois=[o])
    r=candidato.processar(g,D,True,D)
    assert r['linhas_gravadas']==1 and r['atos_retidos']==0 and len(o.dml)==1,r
    assert o.dml[0][0].startswith('UPDATE contratacao_instrumento SET '),o.dml
    idx=g.sql.index(o.dml[0][0]);assert g.sql[idx+1]=='SHOW COUNT(*) WARNINGS',g.sql
    depois=img(c,banco);pos=depois[A]['derivados'][I][0]
    diff={k for k in pos if not rev.igual(pos[k],ant[k])}
    assert diff=={'inicio','fim','como'},diff
    assert (pos['inicio'],pos['fim'],pos['como'])==(D,date(2048,2,29),'datas explícitas')
    assert rev.igual(antes[A]['derivados'][E],depois[A]['derivados'][E])
    assert rev.igual(antes[A]['derivados'][fx.L],depois[A]['derivados'][fx.L])
    assert rev.igual(antes[A]['fonte'],depois[A]['fonte']) and rev.igual(antes[A]['naturezas'],depois[A]['naturezas'])
    assert candidato.processar(c,D,True,D)['linhas_gravadas']==0
    assert rev.igual(img(c,banco),depois)
    print('M1: vigencia civil/leap, como UTF8, 1 UPDATE, 3 campos, zero DML empresa, replay idempotente',flush=True)
    # CAS SQL primitive (não prova o SHA do plano de reversão do candidato novo).
    op={'tabela':I,'acao':'restaurar_campos','antes':ant,'depois':pos,'campos':['inicio','fim','como']}
    stmt,par=rev.sql_cas(op)
    variants=('CAFÉ','Cafe',unicodedata.normalize('NFD','Café'),'Café ')
    ordinarios=[]
    for v in variants:
        sql(c,'START TRANSACTION READ WRITE')
        sql(c,'UPDATE contratacao_instrumento SET objeto=%s WHERE ato_id=%s',(v,A))
        assert avisos(c)==0
        assert v.encode('utf8')!=pos['objeto'].encode('utf8')
        plain,exact=sql(c,'SELECT objeto=%s, BINARY objeto=BINARY %s FROM contratacao_instrumento WHERE ato_id=%s',(pos['objeto'],pos['objeto'],A))[0]
        assert exact==0
        ordinarios.append(int(plain))
        with c.cursor() as cur:
            cur.execute(stmt,par);assert cur.rowcount==0
        assert avisos(c)==0
        c.rollback();assert rev.igual(img(c,banco),depois)
        print('M2: CAS binary variant rejected; ordinary collation equivalence',int(plain),flush=True)
    assert any(ordinarios), "fixture não demonstrou sequer uma equivalência de collation"
    # Contraprovas diretas do modo permissivo; ler diagnóstico antes de outro SQL.
    for campo,valor in (('fim','2047-02-30'),('como','Á'*61)):
        sql(c,'START TRANSACTION READ WRITE')
        sql(c,'UPDATE contratacao_instrumento SET '+campo+'=%s WHERE ato_id=%s',(valor,A))
        count=avisos(c)
        assert count>0,(campo,count)
        if campo=='fim':
            persisted=sql(c,'SELECT CAST(fim AS CHAR) FROM contratacao_instrumento WHERE ato_id=%s',(A,))[0][0]
            assert persisted!=valor
        else:
            assert sql(c,'SELECT CHAR_LENGTH(como) FROM contratacao_instrumento WHERE ato_id=%s',(A,))[0][0]==60
        c.rollback();assert rev.igual(img(c,banco),depois)
        print('M3: invalid value coerced with warning; rollback',campo,count,flush=True)
        sql(c,'START TRANSACTION READ WRITE')
        try:
            with c.cursor() as cur:
                candidato._aplicar_derivados(cur,I,A,[('atualizar',{campo:valor},(pos['ordem'],))])
        except RuntimeError as e:
            assert 'aviso SQL' in str(e) or 'linhas afetadas' in str(e)
        else:raise AssertionError('guarda aceitou coerção')
        finally:c.rollback()
        assert rev.igual(img(c,banco),depois)
        print('M4: guard rejects invalid DML; rollback',campo,flush=True)
    # Prova real da recusa de rowcount=0, sem substituir o driver.
    sql(c,'START TRANSACTION READ WRITE')
    try:
        with c.cursor() as cur:
            candidato._aplicar_derivados(cur,I,A,[('atualizar',{'fim':date(2049,1,1)},(999,))])
    except RuntimeError as e: assert 'linhas afetadas' in str(e)
    else:raise AssertionError('guard aceitou chave inexistente')
    finally:c.rollback()
    assert rev.igual(img(c,banco),depois)
    # M4b: injetar plano inválido na SEGUNDA DML real do ato B recém-inserido;
    # processar deve reverter a primeira, não simplesmente depender de rollback da fixture.
    B=fx.B
    t1.inserir(c,B,13,D);c.commit()
    antes_b=img(c,banco,B)
    assert not any(antes_b[B]['derivados'].values())
    original=candidato._aplicar_derivados
    def injeta(cur,tabela,ato,passos):
        if ato==B and tabela==E:
            assert len(passos)==1 and passos[0][0]=='inserir',passos
            passos=[('inserir',dict(passos[0][1],nome='Á'*301))]
        return original(cur,tabela,ato,passos)
    g=t1.Gancho(c)
    with mock.patch.object(candidato,'_aplicar_derivados',injeta):
        try:candidato.processar(g,D,True,D)
        except RuntimeError as e:assert 'aviso SQL' in str(e),repr(e)
        else:raise AssertionError('guard aceitou segunda DML coerciva')
    dmls=[(i,q) for i,q in enumerate(g.sql) if q.startswith(('INSERT','UPDATE','DELETE'))]
    assert len(dmls)==2 and dmls[0][1].startswith('INSERT INTO contratacao_instrumento') and dmls[1][1].startswith('INSERT INTO contratacao_empresa'),dmls
    assert all(g.sql[i+1]=='SHOW COUNT(*) WARNINGS' for i,_ in dmls),g.sql
    assert g.eventos==['ROLLBACK'],g.eventos
    assert rev.igual(img(c,banco,B),antes_b) and rev.igual(img(c,banco),depois)
    print('M4b: real second-DML warning, first INSERT rolled back; no commit',flush=True)
    sql(c,'START TRANSACTION READ WRITE')
    with c.cursor() as cur:cur.execute(stmt,par);assert cur.rowcount==1
    assert avisos(c)==0
    ad=fx.SQLTxn(c,banco,fx._PERMISSAO)
    assert rev.igual(rev.normalizar({A:ad.lock_read(A)},D),antes)
    c.commit();assert rev.igual(img(c,banco),antes)
    print('M5: exact valid CAS restore; identical source, rows, ids',flush=True)

def main(argv=None,env=None):
    env=os.environ if env is None else env
    if env.get('LUPA_T1_MODO_REAL_DESCARTAVEL')!='1':
        print('RECUSADO: somente fixture Percona dedicada com opt-in específico')
        return 2
    if not env.get('LUPA_T1_MYSQL_PASSWORD'):raise RuntimeError('senha descartável explícita exigida')
    if sys.flags.optimize:raise RuntimeError('asserts desabilitados')
    cfg=t1.configuracao(dict(env,LUPA_T1_PERCONA_DESCARTAVEL='1'))
    sha=hashlib.sha256((fx.RAIZ/'tools/doerj_contratacoes.py').read_bytes()).hexdigest()
    assert sha==GUARD_SHA==rev.CANDIDATO
    p=argparse.ArgumentParser();p.add_argument('--schema',choices=('minimo','migracoes'),required=True)
    modo=p.parse_args(argv).schema
    banco=t1.nome_seguro('lupa_t1_'+secrets.token_hex(12))
    adm=t1.abrir(cfg,autocommit=True);c=None;criado=False
    try:
        verificar_build(adm)
        if {x[0] for x in sql(adm,'SHOW DATABASES')}-t1.SISTEMA:
            raise RuntimeError('schema não descartável presente')
        sql(adm,'CREATE DATABASE '+banco+' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');criado=True
        c=sessao(t1.abrir(cfg,banco))
        for ddl in fx.ddls(modo):sql(c,ddl)
        c.commit()
        rows=sql(c,"SELECT TABLE_NAME,ENGINE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s AND TABLE_NAME IN ('atos','ato_corpo','ato_natureza','contratacao_instrumento','licitacao_publicacao','contratacao_empresa')",(banco,))
        assert len(rows)==6 and all(e=='InnoDB' and co=='utf8mb4_unicode_ci' for _,e,co in rows),rows
        c.rollback()
        prova(c,banco)
        if env.get('LUPA_T1_CANARIO_NATIVO_DESCARTAVEL')=='1':
            import provar_t1_canario_nativo as nativa
            writer=sessao(t1.abrir(cfg,banco,lock_timeout=1))
            try:nativa.prova_nativa(c,writer,banco,fx._PERMISSAO,env)
            finally:writer.rollback();writer.close()
        print('PASS fixture complementar; nao libera producao',modo,sha,flush=True)
    finally:
        try:
            if c:c.rollback();c.close()
            if criado:sql(adm,'DROP DATABASE '+t1.nome_seguro(banco))
        finally:adm.close()
    return 0
if __name__=='__main__':raise SystemExit(main())
