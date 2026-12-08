"""Tira CPF e documento de identidade do texto, antes de ele chegar ao banco.

Usado pelo `doerj_extrair.py`. Não é biblioteca geral: resolve o caso deste
projeto, que é publicar Diário Oficial sem republicar documento de pessoa.


POR QUE MASCARAR, SE A FONTE É PÚBLICA

O Diário é publicação oficial e o CPF está lá, à vista. A diferença é o que
acontece depois: um PDF por dia, que exige saber a data, é uma coisa. Um acervo
de anos, com busca por texto, é outra — o mesmo dado passa a permitir montar o
histórico de uma pessoa em segundos.

A LGPD trata dessa diferença. Publicidade legal não autoriza reuso ilimitado, e
tratamento de dado pessoal precisa de finalidade. A finalidade deste projeto é
transparência sobre **o que o Estado decidiu e gastou** — e para isso o CPF de
ninguém é necessário.

O nome do servidor fica. Nomeação, exoneração e designação são atos públicos, e
esconder o nome esvaziaria a transparência que motiva o projeto. O que sai é o
documento, que não acrescenta nada à fiscalização e acrescenta tudo ao risco.

O próprio IOERJ já publica CPF parcialmente mascarado em parte dos atos —
`041.XXX.127-96`. Mascarar por completo segue a mesma direção, e vai um passo
além.


ONDE O MASCARAMENTO ACONTECE, E POR QUE ALI

Na extração, antes de gravar o JSONL. O banco nunca vê o número.

É diferente de mascarar na tela. Mascarar na tela deixa o dado no banco, no
backup e no dump — e basta uma consulta mal feita, um relatório exportado ou um
vazamento de base para ele reaparecer. O que não se guarda não vaza.

O PDF original continua no IOERJ, com tudo. Quem tiver necessidade legítima e
base legal vai à fonte.
"""

from __future__ import annotations

import re

# "123.456.789-01", e também "041.XXX.127-96", que é como o próprio IOERJ
# publica parte dos CPFs. Mascarado pela metade ainda é dado pessoal: com o
# nome ao lado, os dígitos que sobram bastam para confirmar de quem se trata.
CPF_FORMATADO = re.compile(
    # O verificador aceita três algarismos: o Diário publica "757-572" por erro
    # de digitação, e o número continua sendo de alguém.
    r"(?<![\dX*.])([\dX*]{3})\.([\dX*]{3})\.([\dX*]{3})-([\dX*]{2,3})",
    re.I,
)

# CPF grudado no que vem antes: outro CPF ("154-15764.022.907-34") ou o número
# da linha de uma tabela ("1098.970.000-00"). Roda depois do CPF_FORMATADO, que
# já trocou o primeiro por asteriscos.
CPF_COLADO = re.compile(r"(?<=[\d*])\d{1,3}\.\d{3}\.\d{3}-\d{2}(?!\d)")

# Onze dígitos seguidos podem ser CPF, mas também número de processo, matrícula
# ou telefone. Só o dígito verificador separa os dois, e é o que usamos.
ONZE_DIGITOS = re.compile(r"(?<!\d)(\d{11})(?!\d)")

# "RG nº 12.345.678-9", "RG 32.183 CBMERJ"
RG = re.compile(r"\b(RG|R\.G\.|IDENTIDADE)\s*n?[ºo°.]?\s*([\d][\d\.\-/]{4,})", re.I)

# ID funcional do servidor (DP-16, decidido em 2026-09-27: mascarar). O nome e
# o cargo ficam, porque são o ato público; o número é chave para cruzar a pessoa
# entre bases. Grafias medidas no acervo: "ID Funcional nº 4189721-8",
# "ID FUNCIONAL Nº 50987313/2" (às vezes com quebra de linha antes do número),
# "Id. Funcional n.º 4.189.721-8", "ID FUNC.:", "Id Func", "Identidade
# funcional", com ou sem ":". O verificador vem depois de "-" ou "/".
ID_FUNCIONAL = re.compile(
    # Sem \b antes de "ID": o PDF às vezes cola a etiqueta no nome ("LimaID").
    # "FUNC\w*" cobre os erros de digitação medidos ("Funciona", "FUNCIOAL").
    r"((?:ID|IDENTIDADE|I\.D)\.?\s*FUNC[A-Z]*(?:-\s*NAL)?\.?(?:\s*(?:N(?:\.\s*[ºo°]?|\s*[ºo°])|[º°])\.?)?\s*[:\-]?\s*(?:ID\s*)?)"
    r"(\d[\d.]*\d(?:\s*[-/]\s*[\dX]{1,2})?)(?!\d)",
    re.I,
)

