"""CI-only compositional proof of status/custody on public LedgerCases.
Not the private caller, loader, extractor, PHP/PDO or deployment runtime.
No driver/config/connection; guard supplies an attested disposable schema.
"""
import hashlib,json,os,secrets,stat,tempfile,unittest
from pathlib import Path
from doerj_journal import criar_exclusivo,sync_dir
from test_ledger_percona import LedgerCases,guard,fotografia,sql,h

NAMES=("input.pdf","ficha.json","raw.jsonl","final.jsonl")
def hash_bytes(b):return hashlib.sha256(b).hexdigest()
def canon(v):return json.dumps(v,sort_keys=True,ensure_ascii=True,separators=(",",":")).encode()
def read_private(p):
    fd=os.open(p,os.O_RDONLY|os.O_NOFOLLOW|os.O_NONBLOCK)
    with os.fdopen(fd,"rb") as f:
        s=os.fstat(f.fileno())
        if not stat.S_ISREG(s.st_mode) or s.st_nlink!=1 or s.st_mode&0o077 or s.st_size>8192:
            raise ValueError("invalid fixture artifact")
        b=f.read(8193)
        if len(b)>8192:raise ValueError("fixture artifact limit")
        return b
def put(p,b):
    fd=os.open(p,os.O_WRONLY|os.O_CREAT|os.O_EXCL|os.O_NOFOLLOW,0o600)
    with os.fdopen(fd,"wb") as f:
        f.write(b);f.flush();os.fsync(f.fileno())
    sync_dir(p.parent)
def make_inputs(root,retida):
    source=root/"source";source.mkdir(mode=0o700)
    pdf=b"%PDF-1.4 synthetic XYZ 2099"
    raw={"id_ioerj":"XYZ-B" if retida else "XYZ","texto":"NOVO FICTICIO","fronteira_incerta":retida}
    data=(pdf,canon({"guid":"XYZ-GUID","sha256":hash_bytes(pdf),"bytes":len(pdf)}),
          canon(raw)+b"\n",canon({**raw,"temas_origem":"automatico"})+b"\n")
    for n,b in zip(NAMES,data):put(source/n,b)
    custody=root/"custody";custody.mkdir(mode=0o700);sync_dir(root)
    m={}
    for n in NAMES:
        b=read_private(source/n);put(custody/n,b)
        m[n]={"sha256":hash_bytes(b),"bytes":len(b)}
    criar_exclusivo(custody/"manifest.json",m)
    return {"sha256":hash_bytes(read_private(custody/"manifest.json"))}
def ok_custody(root,ref):
    try:
        d=root/"custody"
        if d.is_symlink() or set(p.name for p in d.iterdir())!=set(NAMES)|{"manifest.json"}:return False
        b=read_private(d/"manifest.json")
        if hash_bytes(b)!=ref["sha256"]:return False
        m=json.loads(b)
        if set(m)!=set(NAMES):return False
        for n in NAMES:
            b=read_private(d/n)
            if m[n]!={"bytes":len(b),"sha256":hash_bytes(b)}:return False
        return True
    except (OSError,ValueError,TypeError,KeyError):return False

class LostAck(OSError):pass

