"""Candidato focal: comparações pelo índice SQL, não por lower/casefold.
Sem conexão/CLI própria. Ativar somente sob gate e cursor primário atestado.
"""
class IdentidadeInvalida(ValueError): pass
MAX_DISTINTAS=1000


def exigir(ok, mensagem):
    if not ok:raise IdentidadeInvalida(mensagem)


def normalizar_id(v):
    if v is None or (type(v) is str and v==""):return None
    exigir(type(v) in (str,int),"tipo de identificador inválido")
    s=str(v)
    try:
        b=s.encode("utf-8",errors="strict")
    except UnicodeError:
        raise IdentidadeInvalida("identificador fora de utf8mb4") from None
    exigir(1<=len(s)<=16 and 1<=len(b)<=64,"identificador excede VARCHAR(16)")
    # No regex of presumed official format, no trimming/ASCII transliteration.
    return s


def normalizar_registros(rs):
    saida=[]
    vistos=set()
    for r in rs:
        s=normalizar_id(r.get("id_ioerj"))
        if s is not None:
            exigir(s not in vistos,"identificador duplicado")
            vistos.add(s)
        elif not r.get("fronteira_incerta"):
            raise IdentidadeInvalida("ato limpo sem identificador")
        saida.append({**r,"id_ioerj":s})
    return saida


def contrato(q, tabela="atos"):
    # Table identifier is not interpolated; used only as metadata parameter.
    q.execute("SELECT DATA_TYPE,CHARACTER_MAXIMUM_LENGTH,CHARACTER_SET_NAME,COLLATION_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=%s AND column_name='id_ioerj'",(tabela,))
    exigir(q.fetchall()==(("varchar",16,"utf8mb4","utf8mb4_unicode_ci"),),"contrato de coluna divergente")
    q.execute("SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=%s ORDER BY INDEX_NAME,SEQ_IN_INDEX",(tabela,))
    indices={}
    for nome,nonunique,seq,col,prefix in q.fetchall():
        indices.setdefault(nome,[]).append((nonunique,seq,col,prefix))
    exigir(any(r==[(0,1,"edicao_id",None),(0,2,"id_ioerj",None)] for r in indices.values()),"índice único exato não confirmado")
    q.execute("SELECT @@character_set_client,@@character_set_connection,@@character_set_results")
    exigir(tuple(q.fetchone())==("utf8mb4","utf8mb4","utf8mb4"),"conexão não utf8mb4")


def classes_sql(q,ids):
    """Group all distinct raw strings together under the actual column collation.
    Return ordinals only; never print values. Complete groups proven by counts and coverage.
    """
    ids=sorted(set(x for x in (normalizar_id(v) for v in ids) if x is not None))
    exigir(len(ids)<=MAX_DISTINTAS,"edição excede orçamento do preflight de identidade")
    if not ids:return {}
    arms=["SELECT %s AS ordinal, CONVERT(%s USING utf8mb4) COLLATE utf8mb4_unicode_ci AS k" for _ in ids]
    args=tuple(y for i,s in enumerate(ids) for y in (i,s))
    q.execute("SELECT COUNT(*) AS n,GROUP_CONCAT(ordinal ORDER BY ordinal SEPARATOR ',') AS ordinais FROM ("+" UNION ALL ".join(arms)+") AS candidatos GROUP BY k",args)
    rows=q.fetchall()
    q.execute("SHOW COUNT(*) WARNINGS")
    exigir(q.fetchone()[0]==0,"consulta de equivalência produziu avisos")
    out={};seen=set()
    for n,ordinais in rows:
        exigir(type(n) is int and n>0 and isinstance(ordinais,str),"classes inválidas")
        try:ix=[int(x) for x in ordinais.split(",")]
        except ValueError:raise IdentidadeInvalida("classes inválidas") from None
        exigir(len(ix)==n and len(ix)==len(set(ix)) and all(0<=i<len(ids) and i not in seen for i in ix),"classe truncada ou inválida")
        seen.update(ix)
        for i in ix:out[ids[i]]=min(ix)
    exigir(seen==set(range(len(ids))),"equivalência incompleta")
    return out


def recusar_aliases(q,originais,revisados,existentes,herdados):
    """Inputs normalized to strings and checked for exact duplicates.
    Existing/old IDs may repeat exactly across collections (legitimate match).
    Any distinct spelling equivalent to DB unique key is ambiguity, not identity proof.
    """
    a=normalizar_registros(originais);b=normalizar_registros(revisados)
    exigir(len(a)==len(b) and all(x["id_ioerj"]==y["id_ioerj"] for x,y in zip(a,b)),"revisão alterou identidade")
    ids=[r["id_ioerj"] for r in a+b]+list(existentes)+list(herdados)
    classes=classes_sql(q,ids)
    exigir(len(classes)==len(set(classes.values())),"identificadores distintos equivalentes no índice; revisão necessária")
    return a,b
