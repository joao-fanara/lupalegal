"""Offline: protege o fixture T1 de concorrência (Percona 5.7.44-48) SEM banco, SEM pymysql, SEM rede.

Não prova concorrência. Prova que o fixture (a) recusa rodar fora do descartável, (b) está acoplado ao SQL real
da guarda, (c) usa dados cuja derivação sustenta as asserções que só serão executadas no banco descartável.
"""
import importlib.util
import re
import sys
from datetime import date
from pathlib import Path
from unittest import TestCase

RAIZ = Path(__file__).resolve().parents[1]
FIXTURES = RAIZ / 'tests' / 'contratacoes_v3_fixtures'


def carregar(nome, caminho):
    spec = importlib.util.spec_from_file_location(nome, caminho)
    mod = importlib.util.module_from_spec(spec)
    sys.modules[nome] = mod
    spec.loader.exec_module(mod)
    return mod


fx = carregar('t1_fixture_percona', FIXTURES / 'provar_t1_concorrencia_percona57.py')
irmao = carregar('t1_teste_fonte_concorrente', RAIZ / 'tests' / 'test_doerj_contratacoes_fonte_concorrente.py')
from tools import doerj_contratacoes as codigo  # noqa: E402


def ato_t1(n, pub=fx.D):
    return {'data_pub': pub, 'cabecalho': '', 'rotulo': '', 'processo': fx.PROC, 'texto': fx.texto(n), 'entidade_sistema': None}


class TravaDeSeguranca(TestCase):
    def test_sem_opt_in_recusa_sem_tocar_em_banco(self):
        chamadas = []
        original = fx.abrir
        fx.abrir = lambda *a, **k: chamadas.append(a)
        try:
            self.assertEqual(fx.main(['--schema', 'minimo'], env={}), 2)
        finally:
            fx.abrir = original
        self.assertEqual(chamadas, [])

    def test_so_loopback(self):
        base = {'LUPA_T1_PERCONA_DESCARTAVEL': '1'}
        self.assertEqual(fx.configuracao(base), {'host': '127.0.0.1', 'port': 3306, 'user': 'root', 'password': ''})
        for host in ('10.0.0.5', 'db.exemplo.invalid', '0.0.0.0'):
            with self.assertRaises(RuntimeError):
                fx.configuracao({**base, 'LUPA_T1_MYSQL_HOST': host})

    def test_nome_do_schema_descartavel(self):
        self.assertEqual(fx.nome_seguro('lupa_t1_' + 'a1' * 12), 'lupa_t1_' + 'a1' * 12)
        for ruim in ('lupa', 'lupa_pr22_' + 'a1' * 12, 'lupa_t1_' + 'a1' * 12 + ';drop', 'lupa_t1_ABC', 'mysql', ''):
            with self.assertRaises(RuntimeError):
                fx.nome_seguro(ruim)

    def test_versao_alvo_e_fixa(self):
        self.assertEqual(fx.VERSAO, '5.7.44-48')

    def test_ddl_minima_igual_a_do_fixture_de_referencia(self):
        referencia = (FIXTURES / 'provar_mysql_descartavel.py').read_text(encoding='utf-8')
        for ddl in fx.DDL:
            self.assertIn(ddl, referencia)


