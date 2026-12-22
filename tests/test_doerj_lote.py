"""Reversão de um lote: desfaz só a recarga e preserva o que alguém gravou depois. Dados fictícios."""
import os
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

import pymysql

RAIZ = Path(__file__).resolve().parents[1]
sys.path[:0] = [str(RAIZ / "tools"), str(RAIZ / "tests")]
import banco_teste  # noqa: E402
import doerj_lote  # noqa: E402

CONEXAO = dict(host=os.getenv("DOERJ_HOST", "127.0.0.1"), port=int(os.getenv("DOERJ_PORT", "3307")),
               user=os.getenv("DOERJ_USER", "root"), password=os.getenv("DOERJ_SENHA", ""), charset="utf8mb4")


def _mysql():
    try:
        pymysql.connect(**CONEXAO).close()
        return True
    except Exception:
        return False


@unittest.skipUnless(_mysql(), "sem MySQL local para a prova do lote")
class LoteTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = pymysql.connect(**CONEXAO, autocommit=True, client_flag=pymysql.constants.CLIENT.MULTI_STATEMENTS)
        cls.cur = cls.c.cursor()
        cls.banco = banco_teste.criar(cls.cur, "doerj_lote")
        cls.cur.execute(f"USE {cls.banco}")
        for m in sorted((RAIZ / "backend/db").glob("[0-9]*.sql")):
            cls.cur.execute(m.read_text(encoding="utf-8"))
            while cls.cur.nextset():
                pass

    def q(self, sql, *args):
        self.cur.execute(sql, args)
        return self.cur.fetchall()

    def ato(self, ident, edicao, texto, dia="2016-02-11"):
        self.q("INSERT INTO atos (id, edicao_id, id_ioerj, data_pub, ementa) VALUES (%s,%s,%s,%s,%s)",
               ident, edicao, ident[-7:], dia, texto)
        self.q("INSERT INTO ato_corpo (ato_id, texto) VALUES (%s,%s)", ident, texto)
        self.q("INSERT INTO ato_natureza (ato_id, natureza) VALUES (%s,'despachos')", ident)

    def rodar(self, acao, *mais, codigo=0):
        r = subprocess.run([sys.executable, str(RAIZ / "tools/doerj_lote.py"), acao, "--desde", "2016-02-01", "--ate",
                            "2016-02-29", "--pasta", self.pasta, *mais], capture_output=True, text=True, encoding="utf-8",
                           env={**os.environ, "DOERJ_HOST": CONEXAO["host"], "DOERJ_PORT": str(CONEXAO["port"]),
                                "DOERJ_USER": CONEXAO["user"], "DOERJ_SENHA": CONEXAO["password"],
                                "DOERJ_BANCO": self.banco, "PYTHONUTF8": "1", "PYTHONIOENCODING": "utf-8"})
        self.assertEqual(r.returncode, codigo, r.stdout + r.stderr)
        return r.stdout

    def foto(self):
        self.c.rollback()
        f = doerj_lote.fotografar(self.cur, "2016-01-01", "2016-12-31")
        return {t: sorted(map(doerj_lote._impressao, rs)) for t, rs in f.items()}

    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.pasta = tmp.name
        self.q("DELETE FROM atos")
        self.q("DELETE FROM edicoes")
        self.q("INSERT INTO edicoes (id,data_pub,caderno,caderno_slug,sequencia,guid,url_pdf) VALUES"
               " (1,'2016-02-11','P','p',1,'g1','u')")
        for n in range(1, 5):
            self.ato(f"ato-100000{n}", 1, f"texto velho {n}")
        self.ato("ato-2000001", 1, "fora da janela", "2016-05-02")

    def recarregar(self):
        """O que a recarga faz: melhora três atos, refaz a classificação e cria uma edição com um ato."""
        for n in (1, 2, 3):
            self.q("REPLACE INTO ato_corpo (ato_id,texto) VALUES (%s,%s)", f"ato-100000{n}", f"texto novo {n}")
            self.q("DELETE FROM ato_natureza WHERE ato_id=%s", f"ato-100000{n}")
            self.q("INSERT INTO ato_natureza (ato_id,natureza) VALUES (%s,'pessoal')", f"ato-100000{n}")
        self.q("UPDATE edicoes SET paginas=9 WHERE id=1")
        self.q("INSERT INTO edicoes (id,data_pub,caderno,caderno_slug,sequencia,guid,url_pdf) VALUES"
               " (2,'2016-02-11','P','p',2,'g2','u')")
        self.ato("ato-1000009", 2, "ato novo")

    def test_devolve_tudo_e_repetir_nao_muda_nada(self):
        antes = self.foto()
        self.rodar("guardar")
        self.recarregar()
        depois = self.foto()
        self.assertIn("preservada", self.rodar("guardar"))
        self.rodar("reverter", codigo=1)
        self.rodar("fechar")
        self.assertIn("ensaio", self.rodar("reverter"))
        self.assertEqual(self.foto(), depois)
        self.rodar("reverter", "--aplicar")
        self.assertEqual(self.foto(), antes)
        self.rodar("reverter", "--aplicar")
        self.assertEqual(self.foto(), antes)

    def test_preserva_o_que_foi_gravado_depois(self):
        self.rodar("guardar")
        self.recarregar()
        self.rodar("fechar")
        self.q("UPDATE atos SET ementa='corrigida à mão' WHERE id='ato-1000001'")
        self.q("INSERT INTO ato_natureza (ato_id,natureza,origem) VALUES ('ato-1000009','compras','conferido')")
        self.ato("ato-1000010", 2, "o cron trouxe depois")
        self.q("UPDATE ato_corpo SET texto='outra janela mudou' WHERE ato_id='ato-2000001'")
        saida = self.rodar("reverter", "--aplicar")
        self.assertIn("atos PRESERVADOS por gravação posterior: 2", saida)
        self.assertIn("edições novas PRESERVADAS: 1", saida)
        textos = dict(self.q("SELECT ato_id,texto FROM ato_corpo"))
        self.assertEqual(textos, {
            "ato-1000001": "texto novo 1", "ato-1000002": "texto velho 2", "ato-1000003": "texto velho 3",
            "ato-1000004": "texto velho 4", "ato-1000009": "ato novo", "ato-1000010": "o cron trouxe depois",
            "ato-2000001": "outra janela mudou"})

    def test_conferido_durante_o_lote_tambem_e_preservado(self):
        self.rodar("guardar")
        self.recarregar()
        self.q("UPDATE atos SET status_origem='conferido' WHERE id='ato-1000002'")
        self.rodar("fechar")
        self.assertIn("PRESERVADOS por gravação posterior: 1", self.rodar("reverter", "--aplicar"))
        self.assertEqual(self.q("SELECT texto FROM ato_corpo WHERE ato_id='ato-1000002'")[0][0], "texto novo 2")

    def test_erro_no_meio_devolve_a_transacao_inteira(self):
        self.rodar("guardar")
        self.recarregar()
        self.rodar("fechar")
        depois = self.foto()
        self.q("CREATE TRIGGER barra BEFORE DELETE ON edicoes FOR EACH ROW SIGNAL SQLSTATE '45000'")
        self.addCleanup(self.q, "DROP TRIGGER IF EXISTS barra")
        self.rodar("reverter", "--aplicar", codigo=1)
        self.assertEqual(self.foto(), depois)

    def test_lista_de_filhas_cobre_o_esquema(self):
        cascata = {t for t, in self.q(
            "SELECT table_name FROM information_schema.referential_constraints WHERE constraint_schema=DATABASE()"
            " AND referenced_table_name='atos' AND delete_rule='CASCADE'")}
        self.assertEqual(cascata, set(doerj_lote.FILHAS + doerj_lote.REFEITAS))
        self.assertEqual(sorted(doerj_lote._dependentes_de_fora(self.cur)),
                         [("credito_anexo", "ato_id"), ("credito_linha", "ato_id")])


if __name__ == "__main__":
    unittest.main()
