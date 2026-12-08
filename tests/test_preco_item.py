"""Prova a medição de preço por item (tools/doerj_preco_item.py).

Sem zip e sem banco: as funções puras e a análise com linhas sintéticas.
"""
import unittest

from tools.doerj_preco_item import (analisar, eh_material, numero,
                                    suspeita_de_embalagem)


def item(contratacao, id_item, qtde, vl, elemento="33903000"):
    return {"Contratação": contratacao, "ID Item": id_item, "Item": "ITEM TESTE",
            "Qtde Original": str(qtde).replace(".", ","), "VL. Unit.Original": str(vl).replace(".", ","),
            "Elemento": elemento, "Subelemento": "", "ID Ata": ""}


def contrato(codigo, valor, data="01/01/2024"):
    return {"Contratação": codigo, "Data Contratação": data,
            "Valor Total Contrato/Valor Estimado para Contratação (R$)": str(valor).replace(".", ","),
            "Fornecedor": "X", "Unidade": "Y", "Processo": "P", "CPF/CNPJ": "", "Status Contratação": "Ativo"}


class NumeroTest(unittest.TestCase):
    def test_formato_do_siga(self):
        self.assertEqual(numero("1.234,56"), 1234.56)
        self.assertEqual(numero("0,04"), 0.04)
        self.assertEqual(numero("38"), 38.0)

    def test_texto_invalido_vira_zero(self):
        self.assertEqual(numero(""), 0.0)
        self.assertEqual(numero(None), 0.0)
        self.assertEqual(numero("abc"), 0.0)


class MaterialTest(unittest.TestCase):
    def test_elementos_de_material(self):
        self.assertTrue(eh_material("33903000"))
        self.assertTrue(eh_material("44905200"))
        self.assertFalse(eh_material("33903900"))   # serviços
        self.assertFalse(eh_material("44903000"))
        self.assertFalse(eh_material(""))
        self.assertFalse(eh_material(None))


class EmbalagemTest(unittest.TestCase):
    def test_potencia_de_dez(self):
        self.assertTrue(suspeita_de_embalagem(10))
        self.assertTrue(suspeita_de_embalagem(100))
        self.assertTrue(suspeita_de_embalagem(1000))

    def test_razao_que_nao_e_embalagem(self):
        self.assertFalse(suspeita_de_embalagem(50))     # caixa de 50 não é potência de 10
        self.assertFalse(suspeita_de_embalagem(3))
        self.assertFalse(suspeita_de_embalagem(0))


class AnaliseTest(unittest.TestCase):
    def base(self):
        itens, contratos = [], []
        # item 1: cinco compras com preços 1,00 a 1,20 e uma a 30,00 (30x a mediana)
        for i, preco in enumerate([1.00, 1.05, 1.10, 1.15, 1.20, 30.00]):
            itens.append(item(f"C{i}", "1", 10, preco))
            contratos.append(contrato(f"C{i}", 1000))
        return itens, contratos

    def test_acha_o_outlier(self):
        itens, contratos = self.base()
        r = analisar(itens, contratos)
        self.assertEqual(len(r["achados"]), 1)
        self.assertAlmostEqual(r["achados"][0]["razao"], 30.0 / 1.125, places=2)   # mediana de 6 pontos: (1,10+1,15)/2

    def test_ignora_grupo_com_poucas_compras(self):
        itens = [item(f"C{i}", "2", 10, 5.0) for i in range(4)] + [item("C9", "2", 10, 500.0)]
        contratos = [contrato(f"C{i}", 100) for i in range(4)] + [contrato("C9", 5000)]
        r = analisar(itens, contratos)   # 5 linhas: o mínimo padrão é 5, então entra
        self.assertEqual(len(r["achados"]), 1)
        r2 = analisar(itens, contratos, min_compras=6)   # com piso 6, o grupo fica de fora
        self.assertEqual(len(r2["achados"]), 0)

    def test_quantidade_1_entra_como_digitacao(self):
        itens = [item(f"D{i}", "3", 1, 2.0) for i in range(5)] + [item("D9", "3", 1, 200.0)]
        contratos = [contrato(f"D{i}", 10) for i in range(5)] + [contrato("D9", 200)]
        r = analisar(itens, contratos)
        self.assertGreaterEqual(r["digitacao"], 1)
        self.assertFalse(any(a["qtde"] == 1 and a["razao"] >= 3 for a in r["resto"]))

    def test_item_de_servico_nao_entra(self):
        itens = [item(f"S{i}", "9", 5, 1.0, elemento="33903900") for i in range(5)]
        itens.append(item("S9", "9", 5, 100.0, elemento="33903900"))
        r = analisar(itens, [contrato(f"S{i}", 10) for i in range(6)])
        self.assertEqual(r["itens_material"], 0)
        self.assertEqual(len(r["achados"]), 0)

    def test_excesso_soma_preco_menos_mediana_vezes_quantidade(self):
        itens, contratos = self.base()
        r = analisar(itens, contratos)
        self.assertGreater(r["excesso"], 0)


if __name__ == "__main__":
    unittest.main()
