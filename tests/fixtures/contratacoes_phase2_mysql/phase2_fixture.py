"""Modelo fictício de protocolo, SQLite apenas. Sem adapter MySQL/produção/CLI."""
from contextlib import contextmanager
from pathlib import Path
import hashlib,json,os,re,sqlite3,tempfile,uuid,fcntl
MAX_IDS=64
DDL='''CREATE TABLE origem(id TEXT COLLATE BINARY PRIMARY KEY, fonte TEXT NOT NULL, proposta TEXT NOT NULL);
CREATE TABLE derivado(id TEXT COLLATE BINARY PRIMARY KEY REFERENCES origem(id), valor TEXT);
CREATE TABLE ledger(run TEXT PRIMARY KEY, manifest_sha TEXT NOT NULL, pre_sha TEXT NOT NULL, post_sha TEXT NOT NULL);'''
class Recusa(ValueError): pass
class DesconexaoSimulada(RuntimeError): pass

def canon(x): return json.dumps(x,ensure_ascii=False,sort_keys=True,separators=(',',':')).encode('utf-8')
def sha(x): return hashlib.sha256(canon(x)).hexdigest()
def ids_ok(ids):
    if type(ids) is not list or not 1<=len(ids)<=MAX_IDS or any(type(i) is not str or not re.fullmatch(r'FICTICIO-[0-9]{3}',i) for i in ids) or len(set(ids))!=len(ids): raise Recusa('lista fixture inválida')
    return ids

def digest_ok(x): return type(x) is str and re.fullmatch(r'[a-f0-9]{64}',x) is not None

def fsync_dir(p):
    fd=os.open(str(p),os.O_DIRECTORY)
    try: os.fsync(fd)
    finally: os.close(fd)

def gravar_exclusivo(path,obj):
    # Atomic publication of an immutable external intent, NEVER transaction with DB.
    # Linux fixture only; no replacement, fsync file and parent.
    fd,tmp=tempfile.mkstemp(dir=path.parent,prefix='.tmp-')
    try:
        with os.fdopen(fd,'wb') as f: f.write(canon(obj));f.flush();os.fsync(f.fileno())
        os.link(tmp,path)  # EEXIST: no replacement
        fsync_dir(path.parent)
    finally:
        os.unlink(tmp)
        fsync_dir(path.parent)

def ler_exato(path):
    b=path.read_bytes(); x=json.loads(b)
    if canon(x)!=b: raise Recusa('journal não canônico')
    return x

