"""T1 (PR29): prova de concorrência da guarda de fonte de `processar --carregar`.

Fixture candidata. Alvo: Percona Server 5.7.44-48 DESCARTÁVEL (alvo de compatibilidade).
Nunca apontar para produção, hospedagem, backup restaurado com dados reais ou banco compartilhado.

Uso futuro (banco descartável local; nada disto foi executado na worktree):
    LUPA_T1_PERCONA_DESCARTAVEL=1 LUPA_T1_MYSQL_PORT=<porta> LUPA_T1_MYSQL_PASSWORD=<senha do contêiner> \
        python tests/contratacoes_v3_fixtures/provar_t1_concorrencia_percona57.py --schema minimo
(`--schema migracoes` usa o DDL das migrations versionadas; ele nunca foi conferido em 5.7.)

Trava de segurança: recusa sem o opt-in; só host loopback; só `5.7.44-48` com "Percona"; recusa se existir
qualquer schema fora dos de sistema; cria e derruba apenas `lupa_t1_<24 hex>` (nome verificado por regex).
Senha só por variável de ambiente. Dados 100% fictícios.

Sincronização: sem `sleep` como prova. (a) `Gancho` embrulha a conexão real do `processar` e dispara a mutação,
em OUTRA conexão real, no ponto exato (antes da guarda / depois do lock); (b) esperas por evento de thread e por
`information_schema.innodb_trx.trx_state='LOCK WAIT'` da conexão do escritor, com prazo.
"""
from __future__ import annotations

import argparse
import os
import re
import secrets
import sys
import threading
import time
from datetime import date
from pathlib import Path
from unittest import mock

RAIZ = Path(__file__).resolve().parents[2]
if str(RAIZ) not in sys.path:
    sys.path.insert(0, str(RAIZ))
from tools import doerj_contratacoes as seguro  # noqa: E402

VERSAO = '5.7.44-48'
LOOPBACK = ('127.0.0.1', 'localhost', '::1')
SISTEMA = {'information_schema', 'mysql', 'performance_schema', 'sys'}
D = date(2046, 12, 14)
FORA = date(2046, 12, 13)
PREVIO, NOVO2, NOVO, OUTRO = 'T1-A-PREVIO', 'T1-A2-NOVO', 'T1-B-NOVO', 'T1-Z-OUTRO'
PROC = 'SEI-999999/000001/2042'
TABELAS = ('contratacao_instrumento', 'licitacao_publicacao', 'contratacao_empresa')
PREFIXO_GUARDA = 'SELECT a.data_pub,a.cabecalho,a.rotulo,a.processo,c.texto,a.entidade_sistema FROM atos'

