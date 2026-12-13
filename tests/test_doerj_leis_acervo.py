"""Prova a montagem do acervo de leis a partir das edições extraídas.

O coletor relê 5 mil PDFs; o que se testa aqui é a parte determinística: corte
do texto, título, veto, nota de republicação, duplicatas e o índice que o PHP
lê. A coleta real é medida em `relatorio`, separada dos testes.
"""

import json
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from tools import doerj_leis_acervo as acervo


def registro(tipo, numero, data_ato, data_pub, materia, texto, ementa=None, cabecalho=None):
    return {
        "tipo": tipo, "numero": str(numero), "data_ato": data_ato, "data_pub": data_pub,
        "caderno": "parte-i-poder-executivo", "pagina": 1, "id_ioerj": str(materia),
        "texto": texto, "ementa": ementa, "cabecalho": cabecalho or f"LEI Nº {numero} DE 05 DE JANEIRO DE 2016",
    }


CORPO = (
    "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO\n"
    "Faço saber que a Assembléia Legislativa do Estado do Rio de Janeiro decreta e eu sanciono a seguinte Lei:\n"
    "Art. 1º - Fica instituído o programa de teste.\n"
    "Art. 2º - Esta lei entra em vigor na data de sua publicação.\n"
    "Rio de Janeiro, 05 de janeiro de 2016\nLUIZ FERNANDO DE SOUZA\nGovernador\n"
    "Projeto de Lei nº 1/2016\n"
)


