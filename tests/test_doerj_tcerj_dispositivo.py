import json
import re
import os
from types import SimpleNamespace
from unittest import TestCase
from unittest.mock import patch

import anthropic
import fitz
import httpx

import tools.doerj_tcerj_dispositivo as d

GUID = '39b0283a-95d5-43fa-b774-164adbb3de35'
CNPJ = '11111111000111'
TEXTO = ('Processo 1-1/2024. Responsável: Fulano, CPF 123.456.789-09. Transcrição: III – pela CITAÇÃO da empresa Y. '
         'Assim, por estar DE ACORDO com o parecer, VOTO: I – Pela CITAÇÃO da EMPRESA X, CNPJ 11.111.111/0001-11, e de Beltrano, CPF 987.654.321-00; II – ciência.')
BOA = {'papel': 'destinataria', 'confianca': 'alta',
       'medidas': [{'medida': 'citacao', 'resultado': 'proposta', 'dirigida_a': 'empresa', 'trecho': 'Pela CITAÇÃO da EMPRESA X'}]}


def pdf_de(texto):
    doc = fitz.open()
    doc.new_page().insert_textbox(fitz.Rect(20, 20, 580, 800), texto, fontsize=8)
    return doc.tobytes()


def par(raiz, cnpj=None):
    return (GUID, raiz, cnpj, '1-1/2024', 1, 1, 2024, 'REPRESENTAÇÃO')


class Cur:
    def __init__(self, con): self.con, self.lastrowid, self.r = con, None, None
    def __enter__(self): return self
    def __exit__(self, *a): return False
    def execute(self, q, p=()):
        c = self.con
        c.sqls.append((q, p))
        if 'FROM tcerj_documento WHERE guid' in q:
            x = c.docs.get(p[0])
            self.r = x and (x['status'], x['dispositivo'], x['dispositivo_pos'], x['caracteres'])
        elif 'INSERT INTO tcerj_documento' in q:
            c.docs[p[0]] = dict(zip(d.COLUNAS_DOC, p))
        elif 'INSERT INTO tcerj_leitura' in q:
            c.leituras.append(p)
            self.lastrowid = len(c.leituras)
    def executemany(self, q, p): self.con.sqls.append((q, p)); self.con.eventos.extend(p)
    def fetchone(self): return self.r
    def fetchall(self): return []


class Con:
    def __init__(self): self.sqls, self.docs, self.leituras, self.eventos = [], {}, [], []
    def cursor(self): return Cur(self)
    def commit(self): pass
    def rollback(self): pass


class Cliente:
    """messages.create devolve o que a fila de respostas mandar; guarda as chamadas."""
    def __init__(self, *respostas):
        self.chamadas, self.respostas = [], list(respostas)
        self.messages = SimpleNamespace(create=self.create)
    def create(self, **kw):
        self.chamadas.append(kw)
        r = self.respostas.pop(0) if len(self.respostas) > 1 else self.respostas[0]
        if isinstance(r, Exception):
            raise r
        return r


def resp(texto=None, stop='end_turn'):
    return SimpleNamespace(stop_reason=stop, content=[SimpleNamespace(type='text', text=texto)] if texto is not None else [],
                           usage=SimpleNamespace(input_tokens=1000, output_tokens=200))


def boa():
    return resp(json.dumps(BOA))


