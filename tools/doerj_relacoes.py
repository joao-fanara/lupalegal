"""Acha o que cada ato altera, revoga ou regulamenta.

    python tools/doerj_relacoes.py
    python tools/doerj_relacoes.py --ensaio
    python tools/doerj_relacoes.py --autoteste

Lê o que já está no banco, escreve em `ato_relacoes`. Ligação pelo ambiente,
igual ao `doerj_carregar.py`.


ISTO RESPONDE A ÚNICA PERGUNTA QUE IMPORTA
------------------------------------------

Quem procura uma norma não quer o texto: quer saber se ela ainda vale. Sem a
cadeia de alterações e revogações, o portal devolve com toda a confiança um
texto que pode estar morto há seis anos, e quem lê não tem como saber.


POR QUE ELE ACHA MENOS DO QUE PODERIA, DE PROPÓSITO
---------------------------------------------------

Nas 850 matérias das três primeiras edições, 78 mencionam alguma relação. Mas
menção não é ação, e a diferença é tudo:

    "ALTERA A PORTARIA SEDES Nº 102 DE 14 DE AGOSTO DE 2026"
        -> este ato altera aquela portaria. É relação.

    "o valor estabelecido no Anexo I do Decreto Estadual nº 50.240, alterado..."
        -> o decreto foi alterado por outra coisa, em outro momento. É contexto.

    "regulamentada pelo Decreto nº 43.510"
        -> quem regulamenta é o outro. É contexto.

Um extrator que pegue as três avisa que normas vivas foram revogadas. Num portal
de normas, esse é o pior erro possível: alguém deixa de cumprir uma regra que
vale, ou cumpre uma que não vale mais, e o erro tem a nossa assinatura.

Então aqui só entram as construções em que **o ato declara o que ele mesmo
faz**: a ementa começando pelo verbo, e as fórmulas "fica revogado" e
"revoga-se", que são performativas e não descritivas. Voz passiva e oração
adjetiva ficam de fora.

Deixar relação verdadeira escapar custa um campo vazio. Inventar relação falsa
custa a credibilidade do portal inteiro. Os dois erros não têm o mesmo peso, e o
código reflete isso.

Tudo que sai daqui entra com `origem='automatico'`. Quem conferir com o olho
muda para `'conferido'`, e o portal mostra a diferença para quem lê.
"""

from __future__ import annotations

import argparse
import os
import re
import sys
import unicodedata

try:
    import pymysql
except ImportError:  # pragma: no cover
    sys.exit("Falta o PyMySQL. Instale com: pip install pymysql")


TIPOS = (
    r"DECRETO[- ]LEI|DECRETO|LEI COMPLEMENTAR|LEI|RESOLU[ÇC][ÃA]O CONJUNTA|"
    r"RESOLU[ÇC][ÃA]O|PORTARIA|DELIBERA[ÇC][ÃA]O|INSTRU[ÇC][ÃA]O NORMATIVA|"
    r"ATO NORMATIVO|ORDEM DE SERVI[ÇC]O|PROVIMENTO"
)

# A sigla do órgão vem em caixa alta e pode ter mais de uma palavra:
# "PORTARIA DER SEI Nº 136", "RESOLUÇÃO CONJUNTA SES/SMS RJ Nº 56". Preposição
# e conjunção ficam de fora, senão "PORTARIA DE 17 DE SETEMBRO" vira sigla.
PALAVRA_DA_SIGLA = r"(?!DE\b|DA\b|DO\b|DAS\b|DOS\b|E\b|EM\b|QUE\b|N[ºo°])[A-ZÀ-Ü][A-ZÀ-Ü\-/\.]{1,20}"

# "Decreto Estadual nº 50.240, de 20 de março de 2026"
# "Portaria SEFAZ/SUPCC nº 1005 de 13 de abril de 2026"
# "Resolução SEFAZ nº 182/2017"  ·  "Portaria SESP/SUBEXEC N.º 31"
NORMA = (
    r"(?P<tipo>" + TIPOS + r")"
    r"(?:\s+(?:ESTADUAL|FEDERAL))?"
    r"(?P<sigla>(?:\s+" + PALAVRA_DA_SIGLA + r"){0,3})"
    r"[,\s]*N\.?[ºo°]?\s*(?P<numero>\d[\d\.]*)"
    r"(?:\s*/\s*(?P<ano_barra>\d{4}))?"
    r"(?:[,\s]+DE\s+(?P<data>\d{1,2}\s+DE\s+[A-ZÀ-Üa-zà-ü]+\s+DE\s+(?P<ano_data>\d{4})"
    r"|\d{1,2}/\d{1,2}/(?P<ano_curto>\d{2,4})))?"
)

