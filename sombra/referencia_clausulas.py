"""Localiza exigências de habilitação num edital e diz se o texto exige, nega, adia ou não deixa claro. Sem rede, sem banco e fora do score.

Só biblioteca padrão. Quatro estados, mais NAO_CITADO:
  EXIGIDO       há palavra de ordem ligada ao documento, ou item de lista sob título de habilitação;
  NEGADO        o texto diz que não exige, dispensa a todos, proíbe exigir ou retirou a exigência;
  ADIADO        só quem vencer ou for contratado apresenta, depois;
  INCONCLUSIVO  dúvida, contradição entre trechos ou documentos, menção sem ordem: uma pessoa precisa ler.
Incerteza nunca vira EXIGIDO. Alerta é só o EXIGIDO com trecho literal, documento, página e regra; o resto vai para revisão.
Alerta é pergunta para quem lê o edital, nunca irregularidade: as sete exigências podem ser legítimas.
Limites: não lê imagem, não abre o documento a que o texto remete e não julga se a exigência cabe.
"""
from __future__ import annotations

import re
import unicodedata
from bisect import bisect_right
from functools import lru_cache

EXIGIDO, NEGADO, ADIADO, INCONCLUSIVO, NAO_CITADO = 'EXIGIDO', 'NEGADO', 'ADIADO', 'INCONCLUSIVO', 'NAO_CITADO'

# ---------------------------------------------------------------- o que procurar (texto sem acento, em minúsculas)
_ATESTADO = r'(?:atestad|certid|declarac)\w*(?: \w+){0,4}? (?:de )?(?:capacidade|aptidao|qualificacao|desempenho|experiencia)|atestad\w*(?! de (?:visita|vistoria|idoneidade))'
_VARIOS = r'(?:0?[2-9]|[1-9]\d|dois|duas|tres|quatro|cinco|seis)(?: ?\([^)]*\))?(?: dois| duas| tres)?(?: ou mais)?'
_SOMA = r'(?:somatori[oa]s?|soma|somar|somados?|somadas|somem|adicao|acumulacao|cumulacao|conjugacao|agrupamento|aglutinacao|cumulo)'
_PROIBE = r'(?:(?:nao|nem) (?:se |sera |serao |é |sao |havera |podera |poderao |pode )?(?:ser )?(?:\w+ )?(?:permitid|admitid|aceit|admit|permit|consider|somad)\w*|vedad\w+|veda-se|vedam? (?=[ao] )|defes[oa]|proibid\w+|inadmitid\w+|inadmissive\w+|impossibilidade|proibicao|vedacao|(?<!nao )(?<!nao se )proibe\w*)'
MENCAO = {
    'certidao_protesto': r'titulos protestados[^.;]{0,90}certid\w+|certid\w+[^.;]{0,60}titulos protestados|\bprotestos?\b(?! (?:quanto|contra|por ))',
    # "Boas práticas de engenharia" é modo de executar o serviço, não documento.
    'certificado_boas_praticas': r'certific\w*(?: \w+){0,8}? (?:de |em |das? )?boas praticas|boas praticas (?:de|em|para|na) (?:\w+[ ,/]+(?:(?:e|ou|de) )?){0,2}?(?:fabric|distrib|armazen|transport|estocag|manipul|produc)\w*|\bcbpf\w*\b',
    'comprovante_localizacao': r'\balvaras?\b(?! (?:de licenca )?(?:sanitari|d[ae] vigilancia))|licenca (?:\w+ )?(?:de |para )?(?:localizacao|funcionamento)|comprovante de (?:localizacao|endereco)',
    'idoneidade_financeira': r'(?<!in)idoneidade (?:\w+ e )?(?:financeira|bancaria|economic\w+)|(?:atestad|declarac|carta)\w* (?:de (?:idoneidade|referencia) )?(?:banc|financeir)\w*|(?:atestad|declarac|carta)\w* (?:\w+ ){1,4}?(?:instituicao financeira|instituicao bancaria|banco)\b|idone\w+ financeiramente|referencias? bancarias?|(?:atestad|declarac|carta)\w*(?: \w+){1,6} idoneidade (?=(?:\w+ ){0,4}banc)',
    'integralizado': r'(?:r\$ ?[\d.,]+|montante|valor)(?:[^.;]|\.(?=\d)){0,30} integralizad\w*|(?<!nao )integraliza(?:d\w*|cao|r)\b(?=(?:[^.;]|\.(?=\d)){0,80}capital)|capital(?:[^.;]|\.(?=\d)){0,110}?(?<!nao )integraliza(?:d\w*|cao)|integralizar(?: o)? capital',
    'licenca_ambiental': r'licenc\w+ (?:\w+ )?(?:de operacao|operacional|ambienta\w*|previa)|licenc\w+[^.;]{0,60}? orgao (?:\w+ )?(?:de )?(?:ambiental|meio ambiente)',
    # Só o que limita: dois ou mais, um máximo, ou soma proibida. "Um atestado" e "aceita a soma" não limitam.
    'n_min_max_limitacao_atestados':
        rf'\b(?:minimo|menos|maximo|ate|apresentar|apresentacao|apresentados|exigid[oa]s|exigencia|meio|atraves|mediante|quantidade|numero|com|exigir|limite)(?: (?:de|por|minim[oa]|maxim[oa]|os|a))*,? {_VARIOS} (?:{_ATESTADO})'
        rf'|\b(?:dois|duas|tres|quatro|cinco)(?: ou mais)? (?:\([^)]*\) )?(?:{_ATESTADO})|(?:^|[.;:)] )0[2-9] (?:\([^)]*\) )?(?:{_ATESTADO})'
        rf'|maximo(?: de)? (?:0?1|um)(?: ?\([^)]*\))? (?:{_ATESTADO})'
        rf'|atestad\w*(?:(?! e | ou )[^.;]){{0,70}}?(?:limitad[oa]s? a|(?:em|no) (?:numero |quantidade )?(?:minim[oa]|maxim[oa])(?: de)?|(?:em )?numero (?:nao )?(?:superior|inferior) a|nao (?:superior|inferior) a) {_VARIOS}\b(?! ?(?:%|anos?|mes|dias?|unidades|vezes))'
        rf'|{_PROIBE}(?:(?!aceit|admit|permit)[^.;]){{0,90}}?\b{_SOMA}(?:,? \w+){{0,8}}? atestad\w*'
        rf'|atestad\w*[^.;]{{0,60}}? (?:ao|pelo|no) (?:menos|minimo),? {_VARIOS} (?:tomador|contratante|cliente|emitente|contrato|orgao|pessoa)\w*'
        rf'|{_PROIBE}(?:(?!aceit|admit|permit)[^.;]){{0,60}}?\batestad\w*(?: \w+){{0,4}}? {_SOMA}'
        rf'|(?<![\d.])\b{_VARIOS} (?<!^\d )atestados\b(?! (?:de (?:visita|vistoria|idoneidade)|banc))|atestad\w*(?: \w+){{0,3}}? (?:nao se somam|sem soma)|\batestados?\W+(?:quantidade|numero) (?:minim|maxim)\w+\W+(?:0?[2-9]|dois|tres)\b|\b{_VARIOS} (?:declarac|certid)\w* de (?:clientes|tomadores|contratantes)|atestad\w*[^.;]{{0,60}}? nao (?:poderao|podem|serao|se) (?:ser )?somad\w*|\bsem (?:possibilidade de |admissao de )?{_SOMA}\b|(?:numero|quantidade) de atestados[^.;]{{0,60}}?(?:superior|inferior|excede\w*|maxim\w+|minim\w+|limitad\w+|ultrapass\w+) (?:a |de |os )?{_VARIOS}\b'
        rf'|\b{_SOMA}(?:,? \w+){{0,6}}? atestad\w*(?: \w+){{0,6}}? {_PROIBE}|atestad\w* (?:que )?(?:{_PROIBE}|nao poderao) (?:\w+ ){{0,3}}?{_SOMA}'
        rf'|(?:unico|um so|mesmo) atestado(?=[^.;]{{0,80}}(?:{_PROIBE})[^.;]{{0,40}}{_SOMA})',
}
MENCAO_RE = {k: re.compile(v) for k, v in MENCAO.items()}
_ATE = 'n_min_max_limitacao_atestados'
# Diz que não há limitação: um atestado basta, ou a soma é aceita.
_SEM_LIMITE = re.compile(
    rf'(?<!maximo de )(?<!maximo )\b(?:1|01|um)(?: ?\((?:um|1|01)\))?(?: ou mais)? (?:unico )?(?:{_ATESTADO})'
    rf'|(?<!nao )(?<!nem )(?:sera |serao |é |sao |fica )?(?:admitid|permitid|aceit|admite|permite|facultad|possivel|podera)\w*(?:-se)?(?:(?!vedad|proibid|\bnao\b)[^.;]){{0,60}}?\b{_SOMA}(?: \w+){{0,8}}? atestad\w*'
    rf'|\b{_SOMA}(?: \w+){{0,4}}? atestad\w*(?: \w+){{0,4}}? (?<!nao )(?:sera|serao|é|sao|fica) (?:admitid|permitid|aceit)\w*')
SEM_LIMITE_FRACO = re.compile(r'(?:1|01|um)\b')     # "um atestado" pode conviver com um mínimo maior para outra parcela
_LIVRE = re.compile(rf'(?:nao (?:ha|existe|havera|se fixa|se estabelece|estabelece|fixa|se exige|se exigira|sera exigido)|sem|inexiste|tampouco se fixa)(?: \w+){{0,3}}? (?:limit|restric|numero (?:minimo|maximo)|quantidade (?:minima|maxima))\w*(?: \w+){{0,8}}? (?:atestad\w*|quantidade)|quantos atestados|atestad\w*(?:\([a-z]\))?,? (?:\w+ ){{0,6}}?(?:sem (?:limite|restricao|numero maximo)|(?<!nao )poderao ser (?:livremente )?(?:somad|agrupad|conjugad)\w*)'
                    rf'|{_SOMA}(?:,? \w+){{0,5}}? (?:atestad\w*|deles)(?: \w+){{0,3}}? livre|{_PROIBE}(?: \w+){{0,4}}? (?:limitar|proibir|restringir|fixar|estabelecer|proibicao|vedacao|limitacao)\b[^.;]{{0,60}}?atestad\w*')
_UNICO = re.compile(r'(?:em|por|num|mediante|de) (?:apenas )?(?:um )?(?:so|unico) (?:e mesmo )?atestado|(?:em|por) (?:(?:apenas|somente) um atestado|atestado unico)')
_NUMERO_SOLTO = re.compile(r'(?:ao menos|no minimo|pelo menos|no maximo|ate|maximo de|minimo de),? (?:0?[2-9]|dois|tres|quatro|cinco)(?: \([^)]*\))?(?=[,;.]| (?:referent|distint|emitid|diferent|deles|de contrat|de client))')
_INTEIRO = re.compile(r'quantitativ|quantidade|integral|inteir|totalidade|acumulacao|sem soma|experiencia de \d|de uma so vez|metragem|\bconst(?:ar|e|em|ara|arao) (?:de|em)|(?:vedad\w+|proibid\w+|defes[oa]|sem) (?:[ao] )?(?:soma|cumul|aglutin)')
SOMA_COM_CONDICAO = re.compile(rf'\b{_SOMA}(?:,? \w+){{0,8}}? atestad\w*[^.;]{{0,60}}?(?:desde que|apenas|somente|exclusivamente|concomitant|simultane|no mesmo periodo|condicionad)[^.;]*')

