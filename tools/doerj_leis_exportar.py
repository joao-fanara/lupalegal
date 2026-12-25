"""Gera a exportação versionada do acervo de leis para o Lupa Legal.

    python tools/doerj_leis_exportar.py
    python tools/doerj_leis_exportar.py --saida outputs/leis

Lê `app/dados/leis/` (índice + texto por ano) e grava `leis.jsonl.gz` com uma
linha por lei e `manifesto.json` com o formato, a data, as contagens, o tamanho
e o sha256. Também copia os dois para `public/dados/`, para o consumidor baixar
em `https://doerj.rio/dados/leis.jsonl.gz`.

O consumidor importa de modo idempotente pela `chave` (jurisdição, tipo, número
e ano) e pela `versao.hash`; o manifesto permite recusar um lote truncado. Lei
sem texto sai com `texto: null` e `fonte: "SEPLAG"`; o consumidor não deve
tratar isso como íntegra.
"""

from __future__ import annotations

import argparse
import gzip
import hashlib
import json
from datetime import date
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
CATALOGO = RAIZ / "app" / "dados" / "leis"
PUBLICO = RAIZ / "public" / "dados"
FORMATO = "doerj-leis/1"


class SaidaPublicaInvalida(ValueError):
    """Destino incompatível com o modo de exportação privada."""


def _textos(ano: int) -> dict:
    arquivo = CATALOGO / "texto" / f"{ano}.json"
    if not arquivo.is_file():
        return {}
    return json.loads(arquivo.read_text(encoding="utf-8"))


def _linha(lei: dict, texto: str | None, observado: str, dispositivos: list[dict] | None = None) -> dict:
    fonte = {"tipo": "SEPLAG"} if lei.get("fonte") == "SEPLAG" else {
        "tipo": "DOERJ",
        "edicao": lei["edicao"],
        "pagina": lei["pagina"],
        "materia": lei["materia"],
        "pdf": lei["pdf"],
    }
    linha = {
        "chave": {
            "jurisdicao": "RJ", "tipo": lei["tipo"],
            "numero": lei["numero"], "ano": lei["ano"],
        },
        "id": lei["id"],
        "titulo": lei["titulo"],
        "ementa": lei["ementa"],
        "datas": {"lei": lei.get("data_ato"), "publicacao": lei["edicao"]},
        "fonte": fonte,
        "alerj": lei.get("alerj"),
        "versao": {
            "hash": hashlib.sha256(texto.encode("utf-8")).hexdigest() if texto else None,
            "observado_em": observado,
        },
        "texto": texto,
        "dispositivos": dispositivos or [],
        "relacoes": [
            {
                "sentido": r["sentido"],
                "alvo": {
                    "tipo": r["tipo_alvo"], "numero": r["numero_alvo"],
                    "ano": r["ano_alvo"],
                },
                "rotulo": r["alvo"],
                "dispositivo": r["dispositivo"],
                "artigo": r["artigo"],
                "trecho": r["trecho"],
            }
            for r in lei.get("relacoes", [])
        ],
    }
    if lei.get("nota_republicacao"):
        linha["nota_republicacao"] = lei["nota_republicacao"]
    return linha


def exportar(saida: Path | None = None, publico: Path | None = None, *, copiar_publico: bool = True) -> dict:
    saida = saida or (RAIZ / "outputs" / "leis")
    if not copiar_publico:
        # Verifica primeiro o nome lexical: public/alias pode resolver fora de
        # public e ainda ser servido por esse alias. Não aceitar ".." nem
        # componentes symlink no modo privado. Ambiente deve ser confiável
        # (não protege troca hostil de diretórios depois destas verificações).
        lexical = saida.absolute()
        proibidos = [RAIZ / "public", PUBLICO]
        if publico is not None:
            proibidos.append(publico)
        if (".." in lexical.parts
                or any(lexical.is_relative_to(p.absolute()) for p in proibidos)):
            raise SaidaPublicaInvalida("--sem-publico exige uma saída fora da área pública")
        if any(p.is_symlink() for p in (lexical, *lexical.parents)):
            raise SaidaPublicaInvalida("--sem-publico não aceita componentes symlink no destino")
        destino = lexical.resolve()
        if any(destino.is_relative_to(p.resolve()) for p in proibidos):
            raise SaidaPublicaInvalida("--sem-publico exige uma saída fora da área pública")
        # Exige diretório genuinamente novo: nenhum arquivo prévio, inclusive
        # symlink/hardlink de folhas. Aberturas exclusivas reforçam a garantia.
        try:
            saida.mkdir(parents=True, exist_ok=False)
        except FileExistsError as erro:
            raise SaidaPublicaInvalida("--sem-publico exige diretório de saída novo") from erro
        publico = None
    else:
        publico = publico or PUBLICO
        saida.mkdir(parents=True, exist_ok=True)
    dados = json.loads((CATALOGO / "indice.json").read_text(encoding="utf-8"))
    observado = dados["meta"]["gerado_em"]
    destino = saida / "leis.jsonl.gz"
    total = com_texto = com_relacoes = 0
    cache: dict[int, dict] = {}
    try:
        fluxo = gzip.open(destino, "wt" if copiar_publico else "xt", encoding="utf-8", newline="\n")
    except FileExistsError as erro:
        if copiar_publico:
            raise
        raise SaidaPublicaInvalida("arquivo de saída já existe; use novo diretório privado") from erro
    with fluxo as arquivo:
        for lei in dados["leis"]:
            texto = None
            dispositivos = []
            if lei["texto_chars"] > 0:
                if lei["ano"] not in cache:
                    cache[lei["ano"]] = _textos(lei["ano"])
                entrada = cache[lei["ano"]].get(lei["id"]) or {}
                texto = entrada.get("texto") or None
                dispositivos = entrada.get("dispositivos") or []
            arquivo.write(json.dumps(
                _linha(lei, texto, observado, dispositivos), ensure_ascii=False) + "\n")
            total += 1
            com_texto += texto is not None
            com_relacoes += bool(lei.get("relacoes"))
    bruto = destino.read_bytes()
    manifesto = {
        "formato": FORMATO,
        "gerado_em": date.today().isoformat(),
        "observado_em": observado,
        "arquivo": "leis.jsonl.gz",
        "sha256": hashlib.sha256(bruto).hexdigest(),
        "bytes": len(bruto),
        "total": total,
        "com_texto": com_texto,
        "com_relacoes": com_relacoes,
    }
    manifesto_texto = json.dumps(manifesto, ensure_ascii=False, indent=2) + "\n"
    if copiar_publico:
        (saida / "manifesto.json").write_text(manifesto_texto, encoding="utf-8")
    else:
        try:
            with (saida / "manifesto.json").open("x", encoding="utf-8") as arquivo:
                arquivo.write(manifesto_texto)
        except FileExistsError as erro:
            raise SaidaPublicaInvalida("arquivo de saída já existe; use novo diretório privado") from erro
    if publico is not None:
        publico.mkdir(parents=True, exist_ok=True)
        (publico / "leis.jsonl.gz").write_bytes(bruto)
        (publico / "manifesto.json").write_text(
            json.dumps(manifesto, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    return manifesto


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--saida", type=Path)
    p.add_argument("--sem-publico", action="store_true", help="exporta exclusivamente para diretório de saída novo e privado")
    o = p.parse_args()
    try:
        resultado = exportar(o.saida, PUBLICO, copiar_publico=not o.sem_publico)
    except SaidaPublicaInvalida as erro:
        p.error(str(erro))
    print(json.dumps(resultado, ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
