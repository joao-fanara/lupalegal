"""Separa o PDF do Diário em matérias, e identifica os atos numerados.

    python tools/doerj_extrair.py dados/2026/09/2026-09-22-parte-i-poder-executivo.pdf
    python tools/doerj_extrair.py dados/2026/09/*.pdf --saida extraido/
    python tools/doerj_extrair.py --autoteste

Escreve um JSONL por PDF, uma linha por matéria. Não toca no banco: carregar é
outra etapa, e separar as duas deixa reprocessar sem mexer em dado publicado.


COMO O DIÁRIO É FEITO POR DENTRO
--------------------------------

Três colunas, numa página de 822 por 1276 pontos. Os blocos de texto começam em
x ≈ 50, 295 e 535, e o agrupamento é limpo o bastante para separar por onde fica
o centro do bloco.

**Cada matéria publicada termina com `Id: 2765345`.** É o identificador da
própria Imprensa Oficial, e é o que torna a separação mecânica em vez de
adivinhada. Foram 265 matérias na edição de 22/09/2026, todos os identificadores
distintos. Guardamos esse número: ele é a chave natural da matéria e faz a
reimportação ser idempotente de graça.

As fontes dizem o papel de cada bloco:

| Fonte | O que é |
|---|---|
| `ArialMT`, `Arial-BoldMT` | o texto das matérias |
| `GalliardITCbyBT-Bold` 10pt | nome do órgão |
| `GalliardITCbyBT-Bold` 7pt | "ADMINISTRAÇÃO VINCULADA" |
| `UniversLTStd*` | o expediente do IOERJ, que não é matéria |
| `FilosofiaBold` | o cabeçalho decorativo, que sai como lixo de codificação |

As duas últimas são descartadas. Sem isso, o expediente da página 2 vaza para
dentro do primeiro decreto, o que aconteceu na primeira versão desta ferramenta.


UMA MATÉRIA NÃO É UM ATO, E ESSA É A PARTE DIFÍCIL
--------------------------------------------------

Matéria é unidade de publicação. Uma pode trazer um decreto só, outra pode trazer
sete nomeações em sequência, e outra pode não ter ato numerado nenhum.

Medido em três edições de setembro de 2026, somando 850 matérias:

- **13% a 23%** trazem ato numerado (`DECRETO Nº 50.484 DE 21 DE...`);
- o resto não traz número: "ATOS DO SECRETÁRIO", "DESPACHOS DO SECRETÁRIO",
  "RETIFICAÇÃO", e sobretudo movimentação de pessoal, que é o grosso do Diário.

Cabeçalho de ato publicado sai em caixa alta. Norma **citada** dentro do texto
sai em caixa mista: "na forma do Decreto nº 25.299, de 19/05/99". Sem essa
distinção, um decreto de 1999 mencionado de passagem virava ato publicado hoje.
Citação é assunto do `ato_relacoes`, não do `atos`.

Por isso esta ferramenta **não descarta o que não reconhece**. Toda matéria vira
uma linha, com `tipo` e `numero` preenchidos quando dá, e `reconhecido: false`
quando não dá. Quem decide se movimentação de pessoal entra no portal é a DP-05,
e essa decisão não cabe a uma ferramenta de extração.

O que é deduzido vai marcado. Ementa deduzida não é ementa publicada, e um portal
que confunde as duas afirma o que ninguém escreveu.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import re
import sys
import unicodedata
from bisect import bisect_left
from datetime import date
from pathlib import Path

try:
    import fitz  # PyMuPDF
except ImportError:  # pragma: no cover
    sys.exit("Falta o PyMuPDF. Instale com: pip install pymupdf")

sys.path.insert(0, str(Path(__file__).resolve().parent))
from lgpd import mascarar  # noqa: E402


# Onde uma coluna acaba e a outra começa, numa página de 822 pontos de largura.
BORDAS = (270, 510)

# Largura mínima de um espaço, em fração da altura da fonte, para ele contar
# como separador de palavra. Abaixo disso é espaçamento decorativo. Ver
# `texto_da_linha` para o porquê de 0,10.
ESPACO_MINIMO = 0.10

# Quantos pontos duas linhas podem diferir em y e ainda serem a mesma linha da
# página. A linha de base oscila décimos de ponto entre fontes diferentes na
# mesma linha; o espaçamento entre linhas neste Diário é de sete pontos.
TOLERANCIA_DA_LINHA = 2.0
# Célula de tabela em mais de uma linha: ver `fechar_celulas`. Medido em listas de
# 2019 a 2023, a segunda linha do nome vem 8 pontos abaixo da primeira.
ENTRELINHA_DA_CELULA = 10.0
INSCRICAO = re.compile(r"\s*\d{5,}")
VAO_DESIGUAL = 3.0
VAO_LARGO = 8.0
VAO_DAS_NOTAS = 15.0

# Blocos cuja fonte predominante é uma destas não são matéria: são o expediente
# do IOERJ e o cabeçalho decorativo da capa.
FONTES_FORA = ("UniversLTStd", "FilosofiaBold")

# Nome de órgão sai em Galliard 10pt, e o marcador de seção da capa em 12pt.
# A mesma fonte em 7pt é a divisória "ADMINISTRAÇÃO VINCULADA", que não é órgão.
TAMANHO_DO_ORGAO = (9.0, 13.0)

# O sumário da capa é escrito com linha pontilhada: "Casa Civil ..........".
# Nada no corpo do Diário faz isso, o que torna a linha pontilhada um sinal
# confiável de onde a capa está.
SUMARIO = re.compile(r"\.{6,}")

# O título do sumário, que só existe na capa e é o que autoriza o corte.
TITULO_DO_SUMARIO = re.compile(r"^S\s*U\s*M\s*Á\s*R\s*I\s*O\s*$", re.I)

# Blocos que só existem na capa, em qualquer coluna: o aviso de edição
# eletrônica, o endereço do portal, o título do caderno e o cabeçalho do ano.
# Sem esta lista, a correção da coluna (ver `cortar_capa`) deixaria a capa
# moderna dentro do primeiro ato quando o sumário estiver em outra coluna.
CAPA = re.compile(
    r"^(ESTA PARTE É EDITADA|www\.rj\.gov\.br|PARTE I\b|ANO [IVXLCDM]+ - Nº|PORTAL DO CIDADÃO)",
    re.I,
)
DATA_SOLTA = re.compile(r"^\d{1,2} DE [A-ZÇÃÉÊÓÁÍÚ]+\s+DE\s+\d{4}$", re.I)

# O que não é órgão, embora saia na mesma fonte.
NAO_E_ORGAO = re.compile(r"^(S\s*U\s*M\s*Á\s*R\s*I\s*O|www\.|ADMINISTRAÇÃO VINCULADA)", re.I)

# O identificador editorial tinha seis algarismos em 2010 e tem sete nas
# edições atuais. Ele ocupa uma linha própria no Diário. Números maiores, os
# que trazem dígito verificador e IDs citados no corpo de um extrato pertencem
# a pessoas ou a outra publicação, portanto não encerram uma matéria.
MARCADOR = re.compile(
    r"(?m)^[ \t]*Id:[ \t]*(\d{6,7})(?!\d|[ \t]*[-/])[ \t]*$"
)

TIPOS = (
    r"LEI COMPLEMENTAR|LEI|DECRETO|RESOLU[ÇC][ÃA]O CONJUNTA|RESOLU[ÇC][ÃA]O|PORTARIA|DELIBERA[ÇC][ÃA]O|"
    r"INSTRU[ÇC][ÃA]O NORMATIVA|ATO NORMATIVO|ORDEM DE SERVI[ÇC]O|AVISO|EDITAL|"
    r"DECIS[ÃA]O|PROVIMENTO|CIRCULAR|COMUNICADO|CONVOCA[ÇC][ÃA]O"
)

CABECALHO = re.compile(
    r"^(?P<tipo>" + TIPOS + r")"
    r"(?P<sigla>[ /][A-ZÀ-Ü][A-ZÀ-Ü\-/\.]{1,20})?"
    r"\s*N[ºo°]?\s*(?P<numero>\d[\d\.\-/]*)"
    r"(?:[,\s]+DE\s+(?P<data>\d{1,2}\s+DE\s+[A-ZÀ-Üa-zà-ü]+\s+DE\s+\d{4}"
    r"|\d{1,2}/\d{1,2}/\d{2,4}))?",
    re.IGNORECASE,
)

MESES = {
    "janeiro": 1, "fevereiro": 2, "março": 3, "marco": 3, "abril": 4,
    "maio": 5, "junho": 6, "julho": 7, "agosto": 8, "setembro": 9,
    "outubro": 10, "novembro": 11, "dezembro": 12,
}

# Onde a ementa acaba e o ato começa a falar.
FIM_DA_EMENTA = re.compile(
    r"^\s*(O|A)\s+(GOVERNADOR|SECRET[ÁA]RI|PRESIDENTE|DIRETOR|CHEFE|MINISTR|"
    r"SUBSECRET|PROCURADOR|CONTROLADOR|CONSELHO|COMISS)",
    re.IGNORECASE,
)

NOME_DO_ARQUIVO = re.compile(r"^(\d{4}-\d{2}-\d{2})-(.+?)(?:-(\d+))?$")

# A etiqueta com que o Diário abre cada matéria: "EXTRATO DE TERMO ADITIVO",
# "DESPACHO DO ORDENADOR DE DESPESAS", "RETIFICAÇÃO". Ver `achar_rotulo`.
ROTULO = re.compile(
    r"^(ATOS?\b|DESPACHOS?\b|APOSTILAS?\b|EXTRATOS?\b|AVISOS?\b|EDITAL\b|"
    r"RETIFICA[ÇC][ÃA]O\b|ERRATA\b|TERMOS?\b|RESULTADOS?\b|CONVOCA[ÇC][ÃA]O\b|"
    r"COMUNICADOS?\b|PORTARIAS?\b|RESOLU[ÇC][ÕO]ES\b|DECRETOS?\b|"
    r"DELIBERA[ÇC][ÕO]ES\b|ACORD[ÃA]O\b|DECIS[ÃA]O\b|CONTRATOS?\b|ORDEM\b|"
    r"INSTRU[ÇC][ÃA]O\b)",
    re.I,
)

# O processo. Aparece em 3 de cada 4 matérias, e é a chave que liga edital,
# contrato, aditivo e pagamento do mesmo objeto — o fio que permite seguir uma
# decisão do começo ao fim.
#
# Dois formatos convivem: o SEI atual (SEI-260003/010809/2024) e o antigo
# (E-26/003.123/2010), que ainda aparece nas edições de 2010 e 2013.
PROCESSO = re.compile(
    r"\b(SEI[- ]?[A-Z]?[- ]?\d{2,6}[/.]\d{3,7}[/.]\d{4}"
    r"|E[- ]\d{2}[/.]\d{3}[./]\d{3,7}[/.]\d{4})",
    re.IGNORECASE,
)

# A entidade que de fato publicou, dentro do sistema da secretaria: FAPERJ,
# UERJ, UENF, CECIERJ, FAETEC e as demais. O Diário a escreve nas primeiras
# linhas da matéria, depois do nome da secretaria.
#
# Isto só passou a funcionar depois do conserto do espaçamento: antes, metade
# desses nomes chegava como "F U N DA Ç Ã O".
UNIDADE = re.compile(
    r"^(FUNDA[ÇC][ÃA]O|UNIVERSIDADE|INSTITUTO|CENTRO|AG[ÊE]NCIA|COMPANHIA|"
    r"AUTARQUIA|DEPARTAMENTO|SUPERINTEND[ÊE]NCIA|EMPRESA|CORPO DE BOMBEIROS|"
    r"POL[ÍI]CIA|PROCURADORIA|CONTROLADORIA|DEFENSORIA|JUNTA|CONSELHO)\b",
    re.I,
)

# "ADMINISTRAÇÃO VINCULADA" é divisória e o nome da secretaria se repete: nem um
# nem outro é a unidade.
NAO_E_UNIDADE = re.compile(r"^(ADMINISTRA[ÇC][ÃA]O VINCULADA|SECRETARIA)\b", re.I)

# Continuação do nome: em caixa alta, sem número, sem pontuação de fim.
CONTINUA_O_NOME = re.compile(r"^[A-ZÀ-Ü][A-ZÀ-Ü\s\-/ÀÁÂÃÉÊÍÓÔÕÚÇ]{2,}$")

# Onde o nome acaba e a matéria começa.
FIM_DO_NOME = re.compile(
    r"^(ATOS?\b|DESPACHOS?\b|APOSTILAS?\b|PORTARIA|RESOLU|DELIBERA|EDITAL|AVISO|"
    r"EXTRATO|TERMO|CONTRATO|RETIFICA|ERRATA|DECRETO|PROCESSO|COMUNICADO|CONVOCA|"
    r"GABINETE|PRESID[ÊE]NCIA|DIRETORIA|PR[ÓO][ -]?REITORIA|REITORIA|"
    # As subunidades são informação de verdade, mas não fazem parte do nome da
    # vinculada: "UERJ / Centro de Educação e Humanidades / Instituto de
    # Psicologia" são três níveis, e juntar os três cria uma entidade que não
    # existe na contagem.
    r"CENTRO D[EO]|INSTITUTO D[EO]|FACULDADE|ESCOLA D[EO]|DEPARTAMENTO D[EO]|"
    r"SUPERINTEND[ÊE]NCIA D[AEO]|COORDENA)",
    re.I,
)


MINUSCULAS = {"de", "da", "do", "das", "dos", "e", "em", "a", "o"}


def como_nome(bruto: str) -> str:
    """'ORDEM DE SERVIÇO' vira 'Ordem de Serviço', e não 'Ordem De Serviço'.

    O `.title()` do Python não sabe português e sobe a preposição junto. Isto
    aparece na tela para quem consulta, então vale acertar.
    """
    palavras = re.sub(r"\s+", " ", bruto.strip()).lower().split(" ")
    return " ".join(
        p if i and p in MINUSCULAS else p.capitalize()
        for i, p in enumerate(palavras)
    )


def sem_acento(t: str) -> str:
    return unicodedata.normalize("NFKD", t).encode("ascii", "ignore").decode()


def juntar_hifen(texto: str) -> str:
    """'PROVI-\\nDÊNCIAS' vira 'PROVIDÊNCIAS'.

    O Diário é justificado em coluna estreita e quebra palavra o tempo todo. Sem
    isto, a busca por "providências" não acha o decreto que fala de providências.
    """
    return re.sub(r"(\w)-\n(\w)", r"\1\2", texto)


def virar_data(bruto: str | None) -> str | None:
    if not bruto:
        return None
    bruto = bruto.strip()

    m = re.match(r"^(\d{1,2})/(\d{1,2})/(\d{2,4})$", bruto)
    if m:
        dia, mes, ano = (int(g) for g in m.groups())
        if ano < 100:
            # O Diário escreve 08/03/79 e 19/05/99. Ano de dois dígitos alto é
            # século XX: não existe decreto estadual de 2079.
            ano += 1900 if ano > 50 else 2000
        try:
            return date(ano, mes, dia).isoformat()
        except ValueError:
            return None

    m = re.match(r"^(\d{1,2})\s+DE\s+([A-Za-zÀ-Üà-ü]+)\s+DE\s+(\d{4})$", bruto, re.I)
    if m:
        dia, mes_nome, ano = m.group(1), m.group(2).lower(), m.group(3)
        mes = MESES.get(sem_acento(mes_nome), MESES.get(mes_nome))
        if mes:
            try:
                return date(int(ano), mes, int(dia)).isoformat()
            except ValueError:
                return None
    return None


def coluna(bbox) -> int:
    meio = (bbox[0] + bbox[2]) / 2
    if meio < BORDAS[0]:
        return 0
    return 1 if meio < BORDAS[1] else 2


def texto_da_linha(chars: list[tuple[dict, float]]) -> str:
    """Remonta a linha jogando fora o espaço que não separa palavra.

    O Diário compõe títulos com espaçamento entre letras, e o PDF guarda isso
    como espaço de verdade. O resultado, lido direto, é
    `S E C R E TA R I A DE E S TA D O`: 36% das matérias vêm assim, e nelas o
    nome do órgão e da vinculada fica ilegível — justo o que mais importa
    indexar.

    Não dá para consertar contando letras, porque em
    `S E C R E TA R I A DE E S TA D O` o "DE" é palavra e o "TA" não é. O que
    separa os dois é a largura do espaço, e ela está no PDF.

    Medido em 29.664 espaços de duas edições, a distribuição é limpa e tem duas
    corcovas: espaçamento decorativo mede **0,00** da altura da fonte; espaço
    entre palavras começa em 0,15 e se concentra em 0,45. Entre 0,00 e 0,15 há
    um vale quase vazio, e o corte mora nele.
    """
    saida = []
    for i, (c, tamanho) in enumerate(chars):
        if c["c"] == " " and 0 < i < len(chars) - 1:
            largura = chars[i + 1][0]["bbox"][0] - chars[i - 1][0]["bbox"][2]
            if largura / max(tamanho, 1) < ESPACO_MINIMO:
                continue
        saida.append(c["c"])
    return "".join(saida)


def juntar_pela_linha(pedacos: list[tuple], fios: "Fios | None" = None) -> list[str]:
    """Junta os pedaços que estão na mesma linha da página.

    O PyMuPDF corta uma linha em várias quando a justificação abre espaços
    largos entre as palavras. O tamanho disso não é detalhe: **39% de todas as
    linhas do acervo — 67.412 de 172.260 — são continuação de uma linha já
    começada.**

    Na tela o efeito é devastador. Um cronograma de edital da FAPERJ saiu assim:

        DIVULGAÇÃO
        DE
        RESULTADO
        PRELIMINAR:
        A
        partir
        de

    Uma palavra por linha, quando é uma frase só. E os pedaços vêm com o mesmo
    `y` e `x` crescente, que é exatamente o que os identifica.

    A tolerância existe porque a linha de base oscila décimos de ponto entre
    fontes diferentes na mesma linha. Dois pontos é folgado para isso e
    apertado para o espaçamento entre linhas, que neste Diário é de sete.
    """
    if not pedacos:
        return []

    grupos: list[list[tuple]] = []
    for p in sorted(pedacos, key=lambda p: (p[0], p[1])):
        if grupos and abs(p[0] - grupos[-1][0][0]) <= TOLERANCIA_DA_LINHA:
            grupos[-1].append(p)
        else:
            grupos.append([p])
    return [_juntar(g) for g in fechar_celulas(grupos, fios)]


class Fios:
    """Os fios desenhados na página, que dizem onde uma célula termina.

    Só são lidos quando há candidata a união: a maioria das páginas não paga.
    """

    def __init__(self, pagina):
        self.pagina = pagina
        self._lidos: tuple[list, list] | None = None
        self.falhou = False

    def _ler(self) -> tuple[list, list]:
        if self._lidos is None:
            de_pe, deitados = [], []
            try:
                desenhos = self.pagina.get_drawings()
            except Exception as e:      # página sai como sairia sem esta função; a coleta não para
                print(f"  fios ilegíveis, tabela sem união: {e}", file=sys.stderr)
                self.falhou, desenhos = True, []
            for desenho in desenhos:
                for item in desenho["items"]:
                    if item[0] == "l":
                        a, b = item[1], item[2]
                        x0, x1 = sorted((a.x, b.x))
                        y0, y1 = sorted((a.y, b.y))
                    elif item[0] == "re":
                        x0, y0, x1, y1 = item[1]
                    else:
                        continue
                    if x1 - x0 < 2.5 and y1 - y0 > 4:
                        de_pe.append((x0, y0, x1, y1))
                    elif y1 - y0 < 2.5 and x1 - x0 > 8:
                        deitados.append((x0, y0, x1, y1))
                    elif x1 - x0 > 8 and y1 - y0 > 4:
                        de_pe += [(x0, y0, x0, y1), (x1, y0, x1, y1)]
                        deitados += [(x0, y0, x1, y0), (x0, y1, x1, y1)]
            self._lidos = sorted(de_pe), sorted((f[1], f[0], f[2]) for f in deitados)
        return self._lidos

    def separa_colunas(self, c: tuple, d: tuple) -> bool:
        meio = c[0] + 3
        fios = self._ler()[0]
        i, j = bisect_left(fios, (c[3] - 1,)), bisect_left(fios, (d[1] + 1.001,))
        return any(f[1] - 1 <= meio <= f[3] + 1 for f in fios[i:j])

    def separa_linhas(self, y: float, p: tuple) -> bool:
        x = (p[1] + p[3]) / 2
        fios = self._ler()[1]
        i, j = bisect_left(fios, (y + 1.001,)), bisect_left(fios, (p[0] + 2,))
        return self.falhou or any(a <= x <= b for _, a, b in fios[i:j])


def linha_de_tabela(grupo: list[tuple]) -> bool:
    """Três ou mais células, com números em duas delas e vãos de tabela.

    Parágrafo justificado também chega em pedaços na mesma altura, mas ali a
    justificação abre o mesmo vão entre todas as palavras. É o vão desigual que
    separa a tabela do texto corrido. Linha que começa pelo número de inscrição
    pode ter os vãos iguais, desde que largos: caso real, lista de número,
    nota e situação de 07/03/2022.
    """
    if len(grupo) < 3 or any(len(p) < 4 for p in grupo):
        return False
    celulas = sorted(grupo, key=lambda p: p[1])
    inscricao = bool(INSCRICAO.match(celulas[0][2]))
    numericas = sum(1 for p in celulas if not re.search(r"[^\W\d_]", p[2]))
    if numericas + inscricao < 2:
        return False
    vaos = [b[1] - a[3] for a, b in zip(celulas, celulas[1:])]
    return max(vaos) - min(vaos) > VAO_DESIGUAL or (inscricao and min(vaos) > VAO_LARGO)


def fechar_celulas(grupos: list[list[tuple]], fios: Fios | None = None) -> list[list[tuple]]:
    """Devolve à célula a segunda linha dela, quando a tabela vem num bloco só.

    Em lista de concurso, o nome comprido ocupa duas linhas e as notas ficam na
    altura da primeira. Lido por altura, o nome saía partido: começo, notas,
    resto. Caso real, suplemento de 05/01/2023. A busca do site procura o nome
    em sequência e deixava de achar.

    Só fecha quando não há dúvida: cada pedaço da linha de baixo toca uma única
    célula da linha de tabela logo acima. Se a linha seguinte é outra linha de
    tabela sem célula nessa coluna, o pedaço pode ser o começo do nome dela, e
    fica como veio. Fora das listas de inscrição, a prova de que é tabela são os
    fios: sem fio de pé entre as células, ou com fio deitado no meio, não une.
    Em 96 edições sorteadas, 9% das uniões sem essa regra juntavam linhas
    diferentes de tabelas comuns. Linha que começa outro número de inscrição é outra pessoa,
    mesmo que as notas dela tenham vindo em outro bloco: nunca é continuação.
    """
    saida: list[list[tuple]] = []
    dona: list[tuple] | None = None     # a linha de tabela aberta, por x
    altura = 0.0
    for n, grupo in enumerate(grupos):
        if linha_de_tabela(grupo):
            dona, altura = sorted(grupo, key=lambda p: p[1]), grupo[0][0]
            saida.append(dona)
            continue
        if (dona and grupo[0][0] - altura <= ENTRELINHA_DA_CELULA
                and not any(INSCRICAO.match(p[2]) for p in grupo)):
            abaixo = grupos[n + 1] if n + 1 < len(grupos) else []
            if not linha_de_tabela(abaixo):
                abaixo = []
            alvos = [_celula(p, dona, abaixo, grupo, fios) for p in grupo]
            if (None not in alvos and (len(set(alvos)) == len(alvos) or _tem_fios(dona, fios))
                    and _mesma_linha(dona, altura, grupo, fios)):
                for i, p in sorted(zip(alvos, grupo), key=lambda t: t[1][1]):
                    c = dona[i]
                    dona[i] = (c[0], min(c[1], p[1]), _colar(c[2], p[2]), max(c[3], p[3]))
                altura = grupo[0][0]
                continue
        dona = None
        saida.append(grupo)
    return saida


def _mesma_linha(dona: list[tuple], altura: float, grupo: list[tuple], fios: Fios | None) -> bool:
    if fios is None:
        return bool(INSCRICAO.match(dona[0][2]))
    if any(fios.separa_linhas(altura, p) for p in grupo):
        return False
    return bool(INSCRICAO.match(dona[0][2])) or _tem_fios(dona, fios)


def _tem_fios(dona: list[tuple], fios: Fios | None) -> bool:
    return bool(fios) and any(fios.separa_colunas(c, d) for c, d in zip(dona, dona[1:]))


def _celula(p: tuple, dona: list[tuple], abaixo: list[tuple], grupo: list[tuple],
            fios: Fios | None = None) -> int | None:
    if len(p) < 4 or MARCADOR.fullmatch(p[2].strip()):
        return None
    toca = [i for i, c in enumerate(dona) if min(p[3], c[3]) > max(p[1], c[1])]
    regrada = _tem_fios(dona, fios)

    def junta(i: int) -> bool:          # os pedaços i e i + 1 são da mesma célula?
        if regrada:
            return not fios.separa_colunas(dona[i], dona[i + 1])
        return _vao_de_justificacao(dona[i], dona[i + 1])

    # Tocar mais de um só serve se forem pedaços da mesma célula.
    if not toca or not all(j == i + 1 and junta(i) for i, j in zip(toca, toca[1:])):
        return None
    if abaixo and not any(min(p[3], c[3]) > max(p[1], c[1]) for c in abaixo):
        return None
    # A justificação também abre vão dentro do nome, e ele chega em pedaços. O
    # resto vem sempre depois do ÚLTIMO pedaço da célula, e não do que ele toca:
    # colado no que toca, entrava antes da última palavra e criava um nome que
    # não existe (100 linhas em 12/04/2022).
    a = b = toca[0]
    while a > 0 and junta(a - 1):
        a -= 1
    while b + 1 < len(dona) and junta(b):
        b += 1
    abertas = [i for i in range(a, b + 1) if dona[i][2].rstrip().endswith("-")]
    if regrada:
        # Os fios dizem qual é a célula. Três sinais de que falta um fio entre duas
        # colunas, e aí não une: vão largo, número solto no meio do texto e hífen
        # de quebra que não está no fim.
        partes = dona[a:b + 1]
        if a < b and (any(d[1] - c[3] > VAO_DAS_NOTAS for c, d in zip(partes, partes[1:]))
                      or any(not re.search(r"[^\W\d_]", c[2]) for c in partes)):
            return None
        return b if not abertas or abertas == [b] else None

    # Daqui para baixo, lista sem fio: só o que não deixa dúvida.
    vizinhas = [i for i in (a - 1, b + 1) if 0 <= i < len(dona) and re.search(r"[^\W\d_]-\s*$", dona[i][2])]
    if not abertas and vizinhas:
        return None                     # quem espera continuação é a célula do lado
    if a == b:
        return a
    # Outro pedaço desta mesma linha já continua uma das "metades": são colunas
    # vizinhas (nome e lotação), cada uma com o seu resto.
    if any(o is not p and min(o[3], dona[i][3]) > max(o[1], dona[i][1])
           for o in grupo for i in range(a, b + 1) if i not in toca):
        return toca[0] if len(toca) == 1 else None
    if abertas:
        return abertas[0] if len(abertas) == 1 else None
    if len(toca) > 1:
        return b
    # Sem hífen, decide o alinhamento: centrado (ou encostado à esquerda) no
    # pedaço que ele toca, a célula é aquele pedaço; no conjunto, é o conjunto.
    # Se os dois servem, ou nenhum, a linha fica como veio.
    so, todo = (_alinhado(p, c[1], c[3]) for c in (dona[toca[0]], (0, dona[a][1], "", dona[b][3])))
    if so == todo:
        return None
    return toca[0] if so else b


def _alinhado(p: tuple, x0: float, x1: float) -> bool:
    return abs((p[1] + p[3]) - (x0 + x1)) <= 4.0 or abs(p[1] - x0) <= 1.0


def _vao_de_justificacao(c: tuple, d: tuple) -> bool:
    # Vão menor que 4 pontos é divisa de coluna cheia; maior que 8,5, coluna.
    return (bool(re.search(r"[^\W\d_]", c[2])) and bool(re.match(r"\s*[^\W\d_]", d[2]))
            and 4.0 < d[1] - c[3] <= 8.5)


def _colar(cima: str, baixo: str) -> str:
    # O hífen de quebra sai, como em `juntar_hifen`. Entre algarismos ele fica,
    # sem espaço: é CNPJ, CPF ou processo partido ("…/0001-" e "99"). Inteiro,
    # o CPF também passa a ser visto por `lgpd.mascarar`.
    cima, baixo = cima.rstrip(), baixo.lstrip()
    if re.search(r"\d[-/]$", cima) and re.match(r"\d", baixo):
        return cima + baixo
    if re.search(r"[^\W\d_]-$", cima) and re.match(r"[^\W\d_]", baixo):
        return cima[:-1] + baixo
    return f"{cima} {baixo}"


def _juntar(grupo: list[tuple]) -> str:
    # Os pedaços já vêm em ordem de x. O espaço entre eles é o espaço da
    # justificação, que aqui vale por um só.
    #
    # O `Id:` nunca se junta: na mesma altura de "* Republicado por incorreção"
    # ele virava o fim de uma frase, o MARCADOR, que exige linha própria, não o
    # via, e a matéria era engolida pela seguinte. Ele vai por último porque é
    # o que encerra a matéria.
    marcas = [p[2].strip() for p in grupo if MARCADOR.fullmatch(p[2].strip())]
    resto = " ".join(p[2] for p in grupo if not MARCADOR.fullmatch(p[2].strip()))
    return "\n".join([re.sub(r" {2,}", " ", resto).strip()] + marcas).strip()


def notas_da_mesma_linha(caixa: list, pedacos: list[tuple], outra: list, notas: list[tuple]) -> bool:
    """O segundo bloco traz as notas de alguém que, no primeiro, só tem o nome?

    Quando o nome ocupa três linhas, o PDF costuma pôr as notas dele em outro
    bloco, encostado à direita e na mesma altura. Lidos à parte, o nome sai com
    quebra no meio e as notas longe dele. Só vale se a pessoa está sem notas no
    bloco dela, se as notas cabem antes da pessoa seguinte e se a linha montada
    é mesmo de tabela.
    """
    # uma altura por pessoa: a mesma linha pode ter mais de um número comprido
    pessoas: list[float] = []
    for y in sorted(p[0] for p in pedacos if INSCRICAO.match(p[2])):
        if not pessoas or y - pessoas[-1] > TOLERANCIA_DA_LINHA:
            pessoas.append(y)
    for n, y in enumerate(pessoas):
        if abs(outra[1] - y) > 1.0:
            continue
        linha = [p for p in pedacos if abs(p[0] - y) <= TOLERANCIA_DA_LINHA]
        fim = pessoas[n + 1] if n + 1 < len(pessoas) else max(caixa[3], y) + 1.0
        direita = max(p[3] for p in pedacos if y <= p[0] < fim)
        return (not linha_de_tabela(linha) and outra[3] <= fim
                and -2.0 <= outra[0] - direita <= VAO_DAS_NOTAS
                and linha_de_tabela(linha + [p for p in notas if abs(p[0] - y) <= TOLERANCIA_DA_LINHA]))
    return False


def blocos_da_pagina(pagina) -> list[tuple[int, float, str, bool]]:
    """Os blocos de matéria, na ordem em que uma pessoa leria."""
    achados = []
    fios = Fios(pagina)
    # `rawdict` uma vez por página, e não `dict` mais um recorte por bloco: é o
    # nível do caractere que permite separar espaço de palavra de espaçamento
    # decorativo, e reparsear a página por bloco custava caro à toa.
    for bl in pagina.get_text("rawdict")["blocks"]:
        if "lines" not in bl:
            continue

        marcas = []
        pedacos = []
        for ln in bl["lines"]:
            chars = []
            for sp in ln["spans"]:
                for c in sp["chars"]:
                    chars.append((c, sp["size"]))
                if sp["text"].strip() if "text" in sp else any(
                    c["c"].strip() for c in sp["chars"]
                ):
                    marcas.append((sp["font"], round(sp["size"], 1)))
            pedacos.append((ln["bbox"][1], ln["bbox"][0], texto_da_linha(chars),
                            ln["bbox"][2]))

        if not marcas:
            continue
        if sum(1 for f, _ in marcas if f.startswith(FONTES_FORA)) > len(marcas) / 2:
            continue

        texto = "\n".join(juntar_pela_linha(pedacos, fios)).strip()
        if not texto:
            continue

        # Só o corpo em 10pt é nome de órgão. Em 7pt é "ADMINISTRAÇÃO VINCULADA",
        # e em 12pt é a capa, onde moram "S U M Á R I O" e "www.rj.gov.br" — que
        # viraram órgão na primeira versão desta ferramenta.
        e_orgao = any(
            f.startswith("Galliard") and TAMANHO_DO_ORGAO[0] <= t <= TAMANHO_DO_ORGAO[1]
            for f, t in marcas
        )
        x0, y0, x1, y1 = bl["bbox"]
        achados.append((coluna(bl["bbox"]), y0, y1, texto, e_orgao, x0, x1, pedacos))

    return unir_vizinhos(ordenar(cortar_capa(achados)), fios)


def unir_vizinhos(blocos: list[tuple], fios: Fios | None) -> list[tuple[int, float, str, bool]]:
    """Junta o nome às notas quando os dois blocos já são vizinhos na leitura.

    Só depois de ordenar, e só entre vizinhos: unir antes mudava a caixa do
    bloco, a caixa muda a ordem da página, e trechos inteiros iam parar em
    outro ato (9 de 96 edições sorteadas). Assim nenhum texto troca de ato.
    """
    saida: list[tuple] = []
    aberto: tuple | None = None         # (caixa, pedaços) do último bloco
    for c, y0, y1, texto, e_orgao, x0, x1, pedacos in blocos:
        caixa = [x0, y0, x1, y1]
        if (aberto and not e_orgao and not saida[-1][3]
                and notas_da_mesma_linha(*aberto, caixa, pedacos)):
            a, p = aberto
            aberto = ([min(a[0], x0), min(a[1], y0), max(a[2], x1), max(a[3], y1)], p + pedacos)
            saida[-1] = (*saida[-1][:2], "\n".join(juntar_pela_linha(aberto[1], fios)).strip(), False)
            continue
        aberto = (caixa, pedacos)
        saida.append((c, y0, texto, e_orgao))
    return saida


def largura_total(bloco) -> bool:
    # Atravessa as duas divisas e entra de fato na terceira coluna. Tabela de
    # duas colunas, que termina em x ≈ 514, não conta: a terceira corre ao lado.
    return bloco[5] < BORDAS[0] and bloco[6] > BORDAS[1] + 25


def atravessa(bloco) -> bool:
    # Passa por cima de pelo menos uma divisa, com folga: bloco de coluna comum
    # encosta nela, mas não a cruza por 25 pontos.
    return any(cruza(bloco, b) for b in BORDAS)


def cruza(bloco, borda: float) -> bool:
    return bloco[5] < borda - 10 and bloco[6] > borda + 25


def larga_em_celulas(blocos: list[tuple]) -> bool:
    """Tabela da largura da página que o PDF parte em uma caixa por célula.

    Nenhuma célula atravessa as duas divisas sozinha, então `largura_total`
    não a vê. O sinal é uma célula cruzando a primeira divisa e outra, na
    mesma altura, cruzando a segunda. Caso real, página 8 de 12/09/2025: a
    tabela de gestores e fiscais de uma portaria da coluna 2 corta as três
    colunas; lida por coluna, o cabeçalho e a primeira célula caíam no ato da
    coluna 0 (de outro órgão), e o `Id:` da coluna 1 fechava o ato errado.
    Tabela de duas colunas com a terceira ao lado só cruza uma divisa.

    Linha de tabela tem duas marcas: as células começam na mesma altura
    (932,8 e 933,0 no caso real) e encostam umas nas outras (x 66–351,
    355–459, 463–754). Matéria em duas colunas largas, como as portarias da
    SES na página 27 da mesma edição, cruza as duas divisas sem topo alinhado;
    dois decretos lado a lado na página 4 têm títulos na mesma altura por
    acaso, com 140 pontos de vão entre eles. Ler qualquer um dos dois em
    linhas intercalaria matérias.
    """
    for a in blocos:
        if not cruza(a, BORDAS[0]):
            continue
        fim = a[6]
        for b in sorted((b for b in blocos if abs(b[1] - a[1]) <= 1.0 and b[5] > a[5]),
                        key=lambda b: b[5]):
            if b[5] - fim > 15:
                break
            fim = max(fim, b[6])
        if fim > BORDAS[1] + 25:
            return True
    return False


def faixa_larga(blocos: list[tuple]) -> bool:
    return any(largura_total(b) for b in blocos) or larga_em_celulas(blocos)


def ordenar_por_colunas(blocos: list[tuple]) -> list[tuple]:
    """Respeita a ordem do PDF quando uma rodada recomeça nas outras colunas.

    A ordenação única por coluna só vale enquanto a matéria anterior não
    terminou. Se há conteúdo abaixo de um `Id:` da terceira coluna nas colunas
    0 ou 1 e outro `Id:` nessas colunas, o emissor já gravou os blocos na ordem
    das matérias: primeiro o fecho da anterior, depois as novas colunas. Caso
    real: página 31 de 23/05/2024. Nos demais casos, a ordenação geométrica
    continua necessária.
    """
    for i, marca in enumerate(blocos):
        if marca[0] != 2 or not MARCADOR.search(marca[3]):
            continue
        trecho = blocos[i + 1:]
        # Um marcador da coluna anterior deve estar fisicamente abaixo do da terceira.
        # Um bloco sem Id no rodapé não comprova reinício de rodada editorial.
        if any(b[0] < 2 and b[1] > marca[2] and MARCADOR.search(b[3])
               for b in trecho):
            return (sorted(blocos[:i + 1], key=lambda b: (b[0], b[1]))
                    + list(trecho))
    return sorted(blocos, key=lambda b: (b[0], b[1]))


def ordenar(blocos: list[tuple]) -> list[tuple]:
    """A ordem de leitura, com as matérias que ocupam a página inteira.

    Os blocos chegam como `(coluna, y0, y1, texto, é_órgão, x0, x1)`.

    Quase sempre basta coluna e altura. Mas tabela de fiscais, de licença-prêmio
    e de convocados sai na largura da página, e o Diário volta às três colunas
    logo abaixo. Lido por coluna, o texto dessa matéria se misturava à coluna do
    meio, e o `Id:` dela, alinhado à direita, chegava sozinho na terceira e era
    descartado. Em 01/09/2026 foram 4 de 296 matérias perdidas, e o texto delas
    grudado em outras.

    Por isso a página é cortada em faixas, que são os blocos que se sobrepõem em
    altura. Faixa com bloco de largura total é lida em linhas; as demais, por
    coluna. O título centrado de uma matéria larga sai numa faixa de uma coluna
    só, logo acima, e o `Id:` dela numa faixa sozinha, logo abaixo: os dois vão
    com ela.
    """
    if not faixa_larga(blocos):
        return ordenar_por_colunas(blocos)

    faixas: list[dict] = []
    for b in sorted(blocos, key=lambda b: b[1]):
        if faixas and b[1] < faixas[-1]["y1"] - 0.5:
            faixas[-1]["blocos"].append(b)
            faixas[-1]["y1"] = max(faixas[-1]["y1"], b[2])
        else:
            faixas.append({"y1": b[2], "blocos": [b]})

    for f in faixas:
        f["larga"] = faixa_larga(f["blocos"])
        f["uma"] = len({b[0] for b in f["blocos"]}) == 1

    # ponytail: título de uma coluna só acima de matéria larga é tratado como
    # dela; cauda de coluna desigual logo acima também seria. A comparação com
    # os dados abertos do IOERJ é o que mede se isso custa algo.
    for i in range(len(faixas) - 2, -1, -1):
        if faixas[i]["uma"] and faixas[i + 1]["larga"]:
            faixas[i]["larga"] = True
    # Abaixo dela, o que atravessa uma divisa de coluna ainda é ela — a cauda
    # em duas colunas de largura — e o `Id:` sozinho a encerra.
    for i in range(1, len(faixas)):
        if faixas[i - 1]["larga"] and all(
                atravessa(b) or MARCADOR.fullmatch(b[3].strip())
                for b in faixas[i]["blocos"]):
            faixas[i]["larga"] = True
    # A assinatura centralizada de uma coluna só, seguida do `Id:` sozinho,
    # também é o fecho dela. Caso real, página 29 de 27/11/2024: lida por
    # coluna, a assinatura e o `Id:` iam para as colunas 1 e 2, e a matéria
    # larga continuava dentro do primeiro ato de outro órgão na coluna 0.
    for i in range(1, len(faixas) - 1):
        if (faixas[i - 1]["larga"] and not faixas[i]["larga"] and faixas[i]["uma"]
                and all(MARCADOR.fullmatch(b[3].strip()) for b in faixas[i + 1]["blocos"])):
            faixas[i]["larga"] = faixas[i + 1]["larga"] = True

    saida: list[tuple] = []
    grupo: list[tuple] = []
    larga = None
    for f in faixas + [{"larga": None, "blocos": []}]:
        if f["larga"] != larga and grupo:
            chave = (lambda b: (b[1], b[5])) if larga else (lambda b: (b[0], b[1]))
            saida += sorted(grupo, key=chave)
            grupo = []
        larga = f["larga"]
        grupo += f["blocos"]
    return saida


def cortar_capa(blocos: list[tuple]) -> list[tuple]:
    """Tira brasão, lista de secretários e sumário, quando a página é a capa.

    Os blocos chegam como `(coluna, y0, y1, texto, é_órgão)`.

    O jeito errado de fazer isto é por número de página: a capa não ocupa a
    página 1 inteira. O Diário começa a publicar atos na metade de baixo da
    mesma página em que traz o brasão e o sumário.

    Pior: o sumário fica na terceira coluna, **acima** do texto do primeiro
    decreto. Lido por coluna, ele cai no meio do decreto. Foi o que esta
    ferramenta fez até existir esta função: o registro do Decreto 50.483 vinha
    com a capa inteira dentro.

    O corte sai do próprio sumário: onde acaba a última linha pontilhada, acaba
    a capa.

    **A linha pontilhada sozinha não serve de sinal.** Resolução que altera
    outra norma cita artigo com reticências: `"Art. 7º ............"`. Usando só
    as reticências, a página 35 da edição de 18/09/2026 virou capa e cinco
    matérias reais evaporaram sem aviso nenhum. O sinal é a linha pontilhada
    **junto do título do sumário**, que só existe na capa.
    """
    titulos = [b for b in blocos if b[4] and TITULO_DO_SUMARIO.match(b[3].strip())]
    if not titulos:
        return blocos
    # A faixa da capa é a da coluna do título do sumário. Edições antigas têm o
    # sumário em duas colunas e leis na mesma altura da coluna vizinha; usar
    # qualquer linha pontilhada como sinal transformava o texto da lei (artigo
    # com reticências) em sumário e apagava a coluna inteira de atos.
    colunas = {b[0] for b in titulos}
    banda = [b for b in blocos if b[0] in colunas and (
        SUMARIO.search(b[3]) or (b[4] and TITULO_DO_SUMARIO.match(b[3].strip())))]
    if not banda:
        return blocos
    inicio_banda = min(b[1] for b in banda)
    fim = max(b[2] for b in banda)
    # Se houver atos na mesma coluna, acima do sumário, eles começam no cabeçalho
    # do primeiro ato e vão até a faixa; o resto da coluna é capa.
    primeiro_ato = min(
        (b[1] for b in blocos if b[0] in colunas and achar_atos(b[3])), default=None)
    capa_colunas = {b[0] for b in blocos if b[3].strip().upper().startswith("ESTA PARTE É EDITADA")}

    def manter(b: tuple) -> bool:
        if CAPA.match(b[3].strip()):
            return False
        if b[0] in capa_colunas and DATA_SOLTA.match(b[3].strip()):
            return False
        if b[0] not in colunas:
            return True
        if b[1] >= fim - 1:
            return True
        return (primeiro_ato is not None and primeiro_ato <= b[1] < inicio_banda)

    return [b for b in blocos if manter(b)]


# Os nomes de órgão do acervo vão até ~120 caracteres (medido em 2020–2026). Um
# bloco na fonte do órgão acima disto é texto de corpo, e não nome.
MAX_NOME_DE_ORGAO = 150


def e_nome_de_orgao(limpo: str) -> bool:
    return 5 < len(limpo) <= MAX_NOME_DE_ORGAO and not NAO_E_ORGAO.match(limpo)


def ler_pdf(caminho: Path) -> tuple[list[tuple[int, str, str | None]], int]:
    """Devolve (página, texto, órgão corrente) por bloco, e o total de páginas."""
    documento = fitz.open(caminho)
    saida = []
    orgao = None
    for numero, pagina in enumerate(documento, start=1):
        for _, _, texto, e_orgao in blocos_da_pagina(pagina):
            if e_orgao:
                limpo = re.sub(r"\s+", " ", texto).strip()
                if e_nome_de_orgao(limpo):
                    orgao = limpo
                    continue
                # Sumário, "ADMINISTRAÇÃO VINCULADA" e lixo curto saem, como
                # sempre saíram. Já o parágrafo longo na fonte do órgão fica:
                # é matéria, e sumir com ele seria perder texto publicado.
                if len(limpo) <= MAX_NOME_DE_ORGAO:
                    continue
            saida.append((numero, texto, orgao))
    total = documento.page_count
    documento.close()
    return saida, total


def em_caixa_alta(linha: str, minimo: float = 0.8) -> bool:
    letras = [c for c in linha if c.isalpha()]
    if not letras:
        return False
    return sum(1 for c in letras if c.isupper()) / len(letras) >= minimo


def achar_atos(texto: str) -> list[dict]:
    atos = []
    for linha in texto.split("\n"):
        linha = linha.strip()
        m = CABECALHO.match(linha)
        if not m:
            continue

        # Cabeçalho de ato publicado sai em caixa alta. Norma citada dentro do
        # texto sai em caixa mista: "na forma do Decreto nº 25.299, de 19/05/99".
        #
        # Sem esta conferência, um decreto de 1999 mencionado de passagem num ato
        # de pessoal virava ato publicado hoje — que foi o que aconteceu antes de
        # esta linha existir. Citação é assunto do ato_relacoes, não do atos.
        if not em_caixa_alta(linha):
            continue

        tipo = como_nome(m.group("tipo"))
        atos.append({
            "tipo": tipo,
            "sigla": (m.group("sigla") or "").strip(" /") or None,
            "numero": m.group("numero").rstrip(".,"),
            "data_ato": virar_data(m.group("data")),
            "cabecalho": linha,
        })
    return atos


# Ementa de verdade vai até uns 1.000 caracteres (as deliberações da CIB-RJ, as
# mais longas). Medido em 87.712 ementas de 2017–2026: 98,8% têm menos de 400, e
# o que passa de 1.200 é quase só tabela em caixa alta ("INSCRIÇÃO CNPJ DATA
# EFEITO NOME EMPRESARIAL...", das editais da Fazenda), que chegou a 140 mil
# caracteres e estourou a coluna. Acima do teto não é ementa: é `None`.
MAX_EMENTA = 1200


def achar_ementa(texto: str, cabecalho: str) -> str | None:
    """A ementa é o bloco em caixa alta logo depois do cabeçalho.

    Devolve `None` quando não há esse bloco, que é o caso da maioria dos atos de
    pessoal. `None` é resposta honesta; texto inventado não é.
    """
    linhas = [l.strip() for l in texto.split("\n")]
    try:
        inicio = linhas.index(cabecalho) + 1
    except ValueError:
        return None

    juntadas = []
    for linha in linhas[inicio:]:
        if not linha:
            if juntadas:
                break
            continue
        if FIM_DA_EMENTA.match(linha):
            break
        if not em_caixa_alta(linha):
            break
        juntadas.append(linha)
        if linha.endswith("."):
            break

    if not juntadas:
        return None
    ementa = juntar_hifen("\n".join(juntadas)).replace("\n", " ")
    ementa = re.sub(r"\s+", " ", ementa).strip()
    return ementa if 12 < len(ementa) <= MAX_EMENTA else None


def achar_rotulo(texto: str) -> str | None:
    """A etiqueta que o próprio Diário dá à matéria.

    Existe porque 83% das matérias **não têm ato numerado**, e sem etiqueta a
    lista mostraria "Matéria de 22/09/2026" em linha após linha — informação
    nenhuma, repetida vinte vezes por página.

    O Diário já resolve isso sozinho: abre cada matéria com um rótulo —
    "EXTRATO DE TERMO ADITIVO", "DESPACHO DO ORDENADOR DE DESPESAS",
    "RETIFICAÇÃO". É ele que a coluna de espécie mostra quando não há número.
    """
    for linha in [l.strip() for l in texto.split("\n") if l.strip()][:6]:
        if len(linha) < 70 and ROTULO.match(linha):
            return re.sub(r"\s+", " ", linha)[:80]
    return None


def achar_processo(texto: str) -> str | None:
    """O número do processo, como o ato escreve.

    O primeiro que aparecer: quando há mais de um, o primeiro é o processo da
    matéria e os demais costumam ser citados dentro dela.
    """
    m = PROCESSO.search(texto)
    return re.sub(r"\s+", "", m.group(1)).upper()[:40] if m else None


def achar_unidade(texto: str) -> str | None:
    """A entidade que publicou, dentro do sistema da secretaria.

    FAPERJ, UERJ, UENF, CECIERJ, FAETEC e as demais publicam sob o nome da
    secretaria a que estão vinculadas. Sem este campo, todo o sistema de CT&I
    vira um balaio só chamado "Secretaria de Ciência, Tecnologia e Inovação", e
    não há como dar a cada vinculada o seu próprio espaço.
    """
    linhas = [l.strip() for l in texto.split("\n") if l.strip()][:8]
    for i, linha in enumerate(linhas):
        if NAO_E_UNIDADE.match(linha):
            continue
        if not (UNIDADE.match(linha) and len(linha) > 8):
            continue

        # O nome quebra em duas linhas na coluna estreita: "FUNDAÇÃO CARLOS
        # CHAGAS FILHO DE AMPARO" / "À PESQUISA DO ESTADO DO RIO DE JANEIRO".
        # Sem juntar, a mesma FAPERJ vira três vinculadas diferentes na
        # contagem.
        nome = [linha]
        for seguinte in linhas[i + 1:]:
            if (CONTINUA_O_NOME.match(seguinte)
                    and not FIM_DO_NOME.match(seguinte)
                    and len(" ".join(nome)) < 150):
                nome.append(seguinte)
            else:
                break
        return re.sub(r"\s+", " ", " ".join(nome))[:200]
    return None


def dados_do_nome(caminho: Path) -> tuple[str | None, str | None, int]:
    m = NOME_DO_ARQUIVO.match(caminho.stem)
    if not m:
        return None, None, 1
    return m.group(1), m.group(2), int(m.group(3) or 1)


def id_sem_marcador(caminho: Path) -> str:
    """Identificador local e estável quando a edição não imprime `Id:`.

    O prefixo deixa explícito que não é um identificador publicado pelo IOERJ;
    os nove hexadecimais mantêm o valor dentro do VARCHAR(16) do esquema.
    """
    digest = hashlib.sha256(caminho.stem.encode("utf-8")).hexdigest()[:9]
    return f"sem-id-{digest}"


def tem_rotulo_de_ato(texto: str) -> bool:
    """O bloco abre com "ATO DO...", "DESPACHO DO...", "EXTRATO DE...", em caixa alta."""
    rotulo = achar_rotulo(texto)
    return bool(rotulo) and em_caixa_alta(rotulo)


# Coluna de ato tem parágrafo; página de anúncio só tem frase solta. Medido em
# duas edições extras: o maior bloco do anúncio tem 169 caracteres, e
# toda página com ato tem bloco acima de 490 ou rótulo.
MINIMO_DE_PROSA = 300


def materias_por_rotulo(
    blocos: list[tuple[int, str, str | None]], id_fallback: str
) -> list[dict]:
    """A edição extra que não imprime nenhum `Id:` nem traz ato numerado.

    Só nomeação, despacho e extrato: sem isto ela saía vazia, com código 0, e a
    recarga dava o dia por feito. Sem o `Id:`, quem separa é o próprio Diário: o
    órgão e o rótulo que abre cada matéria. Trecho sem rótulo em caixa alta não
    vira matéria, e página só de anúncio (a de crianças desaparecidas traz nomes
    de menores) fica de fora com aviso.
    """
    # Há `Id:` impresso, só que em forma que o MARCADOR não lê ("Id: 1000001.
    # A faturar por empenho", comum até 2014): separar por rótulo juntaria matérias.
    if any(re.search(r"\bId:\s*\d{6,7}\b", t) for _, t, _ in blocos):
        return []

    com_ato = {p for p, t, o in blocos if o and (tem_rotulo_de_ato(t) or len(t) >= MINIMO_DE_PROSA)}
    fora = sorted({p for p, _, _ in blocos} - com_ato)

    grupos: list[dict] = []
    for pagina, texto, orgao in blocos:
        if not orgao or pagina not in com_ato:
            continue
        # Número de página, código de barras e o letreiro da seção não são texto de ato.
        if not re.search(r"[^\W\d_]{2}", texto) or texto.strip() == "ADMINISTRAÇÃO VINCULADA":
            continue
        rotulo = tem_rotulo_de_ato(texto)
        atual = grupos[-1] if grupos else None
        # Dois rótulos seguidos ("ATO DO GOVERNADOR", "DECRETO DE 1 DE JANEIRO")
        # abrem a mesma matéria: só há matéria nova depois de haver corpo.
        if atual is None or atual["orgao"] != orgao or (rotulo and atual["corpo"]):
            atual = {"orgao": orgao, "pagina": pagina, "partes": [], "rotulo": False, "corpo": False}
            grupos.append(atual)
        atual["partes"].append(texto.strip())
        atual["rotulo"] = atual["rotulo"] or rotulo
        if atual["rotulo"] and (not rotulo or len(texto) >= MINIMO_DE_PROSA):
            atual["corpo"] = True

    materias = []
    for g in grupos:
        if not (g["rotulo"] and g["corpo"]):
            continue
        # A coluna `id_ioerj` tem 16 caracteres, todos já usados por
        # "sem-id-" + 9: a segunda matéria ganha outro resumo, e não um sufixo.
        n = len(materias) + 1
        ident = id_fallback if n == 1 else (
            "sem-id-" + hashlib.sha256(f"{id_fallback}#{n}".encode("utf-8")).hexdigest()[:9])
        materias.append({"id_ioerj": ident, "pagina": g["pagina"], "orgao": g["orgao"],
                         "texto": "\n".join(g["partes"])})
    if materias and fora:
        print(f"  sem Id: página(s) {', '.join(map(str, fora))} sem ato reconhecível ficaram de fora",
              file=sys.stderr)
    return materias


def separar_materias(
    blocos: list[tuple[int, str, str | None]], id_fallback: str
) -> list[dict]:
    """Fecha matérias pelo `Id:` e preserva um ato final sem marcador.

    Edições extraordinárias podem terminar logo após o ato, sem imprimir o
    identificador do IOERJ. Só o texto residual que contém cabeçalho de ato
    publicado em caixa alta vira matéria; capa, anúncio e rodapé não viram.
    Se a edição inteira não tem `Id:` nem ato numerado, ver `materias_por_rotulo`.
    """

    materias = []
    acumulado: list[str] = []
    primeira_pagina = None
    orgao_atual = None

    for pagina, texto, orgao in blocos:
        if primeira_pagina is None:
            primeira_pagina = pagina
        if orgao:
            orgao_atual = orgao

        pedaços = MARCADOR.split(texto)
        # split com grupo devolve [antes, id, depois, id, depois...]
        for i, pedaço in enumerate(pedaços):
            if i % 2 == 1:
                corpo = "\n".join(acumulado).strip()
                # Marcador sem nada antes dele. Acontece quando o `Id:` cai
                # dentro da tabela de um anexo, na coluna vizinha, e o texto da
                # matéria já foi fechado pelo marcador anterior. Guardar isso
                # criaria uma linha na lista que abre numa página em branco —
                # pior que a ausência, porque promete um ato e não entrega.
                if not corpo:
                    continue
                materias.append({
                    "id_ioerj": pedaço,
                    "pagina": primeira_pagina,
                    "orgao": orgao_atual,
                    "texto": corpo,
                })
                acumulado = []
                primeira_pagina = pagina
            elif pedaço.strip():
                acumulado.append(pedaço.strip())

    corpo_final = "\n".join(acumulado).strip()
    if corpo_final and achar_atos(juntar_hifen(corpo_final)):
        materias.append({
            "id_ioerj": id_fallback,
            "pagina": primeira_pagina,
            "orgao": orgao_atual,
            "texto": corpo_final,
        })
    elif corpo_final and not materias:
        materias = materias_por_rotulo(blocos, id_fallback)

    return materias


def extrair(caminho: Path, manter_id_funcional: bool = False) -> list[dict]:
    """`manter_id_funcional`: só o observatório de pessoal (área restrita) liga; ver `lgpd.mascarar`."""
    blocos, _ = ler_pdf(caminho)
    data_pub, caderno, sequencia = dados_do_nome(caminho)
    materias = separar_materias(blocos, id_sem_marcador(caminho))

    registros = []
    for m in materias:
        # O mascaramento acontece aqui, antes de qualquer gravação: o JSONL e o
        # banco nunca chegam a ver o documento. Mascarar na tela deixaria o dado
        # no banco, no backup e no dump. Ver `lgpd.py`.
        texto, ocultados = mascarar(juntar_hifen(m["texto"]), manter_id_funcional)
        atos = achar_atos(texto)
        primeiro = atos[0] if atos else {}

        # Cortado em 400 porque bloco em caixa alta mais longo que isso não é
        # cabeçalho: é o detector tendo engolido o que vinha depois. Uma
        # instrução normativa de 378 caracteres derrubou a carga de uma edição
        # inteira — 352 matérias — por não caber na coluna. O texto completo não
        # depende disto: vive em `ato_corpo`, e o cabeçalho sai dele.
        cabecalho = (primeiro.get("cabecalho") or "")[:400] or None
        ementa = achar_ementa(texto, cabecalho) if cabecalho else None
        ementa, ocultados_na_ementa = mascarar(ementa)
        ocultados += ocultados_na_ementa

        registros.append({
            "id_ioerj": m["id_ioerj"],
            "data_pub": data_pub,
            "caderno": caderno,
            "sequencia": sequencia,
            "pagina": m["pagina"],
            "orgao": m["orgao"],
            "unidade": achar_unidade(texto),
            "processo": achar_processo(texto),
            "rotulo": achar_rotulo(texto),
            "reconhecido": bool(atos),
            "tipo": primeiro.get("tipo"),
            "sigla": primeiro.get("sigla"),
            "numero": primeiro.get("numero"),
            "data_ato": primeiro.get("data_ato"),
            "cabecalho": cabecalho,
            "ementa": ementa,
            # Marcado porque é deduzido do bloco em caixa alta, e não de um
            # campo que o Diário publique como ementa. Ver o cabeçalho.
            "ementa_inferida": bool(ementa),
            "atos_no_texto": len(atos),
            "documentos_ocultados": ocultados,
            "outros_atos": atos[1:] if len(atos) > 1 else [],
            "texto": re.sub(r"\n{3,}", "\n\n", texto).strip(),
        })
    return registros


def resumir(registros: list[dict], nome: str) -> None:
    total = len(registros)
    if not total:
        print(f"{nome}: nenhuma matéria. O PDF é do Diário mesmo?", file=sys.stderr)
        return
    com = sum(1 for r in registros if r["reconhecido"])
    atos = sum(r["atos_no_texto"] for r in registros)
    com_ementa = sum(1 for r in registros if r["ementa"])
    sem_orgao = sum(1 for r in registros if not r["orgao"])

    print(f"{nome}")
    print(f"  {total:4} matérias")
    print(f"  {com:4} com ato numerado  ({com * 100 // total}%), somando {atos} atos")
    print(f"  {total - com:4} sem número: pessoal, despacho, retificação")
    print(f"  {com_ementa:4} com ementa deduzida")
    if sem_orgao:
        print(f"  {sem_orgao:4} sem órgão identificado")


def autoteste() -> int:
    # O Diário também imprime identificadores funcionais no corpo dos atos.
    # Eles não encerram matéria: têm dígito verificador ("2022536-9") ou oito
    # algarismos ("51507579"). Os IDs editoriais variam de seis algarismos no
    # acervo de 2010 a sete nas edições atuais.
    assert MARCADOR.findall("texto\nId: 606549\n") == ["606549"]
    assert MARCADOR.findall("texto\nId: 2623599\n") == ["2623599"]
    assert MARCADOR.findall("matrícula Id: 2022536-9") == []
    assert MARCADOR.findall("matrícula Id: 51507579") == []
    assert MARCADOR.findall("matrícula Id:50987313") == []
    # Um extrato posterior pode citar o Id editorial de outra publicação.
    # Só a linha que contém exclusivamente o marcador encerra uma matéria.
    assert MARCADOR.findall("Extrato de Termo (Id: 2705778), publicado") == []

    assert virar_data("21 DE SETEMBRO DE 2026") == "2026-09-21"
    assert virar_data("08/03/79") == "1979-03-08"
    assert virar_data("19/05/99") == "1999-05-19"
    assert virar_data("15/09/2026") == "2026-09-15"
    assert virar_data("30 DE FEVEREIRO DE 2026") is None, "data impossível passou"
    assert virar_data(None) is None

    assert juntar_hifen("PROVI-\nDÊNCIAS") == "PROVIDÊNCIAS"
    assert juntar_hifen("fim.\nOutra") == "fim.\nOutra"

    # A vinculada que publicou, e não a secretaria a que ela pertence.
    assert achar_unidade(
        "SECRETARIA DE ESTADO DE CIÊNCIA, TECNOLOGIA E INOVAÇÃO\n"
        "FUNDAÇÃO CARLOS CHAGAS FILHO DE AMPARO À PESQUISA\nDESPACHOS"
    ) == "FUNDAÇÃO CARLOS CHAGAS FILHO DE AMPARO À PESQUISA"
    assert achar_unidade(
        "ADMINISTRAÇÃO VINCULADA\nSECRETARIA DE ESTADO DE CIÊNCIA\n"
        "UNIVERSIDADE ESTADUAL DO NORTE FLUMINENSE\nATO"
    ) == "UNIVERSIDADE ESTADUAL DO NORTE FLUMINENSE"
    # Matéria da própria secretaria não tem vinculada.
    assert achar_unidade("SECRETARIA DE ESTADO DA CASA CIVIL\nATO DO SECRETÁRIO") is None
    assert achar_unidade("DECRETO Nº 50.485 DE 21 DE SETEMBRO DE 2026") is None

    # --- pedaços da mesma linha voltam a ser uma linha ---
    #
    # O caso é real: o cronograma de um edital da FAPERJ, na edição de
    # 16/09/2024. Os sete pedaços têm o mesmo y e x crescente.
    cronograma = [
        (711.9, 534.3, "DIVULGAÇÃO"), (711.9, 590.2, "DE "),
        (711.9, 608.9, "RESULTADO"), (711.9, 660.2, "PRELIMINAR:"),
        (711.9, 714.9, "A "), (711.9, 728.5, "partir"), (711.9, 753.4, "de"),
        (719.0, 534.3, "27/09/2024."),
    ]
    saiu = juntar_pela_linha(cronograma)
    assert saiu == ["DIVULGAÇÃO DE RESULTADO PRELIMINAR: A partir de",
                    "27/09/2024."], saiu

    # Fora de ordem na entrada, em ordem na saída: o que manda é a geometria.
    assert juntar_pela_linha([(10.0, 50.0, "mundo"), (10.0, 20.0, "Olá")]) \
        == ["Olá mundo"]

    # Linhas de verdade continuam separadas — sete pontos é mais que a
    # tolerância de dois.
    assert len(juntar_pela_linha([(10.0, 20.0, "primeira"),
                                  (17.0, 20.0, "segunda")])) == 2

    # E a oscilação da linha de base entre fontes não separa.
    assert juntar_pela_linha([(10.0, 20.0, "mesma"), (10.9, 60.0, "linha")]) \
        == ["mesma linha"]

    assert juntar_pela_linha([]) == []

    # Parágrafo de corpo escrito na fonte do nome de órgão não é órgão. Caso
    # real, Id 2289477 de 28/12/2020: um "Art. 4º - Como incentivo..." de 1.016
    # caracteres virou `orgao` e estourou a coluna VARCHAR(200) na carga.
    assert e_nome_de_orgao("SECRETARIA DE ESTADO DE CIÊNCIA, TECNOLOGIA E INOVAÇÃO")
    assert not e_nome_de_orgao("Art. 4º - Como incentivo aos entes participantes " * 5)
    assert not e_nome_de_orgao("S U M Á R I O")
    assert not e_nome_de_orgao("ADMINISTRAÇÃO VINCULADA")
    assert not e_nome_de_orgao("Casa")

    # O marcador na mesma altura de uma nota não vira parte dela. Caso real,
    # Id 2759196 de 01/09/2026: "* Republicado por incorreção..." e o `Id:`
    # dividem a linha, e a matéria inteira era engolida pela seguinte.
    nota = [(422.0, 52.0, "Id: 2759196"),
            (422.5, 60.0, "* Republicado por incorreção I.O. no D.O. do dia 27/08/2026.")]
    saiu = "\n".join(juntar_pela_linha(nota))
    assert MARCADOR.findall(saiu) == ["2759196"], saiu
    assert saiu.startswith("* Republicado"), saiu

    # --- matérias novas começam nas colunas anteriores depois do Id: da terceira ---
    #
    # Forma da página 31 de 23/05/2024: a resolução A termina na terceira
    # coluna; abaixo, B começa na primeira e termina na segunda, enquanto C
    # ocupa a terceira. Uma ordenação única por coluna põe o começo de B antes
    # do fim de A e fecha B com o Id: de A. Cada Id: da terceira coluna encerra
    # uma rodada de leitura; as colunas recomeçam depois dele.
    rodadas = [
        (0, 100, 200, "A, coluna 0", False, 52, 279),
        (1, 100, 200, "A, coluna 1", False, 293, 520),
        (2, 100, 200, "A, coluna 2\nId: 1000010", False, 534, 761),
        (0, 300, 400, "B, coluna 0", False, 52, 279),
        (1, 300, 400, "B, coluna 1\nId: 1000011", False, 293, 520),
        (2, 300, 400, "C, coluna 2\nId: 1000012", False, 534, 761),
    ]
    assert [b[3] for b in ordenar(rodadas)] == [
        "A, coluna 0", "A, coluna 1", "A, coluna 2\nId: 1000010",
        "B, coluna 0", "B, coluna 1\nId: 1000011", "C, coluna 2\nId: 1000012",
    ], [b[3] for b in ordenar(rodadas)]
    materias = separar_materias([(8, t, None) for t in
                                 (b[3] for b in ordenar(rodadas))], "sem-id-x")
    assert [m["id_ioerj"] for m in materias] == ["1000010", "1000011", "1000012"]
    assert [m["texto"] for m in materias] == [
        "A, coluna 0\nA, coluna 1\nA, coluna 2",
        "B, coluna 0\nB, coluna 1",
        "C, coluna 2",
    ]

    # --- a matéria em largura total ---
    #
    # Página 19 de 01/09/2026, simplificada. Os blocos são
    # (coluna, y0, y1, texto, é_órgão, x0, x1). Três colunas em cima; depois
    # uma matéria da Polícia Civil que ocupa a página inteira, com título
    # centrado e o `Id:` alinhado à direita; depois as três colunas de novo.
    pagina = [
        (0, 100, 600, "coluna 0", False, 52, 279),
        (1, 100, 600, "coluna 1", False, 293, 520),
        (2, 100, 600, "coluna 2\nId: 1000001", False, 534, 761),
        (1, 689, 704, "SECRETARIA DE ESTADO DE POLÍCIA CIVIL", False, 301, 512),
        (1, 712, 726, "ATO DA DIRETORA-GERAL", False, 360, 454),
        (1, 734, 770, "DESIGNA os servidores", False, 52, 761),
        (1, 774, 814, "PROCESSO SEI CONTRATO", False, 154, 633),
        (2, 782, 798, "Objeto a aquisição", False, 481, 758),
        (2, 870, 876, "Id: 2760210", False, 731, 761),
        (0, 1073, 1100, "CORREGEDORIA embaixo, coluna 0", False, 52, 279),
        (2, 1073, 1100, "CORREGEDORIA embaixo, coluna 2", False, 534, 761),
    ]
    lida = [b[3] for b in ordenar(pagina)]
    assert lida == [
        "coluna 0", "coluna 1", "coluna 2\nId: 1000001",
        "SECRETARIA DE ESTADO DE POLÍCIA CIVIL", "ATO DA DIRETORA-GERAL",
        "DESIGNA os servidores", "PROCESSO SEI CONTRATO", "Objeto a aquisição",
        "Id: 2760210",
        "CORREGEDORIA embaixo, coluna 0", "CORREGEDORIA embaixo, coluna 2",
    ], lida

    # A matéria larga pode terminar em texto de duas colunas de largura antes
    # do `Id:`. Página 22 de 01/03/2023: tabela da FAETEC na página inteira,
    # depois "Art. 2º" e "Art. 3º" em x 53–472, e só então o marcador.
    cauda = [
        (0, 100, 560, "coluna 0", False, 52, 279),
        (2, 100, 560, "coluna 2: Art. 1º", False, 534, 761),
        (1, 574, 623, "tabela larga", False, 53, 686),
        (1, 640, 672, "continua em duas colunas", False, 53, 516),
        (0, 683, 691, "Art. 2º", False, 53, 472),
        (2, 734, 740, "Id: 2460242", False, 731, 761),
        (0, 745, 800, "embaixo, coluna 0", False, 53, 279),
        (1, 745, 800, "embaixo, coluna 1\nId: 2460190", False, 293, 520),
    ]
    assert [b[3] for b in ordenar(cauda)] == [
        "coluna 0", "coluna 2: Art. 1º", "tabela larga",
        "continua em duas colunas", "Art. 2º", "Id: 2460242",
        "embaixo, coluna 0", "embaixo, coluna 1\nId: 2460190",
    ], [b[3] for b in ordenar(cauda)]

    # Tabela que ocupa duas colunas não é largura total: a terceira coluna
    # corre ao lado dela, e a leitura por coluna continua valendo. Página 36.
    duas = [
        (1, 878, 903, "tabela das colunas 0 e 1", False, 58, 514),
        (2, 873, 903, "coluna 2 ao lado", False, 555, 741),
        (0, 700, 870, "coluna 0", False, 52, 279),
    ]
    assert [b[3] for b in ordenar(duas)] == [
        "coluna 0", "tabela das colunas 0 e 1", "coluna 2 ao lado"]

    # Tabela larga partida em células, nenhuma de largura total. Forma da
    # página 8 de 12/09/2025, com texto sintético: o órgão A ocupa as colunas
    # 0 e 1 em cima, sem `Id:` próprio na página; o órgão B começa na coluna
    # 2, a tabela dele corta as três colunas, e ele termina embaixo nas
    # colunas 0 e 1. Lido por coluna, a tabela e o `Id:` de B iam para A.
    celulas = [
        (0, 86, 900, "ÓRGÃO A, coluna 0", False, 52, 279),
        (1, 86, 900, "ÓRGÃO A, coluna 1", False, 293, 520),
        (2, 86, 490, "ÓRGÃO X\nId: 1000002", False, 534, 761),
        (2, 513, 908, "ÓRGÃO B: Art. 1º", False, 534, 761),
        (0, 924, 932, "Contratada Gestores Fiscais", False, 52, 487),
        (0, 932.8, 956, "EMPRESA FICTÍCIA DE EVEN-\nTOS LTDA", False, 66, 351),
        (1, 933.0, 956, "Gestor Fictício", False, 355, 459),
        (2, 933.0, 972, "Fiscal Fictício", False, 463, 754),
        (0, 985, 1180, "ÓRGÃO B: Art. 2º", False, 52, 279),
        (1, 985, 1172, "ÓRGÃO B: assinatura", False, 293, 520),
        (1, 1172, 1178, "Id: 1000003", False, 490, 520),
        (2, 985, 1180, "ÓRGÃO C", False, 534, 761),
    ]
    lida = [b[3] for b in ordenar(celulas)]
    assert lida == [
        "ÓRGÃO A, coluna 0", "ÓRGÃO A, coluna 1", "ÓRGÃO X\nId: 1000002",
        "ÓRGÃO B: Art. 1º", "Contratada Gestores Fiscais",
        "EMPRESA FICTÍCIA DE EVEN-\nTOS LTDA", "Gestor Fictício", "Fiscal Fictício",
        "ÓRGÃO B: Art. 2º", "ÓRGÃO B: assinatura", "Id: 1000003", "ÓRGÃO C",
    ], lida
    # A matéria de B fica inteira e sozinha; a de A não leva nada de B.
    materias = separar_materias([(8, t, None) for t in lida], "sem-id-x")
    b = next(m["texto"] for m in materias if m["id_ioerj"] == "1000003")
    assert b.startswith("ÓRGÃO B: Art. 1º") and "ÓRGÃO A" not in b, b
    assert "EMPRESA FICTÍCIA DE EVEN-\nTOS LTDA\nGestor" in b, b
    a = next(m["texto"] for m in materias if m["id_ioerj"] == "1000002")
    assert "ÓRGÃO B" not in a and "Fiscal" not in a, a

    # Duas colunas largas cruzam as duas divisas, mas sem topo alinhado não
    # são linha de tabela: continuam lidas por coluna (SES, página 27).
    largas = [
        (0, 489, 520, "esquerda, título", False, 123, 322),
        (2, 491.2, 514, "direita, parágrafo", False, 421, 710),
        (0, 559, 606, "esquerda, texto", False, 52, 392),
    ]
    assert not larga_em_celulas(largas)
    # Títulos de dois decretos lado a lado na mesma altura, com vão entre
    # eles, também não (página 4 da mesma edição).
    lado = [(0, 265.2, 273, "DIRETORIA A", False, 98, 347),
            (2, 266.2, 274, "DIRETORIA B", False, 488, 694)]
    assert not larga_em_celulas(lado)

    # O fecho da matéria larga: assinatura centralizada numa faixa de uma
    # coluna só e o `Id:` sozinho. Forma da página 29 de 27/11/2024: lida por
    # coluna, o texto largo seguia para dentro do órgão D na coluna 0.
    fecho = [
        (1, 88, 104, "tabela larga do órgão C", False, 55, 632),
        (1, 146, 577, "artigos largos do órgão C", False, 53, 761),
        (1, 585, 649, "NOME DO FISCAL / ID. FUNCIONAL", False, 346, 468),
        (2, 654, 660, "Id: 1000004", False, 731, 761),
        (2, 673, 1000, "coluna 2 embaixo", False, 534, 761),
        (0, 700, 860, "ÓRGÃO D: sindicância\nId: 1000005", False, 53, 279),
    ]
    assert [b[3] for b in ordenar(fecho)][:4] == [
        "tabela larga do órgão C", "artigos largos do órgão C",
        "NOME DO FISCAL / ID. FUNCIONAL", "Id: 1000004"], ordenar(fecho)

    # --- o rótulo que o Diário dá à matéria ---
    assert achar_rotulo("EXTRATO DE TERMO ADITIVO\nCONTRATO Nº 46/2020") \
        == "EXTRATO DE TERMO ADITIVO"
    assert achar_rotulo("SECRETARIA DE ESTADO DE SAÚDE\nDESPACHO DO ORDENADOR "
                        "DE DESPESAS\nDE 21/09/2026") \
        == "DESPACHO DO ORDENADOR DE DESPESAS"
    assert achar_rotulo("RETIFICAÇÃO\nD.O. DE 21/09/2026") == "RETIFICAÇÃO"
    # Texto corrido não tem rótulo, e forçar um seria inventar.
    assert achar_rotulo("O GOVERNADOR DO ESTADO, no uso de suas atribuições") is None

    # --- o processo, nos dois formatos que convivem no acervo ---
    assert achar_processo("Processo nº SEI-260003/010809/2024.") == "SEI-260003/010809/2024"
    assert achar_processo("consta no processo SEI-150001/030096/2023,") == "SEI-150001/030096/2023"
    assert achar_processo("Processo nº E-26/003.123/2010") == "E-26/003.123/2010"
    assert achar_processo("sem processo nenhum aqui") is None
    # O primeiro, quando há mais de um: os outros costumam ser citados.
    assert achar_processo("SEI-111111/000001/2020 e SEI-222222/000002/2021") \
        == "SEI-111111/000001/2020"

    assert como_nome("ORDEM DE SERVIÇO") == "Ordem de Serviço"
    assert como_nome("RESOLUÇÃO CONJUNTA") == "Resolução Conjunta"
    assert como_nome("DECRETO") == "Decreto"
    assert como_nome("INSTRUÇÃO   NORMATIVA") == "Instrução Normativa"

    m = CABECALHO.match("DECRETO Nº 50.485 DE 21 DE SETEMBRO DE 2026")
    assert m and m.group("numero") == "50.485", m
    assert virar_data(m.group("data")) == "2026-09-21"

    m = CABECALHO.match("RESOLUÇÃO/SEPM Nº 9362 DE 10 DE SETEMBRO DE 2026")
    assert m and m.group("sigla").strip(" /") == "SEPM", m and m.group("sigla")
    assert m.group("numero") == "9362"

    m = CABECALHO.match("RESOLUÇÃO SECC Nº 205 DE 18 DE SETEMBRO DE 2026")
    assert m and m.group("numero") == "205"

    # Não é ato numerado, e não pode virar um.
    for nao in ("ATOS DO SECRETÁRIO", "RETIFICAÇÃO", "DESPACHOS DO SECRETÁRIO",
                "SECRETARIA DE ESTADO DE EDUCAÇÃO"):
        assert not CABECALHO.match(nao), nao

    # Norma citada dentro do texto não é ato publicado. O regex casa com ela; a
    # caixa alta é o que separa as duas.
    citada = ("Decreto nº 2479, de 08/03/79, com a nova redação dada pelo "
              "Decreto nº 25.299, de 19/05/99, o Assessor ANDRÉ DE SOUZA")
    assert CABECALHO.match(citada), "o regex mudou e o teste perdeu o sentido"
    assert achar_atos(citada) == [], achar_atos(citada)
    assert not em_caixa_alta(citada)
    assert em_caixa_alta("DECRETO Nº 50.485 DE 21 DE SETEMBRO DE 2026")
    assert achar_atos("DECRETO Nº 50.485 DE 21 DE SETEMBRO DE 2026")
    # Lei publicada é ato numerado. Sem LEI em TIPOS, o Diário inteiro era
    # lido e as leis ficavam de fora — o acervo tinha 883 mil atos e nenhuma lei.
    lei = achar_atos("LEI Nº 7185 DE 05 DE JANEIRO DE 2016")[0]
    assert lei["tipo"] == "Lei" and lei["numero"] == "7185", lei
    assert lei["data_ato"] == "2016-01-05", lei
    lc = achar_atos("LEI COMPLEMENTAR Nº 219 DE 06 DE JUNHO DE 2024")[0]
    assert lc["tipo"] == "Lei Complementar" and lc["numero"] == "219", lc

    texto = (
        "DECRETO Nº 50.485 DE 21 DE SETEMBRO DE 2026\n"
        "REVOGA O DECRETO N° 45.452, DE 17 DE\nNOVEMBRO DE 2015, E DÁ OUTRAS PROVI-\nDÊNCIAS.\n"
        "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO, no uso de suas atribuições"
    )
    e = achar_ementa(juntar_hifen(texto), "DECRETO Nº 50.485 DE 21 DE SETEMBRO DE 2026")
    assert e == "REVOGA O DECRETO N° 45.452, DE 17 DE NOVEMBRO DE 2015, E DÁ OUTRAS PROVIDÊNCIAS.", e

    # Tabela em caixa alta logo depois do cabeçalho não é ementa. Caso real, 2017:
    # a lista "INSCRIÇÃO CNPJ DATA NOME EMPRESARIAL EFEITO..." da Fazenda virou
    # uma "ementa" de 140 mil caracteres e estourou a coluna na carga.
    tabela = "EDITAL Nº 1\n" + "\n".join(f"7013{n:04d} 16/01/2017 JOAO DA SILVA" for n in range(300))
    assert achar_ementa(tabela, "EDITAL Nº 1") is None, "tabela virou ementa"
    # Ementa longa de verdade, perto do teto de 1.200, continua sendo ementa.
    longa = "DISPÕE SOBRE " + ("AS NORMAS GERAIS DE CONTRATAÇÃO " * 25).strip() + "."
    assert 700 < len(longa) < MAX_EMENTA, len(longa)
    assert achar_ementa("DECRETO Nº 1 DE 1 DE JANEIRO DE 2026\n" + longa, "DECRETO Nº 1 DE 1 DE JANEIRO DE 2026") is not None

    # Sem bloco em caixa alta, a ementa é None, e não uma frase qualquer.
    sem = "PORTARIA Nº 1 DE 1 DE JANEIRO DE 2026\nO Secretário resolve nomear Fulano."
    assert achar_ementa(sem, "PORTARIA Nº 1 DE 1 DE JANEIRO DE 2026") is None

    # A capa: sumário na coluna 2, acima do texto do decreto na mesma coluna.
    # Os blocos são (coluna, y0, y1, texto, é_órgão).
    capa = [
        (0, 117, 140, "ESTA PARTE É EDITADA", False),
        (0, 642, 652, "www.rj.gov.br", True),
        (0, 692, 705, "ATOS DO PODER EXECUTIVO", True),
        (0, 710, 725, "DECRETO Nº 50.483 DE 21 DE SETEMBRO DE 2026", False),
        (2, 226, 240, "S U M Á R I O", True),
        (2, 254, 265, "Atos do Poder Executivo.........................", False),
        (2, 643, 651, "REPARTIÇÕES FEDERAIS............................", False),
        (2, 667, 690, "2º deste Decreto e publicar anualmente", False),
    ]
    ficou = {b[3] for b in cortar_capa(capa)}
    assert "ESTA PARTE É EDITADA" not in ficou, ficou
    assert "S U M Á R I O" not in ficou, ficou
    assert "Atos do Poder Executivo........................." not in ficou
    assert "DECRETO Nº 50.483 DE 21 DE SETEMBRO DE 2026" in ficou, ficou
    assert "ATOS DO PODER EXECUTIVO" in ficou, ficou
    # O texto do decreto na coluna 2 fica logo abaixo do sumário, e é o que
    # some quando o corte é feito com mão pesada.
    assert "2º deste Decreto e publicar anualmente" in ficou, ficou

    # 2016: o sumário ocupa a coluna 0 até y=1097, e as leis começam na coluna
    # 1 em y=248. O corte antigo, só por y, levava as leis junto com a capa.
    antiga = [
        (0, 110, 126, "ESTA PARTE É EDITADA", False),
        (0, 128, 135, "3 DE MARÇO DE 2008", False),
        (0, 852, 864, "S U M Á R I O", True),
        (0, 868, 884, "Atos do Poder Legislativo.........................", False),
        (1, 230, 242, "ATOS DO PODER LEGISLATIVO", True),
        (1, 248, 255, "LEI Nº 7185 DE 05 DE JANEIRO DE 2016", False),
        (1, 285, 306, "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO", False),
    ]
    ficou = {b[3] for b in cortar_capa(antiga)}
    assert "LEI Nº 7185 DE 05 DE JANEIRO DE 2016" in ficou, ficou
    assert "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO" in ficou, ficou
    assert "ESTA PARTE É EDITADA" not in ficou, ficou
    assert "3 DE MARÇO DE 2008" not in ficou, ficou
    assert "S U M Á R I O" not in ficou, ficou

    # Página comum que cita artigo com reticências não é capa, e nada se corta.
    citacao = [
        (0, 400, 420, "RESOLUÇÃO SEFAZ Nº 1 DE 1 DE JANEIRO DE 2026", False),
        (0, 558, 575, '"Art. 7º ......................................"', False),
        (0, 600, 620, "Art. 2º - Esta Resolução entra em vigor.", False),
    ]
    assert len(cortar_capa(citacao)) == 3, cortar_capa(citacao)

    assert dados_do_nome(Path("2026-09-22-parte-i-poder-executivo.pdf")) == (
        "2026-09-22", "parte-i-poder-executivo", 1)
    assert dados_do_nome(Path("2024-01-15-parte-i-poder-executivo-2.pdf")) == (
        "2024-01-15", "parte-i-poder-executivo", 2)

    # A edição extraordinária 109-A, de 19/06/2025, tem um decreto na única
    # página, mas não imprime o `Id:` que normalmente encerra cada matéria.
    # O último ato reconhecível não pode desaparecer por causa disso.
    sem_marcador = [
        (1, "DECRETO Nº 49.685 DE 19 DE JUNHO DE 2025", "ATOS DO PODER EXECUTIVO"),
        (1, "DECRETA LUTO OFICIAL POR 03 (TRÊS) DIAS.", "ATOS DO PODER EXECUTIVO"),
        (1, "Art. 1º - Fica decretado luto oficial.", "ATOS DO PODER EXECUTIVO"),
    ]
    id_local = id_sem_marcador(Path("2025-06-19-parte-i-poder-executivo.pdf"))
    achadas = separar_materias(sem_marcador, id_local)
    assert len(achadas) == 1, achadas
    assert achadas[0]["id_ioerj"] == id_local and id_local.startswith("sem-id-")
    assert achar_atos(achadas[0]["texto"])[0]["numero"] == "49.685"

    # Texto residual sem ato reconhecível não vira matéria inventada.
    assert separar_materias([(1, "Endereços", None)], id_local) == []

    # Edição extra sem nenhum `Id:` e só com atos sem número (nomeação,
    # despacho, extrato): saía vazia, com código 0. Cada rótulo abre uma
    # matéria, órgãos não se misturam e a página de anúncio fica de fora.
    prosa = "NOMEAR FULANO DE TAL para exercer o cargo fictício. " * 8
    so_rotulos = [
        (1, "AVISO: O Diário Oficial circula hoje em um só caderno", None),
        (1, "O GOVERNADOR DO ESTADO, no uso das atribuições legais,", "Atos do Governador"),
        (1, "ATO DO GOVERNADOR", "Atos do Governador"),
        (1, "DECRETO DE 1 DE JANEIRO DE 2020", "Atos do Governador"),
        (1, prosa, "Atos do Governador"),
        (1, "ATOS DO SECRETÁRIO\n\nDE 1 DE JANEIRO DE 2020\n\n" + prosa, "Secretaria A"),
        (2, prosa, "Secretaria A"),
        (2, "\x01\x02 \x03", "Secretaria A"),
        (2, "ADMINISTRAÇÃO VINCULADA", "Secretaria A"),
        (2, "AUTARQUIA FICTÍCIA\n\nDESPACHO DO PRESIDENTE\n" + prosa, "Secretaria A"),
        (4, "Nome de Criança\nRio de Janeiro", "Secretaria A"),
        (4, "DESAPARECIDAS", "Secretaria A"),
    ]
    achadas = separar_materias(so_rotulos, id_local)
    assert [(m["orgao"], m["pagina"], achar_rotulo(m["texto"])) for m in achadas] == [
        ("Atos do Governador", 1, "ATO DO GOVERNADOR"),
        ("Secretaria A", 1, "ATOS DO SECRETÁRIO"),
        ("Secretaria A", 2, "DESPACHO DO PRESIDENTE"),
    ], achadas
    assert achadas[0]["texto"].startswith("O GOVERNADOR"), achadas[0]
    assert achadas[1]["texto"].count("NOMEAR") == 16, "a matéria segue na página seguinte"
    assert not any("\x01" in m["texto"] or "VINCULADA" in m["texto"] for m in achadas)
    assert not any("Criança" in m["texto"] or "AVISO:" in m["texto"] for m in achadas)
    ids = [m["id_ioerj"] for m in achadas]
    assert ids[0] == id_local and len(set(ids)) == 3 and max(map(len, ids)) <= 16, ids
    assert ids == [m["id_ioerj"] for m in separar_materias(so_rotulos, id_local)]
    # `Id:` impresso em forma não lida: não adivinha a separação.
    assert separar_materias(so_rotulos + [(5, "Id: 1000001. A faturar", "Secretaria A")], id_local) == []
    # Com um `Id:` na edição, a sobra sem número continua de fora, como sempre.
    com_id = [(1, "ATO DO DIRETOR\n" + prosa + "\nId: 1000001", "Secretaria A")]
    assert len(separar_materias(com_id + so_rotulos, id_local)) == 1

    print("autoteste: tudo certo")
    return 0


def main() -> int:
    p = argparse.ArgumentParser(
        description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter
    )
    p.add_argument("pdfs", nargs="*", type=Path)
    p.add_argument("--saida", type=Path, default=Path("extraido"))
    p.add_argument("--autoteste", action="store_true")
    o = p.parse_args()

    if o.autoteste:
        return autoteste()
    if not o.pdfs:
        p.error("informe ao menos um PDF, ou --autoteste")

    o.saida.mkdir(parents=True, exist_ok=True)
    falhas = 0

    for caminho in o.pdfs:
        if not caminho.exists():
            print(f"{caminho}: não existe", file=sys.stderr)
            falhas += 1
            continue
        try:
            registros = extrair(caminho)
        except Exception as e:
            print(f"{caminho}: FALHOU, {e}", file=sys.stderr)
            falhas += 1
            continue

        destino = o.saida / f"{caminho.stem}.jsonl"
        with destino.open("w", encoding="utf-8") as f:
            for r in registros:
                f.write(json.dumps(r, ensure_ascii=False) + "\n")
        resumir(registros, str(destino))

    return 1 if falhas else 0


if __name__ == "__main__":
    raise SystemExit(main())
