from unittest import TestCase

from tools.receita_razao import chave, resolver


def emp(raiz, razao):
    return [raiz, razao] + [''] * 5


def est(raiz, ordem, dv, matriz, situacao, uf='RJ'):
    c = [''] * 30
    c[0], c[1], c[2], c[3], c[5], c[19] = raiz, ordem, dv, matriz, situacao, uf
    return c


class ChaveTest(TestCase):
    def test_ignora_acento_pontuacao_e_espaco(self):
        self.assertEqual(chave('Comércio e Serviços S.A.'), 'COMERCIOESERVICOSSA')
        self.assertEqual(chave('COMERCIO E SERVICOS S/A'), 'COMERCIOESERVICOSSA')


class ResolverTest(TestCase):
    def resolver(self, alvos, empresas, estabs):
        return {r['nome_normalizado']: r for r in resolver(alvos, empresas, estabs)}

    def test_correspondencia_unica_devolve_o_cnpj_da_matriz(self):
        r = self.resolver({'alfa ltda': 'ALFA LTDA'}, [emp('11111111', 'ALFA LTDA'), emp('22222222', 'OUTRA LTDA')],
                          [est('11111111', '0002', '55', '2', '02'), est('11111111', '0001', '00', '1', '02')])
        self.assertEqual((r['alfa ltda']['cnpj'], r['alfa ltda']['criterio'], r['alfa ltda']['situacao']),
                         ('11111111000100', 'única', 'Ativa'))

    def test_homonimos_ficam_com_a_unica_ativa(self):
        r = self.resolver({'beta': 'BETA'}, [emp('11111111', 'BETA'), emp('22222222', 'BETA')],
                          [est('11111111', '0001', '00', '1', '08'), est('22222222', '0001', '00', '1', '02')])
        self.assertEqual((r['beta']['cnpj'], r['beta']['criterio']), ('22222222000100', 'única ativa'))

    def test_duas_ativas_ou_nenhuma_fica_sem_cnpj(self):
        r = self.resolver({'gama': 'GAMA'}, [emp('11111111', 'GAMA'), emp('22222222', 'GAMA')],
                          [est('11111111', '0001', '00', '1', '02'), est('22222222', '0001', '00', '1', '02')])
        self.assertEqual((r['gama']['cnpj'], r['gama']['criterio'], r['gama']['candidatos']), ('', 'ambígua', 2))

    def test_sem_correspondencia_e_sem_matriz(self):
        r = self.resolver({'delta': 'DELTA', 'eps': 'EPS'}, [emp('33333333', 'EPS')], [est('33333333', '0002', '00', '2', '02')])
        self.assertEqual((r['delta']['cnpj'], r['delta']['criterio']), ('', 'sem correspondência'))
        self.assertEqual((r['eps']['cnpj'], r['eps']['criterio']), ('', 'sem matriz'))

    def test_nomes_que_so_diferem_na_pontuacao_compartilham_o_resultado(self):
        r = self.resolver({'x sa': 'XINGU S.A.', 'x s a': 'XINGU S/A'}, [emp('44444444', 'XINGU S.A.')], [est('44444444', '0001', '00', '1', '02')])
        self.assertEqual({r['x sa']['cnpj'], r['x s a']['cnpj']}, {'44444444000100'})

    def test_sufixo_de_porte_so_vale_se_o_nome_inteiro_nao_existir(self):
        r = self.resolver({'a ltda epp': 'ACME LTDA EPP', 'b ltda me': 'BRAVO LTDA ME'},
                          [emp('11111111', 'ACME LTDA'), emp('22222222', 'BRAVO LTDA ME'), emp('33333333', 'BRAVO LTDA')],
                          [est('11111111', '0001', '00', '1', '02'), est('22222222', '0001', '00', '1', '02'),
                           est('33333333', '0001', '00', '1', '02')])
        self.assertEqual((r['a ltda epp']['cnpj'], r['a ltda epp']['criterio']), ('11111111000100', 'única (sem ME/EPP)'))
        self.assertEqual((r['b ltda me']['cnpj'], r['b ltda me']['criterio']), ('22222222000100', 'única'))



