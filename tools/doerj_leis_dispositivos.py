"""Dispositivos de uma lei: artigo, parágrafo, inciso e alínea com caminho estável.

Ideia aproveitada do projeto Lean Brazilian Civil Code: cada unidade abaixo do
artigo tem identidade própria (caminho, rótulo e posição), em vez de o portal
guardar só o texto corrido. Aqui a unidade é uma estrutura leve — o texto
continua no bundle do ano — e serve para âncora, índice de artigos, conferência
das relações e exportação.

    python tools/doerj_leis_dispositivos.py --lei ordinaria-11182-2026

O caminho é estável e legível: `art-2`, `art-2-par-1`, `art-2-inciso-i`,
`art-2-par-1-inciso-ii-alinea-a`. Não há status: o portal não infere vigência.
"""

from __future__ import annotations

import argparse
import json
import re
import sys
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]

ARTIGO = re.compile(
    r"(?m)^[ \t]*(Art(?:igo)?\.?\s*(\d{1,4}(?:\.\d{3})*)[º°o]?(?:-([A-Za-z]))?)")
PARAGRAFO = re.compile(
    r"(?m)^[ \t]*((?:§\s*\d{1,3}[º°o]?)|(?:Parágrafo\s+único))")
INCISO = re.compile(r"(?m)^[ \t]*([IVXLCDM]{1,7})\s*[-–—.)]\s")
ALINEA = re.compile(r"(?m)^[ \t]*([a-z])\s*[)\.\-]\s")

TIPO_DE = (("artigo", ARTIGO), ("paragrafo", PARAGRAFO), ("inciso", INCISO), ("alinea", ALINEA))


def _limpar(rotulo: str) -> str:
    return re.sub(r"\s+", " ", rotulo).strip()


def dispositivos(texto: str) -> list[dict]:
    """As unidades na ordem do texto, com caminho, rótulo e posição."""
    achados = []
    for tipo, padrao in TIPO_DE:
        for m in padrao.finditer(texto):
            achados.append((m.start(), tipo, m))
    achados.sort(key=lambda a: a[0])

    saida: list[dict] = []
    artigo = paragrafo = inciso = None
    for i, (inicio, tipo, m) in enumerate(achados):
        rotulo = _limpar(m.group(1))
        caminho = None
        if tipo == "artigo":
            numero = re.sub(r"\.", "", m.group(2))
            sufixo = f"-{m.group(3).lower()}" if m.group(3) else ""
            artigo, paragrafo, inciso = f"art-{numero}{sufixo}", None, None
            caminho = artigo
        elif tipo == "paragrafo":
            if artigo is None:
                continue
            if "único" in rotulo.lower():
                paragrafo, inciso = "par-unico", None
            else:
                numero = re.search(r"\d+", rotulo)
                if not numero:
                    continue
                paragrafo, inciso = f"par-{numero.group(0)}", None
            caminho = f"{artigo}-{paragrafo}"
        elif tipo == "inciso":
            if artigo is None:
                continue
            inciso = m.group(1).lower()
            base = f"{artigo}-{paragrafo}" if paragrafo else artigo
            caminho = f"{base}-inciso-{inciso}"
        else:  # alínea
            if artigo is None:
                continue
            base = f"{artigo}-{paragrafo}" if paragrafo else artigo
            if inciso:
                base = f"{base}-inciso-{inciso}"
            caminho = f"{base}-alinea-{m.group(1)}"
        if not caminho:
            continue
        # O artigo vai até o próximo artigo; as demais unidades, até a próxima
        # unidade de qualquer tipo (o texto de uma alínea não engole o inciso).
        if tipo == "artigo":
            fim = next((a[0] for a in achados[i + 1:] if a[1] == "artigo"), len(texto))
        else:
            fim = achados[i + 1][0] if i + 1 < len(achados) else len(texto)
        saida.append({
            "caminho": caminho, "tipo": tipo, "rotulo": rotulo,
            "inicio": inicio, "fim": fim,
        })
    return saida


def _lei(lei_id: str) -> dict:
    indice = json.loads((RAIZ / "app" / "dados" / "leis" / "indice.json").read_text(encoding="utf-8"))
    lei = next((x for x in indice["leis"] if x["id"] == lei_id), None)
    if lei is None:
        raise SystemExit(f"lei não encontrada: {lei_id}")
    bundle = json.loads((RAIZ / "app" / "dados" / "leis" / "texto" / f"{lei['ano']}.json").read_text(encoding="utf-8"))
    texto = (bundle.get(lei_id) or {}).get("texto") or ""
    return {"lei": lei, "texto": texto, "dispositivos": dispositivos(texto)}


def autoteste() -> int:
    texto = (
        "O GOVERNADOR DO ESTADO DO RIO DE JANEIRO\n"
        "Art. 1º Esta lei institui o programa.\n"
        "Parágrafo único. Aplica-se a todos.\n"
        "Art. 2º Para os fins desta lei:\n"
        "I - considera-se programa o conjunto de ações;\n"
        "a) a primeira ação;\n"
        "b) a segunda ação;\n"
        "II - considera-se beneficiário a pessoa atendida.\n"
        "§ 1º O órgão gestor definirá os critérios.\n"
        "§ 2º Revogam-se as disposições em contrário.\n"
        "Art. 3º-A Esta lei entra em vigor na data de sua publicação.\n"
    )
    unidades = dispositivos(texto)
    caminhos = [u["caminho"] for u in unidades]
    esperado = [
        "art-1", "art-1-par-unico", "art-2", "art-2-inciso-i",
        "art-2-inciso-i-alinea-a", "art-2-inciso-i-alinea-b",
        "art-2-inciso-ii", "art-2-par-1", "art-2-par-2", "art-3-a",
    ]
    if caminhos != esperado:
        print("autoteste: caminhos divergentes", caminhos)
        return 1
    artigo2 = next(u for u in unidades if u["caminho"] == "art-2")
    artigo3 = next(u for u in unidades if u["caminho"] == "art-3-a")
    if artigo2["fim"] != artigo3["inicio"]:
        print("autoteste: fim do artigo 2 não para no artigo 3")
        return 1
    print("autoteste: tudo certo")
    return 0


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--lei", help="id da lei, como ordinaria-11182-2026")
    p.add_argument("--autoteste", action="store_true")
    o = p.parse_args()
    if o.autoteste:
        return autoteste()
    if not o.lei:
        p.error("informe --lei ou --autoteste")
    dados = _lei(o.lei)
    print(json.dumps({"lei": dados["lei"]["id"], "dispositivos": dados["dispositivos"]},
                     ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    sys.exit(main())
