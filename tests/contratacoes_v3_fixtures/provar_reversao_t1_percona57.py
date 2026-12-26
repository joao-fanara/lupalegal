"""Fixture real Percona 5.7.44-48 DESCARTÁVEL — NÃO EXECUTADA ao ser escrita.
Sem conexão no import. Exige opt-in distinto, loopback, versão exata, nenhum schema não-sistema.
Exclusiva para prova; dados sintéticos; não aceitar imagem restaurada de produção.
"""
from __future__ import annotations
import argparse
import hashlib
import os
from pathlib import Path
import secrets
import sys
import threading

import provar_t1_concorrencia_percona57 as t1
from schema_migracoes import ddl_selecionado
RAIZ=Path(__file__).resolve().parents[2]
sys.path.insert(0,str(RAIZ))
import reversao_t1_cas as rev
from tools import doerj_contratacoes as candidato

A,B,C=t1.PREVIO,t1.NOVO,t1.NOVO2
D=t1.D
ESCOPO=(A,B,C)
I,L,E=tuple(rev.TABELAS)
TEXTO_A=('INSTRUMENTO: Contrato nº 11/2042. PARTES: Secretaria e Empresa Modelo CNPJ 11.222.333/0001-81. '
         'OBJETO: papel. VALOR: R$ 100,00. PRAZO: de 14/12/2046 a 14/12/2047.')
TEXTO_B=t1.texto(13)
TEXTO_C="AVISO DE LICITAÇÃO. Pregão eletrônico nº 123/2042. OBJETO: Serviço fictício."
_PERMISSAO=object()  # contrato de fixture, não credencial nem segurança fora do guard de main


def sql(c,s,p=()):
    return t1.exec_(c,s,p)


class SQLTxn:
    """Adaptador privado da fixture. Nenhuma API de conexão em produção.
    A instância só é usada sob a checagem de servidor/schema de main.
    """
    def __init__(self,conn,banco,permit,*,falha_na=None,cas_zero_na=None,on_locked=None):
        if permit is not _PERMISSAO or t1.nome_seguro(banco)!=banco:
            raise rev.Recusa('adaptador só admite fixture descartável')
        self.c=conn; self.banco=banco; self.falha_na=falha_na; self.cas_zero_na=cas_zero_na
        self.on_locked=on_locked; self.log=[]; self.n=0; self.lidos=0
    def begin(self):
        sql(self.c,'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ')
        sql(self.c,'START TRANSACTION READ WRITE')
        self.log.append('BEGIN')
    def lock_read(self,ato):
        self.log.append(('LOCK',ato))
        leituras=[sql(self.c,s,p) for s,p in rev.sql_travas(ato)]
        pais,corpos,naturezas,*derivados=leituras
        rev.exigir(len(pais)==1 and len(corpos)==1,'ato/corpo ausente ou duplicado')
        pai,corpo=pais[0],corpos[0]
        fonte=dict(zip(rev.FONTE,tuple(pai[:4])+(corpo[0],pai[4])))
        ds={t:[dict(zip(rev.TABELAS[t][2],row)) for row in linhas] for t,linhas in zip(rev.TABELAS,derivados)}
        self.lidos+=1
        if self.on_locked:
            self.on_locked(self.lidos,ato)
        return {'fonte':fonte,'naturezas':[list(x) for x in naturezas],'derivados':ds}
    def cas(self,op):
        self.n+=1; self.log.append(('CAS',op['tabela'],op['acao']))
        if self.falha_na==self.n: raise RuntimeError('falha SQL fictícia injetada')
        if self.cas_zero_na==self.n: return 0
        s,p=rev.sql_cas(op)
        with self.c.cursor() as cur:
            cur.execute(s,p)
            return cur.rowcount
    def commit(self):
        self.c.commit();self.log.append('COMMIT')
    def rollback(self):
        self.c.rollback();self.log.append('ROLLBACK')


def adapt(a,c=None,**kw):
    return SQLTxn(a.conn(lock_timeout=20) if c is None else c,a.banco,_PERMISSAO,**kw)


