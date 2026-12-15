#!/usr/bin/env python3
"""Incentivos da CODIN: baixa e grava a planilha de deliberações da CPPDE.

    python tools/codin_cppde.py --baixar dados/cppde.xlsx
    python tools/codin_cppde.py --carregar dados/cppde.xlsx
    python tools/codin_cppde.py --autoteste

A planilha pública fica em https://www.codin.rj.gov.br/cppde e reúne as deliberações da Comissão Permanente
de Políticas para o Desenvolvimento Econômico (CPPDE), por lei/decreto. Ela NÃO traz CNPJ: a ligação com a
empresa é feita, nesta ordem, pelo processo SEI igual ao de um benefício da SEFAZ-RJ, pelo nome empresarial
idêntico ao da SEFAZ-RJ (quando leva a uma única raiz) e, por fim, pelo nome normalizado já confirmado em
`empresa_cnpj_razao`. Quando não há ligação unívoca, a linha é gravada com raiz nula e não aparece em ficha.

A carga é uma fotografia da planilha: linhas que somem ficam com `presente = 0`, sem apagar o histórico.
Valores como "CRÉDITO ICMS, EM TESE, NULA", "DESISTÊNCIA" ou "NÃO INFORMADO" são texto, não número, e por isso
têm a coluna numérica nula e o original preservado em `*_texto`.
"""
from __future__ import annotations

import argparse
import hashlib
import html
import json
import re
import sys
import unicodedata
import urllib.error
import urllib.request
from datetime import date, datetime
from decimal import Decimal, InvalidOperation
from pathlib import Path
from typing import Any

sys.path.insert(0, str(Path(__file__).resolve().parent))
from receita_razao import chave as chave_empresa  # noqa: E402

URL_PAGINA = "https://www.codin.rj.gov.br/cppde"
USER_AGENT = "Mozilla/5.0 (compatible; LupaLegal/1.0; dados abertos CODIN)"
NORMA_POR_PLANILHA = {
    "lei9025": "Lei nº 9.025/2020",
    "lei6979": "Lei nº 6.979/2015",
    "lei8960": "Lei nº 8.960/2020",
    "lei4178": "Lei nº 4.178/2003",
    "decreto36450": "Decreto nº 36.450/2004",
}


def texto(valor: Any) -> str:
    if valor is None:
        return ""
    return " ".join(str(valor).split())


def sem_acento(valor: str) -> str:
    return unicodedata.normalize("NFD", valor).encode("ascii", "ignore").decode("ascii")


def chave_cabecalho(valor: Any) -> str:
    return re.sub(r"[^a-z0-9]", "", sem_acento(texto(valor).lower()))


def norma_da_planilha(planilha: str, beneficio: Any) -> str:
    """Rótulo da norma: o nome da aba, quando ela própria é a lei/decreto, senão o valor da coluna Benefício."""
    chave = chave_cabecalho(planilha)
    if chave in NORMA_POR_PLANILHA:
        return NORMA_POR_PLANILHA[chave]
    bruto = texto(beneficio)
    return bruto or texto(planilha)


def numero(valor: Any) -> Decimal | None:
    """Número da planilha, só quando o texto é claramente um número; o resto fica como texto."""
    if valor is None or isinstance(valor, bool):
        return None
    if isinstance(valor, (int, float, Decimal)):
        try:
            return Decimal(str(valor))
        except InvalidOperation:
            return None
    s = texto(valor).upper().replace("R$", "").replace("RS", "").replace(" ", "")
    if not s or not re.fullmatch(r"[+-]?[\d.,]+", s):
        return None
    if "," in s and "." in s:
        s = s.replace(".", "").replace(",", ".")
    elif "," in s:
        s = s.replace(",", ".")
    elif s.count(".") > 1:
        s = s.replace(".", "")
    elif "." in s:
        antes, depois = s.split(".", 1)
        if len(antes) <= 3 and len(depois) == 3 and antes.isdigit() and depois.isdigit():
            s = antes + depois
    try:
        return Decimal(s)
    except InvalidOperation:
        return None


def inteiro(valor: Any) -> int | None:
    n = numero(valor)
    if n is None:
        return None
    try:
        return int(n)
    except (ValueError, OverflowError):
        return None


def _como_data(valor: Any) -> str | None:
    if isinstance(valor, datetime):
        return valor.date().isoformat()
    if isinstance(valor, date):
        return valor.isoformat()
    return None


