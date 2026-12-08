"""Nomes dos programas de trabalho e das ações dos anexos de crédito suplementar.

    python tools/doerj_credito_nomes.py --autoteste
    python tools/doerj_credito_nomes.py --carregar          (lê os decretos de crédito do banco e grava `credito_programa`)

O anexo traz o programa de trabalho como código (`40010.19.122.0002.2660`), que não diz nada a quem lê. No TEXTO do decreto o nome vem logo
depois do código, do jeito que a Imprensa Oficial o imprime (e abreviado: "Manut Ativid Operacionais / Administrativas"):

    Secretaria de Estado de Ciência, Tecnologia e Inovação 40010.19.122.0002.2660 Pessoal e Encargos Sociais 40010.19.122.0002.2016 Manut ...

COMO O NOME É ESCOLHIDO

O pedaço de texto depois do código vai até o próximo código, e pode trazer lixo no fim: o cabeçalho da unidade seguinte ("Fundação Centro ...")
ou a tabela de natureza ("F 4690.00 Aplicações Diretas"). Corta-se nesses marcadores. Como o mesmo código aparece em dezenas de decretos, vale o
nome MAIS FREQUENTE entre as ocorrências já limpas: o lixo varia de decreto para decreto, o nome não. O nome fica como foi impresso, sem
"corrigir" abreviatura. Código com uma só ocorrência fica com o nome dela, e a coluna `ocorrencias` diz quão firme é.
"""

from __future__ import annotations

import collections
import re
import sys

COD = re.compile(r"\b(\d{5}\.\d{2}\.\d{3}\.\d{4}\.\d{4})\b")
# Começo do nome de outro ente ou unidade: o cabeçalho da UO seguinte, que vem colado no fim do nome do último programa.
INICIO_ENTE = (r"(?:Secretaria de Estado|Secretaria Estado|Funda[çc][ãa]o|Universidade|Instituto|Departamento|Companhia|Defensoria|Procuradoria|Tribunal|"
               r"Assembleia|Gabinete|Fundo|Ag[êe]ncia|Junta|Autarquia|Empresa|Pol[íi]cia|Corpo de Bombeiros|Centro de|Casa Civil|Governadoria|"
               r"Vice-Governadoria|Minist[ée]rio|Encargos Gerais|D[ií]vida P[úu]blica|Defesa Civil|Escola|Hospital|Rio de Janeiro Previd|Ouvidoria|"
               r"Controladoria|Superintend[êe]ncia|Subsecretaria|Coordenadoria|Corregedoria|Procurador|Presid[êe]ncia)")
RE_TABELA = re.compile(r"\s[FSI]\s+\d{4}\.\d{2}\b|\s\d{4}\.\d{2}\b|\sR\$|\s\d{1,3}(?:\.\d{3})+,\d{2}")
RE_ENTE = re.compile(r"\s" + INICIO_ENTE + r"\b")
# Fonte do PDF com mapa de caracteres quebrado: ")XQGDomR&DUORV&KDJDV" (era "Fundação Carlos Chagas"). Nome real não tem ")" solto nem "&" dentro da palavra.
RE_LIXO = re.compile(r"\s\S*(?:\)[A-Za-z]|[A-Za-z]&[A-Za-z])\S*")
MAX_NOME = 120


def limpa(seg: str) -> str:
    seg = re.sub(r"\s+", " ", seg).strip()
    m = RE_TABELA.search(seg)
    if m:
        seg = seg[: m.start()]
    m = RE_ENTE.search(seg)
    if m and m.start() > 6:
        seg = seg[: m.start()]
    m = RE_LIXO.search(seg)
    if m:
        seg = seg[: m.start()]
    return seg.strip(" -–,;:")


def segmentos(texto: str) -> list[tuple[str, str]]:
    """(código, nome limpo) de cada código de programa de trabalho do texto, na ordem em que aparecem."""
    ms = list(COD.finditer(texto))
    saida = []
    for k, m in enumerate(ms):
        fim = ms[k + 1].start() if k + 1 < len(ms) else min(len(texto), m.end() + 160)
        nome = limpa(texto[m.end(): fim])
        if 3 <= len(nome) <= MAX_NOME and nome[0].isalpha():
            saida.append((m.group(1), nome))
    return saida


