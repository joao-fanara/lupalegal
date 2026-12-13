import contextlib
import io
import sys
import tempfile
import zipfile
from pathlib import Path
from unittest import TestCase
from unittest.mock import patch

import tools.doerj_preco_medicamento as m

CAB_CONTRATOS = ('Código do Contrato;ID Processo;ID Licitação;Contratação;Status Contratação;Data Contratação;Unidade;IDUG;CodUG;Processo;Objeto;'
                 'Tipo de Aquisição;Critério de Julgamento;Data Início Vigência;Data Fim Vigência;ID Forn;Fornecedor;CPF/CNPJ;Valor Total;data_extracao')
CAB_ITENS = 'Contratação;ID Ata;ID Item;Item;Qtde Original;VL. Unit.Original;Total Aditivada/Suprimida;VL. Unit.Aditivado/Suprimido;Elemento;Subelemento;data_extracao'


def contrato(cod, contratacao, data, unidade, doc):
    return f'{cod};1;;{contratacao};Ativo;{data};{unidade};1;1;SEI-1;obj;Pregão;Menor Preço;01/01/2023;01/01/2024;1;FORN LTDA;{doc};100;09/12/2026'


def item(contratacao, pa, preco, qtde='1000', forma='COMPRIMIDO', dose='20', un='MG', sub='33903007'):
    desc = (f'MEDICAMENTO USO HUMANO - PRINCIPIO ATIVO: {pa}, FORMA FARMACEUTICA: {forma}, CONCENTRACAO / DOSAGEM:  {dose}, UNIDADE: {un}, '
            'VOLUME: N/A, FORMA FORNECIMENTO: UNIDADE')
    return f'{contratacao};;555;{desc};{qtde};{preco};0;0;33903000;{sub};09/12/2026'


def xlsx(caminho: Path, linhas: list[list]) -> Path:
    """xlsx mínimo: texto em sharedStrings, número direto; a coluna vazia (None) é omitida, como o Excel faz."""
    textos: list[str] = []
    xml = ['<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>']
    for r, linha in enumerate(linhas, 1):
        xml.append(f'<row r="{r}">')
        for c, v in enumerate(linha):
            ref = f'{chr(65 + c)}{r}'
            if v is None:
                continue
            if isinstance(v, str):
                textos.append(v)
                xml.append(f'<c r="{ref}" t="s"><v>{len(textos) - 1}</v></c>')
            else:
                xml.append(f'<c r="{ref}"><v>{v}</v></c>')
        xml.append('</row>')
    xml.append('</sheetData></worksheet>')
    comp = ''.join(f'<si><t>{t}</t></si>' for t in textos)
    with zipfile.ZipFile(caminho, 'w') as z:
        z.writestr('xl/worksheets/sheet1.xml', ''.join(xml))
        z.writestr('xl/sharedStrings.xml', f'<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">{comp}</sst>')
    return caminho


CAB_BPS = ['Código BR', 'Unidade de Fornecimento', 'Descrição CATMAT', 'Compra', 'Nome Instituição', 'Qtd Itens Comprados', 'Preço Unitário']


def linha_bps(desc, preco, inst='HOSPITAL A', qtd=100, compra=44927, un='COMPRIMIDO'):
    return ['BR1', un, desc, compra, inst, qtd, preco]


