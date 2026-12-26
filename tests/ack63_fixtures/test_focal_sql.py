"""Only fictional minimal schema: same exact candidate fragment and journal helper."""
import json
import hashlib
import re
import sqlite3
import tempfile
import unittest
from pathlib import Path
from contextlib import contextmanager
from unittest.mock import patch
import test_focal as focal
import doerj_journal as journal

TABLES=("ato_ramo","ato_natureza","ato_corpo","atos","edicoes","carga_journal_lote")
DDL=(
"CREATE TABLE edicoes (id INT PRIMARY KEY, extraido_em DATETIME NULL) ENGINE=InnoDB",
"""CREATE TABLE atos (id VARCHAR(191) PRIMARY KEY, edicao_id INT NOT NULL, id_ioerj VARCHAR(64),
tipo VARCHAR(40), numero VARCHAR(40), ano INT, data_ato DATE, data_pub DATE, orgao VARCHAR(191),
orgao_slug VARCHAR(191), unidade VARCHAR(191), unidade_slug VARCHAR(191), e_cti INT, confianca INT,
porque_cti VARCHAR(80), entidade_sistema VARCHAR(191), processo VARCHAR(191), ementa TEXT,
ementa_inferida INT,cabecalho TEXT,rotulo VARCHAR(191),reconhecido INT,atos_no_texto INT,
pagina VARCHAR(8),documentos_ocultados INT, UNIQUE(edicao_id,id_ioerj)) ENGINE=InnoDB""",
"CREATE TABLE ato_corpo (ato_id VARCHAR(191) PRIMARY KEY, texto TEXT) ENGINE=InnoDB",
"CREATE TABLE ato_natureza (ato_id VARCHAR(191), natureza VARCHAR(64), origem VARCHAR(32) DEFAULT 'automatico', PRIMARY KEY(ato_id,natureza,origem)) ENGINE=InnoDB",
"CREATE TABLE ato_ramo (ato_id VARCHAR(191), ramo VARCHAR(64), origem VARCHAR(32) DEFAULT 'automatico', PRIMARY KEY(ato_id,ramo,origem)) ENGINE=InnoDB",
"CREATE TABLE carga_journal_lote (op CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, plano CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL) ENGINE=InnoDB",
)

class SQLiteAdapter:
    def __init__(self,db): self.db=db; self.cur=None
    @contextmanager
    def cursor(self):
        self.cur=self.db.cursor()
        try: yield self
        finally: self.cur.close()
    def execute(self,sql,args=()):
        return self.cur.execute(sql.replace("%s","?").replace("NOW()","CURRENT_TIMESTAMP").replace("INSERT IGNORE","INSERT OR IGNORE").replace(" ENGINE=InnoDB","").replace(" CHARACTER SET ascii COLLATE ascii_bin",""),args)
    def fetchone(self): return self.cur.fetchone()
    def fetchall(self): return self.cur.fetchall()
    @property
    def rowcount(self): return self.cur.rowcount
    def commit(self): self.db.commit()
    def rollback(self): self.db.rollback()
    def close(self): self.db.close()

class InjectAck:
    def __init__(self,c,after): self.c=c; self.after=after; self.rollbacked=False
    def cursor(self): return self.c.cursor()
    def commit(self):
        if self.after: self.c.commit()
        raise OSError("ACK fictício indeterminado")
    def rollback(self): self.c.rollback();self.rollbacked=True
    def close(self): self.c.close()

