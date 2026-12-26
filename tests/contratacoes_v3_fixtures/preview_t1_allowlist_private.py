"""Protótipo privado SELECT-only. Somente FixtureFake, sem driver/CLI/apply.
Baseline T1 cea4a01d: importar apenas funções puras verificadas.
"""
from __future__ import annotations
from collections import Counter
from copy import deepcopy
from datetime import date
from hashlib import sha256
import hmac
import importlib
from pathlib import Path
import sys

CANDIDATO='2da2e8d9de1c6d2bc49856ddae168c8049c73d244f4133f40860dacf276c13b7'
NORMALIZADOR_SHA='20e095df3a4efe12b463a198caca7f81e2d66ae9f858a5ef041463900e48f91f'
PROTO='t1-allowlist-preview-fixture-v1'
CAP_ATOS, CAP_CAMPOS, CAP_ROWS, CAP_BYTES=3,3,16,65536
I,L,E='contratacao_instrumento','licitacao_publicacao','contratacao_empresa'
CHAVES={I:('ordem',),L:(),E:('fonte','ordem')}
CAMPOS_PERMITIDOS=(frozenset(('fim','como')),frozenset(('inicio','como')),frozenset(('inicio','fim','como')))
COMO=frozenset(('datas explícitas','duração a partir de data citada','fim explicitado no extrato'))
SESSION_RR='SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ'
SESSION_RO='SET SESSION TRANSACTION READ ONLY'
CHECK='SELECT @@session.tx_isolation, @@session.tx_read_only'
START='START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY'
SRC=("SELECT a.id,a.data_pub,a.cabecalho,a.rotulo,a.processo,a.entidade_sistema,"
     "c.ato_id,OCTET_LENGTH(c.texto),CASE WHEN OCTET_LENGTH(c.texto)<=65536 THEN c.texto END,"
     "(EXISTS (SELECT 1 FROM ato_natureza n WHERE n.ato_id=a.id AND n.natureza IN ('compras','contratos')) "
     "OR c.texto LIKE '%%INSTRUMENTO:%%') "
     "FROM atos a LEFT JOIN ato_corpo c ON c.ato_id=a.id WHERE a.id=%s AND a.data_pub=%s LIMIT 2")
NAT='SELECT ato_id,natureza,origem FROM ato_natureza WHERE ato_id=%s LIMIT 17'
DER={t:'SELECT * FROM '+t+' WHERE ato_id=%s LIMIT 17' for t in CHAVES}

class Recusa(Exception): pass
def exigir(ok,cat):
    if not ok:raise Recusa(cat)

def modulos(root):
    root=Path(root).resolve()
    src=root/'tools/doerj_contratacoes.py'
    exigir(sha256(src.read_bytes()).hexdigest()==CANDIDATO,'candidato_sha')
    sys.path.insert(0,str(root))
    t=importlib.import_module('tools.doerj_contratacoes')
    exigir(Path(t.__file__).resolve()==src,'candidato_origem')
    # Só normalização e hash tipados do protótipo CAS já revisado; não chama executor.
    aux=root/'tests/contratacoes_v3_fixtures/reversao_t1_cas.py'
    exigir(sha256(aux.read_bytes()).hexdigest()==NORMALIZADOR_SHA,'normalizador_sha')
    sys.path.insert(0,str(aux.parent))
    rev=importlib.import_module('reversao_t1_cas')
    exigir(Path(rev.__file__).resolve()==aux,'normalizador_origem')
    return t,rev

def dia_ok(d):
    return type(d) is date and 1900<=d.year<=2100

def entrada(desde,ate,fechado_antes,ids,sal,esperado):
    exigir(dia_ok(desde) and dia_ok(ate) and desde==ate and dia_ok(fechado_antes) and ate<fechado_antes,'janela_nao_fechada')
    exigir(type(ids) in (list,tuple) and 1<=len(ids)<=CAP_ATOS,'cap_atos')
    exigir(all(type(x) is str and 1<=len(x)<=191 and x.strip()==x and '\x00' not in x for x in ids),'id_invalido')
    try:
        exigir(all(len(x.encode('utf-8'))<=764 for x in ids),'id_invalido')
    except UnicodeError:raise Recusa('id_invalido')
    exigir(len(set(ids))==len(ids),'id_duplicado')
    exigir(type(sal) is bytes and len(sal)>=32,'chave_hash_invalida')
    exigir(esperado is None or (type(esperado) is str and len(esperado)==64 and all(c in '0123456789abcdef' for c in esperado)),'hash_formato')
    return sorted(ids)

