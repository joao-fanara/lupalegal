from unittest import TestCase

from tools.doerj_confirmar_cnpj import anteriores_a_abertura, confirmar, maioria_siga, mesmo_nome

# 11.444.777/0001-61 e 29.962.016/0001-67 são CNPJs válidos (mesma raiz = 8 primeiros dígitos).
APROX = {'alfa comercio': '11444777000161', 'beta servicos': '29962016000167', 'gama': '39726824000189'}


class ConfirmarTest(TestCase):
    def test_confirma_pelo_mesmo_processo_e_mesma_raiz_no_siga(self):
        r = confirmar({'alfa comercio': '11444777000161'}, {'alfa comercio': {'260002000123': 'SEI-260002/000123/2023'}},
                      {'260002000123': {'11444777'}}, lambda nn: [])
        self.assertEqual(r, {'alfa comercio': 'mesmo processo no SIGA: SEI-260002/000123/2023'})

    def test_mesmo_processo_com_outra_raiz_nao_confirma(self):
        r = confirmar({'alfa comercio': '11444777000161'}, {'alfa comercio': {'260002000123': 'SEI-260002/000123/2023'}},
                      {'260002000123': {'29962016'}}, lambda nn: [])
        self.assertEqual(r, {})

    def test_confirma_pelo_cnpj_da_mesma_raiz_no_texto_da_materia(self):
        # filial (0002) da mesma raiz também prova; o CNPJ do texto tem de ter dígitos verificadores válidos
        textos = {'beta servicos': [('A1', 'contrato com BETA SERVICOS, CNPJ 29.962.016/0002-48.'), ('A2', 'sem cnpj')]}
        r = confirmar({'beta servicos': '29962016000167'}, {}, {}, lambda nn: textos.get(nn, []))
        self.assertEqual(r, {'beta servicos': 'CNPJ no texto da matéria A1'})

    def test_cnpj_invalido_ou_de_outra_raiz_no_texto_nao_confirma(self):
        textos = {'gama': [('A1', 'CNPJ 39.726.824/0001-00'), ('A2', 'CNPJ 11.444.777/0001-61')]}
        self.assertEqual(confirmar({'gama': '39726824000189'}, {}, {}, lambda nn: textos[nn]), {})

    def test_siga_tem_prioridade_e_texto_so_e_lido_se_preciso(self):
        lidos = []

        def textos(nn):
            lidos.append(nn)
            return []
        confirmar({'alfa comercio': '11444777000161', 'gama': '39726824000189'},
                  {'alfa comercio': {'1': 'P1'}}, {'1': {'11444777'}}, textos)
        self.assertEqual(lidos, ['gama'])


class MesmoNomeTest(TestCase):
    A, B, C = '11444777000161', '11444777000242', '29962016000167'

    def test_confirma_com_o_mais_frequente_e_marca_mesmo_processo(self):
        r, amb = mesmo_nome({'x': [(self.B, 'a1', '1'), (self.B, 'a2', '2'), (self.A, 'a3', '3'), (None, 'a4', '1')]})
        self.assertEqual((r, amb), ({'x': (self.B, 'mesmo nome com CNPJ no texto do Diário (3 publicações, mesmo processo)')}, 0))

    def test_empate_fica_com_o_menor_cnpj_e_sem_processo_comum(self):
        r, _ = mesmo_nome({'x': [(self.B, 'a1', ''), (self.A, 'a2', ''), (None, 'a3', '')]})
        self.assertEqual(r, {'x': (self.A, 'mesmo nome com CNPJ no texto do Diário (2 publicações)')})

    def test_raiz_diferente_e_ambigua_e_nome_sem_lacuna_nao_entra(self):
        r, amb = mesmo_nome({'x': [(self.A, 'a1', ''), (self.C, 'a2', ''), (None, 'a3', '')],
                             'y': [(self.A, 'a1', '')], 'z': [(None, 'a1', '')]})
        self.assertEqual((r, amb), ({}, 1))


class MaioriaSigaTest(TestCase):
    A, A2, B = '11444777000161', '11444777000242', '29962016000167'

    def roda(self, procs, siga):
        return maioria_siga({'x': set(procs)}, {d: set(c) for d, c in siga.items()})

    def test_3_de_4_confirma(self):
        r, e = self.roda('1234', {'1': [self.A], '2': [self.A], '3': [self.A], '4': [self.B]})
        self.assertEqual((r, e), ({'x': (self.A, 'mesmo CNPJ no SIGA em 3 de 4 processos da empresa')}, 0))

    def test_2_de_3_nao_confirma_por_falta_de_3(self):
        self.assertEqual(self.roda('123', {'1': [self.A], '2': [self.A]}), ({}, 0))

    def test_3_de_6_nao_e_maioria(self):
        self.assertEqual(self.roda('123456', {'1': [self.A], '2': [self.A], '3': [self.A]}), ({}, 0))

    def test_empate_no_topo_nao_confirma(self):
        r = self.roda('12345', {'1': [self.A, self.B], '2': [self.A, self.B], '3': [self.A, self.B], '4': [], '5': []})
        self.assertEqual(r, ({}, 1))

    def test_cnpj_mais_frequente_da_raiz_e_desempate_pelo_menor(self):
        r, _ = self.roda('1234', {'1': [self.A2], '2': [self.A2], '3': [self.A], '4': [self.A]})
        self.assertEqual(r['x'][0], self.A)   # 2 a 2: o menor
        r, _ = self.roda('1234', {'1': [self.A2], '2': [self.A2], '3': [self.A2], '4': [self.A]})
        self.assertEqual(r['x'][0], self.A2)


class AnterioresAAberturaTest(TestCase):
    LIG = {'iebas': '90000004000100'}

    def test_publicado_antes_da_abertura_desfaz_com_criterio(self):
        r = anteriores_a_abertura({'iebas': '2019-09-09'}, {'90000004': '2021-06-21'}, self.LIG)
        self.assertEqual(r, {'iebas': 'aberta em 21/06/2021, depois da 1ª publicação do nome em 09/09/2019'})

    def test_publicado_depois_da_abertura_fica(self):
        self.assertEqual(anteriores_a_abertura({'iebas': '2022-01-01'}, {'90000004': '2021-06-21'}, self.LIG), {})

    def test_sem_abertura_conhecida_fica(self):
        self.assertEqual(anteriores_a_abertura({'iebas': '2019-09-09'}, {}, self.LIG), {})

    def test_consorcio_fica_mesmo_publicado_antes_da_abertura(self):
        r = anteriores_a_abertura({'consorcio muv': '2019-09-09'}, {'90000004': '2021-06-21'}, {'consorcio muv': '90000004000100'})
        self.assertEqual(r, {})

    def test_sem_instrumento_anterior_fica(self):
        # só a licitação é anterior à abertura: a consulta não traz o nome em `primeiras`
        self.assertEqual(anteriores_a_abertura({}, {'90000004': '2021-06-21'}, self.LIG), {})

    def test_mesmo_dia_da_abertura_fica(self):
        self.assertEqual(anteriores_a_abertura({'iebas': '2021-06-21'}, {'90000004': '2021-06-21'}, self.LIG), {})
