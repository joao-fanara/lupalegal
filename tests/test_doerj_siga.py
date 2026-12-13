import io
import tempfile
import zipfile
from pathlib import Path
from unittest import TestCase

from tools.doerj_siga import abrir, casar, contratos, mesmo_fornecedor, obsoletos, sancoes, sem_prefixo_os

CAB = ('Código do Contrato;ID Processo;ID Licitação;Contratação;Status Contratação;Data Contratação;Unidade;IDUG;CodUG;Processo;'
       'Objeto;Tipo de Aquisição;Critério de Julgamento;Data Início Vigência;Data Fim Vigência;ID Forn;Fornecedor;CPF/CNPJ;'
       'Valor Total Contrato/Valor Estimado para Contratação (R$);Valor Total Empenhado (R$);Valor Total Liquidado (R$); Valor Total Pago (R$);'
       'Data Public DEORJ;regimejuridico;URL PNCP;DATA_ASSINATURA;EMERGENCIAL;data_extracao')


def linha(cod, proc, forn, doc, valor='1000,50'):
    return (f'{cod};;;2026000{cod};Ativo;10/01/2026;SECTI - SECRETARIA;90;400100;{proc};papel;Pregão;Menor Preço;01/02/2026;31/01/2027;'
            f'1;{forn};{doc};{valor};;;900;15/01/2026;Lei 14.133/2021;;;N;25/11/2026')


class LeituraTest(TestCase):
    def zip_de(self, pasta: Path, linhas: list[str]) -> Path:
        zp = pasta / 'CONTRATOS.zip'
        with zipfile.ZipFile(zp, 'w') as z:
            z.writestr('CONTRATOS.CSV', '\n'.join([CAB] + linhas).encode('latin-1'))
        return zp

    def test_contratos_so_com_cnpj_valido_e_sem_cpf(self):
        with tempfile.TemporaryDirectory() as d:
            import tools.doerj_siga as s
            minimo = s.ARQUIVOS['CONTRATOS']
            s.ARQUIVOS['CONTRATOS'] = (minimo[0], minimo[1], 1, minimo[3])
            try:
                ls = abrir(self.zip_de(Path(d), [linha(1, 'SEI-260001/000448/2024', 'ALFA LTDA', '29.962.016/0001-67'),
                                                 linha(2, 'SEI-1/2/2024', 'JOSE DA SILVA', '123.456.789-09'),
                                                 linha(3, 'SEI-1/2/2024', 'ERRADA LTDA', '29.962.016/0001-68')]), 'CONTRATOS')
            finally:
                s.ARQUIVOS['CONTRATOS'] = minimo
        c = contratos(ls)
        self.assertEqual([(x[0], x[3], x[5], x[7], x[12], x[13], x[14]) for x in c],
                         [(1, '2600010004482024', 'ALFA LTDA', '29962016000167', 1000.5, 900.0, '2026-01-15')])
        self.assertEqual([(x[15], x[16]) for x in c], [('Pregão', 'N')])   # tipo de aquisição e emergencial (migração 042)

    def test_regime_e_objeto(self):   # migração 043
        base = {'CPF/CNPJ': '29.962.016/0001-67', 'Código do Contrato': '7', 'Fornecedor': 'ALFA LTDA'}
        r = contratos([dict(base, **{'regimejuridico': ' Lei 14.133/2021 ', 'Objeto': '  Compra   de\n papel ' + 'x' * 400}),
                       dict(base, **{'Código do Contrato': '8'})])
        self.assertEqual([(x[17], (x[18] or '')[:16], len(x[18] or '')) for x in r], [('Lei 14.133/2021', 'Compra de papel ', 300), (None, '', 0)])
        self.assertEqual(len(r[0]), 19)   # o INSERT é posicional: 19 colunas

    def test_modalidade_emergencial_s_n_ou_vazio(self):
        base = {'CPF/CNPJ': '29.962.016/0001-67', 'Código do Contrato': '7', 'Fornecedor': 'ALFA LTDA'}
        r = contratos([dict(base, **{'Tipo de Aquisição': '  Dispensa   de Licitação ', 'EMERGENCIAL': 's'}),
                       dict(base, **{'Código do Contrato': '8', 'EMERGENCIAL': 'talvez'})])
        self.assertEqual([(x[15], x[16]) for x in r], [('Dispensa de Licitação', 'S'), (None, None)])

    def test_arquivo_que_nao_e_zip_ou_cabecalho_errado_nao_carrega(self):
        with tempfile.TemporaryDirectory() as d:
            ruim = Path(d) / 'CONTRATOS.zip'
            ruim.write_bytes(b'<html>erro</html>')
            with self.assertRaisesRegex(ValueError, 'não é zip'):
                abrir(ruim, 'CONTRATOS')
            zp = Path(d) / 'X.zip'
            with zipfile.ZipFile(zp, 'w') as z:
                z.writestr('CONTRATOS.CSV', 'a;b\n1;2'.encode('latin-1'))
            with self.assertRaisesRegex(ValueError, 'cabeçalho mudou'):
                abrir(zp, 'CONTRATOS')

    def test_sancoes_sem_cpf(self):
        ls = [{'CPF/CNPJ': '02.769.555/0001-28', 'Nome/Razão Social': 'THIENAN LTDA', 'Enquadramento Legal': 'Lei 8.666/93, art. 87, Inc. III. (Suspensão)',
               'Número do processo': 'E-14/1/2011', 'Data de Efetivação': '09/10/2012', 'Data Início': '28/08/2012', 'Data Final': '27/02/2013',
               'Motivo': 'Inexecução', 'Órgão/Entidade Apenadora': 'PGE', 'Status': 'Decorrido'},
              {'CPF/CNPJ': '123.456.789-09', 'Nome/Razão Social': 'FULANO'}]
        s = sancoes(ls)
        self.assertEqual([(x[0], x[2], x[4], x[6], x[9]) for x in s],
                         [('02769555000128', 'Lei 8.666/93, art. 87, Inc. III. (Suspensão)', '2012-10-09', '2013-02-27', 'Decorrido')])


