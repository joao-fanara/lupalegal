import json
from datetime import date
from decimal import Decimal
from pathlib import Path
from unittest import TestCase

from tools.doerj_contratacoes import (_casar_instrumento, cnpj_valido, cnpjs, contratada, empresa_instrumento,
                                      empresas_licitacao, instrumentos, licitacao, limpar_nome_empresa,
                                      nome_normalizado, preco_unidade, preco_unidade_extrato)
from tools.doerj_prazos import campos


class InstrumentosTest(TestCase):
    def test_preserva_contrato_sem_prazo_e_separa_instrumentos(self):
        texto = ('INSTRUMENTO: Contrato nº 001/2026. PARTES: SECTI e Empresa Fictícia. '
                 'OBJETO: manutenção. VALOR: R$ 100,00. PROCESSO: SEI-260001/000001/2026. '
                 'INSTRUMENTO: Ata de Registro de Preços nº 002/2026. PARTES: SECTI e Empresa B. '
                 'OBJETO: papel. VIGÊNCIA: 12 meses. DATA DA ASSINATURA: 01/02/2026.')
        r = instrumentos(texto, date(2026, 2, 5))
        self.assertEqual(len(r), 2)
        self.assertEqual((r[0]['tipo'], r[0]['numero'], r[0]['fim']), ('contrato', '1/2026', None))
        self.assertEqual((r[1]['tipo'], r[1]['numero'], r[1]['fim']), ('ata', '2/2026', date(2027, 2, 1)))

    def test_rotulo_prazo_de_vigencia_do_contrato(self):
        r = instrumentos('INSTRUMENTO: Contrato nº 226/2026. PARTES: SEPM e Empresa Fictícia. '
                         'OBJETO: indicadores biológicos. PRAZO DE VIGÊNCIA DO CONTRATO: 12 (doze) meses. '
                         'DATA DA ASSINATURA: 11/09/2025.', date(2025, 9, 24))
        self.assertEqual((r[0]['fim'], r[0]['como']), (date(2026, 9, 11), 'duração a partir da assinatura'))

    def test_aditivo_usa_numero_do_contrato(self):
        r = instrumentos('INSTRUMENTO: 3º Termo Aditivo ao Contrato nº 001/2024. '
                         'OBJETO: Prorrogação de 01/02/2026 até 31/01/2027.', date(2026, 1, 30))
        self.assertEqual((r[0]['numero'], r[0]['fim']), ('1/2024', date(2027, 1, 31)))

    def test_extrato_sem_rotulo_instrumento_e_processo_do_ato(self):
        r = instrumentos('CONTRATO Nº 003/2026. PARTES: SECTI e Empresa Fictícia. OBJETO: água.',
                         date(2026, 2, 1), 'EXTRATO DE CONTRATO', 'SEI-260001/000003/2026')
        self.assertEqual((r[0]['numero'], r[0]['processo']), ('3/2026', 'SEI-260001/000003/2026'))

    def test_nao_inclui_convenio_estagio_ou_mencao_em_portaria(self):
        for texto in ['INSTRUMENTO: Convênio 1/2026. OBJETO: estágio. VIGÊNCIA: 12 meses.',
                      'PORTARIA: designo o fiscal do Contrato nº 1/2026.']:
            self.assertEqual(instrumentos(texto, date(2026, 1, 1)), [])

    def test_contrato_sem_numero_continua_visivel(self):
        r = instrumentos('INSTRUMENTO: Contrato de fornecimento de água. OBJETO: água.', date(2026, 1, 1))
        self.assertEqual(len(r), 1)
        self.assertIsNone(r[0]['numero'])

    def test_periodo_de_reajuste_nao_vira_vigencia(self):
        r = instrumentos('INSTRUMENTO: 2º Termo Aditivo ao Contrato nº 1/2024. '
                         'OBJETO: Reajuste dos preços correspondente ao período de 01/01/2025 a 31/12/2025.',
                         date(2026, 10, 23))
        self.assertIsNone(r[0]['fim'])

    def test_aditivo_de_ata_com_nome_abreviado(self):
        r = instrumentos('INSTRUMENTO: 1º Termo Aditivo à Ata nº 001/2026. '
                         'PARTES: SECTI e Empresa. OBJETO: Prorrogação. PRAZO: 12 meses.', date(2026, 10, 23))
        self.assertEqual((r[0]['tipo'],r[0]['numero'],r[0]['fim']), ('ata','1/2026',date(2027,10,23)))