def capturar(a):
    """Imagem real do banco fictício, toda faixa e pai/corpo/natureza travados,
    mesma sessão RR; rollback para liberar as travas, nenhuma DML.
    """
    x=adapt(a); x.begin()
    try:
        return rev.normalizar({ato:x.lock_read(ato) for ato in sorted(ESCOPO)},D)
    finally:
        x.rollback()


def seed(a):
    w=a.w
    for t in rev.TABELAS:sql(w,'DELETE FROM '+t)
    for t in ('ato_natureza','ato_corpo','atos'):sql(w,'DELETE FROM '+t)
    t1.inserir(w,A,11,D)
    sql(w,'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',(TEXTO_A,A))
    w.commit()
    primeira=candidato.processar(a.conn(),D,True,D)
    assert primeira['linhas_gravadas']>0,primeira
    # Lacunas legítimas: sem nenhum marcador SIGA.
    sql(w,"UPDATE contratacao_instrumento SET fim=NULL,como='vigência não lida' WHERE ato_id=%s",(A,))
    sql(w,"UPDATE contratacao_empresa SET cnpj=NULL,origem_cnpj=NULL,cnpj_divergente=NULL,razao_do_cnpj=NULL WHERE ato_id=%s",(A,))
    t1.inserir(w,B,13,D)
    t1.inserir(w,C,14,D)
    sql(w,'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',(TEXTO_C,C))
    sql(w,'UPDATE atos SET cabecalho=%s WHERE id=%s',('AVISO DE LICITAÇÃO',C))
    w.commit()
    antes=capturar(a)
    assert antes[A]['derivados'][I] and antes[A]['derivados'][E]
    assert all(not antes[ato]['derivados'][t] for ato in (B,C) for t in rev.TABELAS)
    resultado=candidato.processar(a.conn(),D,True,D)
    assert resultado['atos_fonte_alterada_retidos']==0 and resultado['linhas_gravadas']>0,resultado
    depois=capturar(a)
    assert depois[C]['derivados'][L], 'seed deve gerar licitação de verdade'
    assert resultado['atos_retidos']==0, resultado
    assert antes[A]['derivados'][E][0]['cnpj'] is None
    assert depois[A]['derivados'][E][0]['cnpj']=='11222333000181'
    assert depois[A]['derivados'][I][0]['fim'] is not None
    p=rev.criar_plano(antes,depois,D)
    assert {o['tabela'] for o in p['ops']}==set(rev.TABELAS),p['ops']
    assert {'restaurar_campos','delete_inserido'}=={o['acao'] for o in p['ops']},p['ops']
    return p


def aplicar(ad,p):
    # Somente fixture, helper privado: API pública original continua recusando SQL.
    return rev._reverter(ad,p,p['sha_plano'])


# Estado marcado, parcial, vazio ou inconsistente. O gate é deliberadamente conservador.
ESTADOS_GATE=(
    ('ambos',None,None,'11222333000181','Titular fictício'),
    ('só divergente',None,None,'11222333000181',None),
    ('só razão',None,None,None,'Titular fictício'),
    ('marcador vazio',None,None,None,''),
    ('CNPJ coexistente','11222333000181','texto','11222333000181','Titular fictício'),
)

def r0_gate(a):
    for nome,cnpj,origem,div,razao in ESTADOS_GATE:
        p=seed(a)
        assert aplicar(adapt(a),p)=='revertido'
        sql(a.w,'UPDATE contratacao_empresa SET cnpj=%s,origem_cnpj=%s,cnpj_divergente=%s,razao_do_cnpj=%s WHERE ato_id=%s',
            (cnpj,origem,div,razao,A)); a.w.commit()
        antes=capturar(a)
        assert antes[A]['derivados'][I][0]['fim'] is None
        assert antes[A]['derivados'][E][0]['cnpj']==cnpj
        observados=[]
        class ObservadorDML:
            # Regra da fixture T1 dispara uma única vez; aqui devemos observar TODAS as DML.
            def tenta(self,s,p):
                if s.startswith(('INSERT INTO contratacao_', 'UPDATE contratacao_', 'INSERT INTO licitacao_', 'UPDATE licitacao_')):
                    observados.append(tuple(p))
        g=t1.Gancho(a.conn(), antes=[ObservadorDML()])
        r=candidato.processar(g,D,True,D)
        depois=capturar(a)
        assert r['atos_retidos']==1 and r['atos_fonte_alterada_retidos']==0 and r['linhas_gravadas']>0,(nome,r)
        assert rev.igual(antes[A],depois[A]),nome
        assert len(observados)==r['linhas_gravadas'],(nome,observados,r)
        assert all(A not in par for par in observados),(nome,observados)
        assert depois[B]['derivados'][I] and depois[C]['derivados'][L]
        plano=rev.criar_plano(antes,depois,D)
        assert plano['ops'] and all(op['ato']!=A for op in plano['ops'])
        assert aplicar(adapt(a),plano)=='revertido'
        assert rev.igual(capturar(a),antes),nome
        a.limpar()
    print('R0: cinco estados SIGA retidos sem alterar ato; demais atos processados; reversão preserva marcador',flush=True)