# Entre o verbo e a norma cabe pouca coisa, e cada uma dessas foi vista no
# Diário: ", EM PARTE,", "O ART. 1º DA", "DISPOSITIVOS DO".
ARTIGO = r"(?:[OA]S?|D[OA]S?)"

# `dispositivo` diz se o ato atinge um artigo, e não a norma inteira. Revogar o
# art. 2º de uma resolução não revoga a resolução, e confundir as duas faria o
# portal declarar morta uma norma viva. Ver `003-relacao-parcial.sql`.
# Um dispositivo é uma parte da norma: "ART. 12", "ANEXO ÚNICO", "ANEXO XVIII",
# "PARTE II", "INCISOS". Pode vir encadeado, do menor para o maior: "O ARTIGO 12 DO
# ANEXO XVIII, DA PARTE II, DA RESOLUÇÃO SEFAZ Nº 720" (caso real, 2026).
_ROMANO = r"(?:[IVXLC]+|\d+)"
DISPOSITIVO = (
    r"(?:ART(?:IGO)?S?\.?\s*[\dºo°,\s]{1,20}"
    r"|DISPOSITIVOS?|INCISOS?"
    r"|ANEXOS?(?:\s+(?:[ÚU]NICO|" + _ROMANO + r"))?"
    r"|(?:PARTES?|CAP[IÍ]TULOS?|SE[ÇC][ÃA]O|T[ÍI]TULOS?)\s+" + _ROMANO + r")"
)

# "ALTERA OS PRAZOS PREVISTOS NA PORTARIA...": o ato mexe numa parte da norma que
# ele descreve em vez de numerar. Só com um destes particípios, que ligam a parte
# à norma que a contém: "INSTITUÍDO PELA RESOLUÇÃO" não entra, porque aí quem
# existe por força da resolução é o grupo, e alterá-lo não altera a resolução.
OBJETO_DA_NORMA = (
    r"(?:[A-ZÀ-Ü]{3,}(?:\s+[A-ZÀ-Ü]{2,}){0,3}\s+"
    r"(?:PREVISTOS?|ESTABELECIDOS?|CONSTANTES?|FIXADOS?|DEFINIDOS?)\s+(?:NA|NO|N[AO]S)\s+)"
)

# `dispositivo` diz se o ato atinge um parte, e não a norma inteira. Revogar o
# art. 2º de uma resolução não revoga a resolução, e confundir as duas faria o
# portal declarar morta uma norma viva. Ver `003-relacao-parcial.sql`.
ENTRE = (
    r"(?:[,\s]+(?:EM PARTE|PARCIALMENTE|EM SUA TOTALIDADE))?"
    r"[,\s]+(?:" + ARTIGO + r"\s+)?"
    r"(?:(?P<dispositivo>" + DISPOSITIVO + r")(?:\s+D[AEO]S?)?\s*,?\s*"
    r"(?:" + ARTIGO + r"\s+)?"
    r"(?:" + DISPOSITIVO + r"\s*,?\s*D[AEO]S?\s*(?:" + ARTIGO + r"\s+)?){0,3}"
    r"|(?P<objeto>" + OBJETO_DA_NORMA + r"))?"
)

# O Diário às vezes emenda a data do ato na frente da ementa.
DATA_COLADA = r"(?:DE\s+\d{1,2}\s+DE\s+[A-ZÀ-Üa-zà-ü]+\s+DE\s+\d{4}\s+)?"

# As construções em que o ato fala do que ele próprio faz.
DECLARACOES = [
    # "ALTERA A RESOLUÇÃO SEFAZ Nº 182/2017, QUE..."
    ("ementa", re.compile(
        r"^\s*" + DATA_COLADA +
        r"(?P<verbo>ALTERA|REVOGA|REGULAMENTA|RETIFICA|REPUBLICA)[MR]?"
        r"(?:[- ]SE)?" + ENTRE + NORMA, re.I)),

    # "DISPÕE SOBRE A ALTERAÇÃO DA RESOLUÇÃO SECC Nº 163 DE 12 DE AGOSTO DE 2025"
    ("ementa", re.compile(
        r"^\s*" + DATA_COLADA +
        r"DISP[ÕO]E\s+SOBRE\s+A\s+(?P<verbo>ALTERA|REVOGA|RETIFICA|REPUBLICA)[ÇC][ÃA]O"
        + ENTRE + NORMA, re.I)),

    # "Art. 1º - Fica revogado o Decreto n° 45.452, de 17 de novembro de 2015"
    ("artigo", re.compile(
        r"\bFICA(?:M)?\s+(?P<verbo>REVOGAD|ALTERAD|RETIFICAD|REPUBLICAD)[OA]S?"
        + ENTRE + NORMA, re.I)),

    # "Revoga-se a Portaria SEFAZ/SUPCC nº 1005 de 13 de abril de 2026"
    ("artigo", re.compile(
        r"\b(?P<verbo>REVOGA|ALTERA|RETIFICA|REPUBLICA)[- ]SE" + ENTRE + NORMA, re.I)),
]

