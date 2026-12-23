"""Localiza exigências de habilitação num edital e diz se o texto exige, nega ou adia. Sem rede, sem banco e fora do score.

Só biblioteca padrão. O resultado é uma PERGUNTA para quem lê o edital ("este trecho pede certidão de protesto?"), nunca irregularidade:
todas as sete exigências podem ser legítimas. Estados de cada trecho:
  exigida  o documento é pedido, ou a frase não deixa claro (na dúvida, a pessoa confere);
  negada   o texto diz que não exige, dispensa a todos ou proíbe exigir;
  adiada   só será pedido de quem vencer ou for contratado (assinatura, início da execução, entrega).
Dispensa parcial ("salvo", "para microempresas", "se") continua exigida.
Limites: trata uma frase por vez, mais a lista aberta por dois-pontos. Não entende remissão a outro item, tabela, imagem nem ironia do redator.
"""
from __future__ import annotations

import re
import unicodedata

_DE_ATESTADO = r'(?:atestad|certid|declarac)\w*(?: \w+){0,4}? (?:de )?(?:capacidade|aptidao|qualificacao|desempenho|experiencia)|atestad\w*(?! de (?:visita|vistoria))'
_VARIOS = r'(?:0?[2-9]|[1-9]\d|dois|duas|tres|quatro|cinco|seis)(?: ?\([^)]*\))?(?: dois| duas| tres)?(?: ou mais)?'
_SOMA = r'(?:somatori[oa]s?|soma|adicao|acumulacao|cumulacao)'
MENCAO = {
    'certidao_protesto': r'\bprotestos?\b(?! quanto)',
    # "Boas práticas de engenharia" é modo de executar o serviço, não documento.
    'certificado_boas_praticas': r'certific\w*(?: \w+){0,8}? (?:de |em |das? )?boas praticas|boas praticas (?:de|em|para|na) (?:\w+[ ,/]+(?:(?:e|ou|de) )?){0,2}?(?:fabric|distrib|armazen|transport|estocag|manipul|produc)\w*',
    'comprovante_localizacao': r'\balvara|licenca (?:de |para )?(?:localizacao|funcionamento)|comprovante de (?:localizacao|endereco)',
    'idoneidade_financeira': r'(?<!in)idoneidade (?:financeira|bancaria|economic\w+)|(?:atestad|declarac|carta)\w* (?:de idoneidade )?(?:banc|financeir)',
    'integralizado': r'integralizad',
    'licenca_ambiental': r'licenc\w+ (?:de operacao|ambienta|previa)|orgao ambiental',
    # Só o que limita: dois ou mais atestados, um máximo, ou soma proibida. "Um atestado" e "aceita a soma" não limitam.
    'n_min_max_limitacao_atestados':
        rf'(?:minimo|menos|maximo|ate|apresentar|apresentacao|apresentados|exigid[oa]s|exigencia|meio|atraves|quantidade|numero)(?: (?:de|por|minim[oa]|maxim[oa]|os|a))*,? {_VARIOS} (?:{_DE_ATESTADO})'
        rf'|\b(?:dois|duas|tres|quatro|cinco)(?: ou mais)? (?:\([^)]*\) )?(?:{_DE_ATESTADO})|(?:^|[.;:] )0[2-9] (?:\([^)]*\) )?(?:{_DE_ATESTADO})'
        rf'|maximo(?: de)? (?:0?1|um)(?: ?\([^)]*\))? (?:{_DE_ATESTADO})'
        rf'|(?:nao (?:se |sera |serao |e |sao |havera )?(?:\w+ )?(?:permitid|admitid|aceit|admit|permit)\w*|vedad\w+|proibid\w+|inadmitid\w+)(?:(?!aceit|admit|permit)[^.;]){{0,90}}?\b{_SOMA}(?: \w+){{0,6}}? atestad'
        rf'|{_SOMA}(?: \w+){{0,4}}? atestad\w*(?: \w+){{0,4}}? (?:nao (?:sera|serao|e|sao) (?:permitid|admitid|aceit)|(?:e |fica |sera )?(?:vedad|proibid))\w*',
}

