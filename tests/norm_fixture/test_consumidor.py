import copy,gzip,json,unittest
from consumidor import Catalogo,Invalido,sha,verificar,semantico,digest,document_json

def linha(n=1,year=2026,suffix='',page=1, text='Art. 1º Exemplo sintético.', tipo='ordinaria', meta=False):
    id=f'{tipo}-{n}-{year}'+suffix
    fonte={'tipo':'SEPLAG'} if meta else {'tipo':'DOERJ','edicao':'2026-01-02','pagina':page,'materia':'xyz','pdf':f'https://www.ioerj.com.br/xyz#page={page}'}
    text=None if meta else text
    return {'chave':{'jurisdicao':'RJ','tipo':tipo,'numero':n,'ano':year},'id':id,
            'titulo':'LEI XYZ','ementa':'Exemplo sintético','datas':{'lei':None if meta else '2026-01-01','publicacao':'2026-01-02'},
            'fonte':fonte,'alerj':None,'versao':{'hash':sha(text.encode()) if text else None,'observado_em':'2026-01-02'},
            'texto':text,'dispositivos':[{'caminho':'art-1','tipo':'artigo','rotulo':'Art. 1º','inicio':0,'fim':len(text)}] if text else [],'relacoes':[]}

def par(rows,**alter):
    payload=gzip.compress((''.join(json.dumps(r,ensure_ascii=False)+'\n' for r in rows)).encode(),mtime=0)
    m={'formato':'doerj-leis/1','gerado_em':'2026-01-03','observado_em':'2026-01-02',
       'arquivo':'leis.jsonl.gz','sha256':sha(payload),'bytes':len(payload),'total':len(rows),
       'com_texto':sum(r['texto'] is not None for r in rows),'com_relacoes':sum(bool(r['relacoes']) for r in rows)}
    m.update(alter)
    return json.dumps(m).encode(),payload

def rel(n,ano=2026,tipo='ordinaria'):
    return {'sentido':'altera','alvo':{'tipo':tipo,'numero':n,'ano':ano},'rotulo':'Lei XYZ',
            'artigo':'Art. 1º','dispositivo':None,'trecho':'Exemplo sintético'}

def pin(c, par_, *, change=True, name='pin'):
    m,rows=verificar(*par_);dig=semantico(rows);hi,head=c.highwater()
    old=c._rows(head)
    c.autorizacoes[name]={'autoridade':c.autoridade,'geracao':hi+1,'digest':dig,'anterior':c.ativo(),'head':head,
                           'revisados':{i:{'de':digest(old[i]),'para':digest(rows[i])} for i in old if i in rows and old[i]!=rows[i]} if change else {},
                           'justificativa':'Revisão de fixture, não credencial real'}
    return name

def pin_roll(c,destino,nome='roll'):
    c.autorizacoes[nome]={'autoridade':c.autoridade,'acao':'rollback','anterior':c.ativo(),'destino':destino,'highwater':list(c.highwater())}
    return nome

def imp(c,*par_,esperado,**kw):
    return c.importar(*par_,esperado=esperado,autorizacao=pin(c,par_),**kw)

