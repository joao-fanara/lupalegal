"""POC privada: ingere um par local, nunca consulta rede, nunca usa banco produtivo."""
from __future__ import annotations
import hashlib, json, gzip, io, sqlite3, datetime, re, zlib
from urllib.parse import urlsplit

MAX_COMP=32*1024*1024
MAX_RAW=128*1024*1024
MAX_LINE=8*1024*1024
MAX_ROWS=50000
MAX_DEPTH=32
MAX_NODES=100000
MAX_NUM=2**53-1
MAX_RATIO=512
HASH=re.compile(r"^[0-9a-f]{64}$")
TIPOS={'ordinaria','complementar'}
ALVOS=TIPOS|{'decreto','decreto-lei'}
SENTIDOS={'altera','revoga'}

class Invalido(ValueError): pass

def exige(cond,msg):
    if not cond: raise Invalido(msg)

def sha(b):return hashlib.sha256(b).hexdigest()
def canon(x):
    try: return json.dumps(x,ensure_ascii=False,sort_keys=True,separators=(',',':'),allow_nan=False)
    except (UnicodeError,ValueError,RecursionError) as e: raise Invalido('JSON canônico inválido') from e
def digest(x):
    try:return sha(canon(x).encode('utf-8','strict'))
    except UnicodeError as e:raise Invalido('Unicode inválido') from e
def inteiro(x):return type(x) is int
def data(x,nullable=False):
    if nullable and x is None:return
    exige(isinstance(x,str) and re.fullmatch(r'\d{4}-\d{2}-\d{2}',x), 'data inválida')
    try: datetime.date.fromisoformat(x)
    except ValueError as e:raise Invalido('data civil inválida') from e

def campos(x,obrig,op=()):
    exige(type(x) is dict and set(obrig)<=set(x)<=set(obrig)|set(op),'campos ausentes ou extras')

def texto(x,nullable=False):
    exige(isinstance(x,str) or (nullable and x is None),'texto inválido')

def key(x):
    campos(x,('jurisdicao','tipo','numero','ano'))
    exige(x['jurisdicao']=='RJ' and x['tipo'] in TIPOS and inteiro(x['numero']) and x['numero']>0
          and inteiro(x['ano']) and 1900<=x['ano']<=2100,'chave inválida')
    return (x['jurisdicao'],x['tipo'],x['numero'],x['ano'])

def url(x,hosts,nullable=True):
    if x is None and nullable:return
    texto(x)
    p=urlsplit(x)
    exige(p.scheme=='https' and p.hostname in hosts and not p.username and not p.password,
          'fonte URL inválida')

