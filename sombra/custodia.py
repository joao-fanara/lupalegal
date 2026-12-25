"""Gate hash-only do piloto independente. Não lê arquivos, chama rede ou classifica."""
from __future__ import annotations
import hashlib
import json
import re

MAX_BYTES = 640_000
def sha(b):
    return hashlib.sha256(b).hexdigest()

def digest(x):
    if not isinstance(x,str) or not re.fullmatch(r'[0-9a-f]{64}',x):
        raise ValueError('resumo de custódia inválido')
    return x

def exato(x, chaves):
    if not isinstance(x,dict) or set(x)!=set(chaves.split()):
        raise ValueError('estrutura de custódia inválida')
    return x

def pares_sem_repetir(pares):
    d=dict(pares)
    if len(d)!=len(pares):
        raise ValueError('chave de custódia repetida')
    return d

def recusar(_):
    raise ValueError('constante inválida')

def conjunto(x,minimo,maximo):
    if not isinstance(x,list) or not minimo<=len(x)<=maximo:
        raise ValueError('quantidade de resumos incompatível')
    r={digest(v) for v in x}
    if len(r)!=len(x):
        raise ValueError('resumos repetidos na mesma lista')
    return r

def conferir_grupos(grupos, ids, documentos, total, distintos, repeticoes, reservado):
    """Conferência estrutural do agrupamento hash-only, atestado no envelope."""
    if not isinstance(grupos,list) or len(grupos)!=len(ids):
        raise ValueError('agrupamento documental incompleto')
    if (any(type(x) is not int for x in (total,distintos,repeticoes))
            or not len(ids)<=total<=4500 or distintos!=len(documentos)
            or repeticoes!=total-distintos or repeticoes<0):
        raise ValueError('contagens documentais incompatíveis')
    vistos,uniao,papeis=set(),set(),{'titular':0,'reserva':0}
    ocorrencias=0
    for g in grupos:
        g=exato(g,'id_sha256 documentos_sha256 papel' if reservado else 'id_sha256 documentos_sha256')
        k=digest(g['id_sha256'])
        if k not in ids or k in vistos:
            raise ValueError('identificador ausente/repetido no agrupamento')
        vistos.add(k)
        docs=conjunto(g['documentos_sha256'],1,100)
        uniao|=docs
        ocorrencias+=len(docs)
        if reservado:
            papel=g['papel']
            if not isinstance(papel,str) or papel not in papeis:
                raise ValueError('papel reservado inválido')
            papeis[papel]+=1
    if vistos!=ids or uniao!=documentos or ocorrencias!=total:
        raise ValueError('agrupamento não corresponde à cobertura e lista de bytes')
    if reservado and papeis!={'titular':30,'reserva':15}:
        raise ValueError('papéis dos 45 editais incompatíveis')