class Fixture:
    """Own isolated temp directory; accepts neither DSN, path nor arbitrary connection."""
    def __init__(self,n=3):
        if type(n) is not int or not 1<=n<=MAX_IDS: raise Recusa('tamanho inválido')
        self._tmp=tempfile.TemporaryDirectory(prefix='lupa-phase2-ficticio-');self._dir=Path(self._tmp.name)
        self._db=self._dir/'fixture.sqlite';self._intent=self._dir/'intent.json';self._final=self._dir/'final.json'
        self._lease_path=self._dir/'writer.lock';self._lease_path.touch(mode=0o600,exist_ok=False);self._lease_token=None
        with self.conexao() as c:
            c.executescript(DDL)
            c.executemany('INSERT INTO origem VALUES(?,?,?)',[(f'FICTICIO-{i:03}',f'fonte fictícia {i}',f'valor fictício {i}') for i in range(1,n+1)])
            c.execute("INSERT INTO derivado VALUES('FICTICIO-001',NULL)")
            c.commit();self._schema_fixo=self.schema(c)
    def close(self): self._tmp.cleanup()
    @contextmanager
    def _lease(self):
        # Single immutable lock inode, nonblocking kernel-owned Linux flock. No expiry,
        # unlink, takeover or trust in marker contents. All apply/reconcile participate.
        fd=os.open(str(self._lease_path),os.O_RDWR|os.O_NOFOLLOW)
        token=None
        try:
            try:fcntl.flock(fd,fcntl.LOCK_EX|fcntl.LOCK_NB)
            except BlockingIOError:
                yield None;return
            token=object();self._lease_token=token
            yield token
        finally:
            if token is not None:
                self._lease_token=None
                fcntl.flock(fd,fcntl.LOCK_UN)
            os.close(fd)
    def _exigir_lease(self,token):
        if token is None or token is not self._lease_token:raise Recusa('lease exclusiva ausente')
    @contextmanager
    def conexao(self,ro=False):
        c=sqlite3.connect(str(self._db),timeout=.05,isolation_level=None)
        c.execute('PRAGMA foreign_keys=ON');c.execute('PRAGMA synchronous=FULL')
        if ro: c.execute('PRAGMA query_only=ON')
        try: yield c
        finally:
            if c.in_transaction:c.rollback()
            c.close()
    @staticmethod
    def schema(c):
        return sha(c.execute("SELECT type,name,sql FROM sqlite_master WHERE name NOT LIKE 'sqlite_%' ORDER BY name").fetchall())
    @staticmethod
    def imagens(c,ids):
        rows=[]
        for i in ids_ok(ids):
            r=c.execute('SELECT id,fonte,proposta FROM origem WHERE id=?',(i,)).fetchone()
            d=c.execute('SELECT id,valor FROM derivado WHERE id=?',(i,)).fetchone()
            if not r or r[0]!=i or (d and d[0]!=i):raise Recusa('id ausente/alias')
            rows.append({'id':i,'origem':list(r),'derivado':list(d) if d else None})
        return rows
    @staticmethod
    def planejar(rows):
        # ONLY didactic insert/fill semantics, not actual V3 derivation logic.
        post=[]
        for r in rows:
            i,_,valor=r['origem']; d=r['derivado']
            if d is not None and d[1] not in (None,valor):raise Recusa('conflito material, lote inteiro retido')
            post.append({**r,'derivado':[i,valor]})
        return post
    def congelar(self,ids):
        ids=ids_ok(ids)
        with self.conexao(ro=True) as c:
            c.execute('BEGIN')
            schema=self.schema(c)
            if schema!=self._schema_fixo:raise Recusa('schema fixture não corresponde ao DDL fixo')
            pre=self.imagens(c,ids); post=self.planejar(pre)
        m={'contrato':'phase2-fixture/1','run':uuid.uuid4().hex,'schema_sha':schema,'ids':ids,'pre':pre,'post':post,'pre_sha':sha(pre),'post_sha':sha(post)}
        return m,sha(m)
    def validar(self,m,esperado):
        if type(m) is not dict or set(m)!=set(('contrato','run','schema_sha','ids','pre','post','pre_sha','post_sha')) or not digest_ok(esperado) or sha(m)!=esperado:raise Recusa('manifesto/hash inválido')
        if m['contrato']!='phase2-fixture/1' or type(m['run']) is not str or not re.fullmatch(r'[a-f0-9]{32}',m['run']):raise Recusa('contrato/run inválido')
        ids=ids_ok(m['ids'])
        if not all(digest_ok(m[k]) for k in ('schema_sha','pre_sha','post_sha')) or sha(m['pre'])!=m['pre_sha'] or sha(m['post'])!=m['post_sha']:raise Recusa('pre/post hash inválido')
        # No caller supplied arbitrary writes: exact shapes, source and deterministic plan.
        if type(m['pre']) is not list or len(m['pre'])!=len(ids):raise Recusa('preimage inválida')
        for i,r in zip(ids,m['pre']):
            if type(r) is not dict or set(r)!=set(('id','origem','derivado')) or r['id']!=i or type(r['origem']) is not list or len(r['origem'])!=3 or r['origem'][0]!=i or any(type(x) is not str for x in r['origem']):raise Recusa('origem inválida')
            d=r['derivado']
            if d is not None and (type(d) is not list or len(d)!=2 or d[0]!=i or (d[1] is not None and type(d[1]) is not str)):raise Recusa('derivado inválido')
        if self.planejar(m['pre'])!=m['post']:raise Recusa('plano não determinístico')
        return {'run':m['run'],'manifest_sha':esperado,'pre_sha':m['pre_sha'],'post_sha':m['post_sha']}
    def apply(self,m,esperado,crash=None,probe_writer=False):
        with self._lease() as token:
            if token is None:raise Recusa('writer/reconciliador ativo; não reexecutar')
            return self._apply_locked(token,m,esperado,crash,probe_writer)
    def _apply_locked(self,token,m,esperado,crash,probe_writer):
        self._exigir_lease(token)
        intent=self.validar(m,esperado)
        if self._intent.exists() or self._final.exists(): raise Recusa('intent existente; reconciliar, não reexecutar')
        if crash not in (None,'after_pending','after_first_write','before_commit','after_commit'):raise Recusa('injeção desconhecida')
        with self.conexao() as c:
            # SQLite locks all writers; MySQL requires separately proven scoped lock/CAS.
            c.execute('BEGIN IMMEDIATE')
            if self.schema(c)!=self._schema_fixo or self.schema(c)!=m['schema_sha'] or self.imagens(c,m['ids'])!=m['pre']:raise Recusa('schema/preimage mudou; zero DML')
            if c.execute('SELECT 1 FROM ledger WHERE run=?',(m['run'],)).fetchone():raise Recusa('run já registrado')
            gravar_exclusivo(self._intent,{'state':'commit-pending',**intent})
            if crash=='after_pending':raise DesconexaoSimulada(crash)
            if probe_writer:
                with self.conexao() as other:
                    try:other.execute("UPDATE origem SET fonte='escritor concorrente' WHERE id='FICTICIO-001'")
                    except sqlite3.OperationalError as e:
                        if 'locked' not in str(e):raise
                    else:raise AssertionError('writer concorrente não bloqueado')
            changes=0
            for r,p in zip(m['pre'],m['post']):
                i=r['id']; old=r['derivado']; new=p['derivado'][1]; fonte,prop=r['origem'][1:]
                # Exact source predicate and absence/null CAS. Existing same value is no-op.
                if old is None:
                    q=c.execute('INSERT INTO derivado(id,valor) SELECT id,? FROM origem WHERE id=? AND fonte=? AND proposta=? AND NOT EXISTS(SELECT 1 FROM derivado WHERE id=?)',(new,i,fonte,prop,i))
                elif old[1] is None:
                    q=c.execute('UPDATE derivado SET valor=? WHERE id=? AND valor IS NULL AND EXISTS(SELECT 1 FROM origem WHERE id=? AND fonte=? AND proposta=?)',(new,i,i,fonte,prop))
                else: continue
                if q.rowcount!=1:raise Recusa('CAS falhou; rollback lote')
                changes+=1
                if crash=='after_first_write':raise DesconexaoSimulada(crash)
            if self.imagens(c,m['ids'])!=m['post']:raise Recusa('postimage divergente; rollback')
            c.execute('INSERT INTO ledger VALUES(?,?,?,?)',(intent['run'],intent['manifest_sha'],intent['pre_sha'],intent['post_sha']))
            if crash=='before_commit':raise DesconexaoSimulada(crash)
            c.commit()  # ledger and DML atomic IN DB, not with external intent
            if crash=='after_commit':raise DesconexaoSimulada(crash)
        return self._reconciliar_locked(token,m,esperado),changes
    def reconciliar(self,m,esperado):
        # Do NOT inspect ledger/preimage as a terminal result while writer holds lease.
        with self._lease() as token:
            if token is None:return 'indeterminado_writer_ativo'
            return self._reconciliar_locked(token,m,esperado)
    def _reconciliar_locked(self,token,m,esperado):
        self._exigir_lease(token)
        intent=self.validar(m,esperado)
        if not self._intent.is_file() or ler_exato(self._intent)!={'state':'commit-pending',**intent}:raise Recusa('intent ausente/trocado')
        # In addition to flock, acquire DB writer exclusion so a non-participating
        # SQLite writer cannot race the observation and external final publication.
        # No DML in this transaction; query_only set after acquiring lock.
        with self.conexao() as c:
            try:c.execute('BEGIN IMMEDIATE')
            except sqlite3.OperationalError as e:
                if 'locked' not in str(e) and 'busy' not in str(e):raise
                return 'indeterminado_writer_db_ativo'
            c.execute('PRAGMA query_only=ON')
            if c.execute('PRAGMA query_only').fetchone()!=(1,):raise Recusa('reconciliação read-only não confirmada')
            if self.schema(c)!=self._schema_fixo or self.schema(c)!=m['schema_sha']:return 'indeterminado_schema'
            ledger=c.execute('SELECT run,manifest_sha,pre_sha,post_sha FROM ledger WHERE run=?',(m['run'],)).fetchone()
            if ledger and tuple(intent[k] for k in ('run','manifest_sha','pre_sha','post_sha'))!=ledger:return 'indeterminado_ledger'
            try: atual=self.imagens(c,m['ids'])
            except Recusa: atual=None
            if ledger: estado='commit_confirmado' if atual==m['post'] else 'commit_confirmado_drift'
            else: estado='sem_commit_ledger_preimage_intacta' if atual==m['pre'] else 'indeterminado_sem_ledger_drift'
            # Both lease and DB writer exclusion held THROUGH final fsync. This is
            # a historical observation, NOT atomic transaction with the external file.
            if not self._final.exists() and estado in ('commit_confirmado','sem_commit_ledger_preimage_intacta'):
                gravar_exclusivo(self._final,{'state':estado,**intent})
            return estado