class NormalizacaoTest(TestCase):
    def test_nome_ignora_ordem_sal_parenteses_e_acento(self):
        self.assertEqual(m.nome('CLORIDRATO DE FLUOXETINA'), m.nome('Fluoxetina, cloridrato'))
        self.assertEqual(m.nome('SULFATO DE SALBUTAMOL (EQUIVALENTE A BASE)'), 'SALBUTAMOL SULFATO')
        self.assertEqual(m.nome('ÁCIDO FÓLICO'), 'ACIDO FOLICO')

    def test_dose_g_vira_mg_e_virgula_decimal(self):
        self.assertEqual(m.dose('0,5', 'g'), '500 MG')
        self.assertEqual(m.dose('12,5', 'MG'), '12.5 MG')
        self.assertEqual(m.dose('100', 'MCG'), '100 MCG')
        self.assertIsNone(m.dose('N/A', 'MG'))

    def test_forma_estrita(self):
        self.assertEqual(m.forma(' comprimido '), 'COMPRIMIDO')
        self.assertEqual(m.forma('CÁPSULA'), 'CAPSULA')
        for f in ('COMPRIMIDO REVESTIDO', 'COMPRIMIDO ORODISPERSIVEL', 'CAPSULA DE LIBERACAO PROLONGADA', 'SOLUCAO INJETAVEL', ''):
            self.assertIsNone(m.forma(f), f)

    def test_regex_do_bps_so_casa_descricao_inteira(self):
        ok = m.chave_bps('FLUOXETINA CLORIDRATO, DOSAGEM: 20 MG', 'COMPRIMIDO')
        self.assertEqual(ok, f'{m.nome("CLORIDRATO DE FLUOXETINA")} | 20 MG | COMPRIMIDO')
        self.assertEqual(m.chave_bps('FLUOXETINA, CONCENTRACAO: 0,02 G', 'CAPSULA'), 'FLUOXETINA | 20 MG | CAPSULA')
        self.assertIsNone(m.chave_bps('FLUOXETINA, DOSAGEM: 20 MG, ASPECTO FISICO: REVESTIDO', 'COMPRIMIDO'))   # atributo extra
        self.assertIsNone(m.chave_bps('FLUOXETINA, DOSAGEM: 20 MG', 'COMPRIMIDO REVESTIDO'))                  # forma com qualificador
        self.assertIsNone(m.chave_bps('FLUOXETINA, DOSAGEM: 20 MG', 'FRASCO'))

    def test_ano_do_serial_do_excel_e_de_texto(self):
        self.assertEqual(m.ano_de(44927.0), 2023)   # 01/01/2023
        self.assertEqual(m.ano_de('15/03/2022'), 2022)
        self.assertEqual(m.ano_de('2021-07-01 00:00:00'), 2021)
        self.assertIsNone(m.ano_de(None))


