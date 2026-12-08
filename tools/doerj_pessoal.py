"""Candidatos a decisão de pessoal (nomeação, exoneração) dentro das matérias.

    python tools/doerj_pessoal.py dados/2026 -o dados/pessoal-candidatos.jsonl

Lê PDFs com o extrator geral e examina cada matéria por decisão, sem depender
da classificação única `entidade_sistema`. Só gera CANDIDATOS: conferir é
trabalho humano (Fase 2). Regras do spec 2026-10-19-observatorio-pessoal:

- uma decisão começa num verbo imperativo em caixa alta (NOMEAR, NOMEIA,
  EXONERAR, EXONERA) e vai até o próximo verbo;
- a pessoa é o primeiro nome em caixa alta depois do verbo. "anteriormente
  ocupado por FULANO" e "último ocupante" ficam no trecho, nunca viram decisão;
- fórmula coletiva ("ficam nomeados", "consideram-se exonerados") ou decreto
  que remete a anexo vira candidato com pendencia='anexo', sem pessoa;
- órgão do cargo (`orgao_cargo`) e órgão que publica são campos distintos.

Os dados nominais saem em arquivo privado (`dados/` está no .gitignore).
"""

from __future__ import annotations

import argparse
import collections
import hashlib
import json
import re
import sys
import unicodedata
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from lgpd import ID_FUNCIONAL, mascarar  # noqa: E402

VERBOS = {
    "NOMEAR": "nomeacao", "NOMEIA": "nomeacao",
    "EXONERAR": "exoneracao", "EXONERA": "exoneracao",
    "NOMEAD": "nomeacao", "EXONERAD": "exoneracao",
    "NOMEOU": "retificacao", "EXONEROU": "retificacao",
    "LEIA_NOMEAR": "retificacao", "LEIA_EXONERAR": "retificacao", "APOSTILA": "retificacao",
    "SEM_EFEITO": "sem_efeito", "RETIFICADA": "retificacao",
}
# Verbo no imperativo em caixa alta, fora de palavra maior. Minúsculo
# ("exonerada em 30/04") é referência a fato passado, não decisão.
# Sem \b na frente: o PDF cola número de nota ao verbo ("ap 1EXONERAR, a pedido").
RE_VERBO = re.compile(r"(?<![A-Za-zÀ-ÿ])(NOMEAR|NOMEIA|EXONERAR|EXONERA)\b")
# Mesmo verbo fora da caixa alta, mas só onde começa uma decisão: depois de
# "Art. 1º -", de "RESOLVE:" ou no início da frase. "Deixa de nomear" e
# "V- nomear e exonerar" (competência) não passam por aqui.
RE_VERBO_INICIAL = re.compile(
    r"(?:\bArt\.?\s*\d+\S*\s*[-–.]?\s*|\bresolve:?\s*|(?<=[.;])\s+|^)"
    r"(Nomear|Exonerar|Nomeia|Exonera)\b", re.I)
RE_COLETIVA = re.compile(
    r"\b(?:ficam?(?:\(m\))?|ficar[aã]o?|consideram-?se|considera-?se)\s+(?:(?:\w+\s+){0,2}?)(nomead|exonerad)[oa]", re.I)
# Errata: "onde se lê ..., leia-se: “nomear FULANO ...”". O verbo vem em minúscula
# depois da aspa, então não é "início de frase". Vira retificação.
RE_LEIA_SE = re.compile(r"\bleia-se:?\s*[“\"']?\s*(nomear|exonerar)\b", re.I)
RE_RETIFICA = re.compile(r"\bato\s+que\s+(exonerou|nomeou)\b", re.I)
# Rodada 4 (recall do Codex: 14 de 100 matérias sem candidato tinham decisão). "TORNAR SEM EFEITO a exoneração de FULANO",
# "TORNA INSUBSISTENTE o Ato ..., de FULANO, que exonerou": decisão que desfaz outra. Só vale se a frase fala de nomear/exonerar:
# "torna sem efeito o Decreto ... sobre horário de expediente" não é pessoal.
RE_TORNA = re.compile(r"\bTORN(?:AR|A|E)\s+(?:SEM\s+EFEITO|INSUBSISTENTE)\b(?=.{0,300}?(?:exonerou|nomeou|exonera[çc][ãa]o|nomea[çc][ãa]o))", re.I)
# Apostila nominal: "fica retificada para 10/07/2026 a validade da exoneração de FULANO".
RE_RETIFICADA = re.compile(r"\bfica\s+retificad[ao]\b(?=.{0,220}?(?:exonera[çc][ãa]o|nomea[çc][ãa]o|que\s+(?:exonerou|nomeou)))", re.I)
# "para exercer o cargo em comissão de Vogal, símbolo DAS-6, da 2ª Comissão Permanente de Inquérito": o nome da unidade cita
# comissão, mas a decisão é provimento de cargo (tem cargo e símbolo).
RE_CARGO_COM_SIMBOLO = re.compile(r"cargo\s+(?:em\s+comiss[ãa]o\s+)?de\s+[^,.;]{2,80},\s*s[ií]mbolo\b", re.I)
# Apostila que mexe no anexo de um decreto ("ficam excluídas as IDs ... do Anexo III do
# presente Decreto"): sem verbo de decisão, mas muda quem consta do decreto.
RE_APOSTILA = re.compile(r"\bAPOSTILA\b(?=.{0,200}?DECRETO.{0,600}?\bANEXO\b)", re.I | re.S)
RE_RETIFICACAO_DE_DECRETO =re.compile(r"^.{0,60}RETIFICA[ÇC][ÃA]O\s+D\.?\s?O\b.{0,200}?DECRETO\s+N", re.I | re.S)
RE_TABELA_DE_SERVIDORES = re.compile(r"NOME\s+DO\s+SERVIDOR|ID\s+FUNCIONAL", re.I)
RE_ANEXO = re.compile(r"\bconstantes?\s+do\s+anexo|\bconforme\s+(?:o\s+)?anexo|\banexo\b", re.I)
# Palavras inteiras em caixa alta. Sem fronteira, "DO" casava dentro de "DOS" e
# "E" dentro de "EDUARDA", e o nome saía cortado ("DIMAS PEREIRA DOS SANTOS"
# virava "DIMAS PEREIRA"). Conectores (DE, DA, DOS, E) são palavras como as outras.
RE_NOME = re.compile(
    r"[A-ZÀ-Ý][A-ZÀ-Ý'\-]+(?:\s+[A-ZÀ-Ý][A-ZÀ-Ý'\-]*)+(?![A-Za-zÀ-ÿ'\-])")
