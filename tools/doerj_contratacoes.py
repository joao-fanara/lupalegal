"""Deriva contratos/atas e publicações de licitação do texto já carregado.

    python tools/doerj_contratacoes.py                 # diagnóstico, sem escrita
    python tools/doerj_contratacoes.py --carregar      # carga inicial completa
    python tools/doerj_contratacoes.py --carregar --desde 2026-10-20
    python tools/doerj_contratacoes.py --recarregar-empresas --desde 2025-01-01 --ate 2025-12-31   # só os nomes das empresas
    python tools/doerj_contratacoes.py --reprocessar   # mede o backfill de vigência, sem gravar
    python tools/doerj_contratacoes.py --reprocessar --aplicar   # grava só onde o fim está nulo

Aplicar antes as migrações 024 e 035. Lê todas as pastas do governo (desde 25/11/2026): /contratos e
/licitacoes filtram a SECTI na consulta; /empresas usa o resto. CANDIDATA DE REVISÃO: reconciliação conservadora por ato, transacional e sem apagar linhas.
Conflitos e retificações são retidos para revisão; contagens lidas não são contagens publicadas.
Não altera ato_prazo nem deduz pagamentos ou valores acumulados de aditivos.
"""
from __future__ import annotations

import argparse
from datetime import date, datetime
from decimal import Decimal
import hashlib
import re
import unicodedata

try:
    from .doerj_prazos import blocos, campos, ler, ligar, primeira_data, PROCESSO
    from .vocabulario import ENTIDADES
except ImportError:
    from doerj_prazos import blocos, campos, ler, ligar, primeira_data, PROCESSO
    from vocabulario import ENTIDADES


def normalizar(texto: str) -> str:
    return ''.join(c for c in unicodedata.normalize('NFD', texto.lower())
                   if unicodedata.category(c) != 'Mn')


NUMERO = r'(?:n[º°o.]*\s*)?(\d+[a-z]?\s*/\s*\d{4})'
INSTRUMENTO = re.compile(r'\b(contrato|ata(?: de registro de precos)?)\s*(?:[a-z]{2,15}(?:/[a-z]{2,15}){1,3}\s+)?' + NUMERO)
MODALIDADES = {
    'pregao': r'pregao(?: eletronico| presencial)?',
    'concorrencia': r'concorrencia(?: publica| eletronica)?',
    'tomada': r'tomada de precos',
    'convite': r'carta[- ]convite|convite',
    'leilao': r'leilao',
    'credenciamento': r'credenciamento',
    'dialogo': r'dialogo competitivo',
}


def numero_limpo(valor: str) -> str:
    partes = valor.replace(' ', '').split('/')
    partes[0] = re.sub(r'^0+(?=\d)', '', partes[0])
    return '/'.join(partes)


def processo_lido(texto: str, padrao: str | None = None) -> str | None:
    achado = PROCESSO.search(texto)
    valor = achado.group(1) if achado else padrao
    # "PROCESSO Nºs SEI-E-04/171/2021/2018 e 260016/000760/2021": o número
    # legado vem primeiro, mas o que o órgão usa hoje é o do SEI.
    if achado and achado.group(1).upper().startswith(('E-', 'SEI-E-')):
        sei = re.match(r'\s*e\s+(?:SEI[- ]?)?(\d{6}/\d{6}/\d{4})', texto[achado.end():], re.I)
        valor = 'SEI-' + sei.group(1) if sei else valor
    return re.sub(r'^SEI[- ]?', 'SEI-', valor, flags=re.I) if valor else None


def pertence(texto: str, entidade: str | None) -> bool:
    """Rejeita conflito explícito de órgão; sem cabeçalho, vale a classificação do ato."""
    if not entidade or entidade not in ENTIDADES:
        return True
    t = normalizar(texto)
    if re.search(ENTIDADES[entidade], t) or re.search(r'\b' + re.escape(entidade) + r'\b', t):
        return True
    return not re.search(r'secretaria de estado|policia militar|corpo de bombeiros|'
                         r'departamento geral de acoes socioeducativas|universidade|prefeitura', t)


# Texto legado junta a matéria seguinte ao último campo do extrato; ela começa
# por um título em caixa alta (ex.: "PROCURADORIA GERAL DO ESTADO ATOS DO ...").
MATERIA_SEGUINTE = re.compile(r'\.\s+(?=[A-ZÀ-Ý]{3,}(?:[ -]+(?:D[AEO]S?|[A-ZÀ-Ý]{3,})){3,})')


# PARTES: "<órgão> e [a empresa] <contratada>[, inscrita no CNPJ ...]". O " e " também aparece
# dentro de nomes de órgão ("Esporte e Lazer") e de empresa ("Indústria e Comércio"); por isso a
# separação prefere o " e " seguido de marcador e, sem marcador, o que fecha um nome de órgão.
_E = re.compile(r'\s+e\s+', re.I)
_MARCADOR = re.compile(r'(?:(?:a|o|à)\s+|(?:empresa|sociedade|cons[óo]rcio|cooperativa|associa[çc][ãa]o|'
                       r'instituto|funda[çc][ãa]o|centro|companhia|organiza[çc][ãa]o|ag[êe]ncia|'
                       r'empres[áa]ri[oa]|pessoa jur[íi]dica|banco|caixa)\b)', re.I)
# Trechos de nome de órgão estadual com " e " no meio (sem acento, minúsculas). O " e " dentro deles
# não separa as partes.
_ORGAO_COM_E = re.compile(
    r'esporte e lazer|turismo e lazer|infraestrutura e obras|ciencia,? tecnologia e inovacao|'
    r'ciencia e tecnologia|tecnologia e inovacao|trabalho e renda|fazenda e planejamento|'
    r'planejamento e gestao|cultura e economia|ambiente e sustentabilidade|transporte e mobilidade|'
    r'(?:assistencia|desenvolvimento) social e direitos|envelhecimento saudavel e qualidade|'
    r'protecao e defesa|aguas e esgotos|pesca e abastecimento|energia e relacoes|comercio e servicos|'
    r'tecnica e extensao|informacao e comunicacao|ciencias e educacao|governo e relacoes|'
    r'administracao e gestao|cidadania e|prevencao e')
_FIM_DE_ORGAO = re.compile(r'(?:\b[A-ZÀ-Ý0-9][A-ZÀ-Ý0-9/-]{1,}|\)|\.|\bJaneiro|,)\s*$')
_CAIXA_ALTA = re.compile(r'[A-ZÀ-Ý0-9][A-ZÀ-Ý0-9.&-]+\b')
_CAUDA = re.compile(r'\s*(?:[,–-]\s*)?(?:\(|,\s*(?:inscrit|com sede|doravante|representad|neste ato|'
                    r'situad|estabelecid|pessoa)|(?:[,–-]\s*)?(?:CNPJ|C\.N\.P\.J|CPF|\*{3}|\d{2}\.\d{3}\.\d{3}/)|\s+(?:inscrit|'
                    r'como\s+contratad|doravante|neste ato|representad|vencedora))', re.I)
_ARTIGO = re.compile(r'^(?:(?:a|o|à)\s+)?(?:(?:empresa|sociedade(?:\s+empres[áa]ria|\s+seguradora)?)\s*:?\s+)?', re.I)


def _sem_acento(texto: str) -> str:
    """Minúsculas sem acento, com o mesmo comprimento do original (as posições continuam valendo)."""
    return ''.join(unicodedata.normalize('NFD', c)[0] for c in texto.lower())


