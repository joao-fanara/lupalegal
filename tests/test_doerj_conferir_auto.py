"""Regras da conferência automática. Sem banco: funções puras e cursor falso."""

from unittest import TestCase, main

from tools.doerj_conferir_auto import AUTOR, avaliar, conferir, desfazer


def base(**mudancas):
    d = {"tipo": "nomeacao", "pendencia": None, "pessoa": "ANA TESTE SOUZA", "cargo": "Assessor",
         "orgao_cargo": "Secretaria de Estado de Teste", "id_funcional": "517033941",
         "evidencia": "NOMEAR ANA TESTE SOUZA, ID FUNCIONAL Nº [ID omitido], para exercer o cargo de Assessor."}
    d.update(mudancas)
    return d


class AvaliarTest(TestCase):
    def test_o_caso_completo_confere(self):
        self.assertEqual(avaliar(base()), (True, ""))

    def test_acento_e_caixa_nao_atrapalham_o_nome_na_evidencia(self):
        d = base(pessoa="JOSÉ DA CONCEIÇÃO", evidencia="Nomeia José da Conceição, para exercer o cargo.")
        self.assertTrue(avaliar(d)[0])

    def test_cada_regra_recusa_com_motivo(self):
        casos = [
            (base(pendencia="anexo"), "pendência"),
            (base(tipo="retificacao"), "tipo"),
            (base(pessoa=None), "sem pessoa"),
            (base(pessoa="MARIA"), "nome inválido"),
            (base(pessoa="MARIA TESTE 2"), "nome inválido"),
            (base(cargo=None), "sem cargo"),
            (base(orgao_cargo=None), "sem órgão"),
            (base(evidencia="EXONERAR ANA TESTE SOUZA do cargo."), "verbo"),
            (base(evidencia="NOMEAR OUTRA PESSOA QUALQUER para o cargo."), "nome não consta"),
            (base(id_funcional="123"), "ID implausível"),
        ]
        for d, trecho in casos:
            pode, motivo = avaliar(d)
            self.assertFalse(pode, d)
            self.assertIn(trecho, motivo)

    def test_exoneracao_exige_o_verbo_de_exonerar(self):
        d = base(tipo="exoneracao", evidencia="EXONERA, a pedido, ANA TESTE SOUZA, do cargo de Assessor.")
        self.assertTrue(avaliar(d)[0])


class CursorFalso:
    def __init__(self, linhas):
        self.linhas, self.escritas, self.rowcount, self.description = linhas, [], 1, None

    def execute(self, sql, par=()):
        s = " ".join(sql.split())
        if s.startswith("SELECT id, tipo, pendencia"):
            self.description = [(k,) for k in self.linhas[0]] if self.linhas else []
            self._r = [tuple(d.values()) for d in self.linhas]
        elif s.startswith("SELECT d.id, d.versao"):
            self._r = [(1, 2)]
        else:
            self.escritas.append(s.split(" SET")[0].split(" (")[0])

    def fetchall(self):
        return self._r


class ConferirTest(TestCase):
    def _linhas(self):
        a = {"id": 1, **base(), "versao": 1}
        b = {"id": 2, **base(orgao_cargo=None), "versao": 1}
        return [{k: a[k] for k in ("id", "tipo", "pendencia", "pessoa", "cargo", "orgao_cargo", "id_funcional", "evidencia", "versao")},
                {k: b[k] for k in ("id", "tipo", "pendencia", "pessoa", "cargo", "orgao_cargo", "id_funcional", "evidencia", "versao")}]

    def test_simulacao_conta_e_nao_escreve(self):
        c = CursorFalso(self._linhas())
        total = conferir(c, gravar=False)
        self.assertEqual((total["confere"], c.escritas), (1, []))
        self.assertEqual(total["fica candidato: sem órgão do cargo"], 1)

    def test_gravar_confere_so_o_elegivel_e_audita(self):
        c = CursorFalso(self._linhas())
        total = conferir(c, gravar=True)
        self.assertEqual(total["gravado"], 1)
        self.assertEqual(c.escritas, ["UPDATE pessoal_decisao", "INSERT INTO pessoal_auditoria"])

    def test_registro_que_mudou_no_meio_e_pulado(self):
        c = CursorFalso(self._linhas())
        c.rowcount = 0
        total = conferir(c, gravar=True)
        self.assertEqual((total["gravado"], total["pulado: mudou no meio"]), (0, 1))

    def test_desfazer_audita(self):
        c = CursorFalso([])
        total = desfazer(c, gravar=True)
        self.assertEqual((total["desfeito"], c.escritas), (1, ["UPDATE pessoal_decisao", "INSERT INTO pessoal_auditoria"]))

    def test_o_autor_diz_que_e_automatico(self):
        self.assertIn("automático", AUTOR)


if __name__ == "__main__":
    main()
