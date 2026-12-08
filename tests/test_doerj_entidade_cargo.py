"""Entidade do cargo por decisão: o que entra no filtro "SECTI" além da classificação da matéria.

Os trechos seguem a forma das matérias reais do DOERJ que motivaram a tabela
(lista da Casa Civil de 06/11/2026, atos do Governador de 20/03 e 07/10/2026),
com nomes, IDs e processos fictícios.
"""
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "tools"))

from doerj_entidade_cargo import entidade_do_orgao, entidades_da_materia  # noqa: E402

LISTA_CASA_CIVIL = (
    "O SECRETÁRIO DE ESTADO DA CASA CIVIL, no uso de suas atribuições legais, RESOLVE: "
    "NOMEAR FULANA DE TAL para exercer, com validade a contar de 28 de outubro de 2026, o cargo em comissão de "
    "Superintendente, símbolo DAS-8, da Superintendência de Ensino Superior e Pesquisa, da Subsecretaria de "
    "Conhecimento, Pesquisa e Formação - SUBCON, do Gabinete do Secretário, da Secretaria de Estado de Ciência, "
    "Tecnologia e Inovação, em vaga resultante da transferência estabelecida pelo Decreto nº 50.472, de 16 de "
    "setembro de 2026. Processo nº SEI-000000/000001/2026. "
    "NOMEAR BELTRANO DE SOUZA para exercer, com validade a contar de 03 de novembro de 2026, o cargo em comissão "
    "de Superintendente, símbolo DAS-8, da Subsecretaria de Inovação e Ambientes Produtivos - SUBINOV, do Gabinete "
    "do Secretário, da Secretaria de Estado de Ciência, Tecnologia e Inovação, em vaga resultante da transferência "
    "estabelecida pelo Decreto nº 50.472, de 16 de setembro de 2026. Processo nº SEI-000000/000002/2026. "
    "NOMEAR CICLANO PEREIRA, ID FUNCIONAL Nº [ID omitido], para exercer o cargo em comissão de Gerente, símbolo "
    "DAS-7, da Gerência de Licenciamento Agropecuário e Florestal, da Diretoria de Licenciamento Ambiental, do "
    "Instituto Estadual do Ambiente do Rio de Janeiro - INEA, anteriormente ocupado por FULANO ANTIGO, ID Funcional "
    "nº [ID omitido]. Processo nº SEI-000000/000003/2026."
)

GOVERNADOR_SECRETARIA = (
    "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO, no uso de suas atribuições constitucionais e legais, RESOLVE: "
    "EXONERAR, FULANO ANTERIOR, a pedido, ID FUNCIONAL Nº [ID omitido], do cargo de Secretário de Estado, símbolo "
    "SE, da Secretaria de Estado de Ciência, Tecnologia e Inovação. "
    "NOMEAR FULANA NOVA, ID FUNCIONAL Nº [ID omitido], para exercer o cargo de Secretária de Estado, símbolo SE, da "
    "Secretaria de Estado de Ciência, Tecnologia e Inovação, em vaga anteriormente ocupada por FULANO ANTERIOR. "
    "NOMEAR MARIA DA SILVA para exercer o cargo em comissão de Diretor de Polo, símbolo CECIERJ IV, dos "
    "Polos/Postos Regionais, da Diretoria de Polos Regionais, da Vice-Presidência de Educação Superior à Distância, "
    "da Fundação Centro de Ciências e Educação Superior à Distância do Estado do Rio de Janeiro - CECIERJ, da "
    "Secretaria de Estado de Ciência, Tecnologia e Inovação, anteriormente ocupado por JOANA ANTIGA."
)

FUSAO = (
    "NOMEAR FULANO DA FUSAO, ID FUNCIONAL Nº [ID omitido], para exercer o cargo de Secretário de Estado, símbolo SE, "
    "da Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio, Serviços, Ciência, Tecnologia e "
    "Inovação. Processo nº SEI-000000/000004/2026."
)

FAETEC_VINCULADA = (
    "EXONERA, a pedido, FULANA INSPETORA, Inspetor de Alunos - 40h, ID [ID omitido], referência TEC ADMG8, a contar "
    "de 20 de outubro de 2025, da Fundação de Apoio à Escola Técnica do Estado do Rio de Janeiro - FAETEC, "
    "vinculada à Secretaria de Estado de Ciência, Tecnologia e Inovação, do Quadro Permanente de Pessoal Civil."
)


# O PDF partiu "Fundação" em volta da data (portaria 683 de 13/03/2024): o extrator não vê o ente.
FAETEC_EMBARALHADA = (
    "EXONERA, a pedido, FULANA AGENTE, Agente Administrativo - 40H, ID. Funcional nº [ID omitido], referência TEC "
    "ADMG4, a contar de 25 de janeiro de 2024, da FunRio de Janeiro, 06 de março de 2024 dação de Apoio à Escola "
    "Técnica do Estado do Rio de Janeiro - FAETEC, vinculada à Secretaria de Estado de Ciência, Tecnologia e Inovação, "
    "do Quadro Permanente de Pessoal Civil do Poder Executivo do Estado do Rio de Janeiro."
)

class EntidadeDoOrgao(unittest.TestCase):
    def test_secretaria_e_as_subsecretarias_sao_secti(self):
        self.assertEqual(entidade_do_orgao("Secretaria de Estado de Ciência, Tecnologia e Inovação"), "secti")

    def test_grafia_sem_o_de_do_diario(self):
        self.assertEqual(entidade_do_orgao("Secretaria de Estado Ciência, Tecnologia e Inovação"), "secti")

    def test_sedeicscti_nao_e_secti(self):
        self.assertIsNone(entidade_do_orgao(
            "Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio, Serviços, Ciência, Tecnologia e Inovação"))

    def test_orgao_fora_do_sistema(self):
        self.assertIsNone(entidade_do_orgao("Secretaria de Estado da Casa Civil"))
        self.assertIsNone(entidade_do_orgao(None))


class EntidadesDaMateria(unittest.TestCase):
    def test_lista_da_casa_civil_com_dois_cargos_da_secti(self):
        conta = entidades_da_materia(LISTA_CASA_CIVIL)
        self.assertEqual(conta["secti"], 2, conta)
        self.assertEqual(set(conta), {"secti"}, "o INEA não é do sistema e não entra")

    def test_cargo_da_fundacao_e_da_fundacao_mesmo_citando_a_secretaria(self):
        conta = entidades_da_materia(GOVERNADOR_SECRETARIA)
        self.assertEqual(conta["secti"], 2, conta)
        self.assertEqual(conta["cecierj"], 1, conta)

    def test_secretario_da_fusao_nao_entra_na_secti(self):
        self.assertEqual(entidades_da_materia(FUSAO), {})

    def test_nome_da_fundacao_partido_pelo_pdf_nao_vira_secti(self):
        conta = entidades_da_materia(FAETEC_EMBARALHADA)
        self.assertNotIn("secti", conta, conta)

    def test_vinculada_a_secretaria_continua_da_faetec(self):
        conta = entidades_da_materia(FAETEC_VINCULADA)
        self.assertNotIn("secti", conta)
        self.assertEqual(conta["faetec"], 1, conta)


if __name__ == "__main__":
    unittest.main()