class LeitorXlsxTest(TestCase):
    def test_le_texto_numero_data_e_pula_a_linha_de_aviso_antes_do_cabecalho(self):
        with tempfile.TemporaryDirectory() as d:
            p = xlsx(Path(d) / 'b.xlsx', [['AVISO: base compilada, 1 linha de aviso'], CAB_BPS,
                                          linha_bps('FLUOXETINA, DOSAGEM: 20 MG', 0.1), linha_bps('FLUOXETINA, DOSAGEM: 20 MG', 0.2, inst=None)])
            linhas = [l for _, l in m.ler_xlsx(p)]
            self.assertEqual(linhas[0], ['AVISO: base compilada, 1 linha de aviso'])
            self.assertEqual(linhas[2][3], 44927.0)
            self.assertEqual(linhas[2][6], 0.1)
            self.assertIsNone(linhas[3][4])   # célula omitida não desloca as colunas seguintes
            self.assertEqual(linhas[3][6], 0.2)
            compras = m.ler_bps(p, minimo=2)
            self.assertEqual([(c[0], c[1], c[3]) for c in compras], [('FLUOXETINA | 20 MG | COMPRIMIDO', 2023, 0.1), ('FLUOXETINA | 20 MG | COMPRIMIDO', 2023, 0.2)])

    def test_cabecalhos_antigos_2019_e_2021(self):
        cab19 = ['Código BR', 'Descrição', 'Unidade de\nfornecimento', 'Classe', 'Anvisa', 'Compra', 'Modalidade \nda compra', 'Inserção', 'Tipo',
                 'Fabricante', 'Nome Fabricante', 'Fornecedor', 'Nome Fornecedor', 'Instituição', 'Nome da Instituição', 'Município', 'UF',
                 'Quantidade', 'Unitário', 'Total']
        cab21 = ['Código BR', 'Descrição\xa0CATMAT', '\xa0Unidade de Fornecimento\xa0', 'Genérico', 'Registro Anvisa', '\xa0Data Compra\xa0',
                 'Modalidade da Compra', '\xa0Data Inserção', 'Tipo Compra', 'Fabricante', 'CNPJ Fabricante', 'Fornecedor', 'CNPJ Fornecedor',
                 'Nome Instituição', 'CNPJ Instituição', 'Município Instituição', 'UF', 'Qtd Itens Comprados', 'Preço Unitário', 'CMED - Preço Regulado']
        desc = 'FLUOXETINA, DOSAGEM: 20 MG'
        l19 = ['BR1', desc, 'COMPRIMIDO', 'G', 'A', 43502.0, 'P', 43503.0, 'T', 'F', 'FAB', 'F', 'FORN', 'I', 'HOSPITAL 19', 'Rio', 'RJ', 10, 0.15, 1.5]
        l21 = ['BR1', desc, 'COMPRIMIDO', 'G', 'A', 44502.0, 'P', 44503.0, 'T', 'F', '1', 'F', '2', 'HOSPITAL 21', '3', 'Rio', 'RJ', 10, 0.25, 0.3]
        chave = 'FLUOXETINA | 20 MG | COMPRIMIDO'
        with tempfile.TemporaryDirectory() as d:
            for nome, cab, linha, esperado in (('a19', cab19, l19, (chave, 2019, 'HOSPITAL 19', 0.15)), ('a21', cab21, l21, (chave, 2021, 'HOSPITAL 21', 0.25))):
                c = m.ler_bps(xlsx(Path(d) / f'{nome}.xlsx', [cab, linha]), minimo=1)
                self.assertEqual([x[:4] for x in c], [esperado], nome)

    def test_base_que_nao_e_xlsx_ou_pequena_ou_sem_cabecalho_e_recusada(self):
        with tempfile.TemporaryDirectory() as d:
            html = Path(d) / 'h.xlsx'
            html.write_bytes(b'<html>Erro 200</html>')
            with self.assertRaisesRegex(ValueError, 'não é xlsx'):
                m.ler_bps(html)
            pouca = xlsx(Path(d) / 'p.xlsx', [CAB_BPS, linha_bps('FLUOXETINA, DOSAGEM: 20 MG', 0.1)])
            with self.assertRaisesRegex(ValueError, 'mínimo'):
                m.ler_bps(pouca)
            sem = xlsx(Path(d) / 's.xlsx', [['coluna x', 'coluna y'], ['a', 'b']])
            with self.assertRaisesRegex(ValueError, 'mínimo'):
                m.ler_bps(sem, minimo=1)
            mudou = xlsx(Path(d) / 'm.xlsx', [['Código BR', 'Outra coisa'], ['x', 'y']])
            with self.assertRaisesRegex(ValueError, 'cabeçalho mudou'):
                m.ler_bps(mudou, minimo=1)


def compra(chave, ano, inst, preco, qtd=100, data=44927.0):
    return (chave, ano, inst, preco, qtd, data)


