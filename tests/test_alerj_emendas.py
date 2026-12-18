"""Emendas da ALERJ (RF-EMD-2): leitura por nome de coluna, soma da execução, CNPJ, recusa de "200 que não é sucesso" e carga por ano.

Só dados fictícios (nomes e CNPJs inventados, com dígito verificador válido): o repositório é público.
"""
from __future__ import annotations

import io
import json
import os
import shutil
import sys
import tempfile
from contextlib import redirect_stdout
from decimal import Decimal
from pathlib import Path
from unittest import TestCase, skipUnless

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
sys.path.insert(0, str(Path(__file__).resolve().parent))

from banco_teste import criar as criar_banco_teste
from tools import doerj_alerj_emendas as ae
from tools import doerj_vinculos

FIXTURES = RAIZ / "tests" / "fixtures" / "alerj"


def _conectar():
    import pymysql
    return pymysql.connect(host=os.getenv("DOERJ_HOST", "127.0.0.1"), port=int(os.getenv("DOERJ_PORT", "3307")),
                           user=os.getenv("DOERJ_USER", "root"), password=os.getenv("DOERJ_SENHA", ""),
                           charset="utf8mb4", connect_timeout=3)


def _mysql_disponivel() -> bool:
    try:
        _conectar().close()
        return True
    except Exception:
        return False


def _ler(pasta: Path) -> tuple[dict, str]:
    """ler_anos com a saída capturada: (anos aceitos, o que foi impresso)."""
    saida = io.StringIO()
    with redirect_stdout(saida):
        aceitos = ae.ler_anos(ae.Pasta(pasta))
    return aceitos, saida.getvalue()


class _Copia:
    """Cópia descartável das fixtures, para estragar um arquivo de cada vez."""

    def setUp(self):
        self._tmp = tempfile.TemporaryDirectory()
        self.pasta = Path(self._tmp.name)
        for f in FIXTURES.glob("*.json"):
            shutil.copy(f, self.pasta / f.name)

    def tearDown(self):
        self._tmp.cleanup()

    def _json(self, nome: str) -> dict:
        return json.loads((self.pasta / nome).read_text(encoding="utf-8"))

    def _gravar(self, nome: str, conteudo) -> None:
        texto = conteudo if isinstance(conteudo, str) else json.dumps(conteudo)
        (self.pasta / nome).write_text(texto, encoding="utf-8")


class LeituraTest(_Copia, TestCase):
    def test_le_por_nome_soma_a_execucao_e_conta_cnpj_invalido(self):
        aceitos, _ = _ler(self.pasta)
        self.assertEqual(set(aceitos), {2025, 2026})
        regs, quando, resumo = aceitos[2026]
        self.assertEqual(quando, "2026-12-10")
        self.assertEqual(resumo, {"emendas": 4, "com_cnpj": 2, "cnpj_invalido": 1, "com_execucao": 4})
        por_id = {r[0]: r for r in regs}
        e1 = por_id["99202600001"]
        # Execução da emenda 1: duas linhas somadas (fonte e natureza diferentes).
        self.assertEqual(e1[14:], (Decimal("100000.00"), Decimal("60000.00"), Decimal("40000.00"), Decimal("30000.00")))
        self.assertEqual((e1[1], e1[2], e1[3], e1[4], e1[11], e1[12], e1[13]),
                         (2026, 1, "DEPUTADA TESTE ALFA", Decimal("100000.00"), "90000001000129", "5 - OSC", "Revisada"))
        self.assertEqual(por_id["99202600002"][4], Decimal("50000.50"))
        self.assertEqual(por_id["99202600002"][13], "Impedida")
        self.assertIsNone(por_id["99202600003"][11])     # DV errado: o CNPJ vira NULL...
        self.assertIsNone(por_id["99202600004"][11])     # ...e vazio também, sem entrar na contagem de inválidos
        self.assertNotIn("99999999999", por_id)          # linha de execução de emenda que não está na lista é ignorada

    def test_colunas_fora_de_ordem_sao_lidas_por_nome(self):
        d = self._json("emendas-2025.json")
        i, j = [c["chave"] for c in d["colunas"]].index("autor"), [c["chave"] for c in d["colunas"]].index("beneficiario")
        d["colunas"][i], d["colunas"][j] = d["colunas"][j], d["colunas"][i]
        for l in d["linhas"]:
            l[i], l[j] = l[j], l[i]
        self._gravar("emendas-2025.json", d)
        regs = _ler(self.pasta)[0][2025][0]
        self.assertEqual((regs[0][3], regs[0][9]), ("DEPUTADA TESTE ALFA", "FUNDACAO MODELO DELTA"))

    def test_ano_sem_execucao_carrega_com_execucao_nula_e_avisa(self):
        aceitos, saida = _ler(self.pasta)
        self.assertIn("ALERJ 2025: execução não encontrada", saida)
        regs, _, resumo = aceitos[2025]
        self.assertEqual((resumo["com_execucao"], regs[0][14:]), (0, (None, None, None, None)))

    def test_execucao_pelo_indice_fixo_quando_o_ano_nao_esta_no_diario(self):
        shutil.copy(self.pasta / "despesas-emendas-impositivas-2026.json", self.pasta / "emendas-impositivas-2026.json")
        (self.pasta / "despesas-emendas-impositivas-2026.json").unlink()
        self.assertEqual(ae.Pasta(self.pasta).execucao(2026), (self.pasta / "emendas-impositivas-2026.json").read_bytes())
        self.assertIsNone(ae.Pasta(self.pasta).execucao(2025))


