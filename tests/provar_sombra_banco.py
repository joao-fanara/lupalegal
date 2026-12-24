"""Prova, em MySQL descartável com o esquema inteiro, que o modo sombra não muda tabela nenhuma, nem com a credencial no ambiente."""
import os
import sys
import unittest

import pymysql
from banco_teste import criar
from pymysql.constants import CLIENT
from test_sombra import E, EXIGE, RAIZ, Base, cita


class BancoTest(Base):
    def test_banco_operacional_intacto(self):
        ligacao = {'host': os.getenv('DOERJ_HOST', '127.0.0.1'), 'port': int(os.getenv('DOERJ_PORT', '3307')), 'user': os.getenv('DOERJ_USER', 'root'),
                   'password': os.getenv('DOERJ_SENHA', '')}
        c = pymysql.connect(**ligacao, charset='utf8mb4', client_flag=CLIENT.MULTI_STATEMENTS, autocommit=True)
        self.addCleanup(c.close)
        cur = c.cursor()
        banco = criar(cur, 'doerj_sombra_teste')
        cur.execute(f'USE {banco}')
        for migracao in sorted((RAIZ / 'backend/db').glob('[0-9]*.sql')):
            cur.execute(migracao.read_text(encoding='utf-8'))
            while cur.nextset():
                pass
        cur.execute("INSERT INTO atos (id, ano, data_pub, entidade_sistema, ementa) VALUES ('a', 2026, '2026-01-15', 'secti', 'ATO INVENTADO')")
        cur.execute("SELECT table_name FROM information_schema.tables WHERE table_schema = %s AND table_type = 'BASE TABLE' ORDER BY 1", (banco,))
        tabelas = [x[0] for x in cur.fetchall()]

        def somas():
            cur.execute('CHECKSUM TABLE ' + ', '.join(f'`{t}`' for t in tabelas))
            return cur.fetchall()
        antes = somas()
        env = {'DOERJ_BANCO': banco}
        self.manifesto(self.edital('A', EXIGE))
        self.rodar(**env)
        self.responder(familias=E(cita(EXIGE)))
        self.assertTrue(self.pr(self.rodar(**env))['candidato']['manteria_alerta'])
        self.assertEqual(antes, somas())
        print(f'{len(tabelas)} tabelas iguais antes e depois', file=sys.stderr)


if __name__ == '__main__':
    unittest.main()