NAO_NOME = {"ID", "FUNCIONAL", "PARA", "CPF", "RESOLVE"}
# Pedaço de "FUNCIONAL" partido pelo layout ("FUN-CIONAL"): também marca o fim do nome.
FRAGMENTOS_DE_ROTULO = {"CIONAL", "FUNCIO", "NAL"}
CONECTORES = {"DE", "DA", "DO", "DAS", "DOS", "E"}
MAX_PALAVRAS_NOME = 10  # o maior nome verdadeiro visto em 2026 tem 9
# Palavras de título, cabeçalho ou tabela: se aparecem, a corrida de maiúsculas não é pessoa.
PALAVRAS_DE_TITULO = {"QUADRO", "SECRETARIA", "CARGO", "CLASSE", "OPM", "NOME", "ESTADO", "PERMANENTE",
                      "COORDENAÇÃO", "COORDENAÇÃO-GERAL", "SUBSECRETARIA", "SUPERINTENDÊNCIA", "DIRETORIA",
                      "CONSELHO", "COMISSÃO", "POLÍCIA", "ORIENTADO", "ANEXO", "GÊNERO", "FEMININO", "MASCULINO", "SUPERVISORA",
                      "COOPERAÇÃO", "ACORDO", "CANDIDATO", "DISCIPLINA", "CLASS", "SITUAÇÃO", "CLASSIFICADO", "DESISTENTE", "CNPJ",
                      "APOSTILAS", "SECRETÁRIO", "SECRETÁRIA", "DECRETO", "ASSESSOR", "AUXILIAR", "PAGAMENTO"}
# Símbolo com algarismo (DAS-6, DAI-1) ou sem (DG, SS, SE, SA, CG) ou pontuado (D.G.). Sem re.I de propósito: só maiúsculas.
# Rodada 3: "Símbolo" com S maiúsculo, "D.G" sem ponto final e "sím´- bolo" hifenizado pelo PDF.
RE_SIMBOLO = re.compile(r"[sS][ií]m[´'`]?[-\s]*bolo\s+((?:[A-Z]\.){2,3}|[A-Z]\.[A-Z]|CECIERJ\s?[IVX]+|[A-ZÍ]{2,}[\- ]?\d+\w*|[A-Z]{2,3}"
                        r"|(?i:(?:DAS|DAI|DAE|DAT|FG)-?\d{1,2}))(?![A-Za-zÀ-ÿ])")  # "símbolo das-6" (o Diário às vezes digita em minúsculas)
# "para o cargo de Ajudante I, DAI-1, na Subsecretaria...": o Diário às vezes omite a palavra "símbolo". Só vale se RE_SIMBOLO não achou.
RE_SIMBOLO_SOLTO = re.compile(r",\s*((?:DAS|DAI|DAE|DAT|FG)-?\d{1,2})\s*,")
# Quem NÃO é provimento de cargo: equipe de apoio, pregoeiro, comissão/conselho/comitê, fiscal e gestor de contrato.
# Medido na amostra do Codex (2026-10-20): ~10 de 300 candidatos eram assim. Aqui só as formas inequívocas; "cargo em
# comissão de X" NÃO casa (é o cargo, não uma comissão).
RE_NAO_PROVIMENTO = re.compile(
    r"equipe de apoio|pregoeir|agente de contrata[çc][ãa]o|fisca(?:l|is) d[eo] contrato|gestor(?:a)? d[eo] contrato"
    r"|comiss[ãa]o (?:permanente|especial|julgadora|de licita[çc][ãa]o|de sele[çc][ãa]o|de contrata[çc][ãa]o|de sindic[âa]ncia|de fiscaliza[çc][ãa]o)"
    r"|conselho (?:fiscal|superior|estadual|de administra[çc][ãa]o|diretor|gestor|deliberativo)|membros? (?:titulares?|suplentes?) d[oa]", re.I)
# Ementa em maiúsculas ("NOMEIA OS MEMBROS ... E DÁ OUTRAS PROVIDÊNCIAS"): a decisão está no artigo, não no título.
# Tabela ou lista com VÁRIAS pessoas no corpo: uma linha não pode virar "a decisão". Fica pendência de leitura (anexo).
RE_TABELA_NOMINAL = re.compile(r"tabela abaixo|elencad[oa]s? na tabela|OPM\s+NOME", re.I)
# Só vale na PRÓPRIA decisão: o trecho vaza para o ato seguinte, que pode ter CNPJ ou outra tabela (Rodada 5).
RE_TABELA_PROPRIA = re.compile(
    r"candidat[oa]s?\s+abaixo\s+relacionad|Quant\s+Insc\s+Nome|\d{2}\.\d{3}\.\d{3}/\d{4}-\d{2}",  # CNPJ: linha de edital, não de pessoa
    re.I)
RE_ID_QUALQUER = re.compile(r"ID\.?\s*(?:FUNC\w*\.?\s*)?(?:N[ºo°.]{0,2}\W{0,2})?\s*(?:\d|\[ID omitido\])", re.I)


# Onde a decisão acaba: antes disto é a lista de pessoas da própria decisão; depois, é o ocupante anterior ou o ato seguinte.
RE_FIM_DA_DECISAO = re.compile(r"anteriormente|em\s+vaga|\bvago\b|[uú]ltimo\s+ocupante|Processo\s+n|Proc\.|PORTARIA\s+N", re.I)


RE_OCUPANTE_ANTERIOR = re.compile(r"anterior\s*men\s*te\s+ocupad|[uú]ltimo\s+ocupante|\bocupad[oa]\s+por\b", re.I)
RE_PROCESSO_NR = re.compile(r"Processo\s+n[ºo°.]", re.I)


def _propria(trecho: str) -> str:
    """A parte do trecho que é da própria decisão (antes do ocupante anterior, do processo e do ato seguinte)."""
    fim = RE_FIM_DA_DECISAO.search(trecho)
    return trecho[: fim.start()] if fim else trecho


def _e_lista(trecho: str) -> bool:
    """Mais de 2 IDs ANTES do fim da decisão, ou "tabela abaixo": é lista de várias pessoas, não decisão individual.
    Contar no trecho inteiro erra: o trecho vaza para o ocupante anterior e para o ato seguinte (581 falsos alarmes)."""
    propria = _propria(trecho)
    return (len(RE_ID_QUALQUER.findall(propria)) > 2 or bool(RE_TABELA_NOMINAL.search(trecho))
            or bool(RE_TABELA_PROPRIA.search(propria)))


RE_ERRATA = re.compile(r"onde\s+se\s+l[êe]", re.I)
RE_EMENTA = re.compile(r"D[ÁA]\s+OUTRAS\s+PROVID", re.I)
_FIM_CARGO = r"(?:,\s*s[ií]mbolo|,|\s+do\s+Quadro|\s+da\s+Secretaria|\s+desta\s|$)"
# Duas formas explícitas. Com "de" (inclusive a grafia errada "cargo em de X"). Sem "de", só se o cargo começar em
# MAIÚSCULA: "cargo em comissão Adjunto II". Sem isso, "cargo em comissão mencionado no Anexo" virava cargo.
RE_CARGO_DE = re.compile(
    r"(?:cargo|fun[çc][ãa]o)\s+(?:em\s+comiss[aã]o\s+|comissionado\s+|efetivo\s+)?(?:em\s+)?de\s+(.+?)" + _FIM_CARGO, re.I)
