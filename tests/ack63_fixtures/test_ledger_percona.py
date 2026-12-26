"""CI-only proof. Connection and schema injected solely after exact guard attestation."""
from __future__ import annotations
import hashlib
import json
import secrets
import tempfile
import unittest
from pathlib import Path
import re
import os
import stat
import fcntl
from contextlib import contextmanager

TABLES=("edicoes","atos","ato_corpo","ato_natureza","ato_ramo")
DDL=(
"CREATE TABLE edicoes(id INT PRIMARY KEY,extraido_em VARCHAR(32)) ENGINE=InnoDB",
"CREATE TABLE atos(id VARCHAR(32) PRIMARY KEY,edicao_id INT,metadado VARCHAR(100)) ENGINE=InnoDB",
"CREATE TABLE ato_corpo(ato_id VARCHAR(32) PRIMARY KEY,texto VARCHAR(100)) ENGINE=InnoDB",
"CREATE TABLE ato_natureza(ato_id VARCHAR(32),natureza VARCHAR(32),origem VARCHAR(32),PRIMARY KEY(ato_id,natureza,origem)) ENGINE=InnoDB",
"CREATE TABLE ato_ramo(ato_id VARCHAR(32),ramo VARCHAR(32),origem VARCHAR(32),PRIMARY KEY(ato_id,ramo,origem)) ENGINE=InnoDB",
"""CREATE TABLE carga_guard(id TINYINT UNSIGNED PRIMARY KEY, geracao CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, epoch BIGINT UNSIGNED NOT NULL, pendente CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL, fase ENUM('LIVRE','PREPARED','COMMITTED','SEALED') NOT NULL, geracao_publicada BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB""",
"""CREATE TABLE carga_ledger(op CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, geracao CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, epoch BIGINT UNSIGNED NOT NULL, plano CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, antes CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, depois CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, registrado_em TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), UNIQUE KEY carga_ledger_epoch (geracao,epoch)) ENGINE=InnoDB""",
)
def h(x):
    return hashlib.sha256(json.dumps(x,sort_keys=True,ensure_ascii=True,separators=(",",":"),allow_nan=False).encode()).hexdigest()
def typed(v):
    if v is None:return ["null",None]
    if type(v) is int:return ["int",str(v)]
    if type(v) is str:return ["str",v]
    raise ValueError("tipo fora da fixture")
def fotografia(c):
    data={}
    for t in TABLES:
        order="1,2,3" if t in ("ato_natureza","ato_ramo") else "1"
        with c.cursor() as q:
            # current locking read in same transaction, never old consistent snapshot
            q.execute(f"SELECT * FROM {t} ORDER BY {order} LOCK IN SHARE MODE")
            rows=q.fetchall()
            data[t]={"columns":[x[0] for x in q.description],"count":len(rows),"rows":[[typed(v) for v in r] for r in rows]}
    return h(data)
def sql(c,s,p=()):
    with c.cursor() as q:
        q.execute(s,p)
        return q.fetchall() if q.description is not None else q.rowcount
def begin(c):
    sql(c,"SET SESSION innodb_lock_wait_timeout=1")
    sql(c,"SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ")
    sql(c,"START TRANSACTION")
def guard(c,shared=False):
    lock="LOCK IN SHARE MODE" if shared else "FOR UPDATE"
    rows=sql(c,"SELECT geracao,epoch,pendente,fase,geracao_publicada FROM carga_guard WHERE id=1 "+lock)
    if len(rows)!=1:raise ValueError("singleton ausente")
    g,e,op,f,pub=rows[0]
    if not re.fullmatch(r"[0-9a-f]{32}",g) or type(e) is not int or e<0 or (op is not None and not re.fullmatch(r"[0-9a-f]{32}",op)) or f not in ("LIVRE","PREPARED","COMMITTED","SEALED") or ((op is None)!=(f=="LIVRE")) or pub!=0:
        raise ValueError("guard inválido")
    return tuple(rows[0])
def avaliar(g,p,rows,atual):
    generation,epoch,op,fase,pub=g
    a=p["plano"]
    if pub!=0 or (generation,op)!=(a["geracao"],a["op"]):return "indeterminado"
    if len(rows)==1 and tuple(rows[0])==(generation,a["epoch"],p["sha_plano"],a["antes"],atual):
        if fase=="COMMITTED" and epoch==a["epoch"]:return "commit_observado"
        if fase=="SEALED" and epoch==a["epoch"]+1:return "commit_selado"
    if not rows and atual==a["antes"]:
        if fase=="PREPARED" and epoch==a["epoch"]:return "rollback_observado_sob_barreira"
        if fase=="SEALED" and epoch==a["epoch"]+1:return "rollback_selado"
    return "indeterminado"

