import tempfile
import zipfile
from decimal import Decimal
from pathlib import Path
from unittest import TestCase

from tools.doerj_siga_itens import carregar, ler, precos, suspeita_unidade

CAB = 'Contratação;ID Ata;ID Item;Item;Qtde Original;VL. Unit.Original;Total Aditivada/Suprimida;VL. Unit.Aditivado/Suprimido;Elemento;Subelemento;data_extracao'
LINHAS = [  # casos reais: Empresa B e Empresa D (item 92401, 7.200 a 850) e Empresa A (item 73478, 6.000 a 2.115 e 2.158 a 9.265,3198)
    '2024006295;;92401;INSCRICAO EM SEMINARIO Unidade: INSCRICAO;7200;850;0;0;339039;50;14/12/2026',
    '2025004505;;92401;INSCRICAO EM SEMINARIO;7200;850;0;0;339039;50;14/12/2026',
    '2025010381;;73478;VAGA EM CURSO;6000;2115;0;0;339039;50;14/12/2026',
    '2026001271;;73478;VAGA EM CURSO;2158;9265,3198;0;0;339039;50;14/12/2026',
]


def zip_de(pasta: Path, cab: str = CAB, linhas: list[str] = LINHAS) -> Path:
    zp = pasta / 'CONTRATOS.zip'
    with zipfile.ZipFile(zp, 'w') as z:
        z.writestr('ITENS_CONTRATOS.CSV', '\n'.join([cab] + linhas).encode('latin-1'))
    return zp


class Cursor:
    def __init__(self, gravado):
        self.gravado = gravado
    def __enter__(self): return self
    def __exit__(self, *a): return False
    def execute(self, sql, args=None): self.gravado.append(sql.split()[0] + ' ' + sql.split()[2 if sql.startswith('DELETE') else 1])
    def executemany(self, sql, args): self.gravado.append('INSERT ' + str(len(args)))
    def fetchall(self): return []


class Conexao:
    def __init__(self): self.gravado = []
    def cursor(self): return Cursor(self.gravado)
    def commit(self): self.gravado.append('commit')
    def rollback(self): self.gravado.append('rollback')


class ItensTest(TestCase):
    def test_le_o_arquivo_real(self):
        with tempfile.TemporaryDirectory() as d:
            r = ler(zip_de(Path(d)), minimo=4)
        self.assertEqual((r[0][0], r[0][1], r[0][3], r[0][4]), ('2024006295', 92401, Decimal('7200'), Decimal('850')))
        self.assertEqual((r[3][1], r[3][3], r[3][4]), (73478, Decimal('2158'), Decimal('9265.3198')))

    def test_arquivo_curto_nao_grava_nada(self):
        with tempfile.TemporaryDirectory() as d:
            c = Conexao()
            self.assertEqual(carregar(c, zip_de(Path(d))), {'itens': 0, 'precos': 0})
        self.assertEqual(c.gravado, [])

    def test_cabecalho_mudado_nao_grava_nada(self):
        with tempfile.TemporaryDirectory() as d:
            with self.assertRaises(ValueError):
                ler(zip_de(Path(d), CAB.replace('ID Item', 'Codigo')), minimo=1)

    def test_nao_zip(self):
        with tempfile.TemporaryDirectory() as d:
            f = Path(d) / 'CONTRATOS.zip'
            f.write_text('Erro.')
            with self.assertRaises(ValueError):
                ler(f, minimo=1)

    def test_precos_mediana_razao_excesso_e_suspeita(self):
        D = Decimal
        linhas = [(1, 'a', 5, 2026, D('100'), D('10')), (2, 'b', 5, 2026, D('100'), D('10')), (3, 'c', 5, 2026, D('100'), D('10')), (4, 'd', 5, 2026, D('1000'), D('2')),
                  (5, 'x', 6, 2026, D('1'), D('1')), (6, 'y', 6, 2026, D('1'), D('1'))]  # item 6: só 2 compras, fica de fora
        p = {x[0]: x for x in precos(linhas)}
        self.assertEqual(sorted(p), [1, 2, 3, 4])
        self.assertEqual((p[4][5], p[4][6], p[4][7], p[4][8], p[4][9]), (D('100'), 4, D('10.00'), D('1800.00'), 1))   # razão 10: suspeita de unidade
        self.assertEqual((p[1][7], p[1][9]), (D('1.00'), 0))
        self.assertTrue(suspeita_unidade(0.1) and suspeita_unidade(95) and not suspeita_unidade(3.0))
