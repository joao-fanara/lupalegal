"""Contraprovas da guarda: nenhum banco real no teste offline."""
import copy
import os
import re
import subprocess
import sys
import types
from pathlib import Path
from unittest import TestCase, main
from unittest.mock import Mock, patch

RAIZ = Path(__file__).resolve().parents[2]
import guard as alvo  # noqa: E402

ID = 'a' * 64
GW = '172.18.0.1'
RUN = '42-1'
NOME = 'percona57-' + RUN
AMB = {'LUPA_PROVA_PERCONA57':'1','GITHUB_ACTIONS':'true','RUNNER_ENVIRONMENT':'github-hosted','RUNNER_OS':'Linux',
       'GITHUB_REPOSITORY':'joao-fanara/lupalegal','GITHUB_EVENT_NAME':'push','GITHUB_REF':'refs/heads/codex/ack63-nucleo-fixture-percona','GITHUB_REF_TYPE':'branch','GITHUB_RUN_ID':'42','GITHUB_RUN_ATTEMPT':'1',
       'LUPA_PERCONA_CONTAINER_ID':ID,'LUPA_PERCONA_GATEWAY':GW,'DOERJ_HOST':'127.0.0.1','DOERJ_PORT':'3357','DOERJ_USER':'root','DOERJ_SENHA':''}
BIND = [{'HostIp':'127.0.0.1','HostPort':'3357'}]
INFO = {'Id':ID,'Name':'/'+NOME,'State':{'Running':True},'Config':{'Image':alvo.IMAGEM,'Labels':{'lupalegal.fixture':RUN},
        'Env':['MYSQL_ALLOW_EMPTY_PASSWORD=yes','MYSQL_ROOT_HOST='+GW,'PERCONA_TELEMETRY_DISABLE=1']},
        'HostConfig':{'PortBindings':{'3306/tcp':BIND},'NetworkMode':NOME,'Privileged':False},'NetworkSettings':{'Ports':{'3306/tcp':BIND},'Networks':{NOME:{'Gateway':GW}}},'Mounts':[]}
CERTO = dict(ambiente=AMB, versao='5.7.44-48', comentario='Percona Server (GPL), Release 48, Revision 497f936a373',
             modo=','.join(sorted(alvo.MODO)), bancos=set(alvo.DO_SISTEMA))

