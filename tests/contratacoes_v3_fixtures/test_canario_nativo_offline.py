"""Contrato focal de guardas; sem conexão ou DB."""
import unittest
from unittest.mock import patch
import provar_t1_canario_nativo as n

class CurFake:
    def __init__(self):self.log=[];self.rowcount=1
    def execute(self,s,args=()):self.log.append(s)
    def fetchall(self):return ((0,),)

def record():
    f=dict(data_pub=n.D,cabecalho='',rotulo='',processo=n.t1.PROC,texto=n.TEXTO,entidade_sistema=None)
    ins=n.candidato.instrumentos(n.TEXTO,n.D,'',n.t1.PROC,None)[0]
    empresa=n.candidato.empresa_instrumento(ins)
    i=dict(ins,id=7,ato_id=n.A,rescisao=int(ins['rescisao']),inicio=None,fim=None,como='vigência não lida')
    e=dict(empresa,id=8,ato_id=n.A,cnpj_divergente=None,razao_do_cnpj=None)
    return {'fonte':f,'naturezas':[['contratos','automatico']], 'derivados':{n.I:[i],n.E:[e],n.L:[]}}

class NativeOffline(unittest.TestCase):
    def test_exact_preview_hmac_via_pure_functions(self):
        n.hashes()
        rec=record()
        before=n.rev.normalizar({n.A:rec},n.D)
        ops,_,cols=n.preview._pure_plan(n.candidato,n.rev,before)
        self.assertEqual(cols,3)
        after=n.esperado(before,ops)
        self.assertTrue(n.rev.igual(before[n.A]['derivados'][n.E],after[n.A]['derivados'][n.E]))
        fake=n.preview.FixtureFake({n.A:[rec]},{t:tuple(v[2]) for t,v in n.rev.TABELAS.items()})
        # O preview privado anterior fixava SHA do normalizador antigo;
        # nesta prova offline fornece-se explicitamente normalizador do commit atual (mesma canon/normalizar).
        with patch.object(n.preview,'modulos',return_value=(n.candidato,n.rev)):
            result=n.preview.preview(n.fx.RAIZ,fake,n.D,n.D,n.CUTOFF,[n.A],n.SALT)
        self.assertEqual(result['status'],'preview')
        self.assertEqual(result['hmac_sha256'],n.token(before,ops))
        self.assertEqual(result['linhas_gravadas'],0)
    def test_proxy_exact_one_with_real_candidate_guard(self):
        before=n.rev.normalizar({n.A:record()},n.D)
        ops,_,_=n.preview._pure_plan(n.candidato,n.rev,before)
        cur=CurFake();guard=n.UmUpdate(cur,ops[0]['alteracoes'])
        n.candidato._aplicar_derivados(guard,n.I,n.A,[('atualizar',ops[0]['alteracoes'],(0,))])
        self.assertEqual(len(cur.log),2)
        self.assertEqual(cur.log[1],'SHOW COUNT(*) WARNINGS')
        with self.assertRaisesRegex(RuntimeError,'segunda DML'):
            n.candidato._aplicar_derivados(guard,n.I,n.A,[('atualizar',{'fim':n.D},(99,))])
        self.assertEqual(len(cur.log),2)
    def test_optin_refuses_before_connections_can_be_used(self):
        with self.assertRaisesRegex(RuntimeError,'fixture sem opt-in'):
            n.prova_nativa(None,None,'invalid',None,{})
if __name__=='__main__':unittest.main()
