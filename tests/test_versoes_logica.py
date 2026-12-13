"""docs/fluxos/versoes.json: toda versão da lógica do score (regras-fp-N) tem entrada, e a entrada aponta para o que existe."""
import json
import re
import subprocess
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
EMPRESAS = (RAIZ / "app" / "Empresas.php").read_text(encoding="utf-8")
DIARIO = json.loads((RAIZ / "docs" / "fluxos" / "versoes.json").read_text(encoding="utf-8"))["versoes"]
POR_VERSAO = {v["versao"]: v for v in DIARIO}


def numero(versao):
    return int(versao.rsplit("-", 1)[1])


class DiarioDeVersoes(unittest.TestCase):
    def test_marcador_atual_tem_entrada(self):
        atual = re.search(r"'(regras-fp-\d+)'\s*,", EMPRESAS[EMPRESAS.index("function versaoRiscos"):]).group(1)
        self.assertIn(atual, POR_VERSAO, f"{atual} está no código e não em docs/fluxos/versoes.json. Rode: python tools/versoes_logica.py 'o que mudou'")
        self.assertEqual(atual, max(POR_VERSAO, key=numero), "O diário tem versão mais nova que o código")

    def test_toda_versao_citada_no_codigo_tem_entrada(self):
        citadas = set(re.findall(r"regras-fp-\d+", EMPRESAS))
        self.assertEqual(sorted(citadas - set(POR_VERSAO), key=numero), [])

    def test_versoes_em_ordem_sem_repeticao(self):
        ns = [numero(v["versao"]) for v in DIARIO]
        self.assertEqual(ns, sorted(set(ns)))

    def test_campos_e_origem(self):
        for v in DIARIO:
            self.assertTrue(re.fullmatch(r"\d{4}-\d{2}-\d{2}", v["data"]), v["versao"])
            self.assertTrue(v["mudanca"], v["versao"])
            self.assertTrue(set(v["origem"]) <= {"falso_positivo", "lacuna", "decisao_usuario", "calibragem"}, v["versao"])

    def test_fatores_existem_no_codigo(self):
        nomes = set(re.findall(r"^\s*'([a-z0-9_]+)'\s*=>\s*\[\d+,", EMPRESAS, re.M))
        for v in DIARIO:
            self.assertEqual([f for f in v["fatores"] if f not in nomes], [], v["versao"])

    def test_commit_existe(self):
        for v in DIARIO:
            if v["commit"]:
                r = subprocess.run(["git", "cat-file", "-e", v["commit"] + "^{commit}"], cwd=RAIZ, capture_output=True)
                if r.returncode == 128 and b"Not a git repository" in r.stderr:
                    self.skipTest("sem repositório git")
                self.assertEqual(r.returncode, 0, f"{v['versao']}: commit {v['commit']} não existe")

    def test_pesos_da_ultima_versao_sao_os_do_codigo(self):
        def pesos(constante):
            bloco = re.search(r"const " + constante + r" = \[(.*?)\n    \];", EMPRESAS, re.S)
            return {k: int(p) for k, p in re.findall(r"^\s{8}'([a-z0-9_]+)'\s*=>\s*\[(\d+)\s*,", bloco.group(1), re.M)}
        ultima = max(DIARIO, key=lambda v: numero(v["versao"]))
        self.assertEqual(ultima.get("pesos"), {"empresa": pesos("PESOS"), "contrato": pesos("PESOS_CONTRATO")},
                         "Peso mudou no código sem nova versão no diário: suba o marcador regras-fp-N em versaoRiscos. Rode: python tools/versoes_logica.py 'o que mudou'")

    def test_retrato_citado_existe(self):
        for v in DIARIO:
            if v["retrato"]:
                self.assertTrue((RAIZ / "docs" / "fluxos" / "retratos" / f"{v['retrato']}.json").is_file(), v["versao"])


class Ferramenta(unittest.TestCase):
    def test_registrar_acha_fatores_que_mudaram_e_atualiza_sem_duplicar(self):
        import sys
        sys.path.insert(0, str(RAIZ / "tools"))
        import versoes_logica as vl
        d = {"versoes": [{"versao": "regras-fp-1", "fatores": [], "pesos": {"empresa": {"a": 10, "b": 5}, "contrato": {}}}]}
        novos = {"empresa": {"a": 10, "b": 7, "c": 3}, "contrato": {}}
        e = vl.registrar(d, "regras-fp-2", novos, "b sobe, c entra", "decisao_usuario", "2026-12-08")
        self.assertEqual(e["fatores"], ["b", "c"])
        vl.registrar(d, "regras-fp-2", novos, "", "decisao_usuario", "2026-12-08")
        self.assertEqual([v["versao"] for v in d["versoes"]], ["regras-fp-1", "regras-fp-2"])
        self.assertEqual(d["versoes"][1]["mudanca"], "b sobe, c entra")


if __name__ == "__main__":
    unittest.main()
