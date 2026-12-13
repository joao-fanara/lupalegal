"""Coletor do PNCP com HTTP falso (sem rede) e um SQLite no lugar do MySQL (REPLACE INTO é igual nos dois)."""
import json
import sqlite3
from datetime import date
from unittest import TestCase

import tools.doerj_pncp as pncp


def compra(n, processo='SEI-260001/000123/2026', **extra):
    c = {'numeroControlePNCP': f'42498600000171-1-{n:06d}/2026', 'anoCompra': 2026, 'sequencialCompra': n, 'modalidadeId': 6,
         'modalidadeNome': 'Pregão - Eletrônico', 'processo': processo, 'objetoCompra': 'papel', 'unidadeOrgao': {'nomeUnidade': 'SECTI'},
         'dataPublicacaoPncp': '2026-03-02T10:00:00', 'dataAberturaProposta': '2026-03-03T09:00:00',
         'dataEncerramentoProposta': '2026-03-10T09:00:00', 'valorTotalEstimado': 100.5, 'valorTotalHomologado': None,
         'situacaoCompraNome': 'Divulgada no PNCP', 'srp': False}
    c.update(extra)
    return c


def pagina(itens, total_pag, total_reg):
    return 200, json.dumps({'data': itens, 'totalPaginas': total_pag, 'totalRegistros': total_reg}).encode()


class Falso:
    """Responde por modalidade e página; guarda a ordem dos pedidos."""
    def __init__(self, respostas):
        self.respostas, self.pedidos = respostas, []

    def __call__(self, url):
        mod = url.split('codigoModalidadeContratacao=')[1].split('&')[0]
        pag = url.split('pagina=')[1].split('&')[0]
        self.pedidos.append((mod, pag))
        r = self.respostas[(mod, pag)]
        return r.pop(0) if isinstance(r, list) else r


class Lite:
    """Conexão que fala pymysql por cima do sqlite3 (%s vira ?)."""
    def __init__(self):
        self.c = sqlite3.connect(':memory:')
        self.c.execute('CREATE TABLE pncp_compra (numero_controle TEXT PRIMARY KEY, ano, sequencial, modalidade, modalidade_nome, processo, '
                       'processo_digitos, objeto, unidade, publicacao, abertura, encerramento, valor_estimado, valor_homologado, situacao, srp, coletado, natureza_itens, natureza_coletada)')
        self.c.execute('CREATE TABLE siga_extracao (arquivo TEXT PRIMARY KEY, data_extracao, linhas, carregado_em)')

    def cursor(self):
        return self

    def __enter__(self):
        self.cur = self.c.cursor()
        return self

    def __exit__(self, *a):
        return False

    def execute(self, sql, p=()):
        self.cur.execute(sql.replace('%s', '?'), p)

    def executemany(self, sql, p):
        self.cur.executemany(sql.replace('%s', '?'), p)

    def fetchone(self):
        return self.cur.fetchone()

    def fetchall(self):
        return self.cur.fetchall()

    def commit(self):
        self.c.commit()

    def rollback(self):
        self.c.rollback()


