#!/usr/bin/env python3
"""Atualiza os benefícios fiscais. Use --verificar para validar sem gravar."""
from __future__ import annotations

import argparse
import json
import sys
from datetime import datetime
from pathlib import Path
from tempfile import TemporaryDirectory

try:
    from . import codin_cppde, sefaz_beneficios
    from .doerj_prazos import ligar
except ImportError:
    import codin_cppde
    import sefaz_beneficios
    from doerj_prazos import ligar


TABELAS = {"sefaz": "beneficio_fiscal", "codin": "beneficio_cppde"}


def conferir_fotografia(linhas: list[dict], anteriores: set[str]) -> list[dict]:
    por_chave: dict[str, dict] = {}
    for linha in linhas:
        existente = por_chave.setdefault(linha["chave"], linha)
        if existente != linha:
            raise ValueError("registros diferentes compartilham uma chave")
    if not por_chave:
        raise ValueError("fotografia vazia")
    faltantes = len(anteriores - por_chave.keys())
    if faltantes * 10 > len(anteriores):
        raise ValueError(f"{faltantes} de {len(anteriores)} registros presentes sumiram, acima de 10%")
    return list(por_chave.values())


def atualizar(fonte: str, trabalho: Path, verificar: bool, arquivo: Path | None) -> None:
    if fonte == "sefaz":
        conteudo = json.load(sys.stdin) if arquivo == Path('-') else None
        if arquivo and conteudo is None:
            conteudo = json.loads(arquivo.read_text(encoding="utf-8"))
        registros = (sefaz_beneficios._extrair_registros(conteudo)
                     if arquivo else sefaz_beneficios.baixar_http())
        linhas, ignoradas = sefaz_beneficios.parse_registros(registros)
    else:
        with TemporaryDirectory(dir=trabalho) as pasta:
            linhas, ignoradas = codin_cppde.ler_planilha(codin_cppde.baixar(str(Path(pasta) / "cppde.xlsx")))
    conexao = ligar()
    try:
        with conexao.cursor() as cursor:
            cursor.execute("SELECT chave FROM " + TABELAS[fonte] + " WHERE presente=1 FOR UPDATE")
            anteriores = {linha[0] for linha in cursor.fetchall()}
        linhas = conferir_fotografia(linhas, anteriores)
        if fonte == "codin":
            codin_cppde.ligar_linhas(conexao, linhas)
        if not verificar:
            agora = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
            if fonte == "sefaz":
                sefaz_beneficios.carregar(conexao, linhas, agora)
            else:
                print(f"{fonte}: ligações {codin_cppde.carregar(conexao, linhas, agora)}")
        print(f"{fonte}: {len(linhas)} linhas {'validadas' if verificar else 'gravadas'}, {ignoradas} ignoradas")
    finally:
        conexao.close()


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--trabalho", type=Path, default=Path.home() / "doerj-var")
    parser.add_argument("--fonte", choices=TABELAS)
    parser.add_argument("--arquivo", type=Path, help="JSON da coleta pelo navegador, ou - para stdin")
    parser.add_argument("--verificar", action="store_true")
    args = parser.parse_args(argv)
    if args.arquivo and args.fonte != "sefaz":
        parser.error("--arquivo exige --fonte sefaz")
    args.trabalho.mkdir(parents=True, exist_ok=True)
    falhou = False
    for fonte in (args.fonte,) if args.fonte else TABELAS:
        try:
            atualizar(fonte, args.trabalho, args.verificar, args.arquivo)
        except Exception as erro:
            falhou = True
            print(f"{fonte}: falha na atualização. Dados anteriores preservados. {erro}", file=sys.stderr)
    return int(falhou)


if __name__ == "__main__":
    raise SystemExit(main())
