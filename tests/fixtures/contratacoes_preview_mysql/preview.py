"""Protótipo exclusivamente fixture SQLite. Sem conexão real ou apply."""
from __future__ import annotations
from contextlib import contextmanager
from datetime import date
from decimal import Decimal
from pathlib import Path
import hashlib,json,re,sqlite3,unicodedata,types,sys
def proibido(*a,**k): raise RuntimeError('conexão externa proibida')
MAX_LIST=64; MAX_MANIFEST=64_000; MAX_BODY=262_144; MAX_TOTAL_BODY=4_194_304; MAX_DERIVED=2048
TABELAS=('atos','ato_corpo','ato_natureza','contratacao_instrumento','contratacao_empresa','licitacao_publicacao')
DERIVADAS=TABELAS[3:]
CANDIDATA_SHA='3f5fc38bcf071facd1a829f913e3529606a1ce1164c42ea2e25b0e3a20355e10'
ORIGEM_SHA={'doerj_contratacoes.py':CANDIDATA_SHA,'doerj_prazos.py':'edf1fd6267b0d644ed911a9f2789258649eb1f82ddab2352b3827bc65c6cfc18','vocabulario.py':'a53951b76dc60414721c762ad95717d389dbca81fc1d96ce19eb3eb78db8fb2c'}
class Recusa(ValueError): pass
def sha(b): return hashlib.sha256(b).hexdigest()

def carregar_pinados():
    # Verify EVERY source before executing any of them; exec exact bytes,
    # not a cached import or an unverified relative-path dependency.
    fontes={}
    for nome,h in ORIGEM_SHA.items():
        b=(Path(__file__).parent/'tools'/nome).read_bytes()
        if sha(b)!=h: raise Recusa('fonte do derivador alterada antes de importar')
        fontes[nome]=b
    pacote='_pr29_preview_pinados'
    pkg=types.ModuleType(pacote);pkg.__path__=[];sys.modules[pacote]=pkg
    mods={}
    for nome in ('vocabulario.py','doerj_prazos.py','doerj_contratacoes.py'):
        curto=nome[:-3]; completo=pacote+'.'+curto
        m=types.ModuleType(completo);m.__package__=pacote
        sys.modules[completo]=m;mods[curto]=m
        exec(compile(fontes[nome],nome,'exec'),m.__dict__)
    mods['doerj_prazos'].ligar=mods['doerj_contratacoes'].ligar=proibido
    return mods['doerj_contratacoes']
v3=carregar_pinados()

def dig(x):
    if not isinstance(x,str) or not re.fullmatch(r'[0-9a-f]{64}',x): raise Recusa('digest inválido')
    return x
def canonical(x):
    def default(v):
        if type(v) is date: return {'$date':v.isoformat()}
        if isinstance(v,Decimal): return {'$decimal':str(v)}
        if isinstance(v,bytes): return {'$bytes':v.hex()}
        raise TypeError('tipo não previsto')
    try: return json.dumps(x,ensure_ascii=False,sort_keys=True,separators=(',',':'),allow_nan=False,default=default).encode('utf-8')
    except (TypeError,ValueError,UnicodeError): raise Recusa('serialização inválida') from None
def hash_obj(x): return sha(canonical(x))
def exato(x,keys):
    if not isinstance(x,dict) or set(x)!=set(keys.split()): raise Recusa('estrutura desconhecida')
    return x
def no_duplicates(pairs):
    d=dict(pairs)
    if len(d)!=len(pairs): raise Recusa('chave JSON duplicada')
    return d
def recusar(_): raise Recusa('constante JSON inválida')
def id_exato(v):
    if (not isinstance(v,str) or not 1<=len(v)<=191 or unicodedata.normalize('NFKC',v)!=v
        or any(c.isspace() or unicodedata.category(c).startswith('C') for c in v)):
        raise Recusa('ID textual inválido/alias')
    return v
