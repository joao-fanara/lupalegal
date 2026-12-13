import unittest
from datetime import datetime

from tools.doerj_conciliar_leis import Referencia, conciliar, data_edicao, id_materia


class ConciliacaoLeisTest(unittest.TestCase):
    def setUp(self):
        self.publicacao = {
            "tipo": "ordinaria", "numero": 200, "edicao": "2024-06-07",
            "id_ioerj": "2571167",
        }

    def situacao(self, *referencias):
        indice = {("ordinaria", 200): referencias}
        return conciliar(self.publicacao, indice)["situacao_seplag"]

    def test_exige_identificador_ou_data(self):
        self.assertEqual(self.situacao(Referencia(2, None, None)), "revisar")
        self.assertEqual(self.situacao(Referencia(2, None, "2571167")), "id")
        self.assertEqual(self.situacao(Referencia(2, "2024-06-07", None)), "data")
        self.assertEqual(self.situacao(), "sem_registro")

    def test_data_nao_confirma_id_divergente(self):
        self.assertEqual(self.situacao(Referencia(2, "2024-06-07", "2571168")), "revisar")

    def test_id_prevalece_sobre_data_de_outro_candidato(self):
        resultado = conciliar(self.publicacao, {
            ("ordinaria", 200): [
                Referencia(2, "2024-06-07", None), Referencia(3, None, "2571167"),
            ],
        })
        self.assertEqual(resultado["linhas_seplag"], [3])

    def test_rejeita_data_ambigua_e_campos_que_nao_sao_ids(self):
        self.assertEqual(data_edicao(datetime(2024, 6, 7)), "2024-06-07")
        self.assertEqual(data_edicao("07/06/2024"), "2024-06-07")
        self.assertIsNone(data_edicao("25/11/75-RET,26 e 27/11/75"))
        self.assertIsNone(data_edicao("08/08/1190"))
        self.assertIsNone(id_materia("PROC. E-12/5006/90"))
        self.assertIsNone(id_materia(datetime(2024, 6, 7)))