def _read(cur,ids,d,rev):
    raw={}
    for ato in ids:
        cur.execute(SRC,(ato,d));rows=cur.fetchall()
        exigir(len(rows)==1,'fonte_ausente_duplicada_ou_fora')
        k,pub,cab,rot,proc,ent,body,nbytes,txt,eligible=rows[0]
        exigir(k==ato and body==ato and pub==d and type(pub) is date,'identidade_fonte')
        exigir(type(nbytes) is int and 0<nbytes<=CAP_BYTES and type(txt) is str and txt.strip() and len(txt.encode('utf-8'))==nbytes,'corpo_ausente_ou_cap')
        exigir(eligible in (1,True),'fora_selecao')
        cur.execute(NAT,(ato,));ns=cur.fetchall()
        exigir(len(ns)<=CAP_ROWS,'cap_linhas')
        exigir(all(len(r)==3 and r[0]==ato for r in ns),'identidade_natureza')
        tables={}
        for tabela,s in DER.items():
            cur.execute(s,(ato,))
            cols=tuple(x[0] for x in cur.description)
            exigir(len(cols)==len(set(cols)) and set(cols)==set(rev.TABELAS[tabela][2]),'schema_derivado')
            rs=cur.fetchall()
            exigir(len(rs)<=CAP_ROWS,'cap_linhas')
            exigir(all(len(x)==len(cols) for x in rs),'schema_derivado')
            tables[tabela]=[dict(zip(cols,x)) for x in rs]
        raw[ato]={'fonte':dict(zip(rev.FONTE,(pub,cab,rot,proc,txt,ent))),
                  'naturezas':[list(r[1:]) for r in ns],'derivados':tables}
    return rev.normalizar(raw,d)

def _pure_plan(t,rev,snapshot):
    changes=[];categorias=Counter();campos_planejados=0
    for ato,reg in snapshot.items():
        f=reg['fonte'];old=reg['derivados']
        exigir(not any(r['cnpj_divergente'] is not None or r['razao_do_cnpj'] is not None for r in old[E]),'curadoria_existente')
        texto,pub,cab,rot,proc,ent=(f[x] for x in ('texto','data_pub','cabecalho','rotulo','processo','entidade_sistema'))
        exigir(not t._retificacao_instrumento(texto,cab or rot or ''),'retificacao')
        instrumentos=t.instrumentos(texto,pub,cab or rot or '',proc,ent)
        evento=t.licitacao(texto,cab or rot or '',proc,ent)
        janela=evento.pop('janela') if evento else ''
        if evento:
            evento.update(zip(('quantidade','unidade','valor'),t.preco_unidade(janela) if evento['fase'] in ('dispensa','inexigibilidade') else (None,)*3))
        empresas=[x for x in map(t.empresa_instrumento,instrumentos) if x]
        if evento:
            empresas += [t.linha_empresa('licitacao',i,'favorecida' if evento['fase'] in ('dispensa','inexigibilidade') else 'adjudicataria',e['nome'],e['cnpj']) for i,e in enumerate(t.empresas_licitacao(janela))]
        novas={I:instrumentos,L:[evento] if evento else [],E:empresas}
        explicitos={r['ordem']:r.get('processo') for r in t.instrumentos(texto,pub,cab or rot or '',None,ent)}
        for tabela in (E,L,I):
            plano=t._planejar_derivados(tabela,old[tabela],novas[tabela],explicitos)
            exigir(plano is not None,'conflito_'+tabela)
            if tabela!=I:
                exigir(not plano,'delta_'+tabela)
                continue
            por_chave={tuple(r[k] for k in CHAVES[I]):r for r in old[I]}
            for op in plano:
                exigir(op[0]=='atualizar','insercao_instrumento')
                _,delta,key=op
                exigir(frozenset(delta) in CAMPOS_PERMITIDOS and key in por_chave,'campo_fora_vigencia')
                anterior=por_chave[key]
                exigir(type(delta['como']) is str and delta['como'] in COMO and len(delta['como'])<=60,'como_invalido')
                for k in ('inicio','fim'):
                    if k in delta:
                        exigir(anterior[k] is None and dia_ok(delta[k]),'data_nao_nula_ou_invalida')
                    elif anterior[k] is not None:
                        exigir(dia_ok(anterior[k]),'data_anterior_invalida')
                inicio,fim=(delta.get(k,anterior[k]) for k in ('inicio','fim'))
                exigir(inicio is None or fim is None or inicio<=fim,'vigencia_invertida')
                campos_planejados+=len(delta)
                exigir(campos_planejados<=CAP_CAMPOS,'cap_campos')
                efetivos=[k for k,v in delta.items() if not rev.igual(v,anterior[k])]
                exigir(any(k in ('inicio','fim') for k in efetivos),'sem_data_nova')
                categorias.update(efetivos)
                changes.append({'ato':ato,'chave':list(key),'alteracoes':dict(delta)})
    return changes,categorias,campos_planejados

