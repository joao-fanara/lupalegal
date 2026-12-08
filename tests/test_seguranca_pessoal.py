"""Regressões da revisão de segurança de 2026-10-20 (A1, A2). Sem banco; só dados fictícios."""

import re
from pathlib import Path
from unittest import TestCase, main

from tools.doerj_pessoal import _evidencia_mascarada, candidatos
from tools.gerar_dump import TABELAS_PRIVADAS, comando_do_dump
from tools.lgpd import mascarar

RAIZ = Path(__file__).resolve().parent.parent


class DumpTest(TestCase):
    def test_o_dump_de_distribuicao_ignora_as_tabelas_privadas(self):
        c = comando_do_dump("doerj", "mysqldump", ["-h", "x"])
        for t in TABELAS_PRIVADAS:
            self.assertIn(f"--ignore-table=doerj.{t}", c)
        self.assertEqual(c[-1], "doerj")

    def test_toda_tabela_pessoal_das_migracoes_esta_na_lista_privada(self):
        # Trava: uma tabela pessoal_* criada amanhã e esquecida na lista vazaria no dump de distribuição.
        criadas = set()
        for sql in (RAIZ / "backend" / "db").glob("[0-9]*.sql"):
            criadas |= set(re.findall(r"CREATE TABLE IF NOT EXISTS (pessoal_\w+)|CREATE TABLE (pessoal_\w+)",
                                      sql.read_text(encoding="utf-8")) and
                           [a or b for a, b in re.findall(r"CREATE TABLE IF NOT EXISTS (pessoal_\w+)|CREATE TABLE (pessoal_\w+)",
                                                          sql.read_text(encoding="utf-8"))])
        self.assertTrue(criadas)
        self.assertEqual(criadas - set(TABELAS_PRIVADAS), set())


class MascaraPublicaTest(TestCase):
    def test_rotulo_partido_pelo_layout_nao_deixa_o_id(self):
        for t in ("NOMEAR ANA, ID de 2026, FUNCIONAL Nº 50987313/2, para",
                  "o servidor ANA, Funcional nº 4189721-8, lotado"):
            saida, n = mascarar(t)
            self.assertNotRegex(saida, r"50987313|4189721")
            self.assertGreaterEqual(n, 1)

    def test_matricula_e_numero_de_processo_nao_sao_mascarados(self):
        saida, _ = mascarar("ANA, ID FUNCIONAL Nº 51703394/1, matrícula 1234567, Processo SEI-150001/001119/2026")
        self.assertIn("1234567", saida)
        self.assertIn("150001/001119/2026", saida)
        self.assertNotIn("51703394", saida)

    def test_id_sem_a_palavra_funcional_tambem_e_mascarado_no_texto_publico(self):
        saida, n = mascarar("Exonerar Vitor Teste Soares, ID 2810962-7, do cargo; e outro, ID 12345678, do cargo")
        self.assertNotRegex(saida, r"2810962|12345678")
        self.assertGreaterEqual(n, 2)

    def test_numero_editorial_curto_com_id_nao_e_mascarado(self):
        saida, n = mascarar("conforme publicado (Id: 2765345) e o ID 1234 do sistema")
        self.assertIn("2765345", saida)
        self.assertIn("ID 1234", saida)

    def test_com_a_flag_do_observatorio_o_id_passa(self):
        saida, _ = mascarar("ANA, ID FUNCIONAL Nº 51703394/1, para", manter_id_funcional=True)
        self.assertIn("51703394", saida)


class EvidenciaTest(TestCase):
    def test_numero_isolado_de_6_a_9_digitos_sai_da_evidencia(self):
        self.assertNotIn("32635354", _evidencia_mascarada("EXONERAR ANA, rótulo estranho 32635354, do cargo"))

    def test_numero_de_processo_e_valores_ficam(self):
        t = _evidencia_mascarada("NOMEAR ANA. Processo nº SEI-150001/001119/2026, valor R$ 1.705,74, Decreto nº 50.413")
        self.assertIn("150001/001119/2026", t)
        self.assertIn("1.705,74", t)
        self.assertIn("50.413", t)

    def test_a_evidencia_do_candidato_nao_leva_o_id_nem_o_isolado(self):
        m = {"id_ioerj": "1", "data_pub": "2026-09-16", "pagina": 1, "orgao": "x",
             "texto": "NOMEAR ANA TESTE SOUZA, ID FUNCIONAL Nº 51703394/1, para o cargo de Assessor, símbolo DAS-6, "
                      "da Secretaria de Estado de Teste, e registro 87654321 da folha."}
        c = candidatos(m)[0]
        self.assertEqual(c["id_funcional"], "517033941")
        self.assertNotRegex(c["evidencia"], r"51703394|87654321")


if __name__ == "__main__":
    main()