def contratada(partes: str | None) -> str | None:
    """Nome da parte privada (ou da outra parte) no campo PARTES; None se não der para separar."""
    if not partes:
        return None
    p = ' '.join(partes.split())
    dentro = [m.span() for m in _ORGAO_COM_E.finditer(_sem_acento(p))]
    cortes = [m for m in _E.finditer(p) if not any(a <= m.start() < b for a, b in dentro)]

    def fecha_orgao(m) -> bool:
        esquerda, direita = p[:m.start()], p[m.end():]
        ultima = esquerda.split()[-1] if esquerda.split() else ''
        # Troca de caixa: "Polícia Militar e MARCELO E MARCIO LTDA" separa no primeiro " e ".
        troca = _CAIXA_ALTA.match(direita) and not ultima.isupper()
        return bool(_FIM_DE_ORGAO.search(esquerda) or troca)

    corte = (next((m for m in cortes if _MARCADOR.match(p, m.end())), None)
             or next((m for m in cortes if fecha_orgao(m)), None)
             or (cortes[0] if cortes else None))
    if corte is None:
        return None
    nome = _ARTIGO.sub('', p[corte.end():], count=1)
    cauda = _CAUDA.search(nome)
    nome = (nome[:cauda.start()] if cauda else nome).strip(' .,;:-–(')
    # "FUNARJ E" (campo truncado), "EMPRESÁRIO INDIVIDUAL" ou só números: não há nome a guardar.
    if (len(nome) < 3 or not re.search(r'[A-Za-zÀ-ÿ]{2}', nome)
            or re.fullmatch(r'(?:empres[áa]rio individual|empresa|contratad[ao])', nome, re.I)):
        return None
    return nome[:300]


_CNPJ = re.compile(r'(?<!\d)(\d{2})\.?(\d{3})\.?(\d{3})\s?/?\s?(\d{4})\s?-?\s?(\d{2})(?!\d)')


def cnpj_valido(cnpj: str) -> bool:
    """14 dígitos, não repetidos, com os dois dígitos verificadores corretos."""
    if not re.fullmatch(r'\d{14}', cnpj) or len(set(cnpj)) == 1:
        return False
    for tam, pesos in ((12, (5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2)), (13, (6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2))):
        soma = sum(int(d) * p for d, p in zip(cnpj[:tam], pesos))
        if int(cnpj[tam]) != (0 if soma % 11 < 2 else 11 - soma % 11):
            return False
    return True


def cnpjs(texto: str) -> list[str]:
    """CNPJs do texto, só os de dígitos verificadores válidos (OCR errado é descartado), sem repetir."""
    achados = (''.join(m.groups()) for m in _CNPJ.finditer(texto or ''))
    return list(dict.fromkeys(c for c in achados if cnpj_valido(c)))


# Licitação: "em favor da empresa X", "contratação (direta) da empresa X". O nome vai até a
# primeira palavra de continuação da frase (minúscula que não é conector de nome) ou vírgula.
_FAVOR = re.compile(r'\b(?:em\s+favor\s+d[aoe]s?|contrata[çc][ãa]o(?:\s+direta)?\s+d[aoe]s?|'
                    r'adjudic\w+\s+(?:\w+\s+){0,3}?[àa]\s+(?:empresa\s+)?(?:vencedora\s+)?)\s*'
                    r'(?:(?:empresas?|empres[áa]ri[oa]|sociedade|cons[óo]rcio)\s+)?(?-i:(?=[A-ZÀ-Ý0-9]))', re.I)
_FIM_NOME = re.compile(r'\b(?:perfazendo|no|cujo|cuja|visando|relativa|relativo|conforme|inscrit[ao]|com|por|referente|'
                       r'objeto|para|pelo|pela|destinad[ao]|decorrente|fundamentad[ao]|que|nos|tendo|ora)\b')


def _nome_ate_o_fim(resto: str) -> str | None:
    palavras, nome = resto.split(), []
    for pal in palavras:
        sem = pal.rstrip(',;.')
        if _FIM_NOME.fullmatch(sem) and not pal[:1].isupper():
            break
        if re.match(r'\(?(?:CNPJ|C\.N\.P\.J|CPF|R\$|\d{2}\.\d{3}\.\d{3}/)', pal, re.I):
            break
        nome.append(pal)
        if pal.endswith(',') or pal.endswith(';') or (pal.endswith('.') and len(sem) > 1
                                                       and sem.upper() in ('LTDA', 'S.A', 'EIRELI', 'ME', 'EPP', 'S/A', 'SA')):
            break
        if len(nome) >= 25:
            break
    texto = ' '.join(nome).strip(' .,;:-–(')
    # Frase corrida (decreto de delegação, "em favor da licitação"): muitas palavras em minúscula.
    minusculas = [w for w in texto.split() if w[:1].islower() and w not in ('de', 'da', 'do', 'das', 'dos', 'e')]
    if len(minusculas) > 2 or len(texto.split()) > 16:
        return None
    if len(texto) < 3 or not re.search(r'[A-Za-zÀ-ÿ]{2}', texto) or re.fullmatch(r'(?:empresa|vencedora|contratad[ao])', texto, re.I):
        return None
    return texto[:300]


def empresas_licitacao(trecho: str) -> list[dict]:
    """Empresas nomeadas numa publicação de licitação: [{'nome', 'cnpj'}]. Só o texto do trecho."""
    t = ' '.join((trecho or '').split())
    saida: list[dict] = []
    for m in _FAVOR.finditer(t):
        nome = _nome_ate_o_fim(t[m.end():m.end() + 260])
        if not nome:
            continue
        # O CNPJ vale se vier colado ao nome, antes da próxima menção ("em favor da").
        seguinte = _FAVOR.search(t, m.end())
        janela = t[m.end() + len(nome):(seguinte.start() if seguinte else m.end() + len(nome) + 160)]
        achado = cnpjs(janela[:160])
        # Quantidade por extenso não é empresa: "contratação direta de 2.158 (duas mil ...)".
        if not achado and re.match(r'\d[\d.]*\s*\(', nome):
            continue
        limpo = limpar_nome_empresa(nome)
        if limpo is None and not achado:
            continue
        final = limpo or nome
        if not any(e['nome'].lower() == final.lower() for e in saida):
            saida.append({'nome': final, 'cnpj': achado[0] if achado else None})
    return saida


# Limpeza do nome da empresa. A leitura do extrato cola ao nome o que está em volta: número do instrumento e sigla
# da unidade na frente ("05 2023 HURHC DBV COMERCIO"), endereço do contratante ("13º andar, Centro, RJ, e TRIVALE ...")
# e lixo que nem é nome ("LTDA", "contratação", "31 426 322 DÉBORAH ..."). Só corta; nunca inventa texto.
_SOCIETARIAS = {'ltda', 'limitada', 'eireli', 'epp', 'mei', 'slu', 'cia', 'me'}   # "SA" à parte: "DE SÁ" é sobrenome
_GENERICAS = _SOCIETARIAS | {'contratacao', 'contratada', 'contratante', 'empresa', 'sociedade', 'empresarial', 'autarquia', 'federal',
                             'estadual', 'municipal', 'publico', 'publica', 'direito', 'privado', 'servico', 'servicos', 'objeto',
                             'processo', 'contrato', 'prestacao', 'fornecimento', 'aquisicao', 'andar', 'centro', 'janeiro', 'vaga',
                             'vagas', 'rio', 'de', 'da', 'do', 'das', 'dos', 'e', 'em', 'a', 'o', 's'}
