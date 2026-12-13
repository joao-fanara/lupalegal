"""Cruza o inventário do DOERJ com o XLSX público da SEPLAG."""

from __future__ import annotations

import argparse
import json
import re
from collections import defaultdict
from dataclasses import dataclass
from datetime import date, datetime
from pathlib import Path


@dataclass(frozen=True)
class Referencia:
    linha: int
    edicao: str | None
    id_ioerj: str | None


def id_materia(valor):
    if isinstance(valor, (str, int)) and re.fullmatch(r"[1-9][0-9]{5,9}", str(valor).strip()):
        return str(valor).strip()
    return None


def data_edicao(valor):
    if isinstance(valor, datetime):
        valor = valor.date()
    if isinstance(valor, str) and re.fullmatch(r"[0-9]{2}/[0-9]{2}/[0-9]{4}", valor.strip()):
        try:
            valor = datetime.strptime(valor.strip(), "%d/%m/%Y").date()
        except ValueError:
            return None
    if isinstance(valor, date) and valor.year >= 1975:
        return valor.isoformat()
    return None


def ler_referencias(caminho):
    from openpyxl import load_workbook

    planilha = load_workbook(caminho, read_only=True, data_only=True)
    indice = defaultdict(list)
    try:
        for tipo, aba, inicio, coluna_numero in (
            ("ordinaria", "LEIS ", 2, 0),
            ("complementar", "LEI COMPLEMENTAR", 3, 1),
        ):
            for linha, valores in enumerate(
                planilha[aba].iter_rows(min_row=inicio, values_only=True), inicio
            ):
                numero, data, identificador = valores[coluna_numero:coluna_numero + 3]
                if type(numero) is int and numero > 0:
                    # A aba de complementares mistura data da lei e da edição.
                    edicao = data_edicao(data) if tipo == "ordinaria" else None
                    indice[tipo, numero].append(Referencia(linha, edicao, id_materia(identificador)))
    finally:
        planilha.close()
    return indice


def conciliar(publicacao, indice):
    candidatos = indice.get((publicacao["tipo"], publicacao["numero"]), ())
    id_publicado = id_materia(publicacao.get("id_ioerj"))
    por_id = [ref for ref in candidatos if id_publicado and ref.id_ioerj == id_publicado]
    por_data = [
        ref for ref in candidatos
        if ref.edicao == publicacao["edicao"] and (not ref.id_ioerj or not id_publicado)
    ]
    for situacao, referencias in (
        ("id", por_id), ("data", por_data), ("revisar", candidatos), ("sem_registro", ())
    ):
        if referencias or situacao == "sem_registro":
            return {
                **publicacao,
                "situacao_seplag": situacao,
                "linhas_seplag": [ref.linha for ref in referencias],
            }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("planilha", type=Path)
    parser.add_argument("inventario", type=Path)
    args = parser.parse_args()
    try:
        indice = ler_referencias(args.planilha)
    except ModuleNotFoundError as erro:
        if erro.name != "openpyxl":
            raise
        parser.error("instale openpyxl para ler a planilha pública")
    with args.inventario.open(encoding="utf-8-sig") as linhas:
        for linha in linhas:
            print(json.dumps(conciliar(json.loads(linha), indice)))


if __name__ == "__main__":
    main()
