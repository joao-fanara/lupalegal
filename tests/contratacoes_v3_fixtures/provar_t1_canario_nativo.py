"""Prova focal N1–N3. Sem main/CLI/driver/conexão própria.
Somente harness M já protegido, schema efêmero e A sintético fixo.
"""
from datetime import timedelta
import hashlib,hmac,os,sys
from pathlib import Path
from copy import deepcopy
import provar_reversao_t1_percona57 as fx
import preview_t1_allowlist_private as preview

t1,rev,candidato=fx.t1,fx.rev,fx.candidato
PREVIEW_SHA='543da56e9d94d1c2918b10f1da2c7c4e1a76e36b0bce77236f1cf75295589441'
GUARD_SHA='2da2e8d9de1c6d2bc49856ddae168c8049c73d244f4133f40860dacf276c13b7'
A,D,I,L,E=fx.A,fx.D,fx.I,fx.L,fx.E
CUTOFF=D+timedelta(days=1)
SALT=b'fixture-only-native-pot-32-bytes-1234567'
TEXTO=('INSTRUMENTO: Contrato nº 11/2042. PARTES: Secretaria e Empresa Modelo. '
       'OBJETO: Café. VALOR: R$ 100,00. PRAZO: de 14/12/2046 a 29/02/2048.')

def exigir(ok,msg):
    if not ok:raise RuntimeError(msg)
def sql(c,s,p=()):return t1.exec_(c,s,p)
def hashes():
    exigir(hashlib.sha256(Path(preview.__file__).read_bytes()).hexdigest()==PREVIEW_SHA,'preview sha')
    exigir(hashlib.sha256((fx.RAIZ/'tools/doerj_contratacoes.py').read_bytes()).hexdigest()==GUARD_SHA==rev.CANDIDATO,'candidate sha')

def token(before,ops):
    obj={'protocolo':preview.PROTO,'candidato':GUARD_SHA,'dia':D,'fechado_antes':CUTOFF,
         'caps':[preview.CAP_ATOS,preview.CAP_CAMPOS,preview.CAP_ROWS,preview.CAP_BYTES],
         'ids':[A],'snapshot':before,'plano':ops}
    return hmac.new(SALT,rev.hash_obj(obj).encode('ascii'),hashlib.sha256).hexdigest()

def esperado(before,ops):
    exigir(len(ops)==1,'nao e exatamente uma linha')
    op=ops[0]
    exigir(set(op)=={'ato','chave','alteracoes'} and op['ato']==A and op['chave']==[0],'chave ficticia divergente')
    delta=op['alteracoes']
    exigir(frozenset(delta)==frozenset(('inicio','fim','como')),'whitelist divergente')
    exigir((delta['inicio'],delta['fim'],delta['como'])==(D,D.replace(year=2048,month=2,day=29),'datas explícitas'),'delta ficticio inesperado')
    after=deepcopy(before)
    row=after[A]['derivados'][I][0]
    exigir(row['ordem']==0 and row['inicio'] is None and row['fim'] is None,'lacuna ficticia divergente')
    row.update(delta)
    return after

def validar_ficticio(before):
    reg=before[A]
    exigir(set(before)=={A} and reg['fonte']['texto'] in (TEXTO,TEXTO+' '),'fonte nao e fixture')
    exigir(len(reg['derivados'][I])==1 and len(reg['derivados'][E])==1 and not reg['derivados'][L],'shape fixture')
    e=reg['derivados'][E][0]
    exigir(e['cnpj'] is None and e['origem_cnpj'] is None and e['cnpj_divergente'] is None and e['razao_do_cnpj'] is None,'empresa nao e fixture')

class UmUpdate:
    """Cursor proxy da fixture: só uma SQL DML exata, depois diagnóstico.
    Não há commit ou acesso genérico. Segundo execute DML é vetado.
    """
    def __init__(self,cur,delta):
        self.cur=cur;self.n=0;self.diagnostico=False
        self.sql='UPDATE contratacao_instrumento SET '+','.join(k+'=%s' for k in delta)+' WHERE ato_id=%s AND ordem=%s'
        self.params=tuple(delta.values())+(A,0)
    @property
    def rowcount(self):return self.cur.rowcount
    def execute(self,s,p=()):
        if self.n==0:
            exigir(s==self.sql and tuple(p)==self.params,'DML fora da whitelist')
            self.n=1;return self.cur.execute(s,p)
        exigir(not self.diagnostico and s=='SHOW COUNT(*) WARNINGS' and not p,'segunda DML ou SQL inesperada')
        self.diagnostico=True;return self.cur.execute(s)
    def fetchall(self):
        exigir(self.diagnostico,'leitura nao autorizada')
        return self.cur.fetchall()

def ler_controle(c):
    sql(c,'SET SESSION TRANSACTION READ ONLY')
    sql(c,'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY')
    try:
        with c.cursor() as cur:return preview._read(cur,[fx.B],D,rev)
    finally:
        c.rollback();sql(c,'SET SESSION TRANSACTION READ WRITE');c.rollback()

def preview_ro(c):
    sql(c,'SET SESSION TRANSACTION READ ONLY')
    exigir(sql(c,'SELECT @@tx_isolation,@@tx_read_only')[0]==('REPEATABLE-READ',1),'preview nao read-only')
    sql(c,'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY')
    try:
        with c.cursor() as cur:
            before=preview._read(cur,[A],D,rev)
        validar_ficticio(before)
        ops,_,n=preview._pure_plan(candidato,rev,before)
        exigir(n==3,'cap fixture')
        esperado(before,ops)
        return before,ops,token(before,ops)
    finally:
        c.rollback()
        sql(c,'SET SESSION TRANSACTION READ WRITE')
        c.rollback()

