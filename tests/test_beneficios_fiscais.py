"""Benefícios fiscais (SEFAZ-RJ/BEFIS) e incentivos da CODIN/CPPDE: parser, ligação e carga."""
from __future__ import annotations

import os
import json
import sys
import tempfile
from decimal import Decimal
from pathlib import Path
from unittest import TestCase, skipUnless

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
sys.path.insert(0, str(Path(__file__).resolve().parent))

from banco_teste import criar as criar_banco_teste
from tools import codin_cppde as cc
from tools import doerj_vinculos
from tools import sefaz_beneficios as sb


def _conectar(multi: bool = False):
    import pymysql
    flag = pymysql.constants.CLIENT.MULTI_STATEMENTS if multi else 0
    return pymysql.connect(host=os.getenv("DOERJ_HOST", "127.0.0.1"), port=int(os.getenv("DOERJ_PORT", "3307")),
                           user=os.getenv("DOERJ_USER", "root"), password=os.getenv("DOERJ_SENHA", ""),
                           charset="utf8mb4", client_flag=flag, connect_timeout=3)


def _mysql_disponivel() -> bool:
    try:
        _conectar().close()
        return True
    except Exception:
        return False


def _befis(nome: str, cnpj: str, processo: str, *tipos: str) -> dict:
    return {
        "numProcesso": processo, "nomeEmpresa": nome, "cnpj": cnpj, "inscricaoEstadual": "123",
        "dtIniFruicao": "2026-01-01",
        "legislacoes": [{"titulo": "INSTITUI O BENEFÍCIO", "legislacao": "Lei Nº 9.025/2020"}],
        "status": {"id": 3, "descricao": "ENQUADRADO"},
        "tiposDesoneracoes": [{"dataInicio": "2026-01-01", "dataFim": "2030-12-31",
                                "tipoBeneficio": {"descricao": t}} for t in (tipos or ("Isenção",))],
    }


def _planilha(linhas: list[list], aba: str = "Outras Legislações") -> Path:
    from openpyxl import Workbook
    wb = Workbook()
    ws = wb.active
    ws.title = aba
    ws.append(["Processo SEI", "Empresa Solicitante", "Município", "CNAE", "Benefício",
               "Data do Protocolo da Carta Consulta", "Renúncia Hipotética 5 anos", "Investimento",
               "Empregos Incrementais", "Data Publicação da CPPDE", "Resultado Deliberação CPDDE"])
    for linha in linhas:
        ws.append(linha)
    f = Path(tempfile.mkdtemp()) / "cppde.xlsx"
    wb.save(f)
    return f