class DispositivoTest(TestCase):
    def test_localizar_ultima_ancora_depois_de_transcricao(self):
        t = ('Decisão anterior: III – pela CITAÇÃO da empresa X para defesa. Assim, por estar DE ACORDO com o parecer, fica decidido.\n'
             'Ante o exposto, mantenho. Assim, por estar DE ACORDO com o Ministério Público, I – INDEFIRO o pedido.')
        n = re.sub(r'\s+', ' ', t)
        self.assertEqual(d.localizar_dispositivo(t), n.rfind('Assim, por estar'))

    def test_localizar_voto_decisao_monocratica_e_sem_ancora(self):
        self.assertEqual(d.localizar_dispositivo('relatório longo VOTO: I – x'), len('relatório longo '))
        self.assertEqual(d.localizar_dispositivo('relatório\nDECISÃO MONOCRÁTICA: dispõe'), len('relatório '))
        self.assertIsNone(d.localizar_dispositivo('texto sem nenhuma das marcas do dispositivo'))

    def test_validar_resposta(self):
        self.assertTrue(d.validar_resposta(BOA))
        self.assertTrue(d.validar_resposta({**BOA, 'medidas': []}))
        ruim = {**BOA, 'medidas': [{**BOA['medidas'][0], 'medida': 'inventada'}]}
        self.assertFalse(d.validar_resposta(ruim))
        self.assertFalse(d.validar_resposta({'papel': 'ausente', 'confianca': 'alta'}))                     # chave faltando
        self.assertFalse(d.validar_resposta({**BOA, 'extra': 1}))
        self.assertFalse(d.validar_resposta({**BOA, 'medidas': {'medida': 'citacao'}}))                     # não é lista
        self.assertFalse(d.validar_resposta({**BOA, 'papel': 'dona'}))
        self.assertFalse(d.validar_resposta({**BOA, 'medidas': [{k: v for k, v in BOA['medidas'][0].items() if k != 'trecho'}]}))
        self.assertFalse(d.validar_resposta([BOA]))

    def test_contexto_da_empresa(self):
        t = 'x' * 300 + ' CNPJ 11.111.111/0001-11 ' + 'y' * 100
        c = d.contexto_da_empresa(t, CNPJ, '11111111')
        self.assertEqual((len(c), '11.111.111/0001-11' in c), (260, True))
        self.assertEqual(d.contexto_da_empresa('abc 11.111.111 def', None, '11111111'), 'abc 11.111.111 def')   # pela raiz
        self.assertEqual(d.contexto_da_empresa('abc 11.111.111 def', CNPJ, '11111111'), 'abc 11.111.111 def')   # CNPJ completo não achado: cai na raiz
        self.assertEqual(d.contexto_da_empresa('nada aqui', CNPJ, '11111111'), '')

    def test_pedido_no_formato_validado(self):
        self.assertEqual(d.montar_pedido('11.111.111/0001-11', 'ctx', 'NAT', 'DISP'),
                         'Empresa: CNPJ 11.111.111/0001-11. Como ela aparece no documento: «ctx»\nNatureza do processo: NAT\n\nDispositivo:\n<dispositivo>\nDISP\n</dispositivo>')

    def test_ler_recusa_json_invalido_e_erro_da_api(self):
        self.assertEqual(d.ler(Cliente(resp(stop='refusal')), 'p')[0], 'recusa')
        self.assertEqual(d.ler(Cliente(resp('não é json')), 'p')[0], 'erro_modelo')
        self.assertEqual(d.ler(Cliente(resp(json.dumps({'papel': 'x'}))), 'p')[0], 'erro_modelo')
        st, dd, tin, tout, bruto = d.ler(Cliente(boa()), 'p')
        self.assertEqual((st, dd, tin, tout), ('ok', BOA, 1000, 200))
        erro = anthropic.APIConnectionError(request=httpx.Request('POST', 'http://x'))
        self.assertEqual(d.ler(Cliente(erro), 'p')[0], 'erro_modelo')

    def test_ler_chama_com_modelo_esquema_em_extra_body(self):
        c = Cliente(boa())
        d.ler(c, 'pedido')
        [kw] = c.chamadas
        self.assertEqual((kw['model'], kw['max_tokens'], kw['system']), ('claude-opus-5-5', 16000, d.SISTEMA))
        self.assertEqual(kw['extra_body']['output_config']['format'], {'type': 'json_schema', 'schema': d.SCHEMA})

    def test_extrair_texto(self):
        texto, paginas = d.extrair_texto(pdf_de(TEXTO))
        self.assertEqual(paginas, 1)
        self.assertIn('VOTO:', texto)

    def test_fluxo_completo_mascara_cpf_e_nao_baixa_de_novo(self):
        con, cli = Con(), Cliente(boa())
        with patch.object(d, 'baixar_pdf', return_value=pdf_de(TEXTO)) as bx:
            res = d.processar(con, cli, [par('11111111', CNPJ), par('22222222')], 100, 60)
            self.assertEqual(bx.call_count, 1)                       # duas raízes, um GUID, um download
            d.processar(con, Cliente(boa()), [par('11111111', CNPJ)], 100, 60)
            self.assertEqual(bx.call_count, 1)                       # segunda execução reutiliza o dispositivo gravado
        self.assertEqual((res['leituras_ok'], res['documentos']), (2, 1))
        self.assertEqual(len(cli.chamadas), 2)
        enviado = cli.chamadas[0]['messages'][0]['content']
        self.assertIn('VOTO:', enviado)
        self.assertNotIn('123.456.789-09', enviado)
        self.assertNotIn('987.654.321-00', enviado)
        self.assertIn('***456789**', enviado)
        self.assertIn('CNPJ 11.111.111/0001-11. Como ela aparece', enviado)
        self.assertIn('EMPRESA X, CNPJ 11.111.111/0001-11', enviado)   # contexto da empresa
        doc = con.docs[GUID]
        self.assertEqual((doc['status'], doc['versao_extrator'], doc['paginas']), ('ok', d.VERSAO_EXTRATOR, 1))
        self.assertEqual(len(doc['sha256']), 64)
        self.assertNotIn('123.456.789-09', doc['dispositivo'])
        self.assertTrue(doc['dispositivo'].startswith('VOTO:'))
        self.assertEqual(len(con.leituras), 3)                      # 2 + 1 da segunda execução
        self.assertEqual(con.leituras[0][2:4], ('claude-opus-5-5', d.VERSAO_PROMPT))
        self.assertEqual(len(con.eventos), 3)
        self.assertEqual(con.eventos[0][3:], ('citacao', 'proposta', 'empresa', 'Pela CITAÇÃO da EMPRESA X'))
        self.assertEqual((res['tokens_entrada'], res['tokens_saida']), (2000, 400))

    def test_segunda_raiz_do_mesmo_guid_com_documento_ja_gravado_nao_baixa(self):
        con = Con()
        con.docs[GUID] = {'status': 'ok', 'dispositivo': 'VOTO: I – CITAÇÃO da EMPRESA X, CNPJ 11.111.111/0001-11', 'dispositivo_pos': 5, 'caracteres': 99}
        with patch.object(d, 'baixar_pdf', side_effect=AssertionError('não deveria baixar')):
            res = d.processar(con, Cliente(boa()), [par('11111111', CNPJ)], 100, 60)
        self.assertEqual((res['leituras_ok'], res['reutilizados']), (1, 1))

    def test_recusa_nao_grava_evento(self):
        con = Con()
        with patch.object(d, 'baixar_pdf', return_value=pdf_de(TEXTO)):
            res = d.processar(con, Cliente(resp(stop='refusal')), [par('11111111', CNPJ)], 100, 60)
        self.assertEqual((res['recusas'], con.eventos, con.leituras[0][5]), (1, [], 'recusa'))

    def test_resposta_invalida_vira_erro_modelo(self):
        con = Con()
        with patch.object(d, 'baixar_pdf', return_value=pdf_de(TEXTO)):
            res = d.processar(con, Cliente(resp('{"papel":"destinataria"}')), [par('11111111', CNPJ)], 100, 60)
        self.assertEqual((res['erros_modelo'], con.eventos, con.leituras[0][5]), (1, [], 'erro_modelo'))

    def test_cinco_erros_seguidos_param_o_lote(self):
        con, cli = Con(), Cliente(resp('lixo'))
        pares = [(f'{i:08d}-0000-0000-0000-000000000000', f'{i:08d}', None, '1-1/2024', 1, 1, 2024, 'X') for i in range(8)]
        with patch.object(d, 'baixar_pdf', return_value=pdf_de(TEXTO)):
            res = d.processar(con, cli, pares, 100, 60)
        self.assertEqual((res['erros_modelo'], len(cli.chamadas)), (5, 5))

    def test_teto_de_chamadas(self):
        cli = Cliente(boa())
        with patch.object(d, 'baixar_pdf', return_value=pdf_de(TEXTO)):
            res = d.processar(Con(), cli, [par('11111111', CNPJ), par('22222222'), par('33333333')], 2, 60)
        self.assertEqual((res['leituras_ok'], len(cli.chamadas)), (2, 2))

    def test_pdf_ruim_e_sem_dispositivo_nao_chamam_o_modelo(self):
        for pdf, estado in ((None, 'erro_pdf'), (b'%PDF-1.4 lixo' * 200, 'erro_pdf'), (pdf_de('texto sem as marcas do dispositivo'), 'sem_dispositivo'),
                            (pdf_de('VOTO: ' + 'palavra ' * 300), 'dispositivo_longo')):
            con, cli = Con(), Cliente(boa())
            with patch.object(d, 'baixar_pdf', return_value=pdf), patch.object(d, 'MAX_DISPOSITIVO', 100):
                res = d.processar(con, cli, [par('11111111', CNPJ)], 100, 60)
            self.assertEqual((con.docs[GUID]['status'], cli.chamadas, con.leituras), (estado, [], []), estado)
            self.assertEqual(res['sem_pdf_ou_dispositivo'], 1)

    def test_simular_nao_chama_nem_grava(self):
        con, cli = Con(), Cliente(boa())
        with patch.object(d, 'baixar_pdf', return_value=pdf_de(TEXTO)), patch('builtins.print') as pr:
            d.processar(con, cli, [par('11111111', CNPJ)], 100, 60, simular=True)
        self.assertEqual((cli.chamadas, con.docs, con.leituras), ([], {}, []))
        self.assertIn(GUID, pr.call_args[0][0])

    def test_fila_ordena_por_medida_e_data_e_filtra_versao(self):
        con = Con()
        d.fila(con, 50, [GUID])
        [(q, p)] = con.sqls
        self.assertIn("ORDER BY (v.medida <> 'mencao') DESC, v.data DESC LIMIT", q)
        self.assertIn('l.versao_prompt = %s', q)
        self.assertEqual(p, (d.VERSAO_PROMPT, d.VERSAO_EXTRATOR, GUID, 50))

    def test_sem_chave_sai_com_zero_sem_abrir_o_banco(self):
        with patch.dict(os.environ, {}, clear=False), patch('sys.argv', ['x', '--ler']), patch.object(d, 'ligar', side_effect=AssertionError('banco')):
            os.environ.pop('ANTHROPIC_API_KEY', None)
            self.assertEqual(d.main(), 0)

    def test_baixar_pdf_exige_assinatura_e_tamanho(self):
        class R:
            def __init__(self, corpo, status=200): self.corpo, self.status = corpo, status
            def __enter__(self): return self
            def __exit__(self, *a): return False
            def read(self): return self.corpo
        pdf = b'%PDF-1.7' + b'x' * 2000
        with patch.object(d, 'PAUSA', 0):
            for corpo, status, ok in ((pdf, 200, True), (b'Erro.', 200, False), (b'', 200, False), (b'<html>' + b'x' * 2000, 200, False),
                                      (b'%PDF-1.7 curto', 200, False), (pdf, 404, False)):
                with patch('urllib.request.urlopen', return_value=R(corpo, status)):
                    self.assertEqual(d.baixar_pdf(1, 2, 2024, GUID) is not None, ok, (corpo[:8], status))
            with patch('urllib.request.urlopen', side_effect=OSError('rede')):
                self.assertIsNone(d.baixar_pdf(1, 2, 2024, GUID))


