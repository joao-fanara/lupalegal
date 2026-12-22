import json
from unittest import TestCase
from unittest.mock import patch

import tools.doerj_tcerj as t

COMUNICACAO = ('COMUNICAÇÃO à pessoa jurídica Empresa P S.A, CNPJ nº <mark class="highlight">11.444.777</mark>/0001-00, '
               'por intermédio de seu representante legal')
PAGAMENTO = 'se abstenha de realizar pagamentos ao Instituto Vida Ativa (CNPJ <mark>90.000.014</mark>/0001-06)'
AUTORA = ('Representação, com PEDIDO DE TUTELA PROVISÓRIA, formulada pela União das Clínicas de Trânsito do Estado do Rio de Janeiro (UCTRERJ), '
          'inscrita no CNPJ sob o nº 90.000.015/0001-42')
GUID = '00000000-0000-4000-8000-000000000001'


def resposta(texto, categoria='VOTO', guid=GUID):
    doc = {'numero': 100001, 'dv': 1, 'ano': 2024, 'titulo': '100001-1/2024 - REPRESENTAÇÃO - ORDINÁRIA', 'orgao': 'SEPM - SECRETARIA',
           'categoria': categoria, 'texto': texto, 'guidDocumento': guid, 'dataDocumento': '2023-03-15T00:00:00-03:00',
           'observacaoDocumento': 'Sessão de 15/03/2023-O-PLEN Relator:ASM  '}
    return {'quantidadeTotal': 1, 'quantidadePaginas': 1, 'resultados': [{'numero': 100001, 'dv': 1, 'ano': 2024, 'resultados': [doc]}]}