class TextoTest(unittest.TestCase):
    def test_titulo_e_reconstruido_sem_o_lixo_do_pdf(self):
        self.assertEqual(acervo._titulo("ordinaria", 7185, "2016-01-05"),
                         "LEI Nº 7.185 DE 05 DE JANEIRO DE 2016")
        self.assertEqual(acervo._titulo("complementar", 219, "2024-06-06"),
                         "LEI COMPLEMENTAR Nº 219 DE 06 DE JUNHO DE 2024")

    def test_corpo_corta_aviso_cabecalho_e_ementa(self):
        texto = (
            "AVISO: o Diário circula hoje em um caderno.\n"
            "LEI Nº 7185 DE 05 DE JANEIRO DE 2016\n"
            "CONSIDERA DE UTILIDADE PÚBLICA A ASSOCIAÇÃO.\n" + CORPO
        )
        corpo, veto, nota = acervo._corpo(registro("Lei", 7185, "2016-01-05", "2016-01-06", 1, texto))
        self.assertTrue(corpo.startswith("O GOVERNADOR"), corpo[:60])
        self.assertNotIn("AVISO", corpo)
        self.assertNotIn("CONSIDERA DE UTILIDADE", corpo)
        self.assertEqual(veto, "")
        self.assertEqual(nota, "")

    def test_veto_e_nota_de_republicacao_ficam_separados(self):
        texto = CORPO + "RAZÕES DE VETO\nRazões ao projeto.\n" + "*Republicado por ter saído com incorreções."
        corpo, veto, nota = acervo._corpo(registro("Lei", 1, "2016-01-05", "2016-01-06", 1, texto))
        self.assertNotIn("RAZÕES DE VETO", corpo)
        self.assertTrue(veto.startswith("RAZÕES DE VETO"), veto)
        self.assertIn("incorreções", nota)

    def test_transcricao_longa_sem_artigo_nao_vira_texto(self):
        transcricao = "O Governador vetou. Quero esclarecer aos nobres Deputados. " * 60
        self.assertTrue(acervo._transcricao_sem_artigos(transcricao))
        self.assertFalse(acervo._transcricao_sem_artigos("O GOVERNADOR sanciona a seguinte Lei:"))
        self.assertFalse(acervo._transcricao_sem_artigos("Art. 1º " + "texto. " * 600))

    def test_promulgacao_de_outra_lei_nao_vira_texto_da_ficha(self):
        texto = "O Presidente da Assembleia promulga a Lei nº 8.366, de 02 de abril de 2019."
        self.assertTrue(acervo._promulgacao_de_outra(texto, 8280))
        self.assertFalse(acervo._promulgacao_de_outra(texto, 8366))
        self.assertFalse(acervo._promulgacao_de_outra("O GOVERNADOR sanciona a Lei nº 1.", 1))
        # Citar a promulgação de outra lei no corpo não é ser a promulgação dela.
        citacao = "O GOVERNADOR DO ESTADO. Art. 1º Fica alterada a Lei nº 8.366, promulga a Lei nº 8.366."
        self.assertFalse(acervo._promulgacao_de_outra(citacao, 8280))

    def test_limpeza_remove_cabecalho_de_pagina_e_controle(self):
        texto = "LEI Nº 1\nPODER LEGISLATIVO\n[]\n\x01\nArt. 1º O PODER LEGISLATIVO aprova."
        self.assertEqual(
            acervo._limpar_texto(texto),
            "LEI Nº 1\nArt. 1º O PODER LEGISLATIVO aprova.")

    def test_limpeza_preserva_parte_da_lei(self):
        self.assertEqual(acervo._limpar_texto("PARTE I\nArt. 1º Texto."), "PARTE I\nArt. 1º Texto.")

    def test_data_da_planilha_aceita_formatos_tortos(self):
        self.assertEqual(acervo._data_edicao("23.03.2020"), "2020-03-23")
        self.assertEqual(acervo._data_edicao("2405/2018"), "2018-05-24")
        self.assertEqual(acervo._data_edicao("03/010/2016"), "2016-10-03")
        self.assertEqual(acervo._data_edicao("17//05/2017"), "2017-05-17")
        self.assertEqual(acervo._data_edicao("II-17/12/75-I-26/12/75"), "1975-12-17")
        self.assertIsNone(acervo._data_edicao("2021"))
        self.assertIsNone(acervo._data_edicao("31/0/2018"))
        self.assertIsNone(acervo._data_edicao("1900-01-23"))

    def test_cabecalho_com_ano_trocado_ou_mes_errado_e_normalizado(self):
        casos = [
            ("LEI Nº 7791 DE 28 DE NOVEMBRO DE 2177", "2017-11-28"),
            ("LEI Nº 9832 30 DE AGOSTO DE 2022", "2022-08-30"),
            ("LEI Nº 9880 DE 14 DE OUTBRO DE 2022", "2022-10-14"),
            ("LEI Nº 9810 DE 24 DEAGOSTO DE 2022", "2022-08-24"),
            ("LEI Nº 8714 DE 24 DE JANEIRO DE 20200", "2020-01-24"),
            ("LEI Nº 9.588, DE 03 DE MARÇO DE\n2022", "2022-03-03"),
        ]
        for cabecalho, esperado in casos:
            texto = (cabecalho + " DISPÕE SOBRE A LEI.\n"
                     "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO\n"
                     "Art. 1º - Fica instituído o programa, com despesas correntes.\n"
                     "Art. 2º - Esta lei entra em vigor na data de sua publicação.\n")
            r = registro("Lei", 1, "2017-11-29", esperado[:4] + "-12-31", 1, texto)
            leis = acervo._leis_do_registro(r)
            self.assertEqual([l["data_ato"] for l in leis], [esperado], cabecalho)

    def test_materia_com_varias_leis_vira_uma_por_cabecalho(self):
        # A Parte II publica um bloco de leis numa matéria só; cada cabeçalho
        # abre uma lei, e citação em caixa mista não abre nada.
        texto = (
            "ATOS DO PODER LEGISLATIVO\n"
            "LEI Nº 9001, DE 02 DE MARÇO DE 2018. DISPÕE SOBRE A PRIMEIRA LEI DO BLOCO.\n"
            "A ASSEMBLEIA LEGISLATIVA DO ESTADO DO RIO DE JANEIRO\n"
            "Art. 1º - Fica instituído o primeiro programa, com as despesas correntes.\n"
            "Art. 2º - Esta lei entra em vigor na data de sua publicação.\n"
            "LEI Nº 9002, DE 02 DE MARÇO DE 2018. DISPÕE SOBRE A SEGUNDA LEI DO BLOCO.\n"
            "A ASSEMBLEIA LEGISLATIVA DO ESTADO DO RIO DE JANEIRO\n"
            "Art. 1º - Fica instituído o segundo programa, com as despesas correntes.\n"
            "Art. 2º - Esta lei entra em vigor na data de sua publicação.\n"
            "Lei nº 9003, de 02 de março de 2018, oriunda do Projeto de Lei nº 1.\n"
        )
        r = registro("Lei", 9001, "2018-03-02", "2018-03-05", 1, texto)
        leis = acervo._leis_do_registro(r)
        self.assertEqual([l["numero"] for l in leis], ["9001", "9002"])
        self.assertTrue(leis[0]["texto"].startswith("LEI Nº 9001"))

    def test_lei_da_assembleia_tem_corpo_reconhecido(self):
        texto = (
            "LEI Nº 9001, DE 02 DE MARÇO DE 2018. DISPÕE SOBRE A LEI.\n"
            "A ASSEMBLEIA LEGISLATIVA DO ESTADO DO RIO DE JANEIRO\n"
            "Art. 1º - Fica instituído o programa.\n"
            "Art. 2º - Esta lei entra em vigor na data de sua publicação.\n"
        )
        corpo, veto, nota = acervo._corpo(registro("Lei", 9001, "2018-03-02", "2018-03-05", 1, texto))
        self.assertTrue(corpo.startswith("A ASSEMBLEIA LEGISLATIVA"), corpo[:40])
        self.assertEqual(veto, "")

    def test_ementa_sai_do_bloco_em_caixa_alta_quando_o_detector_falha(self):
        texto = (
            "LEI Nº 1 DE 05 DE JANEIRO DE 2016\n"
            "INSTITUI O PROGRAMA DE TESTE.\n" + CORPO
        )
        r = registro("Lei", 1, "2016-01-05", "2016-01-06", 1, texto, ementa=None)
        self.assertEqual(acervo._ementa(r), "INSTITUI O PROGRAMA DE TESTE.")


