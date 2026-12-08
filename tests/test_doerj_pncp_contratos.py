"""Coletor de contratos do PNCP com HTTP falso e SQLite no lugar do MySQL."""
import json
from datetime import date
from unittest import TestCase

import tools.doerj_pncp_contratos as m
from tests.test_doerj_pncp import Lite


def contrato(n, **extra):
    c = {'numeroControlePNCP': f'42498600000171-2-{n:06d}/2026', 'numeroControlePncpCompra': '42498600000171-1-000001/2026',
         'tipoContrato': {'id': 1, 'nome': 'Contrato (termo inicial)'}, 'processo': 'SEI-080001/022252-F/2023',
         'unidadeOrgao': {'codigoUnidade': '296100', 'nomeUnidade': 'FUNDO ESTADUAL DE SAÚDE'}, 'niFornecedor': '21681325000157',
         'tipoPessoa': 'PJ', 'nomeRazaoSocialFornecedor': 'EMPRESA LTDA', 'objetoContrato': 'papel', 'valorInicial': 10.5,
         'dataAssinatura': '2026-10-16', 'dataPublicacaoPncp': '2026-11-03T07:06:27', 'dataVigenciaInicio': '2026-11-03',
         'dataVigenciaFim': '2027-11-03', 'numeroRetificacao': 0}
    c.update(extra)
    return c


def pagina(itens, total_pag, total_reg):
    return 200, json.dumps({'data': itens, 'totalPaginas': total_pag, 'totalRegistros': total_reg}).encode()


class Falso:
    def __init__(self, respostas):
        self.respostas, self.pedidos = respostas, []

    def __call__(self, url):
        pag = url.split('pagina=')[1].split('&')[0]
        self.pedidos.append(pag)
        r = self.respostas[pag]
        return r.pop(0) if isinstance(r, list) else r


class ContratosTest(TestCase):
    def setUp(self):
        self.dorme = []

    def dormir(self, s):
        self.dorme.append(s)

    def lite(self):
        db = Lite()
        db.c.execute('CREATE TABLE pncp_contrato (numero_controle TEXT PRIMARY KEY, compra_controle, tipo, processo, processo_digitos, '
                     'unidade_codigo, unidade_nome, fornecedor_ni, fornecedor_nome, objeto, valor_inicial, assinatura, publicacao, '
                     'vigencia_inicio, vigencia_fim, retificacao, coletado)')
        return db

    def test_paginacao_com_pausa_entre_paginas(self):
        f = Falso({'1': pagina([contrato(1), contrato(2)], 2, 3), '2': pagina([contrato(3)], 2, 3)})
        self.assertEqual(len(m.coletar(date(2026, 11, 1), date(2026, 11, 30), f, self.dormir)), 3)
        self.assertEqual((f.pedidos, self.dorme), (['1', '2'], [4]))

    def test_429_e_500_esperam_e_repetem(self):
        f = Falso({'1': [(429, b''), (500, b''), pagina([contrato(1)], 1, 1)]})
        self.assertEqual(len(m.coletar(date(2026, 11, 1), date(2026, 11, 30), f, self.dormir)), 1)
        self.assertEqual(self.dorme, [60, 30])
        sempre = Falso({'1': (500, b'')})
        with self.assertRaises(m.Falha):
            m.coletar(date(2026, 11, 1), date(2026, 11, 30), sempre, self.dormir)
        self.assertEqual(len(sempre.pedidos), 4)

    def test_200_que_nao_e_sucesso(self):
        for corpo in (b'', b'<html>x</html>', b'{"data": 1, "totalPaginas": 1}', b'{"data": []}', b'[]'):
            with self.assertRaises(m.Falha, msg=corpo):
                m.coletar(date(2026, 11, 1), date(2026, 11, 30), Falso({'1': (200, corpo)}), self.dormir)
        with self.assertRaises(m.Falha):   # promete 5, entrega 1
            m.coletar(date(2026, 11, 1), date(2026, 11, 30), Falso({'1': pagina([contrato(1)], 1, 5)}), self.dormir)
        with self.assertRaises(m.Falha):   # formato mudou
            m.coletar(date(2026, 11, 1), date(2026, 11, 30), Falso({'1': pagina([{'x': 1}], 1, 1)}), self.dormir)

    def test_mes_que_falha_nao_grava_nem_apaga(self):
        db = self.lite()
        db.c.execute("INSERT INTO pncp_contrato (numero_controle, processo_digitos) VALUES ('antigo', '1')")
        f = Falso({'1': [(200, b'nao e json'), pagina([contrato(7)], 1, 1)]})
        r = m.carregar(db, [(date(2026, 10, 1), date(2026, 10, 31)), (date(2026, 11, 1), date(2026, 11, 30))], f, self.dormir)
        self.assertEqual((list(r['falhas']), r['gravadas']), (['2026-10'], {'2026-11': 1}))
        self.assertEqual(db.c.execute('SELECT COUNT(*) FROM pncp_contrato').fetchone()[0], 2)
        self.assertEqual(db.c.execute("SELECT linhas FROM siga_extracao WHERE arquivo='PNCP_CONTRATOS'").fetchone()[0], 2)

    def test_upsert_nao_duplica(self):
        db = self.lite()
        m.gravar(db, [contrato(1), contrato(2)])
        m.gravar(db, [contrato(1, numeroRetificacao=1)])
        self.assertEqual(db.c.execute('SELECT COUNT(*) FROM pncp_contrato').fetchone()[0], 2)
        self.assertEqual(db.c.execute("SELECT retificacao FROM pncp_contrato WHERE numero_controle LIKE '%-000001/%'").fetchone()[0], 1)

    def test_registro_campos_e_pessoa_fisica_sem_cpf_nem_nome(self):
        r = m.registro(contrato(1), 'x')
        self.assertEqual((r[4], r[7], r[8], r[11], r[12]), ('0800010222522023', '21681325000157', 'EMPRESA LTDA', '2026-10-16', '2026-11-03 07:06:27'))
        self.assertEqual(len(r), 17)
        for extra in ({'niFornecedor': '12345678901', 'tipoPessoa': 'PF'}, {'niFornecedor': '123.456.789-01'}, {'tipoPessoa': 'PF'}):
            pf = m.registro(contrato(2, nomeRazaoSocialFornecedor='JOSE DA SILVA', **extra), 'x')
            self.assertEqual((pf[7], pf[8]), (None, None))
            self.assertNotIn('JOSE', repr(pf))
            self.assertNotIn('12345678901', repr(pf))
        self.assertIsNone(m.registro({'processo': 'x'}, 'x'))
