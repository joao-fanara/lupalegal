#!/usr/bin/env python3
"""Indicador experimental de dispensa por unidade gestora; somente leitura, fora do score.

Dois modos deliberadamente distintos:
* SIGA: pista documental por unidade textual e objeto textual idêntico; NÃO é UG/natureza confirmada.
* verificado: agrupamento por UG, exercício, ramo e inciso, com evidências e limites explicitamente conferidos.
Nunca grava banco, aciona rede, cron ou pontuação. Python 3.9; somente biblioteca padrão.
"""
from __future__ import annotations

import argparse
import collections
import csv
import hashlib
import io
import json
import re
import sys
import unicodedata
import zipfile
from datetime import date, datetime
from decimal import Decimal, InvalidOperation
from pathlib import Path
from urllib.parse import urlsplit

VERSAO = "dispensa-ug-sombra-v2"
FONTE_SIGA = "https://www.compras.rj.gov.br/siga/imagens/CONTRATOS.zip"
FONTE_LEI = "https://www.planalto.gov.br/ccivil_03/_ato2019-2022/2021/lei/l14133.htm"
FONTE_LIMITE_2026 = "https://www.planalto.gov.br/ccivil_03/_ato2023-2026/2025/decreto/d12807.htm"
# Somente cenários de referência do limite ordinário em 2026; o modo verificado exige a base aplicável.
REFERENCIA_2026 = {"I": 13098420, "II": 6549211}
MODALIDADES = {"Pequenas Compras", "Dispensa de Licitação", "Processo Eletrônico de Dispensa - Lei 14.133/21"}
CAMPOS_SIGA = {
    "Código do Contrato", "Processo", "ID Processo", "ID Licitação", "Unidade", "IDUG", "CodUG", "Data Contratação", "Objeto", "Tipo de Aquisição", "DATA_ASSINATURA", "URL PNCP",
    "EMERGENCIAL", "regimejuridico", "Status Contratação", "Valor Total Contrato/Valor Estimado para Contratação (R$)",
}
MAX_ENTRADA = 100 * 1024 * 1024
MAX_CSV_INFLADO = 300 * 1024 * 1024
MAX_LINHAS = 500_000
MAX_GRUPOS = 50
MAX_IDS = 25

def inteiro_positivo(x):
    return type(x) is int and 0 < x <= 10**18

def texto(x):
    return " ".join(x.split()) if isinstance(x, str) else ""

def data_iso(x):
    if not isinstance(x, str) or not re.fullmatch(r"\d{4}-\d{2}-\d{2}", x):
        return None
    try:
        return date.fromisoformat(x)
    except ValueError:
        return None

def data_siga(x):
    if not isinstance(x, str) or not re.fullmatch(r"\d{2}/\d{2}/\d{4}", x.strip()):
        return None
    try:
        return datetime.strptime(x.strip(), "%d/%m/%Y").date()
    except ValueError:
        return None

def centavos_siga(x):
    """Decimais brasileiros ou decimais com ponto; nunca float, nunca inventar zero."""
    s = texto(x)
    if re.fullmatch(r"\d{1,3}(?:\.\d{3})+,\d{2}|\d+(?:,\d{2})", s):
        s = s.replace(".", "").replace(",", ".")
    elif not re.fullmatch(r"\d+(?:\.\d{2})?", s):
        return None
    try:
        v = int(Decimal(s) * 100)
    except (InvalidOperation, ValueError, OverflowError):
        return None
    return v if inteiro_positivo(v) else None

def url_https(s):
    if not isinstance(s, str) or not s.startswith("https://") or len(s) > 2048:
        return False
    try:
        p = urlsplit(s)
        return bool(p.hostname and not p.username and not p.password)
    except ValueError:
        return False

def normalizar(s):
    return unicodedata.normalize("NFKC", texto(s)).casefold()

def resumo_saida(modo):
    return {"versao": VERSAO, "modo": modo, "fora_do_score": True, "publicacao": False,
            "nota": "Pista para conferência humana, não conclusão de irregularidade."}

