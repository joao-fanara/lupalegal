"""CI-only MySQL 8.4 fixture adapter. No DSN/env credentials/production entry point."""
from contextlib import contextmanager
import os,re,ipaddress
from preview import (Recusa,lista,canonical,TABELAS,DERIVADAS,MAX_BODY,MAX_TOTAL_BODY,MAX_LIST,MAX_DERIVED)

def permitido():
    return (os.environ.get('GITHUB_ACTIONS')=='true'
        and os.environ.get('RUNNER_ENVIRONMENT')=='github-hosted'
        and os.environ.get('RUNNER_OS')=='Linux'
        and os.environ.get('GITHUB_REPOSITORY')=='joao-fanara/lupalegal'
        and os.environ.get('GITHUB_EVENT_NAME') in ('push','pull_request')
        and os.environ.get('LUPA_PR29_PREVIEW_CI')=='1'
        and not any(k.startswith('DOERJ_') for k in os.environ))

def esquema_seguro(x):
    if not isinstance(x,str) or not re.fullmatch(r'lupaprev[0-9a-f]{24}',x): raise Recusa('schema não descartável')
    return x

def usuario_seguro(x):
    if not isinstance(x,str) or not re.fullmatch(r'lpv_[0-9a-f]{24}',x): raise Recusa('usuário não descartável')
    return x

def gateway_seguro(x):
    # Somente IPv4 RFC1918 literal e canônico, sem wildcard, CIDR ou DNS.
    try: ip=ipaddress.IPv4Address(x)
    except (ValueError,TypeError): raise Recusa('gateway Docker fixture inválido') from None
    if not isinstance(x,str) or str(ip)!=x or not any(ip in ipaddress.IPv4Network(n) for n in ('10.0.0.0/8','172.16.0.0/12','192.168.0.0/16')):
        raise Recusa('gateway Docker fixture inválido')
    return x

def host_seguro(host,gateway):
    gateway=gateway_seguro(gateway)
    if host not in ('127.0.0.1','localhost',gateway): raise Recusa('peer MySQL não corresponde ao serviço Docker fixture')
    return host

def peer_admin(identidade,gateway):
    if not isinstance(identidade,str) or not identidade.startswith('root@') or identidade.count('@')!=1:
        raise Recusa('identidade admin fixture inválida')
    return host_seguro(identidade.split('@')[1],gateway)

def texto_exato(v):
    if v is None: return None
    if not isinstance(v,bytes): raise Recusa('texto não binário da fixture')
    try: return v.decode('utf-8','strict')
    except UnicodeError: raise Recusa('UTF-8 inválido') from None

