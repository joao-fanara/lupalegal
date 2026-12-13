#!/usr/bin/env python3
"""Mantém docs/fluxos/versoes.json sem trabalho manual.

    python tools/versoes_logica.py "o que mudou, numa frase" [--origem falso_positivo|lacuna|decisao_usuario|calibragem]

Lê de app/Empresas.php o marcador regras-fp-N e os pesos, e grava (ou atualiza, se a versão já existe) a entrada:
data de hoje, pesos em vigor e os fatores cujo peso mudou em relação à versão anterior. Commit, referências,
medição e retrato podem ser completados depois, à mão ou não: o teste só exige a entrada e os pesos.
"""
from __future__ import annotations

import json
import re
import sys
from datetime import date
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
DIARIO = RAIZ / "docs" / "fluxos" / "versoes.json"
ORIGENS = ("falso_positivo", "lacuna", "decisao_usuario", "calibragem")


def do_codigo(texto: str) -> tuple[str, dict]:
    versao = re.search(r"'(regras-fp-\d+)'\s*,", texto[texto.index("function versaoRiscos"):]).group(1)

    def pesos(constante):
        bloco = re.search(r"const " + constante + r" = \[(.*?)\n    \];", texto, re.S)
        return {k: int(p) for k, p in re.findall(r"^\s{8}'([a-z0-9_]+)'\s*=>\s*\[(\d+)\s*,", bloco.group(1), re.M)}
    return versao, {"empresa": pesos("PESOS"), "contrato": pesos("PESOS_CONTRATO")}


def mudaram(antes: dict | None, agora: dict) -> list[str]:
    if not antes:
        return []
    return sorted({f for alvo in agora for f in set(agora[alvo]) | set(antes.get(alvo, {}))
                   if agora[alvo].get(f) != antes.get(alvo, {}).get(f)})


def registrar(diario: dict, versao: str, pesos: dict, mudanca: str, origem: str, hoje: str) -> dict:
    lista = diario["versoes"]
    anterior = next((v.get("pesos") for v in reversed(lista) if v["versao"] != versao and v.get("pesos")), None)
    entrada = next((v for v in lista if v["versao"] == versao), None)
    if entrada is None:
        entrada = {"versao": versao, "data": hoje, "commit": None, "origem": [origem], "referencias": [], "fatores": [],
                   "mudanca": mudanca, "medicao": None, "retrato": None}
        lista.append(entrada)
    else:
        entrada["mudanca"] = mudanca or entrada["mudanca"]
    entrada["fatores"] = sorted(set(entrada["fatores"]) | set(mudaram(anterior, pesos)))
    entrada["pesos"] = pesos
    return entrada


def main(a: list[str]) -> int:
    if not a or a[0].startswith("-"):
        sys.exit(__doc__)
    origem = a[a.index("--origem") + 1] if "--origem" in a else "decisao_usuario"
    if origem not in ORIGENS:
        sys.exit(__doc__)
    versao, pesos = do_codigo((RAIZ / "app" / "Empresas.php").read_text(encoding="utf-8"))
    diario = json.loads(DIARIO.read_text(encoding="utf-8"))
    e = registrar(diario, versao, pesos, a[0], origem, date.today().isoformat())
    DIARIO.write_text(json.dumps(diario, ensure_ascii=False, indent=1) + "\n", encoding="utf-8", newline="\n")
    print(f"{e['versao']}: fatores {e['fatores'] or 'sem peso alterado'}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main(sys.argv[1:]))
