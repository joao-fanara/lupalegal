import csv
import hashlib
import io
import re
import tempfile
import zipfile
from pathlib import Path
from unittest import TestCase, mock

from tools import tse_doacoes as t
from tools.tse_doacoes import Falha, cruzar, era_socio, gerar_csv, norm

R1, R2 = '11111111', '22222222'
CPF_A = '11122233344'     # fictício: 6 dígitos centrais 222333
CPF_A2 = '99922233355'    # outro CPF fictício com os mesmos 6 dígitos centrais
CPF_B = '55566677788'     # 666777
CPF_C = '12345678909'     # 456789


def socio(nome, m6, entrada='2015-01-01', raiz=R1, qual='Sócio-Administrador'):
    return {(norm(nome), m6): {raiz: dict(nome=nome, mascarado=f'***{m6}**', qualificacao=qual, entrada=entrada)}}


def rec(doc, nome, data='10/09/2022', valor='1.500,50', cargo='DEPUTADO ESTADUAL', cand='CANDIDATO FICTICIO UM', sq='1', doc_orig='', nome_orig='', partido='XYZ'):
    return dict(doc=doc, nome=nome, data=data, valor=valor, cargo=cargo, candidato=cand, partido=partido, sq=sq, doc_orig=doc_orig, nome_orig=nome_orig)


def cand(cpf, nome, sq='1', sit='ELEITO', cargo='DEPUTADO ESTADUAL', data='02/10/2022'):
    return dict(cpf=cpf, nome=nome, cargo=cargo, partido='XYZ', sq=sq, sit=sit, data=data)