RE_FONTE = re.compile(r"^FONTE\s+(\d\.\d{3}\.\d{3}|\d{3})\s*-\s*(.+?)\s*$", re.M)


def fontes(texto: str) -> list[tuple[str, str]]:
    """(código, nome) de cada linha da legenda "FONTE 1.500.100 - Ordinários Provenientes de Impostos" do texto do decreto."""
    return [(m.group(1), re.sub(r"\s+", " ", m.group(2)).strip()) for m in RE_FONTE.finditer(texto) if 3 <= len(m.group(2).strip()) <= 120]


def entes(texto: str) -> list[tuple[str, str]]:
    """(UO, nome do órgão) de cada UO que ABRE no texto: o nome vem logo antes do primeiro código dela, colado no fim do último programa da UO anterior.

    O anexo só traz o código da unidade ("14010"); o Diário imprime o nome do órgão como cabeçalho, no texto do decreto. Só vale quando a UO muda
    de um código para o próximo, e o nome é o que `limpa` cortou do fim do programa anterior (ele começa num marcador de ente: "Secretaria de
    Estado...", "Fundação...").
    """
    ms = list(COD.finditer(texto))
    saida = []
    for k in range(len(ms) - 1):
        atual, seguinte = ms[k], ms[k + 1]
        if atual.group(1)[:5] == seguinte.group(1)[:5]:
            continue
        resto = re.sub(r"\s+", " ", texto[atual.end(): seguinte.start()]).strip()
        # o cabeçalho é o que sobra DEPOIS do nome do programa: procura o último marcador de ente dentro do trecho
        achados = list(RE_ENTE.finditer(" " + resto))
        if not achados:
            continue
        cab = (" " + resto)[achados[-1].start():].strip()
        cab = re.sub(RE_LIXO, "", " " + cab).strip(" -–,;:")
        m = RE_TABELA.search(" " + cab)
        if m:
            cab = (" " + cab)[: m.start()].strip(" -–,;:")
        if 4 <= len(cab) <= 110 and cab[0].isalpha():
            saida.append((seguinte.group(1)[:5], cab))
    return saida


def consenso(contagens: dict[str, collections.Counter]) -> dict[str, tuple[str, int, int]]:
    """código → (nome mais frequente, vezes que ele aparece, total de ocorrências do código)."""
    return {c: (cnt.most_common(1)[0][0], cnt.most_common(1)[0][1], sum(cnt.values())) for c, cnt in contagens.items() if cnt}


def autoteste() -> int:
    t = ("Secretaria de Estado de Ciência, Tecnologia e Inovação 40010.19.122.0002.2660 Pessoal e Encargos Sociais 40010.19.122.0002.2016 Manut Ativid "
         "Operacionais / Administrativas Fundação Centro Estadual de Estatística 40401.19.126.0495.4877 Desenvolvimento e Inovação em Tecnol Digital "
         "40430.12.364.0442.2258 Integração UERJ e Sociedade F 4690.00 Aplicações Diretas 40440.12.122.0002.2660 Pessoal e Encargos Sociais")
    s = segmentos(t)
    assert s[0] == ("40010.19.122.0002.2660", "Pessoal e Encargos Sociais"), s
    assert s[1] == ("40010.19.122.0002.2016", "Manut Ativid Operacionais / Administrativas"), s   # cortou o cabeçalho da unidade seguinte
    assert s[3] == ("40430.12.364.0442.2258", "Integração UERJ e Sociedade"), s                     # cortou a tabela de natureza
    t2 = "40010.19.571.0440.5664 Fortalecimento da Cidadania Digital )XQGDomR&DUORV&KDJDV)LOKRGH$PSDURj3HVTXLVDGR 40010.19.571.0495.1841 Modernização Tecnológica e Inovativa"
    s2 = dict(segmentos(t2))
    assert s2["40010.19.571.0440.5664"] == "Fortalecimento da Cidadania Digital", s2                  # cortou a fonte quebrada
    c = {"1": collections.Counter({"Nome certo": 5, "Nome certo Fundo Estadual": 1})}
    assert consenso(c)["1"] == ("Nome certo", 5, 6)
    assert segmentos("sem código nenhum") == []
    assert fontes("x\nFONTE 1.500.100 - Ordinários Provenientes de Impostos\nFONTE 104 - Recursos Próprios\nEMENDA 07202612941 - X\nFONTE sem código") == [
        ("1.500.100", "Ordinários Provenientes de Impostos"), ("104", "Recursos Próprios")]
    assert entes(t) == [("40401", "Fundação Centro Estadual de Estatística")], entes(t)             # o cabeçalho que abre a UO 40401
    assert entes("40010.19.122.0002.2660 Pessoal 40010.19.122.0002.2016 Manut") == []               # mesma UO: nada a nomear
    print("autoteste credito_nomes: tudo certo")
    return 0


