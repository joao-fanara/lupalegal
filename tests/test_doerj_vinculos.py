from unittest import TestCase
from unittest.mock import patch

from tools import doerj_vinculos
from tools.doerj_vinculos import LOCAL, aplicar


class Cursor:
    def __init__(self, antigos):
        self.antigos, self.sql, self.inseridos = antigos, [], []

    def __enter__(self):
        return self

    def __exit__(self, *a):
        return False

    def execute(self, sql, *args):
        self.sql.append(sql)

    def fetchall(self):
        return self.antigos

    def executemany(self, sql, linhas):
        if 'empresa_receita' in sql:
            self.inseridos = list(linhas)


class Conexao:
    def __init__(self, antigos=()):
        self.cur = Cursor(list(antigos))

    def cursor(self):
        return self.cur

    def commit(self):
        pass

    def rollback(self):
        pass


NOVOS = {'natureza': '2062', 'porte': '03', 'municipio_receita': '6001', 'municipio_ibge': 3304557,
         'municipio_nome': 'RIO DE JANEIRO', 'cep': '20040004', 'bairro': 'CENTRO', 'capital_social': 1500000.0}
BASE = {'raiz': '11111111', 'abertura': '2000-01-01', 'situacao': 'Ativa', 'uf': 'RJ', 'razao_social': 'X', 'cnae': '4120400'}


class AplicarLocalTest(TestCase):
    def rodar(self, empresas, antigos=()):
        c = Conexao(antigos)
        with patch.object(doerj_vinculos, 'conferir_cnpj_texto'):
            aplicar(c, {'empresas': empresas, 'vinculos': []}, '2026-10')
        return c.cur

    def test_grava_as_colunas_novas(self):
        cur = self.rodar([{**BASE, **NOVOS}])
        linha = cur.inseridos[0]
        self.assertEqual(linha[8:], tuple(NOVOS[k] for k in LOCAL))
        self.assertFalse([s for s in cur.sql if s.startswith('SELECT')])   # JSON novo: nada a preservar

    def test_json_antigo_nao_apaga_o_que_ja_existe(self):
        antigos = [('11111111',) + tuple(NOVOS[k] for k in LOCAL)]
        cur = self.rodar([BASE, {**BASE, 'raiz': '22222222'}], antigos)
        self.assertEqual(cur.inseridos[0][8:], tuple(NOVOS[k] for k in LOCAL))
        self.assertEqual(cur.inseridos[1][8:], (None,) * len(LOCAL))   # empresa que não existia: vazio

    def test_chave_presente_com_none_apaga(self):
        antigos = [('11111111',) + tuple(NOVOS[k] for k in LOCAL)]
        cur = self.rodar([{**BASE, **{k: None for k in LOCAL}}], antigos)
        self.assertEqual(cur.inseridos[0][8:], (None,) * len(LOCAL))

    def test_razao_social_com_cpf_sai_mascarada(self):
        cur = self.rodar([{**BASE, 'razao_social': 'FULANO DE TAL - CPF:111.444.777-35'}])
        self.assertEqual(cur.inseridos[0][4], 'FULANO DE TAL - CPF:***.***.***-**')
