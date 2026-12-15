#!/usr/bin/env python3
"""Baixa e carrega as duas bases públicas de benefícios fiscais, para o cron.

    python tools/doerj_beneficios.py --trabalho PASTA

Roda `sefaz_beneficios.py` e `codin_cppde.py`, cada um em duas etapas (`--baixar` e `--carregar`). Se uma fonte
falhar, o aviso vai para a saída de erro, os dados anteriores ficam e a outra fonte continua; o processo sai com 0
para não derrubar o cron. A SEFAZ-RJ pode exigir navegador a partir do servidor; nesse caso a carga periódica daquela
fonte continua dependendo de execução local com `--navegador`.
"""
from __future__ import annotations

import argparse
import subprocess
import sys
from pathlib import Path

FONTES = (
    ("sefaz_beneficios.py", "sefaz-beneficios.json"),
    ("codin_cppde.py", "cppde.xlsx"),
)


def main(argv: list[str] | None = None) -> int:
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument("--trabalho", type=Path, default=Path.home() / "doerj-var",
                   help="pasta de trabalho dos arquivos baixados")
    a = p.parse_args(argv)
    a.trabalho.mkdir(parents=True, exist_ok=True)
    ferramentas = Path(__file__).resolve().parent
    for nome, arquivo in FONTES:
        destino = a.trabalho / arquivo
        try:
            subprocess.run([sys.executable, str(ferramentas / nome), "--baixar", str(destino)], check=True)
            subprocess.run([sys.executable, str(ferramentas / nome), "--carregar", str(destino)], check=True)
        except Exception as e:
            print(f"AVISO: {nome} falhou; dados anteriores mantidos: {e}", file=sys.stderr)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