def avaliar_verificado(payload):
    """Operação pura. As confirmações vêm de revisão documental independente, não de heurística SIGA."""
    def insuf(m):
        return resumo_saida("verificado") | {"classe": "EVIDENCIA_INSUFICIENTE", "motivo": m, "grupos": []}
    if not isinstance(payload, dict) or not isinstance(payload.get("recorte"), dict) or not isinstance(payload.get("linhas"), list):
        return insuf("Formato de entrada inválido")
    rec = payload["recorte"]
    if any(rec.get(k) is not True for k in ("historico_completo", "classificacao_confirmada", "limite_confirmado")):
        return insuf("Cobertura, classificação ou limite não comprovados")
    ano, ug = rec.get("ano"), texto(rec.get("ug_id"))
    inicio, fim = data_iso(rec.get("inicio")), data_iso(rec.get("fim"))
    limites = rec.get("limites_centavos")
    base = rec.get("base_valor")
    if (type(ano) is not int or not ug or not inicio or not fim or inicio.year != ano or fim.year != ano
            or inicio.month != 1 or inicio.day != 1 or fim < inicio or not isinstance(limites, dict)
            or base not in ("contratado_documentado", "despesa_documentada_no_exercicio")
            or not url_https(rec.get("fonte_limite")) or not url_https(rec.get("fonte_cobertura"))):
        return insuf("Recorte, fonte ou base de valor não comprovados")
    esperado = rec.get("quantidade_documentos_esperada")
    if type(esperado) is not int or esperado < 0 or esperado > MAX_LINHAS:
        return insuf("Quantidade documental esperada não comprovada")
    if len(payload["linhas"]) > MAX_LINHAS:
        return insuf("Volume acima do limite seguro")
    vistos, grupos = {}, {}
    excluidas = 0
    for l in payload["linhas"]:
        if not isinstance(l, dict):
            return insuf("Linha inválida")
        ident, ramo, inciso = texto(l.get("id")), texto(l.get("ramo_id")), l.get("inciso")
        d = data_iso(l.get("data"))
        valor = l.get("valor_centavos")
        ex = l.get("excluida")
        if (not ident or not ramo or inciso not in ("I", "II") or l.get("ug_id") != rec["ug_id"]
                or not d or not inicio <= d <= fim or l.get("base_valor") != base
                or not inteiro_positivo(valor) or type(ex) is not bool
                or l.get("fundamento_confirmado") is not True or l.get("valor_confirmado") is not True
                or not url_https(l.get("fonte")) or (ex and not url_https(l.get("fonte_excecao")))):
            return insuf("Identidade, natureza, fundamento, valor ou exceção não confirmados")
        ch = (ug, d.isoformat(), ramo, inciso, valor, ex, l.get("fonte_excecao") if ex else None)
        if ident in vistos:
            if vistos[ident] != ch:
                return insuf("Versões conflitantes do mesmo documento")
            continue  # mesma identidade documental não soma duas vezes
        vistos[ident] = ch
        if ex:
            excluidas += 1
            continue
        lim = limites.get(inciso)
        if not inteiro_positivo(lim):
            return insuf("Limite aplicável ao inciso não confirmado")
        k = (inciso, ramo)
        g = grupos.setdefault(k, {"inciso": inciso, "ramo_id": ramo, "total_centavos": 0,
                                 "limite_centavos": lim, "documentos": []})
        g["total_centavos"] += valor
        g["documentos"].append({"id": ident, "fonte": l["fonte"]})
    if len(vistos) != esperado:
        return insuf("Quantidade documental recebida diverge do recorte confirmado")
    saida = sorted(grupos.values(), key=lambda g: (-g["total_centavos"], g["inciso"], g["ramo_id"]))
    for g in saida:
        g["classe"] = "REVISAR" if g["total_centavos"] >= g["limite_centavos"] else "SEM_INDICIO_NO_RECORTE"
        g["documentos"].sort(key=lambda x: x["id"])
    classe = "REVISAR" if any(g["classe"] == "REVISAR" for g in saida) else "SEM_INDICIO_NO_RECORTE"
    return resumo_saida("verificado") | {"classe": classe, "ug_id": ug, "ano": ano, "inicio": inicio.isoformat(),
        "fim": fim.isoformat(), "base_valor": base, "fonte_limite": rec["fonte_limite"],
        "fonte_cobertura": rec["fonte_cobertura"], "excluidas_confirmadas": excluidas, "grupos": saida}

