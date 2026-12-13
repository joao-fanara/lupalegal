"""Lê no texto publicado de uma lei o que ela altera ou revoga.

    python tools/doerj_leis_relacoes.py --autoteste
    python tools/doerj_leis_relacoes.py --ensaio
    python tools/doerj_leis_relacoes.py --atualizar

Não usa rede nem banco: parte do catálogo do piloto (`app/dados/leis-piloto.json`)
ou de um par ementa/texto. `--atualizar` reescreve o campo `relacoes` de cada lei;
`--ensaio` mostra o que faria.


POR QUE ELE ACHA MENOS DO QUE PODERIA, DE PROPÓSITO
---------------------------------------------------

O `doerj_relacoes.py` já documentou a regra para os atos do Diário, e ela vale
ainda mais aqui: **menção não é ação**. Uma lei cita outras leis o tempo todo —
"nos termos da Lei Complementar nº 199", "aplicando-se o art. 8º da Lei nº X",
"com a alteração trazida nesta Lei". Nada disso é alteração.

Então só entram as construções em que **a própria lei declara o que faz**:

    "ALTERA A LEI ESTADUAL Nº 8.203, DE 10 DE DEZEMBRO DE 2018"    (ementa)
    "Modifique-se o caput do artigo 2º da Lei n.º 8.203"            (imperativo)
    "O § 3º do art. 8º da Lei Complementar nº 106 ... passa a vigorar" (sujeito + verbo)
    "Ficam revogados o §2º do artigo 26 da Lei Complementar nº 106"  (performativo)
    "Fica acrescido ao art. 7º da Lei Complementar nº 106"           (performativo)

E ficam de fora:

    "revogadas as disposições em contrário"          fórmula de estilo, sem alvo
    "nos termos do art. 8º da Lei Complementar nº 199"  citação
    "práticas previstas na Lei Estadual nº 9.173"    citação
    "com a alteração trazida nesta Lei Complementar"  descrição
    "revogando a Portaria nº 743"                    gerúndio descritivo

A exceção é "revogando-se", que é reflexivo e performativo ("...passa a vigorar
com a seguinte redação, revogando-se suas alíneas e parágrafos"). Ela entra.

O texto novo da norma alterada, que vem entre aspas depois de "com a seguinte
redação:", é removido antes da leitura: dentro dele há artigos numerados e
frases que parecem declarações, mas são a redação dada, não o ato de alterar.
Aspas curtas ("alínea “b”") ficam, porque não são texto novo.


O QUE A SAÍDA CONTÉM
--------------------

Cada relação traz o sentido (`altera`/`revoga`), o alvo (tipo, número, ano e
rótulo), o dispositivo atingido quando a lei o nomeia (`None` = norma inteira),
o artigo da lei que declara e o trecho que prova. O ano só entra quando o texto
o declara; sem ele a identidade não é confirmada e o alvo não casa com o
catálogo. A publicação que sustenta a relação é a da própria lei, que a ficha já
mostra (edição, página e PDF).

Relação não é vigência: "revoga o art. 2º" diz que aquele dispositivo caiu, não
que a norma inteira morreu. É por isso que `dispositivo` existe e é exibido.
"""

from __future__ import annotations

import argparse
import json
import re
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
CATALOGO = RAIZ / "app" / "dados" / "leis-piloto.json"

TIPOS = r"LEI\s+COMPLEMENTAR|LEI|DECRETO-LEI|DECRETO"
NORMA = (
    r"(?P<norma>(?P<tipo>" + TIPOS + r")"
    r"(?:\s+(?:ESTADUAL|FEDERAL))?"
    r"\s*,?\s*(?:N\s*[.º°O]*\s*)?"
    r"(?P<numero>\d[\d\.]*)"
    r"(?:\s*/\s*(?P<ano_barra>\d{4})"
    r"|\s*,?\s*DE\s+(?P<dia>\d{1,2})\s+DE\s+(?P<mes>[A-Za-zÀ-ÿ]+)\s+DE\s+(?P<ano>\d{4}))?)"
)
# Entre o verbo e a norma cabe o dispositivo: "o caput do artigo 2º da",
# "o §§ 3º e 4º do art. 13, o inciso XI do art. 50 ... da". A leitura para no
# ponto que começa outra frase, para não atravessar artigos e pegar a norma
# errada — o erro que este módulo existe para não cometer. "art. 7º" e "n.º"
# passam, porque o ponto deles é seguido de número, não de palavra maiúscula.
ENTRE = r"(?P<entre>(?:(?!\.\s+[A-ZÀ-Ü]).){0,400}?)"
SEPARADOR = r"\s*(?:,\s*)?(?:(?:D[AOE]S?|N[AOE]S?|A[OS]?|EM)\s+)?"