# ponytail: tabela em que "Id. Funcional" é cabeçalho de coluna e os números vêm
# nas linhas de baixo não é pega — ~300 de ~36 mil ocorrências medidas em
# jun-set/2026. Pegar exige ler a estrutura da tabela.

# "Id:" solto no corpo também é ID funcional quando tem verificador ou oito
# algarismos. Sem isso, é o Id editorial do IOERJ (seis ou sete algarismos)
# citando outra publicação, e fica.
ID_SOLTO = re.compile(r"\b(Id:\s*)(\d{5,9}\s*-\s*[\dX]|\d{8,9})(?!\d)", re.I)

# "ID 2810962-7" sem a palavra Funcional (atos de companhias e autarquias). Mesmo critério do ID_SOLTO: só com dígito
# verificador ou 8+ algarismos, para não tocar número editorial curto.
ID_NU = re.compile(r"(\bID\.?\s*(?:n[ºo°.]*\s*)?[:\-]?\s*)(\d{5,9}\s*[-/]\s*[\dX]|\d{8,9})(?!\d)", re.I)

# Rótulo PARTIDO pelo layout de colunas do PDF, que enfia outra coisa entre "ID" e "FUNCIONAL" ("ID de 2026,
# FUNCIONAL Nº 5098..."). Achado na revisão de segurança de 2026-10-20: a regra acima exige as duas palavras juntas
# e deixava o número passar. Só mascara o número que vem DEPOIS de "FUNC...".
ID_FUNCIONAL_PARTIDO = re.compile(
    r"((?:ID|IDENTIDADE)\b[^\n]{0,30}?FUNC[A-Z]*\.?(?:\s*(?:N(?:\.\s*[ºo°]?|\s*[ºo°])|[º°])\.?)?\s*[:\-]?\s*)"
    r"(\d[\d.]*\d(?:\s*[-/]\s*[\dX]{1,2})?)(?!\d)",
    re.I,
)
# "Funcional nº 4189721-8" sem o "ID". Exige o dígito verificador (-8 ou /2), que é o que distingue ID de matrícula.
FUNCIONAL_SEM_ID = re.compile(
    r"(\bFUNCIONAL\s*(?:N[ºo°.]*\s*)?[:\-]?\s*)(\d[\d.]*\d\s*[-/]\s*[\dX]{1,2})(?!\d)",
    re.I,
)

# Rodada 3 (revisão 5b, 2026-10-21): layouts que deixavam o ID passar. Todos exigem uma marca de que é ID de servidor
# ("nº", dois-pontos em maiúsculas, "Matrícula/ID", "identificação funcional"), porque o Id editorial do IOERJ
# ("Id: 2705778"), o número de portaria e o de processo têm o mesmo tamanho e ficam.
_NUM_ID = r"(\d{6,9}(?:\s*[-/]\s*[\dX]{1,2})?)(?!\d)"
ID_COM_NUMERO = re.compile(r"(\b[Ii][Dd]\.?\s*[Nn][ºo°.]{1,2}\s*:?\s*)" + _NUM_ID)          # "ID nº 2810962"
ID_DOIS_PONTOS = re.compile(r"(\bID\s*:\s*)" + _NUM_ID.replace("{6,9}", "{7,9}"))             # "ID: 2810962" (só maiúsculas e 7+ dígitos: "Id:" é o editorial e "ID: 111955" é código de item de compra)
MATRICULA_ID = re.compile(r"(\bMatr[íi]cula\s*/\s*ID\s*[:\-]?\s*)" + _NUM_ID, re.I)         # "Matrícula/ID 2810962"
FUNCIONAL_COM_NUMERO = re.compile(r"(\bFuncional\s*[Nn][ºo°.]{1,2}\s*)" + _NUM_ID, re.I)       # "Funcional nº 2810962"
IDENTIFICACAO_FUNCIONAL = re.compile(r"(\bIDENTIFICA[ÇC][ÃA]O\s+FUNCIONAL\s*(?:[Nn][ºo°.]{1,2})?\s*[:\-]?\s*)" + _NUM_ID, re.I)
LAYOUTS_DE_ID_RODADA3 = (ID_COM_NUMERO, ID_DOIS_PONTOS, MATRICULA_ID, FUNCIONAL_COM_NUMERO, IDENTIFICACAO_FUNCIONAL)
# Rodada 4 (dump público de 2026-10-22: 608 ocorrências ainda sem máscara, em 1,36 milhão mascaradas). Pontuação entre o rótulo e o número:
# "Id. Funcional, 2810962-1", "ID Funcional nº nº 2810962-1", "ID. Funcional: nº 28109621", "-ID Funcional- nº 2810962-1",
# "Id Funcional ; 2810962-1", "ID. Funcional de nº 28109621", "Funcional nº:: 28109621", e o número com pontos (2.810.962-1).
_NUM_ID_R4 = r"(\d{6,10}(?:\s*[-/]\s*[\dX]{1,2})?|\d{1,3}(?:\.\d{3}){1,2}(?:\s*[-/]\s*[\dX]{1,2})?)(?!\d)"
ID_FUNCIONAL_PONTUADO = re.compile(
    r"(\b(?:ID|IDENTIDADE|I\.D)\.?\s*[-–]?\s*FUNC[A-Z]*\.?\s*(?:[-–:;,/_.]\s*)*(?:correto\s+[ée]\s+)?(?:mat\.\s*)?"
    # "nª", "n?º", "nÚ", "n§", "np", "ri °" são o "nº" que o PDF estragou; "para" e "e" ("fica retificado o ID Funcional para 2810962-1").
    r"(?:(?:de|para|e)\s+)?(?:(?:[NM][^\s\d]{0,2}\.?\s*[ºo°]?|[º°]|ri\s*°)\.?\s*[:;,]*\s*){0,3}[-–:;,/_.]*\s*(?:é\s+|CBMERJ\s+|[a-zà-ÿ]{1,2}\s*)?)" + _NUM_ID_R4,
    re.I,
)
LAYOUTS_DE_ID_RODADA3 = LAYOUTS_DE_ID_RODADA3 + (ID_FUNCIONAL_PONTUADO,)

