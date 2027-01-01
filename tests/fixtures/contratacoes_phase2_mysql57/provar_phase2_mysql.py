"""Prova CI-only de protocolo fase2. Quatro tabelas fictícias, nunca runtime."""
from contextlib import contextmanager
from pathlib import Path
import os,secrets,sys,tempfile,time
from phase2_fixture import (Fixture,Recusa,DesconexaoSimulada,sha,ids_ok,gravar_exclusivo,ler_exato)
from mysql_guards import *
DDL=(
 'CREATE TABLE origem(id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,fonte VARCHAR(128) COLLATE utf8mb4_bin NOT NULL,proposta VARCHAR(128) COLLATE utf8mb4_bin NOT NULL) ENGINE=InnoDB',
 'CREATE TABLE derivado(id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,valor VARCHAR(128) COLLATE utf8mb4_bin NULL,FOREIGN KEY(id) REFERENCES origem(id)) ENGINE=InnoDB',
 'CREATE TABLE gate(id INT PRIMARY KEY,epoch BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB',
 'CREATE TABLE ledger(run CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,manifest_sha CHAR(64) NOT NULL,pre_sha CHAR(64) NOT NULL,post_sha CHAR(64) NOT NULL,epoch BIGINT UNSIGNED NOT NULL UNIQUE) ENGINE=InnoDB',
)
TABELAS=('origem','derivado','gate','ledger')
I=['FICTICIO-001','FICTICIO-002']
def q(c,sql,args=()):
    with c.cursor() as cur:
        cur.execute(sql,args)
        return cur.fetchall() if cur.description else cur.rowcount

def one(c,sql,args=()):return q(c,sql,args)[0][0]

def recusa(fn):
    try:fn()
    except Recusa:return
    raise AssertionError('aceitou operação que deveria recusar')

