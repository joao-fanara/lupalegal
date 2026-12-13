"""Carga de licitações e participantes do SIGA: leitura, fatias, frequência e troca atômica (esta, num MySQL descartável)."""
import os
from decimal import Decimal
import tempfile
import zipfile
from datetime import datetime, timedelta
from pathlib import Path
from unittest import TestCase, skipUnless

from banco_teste import criar as criar_banco_teste
import tools.doerj_siga_licitacoes as sl

LIC_CAB = ('ID Licitação;Licitação;Unidade;Objeto;Modalidade;Critério de Julgamento;SRP;Data/hora da Publicação;Data/Hora Limite de Proposta;'
           'Data/Hora Abertura de Sessão;Data/Hora Homologação;Data/Hora Adjudicação;Status;Valor Total Homologado (R$);Valor Total Estimado (R$);'
           'Internacional;Processos;Regime;Data_extracao')
PART_CAB = ('ID_LIC; NU_LIC; SIGLA; UNIDADE; MODALIDADE; EXCLUSIVO_MPE; ID_FAMILIA; FAMILIA; ID_CLASSE; CLASSE; ID_ARTIGO; ARTIGO; ID_ITEM; ITENS_LOTES;'
            ' DESCRICAO; QUANTIDADE; SITUACAO_ITEM; ID FORN; FORNECEDOR_PARTICIPANTE;data_cadastro;mpe; CNPJ; FORNECEDOR_VENCEDOR; VALOR_UNIT_OFERTADO;'
            ' TAXA_OFERTADA; data_extracao')
A, B, C = '59.944.983/0001-67', '01.195.269/0001-33', '29.962.016/0001-67'   # CNPJs de dígitos verificadores válidos


def lic(i, processos='E-09/198/1704/2010', pub='19/05/2011 15:00:00', hom='15/06/2011 19:51:30', homologado='8889,99', estimado='13556,669', srp='Não'):
    return (f'{i};PE 046/11;PCERJ - POLÍCIA CIVIL;Aq   Maquina;Pregão Eletrônico;Menor Preço;{srp};{pub};06/06/2011 11:30:00;06/06/2011 11:31:00;'
            f'{hom};10/06/2011 14:34:53;Homologado;{homologado};{estimado};N;{processos};Lei 8.666/1993;08/12/2026')


def part(i, item, cnpj, venc='Não', valor='5,99', taxa='', meio='DESC'):
    return f'{i};NU;SIG;UNID;MOD;N;61;FAM;0780;CLASSE;001;ART;{item};Item: 1;{meio};1000;Homologado;141;FORN;04/12/2009;N;{cnpj};{venc};{valor};{taxa};08/12/2026'


def zip_de(pasta: Path, licitacoes: list[str], participantes: list[str], cab_part: str = PART_CAB) -> Path:
    zp = pasta / 'EDITAIS_E_LICITACOES.zip'
    with zipfile.ZipFile(zp, 'w') as z:
        z.writestr('LICITACOES.CSV', '\n'.join([LIC_CAB] + licitacoes).encode('latin-1'))
        z.writestr('PARTICIPANTES.CSV', '\n'.join([cab_part] + participantes).encode('latin-1'))
        z.writestr('ITENS_LICITACOES.CSV', b'x')
    return zp


