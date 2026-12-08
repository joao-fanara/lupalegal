"""Rodada 3 do mascarador público: layouts de ID funcional que escapavam (revisão de segurança 5b, 2026-10-21).

O número 2810962 é fictício. O que tem de continuar no texto também está aqui: o mascaramento não pode apagar o
Id editorial do IOERJ nem número de processo, portaria ou decreto.
"""

from unittest import TestCase, main

from tools.lgpd import ID_OCULTO, mascarar


class Rodada3LgpdTest(TestCase):
    ESCAPAVAM = [
        "FULANO TESTE ID: 2810962, do cargo",
        "FULANO TESTE, ID nº 2810962, do cargo",
        "FULANO TESTE, ID Nº 2810962, do cargo",
        "FULANO TESTE, Id nº 2810962, do cargo",
        "FULANO TESTE, Matrícula/ID 2810962, do cargo",
        "FULANO TESTE, Funcional nº 2810962, do cargo",
        "FULANO TESTE, identificação funcional 2810962, do cargo",
        "FULANO TESTE, ID Funcio-\nnal 2810962, do cargo",
        "FULANO TESTE, I.D. Funcional 2810962, do cargo",
        "FULANO TESTE, ID Funcional Nº 2.810.962-7, do cargo",
    ]

    def test_layouts_que_deixavam_o_id_passar_agora_saem(self):
        for texto in self.ESCAPAVAM:
            saida, n = mascarar(texto)
            self.assertNotIn("2810962", saida.replace(".", ""), texto)
            self.assertIn(ID_OCULTO, saida, texto)
            self.assertIn("FULANO TESTE", saida)
            self.assertGreaterEqual(n, 1, texto)

    def test_o_que_nao_e_id_de_pessoa_continua_no_texto(self):
        for texto in [
            "Extrato de Termo (Id: 2705778), publicado",            # Id editorial do IOERJ
            "Id: 2765345",                                          # idem, no fim da matéria
            "Portaria nº 4189721-8 de 2026",                        # número de portaria
            "conforme Decreto Funcional 50.413 e processo SEI-150001/001119/2026",
            "publicado em Pág. 35, ID 2717737, e republicado",      # Id editorial citado no meio da frase
            "Processo nº SEI-260006/014795/2026 e matrícula 43698",  # matrícula curta
            "Resolução nº 2810962/2026",
            "INSUFLAMENTO DE AR - ID: 111955 - Código 12",              # código de item de compra (6 dígitos)
        ]:
            saida, n = mascarar(texto)
            self.assertEqual((saida, n), (texto, 0), texto)

    def test_o_observatorio_continua_vendo_o_id_quando_pede(self):
        for texto in self.ESCAPAVAM:
            saida, _ = mascarar(texto, manter_id_funcional=True)
            self.assertIn("2810962", saida.replace(".", ""), texto)

    def test_limite_aceito_numero_solto_em_coluna_de_tabela(self):
        # "2810962-7" sozinho numa célula é indistinguível de portaria ou processo: fica (limite documentado, ~300 em 36 mil).
        saida, n = mascarar("TESTE SILVA 2810962-7 Assessor")
        self.assertEqual(n, 0)


if __name__ == "__main__":
    main()