def r1_sucesso(a):
    p=seed(a); ad=adapt(a)
    assert aplicar(ad,p)=='revertido'
    assert rev.igual(capturar(a),p['antes'])
    assert ad.n==len(p['ops']) and ad.log[-1]=='COMMIT'
    print('R1: T1 real gerou delta, CAS real restaurou imagens e IDs/curadoria',flush=True)
    n=ad.n
    assert aplicar(ad,p)=='ja_no_estado_anterior' and ad.n==n
    assert rev.igual(capturar(a),p['antes'])
    print('R2: repetição sem DML',flush=True)
    a.limpar()


def r3_rollback(a):
    for modo in ('falha_na','cas_zero_na'):
        p=seed(a); ad=adapt(a,**{modo:2})
        try: aplicar(ad,p)
        except (RuntimeError,rev.Recusa):
            assert ad.n==2 and ad.log[-1]=='ROLLBACK'
        else: raise AssertionError('falha não ocorreu')
        assert rev.igual(capturar(a),p['depois'])
        a.limpar()
    print('R3: falha na 2ª DML / rowcount 0 -> rollback inclusive 1ª DML',flush=True)


def r4_alteracao_posterior(a):
    casos=(
      ('fonte','UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',('Fonte nova fictícia',B)),
      ('natureza',"INSERT INTO ato_natureza (ato_id,natureza) VALUES (%s,'compras')",(B,)),
      ('curadoria','UPDATE contratacao_empresa SET razao_do_cnpj=%s,cnpj=NULL,origem_cnpj=NULL WHERE ato_id=%s',('Titular novo fictício',A)),
      ('linha removida','DELETE FROM contratacao_instrumento WHERE ato_id=%s',(B,)),
      ('linha extra',"INSERT INTO licitacao_publicacao (ato_id,fase,trecho) VALUES (%s,'dispensa','extra fictício')",(B,)),
    )
    for nome,s,par in casos:
        p=seed(a)
        sql(a.w,s,par);a.w.commit()
        posterior=capturar(a); assert not rev.igual(posterior,p['depois']),nome
        ad=adapt(a)
        try: aplicar(ad,p)
        except rev.Recusa: assert ad.n==0 and ad.log[-1]=='ROLLBACK',nome
        else: raise AssertionError('não recusou '+nome)
        assert rev.igual(capturar(a),posterior),nome
        a.limpar()
    print('R4: alteração COMMITADA posterior (fonte/natureza/curadoria/ausência/extra) recusa antes de DML',flush=True)


def r4b_ato_inexistente(a):
    p=seed(a)
    # Elimina filho e pai no descartável pela ordem explícita, não em produção.
    for t in rev.TABELAS:sql(a.w,'DELETE FROM '+t+' WHERE ato_id=%s',(B,))
    for t in ('ato_natureza','ato_corpo'):sql(a.w,'DELETE FROM '+t+' WHERE ato_id=%s',(B,))
    sql(a.w,'DELETE FROM atos WHERE id=%s',(B,));a.w.commit()
    ad=adapt(a)
    try: aplicar(ad,p)
    except rev.Recusa: assert ad.n==0 and ad.log[-1]=='ROLLBACK'
    else: raise AssertionError('ato ausente não recusado')
    assert not sql(a.leitor,'SELECT 1 FROM atos WHERE id=%s',(B,))
    assert sql(a.leitor,'SELECT fim FROM contratacao_instrumento WHERE ato_id=%s',(A,))==((p['depois'][A]['derivados'][I][0]['fim'],),)
    print('R4b: ato ausente preserva outros atos',flush=True)
    a.limpar()


