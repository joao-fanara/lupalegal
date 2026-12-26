"""Selo de proveniência (opção B mínima): hash canônico, gravação transacional opt-in, verificador somente leitura.

Sem banco, sem rede, sem credencial. Como em test_doerj_contratacoes_fonte_concorrente.py, o duplo de conexão só
prova a LÓGICA (não simula InnoDB, isolamento nem trava). Isto NÃO é prova de produção: o NO-GO vale até a prova
no Percona descartável e a definição dos consumidores (docs/contratacoes-selo-proveniencia.md).
Inclui o cenário C8 offline: fonte muda DEPOIS do commit -> o selo existe, mas o verificador acusa defasado.
"""
import importlib.util
import re
import sys
from datetime import date, datetime
from pathlib import Path
from unittest import TestCase, mock

RAIZ = Path(__file__).resolve().parents[1]


def _carregar(nome, caminho):
    spec = importlib.util.spec_from_file_location(nome, caminho)
    mod = importlib.util.module_from_spec(spec)
    sys.modules[nome] = mod
    spec.loader.exec_module(mod)
    return mod


base = _carregar('selo_teste_base_fonte_concorrente', RAIZ / 'tests' / 'test_doerj_contratacoes_fonte_concorrente.py')
from tools import doerj_contratacoes as cod  # noqa: E402

TEXTO, ato_base, altera = base.TEXTO, base.ato_base, base.altera
JANELA = (date(2025, 1, 1), date(2025, 12, 31))
CAMPOS = cod.CAMPOS_FONTE


def fonte(ato):
    return tuple(ato[c] for c in CAMPOS)


class ConexaoSelo(base.ConexaoFalsa):
    """Acrescenta contratacao_selo ao duplo. selos = confirmados; selos_pendentes = na transação corrente."""

    def __init__(self, atos, derivados=None, selos=None, sem_corpo=(), **kw):
        super().__init__(atos, derivados, **kw)
        self.selos = dict(selos or {})
        self.selos_pendentes = {}
        self.sem_corpo = set(sem_corpo)

    def cursor(self):
        return CursorSelo(self)

    def commit(self):
        super().commit()
        self.selos.update(self.selos_pendentes)
        self.selos_pendentes = {}

    def rollback(self):
        super().rollback()
        self.selos_pendentes = {}

    def nao_leituras(self):
        return [s for s, _ in self.sql if not s.startswith('SELECT')]


class CursorSelo(base.CursorFalso):
    def execute(self, sql, params=()):
        con = self.con
        sql = ' '.join(sql.split())
        if sql.startswith('INSERT INTO contratacao_selo'):
            con.sql.append((sql, tuple(params)))
            assert 'ON DUPLICATE KEY UPDATE' in sql
            con.selos_pendentes[params[0]] = (params[1], params[2])
            self._linhas = []
        elif 'LEFT JOIN contratacao_selo' in sql:
            con.sql.append((sql, tuple(params)))
            desde, ate, ultimo, lote = params
            linhas = []
            for i in sorted(con.atos):
                a = con.atos[i]
                tem_derivado = any(l['ato_id'] == i for t in base.TABELAS for l in con.derivados[t])
                if not (desde <= a['data_pub'] <= ate and i > ultimo and (i in con.selos or tem_derivado)):
                    continue
                s = con.selos.get(i)
                corpo = i not in con.sem_corpo
                linhas.append((i, a['data_pub'], a['cabecalho'], a['rotulo'], a['processo'],
                               a['texto'] if corpo else None, a['entidade_sistema'], int(corpo),
                               s[0] if s else None, s[1] if s else None))
            self._linhas = linhas[:lote]
        else:
            super().execute(sql, params)
            if sql.startswith('SELECT a.id,a.data_pub') and 'BETWEEN' in sql:   # o duplo base ignora a janela
                self._linhas = [l for l in self._linhas if params[0] <= l[1] <= params[1]]


def processar(con, escrever=True, selar=True, **kw):
    return cod.processar(con, JANELA[0], escrever, JANELA[1], selar=selar, **kw)


