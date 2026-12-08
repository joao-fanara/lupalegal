"""Preço por item do SIGA: mede se o sinal de "muito acima da mediana" é achado ou ruído.

    python tools/doerj_preco_item.py --medir
    python tools/doerj_preco_item.py --medir --zip dados/CONTRATOS.zip --min-compras 5 --razao 3

Lê ITENS_CONTRATOS.CSV (345.816 linhas) e CONTRATOS.CSV de dentro do zip do SIGA e responde, sem
banco e sem rede:

  - cobertura: quantas contratações têm item e quanto do valor elas representam;
  - fatia de material: quanto dos itens e do valor é material de consumo ou permanente;
  - tamanho do sinal: itens de material com preço >= N vezes a mediana do mesmo item no mesmo ano,
    entre os itens com pelo menos K compras no Estado naquele ano;
  - qualidade do sinal: quantos desses são erro de digitação (quantidade 1 com preço unitário
    gigante) e quantos são embalagem (a razão é múltipla da caixa, não do preço).

Serve para decidir, com número na mão, se preço vira contexto da ficha ou fator do score. A conclusão
de 30/11/2026 está em docs/preco-por-item.md: contexto ainda não, fator não.

Este arquivo NÃO carrega o banco. A carga de ITENS_CONTRATOS.CSV fica para quando a decisão existir.
"""
from __future__ import annotations

import argparse
import collections
import csv
import io
import math
import statistics
import sys
import zipfile
from pathlib import Path

MATERIAL = ("339030", "449052")   # elemento de material de consumo e de material permanente
PRECO_TOTAL = 100_000.0           # acima disso, o campo de preço unitário carrega o total do contrato


def numero(txt: str | None) -> float:
    """Número no formato do SIGA (1.234,56). Texto inválido vira 0."""
    try:
        return float((txt or "").strip().replace(".", "").replace(",", "."))
    except ValueError:
        return 0.0


def eh_material(elemento: str | None) -> bool:
    return (elemento or "")[:6] in MATERIAL


def suspeita_de_embalagem(razao: float) -> bool:
    """Razão perto de potência de 10: provável caixa contra unidade, não sobrepreço."""
    if razao <= 0:
        return False
    return abs(razao / (10 ** round(math.log10(razao))) - 1) < 0.05


def analisar(itens: list[dict], contratos: list[dict], min_compras: int = 5, razao_min: float = 3.0) -> dict:
    ano = {c["Contratação"]: (c["Data Contratação"] or "")[-4:] for c in contratos if c.get("Contratação")}
    valor_total = sum(numero(c.get("Valor Total Contrato/Valor Estimado para Contratação (R$)")) for c in contratos)
    com_item = {i["Contratação"] for i in itens if i.get("Contratação")}
    valor_com_item = sum(numero(c.get("Valor Total Contrato/Valor Estimado para Contratação (R$)"))
                         for c in contratos if c.get("Contratação") in com_item)

    material = [i for i in itens if eh_material(i.get("Elemento"))]
    valor_mat = sum(numero(i.get("Qtde Original")) * numero(i.get("VL. Unit.Original")) for i in material)
    valor_itens = sum(numero(i.get("Qtde Original")) * numero(i.get("VL. Unit.Original")) for i in itens)

    grupos = collections.defaultdict(list)
    for i in material:
        q, v = numero(i.get("Qtde Original")), numero(i.get("VL. Unit.Original"))
        chave = (i.get("ID Item"), ano.get(i.get("Contratação")))
        if chave[0] and v > 0 and chave[1]:
            grupos[chave].append((q, v, i))

    achados = []
    for (_, _), lst in grupos.items():
        if len(lst) < min_compras:
            continue
        mediana = statistics.median(v for _, v, _ in lst)
        if mediana <= 0:
            continue
        for q, v, i in lst:
            r = v / mediana
            if r >= razao_min:
                achados.append({"razao": r, "qtde": q, "vl_unit": v, "item": i, "mediana": mediana,
                                "n_compras": len(lst)})

    digitacao = [a for a in achados if a["qtde"] == 1 or a["vl_unit"] > PRECO_TOTAL]
    embalagem = [a for a in achados if a not in digitacao and suspeita_de_embalagem(a["razao"])]
    resto = [a for a in achados if a not in digitacao and a not in embalagem]
    excesso = sum((a["vl_unit"] - a["mediana"]) * a["qtde"] for a in achados)

    return {
        "contratacoes": len(ano), "contratacoes_com_item": len(com_item),
        "valor_total": valor_total, "valor_com_item": valor_com_item,
        "itens": len(itens), "itens_material": len(material),
        "valor_material": valor_mat, "valor_itens": valor_itens,
        "achados": achados, "digitacao": len(digitacao), "embalagem": len(embalagem),
        "resto": sorted(resto, key=lambda a: -a["razao"]), "excesso": excesso,
        "min_compras": min_compras, "razao_min": razao_min,
    }