class MontarTest(unittest.TestCase):
    def setUp(self):
        self.pasta = tempfile.TemporaryDirectory()
        raiz = Path(self.pasta.name)
        self.saida = raiz / "extraido-leis"
        self.catalogo = raiz / "app" / "dados" / "leis"
        self.saida.mkdir(parents=True)
        self.original = (acervo.SAIDA, acervo.CATALOGO, acervo.PILOTO, acervo.ANTIGO, acervo.PLANILHA)
        acervo.SAIDA = self.saida
        acervo.CATALOGO = self.catalogo
        acervo.PILOTO = raiz / "sem-piloto.json"
        acervo.ANTIGO = raiz / "sem-corpus-antigo"
        acervo.ANTIGO.mkdir()
        acervo.PLANILHA = raiz / "sem-planilha.xlsx"

    def tearDown(self):
        acervo.SAIDA, acervo.CATALOGO, acervo.PILOTO, acervo.ANTIGO, acervo.PLANILHA = self.original
        self.pasta.cleanup()

    def escrever(self, registros):
        (self.saida / "2016-01-06-parte-i-poder-executivo.jsonl").write_text(
            "".join(json.dumps(r, ensure_ascii=False) + "\n" for r in registros), encoding="utf-8")

    def ler_indice(self):
        return json.loads((self.catalogo / "indice.json").read_text(encoding="utf-8"))

    def test_mesma_lei_republicada_vira_uma_ficha_com_as_edicoes(self):
        a = registro("Lei", 9001, "2016-01-05", "2016-01-06", 111, CORPO,
                     ementa="INSTITUI O PROGRAMA DE TESTE.")
        b = registro("Lei", 9001, "2016-01-05", "2016-01-07", 222,
                     CORPO + "*Republicado por ter saído com incorreções.",
                     ementa="INSTITUI O PROGRAMA DE TESTE.")
        self.escrever([a, b])
        meta = acervo.montar()
        indice = self.ler_indice()
        self.assertEqual(meta["total"], 1)
        lei = indice["leis"][0]
        self.assertEqual(lei["id"], "ordinaria-9001-2016")
        self.assertEqual(len(lei["ocorrencias"]), 2)
        self.assertIn("incorreções", lei["nota_republicacao"])
        self.assertFalse(lei.get("numero_repetido", False))
        texto = json.loads((self.catalogo / "texto" / "2016.json").read_text(encoding="utf-8"))
        self.assertTrue(texto["ordinaria-9001-2016"]["texto"].startswith("O GOVERNADOR"))

    def test_mesma_numeracao_com_textos_diferentes_preserva_as_duas(self):
        a = registro("Lei", 9002, "2016-01-05", "2016-01-06", 333, CORPO, ementa="PRIMEIRA REDAÇÃO.")
        b = registro("Lei", 9002, "2016-01-05", "2016-01-07", 444,
                     CORPO.replace("programa de teste", "outro programa"), ementa="SEGUNDA REDAÇÃO.")
        self.escrever([a, b])
        meta = acervo.montar()
        indice = self.ler_indice()
        self.assertEqual(meta["total"], 2)
        self.assertTrue(all(l["numero_repetido"] for l in indice["leis"]))
        ids = sorted(l["id"] for l in indice["leis"])
        self.assertEqual(ids, ["ordinaria-9002-2016", "ordinaria-9002-2016-333"])

    def test_indice_e_busca_levam_o_texto_e_as_relacoes(self):
        altera = registro(
            "Lei", 9003, "2016-01-05", "2016-01-06", 555,
            "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO\nArt. 1º - Modifique-se o caput do artigo 2º da "
            "Lei n.º 9.004, de 10 de dezembro de 2015.\nArt. 2º - Esta lei entra em vigor na data de "
            "sua publicação.\nRio de Janeiro, 05 de janeiro de 2016\n",
            ementa="ALTERA A LEI Nº 9.004, DE 10 DE DEZEMBRO DE 2015")
        alvo = registro("Lei", 9004, "2015-12-10", "2015-12-11", 666, CORPO, ementa="INSTITUI O PROGRAMA.")
        self.escrever([altera, alvo])
        acervo.montar()
        indice = self.ler_indice()
        por_id = {l["id"]: l for l in indice["leis"]}
        self.assertEqual(por_id["ordinaria-9003-2016"]["relacoes"][0]["numero_alvo"], 9004)
        busca = (self.catalogo / "busca.txt").read_text(encoding="utf-8").splitlines()
        self.assertEqual(len(busca), 2)
        linha = next(l for l in busca if l.startswith("ordinaria-9004-2015\t"))
        self.assertIn("institui o programa", linha)  # sem acento e em minúsculas


if __name__ == "__main__":
    unittest.main()