def datas_br(valor: Any) -> list[str]:
    """Todas as datas dd/mm/aaaa de uma célula, em ordem; aceita data do Excel e texto com várias datas."""
    if isinstance(valor, (datetime, date)):
        d = _como_data(valor)
        return [d] if d else []
    s = texto(valor)
    achadas = []
    for dia, mes, ano in re.findall(r"(\d{1,2})/(\d{1,2})/(\d{4})", s):
        try:
            achadas.append(date(int(ano), int(mes), int(dia)).isoformat())
        except ValueError:
            continue
    return sorted(set(achadas))


def texto_data(valor: Any) -> str:
    """Data do Excel em dd/mm/aaaa; texto livre (inclusive várias datas) fica como veio."""
    if isinstance(valor, (datetime, date)):
        d = _como_data(valor)
        if d:
            ano, mes, dia = d.split("-")
            return f"{dia}/{mes}/{ano}"
    return texto(valor)


def _cabecalhos(cabecalho: tuple) -> dict[str, int]:
    """Mapeia nomes canônicos para o índice da coluna, sem depender de acento nem de maiúsculas."""
    mapa: dict[str, int] = {}
    for i, valor in enumerate(cabecalho):
        h = chave_cabecalho(valor)
        if not h:
            continue
        if h.startswith("processo"):
            mapa.setdefault("processo", i)
        elif "classificacao" in h:
            mapa.setdefault("classificacao", i)
        elif "empresa" in h:
            mapa.setdefault("empresa", i)
        elif "municipio" in h:
            mapa.setdefault("municipio", i)
        elif "cnae" in h:
            mapa.setdefault("cnae", i)
        elif h == "beneficio" or h.startswith("beneficio"):
            mapa.setdefault("beneficio", i)
        elif "protocolo" in h:
            mapa.setdefault("protocolo", i)
        elif "renuncia" in h:
            mapa.setdefault("renuncia", i)
        elif "investimento" in h:
            mapa.setdefault("investimento", i)
        elif "empregos" in h:
            mapa.setdefault("empregos", i)
        elif "clientes" in h:
            mapa.setdefault("clientes", i)
        elif "armazenagem" in h:
            mapa.setdefault("area", i)
        elif "publicacao" in h:
            mapa.setdefault("publicacao", i)
        elif "resultado" in h:
            mapa.setdefault("resultado", i)
    # A primeira aba (Lei 9.025) deixa o cabeçalho da empresa em branco; a coluna B é sempre o nome.
    mapa.setdefault("empresa", 1)
    return mapa


def _chave_linha(planilha: str, valores: tuple) -> str:
    def cel(v: Any) -> str:
        if isinstance(v, (datetime, date)):
            return v.isoformat()
        return texto(v)
    base = [planilha, *[cel(v) for v in valores]]
    return hashlib.sha1(json.dumps(base, ensure_ascii=False).encode("utf-8")).hexdigest()


def ler_planilha(caminho: str | Path) -> tuple[list[dict], int]:
    """Lê o XLSX da CPPDE e devolve (linhas normalizadas, linhas ignoradas)."""
    from openpyxl import load_workbook

    wb = load_workbook(caminho, read_only=True, data_only=True)
    saida: list[dict] = []
    ignoradas = 0
    for ws in wb.worksheets:
        it = ws.iter_rows(values_only=True)
        try:
            cabecalho = next(it)
        except StopIteration:
            continue
        mapa = _cabecalhos(cabecalho)
        for numero_linha, row in enumerate(it, start=2):
            if not row or all(v is None for v in row):
                continue
            def campo(nome: str) -> Any:
                i = mapa.get(nome)
                return row[i] if i is not None and i < len(row) else None
            empresa = texto(campo("empresa"))
            if not empresa:
                ignoradas += 1
                continue
            beneficio = campo("beneficio")
            protocolo = campo("protocolo")
            publicacao = campo("publicacao")
            d_prot = datas_br(protocolo)
            d_pub = datas_br(publicacao)
            saida.append({
                "chave": _chave_linha(ws.title, row),
                "planilha": texto(ws.title),
                "linha": numero_linha,
                "processo": texto(campo("processo")),
                "empresa": empresa,
                "empresa_chave": chave_empresa(empresa),
                "municipio": texto(campo("municipio")) or None,
                "cnae": texto(campo("cnae")) or None,
                "norma": norma_da_planilha(ws.title, beneficio),
                "classificacao": texto(campo("classificacao")) or None,
                "data_protocolo": d_prot[0] if d_prot else None,
                "data_protocolo_texto": texto_data(protocolo) or None,
                "renuncia": numero(campo("renuncia")),
                "renuncia_texto": texto(campo("renuncia")) or None,
                "investimento": numero(campo("investimento")),
                "investimento_texto": texto(campo("investimento")) or None,
                "empregos": inteiro(campo("empregos")),
                "empregos_texto": texto(campo("empregos")) or None,
                "clientes": inteiro(campo("clientes")),
                "clientes_texto": texto(campo("clientes")) or None,
                "area_armazenagem": numero(campo("area")),
                "area_armazenagem_texto": texto(campo("area")) or None,
                "publicacao_texto": texto_data(publicacao) or None,
                "publicacao_mais_recente": d_pub[-1] if d_pub else None,
                "resultado": texto(campo("resultado")),
            })
    wb.close()
    return saida, ignoradas