# Depois de "QUE" ou "PARA" a ementa passa a descrever a norma alvo, e não o que
# este ato faz: "ALTERA A RESOLUÇÃO Nº 182, QUE REGULAMENTA A LEI Nº 7.000".
# A Lei 7.000 não é alterada por ninguém aqui.
FIM_DA_ACAO = re.compile(r"\b(QUE|PARA|NA FORMA|CONFORME|DISPONDO)\b", re.I)

# Uma ementa pode ter dois alvos: "ALTERA A PORTARIA DER SEI Nº 136, DE 26 DE
# FEVEREIRO DE 2026, E A PORTARIA DER SEI Nº 140".
ALVO_EXTRA = re.compile(r"[,\s]+E\s+(?:" + ARTIGO + r"\s+)?" + NORMA, re.I)

RELACAO_DO_VERBO = {
    "ALTERA": "Altera", "ALTERAD": "Altera",
    "REVOGA": "Revoga", "REVOGAD": "Revoga",
    "RETIFICA": "Retifica", "RETIFICAD": "Retifica",
    "REPUBLICA": "Republica", "REPUBLICAD": "Republica",
    "REGULAMENTA": "Regulamenta",
}

# Tipo que o Estado não publica no seu Diário: a relação aponta para fora.
EXTERNOS = ("LEI COMPLEMENTAR", "LEI", "DECRETO-LEI", "DECRETO LEI")


def ligar():
    return pymysql.connect(
        host=os.environ.get("DOERJ_HOST", "127.0.0.1"),
        port=int(os.environ.get("DOERJ_PORT", "3306")),
        user=os.environ.get("DOERJ_USER", "root"),
        password=os.environ.get("DOERJ_SENHA", ""),
        database=os.environ.get("DOERJ_BANCO", "doerj"),
        charset="utf8mb4",
        autocommit=False,
    )


def normalizar_numero(bruto: str) -> str:
    """'50.485' e '50485' são o mesmo número, e têm que casar na busca."""
    return bruto.replace(".", "").lstrip("0") or "0"


def achar(ementa: str | None, texto: str | None) -> list[dict]:
    """As relações declaradas. Ver o cabeçalho para o que fica de fora."""
    achados: list[dict] = []
    vistos: set[tuple] = set()

    fontes = []
    if ementa:
        fontes.append(("ementa", re.sub(r"\s+", " ", ementa)))
    if texto:
        fontes.append(("artigo", re.sub(r"\s+", " ", texto)))

    for onde, padrao in DECLARACOES:
        for origem, conteudo in fontes:
            if origem != onde:
                continue
            for m in padrao.finditer(conteudo):
                verbo = m.group("verbo").upper()
                relacao = RELACAO_DO_VERBO.get(verbo)
                if not relacao:
                    continue

                # Um artigo da norma, ou a norma inteira? A diferença decide
                # se o alvo continua valendo.
                dispositivo = ((m.groupdict().get("dispositivo")
                                or m.groupdict().get("objeto") or "").strip(" ,"))
                alvos = [m]

                # Um segundo alvo ligado por "e", mas só antes de "que": depois
                # do "que" a ementa descreve a norma alvo em vez de agir sobre
                # ela, e o que vem ali não é alterado por este ato.
                resto = conteudo[m.end():]
                corte = FIM_DA_ACAO.search(resto)
                if corte:
                    resto = resto[:corte.start()]
                extra = ALVO_EXTRA.match(resto)
                while extra:
                    alvos.append(extra)
                    resto = resto[extra.end():]
                    extra = ALVO_EXTRA.match(resto)

                for alvo in alvos:
                    a = _alvo(alvo)
                    chave = (relacao, a["tipo_alvo"], normalizar_numero(a["numero_alvo"]))
                    if chave in vistos:
                        continue
                    vistos.add(chave)

                    achados.append({
                        "tipo_relacao": relacao,
                        **a,
                        "parcial": 1 if dispositivo else 0,
                        "dispositivo": re.sub(r"\s+", " ", dispositivo)[:60] or None,
                        "trecho": alvo.group(0)[:255],
                    })
    return achados