def validar_linha(r):
    campos(r,('chave','id','titulo','ementa','datas','fonte','alerj','versao','texto','dispositivos','relacoes'),('nota_republicacao',))
    k=key(r['chave']); texto(r['id']); texto(r['titulo']);texto(r['ementa'])
    if 'nota_republicacao' in r: texto(r['nota_republicacao'])
    prefix=f'{k[1]}-{k[2]}-{k[3]}'
    exige(r['id']==prefix or r['id'].startswith(prefix+'-'),'ID incompatível com chave')
    campos(r['datas'],('lei','publicacao')); data(r['datas']['lei'],True);data(r['datas']['publicacao'])
    campos(r['versao'],('hash','observado_em'));data(r['versao']['observado_em']);texto(r['texto'],True)
    h=r['versao']['hash']
    if r['texto'] is None: exige(h is None,'hash sem texto')
    else:
        exige(bool(r['texto']) and h==sha(r['texto'].encode('utf-8')),'hash de texto inválido')
    f=r['fonte']
    exige(type(f)is dict,'fonte inválida')
    if f.get('tipo')=='SEPLAG':
        campos(f,('tipo',));exige(r['texto'] is None,'SEPLAG somente identificação')
    else:
        campos(f,('tipo','edicao','pagina','materia','pdf'))
        exige(f['tipo']=='DOERJ' and inteiro(f['pagina']) and f['pagina']>0,'fonte/página inválida')
        data(f['edicao']);exige(f['edicao']==r['datas']['publicacao'],'edição divergente')
        texto(f['materia']);exige(bool(f['materia']),'matéria ausente')
        url(f['pdf'],{'www.ioerj.com.br','ioerj.com.br'})
        if f['pdf'] is not None:
            exige(urlsplit(f['pdf']).fragment==f"page={f['pagina']}",'fragmento PDF/página divergente')
    # Apenas armazena o link ALERJ, não segue links nem solicita texto.
    url(r['alerj'],{'alerjln1.alerj.rj.gov.br','www3.alerj.rj.gov.br','www.alerj.rj.gov.br','alerj.rj.gov.br'})
    exige(type(r['dispositivos'])is list and type(r['relacoes'])is list,'listas inválidas')
    exige(r['texto'] is not None or not r['dispositivos'],'dispositivo sem texto')
    for d in r['dispositivos']:
        campos(d,('caminho','tipo','rotulo','inicio','fim'))
        for field in ('caminho','tipo','rotulo'):texto(d[field])
        exige(d['tipo'] in ('artigo','inciso','alinea','paragrafo') and inteiro(d['inicio']) and inteiro(d['fim'])
              and 0<=d['inicio']<d['fim']<=len(r['texto'] or ''),'dispositivo sem faixa válida')
        exige(bool(r['texto'][d['inicio']:d['fim']].strip()),'dispositivo sem conteúdo')
    for rel in r['relacoes']:
        campos(rel,('sentido','alvo','rotulo','dispositivo','artigo','trecho'))
        exige(rel['sentido'] in SENTIDOS,'sentido não reconhecido')
        campos(rel['alvo'],('tipo','numero','ano'))
        a=rel['alvo'];exige(a['tipo'] in ALVOS and inteiro(a['numero']) and a['numero']>0
          and (a['ano'] is None or inteiro(a['ano']) and 1900<=a['ano']<=2100),'alvo inválido')
        for field in ('rotulo','artigo','trecho'):texto(rel[field])
        texto(rel['dispositivo'],True)
        exige(bool(rel['trecho'].strip()),'declaração sem trecho')
    return k

def no_duplicates(pairs):
    out={}
    for k,v in pairs:
        exige(k not in out,'campo JSON duplicado')
        out[k]=v
    return out

def bounded_int(s):
    exige(len(s)<=17,'número JSON fora do limite')
    n=int(s);exige(abs(n)<=MAX_NUM,'número JSON fora do limite');return n

def invalid_num(s):raise Invalido('número JSON não inteiro')

def document_json(raw):
    # Scan before recursive decoder; quote/backslash state prevents false depth.
    try:
        text=raw.decode('utf-8','strict')
        depth=0; string=False; escaped=False
        for c in text:
            if string:
                if escaped:escaped=False
                elif c=='\\':escaped=True
                elif c=='"':string=False
            elif c=='"':string=True
            elif c in '[{':
                depth+=1;exige(depth<=MAX_DEPTH,'profundidade JSON excessiva')
            elif c in ']}':depth-=1
        value=json.loads(text,object_pairs_hook=no_duplicates,parse_int=bounded_int,
                         parse_float=invalid_num,parse_constant=invalid_num)
        pending=[value]; n=0
        while pending:
            node=pending.pop();n+=1;exige(n<=MAX_NODES,'itens JSON excessivos')
            if isinstance(node,str):node.encode('utf-8','strict')
            elif isinstance(node,list):pending.extend(node)
            elif isinstance(node,dict):pending.extend(node.keys());pending.extend(node.values())
        return value
    except (UnicodeError,json.JSONDecodeError,RecursionError) as e: raise Invalido('JSON inválido') from e

def gzip_linhas(bruto):
    # Exactly one gzip member; zlib validates CRC and size. No zero padding/trailing bytes.
    d=zlib.decompressobj(16+zlib.MAX_WBITS)
    pending=b''; raw_count=0
    try:
        for pos in range(0,len(bruto),65536):
            chunk=bruto[pos:pos+65536]
            while chunk:
                out=d.decompress(chunk,65536)
                raw_count+=len(out)
                exige(raw_count<=MAX_RAW and raw_count<=MAX_RATIO*len(bruto),'quota expansão gzip')
                pending+=out
                while b'\n' in pending:
                    line,pending=pending.split(b'\n',1)
                    exige(len(line)+1<=MAX_LINE,'linha além do limite')
                    yield line+b'\n'
                exige(len(pending)<=MAX_LINE,'linha além do limite')
                exige(not d.unused_data,'gzip membros múltiplos ou bytes extras')
                chunk=d.unconsumed_tail
        exige(d.eof and not pending,'gzip truncado ou linha sem LF')
    except zlib.error as e:raise Invalido('gzip inválido') from e