class HashCanonicoTest(TestCase):
    def test_codificacao_com_tipo_e_tamanho(self):
        self.assertEqual(cod._canonico('texto', 'ab'), b'5:texto=S2:ab\n')
        self.assertEqual(cod._canonico('processo', None), b'8:processo=N\n')
        self.assertEqual(cod._canonico('data_pub', date(2025, 1, 1)), b'8:data_pub=D2025-01-01\n')
        self.assertEqual(cod._canonico('texto', 'ç'), b'5:texto=S2:\xc3\xa7\n')   # tamanho em bytes UTF-8

    def test_nulo_distinto_de_vazio_e_str_distinta_de_data(self):
        f = fonte(ato_base())
        com_vazio = list(f); com_vazio[3] = ''
        com_none = list(f); com_none[3] = None
        self.assertNotEqual(cod.hash_fonte(com_vazio), cod.hash_fonte(com_none))
        self.assertNotEqual(cod.hash_fonte(f), cod.hash_fonte(('2025-01-01',) + f[1:]))

    def test_cada_campo_muda_o_hash_inclusive_none_e_vazio(self):
        f = fonte(ato_base())
        ref = cod.hash_fonte(f)
        novos = {'data_pub': date(2025, 1, 2), 'cabecalho': 'x', 'rotulo': 'x', 'processo': 'x',
                 'texto': TEXTO + ' ', 'entidade_sistema': 'outra'}
        for i, c in enumerate(CAMPOS):
            with self.subTest(campo=c):
                m = list(f); m[i] = novos[c]
                self.assertNotEqual(cod.hash_fonte(m), ref)
        for i in (1, 2, 5):   # texto/valor do base -> None
            with self.subTest(nulo=CAMPOS[i]):
                m = list(f); m[i] = None
                self.assertNotEqual(cod.hash_fonte(m), ref)
        m = list(f); m[3] = ''   # processo: None (base) -> ''
        self.assertNotEqual(cod.hash_fonte(m), ref)

    def test_fronteira_entre_campos_nao_e_ambigua(self):
        f = list(fonte(ato_base())); f[1], f[2] = 'ab', ''
        g = list(f); g[1], g[2] = 'a', 'b'
        self.assertNotEqual(cod.hash_fonte(f), cod.hash_fonte(g))

    def test_sem_normalizacao_unicode_nem_espacos(self):
        f = list(fonte(ato_base())); g = list(f)
        f[4], g[4] = 'caf\u00e9', 'cafe\u0301'
        self.assertNotEqual(cod.hash_fonte(f), cod.hash_fonte(g))
        g[4] = 'caf\u00e9 '
        self.assertNotEqual(cod.hash_fonte(f), cod.hash_fonte(g))

    def test_deterministico_e_hex_de_64(self):
        f = fonte(ato_base())
        self.assertEqual(cod.hash_fonte(f), cod.hash_fonte(list(f)))
        self.assertRegex(cod.hash_fonte(f), r'^[0-9a-f]{64}$')

    def test_tipos_nao_selaveis_falham_fechado(self):
        f = list(fonte(ato_base()))
        for ruim in (datetime(2025, 1, 1), 1, b'x', 1.5, True):
            with self.subTest(tipo=type(ruim).__name__):
                m = list(f); m[0] = ruim
                with self.assertRaises(TypeError):
                    cod.hash_fonte(m)
        m = list(f); m[4] = 'a\ud800b'
        with self.assertRaises(UnicodeError):
            cod.hash_fonte(m)
        with self.assertRaises(ValueError):
            cod.hash_fonte(f[:5])

    def test_selar_nao_derruba_a_carga_com_tipo_nao_selavel(self):
        cur = mock.Mock()
        self.assertFalse(cod._selar(cur, 'a1', (datetime(2025, 1, 1),) + fonte(ato_base())[1:]))
        cur.execute.assert_not_called()


