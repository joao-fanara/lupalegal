"""Regressões do leitor de anexos. Só pessoas e IDs fictícios."""

from unittest import TestCase, main

from tools.doerj_anexos import _papel, anexos_da_materia, ler_linha


def materia(texto):
    return {"id_ioerj": "1", "data_pub": "2026-09-16", "pagina": 2, "texto": texto}


class AnexosTest(TestCase):
    def test_forma_a_id_nome_cargo_simbolo(self):
        self.assertEqual(ler_linha("42748976 Maria Teste Silva Assessor DAS-8"),
                         {"pessoa": "Maria Teste Silva", "id_funcional": "42748976", "cargo": "Assessor", "simbolo": "DAS-8"})

    def test_forma_b_nome_id_cargo_simbolo_e_ignora_ultimo_ocupante(self):
        r = ler_linha("Jose Teste Gerk 51789043 Subsecretário de Estado SS Carlos Outro Vinhais - 30090369 Subsecretaria X")
        self.assertEqual((r["pessoa"], r["simbolo"]), ("Jose Teste Gerk", "SS"))
        self.assertNotIn("Vinhais", str(r))

    def test_efetivo_sem_cargo_em_comissao(self):
        self.assertEqual(ler_linha("23763159 Bianca Teste Pereira EFETIVO"),
                         {"pessoa": "Bianca Teste Pereira", "id_funcional": "23763159", "cargo": None, "simbolo": "EFETIVO"})

    def test_id_colado_ao_nome_e_caixa_alta(self):
        r = ler_linha("51667657ALICE TESTE DE SOUZA AJUDANTE I DAI-1")
        self.assertEqual((r["pessoa"], r["cargo"], r["simbolo"]), ("ALICE TESTE DE SOUZA", "AJUDANTE I", "DAI-1"))

    def test_o_id_da_linha_e_o_da_pessoa_e_nao_o_do_ultimo_ocupante(self):
        r = ler_linha("Jose Teste Gerk 51789043 Chefe SS Outro Nome - 30090369 Subsecretaria X")
        self.assertEqual(r["id_funcional"], "51789043")
        self.assertNotIn("30090369", str(r))

    def test_id_com_hifen_tambem_e_reconhecido(self):
        self.assertEqual(ler_linha("Maria Teste Silva 5155323-6 Assessor DAS-8")["id_funcional"], "51553236")

    def test_id_de_outra_pessoa_misturado_ao_texto_recusa_a_linha(self):
        # O ID do último ocupante (5155323-6) caiu no meio do cargo: gravar atribuiria o dado
        # à pessoa errada. A linha é recusada e contada como ilegível.
        self.assertIsNone(ler_linha("Lucas Teste Souza Diretor - Escola de Gestao 5155323-6 Felicio Outro DAS-6"))

    def test_id_barra_e_hifen_viram_a_mesma_chave(self):
        self.assertEqual(ler_linha("51703394/1 Maria Teste Silva Assessor DAS-8")["id_funcional"],
                         ler_linha("Maria Teste Silva 51703394-1 Assessor DAS-8")["id_funcional"])

    def test_nome_com_uma_palavra_so_nao_e_servidor(self):
        self.assertIsNone(ler_linha("42748976 Maria Assessor DAS-8"))

    def test_papel_so_quando_o_cabecalho_diz(self):
        self.assertEqual(_papel("ANEXO II SERVIDORES NOMEADOS"), "nomeado")
        self.assertEqual(_papel("ANEXO III (EXONERAÇÃO) NOME DO SERVIDOR"), "exonerado")
        self.assertEqual(_papel("ANEXO III ID FUNCIONAL NOME DO SERVIDOR CARGO"), "indeterminado")

    def test_cabecalho_misto_nao_vira_nomeado(self):
        self.assertEqual(_papel("SERVIDORES NOMEADOS, TRANSFERIDOS E REGRESSADOS PARA A PM"), "indeterminado")

    def test_materia_conta_lidas_sem_nome_e_ilegiveis(self):
        t = "\n".join(["Art. 1º conforme Anexo.", "ANEXO II", "ID FUNCIONAL NOME DO SERVIDOR CARGO SÍMBOLO",
                        "42748976 Maria Teste Silva Assessor DAS-8",
                        "51703394/1 Assistente II DAI-6 SECC",
                        "50000001 (algo estranho) DAS-6"])
        lidas, ilegiveis, sem_nome, vagos = anexos_da_materia(materia(t))
        self.assertEqual((len(lidas), ilegiveis, sem_nome, vagos), (1, 1, 1, 0))
        self.assertEqual(lidas[0]["anexo"], "II")

    def test_nome_quebrado_em_hifen_e_unido(self):
        t = "ANEXO III\nVanessa de Oliveira Costa Figuei-\nredo 50767615 Coordenador DAS-8"
        lidas, _, _, _ = anexos_da_materia(materia(t))
        self.assertEqual([x["pessoa"] for x in lidas], ["Vanessa de Oliveira Costa Figueiredo"])

    def test_cargo_vago_com_ultimo_ocupante_nao_e_pessoa_nem_ilegivel(self):
        t = "\n".join(["ANEXO III", "ID NOME CARGO SÍMBOLO",
                        "51667657 (último ocupante) Alessandra Teste de Assis Melo Assistente DAS-6",
                        "51667658(último ocupante) EDUARDO TESTE DE AZEVEDO AJUDANTE I DAI-1",
                        "42748976 Maria Teste Silva Assessor DAS-8"])
        lidas, ilegiveis, sem_nome, vagos = anexos_da_materia(materia(t))
        self.assertEqual(([x["pessoa"] for x in lidas], ilegiveis, sem_nome, vagos), (["Maria Teste Silva"], 0, 0, 2))


if __name__ == "__main__":
    main()