ARTIGO = re.compile(r"(?i)\bArt\.\s*(\d+)\s*([ºo°]?)\s*[-–—]\s+")
TEXTO_NOVO = re.compile(r"“[^”]{60,}”|\"[^\"]{60,}\"", re.S)
VERBO_DECLARADO = re.compile(
    r"(?i)\b(?:MODIFICA|MODIFICAM|MODIFIQUE|MODIFIQUEM|REVOGA|REVOGAM|ACRESCENTA|ACRESCENTAM)[- ]SE\b"
    r"|\bFICA[M]?\b")

# As construções em que a norma-alvo vem depois do verbo.
DEPOIS_DO_VERBO = [
    ("revoga", re.compile(r"\bFICA[M]?\s+REVOGAD[OA]S?\b" + ENTRE + SEPARADOR + NORMA, re.I)),
    ("altera", re.compile(r"\bFICA[M]?\s+ALTERAD[OA]S?\b" + ENTRE + SEPARADOR + NORMA, re.I)),
    ("altera", re.compile(
        r"\bFICA[M]?\s+(?:ACRESCID[OA]S?|ACRESCENTAD[OA]S?)\b" + ENTRE + SEPARADOR + NORMA, re.I)),
    ("revoga", re.compile(r"\bREVOGA[M]?[- ]SE\b" + ENTRE + SEPARADOR + NORMA, re.I)),
    ("altera", re.compile(r"\b(?:MODIFICA|MODIFIQUE)[M]?[- ]SE\b" + ENTRE + SEPARADOR + NORMA, re.I)),
    ("altera", re.compile(r"\bACRESCENTA[M]?[- ]SE\b" + ENTRE + SEPARADOR + NORMA, re.I)),
]

# "O § 3º do art. 8º da Lei Complementar nº 106 ... passa a vigorar": o sujeito
# (o dispositivo) vem antes do verbo, e a norma está no meio dele.
PASSA_A_VIGORAR = re.compile(r"\bPASSA[M]?\s+A\s+VIGORAR\b", re.I)
# "O artigo 24 da Lei ... fica acrescido do inciso X": idem, com o objeto depois.
ACRESCIDO_DEPOIS = re.compile(
    r"\bFICA[M]?\s+(?:ACRESCID[OA]S?|ACRESCENTAD[OA]S?)\s+D[OA]\s+(?P<post>[^.;,]{1,120})", re.I)
# "revogando-se suas alíneas e parágrafos" (reflexivo, ao contrário do gerúndio
# descritivo "revogando a Portaria nº 743", que fica de fora). O PDF às vezes
# quebra a palavra no fim da linha e o hífen desaparece: "revogandose".
REVOGANDO_SE = re.compile(r"\bREVOGANDO[-\s]*SE\b\s+(?P<entre>[^.;:]{0,160})", re.I)

EMENTA_ALTERA = re.compile(
    r"^\s*(?:ALTERA|MODIFICA|ACRESCENTA)\s+(?:(?:A|O|AS|OS)\s+)?"
    r"(?:(?:ARTIGOS?|DISPOSITIVOS?|INCISOS?|PAR[ÁA]GRAFOS?|ANEXOS?)\s+"
    r"(?:[ÀA][OS]?\s+)?)?" + NORMA, re.I)
EMENTA_REVOGA = re.compile(r"^\s*REVOGA\s+(?:(?:A|O|AS|OS)\s+)?" + NORMA, re.I)
EMENTA_REDACAO = re.compile(
    r"^\s*D[ÁA]\s+NOVA\s+REDA[ÇC][ÃA]O\s+(?:[ÀA][OS]?\s+)?" + NORMA, re.I)

