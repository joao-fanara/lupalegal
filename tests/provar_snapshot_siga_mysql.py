"""CI-only MySQL 8.4 proof of an isolated synthetic SIGA promotion protocol.
No real schemas, data, network requests or production integration.
"""
import hashlib
import json
import os
import re
import secrets
import sys
import time
import unittest
from contextlib import contextmanager
from unittest.mock import patch

CI_ARMED=False
TABLES=('gen','contrato','item','preco','historico','vinculo','extracao')
DDL=(
 "CREATE TABLE gen (singleton INT PRIMARY KEY, g INT NOT NULL, sha CHAR(64) NOT NULL) ENGINE=InnoDB",
 "CREATE TABLE contrato (id INT PRIMARY KEY, g INT NOT NULL) ENGINE=InnoDB",
 "CREATE TABLE item (id INT PRIMARY KEY, cid INT NOT NULL, g INT NOT NULL, FOREIGN KEY(cid) REFERENCES contrato(id)) ENGINE=InnoDB",
 "CREATE TABLE preco (id INT PRIMARY KEY, g INT NOT NULL, FOREIGN KEY(id) REFERENCES item(id)) ENGINE=InnoDB",
 "CREATE TABLE historico (id INT PRIMARY KEY, g INT NOT NULL) ENGINE=InnoDB",
 "CREATE TABLE vinculo (id INT PRIMARY KEY, g INT NOT NULL) ENGINE=InnoDB",
 "CREATE TABLE extracao (singleton INT PRIMARY KEY, g INT NOT NULL, sha CHAR(64) NOT NULL, contratos INT NOT NULL, itens INT NOT NULL, precos INT NOT NULL) ENGINE=InnoDB",
)
OLD={'contracts':[1], 'items':[[1,1]], 'version':1}
NEW={'contracts':[2,3], 'items':[[10,2],[11,3]], 'version':2}
STAGES=('before_dml','contracts','items','prices','history','links','metadata','cas')

def allowed(argv,e):
    return (argv==['--ci-disposable'] and e.get('GITHUB_ACTIONS')=='true'
            and e.get('RUNNER_ENVIRONMENT')=='github-hosted'
            and e.get('DOERJ_HOST')=='127.0.0.1' and e.get('DOERJ_PORT')=='3306'
            and e.get('DOERJ_USER')=='root' and e.get('DOERJ_SENHA')==''
            and not e.get('DOERJ_BANCO'))

def db_name(name):
    if not isinstance(name,str) or not re.fullmatch(r'siga_snapshot_test_[0-9a-f]{16}',name):
        raise ValueError('disposable schema name required')
    return name

def guard():
    if not CI_ARMED or not allowed(['--ci-disposable'],os.environ):
        raise RuntimeError('CI gate')

def sha(data):
    return hashlib.sha256(json.dumps(data,sort_keys=True,separators=(',',':'),ensure_ascii=True).encode()).hexdigest()

def manifest(payload):
    canonical={'contracts':sorted(payload['contracts']),'items':sorted(payload['items']),'version':payload['version']}
    return {'sha':sha(canonical),'contracts':len(payload['contracts']),'items':len(payload['items']),
            'prices':len(payload['items'])}

def validate(payload,m,base):
    if payload['version'] != base+1 or manifest(payload)!=m:
        raise ValueError('manifest/version')
    cs=payload['contracts'];items=payload['items']
    if not cs or len(set(cs))!=len(cs) or not items or len({i for i,_ in items})!=len(items):
        raise ValueError('empty/duplicate')
    if any(cid not in cs for _,cid in items):
        raise ValueError('orphan')

def snap(c):
    with c.cursor() as q:
        ret={}
        for t in TABLES:
            q.execute('SELECT * FROM '+t+' ORDER BY 1')
            ret[t]=q.fetchall()
        return ret

def expected_snapshot(payload,m,historical):
    g=payload['version']
    cs=sorted(payload['contracts'])
    its=sorted(payload['items'])
    history=dict(historical)
    history.update((cid,g) for cid in cs)
    return {
        'gen':((1,g,m['sha']),),
        'contrato':tuple((cid,g) for cid in cs),
        'item':tuple((iid,cid,g) for iid,cid in its),
        'preco':tuple((iid,g) for iid,cid in its),
        'historico':tuple(sorted(history.items())),
        'vinculo':tuple((cid,g) for cid in cs),
        'extracao':((1,g,m['sha'],m['contracts'],m['items'],m['prices']),),
    }