def _processo_chave(valor: str) -> str:
    return re.sub(r"[^A-Z0-9]", "", texto(valor).upper())


SQL = (
    "INSERT INTO beneficio_cppde (chave,planilha,linha,processo,empresa,empresa_chave,cnpj,raiz,cnpj_origem,"
    "municipio,cnae,norma,classificacao,data_protocolo,data_protocolo_texto,renuncia,renuncia_texto,"
    "investimento,investimento_texto,empregos,empregos_texto,clientes,clientes_texto,area_armazenagem,"
    "area_armazenagem_texto,publicacao_texto,publicacao_mais_recente,resultado,presente,coletado_em,atualizado_em) "
    "VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,1,%s,%s) "
    "ON DUPLICATE KEY UPDATE planilha=VALUES(planilha),linha=VALUES(linha),processo=VALUES(processo),"
    "empresa=VALUES(empresa),empresa_chave=VALUES(empresa_chave),cnpj=VALUES(cnpj),raiz=VALUES(raiz),"
    "cnpj_origem=VALUES(cnpj_origem),municipio=VALUES(municipio),cnae=VALUES(cnae),norma=VALUES(norma),"
    "classificacao=VALUES(classificacao),data_protocolo=VALUES(data_protocolo),"
    "data_protocolo_texto=VALUES(data_protocolo_texto),renuncia=VALUES(renuncia),"
    "renuncia_texto=VALUES(renuncia_texto),investimento=VALUES(investimento),"
    "investimento_texto=VALUES(investimento_texto),empregos=VALUES(empregos),"
    "empregos_texto=VALUES(empregos_texto),clientes=VALUES(clientes),clientes_texto=VALUES(clientes_texto),"
    "area_armazenagem=VALUES(area_armazenagem),area_armazenagem_texto=VALUES(area_armazenagem_texto),"
    "publicacao_texto=VALUES(publicacao_texto),publicacao_mais_recente=VALUES(publicacao_mais_recente),"
    "resultado=VALUES(resultado),presente=1,coletado_em=VALUES(coletado_em),atualizado_em=VALUES(atualizado_em)"
)


def _links_planilha(pagina: str) -> list[str]:
    links = []
    for m in re.finditer(r'href="([^"]+)"', pagina, re.I):
        url = html.unescape(m.group(1))
        if ".xlsx" in url.lower() and "codin" in url.lower():
            links.append(url)
    # mantém a ordem, sem repetir; primeiro os que dizem "Resultados"
    vistos, saida = set(), []
    for u in sorted(links, key=lambda x: (0 if "resultados" in x.lower() else 1)):
        if u not in vistos:
            vistos.add(u)
            saida.append(u)
    return saida


def baixar(destino: str) -> Path:
    req = urllib.request.Request(URL_PAGINA, headers={"User-Agent": USER_AGENT})
    with urllib.request.urlopen(req, timeout=90) as r:
        pagina = r.read().decode("utf-8", errors="replace")
    links = _links_planilha(pagina)
    if not links:
        raise RuntimeError(f"Não achei link de XLSX em {URL_PAGINA}")
    req = urllib.request.Request(links[0], headers={"User-Agent": USER_AGENT})
    with urllib.request.urlopen(req, timeout=120) as r:
        conteudo = r.read()
    if not conteudo.startswith(b"PK"):
        raise RuntimeError("O arquivo baixado da CODIN não é um XLSX (assinatura ZIP ausente).")
    p = Path(destino)
    if p.parent and not p.parent.exists():
        p.parent.mkdir(parents=True, exist_ok=True)
    p.write_bytes(conteudo)
    print(f"planilha baixada de {links[0]} para {p}")
    return p