class Prova:
    # Use the exact V2 lease/file protocol and deterministic synthetic planner.
    _lease=Fixture._lease;_exigir_lease=Fixture._exigir_lease;planejar=staticmethod(Fixture.planejar)
    def __init__(self,pymysql,admin,gateway,peer,n=3):
        if not permitido():raise Recusa('somente CI fixture hospedada')
        self.driver=pymysql;self.admin=admin;self.gateway=gateway_seguro(gateway);self.peer=host_seguro(peer,gateway)
        self.schema=esquema_seguro('lupaph57'+secrets.token_hex(12));self.user=usuario_seguro('lph57_'+secrets.token_hex(12));self.password=secrets.token_hex(24)
        self._tmp=tempfile.TemporaryDirectory(prefix='lupa-phase2-mysql-ficticio-');self._dir=Path(self._tmp.name)
        self._intent=self._dir/'intent.json';self._final=self._dir/'final.json';self._lease_path=self._dir/'writer.lock';self._lease_path.touch(mode=0o600,exist_ok=False);self._lease_token=None
        self.created_db=False;self.created_user=False;self.root=None;self.name=self.schema+':gate'
        try:
            q(admin,'CREATE DATABASE '+self.schema+' CHARACTER SET utf8mb4 COLLATE utf8mb4_bin');self.created_db=True
            self.root=self.connect('root','')
            if peer_admin(one(self.root,'SELECT USER()'),gateway)!=peer:raise Recusa('peer admin divergente')
            q(self.root,'SET SESSION innodb_lock_wait_timeout=1')
            for ddl in DDL:q(self.root,ddl)
            q(self.root,'INSERT INTO gate VALUES(1,0)')
            for i in range(1,n+1):q(self.root,'INSERT INTO origem VALUES(%s,%s,%s)',(f'FICTICIO-{i:03}',f'fonte fictícia {i}',f'valor fictício {i}'))
            q(self.root,"INSERT INTO derivado VALUES('FICTICIO-001',NULL)");self.root.commit()
            if one(self.root,'SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=%s',(self.schema,))!=0:raise Recusa('trigger fixture inesperado')
            self.root.commit();self.schema_fixo=self.ddl_hash(self.root)
            ident="'"+self.user+"'@'"+self.peer+"'"
            q(admin,'CREATE USER '+ident+' IDENTIFIED BY %s',(self.password,));self.created_user=True
            for grant in sorted(grants_esperados(self.schema)-{'GRANT USAGE ON *.*'}):q(admin,grant+' TO '+ident)
        except BaseException:
            self.close();raise
    def connect(self,user,pw):
        if not permitido():raise Recusa('somente CI fixture hospedada')
        if user not in ('root',self.user):raise Recusa('role inválido')
        return self.driver.connect(host='127.0.0.1',port=3306,user=user,password=pw,database=esquema_seguro(self.schema),charset='utf8mb4',autocommit=False,connect_timeout=3,read_timeout=10,write_timeout=5)
    def close(self):
        try:
            if self.root and self.root.open:self.root.close()
            if self.created_user:q(self.admin,"DROP USER IF EXISTS '"+usuario_seguro(self.user)+"'@'"+host_seguro(self.peer,self.gateway)+"'")
        finally:
            try:
                if self.created_db:q(self.admin,'DROP DATABASE '+esquema_seguro(self.schema))
            finally:self._tmp.cleanup()
    @contextmanager
    def role(self):
        c=self.connect(self.user,self.password)
        try:
            db,u,peer,ver=q(c,'SELECT DATABASE(),CURRENT_USER(),USER(),VERSION()')[0]
            if (db,u,peer)!=(self.schema,self.user+'@'+self.peer,self.user+'@'+self.peer):raise Recusa('identidade fixture divergente')
            versao_segura(ver)
            verificar_grants([r[0] for r in q(c,'SHOW GRANTS FOR CURRENT_USER')],self.schema)
            q(c,'SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');q(c,'SET SESSION TRANSACTION READ WRITE');q(c,'SET SESSION innodb_lock_wait_timeout=1');q(c,'SET SESSION MAX_EXECUTION_TIME=3000')
            verificar_sessao(q(c,SESSION_READBACK)[0],False)
            c.rollback();yield c
        finally:
            if c.open:c.close()
    @contextmanager
    def db_lease(self,c):
        got=one(c,'SELECT GET_LOCK(%s,0)',(self.name,))
        if got!=1:
            yield False;return
        try:
            if one(c,'SELECT IS_USED_LOCK(%s)',(self.name,))!=one(c,'SELECT CONNECTION_ID()'):raise Recusa('lock não pertence à sessão')
            yield True
        finally:
            if c.open:
                c.rollback() # release row locks BEFORE releasing advisory lock
                if one(c,'SELECT RELEASE_LOCK(%s)',(self.name,))!=1:raise Recusa('release do lock não confirmado')
    def ddl_hash(self,c):
        return sha([list(q(c,'SHOW CREATE TABLE '+t)[0]) for t in TABELAS])
    def images(self,c,ids,locking=False):
        ids=ids_ok(ids);m=','.join(['%s']*len(ids));ori_suf=SHARED_READ if locking else '';der_suf=' FOR UPDATE' if locking else ''
        r=q(c,'SELECT id,fonte,proposta FROM origem WHERE id IN ('+m+') ORDER BY id'+ori_suf,tuple(ids))
        d=q(c,'SELECT id,valor FROM derivado WHERE id IN ('+m+') ORDER BY id'+der_suf,tuple(ids))
        ori={x[0]:list(x) for x in r};der={x[0]:list(x) for x in d}
        if len(ori)!=len(r) or set(ori)!=set(ids) or len(der)!=len(d) or not set(der)<=set(ids):raise Recusa('id ausente/alias')
        return [{'id':i,'origem':ori[i],'derivado':der.get(i)} for i in ids]
    def freeze(self,ids):
        with self.role() as c:
            q(c,'SET SESSION TRANSACTION READ ONLY');verificar_sessao(q(c,SESSION_READBACK)[0],True)
            q(c,'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY')
            if self.ddl_hash(c)!=self.schema_fixo:raise Recusa('schema fixture alterado')
            epoch=one(c,'SELECT epoch FROM gate WHERE id=1');pre=self.images(c,ids);post=self.planejar(pre)
            c.rollback()
        m={'contrato':'phase2-fixture/1','run':secrets.token_hex(16),'schema_sha':self.schema_fixo,'ids':list(ids),'pre':pre,'post':post,'pre_sha':sha(pre),'post_sha':sha(post),'epoch':epoch}
        return m,sha(m)
    def validar(self,m,h):
        if type(m) is not dict or not isinstance(m.get('epoch'),int) or type(m['epoch']) is not int or not 0<=m['epoch']<2**63-1 or sha(m)!=h:raise Recusa('manifesto/epoch inválido')
        core={k:v for k,v in m.items() if k!='epoch'}
        intent=Fixture.validar(self,core,sha(core));intent['manifest_sha']=h;intent['epoch']=m['epoch'];return intent
    def gate(self,c):return one(c,'SELECT epoch FROM gate WHERE id=1 FOR UPDATE')
    def apply(self,m,h,crash=None,probe=None):
        with self._lease() as token:
            if token is None:raise Recusa('lease local ocupada')
            intent=self.validar(m,h)
            if self._intent.exists() or self._final.exists():raise Recusa('replay recusado')
            if crash not in (None,'after_pending','after_first_write','before_commit','after_commit'):raise Recusa('injeção desconhecida')
            with self.role() as c, self.db_lease(c) as got:
                if not got:raise Recusa('lease DB ocupada')
                q(c,'START TRANSACTION');epoch=self.gate(c)
                if epoch!=m['epoch'] or self.ddl_hash(c)!=m['schema_sha'] or self.images(c,m['ids'],True)!=m['pre']:raise Recusa('CAS preimage/schema/epoch')
                gravar_exclusivo(self._intent,{'state':'commit-pending',**intent})
                def stop(p):
                    if crash==p:c.close();raise DesconexaoSimulada(p)
                stop('after_pending')
                if probe:probe()
                for r,p in zip(m['pre'],m['post']):
                    i,fonte,prop=r['origem'];old=r['derivado'];new=p['derivado'][1]
                    if old is None:
                        n=q(c,'INSERT INTO derivado(id,valor) SELECT id,%s FROM origem WHERE id=%s AND BINARY fonte=BINARY %s AND BINARY proposta=BINARY %s',(new,i,fonte,prop))
                    elif old[1] is None:
                        n=q(c,'UPDATE derivado SET valor=%s WHERE id=%s AND valor IS NULL AND EXISTS(SELECT 1 FROM origem WHERE id=%s AND BINARY fonte=BINARY %s AND BINARY proposta=BINARY %s)',(new,i,i,fonte,prop))
                    else:continue
                    if n!=1:raise Recusa('CAS derivado')
                    stop('after_first_write')
                if self.images(c,m['ids'],True)!=m['post']:raise Recusa('postimage divergente')
                if q(c,'UPDATE gate SET epoch=epoch+1 WHERE id=1 AND epoch=%s',(epoch,))!=1:raise Recusa('CAS epoch')
                q(c,'INSERT INTO ledger VALUES(%s,%s,%s,%s,%s)',(intent['run'],h,intent['pre_sha'],intent['post_sha'],epoch+1))
                stop('before_commit');c.commit();stop('after_commit')
                if one(c,'SELECT IS_USED_LOCK(%s)',(self.name,))!=one(c,'SELECT CONNECTION_ID()'):raise Recusa('lock não sobreviveu commit')
                # same DB connection advisory lock held through reconciliation+final
                return self.reconcile_locked(token,c,m,h)
    def reconcile(self,m,h):
        with self._lease() as token:
            if token is None:return 'indeterminado_writer_ativo'
            with self.role() as c,self.db_lease(c) as got:
                if not got:return 'indeterminado_writer_db_ativo'
                return self.reconcile_locked(token,c,m,h)
    def reconcile_locked(self,token,c,m,h):
        self._exigir_lease(token);intent=self.validar(m,h)
        if one(c,'SELECT IS_USED_LOCK(%s)',(self.name,))!=one(c,'SELECT CONNECTION_ID()'):raise Recusa('lease DB ausente')
        if not self._intent.is_file() or ler_exato(self._intent)!={'state':'commit-pending',**intent}:raise Recusa('intent ausente/trocado')
        # Locking read requires read-write transaction; no DML from reconciler.
        q(c,'START TRANSACTION')
        try:epoch=self.gate(c)
        except Exception as e:
            if e.args and e.args[0] in (1205,1213):return 'indeterminado_writer_db_ativo'
            raise
        if self.ddl_hash(c)!=m['schema_sha']:return 'indeterminado_schema'
        ledger=q(c,'SELECT run,manifest_sha,pre_sha,post_sha,epoch FROM ledger WHERE run=%s'+SHARED_READ,(m['run'],))
        if ledger and (ledger[0]!=(m['run'],h,m['pre_sha'],m['post_sha'],m['epoch']+1) or epoch<m['epoch']+1):return 'indeterminado_ledger'
        try:actual=self.images(c,m['ids'],True)
        except Recusa:actual=None
        except Exception as e:
            if e.args and e.args[0] in (1205,1213):return 'indeterminado_writer_db_ativo'
            raise
        if ledger:status='commit_confirmado' if actual==m['post'] and epoch==m['epoch']+1 else 'commit_confirmado_drift'
        else:status='sem_commit_ledger_preimage_intacta' if actual==m['pre'] and epoch==m['epoch'] else 'indeterminado_sem_ledger_drift'
        if not self._final.exists() and status in ('commit_confirmado','sem_commit_ledger_preimage_intacta'):gravar_exclusivo(self._final,{'state':status,**intent})
        return status
    def state(self,ids=I):
        with self.role() as c:return self.images(c,ids),one(c,'SELECT COUNT(*) FROM ledger'),one(c,'SELECT epoch FROM gate WHERE id=1')