def require_snapshot(c,expected):
    actual=snap(c)
    # Every row and column, not merely a hash of contract/item identifiers.
    if actual!=expected or sha(actual)!=sha(expected):
        raise ValueError('full snapshot/hash check')
    with c.cursor() as q:
        q.execute('SELECT @@foreign_key_checks')
        if q.fetchone()[0]!=1:raise ValueError('FK checks disabled')
        for sql in (
            'SELECT COUNT(*) FROM item i LEFT JOIN contrato c ON c.id=i.cid AND c.g=i.g WHERE c.id IS NULL',
            'SELECT COUNT(*) FROM preco p LEFT JOIN item i ON i.id=p.id AND i.g=p.g WHERE i.id IS NULL',
            'SELECT COUNT(*) FROM item i LEFT JOIN preco p ON p.id=i.id AND p.g=i.g WHERE p.id IS NULL',
            'SELECT COUNT(*) FROM vinculo v LEFT JOIN contrato c ON c.id=v.id AND c.g=v.g WHERE c.id IS NULL',
            'SELECT COUNT(*) FROM contrato c LEFT JOIN vinculo v ON v.id=c.id AND v.g=c.g WHERE v.id IS NULL',
            'SELECT COUNT(*) FROM contrato c LEFT JOIN historico h ON h.id=c.id AND h.g=c.g WHERE h.id IS NULL',
        ):
            q.execute(sql)
            if q.fetchone()[0]!=0:raise ValueError('anti-join mismatch')

def getlock(c,name,timeout):
    with c.cursor() as q:
        q.execute('SELECT GET_LOCK(%s,%s)',(name,timeout))
        return q.fetchone()[0] == 1

def unlock(c,name):
    with c.cursor() as q:
        q.execute('SELECT RELEASE_LOCK(%s)',(name,))
        if q.fetchone()[0]!=1:raise RuntimeError('lock not owned')

def signal(q,stage):
    # Synthetic SQL failure distinguishes exact error from preceding SQL error.
    q.execute("SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT=%s",('fixture failure '+stage,))

