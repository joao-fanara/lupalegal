"""Exigências de habilitação: exigida, negada ou adiada. Todas as frases são inventadas."""
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'tools'))
import clausulas as c  # noqa: E402

DOCS = {
    'certidao_protesto': 'certidão negativa de protesto', 'certificado_boas_praticas': 'certificado de boas práticas de fabricação',
    'comprovante_localizacao': 'alvará de funcionamento', 'idoneidade_financeira': 'atestado de idoneidade financeira',
    'integralizado': 'capital social integralizado mínimo', 'licenca_ambiental': 'licença ambiental',
    'n_min_max_limitacao_atestados': 'apresentação de no mínimo 3 (três) atestados de capacidade técnica',
}
EXIGE = ['A licitante deverá apresentar {}.', 'Será exigida, para fins de habilitação, {}.', 'A não apresentação de {} inabilita a licitante.',
         'Não será dispensada a comprovação de {}.', 'Apresentar {}, não sendo aceitos protocolos.', 'Apresentar {}, sob pena de inabilitação.',
         'Fica dispensada a comprovação de {} para microempresas.', 'Não será exigido balanço patrimonial, mas será exigido {}.',
         'Documentos de habilitação: a) {}; b) certidão de falência.', 'Apresentar {} com emissão não superior a 90 dias.',
         'Embora dispensada a caução, deverá a empresa entregar {}.', 'Nenhuma participante está dispensada de comprovar {}.',
         'Exige-se {} de todos, ficando dispensados do balanço os mais novos.', 'Declaração de inexistência de fato impeditivo e {}.',
         'Fica dispensada a garantia. A licitante apresentará {}.', 'Apresentar {}, salvo se já constar do cadastro.']
NEGA = ['Não será exigida {}.', 'Não se exige {} dos licitantes.', 'Fica dispensada a apresentação de {}.', 'É vedado exigir {} como condição de habilitação.',
        'A comprovação de {} não constitui requisito de habilitação.', 'A comprovação de {} não será exigida neste certame.',
        'A comprovação de {} fica dispensada.', 'Não serão exigidos: a) {}; b) certidão de falência.', 'Será exigido balanço patrimonial, mas não será exigida {}.',
        'Não haverá exigência de {}.', 'De nenhuma empresa será cobrada a comprovação de {}.', 'É vedado condicionar a habilitação a {}.',
        'O edital não impõe {}.', 'Torna-se desnecessária a comprovação de {}.', 'As licitantes estão isentas de comprovar {}.']
ADIA = ['Antes de iniciar os serviços, a empresa contratada comprovará {}.', 'Será requisitada à licitante vencedora a comprovação de {}.',
        'Será exigida somente da contratada a comprovação de {}.', 'A vencedora apresentará {} na assinatura do contrato.',
        'Após a homologação, será solicitada a comprovação de {}.', 'Na assinatura do contrato, a vencedora deverá apresentar: a) {}; b) garantia.',
        'Não será exigida na habilitação a comprovação de {}, que será cobrada antes do início da execução do contrato.']


class Estados(unittest.TestCase):
    def conferir(self, modelos, estado):
        for rotulo, doc in DOCS.items():
            for m in modelos:
                with self.subTest(rotulo=rotulo, frase=m):
                    vistos = {a['estado'] for a in c.achados(m.format(doc)) if a['rotulo'] == rotulo}
                    self.assertEqual({estado}, vistos)

    def test_controle_positivo(self):
        self.conferir(EXIGE, 'exigida')

    def test_controle_negativo_negacao_e_dispensa(self):
        self.conferir(NEGA, 'negada')

    def test_controle_negativo_adiamento(self):
        self.conferir(ADIA, 'adiada')

    def test_controle_sem_mencao(self):
        self.assertEqual([], c.achados('Balanço patrimonial, certidão de falência e capital social compatível. Declaração de inidoneidade.'))

    def test_controle_boas_praticas_de_engenharia_nao_e_documento(self):
        self.assertEqual([], c.achados('A manutenção seguirá as boas práticas de engenharia. Profissional atento às boas práticas do setor.'))

    def test_oracoes_opostas_na_mesma_frase(self):
        self.assertEqual({'comprovante_localizacao'}, c.exigidas('Não será exigida certidão de protesto, porém será exigido alvará de funcionamento.'))


class Atestados(unittest.TestCase):
    R = 'n_min_max_limitacao_atestados'

    def test_limita(self):
        for t in ('Comprovação mediante no mínimo 02 (dois) atestados de capacidade técnica.', 'Dois atestados de capacidade técnica com firma reconhecida.',
                  'No máximo três atestados de capacidade técnica.', 'É vedado o somatório de atestados.', 'Não será aceita a soma das quantidades de dois ou mais atestados.',
                  'O somatório de atestados não será permitido.', 'Não se admite que a experiência seja provada pela adição de quantidades de atestados distintos.', 'Apresentar três ou mais atestados de aptidão.', 'No máximo 1 (um) atestado de capacidade técnica.'):
            with self.subTest(t):
                self.assertEqual({self.R}, c.exigidas(t))

    def test_nao_limita(self):
        for t in ('No mínimo 1 (um) atestado de capacidade técnica.', 'Um ou mais atestados de capacidade técnica.', 'Será aceito o somatório de atestados.',
                  'Será permitida a soma de atestados concomitantes.', 'Atestado em papel timbrado. 2 Atestado de capacidade técnica.',
                  '9.2 Os atestados deverão referir-se a serviços similares.', 'Não será exigido número mínimo de 3 atestados.', '3 atestado de visita técnica',
                  'Duas ou mais licitantes não poderão apresentar atestados do mesmo profissional.'):
            with self.subTest(t):
                self.assertEqual(set(), c.exigidas(t))


if __name__ == '__main__':
    unittest.main()
