import json
from types import SimpleNamespace
from unittest import TestCase

import anthropic
import httpx

import tools.leitura_ia as ia

ACHADOS = [
    {'id': 'A1', 'familia': 'preço', 'grau': 'pista', 'titulo': 'Salto de preço por unidade', 'fato': '2.158 vagas a R$ 9.265,32 em 27/02/2026 (SIGA); 4,38 vezes.',
     'raridade': '16 de 8.327 fornecedores (0,19%)', 'explicacao_legitima': 'curso diferente', 'documento': 'Termo de Referência', 'onde': 'SEI'},
    {'id': 'A2', 'familia': 'cadastro', 'grau': 'pista', 'titulo': 'Contrato fora do ramo', 'fato': 'R$ 32.684.560,13 em 2 contratos.',
     'raridade': '40 de 8.327 fornecedores (0,48%)', 'explicacao_legitima': 'CNAE secundário', 'documento': 'Atestados de capacidade técnica', 'onde': 'Receita'},
]


def caso(raiz='11111111', assinatura='a' * 40, achados=ACHADOS):
    return {'raiz': raiz, 'nome': 'ALFA LTDA', 'grau': 'padrao', 'padrao_desde': '2026-02-27', 'versao': 'v' * 12, 'achados': achados, 'refs': {}, 'assinatura': assinatura}


def resp(d=None, stop='end_turn', texto=None):
    t = texto if texto is not None else json.dumps(d)
    return SimpleNamespace(stop_reason=stop, content=[SimpleNamespace(type='text', text=t)], usage=SimpleNamespace(input_tokens=1000, output_tokens=200))


def frase(texto, achados=('A1',)):
    return {'texto': texto, 'achados': list(achados)}


BOAS = {'frases': [frase('A empresa vendeu 2.158 vagas a R$ 9.265,32 em 27/02/2026.'), frase('O salto foi de 4,38 vezes.'), frase('Pedir o Termo de Referência.', ('A1', 'A2'))]}
CONTRA = {'explicacoes': [{'achado': 'A1', 'explicacao': 'Curso com carga horária maior.', 'documento': 'Proposta da empresa'}]}


class Cliente:
    def __init__(self, *respostas):
        self.chamadas, self.respostas = [], list(respostas)
        self.messages = SimpleNamespace(create=self.create)

    def create(self, **kw):
        self.chamadas.append(kw)
        r = self.respostas.pop(0) if len(self.respostas) > 1 else self.respostas[0]
        if isinstance(r, Exception):
            raise r
        return r


class Cur:
    def __init__(self, con): self.con, self.r = con, []
    def __enter__(self): return self
    def __exit__(self, *a): return False

    def execute(self, q, p=()):
        c = self.con
        if 'INSERT INTO ia_leitura' in q:
            c.linhas[(p[0], p[1])] = p
        elif 'FROM ia_leitura' in q:
            self.r = [(r, pa, x[3], x[7]) for (r, pa), x in c.linhas.items()]
        elif 'FROM caso_historico' in q:
            self.r = [(r,) for r in c.raizes]

    def fetchall(self): return self.r


class Con:
    def __init__(self, raizes=(), linhas=None): self.raizes, self.linhas = list(raizes), linhas or {}
    def cursor(self): return Cur(self)
    def commit(self): pass
    def rollback(self): pass


def linha(c, papel, status='ok'):
    return (c['raiz'], papel, c['versao'], c['assinatura'], ia.MODELO, 'x', '2026-12-15 05:00:00', status, None, 0, 0, 0)


def rodar(cl, itens, con=None, teto=60):
    con = con or Con()
    return con, ia.processar(con, cl, itens, teto)


