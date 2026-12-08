import io
import sys
from unittest import TestCase
from unittest.mock import patch

from tools import doerj_linha_tempo
from tools.receita_linha_tempo import eventos, iso

R = '12345678'


def soc(nome, cpf='***111222**', qual='Sócio-Administrador', entrada='2020-03-10'):
    return (nome, cpf, qual, entrada)


def ed(label, socios=None, matriz=None, empresa=None, raiz=R):
    d = {}
    if socios is not None:
        d['socios'] = socios
    if matriz:
        d['matriz'] = matriz
    if empresa:
        d['empresa'] = empresa
    return (label, {raiz: d})


def tipos(ev, t):
    return [e for e in ev if e['tipo'] == t]


class LinhaTempo(TestCase):
    def test_iso(self):
        self.assertEqual(iso('20200310'), '2020-03-10')
        self.assertIsNone(iso('00000000'))
        self.assertIsNone(iso('20201310'))
        self.assertIsNone(iso(''))

    def test_abertura_da_edicao_mais_recente(self):
        ev = eventos([ed('2026-09', matriz={'abertura': '2001-01-01'}), ed('2026-10', matriz={'abertura': '2010-05-05', 'situacao': 'Ativa', 'data_situacao': '2010-05-05'})])
        ab = tipos(ev, 'abertura')
        self.assertEqual([(a['data'], a['edicao']) for a in ab], [('2010-05-05', '2026-10')])
        self.assertEqual(tipos(ev, 'situacao'), [])  # situação com a mesma data da abertura não é evento

    def test_situacao_atual_diferente_da_abertura(self):
        ev = eventos([ed('2026-10', matriz={'abertura': '2010-05-05', 'situacao': 'Baixada', 'data_situacao': '2020-01-02'})])
        s = tipos(ev, 'situacao')
        self.assertEqual(len(s), 1)
        self.assertEqual((s[0]['data'], s[0]['de'], s[0]['para']), ('2020-01-02', None, 'Baixada'))

    def test_troca_de_situacao_entre_edicoes(self):
        m1 = {'abertura': '2010-05-05', 'situacao': 'Inapta', 'data_situacao': '2022-01-01'}
        m2 = {'abertura': '2010-05-05', 'situacao': 'Ativa', 'data_situacao': '2026-08-15'}
        s = tipos(eventos([ed('2026-07', matriz=m1), ed('2026-10', matriz=m2)]), 'situacao')
        trocas = [x for x in s if x['de']]
        self.assertEqual([(x['data'], x['de'], x['para']) for x in trocas], [('2026-08-15', 'Inapta', 'Ativa')])
        self.assertEqual(len([x for x in s if x['para'] == 'Ativa']), 1)  # a situação atual não duplica a troca

    def test_sede_natureza_razao_mudam(self):
        e1 = ed('2026-07', matriz={'municipio': 'NITEROI'}, empresa={'razao': 'ALFA LTDA', 'natureza': '2062'})
        e2 = ed('2026-10', matriz={'municipio': 'RIO DE JANEIRO'}, empresa={'razao': 'ALFA BRASIL LTDA', 'natureza': '2135'})
        ev = eventos([e1, e2])
        self.assertEqual([(e['de'], e['para']) for e in tipos(ev, 'sede')], [('NITEROI', 'RIO DE JANEIRO')])
        self.assertEqual([(e['de'], e['para']) for e in tipos(ev, 'razao')], [('ALFA LTDA', 'ALFA BRASIL LTDA')])
        self.assertEqual([(e['de'], e['para']) for e in tipos(ev, 'natureza')], [('2062', '2135')])

    def test_razao_so_com_pontuacao_diferente_nao_muda(self):
        e1 = ed('2026-10', empresa={'razao': 'LIGHT S/A -', 'natureza': '2054'})
        e2 = ed('2026-11', empresa={'razao': 'LIGHT S/A', 'natureza': '2054'})
        self.assertEqual(tipos(eventos([e1, e2]), 'razao'), [])

    def test_sem_dado_nas_duas_edicoes_nao_ha_mudanca(self):
        ev = eventos([ed('2026-07', matriz={'municipio': ''}), ed('2026-10', matriz={'municipio': 'NITEROI'})])
        self.assertEqual(tipos(ev, 'sede'), [])

    def test_entrada_uma_vez_por_pessoa(self):
        a = soc('Fulano Inventado', entrada='2019-01-01')
        ev = eventos([ed('2026-07', {'pf:a': a}), ed('2026-10', {'pf:a': a})])
        en = tipos(ev, 'socio_entrada')
        self.assertEqual([(e['pessoa'], e['data'], e['edicao']) for e in en], [('Fulano Inventado', '2019-01-01', '2026-07')])
        self.assertEqual(tipos(ev, 'socio_saida'), [])

    def test_saida_entre_edicoes(self):
        a, b = soc('Fulano Inventado', '***111111**'), soc('Beltrana Inventada', '***222222**')
        ev = eventos([ed('2026-07', {'pf:a': a, 'pf:b': b}), ed('2026-10', {'pf:b': b})])
        sa = tipos(ev, 'socio_saida')
        self.assertEqual(len(sa), 1)
        self.assertEqual((sa[0]['pessoa'], sa[0]['data'], sa[0]['data_min'], sa[0]['edicao']), ('Fulano Inventado', '2026-10-01', '2026-07-01', '2026-10'))

    def test_reaparece_depois_de_sair_entra_de_novo(self):
        a, b = soc('Fulano Inventado', '***111111**'), soc('Beltrana Inventada', '***222222**')
        ev = eventos([ed('2026-01', {'pf:a': a, 'pf:b': b}), ed('2026-04', {'pf:b': b}), ed('2026-07', {'pf:a': a, 'pf:b': b})])
        self.assertEqual(len([e for e in tipos(ev, 'socio_entrada') if e['pessoa'] == 'Fulano Inventado']), 2)
        self.assertEqual(len(tipos(ev, 'socio_saida')), 1)

    def test_protecao_1_raiz_some_do_arquivo_de_socios(self):
        a = soc('Fulano Inventado')
        ev = eventos([ed('2026-07', {'pf:a': a}), ed('2026-10', {}), ed('2026-11', {'pf:a': a})])
        self.assertEqual(tipos(ev, 'socio_saida'), [])
        ev = eventos([ed('2026-07', {'pf:a': a}), ('2026-10', {R: {}})])
        self.assertEqual(tipos(ev, 'socio_saida'), [])
        ev = eventos([ed('2026-07', {'pf:a': a}), ('2026-10', {'99999999': {'socios': {'pf:z': a}}})])
        self.assertEqual([e for e in tipos(ev, 'socio_saida') if e['raiz'] == R], [])

    def test_protecao_2_correcao_de_grafia(self):
        antes, depois = soc('Fulano Inventdo', '***333444**'), soc('Fulano Inventado', '***333444**')
        outro = soc('Beltrana Inventada', '***555666**')
        ev = eventos([ed('2026-07', {'pf:x': antes, 'pf:b': outro}), ed('2026-10', {'pf:y': depois, 'pf:b': outro})])
        self.assertEqual(tipos(ev, 'socio_saida'), [])
        self.assertEqual(sorted(e['pessoa'] for e in tipos(ev, 'socio_entrada')), ['Beltrana Inventada', 'Fulano Inventdo'])  # só as iniciais; a grafia nova não entra
        # CPF diferente: é troca de verdade
        ev = eventos([ed('2026-07', {'pf:x': antes, 'pf:b': outro}), ed('2026-10', {'pf:y': soc('Ciclano Inventado', '***999000**'), 'pf:b': outro})])
        self.assertEqual(len(tipos(ev, 'socio_saida')), 1)
        # CPF vazio nunca casa
        ev = eventos([ed('2026-07', {'pf:x': soc('Gamma', '')}), ed('2026-10', {'pf:y': soc('Delta', '')})])
        self.assertEqual(len(tipos(ev, 'socio_saida')), 1)

    def test_protecao_3_uma_edicao_so(self):
        a = soc('Fulano Inventado')
        ev = eventos([ed('2026-10', {'pf:a': a}, matriz={'abertura': '2010-05-05', 'municipio': 'NITEROI'}, empresa={'razao': 'ALFA', 'natureza': '2062'})])
        self.assertEqual({e['tipo'] for e in ev}, {'socio_entrada', 'abertura'})

    def test_raizes_independentes(self):
        a = soc('Fulano Inventado')
        e1 = ('2026-07', {R: {'socios': {'pf:a': a}}, '87654321': {'socios': {'pf:a': a}}})
        e2 = ('2026-10', {R: {'socios': {'pf:a': a}}, '87654321': {'socios': {'pf:b': soc('Outra', '***000111**')}}})
        sa = tipos(eventos([e1, e2]), 'socio_saida')
        self.assertEqual([e['raiz'] for e in sa], ['87654321'])