def iso(v):
    if not isinstance(v,str) or not re.fullmatch(r'[0-9]{4}-[0-9]{2}-[0-9]{2}',v): raise Recusa('data inválida')
    try: d=date.fromisoformat(v)
    except ValueError: raise Recusa('data inválida') from None
    if d.isoformat()!=v: raise Recusa('data não canônica')
    return d
def lista(ids):
    if not isinstance(ids,list) or not 1<=len(ids)<=MAX_LIST: raise Recusa('lista vazia ou excede 64')
    ids=[id_exato(k) for k in ids]
    if len({unicodedata.normalize('NFKC',k).casefold() for k in ids})!=len(ids): raise Recusa('ID duplicado/colisão')
    return ids
def ler_manifesto(raw,esperado,contrato='pr29-preview-sqlite-fixture/1'):
    if not isinstance(raw,bytes) or len(raw)>MAX_MANIFEST or sha(raw)!=dig(esperado): raise Recusa('manifesto grande ou hash divergente')
    try: m=exato(json.loads(raw.decode('utf8'),object_pairs_hook=no_duplicates,parse_constant=recusar),'contrato data schema_sha256 atos')
    except (UnicodeError,ValueError,RecursionError): raise Recusa('manifesto inválido') from None
    if m['contrato']!=contrato: raise Recusa('contrato desconhecido')
    d=iso(m['data']);dig(m['schema_sha256'])
    if not isinstance(m['atos'],list) or not 1<=len(m['atos'])<=MAX_LIST: raise Recusa('lista vazia/oversize')
    ids=[]
    for i,x in enumerate(m['atos'],1):
        exato(x,'ordem id source_sha256')
        if type(x['ordem']) is not int or x['ordem']!=i: raise Recusa('ordem inexata')
        ids.append(x['id']);dig(x['source_sha256'])
    lista(ids)
    return m,d,ids