class CasarInstrumentoTest(TestCase):
    def test_casa_por_ordem_e_titulo(self):
        linha = {'ordem': 1, 'instrumento': 'Contrato nº 2/2026'}
        achados = [{'ordem': 0, 'instrumento': 'Outro'}, {'ordem': 1, 'instrumento': 'Contrato nº 2/2026'}]
        self.assertEqual(_casar_instrumento(linha, achados), achados[1])

    def test_casa_por_titulo_unico_quando_ordem_mudou(self):
        linha = {'ordem': 3, 'instrumento': 'Contrato nº 2/2026'}
        achados = [{'ordem': 0, 'instrumento': 'Outro'}, {'ordem': 1, 'instrumento': 'Contrato nº 2/2026'}]
        self.assertEqual(_casar_instrumento(linha, achados), achados[1])

    def test_titulo_ambiguo_nao_casa(self):
        linha = {'ordem': 3, 'instrumento': 'Contrato nº 2/2026'}
        achados = [{'ordem': 0, 'instrumento': 'Contrato nº 2/2026'},
                   {'ordem': 1, 'instrumento': 'Contrato nº 2/2026'}]
        self.assertIsNone(_casar_instrumento(linha, achados))


class LicitacaoTest(TestCase):
    def test_aviso_modalidade_numero_objeto_e_processo(self):
        r = licitacao('AVISO DE LICITAÇÃO. PREGÃO ELETRÔNICO Nº 12/2026. OBJETO: aquisição de papel. '
                      'PROCESSO: SEI-260001/000001/2026.')
        self.assertEqual((r['fase'], r['modalidade'], r['numero']), ('abertura', 'pregao', '12/2026'))
        self.assertEqual(r['objeto'], 'aquisição de papel')

    def test_todas_as_fases(self):
        casos = [('AVISO DE SUSPENSÃO DO PREGÃO ELETRÔNICO Nº 12/2026', 'suspensao'),
                 ('AVISO DE REABERTURA DO PREGÃO ELETRÔNICO Nº 12/2026', 'reabertura'),
                 ('RESULTADO DO PREGÃO ELETRÔNICO Nº 12/2026', 'resultado'),
                 ('ADJUDICO o objeto do Pregão Eletrônico nº 12/2026', 'adjudicacao'),
                 ('HOMOLOGO o resultado do Pregão Eletrônico nº 12/2026', 'homologacao'),
                 ('REVOGO o Pregão Eletrônico nº 12/2026', 'revogacao'),
                 ('ANULO a licitação Pregão Eletrônico nº 12/2026', 'anulacao'),
                 ('AUTORIZO a dispensa de licitação para aquisição de papel.', 'dispensa'),
                 ('RATIFICO a inexigibilidade para contratação do serviço.', 'inexigibilidade')]
        for texto, fase in casos:
            with self.subTest(fase=fase):
                self.assertEqual(licitacao(texto)['fase'], fase)

    def test_declaro_inexigibilidade_e_dispensa_com_empresa_e_cnpj(self):
        # Despachos reais da SEGOV (Diário público): "DECLARO a inexigibilidade e AUTORIZO ...", CNPJ com e sem traço.
        fixtures = json.loads((Path(__file__).parent / 'fixtures' / 'inexigibilidade_declaro.json').read_text(encoding='utf-8'))
        for chave, texto in fixtures.items():
            with self.subTest(chave=chave):
                r = licitacao(texto['texto'])
                self.assertEqual((r['fase'], r['modalidade']), ('inexigibilidade', 'inexigibilidade'))
                lidas = [(e['nome'].rstrip(')'), e['cnpj']) for e in empresas_licitacao(r['janela'])]
                self.assertIn(('EMPRESA A S.A', '11222333000181'), lidas)
                self.assertFalse([n for n, c in lidas if c is None and n[0].isdigit()], 'quantidade por extenso lida como empresa')
        r = licitacao('PROCESSO SEI-1/2/2026 - DECLARO a dispensa de licitação para aquisição de papel, em favor da empresa PAPEL LTDA.')
        self.assertEqual(r['fase'], 'dispensa')
        self.assertEqual(licitacao('AUTORIZO a inexigibilidade de licitação para treinamento.')['fase'], 'inexigibilidade')
        self.assertEqual(licitacao('Inexigibilidade de licitação para treinamento, que AUTORIZO.')['fase'], 'inexigibilidade')

    def test_declaro_sem_contexto_de_contratacao_direta_nao_casa(self):
        self.assertIsNone(licitacao('DECLARO que o servidor não responde a processo administrativo. Pregão eletrônico 1/2026 citado.'))

    def test_rejeita_referencia_incidental_e_homologacao_academica(self):
        for texto in ['INSTRUMENTO: Contrato nº 1/2026. OBJETO: limpeza. FUNDAMENTO: dispensa de licitação.',
                      'HOMOLOGO o resultado do concurso público para professor.',
                      'PORTARIA. Designa fiscais do contrato decorrente do pregão eletrônico 1/2026.',
                      'Contrato nº 1/2026, celebrado conforme homologação do pregão 2/2025.']:
            with self.subTest(texto=texto):
                self.assertIsNone(licitacao(texto))

    def test_sem_numero_nao_inventa_e_marca_modalidade_nao_lida(self):
        r = licitacao('AVISO DE LICITAÇÃO. OBJETO: aquisição de computadores.')
        self.assertIsNone(r['numero'])
        self.assertIsNone(r['modalidade'])

    def test_resultado_academico_com_mencao_distante_a_compras_nao_e_licitacao(self):
        self.assertIsNone(licitacao('RESULTADO FINAL DO CONCURSO PARA PROFESSOR. ' + 'Texto acadêmico. '*50
                                    + 'A referência administrativa menciona pregão eletrônico.'))

    def test_publisher_divergente_no_texto_nao_entra_na_secti(self):
        self.assertIsNone(licitacao('SECRETARIA DE ESTADO DE EDUCAÇÃO. HOMOLOGO a licitação '
                                    'na modalidade pregão eletrônico 1/2026.', entidade='secti'))
        self.assertIsNone(licitacao('Exoneração na Secretaria de Estado de Ciência e Tecnologia. '
                                    'SECRETARIA DE ESTADO DA CASA CIVIL. AUTORIZO a inexigibilidade '
                                    'de licitação para treinamento.', entidade='secti'))

    def test_trecho_e_processo_ficam_proximos_da_decisao(self):
        r = licitacao('Informação anterior SEI-260001/000099/2026. ' + 'Texto. '*200
                      + 'SECRETARIA DE ESTADO DE CIÊNCIA E TECNOLOGIA. PROCESSO SEI-260001/000001/2026. '
                        'HOMOLOGO o resultado do pregão eletrônico 1/2026.', entidade='secti')
        self.assertEqual(r['processo'], 'SEI-260001/000001/2026')
        self.assertNotIn('Informação anterior', r['trecho'])


