"""O arquivo de papéis de anexo e as regras do carregador. Sem banco: cursor falso."""

import json
import re
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase, main

from tools.doerj_papeis import AUTOR, ler_papeis, aplicar


class CursorFalso:
    """Guarda o estado de pessoal_anexo_papel e de pessoal_anexo_linha na memória."""

    def __init__(self, linhas, papeis):
        self.linhas, self.papeis, self.escritas, self._r = linhas, dict(papeis), [], None
        self.rowcount, self.perde_corrida = 1, False   # perde_corrida: uma pessoa gravou entre a leitura e o UPDATE

    def execute(self, sql, par=()):
        s = " ".join(sql.split())
        if s.startswith("SELECT COUNT(*) FROM pessoal_anexo_linha"):
            self._r = (1 if tuple(par) in self.linhas else 0,)
        elif s.startswith("SELECT papel, autor, versao"):
            self._r = self.papeis.get(tuple(par))
        else:
            self.escritas.append(s.split(" (")[0].split(" WHERE")[0])
            self.rowcount = 0 if (self.perde_corrida and s.startswith("UPDATE")) else 1
            if s.startswith("INSERT INTO pessoal_anexo_papel (") :
                self.papeis[(par[0], par[1])] = (par[2], par[3], 1)

    def fetchone(self):
        return self._r


def item(papel="transferencia", i="1", a="I"):
    return {"id_ioerj": i, "anexo": a, "papel": papel, "base": "Decreto X, art. 1º e §§ 1º-2º."}


class PapeisTest(TestCase):
    def test_o_arquivo_versionado_e_valido_e_nao_tem_dado_pessoal(self):
        itens = ler_papeis()
        self.assertGreaterEqual(len(itens), 40)
        for p in itens:
            self.assertFalse(re.search(r"\d{5,}", p["base"]), p)       # nenhum ID ou número longo
            self.assertRegex(p["id_ioerj"], r"^\d{6,8}$")
        self.assertEqual(len({(p["id_ioerj"], p["anexo"]) for p in itens}), len(itens))

    def test_papel_invalido_e_anexo_repetido_sao_recusados(self):
        with TemporaryDirectory() as d:
            f = Path(d) / "p.json"
            f.write_text(json.dumps({"papeis": [item("inventado")]}), encoding="utf-8")
            with self.assertRaises(ValueError):
                ler_papeis(f)
            f.write_text(json.dumps({"papeis": [item(), item()]}), encoding="utf-8")
            with self.assertRaises(ValueError):
                ler_papeis(f)

    def test_grava_o_novo_com_historico_e_e_idempotente(self):
        c = CursorFalso({("1", "I")}, {})
        r = aplicar(c, [item()], gravar=True)
        self.assertEqual((len(r["novos"]), len(c.escritas)), (1, 2))      # papel + histórico
        r2 = aplicar(c, [item()], gravar=True)
        self.assertEqual((len(r2["iguais"]), len(c.escritas)), (1, 2))    # nada novo

    def test_nunca_sobrescreve_papel_definido_por_uma_pessoa(self):
        c = CursorFalso({("1", "I")}, {("1", "I"): ("exoneracao", "rev.humano", 3)})
        r = aplicar(c, [item("transferencia")], gravar=True)
        self.assertEqual((len(r["humanos"]), c.escritas), (1, []))

    def test_troca_o_papel_proprio_e_avisa_anexo_sem_linhas(self):
        c = CursorFalso({("1", "I")}, {("1", "I"): ("outro", AUTOR, 1)})
        r = aplicar(c, [item("transferencia"), item(a="II")], gravar=True)
        self.assertEqual((len(r["trocados"]), r["sem_linhas"]), (1, [("1", "II")]))

    def test_pessoa_que_grava_no_meio_nao_e_sobrescrita(self):
        c = CursorFalso({("1", "I")}, {("1", "I"): ("outro", AUTOR, 1)})
        c.perde_corrida = True
        r = aplicar(c, [item("transferencia")], gravar=True)
        self.assertEqual((r["trocados"], r["humanos"]), ([], [("1", "I")]))
        self.assertEqual(len(c.escritas), 1)   # só o UPDATE condicional; nenhum histórico gravado

    def test_simulacao_nao_escreve(self):
        c = CursorFalso({("1", "I")}, {})
        aplicar(c, [item()], gravar=False)
        self.assertEqual(c.escritas, [])


if __name__ == "__main__":
    main()