class ParserTest(TestCase):
    def test_befis_normaliza_cnpj_lista_as_normas_e_os_tipos(self):
        linhas, ignoradas = sb.parse_registros([
            _befis("EMPRESA FICTÍCIA ALFA LTDA", "11.222.333/0001-81", "SEI-1/0001/2026", "Isenção", "Diferimento"),
            {"numProcesso": "x", "nomeEmpresa": "SEM CNPJ", "cnpj": "NAO CNPJ"},
        ])
        self.assertEqual((len(linhas), ignoradas), (1, 1))
        a = linhas[0]
        self.assertEqual((a["cnpj"], a["raiz"], a["legislacao"]), ("11222333000181", "11222333", "Lei Nº 9.025/2020"))
        self.assertEqual((a["tipos"], a["inicio"], a["fim"]), ("Isenção; Diferimento", "2026-01-01", "2030-12-31"))
        self.assertEqual(len(json.loads(a["desoneracoes"])), 2)

    def test_befis_nao_quebra_com_status_e_legislacao_ausentes(self):
        linhas, _ = sb.parse_registros([{"nomeEmpresa": "EMPRESA FICTÍCIA BETA LTDA", "cnpj": "22333444000172"}])
        self.assertEqual((linhas[0]["status"], linhas[0]["legislacao"], linhas[0]["tipos"], linhas[0]["fim"]),
                         ("", "", "", None))

    def test_planilha_le_empresa_na_coluna_b_quando_o_cabecalho_esta_vazio(self):
        from openpyxl import Workbook
        wb = Workbook()
        ws = wb.active
        ws.title = "Lei 9.025"
        ws.append(["Processo SEI", None, "Município", "CNAE", "Benefício", "Classificação da Empresa",
                   "Data do Protocolo da Carta Consulta", "Renúncia Hipotética 5 anos", "Investimento",
                   "Empregos Incrementais", "Clientes Tri - 90", "Área de Armazenagem",
                   "Data Publicação da CPPDE", "Resultado Deliberação CPDDE"])
        ws.append(["SEI-1/0001/2026", "EMPRESA FICTÍCIA ALFA LTDA", "NITERÓI", "46.91-5/00", 9025, "Inciso I",
                   "09/02/2021", 33349914.44, 29000000, 251, 10, 5764.5, "14/07/2025 e 20/08/2025", "Deferido"])
        with tempfile.TemporaryDirectory() as d:
            f = Path(d) / "cppde.xlsx"
            wb.save(f)
            linhas, ignoradas = cc.ler_planilha(f)
        self.assertEqual((len(linhas), ignoradas), (1, 0))
        a = linhas[0]
        self.assertEqual((a["empresa"], a["norma"], a["classificacao"]), ("EMPRESA FICTÍCIA ALFA LTDA", "Lei nº 9.025/2020", "Inciso I"))
        self.assertEqual((a["renuncia"], a["investimento"], a["empregos"], a["area_armazenagem"]),
                         (Decimal("33349914.44"), Decimal("29000000"), 251, Decimal("5764.5")))
        self.assertEqual(a["publicacao_mais_recente"], "2025-08-20")

    def test_planilha_preserva_texto_quando_o_valor_nao_e_numero(self):
        f = _planilha([["SEI-2/0002/2026", "EMPRESA FICTÍCIA BETA LTDA", "RIO DE JANEIRO", "45.30-7/03",
                        "Decreto nº 35.418/2004", "09/09/2024", "CRÉDITO ICMS, EM TESE, NULA", "NÃO INFORMADO",
                        "NÃO INFORMADO", "14/07/2025", "Indeferido"]])
        linhas, _ = cc.ler_planilha(f)
        b = linhas[0]
        self.assertEqual((b["norma"], b["resultado"], b["renuncia"], b["renuncia_texto"]),
                         ("Decreto nº 35.418/2004", "Indeferido", None, "CRÉDITO ICMS, EM TESE, NULA"))
        self.assertIsNone(b["investimento"])

    def test_numero_e_datas_brasileiras(self):
        self.assertEqual(cc.numero("R$ 1.136.630,20"), Decimal("1136630.20"))
        self.assertEqual(cc.numero("30"), Decimal("30"))
        self.assertIsNone(cc.numero("803/861"))
        self.assertEqual(cc.datas_br("12/01/2023 e 27/02/2023"), ["2023-01-12", "2023-02-27"])

    def test_link_da_planilha_da_codin_prefere_o_resultado(self):
        pagina = ('<a href="https://www.codin.rj.gov.br/_files/a.pdf">x</a>'
                  '<a href="https://www.codin.rj.gov.br/_files/outro.xlsx?dn=x">x</a>'
                  '<a href="https://www.codin.rj.gov.br/_files/Resultados_CPPDE.xlsx?dn=y&amp;x=1">x</a>')
        links = cc._links_planilha(pagina)
        self.assertEqual(links[0].split("?")[0], "https://www.codin.rj.gov.br/_files/Resultados_CPPDE.xlsx")


