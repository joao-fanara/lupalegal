"""Mocks only; no PyMySQL import, socket, server or credentials."""
import os,unittest
from unittest.mock import patch
from datetime import date
from preview import *
from preview import _preview_fixture
from mysql_fixture_adapter import *
ENV={'GITHUB_ACTIONS':'true','RUNNER_ENVIRONMENT':'github-hosted','RUNNER_OS':'Linux','GITHUB_REPOSITORY':'joao-fanara/lupalegal','GITHUB_EVENT_NAME':'pull_request','LUPA_PR29_PREVIEW_CI':'1'}
SCHEMA='lupaprev'+'a'*24; USER='lpv_'+'b'*24; GATEWAY='172.18.0.1'
class Cursor:
    def __init__(self,c):self.c=c;self.description=None;self.rows=[]
    def __enter__(self): return self
    def __exit__(self,*a):pass
    def __iter__(self):return iter(self.rows)
    def fetchall(self):return self.rows
    def execute(self,s,p=()):
        self.c.calls.append((s,p));r=self.c.answer(s,p);self.rows=r;self.description=(('x',),) if r else None
class Fake:
    def __init__(self,bad_grants=False,alias=False,over=False,timeout=3000,peer=GATEWAY,role_peer=None):self.peer=peer;self.role_peer=role_peer or peer;self.timeout=timeout;self.calls=[];self.rollbacks=0;self.bad=bad_grants;self.alias=alias;self.over=over
    def cursor(self):return Cursor(self)
    def rollback(self):self.rollbacks+=1
    def answer(self,s,p):
        if s.startswith(('SET SESSION','START TRANSACTION')):return []
        if s.startswith('SELECT DATABASE()'):return [{'db':SCHEMA,'u':USER+'@'+self.peer,'peer':USER+'@'+self.role_peer,'versao':'8.4.9','isolamento':'REPEATABLE-READ','ro':1,'limite_ms':self.timeout}]
        if s.startswith('SHOW GRANTS'):return [{'g':'GRANT USAGE ON *.* TO x'},{'g':('GRANT ALL PRIVILEGES ON *.* TO x' if self.bad else 'GRANT SELECT ON `'+SCHEMA+'`.* TO x')}]
        if 'information_schema.' in s:
            assert p[0]==SCHEMA and tuple(p[1:])==TABELAS
            if 'information_schema.TABLES' in s:return [{'tabela':t,'engine':'InnoDB','collation':'utf8mb4_unicode_ci'} for t in TABELAS]
            if 'information_schema.COLUMNS' in s:return [{'tabela':t,'nome':('ato_id' if t!='atos' else 'id'),'charset':'utf8mb4'} for t in TABELAS]
            return []
        if s.startswith('SELECT BINARY a.id'):
            if 'CASE WHEN' in s:
                ids=p[1:]
                return [{'id':x.encode(),'corpo_ato_id':x.encode(),'data_pub':date.fromisoformat(FIXTURE_DATA),'cabecalho':b'','rotulo':b'','processo':b'SEI-999999/000001/2042','entidade_sistema':None,'bytes_texto':len(FIXTURE_TEXTO.encode()),'texto':FIXTURE_TEXTO.encode()} for x in ids]
            return [{'id':x.encode(),'corpo_ato_id':(x.lower() if self.alias else x).encode(),'bytes_texto':len(FIXTURE_TEXTO.encode())} for x in p]
        if s.startswith('SELECT BINARY ato_id AS ato_id,BINARY natureza'):return [{'ato_id':x.encode(),'natureza':b'contratos'} for x in p]
        if s.startswith('SELECT COUNT(*) n'):return [{'n':1 if self.over else 0,'bytes_total':MAX_TOTAL_BODY+1 if self.over else 0,'bytes_linha':0}]
        if s.startswith('SELECT BINARY ato_id AS ato_id'):return []
        raise AssertionError('unexpected mock SQL')
