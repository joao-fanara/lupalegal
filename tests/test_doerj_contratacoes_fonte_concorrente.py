"""T1: `processar --carregar` não pode gravar derivados de uma fonte que mudou após a leitura.

Sem banco. A `ConexaoFalsa` abaixo é um duplo de teste que roteia o SQL de `processar()` por trecho
de texto e guarda as gravações como pendentes até o `commit()`. NÃO simula InnoDB, isolamento,
bloqueio de linha nem outros escritores: serve só para provar a lógica da guarda (releitura
protegida da fonte, comparação de campos materiais, retenção do ato, rollback, dry-run).
O comportamento sob MySQL/Percona real é provado à parte, em fixture de CI.
"""
import re
from datetime import date
from unittest import TestCase

from tools.doerj_contratacoes import processar

TABELAS = ('contratacao_instrumento', 'licitacao_publicacao', 'contratacao_empresa')
TEXTO = 'INSTRUMENTO: Contrato nº 1/2025. OBJETO: papel.'
CAMPOS_FONTE = ('data_pub', 'cabecalho', 'rotulo', 'processo', 'texto', 'entidade_sistema')


def ato_base(texto=TEXTO):
    return {'data_pub': date(2025, 1, 1), 'cabecalho': '', 'rotulo': '', 'processo': None,
            'texto': texto, 'entidade_sistema': 'secti'}


class ConexaoFalsa:
    def __init__(self, atos, derivados=None, apos_leitura_inicial=None, falhar_no_insert_do_ato=None):
        self.atos = {k: dict(v) for k, v in atos.items()}
        self.derivados = {t: [dict(l) for l in (derivados or {}).get(t, [])] for t in TABELAS}
        self.apos_leitura_inicial = apos_leitura_inicial
        self.falhar_no_insert_do_ato = falhar_no_insert_do_ato
        self.pendentes = []
        self.sql = []
        self.commits = 0
        self.rollbacks = 0

    def cursor(self):
        return CursorFalso(self)

    def commit(self):
        for tabela, linha in self.pendentes:
            self.derivados[tabela].append(linha)
        self.pendentes = []
        self.commits += 1

    def rollback(self):
        self.pendentes = []
        self.rollbacks += 1

    def estado(self):
        return {t: [dict(l) for l in ls] for t, ls in self.derivados.items()}

    def inserts(self):
        return [s for s, _ in self.sql if s.startswith('INSERT')]

    def travas_de_fonte(self):
        return [s for s, _ in self.sql if s.startswith('SELECT') and 'FROM atos' in s and 'FOR UPDATE' in s]


class CursorFalso:
    def __init__(self, con):
        self.con = con
        self.description = []
        self.rowcount = 0
        self._linhas = []

    def __enter__(self):
        return self

    def __exit__(self, *_):
        return False

    def fetchall(self):
        return self._linhas

    def execute(self, sql, params=()):
        con = self.con
        sql = ' '.join(sql.split())
        con.sql.append((sql, tuple(params)))
        self._linhas = []
        if sql.startswith('SELECT a.id,a.data_pub') and 'BETWEEN' in sql:
            self._linhas = [(i,) + tuple(a[c] for c in CAMPOS_FONTE) for i, a in con.atos.items()]
            if con.apos_leitura_inicial:
                con.apos_leitura_inicial(con)
        elif sql.startswith('SELECT DISTINCT d.ato_id FROM'):
            tabela = sql.split(' FROM ')[1].split(' ')[0]
            self._linhas = [(i,) for i in sorted({l['ato_id'] for l in con.derivados[tabela]})]
        elif 'LEFT JOIN ato_corpo' in sql:
            self._linhas = []
        elif sql.startswith('SELECT a.data_pub,a.cabecalho,a.rotulo,a.processo,c.texto,a.entidade_sistema FROM atos'):
            atual = con.atos.get(params[0])
            self._linhas = [tuple(atual[c] for c in CAMPOS_FONTE)] if atual else []
        elif sql.startswith('SELECT * FROM '):
            tabela = sql.split('SELECT * FROM ')[1].split(' ')[0]
            achadas = [l for l in con.derivados[tabela] if l['ato_id'] == params[0]]
            self.description = [(k,) for k in (achadas[0] if achadas else {})]
            self._linhas = [tuple(l.values()) for l in achadas]
        elif sql.startswith('INSERT INTO '):
            tabela, colunas = re.match(r'INSERT INTO (\w+) \(([^)]*)\)', sql).groups()
            linha = dict(zip(colunas.split(','), params))
            if con.falhar_no_insert_do_ato == linha['ato_id']:
                raise RuntimeError('falha simulada na gravação')
            con.pendentes.append((tabela, linha))
            self.rowcount = 1
        elif sql == 'SHOW COUNT(*) WARNINGS':
            self._linhas = [(0,)]  # contrato fake; não simula warnings do Percona
        else:
            raise AssertionError('SQL não previsto no duplo: ' + sql)


def altera(ato, campo, valor):
    def _f(con):
        con.atos[ato][campo] = valor
    return _f


