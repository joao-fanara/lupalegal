#!/usr/bin/env python3
"""Gera a tela /painel/auditoria a partir de docs/fluxos (fluxogramas, catálogo de regras e cobertura).

    python tools/auditoria_painel.py              grava app/dados/auditoria (HTML dos documentos, índice e cópias)
    python tools/auditoria_painel.py --desenhar   também desenha os fluxogramas Mermaid que mudaram (precisa do mermaid-cli)
    python tools/auditoria_painel.py --verificar  não grava; sai com 1 se algo em app/dados/auditoria estiver desatualizado

A fonte oficial é docs/fluxos; app/dados/auditoria é GERADO (o servidor só recebe app/ e public/). Os fluxogramas viram SVG
desenhados uma vez, na máquina de quem altera um .md, e o painel só os serve: o servidor não roda Node nem navegador. Cada SVG
guarda o hash do texto Mermaid de origem em desenhos.json; --verificar acusa desenho velho sem precisar do mermaid-cli.

--desenhar usa o comando da variável MMDC (padrão: mmdc) e, se houver, a configuração do Puppeteer em MMDC_PUPPETEER
(caminho de um JSON, por exemplo {"executablePath": "/usr/bin/google-chrome", "args": ["--no-sandbox"]}).
Instalação: npm i -g @mermaid-js/mermaid-cli. Só stdlib + markdown (o mesmo do manual). Saída determinística, LF.
"""
import argparse
import hashlib
import html
import json
import os
import re
import subprocess
import sys
import tempfile
from pathlib import Path

import markdown

RAIZ = Path(__file__).resolve().parent.parent
FONTE = RAIZ / "docs" / "fluxos"
DESTINO = RAIZ / "app" / "dados" / "auditoria"
CABECALHO = ("<!-- Arquivo GERADO por tools/auditoria_painel.py a partir de docs/fluxos. "
             "Não edite à mão: altere o markdown e rode python tools/auditoria_painel.py. -->\n")
# Sem HTML dentro do SVG (foreignObject): o desenho abre como imagem e não depende do CSS da página.
CONFIG_MERMAID = {"theme": "default", "securityLevel": "strict", "htmlLabels": False,
                  "flowchart": {"htmlLabels": False, "useMaxWidth": False}, "stateDiagram": {"useMaxWidth": False},
                  "themeVariables": {"fontFamily": "system-ui, -apple-system, Segoe UI, sans-serif"}}
VERSAO_DESENHO = "1"   # suba se CONFIG_MERMAID mudar: força redesenhar tudo
INTRO = "leia-me"
ARCHIFY = ("painel-visao-geral.html", "painel-funcoes.html")
_BLOCO = re.compile(r"```mermaid\n(.*?)```", re.S)
_ID = re.compile(r"\b([A-Z]{3}-\d{2})\b")


def documentos():
    """[(slug, caminho)]: o README como introdução e os NN-*.md em ordem."""
    return [(INTRO, FONTE / "README.md")] + [(p.stem, p) for p in sorted(FONTE.glob("[0-9][0-9]-*.md"))]


def hash_desenho(fonte):
    return hashlib.sha256((VERSAO_DESENHO + json.dumps(CONFIG_MERMAID, sort_keys=True) + fonte).encode()).hexdigest()[:16]


def ligar_ids(trecho, ids):
    """Liga cada código de regra (EMP-23) ao catálogo, fora de tags, de <a>, <code> e <pre>."""
    saida, dentro = [], 0
    for parte in re.split(r"(<[^>]+>)", trecho):
        if parte.startswith("<"):
            m = re.match(r"<(/?)(a|code|pre)\b", parte)
            if m:
                dentro += -1 if m.group(1) else 1
            saida.append(parte)
        elif dentro:
            saida.append(parte)
        else:
            saida.append(_ID.sub(lambda m: f'<a class="regra-id" href="/painel/auditoria?doc=catalogo#{m.group(1)}">{m.group(1)}</a>'
                                 if m.group(1) in ids else m.group(1), parte))
    return "".join(saida)