class LeituraTest(TestCase):
    def test_licitacoes_datas_valores_e_processos_multiplos(self):
        linhas = [dict(zip(LIC_CAB.split(';'), l.split(';'))) for l in (
            lic(1707, 'SEI-070001/002646/2026#Sei-070001/002646a/2026#SEI-070001/002646/2026'),
            lic(5, 'E-17/002,786/2011', pub='31/02/2011 10:00:00', hom='', homologado='', srp='Sim'), lic(6, ''))]
        linhas.append({'ID Licitação': 'sem numero'})
        lics, procs = sl.licitacoes(linhas)
        self.assertEqual([x[0] for x in lics], [1707, 5, 6])
        a, b, _ = lics
        self.assertEqual((a[1], a[3], a[6], a[7], a[10], a[12], a[13]), ('PE 046/11', 'Aq Maquina', 'N', '2011-05-19 15:00:00', '2011-06-15 19:51:30', 8889.99, 13556.67))
        self.assertEqual((b[6], b[7], b[10], b[12]), ('S', None, None, None))   # data inválida e vazia viram NULL
        # '#' separa processos; os dígitos de cada um, sem repetir (a letra do 2º some e ele fica igual ao 1º); a vírgula de 'E-17/002,786/2011' não separa nada
        self.assertEqual([p for i, p in procs if i == 1707], ['0700010026462026'])
        self.assertEqual([p for i, p in procs if i == 5], ['170027862011'])
        self.assertEqual([p for i, p in procs if i == 6], [])
        self.assertEqual(sl.processos('A-1#B-22# #A-1;C-3|D-4'), ['1', '22', '3', '4'])
        self.assertEqual(len(sl.processos('1' * 60)[0]), 40)

    def test_participante_formatado_vencedor_e_o_que_fica_fora(self):
        self.assertEqual(sl.participante(part(2, 52520, A, 'Sim', '5,99')), (2, 52520, '59944983', '59944983000167', 1, 5.99, None, 'N'))
        self.assertEqual(sl.participante(part(2, 52520, B, 'Não', '1.234,5', '12,5'))[4:7], (0, 1234.5, 12.5))
        self.assertEqual(sl.participante(part(2, 52520, B, 'Não', ''))[5], None)
        self.assertIsNone(sl.participante(part(2, 52520, '123.456.789-09')))          # CPF: pessoa física
        self.assertIsNone(sl.participante(part(2, 52520, '')))                        # vazio
        self.assertIsNone(sl.participante(part(2, 52520, '29.962.016/0001-68')))      # dígito verificador errado
        self.assertIsNone(sl.participante('2;curta;N'))
        # um ';' a mais no meio (descrição) não desloca as colunas lidas pela direita
        self.assertEqual(sl.participante(part(2, 52520, A, 'Sim', meio='DESC;COM;PONTO E VIRGULA'))[1:5], (52520, '59944983', '59944983000167', 1))

    def test_juntar_duplicata_vencedor_ou_e_menor_valor(self):
        r = sl.juntar([sl.participante(part(1, 1, A, 'Não', '9,00')), sl.participante(part(1, 1, A, 'Sim', '7,00')),
                       sl.participante(part(1, 1, A, 'Não', '')), sl.participante(part(1, 2, A, 'Não', '3,00')), None])
        self.assertEqual(sorted((x[1], x[4], x[5]) for x in r), [(1, 1, 7.0), (2, 0, 3.0)])

    def test_frequencia_de_seis_dias(self):
        agora = datetime(2026, 12, 8, 6, 0)
        self.assertTrue(sl.precisa_carregar(None, agora))
        self.assertFalse(sl.precisa_carregar(agora - timedelta(days=5, hours=23), agora))
        self.assertTrue(sl.precisa_carregar(agora - timedelta(days=6), agora))
        self.assertTrue(sl.precisa_carregar(agora - timedelta(hours=1), agora, forcar=True))


