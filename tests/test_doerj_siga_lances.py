"""Coleta de propostas e lances do SIGA: parser nas páginas reais (fixtures), falhas, raiz por nome, retomada do jsonl e, num MySQL descartável, a gravação."""
import json
import os
import tempfile
from datetime import datetime
from pathlib import Path
from unittest import TestCase, skipUnless

from banco_teste import criar as criar_banco_teste
import tools.doerj_siga_lances as sl

FIX = Path(__file__).parent / 'fixtures' / 'siga_lances'


def pagina(n: int) -> str:
    return (FIX / f'{n}.html').read_text(encoding='utf-8')


def com_valores(*celulas: str) -> str:
    """Página mínima válida (tamanho e marcadores do layout) com as células dadas no meio."""
    corpo = ''.join(f'<td>{c}</td>' for c in celulas)
    return f'<html><body><td>Identificador:</td><td>PE/1</td><td>Status:</td><td>Homologado</td>{corpo}<!--{"x" * sl.MINIMO_BYTES}--></body></html>'


class ParserTest(TestCase):
    def test_propostas_e_lances_em_ordem_com_o_status(self):
        p = sl.parsear(pagina(6948))
        self.assertEqual(p['status'], 'Homologado')
        self.assertEqual([(l, v) for l, _, v in p['propostas']], [('1', '54599.56'), ('1', '54599.56')])
        self.assertTrue(p['propostas'][0][1].startswith('GUARAILHA'))
        self.assertEqual([v for _, _, v in p['lances']], ['54599.56', '54599.56', '54599.00', '54598.93'])   # as 2 primeiras repetem as propostas
        self.assertEqual(p['lances'][2][1], 'GUARAILHA DISTRIBUIDORA DE ALIMENTOS LTDA')

    def test_deu_lance_e_aparecer_mais_de_uma_vez_no_lote(self):
        p = sl.parsear(pagina(6948))
        vezes = {}
        for lote, forn, _ in p['lances']:
            vezes[(lote, forn)] = vezes.get((lote, forn), 0) + 1
        deram = {f for (_, f), n in vezes.items() if n > 1}
        self.assertEqual(deram, {'GUARAILHA DISTRIBUIDORA DE ALIMENTOS LTDA'})

    def test_item_negociacao_e_valor_com_milhar(self):
        p = sl.parsear(pagina(14835))
        self.assertEqual(len(p['propostas']), 6)
        self.assertEqual(p['propostas'][2], ('1', 'BIO RESEARCH DO BRASIL INSTRUMENTAÇÃO CIENTIFICA LTDA', '178983.00'))
        self.assertEqual(len(p['lances']), 10)   # 9 da rodada e 1 da negociação, que a página mostra no mesmo lote
        self.assertEqual(p['lances'][-1][2], '21000.00')
        self.assertFalse(any('PREGOEIRO' in f for _, f, _ in p['propostas'] + p['lances']))   # nome de pregoeiro nunca entra

    def test_desclassificado_nao_vira_nome_de_empresa(self):
        p = sl.parsear(pagina(8907))
        self.assertEqual(len(p['propostas']), 4)
        self.assertTrue(any(f.startswith('BAZAR') and v == '264628.00' for _, f, v in p['propostas']))
        self.assertFalse(any(f.upper().startswith('DESCLASSIFICAD') for _, f, _ in p['propostas']))

    def test_valor_malformado_e_fora_das_fases_e_ignorado(self):
        p = sl.parsear(com_valores('R$ 5,00', 'PROPOSTAS DE PREÇO', 'Lote 1', 'A LTDA', 'R$ 600000 seria aceitável?', 'B LTDA', 'R$ 1.234,56', 'C', 'R$ 12,3',
                                   'CLASSIFICAÇÃO FINAL', 'D', 'R$ 9,99'))
        self.assertEqual(p['propostas'], [('1', 'B LTDA', '1234.56')])
        self.assertEqual(p['lances'], [])

    def test_sem_propostas_e_sem_dados_nao_erro(self):
        r = sl.registro(35740, pagina(35740))
        self.assertEqual((r['situacao'], r['propostas'], r['lances']), ('sem_dados', [], []))
        self.assertEqual(sl.registro(6948, pagina(6948))['situacao'], 'ok')

    def test_pagina_vazia_curta_ou_de_erro_e_falha(self):
        for texto in ('', 'Erro.', '<html>' + 'x' * 40000 + '</html>', '<td>Identificador:</td><td>Status:</td>'):
            with self.assertRaises(sl.PaginaInvalida):
                sl.parsear(texto)


