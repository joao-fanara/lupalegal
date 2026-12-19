"""Coletor da Alerj (Lotus Domino, scpro da legislatura 2023-2027). Entra no radar como a Casa 3300000.

A lista pública só mostra os 15 itens mais recentes e o servidor derruba `Start=`/`Count=`; o que funciona
é a busca de texto por POST. Por isso: (1) buscas por grupos de termos de CT&I trazem as proposições
candidatas, (2) a tramitação completa vem de uma busca por código, só dos que a classificação mantém.
Fonte e verificação: docs/radar-adaptadores-camaras.md.
"""
from __future__ import annotations  # servidor com Python 3.9

import html
import re
import ssl
import time
import unicodedata
import urllib.parse
import urllib.request

BASE = "https://alerjln1.alerj.rj.gov.br/scpro2327.nsf"
BUSCA = BASE + "/be84760b299af31483256cfa0060ebbb?CreateDocument"
DEPUTADOS = "https://www.alerj.rj.gov.br/Deputados/QuemSao"
CODIGO_IBGE = "3300000"
CABECALHOS = {"User-Agent": "Mozilla/5.0", "Accept-Language": "pt-BR"}
CTX = ssl.create_default_context()
CTX.check_hostname = False  # a cadeia de certificados do host não valida; só leitura de páginas públicas
CTX.verify_mode = ssl.CERT_NONE

# Grupos de termos (a busca de texto devolve proposições e eventos que contêm algum deles).
GRUPOS = [
    ['"inteligência artificial"', '"data center"', '"centro de dados"', '"computação em nuvem"', 'blockchain', 'cibersegurança'],
    ['conectividade', '"fibra óptica"', '"banda larga"', 'telecomunicações', '"governo digital"', '"transformação digital"', '"dados abertos"'],
    ['"pesquisa científica"', 'laboratório', 'FAPERJ', 'UERJ', 'UENF', '"ciência e tecnologia"', 'robótica', 'astronomia'],
    ['inovação', 'startups', 'incubadoras', '"parque tecnológico"', '"polo tecnológico"', '"base tecnológica"', '"propriedade intelectual"'],
    ['biotecnologia', '"energia solar"', 'hidrogênio', '"cidades inteligentes"', '"saúde digital"', 'telemedicina', '"inclusão digital"', 'drones'],
]


def decodificar(b: bytes) -> str:
    try:
        return b.decode("utf-8")
    except UnicodeDecodeError:
        return b.decode("cp1252", "replace")


def _limpa(x: str) -> str:
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", "", x))).strip()


def _sem_acento(s: str) -> str:
    return unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode().lower().strip()


def buscar(consulta: str) -> str:
    dados = urllib.parse.urlencode({
        "Busca": consulta, "%%Surrogate_ConectorParlamentar": "1", "ConectorParlamentar": "Or", "ParlamentarBusca": "",
        "%%Surrogate_ConectorProposicao": "1", "ConectorProposicao": "OR", "ProposicaoBusca": "",
        "%%Surrogate_MaxResults": "1", "MaxResults": "0"}).encode()
    for i in range(3):
        try:
            req = urllib.request.Request(BUSCA, data=dados, headers=CABECALHOS)
            return decodificar(urllib.request.urlopen(req, timeout=180, context=CTX).read())
        except Exception:
            if i == 2:
                raise
            time.sleep(10 * (i + 1))
    return ""


def linhas(pagina: str):
    for tr in re.findall(r'<tr valign="top">(.*?)</tr>', pagina, re.S):
        a = re.search(r'<a href="([^"]+)">(.*?)</a>', tr, re.S)
        if a:
            yield html.unescape(a.group(1)), _limpa(a.group(2)), [_limpa(t) for t in re.findall(r"<td[^>]*>(.*?)</td>", tr, re.S)][-4:]


def _ordem(d: str) -> str:
    return d[6:] + d[3:5] + d[:2]


def proposicoes(pagina: str) -> dict:
    """Código -> dados da proposição e eventos da página de resultados (só PL e PLC)."""
    achados: dict = {}
    for url, txt, td in linhas(pagina):
        cods = re.findall(r"\b(\d{4}0[23]\d{5})\b", txt)
        if not cods or len(td) < 3:
            continue
        c = cods[-1]
        p = achados.setdefault(c, {"codigo": c, "eventos": []})
        if txt.endswith("=> " + c) and not re.match(r"(Distribui|Redistribui|Vota|Discuss|Ofício|Arquivo|Resultado|Redação|Requerimento|Parecer|Retirada)", txt):
            p.update(ementa=txt[:-len(c) - 3].strip(), publicacao=td[0], autores=td[1], comissoes=td[2])
        else:
            p["eventos"].append((td[0], txt))
    return {c: p for c, p in achados.items() if "ementa" in p and re.fullmatch(r"\d\d/\d\d/\d{4}", p["publicacao"])}