def le_zip(caminho: Path):
    with zipfile.ZipFile(caminho) as z:
        nomes = {n.upper(): n for n in z.namelist()}
        alvo_itens = next((n for k, n in nomes.items() if k.startswith("ITENS")), None)
        alvo_contratos = next((n for k, n in nomes.items() if k == "CONTRATOS.CSV"), None)
        if not alvo_itens or not alvo_contratos:
            raise SystemExit(f"zip sem ITENS_CONTRATOS.CSV ou CONTRATOS.CSV: {list(nomes.values())}")
        itens = list(csv.DictReader(io.StringIO(z.read(alvo_itens).decode("latin-1")), delimiter=";"))
        contratos = list(csv.DictReader(io.StringIO(z.read(alvo_contratos).decode("latin-1")), delimiter=";"))
    return itens, contratos


def imprime(r: dict) -> None:
    def brl(v: float, casas: int = 2) -> str:
        return "R$ " + f"{v:,.{casas}f}".replace(",", "X").replace(".", ",").replace("X", ".")

    print(f"contratações com item: {r['contratacoes_com_item']:,} de {r['contratacoes']:,}"
          .replace(",", "."))
    print(f"valor coberto: {brl(r['valor_com_item']/1e9)} bi de {brl(r['valor_total']/1e9)} bi"
          f" ({100*r['valor_com_item']/max(r['valor_total'],1):.1f}%)")
    print(f"itens de material: {r['itens_material']:,} de {r['itens']:,}"
          f" ({100*r['itens_material']/max(r['itens'],1):.1f}% das linhas),"
          f" {brl(r['valor_material']/1e9)} bi de {brl(r['valor_itens']/1e9)} bi"
          f" ({100*r['valor_material']/max(r['valor_itens'],1):.1f}% do valor)".replace(",", "."))
    print(f"\nitens de material >= {r['razao_min']:.0f}x a mediana, com {r['min_compras']}+ compras no ano:"
          f" {len(r['achados']):,}".replace(",", "."))
    print(f"  erro de digitação (quantidade 1 ou preço unitário > R$ 100 mil): {r['digitacao']}")
    print(f"  razão perto de potência de 10 (embalagem): {r['embalagem']} "
          f"({100*r['embalagem']/max(len(r['achados']),1):.1f}%)")
    print(f"  restante: {len(r['resto']):,}".replace(",", "."))
    print(f"\nexcesso sobre a mediana, somado sem filtro: {brl(r['excesso'])}")
    print("  (número ficcional enquanto a embalagem não for normalizada: não publicar)")
    if r["resto"]:
        print("\nmaiores razões do restante:")
        for a in r["resto"][:8]:
            print(f"  {a['razao']:7.1f}x | qtd {a['qtde']:>9.0f} | {brl(a['vl_unit']):>14}"
                  f" | mediana {brl(a['mediana']):>9} | {a['item'].get('Item','')[:52]}")


def main(argv: list[str] | None = None) -> int:
    p = argparse.ArgumentParser(description="Mede o preço por item do SIGA (sem banco).")
    p.add_argument("--medir", action="store_true", help="roda a medição e imprime o resultado")
    p.add_argument("--zip", default="dados/CONTRATOS.zip", help="zip do SIGA com os dois CSVs")
    p.add_argument("--min-compras", type=int, default=5, help="compras mínimas do mesmo item no ano")
    p.add_argument("--razao", type=float, default=3.0, help="razão mínima sobre a mediana")
    a = p.parse_args(argv)
    if not a.medir:
        p.error("use --medir")
    caminho = Path(a.zip)
    if not caminho.is_file():
        print(f"zip não encontrado: {caminho}", file=sys.stderr)
        return 2
    itens, contratos = le_zip(caminho)
    imprime(analisar(itens, contratos, a.min_compras, a.razao))
    return 0


if __name__ == "__main__":
    sys.exit(main())