# Número do instrumento: um ou mais números e, por último, o ano ("05 2023", "N 83 2022", "05/2023/").
_PREFIXO_INSTRUMENTO = re.compile(r'^(?:(?:n|no|nr|num)[º°.]?\s*)?(?:\d{1,5}[\s/.-]+)+(?:19|20)\d{2}(?!\d)[\s/.,:-]*')
_SIGLA = re.compile(r'([a-z]{2,8})(?![a-z0-9])[\s.,:/-]+')
_DIGITOS_NA_FRENTE = re.compile(r'^((?:\d+[.\s/-]?)+)(?=[a-z])')   # "31 426 322 DEBORAH", "21.157.436 RINALDO"
_ANDAR_CEP = re.compile(r'\b\d{1,3}[º°.\s]{0,3}andar\b|\bcep\b[\s:]*\d|\bsala\s+\d|[,;]\s*(?:rua|avenida|av)\b')
_FIM_ENDERECO = (re.compile(r'\bcep\b[\s:]*[\d.\-]+[\s,.-]*(?:e\s+)?'), re.compile(r'\brj\b[\s,.-]*(?:e\s+)?'))


# Unidade militar lida como empresa ("19º BPM", "3ª DPJM"): o nome inteiro é número + sigla.
_UNIDADE_MILITAR = re.compile(r'\d{1,3}\s*[ºª°o]?\s*(?:bpm|dpjm|gbm|bbm|cipm|upp|rpmont|bpchq|bptur)[\s.,;:-]*')
_FRAGMENTO_ANTES_DA_BARRA = re.compile(r'[a-z]{4,}/\s*(?=\S)')   # "ADOLESCENCIA/AL NETTO ..."


def _nome_aceitavel(t: str) -> bool:
    """Tem palavra distintiva: algo além de forma jurídica, conectivo e termo genérico ("LTDA", "contratação",
    "autarquia federal"). Com forma jurídica ("OI S.A", "G.M.K LTDA") bastam 2 caracteres distintivos; sem ela, 3."""
    toks = re.findall(r'[a-z0-9]+', _sem_acento(t))
    distintivas = [p for p in toks if p not in _GENERICAS]
    forma = bool(re.search(r'\bS\s*[./]?\s*A\b', t)) or any(p in _SOCIETARIAS for p in toks)
    return sum(map(len, distintivas)) >= (2 if forma else 3)


def limpar_nome_empresa(nome: str | None) -> str | None:
    """Nome da empresa sem o que a leitura colou nele; None quando o que sobra não é nome de empresa."""
    t = ' '.join((nome or '').split())
    t = re.sub(r'^[ao]\s+(?=[A-ZÀ-Ý])', '', t)   # artigo em minúscula na frente de nome em maiúsculas
    s = _sem_acento(t)
    if _UNIDADE_MILITAR.fullmatch(s):
        return None
    if re.match(r'\d+\s*\(', s):   # "05 (cinco) vagas"
        return None
    m = _PREFIXO_INSTRUMENTO.match(s)
    if m:
        t, s = t[m.end():], s[m.end():]
        sigla = _SIGLA.match(s)
        # Sigla de unidade ("HURHC"): quase sem vogal. "ALFA", "HEMORIO" são nomes e ficam; só sai se o resto ainda for nome.
        if sigla and 3 * sum(c in 'aeiou' for c in sigla.group(1)) <= len(sigla.group(1)) and _nome_aceitavel(t[sigla.end():]):
            t, s = t[sigla.end():], s[sigla.end():]
    m = _DIGITOS_NA_FRENTE.match(s)
    if m:
        n = sum(c.isdigit() for c in m.group(1))
        if n == 8:        # MEI: a razão social na Receita é a raiz do CNPJ + o nome ("31.426.322 NOME"); é empresa e fica
            return t[:300]
        if 6 <= n < 14:   # outro pedaço de número (CPF etc.) colado: não é nome de empresa
            return None
        if n >= 14:        # CNPJ colado na frente de um nome: sai o número, fica o nome
            t, s = t[m.end():], s[m.end():]
    m = _ANDAR_CEP.search(s)
    if m:
        if _nome_aceitavel(t[:m.start()]):
            t = t[:m.start()]   # endereço depois do nome
        else:                   # endereço na frente: o nome vem depois do CEP ou da UF ("... RJ, e TRIVALE ...")
            fim = next((f for f in (r.search(s, m.start()) for r in _FIM_ENDERECO) if f), None)
            if not fim:
                return None
            t = t[fim.end():]
    m = _FRAGMENTO_ANTES_DA_BARRA.match(_sem_acento(t))
    if m and len(t[m.end():].split()) >= 2 and _nome_aceitavel(t[m.end():]):   # "CLAROS/A", "S/A" ficam
        t = t[m.end():]
    t = re.split(r'\s*(?:\.{3,}|…)|\s+(?:onde\s+se\s+l[êe]|leia-se)\b', t, maxsplit=1, flags=re.I)[0]
    t = re.sub(r'(?:\s+\d{5,})+$', '', t).strip(' .,;:-–(')
    return t[:300] if _nome_aceitavel(t) else None


def nome_normalizado(nome: str) -> str:
    """Chave da empresa sem CNPJ: sem acento, minúsculas, sem pontuação nem espaço repetido."""
    return ' '.join(re.sub(r'[^a-z0-9& ]+', ' ', normalizar(nome)).split())[:300]


def linha_empresa(fonte: str, ordem: int, papel: str, nome: str, cnpj: str | None) -> dict:
    return {'fonte': fonte, 'ordem': ordem, 'papel': papel, 'nome': nome[:300],
            'nome_normalizado': nome_normalizado(nome), 'cnpj': cnpj, 'origem_cnpj': 'texto' if cnpj else None}


def empresa_instrumento(instrumento: dict) -> dict | None:
    nome = contratada(instrumento.get('partes'))
    if not nome:
        return None
    # O CNPJ da empresa é o que vem DEPOIS do nome dela. PARTES costuma trazer antes o CNPJ do contratante
    # ("FUNDAÇÃO SANTA CABRINI - FSC, CNPJ 29.962.016/0001-67 ... e a empresa GLOBO ..., CNPJ 31.588.978/0001-40"),
    # e pegar o primeiro do campo deu à Globo, e a outras 78 empresas, o CNPJ da fundação (corrigido em 25/11/2026).
    partes = ' '.join((instrumento.get('partes') or '').split())
    pos = partes.find(nome)
    achados = cnpjs(partes[pos + len(nome):pos + len(nome) + 200]) if pos >= 0 else []
    limpo = limpar_nome_empresa(nome)
    if limpo is None and not achados:
        return None   # lixo da leitura, sem CNPJ que prove que há empresa
    return linha_empresa('instrumento', instrumento['ordem'], 'contratada', limpo or nome, achados[0] if achados else None)


# Sem expandir os dois dígitos do ano, preservar a grafia do legado.
_PROCESSO_LEGADO_ABREV = re.compile(r'\b((?:SEI[- ]+)?E[- ]\d{2}\s*/\s*\d{3}[./]\d{3,7}\s*/\s*(?:\d{4}|\d{2}))(?![\d/])', re.I)
_FIM_PUBLICADO = re.compile(r'\bt[eé]rmino\s+previsto\s+para\s+(\d{1,2}[/.-]\d{1,2}[/.-]\d{4}\b|\d{1,2}\s+de\s+[a-zà-ÿ]+\s+de\s+\d{4}\b)', re.I)
_ORDEM_SERVICO = re.compile(r'\b(?:da|de)\s+ordem\s+de\s+servi[çc]o\b', re.I)

def _processo_do_instrumento(bloco, padrao):
    legado = _PROCESSO_LEGADO_ABREV.search(bloco)
    conhecido = PROCESSO.search(bloco)
    if legado and not conhecido:
        return legado.group(1)
    return processo_lido(bloco, padrao)