def r5_concorrencia(a):
    # O escritor posterior é bloqueado enquanto TODAS as imagens estão travadas.
    # Uma vez que a reversão confirma, o escritor segue; prova não protege pós-commit.
    casos=(
      ('curadoria','UPDATE contratacao_empresa SET razao_do_cnpj=%s WHERE ato_id=%s',('Titular posterior',A),('contratacao_empresa',)),
      ('natureza',"INSERT INTO ato_natureza (ato_id,natureza) VALUES (%s,'compras')",(B,),('atos','ato_natureza')),
      ('corpo','UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',('Fonte pós-reversão',A),('ato_corpo',)),
    )
    for nome,s,par,tabelas in casos:
        p=seed(a)
        proc,w=a.conn(lock_timeout=25),a.conn(lock_timeout=25)
        bloqueou,liberar=threading.Event(),threading.Event()
        ordem=[]
        def hook(n,ato):
            if n==len(ESCOPO):
                bloqueou.set()
                assert liberar.wait(30),'fixture: barreira não liberada'
        ad=adapt(a,proc,on_locked=hook)
        def reversao():
            resultado=aplicar(ad,p)
            ordem.append('reversao_retornou')
            return resultado
        ta,ra=t1.correr(reversao)
        tb=rb=None
        try:
            assert bloqueou.wait(15),ra
            def escritor():
                sql(w,s,par)
                w.commit()
                ordem.append('escritor_commit')
            tb,rb=t1.correr(escritor)
            def evidencia():
                for t in tabelas:
                    r=t1.em_espera(a.mon,w,proc,f'`{a.banco}`.`{t}`')
                    if r:
                        return r
                return ()
            prova=t1.esperar(evidencia,lambda:repr(sql(a.mon,
                    'SELECT ID,COMMAND,STATE,INFO FROM information_schema.PROCESSLIST WHERE ID IN (%s,%s)',
                    (proc.thread_id(),w.thread_id()))))
            assert tb.is_alive() and prova and any(par[-1] in row[2] for row in prova),prova
        finally:
            liberar.set()
            ta.join(35)
            if tb:tb.join(35)
        assert not ta.is_alive() and tb is not None and not tb.is_alive()
        assert 'erro' not in ra and 'erro' not in rb and ra['ok']=='revertido',(ra,rb)
        # Asserção temporal vem da aresta e do COMMIT interno, não da ordem de append de threads.
        assert ad.log[-1]=='COMMIT'
        atual=capturar(a)
        esperado=p['antes']
        if nome=='curadoria': esperado[A]['derivados'][E][0]['razao_do_cnpj']='Titular posterior'
        elif nome=='natureza': esperado[B]['naturezas']=sorted(esperado[B]['naturezas']+[['compras','automatico']])
        else: esperado[A]['fonte']['texto']='Fonte pós-reversão'
        assert rev.igual(atual,esperado),nome
        a.limpar()
    print('R5: aresta waiter/blocker real; três escritores só concluem após liberar reversão; estado posterior preservado',flush=True)