class Casamento(TestCase):
    def test_norm(self):
        self.assertEqual(norm("  JOÃO  D'Ávila-Silva 2 "), 'joao d avila silva')

    def test_casa_por_nome_e_seis_digitos(self):
        s = socio('Maria Fictícia da Silva', '222333')
        out, r = cruzar({R1}, s, {2022: [rec(CPF_A, 'MARIA FICTICIA DA SILVA')]}, {})
        self.assertEqual(len(out), 1)
        d = out[0]
        self.assertEqual((d['raiz'], d['tipo'], d['origem'], d['era_socio'], d['valor'], d['data']), (R1, 'socio', 'direta', 'sim', '1500.50', '2022-09-10'))
        self.assertEqual((d['doador_nome'], d['cpf_mascarado']), ('Maria Fictícia da Silva', '***222333**'))

    def test_mesmo_nome_com_digitos_diferentes_nao_casa(self):
        s = socio('Maria Fictícia da Silva', '222333')
        out, _ = cruzar({R1}, s, {2022: [rec('11199988877', 'MARIA FICTICIA DA SILVA')]}, {})
        self.assertEqual(out, [])

    def test_mesmos_digitos_com_outro_nome_nao_casa(self):
        s = socio('Maria Fictícia da Silva', '222333')
        out, _ = cruzar({R1}, s, {2022: [rec(CPF_A, 'OUTRA PESSOA')]}, {})
        self.assertEqual(out, [])

    def test_par_ambiguo_e_descartado_em_qualquer_ano(self):
        s = socio('Maria Fictícia da Silva', '222333')
        d = {2018: [rec(CPF_A, 'MARIA FICTICIA DA SILVA')], 2022: [rec(CPF_A2, 'MARIA FICTICIA DA SILVA')]}
        out, r = cruzar({R1}, s, d, {})
        self.assertEqual((out, r['ambiguos']), ([], 1))

    def test_mesmo_cpf_repetido_nao_e_ambiguo(self):
        s = socio('Maria Fictícia da Silva', '222333')
        out, r = cruzar({R1}, s, {2022: [rec(CPF_A, 'MARIA FICTICIA DA SILVA'), rec(CPF_A, 'MARIA FICTICIA DA SILVA', sq='2')]}, {})
        self.assertEqual((len(out), r['ambiguos']), (2, 0))

    def test_era_socio(self):
        self.assertEqual([era_socio('2015-01-01', '2015-01-01'), era_socio('2020-01-01', '2018-01-01'), era_socio('', '2018-01-01'), era_socio('2015-01-01', '')],
                         ['sim', 'depois', 'incerto', 'incerto'])
        for entrada, esperado in (('2015-01-01', 'sim'), ('2023-01-01', 'depois'), ('', 'incerto')):
            out, _ = cruzar({R1}, socio('Maria Fictícia da Silva', '222333', entrada), {2022: [rec(CPF_A, 'MARIA FICTICIA DA SILVA')]}, {})
            self.assertEqual(out[0]['era_socio'], esperado)

    def test_socio_de_duas_contratadas_gera_uma_linha_por_raiz(self):
        s = socio('Maria Fictícia da Silva', '222333')
        s[('maria ficticia da silva', '222333')][R2] = dict(nome='Maria F Silva', mascarado='***222333**', qualificacao='Sócio', entrada='')
        out, _ = cruzar({R1, R2}, s, {2022: [rec(CPF_A, 'MARIA FICTICIA DA SILVA')]}, {})
        self.assertEqual({(d['raiz'], d['era_socio']) for d in out}, {(R1, 'sim'), (R2, 'incerto')})

    def test_2014_pj_direta_e_originaria(self):
        pj_dir = rec('11111111000191', 'EMPRESA FICTICIA SA', data='05/09/201400:00:00', valor='2000')
        pj_orig = rec('00000000000191', 'COMITE', doc_orig='22222222000155', nome_orig='OUTRA EMPRESA', data='06/09/201400:00:00')
        nao = rec('33333333000100', 'ALHEIA SA')
        out, _ = cruzar({R1, R2}, {}, {2014: [pj_dir, pj_orig, nao]}, {})
        self.assertEqual([(d['raiz'], d['tipo'], d['origem'], d['era_socio'], d['data']) for d in out],
                         [(R1, 'pj', 'direta', 'sim', '2014-09-05'), (R2, 'pj', 'originaria', 'sim', '2014-09-06')])
        self.assertEqual(gerar_csv(out).count('EMPRESA FICTICIA'), 0)   # PJ: sem nome no CSV

    def test_pj_depois_de_2014_nao_casa(self):
        out, _ = cruzar({R1}, {}, {2018: [rec('11111111000191', 'EMPRESA FICTICIA SA')]}, {})
        self.assertEqual(out, [])

    def test_2014_pf_originario_vira_socio_originaria(self):
        s = socio('Maria Fictícia da Silva', '222333')
        r = rec('00000000000191', 'COMITE', doc_orig=CPF_A, nome_orig='MARIA FICTICIA DA SILVA', data='06/09/201400:00:00')
        out, _ = cruzar({R1}, s, {2014: [r]}, {})
        self.assertEqual([(d['tipo'], d['origem']) for d in out], [('socio', 'originaria')])

    def test_candidato_eleito_em_qualquer_turno(self):
        s = socio('Candidato Fictício Um', '222333', '2010-01-01')
        cs = [cand(CPF_A, 'CANDIDATO FICTICIO UM', sit='2º TURNO', data='26/10/2014'), cand(CPF_A, 'CANDIDATO FICTICIO UM', sit='ELEITO', data='05/10/2014')]
        out, r = cruzar({R1}, s, {}, {2014: cs})
        self.assertEqual(len(out), 1)
        d = out[0]
        self.assertEqual((d['tipo'], d['eleito'], d['situacao'], d['data'], d['era_socio'], d['valor'], d['origem']), ('candidato', 1, 'ELEITO', '2014-10-05', 'sim', '', ''))
        self.assertEqual(r['parlamentares_socios'], 1)

    def test_candidato_nao_eleito_e_cargo_de_governador_nao_contam_para_d(self):
        s = socio('Candidato Fictício Um', '222333', '2010-01-01')
        for sit, cargo in (('SUPLENTE', 'DEPUTADO FEDERAL'), ('ELEITO', 'GOVERNADOR')):
            _, r = cruzar({R1}, s, {}, {2018: [cand(CPF_A, 'CANDIDATO FICTICIO UM', sit=sit, cargo=cargo)]})
            self.assertEqual(r['parlamentares_socios'], 0)

    def test_eleito_e_situacao_da_doacao_vem_de_consulta_cand(self):
        s = socio('Maria Fictícia da Silva', '222333')
        out, _ = cruzar({R1}, s, {2022: [rec(CPF_A, 'MARIA FICTICIA DA SILVA', sq='7'), rec(CPF_A, 'MARIA FICTICIA DA SILVA', sq='8')]},
                        {2022: [cand(CPF_B, 'OUTRO', sq='7', sit='ELEITO POR QP'), cand(CPF_C, 'TERCEIRO', sq='8', sit='NÃO ELEITO')]})
        self.assertEqual([(d['eleito'], d['situacao']) for d in out], [(1, 'ELEITO POR QP'), (0, 'NÃO ELEITO')])

    def test_2026_sem_cpf_do_candidato_nao_gera_candidato(self):
        s = socio('Candidato Fictício Um', '222333')
        out, _ = cruzar({R1}, s, {}, {2026: [cand('-9', 'CANDIDATO FICTICIO UM')]})
        self.assertEqual(out, [])

    def test_indicio_b_agrupa_dois_socios_no_mesmo_candidato(self):
        s = {**socio('Maria Fictícia da Silva', '222333'), **socio('Pedro Fictício Souza', '666777')}
        d = {2022: [rec(CPF_A, 'MARIA FICTICIA DA SILVA'), rec(CPF_B, 'PEDRO FICTICIO SOUZA'), rec(CPF_B, 'PEDRO FICTICIO SOUZA', cand='OUTRO', sq='9')]}
        _, r = cruzar({R1}, s, d, {})
        self.assertEqual(r['grupos_b'], 1)

    def test_csv_nunca_tem_onze_digitos(self):
        s = {**socio('Maria Fictícia da Silva', '222333'), **socio('Candidato Fictício Um', '456789')}
        out, _ = cruzar({R1}, s, {2022: [rec(CPF_A, 'MARIA FICTICIA DA SILVA')]}, {2022: [cand(CPF_C, 'CANDIDATO FICTICIO UM')]})
        texto = gerar_csv(out)
        self.assertEqual(len(out), 2)
        self.assertIsNone(re.search(r'\d{11}', texto))
        for c in (CPF_A, CPF_B, CPF_C, CPF_A2):
            self.assertNotIn(c, texto)
        linhas = list(csv.reader(io.StringIO(texto), delimiter=';'))
        self.assertEqual(linhas[0], t.COLUNAS)
        self.assertEqual({len(l) for l in linhas}, {len(t.COLUNAS)})

    def test_trava_final_recusa_onze_digitos(self):
        with self.assertRaises(Falha):
            gerar_csv([dict(raiz=R1, ano=2022, tipo='socio', doador_nome='X ' + CPF_A)])