def _prazo_do_instrumento(c, prazo):
    campos_prazo = ' '.join(v for k, v in c.items() if k.startswith(('PRAZO', 'VIGÊNCIA', 'VIGENCIA')))
    # Priorizar fim expresso. A data de assinatura não é uma data de início demonstrada.
    m = _FIM_PUBLICADO.search(campos_prazo)
    if m:
        fim = primeira_data(m.group(1))
        if fim:
            explicito = prazo.get('como') in ('datas explícitas', 'duração a partir de data citada')
            ini = prazo.get('inicio') if explicito else None
            if ini and ini > fim:
                ini = None
            return {**prazo, 'inicio': ini, 'fim': fim, 'como': 'fim explicitado no extrato'}
        return {**prazo, 'inicio': None, 'fim': None, 'como': 'fim explícito inválido'}
    if _ORDEM_SERVICO.search(campos_prazo) and prazo.get('como') not in ('datas explícitas', 'duração a partir de data citada'):
        return {**prazo, 'inicio': None, 'fim': None, 'como': 'ordem de serviço sem data informada'}
    return prazo

def _retificacao_instrumento(texto, cabecalho=''):
    corpo = normalizar(texto).lstrip()
    rotulo = normalizar((cabecalho or '').strip())
    return bool((rotulo.startswith('retificacao') or corpo.startswith('retificacao'))
                and re.search(r'onde\s+se\s+le\s*:', corpo)
                and re.search(r'leia[- ]se\s*:', corpo)
                and re.search(r'\binstrumento\s*:', corpo))


def instrumentos(texto: str, data_pub: date, cabecalho: str = '',
                 processo: str | None = None, entidade: str | None = None) -> list[dict]:
    saida = []
    # Correção com ou sem valor: abster da nova derivação, preservar trilha.
    if _retificacao_instrumento(texto, cabecalho):
        return saida
    trechos = blocos(texto)
    # Há extratos que começam diretamente com CONTRATO, sem INSTRUMENTO:.
    if not trechos and re.search(r'extrato.*(?:contrato|ata|aditivo|rescis)', normalizar(cabecalho)):
        primeiro = re.split(r'\b(?:PARTES|OBJETO|CONTRATANTE)\s*:', texto, maxsplit=1)[0]
        trechos = ['INSTRUMENTO: ' + primeiro.strip(' .') + '. ' + texto[len(primeiro):]]
    for ordem, bloco in enumerate(trechos):
        c = {k: MATERIA_SEGUINTE.split(v, maxsplit=1)[0] for k, v in campos(bloco).items()}
        nome = c.get('INSTRUMENTO', '')
        ident = INSTRUMENTO.search(normalizar(nome))
        tipo_lido = re.search(r'\b(contrato|ata de registro de precos)\b', normalizar(nome))
        if not tipo_lido and ident and ident.group(1).startswith('ata'):
            tipo_lido = ident
        if not tipo_lido or re.search(r'estagio|convenio', normalizar(nome)):
            continue
        if c.get('PARTES') and not pertence(c['PARTES'], entidade):
            continue
        # Intervalo de reajuste/medição no OBJETO não é vigência contratual.
        # O leitor legado de Prazos permanece intacto; aqui só lhe passamos o
        # objeto quando ele declara prorrogação ou vigência.
        c_prazo = dict(c)
        if not re.search(r'prorrog|vigencia|prazo de execucao', normalizar(c.get('OBJETO', ''))):
            c_prazo.pop('OBJETO', None)
        prazo = _prazo_do_instrumento(c_prazo, ler('. '.join(k + ': ' + v for k, v in c_prazo.items()), data_pub) or {})
        pega = lambda *chaves: next((c[k] for k in chaves if c.get(k)), None)
        quantidade, unidade, valor_num = preco_unidade_extrato(c.get('OBJETO', ''), pega('VALOR', 'VALOR TOTAL', 'VALOR GLOBAL'))
        saida.append({
            'ordem': ordem, 'tipo': 'ata' if tipo_lido.group(1).startswith('ata') else 'contrato',
            'numero': numero_limpo(ident.group(2)) if ident else None, 'instrumento': nome[:300],
            'partes': (pega('PARTES') or '')[:500] or None,
            'objeto': (pega('OBJETO') or '')[:700] or None,
            'valor': (pega('VALOR', 'VALOR TOTAL', 'VALOR GLOBAL') or '')[:160] or None,
            'processo': _processo_do_instrumento(bloco, processo),
            'assinatura': primeira_data(pega('DATA DA ASSINATURA', 'DATA DE ASSINATURA', 'ASSINATURA') or ''),
            'inicio': prazo.get('inicio'), 'fim': prazo.get('fim'),
            'como': prazo.get('como', 'vigência não lida'),
            'rescisao': bool(re.search(r'rescis|resilicao', normalizar(nome + ' ' + (pega('OBJETO') or '')))),
            'quantidade': quantidade, 'unidade': unidade, 'valor_num': valor_num,
        })
    return saida


def licitacao(texto: str, cabecalho: str = '', processo: str | None = None,
              entidade: str | None = None) -> dict | None:
    original = ' '.join((cabecalho + ' ' + texto).split())
    t = normalizar(original)
    contexto = r'licitac|pregao|concorrencia|tomada de precos|carta.convite|leilao|credenciamento|contratacao direta|inexigibilidade'
    if not re.search(contexto, t):
        return None
    # Extrato de contrato cita a modalidade na fundamentação; não é novo certame.
    if re.search(r'\binstrumento\s*:|^contrato\b|^portaria\b|extrato de (?:contrato|termo aditivo)', t):
        return None
    fases = [
        ('reabertura', r'aviso.{0,100}reabertura|reabertura.{0,100}(?:pregao|licitac|concorrencia)'),
        ('suspensao', r'aviso.{0,100}suspensao|suspend[eo].{0,150}(?:pregao|licitac|concorrencia)'),
        ('anulacao', r'\banulo\b|aviso.{0,100}anulacao|anulacao (?:da|de) licitacao'),
        ('revogacao', r'\brevogo\b|aviso.{0,100}revogacao|revogacao (?:da|de) licitacao'),
        ('homologacao', r'\bhomologo\b.{0,200}(?:pregao|licitac|concorrencia)|(?:aviso|termo|ato|resultado).{0,60}homologacao|^homologacao'),
        ('adjudicacao', r'\badjudico\b.{0,200}(?:pregao|licitac|concorrencia)|(?:aviso|termo|ato).{0,60}adjudicacao'),
        ('resultado', r'\bresultado.{0,140}(?:pregao|licitacao|concorrencia)|licitacao.{0,60}(?:deserta|fracassada)'),
        ('inexigibilidade', r'(?:ratifico|autorizo|reconheco|declaro|ratificacao|autorizacao|extrato).{0,400}inexigibilidade|inexigibilidade.{0,400}(?:autorizo|ratifico)'),
        ('dispensa', r'(?:ratifico|autorizo|reconheco|declaro|ratificacao|autorizacao|extrato).{0,400}dispensa de licitacao|dispensa de licitacao.{0,400}(?:autorizo|ratifico)'),
        ('abertura', r'aviso de licitacao|aviso de pregao|edital.{0,50}(?:pregao|concorrencia|licitacao)|aviso.{0,50}(?:abertura|concorrencia)'),
    ]
    encontrado = next(((f, re.search(padrao, t)) for f, padrao in fases if re.search(padrao, t)), None)
    if encontrado is None:
        return None
    fase, evidencia = encontrado
    inicio = max(0, evidencia.start() - 350)
    # Texto legado às vezes junta matéria anterior e despacho de outro órgão.
    # O cabeçalho imediatamente anterior à decisão prevalece sobre uma citação
    # da SECTI na matéria vizinha (por exemplo, numa nomeação).
    cabecalhos = list(re.finditer(r'\b(?:SECRETARIA DE ESTADO|UNIVERSIDADE|FUNDAÇÃO)\b', original[:evidencia.start()]))
    if cabecalhos and cabecalhos[-1].start() >= max(0, evidencia.start() - 700):
        inicio = cabecalhos[-1].start()
    trecho = original[inicio:evidencia.start() + 650]
    if not pertence(trecho, entidade):
        return None
    t = normalizar(trecho)
    modalidade, numero = None, None
    for chave, padrao in MODALIDADES.items():
        m = re.search(r'\b(?:' + padrao + r')\b', t)
        if m:
            modalidade = chave
            n = re.match(r'\s*' + NUMERO, t[m.end():])
            numero = numero_limpo(n.group(1)) if n else None
            break
    if fase in ('dispensa', 'inexigibilidade'):
        modalidade = fase
    c = campos(trecho)
    anteriores = [m for m in PROCESSO.finditer(original[:evidencia.start()]) if m.start() >= inicio]
    proc = processo_lido(anteriores[-1].group(1)) if anteriores else processo_lido(trecho, processo)
    # Despacho de contratação direta traz a empresa e o CNPJ no fim de um objeto longo: a janela das empresas é maior que o trecho gravado.
    janela = original[inicio:evidencia.start() + 1600] if fase in ('dispensa', 'inexigibilidade') else trecho
    return {'fase': fase, 'modalidade': modalidade, 'numero': numero,
            'processo': proc, 'objeto': (c.get('OBJETO') or trecho)[:700], 'trecho': trecho[:1000], 'janela': janela}


