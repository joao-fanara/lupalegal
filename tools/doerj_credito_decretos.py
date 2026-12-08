"""Lê o decreto que abre crédito suplementar: quanto, para quem, com que fundamento e de onde vem o dinheiro.

    python tools/doerj_credito_decretos.py --autoteste
    python tools/doerj_credito_decretos.py --carregar          (lê as matérias do banco e grava `credito_decreto`)

É a frente de crédito suplementar (spec 2026-10-22). O ANEXO (programa, natureza, valor) já é lido por `doerj_creditos.py`; aqui
sai o que está no TEXTO do decreto:

    DECRETO Nº 50.460 DE 04 DE SETEMBRO DE 2026 ABRE CRÉDITO SUPLEMENTAR A DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS, NO VALOR
    GLOBAL DE R$ 87.331.201,08, PARA REFORÇO DE DOTAÇÕES ... Art. 1º - Fica aberto crédito suplementar aos Orçamentos Fiscal e
    da Seguridade Social de diversos Órgãos ..., no valor global de R$ 87.331.201,08 (...), na forma do Anexo I. Art. 2º - O crédito
    ... será compensado na forma do § 2º, itens 1, 2 e 3, do art. 120 da Lei Estadual nº 287, de 04 de dezembro de 1979 ...

O QUE ESTE LEITOR NÃO FAZ, DE PROPÓSITO

- Não traduz "itens 1, 2 e 3" em "superávit, excesso, anulação". O decreto não diz o que cada item é (só às vezes diz "com anulação de
  igual valor"), e escrever a legenda de cabeça seria afirmar o que o Diário não escreveu. Guarda os itens como publicados e, à parte,
  as palavras que o próprio decreto usa na frase da compensação.
- Não soma nada. O dinheiro que entra em conta continua sendo o dos anexos verificados.
- Não decide se o crédito é do sistema da SECTI: isso vem das linhas do anexo (UO 40xxx).
"""

from __future__ import annotations

import re
import sys
from decimal import Decimal

MESES = {"JANEIRO": 1, "FEVEREIRO": 2, "MARÇO": 3, "MARCO": 3, "ABRIL": 4, "MAIO": 5, "JUNHO": 6, "JULHO": 7, "AGOSTO": 8,
         "SETEMBRO": 9, "OUTUBRO": 10, "NOVEMBRO": 11, "DEZEMBRO": 12}

RE_TITULO = re.compile(
    r"^(?:\W*RETIFICA[ÇC][ÃA]O\b.{0,160}?(?=\*?\s*DECRETO|\*?\s*LEI))?\W*(?P<tipo_ato>DECRETO|LEI)\s+(?:ESTADUAL\s+)?N[º°o.]*\s*(?P<numero>[\d.]+[A-Z]?)\s+DE\s+(?P<dia>\d{1,2})\s+DE\s+(?P<mes>[A-ZÇÃ]+)\s+DE\s+(?P<ano>\d{4})"
    r"\s+(?P<ementa>.{0,420})", re.I)
RE_ABRE = re.compile(r"ABRE\s+CR[ÉE]DITO\s+(?:ADICIONAL\s+)?(?P<tipo>SUPLEMENTAR|ESPECIAL|EXTRAORDIN[ÁA]RIO)\s+(?:A|AO|À|AOS|ÀS|PARA)\s+(?P<quem>.+?)\s*,\s*NO\s+VALOR", re.I)
# O lookahead recusa o número malformado que o Diário chegou a imprimir ("R$ 378.211,384.96", decreto 50.394): sem ele a regex lia 378.211,38.
_VALOR = r"R\$\s*(?P<v>\d{1,3}(?:\.\d{3})*,\d{2})(?![.,]?\d)"
RE_VALOR_ART1 = re.compile(r"Art\.?\s*1[º°o]?\s*[-–.]?\s*Fica\s+aberto\s+cr[ée]dito.{0,260}?valor\s+(?:global\s+)?de\s+" + _VALOR, re.I)
RE_VALOR_TITULO = re.compile(r"NO\s+VALOR\s+(?:GLOBAL\s+)?DE\s+" + _VALOR, re.I)
RE_VALOR_MODALIDADES = re.compile(r"alterad[ao]s?\s+as\s+modalidades.{0,200}?valor\s+(?:global\s+)?de\s+" + _VALOR, re.I)
RE_ALTERA_ANEXO = re.compile(r"fica\s+alterado\s+o\s+valor\s+estabelecido\s+no\s+anexo.{0,60}?decreto\s+(?:estadual\s+)?n[º°o.]*\s*(?P<n>[\d.]+)", re.I)
# "Art. 2º - O crédito de que trata o artigo anterior será compensado na forma do § 2º, itens 1, 2 e 3, do art. 120 da Lei Estadual nº 287..."
RE_COMPENSACAO = re.compile(r"Art\.?\s*2[º°o]?\s*[-–.]?\s*(?P<frase>O\s+cr[ée]dito.{0,420}?)(?=Art\.?\s*3[º°o]?|$)", re.I)
RE_ITENS = re.compile(r"§\s*(?P<par>\d+)[º°o]?,?\s*(?:ite(?:m|ns)|incisos?)\s+(?P<its>[\d, e]+?)\s*,?\s*do\s+art\.?\s*(?P<art>\d+)[º°o]?\s*,?\s*da\s+(?P<lei>Lei[^,]{0,40}?n[º°o.]*\s*[\d.]+)", re.I)
RE_ORCAMENTO = re.compile(r"art\.?\s*\d+[º°o]?\s+da\s+Lei\s+Estadual\s+n[º°o.]*\s*(?P<n>[\d.]+),\s*de\s+[^,]{3,30}?\s+de\s+(?P<ano>\d{4}),\s*que\s+estima\s+a\s+Receita", re.I)
RE_PROCESSO = re.compile(r"SEI-?\s*(\d{6}/\d{6}/\d{4})")
PALAVRAS_DE_ORIGEM = (("anulacao", r"anula[çc][ãa]o"), ("excesso_de_arrecadacao", r"excesso\s+de\s+arrecada"),
                      ("superavit", r"super[áa]vit"), ("operacao_de_credito", r"opera[çc][õo]es?\s+de\s+cr[ée]dito"),
                      ("reserva_de_contingencia", r"reserva\s+de\s+conting"))