# ---------------------------------------------------------------- palavras que decidem
_SER = r'(?:sera|serao|seria|seriam|é|sao|foi|foram|fica|ficam|ficara|ficarao|esta|estao|estara|estarao|seja|sejam|ser|torna-se|tornam-se)'
_VERBO = r'(?:exig|solicit|requer|requisit|cobra|necessari|obrigat|ped(?:id|ir|e\b)|impost|impo[er]|demanda)\w*'
_GRUPO = r'(?:microempres\w+|pequeno porte|\bme\b|\bepp\b|\bmei\b|microempreendedor\w*|cooperativ\w+|filia(?:l|is)|cadastrad\w+|sicaf|\bcrc\b|pessoas? fisicas?|estrangeir\w+|startups?|recem[- ]constituid\w+|constituid\w+ (?:ha|no)|consorci\w+|(?:para|aos?|pelos?|por) (?:os? )?(?:fabricantes?|importador\w*|distribuidor\w*|revendedor\w*)|baixo risco|(?:empresas|licitantes?|proponentes?|atividades?) (?:que|com|cuj\w|dispensad\w|isent\w) (?!participa)|lotes? \w+|itens? \d+|quem ja|que ja (?:tenha|possu|apresent)\w*)'
_NADA = r'(?:requer\w*|pede|pediu|pedido|pleite\w*|postul\w*|solicit\w*)(?: (?:a|de|pela|o))? (?:supressao|exclusao|retirada|dispensa)(?: d[aeo]s?)?(?: exigenc\w+)?|impugnac\w+ (?:a|ao|da|do) exigenc\w+|(?:liminar|decisao|medida|ato) que (?:havia |tinha )?(?:suspend|retir|exclu|afast)\w* a exigenc\w+[^.;]{0,60}? (?:revogad|cassad|derrubad|reformad)\w*'
_DUPLA = (rf'(?:nao|nem) (?:se )?(?:{_SER} |podera |poderao |havera )?(?:ser )?(?:\w+ )?(?:dispens|isent|facult|desobrig|relevad|suprid|retirad|suprimid|excluid|afastad|reduzid)\w*(?: nem (?:dispens|isent|retirad|reduzid|excluid)\w*)?'
          rf'|nenhum\w*(?:,? \w+){{0,12}}? (?:dispens|isent|desobrig|liberad)\w*|nao exime\w*|nao (?:pode|podera|sera|podem|poderao)(?: ser)? (?:substituid|suprid|trocad)\w*|dispensa\w*[^.;]{{0,20}}? nao (?:se )?(?:estende|alcanca|abrange|aplica)\w*|(?:mas|porem|e) nao d[aeo]s?\b|sem (?:qualquer |possibilidade de )?dispensa'
          rf'|(?:a )?(?:nao|falta de|ausencia d[aeo]s?|omissao d[aeo]s?) (?:apresentacao|entrega|juntada|comprovacao)|(?:deixar|deixarem) de (?:\w+ )?(?:apresent|comprov|junt|entreg|exib)\w*'
          rf'|nao (?:apresent|comprov|junt|entreg|exib|possu)(?:ar|arem|e|em|uir|uirem|ir|irem)\b(?! ?[):])|nao const(?:ar|em|e)\b|(?:falta|ausencia) d[aeo]s?|sob pena d[eao] (?:\w+ ?){{1,3}}')
_SEM_EFEITO = (rf'(?:nao|nem|nunca|jamais) (?:\w+ ){{0,3}}?(?:implic|acarret|ger|caus|ensej|lev|import|motiv|result|conduz|imped|obst)\w* (?:\w+ ){{0,4}}?(?:inabilita|desclassifica|exclusao|habilitacao|participa)\w*|(?:vedad\w+|(?:ilegal|indevid[oa]|incabivel)[^.;]{{0,40}}?|em nenhuma hipotese|nenhum\w* \w+|nao (?:sera|serao|podera|poderao))(?: \w+){{0,5}}? inabilita\w*(?! se )(?:(?: \w+){{0,5}}? que (?:deixarem de|deixar de|nao) (?:apresent|entreg|junt|comprov)\w*|(?: \w+){{0,3}}? (?:por|pela|em razao d[aeo])(?: (?:deixar|nao|falta|ausencia))?(?: d[aeo])?(?: (?:apresenta|entrega|junta)\w*)?)?')
_NEGA = (rf'(?:nao|nem) (?:o |a |os |as )?(?:apresentara|apresentarao|juntara|juntarao|entregara|entregarao|precisara|precisarao|enviara|enviarao|comprovara|comprovarao|necessita\w*|tem de|tem que)\b|nao (?:deve|devera|deverao|podera|poderao|pode|cabe|cabera)(?: \w+){{0,5}}? (?:exigir|solicitar|requerer|cobrar|pedir|vir com|apresentar|juntar|acompanhar)\b|nao compreende\w*|nao fixa\w*|(?:nao|nem) (?:é|sao|sera|serao) (?:\w+ )?(?:condicao|requisito|pressuposto|documento)\b|nao se admit\w* (?:a )?(?:cobranca|exigencia)|vedad[oa]s?(?= (?:os |as )?(?:atestad|certid|certific|alvar|licen|declarac|carta))|liberad[oa]s?|por conta d[ao] (?:municipio|contratante|administracao|estado|orgao)|(?:contratante|administracao|orgao) ja (?:detem|possui)|vedad\w+[^.;]{{0,70}}? seguintes exigencias|nao apresentar:?$|nao apresentar\)|abst(?:enha|enham|em|era|erao)-se[^.;]{{0,30}}? (?:apresent|junt|envi|entreg)\w*|nao menciona\w*|nao prejudica\w*|nada se (?:cobra|exige)|nao ha (?=[^.;]{{0,80}}a comprovar)'
         rf'|(?:nao|nem|tampouco|nunca|jamais) (?:mais )?(?:se )?(?:lhes? )?(?:{_SER} |havera |ha |houve |cabe |cabera |pode |podera |poderao |podem |deve |devera |deverao |vai |precisa )?(?:ser |se |mais |haver )?(?:(?!houver)\w+ )?{_VERBO}'
         rf'|(?:nao|nem|tampouco) (?:mais )?(?:se )?(?:impoe|estabelece|estipula|condiciona|precis|constitu|integra|figura|consta|compoe|faz parte|contempla|preve|inclui|se aplica|aplica|vigora|prevalece|subsiste|havera (?:exig|necess)|ha (?:exig|necess|obrig))\w*'
         rf'|(?:nao|nem) (?:tera|terao|tem|devera|deverao|deve|devem) (?:de |que )?(?:\w+ )?(?:apresent|comprov|junt|entreg|exib|encaminh|envi)\w*'
         rf'|inexist\w+ (?:de |a |qualquer )?(?:exig|obrigat|necess)\w+|(?:em )?nenhum\w*(?:,? \w+){{0,20}}? (?:{_VERBO}|precis\w+|tera|devera|necessit\w+)|ninguem (?:\w+ )?(?:precis|sera|tera)\w*'
         rf'|\b(?:dispensa-se|dispensam-se|(?<!de )(?<!ou )(?<!que )dispensa(?! d[aeo]s? (?:licita|licenc|alvara|registro))|dispensam|dispensou|dispensad[oa]s?|dispensar|dispensavel|dispensaveis|dispensando(?:-se)?|isent(?:a|am|as|o|os|ar)|isencao|desobrigad\w+|desobrig\w+|desnecessari\w+|inexigi(?:vel|veis|d\w+)|prescind\w+|desonerad\w+)\b'
         rf'|(?:é |ser )preciso(?<=nao é preciso)|(?:vedad\w+|proibid\w+|veda-se|abstem-se|abstera|abster-se|sem|ilegal|indevid\w+|incabivel)(?:,? \w+){{0,4}}? (?:exig|condicion|solicit|requisit|necessidade|obrigatoriedade|cobranca|pedir|imposicao)\w*|facultativ\w+|a criterio d[ao] licitante')
_RETIRA = (r'(?<!indeferid)(?<!requer )\b(?:a |com a )?(?:supressao|exclusao|retirada) d[aeo]s? (?=(?:\w+ ){0,3}?(?:exig|item|alinea|certif|certid|alvar|licen|atest|docum|requis|capit))|(?:excluir|suprimir|eliminar|afastar|retirar) (?:a |o |as |os )?(?=exig|item|requis|alinea|docum|certi|alvar|licen|atest|capit)|(?:suprimid|suprimi|suprime|suprima|exclua-se|retire-se|retira-se|elimin[ae]-se|(?:elimin|suprim|exclu|retir)[aei]ndo-se|excluid|exclui|retirad(?!a? d[oa]s? edita)|retira-se|retiram-se|revogad|eliminad|cancelad|afastad|removid|abolid|extint)\w*|deix\w+ de (?:ser )?(?:exig|ped|solicit|requer|condicao|requisito|obrigat|necess|const|vigor|valer|integr|figur|cobr)\w*'
           r'|torn\w+ sem efeito|sem efeito|\bcai(?:u|ram)? a\b|desconsider(?:ad\w+|e|em|ar)\b|erro (?:material|de digitacao)|nao (?:mais )?(?:prevalece|subsiste|vigora|existe)\w*|tornad\w+ insubsistente')
_DUVIDA = (rf'(?:podera|poderao|pode|podem|podendo)(?: a \w+)?(?:,? \w+){{0,5}}?,? (?:ser )?(?:{_VERBO}|cobrad\w+)|(?:podera|poderao|pode|podem) (?:vir a )?ser (?:instad|chamad|convocad|intimad|convidad|notificad)\w* a|a criterio d[ao] (?!licitante)\w+|(?:se|quando|caso) (?:for o caso|couber|cabivel|aplicavel|necessari\w+|exigid\w+|exigivel|solicitad\w+|requerid\w+|pertinente)|(?:se|quando) (?:(?:assim|a|o|atividade|lei|legislacao|norma) ){{1,4}}(?:\w+ )?(?:exig|requer|solicit)\w+|quando exigi\w+|se exigi(?:do|da|vel)\w*|podera(?:o)? ser (?:dispensad|limitad)\w*'
           rf'|se houver\b|_{{3,}}|nao disponive(?:l|is)|ilegivel|preencher|a ser(?:em)? (?:oportunamente )?(?:divulgad|publicad|definid|informad|disponibilizad|disciplinad|fixad)\w*|(?:ainda )?nao (?:disponibilizad|publicad|anexad|divulgad)\w*|(?:vier|venha) a ser (?!contratad)|(?:observar|obedecer|seguir|consta)\w* (?:o |ao |a |do |no |as |os )*(?:disposto|que couber|caderno|regulamento|ato proprio)|conforme o caso,? (?:sera|podera|serao)|no que couber|o que couber|eventualmente|se necessario|onde se le|sera (?:oportunamente )?(?:definid|avaliad|informad|divulgad)\w*|a definir|a confirmar|em analise|sob analise|recomenda-se|recomendavel|preferencialmente|desejavel|sugere-se')