TIPO_DO_CATALOGO = {
    "LEI COMPLEMENTAR": "complementar",
    "LEI": "ordinaria",
    "DECRETO-LEI": "decreto-lei",
    "DECRETO": "decreto",
}


def _normalizar(texto: str | None) -> str:
    return re.sub(r"\s+", " ", (texto or "").replace("\r", " ")).strip()


def _sem_texto_novo(texto: str) -> str:
    """Tira o texto entre aspas (a nova redação), que não é declaração desta lei."""
    return TEXTO_NOVO.sub(" (…) ", texto)


def _artigo_de(texto: str, pos: int) -> str:
    """O artigo em que a declaração está: 'Art. 1º'."""
    achado = None
    for m in ARTIGO.finditer(texto, 0, pos):
        achado = m
    return f"Art. {achado.group(1)}{achado.group(2)}" if achado else "Ementa"


def _inicio_do_artigo(texto: str, pos: int) -> int:
    achado = None
    for m in ARTIGO.finditer(texto, 0, pos):
        achado = m
    return achado.start() if achado else 0


def _limpar_dispositivo(bruto: str) -> str | None:
    """O dispositivo como a lei o nomeia, sem o artigo nem a preposição do alvo."""
    s = re.sub(r"(?i)^\s*Art\.\s*\d+\s*[ºo°]?\s*[-–—]\s*", "", bruto)
    # O que vem depois de um segundo verbo é outra relação, e ela é lida à parte.
    s = re.split(
        r"(?i)\b(?:e\s+)?(?:revoga|revogam|modifica|modificam|modifique|modifiquem|acrescenta|acrescentam)[- ]se\b",
        s)[0]
    s = re.sub(r"\s+", " ", s).strip(" ,;:-–—")
    s = re.sub(r"(?i)^(?:aos?|às?|ao|à|nos?|nas?|o|a|os|as|e|suas?)(?:\s+|$)", "", s)
    s = re.sub(r"(?i)\s+(?:d[aoe]s?|n[aoe]s?)$", "", s)
    s = s.strip(" ,;:-–—")
    return s or None


def _alvo(m: re.Match, sentido: str, artigo: str, trecho: str) -> dict:
    tipo = re.sub(r"\s+", " ", m.group("tipo")).upper()
    numero = m.group("numero").rstrip(".")
    ano = m.group("ano_barra") or m.group("ano")
    rotulo = f"{'Lei Complementar' if tipo == 'LEI COMPLEMENTAR' else tipo.title()} nº {numero}"
    if ano:
        rotulo += f"/{ano}"
    return {
        "sentido": sentido,
        "tipo_alvo": TIPO_DO_CATALOGO.get(tipo, tipo.lower()),
        "numero_alvo": int(numero.replace(".", "")),
        "ano_alvo": int(ano) if ano else None,
        "alvo": rotulo,
        "artigo": artigo,
        "trecho": trecho,
    }


def _trecho(texto: str, inicio: int, limite: int = 240) -> str:
    janela = texto[inicio:inicio + limite]
    # O trecho prova a declaração; não precisa invadir o artigo seguinte.
    seguinte = re.search(r"\bArt\.\s*\d", janela[1:])
    if seguinte:
        janela = janela[:seguinte.start() + 1]
    trecho = janela.strip()
    if len(texto) - inicio > len(janela):
        trecho = trecho.rsplit(" ", 1)[0] + "…"
    return trecho


def _ordem_do_artigo(artigo: str) -> int:
    """Ementa antes de tudo; depois a ordem dos artigos, para a leitura seguir o texto."""
    if artigo == "Ementa":
        return 0
    m = re.match(r"Art\.\s*(\d+)", artigo)
    return int(m.group(1)) if m else 9999


