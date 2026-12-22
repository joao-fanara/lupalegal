"""Trava de identidade do reprocessamento histórico, em MySQL local descartável.

As edições, os GUIDs e os textos são fictícios. O caso de 15/01/2024 tem duas
Partes I, como no Diário real, mas aqui elas só existem em PDFs/JSONLs sintéticos.
"""
from __future__ import annotations

import json
import os
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ / "tests"))
from banco_teste import criar as criar_banco_teste  # noqa: E402

CADERNO = "parte-i-poder-executivo"
GUID_A = "11111111-1111-4111-8111-111111111111"
GUID_B = "22222222-2222-4222-8222-222222222222"
GUID_C = "33333333-3333-4333-8333-333333333333"


def _conectar(multi: bool = False):
    import pymysql
    from pymysql.constants import CLIENT

    flag = CLIENT.MULTI_STATEMENTS if multi else 0
    return pymysql.connect(
        host=os.getenv("DOERJ_HOST", "127.0.0.1"),
        port=int(os.getenv("DOERJ_PORT", "3307")),
        user=os.getenv("DOERJ_USER", "root"),
        password=os.getenv("DOERJ_SENHA", ""),
        charset="utf8mb4",
        client_flag=flag,
        connect_timeout=3,
        autocommit=True,
    )


def _mysql_disponivel() -> bool:
    try:
        _conectar().close()
        return True
    except Exception:
        return False