_MOMENTO = (r'\b(?:nesse|naquele) (?:momento|ato)\b|\bnessa (?:ocasiao|oportunidade)|\bso entao\b|\bhora de assinar|\bquando for assinar|\b(?:no ato|na data|no momento|na fase|na etapa|na ocasiao|quando|por ocasiao|depois|apos|antes|previamente|previa|ate|na|no|com|desde|contad\w+|para fins)(?: (?:d?[aoe]s?|sua|respectiv\w|efetiva|dias?|data))*'
            r' (?:assinatura|celebracao|formalizacao|contratacao|adjudicacao|homologacao|inicio|emissao da ordem|recebimento da ordem|ordem de (?:inicio|servico)|(?:cada entrega|fim d[ao] certame|resultado|primeir[ao] (?:lote|pedido|entrega|fornecimento|retirada|medicao|remessa|fatura))|entrega|execucao|mobilizacao|fase contratual|convocacao|posse)\b(?! d[aeo]s? (?:propostas?|envelopes?|document|habilitacao|certame|lances))'
            r'|\b(?:antes de|apos|depois de|ao|para) (?:iniciar|assinar|celebrar|receber|comecar|firmar|contratar|retirar|mobilizar)\b|\b(?:que assinar a ata|vi(?:er|r) a ser contratad\w+)|\bantes d[ao] (?:primeir|ordem|inicio|assinatura)\w*|\b(?:vencedor|declarad)\w*[^.;]{0,60}? tera (?:o )?(?:prazo|\w+ dias)|\bvencedor\w*[^.;]{0,40} (?:prazo de|em ate)|\bemissao da (?:nota de empenho|ordem de (?:inicio|servico|fornecimento))'
            r'|\b(?:assinad|celebrad|firmad|formalizad)[oa] [oa] (?:contrato|ajuste|ata|termo|instrumento|contratacao)|\b(?:adjudicad|homologad)[oa] [oa] \w+|\b(?:convocad|chamad)[ao]s? (?:para|a) (?:contratar|assinar|firmar|celebrar|assinatura)|encerrad[ao] [ao] (?:certame|disputa|licitacao|fase de habilitacao)'
            r'|\b(?:para|condicao (?:previa )?(?:de|para|a|da))(?: [ao])? (?:assinatura|celebracao|formalizacao|inicio|contratacao)\b|\b(?:fase|etapa) (?:de contratacao|contratual|de execucao)|\bdurante a (?:execucao|vigencia)|\b(?:ao|pelo) (?:fiscal|gestor)\b(?! d[eao] (?!contrato))|\bdias? (?:uteis |corridos )?(?:apos|da|contados da|depois da) (?:assinatura|convocacao|homologacao|adjudicacao|ordem)')
_CONTRATADA = r'(?<!ser )(?<!sede da )\b(?:contratad[ao]|adjudicatari[ao]|futur[ao] contratad[ao]|[oa] adjudicad[oa](?! [oa]\b)|detentor[a]? da ata|fornecedor[a]? registrad[ao])\b'
_VENCEDORA = r'(?<!lance )(?<!proposta )(?<!lances )\b(?:vencedor[ae]?s?|empresa que ganhar|quem (?:ganhar|vencer)|que (?:vencer|ganhar)|beneficiari[ao] da ata|primeir[ao] colocad[ao]|mais bem classificad[ao]|declarad[ao] vencedor[a]?|arrematante)\b'
_ORDEM_FORTE = (rf'(?:dever(?:a|ao|ia)|devem?|tera|terao|tem|cumpre|cabe|incumbe|compete)(?:,? (?!nao\b)[\w-]+){{0,16}}?,? (?:apresent|comprov|junt|entreg|exib|encaminh|envi|anex|possu|demonstr|inclu|instru|dispor|ter|conter|constar|ser|estar|integr|acompanh|figur|mostr|traz|vir|mand|colig|colacion|fazer prova|instruir)\w*'
                rf'|\b(?:exig(?:e|em|ir|idas?|idos?|iveis|ivel|indo|encia|encias)(?:-se|-se-ao|-se-a)?|exigir-se-a|exigir-se-ao|requer(?:em)?(?:-se)?|solicita-se|solicitam-se|obrigatori[oa]s?|obrigatoriamente|obrigatoriedade|obrigad[oa]s?|indispensave(?:l|is)|imprescindive(?:l|is)|necessari[oa]s?|requisitos?|condicao (?:de|para(?: a)?) (?:habilitacao|participacao)|sine qua non|envie|mande|anexe|traga|inclua|pede-se|se pede|pedem-se|pedimos|mantem-se|manutencao (?:como|d[ao] exigencia)|mostre|mantida|mantido|permanece\w*|conserva\w*|contera|conterao|acompanhara|dever d[ao] licitante)\b'
                rf'|(?:sera|serao|far-se-a|é|ha de ser) (?:(?:feit|comprovad|demonstrad|aferid|provad|atestad)\w* )?(?:mediante|por meio|por,? |atraves|pel[oa]s? |com )|nao (?:sera|seja|serao) habilitad\w*|nao passara|habilitad\w* sem\b|habilitad[ao]s (?:as|os) \w+ que juntarem|(?:somente|apenas|so) (?:serao|sera|poderao ser|podera ser) habilitad\w*|sem (?:o|a) (?=[^.;]{{0,120}}? nao (?:sera|serao|passara|podera|podemos))|\bprecis(?:a|am|ara|arao) (?:de |ter|possu|apresent|comprov|junt|entreg|envi|mostr|mand)\w*|exibindo|fizer(?:em)? prova|que (?:instruir|apresentar|juntar|comprovar)(?:em)?|habilitad[ao]s? (?:mediante|por meio)|(?:inclua|acrescente|insira)m?-se|fica(?:m)? (?:incluid|acrescentad)\w*|nao passa na habilitacao|sem (?:[oa]s? )?qua(?:l|is) [^.;]{{0,40}}? inabilitad\w*|participacao (?:\w+ )?(?:depende|condiciona\w*)|as demais (?:\w+ )?(?:apresentam|entregam|juntam)|(?:somente|apenas|so) o (?:capital|montante|valor)[^.;]{{0,70}}? (?:aceito|computado|considerado|contado)'
                rf'|\b(?:apresent|comprov|junt|entreg|exib|anex|encaminh|envi|demonstr|inclu|instru)(?:arao|irao)\b|\b(?:apresentar[aá]?|apresentarao|comprovar[a]?|comprovarao|juntar[a]?|juntarao|entregar[a]?|entregarao|exibir[a]?|exibirao|anexar[a]?|encaminhar[a]?|encaminharao|enviar[a]?|trara|instruira|demonstrar[a]?|demonstrarao|possuir|farao? prova|fazer prova|(?<!que )apresente[m]?|(?<!que )comprove[m]?)\b|\b(?:inabilita|inabilitacao|desclassifica|inabilitad[ao]s?|excluid[ao]s? do certame|eliminad[ao]s? do certame)\w*\b|(?:sera|serao) (?:exigid|solicitad|cobrad|requisitad|conferid|verificad)\w*|(?:integra|integram|compoe|compoem|constitu\w+|figura|consta) (?:\w+ ){{0,4}}?(?:rol|document|requisit|exigenc|condic|habilitac)\w*')
_ORDEM_FRACA = r'\b(?:apresentacao|comprovacao|prova|juntada|comprovante|entrega) d[aeo]s?\b|\bprova de que\b'
_HABILITA = (r'(?:\bna|\bpara|\bde|\bda|\bd[ao]s documentos (?:de|para)|\ba|\bem|\bfase de|\bsua|\be) (?:a )?(?:habilitacao|qualificacao (?:tecnica|economic\w+|financeir\w+))|\bhabilitar-se|\bhabilitar\b|\b(?:da|dos?|de|sobre) (?:documentos?|documentacao)(?: (?:de|para)(?: a)? habilitacao| exigid\w+)?$'
             r'|(?:^|^[\w.)]{1,8} (?:- )?)(?:habilitacao|qualificacao|documentos? (?:de|para)(?: a)? habilitacao|documentacao)|(?:prova d[ae] |)(?:capacidade|situacao|boa situacao) (?:economic|tecnic|financeir)\w*|documentos? (?:tecnic|economic|fisca|juridic|exigid|necessari|obrigatori)\w*|documentacao (?:tecnic|economic|exigid)\w*|se habilitar|envelope (?:n\w* )?(?:\d+|de documentos|de documentacao|de habilitacao|a|b)|condicoes de participacao|para (?:participar|participacao)|\b(?:todas as|todos os|cada|qualquer) (?:licitantes?|proponentes?|participantes?|interessad\w+|concorrentes?)')
_CONDICAO = rf'\b(?:exceto|salvo|ressalvad\w+|a menos que|excetuad\w+|excecao|desde que|(?:se|caso|quando) [^,.;]{{3,80}})|para (?:as |os )?{_GRUPO}'
_ADVERSATIVA = r'(?:,? mas\b|(?:, | |^)(?:porem|contudo|entretanto|todavia|no entanto)\b(?!,)|,? enquanto(?: que)?\b|,? ao passo que\b|,? ja (?:o|a|os|as|em relacao)\b|,? bastando\b|, salvo\b|,? exceto\b|; )'
_RE = {n: re.compile(p) for n, p in (('nada', _NADA), ('sem_efeito', _SEM_EFEITO), ('dupla', _DUPLA), ('retira', _RETIRA), ('nega', _NEGA), ('duvida', _DUVIDA), ('forte', _ORDEM_FORTE), ('fraca', _ORDEM_FRACA))}
MOMENTO, CONTRATADA, VENCEDORA, HABILITA, CONDICAO = (re.compile(p) for p in (_MOMENTO, _CONTRATADA, _VENCEDORA, _HABILITA, _CONDICAO))
GRUPO = re.compile(_GRUPO)
TODOS = re.compile(r'\b(?:tod[ao]s (?:as |os )?(?:empresas|licitantes|participantes|proponentes|concorrentes|interessad\w+)|qualquer (?:licitante|proponente|concorrente|participante)|para todos|para todas|independentemente d[eo])')
# Validade ou data de emissão contada até a assinatura não adia a entrega do documento.
_VALIDADE = re.compile(r'(?:validade|valid[ao]s?|sem prejuizo|alem d|estimad\w+|valor|montante|orcad\w+|vigente|vigencia|vigor|emitid\w+|expedid\w+|atualizad\w+|antecedencia|inferior|superior|anterior|durante|mantid\w+|manter)[^,;.:]{0,70}$')

# ---------------------------------------------------------------- texto com posição


@lru_cache(maxsize=None)
def _letra(ch: str) -> str:
    ch = {'–': '-', '—': '-', '“': '"', '”': '"', '’': "'", 'º': 'o', 'ª': 'a'}.get(ch, ch)
    return ''.join(c.lower()[:1] for c in unicodedata.normalize('NFD', ch) if not unicodedata.combining(c))


def _normal(texto: str) -> tuple[str, list[int]]:
    """Texto sem acento, em minúsculas, com espaços juntos, e a posição original de cada letra."""
    p, onde = [], []
    for i, ch in enumerate(texto):
        if ch in 'éÉ' and not texto[i - 1:i].isalnum() and not texto[i + 1:i + 2].isalnum():        # o verbo "é" não pode virar a conjunção "e"
            p.append('é')
            onde.append(i)
            continue
        if ch.isspace():
            if p and p[-1] != ' ':
                p.append(' ')
                onde.append(i)
            continue
        for c in _letra(ch):
            p.append(c)
            onde.append(i)
    return ''.join(p), onde


def plano(t: str) -> str:
    return _normal(t)[0].strip()


_MARCA = re.compile(r'\s*(?:(?P<misto>(?:[ivxlc]{1,5}|[a-z])\.(?:\d{1,3}|[a-z])(?:\.\d+)*\.?\)?)|(?P<num>\d{1,3}(?:\.\d{1,3})+)\.?|(?P<n1>\d{1,2})\s?[.)\-–]|(?P<al>[a-z]{1,2}(?:\.\d+)?)\s?\)|(?P<al2>[a-z])\s?[.\-–](?=\s)|(?P<rom>[ivxlc]{1,5})\s?[.)\-–]|(?P<art>(?:art|§|clausula|item|subitem|paragrafo)\.?\s?(?:\d[\w.]*|[ivxlc]+|unic[ao])\b\.?)|(?P<caixa>[(\[]\s*x?\s*[)\]])|(?P<bul>[•*·▪➢-]))(?=\s|$)', re.I)
_TITULO = re.compile(r'habilitac|qualificac|document|obrigac|contratac|assinatura|execucao|participac|disposic|exigenc|esclarec|errata|retific|tecnica|economic|juridic|fiscal|vencedor|aviso|resposta')


