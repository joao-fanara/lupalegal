"""Guardas e plano de custódia inteiramente fictícios, sem rede ou holdout."""
import copy
import hashlib
import json
import os
import shutil
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'sombra'))
from custodia import ler_custodia, verificar_plano
from avaliar import ler_manifesto, ler_documento, Recusa, Falha
def sha(b): return hashlib.sha256(b).hexdigest()
def dump(x): return json.dumps(x).encode()
def id_(n): return f'00000000000000-1-{n:06d}/2026'
def entry(n,b):
    return {'id':id_(n),'fonte':'https://exemplo.gov.br/ficticio','versao':'V0',
            'documentos':[{'id':'D1','nome':'Inventado','arquivo':f'ficticio-{n}.txt',
                            'fonte':'https://exemplo.gov.br/ficticio','versao':'V0','sha256':sha(b)}]}
def manifest(*e):
    return dump({'contrato':'lupalegal-sombra-manifesto/1','natureza':'publico','editais':list(e)})
def rodada(b):
    e=json.loads(b)['editais']
    return {'manifesto_sha256':sha(b),'ids_sha256':[sha(x['id'].encode()) for x in e],
            'documentos_sha256':[d['sha256'] for x in e for d in x['documentos']]}
class Test(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory(prefix='lupa-guard-ficticio-')
        self.addCleanup(self.tmp.cleanup)
        self.root=Path(self.tmp.name).resolve()
        self.a=entry(60,b'FICTICIO A')
        self.b=entry(61,b'FICTICIO B')
        self.c=entry(62,b'FICTICIO C')
        (self.root/'ficticio-60.txt').write_bytes(b'FICTICIO A')
        self.m1,self.m2=manifest(self.a,self.b),manifest(self.c)
        self.envelope={'contrato':'lupalegal-sombra-custodia/3',
            'origem':{k:sha(k.encode()) for k in ('amostra_sha256','desenvolvimento_sha256','inventario_documental_sha256','inventario_documental_desenvolvimento_sha256')},
            'reservados_ids':[sha(id_(n).encode()) for n in range(1,46)],
            'desenvolvimento_ids':[sha(id_(n).encode()) for n in range(46,60)],
            'documentos_sha256':[sha(f'DOCUMENTO FICTICIO RESERVADO {n}'.encode()) for n in range(45)],
            'documentos_desenvolvimento_sha256':[sha(f'DOCUMENTO FICTICIO DEV {n}'.encode()) for n in range(14)],
            'grupos_reservados':[{'id_sha256':sha(id_(n+1).encode()),'documentos_sha256':[sha(f'DOCUMENTO FICTICIO RESERVADO {n}'.encode())],'papel':'titular' if n<30 else 'reserva'} for n in range(45)],
            'grupos_desenvolvimento':[{'id_sha256':sha(id_(n+46).encode()),'documentos_sha256':[sha(f'DOCUMENTO FICTICIO DEV {n}'.encode())]} for n in range(14)],
            'cobertura':{'titulares':30,'reservas':15,'editais_com_inventario':45,'documentos_total':45,'documentos_distintos':45,'documentos_repeticoes':0,
                         'desenvolvimento_com_inventario':14,'desenvolvimento_documentos_total':14,'desenvolvimento_documentos_distintos':14,'desenvolvimento_documentos_repeticoes':0},
            'rodadas':[rodada(self.m1),rodada(self.m2)]}
    def ler(self):
        b=dump(self.envelope); return ler_custodia(b,sha(b))
    def fail(self):
        with self.assertRaises(ValueError): self.ler()
    def test_valid_both(self):
        c=self.ler()
        self.assertEqual(len(ler_manifesto(self.m1,self.root,None,c)['editais']),2)
        self.assertEqual(len(ler_manifesto(self.m2,self.root,None,c)['editais']),1)
        self.assertEqual(len(c['envelope_sha256']),64)
    def test_no_custody_legacy(self):
        with self.assertRaises(Recusa): ler_manifesto(self.m1,self.root,set(self.envelope['reservados_ids']))
    def test_wrong_digest(self):
        with self.assertRaises(ValueError): ler_custodia(dump(self.envelope),'0'*64)
    def test_wrong_version(self): self.envelope['contrato']='lupalegal-sombra-custodia/1'; self.fail()
    def test_missing_document_hashes(self): self.envelope['documentos_sha256']=[]; self.fail()
    def test_missing_coverage(self): self.envelope['cobertura']['editais_com_inventario']=44; self.fail()
    def test_invalid_coverage_bool(self): self.envelope['cobertura']['titulares']=True; self.fail()
    def test_44_reservados(self): self.envelope['reservados_ids'].pop(); self.fail()
    def test_reservados_duplicate(self): self.envelope['reservados_ids'][-1]=self.envelope['reservados_ids'][0]; self.fail()
    def test_13_dev(self): self.envelope['desenvolvimento_ids'].pop(); self.fail()
    def test_dev_reserva_overlap(self): self.envelope['desenvolvimento_ids'][0]=self.envelope['reservados_ids'][0]; self.fail()
    def test_reserved_id(self): self.envelope['rodadas'][0]['ids_sha256'][0]=self.envelope['reservados_ids'][0]; self.fail()
    def test_dev_id(self): self.envelope['rodadas'][0]['ids_sha256'][0]=self.envelope['desenvolvimento_ids'][0]; self.fail()
    def test_reserved_doc_other_id(self): self.envelope['rodadas'][0]['documentos_sha256'][0]=self.envelope['documentos_sha256'][0]; self.fail()
    def test_duplicate_manifest(self): self.envelope['rodadas'][1]['manifesto_sha256']=self.envelope['rodadas'][0]['manifesto_sha256']; self.fail()
    def test_duplicate_id_other_round(self): self.envelope['rodadas'][1]['ids_sha256'][0]=self.envelope['rodadas'][0]['ids_sha256'][0]; self.fail()
    def test_duplicate_doc_other_round(self): self.envelope['rodadas'][1]['documentos_sha256'][0]=self.envelope['rodadas'][0]['documentos_sha256'][0]; self.fail()
    def test_partial_plan(self): self.envelope['rodadas'].pop(); self.fail()
    def test_alias_not_padded(self):
        self.a['id']='00000000000000-1-60/2026'
        m=manifest(self.a,self.b); self.envelope['rodadas'][0]=rodada(m)
        with self.assertRaisesRegex(Recusa,'canônico'): ler_manifesto(m,self.root,None,self.ler())
    def test_no_whitespace(self):
        self.a['id']=' '+id_(60)+' '
        m=manifest(self.a,self.b); self.envelope['rodadas'][0]=rodada(m)
        with self.assertRaisesRegex(Recusa,'canônico'): ler_manifesto(m,self.root,None,self.ler())
    def test_changed_manifest_version(self):
        self.a['versao']='V2'; m=manifest(self.a,self.b)
        with self.assertRaisesRegex(Recusa,'plano integral'): ler_manifesto(m,self.root,None,self.ler())
    def test_manifest_digest_but_changed_list(self):
        self.envelope['rodadas'][0]['ids_sha256'][0]=sha(b'OTHER')
        with self.assertRaisesRegex(Recusa,'plano integral'): ler_manifesto(self.m1,self.root,None,self.ler())
    def test_changed_doc_hash(self):
        self.a['documentos'][0]['sha256']=sha(b'OTHER')
        m=manifest(self.a,self.b)
        with self.assertRaisesRegex(Recusa,'plano integral'): ler_manifesto(m,self.root,None,self.ler())
    def test_changed_actual_bytes(self):
        ler_manifesto(self.m1,self.root,None,self.ler())
        self.assertEqual(documento:=ler_documento(self.a['documentos'][0],self.root),['FICTICIO A'])
        (self.root/'ficticio-60.txt').write_bytes(b'FICTICIO alterado')
        with self.assertRaisesRegex(Falha,'sha_divergente'): ler_documento(self.a['documentos'][0],self.root)
    def test_legacy_mismatch(self):
        with self.assertRaises(Recusa): ler_manifesto(self.m1,self.root,{sha(b'legacy')},self.ler())
    def test_synthetic_no_custody(self):
        m=json.loads(self.m1); m['natureza']='sintetico'
        for i,e in enumerate(m['editais']):
            e['id']=f'FICTICIO-{i}'; e['fonte']='sintetico'
            for d in e['documentos']: d['fonte']='sintetico'
        self.assertEqual(len(ler_manifesto(dump(m),self.root,None)['editais']),2)
        with self.assertRaises(Recusa): ler_manifesto(dump(m),self.root,None,self.ler())
    def test_non_hash_rejected(self): self.envelope['documentos_sha256'][0]='not a hash'; self.fail()
    def test_duplicate_json_key(self):
        b=b'{"contrato":"fake","contrato":"fake2"}'
        with self.assertRaises(ValueError): ler_custodia(b,sha(b))
    def test_preflight_both(self): self.assertEqual(verificar_plano(self.ler(),[self.m1,self.m2]),(2,3))
    def test_preflight_partial(self):
        with self.assertRaises(ValueError): verificar_plano(self.ler(),[self.m1])
    def test_preflight_repeated(self):
        with self.assertRaises(ValueError): verificar_plano(self.ler(),[self.m1,self.m1])
    def test_preflight_edited(self):
        self.a['versao']='V2'
        with self.assertRaises(ValueError): verificar_plano(self.ler(),[manifest(self.a,self.b),self.m2])
    def test_single_hash_without_group_proof(self):
        self.envelope['documentos_sha256']=self.envelope['documentos_sha256'][:1]
        self.envelope['cobertura']['documentos_distintos']=1
        self.envelope['cobertura']['documentos_repeticoes']=44
        self.fail()
    def test_legitimate_shared_document_grouped(self):
        h=self.envelope['documentos_sha256'][0]
        for g in self.envelope['grupos_reservados']: g['documentos_sha256']=[h]
        self.envelope['documentos_sha256']=[h]
        self.envelope['cobertura']['documentos_distintos']=1
        self.envelope['cobertura']['documentos_repeticoes']=44
        self.assertEqual(len(self.ler()['reservados_ids']),45)
    def test_44_groups(self): self.envelope['grupos_reservados'].pop(); self.fail()
    def test_missing_group_document(self): self.envelope['grupos_reservados'][0]['documentos_sha256']=[]; self.fail()
    def test_repeated_group_id(self): self.envelope['grupos_reservados'][0]['id_sha256']=self.envelope['grupos_reservados'][1]['id_sha256']; self.fail()
    def test_wrong_group_role(self): self.envelope['grupos_reservados'][0]['papel']='reserva'; self.fail()
    def test_dev_docs_missing(self): self.envelope['documentos_desenvolvimento_sha256']=[]; self.fail()
    def test_dev_group_missing(self): self.envelope['grupos_desenvolvimento'].pop(); self.fail()
    def test_dev_document_under_new_id(self):
        self.envelope['rodadas'][0]['documentos_sha256'][0]=self.envelope['documentos_desenvolvimento_sha256'][0]; self.fail()
    def test_dev_content_already_reserved(self):
        h=self.envelope['documentos_sha256'][0]
        self.envelope['documentos_desenvolvimento_sha256'][0]=h
        self.envelope['grupos_desenvolvimento'][0]['documentos_sha256']=[h]
        self.fail()
    def test_synthetic_relabel_public(self):
        m=json.loads(self.m1); m['natureza']='sintetico'
        with self.assertRaises(Recusa): ler_manifesto(dump(m),self.root,None)
    def test_synthetic_pncp_even_fake_source(self):
        m=json.loads(self.m1); m['natureza']='sintetico'
        for e in m['editais']:
            e['fonte']='sintetico'
            for d in e['documentos']: d['fonte']='sintetico'
        with self.assertRaises(Recusa): ler_manifesto(dump(m),self.root,None)
    def test_synthetic_official_edital_url(self):
        m=json.loads(self.m1); m['natureza']='sintetico'
        for i,e in enumerate(m['editais']): e['id']=f'FICTICIO-{i}'
        with self.assertRaises(Recusa): ler_manifesto(dump(m),self.root,None)
    def test_synthetic_official_doc_url(self):
        m=json.loads(self.m1); m['natureza']='sintetico'
        for i,e in enumerate(m['editais']): e['id']=f'FICTICIO-{i}'; e['fonte']='sintetico'
        with self.assertRaises(Recusa): ler_manifesto(dump(m),self.root,None)
    def test_old_contract_rejected(self):
        self.envelope['contrato']='lupalegal-sombra-custodia/2'; self.fail()
    def test_pinned_module_rejects_before_exec(self):
        codigo=self.root/'codigo'; codigo.mkdir()
        src=Path(__file__).resolve().parents[1]/'sombra'
        shutil.copy2(src/'avaliar.py',codigo/'avaliar.py')
        (codigo/'custodia.py').write_text("raise RuntimeError('EXECUTOU MODULO TROCADO')\n")
        manifesto_path=self.root/'m.json'; manifesto_path.write_bytes(self.m1)
        c=self.root/'c.json'; c.write_bytes(dump(self.envelope))
        saida=self.root/'saida'
        r=subprocess.run([sys.executable,'-B',str(codigo/'avaliar.py'),'--manifesto',str(manifesto_path),
                          '--saida',str(saida),'--custodia',str(c),'--custodia-sha256',sha(c.read_bytes())],
                         env={**os.environ,'LUPALEGAL_SOMBRA':'1'},capture_output=True,text=True)
        self.assertEqual(r.returncode,2,r.stdout+r.stderr)
        self.assertIn('módulo de custódia diverge do SHA fixado',r.stderr)
        self.assertNotIn('EXECUTOU MODULO TROCADO',r.stdout+r.stderr)
        self.assertFalse((saida/'relatorios').exists())
if __name__=='__main__': unittest.main()