def _alvo(alvo: re.Match) -> dict:
    """Tipo, número, sigla e ano da norma citada, e o rótulo que vai para o banco.

    O rótulo é relido por `--reresolver`, então tem de continuar casando com NORMA.
    """
    tipo = re.sub(r"\s+", " ", alvo.group("tipo")).upper()
    numero = alvo.group("numero").rstrip(".")
    sigla = re.sub(r"\s+", " ", alvo.group("sigla") or "").strip()
    ano = alvo.group("ano_barra") or alvo.group("ano_data") or alvo.group("ano_curto")
    rotulo = " ".join(x for x in (tipo.title(), sigla, f"nº {numero}") if x)
    if ano:
        rotulo += f"/{ano}"
    return {
        "tipo_alvo": tipo,
        "numero_alvo": numero,
        "sigla": sigla,
        "ano_alvo": int(ano) if ano and len(ano) == 4 else None,
        "texto": rotulo[:200],
        "externo": 1 if tipo in EXTERNOS else 0,
    }


# Decreto tem numeração única no Estado. Portaria, resolução e as demais são
# numeradas por órgão: há seis Portarias nº 135 de 2026, e tipo + número + ano
# não diz qual é. Para elas, a sigla citada tem de bater com a do título do alvo.
NUMERACAO_ESTADUAL = ("DECRETO",)

_NORMA = re.compile(NORMA, re.I)


def _sem_acento(s: str) -> str:
    return unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode().upper()


def raiz_da_sigla(sigla: str | None) -> str:
    """'SEFAZ/SUPCC' -> 'SEFAZ', 'DER SEI' -> 'DER', 'DETRAN/RJ' -> 'DETRAN'.

    O órgão é a primeira parte; o resto é setor ou sistema, e o próprio Diário
    ora escreve, ora omite ("Portaria RIOPREV nº 641" e "PORTARIA RIOPREV/PRESI Nº 641").
    """
    partes = re.split(r"[\s/\-.]+", _sem_acento(sigla or "").strip())
    return partes[0] if partes else ""


def sigla_do_titulo(texto: str | None, tipo: str, numero: str) -> str | None:
    """A sigla com que o próprio ato se identifica: 'PORTARIA DER Nº 135 DE...'.

    O título vem depois do cabeçalho do órgão, nas primeiras linhas.
    """
    if not texto:
        return None
    tipo_ = _sem_acento(tipo)
    numero_ = normalizar_numero(numero)
    for m in _NORMA.finditer(re.sub(r"\s+", " ", texto[:1500])):
        if (_sem_acento(re.sub(r"\s+", " ", m.group("tipo"))) == tipo_
                and normalizar_numero(m.group("numero").rstrip(".")) == numero_):
            return (m.group("sigla") or "").strip()
    return None


def resolver(cursor, rel: dict) -> str | None:
    """O alvo já está no nosso acervo? Quase nunca está, e tudo bem.

    Candidato único não basta. Em 04/11/2026, 3 de 20 ligações conferidas
    apontavam para outro órgão (Resolução SEFAZ 359/2022 ligada à Resolução
    SEPOL 359), e a ligação errada muda o status de uma norma que ninguém tocou.
    """
    if rel["externo"]:
        return None
    estadual = _sem_acento(rel["tipo_alvo"]) in NUMERACAO_ESTADUAL
    citada = raiz_da_sigla(rel.get("sigla"))
    if not estadual and not citada:
        return None  # "Portaria nº 135" sem órgão: não há como saber qual é
    cursor.execute(
        "SELECT a.id, LEFT(p.texto, 1500) FROM atos a"
        " LEFT JOIN ato_corpo p ON p.ato_id = a.id"
        " WHERE UPPER(a.tipo)=%s AND REPLACE(a.numero,'.','')=%s"
        + (" AND a.ano=%s" if rel["ano_alvo"] else "")
        + " LIMIT 50",
        (rel["tipo_alvo"].title().upper(), rel["numero_alvo"].replace(".", ""))
        + ((rel["ano_alvo"],) if rel["ano_alvo"] else ()),
    )
    candidatos = cursor.fetchall()
    if not estadual:
        candidatos = [
            c for c in candidatos
            if raiz_da_sigla(sigla_do_titulo(c[1], rel["tipo_alvo"], rel["numero_alvo"]))
            == citada
        ]
    # Dois candidatos é ambiguidade, e ambiguidade resolvida na sorte é pior que
    # ambiguidade declarada: fica nulo, e a curadoria decide.
    return candidatos[0][0] if len(candidatos) == 1 else None