# Auto de infração traz nome, CPF e **endereço de casa** de um particular.
#
# O endereço só sai aqui dentro. Fora do auto, "ENDEREÇO:" é local de entrega de
# proposta, sala de sessão de licitação ou sede de empresa — informação que o
# portal precisa mostrar. Medido em 2.012 matérias: 20 autos com endereço, e 32
# outras ocorrências, todas institucionais.
AUTO_DE_INFRACAO = re.compile(
    r"AUTO DE INFRA[ÇC][ÃA]O|NOTIFICA[ÇC][ÃA]O DE INFRA[ÇC][ÃA]O|AUTO DE CONSTATA",
    re.I,
)

# "ENDEREÇO: Estrada Circuito da Gameleira nº. 1.100 - Barra do Imbuí INFRAÇÃO:"
# O campo acaba onde começa a próxima etiqueta em caixa alta.
#
# A etiqueta "ENDEREÇO" casa em qualquer caixa, mas **a detecção do fim do campo
# não pode ignorar caixa**: com `re.I`, "Barra do Imbuí INFRAÇÃO:" casava como
# se "Barra" fosse a próxima etiqueta, e metade do endereço sobrava na tela.
ENDERECO_DO_AUTO = re.compile(
    r"((?i:\bENDERE[ÇC]O)\s*:\s*)(.+?)(?=\s[A-ZÀ-Ü]{3,}[A-ZÀ-Ü\s/]{0,28}:|$)",
    re.S,
)

# Quem é o autuado aparece logo antes do endereço. Esta é a janela onde
# procurar, medida no formato que o INEA usa: "NOME: X CNPJ: Y ENDEREÇO: Z".
JANELA_DO_AUTUADO = 200

CNPJ = re.compile(r"\bCNPJ\b|\b\d{2}\.\d{3}\.\d{3}/\d{4}-\d{2}\b", re.I)

# O CPF já foi mascarado quando esta conferência roda, então o que sobra para
# reconhecer pessoa natural é a máscara e a etiqueta.
CPF_NO_AUTO = re.compile(r"\bCPF\b|\*\*\*\.\*\*\*\.\*\*\*-\*\*", re.I)

CPF_OCULTO = "***.***.***-**"
RG_OCULTO = "[documento omitido]"
ENDERECO_OCULTO = "[endereço omitido]"
ID_OCULTO = "[ID omitido]"


