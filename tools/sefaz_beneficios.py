#!/usr/bin/env python3
"""Benefícios fiscais de ICMS do Rio de Janeiro: baixa e grava a consulta pública da SEFAZ-RJ.

    python tools/sefaz_beneficios.py --baixar dados/sefaz-beneficios.json
    python tools/sefaz_beneficios.py --carregar dados/sefaz-beneficios.json
    python tools/sefaz_beneficios.py --autoteste

A fonte é a Consulta Pública das Empresas que Usufruem Benefícios Fiscais Tributários de ICMS, de caráter
não geral, da SEFAZ-RJ (BEFIS), que a Resolução SEFAZ 675/2024 e a Lei Estadual 8.445/2019 tornam pública.
O sítio é protegido por um desafio de navegador; o serviço JSON usado pela própria página é
https://befis-externo-service.fazenda.rj.gov.br/befis-externo-service. Se o seu IP receber o desafio,
abra a consulta pública no navegador, baixe o JSON pela rede do navegador ou use `--navegador` (requer
Playwright instalado, que não é dependência obrigatória do projeto).

A carga é uma fotografia: cada linha da fonte é identificada por um hash do conteúdo; o que existe na
consulta nova fica com `presente = 1` e o que deixou de existir fica com `presente = 0`, sem ser apagado.
Nenhum CPF entra aqui: a fonte é de pessoa jurídica, por CNPJ de estabelecimento.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import re
import sys
import urllib.error
import urllib.request
from datetime import date, datetime
from pathlib import Path
from typing import Any, Iterable

sys.path.insert(0, str(Path(__file__).resolve().parent))
from receita_razao import chave as chave_empresa  # noqa: E402

URL_SERVICO = "https://befis-externo-service.fazenda.rj.gov.br/befis-externo-service"
URL_PAGINA = "https://befis-externo.fazenda.rj.gov.br/befis-externo/#/consulta-publica"
CAMINHO_PAGINA = "api/consulta-publica/listarBeneficioEmpresaConsultaPublica"
TAMANHO_PAGINA = 500
USER_AGENT = "Mozilla/5.0 (compatible; LupaLegal/1.0; consulta publica SEFAZ-RJ)"
USER_AGENT_NAVEGADOR = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"


def texto(valor: Any) -> str:
    """Texto de uma célula/JSON, com espaços repetidos colapsados; nunca devolve None."""
    if valor is None:
        return ""
    return " ".join(str(valor).split())


def data_iso(valor: Any) -> str | None:
    """AAAA-MM-DD da fonte, ou None. Aceita data ISO e o começo de um timestamp ISO."""
    s = texto(valor)
    if not s:
        return None
    m = re.match(r"^(\d{4}-\d{2}-\d{2})", s)
    if not m:
        return None
    try:
        return date.fromisoformat(m.group(1)).isoformat()
    except ValueError:
        return None


def chave_registro(registro: dict) -> str:
    """Identidade estável do conteúdo que importa para a ficha (não do título nem da formatação)."""
    base = {
        "cnpj": registro.get("cnpj"),
        "processo": registro.get("processo"),
        "legislacao": registro.get("legislacao"),
        "tipos": registro.get("desoneracoes"),
        "inicio": registro.get("inicio"),
        "fim": registro.get("fim"),
        "status": registro.get("status"),
        "inscricao_estadual": registro.get("inscricao_estadual"),
    }
    return hashlib.sha1(json.dumps(base, ensure_ascii=False, sort_keys=True, separators=(",", ":")).encode("utf-8")).hexdigest()


def _legislacoes(rec: dict) -> list[dict]:
    saida = []
    for item in rec.get("legislacoes") or []:
        if not isinstance(item, dict):
            continue
        # A API escreve "lesgilacao" em alguns registros.
        lei = texto(item.get("legislacao") or item.get("lesgilacao") or "")
        titulo = texto(item.get("titulo") or "")
        if lei or titulo:
            saida.append({"legislacao": lei, "titulo": titulo})
    return saida


def _desoneracoes(rec: dict) -> list[dict]:
    saida = []
    for item in rec.get("tiposDesoneracoes") or []:
        if not isinstance(item, dict):
            continue
        beneficio = item.get("tipoBeneficio") or {}
        if isinstance(beneficio, dict):
            tipo = texto(beneficio.get("descricao") or "")
        else:
            tipo = texto(beneficio)
        saida.append({"tipo": tipo, "inicio": data_iso(item.get("dataInicio")), "fim": data_iso(item.get("dataFim"))})
    return saida


def normalizar(rec: dict) -> dict | None:
    """Devolve a linha pronta para o banco, ou None quando falta CNPJ de 14 dígitos."""
    cnpj = re.sub(r"\D", "", str(rec.get("cnpj") or ""))
    if len(cnpj) != 14:
        return None
    nome = texto(rec.get("nomeEmpresa") or "")
    if not nome:
        return None
    leis = _legislacoes(rec)
    tipos = _desoneracoes(rec)
    rotulos = list(dict.fromkeys(x["legislacao"] for x in leis if x["legislacao"]))
    titulos = list(dict.fromkeys(x["titulo"] for x in leis if x["titulo"]))
    fins = [x["fim"] for x in tipos if x["fim"]]
    status = rec.get("status") or {}
    if isinstance(status, dict):
        situacao = texto(status.get("descricao") or "")
    else:
        situacao = texto(status)
    inicio = data_iso(rec.get("dtIniFruicao"))
    fim = data_iso(rec.get("dtFimFruicao")) or (max(fins) if fins else None)
    registro = {
        "cnpj": cnpj,
        "raiz": cnpj[:8],
        "nome": nome,
        "nome_chave": chave_empresa(nome),
        "inscricao_estadual": texto(rec.get("inscricaoEstadual") or ""),
        "processo": texto(rec.get("numProcesso") or ""),
        "legislacao": "; ".join(rotulos),
        "legislacao_titulo": " | ".join(titulos),
        "legislacoes": json.dumps(leis, ensure_ascii=False),
        "tipos": "; ".join(dict.fromkeys(x["tipo"] for x in tipos if x["tipo"])),
        "desoneracoes": json.dumps(tipos, ensure_ascii=False),
        "inicio": inicio,
        "fim": fim,
        "status": situacao,
    }
    registro["chave"] = chave_registro(registro)
    return registro


def parse_registros(registros: Iterable[dict]) -> tuple[list[dict], int]:
    """Normaliza a lista da API; devolve (linhas, quantas foram deixadas de fora)."""
    saida, ignoradas = [], 0
    for rec in registros:
        if not isinstance(rec, dict):
            ignoradas += 1
            continue
        linha = normalizar(rec)
        if linha is None:
            ignoradas += 1
        else:
            saida.append(linha)
    return saida, ignoradas


SQL = (
    "INSERT INTO beneficio_fiscal (chave,cnpj,raiz,nome,nome_chave,inscricao_estadual,processo,legislacao,"
    "legislacao_titulo,legislacoes,tipos,desoneracoes,inicio,fim,status,presente,coletado_em,atualizado_em) "
    "VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,1,%s,%s) "
    "ON DUPLICATE KEY UPDATE cnpj=VALUES(cnpj),raiz=VALUES(raiz),nome=VALUES(nome),nome_chave=VALUES(nome_chave),"
    "inscricao_estadual=VALUES(inscricao_estadual),processo=VALUES(processo),legislacao=VALUES(legislacao),"
    "legislacao_titulo=VALUES(legislacao_titulo),legislacoes=VALUES(legislacoes),tipos=VALUES(tipos),"
    "desoneracoes=VALUES(desoneracoes),inicio=VALUES(inicio),fim=VALUES(fim),status=VALUES(status),"
    "presente=1,coletado_em=VALUES(coletado_em),atualizado_em=VALUES(atualizado_em)"
)


def carregar(conexao, linhas: list[dict], coletado_em: str) -> int:
    """Grava as linhas normalizadas e marca como históricas as que não vieram nesta consulta."""
    try:
        with conexao.cursor() as cur:
            cur.execute("UPDATE beneficio_fiscal SET presente=0")
            for r in linhas:
                cur.execute(
                    SQL,
                    (
                        r["chave"], r["cnpj"], r["raiz"], r["nome"], r["nome_chave"], r["inscricao_estadual"] or None,
                        r["processo"], r["legislacao"], r["legislacao_titulo"], r["legislacoes"], r["tipos"],
                        r["desoneracoes"], r["inicio"], r["fim"], r["status"], coletado_em, coletado_em,
                    ),
                )
        conexao.commit()
    except Exception:
        conexao.rollback()
        raise
    return len(linhas)


def _requisicao_http(pagina: int, tamanho: int) -> dict:
    url = f"{URL_SERVICO}/{CAMINHO_PAGINA}?page={pagina}&size={tamanho}"
    corpo = json.dumps({"filtro": "TODOS"}).encode("utf-8")
    req = urllib.request.Request(
        url, data=corpo, method="POST",
        headers={"Content-Type": "application/json", "Accept": "application/json", "User-Agent": USER_AGENT},
    )
    try:
        with urllib.request.urlopen(req, timeout=90) as resposta:
            bruto = resposta.read()
    except urllib.error.HTTPError as e:
        raise RuntimeError(f"A SEFAZ-RJ respondeu HTTP {e.code} em {url}") from e
    except urllib.error.URLError as e:
        raise RuntimeError(f"Não consegui falar com a SEFAZ-RJ em {url}: {e}") from e
    try:
        dados = json.loads(bruto.decode("utf-8"))
    except (UnicodeDecodeError, json.JSONDecodeError) as e:
        raise RuntimeError(
            "A SEFAZ-RJ devolveu uma página de desafio do navegador, não JSON. "
            "Use --navegador (requer Playwright) ou baixe o JSON pela consulta pública no navegador."
        ) from e
    if not isinstance(dados, dict) or not isinstance(dados.get("content"), list):
        raise RuntimeError("Resposta inesperada da SEFAZ-RJ: o JSON não tem a lista 'content'.")
    return dados


def baixar_http() -> list[dict]:
    todos: list[dict] = []
    pagina = 0
    while True:
        dados = _requisicao_http(pagina, TAMANHO_PAGINA)
        todos.extend(dados["content"])
        total_paginas = int(dados.get("totalPages") or 1)
        pagina += 1
        if pagina >= total_paginas:
            return todos


def baixar_navegador() -> list[dict]:
    """Abre a página pública no Chromium para passar pelo desafio do WAF e usa o mesmo serviço JSON."""
    try:
        from playwright.sync_api import sync_playwright
    except ImportError as e:
        raise RuntimeError("Playwright não está instalado. Instale-o ou use o JSON baixado pelo navegador.") from e
    with sync_playwright() as p:
        navegador = p.chromium.launch(headless=True)
        contexto = navegador.new_context(locale="pt-BR", user_agent=USER_AGENT_NAVEGADOR)
        page = contexto.new_page()
        page.goto(URL_PAGINA, timeout=90000, wait_until="domcontentloaded")
        page.wait_for_timeout(5000)
        dados = page.evaluate(
            """async ({servico, caminho}) => {
              const todos = [];
              let pagina = 0, totalPaginas = 1;
              do {
                const r = await fetch(`${servico}/${caminho}?page=${pagina}&size=500`, {
                  method: 'POST', headers: {'Content-Type': 'application/json'},
                  body: JSON.stringify({filtro: 'TODOS'}),
                });
                if (!r.ok) throw new Error('HTTP ' + r.status);
                const j = await r.json();
                todos.push(...(j.content || []));
                totalPaginas = j.totalPages || 1;
                pagina++;
              } while (pagina < totalPaginas);
              return todos;
            }""",
            {"servico": URL_SERVICO, "caminho": CAMINHO_PAGINA},
        )
        navegador.close()
    if not isinstance(dados, list):
        raise RuntimeError("A navegação não devolveu uma lista de registros.")
    return dados


def _extrair_registros(conteudo: Any) -> list[dict]:
    if isinstance(conteudo, list):
        return conteudo
    if isinstance(conteudo, dict):
        for k in ("content", "registros", "records"):
            if isinstance(conteudo.get(k), list):
                return conteudo[k]
    raise ValueError("O arquivo não tem uma lista de registros (content/registros/records).")


def _quando(valor: str | None) -> str:
    if not valor:
        return datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    for fmt in ("%Y-%m-%d %H:%M:%S", "%Y-%m-%d"):
        try:
            dt = datetime.strptime(valor, fmt)
            return dt.strftime("%Y-%m-%d %H:%M:%S")
        except ValueError:
            continue
    raise SystemExit("--coletado-em deve ser AAAA-MM-DD ou 'AAAA-MM-DD HH:MM:SS'.")


def autoteste() -> int:
    amostra = [
        {
            "numProcesso": "SEI-1/0001/2026", "nomeEmpresa": "EMPRESA FICTÍCIA ALFA LTDA", "cnpj": "11.222.333/0001-81",
            "inscricaoEstadual": "123", "dtIniFruicao": "2025-11-01",
            "legislacoes": [{"titulo": "INSTITUI REGIME ESPECIAL", "lesgilacao": "Decreto Nº 35.418/2004"},
                            {"titulo": "DISPÕE SOBRE OUTRA COISA", "legislacao": "Lei Nº 9.025/2020"}],
            "status": {"id": 3, "descricao": "ENQUADRADO"},
            "tiposDesoneracoes": [
                {"dataInicio": "2004-05-12", "dataFim": "2032-12-31", "tipoBeneficio": {"descricao": "Diferimento"}},
                {"dataInicio": "2004-05-12", "dataFim": "2032-12-31", "tipoBeneficio": {"descricao": "Isenção"}},
            ],
        },
        {"numProcesso": "SEI-2/0002/2026", "nomeEmpresa": "SEM CNPJ", "cnpj": "NAO CNPJ"},
        {"numProcesso": "SEI-3/0003/2026", "nomeEmpresa": "EMPRESA FICTÍCIA BETA LTDA", "cnpj": "11222333000100",
         "dtIniFruicao": "2024-01-01", "legislacoes": [], "status": {"descricao": "ENQUADRADO"}, "tiposDesoneracoes": []},
    ]
    linhas, ignoradas = parse_registros(amostra)
    assert len(linhas) == 2 and ignoradas == 1
    a, b = linhas
    assert a["cnpj"] == "11222333000181" and a["raiz"] == "11222333"
    assert a["nome_chave"] == chave_empresa("EMPRESA FICTÍCIA ALFA LTDA")
    assert a["legislacao"] == "Decreto Nº 35.418/2004; Lei Nº 9.025/2020"
    assert a["tipos"] == "Diferimento; Isenção" and a["fim"] == "2032-12-31"
    assert a["inicio"] == "2025-11-01" and a["status"] == "ENQUADRADO"
    assert len(json.loads(a["legislacoes"])) == 2 and len(json.loads(a["desoneracoes"])) == 2
    assert b["legislacao"] == "" and b["tipos"] == "" and b["fim"] is None
    assert a["chave"] != b["chave"]
    print("autoteste SEFAZ-RJ/BEFIS: ok")
    return 0


def main(argv: list[str] | None = None) -> int:
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    modo = p.add_mutually_exclusive_group()
    modo.add_argument("--baixar", metavar="ARQUIVO", help="baixa a consulta pública e grava o JSON bruto")
    modo.add_argument("--carregar", metavar="ARQUIVO", help="grava o JSON baixado nas tabelas do painel")
    modo.add_argument("--autoteste", action="store_true", help="testa o parser com registros fictícios, sem rede e sem banco")
    p.add_argument("--navegador", action="store_true", help="no --baixar, passa pelo desafio com Playwright/Chromium")
    p.add_argument("--coletado-em", metavar="DATA", help="data/hora da consulta (padrão: agora)")
    a = p.parse_args(argv)
    if a.autoteste:
        return autoteste()
    if a.baixar:
        registros = baixar_navegador() if a.navegador else baixar_http()
        destino = Path(a.baixar)
        if destino.parent and not destino.parent.exists():
            destino.parent.mkdir(parents=True, exist_ok=True)
        destino.write_text(json.dumps(registros, ensure_ascii=False, indent=1), encoding="utf-8")
        print(f"{len(registros)} registros gravados em {destino}")
        return 0
    if a.carregar:
        conteudo = json.loads(Path(a.carregar).read_text(encoding="utf-8"))
        linhas, ignoradas = parse_registros(_extrair_registros(conteudo))
        from doerj_prazos import ligar
        conexao = ligar()
        try:
            n = carregar(conexao, linhas, _quando(a.coletado_em))
        finally:
            conexao.close()
        print(f"{n} benefícios gravados; {ignoradas} registros ignorados (sem CNPJ ou nome válidos)")
        return 0
    p.print_help()
    return 2


if __name__ == "__main__":
    raise SystemExit(main())
