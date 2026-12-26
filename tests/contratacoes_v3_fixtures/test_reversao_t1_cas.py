import unittest
from copy import deepcopy
from datetime import date
from decimal import Decimal
import reversao_t1_cas as rev

D=date(2046,12,14)
A='T1-FICT-A'
B='T1-FICT-B'
C='T1-FICT-C-RETIDO'
I='contratacao_instrumento'
L='licitacao_publicacao'
E='contratacao_empresa'

def row(t,ato,**kw):
    r=dict.fromkeys(rev.TABELAS[t][2])
    r.update(ato_id=ato,**kw)
    return r

def imagem(ato):
    return {'fonte':dict(data_pub=D,cabecalho='Fictício',rotulo=None,processo='SEI-FICT-2046',
                         texto='Instrumento fictício',entidade_sistema='XYZ'),
            'naturezas':[['contratos','automatico']],
            'derivados':{t:[] for t in rev.TABELAS}}

def casos():
    antes={A:imagem(A),B:imagem(B),C:imagem(C)}
    antes[A]['derivados'][I].append(row(I,A,id=11,ordem=1,tipo='contrato',instrumento='XYZ',como='sem prazo',rescisao=0,valor_num=Decimal('10.00')))
    # A contém lacuna legítima; C contém a divergência SIGA que deve ficar estática.
    antes[A]['derivados'][E].append(row(E,A,id=22,fonte='instrumento',ordem=1,papel='contratada',nome='XYZ',nome_normalizado='xyz'))
    antes[C]['derivados'][E].append(row(E,C,id=23,fonte='instrumento',ordem=1,papel='contratada',nome='XYZ',nome_normalizado='xyz',
                                        cnpj_divergente='00000000000000',razao_do_cnpj='Titular fictício'))
    depois=deepcopy(antes)
    depois[A]['derivados'][I][0].update(fim=date(2047,1,1),como='fim explicitado no extrato')
    depois[A]['derivados'][E][0].update(cnpj='00000000000000',origem_cnpj='texto')
    depois[A]['derivados'][L].append(row(L,A,fase='dispensa',trecho='Exemplo fictício',valor=Decimal('2.00')))
    depois[B]['derivados'][I].append(row(I,B,id=33,ordem=1,tipo='contrato',instrumento='XYZ',como='texto',rescisao=0))
    return antes,depois