RE_CARGO_SEM_DE = re.compile(
    r"(?:cargo|fun[çc][ãa]o)\s+(?:em\s+comiss[aã]o|comissionado|efetivo)\s+((?-i:[A-ZÀ-Ý]).+?)" + _FIM_CARGO, re.I)
# Portaria seguinte dentro do mesmo trecho (UERJ, Fundação Saúde): o que vem dela é de outra decisão.
RE_NOVA_PORTARIA = re.compile(r"\bPORTARIA\s+[A-ZÀ-Ý/\- .]*?N\s*[ºo°]\s*\d+")
# Servidor da UERJ: "..., ID funcional 44418442, vínculo 01, Técnico Universitário II/Técnico Em TI, lotado no IPRJ".
RE_CARGO_VINCULO = re.compile(r"v[ií]nculo\s+\d+,\s*(.+?),\s*lotad", re.I)
RE_LIVRE_PROVIMENTO = re.compile(r"^livre\s+provimento\s+d[eo]\s+", re.I)
RE_CARGO_RUIM = re.compile(r"\d{4,}|mencionad|\bAnexo\b|S[ÍI]MBOLO|LOTA[ÇC][ÃA]O|conforme|\bvago\b|estrutura", re.I)


def _cargo(trecho: str, pessoa: str | None) -> str | None:
    """Cargo da decisão, ou None. Dado ausente fica ausente: texto de tabela, de remissão a anexo ou de cargo vago
    não é cargo (revisão de precisão do Codex, 2026-10-20: 13 desses foram gravados como cargo)."""
    for rx in (RE_CARGO_VINCULO, RE_CARGO_DE, RE_CARGO_SEM_DE):
        m = rx.search(trecho)
        if m:
            txt = RE_LIVRE_PROVIMENTO.sub("", _espaco(m.group(1)).rstrip(" .;"))
            if txt and txt[0].isalpha() and not RE_CARGO_RUIM.search(txt) and len(txt) <= MAX_CARGO:
                return txt
    if pessoa:
        apos = RE_CARGO_APOS_NOME.search(trecho[trecho.find(pessoa) + len(pessoa):])
        if apos:
            txt = _espaco(apos.group(1))
            if not RE_CARGO_RUIM.search(txt):
                return txt
    return None


# Exoneração a pedido de servidor efetivo: o cargo vem logo depois do nome, sem a palavra "cargo":
# "o servidor FULANO, Assistente Social, Identidade Funcional n° ...".
RE_CARGO_APOS_NOME = re.compile(r",\s*([A-ZÀ-Ý][A-Za-zÀ-ÿ /-]{3,60}?),\s*(?:Id\.?|ID|Identidade|matr)\b")
# Entes da administração direta e indireta. Os fortes valem sempre; os fracos (que também
# nomeiam subunidades) só com sigla ou "do Estado".
_FORTES = (r"Funda[çc][ãa]o|Fundo\s+[ÚU]nico|Junta\s+Comercial|Loteria|Ag[êe]ncia|"
           r"Universidade|Procuradoria\s+Geral|Defensoria|Autarquia|Controladoria|Corpo\s+de\s+Bombeiros|"
           r"Pol[íi]cia\s+(?:Militar|Civil|Penal)|Casa\s+Civil|Gabinete\s+de\s+Seguran[çc]a|"
           r"Gabinete\s+do\s+Governador|Companhia|Empresa|Tribunal|Assembleia")
_FRACOS = r"Departamento|Instituto|Centro|Superintend[êe]ncia\s+Regional"
# Ente exige preposição antes ("do", "da", "no", "pelo"...): sem isso, "Pequenas Empresas" casava como a empresa.
RE_ENTE = re.compile(r"(?<![A-Za-zÀ-ÿ])(?:d[ao]s?|na|no|pelo|pela|ao|à)\s+((?:" + _FORTES + "|" + _FRACOS + r")[^,;]*)", re.I)
RE_SECRETARIA = re.compile(r"(?<![A-Za-zÀ-ÿ])(Secretaria\s+de\s+Estado\s+d[aeo]s?\s+[^,.;]+)", re.I)
_SECRETARIAS_COM_VIRGULA = (
    "Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio, Serviços, Ciência, Tecnologia e Inovação",
    "Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio e Serviços",
    "Secretaria de Estado de Ciência, Tecnologia e Inovação",
    "Secretaria de Estado de Agricultura, Pecuária, Pesca, Abastecimento e Desenvolvimento do Interior",
    "Secretaria de Estado de Agricultura, Pecuária e Abastecimento",
    "Secretaria de Estado de Desenvolvimento Regional do Interior, Pesca e Agricultura Familiar",
    "Secretaria de Estado de Esporte, Lazer e Juventude",
)


def _padrao_do_nome(nome: str) -> str:
    """Casa o nome com qualquer espaçamento (quebra de linha, vírgula colada) e sem diferenciar caixa."""
    return re.escape(nome).replace(r"\ ", r"\s+").replace(r",\s+", r",\s*")


def _sem_exigir_acento(padrao: str) -> str:
    """O Diário às vezes digita sem acento ("Pecuaria"): cada vogal acentuada do padrão aceita também a forma simples."""
    return padrao.translate({ord(a): f"[{s}{a}]" for a, s in zip("áâãéêíóôõúç", "aaaeeiooouc")})


RE_SECRETARIA_COM_VIRGULA = re.compile(
    r"(?<![A-Za-zÀ-ÿ])("
    + _sem_exigir_acento("|".join(_padrao_do_nome(n) for n in _SECRETARIAS_COM_VIRGULA)).replace("Agricultura", "Agr[a-z]{0,2}cultura")
    + ")", re.I)
RE_ENTE_FRACO = re.compile(r"(?:" + _FRACOS + ")", re.I)
# Ente que o Diário escreve sem sigla nem "do Estado" e que é órgão com administração própria (processos SEI-090002).
RE_ENTE_NOMEADO = re.compile(r"Instituto\s+de\s+Seguran[çc]a\s+P[úu]blica", re.I)
# Palavra que, logo antes de "da Polícia Militar...", mostra que o nome é de uma unidade e não do ente.
UNIDADES = {"Colégio", "Batalhão", "Hospital", "Comando", "Academia", "Escola", "Quartel", "Delegacia", "Presídio",
            "Policlínica", "Esquadrão", "Grupamento", "Regimento"}
# "mantidos os demais termos" fecha a retificação: o que vem depois ("ATO DE ... - PUBLICADO ...") é outro ato.
# "anteriormen te" (o PDF parte a palavra) e "em substituição de FULANO, ID ...": o ID depois disso é de outra pessoa.
RE_CORTE_ORGAO = re.compile(
    r"anterior\s*men\s*te|em\s+vaga|vago|[uú]ltimo\s+ocupante|mantid[oa]s?\s+os\s+demais\s+termos|em\s+subst\w{3,12}\s+d[aeo]s?\b", re.I)  # "em substutuição da" (erro de digitação do Diário) também