PERTO = 140     # letras de cada lado: em edital sem pontuação, a frase inteira junta documentos que nada têm a ver
_VERBO = r'(?:exig|solicit|requer|requisit|cobra|necessari|obrigat|ped(?:id|ir|e\b))\w*'
_SER = r'(?:sera|serao|e|sao|fica|ficam|ficara|ficarao|esta|estao|estara|estarao|seja|sejam)'
# Dupla negação ("não será dispensada") é exigência: sai antes de procurar negação.
_DUPLA = re.compile(rf'(?:nao|nem) (?:se |{_SER} )?(?:\w+ )?(?:dispens|isent|facult|desobrig)\w*|sob pena de|nao apresentacao|nao apresentar\w*|falta d[aeo]|nenhum\w*(?: \w+){{0,4}}? (?:dispens|isent|desobrig)\w*')
_NEGA_ANTES = re.compile(
    rf'nao (?:se )?(?:{_SER} |havera |ha |houve |cabe |pode |podera |poderao |deve |devera )?(?:ser |se )?(?:\w+ )?{_VERBO}|nao (?:se )?(?:impoe|condiciona|faz|fara|precisa)\w*|inexist\w+ (?:de |a |qualquer )?(?:exig|obrigat)\w+|nenhum\w*(?:,? \w+){{0,4}}? (?:{_VERBO}|precis\w+|tera|devera)'
    rf'|\b(?:dispens(?:a|am)-se|(?<!de )(?<!ou )(?<!que )dispensa(?! d[aeo])|dispensam|dispensou|dispensad[oa]s?|isent(?:a|am|as|o|os)|desobrigad\w+|desnecessari\w+|inexigi\w+|prescind\w+|independe\w*)\b'
    rf'|(?:vedad\w+|proibid\w+|veda-se|abstem-se|abster-se|sem)(?: \w+){{0,2}} (?:exig|condicion|solicit|requisit|necessidade|obrigatoriedade)\w*|facultativ\w+')
_NEGA_DEPOIS = re.compile(
    rf'nao (?:se )?(?:{_SER} |havera |constitu\w+ |integra\w* |figura\w* |consta\w* |compo\w+ |faz\w* )(?:\w+ ){{0,2}}?(?:{_VERBO}|requisito|condicao|exigencia|parte|documento|entre|rol|criterio)'
    rf'|{_SER} (?:\w+ )?(?:dispensad[oa]s?(?! d[aeo]s? )|(?:isent|vedad|facultativ|desnecessari|prescindi|inexigi)\w*)|\bdispensad[oa]s?\b(?! (?:[oa]s?|d[aeo]s?) )|nao se (?:exig|solicit|aplica)\w*')
_ADIA = re.compile(
    r'\b(?:no ato|na data|no momento|na fase|quando|por ocasiao|depois|apos|antes|previamente|ate|na)(?: (?:d?[aoe]s?|sua|respectiv\w))*'
    r' (?:assinatura|celebracao|formalizacao|contratacao|adjudicacao|homologacao|inicio|emissao da ordem|recebimento da ordem|primeira entrega|entrega)\b(?! d[aeo]s? (?:propostas?|envelopes?|document))'
    r'|\b(?:antes de|apos|depois de|ao) (?:iniciar|assinar|celebrar|receber|comecar|firmar)\b|\bantes d[ao] primeir[ao]\b|\bemissao da (?:nota de empenho|ordem de (?:inicio|servico))'
    r'|\b(?:assinad|celebrad|firmad)[oa] [oa] (?:contrato|ajuste|ata|termo)|\badjudicado o objeto|\bconvocad[ao] para (?:contratar|assinar|firmar)'
    r'|\b(?:para|condicao (?:de|para|a))(?: [ao])? (?:assinatura|celebracao|formalizacao|inicio)\b'
    r'|\b(?:somente|apenas|exclusivamente|so)(?: \w+){0,4}? (?:contratad|vencedor|adjudicatari|primeir\w+ colocad)\w*'
    r'|\b(?:exig|solicitad|requisitad|apresentad|cobrad|requerid|entregue|providenciad|comprovad|obrigac\w+|responsabilidade|incumb\w+|cab\w+)\w* (?:\w+ )?(?:pel|d|n)?[ao](?: (?:empresa|licitante|futur[ao]))* (?:contratad|adjudicatari)[ao]\b'
    r'|\b(?:exig|solicit|requisit)\w* (?:\w+ )?(?:d|n)?[ao] (?:(?:empresa|licitante) )?vencedor'
    r'|\b[ao] (?:futur[ao] )?(?:contratad|adjudicatari)[ao] (?:devera|apresentara|providenciara|comprovara|entregara|tera|fica|ficara|obriga)')
