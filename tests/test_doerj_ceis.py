"""Prova as peças do cliente CEIS/CNEP que não dependem da rede.

O que se prova aqui: validação de CNPJ, leitura da chave (ambiente e .env),
achatamento do registro da API e a regra de que erro de acesso não vira ausência.
"""
import json
import os
import tempfile
import unittest
from pathlib import Path

from tools.doerj_ceis import (CeisErro, EMPRESAS_DOSSIE, cnpj_valido, formata_cnpj,
                              ler_chave, normaliza, so_digitos)


class CnpjTest(unittest.TestCase):
    def test_valida_cnpj_das_17(self):
        for cnpj in EMPRESAS_DOSSIE:
            with self.subTest(cnpj=cnpj):
                self.assertTrue(cnpj_valido(cnpj))

    def test_recusa_digito_verificador_errado(self):
        self.assertFalse(cnpj_valido("33.049.503/0001-01"))
        self.assertFalse(cnpj_valido("19.024.253/0001-24"))

    def test_recusa_lixo(self):
        self.assertFalse(cnpj_valido(""))
        self.assertFalse(cnpj_valido("11.111.111/1111-11"))
        self.assertFalse(cnpj_valido("123"))

    def test_formata_e_limpa(self):
        self.assertEqual(so_digitos("33.049.503/0001-00"), "33049503000100")
        self.assertEqual(formata_cnpj("33049503000100"), "33.049.503/0001-00")
        self.assertEqual(formata_cnpj("33.049.503/0001-00"), "33.049.503/0001-00")


class ChaveTest(unittest.TestCase):
    def test_ambiente_tem_precedencia(self):
        with tempfile.TemporaryDirectory() as d:
            Path(d, ".env").write_text("CEIS_API_KEY=do_arquivo\n", encoding="utf-8")
            self.assertEqual(ler_chave({"CEIS_API_KEY": "do_ambiente"}, Path(d)), "do_ambiente")

    def test_le_do_env_sem_quebrar_com_comentario(self):
        with tempfile.TemporaryDirectory() as d:
            Path(d, ".env").write_text(
                "# comentario\nOUTRA=1\nCEIS_API_KEY=\"abc123\"\n", encoding="utf-8")
            self.assertEqual(ler_chave({}, Path(d)), "abc123")

    def test_sem_chave_e_erro_explicito(self):
        with tempfile.TemporaryDirectory() as d:
            with self.assertRaises(CeisErro):
                ler_chave({}, Path(d))


class NormalizaTest(unittest.TestCase):
    REGISTRO = {
        "sancionado": {"nome": "EMPRESA X LTDA", "codigoFormatado": "23.286.215/0001-16"},
        "tipoSancao": {"descricaoResumida": "Impedimento/proibição de contratar com prazo determinado"},
        "orgaoSancionador": {"nome": "CONTROLADORIA-GERAL DA UNIÃO"},
        "numeroProcesso": "00190.123456/2020-11",
        "dataInicioSancao": "01/01/2021",
        "dataFimSancao": "01/01/2023",
        "descricaoFundamentacaoLegal": "Lei 12.846/2013",
        "motivo": "fraude",
    }

    def test_achata_o_registro(self):
        r = normaliza(self.REGISTRO, "ceis", "23.286.215/0001-16")
        self.assertEqual(r["base"], "ceis")
        self.assertEqual(r["nome_sancionado"], "EMPRESA X LTDA")
        self.assertEqual(r["tipo"], "Impedimento/proibição de contratar com prazo determinado")
        self.assertEqual(r["orgao"], "CONTROLADORIA-GERAL DA UNIÃO")
        self.assertEqual(r["processo"], "00190.123456/2020-11")
        self.assertEqual(r["inicio"], "01/01/2021")
        self.assertEqual(r["fundamento"], "Lei 12.846/2013")

    def test_campo_ausente_nao_quebra(self):
        r = normaliza({}, "cnep", "23.286.215/0001-16")
        self.assertIsNone(r["nome_sancionado"])
        self.assertEqual(r["cnpj_consultado"], "23.286.215/0001-16")

    def test_saida_e_json_serializavel(self):
        r = normaliza(self.REGISTRO, "ceis", "23.286.215/0001-16")
        self.assertIn("EMPRESA X", json.dumps(r, ensure_ascii=False))


class ErroNaoViraAusenciaTest(unittest.TestCase):
    def test_cnpj_invalido_levanta_antes_de_gastar_requisicao(self):
        from tools.doerj_ceis import consultar
        with self.assertRaises(CeisErro):
            consultar("33.049.503/0001-01", chave="irrelevante")


if __name__ == "__main__":
    unittest.main()
