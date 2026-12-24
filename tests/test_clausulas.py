"""Exigências de habilitação em quatro estados. Todas as frases são inventadas."""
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
         'Não será exigido balanço patrimonial, mas será exigido {}.',
         'Documentos de habilitação: a) {}; b) certidão de falência.', 'Apresentar {} com emissão não superior a 90 dias.',
         'Embora dispensada a caução, deverá a empresa entregar {}.', 'Nenhuma participante está dispensada de comprovar {}.',
         'Exige-se {} de todos, ficando dispensados do balanço os mais novos.',
         'Fica dispensada a garantia. A licitante apresentará {}.', 'Apresentar {}, salvo se já constar do cadastro.']
NEGA = ['Não será exigida {}.', 'Não se exige {} dos licitantes.', 'Fica dispensada a apresentação de {}.', 'É vedado exigir {} como condição de habilitação.',
        'A comprovação de {} não constitui requisito de habilitação.', 'A comprovação de {} não será exigida neste certame.',
        'A comprovação de {} fica dispensada.', 'Não serão exigidos: a) {}; b) certidão de falência.', 'Será exigido balanço patrimonial, mas não será exigida {}.',
        'Não haverá exigência de {}.', 'De nenhuma empresa será cobrada a comprovação de {}.', 'É vedado condicionar a habilitação a {}.',
        'O edital não impõe {}.', 'Torna-se desnecessária a comprovação de {}.', 'As licitantes estão isentas de comprovar {}.']
ADIA = ['Antes de iniciar os serviços, a empresa contratada comprovará {}.',
        'Será exigida somente da contratada a comprovação de {}.', 'A vencedora apresentará {} na assinatura do contrato.',
        'Após a homologação, será solicitada a comprovação de {}.', 'Na assinatura do contrato, a vencedora deverá apresentar: a) {}; b) garantia.',
        'Não será exigida na habilitação a comprovação de {}, que será cobrada antes do início da execução do contrato.']


def ler(*paginas, **outros):
    docs = [{'nome': 'Edital', 'paginas': list(paginas)}] if paginas else []
    return c.ler_edital(docs + [{'nome': k.replace('_', ' '), 'paginas': [v]} for k, v in outros.items()])


def estado(rotulo, *paginas, **outros):
    return ler(*paginas, **outros)['estados'][rotulo]['estado']


def alertas(texto):
    return {x['exigencia'] for x in ler(texto)['alertas']}


class Estados(unittest.TestCase):
    def conferir(self, modelos, certo):
        for rotulo, doc in DOCS.items():
            for m in modelos:
                with self.subTest(rotulo=rotulo, frase=m):
                    self.assertEqual(certo, estado(rotulo, m.format(doc)))

    def test_controle_positivo(self):
        self.conferir(EXIGE, c.EXIGIDO)

    def test_controle_negativo_negacao_e_dispensa(self):
        self.conferir(NEGA, c.NEGADO)

    def test_controle_negativo_adiamento(self):
        self.conferir(ADIA, c.ADIADO)

    def test_controle_sem_mencao(self):
        r = ler('Balanço patrimonial, certidão de falência e capital social compatível. Declaração de inidoneidade.')
        self.assertEqual({c.NAO_CITADO}, {x['estado'] for x in r['estados'].values()})

    def test_controle_boas_praticas_de_engenharia_nao_e_documento(self):
        self.assertEqual(c.NAO_CITADO, estado('certificado_boas_praticas', 'A manutenção seguirá as boas práticas de engenharia. Profissional atento às boas práticas do setor.'))

    def test_oracoes_opostas_na_mesma_frase(self):
        self.assertEqual({'comprovante_localizacao'}, alertas('Não será exigida certidão de protesto, porém será exigido alvará de funcionamento.'))