def _relacoes_do_corpo(texto: str) -> list[dict]:
    achados: list[dict] = []

    def registrar(sentido: str, alvo: re.Match, dispositivo: str | None,
                  pos_verbo: int, inicio_trecho: int | None = None) -> None:
        achados.append(_alvo(
            alvo, sentido, _artigo_de(texto, pos_verbo),
            _trecho(texto, pos_verbo if inicio_trecho is None else inicio_trecho))
            | {"dispositivo": dispositivo})

    for sentido, padrao in DEPOIS_DO_VERBO:
        for m in padrao.finditer(texto):
            # Uma declaração nunca atravessa o começo de outro artigo.
            if ARTIGO.search(texto[m.start():m.end()]):
                continue
            registrar(sentido, m, _limpar_dispositivo(m.group("entre")), m.start())

    # "O § 3º do art. 8º da Lei ... passa a vigorar": o sujeito traz o alvo.
    for m in PASSA_A_VIGORAR.finditer(texto):
        inicio = _inicio_do_artigo(texto, m.start())
        sujeito = texto[inicio:m.start()]
        if VERBO_DECLARADO.search(sujeito):
            continue  # já lido pelo verbo que declara, e o sujeito está sujo
        normas = list(re.finditer(NORMA, sujeito, re.I))
        if not normas:
            continue
        alvo = normas[-1]
        registrar("altera", re.match(NORMA, alvo.group(0), re.I),
                  _limpar_dispositivo(sujeito[:alvo.start()]), m.start(), inicio)

    # "O artigo 24 da Lei ... fica acrescido do inciso X": idem, objeto depois.
    for m in ACRESCIDO_DEPOIS.finditer(texto):
        inicio = _inicio_do_artigo(texto, m.start())
        sujeito = texto[inicio:m.start()]
        normas = list(re.finditer(NORMA, sujeito, re.I))
        if not normas:
            continue
        alvo = normas[-1]
        antes = _limpar_dispositivo(sujeito[:alvo.start()])
        depois = _limpar_dispositivo(m.group("post"))
        registrar("altera", re.match(NORMA, alvo.group(0), re.I),
                  ", ".join(x for x in (antes, depois) if x) or None, m.start(), inicio)

    # "revogando-se suas alíneas e parágrafos": o alvo é o último artigo citado.
    for m in REVOGANDO_SE.finditer(texto):
        inicio = _inicio_do_artigo(texto, m.start())
        anteriores = list(re.finditer(NORMA, texto[inicio:m.start()], re.I))
        if not anteriores:
            continue
        alvo = anteriores[-1]
        dispositivo = _limpar_dispositivo(m.group("entre"))
        # O artigo citado é o último nomeado antes do verbo — e não o marcador
        # "Art. 16 -" que abre o próprio artigo onde a declaração está.
        citados = [c for c in re.finditer(
            r"(?i)\b(?:artigo|art\.)\s*(\d+)\s*[ºo°]?", texto[inicio:m.start()]) if c.start() > 0]
        if dispositivo and citados and not re.search(r"(?i)\bart", dispositivo):
            dispositivo += f" do art. {citados[-1].group(1)}"
        registrar("revoga", re.match(NORMA, alvo.group(0), re.I), dispositivo, m.start())

    return achados


def achar(ementa: str | None, texto: str | None) -> list[dict]:
    """As relações que a própria lei declara. Ver o cabeçalho da ferramenta."""
    achados: list[dict] = []
    ementa_limpa = _normalizar(ementa)
    corpo = _sem_texto_novo(_normalizar(texto))

    for sentido, padrao in (
        ("altera", EMENTA_ALTERA), ("revoga", EMENTA_REVOGA), ("altera", EMENTA_REDACAO),
    ):
        m = padrao.match(ementa_limpa)
        if m:
            achados.append(_alvo(
                m, sentido, "Ementa", _trecho(ementa_limpa, 0)) | {"dispositivo": None})

    achados.extend(_relacoes_do_corpo(corpo))

    # A mesma relação pode aparecer na ementa e no artigo, ou duas vezes no corpo.
    vistos: set[tuple] = set()
    unicas: list[dict] = []
    for r in achados:
        chave = (r["sentido"], r["tipo_alvo"], r["numero_alvo"], r["ano_alvo"],
                 (r["dispositivo"] or "").lower())
        if chave in vistos:
            continue
        vistos.add(chave)
        unicas.append(r)
    unicas.sort(key=lambda r: (r["sentido"], r["tipo_alvo"], r["numero_alvo"],
                               r["ano_alvo"] or 0, _ordem_do_artigo(r["artigo"]),
                               r["dispositivo"] or ""))
    return unicas