class FonteConcorrenteTest(TestCase):
    def rodar(self, con, escrever=True):
        return processar(con, date(2025, 1, 1), escrever, date(2025, 12, 31))

    def test_sem_alteracao_grava_depois_de_reler_a_fonte_com_trava(self):
        con = ConexaoFalsa({'a1': ato_base()})
        r = self.rodar(con)
        self.assertEqual(len(con.derivados['contratacao_instrumento']), 1)
        self.assertEqual((con.commits, con.rollbacks), (1, 0))
        self.assertEqual(r['atos_fonte_alterada_retidos'], 0)
        # a releitura protegida da fonte vem ANTES da primeira gravação
        ordem = [s for s, _ in con.sql]
        primeira_trava = next(i for i, s in enumerate(ordem) if s in con.travas_de_fonte())
        primeiro_insert = next(i for i, s in enumerate(ordem) if s.startswith('INSERT'))
        self.assertLess(primeira_trava, primeiro_insert)
        self.assertEqual(len(con.travas_de_fonte()), 1)

    def test_fonte_alterada_entre_leitura_e_gravacao_retem_o_ato_sem_gravar(self):
        for campo, valor in (('texto', TEXTO.replace('1/2025', '2/2025')), ('data_pub', date(2025, 1, 2)),
                             ('cabecalho', 'RETIFICAÇÃO'), ('rotulo', 'EXTRATO DE CONTRATO'),
                             ('processo', 'SEI-070002/000001/2025'), ('entidade_sistema', 'detran')):
            with self.subTest(campo=campo):
                con = ConexaoFalsa({'a1': ato_base()}, apos_leitura_inicial=altera('a1', campo, valor))
                r = self.rodar(con)
                self.assertEqual(con.inserts(), [])      # o defeito de T1 é gravar apesar da fonte ter mudado
                self.assertEqual(r['linhas_gravadas'], 0)
                self.assertEqual(r['insercoes_previstas'], 0)
                self.assertEqual(r['atos_retidos'], 0)   # contador próprio, separado do conflito de derivado
                self.assertEqual(con.estado(), {t: [] for t in TABELAS})
                self.assertEqual(r['atos_fonte_alterada_retidos'], 1)

    def test_ato_removido_entre_leitura_e_gravacao_e_retido(self):
        con = ConexaoFalsa({'a1': ato_base()}, apos_leitura_inicial=lambda c: c.atos.pop('a1'))
        r = self.rodar(con)
        self.assertEqual(con.inserts(), [])
        self.assertEqual(r['atos_fonte_alterada_retidos'], 1)

    def test_estado_derivado_previo_fica_intacto_quando_o_ato_e_retido(self):
        con = ConexaoFalsa({'a1': ato_base()})
        self.rodar(con)
        antes = con.estado()
        con.apos_leitura_inicial = altera('a1', 'texto', TEXTO.replace('1/2025', '2/2025'))
        r = self.rodar(con)
        self.assertEqual(con.estado(), antes)
        self.assertEqual(r['atos_fonte_alterada_retidos'], 1)
        # a próxima passada, já sobre a fonte nova, não é retida pela guarda
        con.apos_leitura_inicial = None
        r = self.rodar(con)
        self.assertEqual(r['atos_fonte_alterada_retidos'], 0)

    def test_so_o_ato_alterado_e_retido_os_demais_sao_gravados(self):
        con = ConexaoFalsa({'a1': ato_base(), 'a2': ato_base(TEXTO.replace('1/2025', '5/2025'))},
                           apos_leitura_inicial=altera('a2', 'texto', 'texto corrigido'))
        r = self.rodar(con)
        self.assertEqual([l['ato_id'] for l in con.derivados['contratacao_instrumento']], ['a1'])
        self.assertEqual(r['atos_fonte_alterada_retidos'], 1)

    def test_rollback_nao_deixa_efeito_quando_a_gravacao_falha(self):
        con = ConexaoFalsa({'a1': ato_base(), 'a2': ato_base(TEXTO.replace('1/2025', '5/2025'))},
                           falhar_no_insert_do_ato='a2')
        with self.assertRaises(RuntimeError):
            self.rodar(con)
        self.assertEqual((con.commits, con.rollbacks), (0, 1))
        self.assertEqual(con.estado(), {t: [] for t in TABELAS})

    def test_dry_run_nao_trava_nao_grava_nem_commita(self):
        con = ConexaoFalsa({'a1': ato_base()}, apos_leitura_inicial=altera('a1', 'texto', 'texto corrigido'))
        r = self.rodar(con, escrever=False)
        self.assertEqual(con.travas_de_fonte(), [])
        self.assertFalse([s for s, _ in con.sql if 'FOR UPDATE' in s or s.startswith(('INSERT', 'UPDATE'))])
        self.assertEqual((con.commits, con.rollbacks), (0, 0))
        self.assertEqual(con.estado(), {t: [] for t in TABELAS})
        self.assertEqual(r['atos_fonte_alterada_retidos'], 0)
