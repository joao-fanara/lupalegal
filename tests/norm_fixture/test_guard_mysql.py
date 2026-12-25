"""Offline guard/provenance unit tests: never connect or import driver."""
import sys,unittest
from unittest.mock import patch
import prova_mysql as h

ENV={'GITHUB_ACTIONS':'true','RUNNER_ENVIRONMENT':'github-hosted','NORM_FIXTURE_CI':'mysql84-ephemeral'}
GOOD='norm_fixture_'+'a'*32
class Guards(unittest.TestCase):
    def tearDown(self):
        h.CI_ARMED=False;h.CREATED.clear()
    def test_cli_and_env_require_all(self):
        for omit in ENV:
            with patch.dict('os.environ',{k:v for k,v in ENV.items() if k!=omit},clear=True),patch.object(sys,'argv',['h','--ci-disposable']):
                with self.assertRaises(SystemExit):h.gate()
                self.assertFalse(h.CI_ARMED)
    def test_self_hosted_refused(self):
        with patch.dict('os.environ',{**ENV,'RUNNER_ENVIRONMENT':'self-hosted'},clear=True),patch.object(sys,'argv',['h','--ci-disposable']):
            with self.assertRaises(SystemExit):h.gate()
            self.assertFalse(h.CI_ARMED)
    def test_no_cli_refused(self):
        with patch.dict('os.environ',ENV,clear=True),patch.object(sys,'argv',['h']):
            with self.assertRaises(SystemExit):h.gate()
    def test_unarmed_direct_calls(self):
        for f,args in [(h.run,()),(h.connect,()),(h.connect,(GOOD,)),(h.create,(None,)),(h.schema,(None,)),(h.drop,(None,GOOD)),(h.q,(None,'SELECT 1'))]:
            with self.subTest(f=f.__name__),self.assertRaises(h.Bloqueado):f(*args)
    def test_armed_but_changed_env(self):
        with patch.dict('os.environ',ENV,clear=True),patch.object(sys,'argv',['h','--ci-disposable']):
            h.gate()
            with patch.dict('os.environ',{'RUNNER_ENVIRONMENT':'self-hosted'}):
                with self.assertRaises(h.Bloqueado):h.connect()
    def test_name_gate(self):
        for value in ('lupalegal','norm_fixture_x','norm_fixture_'+'A'*32,'norm_fixture_'+'a'*32+'\n',None):
            with self.assertRaises(h.Bloqueado):h.name_ok(value)
        h.name_ok(GOOD)
    def test_nonadmin_rejects_uncreated_without_driver(self):
        with patch.dict('os.environ',ENV,clear=True),patch.object(sys,'argv',['h','--ci-disposable']):
            h.gate()
            with self.assertRaises(h.Bloqueado):h.connect(GOOD)
            with self.assertRaises(h.Bloqueado):h.connect('lupalegal')
    def test_schema_wrong_or_uncreated_selected_database(self):
        with patch.dict('os.environ',ENV,clear=True),patch.object(sys,'argv',['h','--ci-disposable']):
            h.gate()
            for db in ('lupalegal',GOOD,None):
                with patch.object(h,'q',return_value=((db,),)) as q:
                    with self.assertRaises(h.Bloqueado):h.schema(None)
                    self.assertEqual(q.call_count,1) # only SELECT DATABASE; no schema SQL
    def test_create_drop_require_admin_and_registered_name(self):
        with patch.dict('os.environ',ENV,clear=True),patch.object(sys,'argv',['h','--ci-disposable']):
            h.gate()
            with patch.object(h,'q',return_value=((GOOD,),)) as q:
                with self.assertRaises(h.Bloqueado):h.create(None)
                with self.assertRaises(h.Bloqueado):h.drop(None,GOOD)
                self.assertEqual(q.call_count,2)
            with patch.object(h,'q',return_value=((None,),)) as q:
                with self.assertRaises(h.Bloqueado):h.drop(None,GOOD)
                self.assertEqual(q.call_count,1)
if __name__=='__main__':unittest.main()