class SegundaPassadaTest(TestCase):
    """Nome sujo pela leitura do extrato: CNPJ achado depois de limpar ou por palavras é sempre 'aproximada'."""

    def resolver(self, alvos, empresas, estabs):
        return {r['nome_normalizado']: r for r in resolver(alvos, empresas, estabs)}

    def test_limpar_tira_o_que_a_leitura_colou(self):
        from tools.receita_razao import limpar
        self.assertEqual(limpar('hospinova distribuidora de produtos ltda aquisicao medicamentos'), 'HOSPINOVA DISTRIBUIDORA DE PRODUTOS LTDA')
        self.assertEqual(limpar('a empresa tarea gerenciamento ltda'), 'TAREA GERENCIAMENTO LTDA')
        self.assertEqual(limpar('n 83 2022 hurhc cristalia produtos ltda'), 'CRISTALIA PRODUTOS LTDA')
        self.assertEqual(limpar('05/2023/HURHC. DBV Comércio do Brasil LTDA'), 'DBV COMERCIO DO BRASIL LTDA')
        self.assertEqual(limpar('3D PROJETOS LTDA'), '3D PROJETOS LTDA')
        self.assertEqual(limpar('65.736.606 JOSE DA SILVA'), '65.736.606 JOSE DA SILVA')
        self.assertEqual(limpar('assessoria de auditoria interna 20804943'), 'ASSESSORIA DE AUDITORIA INTERNA')

    def test_nome_limpo_acha_e_marca_aproximada(self):
        r = self.resolver({'h': 'hospinova distribuidora ltda aquisicao de luvas'}, [emp('11111111', 'HOSPINOVA DISTRIBUIDORA LTDA')],
                          [est('11111111', '0001', '00', '1', '02')])
        self.assertEqual((r['h']['cnpj'], r['h']['criterio'], r['h']['origem']), ('11111111000100', 'única (nome limpo)', 'aproximada'))

    def test_mesmas_palavras_em_outra_ordem_e_forma_juridica(self):
        r = self.resolver({'p': 'Comércio de Papéis Alfa Ltda'}, [emp('22222222', 'ALFA COMERCIO PAPEIS EIRELI')],
                          [est('22222222', '0001', '00', '1', '02')])
        self.assertEqual((r['p']['cnpj'], r['p']['criterio'], r['p']['origem']), ('22222222000100', 'única (mesmas palavras)', 'aproximada'))

    def test_nome_exato_continua_razao(self):
        r = self.resolver({'a': 'ALFA PAPEIS LTDA'}, [emp('33333333', 'ALFA PAPEIS LTDA')], [est('33333333', '0001', '00', '1', '02')])
        self.assertEqual(r['a']['origem'], 'razao')

    def test_nome_que_sobra_curto_nao_casa_com_qualquer_um(self):
        r = self.resolver({'m': 'ME CONSTRUCOES LTDA aquisicao'}, [emp('44444444', 'CONSTRUCOES LTDA')], [est('44444444', '0001', '00', '1', '02')])
        self.assertEqual((r['m']['cnpj'], r['m']['criterio']), ('', 'sem correspondência'))

    def test_mesmas_palavras_com_duas_empresas_fica_ambigua(self):
        r = self.resolver({'p': 'Papéis Alfa Ltda'}, [emp('55555555', 'ALFA PAPEIS EIRELI'), emp('66666666', 'PAPEIS ALFA SA')],
                          [est('55555555', '0001', '00', '1', '02'), est('66666666', '0001', '00', '1', '02')])
        self.assertEqual((r['p']['cnpj'], r['p']['criterio']), ('', 'ambígua (mesmas palavras)'))


class NomeSemPalavraDistintivaTest(TestCase):
    def test_lixo_da_leitura_nao_casa_com_empresa_chamada_ltda(self):
        r = {x['nome_normalizado']: x for x in resolver({'ltda': 'LTDA', 'me': 'M.E.'}, [emp('07811144', 'LTDA'), emp('1', 'ME')],
                                                       [est('07811144', '0001', '00', '1', '02'), est('1', '0001', '00', '1', '02')])}
        self.assertEqual((r['ltda']['cnpj'], r['ltda']['criterio'], r['me']['cnpj']), ('', 'sem correspondência', ''))


class EireliEMeiTest(TestCase):
    def resolver(self, alvos, empresas, estabs):
        return {r['nome_normalizado']: r for r in resolver(alvos, empresas, estabs)}

    def test_eirelli_equivale_a_eireli(self):
        from tools.receita_razao import limpar, palavras
        self.assertEqual(chave('ALFA PAPEIS EIRELLI'), chave('ALFA PAPEIS EIRELI'))
        self.assertEqual(palavras('Alfa Papeis Eirelli'), palavras('ALFA PAPEIS EIRELI'))
        self.assertEqual(limpar('alfa papeis eirelli aquisicao de luvas'), 'ALFA PAPEIS EIRELI')
        r = self.resolver({'p': 'PAPEIS ALFA EIRELLI LTDA'}, [emp('22222222', 'ALFA COMERCIO PAPEIS EIRELI'), emp('1', 'X')],
                          [est('22222222', '0001', '00', '1', '02')])
        self.assertEqual(r['p']['cnpj'], '')   # palavras diferentes (COMERCIO): só prova que EIRELLI não vira palavra
        r = self.resolver({'p': 'PAPEIS ALFA EIRELLI'}, [emp('22222222', 'ALFA PAPEIS LTDA')], [est('22222222', '0001', '00', '1', '02')])
        self.assertEqual((r['p']['cnpj'], r['p']['criterio']), ('22222222000100', 'única (mesmas palavras)'))

    def test_mei_com_a_raiz_no_nome(self):
        estabs = [est('15549560', '0001', '55', '1', '02'), est('26549560', '0001', '55', '1', '02')]
        for nome in ('15 549 560 MARIA DA SILVA', '15.549.560 MARIA DA SILVA'):
            r = self.resolver({'m': nome}, [emp('15549560', '15549560 MARIA DA SILVA')], estabs)
            self.assertEqual((r['m']['cnpj'], r['m']['criterio'], r['m']['origem']),
                             ('15549560000155', 'única (MEI, raiz no nome)', 'razao'), nome)

    def test_mei_com_nome_diferente_ou_sem_matriz_nao_vale(self):
        estabs = [est('15549560', '0001', '55', '1', '02')]
        r = self.resolver({'m': '15.549.560 MARIA DA SILVA'}, [emp('15549560', '15549560 JOANA SOUZA')], estabs)
        self.assertEqual(r['m']['cnpj'], '')
        r = self.resolver({'m': '15.549.560 MARIA DA SILVA'}, [emp('15549560', '15549560 MARIA DA SILVA')],
                          [est('15549560', '0002', '00', '2', '02')])
        self.assertEqual(r['m']['cnpj'], '')
