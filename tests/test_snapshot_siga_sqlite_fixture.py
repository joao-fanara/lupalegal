"""Prova isolada. SQLite memória; nenhuma credencial, rede ou banco real."""
import hashlib
import json
import sqlite3
import unittest

TABLES = ('gen','c','i','p','history')
PAYLOAD = {'contracts':[2], 'items':[[2,2]], 'version':2}

def sha(data):
    return hashlib.sha256(json.dumps(data, sort_keys=True).encode()).hexdigest()

def snap(db):
    return tuple(db.execute('SELECT * FROM '+t+' ORDER BY 1').fetchall() for t in TABLES)

class Snapshot(unittest.TestCase):
    def setUp(self):
        uri = 'file:siga-prova?mode=memory&cache=shared'
        self.w = sqlite3.connect(uri, uri=True, isolation_level=None)
        self.r = sqlite3.connect(uri, uri=True, isolation_level=None)
        self.w.executescript("""
        CREATE TABLE gen(id INTEGER PRIMARY KEY, sha TEXT);
        INSERT INTO gen VALUES(1,'old');
        CREATE TABLE c(id INTEGER PRIMARY KEY,g INTEGER);
        CREATE TABLE i(id INTEGER PRIMARY KEY,cid INTEGER,g INTEGER);
        CREATE TABLE p(id INTEGER PRIMARY KEY,g INTEGER);
        CREATE TABLE history(id INTEGER PRIMARY KEY,g INTEGER);
        INSERT INTO c VALUES(1,1); INSERT INTO i VALUES(1,1,1);
        INSERT INTO p VALUES(1,1); INSERT INTO history VALUES(1,1);
        """)
        self.old = snap(self.r)
    def tearDown(self):
        self.r.close()
        self.w.close()
    def promote(self,d,m,b,fail=None):
        if sha(d)!=m or any(cid not in d['contracts'] for _,cid in d['items']):
            raise ValueError('validation')
        self.w.execute('BEGIN IMMEDIATE')
        try:
            if self.w.execute('SELECT id FROM gen').fetchone()[0]!=b:
                raise ValueError('stale')
            g=b+1
            stages=[('c',[(cid,g) for cid in d['contracts']]),
                    ('i',[(iid,cid,g) for iid,cid in d['items']]),
                    ('p',[(iid,g) for iid,cid in d['items']]),
                    ('history',[(cid,g) for cid in d['contracts']])]
            for t,rows in stages:
                if t!='history':
                    self.w.execute('DELETE FROM '+t)
                self.w.executemany('INSERT INTO '+t+' VALUES('+','.join('?'*len(rows[0]))+')',rows)
                try:
                    observed=snap(self.r)
                except sqlite3.OperationalError as e:
                    self.assertIn('locked',str(e))
                else:
                    self.assertEqual(observed,self.old)
                if t==fail:
                    raise RuntimeError(t)
            self.w.execute('UPDATE gen SET id=?,sha=?',(g,m))
            self.w.commit()
        except BaseException:
            self.w.rollback()
            raise
    def fail_stage(self,t):
        with self.assertRaises(RuntimeError):
            self.promote(PAYLOAD,sha(PAYLOAD),1,t)
        self.assertEqual(snap(self.r),self.old)
    def test_01_contract_rollback(self): self.fail_stage('c')
    def test_02_item_rollback(self): self.fail_stage('i')
    def test_03_price_rollback(self): self.fail_stage('p')
    def test_04_history_rollback(self): self.fail_stage('history')
    def test_05_manifest_mismatch(self):
        bad={'contracts':[2],'items':[[2,1]],'version':2}
        with self.assertRaises(ValueError): self.promote(bad,sha(PAYLOAD),1)
        self.assertEqual(snap(self.r),self.old)
    def test_06_orphan(self):
        bad={'contracts':[2],'items':[[2,1]],'version':2}
        with self.assertRaises(ValueError): self.promote(bad,sha(bad),1)
        self.assertEqual(snap(self.r),self.old)
    def test_07_atomic_commit(self):
        m=sha(PAYLOAD)
        self.promote(PAYLOAD,m,1)
        new=snap(self.r)
        self.assertEqual(new[0],[(2,m)])
        self.assertTrue(all(rows[-1][-1]==2 for rows in new[1:]))
    def test_08_stale_writer(self):
        m=sha(PAYLOAD)
        self.promote(PAYLOAD,m,1)
        new=snap(self.r)
        with self.assertRaises(ValueError): self.promote(PAYLOAD,m,1)
        self.assertEqual(snap(self.r),new)

if __name__=='__main__':
    unittest.main(verbosity=2)
