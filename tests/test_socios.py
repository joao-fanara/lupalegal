from unittest import TestCase

from tools.doerj_socios import normalizar_nome
from tools.receita_socios import socio_pf


class SociosTest(TestCase):
    def test_nome_normalizado_igual_ao_do_php(self):
        self.assertEqual(normalizar_nome('  José  da Silva-Júnior '), 'jose da silva junior')

    def test_so_pessoa_fisica(self):
        pf = ['11111111', '2', 'MARIA  SOUZA', '***123456**', '49', '20200115'] + [''] * 5
        pj = ['11111111', '1', 'HOLDING SA', '22.222.222/0001-22', '22', '20200115'] + [''] * 5
        self.assertEqual(socio_pf(pf, {'49': 'Sócio-Administrador'}), ('11111111', 'MARIA SOUZA', '***123456**', 'Sócio-Administrador', '2020-01-15'))
        self.assertIsNone(socio_pf(pj, {}))