@skipUnless(_mysql_disponivel(), "sem MySQL local (porta 3307) para a prova da carga")
class CargaTest(TestCase):
    def setUp(self):
        self.c = _conectar(multi=True)
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, "doerj_beneficios_teste")
            cur.execute(f"USE {self.banco}")
            for nome in ("064-beneficios-fiscais.sql", "036-empresa-cnpj-razao.sql"):
                cur.execute((RAIZ / "backend/db" / nome).read_text(encoding="utf-8"))
                while cur.nextset():
                    pass
        self.c.commit()

    def tearDown(self):
        self.c.close()

    def _recarregar(self, registros: list[dict], quando: str = "2026-12-14 23:00:00") -> int:
        linhas, ignoradas = sb.parse_registros(registros)
        self.assertEqual(ignoradas, 0)
        return sb.carregar(self.c, linhas, quando)

    def _criar_contratacao(self) -> None:
        with self.c.cursor() as cur:
            cur.execute("CREATE TABLE contratacao_empresa (cnpj CHAR(14), nome_normalizado VARCHAR(300))")
            cur.execute("CREATE TABLE siga_contrato (cnpj CHAR(14))")
            cur.execute("INSERT INTO contratacao_empresa (cnpj, nome_normalizado) VALUES ('11111111000100','CONTRATADA FICTICIA LTDA')")
            cur.execute("INSERT INTO siga_contrato (cnpj) VALUES ('22222222000100')")
        self.c.commit()

    def test_carga_befis_e_cppde_liga_por_processo_nome_e_receita_e_preserva_histórico(self):
        registros = [
            _befis("EMPRESA FICTÍCIA ALFA LTDA", "11.222.333/0001-81", "SEI-1/0001/2026"),
            _befis("EMPRESA FICTÍCIA BETA LTDA", "22.333.444/0001-72", "SEI-2/0002/2026"),
            _befis("HOMÔNIMA FICTÍCIA LTDA", "33.444.555/0001-63", "SEI-3/0003/2026"),
            _befis("HOMÔNIMA FICTÍCIA LTDA", "44.555.666/0001-54", "SEI-4/0004/2026"),
        ]
        self.assertEqual(self._recarregar(registros), 4)
        self.assertEqual(self._recarregar(registros), 4)
        with self.c.cursor() as cur:
            cur.execute("SELECT COUNT(*), SUM(presente) FROM beneficio_fiscal")
            self.assertEqual(cur.fetchone(), (4, 4))
            # A Receita já confirmou um nome parecido, para a terceira tentativa de ligação.
            cur.execute("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,razao_receita,criterio,candidatos,edicao) "
                        "VALUES (%s,%s,'GAMA CONFIRMADA LTDA','única',1,'2026-12')",
                        (cc.chave_empresa("GAMA CONFIRMADA LTDA"), "66777888000136"))
        self.c.commit()
        f = _planilha([
            ["SEI-1/0001/2026", "NOME DIFERENTE LTDA", "RIO DE JANEIRO", "46.91-5/00", "Lei nº 9.025/2020",
             "01/02/2026", "1000000", "500000", "10", "01/03/2026", "Deferido"],
            ["SEI-X/9999/2026", "EMPRESA FICTÍCIA BETA LTDA", "RIO DE JANEIRO", "46.91-5/00", "Lei nº 9.025/2020",
             "01/02/2026", "CRÉDITO ICMS, EM TESE, NULA", "NÃO INFORMADO", "NÃO INFORMADO", "01/03/2026", "Indeferido"],
            ["SEI-Y/9999/2026", "GAMA CONFIRMADA LTDA", "RIO DE JANEIRO", "46.91-5/00", "Lei nº 9.025/2020",
             "01/02/2026", "100", "200", "3", "01/03/2026", "Deferido"],
            ["SEI-Z/9999/2026", "HOMÔNIMA FICTÍCIA LTDA", "RIO DE JANEIRO", "46.91-5/00", "Lei nº 9.025/2020",
             "01/02/2026", "100", "200", "3", "01/03/2026", "Deferido"],
            ["SEI-W/9999/2026", "SEM PARECIDO LTDA", "RIO DE JANEIRO", "46.91-5/00", "Lei nº 9.025/2020",
             "01/02/2026", "100", "200", "3", "01/03/2026", "Deferido"],
        ])
        linhas, ignoradas = cc.ler_planilha(f)
        self.assertEqual((len(linhas), ignoradas), (5, 0))
        cc.ligar_linhas(self.c, linhas)
        contagem = cc.carregar(self.c, linhas, "2026-12-14 23:10:00")
        self.assertEqual(contagem, {"processo": 1, "nome_sefaz": 1, "nome_receita": 1, "sem_ligacao": 2})
        with self.c.cursor() as cur:
            cur.execute("SELECT processo, cnpj_origem, raiz, cnpj FROM beneficio_cppde ORDER BY processo")
            obtido = {r[0]: r[1:] for r in cur.fetchall()}
        self.assertEqual(obtido["SEI-1/0001/2026"], ("processo", "11222333", "11222333000181"))
        self.assertEqual(obtido["SEI-X/9999/2026"], ("nome_sefaz", "22333444", "22333444000172"))
        self.assertEqual(obtido["SEI-Y/9999/2026"], ("nome_receita", "66777888", "66777888000136"))
        self.assertEqual(obtido["SEI-Z/9999/2026"], (None, None, None))
        self.assertEqual(obtido["SEI-W/9999/2026"], (None, None, None))
        # Segunda planilha sem BETA: a linha antiga fica no histórico (presente=0), sem apagar a ligação.
        self.assertEqual(self._recarregar([registros[0], registros[2], registros[3]]), 3)
        with self.c.cursor() as cur:
            cur.execute("SELECT COUNT(*), SUM(presente) FROM beneficio_fiscal")
            self.assertEqual(cur.fetchone(), (4, 3))
            cur.execute("SELECT COUNT(*), SUM(presente) FROM beneficio_cppde")
            self.assertEqual(cur.fetchone(), (5, 5))

    def test_exportacao_para_a_receita_inclui_os_beneficios_presentes(self):
        self._criar_contratacao()
        self._recarregar([
            _befis("EMPRESA FICTÍCIA COM BENEFÍCIO LTDA", "33.333.333/0001-00", "SEI-5/0005/2026"),
            _befis("EMPRESA FICTÍCIA COM BENEFÍCIO LTDA", "33.333.333/0001-00", "SEI-6/0006/2026"),
            _befis("EMPRESA FICTÍCIA HISTÓRICA LTDA", "44.444.444/0001-00", "SEI-7/0007/2026"),
        ])
        self._recarregar([
            _befis("EMPRESA FICTÍCIA COM BENEFÍCIO LTDA", "33.333.333/0001-00", "SEI-5/0005/2026"),
            _befis("EMPRESA FICTÍCIA COM BENEFÍCIO LTDA", "33.333.333/0001-00", "SEI-6/0006/2026"),
        ])
        with self.c.cursor() as cur:
            chave_cppde = cc.chave_empresa("EMPRESA FICTÍCIA CPPDE LTDA")
            chave_hist = cc.chave_empresa("EMPRESA FICTÍCIA HISTÓRICA LTDA")
            cur.execute(
                "INSERT INTO beneficio_cppde (chave,planilha,linha,empresa,empresa_chave,cnpj,raiz,norma,resultado,presente,coletado_em,atualizado_em) VALUES "
                "('c-exp-1','Outras',2,'EMPRESA FICTÍCIA CPPDE LTDA',%s,'55555555000100','55555555','Lei X','Deferido',1,'2026-12-14 23:00:00','2026-12-14 23:00:00'),"
                "('c-exp-2','Outras',3,'EMPRESA FICTÍCIA HISTÓRICA LTDA',%s,'66666666000100','66666666','Lei X','Indeferido',0,'2026-12-14 23:00:00','2026-12-14 23:00:00')",
                (chave_cppde, chave_hist),
            )
        self.c.commit()
        self.assertEqual(doerj_vinculos.cnpjs(self.c),
                         ['11111111000100', '22222222000100', '33333333000100', '55555555000100'])

    def test_exportacao_funciona_sem_as_tabelas_de_beneficios(self):
        self._criar_contratacao()
        with self.c.cursor() as cur:
            cur.execute("DROP TABLE beneficio_cppde")
            cur.execute("DROP TABLE beneficio_fiscal")
        self.c.commit()
        self.assertEqual(doerj_vinculos.cnpjs(self.c), ['11111111000100', '22222222000100'])


if __name__ == "__main__":
    import unittest
    unittest.main(verbosity=2)