class CasarTest(TestCase):
    def test_mesmo_fornecedor_aceita_grafia_e_recusa_concorrente(self):
        self.assertTrue(mesmo_fornecedor('LE CARD ADMINISTRADORA DE CARTÕES LTDA', 'LECARD ADMNISTRADORA DE CARTÕES LTDA'))
        self.assertTrue(mesmo_fornecedor('R8 Soluções Ltda', 'R8 SOLUÇÕES EIRELI'))
        self.assertFalse(mesmo_fornecedor('JRG DISTRIBUIDORA DE MEDICAMENTOS HOSPITALARES', 'UNIQUE DISTRIBUIDORA DE MEDICAMENTOS EIRELI'))
        self.assertFalse(mesmo_fornecedor('7Lan Comércio e Serviços Ltda', 'LPM TELEINFORMATICA LTDA - EPP'))

    def test_mesmo_fornecedor_aceita_sigla_na_frente(self):
        self.assertTrue(mesmo_fornecedor('INSTITUTO DE EXCELÊNCIA BÁSICA E AVANÇADA À SAÚDE - IEBAS',
                                         'IEBAS - INTITUTO DE EXCELÊNCIA BÁSICA E AVANÇADA A SAÚDE (MATRIZ)'))
        self.assertTrue(mesmo_fornecedor('Instituto de Excelência Básica à Saúde - IEBAS',
                                         'IEBAS - INTITUTO DE EXCELÊNCIA BÁSICA E AVANÇADA A SAÚDE (MATRIZ)'))
        # Nome cortado ou de uma palavra não casa só por estar dentro do outro.
        self.assertFalse(mesmo_fornecedor('TECNOLOGIA LTDA', 'ALFA TECNOLOGIA LTDA'))
        self.assertFalse(mesmo_fornecedor('VARGAS', 'FUNDACAO GETULIO VARGAS'))

    def test_mesmo_processo_um_fornecedor_parecido(self):
        r = casar([('r8 solucoes ltda', 'R8 Soluções Ltda', '123')],
                  {'123': [('R8 SOLUÇÕES EIRELI', '29962016000167'), ('OUTRA COISA SA', '39726824000189')]}, {})
        self.assertEqual(r, {'r8 solucoes ltda': ('29962016000167', 'R8 SOLUÇÕES EIRELI', 'mesmo processo no SIGA')})

    def test_nome_igual_quando_o_processo_nao_ajuda(self):
        r = casar([('alfa ltda', 'ALFA LTDA', None)], {}, {'alfa ltda': {'29962016000167'}})
        self.assertEqual(r['alfa ltda'][0], '29962016000167')
        self.assertEqual(casar([('alfa ltda', 'ALFA LTDA', None)], {}, {'alfa ltda': {'29962016000167', '39726824000189'}}), {})

    def test_titulo_de_organizacao_social_sai_antes_de_casar(self):
        # Caso IDEAS (08/12/2026): o Diário põe "Organização Social de Saúde" antes da razão social.
        self.assertEqual(sem_prefixo_os('organizacao social de saude instituto gnosis'), 'instituto gnosis')
        self.assertEqual(sem_prefixo_os('oss viva rio'), 'viva rio')
        self.assertEqual(sem_prefixo_os('os pioneiros ltda'), 'os pioneiros ltda')   # "OS" solto pode ser nome
        self.assertEqual(sem_prefixo_os('organizacao social'), 'organizacao social')
        nn = 'organizacao social de saude instituto gnosis'
        r = casar([(nn, 'Organização Social de Saúde Instituto Gnosis', None)], {}, {'instituto gnosis': {'10635117000100'}})
        self.assertEqual(r[nn], ('10635117000100', 'Organização Social de Saúde Instituto Gnosis', 'nome igual no SIGA, sem o título de organização social'))
        # Nome sem título casa como antes; título com dois CNPJs para o nome fica de fora.
        self.assertEqual(casar([(nn, 'x', None)], {}, {'instituto gnosis': {'10635117000100', '39726824000189'}}), {})

    def test_mesmo_nome_com_dois_cnpjs_em_processos_diferentes_fica_de_fora(self):
        r = casar([('alfa ltda', 'ALFA LTDA', '1'), ('alfa ltda', 'ALFA LTDA', '2')],
                  {'1': [('ALFA LTDA', '29962016000167')], '2': [('ALFA LTDA', '39726824000189')]}, {})
        self.assertEqual(r, {})


