"""CADIM da ALERJ (RF-CAD-2): leitura da página por tipo, CPF descartado sem rastro, recusa de "200 que não é sucesso" e carga em banco.

Só dados fictícios (nomes, processos e documentos inventados, CNPJ com dígito verificador válido): o repositório é público.
"""
from __future__ import annotations

import io
import os
import shutil
import sys
import tempfile
from contextlib import redirect_stdout
from pathlib import Path
from unittest import TestCase, mock, skipUnless

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ))
sys.path.insert(0, str(Path(__file__).resolve().parent))

from banco_teste import criar as criar_banco_teste
from tools import doerj_alerj_cadim as cad

FIXTURES = RAIZ / "tests" / "fixtures" / "alerj-cadim"
CPF = "12345678909"          # o CPF fictício da fixture (formato 123.456.789-09)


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


def _artigo(i: int, cnpj: str = "90.000.001/0001-29") -> str:
    return (f'<article class="x" aria-labelledby="sanctioned-company-{i}"><div><div><p>Declaração de inidoneidade</p>'
            f'<h3 id="sanctioned-company-{i}">EMPRESA MODELO {i}</h3><p>CNPJ {cnpj}</p></div><span>Vigente</span></div>'
            f'<dl><div><dt>Processo</dt><dd>{i}/2025</dd></div><div><dt>Início da vigência</dt><dd>01/01/2025</dd></div>'
            f'<div><dt>Fim da vigência</dt><dd>01/01/2030</dd></div></dl></article>')


def _pagina(artigos: list[str], extra: str = "") -> str:
    return ('<html><body><select id="sanction-type" name="sancao"><option value="">Todos</option><option value="1" >Tipo</option></select>'
            + "".join(artigos) + extra + "</body></html>")


class _Memoria:
    """Origem em memória: pagina (sem filtro) e {(tipo, n): html}. Conta os pedidos."""

    def __init__(self, pagina: str, tipos: dict):
        self._pagina, self.tipos, self.pedidos = pagina, tipos, []

    def pagina(self):
        return self._pagina

    def tipo(self, valor, n):
        self.pedidos.append((valor, n))
        return self.tipos.get((valor, n))


def _ler(pasta: Path, minimo: int = 1):
    """cad.ler com a saída capturada: (linhas, resumo, o que foi impresso)."""
    saida = io.StringIO()
    with redirect_stdout(saida):
        linhas, resumo = cad.ler(cad.Pasta(pasta), minimo)
    return linhas, resumo, saida.getvalue()


class _Copia:
    def setUp(self):
        self._tmp = tempfile.TemporaryDirectory()
        self.pasta = Path(self._tmp.name)
        for f in FIXTURES.glob("*.html"):
            shutil.copy(f, self.pasta / f.name)

    def tearDown(self):
        self._tmp.cleanup()

    def _gravar(self, nome: str, texto: str) -> None:
        (self.pasta / nome).write_text(texto, encoding="utf-8")