def triagem_siga(linhas, ano, unidade=None, max_grupos=MAX_GRUPOS):
    """Pistas por códigos UG do SIGA e identidade textual; sem confirmação jurídica, sem score ou dados pessoais."""
    if ano != 2026:
        raise ValueError("Sem limite ordinário verificado neste piloto para o ano solicitado")
    if not 1 <= max_grupos <= MAX_GRUPOS:
        raise ValueError("Limite de grupos fora do intervalo")
    counts = collections.Counter()
    por_codigo = {}
    vistos = {}
    conflitos = set()
    pendencias = collections.defaultdict(list)
    def pendencia(motivo, cod):
        counts[motivo] += 1
        if re.fullmatch(r"\d{1,10}", cod) and len(pendencias[motivo]) < MAX_IDS:
            pendencias[motivo].append(cod)
    for l in linhas:
        counts["linhas_lidas"] += 1
        if counts["linhas_lidas"] > MAX_LINHAS:
            raise ValueError("Volume acima do limite seguro")
        # Guardamos um hash dos campos relevantes inclusive em linhas excluídas.
        # Uma versão cancelada/fora da janela do mesmo código não pode deixar a versão antiga pontuar.
        cod = texto(l.get("Código do Contrato"))
        if re.fullmatch(r"\d{1,10}", cod):
            cod = str(int(cod))  # identidade numérica na fonte
            fp = hashlib.sha256(json.dumps([normalizar(l.get(k)) for k in sorted(CAMPOS_SIGA) if k != "Código do Contrato"],
                                            ensure_ascii=False, separators=(",", ":")).encode("utf-8")).digest()
            if cod in vistos:
                if vistos[cod] != fp:
                    conflitos.add(cod)
                else:
                    counts["duplicatas_identicas"] += 1
                continue
            vistos[cod] = fp
        d = data_siga(l.get("Data Contratação"))
        if d is None:
            counts["data_invalida"] += 1
            continue
        if d.year != ano:
            counts["fora_ano"] += 1
            continue
        ug, obj = texto(l.get("Unidade")), normalizar(l.get("Objeto"))
        if unidade is not None and ug != unidade:
            counts["fora_unidade"] += 1
            continue
        if texto(l.get("regimejuridico")) != "Lei 14.133/2021" or texto(l.get("Tipo de Aquisição")) not in MODALIDADES:
            counts["regime_modalidade_nao_selecionados"] += 1
            continue
        if texto(l.get("EMERGENCIAL")).upper() != "N":
            pendencia("emergencia_ou_indefinida", cod)
            continue
        # Texto incompatível com hipótese de dispensa por valor é um veto conservador, não
        # classificação jurídica automática. O caso segue para revisão de enquadramento.
        if re.search(r"\b(?:credenciamento|inexigibilidade|emergencial|emergência|emergencia)\b", obj):
            pendencia("enquadramento_alternativo_ou_conflitante", cod)
            continue
        status = normalizar(l.get("Status Contratação"))
        if not status or status in {"cancelado", "cancelada", "rejeitado", "rejeitada"}:
            counts["status_excluido_ou_ausente"] += 1
            continue
        if status not in {"ativo", "encerrado", "concluído", "concluido", "vigente"}:
            pendencia("status_provisorio_ou_nao_reconhecido", cod)
            continue
        assinatura = data_siga(l.get("DATA_ASSINATURA")) or data_iso(l.get("DATA_ASSINATURA"))
        pncp = texto(l.get("URL PNCP"))
        pncp_ok = url_https(pncp) and urlsplit(pncp).hostname in {"pncp.gov.br", "www.pncp.gov.br"} and "/contratos/" in urlsplit(pncp).path
        if assinatura is not None and assinatura.year != ano:
            pendencia("assinatura_fora_do_exercicio", cod)
            continue
        if assinatura is None and not pncp_ok:
            pendencia("sem_assinatura_ou_link_pncp", cod)
            continue
        val = centavos_siga(l.get("Valor Total Contrato/Valor Estimado para Contratação (R$)"))
        proc = re.sub(r"[^a-z0-9]", "", normalizar(l.get("Processo")))
        idug, codug = texto(l.get("IDUG")), texto(l.get("CodUG"))
        idproc, idlic = texto(l.get("ID Processo")), texto(l.get("ID Licitação"))
        if not all(re.fullmatch(r"[0-9]{1,20}", z) and int(z)>0 for z in (idug, codug)):
            pendencia("ug_sem_codigos", cod)
            continue
        if not ug or not obj or not re.fullmatch(r"\d{1,10}", cod) or val is None or not 6 <= len(proc) <= 80:
            counts["campos_insuficientes"] += 1
            continue
        if not (re.fullmatch(r"[0-9]{1,20}",idproc) and int(idproc)>0): idproc = ""
        if not (re.fullmatch(r"[0-9]{1,20}",idlic) and int(idlic)>0): idlic = ""
        por_codigo[cod] = (ug, idug, codug, obj, d.isoformat(), val, status, proc, idproc, idlic)
    counts["codigos_conflitantes"] = len(conflitos)
    # Unidades e processos com chaves conflitantes são retidos, e a mesma licitação não
    # pode contar como duas compras apenas por ter processos textualmente distintos.
    ugs = collections.defaultdict(set)
    codugs = collections.defaultdict(set)
    idps = collections.defaultdict(set)
    procs = collections.defaultdict(set)
    lics = collections.defaultdict(set)
    for cod,(ug,idug,codug,obj,d,val,status,proc,idproc,idlic) in por_codigo.items():
        if cod in conflitos:continue
        ugs[idug].add(codug);codugs[codug].add(idug)
        if idproc:
            idps[(idug,codug,idproc)].add(proc)
            procs[(idug,codug,proc)].add(idproc)
        if idlic:lics[(idug,codug,idlic)].add(proc)
    g = {}
    for cod, (ug, idug, codug, obj, d, val, status, proc, idproc, idlic) in por_codigo.items():
        if cod in conflitos:
            continue
        if len(ugs[idug])>1 or len(codugs[codug])>1:
            pendencia("ug_codigos_conflitantes",cod);continue
        if ((idproc and len(idps[(idug,codug,idproc)])>1) or len(procs[(idug,codug,proc)])>1
              or (idlic and len(lics[(idug,codug,idlic)])>1)):
            pendencia("processo_ou_licitacao_conflitante",cod);continue
        counts["registros_observados"] += 1
        hash_obj = hashlib.sha256(obj.encode("utf-8")).hexdigest()
        k = (idug, codug, hash_obj)
        x = g.setdefault(k, {"unidade_textual": ug, "idug_siga":idug, "codug_siga":codug,"objeto_textual_sha256": hash_obj, "processos": {}})
        x["unidade_textual"] = min(x["unidade_textual"],ug)
        # O mesmo processo pode ter vários lotes/contratos ou duplicidade de valores.
        # Usamos o maior valor observado por processo, sem somar contratos do próprio processo.
        z = x["processos"].get(proc)
        if z is None or val > z[0] or (val == z[0] and (len(cod),cod) < (len(z[1]),z[1])):
            x["processos"][proc] = (val, cod)
    pistas = []
    for x in g.values():
        processos = list(x["processos"].values())
        if len(processos) < 2:
            counts["grupos_com_um_processo"] += 1
            continue
        counts["grupos_com_multiplos_processos"] += 1
        cenarios = []
        for inciso, lim in REFERENCIA_2026.items():
            abaixo = sorted((v, cod) for v,cod in processos if v < lim)
            total = sum(v for v,cod in abaixo)
            if len(abaixo) >= 2 and total >= lim:
                cenarios.append({"inciso_hipotetico":inciso,"referencia_centavos":lim,
                    "soma_maximos_por_processo_centavos":total,"processos_distintos":len(abaixo),
                    "codigos_truncados":len(abaixo)>MAX_IDS,
                    "codigos_siga":[cod for v,cod in sorted(abaixo, key=lambda t:(-t[0],len(t[1]),t[1]))[:MAX_IDS]]})
        if not cenarios:
            continue
        pistas.append({"unidade_textual":x["unidade_textual"],"idug_siga":x["idug_siga"],"codug_siga":x["codug_siga"],"objeto_textual_sha256":x["objeto_textual_sha256"],
                     "classe":"PISTA_DOCUMENTAL","processos_observados":len(processos),"cenarios":cenarios})
    pistas.sort(key=lambda x: (-max(c["soma_maximos_por_processo_centavos"] for c in x["cenarios"]), x["unidade_textual"], x["objeto_textual_sha256"]))
    return resumo_saida("triagem_siga") | {"ano": ano, "fonte": FONTE_SIGA, "fonte_referencia": FONTE_LIMITE_2026,
      "referencias_ordinarias_centavos": REFERENCIA_2026, "diagnostico": dict(counts), "grupos_observados": len(g),
      "pistas_total": len(pistas), "pistas": pistas[:max_grupos], "cobertura_confirmada": False,
      "pendencias_qualidade_documental": [{"motivo":k,"quantidade":counts[k],"codigos_amostra":v} for k,v in sorted(pendencias.items())],
      "limitacoes": ["IDUG/CodUG são códigos informados pelo SIGA, não prova da UG jurídica; objeto textual igual não prova mesma natureza jurídica.",
       "Modalidade SIGA não confirma art. 75, I/II nem exceções. Valores contratuais/estimados não são despesa anual.",
       "Dois ou mais processos com valores individuais abaixo da referência; usa-se o maior valor por processo, sem somar lotes. Uma captura não garante completude e não comprova despesa anual."]}

