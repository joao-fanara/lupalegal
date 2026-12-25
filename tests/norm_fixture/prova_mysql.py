"""Harness de fixture MySQL 8.4 não executado aqui. Não integra aplicação nem acessa HostGator.
Apenas runner GitHub Actions dedicado + serviço efêmero localhost sem senha.
"""
from __future__ import annotations
import sys, os, uuid, json, re, threading
from pathlib import Path
from consumidor import verificar,semantico,digest,canon,key
from test_consumidor import linha,par

CI_ARMED=False
CREATED=set()
AUTH=b'custodia-fixture'
REVIEWER=b'revisor-fixture'
TABLES=('autoridade','lote','ficha','ativo','highwater','autorizacao','transicao')

class Bloqueado(Exception):pass
def _conditions():
    return (sys.argv[1:]==['--ci-disposable']
            and os.environ.get('GITHUB_ACTIONS')=='true'
            and os.environ.get('RUNNER_ENVIRONMENT')=='github-hosted'
            and os.environ.get('NORM_FIXTURE_CI')=='mysql84-ephemeral')
def gate():
    global CI_ARMED
    CI_ARMED=False
    if not _conditions():raise SystemExit('Somente CI GitHub-hosted descartável expressamente autorizado.')
    CI_ARMED=True
def armed():
    if not CI_ARMED or not _conditions():raise Bloqueado('CI não armada')
def check(c,m):
    if not c:raise Bloqueado(m)
def name_ok(db):
    check(isinstance(db,str) and re.fullmatch(r'norm_fixture_[0-9a-f]{32}',db) is not None,'nome de fixture inválido')
def connect(db=None):
    armed()
    if db is not None:
        name_ok(db);check(db in CREATED,'banco não criado por esta execução')
    import pymysql
    # Não consultar variáveis de configuração, senha, socket ou host do projeto.
    c=pymysql.connect(host='127.0.0.1',port=3306,user='root',password='',database=db,
                      autocommit=True,connect_timeout=3,read_timeout=20,write_timeout=20,
                      charset='utf8mb4',binary_prefix=True)
    try:
        v=q(c,'SELECT VERSION(), @@sql_mode, DATABASE()')[0]
        check(re.match(r'^8\.4\.',v[0]) and 'mariadb' not in v[0].lower(),'requer MySQL 8.4')
        check('STRICT_TRANS_TABLES' in v[1] or 'STRICT_ALL_TABLES' in v[1],'sql_mode estrito requerido')
        check(v[2]==db,'database selecionado divergente')
        return c
    except BaseException:c.close();raise
def q(c,s,args=()):
    armed()
    cur=c.cursor()
    try:
        cur.execute(s,args)
        return cur.fetchall() if cur.description is not None else cur.rowcount
    finally:cur.close()
def fixture_db(c):
    armed()
    db=q(c,'SELECT DATABASE()')[0][0]
    name_ok(db);check(db in CREATED,'banco não criado nesta execução')
    return db
def admin_db(c):
    armed()
    check(q(c,'SELECT DATABASE()')[0][0] is None,'conexão admin selecionou banco')
def snapshot(c,locked=False):
    suffix=' FOR UPDATE' if locked else ''
    a=q(c,'SELECT digest FROM ativo WHERE slot=1'+suffix)[0][0]
    n,h=q(c,'SELECT geracao,digest FROM highwater WHERE slot=1'+suffix)[0]
    if h is not None:
        check(q(c,'SELECT geracao,digest FROM lote WHERE digest=%s',(h,))==((n,h),),'highwater diverge de lote')
    else:check(n==0,'highwater sem lote')
    return a,n,h
def rowmap(c,h):
    return {bytes(i).decode():json.loads(j) for i,j in q(c,'SELECT id,conteudo FROM ficha WHERE lote=%s',(h,))} if h else {}