@unittest.skipUnless(_mysql_disponivel(), "sem MySQL local (porta 3307) para a prova da trava")
class TravaGUIDRecargaTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = _conectar(multi=True)
        with cls.c.cursor() as cur:
            cls.banco = criar_banco_teste(cur, "doerj_recarga_guid_teste")
            cls.ambiente = {
                "DOERJ_HOST": os.getenv("DOERJ_HOST", "127.0.0.1"),
                "DOERJ_PORT": os.getenv("DOERJ_PORT", "3307"),
                "DOERJ_USER": os.getenv("DOERJ_USER", "root"),
                "DOERJ_SENHA": os.getenv("DOERJ_SENHA", ""),
                "DOERJ_BANCO": cls.banco,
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
            for tabela in ("ato_natureza", "ato_ramo", "ato_corpo", "atos", "edicoes"):
                cur.execute(f"TRUNCATE TABLE `{tabela}`")
            cur.execute("SET FOREIGN_KEY_CHECKS=1")
        self.c.commit()

    def _cli(self, caminhos: list[Path], dados: Path, trava: bool) -> subprocess.CompletedProcess:
        comando = [
            sys.executable,
            str(RAIZ / "tools" / "doerj_carregar.py"),
            *map(str, caminhos),
            "--pdf",
            str(dados),
        ]
        if trava:
            comando.append("--trava-guid-oficial")
        ambiente = {
            **os.environ,
            **self.ambiente,
            "PYTHONUTF8": "1",
            "PYTHONIOENCODING": "utf-8",
        }
        return subprocess.run(
            comando,
            cwd=RAIZ,
            env=ambiente,
            capture_output=True,
            text=True,
            encoding="utf-8",
            errors="replace",
            timeout=60,
        )

    def _escrever(self, base: Path, itens: list[dict]) -> tuple[Path, list[Path]]:
        dados, extraido = base / "dados", base / "extraido"
        caminhos = []
        for indice, item in enumerate(itens):
            dia = item.get("dia", "2024-01-15")
            seq = item.get("seq", 1)
            guid = item.get("guid", "")
            ioerj = item.get("ioerj", f"90000{indice + 1:02d}")
            texto = item.get("texto", f"corpo fictício {indice + 1}")
            nome = f"{dia}-{CADERNO}" + (f"-{seq}" if seq != 1 else "")
            pdf = dados / dia[:4] / dia[5:7] / f"{nome}.pdf"
            pdf.parent.mkdir(parents=True, exist_ok=True)
            pdf.write_bytes(b"%PDF-1.4\n% fixture sintetica sem dados pessoais\n")
            if not item.get("sem_ficha"):
                ficha = {"url_pdf": f"https://exemplo.invalid/{nome}"}
                if "guid_ficha" in item:
                    ficha["guid"] = item["guid_ficha"]
                else:
                    ficha["guid"] = guid
                pdf.with_suffix(".json").write_text(
                    json.dumps(ficha, ensure_ascii=False), encoding="utf-8"
                )
            registro = {
                "id_ioerj": ioerj,
                "data_pub": dia,
                "caderno": CADERNO,
                "sequencia": seq,
                "pagina": 1,
                "orgao": "Órgão Fictício de Teste",
                "unidade": "Unidade Fictícia",
                "tipo": "Portaria",
                "numero": str(indice + 1),
                "data_ato": dia,
                "cabecalho": "PORTARIA FICTÍCIA",
                "ementa": f"Ementa fictícia: {texto}",
                "rotulo": None,
                "reconhecido": True,
                "atos_no_texto": 1,
                "texto": texto,
                "documentos_ocultados": 0,
            }
            jsonl = extraido / f"{nome}.jsonl"
            jsonl.parent.mkdir(parents=True, exist_ok=True)
            jsonl.write_text(json.dumps(registro, ensure_ascii=False) + "\n", encoding="utf-8")
            caminhos.append(jsonl)
        return dados, caminhos

    def _semear_padrao(self, tmp: str) -> tuple[Path, Path]:
        base = Path(tmp) / "original"
        dados, caminhos = self._escrever(base, [
            {"seq": 1, "guid": GUID_A, "ioerj": "9000001", "texto": "corpo fictício A original"},
            {"seq": 2, "guid": GUID_B, "ioerj": "9000002", "texto": "corpo fictício B original"},
        ])
        r = self._cli(caminhos, dados, False)
        self.assertEqual(r.returncode, 0, r.stdout + r.stderr)
        self.assertEqual(self._guias(), {1: GUID_A, 2: GUID_B})
        return base, dados

    def _guias(self) -> dict[int, str]:
        with self.c.cursor() as cur:
            cur.execute(
                "SELECT sequencia, guid FROM edicoes"
                " WHERE data_pub='2024-01-15' AND caderno_slug=%s ORDER BY sequencia",
                (CADERNO,),
            )
            return {int(seq): guid for seq, guid in cur.fetchall()}

    def _corpos_por_sequencia(self) -> list[tuple[int, str]]:
        with self.c.cursor() as cur:
            cur.execute(
                "SELECT e.sequencia, c.texto FROM edicoes e"
                " JOIN atos a ON a.edicao_id=e.id"
                " JOIN ato_corpo c ON c.ato_id=a.id"
                " ORDER BY e.sequencia"
            )
            return [(int(seq), texto) for seq, texto in cur.fetchall()]

    def _snapshot(self):
        with self.c.cursor() as cur:
            cur.execute(
                "SELECT id, data_pub, caderno, caderno_slug, sequencia, guid, url_pdf, extraido_em"
                " FROM edicoes ORDER BY id"
            )
            edicoes = cur.fetchall()
            cur.execute("SELECT id, edicao_id, id_ioerj, ementa FROM atos ORDER BY id")
            atos = cur.fetchall()
            cur.execute("SELECT ato_id, texto FROM ato_corpo ORDER BY ato_id")
            corpos = cur.fetchall()
        return edicoes, atos, corpos

    def test_ordem_trocada_das_duas_partes_i_de_15_01_2024_aborta_antes_de_qualquer_escrita(self):
        with tempfile.TemporaryDirectory() as tmp:
            self._semear_padrao(tmp)
            antes = self._snapshot()
            dados, caminhos = self._escrever(Path(tmp) / "trocada", [
                {"seq": 1, "guid": GUID_B, "ioerj": "9000002", "texto": "corpo fictício B fora de ordem"},
                {"seq": 2, "guid": GUID_A, "ioerj": "9000001", "texto": "corpo fictício A fora de ordem"},
            ])
            r = self._cli(caminhos, dados, True)
            self.assertEqual(r.returncode, 1, r.stdout + r.stderr)
            self.assertIn("GUID", r.stderr)
            self.assertIn("sequência", r.stderr)
            self.assertEqual(self._snapshot(), antes)
            self.assertEqual(self._guias(), {1: GUID_A, 2: GUID_B})
            self.assertEqual(
                self._corpos_por_sequencia(),
                [(1, "corpo fictício A original"), (2, "corpo fictício B original")],
            )

    def test_lote_com_guids_e_sequencias_coerentes_atualiza_sem_trocar_o_guid_existente(self):
        with tempfile.TemporaryDirectory() as tmp:
            self._semear_padrao(tmp)
            dados, caminhos = self._escrever(Path(tmp) / "reprocessado", [
                {"seq": 1, "guid": GUID_A, "ioerj": "9000001", "texto": "corpo fictício A revisado"},
                {"seq": 2, "guid": GUID_B, "ioerj": "9000002", "texto": "corpo fictício B revisado"},
            ])
            r = self._cli(caminhos, dados, True)
            self.assertEqual(r.returncode, 0, r.stdout + r.stderr)
            self.assertEqual(r.stdout.count("1 atualizado(s)"), 2, r.stdout)
            self.assertEqual(self._guias(), {1: GUID_A, 2: GUID_B})
            self.assertEqual(
                self._corpos_por_sequencia(),
                [(1, "corpo fictício A revisado"), (2, "corpo fictício B revisado")],
            )

    def test_colisao_de_guid_com_outra_edicao_aborta_antes_de_escrever_o_restante_do_lote(self):
        with tempfile.TemporaryDirectory() as tmp:
            self._semear_padrao(tmp)
            antes = self._snapshot()
            dados, caminhos = self._escrever(Path(tmp) / "colisao", [
                {"dia": "2024-01-17", "seq": 1, "guid": GUID_C, "ioerj": "9000003",
                 "texto": "edição nova fictícia que não pode entrar"},
                {"dia": "2024-01-16", "seq": 1, "guid": GUID_A, "ioerj": "9000001",
                 "texto": "corpo fictício A em outra data"},
            ])
            r = self._cli(caminhos, dados, True)
            self.assertEqual(r.returncode, 1, r.stdout + r.stderr)
            self.assertIn("colisão de GUID", r.stderr)
            self.assertEqual(self._snapshot(), antes)
            with self.c.cursor() as cur:
                cur.execute("SELECT COUNT(*) FROM edicoes WHERE data_pub IN ('2024-01-16','2024-01-17')")
                self.assertEqual(cur.fetchone()[0], 0)

    def test_sequencia_nova_entra_quando_todos_os_pares_existentes_coincidem(self):
        with tempfile.TemporaryDirectory() as tmp:
            self._semear_padrao(tmp)
            dados, caminhos = self._escrever(Path(tmp) / "terceira", [
                {"seq": 1, "guid": GUID_A, "ioerj": "9000001", "texto": "corpo fictício A original"},
                {"seq": 2, "guid": GUID_B, "ioerj": "9000002", "texto": "corpo fictício B original"},
                {"seq": 3, "guid": GUID_C, "ioerj": "9000003", "texto": "corpo fictício C novo"},
            ])
            r = self._cli(caminhos, dados, True)
            self.assertEqual(r.returncode, 0, r.stdout + r.stderr)
            self.assertEqual(self._guias(), {1: GUID_A, 2: GUID_B, 3: GUID_C})
            self.assertIn((3, "corpo fictício C novo"), self._corpos_por_sequencia())

    def test_falha_no_segundo_arquivo_reverte_o_primeiro_e_retry_nao_duplica(self):
        with tempfile.TemporaryDirectory() as tmp:
            self._semear_padrao(tmp)
            antes = self._snapshot()
            dados, caminhos = self._escrever(Path(tmp) / "retry", [
                {"seq": 1, "guid": GUID_A, "ioerj": "9000001", "texto": "corpo fictício A revisado"},
                {"seq": 2, "guid": GUID_B, "ioerj": "9000002", "texto": "corpo fictício B revisado"},
            ])
            gatilho = (
                "CREATE TRIGGER falha_no_segundo BEFORE UPDATE ON atos FOR EACH ROW "
                "BEGIN IF NEW.id_ioerj = '9000002' THEN "
                "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'falha injetada no segundo arquivo'; "
                "END IF; END"
            )
            with self.c.cursor() as cur:
                cur.execute("DROP TRIGGER IF EXISTS falha_no_segundo")
                cur.execute(gatilho)
            try:
                r = self._cli(caminhos, dados, True)
            finally:
                with self.c.cursor() as cur:
                    cur.execute("DROP TRIGGER IF EXISTS falha_no_segundo")
            self.assertEqual(r.returncode, 1, r.stdout + r.stderr)
            self.assertIn("revertida", r.stderr)
            self.assertIn("falha injetada no segundo arquivo", r.stderr)
            self.assertEqual(self._snapshot(), antes)
            self.assertEqual(self._guias(), {1: GUID_A, 2: GUID_B})
            self.assertEqual(
                self._corpos_por_sequencia(),
                [(1, "corpo fictício A original"), (2, "corpo fictício B original")],
            )

            for tentativa in (1, 2):
                with self.subTest(tentativa=tentativa):
                    r = self._cli(caminhos, dados, True)
                    self.assertEqual(r.returncode, 0, r.stdout + r.stderr)
                    self.assertEqual(r.stdout.count("1 atualizado(s)"), 2, r.stdout)
                    self.assertEqual(self._guias(), {1: GUID_A, 2: GUID_B})
                    self.assertEqual(
                        self._corpos_por_sequencia(),
                        [(1, "corpo fictício A revisado"), (2, "corpo fictício B revisado")],
                    )
                    with self.c.cursor() as cur:
                        for tabela in ("edicoes", "atos", "ato_corpo"):
                            cur.execute(f"SELECT COUNT(*) FROM {tabela}")
                            self.assertEqual(cur.fetchone()[0], 2, tabela)

    def test_ficha_sem_guid_oficial_aborta_antes_de_escrever_o_restante_do_lote(self):
        with tempfile.TemporaryDirectory() as tmp:
            self._semear_padrao(tmp)
            antes = self._snapshot()
            dados, caminhos = self._escrever(Path(tmp) / "sem-guid", [
                {"seq": 1, "guid": GUID_A, "ioerj": "9000001",
                 "texto": "corpo fictício A que não pode ser escrito"},
                {"seq": 2, "guid": "", "guid_ficha": None, "ioerj": "9000002",
                 "texto": "corpo fictício B sem GUID"},
            ])
            r = self._cli(caminhos, dados, True)
            self.assertEqual(r.returncode, 1, r.stdout + r.stderr)
            self.assertIn("GUID oficial ausente", r.stderr)
            self.assertEqual(self._snapshot(), antes)

    def test_edicao_existente_com_guid_sintetico_nao_e_adotada_nem_sobrescrita(self):
        with tempfile.TemporaryDirectory() as tmp:
            base = Path(tmp) / "legado"
            dados, caminhos = self._escrever(base, [
                {"seq": 1, "guid": GUID_A, "ioerj": "9000001", "texto": "corpo fictício legado",
                 "sem_ficha": True},
            ])
            r = self._cli(caminhos, dados, False)
            self.assertEqual(r.returncode, 0, r.stdout + r.stderr)
            with self.c.cursor() as cur:
                cur.execute("SELECT guid FROM edicoes")
                guid_legado = cur.fetchone()[0]
            self.assertTrue(guid_legado.startswith("sem-guid-"), guid_legado)
            antes = self._snapshot()
            dados, caminhos = self._escrever(Path(tmp) / "com-guid-oficial", [
                {"seq": 1, "guid": GUID_A, "ioerj": "9000001",
                 "texto": "corpo fictício que tentaria adotar o GUID"},
            ])
            r = self._cli(caminhos, dados, True)
            self.assertEqual(r.returncode, 1, r.stdout + r.stderr)
            self.assertIn("sem GUID oficial", r.stderr)
            self.assertEqual(self._snapshot(), antes)
            with self.c.cursor() as cur:
                cur.execute("SELECT guid FROM edicoes")
                self.assertEqual(cur.fetchone()[0], guid_legado)


if __name__ == "__main__":
    unittest.main()