_NA_HABILITACAO = re.compile(r'(?:na|para|para a|para fins de|fase de|documentos (?:\w+ )?(?:de|para)|envelope de|junto com a|a titulo de|efeito de) habilitacao')
_NAO_NA_HABILITACAO = re.compile(r'(?:nunca|nem|nao(?: \w+){0,5}?|vedad\w+(?: \w+){0,3}?) na (?:fase de )?habilitacao')
_TODOS = re.compile(r'\b(?:todas as (?:empresas|licitantes|participantes|proponentes)|todos os (?:licitantes|participantes|proponentes|interessados))')
_PARCIAL = re.compile(r'\b(?:exceto|salvo|ressalvad\w+|desde que|a menos|(?<!nao )(?<!-)(?<!por )se (?!tratar|exig|faz)\w+|caso|quando(?! d[aeo])|microempres\w+|pequeno porte|mei|filia(?:l|is)|cadastrad\w+|sicaf|quem|aquel\w+|empresas (?:com|que)|licitantes? (?:que|com|constituid\w+))\b')
# "não se exigindo, contudo, alvará": entre vírgulas a palavra não abre oração.
_ADVERSATIVA = r'(?:,? mas|(?:, | )(?:porem|contudo|entretanto|todavia)(?!,)|,? enquanto|,? ao passo que|,? (?:bastando|permanecendo|mantid[oa]s?)|,? ja (?:o|a|os|as))\b'
_NOVA_ORDEM = r',? (?<!nao )(?:devendo|sendo|dever(?:a|ao)|(?:sera|serao|e|sao) (?:exigid|obrigatori|necessari|indispensave)\w+|exig(?:e|indo)-se)\b'
_MARCA = re.compile(r'\s*(?:[a-z]{1,2}|\d+(?:\.\d+)*|[ivx]+)\s?[).\-–]\s')


def plano(t: str) -> str:
    return re.sub(r'\s+', ' ', ''.join(c for c in unicodedata.normalize('NFD', t) if not unicodedata.combining(c))).strip().lower()


def _frases(t: str) -> list[tuple[str, str]]:
    """(frase, cabeçalho de lista que vale para ela). Cabeçalho termina em dois-pontos e vale enquanto houver marca de item ou ponto e vírgula."""
    saida, cab, fim = [], '', ''
    for m in re.finditer(r'(.*?)(; |: |(?<!\bn)(?<!\bart)(?<!\bno)(?<!\bnum)(?<!^\w)(?<! \w)\. |(?<= )(?=[a-z]\) )|$)', t):
        s, sep = m[1], m[2]
        if not s.strip():
            fim = sep or fim
            continue
        if cab and not (fim == ': ' or fim == '; ' or _MARCA.match(s)):
            cab = ''
        saida.append((s, cab))
        if sep == ': ':
            cab = s
        fim = sep
    return saida


def _estado(s: str, ini: int, fim: int, cab: str) -> str:
    # A oração vizinha não decide sobre este documento. Para a negação, "deverá" e "será exigido" também abrem oração nova.
    ultima = max([m.start() for m in re.finditer(_ADVERSATIVA, s[:ini])], default=0)
    corte = re.search(_ADVERSATIVA, s[fim:])
    antes, depois, cab = s[ultima:ini][-PERTO:], s[fim:fim + corte.start() if corte else len(s)][:PERTO], cab[-PERTO:]
    ordem = max([m.start() for m in re.finditer(_NOVA_ORDEM, antes)], default=0)
    nega = _NEGA_ANTES.search(_DUPLA.sub(' ', antes[ordem:])) or _NEGA_DEPOIS.search(_DUPLA.sub(' ', depois)) or _NEGA_ANTES.search(_DUPLA.sub(' ', cab))
    oracao = f'{antes} {depois}'
    if (_ADIA.search(oracao) or _ADIA.search(cab)) and (nega or not _NA_HABILITACAO.search(_NAO_NA_HABILITACAO.sub(' ', oracao))):
        return 'adiada'
    return 'negada' if nega and (_TODOS.search(oracao) or not _PARCIAL.search(f'{cab} {oracao}')) else 'exigida'


def achados(texto: str) -> list[dict]:
    """Cada menção: rotulo, estado e a frase (sem acento, em minúsculas) para a pessoa localizar no edital."""
    r = []
    for s, cab in _frases(plano(texto)):
        for k, padrao in MENCAO.items():
            for m in re.finditer(padrao, s):
                r.append({'rotulo': k, 'estado': _estado(s, *m.span(), cab), 'trecho': f'{cab}: {s}' if cab else s})
    return r


def exigidas(texto: str) -> set[str]:
    return {a['rotulo'] for a in achados(texto) if a['estado'] == 'exigida'}