class Recusa(TestCase):
    def test_so_o_descartavel_certo(self):
        self.assertIsNone(alvo.recusa(**CERTO))
        for troca in ({'ambiente':{}},{'versao':'5.7.44'},{'versao':'5.7.44-49'},{'versao':'8.4.9'},
                      {'comentario':'MySQL Community Server'},{'comentario':'Percona Server (GPL), Release 48, Revision diferente'},{'modo':'NO_ENGINE_SUBSTITUTION'},
                      {'bancos':CERTO['bancos']|{'doerj'}},{'bancos':set()}):
            with self.subTest(troca=troca):self.assertTrue(alvo.recusa(**{**CERTO,**troca}))
    def test_ambiente_invalido_nem_inspeciona_nem_conecta(self):
        driver=types.SimpleNamespace(connect=Mock(side_effect=AssertionError('não conectar')))
        for k,v in [('LUPA_PROVA_PERCONA57','0'),('GITHUB_ACTIONS','false'),('RUNNER_ENVIRONMENT','self-hosted'),('RUNNER_OS','Windows'),
                    ('GITHUB_REPOSITORY','outro/repo'),('GITHUB_EVENT_NAME','pull_request_target'),('GITHUB_EVENT_NAME','pull_request'),('GITHUB_REF','refs/heads/main'),('GITHUB_REF_TYPE','tag'),('GITHUB_HEAD_REF','outra'),('GITHUB_BASE_REF','outra'),('DOERJ_HOST','10.0.0.1'),('DOERJ_HOST','localhost'),
                    ('DOERJ_PORT','3306'),('DOERJ_USER','outro'),('DOERJ_SENHA','x'),('DOERJ_BANCO','doerj'),('LUPA_PERCONA_CONTAINER_ID','x'),
                    ('LUPA_PERCONA_GATEWAY','8.8.8.8'),('GITHUB_RUN_ID','x')]:
            with self.subTest(k=k),patch.dict(os.environ,{**AMB,k:v},clear=True),patch.dict(sys.modules,{'pymysql':driver}),patch.object(alvo,'verificar_container') as inspect:
                self.assertEqual(alvo.main(),2);inspect.assert_not_called();driver.connect.assert_not_called()
        with patch.dict(os.environ,{k:v for k,v in AMB.items() if k!='DOERJ_SENHA'},clear=True),patch.dict(sys.modules,{'pymysql':driver}):
            self.assertEqual(alvo.main(),2);driver.connect.assert_not_called()
    def test_container_exato(self):
        self.assertIsNone(alvo.provar_container(AMB,INFO))
        for path,value in [(('Id',),'b'*64),(('Name',),'/outro'),(('State','Running'),False),(('Config','Image'),'percona/percona-server:5.7.44'),
                           (('Config','Labels','lupalegal.fixture'),'43-1'),(('HostConfig','PortBindings'),{'3306/tcp':[{'HostIp':'0.0.0.0','HostPort':'3357'}]}),
                           (('NetworkSettings','Networks'),{NOME:{'Gateway':'172.18.0.2'}}),(('Mounts',),[{'Type':'bind'}]),(('HostConfig','Binds'),['/host:/container']),(('HostConfig','Privileged'),True),(('HostConfig','NetworkMode'),'host'),
                           (('Config','Env'),['MYSQL_ALLOW_EMPTY_PASSWORD=yes','MYSQL_ROOT_HOST=%','PERCONA_TELEMETRY_DISABLE=1'])]:
            x=copy.deepcopy(INFO);target=x
            for k in path[:-1]:target=target[k]
            target[path[-1]]=value
            with self.subTest(path=path):self.assertTrue(alvo.provar_container(AMB,x))
    def test_container_invalido_nao_conecta(self):
        driver=types.SimpleNamespace(connect=Mock(side_effect=AssertionError('não conectar')))
        with patch.dict(os.environ,AMB,clear=True),patch.dict(sys.modules,{'pymysql':driver}),patch.object(alvo,'verificar_container',return_value='fixture divergente'):
            self.assertEqual(alvo.main(),2);driver.connect.assert_not_called()
    def test_sem_gate_sai_com_erro_e_nao_com_sucesso(self):
        r=subprocess.run([sys.executable,str(RAIZ/'tests/ack63_fixtures/guard.py')],capture_output=True,text=True,encoding='utf-8',
                         env={'PATH':os.environ.get('PATH',''),'PYTHONUTF8':'1','DOERJ_HOST':'127.0.0.1','DOERJ_PORT':'1'})
        self.assertEqual(r.returncode,2);self.assertIn('RECUSADO',r.stderr)
    def test_helper_direto_sem_permissao_recusa_antes_de_conectar(self):
        driver=types.SimpleNamespace(connect=Mock(side_effect=AssertionError('não conectar')))
        self.assertEqual(alvo.executar_fixture(driver),2)
        driver.connect.assert_not_called()
    def test_fluxo_da_ci_usa_versao_e_modo_exatos(self):
        y=(RAIZ/'.github/workflows/ack63-nucleo-percona.yml').read_text(encoding='utf-8')
        self.assertIn(f'percona/percona-server:{alvo.VERSAO} ',y)
        self.assertNotRegex(y,r'percona/percona-server:5\.7\.44(?:\s|[\'\"])')
        self.assertEqual(set(re.search(r'--sql-mode=([A-Z_,]+)',y).group(1).split(',')),alvo.MODO)
        self.assertIn('LUPA_PROVA_PERCONA57',y);self.assertIn('LUPA_PERCONA_CONTAINER_ID',y);self.assertIn('Ran 7 tests',y)
        self.assertIn('push:',y);self.assertIn('refs/heads/codex/ack63-nucleo-fixture-percona',y)
        self.assertNotIn('pull_request:',y);self.assertNotIn('workflow_dispatch:',y)
        self.assertNotRegex(y,r'secrets\.|continue-on-error|MYSQL_ROOT_HOST=%')

if __name__=='__main__':main()
