import os,unittest
from unittest.mock import patch
from mysql_guards import *
from provar_phase2_mysql import Prova,DDL,TABELAS
S='lupaph57'+'a'*24;G='172.18.0.1'
ENV={'GITHUB_ACTIONS':'true','RUNNER_ENVIRONMENT':'github-hosted','RUNNER_OS':'Linux','GITHUB_REPOSITORY':'joao-fanara/lupalegal','GITHUB_EVENT_NAME':'pull_request','LUPA_PHASE2_MYSQL57_CI':'1'}
class Guards(unittest.TestCase):
 def test_environment(self):
  with patch.dict(os.environ,{},clear=True):self.assertFalse(permitido())
  with patch.dict(os.environ,ENV,clear=True):
   self.assertTrue(permitido());os.environ['DOERJ_HOST']='placeholder';self.assertFalse(permitido())
 def test_peer(self):
  self.assertEqual(peer_admin('root@'+G,G),G)
  for v in ('root@%','root@172.18.0.2','root@8.8.8.8','root@mysql','x@'+G):
   with self.assertRaises(Recusa):peer_admin(v,G)
  with self.assertRaises(Recusa):gateway_seguro('8.8.8.8')
 def test_schema_user(self):
  self.assertEqual(esquema_seguro(S),S);self.assertEqual(usuario_seguro('lph57_'+'b'*24),'lph57_'+'b'*24)
  for v in ('doerj','lupaph_%','lupaph57'+'a'*23+';'):
   with self.assertRaises(Recusa):esquema_seguro(v)
 def test_exact_grants(self):
  vals=[g+" TO 'lph_test'@'172.18.0.1'" for g in grants_esperados(S)];verificar_grants(vals,S)
  for bad in (vals+['GRANT ALL ON *.* TO x'],[g.replace('GRANT INSERT ON','GRANT INSERT, UPDATE ON') for g in vals],vals[:-1],vals[:-1]+[vals[-1]+' WITH GRANT OPTION']):
   with self.assertRaises(Recusa):verificar_grants(bad,S)
 def test_strict_official_server_version(self):
  for v in ('5.7.44','5.7.44-log'):self.assertEqual(versao_segura(v),v)
  for v in ('5.7.44-48','5.7.43','8.4.13','10.11.8-MariaDB','5.7.44 fake',None):
   with self.assertRaises(Recusa):versao_segura(v)
 def test_57_dialect_and_session_readback(self):
  self.assertEqual(SHARED_READ,' LOCK IN SHARE MODE')
  self.assertIn('@@tx_isolation',SESSION_READBACK);self.assertIn('@@tx_read_only',SESSION_READBACK)
  verificar_sessao(('REPEATABLE-READ',0,1,3000),False);verificar_sessao(('REPEATABLE-READ',1,1,3000),True)
  for r in (('READ-COMMITTED',1,1,3000),('REPEATABLE-READ',0,1,3000),('REPEATABLE-READ',1,50,3000),('REPEATABLE-READ',1,1,0)):
   with self.assertRaises(Recusa):verificar_sessao(r,True)
 def test_ddl_fixture_only(self):
  self.assertEqual(len(DDL),4);self.assertEqual(len(TABELAS),4);self.assertTrue(all(x.startswith('CREATE TABLE ') and x.endswith('ENGINE=InnoDB') for x in DDL))
  with patch.dict(os.environ,{},clear=True):
   with self.assertRaises(Recusa):Prova(None,None,G,G)
if __name__=='__main__':unittest.main(verbosity=2)