class LedgerCases:
    """No direct connect or schema creation: guard provides exact disposable factory."""
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.journal=Path(self.temp.name)/"PREPARED.json"
        self.seed()
    def db(self):
        c=self.connect();self.addCleanup(c.close);return c
    def seed(self):
        c=self.db()
        # The previous 15 fixture tests have already finished. Reset only this
        # disposable schema, including their legacy marker, to isolate the new proof.
        for t in (*TABLES,"carga_guard","carga_ledger","carga_journal_lote"):sql(c,f"DROP TABLE IF EXISTS {t}")
        for d in DDL:sql(c,d)
        sql(c,"INSERT INTO carga_guard VALUES (1,%s,0,NULL,'LIVRE',0)",(secrets.token_hex(16),))
        sql(c,"INSERT INTO edicoes VALUES (1,'2099-01-01'),(2,'2099-01-02')")
        sql(c,"INSERT INTO atos VALUES ('XYZ',1,'ANTERIOR')")
        sql(c,"INSERT INTO ato_corpo VALUES ('XYZ','ANTERIOR')")
        sql(c,"INSERT INTO ato_natureza VALUES ('XYZ','MANUAL','humano')")
        sql(c,"INSERT INTO ato_ramo VALUES ('XYZ','MANUAL','humano')")
        c.commit()
        # exact DB name is injected from guarded runner, not taken from environment
        rows=sql(c,"SELECT TABLE_NAME,ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=%s",(self.schema,))
        self.assertEqual(dict(rows),{t:"InnoDB" for t in (*TABLES,"carga_guard","carga_ledger")})
        c.rollback()
    @contextmanager
    def file_gate(self,exclusive):
        path=self.journal.parent/".fixture.lock"
        fd=os.open(path,os.O_CREAT|os.O_RDWR|os.O_NOFOLLOW,0o600)
        with os.fdopen(fd,"r+b") as f:
            fcntl.flock(f, (fcntl.LOCK_EX if exclusive else fcntl.LOCK_SH)|fcntl.LOCK_NB)
            yield

    def prepare(self,retida=False):
        with self.file_gate(True), self.guarded_tx() as c:
            generation,epoch,op,f,pub=guard(c)
            self.assertIsNone(op);self.assertEqual(f,"LIVRE")
            a=dict(v=2,op=secrets.token_hex(16),geracao=generation,epoch=epoch+1,antes=fotografia(c),escopo="fixture-5-tabelas",retida=retida)
            p={"estado":"PREPARED","plano":a,"sha_plano":h(a)}
            # helper pinned by SHA in the guard, exact already validated fixture
            from doerj_journal import criar_exclusivo
            criar_exclusivo(self.journal,p)
            self.assertEqual(sql(c,"UPDATE carga_guard SET epoch=%s,pendente=%s,fase='PREPARED' WHERE id=1 AND geracao=%s AND epoch=%s AND pendente IS NULL AND fase='LIVRE'",(epoch+1,a["op"],generation,epoch)),1)
            c.commit()
        return p
    def guarded_tx(self):
        from contextlib import contextmanager
        @contextmanager
        def ctx():
            c=self.db();begin(c)
            try:yield c
            finally:c.rollback()
        return ctx()
    def business(self,c,p):
        a=p["plano"]
        if guard(c)!=(a["geracao"],a["epoch"],a["op"],"PREPARED",0):raise ValueError("epoch antigo")
        if fotografia(c)!=a["antes"]:raise ValueError("preimage mudou")
        if a["retida"]:
            sql(c,"UPDATE edicoes SET extraido_em=NULL WHERE id=1")
        else:
            sql(c,"UPDATE edicoes SET extraido_em='2099-02-01' WHERE id=1")
            sql(c,"UPDATE atos SET metadado='NOVO' WHERE id='XYZ'")
            sql(c,"UPDATE ato_corpo SET texto='NOVO' WHERE ato_id='XYZ'")
            sql(c,"INSERT INTO ato_natureza VALUES ('XYZ','AUTO','automatico')")
            sql(c,"INSERT INTO ato_ramo VALUES ('XYZ','AUTO','automatico')")
        post=fotografia(c)
        self.assertEqual(sql(c,"INSERT INTO carga_ledger(op,geracao,epoch,plano,antes,depois) VALUES (%s,%s,%s,%s,%s,%s)",(a["op"],a["geracao"],a["epoch"],p["sha_plano"],a["antes"],post)),1)
        self.assertEqual(sql(c,"UPDATE carga_guard SET fase='COMMITTED' WHERE id=1 AND geracao=%s AND epoch=%s AND pendente=%s AND fase='PREPARED'",(a["geracao"],a["epoch"],a["op"])),1)
        return post
    def observe(self,c,p):
        g=guard(c) # first read must be locking barrier
        if p["sha_plano"]!=h(p["plano"]):return "indeterminado"
        digest=fotografia(c)
        rows=sql(c,"SELECT geracao,epoch,plano,antes,depois FROM carga_ledger WHERE op=%s FOR UPDATE",(p["plano"]["op"],))
        return avaliar(g,p,rows,digest)
    def read_plan(self,p):
        try:
            fd=os.open(self.journal,os.O_RDONLY|os.O_NOFOLLOW|os.O_NONBLOCK)
            with os.fdopen(fd,"rb") as f:
                st=os.fstat(f.fileno())
                if not stat.S_ISREG(st.st_mode) or st.st_nlink!=1 or st.st_size>4096:return False
                data=f.read(4097)
            def no_dup(items):
                d={}
                for k,v in items:
                    if k in d:raise ValueError("chave duplicada")
                    d[k]=v
                return d
            a=json.loads(data,object_pairs_hook=no_dup)
            return a==p and a["sha_plano"]==h(a["plano"]) and a["estado"]=="PREPARED"
        except (OSError,ValueError,KeyError,TypeError):
            return False
    def diagnose(self,p):
        try:
            with self.file_gate(True), self.guarded_tx() as c:
                if not self.read_plan(p):return "indeterminado"
                return self.observe(c,p)
        except BlockingIOError:return "indeterminado"
        except Exception as e:
            if e.args and type(e.args[0]) is int and e.args[0]==1205:return "indeterminado"
            raise
    def seal(self,p):
        a=p["plano"]
        with self.file_gate(True), self.guarded_tx() as c:
            if not self.read_plan(p) or self.observe(c,p) not in ("commit_observado","rollback_observado_sob_barreira"):raise ValueError("sem prova para selar")
            self.assertEqual(sql(c,"UPDATE carga_guard SET epoch=epoch+1,fase='SEALED' WHERE id=1 AND geracao=%s AND epoch=%s AND pendente=%s AND fase IN ('PREPARED','COMMITTED')",(a["geracao"],a["epoch"],a["op"])),1)
            c.commit()
        return self.diagnose(p) # no clearance, re-read under fresh barrier
    def reader(self):
        try:
            with self.file_gate(False), self.guarded_tx() as c:
                g=guard(c,shared=True)
                return not self.journal.exists() and g[3]=="LIVRE"
        except BlockingIOError:return False
    def assertTimeout(self,call):
        with self.assertRaises(Exception) as e:call()
        self.assertEqual(e.exception.args[0],1205,"expected InnoDB lock wait timeout, not generic failure")
    def test_active_writer_barrier_before_absence_and_epoch_seal(self):
        p=self.prepare()
        with self.guarded_tx() as writer:
            post=self.business(writer,p) # uncommitted marker and data
            self.assertNotEqual(post,p["plano"]["antes"])
            with self.guarded_tx() as inspector:
                self.assertTimeout(lambda:self.observe(inspector,p)) # never returned absence
            self.assertEqual(self.diagnose(p),"indeterminado")
            writer.rollback()
        self.assertEqual(self.diagnose(p),"rollback_observado_sob_barreira")
        self.assertEqual(self.seal(p),"rollback_selado")
        with self.guarded_tx() as old:
            with self.assertRaises(ValueError):self.business(old,p)
        self.assertEqual(self.diagnose(p),"rollback_selado")
        self.assertTrue(self.journal.exists());self.assertFalse(self.reader())
    def test_commit_and_ledger_atomic_after_ack(self):
        p=self.prepare()
        # Actual commit followed by deliberate lost acknowledgement, not a wire failure.
        with self.assertRaises(OSError):
            with self.guarded_tx() as c:
                post=self.business(c,p)
                c.commit()
                raise OSError("ACK fixture após commit")
        self.assertEqual(self.diagnose(p),"commit_observado")
        with self.guarded_tx() as current:
            guard(current)
            self.assertEqual(fotografia(current),post)
        self.assertEqual(self.seal(p),"commit_selado")
        self.assertTrue(self.journal.exists());self.assertFalse(self.reader())
    def test_retained_post_and_curadoria_preserved(self):
        p=self.prepare(True)
        with self.guarded_tx() as c:
            self.business(c,p);c.commit()
        self.assertEqual(self.diagnose(p),"commit_observado")
        with self.guarded_tx() as c:
            guard(c)
            self.assertEqual(sql(c,"SELECT extraido_em FROM edicoes WHERE id=1"),((None,),))
            self.assertEqual(sql(c,"SELECT texto FROM ato_corpo WHERE ato_id='XYZ'"),(("ANTERIOR",),))
            self.assertEqual(sql(c,"SELECT natureza,origem FROM ato_natureza WHERE ato_id='XYZ'"),(("MANUAL","humano"),))
    def test_nonparticipant_drift_and_aba_limit(self):
        p=self.prepare()
        with self.guarded_tx() as c:
            self.business(c,p);c.commit()
        with self.guarded_tx() as rogue:
            # intentionally bypass guard; proves exclusion is not universal
            sql(rogue,"UPDATE ato_corpo SET texto='ROGUE-FICTICIO' WHERE ato_id='XYZ'");rogue.commit()
        self.assertEqual(self.diagnose(p),"indeterminado")
        with self.guarded_tx() as rogue:
            sql(rogue,"UPDATE ato_corpo SET texto='NOVO' WHERE ato_id='XYZ'");rogue.commit()
        self.assertEqual(self.diagnose(p),"commit_observado") # ABA unobservable limit, not safety
        self.assertFalse(self.reader())
    def test_reader_shared_gate_blocks_writer_and_pending_denies(self):
        self.assertTrue(self.reader())
        with self.file_gate(True):
            self.assertFalse(self.reader())
        # File-only fence before DB PREPARED also denies a participating reader.
        from doerj_journal import criar_exclusivo
        criar_exclusivo(self.journal,{"fixture":"PREPARED-file-only"})
        self.assertFalse(self.reader())
        self.journal.unlink()
        with self.guarded_tx() as reader:
            self.assertEqual(guard(reader,shared=True)[3],"LIVRE")
            with self.guarded_tx() as writer:self.assertTimeout(lambda:guard(writer))
        p=self.prepare()
        self.assertFalse(self.reader())
        # nonparticipating reader bypasses gate and still reads committed rows
        with self.guarded_tx() as rogue:
            self.assertEqual(sql(rogue,"SELECT texto FROM ato_corpo WHERE ato_id='XYZ'"),(("ANTERIOR",),))
        # File absent does not release DB guard (simulate file loss only in temp fixture)
        self.journal.unlink()
        self.assertFalse(self.reader())
    def test_marker_wrong_digest_denies_seal(self):
        p=self.prepare()
        with self.guarded_tx() as c:
            self.business(c,p);c.commit()
        with self.guarded_tx() as rogue:
            sql(rogue,"UPDATE carga_ledger SET depois=%s WHERE op=%s",("0"*64,p["plano"]["op"]));rogue.commit()
        self.assertEqual(self.diagnose(p),"indeterminado")
        with self.assertRaises(ValueError):self.seal(p)
        self.assertTrue(self.journal.exists());self.assertFalse(self.reader())
        # Independent malformed file counterexample; never infer absence or seal.
        self.journal.write_text('{"estado":"PREPARED","estado":"duplicado"}')
        self.assertEqual(self.diagnose(p),"indeterminado")
        with self.assertRaises(ValueError):self.seal(p)