class AcoplamentoAoCodigoReal(TestCase):
    def processar_fake(self, texto_ato, **kw):
        con = irmao.ConexaoFalsa({fx.NOVO: ato_t1(texto_ato)}, **kw)
        r = codigo.processar(con, fx.D, True, fx.D)
        return con, r

    def test_predicado_da_guarda_casa_com_o_sql_real(self):
        con, _ = self.processar_fake(11)
        guardas = [(s, p) for s, p in con.sql if s.startswith(fx.PREFIXO_GUARDA)]
        self.assertEqual(len(guardas), 1)
        sql, params = guardas[0]
        self.assertTrue(fx.guarda(fx.NOVO)(sql, tuple(params)))
        self.assertIn('FOR UPDATE', sql)
        self.assertIn('FROM atos a JOIN ato_corpo c', sql)

    def test_leitura_de_derivados_casa_com_o_sql_real(self):
        con, _ = self.processar_fake(11)
        self.assertTrue(any(fx.leitura_de_derivados(fx.NOVO)(s, tuple(p)) for s, p in con.sql))

    def test_derivacao_dos_dados_do_fixture(self):
        for n in (10, 11, 12, 13, 99):
            achados = codigo.instrumentos(fx.texto(n), fx.D, '', fx.PROC, None)
            self.assertEqual([i['numero'] for i in achados], [f'{n}/2042'])
            self.assertFalse(codigo._retificacao_instrumento(fx.texto(n), ''))

    def test_ato_novo_gera_ao_menos_dois_inserts_para_a_falha_na_segunda_gravacao(self):
        con, r = self.processar_fake(11)
        self.assertGreaterEqual(len(con.inserts()), 2)
        self.assertTrue(fx.insere(con.inserts()[1], ()))

    def test_reprocesso_com_fonte_nova_retem_sem_sobrescrever(self):
        con, _ = self.processar_fake(11)
        antes = con.estado()
        con.atos[fx.NOVO]['texto'] = fx.texto(12)
        r = codigo.processar(con, fx.D, True, fx.D)
        self.assertEqual((r['atos_retidos'], r['atos_fonte_alterada_retidos']), (1, 0))
        self.assertEqual(con.estado(), antes)

    def test_chaves_do_relatorio_para_o_cron(self):
        # O cron só roda `subprocess.run(check=True)` e imprime o dict no log: a chave nova é inofensiva.
        _, r = self.processar_fake(11)
        self.assertIsInstance(r['atos_fonte_alterada_retidos'], int)

    def test_mutacoes_cobrem_todos_os_campos_da_fonte(self):
        campos = {m[0] for m in fx.MUTACOES}
        self.assertEqual(campos, {'atos.processo', 'atos.cabecalho', 'atos.rotulo', 'atos.entidade_sistema',
                                  'atos.data_pub', 'ato_corpo.texto', 'ato_corpo.removido'})
        # cada mutação altera de fato o valor semeado (senão a guarda não teria o que detectar)
        semeado = ato_t1(11)
        novos = {'atos.processo': 'SEI-999999/000002/2042', 'atos.cabecalho': 'EXTRATO DE CONTRATO',
                 'atos.rotulo': 'EXTRATO DE CONTRATO', 'atos.entidade_sistema': 'FICTICIA', 'atos.data_pub': fx.FORA,
                 'ato_corpo.texto': fx.texto(12)}
        chave = {'atos.processo': 'processo', 'atos.cabecalho': 'cabecalho', 'atos.rotulo': 'rotulo',
                 'atos.entidade_sistema': 'entidade_sistema', 'atos.data_pub': 'data_pub', 'ato_corpo.texto': 'texto'}
        for rot, valor in novos.items():
            self.assertNotEqual(semeado[chave[rot]], valor, rot)
            con = irmao.ConexaoFalsa({fx.NOVO: semeado}, apos_leitura_inicial=irmao.altera(fx.NOVO, chave[rot], valor))
            r = codigo.processar(con, fx.D, True, fx.D)
            self.assertEqual(r['atos_fonte_alterada_retidos'], 1, rot)