class CnpjDivergenteTest(TestCase):
    """Conferência de 25/11/2026: o Diário publicou CNPJ de outro titular (o próprio contratante, outra empresa)."""

    def test_casos_reais(self):
        from tools.doerj_siga import divergentes
        titulares = {'32690668': ['SECRETARIA DE ESTADO DE POLICIA MILITAR - SEPM'],
                     '33352394': ['COMPANHIA ESTADUAL DE AGUAS E ESGOTOS CEDAE'],
                     '30431915': ['VERONA SERVICOS LTDA EM RECUPERACAO JUDICIAL']}
        linhas = [(1, 'PÃES DO LÉO PRODUTOS ALIMENTÍCIOS LTDA', '32690668000102'), (2, 'CEDAE', '33352394000104'),
                  (3, 'STRELLA SERVIÇOS LTDA', '30431915000112'), (4, 'VERONA SERVIÇOS LTDA', '30431915000112'),
                  (5, 'SEM TITULAR CONHECIDO LTDA', '99999999000100')]
        self.assertEqual([d[0] for d in divergentes(linhas, titulares)], [1, 3])


    def test_mesma_marca_e_troca_de_nome_nao_erro(self):
        from tools.doerj_siga import nome_confere
        self.assertTrue(nome_confere('DBV COMÉRCIO DE MATERIAL HOSPITALAR LTDA', 'DBV COMERCIO IMPORTACAO E EXPORTACAO DO BRASIL LTDA'))
        self.assertTrue(nome_confere('NP CAPACITAÇÃO E SOLUÇÕES TECNOLÓGICAS LTDA', 'NP TECNOLOGIA E GESTAO DE DADOS LTDA'))
        self.assertTrue(nome_confere('CEDAE', 'COMPANHIA ESTADUAL DE AGUAS E ESGOTOS CEDAE'))
        self.assertFalse(nome_confere('CONSTRUTORA ALFA LTDA', 'CONSTRUTORA BETA LTDA'))
        self.assertFalse(nome_confere('HOSPINOVA DISTRIBUIDORA DE PRODUTOS HOSPITALARES LTDA', 'AVANTE BRASIL COMERCIO LTDA'))
        self.assertTrue(nome_confere('SINDICATO DAS EMPRESAS DE TRANSPORTE DE PASSAGEIROS DE BARRA MANSA E VOLTA REDONDA',
                                     'SINDICATO DAS EMP DE TRANSP DE PASS DE B MANSA E V RED'))
        self.assertTrue(nome_confere('IAGO BARBOSA DE SOUZA - ME', 'IBS FIRE SOLUCOES CONTRA INCENDIO LTDA'))
        self.assertFalse(nome_confere('MOGAMI IMPORTAÇÃO E EXPORTAÇÃO LTDA', 'HUNTER CIENTIFICA COMERCIAL E SERVICOS LTDA'))
        self.assertFalse(nome_confere('PÃES DO LÉO PRODUTOS ALIMENTÍCIOS LTDA', 'SECRETARIA DE ESTADO DE POLICIA MILITAR - SEPM'))
        self.assertFalse(nome_confere('STRELLA SERVIÇOS LTDA', 'VERONA SERVICOS LTDA EM RECUPERACAO JUDICIAL'))


class AuditoriaDe07122026Test(TestCase):
    def test_vinculo_siga_antigo_sai_quando_o_nome_fica_ambiguo(self):
        sem = [('ACME', 'Acme Ltda', '123'), ('BETA', 'Beta SA', None)]
        por_processo = {'123': [('ACME LTDA', '11222333000181')]}
        por_nome = {'BETA': {'44555666000199', '77888999000155'}}   # dois CNPJs: ambíguo
        ligados = casar(sem, por_processo, por_nome)
        self.assertEqual(set(ligados), {'ACME'})
        self.assertEqual(obsoletos(sem, ligados), {'BETA'})

    def test_falha_do_download_ainda_reconfere_o_cnpj_do_texto(self):
        import tools.doerj_siga as s
        from unittest import mock
        chamadas = []

        class Cur:
            def __enter__(self): return self
            def __exit__(self, *a): return False

        class Con:
            def cursor(self): return Cur()
            def commit(self): chamadas.append('commit')
            def rollback(self): chamadas.append('rollback')
            def close(self): chamadas.append('close')

        with mock.patch.object(s, 'baixar', side_effect=OSError('rede')), \
             mock.patch.object(s, 'ligar', return_value=Con()), \
             mock.patch.object(s, 'conferir_cnpj_texto', side_effect=lambda cur: chamadas.append('conferir') or 2), \
             mock.patch('sys.argv', ['doerj_siga.py', '--carregar']):
            self.assertEqual(s.main(), 0)
        self.assertEqual(chamadas, ['conferir', 'commit', 'close'])

