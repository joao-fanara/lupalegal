"""Prova o `--ate` de relações e contratações no MySQL descartável doerj_recarga_janela_teste.

A recarga histórica roda um mês por vez, porque "desde janeiro" lê dez meses de atos e passa dos 120 s de CPU da
hospedagem. Cada janela só pode mexer nos atos que ela cobre: se apagasse ou regravasse os do mês seguinte, a
recarga desfazia o que ainda ia fazer.
"""
import os
from datetime import date
from pathlib import Path
import sys
import unittest

import pymysql
from pymysql.constants import CLIENT

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ / "tools"))
os.environ.setdefault("DOERJ_BANCO", "doerj_recarga_janela_teste")
import doerj_contratacoes  # noqa: E402
import doerj_relacoes  # noqa: E402

EMENTA = "ALTERA O DECRETO Nº 43.427, DE 15 DE JANEIRO DE 2012"
CONTRATO = "INSTRUMENTO: Contrato nº 1/2026. PARTES: A e B. OBJETO: papel. VIGÊNCIA: 12 meses. DATA DA ASSINATURA: 01/02/2026."


class JanelaTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.base = os.environ["DOERJ_BANCO"]
        cls.c = pymysql.connect(host=os.getenv("DOERJ_HOST", "127.0.0.1"), port=int(os.getenv("DOERJ_PORT", "3307")),
                                user=os.getenv("DOERJ_USER", "root"), password=os.getenv("DOERJ_SENHA", ""),
                                charset="utf8mb4", client_flag=CLIENT.MULTI_STATEMENTS, autocommit=True)
        with cls.c.cursor() as cur:
            cur.execute(f"DROP DATABASE IF EXISTS {cls.base}")
            cur.execute(f"CREATE DATABASE {cls.base} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")
            cur.execute(f"USE {cls.base}")
            for migracao in sorted((RAIZ / "backend/db").glob("[0-9]*.sql")):
                cur.execute(migracao.read_text(encoding="utf-8"))
                while cur.nextset():
                    pass
            for id_, pub in [("jan", "2026-01-15"), ("fev", "2026-02-10"), ("mar", "2026-03-12")]:
                cur.execute("INSERT INTO atos (id, ano, data_pub, entidade_sistema, ementa) VALUES (%s, 2026, %s, 'secti', %s)",
                            (id_, pub, EMENTA))
                cur.execute("INSERT INTO ato_corpo (ato_id, texto) VALUES (%s, %s)", (id_, CONTRATO))

    @classmethod
    def tearDownClass(cls):
        with cls.c.cursor() as cur:
            cur.execute(f"DROP DATABASE IF EXISTS {cls.base}")
        cls.c.close()

    def ligar(self):
        return pymysql.connect(host=os.getenv("DOERJ_HOST", "127.0.0.1"), port=int(os.getenv("DOERJ_PORT", "3307")),
                               user=os.getenv("DOERJ_USER", "root"), password=os.getenv("DOERJ_SENHA", ""),
                               database=self.base, charset="utf8mb4")

    def relacoes(self):
        with self.c.cursor() as cur:
            cur.execute(f"SELECT ato_id FROM {self.base}.ato_relacoes ORDER BY ato_id")
            return [linha[0] for linha in cur.fetchall()]

    def test_relacoes_so_mexe_na_janela(self):
        doerj_relacoes.ligar = self.ligar
        doerj_relacoes.processar(False, "2026-01-01", "2026-12-31")  # tudo gravado
        self.assertEqual(self.relacoes(), ["fev", "jan", "mar"])
        # Reprocessa só fevereiro: janeiro e março ficam como estavam, e fevereiro não duplica.
        doerj_relacoes.processar(False, "2026-02-01", "2026-02-28")
        self.assertEqual(self.relacoes(), ["fev", "jan", "mar"])
        # Apaga as relações e recarrega só março: só março volta.
        with self.c.cursor() as cur:
            cur.execute(f"DELETE FROM {self.base}.ato_relacoes")
        doerj_relacoes.processar(False, "2026-03-01", "2026-03-31")
        self.assertEqual(self.relacoes(), ["mar"])

    def test_contratacoes_so_mexe_na_janela(self):
        for janela, esperado in [((date(2026, 1, 1), date(2026, 3, 31)), {"jan", "fev", "mar"}),
                                 ((date(2026, 2, 1), date(2026, 2, 28)), {"jan", "fev", "mar"})]:
            c = self.ligar()
            try:
                doerj_contratacoes.processar(c, janela[0], True, janela[1])
            finally:
                c.close()
            with self.c.cursor() as cur:
                cur.execute(f"SELECT DISTINCT ato_id FROM {self.base}.contratacao_instrumento")
                self.assertEqual({linha[0] for linha in cur.fetchall()}, esperado, janela)


if __name__ == "__main__":
    unittest.main()
