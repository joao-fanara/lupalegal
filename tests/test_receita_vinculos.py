from unittest import TestCase

from tools.receita_vinculos import cnaes_da_linha, contatos, razao_social_mascarada, socios, vinculos


def est(raiz, logradouro='RUA A', numero='10', compl='', cep='20000000', ddd='21', tel='22223333', email=''):
    c = [''] * 30
    c[0], c[13], c[14], c[15], c[16], c[18], c[21], c[22], c[27] = raiz, 'RUA', logradouro, numero, compl, cep, ddd, tel, email
    return c


class ContatosTest(TestCase):
    def test_razao_social_com_cpf_e_mascarada(self):
        self.assertEqual(razao_social_mascarada('FULANO DE TAL - CPF:111.444.777-35'), 'FULANO DE TAL - CPF:***.***.***-**')
        self.assertIsNone(razao_social_mascarada(None))

    def test_endereco_telefone_email_normalizados(self):
        k = contatos(est('1', 'Praça São João', '10', 'sala 2', '20.000-000', '21', '2222-3333', 'X@Y.COM '))
        self.assertEqual(k['endereco'], {'RUA PRACA SAO JOAO|10|SALA 2|20000000'})
        self.assertEqual(k['telefone'], {'2122223333'})
        self.assertEqual(k['email'], {'x@y.com'})

    def test_sem_numero_e_telefone_de_mentira_nao_contam(self):
        k = contatos(est('1', numero='S/N', tel='00000000'))
        self.assertEqual((k['endereco'], k['telefone']), (set(), set()))


class CnaesTest(TestCase):
    def test_principal_e_secundarios_sem_repeticao_e_sem_lixo(self):
        c = [''] * 13
        c[11], c[12] = '8230001', '8599604, 7500100,8230001,,abc'
        self.assertEqual(sorted(cnaes_da_linha(c)), ['7500100', '8230001', '8599604'])
        self.assertEqual(cnaes_da_linha([''] * 13), set())


class SociosTest(TestCase):
    def test_pessoa_fisica_por_nome_e_cpf_mascarado_e_pj_pela_raiz(self):
        self.assertEqual(socios(['1', '2', 'José da Silva', '***123456**'] + [''] * 7)[0], 'pf:JOSE DA SILVA|***123456**')
        self.assertEqual(socios(['1', '1', 'HOLDING SA', '11.222.333/0001-44'] + [''] * 7)[0], 'pj:11222333')


class VinculosTest(TestCase):
    def chaves(self, **kw):
        base = {'socio': set(), 'endereco': set(), 'telefone': set(), 'email': set()}
        return {r: {**base, **{t: set(v) for t, v in tipos.items()}} for r, tipos in kw.items()}

    def test_socio_em_comum_e_sociedade(self):
        ch = self.chaves(a={'socio': ['pf:ANA|***1**']}, b={'socio': ['pf:ANA|***1**', 'pj:c']}, c={})
        p = vinculos(ch, {})
        self.assertEqual(p[('a', 'b')], {'socio': {'pf:ANA|***1**'}})
        self.assertEqual(p[('b', 'c')], {'sociedade': {'pj:c'}})
        self.assertNotIn(('a', 'c'), p)

    def test_contato_repetido_em_muitas_empresas_nao_conta(self):
        ch = self.chaves(a={'telefone': ['21999'], 'endereco': ['contabil']}, b={'telefone': ['21999'], 'endereco': ['contabil']})
        p = vinculos(ch, {'telefone:21999': 2, 'endereco:contabil': 11}, limite=10)
        self.assertEqual(p[('a', 'b')], {'telefone': {'21999'}})

    def test_filiais_da_mesma_raiz_nao_formam_par(self):
        self.assertEqual(vinculos(self.chaves(a={'email': ['x@y']}), {}), {})


class ExplicarTest(TestCase):
    def test_detalhe_da_area_restrita(self):
        from tools.receita_vinculos import explicar
        nomes = {'pf:ANA|***1**': 'ANA (CPF ***1**)', 'pj:b': 'BETA (CNPJ b)'}
        qual = {('a', 'pf:ANA|***1**'): 'Sócio-Administrador', ('b', 'pf:ANA|***1**'): 'Sócio', ('a', 'pj:b'): 'Sócio'}
        self.assertEqual(explicar('socio', 'pf:ANA|***1**', 'a', 'b', nomes, qual), 'ANA (CPF ***1**): Sócio-Administrador em a; Sócio em b')
        self.assertEqual(explicar('sociedade', 'pj:b', 'a', 'b', nomes, qual), 'b é sócia de a (Sócio)')
        self.assertEqual(explicar('endereco', 'RUA A|10||20000000', 'a', 'b', nomes, qual), 'RUA A, 10, , 20000000')


class LocalTest(TestCase):
    def test_municipio_cep_bairro_da_matriz_com_ibge(self):
        from tools.municipios_ibge import ibge
        from tools.receita_vinculos import local
        m = [''] * 30
        m[17], m[18], m[19], m[20] = '  CENTRO   NORTE ', '20.040-004', 'RJ', '6001'
        r = local(m, {'6001': 'RIO DE JANEIRO'}, ibge())
        self.assertEqual(r, {'municipio_receita': '6001', 'municipio_nome': 'RIO DE JANEIRO', 'municipio_ibge': 3304557,
                             'cep': '20040004', 'bairro': 'CENTRO NORTE'})

    def test_sem_municipio_cep_invalido_e_nome_fora_do_ibge(self):
        from tools.municipios_ibge import ibge
        from tools.receita_vinculos import local
        m = [''] * 30
        m[18], m[19] = '00000000', 'RJ'
        vazio = local(m, {}, ibge())
        self.assertEqual(vazio, {'municipio_receita': None, 'municipio_nome': None, 'municipio_ibge': None, 'cep': None, 'bairro': None})
        m[19], m[20] = 'EX', '9707'
        r = local(m, {'9707': 'EXTERIOR'}, ibge())
        self.assertEqual((r['municipio_nome'], r['municipio_ibge']), ('EXTERIOR', None))


class CapitalTest(TestCase):
    def test_capital_com_virgula_decimal_vazio_e_ilegivel(self):
        from tools.receita_vinculos import capital
        self.assertEqual(capital('1000,00'), 1000.0)
        self.assertEqual(capital(' 2500000,50 '), 2500000.5)
        self.assertEqual(capital('0,00'), 0.0)
        self.assertIsNone(capital(''))
        self.assertIsNone(capital('abc'))