def travar(c,banco,h):
    ad=fx.SQLTxn(c,banco,fx._PERMISSAO)
    ad.begin()
    try:
        before=rev.normalizar({A:ad.lock_read(A)},D)
        validar_ficticio(before)
        ops,_,n=preview._pure_plan(candidato,rev,before)
        exigir(n==3 and hmac.compare_digest(token(before,ops),h),'HMAC sob locks diverge')
        return ad,before,ops,esperado(before,ops)
    except BaseException:
        c.rollback();raise

def tentar_writer(w):
    # Outra conexão, sem advisory lock/epoch/guard. Mesmas tabelas sintéticas.
    for s,p in (
        ('UPDATE contratacao_instrumento SET fim=%s WHERE ato_id=%s AND ordem=0',(D,A)),
        ('INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,instrumento,como,rescisao) VALUES (%s,99,%s,%s,%s,0)',(A,'contrato','FICTICIO-INSERT','vigência não lida')),
        ('INSERT INTO licitacao_publicacao (ato_id,fase,trecho) VALUES (%s,%s,%s)',(A,'aviso','FICTICIO-AUSENCIA')),
    ):
        sql(w,'START TRANSACTION READ WRITE')
        try:
            sql(w,s,p)
        except Exception as e:
            exigir(t1.codigo(e)==1205,'writer nao recebeu timeout 1205')
        else:
            raise AssertionError('writer nao participante passou pela trava')
        finally:w.rollback()

def prova_nativa(c,w,banco,permit,env):
    """Chamada exclusivamente pelo harness, conexões pré-configuradas no descarte."""
    exigir(permit is fx._PERMISSAO and env.get('LUPA_T1_CANARIO_NATIVO_DESCARTAVEL')=='1','fixture sem opt-in')
    exigir(t1.nome_seguro(banco)==banco and not sys.flags.optimize,'schema fixture')
    hashes()
    for x in (c,w):
        exigir(sql(x,'SELECT DATABASE(), @@tx_isolation, @@tx_read_only')[0]==(banco,'REPEATABLE-READ',0),'sessao fixture')
        exigir(x.client_flag & 2==0,'FOUND_ROWS')
        x.rollback()
    exigir(c.thread_id()!=w.thread_id(),'conexoes iguais')
    sql(w,'SET SESSION innodb_lock_wait_timeout=1');w.rollback()
    # Estado deixado pelo M5: A volta ao anterior; B é controle sem derivados.
    controle=ler_controle(c)
    before,ops,h=preview_ro(c)
    buscar=lambda: fx.SQLTxn(c,banco,fx._PERMISSAO)
    # Contraprova HMAC alterado: writer modifica apenas fonte do A, commit real no fictício.
    sql(w,'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',(TEXTO+' ',A));w.commit()
    try:travar(c,banco,h)
    except RuntimeError as e:exigir('HMAC sob locks diverge' in str(e),'veto HMAC inesperado')
    else:raise AssertionError('preview desatualizado aceito')
    finally:c.rollback()
    sql(w,'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',(TEXTO,A));w.commit()
    # Nova prévia explícita após restaurar fixture (não um retry automático).
    frozen,ops,h=preview_ro(c)
    exigir(rev.igual(before,frozen),'restore fixture divergiu')
    # N1: locks atuais A/C/N/I/L/E, ausência de L e range de I; SQL adversário timeout.
    ad,b,ops,after=travar(c,banco,h)
    try:
        tentar_writer(w)
        exigir(rev.igual(rev.normalizar({A:ad.lock_read(A)},D),b),'writer alterou imagem')
        # N2: uma DML válida, tentativa de segunda linha vetada antes de executar.
        with c.cursor() as real:
            guard=UmUpdate(real,ops[0]['alteracoes'])
            candidato._aplicar_derivados(guard,I,A,[('atualizar',ops[0]['alteracoes'],(0,))])
            exigir(guard.n==1 and guard.diagnostico,'guard DML/diagnostico')
            try:
                candidato._aplicar_derivados(guard,I,A,[('atualizar',{'fim':D},(99,))])
            except RuntimeError as e:exigir('segunda DML' in str(e),'veto inesperado')
            else:raise AssertionError('segunda linha aceita')
    finally:c.rollback()
    ad=buscar();ad.begin()
    try:exigir(rev.igual(rev.normalizar({A:ad.lock_read(A)},D),b),'rollback primeira DML falhou')
    finally:c.rollback()
    print('N1/N2: timeout SQL writer I UPDATE/INSERT, L ausente; segunda DML vetada e rollback integral',flush=True)
    # N3: nova aprovação fictícia intencional, apenas UPDATE exato; releitura integral pré-commit.
    before,ops,h=preview_ro(c)
    ad,b,ops,after=travar(c,banco,h)
    try:
        with c.cursor() as real:
            guard=UmUpdate(real,ops[0]['alteracoes'])
            candidato._aplicar_derivados(guard,I,A,[('atualizar',ops[0]['alteracoes'],(0,))])
            exigir(guard.n==1 and guard.diagnostico,'guard DML/diagnostico')
        exigir(rev.igual(rev.normalizar({A:ad.lock_read(A)},D),after),'postimage precommit diverge')
        c.commit()
    except BaseException:c.rollback();raise
    ad=buscar();ad.begin()
    try:exigir(rev.igual(rev.normalizar({A:ad.lock_read(A)},D),after),'postimage poscommit diverge')
    finally:c.rollback()
    exigir(rev.igual(ler_controle(c),controle),'ato controle fora da allowlist alterado')
    print('N3: HMAC sob locks, 1 UPDATE 3 campos, rowcount/warnings, postimage exata pre/postcommit; fixture apenas',flush=True)