def r5b_timeout_e_misto(a):
    p=seed(a)
    w=a.conn(lock_timeout=20);proc=a.conn(lock_timeout=1)
    sql(w,'UPDATE contratacao_empresa SET razao_do_cnpj=%s WHERE ato_id=%s',('Titular concorrente',A))
    ad=adapt(a,proc)
    try:
        try: aplicar(ad,p)
        except Exception as e:
            assert t1.codigo(e)==1205,repr(e)
            assert ad.n==0 and ad.log[-1]=='ROLLBACK'
        else:raise AssertionError('timeout real esperado')
    finally:
        w.commit()
    esperado=rev.normalizar(p['depois'],D)
    esperado[A]['derivados'][E][0]['razao_do_cnpj']='Titular concorrente'
    assert rev.igual(capturar(a),esperado)
    a.limpar()

    p=seed(a)
    # Estado misto preparado por SQL direto no descartável: somente uma operação aplicada.
    op=next(o for o in p['ops'] if o['acao']=='delete_inserido' and o['tabela']==L)
    s,par=rev.sql_cas(op)
    with a.w.cursor() as cur:
        cur.execute(s,par)
        assert cur.rowcount==1
    a.w.commit()
    misto=capturar(a)
    assert not rev.igual(misto,p['antes']) and not rev.igual(misto,p['depois'])
    ad=adapt(a)
    try: aplicar(ad,p)
    except rev.Recusa: assert ad.n==0 and ad.log[-1]=='ROLLBACK'
    else: raise AssertionError('estado misto aceito')
    assert rev.igual(capturar(a),misto)
    print('R5b: 1205 real -> rollback integral, concorrente preservado; estado misto recusado',flush=True)
    a.limpar()


def r5c_deadlock(a):
    # Ordem inversa: escritor segura empresa, reversão segura atos e espera empresa.
    p=seed(a);w=a.conn(lock_timeout=25);proc=a.conn(lock_timeout=25)
    sql(w,'UPDATE contratacao_empresa SET razao_do_cnpj=%s WHERE ato_id=%s',('Titular inverso',A))
    ad=adapt(a,proc)
    ta,ra=t1.correr(lambda:aplicar(ad,p))
    escritor=None
    try:
        prova=t1.esperar(lambda:t1.em_espera(a.mon,proc,w,f'`{a.banco}`.`contratacao_empresa`'),
                         lambda:repr(sql(a.mon,'SELECT ID,STATE,INFO FROM information_schema.PROCESSLIST WHERE ID IN (%s,%s)',
                                         (proc.thread_id(),w.thread_id()))))
        assert ta.is_alive() and prova
        try:
            sql(w,'UPDATE atos SET cabecalho=%s WHERE id=%s',('Cabeçalho inverso',A))
            w.commit();escritor='commit'
        except Exception as e:
            assert t1.codigo(e)==1213,repr(e)
            escritor='1213';w.rollback()
    finally:
        w.rollback();ta.join(35)
    assert not ta.is_alive(),ra
    if escritor=='1213':
        assert 'erro' not in ra and ra['ok']=='revertido',ra
        assert rev.igual(capturar(a),p['antes'])
    else:
        assert escritor=='commit' and 'erro' in ra and t1.codigo(ra['erro'])==1213,ra
        assert ad.n==0 and ad.log[-1]=='ROLLBACK'
        esperado=rev.normalizar(p['depois'],D)
        esperado[A]['fonte']['cabecalho']='Cabeçalho inverso'
        esperado[A]['derivados'][E][0]['razao_do_cnpj']='Titular inverso'
        assert rev.igual(capturar(a),esperado)
    print('R5c: deadlock real 1213, vítima identificada, nenhum efeito parcial',flush=True)
    a.limpar()


def r6_aba(a):
    # Contraprova deliberada: informação de estado não detecta histórico A->B->A.
    p=seed(a)
    sql(a.w,'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',('B fictício',A));a.w.commit()
    sql(a.w,'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s',(p['depois'][A]['fonte']['texto'],A));a.w.commit()
    assert rev.igual(capturar(a),p['depois'])
    assert aplicar(adapt(a),p)=='revertido'
    assert rev.igual(capturar(a),p['antes'])
    print('R6 ABA: alteração e retorno idêntico não é detectável por imagem/hash; limite explícito',flush=True)
    a.limpar()


def r7_cas_collation(a):
    p=seed(a)
    # CAS direto (fixture) compara campos BINARY, mesmo sob collation CI/PAD SPACE.
    # Força texto diferente em caso/espaco mantendo o resto; condição exata tem rowcount=0.
    op=next(o for o in p['ops'] if o['tabela']==I and o['acao']=='restaurar_campos')
    c=a.conn()
    sql(c,'START TRANSACTION READ WRITE')
    sql(c,'UPDATE contratacao_instrumento SET instrumento=CONCAT(instrumento,%s) WHERE ato_id=%s AND ordem=%s',
        (' ',op['ato'],op['depois']['ordem']))
    s,par=rev.sql_cas(op)
    with c.cursor() as cur:
        cur.execute(s,par)
        assert cur.rowcount==0
    c.rollback()
    assert rev.igual(capturar(a),p['depois'])
    print('R7: CAS BINARY rejeitou espaço extra mesmo com collation CI/PAD SPACE',flush=True)
    a.limpar()