class DefeitosConferenciaSectiTest(TestCase):
    """Casos reais achados na conferência com a planilha da SECTI (2026-10-23)."""

    def test_partes_nao_vazam_para_materia_seguinte(self):
        texto = ('INSTRUMENTO: Contrato SEGOV 004/2026. PARTES: Secretaria de Estado de Governo e '
                 'Avante Marketing e Logística LTDA. PROCURADORIA GERAL DO ESTADO ATOS DO '
                 'PROCURADOR-GERAL DE 01.07.2026 EXONERA FULANA, do cargo em comissão da '
                 'Secretaria de Estado de Ciência, Tecnologia e Inovação.')
        self.assertEqual(instrumentos(texto, date(2026, 7, 2), entidade='secti'), [])

    def test_prefere_numero_sei_quando_extrato_traz_dois_processos(self):
        texto = ('INSTRUMENTO: Contrato nº 002/2022. PARTES: Secretaria de Estado de Ciência, '
                 'Tecnologia e Inovação e Claro S/A. OBJETO: telefonia. '
                 'PROCESSO Nºs SEI-E-04/171/2021/2018 e 260016/000760/2021')
        r = instrumentos(texto, date(2022, 3, 10))
        self.assertEqual(r[0]['processo'], 'SEI-260016/000760/2021')


