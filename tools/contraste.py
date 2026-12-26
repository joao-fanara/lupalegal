"""Confere o contraste das combinações de cor que a tela usa de verdade.

    python tools/contraste.py

Lê os tokens do `public/assets/css/base.css` e mede cada par contra a WCAG 2.1.
Falha com código de saída 1 quando algum par reprova.


POR QUE ISTO É UM TESTE, E NÃO UMA CONFERÊNCIA DE UMA VEZ

Contraste é o tipo de coisa que passa no dia em que se escreve e quebra seis
meses depois, quando alguém clareia um token "só um pouquinho" para a tela ficar
mais leve. Ninguém percebe, porque quem escolhe a cor costuma enxergar bem.

Num serviço público isso não é detalhe de gosto: é a diferença entre a pessoa
conseguir ler o que o Estado decidiu sobre ela, ou não.

O mínimo da WCAG 2.1 AA é 4,5:1 para texto normal e 3:1 para texto grande e para
elemento de interface. Aqui os pares vão com o mínimo que cada um precisa, e não
com um número só para todos.
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

CSS = Path(__file__).resolve().parent.parent / "public" / "assets" / "css" / "base.css"
CSS_PAINEL = CSS.with_name("painel.css")

# (frente, fundo, mínimo exigido, onde aparece)
#
# Cor escrita à mão no par é cor que está escrita à mão no CSS também: o
# cabeçalho e o rodapé usam alguns cinzas literais, e eles precisam ser medidos
# como os tokens.
PARES = [
    ("--tinta", "--fundo", 4.5, "texto da página"),
    ("--tinta", "--superficie", 4.5, "texto sobre cartão"),
    ("--tinta", "--superficie-2", 4.5, "texto sobre cabeçalho de tabela"),
    ("--tinta-suave", "--fundo", 4.5, "texto secundário"),
    ("--acento", "--fundo", 4.5, "link no corpo"),
    ("--acento", "--superficie", 4.5, "link sobre cartão"),
    ("--ressalva-tinta", "--ressalva-fundo", 4.5, "texto da ressalva"),
    ("--perigo", "--fundo", 4.5, "texto de erro"),
    ("--alerta", "--fundo", 4.5, "texto de alerta"),
    # A casca do redesign (17/11/2026): barra lateral clara, topo e rodapé-aviso.
    ("--tinta", "--fundo", 4.5, "título grande sobre o fundo"),
    ("--acento", "--fundo", 4.5, "segunda linha do título, em azul"),
    ("--tinta-2", "--superficie", 4.5, "item do menu e descrição"),
    ("--tinta-2", "--superficie-2", 4.5, "item do menu sob o cursor (aproximado)"),
    ("--tinta-3", "--superficie", 4.5, "grupo do menu, rótulos, notas"),
    ("--tinta-3", "--superficie-2", 4.5, "campo de busca da barra lateral"),
    ("--tinta-3", "--fundo", 4.5, "trilha do topo e textos de apoio no fundo"),
    ("#ffffff", "--noite", 4.5, "botão Buscar atos do topo"),
    ("--realce", "--noite", 3.0, "ícone do selo da marca"),
    ("--acento", "--acento-claro", 3.0, "ícone dos atalhos"),
    ("#ffffff", "#146245", 3.0, "marca de conferido da abertura"),
    ("--ressalva-tinta", "--ressalva-fundo", 4.5, "aviso de valor legal no rodapé"),
    ("--acento", "#edf1f7", 3.0, "barra de categoria sobre o trilho"),
    ("--foco", "--fundo", 3.0, "anel de foco sobre o fundo"),
    ("--borda-forte", "--fundo", 3.0, "borda tracejada"),
    ("--foco", "--fundo", 3.0, "anel de foco"),
    ("--foco", "--superficie", 3.0, "anel de foco sobre cartão"),
    ("--foco", "--acento-claro", 3.0, "anel de foco sobre etiqueta"),
    ("#ffffff", "--noite-2", 4.5, "botão sob o cursor"),
    ("#f0f5fa", "--noite", 4.5, "radar de TAC: setor"),
    ("#b4c0da", "#2a3d6b", 4.5, "radar de TAC: idade no centro do painel"),
    # Os selos de vigência: a cor diz tanto quanto a palavra, e as duas
    # precisam ser legíveis.
    ("#146245", "#e6f4ee", 4.5, "selo Vigente"),
    ("--ressalva-tinta", "--ressalva-fundo", 4.5, "selo Alterado"),
    ("--perigo", "#fbecea", 4.5, "selo Revogado"),
    ("--tinta-suave", "--superficie", 4.5, "órgão na tabela"),
    ("--tinta-suave", "--superficie-2", 4.5, "órgão na linha sob o cursor"),
    # A lista no desenho da UFF, de 2026-09-23.
    ("#ffffff", "--acento", 4.5, "botão Buscar e página atual"),
    ("--noite", "--acento-claro", 4.5, "etiqueta de filtro"),
    ("--tinta", "--acento-claro", 4.5, "Mais filtros aberto"),
    ("--acento", "--superficie-2", 4.5, "processo na linha sob o cursor"),
    # Os prazos da área interna: 3:1 é o mínimo para marca gráfica, e o número
    # grande do alerta é texto grande.
    ("--prazo-vencido", "--superficie", 3.0, "coluna: já venceu"),
    ("--prazo-alerta", "--superficie", 3.0, "coluna: vence em até 90 dias"),
    ("--prazo-ano", "--superficie", 3.0, "coluna: vence em até 1 ano"),
    ("--prazo-depois", "--superficie", 3.0, "coluna: vence depois"),
    ("--prazo-alerta", "--superficie", 4.5, "número do alerta"),
    ("--ressalva-tinta", "--ressalva-fundo", 4.5, "faixa da área interna"),
]


# Painel restrito (painel.css): tema escuro no :root e tema claro em html[data-tema="claro"].
# (frente, fundo, mínimo, onde). Texto normal 4.5; elemento gráfico 3.
PARES_PAINEL = [
    *[("--rotulo-campo", fundo, 4.5, f"rotulo editorial sobre {fundo}") for fundo in ("--painel", "--fundo")],
    *[(f"--orienta-{n}", fundo, 4.5, f"rótulo da etapa {n} sobre {fundo}") for n in (1, 2, 3, 4) for fundo in ("--painel", "--fundo")],
    *[(f"--orienta-{n}", fundo, 3.0, f"número e filete da etapa {n} sobre {fundo}") for n in (1, 2, 3, 4) for fundo in ("--painel", "--fundo")],
    *[(f"--orienta-{n}", fundo, 4.5, f"título de seção da Visão geral {n} sobre {fundo}") for n in (1, 2, 3, 4) for fundo in ("--painel", "--fundo")],
    ("--tinta", "--fundo", 4.5, "texto da página"),
    ("--apoio", "--fundo", 4.5, "texto de apoio"),
    ("--apoio", "--painel", 4.5, "texto de apoio sobre o painel"),
    ("--link", "--fundo", 4.5, "link"),
    ("--link", "--painel", 4.5, "link sobre o painel"),
    ("--alto", "--fundo", 4.5, "nível alto"),
    ("--medio", "--fundo", 4.5, "nível médio"),
    ("--baixo", "--fundo", 4.5, "nível baixo"),
    ("--apoio", "--fundo-2", 4.5, "apoio sobre o fundo 2"),
    ("--link", "--fundo-2", 4.5, "link sobre o fundo 2"),
]


def tokens_bloco(css: str, abre: str) -> dict[str, str]:
    i = css.index(abre)
    corpo = css[css.index("{", i) + 1 : css.index("}", i)]
    return {m.group(1): m.group(2).strip() for m in re.finditer(r"(--[\w-]+)\s*:\s*(#[0-9a-fA-F]{3,8})\s*;", corpo)}


def tokens(css: str) -> dict[str, str]:
    raiz = re.search(r":root\s*\{(.*?)\}", css, re.S)
    if not raiz:
        raise SystemExit("Não achei o bloco :root no CSS.")
    return {
        m.group(1): m.group(2).strip()
        for m in re.finditer(r"(--[\w-]+)\s*:\s*(#[0-9a-fA-F]{3,8})\s*;", raiz.group(1))
    }


def rgb(cor: str) -> tuple[int, int, int]:
    c = cor.lstrip("#")
    if len(c) == 3:
        c = "".join(x * 2 for x in c)
    return int(c[0:2], 16), int(c[2:4], 16), int(c[4:6], 16)


def luminancia(cor: str) -> float:
    def canal(v: int) -> float:
        s = v / 255
        return s / 12.92 if s <= 0.03928 else ((s + 0.055) / 1.055) ** 2.4

    r, g, b = rgb(cor)
    return 0.2126 * canal(r) + 0.7152 * canal(g) + 0.0722 * canal(b)


def contraste(frente: str, fundo: str) -> float:
    a, b = luminancia(frente), luminancia(fundo)
    claro, escuro = max(a, b), min(a, b)
    return (claro + 0.05) / (escuro + 0.05)


def main() -> int:
    if not CSS.exists():
        raise SystemExit(f"{CSS} não existe.")
    achados = tokens(CSS.read_text(encoding="utf-8"))

    def cor(nome: str) -> str:
        if nome.startswith("#"):
            return nome
        if nome not in achados:
            raise SystemExit(f"O token {nome} não está no :root do CSS.")
        return achados[nome]

    reprovados = []
    print(f"{len(PARES)} pares, contra a WCAG 2.1 AA\n")
    for frente, fundo, minimo, onde in PARES:
        razao = contraste(cor(frente), cor(fundo))
        passa = razao >= minimo
        marca = "ok  " if passa else "FALHA"
        print(f"  {marca} {razao:5.2f}:1  (mín {minimo})  {onde}")
        if not passa:
            reprovados.append((onde, frente, fundo, razao, minimo))

    painel = CSS_PAINEL.read_text(encoding="utf-8")
    for tema, abre in (("escuro", ":root {"), ("claro", 'html[data-tema="claro"] {')):
        t = tokens_bloco(painel, abre)
        if tema == "claro":
            t = {**tokens_bloco(painel, ":root {"), **t}
        print(f"\npainel, tema {tema}: {len(PARES_PAINEL)} pares")
        for frente, fundo, minimo, onde in PARES_PAINEL:
            razao = contraste(t[frente], t[fundo])
            passa = razao >= minimo
            print(f"  {'ok  ' if passa else 'FALHA'} {razao:5.2f}:1  (mín {minimo})  {onde} [{t[frente]} sobre {t[fundo]}]")
            if not passa:
                reprovados.append((f"{onde} ({tema})", frente, fundo, razao, minimo))

    print()
    if reprovados:
        print(f"{len(reprovados)} par(es) abaixo do mínimo:", file=sys.stderr)
        for onde, f, b, r, m in reprovados:
            print(f"  {onde}: {f} sobre {b} dá {r:.2f}:1, precisa de {m}", file=sys.stderr)
        return 1

    print("todos passam")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