def promote(c,name,payload,m,base,fail=None,observe=None,timeout=0):
    """Prototype algorithm, not a replacement for the collectors or prices.
    Inputs staged and validated before lock; all mutations then DML on c.
    """
    validate(payload,m,base)
    if not getlock(c,name,timeout):raise TimeoutError('writer busy')
    try:
        c.begin()
        with c.cursor() as q:
            q.execute('SELECT g FROM gen WHERE singleton=1 FOR UPDATE')
            if q.fetchone()[0]!=base:raise ValueError('stale generation')
            g=base+1
            before=snap(c)
            old_payload={'contracts':[row[0] for row in before['contrato']],
                         'items':[[row[0],row[1]] for row in before['item']],
                         'version':base}
            old_m=manifest(old_payload)
            if any(not 1<=oldg<=base for cid,oldg in before['historico']):
                raise ValueError('prior history generation')
            require_snapshot(c,expected_snapshot(old_payload,old_m,before['historico']))
            expected=expected_snapshot(payload,m,before['historico'])
            def checkpoint(stage):
                if observe:observe(stage)
                if stage==fail:signal(q,stage)
            checkpoint('before_dml')
            # FK deletion order is child->parent; new insertion parent->child.
            for t in ('preco','item','contrato'):q.execute('DELETE FROM '+t)
            q.executemany('INSERT INTO contrato VALUES (%s,%s)',[(cid,g) for cid in payload['contracts']])
            checkpoint('contracts')
            q.executemany('INSERT INTO item VALUES (%s,%s,%s)',[(iid,cid,g) for iid,cid in payload['items']])
            checkpoint('items')
            q.executemany('INSERT INTO preco VALUES (%s,%s)',[(iid,g) for iid,cid in payload['items']])
            checkpoint('prices')
            # PyMySQL executemany otimiza INSERT e espera zero placeholders
            # no sufixo ON DUPLICATE KEY. A prova tem apenas duas linhas.
            for cid in payload['contracts']:
                q.execute('INSERT INTO historico VALUES (%s,%s) ON DUPLICATE KEY UPDATE g=%s',(cid,g,g))
            checkpoint('history')
            q.execute('DELETE FROM vinculo')
            q.executemany('INSERT INTO vinculo VALUES (%s,%s)',[(cid,g) for cid in payload['contracts']])
            checkpoint('links')
            q.execute('SELECT id FROM contrato ORDER BY id')
            cs=[r[0] for r in q.fetchall()]
            q.execute('SELECT id,cid FROM item ORDER BY id')
            items=[list(r) for r in q.fetchall()]
            q.execute('SELECT id FROM preco ORDER BY id')
            prices=[r[0] for r in q.fetchall()]
            if (cs!=sorted(payload['contracts']) or items!=sorted(payload['items'])
                    or prices!=sorted(i for i,cid in payload['items'])):
                raise ValueError('row/hash check')
            if manifest({'contracts':cs,'items':items,'version':g})!=m:
                raise ValueError('post-write manifest')
            q.execute('UPDATE extracao SET g=%s,sha=%s,contratos=%s,itens=%s,precos=%s WHERE singleton=1',
                      (g,m['sha'],m['contracts'],m['items'],m['prices']))
            if q.rowcount!=1:raise ValueError('metadata missing')
            checkpoint('metadata')
            q.execute('UPDATE gen SET g=%s,sha=%s WHERE singleton=1 AND g=%s',(g,m['sha'],base))
            if q.rowcount!=1:raise ValueError('CAS')
            checkpoint('cas')
            # Gate is LAST, after all observer/failure hooks and metadata CAS.
            require_snapshot(c,expected)
        c.commit()
    except BaseException:
        c.rollback()
        raise
    finally:
        unlock(c,name)