FIM_MATERIA = re.compile(r'PROCESSO N[ºo°]|DESPACHO D|EXTRATO D|RESOLU[ÇC][ÃA]O |PORTARIA ', re.I)
UNIDADES = {'vaga': 'vaga', 'inscricao': 'inscricao', 'inscricoes': 'inscricao', 'inscritos': 'inscricao',
            'participante': 'participante', 'aluno': 'aluno', 'licenca': 'licenca', 'assinatura': 'assinatura',
            'matricula': 'matricula', 'bolsa': 'bolsa'}
QUANTIDADE = re.compile(
    r'(?<![\d.,/])(\d{1,3}(?:\.\d{3})+|\d+)(?![\d.,])(?:\s*\([^)]{0,120}\))?\s+'
    r'(vagas?|inscri[çc][ãa]o|inscri[çc][õo]es|inscritos|participantes?|alunos?|licen[çc]as?|assinaturas?'
    r'|matr[íi]culas?|bolsas?)\b(?!\s+de\s+(?:garagem|estacionamento))', re.I)
TOTAL_ANTES = re.compile(r'totaliz\w*|total de|perfazendo|no total', re.I)


def _unidade(palavra: str) -> str:
    u = normalizar(palavra)
    return UNIDADES.get(u) or UNIDADES[u[:-1]]


def quantidade_unidade(texto: str) -> tuple[int | None, str | None]:
    """Quantidade e unidade comprada no texto; (None, None) na dúvida (RF-PU-1)."""
    achados = [(m, int(m.group(1).replace('.', '')), _unidade(m.group(2))) for m in QUANTIDADE.finditer(texto)]
    achados = [a for a in achados if a[1] < 2 ** 32]
    if not achados:
        return None, None
    total = next((a for a in achados if TOTAL_ANTES.search(texto[max(0, a[0].start() - 40):a[0].start()])
                  or re.match(r'\s*pagas?\b', texto[a[0].end():], re.I)), None)
    if total is None:
        if len({a[1:] for a in achados}) != 1:
            return None, None
        total = achados[0]
    return total[1], total[2]


def _dinheiro(texto: str) -> Decimal | None:
    m = re.search(r'R\$\s*([\d.]+,\d{2})', texto)
    return Decimal(m.group(1).replace('.', '').replace(',', '.')) if m else None


def preco_unidade(janela: str, valor: str | None = None, so_unidades: tuple[str, ...] = ()) -> tuple[int | None, str | None, Decimal | None]:
    """Quantidade, unidade e valor do despacho de contratação direta; (None, None, None) na dúvida (RF-PU-1).
    Com `valor` (campo VALOR do extrato), o R$ vem dele e o texto não é cortado; `so_unidades` restringe a unidade (RF-PU-5)."""
    if valor is None:
        corte = FIM_MATERIA.search(janela, 200)
        janela = janela[:corte.start()] if corte else janela
    quantidade, unidade = quantidade_unidade(janela)
    dinheiro = _dinheiro(janela if valor is None else valor)
    if quantidade is None or dinheiro is None or (so_unidades and unidade not in so_unidades):
        return None, None, None
    return quantidade, unidade, dinheiro


EXTRATO_COMPRA = re.compile(r'capacita|curso|semin[áa]rio|treinamento|congresso|evento|inexigibilidade|dispensa', re.I)
EXTRATO_FORA = re.compile(r'aditivo|prorroga|altera[çc][ãa]o|loca[çc][ãa]o|concurso p[úu]blico', re.I)


def preco_unidade_extrato(objeto: str, valor: str | None) -> tuple[int | None, str | None, Decimal | None]:
    """RF-PU-5: só compra de capacitação ou evento; aditivo, locação e concurso público ficam de fora."""
    if not valor or not EXTRATO_COMPRA.search(objeto) or EXTRATO_FORA.search(objeto):
        return None, None, None
    return preco_unidade(objeto, valor, ('vaga', 'inscricao', 'participante', 'aluno', 'matricula'))


_CHAVES_DERIVADAS = {
    'contratacao_instrumento': ('ordem',),
    'licitacao_publicacao': (),
    'contratacao_empresa': ('fonte', 'ordem'),
}


def _chave_derivada(tabela, linha):
    return tuple(linha[k] for k in _CHAVES_DERIVADAS[tabela])


def _ler_derivados(cur, tabela, ato, bloquear):
    if tabela not in _CHAVES_DERIVADAS:
        raise ValueError('tabela desconhecida')
    cur.execute('SELECT * FROM ' + tabela + ' WHERE ato_id=%s' + (' FOR UPDATE' if bloquear else ''), (ato,))
    colunas = [d[0] for d in cur.description]
    return [dict(zip(colunas, l)) for l in cur.fetchall()]


_COMO_COMPROVADO = {'datas explícitas', 'duração a partir de data citada', 'fim explicitado no extrato'}


def _material_equivalente(tabela, campo, velho, novo):
    # SQLite de prova representa decimais em texto; em MySQL são Decimal.
    # Comparação numérica exata, sem arredondamento/tolerância.
    numerico = campo == 'valor_num' or (tabela == 'licitacao_publicacao' and campo == 'valor')
    if numerico and velho is not None and novo is not None:
        try:
            return Decimal(str(velho)) == Decimal(str(novo))
        except Exception:
            return False
    return velho == novo