def hexof(v):return bytes(v).hex() if v is not None else None
def prepare(c,pin,p=None,dest=None):
    fixture_db(c)
    a,n,h=snapshot(c)
    if p is not None:
        m,rows=verificar(*p);target=bytes.fromhex(semantico(rows));op=b'importar';generation=n+1
        old=rowmap(c,h)
        diff={i:{'de':digest(old[i]),'para':digest(rows[i])} for i in old if i in rows and old[i]!=rows[i]}
    else:
        target=dest;op=b'rollback';generation=n;diff={}
    envelope={'autoridade':AUTH.decode(),'aprovador':REVIEWER.decode(),'operacao':op.decode(),'geracao':generation,
              'base_ativa':hexof(a),'head':hexof(h),'destino':hexof(target),'revisados':diff}
    q(c,'INSERT INTO autorizacao(pin,autoridade,operacao,geracao,base_ativa,head,destino,envelope,justificativa,aprovador) VALUES(%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)',
       (pin,AUTH,op,generation,a,h,target,canon(envelope),'Revisão sintética de pares',REVIEWER))
    return target
def begin(c,consistent=False):
    fixture_db(c)
    q(c,'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ')
    q(c,'START TRANSACTION WITH CONSISTENT SNAPSHOT' if consistent else 'START TRANSACTION')

def audit_lote(c,d,m,rows,g):
    # Canonical readback on persisted SQL rows, prior to commit and activation.
    meta=q(c,'SELECT geracao,sha_gzip,manifesto FROM lote WHERE digest=%s',(d,))
    check(len(meta)==1 and meta[0][0]==g and bytes(meta[0][1]).hex()==m['sha256']
          and json.loads(meta[0][2])==m,'readback metadata/hash lote')
    read=q(c,'SELECT id,jurisdicao,tipo,numero,ano,texto_sha,ficha_sha,conteudo FROM ficha WHERE lote=%s',(d,))
    check(len(read)==m['total']==len(rows),'readback count')
    actual={}
    for i,j,t,num,ano,th,fh,blob in read:
        i=bytes(i).decode();r=json.loads(blob)
        check(i in rows and i not in actual and r==rows[i],'readback conteúdo/metadado ficha')
        check(bytes(j).decode()==r['chave']['jurisdicao'] and bytes(t).decode()==r['chave']['tipo']
              and num==r['chave']['numero'] and ano==r['chave']['ano'],'readback chave')
        check(hexof(th)==r['versao']['hash'] and hexof(fh)==digest(r),'readback hash ficha')
        actual[i]=r
    check(sum(r['texto'] is not None for r in actual.values())==m['com_texto']
          and sum(bool(r['relacoes']) for r in actual.values())==m['com_relacoes']
          and semantico(actual)==hexof(d),'readback digest semântico/contagens')