class GravacaoDoSeloTest(TestCase):
    def test_sela_na_mesma_transacao_dos_derivados(self):
        con = ConexaoSelo({'a1': ato_base()})
        r = processar(con)
        self.assertEqual(con.selos, {'a1': (cod.VERSAO_SELO, cod.hash_fonte(fonte(ato_base())))})
        self.assertEqual((r['selos_gravados'], r['selos_nao_gravados']), (1, 0))
        self.assertEqual((con.commits, con.rollbacks), (1, 0))
        ordem = [s for s, _ in con.sql]
        selos = [i for i, s in enumerate(ordem) if s.startswith('INSERT INTO contratacao_selo')]
        derivados = [i for i, s in enumerate(ordem) if s.startswith('INSERT INTO contratacao_') and i not in selos]
        self.assertEqual(len(selos), 1)
        self.assertTrue(derivados and max(derivados) < selos[0])   # selo depois dos derivados, antes do commit único
        self.assertEqual(con.selos_pendentes, {})

    def test_rollback_descarta_derivados_e_selos(self):
        con = ConexaoSelo({'a1': ato_base(), 'a2': ato_base(TEXTO.replace('1/2025', '5/2025'))}, falhar_no_insert_do_ato='a2')
        with self.assertRaises(RuntimeError):
            processar(con)
        self.assertEqual((con.commits, con.rollbacks), (0, 1))
        self.assertEqual(con.selos, {})
        self.assertEqual(con.selos_pendentes, {})
        self.assertEqual(con.estado(), {t: [] for t in base.TABELAS})

    def test_padrao_nao_sela_e_nao_acrescenta_chaves(self):
        con = ConexaoSelo({'a1': ato_base()})
        r = processar(con, selar=False)
        self.assertFalse([s for s, _ in con.sql if 'contratacao_selo' in s])
        self.assertNotIn('selos_gravados', r)
        self.assertEqual(con.selos, {})

    def test_dry_run_nao_sela_nao_trava_nao_commita(self):
        con = ConexaoSelo({'a1': ato_base()})
        r = processar(con, escrever=False)
        self.assertEqual(con.nao_leituras(), [])
        self.assertEqual(con.travas_de_fonte(), [])
        self.assertEqual((con.commits, con.rollbacks, r['selos_gravados']), (0, 0, 0))
        self.assertEqual(con.selos, {})

    def test_so_empresas_com_selar_e_recusado_antes_de_qualquer_sql(self):
        con = ConexaoSelo({'a1': ato_base()})
        with self.assertRaises(ValueError):
            processar(con, so_empresas=True)
        self.assertEqual(con.sql, [])

    def test_retencao_nao_sela_e_preserva_selo_anterior(self):
        antigo = (cod.VERSAO_SELO, 'a' * 64)
        casos = {
            'fonte_alterada': dict(atos={'a1': ato_base()}, kw=dict(apos_leitura_inicial=altera('a1', 'texto', 'texto corrigido'))),
            'ato_removido': dict(atos={'a1': ato_base()}, kw=dict(apos_leitura_inicial=lambda c: c.atos.pop('a1'))),
            'retificacao': dict(atos={'a1': ato_base('RETIFICAÇÃO. ONDE SE LÊ: Contrato nº 1/2025. LEIA-SE: Contrato nº 2/2025. INSTRUMENTO: Contrato nº 2/2025.')}, kw={}),
            'conflito_de_derivado': dict(atos={'a1': ato_base()}, kw=dict(derivados={'contratacao_instrumento': [
                {'ato_id': 'a1', 'ordem': 1, 'tipo': 'contrato', 'instrumento': 'Contrato nº 9/2030'}]})),
        }
        for nome, c in casos.items():
            with self.subTest(caso=nome):
                con = ConexaoSelo(c['atos'], selos={'a1': antigo}, **c['kw'])
                r = processar(con)
                self.assertEqual(r['selos_gravados'], 0)
                self.assertEqual(con.selos, {'a1': antigo})   # nem criou, nem trocou
                self.assertFalse([s for s, _ in con.sql if s.startswith('INSERT INTO contratacao_selo')])
                self.assertGreaterEqual(r['atos_fonte_alterada_retidos'] + r['atos_retidos'] + r['retificacoes_retidas'], 1)

    def test_retencao_sem_selo_previo_continua_sem_selo(self):
        con = ConexaoSelo({'a1': ato_base()}, apos_leitura_inicial=altera('a1', 'processo', 'SEI-070002/000001/2025'))
        processar(con)
        self.assertEqual(con.selos, {})

    def test_so_o_ato_retido_fica_sem_selo(self):
        con = ConexaoSelo({'a1': ato_base(), 'a2': ato_base(TEXTO.replace('1/2025', '5/2025'))},
                          apos_leitura_inicial=altera('a2', 'texto', 'texto corrigido'))
        processar(con)
        self.assertEqual(sorted(con.selos), ['a1'])

    def test_resela_ao_recomputar_sobre_selo_defasado(self):
        con = ConexaoSelo({'a1': ato_base()}, selos={'a1': (cod.VERSAO_SELO, 'b' * 64)})   # selo de uma fonte antiga
        processar(con)   # sem derivados prévios: recomputa tudo (ON DUPLICATE KEY UPDATE troca o selo)
        self.assertEqual(con.selos['a1'], (cod.VERSAO_SELO, cod.hash_fonte(fonte(con.atos['a1']))))


