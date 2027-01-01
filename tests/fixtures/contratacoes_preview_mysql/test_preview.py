"""Offline contraprovas do manifesto e adapter SELECT-only, tudo fictício."""
import copy,json,sqlite3,unittest
from contextlib import contextmanager
from datetime import date
from preview import *
D='2046-12-14'
T='INSTRUMENTO: Contrato nº 26/2042. OBJETO: papel fictício. PROCESSO Nº SEI-999999/000001/2042.'
@contextmanager
def alterar_so_fixture(a):
    # CPython 3.9 não suporta desarmar authorizer passando None.
    # Callback explícito SOMENTE neste setup de fixture descartável.
    assert type(a) is SQLiteReadOnly and not a.active
    db=a._db
    assert not db.in_transaction
    db.set_authorizer(lambda *_: sqlite3.SQLITE_OK)
    try:
        db.execute('PRAGMA query_only=OFF')
        yield db
        db.commit()
    finally:
        try:
            if db.in_transaction: db.rollback()
            db.execute('PRAGMA query_only=ON')
        finally:
            # Nunca deixar conexão relaxada antes de qualquer preview, inclusive em exceção.
            db.set_authorizer(a._authorizer)
        assert db.execute('PRAGMA query_only').fetchone()==(1,)
class Test(unittest.TestCase):
    def setUp(self):
        self.a=SQLiteReadOnly();self.db=self.a._db;self.addCleanup(self.a.close)
        self.raw=congelar_fixture(self.a,['FICTICIO-001'],D)
    def p(self,m=None,expected=None):
        raw=self.raw if m is None else canonical(m) if isinstance(m,dict) else m
        return preview(self.a,raw,sha(raw) if expected is None else expected)
    def m(self): return json.loads(self.raw)
    def alterar(self,sql,params=()):
        with alterar_so_fixture(self.a) as db: db.execute(sql,params)
        # Same factory-owned fixture connection; drift occurs before snapshot.
    def recusa(self,m=None):
        with self.assertRaises(Recusa): self.p(m)
    def test_preview_valido_no_dml(self):
        changes=self.db.total_changes
        r=self.p()
        self.assertEqual(r['consultas_select'],7);self.assertEqual(r['dml'],0)
        self.assertEqual(r['atos'][0]['insercoes'],1)
        self.assertNotIn('FICTICIO-001',json.dumps(r))
        self.assertNotIn('papel fictício',json.dumps(r))
        self.assertEqual(self.db.total_changes,changes)
        self.assertFalse(self.db.in_transaction)
        self.assertEqual(self.db.execute('PRAGMA query_only').fetchone(),(1,))
        self.assertFalse(self.db.execute('SELECT id FROM contratacao_instrumento').fetchall())
    def test_idempotente(self): self.assertEqual(self.p(),self.p())
    def test_hash_errado(self):
        with self.assertRaises(Recusa): self.p(expected='0'*64)
    def test_vazio(self): m=self.m();m['atos']=[];self.recusa(m)
    def test_oversize_lista(self):
        m=self.m();m['atos']=[{'ordem':i+1,'id':f'F-{i}','source_sha256':'0'*64} for i in range(65)];self.recusa(m)
    def test_oversize_manifesto(self): self.recusa(b' '*64001)
    def test_duplicate_ids(self):
        m=self.m();m['atos'].append({**m['atos'][0],'ordem':2});self.recusa(m)
    def test_collision_casefold(self):
        m=self.m();m['atos'].append({**m['atos'][0],'ordem':2,'id':'ficticio-001'});self.recusa(m)
    def test_id_nonempty_text(self):
        for id_ in ('','A B','A\x00B','Ａ',12,'a\n','x'*192):
            with self.subTest(id_type=type(id_).__name__):
                m=self.m();m['atos'][0]['id']=id_;self.recusa(m)
    def test_ordem_positiva(self):
        for n in (0,-1,True,2,'1'):
            m=self.m();m['atos'][0]['ordem']=n;self.recusa(m)
    def test_unknown(self):
        m=self.m();m['atos'][0]['id']='FICTICIO-999';self.recusa(m)
    def test_alias_case_returned(self):
        m=self.m();m['atos'][0]['id']='ficticio-001';self.recusa(m)
    def test_duplicate_json(self):
        self.recusa(b'{"contrato":"a","contrato":"b"}')
    def test_extra_field(self):
        m=self.m();m['apply']=True;self.recusa(m)
    def test_invalid_date(self):
        m=self.m();m['data']='2046-02-31';self.recusa(m)
    def test_date_drift(self):
        self.alterar("UPDATE atos SET data_pub='2046-12-15'");self.recusa()
    def test_corpo_drift(self):
        self.alterar("UPDATE ato_corpo SET texto=texto||' alterado'");self.recusa()
    def test_metadata_drift(self):
        self.alterar("UPDATE atos SET processo='SEI-999999/000002/2042'");self.recusa()
    def test_natureza_drift(self):
        self.alterar("UPDATE ato_natureza SET natureza='despachos'");self.recusa()
    def test_natureza_duplicate(self):
        self.alterar("INSERT INTO ato_natureza VALUES ('FICTICIO-001','contratos')");self.recusa()
    def test_corpo_missing(self):
        self.alterar('DELETE FROM ato_corpo');self.recusa()
    def test_body_oversize(self):
        self.alterar("UPDATE ato_corpo SET texto=?",(T+'x'*MAX_BODY,));self.recusa()
    def test_schema_drift(self):
        self.alterar("ALTER TABLE atos ADD COLUMN ficticio TEXT");self.recusa()
    def test_schema_digest_wrong(self):
        m=self.m();m['schema_sha256']='0'*64;self.recusa(m)
    def test_nonselect_rejected(self):
        with self.a.snapshot():
            with self.assertRaises(Recusa): self.a.consulta('DELETE FROM atos')
            with self.assertRaises(sqlite3.DatabaseError): self.db.execute('DELETE FROM atos')
            with self.assertRaises(sqlite3.DatabaseError): self.db.execute('PRAGMA query_only=OFF')
            with self.assertRaises(sqlite3.DatabaseError): self.db.execute("ATTACH DATABASE ':memory:' AS extra")
        self.assertGreaterEqual(self.a.denied,3)
        self.assertFalse(self.db.in_transaction)
    def assert_guard_restored(self):
        self.assertEqual(self.db.execute('PRAGMA query_only').fetchone(),(1,))
        self.assertFalse(self.db.in_transaction)
        denied=self.a.denied
        for sql in ('DELETE FROM atos','PRAGMA query_only=OFF',"ATTACH DATABASE ':memory:' AS extra"):
            with self.assertRaises(sqlite3.DatabaseError): self.db.execute(sql)
        self.assertGreaterEqual(self.a.denied-denied,3)
    def test_fixture_mutation_rearms_before_preview(self):
        self.alterar("UPDATE ato_corpo SET texto=texto||' alterado'")
        self.assert_guard_restored()
        self.recusa()
        self.assert_guard_restored()
    def test_fixture_mutation_exception_rolls_back_and_rearms(self):
        with self.assertRaisesRegex(RuntimeError,'falha injetada'):
            with alterar_so_fixture(self.a) as db:
                db.execute("UPDATE ato_corpo SET texto=texto||' alterado'")
                raise RuntimeError('falha injetada')
        self.assert_guard_restored()
        self.assertEqual(self.p()['dml'],0)
        self.assert_guard_restored()
    def test_outside_snapshot(self):
        with self.assertRaises(Recusa): self.a.consulta('schema')
    def test_failure_rollback(self):
        m=self.m();m['atos'][0]['source_sha256']='0'*64;self.recusa(m)
        self.assertFalse(self.db.in_transaction)
    def test_64_bounded_queries(self):
        a=SQLiteReadOnly(64);self.addCleanup(a.close)
        raw=congelar_fixture(a,[f'FICTICIO-{i+1:03d}' for i in range(64)],D)
        r=preview(a,raw,sha(raw));self.assertEqual(len(r['atos']),64);self.assertEqual(r['consultas_select'],7);self.assertEqual(r['dml'],0)
    def test_file_adapter_refused(self):
        import tempfile
        with tempfile.TemporaryDirectory() as tmp:
            db=sqlite3.connect(str(Path(tmp)/'fixture.db'))
            try:
                with self.assertRaises(Recusa): SQLiteReadOnly(db)
            finally: db.close()
    def test_no_fake_adapter(self):
        with self.assertRaises(Recusa): preview(object(),self.raw,sha(self.raw))
    def test_other_act_not_read(self):
        with alterar_so_fixture(self.a) as db:
            db.execute("INSERT INTO atos VALUES ('OUTRO',?,'','',NULL,NULL)",(date.fromisoformat(D),))
            db.execute("INSERT INTO ato_corpo VALUES ('OUTRO',?)",('X'*300000,))
        # Same factory-owned fixture connection; drift occurs before snapshot.
        trace=[];self.db.set_trace_callback(trace.append)
        r=self.p();self.assertEqual(len(r['atos']),1);self.assertEqual(r['consultas_select'],7)
        self.assertFalse(any('OUTRO' in q for q in trace))
    def test_retificacao_nao_grava(self):
        self.alterar("UPDATE ato_corpo SET texto='RETIFICAÇÃO Onde se lê: INSTRUMENTO: Contrato nº 1/2042. Leia-se: INSTRUMENTO: Contrato nº 2/2042.'")
        raw=congelar_fixture(self.a,['FICTICIO-001'],D);r=preview(self.a,raw,sha(raw))
        self.assertEqual(r['atos'][0]['motivo_retencao'],'retificacao')
        self.assertEqual(r['atos'][0]['insercoes'],0)
    def test_derivado_divergente_retem_sem_escrever(self):
        self.alterar("INSERT INTO contratacao_instrumento(ato_id,ordem,tipo,numero,instrumento,objeto,valor,processo,como,rescisao) VALUES ('FICTICIO-001',0,'contrato','26/2042','Contrato nº 26/2042','objeto anterior','valor anterior','SEI-999999/000001/2042','vigência não lida',0)")
        antes=self.db.total_changes; r=self.p()
        self.assertEqual(r['atos'][0]['motivo_retencao'],'conflito_material_ou_identidade')
        self.assertEqual(r['atos'][0]['atualizacoes'],0);self.assertEqual(self.db.total_changes,antes)
    def test_derivado_duplicado(self):
        with alterar_so_fixture(self.a) as db:
            for _ in range(2): db.execute("INSERT INTO contratacao_instrumento(ato_id,ordem) VALUES ('FICTICIO-001',0)")
        self.recusa()
    def test_schema_incompleto(self):
        self.alterar('DROP TABLE contratacao_empresa');self.recusa()
    def test_invalid_before_select(self):
        c=self.a.selects;m=self.m();m['atos']=[];self.recusa(m);self.assertEqual(c,self.a.selects)
    def test_corpo_alias_pk_nocase(self):
        # Same text, altered only the child key. Must reject before text fetch.
        self.alterar("UPDATE ato_corpo SET ato_id='ficticio-001'")
        before=self.a.selects;self.recusa()
        self.assertEqual(self.a.selects-before,2)
    def test_natureza_alias_fk(self):
        self.alterar("UPDATE ato_natureza SET ato_id='ficticio-001'")
        self.recusa()
    def test_derivada_alias_instrumento(self):
        self.alterar("INSERT INTO contratacao_instrumento(ato_id,ordem) VALUES ('ficticio-001',0)")
        self.recusa()
    def test_derivada_alias_licitacao(self):
        self.alterar("INSERT INTO licitacao_publicacao(ato_id,fase) VALUES ('ficticio-001','abertura')")
        self.recusa()
    def test_derivada_alias_empresa(self):
        self.alterar("INSERT INTO contratacao_empresa(ato_id,fonte,ordem) VALUES ('ficticio-001','instrumento',0)")
        self.recusa()
    def test_temporary_connection_refused(self):
        db=sqlite3.connect('')
        try:
            with self.assertRaises(Recusa): SQLiteReadOnly(db)
        finally: db.close()
    def test_body_total_before_text(self):
        a=SQLiteReadOnly(64);self.addCleanup(a.close)
        raw=congelar_fixture(a,[f'FICTICIO-{i+1:03d}' for i in range(64)],D)
        with alterar_so_fixture(a) as db:
            db.execute('UPDATE ato_corpo SET texto=?',(T+'x'*100000,))
        c=a.selects
        with self.assertRaisesRegex(Recusa,'antes de ler texto'): preview(a,raw,sha(raw))
        self.assertEqual(a.selects-c,2)
    def test_derived_row_bytes_cap(self):
        self.alterar("INSERT INTO contratacao_instrumento(ato_id,ordem,objeto) VALUES ('FICTICIO-001',0,?)",('x'*(MAX_BODY+1),))
        self.recusa()
    def test_pinned_sources_fail_before_exec(self):
        import tempfile,shutil,subprocess,sys,os
        base=Path(__file__).resolve().parent
        for fonte in ('vocabulario.py','doerj_contratacoes.py'):
            with self.subTest(fonte=fonte), tempfile.TemporaryDirectory() as tmp:
                root=Path(tmp);shutil.copy2(base/'preview.py',root/'preview.py');shutil.copytree(base/'tools',root/'tools')
                p=root/'tools'/fonte
                p.write_bytes(p.read_bytes()+b"\nfrom pathlib import Path\nPath('EXECUTOU').write_text('x')\n")
                cmd=[sys.executable,'-B','-c','import preview']
                r=subprocess.run(cmd,cwd=root,env={**os.environ,'PYTHONPATH':''},capture_output=True,text=True)
                self.assertNotEqual(r.returncode,0)
                self.assertIn('antes de importar',r.stderr)
                self.assertFalse((root/'EXECUTOU').exists())
if __name__=='__main__': unittest.main(verbosity=2)
