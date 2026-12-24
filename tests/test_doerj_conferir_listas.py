"""A trava das listas acusa nome partido, nome sumido e duas pessoas na mesma linha. Nomes fictícios."""
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "tools"))
from doerj_conferir_listas import avaliar  # noqa: E402

LISTA = [f"1{i:05} alfa{chr(97 + i % 26)} beta{chr(97 + i // 26)} gama 7\n" for i in range(60)]


def motivos(novos, velhos=LISTA):
    return {x[2] for x in avaliar({"d": velhos}, {"d": novos})[1]}


class ConferirListasTest(unittest.TestCase):
    def test_lista_igual_passa(self):
        self.assertEqual(motivos(LISTA), set())

    def test_nota_no_meio_do_nome_reprova(self):
        self.assertEqual(motivos([t.replace(" gama 7", " 7\ngama") for t in LISTA]), {"sequência", "cobertura"})

    def test_quebra_no_meio_do_nome_reprova_so_a_sequencia(self):
        self.assertEqual(motivos([t.replace(" gama", "\ngama") for t in LISTA]), {"sequência"})

    def test_duas_pessoas_na_mesma_linha_reprova(self):
        self.assertEqual(motivos(LISTA + ["100001 100002 alfa beta omega psi 7"]), {"associação"})

    def test_dia_que_sumiu_reprova(self):
        self.assertEqual({x[2] for x in avaliar({"d": LISTA}, {})[1]}, {"sequência", "cobertura"})

    def test_lista_curta_aceita_um_nome_e_nao_dois(self):
        curta = LISTA[:10]
        self.assertEqual(motivos(curta[1:], curta), set())
        self.assertEqual(motivos(curta[2:], curta), {"sequência", "cobertura"})


if __name__ == "__main__":
    unittest.main()
