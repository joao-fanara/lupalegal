"""PROVA SINTÉTICA de reversão seletiva T1, sem conexão, CLI de execução ou autoaplicação.
Somente adaptador fake. SQL gerado não é executado aqui. NO-GO produção até homologação Percona.
"""
from __future__ import annotations
from copy import deepcopy
from datetime import date
from decimal import Decimal
import hashlib
import json

CANDIDATO = '2da2e8d9de1c6d2bc49856ddae168c8049c73d244f4133f40860dacf276c13b7'
MAX_ATOS = 200
FONTE = ('data_pub','cabecalho','rotulo','processo','texto','entidade_sistema')
TABELAS = {
 'contratacao_instrumento': (
     ('ato_id','ordem'), 'ux_contratacao_ato',
     'id ato_id ordem tipo numero instrumento partes objeto valor processo assinatura inicio fim como rescisao quantidade unidade valor_num'.split()),
 'licitacao_publicacao': (
     ('ato_id',), 'PRIMARY',
     'ato_id fase modalidade numero processo objeto trecho quantidade unidade valor'.split()),
 'contratacao_empresa': (
     ('ato_id','fonte','ordem'), 'ux_empresa_ato',
     'id ato_id fonte ordem papel nome nome_normalizado cnpj origem_cnpj cnpj_divergente razao_do_cnpj'.split()),
}
INTEIROS={'id','ordem','rescisao','quantidade'}
DATAS={'assinatura','inicio','fim'}
CURADORIA={'cnpj_divergente','razao_do_cnpj'}
COMO={'datas explícitas','duração a partir de data citada','fim explicitado no extrato'}

class Recusa(RuntimeError):
    """Conflito de contrato/imagem; nada é aprovado por inferência."""

def exigir(ok, motivo):
    if not ok:
        raise Recusa(motivo)

def tipo(tabela, coluna):
    if coluna in INTEIROS: return 'I'
    if coluna in DATAS: return 'D'
    if coluna=='valor_num' or (tabela=='licitacao_publicacao' and coluna=='valor'): return 'M'
    return 'S'

def checar_tipo(valor, t):
    if valor is None: return
    esperado={'S':str,'I':int,'D':date,'M':Decimal}[t]
    exigir(type(valor) is esperado and (t!='M' or valor.is_finite()), 'tipo de imagem inválido')
    if t=='S':
        try: valor.encode('utf-8')
        except UnicodeError as exc: raise Recusa('texto não codificável') from exc

def canon(obj):
    """Tipos explícitos; não converte NULL em vazio, não normaliza Unicode."""
    if obj is None: return ['N']
    if type(obj) is str: return ['S',obj]
    if type(obj) is int: return ['I',str(obj)]
    if type(obj) is date: return ['D',obj.isoformat()]
    if type(obj) is Decimal and obj.is_finite():
        return ['M','0' if obj==0 else format(obj,'f').rstrip('0').rstrip('.') if '.' in format(obj,'f') else format(obj,'f')]
    if type(obj) is list: return ['L',[canon(x) for x in obj]]
    if type(obj) is dict and all(type(k) is str for k in obj):
        return ['O',[[k,canon(obj[k])] for k in sorted(obj)]]
    raise Recusa('tipo de imagem indefinido')

def hash_obj(obj):
    return hashlib.sha256(json.dumps(canon(obj),ensure_ascii=False,separators=(',',':')).encode('utf-8')).hexdigest()

def igual(a,b):
    return canon(a)==canon(b)

def chave(tabela,row):
    return tuple(row[x] for x in TABELAS[tabela][0])

def normalizar(imagem, dia):
    """Imagem fechada por ato, inclui linhas completas e a ausência explícita por lista vazia."""
    exigir(type(imagem) is dict and 0<len(imagem)<=MAX_ATOS, 'escopo vazio/fora do teto')
    exigir(type(dia) is date,'data única obrigatória')
    out={}; fisicos={t:set() for t in TABELAS}
    for ato, reg in imagem.items():
        exigir(type(ato) is str and 0<len(ato)<=191,'ato inválido')
        exigir(type(reg) is dict and set(reg)=={'fonte','naturezas','derivados'},'imagem de ato incompleta')
        fonte=reg['fonte']
        exigir(type(fonte) is dict and set(fonte)==set(FONTE),'fonte incompleta/ausente')
        exigir(fonte['data_pub']==dia and type(fonte['data_pub']) is date,'fonte fora do dia aprovado')
        for c in FONTE: checar_tipo(fonte[c],'D' if c=='data_pub' else 'S')
        exigir(type(fonte['texto']) is str,'corpo ausente; não autoriza reversão')
        ns=reg['naturezas']
        exigir(type(ns) is list and all(type(x) is list and len(x)==2 and all(type(v) is str for v in x) for x in ns),'naturezas inválidas')
        exigir(len({x[0] for x in ns})==len(ns),'natureza duplicada')
        ds=reg['derivados']
        exigir(type(ds) is dict and set(ds)==set(TABELAS),'três tabelas obrigatórias')
        novo={}
        for t,(keys,_,cols) in TABELAS.items():
            rows=ds[t]
            exigir(type(rows) is list,'lista de derivados obrigatória')
            vistos=set(); novas=[]
            for row in rows:
                exigir(type(row) is dict and set(row)==set(cols),'schema de imagem incompleto/diferente')
                for c in cols: checar_tipo(row[c],tipo(t,c))
                exigir(row['ato_id']==ato and all(row[k] is not None for k in keys),'chave/ato não corresponde')
                k=chave(t,row)
                exigir(k not in vistos,'chave de negócio duplicada')
                vistos.add(k)
                if 'id' in cols:
                    exigir(type(row['id']) is int and row['id']>0 and row['id'] not in fisicos[t],'ID físico ausente/duplicado')
                    fisicos[t].add(row['id'])
                novas.append(deepcopy(row))
            novo[t]=sorted(novas,key=lambda x:chave(t,x))
        out[ato]={'fonte':deepcopy(fonte),'naturezas':sorted(deepcopy(ns)),'derivados':novo}
    return out

