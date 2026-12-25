import copy,unittest,sqlite3
from phase2_fixture import *
import phase2_fixture as protocolo
from unittest.mock import patch
I=['FICTICIO-001','FICTICIO-002']
class Prova(unittest.TestCase):
    def setUp(self):
        self.f=Fixture();self.addCleanup(self.f.close);self.m,self.h=self.f.congelar(I)
    def rows(self):
        with self.f.conexao(ro=True) as c:return self.f.imagens(c,I),c.execute('SELECT count(*) FROM ledger').fetchone()[0]
    def mutate(self,q,p=()):
        with self.f.conexao() as c:c.execute(q,p);c.commit()
    def test_commit_atomico(self):
        r,n=self.f.apply(self.m,self.h);self.assertEqual((r,n),('commit_confirmado',2));self.assertEqual(self.rows(),(self.m['post'],1));self.assertEqual(self.f.reconciliar(self.m,self.h),r)
    def test_precommit_crashes(self):
        for ponto in ('after_pending','after_first_write','before_commit'):
            with self.subTest(ponto=ponto):
                f=Fixture();self.addCleanup(f.close);m,h=f.congelar(I)
                with self.assertRaises(DesconexaoSimulada):f.apply(m,h,ponto)
                with f.conexao(ro=True) as c:self.assertEqual(f.imagens(c,I),m['pre']);self.assertEqual(c.execute('SELECT count(*) FROM ledger').fetchone()[0],0)
                self.assertEqual(f.reconciliar(m,h),'sem_commit_ledger_preimage_intacta')
                with self.assertRaises(Recusa):f.apply(m,h)
    def test_lost_ack_after_commit(self):
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_commit')
        self.assertFalse(self.f._final.exists());self.assertEqual(self.rows(),(self.m['post'],1));self.assertEqual(self.f.reconciliar(self.m,self.h),'commit_confirmado')
        with self.assertRaises(Recusa):self.f.apply(self.m,self.h)
    def test_cas_preimage_source_drift(self):
        self.mutate("UPDATE origem SET fonte='nova' WHERE id='FICTICIO-002'")
        before=self.rows()
        with self.assertRaises(Recusa):self.f.apply(self.m,self.h)
        self.assertEqual(self.rows(),before);self.assertFalse(self.f._intent.exists())
    def test_cas_preimage_derived_drift(self):
        self.mutate("INSERT INTO derivado VALUES('FICTICIO-002','material manual')");before=self.rows()
        with self.assertRaises(Recusa):self.f.apply(self.m,self.h)
        self.assertEqual(self.rows(),before)
    def test_conflito_retido_antes_intent(self):
        self.mutate("UPDATE derivado SET valor='material manual' WHERE id='FICTICIO-001'")
        before=self.rows()
        with self.assertRaisesRegex(Recusa,'conflito'):self.f.congelar(I)
        self.assertEqual(self.rows(),before);self.assertFalse(self.f._intent.exists())
    def test_schema_drift(self):
        self.mutate('ALTER TABLE origem ADD COLUMN nota TEXT')
        with self.assertRaises(Recusa):self.f.apply(self.m,self.h)
        self.assertFalse(self.f._intent.exists())
    def test_schema_drift_before_freeze_rejected(self):
        self.mutate("CREATE TRIGGER extra AFTER UPDATE ON derivado BEGIN UPDATE origem SET fonte='alterada' WHERE id='FICTICIO-003'; END")
        with self.assertRaisesRegex(Recusa,'DDL fixo'):self.f.congelar(I)
        self.assertFalse(self.f._intent.exists())
    def test_64_closed_scope(self):
        f=Fixture(64);self.addCleanup(f.close);ids=[f'FICTICIO-{i:03}' for i in range(1,65)]
        m,h=f.congelar(ids);self.assertEqual(f.apply(m,h),('commit_confirmado',64))
        with f.conexao(ro=True) as c:self.assertEqual(f.imagens(c,ids),m['post'])
    def test_post_commit_drift_no_restore(self):
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_commit')
        self.mutate("UPDATE derivado SET valor='manual posterior' WHERE id='FICTICIO-001'");before=self.rows()
        self.assertEqual(self.f.reconciliar(self.m,self.h),'commit_confirmado_drift');self.assertEqual(self.rows(),before)
    def test_absent_ledger_even_equal_post_is_unknown(self):
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_pending')
        self.mutate("UPDATE derivado SET valor='valor fictício 1' WHERE id='FICTICIO-001'")
        self.mutate("INSERT INTO derivado VALUES('FICTICIO-002','valor fictício 2')")
        self.assertEqual(self.rows(),(self.m['post'],0));self.assertEqual(self.f.reconciliar(self.m,self.h),'indeterminado_sem_ledger_drift')
    def test_ledger_corrupt(self):
        self.f.apply(self.m,self.h);self.mutate("UPDATE ledger SET manifest_sha='bad'")
        self.assertEqual(self.f.reconciliar(self.m,self.h),'indeterminado_ledger')
    def test_schema_changed_reconciliation(self):
        self.f.apply(self.m,self.h);self.mutate('ALTER TABLE origem ADD COLUMN nota TEXT')
        self.assertEqual(self.f.reconciliar(self.m,self.h),'indeterminado_schema')
    def test_intent_missing_or_tamper(self):
        with self.assertRaises(Recusa):self.f.reconciliar(self.m,self.h)
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_pending')
        self.f._intent.write_bytes(b'{}')
        with self.assertRaises(Recusa):self.f.reconciliar(self.m,self.h)
    def test_same_existing_no_overwrite(self):
        self.mutate("UPDATE derivado SET valor='valor fictício 1' WHERE id='FICTICIO-001'")
        m,h=self.f.congelar(I);self.assertEqual(self.f.apply(m,h),('commit_confirmado',1));self.assertEqual(self.rows(),(m['post'],1))
    def test_manifest_invalid_and_plan_tamper(self):
        before=self.rows()
        for m,h in ((self.m,'0'*64),({**self.m,'rogue':True},self.h)):
            with self.assertRaises(Recusa):self.f.apply(m,h)
        m=copy.deepcopy(self.m);m['post'][0]['derivado'][1]='valor hostil';m['post_sha']=sha(m['post'])
        with self.assertRaises(Recusa):self.f.apply(m,sha(m))
        self.assertEqual(self.rows(),before);self.assertFalse(self.f._intent.exists())
    def test_id_limits_and_alias(self):
        for ids in ([],I*2,['ficticio-001'],['FICTICIO-999'],['FICTICIO-001']*65):
            with self.assertRaises(Recusa):self.f.congelar(ids)
    def test_second_writer_blocked_and_outside_list_unchanged(self):
        with self.f.conexao(ro=True) as c:outside=self.f.imagens(c,['FICTICIO-003'])
        self.assertEqual(self.f.apply(self.m,self.h,probe_writer=True),('commit_confirmado',2))
        with self.f.conexao(ro=True) as c:self.assertEqual(self.f.imagens(c,['FICTICIO-003']),outside)
    def test_no_external_path_injection(self):
        with self.assertRaises(Recusa):Fixture('/tmp/anything')
    def test_adversarial_reconcile_between_intent_fsync_and_commit(self):
        real=protocolo.gravar_exclusivo;observacoes=[]
        def interleave(path,obj):
            real(path,obj)
            if path==self.f._intent:
                # after publication, before FIRST DML. V1 wrongly wrote final negative.
                observacoes.append(self.f.reconciliar(self.m,self.h))
                self.assertFalse(self.f._final.exists())
                with self.assertRaisesRegex(Recusa,'ativo'):self.f.apply(self.m,self.h)
        with patch.object(protocolo,'gravar_exclusivo',side_effect=interleave):
            self.assertEqual(self.f.apply(self.m,self.h),('commit_confirmado',2))
        self.assertEqual(observacoes,['indeterminado_writer_ativo'])
        self.assertEqual(ler_exato(self.f._final)['state'],'commit_confirmado')
    def test_reconcile_lease_active_after_commit_before_ack(self):
        real=self.f._reconciliar_locked
        def interleave(token,m,h):
            self.assertEqual(self.f.reconciliar(m,h),'indeterminado_writer_ativo')
            self.assertFalse(self.f._final.exists());return real(token,m,h)
        with patch.object(self.f,'_reconciliar_locked',side_effect=interleave):self.assertEqual(self.f.apply(self.m,self.h),('commit_confirmado',2))
    def test_stale_marker_not_lease_expiry(self):
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_pending')
        # Old arbitrary marker not authoritative. Held kernel lock still blocks.
        self.f._lease_path.write_text('old-marker 1970')
        fd=os.open(str(self.f._lease_path),os.O_RDWR)
        try:
            fcntl.flock(fd,fcntl.LOCK_EX|fcntl.LOCK_NB)
            self.assertEqual(self.f.reconciliar(self.m,self.h),'indeterminado_writer_ativo')
            self.assertFalse(self.f._final.exists())
            with self.assertRaises(Recusa):self.f.apply(self.m,self.h)
        finally:os.close(fd)  # simulates descriptor loss, not process kill
        self.assertEqual(self.f.reconciliar(self.m,self.h),'sem_commit_ledger_preimage_intacta')
        self.assertEqual(self.f._lease_path.read_text(),'old-marker 1970')
        with self.assertRaises(Recusa):self.f.apply(self.m,self.h)
    def test_nonparticipating_db_writer_blocks_terminal(self):
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_pending')
        with self.f.conexao() as other:
            other.execute('BEGIN IMMEDIATE')
            self.assertEqual(self.f.reconciliar(self.m,self.h),'indeterminado_writer_db_ativo')
            self.assertFalse(self.f._final.exists())
        self.assertEqual(self.f.reconciliar(self.m,self.h),'sem_commit_ledger_preimage_intacta')
    def test_reconciliation_holds_lease_and_db_lock_through_final(self):
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_pending')
        real=protocolo.gravar_exclusivo
        def interleave(path,obj):
            if path==self.f._final:
                self.assertEqual(self.f.reconciliar(self.m,self.h),'indeterminado_writer_ativo')
                with self.f.conexao() as other:
                    with self.assertRaisesRegex(sqlite3.OperationalError,'locked'):
                        other.execute("UPDATE origem SET fonte='concorrente' WHERE id='FICTICIO-001'")
            real(path,obj)
        with patch.object(protocolo,'gravar_exclusivo',side_effect=interleave):
            self.assertEqual(self.f.reconciliar(self.m,self.h),'sem_commit_ledger_preimage_intacta')
        self.assertEqual(ler_exato(self.f._final)['state'],'sem_commit_ledger_preimage_intacta')
    def test_internal_reconcile_requires_lease(self):
        with self.assertRaises(Recusa):self.f._reconciliar_locked(None,self.m,self.h)
    def test_journal_no_overwrite(self):
        with self.assertRaises(DesconexaoSimulada):self.f.apply(self.m,self.h,'after_pending')
        old=self.f._intent.read_bytes()
        with self.assertRaises(FileExistsError):gravar_exclusivo(self.f._intent,{'other':True})
        self.assertEqual(self.f._intent.read_bytes(),old)
if __name__=='__main__':unittest.main(verbosity=2)
