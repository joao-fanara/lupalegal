"""Prova futura exclusivamente GitHub-hosted CI MySQL8.4; nunca produção."""
import sys,secrets,time,os
from datetime import date,datetime
from preview import congelar_fixture,_preview_fixture,sha,hash_obj,Recusa,FIXTURE_DATA,FIXTURE_TEXTO,DERIVADAS,MAX_BODY
from mysql_fixture_adapter import permitido,esquema_seguro,usuario_seguro,gateway_seguro,host_seguro,peer_admin,MySQLFixtureReadOnly
from schema_migracoes import ddl_selecionado
CONTRATO='pr29-preview-mysql-fixture/1'
def exec_(c,q,p=()):
    with c.cursor() as cur:
        cur.execute(q,p)
        return cur.fetchall() if cur.description else ()
def many(c,q,p):
    with c.cursor() as cur:cur.executemany(q,p)
def seed(c,n):
    ids=[f'FICTICIO-{i+1:03d}' for i in range(n)]
    many(c,"INSERT INTO atos(id,data_pub,cabecalho,rotulo,processo,entidade_sistema) VALUES (%s,%s,%s,%s,%s,%s)",
         [(k,date.fromisoformat(FIXTURE_DATA),'','','SEI-999999/000001/2042',None) for k in ids])
    many(c,'INSERT INTO ato_corpo(ato_id,texto) VALUES (%s,%s)',[(k,FIXTURE_TEXTO) for k in ids])
    many(c,'INSERT INTO ato_natureza(ato_id,natureza) VALUES (%s,%s)',[(k,'contratos') for k in ids])
    c.commit();return ids
def hash_fixture(c):
    def cv(v): return {'$datetime':v.isoformat()} if isinstance(v,datetime) else v
    return hash_obj({t:sorted([[cv(v) for v in r.values()] for r in exec_(c,'SELECT * FROM '+t)],key=lambda x:str(x))
                     for t in ('atos','ato_corpo','ato_natureza',*DERIVADAS)})
def run(adapter,ids):
    t=time.perf_counter();raw=congelar_fixture(adapter,ids,FIXTURE_DATA,CONTRATO);fs=time.perf_counter()-t
    t=time.perf_counter();r=_preview_fixture(adapter,raw,sha(raw),CONTRATO);ps=time.perf_counter()-t
    assert r['consultas_select']==14 and r['dml']==0 and len(r['atos'])==len(ids)
    assert sum(x['insercoes'] for x in r['atos'])==len(ids)
    print('fixture',len(ids),'atos, SELECT',r['consultas_select'],'freeze_s',round(fs,4),'preview_s',round(ps,4))
    return raw,r
def recusado(adapter,raw,motivo=None):
    try: _preview_fixture(adapter,raw,sha(raw),CONTRATO)
    except Recusa as e:
        if motivo is not None and motivo not in str(e): raise AssertionError('recusa por motivo não esperado') from None
        return
    raise AssertionError('fixture divergente indevidamente aceita')
def verificar_role_dml(role):
    # Probe only random disposable schema. Underlying server must deny.
    try: exec_(role,"UPDATE atos SET data_pub=data_pub WHERE id='FICTICIO-001'")
    except Exception as e:
        if e.args[0] not in (1142,1143,1792): raise
        role.rollback();print('DML probe recusado pelo servidor')
    else: role.rollback();raise AssertionError('role aceitou DML')
def alterar_alias(admin,adapter,raw,t,col):
    assert (t,col) in (('ato_corpo','ato_id'),('ato_natureza','ato_id'))
    try:
        exec_(admin,"UPDATE "+t+" SET "+col+"=%s WHERE BINARY "+col+"=BINARY %s",('ficticio-001','FICTICIO-001'));admin.commit()
    except Exception as e:
        admin.rollback()
        if e.args[0] in (1451,1452,1062): print('alias bloqueado pela constraint:',t);return
        raise
    rr=exec_(admin,"SELECT HEX("+col+") h FROM "+t+" WHERE "+col+"=%s",('FICTICIO-001',))
    if not any(r['h'].lower()=='ficticio-001'.encode().hex() for r in rr): raise AssertionError('mutação alias não observada')
    try: recusado(adapter,raw)
    finally:
        exec_(admin,"UPDATE "+t+" SET "+col+"=%s WHERE BINARY "+col+"=BINARY %s",('FICTICIO-001','ficticio-001'));admin.commit()
    print('alias recusado pelo adapter:',t)
def alias_derivado(admin,adapter,raw,t):
    inserts={
     'contratacao_instrumento':"INSERT INTO contratacao_instrumento(ato_id,ordem,tipo,instrumento,como) VALUES (%s,0,'contrato','FICTICIO','vigência não lida')",
     'licitacao_publicacao':"INSERT INTO licitacao_publicacao(ato_id,fase,trecho) VALUES (%s,'abertura','FICTICIO')",
     'contratacao_empresa':"INSERT INTO contratacao_empresa(ato_id,fonte,ordem,papel,nome,nome_normalizado) VALUES (%s,'instrumento',0,'contratada','FICTICIO','ficticio')"}
    try:
        exec_(admin,inserts[t],('ficticio-001',));admin.commit()
    except Exception as e:
        admin.rollback()
        if e.args[0] in (1451,1452,1062): print('alias bloqueado pela constraint:',t);return
        raise
    try: recusado(adapter,raw)
    finally:
        exec_(admin,"DELETE FROM "+t+" WHERE BINARY ato_id=BINARY %s",('ficticio-001',));admin.commit()
    print('alias recusado pelo adapter:',t)

