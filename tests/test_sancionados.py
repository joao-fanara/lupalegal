"""Prova a regra de data da aba Fornecedores sancionados (/painel/sancionados).

É a única decisão de negócio da tela: contrato assinado depois do início da sanção. O resto é junção
de duas bases. Não depende de banco: roda o método puro pelo PHP e confere o resultado.
"""
import shutil
import subprocess
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
PHP = shutil.which("php")


def _php(v):
    """Literal PHP a partir de um valor Python (None vira null, o resto vira string)."""
    if v is None:
        return "null"
    return "'" + str(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def posterior(contrato, inicio):
    """Chama Sancionados::posterior() no PHP e devolve o booleano."""
    codigo = (
        "require 'app/Sancionados.php';"
        f"var_export(Sancionados::posterior({_php(contrato)}, {_php(inicio)}));"
    )
    r = subprocess.run([PHP, "-r", codigo], cwd=RAIZ, capture_output=True, text=True)
    if r.returncode != 0:
        raise AssertionError(f"PHP falhou: {r.stderr}")
    return r.stdout.strip() == "true"


@unittest.skipIf(PHP is None, "php não está no PATH")
class RegraDeData(unittest.TestCase):
    def test_contrato_depois_da_sancao(self):
        self.assertTrue(posterior("2026-02-27", "2025-06-16"))

    def test_contrato_antes_da_sancao(self):
        self.assertFalse(posterior("2024-01-10", "2025-06-16"))

    def test_mesma_data_nao_e_depois(self):
        self.assertFalse(posterior("2025-06-16", "2025-06-16"))

    def test_sem_data_nao_afirma_nada(self):
        self.assertFalse(posterior(None, "2025-06-16"))
        self.assertFalse(posterior("2026-02-27", None))
        self.assertFalse(posterior("", ""))

    def test_data_malformada_nao_quebra(self):
        self.assertFalse(posterior("27/02/2026", "2025-06-16"))
        self.assertFalse(posterior("2026-2-7", "2025-06-16"))


class TelaExiste(unittest.TestCase):
    def test_view_e_rota(self):
        self.assertTrue((RAIZ / "app" / "Views" / "painel" / "sancionados.php").is_file())
        roteador = (RAIZ / "public" / "painel" / "index.php").read_text(encoding="utf-8")
        self.assertIn("'/painel/sancionados'", roteador)
        self.assertIn("ver('painel/sancionados'", roteador)

    def test_outro_ente_nao_vira_anterior(self):
        """Sanção que não alcança o Estado não responde "Anterior à sanção" (a data não foi comparada)."""
        v = (RAIZ / "app" / "Views" / "painel" / "sancionados.php").read_text(encoding="utf-8")
        self.assertRegex(
            v,
            r"if \(!\$l\['alcanca'\]\) \{\s*echo 'Não se aplica: a sanção não alcança o Estado';\s*\} else \{\s*\$partes = \[\];",
        )
        self.assertIn("e mais <?= count($ss) - 1 ?>", v)

    def test_classe_carrega_sem_banco(self):
        if PHP is None:
            self.skipTest("php não está no PATH")
        r = subprocess.run([PHP, "-r", "require 'app/Sancionados.php'; echo class_exists('Sancionados') ? 'ok' : 'nao';"],
                           cwd=RAIZ, capture_output=True, text=True)
        self.assertEqual(r.stdout.strip(), "ok", r.stderr)


if __name__ == "__main__":
    unittest.main()