class ReferenciaTest(TestCase):
    def test_bps_repetido_conta_uma_vez(self):
        c = compra('K', 2023, 'H', 0.1)
        ref = m.juntar_bps([[c, c, compra('K', 2023, 'H', 0.1, qtd=101)], [c]])   # a repetição vem até de outra base
        self.assertEqual(ref[('K', 2023)], [0.1, 0.1])   # a de quantidade diferente é outra compra

    def item(self, contratacao, preco, ano=2023, unidade='SES', qtde=100.0, chave='K'):
        return {'contratacao': contratacao, 'codigo_siga': 1, 'raiz': None, 'unidade': unidade, 'ano': ano, 'id_item': 1,
                'medicamento': 'X', 'chave': chave, 'qtde': qtde, 'vl_unit': preco}

    def test_mediana_so_com_5_compras_e_quartis(self):
        itens = [self.item('A', 1.0)]
        com4 = m.comparar(itens, {('K', 2023): [1, 2, 3, 4]})
        self.assertEqual(com4, [])   # 4 compras e nenhum outro do Estado: sem comparação, não fica
        itens.append(self.item('B', 5.0))
        com4 = {l['contratacao']: l for l in m.comparar(itens, {('K', 2023): [1, 2, 3, 4]})}
        self.assertEqual((com4['A']['bps_n'], com4['A']['bps_mediana'], com4['A']['bps_p25']), (4, None, None))   # guarda o n, sem mediana
        com5 = {l['contratacao']: l for l in m.comparar(itens, {('K', 2023): [1, 2, 3, 4, 10]})}
        self.assertEqual((com5['A']['bps_n'], com5['A']['bps_mediana']), (5, 3))
        self.assertLess(com5['A']['bps_p25'], com5['A']['bps_mediana'])
        self.assertGreater(com5['A']['bps_p75'], com5['A']['bps_mediana'])

    def test_estado_min_exclui_a_propria_contratacao_e_o_que_e_zero(self):
        itens = [self.item('A', 4.0, unidade='FUNDACAO'), self.item('B', 2.0, unidade='SES'), self.item('C', 3.0), self.item('D', 0.0),
                 self.item('E', 1.0, ano=2022), self.item('A', 1.0, unidade='FUNDACAO')]   # A tem dois itens; para A, nenhum deles é "outra" contratação
        r = {(l['contratacao'], l['vl_unit']): l for l in m.comparar(itens, {})}
        a = r[('A', 4.0)]
        self.assertEqual((a['estado_n'], a['estado_min'], a['estado_min_unidade'], a['estado_min_contratacao']), (2, 2.0, 'SES', 'B'))   # o item de 1,00 da própria A não vale como menor preço
        b = r[('B', 2.0)]
        self.assertEqual((b['estado_n'], b['estado_min'], b['estado_min_contratacao']), (3, 1.0, 'A'))   # os dois itens de A são "outra" contratação para B
        self.assertNotIn(('D', 0.0), r)                      # preço zero fica de fora, e não conta como menor preço
        self.assertNotIn(('E', 1.0), r)                      # outro ano: sem comparação, não fica

    def test_ano_ilegivel_e_valor_que_nao_cabe_ficam_fora(self):
        itens = [self.item('A', 1.0, ano=None), self.item('B', 1e12), self.item('C', 1.0), self.item('D', 2.0)]
        self.assertEqual(sorted(l['contratacao'] for l in m.comparar(itens, {})), ['C', 'D'])