class Formatos(TestCase):
    def test_data_e_valor(self):
        self.assertEqual([t.data_iso('05/09/201400:00:00'), t.data_iso('10/09/2022'), t.data_iso('2022-09-10'), t.data_iso(''), t.data_iso('31/13/2022')],
                         ['2014-09-05', '2022-09-10', '2022-09-10', '', ''])
        self.assertEqual([t.valor_dec('1.234,5'), t.valor_dec('500'), t.valor_dec('99,99'), t.valor_dec('-'), t.valor_dec('')], ['1234.50', '500.00', '99.99', '', ''])

    def test_ler_csv_latin1_cabecalho_com_acento_e_dois_espacos(self):
        txt = '"Sigla  Partido";"Nome do doador originário (Receita Federal)";"x"\n"ABC";"Fulano";"1"\n"curta"\n'.encode('latin-1')
        rows = t.ler_csv(txt, 1, ['sigla partido', 'nome do doador originario (receita federal)'])
        self.assertEqual(rows, [{'sigla partido': 'ABC', 'nome do doador originario (receita federal)': 'Fulano', 'x': '1'}])

    def test_ler_csv_confere_colunas_e_minimo(self):
        with self.assertRaises(Falha):
            t.ler_csv(b'"a";"b"\n"1";"2"\n', 1, ['c'])
        with self.assertRaises(Falha):
            t.ler_csv(b'"a";"b"\n"1";"2"\n', 5, ['a'])

    def test_200_com_html_nao_e_csv(self):
        with self.assertRaises(Falha):
            t.ler_csv(b'<html>Erro.</html>', 1, ['nr_cpf_cnpj_doador'])