MAX_TRECHO = 1200


# Grafias que a máscara geral não reconhece e o PDF produz: "FUNCIO-NAL", "FUNCIO_ NAL",
# "FUNCIO NAL", "Nº SEI- 4212...", "Nº DA 5143...". Medidas em 2026: 13 decisões.
# Também o layout partido, em que o PDF mistura o nome ao rótulo: "ID FUNCIONAL Nº ANA CLAUDIA
# 5...4576/1". Até 6 palavras em maiúscula entre o rótulo e o número, sem cabeçalho de tabela.
_PALAVRAS = r"(?-i:(?:(?!CARGO|COMISS|S[ÍI]MBOLO|NOME|SERVIDOR)[A-ZÀ-Ý.'\-]+,?\s+){0,6})"
RE_ID_FROUXO = re.compile(
    r"(ID\.?\s*FUNC(?:IO[-_ ]*)?(?:NAL)?\.?\s*" + _PALAVRAS + r"(?:N\.?\s*[ºo°ª]\.?\W{0,2})?\s*" + _PALAVRAS
    + r"(?:SEI-?\s*|DA\s*)?)(\d[\d.]*\d(?:\s*[-/]\s*\d{1,2})?)(?!\d)", re.I)


RE_NUMERO_ISOLADO = re.compile(r"(?<![\d/.,-])\d{6,9}(?:\s*[-/]\s*\d{1,2})?(?![\d/]|,\d|\.\d)")
# "Fulano, ID 2810962-7, do cargo ...": atos de companhias e autarquias escrevem só "ID", sem "Funcional".
RE_ID_NU = re.compile(r"(\b[Ii][Dd]\.?\s*(?:n[ºo°.]{1,2}\s*)?[:\-]?\s*)(\d[\d.]{4,}\d(?:\s*[-/]\s*[\dX]{1,2})?)(?!\d)")
MAX_DISTANCIA_ID_NU = 80  # "Id. 5173305-6" vale se vier logo depois do nome; mais longe é o Id editorial da matéria
RE_ID_APOS_CABECALHO = re.compile(r"(S[ÍI]MBOLO\s+)(\d{6,9}(?:\s*[-/]\s*\d{1,2})?)", re.I)


# "ANA TESTE, ID de 2026, FUNCIONAL Nº 5...": a data da validade ("a contar de 01 de maio ... de 2026") se enfiou no meio do rótulo.
RE_ID_COM_DATA = re.compile(r"(\bID\.?)\s+de\s+\d{4},\s*(?=FUNC)", re.I)


def normalizar_id(bruto: str) -> str:
    """Só os dígitos: "51703394/1", "5.170.339-41" e "51703394 1" são a mesma chave."""
    return re.sub(r"\D", "", bruto)


def _id_funcional(trecho: str, pessoa: str | None = None) -> str | None:
    """ID funcional da pessoa da decisão: o primeiro ANTES de "anteriormente ocupado por"
    (depois dele é do ocupante anterior, que não é a pessoa desta decisão).

    O "ID n" sem a palavra Funcional é o último recurso e só vale perto do nome da pessoa: a matéria também cita o Id
    editorial do IOERJ ("..., Pág. 35, ID 2717737"), que não é de ninguém."""
    corte = RE_CORTE_ORGAO.search(trecho)
    cabeca = trecho[: corte.start()] if corte else trecho
    # O processo da decisão e o ato seguinte também fecham o trecho: o ID depois de "PROCESSO Nº SEI-..." é de outro ato.
    processo = RE_PROCESSO_NR.search(cabeca)
    cabeca = cabeca[: processo.start()] if processo else cabeca
    cabeca = RE_ID_COM_DATA.sub(r"\1 ", cabeca)
    achado = ID_FUNCIONAL.search(cabeca) or RE_ID_FROUXO.search(cabeca)
    if achado is None:
        nu = RE_ID_NU.search(cabeca)
        if nu:
            fim_nome = cabeca.find(pessoa) + len(pessoa) if pessoa and pessoa in cabeca else None
            limite = (fim_nome + MAX_DISTANCIA_ID_NU) if fim_nome is not None else 200
            achado = nu if nu.start() <= limite else None
    return normalizar_id(achado.group(2)) if achado else None


def _evidencia_mascarada(trecho: str) -> str:
    """A evidência que fica no banco e aparece na tela nunca leva o ID: ele vai em campo próprio."""
    texto = RE_ID_FROUXO.sub(lambda m: m.group(1) + "[ID omitido]", mascarar(trecho)[0] or "")
    # Primeira linha de uma tabela: "ID FUNCIONAL NOME DO SERVIDOR CARGO EM COMISSÃO SÍMBOLO 5...".
    texto = RE_ID_APOS_CABECALHO.sub(lambda m: m.group(1) + "[ID omitido]", texto)
    # Rede de segurança (revisão de 2026-10-20, A1): número isolado de 6 a 9 dígitos é ID ou parecido. Número de
    # processo (SEI-150001/001119/2026) tem barra e não é tocado.
    return RE_NUMERO_ISOLADO.sub("[ID omitido]", texto)
MAX_ORGAO = 150  # o maior órgão verdadeiro visto tem ~110 caracteres
MAX_CARGO = 200  # cargo mais longo é regex que engoliu uma tabela: fica vazio, não truncado


def _espaco(t: str) -> str:
    return re.sub(r"\s+", " ", t).strip()


# Nome em caixa mista ("Vitor de Souza Soares"): usado por companhias e autarquias. SÓ vale quando vem seguido do que
# acompanha uma pessoa (ID, matrícula, CPF, "para", "do cargo"): sem isso, "Diário Oficial" ou um órgão virariam nome.
RE_NOME_MISTO = re.compile(
    r"(?<![A-Za-zÀ-ÿ])[A-ZÀ-Ý][a-zà-ÿ'\-]+(?:\s+(?:de|da|do|das|dos|e|[A-ZÀ-Ý][a-zà-ÿ'\-]+))+"
    r"(?=,?\s*(?:ID\b|Id\b|I\.D\.|matr|CPF|Identidade|para\b|do\s+cargo|da\s+fun))")
# Posto/graduação militar e sigla de tabela: não é nome ("SUBTEN PM", "1º SGT PM"). O nome vem depois do RG.
POSTOS = {"SD", "CB", "SGT", "SUBTEN", "TEN", "CAP", "MAJ", "TC", "CEL", "PM", "BM", "RR", "RG"}
# Palavras em Title Case que nunca começam um nome de pessoa.
NAO_NOME_MISTO = {"rio", "janeiro", "estado", "secretaria", "processo", "decreto", "portaria", "governador", "presidente",
                  "diretor", "diretora", "secretário", "secretária", "ato", "art", "diário", "oficial", "professor",
                  "assessor", "assistente", "coordenador", "superintendente", "gerente", "chefe", "ajudante", "fundação",
                  "instituto", "departamento", "universidade", "companhia", "empresa", "gabinete", "casa", "civil",
                  "concurso", "público", "publico", "edital", "candidatos", "candidato"}


