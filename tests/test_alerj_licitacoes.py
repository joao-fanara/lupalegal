"""Licitações da ALERJ (RF-ALI-2): leitura das páginas por modalidade, recusa de "200 que não é sucesso" e carga em banco.

Só dados fictícios (objetos, processos e títulos inventados): o repositório é público.
"""
from __future__ import annotations

import io
import json
import os
import shutil
import sys
import tempfile
from contextlib import redirect_stdout
from datetime import date, datetime
from decimal import Decimal
from pathlib import Path
from unittest import TestCase, mock, skipUnless

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
sys.path.insert(0, str(Path(__file__).resolve().parent))

from banco_teste import criar as criar_banco_teste
from tools import doerj_alerj_licitacoes as lic

FIXTURES = RAIZ / "tests" / "fixtures" / "alerj-licitacoes"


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


class _Copia:
    def setUp(self):
        self._tmp = tempfile.TemporaryDirectory()
        self.pasta = Path(self._tmp.name)
        for f in FIXTURES.glob("*.html"):
            shutil.copy(f, self.pasta / f.name)

    def tearDown(self):
        self._tmp.cleanup()

    def _ler_arq(self, letra: str) -> str:
        return (self.pasta / f"modalidade-{letra}.html").read_text(encoding="utf-8")

    def _gravar(self, letra: str, texto: str) -> None:
        (self.pasta / f"modalidade-{letra}.html").write_text(texto, encoding="utf-8")

    def _ler(self, minimo: int = 1):
        return lic.ler(lic.Pasta(self.pasta), minimo)


class LeituraTest(_Copia, TestCase):
    def test_le_os_campos_de_um_cartao(self):
        linhas, resumo = self._ler()
        por_id = {l[0]: l for l in linhas}
        self.assertEqual(set(por_id), set(range(9001, 9010)))
        docs = [{"arquivo": 7001, "nome": "EDITAL CV 01"}, {"arquivo": 7002, "nome": "ANEXO I"}]
        self.assertEqual(por_id[9001], (9001, "C", "Ativa", "Licitação 001/2027", "1.001/2026", "2027-02-10 10:00:00",
                                        "Objeto ficticio alfa & beta, para teste.", Decimal("1234.56"), json.dumps(docs)))
        self.assertEqual(resumo["distintas"], 9)

    def test_sem_valor_sem_processo_e_sem_documento_vira_nulo_e_lista_vazia(self):
        por_id = {l[0]: l for l in self._ler()[0]}
        self.assertEqual((por_id[9002][4], por_id[9002][7], por_id[9002][8]), (None, None, "[]"))
        self.assertEqual(por_id[9002][2], "Cancelada")

    def test_data_valor_e_nome_do_documento_sem_o_aviso_de_nova_aba(self):
        por_id = {l[0]: l for l in self._ler()[0]}
        self.assertEqual((por_id[9003][5], por_id[9003][7]), ("2026-12-20 11:00:00", Decimal("80000.00")))   # milhar com ponto
        for l in por_id.values():
            self.assertNotIn("abre em nova aba", l[8])

    def test_o_mesmo_id_em_duas_modalidades_conta_uma_vez(self):
        linhas, resumo = self._ler()
        self.assertEqual(sum(1 for l in linhas if l[0] == 9003), 1)
        self.assertEqual({l: p["distintas"] for l, p in resumo["por_modalidade"].items()}, {"C": 2, "E": 2, "L": 1, "O": 1, "P": 1, "R": 1, "T": 1})
        self.assertEqual({l: p["com_valor"] for l, p in resumo["por_modalidade"].items()}, {"C": 1, "E": 2, "L": 0, "O": 1, "P": 1, "R": 1, "T": 1})
        self.assertEqual({l: p["com_documento"] for l, p in resumo["por_modalidade"].items()}, {"C": 1, "E": 1, "L": 1, "O": 1, "P": 0, "R": 1, "T": 1})

    def test_letra_nova_no_filtro_avisa_e_nao_recusa(self):
        self._gravar("C", self._ler_arq("C").replace('<option value="T">T</option>', '<option value="T">T</option><option value="X">X</option>'))
        _, resumo = self._ler()
        self.assertEqual(len(resumo["avisos"]), 1)
        self.assertIn("X", resumo["avisos"][0])

    def test_um_pedido_por_modalidade_e_nenhum_de_paginacao(self):
        pedidos = []
        original = lic.Pasta(self.pasta)

        class Espiao:
            def pagina(self, letra):
                pedidos.append(letra)
                return original.pagina(letra)
        lic.ler(Espiao(), 1)
        self.assertEqual(pedidos, list("CELOPRT"))

    def test_modo_ler_imprime_so_o_resumo_e_nao_liga_no_banco(self):
        original = lic.ler
        saida = io.StringIO()
        with redirect_stdout(saida), mock.patch.object(sys, "argv", ["x", "--ler", "--arquivos", str(self.pasta)]), \
                mock.patch.object(lic, "ler", lambda origem: original(origem, 1)), \
                mock.patch.object(lic, "ligar", side_effect=AssertionError("não devia ligar")):
            self.assertEqual(lic.main(), 0)
        self.assertIn("Total: 9 distintas", saida.getvalue())