class Memoria:
    """Fonte HTTP Range simulada: devolve exatamente a faixa pedida, como o CDN faz."""
    def __init__(self, dados):
        self.dados, self.pedidos = dados, []

    def tamanho(self):
        return len(self.dados)

    def faixa(self, a, b):
        self.pedidos.append((a, b))
        return self.dados[a:b + 1]


def zip_em_memoria(arquivos):
    buf = io.BytesIO()
    with zipfile.ZipFile(buf, 'w', zipfile.ZIP_DEFLATED) as z:
        for n, d in arquivos.items():
            z.writestr(n, d)
    return buf.getvalue()


class ZipRemoto(TestCase):
    ARQ = {'a_BR.csv': b''.join(hashlib.sha256(str(i).encode()).digest() for i in range(8000)), 'a_RJ.csv': ('"id";"nome"\n' + '"1";"Fulano ação"\n' * 400).encode('latin-1'), 'z_RJ.csv': b'outro'}

    def test_le_so_o_membro_pedido_sem_baixar_o_zip(self):
        dados = zip_em_memoria(self.ARQ)
        f = Memoria(dados)
        m = t.membros(f)
        self.assertEqual(set(m), set(self.ARQ))
        self.assertEqual(t.ler_membro(f, m['a_RJ.csv']), self.ARQ['a_RJ.csv'])
        self.assertNotIn((0, len(dados) - 1), f.pedidos)

    def test_zip64(self):
        with mock.patch.object(zipfile, 'ZIP64_LIMIT', 10), mock.patch.object(zipfile, 'ZIP_FILECOUNT_LIMIT', 1):
            dados = zip_em_memoria(self.ARQ)
        self.assertIn(b'PK\x06\x06', dados)   # registro de fim do ZIP64 presente
        f = Memoria(dados)
        m = t.membros(f)
        self.assertEqual(t.ler_membro(f, m['a_RJ.csv']), self.ARQ['a_RJ.csv'])
        self.assertEqual(t.ler_membro(f, m['z_RJ.csv']), b'outro')

    def test_assinatura_local_errada_falha(self):
        dados = bytearray(zip_em_memoria(self.ARQ))
        m = t.membros(Memoria(bytes(dados)))
        off = m['a_RJ.csv'][2]
        dados[off:off + 4] = b'<htm'
        with self.assertRaises(Falha):
            t.ler_membro(Memoria(bytes(dados)), m['a_RJ.csv'])

    def test_conteudo_corrompido_falha(self):
        dados = bytearray(zip_em_memoria({'a.csv': b'abcdef' * 100}))
        m = t.membros(Memoria(bytes(dados)))
        dados[m['a.csv'][2] + 30 + 5 + 3] ^= 0xFF
        with self.assertRaises(Exception):
            t.ler_membro(Memoria(bytes(dados)), m['a.csv'])

    def test_nao_zip_falha(self):
        with self.assertRaises(Falha):
            t.membros(Memoria(b'Erro.' * 100))


class Socios(TestCase):
    def test_carregar_uniao_das_edicoes_menor_entrada_e_so_raizes_da_lista(self):
        def zip_csv(caminho, linhas_):
            with zipfile.ZipFile(caminho, 'w') as z:
                z.writestr('x.csv', '\n'.join(';'.join(f'"{c}"' for c in l) for l in linhas_).encode('latin-1'))
        with tempfile.TemporaryDirectory() as tmp:
            p = Path(tmp)
            for ed, entrada in (('2023-05', '20180301'), ('2026-10', '20150720')):
                (p / ed).mkdir()
                zip_csv(p / ed / 'Socios0.zip', [[R1, '2', 'MARIA FICTÍCIA DA SILVA', '***222333**', '49', entrada, '', '', '', '', ''],
                                                 [R1, '1', 'EMPRESA SOCIA LTDA', '00000000000000', '22', '20100101', '', '', '', '', ''],
                                                 ['99999999', '2', 'ALHEIA DE TAL', '***111111**', '49', '20100101', '', '', '', '', '']])
            zip_csv(p / '2026-10' / 'Qualificacoes.zip', [['49', 'Sócio-Administrador']])
            s = t.carregar_socios(p, {R1})
        self.assertEqual(list(s), [('maria ficticia da silva', '222333')])
        d = s[('maria ficticia da silva', '222333')][R1]
        self.assertEqual((d['entrada'], d['qualificacao'], d['mascarado']), ('2015-07-20', 'Sócio-Administrador', '***222333**'))


