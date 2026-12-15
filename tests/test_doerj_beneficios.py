import io
import subprocess
import unittest
from contextlib import redirect_stderr
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest.mock import patch

from tools import doerj_beneficios as b


class BeneficiosCronTest(unittest.TestCase):
    def test_baixa_e_carrega_as_duas_fontes(self):
        with TemporaryDirectory() as tmp:
            chamadas = []

            def run(cmd, check):
                chamadas.append(cmd)

            with patch.object(b.subprocess, "run", side_effect=run):
                self.assertEqual(b.main(["--trabalho", tmp]), 0)

            nomes = [Path(c[1]).name for c in chamadas]
            self.assertEqual(nomes, [
                "sefaz_beneficios.py", "sefaz_beneficios.py",
                "codin_cppde.py", "codin_cppde.py",
            ])
            self.assertEqual([c[2] for c in chamadas], ["--baixar", "--carregar", "--baixar", "--carregar"])
            self.assertEqual([Path(c[3]).name for c in chamadas],
                             ["sefaz-beneficios.json", "sefaz-beneficios.json", "cppde.xlsx", "cppde.xlsx"])

    def test_falha_em_uma_fonte_nao_impede_a_outra(self):
        with TemporaryDirectory() as tmp:
            chamadas = []

            def run(cmd, check):
                if Path(cmd[1]).name == "sefaz_beneficios.py":
                    raise subprocess.CalledProcessError(1, cmd)
                chamadas.append(cmd)

            erro = io.StringIO()
            with patch.object(b.subprocess, "run", side_effect=run), redirect_stderr(erro):
                self.assertEqual(b.main(["--trabalho", tmp]), 0)

            self.assertEqual([Path(c[1]).name for c in chamadas], ["codin_cppde.py", "codin_cppde.py"])
            self.assertIn("sefaz_beneficios.py falhou", erro.getvalue())

    def test_cria_a_pasta_de_trabalho(self):
        with TemporaryDirectory() as tmp:
            destino = Path(tmp) / "beneficios"
            with patch.object(b.subprocess, "run", side_effect=lambda cmd, check: None):
                self.assertEqual(b.main(["--trabalho", str(destino)]), 0)
            self.assertTrue(destino.is_dir())


if __name__ == "__main__":
    unittest.main()
