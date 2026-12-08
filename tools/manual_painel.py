#!/usr/bin/env python3
"""Gera app/dados/manual-painel.html a partir de docs/manual-painel.md (a fonte oficial do manual do painel).

    python tools/manual_painel.py             grava o HTML
    python tools/manual_painel.py --verificar não grava; sai com 1 se o HTML gravado estiver desatualizado

Só stdlib + markdown (Python-Markdown). Saída determinística, finais de linha LF. Regra de manutenção: AGENTS.md.
"""
import argparse
import html
import re
import sys
from pathlib import Path

import markdown

RAIZ = Path(__file__).resolve().parent.parent
FONTE = RAIZ / "docs" / "manual-painel.md"
DESTINO = RAIZ / "app" / "dados" / "manual-painel.html"
CABECALHO = ("<!-- Arquivo GERADO por tools/manual_painel.py a partir de docs/manual-painel.md. "
             "Não edite à mão: altere o markdown e rode python tools/manual_painel.py. -->\n")


def sumario(tokens):
    """<nav> com as Partes (h1) e os capítulos (h2); o primeiro h1 é o título da página e fica de fora."""
    def li(t, filhos=""):
        return f'<li><a href="#{t["id"]}">{html.escape(t["name"], quote=False)}</a>{filhos}</li>'
    itens = []
    for h1 in tokens[0]["children"] if len(tokens) == 1 else tokens[1:]:
        capitulos = "".join(li(c) for c in h1["children"] if c["level"] == 2)
        itens.append(li(h1, f"<ul>{capitulos}</ul>" if capitulos else ""))
    return f'<nav class="manual__sumario" aria-label="Sumário do manual"><h2 class="manual__sumario-titulo">Sumário</h2><ul>{"".join(itens)}</ul></nav>\n'


def gerar():
    texto = FONTE.read_text(encoding="utf-8").replace("\r\n", "\n")
    texto = re.sub(r"\A\s*<!--.*?-->\s*", "", texto, count=1, flags=re.S)
    md = markdown.Markdown(extensions=["tables", "toc"], extension_configs={"toc": {"toc_depth": "1-2"}})
    corpo = md.convert(texto)
    corpo = re.sub(r"\A\s*<h1[^>]*>.*?</h1>\s*", "", corpo, count=1, flags=re.S)
    corpo = re.sub(r'<a (href="https?://[^"]*")', r'<a \1 rel="noopener noreferrer" target="_blank"', corpo)
    corpo = corpo.replace("<table>", '<div class="tabela-rolagem" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela">')
    corpo = corpo.replace("</table>", "</table></div>")
    corpo = corpo.replace("<img ", '<img loading="lazy" ')
    # A CSP do painel bloqueia style="": o alinhamento das colunas vira classe.
    corpo = re.sub(r'<(t[hd]) style="text-align: (left|right|center);?"', r'<\1 class="alinha-\2"', corpo)
    saida = CABECALHO + sumario(md.toc_tokens) + corpo.strip() + "\n"
    if re.search(r"\sstyle\s*=", saida):
        sys.exit("O HTML gerado tem style=\"\" (a CSP do painel bloqueia); corrija o markdown ou o gerador.")
    return saida


def main():
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument("--verificar", action="store_true", help="não grava; sai com 1 se o HTML gravado difere do gerado")
    args = ap.parse_args()
    saida = gerar()
    if args.verificar:
        atual = DESTINO.read_bytes().decode("utf-8").replace("\r\n", "\n") if DESTINO.exists() else None
        if atual != saida:
            print(f"{DESTINO.relative_to(RAIZ)} está desatualizado em relação a {FONTE.relative_to(RAIZ)}. "
                  "Rode: python tools/manual_painel.py", file=sys.stderr)
            return 1
        print("manual-painel.html em dia")
        return 0
    DESTINO.write_bytes(saida.encode("utf-8"))
    print(f"gravado {DESTINO.relative_to(RAIZ)} ({len(saida)} caracteres)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