def _planejar_derivados(tabela, antigas, novas, processos_explicitos=None):
    """Preservar todo campo material conhecido; só preencher lacunas demonstradas.
    Conflito em qualquer tabela retém o ato inteiro, sem alteração parcial.
    """
    anterior = {_chave_derivada(tabela, l): l for l in antigas}
    futuro = {_chave_derivada(tabela, l): dict(l) for l in novas}
    if len(anterior) != len(antigas) or len(futuro) != len(novas) or anterior.keys() - futuro.keys():
        return None
    passos = []
    for k, n in futuro.items():
        velho = anterior.get(k)
        if velho is None:
            passos.append(('inserir', n))
            continue
        if tabela == 'contratacao_instrumento':
            if (_titulo_normalizado(velho.get('instrumento')) != _titulo_normalizado(n.get('instrumento'))
                    or velho.get('tipo') != n.get('tipo')):
                return None
            if velho.get('processo') is None and n.get('processo') is not None:
                if processos_explicitos is None or processos_explicitos.get(k[0]) != n['processo']:
                    return None
            # Preservar lacunas quando fonte sem vigência explícita; não preencher por presunção.
            if n.get('como') not in _COMO_COMPROVADO:
                for campo in ('inicio','fim'):
                    if velho.get(campo) is None:
                        n[campo] = None
        elif tabela == 'contratacao_empresa':
            if velho.get('nome_normalizado') != n.get('nome_normalizado') or velho.get('papel') != n.get('papel'):
                return None
            if velho.get('cnpj') and n.get('cnpj') and velho['cnpj'] != n['cnpj']:
                return None
            if velho.get('origem_cnpj') in ('manual','razao'):
                n['cnpj'], n['origem_cnpj'] = velho.get('cnpj'), velho.get('origem_cnpj')
        # Nunca trocar conteúdo material não nulo por outro valor (ou por ausência).
        # como é metadado de derivação, atualizado apenas ao preencher data explícita.
        campos_material = [c for c in n if c not in _CHAVES_DERIVADAS[tabela] and c != 'como']
        for c in campos_material:
            if velho.get(c) is not None and not _material_equivalente(tabela,c,velho[c],n.get(c)):
                return None
        alterados = {c:n[c] for c in campos_material if velho.get(c) is None and n.get(c) is not None}
        if tabela == 'contratacao_instrumento' and ({'inicio','fim'} & alterados.keys()) and n.get('como') in _COMO_COMPROVADO:
            alterados['como'] = n['como']
        if alterados:
            passos.append(('atualizar', alterados, k))
    return passos

def _aplicar_derivados(cur, tabela, ato, passos):
    for passo in passos:
        if passo[0] == 'inserir':
            linha = passo[1]
            colunas = ['ato_id'] + list(linha)
            cur.execute('INSERT INTO ' + tabela + ' (' + ','.join(colunas) + ') VALUES ('
                        + ','.join(['%s'] * len(colunas)) + ')', [ato] + list(linha.values()))
        else:
            _, alterados, chave = passo
            campos = list(alterados)
            where = 'ato_id=%s' + ''.join(' AND ' + k + '=%s' for k in _CHAVES_DERIVADAS[tabela])
            cur.execute('UPDATE ' + tabela + ' SET ' + ','.join(c + '=%s' for c in campos) + ' WHERE ' + where,
                        list(alterados.values()) + [ato] + list(chave))


def _fonte_mudou(cur, ato, lida):
    """Releitura protegida da fonte do ato, na mesma ordem de colunas da leitura inicial.

    FOR UPDATE lê a versão confirmada mais recente (não o snapshot da transação) e trava as duas
    linhas até o commit/rollback; só vale contra quem também respeita bloqueio de linha InnoDB.
    Comparação exata, sem collation: qualquer diferença, ou linha ausente/duplicada, retém o ato.
    """
    cur.execute('SELECT a.data_pub,a.cabecalho,a.rotulo,a.processo,c.texto,a.entidade_sistema '
                'FROM atos a JOIN ato_corpo c ON c.ato_id=a.id WHERE a.id=%s FOR UPDATE', (ato,))
    atual = cur.fetchall()
    return len(atual) != 1 or tuple(atual[0]) != tuple(lida)


# --- Selo de proveniência (opção B mínima; migração 080; CANDIDATA, NO-GO de produção) -------------------
# O selo diz só: "estes derivados foram recomputados e verificados contra EXATAMENTE esta fonte". Não prova a
# integridade das linhas derivadas (outros escritores, ex. confirmação manual de CNPJ, não o invalidam) e não
# protege consumidor algum: um LEFT JOIN em contratacao_selo mostra que existe selo, não que ele bate com a
# fonte atual. Quem quiser garantia tem de chamar verificar_selos() ou recomputar hash_fonte() na leitura.
VERSAO_SELO = 1
CAMPOS_FONTE = ('data_pub', 'cabecalho', 'rotulo', 'processo', 'texto', 'entidade_sistema')   # ordem de _fonte_mudou
JANELA_MAX_DIAS = 366
LIMITE_VERIFICACAO = 5000
LOTE_VERIFICACAO = 200
_HASH_VALIDO = re.compile(r'[0-9a-f]{64}')


def _canonico(campo: str, valor) -> bytes:
    """Codificação com tipo e tamanho: None != '' e str != date; sem normalização Unicode nem str() de adivinhação."""
    if valor is None:
        corpo = b'N'
    elif isinstance(valor, str):
        b = valor.encode('utf-8')                      # surrogate solto levanta UnicodeError (tratado por quem chama)
        corpo = b'S%d:' % len(b) + b
    elif isinstance(valor, date) and not isinstance(valor, datetime):
        corpo = b'D' + valor.isoformat().encode('ascii')
    else:
        raise TypeError('tipo não selável: ' + type(valor).__name__)
    nome = campo.encode('ascii')
    return b'%d:' % len(nome) + nome + b'=' + corpo + b'\n'


def hash_fonte(lida) -> str:
    """SHA-256 canônico dos seis campos da fonte, na ordem de CAMPOS_FONTE (a mesma tupla de _fonte_mudou)."""
    if len(lida) != len(CAMPOS_FONTE):
        raise ValueError('a fonte deve ter os %d campos de CAMPOS_FONTE' % len(CAMPOS_FONTE))
    h = hashlib.sha256(b'lupa-selo-fonte-v%d\n' % VERSAO_SELO)
    for campo, valor in zip(CAMPOS_FONTE, lida):
        h.update(_canonico(campo, valor))
    return h.hexdigest()


def _selar(cur, ato, lida) -> bool:
    """Grava/atualiza o selo na transação corrente. Falha de canonização não derruba a carga: apenas não sela."""
    try:
        h = hash_fonte(lida)
    except (TypeError, UnicodeError):
        return False
    cur.execute('INSERT INTO contratacao_selo (ato_id,versao,hash_fonte) VALUES (%s,%s,%s) '
                'ON DUPLICATE KEY UPDATE versao=VALUES(versao),hash_fonte=VALUES(hash_fonte),selado_em=CURRENT_TIMESTAMP',
                (ato, VERSAO_SELO, h))
    return True


_VERIFICAR = ('SELECT a.id,a.data_pub,a.cabecalho,a.rotulo,a.processo,c.texto,a.entidade_sistema,'
              'c.ato_id IS NOT NULL,s.versao,s.hash_fonte '
              'FROM atos a LEFT JOIN ato_corpo c ON c.ato_id=a.id LEFT JOIN contratacao_selo s ON s.ato_id=a.id '
              'WHERE a.data_pub BETWEEN %s AND %s AND a.id>%s AND (s.ato_id IS NOT NULL '
              'OR EXISTS (SELECT 1 FROM contratacao_instrumento d WHERE d.ato_id=a.id) '
              'OR EXISTS (SELECT 1 FROM licitacao_publicacao d WHERE d.ato_id=a.id) '
              'OR EXISTS (SELECT 1 FROM contratacao_empresa d WHERE d.ato_id=a.id)) '
              'ORDER BY a.id LIMIT %s')


def _classificar(fonte, corpo_existe, versao, gravado):
    """('valido'|'defasado'|'desconhecido', motivo). Desconhecido nunca vira válido nem defasado."""
    if versao is None:
        return 'desconhecido', 'sem_selo'
    if versao != VERSAO_SELO:
        return 'desconhecido', 'versao_desconhecida'
    if isinstance(gravado, (bytes, bytearray)):
        gravado = bytes(gravado).decode('ascii', 'replace')
    if not isinstance(gravado, str) or not _HASH_VALIDO.fullmatch(gravado):
        return 'desconhecido', 'selo_malformado'
    if not corpo_existe:
        return 'defasado', 'fonte_ausente'
    try:
        atual = hash_fonte(fonte)
    except (TypeError, UnicodeError):
        return 'desconhecido', 'fonte_nao_canonizavel'
    return ('valido', 'confere') if atual == gravado else ('defasado', 'fonte_mudou')