class DuvidaNaoViraExigencia(unittest.TestCase):
    """Incerteza vai para revisão, nunca para alerta."""
    def revisar(self, rotulo, *paginas, **outros):
        r = ler(*paginas, **outros)
        self.assertEqual(c.INCONCLUSIVO, r['estados'][rotulo]['estado'])
        self.assertEqual([], [x for x in r['alertas'] if x['exigencia'] == rotulo])
        self.assertEqual([rotulo], [x['exigencia'] for x in r['revisao'] if x['exigencia'] == rotulo])

    def test_frases_incertas(self):
        for t in ('Poderá ser exigido alvará de funcionamento.', 'Alvará de funcionamento, se for o caso.', 'O setor reúne empresas com alvará de funcionamento.',
                  'O alvará de funcionamento observará o disposto em anexo a ser publicado.', 'Fica dispensado o alvará de funcionamento para microempresas.',
                  'Será requisitado à licitante vencedora o alvará de funcionamento.'):
            with self.subTest(t):
                self.revisar('comprovante_localizacao', t)

    def test_edital_e_anexo_em_conflito(self):
        self.revisar('licenca_ambiental', '8.1. A licitante deverá apresentar licença ambiental.', Termo_de_Referência='5.2. Não será exigida licença ambiental.')

    def test_texto_cortado(self):
        self.revisar('licenca_ambiental', '8.1. Para os itens sujeitos a controle especial, a licitante deverá apresentar licença ambiental acompanhada de')


class Contexto(unittest.TestCase):
    P, A = 'certidao_protesto', 'comprovante_localizacao'

    def test_cabecalho_vale_para_a_lista(self):
        lista = '\na) balanço patrimonial;\nb) certidão de protesto de títulos;\nc) certidão de falência.'
        self.assertEqual(c.EXIGIDO, estado(self.P, '8.1. A licitante deverá apresentar:' + lista))
        self.assertEqual(c.NEGADO, estado(self.P, '8.1. Não serão exigidos:' + lista))
        self.assertEqual(c.ADIADO, estado(self.P, '8.1. Na assinatura do contrato, a contratada apresentará:' + lista))

    def test_titulo_da_secao(self):
        self.assertEqual(c.EXIGIDO, estado(self.P, 'DA HABILITAÇÃO\nCertidão de protesto de títulos'.replace('\nC', '\n8.1. C')))
        self.assertEqual(c.ADIADO, estado(self.P, 'DAS OBRIGAÇÕES DA CONTRATADA\n12.1. Apresentar certidão de protesto de títulos.'))

    def test_tabela(self):
        for celula, certo in (('Sim', c.EXIGIDO), ('Não', c.NEGADO), ('Na assinatura do contrato', c.ADIADO), ('A definir', c.INCONCLUSIVO)):
            with self.subTest(celula):
                self.assertEqual(certo, estado(self.A, f'Documento | Exigido?\nBalanço | Sim\nAlvará de funcionamento | {celula}'))

    def test_frase_seguinte(self):
        self.assertEqual(c.NEGADO, estado(self.A, '8.1. Alvará de funcionamento. Tal exigência foi suprimida.'))
        self.assertEqual(c.EXIGIDO, estado(self.A, 'A licitante apresentará alvará de funcionamento. Fica dispensado o reconhecimento de firma.'))

    def test_pergunta_e_resposta(self):
        self.assertEqual(c.NEGADO, estado(self.A, 'Pergunta: é preciso apresentar alvará de funcionamento?\nResposta: Não.'))
        self.assertEqual(c.EXIGIDO, estado(self.A, 'Pergunta: a microempresa está dispensada do alvará de funcionamento?\nResposta: Não.'))

    def test_impugnacao(self):
        t = 'Impugnação contra a exigência de alvará de funcionamento na habilitação. Decisão: {}.'
        self.assertEqual(c.EXIGIDO, estado(self.A, t.format('indeferida')))
        self.assertEqual(c.NEGADO, estado(self.A, t.format('acolhida, com exclusão do item')))

    def test_remissao_a_outro_documento(self):
        t = '8.1. Os documentos de habilitação são os listados no item 5 do Termo de Referência.'
        self.assertEqual(c.EXIGIDO, estado(self.A, t, Termo_de_Referência='5. DOCUMENTOS\n5.1. Alvará de funcionamento.'))

    def test_verbo_e_nao_e_conjuncao(self):
        self.assertEqual(c.NEGADO, estado(self.A, 'A apresentação de alvará de funcionamento é desnecessária, permanecendo obrigatória a certidão de falência.'))