class RaizTest(TestCase):
    def test_nome_normalizado_igualdade_exata(self):
        self.assertEqual(sl.norm('Gran&aacute; 298 Distribuidora LTDA-EPP'), sl.norm('GRANA 298 DISTRIBUIDORA EIRELI'))
        nomes = sl.juntar_nomes([('REAL MIX COM. E ADM. DE VENDAS LTDA-EPP', '11111111'), ('Outra Empresa Ltda', '22222222')])
        reg = sl.resolver({'id_lic': 1, 'propostas': [('1', 'REAL MIX COM. E ADM. DE VENDAS LTDA', '1.00'), ('1', 'REAL MIX COM', '2.00')], 'lances': [('1', 'OUTRA EMPRESA', '3.00')]}, nomes)
        self.assertEqual([x[3] for x in reg['propostas']], ['11111111', None])   # parecido não casa: só igual
        self.assertEqual(reg['lances'][0][3], '22222222')

    def test_nome_de_duas_raizes_na_mesma_licitacao_fica_sem_raiz(self):
        nomes = sl.juntar_nomes([('Empresa X', '11111111'), ('EMPRESA X LTDA', '22222222'), ('Empresa Y', '33333333'), ('Empresa Y', '33333333')])
        self.assertIsNone(nomes['EMPRESA X'])
        self.assertEqual(nomes['EMPRESA Y'], '33333333')


class RetomadaTest(TestCase):
    def test_retoma_de_onde_parou_e_pagina_ruim_nao_grava(self):
        paginas = {1: pagina(6948), 2: 'Erro.', 3: pagina(35740), 4: pagina(8907)}
        baixadas = []

        def baixar(i):
            baixadas.append(i)
            return paginas[i]
        with tempfile.TemporaryDirectory() as d:
            saida = Path(d) / 'lances.jsonl'
            c1 = sl.coletar_local([1, 2, 3], saida, baixar_fn=baixar, dormir=lambda s: None)
            self.assertEqual((c1['novas'], c1['falha']), (2, 1))
            with open(saida, 'a', encoding='utf-8') as f:
                f.write('{"id_lic": 99, "sit')   # interrupção no meio da linha
            paginas[2] = pagina(14835)
            baixadas.clear()
            c2 = sl.coletar_local([1, 2, 3, 4], saida, baixar_fn=baixar, dormir=lambda s: None)
            self.assertEqual(baixadas, [2, 4])   # 1 e 3 já estavam no arquivo
            self.assertEqual((c2['novas'], c2['puladas']), (2, 2))
            linhas = [json.loads(l) for l in saida.read_text(encoding='utf-8').splitlines() ]
            self.assertEqual(sorted(l['id_lic'] for l in linhas), [1, 2, 3, 4])

    def test_cinco_erros_seguidos_param_a_rodada(self):
        chamadas = []

        def baixar(i):
            chamadas.append(i)
            raise OSError('sem rede')
        with tempfile.TemporaryDirectory() as d:
            c = sl.coletar_local(list(range(1, 20)), Path(d) / 'l.jsonl', baixar_fn=baixar, dormir=lambda s: None)
        self.assertEqual((len(chamadas), c['parou']), (5, True))


def _conectar():
    import pymysql
    from pymysql.constants import CLIENT
    return pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')), user=os.getenv('DOERJ_USER', 'root'),
                           password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4', client_flag=CLIENT.MULTI_STATEMENTS, connect_timeout=3)


def _mysql_disponivel() -> bool:
    try:
        _conectar().close()
        return True
    except Exception:
        return False