class Carregador(TestCase):
    """tools/doerj_doacoes.py: só entrada padrão, valida tudo e recusa CPF completo, sem gravar nada."""
    LIN = dict(raiz='12345678', ano='2022', tipo='socio', origem='direta', doador_nome='Maria Fictícia', cpf_mascarado='***222333**', qualificacao='Sócio',
               era_socio='sim', candidato_nome='Cand', candidato_cargo='DEPUTADO ESTADUAL', partido='XYZ', eleito='1', situacao='ELEITO',
               data='2022-09-10', valor='1500.50')

    def _con(self):
        class Cur:
            def __init__(s): s.ins, s.sql = [], []
            def __enter__(s): return s
            def __exit__(s, *a): return False
            def execute(s, q): s.sql.append(q)
            def executemany(s, q, l): s.ins += l

        class Con:
            def __init__(s): s.cur = Cur(); s.ok = False
            def cursor(s): return s.cur
            def commit(s): s.ok = True
            def rollback(s): pass
        return Con()

    def test_recusa_arquivo_e_aceita_so_traco(self):
        import sys
        from tools import doerj_doacoes
        for argv in (['x', 'doacoes.csv'], ['x'], ['x', '-', 'extra']):
            with mock.patch.object(sys, 'argv', argv), mock.patch('tools.doerj_doacoes.ligar') as lig:
                with self.assertRaises(SystemExit):
                    doerj_doacoes.main()
                lig.assert_not_called()

    def test_grava_substituindo_tudo(self):
        from tools import doerj_doacoes
        c = self._con()
        n = doerj_doacoes.aplicar(c, [dict(self.LIN), dict(self.LIN, tipo='pj', origem='direta', doador_nome='', cpf_mascarado='', eleito='', valor='', data='')])
        self.assertEqual((n, c.ok, c.cur.sql), (2, True, ['DELETE FROM empresa_doacao']))
        self.assertEqual((c.cur.ins[0][1], c.cur.ins[0][10], c.cur.ins[0][13]), (2022, 1, '1500.50'))
        self.assertEqual((c.cur.ins[1][4], c.cur.ins[1][10], c.cur.ins[1][12]), (None, None, None))

    def test_partido_nao_e_gravado(self):
        # RF-CGE-2: o partido que chegar no CSV não vai ao banco.
        from tools import doerj_doacoes
        c = self._con()
        doerj_doacoes.aplicar(c, [dict(self.LIN)])
        self.assertEqual(len(c.cur.ins[0]), 14)
        self.assertNotIn('XYZ', c.cur.ins[0])

    def test_onze_digitos_em_qualquer_campo_aborta_sem_gravar(self):
        from tools import doerj_doacoes
        for campo in ('doador_nome', 'cpf_mascarado', 'candidato_nome', 'situacao', 'qualificacao'):
            c = self._con()
            with self.assertRaises(doerj_doacoes.CsvInvalido):
                doerj_doacoes.aplicar(c, [dict(self.LIN), dict(self.LIN, **{campo: 'x ' + CPF_A + ' y'})])
            self.assertEqual((c.cur.sql, c.cur.ins, c.ok), ([], [], False))

    def test_mascarado_da_receita_passa_e_linha_ruim_aborta_tudo(self):
        from tools import doerj_doacoes
        self.assertEqual(len(doerj_doacoes.validar([dict(self.LIN)])), 1)
        for ruim in (dict(raiz='1234'), dict(tipo='x'), dict(era_socio='talvez'), dict(data='10/09/2022'), dict(valor='abc'), dict(ano='22'), dict(eleito='2')):
            with self.assertRaises(doerj_doacoes.CsvInvalido):
                doerj_doacoes.validar([dict(self.LIN, **ruim)])