class SigaTest(TestCase):
    def zip_siga(self, d: Path, contratos: list[str], itens: list[str]) -> Path:
        zp = d / 'CONTRATOS.zip'
        with zipfile.ZipFile(zp, 'w') as z:
            z.writestr('CONTRATOS.CSV', '\n'.join([CAB_CONTRATOS] + contratos).encode('latin-1'))
            z.writestr('ITENS_CONTRATOS.CSV', '\n'.join([CAB_ITENS] + itens).encode('latin-1'))
        return zp

    def test_itens_so_comprimido_ou_capsula_com_dose_e_sem_cpf_na_raiz(self):
        with tempfile.TemporaryDirectory() as d, patch.object(m, 'MINIMO_CONTRATOS', 1), patch.object(m, 'MINIMO_ITENS', 1):
            zp = self.zip_siga(Path(d), [contrato(11, 'C1', '10/05/2023', 'FUNDACAO SAUDE', '11.222.333/0001-81'), contrato(12, 'C2', '10/05/2023', 'SES', '123.456.789-09')],
                               [item('C1', 'CLORIDRATO DE FLUOXETINA', '0,42'), item('C1', 'X', '1,00', forma='COMPRIMIDO REVESTIDO'), item('C1', 'Y', '1,00', sub='33903006'),
                                item('C1', 'Z', '1,00', dose='N/A'), item('C2', 'OUTRO', '2,00', forma='CAPSULA', dose='0,5', un='G'), item('C9', 'SEM CONTRATO', '1,00')])
            contratos, itens = m.ler_zip_siga(zp)
            r = {i['contratacao'] + i['chave']: i for i in m.itens_medicamento(contratos, itens)}
            self.assertEqual(len(r), 2)
            a = next(i for i in r.values() if i['contratacao'] == 'C1')
            self.assertEqual((a['codigo_siga'], a['raiz'], a['ano'], a['unidade'], a['vl_unit'], a['qtde']), (11, '11222333', 2023, 'FUNDACAO SAUDE', 0.42, 1000.0))
            self.assertEqual(a['medicamento'], 'CLORIDRATO DE FLUOXETINA 20 MG, comprimido')
            self.assertEqual(a['chave'], 'CLORIDRATO FLUOXETINA | 20 MG | COMPRIMIDO')
            b = next(i for i in r.values() if i['contratacao'] == 'C2')
            self.assertIsNone(b['raiz'])   # CPF: nem a raiz, nem o número, é gravado
            self.assertNotIn('12345678', str(b))
            self.assertEqual(b['chave'], 'OUTRO | 500 MG | CAPSULA')

    def test_zip_invalido_ou_incompleto_e_recusado(self):
        with tempfile.TemporaryDirectory() as d:
            ruim = Path(d) / 'x.zip'
            ruim.write_bytes(b'<html>200</html>')
            with self.assertRaisesRegex(ValueError, 'não é zip'):
                m.ler_zip_siga(ruim)
            zp = self.zip_siga(Path(d), [contrato(11, 'C1', '10/05/2023', 'U', '11.222.333/0001-81')], [item('C1', 'A', '1,0')])
            with self.assertRaisesRegex(ValueError, 'mínimo'):
                m.ler_zip_siga(zp)


class BancoFalso:
    def __init__(self):
        self.sql, self.commits = [], 0

    def cursor(self):
        return self

    def __enter__(self):
        return self

    def __exit__(self, *a):
        return False

    def execute(self, sql, p=None):
        self.sql.append(sql)

    def executemany(self, sql, linhas):
        self.sql.append(f'MANY {len(linhas)} {sql[:30]}')

    def commit(self):
        self.commits += 1


class CargaTest(TestCase):
    def test_gravar_usa_tabela_nova_e_troca_com_um_rename(self):
        linha = {'contratacao': 'C', 'codigo_siga': 1, 'raiz': None, 'unidade': 'U', 'ano': 2023, 'id_item': 1, 'medicamento': 'X', 'chave': 'K', 'qtde': 1.0,
                 'vl_unit': 1.0, 'bps_n': 0, 'bps_mediana': None, 'bps_p25': None, 'bps_p75': None, 'estado_n': 1, 'estado_min': 1.0,
                 'estado_min_unidade': 'U', 'estado_min_contratacao': 'D'}
        c = BancoFalso()
        self.assertEqual(m.gravar(c, [linha]), 1)
        juntos = '\n'.join(c.sql)
        self.assertIn('CREATE TABLE preco_medicamento_novo LIKE preco_medicamento', juntos)
        self.assertEqual(sum('RENAME TABLE' in s for s in c.sql), 1)
        self.assertLess(juntos.index('MANY'), juntos.index('RENAME'))
        self.assertEqual(c.commits, 1)

    def test_sem_linhas_nao_troca_a_tabela(self):
        c = BancoFalso()
        with self.assertRaises(ValueError):
            m.gravar(c, [])
        self.assertEqual(c.sql, [])