class Pure(unittest.TestCase):
    def setUp(self):
        self.p=dict(plano=dict(geracao="a"*32,op="b"*32,epoch=1,antes="c"*64),sha_plano="d"*64)
        self.g=("a"*32,1,"b"*32,"PREPARED",0)
    def test_type_separation(self):
        self.assertNotEqual(h(typed(1)),h(typed("1")));self.assertNotEqual(h(typed(None)),h(typed("null")))
        with self.assertRaises(ValueError):typed(1.0)
    def test_absence_observation_not_seal(self):
        self.assertEqual(avaliar(self.g,self.p,[],"c"*64),"rollback_observado_sob_barreira")
        self.assertEqual(avaliar(self.g,self.p,[],"e"*64),"indeterminado")
    def test_marker_and_epoch(self):
        row=("a"*32,1,"d"*64,"c"*64,"e"*64)
        self.assertEqual(avaliar(("a"*32,1,"b"*32,"COMMITTED",0),self.p,[row],"e"*64),"commit_observado")
        self.assertEqual(avaliar(("a"*32,2,"b"*32,"SEALED",0),self.p,[row],"e"*64),"commit_selado")
        self.assertEqual(avaliar(("a"*32,3,"b"*32,"SEALED",0),self.p,[row],"e"*64),"indeterminado")
    def test_generation_publication_or_duplicate_marker_reject(self):
        row=("a"*32,1,"d"*64,"c"*64,"e"*64)
        for g,r in [(("a"*32,1,"b"*32,"COMMITTED",1),[row]),(("f"*32,1,"b"*32,"COMMITTED",0),[row]),(("a"*32,1,"b"*32,"COMMITTED",0),[row,row])]:
            self.assertEqual(avaliar(g,self.p,r,"e"*64),"indeterminado")
if __name__=="__main__":unittest.main(verbosity=2)