def converter(slug, caminho, ids):
    """(html do documento, título, {nome do desenho: fonte Mermaid})."""
    texto = caminho.read_text(encoding="utf-8").replace("\r\n", "\n")
    titulo = re.search(r"^# (.+)$", texto, re.M).group(1).replace("`", "").strip()
    desenhos = {}

    def marca(m):
        nome = f"{slug}-{len(desenhos) + 1}"
        desenhos[nome] = m.group(1)
        return f"\n\nDESENHO::{nome}\n\n"
    texto = _BLOCO.sub(marca, texto)
    md = markdown.Markdown(extensions=["tables", "toc"], extension_configs={"toc": {"toc_depth": "2-3"}})
    corpo = md.convert(texto)
    # Links entre documentos e para os arquivos da auditoria; o de fora abre em outra aba.
    corpo = re.sub(r'href="(\d\d-[a-z0-9-]+)\.md(#[^"]*)?"', lambda m: f'href="/painel/auditoria?doc={m.group(1)}{m.group(2) or ""}"', corpo)
    corpo = re.sub(r'href="(regras|cobertura)\.json"', r'href="/painel/auditoria/\1.json"', corpo)
    corpo = re.sub(r'href="archify/([a-z-]+\.html)"', r'href="/painel/auditoria/archify/\1" target="_blank" rel="noopener"', corpo)
    corpo = re.sub(r'<a (href="https?://[^"]*")', r'<a \1 rel="noopener noreferrer" target="_blank"', corpo)
    corpo = corpo.replace("<table>", '<div class="tabela-rolagem" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela">')
    corpo = corpo.replace("</table>", "</table></div>")
    corpo = re.sub(r'<(t[hd]) style="text-align: (left|right|center);?"', r'<\1 class="alinha-\2"', corpo)
    corpo = ligar_ids(corpo, ids)
    for i, (nome, fonte) in enumerate(desenhos.items(), 1):
        url = f"/painel/auditoria/desenho/{nome}.svg"
        figura = (f'<figure class="auditoria__desenho"><a href="{url}" target="_blank" rel="noopener">'
                  f'<img src="{url}" alt="Fluxograma {i} de {html.escape(titulo)}" loading="lazy"></a>'
                  f'<figcaption>Fluxograma {i}. <a href="{url}" target="_blank" rel="noopener">Abrir em tamanho real</a></figcaption>'
                  f'<details class="auditoria__fonte"><summary>Texto do fluxograma (Mermaid)</summary>'
                  f'<pre><code>{html.escape(fonte.rstrip())}</code></pre></details></figure>')
        corpo = corpo.replace(f"<p>DESENHO::{nome}</p>", figura)
    corpo = re.sub(r"\A\s*<h1[^>]*>.*?</h1>\s*", "", corpo, count=1, flags=re.S)
    saida = CABECALHO + corpo.strip() + "\n"
    if re.search(r"\sstyle\s*=", saida) or "DESENHO::" in saida:
        sys.exit(f"{caminho.name}: HTML com style=\"\" (a CSP do painel bloqueia) ou desenho não substituído.")
    return saida, titulo, desenhos


def montar():
    """Tudo o que app/dados/auditoria deve conter, em memória: {caminho relativo: texto}, e os desenhos {nome: (fonte, hash)}."""
    regras = (FONTE / "regras.json").read_text(encoding="utf-8").replace("\r\n", "\n")
    ids = {r["id"] for r in json.loads(regras)}
    arquivos, desenhos, indice = {}, {}, []
    for slug, caminho in documentos():
        corpo, titulo, ds = converter(slug, caminho, ids)
        arquivos[f"docs/{slug}.html"] = corpo
        indice.append({"slug": slug, "titulo": titulo, "desenhos": len(ds)})
        desenhos.update({n: (f, hash_desenho(f)) for n, f in ds.items()})
    arquivos["indice.json"] = json.dumps(indice, ensure_ascii=False, indent=1) + "\n"
    arquivos["desenhos.json"] = json.dumps({n: h for n, (_, h) in sorted(desenhos.items())}, indent=1) + "\n"
    arquivos["regras.json"] = regras
    arquivos["cobertura.json"] = (FONTE / "cobertura.json").read_text(encoding="utf-8").replace("\r\n", "\n")
    for nome in ARCHIFY:
        arquivos[f"archify/{nome}"] = (FONTE / "archify" / nome).read_text(encoding="utf-8").replace("\r\n", "\n")
    # Ficha de autenticação: a das páginas do archify (tools/archify_painel.py) mais o SHA-256 de cada arquivo que a tela
    # serve. Os desenhos SVG entram pelo hash da fonte Mermaid, em desenhos.json.
    ficha = json.loads((FONTE / "archify" / "autenticacao.json").read_text(encoding="utf-8"))
    ficha["publicados"] = {k: hashlib.sha256(v.encode("utf-8")).hexdigest() for k, v in sorted(arquivos.items())}
    arquivos["autenticacao.json"] = json.dumps(ficha, ensure_ascii=False, indent=1) + "\n"
    return arquivos, desenhos