class ContratadaTest(TestCase):
    """Formatos reais do campo PARTES no DOERJ de 2026 (pessoas jurídicas; pessoa física fictícia)."""

    def casos(self, pares):
        for partes, esperado in pares:
            with self.subTest(partes=partes):
                self.assertEqual(contratada(partes), esperado)

    def test_marcador_depois_do_e(self):
        self.casos([
            ('Fundação Saúde do Estado do Rio de Janeiro e a empresa MEDKA DISTRIBUIDORA HOSPITALAR LTDA',
             'MEDKA DISTRIBUIDORA HOSPITALAR LTDA'),
            ('Estado do Rio de Janeiro, por intermédio da PROCURADORIA GERAL DO ESTADO/FUNPERJ, e a sociedade '
             'seguradora AXA SEGUROS S/A', 'AXA SEGUROS S/A'),
            ('FUNARJ E EMPRESA SELVÁTICA ACOES ARTISTICAS LTDA', 'SELVÁTICA ACOES ARTISTICAS LTDA'),
            ('Secretaria de Estado de Polícia Militar e a empresa: WES INDUSTRIA E COMÉRCIO LTDA',
             'WES INDUSTRIA E COMÉRCIO LTDA'),
            ('Departamento Geral de Ações Socioeducativas - DEGASE e o consórcio ARCHIVARIUS VI',
             'consórcio ARCHIVARIUS VI'),
        ])

    def test_e_dentro_do_nome_do_orgao_ou_da_empresa(self):
        self.casos([
            ('Secretaria de Estado de Esporte e Lazer (SEEL) e o Centro de Tecnologia de Informação e '
             'Comunicação do Estado do Rio de Janeiro - PRODERJ',
             'Centro de Tecnologia de Informação e Comunicação do Estado do Rio de Janeiro - PRODERJ'),
            ('Secretaria de Estado de Infraestrutura e Obras Públicas - SEIOP e LMG ENGENHARIA LTDA',
             'LMG ENGENHARIA LTDA'),
            ('EMPRESA DE ASSISTÊNCIA TÉCNICA E EXTENSÃO RURAL DO ESTADO DO RIO DE JANEIRO - EMATER-RIO e '
             'RIVAN CONSTRUÇÕES E SERVIÇOS LTDA', 'RIVAN CONSTRUÇÕES E SERVIÇOS LTDA'),
            ('SECRETARIA DE ESTADO DE DESENVOLVIMENTO SOCIAL E DIREITOS HUMANOS E A EMPRESA 3CORP TECHNOLOGY '
             'INFRAESTRUTURA TELECOM LTDA', '3CORP TECHNOLOGY INFRAESTRUTURA TELECOM LTDA'),
            ('Secretaria de Estado de Turismo e DOM PRODUCOES ARTISTICAS E EVENTOS LTDA',
             'DOM PRODUCOES ARTISTICAS E EVENTOS LTDA'),
            ('Secretaria de Estado da Polícia Militar e MARCELO E MARCIO REFRIGERACAO PARA AUTOS LTDA',
             'MARCELO E MARCIO REFRIGERACAO PARA AUTOS LTDA'),
            ('Secretaria de Estado de Governo e Avante Marketing e Logística LTDA',
             'Avante Marketing e Logística LTDA'),
            ('INSTITUTO VITAL BRAZIL S.A. e KASVI IMPORTAÇÃO E DISTRIBUIÇÃO DE PRODUTOS PARA LABORATÓRIOS LTDA',
             'KASVI IMPORTAÇÃO E DISTRIBUIÇÃO DE PRODUTOS PARA LABORATÓRIOS LTDA'),
            ('Fundação de Previdência Complementar do Estado do Rio de Janeiro - RJPrev e CS Brasil Frotas S.A',
             'CS Brasil Frotas S.A'),
        ])

    def test_corta_cnpj_qualificacao_e_papel(self):
        self.casos([
            ('SECRETARIA DE ESTADO DE POLÍCIA PENAL - SEPPEN e a empresa RIO VILLARES AUTO PEÇAS E ACESSÓRIOS '
             'LTDA., inscrita no CNPJ/MF sob o nº 36.516.854/0001-72', 'RIO VILLARES AUTO PEÇAS E ACESSÓRIOS LTDA'),
            ('SEPM e a DONEGATE DISTRIBUIDORA LTDA-ME. - CNPJ 03.326.125/0001-02', 'DONEGATE DISTRIBUIDORA LTDA-ME'),
            ('SEPM e a empresa DISTRIBUIÇÃO DE MEDICAMENTOS PAMED LTDA, 02.424.344/0001-53',
             'DISTRIBUIÇÃO DE MEDICAMENTOS PAMED LTDA'),
            ('Empresa de Obras Públicas do Estado do Rio de Janeiro - EMOP como contratante e a empresa '
             'VIX CONSTRUTORA LTDA como contratada', 'VIX CONSTRUTORA LTDA'),
            ('Estado do Rio de Janeiro, através da Secretaria de Estado de Saúde do Rio de Janeiro, e a empresa '
             'NATCOFARMA DO BRASIL LTDA (vencedora dos itens 01 e 02)', 'NATCOFARMA DO BRASIL LTDA'),
            ('FUNARJ E EMPRESA FULANA DE TAL ***.***.***-**', 'FULANA DE TAL'),
        ])

    def test_sem_nome_para_guardar(self):
        self.casos([(None, None), ('', None), ('FUNARJ E', None), ('FUNARJ e EMPRESÁRIO INDIVIDUAL', None),
                    ('FUNARJ E EMPRESA 45.141.042', None), ('FUNARJ', None)])


