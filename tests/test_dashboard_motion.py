"""Prova focal de apresentação em views reais, com fixture sem banco."""
from pathlib import Path
import re
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]
FIXTURE = ROOT / "tests" / "provar_dashboard_motion.php"

class DashboardMotion(unittest.TestCase):
    def render(self, mode):
        result = subprocess.run(["php", str(FIXTURE), mode], capture_output=True, check=True)
        self.assertFalse(result.stderr, result.stderr.decode("utf-8", "replace"))
        html = result.stdout.decode("utf-8")
        self.assertNotRegex(html, r'\sstyle=|<script(?![^>]*\bsrc=)')
        return html

    def test_overview(self):
        html = self.render("geral")
        self.assertIn('data-lupa-motion="percurso"', html)
        self.assertIn('data-lupa-motion="numeros"', html)
        self.assertIn('/assets/js/dashboard-motion.js', html)
        self.assertEqual(html.count('<article class="painel numero">'), 3)
        self.assertIn('<strong>248</strong>', html)
        self.assertIn('href="/painel/contratos"', html)

    def test_orgao(self):
        html = self.render("orgao")
        self.assertIn('data-lupa-motion="radar"', html)
        self.assertIn('data-lupa-motion="barras"', html)
        self.assertIn('class="radar-pasta" pathLength="1" points=', html)
        self.assertIn('class="radar-mediana" points=', html)
        self.assertIn('Os cinco eixos, em texto', html)
        self.assertIn('href="/painel/contratos?orgao=xyz&amp;fator=ficticio"', html)
        self.assertIn('18<span class="oculto-visualmente">', html)

    def test_no_invented_radar(self):
        for mode in ("pequena", "vazia"):
            with self.subTest(mode=mode):
                html = self.render(mode)
                self.assertNotIn('class="radar"', html)
                self.assertNotIn('class="radar-pasta"', html)

    def test_triagem_labels(self):
        html = self.render("triagem")
        labels = re.findall(r"<dt>(.*?)</dt>", html)
        self.assertEqual(labels, ["Situação na Receita", "Sanções", "TCE-RJ", "Órgãos contratantes", "Valor contratado no Estado", "Indícios"])
        self.assertIn("123.456,78", html)
        css = (ROOT / "public/assets/css/painel.css").read_text(encoding="utf-8")
        self.assertIn(".triagem .dados > dt", css)
        self.assertIn("--rotulo-campo: #ffb477;", css)
        self.assertIn("--rotulo-campo: #9a4218;", css)
        self.assertIn("color:var(--rotulo-campo)", css)
        self.assertIn("html .tabela-cartoes td[data-label]::before", css)
        self.assertIn(".dados > dd { font-size:1rem; font-weight:400; }", css)
        self.assertIn("border-top: 1px solid var(--filete)", css)

    def test_dossie_editorial_labels(self):
        result = subprocess.run(["php",str(ROOT / "tests/provar_rotulos_editoriais.php")],capture_output=True,check=True)
        self.assertFalse(result.stderr, result.stderr.decode("utf-8", "replace"))
        html = result.stdout.decode("utf-8")
        self.assertIn('<article class="manual dossie">',html)
        self.assertIn('<th scope="col">Capital</th>',html)
        self.assertIn('<td>R$ 200 mil</td>',html)
        self.assertIn('class="nivel nivel--alto"',html)
        self.assertIn('/assets/js/tabela-cartoes.js',html)

    def test_progressive_css_js(self):
        css = (ROOT / "public/assets/css/painel.css").read_text(encoding="utf-8")
        js = (ROOT / "public/assets/js/dashboard-motion.js").read_text(encoding="utf-8")
        self.assertIn("@media screen and (prefers-reduced-motion: no-preference)", css)
        self.assertIn("@media print, (prefers-reduced-motion: reduce)", css)
        self.assertIn('observer.unobserve(entry.target)', js)
        self.assertIn('prefers-reduced-motion: reduce', js)
        for side_effect in ("fetch(", "XMLHttpRequest", "localStorage", "sessionStorage", "innerHTML", "scrollTo", "setInterval"):
            self.assertNotIn(side_effect, js)

if __name__ == "__main__":
    unittest.main()