def _unidades(texto: str) -> list[dict]:
    """Título, item, alínea ou parágrafo, com início e fim no texto original."""
    u, atual = [], None
    pos = 0
    linhas = texto.split('\n')
    colunas = [len([c for c in _celulas(x) if c.strip()]) > 1 for x in linhas]
    for q, linha in enumerate(linhas):
        ini, pos = pos, pos + len(linha) + 1
        s = linha.strip()
        if not s:
            atual = None
            continue
        m = _MARCA.match(linha)
        letras = [c for c in s if c.isalpha()]
        corpo = plano(linha[m.end():] if m else linha)
        maiuscula = not s.endswith(':') and len(letras) > 3 and sum(c.isupper() for c in letras) / len(letras) > .8 and len(s) < 140
        curta = len(corpo) < 80 and not re.search(r'[.;,]$', corpo) and _TITULO.search(corpo) and not _RE['forte'].search(corpo) and not _RE['nega'].search(corpo) and not any(r.search(corpo) for r in MENCAO_RE.values())
        tipo = 'titulo' if (maiuscula or (curta and not corpo.endswith(':') and (m or len(corpo) < 60))) and '|' not in s else None
        if colunas[q] and (q and colunas[q - 1] or q + 1 < len(linhas) and colunas[q + 1]):
            tipo = 'tabela'
        novo = atual and atual['tipo'] != 'texto' and s[0].isupper() and (s.endswith(':') or texto[atual['ini']:atual['fim']].rstrip().endswith('.'))
        if tipo or m or novo or atual is None or atual['tipo'] in ('titulo', 'tabela'):
            t = tipo or ('num' if m and (m['num'] or m['n1'] or m['art'] or m['misto']) else 'alinea' if m else 'texto')
            marca = m[0].strip() if m else ''
            atual = {'tipo': t, 'marca': marca, 'fundo': marca.strip('.').count('.') + 1 if t in ('num', 'titulo') and marca else 0, 'ini': ini, 'fim': ini + len(linha)}
            u.append(atual)
        else:
            atual['fim'] = ini + len(linha)
    for a, b in zip(u, u[1:]):
        x = texto[a['ini']:a['fim']].rstrip()
        if a['tipo'] == b['tipo'] == 'num' and b['fundo'] > a['fundo'] and b['marca'].startswith(a['marca'].rstrip('.')) and len(x) < 140 and x[-1:].isalpha():
            a['tipo'] = 'titulo'
    return u


_FIM = re.compile(r'(?<!\bn)(?<!\bno)(?<!\bart)(?<!\bnum)(?<!\binc)(?<!\bcf)(?<!\bex)(?<!\br\$)(?<!^\w)(?<!^\w\w)(?<![ (]\w)(?<!^\d\d)[.?!](?=\s)|;(?=\s)|:(?=\s)|(?<=[ (])(?=[a-z]\) )|(?<=\. )(?=\d{1,2}\.\d)')


def _frases(p: str) -> list[tuple[int, int, str]]:
    """(início, fim, cabeçalho) dentro da unidade. O que termina em dois-pontos vale para os itens seguintes até o ponto final."""
    r, a, cab = [], 0, ''
    for m in [*_FIM.finditer(p), None]:
        b = m.end() if m else len(p)
        if p[a:b].strip():
            r.append((a, b, cab))
        sep = m[0] if m else ''
        if sep == ':':
            cab = f'{cab} {p[a:b]}'.strip()
        elif sep and sep in '.?!':
            cab = ''
        a = b
    return r


# ---------------------------------------------------------------- leitura de uma oração
_DEPENDENTE = re.compile(r'(?:apresentar|comprovar|juntar|entregar|exibir|anexar|encaminhar|enviar|demonstrar|possuir|fazer prova|exigenc\w+|exigir|exigid[oa]s?|requisitos?|obrigatoriedade|condicao|apresentacao|comprovacao|prova|juntada|comprovante|entrega|inabilitacao)\b')


def _sinais(s: str) -> list[tuple[int, int, str]]:
    """Palavras que decidem, sem sobreposição. "Não será dispensada" é ordem; "retirada a exigência" vale mais que "exigência"."""
    r, livre = [], [True] * len(s)
    for nome in ('nada', 'sem_efeito', 'dupla', 'retira', 'nega', 'duvida', 'forte', 'fraca'):
        for m in _RE[nome].finditer(s):
            if m.end() > m.start() and all(livre[m.start():m.end()]):
                r.append((m.start(), m.end(), {'dupla': 'forte', 'sem_efeito': 'nega'}.get(nome, nome)))
                livre[m.start():m.end()] = [False] * (m.end() - m.start())
    # "dispensada de apresentar", "vedado solicitar, como condição de habilitação": o infinitivo e o substantivo seguem a palavra anterior
    fica = []
    for x in sorted(r):
        if x[2] == 'nada':
            continue
        if x[2] in ('forte', 'fraca') and fica and _DEPENDENTE.match(s, x[0]):
            meio = s[fica[-1][1]:x[0]]
            if re.search(r'\b(?:como|a titulo de|enquanto|d?entre [oa]s) $', meio) or not re.search(_ADVERSATIVA, meio) and len(meio.split()) <= 12 and (not re.search('[,;:()]', meio) or fica[-1][2] == 'forte' and len(meio.split()) <= 8):
                continue
        fica.append(x)
    return fica


def _oracoes(s: str, sinais: list) -> list[tuple[int, int, bool]]:
    """Corta onde outra ordem começa: ", ficando dispensado o balanço", "mas será exigido". O terceiro campo diz se a oração abre com adversativa."""
    cortes = {m.start(): True for m in re.finditer(_ADVERSATIVA, s) if m.start() > 3}
    for m in re.finditer(r', (?:ficando|cabendo|sendo|estando|bastando) (?:[oa]s?|que|apenas|somente|[aà]) ', s):
        cortes.setdefault(m.start(), False)
    for a, _, nome in sinais:
        if nome == 'fraca':
            continue
        # sobe até a vírgula ou o "e" que abre a oração, sem passar por outro sinal
        antes = s[max(0, a - 60):a]
        m = list(re.finditer(r', (?:e |sendo |ficando |estando |mas |que |a qual |o qual |as quais |os quais |devendo )?| e (?=(?:nao|sera|serao|fica|ficam|dispensad|exig|dever)\w*)|\) ', antes))
        if m and len(antes[m[-1].end():].split()) <= 6:
            cortes.setdefault(max(0, a - 60) + m[-1].start(), False)
        elif antes.endswith(' e ') or antes.endswith(' e'):
            cortes.setdefault(a - 2, False)
    b = [0, *sorted(c for c in cortes if 0 < c < len(s)), len(s)]
    return [(x, y, cortes.get(x, False)) for x, y in zip(b, b[1:]) if y > x]


_RESSALVA = re.compile(r'^[^.;]{0,90}?,? (?:se|quando|caso) (?:previst[oa]|for o caso|couber|cabivel|aplicavel|houver|necessario|pertinente|exigi(?:do|da|vel))\b')
_RESSALVA_ABRE = re.compile(r'\W*(?:[\d.]+\W+)?(?:se|quando|caso) (?:for o caso|couber|cabivel|aplicavel|pertinente|necessario)\b')
_LACUNA = re.compile(r'a ser(?:em)? (?:oportunamente |posteriormente )?(?:divulgad|publicad|definid|disciplinad|fixad)\w*|(?:vier|venha) a ser (?:definid|disciplinad|fixad|divulgad)\w*|_{3,}|ilegivel|em elaboracao|nos termos d[oe] (?:\w+ )?regulamento (?:interno|proprio)|se (?:assim )?(?:o )?desejar(?:em)?|definira se|que (?:sera|serao) (?:publicad|divulgad|definid|informad)\w*|nao (?:publicad|anexad|disponibilizad)[oa]|nao disponive(?:l|is)')
_TITULO_NEGA = re.compile(r'(?:document|exigenc|condic|requisit|comprovac|certid)\w* (?:que )?nao (?:\w+ ){0,3}?(?:exig|cobrad|solicitad|apresentad|requerid|pedid)\w*|(?:document|exigenc|requisit)\w* dispensad[oa]s')
LONGE = 260     # letras: em PDF sem pontuação a frase junta itens que nada têm a ver


def _governa(s: str, ini: int, fim: int, sinais: list, oracoes: list) -> tuple[str, int, int] | None:
    """O sinal que decide sobre a menção: o da mesma oração; sem ele, o da oração anterior (enumeração) e depois o da seguinte."""
    k = next(i for i, (a, b, _) in enumerate(oracoes) if a <= ini < b)

    def melhor(a, b):
        g = [x for x in sinais if a <= x[0] < b and not (x[0] >= ini and x[1] <= fim) and (x[2] == 'forte' or -LONGE < x[0] - ini < LONGE)]
        antes, depois = [x for x in g if x[0] < ini], [x for x in g if x[0] >= ini]
        fa, fd = [x for x in antes if x[2] != 'fraca'], [x for x in depois if x[2] != 'fraca']
        # "a apresentação de alvará não será exigida": o que vem depois decide, salvo se falar de outro objeto ("dispensada a garantia")
        fd = [x for x in fd if not re.match(r' (?:[oa]s?|d[aeo]s?|suas?|seus?) (?!(?:licitantes?|proponentes?|participantes?|empresas?|todos|todas|habilitacao|apresentacao|certame|interessad\w+|presente|edital|licitacao)\b)\w+', s[x[1]:]) or x[2] == 'forte']
        if fa and fd and {fa[-1][2], fd[0][2]} & {'nega', 'retira', 'duvida'} and fa[-1][2] != fd[0][2]:
            if 'retira' in (fa[-1][2], fd[0][2]):
                return next(x for x in (fa[-1], fd[0]) if x[2] == 'retira')
            if fa[-1][2] == 'forte' and re.match(r'exigenc|requisit|obrigatoriedade', s[fa[-1][0]:]):
                return fd[0]
            return fd[0] if fd[0][2] in ('nega', 'duvida') and fa[-1][2] == 'forte' and fd[0][0] - fim < 40 and not re.search(r'[,;]', s[fim:fd[0][0]]) else (fd[0][0], fd[0][1], 'duvida')
        return (fa or fd or antes or depois or [None])[-1 if fa or not fd and antes else 0]
    fraca = None
    for i in [k, *range(k - 1, -1, -1)]:
        x = melhor(*oracoes[i][:2])
        if x and x[2] == 'forte' and i == k and x[0] < ini and re.match(r'exigenc|requisit|obrigatoriedade', s[x[0]:]):
            y = next((y for y in sinais if y[0] >= fim and y[2] != 'fraca'), None)
            if y and y[2] in ('nega', 'retira') and not _OUTRO_OBJETO.match(s[y[1]:]) and not re.search(_ADVERSATIVA, s[fim:y[0]]):
                x = y
        if x and x[2] != 'fraca':
            return x[2], x[0], x[1]
        fraca = fraca or (x if i == k else None)
        if fraca or oracoes[i][2]:
            break
    for i in range(k + 1, len(oracoes)):
        if oracoes[i][2]:
            break
        x = melhor(*oracoes[i][:2])
        if x and x[2] != 'fraca':
            return x[2], x[0], x[1]
    return (fraca[2], fraca[0], fraca[1]) if fraca else None


def _adia(o: str, cab: str) -> str | None:
    """'contratada' ou 'momento' quando a entrega fica para depois; 'vencedora' sozinha não diz quando."""
    for m in MOMENTO.finditer(o):
        if not _VALIDADE.search(o[:m.start()]):
            return 'momento'
    if CONTRATADA.search(o) or MOMENTO.search(cab) or CONTRATADA.search(cab):
        return 'contratada'
    return 'vencedora' if VENCEDORA.search(f'{cab} {o}') else None


def _nega_na_habilitacao(o: str) -> bool:
    return bool(re.search(r'(?:nao|nunca|nem|vedad\w+|sem|dispensad\w+|jamais)\b[^.;:]{0,60}?(?:habilitacao|habilitar|participa\w+|certame|neste momento|nesta fase|agora)', o))