def cpf_valido(digitos: str) -> bool:
    """Confere os dois dígitos verificadores do CPF.

    Serve para não mascarar o que não é CPF. Entre as 850 matérias das três
    primeiras edições há 349 sequências de onze dígitos, e a maioria é número de
    processo. Mascarar todas apagaria dado que o portal precisa mostrar.
    """
    if len(digitos) != 11 or digitos == digitos[0] * 11:
        return False
    for tamanho in (9, 10):
        soma = sum(
            int(digitos[i]) * (tamanho + 1 - i) for i in range(tamanho)
        )
        resto = (soma * 10) % 11
        if resto == 10:
            resto = 0
        if resto != int(digitos[tamanho]):
            return False
    return True


def mascarar(texto: str | None, manter_id_funcional: bool = False) -> tuple[str | None, int]:
    """Devolve o texto sem documentos, e quantos foram ocultados.

    A contagem existe para haver registro: se um dia alguém perguntar quanto
    dado pessoal passou por aqui, a resposta não pode ser "sei lá".

    `manter_id_funcional` existe só para o observatório de pessoal (área restrita, decisão do
    usuário em 2026-10-20, exceção ao RNF-11): o ID funcional passa; CPF, RG e endereço
    continuam ocultos. O caminho do portal público nunca o liga.
    """
    if not texto:
        return texto, 0

    ocultados = 0

    def some_cpf(m: re.Match) -> str:
        nonlocal ocultados
        # Mascara mesmo quando o dígito verificador não fecha: o IOERJ às vezes
        # publica CPF já parcialmente oculto ou com erro de digitação, e nesses
        # casos o número continua sendo dado pessoal.
        ocultados += 1
        return CPF_OCULTO

    texto = CPF_FORMATADO.sub(some_cpf, texto)
    texto = CPF_COLADO.sub(some_cpf, texto)

    def some_onze(m: re.Match) -> str:
        nonlocal ocultados
        if not cpf_valido(m.group(1)):
            return m.group(0)
        ocultados += 1
        return CPF_OCULTO

    texto = ONZE_DIGITOS.sub(some_onze, texto)

    def some_rg(m: re.Match) -> str:
        nonlocal ocultados
        ocultados += 1
        return f"{m.group(1)} {RG_OCULTO}"

    def some_id(m: re.Match) -> str:
        nonlocal ocultados
        ocultados += 1
        return f"{m.group(1)}{ID_OCULTO}"

    # Antes do RG: "Identidade funcional" não pode ser lida como RG.
    if not manter_id_funcional:
        texto = ID_FUNCIONAL.sub(some_id, texto)
        texto = ID_FUNCIONAL_PARTIDO.sub(some_id, texto)
        texto = FUNCIONAL_SEM_ID.sub(some_id, texto)
        texto = ID_SOLTO.sub(some_id, texto)
        texto = ID_NU.sub(some_id, texto)
        for rx in LAYOUTS_DE_ID_RODADA3:
            texto = rx.sub(some_id, texto)

    texto = RG.sub(some_rg, texto)

    # O endereço de casa só sai dentro de auto de infração. Fiscalização
    # ambiental e de trânsito não é o objeto deste portal, e o endereço
    # residencial de um particular não precisa ficar fácil de achar.
    #
    # A condição não é firula: fora do auto, "ENDEREÇO:" é onde se entrega
    # proposta de licitação ou onde é a sessão, e apagar isso tiraria do portal
    # informação que ele existe para mostrar.
    if AUTO_DE_INFRACAO.search(texto):
        def some_endereco(m: re.Match) -> str:
            nonlocal ocultados
            # **Endereço de empresa fica.** A LGPD protege pessoa natural, e
            # autuação ambiental contra empresa é exatamente o que o portal
            # existe para mostrar: esconder onde fica a fábrica autuada seria
            # proteger quem não precisa.
            #
            # Quem é autuado aparece logo antes do endereço, e o documento diz
            # o que é: CNPJ é empresa, CPF é pessoa. Quando os dois aparecem,
            # vale o mais protetivo.
            antes = texto[max(0, m.start() - JANELA_DO_AUTUADO):m.start()]
            if CNPJ.search(antes) and not CPF_NO_AUTO.search(antes):
                return m.group(0)
            ocultados += 1
            return f"{m.group(1)}{ENDERECO_OCULTO}"

        texto = ENDERECO_DO_AUTO.sub(some_endereco, texto)

    return texto, ocultados