class Reversao(unittest.TestCase):
    def setUp(self):
        self.a,self.b=casos()
        self.plano=rev.criar_plano(self.a,self.b,D)
    def aplicar(self,f):
        return rev.reverter_sintetico(f,self.plano,self.plano['sha_plano'])
    def recusa_estado(self,estado):
        f=rev.FakeTxn(estado)
        with self.assertRaises(rev.Recusa): self.aplicar(f)
        self.assertTrue(rev.igual(f.estado,estado))
        self.assertFalse(any(isinstance(x,tuple) and x[0]=='CAS' for x in f.log))
        self.assertEqual(f.log[-1],'ROLLBACK')
    def test_reverte_chaves_e_preserva_ids_e_curadoria(self):
        f=rev.FakeTxn(self.b)
        self.assertEqual(self.aplicar(f),'revertido')
        self.assertTrue(rev.igual(f.estado,self.a))
        self.assertEqual(f.estado[A]['derivados'][I][0]['id'],11)
        self.assertEqual(f.estado[A]['derivados'][E][0]['id'],22)
        self.assertEqual(f.estado[C]['derivados'][E][0]['razao_do_cnpj'],'Titular fictício')
        self.assertIsNone(f.estado[A]['derivados'][E][0]['cnpj'])
        self.assertEqual(f.log[:3],['BEGIN',('LOCK',A),('LOCK',B)])
        self.assertEqual(f.log[-1],'COMMIT')
        self.assertEqual(len(self.plano['ops']),4)
    def test_gate_rejeita_delta_de_ato_curado(self):
        for campo,valor in [('cnpj_divergente','00000000000000'),('razao_do_cnpj','titular'),('razao_do_cnpj','')]:
            antes=deepcopy(self.a); depois=deepcopy(self.a)
            for im in (antes,depois):
                im[A]['derivados'][E][0][campo]=valor
            depois[A]['derivados'][I][0].update(fim=date(2047,1,1),como='fim explicitado no extrato')
            with self.subTest(campo=campo,valor=valor), self.assertRaisesRegex(rev.Recusa,'ato retido'):
                rev.criar_plano(antes,depois,D)
            depois=deepcopy(antes)
            depois[A]['derivados'][E][0].update(cnpj='00000000000000',origem_cnpj='texto')
            with self.assertRaisesRegex(rev.Recusa,'ato retido'):
                rev.criar_plano(antes,depois,D)
    def test_gate_permite_ato_retido_estatico(self):
        self.assertFalse(any(op['ato']==C for op in self.plano['ops']))
        f=rev.FakeTxn(self.b)
        self.assertEqual(self.aplicar(f),'revertido')
        self.assertEqual(f.estado[C],self.a[C])
    def test_repeticao_estado_anterior_sem_dml(self):
        f=rev.FakeTxn(self.b)
        self.aplicar(f); n=f.n
        self.assertEqual(self.aplicar(f),'ja_no_estado_anterior')
        self.assertEqual(f.n,n)
        self.assertEqual(f.log[-1],'ROLLBACK')
    def test_sem_delta(self):
        p=rev.criar_plano(self.a,self.a,D); f=rev.FakeTxn(self.a)
        self.assertEqual(rev.reverter_sintetico(f,p,p['sha_plano']),'sem_alteracao')
        self.assertEqual(f.n,0)
    def test_falha_segunda_operacao_reverte_primeira(self):
        f=rev.FakeTxn(self.b,falha_na=2)
        with self.assertRaisesRegex(RuntimeError,'fictícia'): self.aplicar(f)
        self.assertTrue(rev.igual(f.estado,self.b))
        self.assertEqual(f.n,2)
        self.assertEqual(f.log[-1],'ROLLBACK')
    def test_cas_zero_segunda_operacao_reverte_primeira(self):
        f=rev.FakeTxn(self.b,cas_zero_na=2)
        with self.assertRaisesRegex(rev.Recusa,'CAS'): self.aplicar(f)
        self.assertTrue(rev.igual(f.estado,self.b))
        self.assertEqual(f.log[-1],'ROLLBACK')
    def test_mutacao_pos_dml_verificacao_final_aborta(self):
        def mutar(fake,op):
            if fake.n==4:
                fake.estado[A]['derivados'][I][0]['objeto']='alterado em trigger fictício'
        f=rev.FakeTxn(self.b,mutar_final=mutar)
        with self.assertRaisesRegex(rev.Recusa,'imagem final'): self.aplicar(f)
        self.assertTrue(rev.igual(f.estado,self.b))
    def test_curadoria_siga_posterior_recusa_todo_lote(self):
        x=deepcopy(self.b)
        x[A]['derivados'][E][0].update(cnpj=None,origem_cnpj=None,razao_do_cnpj='Titular atualizado')
        self.recusa_estado(x)
    def test_fonte_ou_natureza_posterior_recusa(self):
        for campo,valor in [('texto','novo'),('processo','novo'),('cabecalho','novo'),('data_pub',date(2046,12,15))]:
            x=deepcopy(self.b); x[B]['fonte'][campo]=valor
            self.recusa_estado(x)
        x=deepcopy(self.b); x[B]['naturezas'].append(['compras','conferido'])
        self.recusa_estado(x)
    def test_ato_inexistente(self):
        x=deepcopy(self.b); del x[B]
        self.recusa_estado(x)
    def test_linha_inexistente_e_linha_extra(self):
        x=deepcopy(self.b); x[A]['derivados'][L]=[]
        self.recusa_estado(x)
        x=deepcopy(self.b); x[B]['derivados'][E].append(row(E,B,id=44,fonte='instrumento',ordem=1,papel='contratada',nome='extra',nome_normalizado='extra'))
        self.recusa_estado(x)
    def test_id_fisico_modificado(self):
        x=deepcopy(self.b); x[A]['derivados'][I][0]['id']=55
        self.recusa_estado(x)
    def test_estado_misto_anterior_posterior_recusa(self):
        x=deepcopy(self.b); x[B]=deepcopy(self.a[B])
        self.recusa_estado(x)
    def test_plano_imagens_escopo_e_campo_invalidos(self):
        for alter in ('removido','id','curadoria','material','fonte','natureza','coluna'):
            x=deepcopy(self.b)
            if alter=='removido': x[A]['derivados'][I]=[]
            elif alter=='id': x[A]['derivados'][I][0]['id']=55
            elif alter=='curadoria': x[A]['derivados'][E][0]['razao_do_cnpj']='novo'
            elif alter=='material': x[A]['derivados'][I][0]['instrumento']='novo'
            elif alter=='fonte': x[A]['fonte']['texto']='novo'
            elif alter=='natureza': x[A]['naturezas']=[]
            else: del x[A]['derivados'][I][0]['valor_num']
            with self.subTest(alter=alter), self.assertRaises(rev.Recusa): rev.criar_plano(self.a,x,D)
    def test_plano_adulterado_ou_sem_confirmacao_recusa_antes_begin(self):
        f=rev.FakeTxn(self.b)
        with self.assertRaises(rev.Recusa): rev.reverter_sintetico(f,self.plano,'sem-confirmacao')
        x=deepcopy(self.plano); x['ops'][0]['campos']=['id']
        with self.assertRaises(rev.Recusa): rev.reverter_sintetico(f,x,self.plano['sha_plano'])
        self.assertEqual(f.log,[])
    def test_adaptador_real_recusado(self):
        with self.assertRaisesRegex(rev.Recusa,'fake'): rev.reverter_sintetico(object(),self.plano,self.plano['sha_plano'])
    def test_sql_compara_todas_colunas_e_chaves_sem_limitar_rowcount(self):
        for op in self.plano['ops']:
            s,p=rev.sql_cas(op); cols=rev.TABELAS[op['tabela']][2]
            self.assertEqual(s.count('<=>'),len(cols))
            self.assertNotIn('LIMIT',s)
            self.assertEqual(s.count('%s'),len(p))
            self.assertIn('BINARY `ato_id` <=> BINARY %s',s)
            if 'id' in cols:self.assertIn('`id` <=> %s',s)
            if 'valor_num' in cols:self.assertIn('`valor_num` <=> %s',s)
            if 'cnpj_divergente' in cols:self.assertIn('BINARY `cnpj_divergente` <=> BINARY %s',s)
    def test_ordem_travas_e_range_vazio(self):
        s=[x[0] for x in rev.sql_travas(A)]
        self.assertEqual(len(s),6)
        self.assertTrue(all(x.endswith('FOR UPDATE') for x in s))
        for stmt,t in zip(s,['atos','ato_corpo','ato_natureza',I,L,E]): self.assertIn(t,stmt)
        self.assertIn('FORCE INDEX (`ux_empresa_ato`)',s[-1])
    def test_tipos_null_e_vazio_e_decimal(self):
        self.assertFalse(rev.igual(None,''))
        self.assertTrue(rev.igual(Decimal('10.00'),Decimal('10')))
        self.assertFalse(rev.igual(Decimal('10.01'),Decimal('10')))
        self.assertFalse(rev.igual('ç','ç'))

if __name__=='__main__':
    unittest.main()
