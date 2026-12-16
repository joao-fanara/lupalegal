import io
import unittest
from contextlib import redirect_stderr
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest.mock import patch

from tools import doerj_beneficios as beneficios


class BeneficiosCronTest(unittest.TestCase):
    def test_rejeita_fotografias_vazias_conflitantes_ou_truncadas(self):
        anteriores = {str(n) for n in range(10)}
        casos = ([], [{"chave": "0", "nome": "A"}, {"chave": "0", "nome": "B"}], [{"chave": str(n)} for n in range(8)])
        for linhas in casos:
            with self.subTest(linhas=linhas), self.assertRaises(ValueError):
                beneficios.conferir_fotografia(linhas, anteriores)

    def test_consolida_repeticoes_identicas(self):
        linha = {"chave": "0", "nome": "A"}
        self.assertEqual(beneficios.conferir_fotografia([linha, linha.copy()], {"0"}), [linha])

    def test_permite_alteracao_de_dez_por_cento(self):
        anteriores = {str(n) for n in range(10)}
        beneficios.conferir_fotografia([{"chave": str(n)} for n in range(1, 11)], anteriores)

    def test_processa_outra_fonte_e_sinaliza_falha(self):
        with TemporaryDirectory() as pasta:
            with patch.object(beneficios, "atualizar", side_effect=[ValueError("teste"), None]) as atualizar:
                with redirect_stderr(io.StringIO()) as erro:
                    self.assertEqual(beneficios.main(["--trabalho", pasta, "--verificar"]), 1)
                self.assertIn("Dados anteriores preservados", erro.getvalue())
                self.assertEqual([chamada.args for chamada in atualizar.call_args_list],
                                 [("sefaz", Path(pasta), True, None), ("codin", Path(pasta), True, None)])

    def test_executa_so_a_fonte_escolhida(self):
        with TemporaryDirectory() as pasta:
            with patch.object(beneficios, "atualizar") as atualizar:
                self.assertEqual(beneficios.main(["--trabalho", pasta, "--fonte", "codin"]), 0)
                atualizar.assert_called_once_with("codin", Path(pasta), False, None)