FIXTURE_DDL = """
CREATE TABLE atos(id TEXT COLLATE NOCASE PRIMARY KEY,data_pub DATE,cabecalho TEXT,rotulo TEXT,processo TEXT,entidade_sistema TEXT);
CREATE TABLE ato_corpo(ato_id TEXT COLLATE NOCASE PRIMARY KEY,texto TEXT);
CREATE TABLE ato_natureza(ato_id TEXT COLLATE NOCASE,natureza TEXT);
CREATE TABLE contratacao_instrumento(id INTEGER PRIMARY KEY AUTOINCREMENT,ato_id TEXT COLLATE NOCASE,ordem INTEGER,tipo TEXT,numero TEXT,instrumento TEXT,partes TEXT,objeto TEXT,valor TEXT,processo TEXT,assinatura DATE,inicio DATE,fim DATE,como TEXT,rescisao INTEGER,quantidade INTEGER,unidade TEXT,valor_num TEXT);
CREATE TABLE licitacao_publicacao(ato_id TEXT COLLATE NOCASE PRIMARY KEY,fase TEXT,modalidade TEXT,numero TEXT,processo TEXT,objeto TEXT,trecho TEXT,quantidade INTEGER,unidade TEXT,valor TEXT);
CREATE TABLE contratacao_empresa(id INTEGER PRIMARY KEY AUTOINCREMENT,ato_id TEXT COLLATE NOCASE,fonte TEXT,ordem INTEGER,papel TEXT,nome TEXT,nome_normalizado TEXT,cnpj TEXT,origem_cnpj TEXT);
"""
FIXTURE_DATA='2046-12-14'
FIXTURE_TEXTO='INSTRUMENTO: Contrato nº 26/2042. OBJETO: papel fictício. PROCESSO Nº SEI-999999/000001/2042.'
class SQLiteReadOnly:
    """Own factory, with fixed synthetic schema and data; never accepts a connection/path."""
    def __init__(self,n=1):
        if type(n) is not int or not 1<=n<=64: raise Recusa('somente tamanho da fixture 1..64')
        db=sqlite3.connect(':memory:',detect_types=sqlite3.PARSE_DECLTYPES)
        db.executescript(FIXTURE_DDL)
        for i in range(n):
            k=f'FICTICIO-{i+1:03d}'
            db.execute('INSERT INTO atos VALUES (?,?,?,?,?,?)',(k,date.fromisoformat(FIXTURE_DATA),'','','SEI-999999/000001/2042',None))
            db.execute('INSERT INTO ato_corpo VALUES (?,?)',(k,FIXTURE_TEXTO))
            db.execute('INSERT INTO ato_natureza VALUES (?,?)',(k,'contratos'))
        db.commit()
        self._db=db;self.active=False;self.selects=0;self.denied=0
    def close(self): self._db.close()
    def _authorizer(self,action,a,b,c,d):
        # Functions restricted: SQL allows only LENGTH; no load_extension/UDF.
        if action in (sqlite3.SQLITE_SELECT,sqlite3.SQLITE_READ): return sqlite3.SQLITE_OK
        if action==sqlite3.SQLITE_FUNCTION and (b or '').lower()=='length': return sqlite3.SQLITE_OK
        if action==sqlite3.SQLITE_TRANSACTION and a in ('BEGIN','ROLLBACK'): return sqlite3.SQLITE_OK
        if action==sqlite3.SQLITE_PRAGMA and a=='query_only' and b is None: return sqlite3.SQLITE_OK
        self.denied+=1;return sqlite3.SQLITE_DENY
    @contextmanager
    def snapshot(self):
        if self.active or self._db.in_transaction: raise Recusa('snapshot concorrente')
        # A previously protected connection can be reused, but never relaxed.
        if self._db.execute('PRAGMA query_only').fetchone()!=(1,): self._db.execute('PRAGMA query_only=ON')
        self._db.set_authorizer(self._authorizer)
        try:
            if self._db.execute('PRAGMA query_only').fetchone()!=(1,): raise Recusa('read-only não confirmado')
            self._db.execute('BEGIN');self.active=True
            yield self
        finally:
            self.active=False
            if self._db.in_transaction: self._db.rollback()
    def consulta(self,kind,ids=()):
        if not self.active or not self._db.in_transaction: raise Recusa('consulta fora snapshot')
        if kind=='schema':
            if ids: raise Recusa('schema sem IDs')
            q="SELECT type,name,tbl_name,sql FROM sqlite_master WHERE tbl_name IN ("+','.join('?' for _ in TABELAS)+") ORDER BY type,name"
            args=TABELAS
        elif kind in ('corpos_tamanho','atos','naturezas',*DERIVADAS):
            ids=lista(list(ids));marks=','.join('?' for _ in ids);args=ids
            if kind=='corpos_tamanho':
                # Binary exact join; reject missing/aliased child; cap before fetching text.
                q=("SELECT a.id,c.ato_id AS corpo_ato_id,length(CAST(c.texto AS BLOB)) AS bytes_texto "
                   "FROM atos a LEFT JOIN ato_corpo c ON CAST(a.id AS BLOB)=CAST(c.ato_id AS BLOB) WHERE a.id IN ("+marks+") LIMIT "+str(MAX_LIST+1))
            elif kind=='atos':
                q=("SELECT a.id,c.ato_id AS corpo_ato_id,a.data_pub,a.cabecalho,a.rotulo,a.processo,a.entidade_sistema,"
                   "length(CAST(c.texto AS BLOB)) AS bytes_texto,"
                   "CASE WHEN length(CAST(c.texto AS BLOB))<=? THEN c.texto ELSE NULL END AS texto "
                   "FROM atos a LEFT JOIN ato_corpo c ON CAST(a.id AS BLOB)=CAST(c.ato_id AS BLOB) WHERE a.id IN ("+marks+") LIMIT "+str(MAX_LIST+1))
                args=[MAX_BODY,*ids]
            elif kind=='naturezas':
                q="SELECT ato_id,natureza FROM ato_natureza WHERE ato_id IN ("+marks+") LIMIT "+str(MAX_DERIVED+1)
            else:
                q="SELECT * FROM "+kind+" WHERE ato_id IN ("+marks+") LIMIT "+str(MAX_DERIVED+1)
        else: raise Recusa('consulta não pertence à lista SELECT fixa')
        self.selects+=1
        cur=self._db.execute(q,args);cols=[d[0] for d in cur.description]
        if len(cols)!=len(set(cols)): raise Recusa('colunas duplicadas')
        rows=[];total=0
        for r in cur:
            row=dict(zip(cols,r))
            if kind in DERIVADAS:
                n=len(canonical(row));total+=n
                if n>MAX_BODY or total>MAX_TOTAL_BODY:
                    raise Recusa('bytes dos derivados excedem limite')
            rows.append(row)
            if kind in DERIVADAS and len(rows)>MAX_DERIVED: raise Recusa('derivados excedem limite')
        if kind=='schema' and {r['name'] for r in rows if r['type']=='table'}!=set(TABELAS):
            raise Recusa('schema de fixture incompleto')
        return rows
