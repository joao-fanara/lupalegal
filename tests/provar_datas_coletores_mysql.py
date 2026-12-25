"""Prova V4 em MySQL 8.4 descartável do GitHub Actions, apenas fixtures sintéticas.

Não executar em HostGator, em banco de produção ou com configurações do site.
Requer GITHUB_ACTIONS=true e opção --ci-disposable; endereço fixo de serviço CI.
A coleta HTTP/ZIP é substituída por entradas em memória. SQL não é simulado.
"""
from datetime import date
import os
from pathlib import Path
import secrets
import sys
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))
from tools import doerj_pncp as pn, doerj_pncp_contratos as pc, doerj_siga as sg

CI_ARMED = False  # só a entrada CLI autorizada ativa a conexão

CNPJ = '21681325000157'  # fixture preexistente nos testes, sem associação a caso real


def compra(n, **kw):
    dados = dict(numeroControlePNCP=f'XYZ-COMPRA-{n}', modalidadeId=6,
                 dataPublicacaoPncp='2026-01-02T10:00:00',
                 dataAberturaProposta='2026-01-03T09:00:00')
    dados.update(kw)
    return dados


def contrato(n, **kw):
    dados = dict(numeroControlePNCP=f'XYZ-CONTRATO-{n}', dataAssinatura='2026-01-02',
                 dataPublicacaoPncp='2026-01-03T09:00:00')
    dados.update(kw)
    return dados


def sancao(fim, extracao):
    return {'CPF/CNPJ': CNPJ, 'Nome/Razão Social': 'XYZ', 'Status': 'Vigente',
            'Data Final': fim, 'data_extracao': extracao}


def siga_contrato(codigo, data_contratacao, extracao):
    return {'CPF/CNPJ': CNPJ, 'Código do Contrato': str(codigo), 'Fornecedor': 'XYZ',
            'Data Contratação': data_contratacao, 'data_extracao': extracao}


def allowed(argv, env):
    return (argv == ['--ci-disposable'] and env.get('GITHUB_ACTIONS') == 'true'
            and env.get('DOERJ_HOST') == '127.0.0.1' and env.get('DOERJ_PORT') == '3306'
            and env.get('DOERJ_USER') == 'root' and env.get('DOERJ_SENHA') == ''
            and not env.get('DOERJ_BANCO'))