def _da_frase(s: str, ini: int, fim: int, cab: str, titulo: str, rotulo: str, item: bool) -> dict:
    """Estado da menção pela própria frase, pelo cabeçalho da lista e pelo título da seção."""
    sinais = _sinais(s)
    oracoes = _oracoes(s, sinais)
    a, b, _ = next(x for x in oracoes if x[0] <= ini < x[1])
    g = _governa(s, ini, fim, sinais, oracoes)
    achado = s[ini:fim]
    if rotulo == _ATE and re.search(rf'{_PROIBE}|^(?:unico|um so|mesmo) atestado$', achado):        # a própria menção é a limitação
        if g and g[0] in ('retira', 'duvida') or re.search(r'(?:suprimid|retirad|excluid|revogad|afastad)\w*[^.;]{0,60}$', s[:ini]):
            return {'estado': NEGADO if g[0] == 'retira' else INCONCLUSIVO, 'regra': 'limitacao_retirada', 'forte': True}
        return {'estado': EXIGIDO, 'regra': 'soma_proibida', 'forte': True}
    # oração onde está a ordem que decide, junto da menção: é nela que se procura "contratada" e "na assinatura"
    trechos = [s[a:b]]
    if g and not a <= g[1] < b:
        c, d, _ = next(x for x in oracoes if x[0] <= g[1] < x[1])
        trechos.append(s[c:d])
    if rotulo == 'integralizado' and (_RE['nega'].search(achado) or _RE['retira'].search(achado)):
        return {'estado': NEGADO, 'regra': 'negacao', 'forte': True, 'condicao': None}
    o = ' '.join(trechos)
    quando = _adia(o, cab)
    if quando in (None, 'vencedora') and g:
        # "Após a homologação, a empresa apresentará": a abertura da frase vale para a oração que vem depois dela
        abre = s[:oracoes[1][0]] if len(oracoes) > 1 else ''
        if abre and not _sinais(abre):
            quando = _adia(abre, '') or quando
    if quando == 'vencedora' and re.search(r'\btera (?:o )?(?:prazo|\w+ dias)|prazo de|\bem ate\b', s) and not re.search(r'habilitad[ao]|habilitacao', s):
        quando = 'momento'
    cond = CONDICAO.search(o)
    r = {'regra': '', 'forte': bool(g and g[0] != 'fraca'), 'condicao': (cond or CONDICAO.search(s) or [''])[0].strip() or None}
    sinal = g[0] if g else 'forte' if rotulo == 'integralizado' and _RE['forte'].search(achado) else None
    if sinal in (None, 'fraca') and cab:
        sc = [x for x in _sinais(cab) if x[2] != 'fraca']
        if sc:
            sinal = sc[-1][2]
            r['forte'] = True
            if len({x[2] for x in sc}) > 1 and 'nega' in {x[2] for x in sc}:
                sinal = 'nega' if sc[-1][2] == 'nega' or re.search(r'nao\b[^:]*:?$', cab) else sinal
            r['regra'] = 'cabecalho_'
    parcial = GRUPO.search(f'{s[:oracoes[0][1]]} {o}') and not TODOS.search(o)
    if sinal in ('nega', 'retira'):
        if sinal == 'nega' and g and any(x[0] > g[2] and x[2] == 'forte' for x in sinais) and _adia(s[g[2]:], '') in ('momento', 'contratada') and not re.search(r'(?:ja|desde|exigid\w+) na habilitacao', s[g[2]:]):
            return r | {'estado': ADIADO, 'regra': 'negado_agora_pedido_depois'}
        if quando in ('momento', 'contratada') and (_nega_na_habilitacao(f'{cab} {s}') or MOMENTO.search(s)) and sinal == 'nega':
            return r | {'estado': ADIADO, 'regra': r['regra'] + 'negado_agora_pedido_depois'}
        if parcial and sinal == 'nega':
            outros = any(x[2] == 'forte' for x in sinais)
            return r | {'estado': EXIGIDO if outros else INCONCLUSIVO, 'regra': r['regra'] + 'dispensa_parcial', 'forte': outros}
        return r | {'estado': NEGADO, 'regra': r['regra'] + ('retirada' if sinal == 'retira' else 'negacao')}
    if sinal == 'duvida' and parcial and _RE['nega'].search(s) and not _RE['duvida'].search(s):
        return r | {'estado': INCONCLUSIVO, 'regra': r['regra'] + 'dispensa_parcial', 'forte': False}
    if sinal == 'duvida':
        return r | {'estado': INCONCLUSIVO, 'regra': r['regra'] + 'duvida'}
    hab = HABILITA.search(re.sub(r'(?:nao|nunca|nem|vedad\w+)[^.;:,]{0,40}habilitacao', ' ', f'{cab} {o}')) or re.search(r'habilitac|qualificac', titulo)
    if re.search(r'(?:document\w+|requisitos|comprovac\w+|exigencias)[^.]{0,40}(?:contratad|adjudicatari|vencedor)|obrigac\w+ d[ao] (?:contratad|vencedor|adjudic)|\bminuta d|assinatura|contratacao|celebracao|execucao|condicoes (?:para|de) contrat|(?:assinar|firmar) o|para contratar', titulo) and not re.search('habilitac|participac', titulo):
        quando = quando or 'contratada'
    if sinal in (None, 'fraca') and quando in (None, 'vencedora') and _TITULO_NEGA.search(titulo):
        return r | {'estado': NEGADO, 'regra': 'titulo_que_dispensa', 'forte': True}
    if quando in ('momento', 'contratada'):
        if HABILITA.search(o) and not _nega_na_habilitacao(o) and re.search(r'habilitac|habilitar|envelope', o):
            return r | {'estado': INCONCLUSIVO, 'regra': 'habilitacao_e_contrato'}
        return r | {'estado': ADIADO, 'regra': r['regra'] + 'adiado_' + quando}
    if rotulo == _ATE and sinal in (None, 'fraca'):
        return r | {'estado': EXIGIDO, 'regra': 'limite_de_atestados', 'forte': True}
    if quando == 'vencedora' and not re.search(r'habilitac', f'{cab} {o}'):
        return r | {'estado': INCONCLUSIVO, 'regra': 'vencedora_sem_momento'}
    if _LACUNA.search(s) or _RESSALVA_ABRE.match(s) or _RESSALVA.search(s[fim:]):
        return r | {'estado': INCONCLUSIVO, 'regra': 'depende_de_definicao', 'forte': True}
    if rotulo == 'integralizado' and re.search(r'contrato social|estatuto', s) and not re.search(r'minim|inferior|superior|r\$|%', s):
        return r | {'estado': INCONCLUSIVO, 'regra': 'capital_sem_valor', 'forte': True}      # o que o contrato social descreve não é mínimo exigido
    if sinal == 'forte':
        return r | {'estado': EXIGIDO, 'regra': r['regra'] + 'ordem_expressa'}
    if hab and (sinal == 'fraca' or item or cab):
        return r | {'estado': EXIGIDO, 'regra': 'lista_de_habilitacao'}
    if sinal == 'fraca' and (s[:ini].strip(' "-•').count(' ') <= 6 or re.match(r'\W*(?:\w{1,5} ?[-).] ?)?(?:prova|comprovacao|comprovante|copia) ', s)) and not re.search(_DUVIDA, s):
        return r | {'estado': EXIGIDO, 'regra': 'item_que_pede_prova'}
    return r | {'estado': INCONCLUSIVO, 'regra': 'mencao_sem_ordem'}


_REFERE = re.compile(r'\b(?:tais|tal|ess[ea]s?|est[ea]s?|referid\w+|mencionad\w+|citad\w+|mesm[ao]s?|ambos|isso|isto|ela|ele|sua|cuj\w)\b|-(?:lo|la|los|las)\b')
_NUCLEO = {'certidao_protesto': 'certido?(?:ao|es)', 'certificado_boas_praticas': 'certificad[oa]s?', 'comprovante_localizacao': '(?:alvaras?|licencas?)(?! (?:sanitari|ambient|de operac))', 'idoneidade_financeira': '(?:atestados?|declarac(?:ao|oes)|cartas?)',
           'integralizado': 'capital', 'licenca_ambiental': 'licencas?(?! (?:sanitari|de func|de local))', _ATE: 'atestados?'}
_RETOMA = re.compile(r'\b(?:tais|tal|ess[ea]s?|est[ea]s?|referid\w+|mencionad\w+|citad\w+|mesm[ao]s?|aquel[ea]s?|igua(?:l|is)) (?:\w+ )?(?:document|exigenc|certid|certific|licenc|alvara|atestad|declarac|carta|comprovac|requisit|capital|ite(?:m|ns)|limit|obrigac|condic)\w*|\b(?:sua|cuja) (?:apresentacao|exigencia|ausencia|falta|entrega|comprovacao|juntada|cobranca)|^\W*(?:isso|isto|ela|ele|el[ea]s|ambos)\b|\b(?:o|a|os|as|d[oa]) (?:documento|documentos|exigencia|comprovacao)\b(?! (?:de|da|do|fisca|tecnic|juridic)\b)|(?:apresent|entreg|junt|exig|comprov|exib|envi)\w*-(?:lo|la|los|las)\b|\b(?:a|o) (?:apresentar|entregar|juntar)\w*\b')
_ELIPSE = re.compile(r'\W*(?:sera|serao|nao|so|somente|apenas|dispensad\w+|exigid\w+|fica|basta|depois|apos)\b')


def _retoma(d: str, rotulo: str) -> bool:
    """A frase seguinte fala do mesmo documento? "Tal exigência...", "a licença será...", ou frase curta sem sujeito."""
    if any(k != rotulo and v.search(d) for k, v in MENCAO_RE.items()):
        return False
    return bool(_RETOMA.search(d[:160]) or re.search(rf'\b(?:o|a|os|as) {_NUCLEO[rotulo]}\b(?! (?:de|da|do|dos|das|negativ|simplific)\b)', d[:160]) or len(d.split()) <= 16 and _ELIPSE.match(d))


_OUTRO_OBJETO = re.compile(r'(?:-se)? (?:\w+ar |\w+er )?(?:[oa]s?|d[aeo]s?|suas?|seus?|qualquer)? ?(?!(?:licitantes?|proponentes?|participantes?|empresas?|todos|todas|habilitacao|apresentacao|comprovacao|certame|interessad\w+|presente|edital|licitacao|exigencia|documentos?|certidao|certidoes|certificados?|alvara|licencas?(?! sanitari)|atestados?|declaracao|carta|capital|nest[ae]|agora|rol|lista|relacao|certame|na|no|em|para|por|pel[ao]|como|a|de|da|do|que (?:se )?(?:apresent|comprov|junt|entreg)\w*|e|nem|mas|se|quando|apenas|somente|so)\b)[a-z]{3,}')