class ChaveArquivo(TestCase):
    def test_le_chave_do_arquivo_sem_cr_e_nao_sobrescreve(self):
        import tempfile
        with tempfile.TemporaryDirectory() as tmp:
            arq = os.path.join(tmp, 'anthropic.env')
            with open(arq, 'w', encoding='utf-8', newline='') as f:
                f.write('export ANTHROPIC_API_KEY=chave-de-teste\r\n')
            with patch.dict(os.environ, {}, clear=True):
                d.carregar_chave(arq)
                self.assertEqual(os.environ['ANTHROPIC_API_KEY'], 'chave-de-teste')
            with patch.dict(os.environ, {'ANTHROPIC_API_KEY': 'ja-tinha'}, clear=True):
                d.carregar_chave(arq)
                self.assertEqual(os.environ['ANTHROPIC_API_KEY'], 'ja-tinha')
            with patch.dict(os.environ, {}, clear=True):
                d.carregar_chave(os.path.join(tmp, 'nao-existe'))
                self.assertNotIn('ANTHROPIC_API_KEY', os.environ)

    def test_falha_do_banco_nao_derruba_o_cron(self):
        with patch.dict(os.environ, {'ANTHROPIC_API_KEY': 'x'}), patch.object(d, 'ligar', side_effect=RuntimeError('banco fora')), \
                patch('sys.argv', ['x', '--ler']):
            self.assertEqual(d.main(), 0)
