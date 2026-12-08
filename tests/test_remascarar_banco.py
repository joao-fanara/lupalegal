"""A ferramenta de remascarar o banco público. Sem banco: repositório falso e cursor falso."""

from unittest import TestCase, main

from tools.remascarar_banco import ALVOS, RepoSQL, processar, remascarar_valores

VAZADO = "NOMEAR ANA, ID de 2026, FUNCIONAL Nº 50987313/2, para o cargo"
LIMPO = "NOMEAR ANA, para o cargo de Assessor, sem identificador."


class RepoFalso:
    """Guarda linhas de uma tabela em memória e imita busca por chave, gravação e commit."""

    def __init__(self, linhas):
        self.linhas = dict(linhas)          # chave -> {coluna: texto}
        self.gravacoes, self.commits = [], 0

    def buscar(self, alvo, ultima, lote, completo):
        chaves = sorted(k for k in self.linhas if ultima is None or k > ultima)
        return [(k, dict(self.linhas[k])) for k in chaves[:lote]]

    def gravar(self, alvo, chave, novos, ocultados):
        self.gravacoes.append((chave, dict(novos), ocultados))
        self.linhas[chave].update(novos)

    def commit(self):
        self.commits += 1


ALVO = ("ato_corpo", "ato_id", ("texto",), "ato_id")


class ValoresTest(TestCase):
    def test_so_a_coluna_que_muda_e_devolvida(self):
        mudou, n = remascarar_valores({"ementa": LIMPO, "texto": VAZADO, "rotulo": None})
        self.assertEqual(list(mudou), ["texto"])
        self.assertNotIn("50987313", mudou["texto"])
        self.assertGreaterEqual(n, 1)

    def test_idempotente(self):
        mudou, _ = remascarar_valores({"texto": VAZADO})
        de_novo, n = remascarar_valores({"texto": mudou["texto"]})
        self.assertEqual((de_novo, n), ({}, 0))

    def test_cpf_ja_mascarado_nao_e_contado_de_novo(self):
        self.assertEqual(remascarar_valores({"texto": "CPF ***.***.***-** ja mascarado"}), ({}, 0))
        mudou, n = remascarar_valores({"texto": "CPF ***.***.***-** e Fulano Teste, ID 2810962-7, do cargo"})
        self.assertEqual((list(mudou), n), (["texto"], 1))

    def test_texto_limpo_nao_muda(self):
        self.assertEqual(remascarar_valores({"texto": LIMPO}), ({}, 0))

    def test_matricula_e_processo_nao_sao_tocados(self):
        t = "ANA, matrícula 1234567, Processo SEI-150001/001119/2026, Decreto nº 50.413"
        self.assertEqual(remascarar_valores({"texto": t}), ({}, 0))


class ProcessarTest(TestCase):
    def _repo(self, n=7):
        return RepoFalso({f"a{i:03}": {"texto": VAZADO if i % 2 == 0 else LIMPO} for i in range(n)})

    def test_simulacao_conta_e_nao_grava(self):
        repo = self._repo()
        c, ultima, ok = processar(repo, ALVO, gravar=False, lote=3, a_partir_de=None, completo=False)
        self.assertEqual((c["examinadas"], c["alteradas"], ok, repo.gravacoes, repo.commits), (7, 4, True, [], 0))
        self.assertEqual(ultima, "a006")

    def test_gravar_altera_so_o_que_precisa_e_faz_commit_por_lote(self):
        repo = self._repo()
        c, _, ok = processar(repo, ALVO, gravar=True, lote=3, a_partir_de=None, completo=False)
        self.assertEqual((c["alteradas"], len(repo.gravacoes), ok), (4, 4, True))
        self.assertEqual(repo.commits, 3)                      # 7 linhas em lotes de 3: 3 lotes
        self.assertTrue(all("50987313" not in v["texto"] for v in repo.linhas.values()))

    def test_segunda_rodada_nao_faz_nada(self):
        repo = self._repo()
        processar(repo, ALVO, gravar=True, lote=3, a_partir_de=None, completo=False)
        antes = len(repo.gravacoes)
        c, _, _ = processar(repo, ALVO, gravar=True, lote=3, a_partir_de=None, completo=False)
        self.assertEqual((c["alteradas"], len(repo.gravacoes)), (0, antes))

    def test_para_por_tempo_e_a_retomada_chega_ao_mesmo_resultado(self):
        unica = self._repo()
        processar(unica, ALVO, gravar=True, lote=2, a_partir_de=None, completo=False)

        retomada = self._repo()
        relogio = iter(range(0, 1000, 10))          # cada chamada avança 10 "segundos"
        c1, ultima, ok1 = processar(retomada, ALVO, gravar=True, lote=2, a_partir_de=None, completo=False,
                                    relogio=lambda: next(relogio), orcamento=15)
        self.assertFalse(ok1)
        self.assertLess(c1["examinadas"], 7)
        c2, _, ok2 = processar(retomada, ALVO, gravar=True, lote=2, a_partir_de=ultima, completo=False)
        self.assertTrue(ok2)
        self.assertEqual(c1["examinadas"] + c2["examinadas"], 7)
        self.assertEqual(retomada.linhas, unica.linhas)


