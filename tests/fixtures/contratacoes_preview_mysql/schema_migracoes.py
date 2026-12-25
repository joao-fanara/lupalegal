"""Somente DDL selecionado das migrações versionadas, sem DML, banco ou rede."""
from pathlib import Path
import hashlib,re
RAIZ=Path(__file__).resolve().parents[3]/'backend/db'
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
MIGRACOES_SHA={'001-esquema.sql': 'f5880e8b786da163326aba3d5f07dd98a57edff91d8bbeb7213ed3629cab0a99', '002-materias-sem-numero.sql': 'd77e44afd8d9b3193a1b3d605901dcff7573d2a655788ed192ca10ef565fedf4', '004-vinculada.sql': 'efdd6f87925f8de500316fec350b351fbec1048b5a0f7472493eee0b38e3a7b0', '005-classificacao.sql': 'eac3a30e18141dcb0ea8894407869dae2d005db3b0e2ab158543322a3da69257', '007-processo.sql': '464b0b7ad9ec244a97f8696d22ada1189b0e4d6ed41872dfe6732f507f15a525', '008-rotulo.sql': 'bb08bff625fd1fa9cd13b100ed24dc1a410ae942117f4b0fcd9b8f99dcf38190', '009-cabecalho-mais-longo.sql': '83e01523089c7f099f02111b4aec98b4fec72e5ef2558cc12078e1165bcfc2cb', '011-identidade-da-publicacao.sql': '68e2bbb68a63c06cf08e2bde22bdb0c0c62a552ac4934d3db280714d600da88f', '012-documentos-ocultados.sql': '2aa5e7ec329dd72d5b4409afa71b802573025453d27e04e3bd60bb7636cea71e', '014-pasta-titular.sql': 'bfd8b6e2ba03d4fa81c9da529b1e65747d6cf80bb12f23d729c07956342156ee', '024-contratacoes.sql': 'de9ade8ca62abadb459a30d28f915fdf4c444e0e16c88723b95fadf210c26258', '035-contratacao-empresa.sql': '01a3fa0d0262e7c1f77094f3b1a2e95beaed8a0d0664ec10bb04e0a15c9e8673', '039-cnpj-divergente.sql': '3854dea699b080f3d99a4d61efb5b14aaa930caf8622b8f0b68b37e1d0e247c5', '066-preco-unidade.sql': '207baac8f0dabd249366a82110fd0362bb30a6696292eb9aced3810df397bb56', '074-atos-indice-data-numero.sql': '4a36e3a0f77e89de72ffaf36a810f02aa301c9d0be31083ecb76cebc4c8231bb', '076-atos-indices-ordens.sql': '8da2887a682ecb3ed1b9758efc5b4785a1e8be43e15e86c960188fe7f0eb6073', '078-contratacao-instrumento-tipo-numero.sql': 'c7a2dc1d1a8697e10792470b3617c99dd048b6f48e12eb2ff643fe43bcb38a18'}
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
        b=(RAIZ/arquivo).read_bytes()
        if hashlib.sha256(b).hexdigest()!=MIGRACOES_SHA[arquivo]: raise ValueError('migração divergente: '+arquivo)
        for stmt in sql_statements(b.decode('utf-8')):
            m=re.match(r'(?:CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?|ALTER\s+TABLE\s+)([a-z_]+)\b',stmt,re.I)
            if m and m.group(1).lower() in tabelas:
                vistos.add(m.group(1).lower());out.append(stmt)
        if vistos!=tabelas: raise ValueError('DDL esperado ausente em '+arquivo)
    return out
if __name__=='__main__': print('DDL selecionado:',len(ddl_selecionado()),'comandos,',len(PLAN),'migrações; nenhum DML')