def _vizinha(base: dict, s: str) -> dict:
    """Frase seguinte que retoma o documento ("tal exigência", "será exigida só da contratada") muda ou põe em dúvida a leitura."""
    s = re.sub(r', (?:para|na|em|nest[ae]|ness[ae]) [^,]{0,40},', '', s)
    todos = [x for x in _sinais(s) if x[2] != 'fraca']
    if todos and todos[0][2] in ('nega', 'retira') and not _REFERE.search(s[:todos[0][1] + 12]) and _OUTRO_OBJETO.match(s[todos[0][1]:]):
        return base                 # "Fica dispensado o reconhecimento de firma": fala de outra coisa
    if base['regra'].endswith('dispensa_parcial') and re.search(r'\b(?:[oa]s demais|tod[oa]s [oa]s outr[oa]s|[oa]s outr[oa]s)\b[^.]{0,60}(?:apresent|junt|entreg|dever|envi)', s):
        return base | {'estado': EXIGIDO, 'regra': 'exigido_dos_demais', 'forte': True, 'condicao': base['condicao'] or 'dispensa para um grupo'}
    sinais = [x[2] for x in todos]
    quando = _adia(s, '')
    if not sinais and quando not in ('momento', 'contratada'):
        return base
    if 'retira' not in sinais and base['estado'] == EXIGIDO and quando and re.search(r'\bmante(?:r|ra|rao|nha|nham)\b', s):
        return base                 # "A contratada manterá essa condição": continua valendo, não adia a entrega
    if 'retira' in sinais:
        return base | {'estado': NEGADO, 'regra': 'retirada_em_frase_seguinte', 'forte': True}
    if quando in ('momento', 'contratada'):
        return base | {'estado': ADIADO, 'regra': 'adiado_em_frase_seguinte', 'forte': True}
    if 'duvida' in sinais:
        return base | {'estado': INCONCLUSIVO, 'regra': 'duvida_em_frase_seguinte', 'forte': True}
    if 'nega' in sinais:
        if (GRUPO.search(s) or re.match(r'(?:se|quando|caso) ', s)) and not TODOS.search(s):
            return base | {'condicao': s.strip()}
        novo = NEGADO if base['regra'] in ('mencao_sem_ordem', 'item_que_pede_prova', 'item_de_lista', 'lista_de_habilitacao', '') or base['estado'] == NEGADO else ADIADO if base['estado'] == ADIADO else INCONCLUSIVO
        return base | {'estado': novo, 'regra': 'negado_em_frase_seguinte', 'forte': True}
    if base['regra'] == 'mencao_sem_ordem' and sinais[0] == 'forte':
        return base | {'estado': EXIGIDO, 'regra': 'ordem_em_frase_seguinte', 'forte': True}
    return base


# ---------------------------------------------------------------- tabela, pergunta e resposta, decisão, errata
_LEITOR = re.compile(r'\t+| {3,}|\s*\.{4,}\s*|\s\.{2,}\s| {2,}(?=(?i:sim|n[aã]o|x|dispensad\w+|exigid\w+|—|-)\s*$)')
_PEDE = re.compile(r'^\W*(?:x|sim|s|✓|✔|exig(?:e|id\w+)|exigivel|obrigatori\w+|necessari\w+|mantid\w+|permanece\w*)\b|^\W*[✓✔]|habilitac|inabilita|desclassifica|(?:tod[ao]s|cada|qualquer)(?: [ao]s)? (?:licitante|proponente|participante|empresa|interessad)')
_NEGA_CELULA = re.compile(r'^\W*(?:nao|n|n/a|dispensad\w+|inexigi\w+|facultativ\w+|vazio)\b|^\s*-+\s*$')


def _celulas(linha: str) -> list[str]:
    return linha.strip().strip('|').split('|') if '|' in linha else _LEITOR.split(linha.strip())


def _tabela(linhas: list[str], k: int, coluna: int, titulo: str = '') -> dict:
    """Lê a linha pelas outras células e pelo cabeçalho de cada coluna; menção no cabeçalho é lida pela coluna. Resposta que não se entende é INCONCLUSIVO."""
    cab = [plano(x) for x in _celulas(linhas[0])]
    if k == 0:
        valores = [plano(c[coluna]) for c in map(_celulas, linhas[1:]) if len(c) > coluna]
        nega, pede = [bool(_NEGA_CELULA.search(v)) for v in valores], [bool(_PEDE.search(v) or re.search(r'\d', v)) and not _NEGA_CELULA.search(v) for v in valores]
        if any(pede) and not any(nega) and titulo and (MOMENTO.search(titulo) or CONTRATADA.search(titulo) or VENCEDORA.search(titulo)):
            return {'estado': ADIADO, 'regra': 'coluna_da_tabela', 'forte': True}
        estado = EXIGIDO if any(pede) and not any(nega) else NEGADO if nega and all(nega) else INCONCLUSIVO
        return {'estado': estado, 'regra': 'coluna_da_tabela' if estado != INCONCLUSIVO else 'tabela_sem_resposta_clara', 'forte': True}
    cel = [plano(x) for x in _celulas(linhas[k])]
    pede = depois = nega = duvida = False
    for i, x in enumerate(cel):
        if i == coluna:
            continue
        topo = cab[i] if len(cab) == len(cel) else ''
        contrato = bool(re.search(r'contrat|vencedor|assinatura|execucao|adjudic', topo)) and not re.search('habilit', topo)
        if re.search(_DUVIDA, x):
            duvida = True
        elif re.search(r'contrat|vencedor|assinatura|adjudic|execucao|homologac|ordem de|entrega\b', x) and not re.match('nao', x):
            depois = True
        elif _NEGA_CELULA.search(x) or re.search(_NEGA, x) or re.search(_RETIRA, x):
            nega |= not contrato and not re.search('dispens', topo)
        elif _PEDE.search(x):
            nega |= bool(re.search('dispens', topo))
            depois |= contrato
            pede |= not contrato and not re.search('dispens', topo)
    if not (pede or nega or depois or duvida) and 'integraliz' in cel[coluna] and re.search(r'r\$ ?\d|\d ?%', ' '.join(cel)) and not re.search(r'contrat|vencedor|assinatura', f'{titulo} {" ".join(cab)}'):
        pede = True
    if not (pede or nega or depois or duvida) and len(cab) == len(cel) and re.search(r'exigid|obrigatori|habilitac|a apresentar', cab[coluna]) and not re.search(_NEGA, cab[coluna]):
        pede = True
    if duvida or pede and nega or not (pede or nega or depois):
        return {'estado': INCONCLUSIVO, 'regra': 'tabela_sem_resposta_clara', 'forte': duvida}
    return {'estado': EXIGIDO if pede else ADIADO if depois else NEGADO, 'regra': 'tabela', 'forte': True}


def _tabela_atestados(linhas: list[str], k: int) -> dict | None:
    """Coluna ou linha "soma de atestados" e "quantidade de atestados"."""
    cel, cab = [plano(x) for x in _celulas(linhas[k])], [plano(x) for x in _celulas(linhas[0])]
    for i, x in enumerate(cel):
        if not re.search('atestad', x):
            continue
        outros = ' '.join(cel[:i] + cel[i + 1:]) if k else ' '.join(plano(c[i]) for c in map(_celulas, linhas[1:]) if len(c) > i)
        if re.search(_SOMA, x):
            nega, aceita = re.search(r'\b(?:nao|vedad\w+|proibid\w+|inadmitid\w+)\b', outros), re.search(r'(?<!nao )\b(?:sim|permitid\w+|admitid\w+|aceit\w+|livre)\b', outros)
            if nega or aceita:
                return {'estado': INCONCLUSIVO if nega and aceita else EXIGIDO if nega else NEGADO, 'regra': 'tabela_soma', 'forte': True}
        elif re.search(r'(?:minim|maxim|ate|ao menos)\D{0,12}(?:0?[2-9]|[1-9]\d)\b|maxim\D{0,6}1\b', outros) and (k == 0 or len(cab) < 2 or not re.search('atestad', cab[0])):
            return {'estado': EXIGIDO, 'regra': 'tabela_quantidade', 'forte': True}
        elif k and len(cab) == len(cel) and re.search(_ATESTADO, x) and any(re.search(r'quantidade|numero|\bqtde?\b', t) and re.match(r'\W*(?:0?[2-9]|dois|tres|quatro)\b(?!.*\b(?:vias?|copias?)\b)', v) for t, v in zip(cab, cel)):
            return {'estado': EXIGIDO, 'regra': 'tabela_quantidade', 'forte': True}
        elif re.search(r'livre|sem limite|(?:minimo|ao menos)\D{0,6}0?1\b', outros):
            return {'estado': NEGADO, 'regra': 'tabela_quantidade', 'forte': True}
    return None


_PERGUNTA = re.compile(r'^\W*(?:[\d.]+\W+)?(?:perguntas?|questionamentos?|questao|p|indaga\w*|consulta|duvidas?|esclarecimentos?)\b(?: n?o? ?\d+)?|pergunta(?:-se)? se|indaga(?:-se)?|questiona(?:-se)?')
_RESPONDE = re.compile(r'^\W*(?:(?:em )?respostas?|r|a resposta e|responde-se|esclarece-se)?(?: da \w+| do \w+)?\s?[:.\-)]*\s*(?:prezad\w+[^.]{0,20}[,.] )?(sim|é|nao|esta|deve|precisa|tem|basta|nem|nenhum\w*|podem?|exige-se|correto|positivo|negativo)\b')
_INVERTE = re.compile(r'\b(?:dispensad\w+|dispensa|isent\w+|liberad\w+|substitu\w+|supre\w*|ser (?:atendid|suprid|trocad)\w+|sem (?:o|a)|facultativ\w+|deixar de|livres?|desobriga\w*|exim\w+|suprimid\w+|retirad\w+|desnecessari\w+)\b')
_SOMAR = re.compile(rf'{_SOMA}|(?:juntar|reunir|usar|combinar|apresentar) (?:varios|mais de um|dois ou mais|diversos|diferentes)|(?:juntar|reunir|combinar) (?:os )?(?:dois|tres|quatro)')
_IMPUGNA = re.compile(r'impugn\w+|\brecurso\b|pedido de esclarecimento')
_MANTEM = re.compile(r'improced\w+|indefer\w+|rejeit\w+|desprovi\w+|neg(?:a|ou|ar)(?:-se)?(?:-lhe)? provimento|sem razao|nao (?:merece |foi |e |é )?(?:acolh|provi|proced)\w*|nao assiste razao|\bexigenc\w+[^.;]{0,60} (?:fica|é) mantida\b')
_ACOLHE = re.compile(r'\bproced(?:ente|encia)|\bacolh\w+|\bdeferid\w+|\bdeferir\b|\bdefere(?:-se)?\b|\bdeferiment\w+|\bda(?:r|do)?(?:-se)?(?:-lhe)? provimento|\b(?:dou|deu)(?:-lhe)? provimento|com razao|\bprovid[ao]\b|assiste razao')


def _responder(pergunta: str, resposta: str, rotulo: str) -> dict:
    m = _RESPONDE.search(resposta)
    primeira = re.split(r'[.;](?= |$)', resposta[m.start(1):] if m else resposta)
    primeira = ' '.join(primeira[:2] if m and len(primeira[0].split()) <= 3 else primeira[:1])
    if m:
        nao = m[1] in ('nao', 'negativo', 'basta', 'nem') or m[1].startswith('nenhum')
        if rotulo == _ATE and _SOMAR.search(pergunta) and not re.search(r'vedad|proibid|impedid', pergunta):
            return {'estado': EXIGIDO if nao else NEGADO, 'regra': 'resposta_soma', 'forte': True}
        if rotulo == _ATE and not nao and m[1] != 'sim':
            return {'estado': INCONCLUSIVO, 'regra': 'pergunta', 'forte': False}
        if nao and _adia(pergunta, '') in ('momento', 'contratada'):
            return {'estado': EXIGIDO if re.search(r'(?<!nao na )habilitac|envelope', resposta) else INCONCLUSIVO, 'regra': 'resposta', 'forte': True}
        pede = nao == bool(_INVERTE.search(pergunta))
        if _adia(primeira, '') in ('momento', 'contratada') and (not pede or not re.search('(?<!nao na )(?<!nao para )habilitac', primeira)):
            return {'estado': ADIADO, 'regra': 'resposta_adia', 'forte': True}
        return {'estado': EXIGIDO if pede else NEGADO, 'regra': 'resposta', 'forte': True}
    e = {'estado': INCONCLUSIVO, 'regra': 'pergunta', 'forte': False}
    e = e | {'regra': 'mencao_sem_ordem', 'condicao': None}
    for x in re.split(r'[.;](?= |$)', resposta)[:3]:
        if e['regra'] == 'mencao_sem_ordem' and x.strip():
            e = _vizinha(e, x.strip())
    return e if e['regra'] != 'mencao_sem_ordem' else e | {'regra': 'pergunta'}


