"""Fixture-only SQL proof. SQLite simulates, Percona runner injects real DB factory."""
from __future__ import annotations
import json
import hashlib
import sqlite3
import tempfile
import unittest
from pathlib import Path
from contextlib import contextmanager
from unittest.mock import patch
# Pin trusted extracted candidate before importing it.
assert hashlib.sha256((Path(__file__).parent/'core_candidate.py').read_bytes()).hexdigest() == '3935f8da474226bb76ed4f9ea386a4df352535a96cfb6f54c99902153900f7cc'
import core_candidate as core

class Adapter:
    def __init__(self, db):
        self.db=db
        self.cur=None
    @contextmanager
    def cursor(self):
        self.cur=self.db.cursor()
        try: yield self
        finally: self.cur.close()
    def execute(self, sql, args=()):
        return self.cur.execute(sql.replace('%s','?').replace('NOW()','CURRENT_TIMESTAMP'),args)
    def fetchone(self):
        return self.cur.fetchone()
    def commit(self): self.db.commit()
    def rollback(self): self.db.rollback()
    def close(self): self.db.close()

class LostAck:
    def __init__(self, conn, after):
        self.conn=conn
        self.after=after
    def cursor(self): return self.conn.cursor()
    def commit(self):
        if self.after: self.conn.commit()
        raise RuntimeError('fixture: commit ACK indeterminado')
    def rollback(self): self.conn.rollback()
    def close(self): self.conn.close()

class Cases:
    """Use exact core functions, but injected identity/decision and existing edition."""
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.fila=Path(self.tmp.name)
        self.novo=self.fila/'2099-01-01-ficticio-1.novo'
        self.final=self.novo.with_suffix('.json')
        self.seed()
        self.reg=[dict(data_pub='2099-01-01',caderno='ficticio',id_ioerj='FICTICIO-X',
                       fronteira_incerta=True)]
        self.prior=self.read()
        self.assertEqual(self.prior[1],'FICTICIO-X')
        self.assertIsNotNone(self.prior[0])
        for k,v in dict(ligar=self.connect, aplicar=lambda records,fila:records,
                        gravar_edicao=lambda c,r,pdf,**kw:1,
                        nome_da_edicao=lambda r:'2099-01-01-ficticio-1').items():
            p=patch.object(core,k,v,create=True)
            p.start()
            self.addCleanup(p.stop)
    def read(self):
        c=self.connect()
        try:
            with c.cursor() as cur:
                cur.execute('SELECT e.extraido_em,a.id_ioerj FROM edicoes e JOIN atos a ON a.edicao_id=e.id WHERE e.id=1')
                return cur.fetchone()
        finally: c.close()
    def load(self, failure=None):
        core._exigir_fila_sem_pendencia(self.fila)
        with core._transacao() as (c,notes):
            result=core._gravar_registros(c,self.reg,None,trava_guid_oficial=True,fila=self.fila,anotacoes=notes)
            self.assertEqual(result,(0,0,0,1))
            if failure: raise failure
    def test_commit_normal_retains_and_pending_stamp(self):
        self.load()
        self.assertEqual(self.read(),(None,'FICTICIO-X'))
        self.assertEqual(json.loads(self.final.read_text())['situacao'],'aberta')
        self.assertFalse(self.novo.exists())
    def test_ack_after_commit_pending_and_replay_refused(self):
        with patch.object(core,'ligar',lambda:LostAck(self.connect(),True)):
            with self.assertRaises(RuntimeError): self.load()
        self.assertEqual(self.read(),(None,'FICTICIO-X'))
        self.assertTrue(self.novo.exists())
        old=self.novo.read_bytes()
        with patch.object(core,'ligar',side_effect=AssertionError('not connect')):
            with self.assertRaises(core.FilaDeRetencao): self.load()
        self.assertEqual(self.novo.read_bytes(),old)
        self.assertFalse(self.final.exists())
    def test_ack_before_commit_blocks_even_rollback(self):
        with patch.object(core,'ligar',lambda:LostAck(self.connect(),False)):
            with self.assertRaises(RuntimeError): self.load()
        self.assertEqual(self.read(),self.prior)
        self.assertTrue(self.novo.exists())
        with self.assertRaises(core.FilaDeRetencao): self.load()
    def test_precommit_failure_retry_preserves_stamp(self):
        with self.assertRaises(ValueError): self.load(ValueError('precommit'))
        self.assertEqual(self.read(),self.prior)
        self.assertFalse(self.novo.exists())
        self.load()
        self.assertEqual(self.read(),(None,'FICTICIO-X'))
    def test_rename_failure_blocks_replay(self):
        with patch.object(core.os,'replace',side_effect=OSError('fixture rename')):
            with self.assertRaises(OSError): self.load()
        self.assertEqual(self.read(),(None,'FICTICIO-X'))
        self.assertTrue(self.novo.exists())
        with self.assertRaises(core.FilaDeRetencao): self.load()

class SQLite(Cases,unittest.TestCase):
    def connect(self):
        return Adapter(sqlite3.connect(str(self.fila/'fixture.sqlite')))
    def seed(self):
        c=self.connect()
        with c.cursor() as q:
            q.execute('CREATE TABLE edicoes (id INTEGER PRIMARY KEY, extraido_em TEXT)')
            q.execute('CREATE TABLE atos (id INTEGER PRIMARY KEY, edicao_id INTEGER, id_ioerj TEXT)')
            q.execute("INSERT INTO edicoes VALUES (1,'2099-01-01 01:00:00')")
            q.execute("INSERT INTO atos VALUES (1,1,'FICTICIO-X')")
        c.commit()
        c.close()
if __name__=='__main__': unittest.main(verbosity=2)