class Teste(unittest.TestCase):
    def setUp(self):
        self.c=Catalogo()
        self.addCleanup(self.c.db.close)
        self.a=linha()
        self.b=linha(2,meta=True)
        self.entrada=par([self.a,self.b])
        self.inicial=imp(self.c,*self.entrada,esperado=None)['lote']
    def assertRejeita(self,p):
        with self.assertRaises(Invalido):imp(self.c,*p,esperado=self.inicial)
        self.assertEqual(self.c.ativo(),self.inicial)
        self.assertEqual(self.c.db.execute('select count(*) from lote').fetchone()[0],1)
    def test_reexecucao_idempotente(self):
        self.assertEqual(imp(self.c,*self.entrada,esperado=self.inicial)['status'],'sem_mudanca')
        self.assertEqual(self.c.db.execute('select count(*) from transicao').fetchone()[0],1)
    def test_hash_lote(self):
        self.assertRejeita(par([self.a,self.b],sha256='0'*64))
    def test_tamanho(self):
        self.assertRejeita(par([self.a,self.b],bytes=2))
    def test_gzip_corrompido_mesmo_manifesto_recalculado(self):
        m,g=self.entrada
        bad=g[:-4]
        d=json.loads(m);d['bytes']=len(bad);d['sha256']=sha(bad)
        self.assertRejeita((json.dumps(d).encode(),bad))
    def test_json_campos_duplicados(self):
        m,_=self.entrada
        d=json.loads(m)
        duplicate=m.decode().strip()[:-1]+',"total":2}'
        with self.assertRaises(Invalido):
            verificar(duplicate.encode(),self.entrada[1])
        self.assertEqual(self.c.ativo(),self.inicial)
    def test_contagem(self):
        self.assertRejeita(par([self.a,self.b],total=3))
        self.assertRejeita(par([self.a,self.b],com_texto=2))
        self.assertRejeita(par([self.a,self.b],com_relacoes=1))
    def test_formato(self):
        self.assertRejeita(par([self.a,self.b],formato='doerj-leis/2'))
    def test_texto_hash(self):
        r=copy.deepcopy(self.a);r['texto']+='X'
        self.assertRejeita(par([r,self.b]))
    def test_fragmento(self):
        r=copy.deepcopy(self.a);r['fonte']['pagina']=2
        self.assertRejeita(par([r,self.b]))
    def test_duplicidade_id(self):
        self.assertRejeita(par([self.a,self.a,self.b]))
    def test_chave_repetida_legitima(self):
        r=linha(suffix='-xyz2',text='Art. 1º Segunda publicação.')
        result=imp(self.c,*par([self.a,self.b,r]),esperado=self.inicial)
        self.assertEqual(result['novos'],1)
        self.assertEqual(self.c.buscar('RJ','ordinaria',1,2026)['status'],'ambiguo')
        self.assertEqual(len(self.c.buscar('RJ','ordinaria',1,2026)['fichas']),2)
    def test_identificacao(self):
        r=self.c.buscar('RJ','ordinaria',2,2026)
        self.assertEqual(r['status'],'somente_identificacao')
        self.assertEqual(r['vigencia'],'nao_inferida')
        self.assertIsNone(r['fichas'][0]['texto'])
    def test_metadado_corrigido_mesmo_hash_textual(self):
        r=linha(page=2)
        result=imp(self.c,*par([r,self.b]),esperado=self.inicial)
        self.assertEqual(result['texto_inalterado_metadado_alterado'],1)
        self.assertEqual(self.c.buscar('RJ','ordinaria',1,2026)['fichas'][0]['fonte']['pagina'],2)
        s=self.c.db.execute('select texto_sha,ficha_sha from ficha where id=?',(r['id'],)).fetchall()
        self.assertEqual(s[0][0],s[1][0]);self.assertNotEqual(s[0][1],s[1][1])
        atual=self.c.ativo()
        self.assertEqual(imp(self.c,*self.entrada,esperado=atual)['ativo'],atual) # replay não reverte
        self.c.reverter(self.inicial,esperado=atual,autorizacao=pin_roll(self.c,self.inicial))
        self.assertEqual(self.c.buscar('RJ','ordinaria',1,2026)['fichas'][0]['fonte']['pagina'],1)
    def test_atomicidade(self):
        with self.assertRaises(Invalido):imp(self.c,*par([linha(page=2),self.b]),esperado=self.inicial,falhar=True)
        self.assertEqual(self.c.ativo(),self.inicial)
        self.assertEqual(self.c.db.execute('select count(*) from ficha').fetchone()[0],2)
        self.assertEqual(self.c.db.execute('select count(*) from lote').fetchone()[0],1)
    def test_perda_de_fichas(self):
        self.assertRejeita(par([self.a]))
    def test_perda_texto(self):
        self.assertRejeita(par([linha(meta=True),self.b]))
    def test_base_divergente(self):
        with self.assertRaises(Invalido):imp(self.c,*par([linha(page=2),self.b]),esperado='incorreto')
        self.assertEqual(self.c.ativo(),self.inicial)
    def test_manifesto_observacao_equivalente(self):
        self.assertEqual(imp(self.c,*par([self.a,self.b],gerado_em='2026-01-04'),esperado=self.inicial)['status'],'sem_mudanca')
    def test_relacoes_sem_vigencia(self):
        r=linha(page=2);r['relacoes']=[rel(1),rel(2),rel(999),rel(1,None),rel(1,2026,'decreto')]
        imp(self.c,*par([r,self.b,linha(suffix='-xyz2')]),esperado=self.inicial)
        x=self.c.relacoes(r['id'])
        self.assertEqual([i['alvo_status'] for i in x],['ambiguo','somente_identificacao','ausente_no_catalogo','inconclusivo','inconclusivo'])
        self.assertTrue(all(i['vigencia']=='nao_inferida' and i['origem_status']=='trecho_literal_corpo' for i in x))
    def test_civil_data(self):
        r=copy.deepcopy(self.a);r['datas']['lei']='2026-02-31'
        self.assertRejeita(par([r,self.b]))
    def test_dispositivo_fora_do_texto(self):
        r=copy.deepcopy(self.a);r['dispositivos'][0]['fim']+=100
        self.assertRejeita(par([r,self.b]))
    def test_seplag_nao_inventar_texto(self):
        r=copy.deepcopy(self.b);r['texto']='inventado';r['versao']['hash']=sha(r['texto'].encode())
        self.assertRejeita(par([self.a,r]))
    def test_lote_antigo_nao_rebaixa(self):
        self.assertRejeita(par([linha(page=2),self.b],observado_em='2025-12-31'))
    def test_rollback_nao_autorizado_nao_muda(self):
        with self.assertRaises(Invalido):self.c.reverter('desconhecido',esperado=self.inicial)
        self.assertEqual(self.c.ativo(),self.inicial)