class CamposComNomeEmCaixaAltaTest(TestCase):
    """O nome da empresa em caixa alta colado ao rótulo seguinte era lido como parte do rótulo."""

    def test_nome_antes_do_rotulo_volta_para_o_campo_anterior(self):
        c = campos('INSTRUMENTO: 1º Termo Aditivo ao Contrato nº 525/2022. PARTES: Fundação Saúde do Estado '
                   'do Rio de Janeiro e a PEÇA OIL DISTRIBUIDORA LTDA OBJETO: prorrogação do prazo. PRAZO: 12 meses')
        self.assertEqual(c['PARTES'], 'Fundação Saúde do Estado do Rio de Janeiro e a PEÇA OIL DISTRIBUIDORA LTDA')
        self.assertEqual(c['OBJETO'], 'prorrogação do prazo')
        self.assertNotIn('PEÇA OIL DISTRIBUIDORA LTDA OBJETO', c)

    def test_rotulos_de_varias_palavras_continuam_inteiros(self):
        c = campos('INSTRUMENTO: Contrato nº 1/2026. DATA DA ASSINATURA: 01/02/2026. '
                   'VALOR TOTAL ESTIMADO: R$ 10,00. FUNDAMENTO DO ATO: Lei 14.133. PREGÃO ELETRÔNICO: 5/2026')
        self.assertEqual(set(c), {'INSTRUMENTO', 'DATA DA ASSINATURA', 'VALOR TOTAL ESTIMADO',
                                  'FUNDAMENTO DO ATO', 'PREGÃO ELETRÔNICO'})

    def test_instrumento_le_contratada_e_objeto_do_extrato_colado(self):
        r = instrumentos('INSTRUMENTO: Contrato nº 46/2026. PARTES: Secretaria de Estado de Polícia Militar e a '
                         'empresa BTG COMERCIAL CIRÚRGICO LTDA OBJETO: aquisição de insumos.', date(2026, 5, 1))
        self.assertEqual(contratada(r[0]['partes']), 'BTG COMERCIAL CIRÚRGICO LTDA')
        self.assertEqual(r[0]['objeto'], 'aquisição de insumos')


class CnpjTest(TestCase):
    def test_digitos_verificadores(self):
        self.assertTrue(cnpj_valido('29962016000167'))
        self.assertFalse(cnpj_valido('29962016000168'))
        self.assertFalse(cnpj_valido('11111111111111'))
        self.assertFalse(cnpj_valido('1234'))

    def test_le_formatado_ou_corrido_e_descarta_ocr_errado(self):
        t = 'CNPJ nº 29.962.016/0001-67 e CNPJ 39726824000189, repetido 29.962.016/0001-67, errado 12.345.678/0001-00'
        self.assertEqual(cnpjs(t), ['29962016000167', '39726824000189'])

    def test_nao_le_numero_de_processo_nem_pedaco_de_numero_maior(self):
        self.assertEqual(cnpjs('SEI-260001/000448/2024 e 129962016000167'), [])


class EmpresasLicitacaoTest(TestCase):
    def test_homologacao_em_favor_da_empresa(self):
        t = ('ADJUDICO e HOMOLOGO a licitação por Pregão Eletrônico nº 007/26, em favor da empresa '
             'ESPECIFARMA COMÉRCIO DE MEDICAMENTOS LTDA, perfazendo o valor total de R$ 108.828,00')
        self.assertEqual(empresas_licitacao(t), [{'nome': 'ESPECIFARMA COMÉRCIO DE MEDICAMENTOS LTDA', 'cnpj': None}])

    def test_dispensa_com_cnpj_ao_lado_do_nome(self):
        t = ('AUTORIZO a Dispensa de Licitação visando à contratação direta da empresa '
             'FURLAN EMPREENDIMENTOS E SERVIÇOS LTDA (CNPJ 39.726.824/0001-89), no valor de R$ 123.980,00')
        self.assertEqual(empresas_licitacao(t),
                         [{'nome': 'FURLAN EMPREENDIMENTOS E SERVIÇOS LTDA', 'cnpj': '39726824000189'}])

    def test_cnpj_com_digito_errado_fica_sem_cnpj(self):
        t = 'RATIFICO a despesa em favor da Empresa AGUAS DE CONDESSA inscrita no CNPJ 37.353.051/0001-00, para custear'
        self.assertEqual(empresas_licitacao(t), [{'nome': 'AGUAS DE CONDESSA', 'cnpj': None}])

    def test_varias_empresas_cada_uma_com_o_seu_cnpj(self):
        t = ('em favor da empresa ALFA LTDA, CNPJ 29.962.016/0001-67, e em favor da empresa BETA S.A, '
             'CNPJ 39.726.824/0001-89, no valor de')
        self.assertEqual([(e['nome'], e['cnpj']) for e in empresas_licitacao(t)],
                         [('ALFA LTDA', '29962016000167'), ('BETA S.A', '39726824000189')])

    def test_frase_corrida_de_delegacao_nao_vira_empresa(self):
        t = ('autorizar licitações, em favor da Corporação ou seus beneficiários, '
             'revisar e aprovar as informações do plano de contratações anual da secretaria')
        self.assertEqual(empresas_licitacao(t)[:0], [])
        self.assertTrue(all(len(e['nome'].split()) <= 3 for e in empresas_licitacao(t)))

    def test_aviso_sem_empresa_nao_inventa(self):
        self.assertEqual(empresas_licitacao('torna público o resultado do julgamento do Pregão nº 63/2026. A licitação restou FRACASSADA.'), [])