def reresolver(ensaio: bool) -> tuple[int, int, int]:
    """Refaz o destino das relações automáticas já gravadas, relendo o rótulo.

    O cron só reprocessa a janela recente; isto corrige o acervo inteiro sem
    reler 883 mil textos (são ~8 mil relações).
    """
    ligacao = ligar()
    ganhas = perdidas = trocadas = 0
    try:
        with ligacao.cursor() as c:
            c.execute("SELECT id, ato_destino_texto, ato_destino_id FROM ato_relacoes"
                      " WHERE origem = 'automatico' AND externo = 0")
            for rid, rotulo, antes in c.fetchall():
                m = _NORMA.match(rotulo.upper())
                depois = resolver(c, _alvo(m)) if m else None
                if depois == antes:
                    continue
                if antes is None:
                    ganhas += 1
                elif depois is None:
                    perdidas += 1
                else:
                    trocadas += 1
                if ensaio:
                    print(f"  {rotulo[:44]:46} {antes or '—':40} -> {depois or '—'}")
                else:
                    c.execute("UPDATE ato_relacoes SET ato_destino_id=%s WHERE id=%s",
                              (depois, rid))
            if not ensaio:
                atualizar_status(c)
        if ensaio:
            ligacao.rollback()
        else:
            ligacao.commit()
    except Exception:
        ligacao.rollback()
        raise
    finally:
        ligacao.close()
    return ganhas, perdidas, trocadas


def atualizar_status(cursor) -> None:
    """Recalcula a vigência de cada ato a partir das relações recebidas.

    A ordem importa e é esta: **primeiro tudo volta a Ativo**, depois marca o
    que foi alterado, e só então o que foi revogado.

    Sem o retorno ao início, um ato que deixasse de ser revogado — porque a
    relação foi corrigida na curadoria — continuaria marcado como revogado para
    sempre. Status que só anda num sentido acaba errado, e aqui errar quer dizer
    dizer a alguém que uma norma vigente não vale.

    E **só revogação total derruba a norma**: `parcial = 0`. Revogar o art. 2º
    não revoga a resolução, e confundir as duas é o erro que a migração 003
    existe para impedir.
    """
    cursor.execute("UPDATE atos SET status = 'Ativo' WHERE status <> 'Ativo'")

    cursor.execute(
        "UPDATE atos a SET a.status = 'Alterado' WHERE EXISTS ("
        " SELECT 1 FROM ato_relacoes r WHERE r.ato_destino_id = a.id"
        " AND (r.tipo_relacao = 'Altera' OR r.parcial = 1))"
    )
    cursor.execute(
        "UPDATE atos a SET a.status = 'Revogado' WHERE EXISTS ("
        " SELECT 1 FROM ato_relacoes r WHERE r.ato_destino_id = a.id"
        " AND r.tipo_relacao = 'Revoga' AND r.parcial = 0)"
    )


def processar(ensaio: bool, desde: str | None = None, ate: str | None = None) -> tuple[int, int, int]:
    """`desde` restringe a leitura e a troca aos atos publicados a partir dessa
    data. É o que o cron usa: o acervo inteiro (883 mil atos, desde 2008) passa
    dos 120 s de CPU que a hospedagem dá a um processo. O status continua
    recalculado para todos, porque isso é SQL e roda no MySQL.

    `ate` fecha a janela no outro lado: é o que a recarga histórica usa, um mês
    por vez, porque "desde janeiro" lê dez meses de atos e passa do limite."""
    ligacao = ligar()
    limite = [d for d in (desde, ate) if d]
    onde = (" WHERE a.data_pub >= %s" if desde else "") + (
        (" AND" if desde else " WHERE") + " a.data_pub <= %s" if ate else "")
    gravadas = resolvidas = 0
    atos_com = 0
    try:
        with ligacao.cursor() as c:
            c.execute(
                "SELECT a.id, a.ementa, p.texto FROM atos a"
                " LEFT JOIN ato_corpo p ON p.ato_id = a.id" + onde,
                tuple(limite),
            )
            linhas = c.fetchall()

            if not ensaio:
                c.execute(
                    "DELETE FROM ato_relacoes WHERE origem = 'automatico'"
                    + (" AND ato_id IN (SELECT id FROM atos a" + onde + ")" if limite else ""),
                    tuple(limite),
                )

            for ato_id, ementa, texto in linhas:
                relacoes = achar(ementa, texto)
                if not relacoes:
                    continue
                atos_com += 1
                for r in relacoes:
                    destino = resolver(c, r)
                    if destino:
                        resolvidas += 1
                    if ensaio:
                        marca = f" (só {r['dispositivo']})" if r["parcial"] else ""
                        print(f"  {ato_id[:44]:46} {r['tipo_relacao']:12} "
                              f"{(r['texto'][:36] + marca)[:52]:54} {destino or '—'}")
                    else:
                        c.execute(
                            "INSERT INTO ato_relacoes (ato_id, tipo_relacao,"
                            " ato_destino_texto, ato_destino_id, externo, parcial,"
                            " dispositivo, origem, detalhes)"
                            " VALUES (%s,%s,%s,%s,%s,%s,%s,'automatico',%s)",
                            (ato_id, r["tipo_relacao"], r["texto"], destino,
                             r["externo"], r["parcial"], r["dispositivo"],
                             r["trecho"]),
                        )
                    gravadas += 1

        if not ensaio:
            with ligacao.cursor() as c:
                atualizar_status(c)

        if ensaio:
            ligacao.rollback()
        else:
            ligacao.commit()
    except Exception:
        ligacao.rollback()
        raise
    finally:
        ligacao.close()
    return gravadas, resolvidas, atos_com


