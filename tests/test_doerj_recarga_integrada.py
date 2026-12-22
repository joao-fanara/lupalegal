"""Fluxo completo da recarga histórica em MySQL local descartável.

Só a rede do downloader é substituída: o downloader real grava PDF/ficha em
diretório novo, o extrator e o classificador reais rodam em subprocesso e o
carregador real usa a trava de GUID. Os testes de retomada substituem também
os derivados do mês e os dois passos finais, que não pertencem a este recorte.
Todas as edições, GUIDs, textos e PDFs são fixtures sintéticas.
"""
from __future__ import annotations

import json
import os
import subprocess
import sys
import tempfile
import threading
import unittest
from datetime import date
from pathlib import Path
from types import SimpleNamespace
from unittest.mock import patch

import fitz

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ / "tools"))
sys.path.insert(0, str(RAIZ / "tests"))
import doerj_download  # noqa: E402
import doerj_recarga  # noqa: E402
from banco_teste import criar as criar_banco_teste  # noqa: E402

CADERNO = "parte-i-poder-executivo"
ROTULO = "Parte I (Poder Executivo)"
GUID_A = "11111111-1111-4111-8111-111111111111"
GUID_B = "22222222-2222-4222-8222-222222222222"


def _conectar(multi: bool = False):
    import pymysql
    from pymysql.constants import CLIENT

    return pymysql.connect(
        host=os.getenv("DOERJ_HOST", "127.0.0.1"),
        port=int(os.getenv("DOERJ_PORT", "3307")),
        user=os.getenv("DOERJ_USER", "root"),
        password=os.getenv("DOERJ_SENHA", ""),
        charset="utf8mb4",
        client_flag=CLIENT.MULTI_STATEMENTS if multi else 0,
        connect_timeout=3,
        autocommit=True,
    )


def _mysql_disponivel() -> bool:
    try:
        c = _conectar()
    except Exception:
        return False
    c.close()
    return True


