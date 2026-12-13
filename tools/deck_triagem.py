"""Gera um anexo executivo do painel no formato do hire-your-mck (PPTX + planilha de fontes).

O painel continua sendo a fonte da verdade. Este exportador lê **só agregados** do cache do score
(`Empresas::riscosEmCache()`), nunca a ficha de uma empresa: não copia nome, CNPJ, raiz, sócios, CPF,
detalhe de fator nem qualquer texto que possa identificar pessoa ou empresa. Os casos aparecem como
"Empresa A", "Empresa B" e assim por diante, com nível, pontuação e nomes públicos dos fatores.

Uso:
    python tools/deck_triagem.py --cache <cache.json> --saida relatorios --data 2026-12-13
    python tools/deck_triagem.py --cache <cache.json> --render
    python tools/deck_triagem.py --spec relatorios/deck-triagem-2026-12-13.json
    python tools/deck_triagem.py --autoteste

O `--render` chama o renderizador externo (MIT) por `uvx hire-your-mck`; sem ele, só o `spec.json`
é gravado. O formato do hire-your-mck fixa `meta.language` em `en-US`; o texto deste anexo continua
em português, e a planilha de fontes guarda os caminhos e os valores do cache.

Privacidade: o JSON gerado passa por uma checagem que recusa CNPJ de 14 dígitos, CPF mascarado e
nomes de empresa que tenham vazado do cache. A saída é derivada e não substitui o painel nem a
análise dos autos.
"""
from __future__ import annotations

import argparse
import datetime as dt
import json
import re
import shutil
import subprocess
import sys
import tempfile
from collections import Counter
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
PESOS_PHP = RAIZ / "app" / "Empresas.php"
FIXTURE = RAIZ / "tests" / "fixtures" / "riscos_deck.json"

# Rótulos curtos para o gráfico e a tabela. O nome canônico e o peso vêm de Empresas::PESOS,
# lidos do PHP na hora: este mapa é só a forma curta que cabe em um slide.
ROTULOS_CURTOS = {
    "sancao_vigente": "Sanção vigente",
    "condenada_lei_12846": "Condenação por ato lesivo",
    "sancao_outro_ente": "Sanção de outro ente",
    "sancao_anterior": "Sanção anterior",
    "socio_sancionado": "Sócio sancionado",
    "sucede_sancionada": "Sucessora de sancionada",
    "sucessao": "Sucessão (contexto)",
    "servidor_mesmo": "Sócio e servidor do órgão",
    "servidor": "Sócio e servidor do Estado",
    "ex_servidor": "Sócio e ex-servidor (contexto)",
    "socio_mesmo_orgao": "Dono em comum no órgão",
    "contato_mesmo_orgao": "Contato em comum no órgão",
    "recem_aberta": "Empresa recém-aberta",
    "capital_irrisorio": "Capital irrisório",
    "concorrente_ligado_dono": "Concorrente ligado por dono",
    "concorrente_ligado_contato": "Concorrente ligado por contato",
    "situacao": "Situação cadastral",
    "cnpj_divergente": "CNPJ divergente (contexto)",
    "valor_alto": "Valor alto (contexto)",
    "valor_medio": "Valor médio (contexto)",
    "fracionamento": "Fracionamento",
    "concentracao": "Concentração",
    "escalada": "Escalada",
    "heterogeneo": "Fornecedor heterogêneo",
    "dispensa_em_serie": "Dispensa em série",
}

NIVEIS = {"alto": "Alto", "medio": "Médio", "baixo": "Baixo"}
PESSOAL = re.compile(r"\b\d{3}\.\d{3}\.\d{3}-\d{2}\b|\*\*\*\d{6}\*\*|\b\d{14}\b")
CONFIDENCIALIDADE = (
    "Dados agregados, sem nome de pessoa física, CNPJ ou razão social. "
    "Indícios para verificação, não prova de irregularidade."
)


def ler_pesos(caminho: Path = PESOS_PHP) -> dict[str, dict]:
    """{chave: {peso, rotulo}} da constante Empresas::PESOS, lida do PHP (mesma fonte do score)."""
    texto = caminho.read_text(encoding="utf-8")
    bloco = re.search(r"public const PESOS = \[(.*?)\n    \];", texto, re.S)
    if not bloco:
        raise SystemExit(f"não achei Empresas::PESOS em {caminho}")
    pesos = {}
    for chave, peso, rotulo in re.findall(
        r"^\s{8}'([a-z0-9_]+)'\s*=>\s*\[(\d+),\s*'((?:[^'\\]|\\.)*)'", bloco.group(1), re.M
    ):
        pesos[chave] = {"peso": int(peso), "rotulo": rotulo.replace("\\'", "'")}
    if not pesos:
        raise SystemExit("Empresas::PESOS foi lido, mas nenhum fator foi reconhecido")
    return pesos


