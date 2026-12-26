"""Filtro adicional de homologação, sem banco/CLI/parse de vigência.

Não altera tipo histórico, pontuação, rotina de carga ou o planner T1 pinado.
Todo retorno original significa somente pré-candidato documental.
"""
from __future__ import annotations
import re
import unicodedata
from dataclasses import dataclass

ORIGINAL = "original_pre_candidato"
HOLD = "hold"
I = "contratacao_instrumento"
TITULOS_ORIGINAL = frozenset({
    "extrato de instrumento contratual", "extratos de instrumentos contratuais",
    "extrato de contrato", "extratos de contratos",
})
ROTULOS_NEUTROS = frozenset({"", "contrato", "contratos", "compras"})
# NFKD e casefold antes da comparação de palavras; diacríticos não são
# identificação do contrato. A referência é cotejada novamente pelo T1.
def norm(x):
    if not isinstance(x, str):
        return ""
    return " ".join("".join(c for c in unicodedata.normalize("NFKD",x).casefold()
                            if unicodedata.category(c) != "Mn").split())

# Precedência apenas em título e INSTRUMENTO: nunca no OBJETO/PARTES.
_REGRAS = (
    ("retificacao", r"\b(?:retifica(?:cao|do|da)|rerratificacao|re[- ]ratificacao|errata|republica(?:cao|do|da))\b"),
    ("apostilamento", r"\bapostilamento\b"),
    ("aditivo", r"\baditivo\b"),
    ("convenio", r"\bconvenio\b"),
    ("outro_instrumento", r"\b(?:cooperacao|comodato|distrato|rescisao|resilicao|permissao|parceria|ata de registro|ajuste de contas|concessao|estagio)\b"),
)
# Uma lista restrita de referências, não gramática de todos os contratos.
_REF = re.compile(r"(?:termo de )?contrato\s+(?:(?:n(?:o|°|\.)?\.?|n\.)\s*)?\d+[a-z]?\s*/\s*\d{4}(?:/[a-z][a-z0-9-]{0,15}){0,3}\.?")
_PREFIXO = re.compile(r"\binstrumento\s*:", re.I)

def _derivado(*textos):
    conjunto=" ".join(norm(z) for z in textos)
    for tipo, padrao in _REGRAS:
        if re.search(padrao, conjunto):
            return tipo
    return None

def rotular(titulo, rotulo, instrumento):
    """Só strings estruturais já delimitadas. Não recebe o texto do objeto."""
    if not all(isinstance(v,str) or v is None for v in (titulo,rotulo,instrumento)):
        return HOLD
    tipo = _derivado(titulo,rotulo,instrumento)
    if tipo:
        return tipo
    tit, rot, ins = norm(titulo), norm(rotulo), norm(instrumento)
    # Aceitar título positivo em cabecalho ou rotulo; ambos devem ser
    # reconhecidos ou neutros. 'Extrato de termo' não é prova de original.
    combina = (tit in TITULOS_ORIGINAL and rot in ROTULOS_NEUTROS|TITULOS_ORIGINAL
               or rot in TITULOS_ORIGINAL and tit in ROTULOS_NEUTROS|TITULOS_ORIGINAL)
    return ORIGINAL if combina and _REF.fullmatch(ins) else HOLD

@dataclass(frozen=True)
class Triagem:
    categoria: str
    motivo: str

def selecionar_snapshot(t, snapshot):
    """Verifica uma única imagem T1 já lida por adaptador aprovado.

    Resultado fechado e agregado. Nunca devolve texto, ID, data ou identidade.
    Não executa _pure_plan nem afirma vigência. Usa apenas o extrator
    estrutural existente (blocos/campos), sem ampliar seu escopo.
    """
    try:
        if not isinstance(snapshot,dict) or len(snapshot)!=1:
            return Triagem(HOLD,"escopo_um_ato")
        reg=next(iter(snapshot.values()))
        f, antigos=reg["fonte"],reg["derivados"][I]
        texto,cab,rot=f["texto"],f["cabecalho"],f["rotulo"]
        if not isinstance(texto,str) or not texto.strip():
            return Triagem(HOLD,"sem_corpo")
        if not all(v is None or isinstance(v,str) for v in (cab,rot)):
            return Triagem(HOLD,"cabecalho_invalido")
        marcas=list(_PREFIXO.finditer(texto))
        prefixo=texto[:marcas[0].start()] if marcas else ""
        # Prefixo estrutural anterior a qualquer campo pode conter título
        # superior de retificação. Nenhuma palavra do corpo altera tipologia.
        tipo=_derivado(cab,rot)
        if tipo:
            return Triagem(tipo,"titulo_derivado")
        if len(marcas)!=1:
            return Triagem(HOLD,"fronteira_ambigua")
        # Prefixo desconhecido não ganha classificação por conter palavras;
        # só um cabeçalho superior explícito de correção admite esse rótulo.
        npre=norm(prefixo)
        if re.match(r"^(?:retificacao|rerratificacao|re-ratificacao|errata|republicacao)(?: |$)",npre) and ":" not in npre:
            return Triagem("retificacao","titulo_derivado")
        if npre not in ROTULOS_NEUTROS|TITULOS_ORIGINAL:
            return Triagem(HOLD,"fronteira_ambigua")
        blocos=t.blocos(texto)
        if len(blocos)!=1:
            return Triagem(HOLD,"multiplos_instrumentos")
        c=t.campos(blocos[0])
        ins=c.get("INSTRUMENTO")
        tipo=rotular(cab,rot,ins)
        if tipo!=ORIGINAL:
            return Triagem(tipo,"tipo_nao_original")
        if len(antigos)!=1 or antigos[0].get("tipo")!="contrato" or antigos[0].get("ordem")!=0:
            return Triagem(HOLD,"registro_derivado_ambiguo")
        # Comparar texto estrutural normalizado somente para triagem; CAS/
        # hash textual/material/T1 já existentes continuam obrigatórios.
        if norm(antigos[0].get("instrumento")).rstrip(".")!=norm(ins).rstrip("."):
            return Triagem(HOLD,"titulo_divergente")
        return Triagem(ORIGINAL,"conferencia_temporal_pendente")
    except (KeyError, TypeError, ValueError, AttributeError):
        return Triagem(HOLD,"estrutura_invalida")


def selecionar_antes_do_plano(p,t,rev,snapshot,*,fonte_humana_tipologia,fonte_humana_vigencia):
    """Ponto de encaixe offline/futuro, não um executor.

    As atestações são fornecidas por operador depois de verificar a página
    oficial (na sessão futura devem estar vinculadas ao envelope de custódia);
    não geram datas e não substituem comparação documental das datas do plano.
    """
    tr=selecionar_snapshot(t,snapshot)
    if tr.categoria!=ORIGINAL or fonte_humana_tipologia is not True or fonte_humana_vigencia is not True:
        return tr, None
    return tr, p._pure_plan(t,rev,snapshot)