@skipUnless(_mysql_disponivel(), 'sem MySQL local (porta 3307) para a prova da coleta no banco')
class BancoTest(TestCase):
    """Banco descartável doerj_siga_lances_teste, criado a partir da migração 061 de verdade."""
    BANCO = 'doerj_siga_lances_teste'

    def setUp(self):
        self.c = _conectar()
        raiz = Path(__file__).resolve().parent.parent / 'backend' / 'db'
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, self.BANCO)
            cur.execute(f'USE {self.banco}')
            for m in ('058-siga-licitacao-participante.sql', '061-siga-lances.sql'):
                cur.execute(((raiz / m).read_text(encoding='utf-8')))
                while cur.nextset():
                    pass
            cur.execute('CREATE TABLE empresa_receita (raiz CHAR(8) PRIMARY KEY, razao_social VARCHAR(300))')
            cur.execute('CREATE TABLE siga_contrato (codigo INT PRIMARY KEY, fornecedor VARCHAR(300), cnpj CHAR(14), KEY(cnpj))')
            cur.execute("INSERT INTO empresa_receita VALUES ('11111111', 'GUARAILHA DISTRIBUIDORA DE ALIMENTOS LTDA')")
            cur.execute("INSERT INTO siga_contrato VALUES (1, 'GRANA 298 DISTRIBUIDORA DE ALIMENTOS LTDA', '22222222000199')")
            # 1 e 2 eletrônicas recentes sem coleta; 3 presencial; 4 já coletada; 5 coletada antes da homologação; 6 com falha anterior
            for i, mod, pub, hom in ((1, 'Pregão Eletrônico', '2026-01-02', None), (2, 'Pregão Eletrônico', '2026-01-01', None), (3, 'Pregão Presencial', '2026-03-01', None),
                                     (4, 'Pregão Eletrônico', '2025-01-01', None), (5, 'Pregão Eletrônico', '2025-02-01', '2026-02-01 10:00:00'),
                                     (6, 'Pregão Eletrônico', '2025-03-01', None)):
                cur.execute('INSERT INTO siga_licitacao (id, modalidade, publicacao, homologacao) VALUES (%s,%s,%s,%s)', (i, mod, pub, hom))
            cur.execute("INSERT INTO siga_participante (id_licitacao,id_item,raiz,cnpj) VALUES (1,1,'11111111','11111111000100'),(1,1,'22222222','22222222000199')")
            cur.execute("INSERT INTO siga_lance_coleta (id_lic,coletado_em,situacao) VALUES (4,'2026-06-01','ok'),(5,'2026-01-01','ok'),(6,'2026-06-01','falha')")
        self.c.commit()

    def tearDown(self):
        with self.c.cursor() as cur:
            cur.execute(f'DROP DATABASE IF EXISTS {self.banco}')
        self.c.close()

    def test_escolha_pendentes_eletronicas_mais_recentes_primeiro(self):
        self.assertEqual(sl.escolher(self.c, 10), [1, 2, 6, 5])   # 4 coletada e 3 presencial ficam de fora
        self.assertEqual(sl.escolher(self.c, 2), [1, 2])

    def test_coletar_grava_resolve_raiz_e_reexecucao_nao_duplica(self):
        paginas = {1: pagina(6948), 2: pagina(35740), 5: 'Erro.', 6: pagina(8907)}
        r = sl.coletar(self.c, 10, 0, baixar_fn=lambda i: paginas[i], dormir=lambda s: None)
        self.assertEqual((r['ok'], r['sem_dados'], r['falha']), (2, 1, 1))
        with self.c.cursor() as cur:
            cur.execute("SELECT fase, ordem, raiz, valor FROM siga_lance WHERE id_lic = 1 ORDER BY fase, ordem")
            linhas = cur.fetchall()
            self.assertEqual(len(linhas), 6)
            self.assertEqual([x[2] for x in linhas if x[0] == 'proposta'], ['11111111', '22222222'])   # um pelo nome da Receita, o outro pelo do contrato (acento não conta)
            cur.execute("SELECT situacao, n_propostas, n_lances, status_licitacao FROM siga_lance_coleta WHERE id_lic = 1")
            self.assertEqual(cur.fetchone(), ('ok', 2, 4, 'Homologado'))
            cur.execute("SELECT situacao FROM siga_lance_coleta WHERE id_lic = 2")
            self.assertEqual(cur.fetchone()[0], 'sem_dados')
            cur.execute("SELECT situacao FROM siga_lance_coleta WHERE id_lic = 5")   # falha nova não apaga a coleta anterior
            self.assertEqual(cur.fetchone()[0], 'ok')
        sl.coletar(self.c, 10, 0, baixar_fn=lambda i: paginas[i], dormir=lambda s: None)
        with self.c.cursor() as cur:
            cur.execute('SELECT COUNT(*) FROM siga_lance WHERE id_lic = 1')
            self.assertEqual(cur.fetchone()[0], 6)

    def test_pagina_invalida_nunca_coletada_marca_falha(self):
        r = sl.coletar(self.c, 1, 0, baixar_fn=lambda i: 'Erro.', dormir=lambda s: None)
        self.assertEqual(r['falha'], 1)
        with self.c.cursor() as cur:
            cur.execute('SELECT situacao FROM siga_lance_coleta WHERE id_lic = 1')
            self.assertEqual(cur.fetchone()[0], 'falha')

    def test_cinco_erros_de_rede_param_e_nao_marcam_as_nao_tentadas(self):
        for i in range(10, 20):
            with self.c.cursor() as cur:
                cur.execute("INSERT INTO siga_licitacao (id, modalidade, publicacao) VALUES (%s,'Pregão Eletrônico','2026-05-01')", (i,))
        self.c.commit()

        def rede(i):
            raise OSError('timeout')
        r = sl.coletar(self.c, 50, 0, baixar_fn=rede, dormir=lambda s: None)
        self.assertEqual((r['rede'], r['parou']), (5, True))
        with self.c.cursor() as cur:
            cur.execute('SELECT COUNT(*) FROM siga_lance_coleta WHERE coletado_em >= %s', (datetime.now().strftime('%Y-%m-%d'),))
            self.assertEqual(cur.fetchone()[0], 0)

    def test_carregar_jsonl_resolve_raiz_pelo_banco_e_regrava(self):
        reg = sl.resolver(sl.registro(1, pagina(6948)), {})
        with tempfile.TemporaryDirectory() as d:
            arq = Path(d) / 'l.jsonl'
            arq.write_text(json.dumps(reg, ensure_ascii=False) + '\n', encoding='utf-8')
            self.assertEqual(sl.carregar_jsonl(self.c, arq)['ok'], 1)
            self.assertEqual(sl.carregar_jsonl(self.c, arq)['ok'], 1)   # de novo: apaga e reinsere
        with self.c.cursor() as cur:
            cur.execute("SELECT COUNT(*), SUM(raiz IS NOT NULL) FROM siga_lance WHERE id_lic = 1")
            self.assertEqual(cur.fetchone(), (6, 6))


class JaFeitosTest(TestCase):
    def test_descarta_linha_cortada_sem_perder_as_boas_e_sem_tmp(self):
        with tempfile.TemporaryDirectory() as d:
            arq = Path(d) / 'lances.jsonl'
            arq.write_text('{"id_lic": 1}\n{"id_lic": 2}\n{"id_lic": 3, "lan', encoding='utf-8')
            self.assertEqual(sl.ja_feitos(arq), {1, 2})
            self.assertEqual(arq.read_text(encoding='utf-8'), '{"id_lic": 1}\n{"id_lic": 2}\n')
            self.assertEqual(sorted(p.name for p in Path(d).iterdir()), ['lances.jsonl'])

    def test_arquivo_integro_nao_e_regravado(self):
        with tempfile.TemporaryDirectory() as d:
            arq = Path(d) / 'lances.jsonl'
            arq.write_text('{"id_lic": 1}\n', encoding='utf-8')
            antes = arq.stat().st_mtime_ns
            os.utime(arq, ns=(antes - 10**9, antes - 10**9))
            self.assertEqual(sl.ja_feitos(arq), {1})
            self.assertEqual(arq.stat().st_mtime_ns, antes - 10**9)
