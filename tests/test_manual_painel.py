"""Trava do manual do Painel de Indícios RJ: o manual (docs/manual-painel.md) tem de acompanhar o painel.

Falhou? Atualize o manual no mesmo commit e rode `python tools/manual_painel.py` (AGENTS.md, "Regra: manual do Painel de Indícios RJ").
"""
import re
import subprocess
import sys
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
REGRA = "Regra do AGENTS.md: atualize docs/manual-painel.md no mesmo commit e rode python tools/manual_painel.py."


def ler(rel):
    return (RAIZ / rel).read_text(encoding="utf-8")


def rotas_do_painel():
    """Literais '/painel/...' das comparações do roteador e prefixos fixos das regex; /painel/ vira /painel."""
    fonte = ler("public/painel/index.php")
    rotas = set(re.findall(r"\$caminho === '(/painel[^']*)'", fonte))
    rotas |= set(re.findall(r"~\^(/painel/[a-z0-9-]+/)", fonte))   # prefixos: /painel/orgao/ e /painel/empresa/
    return {r for r in rotas if r not in ("/painel/entrar", "/painel/index.php")}


def chaves_de(constante):
    bloco = re.search(r"const " + constante + r" = \[(.*?)\n    \];", ler("app/Empresas.php"), re.S)
    return re.findall(r"^\s{8}'([a-z0-9_]+)'\s*=>", bloco.group(1), re.M)


class ManualDoPainel(unittest.TestCase):
    md = ""

    @classmethod
    def setUpClass(cls):
        cls.md = ler("docs/manual-painel.md")

    def faltando(self, nome, itens, teste):
        ausentes = sorted(i for i in itens if not teste(i))
        self.assertFalse(ausentes, f"{nome} que o manual não menciona: {ausentes}. {REGRA}")

    def test_html_em_dia(self):
        r = subprocess.run([sys.executable, str(RAIZ / "tools" / "manual_painel.py"), "--verificar"], capture_output=True, text=True)
        self.assertEqual(r.returncode, 0, f"{r.stderr}\n{REGRA}")

    def test_rotas_do_painel_no_manual(self):
        rotas = rotas_do_painel()
        self.assertGreaterEqual(len(rotas), 8, "extração das rotas de public/painel/index.php falhou")
        self.faltando("Rotas", rotas, lambda r: r in self.md if r.endswith("/") or r == "/painel" else re.search(re.escape(r) + r"(?![a-z0-9-])", self.md))

    def test_fatores_do_score_no_manual(self):
        for const in ("PESOS", "PESOS_CONTRATO"):
            chaves = chaves_de(const)
            self.assertGreaterEqual(len(chaves), 5, f"extração de Empresas::{const} falhou")
            self.faltando(f"Fatores de {const}", chaves, lambda k: f"`{k}`" in self.md)

    def test_ultima_tipologia_no_manual(self):
        ids = re.findall(r"^\s*- id: (T\d+)\s*$", ler("docs/indicios/catalogo.yml"), re.M)
        self.assertTrue(ids, "nenhuma tipologia lida de docs/indicios/catalogo.yml")
        maior = max(ids, key=lambda i: int(i[1:]))
        self.faltando("Tipologia", [maior], lambda i: i in self.md)

    def test_menu_do_painel_no_manual(self):
        links = re.findall(r'href="(/painel/[^"]*)"', ler("app/Views/painel/_layout.php"))
        self.assertTrue(links, "nenhum link do menu lido de _layout.php")
        self.faltando("Links do menu", links, lambda h: h.split("?")[0].rstrip("/") in self.md)   # só o caminho, sem a consulta


if __name__ == "__main__":
    unittest.main()