def _nome_misto(texto: str) -> str | None:
    palavras = texto.split()
    while palavras and palavras[-1].lower() in {c.lower() for c in CONECTORES}:
        palavras.pop()
    if not 2 <= len(palavras) <= MAX_PALAVRAS_NOME - 1 or palavras[0].lower() in {c.lower() for c in CONECTORES}:
        return None
    if {p.lower() for p in palavras} & NAO_NOME_MISTO:
        return None
    return " ".join(palavras)


def _pessoa(trecho: str) -> str | None:
    """Primeiro nome de pessoa depois do verbo: em caixa alta, ou em caixa mista seguido de ID/matrícula/CPF.

    Vale o que aparece PRIMEIRO no texto. Caixa alta que parece nome mas não é (título, tabela, posto militar, nome
    partido pelo layout) devolve vazio: a pessoa fica pendente em vez de ficar errada. O ocupante anterior nunca é a
    pessoa da decisão: o que vem depois de "anteriormente ocupado por" não é lido."""
    corte = RE_OCUPANTE_ANTERIOR.search(trecho)
    if corte:
        trecho = trecho[: corte.start()]
    achados = [(m.start(), "alta", m) for m in RE_NOME.finditer(trecho)]
    achados += [(m.start(), "mista", m) for m in RE_NOME_MISTO.finditer(trecho)]
    for _, tipo, m in sorted(achados, key=lambda t: t[0]):
        if tipo == "mista":
            nome = _nome_misto(m.group(0))
            if nome:
                return nome
            continue
        palavras = m.group(0).split()
        if len(palavras) > 1 and palavras[-1] == "D" and trecho[m.end():m.end() + 2] == ".O":
            palavras.pop()  # o "D" de "D.O." (Diário Oficial), que o layout cola ao nome
        for i, w in enumerate(palavras):
            if i >= 1 and (w in NAO_NOME or w in FRAGMENTOS_DE_ROTULO):
                palavras = palavras[:i]  # "SAAD ID FUNCIONAL N": o nome acaba antes do rótulo (o "N" é do "Nº")
                break
        while palavras and (palavras[-1] in NAO_NOME or palavras[-1] in CONECTORES or palavras[-1] == "N"):
            palavras.pop()  # o "N" solto é do "Nº"
        if palavras:
            palavras[-1] = palavras[-1].rstrip("-")  # "AZEREDO- ID. Funcional": o hífen é separador, não parte do nome
        if palavras and (palavras[0] in NAO_NOME or palavras[0] in FRAGMENTOS_DE_ROTULO):
            continue
        if POSTOS & set(palavras):
            continue  # posto militar capturado como pessoa
        if len(palavras) >= 2:
            # Não é pessoa, ou é um nome partido pelo layout de duas colunas do PDF
            # ("DE SOUZA COUTINHO, ID FUNCIONAL Nº CASSIA MARIA ..."): para aqui, sem
            # tentar a próxima corrida de maiúsculas, que seria um nome incompleto.
            if palavras[0] in CONECTORES or len(palavras) > MAX_PALAVRAS_NOME or PALAVRAS_DE_TITULO & set(palavras):
                return None
            return " ".join(palavras)
    return None


_CAPS = r"(?-i:[A-ZÀ-Ý][A-ZÀ-Ý'\-]*)"
_NUM_ID = r"(\d[\d.]*\d(?:\s*[-/]\s*[\dX]{1,2})?)(?!\d)"
_NUMERO = r"(?:N\.?\s*[ºo°ª]\.?\s*)?"
# O layout de duas colunas do PDF parte o nome em volta do rótulo: "REIS, ID FUNCIONAL Nº CHARLYE CORREA DOS 50003399/13"
# (nome certo: CHARLYE CORREA DOS REIS). O sobrenome fica antes do rótulo e o começo depois.
RE_PARTIDO_DENTRO = re.compile(
    r"((?:" + _CAPS + r"\s+)*" + _CAPS + r"),\s*ID\.?\s*FUNCIONAL\.?\s*" + _NUMERO + r"((?:" + _CAPS + r"\s+){1,6})" + _NUM_ID)
# Mesmo layout, mas o verbo cai no meio do rótulo: "SILVA, ID FUNCIONAL Nº [NOMEAR] ANDRE GOMES DA 50232690/1". O trecho da
# decisão começa no verbo, então o sobrenome está no fim do texto que vem ANTES dele.
RE_PARTIDO_ANTES = re.compile(
    r"((?:" + _CAPS + r"\s+)*" + _CAPS + r"),\s*(?:[A-Za-zÀ-ÿ ]{3,40},\s*)?ID\.?\s*FUNCIONAL\.?\s*" + _NUMERO + r"$",
    re.I)  # "SILVA, Enfermeira, ID Funcional nº [NOMEIA] DEISE DA 2040..." (o nome continua só em maiúsculas: _CAPS é (?-i:))
RE_PARTIDO_DEPOIS = re.compile(r"^\s*((?:" + _CAPS + r"\s+){1,6})" + _NUMERO + _NUM_ID)
# Variante do mesmo layout (Rodada 5, 20 itens no sorteio do v5): o sobrenome e o COMEÇO do rótulo vêm antes do verbo e o resto
# do rótulo vem depois do prenome: "SOUZA LIMA, ID FUN- NOMEAR ALICE TESTE CIONAL Nº 44006080/1" (nome certo: ALICE TESTE SOUZA LIMA).
RE_PARTIDO_ANTES_ROTULO = re.compile(r"((?:" + _CAPS + r"\s+)*" + _CAPS + r"),\s*ID\.?(?:\s*FUN(?:CIO)?-?)?$")
RE_PARTIDO_DEPOIS_ROTULO = re.compile(r"^\s*((?:" + _CAPS + r"\s+){1,6}?)(?:FUNCIONAL|CIONAL|NAL)\b\.?\s*" + _NUMERO + _NUM_ID)
# E a variante em que o sobrenome e o rótulo inteiro, com o ID, vêm antes do verbo: "CORREA, ID FUNCIONAL Nº 51110059, NOMEAR DEUSIMAR para exercer".
RE_PARTIDO_ANTES_COM_ID = re.compile(r"((?:" + _CAPS + r"\s+)*" + _CAPS + r"),\s*ID\.?\s*FUNCIONAL\.?\s*" + _NUMERO + _NUM_ID + r",?$")
RE_PARTIDO_DEPOIS_PARA = re.compile(r"^\s*((?:" + _CAPS + r"\s+){1,6})(?=para\b)")


