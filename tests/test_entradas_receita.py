"""Provas dos pontos de entrada em MySQL descartável, com dados fictícios."""
import base64
import csv
import io
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
from unittest import TestCase, skipUnless

from banco_teste import criar
from test_beneficios_fiscais import _befis, _conectar, _mysql_disponivel
from tools.receita_linha_tempo import CAMPOS


RAIZ = Path(__file__).resolve().parents[1]


@skipUnless(_mysql_disponivel(), "MySQL de teste indisponível")
class EntradasReceitaTest(TestCase):
    def setUp(self):
        self.c = _conectar(multi=True)
        self.addCleanup(self.c.close)
        with self.c.cursor() as cur:
            self.banco = criar(cur, "doerj_receita_cli_teste")
            cur.execute(f"USE {self.banco}")
        self.env = {
            **os.environ,
            "DOERJ_HOST": self.c.host,
            "DOERJ_PORT": str(self.c.port),
            "DOERJ_USER": os.getenv("DOERJ_USER", "root"),
            "DOERJ_SENHA": os.getenv("DOERJ_SENHA", ""),
            "DOERJ_BANCO": self.banco,
        }

    def aplicar_sql(self, sql):
        with self.c.cursor() as cur:
            cur.execute(sql)
            while cur.nextset():
                pass
        self.c.commit()

    def foto(self, sql):
        with self.c.cursor() as cur:
            cur.execute(sql)
            dados = cur.fetchall()
        self.c.rollback()
        return dados

    def test_linha_do_tempo_cli_preserva_edicoes_idempotencia_e_rollback(self):
        migracao = next((RAIZ / "backend/db").glob("050-*.sql"))
        self.aplicar_sql(migracao.read_text(encoding="utf-8"))

        def carregar(edicoes):
            csv_in = io.StringIO(newline="")
            w = csv.DictWriter(csv_in, fieldnames=CAMPOS, delimiter=";")
            w.writeheader()
            for raiz, edicao in edicoes:
                w.writerow({"raiz": raiz, "edicao": edicao, "tipo": "socio_entrada",
                            "pessoa": "PESSOA FICTÍCIA", "cpf_mascarado": "***123456**"})
            return subprocess.run([sys.executable, str(RAIZ / "tools/doerj_linha_tempo.py"), "-"],
                                  input=csv_in.getvalue().encode(), capture_output=True, env=self.env, timeout=25)

        consulta = "SELECT raiz,edicao,cpf_mascarado FROM empresa_evento ORDER BY raiz,edicao"
        amostra = [("11111111", "2026-11"), ("22222222", "2026-12")]
        for _ in range(2):
            r = carregar(amostra)
            self.assertEqual(r.returncode, 0, r.stderr.decode(errors="replace"))
            self.assertEqual(self.foto(consulta), (("11111111", "2026-11", "***123456**"),
                                                   ("22222222", "2026-12", "***123456**")))
        self.aplicar_sql("CREATE TRIGGER impedir_evento BEFORE INSERT ON empresa_evento FOR EACH ROW "
                         "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='falha ficticia apos o DELETE'")
        antes = self.foto(consulta)
        r = carregar([("33333333", "2026-12")])
        self.assertNotEqual(r.returncode, 0)
        self.assertIn(b"falha ficticia apos o DELETE", r.stderr)
        self.assertEqual(self.foto(consulta), antes)

    @skipUnless(os.name == "posix" and shutil.which("php") and shutil.which("flock"), "requer Bash, PHP CLI e flock")
    def test_beneficios_cli_com_php_cgi_no_path_idempotencia_e_rollback(self):
        self.aplicar_sql((RAIZ / "backend/db/064-beneficios-fiscais.sql").read_text(encoding="utf-8"))
        temporario = tempfile.TemporaryDirectory()
        self.addCleanup(temporario.cleanup)
        destino = Path(temporario.name)
        portal = destino / "portal"
        shutil.copytree(RAIZ / "tools", portal / "tools")
        (portal / "config").mkdir()
        config = {"banco": {"host": self.env["DOERJ_HOST"], "porta": self.env["DOERJ_PORT"],
                            "usuario": self.env["DOERJ_USER"], "senha": self.env["DOERJ_SENHA"], "nome": self.banco}}
        # O leitor da configuração exige senha não vazia. Use um usuário preso ao banco descartável.
        usuario = self.banco
        senha = "prova-descartavel"
        with self.c.cursor() as cur:
            cur.execute("CREATE USER %s@'%%' IDENTIFIED BY %s", (usuario, senha))
            cur.execute(f"GRANT SELECT, UPDATE, INSERT ON {self.banco}.* TO %s@'%%'", (usuario,))
        self.addCleanup(self.apagar_usuario, usuario)
        config["banco"].update(usuario=usuario, senha=senha)
        serial = base64.b64encode(json.dumps(config).encode()).decode()
        (portal / "config/config.php").write_text(f'<?php return json_decode(base64_decode("{serial}"), true);', encoding="utf-8")
        python = destino / "doerj-var/venv/bin/python"
        python.parent.mkdir(parents=True)
        python.symlink_to(sys.executable)
        cgi = destino / "cgi"
        cgi.mkdir()
        (cgi / "php").write_text("#!/bin/sh\necho PHP-CGI incorreto >&2\nexit 73\n", encoding="utf-8")
        (cgi / "php").chmod(0o755)
        php_cli = Path(shutil.which("php")).parent
        env = {**os.environ, "HOME": str(destino), "PATH": str(cgi) + os.pathsep + os.environ["PATH"],
               "DOERJ_PHP_DIR": str(php_cli)}

        def carregar(registros, *opcoes):
            cmd = ["bash", str(portal / "tools/beneficios_semanal.sh"), "--fonte", "sefaz", "--arquivo", "-", *opcoes]
            return subprocess.run(cmd, input=json.dumps(registros).encode(), env=env, capture_output=True, timeout=25)

        consulta = "SELECT chave,cnpj,presente FROM beneficio_fiscal ORDER BY chave"
        a = _befis("EMPRESA FICTÍCIA A", "11111111000100", "SEI-1/2026")
        b = _befis("EMPRESA FICTÍCIA B", "22222222000100", "SEI-2/2026")
        r = carregar([a])
        self.assertEqual(r.returncode, 0, r.stderr.decode(errors="replace"))
        antes = self.foto(consulta)
        self.assertEqual(len(antes), 1)
        self.assertEqual(carregar([a, a]).returncode, 0)
        self.assertEqual(carregar([a, b], "--verificar").returncode, 0)
        self.assertEqual(self.foto(consulta), antes)
        self.assertNotEqual(carregar([]).returncode, 0)
        self.aplicar_sql("CREATE TRIGGER impedir_beneficio BEFORE INSERT ON beneficio_fiscal FOR EACH ROW "
                         "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='falha ficticia apos o UPDATE'")
        r = carregar([a, b])
        self.assertNotEqual(r.returncode, 0)
        self.assertIn(b"falha ficticia apos o UPDATE", r.stderr)
        self.assertEqual(self.foto(consulta), antes)

    def apagar_usuario(self, usuario):
        with self.c.cursor() as cur:
            cur.execute("DROP USER IF EXISTS %s@'%%'", (usuario,))
