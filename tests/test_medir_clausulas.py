"""Separação sem repetição e contagem. Textos inventados."""
import json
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

    def caso(self, estado, texto, **outros):
        return {'id': 'T', 'rotulo': 'certidao_protesto', 'estado': estado, 'documentos': [{'nome': 'Edital', 'paginas': [texto]}], **outros}

    def test_positivo_mandado_para_revisao_conta_como_perdido(self):
        r = m.casos([self.caso('EXIGIDO', 'Será exigida certidão de protesto.', par='P'), self.caso('EXIGIDO', 'O mercado usa certidão de protesto.'),
                     self.caso('NEGADO', 'Não será exigida certidão de protesto.', par='P'), self.caso('INCONCLUSIVO', 'Poderá ser exigida certidão de protesto.'),
                     self.caso('NAO_CITADO', 'Certidão de falência.')])
        self.assertEqual((1, 1, 0, 2), (r['tp'], r['fn'], r['fp'], r['tn']))
        self.assertEqual((0.5, 1.0), (r['sensibilidade']['taxa'], r['sensibilidade_so_decididos']['taxa']))
        self.assertEqual((2, 3), (r['alarme_falso']['n'], r['alarme_falso_com_nao_citado']['n']))
        self.assertEqual((2, 5, 1), (r['abstencao']['k'], r['abstencao']['n'], r['pares_inteiros_certos']['k']))

    def test_intervalo(self):
        self.assertEqual([0, 0.0989], [m.wilson(0, 35)[0], m.wilson(0, 35)[1]])
        self.assertIsNone(m.wilson(0, 0))

    def test_todo_alerta_tem_prova_no_documento(self):
        casos = json.loads((Path(__file__).parent / 'fixtures' / 'clausulas_casos.json').read_text(encoding='utf8'))
        for x in casos[::4]:
            paginas = {d['nome']: d['paginas'] for d in x['documentos']}
            for a in m.c.ler_edital(x['documentos'])['alertas']:
                with self.subTest(x['id']):
                    self.assertIn(a['trecho'], paginas[a['documento']][a['pagina'] - 1])
                    self.assertTrue(a['trecho'] and a['motivo'])

    def test_regressao_nos_casos_de_desenvolvimento(self):
        """Textos inventados que já foram abertos: servem para não piorar, não para medir desempenho."""
        r = m.casos(json.loads((Path(__file__).parent / 'fixtures' / 'clausulas_casos.json').read_text(encoding='utf8')))
        self.assertGreaterEqual(r['sensibilidade']['taxa'], 0.95)
        self.assertLessEqual(r['alarme_falso']['taxa'], 0.03)


if __name__ == '__main__':
    unittest.main()