class RecusaTest(_Copia, TestCase):
    def _recusa(self, motivo: str, minimo: int = 1):
        with self.assertRaises((ValueError, OSError)) as c:
            self._ler(minimo)
        self.assertIn(motivo, str(c.exception))

    def test_mensagem_de_erro_do_scl_recusa(self):
        self._gravar("E", "<html><body><p>Não foi possível consultar o SCL neste momento.</p></body></html>")
        self._recusa("Não foi possível consultar o SCL")

    def test_erro_do_scl_no_meio_de_uma_pagina_com_a_secao_tambem_recusa(self):
        self._gravar("E", self._ler_arq("E").replace("</main>", "<p>Não foi possível consultar o SCL neste momento.</p></main>"))
        self._recusa("Não foi possível consultar o SCL")

    def test_falta_da_secao_recusa(self):
        self._gravar("L", self._ler_arq("L").replace("Licitações publicadas", "Outra coisa"))
        self._recusa("Licitações publicadas")

    def test_falta_do_select_recusa(self):
        self._gravar("O", self._ler_arq("O").replace('name="modalidade"', 'name="outro"'))
        self._recusa("filtro de modalidade")

    def test_cartao_sem_id_recusa(self):
        self._gravar("C", self._ler_arq("C").replace('id="licitacao-9001"', "", 1))
        self._recusa("sem id")

    def test_cartao_sem_titulo_sem_letra_ou_com_data_ilegivel_recusa(self):
        base = self._ler_arq("P")
        self._gravar("P", base.replace("Licitação 03/2024", ""))
        self._recusa("sem id")
        self._gravar("P", base.replace("P · Ativa", "Ativa"))
        self._recusa("sem id")
        self._gravar("P", base.replace("12/06/2024 10:00", "em breve"))
        self._recusa("sem id")

    def test_letra_do_cartao_diferente_da_do_filtro_recusa(self):
        self._gravar("T", self._ler_arq("T").replace("T · Suspensa", "R · Suspensa"))
        self._recusa("traz a letra R")

    def test_pagina_ausente_recusa(self):
        (self.pasta / "modalidade-R.html").unlink()
        with self.assertRaises(OSError):
            self._ler()

    def test_total_abaixo_de_50_recusa(self):
        self._recusa("mínimo 50", minimo=lic.MINIMO)

    def test_main_recusado_sai_0_imprime_o_motivo_e_nem_liga_no_banco(self):
        self._gravar("E", "<html><body><p>Não foi possível consultar o SCL neste momento.</p></body></html>")
        saida = io.StringIO()
        with redirect_stdout(saida), mock.patch.object(sys, "argv", ["x", "--carregar", "--arquivos", str(self.pasta)]), \
                mock.patch.object(lic, "ligar", side_effect=AssertionError("não devia ligar")):
            self.assertEqual(lic.main(), 0)
        self.assertIn("recusadas", saida.getvalue())