class Contraprovas(unittest.TestCase):
    setUp=Teste.setUp
    assertRejeita=Teste.assertRejeita
    def test_v2_sem_autorizacao(self):
        with self.assertRaises(Invalido):self.c.importar(*par([linha(page=2),self.b]),esperado=self.inicial)
    def test_v2_pin_transport_e_autoridade(self):
        p=par([linha(page=2),self.b]);pin(self.c,p)
        self.c.autorizacoes['pin']['autoridade']='intruso'
        with self.assertRaises(Invalido):self.c.importar(*p,esperado=self.inicial,autorizacao='pin')
    def test_v2_revisao_exata_e_head(self):
        p=par([linha(page=2),self.b]);pin(self.c,p,change=False)
        with self.assertRaises(Invalido):self.c.importar(*p,esperado=self.inicial,autorizacao='pin')
        atual=imp(self.c,*p,esperado=self.inicial)['lote'];self.c.reverter(self.inicial,esperado=atual,autorizacao=pin_roll(self.c,self.inicial))
        p2=par([self.a,self.b,linha(3)])
        pin(self.c,p2,change=False)
        with self.assertRaises(Invalido):self.c.importar(*p2,esperado=self.inicial,autorizacao='pin')
        self.assertEqual(self.c.highwater(),(2,atual))
        self.assertEqual(self.c.ativo(),self.inicial)
    def test_v2_recomprimido_nao_reativa(self):
        atual=imp(self.c,*par([linha(page=2),self.b]),esperado=self.inicial)['lote']
        m,g=par([self.b,self.a])
        g=gzip.compress(gzip.decompress(g),mtime=123)
        d=json.loads(m);d.update(sha256=sha(g),bytes=len(g))
        self.assertEqual(self.c.importar(json.dumps(d).encode(),g,esperado=atual)['status'],'sem_mudanca')
        self.assertEqual(self.c.ativo(),atual)
        self.assertEqual(self.c.highwater(),(2,atual))
    def test_v2_pin_geracao_incorreta(self):
        p=par([linha(page=2),self.b]);pin(self.c,p)
        self.c.autorizacoes['pin']['geracao']=8
        with self.assertRaises(Invalido):self.c.importar(*p,esperado=self.inicial,autorizacao='pin')
    def test_v2_reinicio_highwater(self):
        import tempfile,os
        with tempfile.TemporaryDirectory() as t:
            file=os.path.join(t,'fixture.sqlite')
            c=Catalogo(caminho=file);a=imp(c,*self.entrada,esperado=None)['lote']
            b=imp(c,*par([linha(page=2),self.b]),esperado=a)['lote']
            c.reverter(a,esperado=b,autorizacao=pin_roll(c,a));c.db.close()
            c=Catalogo(caminho=file)
            self.assertEqual(c.highwater(),(2,b));self.assertEqual(c.ativo(),a)
            self.assertEqual(c.importar(*par([linha(page=2),self.b]),esperado=a)['status'],'sem_mudanca')
            self.assertEqual(c.ativo(),a);c.db.close()
    def test_v2_interleaving_rollback(self):
        r=linha(page=2);r['relacoes']=[rel(3),rel(3)]
        atual=imp(self.c,*par([r,self.b,linha(3)]),esperado=self.inicial)['lote']
        original=self.c._buscar;counter=[0]
        def roll(lote,*args):
            if counter[0]==0:self.c.reverter(self.inicial,esperado=atual,autorizacao=pin_roll(self.c,self.inicial))
            counter[0]+=1
            return original(lote,*args)
        self.c._buscar=roll
        res=self.c.relacoes(r['id'])
        self.assertEqual([x['snapshot'] for x in res],[atual,atual])
        self.assertEqual([x['alvo_status'] for x in res],['texto_publicado','texto_publicado'])
        self.assertEqual(self.c.buscar('RJ','ordinaria',3,2026)['status'],'ausente_no_catalogo')
    def test_v2_ementa_e_trecho_sem_origem(self):
        r=linha();r['ementa']='Declara alteração em Lei XYZ';q=rel(2);q['trecho']='Declara alteração em Lei XYZ';t=rel(2);t['trecho']='frase não observada';r['relacoes']=[q,t]
        imp(self.c,*par([r,self.b]),esperado=self.inicial)
        x=self.c.relacoes(r['id'])
        self.assertEqual([i['origem_status'] for i in x],['trecho_literal_ementa','revisao_trecho_nao_localizado'])
        self.assertEqual(x[1]['alvo_status'],'inconclusivo');self.assertEqual(x[1]['candidatos_documentais'],[])
    def test_v2_data_impossivel(self):
        for path,new in [('lei','2026-01-04'),('publicacao','2026-01-03')]:
            r=copy.deepcopy(self.a);r['datas'][path]=new;r['fonte']['edicao']=r['datas']['publicacao']
            self.assertRejeita(par([r,self.b]))
        r=copy.deepcopy(self.a);r['versao']['observado_em']='2026-01-03'
        self.assertRejeita(par([r,self.b]))
    def test_v2_offset_vazio(self):
        r=copy.deepcopy(self.a);r['dispositivos'][0]['fim']=0
        self.assertRejeita(par([r,self.b]))
    def test_v2_surrogate_e_unicode(self):
        for txt in [b'{"a":"\\ud800"}', b'{"a":"\\udfff"}', b'{"\\ud800":1}']:
            with self.assertRaises(Invalido):document_json(txt)
        with self.assertRaises(Invalido):document_json(b'"\xff"')
    def test_v2_json_profundidade_e_numero(self):
        for raw in [b'['*1500+b'0'+b']'*1500,b'1e9999',b'1.0',b'9'*5000,b'9007199254740992']:
            with self.assertRaises(Invalido):document_json(raw)
    def test_v2_crc_trailing_multistream(self):
        m,g=self.entrada;d=json.loads(m)
        for bad in [g+b'\x00',g+b'extra',g+gzip.compress(b''),g[:-8]+bytes([g[-8]^1])+g[-7:]]:
            d.update(bytes=len(bad),sha256=sha(bad));self.assertRejeita((json.dumps(d).encode(),bad))
    def test_v2_perda_link_declara_sem_revisao(self):
        r=linha(page=2);r['relacoes']=[rel(2)]
        a=imp(self.c,*par([r,self.b]),esperado=self.inicial)['lote']
        r['fonte']['pdf']=None;r['relacoes']=[]
        p=par([r,self.b]);pin(self.c,p,change=False)
        with self.assertRaises(Invalido):self.c.importar(*p,esperado=a,autorizacao='pin')
    def test_v2_quota_expansao(self):
        from unittest.mock import patch
        with patch('consumidor.MAX_RAW',100):
            self.assertRejeita(self.entrada)