def resumo(p: dict) -> dict:
    ev = sorted((e for e in p["eventos"] if re.fullmatch(r"\d\d/\d\d/\d{4}", e[0])), key=lambda e: _ordem(e[0]))
    lei = next((m.group(1) for d, t in ev for m in [re.search(r"Resultado Final => \S+ => (.*)", t)] if m), None)
    sancao = any("Comunicar Sanção" in t for d, t in ev)
    veto = any(re.search(r"\bveto", t, re.I) for d, t in ev)
    arquivado = any(t.startswith("Arquivo") for d, t in ev)
    aprovado = bool(lei) or sancao or any("Vai a Autógrafo" in t or "Vai à Redação do Vencido" in t for d, t in ev)
    ccj = any("Constituição e Justiça" in t and "Parecer: " in t and not t.rstrip().endswith("Parecer:") for d, t in ev)
    na_ccj = bool(re.search(r"Constituição e Justiça", p.get("comissoes", ""))) and not ccj
    dist = [t for d, t in ev if t.startswith(("Distribui", "Redistribui"))]
    local = re.search(r"=> (Comissão[^=]*?|Plenário) =>", dist[-1]) if dist else None
    if lei:
        status = lei
    elif veto:
        status = "Vetado"
    elif arquivado:
        status = "Arquivado"
    elif sancao:
        status = "Sancionado"
    elif aprovado:
        status = "Aprovado em plenário"
    else:
        status = "Em tramitação" + (f": {local.group(1)}" if local else "")
    return {"status": status, "encerrada": arquivado or bool(lei) or veto, "aprovado": aprovado, "ccj": ccj, "na_ccj": na_ccj,
            "local": local.group(1) if local else "", "ultima": ev[-1][0] if ev else None}


def partidos_deputados() -> dict:
    """Nome sem acento e caixa -> partido atual, dos cartões da página 'Quem são' (só deputados em exercício)."""
    bruto = decodificar(urllib.request.urlopen(urllib.request.Request(DEPUTADOS, headers=CABECALHOS), timeout=60, context=CTX).read())
    return {_sem_acento(_limpa(nome)): _limpa(partido).upper()
            for partido, nome in re.findall(r'<div class="partido">(.*?)</div>\s*<div class="nome">(.*?)</div>', bruto, re.S)}


def _iso(d: str) -> str:
    return f"{d[6:]}-{d[3:5]}-{d[:2]}"


def coletar_alerj(m: dict, desde: str) -> list[dict]:
    from doerj_radar import montar_linha  # import tardio: doerj_radar importa este módulo pela tabela de adaptadores
    candidatos: dict = {}
    for i, grupo in enumerate(GRUPOS):
        if i:
            time.sleep(1)
        for c, p in proposicoes(buscar(" OR ".join(grupo))).items():
            if _iso(p["publicacao"]) >= desde:
                candidatos[c] = p
    partidos = {}
    try:
        partidos = partidos_deputados()
    except Exception:
        pass  # sem partido a coleta segue
    # Mantidos pela classificação; só eles têm a tramitação completa buscada.
    from doerj_radar_classe import avaliar
    mantidos = [c for c, p in candidatos.items() if avaliar(CODIGO_IBGE, int(c), p["ementa"])["nivel"] != "fora"]
    completos: dict = {}
    for i in range(0, len(mantidos), 40):
        time.sleep(1)
        completos.update(proposicoes(buscar(" OR ".join(mantidos[i:i + 40]))))
    saida = []
    for c in mantidos:
        p = completos.get(c, candidatos[c])
        r = resumo(p)
        autores = []
        for nome in (a.strip() for a in re.split(r",| e ", p["autores"]) if a.strip()):
            deputado = _sem_acento(nome) in partidos
            autores.append({"nome": nome, "tipo_autor": "Parlamentar" if deputado else "Outro",
                            "partido": partidos.get(_sem_acento(nome))})
        tipo = "Projeto de Lei Complementar" if c[4:6] == "02" else "Projeto de Lei"
        linha = montar_linha(
            m, id=int(c), tipo=tipo, numero=int(c[6:]), ano=int(c[:4]), data=_iso(p["publicacao"]), ementa=p["ementa"],
            autores=autores, url_materia=f"{BASE}/Internet/{'LeiCompInt' if c[4:6] == '02' else 'LeiInt'}?OpenForm",
            status_texto=r["status"], em_tramitacao=not r["encerrada"], passou_ccj=r["ccj"], na_ccj=r["na_ccj"],
            ultimo_local=r["local"], ultima_tramitacao=_iso(r["ultima"]) if r["ultima"] else None,
            estagio_forcado="aprovado" if r["aprovado"] else None)
        if linha:
            saida.append(linha)
    return saida