class RecusaTest(_Copia, TestCase):
    def _recusado(self, ano: int, motivo: str) -> None:
        aceitos, saida = _ler(self.pasta)
        self.assertNotIn(ano, aceitos)
        self.assertIn(f"ALERJ {ano}: mantidos os dados anteriores", saida)
        self.assertIn(motivo, saida)

    def test_html_com_200_no_lugar_do_json(self):
        self._gravar("emendas-2026.json", "<html><body>Erro</body></html>")
        self._recusado(2026, "não é JSON")

    def test_json_sem_linhas(self):
        self._gravar("emendas-2026.json", {"ano": 2026, "colunas": [{"chave": "emenda"}]})
        self._recusado(2026, 'sem "colunas" e "linhas"')

    def test_coluna_faltando(self):
        d = self._json("emendas-2026.json")
        d["colunas"] = [c for c in d["colunas"] if c["chave"] != "cnpj"]
        self._gravar("emendas-2026.json", d)
        self._recusado(2026, "faltam as colunas ['cnpj']")

    def test_contagem_diferente_da_declarada(self):
        anos = json.loads((self.pasta / "anos.json").read_text(encoding="utf-8"))
        anos[0]["emendas"] = 5
        self._gravar("anos.json", anos)
        self._recusado(2026, "declara 5")

    def test_execucao_cobrindo_menos_de_95_por_cento(self):
        d = self._json("despesas-emendas-impositivas-2026.json")
        d["linhas"] = [l for l in d["linhas"] if l[1] != "99202600004"]    # 3 de 4 emendas: 75%
        self._gravar("despesas-emendas-impositivas-2026.json", d)
        self._recusado(2026, "cobre só 3 de 4")

    def test_execucao_em_html_recusa_o_ano(self):
        self._gravar("despesas-emendas-impositivas-2026.json", "<html>erro</html>")
        self._recusado(2026, "execução 2026")

    def test_ano_recusado_nao_derruba_o_outro(self):
        self._gravar("emendas-2026.json", "")
        aceitos, _ = _ler(self.pasta)
        self.assertEqual(set(aceitos), {2025})

    def test_anos_json_em_html_levanta(self):
        self._gravar("anos.json", "<html>erro</html>")
        with self.assertRaises(ValueError):
            ae.ler_anos(ae.Pasta(self.pasta))

    def test_arquivo_com_caminho_no_anos_json_nao_e_aceito(self):
        self._gravar("anos.json", [{"ano": 2026, "arquivo": "../x.json", "emendas": 4}])
        with self.assertRaises(ValueError):
            ae.ler_anos(ae.Pasta(self.pasta))