class MedirTest(TestCase):
    def test_medir_de_ponta_a_ponta_com_zip_e_pasta_do_bps_de_fixture(self):
        with tempfile.TemporaryDirectory() as d, patch.object(m, 'MINIMO_CONTRATOS', 1), patch.object(m, 'MINIMO_ITENS', 1), patch.object(m, 'MINIMO_LINHAS_BPS', 1):
            d = Path(d)
            zp = d / 'CONTRATOS.zip'
            with zipfile.ZipFile(zp, 'w') as z:
                z.writestr('CONTRATOS.CSV', '\n'.join([CAB_CONTRATOS, contrato(11, 'C1', '10/05/2023', 'FUNDACAO SAUDE', '11.222.333/0001-81'),
                                                      contrato(12, 'C2', '11/05/2023', 'SES', '44.555.666/0001-00')]).encode('latin-1'))
                z.writestr('ITENS_CONTRATOS.CSV', '\n'.join([CAB_ITENS, item('C1', 'CLORIDRATO DE FLUOXETINA', '0,42'), item('C2', 'FLUOXETINA CLORIDRATO', '0,20')]).encode('latin-1'))
            bps = d / 'bps'
            bps.mkdir()
            d1 = 'FLUOXETINA CLORIDRATO, DOSAGEM: 20 MG'
            xlsx(bps / f'{m.BASES_BPS[-1]}.xlsx', [['aviso'], CAB_BPS] + [linha_bps(d1, p, inst=f'H{i}') for i, p in enumerate([0.10, 0.12, 0.14, 0.16, 0.20])]
                 + [linha_bps(d1, 0.10, inst='H0')]                                   # repetida: conta uma vez
                 + [linha_bps(d1 + ', ASPECTO: X', 9.0), linha_bps(d1, 9.0, un='COMPRIMIDO REVESTIDO')])   # fora da regra
            saida, erro = io.StringIO(), io.StringIO()
            with patch.object(sys, 'argv', ['x', '--medir', '--zip', str(zp), '--bps', str(bps)]), contextlib.redirect_stdout(saida), contextlib.redirect_stderr(erro):
                self.assertEqual(m.main(), 0)
            txt = saida.getvalue()
            self.assertIn('casadas: 2', txt)
            self.assertIn('elegiveis_2022_2024: 2', txt)
            self.assertIn('gasto: 620.0', txt)            # 0,42 x 1000 + 0,20 x 1000
            self.assertIn('gasto_a_mediana: 280.0', txt)  # 0,14 x 1000 x 2
            self.assertIn('pct_acima: 121.4', txt)
            self.assertIn("'2-5': 1", txt)                # 0,42 / 0,14 = 3,0
            self.assertIn('n_2x_ou_mais: 1', txt)
            self.assertIn('BPS ', erro.getvalue())        # as outras 4 bases ausentes entram no aviso e a medição segue

    def test_sem_nenhuma_base_do_bps_a_medicao_e_a_carga_nao_acontecem(self):
        with tempfile.TemporaryDirectory() as d, patch.object(m, 'MINIMO_CONTRATOS', 1), patch.object(m, 'MINIMO_ITENS', 1):
            d = Path(d)
            zp = d / 'CONTRATOS.zip'
            with zipfile.ZipFile(zp, 'w') as z:
                z.writestr('CONTRATOS.CSV', '\n'.join([CAB_CONTRATOS, contrato(11, 'C1', '10/05/2023', 'U', '11.222.333/0001-81')]).encode('latin-1'))
                z.writestr('ITENS_CONTRATOS.CSV', '\n'.join([CAB_ITENS, item('C1', 'A', '1,00')]).encode('latin-1'))
            vazia = d / 'vazia'
            vazia.mkdir()
            saida, erro = io.StringIO(), io.StringIO()
            with patch.object(sys, 'argv', ['x', '--carregar', '--zip', str(zp), '--bps', str(vazia)]), patch.object(m, 'ligar', side_effect=AssertionError('não deve ligar ao banco')), \
                    contextlib.redirect_stdout(saida), contextlib.redirect_stderr(erro):
                self.assertEqual(m.main(), 0)   # o cron não para
            self.assertIn('mantidos os dados anteriores', erro.getvalue())