class LeituraTest(_Copia, TestCase):
    def test_le_os_campos_e_conta_pf_e_dv_errado(self):
        linhas, resumo, _ = _ler(self.pasta)
        self.assertEqual(resumo, {"lidos": 5, "pj": 3, "pf_descartados": 1, "invalidos": 1, "tipos": 2})
        por_id = {l[0]: l for l in linhas}
        self.assertEqual(set(por_id), {901, 902, 904})
        self.assertEqual(por_id[901], (901, "90000001000129", "EMPRESA MODELO ALFA LTDA", "Declaração de inidoneidade", "Vigente",
                                       "10001/2025", "2023-07-11", "2028-07-11"))
        self.assertEqual(por_id[902][2], "EMPRESA MODELO BETA & CIA")     # &amp; decodificado
        self.assertEqual(por_id[902][4], "Encerrada")
        self.assertEqual((por_id[904][3], por_id[904][6], por_id[904][7]), ("Suspensão temporária", None, None))   # data ilegível ou vazia: NULL

    def test_cpf_nao_aparece_em_nada_gravado_nem_impresso(self):
        linhas, resumo, saida = _ler(self.pasta)
        tudo = repr(linhas) + repr(resumo) + saida
        for rastro in (CPF, "123.456.789-09", "PESSOA FISICA", "903"):
            self.assertNotIn(rastro, tudo)
        # o main inteiro (mínimo baixado para a fixture pequena), parando ao ligar no banco: nada impresso até aí tem o CPF
        original = cad.ler
        saida = io.StringIO()
        with redirect_stdout(saida), mock.patch.object(sys, "argv", ["x", "--carregar", "--arquivos", str(self.pasta)]), \
                mock.patch.object(cad, "ler", lambda origem: original(origem, 1)), \
                mock.patch.object(cad, "ligar", side_effect=RuntimeError("sem banco")):
            with self.assertRaises(RuntimeError):
                cad.main()
        self.assertNotIn(CPF, saida.getvalue())

    def test_pagina_do_tipo_cheia_busca_a_seguinte_ate_nao_haver_registro_novo(self):
        cheia = _pagina([_artigo(i) for i in range(1, 21)], '<a href="?sancao=1&empresas=2">2</a>')
        p2 = _pagina([_artigo(i) for i in range(21, 24)])
        o = _Memoria(cheia, {("1", 1): cheia, ("1", 2): p2})
        linhas, resumo = cad.ler(o, 1)
        self.assertEqual((resumo["lidos"], len(linhas)), (23, 23))
        self.assertEqual(o.pedidos, [("1", 1), ("1", 2)])        # p2 veio com menos de 20 e sem link: não pede a 3

    def test_pagina_repetida_para_a_busca(self):
        cheia = _pagina([_artigo(i) for i in range(1, 21)])
        o = _Memoria(cheia, {("1", 1): cheia, ("1", 2): cheia, ("1", 3): cheia})
        self.assertEqual(cad.ler(o, 1)[1]["lidos"], 20)
        self.assertEqual(o.pedidos, [("1", 1), ("1", 2)])

    def test_tipo_com_menos_de_20_nao_pede_a_pagina_2(self):
        o = _Memoria(_pagina([]), {("1", 1): _pagina([_artigo(1), _artigo(2)])})
        cad.ler(o, 1)
        self.assertEqual(o.pedidos, [("1", 1)])


class RecusaTest(_Copia, TestCase):
    def _recusa(self, motivo: str, minimo: int = 1):
        with self.assertRaises(ValueError) as c:
            _ler(self.pasta, minimo)
        self.assertIn(motivo, str(c.exception))

    def test_aviso_de_erro_do_portal_com_200_recusa_a_carga_inteira(self):
        self._gravar("tipo-2.html", (FIXTURES / "erro.html").read_text(encoding="utf-8"))
        self._recusa("Não foi possível consultar")

    def test_pagina_sem_o_filtro_recusa(self):
        self._gravar("tipo-1.html", (FIXTURES / "fora-do-portal.html").read_text(encoding="utf-8"))
        self._recusa("não é a do portal")
        self._gravar("pagina.html", "")
        self._recusa("não é a do portal")

    def test_registro_sem_nome_documento_ou_tipo_recusa(self):
        base = (FIXTURES / "tipo-1.html").read_text(encoding="utf-8")
        self._gravar("tipo-1.html", base.replace("EMPRESA MODELO ALFA LTDA", ""))
        self._recusa("sem nome, documento ou tipo")
        self._gravar("tipo-1.html", base.replace("CNPJ 90.000.001/0001-29", "CNPJ"))
        self._recusa("sem nome, documento ou tipo")
        self._gravar("tipo-1.html", base.replace("<p class=\"text-sm font-semibold text-fg-muted\">Declaração de inidoneidade</p>", "<p></p>", 1))
        self._recusa("sem nome, documento ou tipo")

    def test_total_abaixo_de_30_recusa(self):
        self._recusa("mínimo 30", minimo=cad.MINIMO)

    def test_pagina_de_tipo_com_erro_na_pagina_2_recusa_tudo(self):
        cheia = _pagina([_artigo(i) for i in range(1, 21)])
        erro = (FIXTURES / "erro.html").read_text(encoding="utf-8")
        with self.assertRaises(ValueError):
            cad.ler(_Memoria(cheia, {("1", 1): cheia, ("1", 2): erro}), 1)

    def test_main_recusado_sai_0_imprime_o_motivo_e_nem_liga_no_banco(self):
        self._gravar("tipo-2.html", (FIXTURES / "erro.html").read_text(encoding="utf-8"))
        saida = io.StringIO()
        with redirect_stdout(saida), mock.patch.object(sys, "argv", ["x", "--carregar", "--arquivos", str(self.pasta)]), \
                mock.patch.object(cad, "ligar", side_effect=AssertionError("não devia ligar")):
            self.assertEqual(cad.main(), 0)
        self.assertIn("recusado", saida.getvalue())


