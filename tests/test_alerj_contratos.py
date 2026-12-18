"""Contratos da ALERJ (RF-ACT-2): leitura das páginas, documento curto descartado sem rastro, recusa de "200 que não é sucesso" e carga em banco.

Só dados fictícios (nomes, números e documentos inventados, CNPJ com dígito verificador válido): o repositório é público.
"""
from __future__ import annotations

import io
import os
import shutil
import sys
import tempfile
from contextlib import redirect_stdout
from datetime import date
from decimal import Decimal
from pathlib import Path
from unittest import TestCase, mock, skipUnless

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
sys.path.insert(0, str(Path(__file__).resolve().parent))

from banco_teste import criar as criar_banco_teste
from tools import doerj_alerj_contratos as con
from tools import doerj_vinculos

FIXTURES = RAIZ / "tests" / "fixtures" / "alerj-contratos"
CURTO = "123456"           # o documento curto fictício da fixture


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


def _ler(pasta: Path, minimo: int = 1):
    """con.ler com a saída capturada: (linhas, resumo, o que foi impresso)."""
    saida = io.StringIO()
    with redirect_stdout(saida):
        linhas, resumo = con.ler(con.Pasta(pasta), minimo)
    return linhas, resumo, saida.getvalue()


class _Copia:
    def setUp(self):
        self._tmp = tempfile.TemporaryDirectory()
        self.pasta = Path(self._tmp.name)
        for f in FIXTURES.glob("*.html"):
            shutil.copy(f, self.pasta / f.name)

    def tearDown(self):
        self._tmp.cleanup()

    def _ler_arq(self, nome: str) -> str:
        return (self.pasta / nome).read_text(encoding="utf-8")

    def _gravar(self, nome: str, texto: str) -> None:
        (self.pasta / nome).write_text(texto, encoding="utf-8")


class LeituraTest(_Copia, TestCase):
    def test_le_os_campos_e_descarta_documento_curto_e_ausente(self):
        linhas, resumo, _ = _ler(self.pasta)
        self.assertEqual(resumo, {"lidos": 5, "validos": 3, "descartados": 2, "total": 5})
        por_numero = {l[0]: l for l in linhas}
        self.assertEqual(set(por_numero), {"01/2025", "02-B/2025", "04/2025"})
        self.assertEqual(por_numero["01/2025"], ("01/2025", "90000001000129", "EMPRESA MODELO ALFA LTDA", Decimal("1234.56"),
                                                 "SERVICO DE TESTE ALFA", "05 - Dispensa de Licitação", "Em Vigor", "Despesa", None, None))
        self.assertEqual(por_numero["02-B/2025"][2], "EMPRESA MODELO & BETA")        # &amp; decodificado
        self.assertEqual(por_numero["02-B/2025"][3], Decimal("80000.00"))             # milhar com ponto

    def test_data_dd_mm_aaaa_vira_date_e_traco_vira_nulo(self):
        self._gravar("contratos-1.html", self._ler_arq("contratos-1.html").replace(
            "<dt>Data início</dt><dd>-</dd>", "<dt>Data início</dt><dd>02/01/2025</dd>", 1).replace(
            "<dt>Data fim</dt><dd>-</dd>", "<dt>Data fim</dt><dd>31/12/2025</dd>", 1))
        por_numero = {l[0]: l for l in _ler(self.pasta)[0]}
        self.assertEqual((por_numero["01/2025"][8], por_numero["01/2025"][9]), ("2025-01-02", "2025-12-31"))
        self.assertEqual((por_numero["02-B/2025"][8], por_numero["02-B/2025"][9]), (None, None))

    def test_documento_curto_e_nome_nao_aparecem_em_nada_gravado_nem_impresso(self):
        linhas, resumo, saida = _ler(self.pasta)
        tudo = repr(linhas) + repr(resumo) + saida
        for rastro in (CURTO, "PESSOA CURTA", "OBJETO DO DOCUMENTO CURTO", "FORNECEDOR SEM DOCUMENTO"):
            self.assertNotIn(rastro, tudo)
        # o main inteiro (mínimo baixado para a fixture pequena), parando ao ligar no banco
        original = con.ler
        saida = io.StringIO()
        with redirect_stdout(saida), mock.patch.object(sys, "argv", ["x", "--carregar", "--arquivos", str(self.pasta)]), \
                mock.patch.object(con, "ler", lambda origem: original(origem, 1)), \
                mock.patch.object(con, "ligar", side_effect=RuntimeError("sem banco")):
            with self.assertRaises(RuntimeError):
                con.main()
        for rastro in (CURTO, "PESSOA CURTA"):
            self.assertNotIn(rastro, saida.getvalue())

    def test_modo_ler_imprime_so_o_resumo_e_nao_liga_no_banco(self):
        original = con.ler
        saida = io.StringIO()
        with redirect_stdout(saida), mock.patch.object(sys, "argv", ["x", "--ler", "--arquivos", str(self.pasta)]), \
                mock.patch.object(con, "ler", lambda origem: original(origem, 1)), \
                mock.patch.object(con, "ligar", side_effect=AssertionError("não devia ligar")):
            self.assertEqual(con.main(), 0)
        self.assertIn("'lidos': 5", saida.getvalue())

    def test_pede_a_pagina_seguinte_pelo_total_declarado(self):
        class Memoria:
            pedidos: list = []

            def pagina(self, n):
                self.pedidos.append(n)
                return (self_.pasta / f"contratos-{n}.html").read_bytes()
        self_ = self
        m = Memoria()
        m.pedidos = []
        con.ler(m, 1)
        self.assertEqual(m.pedidos, [1, 2])        # 5 contratos, 3 na página 1: duas páginas, não pede a 3