class MySQLFixtureReadOnly:
    """Only receives role connection CREATED internally by CI harness."""
    def __init__(self,conn,esquema,usuario,peer,gateway):
        if not permitido(): raise Recusa('somente fixture CI hospedada')
        self._conn=conn;self.esquema=esquema_seguro(esquema);self.usuario=usuario_seguro(usuario);self.peer=host_seguro(peer,gateway)
        self.active=False;self.selects=0;self._cols={}
        self._session("SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ")
        self._session("SET SESSION TRANSACTION READ ONLY")
        self._session("SET SESSION MAX_EXECUTION_TIME=3000")
        row=self._session("SELECT DATABASE() AS db, CURRENT_USER() AS u, USER() AS peer, VERSION() AS versao, @@transaction_isolation AS isolamento, @@transaction_read_only AS ro, @@max_execution_time AS limite_ms")[0]
        if (row['db']!=self.esquema or row['u']!=self.usuario+'@'+self.peer or row['peer']!=self.usuario+'@'+self.peer
            or not row['versao'].startswith('8.4.') or row['isolamento']!='REPEATABLE-READ' or row['ro']!=1 or row['limite_ms']!=3000):
            raise Recusa('identidade/sessão/versão de fixture divergente')
        # Role created by harness must only be USAGE + SELECT on exact disposable schema.
        grants=self._session("SHOW GRANTS FOR CURRENT_USER")
        vals=[next(iter(g.values())) for g in grants]
        usage=[g for g in vals if g.startswith('GRANT USAGE ON *.* TO ')]
        select=[g for g in vals if g.startswith('GRANT SELECT ON `'+self.esquema+'`.* TO ')]
        if len(vals)!=2 or len(usage)!=1 or len(select)!=1 or any('WITH GRANT OPTION' in g or 'GRANT ROLE' in g for g in vals):
            raise Recusa('role não exclusivamente SELECT no schema de fixture')
    def _session(self,sql):
        allowed={"SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ","SET SESSION TRANSACTION READ ONLY",
                 "SET SESSION MAX_EXECUTION_TIME=3000","START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY",
                 "SELECT DATABASE() AS db, CURRENT_USER() AS u, USER() AS peer, VERSION() AS versao, @@transaction_isolation AS isolamento, @@transaction_read_only AS ro, @@max_execution_time AS limite_ms",
                 "SHOW GRANTS FOR CURRENT_USER"}
        if sql not in allowed: raise Recusa('comando sessão não autorizado')
        with self._conn.cursor() as c:
            c.execute(sql)
            return c.fetchall() if c.description else ()
    @contextmanager
    def snapshot(self):
        if self.active or not permitido(): raise Recusa('snapshot fixture inválido')
        self._session("START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY");self.active=True
        try: yield self
        finally: self.active=False;self._conn.rollback()
    def _select(self,q,args=(),stream=False):
        if not self.active or not q.startswith('SELECT ') or ';' in q: raise Recusa('somente SELECT fixo em snapshot')
        self.selects+=1
        with self._conn.cursor() as c:
            c.execute(q,args)
            rows=[];total=0
            for row in c:
                # DB-API cursor MUST be unbuffered SSDictCursor; adapter also caps decode.
                r=dict(row)
                if stream:
                    n=len(canonical(r));total+=n
                    if n>MAX_BODY or total>MAX_TOTAL_BODY or len(rows)>=MAX_DERIVED: raise Recusa('derivado excede limite de materialização')
                rows.append(r)
            return rows
    def _schema(self):
        marks=','.join(['%s']*len(TABELAS));args=(self.esquema,*TABELAS)
        queries=[
          ('tabelas',"SELECT TABLE_NAME tabela,ENGINE AS engine,TABLE_COLLATION AS `collation` FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s AND TABLE_NAME IN ("+marks+") ORDER BY TABLE_NAME"),
          ('colunas',"SELECT TABLE_NAME tabela,COLUMN_NAME nome,ORDINAL_POSITION ordem,COLUMN_TYPE tipo,IS_NULLABLE nulo,COLUMN_DEFAULT padrao,CHARACTER_SET_NAME AS `charset`,COLLATION_NAME AS `collation`,EXTRA AS extra,GENERATION_EXPRESSION geracao FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=%s AND TABLE_NAME IN ("+marks+") ORDER BY TABLE_NAME,ORDINAL_POSITION"),
          ('indices',"SELECT TABLE_NAME tabela,INDEX_NAME indice,NON_UNIQUE nao_unico,SEQ_IN_INDEX ordem,COLUMN_NAME coluna,SUB_PART prefixo,INDEX_TYPE tipo FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=%s AND TABLE_NAME IN ("+marks+") ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX"),
          ('fk',"SELECT k.TABLE_NAME tabela,k.CONSTRAINT_NAME nome,k.COLUMN_NAME coluna,k.ORDINAL_POSITION ordem,k.REFERENCED_TABLE_NAME ref_tabela,k.REFERENCED_COLUMN_NAME ref_coluna,r.UPDATE_RULE regra_update,r.DELETE_RULE regra_delete FROM information_schema.KEY_COLUMN_USAGE k LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=%s AND k.TABLE_NAME IN ("+marks+") AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION"),
          ('triggers',"SELECT EVENT_OBJECT_TABLE tabela,TRIGGER_NAME nome,ACTION_TIMING tempo,EVENT_MANIPULATION evento FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=%s AND EVENT_OBJECT_TABLE IN ("+marks+") ORDER BY EVENT_OBJECT_TABLE,TRIGGER_NAME")]
        out=[];self._cols={}
        for sec,q in queries:
            rr=self._select(q,args)
            if sec=='tabelas' and ({r['tabela'] for r in rr}!=set(TABELAS) or any(r['engine']!='InnoDB' for r in rr)):
                raise Recusa('schema/engine de fixture incompleto')
            if sec=='colunas':
                for r in rr:
                    if r['tabela'] not in TABELAS or not re.fullmatch(r'[a-zA-Z0-9_]+',r['nome']): raise Recusa('coluna inesperada')
                    if r['charset'] not in (None,'utf8mb4'): raise Recusa('charset da fixture não UTF8')
                    self._cols.setdefault(r['tabela'],[]).append(r['nome'])
            out.extend({'sec':sec,**r} for r in rr)
        if set(self._cols)!=set(TABELAS): raise Recusa('colunas de fixture incompletas')
        return out
    def consulta(self,kind,ids=()):
        if kind=='schema':
            if ids: raise Recusa('schema sem IDs')
            return self._schema()
        if kind not in ('corpos_tamanho','atos','naturezas',*DERIVADAS): raise Recusa('consulta fora da lista')
        ids=lista(list(ids));marks=','.join(['%s']*len(ids));args=tuple(ids)
        if kind=='corpos_tamanho':
            q=("SELECT BINARY a.id AS id,BINARY c.ato_id AS corpo_ato_id,OCTET_LENGTH(c.texto) AS bytes_texto FROM atos a LEFT JOIN ato_corpo c "
               "ON BINARY a.id=BINARY c.ato_id WHERE a.id IN ("+marks+") LIMIT "+str(MAX_LIST+1))
            rr=self._select(q,args)
            for r in rr:
                for k in ('id','corpo_ato_id'):r[k]=texto_exato(r[k])
            return rr
        if kind=='atos':
            q=("SELECT BINARY a.id AS id,BINARY c.ato_id AS corpo_ato_id,a.data_pub,BINARY a.cabecalho AS cabecalho,BINARY a.rotulo AS rotulo,"
               "BINARY a.processo AS processo,BINARY a.entidade_sistema AS entidade_sistema,OCTET_LENGTH(c.texto) AS bytes_texto,"
               "CASE WHEN OCTET_LENGTH(c.texto)<=%s THEN BINARY c.texto ELSE NULL END AS texto FROM atos a LEFT JOIN ato_corpo c "
               "ON BINARY a.id=BINARY c.ato_id WHERE a.id IN ("+marks+") LIMIT "+str(MAX_LIST+1))
            rr=self._select(q,(MAX_BODY,*args))
            for r in rr:
                for k in ('id','corpo_ato_id','cabecalho','rotulo','processo','entidade_sistema','texto'):r[k]=texto_exato(r[k])
            return rr
        if kind=='naturezas':
            q="SELECT BINARY ato_id AS ato_id,BINARY natureza AS natureza FROM ato_natureza WHERE ato_id IN ("+marks+") LIMIT "+str(MAX_DERIVED+1)
            rr=self._select(q,args)
            return [{k:texto_exato(v) for k,v in r.items()} for r in rr]
        cols=self._cols.get(kind)
        if not cols or 'ato_id' not in cols: raise Recusa('schema deve preceder dados')
        # conservative raw byte preprojection of ALL columns before row materialization
        terms='+'.join('COALESCE(OCTET_LENGTH(CAST(`'+c+'` AS BINARY)),0)' for c in cols)
        filtro=" FROM "+kind+" WHERE ato_id IN ("+marks+")"
        q="SELECT COUNT(*) n,COALESCE(SUM("+terms+"),0) bytes_total,COALESCE(MAX("+terms+"),0) bytes_linha"+filtro
        r=self._select(q,args)[0]
        if r['n']>MAX_DERIVED or r['bytes_total']>MAX_TOTAL_BODY or r['bytes_linha']>MAX_BODY: raise Recusa('derivados excedem pré-projeção')
        # PyMySQL utf8mb4 strict + schema pin. Key explicit binary; others exact decoded UTF8 by driver.
        campos=','.join('BINARY ato_id AS ato_id' if c=='ato_id' else '`'+c+'`' for c in cols)
        rr=self._select("SELECT "+campos+filtro+" LIMIT "+str(MAX_DERIVED+1),args,stream=True)
        for x in rr:x['ato_id']=texto_exato(x['ato_id'])
        return rr