def criar_plano(antes,depois,dia):
    a,b=normalizar(antes,dia),normalizar(depois,dia)
    exigir(set(a)==set(b),'escopos diferentes')
    ops=[]
    for ato in sorted(a):
        x,y=a[ato],b[ato]
        exigir(igual(x['fonte'],y['fonte']) and igual(x['naturezas'],y['naturezas']),'T1 não deveria alterar fonte/natureza')
        if any(row[c] is not None for row in x['derivados']['contratacao_empresa'] for c in CURADORIA):
            exigir(igual(x['derivados'],y['derivados']),'ato retido por curadoria SIGA sofreu delta')
            continue
        for t,(keys,_,cols) in TABELAS.items():
            ba={chave(t,row):row for row in x['derivados'][t]}
            aa={chave(t,row):row for row in y['derivados'][t]}
            exigir(set(ba)<=set(aa),'linha anterior removida: T1 não deveria apagar')
            for k in sorted(aa):
                row=aa[k]; velho=ba.get(k)
                if velho is None:
                    exigir(not (t=='contratacao_empresa' and any(row[c] is not None for c in CURADORIA)),'linha nova com curadoria incompatível')
                    ops.append({'ato':ato,'tabela':t,'acao':'delete_inserido','depois':row,'antes':None,'campos':[]})
                    continue
                dif=[c for c in cols if not igual(velho[c],row[c])]
                if not dif: continue
                exigir(not set(dif)&(set(keys)|{'id'}|CURADORIA),'ID/chave/curadoria alterado')
                for c in dif:
                    if c=='como' and t=='contratacao_instrumento':
                        exigir(row[c] in COMO and any(k2 in dif and velho[k2] is None and row[k2] is not None for k2 in ('inicio','fim')),'como sem vigência preenchida')
                    else:
                        exigir(velho[c] is None and row[c] is not None,'mudança de material não nulo; não é T1')
                ops.append({'ato':ato,'tabela':t,'acao':'restaurar_campos','depois':row,'antes':velho,'campos':dif})
    base={'v':1,'candidato':CANDIDATO,'dia':dia,'antes':a,'depois':b,
          'sha_antes':hash_obj(a),'sha_depois':hash_obj(b),'ops':ops}
    base['sha_plano']=hash_obj(base)
    return base

def _col(c): return '`'+c+'`'

def sql_cas(op):
    """Gera DML CAS, NÃO executa. Chaves comuns para índice e comparação exata de TODOS os campos:
    textos BINARY null-safe, números/date/decimal null-safe. Nenhum SQL/valor arbitrário do usuário.
    """
    t=op['tabela']; exigir(t in TABELAS,'tabela fora da whitelist')
    keys,_,cols=TABELAS[t]; after=op['depois']
    exigir(set(after)==set(cols),'imagem CAS incompleta')
    where=' AND '.join(_col(k)+'=%s' for k in keys)
    params=[after[k] for k in keys]
    for c in cols:
        binary='BINARY ' if tipo(t,c)=='S' else ''
        where+=' AND '+binary+_col(c)+' <=> '+binary+'%s'
        params.append(after[c])
    if op['acao']=='delete_inserido':
        exigir(op['antes'] is None and not op['campos'],'delete inválido')
        return 'DELETE FROM '+_col(t)+' WHERE '+where,tuple(params)
    exigir(op['acao']=='restaurar_campos' and op['campos'],'operação inválida')
    campos=op['campos']
    exigir(len(set(campos))==len(campos) and set(campos)<=set(cols)-set(keys)-{'id'}-CURADORIA,'campo CAS não permitido')
    return ('UPDATE '+_col(t)+' SET '+','.join(_col(c)+'=%s' for c in campos)+' WHERE '+where,
            tuple(op['antes'][c] for c in campos)+tuple(params))