class Test(unittest.TestCase):
    def test_guard_and_names(self):
        with patch.dict(os.environ,{},clear=True): self.assertFalse(permitido())
        with patch.dict(os.environ,ENV,clear=True):
            self.assertTrue(permitido());os.environ['DOERJ_HOST']='placeholder';self.assertFalse(permitido())
        self.assertEqual(esquema_seguro(SCHEMA),SCHEMA);self.assertEqual(usuario_seguro(USER),USER)
        for x in ('doerj','lupaprevbad','lupaprev'+'a'*23+';'):
            with self.assertRaises(Recusa):esquema_seguro(x)
    def test_exact_peer_from_gateway(self):
        self.assertEqual(peer_admin('root@'+GATEWAY,GATEWAY),GATEWAY)
        self.assertEqual(peer_admin('root@localhost',GATEWAY),'localhost')
        self.assertEqual(peer_admin('root@127.0.0.1',GATEWAY),'127.0.0.1')
        for peer in ('root@%', 'root@172.18.0.2','root@172.18.0.0/16','root@mysql','root@8.8.8.8','other@'+GATEWAY,'root@@'+GATEWAY):
            with self.assertRaises(Recusa):peer_admin(peer,GATEWAY)
        for gateway in ('8.8.8.8','127.0.0.1','169.254.0.1','172.18.0.1/32','172.18.0.%',None,123):
            with self.assertRaises(Recusa):gateway_seguro(gateway)
    def test_role_peer_mismatch(self):
        with patch.dict(os.environ,ENV,clear=True):
            for c in (Fake(peer='localhost'),Fake(role_peer='172.18.0.2')):
                with self.assertRaises(Recusa):MySQLFixtureReadOnly(c,SCHEMA,USER,GATEWAY,GATEWAY)
    def test_binary_text_strict(self):
        self.assertEqual(texto_exato(b'ABC'),'ABC')
        with self.assertRaises(Recusa):texto_exato('ABC')
        with self.assertRaises(Recusa):texto_exato(b'\xff')
    def test_bad_grants(self):
        with patch.dict(os.environ,ENV,clear=True):
            with self.assertRaises(Recusa):MySQLFixtureReadOnly(Fake(bad_grants=True),SCHEMA,USER,GATEWAY,GATEWAY)
    def test_timeout_readback_mismatch(self):
        with patch.dict(os.environ,ENV,clear=True):
            with self.assertRaises(Recusa):MySQLFixtureReadOnly(Fake(timeout=0),SCHEMA,USER,GATEWAY,GATEWAY)
    def test_14_batched_and_no_dml(self):
        with patch.dict(os.environ,ENV,clear=True):
            c=Fake();a=MySQLFixtureReadOnly(c,SCHEMA,USER,GATEWAY,GATEWAY)
            ids=[f'FICTICIO-{i+1:03d}' for i in range(64)]
            raw=congelar_fixture(a,ids,FIXTURE_DATA,'pr29-preview-mysql-fixture/1')
            self.assertEqual(a.selects,8)
            r=_preview_fixture(a,raw,sha(raw),'pr29-preview-mysql-fixture/1')
            self.assertEqual(r['consultas_select'],14);self.assertEqual(len(r['atos']),64)
            self.assertEqual(c.rollbacks,2)
            self.assertTrue(all(not q.startswith(('UPDATE','INSERT','DELETE','DROP','CREATE')) for q,_ in c.calls))
            self.assertTrue(any('BINARY a.id=BINARY c.ato_id' in q for q,_ in c.calls))
            self.assertEqual(sum('SELECT COUNT(*) n' in q for q,_ in c.calls),3)
    def test_alias_before_text_and_over_projection(self):
        with patch.dict(os.environ,ENV,clear=True):
            c=Fake();a=MySQLFixtureReadOnly(c,SCHEMA,USER,GATEWAY,GATEWAY)
            raw=congelar_fixture(a,['FICTICIO-001'],FIXTURE_DATA,'pr29-preview-mysql-fixture/1')
            c.alias=True;n=a.selects
            with self.assertRaises(Recusa):_preview_fixture(a,raw,sha(raw),'pr29-preview-mysql-fixture/1')
            self.assertEqual(a.selects-n,6)
            c.alias=False;c.over=True;n=a.selects
            with self.assertRaisesRegex(Recusa,'pré-projeção'):_preview_fixture(a,raw,sha(raw),'pr29-preview-mysql-fixture/1')
            self.assertEqual(a.selects-n,9)
if __name__=='__main__': unittest.main(verbosity=2)