def reais(txt: str) -> Decimal:
    return Decimal(txt.replace(".", "").replace(",", "."))


def ler_decreto(texto: str) -> dict | None:
    """Os dados do decreto que abre crédito, ou None se o texto não é um (matéria que só cita crédito suplementar não é)."""
    t = re.sub(r"\s+", " ", texto or "").strip()
    cab = RE_TITULO.match(t)
    if not cab:
        return None
    abre = RE_ABRE.search(cab.group("ementa") + " ,NO VALOR") if RE_ABRE.search(cab.group("ementa") + " ,NO VALOR") else None
    if not abre:
        return None
    tipo = abre.group("tipo").lower().replace("á", "a")
    quem = re.sub(r"\s+", " ", abre.group("quem")).strip(" ,")
    m_valor = RE_VALOR_ART1.search(t) or RE_VALOR_TITULO.search(t)
    mes = MESES.get(cab.group("mes").upper())
    d = {
        "ato": cab.group("tipo_ato").lower(),
        "numero": cab.group("numero"),
        "data_decreto": f"{cab.group('ano')}-{mes:02d}-{int(cab.group('dia')):02d}" if mes else None,
        "tipo_credito": tipo,
        "beneficiario": quem,
        "global": bool(re.match(r"(?:DIVERSOS\s+)?[ÓO]RG[ÃA]OS", quem, re.I) or re.match(r"DIVERSOS", quem, re.I)),
        "valor_declarado": reais(m_valor.group("v")) if m_valor else None,
    }
    mod = RE_VALOR_MODALIDADES.search(t)
    d["valor_modalidades"] = reais(mod.group("v")) if mod else None
    alt = RE_ALTERA_ANEXO.search(t)
    d["altera_decreto"] = alt.group("n") if alt else None
    comp = RE_COMPENSACAO.search(t)
    frase = comp.group("frase") if comp else ""
    its = RE_ITENS.search(frase)
    d["compensacao_itens"] = sorted({int(x) for x in re.findall(r"\d+", its.group("its"))}) if its else []
    lei = re.sub(r"\s+", " ", its.group("lei")) if its else ""  # fora do f-string: o Python do servidor (3.9) não aceita barra invertida ali
    d["compensacao_fundamento"] = (f"§ {its.group('par')}º, itens {', '.join(map(str, d['compensacao_itens']))}, do art. {its.group('art')} da {lei}") if its else None
    d["compensacao_palavras"] = [nome for nome, rx in PALAVRAS_DE_ORIGEM if re.search(rx, frase, re.I)]
    orc = RE_ORCAMENTO.search(t)
    d["lei_orcamentaria"] = f"{orc.group('n')}/{orc.group('ano')}" if orc else None
    d["processos"] = sorted(set(RE_PROCESSO.findall(t)))
    return d