def agrupar(linhas,ids,key):
    result={k:[] for k in ids}
    for row in linhas:
        k=row[key]
        if k not in result: raise Recusa('alias/linha fora da lista exata')
        result[k].append(row)
    return result
def fontes(adapter,ids,d):
    tamanhos=agrupar(adapter.consulta('corpos_tamanho',ids),ids,'id')
    soma=0
    for k,rr in tamanhos.items():
        if len(rr)!=1 or rr[0]['corpo_ato_id']!=k: raise Recusa('corpo ausente ou alias')
        n=rr[0]['bytes_texto']
        if type(n) is not int or not 1<=n<=MAX_BODY: raise Recusa('corpo excede limite')
        soma+=n
        if soma>MAX_TOTAL_BODY: raise Recusa('corpo total excede limite antes de ler texto')
    ss=adapter.consulta('atos',ids);ns=adapter.consulta('naturezas',ids)
    if len(ns)>MAX_DERIVED: raise Recusa('naturezas excedem limite')
    aa=agrupar(ss,ids,'id');nn=agrupar(ns,ids,'ato_id')
    result={};total=0
    for k in ids:
        if len(aa[k])!=1: raise Recusa('ato desconhecido/duplicado')
        r=aa[k][0]
        if r['corpo_ato_id']!=k: raise Recusa('corpo ausente ou alias')
        observed=r['data_pub']
        if type(observed) is date: observed=observed.isoformat()
        if iso(observed)!=d: raise Recusa('data do ato diverge')
        txt=r['texto'];n=r['bytes_texto']
        if not isinstance(txt,str) or not txt or type(n) is not int or n!=len(txt.encode('utf-8')) or n>MAX_BODY: raise Recusa('corpo ausente/incompleto/oversize')
        total+=n
        if total>MAX_TOTAL_BODY: raise Recusa('corpo total excede limite')
        ns=[x['natureza'] for x in nn[k]]
        if any(not isinstance(z,str) or not z for z in ns) or len(ns)!=len(set(ns)): raise Recusa('natureza inválida/duplicada')
        if not ({'compras','contratos'}&set(ns) or 'INSTRUMENTO:' in txt.upper()): raise Recusa('ato fora da seleção')
        r['data_pub']=observed;r['naturezas']=sorted(ns);result[k]=r
    return result
def congelar_fixture(adapter,ids,d,contrato='pr29-preview-sqlite-fixture/1'):
    """SÓ fábrica de teste, snapshot anterior separado. Não prova custódia real."""
    ids=lista(ids);d=iso(d)
    with adapter.snapshot():
        schema=hash_obj(adapter.consulta('schema'));f=fontes(adapter,ids,d)
        m={'contrato':contrato,'data':d.isoformat(),'schema_sha256':schema,
           'atos':[{'ordem':i,'id':k,'source_sha256':hash_obj(f[k])} for i,k in enumerate(ids,1)]}
    return canonical(m)