class GanchoDeterministico(TestCase):
    class Real:
        def __init__(self):
            self.sql, self.description, self.rowcount = [], [('x',)], 7

        def cursor(self):
            return self

        def __enter__(self):
            return self

        def __exit__(self, *a):
            return False

        def execute(self, sql, p=()):
            self.sql.append(sql)
            return 1

        def fetchall(self):
            return [(1,)]

        def commit(self):
            self.sql.append('COMMIT')

        def rollback(self):
            self.sql.append('ROLLBACK')

    def test_regra_dispara_uma_vez_antes_do_sql_e_depois_quando_pedido(self):
        real = self.Real()
        ordem = []
        antes = fx.Regra(lambda s, p: s == 'A', lambda s, p: ordem.append(('antes', list(real.sql))))
        depois = fx.Regra(lambda s, p: s == 'A', lambda s, p: ordem.append(('depois', list(real.sql))))
        g = fx.Gancho(real, antes=[antes], depois=[depois])
        with g.cursor() as cur:
            cur.execute('A', ())
            cur.execute('A', ())
            self.assertEqual((cur.description, cur.rowcount, cur.fetchall()), ([('x',)], 7, [(1,)]))
        self.assertEqual(ordem, [('antes', []), ('depois', ['A'])])
        self.assertEqual((antes.disparos, depois.disparos), (1, 1))

    def test_na_vez_e_eventos_de_transacao(self):
        real = self.Real()
        regra = fx.Regra(lambda s, p: s.startswith('INSERT'), lambda s, p: None, na_vez=2)
        g = fx.Gancho(real, antes=[regra], ao_commitar=lambda: real.sql.append('CB'))
        with g.cursor() as cur:
            for s in ('INSERT 1', 'SELECT', 'INSERT 2', 'INSERT 3'):
                cur.execute(s, ())
        g.commit()
        g.rollback()
        self.assertEqual((regra.vistas, regra.disparos), (3, 1))
        self.assertEqual(g.eventos, ['COMMIT', 'ROLLBACK'])
        self.assertEqual(real.sql[-3:], ['CB', 'COMMIT', 'ROLLBACK'])

    def test_fixture_define_todos_os_cenarios_e_nao_importa_pymysql_no_import(self):
        self.assertEqual([c.__name__ for c in fx.CENARIOS],
                         ['c1_mutacao_retem', 'c2_contraprova', 'c3_escrita_apos_lock', 'c4_rollback',
                          'c5_timeout', 'c6_ordem_de_locks', 'c7_dry_run'])
        self.assertNotIn('pymysql', sys.modules.get('t1_fixture_percona').__dict__)

    def test_fixture_nao_tem_credencial_nem_host_fixo(self):
        fonte = (FIXTURES / 'provar_t1_concorrencia_percona57.py').read_text(encoding='utf-8')
        self.assertIsNone(re.search(r"password\s*=\s*['\"][^'\"]+['\"]", fonte))
        self.assertEqual(set(re.findall(r'\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}', fonte)), {'127.0.0.1'})


class PacoteMinimoTest(TestCase):
    def test_sha_exato_e_ausencia_de_selo(self):
        import hashlib
        fonte = (RAIZ / 'tools' / 'doerj_contratacoes.py').read_bytes()
        self.assertEqual(hashlib.sha256(fonte).hexdigest(), 'acc8c95b00172aee9c1c131d5c063927b4b051054699cfbb5cf1e7f09a20f4fe')
        self.assertNotIn(b'contratacao_selo', fonte)
        self.assertNotIn(b'--selar', fonte)
        self.assertFalse((RAIZ / 'backend/db/080-contratacao-selo.sql').exists())
        self.assertFalse((RAIZ / 'tests/test_doerj_contratacoes_selo.py').exists())
        self.assertFalse((FIXTURES / 'provar_c8_selo_percona57.py').exists())

    def test_workflow_so_dedicado_e_dois_schemas_independentes(self):
        cfg = (RAIZ / '.github/workflows/contratacoes-t1-percona57-minimo.yml').read_text(encoding='utf-8')
        self.assertIn('branches: [codex/contratacoes-percona57-t1-minimo-20261226]', cfg)
        self.assertIn("github.repository == 'joao-fanara/lupalegal'", cfg)
        self.assertIn('contents: read', cfg)
        self.assertIn('persist-credentials: false', cfg)
        self.assertIn('provar_t1_concorrencia_percona57.py --schema minimo', cfg)
        self.assertIn('provar_t1_concorrencia_percona57.py --schema migracoes', cfg)
        self.assertIn('set +e', cfg)
        self.assertIn('test "$rc_minimo" = 0 && test "$rc_migracoes" = 0', cfg)
        self.assertEqual(cfg.count('sha256sum --check --strict'), 2)
        self.assertNotIn('provar_c8', cfg)
        self.assertNotIn('tests.test_doerj_contratacoes_selo', cfg)