def autoteste() -> int:
    t1 = ("DECRETO Nº 50.459 DE 04 DE SETEMBRO DE 2026 ABRE CRÉDITO SUPLEMENTAR A SECRETARIA DE ESTADO DESENVOLVIMENTO SOCIAL E DE DIREITOS "
          "HUMANOS - SEDSODH, NO VALOR DE R$ 58.387.729,66 PARA REFORÇO DE DOTAÇÕES CONSIGNADAS AO ORÇAMENTO EM VIGOR E DÁ OUTRAS PROVIDÊNCIAS. "
          "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO, EM EXERCÍCIO, no uso de suas atribuições legais, e CONSIDERANDO: - a Lei Estadual nº 10.899, "
          "de 21 de julho de 2025, que dispõe sobre as diretrizes; - o art. 6º da Lei Estadual nº 11.098, de 08 de janeiro de 2026, que estima a "
          "Receita e fixa a Despesa do Estado do Rio de Janeiro para o exercício financeiro de 2026; - e o que consta do processo nº "
          "SEI-120001/003059/2026; DECRETA: Art. 1º - Fica aberto crédito suplementar aos Orçamentos Fiscal e da Seguridade Social da Secretaria "
          "de Estado Desenvolvimento Social e de Direitos Humanos - SEDSODH, no valor de R$ 58.387.729,66 (cinquenta e oito milhões), na forma do "
          "Anexo I. Art. 2º - O crédito de que trata o artigo anterior será compensado na forma do § 2º, item 3, do art. 120 da Lei Estadual nº 287, "
          "de 04 de dezembro de 1979, com anulação de igual valor nos saldos de dotações orçamentárias, na forma do Anexo I. Art. 3º - Fica alterado")
    d = ler_decreto(t1)
    assert d and d["numero"] == "50.459" and d["data_decreto"] == "2026-09-04" and d["tipo_credito"] == "suplementar", d
    assert d["valor_declarado"] == Decimal("58387729.66") and not d["global"], d
    assert d["compensacao_itens"] == [3] and d["compensacao_palavras"] == ["anulacao"], d
    assert d["compensacao_fundamento"] == "§ 2º, itens 3, do art. 120 da Lei Estadual nº 287", d["compensacao_fundamento"]
    assert d["lei_orcamentaria"] == "11.098/2026" and d["processos"] == ["120001/003059/2026"], d

    t2 = ("DECRETO Nº 50.460 DE 04 DE SETEMBRO DE 2026 ABRE CRÉDITO SUPLEMENTAR A DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS, NO VALOR GLOBAL DE R$ "
          "87.331.201,08, PARA REFORÇO DE DOTAÇÕES. DECRETA: Art. 1º - Fica aberto crédito suplementar aos Orçamentos Fiscal e da Seguridade "
          "Social de diversos Órgãos e Entidades Estaduais, no valor global de R$ 87.331.201,08 (oitenta e sete milhões), na forma do Anexo I. "
          "Art. 2º - O crédito de que trata o artigo anterior será compensado na forma do § 2º, itens 1, 2 e 3, do art. 120 da Lei Estadual nº 287, "
          "de 04 de dezembro de 1979, na forma do Anexo I. Art. 3º - Ficam alteradas as modalidades de aplicação de Órgãos e Entidades Estaduais, "
          "no valor global de R$ 18.209.058,84 (dezoito milhões), na forma do Anexo II.")
    d = ler_decreto(t2)
    assert d["global"] and d["valor_declarado"] == Decimal("87331201.08") and d["valor_modalidades"] == Decimal("18209058.84"), d
    assert d["compensacao_itens"] == [1, 2, 3] and d["compensacao_palavras"] == [], d

    t3 = ("DECRETO Nº 50.470 DE 10 DE SETEMBRO DE 2026 ABRE CRÉDITO SUPLEMENTAR A DIVERSOS ÓRGÃOS, NO VALOR DE R$ 1,00. DECRETA: Art. 1º - Fica aberto "
          "crédito suplementar, no valor de R$ 1.000,00 (mil reais). Art. 2º - O crédito será compensado na forma do § 2º, itens 1 e 3, do art. 120 "
          "da Lei Estadual nº 287, de 1979, com excesso de arrecadação e superávit financeiro. Art. 3º - Fica alterado o valor estabelecido no "
          "Anexo I do Decreto Estadual nº 50.102, de 14 de janeiro de 2026, na forma do Anexo II.")
    d = ler_decreto(t3)
    assert d["valor_declarado"] == Decimal("1000.00") and d["compensacao_palavras"] == ["excesso_de_arrecadacao", "superavit"], d
    assert d["altera_decreto"] == "50.102", d
    # matéria que só cita crédito suplementar não é decreto de abertura
    assert ler_decreto("DECRETO Nº 1 DE 01 DE JANEIRO DE 2026 DISPÕE SOBRE O EXPEDIENTE. Art. 1º - Fica aberto crédito suplementar de R$ 1,00.") is None
    assert ler_decreto("PORTARIA Nº 5 de 2026 ABRE CRÉDITO SUPLEMENTAR A X, NO VALOR DE R$ 1,00") is None
    assert ler_decreto("") is None
    t4 = ("RETIFICAÇÃO D.O. DE 11/03/2026 PÁGINA 03 - 2ª COLUNA *DECRETO Nº 50.149 DE 19 DE FEVEREIRO DE 2026 ABRE CRÉDITO SUPLEMENTAR A DIVERSOS ÓRGÃOS E "
          "ENTIDADES ESTADUAIS, NO VALOR GLOBAL DE R$ 2.000,00, PARA REFORÇO. DECRETA: Art. 1º - Fica aberto crédito suplementar, no valor global de R$ 2.000,00 (dois mil reais).")
    d = ler_decreto(t4)
    assert d and d["numero"] == "50.149" and d["valor_declarado"] == Decimal("2000.00"), d
    d = ler_decreto("*DECRETO Nº 49.958 DE 06 DE NOVEMBRO DE 2025 ABRE CRÉDITO SUPLEMENTAR A DIVERSOS ÓRGÃOS, NO VALOR DE R$ 5,00. DECRETA: Art. 1º - Fica aberto crédito suplementar, no valor de R$ 5,00 (cinco reais).")
    assert d and d["numero"] == "49.958" and d["data_decreto"] == "2025-11-06", d
    d = ler_decreto("DECRETO Nº 50.394 DE 23 DE JULHO DE 2026 ABRE CRÉDITO SUPLEMENTAR A DIVERSOS ÓRGÃOS, NO VALOR GLOBAL DE R$ 378.211,384.96 PARA REFORÇO. DECRETA:")
    assert d and d["valor_declarado"] is None, d     # número malformado no Diário: não lido, em vez de 378.211,38
    print("autoteste credito_decretos: tudo certo")
    return 0


