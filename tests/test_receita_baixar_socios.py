import io
import sys
import tempfile
import unittest
import zipfile
from unittest.mock import patch
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / 'tools'))
import receita_baixar_socios as b  # noqa: E402


class Filtrar(unittest.TestCase):
    def test_so_as_raizes_pedidas_e_bytes_intactos(self):
        linhas = ['"12345678";"2";"FULANA INVENTADA";"***111222**";"49";"20200101";"";"";"";"";"5"\r\n',
                  '"87654321";"2";"OUTRA PESSOA";"***333444**";"22";"20210101";"";"";"";"";"4"\r\n',
                  '"12345678";"1";"EMPRESA SÓCIA";"11222333000181";"22";"20190101";"";"";"";"";"0"\r\n']
        with tempfile.TemporaryDirectory() as d:
            zp = Path(d) / 's.zip'
            with zipfile.ZipFile(zp, 'w') as z:
                z.writestr('x.csv', ''.join(linhas).encode('latin-1'))
            saida = io.BytesIO()
            self.assertEqual(b.filtrar(zp, {'12345678'}, saida), 2)
            self.assertEqual(saida.getvalue(), (linhas[0] + linhas[2]).encode('latin-1'))


    def test_edicao_completa_nao_aceita_lote_ausente_nem_marcador_antigo(self):
        with tempfile.TemporaryDirectory() as d:
            raiz = Path(d)
            destino = raiz / '2026-12'
            destino.mkdir()
            (destino / '.socios-ok').write_text('1', encoding='ascii')

            def baixar(url, arquivo):
                if url.endswith('/Socios0.zip'):
                    with zipfile.ZipFile(arquivo, 'w') as z:
                        z.writestr('socios.csv', b'"12345678";"1"\n')
                    return True
                return False

            with patch.object(b, 'baixar', side_effect=baixar):
                with self.assertRaisesRegex(SystemExit, 'Socios1.zip'):
                    b.edicao(raiz, '2026-12', {'12345678'}, completa=True)
            self.assertFalse((destino / '.socios-ok.completa').exists())
            self.assertFalse((destino / 'Socios0.zip').exists())

if __name__ == '__main__':
    unittest.main()
