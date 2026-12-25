"""Modo sombra pela linha de comando de verdade, com editais inventados. Nenhum órgão, empresa ou edital destes existe."""
import hashlib
import json
import os
import re
import subprocess
import sys
import tempfile
import time
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
CLI = RAIZ / 'sombra' / 'avaliar.py'
EXIGE = '8.3. As licitantes apresentarão, para habilitação, certidão negativa de protesto de títulos da comarca de sua sede.'
RETIRA = 'Fica suprimido o item 8.3 do edital para todas as licitantes, dispensada a certidão de protesto em qualquer fase.'
sha = lambda b: hashlib.sha256(b).hexdigest()  # noqa: E731


def retrato(pasta: Path) -> dict:
    return {str(p.relative_to(pasta)): sha(p.read_bytes()) for p in pasta.rglob('*') if p.is_file() and '__pycache__' not in p.parts}


class Base(unittest.TestCase):
    def setUp(self):
        t = tempfile.TemporaryDirectory()
        self.addCleanup(t.cleanup)
        self.t = Path(os.path.realpath(t.name))
        self.entrada, self.saida = self.t / 'entrada', self.t / 'saida'
        self.entrada.mkdir()

    def edital(self, id_, *textos, sufixo='.txt'):
        docs = []
        for n, x in enumerate(textos, 1):
            b = x if isinstance(x, bytes) else x.encode()
            nome = f'{id_}-{n}{sufixo}'
            (self.entrada / nome).write_bytes(b)
            docs.append({'id': f'D{n}', 'nome': f'Documento {n}', 'arquivo': nome, 'fonte': 'sintetico', 'versao': '1', 'sha256': sha(b)})
        return {'id': id_, 'fonte': 'sintetico', 'versao': '1', 'documentos': docs}

    def manifesto(self, *editais, natureza='sintetico'):
        self.m = self.entrada / 'manifesto.json'
        self.m.write_text(json.dumps({'contrato': 'lupalegal-sombra-manifesto/1', 'natureza': natureza, 'editais': editais}), encoding='utf-8')

    def rodar(self, *extra, codigo=0, **env):
        amb = {**os.environ, 'LUPALEGAL_SOMBRA': '1', 'PYTHONIOENCODING': 'utf-8', **env}
        r = subprocess.run([sys.executable, str(CLI), '--manifesto', str(self.m), '--saida', str(self.saida), *extra], env=amb,
                           capture_output=True, encoding='utf-8', timeout=60)
        self.assertEqual(codigo, r.returncode, r.stdout + r.stderr)
        self.tela = r.stdout + r.stderr
        rel = list((self.saida / 'relatorios').glob('*.json')) if codigo == 0 else []
        return json.loads(rel[0].read_text(encoding='utf-8')) if rel else None

    def pacotes(self):
        return {p.stem: json.loads(p.read_text(encoding='utf-8')) for p in (self.saida / 'pacotes').glob('*.json')}

    def responder(self, sha_=None, familias=None, bruto=None, **troca):
        """Deixa um parecer: por padrão NAO_CITADO em tudo que foi pedido, menos no que vier em familias."""
        for s, p in self.pacotes().items():
            itens = [{'familia': f, 'classe': 'NAO_CITADO', 'citacoes': [], 'refutacao': 'Menção em anexo não lido.'} | (familias or {}).get(f, {})
                     for f in p['conteudo']['familias']]
            r = {'contrato': 'lupalegal-sombra-parecer/1', 'pacote': sha_ or s, 'itens': itens, **troca}
            destino = self.saida / 'pareceres' / f'{s}.json'
            destino.write_text(bruto(r) if bruto else json.dumps(r), encoding='utf-8')
            if os.name == 'posix': destino.chmod(0o600)

    def pr(self, rel, n=0):
        return rel['editais'][n]['familias']['PR']


def cita(trecho, doc='D1', pagina=1):
    return {'documento': doc, 'pagina': pagina, 'trecho': trecho}


def E(*c):
    return {'PR': {'classe': 'E', 'citacoes': list(c)}}


