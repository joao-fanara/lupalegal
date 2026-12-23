"""Fotos datadas do SIGA: só dados inventados, sem rede e sem banco."""
import tempfile
import unittest
import zipfile
from datetime import datetime, timezone
from pathlib import Path
from unittest import mock

from tests.test_doerj_siga import CAB, linha
from tools import doerj_siga, siga_foto as sf

CNPJ = '29.962.016/0001-67'


def dia(d, h=12):
    return datetime(2026, 1, d, h, tzinfo=timezone.utc)


class FotoTest(unittest.TestCase):
    def setUp(self):
        t = tempfile.TemporaryDirectory()
        self.addCleanup(t.cleanup)
        self.d = Path(t.name)
        self.pasta = self.d / 'fotos'
        a = doerj_siga.ARQUIVOS['CONTRATOS']
        p = mock.patch.dict(doerj_siga.ARQUIVOS, CONTRATOS=(a[0], a[1], 1, a[3]))
        p.start()
        self.addCleanup(p.stop)

    def zip(self, *linhas):
        zp = self.d / 'CONTRATOS.zip'
        with zipfile.ZipFile(zp, 'w') as z:
            z.writestr(zipfile.ZipInfo('CONTRATOS.CSV'), '\n'.join([CAB, *linhas]).encode('latin-1'))
        return zp

    def test_valor_preenchido_depois_nao_vaza_para_o_passado(self):
        sf.guardar(self.zip(linha(1, 'P1', 'ALFA LTDA', CNPJ, valor='')), self.pasta, dia(10))
        sf.guardar(self.zip(linha(1, 'P1', 'ALFA LTDA', CNPJ, valor='1000,50'), linha(2, 'P2', 'ALFA LTDA', CNPJ)), self.pasta, dia(20))
        antes, depois = (sf.ler(self.pasta, sf.vigente(self.pasta, c)) for c in ('2026-01-19', '2026-01-20'))
        self.assertEqual((antes['1']['valor_total'], depois['1']['valor_total']), ('', '1000.5'))
        r = sf.comparar(antes, depois, '2026-01-19')
        self.assertEqual((r['entraram'], r['sairam'], r['mudou']['valor_total'], r['mudou']['status']), (1, 0, 1, 0))

    def test_antes_da_primeira_foto_e_inconclusivo(self):
        sf.guardar(self.zip(linha(1, 'P1', 'ALFA LTDA', CNPJ)), self.pasta, dia(10))
        self.assertIsNone(sf.vigente(self.pasta, '2026-01-09'))   # o contrato é de 10/01 e o arquivo existe, mas ninguém o viu antes
        with self.assertRaises(SystemExit):
            sf.main(['conferir', str(self.pasta), '2026-01-09'])

    def test_arquivo_parado_nao_duplica_mas_registra_a_visita(self):
        zp = self.zip(linha(1, 'P1', 'ALFA LTDA', CNPJ))
        sf.guardar(zp, self.pasta, dia(10))
        sf.guardar(zp, self.pasta, dia(11))
        self.assertEqual((len(sf.indice(self.pasta)), len(list(self.pasta.glob('*.gz')))), (2, 1))
        self.assertEqual(sf.vigente(self.pasta, '2026-01-11')['capturado_em'][:10], '2026-01-11')

    def test_foto_retroativa_e_foto_adulterada_sao_recusadas(self):
        zp = self.zip(linha(1, 'P1', 'ALFA LTDA', CNPJ))
        f = sf.guardar(zp, self.pasta, dia(10))
        with self.assertRaisesRegex(ValueError, 'retroativa'):
            sf.guardar(zp, self.pasta, dia(9))
        (self.pasta / f['arquivo']).write_bytes(b'outra coisa')
        with self.assertRaisesRegex(ValueError, 'hash'):
            sf.ler(self.pasta, f)

    def test_arquivo_invalido_nao_vira_foto(self):
        zp = self.d / 'CONTRATOS.zip'
        zp.write_bytes(b'<html>erro</html>')
        with self.assertRaisesRegex(ValueError, 'zip'):
            sf.guardar(zp, self.pasta, dia(10))
        self.assertEqual(sf.indice(self.pasta), [])

    def test_nao_guarda_nome_objeto_nem_pessoa_fisica(self):
        f = sf.guardar(self.zip(linha(1, 'P1', 'FULANO INVENTADO 12345678909', CNPJ), linha(2, 'P2', 'BELTRANO', '123.456.789-09')), self.pasta, dia(10))
        texto = str(sf.ler(self.pasta, f))
        self.assertEqual(f['linhas'], 1)
        for proibido in ('FULANO', '12345678909', 'BELTRANO', 'papel'):
            self.assertNotIn(proibido, texto)


if __name__ == '__main__':
    unittest.main()