def _nome_partido(corpo: str, antes: str) -> tuple[str, str] | None:
    """(nome, id) quando o layout partiu o nome em volta do rótulo "ID FUNCIONAL", ou None.

    `corpo` é o trecho da decisão sem o verbo; `antes` é o texto que vem logo antes dele. Só olha a parte própria da
    decisão (antes de "anteriormente ocupado por"), porque o ocupante anterior também pode estar partido."""
    fim = RE_FIM_DA_DECISAO.search(corpo)
    propria = corpo[: fim.start()] if fim else corpo
    pedacos = None
    m = RE_PARTIDO_DENTRO.search(propria)
    if m:
        pedacos = (m.group(2), m.group(1), m.group(3))
    else:
        a, d = RE_PARTIDO_ANTES.search(antes.rstrip() if antes else ""), RE_PARTIDO_DEPOIS.search(propria)
        if a and d:
            pedacos = (d.group(1), a.group(1), d.group(2))
        else:
            a, d = RE_PARTIDO_ANTES_ROTULO.search(antes.rstrip() if antes else ""), RE_PARTIDO_DEPOIS_ROTULO.search(propria)
            if a and d:
                pedacos = (d.group(1), a.group(1), d.group(2))
            else:
                a, d = RE_PARTIDO_ANTES_COM_ID.search(antes.rstrip() if antes else ""), RE_PARTIDO_DEPOIS_PARA.search(propria)
                if a and d:
                    pedacos = (d.group(1), a.group(1), a.group(2))
    if not pedacos:
        return None
    inicio, sobrenome, numero = pedacos
    palavras = inicio.split() + sobrenome.split()
    if (len(palavras) > MAX_PALAVRAS_NOME or len(palavras) < 2 or NAO_NOME & set(palavras)
            or PALAVRAS_DE_TITULO & set(palavras) or POSTOS & set(palavras) or palavras[0] in CONECTORES):
        return None
    return " ".join(palavras), normalizar_id(numero)


# "TORNAR INSUBSISTENTE o ato ..., que tornou sem efeito a nomeação de FULANO": anula uma anulação, o contrário de "sem efeito".
RE_ANULA_ANULACAO = re.compile(r"\bque\s+torn(?:ou|aram)\s+(?:sem\s+efeito|insubsistente|nul[ao])", re.I)
# O layout de duas colunas parte o nome em volta de "publicado no ... D.O. de ..., que nomeou ...":
#   "publicado no CRISTIANE TESTE DE D.O. de 24/03/2026, que nomeou AZEVEDO para exercer"
#   "publicado nomeou JULIA TESTE PITZ no D.O. de 21/09/2026, que PINHEIRO, ID FUNCIONAL Nº ..."
_RESTO_DO_NOME = r"((?:" + _CAPS + r"\s+)*" + _CAPS + r")(?=,\s*ID\b|\s+para\b|,\s*do\s+cargo)"
_DO_DATA = r"D\.\s?O\.\s+de\s+[\d/.]+,\s*que\s+"
RE_SEM_EFEITO_NOME_ANTES_DO_DO = re.compile(r"publicado\s+no\s+((?:" + _CAPS + r"\s+)+)" + _DO_DATA + r"(?:nomeou|exonerou)\s+" + _RESTO_DO_NOME)
RE_SEM_EFEITO_NOME_NO_MEIO = re.compile(r"publicado\s+(?:nomeou|exonerou)\s+((?:" + _CAPS + r"\s+)+)no\s+" + _DO_DATA + _RESTO_DO_NOME)


def _nome_do_sem_efeito(corpo: str) -> str | None:
    for rx in (RE_SEM_EFEITO_NOME_ANTES_DO_DO, RE_SEM_EFEITO_NOME_NO_MEIO):
        m = rx.search(corpo)
        if m:
            palavras = (m.group(1) + " " + m.group(2)).split()
            if 2 <= len(palavras) <= MAX_PALAVRAS_NOME and not (NAO_NOME | PALAVRAS_DE_TITULO | POSTOS) & set(palavras):
                return " ".join(palavras)
    return None


def unificar_orgaos(lista: list[dict]) -> list[dict]:
    """O PDF hifeniza palavra na quebra de linha ("Secretaria de Estado de Cul-tura"): vale a forma sem hífen quando ela é
    a mais frequente do lote (e aparece mais de uma vez). Hífen de verdade ("Rio-Niterói") não muda: a forma sem hífen não existe."""
    freq = collections.Counter(c["orgao_cargo"] for c in lista if c.get("orgao_cargo"))
    for c in lista:
        o = c.get("orgao_cargo")
        if not o or "-" not in o:
            continue
        junto = re.sub(r"(?<=[a-zà-ÿ])-(?=[a-zà-ÿ])", "", o)
        if junto != o and freq[junto] >= 2 and freq[junto] > freq[o]:
            c["orgao_cargo"] = junto
    return lista


def _orgao_do_cargo(trecho: str) -> str | None:
    """Órgão a que o cargo pertence, pela HIERARQUIA e não pela ordem no texto.

    1. Ente vinculado (autarquia, fundação, universidade, junta, instituto/departamento com sigla...) vale mais que a
       secretaria que o supervisiona: "do Instituto X - INEA, da Secretaria de Estado do Ambiente" é do INEA.
    2. Entre entes, vale o último citado antes de "anteriormente ocupado por" / "em vaga".
    3. Unidade de lotação nunca é órgão ("lotação no Departamento de Letras - ILE" é da universidade).
    4. Sem ente, vale a última Secretaria de Estado (as de nome com vírgula vêm inteiras, de lista).
    5. Ente só conta com preposição antes ("Gerência de Micro e Pequenas Empresas" não é a empresa).
    Nome acima de MAX_ORGAO é regex que engoliu texto: fica vazio, não truncado."""
    corte = RE_CORTE_ORGAO.search(trecho)
    cabeca = trecho[: corte.start()] if corte else trecho
    # O processo da decisão ("Processo nº SEI-..."), não o "Processo Administrativo Disciplinar" do nome da comissão.
    cabeca = re.sub(r"\s+(?:Processo\s+(?:n|SEI)|Proc\.\s).*$", "", cabeca, flags=re.I)

    def limpo(bruto: str) -> str:
        # O PDF hifeniza no meio da palavra ("Inte-- resse"): junta antes de cortar.
        bruto = re.sub(r"(?<=[a-zà-ÿ])-{1,2}\s+(?=[a-zà-ÿ])", "", bruto)
        # corta sigla e lista de anexo grudadas ("... Gestão - SEPLAG: a) membro"), ponto final e data
        nome = _espaco(re.split(r"\s+-\s+|:|\.\s+[A-Z]|\s+a\s+contar|\s+\*|,?\s+sem\s+aumento\s+de\s+despesa", bruto)[0]).rstrip(" .")
        # "da Secretaria de Estado da Casa Civil" casa só em "da Casa Civil": o nome é o inteiro, não o ente curto.
        if nome.lower() == "casa civil" and re.search(r"Secretaria\s+de\s+Estado\s+da\s+Casa\s+Civil", cabeca, re.I):
            return "Secretaria de Estado da Casa Civil"
        return nome

    secretarias = {m.start(1): m.group(1) for m in RE_SECRETARIA.finditer(cabeca)}
    secretarias.update({m.start(1): m.group(1) for m in RE_SECRETARIA_COM_VIRGULA.finditer(cabeca)})  # nome inteiro vence
    entes = {}
    for m in RE_ENTE.finditer(cabeca):
        pos, bruto = m.start(1), m.group(1)
        antes = re.search(r"([A-Za-zÀ-ÿ]+)\s*$", cabeca[: m.start()])
        if antes and antes.group(1) in UNIDADES:
            continue  # "Colégio da Polícia Militar de Duque de Caxias" é uma unidade, não a corporação
        if RE_ENTE_FRACO.match(bruto) and not RE_ENTE_NOMEADO.match(bruto):
            lotacao = re.search(r"lota", cabeca[max(0, pos - 25):pos], re.I)
            if lotacao or not (re.search(r"\s-\s+[A-ZÀ-Ý]{2,}", bruto) or re.search(r"do\s+Estado", bruto)):
                continue
        entes[pos] = bruto
    for grupo in (entes, secretarias):
        for pos in sorted(grupo, reverse=True):
            nome = limpo(grupo[pos])
            if nome and len(nome) <= MAX_ORGAO:
                return nome
    return None


