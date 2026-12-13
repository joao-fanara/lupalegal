"""Prova o modelo de dispositivos (artigo, parágrafo, inciso, alínea)."""

import unittest

from tools import doerj_leis_dispositivos as dispositivos


class DispositivosTest(unittest.TestCase):
    def test_autoteste(self):
        self.assertEqual(dispositivos.autoteste(), 0)

    def test_artigo_com_sufixo_e_paragrafo_unico(self):
        texto = (
            "Art. 1º-A Esta lei altera a anterior.\n"
            "Parágrafo único. Aplica-se aos casos previstos.\n"
        )
        caminhos = [d["caminho"] for d in dispositivos.dispositivos(texto)]
        self.assertEqual(caminhos, ["art-1-a", "art-1-a-par-unico"])

    def test_texto_sem_artigo_nao_inventa_unidade(self):
        self.assertEqual(dispositivos.dispositivos("O GOVERNADOR DO ESTADO DO RIO DE JANEIRO"), [])

    def test_artigo_para_no_proximo_artigo(self):
        texto = "Art. 1º Caput.\n§ 1º Parágrafo.\nArt. 2º Outro.\n"
        unidades = {d["caminho"]: d for d in dispositivos.dispositivos(texto)}
        self.assertEqual(unidades["art-1"]["fim"], unidades["art-2"]["inicio"])


if __name__ == "__main__":
    unittest.main()