def _validar_janela(desde, ate, limite):
    if not (type(desde) is date and type(ate) is date) or ate < desde or (ate - desde).days > JANELA_MAX_DIAS:
        raise ValueError('janela obrigatória: desde<=ate e no máximo %d dias' % JANELA_MAX_DIAS)
    if type(limite) is not int or not 1 <= limite <= LIMITE_VERIFICACAO:
        raise ValueError('limite entre 1 e %d' % LIMITE_VERIFICACAO)


def verificar_selos(conexao, desde: date, ate: date, limite: int = LIMITE_VERIFICACAO) -> dict:
    """SOMENTE LEITURA: compara o hash da fonte atual com o selo, por ato com derivados ou selo na janela.

    Janela obrigatória de no máximo JANELA_MAX_DIAS e teto de `limite` atos; acima do teto devolve truncado=True
    (contagem parcial, nunca "tudo válido"). Não grava, não sela legado, não faz backfill e não expõe atos.
    """
    _validar_janela(desde, ate, limite)
    r = {'verificados': 0, 'valido': 0, 'defasado': 0, 'desconhecido': 0, 'truncado': False, 'motivos': {}}
    ultimo = ''
    with conexao.cursor() as cur:
        while True:
            lote = min(LOTE_VERIFICACAO, limite + 1 - r['verificados'])
            cur.execute(_VERIFICAR, (desde, ate, ultimo, lote))
            linhas = cur.fetchall()
            for l in linhas:
                if r['verificados'] == limite:
                    r['truncado'] = True
                    return r
                estado, motivo = _classificar(tuple(l[1:7]), bool(l[7]), l[8], l[9])
                r['verificados'] += 1
                r[estado] += 1
                r['motivos'][motivo] = r['motivos'].get(motivo, 0) + 1
                ultimo = l[0]
            if len(linhas) < lote:
                return r


def processar(conexao, desde: date, escrever: bool = False, ate: date = date.max, so_empresas: bool = False,
              selar: bool = False) -> dict:
    """selar=True (opt-in, exige a migração 080): grava o selo do ato na MESMA transação dos derivados, só se o ato
    foi recomputado nas três tabelas e a fonte foi relida sob trava sem mudança. Retido (conflito, retificação,
    fonte alterada) não sela; dry-run não sela; so_empresas é recusado (derivação parcial não selável)."""
    if selar and so_empresas:
        raise ValueError('selar exige recomputar as três tabelas; incompatível com so_empresas')
    totais = {'instrumentos': 0, 'licitacoes': 0, 'materias': 0, 'empresas': 0, 'empresas_cnpj': 0, 'atos_retidos': 0, 'retificacoes_retidas': 0, 'atos_sem_corpo_retidos': 0, 'atos_fora_selecao_retidos': 0, 'atos_fonte_alterada_retidos': 0, 'insercoes_previstas': 0, 'atualizacoes_previstas': 0, 'linhas_gravadas': 0}
    if selar:
        totais.update(selos_gravados=0, selos_nao_gravados=0)
    try:
        with conexao.cursor() as cur:
            cur.execute(
                'SELECT a.id,a.data_pub,a.cabecalho,a.rotulo,a.processo,c.texto,a.entidade_sistema '
                'FROM atos a JOIN ato_corpo c ON c.ato_id=a.id '
                'WHERE a.data_pub BETWEEN %s AND %s '
                "AND (EXISTS (SELECT 1 FROM ato_natureza n WHERE n.ato_id=a.id AND n.natureza IN ('compras','contratos')) "
                "OR c.texto LIKE '%%INSTRUMENTO:%%')", (desde, ate))
            materias = cur.fetchall()
            tabelas = ('contratacao_empresa',) if so_empresas else tuple(_CHAVES_DERIVADAS)
            # Inventário das derivações preexistentes da janela que não serão selecionadas.
            # Não retira nada. O relatório quantifica a discrepância sem expor atos.
            selecionados = {l[0] for l in materias}
            derivados = set()
            for tabela in tabelas:
                cur.execute('SELECT DISTINCT d.ato_id FROM ' + tabela + ' d JOIN atos a ON a.id=d.ato_id WHERE a.data_pub BETWEEN %s AND %s',
                            (desde, ate))
                derivados.update(l[0] for l in cur.fetchall())
            fora = derivados - selecionados
            totais['atos_fora_selecao_retidos'] = len(fora)
            if fora:
                # Contagem por JOIN, sem carregar corpo nem apagar a linha.
                cur.execute('SELECT a.id FROM atos a LEFT JOIN ato_corpo c ON c.ato_id=a.id WHERE a.data_pub BETWEEN %s AND %s AND c.ato_id IS NULL',
                            (desde, ate))
                totais['atos_sem_corpo_retidos'] = len(fora & {l[0] for l in cur.fetchall()})
            for ato, pub, cab, rotulo, processo, texto, entidade in materias:
                totais['materias'] += 1
                instrumentos_lidos = instrumentos(texto, pub, cab or rotulo or '', processo, entidade)
                evento = licitacao(texto, cab or rotulo or '', processo, entidade)
                janela = evento.pop('janela') if evento else ''
                if evento:
                    evento.update(zip(('quantidade', 'unidade', 'valor'),
                                      preco_unidade(janela) if evento['fase'] in ('dispensa', 'inexigibilidade') else (None,) * 3))
                totais['instrumentos'] += len(instrumentos_lidos)
                totais['licitacoes'] += int(evento is not None)
                linhas = [e for e in map(empresa_instrumento, instrumentos_lidos) if e]
                if evento:
                    linhas += [linha_empresa('licitacao', i, 'favorecida' if evento['fase'] in ('dispensa', 'inexigibilidade') else 'adjudicataria',
                                             e['nome'], e['cnpj']) for i, e in enumerate(empresas_licitacao(janela))]
                totais['empresas'] += len(linhas)
                totais['empresas_cnpj'] += sum(1 for e in linhas if e['cnpj'])
                if _retificacao_instrumento(texto, cab or rotulo or ''):
                    totais['retificacoes_retidas'] += 1
                    continue
                novidades = {'contratacao_instrumento': instrumentos_lidos,
                             'licitacao_publicacao': [evento] if evento else [],
                             'contratacao_empresa': linhas}
                processos_explicitos = {r['ordem']: r.get('processo') for r in
                                       instrumentos(texto, pub, cab or rotulo or '', None, entidade)}
                # A derivação acima veio da leitura inicial; antes de planejar/gravar, confirmar que a fonte não mudou.
                if escrever and _fonte_mudou(cur, ato, (pub, cab, rotulo, processo, texto, entidade)):
                    totais['atos_fonte_alterada_retidos'] += 1
                    continue
                planos = {}
                for tabela in tabelas:
                    anteriores = _ler_derivados(cur, tabela, ato, escrever)
                    plano = _planejar_derivados(tabela, anteriores, novidades[tabela], processos_explicitos)
                    if plano is None:
                        break
                    planos[tabela] = plano
                if len(planos) != len(tabelas):
                    totais['atos_retidos'] += 1
                    continue
                totais['insercoes_previstas'] += sum(p[0] == 'inserir' for plano in planos.values() for p in plano)
                totais['atualizacoes_previstas'] += sum(p[0] == 'atualizar' for plano in planos.values() for p in plano)
                if escrever:
                    for tabela in tabelas:
                        _aplicar_derivados(cur, tabela, ato, planos[tabela])
                    totais['linhas_gravadas'] += sum(map(len, planos.values()))
                    if selar:   # a fonte lida == a relida sob FOR UPDATE (_fonte_mudou acima); mesma transação
                        totais['selos_gravados' if _selar(cur, ato, (pub, cab, rotulo, processo, texto, entidade))
                               else 'selos_nao_gravados'] += 1
        if escrever:
            conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return totais