class PncpTest(TestCase):
    def setUp(self):
        self.dorme = []

    def dormir(self, s):
        self.dorme.append(s)

    def test_paginacao_das_duas_modalidades_com_pausa(self):
        falso = Falso({('6', '1'): pagina([compra(1), compra(2)], 2, 3), ('6', '2'): pagina([compra(3)], 2, 3),
                       ('4', '1'): pagina([compra(4, modalidadeId=4)], 1, 1)})
        r = pncp.coletar(date(2026, 3, 1), date(2026, 3, 31), falso, self.dormir)
        self.assertEqual(len(r), 4)
        self.assertEqual(falso.pedidos, [('6', '1'), ('6', '2'), ('4', '1')])
        self.assertEqual(self.dorme, [4, 4])   # pausa entre pedidos, não antes do primeiro

    def test_429_espera_e_tenta_de_novo_ate_tres_vezes(self):
        falso = Falso({('6', '1'): [(429, b''), (429, b''), pagina([compra(1)], 1, 1)], ('4', '1'): pagina([], 0, 0)})
        self.assertEqual(len(pncp.coletar(date(2026, 3, 1), date(2026, 3, 31), falso, self.dormir)), 1)
        self.assertEqual(self.dorme[:2], [60, 60])
        sempre = Falso({('6', '1'): (429, b'')})
        with self.assertRaises(pncp.Falha):
            pncp.coletar(date(2026, 3, 1), date(2026, 3, 31), sempre, self.dormir)
        self.assertEqual(len(sempre.pedidos), 4)   # 1 + 3 novas tentativas

    def test_200_que_nao_e_sucesso(self):
        for corpo in (b'', b'<html>erro</html>', b'{"data": 1, "totalPaginas": 1}', b'{"data": []}', b'[]'):
            with self.assertRaises(pncp.Falha, msg=corpo):
                pncp.coletar(date(2026, 3, 1), date(2026, 3, 31), Falso({('6', '1'): (200, corpo)}), self.dormir)
        # promete 5 e entrega 1: truncado
        with self.assertRaises(pncp.Falha):
            pncp.coletar(date(2026, 3, 1), date(2026, 3, 31), Falso({('6', '1'): pagina([compra(1)], 1, 5), ('4', '1'): pagina([], 0, 0)}), self.dormir)
        # cabeçalho mudou: nenhuma compra com a chave
        with self.assertRaises(pncp.Falha):
            pncp.coletar(date(2026, 3, 1), date(2026, 3, 31), Falso({('6', '1'): pagina([{'x': 1}], 1, 1), ('4', '1'): pagina([], 0, 0)}), self.dormir)

    def test_json_invalido_nao_grava_e_o_mes_seguinte_segue(self):
        db = Lite()
        db.c.execute("INSERT INTO pncp_compra (numero_controle, processo_digitos) VALUES ('antigo', '1')")
        falso = Falso({('6', '1'): [(200, b'nao e json'), pagina([compra(7)], 1, 1)], ('4', '1'): pagina([], 0, 0)})
        r = pncp.carregar(db, [(date(2026, 2, 1), date(2026, 2, 28)), (date(2026, 3, 1), date(2026, 3, 31))], falso, self.dormir)
        self.assertEqual(list(r['falhas']), ['2026-02'])
        self.assertEqual(r['gravadas'], {'2026-03': 1})
        self.assertEqual(db.c.execute('SELECT COUNT(*) FROM pncp_compra').fetchone()[0], 2)   # o antigo continua
        self.assertEqual(db.c.execute("SELECT linhas FROM siga_extracao WHERE arquivo='PNCP'").fetchone()[0], 2)

    def test_upsert_nao_duplica_e_atualiza(self):
        db = Lite()
        pncp.gravar(db, [compra(1), compra(2)])
        pncp.gravar(db, [compra(1, situacaoCompraNome='Homologada', valorTotalHomologado=90.0)])
        self.assertEqual(db.c.execute('SELECT COUNT(*) FROM pncp_compra').fetchone()[0], 2)
        self.assertEqual(db.c.execute("SELECT situacao, valor_homologado FROM pncp_compra WHERE sequencial = 1").fetchone(), ('Homologada', 90.0))

    def test_registro_processo_digitos_e_datas(self):
        r = pncp.registro(compra(1, processo='SEI-260001/000123/2026', dataAberturaProposta=None), 'x')
        self.assertEqual(r[6], '2600010001232026')
        self.assertEqual((r[9], r[10], r[11]), ('2026-03-02 10:00:00', None, '2026-03-10 09:00:00'))
        self.assertIsNone(pncp.registro({'processo': 'x'}, 'x'))
        self.assertEqual(len(pncp.registro(compra(1), 'x')), 17)

    def test_meses(self):
        self.assertEqual(pncp.meses('2025-12', '2026-02'), [(date(2025, 12, 1), date(2025, 12, 31)), (date(2026, 1, 1), date(2026, 1, 31)),
                                                          (date(2026, 2, 1), date(2026, 2, 28))])
        self.assertEqual(pncp.dois_ultimos(date(2026, 1, 15)), ('2025-12', '2026-01'))
        self.assertEqual(pncp.dois_ultimos(date(2026, 11, 26)), ('2026-10', '2026-11'))


class ReconexaoTest(TestCase):
    def test_gravar_reconecta_antes(self):
        """A carga inicial de 26/11/2026 perdeu a conexão parada durante as pausas do PNCP."""
        import tools.doerj_pncp as m

        class Cur:
            def __enter__(self): return self
            def __exit__(self, *a): return False
            def executemany(self, *a): pass
            def execute(self, *a): pass
            def fetchone(self): return (0,)
            def fetchall(self): return []

        class Con:
            pingou = False
            def ping(self, reconnect=False): Con.pingou = reconnect
            def cursor(self): return Cur()
            def commit(self): pass
            def rollback(self): pass

        m.gravar(Con(), [])
        self.assertTrue(Con.pingou)