class Recusa(TestCase):
    def test_recusa_arquivo_e_aceita_so_traco(self):
        for argv in (['x', 'linha.csv'], ['x'], ['x', '-', 'extra']):
            with patch.object(sys, 'argv', argv), patch('tools.doerj_linha_tempo.ligar') as lig:
                with self.assertRaises(SystemExit):
                    doerj_linha_tempo.main()
                lig.assert_not_called()

    def test_aplicar_valida_e_corta(self):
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

        c = Con()
        n = doerj_linha_tempo.aplicar(c, [
            {'raiz': '12345678', 'tipo': 'socio_entrada', 'data': '2020-01-01', 'edicao': '2026-10', 'pessoa': 'x' * 400},
            {'raiz': '1234', 'tipo': 'socio_entrada', 'edicao': '2026-10'},
            {'raiz': '12345678', 'tipo': 'invalido', 'edicao': '2026-10'},
            {'raiz': '12345678', 'tipo': 'abertura', 'data': 'lixo', 'edicao': '2026-10'}])
        self.assertEqual(n, 2)
        self.assertEqual(len(c.cur.ins[0][5]), 255)
        self.assertIsNone(c.cur.ins[1][2])
        self.assertTrue(c.ok)
        self.assertEqual(c.cur.sql, ['DELETE FROM empresa_evento'])