def _decidir(u: str, daqui: str = '') -> dict | None:
    """Impugnação julgada: rejeitada mantém a cláusula; acolhida a retira. Se o pedido era incluir, não decide."""
    u = re.sub(r'(?:acolhida|deferida|provida)s? a[s]? impugnac\w+,? (?:contra|sera|havera|o edital)[^.]*|nao acolhida[^.]*prazo[^.]*', ' ', u)
    if not _IMPUGNA.search(u):
        return None
    if re.search(r'(?:falta|ausencia|omissao) (?:de|da) (?:exigencia|previsao)|sem exigir', u):
        return {'estado': NEGADO if _MANTEM.search(u) else INCONCLUSIVO, 'regra': 'pedido_de_inclusao_rejeitado', 'forte': True}
    mantem, acolhe = _MANTEM.search(u), _ACOLHE.search(_MANTEM.sub(' ', u))
    if not mantem and not acolhe or re.search(r'\b(?:inclu(?:ir|sao)|acrescentar) (?:d[aeo]s? |a |o )', u):
        return None
    if mantem and acolhe and not re.search('parcial', u):
        a, b = _MANTEM.search(daqui), _ACOLHE.search(_MANTEM.sub(lambda x: '#' * len(x[0]), daqui))
        if a and b:
            mantem, acolhe = (a, None) if a.start() < b.start() else (None, b)
    if mantem and acolhe or re.search(r'parcial', u):
        return {'estado': INCONCLUSIVO, 'regra': 'decisao_parcial', 'forte': True}
    return {'estado': EXIGIDO, 'regra': 'impugnacao_rejeitada', 'forte': True} if mantem else {'estado': NEGADO, 'regra': 'retirada_por_impugnacao', 'forte': True}


# ---------------------------------------------------------------- documento
_FORA_DE_REGRA = re.compile(r'glossario|definic|matriz de risco|\briscos\b|justificativa|historico|contextualizac|cadastr|disposicoes gerais')
_ANAFORA_INICIO = re.compile(r'\W*(?:[\d.]+\W+|[a-z]\) )?(?:tais|tal|ess[ea]s?|est[ea]s? (?:document|exig|certid|certif|licen|alvar)|(?:o|a|os|as) (?:referid|mencionad|citad|document|exigenc)|referid)\w*')
_REMETE = re.compile(r'\b(?:alineas?|itens|item|subite(?:m|ns)|incisos?) "?\'?((?:\d+(?:\.\d+)*(?:[.,-]?[a-z]\b)?|[a-z]\b|[ivx]+\b))"?')
_ACIMA = re.compile(r'(?:documentos?|exigencias?|certidoes|itens|comprovacoes) (?:\w+ )?(?:acima|anterior\w*|d?est[ae] (?:secao|item|subitem|capitulo|lista|relacao|quadro)|dess[ae] (?:secao|item|lista|relacao))')
_VERBO_SOLTO = re.compile(r'\b(?:é|sao|esta|estao|foi|consta\w*|depende\w*|pode\w*|deve\w*|sera\w*|devem|tem|existe\w*|disponib\w*)\b')


def _marca_limpa(m: str) -> str:
    if re.match(r'\s*[(\[]\s*x?\s*[)\]]', m, re.I):
        return ''
    return re.sub(r'^(?:item|subitem|art\.?|clausula) ', '', plano(m)).strip(' .)(-–')


def ler_documento(nome: str | None, paginas: list[str], fora: list[tuple[str, str]] = ()) -> list[dict]:
    """Todas as menções de um documento, cada uma com estado, regra e lugar. fora: (prefixo do item, título) que outro documento lhe atribui."""
    texto = '\n'.join(paginas)
    comeco = [0]
    for x in paginas:
        comeco.append(comeco[-1] + len(x) + 1)
    us, r = _unidades(texto), []
    norm = [_normal(texto[u['ini']:u['fim']]) for u in us]
    contratual = plano(nome) + ' ' if nome and re.search('celebracao|contratacao|execucao|assinatura|minuta|adjudicatari|para firmar|contratad', plano(nome)) else ''
    titulo, abertos = contratual, []         # abertos: cabeçalhos de lista que ainda valem
    n_titulo = {}
    remissoes, marcados = [], [plano(x[0]) for x in re.finditer(r'[(\[]\s*[xX]\s*[)\]]', texto)]
    for n, u in enumerate(us):
        p, onde = norm[n]
        bruto = texto[u['ini']:u['fim']]

        def por(e, rotulo, a, b, cabecalho=None):
            """Guarda a menção com o trecho literal entre as posições a e b do texto normalizado."""
            ti, tf = u['ini'] + onde[a], u['ini'] + onde[min(b, len(onde)) - 1] + 1
            pag = bisect_right(comeco, ti)
            r.append({'rotulo': rotulo, 'condicao': None, **e, 'documento': nome, 'pagina': pag, 'item': numero or None, 'unidade': n, 'titulo': titulo,
                      'cabecalho': cabecalho, 'trecho': texto[ti:min(tf, comeco[pag] - 1)].strip()})
        marca = _marca_limpa(u['marca'])
        pai = next((_marca_limpa(us[j]['marca']) for j in range(n, -1, -1) if us[j]['tipo'] == 'num'), '')
        numero = f'{pai} {marca}'.strip() if u['tipo'] == 'alinea' and marca != pai else pai
        if u['tipo'] == 'titulo':
            titulo, abertos = contratual + p.strip(), []
            continue
        n_titulo[n] = titulo
        if not p.strip():
            continue
        tit = next((x for pre, x in fora if (not pre or marca == pre or marca.startswith(pre + '.')) and not re.search('obrigac|contrat', titulo)), titulo)
        solta = n and us[n - 1]['tipo'] == 'texto' and norm[n - 1][0].rstrip()[-1:] in ';:'
        while abertos and not (u['tipo'] in ('alinea', 'tabela') and abertos[-1][0] != 'alinea' or u['tipo'] == 'alinea' and u['marca'][-2:] != abertos[-1][3][-2:] or u['tipo'] == 'num' and (u['fundo'] > abertos[-1][1] or not abertos[-1][1]) or u['tipo'] == 'texto' and solta):
            abertos.pop()
        cab_lista = ' '.join(x[2] for x in abertos)
        item = u['tipo'] in ('alinea', 'num') or bool(cab_lista)
        seguinte = ' '.join(x[0] for x in norm[n + 1:n + 3])
        if u['tipo'] == 'tabela':
            i, j = n, n + 1
            while i and us[i - 1]['tipo'] == 'tabela':
                i -= 1
            while j < len(us) and us[j]['tipo'] == 'tabela':
                j += 1
            linhas = [(q, texto[us[q]['ini']:us[q]['fim']]) for q in range(i, j) if not re.fullmatch(r'[\s|:\-–]*', texto[us[q]['ini']:us[q]['fim']])]
            k = next((q for q, x in enumerate(linhas) if x[0] == n), None)
            if k is None:
                continue
            linhas = [x[1] for x in linhas]
            for rotulo, padrao in MENCAO_RE.items():
                col = next((q for q, x in enumerate(_celulas(linhas[k])) if padrao.search(plano(x))), None)
                e = _tabela_atestados(linhas, k) if rotulo == _ATE else None
                if e is None and col is not None:
                    e = _tabela(linhas, k, col, titulo)
                if e:
                    por(e, rotulo, 0, len(p), ' | '.join(plano(x) for x in _celulas(linhas[0])) if k else None)
            continue
        # pergunta: vale a resposta, na mesma unidade ou na seguinte
        fim_pergunta = p.rfind('?') + 1
        if not fim_pergunta and _PERGUNTA.search(p[:60]) and re.match(r'\W*(?:em )?(?:resposta|r)\s?[:.\-]|\W*em resposta', seguinte):
            fim_pergunta = len(p)
        if not fim_pergunta and (m := re.search(r'(?:pergunta|indaga|questiona)(?:-se)?(?: \w+)? se\b[^.]*\.', p)):
            fim_pergunta = m.end()
        resposta = (p[fim_pergunta:].strip(' "\')') or seguinte) if fim_pergunta else ''
        errata = re.search(r'leia-se', p)
        quadro = re.match(r'\s*[(\[]\s*(x?)\s*[)\]]', p)
        julgada = f'{titulo} {p} {seguinte}' if _IMPUGNA.search(titulo) or len(p) < 500 and _IMPUGNA.search(p) else p
        frases = _frases(p)
        for f, (a, b, cab) in enumerate(frases):
            s = p[a:b]
            if _RE['nega'].search(s) or _RE['retira'].search(s) or _adia(s, '') or 'inabilita' in s:       # "ficam dispensadas do documento da alínea b"
                remissoes += [(x[1].strip('.'), s, n) for x in _REMETE.finditer(s)]
                if _ACIMA.search(s):
                    remissoes.append(('', s, n))
            cabeca = f'{cab_lista} {cab}'.strip()
            depois = [p[x:y] for x, y, _ in frases[f + 1:f + 4]] + [x for x, _ in norm[n + 1:n + 4] if _ANAFORA_INICIO.match(x)]
            proibe_soma, decisao = False, _decidir(julgada if len(julgada) < 1200 else p[max(a - 350, 0):b + 350], f'{p[a:]} {seguinte}')
            for rotulo, padrao in MENCAO_RE.items():
                for m in padrao.finditer(s):
                    if rotulo == _ATE:
                        if _LIVRE.search(s) or _marca_no_inicio(m[0]) or re.search(rf'{_SOMA}[^.;]{{0,40}}$', s[:m.start()]) and not re.search(_PROIBE, m[0]):
                            continue
                        proibe_soma |= bool(re.search(_PROIBE, m[0]))
                    if errata:
                        if a + m.start() < errata.start():
                            if not padrao.search(p[errata.end():]):
                                por({'estado': NEGADO, 'regra': 'retirada_por_errata', 'forte': True}, rotulo, a, b)
                            continue
                    if fim_pergunta and a + m.start() < fim_pergunta:
                        e = _responder(p[:fim_pergunta], resposta, rotulo)
                    elif decisao:
                        e = decisao
                    elif quadro and (quadro[1] or marcados):
                        e = {'estado': EXIGIDO if quadro[1] else NEGADO, 'regra': 'quadro_marcado', 'forte': True}
                    else:
                        x = max(errata.end() - a, 0) if errata else 0
                        e = _da_frase(s[x:], m.start() - x, m.end() - x, cabeca, tit, rotulo, item)
                        if e['regra'] == 'mencao_sem_ordem' and _nominal(s, m, rotulo, u, tit, cabeca):
                            e = e | {'estado': EXIGIDO, 'regra': 'item_de_lista'}
                        if e['estado'] in (EXIGIDO, INCONCLUSIVO) and n == len(us) - 1 and b == len(p) and len(p) > 60 and re.search(r'[a-z,]$', p.rstrip()) and re.search(r'(?:,|\b(?:de|da|do|a|o|e|com|que|no|em|os|as)|\b[a-z]{1,4}|localiza|funciona|integraliza|ambienta|financei?|protest?)$', p.rstrip()):
                            e = e | {'estado': INCONCLUSIVO, 'regra': 'texto_cortado', 'forte': True}
                        if e['regra'].endswith('dispensa_parcial') and e['estado'] == INCONCLUSIVO and not _RE['nega'].search(s[:m.start()]) and (_nominal(s, m, rotulo, u, tit, cabeca) or item and HABILITA.search(f'{cabeca} {tit}')):
                            e = e | {'estado': EXIGIDO, 'regra': 'item_com_excecao'}
                        if s.rstrip().endswith(':'):          # "Certificado de boas práticas: exigência revogada"
                            resto = [p[x:y] for x, y, _ in frases[f + 1:f + 2]] or [norm[q][0] for q in range(n + 1, min(n + 4, len(us))) if us[q]['fundo'] > u['fundo'] or us[q]['tipo'] == 'alinea']
                            for bruta in resto:
                                d = _MARCA.sub('', bruta, count=1).strip()
                                if (x := _sinais(d)) and x[0][0] < 40:
                                    e = _vizinha(e if resto.index(bruta) else e | {'regra': 'mencao_sem_ordem'}, d)
                                if _LACUNA.search(d) or _RE['duvida'].search(d):
                                    e = e | {'estado': INCONCLUSIVO, 'regra': 'depende_de_definicao', 'forte': True}
                        for d in map(str.strip, depois):
                            if (x := _sinais(d)) and x[0][2] in ('nega', 'retira') and not _RETOMA.search(d[:x[0][1] + 12]) and _OUTRO_OBJETO.match(d[x[0][1]:]):
                                break           # mudou de assunto: "não precisa mandar os contratos; eles serão pedidos depois"
                            if _retoma(d, rotulo):
                                e = _vizinha(e, d)
                    por(e, rotulo, a, b, cabeca or tit or None)
            if fim_pergunta and a < fim_pergunta:
                if _SOMAR.search(s) and 'atestad' in s and not MENCAO_RE[_ATE].search(s):
                    por(_responder(p[:fim_pergunta], resposta, _ATE), _ATE, a, b)
                continue
            if errata and b <= errata.start():
                continue
            if f and 'atestad' in p[frases[f - 1][0]:a] and not MENCAO_RE[_ATE].search(s) and (m := _NUMERO_SOLTO.search(s)) and not _RE['nega'].search(s[:m.end()]):
                por({'estado': EXIGIDO, 'regra': 'limite_de_atestados', 'forte': True}, _ATE, a, b)
            if m := _LIVRE.search(s):
                por({'estado': NEGADO, 'regra': 'sem_limitacao', 'forte': True}, _ATE, a, b)
            elif _UNICO.search(s) and _INTEIRO.search(s) and not re.search('ou mais', s):
                g = _governa(s, *_UNICO.search(s).span(), sn := _sinais(s), _oracoes(s, sn))
                por({'estado': NEGADO if re.search(r'nao (?:precisa|necessita)\w* (?:\w+ ){1,3}$', s[:_UNICO.search(s).start()]) else INCONCLUSIVO if g and g[0] in ('nega', 'retira', 'duvida') else EXIGIDO, 'regra': 'atestado_unico', 'forte': True}, _ATE, a, b)
            elif not proibe_soma and not decisao:
                for m in _SEM_LIMITE.finditer(s):
                    if not re.search(r'\b(?:nao|nem|vedad\w+|proibid\w+) (?:\w+ )?$', s[:m.start()]):
                        por({'estado': NEGADO, 'regra': 'sem_limitacao', 'forte': not SEM_LIMITE_FRACO.match(m[0])}, _ATE, a, b)
        if p.rstrip().endswith(':'):
            abertos.append((u['tipo'], u['fundo'], p.strip(), u['marca']))
    for alvo, s, n in remissoes:
        for x in r:
            if not alvo and 0 < n - x['unidade'] < 12 and x['titulo'] == n_titulo[n] or alvo and x['unidade'] != n and x['item'] and (x['item'] == alvo or x['item'].split()[-1] == alvo and len(alvo) < 5 and abs(x['unidade'] - n) < 12):
                x.update(_vizinha(x | ({'regra': 'mencao_sem_ordem'} if x['estado'] == EXIGIDO and _RE['nega'].search(s) else {}), s))
    return r


