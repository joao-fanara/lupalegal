"""Trava dos fluxogramas do painel (docs/fluxos): eles têm de acompanhar o código, e cobertura.json tem de classificar tudo o que as telas chamam.

Falhou? Reveja o fluxograma e o catálogo docs/fluxos/regras.json no mesmo commit da mudança de regra.
Se só a linha andou: python tools/conferir_fluxos.py --atualizar
"""
import json
import re
import sys
import unittest
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(RAIZ / "tools"))

import conferir_fluxos  # noqa: E402

PASTA = RAIZ / "docs" / "fluxos"


def ler(rel):
    return (RAIZ / rel).read_text(encoding="utf-8")


def docs():
    return {p.name: p.read_text(encoding="utf-8") for p in sorted(PASTA.glob("*.md"))}


def pesos(constante):
    """{fator: peso} da constante de app/Empresas.php."""
    bloco = re.search(r"const " + constante + r" = \[(.*?)\n    \];", ler("app/Empresas.php"), re.S)
    return {k: int(v) for k, v in re.findall(r"^\s{8}'([a-z0-9_]+)'\s*=>\s*\[(\d+)\s*,", bloco.group(1), re.M)}


def rotas_do_painel():
    fonte = ler("public/painel/index.php")
    rotas = set(re.findall(r"\$caminho === '(/painel[^']*)'", fonte))
    rotas |= set(re.findall(r"~\^(/painel/[a-z0-9-]+/)", fonte))
    return {r for r in rotas if r != "/painel/index.php"}


class FluxosDoPainel(unittest.TestCase):
    def setUp(self):
        self.regras = json.loads((PASTA / "regras.json").read_text(encoding="utf-8"))

    def test_catalogo_bate_com_o_codigo(self):
        erros, desatualizadas, _ = conferir_fluxos.conferir(self.regras)
        self.assertEqual(erros, [], "Trecho do catálogo sumiu do código: a regra mudou; reveja o fluxograma.")
        self.assertEqual(desatualizadas, [], "Linha desatualizada: rode python tools/conferir_fluxos.py --atualizar")

    def test_rotas_aparecem_nos_fluxogramas(self):
        texto = "\n".join(docs().values())
        faltam = sorted(r for r in rotas_do_painel() if f"`{r}" not in texto)
        self.assertEqual(faltam, [], "Rota do painel sem fluxograma em docs/fluxos")

    def test_pesos_das_tabelas_batem_com_o_codigo(self):
        for doc, constante in (("03-fatores-empresa.md", "PESOS"), ("04-score-contrato.md", "PESOS_CONTRATO")):
            texto = (PASTA / doc).read_text(encoding="utf-8")
            tabela = {k: int(v) for k, v in re.findall(r"^\| `([a-z0-9_]+)` \| \+(\d+) \|", texto, re.M)}
            self.assertEqual(tabela, pesos(constante), f"Tabela de {doc} diverge de Empresas::{constante}")

    def test_pesos_nos_diagramas_batem_com_o_codigo(self):
        todos = {**pesos("PESOS_CONTRATO"), **pesos("PESOS")}
        conflito_contrato = {"valor_alto", "valor_medio", "dispensa_em_serie"}   # mesmo nome nos dois scores; valor: mesmo peso; dispensa_em_serie: 20 na empresa e 25 no contrato (08/12/2026), as tabelas conferem cada um
        for nome, texto in docs().items():
            for fator, peso in re.findall(r"\b([a-z][a-z0-9_]+) \+(\d+)\b", texto):
                if fator in todos and fator not in conflito_contrato:
                    self.assertEqual(int(peso), todos[fator], f"{nome}: {fator} +{peso} no diagrama, +{todos[fator]} no código")

    def test_total_de_regras_anunciado_no_readme(self):
        anunciado = re.search(r"\((\d+) regras\)", (PASTA / "README.md").read_text(encoding="utf-8"))
        self.assertIsNotNone(anunciado, "O README de docs/fluxos deixou de dizer quantas regras o catálogo tem")
        self.assertEqual(int(anunciado.group(1)), len(self.regras), "O README anuncia um total de regras diferente do catálogo")

    def test_codigos_de_regra_existem_nos_dois_lados(self):
        ids = {r["id"] for r in self.regras}
        # O README (índice, com faixas de ids) não conta: cada regra tem de aparecer num fluxograma.
        fluxogramas = [t for nome, t in docs().items() if nome != "README.md"]
        citados = set()
        for texto in fluxogramas:
            citados |= set(re.findall(r"\b([A-Z]{3}-\d{2})\b", texto))
        # Faixas como "CON-10..CON-14" contam o intervalo inteiro.
        for texto in fluxogramas:
            for area, de, ate in re.findall(r"\b([A-Z]{3})-(\d{2})\.\.(?:[A-Z]{3}-)?(\d{2})\b", texto):
                citados |= {f"{area}-{n:02d}" for n in range(int(de), int(ate) + 1)}
        self.assertEqual(sorted(citados - ids), [], "Código de regra citado nos fluxogramas e ausente do catálogo")
        self.assertEqual(sorted(ids - citados), [], "Regra do catálogo que nenhum fluxograma cita")

    def test_regras_dos_lances_tem_teste(self):
        """Toda regra LAN do catálogo tem ao menos um teste com o identificador no rótulo ('[LAN-01]')."""
        provas = ler("tests/provar_contratacoes.php")
        sem_teste = sorted(r["id"] for r in self.regras if r["id"].startswith("LAN-") and f"[{r['id']}]" not in provas)
        self.assertEqual(sem_teste, [], "Regra dos lances sem teste com o identificador em tests/provar_contratacoes.php")