def semantico(rows):
    h=hashlib.sha256()
    for k in sorted(rows):
        h.update(bytes.fromhex(digest(rows[k])))
    return h.hexdigest()

def rel_status(r,rel):
    trecho=rel['trecho']
    if trecho in (r['texto'] or ''): return 'trecho_literal_corpo'
    if trecho in r['ementa']:return 'trecho_literal_ementa'
    return 'revisao_trecho_nao_localizado'

def revisar(r, m):
    dates=r['datas'];obs=r['versao']['observado_em']
    exige(dates['lei'] is None or dates['lei']<=dates['publicacao'],'quarentena cronologia lei/publicação')
    exige(dates['publicacao']<=obs<=m['observado_em']<=m['gerado_em'],'quarentena cronologia publicação/observação')
    exige(dates['lei'] is None or int(dates['lei'][:4])==r['chave']['ano'],'quarentena ano de identificação')

def verificar(manifesto,bruto):
    exige(isinstance(manifesto,bytes) and len(manifesto)<=16384,'manifesto grande')
    m=document_json(manifesto)
    campos(m,('formato','gerado_em','observado_em','arquivo','sha256','bytes','total','com_texto','com_relacoes'))
    exige(m['formato']=='doerj-leis/1' and m['arquivo']=='leis.jsonl.gz','contrato desconhecido')
    data(m['gerado_em']);data(m['observado_em']);exige(m['observado_em']<=m['gerado_em'],'data de lote inválida')
    for field in ('bytes','total','com_texto','com_relacoes'):
        exige(inteiro(m[field]) and m[field]>=0,'contagem inválida')
    exige(0<m['total']<=MAX_ROWS,'total fora do limite')
    exige(isinstance(bruto,bytes) and 0<len(bruto)<=MAX_COMP and m['bytes']==len(bruto),'tamanho incorreto')
    exige(m['sha256']==sha(bruto),'hash do lote incorreto')
    rows={}
    for b in gzip_linhas(bruto):
        exige(len(rows)<MAX_ROWS,'quota de registros')
        r=document_json(b)
        try:validar_linha(r);revisar(r,m)
        except (TypeError,UnicodeError,RecursionError,ValueError) as e:
            if isinstance(e,Invalido):raise
            raise Invalido('schema inválido') from e
        exige(r['id'] not in rows,'ID duplicado')
        rows[r['id']]=r
    exige(len(rows)==m['total'] and sum(r['texto'] is not None for r in rows.values())==m['com_texto']
          and sum(bool(r['relacoes']) for r in rows.values())==m['com_relacoes'],'contagens divergentes')
    return m,rows