class VerificadorTest(TestCase):
    def verificar(self, con, desde=JANELA[0], ate=JANELA[1], **kw):
        return cod.verificar_selos(con, desde, ate, **kw)

    def selado(self, **kw):
        con = ConexaoSelo({'a1': ato_base()}, **kw)
        processar(con)
        con.sql.clear()
        return con

    def test_valido_e_somente_leitura(self):
        con = self.selado()
        antes = (dict(con.selos), con.estado())
        r = self.verificar(con)
        self.assertEqual((r['verificados'], r['valido'], r['defasado'], r['desconhecido'], r['truncado']), (1, 1, 0, 0, False))
        self.assertEqual(r['motivos'], {'confere': 1})
        self.assertEqual(con.nao_leituras(), [])
        self.assertFalse([s for s, _ in con.sql if 'FOR UPDATE' in s])
        self.assertEqual((con.commits, con.rollbacks), (1, 0))   # só o commit da carga que montou o cenário
        self.assertEqual((dict(con.selos), con.estado()), antes)

    def test_legado_sem_selo_e_desconhecido_e_nao_ganha_selo(self):
        con = ConexaoSelo({'leg': ato_base()}, derivados={'contratacao_instrumento': [{'ato_id': 'leg', 'ordem': 1}]})
        r = self.verificar(con)
        self.assertEqual((r['desconhecido'], r['valido'], r['defasado']), (1, 0, 0))
        self.assertEqual(r['motivos'], {'sem_selo': 1})
        self.assertEqual(con.selos, {})
        self.assertEqual(con.nao_leituras(), [])

    def test_ato_sem_derivados_e_sem_selo_nao_entra(self):
        r = self.verificar(ConexaoSelo({'x': ato_base()}))
        self.assertEqual(r['verificados'], 0)

    def test_cada_campo_mudado_depois_do_selo_e_defasado(self):
        novos = {'data_pub': date(2025, 1, 2), 'cabecalho': None, 'rotulo': 'x', 'processo': '',
                 'texto': TEXTO + '.', 'entidade_sistema': None}
        for campo, valor in novos.items():
            with self.subTest(campo=campo):
                con = self.selado()
                con.atos['a1'][campo] = valor
                r = self.verificar(con)
                self.assertEqual((r['defasado'], r['valido'], r['desconhecido']), (1, 0, 0))
                self.assertEqual(r['motivos'], {'fonte_mudou': 1})

    def test_nulo_para_vazio_e_defasado(self):
        con = ConexaoSelo({'a1': {**ato_base(), 'processo': None}})
        processar(con)
        con.atos['a1']['processo'] = ''
        self.assertEqual(self.verificar(con)['defasado'], 1)

    def test_versao_desconhecida_e_selo_malformado_sao_desconhecidos(self):
        h = cod.hash_fonte(fonte(ato_base()))
        for nome, selo, motivo in (('versao', (cod.VERSAO_SELO + 1, h), 'versao_desconhecida'),
                                   ('curto', (cod.VERSAO_SELO, h[:-1]), 'selo_malformado'),
                                   ('maiuscula', (cod.VERSAO_SELO, 'A' * 64), 'selo_malformado'),
                                   ('nulo', (cod.VERSAO_SELO, None), 'selo_malformado')):
            with self.subTest(selo=nome):
                con = ConexaoSelo({'a1': ato_base()}, selos={'a1': selo})
                r = self.verificar(con)
                self.assertEqual((r['desconhecido'], r['valido'], r['defasado']), (1, 0, 0))
                self.assertEqual(r['motivos'], {motivo: 1})

    def test_hash_em_bytes_e_aceito_como_ascii(self):
        h = cod.hash_fonte(fonte(ato_base()))
        con = ConexaoSelo({'a1': ato_base()}, selos={'a1': (cod.VERSAO_SELO, h.encode('ascii'))})
        self.assertEqual(self.verificar(con)['valido'], 1)

    def test_fonte_nao_canonizavel_e_desconhecida(self):
        con = ConexaoSelo({'a1': {**ato_base(), 'data_pub': date(2025, 1, 1)}}, selos={'a1': (cod.VERSAO_SELO, 'a' * 64)})
        con.atos['a1']['entidade_sistema'] = 1   # tipo que o selo não aceita
        r = self.verificar(con)
        self.assertEqual((r['desconhecido'], r['motivos']), (1, {'fonte_nao_canonizavel': 1}))

    def test_corpo_ausente(self):
        com = ConexaoSelo({'a1': ato_base()}, selos={'a1': (cod.VERSAO_SELO, 'a' * 64)}, sem_corpo={'a1'})
        self.assertEqual(self.verificar(com)['motivos'], {'fonte_ausente': 1})
        self.assertEqual(self.verificar(com)['defasado'], 1)
        sem = ConexaoSelo({'a1': ato_base()}, derivados={'contratacao_empresa': [{'ato_id': 'a1'}]}, sem_corpo={'a1'})
        r = self.verificar(sem)
        self.assertEqual((r['desconhecido'], r['defasado'], r['motivos']), (1, 0, {'sem_selo': 1}))

    def test_janela_filtra_por_data_publicacao(self):
        h = cod.hash_fonte(fonte(ato_base()))
        fora = {**ato_base(), 'data_pub': date(2024, 12, 31)}
        con = ConexaoSelo({'a1': ato_base(), 'fora': fora}, selos={'a1': (cod.VERSAO_SELO, h), 'fora': (cod.VERSAO_SELO, h)})
        self.assertEqual(self.verificar(con)['verificados'], 1)
        r = self.verificar(con, date(2025, 1, 1), date(2025, 1, 1))   # limite inclusivo
        self.assertEqual(r['verificados'], 1)

    def test_janela_limites(self):
        con = ConexaoSelo({})
        ini = date(2025, 1, 1)
        self.verificar(con, ini, date(2026, 1, 2))                       # 366 dias: aceito
        con.sql.clear()
        for desde, ate in ((ini, date(2026, 1, 3)),                     # 367 dias
                           (date(1900, 1, 1), date.max),               # sem janela
                           (date(2025, 2, 1), ini),                    # invertida
                           (datetime(2025, 1, 1), ini), (ini, None), ('2025-01-01', '2025-01-02')):
            with self.subTest(janela=(desde, ate)):
                with self.assertRaises(ValueError):
                    self.verificar(con, desde, ate)
        self.assertEqual(con.sql, [])   # recusa antes de qualquer SQL

    def test_limite_de_atos_e_truncamento(self):
        h = cod.hash_fonte(fonte(ato_base()))
        atos = {'a%d' % i: ato_base() for i in range(5)}
        con = ConexaoSelo(atos, selos={k: (cod.VERSAO_SELO, h) for k in atos})
        for ruim in (0, -1, cod.LIMITE_VERIFICACAO + 1, True, 1.5, None):
            with self.subTest(limite=ruim):
                with self.assertRaises(ValueError):
                    self.verificar(con, limite=ruim)
        self.verificar(con, limite=cod.LIMITE_VERIFICACAO)
        for lote in (2, 5, 200):   # a paginação por chave não pode perder nem repetir ato
            with mock.patch.object(cod, 'LOTE_VERIFICACAO', lote):
                exato = self.verificar(con, limite=5)
                self.assertEqual((exato['verificados'], exato['valido'], exato['truncado']), (5, 5, False))
                corte = self.verificar(con, limite=4)
                self.assertEqual((corte['verificados'], corte['valido'], corte['truncado']), (4, 4, True))
                um = self.verificar(con, limite=1)
                self.assertEqual((um['verificados'], um['truncado']), (1, True))

    def test_resultado_nao_expoe_atos(self):
        r = self.verificar(self.selado())
        self.assertEqual(set(r), {'verificados', 'valido', 'defasado', 'desconhecido', 'truncado', 'motivos'})


