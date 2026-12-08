"""Confere a consistência dos dados do PLOA em app/dados (sem os PDFs)."""
import json
import re
import unittest
from pathlib import Path

DADOS = Path(__file__).resolve().parent.parent / "app" / "dados"
ANOS = sorted(p for p in DADOS.glob("ploa-*.json") if re.fullmatch(r"ploa-\d{4}\.json", p.name))


def carregar(p):
    return json.loads(p.read_text(encoding="utf-8"))


class PloaDados(unittest.TestCase):
    def test_ha_ao_menos_um_ano(self):
        self.assertTrue(ANOS)

    def test_somas_de_cada_ano(self):
        for p in ANOS:
            d = carregar(p)
            with self.subTest(arquivo=p.name):
                self.assertEqual(str(d["ano"]), p.stem.split("-")[1])
                for o in d["orgaos"]:
                    self.assertEqual(o["tesouro"] + o["outras"], o["total"], o["codigo"])
                self.assertEqual(sum(o["total"] for o in d["orgaos"]), d["total"])
                reserva = next(o for o in d["orgaos"] if o["codigo"] == "reserva")
                self.assertNotIn("uos", reserva)
                for o in d["orgaos"]:
                    if o["codigo"] == "reserva":
                        continue
                    self.assertEqual(sum(u["total"] for u in o["uos"]), o["total"] + o["uos_incluem_reserva"], o["codigo"])
                # o que as UOs trazem a mais, somado ao que a reserva deixa fora das UOs (2024: Fundo Soberano), é a Reserva inteira
                self.assertEqual(sum(o.get("uos_incluem_reserva", 0) for o in d["orgaos"]) + reserva.get("fora_das_uos", 0), reserva["total"])

    def test_2027(self):
        d = carregar(DADOS / "ploa-2027.json")
        secti = next(o for o in d["orgaos"] if o["codigo"] == "40000")
        self.assertEqual(secti["total"], 6783141451)
        self.assertEqual(next(u for u in secti["uos"] if u["codigo"] == "40410")["total"], 770021868)
        self.assertEqual(len(secti["uos"]), 9)
        self.assertEqual({o["codigo"] for o in d["orgaos"] if o.get("uos_incluem_reserva")}, {"20000", "22000", "37000"})


    def test_ancoras_de_todos_os_anos(self):
        totais = {2024: 113093893952, 2025: 122184861638, 2026: 126571671020, 2027: 138372589448}
        secti = {2024: 4225495403, 2025: 4502534374, 2026: 4735113991, 2027: 6783141451}
        for ano in totais:
            d = carregar(DADOS / f"ploa-{ano}.json")
            self.assertEqual(d["total"], totais[ano], ano)
            self.assertEqual(next(o for o in d["orgaos"] if o["codigo"] == "40000")["total"], secti[ano], ano)

    def test_reserva_de_2024_tem_parte_fora_das_uos(self):
        reserva = next(o for o in carregar(DADOS / "ploa-2024.json")["orgaos"] if o["codigo"] == "reserva")
        self.assertEqual(reserva["fora_das_uos"], 234458545)


class PloaSecti(unittest.TestCase):
    def test_funcao_19_e_minimo_da_faperj(self):
        for p in DADOS.glob("ploa-????-secti.json"):
            d = carregar(p)
            with self.subTest(arquivo=p.name):
                f = d["funcao"]
                self.assertEqual(f["tesouro"] + f["outras"], f["total"])
                self.assertEqual(sum(u["total"] for u in d["unidades"]), f["total"])
                fa = d["faperj"]
                self.assertEqual(fa["minimo"], fa["receita_tributaria_liquida"] * fa["percentual"] // 100)
                self.assertEqual(fa["minimo"] + fa["convenio_uniao"], fa["total_projeto"])
                self.assertEqual(next(u for u in d["unidades"] if u["codigo"] == "40410")["total"], fa["total_projeto"])
                self.assertTrue(d["fonte"])

    def test_2027(self):
        d = carregar(DADOS / "ploa-2027-secti.json")
        self.assertEqual(d["funcao"]["total"], 1182896320)
        nucleo = sum(u["total"] for u in d["unidades"] if u["codigo"] in ("40410", "40610", "40010"))
        self.assertEqual(nucleo, 991988341)
        ti = sum(u["total"] for u in d["unidades"] if u["codigo"] in ("58350", "58010"))
        self.assertEqual(round(ti / 1e6), 191)


if __name__ == "__main__":
    unittest.main()