def chamadas_e_funcoes_das_telas():
    """Chamadas Classe::metodo( e funções definidas nas views do painel e no roteador public/painel/index.php."""
    arquivos = sorted((RAIZ / "app" / "Views" / "painel").glob("*.php")) + [RAIZ / "public" / "painel" / "index.php"]
    chamadas, funcoes = {}, {}
    for arq in arquivos:
        texto = arq.read_text(encoding="utf-8")
        for classe, metodo in re.findall(r"\b([A-Z][A-Za-z]+)::([a-z][A-Za-z]+)\(", texto):
            chamadas.setdefault(f"{classe}::{metodo}", set()).add(arq.name)
        for nome in re.findall(r"^\s*function ([a-z_]+)\(", texto, re.M):
            funcoes.setdefault(nome, set()).add(arq.name)
    return chamadas, funcoes


class CoberturaDasTelas(unittest.TestCase):
    """docs/fluxos/cobertura.json classifica tudo o que as telas chamam: regra do catálogo ou só apresentação."""

    def setUp(self):
        self.cob = json.loads((PASTA / "cobertura.json").read_text(encoding="utf-8"))
        self.ids = {r["id"] for r in json.loads((PASTA / "regras.json").read_text(encoding="utf-8"))}
        self.chamadas, self.funcoes = chamadas_e_funcoes_das_telas()

    def test_toda_chamada_e_funcao_tem_classificacao(self):
        for nome, usadas, cobertas in (("chamadas", self.chamadas, self.cob["chamadas"]),
                                       ("funcoes_das_telas", self.funcoes, self.cob["funcoes_das_telas"])):
            faltam = sorted(f"{k} (em {', '.join(sorted(v))})" for k, v in usadas.items() if k not in cobertas)
            self.assertEqual(faltam, [], f"Sem entrada em cobertura.json ({nome}): descreva a regra no fluxograma e no catálogo, "
                                         "ou classifique como apresentação dizendo por quê.")

    def test_sem_entrada_orfa(self):
        for nome, usadas in (("chamadas", self.chamadas), ("funcoes_das_telas", self.funcoes)):
            orfas = sorted(k for k in self.cob[nome] if k not in usadas)
            self.assertEqual(orfas, [], f"Entrada em cobertura.json ({nome}) que as telas não usam mais: remova ou revise.")

    def test_classificacao_valida(self):
        for nome in ("chamadas", "funcoes_das_telas"):
            for k, v in self.cob[nome].items():
                regras, apres = v.get("regras"), v.get("apresentacao")
                self.assertTrue(bool(regras) != bool(apres), f"{k}: use 'regras' (lista) OU 'apresentacao' (motivo), não os dois")
                if regras:
                    self.assertEqual(sorted(set(regras) - self.ids), [], f"{k}: regra inexistente no catálogo")
                else:
                    self.assertGreaterEqual(len(apres.strip()), 15, f"{k}: diga por que é só apresentação")


if __name__ == "__main__":
    unittest.main()