class C8FonteMudadaAposCommitTest(TestCase):
    """C8 (offline): selado e commitado; a fonte muda depois. Selo existe, mas já não vale."""

    def test_c8(self):
        legado = {**ato_base(TEXTO.replace('1/2025', '7/2025')), 'data_pub': date(2025, 6, 1)}
        con = ConexaoSelo({'a1': ato_base(), 'leg': legado},
                          derivados={'contratacao_instrumento': [{'ato_id': 'leg', 'ordem': 1}]})
        # 1) a carga sela só o que recomputou (janela de janeiro); o legado fica de fora
        cod.processar(con, date(2025, 1, 1), True, date(2025, 1, 31), selar=True)
        self.assertEqual(sorted(con.selos), ['a1'])
        v = cod.verificar_selos(con, *JANELA)
        self.assertEqual((v['valido'], v['defasado'], v['desconhecido']), (1, 0, 1))
        # 2) a fonte muda depois do commit (outro escritor): os derivados e o selo ficam como estavam
        derivados = con.estado()
        con.atos['a1']['texto'] = TEXTO.replace('1/2025', '2/2025')
        self.assertIn('a1', con.selos)   # um LEFT JOIN "tem selo" ainda diria que está tudo bem...
        v = cod.verificar_selos(con, *JANELA)
        self.assertEqual((v['valido'], v['defasado'], v['desconhecido']), (0, 1, 1))   # ...o verificador não
        self.assertEqual(v['motivos'], {'fonte_mudou': 1, 'sem_selo': 1})
        self.assertEqual(con.estado(), derivados)   # verificar não corrige nada
        self.assertEqual(sorted(con.selos), ['a1'])  # nem sela legado
        # 3) dry-run não resela; reprocesso que muda a identidade do instrumento é RETIDO e não sela:
        #    continua defasado (nunca vira válido em silêncio)
        cod.processar(con, date(2025, 1, 1), False, date(2025, 1, 31), selar=True)
        self.assertEqual(cod.verificar_selos(con, *JANELA)['defasado'], 1)
        r = cod.processar(con, date(2025, 1, 1), True, date(2025, 1, 31), selar=True)
        self.assertEqual((r['atos_retidos'], r['selos_gravados']), (1, 0))
        self.assertEqual(cod.verificar_selos(con, *JANELA)['defasado'], 1)
        self.assertEqual(con.estado(), derivados)
        # 4) revisão humana (simulada: derivados antigos descartados) e recarga explícita resela e volta a conferir
        con.derivados = {t: [l for l in ls if l['ato_id'] != 'a1'] for t, ls in con.derivados.items()}
        r = cod.processar(con, date(2025, 1, 1), True, date(2025, 1, 31), selar=True)
        self.assertEqual(r['selos_gravados'], 1)
        v = cod.verificar_selos(con, *JANELA)
        self.assertEqual((v['valido'], v['defasado'], v['desconhecido']), (1, 0, 1))


