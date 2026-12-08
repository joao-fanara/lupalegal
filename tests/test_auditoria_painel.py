"""Trava da tela /painel/auditoria: app/dados/auditoria tem de estar em dia com docs/fluxos.

Falhou? Rode `python tools/auditoria_painel.py` (e `--desenhar`, com o mermaid-cli, se um fluxograma mudou).
"""
import subprocess
import sys
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent


class AuditoriaDoPainel(unittest.TestCase):
    def test_gerado_em_dia(self):
        r = subprocess.run([sys.executable, str(RAIZ / "tools" / "auditoria_painel.py"), "--verificar"], capture_output=True, text=True)
        self.assertEqual(r.returncode, 0, r.stdout + r.stderr)


if __name__ == "__main__":
    unittest.main()