@skipUnless(_mysql_disponivel(), "sem MySQL local (porta 3307) para a prova da carga")
class CargaTest(_Copia, TestCase):
    def setUp(self):
        super().setUp()
        self.c = _conectar()
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, "doerj_licitacoes_teste")
            cur.execute(f"USE {self.banco}")
            cur.execute((RAIZ / "backend/db/079-alerj-licitacao.sql").read_text(encoding="utf-8"))
            cur.execute("CREATE TABLE siga_extracao (arquivo VARCHAR(40) NOT NULL PRIMARY KEY, data_extracao DATE NOT NULL, "
                        "linhas INT UNSIGNED NOT NULL, carregado_em DATETIME NOT NULL)")
        self.c.commit()

    def tearDown(self):
        self.c.close()
        super().tearDown()

    def _carregar(self):
        saida = io.StringIO()
        with redirect_stdout(saida):
            linhas, resumo = self._ler()
            r = lic.carregar(self.c, linhas, resumo)
        return r, saida.getvalue()

    def _um(self, sql: str, *p):
        with self.c.cursor() as cur:
            cur.execute(sql, p)
            return cur.fetchone()

    def test_primeira_carga_insere_e_grava_siga_extracao(self):
        r, _ = self._carregar()
        self.assertEqual((r["gravadas"], r["novas"]), (9, 9))
        self.assertEqual(r["novas_por_modalidade"], {"C": 2, "E": 2, "L": 1, "O": 1, "P": 1, "R": 1, "T": 1})
        self.assertEqual(self._um("SELECT modalidade, situacao, titulo, processo, sessao, valor_estimado, visto_primeiro, visto_ultimo"
                                  " FROM alerj_licitacao WHERE id_scl = 9001")[:6],
                         ("C", "Ativa", "Licitação 001/2027", "1.001/2026", datetime(2027, 2, 10, 10, 0), Decimal("1234.56")))
        self.assertEqual(self._um("SELECT visto_primeiro, visto_ultimo FROM alerj_licitacao WHERE id_scl = 9001"), (date.today(), date.today()))
        self.assertEqual(json.loads(self._um("SELECT documentos FROM alerj_licitacao WHERE id_scl = 9001")[0])[0]["arquivo"], 7001)
        self.assertEqual(self._um("SELECT arquivo, linhas FROM siga_extracao"), ("ALERJ-LICITACOES", 9))

    def test_segunda_carga_atualiza_sem_mexer_em_visto_primeiro_e_mantem_o_que_saiu(self):
        self._carregar()
        with self.c.cursor() as cur:
            cur.execute("UPDATE alerj_licitacao SET visto_primeiro = '2026-01-01', visto_ultimo = '2026-01-01', situacao = 'Ativa', valor_estimado = 1")
        self.c.commit()
        # o 9009 (T) some da página e o 9004 muda de situação; o distinto cai para 8, acima de 80% de 9
        t = self._ler_arq("T")
        self._gravar("T", t[:t.index("    <article")] + t[t.index("</article>") + len("</article>\n"):])
        self._gravar("E", self._ler_arq("E").replace("E · Suspensa", "E · Ativa").replace("R$ 10,00", "R$ 11,00"))
        r, _ = self._carregar()
        self.assertEqual((r["gravadas"], r["novas"]), (8, 0))
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_licitacao")[0], 9)                    # o que saiu da página fica
        self.assertEqual(self._um("SELECT visto_primeiro, visto_ultimo, situacao, valor_estimado FROM alerj_licitacao WHERE id_scl = 9004"),
                         (date(2026, 1, 1), date.today(), "Ativa", Decimal("11.00")))
        self.assertEqual(self._um("SELECT visto_primeiro, visto_ultimo FROM alerj_licitacao WHERE id_scl = 9009"),
                         (date(2026, 1, 1), date(2026, 1, 1)))                                     # saiu: visto_ultimo antigo

    def test_total_abaixo_de_80_por_cento_do_anterior_recusa_e_mantem_a_tabela(self):
        self._carregar()
        with self.c.cursor() as cur:
            cur.execute("UPDATE siga_extracao SET linhas = 100 WHERE arquivo = 'ALERJ-LICITACOES'")
        self.c.commit()
        r, saida = self._carregar()
        self.assertIsNone(r)
        self.assertIn("recusadas", saida)
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_licitacao")[0], 9)
        self.assertEqual(self._um("SELECT linhas FROM siga_extracao")[0], 100)

    def test_falha_do_banco_desfaz_tudo(self):
        linhas, resumo = self._ler()
        saida = io.StringIO()
        with redirect_stdout(saida):
            r = lic.carregar(self.c, [linhas[0][:3] + (None,) + linhas[0][4:], linhas[1]], resumo)   # título nulo: o INSERT falha
        self.assertIsNone(r)
        self.assertIn("mantidos os dados anteriores", saida.getvalue())
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_licitacao")[0], 0)
        self.assertEqual(self._um("SELECT COUNT(*) FROM siga_extracao")[0], 0)
