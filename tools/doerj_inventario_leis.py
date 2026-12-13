"""Inventaria publicações de leis estaduais nos JSONL extraídos do DOERJ."""

import argparse
import json
import re
from pathlib import Path


EDICAO = re.compile(r"^(\d{4}-\d{2}-\d{2})-(parte-i{1,2})-.+\.jsonl$")
CABECALHO = re.compile(
    r"^(?:\*\s*)?LEI\s+(?:(COMPLEMENTAR)\s+)?N[.\sº°o]*\s+(\d[\d.]*)\s+DE\s+"
    r"\d{1,2}\s+DE\s+[A-ZÇ]+\s+DE\s+(\d{4})\b",
    re.IGNORECASE,
)
ARTIGO = re.compile(r"(?im)^\s*Art\.?\s*1\s*[º°.]")
FECHO = re.compile(r"(?im)^\s*Rio de Janeiro,\s*\d{1,2}\s+de\s+")
RAZOES_DE_VETO = re.compile(r"(?im)^\s*RAZÕES\s+(?:DE|DO)\s+VETO\b")
NOTA_DE_REPUBLICACAO = re.compile(r"(?im)^\s*\*?\s*Republicad[oa]\b")


def inventariar(raiz: Path):
    for arquivo in sorted(raiz.glob("*.jsonl")):
        edicao = EDICAO.fullmatch(arquivo.name)
        if not edicao:
            continue
        with arquivo.open(encoding="utf-8") as linhas:
            for linha in linhas:
                registro = json.loads(linha)
                texto = (registro.get("texto") or "").lstrip()
                cabecalho = CABECALHO.match(texto)
                if not cabecalho:
                    continue
                especie, numero, ano = cabecalho.groups()
                artigo = ARTIGO.search(texto, cabecalho.end())
                yield {
                    "tipo": "complementar" if especie else "ordinaria",
                    "numero": int(numero.replace(".", "")),
                    "ano": int(ano),
                    "cabecalho_lei": " ".join(cabecalho[0].split()),
                    "edicao": edicao[1],
                    "caderno": edicao[2],
                    "arquivo": arquivo.name,
                    "pagina": registro.get("pagina"),
                    "id_ioerj": registro.get("id_ioerj"),
                    "tem_artigo_e_fecho": bool(artigo and FECHO.search(texto, artigo.end())),
                    "tem_razoes_de_veto": bool(RAZOES_DE_VETO.search(texto, cabecalho.end())),
                    "tem_nota_de_republicacao": bool(NOTA_DE_REPUBLICACAO.search(texto, cabecalho.end())),
                }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("raiz", type=Path, help="Diretório com os JSONL das edições extraídas")
    args = parser.parse_args()
    if not args.raiz.is_dir():
        parser.error(f"diretório inexistente: {args.raiz}")
    for registro in inventariar(args.raiz):
        print(json.dumps(registro))


if __name__ == "__main__":
    main()