# DDL mínima copiada de provar_mysql_descartavel.py (o teste offline confere a igualdade textual).
DDL = [
"""CREATE TABLE atos(id VARCHAR(191) PRIMARY KEY,data_pub DATE NOT NULL,cabecalho TEXT,rotulo TEXT,processo TEXT,entidade_sistema TEXT) ENGINE=InnoDB""",
"""CREATE TABLE ato_corpo(ato_id VARCHAR(191) PRIMARY KEY,texto LONGTEXT,FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE ato_natureza(ato_id VARCHAR(191),natureza VARCHAR(30),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE contratacao_instrumento(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,ato_id VARCHAR(191) NOT NULL,ordem SMALLINT UNSIGNED NOT NULL,tipo VARCHAR(20) NOT NULL,numero VARCHAR(60),instrumento VARCHAR(300) NOT NULL,partes VARCHAR(500),objeto VARCHAR(700),valor VARCHAR(160),processo VARCHAR(100),assinatura DATE,inicio DATE,fim DATE,como VARCHAR(60) NOT NULL,rescisao TINYINT(1) NOT NULL,quantidade INT,unidade VARCHAR(30),valor_num DECIMAL(20,2),UNIQUE(ato_id,ordem),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE licitacao_publicacao(ato_id VARCHAR(191) PRIMARY KEY,fase VARCHAR(30) NOT NULL,modalidade VARCHAR(30),numero VARCHAR(60),processo VARCHAR(100),objeto VARCHAR(700),trecho VARCHAR(1000) NOT NULL,quantidade INT,unidade VARCHAR(30),valor DECIMAL(20,2),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
"""CREATE TABLE contratacao_empresa(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,ato_id VARCHAR(191) NOT NULL,fonte VARCHAR(12) NOT NULL,ordem SMALLINT UNSIGNED NOT NULL,papel VARCHAR(20) NOT NULL,nome VARCHAR(300) NOT NULL,nome_normalizado VARCHAR(300) NOT NULL,cnpj CHAR(14),origem_cnpj VARCHAR(10),UNIQUE(ato_id,fonte,ordem),FOREIGN KEY(ato_id) REFERENCES atos(id)) ENGINE=InnoDB""",
]


def texto(n):
    return f'INSTRUMENTO: Contrato nº {n}/2042. PARTES: Secretaria e Empresa Modelo. OBJETO: papel. VALOR: R$ 100,00.'


MUTACOES = [  # (rótulo, SQL, parâmetros) aplicados ao ato NOVO por outra conexão
    ('atos.processo', 'UPDATE atos SET processo=%s WHERE id=%s', ('SEI-999999/000002/2042', NOVO)),
    ('atos.cabecalho', 'UPDATE atos SET cabecalho=%s WHERE id=%s', ('EXTRATO DE CONTRATO', NOVO)),
    ('atos.rotulo', 'UPDATE atos SET rotulo=%s WHERE id=%s', ('EXTRATO DE CONTRATO', NOVO)),
    ('atos.entidade_sistema', 'UPDATE atos SET entidade_sistema=%s WHERE id=%s', ('FICTICIA', NOVO)),
    ('atos.data_pub', 'UPDATE atos SET data_pub=%s WHERE id=%s', (FORA, NOVO)),
    ('ato_corpo.texto', 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto(12), NOVO)),
    ('ato_corpo.removido', 'DELETE FROM ato_corpo WHERE ato_id=%s', (NOVO,)),
]


# ---------------------------------------------------------------- trava e conexões
def configuracao(env):
    """None = recusado (sem opt-in). Levanta se o host não for loopback."""
    if env.get('LUPA_T1_PERCONA_DESCARTAVEL') != '1':
        return None
    host = env.get('LUPA_T1_MYSQL_HOST', '127.0.0.1')
    if host not in LOOPBACK:
        raise RuntimeError('host não é loopback: recusado')
    return {'host': host, 'port': int(env.get('LUPA_T1_MYSQL_PORT', '3306')),
            'user': env.get('LUPA_T1_MYSQL_USER', 'root'), 'password': env.get('LUPA_T1_MYSQL_PASSWORD', '')}


def nome_seguro(n):
    if not re.fullmatch(r'lupa_t1_[0-9a-f]{24}', n):
        raise RuntimeError('schema não descartável')
    return n


def exec_(c, s, p=()):
    with c.cursor() as cur:
        cur.execute(s, p)
        return cur.fetchall() if cur.description else ()


def abrir(cfg, banco=None, lock_timeout=None, autocommit=False):
    import pymysql
    c = pymysql.connect(host=cfg['host'], port=cfg['port'], user=cfg['user'], password=cfg['password'],
                        database=banco, charset='utf8mb4', autocommit=autocommit,
                        connect_timeout=5, read_timeout=60, write_timeout=60)
    if lock_timeout:
        exec_(c, 'SET SESSION innodb_lock_wait_timeout=%s', (int(lock_timeout),))
    return c


class Amb:
    def __init__(self, cfg, banco):
        self.cfg, self.banco, self.extras = cfg, banco, []
        self.w = abrir(cfg, banco)                       # escrita/seed
        self.leitor = abrir(cfg, banco, autocommit=True)  # cada SELECT vê o commit mais recente
        self.mon = abrir(cfg, banco, autocommit=True)     # monitor de LOCK WAIT

    def conn(self, lock_timeout=None, autocommit=False):
        c = abrir(self.cfg, self.banco, lock_timeout, autocommit)
        self.extras.append(c)
        return c

    def limpar(self):
        for c in self.extras:
            try:
                c.rollback()
            except Exception:
                pass
            try:
                c.close()
            except Exception:
                pass
        self.extras = []

    def fechar(self):
        self.limpar()
        for c in (self.w, self.leitor, self.mon):
            try:
                c.close()
            except Exception:
                pass


# ---------------------------------------------------------------- gancho determinístico
class Regra:
    """Dispara `fn(sql, params)` na `na_vez`-ésima execução que satisfaz `pred`; uma única vez."""
    def __init__(self, pred, fn, na_vez=1):
        self.pred, self.fn, self.na_vez, self.vistas, self.disparos = pred, fn, na_vez, 0, 0

    def tenta(self, sql, p):
        if not self.pred(sql, tuple(p)):
            return
        self.vistas += 1
        if not self.disparos and self.vistas == self.na_vez:
            self.disparos += 1
            self.fn(sql, tuple(p))


class Gancho:
    """Conexão que embrulha a REAL e roda regras antes/depois de SQLs; `processar` não percebe."""
    def __init__(self, c, antes=(), depois=(), ao_commitar=None):
        self.c, self.antes, self.depois, self.ao_commitar = c, list(antes), list(depois), ao_commitar
        self.sql, self.eventos = [], []

    def cursor(self):
        return _Cur(self.c.cursor(), self)

    def commit(self):
        self.eventos.append('COMMIT')
        if self.ao_commitar:
            self.ao_commitar()
        return self.c.commit()

    def rollback(self):
        self.eventos.append('ROLLBACK')
        return self.c.rollback()


class _Cur:
    def __init__(self, q, g):
        self.q, self.g = q, g

    def __enter__(self):
        self.q.__enter__()
        return self

    def __exit__(self, *a):
        return self.q.__exit__(*a)

    def execute(self, sql, p=()):
        self.g.sql.append(sql)
        for r in self.g.antes:
            r.tenta(sql, p)
        n = self.q.execute(sql, p)
        for r in self.g.depois:
            r.tenta(sql, p)
        return n

    def fetchall(self):
        return self.q.fetchall()

    @property
    def description(self):
        return self.q.description

    @property
    def rowcount(self):
        return self.q.rowcount


def guarda(ato):
    return lambda s, p: s.startswith(PREFIXO_GUARDA) and p == (ato,)


def leitura_de_derivados(ato):
    return lambda s, p: s.startswith('SELECT * FROM contratacao_instrumento') and p == (ato,)


def insere(s, p):
    return s.startswith('INSERT INTO')


# ---------------------------------------------------------------- dados e observações
def inserir(c, ato, n, pub):
    exec_(c, 'INSERT INTO atos (id,data_pub,cabecalho,rotulo,processo,entidade_sistema) VALUES (%s,%s,%s,%s,%s,%s)',
          (ato, pub, '', '', PROC, None))
    exec_(c, 'INSERT INTO ato_corpo (ato_id,texto) VALUES (%s,%s)', (ato, texto(n)))
    exec_(c, 'INSERT INTO ato_natureza (ato_id,natureza) VALUES (%s,%s)', (ato, 'contratos'))


def reset(amb, com_novo2=False):
    w = amb.w
    for t in TABELAS + ('ato_natureza', 'ato_corpo', 'atos'):
        exec_(w, 'DELETE FROM ' + t)
    inserir(w, PREVIO, 10, D)
    inserir(w, OUTRO, 99, FORA)
    w.commit()
    seguro.processar(w, D, True, D)  # cria o estado derivado ANTERIOR do ato PREVIO
    inserir(w, NOVO, 11, D)
    if com_novo2:
        inserir(w, NOVO2, 13, D)
    w.commit()
    base = snap(amb.leitor)
    assert com_derivado(amb.leitor) == {PREVIO}, 'pré-condição: só PREVIO derivado'
    return base


def snap(c):
    out = {}
    for t in TABELAS:
        cols = [r[0] for r in exec_(c, 'SHOW COLUMNS FROM ' + t)]
        ordem = 'ato_id' + (',id' if 'id' in cols else '')
        out[t] = exec_(c, 'SELECT ' + ','.join(cols) + ' FROM ' + t + ' ORDER BY ' + ordem)
    return out


def numeros(c, ato):
    return {r[0] for r in exec_(c, 'SELECT numero FROM contratacao_instrumento WHERE ato_id=%s', (ato,))}


def esperado(c, ato):
    """Números que a derivação produz a partir da fonte VIGENTE no banco (espelha o `processar`)."""
    l = exec_(c, 'SELECT a.data_pub,a.cabecalho,a.rotulo,a.processo,c.texto,a.entidade_sistema FROM atos a '
                 'JOIN ato_corpo c ON c.ato_id=a.id WHERE a.id=%s AND a.data_pub BETWEEN %s AND %s', (ato, D, D))
    if not l:
        return set()
    pub, cab, rot, proc, tx, ent = l[0]
    if seguro._retificacao_instrumento(tx, cab or rot or ''):
        return set()
    return {i['numero'] for i in seguro.instrumentos(tx, pub, cab or rot or '', proc, ent)}


def com_derivado(c):
    return {r[0] for r in exec_(c, 'SELECT DISTINCT ato_id FROM contratacao_instrumento')}


def sem_stale(c, ato):
    """Invariante central: derivado do ato ausente OU igual ao derivado da fonte vigente."""
    n = numeros(c, ato)
    return not n or n == esperado(c, ato)


def codigo(e):
    return e.args[0] if getattr(e, 'args', None) and isinstance(e.args[0], int) else None


def correr(fn):
    r = {}

    def alvo():
        try:
            r['ok'] = fn()
        except BaseException as e:  # noqa: BLE001
            r['erro'] = e
    t = threading.Thread(target=alvo, daemon=True)
    t.start()
    return t, r


# Percona 5.7's InnoDB INFORMATION_SCHEMA cache refreshes only after
# >100 ms since its LAST read (trx0i_s.cc, Percona-Server-5.7.44-48).
# Polling faster may keep an earlier snapshot indefinitely.
POLL_LOCK_S = 0.25

def esperar(cond, msg, prazo=15.0):
    fim = time.monotonic() + prazo
    while time.monotonic() < fim:
        resultado = cond()
        if resultado:
            return resultado
        time.sleep(POLL_LOCK_S)
    raise AssertionError('prazo esgotado: ' + (msg() if callable(msg) else msg))

def em_espera(mon, c, bloqueador, tabela):
    return exec_(mon, "SELECT r.trx_mysql_thread_id,b.trx_mysql_thread_id,r.trx_query,l.lock_table,l.lock_index,l.lock_data "
                      "FROM information_schema.innodb_lock_waits x "
                      "JOIN information_schema.innodb_trx r ON r.trx_id=x.requesting_trx_id "
                      "JOIN information_schema.innodb_trx b ON b.trx_id=x.blocking_trx_id "
                      "JOIN information_schema.innodb_locks l ON l.lock_id=x.requested_lock_id "
                      "WHERE r.trx_mysql_thread_id=%s AND b.trx_mysql_thread_id=%s "
                      "AND r.trx_state='LOCK WAIT' AND l.lock_table=%s AND l.lock_type='RECORD'",
                 (c.thread_id(), bloqueador.thread_id(), tabela))

def diagnostico_lock(mon, a, b, g, r):
    ids=(a.thread_id(), b.thread_id())
    return repr({'sqls': g.sql, 'eventos': g.eventos, 'resultado': r,
                 'processlist': exec_(mon, 'SELECT ID,COMMAND,STATE,INFO FROM information_schema.PROCESSLIST WHERE ID IN (%s,%s)', ids),
                 'trx': exec_(mon, 'SELECT trx_mysql_thread_id,trx_state,trx_query,trx_wait_started FROM information_schema.innodb_trx WHERE trx_mysql_thread_id IN (%s,%s)', ids)})

def autoteste_monitor():
    agora=[0.0]; consultas=[]
    def avanca(segundos):
        agora[0] += segundos
    def cond():
        consultas.append(agora[0])
        return len(consultas) == 4
    with mock.patch.object(time, 'monotonic', lambda: agora[0]), mock.patch.object(time, 'sleep', avanca):
        assert esperar(cond, 'não chegou') is True
        assert all(b-a > 0.1 for a,b in zip(consultas, consultas[1:])), consultas
        consultas.clear(); agora[0]=0.0
        try:
            esperar(lambda: consultas.append(agora[0]), lambda: 'final=%d' % len(consultas), prazo=0.6)
        except AssertionError as e:
            assert str(e) == 'prazo esgotado: final=3', str(e)
        else:
            raise AssertionError('timeout ausente')


def rodar(c, **kw):
    return seguro.processar(c, D, True, D, **kw)


# ---------------------------------------------------------------- cenários
def c1_mutacao_retem(amb):
    """Mutação de atos/ato_corpo após a leitura inicial e antes da guarda: retém, sem derivados, sem alterar o anterior."""
    for rotulo, sql, par in MUTACOES:
        base = reset(amb)
        proc, outro = amb.conn(), amb.conn()

        def muta(s, p, sql=sql, par=par, outro=outro):
            exec_(outro, sql, par)
            outro.commit()
        regra = Regra(guarda(NOVO), muta)
        r = rodar(Gancho(proc, antes=[regra]))
        assert regra.disparos == 1, rotulo
        assert r['atos_fonte_alterada_retidos'] == 1 and r['linhas_gravadas'] == 0 and r['atos_retidos'] == 0, (rotulo, r)
        assert numeros(amb.leitor, NOVO) == set(), rotulo + ': derivado gravado apesar da mudança'
        assert snap(amb.leitor) == base, rotulo + ': estado anterior alterado'
        # repetição: nova conexão/nova leitura usa a fonte NOVA
        r2 = rodar(amb.conn())
        assert r2['atos_fonte_alterada_retidos'] == 0, (rotulo, r2)
        assert numeros(amb.leitor, NOVO) == esperado(amb.leitor, NOVO), rotulo + ': repetição não usou a fonte nova'
        if rotulo == 'ato_corpo.texto':
            assert numeros(amb.leitor, NOVO) == {'12/2042'}
        if rotulo in ('atos.data_pub', 'ato_corpo.removido'):
            assert numeros(amb.leitor, NOVO) == set()
        amb.limpar()
    return ['c1: %d mutações retidas, anterior intacto, repetição na fonte nova' % len(MUTACOES)]


def c2_contraprova(amb):
    """Sem a guarda (e com guarda sem FOR UPDATE) o MESMO cenário grava derivado stale."""
    obs = []
    def sem_for_update(cur, ato, lida):  # mesma comparação da guarda real, mas leitura de snapshot (REPEATABLE READ)
        cur.execute(PREFIXO_GUARDA + ' a JOIN ato_corpo c ON c.ato_id=a.id WHERE a.id=%s', (ato,))
        atual = cur.fetchall()
        return len(atual) != 1 or tuple(atual[0]) != tuple(lida)
    plano = [('sem guarda', lambda cur, ato, lida: False, leitura_de_derivados),
             ('guarda sem FOR UPDATE (leitura de snapshot)', sem_for_update, guarda)]
    for nome, falso, onde in plano:
        base = reset(amb)
        proc, outro = amb.conn(), amb.conn()

        def muta(s, p, outro=outro):
            exec_(outro, 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto(12), NOVO))
            outro.commit()
        regra = Regra(onde(NOVO), muta)
        with mock.patch.object(seguro, '_fonte_mudou', falso):
            r = rodar(Gancho(proc, antes=[regra]))
        assert regra.disparos == 1, nome
        assert r['atos_fonte_alterada_retidos'] == 0, (nome, r)
        assert numeros(amb.leitor, NOVO) == {'11/2042'} and esperado(amb.leitor, NOVO) == {'12/2042'}, nome + ': stale NÃO reproduzido'
        assert not sem_stale(amb.leitor, NOVO)
        obs.append('c2 contraprova [%s]: derivado 11/2042 gravado sobre fonte 12/2042 (stale reproduzido)' % nome)
        amb.limpar()
    return obs


def c3_escrita_apos_lock(amb):
    """Escritor concorrente após o lock da guarda ESPERA; derivado = fonte do momento do lock; escrita vem depois."""
    reset(amb)
    proc, escritor, mon = amb.conn(), amb.conn(lock_timeout=20), amb.mon
    travou, liberar, ordem = threading.Event(), threading.Event(), []

    def apos_guarda(s, p):
        travou.set()
        assert liberar.wait(30), 'não liberado'
    g = Gancho(proc, depois=[Regra(guarda(NOVO), apos_guarda)], ao_commitar=lambda: ordem.append('A_commit'))
    tA, rA = correr(lambda: rodar(g))
    assert travou.wait(15), 'processar não chegou à guarda'

    def escreve():
        exec_(escritor, 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto(12), NOVO))
        ordem.append('B_update')
        escritor.commit()
        ordem.append('B_commit')
    tB, rB = correr(escreve)
    try:
        evidencia = esperar(lambda: em_espera(mon, escritor, proc, f'`{amb.banco}`.`ato_corpo`'),
                            lambda: diagnostico_lock(mon, escritor, proc, g, rB))
        assert tB.is_alive() and 'B_update' not in ordem and any(
            row[2] and row[2].startswith('UPDATE ato_corpo') and NOVO in row[2] for row in evidencia), evidencia
    finally:
        liberar.set()
        tA.join(30); tB.join(30)
    assert not tA.is_alive() and not tB.is_alive(), 'thread presa'
    assert 'erro' not in rA and 'erro' not in rB, (rA, rB)
    assert rA['ok']['atos_fonte_alterada_retidos'] == 0 and rA['ok']['linhas_gravadas'] > 0
    assert ordem == ['A_commit', 'B_update', 'B_commit'], ordem
    assert numeros(amb.leitor, NOVO) == {'11/2042'}, 'derivado deve refletir a fonte vigente quando travada'
    assert exec_(amb.leitor, 'SELECT texto FROM ato_corpo WHERE ato_id=%s', (NOVO,))[0][0] == texto(12), 'escrita posterior perdida'
    # derivado (11) ≠ fonte (12) agora é efeito da escrita POSTERIOR, não de commit sobre fonte já alterada.
    r3 = rodar(amb.conn())
    assert r3['atos_retidos'] == 1 and numeros(amb.leitor, NOVO) == {'11/2042'}, ('reprocesso deve reter, não sobrescrever', r3)
    amb.limpar()
    return ['c3: escritor em LOCK WAIT até o commit; ordem %s; reprocesso retém (atos_retidos=1) sem sobrescrever' % ordem]


def c4_rollback(amb):
    """Falha no meio da gravação: rollback sem linhas; locks soltos; recuperável. AUTO_INCREMENT só é observado."""
    base = reset(amb)
    ai = lambda: exec_(amb.leitor, "SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='contratacao_instrumento'")[0][0]  # noqa: E731
    antes_ai = ai()
    proc = amb.conn()

    def falha(s, p):
        raise RuntimeError('falha fictícia na 2ª gravação')
    regra = Regra(insere, falha, na_vez=2)
    g = Gancho(proc, antes=[regra])
    try:
        rodar(g)
    except RuntimeError as e:
        assert 'fictícia' in str(e)
    else:
        raise AssertionError('falha não injetada (menos de 2 INSERTs?)')
    assert regra.disparos == 1 and g.eventos[-1] == 'ROLLBACK'
    assert snap(amb.leitor) == base, 'rollback deixou linhas'
    liberado = amb.conn(lock_timeout=2)
    exec_(liberado, 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto(11), NOVO))
    liberado.commit()
    r = rodar(amb.conn())
    assert r['atos_fonte_alterada_retidos'] == 0 and numeros(amb.leitor, NOVO) == {'11/2042'}, 'não recuperável após rollback'
    amb.limpar()
    return ['c4: rollback sem linhas, locks soltos, reexecução ok; AUTO_INCREMENT instrumento %s -> %s após a falha (observado, NÃO restaurado)' % (antes_ai, ai())]


def c5_timeout(amb):
    """Timeout de lock (1205) na guarda: exceção, rollback total (inclui ato já gravado na mesma transação), nada deixado."""
    base = reset(amb, com_novo2=True)
    outro, proc = amb.conn(), amb.conn(lock_timeout=1)
    exec_(outro, 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto(12), NOVO))  # lock retido, sem commit
    g = Gancho(proc)
    try:
        rodar(g)
    except Exception as e:  # noqa: BLE001
        assert codigo(e) == 1205, repr(e)
    else:
        raise AssertionError('timeout não ocorreu')
    assert g.eventos[-1] == 'ROLLBACK'
    alcancou_novo2 = any(s.startswith('INSERT INTO') for s in g.sql)
    assert numeros(amb.leitor, NOVO) == set() and numeros(amb.leitor, NOVO2) == set(), 'timeout deixou derivados'
    assert com_derivado(amb.leitor) == {PREVIO}
    outro.commit()  # a escrita concorrente conclui
    r = rodar(amb.conn())
    assert r['atos_fonte_alterada_retidos'] == 0 and numeros(amb.leitor, NOVO) == {'12/2042'}, 'repetição não usou a fonte nova'
    amb.limpar()
    return ['c5: 1205 -> exceção + ROLLBACK; sem derivados (NOVO2 alcançado antes do timeout: %s); repetição usa 12/2042' % alcancou_novo2,
            'c5/cron: exceção ⇒ processo sai ≠0 ⇒ subprocess.run(check=True) do cron aborta o restante da rodada (falha ruidosa)']


def c6_ordem_de_locks(amb):
    """Quem fica travado depois da guarda e o que acontece com ordem de lock OPOSTA (ato_corpo antes de atos)."""
    obs = []
    plano = exec_(amb.leitor, 'EXPLAIN ' + PREFIXO_GUARDA + ' a JOIN ato_corpo c ON c.ato_id=a.id WHERE a.id=%s', (NOVO,))
    obs.append('c6: ordem de junção do EXPLAIN da guarda: ' + ' -> '.join(str(l[2]) for l in plano))
    # (a) o que a guarda trava
    reset(amb)
    proc, res = amb.conn(), {}

    def sondar(s, p):
        sonda = amb.conn(lock_timeout=1)
        for rot, sql, par in (('atos', 'SELECT 1 FROM atos WHERE id=%s FOR UPDATE', (NOVO,)),
                              ('ato_corpo', 'SELECT 1 FROM ato_corpo WHERE ato_id=%s FOR UPDATE', (NOVO,)),
                              ('leitura', 'SELECT texto FROM ato_corpo WHERE ato_id=%s', (NOVO,)),
                              ('outro_ato', 'SELECT 1 FROM atos WHERE id=%s FOR UPDATE', (OUTRO,))):
            try:
                exec_(sonda, sql, par)
                res[rot] = 'livre'
            except Exception as e:  # noqa: BLE001
                res[rot] = codigo(e)
            sonda.rollback()
    rodar(Gancho(proc, depois=[Regra(guarda(NOVO), sondar)]))
    assert res == {'atos': 1205, 'ato_corpo': 1205, 'leitura': 'livre', 'outro_ato': 'livre'}, res
    print('c6a: guarda trava atos+ato_corpo do ato (1205 para FOR UPDATE alheio); leitura consistente e outro ato livres', flush=True)
    amb.limpar()
    # (b) ordem oposta: escritor segura ato_corpo e pede atos
    base = reset(amb)
    # O monitor tem 15 s para observar uma espera real. Um timeout do
    # candidato menor que esse prazo pode encerrar a thread antes da observação.
    w, proc = amb.conn(lock_timeout=15), amb.conn(lock_timeout=25)
    leitura_pronta, liberar_leitura, antes_guarda = (threading.Event() for _ in range(3))
    def apos_leitura(s, p):
        leitura_pronta.set()
        assert liberar_leitura.wait(30), 'leitura inicial não liberada'
    g = Gancho(proc,
               antes=[Regra(guarda(NOVO), lambda s, p: antes_guarda.set())],
               depois=[Regra(lambda s, p: s.startswith('SELECT a.id,a.data_pub'), apos_leitura)])
    tA, rA = correr(lambda: rodar(g))
    # A prova é da ordem inversa DURANTE a guarda, não de uma espera
    # indeterminada no primeiro SELECT. Fixar o snapshot antes do escritor.
    try:
        assert leitura_pronta.wait(15), ('leitura inicial não chegou à barreira', rA, g.sql)
        exec_(w, 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto(12), NOVO))
    finally:
        liberar_leitura.set()
    try:
        assert antes_guarda.wait(15), diagnostico_lock(amb.mon, proc, w, g, rA)
        # Não consultar o cache logo após a evidência e não computar a mensagem antes da espera.
        evidencia = esperar(lambda: em_espera(amb.mon, proc, w, f'`{amb.banco}`.`ato_corpo`'),
                            lambda: diagnostico_lock(amb.mon, proc, w, g, rA))
        assert tA.is_alive() and any(row[2] and row[2].startswith(PREFIXO_GUARDA)
                                     and 'FOR UPDATE' in row[2] and NOVO in row[2] for row in evidencia), evidencia
        print('c6b: LOCK WAIT comprovado entre as sessões na guarda do alvo', flush=True)
        try:
            exec_(w, 'UPDATE atos SET cabecalho=%s WHERE id=%s', ('EXTRATO DE CONTRATO', NOVO))
            w.commit()
            escritor = 'confirmou'
        except Exception as e:  # noqa: BLE001
            assert codigo(e) in (1213, 1205), repr(e)
            escritor = 'erro %s' % codigo(e)
            w.rollback()
    finally:
        w.rollback()
        tA.join(30)
    assert not tA.is_alive(), 'processar preso'
    if 'erro' in rA:
        assert codigo(rA['erro']) in (1213, 1205), repr(rA['erro'])
        assert com_derivado(amb.leitor) == {PREVIO} and numeros(amb.leitor, NOVO) == set()
        proc_res = 'erro %s' % codigo(rA['erro'])
    else:
        proc_res = 'ok retidos=%s gravadas=%s' % (rA['ok']['atos_fonte_alterada_retidos'], rA['ok']['linhas_gravadas'])
    assert sem_stale(amb.leitor, NOVO), 'ESTADO STALE sob ordem de locks oposta'
    fonte = exec_(amb.leitor, 'SELECT c.texto,a.cabecalho FROM ato_corpo c JOIN atos a ON a.id=c.ato_id WHERE a.id=%s', (NOVO,))[0]
    if escritor == 'confirmou':
        assert fonte == (texto(12), 'EXTRATO DE CONTRATO') and not numeros(amb.leitor, NOVO), fonte
    else:
        assert fonte == (texto(11), '') and numeros(amb.leitor, NOVO) in (set(), {'11/2042'}), fonte
    depois = snap(amb.leitor)
    for tabela in TABELAS:
        colunas = [linha[0] for linha in exec_(amb.leitor, 'SHOW COLUMNS FROM ' + tabela)]
        idx = colunas.index('ato_id')
        assert tuple(linha for linha in depois[tabela] if linha[idx] != NOVO) == base[tabela], tabela
    obs.append('c6b: ordem oposta -> escritor %s; processar %s; sem estado stale' % (escritor, proc_res))
    amb.limpar()
    return obs


def c7_dry_run(amb):
    """Dry-run (cron de diagnóstico) não trava nem grava; contador novo presente e inteiro."""
    base = reset(amb)
    proc, outro = amb.conn(), amb.conn(lock_timeout=1)

    def muta(s, p):
        exec_(outro, 'UPDATE ato_corpo SET texto=%s WHERE ato_id=%s', (texto(12), NOVO))
        outro.commit()
    regra = Regra(lambda s, p: s.startswith('SELECT a.id,a.data_pub'), muta)
    g = Gancho(proc, depois=[regra])
    r = seguro.processar(g, D, False, D)
    assert regra.disparos == 1 and not [s for s in g.sql if 'FOR UPDATE' in s or s.startswith(('INSERT', 'UPDATE'))]
    assert isinstance(r['atos_fonte_alterada_retidos'], int) and r['atos_fonte_alterada_retidos'] == 0 and r['linhas_gravadas'] == 0
    assert 'COMMIT' not in g.eventos and snap(amb.leitor)['contratacao_instrumento'] == base['contratacao_instrumento']
    amb.limpar()
    return ['c7: dry-run sem lock/gravação; escritor concorrente não bloqueou; contador novo=0 (cron só lê exit code)']


CENARIOS = (c1_mutacao_retem, c2_contraprova, c3_escrita_apos_lock, c4_rollback, c5_timeout, c6_ordem_de_locks, c7_dry_run)


def main(argv=None, env=None):
    autoteste_monitor()
    env = os.environ if env is None else env
    cfg = configuracao(env)
    if cfg is None:
        print('RECUSADO: defina LUPA_T1_PERCONA_DESCARTAVEL=1 e aponte para Percona 5.7.44-48 descartável em loopback')
        return 2
    ap = argparse.ArgumentParser()
    ap.add_argument('--schema', choices=('minimo', 'migracoes'), required=True)
    modo = ap.parse_args(argv).schema
    if modo == 'migracoes':
        from schema_migracoes import ddl_selecionado
        ddls = ddl_selecionado()
    else:
        ddls = DDL
    banco, adm, amb, criado = nome_seguro('lupa_t1_' + secrets.token_hex(12)), abrir(cfg), None, False
    try:
        versao, comentario = exec_(adm, 'SELECT VERSION(), @@version_comment')[0]
        if not versao.startswith(VERSAO) or 'Percona' not in comentario:
            raise RuntimeError('requer Percona %s; encontrado %s / %s' % (VERSAO, versao, comentario))
        estranhos = {r[0] for r in exec_(adm, 'SHOW DATABASES')} - SISTEMA
        if estranhos:
            raise RuntimeError('servidor não é descartável: há schemas além dos de sistema (%d)' % len(estranhos))
        exec_(adm, 'CREATE DATABASE ' + banco + ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
        criado = True
        amb = Amb(cfg, banco)
        for ddl in ddls:
            exec_(amb.w, ddl)
        iso = exec_(amb.w, 'SELECT @@tx_isolation')[0][0]
        assert iso == 'REPEATABLE-READ', 'premissa: isolamento padrão da produção; achado ' + iso
        print('Percona', versao, '| schema', modo, '| isolamento', iso, '| banco descartável', banco)
        for cenario in CENARIOS:
            for linha in cenario(amb):
                print('  ', linha)
        print('PASS T1 concorrência (Percona %s descartável). Prova só os cenários acima; NÃO LIBERA produção.' % versao)
        return 0
    finally:
        try:
            if amb:
                amb.fechar()
            if criado:
                exec_(adm, 'DROP DATABASE ' + nome_seguro(banco))
        finally:
            adm.close()


if __name__ == '__main__':
    sys.exit(main())