def main():
    if not permitido():
        print('RECUSADO: somente GitHub-hosted Linux, repo/evento permitido, opt-in e sem DOERJ_*');return 2
    gateway=gateway_seguro(os.environ.get('LUPA_MYSQL_FIXTURE_GATEWAY'))
    print('ETAPA: gateway fixture validado',flush=True)
    import pymysql
    from pymysql.cursors import DictCursor,SSDictCursor
    schema=esquema_seguro('lupaprev'+secrets.token_hex(12));user=usuario_seguro('lpv_'+secrets.token_hex(12))
    senha=secrets.token_hex(24)
    args=dict(host='127.0.0.1',port=3306,charset='utf8mb4',autocommit=False,connect_timeout=3,read_timeout=15,write_timeout=5)
    print('ETAPA: autenticar admin loopback',flush=True)
    admin=pymysql.connect(**args,user='root',password='',cursorclass=DictCursor)
    root=None;role=None;created_db=False;host_criado=None
    try:
        if not exec_(admin,'SELECT VERSION() versao')[0]['versao'].startswith('8.4.'): raise Recusa('MySQL 8.4 exigido')
        peer=peer_admin(exec_(admin,'SELECT USER() identidade')[0]['identidade'],gateway)
        print('ETAPA: admin autenticado; peer validado',flush=True)
        exec_(admin,'CREATE DATABASE '+esquema_seguro(schema)+' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
        created_db=True
        root=pymysql.connect(**args,user='root',password='',database=esquema_seguro(schema),cursorclass=DictCursor)
        if exec_(root,'SELECT DATABASE() db')[0]['db']!=schema: raise Recusa('schema fixture divergente')
        ddls=ddl_selecionado()
        for ddl in ddls: exec_(root,ddl)
        root.commit()
        assert not exec_(root,'SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=%s',(schema,))
        print('DDL selecionado',len(ddls),'comandos de migrations, não schema integral')
        if peer_admin(exec_(root,'SELECT USER() identidade')[0]['identidade'],gateway)!=peer: raise Recusa('peer root fixture divergente')
        ident="'"+usuario_seguro(user)+"'@'"+host_seguro(peer,gateway)+"'"
        print('ETAPA: criar role SELECT para peer exato',flush=True)
        exec_(admin,'CREATE USER '+ident+' IDENTIFIED BY %s',(senha,));host_criado=peer
        exec_(admin,'GRANT SELECT ON `'+esquema_seguro(schema)+'`.* TO '+ident)
        print('ETAPA: autenticar role fixture',flush=True)
        role=pymysql.connect(**args,user=usuario_seguro(user),password=senha,database=esquema_seguro(schema),cursorclass=SSDictCursor)
        print('ETAPA: role autenticado; verificar grants e sessão',flush=True)
        adapter=MySQLFixtureReadOnly(role,schema,user,peer,gateway)
        verificar_role_dml(role)
        ids=seed(root,64)
        before=hash_fixture(root);root.commit()
        raw1,_=run(adapter,ids[:1]);raw64,rep=run(adapter,ids)
        after=hash_fixture(root);root.commit()
        assert before==after
        assert _preview_fixture(adapter,raw64,sha(raw64),CONTRATO)==rep
        for t in ('ato_corpo','ato_natureza'): alterar_alias(root,adapter,raw1,t,'ato_id')
        for t in DERIVADAS: alias_derivado(root,adapter,raw1,t)
        # 4 MiB limit before text: 5 schema queries plus length query, no fetch.
        exec_(root,'UPDATE ato_corpo SET texto=%s',(FIXTURE_TEXTO+'x'*100000,));root.commit()
        q=adapter.selects;recusado(adapter,raw64,'antes de ler texto');assert adapter.selects-q==6
        exec_(root,'UPDATE ato_corpo SET texto=%s',(FIXTURE_TEXTO,));root.commit()
        # Derived raw byte limit < count limit: 900 rows x 4-byte UTF8 ~5.4 MB.
        many(root,"INSERT INTO contratacao_instrumento(ato_id,ordem,tipo,instrumento,partes,objeto,como) VALUES (%s,%s,'contrato',%s,%s,%s,'vigência não lida')",
             [('FICTICIO-001',i,'😀'*300,'😀'*500,'😀'*700) for i in range(900)])
        root.commit()
        recusado(adapter,raw1,'pré-projeção')
        exec_(root,"DELETE FROM contratacao_instrumento WHERE BINARY ato_id=BINARY %s",('FICTICIO-001',));root.commit()
        assert _preview_fixture(adapter,raw64,sha(raw64),CONTRATO)==rep
        print('PASS preview MySQL CI fictício: 14 SELECT em 1/64, alias/bytes, role SELECT, hash inalterado. NÃO AUTORIZA produção.')
        return 0
    finally:
        if role: role.close()
        if root: root.close()
        try:
            if host_criado is not None:
                exec_(admin,"DROP USER IF EXISTS '"+usuario_seguro(user)+"'@'"+host_seguro(host_criado,gateway)+"'")
        finally:
            try:
                if created_db:exec_(admin,'DROP DATABASE '+esquema_seguro(schema))
            finally:admin.close()
if __name__=='__main__':
    if not permitido(): sys.exit(main())
    try: sys.exit(main())
    except Exception as e:
        # Do not dump driver exception/SQL, may contain ephemeral credential.
        print('FALHA fixture MySQL:',type(e).__name__,e.args[0] if e.args and isinstance(e.args[0],int) else 'sem código')
        sys.exit(1)