class TravasTest(TestCase):
    def test_numero_inventado_descarta_a_frase(self):
        t = ia.travar_redatora({'frases': [frase('Vendeu 2.158 vagas.'), frase('Vendeu 9.999 vagas.'), frase('Pedir o Termo de Referência.')]}, caso())
        self.assertEqual([f['texto'] for f in t['aceitas']], ['Vendeu 2.158 vagas.', 'Pedir o Termo de Referência.'])
        self.assertIn('número fora dos achados: 9.999', t['descartadas'][0]['motivo'][0])

    def test_palavra_proibida_e_sem_citacao(self):
        t = ia.travar_redatora({'frases': [frase('Houve Superfaturamento.'), frase('Sem achado.', ('A9',)), frase('Frase boa.')]}, caso())
        self.assertEqual(len(t['aceitas']), 1)
        self.assertEqual(len(t['descartadas']), 2)
        self.assertFalse(t['publicado'])   # 1 de 3 é menos da metade

    def test_contraditora_descarta_achado_inexistente_e_vocabulario(self):
        t = ia.travar_contra({'explicacoes': [{'achado': 'A1', 'explicacao': 'ok', 'documento': 'd'}, {'achado': 'A7', 'explicacao': 'ok', 'documento': 'd'},
                                              {'achado': 'A2', 'explicacao': 'Pode ser corrupção', 'documento': 'd'}]}, caso())
        self.assertEqual([e['achado'] for e in t['aceitas']], ['A1'])
        self.assertEqual(len(t['descartadas']), 2)

    def test_prompt_da_redatora_traz_a_ressalva_da_anotacao_e_versoes(self):
        self.assertIn('Achado de grau anotação só pode ser citado com a ressalva de que, sozinho, não é indício.', ia.SIS_REDATORA)
        self.assertEqual(ia.VERSAO_PROMPT, {'redatora': 'red-2', 'contraditora': 'con-1'})


class ProcessarTest(TestCase):
    def test_resposta_ok_grava_so_o_que_passou(self):
        c = caso()
        cl = Cliente(resp(BOAS), resp(CONTRA))
        con, res = rodar(cl, [(c, ['redatora', 'contraditora'])])
        self.assertEqual((res['ok'], res['chamadas'], res['tokens_in'], res['tokens_out']), (2, 2, 2000, 400))
        red, con_ = con.linhas[('11111111', 'redatora')], con.linhas[('11111111', 'contraditora')]
        self.assertEqual((red[7], red[5], con_[5]), ('ok', 'red-2', 'con-1'))
        self.assertEqual(json.loads(red[8])['frases'][0], frase('A empresa vendeu 2.158 vagas a R$ 9.265,32 em 27/02/2026.'))
        self.assertNotIn('motivo', red[8])
        self.assertEqual(json.loads(con_[8])['explicacoes'][0]['achado'], 'A1')
        # o modelo recebe os achados com o grau de cada um e o esforço pelo extra_body
        enviado = cl.chamadas[0]
        self.assertIn('"grau": "pista"', enviado['messages'][0]['content'])
        self.assertEqual(enviado['extra_body']['output_config']['effort'], 'medium')

    def test_recusa(self):
        con, res = rodar(Cliente(resp(stop='refusal'), resp(CONTRA)), [(caso(), ['redatora', 'contraditora'])])
        self.assertEqual((res['recusa'], res['ok']), (1, 1))
        self.assertEqual((con.linhas[('11111111', 'redatora')][7], con.linhas[('11111111', 'redatora')][8]), ('recusa', None))

    def test_json_invalido_e_fora_do_esquema_viram_erro_modelo(self):
        con, res = rodar(Cliente(resp(texto='{nao e json'), resp({'frases': 'x'})), [(caso(), ['redatora', 'contraditora'])])
        self.assertEqual(res['erro_modelo'], 2)
        self.assertEqual(con.linhas[('11111111', 'redatora')][7], 'erro_modelo')

    def test_erro_da_api_nao_derruba(self):
        req = httpx.Request('POST', 'https://api.anthropic.com/v1/messages')
        erro = anthropic.APIConnectionError(request=req)
        con, res = rodar(Cliente(erro), [(caso(), ['redatora'])])
        self.assertEqual((res['erro_modelo'], con.linhas[('11111111', 'redatora')][7]), (1, 'erro_modelo'))

    def test_frase_com_numero_inventado_e_palavra_proibida_descartadas_e_contadas(self):
        d = {'frases': [frase('Vendeu 2.158 vagas.'), frase('Vendeu 7.777 vagas.'), frase('Houve desvio.'), frase('Pedir o Termo de Referência.'), frase('O salto foi 4,38 vezes.')]}
        con, res = rodar(Cliente(resp(d)), [(caso(), ['redatora'])])
        l = con.linhas[('11111111', 'redatora')]
        self.assertEqual((l[7], l[9], len(json.loads(l[8])['frases'])), ('ok', 2, 3))
        self.assertEqual(res['descartados'], 2)

    def test_menos_da_metade_fica_travado_sem_conteudo(self):
        d = {'frases': [frase('Vendeu 2.158 vagas.'), frase('Vendeu 7.777 vagas.'), frase('Houve desvio.')]}
        con, res = rodar(Cliente(resp(d)), [(caso(), ['redatora'])])
        l = con.linhas[('11111111', 'redatora')]
        self.assertEqual((l[7], l[8], l[9], res['travado']), ('travado', None, 2, 1))

    def test_teto_de_chamadas(self):
        itens = [(caso('1111111%d' % i), ['redatora', 'contraditora']) for i in range(5)]
        cl = Cliente(resp(BOAS))
        _, res = rodar(cl, itens, teto=3)
        self.assertEqual((res['chamadas'], len(cl.chamadas)), (3, 3))

    def test_cinco_erros_seguidos_param_o_lote(self):
        itens = [(caso('1111111%d' % i), ['redatora']) for i in range(9)]
        cl = Cliente(resp(texto='lixo'))
        _, res = rodar(cl, itens)
        self.assertEqual(len(cl.chamadas), ia.ERROS_SEGUIDOS)