def ddls(modo):
    if modo=='migracoes': return ddl_selecionado()
    out=list(t1.DDL)
    out[2]=("CREATE TABLE ato_natureza(ato_id VARCHAR(191) NOT NULL,natureza VARCHAR(20) NOT NULL,"
            "origem ENUM('automatico','conferido') NOT NULL DEFAULT 'automatico',PRIMARY KEY(ato_id,natureza),"
            "FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB")
    assert 'UNIQUE(ato_id,ordem)' in out[3] and 'UNIQUE(ato_id,fonte,ordem)' in out[5]
    out[3]=out[3].replace('UNIQUE(ato_id,ordem)','UNIQUE KEY ux_contratacao_ato(ato_id,ordem)')
    out[5]=out[5].replace('UNIQUE(ato_id,fonte,ordem)','UNIQUE KEY ux_empresa_ato(ato_id,fonte,ordem)')
    out.append('ALTER TABLE contratacao_empresa ADD COLUMN cnpj_divergente CHAR(14) NULL, ADD COLUMN razao_do_cnpj VARCHAR(300) NULL')
    return out


def configuracao(env):
    if env.get('LUPA_REVERSAO_PERCONA_DESCARTAVEL')!='1': return None
    if not env.get('LUPA_T1_MYSQL_PASSWORD'): raise RuntimeError('senha fictícia explícita de contêiner exigida')
    return t1.configuracao(dict(env,LUPA_T1_PERCONA_DESCARTAVEL='1'))


def main(argv=None,env=None):
    env=os.environ if env is None else env
    cfg=configuracao(env)
    if cfg is None:
        print('RECUSADO: exige opt-in exclusivo LUPA_REVERSAO_PERCONA_DESCARTAVEL=1, somente banco descartável')
        return 2
    if sys.flags.optimize: raise RuntimeError('asserts desabilitados; recusado')
    assert hashlib.sha256((RAIZ/'tools/doerj_contratacoes.py').read_bytes()).hexdigest()==rev.CANDIDATO
    p=argparse.ArgumentParser();p.add_argument('--schema',choices=('minimo','migracoes'),required=True)
    modo=p.parse_args(argv).schema
    banco=t1.nome_seguro('lupa_t1_'+secrets.token_hex(12))
    adm,amb,criado=t1.abrir(cfg),None,False
    try:
        versao,comentario=sql(adm,'SELECT VERSION(), @@version_comment')[0]
        if not versao.startswith(t1.VERSAO) or 'Percona' not in comentario:raise RuntimeError('versão não é Percona 5.7.44-48')
        if {x[0] for x in sql(adm,'SHOW DATABASES')}-t1.SISTEMA:raise RuntimeError('schema não descartável presente')
        sql(adm,'CREATE DATABASE '+banco+' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
        criado=True;amb=t1.Amb(cfg,banco)
        for ddl in ddls(modo):sql(amb.w,ddl)
        assert sql(amb.w,'SELECT @@tx_isolation')[0][0]=='REPEATABLE-READ'
        assert sql(amb.w,'SELECT @@innodb_deadlock_detect')[0][0]==1, 'fixture requer detector padrão ligado'
        for teste in (r0_gate,r1_sucesso,r3_rollback,r4_alteracao_posterior,r4b_ato_inexistente,r5_concorrencia,r5b_timeout_e_misto,r5c_deadlock,r6_aba,r7_cas_collation):
            teste(amb)
        print('PASS reversão T1 — descartável, não libera produção; schema',modo)
        return 0
    finally:
        try:
            if amb:amb.fechar()
            if criado:sql(adm,'DROP DATABASE '+t1.nome_seguro(banco))
        finally:adm.close()


if __name__=='__main__':
    raise SystemExit(main())
