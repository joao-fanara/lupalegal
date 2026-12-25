"""Regressões sintéticas TCU: falhas da consulta e comparabilidade de unidade.
Sem chave, rede, banco, modelo ou dados reais; não é validação jurídica.
"""
import io
import unittest
import urllib.error
from decimal import Decimal as D
from unittest import mock

from tools import doerj_ceis as ceis
from tools.doerj_siga_itens import precos, suspeita_unidade

URL = 'https://example.invalid/ceis'
KEY = 'FICTICIA'
CNPJ = '90.000.009/0001-95'


class ConsultaCeis(unittest.TestCase):
    def test_resposta_vazia_valida(self):
        with mock.patch.object(ceis.urllib.request, 'urlopen', return_value=io.BytesIO(b'[]')):
            self.assertEqual(ceis._get(URL, KEY), [])

    def test_http_nao_vira_ausencia(self):
        for code in (401, 403, 429, 500):
            with self.subTest(code=code), mock.patch.object(ceis.urllib.request, 'urlopen',
                     side_effect=urllib.error.HTTPError(URL, code, 'erro sintético', None, None)), \
                     mock.patch.object(ceis.time, 'sleep'):
                with self.assertRaises(ceis.CeisErro):
                    ceis._get(URL, KEY)

    def test_rede_indisponivel_nao_vira_ausencia(self):
        with mock.patch.object(ceis.urllib.request, 'urlopen', side_effect=urllib.error.URLError('rede')), \
                mock.patch.object(ceis.time, 'sleep'):
            with self.assertRaises(ceis.CeisErro):
                ceis._get(URL, KEY)

    def test_formato_invalido_nao_vira_ausencia(self):
        for payload in (b'{"message":"erro"}', b'{erro', b'["\xff"]'):
            with self.subTest(payload=payload), mock.patch.object(ceis.urllib.request, 'urlopen',
                     return_value=io.BytesIO(payload)):
                with self.assertRaises(ceis.CeisErro):
                    ceis._get(URL, KEY)

    def test_segunda_base_com_falha_nao_retorna_ausencia(self):
        with mock.patch.object(ceis, '_get', side_effect=[[], ceis.CeisErro('falha na segunda base')]), \
                mock.patch.object(ceis.time, 'sleep'):
            with self.assertRaises(ceis.CeisErro):
                ceis.consultar(CNPJ, chave=KEY)

    def test_limite_paginas_cheio_nao_retorna_lote_parcial(self):
        with mock.patch.object(ceis, '_get', return_value=[{"sancionado":{"codigoFormatado":CNPJ}}] * 15) as get, \
                mock.patch.object(ceis.time, 'sleep'):
            with self.assertRaises(ceis.CeisErro):
                ceis.consultar(CNPJ, bases=('ceis',), chave=KEY)
            self.assertEqual(get.call_count, 40)

    def test_ultima_pagina_incompleta_fecha_consulta(self):
        with mock.patch.object(ceis, '_get', side_effect=[[{"sancionado":{"codigoFormatado":CNPJ}}]*15, []]) as get, \
                mock.patch.object(ceis.time, 'sleep'):
            self.assertEqual(len(ceis.consultar(CNPJ, bases=('ceis',), chave=KEY)), 15)
            self.assertEqual(get.call_count, 2)


class ComparabilidadePreco(unittest.TestCase):
    def test_minimo_por_compras_distintas(self):
        rows = [(1, 'A', 5, 2026, D('100'), D('1')), (2, 'A', 5, 2026, D('100'), D('1')),
                (3, 'B', 5, 2026, D('200'), D('1'))]
        self.assertEqual(precos(rows), [])
        rows[1] = (2, 'C', 5, 2026, D('100'), D('1'))
        self.assertEqual(len(precos(rows)), 3)

    def test_limites_inclusivos_e_fora_do_intervalo(self):
        for tipo in (float, D):
            for r in ('8.5', '11.5', '0.085', '0.115', '85', '115', '850', '1150'):
                with self.subTest(tipo=tipo.__name__, r=r):
                    self.assertTrue(suspeita_unidade(tipo(r)))
            for r in ('8.49', '11.51', '0.0849', '0.1151'):
                with self.subTest(tipo=tipo.__name__, r=r):
                    self.assertFalse(suspeita_unidade(tipo(r)))


if __name__ == '__main__':
    unittest.main()