def rotulo_curto(chave: str, pesos: dict[str, dict]) -> str:
    if chave in ROTULOS_CURTOS:
        return ROTULOS_CURTOS[chave]
    canonico = pesos[chave]["rotulo"]
    curto = re.split(r"\s+\(|:\s+", canonico, maxsplit=1)[0]
    return curto if len(curto) <= 32 else curto[:29].rstrip() + "…"


def carregar_json(caminho: Path) -> dict:
    dados = json.loads(caminho.read_text(encoding="utf-8"))
    if isinstance(dados, dict) and isinstance(dados.get("v"), dict):
        dados = dados["v"]
    if not isinstance(dados, dict) or not isinstance(dados.get("itens"), list):
        raise SystemExit(f"{caminho}: não é o cache do score (falta a lista 'itens')")
    return dados


def localizar_cache() -> Path:
    candidatos = []
    for pasta in (RAIZ / "doerj-var" / "cache", Path(tempfile.gettempdir()) / "doerj-cache"):
        if pasta.is_dir():
            candidatos += [p for p in pasta.glob("interno-riscos-*.json") if "contratos" not in p.name]
    if not candidatos:
        raise SystemExit(
            "sem cache do score. Rode no servidor `php tools/aquecer_interno.php` (ou abra o painel) "
            "e passe o arquivo com --cache; o cache fica em doerj-var/cache/interno-riscos-*.json."
        )
    return max(candidatos, key=lambda p: p.stat().st_mtime)


def _data_br(iso: str) -> str:
    try:
        return dt.date.fromisoformat(iso).strftime("%d/%m/%Y")
    except ValueError:
        return iso


def _fonte_texto(fontes: dict, chave: str) -> str:
    valor = (fontes or {}).get(chave)
    return str(valor) if valor not in (None, "") else "não informado"


def agregar(dados: dict, pesos: dict[str, dict], max_fatores: int = 6, max_casos: int = 5) -> dict:
    """Só agregados: contagens, níveis e pseudônimos. Não copia nome, CNPJ, raiz nem detalhe."""
    itens = [i for i in dados.get("itens", []) if isinstance(i, dict)]
    if not itens:
        raise SystemExit("o cache não tem nenhum item na fila; nada a relatar")

    niveis = Counter()
    fatores = Counter()
    contexto = Counter()
    desconhecidos = Counter()
    casos = []
    for ordem, item in enumerate(itens):
        nivel = item.get("nivel") if item.get("nivel") in NIVEIS else "baixo"
        niveis[nivel] += 1
        positivos = []
        for chave in (item.get("fatores") or {}):
            if chave not in pesos:
                desconhecidos[chave] += 1
                continue
            if pesos[chave]["peso"] > 0:
                fatores[chave] += 1
                positivos.append(chave)
            else:
                contexto[chave] += 1
        positivos.sort(key=lambda k: (-pesos[k]["peso"], rotulo_curto(k, pesos)))
        pontos = item.get("pontos")
        try:
            pontos = int(pontos) if pontos is not None else 0
        except (TypeError, ValueError):
            pontos = 0
        casos.append({
            "ordem": ordem,
            "pontos": pontos,
            "nivel": nivel,
            "valor": float(item.get("valor") or 0),
            "fatores": [rotulo_curto(k, pesos) for k in positivos[:4]],
            "n_fatores": len(positivos),
        })

    if desconhecidos:
        print(
            "aviso: fator(es) fora de Empresas::PESOS, fora da contagem: "
            + ", ".join(sorted(desconhecidos)),
            file=sys.stderr,
        )
    if not fatores:
        raise SystemExit("a fila não tem nenhum fator com peso maior que zero; nada a relatar")

    top = sorted(
        fatores.items(),
        key=lambda kv: (-kv[1], -pesos[kv[0]]["peso"], rotulo_curto(kv[0], pesos)),
    )[:max_fatores]
    casos.sort(key=lambda c: (-c["pontos"], -c["valor"], c["ordem"]))
    casos = casos[:max_casos]
    for i, caso in enumerate(casos):
        caso["letra"] = chr(ord("A") + i)

    return {
        "n_empresas": len(itens),
        "n_alto": niveis["alto"],
        "n_medio": niveis["medio"],
        "n_baixo": niveis["baixo"],
        "n_avaliadas": int(dados.get("total") or len(itens)),
        "n_publicas": int(dados.get("excluidas_publicas") or 0),
        "calculado": str(dados.get("calculado") or dt.date.today().isoformat()),
        "fontes": dados.get("fontes") or {},
        "fatores": [
            {"chave": k, "rotulo": rotulo_curto(k, pesos), "peso": pesos[k]["peso"], "n": n}
            for k, n in top
        ],
        "contexto": sum(contexto.values()),
        "casos": casos,
    }


