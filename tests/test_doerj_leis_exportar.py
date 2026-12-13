"""Prova a exportação versionada para o Lupa Legal."""

import gzip
import hashlib
import json
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from tools import doerj_leis_exportar as exportar


class ExportarTest(unittest.TestCase):
    def setUp(self):
        self.pasta = tempfile.TemporaryDirectory()
        raiz = Path(self.pasta.name)
        self.catalogo = raiz / "catalogo"
        (self.catalogo / "texto").mkdir(parents=True)
        self.saida = raiz / "outputs"
        self.publico = raiz / "public"
        indice = {
            "meta": {"gerado_em": "2026-12-09", "total": 2},
            "leis": [
                {
                    "id": "ordinaria-1-2020", "tipo": "ordinaria", "numero": 1, "ano": 2020,
                    "titulo": "LEI Nº 1", "ementa": "TESTE", "data_ato": "2020-01-01",
                    "edicao": "2020-01-02", "pagina": 1, "materia": "123",
                    "pdf": "https://exemplo/1#page=1", "alerj": "https://alerj/1",
                    "nota_republicacao": "", "tem_veto": False, "texto_chars": 10,
                    "relacoes": [{
                        "sentido": "altera", "tipo_alvo": "ordinaria", "numero_alvo": 2,
                        "ano_alvo": 2019, "alvo": "Lei nº 2/2019", "artigo": "Art. 1º",
                        "trecho": "Modifique-se...", "dispositivo": "caput",
                    }],
                },
                {
                    "id": "ordinaria-2-2019", "tipo": "ordinaria", "numero": 2, "ano": 2019,
                    "titulo": "LEI Nº 2", "ementa": "OUTRA", "data_ato": None,
                    "edicao": "2019-01-01", "pagina": None, "materia": None,
                    "pdf": None, "alerj": None, "nota_republicacao": "",
                    "fonte": "SEPLAG", "tem_veto": False, "texto_chars": 0,
                },
            ],
        }
        (self.catalogo / "indice.json").write_text(json.dumps(indice), encoding="utf-8")
        (self.catalogo / "texto" / "2020.json").write_text(json.dumps({
            "ordinaria-1-2020": {
                "texto": "O GOVERNADOR DO ESTADO",
                "veto": "",
                "dispositivos": [
                    {"caminho": "art-1", "tipo": "artigo", "rotulo": "Art. 1º", "inicio": 0, "fim": 10},
                ],
            },
        }), encoding="utf-8")
        self.original = exportar.CATALOGO
        exportar.CATALOGO = self.catalogo

    def tearDown(self):
        exportar.CATALOGO = self.original
        self.pasta.cleanup()

    def test_uma_linha_por_lei_com_texto_e_fonte(self):
        manifesto = exportar.exportar(self.saida, self.publico)
        linhas = [json.loads(l) for l in gzip.open(self.saida / "leis.jsonl.gz", "rt", encoding="utf-8")]
        self.assertEqual(len(linhas), 2)
        com_texto = next(l for l in linhas if l["id"] == "ordinaria-1-2020")
        self.assertEqual(com_texto["chave"], {"jurisdicao": "RJ", "tipo": "ordinaria", "numero": 1, "ano": 2020})
        self.assertEqual(com_texto["texto"], "O GOVERNADOR DO ESTADO")
        self.assertEqual(com_texto["fonte"]["tipo"], "DOERJ")
        self.assertEqual(com_texto["relacoes"][0]["alvo"], {"tipo": "ordinaria", "numero": 2, "ano": 2019})
        self.assertEqual(com_texto["datas"], {"lei": "2020-01-01", "publicacao": "2020-01-02"})
        self.assertEqual(len(com_texto["versao"]["hash"]), 64)
        self.assertEqual(com_texto["dispositivos"][0]["caminho"], "art-1")

        sem_texto = next(l for l in linhas if l["id"] == "ordinaria-2-2019")
        self.assertIsNone(sem_texto["texto"])
        self.assertEqual(sem_texto["fonte"], {"tipo": "SEPLAG"})
        self.assertIsNone(sem_texto["versao"]["hash"])

        self.assertEqual(manifesto["total"], 2)
        self.assertEqual(manifesto["com_texto"], 1)
        self.assertEqual(manifesto["com_relacoes"], 1)
        bruto = (self.saida / "leis.jsonl.gz").read_bytes()
        self.assertEqual(manifesto["sha256"], hashlib.sha256(bruto).hexdigest())

    def test_copia_para_o_publico(self):
        exportar.exportar(self.saida, self.publico)
        self.assertTrue((self.publico / "leis.jsonl.gz").is_file())
        self.assertTrue((self.publico / "manifesto.json").is_file())
        self.assertEqual((self.publico / "leis.jsonl.gz").read_bytes(),
                         (self.saida / "leis.jsonl.gz").read_bytes())


if __name__ == "__main__":
    unittest.main()
