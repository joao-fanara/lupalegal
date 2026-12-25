"""Contraprovas sem rede, chave real ou banco. Reproduz falhas do CLI anterior."""
import contextlib,hashlib,io,json,tempfile,unittest,urllib.error
from pathlib import Path
from unittest.mock import patch
from tools import doerj_ceis as c
A='90.000.009/0001-95';B='90.000.012/0001-09' # unicamente identificadores fixture
def rec(x):return {'sancionado':{'codigoFormatado':x,'nome':'XYZ FICTICIO'}}
def enc(x):return json.dumps(x).encode()
class Lote(unittest.TestCase):
    def setUp(self):
        t=tempfile.TemporaryDirectory();self.addCleanup(t.cleanup)
        self.root=Path(t.name);self.out=self.root/'saida';self.out.mkdir()
        self.a=self.out/'sancionados.jsonl';self.m=self.out/'resumo.json'
        self.a.write_bytes(b'ANTERIOR');self.m.write_bytes(b'ANTERIOR')
    def rodar(self,seq,cnpjs=(A,B),extra=(),falha_saida=False):
        stdout=io.StringIO();stderr=io.StringIO()
        def fake(*a,**k):
            x=next(respostas)
            if isinstance(x,BaseException):raise x
            return io.BytesIO(x)
        respostas=iter(seq);real_replace=c.os.replace
        def trocar(src,dst):
            if falha_saida and Path(dst).name=='resumo.json':raise OSError('fixture')
            return real_replace(src,dst)
        with patch.object(c,'RAIZ',self.root),patch.object(c,'ler_chave',return_value='FICTICIA'),patch.object(c.urllib.request,'urlopen',side_effect=fake) as req,patch.object(c.time,'sleep'),patch.object(c.os,'replace',side_effect=trocar),contextlib.redirect_stdout(stdout),contextlib.redirect_stderr(stderr):
            try:rc=c.main(['--cnpj',*cnpjs,'--saida','saida','--pausa','0',*extra])
            except SystemExit as e:rc=e.code
        return rc,req.call_count,stdout.getvalue()
    def retido(self):
        self.assertEqual(self.a.read_bytes(),b'ANTERIOR');self.assertEqual(self.m.read_bytes(),b'ANTERIOR')
    def test_parcial_nao_substitui_nem_afirma_ausencia(self):
        self.assertEqual(self.rodar([b'[]',b'[]',urllib.error.HTTPError('https://example.invalid',403,'fixture',None,None)])[:2],(1,3))
        self.retido()
    def test_bases_vazias_duplicadas_ou_desconhecidas(self):
        for base in ('','ceis,ceis','outra'):
            self.assertEqual(self.rodar([],cnpjs=(A,),extra=('--bases',base)),(2,0,''))
            self.retido()
    def test_cnpj_invalido_no_lote(self):
        self.assertEqual(self.rodar([],cnpjs=(A,'123')),(2,0,''));self.retido()
    def test_identidade_ausente_divergente_malformada(self):
        for payload in [b'[{}]',enc([rec(B)]),b'[1]',b'["\\ud800"]',b'{inv']:
            self.assertEqual(self.rodar([payload],cnpjs=(A,)),(2,1,''));self.retido()
    def test_pagina_40_cheia_inconclusiva(self):
        self.assertEqual(self.rodar([enc([rec(A)]*15)]*40,cnpjs=(A,),extra=('--bases','ceis')),(2,40,''));self.retido()
    def test_lote_completo_explica_recorte_e_integridade(self):
        rc,calls,stdout=self.rodar([enc([rec(A)]),b'[]',b'[]',b'[]'])
        self.assertEqual((rc,calls),(0,4))
        m=json.loads(self.m.read_bytes());self.assertTrue(m['completo']);self.assertEqual(m['erros'],0)
        self.assertEqual(m['alvos'],[A,B]);self.assertEqual(m['bases'],['ceis','cnep'])
        self.assertEqual(m['com_sancao'],[A]);self.assertEqual(m['sem_registro_nas_bases_consultadas'],[B])
        self.assertEqual(m['sancionados_sha256'],hashlib.sha256(self.a.read_bytes()).hexdigest())
    def test_falha_na_segunda_troca_restaura_anterior(self):
        self.assertEqual(self.rodar([b'[]',b'[]'],cnpjs=(A,),falha_saida=True),(2,2,''));self.retido()
    def test_escritor_concorrente_conserva_lock_e_saida(self):
        lock=self.out/'.publicando-ceis';lock.mkdir()
        self.assertEqual(self.rodar([b'[]',b'[]'],cnpjs=(A,)),(2,2,''))
        self.retido();self.assertTrue(lock.is_dir())
    def test_identificador_ascii_estrito_na_consulta_e_resposta(self):
        ascii_a='90000009000195'
        unicode_a=''.join(chr(ord(ch)+0xFF10-ord('0')) for ch in ascii_a)
        for bad in ('XYZ'+ascii_a,ascii_a+'XYZ',unicode_a,'９'+ascii_a[1:], ' '+ascii_a, ascii_a+' ', '90.000.009-0001/95'):
            with self.subTest(bad=bad):
                self.assertFalse(c.cnpj_valido(bad))
                self.assertEqual(self.rodar([],cnpjs=(bad,)),(2,0,''));self.retido()
                self.assertEqual(self.rodar([enc([rec(bad)])],cnpjs=(A,)),(2,1,''));self.retido()
        self.assertTrue(c.cnpj_valido(ascii_a));self.assertTrue(c.cnpj_valido(A))
    def test_json_duplicado_inclusive_identidade(self):
        for payload in (
            ('[{"sancionado":{"codigoFormatado":"'+B+'"},"sancionado":{"codigoFormatado":"'+A+'"}}]').encode(),
            ('[{"sancionado":{"codigoFormatado":"'+B+'","codigoFormatado":"'+A+'"}}]').encode(),
            ('[{"sancionado":{"codigoFormatado":"'+A+'"},"motivo":"x","motivo":"x"}]').encode(),
        ):
            with self.subTest(payload=payload):
                self.assertEqual(self.rodar([payload],cnpjs=(A,)),(2,1,''));self.retido()
    def test_ascii_sem_mascara_e_mascara_sao_equivalentes(self):
        ascii_a='90000009000195'
        rc,n,_=self.rodar([enc([rec(ascii_a)]),b'[]'],cnpjs=(ascii_a,))
        self.assertEqual((rc,n),(0,2));m=json.loads(self.m.read_bytes());self.assertEqual(m['alvos'],[A])
    def test_nao_limpa_prefixo_ou_espaco_do_arquivo(self):
        f=self.root/'entrada.txt'
        for text in ('XYZ90000009000195',' 90000009000195','90000009000195 '):
            f.write_text(text+'\n')
            self.assertEqual(self.rodar([],cnpjs=(A,),extra=('--arquivo',str(f))),(2,0,''));self.retido()
    def prevoo(self,extra,credencial_mock=True,falhar_caminho=None):
        stdout=io.StringIO();stderr=io.StringIO()
        chave=patch.object(c,'ler_chave',return_value='FICTICIA') if credencial_mock else contextlib.nullcontext()
        original=Path.read_text
        def read_fixture(path,*a,**kw):
            if falhar_caminho is not None and path==falhar_caminho:
                raise PermissionError(13,'fixture acesso negado')
            return original(path,*a,**kw)
        with patch.object(c,'RAIZ',self.root),patch.dict(c.os.environ,{},clear=True),chave,patch.object(Path,'read_text',read_fixture),patch.object(c.urllib.request,'urlopen',side_effect=AssertionError('request proibido')) as req,contextlib.redirect_stdout(stdout),contextlib.redirect_stderr(stderr):
            try:rc=c.main(['--cnpj',A,'--saida','saida',*extra])
            except SystemExit as e:rc=e.code
        self.assertEqual(rc,2);self.assertEqual(req.call_count,0);self.assertEqual(stdout.getvalue(),'')
        self.assertNotIn('Traceback',stderr.getvalue());self.assertNotIn('nada consta',stderr.getvalue())
        self.retido()
        return stderr.getvalue()
    def test_pausa_nao_finita_ou_negativa_sem_request(self):
        for val in ('nan','inf','-inf','-1'):
            with self.subTest(val=val):
                self.assertIn('finita e não negativa',self.prevoo(['--pausa='+val]))
        for value in (float('nan'),float('inf'),float('-inf'),-1.0):
            with patch.object(c.urllib.request,'urlopen',side_effect=AssertionError('request proibido')) as req:
                with self.assertRaises(c.CeisErro):c.consultar(A,chave='FICTICIA',pausa=value)
                req.assert_not_called()
    def test_arquivo_cnpjs_inexistente_diretorio_e_utf8(self):
        f=self.root/'entrada.txt'
        self.assertIn('FileNotFoundError',self.prevoo(['--arquivo',str(f)]))
        f.mkdir()
        self.assertIn('IsADirectoryError',self.prevoo(['--arquivo',str(f)]));f.rmdir()
        f.write_bytes(b'\xff')
        self.assertIn('UTF-8 inválida',self.prevoo(['--arquivo',str(f)]))
    def test_arquivo_cnpjs_sem_permissao_exibe_causa(self):
        f=self.root/'entrada.txt';f.write_text(A)
        self.assertIn('PermissionError: fixture acesso negado',self.prevoo(['--arquivo',str(f)],falhar_caminho=f))
    def test_credencial_ausente_vazia_ilegivel(self):
        env=self.root/'.env'
        self.assertIn('.env não encontrado',self.prevoo([],credencial_mock=False))
        env.write_text('OUTRA=fixture')
        self.assertIn('CEIS_API_KEY ausente',self.prevoo([],credencial_mock=False))
        env.write_text('CEIS_API_KEY=""')
        self.assertIn('CEIS_API_KEY vazia',self.prevoo([],credencial_mock=False))
        env.write_bytes(b'\xff')
        self.assertIn('UTF-8 inválida',self.prevoo([],credencial_mock=False))
        env.unlink();env.mkdir()
        self.assertIn('IsADirectoryError',self.prevoo([],credencial_mock=False));env.rmdir()
    def test_credencial_sem_permissao_exibe_causa_sem_conteudo(self):
        f=self.root/'.env';f.write_text('CEIS_API_KEY=FICTICIO_NAO_EXIBIR')
        e=self.prevoo([],credencial_mock=False,falhar_caminho=f)
        self.assertIn('PermissionError: fixture acesso negado',e);self.assertNotIn('FICTICIO_NAO_EXIBIR',e)
if __name__=='__main__':unittest.main()