class Evidencia(unittest.TestCase):
    def test_alerta_traz_trecho_literal_pagina_item_documento_e_regra(self):
        p = ['Capa', '8. HABILITAÇÃO\n8.1. A licitante deverá apresentar:\na) Certidão  negativa\nde PROTESTO;']
        (a,), = [ler(*p)['alertas']]
        self.assertEqual(('Edital', 2, '8.1 a'), (a['documento'], a['pagina'], a['item']))
        self.assertIn(a['trecho'], p[1])
        self.assertIn('PROTESTO', a['trecho'])
        self.assertTrue(a['motivo'])

    def test_sem_nome_do_documento_vai_para_revisao(self):
        r = c.ler_edital([{'paginas': ['Será exigido alvará de funcionamento.']}])
        self.assertEqual(([], 'evidencia_insuficiente'), (r['alertas'], r['revisao'][0]['motivo']))

    def test_condicao_fica_registrada(self):
        (a,), = [ler('A licitante apresentará alvará de funcionamento, exceto se já cadastrada.')['alertas']]
        self.assertIn('exceto', a['condicao'])


class Atestados(unittest.TestCase):
    R = 'n_min_max_limitacao_atestados'

    def test_limita(self):
        for t in ('Comprovação mediante no mínimo 02 (dois) atestados de capacidade técnica.', 'Dois atestados de capacidade técnica com firma reconhecida.',
                  'No máximo três atestados de capacidade técnica.', 'É vedado o somatório de atestados.', 'Não será aceita a soma das quantidades de dois ou mais atestados.',
                  'O somatório de atestados não será permitido.', 'Não se admite que a experiência seja provada pela adição de quantidades de atestados distintos.', 'Apresentar três ou mais atestados de aptidão.', 'No máximo 1 (um) atestado de capacidade técnica.'):
            with self.subTest(t):
                self.assertEqual({self.R}, alertas(t))

    def test_nao_limita(self):
        for t in ('No mínimo 1 (um) atestado de capacidade técnica.', 'Um ou mais atestados de capacidade técnica.', 'Será aceito o somatório de atestados.',
                  'Será permitida a soma de atestados concomitantes.', 'Atestado em papel timbrado. 2 Atestado de capacidade técnica.', 'É vedado limitar a quantidade de atestados.',
                  '9.2 Os atestados deverão referir-se a serviços similares.', 'Não será exigido número mínimo de 3 atestados.', '3 atestado de visita técnica',
                  'Duas ou mais licitantes não poderão apresentar atestados do mesmo profissional.'):
            with self.subTest(t):
                self.assertEqual(set(), alertas(t))

    def test_condicao_da_soma_e_registro_a_parte(self):
        r = ler('Será aceito o somatório de atestados, desde que concomitantes.')
        self.assertEqual((c.NEGADO, [], 1), (r['estados'][self.R]['estado'], r['alertas'], len(r['condicoes_de_soma'])))
        self.assertIn('desde que concomitantes', r['condicoes_de_soma'][0]['trecho'])