@skipUnless(_mysql_disponivel(), "sem MySQL local (porta 3307) para a prova da carga")
class CargaTest(_Copia, TestCase):
    def setUp(self):
        super().setUp()
        self.c = _conectar()
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, "doerj_cadim_teste")
            cur.execute(f"USE {self.banco}")
            cur.execute((RAIZ / "backend/db/077-alerj-sancao.sql").read_text(encoding="utf-8"))
            cur.execute("CREATE TABLE siga_extracao (arquivo VARCHAR(40) NOT NULL PRIMARY KEY, data_extracao DATE NOT NULL, "
                        "linhas INT UNSIGNED NOT NULL, carregado_em DATETIME NOT NULL)")
        self.c.commit()

    def tearDown(self):
        self.c.close()
        super().tearDown()

    def _carregar(self):
        saida = io.StringIO()
        with redirect_stdout(saida):
            linhas, resumo = cad.ler(cad.Pasta(self.pasta), 1)
            r = cad.carregar(self.c, linhas, resumo)
        return r, saida.getvalue()

    def _um(self, sql: str, *p):
        with self.c.cursor() as cur:
            cur.execute(sql, p)
            return cur.fetchone()

    def test_carga_troca_a_tabela_grava_siga_extracao_e_repetir_nao_duplica(self):
        r, _ = self._carregar()
        self.assertEqual(r, {"lidos": 5, "pj": 3, "pf_descartados": 1, "invalidos": 1, "tipos": 2})
        self._carregar()
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_sancao")[0], 3)
        self.assertEqual(self._um("SELECT nome, tipo, situacao, processo, inicio, fim FROM alerj_sancao WHERE id_alerj = 901"),
                         ("EMPRESA MODELO ALFA LTDA", "Declaração de inidoneidade", "Vigente", "10001/2025",
                          __import__("datetime").date(2023, 7, 11), __import__("datetime").date(2028, 7, 11)))
        linha = self._um("SELECT arquivo, linhas FROM siga_extracao")
        self.assertEqual(linha, ("ALERJ-CADIM", 5))                  # total LIDO (PJ + PF), não o gravado
        self._gravar("tipo-2.html", _pagina([_artigo(904, "90.000.003/0001-18")]))
        self._carregar()
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_sancao")[0], 3)    # 901, 902 e o 904 novo: a tabela foi trocada

    def test_nenhum_cpf_na_tabela(self):
        self._carregar()
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_sancao WHERE LENGTH(cnpj) <> 14")[0], 0)
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_sancao WHERE CONCAT_WS('|', cnpj, nome, tipo, processo) LIKE %s", f"%{CPF}%")[0], 0)
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_sancao WHERE id_alerj = 903")[0], 0)

    def test_total_abaixo_de_80_por_cento_do_anterior_recusa_e_mantem_a_tabela(self):
        self._carregar()
        with self.c.cursor() as cur:
            cur.execute("UPDATE siga_extracao SET linhas = 100 WHERE arquivo = 'ALERJ-CADIM'")
        self.c.commit()
        r, saida = self._carregar()
        self.assertIsNone(r)
        self.assertIn("recusado", saida)
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_sancao")[0], 3)
        self.assertEqual(self._um("SELECT linhas FROM siga_extracao")[0], 100)

    def test_falha_do_banco_desfaz_a_troca(self):
        self._carregar()
        linhas, resumo = cad.ler(cad.Pasta(self.pasta), 1)
        saida = io.StringIO()
        with redirect_stdout(saida):
            r = cad.carregar(self.c, [linhas[0], linhas[0]], resumo)    # id repetido: o INSERT falha
        self.assertIsNone(r)
        self.assertIn("mantidos os dados anteriores", saida.getvalue())
        self.assertEqual(self._um("SELECT COUNT(*) FROM alerj_sancao")[0], 3)