class Semantica(unittest.TestCase):
    setUp=Teste.setUp
    def test_negacao_e_veto_nao_sao_arestas(self):
        for fragment in ['Esta lei NÃO revoga a Lei XYZ.', 'VETADO o dispositivo que revoga a Lei XYZ.']:
            r=linha(page=2,text=fragment)
            q=rel(2);q.update(sentido='revoga',trecho=fragment)
            r['relacoes']=[q]
            imp(self.c,*par([r,self.b]),esperado=self.c.ativo())
            item=self.c.relacoes(r['id'])[0]
            self.assertTrue(item['relacao_semanticamente_nao_verificada'])
            self.assertFalse(item['aresta_confirmada'])
            self.assertEqual(item['status_relacao'],'candidato_para_revisao_humana')
            self.assertEqual(item['candidatos_documentais'],[self.b['id']])
            self.assertNotIn('alvo_ids',item)
            self.assertEqual(item['vigencia'],'nao_inferida')
    def test_declaracao_literal_afirmativa_tambem_nao_e_aresta(self):
        r=linha(text='Revoga a Lei XYZ.');q=rel(2);q.update(sentido='revoga',trecho=r['texto']);r['relacoes']=[q]
        imp(self.c,*par([r,self.b]),esperado=self.c.ativo())
        item=self.c.relacoes(r['id'])[0]
        self.assertFalse(item['aresta_confirmada'])
        self.assertTrue(item['relacao_semanticamente_nao_verificada'])

if __name__=='__main__':unittest.main()