def carregar(desde: int = 2008) -> int:
    """Lê do banco (ligação pelo ambiente, como `doerj_carregar`) as matérias candidatas e grava `credito_decreto`. Idempotente."""
    sys.path.insert(0, str(__import__("pathlib").Path(__file__).resolve().parent))
    from doerj_carregar import ligar

    campos = ("ato_id", "numero", "data_decreto", "tipo_credito", "beneficiario", "e_global", "valor_declarado", "valor_modalidades",
              "altera_decreto", "compensacao_itens", "compensacao_fundamento", "compensacao_palavras", "lei_orcamentaria", "processos")
    sql = (f"INSERT INTO credito_decreto ({', '.join(campos)}) VALUES ({', '.join(['%s'] * len(campos))}) "
           "ON DUPLICATE KEY UPDATE " + ", ".join(f"{c} = VALUES({c})" for c in campos[1:]))
    con = ligar()
    lidos = gravados = 0
    try:
        with con.cursor() as cur:
            for ano in range(desde, 2031):
                for mes in range(1, 13):
                    # Pelo TEXTO, sem filtrar o tipo do ato: o decreto republicado ("*DECRETO Nº ...") e a retificação entram no banco sem tipo
                    # de decreto nem ementa (medido: 23 de 80 decretos de crédito de 2026 ficavam de fora).
                    cur.execute("SELECT a.id, c.texto FROM atos a JOIN ato_corpo c ON c.ato_id = a.id WHERE a.data_pub >= %s AND a.data_pub < %s"
                                " AND LEFT(c.texto, 700) LIKE %s",
                                (f"{ano}-{mes:02d}-01", f"{ano + (mes == 12)}-{(mes % 12) + 1:02d}-01", "%abre cr_dito%"))
                    for ato_id, texto in cur.fetchall():
                        lidos += 1
                        d = ler_decreto(texto)
                        if not d:
                            continue
                        cur.execute(sql, (ato_id, d["numero"], d["data_decreto"], d["tipo_credito"], d["beneficiario"][:300], int(d["global"]),
                                          d["valor_declarado"], d["valor_modalidades"], d["altera_decreto"],
                                          ",".join(map(str, d["compensacao_itens"])) or None, d["compensacao_fundamento"],
                                          ",".join(d["compensacao_palavras"]) or None, d["lei_orcamentaria"], ",".join(d["processos"])[:300] or None))
                        gravados += 1
                con.commit()
                print(f"{ano}: {lidos} matérias lidas, {gravados} decretos de crédito gravados", flush=True)
    finally:
        con.close()
    return 0


if __name__ == "__main__":
    if "--carregar" in sys.argv:
        # --desde ANO: o cron diário relê só o ano da janela; o acervo inteiro passa dos 120 s de CPU da HostGator.
        sys.exit(carregar(int(sys.argv[sys.argv.index("--desde") + 1]) if "--desde" in sys.argv else 2008))
    sys.exit(autoteste())