class EmpresaInstrumentoTest(TestCase):
    def test_nome_e_cnpj_das_partes(self):
        r = instrumentos('INSTRUMENTO: Contrato nº 46/2026. PARTES: Secretaria de Estado de Polícia Militar e a empresa '
                         'BTG COMERCIAL CIRÚRGICO LTDA, inscrita no CNPJ 29.962.016/0001-67 OBJETO: aquisição.', date(2026, 5, 1))
        e = empresa_instrumento(r[0])
        self.assertEqual((e['fonte'], e['papel'], e['nome'], e['cnpj'], e['origem_cnpj']),
                         ('instrumento', 'contratada', 'BTG COMERCIAL CIRÚRGICO LTDA', '29962016000167', 'texto'))

    def test_sem_cnpj_a_chave_e_o_nome_normalizado(self):
        self.assertEqual(nome_normalizado('Fundação  Getúlio Vargas, Ltda.'), 'fundacao getulio vargas ltda')
        self.assertIsNone(empresa_instrumento({'ordem': 0, 'partes': None}))


class CnpjDoContratanteTest(TestCase):
    """Defeito de 25/11/2026: o CNPJ do contratante, escrito antes, ia para a empresa."""

    def test_cnpj_e_o_que_vem_depois_do_nome_da_empresa(self):
        partes = ('FUNDAÇÃO SANTA CABRINI - FSC, CNPJ 29.962.016/0001-67, INSCRIÇÃO ESTADUAL nº 81.419.426 e a empresa '
                  'GLOBO COMÉRCIO DE INFORMÁTICA LTDA, CNPJ/MF sob o nº CNPJ 31.588.978/0001-40')
        e = empresa_instrumento({'ordem': 0, 'partes': partes})
        self.assertEqual((e['nome'], e['cnpj']), ('GLOBO COMÉRCIO DE INFORMÁTICA LTDA', '31588978000140'))

    def test_so_o_contratante_tem_cnpj_a_empresa_fica_sem(self):
        e = empresa_instrumento({'ordem': 0, 'partes': 'FUNDAÇÃO SANTA CABRINI, CNPJ 29.962.016/0001-67 e a empresa ALFA LTDA'})
        self.assertEqual((e['nome'], e['cnpj']), ('ALFA LTDA', None))


