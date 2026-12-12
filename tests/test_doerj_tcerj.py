import json
from unittest import TestCase

import tools.doerj_tcerj as t

COMUNICACAO = ('COMUNICAÇÃO à pessoa jurídica Empresa P S.A, CNPJ nº <mark class="highlight">11.444.777</mark>/0001-00, '
               'por intermédio de seu representante legal')
PAGAMENTO = 'se abstenha de realizar pagamentos ao Instituto Vida Ativa (CNPJ <mark>54.583.975</mark>/0001-19)'
AUTORA = ('Representação, com PEDIDO DE TUTELA PROVISÓRIA, formulada pela União das Clínicas de Trânsito do Estado do Rio de Janeiro (UCTRERJ), '
          'inscrita no CNPJ sob o nº 05.368.424/0001-27')
GUID = '39b0283a-95d5-43fa-b774-164adbb3de35'


def resposta(texto, categoria='VOTO', guid=GUID):
    doc = {'numero': 112728, 'dv': 7, 'ano': 2024, 'titulo': '112728-7/2024 - REPRESENTAÇÃO - ORDINÁRIA', 'orgao': 'SEPM - SECRETARIA',
           'categoria': categoria, 'texto': texto, 'guidDocumento': guid, 'dataDocumento': '2023-03-15T00:00:00-03:00',
           'observacaoDocumento': 'Sessão de 15/03/2023-O-PLEN Relator:ASM  '}
    return {'quantidadeTotal': 1, 'quantidadePaginas': 1, 'resultados': [{'numero': 112728, 'dv': 7, 'ano': 2024, 'resultados': [doc]}]}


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
        self.assertEqual(t.formatar_raiz('04216957'), '04.216.957')

    def test_tags_somem_e_br_vira_quebra(self):
        self.assertEqual(t.limpar_texto('a<br class="br">b <mark class="highlight">04.216.957</mark>/0001-20'), 'a\nb 04.216.957/0001-20')

    def test_documento_ok_com_cnpj_intacto_e_dados_do_processo(self):
        [d] = t.documentos_da_resposta(resposta(PAGAMENTO), '54583975')
        self.assertEqual((d['cnpj'], d['processo'], d['natureza'], d['data'], d['guid'], d['medida']),
                         ('54583975000119', '112728-7/2024', 'REPRESENTAÇÃO - ORDINÁRIA', '2023-03-15', GUID, 'pagamento'))
        self.assertEqual(d['sessao'], 'Sessão de 15/03/2023-O-PLEN Relator:ASM')
        self.assertIn('54.583.975/0001-19', d['trecho'])
        self.assertNotIn('<mark>', d['trecho'])

    def test_so_voto_e_acordao_e_so_com_a_raiz_no_texto(self):
        self.assertEqual(t.documentos_da_resposta(resposta(PAGAMENTO, categoria='eTCERJ'), '54583975'), [])
        self.assertEqual(len(t.documentos_da_resposta(resposta(PAGAMENTO, categoria='ACÓRDÃO'), '54583975')), 1)
        self.assertEqual(t.documentos_da_resposta(resposta('pagamentos à empresa sem cnpj no texto'), '54583975'), [])
        self.assertEqual(t.documentos_da_resposta(resposta(PAGAMENTO), '99999999'), [])   # CNPJ de outra raiz no texto
        self.assertEqual(t.documentos_da_resposta(resposta(PAGAMENTO, guid='sem-guid'), '54583975'), [])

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
        [d] = t.documentos_da_resposta(resposta(PAGAMENTO), '54583975')
        self.assertEqual((d['colegiado'], d['relator']), ('O-PLEN', 'ASM'))

    def test_filial_da_raiz_e_aceita(self):
        [d] = t.documentos_da_resposta(resposta('multa à empresa X, CNPJ 04.216.957/0002-72, pelo atraso'), '04216957')
        self.assertEqual((d['cnpj'], d['medida']), ('04216957000272', 'multa'))

    def test_cpf_mascarado_e_cnpj_intacto(self):
        txt = 'Sra. Fulana, CPF 529.982.247-25, e Sra. Beltrana, CPF: 11144477735, da empresa CNPJ 04.216.957/0001-20 (90000009000195).'
        m = t.mascarar_cpfs(txt)
        self.assertNotIn('529.982.247-25', m)
        self.assertNotIn('11144477735', m)
        self.assertIn('***982247**', m)
        self.assertIn('***444777**', m)
        self.assertIn('04.216.957/0001-20', m)
        self.assertIn('90000009000195', m)
        [d] = t.documentos_da_resposta(resposta(txt), '04216957')
        self.assertNotRegex(d['trecho'], r'\d{3}\.\d{3}\.\d{3}-\d{2}')
        self.assertIn('04.216.957/0001-20', d['trecho'])

    def test_classificar(self):
        self.assertEqual(t.classificar('Determino que se abstenha de efetuar pagamentos à empresa X, CNPJ 04.216.957/0001-20.'), 'pagamento')
        self.assertEqual(t.classificar(PAGAMENTO.replace('<mark>', '').replace('</mark>', '')), 'pagamento')
        self.assertEqual(t.classificar('Representação formulada por EMPRESA X, CNPJ 04.216.957/0001-20, para que o Estado abstenha-se de pagamentos à Y'), 'autora')
        self.assertEqual(t.classificar(AUTORA), 'autora')
        self.assertEqual(t.classificar('a condenação em débito da empresa X, CNPJ 04.216.957/0001-20, solidariamente'), 'debito')
        self.assertEqual(t.classificar('aplicação de multa à empresa X, CNPJ 04.216.957/0001-20'), 'multa')
        self.assertEqual(t.classificar(COMUNICACAO.replace('<mark class="highlight">', '').replace('</mark>', '')), 'mencao')

    def test_medida_so_na_janela_da_empresa(self):
        # Padrões dos votos reais da bateria (11/12/2026), com nomes trocados.
        consorcio = ('Pela CITAÇÃO do Sr. Fulano, e do Consórcio A/B, CNPJ 16.805.990/0001-75, constituído pelas empresas A S/A, '
                     'CNPJ 04.216.957/0001-20, e B Ltda, CNPJ 01.868.396/0001-56, na figura de seus representantes legais')
        self.assertEqual(t.classificar(consorcio, '04.216.957/0001-20'), 'mencao')   # a citação é do consórcio
        self.assertEqual(t.classificar(consorcio, '16.805.990/0001-75'), 'debito')
        licitacao = 'despesas do Contrato nº 037/2020, decorrente da Dispensa de licitação nº 030/20; IV.3- EMPRESA X - CNPJ 04.216.957/0001-20'
        self.assertEqual(t.classificar(licitacao), 'mencao')   # 'licitação' contém 'citação'
        considerando = ('compras entre a Prefeitura e as empresas Y, CNPJ no 27.892.619/0001-04 e X, CNPJ no 04.216.957/0001-20 para '
                        'aquisição de testes; Considerando que o pagamento com sobrepreço poderá resultar na imputação de débito aos responsáveis')
        self.assertEqual(t.classificar(considerando, '04.216.957/0001-20'), 'mencao')
        responsavel = 'I.2 Responsável 2: Sr. Fulano, CPF ***634797**, Secretário; I.3 Responsável 3: X EIRELI, CNPJ 04.216.957/0001-20, na pessoa de'
        self.assertEqual(t.classificar(responsavel), 'debito')
        solidarios = ('com o Sr. Fulano, CPF nº. ***314397**, Assessor; com o INSTITUTO X, CNPJ nº. 04.216.957/0001-20; e com a empresa Y, '
                      'CNPJ nº. 30.284.142/0001-99, o montante de 51.325,92 UFIR-RJ; b) Sr. Beltrano')
        self.assertEqual(t.classificar(solidarios, '04.216.957/0001-20'), 'debito')
        self.assertEqual(t.classificar('o montante de 10 UFIR; b) com a empresa X, CNPJ 04.216.957/0001-20; c) outro'), 'mencao')

    def test_autora_so_vale_antes_do_cnpj(self):
        # "formulada por" depois do CNPJ não torna a empresa autora; e longe demais (mais de 120 caracteres) também não.
        self.assertEqual(t.classificar('suspenda os pagamentos à X, CNPJ 04.216.957/0001-20, na representação formulada por Y'), 'pagamento')
        longe = 'formulada por Z ' + 'x' * 130 + ' empresa X, CNPJ 04.216.957/0001-20, retenha os valores'
        self.assertEqual(t.classificar(longe), 'pagamento')

    def test_comunicacao_dos_votos_reais_vira_mencao(self):
        [d] = t.documentos_da_resposta(resposta(COMUNICACAO), '11444777')
        self.assertEqual(d['medida'], 'mencao')
        [a] = t.documentos_da_resposta(resposta(AUTORA), '05368424')
        self.assertEqual(a['medida'], 'autora')