def transition(c,pin,p=None,stall_before_commit=None,corrupt_before_audit=None):
    """Writer transaction locks active then highwater then pin; CAS and audit in one unit."""
    fixture_db(c)
    if p is not None:m,rows=verificar(*p);d=bytes.fromhex(semantico(rows));op=b'importar'
    else:op=b'rollback'
    begin(c)
    try:
        a,n,h=snapshot(c,locked=True)
        if p is not None and q(c,'SELECT 1 FROM lote WHERE digest=%s',(d,)):
            c.commit();return 'sem_mudanca'
        pins=q(c,'SELECT autoridade,operacao,geracao,base_ativa,head,destino,envelope,aprovador,consumido_em FROM autorizacao WHERE pin=%s FOR UPDATE',(pin,))
        check(len(pins)==1,'pin ausente')
        authority,kind,g,base,head,target,env,reviewer,used=pins[0]
        check(authority==AUTH and reviewer==REVIEWER and q(c,'SELECT nome FROM autoridade WHERE slot=1')[0][0]==AUTH,'autoridade')
        check(kind==op and base==a and head==h and used is None,'pin/replay/base/head divergente')
        e=json.loads(env)
        expected={'autoridade':AUTH.decode(),'aprovador':REVIEWER.decode(),'operacao':op.decode(),'geracao':g,
                  'base_ativa':hexof(a),'head':hexof(h),'destino':hexof(target)}
        check(all(e.get(k)==v for k,v in expected.items()),'envelope divergente')
        if p is not None:
            check(g==n+1 and target==d,'geração/digest divergentes')
            old=rowmap(c,h)
            check(set(old)<=set(rows),'perda de IDs')
            for i,r in old.items():
                check(key(r['chave'])==key(rows[i]['chave']) and (r['texto'] is None or rows[i]['texto'] is not None),'perda texto/chave')
            changed={i:{'de':digest(old[i]),'para':digest(rows[i])} for i in old if old[i]!=rows[i]}
            check(e.get('revisados')==changed,'revisão exata ausente')
            if h:
                previous=json.loads(q(c,'SELECT manifesto FROM lote WHERE digest=%s',(h,))[0][0])
                check(m['observado_em']>=previous['observado_em'],'data de lote retrocede')
            q(c,'INSERT INTO lote VALUES(%s,%s,%s,%s)',(d,g,bytes.fromhex(m['sha256']),canon(m)))
            for i,r in rows.items():
                k=key(r['chave'])
                q(c,'INSERT INTO ficha VALUES(%s,%s,%s,%s,%s,%s,%s,%s,%s)',
                  (d,i.encode(),k[0].encode(),k[1].encode(),k[2],k[3],
                   bytes.fromhex(r['versao']['hash']) if r['versao']['hash'] else None,bytes.fromhex(digest(r)),canon(r)))
            if corrupt_before_audit:corrupt_before_audit(c,d)
            audit_lote(c,d,m,rows,g)
            check(q(c,'UPDATE highwater SET geracao=%s,digest=%s WHERE slot=1 AND geracao=%s AND digest <=> %s',(g,d,n,h))==1,'CAS head')
        else:
            d=target
            check(g==n and d!=a and q(c,'SELECT 1 FROM lote WHERE digest=%s',(d,)),'rollback inválido')
        check(q(c,'UPDATE ativo SET digest=%s WHERE slot=1 AND digest <=> %s',(d,a))==1,'CAS ativo')
        check(q(c,'UPDATE autorizacao SET consumido_em=NOW(6) WHERE pin=%s AND consumido_em IS NULL',(pin,))==1,'CAS pin')
        q(c,'INSERT INTO transicao(anterior,atual,highwater,acao,pin) VALUES(%s,%s,%s,%s,%s)',(a,d,g,op,pin))
        check(snapshot(c)==(d,g,d if p is not None else h),'readback ponteiro/highwater antes commit')
        if stall_before_commit:stall_before_commit(c)
        c.commit();return 'ativado'
    except BaseException:
        if c.open:
            try:c.rollback()
            except Exception:pass
        raise

def schema(c):
    fixture_db(c)
    # This file only has simple SQL statements, no stored programs.
    for s in Path(__file__).with_name('schema_mysql.sql').read_text().split(';'):
        if s.strip():q(c,s)
    engines=q(c,"SELECT ENGINE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()")
    check(len(engines)==len(TABLES) and all(x==( 'InnoDB','utf8mb4_bin') for x in engines),'storage/collation')
def create(admin):
    armed();admin_db(admin)
    name='norm_fixture_'+uuid.uuid4().hex;name_ok(name)
    q(admin,'CREATE DATABASE `'+name+'` CHARACTER SET utf8mb4 COLLATE utf8mb4_bin')
    CREATED.add(name);return name
def drop(admin,name):
    armed();admin_db(admin);name_ok(name)
    check(name in CREATED,'cleanup de banco não criado nesta execução')
    q(admin,'DROP DATABASE `'+name+'`');CREATED.remove(name)
def dump_rows(c):
    begin(c,True)
    try:
        out={t:q(c,'SELECT * FROM '+t) for t in TABLES};c.commit();return out
    except BaseException:c.rollback();raise
def restore(c,rows):
    begin(c)
    try:
        for t in ('highwater','ativo','autoridade'):q(c,'DELETE FROM '+t)
        for t in TABLES:
            for row in rows[t]:q(c,'INSERT INTO '+t+' VALUES('+','.join(['%s']*len(row))+')',row)
        c.commit()
    except BaseException:c.rollback();raise