def _chave(m: dict, ordem: int, tipo: str, pessoa: str | None, trecho: str) -> str:
    base = f"{m['id_ioerj']}|{ordem}|{tipo}|{pessoa or ''}|{trecho}"
    return hashlib.sha1(base.encode("utf-8")).hexdigest()


def candidatos(materia: dict) -> list[dict]:
    """Decisões candidatas de uma matéria (um registro do `doerj_extrair`)."""
    texto = _espaco(materia["texto"])
    # Cada marcador abre uma decisão, e a anterior termina nele. Em (posição,
    # chave do tipo, quanto pular do início do trecho). Mesma posição: vale o
    # primeiro, e a caixa alta vem antes da forma solta.
    achados = []
    for rx in (RE_VERBO, RE_VERBO_INICIAL):
        achados += [(m.start(1), m.group(1).upper(), len(m.group(1))) for m in rx.finditer(texto)]
    for rx in (RE_COLETIVA, RE_RETIFICA):
        achados += [(m.start(), m.group(1).upper(), len(m.group(0))) for m in rx.finditer(texto)]
    achados += [(m.start(), "SEM_EFEITO", len(m.group(0))) for m in RE_TORNA.finditer(texto)]
    achados += [(m.start(), "RETIFICADA", len(m.group(0))) for m in RE_RETIFICADA.finditer(texto)]
    # O "ato que exonerou" que aparece DENTRO de um "tornar sem efeito" ou "fica retificada" é a mesma decisão: não abre outra.
    cobertas = ([(m.start(), m.start() + 320) for m in RE_TORNA.finditer(texto)]
                + [(m.start(), m.start() + 240) for m in RE_RETIFICADA.finditer(texto)])
    posicoes_retifica = {m.start() for m in RE_RETIFICA.finditer(texto)}
    achados = [a for a in achados if not (a[0] in posicoes_retifica and any(i < a[0] <= f for i, f in cobertas))]
    achados += [(m.start(1), "LEIA_" + m.group(1).upper(), len(m.group(1))) for m in RE_LEIA_SE.finditer(texto)]
    achados += [(m.start(), "APOSTILA", len(m.group(0))) for m in RE_APOSTILA.finditer(texto)]
    marcas, ocupado = [], set()
    for pos, chave_tipo, pular in sorted(achados, key=lambda t: t[0]):
        if pos not in ocupado:
            ocupado.add(pos)
            marcas.append((pos, chave_tipo, pular))
    saida = []
    for i, (inicio, palavra, pular) in enumerate(marcas):
        fim = marcas[i + 1][0] if i + 1 < len(marcas) else len(texto)
        trecho = texto[inicio:fim][:MAX_TRECHO]
        nova = RE_NOVA_PORTARIA.search(trecho, pular)
        if nova:
            trecho = trecho[: nova.start()]  # a portaria seguinte (sem verbo de decisão no cabeçalho) é de outra decisão
        corpo = trecho[pular:]
        if corpo.strip(" ,.") in ("", "E"):  # título "EXONERA E NOMEIA ...", não decisão
            continue
        tipo = VERBOS[palavra]
        errata = bool(RE_ERRATA.search(trecho))
        if errata or (palavra == "SEM_EFEITO" and RE_ANULA_ANULACAO.search(trecho)):
            tipo = "retificacao"  # "Onde se lê ... Leia-se ...": corrige um ato. "Tornar insubsistente o ato que tornou sem efeito" também: o ato volta a valer
        pessoa = _pessoa(corpo)
        if palavra == "SEM_EFEITO":
            pessoa = _nome_do_sem_efeito(corpo) or pessoa
        partido = None
        if palavra in ("NOMEAR", "NOMEIA", "EXONERAR", "EXONERA"):
            partido = _nome_partido(corpo, texto[max(0, inicio - 120):inicio])
        if partido:
            pessoa = partido[0]
        lista = pessoa is not None and _e_lista(trecho)
        if lista:
            pessoa = None  # não atribuir à primeira linha da tabela o que é de várias pessoas
        if palavra in ("NOMEAR", "NOMEIA", "EXONERAR", "EXONERA") and pessoa is None and RE_EMENTA.search(trecho[:400]):
            continue  # título: a decisão de verdade vem no artigo e gera o seu próprio candidato
        if palavra in ("NOMEAR", "NOMEIA") and RE_NAO_PROVIMENTO.search(trecho[:300]) and not RE_CARGO_COM_SIMBOLO.search(trecho[:300]):
            continue  # equipe de apoio, comissão, conselho, fiscal: designação, não provimento de cargo
        coletiva = bool(RE_COLETIVA.search(trecho))
        pendencia = None
        if palavra == "APOSTILA":
            pessoa, pendencia = None, "anexo"
        elif coletiva or lista or (pessoa is None and (RE_ANEXO.search(trecho) or RE_TABELA_PROPRIA.search(_propria(trecho)))):
            pessoa, pendencia = None, "anexo"
        elif pessoa is None:
            pendencia = "pessoa"
        simbolo = RE_SIMBOLO.search(trecho) or RE_SIMBOLO_SOLTO.search(trecho)
        cargo_txt = None if errata else _cargo(trecho, pessoa)  # o cargo englobaria o "Onde se lê" e o "Leia-se"
        saida.append({
            "chave": _chave(materia, i, tipo, pessoa, trecho),
            "id_ioerj": materia["id_ioerj"],
            "data_pub": materia["data_pub"],
            "pagina_materia": materia.get("pagina"),
            "ordem": i,
            "tipo": tipo,
            "pessoa": pessoa,
            "cargo": cargo_txt if cargo_txt and len(cargo_txt) <= MAX_CARGO else None,
            "simbolo": simbolo.group(1).upper() if simbolo else None,
            "orgao_publica": materia.get("orgao"),
            "orgao_cargo": _orgao_do_cargo(trecho),
            "transferencia": bool(re.search(r"transfer[êe]ncia", trecho, re.I)),
            "pendencia": pendencia,
            "id_funcional": None if palavra == "APOSTILA" or coletiva or lista else (partido[1] if partido else _id_funcional(trecho, pessoa)),
            # A evidência guardada e mostrada continua mascarada: o ID vai no campo próprio.
            "evidencia": _evidencia_mascarada(trecho),
        })
    # Retificação de decreto cujo anexo é uma tabela de servidores ("Onde se lê: ...
    # NOME DO SERVIDOR ..."): não tem verbo de decisão, mas muda quem foi nomeado ou
    # exonerado pelo decreto. Um candidato, sem pessoa, para o revisor ligar ao original.
    if RE_RETIFICACAO_DE_DECRETO.search(texto[:500]) and RE_TABELA_DE_SERVIDORES.search(texto):
        trecho = texto[:MAX_TRECHO]
        ordem = len(saida)
        saida.append({
            "chave": _chave(materia, ordem, "retificacao", None, trecho),
            "id_ioerj": materia["id_ioerj"], "data_pub": materia["data_pub"],
            "pagina_materia": materia.get("pagina"), "ordem": ordem, "tipo": "retificacao",
            "pessoa": None, "cargo": None, "simbolo": None, "orgao_publica": materia.get("orgao"),
            "orgao_cargo": None, "transferencia": False, "pendencia": "anexo", "id_funcional": None,
            "evidencia": _evidencia_mascarada(trecho),
        })
    return saida


