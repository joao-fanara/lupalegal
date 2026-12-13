"""Prova a leitura de relações nas leis do piloto.

O que se testa aqui é a mesma regra que o `doerj_relacoes.py` já defende para os
atos do Diário: o extrator só pode afirmar o que a própria lei declara. Uma
citação ("nos termos da Lei Complementar nº 199") não é alteração, e uma relação
inventada faria o portal dizer que uma norma viva foi revogada.
"""

import json
import re
import shutil
import tempfile
import unittest
from pathlib import Path

from tools.doerj_leis_relacoes import CATALOGO, achar, atualizar, autoteste

CAMPOS = {"sentido", "tipo_alvo", "numero_alvo", "ano_alvo", "alvo", "artigo", "trecho", "dispositivo"}


class RelacoesPilotoTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.leis = json.loads(CATALOGO.read_text(encoding="utf-8"))
        cls.por_id = {lei["id"]: lei for lei in cls.leis}

    def relacoes(self, identificador):
        return self.por_id[identificador].get("relacoes", [])

    def test_catalogo_tem_o_campo_em_todas_as_leis(self):
        for lei in self.leis:
            self.assertIn("relacoes", lei, lei["id"])
            self.assertIsInstance(lei["relacoes"], list, lei["id"])

    def test_cada_relacao_tem_forma_conhecida(self):
        for lei in self.leis:
            for r in lei["relacoes"]:
                self.assertEqual(set(r), CAMPOS, (lei["id"], r))
                self.assertIn(r["sentido"], ("altera", "revoga"), r)
                self.assertIn(r["tipo_alvo"], ("ordinaria", "complementar", "decreto-lei", "decreto"), r)
                self.assertGreater(r["numero_alvo"], 0, r)
                self.assertIsInstance(r["ano_alvo"], int, r)
                self.assertTrue(r["alvo"].startswith(("Lei", "Decreto")), r)
                self.assertTrue(r["artigo"] == "Ementa" or re.fullmatch(r"Art\. \d+[ºo°]?", r["artigo"]), r)
                self.assertTrue(r["trecho"].strip(), r)
                self.assertIsInstance(r["dispositivo"], (str, type(None)), r)

    def test_lei_nao_declara_relacao_consigo_mesma(self):
        for lei in self.leis:
            for r in lei["relacoes"]:
                self.assertFalse(
                    r["tipo_alvo"] == lei["tipo"] and r["numero_alvo"] == lei["numero"]
                    and r["ano_alvo"] == lei["ano"], (lei["id"], r))

    def test_cinco_leis_declararam_relacoes(self):
        com_relacao = sorted(lei["id"] for lei in self.leis if lei["relacoes"])
        self.assertEqual(com_relacao, [
            "complementar-215-2023", "complementar-226-2025", "ordinaria-10434-2024",
            "ordinaria-11182-2026", "ordinaria-11246-2026",
        ])

    def test_11182_altera_o_caput_do_artigo_2_da_8203(self):
        relacoes = self.relacoes("ordinaria-11182-2026")
        artigo = next(r for r in relacoes if r["artigo"] == "Art. 1º")
        self.assertEqual(artigo["sentido"], "altera")
        self.assertEqual((artigo["tipo_alvo"], artigo["numero_alvo"], artigo["ano_alvo"]),
                         ("ordinaria", 8203, 2018))
        self.assertEqual(artigo["dispositivo"], "caput do artigo 2º")
        self.assertTrue(artigo["trecho"].startswith("Modifique-se o caput do artigo 2º"))
        # A ementa também declara o alvo, sem o artigo: são duas provas do vínculo.
        ementa = next(r for r in relacoes if r["artigo"] == "Ementa")
        self.assertIsNone(ementa["dispositivo"])

    def test_11246_altera_a_ementa_e_dois_artigos_da_2174(self):
        relacoes = self.relacoes("ordinaria-11246-2026")
        dispositivos = [r["dispositivo"] for r in relacoes if r["artigo"] != "Ementa"]
        self.assertEqual(dispositivos, ["ementa", "artigo 2º", "artigo 4º"])
        self.assertTrue(all(r["numero_alvo"] == 2174 and r["ano_alvo"] == 1993 for r in relacoes))

    def test_lc_226_altera_a_lc_15_e_revoga_dispositivos(self):
        relacoes = self.relacoes("complementar-226-2025")
        altera = [r for r in relacoes if r["sentido"] == "altera"]
        revoga = [r for r in relacoes if r["sentido"] == "revoga"]
        self.assertTrue(altera)
        self.assertTrue(all(r["dispositivo"] is None for r in altera))
        self.assertEqual(len(revoga), 1)
        self.assertEqual(revoga[0]["artigo"], "Art. 11")
        for trecho in ("§§ 3º e 4º do art. 13", "inciso XI do art. 50", "art. 57-C",
                       "parágrafo único do art. 63", "inciso II do art. 85"):
            self.assertIn(trecho, revoga[0]["dispositivo"])
        # O art. 10 cita "com a alteração trazida nesta Lei Complementar": não é relação.
        self.assertFalse(any(r["artigo"] == "Art. 10" for r in relacoes))

    def test_10434_altera_o_anexo_da_5645(self):
        relacoes = self.relacoes("ordinaria-10434-2024")
        self.assertEqual([r["dispositivo"] for r in relacoes if r["artigo"] == "Art. 2º"], ["Anexo"])

    def test_lc_215_altera_e_revoga_a_lc_106(self):
        relacoes = self.relacoes("complementar-215-2023")
        altera = [r for r in relacoes if r["sentido"] == "altera" and r["artigo"] != "Ementa"]
        revoga = [r for r in relacoes if r["sentido"] == "revoga"]
        self.assertGreaterEqual(len(altera), 25)
        self.assertEqual(len({r["dispositivo"] for r in altera}), len(altera))
        # O caput e o §1º são alterados; o §2º do art. 26 é revogado, não alterado.
        art11 = [r for r in relacoes if r["artigo"] == "Art. 11"]
        self.assertIn(("altera", "caput, o §1º do artigo 26"), [(r["sentido"], r["dispositivo"]) for r in art11])
        self.assertIn(("revoga", "§2º do artigo 26"), [(r["sentido"], r["dispositivo"]) for r in art11])
        # O gerúndio reflexivo "revogando-se" revoga as alíneas e parágrafos do art. 106.
        self.assertIn(("revoga", "alíneas e parágrafos do art. 106"),
                      [(r["sentido"], r["dispositivo"]) for r in revoga])
        # O art. 29 revoga dispositivos do art. 6º e do art. 39.
        art29 = next(r for r in revoga if r["artigo"] == "Art. 29")
        self.assertIn("inciso VI", art29["dispositivo"])
        self.assertIn("art. 39", art29["dispositivo"])

    def test_citacoes_nao_viram_relacao(self):
        casos = {
            # "práticas previstas na Lei Estadual n.º 9.173"
            "ordinaria-11199-2026": "9.173",
            # "aplicação do disposto...", "Lei Federal nº 13.019"
            "complementar-219-2024": "13.019",
            # "Medida Provisória nº 2.228-1" e "Instrução Normativa nº 91"
            "ordinaria-10437-2024": "2.228",
        }
        for identificador, citada in casos.items():
            lei = self.por_id[identificador]
            self.assertIn(citada, lei["texto"], identificador)
            self.assertEqual(lei["relacoes"], [], identificador)

    def test_veto_nao_e_lido(self):
        lei = self.por_id["ordinaria-11196-2026"]
        self.assertIn("Lei Complementar 159", lei["veto"])
        self.assertEqual(achar(lei["ementa"], lei["veto"]), [])
        self.assertIn("Lei Complementar 159", lei["texto"] + lei["veto"])

    def test_autoteste_do_extrator(self):
        self.assertEqual(autoteste(), 0)


class AtualizarTest(unittest.TestCase):
    def test_atualizar_restaura_o_catalogo_sem_mexer_no_resto(self):
        with tempfile.TemporaryDirectory() as pasta:
            copia = Path(pasta) / "leis-piloto.json"
            shutil.copyfile(CATALOGO, copia)
            original = copia.read_bytes()
            dados = json.loads(copia.read_text(encoding="utf-8"))
            for lei in dados:
                lei["relacoes"] = []
            copia.write_text(json.dumps(dados, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")

            atualizar(copia)

            self.assertEqual(copia.read_bytes(), original,
                             "atualizar mudou algo além do campo relacoes")

    def test_ensaio_nao_grava(self):
        with tempfile.TemporaryDirectory() as pasta:
            copia = Path(pasta) / "leis-piloto.json"
            shutil.copyfile(CATALOGO, copia)
            dados = json.loads(copia.read_text(encoding="utf-8"))
            for lei in dados:
                lei["relacoes"] = []
            copia.write_text(json.dumps(dados, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
            antes = copia.read_bytes()

            atualizar(copia, ensaio=True)

            self.assertEqual(copia.read_bytes(), antes)


if __name__ == "__main__":
    unittest.main()