@unittest.skipUnless(_mysql_disponivel(), "sem MySQL local (porta 3307) para o fluxo integrado da recarga")
class FluxoRecargaIntegradoTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = _conectar(multi=True)
        with cls.c.cursor() as cur:
            cls.banco = criar_banco_teste(cur, "doerj_recarga_fluxo_teste")
            cls.ambiente = {
                "DOERJ_HOST": os.getenv("DOERJ_HOST", "127.0.0.1"),
                "DOERJ_PORT": os.getenv("DOERJ_PORT", "3307"),
                "DOERJ_USER": os.getenv("DOERJ_USER", "root"),
                "DOERJ_SENHA": os.getenv("DOERJ_SENHA", ""),
                "DOERJ_BANCO": cls.banco,
                "PYTHONUTF8": "1",
                "PYTHONIOENCODING": "utf-8",
            }
            cur.execute(f"USE `{cls.banco}`")
            for migracao in sorted((RAIZ / "backend/db").glob("[0-9]*.sql")):
                cur.execute(migracao.read_text(encoding="utf-8"))
                while cur.nextset():
                    pass
        cls.c.commit()

    @classmethod
    def tearDownClass(cls):
        with cls.c.cursor() as cur:
            cur.execute(f"DROP DATABASE IF EXISTS `{cls.banco}`")
        cls.c.close()

    def setUp(self):
        with self.c.cursor() as cur:
            cur.execute("SET FOREIGN_KEY_CHECKS=0")
            for tabela in (
                "ato_natureza", "ato_ramo", "ato_corpo", "atos", "edicoes",
            ):
                cur.execute(f"TRUNCATE TABLE `{tabela}`")
            cur.execute("SET FOREIGN_KEY_CHECKS=1")

    def _pdf(self, ioerj: str, numero: int, ementa: str, marca: str, dia: date) -> bytes:
        meses = (
            "JANEIRO", "FEVEREIRO", "MARCO", "ABRIL", "MAIO", "JUNHO",
            "JULHO", "AGOSTO", "SETEMBRO", "OUTUBRO", "NOVEMBRO", "DEZEMBRO",
        )
        texto = "\n".join([
            "SECRETARIA DE ESTADO DE CIENCIA, TECNOLOGIA E INOVACAO",
            f"PORTARIA FICTICIA N° {numero}, DE {dia.day:02d} DE {meses[dia.month - 1]} DE {dia.year}",
            ementa,
            f"Art. 1 Esta fixture sintetica registra o corpo {marca}.",
            f"Id: {ioerj}",
        ])
        doc = fitz.open()
        pagina = doc.new_page(width=595, height=842)
        pagina.insert_textbox(fitz.Rect(40, 40, 555, 800), texto, fontsize=10, fontname="helv")
        corpo = doc.tobytes() + b"\n% " + b"FIXTURE-SINTETICA " * 3000
        doc.close()
        self.assertGreaterEqual(len(corpo), doerj_download.TAMANHO_MINIMO)
        return corpo

    def _nova(self, trabalho: Path, inicio: date, fim: date, listagens: dict, pdfs: dict):
        recarga = doerj_recarga.Recarga(
            RAIZ, trabalho, inicio, fim, sys.executable, self.ambiente
        )
        # O Windows não tem fcntl; a trava de arquivo é coberta no runner Linux.
        recarga.com_trava = lambda trabalho_na_trava: trabalho_na_trava()
        recarga.baixas = []
        recarga.hooks = []

        def rodar(ferramenta, *args):
            if ferramenta == "doerj_download.py":
                self.assertIn("--listagem-estrita", args)
                dia = date.fromisoformat(str(args[args.index("--inicio") + 1]))
                self.assertEqual(
                    dia, date.fromisoformat(str(args[args.index("--fim") + 1]))
                )
                recarga.baixas.append(dia)
                destino = Path(args[args.index("--destino") + 1])
                disponiveis = list(listagens.get(dia, ()))
                falso = SimpleNamespace(
                    cadernos=lambda quando: disponiveis,
                    pdf=lambda guid: pdfs[guid],
                )
                detalhes = {}
                with patch.object(doerj_download, "Ioerj", return_value=falso):
                    _, _, falhas = doerj_download.baixar(
                        dia, dia, destino, False, 0,
                        listagem_estrita=True,
                        sem_edicao_confirmada="--sem-edicao-confirmada" in args,
                        detalhes=detalhes,
                    )
                codigo = doerj_download.codigo_saida(
                    falhas, detalhes.get("principais", 0)
                )
                if codigo:
                    raise subprocess.CalledProcessError(codigo, ["doerj_download.py"])
                return None
            if ferramenta in ("doerj_prazos.py", "doerj_credito_decretos.py"):
                recarga.hooks.append(ferramenta)
                return None
            return doerj_recarga.Recarga.rodar(recarga, ferramenta, *args)

        recarga.rodar = rodar
        return recarga

    def _semear_padrao(self, trabalho: Path) -> str:
        dia = date(2024, 1, 15)
        marca_a, marca_b = "ORIGINAL-A", "ORIGINAL-B"
        pdfs = {
            GUID_A: self._pdf("9100001", 1, "DISPÕE SOBRE FIXTURE SINTETICA ORIGINAL A.", marca_a, dia),
            GUID_B: self._pdf("9100002", 2, "DISPÕE SOBRE FIXTURE SINTETICA ORIGINAL B.", marca_b, dia),
        }
        r = self._nova(trabalho, dia, dia, {dia: [(ROTULO, GUID_A), (ROTULO, GUID_B)]}, pdfs)
        self.assertEqual(r.um_dia(dia), 2)
        self.assertEqual(r.baixas, [dia])
        return dia.isoformat()

    def _gravar_estado(self, recarga, ultimo: date, pdfs: int, incidentes=None) -> bytes:
        recarga.estado.parent.mkdir(parents=True, exist_ok=True)
        dados = {
            "ultimo_dia": ultimo.isoformat(),
            "em": "2026-12-21T02:00:00-03:00",
            "pdfs": pdfs,
        }
        if incidentes:
            dados["incidentes"] = incidentes
        bruto = (json.dumps(dados, ensure_ascii=False) + "\n").encode("utf-8")
        recarga.estado.write_bytes(bruto)
        return bruto

    def _snapshot(self):
        consultas = {
            "edicoes": "SELECT * FROM edicoes ORDER BY id",
            "atos": "SELECT * FROM atos ORDER BY id",
            "ato_corpo": "SELECT * FROM ato_corpo ORDER BY ato_id",
            "ato_natureza": "SELECT * FROM ato_natureza ORDER BY ato_id, natureza",
            "ato_ramo": "SELECT * FROM ato_ramo ORDER BY ato_id, ramo",
        }
        with self.c.cursor() as cur:
            saida = {}
            for nome, sql in consultas.items():
                cur.execute(sql)
                saida[nome] = cur.fetchall()
        return saida

    def _arvore(self, raiz: Path) -> tuple:
        if not raiz.exists():
            return ()
        return tuple(sorted(
            (
                p.relative_to(raiz).as_posix(),
                p.read_bytes() if p.is_file() else None,
            )
            for p in raiz.rglob("*")
        ))

    def _guias(self, dia: str) -> dict[int, str]:
        with self.c.cursor() as cur:
            cur.execute(
                "SELECT sequencia, guid FROM edicoes"
                " WHERE data_pub=%s AND caderno_slug=%s ORDER BY sequencia",
                (dia, CADERNO),
            )
            return {int(seq): guid for seq, guid in cur.fetchall()}

    def _linhas_por_sequencia(self, dia: str):
        with self.c.cursor() as cur:
            cur.execute(
                "SELECT e.sequencia, e.guid, a.id_ioerj, a.ementa, c.texto"
                " FROM edicoes e JOIN atos a ON a.edicao_id=e.id"
                " JOIN ato_corpo c ON c.ato_id=a.id"
                " WHERE e.data_pub=%s AND e.caderno_slug=%s ORDER BY e.sequencia",
                (dia, CADERNO),
            )
            return cur.fetchall()

    def _residual(self, recarga, dia: date) -> tuple[tuple, tuple]:
        pdf = recarga.dados / f"{dia:%Y}" / f"{dia:%m}" / f"{dia:%Y-%m-%d}-parte-i-poder-executivo.pdf"
        pdf.parent.mkdir(parents=True, exist_ok=True)
        pdf.write_bytes(b"%PDF-1.4\n% residual antigo que nao pode qualificar a tentativa\n")
        jsonl = recarga.extraido / f"{dia:%Y-%m-%d}-parte-i-poder-executivo.jsonl"
        jsonl.parent.mkdir(parents=True, exist_ok=True)
        jsonl.write_bytes(b'{"id_ioerj":"9999999","texto":"residual antigo"}\n')
        return self._arvore(recarga.dados), self._arvore(recarga.extraido)

    def _conferir_recusa(self, recarga, erro, estado_bruto, antes, arvores=None):
        self.assertEqual(erro.exception.returncode, 1)
        self.assertEqual(recarga.estado.read_bytes(), estado_bruto)
        self.assertEqual(self._snapshot(), antes)
        if arvores is not None:
            self.assertEqual(self._arvore(recarga.dados), arvores[0])
            self.assertEqual(self._arvore(recarga.extraido), arvores[1])

    def test_ordem_trocada_das_duas_partes_i_preserva_checkpoint_edicoes_e_atos(self):
        with tempfile.TemporaryDirectory() as tmp:
            trabalho = Path(tmp) / "trabalho"
            self._semear_padrao(trabalho)
            antes = self._snapshot()
            dia = date(2024, 1, 15)
            pdfs = {
                GUID_B: self._pdf("9100002", 2, "DISPÕE SOBRE FIXTURE SINTETICA B REVISADA.", "REVISADO-B", dia),
                GUID_A: self._pdf("9100001", 1, "DISPÕE SOBRE FIXTURE SINTETICA A REVISADA.", "REVISADO-A", dia),
            }
            r = self._nova(
                trabalho, date(2024, 1, 1), date(2024, 1, 31),
                {dia: [(ROTULO, GUID_B), (ROTULO, GUID_A)]}, pdfs,
            )
            incidente = {"dia": "2024-01-10", "etapa": "download", "saida": 2}
            estado = self._gravar_estado(r, date(2024, 1, 14), 7, [incidente])
            arvores = self._residual(r, dia)
            with self.assertRaises(subprocess.CalledProcessError) as erro:
                r.tudo()
            self._conferir_recusa(r, erro, estado, antes, arvores)
            self.assertEqual(r.baixas, [dia])
            self.assertEqual(self._guias("2024-01-15"), {1: GUID_A, 2: GUID_B})
            textos = [linha[4] for linha in self._linhas_por_sequencia("2024-01-15")]
            self.assertTrue(any("ORIGINAL-A" in t for t in textos))
            self.assertTrue(any("ORIGINAL-B" in t for t in textos))

    def test_colisao_de_guid_com_edicao_existente_preserva_checkpoint_e_banco(self):
        with tempfile.TemporaryDirectory() as tmp:
            trabalho = Path(tmp) / "trabalho"
            self._semear_padrao(trabalho)
            antes = self._snapshot()
            dia = date(2024, 1, 16)
            pdfs = {
                GUID_A: self._pdf("9100003", 3, "DISPÕE SOBRE FIXTURE SINTETICA COLISAO.", "COLISAO", dia),
            }
            r = self._nova(
                trabalho, date(2024, 1, 1), date(2024, 1, 31),
                {dia: [(ROTULO, GUID_A)]}, pdfs,
            )
            estado = self._gravar_estado(r, date(2024, 1, 15), 2)
            arvores = self._residual(r, dia)
            with self.assertRaises(subprocess.CalledProcessError) as erro:
                r.tudo()
            self._conferir_recusa(r, erro, estado, antes, arvores)
            self.assertEqual(r.baixas, [dia])
            self.assertEqual(self._guias("2024-01-15"), {1: GUID_A, 2: GUID_B})

    def test_guid_sintetico_no_banco_existente_e_recusado_sem_escrita(self):
        with tempfile.TemporaryDirectory() as tmp:
            trabalho = Path(tmp) / "trabalho"
            self._semear_padrao(trabalho)
            with self.c.cursor() as cur:
                cur.execute(
                    "UPDATE edicoes SET guid=%s WHERE data_pub='2024-01-15' AND sequencia=1",
                    (f"sem-guid-{1:027d}",),
                )
                cur.execute(
                    "UPDATE edicoes SET guid=%s WHERE data_pub='2024-01-15' AND sequencia=2",
                    (f"sem-guid-{2:027d}",),
                )
            antes = self._snapshot()
            dia = date(2024, 1, 15)
            pdfs = {
                GUID_A: self._pdf("9100001", 1, "DISPÕE SOBRE FIXTURE SINTETICA A REVISADA.", "REVISADO-A", dia),
                GUID_B: self._pdf("9100002", 2, "DISPÕE SOBRE FIXTURE SINTETICA B REVISADA.", "REVISADO-B", dia),
            }
            r = self._nova(
                trabalho, date(2024, 1, 1), date(2024, 1, 31),
                {dia: [(ROTULO, GUID_A), (ROTULO, GUID_B)]}, pdfs,
            )
            estado = self._gravar_estado(r, date(2024, 1, 14), 7)
            arvores = self._residual(r, dia)
            with self.assertRaises(subprocess.CalledProcessError) as erro:
                r.tudo()
            self._conferir_recusa(r, erro, estado, antes, arvores)
            with self.c.cursor() as cur:
                cur.execute("SELECT guid FROM edicoes ORDER BY sequencia")
                self.assertEqual(
                    [linha[0] for linha in cur.fetchall()],
                    [f"sem-guid-{1:027d}", f"sem-guid-{2:027d}"],
                )

    def test_guid_ausente_na_ficha_do_download_novo_para_antes_de_escrever(self):
        with tempfile.TemporaryDirectory() as tmp:
            trabalho = Path(tmp) / "trabalho"
            self._semear_padrao(trabalho)
            antes = self._snapshot()
            dia = date(2024, 1, 15)
            pdfs = {"": self._pdf("9100001", 1, "DISPÕE SOBRE FIXTURE SINTETICA SEM GUID.", "SEM-GUID", dia)}
            r = self._nova(
                trabalho, date(2024, 1, 1), date(2024, 1, 31),
                {dia: [(ROTULO, "")]}, pdfs,
            )
            estado = self._gravar_estado(r, date(2024, 1, 14), 7)
            arvores = self._residual(r, dia)
            with self.assertRaisesRegex(RuntimeError, "sem comprovação"):
                r.tudo()
            self.assertEqual(r.estado.read_bytes(), estado)
            self.assertEqual(self._snapshot(), antes)
            self.assertEqual(self._arvore(r.dados), arvores[0])
            self.assertEqual(self._arvore(r.extraido), arvores[1])
            self.assertEqual(r.baixas, [dia])

    def test_caminho_aceito_pelo_fluxo_completo_atualiza_corpos_e_preserva_guids(self):
        with tempfile.TemporaryDirectory() as tmp:
            trabalho = Path(tmp) / "trabalho"
            self._semear_padrao(trabalho)
            dia = date(2024, 1, 15)
            pdfs = {
                GUID_A: self._pdf("9100001", 1, "DISPÕE SOBRE FIXTURE SINTETICA A REVISADA.", "REVISADO-A", dia),
                GUID_B: self._pdf("9100002", 2, "DISPÕE SOBRE FIXTURE SINTETICA B REVISADA.", "REVISADO-B", dia),
            }
            r = self._nova(
                trabalho, dia, dia,
                {dia: [(ROTULO, GUID_A), (ROTULO, GUID_B)]}, pdfs,
            )
            self.assertEqual(r.um_dia(dia), 2)
            self.assertEqual(self._guias("2024-01-15"), {1: GUID_A, 2: GUID_B})
            linhas = self._linhas_por_sequencia("2024-01-15")
            self.assertEqual([linha[0] for linha in linhas], [1, 2])
            self.assertEqual([linha[1] for linha in linhas], [GUID_A, GUID_B])
            self.assertEqual([linha[2] for linha in linhas], ["9100001", "9100002"])
            self.assertIn("A REVISADA", linhas[0][3])
            self.assertIn("B REVISADA", linhas[1][3])
            self.assertIn("REVISADO-A", linhas[0][4])
            self.assertIn("REVISADO-B", linhas[1][4])
            self.assertEqual(list(r.dados.iterdir()), [])
            self.assertEqual(list(r.extraido.iterdir()), [])

    def test_retomada_de_mes_refaz_derivados_e_nao_repete_dia_concluido(self):
        with tempfile.TemporaryDirectory() as tmp:
            trabalho = Path(tmp) / "trabalho"
            inicio, fim = date(2024, 1, 31), date(2024, 2, 1)
            pdf_jan = self._pdf("9100011", 11, "DISPÕE SOBRE FIXTURE SINTETICA JANEIRO.", "CORPO-JANEIRO", inicio)
            pdf_fev = self._pdf("9100012", 12, "DISPÕE SOBRE FIXTURE SINTETICA FEVEREIRO.", "CORPO-FEVEREIRO", fim)
            listagens = {inicio: [(ROTULO, GUID_A)], fim: [(ROTULO, GUID_B)]}
            pdfs = {GUID_A: pdf_jan, GUID_B: pdf_fev}

            r1 = self._nova(trabalho, inicio, fim, listagens, pdfs)
            chamadas_deriv1 = []
            def derivados1(a, b):
                chamadas_deriv1.append((a, b))
                raise RuntimeError("interrupção fictícia antes dos derivados")
            r1.derivados_do_mes = derivados1
            with self.assertRaisesRegex(RuntimeError, "interrupção fictícia"):
                r1.tudo()
            self.assertEqual(r1.baixas, [inicio])
            self.assertEqual(chamadas_deriv1, [(inicio, inicio)])
            estado1 = json.loads(r1.estado.read_text(encoding="utf-8"))
            self.assertEqual(estado1["ultimo_dia"], inicio.isoformat())
            self.assertEqual(estado1["pdfs"], 1)
            self.assertNotIn("derivados", estado1)
            self.assertEqual(list(r1.dados.iterdir()), [])
            self.assertEqual(list(r1.extraido.iterdir()), [])

            r2 = self._nova(trabalho, inicio, fim, listagens, pdfs)
            chamadas_deriv2 = []
            r2.derivados_do_mes = lambda a, b: chamadas_deriv2.append((a, b))
            self.assertEqual(r2.tudo(), 2)
            self.assertEqual(r2.baixas, [fim])
            self.assertEqual(chamadas_deriv2, [(inicio, inicio), (fim, fim)])
            self.assertEqual(r2.hooks, ["doerj_prazos.py", "doerj_credito_decretos.py"])
            estado2 = json.loads(r2.estado.read_text(encoding="utf-8"))
            self.assertEqual(estado2["ultimo_dia"], fim.isoformat())
            self.assertEqual(estado2["pdfs"], 2)
            self.assertEqual(estado2["derivados"], "2024-02")
            self.assertTrue(estado2["concluido"])
            self.assertEqual(self._guias("2024-01-31"), {1: GUID_A})
            self.assertEqual(self._guias("2024-02-01"), {1: GUID_B})

            r2.baixas.clear()
            chamadas_deriv2.clear()
            self.assertEqual(r2.tudo(), 2)
            self.assertEqual(r2.baixas, [])
            self.assertEqual(chamadas_deriv2, [])
            self.assertEqual(json.loads(r2.estado.read_text(encoding="utf-8"))["ultimo_dia"], fim.isoformat())

    def test_duas_recargas_simultaneas_so_a_dona_da_trava_toca_o_banco(self):
        with tempfile.TemporaryDirectory() as tmp:
            trabalho = Path(tmp) / "trabalho"
            dia = date(2024, 1, 15)
            pdfs = {
                GUID_A: self._pdf("9100021", 21, "DISPÕE SOBRE FIXTURE SINTETICA SIMULTANEA.", "SIMULTANEA", dia),
            }
            listagens = {dia: [(ROTULO, GUID_A)]}
            r1 = self._nova(trabalho, dia, dia, listagens, pdfs)
            entrou, liberar = threading.Event(), threading.Event()

            def pausado_depois_do_dia(a, b):
                entrou.set()
                self.assertTrue(liberar.wait(20), "a primeira recarga não foi liberada")

            r1.derivados_do_mes = pausado_depois_do_dia
            resultado = {}

            def rodar1():
                try:
                    resultado["total"] = r1.tudo()
                except BaseException as erro:  # exposto na thread principal
                    resultado["erro"] = erro

            thread = threading.Thread(target=rodar1)
            thread.start()
            try:
                self.assertTrue(entrou.wait(30), f"a primeira recarga não chegou aos derivados: {resultado.get('erro')!r}")
                self.assertTrue(thread.is_alive())
                # O dia já foi carregado e marcado; a trava externa precisa
                # continuar retida também depois dele, durante os derivados.
                self.assertEqual(r1.baixas, [dia])
                self.assertEqual(self._guias("2024-01-15"), {1: GUID_A})
                estado_pausado = r1.estado.read_bytes()
                self.assertEqual(json.loads(estado_pausado)["ultimo_dia"], dia.isoformat())
                antes = self._snapshot()
                r2 = self._nova(trabalho, dia, dia, listagens, pdfs)
                chamou = []
                r2.um_dia = lambda d: chamou.append(d) or self.fail("a segunda recarga entrou no dia")
                r2.derivados_do_mes = lambda a, b: chamou.append((a, b)) or self.fail(
                    "a segunda recarga entrou nos derivados"
                )
                with self.assertRaisesRegex(doerj_recarga.RecargaEmAndamento, "outra recarga histórica"):
                    r2.tudo()
                self.assertEqual(chamou, [])
                self.assertEqual(self._snapshot(), antes)
                self.assertEqual(r1.estado.read_bytes(), estado_pausado)
                self.assertNotIn("erro", resultado)
            finally:
                liberar.set()
                thread.join(30)
            self.assertFalse(thread.is_alive(), "a primeira recarga não terminou")
            self.assertNotIn("erro", resultado)
            self.assertEqual(resultado.get("total"), 1)
            self.assertEqual(r1.baixas, [dia])
            self.assertEqual(self._guias("2024-01-15"), {1: GUID_A})
            self.assertEqual(r1.hooks, ["doerj_prazos.py", "doerj_credito_decretos.py"])

            r3 = self._nova(trabalho, dia, dia, listagens, pdfs)
            chamou3 = []
            r3.um_dia = lambda d: chamou3.append(d) or self.fail("concluída não deveria baixar")
            self.assertEqual(r3.tudo(), 1)
            self.assertEqual(chamou3, [])


if __name__ == "__main__":
    unittest.main()