class FatiasTest(TestCase):
    def test_divide_sem_cabecalho_e_sem_cortar_grupo_de_licitacao(self):
        linhas = [part(i, 1, A) for i in (1, 1, 1, 2, 2, 3, 4, 4)]
        with tempfile.TemporaryDirectory() as d:
            with sl.conferir_zip(zip_de(Path(d), [lic(1)], linhas)) as z:
                fatias = sl.dividir(z, Path(d) / 'f', 2)
            textos = [f.read_bytes().decode('latin-1').splitlines() for f in fatias]
        self.assertEqual([[l.split(';')[0] for l in t] for t in textos], [['1', '1', '1'], ['2', '2'], ['3', '4', '4']])
        self.assertEqual(sum(len(t) for t in textos), len(linhas))   # nada se perde, e o cabeçalho não vai para fatia nenhuma

    def test_cabecalho_ou_zip_errado_nao_carrega(self):
        with tempfile.TemporaryDirectory() as d:
            d = Path(d)
            ruim = d / 'x.zip'
            ruim.write_bytes(b'<html>erro</html>')
            with self.assertRaisesRegex(ValueError, 'não é zip'):
                sl.conferir_zip(ruim)
            with sl.conferir_zip(zip_de(d, [lic(1)], [part(1, 1, A)], PART_CAB.replace('CNPJ', 'DOC'))) as z:
                with self.assertRaisesRegex(ValueError, 'cabeçalho mudou'):
                    sl.dividir(z, d / 'f')
                with self.assertRaisesRegex(ValueError, 'só 1 linhas'):
                    sl.ler_licitacoes(z, 20000)


def _conectar():
    import pymysql
    from pymysql.constants import CLIENT
    return pymysql.connect(host=os.getenv('DOERJ_HOST', '127.0.0.1'), port=int(os.getenv('DOERJ_PORT', '3307')), user=os.getenv('DOERJ_USER', 'root'),
                           password=os.getenv('DOERJ_SENHA', ''), charset='utf8mb4', client_flag=CLIENT.MULTI_STATEMENTS, connect_timeout=3)


def _mysql_disponivel() -> bool:
    try:
        _conectar().close()
        return True
    except Exception:
        return False