class TcerjTest(TestCase):
    def test_interpretar_resposta(self):
        self.assertEqual(t.interpretar_resposta(400, '{"code":400,"message":"Sua pesquisa não retornou resultados."}'), ('vazio', None))
        self.assertEqual(t.interpretar_resposta(400, '{"code":400,"message":"Campo inválido"}')[0], 'erro')
        self.assertEqual(t.interpretar_resposta(400, 'não é json')[0], 'erro')
        self.assertEqual(t.interpretar_resposta(200, '{"mensagemRetorno":"x"}')[0], 'erro')
        self.assertEqual(t.interpretar_resposta(200, '')[0], 'erro')
        self.assertEqual(t.interpretar_resposta(200, '{"resultados":[],"quantidadeTotal":"1"}')[0], 'erro')
        self.assertEqual(t.interpretar_resposta(500, '{}')[0], 'erro')
        self.assertEqual(t.interpretar_resposta(0, 'timed out')[0], 'erro')
        tipo, js = t.interpretar_resposta(200, json.dumps(resposta(PAGAMENTO)))
        self.assertEqual((tipo, js['quantidadeTotal']), ('ok', 1))

    def test_formatar_raiz(self):
        self.assertEqual(t.formatar_raiz('90000011'), '90.000.011')

    def test_tags_somem_e_br_vira_quebra(self):
        self.assertEqual(t.limpar_texto('a<br class="br">b <mark class="highlight">90.000.011</mark>/0001-64'), 'a\nb 90.000.011/0001-64')

    def test_documento_ok_com_cnpj_intacto_e_dados_do_processo(self):
        [d] = t.documentos_da_resposta(resposta(PAGAMENTO), '90000014')
        self.assertEqual((d['cnpj'], d['processo'], d['natureza'], d['data'], d['guid'], d['medida']),
                         ('90000014000106', '100001-1/2024', 'REPRESENTAÇÃO - ORDINÁRIA', '2023-03-15', GUID, 'pagamento'))
        self.assertEqual(d['sessao'], 'Sessão de 15/03/2023-O-PLEN Relator:ASM')
        self.assertIn('90.000.014/0001-06', d['trecho'])
        self.assertNotIn('<mark>', d['trecho'])

    def test_so_voto_e_acordao_e_so_com_a_raiz_no_texto(self):
        self.assertEqual(t.documentos_da_resposta(resposta(PAGAMENTO, categoria='eTCERJ'), '90000014'), [])
        self.assertEqual(len(t.documentos_da_resposta(resposta(PAGAMENTO, categoria='ACÓRDÃO'), '90000014')), 1)
        self.assertEqual(t.documentos_da_resposta(resposta('pagamentos à empresa sem cnpj no texto'), '90000014'), [])
        self.assertEqual(t.documentos_da_resposta(resposta(PAGAMENTO), '99999999'), [])   # CNPJ de outra raiz no texto
        self.assertEqual(t.documentos_da_resposta(resposta(PAGAMENTO, guid='sem-guid'), '90000014'), [])

    def test_mesmo_trecho_no_mesmo_processo_conta_uma_vez(self):
        a = {'processo': '1-1/2024', 'trecho': 'x', 'data': '2024-01-01', 'guid': 'a'}
        b = {'processo': '1-1/2024', 'trecho': 'x', 'data': '2025-01-01', 'guid': 'b'}
        c = {'processo': '1-1/2024', 'trecho': 'y', 'data': None, 'guid': 'c'}
        d = {'processo': '2-2/2024', 'trecho': 'x', 'data': None, 'guid': 'd'}
        self.assertEqual(sorted(v['guid'] for v in t.sem_repeticao([a, b, c, d])), ['b', 'c', 'd'])

    def test_extrair_sessao_colegiado_e_relator(self):
        self.assertEqual(t.extrair_sessao('Sessão de 11/12/2024-O-PLEN Relator:MMW'), ('O-PLEN', 'MMW'))
        self.assertEqual(t.extrair_sessao('Sessão de 15/03/2023-O-PLENV Relator:ASM  '), ('O-PLENV', 'ASM'))
        self.assertEqual(t.extrair_sessao('Sessão de 01/02/2025-M-MONO Relator:ABC'), ('M-MONO', 'ABC'))
        self.assertEqual(t.extrair_sessao('Sessão de 01/02/2025-O-PLEN'), ('O-PLEN', None))   # sem relator
        self.assertEqual(t.extrair_sessao('Sessão de 01/02/2025 Relator:XYZ'), (None, 'XYZ'))
        self.assertEqual(t.extrair_sessao(None), (None, None))
        self.assertEqual(t.extrair_sessao(''), (None, None))
        [d] = t.documentos_da_resposta(resposta(PAGAMENTO), '90000014')
        self.assertEqual((d['colegiado'], d['relator']), ('O-PLEN', 'ASM'))

    def test_filial_da_raiz_e_aceita(self):
        [d] = t.documentos_da_resposta(resposta('multa à empresa X, CNPJ 90.000.011/0002-45, pelo atraso'), '90000011')
        self.assertEqual((d['cnpj'], d['medida']), ('90000011000245', 'multa'))

    def test_cpf_mascarado_e_cnpj_intacto(self):
        txt = 'Sra. Fulana, CPF 529.982.247-25, e Sra. Beltrana, CPF: 11144477735, da empresa CNPJ 90.000.011/0001-64 (90000009000195).'
        m = t.mascarar_cpfs(txt)
        self.assertNotIn('529.982.247-25', m)
        self.assertNotIn('11144477735', m)
        self.assertIn('***982247**', m)
        self.assertIn('***444777**', m)
        self.assertIn('90.000.011/0001-64', m)
        self.assertIn('90000009000195', m)
        [d] = t.documentos_da_resposta(resposta(txt), '90000011')
        self.assertNotRegex(d['trecho'], r'\d{3}\.\d{3}\.\d{3}-\d{2}')
        self.assertIn('90.000.011/0001-64', d['trecho'])

    def test_classificar(self):
        self.assertEqual(t.classificar('Determino que se abstenha de efetuar pagamentos à empresa X, CNPJ 90.000.011/0001-64.'), 'pagamento')
        self.assertEqual(t.classificar(PAGAMENTO.replace('<mark>', '').replace('</mark>', '')), 'pagamento')
        self.assertEqual(t.classificar('Representação formulada por EMPRESA X, CNPJ 90.000.011/0001-64, para que o Estado abstenha-se de pagamentos à Y'), 'autora')
        self.assertEqual(t.classificar(AUTORA), 'autora')
        self.assertEqual(t.classificar('a condenação em débito da empresa X, CNPJ 90.000.011/0001-64, solidariamente'), 'debito')
        self.assertEqual(t.classificar('aplicação de multa à empresa X, CNPJ 90.000.011/0001-64'), 'multa')
        self.assertEqual(t.classificar(COMUNICACAO.replace('<mark class="highlight">', '').replace('</mark>', '')), 'mencao')

    def test_medida_so_na_janela_da_empresa(self):
        # Padrões dos votos reais da bateria (11/12/2026), com nomes trocados.
        consorcio = ('Pela CITAÇÃO do Sr. Fulano, e do Consórcio A/B, CNPJ 90.000.016/0001-97, constituído pelas empresas A S/A, '
                     'CNPJ 90.000.011/0001-64, e B Ltda, CNPJ 90.000.012/0001-09, na figura de seus representantes legais')
        self.assertEqual(t.classificar(consorcio, '90.000.011/0001-64'), 'mencao')   # a citação é do consórcio
        self.assertEqual(t.classificar(consorcio, '90.000.016/0001-97'), 'citacao')
        licitacao = 'despesas do Contrato nº 037/2020, decorrente da Dispensa de licitação nº 030/20; IV.3- EMPRESA X - CNPJ 90.000.011/0001-64'
        self.assertEqual(t.classificar(licitacao), 'mencao')   # 'licitação' contém 'citação'
        considerando = ('compras entre a Prefeitura e as empresas Y, CNPJ no 90.000.013/0001-53 e X, CNPJ no 90.000.011/0001-64 para '
                        'aquisição de testes; Considerando que o pagamento com sobrepreço poderá resultar na imputação de débito aos responsáveis')
        self.assertEqual(t.classificar(considerando, '90.000.011/0001-64'), 'mencao')
        responsavel = 'I.2 Responsável 2: Sr. Fulano, CPF ***634797**, Secretário; I.3 Responsável 3: X EIRELI, CNPJ 90.000.011/0001-64, na pessoa de'
        self.assertEqual(t.classificar(responsavel), 'debito')
        # o voto real traz o termo ('solidariamente') antes da lista de devedores, fora do primeiro CNPJ
        solidarios = ('pelo que deverão recolher solidariamente, com o Sr. Fulano, CPF nº. ***314397**, Assessor; com o INSTITUTO X, CNPJ nº. 90.000.011/0001-64; e com a empresa Y, '
                      'CNPJ nº. 90.000.017/0001-31, o montante de 51.325,92 UFIR-RJ; b) Sr. Beltrano')
        self.assertEqual(t.classificar(solidarios, '90.000.011/0001-64'), 'debito')
        self.assertEqual(t.classificar('o montante de 10 UFIR; b) com a empresa X, CNPJ 90.000.011/0001-64; c) outro'), 'mencao')
        # recorte real (12/12/2026, nomes trocados): o "solidariamente" ficou fora do recorte, mas a citação vem logo depois
        citados = ('com o Sr. Fulano, CPF nº. ***314397**, Assessor-Chefe; com o INSTITUTO X, CNPJ nº. 90.000.011/0001-64; e com a empresa Y, '
                   'CNPJ nº. 90.000.017/0001-31, o montante de 51.325,92 UFIR-RJ; A citação determinada no item III da referida decisão foi materializada')
        self.assertEqual(t.classificar(citados, '90.000.011/0001-64'), 'citacao')

    def test_autora_so_vale_antes_do_cnpj(self):
        # "formulada por" depois do CNPJ não torna a empresa autora; e longe demais (mais de 120 caracteres) também não.
        self.assertEqual(t.classificar('suspenda os pagamentos à X, CNPJ 90.000.011/0001-64, na representação formulada por Y'), 'pagamento')
        longe = 'formulada por Z ' + 'x' * 130 + ' empresa X, CNPJ 90.000.011/0001-64, retenha os valores'
        self.assertEqual(t.classificar(longe), 'pagamento')

    def test_comunicacao_dos_votos_reais_vira_mencao(self):
        [d] = t.documentos_da_resposta(resposta(COMUNICACAO), '11444777')
        self.assertEqual(d['medida'], 'mencao')
        [a] = t.documentos_da_resposta(resposta(AUTORA), '90000015')
        self.assertEqual(a['medida'], 'autora')

    def test_classificar_regressoes_p0(self):
        A, B = '11.111.111/0001-11', '22.222.222/0001-22'
        c = lambda txt, cnpj=A: t.classificar(txt, cnpj)
        self.assertEqual(c(f'decide afastar a multa aplicada a EMPRESA, CNPJ {A}, por ausencia de dolo'), 'mencao')
        self.assertEqual(c(f'EMPRESA, CNPJ {A}, recebeu simultaneamente os autos'), 'mencao')
        self.assertEqual(c(f'EMPRESA, CNPJ {A}, nao ha dano ao erario atribuivel a ela'), 'mencao')
        self.assertEqual(c(f'EMPRESA, CNPJ {A}, com retencao de imposto de renda na fonte'), 'mencao')
        self.assertEqual(c(f'abstenha-se de pagar a EMPRESA, CNPJ {A}'), 'pagamento')
        self.assertEqual(c(f'citacao da EMPRESA, CNPJ {A}, para apresentar defesa'), 'citacao')
        self.assertNotEqual(c(f'Representante: X, CNPJ {A}, contra Y, CNPJ {B}', B), 'autora')
        self.assertEqual(c(f'Empresa X, CNPJ {A}, e Empresa Y, CNPJ {B}, receberao o montante de cem reais'), 'mencao')
        self.assertEqual(c(f'condenar solidariamente EMPRESA, CNPJ {A}, ao ressarcimento'), 'debito')
        self.assertEqual(c(f'aplicar multa a EMPRESA, CNPJ {A}'), 'multa')
        self.assertEqual(c(f'que suspenda os pagamentos a EMPRESA, CNPJ {A}'), 'pagamento')

    def test_prorrogacao_de_prazo_nao_e_medida_nova(self):
        A = '11.111.111/0001-11'
        trecho_ = f'pela CITACAO dos responsaveis, solidariamente com EMPRESA, CNPJ {A}, para recolher o debito'
        self.assertNotEqual(t.classificar(trecho_, A), 'mencao')
        self.assertEqual(t.classificar(trecho_, A, 'SOLICITAÇÃO PRORROGAÇÃO DE PRAZO'), 'mencao')
        self.assertEqual(t.classificar(trecho_, A, 'Solicitação de prorrogação de prazo'), 'mencao')
        self.assertNotEqual(t.classificar(trecho_, A, 'REPRESENTAÇÃO'), 'mencao')

    def test_cpf_com_espacos_mascarado(self):
        m = t.mascarar_cpfs('CPF 123 456 789 09 e CNPJ 11.111.111/0001-11')
        self.assertNotIn('123 456 789 09', m)
        self.assertIn('***456789**', m)
        self.assertIn('11.111.111/0001-11', m)

    def test_consultar_resposta_incompleta(self):
        pagina = lambda n, res: (200, json.dumps({'quantidadeTotal': n, 'resultados': res}))
        with patch.object(t, 'pedir', lambda raiz, p: pagina(42, [])):
            self.assertEqual(t.consultar('90000014')[0], 'erro')
        proc = resposta(PAGAMENTO)['resultados']
        respostas = iter([pagina(3, proc), pagina(3, [])])
        with patch.object(t, 'pedir', lambda raiz, p: next(respostas)):
            r = t.consultar('90000014')
        self.assertEqual((r[0], len(r[1]), r[2]), ('parcial', 1, 3))
        with patch.object(t, 'pedir', lambda raiz, p: pagina(1, proc)):
            self.assertEqual(t.consultar('90000014')[0], 'ok')

    def test_descartes_contados_e_versao_do_classificador(self):
        from collections import Counter
        d = Counter()
        self.assertEqual(len(t.documentos_da_resposta(resposta(PAGAMENTO), '90000014', d)), 1)
        self.assertEqual(d, Counter())
        t.documentos_da_resposta(resposta(PAGAMENTO, guid='sem-guid'), '90000014', d)                     # formato: GUID inválido
        t.documentos_da_resposta(resposta('pagamentos sem cnpj no texto'), '90000014', d)                  # sem o CNPJ no recorte
        t.documentos_da_resposta(resposta(PAGAMENTO, categoria='eTCERJ'), '90000014', d)                   # outra categoria: não é descarte
        r = resposta(PAGAMENTO)
        r['resultados'][0]['numero'] = None
        r['resultados'][0]['resultados'][0]['numero'] = None
        t.documentos_da_resposta(r, '90000014', d)                                                         # formato: sem número do processo
        self.assertEqual((d['formato'], d['sem_cnpj']), (2, 1))
        [v] = t.documentos_da_resposta(resposta(PAGAMENTO), '90000014')
        self.assertEqual(v['versao_classificador'], t.VERSAO_CLASSIFICADOR)
        self.assertIn('versao_classificador', t.COLUNAS)

    def test_gravar_parcial_nao_apaga(self):
        con = self._gravar('parcial')
        self.assertFalse(any('DELETE' in q for q, _ in con.sqls))
        self.assertTrue(any('ON DUPLICATE KEY UPDATE' in q and 'medida=VALUES(medida)' in q and 'trecho=VALUES(trecho)' in q for q, _ in con.sqls))
        self.assertTrue(any('tcerj_consulta' in q for q, _ in con.sqls))
        self.assertTrue(any('DELETE' in q for q, _ in self._gravar('ok').sqls))

    def _gravar(self, status, contagens=(3, 1), descartes=None):
        class Cur:
            def __init__(self, con): self.con = con
            def __enter__(self): return self
            def __exit__(self, *a): return False
            def execute(self, q, p=()): self.con.sqls.append((q, p))
            def executemany(self, q, p): self.con.sqls.append((q, p))
            def fetchone(self): return (next(self.con.contagens),)
        class Con:
            def __init__(self, contagens): self.sqls, self.contagens = [], iter(contagens)
            def cursor(self): return Cur(self)
            def commit(self): pass
            def rollback(self): pass
        [v] = t.documentos_da_resposta(resposta(PAGAMENTO), '90000014')
        con = Con(contagens)
        t.gravar(con, '90000014', status, 3, [v], descartes)
        return con

    def test_gravar_ok_registra_documentos_antes_depois_e_descartes(self):
        from collections import Counter
        con = self._gravar('ok', (3, 1), Counter(formato=2, sem_cnpj=5))
        [(q, p)] = [x for x in con.sqls if 'INTO tcerj_consulta' in x[0]]
        self.assertIn('ON DUPLICATE KEY UPDATE', q)
        self.assertNotIn('REPLACE', q)
        self.assertEqual((p[3], p[5], p[6], p[7], p[8]), ('ok', 1, 3, 2, 5))   # status, documentos, documentos_antes, formato, sem_cnpj
        self.assertEqual(p[1], p[4])                                           # ultima_ok_em = consultado_em

    def test_gravar_erro_nao_mexe_na_ultima_consulta_valida(self):
        con = self._gravar('erro')
        [(q, _)] = [x for x in con.sqls if 'INTO tcerj_consulta' in x[0]]
        for coluna in ('ultima_ok_em', 'documentos', 'descartados'):
            self.assertNotIn(coluna, q)
        self.assertFalse(any('tcerj_voto' in x[0] for x in con.sqls))