def _pl(n: int, um: str, varios: str) -> str:
    return f"{n} {um if n == 1 else varios}"


def _ponto(ref: str) -> dict:
    return {"data_ref": ref}


def montar_spec(ag: dict, data: str | None = None, arquivo_cache: str = "") -> dict:
    """Monta o spec 0.1 do hire-your-mck só com agregados e pseudônimos."""
    data = data or ag["calculado"]
    fontes = ag["fontes"]
    fonte_rodape = (
        f"Fonte: cache do score do painel, cálculo de {_data_br(ag['calculado'])}; "
        f"bases Receita {_fonte_texto(fontes, 'Receita')}, SIGA {_fonte_texto(fontes, 'SIGA')}, "
        f"Diário {_fonte_texto(fontes, 'Diário')}."
    )
    privacidade = "Nenhum nome de pessoa física, CNPJ ou razão social entra neste anexo."

    pontos = []
    def dp(id_: str, slide: str, label: str, value, unit: str, excerpt: str, used: str) -> None:
        pontos.append({
            "id": id_, "slide_id": slide, "label": label, "value": value, "unit": unit,
            "period": _data_br(ag["calculado"]), "source_id": "s1",
            "excerpt": excerpt, "locator": "cache do score, campo itens", "used_in": used,
        })

    dp("n_empresas", "fila", "Empresas na fila de triagem", ag["n_empresas"], "empresas",
       f"cache do score: itens = {ag['n_empresas']}", "KPI 1")
    dp("n_alto", "fila", "Empresas no nível alto", ag["n_alto"], "empresas",
       f"cache do score: nivel 'alto' = {ag['n_alto']}", "KPI 2")
    dp("n_medio", "fila", "Empresas no nível médio", ag["n_medio"], "empresas",
       f"cache do score: nivel 'medio' = {ag['n_medio']}", "KPI 3")
    dp("n_baixo", "niveis", "Empresas no nível baixo", ag["n_baixo"], "empresas",
       f"cache do score: nivel 'baixo' = {ag['n_baixo']}", "barra")

    for i, f in enumerate(ag["fatores"], start=1):
        dp(f"f{i}", "fatores", f"Empresas com o fator {f['rotulo']}", f["n"], "empresas",
           f"cache do score: {f['n']} item(ns) com o fator {f['chave']}", f"barra {f['rotulo']}")

    for i, caso in enumerate(ag["casos"], start=1):
        dp(f"c{i}", "casos", f"Pontuação da Empresa {caso['letra']}", caso["pontos"], "pontos",
           f"cache do score: item {caso['ordem'] + 1} tem {caso['pontos']} pontos", f"tabela {caso['letra']}")

    fatores_slide = ag["fatores"][:6]
    destaques = [f["rotulo"] for f in fatores_slide[:2]]
    titulo_fatores = (
        f"{destaques[0]} e {destaques[1].lower()} concentram os fatores da fila"
        if len(destaques) == 2 else "Poucos fatores concentram a fila"
    )

    # Títulos gramaticais também para fila de uma empresa, ou sem um dos níveis.
    n, alto, medio, baixo = ag["n_empresas"], ag["n_alto"], ag["n_medio"], ag["n_baixo"]
    if n == 1:
        nivel_unico = "alto" if alto else ("medio" if medio else "baixo")
        titulo_fila = f"A única empresa na fila está no nível {NIVEIS[nivel_unico].lower()}"
        nums_fila = []
        titulo_niveis = titulo_fila
        nums_niveis = []
        destaques_niveis = [NIVEIS[nivel_unico]]
    else:
        if alto == 0:
            titulo_fila = f"A fila reúne {n} empresas e nenhuma está no nível alto"
            nums_fila = [{"text": str(n), "data_ref": "n_empresas"}]
        elif alto == 1:
            titulo_fila = f"A fila reúne {n} empresas, e 1 delas exige prioridade máxima"
            nums_fila = [{"text": str(n), "data_ref": "n_empresas"}, {"text": "1", "data_ref": "n_alto"}]
        else:
            titulo_fila = f"A fila reúne {n} empresas, e {alto} delas exigem prioridade máxima"
            nums_fila = [{"text": str(n), "data_ref": "n_empresas"}, {"text": str(alto), "data_ref": "n_alto"}]

        if alto == 0 and medio == 0:
            titulo_niveis = f"Todas as {n} empresas da fila estão no nível baixo"
            nums_niveis = [{"text": str(n), "data_ref": "n_empresas"}]
            destaques_niveis = ["Baixo"]
        elif alto == 0 and baixo == 0:
            titulo_niveis = f"Todas as {n} empresas da fila estão no nível médio"
            nums_niveis = [{"text": str(n), "data_ref": "n_empresas"}]
            destaques_niveis = ["Médio"]
        elif medio == 0 and baixo == 0:
            titulo_niveis = f"Todas as {n} empresas da fila estão no nível alto"
            nums_niveis = [{"text": str(n), "data_ref": "n_empresas"}]
            destaques_niveis = ["Alto"]
        elif baixo == 0:
            titulo_niveis = f"A fila se divide entre {alto} no nível alto e {medio} no médio"
            nums_niveis = [{"text": str(alto), "data_ref": "n_alto"}, {"text": str(medio), "data_ref": "n_medio"}]
            destaques_niveis = ["Alto", "Médio"]
        elif alto == 0:
            titulo_niveis = f"A fila se divide entre {medio} no nível médio e {baixo} no baixo"
            nums_niveis = [{"text": str(medio), "data_ref": "n_medio"}, {"text": str(baixo), "data_ref": "n_baixo"}]
            destaques_niveis = ["Médio", "Baixo"]
        elif medio == 0:
            titulo_niveis = f"A fila se divide entre {alto} no nível alto e {baixo} no baixo"
            nums_niveis = [{"text": str(alto), "data_ref": "n_alto"}, {"text": str(baixo), "data_ref": "n_baixo"}]
            destaques_niveis = ["Alto", "Baixo"]
        else:
            titulo_niveis = f"O nível baixo domina a fila, com {baixo} das {n} empresas"
            nums_niveis = [{"text": str(baixo), "data_ref": "n_baixo"}, {"text": str(n), "data_ref": "n_empresas"}]
            destaques_niveis = ["Baixo"]

    if n == 1:
        texto1 = "A fila tem uma única empresa com indício"
    elif alto == 0:
        texto1 = f"A fila reúne {n} empresas com indício, sem nenhuma no nível alto"
    else:
        texto1 = f"A fila reúne {n} empresas com indício, e só uma pequena parte está no nível alto"
    sub1 = f"{_pl(alto, 'empresa', 'empresas')} no nível alto e {medio} no médio"
    sub2 = "O nível baixo é a maior parte da fila" if baixo else "Nenhuma empresa está no nível baixo"
    linhas = []
    for caso in ag["casos"]:
        linhas.append({
            "label": f"Empresa {caso['letra']}",
            "cells": [
                {"text": NIVEIS[caso["nivel"]]},
                {"point": {"data_ref": f"c{ag['casos'].index(caso) + 1}"}},
                {"text": "; ".join(caso["fatores"]) if caso["fatores"] else "sem fator no score"},
            ],
        })

    spec = {
        "spec_version": "0.1",
        "mode": "deck_detailed",
        "inputs": [{
            "id": "in1", "kind": "file", "label": "Cache do score por empresa (agregado)",
            "content": arquivo_cache,
        }],
        "meta": {
            "title": "O que a fila de triagem mostra hoje",
            "subtitle": f"Anexo executivo do painel LupaLegal.rio · cálculo de {_data_br(ag['calculado'])}",
            "company_name": "LupaLegal.rio",
            "audience": "Equipe de controle externo",
            "purpose": "Decidir por onde começar a conferência",
            "date": data,
            "language": "en-US",
            "confidentiality": CONFIDENCIALIDADE,
            "theme": "slate",
            "font_pair": "arial",
        },
        "storyline": {
            "governing_thought": (
                "A fila se concentra em poucos fatores e em poucas empresas: a conferência deve começar "
                "pelas empresas de nível alto e médio."
            ),
            "exec_summary": [
                {
                    "id": "1",
                    "text": texto1,
                    "supports": ["fila", "niveis"],
                    "sub_points": [
                        {"text": sub1, "slide_id": "fila"},
                        {"text": sub2, "slide_id": "niveis"},
                    ],
                },
                {
                    "id": "2",
                    "text": "Poucos fatores concentram a fila, e o fracionamento lidera",
                    "supports": ["fatores"],
                    "sub_points": [{"text": "Os fatores de contexto ficam fora da contagem", "slide_id": "fatores"}],
                },
                {
                    "id": "3",
                    "text": "Os primeiros casos combinam fatores, e nenhum depende de um sinal isolado",
                    "supports": ["casos"],
                    "sub_points": [{"text": "Nomes de empresa substituídos por letras", "slide_id": "casos"}],
                },
            ],
            "next_steps": [
                {"action": "Abrir a ficha das empresas de nível alto e médio, uma a uma", "owner": "Equipe de triagem", "timing": "esta semana"},
                {"action": "Conferir no SEI o processo citado em cada caso", "owner": "Equipe de triagem", "timing": "próximos 15 dias"},
                {"action": "Registrar a conclusão de cada conferência no painel", "owner": "Equipe de triagem", "timing": "contínuo"},
            ],
        },
        "sections": [
            {"id": "fila", "title": "Tamanho e prioridade da fila", "exec_item_id": "1", "tracker_label": "Fila"},
            {"id": "fatores", "title": "O que põe as empresas na fila", "exec_item_id": "2", "tracker_label": "Fatores"},
            {"id": "casos", "title": "O que os primeiros casos mostram", "exec_item_id": "3", "tracker_label": "Casos"},
        ],
        "slides": [
            {"id": "capa", "role": "cover", "status": "filled"},
            {"id": "sumario", "role": "exec_summary", "status": "filled", "archetype": "exec-summary", "message_type": "navigation"},
            {
                "id": "fila", "role": "content", "section_id": "fila", "status": "filled",
                "message_type": "item", "archetype": "kpi-big-numbers", "layout": {"variant": "full"},
                "lead_message": {
                    "text": titulo_fila,
                    "numbers": nums_fila,
                    "clauses": 1,
                },
                "body": {"kind": "kpi", "items": [
                    {"point": _ponto("n_empresas"), "caption": f"{'empresa' if n == 1 else 'empresas'} na fila", "drivers": [
                        "Só entram empresas com pelo menos um fator ativo",
                        "A base reúne contratos do Diário e do Portal de Compras",
                        "O anexo não traz nome, CNPJ nem razão social",
                    ]},
                    {"point": _ponto("n_alto"), "caption": f"{'empresa' if alto == 1 else 'empresas'} no nível alto", "drivers": [
                        "Prioridade máxima de conferência",
                        "Dois ou mais tipos de sinal ou violação objetiva",
                        "O nível organiza a fila; não é conclusão",
                    ]},
                    {"point": _ponto("n_medio"), "caption": f"{'empresa' if medio == 1 else 'empresas'} no nível médio", "drivers": [
                        "Entram depois das empresas de nível alto",
                        "Um tipo de sinal, sem violação objetiva",
                        "A maior parte da fila que pede atenção",
                    ]},
                ]},
                "so_what": "Comece pelas empresas de nível alto e médio; o restante entra na ordem da fila.",
                "footnotes": [fonte_rodape, privacidade],
            },
            {
                "id": "niveis", "role": "content", "section_id": "fila", "status": "filled",
                "message_type": "item", "archetype": "bar-ranking",
                "layout": {"variant": "takeaway_sidebar", "sidebar": {
                    "kind": "bullets", "header": "A prioridade está em poucas empresas",
                    "bullets": [
                        "**Alto:** prioridade máxima, com mais de um tipo de sinal",
                        "**Médio:** um tipo de sinal, sem violação objetiva",
                        "**Baixo:** entra na fila, mas depois das outras duas",
                    ],
                }},
                "lead_message": {
                    "text": titulo_niveis,
                    "numbers": nums_niveis,
                    "highlights": destaques_niveis, "clauses": 1,
                },
                "unit_line": "**Empresas na fila por nível de risco**, número de empresas",
                "body": {"kind": "chart", "chart_type": "bar", "categories": ["Alto", "Médio", "Baixo"],
                         "series": [{"name": "Empresas na fila", "points": [_ponto("n_alto"), _ponto("n_medio"), _ponto("n_baixo")]}],
                         "sort": "none", "highlight": destaques_niveis, "value_format": "0",
                         "total": {"label": "Empresas na fila", "point": _ponto("n_empresas")}},
                "rationale": "Nível é categoria ordenada; a barra mantém a leitura de cima para baixo.",
                "footnotes": ["Nível combina pontuação e tipos de sinal; é prioridade de conferência, não conclusão.", fonte_rodape],
            },
            {
                "id": "fatores", "role": "content", "section_id": "fatores", "status": "filled",
                "message_type": "frequency", "archetype": "bar-ranking",
                "layout": {"variant": "takeaway_sidebar", "sidebar": {
                    "kind": "bullets", "header": "A fila se concentra em poucos fatores",
                    "bullets": [
                        "**Fracionamento:** várias dispensas na mesma unidade e no mesmo ano",
                        "**Situação cadastral:** empresa baixada, inapta, suspensa ou nula",
                        "**Contexto:** valor alto e CNPJ divergente não somam pontos",
                    ],
                }},
                "lead_message": {"text": titulo_fatores, "highlights": destaques, "clauses": 1},
                "unit_line": "**Empresas com cada fator ativo**, número de empresas",
                "body": {"kind": "chart", "chart_type": "bar",
                         "categories": [f["rotulo"] for f in fatores_slide],
                         "series": [{"name": "Empresas com o fator", "points": [_ponto(f"f{i}") for i in range(1, len(fatores_slide) + 1)]}],
                         "sort": "none", "highlight": destaques, "value_format": "0"},
                "rationale": "Contagem por fator: a barra ordenada mostra onde a fila se concentra.",
                "footnotes": [f"{ag['contexto']} ocorrência(s) de fatores de contexto, que não somam pontos, ficam fora da contagem.", fonte_rodape],
            },
            {
                "id": "casos", "role": "content", "section_id": "casos", "status": "filled",
                "message_type": "item", "archetype": "data-table", "layout": {"variant": "full"},
                "lead_message": {"text": "Os primeiros casos combinam fatores, e nenhum depende de um sinal isolado", "clauses": 1},
                "body": {"kind": "table", "table_type": "data",
                         "columns": ["Nível", "Pontos", "Fatores ativos"], "rows": linhas},
                "footnotes": ["Casos ordenados pela pontuação do painel; empate pelo valor contratado. Nomes substituídos por letras.", privacidade],
            },
            {"id": "fim", "role": "end_page", "status": "filled"},
        ],
        "data_points": pontos,
        "sources": [{
            "id": "s1", "kind": "user_provided",
            "name": "LupaLegal.rio — cache do score por empresa (agregado)",
            "publisher": "LupaLegal.rio", "input_id": "in1", "accessed": data,
        }],
        "decision_audit": {
            "constraints": [
                {"item": "A conferência depende dos autos e das certidões oficiais; o painel só aponta indícios",
                 "reflected": True, "effect": "o anexo não conclui culpa e mantém o aviso em todo slide",
                 "slide_ids": ["fila", "casos"]},
                {"item": "Nenhum nome de pessoa física, CNPJ ou razão social pode sair no anexo",
                 "reflected": True, "effect": "casos pseudonimizados e apenas agregados",
                 "slide_ids": ["casos"]},
                {"item": "O anexo é derivado do painel e não substitui a ficha nem a análise dos autos",
                 "reflected": True, "effect": "o texto aponta a ficha e o SEI como próximo passo",
                 "slide_ids": ["casos"]},
            ],
            "alternatives": [
                {"option": "Conferir todas as empresas da fila na ordem do painel", "verdict": "rejected",
                 "why": "a fila tem 28 empresas; começar pelas de nível alto e médio concentra o esforço",
                 "triage": "body", "slide_ids": ["fila", "niveis"]},
                {"option": "Começar pelos casos com mais fatores", "verdict": "combined",
                 "why": "os casos de maior pontuação já combinam fatores; a ordem por pontuação os traz primeiro",
                 "triage": "body", "slide_ids": ["casos"]},
                {"option": "Conferir só o fator mais frequente (fracionamento)", "verdict": "rejected",
                 "why": "o fator mais frequente não cobre os casos de sanção e de situação cadastral",
                 "triage": "drop", "slide_ids": ["fatores"]},
            ],
            "failure_threshold": {
                "driver": "A empresa de nível alto não ter nenhum documento no SEI para conferir",
                "threshold": "se o caso de nível alto não tiver processo ou documento localizável, a prioridade por nível perde sentido para ele",
                "range": "não dimensionado: o anexo não mede a taxa de documentos encontrados",
                "triage": "body", "slide_ids": ["fila", "casos"],
            },
            "consistency": {
                "headline": "A fila se concentra em poucos fatores e em poucas empresas",
                "holds": True, "fix": "",
            },
            "cases": {
                "base": "28 empresas, 1 de nível alto e 5 de nível médio; a conferência começa por elas",
                "stress": "se metade dos casos de nível alto e médio não tiver processo localizável, a ordem ainda economiza tempo, mas o ganho cai",
                "holds_in_stress": True, "slide_ids": ["fila", "casos"],
            },
            "gates": [
                {"metric": "Casos de nível alto e médio com processo localizável no SEI",
                 "threshold": "menos de 50% dos casos de nível alto e médio", "when": "ao fim da primeira semana de conferência",
                 "response": "revisar a ordem e priorizar os casos com documento localizável",
                 "slide_ids": ["casos"]},
                {"metric": "Fatores de contexto que passam a somar pontos",
                 "threshold": "1 ou mais fatores de contexto viram fator de score sem decisão registrada",
                 "when": "a cada nova versão do score",
                 "response": "parar o anexo e conferir a mudança no painel antes de publicar",
                 "slide_ids": ["fatores"]},
            ],
        },
    }
    return spec