@skipUnless(_mysql_disponivel(), 'sem MySQL local (porta 3307) para a prova da troca atômica')
class TrocaAtomicaTest(TestCase):
    """Banco descartável doerj_siga_lic_teste, criado a partir da migração 058 de verdade."""
    BANCO = 'doerj_siga_lic_teste'

    def setUp(self):
        self.c = _conectar()
        with self.c.cursor() as cur:
            self.banco = criar_banco_teste(cur, self.BANCO)
            cur.execute(f'USE {self.banco}')
            cur.execute('CREATE TABLE siga_extracao (arquivo VARCHAR(40) NOT NULL PRIMARY KEY, data_extracao DATE NOT NULL, linhas INT UNSIGNED NOT NULL, carregado_em DATETIME NOT NULL)')
            cur.execute((Path(__file__).resolve().parents[1] / 'backend/db/058-siga-licitacao-participante.sql').read_text(encoding='utf-8'))
            cur.execute("INSERT INTO siga_licitacao (id, numero) VALUES (99, 'ANTIGA')")
            cur.execute("INSERT INTO siga_participante (id_licitacao,id_item,raiz,cnpj,vencedor) VALUES (99,1,'59944983','59944983000167',1)")
        self.c.commit()
        self.d = tempfile.TemporaryDirectory()
        self.pasta = Path(self.d.name)

    def tearDown(self):
        with self.c.cursor() as cur:
            cur.execute(f'DROP DATABASE IF EXISTS {self.banco}')
        self.c.close()
        self.d.cleanup()

    def um(self, sql):
        with self.c.cursor() as cur:
            cur.execute(sql)
            return cur.fetchall()

    def rodar(self, arquivo):
        sl.gravar_fatia(self.c, arquivo)

    def test_carga_completa_troca_e_resolve_duplicata_entre_fatias(self):
        # 3 fatias de 1 linha (grupo de mesma licitação não corta, então a duplicata fica em fatias diferentes só com licitações diferentes:
        # o mesmo (lic, item, cnpj) em fatias distintas exige a licitação repetida mais adiante).
        linhas = [part(1, 1, A, 'Não', '9,00'), part(2, 1, B, 'Sim', '4,00'), part(1, 1, A, 'Sim', '7,00'), part(3, 1, '123.456.789-09'), part(3, 2, C)]
        zp = zip_de(self.pasta, [lic(1), lic(2), lic(3, '')], linhas)
        r = sl.carregar(self.c, zp, self.pasta, rodar=self.rodar, linhas_por_fatia=1, minimo_lic=3, minimo_part=3)
        self.assertEqual((r['licitacoes'], r['participantes'], r['extracao']), (3, 3, '2026-12-08'))
        self.assertEqual(self.um('SELECT id_licitacao, id_item, cnpj, vencedor, CAST(valor_unit AS DECIMAL(18,4)) FROM siga_participante ORDER BY 1,2,3'),
                         ((1, 1, '59944983000167', 1, 7), (2, 1, '01195269000133', 1, 4), (3, 2, '29962016000167', 0, Decimal('5.99'))))
        self.assertEqual(self.um('SELECT COUNT(*) FROM siga_licitacao WHERE id = 99'), ((0,),))   # a carga antiga saiu na troca
        self.assertEqual(self.um('SELECT arquivo, linhas FROM siga_extracao ORDER BY 1'), (('LICITACOES', 3), ('PARTICIPANTES', 3)))
        self.assertEqual(self.um("SHOW TABLES LIKE '%\\_novo'") + self.um("SHOW TABLES LIKE '%\\_velho'"), ())
        self.assertEqual(list(self.pasta.glob('fatias/*')), [])   # as fatias são apagadas
        self.assertFalse(sl.precisa_carregar(sl.ultima_carga(self.c), datetime.now()))   # e a próxima só vem daqui a 6 dias

    def test_contagem_abaixo_do_minimo_nao_troca(self):
        zp = zip_de(self.pasta, [lic(1), lic(2)], [part(1, 1, A, 'Sim'), part(2, 1, B)])
        with self.assertRaisesRegex(ValueError, 'arquivo incompleto'):
            sl.carregar(self.c, zp, self.pasta, rodar=self.rodar, minimo_lic=3, minimo_part=1)
        with self.assertRaisesRegex(ValueError, 'arquivo incompleto'):
            sl.carregar(self.c, zp, self.pasta, rodar=self.rodar, minimo_lic=2, minimo_part=3)
        # as tabelas atuais seguem intactas e nada foi registrado
        self.assertEqual(self.um('SELECT id, numero FROM siga_licitacao'), ((99, 'ANTIGA'),))
        self.assertEqual(self.um('SELECT COUNT(*) FROM siga_participante'), ((1,),))
        self.assertEqual(self.um('SELECT COUNT(*) FROM siga_extracao'), ((0,),))
        sl.descartar_novas(self.c)   # o que o main faz depois da falha
        self.assertEqual(self.um("SHOW TABLES LIKE '%\\_novo'"), ())

    def test_vinculos_incluem_participantes_so_se_a_tabela_existe(self):
        from tools.doerj_vinculos import cnpjs
        with self.c.cursor() as cur:
            cur.execute('CREATE TABLE contratacao_empresa (id INT, cnpj CHAR(14), nome_normalizado VARCHAR(50))')
            cur.execute('CREATE TABLE empresa_cnpj_razao (nome_normalizado VARCHAR(50), cnpj CHAR(14), origem VARCHAR(20))')
            cur.execute('CREATE TABLE siga_contrato (cnpj CHAR(14))')
            cur.execute("INSERT INTO siga_contrato VALUES ('29962016000167')")
            cur.execute("INSERT INTO siga_participante (id_licitacao,id_item,raiz,cnpj) VALUES (1,1,'01195269','01195269000133')")
        self.c.commit()
        # 99/1 do setUp é 59944983000167; participante perdedor 01195269000133 entra; o do SIGA, também
        self.assertEqual(cnpjs(self.c), ['01195269000133', '29962016000167', '59944983000167'])
        with self.c.cursor() as cur:
            cur.execute('DROP TABLE siga_participante')
        self.assertEqual(cnpjs(self.c), ['29962016000167'])   # sem a migração 058 não quebra