class FilaTest(TestCase):
    """A fila das raízes põe na frente os casos 'padrao' e 'pista' de caso_historico; sem a tabela (1146), segue a ordem antiga."""

    class Cur:
        def __init__(self, sem_tabela):
            self.sem, self.sqls = sem_tabela, []

        def __enter__(self): return self
        def __exit__(self, *a): return False

        def execute(self, sql, args=None):
            self.sqls.append(sql)
            if self.sem and 'caso_historico' in sql:
                raise Exception(1146, "Table 'caso_historico' doesn't exist")

        def fetchall(self): return [('12345678',), ('x',)]

    class Con:
        def __init__(self, sem_tabela): self.cur = FilaTest.Cur(sem_tabela)
        def cursor(self): return self.cur

    def test_padrao_depois_pista_antes_da_ordem_antiga(self):
        con = self.Con(False)
        self.assertEqual(t.raizes(con, 10), ['12345678'])
        sql = con.cur.sqls[0]
        self.assertLess(sql.index("h.padrao_ate IS NULL) DESC"), sql.index("IN ('padrao', 'pista') DESC"))   # só o vigente vai na frente; o encerrado entra com a pista
        self.assertLess(sql.index("IN ('padrao', 'pista') DESC"), sql.index('c.raiz IS NOT NULL'))
        self.assertNotIn("= 'padrao' DESC", sql)

    def test_sem_caso_historico_segue_a_ordem_antiga(self):
        con = self.Con(True)
        self.assertEqual(t.raizes(con, 10), ['12345678'])
        self.assertEqual(len(con.cur.sqls), 2)
        self.assertNotIn('caso_historico', con.cur.sqls[1])
        self.assertIn('c.raiz IS NOT NULL', con.cur.sqls[1])

    def test_outro_erro_do_banco_nao_e_engolido(self):
        class Ruim(self.Cur):
            def execute(self, sql, args=None): raise Exception(2013, 'caiu')
        con = self.Con(False); con.cur = Ruim(False)
        with self.assertRaises(Exception): t.raizes(con, 10)
