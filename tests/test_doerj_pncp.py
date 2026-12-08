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
                       'processo_digitos, objeto, unidade, publicacao, abertura, encerramento, valor_estimado, valor_homologado, situacao, srp, coletado)')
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

        class Con:
            pingou = False
            def ping(self, reconnect=False): Con.pingou = reconnect
            def cursor(self): return Cur()
            def commit(self): pass
            def rollback(self): pass

        m.gravar(Con(), [])
        self.assertTrue(Con.pingou)