def desenhos_velhos(desenhos):
    """Nomes cujo SVG falta ou foi desenhado de outro texto Mermaid."""
    anterior = {}
    if (DESTINO / "desenhos.json").exists():
        anterior = json.loads((DESTINO / "desenhos.json").read_text(encoding="utf-8"))
    return sorted(n for n, (_, h) in desenhos.items() if anterior.get(n) != h or not (DESTINO / "desenhos" / f"{n}.svg").exists())


def conferir_svg(texto, nome):
    """O SVG vai ao navegador como imagem do painel: sem script, sem HTML embutido, sem nada de fora."""
    if re.search(r"<script|<foreignObject|\son[a-z]+\s*=|(?:href|src)\s*=\s*\"(?:https?:|//|data:text)", texto, re.I):
        sys.exit(f"{nome}.svg: script, HTML embutido ou referência externa; o desenho foi recusado.")


def desenhar(nomes, desenhos):
    mmdc = os.environ.get("MMDC", "mmdc")
    (DESTINO / "desenhos").mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory() as tmp:
        cfg = Path(tmp) / "config.json"
        cfg.write_text(json.dumps(CONFIG_MERMAID), encoding="utf-8")
        for nome in nomes:
            entrada, saida = Path(tmp) / f"{nome}.mmd", Path(tmp) / f"{nome}.svg"
            entrada.write_text(desenhos[nome][0], encoding="utf-8")
            cmd = [mmdc, "-q", "-c", str(cfg), "-b", "white", "-i", str(entrada), "-o", str(saida)]
            if os.environ.get("MMDC_PUPPETEER"):
                cmd[1:1] = ["-p", os.environ["MMDC_PUPPETEER"]]
            r = subprocess.run(cmd, capture_output=True, text=True)
            if r.returncode != 0 or not saida.exists():
                sys.exit(f"mermaid-cli falhou em {nome}: {r.stderr.strip()[:400]}")
            texto = saida.read_text(encoding="utf-8")
            conferir_svg(texto, nome)
            (DESTINO / "desenhos" / f"{nome}.svg").write_text(texto, encoding="utf-8", newline="\n")
            print(f"desenhado {nome}.svg")


def sobras(arquivos, desenhos):
    """Arquivos em app/dados/auditoria que não vêm mais de docs/fluxos."""
    esperados = set(arquivos) | {f"desenhos/{n}.svg" for n in desenhos}
    return sorted(str(p.relative_to(DESTINO)).replace("\\", "/") for p in DESTINO.rglob("*") if p.is_file()
                  and str(p.relative_to(DESTINO)).replace("\\", "/") not in esperados) if DESTINO.exists() else []


def main():
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument("--verificar", action="store_true", help="não grava; sai com 1 se algo estiver desatualizado")
    ap.add_argument("--desenhar", action="store_true", help="desenha os fluxogramas que mudaram (precisa do mermaid-cli)")
    args = ap.parse_args()
    arquivos, desenhos = montar()
    velhos = desenhos_velhos(desenhos)
    if args.verificar:
        erros = [f"desatualizado: {rel}" for rel, texto in arquivos.items()
                 if not (DESTINO / rel).exists() or (DESTINO / rel).read_bytes().decode("utf-8").replace("\r\n", "\n") != texto]
        erros += [f"desenho a refazer: {n}.svg" for n in velhos]
        erros += [f"sobra: {s}" for s in sobras(arquivos, desenhos)]
        for svg in (DESTINO / "desenhos").glob("*.svg") if (DESTINO / "desenhos").exists() else []:
            conferir_svg(svg.read_text(encoding="utf-8"), svg.stem)
        if erros:
            print("\n".join(erros))
            sys.exit("app/dados/auditoria desatualizado: rode python tools/auditoria_painel.py"
                     + (" --desenhar" if velhos else ""))
        print(f"auditoria em dia: {len(arquivos)} arquivos e {len(desenhos)} desenhos")
        return
    if velhos and not args.desenhar:
        sys.exit("Fluxogramas mudaram e precisam ser desenhados de novo: " + ", ".join(velhos)
                 + ". Rode python tools/auditoria_painel.py --desenhar (precisa do mermaid-cli).")
    if velhos:
        desenhar(velhos, desenhos)
    for rel, texto in arquivos.items():
        p = DESTINO / rel
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text(texto, encoding="utf-8", newline="\n")
    for s in sobras(arquivos, desenhos):
        print(f"sobra (apague à mão): {s}")
    print(f"gravado app/dados/auditoria: {len(arquivos)} arquivos e {len(desenhos)} desenhos")


if __name__ == "__main__":
    main()