class RegressaoRodada2(unittest.TestCase):
    """Erros vistos na medida de 23/12/2026, com frases novas. Cada correção tem o par que não pode mudar."""
    A, K, V = 'n_min_max_limitacao_atestados', 'integralizado', 'comprovante_localizacao'

    def conferir(self, rotulo, casos):
        for certo, *docs in casos:
            with self.subTest(docs):
                self.assertEqual(certo, estado(rotulo, docs[0], **({'Termo': docs[1]} if docs[1:] else {})))

    def test_atestado_unico(self):
        self.conferir(self.A, [
            (c.EXIGIDO, 'A área mínima será demonstrada em apenas um atestado, vedada a soma de documentos.'),
            (c.EXIGIDO, 'A quantidade será provada por atestado único, defeso o cúmulo de certidões.'),
            (c.EXIGIDO, 'Pergunta: é possível somar contratos? Resposta: não; o volume deve constar de um único atestado.'),
            (c.NEGADO, 'Pergunta: é possível somar contratos? Resposta: sim; o volume não precisa constar de um único atestado.'),
            (c.EXIGIDO, 'Pergunta: podemos reunir três atestados para chegar ao total?\nResposta: não.'),
            (c.NEGADO, 'Pergunta: podemos reunir três atestados para chegar ao total?\nResposta: sim.'),
            (c.INCONCLUSIVO, 'O quantitativo virá em um único atestado, vedado o somatório.', 'Admite-se somar os atestados que a licitante possuir.')])

    def test_quantidade_em_coluna(self):
        self.conferir(self.A, [(c.EXIGIDO, 'Documento | Quantidade\nAtestado de capacidade técnica | 02 (dois)\nBalanço | 1'),
                               (c.NAO_CITADO, 'Documento | Quantidade\nAtestado de capacidade técnica | 2 vias\nBalanço | 1 via')])

    def test_impugnacao_da_vedacao_de_soma(self):
        edital = '9.1. A quantidade deverá constar de um só atestado, vedada a soma.'
        for certo, decisao in ((c.NEGADO, 'acolhida, suprimindo-se a vedação'), (c.EXIGIDO, 'rejeitada')):
            self.assertEqual(certo, estado(self.A, edital, Aviso=f'Impugnação contra o item 9.1, que veda a soma de atestados. Impugnação {decisao}.'))

    def test_capital(self):
        self.conferir(self.K, [
            (c.EXIGIDO, '9.4 Capital social integralizado mínimo de R$ 90.000,00 para habilitação. A contratada manterá essa condição.'),
            (c.ADIADO, '9.4 Capital social integralizado mínimo de R$ 90.000,00. Tal exigência será cobrada somente da contratada.'),
            (c.EXIGIDO, 'Exigência | Lote 1 | Lote 2\nCapital social integralizado | R$ 40.000 | R$ 70.000\nVisita | não | não'),
            (c.ADIADO, 'Exigência | Valor | Momento\nCapital social integralizado | R$ 40.000 | Na assinatura\nCaução | 1% | Com a proposta'),
            (c.INCONCLUSIVO, 'O contrato social deverá indicar o objeto, a sede e o capital, com a parcela integralizada.'),
            (c.EXIGIDO, 'O contrato social deverá comprovar capital integralizado mínimo de R$ 50.000,00.'),
            (c.EXIGIDO, 'As empresas farão prova, na habilitação, do capital social integralizado previsto em lei, vedada a exigência de faturamento anterior.'),
            (c.INCONCLUSIVO, '8.1. Capital social integralizado mínimo de R$ 10.000,00, comprovado na habilitação.', 'Não se estabelece capital social mínimo, integralizado ou não.')])

    def test_decisao_que_retira_um_item_e_mantem_outro(self):
        t = 'Decisão sobre a impugnação: (i) {} o pedido quanto ao item 8.4, {} o capital integralizado mínimo; (ii) {} o pedido quanto ao item 8.5, sobre visita.'
        self.assertEqual(c.NEGADO, estado(self.K, t.format('deferir', 'eliminando-se', 'indeferir')))
        self.assertEqual(c.EXIGIDO, estado(self.K, t.format('indeferir', 'conservando-se', 'deferir')))

    def test_duvida_na_abertura_e_titulo_que_dispensa(self):
        self.conferir(self.V, [
            (c.INCONCLUSIVO, 'Quando couber, a licitante apresentará alvará de funcionamento.'), (c.EXIGIDO, 'Na habilitação, a licitante apresentará alvará de funcionamento.'),
            (c.NEGADO, 'DOCUMENTOS QUE NÃO SERÃO EXIGIDOS PARA HABILITAÇÃO\n1. Balanço patrimonial\n2. Alvará de funcionamento'),
            (c.EXIGIDO, 'DOCUMENTOS EXIGIDOS PARA HABILITAÇÃO\n1. Balanço patrimonial\n2. Alvará de funcionamento')])


if __name__ == '__main__':
    unittest.main()
