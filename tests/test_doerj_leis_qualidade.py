"""Prova o relatório de qualidade estrutural."""

import json
import tempfile
import unittest
from pathlib import Path

from tools import doerj_leis_qualidade as qualidade


class QualidadeTest(unittest.TestCase):
    def setUp(self):
        self.pasta = tempfile.TemporaryDirectory()
        self.raiz = Path(self.pasta.name)
        (self.raiz / "texto").mkdir()
        indice = {
            "meta": {"gerado_em": "2026-12-09", "total": 3, "com_texto": 2, "numero_repetido": 0},
            "leis": [
                {"id": "a-1-2020", "ano": 2020, "texto_chars": 10, "relacoes": [{
                    "alvo": {"id": "b-2-2020"}, "origem": {"artigo": "Art. 1º", "trecho": "x"},
                }]},
                {"id": "b-2-2020", "ano": 2020, "texto_chars": 10, "relacoes": [{
                    "alvo": {"id": None}, "origem": {"artigo": "Art. 9º", "trecho": "y"},
                }]},
                {"id": "c-3-2020", "ano": 2020, "texto_chars": 0},
            ],
        }
        (self.raiz / "indice.json").write_text(json.dumps(indice), encoding="utf-8")
        (self.raiz / "texto" / "2020.json").write_text(json.dumps({
            "a-1-2020": {"texto": "x", "dispositivos": [
                {"caminho": "art-1", "tipo": "artigo", "rotulo": "Art. 1º"}]},
            "b-2-2020": {"texto": "y", "dispositivos": []},
        }), encoding="utf-8")
        self.original = qualidade.CATALOGO
        qualidade.CATALOGO = self.raiz

    def tearDown(self):
        qualidade.CATALOGO = self.original
        self.pasta.cleanup()

    def test_aponta_texto_sem_dispositivo_e_relacao_sem_artigo(self):
        r = qualidade.analisar(self.raiz)
        self.assertEqual(r["leis_com_texto"], 2)
        self.assertEqual(r["leis_com_dispositivo"], 1)
        self.assertEqual(r["total_dispositivos"], 1)
        self.assertEqual([x["id"] for x in r["texto_sem_dispositivo"]], ["b-2-2020"])
        self.assertEqual([x["id"] for x in r["relacoes_sem_artigo"]], ["b-2-2020"])
        self.assertEqual(r["relacoes_fora_do_catalogo"], 1)


if __name__ == "__main__":
    unittest.main()