def autoteste() -> int:
    # CPFs de teste, com dígito verificador correto, gerados para este teste.
    assert cpf_valido("52998224725")
    assert cpf_valido("11144477735")
    assert not cpf_valido("12345678901")
    assert not cpf_valido("11111111111")
    assert not cpf_valido("0000000000")

    t, n = mascarar("MARIA DA SILVA EXEMPLO, CPF nº 111.444.777-35, com validade")
    assert "111.444.777-35" not in t and CPF_OCULTO in t, t
    assert "MARIA DA SILVA EXEMPLO" in t, "o nome do servidor não podia sair"
    assert n == 1

    # Defeitos do próprio Diário, medidos no acervo de 2019-2026: verificador
    # com um algarismo a mais, dois CPFs colados, CPF colado ao número da linha
    # da tabela. Todos continuam sendo CPF de alguém.
    for sujo, restos in [
        ("NOMEIA MARIA, CPF 125.691.757-572, para", ["691", "757"]),
        ("Inscrição no CPF 251.162.154-15764.022.907-34\nAssu", ["162", "022.907"]),
        ("480 FERNANDA SILVEIRA 1098.970.000-00\n481", ["098.970"]),
    ]:
        t, n = mascarar(sujo)
        assert not any(r in t for r in restos) and n >= 1, (sujo, t)
    t, n = mascarar("CNPJ 33.000.167/0001-01 e processo 12.345.678/2026")
    assert n == 0, t

    # Rótulo partido pelo layout e "Funcional" sem "ID" (revisão de segurança, A1). Matrícula NÃO é ID.
    for sujo, numero in [
        ("NOMEAR ANA, ID de 2026, FUNCIONAL Nº 50987313/2, para", "50987313"),
        ("EXONERAR ANA, ID  (ver nota) FUNCIONAL: 4189721-8, do cargo", "4189721"),
        ("o servidor ANA, Funcional nº 4189721-8, lotado", "4189721"),
    ]:
        t, n = mascarar(sujo)
        assert numero not in t and n >= 1, (sujo, t)
    t, n = mascarar("ANA, ID FUNCIONAL Nº 51703394/1, matrícula 1234567, para")
    assert "1234567" in t and "51703394" not in t, t     # matrícula fica; ID sai
    t, n = mascarar("conforme Decreto Funcional 50.413 e processo SEI-150001/001119/2026")
    assert "50.413" in t and "150001/001119/2026" in t and n == 0, t

    # Já mascarado na origem: continua saindo.
    t, n = mascarar("CPF 041.XXX.127-96, de acordo")
    assert "041" not in t, t

    # Onze dígitos que são CPF de verdade saem.
    t, n = mascarar("o servidor de CPF 52998224725 foi nomeado")
    assert "52998224725" not in t and n == 1, t

    # Onze dígitos que NÃO são CPF ficam: é número de processo.
    t, n = mascarar("Processo nº SEI-350001/020290/2026 e a matrícula 12345678901")
    assert "12345678901" in t, t
    assert n == 0, t

    # Número de menos de onze dígitos, sem etiqueta de documento, não é tocado.
    t, n = mascarar("Portaria nº 4189721-8 de 2026")
    assert "4189721-8" in t and n == 0, t

    # ID funcional sai (DP-16), em todas as grafias medidas no acervo. O nome
    # fica, e a etiqueta também: quem lê sabe que ali havia um ID.
    for grafia, numero in [
        ("ID FUNCIONAL Nº 4189721-8", "4189721-8"),
        ("ID Funcional nº\n50987313/2", "50987313/2"),
        ("Id. Funcional n.º 4.189.721-8", "4.189.721-8"),
        ("ID FUNC.\n4189721-8", "4189721-8"),
        ("Identidade funcional nº 50987313", "50987313"),
        ("ID. Funcional 50987313/12", "50987313/12"),
        ("ID Funcional: 5173528-8", "5173528-8"),
        ("Id. Func.: 6142257", "6142257"),
        ("Id Func 24164879", "24164879"),
        ("ID Funcional º 4423290-0", "4423290-0"),
        ("Id. Funcional. nº 4423290-0, para", "4423290-0"),
        ("ID Funciona nº 4423290-0 em", "4423290-0"),
        ("ID FUNCIOAL N° 4423290-0, do", "4423290-0"),
        ("Ariel de LimaID FUNCIONAL Nº 4423290-0ADM", "4423290-0"),
        ("ID Funcional - 5133516-6.", "5133516-6"),
        ("Id. Funcional -\n0592811-7;", "0592811-7"),
        ("ID Funcional n° ID 5150424-3,", "5150424-3"),
        ("Id. Funcional n. 5150955-5, como", "5150955-5"),
        ("ID Funcional:\n51208121.", "51208121"),
        ("matrícula Id: 2022536-9", "2022536-9"),
        ("matrícula Id:51507579", "51507579"),
    ]:
        t, n = mascarar(f"FULANA DE TAL, {grafia}, lotada")
        assert numero not in t and ID_OCULTO in t and n == 1, (grafia, t)
        assert "FULANA DE TAL" in t, t

    # O Id editorial do IOERJ, citado no corpo, não é dado de pessoa e fica.
    t, n = mascarar("Extrato de Termo (Id: 2705778), publicado")
    assert "2705778" in t and n == 0, t

    # CNPJ é de empresa, não é dado pessoal, e fica.
    t, n = mascarar("CNPJ 33.000.167/0001-01 firmou contrato")
    assert "33.000.167/0001-01" in t and n == 0, t

    t, n = mascarar("CARDOSO BAPTISTA, RG 32.183 CBMERJ, Id Funcional 3137444-1")
    assert "32.183" not in t and RG_OCULTO in t, t
    assert "3137444-1" not in t, t
    assert n == 2, (n, t)

    # --- endereço: sai no auto de infração, fica em todo o resto ---
    auto = ("INSTITUTO ESTADUAL DO AMBIENTE AUTO DE INFRAÇÃO Nº SUPPIBEAI/00133441 "
            "NOME: JOÃO DE SOUZA EXEMPLO CPF Nº 111.444.777-35 "
            "ENDEREÇO: Estrada Circuito da Gameleira nº. 1.100 - Barra do Imbuí "
            "INFRAÇÃO: Dar início a instalação sem licença ambiental")
    t, n = mascarar(auto)
    assert "Gameleira" not in t and "Barra do Imbuí" not in t, t
    assert ENDERECO_OCULTO in t, t
    # O que o portal precisa mostrar continua lá: o órgão, o número do auto e a
    # infração cometida. O nome também, porque autuação é ato público.
    assert "SUPPIBEAI/00133441" in t and "sem licença ambiental" in t, t
    assert "JOÃO DE SOUZA EXEMPLO" in t, t
    assert n == 2, (n, t)

    # Empresa autuada: o endereço fica. Autuação ambiental contra empresa é o
    # que o portal existe para mostrar, e CNPJ não é dado pessoal.
    empresa = ("AUTO DE INFRAÇÃO Nº SUPBGEAI/00160933 "
               "NOME: J.J.A. 2007 COMÉRCIO DE PRODUTOS QUÍMICOS LTDA - ME. "
               "CNPJ: 08.532.150/0001-58. ENDEREÇO: Rua Sabará, Lotes 5 e 6 "
               "DESCRIÇÃO: Por destinar bombonas com resíduos perigosos")
    t, n = mascarar(empresa)
    assert "Rua Sabará" in t, t
    assert n == 0, (n, t)

    # Prefeitura também é pessoa jurídica.
    orgao = ("AUTO DE INFRAÇÃO Nº SUPBGEAI/00150201 NOME: Prefeitura Municipal de "
             "Itaboraí CNPJ Nº: 28.741.080/0001-55. ENDEREÇO: Praça Marechal Floriano "
             "INFRAÇÃO: Artigo 76 da Lei nº 3.467")
    t, n = mascarar(orgao)
    assert "Praça Marechal Floriano" in t, t

    # Quando aparecem os dois rótulos, vale o mais protetivo.
    ambos = ("AUTO DE CONSTATAÇÃO CONVOCA: NOME: CARLOS ARTHUR ROALE MARTINS "
             "CNPJ/CPF Nº: 111.444.777-35 ENDEREÇO: Rua das Flores, 42 CONVOCA:")
    t, n = mascarar(ambos)
    assert "Rua das Flores" not in t, t

    # Endereço institucional fica, porque é o que o portal existe para mostrar.
    for institucional in (
        "entrega no setor de licitações, no endereço: Estrada do Caricó, 111, Galeão",
        "DATA DA SESSÃO: 21/06/2018 ENDEREÇO: Av. Padre Leonel Franca, n° 248",
        "AETEC CNPJ nº: 12.517.650/0001-98 Endereço: Rua Anita Peçanha, número 100",
    ):
        t, n = mascarar(institucional)
        assert t == institucional and n == 0, (n, t)

    assert mascarar(None) == (None, 0)
    assert mascarar("") == ("", 0)

    print("autoteste lgpd: tudo certo")
    return 0


if __name__ == "__main__":
    raise SystemExit(autoteste())