def _sem_acento(s: str) -> str:
    return "".join(c for c in unicodedata.normalize("NFD", s.upper()) if unicodedata.category(c) != "Mn")


def unificar_nomes_por_id(lista: list[dict]) -> list[dict]:
    """Corrige a ORDEM das palavras do nome pela mesma pessoa (mesmo ID) escrita limpa em outro ato.

    O layout de duas colunas às vezes enfia as palavras do meio do nome depois do rótulo ("RAMON DE SOUSA, ID FUNCIONAL
    Nº JESUS PINTO": o nome é RAMON JESUS PINTO DE SOUSA), e só o resto do Diário diz a ordem certa. Só troca quando as
    palavras são as mesmas (sem acento) e a outra forma é mais frequente: nome diferente nunca é substituído."""
    por_id: dict[str, collections.Counter] = collections.defaultdict(collections.Counter)
    for c in lista:
        if c.get("pessoa") and c.get("id_funcional"):
            por_id[c["id_funcional"]][c["pessoa"]] += 1
    for c in lista:
        p, i = c.get("pessoa"), c.get("id_funcional")
        if not p or not i:
            continue
        palavras = sorted(_sem_acento(p).split())
        # Nome truncado (o layout perdeu o sobrenome): vale o mais completo do mesmo ID, que traz todas as palavras e mais algumas.
        completos = [(n, k) for n, k in por_id[i].items()
                     if n != p and len(palavras) < len(n.split()) <= MAX_PALAVRAS_NOME
                     and not (collections.Counter(palavras) - collections.Counter(_sem_acento(n).split()))]
        if completos:
            c["pessoa"] = max(completos, key=lambda t: (t[1], len(t[0])))[0]
            continue
        iguais = [(n, k) for n, k in por_id[i].items() if n != p and sorted(_sem_acento(n).split()) == palavras]
        if iguais:
            melhor, vezes = max(iguais, key=lambda t: t[1])
            if vezes > por_id[i][p]:
                c["pessoa"] = melhor
    return lista


COLUNAS = ("chave", "id_ioerj", "data_pub", "pagina_materia", "ordem", "tipo", "pessoa",
           "cargo", "simbolo", "orgao_publica", "orgao_cargo", "transferencia",
           "pendencia", "id_funcional", "evidencia")


def gravar(candidatos_: list[dict]) -> tuple[int, int]:
    """Grava no banco (ligação pelo ambiente, como `doerj_carregar`).

    Idempotente: `ON DUPLICATE KEY UPDATE id = id` não toca linha existente, então
    reimportar nunca sobrescreve uma conferência. Evidência que mudou gera chave
    nova (candidato novo); marcar a antiga como substituída é da Fase 2.
    Devolve (novos, já existentes).
    """
    from doerj_carregar import ligar

    sql = (f"INSERT INTO pessoal_decisao ({', '.join(COLUNAS)}) "
           f"VALUES ({', '.join(['%s'] * len(COLUNAS))}) ON DUPLICATE KEY UPDATE id = id")
    conexao = ligar()
    try:
        with conexao.cursor() as cur:
            novos = sum(cur.execute(sql, [c[k] for k in COLUNAS]) == 1 for c in candidatos_)
        conexao.commit()
    finally:
        conexao.close()
    return novos, len(candidatos_) - novos


def main() -> int:
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    from doerj_extrair import extrair  # import tardio: fitz só é preciso aqui

    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("origem", type=Path, help="PDF, pasta com PDFs ou um .jsonl de candidatos já extraídos")
    p.add_argument("-o", "--saida", type=Path, default=Path("dados/pessoal-candidatos.jsonl"))
    p.add_argument("--gravar", action="store_true", help="grava também no banco (DOERJ_*)")
    a = p.parse_args()
    if a.origem.suffix == ".jsonl":
        # Já extraído, sem reler os PDFs: ou matérias (têm "texto") ou candidatos prontos.
        lidos = [json.loads(linha) for linha in a.origem.open(encoding="utf-8")]
        if lidos and "texto" in lidos[0]:
            lidos = unificar_orgaos(unificar_nomes_por_id([c for m in lidos for c in candidatos(m)]))
            a.saida.parent.mkdir(parents=True, exist_ok=True)
            a.saida.write_text("".join(json.dumps(c, ensure_ascii=False) + "\n" for c in lidos), encoding="utf-8")
        msg = f"{len(lidos)} candidatos de {a.origem}"
        if a.gravar:
            novos, existentes = gravar(lidos)
            msg += f"; banco: {novos} novos, {existentes} já existiam"
        print(msg)
        return 0
    pdfs = [a.origem] if a.origem.is_file() else sorted(a.origem.rglob("*.pdf"))
    todos = []
    a.saida.parent.mkdir(parents=True, exist_ok=True)
    for pdf in pdfs:
        for m in extrair(pdf, manter_id_funcional=True):
            todos.extend(candidatos(m))
    unificar_orgaos(unificar_nomes_por_id(todos))
    total = len(todos)
    a.saida.write_text("".join(json.dumps(c, ensure_ascii=False) + "\n" for c in todos), encoding="utf-8")
    print(f"{len(pdfs)} PDFs, {total} candidatos -> {a.saida}")
    if a.gravar:
        novos, existentes = gravar(todos)
        print(f"banco: {novos} novos, {existentes} já existiam")
    return 0


if __name__ == "__main__":
    sys.exit(main())