class RecusaTest(_Copia, TestCase):
    def _recusa(self, motivo: str, minimo: int = 1):
        with self.assertRaises((ValueError, OSError)) as c:
            _ler(self.pasta, minimo)
        self.assertIn(motivo, str(c.exception))

    def test_total_ausente_recusa(self):
        self._gravar("contratos-1.html", self._ler_arq("contratos-1.html").replace("5 contratos encontrados", "contratos"))
        self._recusa("total")

    def test_soma_diferente_do_total_recusa(self):
        self._gravar("contratos-1.html", self._ler_arq("contratos-1.html").replace("5 contratos encontrados", "6 contratos encontrados"))
        self._gravar("contratos-3.html", self._ler_arq("contratos-2.html"))   # a página 3 existe, mas o total pede só mais cartões que não há
        self._recusa("difere do total")

    def test_pagina_sem_cartao_recusa(self):
        self._gravar("contratos-2.html", "<html><body><h2>5 contratos encontrados</h2></body></html>")
        self._recusa("sem nenhum contrato")

    def test_pagina_ausente_recusa(self):
        (self.pasta / "contratos-2.html").unlink()
        with self.assertRaises(OSError):
            _ler(self.pasta)

    def test_cartao_fora_do_formato_recusa(self):
        base = self._ler_arq("contratos-1.html")
        self._gravar("contratos-1.html", base.replace("<h3 class=\"mt-1\">01/2025</h3>", "", 1))
        self._recusa("sem número")
        self._gravar("contratos-1.html", base.replace("R$ 1.234,56", "a combinar", 1))
        self._recusa("valor ilegível")
        self._gravar("contratos-1.html", base.replace("EMPRESA MODELO ALFA LTDA", "", 1))
        self._recusa("sem nome")

    def test_total_abaixo_de_20_recusa(self):
        self._recusa("mínimo 20", minimo=con.MINIMO)

    def test_main_recusado_sai_0_imprime_o_motivo_e_nem_liga_no_banco(self):
        self._gravar("contratos-1.html", self._ler_arq("contratos-1.html").replace("5 contratos encontrados", "contratos"))
        saida = io.StringIO()
        with redirect_stdout(saida), mock.patch.object(sys, "argv", ["x", "--carregar", "--arquivos", str(self.pasta)]), \
                mock.patch.object(con, "ligar", side_effect=AssertionError("não devia ligar")):
            self.assertEqual(con.main(), 0)
        self.assertIn("recusados", saida.getvalue())


