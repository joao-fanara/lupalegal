import json
import unicodedata
from pathlib import Path
from unittest import TestCase, skipUnless

from tools.municipios_ibge import LISTA, ALIASES, codigo, faltas, ibge, norm, receita

ZIPS = Path('C:/projetos/dados-receita-cnpj/2026-10')


def estilo_receita(nome: str) -> str:
    """Como a Receita escreve: maiúsculas, sem acento."""
    return ''.join(c for c in unicodedata.normalize('NFD', nome.upper()) if unicodedata.category(c) != 'Mn')


class MunicipiosIbgeTest(TestCase):
    def test_lista_do_ibge_tem_5570_ou_mais_e_92_no_rj(self):
        lista = json.loads(LISTA.read_text(encoding='utf-8'))['municipios']
        self.assertGreaterEqual(len(lista), 5570)
        self.assertEqual(sum(1 for _, uf, _ in lista if uf == 'RJ'), 92)

    def test_rj_casa_completo_com_o_nome_na_grafia_da_receita(self):
        tabela = ibge()
        for i, uf, nome in json.loads(LISTA.read_text(encoding='utf-8'))['municipios']:
            if uf == 'RJ':
                esperado = nome if estilo_receita(nome) != 'PARATY' else 'Parati'   # a Receita escreve Parati
                self.assertEqual(codigo('RJ', estilo_receita(esperado), tabela), i, nome)

    def test_grafias_conhecidas(self):
        t = ibge()
        self.assertEqual(codigo('RJ', 'RIO DE JANEIRO', t), 3304557)
        self.assertEqual(codigo('RJ', 'PARATI', t), 3303807)
        self.assertEqual(codigo('SP', 'SANTA BARBARA DOESTE', t), 3545803)
        self.assertEqual(codigo('SP', "SANTA BARBARA D'OESTE", t), 3545803)

    def test_mesmo_nome_em_outra_uf_nao_vira_codigo_do_rj(self):
        t = ibge()
        self.assertIsNotNone(codigo('PB', 'BOM JESUS', t))
        self.assertIsNone(codigo('RJ', 'BOM JESUS', t))
        self.assertIsNone(codigo('RJ', 'EXTERIOR', t))

    def test_aliases_apontam_para_nomes_que_existem(self):
        t = ibge()
        for (uf, _), ibge_nome in ALIASES.items():
            self.assertIn((uf, ibge_nome), t)

    def test_norm(self):
        self.assertEqual(norm("Santa Bárbara d'Oeste"), norm('SANTA BARBARA DOESTE'))

    @skipUnless((ZIPS / 'Municipios.zip').exists(), 'sem a base da Receita local')
    def test_base_real_rj_completo_e_poucas_sobras(self):
        sem_ibge, sem_receita = faltas(receita(ZIPS), ibge())
        self.assertLessEqual(len(sem_ibge), 10)
        self.assertFalse([k for k in sem_receita if k[0] == 'RJ'])