class FluxoTest(Base):
    def test_pendente_concluido_e_rodar_de_novo_da_o_mesmo_relatorio(self):
        self.manifesto(self.edital('A', EXIGE))
        r = self.rodar()
        self.assertEqual('pendente', self.pr(r)['candidato']['situacao'])
        self.assertIsNone(self.pr(r)['candidato']['manteria_alerta'])
        self.assertEqual(1, r['por_familia']['PR']['alertas_referencia_sem_decisao'])
        self.assertEqual(0, r['por_familia']['PR']['alertas_referencia_comparaveis'])
        self.assertTrue(self.pr(r)['referencia']['alerta'])
        self.responder(familias=E(cita(EXIGE)))
        r = self.rodar()
        c = self.pr(r)['candidato']
        self.assertTrue(c['manteria_alerta'])
        self.assertEqual({'inicio': 0, 'fim': len(EXIGE), 'sha256': sha(EXIGE.encode())}, c['citacoes'][0]['lugar'])
        self.assertEqual([], self.pr(r)['conferir'])
        antes = retrato(self.saida)
        self.assertEqual(r, self.rodar())
        depois = retrato(self.saida)
        self.assertEqual({k: v for k, v in antes.items() if k != 'execucoes.jsonl'}, {k: v for k, v in depois.items() if k != 'execucoes.jsonl'})
        self.assertEqual(3, len((self.saida / 'execucoes.jsonl').read_text().splitlines()))

    def test_tela_so_tem_contagem(self):
        self.manifesto(self.edital('EDITAL-SEGREDO', EXIGE))
        self.rodar()
        self.assertNotIn('EDITAL-SEGREDO', self.tela)
        self.assertNotIn('protesto', self.tela)

    def test_pacote_nao_conta_o_que_a_referencia_achou(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        b = json.dumps(list(self.pacotes().values()))
        for x in ('alerta', 'EXIGIDO', 'selecionada', 'motivo'):
            self.assertNotIn(x, b)

    def test_selecao_congelada(self):
        """Um documento negado não é selecionado; com dois documentos, tudo é."""
        self.manifesto(self.edital('A', RETIRA.replace('Fica', 'Item 1. Fica')), self.edital('B', EXIGE, RETIRA))
        r = self.rodar()
        self.assertEqual('NEGADO', self.pr(r)['referencia']['estado'])
        self.assertEqual(([], 'nao_selecionada'), (self.pr(r)['selecionada'], self.pr(r)['candidato']['situacao']))
        self.assertTrue(all('mais_de_um_documento' in f['selecionada'] for f in r['editais'][1]['familias'].values()))
        self.assertEqual((2, 1), (r['por_familia']['PR']['lidas'], r['por_familia']['PR']['selecionadas']))

    def test_discordancia_abstencao_e_exigencia_nova_vao_para_a_fila_sem_criar_alerta(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.responder(familias={'PR': {'classe': 'I', 'citacoes': [cita(EXIGE)]}, 'LA': {'classe': 'E', 'citacoes': [cita(EXIGE)]}})
        r = self.rodar()
        self.assertFalse(self.pr(r)['candidato']['manteria_alerta'])
        self.assertTrue(self.pr(r)['referencia']['alerta'], 'a leitura da referência é relatada como estava')
        self.assertEqual(['revisor_absteve', 'leituras_discordam'], self.pr(r)['conferir'])
        la = r['editais'][0]['familias']['LA']
        self.assertEqual((False, False), (la['referencia']['alerta'], la['candidato']['manteria_alerta']))
        self.assertIn('exigencia_sem_alerta_da_referencia', la['conferir'])

    def test_uso_declarado_e_tempo_do_revisor(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.responder(familias=E(cita(EXIGE)))
        s = next(iter(self.pacotes()))
        uso = {'modelo': 'inventado', 'segundos': 12.5, 'tokens_entrada': 100, 'tokens_saida': None}
        arquivo_uso = self.saida / 'pareceres' / f'{s}.uso.json'
        arquivo_uso.write_text(json.dumps(uso))
        if os.name == 'posix': arquivo_uso.chmod(0o600)
        self.assertEqual('concluido', self.pr(self.rodar())['candidato']['situacao'])
        ultima = json.loads((self.saida / 'execucoes.jsonl').read_text().splitlines()[-1])
        self.assertEqual(uso, ultima['editais'][0]['revisor_declarado'])
        (self.saida / 'pareceres' / f'{s}.uso.json').write_text(json.dumps({**uso, 'segundos': 9999}))
        self.assertEqual('tempo_do_revisor', self.pr(self.rodar())['candidato']['motivo'])

    def test_sem_resposta_no_prazo_vira_falha(self):
        self.manifesto(self.edital('A', EXIGE))
        r = self.rodar('--prazo-horas', '0')
        self.assertEqual(('falha', 'sem_parecer_no_prazo'), (self.pr(r)['candidato']['situacao'], self.pr(r)['candidato']['motivo']))
        self.assertEqual(['falha_do_revisor'], self.pr(r)['conferir'])

    def test_parecer_trocado_depois_de_lido_e_recusado(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.responder(familias=E(cita(EXIGE)))
        self.rodar()
        self.responder()
        self.assertEqual('parecer_trocado_depois_de_lido', self.pr(self.rodar())['candidato']['motivo'])


    def test_parecer_removido_nao_apaga_recibo_nem_permite_substituicao(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.responder(familias=E(cita(EXIGE)))
        original = self.rodar()
        for p in (self.saida / 'pareceres').glob('*.json'):
            p.unlink()
        r = self.rodar()
        self.assertEqual('parecer_ausente_depois_de_lido', self.pr(r)['candidato']['motivo'])
        self.assertEqual(original['editais'][0]['parecer_sha256'], r['editais'][0]['parecer_sha256'])
        self.responder()
        # A recusa segue valendo mesmo se o relatório derivado tiver sido removido.
        for p in (self.saida / 'relatorios').glob('*.json'):
            p.unlink()
        r = self.rodar()
        self.assertEqual('parecer_trocado_depois_de_lido', self.pr(r)['candidato']['motivo'])
        self.assertIsNone(self.pr(r)['candidato']['manteria_alerta'])

    def test_parecer_grande_persiste_recusa_sem_hash_falso(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.responder(bruto=lambda r: 'x' * 64001)
        r = self.rodar()
        self.assertEqual('parecer_invalido_ou_acima_do_limite', self.pr(r)['candidato']['motivo'])
        self.assertIsNone(r['editais'][0]['parecer_sha256'])
        self.assertTrue(r['editais'][0]['parecer_recebido_invalido'])
        self.responder(familias=E(cita(EXIGE)))
        self.assertIsNone(self.pr(self.rodar())['candidato']['manteria_alerta'])
        for p in (self.saida / 'recebidos').glob('*.json'):
            p.unlink()
        self.assertEqual('recibo_ausente_de_leitura_anterior', self.pr(self.rodar())['candidato']['motivo'])

    def test_recibo_e_emissao_grandes_recusados(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.responder(familias=E(cita(EXIGE)))
        self.rodar()
        recibo = next((self.saida / 'recebidos').glob('*.json'))
        original = recibo.read_bytes()
        recibo.write_bytes(b'x' * 64001)
        falha = self.rodar()
        self.assertEqual('recibo_invalido', self.pr(falha)['candidato']['motivo'])
        self.assertEqual(json.loads(original)['sha256'], falha['editais'][0]['parecer_sha256'])
        recibo.unlink()
        self.assertEqual('recibo_ausente_de_leitura_anterior', self.pr(self.rodar())['candidato']['motivo'])
        recibo.write_bytes(original)
        if os.name == 'posix': recibo.chmod(0o600)
        next((self.saida / 'emitidos').glob('*.json')).write_bytes(b'x' * 64001)
        self.assertEqual('emissao_ou_pacote_invalido', self.pr(self.rodar())['candidato']['motivo'])

    def test_relatorio_grande_ou_invalido_nao_e_sobrescrito(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        rel = next((self.saida / 'relatorios').glob('*.json'))
        for dados in (b'{}', b'x' * 10000001):
            rel.write_bytes(dados)
            self.rodar(codigo=2)
            self.assertEqual(dados, rel.read_bytes())

    def test_parecer_tardio_nao_e_decisao_e_recibo_persiste(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        for p in (self.saida / 'emitidos').glob('*.json'):
            emissao = json.loads(p.read_text())
            p.write_text(json.dumps({**emissao, 'emitido_em': time.time() - 73*3600}))
        # mtime recente do pacote não reinicia o prazo registrado.
        self.responder(familias=E(cita(EXIGE)))
        r = self.rodar()
        self.assertEqual('sem_parecer_no_prazo', self.pr(r)['candidato']['motivo'])
        self.assertIsNone(self.pr(r)['candidato']['manteria_alerta'])
        self.assertEqual(1, len(list((self.saida / 'recebidos').glob('*.json'))))


class ParecerTest(Base):
    def setUp(self):
        super().setUp()
        self.manifesto(self.edital('A', EXIGE + '\nPrazo de dez dias.\nPrazo de dez dias.\fSegunda página, sem nada a exigir.', RETIRA))
        self.rodar()

    def motivo(self, **k):
        for pasta in ('relatorios', 'recebidos'):
            for p in (self.saida / pasta).glob('*.json'):
                p.unlink()                  # fixtures isoladas: cada subteste reinicia completamente
        self.responder(**k)
        r = self.rodar()
        self.assertFalse(self.pr(r)['candidato']['manteria_alerta'])
        self.assertIn('falha_do_revisor', self.pr(r)['conferir'])
        return self.pr(r)['candidato']['motivo']

    def test_citacoes_recusadas(self):
        for nome, itens in {
            'citacao_nao_literal': E(cita(EXIGE.replace('sede', 'filial'))),
            'citacao_ambigua': E(cita('Prazo de dez dias.')),
            'citacao_difere_no_espaco': E(cita(EXIGE.replace(' de sua', '  de sua'))),
            'citacao_de_pagina_invalida': E(cita(EXIGE, pagina=9)),
            'citacao_de_outro_documento': E(cita(EXIGE, doc='D7')),
            'citacao_curta_ou_longa': E(cita('8.3.')),
            'citacao_repetida_ou_demais': E(cita(EXIGE), cita(EXIGE)),
            'citacao_faltando_ou_sobrando': E(),
        }.items():
            with self.subTest(nome):
                self.assertEqual(nome, self.motivo(familias=itens))
        with self.subTest('página zero, e trecho da página ao lado'):
            self.assertEqual('citacao_de_pagina_invalida', self.motivo(familias=E(cita(EXIGE, pagina=0))))
            self.assertEqual('citacao_nao_literal', self.motivo(familias=E(cita(EXIGE, pagina=2))))
        with self.subTest('NAO_CITADO com citação'):
            self.assertEqual('citacao_faltando_ou_sobrando', self.motivo(familias={'PR': {'citacoes': [cita(EXIGE)]}}))

    def test_forma_errada_derruba_o_parecer_inteiro(self):
        ok = json.dumps
        casos = {
            'texto em volta': lambda r: 'Segue: ' + ok(r),
            'bloco de código': lambda r: f'```json\n{ok(r)}\n```',
            'cortado': lambda r: ok(r)[:-5],
            'vazio': lambda r: '',
            'chave repetida': lambda r: ok(r)[:-1] + ', "pacote": "x"}',
            'campo a mais': lambda r: ok({**r, 'nota': 1}),
            'NaN': lambda r: ok({**r, 'itens': float('nan')}),
            'família omitida': lambda r: ok({**r, 'itens': r['itens'][1:]}),
            'família repetida': lambda r: ok({**r, 'itens': r['itens'] + r['itens'][:1]}),
            'classe inventada': lambda r: ok({**r, 'itens': [{**i, 'classe': 'IRREGULAR'} for i in r['itens']]}),
            'classe que não é texto': lambda r: ok({**r, 'itens': [{**i, 'classe': []} for i in r['itens']]}),
            'página booleana': lambda r: ok({**r, 'itens': [{**i, 'citacoes': [cita(EXIGE, pagina=True)]} for i in r['itens']]}),
            'aninhado': lambda r: '[' * 30000,
            'grande demais': lambda r: ok(r) + ' ' * 70000,
        }
        for nome, bruto in casos.items():
            with self.subTest(nome):
                self.assertEqual('parecer_invalido_ou_acima_do_limite' if nome == 'grande demais' else 'parecer_malformado', self.motivo(bruto=bruto))
        with self.subTest('parecer de outro pacote'):
            self.assertEqual('parecer_malformado', self.motivo(sha_='0' * 64))


class EntradaTest(Base):
    def recusa(self, *extra):
        self.rodar(*extra, codigo=2)
        self.assertFalse((self.saida / 'relatorios').exists() and any((self.saida / 'relatorios').iterdir()))

    def test_manifesto_recusado(self):
        a, b = self.edital('A', EXIGE), self.edital('B', RETIRA)
        fora = self.t / 'fora.txt'
        fora.write_text(EXIGE, encoding='utf-8')
        doc = a['documentos'][0]
        for nome, eds in {
            'id repetido': [a, {**b, 'id': ' a '}],
            'documento repetido': [a, {**a, 'id': 'C'}],
            'fora da pasta': [{**a, 'documentos': [{**doc, 'arquivo': '../fora.txt'}]}],
            'caminho absoluto': [{**a, 'documentos': [{**doc, 'arquivo': str(fora)}]}],
            'campo a mais': [{**a, 'nota': 1}],
            'sem versão': [{**a, 'versao': ' '}],
            'editais demais': [{**a, 'id': str(n)} for n in range(6)],
            'nenhum': [],
        }.items():
            with self.subTest(nome):
                self.manifesto(*eds)
                self.recusa()

    def test_manifesto_grande_recusado(self):
        self.manifesto(self.edital('A', EXIGE))
        self.m.write_bytes(b'x' * 64001)
        self.recusa()

    def test_documento_publico_exige_exclusoes_e_fonte_oficial(self):
        # All IDs and files are invented. Do not use real material.
        a = self.edital('FICTICIO', EXIGE)
        a['id'] = '00000000000000-1-000060/2026'
        a['fonte'] = a['documentos'][0]['fonte'] = 'https://exemplo.gov.br/edital/1'
        self.manifesto(a, natureza='publico')
        self.recusa()
        lista = self.t / 'exclusoes.txt'
        hashes = [sha(f'reservado-sintetico-{x}'.encode()) for x in range(45)]
        lista.write_text('\n'.join(hashes) + '\n')
        self.recusa('--exclusoes', str(lista))
        def atestar():
            b=self.m.read_bytes()
            c={'contrato':'lupalegal-sombra-custodia/3',
                'origem':{k:sha(k.encode()) for k in ('amostra_sha256','desenvolvimento_sha256','inventario_documental_sha256','inventario_documental_desenvolvimento_sha256')},
                'reservados_ids':hashes,'desenvolvimento_ids':[sha(f'dev-{x}'.encode()) for x in range(14)],
                'documentos_sha256':[sha(f'doc-reservado-{x}'.encode()) for x in range(45)],
                'documentos_desenvolvimento_sha256':[sha(f'doc-dev-{x}'.encode()) for x in range(14)],
                'grupos_reservados':[{'id_sha256':h,'documentos_sha256':[sha(f'doc-reservado-{i}'.encode())],'papel':'titular' if i<30 else 'reserva'} for i,h in enumerate(hashes)],
                'grupos_desenvolvimento':[{'id_sha256':sha(f'dev-{i}'.encode()),'documentos_sha256':[sha(f'doc-dev-{i}'.encode())]} for i in range(14)],
                'cobertura':{'titulares':30,'reservas':15,'editais_com_inventario':45,'documentos_total':45,'documentos_distintos':45,'documentos_repeticoes':0,
                             'desenvolvimento_com_inventario':14,'desenvolvimento_documentos_total':14,'desenvolvimento_documentos_distintos':14,'desenvolvimento_documentos_repeticoes':0},
                'rodadas':[{'manifesto_sha256':sha(b),'ids_sha256':[sha(a['id'].encode())],
                            'documentos_sha256':[a['documentos'][0]['sha256']]},
                           {'manifesto_sha256':sha(b'ficticio outro manifesto'),'ids_sha256':[sha(b'outro1'),sha(b'outro2')],
                            'documentos_sha256':[sha(b'outrodoc1'),sha(b'outrodoc2')]}]}
            path=self.t/'custodia.json'
            path.write_bytes(json.dumps(c).encode())
            return ('--custodia',str(path),'--custodia-sha256',sha(path.read_bytes()))
        args=atestar()
        self.rodar('--exclusoes',str(lista),*args)
        # Legacy list cannot silently expand/mismatch typed inventory.
        for reservado in (sha(a['id'].encode()), a['documentos'][0]['sha256']):
            lista.write_text('\n'.join(hashes + [reservado]) + '\n')
            self.rodar('--exclusoes',str(lista),*args,codigo=2)
        lista.write_text('nome de edital em claro\n')
        self.rodar('--exclusoes',str(lista),*args,codigo=2)
        lista.write_text('\n'.join(hashes)+'\n')
        for ruim in ('http://exemplo.gov.br/1', 'https://u:s@exemplo.gov.br/1', 'https://exemplo.com/1', 'https://exemplo.gov.br.exemplo.com/1'):
            self.manifesto({**a, 'fonte': ruim}, natureza='publico')
            self.rodar('--exclusoes',str(lista),*atestar(),codigo=2)

    def test_edital_com_lacuna_falha_sozinho(self):
        trocado, sumiu = self.edital('T', EXIGE), self.edital('S', EXIGE + ' s')
        (self.entrada / 'T-1.txt').write_text('outra versão')
        (self.entrada / 'S-1.txt').unlink()
        self.manifesto(trocado, sumiu, self.edital('V', ' \f '), self.edital('C', 'Pregoeiro, CPF 000.000.000-00.'), self.edital('OK', EXIGE + ' ok'))
        r = self.rodar()
        self.assertEqual(['sha_divergente', 'documento_ausente', 'documento_sem_texto', 'dado_pessoal', None], [e['motivo'] for e in r['editais']])
        self.assertEqual((1, 4), (r['editais_lidos'], r['editais_com_falha']))

    def test_pagina_sem_texto_aparece_e_vai_para_a_fila(self):
        self.manifesto(self.edital('A', EXIGE + '\f \f'))
        r = self.rodar()
        self.assertEqual([2, 3], r['editais'][0]['documentos'][0]['paginas_sem_texto'])
        self.assertIn('pagina_sem_texto', r['editais'][0]['familias']['LA']['conferir'])

    def test_pacote_grande_demais_nao_e_cortado(self):
        self.manifesto(self.edital('A', EXIGE + '\f' + 'Texto comum do edital. ' * 20000))
        r = self.rodar()
        self.assertEqual('documento_texto_acima_do_limite', r['editais'][0]['motivo'])
        self.assertEqual({}, self.pacotes())

    def test_pdf(self):
        try:
            import fitz
        except ImportError:
            self.skipTest('sem PyMuPDF')
        with fitz.open() as pdf:
            pdf.new_page().insert_text((50, 50), '8.3. Para habilitacao, apresentar\ncertidao negativa de protesto.')
            b = pdf.tobytes()
        self.manifesto(self.edital('P', b, sufixo='.pdf'), self.edital('Q', b'%PDF-1.4 quebrado', sufixo='.pdf'))
        r = self.rodar()
        self.assertEqual(['lido', 'falha'], [e['situacao'] for e in r['editais']])
        self.assertTrue(self.pr(r)['referencia']['alerta'])


class IsolamentoTest(Base):
    def test_desligado_por_padrao_e_interruptor(self):
        self.manifesto(self.edital('A', EXIGE))
        for valor in ('', '0', 'true'):
            self.rodar(codigo=3, LUPALEGAL_SOMBRA=valor)
            self.assertFalse(self.saida.exists())
        self.saida.mkdir(mode=0o700)
        (self.saida / 'PARAR').touch(mode=0o600)
        self.rodar(codigo=3)
        self.assertEqual(['PARAR'], [p.name for p in self.saida.iterdir()])

    def test_uma_execucao_por_vez(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        sys.path.insert(0, str(CLI.parent))
        self.addCleanup(sys.path.remove, str(CLI.parent))
        from avaliar import trava
        with trava(self.saida):
            self.rodar(codigo=75)
        self.rodar()

    def test_saida_em_site_ou_repositorio_e_recusada(self):
        self.manifesto(self.edital('A', EXIGE))
        app = self.t / 'app'
        (app / 'config').mkdir(parents=True)
        (app / 'config' / 'config.php').touch()
        site = self.t / 'exemplo.rio'
        site.mkdir()
        (site / '.htaccess').touch()
        for ruim in (self.t / 'public_html' / 's', app / 's', site / 's', RAIZ / 's'):
            ruim.parent.mkdir(exist_ok=True)
            self.saida = ruim
            self.rodar(codigo=2)
            self.assertFalse(ruim.exists())

    @unittest.skipUnless(os.name == 'posix', 'permissão é do servidor Linux')
    def test_saida_so_do_dono(self):
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.assertEqual(0o700, self.saida.stat().st_mode & 0o777)
        self.assertEqual({0o600}, {p.stat().st_mode & 0o777 for p in self.saida.rglob('*') if p.is_file()})
        self.saida.chmod(0o755)
        self.rodar(codigo=2)

    def test_o_processo_recusa_rede_programa_banco_e_arquivo_de_fora(self):
        segredo = self.t / 'segredo.txt'
        segredo.write_text('x')
        self.saida.mkdir()
        preparo = (f'import sys, os, socket, subprocess, sqlite3, pathlib, urllib.request; sys.path.insert(0, {str(CLI.parent)!r}); sys.dont_write_bytecode = True\n'
                   f'import avaliar as a; from pathlib import Path; a.isolar(Path({str(self.saida)!r}), [Path({str(self.entrada)!r})]); s = {str(segredo)!r}; d = {str(self.saida)!r}\n')
        for ato in ('socket.socket()', 'socket.getaddrinfo("localhost", 80)', 'urllib.request.urlopen("http://localhost")', 'subprocess.run(["true"])',
                    'os.system("true")', 'sqlite3.connect(":memory:")', 'import pymysql', 'open(s)', 'open(s, "w")', 'open(s, "a")', 'os.remove(s)',
                    'os.replace(s, d + "/x")', 'os.mkdir(s + "d")', 'os.open(s, os.O_RDWR)'):
            with self.subTest(ato):
                r = subprocess.run([sys.executable, '-c', f'{preparo}try:\n    {ato}\nexcept a.Isolamento:\n    sys.exit(42)'], capture_output=True, encoding='utf-8')
                self.assertEqual(42, r.returncode, r.stderr)
        r = subprocess.run([sys.executable, '-c', preparo + 'open(d + "/ok", "w").write("1")'], capture_output=True, encoding='utf-8')
        self.assertEqual(0, r.returncode, r.stderr)
        self.assertEqual('x', segredo.read_text())


    @unittest.skipUnless(os.name == 'posix', 'hardlink POSIX')
    def test_saida_nao_pode_alterar_sentinela_externo_por_hardlink(self):
        self.manifesto(self.edital('A', EXIGE))
        self.saida.mkdir(mode=0o700)
        sentinela = self.t / 'sentinela.txt'
        sentinela.write_text('inalterado')
        sentinela.chmod(0o600)
        os.link(sentinela, self.saida / 'execucoes.jsonl')
        self.rodar(codigo=2)
        self.assertEqual('inalterado', sentinela.read_text())

    @unittest.skipUnless(os.name == 'posix', 'permissão POSIX')
    def test_saidas_existentes_com_permissoes_expostas_recusadas(self):
        self.manifesto(self.edital('A', EXIGE))
        self.saida.mkdir(mode=0o700)
        p = self.saida / 'execucoes.jsonl'
        p.touch()
        p.chmod(0o644)
        self.rodar(codigo=2)

    def test_leitura_limitada_arquivo_estavel(self):
        arquivo = self.t / 'estavel.txt'
        arquivo.write_bytes(b'documento sintetico')
        c = (f'import sys; sys.path.insert(0, {str(CLI.parent)!r}); sys.dont_write_bytecode = True\n'
             f'import avaliar as a; from pathlib import Path; p = Path({str(arquivo)!r})\n'
             "assert a.ler_bytes_limitados(p, 64) == b'documento sintetico'")
        r = subprocess.run([sys.executable, '-c', c], capture_output=True)
        self.assertEqual(0, r.returncode, r.stdout + r.stderr)

    def test_leitura_limitada_detecta_troca_entre_stat_e_abertura(self):
        arquivo = self.t / 'entrada.txt'
        arquivo.write_bytes(b'original')
        # Altera apenas fixture sintética no instante de abertura, com tamanho igual.
        c = (f'import sys, os; sys.path.insert(0, {str(CLI.parent)!r}); sys.dont_write_bytecode = True\n'
             f'import avaliar as a; from pathlib import Path; p = Path({str(arquivo)!r}); real = os.open\n'
             'def trocar(path, flags):\n    p.write_bytes(b"alterado"); return real(path, flags)\n'
             'a.os.open = trocar\ntry:\n    a.ler_bytes_limitados(p, 64)\nexcept ValueError:\n    sys.exit(42)')
        self.assertEqual(42, subprocess.run([sys.executable, '-c', c], capture_output=True).returncode)

    def test_leitura_travada_e_interrompida(self):
        c = (f'import sys, re; sys.path.insert(0, {str(CLI.parent)!r}); sys.dont_write_bytecode = True\nimport avaliar as a\n'
             'with a.no_maximo(0.5):\n    re.match(r"(a+)+$", "a" * 60 + "b")')
        self.assertNotEqual(0, subprocess.run([sys.executable, '-c', c], capture_output=True, timeout=20).returncode)

    def test_referencia_e_o_blob_congelado_e_adulterada_e_recusada(self):
        b = (RAIZ / 'sombra' / 'referencia_clausulas.py').read_bytes()
        self.assertEqual('2e5afa89af1983229f92eb69b8df1f57d31eaf20', hashlib.sha1(b'blob %d\0' % len(b) + b).hexdigest())
        copia = self.t / 'copia'
        copia.mkdir()
        (copia / 'avaliar.py').write_bytes(CLI.read_bytes())
        (copia / 'referencia_clausulas.py').write_bytes(b + b'\n')
        self.manifesto(self.edital('A', EXIGE))
        r = subprocess.run([sys.executable, str(copia / 'avaliar.py'), '--manifesto', str(self.m), '--saida', str(self.saida)],
                           env={**os.environ, 'LUPALEGAL_SOMBRA': '1'}, capture_output=True)
        self.assertEqual(2, r.returncode)

    def test_nada_do_aplicativo_chama_a_sombra_nem_muda_quando_ela_roda(self):
        """Score, telas, coleta, cron e banco moram nestas pastas."""
        pastas = [RAIZ / x for x in ('app', 'public', 'tools', 'backend', 'config', 'src', 'scripts')]
        alvo = re.compile(rb'sombra[/\\.]|LUPALEGAL_SOMBRA|referencia_clausulas')
        for pasta in pastas:
            for p in pasta.rglob('*'):
                if p.is_file() and p.suffix in ('.php', '.py', '.sh', '.js', '.mjs', '.sql'):
                    self.assertIsNone(alvo.search(p.read_bytes()), p)
        antes = {str(x): retrato(x) for x in pastas}
        self.manifesto(self.edital('A', EXIGE))
        self.rodar()
        self.responder(familias=E(cita(EXIGE)))
        self.rodar()
        self.assertEqual(antes, {str(x): retrato(x) for x in pastas})


if __name__ == '__main__':
    unittest.main()