def _titulo_normalizado(valor: str) -> str:
    return ' '.join((valor or '').split()).casefold()


def _casar_instrumento(linha: dict, achados: list[dict]) -> dict | None:
    """Casa a linha guardada com o instrumento relido, sem aceitar título ambíguo."""
    alvo = _titulo_normalizado(linha.get('instrumento') or '')
    ordem = int(linha.get('ordem') or 0)
    exato = [x for x in achados if int(x.get('ordem', -1)) == ordem and alvo and _titulo_normalizado(x.get('instrumento') or '') == alvo]
    return exato[0] if len(exato) == 1 else None


def reprocessar(conexao, aplicar: bool = False, limite: int | None = None) -> dict:
    """Relê o texto já guardado e preenche só `inicio`/`fim`/`como` de linhas com fim nulo.

    Sem `aplicar`, é medição a seco. Nunca sobrescreve data existente e nunca muda
    `numero`, `processo`, `tipo` ou o agrupamento. Devolve as contagens do relatório.
    """
    totais = {'linhas': 0, 'casadas': 0, 'com_data': 0, 'atualizadas': 0,
              'sem_casamento': 0, 'sem_data': 0, 'erros': 0, 'inicio_conflitante': 0, 'processo_conflitante_ou_ausente': 0, 'vinculo_conflitante': 0, 'vigencia_nao_explicita': 0, 'cas_divergente': 0}
    sql = (
        'SELECT i.id, i.ato_id, i.ordem, i.instrumento, i.inicio, i.fim, i.como, i.numero, i.tipo,'
        ' a.data_pub, a.cabecalho, a.rotulo, i.processo, c.texto, a.entidade_sistema, a.processo'
        ' FROM contratacao_instrumento i JOIN atos a ON a.id = i.ato_id'
        ' JOIN ato_corpo c ON c.ato_id = a.id WHERE i.fim IS NULL ORDER BY i.id'
    )
    parametros: list = []
    if limite:
        sql += ' LIMIT %s'
        parametros.append(max(1, int(limite)))
    try:
        with conexao.cursor() as cur:
            cur.execute(sql, parametros)
            for linha in cur.fetchall():
                (id_, ato_id, ordem, instrumento, inicio, fim, como, numero, tipo, pub, cab, rotulo,
                 processo, texto, entidade, processo_ato) = linha
                totais['linhas'] += 1
                try:
                    achados = instrumentos(texto or '', pub, cab or rotulo or '',
                                           None, entidade)
                except Exception:
                    totais['erros'] += 1
                    continue
                alvo = _casar_instrumento({'ordem': ordem, 'instrumento': instrumento}, achados)
                if alvo is None:
                    totais['sem_casamento'] += 1
                    continue
                if (not processo or not alvo.get('processo') or alvo['processo'] != processo
                        or (processo_ato is not None and processo_ato != processo)):
                    totais['processo_conflitante_ou_ausente'] += 1
                    continue
                # Número ausente preexistente não é preenchido pelo backfill;
                # se já existe, não aceitar relink implícito por título/ordem.
                if (numero is not None and alvo.get('numero') != numero) or alvo.get('tipo') != tipo:
                    totais['vinculo_conflitante'] += 1
                    continue
                totais['casadas'] += 1
                if not alvo.get('fim'):
                    totais['sem_data'] += 1
                    continue
                if alvo.get('como') not in _COMO_COMPROVADO:
                    totais['vigencia_nao_explicita'] += 1
                    continue
                novo_inicio = alvo.get('inicio')
                if inicio is not None:
                    if (novo_inicio is not None and novo_inicio != inicio) or inicio > alvo['fim']:
                        totais['inicio_conflitante'] += 1
                        continue
                    novo_inicio = inicio
                totais['com_data'] += 1
                if aplicar:
                    cur.execute(
                        'UPDATE contratacao_instrumento SET inicio=%s, fim=%s, como=%s'
                        ' WHERE id=%s AND fim IS NULL AND (inicio=%s OR (inicio IS NULL AND %s IS NULL))'
                        ' AND BINARY ato_id=BINARY %s AND ordem=%s AND BINARY instrumento=BINARY %s'
                        ' AND BINARY processo=BINARY %s AND BINARY como=BINARY %s'
                        ' AND (BINARY numero <=> BINARY %s) AND BINARY tipo=BINARY %s'
                        ' AND EXISTS (SELECT 1 FROM ato_corpo c WHERE BINARY c.ato_id=BINARY %s AND BINARY c.texto=BINARY %s)'
                        ' AND EXISTS (SELECT 1 FROM atos a WHERE BINARY a.id=BINARY %s AND a.data_pub=%s'
                        ' AND (BINARY a.processo <=> BINARY %s) AND (BINARY a.entidade_sistema <=> BINARY %s)'
                        ' AND (BINARY a.cabecalho <=> BINARY %s) AND (BINARY a.rotulo <=> BINARY %s))',
                        (novo_inicio, alvo['fim'], alvo.get('como') or 'vigência lida', id_, inicio, inicio,
                         ato_id, ordem, instrumento, processo, como, numero, tipo, ato_id, texto,
                         ato_id, pub, processo_ato, entidade, cab, rotulo),
                    )
                    totais['atualizadas'] += cur.rowcount
                    if cur.rowcount != 1:
                        totais['cas_divergente'] += 1
        if aplicar:
            conexao.commit()
    except Exception:
        if aplicar:
            conexao.rollback()
        raise
    return totais


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument('--carregar', action='store_true')
    p.add_argument('--recarregar-empresas', action='store_true',
                   help='regrava só contratacao_empresa (nomes limpos), sem mexer em instrumentos e licitações; use com --desde/--ate')
    p.add_argument('--reprocessar', action='store_true',
                   help='relê o texto guardado e mede quantos fins de vigência dá para preencher, sem gravar')
    p.add_argument('--aplicar', action='store_true',
                   help='grava início/fim/como só onde o fim está nulo (implica reprocessar)')
    p.add_argument('--limite', type=int, help='limita a medição/reprocessamento a N linhas (provas)')
    p.add_argument('--selar', action='store_true',
                   help='com --carregar: grava o selo de proveniência (migração 080 aplicada antes; NO-GO de produção)')
    p.add_argument('--verificar-selos', action='store_true',
                   help='somente leitura: confere selos na janela --desde/--ate (obrigatória, até %d dias), teto --limite' % JANELA_MAX_DIAS)
    p.add_argument('--desde', type=date.fromisoformat, default=date(1900, 1, 1))
    p.add_argument('--ate', type=date.fromisoformat, default=date.max)
    args = p.parse_args()
    if args.selar and not args.carregar:
        p.error('--selar só com --carregar')
    if args.verificar_selos and (args.carregar or args.recarregar_empresas or args.reprocessar or args.aplicar or args.selar):
        p.error('--verificar-selos não combina com opções que gravam')
    teto = LIMITE_VERIFICACAO if args.limite is None else args.limite
    if args.verificar_selos:
        try:
            _validar_janela(args.desde, args.ate, teto)   # antes de abrir conexão
        except ValueError as e:
            p.error(str(e))
    c = ligar()
    try:
        if args.verificar_selos:
            print(verificar_selos(c, args.desde, args.ate, teto))
        elif args.reprocessar or args.aplicar:
            if args.carregar or args.recarregar_empresas:
                p.error('--reprocessar/--aplicar não combinam com --carregar/--recarregar-empresas')
            print(reprocessar(c, args.aplicar, args.limite))
        else:
            print(processar(c, args.desde, args.carregar or args.recarregar_empresas, args.ate, args.recarregar_empresas, args.selar))
    finally:
        c.close()
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