def same_rows(a,b):return all(sorted(map(repr,a[t]))==sorted(map(repr,b[t])) for t in TABLES)
def compare(c,d):
    check(snapshot(c)==snapshot(d),'snapshot restore')
    restored=dump_rows(d);source=dump_rows(c)
    for t in TABLES:check(sorted(map(repr,source[t]))==sorted(map(repr,restored[t])),'restore diverge '+t)

def run():
    armed()
    admin=connect();created=[];clients=[]
    def client(db):
        c=connect(db);clients.append(c);return c
    try:
        db=create(admin);created.append(db);c=client(db);schema(c)
        a=par([linha(),linha(2,meta=True)]);ha=prepare(c,b'a',a)
        check(transition(c,b'a',a)=='ativado' and snapshot(c)==(ha,1,ha),'A')
        from pymysql.err import MySQLError as Error
        begin(c)
        try:
            row=q(c,'SELECT * FROM ficha WHERE lote=%s LIMIT 1',(ha,))[0]
            twin=list(row);twin[1]=bytes(twin[1])+b'-CASE'
            q(c,'INSERT INTO ficha VALUES(%s,%s,%s,%s,%s,%s,%s,%s,%s)',tuple(twin))
            twin2=list(twin);twin2[1]=bytes(row[1])+b'-case'
            q(c,'INSERT INTO ficha VALUES(%s,%s,%s,%s,%s,%s,%s,%s,%s)',tuple(twin2))
            # Legal key intentionally nonunique; binary ID distinguishes suffix case.
            try:q(c,'INSERT INTO ficha VALUES(%s,%s,%s,%s,%s,%s,%s,%s,%s)',tuple(twin))
            except Error as e:check(e.args[0]==1062,'expected duplicate ID')
            else:raise AssertionError('duplicate ID allowed')
            bad=list(row);bad[1]=b'bad-key';bad[5]=1800
            try:q(c,'INSERT INTO ficha VALUES(%s,%s,%s,%s,%s,%s,%s,%s,%s)',tuple(bad))
            except Error as e:check(e.args[0]==3819,'expected CHECK violation')
            else:raise AssertionError('bad year allowed')
            orphan=list(row);orphan[0]=b'x'*32
            try:q(c,'INSERT INTO ficha VALUES(%s,%s,%s,%s,%s,%s,%s,%s,%s)',tuple(orphan))
            except Error as e:check(e.args[0]==1452,'expected orphan FK violation')
            else:raise AssertionError('orphan allowed')
            try:q(c,'UPDATE highwater SET geracao=2 WHERE slot=1')
            except Error as e:check(e.args[0]==1452,'expected generation/digest FK violation')
            else:raise AssertionError('inconsistent highwater allowed')
        finally:c.rollback()
        check(q(c,'SELECT COUNT(*) FROM ficha WHERE lote=%s',(ha,))[0][0]==2,'constraint fixtures leaked')
        b=par([linha(page=2),linha(2,meta=True),linha(3)])
        z=par([linha(page=3),linha(2,meta=True),linha(4)])
        hb=prepare(c,b'b',b);hz=prepare(c,b'z',z)
        def corrupt_meta(conn,d):
            q(conn,"UPDATE ficha SET conteudo=JSON_SET(conteudo,'$.fonte.pagina',99) WHERE lote=%s AND id=%s",(d,b'ordinaria-1-2026'))
        def corrupt_hash(conn,d):
            q(conn,'UPDATE ficha SET ficha_sha=%s WHERE lote=%s AND id=%s',(b'x'*32,d,b'ordinaria-1-2026'))
        def corrupt_manifest(conn,d):
            q(conn,'UPDATE lote SET sha_gzip=%s WHERE digest=%s',(b'x'*32,d))
        for corrupt in (corrupt_meta,corrupt_hash,corrupt_manifest):
            baseline=dump_rows(c)
            try:transition(c,b'b',b,corrupt_before_audit=corrupt)
            except Bloqueado as e:check('readback' in str(e),'rejected for wrong reason')
            else:raise AssertionError('corrupt staging committed')
            check(same_rows(baseline,dump_rows(c)),'corruption changed persisted state')

        barrier=threading.Barrier(2);answers=[];mutex=threading.Lock()
        def writer(p,pin):
            w=None
            try:
                w=connect(db);barrier.wait(timeout=10)
                res=transition(w,pin,p)
            except Bloqueado:res='bloqueado'
            except BaseException as e:res='erro:'+repr(e)
            finally:
                if w:w.close()
            with mutex:answers.append(res)
        threads=[threading.Thread(target=writer,args=(p,pin),daemon=True) for p,pin in [(b,b'b'),(z,b'z')]]
        for t in threads:t.start()
        for t in threads:t.join(20)
        check(sorted(answers)==['ativado','bloqueado'],'competição '+repr(answers))
        winner,n,h=snapshot(c);check(n==2 and winner==h and winner in (hb,hz),'winner')
        check(q(c,'SELECT COUNT(*) FROM lote')[0][0]==2,'no half writer')
        check(q(c,'SELECT COUNT(*) FROM autorizacao WHERE consumido_em IS NOT NULL')[0][0]==2,'pin audit')
        check(q(c,'SELECT COUNT(*) FROM transicao')[0][0]==2,'log audit')
        # Reader fixes snapshot to winner before rollback from another connection.
        reader=client(db);begin(reader,True);readhead=q(reader,'SELECT digest FROM ativo WHERE slot=1')[0][0]
        initial=q(reader,'SELECT id,conteudo FROM ficha WHERE lote=%s ORDER BY id',(readhead,))
        prepare(c,b'roll',dest=ha);check(transition(c,b'roll')=='ativado','rollback')
        check(snapshot(c)==(ha,2,winner),'highwater monotônico')
        check(q(c,'SELECT COUNT(*) FROM autorizacao WHERE consumido_em IS NOT NULL')[0][0]==3,'rollback audit')
        check(q(reader,'SELECT digest FROM ativo WHERE slot=1')[0][0]==readhead,'RR pointer')
        check(q(reader,'SELECT id,conteudo FROM ficha WHERE lote=%s ORDER BY id',(readhead,))==initial,'lote imutável')
        reader.commit()
        check(transition(c,b'b',b)=='sem_mudanca' if winner==hb else transition(c,b'z',z)=='sem_mudanca','replay')
        check(snapshot(c)==(ha,2,winner),'replay reativou')
        try:transition(c,b'roll')
        except Bloqueado:pass
        else:raise AssertionError('rollback replay accepted')
        # Connection interruption after all uncommitted writes, before commit. This is NOT server crash recovery.
        win=b if winner==hb else z
        _,wr=verificar(*win);new=par(list(wr.values())+[linha(99)])
        hx=prepare(c,b'loss',new);v=client(db);before_loss=dump_rows(c)
        def kill(conn):
            q(admin,'KILL CONNECTION '+str(q(conn,'SELECT CONNECTION_ID()')[0][0]))
            raise Bloqueado('session interrupted before commit')
        try:transition(v,b'loss',new,stall_before_commit=kill)
        except Bloqueado:pass
        else:raise AssertionError('session disruption missed')
        check(snapshot(c)==(ha,2,winner),'lost connection moved pointer/head')
        check(not q(c,'SELECT 1 FROM lote WHERE digest=%s',(hx,)),'uncommitted lot remains')
        check(q(c,'SELECT consumido_em FROM autorizacao WHERE pin=%s',(b'loss',))[0][0] is None,'pin consumed')
        check(same_rows(before_loss,dump_rows(c)),'interruption changed fichas/log/pins/lotes')
        check(transition(c,b'loss',new)=='ativado' and snapshot(c)==(hx,3,hx),'retry after loss')
        # Logical copy into separately created fresh DB. Not mysqldump or server restart.
        backup=dump_rows(c);db2=create(admin);created.append(db2);d=client(db2);schema(d);restore(d,backup);compare(c,d)
        print('PASS: concorrência, RR, rollback highwater, replay, perda de conexão e restore lógico (fixtures)')
    finally:
        for c in clients:
            try:c.close()
            except Exception:pass
        for name in reversed(created):
            drop(admin,name)
        admin.close()
if __name__=='__main__':
    gate()
    run()