class LimparNomeEmpresaTest(TestCase):
    def test_tira_numero_de_instrumento_e_sigla_da_unidade(self):
        for entrada, esperado in [('05 2023 hurhc dbv comercio importacao e expor', 'dbv comercio importacao e expor'),
                                  ('13 2022 hurhc hunter cientifica comercial e s', 'hunter cientifica comercial e s'),
                                  ('nº 05/2023 HURHC DBV Comércio do Brasil LTDA', 'DBV Comércio do Brasil LTDA'),
                                  ('N 83 2022 HURHC CRISTALIA PRODUTOS LTDA', 'CRISTALIA PRODUTOS LTDA'),
                                  # primeira palavra com vogais é nome, não sigla: só sai o número
                                  ('05 2023 ALFA COMERCIO LTDA', 'ALFA COMERCIO LTDA'),
                                  # sigla seria tudo o que resta de distintivo: fica
                                  ('05 2023 BRT SERVICOS LTDA', 'BRT SERVICOS LTDA')]:
            self.assertEqual(limpar_nome_empresa(entrada), esperado, entrada)

    def test_tira_endereco_do_contratante(self):
        for entrada, esperado in [('13º andar, Centro/RJ, CEP 20.020-000, e VR BENEFÍCIOS E SERVIÇOS DE PROCESSAMENTO INSTITUIÇÃO DE PAGAMENTO S.A',
                                   'VR BENEFÍCIOS E SERVIÇOS DE PROCESSAMENTO INSTITUIÇÃO DE PAGAMENTO S.A'),
                                  ('13.º andar, Centro - Rio de Janeiro - RJ, e TRIVALE INSTITUIÇÃO DE PAGAMENTO LTDA',
                                   'TRIVALE INSTITUIÇÃO DE PAGAMENTO LTDA'),
                                  ('13 andar centro rio de janeiro rj e trivale instituicao de pagamento l', 'trivale instituicao de pagamento l'),
                                  ('ALFA LTDA, Rua das Flores, 10', 'ALFA LTDA'), ('ALFA LTDA, CEP 20000-000', 'ALFA LTDA'),
                                  ('BETA SERVICOS 5º andar', 'BETA SERVICOS'),
                                  ('7Lan Comércio e Serviços Ltda... Onde se lê', '7Lan Comércio e Serviços Ltda'),
                                  ('ASSESSORIA DE AUDITORIA INTERNA 20804943', 'ASSESSORIA DE AUDITORIA INTERNA')]:
            self.assertEqual(limpar_nome_empresa(entrada), esperado, entrada)

    def test_lixo_vira_none(self):
        for lixo in ['ltda', 'LTDA', 'contratacao', 'autarquia federal', 'publico de direito publico', 'servicos ltda', '05 (cinco) vagas',
                     '10 vagas', '', None,
                     '13 andar centro rio de janeiro rj']:
            self.assertIsNone(limpar_nome_empresa(lixo), lixo)

    def test_nome_bom_nao_muda(self):
        for bom in ['STRELLA SERVICOS LTDA', 'COINTE CLINICA INTEGRADA DE TERAPIAS LTDA', 'J L A AUTO MECANICA', 'URCA AMBIENTAL S A',
                    '3M DO BRASIL LTDA', '99 TAXIS DESENVOLVIMENTO DE SOFTWARES LTDA', '4 X 4 TERRAPLANAGEM CONSTRUÇÕES E SERVIÇOS LTDA',
                    '4ID MEDICOS ASSOCIADOS', '3F PARTICIPACOES LTDA', '682 SOLUCOES EM TECNOLOGIA LTDA-ME', 'CONSTRUTORA AVENIDA LTDA',
                    'DE SÁ SERVIÇOS LTDA', 'G.M.K LTDA', 'OI S/A', 'WEBTRIP', 'Consórcio Ad & To', 'Rioprevidência',
                    'CENTRAL DAS FLORES E DECORAÇÕES ALUGUEL DE PLANTAS E COMÉRCIO VAREJISTA DE FLORES E PLANTAS NATURAIS LTDA']:
            self.assertEqual(limpar_nome_empresa(bom), bom, bom)

    def test_unidade_militar_fragmento_antes_da_barra_e_artigo(self):
        for lixo in ['19º BPM', '26ºBPM', '3ª DPJM', '4º DPJM', '8º BPM', '8 BPM.', '5° GBM']:
            self.assertIsNone(limpar_nome_empresa(lixo), lixo)
        for entrada, esperado in [('ADOLESCÊNCIA/AL NETTO COMERCIAL E SERVIÇOS EIRELI-ME', 'AL NETTO COMERCIAL E SERVIÇOS EIRELI-ME'),
                                  ('ADOLESCÊNCIA/ LEMAN MEDICAMENTOS E CIA LTDA', 'LEMAN MEDICAMENTOS E CIA LTDA'),
                                  ('a EXTRACOR COMERCIO E SERVICOS LTDA', 'EXTRACOR COMERCIO E SERVICOS LTDA'),
                                  ('a RV CAIRES LTDA', 'RV CAIRES LTDA'), ('o RV CAIRES LTDA', 'RV CAIRES LTDA'),
                                  ('CLAROS/A', 'CLAROS/A'), ('A CLARO S/A', 'A CLARO S/A'), ('A.C COSTA CO', 'A.C COSTA CO'),
                                  ('A R3 ENGENHARIA', 'A R3 ENGENHARIA'), ('OI S/A', 'OI S/A'),
                                  ('BPM SERVICOS LTDA', 'BPM SERVICOS LTDA')]:
            self.assertEqual(limpar_nome_empresa(entrada), esperado, entrada)

    def test_extracao_usa_o_nome_limpo_e_descarta_o_lixo(self):
        e = empresa_instrumento({'ordem': 0, 'partes': 'HURHC e 05 2023 HURHC DBV COMERCIO E IMPORTACAO LTDA'})
        self.assertEqual((e['nome'], e['nome_normalizado']), ('DBV COMERCIO E IMPORTACAO LTDA', 'dbv comercio e importacao ltda'))
        # MEI: a razão social é a raiz do CNPJ + o nome; é empresa e fica (decisão de 26/11/2026)
        self.assertEqual(empresa_instrumento({'ordem': 0, 'partes': 'SECTI e 31.426.322 DÉBORAH DANTAS MONTES'})['nome'], '31.426.322 DÉBORAH DANTAS MONTES')
        self.assertEqual(limpar_nome_empresa('21.157.436 RINALDO BORGES ARAUJO'), '21.157.436 RINALDO BORGES ARAUJO')
        self.assertIsNone(limpar_nome_empresa('123.456 FULANO DE TAL'))   # 6 dígitos: pedaço de número, não é razão social
        # com CNPJ no texto a empresa existe: o nome original fica, como antes
        e = empresa_instrumento({'ordem': 0, 'partes': 'SECTI e 31.426.322 DÉBORAH DANTAS MONTES, CNPJ 11.444.777/0001-61'})
        self.assertEqual((e['nome'], e['cnpj']), ('31.426.322 DÉBORAH DANTAS MONTES', '11444777000161'))
        t = 'em favor da empresa 13 2022 HURHC HUNTER CIENTIFICA COMERCIAL LTDA, CNPJ 11.444.777/0001-61, objeto: papel.'
        self.assertEqual([(x['nome'], x['cnpj']) for x in empresas_licitacao(t)], [('HUNTER CIENTIFICA COMERCIAL LTDA', '11444777000161')])