def autoteste() -> int:
    # --- o que TEM que ser achado ---
    r = achar("REVOGA O DECRETO N° 45.452, DE 17 DE NOVEMBRO DE 2015, E DÁ OUTRAS PROVIDÊNCIAS.", None)
    assert len(r) == 1, r
    assert r[0]["tipo_relacao"] == "Revoga"
    assert r[0]["numero_alvo"] == "45.452", r[0]
    assert r[0]["ano_alvo"] == 2015, r[0]
    assert r[0]["externo"] == 0

    r = achar("ALTERA A RESOLUÇÃO SEFAZ Nº 182/2017, QUE REGULAMENTA A LEI Nº 7.000", None)
    assert r[0]["tipo_relacao"] == "Altera" and r[0]["numero_alvo"] == "182", r[0]
    assert r[0]["ano_alvo"] == 2017, r[0]

    r = achar("REGULAMENTA A LEI Nº 11.236, DE 22 DE JUNHO DE 2026", None)
    assert r[0]["tipo_relacao"] == "Regulamenta"
    # Lei é do Legislativo: a relação aponta para fora do nosso acervo.
    assert r[0]["externo"] == 1, r[0]

    r = achar(None, "Art. 1º - Fica revogado o Decreto n° 45.452, de 17 de novembro de 2015.")
    assert r and r[0]["tipo_relacao"] == "Revoga" and r[0]["numero_alvo"] == "45.452", r
    assert r[0]["parcial"] == 0, "revogação da norma inteira virou parcial"

    # --- a distinção que impede o portal de matar norma viva ---
    #
    # Caso real: a Resolução SES/SMS 4.281 altera o art. 1º e revoga o art. 2º
    # da Resolução Conjunta 564/2018. A 564 continua em vigor, e um portal que
    # leia só "Revoga" diz a quem consulta que ela morreu.
    r = achar(None,
              "Fica alterado o art. 1º da Resolução Conjunta SES/SMS/RJ nº 564, "
              "de 17 de outubro de 2018, que passa a vigorar. "
              "Fica revogado o art. 2º da Resolução Conjunta SES/SMS/RJ nº 564, "
              "de 17 de outubro de 2018.")
    assert len(r) == 2, r
    assert {x["tipo_relacao"] for x in r} == {"Altera", "Revoga"}, r
    assert all(x["parcial"] == 1 for x in r), r
    assert all(x["numero_alvo"] == "564" for x in r), r
    revoga = next(x for x in r if x["tipo_relacao"] == "Revoga")
    assert "2" in (revoga["dispositivo"] or ""), revoga

    r = achar(None, "Revoga-se a Portaria SEFAZ/SUPCC nº 1005 de 13 de abril de 2026.")
    assert r and r[0]["tipo_relacao"] == "Revoga" and r[0]["numero_alvo"] == "1005", r

    # --- as seis ementas reais que o detector perdia (amostra de 2026-10-03) ---
    #
    # Todas alteram só uma parte da norma, e por isso `parcial` tem de vir 1:
    # a norma alvo continua em vigor.
    for ementa, numero, ano in (
        ("ALTERA O ANEXO ÚNICO DA PORTARIA SAF N° 152 DE 06 DE OUTUBRO DE 2021.", "152", 2021),
        ("ALTERA O ARTIGO 12 DO ANEXO XVIII, DA PARTE II, DA RESOLUÇÃO SEFAZ Nº 720, "
         "DE 04 DE FEVEREIRO DE 2014.", "720", 2014),
        ("ALTERA O ART. 1º RESOLUÇÃO Nº 6296 DE 21 DE OUTUBRO DE 2024, QUE DISPÕE SOBRE A "
         "DELEGAÇÃO DE COMPETÊNCIA.", "6296", 2024),
        ("ALTERA OS PRAZOS PREVISTOS NA PORTARIA DETRAN/RJ Nº 6795, DE 07 DE MAIO DE 2025, "
         "E DÁ OUTRAS PROVIDÊNCIAS.", "6795", 2025),
    ):
        r = achar(ementa, None)
        assert len(r) == 1, (ementa, r)
        assert r[0]["tipo_relacao"] == "Altera" and r[0]["numero_alvo"] == numero, (ementa, r)
        assert r[0]["ano_alvo"] == ano, (ementa, r)
        assert r[0]["parcial"] == 1, ("alterar uma parte não pode virar alteração total", ementa, r)

    # --- e as que têm de continuar de fora ---
    #
    # Alterar a composição de um grupo, mesmo que ele tenha sido criado por uma
    # resolução, não altera a resolução. Era um dos 24 acertos da rejeição.
    assert achar("ALTERA A COMPOSIÇÃO DO GRUPO DE TRABALHO INSTITUÍDO PELA RESOLUÇÃO PGE "
                 "Nº 5.049, DE 19 DE FEVEREIRO DE 2024, COM O OBJETIVO DE ELABORAR.", None) == []
    assert achar("ALTERA MEMBROS NA COMISSÃO DE ACOMPANHAMENTO E FISCALIZAÇÃO DO CONTRATO "
                 "Nº 009/2025.", None) == []
    assert achar("ALTERA A LOTAÇÃO DOS PROCURADORES DO ESTADO QUE MENCIONA.", None) == []

    # --- o que NÃO PODE ser achado, e é o ponto desta ferramenta ---
    assert achar(None, "o valor estabelecido no Anexo I do Decreto Estadual nº 50.240, "
                       "alterado pela Portaria nº 3") == [], "voz passiva virou relação"
    assert achar(None, "a matéria regulamentada pelo Decreto nº 43.510 dispõe") == [], \
        "oração adjetiva virou relação"
    assert achar(None, "revogadas as disposições em contrário") == [], \
        "fórmula de estilo sem alvo virou relação"
    assert achar(None, "nos termos do Decreto nº 2479, de 08/03/79") == [], \
        "simples citação virou relação"
    assert achar(None, "revogando a Portaria LOTERJ/GP nº 743") == [], \
        "gerúndio descritivo virou relação"

    # Repetição no mesmo ato não vira duas linhas.
    r = achar("REVOGA O DECRETO Nº 45.452",
              "Fica revogado o Decreto nº 45452. Revoga-se o Decreto n° 45.452.")
    assert len(r) == 1, r

    # --- as cinco construções que escapavam, achadas no Diário de verdade ---
    r = achar("ALTERA O ART. 1º DA PORTARIA SECC/DGF Nº 44 DE 2 DE MARÇO DE 2026", None)
    assert r and r[0]["numero_alvo"] == "44", r

    r = achar("ALTERA, EM PARTE, A PORTARIA FUNARJ SEI Nº 1432, DE 13 DE JULHO DE 2026", None)
    assert r and r[0]["numero_alvo"] == "1432", r

    # Sigla de duas palavras: "PORTARIA DER SEI Nº 136".
    r = achar("ALTERA A PORTARIA DER SEI Nº 136, DE 26 DE FEVEREIRO DE 2026, "
              "E A PORTARIA DER SEI Nº 140, DE 18 DE MARÇO DE 2026", None)
    assert len(r) == 2, r
    assert {x["numero_alvo"] for x in r} == {"136", "140"}, r

    r = achar("DE 17 DE SETEMBRO DE 2026 ALTERA A PORTARIA SESP/SUBEXEC N.º 31 "
              "DE 15 DE DEZEMBRO DE 2025", None)
    assert r and r[0]["numero_alvo"] == "31", r

    r = achar("DISPÕE SOBRE A ALTERAÇÃO DA RESOLUÇÃO SECC Nº 163 DE 12 DE AGOSTO DE 2025", None)
    assert r and r[0]["tipo_relacao"] == "Altera" and r[0]["numero_alvo"] == "163", r

    # O que vem depois de "QUE" descreve o alvo, e não é alterado por este ato.
    r = achar("ALTERA A RESOLUÇÃO SEFAZ Nº 182/2017, QUE REGULAMENTA A LEI Nº 7.000 "
              "E A LEI Nº 2.657", None)
    assert len(r) == 1 and r[0]["numero_alvo"] == "182", r

    # Alterar coisa que não é norma continua não sendo relação.
    for nao in ("ALTERA O AUXÍLIO-ADOÇÃO NA FORMA QUE MENCIONA.",
                "ALTERA A LOTAÇÃO DO PROCURADOR DO ESTADO QUE MENCIONA.",
                "ALTERA DISPOSITIVOS DO DECRETO"):
        assert achar(nao, None) == [], (nao, achar(nao, None))

    assert normalizar_numero("50.485") == normalizar_numero("50485") == "50485"
    assert normalizar_numero("0012") == "12"

    # --- o resolver: candidato único de outro órgão não é o alvo (04/11/2026) ---
    assert raiz_da_sigla("SEFAZ/SUPCC") == "SEFAZ"
    assert raiz_da_sigla("DER SEI") == "DER"
    assert raiz_da_sigla("RIOPREV/PRESI") == raiz_da_sigla("RIOPREV") == "RIOPREV"
    assert raiz_da_sigla("") == raiz_da_sigla(None) == ""

    # Começos reais de texto, tirados do banco de produção.
    sepol = ("ATO DO SECRETÁRIO RESOLUÇÃO SEPOL Nº 359 DE 05 DE MAIO DE 2022 "
             "CONCEDE PROMOÇÃO POR ANTIGUIDADE")
    der = ("FUNDAÇÃO DEPARTAMENTO DE ESTRADAS DE RODAGEM DO ESTADO DO RIO DE JANEIRO "
           "ATO DO PRESIDENTE PORTARIA DER Nº 135 DE 05 DE FEVEREIRO DE 2026 DE")
    sepm = ("SECRETARIA DE ESTADO DE POLÍCIA MILITAR ATO DO ORDENADOR "
            "PORTARIA SEPM/DIT SEI Nº 135 DE 4 DE MAIO DE 2026")
    assert sigla_do_titulo(sepol, "RESOLUÇÃO", "359") == "SEPOL"
    assert sigla_do_titulo(der, "PORTARIA", "135") == "DER"
    assert raiz_da_sigla(sigla_do_titulo(sepm, "PORTARIA", "135")) == "SEPM"
    assert sigla_do_titulo(der, "PORTARIA", "136") is None, "número errado casou"
    assert sigla_do_titulo(None, "PORTARIA", "135") is None

    class Cursor:
        def __init__(self, linhas):
            self.linhas = linhas
        def execute(self, *_):
            pass
        def fetchall(self):
            return self.linhas

    def rel(texto_citado):
        return _alvo(_NORMA.match(texto_citado))

    # O caso que motivou a correção: único candidato, órgão errado.
    assert resolver(Cursor([("sepol-359", sepol)]), rel("RESOLUÇÃO SEFAZ Nº 359/2022")) is None
    # Seis Portarias 135 de 2026: a sigla escolhe a certa.
    seis = [("der-135", der), ("sepm-135", sepm)]
    assert resolver(Cursor(seis), rel("PORTARIA DER Nº 135/2026")) == "der-135"
    assert resolver(Cursor(seis), rel("PORTARIA SEPM/DIT Nº 135/2026")) == "sepm-135"
    # Sem sigla não há como saber, mesmo com um só candidato.
    assert resolver(Cursor([("der-135", der)]), rel("PORTARIA Nº 135/2026")) is None
    # Decreto é numerado pelo Estado: candidato único continua valendo.
    assert resolver(Cursor([("dec", "DECRETO Nº 43.427")]), rel("DECRETO Nº 43.427/2012")) == "dec"
    assert resolver(Cursor([("a", ""), ("b", "")]), rel("DECRETO Nº 43.427/2012")) is None
    # O rótulo gravado no banco volta a casar com NORMA (é o que --reresolver lê).
    r = achar("ALTERA A PORTARIA DER SEI Nº 136, DE 26 DE FEVEREIRO DE 2026", None)[0]
    assert rel(r["texto"].upper())["sigla"] == "DER SEI", r
    assert rel(r["texto"].upper())["ano_alvo"] == 2026, r

    print("autoteste: tudo certo")
    return 0


