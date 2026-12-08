"""Rodada 4 da máscara: pontuação e "nº" estragado entre o rótulo "ID funcional" e o número (achados nos dumps públicos de 2026-10-22). Números fictícios."""

from unittest import TestCase, main

from tools.lgpd import mascarar

CASOS = [
    "a servidora Maria Teste- Id. Funcional, 2810962-1, para a realização",
    "SEPLAG; JOAO TESTE, ID Funcional nº nº 2810962-1, representante da",
    "1º Fiscal: Pedro Teste - ID Funcional nº nº 2810962-1\n2º Fiscal",
    "Chefe, Id. Funcional, nº 28109621, Chefe da Seção I",
    "Rodrigo Teste -ID Funcional- nº 2810962-1\nMEMBROS TITULARES",
    "Assistente Social, ID. Funcional: nº 2810962-1, CRESS/7ª REGIÃO",
    "Inspetor de Polícia, ID. Funcional: nº28109621 - o 1º Período",
    "Josefa Teste - ID Funcional: nº 2810962-1.\n§ 1º",
    "AMANDA TESTE - ID. Funcional nº:: 28109621\n(Fiscal",
    "Eduardo Teste Id Funcional ; 2810962-1 da DGS/DSS",
    "servidor LUIZ TESTE, ID. Funcional de nº 28109621, por JULIO",
    "Paulo Teste Id Funcional; 2.810.962-1 e Comissão",
    "fica retificado o ID Funcional para 2810962-1, da servidora",
    "Marcos Teste - ID funcional e n.º: 28109621\nEronilson",
    "ocupado por Hugo Teste, ID Funcional nª 28109621. Processo nº",
    "Heberlim Teste, ID Funcional n?º 2810962-1. Processo",
    "servidor YURI TESTE, ID Funcional nÚ 28109621 para, sem prejuízo",
    "GLAUCO TESTE, ID FUNCIONAL Nª 281096-1, do cargo",
    "Valéria Teste, ID. Funcional n28109621. Processo nº",
    "Cláudia Teste, ID Funcional n§ 2810962-1.\nProcesso",
    "Sandra Teste, Id. Funcional np 28109621.\nArt. 1p",
    "Carla Teste - ID Funcional ri ° 2810962-1\n- Wanessa",
    "Severina Teste, Id Funcional n 28109621, falecida",
    "Titular: Rosane Teste - Id. Funcional:/2810962-1\n- Suplente",
    "Artur Teste - ID Funcional:_28109621;II - Martha",
    "Anote-se que o ID Funcional correto é 28109621/1 e não",
    "GILSON TESTE, ID. Funcional/ mat. 2810962-1, Servente",
    "Bahari Teste, RG: 12.345, ID Funcional: .2810962\nGESTOR",
    "Apostilada para constar que o ID funcional é 28109621 e não como",
    "NAYARA TESTE, ID. Funcional nº al 2810962-1,\nvínculo",
    "VIVIANE TESTE, ID FUNCIONAL Mº 2810962-1, do cargo",
    "Jose Teste, Id. Funcional l2810962-1, como Coo",
    "Karl Teste, ID Funcional nº CBMERJ 2810962122, do Quadro",
]


class Rodada4Test(TestCase):
    def test_nenhum_numero_sobra_nos_layouts_pontuados(self):
        for c in CASOS:
            saida, n = mascarar(c)
            self.assertNotRegex(saida, r"\d{6}|\d\.\d{3}\.\d{3}", c)
            self.assertGreaterEqual(n, 1, c)

    def test_o_que_nao_e_id_fica(self):
        for c in ("Processo nº SEI-150001/001234/2026, Id: 2705778", "Decreto nº 49.123, de 05 de agosto de 2024",
                  "ID Funcional dos servidores consta do Anexo I", "Portaria nº 2810962/2026 - ID Funcional",
                  "ID Funcional nomeado em 2026"):
            self.assertEqual(mascarar(c)[0], c)

    def test_mantem_o_id_na_area_restrita(self):
        self.assertIn("2810962-1", mascarar("Maria Teste, Id. Funcional, 2810962-1, para", manter_id_funcional=True)[0])


if __name__ == "__main__":
    main()