def sql_travas(ato):
    """Ordem proposta para fixture Percona schema migrations. Não executa.
    RR requerido; range por ato para detectar inserções inclusive ausência. PK/FK e nomes de índice
    precisam ser verificados no ambiente descartável; não presumir ordem do otimizador.
    """
    comandos=[
      ('SELECT data_pub,cabecalho,rotulo,processo,entidade_sistema FROM atos WHERE id=%s FOR UPDATE',(ato,)),
      ('SELECT texto FROM ato_corpo WHERE ato_id=%s FOR UPDATE',(ato,)),
      ('SELECT natureza,origem FROM ato_natureza FORCE INDEX (PRIMARY) WHERE ato_id=%s FOR UPDATE',(ato,))]
    for t,(_,idx,cols) in TABELAS.items():
        comandos.append(('SELECT '+','.join(_col(c) for c in cols)+' FROM '+_col(t)+' FORCE INDEX ('+_col(idx)+') WHERE ato_id=%s FOR UPDATE',(ato,)))
    return comandos

def reverter_sintetico(adaptador, plano, confirmacao):
    """Executor test-only (sem driver/CLI/connect). Exige SHA confirmada explicitamente.
    Adaptador deve bloquear todas as linhas/ranges ao ler e manter transação; fake apenas prova protocolo.
    Qualquer mudança posterior em qualquer ato aborta lote inteiro, incluindo curadoria.
    """
    exigir(type(adaptador) is FakeTxn,'somente adaptador fake autorizado neste protótipo')
    return _reverter(adaptador, plano, confirmacao)


def _reverter(adaptador, plano, confirmacao):
    """Protocolo privado compartilhado com fixture Percona. Não oferece conexão ou CLI real."""
    reconstruido=criar_plano(plano['antes'],plano['depois'],plano['dia'])
    exigir(confirmacao==plano.get('sha_plano')==reconstruido['sha_plano'] and igual(plano,reconstruido),'plano/hash não confirmado ou adulterado')
    adaptador.begin()
    try:
        atual={}
        # Adquire e mantém TODAS as travas do escopo antes de qualquer DML.
        for ato in sorted(reconstruido['antes']):
            atual[ato]=adaptador.lock_read(ato)
        atual=normalizar(atual,reconstruido['dia'])
        if igual(atual,reconstruido['antes']):
            adaptador.rollback()
            return 'ja_no_estado_anterior' if reconstruido['ops'] else 'sem_alteracao'
        exigir(igual(atual,reconstruido['depois']),'houve alteração posterior, ausência ou extra no escopo')
        for op in reconstruido['ops']:
            exigir(adaptador.cas(op)==1,'CAS não atingiu exatamente uma linha')
        # Verificação pós-DML sob as mesmas travas; rollback se algum campo foi afetado.
        final={ato:adaptador.lock_read(ato) for ato in sorted(reconstruido['antes'])}
        exigir(igual(normalizar(final,reconstruido['dia']),reconstruido['antes']),'imagem final diverge')
        adaptador.commit()
        return 'revertido'
    except BaseException:
        adaptador.rollback()
        raise

class FakeTxn:
    """Transação em memória; não simula locks/isolamento InnoDB. Permite contraprovas determinísticas."""
    def __init__(self, estado, *, falha_na=None, cas_zero_na=None, mutar_final=None):
        self.estado=deepcopy(estado); self.anterior=None
        self.falha_na=falha_na; self.cas_zero_na=cas_zero_na; self.mutar_final=mutar_final
        self.log=[]; self.n=0
    def begin(self):
        exigir(self.anterior is None,'já em transação')
        self.anterior=deepcopy(self.estado); self.log.append('BEGIN')
    def lock_read(self,ato):
        exigir(self.anterior is not None,'sem transação')
        self.log.append(('LOCK',ato))
        exigir(ato in self.estado,'ato ausente')
        return deepcopy(self.estado[ato])
    def cas(self,op):
        self.n+=1; self.log.append(('CAS',op['tabela'],op['acao']))
        sql_cas(op)  # valida geração sem executar
        if self.falha_na==self.n: raise RuntimeError('falha fictícia')
        if self.cas_zero_na==self.n: return 0
        t=op['tabela']; rows=self.estado[op['ato']]['derivados'][t]
        matches=[i for i,row in enumerate(rows) if igual(row,op['depois'])]
        if len(matches)!=1: return len(matches)
        i=matches[0]
        if op['acao']=='delete_inserido': del rows[i]
        else:
            for c in op['campos']: rows[i][c]=op['antes'][c]
        if self.mutar_final: self.mutar_final(self,op)
        return 1
    def commit(self):
        exigir(self.anterior is not None,'sem transação')
        self.anterior=None; self.log.append('COMMIT')
    def rollback(self):
        exigir(self.anterior is not None,'sem transação')
        self.estado=self.anterior; self.anterior=None; self.log.append('ROLLBACK')