def carregar() -> int:
    """Lê do banco (ligação pelo ambiente, como `doerj_carregar`) o texto de cada decreto de crédito e grava `credito_programa`. Idempotente."""
    from pathlib import Path

    sys.path.insert(0, str(Path(__file__).resolve().parent))
    from doerj_carregar import ligar

    cont: dict[str, collections.Counter] = collections.defaultdict(collections.Counter)
    orgaos: dict[str, collections.Counter] = collections.defaultdict(collections.Counter)
    origens: dict[str, collections.Counter] = collections.defaultdict(collections.Counter)
    con = ligar()
    try:
        with con.cursor() as cur:
            cur.execute("SELECT d.ato_id FROM credito_decreto d")
            ids = [r[0] for r in cur.fetchall()]
            for i, ato in enumerate(ids, 1):
                cur.execute("SELECT texto FROM ato_corpo WHERE ato_id = %s", (ato,))
                linha = cur.fetchone()
                for codigo, nome in segmentos(linha[0] if linha else ""):
                    cont[codigo][nome] += 1
                for uo, nome in entes(linha[0] if linha else ""):
                    orgaos[uo][nome] += 1
                for fonte, nome in fontes(linha[0] if linha else ""):
                    origens[fonte][nome] += 1
                if i % 100 == 0:
                    print(f"{i}/{len(ids)} decretos lidos, {len(cont)} códigos", flush=True)
            for codigo, (nome, vezes, total) in consenso(cont).items():
                cur.execute(
                    "INSERT INTO credito_programa (programa, nome, ocorrencias, de_total) VALUES (%s, %s, %s, %s) "
                    "ON DUPLICATE KEY UPDATE nome = VALUES(nome), ocorrencias = VALUES(ocorrencias), de_total = VALUES(de_total)",
                    (codigo, nome, vezes, total),
                )
            for uo, (nome, vezes, total) in consenso(orgaos).items():
                cur.execute(
                    "INSERT INTO credito_uo (uo, nome, ocorrencias, de_total) VALUES (%s, %s, %s, %s) "
                    "ON DUPLICATE KEY UPDATE nome = VALUES(nome), ocorrencias = VALUES(ocorrencias), de_total = VALUES(de_total)",
                    (uo, nome, vezes, total),
                )
            for fonte, (nome, vezes, total) in consenso(origens).items():
                cur.execute(
                    "INSERT INTO credito_fonte (fonte, nome, ocorrencias, de_total) VALUES (%s, %s, %s, %s) "
                    "ON DUPLICATE KEY UPDATE nome = VALUES(nome), ocorrencias = VALUES(ocorrencias), de_total = VALUES(de_total)",
                    (fonte, nome, vezes, total),
                )
        con.commit()
        print(f"{len(cont)} programas de trabalho, {len(orgaos)} órgãos e {len(origens)} fontes gravados")
    finally:
        con.close()
    return 0


if __name__ == "__main__":
    sys.exit(carregar() if "--carregar" in sys.argv else autoteste())