class Proof(unittest.TestCase):
    @classmethod
    def connect(cls,db=None):
        guard()
        db_name(cls.db)
        if db is not None and (db_name(db)!=cls.db or db!=getattr(cls,'owned_db',None)):
            raise ValueError('wrong/unowned disposable schema')
        import pymysql
        c=pymysql.connect(host='127.0.0.1',port=3306,user='root',password='',database=db,
                          charset='utf8mb4',autocommit=False,connect_timeout=5,read_timeout=10,write_timeout=10)
        try:
            with c.cursor() as q:
                q.execute('SELECT DATABASE()')
                if q.fetchone()[0]!=db:raise RuntimeError('wrong selected schema')
                q.execute('SELECT VERSION()')
                if not q.fetchone()[0].startswith('8.4.'):raise RuntimeError('MySQL 8.4 required')
                q.execute("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'")
                q.execute('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ')
                q.execute('SELECT @@autocommit,@@transaction_isolation,@@SESSION.sql_mode')
                ac,iso,mode=q.fetchone()
                if ac or iso!='REPEATABLE-READ' or not {'STRICT_TRANS_TABLES','NO_ZERO_DATE','NO_ZERO_IN_DATE'}<=set(mode.split(',')):
                    raise RuntimeError('session invariants')
            return c
        except BaseException:
            c.close()
            raise
    @classmethod
    def setUpClass(cls):
        guard()
        cls.db=db_name('siga_snapshot_test_'+secrets.token_hex(8))
        cls.lock=cls.db+'_writer'
        cls.admin=cls.connect()
        cls.addClassCleanup(cls.admin.close)
        with cls.admin.cursor() as q:
            q.execute('CREATE DATABASE '+cls.db+' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
        cls.owned_db=cls.db  # set only after CREATE has succeeded; never drop preexisting schema
        cls.addClassCleanup(cls.drop)
        c=cls.connect(cls.db)
        try:
            with c.cursor() as q:
                for ddl in DDL:q.execute(ddl) # OUTSIDE promotion only.
                q.execute('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s',(cls.db,))
                if dict(q.fetchall())!={t:'InnoDB' for t in TABLES}:raise RuntimeError('nontransactional table')
            c.commit()
        finally:c.close()
    @classmethod
    def drop(cls):
        guard()
        name=db_name(cls.owned_db)
        if name!=cls.db:raise RuntimeError('cleanup schema mismatch')
        cls.admin.rollback()
        with cls.admin.cursor() as q:q.execute('DROP DATABASE '+name)
        cls.admin.commit()
    def setUp(self):
        self.t0=time.perf_counter()
        self.w=self.connect(self.db);self.addCleanup(self.w.close)
        self.r=self.connect(self.db);self.addCleanup(self.r.close)
        self.other=self.connect(self.db);self.addCleanup(self.other.close)
        with self.w.cursor() as q:
            for t in ('preco','item','contrato','historico','vinculo','extracao','gen'):q.execute('DELETE FROM '+t)
            h=manifest(OLD)['sha']
            q.execute('INSERT INTO gen VALUES (1,1,%s)',(h,))
            q.execute('INSERT INTO contrato VALUES (1,1)')
            q.execute('INSERT INTO item VALUES (1,1,1)')
            q.execute('INSERT INTO preco VALUES (1,1)')
            q.execute('INSERT INTO historico VALUES (1,1)')
            q.execute('INSERT INTO vinculo VALUES (1,1)')
            q.execute('INSERT INTO extracao VALUES(1,1,%s,1,1,1)',(h,))
        self.w.commit()
        self.old=snap(self.r);self.r.rollback()
    def tearDown(self):
        print('fixture_seconds',self._testMethodName,round(time.perf_counter()-self.t0,4))
    def fresh(self):
        self.r.rollback()
        s=snap(self.r);self.r.rollback();return s
    def test_every_sql_failure_rolls_back(self):
        import pymysql
        for stage in STAGES:
            with self.subTest(stage=stage):
                with self.assertRaises(pymysql.MySQLError) as e:
                    promote(self.w,self.lock,NEW,manifest(NEW),1,fail=stage)
                self.assertEqual(e.exception.args,(1644,'fixture failure '+stage))
                self.assertEqual(self.fresh(),self.old)
                self.assertTrue(getlock(self.other,self.lock,0))
                unlock(self.other,self.lock)
    def test_hash_count_orphan_duplicate_empty_rejected(self):
        cases=[(NEW,dict(manifest(NEW),sha='0'*64)),(NEW,dict(manifest(NEW),items=9))]
        for payload in ({'contracts':[2],'items':[[1,4]],'version':2},
                        {'contracts':[2,2],'items':[[1,2]],'version':2},
                        {'contracts':[2],'items':[[1,2],[1,2]],'version':2},
                        {'contracts':[2],'items':[],'version':2}):
            cases.append((payload,manifest(payload)))
        for p,m in cases:
            with self.subTest(payload=p):
                with self.assertRaises(ValueError):promote(self.w,self.lock,p,m,1)
                self.assertEqual(self.fresh(),self.old)
    def test_post_write_manifest_detects_synthetic_corruption(self):
        def mutate(stage):
            if stage=='prices':
                with self.w.cursor() as q:q.execute('DELETE FROM preco WHERE id=11')
        # Every SQL statement succeeded; only final projection check must reject.
        with self.assertRaisesRegex(ValueError,'row/hash check'):
            promote(self.w,self.lock,NEW,manifest(NEW),1,observe=mutate)
        self.assertEqual(self.fresh(),self.old)
    def test_all_tables_corruption_after_cas_rolls_back(self):
        mutations=(
            'UPDATE contrato SET g=999 WHERE id=2',
            'UPDATE item SET g=999 WHERE id=10',
            'UPDATE preco SET g=999 WHERE id=10',
            'DELETE FROM historico WHERE id=1',
            'UPDATE historico SET g=999 WHERE id=2',
            'UPDATE vinculo SET g=999 WHERE id=2',
            'DELETE FROM vinculo WHERE id=3',
            'UPDATE extracao SET contratos=999 WHERE singleton=1',
            "UPDATE extracao SET sha=REPEAT('0',64) WHERE singleton=1",
            'UPDATE gen SET g=999 WHERE singleton=1',
            "UPDATE gen SET sha=REPEAT('0',64) WHERE singleton=1",
        )
        for sql in mutations:
            with self.subTest(sql=sql):
                def mutate(stage):
                    if stage=='cas':
                        with self.w.cursor() as q:q.execute(sql)
                with self.assertRaisesRegex(ValueError,'full snapshot/hash check'):
                    promote(self.w,self.lock,NEW,manifest(NEW),1,observe=mutate)
                self.assertEqual(self.fresh(),self.old)

    def test_pinned_reader_and_fresh_after_commit(self):
        # Pin a REPEATABLE READ transaction before writer begins.
        self.r.rollback();self.r.begin()
        self.assertEqual(snap(self.r),self.old)
        reader2=self.connect(self.db);self.addCleanup(reader2.close)
        def observed(stage):
            self.assertEqual(snap(self.r),self.old)
            # Independent unpinned reader begins a fresh transaction mid-write.
            reader2.rollback();reader2.begin()
            self.assertEqual(snap(reader2),self.old)
            reader2.rollback()
        promote(self.w,self.lock,NEW,manifest(NEW),1,observe=observed)
        self.assertEqual(snap(self.r),self.old)
        new=self.fresh()
        self.assertEqual(snap(reader2),new);reader2.rollback()
        self.assertEqual(new['gen'],((1,2,manifest(NEW)['sha']),))
        self.assertEqual(new['extracao'],((1,2,manifest(NEW)['sha'],2,2,2),))
        self.assertEqual(new['contrato'],((2,2),(3,2)))
        self.assertEqual(new['item'],((10,2,2),(11,3,2)))
        self.assertEqual(new['preco'],((10,2),(11,2)))
        self.assertEqual(new['historico'],((1,1),(2,2),(3,2)))
        self.assertEqual(new['vinculo'],((2,2),(3,2)))
    def test_history_existing_contract_upsert(self):
        payload={'contracts':[1,2],'items':[[10,1],[11,2]],'version':2}
        m=manifest(payload)
        promote(self.w,self.lock,payload,m,1)
        actual=self.fresh()
        self.assertEqual(actual,expected_snapshot(payload,m,self.old['historico']))
        self.assertEqual(actual['historico'],((1,2),(2,2)))

    def test_second_connection_lock_timeout_and_stale_cas(self):
        # Interleaved sessions: hold lock while first promotion is in flight;
        # second session attempts independently. Then CAS blocks its stale base.
        seen=[]
        def busy(stage):
            if stage=='contracts':
                with self.assertRaises(TimeoutError):
                    promote(self.other,self.lock,NEW,manifest(NEW),1)
                seen.append(stage)
                self.assertEqual(self.fresh(),self.old)
        promote(self.w,self.lock,NEW,manifest(NEW),1,observe=busy)
        self.assertEqual(seen,['contracts'])
        new=self.fresh()
        with self.assertRaises(ValueError):promote(self.other,self.lock,NEW,manifest(NEW),1)
        self.assertEqual(self.fresh(),new)
    def test_uncommitted_connection_loss_and_recovery_query(self):
        # Close a separate connection with uncommitted DML after acquiring lock.
        # No server KILL privilege needed; TCP close rolls back transaction and lock.
        loser=self.connect(self.db)
        self.assertTrue(getlock(loser,self.lock,0));loser.begin()
        with loser.cursor() as q:q.execute('DELETE FROM preco')
        loser.close()
        # Bounded wait on synchronous server-side disconnect cleanup.
        self.assertTrue(getlock(self.other,self.lock,2));unlock(self.other,self.lock)
        self.assertEqual(self.fresh(),self.old)
        # Simulate caller losing acknowledgement AFTER actual committed write.
        promote(self.w,self.lock,NEW,manifest(NEW),1)
        # The original caller's result is deliberately not used; independent
        # connection queries the committed manifest as a recovery decision.
        recovery=self.connect(self.db);self.addCleanup(recovery.close)
        self.assertEqual(snap(recovery)['gen'],((1,2,manifest(NEW)['sha']),))
        recovery.rollback()
        with self.assertRaises(ValueError):promote(recovery,self.lock,NEW,manifest(NEW),1)

if __name__=='__main__':
    if not allowed(sys.argv[1:],os.environ):sys.exit('CI disposable gate')
    CI_ARMED=True
    unittest.main(argv=[sys.argv[0]],verbosity=2)