@skipUnless(_mysql_disponivel(), "sem MySQL local (porta 3307) para a prova da carga")
class CargaTest(_Copia, TestCase):
    def setUp(self):
        super().setUp()
        self.c = _conectar()
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, "doerj_contratos_teste")
            cur.execute(f"USE {self.banco}")
            cur.execute((RAIZ / "backend/db/078-alerj-contrato.sql").read_text(encoding="utf-8"))
            cur.execute("CREATE TABLE siga_extracao (arquivo VARCHAR(40) NOT NULL PRIMARY KEY, data_extracao DATE NOT NULL, "
                        "linhas INT UNSIGNED NOT NULL, carregado_em DATETIME NOT NULL)")
            cur.execute("CREATE TABLE siga_contrato (cnpj CHAR(14))")
            cur.execute("CREATE TABLE contratacao_empresa (cnpj CHAR(14), nome_normalizado VARCHAR(300))")
            cur.execute("CREATE TABLE empresa_cnpj_razao (nome_normalizado VARCHAR(300), cnpj CHAR(14), origem VARCHAR(20))")
        self.c.commit()

    def tearDown(self):
        self.c.close()
        super().tearDown()

    def _carregar(self):
        saida = io.StringIO()
        with redirect_stdout(saida):
            linhas, resumo = con.ler(con.Pasta(self.pasta), 1)
            r = con.carregar(self.c, linhas, resumo)
        return r, saida.getvalue()

    def _um(self, sql: str, *p):
        with self.c.cursor() as cur:
            cur.execute(sql, p)
            return cur.fetchone()

    def test_primeira_carga_insere_e_grava_siga_extracao(self):
        r, _ = self._carregar()
        self.assertEqual(r, {"lidos": 5, "validos": 3, "descartados": 2, "total": 5, "gravados": 3, "novos": 3})
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_contrato")[0], 3)
        self.assertEqual(self._um("SELECT contratado, valor, objeto, modalidade, situacao, tipo, inicio, fim, visto_primeiro, visto_ultimo"
                                  " FROM alerj_contrato WHERE numero = '01/2025'"),
                         ("EMPRESA MODELO ALFA LTDA", Decimal("1234.56"), "SERVICO DE TESTE ALFA", "05 - Dispensa de Licitação", "Em Vigor",
                          "Despesa", None, None, date.today(), date.today()))
        self.assertEqual(self._um("SELECT arquivo, linhas FROM siga_extracao"), ("ALERJ-CONTRATOS", 5))
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_contrato WHERE CONCAT_WS('|', cnpj, contratado, objeto) LIKE %s", f"%{CURTO}%")[0], 0)
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_contrato WHERE LENGTH(cnpj) <> 14")[0], 0)

    def test_segunda_carga_atualiza_visto_ultimo_sem_mexer_em_visto_primeiro_e_mantem_o_que_saiu(self):
        self._carregar()
        with self.c.cursor() as cur:
            cur.execute("UPDATE alerj_contrato SET visto_primeiro = '2026-01-01', visto_ultimo = '2026-01-01', valor = 1")
        self.c.commit()
        # o 02-B some da lista e o 04 muda de valor; o total declarado cai para 4, acima de 80% de 5
        self._gravar("contratos-1.html", self._ler_arq("contratos-1.html").replace("5 contratos encontrados", "4 contratos encontrados"))
        p1 = self._ler_arq("contratos-1.html")
        ini = p1.index('<li wire:key="contract-card-2">')
        fim = p1.index('<li wire:key="contract-card-3">')
        self._gravar("contratos-1.html", p1[:ini] + p1[fim:])
        self._gravar("contratos-2.html", self._ler_arq("contratos-2.html").replace("5 contratos encontrados", "4 contratos encontrados").replace("R$ 10,00", "R$ 99,00"))
        r, _ = self._carregar()
        self.assertEqual((r["gravados"], r["novos"]), (2, 0))
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_contrato")[0], 3)            # o que saiu da lista fica
        self.assertEqual(self._um("SELECT visto_primeiro, visto_ultimo, valor FROM alerj_contrato WHERE numero = '04/2025'"),
                         (date(2026, 1, 1), date.today(), Decimal("99.00")))
        self.assertEqual(self._um("SELECT visto_primeiro, visto_ultimo FROM alerj_contrato WHERE numero = '02-B/2025'"),
                         (date(2026, 1, 1), date(2026, 1, 1)))                             # saiu: visto_ultimo antigo

    def test_total_abaixo_de_80_por_cento_do_anterior_recusa_e_mantem_a_tabela(self):
        self._carregar()
        with self.c.cursor() as cur:
            cur.execute("UPDATE siga_extracao SET linhas = 100 WHERE arquivo = 'ALERJ-CONTRATOS'")
        self.c.commit()
        r, saida = self._carregar()
        self.assertIsNone(r)
        self.assertIn("recusados", saida)
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_contrato")[0], 3)
        self.assertEqual(self._um("SELECT linhas FROM siga_extracao")[0], 100)

    def test_falha_do_banco_desfaz_tudo(self):
        linhas, resumo = con.ler(con.Pasta(self.pasta), 1)
        saida = io.StringIO()
        with redirect_stdout(saida):
            r = con.carregar(self.c, [linhas[0][:2] + (None,) + linhas[0][3:], linhas[1]], resumo)   # contratado nulo: o INSERT falha
        self.assertIsNone(r)
        self.assertIn("mantidos os dados anteriores", saida.getvalue())
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_contrato")[0], 0)
        self.assertEqual(self._um("SELECT COUNT(*) FROM siga_extracao")[0], 0)

    def test_exportacao_para_a_receita_inclui_o_cnpj_dos_contratados_e_tolera_a_tabela_ausente(self):
        self._carregar()
        self.assertEqual(doerj_vinculos.cnpjs(self.c), ["90000001000129", "90000002000173"])
        with self.c.cursor() as cur:
            cur.execute("DROP TABLE alerj_contrato")
        self.assertEqual(doerj_vinculos.cnpjs(self.c), [])