class FilaTest(TestCase):
    def test_assinatura_igual_nao_chama_de_novo_e_diferente_ou_sem_linha_chama(self):
        a, b, c = caso('11111111'), caso('22222222'), caso('33333333', assinatura='b' * 40)
        con = Con(['11111111', '22222222', '33333333'])
        con.linhas = {('11111111', 'redatora'): linha(a, 'redatora'), ('11111111', 'contraditora'): linha(a, 'contraditora'),
                      ('22222222', 'redatora'): linha({**b, 'assinatura': 'z' * 40}, 'redatora'),      # assinatura antiga
                      ('33333333', 'redatora'): linha(c, 'redatora'), ('33333333', 'contraditora'): linha(c, 'contraditora', 'erro_modelo')}   # erro tenta de novo
        itens = ia.fila(con, 30, exportar=lambda rs: [{'11111111': a, '22222222': b, '33333333': c}[r] for r in rs])
        self.assertEqual([(x['raiz'], p) for x, p in itens], [('22222222', ['redatora', 'contraditora']), ('33333333', ['contraditora'])])

    def test_recusa_com_mesma_assinatura_nao_volta_e_lote_limita(self):
        a = caso('11111111')
        con = Con(['11111111', '22222222', '33333333'], {('11111111', p): linha(a, p, 'recusa') for p in ia.PAPEIS})
        itens = ia.fila(con, 1, exportar=lambda rs: [caso(r) for r in rs])
        self.assertEqual([x['raiz'] for x, _ in itens], ['22222222'])

    def test_caso_sem_achados_nao_entra(self):
        itens = ia.fila(Con(['11111111']), 30, exportar=lambda rs: [caso(achados=[])])
        self.assertEqual(itens, [])

    def test_lote_so_pega_padrao_vigente(self):
        """O SQL do lote exige padrao_ate nulo: o padrão encerrado não gasta chamada de IA."""
        con = Con(['11111111'])
        con.sqls = []
        orig = Cur.execute
        Cur.execute = lambda self, q, p=(): (con.sqls.append(q), orig(self, q, p))[1]
        try:
            ia.padroes(con)
        finally:
            Cur.execute = orig
        self.assertIn('padrao_ate IS NULL', con.sqls[0])