class MigracaoEClTest(TestCase):
    SQL = RAIZ / 'backend' / 'db' / '080-contratacao-selo.sql'

    def comandos(self, texto):
        return [c.strip() for c in re.sub(r'(?m)^\s*--.*$', '', texto).split(';') if c.strip()]

    def test_aditiva_idempotente_e_nao_altera_tabela_existente(self):
        cmds = self.comandos(self.SQL.read_text(encoding='utf-8'))
        self.assertEqual(len(cmds), 1)
        self.assertTrue(cmds[0].startswith('CREATE TABLE IF NOT EXISTS contratacao_selo ('))
        sem_fk = cmds[0].replace('ON DELETE CASCADE', '')   # a única ocorrência permitida de DELETE
        self.assertIsNone(re.search(r'\b(ALTER|DROP|DELETE|UPDATE|INSERT|TRUNCATE|RENAME|TRIGGER|REPLACE)\b', sem_fk, re.I))
        self.assertEqual(re.findall(r'REFERENCES\s+(\w+)\s*\(', cmds[0]), ['atos'])
        self.assertIn('hash_fonte CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL', cmds[0])

    def test_instalar_sql_traz_o_mesmo_comando(self):
        mig = self.comandos(self.SQL.read_text(encoding='utf-8'))[0]
        inst = (RAIZ / 'backend' / 'db' / 'instalar.sql').read_text(encoding='utf-8')
        self.assertIn(mig, [c for c in self.comandos(inst)])

    def test_selo_nao_e_chamado_pelos_caminhos_padrao(self):
        # o cron chama `--carregar` sem `--selar`: sem a migração aplicada, nada muda
        self.assertIs(cod.processar.__defaults__[-1], False)


class LinhaDeComandoTest(TestCase):
    def roda(self, *argv):
        with mock.patch.object(sys, 'argv', ['doerj_contratacoes.py', *argv]), \
                mock.patch.object(cod, 'ligar', side_effect=AssertionError('abriu conexão')):
            with self.assertRaises(SystemExit) as e:
                cod.main()
        return e.exception.code

    def test_recusas_antes_de_abrir_conexao(self):
        self.assertEqual(self.roda('--verificar-selos'), 2)                                   # sem janela
        self.assertEqual(self.roda('--verificar-selos', '--desde', '2025-01-01', '--ate', '2026-06-01'), 2)
        self.assertEqual(self.roda('--verificar-selos', '--carregar', '--desde', '2025-01-01', '--ate', '2025-01-31'), 2)
        self.assertEqual(self.roda('--selar'), 2)                                              # selar sem --carregar
        self.assertEqual(self.roda('--verificar-selos', '--desde', '2025-01-01', '--ate', '2025-01-31', '--limite', '0'), 2)