class Prova(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        if not CI_ARMED or not allowed(['--ci-disposable'], os.environ):
            raise RuntimeError('Bloqueado: prova MySQL exige entrada CLI e ambiente CI autorizados.')
        import pymysql
        from pymysql.constants import CLIENT
        cls.c = pymysql.connect(host='127.0.0.1', port=3306, user='root', password='',
                                charset='utf8mb4', client_flag=CLIENT.MULTI_STATEMENTS,
                                autocommit=False, connect_timeout=5)
        cls.addClassCleanup(cls.c.close)
        cls.nome = 'doerj_v4_datas_teste_' + secrets.token_hex(8)
        with cls.c.cursor() as cur:
            cur.execute('SELECT VERSION()')
            if not cur.fetchone()[0].startswith('8.4.'):
                raise AssertionError('Serviço MySQL 8.4 exigido')
            cur.execute(f'CREATE DATABASE {cls.nome} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
            cls.addClassCleanup(cls.limpar)
            cur.execute(f'USE {cls.nome}')
            for m in sorted((ROOT / 'backend/db').glob('[0-9]*.sql')):
                cur.execute(m.read_text(encoding='utf-8'))
                while cur.nextset():
                    pass
            cur.execute("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'")
            cur.execute("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s AND TABLE_NAME IN ('siga_sancao','siga_contrato','siga_extracao','pncp_compra','pncp_contrato')", (cls.nome,))
            if {name: engine for name,engine in cur.fetchall()} != {
                    n:'InnoDB' for n in ('siga_sancao','siga_contrato','siga_extracao','pncp_compra','pncp_contrato')}:
                raise AssertionError('Tabelas de teste devem usar InnoDB')
            cur.execute('SELECT @@autocommit, @@SESSION.sql_mode')
            autocommit, modo = cur.fetchone()
            if autocommit or not {'STRICT_TRANS_TABLES','NO_ZERO_DATE','NO_ZERO_IN_DATE'} <= set(modo.split(',')):
                raise AssertionError('Sessão de teste precisa ser estrita e transacional')
        cls.c.commit()

    @classmethod
    def limpar(cls):
        cls.c.rollback()
        with cls.c.cursor() as cur:
            cur.execute(f'DROP DATABASE {cls.nome}')
        cls.c.commit()

    def setUp(self):
        # Métodos não dependem da ordem de execução nem de semeadura anterior.
        self.c.rollback()
        with self.c.cursor() as cur:
            for tabela in ('pncp_compra','pncp_contrato','siga_sancao',
                           'siga_contrato','siga_contrato_visto','siga_extracao'):
                cur.execute(f'DELETE FROM {tabela}')
        self.c.commit()

    def snapshot(self, tabela, chave, fonte):
        if (tabela, chave) not in {
            ('pncp_compra','numero_controle'), ('pncp_contrato','numero_controle'),
            ('siga_sancao','id'), ('siga_contrato','codigo')}:
            raise AssertionError('Snapshot somente das tabelas da prova')
        with self.c.cursor() as cur:
            cur.execute(f'SELECT * FROM {tabela} ORDER BY {chave}')
            rows = cur.fetchall()
            cur.execute('SELECT * FROM siga_extracao WHERE arquivo=%s', (fonte,))
            meta = cur.fetchone()
        return rows, meta

    def test_pncp_compra_e_contrato_retem_mes_e_preservam_metadados(self):
        for mod, fazer, tabela, fonte in (
            (pn, compra, 'pncp_compra', 'PNCP'),
            (pc, contrato, 'pncp_contrato', 'PNCP_CONTRATOS')):
            with self.subTest(fonte=fonte):
                mod.gravar(self.c, [fazer(1)], date(2026,1,5))
                antes = self.snapshot(tabela,'numero_controle',fonte)
                self.assertEqual(len(antes[0]),1)
                self.assertIsNotNone(antes[1])
                invalido = fazer(1)
                invalido['dataPublicacaoPncp'] = '2026-01-01T24:00:00'
                with self.assertRaises(pn.Falha):
                    mod.gravar(self.c,[fazer(2),invalido],date(2026,1,6))
                self.assertEqual(self.snapshot(tabela,'numero_controle',fonte),antes)
                bom = fazer(2)
                bom['dataPublicacaoPncp']='2026-02-02T09:00:00'
                with patch.object(mod,'coletar',side_effect=[[invalido],[bom]]):
                    res=mod.carregar(self.c,[(date(2026,1,1),date(2026,1,31)),
                                            (date(2026,2,1),date(2026,2,28))],dormir=lambda _:None)
                self.assertEqual(list(res['falhas']),['2026-01'])
                self.assertEqual(res['gravadas'],{'2026-02':1})
                depois=self.snapshot(tabela,'numero_controle',fonte)
                self.assertEqual(len(depois[0]),2)
                self.assertIn(antes[0][0],depois[0])
                self.assertEqual(depois[1][2],2)

    def carregar_siga(self, dados):
        with patch.object(sg,'abrir',side_effect=lambda path,chave:dados[chave]):
            return sg.carregar(self.c,{k:Path(f'{k}.zip') for k in dados})

    def test_siga_retem_sancao_invalida_mas_atualiza_contrato(self):
        self.carregar_siga({'SANCOES':[sancao('30/04/2026','24/12/2026')]})
        antes=self.snapshot('siga_sancao','id','SANCOES')
        self.assertEqual(len(antes[0]),1)
        self.assertIsNotNone(antes[1])
        r=self.carregar_siga({'SANCOES':[sancao('31/04/2026','25/12/2026')],
                              'CONTRATOS':[siga_contrato(1,'30/04/2026','25/12/2026')]})
        self.assertNotIn('sancoes',r)
        self.assertEqual(r['contratos'],1)
        self.assertEqual(self.snapshot('siga_sancao','id','SANCOES'),antes)
        self.assertEqual(len(self.snapshot('siga_contrato','codigo','CONTRATOS')[0]),1)
        self.assertEqual(self.carregar_siga({'SANCOES':[sancao('','25/12/2026')]})['sancoes'],1)
        with self.c.cursor() as cur:
            cur.execute('SELECT fim FROM siga_sancao')
            self.assertEqual(cur.fetchall(),((None,),))

    def test_siga_sql_falha_depois_delete_reverte_real(self):
        import pymysql
        self.carregar_siga({'SANCOES':[sancao('30/04/2026','24/12/2026')]})
        antes=self.snapshot('siga_sancao','id','SANCOES')
        self.c.commit()
        with self.c.cursor() as cur:
            cur.execute("CREATE TRIGGER v4_falha_sintetica BEFORE INSERT ON siga_sancao FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture V4 rollback'")
        try:
            with self.assertRaises(pymysql.MySQLError) as falha:
                self.carregar_siga({'SANCOES':[sancao('30/04/2027','25/12/2026')]})
            self.assertEqual(falha.exception.args, (1644, 'fixture V4 rollback'))
            self.assertEqual(self.snapshot('siga_sancao','id','SANCOES'),antes)
        finally:
            self.c.rollback()
            with self.c.cursor() as cur:
                cur.execute('DROP TRIGGER v4_falha_sintetica')
            self.c.commit()


    def test_pncp_sql_falha_apos_replace_reverte_real(self):
        # O trigger da marca de extração só é alcançado após os REPLACE das
        # linhas. Exigir o SIGNAL exato impede que erro anterior passe o teste.
        import pymysql
        for mod, fazer, tabela, fonte in (
            (pn, compra, 'pncp_compra', 'PNCP'),
            (pc, contrato, 'pncp_contrato', 'PNCP_CONTRATOS')):
            with self.subTest(fonte=fonte):
                mod.gravar(self.c,[fazer(1)],date(2026,1,5))
                if mod is pn:
                    with self.c.cursor() as cur:
                        cur.execute("UPDATE pncp_compra SET natureza_itens='S', natureza_coletada='2026-01-05 10:00:00' "
                                    "WHERE numero_controle=%s", (fazer(1)['numeroControlePNCP'],))
                    self.c.commit()
                antes=self.snapshot(tabela,'numero_controle',fonte)
                self.c.commit()
                with self.c.cursor() as cur:
                    cur.execute("CREATE TRIGGER v4_falha_pncp BEFORE INSERT ON siga_extracao "
                                "FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture V4 meta rollback'")
                try:
                    with self.assertRaises(pymysql.MySQLError) as falha:
                        mod.gravar(self.c,[fazer(1,dataPublicacaoPncp='2026-01-04T09:00:00'),fazer(2)],date(2026,1,6))
                    self.assertEqual(falha.exception.args,(1644,'fixture V4 meta rollback'))
                    self.assertEqual(self.snapshot(tabela,'numero_controle',fonte),antes)
                finally:
                    self.c.rollback()
                    with self.c.cursor() as cur:
                        cur.execute('DROP TRIGGER v4_falha_pncp')
                    self.c.commit()


if __name__ == '__main__':
    if not allowed(sys.argv[1:],os.environ):
        sys.exit('Bloqueado: executar apenas no serviço CI MySQL descartável autorizado.')
    CI_ARMED = True
    unittest.main(argv=[sys.argv[0]],verbosity=2)