def main():
    if not permitido():print('RECUSADO: somente CI fixture hospedada');return 2
    gateway=gateway_seguro(os.environ.get('LUPA_MYSQL_FIXTURE_GATEWAY'))
    import pymysql
    admin=pymysql.connect(host='127.0.0.1',port=3306,user='root',password='',autocommit=False,connect_timeout=3,read_timeout=10,write_timeout=5)
    try:
        versao_segura(one(admin,'SELECT VERSION()'))
        peer=peer_admin(one(admin,'SELECT USER()'),gateway)
        print('ETAPA: MySQL oficial 5.7.44, admin fixture e peer Docker exato confirmados',flush=True)
        @contextmanager
        def fixture(n=3):
            p=Prova(pymysql,admin,gateway,peer,n)
            try:yield p
            finally:p.close()
        # Explicit 5.7 access-mode probe; role normally has UPDATE on derivado.
        with fixture() as p:
            before=p.state()
            with p.role() as c:
                q(c,'SET SESSION TRANSACTION READ ONLY');verificar_sessao(q(c,SESSION_READBACK)[0],True)
                q(c,'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY')
                try:q(c,"UPDATE derivado SET valor='prova RO' WHERE id='FICTICIO-001'")
                except Exception as e:assert e.args[0]==1792
                else:raise AssertionError('transação RO permitiu DML')
                c.rollback()
            assert p.state()==before
            print('PASS tx_isolation/tx_read_only, read-only DML recusado',flush=True)
            # No privilege escalation if legacy locking read denies SELECT-only source/ledger.
            with p.role() as c:
                q(c,'START TRANSACTION')
                print('ETAPA: LOCK IN SHARE MODE origem/ledger com role restrito',flush=True)
                q(c,'SELECT id FROM origem WHERE id=%s'+SHARED_READ,('FICTICIO-001',))
                q(c,'SELECT run FROM ledger WHERE run=%s'+SHARED_READ,('0'*32,))
                c.rollback()
            print('PASS LOCK IN SHARE MODE sem grant adicional',flush=True)
        # 1/64, role DML restrictions, actual two writers and outside-list preservation.
        with fixture(64) as p:
            m,h=p.freeze(I);out_ids=[f'FICTICIO-{i:03}' for i in range(3,65)];outside=p.state(out_ids)[0]
            def probe():
                assert p.reconcile(m,h)=='indeterminado_writer_ativo' and not p._final.exists()
                recusa(lambda:p.apply(m,h))
                with p.role() as second,p.db_lease(second) as got:assert not got
                with p.role() as second:
                    q(second,'START TRANSACTION')
                    try:q(second,'UPDATE gate SET epoch=epoch+1 WHERE id=1')
                    except Exception as e:assert e.args[0]==1205
                    else:raise AssertionError('segundo writer gate não bloqueado')
            assert p.apply(m,h,probe=probe)=='commit_confirmado'
            assert p.state()==(m['post'],1,1) and p.state(out_ids)[0]==outside
            recusa(lambda:p.apply(m,h))
            with p.role() as c:
                for sql in ('DELETE FROM ledger','UPDATE ledger SET epoch=0','UPDATE origem SET fonte=fonte'):
                    try:q(c,sql)
                    except Exception as e:assert e.args[0] in (1142,1143)
                    else:raise AssertionError('role permitiu DML proibido')
            # 64-row fixture proof must use fresh run/schema; single journal per fixture.
        with fixture(64) as p:
            ids=[f'FICTICIO-{i:03}' for i in range(1,65)];m,h=p.freeze(ids);assert p.apply(m,h)=='commit_confirmado';assert p.state(ids)==(m['post'],1,1)
        print('PASS 2 writers participantes, epoch/CAS, role sem UPDATE/DELETE ledger, 64 IDs',flush=True)
        for ponto in ('after_pending','after_first_write','before_commit','after_commit'):
            with fixture() as p:
                m,h=p.freeze(I)
                try:p.apply(m,h,ponto)
                except DesconexaoSimulada:pass
                else:raise AssertionError('injeção não executada')
                # Only observations until server releases disconnected session; no write retry.
                for _ in range(20):
                    status=p.reconcile(m,h)
                    if status!='indeterminado_writer_db_ativo':break
                    time.sleep(.05)
                expected='commit_confirmado' if ponto=='after_commit' else 'sem_commit_ledger_preimage_intacta'
                assert status==expected and p.state()==((m['post'],1,1) if ponto=='after_commit' else (m['pre'],0,0))
                recusa(lambda:p.apply(m,h));print('PASS desconexão voluntária',ponto,flush=True)
        with fixture() as p:
            m,h=p.freeze(I);q(p.root,"UPDATE origem SET fonte='alterada' WHERE id='FICTICIO-002'");p.root.commit();before=p.state()
            recusa(lambda:p.apply(m,h));assert p.state()==before and not p._intent.exists()
        with fixture() as p:
            m,h=p.freeze(I)
            try:p.apply(m,h,'after_pending')
            except DesconexaoSimulada:pass
            q(p.root,"UPDATE derivado SET valor='valor fictício 1' WHERE id='FICTICIO-001'");q(p.root,"INSERT INTO derivado VALUES('FICTICIO-002','valor fictício 2')");p.root.commit()
            assert p.state()==(m['post'],0,0) and p.reconcile(m,h)=='indeterminado_sem_ledger_drift' and not p._final.exists()
        with fixture() as p:
            m,h=p.freeze(I);assert p.apply(m,h)=='commit_confirmado';q(p.root,"UPDATE derivado SET valor='manual posterior' WHERE id='FICTICIO-001'");p.root.commit();before=p.state()
            assert p.reconcile(m,h)=='commit_confirmado_drift' and p.state()==before
        with fixture() as p:
            m,h=p.freeze(I);q(p.root,'UPDATE gate SET epoch=epoch+1 WHERE id=1');p.root.commit();before=p.state()
            recusa(lambda:p.apply(m,h));assert p.state()==before and not p._intent.exists()
        with fixture() as p:
            q(p.root,"UPDATE derivado SET valor='material manual' WHERE id='FICTICIO-001'");p.root.commit();before=p.state()
            recusa(lambda:p.freeze(I));assert p.state()==before and not p._intent.exists()
        # Negative limit: even with advisory+gate held, a nonparticipant admin
        # can write other rows. This is not universal fencing. Not an apply.
        with fixture() as p:
            with p._lease() as token,p.role() as c,p.db_lease(c) as got:
                assert token is not None and got;q(c,'START TRANSACTION');assert p.gate(c)==0
                q(p.root,"UPDATE origem SET fonte='admin não participante' WHERE id='FICTICIO-003'");p.root.commit()
                assert p.gate(c)==0
            assert p.state(['FICTICIO-003'])[0][0]['origem'][1]=='admin não participante'
        print('PASS contraprova: writer não participante consegue escrever fora seleção. NO-GO produção/fencing universal.',flush=True)
        return 0
    finally:admin.close()
if __name__=='__main__':
    if not permitido():sys.exit(main())
    try:sys.exit(main())
    except Exception as e:
        print('FALHA fixture fase2:',type(e).__name__,e.args[0] if e.args and isinstance(e.args[0],int) else 'sem código',flush=True);sys.exit(1)