def _mapas_de_ligacao(conexao) -> tuple[dict[str, tuple[set[str], set[str]]], dict[str, tuple[set[str], set[str]]], dict[str, str]]:
    """Mapas processo/nome -> (raízes, CNPJs) da base da SEFAZ, e nome -> CNPJ já confirmado da Receita."""
    proc: dict[str, tuple[set[str], set[str]]] = {}
    nome: dict[str, tuple[set[str], set[str]]] = {}
    with conexao.cursor() as cur:
        cur.execute("SELECT cnpj, raiz, nome_chave, processo FROM beneficio_fiscal WHERE presente=1")
        for cnpj, raiz, nome_chave, processo in cur.fetchall():
            cnpj, raiz = texto(cnpj), texto(raiz)
            p = _processo_chave(processo)
            if p:
                r, cs = proc.setdefault(p, (set(), set()))
                r.add(raiz); cs.add(cnpj)
            if nome_chave:
                r, cs = nome.setdefault(nome_chave, (set(), set()))
                r.add(raiz); cs.add(cnpj)
        receita: dict[str, str] = {}
        try:
            cur.execute("SELECT nome_normalizado, cnpj, origem FROM empresa_cnpj_razao WHERE cnpj IS NOT NULL")
            for nome_norm, cnpj, origem in cur.fetchall():
                if texto(origem) == "aproximada":
                    continue
                cnpj = re.sub(r"\D", "", texto(cnpj))
                if len(cnpj) == 14:
                    receita[texto(nome_norm)] = cnpj
        except Exception:
            # A tabela da Receita pode não existir numa instalação mínima; a ligação pela SEFAZ já basta.
            pass
    return proc, nome, receita


def ligar_linhas(conexao, linhas: list[dict]) -> list[dict]:
    """Preenche cnpj/raiz/cnpj_origem sem inventar ligação quando a chave é ambígua."""
    proc, nome, receita = _mapas_de_ligacao(conexao)
    for linha in linhas:
        linha.update({"cnpj": None, "raiz": None, "cnpj_origem": None})
        p = _processo_chave(linha.get("processo") or "")
        if p in proc:
            raizes, cnpjs = proc[p]
            if len(raizes) == 1:
                linha["raiz"] = next(iter(raizes))
                linha["cnpj"] = next(iter(cnpjs)) if len(cnpjs) == 1 else None
                linha["cnpj_origem"] = "processo"
                continue
        casa = nome.get(linha.get("empresa_chave") or "")
        if casa:
            raizes, cnpjs = casa
            if len(raizes) == 1:
                linha["raiz"] = next(iter(raizes))
                linha["cnpj"] = next(iter(cnpjs)) if len(cnpjs) == 1 else None
                linha["cnpj_origem"] = "nome_sefaz"
                continue
        cnpj = receita.get(linha.get("empresa_chave") or "")
        if cnpj:
            linha["cnpj"] = cnpj
            linha["raiz"] = cnpj[:8]
            linha["cnpj_origem"] = "nome_receita"
    return linhas


def carregar(conexao, linhas: list[dict], coletado_em: str) -> dict[str, int]:
    """Grava as linhas já ligadas e marca como históricas as que não vieram nesta planilha."""
    contagem = {"processo": 0, "nome_sefaz": 0, "nome_receita": 0, "sem_ligacao": 0}
    for r in linhas:
        origem = r.get("cnpj_origem")
        contagem[origem if origem in contagem else "sem_ligacao"] += 1
    try:
        with conexao.cursor() as cur:
            cur.execute("UPDATE beneficio_cppde SET presente=0")
            for r in linhas:
                cur.execute(
                    SQL,
                    (
                        r["chave"], r["planilha"], r["linha"], r["processo"], r["empresa"], r["empresa_chave"],
                        r.get("cnpj"), r.get("raiz"), r.get("cnpj_origem"), r["municipio"], r["cnae"], r["norma"],
                        r["classificacao"], r["data_protocolo"], r["data_protocolo_texto"], r["renuncia"],
                        r["renuncia_texto"], r["investimento"], r["investimento_texto"], r["empregos"],
                        r["empregos_texto"], r["clientes"], r["clientes_texto"], r["area_armazenagem"],
                        r["area_armazenagem_texto"], r["publicacao_texto"], r["publicacao_mais_recente"],
                        r["resultado"], coletado_em, coletado_em,
                    ),
                )
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return contagem


