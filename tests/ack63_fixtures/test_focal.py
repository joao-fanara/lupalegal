import hashlib
import json
import os
import tempfile
import unittest
from pathlib import Path
from datetime import datetime, timezone
from contextlib import contextmanager
from unittest.mock import patch
import re
assert hashlib.sha256(Path(__file__).with_name("doerj_journal.py").read_bytes()).hexdigest()=="08e5b4b2aeb5b027db2efe27b4027c74c6eadacb63c885def91d0fa833d79e8b"
import doerj_journal as j

class Cursor:
    rowcount=1
    def __init__(self, conn): self.c=conn
    def __enter__(self): return self
    def __exit__(self,*args): return False
    def execute(self, sql, args=()):
        self.c.sql.append((sql,args))
    def fetchone(self): return None

class Conn:
    def __init__(self, fail=None): self.sql=[]; self.fail=fail; self.committed=False; self.rollbacked=False
    def cursor(self): return Cursor(self)
    def commit(self):
        self.committed=True
        if self.fail=="ack": raise OSError("ACK perdido")
    def rollback(self): self.rollbacked=True
    def close(self): pass

def ns(conn):
    env={"contextmanager":contextmanager,"Path":Path,"os":os,"json":json,"re":re,
         "datetime":datetime,"timezone":timezone,"FilaDeRetencao":ValueError,
         "ligar":lambda:conn,"nome_da_edicao":lambda r:f"{r['data_pub']}-{r['caderno']}-{r.get('sequencia') or 1}",
         "aplicar":lambda rs,f:rs,"gravar_edicao":lambda *a,**kw:1,
         "identificador_disponivel":lambda *a:"XYZ", "ano_de":lambda r:2099, "apelido":lambda s:s}
    data=Path(__file__).with_name("runtime_candidate_fragment.py").read_bytes()
    assert hashlib.sha256(data).hexdigest()=="ccc4c33fd713386bce5c742ac07bcc25f554c79e130dcd43373d0b15e86bc4c4"
    exec(compile("from __future__ import annotations\n"+data.decode(),"focal-fragment","exec"),env)
    return env

def registros(**kw): return [{"data_pub":"2099-01-01","caderno":"xyz","sequencia":1,"id_ioerj":"XYZ", **kw}]

class TestFocal(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory(); self.addCleanup(self.tmp.cleanup)
        self.fila=Path(self.tmp.name)
        self.journal=self.fila/".carga-pendente.json"
        self.novo=self.fila/"2099-01-01-xyz-1.novo"
        self.dest=self.novo.with_suffix(".json")
    def execute(self,conn,rs):
        e=ns(conn)
        with e["_transacao"](self.fila,[rs]) as (c, anot):
            self.assertTrue(self.journal.exists())
            return e["_gravar_registros"](c,rs,None,trava_guid_oficial=False,fila=self.fila,anotacoes=anot)
    def test_limpa(self):
        conn=Conn(); self.execute(conn,registros())
        self.assertFalse(self.journal.exists()); self.assertFalse(self.novo.exists())
        self.assertEqual(json.loads(self.dest.read_text())["situacao"],"fechada")
        self.assertTrue(conn.committed)
        self.assertTrue(any("extraido_em = NOW()" in s for s,a in conn.sql))
        self.assertTrue(conn.sql[-1][0].startswith("INSERT INTO carga_journal_lote"))
    def test_retida(self):
        conn=Conn(); self.execute(conn,registros(fronteira_incerta=True))
        self.assertEqual(json.loads(self.dest.read_text())["situacao"],"aberta")
        self.assertTrue(any("extraido_em = NULL" in s for s,a in conn.sql))
    def test_ack_limpa(self):
        conn=Conn("ack")
        with self.assertRaises(OSError): self.execute(conn,registros())
        self.assertTrue(self.journal.exists()); self.assertTrue(self.novo.exists())
        self.assertTrue(conn.committed); self.assertTrue(conn.rollbacked)
        with self.assertRaises(j.CargaPendente): self.execute(Conn(),registros())
    def test_ack_retida(self):
        with self.assertRaises(OSError): self.execute(Conn("ack"),registros(fronteira_incerta=True))
        self.assertTrue(self.journal.exists()); self.assertTrue(self.novo.exists())
        self.assertEqual(json.loads(self.novo.read_text())["situacao"],"aberta")
    def test_sem_id(self):
        conn=Conn()
        with self.assertRaises(ValueError): self.execute(conn,registros(id_ioerj=None))
        self.assertFalse(conn.committed); self.assertTrue(self.journal.exists())
        self.assertFalse(any("extraido_em = NOW()" in s for s,a in conn.sql))
    def test_fila_preexistente(self):
        self.novo.write_text("XYZ")
        with self.assertRaises(j.CargaPendente): self.execute(Conn(),registros())
        self.assertEqual(self.novo.read_text(),"XYZ")
    def test_sem_fila(self):
        with self.assertRaises(j.CargaPendente):
            with j.preparar(None,[registros()]): self.fail()
    def test_lote_duplicado(self):
        with self.assertRaises(j.CargaPendente):
            with j.preparar(self.fila,[registros(),registros()]): self.fail()
        self.assertFalse(self.journal.exists())
    def test_sem_anotacao(self):
        conn=Conn(); e=ns(conn)
        with self.assertRaises(j.CargaPendente):
            with e["_transacao"](self.fila,[registros()]): pass
        self.assertFalse(conn.committed); self.assertTrue(self.journal.exists())

    def test_exclusive_nooverwrite(self):
        self.novo.write_bytes(b"FICTICIO")
        with self.assertRaises(FileExistsError): j.criar_exclusivo(self.novo,{"fake":1})
        self.assertEqual(self.novo.read_bytes(),b"FICTICIO")
    def test_fsync_failure_keeps_intent(self):
        conn=Conn()
        with patch.object(os,"fsync",side_effect=OSError("fsync fictício")):
            with self.assertRaises(OSError):self.execute(conn,registros())
        self.assertEqual(conn.sql,[]);self.assertFalse(conn.committed)
        self.assertTrue(self.journal.exists())
        with self.assertRaises(j.CargaPendente):self.execute(Conn(),registros())
    def test_same_folder_flock_refuses_competing_writer(self):
        with j.preparar(self.fila,[registros()]):
            old=self.journal.read_bytes()
            with self.assertRaises(BlockingIOError):
                with j.preparar(self.fila,[registros()]):self.fail("concurrent writer reached journal")
            self.assertEqual(self.journal.read_bytes(),old)
        self.assertFalse(self.journal.exists())

if __name__=="__main__": unittest.main()