def _marca_no_inicio(t: str) -> bool:
    """"2 Atestado de capacidade": o número é do item, não a quantidade."""
    return bool(_MARCA.match(t)) and not re.search(r'minim|maxim|dois|duas|tres|quatro|cinco|\(', t)


def _nominal(s: str, m: re.Match, rotulo: str, u: dict, titulo: str, cabeca: str) -> bool:
    """Item que é só o nome do documento e suas qualidades ("7.1.6. Alvará de funcionamento, em vigor"): forma usual de pedir em lista."""
    if _FORA_DE_REGRA.search(titulo) or re.search(_DUVIDA, s) or cabeca and not HABILITA.search(cabeca):
        return False
    antes = re.sub(r'^\W*edital\W+[\d.]+\W+', '', _MARCA.sub('', s[:m.start()], count=1))
    corpo = s[m.end():]
    if re.match(r'\W*(?:o|a|os|as) ', antes + s[m.start():m.end()]) or re.search(r'\. ', antes) or re.search(r'justificativa|no que (?:diz|se refere|tange|concerne)|quanto a|\bsobre\b', antes):
        return False
    if rotulo == 'integralizado' and re.search(r'(?:nao (?:podera |devera )?(?:ser )?inferior|igual ou superior|de no minimo)', s):
        return True
    if len(antes.split()) > (16 if u['tipo'] in ('num', 'alinea') else 10 if cabeca else 4) or _VERBO_SOLTO.search(antes) or _VERBO_SOLTO.search(re.split(r'[,;:(]', corpo)[0]) or re.match(r'\s*:', corpo):
        return False
    if rotulo == 'integralizado':
        return bool(re.search(r'minim|inferior|superior|r\$|%', s))
    return u['tipo'] in ('num', 'alinea') or bool(re.search(r'\b(?:fornecid|expedid|emitid|passad|firmad|subscrit|vigente|em vigor|valid|com data)\w*', corpo))


def consolidar(mencoes: list[dict]) -> dict:
    """Um estado por exigência no conjunto de documentos. Contradição não é resolvida pela regra: vira revisão."""
    if not mencoes:
        return {'estado': NAO_CITADO, 'motivo': 'nao_citado', 'base': None}
    if x := next((m for m in mencoes if 'retirada' in m['regra']), None):
        return {'estado': NEGADO, 'motivo': x['regra'], 'base': x}
    if any(m['estado'] == EXIGIDO and m['rotulo'] == _ATE for m in mencoes):        # número mínimo convive com "um atestado"; soma aceita e soma proibida, não
        por_lote = any(m['estado'] == EXIGIDO and re.search(r'\b(?:lote|item|parcela|grupo)s? \w', plano(m['trecho'])) for m in mencoes)
        numero = por_lote or any(m['estado'] == EXIGIDO and 'soma' not in m['regra'] and m['regra'] != 'atestado_unico' for m in mencoes)
        mencoes = [m for m in mencoes if m['regra'] != 'sem_limitacao' or m['forte'] and not numero or re.search(r'suficiente|\bbasta', plano(m['trecho']))]
    firmes = [m for m in mencoes if not (m['estado'] == INCONCLUSIVO and not m['forte'])] or mencoes
    por = {e: next((m for m in firmes if m['estado'] == e), None) for e in (EXIGIDO, NEGADO, ADIADO, INCONCLUSIVO)}
    if por[INCONCLUSIVO]:
        return {'estado': INCONCLUSIVO, 'motivo': por[INCONCLUSIVO]['regra'], 'base': por[INCONCLUSIVO]}
    if por[EXIGIDO] and (por[NEGADO] or por[ADIADO]):
        return {'estado': INCONCLUSIVO, 'motivo': 'trechos_em_conflito', 'base': por[EXIGIDO]}
    x = por[EXIGIDO] or por[ADIADO] or por[NEGADO]
    return {'estado': x['estado'], 'motivo': x['regra'], 'base': x}


def _remissoes(documentos: list[dict]) -> list[list[tuple[str, str]]]:
    """"Os documentos de habilitação são os do item 8 do Termo de Referência": o item 8 de lá é lido como lista de habilitação."""
    r, curto = [[] for _ in documentos], [re.sub(r'^(?:anexo|apendice) [\divxlc]+ ?[-:.]? ?', '', plano(d.get('nome') or '')) or plano(d.get('nome') or '') for d in documentos]
    for i, d in enumerate(documentos):
        ultimo = None
        for s in re.split(r'(?<=[a-z)])[.;] ', plano(' '.join(d['paginas']))):
            alvo = next((j for j, c in enumerate(curto) if j != i and c and re.search(rf'\b{re.escape(c)}\b', s)), None)
            itens = re.findall(r'\b(?:item|itens|subitem|secao|capitulo) (\d+(?:\.\d+)*)', s)
            if alvo is None and re.search(r'\b(?:os|as|o|a) d[oa]s? (?:item|itens)', s):
                alvo = ultimo
            ultimo = ultimo if alvo is None else alvo
            if alvo is None or not (itens or curto[alvo].startswith('anexo')):
                continue
            quando = _adia(s, '')
            tit = 'documentos para assinatura do contrato' if quando and (quando != 'vencedora') else 'documentos de habilitacao' if re.search('habilita|qualificacao', s) and not re.search(_NEGA, s) else None
            if tit:
                r[alvo] += [(x, tit) for x in (itens or [''])]
    return [sorted(x, key=lambda y: -len(y[0])) for x in r]


_FECHADA = re.compile(r'nenhum outr[oa] (?:documento|certificado|comprovante|atestado|certidao|exigencia)|(?:habilitacao|qualificacao)(?: \w+){0,3} limita-se|(?:exclusivamente|unicamente|tao somente|apenas) (?:os|as|dos|das|pelos|pelas) seguintes|nao (?:sera|serao) exigid[oa]s? (?:qualquer )?outr[oa]s? (?:document|comprov)')


def ler_edital(documentos: list[dict]) -> dict:
    """documentos: [{"nome": "Edital", "paginas": ["texto da página 1", ...]}]. Devolve estados, alertas, revisao e condicoes_de_soma."""
    fora = _remissoes(documentos)
    m = [x for i, d in enumerate(documentos) for x in ler_documento(d.get('nome'), d['paginas'], fora[i])]
    estados = {k: consolidar([x for x in m if x['rotulo'] == k]) for k in MENCAO}
    texto = {d.get('nome'): '\n'.join(d['paginas']) for d in documentos}
    fechados = {n for n, x in texto.items() if _FECHADA.search(plano(x))}
    for e in estados.values():          # um documento diz que a lista é só aquela; outro acrescenta
        if e['estado'] == EXIGIDO and fechados - {e['base']['documento']} and e['base']['documento'] not in fechados:
            e.update(estado=INCONCLUSIVO, motivo='lista_fechada_em_outro_documento')
    alertas, revisao = [], []
    for k, e in estados.items():
        b = e['base']
        if b is None or e['estado'] in (NEGADO, ADIADO):
            continue
        linha = {'exigencia': k, 'motivo': e['motivo']} | {c: b.get(c) for c in ('documento', 'pagina', 'item', 'trecho', 'cabecalho', 'condicao')}
        prova = b['documento'] and b['pagina'] and b['regra'] and b['trecho'].strip() and b['trecho'] in texto[b['documento']]
        if e['estado'] == EXIGIDO and prova:
            alertas.append(linha)
        else:
            revisao.append(linha | {'motivo': e['motivo'] if e['estado'] == INCONCLUSIVO else 'evidencia_insuficiente'})
    somas = []
    for d in documentos:
        for n, pg in enumerate(d['paginas'], 1):
            p, onde = _normal(pg)
            somas += [{'documento': d.get('nome'), 'pagina': n, 'trecho': pg[onde[x.start()]:onde[x.end() - 1] + 1]} for x in SOMA_COM_CONDICAO.finditer(p) if not re.search(_PROIBE, p[max(0, x.start() - 40):x.start()])]
    return {'estados': {k: {'estado': v['estado'], 'motivo': v['motivo']} for k, v in estados.items()}, 'alertas': alertas, 'revisao': revisao, 'condicoes_de_soma': somas}
