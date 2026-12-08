from datetime import date
from unittest import TestCase

from tools.doerj_acordos import designacoes, extratos, ler_materia, parceiro, tipo_parceiro


class ExtratosTest(TestCase):
    def test_cooperacao_com_municipio_tira_a_parte_do_sistema(self):
        r = extratos('INSTRUMENTO: Termo de Cooperação Técnica. PARTES: Município de Cabo Frio e a Universidade '
                     'do Estado do Rio de Janeiro - UERJ. OBJETO: processo seletivo. PRAZO: 24 meses. '
                     'DATA DA ASSINATURA: 16/01/2026. PROCESSO: SEI-260006/061148/2025.', date(2026, 2, 19))
        self.assertEqual(len(r), 1)
        self.assertEqual((r[0]['parceiro'], r[0]['tipo_parceiro'], r[0]['municipio']),
                         ('Município de Cabo Frio', 'municipio', 'Cabo Frio'))
        self.assertEqual((r[0]['fim'], r[0]['processo']), (date(2028, 1, 16), 'SEI-260006/061148/2025'))

    def test_fora_estagio_doacao_nda_e_contrato(self):
        for inst, objeto in [('Convênio nº G039/2026', 'Concessão de estágio para alunos'),
                             ('Termo de Doação de Bens Móveis', 'Doação simples de bem'),
                             ('Acordo de Não Divulgação', 'Discussões técnicas'),
                             ('Contrato 37/2026', 'Serviços de impressão')]:
            texto = f'INSTRUMENTO: {inst}. PARTES: UENF e Prefeitura de Búzios. OBJETO: {objeto}.'
            self.assertEqual(extratos(texto, date(2026, 1, 1)), [], inst)

    def test_frase_de_abertura_e_nome_completo_da_vinculada_nao_viram_parceiro(self):
        p = ('Acordo de Cooperação Técnica que entre si celebram a FUNDAÇÃO CARLOS CHAGAS FILHO DE AMPARO À '
             'PESQUISA DO ESTADO DO RIO DE JANEIRO - FAPERJ e o MINISTÉRIO PÚBLICO DO ESTADO DO RIO DE JANEIRO - MPRJ')
        self.assertEqual(parceiro(p), 'MINISTÉRIO PÚBLICO DO ESTADO DO RIO DE JANEIRO - MPRJ')

    def test_communication_nao_e_municipio(self):
        self.assertEqual(tipo_parceiro('Indian Institute of Mass Communication'), 'ensino')
        self.assertEqual(tipo_parceiro('Município de Maricá'), 'municipio')

    def test_sociedade_anonima_mantem_o_sufixo(self):
        self.assertEqual(parceiro('UERJ e Brava Energia S.A.'), 'Brava Energia S.A.')


class DesignacoesTest(TestCase):
    def test_coordenador_de_convenio_com_municipio(self):
        r = designacoes('PORTARIA Nº 1142/2026 - NOMEIA FULANO, matr. nº 1, para exercer a função de '
                        'Coordenador Geral do Convênio entre a UERJ e a Prefeitura Municipal de Maricá. '
                        'Processo nº SEI-260006/020802/2026.')
        self.assertEqual([(x['parceiro'], x['municipio'], x['processo']) for x in r],
                         [('Prefeitura Municipal de Maricá', 'Maricá', 'SEI-260006/020802/2026')])

    def test_gestor_de_termo_com_numero_e_hifen(self):
        r = designacoes('para atuar como Gestor Executivo do TERMO DE COOPERAÇÃO TÉCNICA Nº 013/2025 - FUNDAÇÃO '
                        'DE APOIO À ESCOLA TÉCNICA - FAETEC E O MUNICIPIO DE MAGÉ, pelo período de vigência de 60 meses')
        self.assertEqual((r[0]['numero'], r[0]['municipio']), ('013/2025', 'Magé'))

    def test_coordenador_de_estagio_fica_fora(self):
        self.assertEqual(designacoes('Coordenador do Convênio de estágio entre a UERJ e a Prefeitura de Niterói. '), [])

    def test_extrato_nao_e_lido_como_portaria(self):
        self.assertEqual(ler_materia('INSTRUMENTO: Contrato nº 1/2026. PARTES: UERJ e Empresa. '
                                     'OBJETO: gestor do convênio entre a UERJ e o Município de X.', date(2026, 1, 1)), [])