def preview(root,fixture,desde,ate,fechado_antes,ids,sal,esperado=None):
    """Retorna somente agregado; o único adaptador permitido é sintético."""
    c=None
    try:
        exigir(type(fixture) is FixtureFake,'adaptador_nao_autorizado')
        ids=entrada(desde,ate,fechado_antes,ids,sal,esperado)
        t,rev=modulos(root)
        c=fixture.abrir()
        with c.cursor() as cur:
            cur.execute(SESSION_RR);cur.execute(SESSION_RO);cur.execute(CHECK)
            exigir(cur.fetchall()==[('REPEATABLE-READ',1)],'sessao_nao_readonly_rr')
            cur.execute(START)
            snapshot=_read(cur,ids,desde,rev)
        changes,cat,n=_pure_plan(t,rev,snapshot)
        # O HMAC é agregado sobre imagem tipada completa e plano, identifica drift
        # sem expor identificadores/valores; não é autenticação de origem/ABA.
        digest=rev.hash_obj({'protocolo':PROTO,'candidato':CANDIDATO,'dia':desde,'fechado_antes':fechado_antes,'caps':[CAP_ATOS,CAP_CAMPOS,CAP_ROWS,CAP_BYTES],'ids':ids,'snapshot':snapshot,'plano':changes})
        token=hmac.new(sal,digest.encode('ascii'),sha256).hexdigest()
        exigir(esperado is None or hmac.compare_digest(token,esperado),'hash_alterado')
        return {'status':'preview' if changes else 'sem_delta','atos':len(ids),'atos_com_delta':len({x['ato'] for x in changes}),
                'linhas_previstas':len(changes),'colunas_planejadas':n,'categorias':dict(sorted(cat.items())),
                'hmac_sha256':token,'linhas_gravadas':0}
    except Recusa as exc:return {'status':'recusado','categoria':str(exc),'linhas_gravadas':0}
    except Exception:
        # Sem traceback/texto/SQL com dados. Falha fechada, não sucesso parcial.
        return {'status':'recusado','categoria':'erro_interno_ou_imagem_invalida','linhas_gravadas':0}
    finally:
        if c is not None:
            c.rollback();c.close()

class FixtureFake:
    """Único adaptador permitido. Não importa DB driver, não executa SQL real."""
    def __init__(self,records,cols,*,rr='REPEATABLE-READ',ro=1):
        self.records=deepcopy(records);self.cols=deepcopy(cols);self.rr=rr;self.ro=ro;self.last=None
    def abrir(self):
        self.last=FakeConn(self);return self.last

class FakeConn:
    def __init__(self,f):
        self.f=f;self.log=[];self.started=False;self.rolled=False;self.closed=False;self.snap=None
    def cursor(self):return FakeCursor(self)
    def rollback(self):self.rolled=True
    def close(self):self.closed=True

class FakeCursor:
    def __init__(self,c):self.c=c;self.rows=[];self.description=[]
    def __enter__(self):return self
    def __exit__(self,*args):pass
    def fetchall(self):return self.rows
    def execute(self,s,p=()):
        c=self.c;c.log.append(s);self.rows=[];self.description=[]
        if s in (SESSION_RR,SESSION_RO):return
        if s==CHECK:self.rows=[(c.f.rr,c.f.ro)];return
        if s==START:
            exigir(c.f.rr=='REPEATABLE-READ' and c.f.ro==1,'sessao_nao_readonly_rr')
            c.snap=deepcopy(c.f.records);c.started=True;return
        exigir(c.started,'sem_snapshot')
        # Fake literal equality; aliases/duplicate rows injectable nas fixtures,
        # não simula collation nem engine MySQL.
        if s==SRC:
            k,d=p
            for rec in c.snap.get(k,[])[:2]:
                f=rec['fonte']
                if f['data_pub']!=d:continue
                txt=f.get('texto');n=len(txt.encode('utf8')) if type(txt) is str else None
                eligible=any(nat[0] in ('compras','contratos') for nat in rec['naturezas']) or (type(txt) is str and 'instrumento:' in txt.casefold())
                self.rows.append((rec.get('id_real',k),f['data_pub'],f['cabecalho'],f['rotulo'],f['processo'],f['entidade_sistema'],
                                  rec.get('body_id',k),n,txt if n is not None and n<=CAP_BYTES else None,int(eligible)))
            return
        if s==NAT:
            k,=p
            self.rows=[(r.get('natureza_ato',k),*x) for r in c.snap.get(k,[]) for x in r['naturezas']][:CAP_ROWS+1];return
        if s in DER.values():
            k,=p;t=next(t for t,q in DER.items() if q==s);cols=c.f.cols[t]
            self.description=[(x,) for x in cols]
            self.rows=[tuple(row[x] for x in cols) for r in c.snap.get(k,[]) for row in r['derivados'][t]][:CAP_ROWS+1];return
        raise AssertionError('SQL fora da allowlist')