def linha_compra(n, pub, enc, situacao='Divulgada no PNCP', abertura=None, natureza=None):
    return (f'42498600000171-1-{n:06d}/2026', pub, abertura, enc, situacao, natureza)


def itens(*letras):
    return 200, json.dumps([{'materialOuServico': x} for x in letras]).encode()


class ItensTest(TestCase):
    def prepara(self, compras):
        con = Lite()
        con.c.executemany("INSERT INTO pncp_compra (numero_controle, publicacao, abertura, encerramento, situacao, natureza_itens, natureza_coletada) "
                          "VALUES (?,?,?,?,?,?,CASE WHEN ? IS NULL THEN NULL ELSE '2026-12-01 00:00:00' END)",
                          [(c[0], c[1], c[2], c[3], c[4], c[5], c[5]) for c in compras])
        self.pedidos, self.dorme = [], []
        return con

    def get_de(self, respostas):
        def get(url):
            self.pedidos.append(url)
            r = respostas.get(url.split('/compras/')[1].split('/')[1], itens('M'))
            return r() if callable(r) else r
        return get

    def natureza(self, con):
        return dict(con.c.execute('SELECT numero_controle, natureza_itens FROM pncp_compra').fetchall())

    def test_dias_uteis_e_feriados_como_no_php(self):
        d = date
        self.assertEqual(pncp.dias_uteis(d(2026, 3, 6), d(2026, 3, 9)), 1)          # sexta a segunda
        self.assertEqual(pncp.dias_uteis(d(2026, 3, 6), d(2026, 3, 14)), 5)
        self.assertEqual(pncp.dias_uteis(d(2026, 3, 6), d(2026, 3, 6)), 0)
        self.assertEqual(pncp.dias_uteis(d(2026, 4, 20), d(2026, 4, 22)), 1)        # Tiradentes
        self.assertEqual(pncp.dias_uteis(d(2026, 4, 2), d(2026, 4, 6)), 1)          # Sexta-feira Santa 03/04
        self.assertEqual(pncp.dias_uteis(d(2026, 6, 3), d(2026, 6, 5)), 1)          # Corpus Christi 04/06
        self.assertEqual(pncp.dias_uteis(d(2023, 11, 17), d(2023, 11, 20)), 1)      # 20/11 só desde 2024
        self.assertEqual(pncp.dias_uteis(d(2024, 11, 18), d(2024, 11, 22)), 3)
        self.assertEqual(pncp.dias_uteis(d(2025, 4, 17), d(2025, 4, 21)), 0)        # Páscoa 2025: 18/04 e 21/04

    def test_dias_da_compra_divulgacao_e_situacao(self):
        f = pncp.dias_uteis_da_compra
        self.assertEqual(f('2026-05-04 10:00:00', '2026-05-05 09:00:00', '2026-05-14 09:00:00', 'Divulgada no PNCP'), 8)   # divulgação = publicação
        self.assertEqual(f('2026-05-06 10:00:00', '2026-05-04 09:00:00', '2026-05-14 09:00:00', 'x'), 8)                   # a mais antiga: abertura
        self.assertIsNone(f('2026-05-04 10:00:00', None, '2026-05-14 09:00:00', 'Cancelada'))
        self.assertIsNone(f('2026-05-04 10:00:00', None, '2026-05-14 09:00:00', 'Anulada'))
        self.assertIsNone(f('2026-05-11 10:00:00', None, '2026-05-06 09:00:00', 'x'))
        self.assertIsNone(f('2026-05-04 10:00:00', None, None, 'x'))

    def test_selecao_8_e_9_dias_uteis_so(self):
        con = self.prepara([linha_compra(7, '2026-05-04 10:00:00', '2026-05-13 09:00:00'),      # 7: fora
                            linha_compra(8, '2026-05-04 10:00:00', '2026-05-14 09:00:00'),      # 8
                            linha_compra(9, '2026-05-04 10:00:00', '2026-05-15 09:00:00'),      # 9
                            linha_compra(10, '2026-05-04 10:00:00', '2026-05-18 09:00:00'),     # 10: fora
                            linha_compra(11, '2026-05-04 10:00:00', '2026-05-14 09:00:00', 'Cancelada'),
                            linha_compra(12, '2026-05-04 10:00:00', '2026-05-14 09:00:00', natureza='M'),   # já coletada
                            linha_compra(13, '2026-05-29 10:00:00', '2026-06-11 09:00:00'),     # 29/05 a 11/06 com Corpus Christi (04/06): 8
                            linha_compra(14, '2026-05-01 10:00:00', '2026-05-13 09:00:00')])    # 01/05 é feriado e sexta: 4 a 13/05 = 8
        r = pncp.coletar_itens(con, self.get_de({}), self.dorme.append)
        self.assertEqual(sorted(u.split('/compras/2026/')[1].split('/')[0] for u in self.pedidos), ['13', '14', '8', '9'])
        self.assertEqual((r['candidatas'], r['gravadas'], r['faltam']), (4, 4, 0))

    def test_m_s_ms_e_pausa_de_4_segundos(self):
        con = self.prepara([linha_compra(8, '2026-05-04 10:00:00', '2026-05-14 09:00:00'), linha_compra(9, '2026-05-04 10:00:00', '2026-05-15 09:00:00'),
                            linha_compra(13, '2026-05-29 10:00:00', '2026-06-11 09:00:00')])
        pncp.coletar_itens(con, self.get_de({'8': itens('S', 'S'), '9': itens('M', 'S', 'M'), '13': itens('M')}), self.dorme.append)
        nat = self.natureza(con)
        self.assertEqual([nat['42498600000171-1-0000%02d/2026' % n] for n in (8, 9, 13)], ['S', 'MS', 'M'])
        self.assertEqual(self.dorme, [4, 4])
        self.assertTrue(all('/compras/2026/' in u and u.endswith('/itens?pagina=1&tamanhoPagina=500') and '/orgaos/42498600000171/' in u for u in self.pedidos))
        self.assertIn('/compras/2026/8/itens', self.pedidos[0] + self.pedidos[1] + self.pedidos[2])     # sequencial sem zeros

    def test_resposta_estranha_nao_grava_e_fica_para_depois(self):
        con = self.prepara([linha_compra(n, '2026-05-04 10:00:00', '2026-05-14 09:00:00') for n in (8, 9, 10, 11, 12)])
        ruins = {'8': (200, b'{"data": []}'), '9': (200, b'[]'), '10': (200, b'nao e json'), '11': (500, b''), '12': (200, b'[{"materialOuServico": "X"}]')}
        r = pncp.coletar_itens(con, self.get_de(ruins), self.dorme.append)
        self.assertEqual((r['gravadas'], r['puladas'], r['faltam']), (0, 5, 0))
        self.assertEqual(set(self.natureza(con).values()), {None})
        self.assertEqual(con.c.execute('SELECT COUNT(*) FROM pncp_compra WHERE natureza_coletada IS NOT NULL').fetchone()[0], 0)

    def test_429_para_a_execucao(self):
        con = self.prepara([linha_compra(n, '2026-05-04 10:00:00', '2026-05-14 09:00:00') for n in (8, 9, 10, 11)])
        r = pncp.coletar_itens(con, self.get_de({'10': (429, b'')}), self.dorme.append)
        self.assertEqual(len(self.pedidos), 2)          # fila do mesmo encerramento: 11, 10, 9, 8; o 429 vem no segundo pedido e nada mais é pedido
        self.assertEqual((r['parou'], r['gravadas'], r['faltam']), ('HTTP 429', 1, 3))

    def test_falha_de_rede_nao_derruba(self):
        con = self.prepara([linha_compra(8, '2026-05-04 10:00:00', '2026-05-14 09:00:00')])

        def get(url):
            raise pncp.Falha('rede: fora do ar')
        r = pncp.coletar_itens(con, get, self.dorme.append)
        self.assertEqual((r['parou'], r['gravadas']), ('rede: fora do ar', 0))

    def test_limite_de_pedidos(self):
        con = self.prepara([linha_compra(n, '2026-05-04 10:00:00', '2026-05-14 09:00:00') for n in range(100, 110)])
        r = pncp.coletar_itens(con, self.get_de({}), self.dorme.append, limite=3)
        self.assertEqual((len(self.pedidos), r['gravadas'], r['faltam']), (3, 3, 7))

    def test_recarga_do_mes_preserva_a_natureza(self):
        con = self.prepara([linha_compra(8, '2026-03-02 10:00:00', '2026-03-10 09:00:00', natureza='S')])
        pncp.gravar(con, [compra(8, dataPublicacaoPncp='2026-03-02T10:00:00', dataEncerramentoProposta='2026-03-10T09:00:00')])
        self.assertEqual(self.natureza(con)['42498600000171-1-000008/2026'], 'S')
