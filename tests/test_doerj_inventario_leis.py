import json
import tempfile
import unittest
from pathlib import Path

from tools.doerj_inventario_leis import inventariar


class InventarioLeisTest(unittest.TestCase):
    def test_identifica_publicacao_e_preserva_origem(self):
        registros = [
            {"texto": "DECRETO Nº 22 DE 1 DE MAIO DE 2026\nCita a Lei Nº 11.182 DE 14 DE MAIO DE 2026"},
            {
                "texto": (
                    " LEI N.º 11.182 DE 14 DE MAIO DE 2026\nArt. 1º Texto.\n"
                    "Rio de Janeiro, 14 de maio.\nRAZÕES DE VETO PARCIAL AO PROJETO"
                ),
                "id_ioerj": "2735058",
                "pagina": 1,
            },
            {"texto": "LEI COMPLEMENTAR Nº 219 DE 06 DE JUNHO DE 2024\nTexto parcial."},
            {"texto": "*LEI Nº 10.434 DE 26 DE JUNHO DE 2024\n*Republicado por ter saído com incorreções."},
        ]
        with tempfile.TemporaryDirectory() as pasta:
            raiz = Path(pasta)
            arquivo = raiz / "2026-05-15-parte-i-poder-executivo.jsonl"
            arquivo.write_text("\n".join(map(json.dumps, registros)), encoding="utf-8")
            (raiz / "2026-05-15-parte-iv-municipalidades.jsonl").write_bytes(arquivo.read_bytes())
            ordinaria, complementar, republicada = list(inventariar(raiz))

        self.assertEqual((ordinaria["tipo"], ordinaria["numero"], ordinaria["ano"]), ("ordinaria", 11182, 2026))
        self.assertEqual((ordinaria["edicao"], ordinaria["pagina"], ordinaria["id_ioerj"]), ("2026-05-15", 1, "2735058"))
        self.assertTrue(ordinaria["tem_artigo_e_fecho"])
        self.assertEqual(ordinaria["cabecalho_lei"], "LEI N.º 11.182 DE 14 DE MAIO DE 2026")
        self.assertTrue(ordinaria["tem_razoes_de_veto"])
        self.assertEqual((complementar["tipo"], complementar["numero"], complementar["ano"]), ("complementar", 219, 2024))
        self.assertFalse(complementar["tem_artigo_e_fecho"])
        self.assertFalse(complementar["tem_razoes_de_veto"])
        self.assertEqual(republicada["numero"], 10434)
        self.assertTrue(republicada["tem_nota_de_republicacao"])