def main() -> int:
    p = argparse.ArgumentParser(
        description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter
    )
    p.add_argument("--ensaio", action="store_true",
                   help="mostra o que faria, sem gravar nada")
    p.add_argument("--desde", metavar="AAAA-MM-DD",
                   help="só os atos publicados a partir desta data (o cron usa)")
    p.add_argument("--ate", metavar="AAAA-MM-DD",
                   help="até esta data (a recarga histórica usa, uma janela por vez)")
    p.add_argument("--autoteste", action="store_true")
    p.add_argument("--reresolver", action="store_true",
                   help="refaz o destino das relações já gravadas (com --ensaio, só mostra)")
    o = p.parse_args()

    if o.autoteste:
        return autoteste()
    if o.reresolver:
        ganhas, perdidas, trocadas = reresolver(o.ensaio)
        print(f"\n{ganhas} ganharam destino, {perdidas} perderam, {trocadas} trocaram"
              + (" (ensaio, nada gravado)" if o.ensaio else ""))
        return 0

    gravadas, resolvidas, atos = processar(o.ensaio, o.desde, o.ate)
    verbo = "achadas" if o.ensaio else "gravadas"
    print()
    print(f"{gravadas} relações {verbo}, em {atos} atos")
    print(f"{resolvidas} apontam para ato que já está no acervo")
    print(f"{gravadas - resolvidas} ficam em prosa, à espera da curadoria")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