class AlvosTest(TestCase):
    def test_nunca_toca_o_observatorio_nem_as_edicoes(self):
        tabelas = {a[0] for a in ALVOS}
        self.assertEqual(tabelas, {"ato_corpo", "atos", "ato_prazo"})
        self.assertFalse(any(t.startswith("pessoal_") for t in tabelas))
        self.assertNotIn("edicoes", tabelas)


class CursorFalso:
    def __init__(self):
        self.consultas = []
        self.connection = self

    def execute(self, sql, par=()):
        self.consultas.append((" ".join(sql.split()), tuple(par)))

    def fetchall(self):
        return []

    def commit(self):
        pass


class SqlTest(TestCase):
    def test_por_padrao_so_busca_linhas_com_func(self):
        c = CursorFalso()
        RepoSQL(c).buscar(ALVO, None, 50, completo=False)
        sql, par = c.consultas[0]
        from tools.remascarar_banco import PRE_FILTRO
        self.assertEqual(sql.count("texto LIKE %s"), len(PRE_FILTRO))
        self.assertEqual(par, (*PRE_FILTRO, 50))

    def test_o_pre_filtro_pega_o_id_solto_sem_a_palavra_funcional(self):
        # Trava: o ID "Fulano, ID 2810962-7, do cargo" não tem "FUNC"; sem o termo " id ", a ferramenta não o acharia.
        from tools.remascarar_banco import PRE_FILTRO
        self.assertIn("% id %", PRE_FILTRO)
        self.assertNotEqual(remascarar_valores({"texto": "Fulano Teste, ID 2810962-7, do cargo"}), ({}, 0))

    def test_completo_nao_filtra_e_a_retomada_usa_a_chave(self):
        c = CursorFalso()
        RepoSQL(c).buscar(ALVO, "x9", 50, completo=True)
        sql, par = c.consultas[0]
        self.assertNotIn("LIKE", sql)
        self.assertIn("ato_id > %s", sql)
        self.assertEqual(par, ("x9", 50))

    def test_gravar_so_as_colunas_que_mudaram_e_soma_o_contador(self):
        c = CursorFalso()
        RepoSQL(c).gravar(("atos", "id", ("ementa", "cabecalho", "rotulo"), "propria"), "ato-1", {"ementa": "x"}, 2)
        self.assertEqual(c.consultas[0][0], "UPDATE atos SET ementa = %s WHERE id = %s")
        self.assertIn("documentos_ocultados", c.consultas[1][0])
        self.assertEqual(c.consultas[1][1][0], 2)

    def test_tabela_sem_contador_nao_atualiza_atos(self):
        c = CursorFalso()
        RepoSQL(c).gravar(("ato_prazo", "id", ("objeto",), None), 5, {"objeto": "x"}, 1)
        self.assertEqual(len(c.consultas), 1)


if __name__ == "__main__":
    main()
