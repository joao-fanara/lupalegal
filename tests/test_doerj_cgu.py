import tempfile
import zipfile
from pathlib import Path
from unittest import TestCase

import tools.doerj_cgu as cgu

CAB = ('CADASTRO;CÓDIGO DA SANÇÃO;TIPO DE PESSOA;CPF OU CNPJ DO SANCIONADO;NOME DO SANCIONADO;CATEGORIA DA SANÇÃO;'
       'DATA INÍCIO SANÇÃO;DATA FINAL SANÇÃO;DATA PUBLICAÇÃO;ÓRGÃO SANCIONADOR;UF ÓRGÃO SANCIONADOR;VALOR DA MULTA')


class CguTest(TestCase):
    def test_cpf_vira_mascara_da_receita(self):
        self.assertEqual(cgu.mascarar_cpf('123.456.789-01'), '***456789**')
        self.assertIsNone(cgu.mascarar_cpf('1234'))

    def test_registros_sem_cpf_completo_e_sem_cnpj_invalido(self):
        linhas = [
            {'TIPO DE PESSOA': 'J', 'CPF OU CNPJ DO SANCIONADO': '29.962.016/0001-67', 'NOME DO SANCIONADO': 'ALFA  LTDA',
             'CATEGORIA DA SANÇÃO': 'Inidoneidade', 'DATA INÍCIO SANÇÃO': '01/02/2026', 'DATA FINAL SANÇÃO': '', 'VALOR DA MULTA': '1.234,50'},
            {'TIPO DE PESSOA': 'F', 'CPF OU CNPJ DO SANCIONADO': '12345678901', 'NOME DO SANCIONADO': 'Fulana de Tal',
             'NÚMERO DO PROCESSO': '123.456.789-01', 'ÓRGÃO SANCIONADOR': 'TCU'},
            {'TIPO DE PESSOA': 'J', 'CPF OU CNPJ DO SANCIONADO': '29962016000168', 'NOME DO SANCIONADO': 'CNPJ ERRADO'},
            {'TIPO DE PESSOA': 'F', 'CPF OU CNPJ DO SANCIONADO': '', 'NOME DO SANCIONADO': 'SEM CPF'},
        ]
        r = cgu.registros(linhas, 'CEIS')
        self.assertEqual(len(r), 2)
        self.assertEqual(r[0][3:6], ('29962016000167', None, 'ALFA LTDA'))
        self.assertEqual((r[0][8], r[0][9], r[0][-1]), ('2026-02-01', None, 1234.5))
        self.assertEqual(r[1][3:5], (None, '***456789**'))
        self.assertNotIn('12345678901', repr(r))
        self.assertNotIn('789-01', repr(r))       # o processo que trazia o CPF some
        self.assertIn('TCU', r[1])

    def test_zip_pequeno_ou_sem_cabecalho_e_recusado(self):
        with tempfile.TemporaryDirectory() as d:
            zp = Path(d) / 'cnep.zip'
            with zipfile.ZipFile(zp, 'w') as z:
                z.writestr('20261125_CNEP.csv', (CAB + '\n' + 'CNEP;1;J;29962016000167;ALFA;Multa;01/01/2026;;;CGU;;').encode('latin-1'))
            with self.assertRaises(ValueError):
                cgu.abrir(zp, 'CNEP')   # 1 linha, mínimo 300
            ruim = Path(d) / 'ceis.zip'
            ruim.write_bytes(b'<html>erro</html>')
            with self.assertRaises(ValueError):
                cgu.abrir(ruim, 'CEIS')

    def test_zip_valido_abre_com_a_data_do_nome(self):
        with tempfile.TemporaryDirectory() as d:
            zp = Path(d) / 'cnep.zip'
            corpo = '\n'.join([CAB] + ['CNEP;1;J;29962016000167;ALFA;Multa;01/01/2026;;;CGU;;'] * 300)
            with zipfile.ZipFile(zp, 'w') as z:
                z.writestr('20261125_CNEP.csv', corpo.encode('latin-1'))
            linhas, quando = cgu.abrir(zp, 'CNEP')
            self.assertEqual((len(linhas), quando), (300, '2026-11-25'))