def ler_custodia(b, esperado):
    """Digest esperado deve ser recebido do custodiante por canal autenticado separado.
    O digest não autentica a pessoa nem comprova a cobertura declarada sozinho.
    """
    if len(b)>MAX_BYTES or digest(esperado)!=sha(b):
        raise ValueError('custódia não coincide com resumo autenticado esperado')
    try:
        m=exato(json.loads(b.decode('utf-8'),object_pairs_hook=pares_sem_repetir,parse_constant=recusar),
                'contrato origem reservados_ids desenvolvimento_ids documentos_sha256 documentos_desenvolvimento_sha256 grupos_reservados grupos_desenvolvimento cobertura rodadas')
    except (UnicodeError,RecursionError) as e:
        raise ValueError('custódia ilegível') from e
    if m['contrato']!='lupalegal-sombra-custodia/3':
        raise ValueError('contrato de custódia desconhecido')
    origem=exato(m['origem'],'amostra_sha256 desenvolvimento_sha256 inventario_documental_sha256 inventario_documental_desenvolvimento_sha256')
    for v in origem.values(): digest(v)
    r=conjunto(m['reservados_ids'],45,45)
    dev=conjunto(m['desenvolvimento_ids'],14,14)
    if r&dev: raise ValueError('reservados e desenvolvimento se sobrepõem')
    c=exato(m['cobertura'],'titulares reservas editais_com_inventario documentos_total documentos_distintos documentos_repeticoes desenvolvimento_com_inventario desenvolvimento_documentos_total desenvolvimento_documentos_distintos desenvolvimento_documentos_repeticoes')
    if any(type(c[k]) is not int for k in c) or (c['titulares'],c['reservas'],c['editais_com_inventario'],c['desenvolvimento_com_inventario'])!=(30,15,45,14):
        raise ValueError('cobertura de titulares, reservas ou inventário insuficiente')
    if not 45<=c['documentos_total']<=4500:
        raise ValueError('total de documentos incompatível')
    if not 14<=c['desenvolvimento_documentos_total']<=1400:
        raise ValueError('total de documentos de desenvolvimento incompatível')
    docs=conjunto(m['documentos_sha256'],1,c['documentos_total'])
    devdocs=conjunto(m['documentos_desenvolvimento_sha256'],1,c['desenvolvimento_documentos_total'])
    conferir_grupos(m['grupos_reservados'],r,docs,c['documentos_total'],c['documentos_distintos'],c['documentos_repeticoes'],True)
    conferir_grupos(m['grupos_desenvolvimento'],dev,devdocs,c['desenvolvimento_documentos_total'],
                    c['desenvolvimento_documentos_distintos'],c['desenvolvimento_documentos_repeticoes'],False)
    if docs&devdocs:
        raise ValueError('conteúdo reservado também presente no desenvolvimento; independência não demonstrada')
    if not isinstance(m['rodadas'],list) or not 1<=len(m['rodadas'])<=5:
        raise ValueError('plano de rodadas ausente')
    plano,iv,dv={},set(),set()
    for rodada in m['rodadas']:
        rodada=exato(rodada,'manifesto_sha256 ids_sha256 documentos_sha256')
        h=digest(rodada['manifesto_sha256'])
        ids=conjunto(rodada['ids_sha256'],1,5)
        arqs=conjunto(rodada['documentos_sha256'],len(ids),len(ids)*10)
        if h in plano or ids&iv or arqs&dv:
            raise ValueError('manifesto, ID ou documento repetido entre rodadas')
        if ids&(r|dev) or arqs&(docs|devdocs):
            raise ValueError('plano alcança conjunto reservado ou desenvolvimento')
        plano[h]=(ids,arqs)
        iv|=ids; dv|=arqs
    if not 3<=len(iv)<=5:
        raise ValueError('piloto inicial exige 3 a 5 editais distintos no plano completo')
    return {'reservados_ids':r,'rodadas':plano,'envelope_sha256':sha(b)}


def verificar_plano(custodia, manifestos):
    """Preflight opcional do conjunto completo; recebe apenas bytes de manifestos.
    Não abre documentos nem altera o gate obrigatório em avaliar.py.
    O operador usa ler_bytes_limitados para ler cada arquivo estável.
    """
    if len(manifestos)!=len(custodia['rodadas']):
        raise ValueError('plano não recebeu todos os manifestos')
    vistos=set()
    try:
        for b in manifestos:
            if len(b)>64_000 or sha(b) in vistos:
                raise ValueError('manifesto repetido ou grande demais')
            vistos.add(sha(b))
            m=exato(json.loads(b.decode('utf-8'),object_pairs_hook=pares_sem_repetir,parse_constant=recusar),
                    'contrato natureza editais')
            if m['contrato']!='lupalegal-sombra-manifesto/1' or m['natureza']!='publico' or not isinstance(m['editais'],list):
                raise ValueError('plano exige manifesto público')
            ids,docs=set(),set()
            for e in m['editais']:
                e=exato(e,'id fonte versao documentos'); k=e['id']
                if not isinstance(k,str) or not re.fullmatch(r'[0-9]{14}-1-[0-9]{6}/[0-9]{4}',k) or int(k.split('-')[2].split('/')[0])==0:
                    raise ValueError('ID público não canônico')
                h=sha(k.encode())
                if h in ids:
                    raise ValueError('ID repetido')
                ids.add(h)
                if not isinstance(e['documentos'],list) or not 1<=len(e['documentos'])<=10:
                    raise ValueError('quantidade de documentos inválida')
                for d in e['documentos']:
                    d=exato(d,'id nome arquivo fonte versao sha256'); h=digest(d['sha256'])
                    if h in docs:
                        raise ValueError('documento repetido')
                    docs.add(h)
            if custodia['rodadas'].get(sha(b))!=(ids,docs):
                raise ValueError('manifesto não coincide com plano atestado')
        if vistos!=set(custodia['rodadas']):
            raise ValueError('manifestos incompletos')
    except (UnicodeError,RecursionError,TypeError) as e:
        raise ValueError('manifesto ilegível') from e
    return len(vistos),sum(len(x[0]) for x in custodia['rodadas'].values())
