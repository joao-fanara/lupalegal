"""Trava o exportador do anexo executivo (tools/deck_triagem.py): sem dado pessoal, com contas certas e spec coerente.

O renderizador externo (hire-your-mck, MIT) não entra no CI: o teste cobre o que é nosso, o agregado e o
spec. A renderização de verdade é uma etapa manual, registrada em docs/relatorios.md.
"""
import importlib.util
import json
import re
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
_spec = importlib.util.spec_from_file_location("deck_triagem", RAIZ / "tools" / "deck_triagem.py")
deck = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(deck)

FIXTURE = RAIZ / "tests" / "fixtures" / "riscos_deck.json"


def _dados(itens):
    return {"itens": itens, "total": len(itens), "calculado": "2026-12-13", "fontes": {}}


def _item(nivel, pontos, fatores):
    return {"raiz": "99999999", "cnpj": "99999999000199", "nome": "EMPRESA TESTE",
            "nivel": nivel, "pontos": pontos, "valor": 1.0, "fatores": fatores}


class Exportador(unittest.TestCase):
    def setUp(self):
        self.pesos = deck.ler_pesos()
        self.ag = deck.agregar(deck.carregar_json(FIXTURE), self.pesos)
        self.spec = deck.montar_spec(self.ag, "2026-12-13", FIXTURE.name)

    def test_pesos_lidos_do_php_sao_a_fonte_da_verdade(self):
        self.assertEqual(self.pesos["sancao_vigente"]["peso"], 30)
        self.assertEqual(self.pesos["fracionamento"]["peso"], 20)
        self.assertEqual(self.pesos["valor_alto"]["peso"], 0)
        for chave, dado in self.pesos.items():
            if dado["peso"] > 0:
                self.assertIn(chave, deck.ROTULOS_CURTOS, f"fator {chave} sem rótulo curto no anexo")

    def test_agregado_conta_niveis_e_fatores_sem_contexto(self):
        self.assertEqual((self.ag["n_alto"], self.ag["n_medio"], self.ag["n_baixo"]), (1, 2, 2))
        self.assertEqual(self.ag["n_empresas"], 5)
        self.assertEqual(self.ag["contexto"], 1)
        self.assertEqual([f["chave"] for f in self.ag["fatores"]][0], "fracionamento")
        self.assertNotIn("valor_alto", [f["chave"] for f in self.ag["fatores"]])

    def test_agregado_e_spec_nao_copiam_nome_cnpj_cpf_nem_detalhe(self):
        texto = json.dumps({"agregado": self.ag, "spec": self.spec}, ensure_ascii=False)
        for sentinela in ("EMPRESA SENTINELA", "PESSOA SENTINELA", "***123456**", "11111111000111"):
            self.assertNotIn(sentinela, texto)
        self.assertIsNone(re.search(r"\b\d{14}\b", texto))
        self.assertNotIn('"nome"', json.dumps(self.ag, ensure_ascii=False))
        self.assertNotIn('"cnpj"', json.dumps(self.ag, ensure_ascii=False))

    def test_casos_ordenados_e_pseudonimizados(self):
        self.assertEqual([c["pontos"] for c in self.ag["casos"]], [55, 33, 28, 22, 15])
        self.assertEqual([c["letra"] for c in self.ag["casos"]], list("ABCDE"))
        linhas = self.spec["slides"][5]["body"]["rows"]
        self.assertEqual([r["label"] for r in linhas], [f"Empresa {x}" for x in "ABCDE"])
        self.assertTrue(all("SENTINELA" not in json.dumps(r, ensure_ascii=False) for r in linhas))

    def test_spec_passa_nas_checagens_proprias(self):
        dados = deck.carregar_json(FIXTURE)
        self.assertEqual(deck.validar(self.spec, self.ag, deck._proibidos(dados)), [])
        self.assertIn("EMPRESA SENTINELA ALFA LTDA", deck._proibidos(dados))
        self.assertIn("11111111000111", deck._proibidos(dados))
        self.assertEqual(self.spec["spec_version"], "0.1")
        self.assertEqual(self.spec["meta"]["language"], "en-US")
        self.assertIn("não prova de irregularidade", self.spec["meta"]["confidentiality"])
        conteudo = [s for s in self.spec["slides"] if s["role"] == "content"]
        self.assertEqual(len(conteudo), 4)
        for s in conteudo:
            self.assertLessEqual(len(s["lead_message"]["text"].split()), 25)
        for p in self.spec["data_points"]:
            self.assertEqual(p["source_id"], "s1")
            self.assertTrue(p["excerpt"])

    def test_validar_recusa_vazamento_de_cnpj_raiz_ou_sentinela(self):
        proibidos = deck._proibidos(deck.carregar_json(FIXTURE))
        sujo = json.loads(json.dumps(self.spec))
        sujo["meta"]["subtitle"] = "CNPJ 11111111000111"
        self.assertTrue(any("CNPJ" in e or "CPF" in e for e in deck.validar(sujo, self.ag, proibidos)))
        sujo2 = json.loads(json.dumps(self.spec))
        sujo2["meta"]["subtitle"] = "raiz 11111111"
        self.assertTrue(any("vazou" in e for e in deck.validar(sujo2, self.ag, proibidos)))
        sujo3 = json.loads(json.dumps(self.spec))
        sujo3["meta"]["subtitle"] = "EMPRESA SENTINELA"
        self.assertTrue(any("sentinela" in e for e in deck.validar(sujo3, self.ag, proibidos)))

    def test_autoteste_da_linha_de_comando(self):
        self.assertEqual(deck.main(["--autoteste"]), 0)

    def test_fila_de_uma_empresa_nao_quebra_gramatica(self):
        ag = deck.agregar(_dados([_item("alto", 30, {"fracionamento": "x"})]), self.pesos)
        spec = deck.montar_spec(ag, "2026-12-13")
        titulo = spec["slides"][2]["lead_message"]["text"]
        self.assertNotIn("1 empresas", titulo)
        self.assertNotIn("0 delas", titulo)
        captions = [i["caption"] for i in spec["slides"][2]["body"]["items"]]
        self.assertIn("empresa na fila", captions)
        self.assertIn("empresa no nível alto", captions)
        self.assertEqual(deck.validar(spec, ag), [])

    def test_fila_sem_nivel_alto_ajusta_titulo_e_destaques(self):
        itens = [
            _item("medio", 30, {"fracionamento": "x"}),
            _item("baixo", 10, {"situacao": "y"}),
        ]
        ag = deck.agregar(_dados(itens), self.pesos)
        spec = deck.montar_spec(ag, "2026-12-13")
        self.assertIn("nenhuma está no nível alto", spec["slides"][2]["lead_message"]["text"])
        levels = spec["slides"][3]
        self.assertEqual(levels["body"]["highlight"], levels["lead_message"]["highlights"])
        self.assertEqual(deck.validar(spec, ag), [])

    def test_todos_no_mesmo_nivel_nao_inventa_divisao(self):
        ag = deck.agregar(_dados([_item("baixo", 10, {"situacao": "y"}) for _ in range(3)]), self.pesos)
        spec = deck.montar_spec(ag, "2026-12-13")
        titulo = spec["slides"][3]["lead_message"]["text"]
        self.assertIn("Todas as 3 empresas", titulo)
        self.assertEqual(spec["slides"][3]["body"]["highlight"], ["Baixo"])
        self.assertEqual(deck.validar(spec, ag), [])

    def test_fila_sem_fator_positivo_falha_com_mensagem(self):
        with self.assertRaises(SystemExit):
            deck.agregar(_dados([_item("baixo", 0, {"valor_alto": "contexto"})]), self.pesos)


if __name__ == "__main__":
    unittest.main()