def propostas(r):
    texto=r['texto'];pub=iso(r['data_pub']);cab=r['cabecalho'] or r['rotulo'] or ''
    if v3._retificacao_instrumento(texto,cab): return None,None
    ins=v3.instrumentos(texto,pub,cab,r['processo'],r['entidade_sistema'])
    ev=v3.licitacao(texto,cab,r['processo'],r['entidade_sistema'])
    janela=ev.pop('janela') if ev else ''
    if ev: ev.update(zip(('quantidade','unidade','valor'),v3.preco_unidade(janela) if ev['fase'] in ('dispensa','inexigibilidade') else (None,)*3))
    empresas=[e for e in map(v3.empresa_instrumento,ins) if e]
    if ev: empresas += [v3.linha_empresa('licitacao',i,'favorecida' if ev['fase'] in ('dispensa','inexigibilidade') else 'adjudicataria',e['nome'],e['cnpj']) for i,e in enumerate(v3.empresas_licitacao(janela))]
    explicit={e['ordem']:e.get('processo') for e in v3.instrumentos(texto,pub,cab,None,r['entidade_sistema'])}
    return {'contratacao_instrumento':ins,'licitacao_publicacao':[ev] if ev else [],'contratacao_empresa':empresas},explicit
def preview(adapter,raw,esperado):
    if type(adapter) is not SQLiteReadOnly: raise Recusa('adapter production não implementado')
    return _preview_fixture(adapter,raw,esperado,'pr29-preview-sqlite-fixture/1')

def _preview_fixture(adapter,raw,esperado,contrato):
    # Private shared fixture path; the MySQL harness enforces its CI-only guard.
    if contrato not in ('pr29-preview-sqlite-fixture/1','pr29-preview-mysql-fixture/1'):
        raise Recusa('contrato de fixture desconhecido')
    for n,h in ORIGEM_SHA.items():
        if sha((Path(__file__).parent/'tools'/n).read_bytes())!=h: raise Recusa('fonte do derivador alterada')
    m,d,ids=ler_manifesto(raw,esperado,contrato);out=[];start=adapter.selects
    with adapter.snapshot():
        if hash_obj(adapter.consulta('schema'))!=m['schema_sha256']: raise Recusa('schema divergente')
        f=fontes(adapter,ids,d)
        if any(hash_obj(f[e['id']])!=e['source_sha256'] for e in m['atos']): raise Recusa('fonte alterada')
        existentes={}
        for t in DERIVADAS:
            linhas=adapter.consulta(t,ids)
            if len(linhas)>MAX_DERIVED: raise Recusa('derivados excedem limite')
            existentes[t]=agrupar(linhas,ids,'ato_id')
        for k in ids:
            old={t:existentes[t][k] for t in DERIVADAS}
            for t,rr in old.items():
                keys=[v3._chave_derivada(t,row) for row in rr]
                if len(keys)!=len(set(keys)): raise Recusa('derivado duplicado')
            pre=hash_obj({t:sorted(rr,key=canonical) for t,rr in old.items()})
            proposed,explicit=propostas(f[k]);plan={};motivo=None
            if proposed is None: motivo='retificacao'
            else:
                for t in DERIVADAS:
                    p=v3._planejar_derivados(t,old[t],proposed[t],explicit)
                    if p is None: motivo='conflito_material_ou_identidade';break
                    plan[t]=p
            if motivo: plan={}
            out.append({'id_sha256':sha(k.encode()),'source_sha256':hash_obj(f[k]),'preimage_sha256':pre,
                        'motivo_retencao':motivo,'plano_sha256':hash_obj(plan),
                        'insercoes':sum(p[0]=='inserir' for ps in plan.values() for p in ps),
                        'atualizacoes':sum(p[0]=='atualizar' for ps in plan.values() for p in ps)})
    return {'contrato':'pr29-preview-report-fixture/1','natureza':'somente_preview_ficticio','contrato_manifesto':contrato,'manifesto_sha256':esperado,
            'schema_sha256':m['schema_sha256'],'derivador_sha256':CANDIDATA_SHA,'data':m['data'],'atos':out,
            'consultas_select':adapter.selects-start,'dml':0}