@skipUnless(_mysql_disponivel(), "sem MySQL local (porta 3307) para a prova da carga")
class CargaTest(_Copia, TestCase):
    def setUp(self):
        super().setUp()
        self.c = _conectar()
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, "doerj_alerj_teste")
            cur.execute(f"USE {self.banco}")
            cur.execute((RAIZ / "backend/db/075-alerj-emenda.sql").read_text(encoding="utf-8"))
            cur.execute("CREATE TABLE siga_extracao (arquivo VARCHAR(40) NOT NULL PRIMARY KEY, data_extracao DATE NOT NULL, "
                        "linhas INT UNSIGNED NOT NULL, carregado_em DATETIME NOT NULL)")
            cur.execute("CREATE TABLE siga_contrato (cnpj CHAR(14))")
            cur.execute("CREATE TABLE contratacao_empresa (cnpj CHAR(14), nome_normalizado VARCHAR(300))")
            cur.execute("CREATE TABLE empresa_cnpj_razao (nome_normalizado VARCHAR(300), cnpj CHAR(14), origem VARCHAR(20))")
        self.c.commit()

    def tearDown(self):
        self.c.close()
        super().tearDown()

    def _carregar(self) -> dict:
        saida = io.StringIO()
        with redirect_stdout(saida):
            return ae.carregar(self.c, ae.ler_anos(ae.Pasta(self.pasta)))

    def _um(self, sql: str, *p):
        with self.c.cursor() as cur:
            cur.execute(sql, p)
            return cur.fetchone()

    def test_carga_grava_o_ano_e_siga_extracao_e_repetir_nao_duplica(self):
        self.assertEqual(set(self._carregar()), {2025, 2026})
        self._carregar()
        self.assertEqual(self._um("SELECT COUNT(*), SUM(ano = 2026), SUM(cnpj IS NOT NULL) FROM alerj_emenda"), (5, 4, 3))
        self.assertEqual(self._um("SELECT dotacao, empenhado, liquidado, pago FROM alerj_emenda WHERE identificador = '99202600001'"),
                         (Decimal("100000.00"), Decimal("60000.00"), Decimal("40000.00"), Decimal("30000.00")))
        self.assertIsNone(self._um("SELECT dotacao FROM alerj_emenda WHERE identificador = '99202500001'")[0])
        linha = self._um("SELECT arquivo, data_extracao, linhas FROM siga_extracao")
        self.assertEqual((linha[0], str(linha[1]), linha[2]), ("ALERJ-EMENDAS", "2026-12-10", 5))

    def test_ano_recusado_mantem_os_dados_anteriores_e_so_o_ano_do_arquivo_e_substituido(self):
        self._carregar()
        self._gravar("emendas-2026.json", "<html>erro</html>")
        d = self._json("emendas-2025.json")
        d["linhas"][0][3] = 45000                               # 2025 mudou: só ele é regravado
        self._gravar("emendas-2025.json", d)
        self.assertEqual(set(self._carregar()), {2025})
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_emenda WHERE ano = 2026")[0], 4)
        self.assertEqual(self._um("SELECT valor FROM alerj_emenda WHERE ano = 2025")[0], Decimal("45000.00"))

    def test_tudo_recusado_nao_mexe_em_nada(self):
        self._carregar()
        for nome in ("emendas-2026.json", "emendas-2025.json"):
            self._gravar(nome, "<html>erro</html>")
        self.assertEqual(self._carregar(), {})
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_emenda")[0], 5)

    def test_falha_do_banco_num_ano_desfaz_so_esse_ano(self):
        self._carregar()
        aceitos, _ = _ler(self.pasta)
        regs = aceitos[2026][0]
        aceitos[2026] = ([regs[0], regs[0]], aceitos[2026][1], aceitos[2026][2])   # chave repetida: o INSERT falha
        saida = io.StringIO()
        with redirect_stdout(saida):
            ae.carregar(self.c, aceitos)
        self.assertIn("ALERJ 2026: mantidos os dados anteriores", saida.getvalue())
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_emenda WHERE ano = 2026")[0], 4)

    def test_exportacao_para_a_receita_inclui_o_cnpj_das_emendas(self):
        self._carregar()
        lista = doerj_vinculos.cnpjs(self.c)
        self.assertEqual(sorted(set(lista) & {"90000001000129", "90000002000173"}), ["90000001000129", "90000002000173"])

    def test_exportacao_tolera_a_tabela_ausente(self):
        with self.c.cursor() as cur:
            cur.execute("DROP TABLE alerj_emenda")
        self.assertEqual(doerj_vinculos.cnpjs(self.c), [])
