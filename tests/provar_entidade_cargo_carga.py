"""Prova a carga de tools/doerj_entidade_cargo.py no MySQL descartável doerj_entidade_cargo_carga_teste.

Aplica todas as migrações (a 034 inclusive) e grava duas matérias reais na forma,
com nomes fictícios: a lista do Governador classificada "cecierj" que decide dois
cargos da SECTI e um do CECIERJ, e uma de outro ano, fora da janela.
"""
import os
from pathlib import Path
import sys
import unittest
from datetime import date

import pymysql
from pymysql.constants import CLIENT

RAIZ = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(RAIZ / "tools"))
from doerj_entidade_cargo import processar  # noqa: E402

LISTA = (
    "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO RESOLVE: EXONERAR, FULANO ANTERIOR, a pedido, ID FUNCIONAL Nº "
    "[ID omitido], do cargo de Secretário de Estado, símbolo SE, da Secretaria de Estado de Ciência, Tecnologia e "
    "Inovação. NOMEAR FULANA NOVA, ID FUNCIONAL Nº [ID omitido], para exercer o cargo de Secretária de Estado, "
    "símbolo SE, da Secretaria de Estado de Ciência, Tecnologia e Inovação, em vaga anteriormente ocupada por FULANO "
    "ANTERIOR. NOMEAR MARIA DA SILVA para exercer o cargo em comissão de Diretor de Polo, símbolo CECIERJ IV, da "
    "Diretoria de Polos Regionais, da Fundação Centro de Ciências e Educação Superior à Distância do Estado do Rio de "
    "Janeiro - CECIERJ, da Secretaria de Estado de Ciência, Tecnologia e Inovação, anteriormente ocupado por JOANA."
)


class CargaTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.c = pymysql.connect(host=os.getenv("DOERJ_HOST", "127.0.0.1"), port=int(os.getenv("DOERJ_PORT", "3307")),
                                user=os.getenv("DOERJ_USER", "root"), password=os.getenv("DOERJ_SENHA", ""),
                                charset="utf8mb4", client_flag=CLIENT.MULTI_STATEMENTS)
        with cls.c.cursor() as cur:
            cur.execute("DROP DATABASE IF EXISTS doerj_entidade_cargo_carga_teste")
            cur.execute("CREATE DATABASE doerj_entidade_cargo_carga_teste CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")
            cur.execute("USE doerj_entidade_cargo_carga_teste")
            for migracao in sorted((RAIZ / "backend/db").glob("[0-9]*.sql")):
                cur.execute(migracao.read_text(encoding="utf-8"))
                while cur.nextset():
                    pass
            for id_, pub, entidade, texto in [("lista", "2026-03-20", "cecierj", LISTA),
                                              ("antiga", "2019-04-11", "cecierj", LISTA)]:
                cur.execute("INSERT INTO atos (id, ano, data_pub, entidade_sistema) VALUES (%s, %s, %s, %s)",
                            (id_, int(pub[:4]), pub, entidade))
                cur.execute("INSERT INTO ato_corpo (ato_id, texto) VALUES (%s, %s)", (id_, texto))
        cls.c.commit()

    @classmethod
    def tearDownClass(cls):
        with cls.c.cursor() as cur:
            cur.execute("DROP DATABASE IF EXISTS doerj_entidade_cargo_carga_teste")
        cls.c.close()

    def linhas(self):
        with self.c.cursor() as cur:
            cur.execute("SELECT ato_id, entidade, decisoes FROM ato_entidade_cargo ORDER BY ato_id, entidade")
            return cur.fetchall()

    def test_carga_da_janela_grava_e_e_idempotente(self):
        diagnostico = processar(self.c, date(2026, 1, 1), date(2026, 12, 31), escrever=False)
        self.assertEqual(self.linhas(), (), "o diagnóstico não escreve")
        self.assertEqual(diagnostico.get("secti"), 1)
        for _ in range(2):  # a segunda carga não duplica
            processar(self.c, date(2026, 1, 1), date(2026, 12, 31), escrever=True)
        self.assertEqual(self.linhas(), (("lista", "cecierj", 1), ("lista", "secti", 2)))

    def test_materia_fora_da_janela_fica_como_estava(self):
        processar(self.c, date(2019, 1, 1), date(2019, 12, 31), escrever=True)
        processar(self.c, date(2026, 1, 1), date(2026, 12, 31), escrever=True)
        ids = {linha[0] for linha in self.linhas()}
        self.assertEqual(ids, {"antiga", "lista"}, "carregar 2026 não apaga o que veio de 2019")


if __name__ == "__main__":
    unittest.main()