def autoteste() -> int:
    from openpyxl import Workbook
    import tempfile

    wb = Workbook()
    ws = wb.active
    ws.title = "Lei 9.025"
    ws.append(["Processo SEI", None, "Município", "CNAE", "Benefício", "Classificação da Empresa",
               "Data do Protocolo da Carta Consulta", "Renúncia Hipotética 5 anos", "Investimento",
               "Empregos Incrementais", "Clientes Tri - 90", "Área de Armazenagem",
               "Data Publicação da CPPDE", "Resultado Deliberação CPDDE"])
    ws.append(["SEI-1/0001/2026", "EMPRESA FICTÍCIA ALFA LTDA", "NITERÓI", "46.91-5/00", 9025,
               "Inciso I", "09/02/2021", 33349914.44, 29000000, 251, 10, 5764.5,
               "14/07/2025 e 20/08/2025", "Deferido"])
    ws2 = wb.create_sheet("Outras Legislações")
    ws2.append(["Processo SEI", "Empresa Solicitante", "Município", "CNAE", "Benefício",
                "Data do Protocolo da Carta Consulta", "Renúncia Hipotética 5 anos", "Investimento",
                "Empregos Incrementais", "Data Publicação da CPPDE", "Resultado Deliberação CPDDE"])
    ws2.append(["SEI-2/0002/2026", "EMPRESA FICTÍCIA BETA LTDA", "RIO DE JANEIRO", "45.30-7/03",
                "Decreto nº 35.418/2004", "09/09/2024", "CRÉDITO ICMS, EM TESE, NULA", "NÃO INFORMADO",
                "NÃO INFORMADO", "14/07/2025", "Indeferido"])
    with tempfile.TemporaryDirectory() as d:
        caminho = Path(d) / "cppde.xlsx"
        wb.save(caminho)
        linhas, ignoradas = ler_planilha(caminho)
    assert len(linhas) == 2 and ignoradas == 0
    a, b = linhas
    assert a["empresa"] == "EMPRESA FICTÍCIA ALFA LTDA" and a["norma"] == "Lei nº 9.025/2020"
    assert a["renuncia"] == Decimal("33349914.44") and a["empregos"] == 251
    assert a["publicacao_mais_recente"] == "2025-08-20" and a["resultado"] == "Deferido"
    assert b["norma"] == "Decreto nº 35.418/2004" and b["renuncia"] is None
    assert b["renuncia_texto"] == "CRÉDITO ICMS, EM TESE, NULA"
    assert numero("RS1.136.630,20") == Decimal("1136630.20")
    assert numero("803/861") is None and numero("30") == Decimal("30")
    print("autoteste CODIN/CPPDE: ok")
    return 0


def _quando(valor: str | None) -> str:
    if not valor:
        return datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    for fmt in ("%Y-%m-%d %H:%M:%S", "%Y-%m-%d"):
        try:
            return datetime.strptime(valor, fmt).strftime("%Y-%m-%d %H:%M:%S")
        except ValueError:
            continue
    raise SystemExit("--coletado-em deve ser AAAA-MM-DD ou 'AAAA-MM-DD HH:MM:SS'.")


def main(argv: list[str] | None = None) -> int:
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    modo = p.add_mutually_exclusive_group()
    modo.add_argument("--baixar", metavar="ARQUIVO", help="baixa o XLSX publicado em codin.rj.gov.br/cppde")
    modo.add_argument("--carregar", metavar="ARQUIVO", help="lê o XLSX e grava/liga nas tabelas do painel")
    modo.add_argument("--autoteste", action="store_true", help="testa o parser com uma planilha fictícia")
    p.add_argument("--coletado-em", metavar="DATA", help="data/hora da consulta (padrão: agora)")
    a = p.parse_args(argv)
    if a.autoteste:
        return autoteste()
    if a.baixar:
        baixar(a.baixar)
        return 0
    if a.carregar:
        linhas, ignoradas = ler_planilha(a.carregar)
        from doerj_prazos import ligar
        conexao = ligar()
        try:
            ligar_linhas(conexao, linhas)
            contagem = carregar(conexao, linhas, _quando(a.coletado_em))
        finally:
            conexao.close()
        print(f"{len(linhas)} linhas gravadas; {ignoradas} linhas ignoradas (sem empresa)")
        print("ligações:", contagem)
        return 0
    p.print_help()
    return 2


if __name__ == "__main__":
    raise SystemExit(main())
