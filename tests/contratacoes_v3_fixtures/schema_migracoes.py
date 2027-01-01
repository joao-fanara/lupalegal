"""Somente DDL selecionado das migrações versionadas, sem DML, banco ou rede."""
from pathlib import Path
import re
RAIZ=Path(__file__).resolve().parents[2]/'backend/db'
PLAN=[
 ('001-esquema.sql',{'edicoes','atos','ato_corpo'}),
 ('002-materias-sem-numero.sql',{'atos'}),('004-vinculada.sql',{'atos'}),
 ('005-classificacao.sql',{'atos','ato_natureza'}),('007-processo.sql',{'atos'}),
 ('008-rotulo.sql',{'atos'}),('009-cabecalho-mais-longo.sql',{'atos'}),
 ('011-identidade-da-publicacao.sql',{'atos'}),('012-documentos-ocultados.sql',{'atos'}),
 ('014-pasta-titular.sql',{'atos'}),('024-contratacoes.sql',{'contratacao_instrumento','licitacao_publicacao'}),
 ('035-contratacao-empresa.sql',{'contratacao_empresa'}),('039-cnpj-divergente.sql',{'contratacao_empresa'}),
 ('066-preco-unidade.sql',{'contratacao_instrumento','licitacao_publicacao'}),
 ('074-atos-indice-data-numero.sql',{'atos'}),('076-atos-indices-ordens.sql',{'atos'}),
 ('078-contratacao-instrumento-tipo-numero.sql',{'contratacao_instrumento'}),
]
def sql_statements(text):
    out=[]; part=[]; q=None; i=0
    while i<len(text):
        c=text[i]
        if q:
            part.append(c)
            if c=='\\' and i+1<len(text):
                i+=1;part.append(text[i])
            elif c==q:
                if i+1<len(text) and text[i+1]==q: i+=1;part.append(text[i])
                else: q=None
        elif c in ("'",'"','`'):
            q=c;part.append(c)
        elif c=='#' or (text[i:i+2]=='--' and (i+2==len(text) or text[i+2].isspace())):
            end=text.find('\n',i);i=len(text) if end<0 else end;part.append('\n')
        elif text[i:i+2]=='/*':
            end=text.find('*/',i+2)
            if end<0: raise ValueError('comentário SQL incompleto')
            i=end+1;part.append(' ')
        elif c==';':
            stmt=''.join(part).strip()
            if stmt: out.append(stmt)
            part=[]
        else: part.append(c)
        i+=1
    if q or ''.join(part).strip(): raise ValueError('SQL incompleto')
    return out
def ddl_selecionado():
    out=[]
    for arquivo,tabelas in PLAN:
        vistos=set()
        for stmt in sql_statements((RAIZ/arquivo).read_text(encoding='utf-8')):
            m=re.match(r'(?:CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?|ALTER\s+TABLE\s+)([a-z_]+)\b',stmt,re.I)
            if m and m.group(1).lower() in tabelas:
                vistos.add(m.group(1).lower());out.append(stmt)
        if vistos!=tabelas: raise ValueError('DDL esperado ausente em '+arquivo)
    return out
if __name__=='__main__': print('DDL selecionado:',len(ddl_selecionado()),'comandos,',len(PLAN),'migrações; nenhum DML')