def ler_zip(p):
    tamanho = p.stat().st_size if isinstance(p, Path) else len(p.getbuffer())
    if tamanho > MAX_ENTRADA:
        raise ValueError("Arquivo acima do limite seguro")
    with zipfile.ZipFile(p) as z:
        membros = [i for i in z.infolist() if i.filename.rsplit("/", 1)[-1].upper() == "CONTRATOS.CSV"]
        if len(membros) != 1 or membros[0].file_size > MAX_CSV_INFLADO:
            raise ValueError("CSV SIGA inexistente, ambíguo ou acima do limite")
        with z.open(membros[0]) as f, io.TextIOWrapper(f, encoding="latin-1", newline="") as t:
            r = csv.DictReader(t, delimiter=";")
            if not r.fieldnames or not CAMPOS_SIGA <= set(r.fieldnames) or len(set(r.fieldnames)) != len(r.fieldnames):
                raise ValueError("Esquema SIGA não reconhecido")
            yield from r

def principal(argv=None):
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument("--sombra", action="store_true", required=True)
    h = p.add_mutually_exclusive_group(required=True)
    h.add_argument("--siga-zip", type=Path)
    h.add_argument("--verificado", type=Path)
    p.add_argument("--ano", type=int, default=2026)
    p.add_argument("--unidade-exata")
    p.add_argument("--max-grupos", type=int, default=MAX_GRUPOS)
    a = p.parse_args(argv)
    try:
        if a.siga_zip:
            out = triagem_siga(ler_zip(a.siga_zip), a.ano, a.unidade_exata, a.max_grupos)
            with a.siga_zip.open("rb") as f:
                sha = hashlib.sha256()
                for b in iter(lambda:f.read(1048576), b""): sha.update(b)
            out["arquivo_sha256"] = sha.hexdigest()
        else:
            if a.verificado.stat().st_size > MAX_ENTRADA:
                raise ValueError("Arquivo acima do limite seguro")
            out = avaliar_verificado(json.loads(a.verificado.read_text(encoding="utf-8")))
        print(json.dumps(out,ensure_ascii=False,indent=2))
        return 0
    except (ValueError,OSError,zipfile.BadZipFile,csv.Error) as e:
        print("Entrada não avaliável: " + str(e),file=sys.stderr)
        return 2

if __name__ == "__main__":
    sys.exit(principal())
