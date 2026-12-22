"""Trava dos diagramas interativos (docs/fluxos/archify): cada trecho citado sai do código atual, a página cita o mesmo
que a fonte, está marcada como pt-BR, os números de fatores batem com Empresas e o SHA-256 da ficha de autenticação confere.

Falhou? Rode `python tools/archify_painel.py` (precisa do archify na versão fixada e de Node) e faça o commit do resultado.
"""
import subprocess
import sys
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(RAIZ / "tools"))
import archify_painel  # noqa: E402


class Archify(unittest.TestCase):
    def test_em_dia_com_o_codigo(self):
        self.assertEqual(archify_painel.conferir(), [])

    def test_feedback_sem_email(self):
        bruto = ('<a class="page-feedback-item" role="menuitem" href="mailto:x@y.z">\n  <span>x@y.z</span>\n</a>\n'
                 '<div class="page-feedback-divider" role="separator"></div>\n'
                 '<button class="page-feedback-item page-feedback-copy" type="button" data-copy-email="x@y.z">\n</button>\n'
                 '<a class="page-feedback-item" href="https://github.com/a/b/issues">issue</a>\n')
        saida = archify_painel.sem_email_de_feedback(bruto)
        self.assertNotIn("x@y.z", saida)
        self.assertIn("issues", saida)

    def test_trecho_comeca_no_simbolo(self):
        """Símbolo: a primeira linha é a definição. Trecho: a primeira linha traz o texto de início da âncora."""
        import json
        ancoras = json.loads(archify_painel.ANCORAS.read_text(encoding="utf-8"))
        for d in archify_painel.DIAGRAMAS:
            for caixa, lista in ancoras[d].items():
                for a in lista:
                    s = archify_painel.resolver(a)
                    primeira = (RAIZ / s["path"]).read_text(encoding="utf-8").split("\n")[s["line"] - 1]
                    with self.subTest(trecho=f"{s['path']}:{s['line']}"):
                        self.assertLess(s["line"], s["end_line"])
                        self.assertIn(a.get("simbolo") or a["inicio"], primeira)

    def test_cada_caixa_cita_no_maximo_tres_trechos(self):
        for diagrama in archify_painel.trechos().values():
            for caixa, fontes in diagrama.items():
                self.assertLessEqual(len(fontes), 3, caixa)

    def test_conferencia_acusa_numero_errado(self):
        """A trava pega um total de fatores errado escrito numa caixa (prova de que o teste não passa por vazio)."""
        original = archify_painel.PASTA
        import json, shutil, tempfile
        with tempfile.TemporaryDirectory() as tmp:
            for f in original.iterdir():
                shutil.copy(f, tmp)
            caminho = Path(tmp) / "painel-funcoes.archify.json"
            d = json.loads(caminho.read_text(encoding="utf-8"))
            for c in d["components"]:
                if c["id"] == "scoreEmp":
                    c["explanation"] = "99 fatores, teto 100."
            caminho.write_text(json.dumps(d, ensure_ascii=False), encoding="utf-8")
            archify_painel.PASTA = Path(tmp)
            try:
                self.assertTrue(any("99 fatores" in p for p in archify_painel.conferir_contagens()))
            finally:
                archify_painel.PASTA = original

    def test_linha_de_comando(self):
        r = subprocess.run([sys.executable, str(RAIZ / "tools" / "archify_painel.py"), "--verificar"], capture_output=True, text=True)
        self.assertEqual(r.returncode, 0, r.stdout + r.stderr)

    def test_node_resolve_launcher_cmd_e_ausencia(self):
        """No Windows, o Node pode ser um launcher .CMD: o nome solto não basta para CreateProcess."""
        from unittest.mock import patch
        with patch.object(archify_painel.shutil, "which", return_value=r"C:\ferramentas\node.CMD"):
            self.assertEqual(archify_painel._node(), r"C:\ferramentas\node.CMD")
        with patch.object(archify_painel.shutil, "which", return_value=None):
            with self.assertRaisesRegex(archify_painel.Erro, "Node não encontrado"):
                archify_painel._node()


if __name__ == "__main__":
    unittest.main()
