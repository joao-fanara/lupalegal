"""Responsabilização de PJ (Diário): CNPJ com DV, fase e troca das linhas (esta, num MySQL descartável)."""
import os
from pathlib import Path
from unittest import TestCase, skipUnless

from banco_teste import criar as criar_banco_teste
import tools.doerj_responsabilizacao as rp

RAIZ = Path(__file__).resolve().parents[1]
CNPJ_A, CNPJ_B = '29.962.016/0001-67', '59.944.983/0001-67'          # dígitos verificadores válidos


class DiarioTest(TestCase):
    def test_fase_arquivamento_ganha_das_outras(self):
        self.assertEqual(rp.fase_ato('Determina a instauração de processo administrativo de responsabilização'), 'instauracao')
        self.assertEqual(rp.fase_ato('Julgamento do processo administrativo de responsabilização: aplica multa'), 'julgamento')
        self.assertEqual(rp.fase_ato('Determina o ARQUIVAMENTO do processo instaurado contra a empresa'), 'arquivamento')
        self.assertEqual(rp.fase_ato('Absolve a empresa e aplica a penalidade de advertência'), 'arquivamento')
        self.assertEqual(rp.fase_ato('Extrato de qualquer coisa'), 'indefinida')

    def test_cnpj_com_digito_verificador_e_nome_so_de_empresa(self):
        texto = (f'Fica instaurado processo administrativo de responsabilização contra CONSTRUTORA ALFA DE OBRAS LTDA, inscrita no CNPJ sob o nº {CNPJ_A}, '
                 f'e contra JOSE DA SILVA, CNPJ {CNPJ_B}; também 12.345.678/0001-00 (DV errado) e 29962016000167 (repetido).')
        t, c = rp.linhas_doerj([('2026-01-02-x-1', '2026-01-02', texto)])
        self.assertEqual([(x[2], x[3]) for x in t], [('29962016', 'CONSTRUTORA ALFA DE OBRAS LTDA'), ('59944983', '')])   # pessoa física: sem nome
        self.assertEqual(t[0][:2] + t[0][6:], ('doerj', '2026-01-02-x-1', '2026-01-02', 'instauracao', '2026-01-02', '2026-01-02-x-1', 'cnpj'))
        self.assertEqual(c, {'atos': 1, 'sem_cnpj': 0, 'muitos_cnpjs': 0, 'cnpjs': 2})

    def test_ato_sem_cnpj_nao_grava_raiz_e_e_contado(self):
        t, c = rp.linhas_doerj([('a', '2026-01-02', 'Instaura processo administrativo de responsabilização contra a empresa Fulana.'), ('b', '2026-01-03', None)])
        self.assertEqual((t, c['atos'], c['sem_cnpj']), ([], 2, 2))

    def test_arquivamento_e_gravado_com_a_fase_e_sem_data_de_instauracao(self):
        t, _ = rp.linhas_doerj([('a', '2026-03-01', f'Arquiva o processo administrativo de responsabilização da empresa FOO LTDA, CNPJ {CNPJ_A}.')])
        self.assertEqual((t[0][7], t[0][6], t[0][8]), ('arquivamento', None, '2026-03-01'))


def _conectar():
    import pymysql
    return pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')), user=os.getenv('DOERJ_USER', 'root'),
                           password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4', connect_timeout=3)


def _mysql_disponivel() -> bool:
    try:
        _conectar().close()
        return True
    except Exception:
        return False


@skipUnless(_mysql_disponivel(), 'sem MySQL local (porta 3307) para a prova da troca atômica')
class TrocaAtomicaTest(TestCase):
    """Banco descartável doerj_resp_teste, com a migração 062 de verdade."""
    BANCO = 'doerj_resp_teste'

    def setUp(self):
        self.c = _conectar()
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, self.BANCO)
            cur.execute(f'USE {self.banco}')
            cur.execute('CREATE TABLE atos (id VARCHAR(191) PRIMARY KEY, data_pub DATE NOT NULL)')
            cur.execute('CREATE TABLE ato_corpo (ato_id VARCHAR(191) PRIMARY KEY, texto MEDIUMTEXT, FULLTEXT KEY ft_texto (texto)) ENGINE=InnoDB')
            cur.execute((RAIZ / 'backend/db/062-responsabilizacao-pj.sql').read_text(encoding='utf-8'))
        self.c.commit()

    def tearDown(self):
        with self.c.cursor() as cur:
            cur.execute(f'DROP DATABASE IF EXISTS {self.banco}')
        self.c.close()

    def um(self, sql):
        with self.c.cursor() as cur:
            cur.execute(sql)
            return cur.fetchall()

    def test_doerj_acha_o_ato_pela_frase_com_acento_e_troca_as_linhas_do_diario(self):
        with self.c.cursor() as cur:
            cur.execute("INSERT INTO atos VALUES ('x-1','2026-02-01'),('x-2','2026-02-02'),('x-3','2026-02-03')")
            cur.executemany('INSERT INTO ato_corpo VALUES (%s,%s)', [
                ('x-1', f'Instaura processo administrativo de responsabilização contra ALFA ENGENHARIA LTDA, CNPJ {CNPJ_A}.'),
                ('x-2', 'Instaura processo administrativo de responsabilizacao contra empresa sem CNPJ no texto.'),
                ('x-3', f'Portaria qualquer sobre outra coisa, CNPJ {CNPJ_B}.')])
            cur.execute("INSERT INTO responsabilizacao_pj (fonte,processo,raiz,nome_empresa,casamento) VALUES ('doerj','velho','11111111','X','cnpj')")
        self.c.commit()
        c = rp.carregar_doerj(self.c)
        self.assertEqual((c['atos'], c['sem_cnpj'], c['linhas']), (2, 1, 1))
        self.assertEqual(self.um("SELECT fonte, processo, raiz, fase, data_fase, ato_id, casamento FROM responsabilizacao_pj ORDER BY id"),
                         (('doerj', 'x-1', '29962016', 'instauracao', __import__('datetime').date(2026, 2, 1), 'x-1', 'cnpj'),))