class Catalogo:
    """Banco sintético, :memory: padrão. Arquivo opcional apenas para teste de reinício privado.
    Autorizações são fornecidas ao construtor por custódia fixture separada do manifesto.
    """
    def __init__(self, *, autoridade='custodia-fixture', autorizacoes=None, caminho=':memory:'):
        self.autoridade=autoridade;self.autorizacoes=autorizacoes if autorizacoes is not None else {}
        self.db=sqlite3.connect(caminho,isolation_level=None)
        self.db.execute('PRAGMA foreign_keys=ON')
        self.db.executescript('''
        CREATE TABLE IF NOT EXISTS lote(sha TEXT PRIMARY KEY, manifesto TEXT NOT NULL, geracao INTEGER NOT NULL UNIQUE);
        CREATE TABLE IF NOT EXISTS ficha(lote TEXT REFERENCES lote(sha), id TEXT, jurisdicao TEXT, tipo TEXT, numero INTEGER,
          ano INTEGER, texto_sha TEXT, ficha_sha TEXT, json TEXT, PRIMARY KEY(lote,id));
        CREATE INDEX IF NOT EXISTS chave ON ficha(lote,jurisdicao,tipo,numero,ano);
        CREATE TABLE IF NOT EXISTS ativo(slot INTEGER PRIMARY KEY CHECK(slot=1), sha TEXT REFERENCES lote(sha));
        CREATE TABLE IF NOT EXISTS highwater(slot INTEGER PRIMARY KEY CHECK(slot=1), geracao INTEGER NOT NULL, sha TEXT REFERENCES lote(sha));
        CREATE TABLE IF NOT EXISTS transicao(id INTEGER PRIMARY KEY, anterior TEXT, atual TEXT, acao TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS autoridade(slot INTEGER PRIMARY KEY CHECK(slot=1), nome TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS rollback_consumido(pin TEXT PRIMARY KEY);
        INSERT OR IGNORE INTO ativo(slot,sha) VALUES(1,NULL);
        INSERT OR IGNORE INTO highwater VALUES(1,0,NULL);
        ''')
        self.db.execute('INSERT OR IGNORE INTO autoridade VALUES(1,?)',(autoridade,))
        exige(self.db.execute('SELECT nome FROM autoridade WHERE slot=1').fetchone()[0]==autoridade,'autoridade divergente')
    def ativo(self):return self.db.execute('SELECT sha FROM ativo WHERE slot=1').fetchone()[0]
    def highwater(self):return self.db.execute('SELECT geracao,sha FROM highwater WHERE slot=1').fetchone()
    def _trocar(self,anterior,atual,acao):
        cur=self.db.execute('UPDATE ativo SET sha=? WHERE slot=1 AND sha IS ?',(atual,anterior))
        exige(cur.rowcount==1,'CAS falhou')
        self.db.execute('INSERT INTO transicao(anterior,atual,acao) VALUES(?,?,?)',(anterior,atual,acao))
    def _rows(self,lote):
        return {i:json.loads(j) for i,j in self.db.execute('SELECT id,json FROM ficha WHERE lote=?',(lote,))}
    def importar(self,manifesto,bruto,*,esperado, autorizacao=None, falhar=False):
        m,rows=verificar(manifesto,bruto);dig=semantico(rows)
        self.db.execute('BEGIN IMMEDIATE')
        try:
            anterior=self.ativo();hi,head=self.highwater()
            existe=self.db.execute('SELECT sha FROM lote WHERE sha=?',(dig,)).fetchone()
            if existe:
                self.db.execute('COMMIT');return {'lote':dig,'status':'sem_mudanca','ativo':anterior}
            exige(anterior==esperado,'base mudou, revalidar')
            # Fixture-only trusted envelope must be pre-pinned out of band, not in candidate.
            a=self.autorizacoes.get(autorizacao)
            exige(type(a)is dict,'autorização de custódia ausente')
            campos(a,('autoridade','geracao','digest','anterior','head','revisados','justificativa'))
            exige(a['autoridade']==self.autoridade and inteiro(a['geracao']) and a['geracao']==hi+1
                   and a['digest']==dig and a['anterior']==anterior and a['head']==head,'envelope divergente')
            exige(type(a['revisados'])is dict and isinstance(a['justificativa'],str)
                   and bool(a['justificativa'].strip()),'revisão inválida')
            # Compare with latest accepted release, not only rolled-back active.
            old=self._rows(head)
            if head:
                old_m=json.loads(self.db.execute('SELECT manifesto FROM lote WHERE sha=?',(head,)).fetchone()[0])
                exige(m['observado_em']>=old_m['observado_em'],'lote anterior ao highwater')
                exige(set(old)<=set(rows),'IDs anteriores ausentes; exige revisão externa')
                for i,r in old.items():
                    exige(key(r['chave'])==key(rows[i]['chave']),'ID reaproveitado com chave distinta')
                    exige(r['texto'] is None or rows[i]['texto'] is not None,'texto anterior perdido')
            changed={i:{'de':digest(old[i]),'para':digest(rows[i])} for i in old if old[i]!=rows[i]}
            # Every old-row change (metadata, link, textual, declaration) requires exact pair review.
            exige(a['revisados']==changed,'alterações de ficha sem revisão exata')
            self.db.execute('INSERT INTO lote VALUES(?,?,?)',(dig,canon(m),a['geracao']))
            for i,r in rows.items():
                row=canon(r);k=key(r['chave'])
                self.db.execute('INSERT INTO ficha VALUES(?,?,?,?,?,?,?,?,?)',
                                (dig,i,*k,r['versao']['hash'],digest(r),row))
            if falhar: raise Invalido('falha sintética antes de ativar')
            self._trocar(anterior,dig,'importar')
            cur=self.db.execute('UPDATE highwater SET geracao=?,sha=? WHERE slot=1 AND geracao=? AND sha IS ?',
                                (a['geracao'],dig,hi,head))
            exige(cur.rowcount==1,'highwater CAS falhou')
            self.db.execute('COMMIT')
            return {'status':'ativado','lote':dig,'novos':len(set(rows)-set(old)),
                    'alterados':len(changed),
                    'texto_inalterado_metadado_alterado':sum(rows[i]['versao']['hash']==old[i]['versao']['hash'] for i in changed)}
        except BaseException:
            self.db.execute('ROLLBACK');raise
    def reverter(self,destino,*,esperado,autorizacao=None):
        self.db.execute('BEGIN IMMEDIATE')
        try:
            a=self.ativo()
            exige(a==esperado and destino!=a,'base mudou ou rollback vazio')
            pin=self.autorizacoes.get(autorizacao)
            exige(pin=={'autoridade':self.autoridade,'acao':'rollback','anterior':a,'destino':destino,
                         'highwater':list(self.highwater())},'rollback sem autorização')
            existe=self.db.execute('SELECT 1 FROM lote WHERE sha=?',(destino,)).fetchone()
            exige(existe is not None,'lote de destino desconhecido')
            exige(not self.db.execute('SELECT 1 FROM rollback_consumido WHERE pin=?',(autorizacao,)).fetchone(),'rollback já consumido')
            self.db.execute('INSERT INTO rollback_consumido VALUES(?)',(autorizacao,))
            self._trocar(a,destino,'rollback');self.db.execute('COMMIT')
        except BaseException:
            self.db.execute('ROLLBACK');raise
    def buscar(self,jurisdicao,tipo,numero,ano):
        return self._buscar(self.ativo(),jurisdicao,tipo,numero,ano)
    def _buscar(self,lote,jurisdicao,tipo,numero,ano):
        if ano is None or tipo not in TIPOS:return {'status':'inconclusivo','fichas':[],'snapshot':lote,'vigencia':'nao_inferida'}
        ids=self.db.execute('SELECT json FROM ficha WHERE lote=? AND jurisdicao=? AND tipo=? AND numero=? AND ano=? ORDER BY id',
                            (lote,jurisdicao,tipo,numero,ano)).fetchall()
        fichas=[json.loads(v[0]) for v in ids]
        status='ausente_no_catalogo' if not fichas else 'ambiguo' if len(fichas)>1 else 'texto_publicado' if fichas[0]['texto'] else 'somente_identificacao'
        return {'status':status,'fichas':fichas,'vigencia':'nao_inferida','snapshot':lote}
    def relacoes(self,id):
        lote=self.ativo()
        found=self.db.execute('SELECT json FROM ficha WHERE lote=? AND id=?',(lote,id)).fetchone()
        if not found:return []
        r=json.loads(found[0]); out=[]
        for rel in r['relacoes']:
            a=rel['alvo'];st=rel_status(r,rel)
            # Missing literal provenance means no resolved target assertion; keep declaration.
            dest=self._buscar(lote,'RJ',a['tipo'],a['numero'],a['ano']) if st!='revisao_trecho_nao_localizado' else {'status':'inconclusivo','fichas':[]}
            out.append({'snapshot':lote,'declaracao':rel,'origem':{'id':id,'fonte':r['fonte'],'texto_sha':r['versao']['hash']},
                        'origem_status':st,'alvo_status':dest['status'],'candidatos_documentais':[v['id'] for v in dest['fichas']],
                        'relacao_semanticamente_nao_verificada':True,'status_relacao':'candidato_para_revisao_humana',
                        'aresta_confirmada':False,
                        'vigencia':'nao_inferida'})
        return out