class PrecoUnidadeTest(TestCase):
    def test_casos_reais(self):
        D = Decimal
        casos = [
            ('DECLARO a inexigibilidade e AUTORIZO a contratação direta para contratação de 1.500 (um mil e quinhentas) vagas para cada um '
             'dos quatro cursos, totalizando 6.000 (seis mil) vagas pagas, com previsão de bonificação de 200 (duzentas) vagas adicionais '
             'por curso, resultando em 6.800 (seis mil e oitocentas) vagas oferecidas, em favor da empresa EMPRESA FICTICIA S.A., '
             'no valor total de R$ 12.690.000,00 (doze milhões).', (6000, 'vaga', D('12690000.00'))),
            ('AUTORIZO a inexigibilidade a favor da empresa X LTDA, cujo objeto é contratação de 800 (oitocentas) vagas no Seminário '
             'on-line, no valor de R$ 1.272.512,00 ( um milhão ...)', (800, 'vaga', D('1272512.00'))),
            ('contratação de 4.050 (quatro mil e cinquenta)\ninscrições em três seminários, R$ 3.746.695,50', (4050, 'inscricao', D('3746695.50'))),
            ('contratação de 2.158 (duas mil,\ncento e cinquenta e oito) vagas, R$ 19.994.560,00', (2158, 'vaga', D('19994560.00'))),
            ('locação de imóvel comercial com 10 (dez) vagas de garagem, valor global de R$ 1.158.912,09', (None, None, None)),
            ('inscrição de Servidores no 32 Congresso, 26 horas, R$ 6.605,00', (None, None, None)),
            ('cujo objeto é Contratação de 7.200 (sete mil e duzentas) V - CRÉDITO: Art. 2º, R$ 5,00', (None, None, None)),
            ('contratação de 10 (vagas) vagas para a participação no curso, R$ 20.250,00', (10, 'vaga', D('20250.00'))),
            ('300 vagas para o curso A e 200 vagas para o curso B, R$ 1.000,00', (None, None, None)),
        ]
        for texto, esperado in casos:
            self.assertEqual(preco_unidade(texto), esperado, texto[:60])

    def test_corta_na_materia_seguinte(self):
        texto = 'x' * 200 + ' contratação de 5 vagas. PROCESSO Nº E-01/001/2026 contratação de 9 vagas, R$ 10,00'
        self.assertEqual(preco_unidade(texto), (None, None, None))  # R$ só na matéria seguinte


class PrecoUnidadeExtratoTest(TestCase):
    def test_extrato(self):
        D = Decimal
        v = 'R$ 1.272.512,00 (um milhão duzentos e setenta e dois mil)'
        self.assertEqual(preco_unidade_extrato('Contratação, por inexigibilidade de licitação, de 800 (oitocentas) inscrições de gestores e técnicos '
                                               'estaduais e municipais fluminenses, por meio do desenvolvimento e oferecimento de seminário on-line', v),
                         (800, 'inscricao', D('1272512.00')))
        for objeto in ('Locação do imóvel comercial, curso, com 25 (vinte e cinco) vagas de garagem',
                       'Concurso público para o provimento de 2000 vagas para o Curso de Formação de Soldados',
                       'Prorrogação dos prazos de vigência do Contrato nº 068/2022, relativo à contratação de 25 (vinte e cinco) vagas em curso',
                       'Fornecimento de 30 licenças de software para evento'):
            self.assertEqual(preco_unidade_extrato(objeto, v), (None, None, None), objeto)
        self.assertEqual(preco_unidade_extrato('curso com 10 vagas', None), (None, None, None))

    def test_instrumentos_traz_os_tres_campos(self):
        r = instrumentos('INSTRUMENTO: Contrato nº 001/2026. PARTES: SECTI e Empresa Fictícia. OBJETO: Contratação por inexigibilidade de 800 (oitocentas) '
                         'inscrições em seminário. VALOR: R$ 1.272.512,00. DATA DA ASSINATURA: 01/02/2026.', date(2026, 2, 5))
        self.assertEqual((r[0]['quantidade'], r[0]['unidade'], r[0]['valor_num']), (800, 'inscricao', Decimal('1272512.00')))