def atualizar(caminho: Path = CATALOGO, ensaio: bool = False) -> list[tuple[dict, list[dict]]]:
    """Recalcula `relacoes` no catálogo. Devolve (lei, relações) de cada uma."""
    leis = json.loads(caminho.read_text(encoding="utf-8"))
    saida = []
    for lei in leis:
        novas = achar(lei.get("ementa"), lei.get("texto"))
        lei["relacoes"] = novas
        saida.append((lei, novas))
    if not ensaio:
        caminho.write_text(
            json.dumps(leis, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    return saida


def autoteste() -> int:
    # --- o caso que abriu a ficha: 11.182 altera o caput do art. 2º da 8.203 ---
    r = achar(
        "ALTERA A LEI ESTADUAL Nº 8.203, DE 10 DE DEZEMBRO DE 2018, QUE “INSTITUI O PROGRAMA”",
        "Art. 1º - Modifique-se o caput do artigo 2º da Lei n.º 8.203, de 10 de dezembro "
        "de 2018, que passa a vigorar com a seguinte redação: “Art. 2º O programa”.",
    )
    assert len(r) == 2, r  # ementa + artigo, o mesmo alvo em dois níveis
    assert {x["sentido"] for x in r} == {"altera"}, r
    assert all(x["tipo_alvo"] == "ordinaria" and x["numero_alvo"] == 8203 for x in r), r
    assert all(x["ano_alvo"] == 2018 for x in r), r
    artigo = next(x for x in r if x["artigo"] == "Art. 1º")
    assert artigo["dispositivo"] == "caput do artigo 2º", artigo
    assert artigo["trecho"].startswith("Modifique-se o caput do artigo 2º"), artigo
    assert r[0]["artigo"] == "Ementa" and r[0]["dispositivo"] is None, r[0]

    # --- 11.246 altera a ementa e dois artigos da Lei 2.174/1993 ---
    texto = (
        "Art. 1º - Modifica-se a ementa da Lei n.º 2.174, de 28 de outubro de 1993, "
        "que passa a vigorar com a seguinte redação: “ESTABELECE A CRIAÇÃO”."
        " Art. 2º - Modifica-se o artigo 2º da Lei n.º 2.174, de 28 de outubro de 1993, "
        "que passa a vigorar com a seguinte redação: “Art. 2º Os cinemas”."
        " Art. 3º - Modifica-se o artigo 4º da Lei n.º 2.174, de 28 de outubro de 1993."
    )
    r = achar("ALTERA A LEI ESTADUAL N.º 2.174, DE 28 DE OUTUBRO DE 1993", texto)
    assert [x["dispositivo"] for x in r if x["artigo"] != "Ementa"] == [
        "ementa", "artigo 2º", "artigo 4º"], r
    assert all(x["ano_alvo"] == 1993 for x in r), r

    # --- LC 226/2025: altera a LC 15 inteira e revoga dispositivos dela ---
    texto = (
        "Art. 1º - A Lei Complementar n.º 15, de 25 de novembro de 1980, passa a vigorar "
        "com as seguintes alterações: “Art. 3º (...)”."
        " Art. 10 - Durante o programa, o provimento dos cargos previsto no caput do art. 11 "
        "da Lei Complementar n.º 15, de 25 de novembro de 1980, com a alteração trazida "
        "nesta Lei Complementar, somente poderá ser efetivado com autorização."
        " Art. 11 - Ficam revogados o §§ 3º e 4º do art. 13, o inciso XI do art. 50, "
        "o art. 57-C, o parágrafo único do art. 63 e o inciso II do art. 85 da "
        "Lei Complementar n.º 15, de 25 de novembro de 1980."
    )
    r = achar("ALTERA A LEI COMPLEMENTAR N.º 15, DE 25 DE NOVEMBRO DE 1980, QUE INSTITUI", texto)
    altera = [x for x in r if x["sentido"] == "altera"]
    revoga = [x for x in r if x["sentido"] == "revoga"]
    assert altera and all(x["tipo_alvo"] == "complementar" and x["numero_alvo"] == 15 for x in altera), r
    assert all(x["dispositivo"] is None for x in altera), altera
    assert len(revoga) == 1 and revoga[0]["artigo"] == "Art. 11", revoga
    assert revoga[0]["dispositivo"].startswith("§§ 3º e 4º do art. 13"), revoga
    assert "inciso II do art. 85" in revoga[0]["dispositivo"], revoga
    # Art. 10 é citação ("com a alteração trazida"), não relação.
    assert not any(x["artigo"] == "Art. 10" for x in r), r

    # --- 10.434/2024: altera o Anexo da Lei 5.645/2010 ---
    r = achar(
        "ALTERA A LEI Nº 5.645, DE 6 DE JANEIRO DE 2010, INSTITUINDO O \"DIA DO MAGISTÉRIO\"",
        "Art. 2º - O Anexo da Lei nº 5.645, de 6 de janeiro de 2010, passa a vigorar com a "
        "seguinte redação: “CALENDÁRIO (...)”.",
    )
    assert [x["dispositivo"] for x in r if x["artigo"] == "Art. 2º"] == ["Anexo"], r

    # --- LC 215/2023: o caso grande, com alteração e revogação parciais ---
    texto = (
        "Art. 1º - Fica acrescido ao art. 7º da Lei Complementar nº 106, de 3 de janeiro "
        "de 2003, um novo inciso I, com a seguinte redação: “Art. 7º (...)”."
        " Art. 2º - O § 3º do art. 8º da Lei Complementar nº 106, de 3 de janeiro de 2003, "
        "passa a vigorar com a seguinte redação: “Art. 8º (...)”."
        " Art. 10 - O artigo 24 da Lei Complementar nº 106, de 3 de janeiro de 2003, fica "
        "acrescido do inciso X e do parágrafo único, com as seguintes redações: “Art. 24”."
        " Art. 11 - Modifica-se o caput, o §1º do artigo 26 e revoga-se o §2º do artigo 26 "
        "da Lei Complementar nº 106, de 3 de janeiro de 2003."
        " Art. 16 - O artigo 106, caput, da Lei Complementar nº 106, de 3 de janeiro de 2003, "
        "passa a vigorar com a seguinte redação, revogando-se suas alíneas e parágrafos: “Art.”"
        " Art. 29 - Ficam revogados o inciso VI e o parágrafo único do art. 6º, bem como a "
        "alínea “b” do inciso III do art. 39 da Lei Complementar nº 106, de 3 de janeiro de 2003."
    )
    r = achar("ALTERA A LEI COMPLEMENTAR Nº 106, DE 3 DE JANEIRO DE 2003", texto)
    altera = [x for x in r if x["sentido"] == "altera" and x["artigo"] != "Ementa"]
    revoga = [x for x in r if x["sentido"] == "revoga"]
    assert [x["dispositivo"] for x in altera if x["artigo"] == "Art. 1º"] == ["art. 7º"], altera
    assert [x["dispositivo"] for x in altera if x["artigo"] == "Art. 2º"] == ["§ 3º do art. 8º"], altera
    assert [x["dispositivo"] for x in altera if x["artigo"] == "Art. 10"] == [
        "artigo 24, inciso X e do parágrafo único"], altera
    # Art. 11: o caput e o §1º são alterados; o §2º é revogado — e não um no lugar do outro.
    assert [x["dispositivo"] for x in altera if x["artigo"] == "Art. 11"] == [
        "caput, o §1º do artigo 26"], altera
    assert any(x["artigo"] == "Art. 11" and x["dispositivo"] == "§2º do artigo 26" for x in revoga), revoga
    # Art. 16: a alteração do art. 106 e a revogação das alíneas e parágrafos dele.
    assert [x["dispositivo"] for x in altera if x["artigo"] == "Art. 16"] == [
        "artigo 106, caput"], altera
    assert any(x["artigo"] == "Art. 16" and x["dispositivo"] == "alíneas e parágrafos do art. 106"
               for x in revoga), revoga
    assert any(x["artigo"] == "Art. 29" and "inciso VI" in (x["dispositivo"] or "") for x in revoga), revoga

    # --- o que NÃO PODE ser achado, e é o ponto desta ferramenta ---
    negativos = [
        ("", "Revogadas as disposições em contrário."),
        ("", "Aos Procuradores aplica-se o disposto no art. 8º da Lei Complementar n.º 199, "
             "de 09 de fevereiro de 2022."),
        ("", "As empresas que comprovarem práticas previstas na Lei Estadual n.º 9.173, "
             "de 6 de janeiro de 1990, terão preferência."),
        ("", "com a alteração trazida nesta Lei Complementar, somente poderá ser efetivado."),
        ("", "o valor estabelecido no Anexo I do Decreto Estadual nº 50.240, alterado pela "
             "Portaria nº 3"),
        ("", "revogando a Portaria LOTERJ/GP nº 743"),
        ("", "de 3 de janeiro de 2003, passa a vigorar com a seguinte redação"),
        ("", "Art. 5º - Esta lei entra em vigor na data de sua publicação."),
    ]
    for ementa, corpo in negativos:
        assert achar(ementa, corpo) == [], (ementa, corpo, achar(ementa, corpo))

    # A nova redação entre aspas não é declaração desta lei.
    assert achar("", "Art. 1º - Dá nova redação: “Revoga-se a Lei nº 1.234, de 1 de janeiro "
                     "de 2020, e dá outras providências, com texto longo o bastante para ser "
                     "tratado como texto novo.”") == [], "texto novo virou relação"

    # --- construções de ementa que também declaram ---
    for ementa in (
        "REVOGA A LEI Nº 1.234, DE 1 DE JANEIRO DE 2020",
        "DÁ NOVA REDAÇÃO À LEI Nº 1.234, DE 1 DE JANEIRO DE 2020",
        "ACRESCENTA ARTIGO À LEI Nº 1.234, DE 1 DE JANEIRO DE 2020",
    ):
        r = achar(ementa, None)
        assert len(r) == 1 and r[0]["sentido"] in ("altera", "revoga"), (ementa, r)
        assert r[0]["numero_alvo"] == 1234 and r[0]["ano_alvo"] == 2020, (ementa, r)
        assert r[0]["dispositivo"] is None, (ementa, r)

    # Número sem data: o alvo é lido, mas o ano fica nulo (identidade não confirmada).
    r = achar("ALTERA A LEI Nº 1.234", None)
    assert r[0]["ano_alvo"] is None, r

    # A mesma relação repetida no corpo não vira duas linhas.
    r = achar("", "Art. 1º - Fica revogado o art. 2º da Lei nº 1.234, de 1 de janeiro de 2020."
                  " Art. 2º - Revoga-se o art. 2º da Lei nº 1.234, de 1 de janeiro de 2020.")
    assert len(r) == 1, r

    # Um a norma inteira, outro um anexo: não confundir os dois alcances.
    r = achar("", "Art. 1º - Fica revogado o Anexo Único da Lei nº 1.234, de 1 de janeiro de 2020.")
    assert r[0]["dispositivo"] == "Anexo Único", r

    print("autoteste: tudo certo")
    return 0


def main() -> int:
    p = argparse.ArgumentParser(
        description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--autoteste", action="store_true")
    p.add_argument("--atualizar", action="store_true",
                   help="recalcula o campo relacoes do catálogo do piloto")
    p.add_argument("--ensaio", action="store_true", help="mostra o que faria, sem gravar")
    p.add_argument("--catalogo", type=Path, default=CATALOGO)
    o = p.parse_args()

    if o.autoteste:
        return autoteste()
    if not o.atualizar and not o.ensaio:
        p.print_help()
        return 2

    saida = atualizar(o.catalogo, o.ensaio)
    com_relacao = sum(1 for _, r in saida if r)
    print(f"{len(saida)} leis lidas, {com_relacao} com relações declaradas"
          + (" (ensaio, nada gravado)" if o.ensaio else ""))
    for lei, relacoes in saida:
        if relacoes:
            print(f"  {lei['id']}: " + "; ".join(
                f"{r['sentido']} {r['alvo']}" + (f" ({r['dispositivo']})" if r["dispositivo"] else "")
                for r in relacoes))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