class StatusCustodyCases(LedgerCases):
    """The guard selects only the two named test methods, not inherited suite."""
    def prepare_bound(self,retida,ref,receipt):
        # Same public guard, ACID snapshot, epoch and journal as LedgerCases.
        with self.file_gate(True),self.guarded_tx() as c:
            self.assertTrue(ok_custody(Path(self.temp.name),ref))
            generation,epoch,op,f,pub=guard(c)
            self.assertEqual((op,f,pub),(None,"LIVRE",0))
            a=dict(v=2,op=secrets.token_hex(16),geracao=generation,epoch=epoch+1,antes=fotografia(c),
                   escopo="fixture-5-tabelas",retida=retida,custody=ref,receipt=hash_bytes(receipt))
            p={"estado":"PREPARED","plano":a,"sha_plano":h(a)}
            criar_exclusivo(self.journal,p)
            self.assertEqual(sql(c,"UPDATE carga_guard SET epoch=%s,pendente=%s,fase='PREPARED' WHERE id=1 AND geracao=%s AND epoch=%s AND pendente IS NULL AND fase='LIVRE'",(epoch+1,a["op"],generation,epoch)),1)
            c.commit()
        return p
    def read_plan(self,p):
        return super().read_plan(p) and ok_custody(Path(self.temp.name),p["plano"]["custody"]) and self.receipt_ok(p)
    def receipt_ok(self,p):
        root=Path(self.temp.name)
        files=[root/x for x in ("receipt.novo","receipt.json") if os.path.lexists(root/x)]
        try:return len(files)==1 and hash_bytes(read_private(files[0]))==p["plano"]["receipt"]
        except (OSError,ValueError,KeyError):return False
    def run_fixture(self,retida,lost):
        # Local-only status shim; only explicit injected post-commit ACK loss maps
        # to 77. Unexpected test failures propagate, not converted to expected rc.
        root=Path(self.temp.name)
        ref=make_inputs(root,retida)
        receipt=canon({"situacao":"aberta" if retida else "fechada","id":"XYZ-B" if retida else "XYZ"})
        self.assertTrue(self.reader())
        p=self.prepare_bound(retida,ref,receipt)
        self.assertFalse(self.reader())
        try:
            with self.file_gate(True),self.guarded_tx() as c:
                self.assertTrue(ok_custody(root,ref))
                self.business(c,p) # exact existing public fixture DML and ledger
                put(root/"receipt.novo",receipt)
                self.assertTrue(self.receipt_ok(p))
                self.assertTrue(ok_custody(root,ref))
                c.commit()
                if lost:raise LostAck("fixture ACK lost after actual commit")
            self.assertEqual(self.diagnose(p),"commit_observado")
            os.replace(root/"receipt.novo",root/"receipt.json");sync_dir(root)
            self.assertEqual(self.diagnose(p),"commit_observado")
            rc=76
        except LostAck:
            rc=77
        return rc,p
    def check_pending(self,p,retida,rc):
        root=Path(self.temp.name)
        self.assertEqual(rc,77 if retida else 76)
        self.assertTrue(self.journal.exists())
        self.assertTrue(ok_custody(root,p["plano"]["custody"]))
        self.assertTrue(self.receipt_ok(p))
        self.assertTrue((root/("receipt.novo" if retida else "receipt.json")).is_file())
        self.assertEqual(set(x.name for x in (root/"source").iterdir()),set(NAMES))
        self.assertFalse(self.reader())
        self.assertEqual(self.diagnose(p),"commit_observado")
        with self.guarded_tx() as c:
            self.assertEqual(guard(c)[3],"COMMITTED")
            self.assertEqual(sql(c,"SELECT COUNT(*) FROM carga_ledger"),((1,),))
            self.assertEqual(sql(c,"SELECT plano FROM carga_ledger"),((p["sha_plano"],),))
            self.assertEqual(sql(c,"SELECT extraido_em FROM edicoes WHERE id=1"),((None if retida else "2099-02-01",),))
            self.assertEqual(sql(c,"SELECT texto FROM ato_corpo WHERE ato_id='XYZ'"),(("ANTERIOR" if retida else "NOVO",),))
            self.assertIn(("MANUAL","humano"),sql(c,"SELECT natureza,origem FROM ato_natureza"))
            self.assertIn(("MANUAL","humano"),sql(c,"SELECT ramo,origem FROM ato_ramo"))
        # A modified custody artifact must prevent observation even with valid ledger.
        (root/"custody"/"input.pdf").write_bytes(b"alteracao fixture")
        self.assertEqual(self.diagnose(p),"indeterminado")
        self.assertFalse(self.reader())
    def test_clean_status_76(self):
        rc,p=self.run_fixture(False,False);self.check_pending(p,False,rc)
    def test_retida_lost_ack_status_77(self):
        rc,p=self.run_fixture(True,True);self.check_pending(p,True,rc)

class Pure(unittest.TestCase):
    def test_hash_bound_custody(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d);ref=make_inputs(root,False)
            self.assertTrue(ok_custody(root,ref))
            # Same source path changed after capture does not alter private copy.
            (root/"source"/"input.pdf").write_bytes(b"alteracao origem")
            self.assertTrue(ok_custody(root,ref))
            (root/"custody"/"input.pdf").write_bytes(b"alteracao custodia")
            self.assertFalse(ok_custody(root,ref))
    def test_missing_and_symlink_refuse(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d);ref=make_inputs(root,True)
            p=root/"custody"/"final.jsonl";p.unlink()
            self.assertFalse(ok_custody(root,ref))
            p.symlink_to(root/"source"/"final.jsonl")
            self.assertFalse(ok_custody(root,ref))
if __name__=="__main__":unittest.main(verbosity=2)