class FocalCases:
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory();self.addCleanup(self.tmp.cleanup)
        self.fila=Path(self.tmp.name)
        self.pending=self.fila/".carga-pendente.json"
        self.novo=self.fila/"2099-01-01-xyz-1.novo"
        self.final=self.novo.with_suffix(".json")
        self.seed()
        self.pre=self.snapshot()
    def seed(self):
        c=self.connect()
        try:
            with c.cursor() as q:
                for t in TABLES:q.execute(f"DROP TABLE IF EXISTS {t}")
                for sql in DDL:q.execute(sql)
                q.execute("INSERT INTO edicoes VALUES (1,'2099-01-01 01:00:00'),(2,'2099-01-02 01:00:00')")
                q.execute("INSERT INTO atos(id,edicao_id,id_ioerj,ementa) VALUES ('XYZ',1,'XYZ','ANTERIOR FICTICIO')")
                q.execute("INSERT INTO ato_corpo VALUES ('XYZ','ANTERIOR FICTICIO')")
                q.execute("INSERT INTO ato_natureza VALUES ('XYZ','MANUAL-FICTICIO','humano')")
            c.commit()
        finally:c.close()
    def snapshot(self,with_marker=True):
        c=self.connect()
        try:
            with c.cursor() as q:
                allrows={}
                for t in TABLES:
                    if t=="carga_journal_lote" and not with_marker:continue
                    ordem="1,2,3" if t in ("ato_natureza","ato_ramo") else "1"
                    q.execute(f"SELECT * FROM {t} ORDER BY {ordem}")
                    allrows[t]=q.fetchall()
                return allrows
        finally:c.close()
    def records(self,**kw):return focal.registros(**{"texto":"NOVO FICTICIO","ementa":"NOVO FICTICIO","naturezas":["AUTO-FICTICIO"],**kw})
    def executar(self,groups,ack=None,raise_before=False,fail_marker=False):
        c=None;meta=None
        # Only open the DB after preparar has obtained exclusive journal, as actual runtime.
        e=focal.ns(None)
        e["gravar_edicao"]=lambda c,r,pdf,**kw:1 if r["data_pub"]=="2099-01-01" else 2
        e["identificador_disponivel"]=lambda c,r:"XYZ-2" if r["data_pub"]=="2099-01-02" else "XYZ"
        self.ack_wrapper=None
        def connect():
            self.assertTrue(self.pending.exists())
            conn=self.connect()
            if ack is not None:
                self.ack_wrapper=InjectAck(conn,ack);return self.ack_wrapper
            return conn
        e["ligar"]=connect
        with e["_transacao"](self.fila,groups) as (q,notes):
            self.intent=json.loads(self.pending.read_text())
            self.assertRegex(self.intent["op"],r"^[0-9a-f]{32}$")
            expected=sorted(f"{rs[0]['data_pub']}-{rs[0]['caderno']}-{rs[0]['sequencia']}" for rs in groups)
            self.assertEqual(self.intent["edicoes"],expected)
            self.assertEqual(self.intent["plano"],hashlib.sha256(json.dumps(expected,separators=(",",":")).encode()).hexdigest())
            for rs in groups:
                e["_gravar_registros"](q,rs,None,trava_guid_oficial=False,fila=self.fila,anotacoes=notes)
            if raise_before:raise ValueError("falha fictícia antes do commit")
    def marker(self,snapshot):
        self.assertEqual(snapshot["carga_journal_lote"],((self.intent["op"],self.intent["plano"]),) if isinstance(snapshot["carga_journal_lote"],tuple) else [(self.intent["op"],self.intent["plano"])])
    def receipt(self,expected):
        self.assertEqual(json.loads(self.novo.read_text())["situacao"],expected)
        self.assertEqual(json.loads(self.pending.read_text()),self.intent)
        before=self.snapshot()
        with self.assertRaises(journal.CargaPendente):self.executar([self.records()])
        self.assertEqual(self.snapshot(),before)
    def test_clean_commit_marker_and_cleanup(self):
        self.executar([self.records()]);after=self.snapshot()
        self.marker(after)
        self.assertNotEqual(after["edicoes"][0][1],self.pre["edicoes"][0][1])
        self.assertIsNotNone(after["edicoes"][0][1])
        self.assertEqual(after["ato_corpo"][0][1],"NOVO FICTICIO")
        self.assertEqual(set(tuple(r) for r in after["ato_natureza"]),{("XYZ","MANUAL-FICTICIO","humano"),("XYZ","AUTO-FICTICIO","automatico")})
        self.assertFalse(self.pending.exists());self.assertFalse(self.novo.exists())
        self.assertEqual(json.loads(self.final.read_text())["situacao"],"fechada")
    def test_retained_commit_marker_null_stamp_and_no_body_change(self):
        self.executar([self.records(fronteira_incerta=True)]);after=self.snapshot()
        self.marker(after)
        self.assertIsNone(after["edicoes"][0][1])
        for t in ("atos","ato_corpo","ato_natureza","ato_ramo"):self.assertEqual(after[t],self.pre[t])
        self.assertEqual(json.loads(self.final.read_text())["situacao"],"aberta")
        self.assertFalse(self.pending.exists())
    def test_ack_before_marker_and_data_rolled_back(self):
        with self.assertRaises(OSError): self.executar([self.records()],ack=False)
        self.assertTrue(self.ack_wrapper.rollbacked)
        self.assertEqual(self.snapshot(),self.pre)
        self.receipt("fechada")
    def test_ack_after_marker_and_data_committed(self):
        with self.assertRaises(OSError): self.executar([self.records()],ack=True)
        self.assertTrue(self.ack_wrapper.rollbacked)
        after=self.snapshot();self.marker(after)
        self.assertEqual(after["ato_corpo"][0][1],"NOVO FICTICIO")
        self.receipt("fechada")
    def test_ack_retained_after_marker_null_stamp(self):
        with self.assertRaises(OSError): self.executar([self.records(fronteira_incerta=True)],ack=True)
        after=self.snapshot();self.marker(after)
        self.assertIsNone(after["edicoes"][0][1])
        self.assertEqual(after["ato_corpo"],self.pre["ato_corpo"])
        self.receipt("aberta")
    def test_missing_id_aborts_preserving_preimage(self):
        with self.assertRaises(ValueError): self.executar([self.records(id_ioerj=None)])
        self.assertEqual(self.snapshot(),self.pre)
        self.assertTrue(self.pending.exists());self.assertFalse(self.novo.exists())
        with self.assertRaises(journal.CargaPendente): self.executar([self.records()])
    def test_retained_without_id_is_not_clean(self):
        self.executar([self.records(id_ioerj=None,fronteira_incerta=True)])
        after=self.snapshot();self.marker(after);self.assertIsNone(after["edicoes"][0][1])
        self.assertEqual(after["ato_corpo"],self.pre["ato_corpo"])
        self.assertEqual(json.loads(self.final.read_text())["situacao"],"aberta")
    def test_partial_rename_keeps_journal_and_blocks_replay(self):
        original=__import__('os').replace
        def replace(src,dest):
            if Path(src).stem=="2099-01-02-xyz-1":raise OSError("rename fictício")
            return original(src,dest)
        with patch("os.replace",side_effect=replace):
            with self.assertRaises(OSError):self.executar([self.records(),self.records(data_pub="2099-01-02",id_ioerj="XYZ-2")])
        after=self.snapshot();self.marker(after)
        self.assertTrue(self.pending.exists());self.assertTrue(self.final.exists())
        self.assertTrue((self.fila/"2099-01-02-xyz-1.novo").exists())
        with self.assertRaises(journal.CargaPendente):self.executar([self.records()])
    def test_marker_table_missing_rolls_back_data(self):
        c=self.connect()
        try:
            with c.cursor() as q:q.execute("DROP TABLE carga_journal_lote")
            c.commit()
        finally:c.close()
        before=self.snapshot(False)
        with self.assertRaises(Exception) as caught:self.executar([self.records()])
        e=caught.exception
        self.assertTrue((isinstance(e,sqlite3.OperationalError) and str(e)=="no such table: carga_journal_lote") or (e.args and type(e.args[0]) is int and e.args[0]==1146), "expected missing marker table")
        self.assertEqual(self.snapshot(False),before)
        self.assertTrue(self.pending.exists());self.assertTrue(self.novo.exists())
    def test_precommit_exception_keeps_preimage_and_evidence(self):
        with self.assertRaises(ValueError):self.executar([self.records()],raise_before=True)
        self.assertEqual(self.snapshot(),self.pre)
        self.receipt("fechada")

class SQLite(FocalCases,unittest.TestCase):
    def connect(self):return SQLiteAdapter(sqlite3.connect(str(self.fila/"focal.sqlite")))
if __name__=="__main__":unittest.main(verbosity=2)