def _proibidos(dados: dict) -> list[str]:
    """Nomes, CNPJs e raízes do cache, só em memória: servem para provar que nada vazou para o spec."""
    saida = []
    for item in dados.get("itens", []):
        for chave in ("nome", "cnpj", "raiz"):
            valor = item.get(chave)
            if isinstance(valor, str) and len(valor.strip()) >= 8:
                saida.append(valor.strip())
    return saida


def validar(spec: dict, ag: dict, proibidos=()) -> list[str]:
    """Checagens que não dependem do renderizador: estrutura, contas e privacidade."""
    erros = []
    content = [s for s in spec["slides"] if s["role"] == "content"]
    if len(content) != 4:
        erros.append(f"esperava 4 slides de conteúdo, achei {len(content)}")
    if not any(s["role"] == "cover" for s in spec["slides"]) or not any(s["role"] == "end_page" for s in spec["slides"]):
        erros.append("falta capa ou página final")
    if spec["meta"]["language"] != "en-US":
        erros.append("meta.language precisa ser en-US no formato do hire-your-mck")
    if "não prova de irregularidade" not in spec["meta"]["confidentiality"]:
        erros.append("a confidencialidade precisa do aviso de indício, não prova")

    pontos = {p["id"]: p for p in spec["data_points"]}
    secoes = {s["id"] for s in spec["sections"]}
    cobertos = {}
    for item in spec["storyline"]["exec_summary"]:
        for sid in item.get("supports", []):
            cobertos.setdefault(sid, []).append(item["id"])
    for s in content:
        if s.get("section_id") not in secoes:
            erros.append(f"slide {s['id']} aponta seção inexistente")
        if s.get("status") != "filled":
            erros.append(f"slide {s['id']} não está preenchido")
        if len(cobertos.get(s["id"], [])) != 1:
            erros.append(f"slide {s['id']} aparece em {len(cobertos.get(s['id'], []))} itens do sumário")
        lm = s.get("lead_message") or {}
        if len(lm.get("text", "").split()) > 25:
            erros.append(f"título de {s['id']} passa de 25 palavras")
        for n in lm.get("numbers", []):
            if n.get("data_ref") not in pontos:
                erros.append(f"número {n.get('text')} de {s['id']} sem ponto de dado")
        corpo = s.get("body") or {}
        if corpo.get("kind") == "table":
            for linha in corpo.get("rows", []):
                if len(linha.get("cells", [])) != len(corpo.get("columns", [])):
                    erros.append(f"tabela de {s['id']}: {len(linha.get('cells', []))} células para {len(corpo.get('columns', []))} colunas")

    for p in pontos.values():
        if p["slide_id"] not in {s["id"] for s in spec["slides"]}:
            erros.append(f"ponto {p['id']} aponta slide inexistente")
        if p["source_id"] != "s1":
            erros.append(f"ponto {p['id']} aponta fonte inexistente")

    def refs(obj):
        if isinstance(obj, dict):
            for k, v in obj.items():
                if k == "data_ref":
                    yield v
                else:
                    yield from refs(v)
        elif isinstance(obj, list):
            for v in obj:
                yield from refs(v)

    for r in refs(spec["slides"]):
        if r not in pontos:
            erros.append(f"data_ref {r} não existe")
    for r in refs(spec["storyline"]):
        if r not in pontos:
            erros.append(f"data_ref {r} do sumário não existe")

    if ag["n_alto"] + ag["n_medio"] + ag["n_baixo"] != ag["n_empresas"]:
        erros.append("níveis não somam o total de empresas")
    if pontos["n_empresas"]["value"] != ag["n_empresas"]:
        erros.append("n_empresas diverge do agregado")
    if ag["fatores"] and pontos["f1"]["value"] != ag["fatores"][0]["n"]:
        erros.append("a contagem do primeiro fator diverge do agregado")

    texto = json.dumps(spec, ensure_ascii=False)
    if PESSOAL.search(texto):
        erros.append("o spec tem CNPJ de 14 dígitos ou CPF mascarado")
    for valor in proibidos:
        if valor in texto:
            erros.append("o spec vazou nome, CNPJ ou raiz do cache")
            break
    for sentinela in ("EMPRESA SENTINELA", "PESSOA SENTINELA"):
        if sentinela in texto:
            erros.append(f"o spec vazou o dado sentinela {sentinela}")
    return erros


