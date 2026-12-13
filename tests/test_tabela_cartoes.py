"""Trava a regra de tabela em cartões: CSS no celular, rótulos via JS e carregamento nos dois layouts.

A tabela original continua no HTML e continua legível sem JavaScript; o cartão é melhoria progressiva.
"""
import re
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
CSS = (RAIZ / "public/assets/css/tabela-cartoes.css").read_text(encoding="utf-8")
JS = (RAIZ / "public/assets/js/tabela-cartoes.js").read_text(encoding="utf-8")
LAYOUT = (RAIZ / "app/Views/layout.php").read_text(encoding="utf-8")
PAINEL = (RAIZ / "app/Views/painel/_layout.php").read_text(encoding="utf-8")


class TabelaEmCartoes(unittest.TestCase):
    def test_css_so_no_celular_e_com_rotulos(self):
        assert re.search(r"@media \(max-width: 760px\)", CSS)
        assert ".tabela-cartoes thead" in CSS and "clip-path: inset(50%)" in CSS
        assert not re.search(r"\.tabela-cartoes thead\s*\{[^}]*display:\s*none", CSS, re.S)
        assert re.search(r"\.tabela-cartoes td[\s,].*?\{[^}]*display:\s*block", CSS, re.S)
        assert "content: attr(data-label)" in CSS
        assert re.search(r"\.tabela-cartoes td::before[^{]*\{[^}]*display:\s*block", CSS, re.S)
        assert ".manual .tabela-cartoes" in CSS and "min-width: 0" in CSS

    def test_js_copia_cabecalhos_e_preserva_a_tabela_sem_js(self):
        assert "tHead" in JS and "data-label" in JS
        assert "tabela-cartoes" in JS
        assert "tabela-creditos-card" in JS and "tabela-credito-zoom" in JS
        assert "rowSpan" in JS and "colSpan" in JS
        assert "tabela-rolante--cartoes" in JS
        # O script só melhora; a tabela não é removida nem recriada.
        assert "innerHTML" not in JS and "replaceChild" not in JS

    def test_dois_layouts_carregam_o_css_e_o_js(self):
        for nome, texto in (("layout.php", LAYOUT), ("painel/_layout.php", PAINEL)):
            assert "/assets/css/tabela-cartoes.css" in texto, nome
            assert "/assets/js/tabela-cartoes.js" in texto, nome

    def test_tabela_de_creditos_continua_com_a_regra_propria(self):
        base = (RAIZ / "public/assets/css/base.css").read_text(encoding="utf-8")
        assert ".pagina-creditos .tabela-creditos-card" in base
        assert "data-label" in (RAIZ / "app/Views/creditos.php").read_text(encoding="utf-8")


if __name__ == "__main__":
    unittest.main()
