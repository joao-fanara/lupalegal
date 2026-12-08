"""Confere o catálogo de regras dos fluxogramas (docs/fluxos/regras.json) contra o código.

Cada regra aponta um trecho literal do código (`ancora`), procurado a partir da função `simbolo` (ou no arquivo inteiro,
quando `simbolo` é null; aí o trecho tem de ser único). O número da linha é derivado, nunca digitado à mão.

    python tools/conferir_fluxos.py              # confere; sai com 1 se um trecho sumiu ou se uma linha está desatualizada
    python tools/conferir_fluxos.py --atualizar  # regrava as linhas em regras.json (trechos sumidos continuam erro)

Trecho sumido quer dizer que a regra mudou no código: reveja o fluxograma e a regra no catálogo antes de trocar a âncora.
"""
from __future__ import annotations

import argparse
import json
import re
import sys
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
CATALOGO = RAIZ / "docs" / "fluxos" / "regras.json"


def localizar(regra: dict, raiz: Path = RAIZ) -> tuple[int | None, str | None]:
    """Linha (1-based) da âncora da regra, ou (None, motivo)."""
    caminho = raiz / regra["arquivo"]
    if not caminho.is_file():
        return None, f"arquivo {regra['arquivo']} não existe"
    texto = caminho.read_text(encoding="utf-8")
    inicio = 0
    simbolo = regra.get("simbolo")
    if simbolo:
        m = re.search(r"\b(?:function|def)\s+" + re.escape(simbolo) + r"\s*\(", texto)
        if not m:
            return None, f"função {simbolo} não encontrada em {regra['arquivo']}"
        inicio = m.start()
    pos = texto.find(regra["ancora"], inicio)
    if pos < 0:
        onde = f"depois de {simbolo}" if simbolo else "no arquivo"
        return None, f"trecho não encontrado {onde}: {regra['ancora']!r}"
    if not simbolo and texto.find(regra["ancora"], pos + 1) >= 0:
        return None, f"trecho repetido em {regra['arquivo']}; informe o simbolo: {regra['ancora']!r}"
    return texto.count("\n", 0, pos) + 1, None


def conferir(regras: list[dict], raiz: Path = RAIZ) -> tuple[list[str], list[str], list[dict]]:
    """[erros], [linhas desatualizadas], regras com a linha atual."""
    erros, desatualizadas, saida, vistos = [], [], [], set()
    for regra in regras:
        if regra["id"] in vistos:
            erros.append(f"{regra['id']}: id repetido")
        vistos.add(regra["id"])
        linha, motivo = localizar(regra, raiz)
        if motivo:
            erros.append(f"{regra['id']}: {motivo}")
        elif linha != regra.get("linha"):
            desatualizadas.append(f"{regra['id']}: {regra['arquivo']} linha {regra.get('linha')} -> {linha}")
        saida.append({**regra, "linha": linha if linha is not None else regra.get("linha")})
    return erros, desatualizadas, saida


def main(argv=None) -> int:
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument("--atualizar", action="store_true", help="regrava as linhas em regras.json")
    args = p.parse_args(argv)
    regras = json.loads(CATALOGO.read_text(encoding="utf-8"))
    erros, desatualizadas, saida = conferir(regras)
    if args.atualizar and desatualizadas:
        CATALOGO.write_text(json.dumps(saida, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
        print(f"{len(desatualizadas)} linha(s) atualizada(s) em {CATALOGO.relative_to(RAIZ)}")
        desatualizadas = []
    for e in erros:
        print("ERRO", e)
    for d in desatualizadas:
        print("LINHA", d)
    if not erros and not desatualizadas:
        print(f"{len(regras)} regras conferidas com o código")
    return 1 if erros or desatualizadas else 0


if __name__ == "__main__":
    sys.exit(main())