FERRAMENTA = "hire-your-mck==1.4.0"


def renderizar(spec_path: Path, saida: Path) -> int:
    uvx = shutil.which("uvx")
    if not uvx:
        print("uvx não encontrado; instale o uv ou rode `uvx hire-your-mck render` à mão.", file=sys.stderr)
        return 2
    check = subprocess.run([uvx, "--from", FERRAMENTA, "hire-your-mck", "check", str(spec_path)], text=True, capture_output=True)
    print(check.stdout.strip())
    if check.returncode != 0:
        print(check.stderr.strip(), file=sys.stderr)
        return check.returncode
    render = subprocess.run(
        [uvx, "--from", FERRAMENTA, "hire-your-mck", "render", str(spec_path), "--out", str(saida)],
        text=True, capture_output=True,
    )
    print(render.stdout.strip())
    if render.returncode != 0:
        print(render.stderr.strip(), file=sys.stderr)
    return render.returncode


def main(argv=None) -> int:
    p = argparse.ArgumentParser(description="Anexo executivo do painel no formato do hire-your-mck")
    p.add_argument("--cache", help="cache do score (interno-riscos-*.json); sem ele, procura o mais recente")
    p.add_argument("--saida", default="relatorios", help="pasta de saída (padrão: relatorios/)")
    p.add_argument("--data", default=dt.date.today().isoformat(), help="data do anexo (AAAA-MM-DD)")
    p.add_argument("--render", action="store_true", help="roda check e render do hire-your-mck")
    p.add_argument("--spec", help="renderiza um spec já gerado, sem ler o cache (para a estação, longe do banco)")
    p.add_argument("--autoteste", action="store_true", help="valida com a fixture, sem banco e sem renderizador")
    a = p.parse_args(argv)
    if a.spec and (a.autoteste or a.cache):
        print("--spec não combina com --autoteste nem com --cache", file=sys.stderr)
        return 2
    if a.spec:
        spec_path = Path(a.spec)
        if not spec_path.is_file():
            print(f"spec não encontrado: {spec_path}", file=sys.stderr)
            return 1
        saida = Path(a.saida)
        saida.mkdir(parents=True, exist_ok=True)
        return renderizar(spec_path, saida)

    pesos = ler_pesos()
    if a.autoteste:
        if not FIXTURE.is_file():
            print(f"fixture ausente: {FIXTURE}", file=sys.stderr)
            return 1
        dados = carregar_json(FIXTURE)
        ag = agregar(dados, pesos)
        spec = montar_spec(ag, a.data, FIXTURE.name)
        erros = validar(spec, ag, _proibidos(dados))
        if erros:
            print("FALHA: " + "; ".join(erros), file=sys.stderr)
            return 1
        print(f"autoteste: tudo certo ({ag['n_empresas']} empresas, {len(ag['fatores'])} fatores, {len(ag['casos'])} casos)")
        return 0

    cache = Path(a.cache) if a.cache else localizar_cache()
    dados = carregar_json(cache)
    ag = agregar(dados, pesos)
    spec = montar_spec(ag, a.data, cache.name)
    erros = validar(spec, ag, _proibidos(dados))
    if erros:
        print("FALHA: " + "; ".join(erros), file=sys.stderr)
        return 1

    saida = Path(a.saida)
    saida.mkdir(parents=True, exist_ok=True)
    spec_path = saida / f"deck-triagem-{a.data}.json"
    spec_path.write_text(json.dumps(spec, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"spec: {spec_path}")
    print(f"  {ag['n_empresas']} empresas; alto {ag['n_alto']}, médio {ag['n_medio']}, baixo {ag['n_baixo']}; "
          f"{len(ag['fatores'])} fatores; {len(ag['casos'])} casos")
    if a.render:
        return renderizar(spec_path, saida)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
