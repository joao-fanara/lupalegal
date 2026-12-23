"""Separação sem repetição e contagem. Textos inventados."""
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'tools'))
import medir_clausulas as m  # noqa: E402

A = 'a licitante apresentara balanco patrimonial do ultimo exercicio e certidao de falencia do distribuidor'
B = 'os servicos de jardinagem serao prestados nos dias uteis conforme escala definida pela fiscalizacao local'


class Medida(unittest.TestCase):
    def test_tira_copia_do_treino_e_da_propria_avaliacao(self):
        self.assertEqual([1], m.sem_repeticao([A], [A + ' da sede', B, B.upper() + '.']))

    def test_trecho_contido_em_secao_maior_e_repeticao(self):
        self.assertEqual([], m.sem_repeticao([A + ' ' + B], [B]))

    def test_contagem(self):
        r = m.contar([({'integralizado'}, {'integralizado'}), ({'integralizado'}, set()), (set(), {'integralizado'})])['integralizado']
        self.assertEqual({'positivos': 2, 'acertos': 1, 'alarme_falso': 1, 'nao_viu': 1}, r)

    def test_regressao_do_piloto(self):
        """As regras antigas acusavam a exigência negada; as novas não."""
        r = m.controles([{'rotulo': 'certidao_protesto', 'situacao': 'negada', 'texto': 'Não será exigida certidão de protesto.'}])
        self.assertEqual((1, 0), (r['antes']['negada']['lida_como_exigida'], r['exigida']['negada']['lida_como_exigida']))


if __name__ == '__main__':
    unittest.main()
