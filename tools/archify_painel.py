#!/usr/bin/env python3
"""Gera as duas páginas interativas do archify (docs/fluxos/archify) e a ficha de autenticação, a partir de fontes no repositório.

    python tools/archify_painel.py                 recalcula os trechos, gera as páginas e a ficha de autenticação
    python tools/archify_painel.py --verificar     não grava; sai com 1 se algo estiver atrás do código (sem Node)
    python tools/archify_painel.py --revisao SHA   fixa os links "abrir no GitHub" nesse commit (padrão: HEAD)

Fontes (todas no repositório):
  docs/fluxos/archify/<nome>.archify.json   o diagrama (caixas, setas, cartões). Os campos "sources" são GERADOS daqui.
  docs/fluxos/archify/ancoras.json          o que cada caixa cita: símbolo do código ou trecho entre dois textos.
  docs/fluxos/archify/pt-BR.json            textos da interface em português (base: examples/locales/pt.json do archify,
                                            Apache-2.0, completada e revisada neste projeto).
  docs/fluxos/autenticacao.json             quem responde pela peça e o que ainda não existe (ato de adoção etc.).

Gerados: docs/fluxos/archify/<nome>.html e docs/fluxos/archify/autenticacao.json (gerador, versão, revisão, data e SHA-256).

Por que existe (parecer de auditoria de 06/12/2026, F-02 a F-05): as linhas citadas eram escritas à mão, um quarto delas
apontava cabeçalho de arquivo, o gerador ficava fora do repositório e a página saía marcada como inglês. Aqui a linha sai do
código, a citação é sempre de uma definição ou de um trecho com começo e fim, e tests/test_archify.py refaz a conta.

Gerar precisa do archify instalado (variável ARCHIFY_DIR; padrão ~/.claude/skills/archify) na versão ARCHIFY_VERSAO, e de
Node. Verificar não precisa de nenhum dos dois. Só stdlib.
"""
import argparse
import datetime
import hashlib
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
PASTA = RAIZ / "docs" / "fluxos" / "archify"
DIAGRAMAS = ("painel-visao-geral", "painel-funcoes")
ANCORAS = PASTA / "ancoras.json"
TRADUCAO = PASTA / "pt-BR.json"
FICHA_FONTE = RAIZ / "docs" / "fluxos" / "autenticacao.json"
FICHA = PASTA / "autenticacao.json"
ARCHIFY_VERSAO = "3.3.5"
ARCHIFY_ORIGEM = "https://github.com/tt-a1i/archify"
LOCALE = "pt-BR"
_NUMERO_SOLTO = re.compile(r"\b\d+\s+regras\b", re.I)


class Erro(Exception):
    pass


def sha256(caminho):
    """SHA-256 do arquivo com fim de linha LF (o checkout no Windows pode trazer CRLF; o conteúdo é o mesmo)."""
    return hashlib.sha256(caminho.read_bytes().replace(b"\r\n", b"\n")).hexdigest()


# ---------- trechos de código ----------

def _linhas(arquivo):
    caminho = RAIZ / arquivo
    if not caminho.is_file():
        raise Erro(f"{arquivo}: arquivo não existe")
    return caminho.read_text(encoding="utf-8").split("\n")


def _fechar(linhas, inicio, abre, fecha, php=True):
    """Número (1-based) da linha em que fecha o primeiro `abre` a partir da linha `inicio` (0-based), sem contar
    o que estiver em texto entre aspas ou comentário."""
    nivel, visto, i = 0, False, inicio
    estado = None   # None, "'", '"', "/*"
    while i < len(linhas):
        s, j = linhas[i], 0
        while j < len(s):
            c, dois = s[j], s[j:j + 2]
            if estado == "/*":
                if dois == "*/":
                    estado, j = None, j + 1
            elif estado in ("'", '"'):
                if c == "\\":
                    j += 1
                elif c == estado:
                    estado = None
            elif dois == "/*":
                estado, j = "/*", j + 1
            elif dois == "//" or (php and c == "#") or (not php and dois == "--"):
                break
            elif c in ("'", '"'):
                estado = c
            elif c == abre:
                nivel, visto = nivel + 1, True
            elif c == fecha and visto:
                nivel -= 1
                if nivel == 0:
                    return i + 1
            j += 1
        i += 1
    raise Erro(f"bloco aberto na linha {inicio + 1} não fecha")


def _unica(linhas, padrao, descricao):
    achados = [i for i, s in enumerate(linhas) if padrao.search(s)]
    if len(achados) != 1:
        raise Erro(f"{descricao}: {len(achados)} ocorrências (precisa de exatamente 1)")
    return achados[0]


def _fim_python(linhas, i):
    """Última linha (1-based) da função Python que começa na linha i (0-based)."""
    recuo = len(linhas[i]) - len(linhas[i].lstrip())
    j = i
    while not linhas[j].rstrip().endswith(":"):   # assinatura em várias linhas
        j += 1
    fim = j
    for k in range(j + 1, len(linhas)):
        s = linhas[k]
        if not s.strip():
            continue
        if len(s) - len(s.lstrip()) <= recuo and not s.lstrip().startswith("#"):
            break
        fim = k
    return fim + 1


def resolver(ancora):
    """{'path','line','end_line','label'} de uma âncora."""
    arquivo = ancora["arquivo"]
    linhas = _linhas(arquivo)
    if "simbolo" in ancora:
        nome = re.escape(ancora["simbolo"])
        if arquivo.endswith(".php"):
            i = _unica(linhas, re.compile(rf"^\s*(?:(?:public|private|protected|static|final)\s+)*"
                                          rf"(?:function\s+{nome}\s*\(|const\s+{nome}\s*=)"), f"{arquivo}: {ancora['simbolo']}")
            fim = _fechar(linhas, i, "[", "]") if re.search(rf"const\s+{nome}\s*=", linhas[i]) else _fechar(linhas, i, "{", "}")
        elif arquivo.endswith(".py"):
            i = _unica(linhas, re.compile(rf"^\s*def\s+{nome}\s*\("), f"{arquivo}: {ancora['simbolo']}")
            fim = _fim_python(linhas, i)
        elif arquivo.endswith(".sql"):
            i = _unica(linhas, re.compile(rf"CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?{nome}`?\s*\(", re.I),
                       f"{arquivo}: {ancora['simbolo']}")
            fim = _fechar(linhas, i, "(", ")", php=False)
        else:
            raise Erro(f"{arquivo}: tipo de arquivo sem regra de símbolo")
        rotulo = ancora["simbolo"]
    else:
        i = _unica(linhas, re.compile(re.escape(ancora["inicio"])), f"{arquivo}: início {ancora['inicio']!r}")
        if ancora["fim"] == "bloco":
            fim = _fechar(linhas, i, "{", "}")
        else:
            fim = next((k + 1 for k in range(i, len(linhas)) if ancora["fim"] in linhas[k]), None)
            if fim is None:
                raise Erro(f"{arquivo}: fim {ancora['fim']!r} não aparece depois do início")
        rotulo = ancora["rotulo"]
    return {"path": arquivo, "line": i + 1, "end_line": fim, "label": rotulo}


def trechos():
    """{diagrama: {componente: [source, ...]}} calculado das âncoras."""
    ancoras = json.loads(ANCORAS.read_text(encoding="utf-8"))
    return {d: {c: [resolver(a) for a in lista] for c, lista in ancoras[d].items()} for d in DIAGRAMAS}


# ---------- conferência ----------

def ponteiros_do_html(texto):
    """Citações embutidas pelo archify na página: {(path, line, endLine, label)}."""
    return {(m["path"], int(m["line"]), int(m["endLine"]), m.get("label") or "")
            for m in (json.loads("{" + x + "}") for x in
                      re.findall(r'("path":"[^"]+","line":\d+,"endLine":\d+(?:,"label":"(?:[^"\\]|\\.)*")?)', texto))}


def conferir():
    """Lista de problemas (vazia = tudo em dia)."""
    problemas = []
    try:
        calculado = trechos()
    except Erro as e:
        return [str(e)]
    for d in DIAGRAMAS:
        fonte = json.loads((PASTA / f"{d}.archify.json").read_text(encoding="utf-8"))
        ids = {c["id"] for c in fonte["components"]}
        for c in fonte["components"]:
            esperado = calculado[d].get(c["id"], [])
            if c.get("sources", []) != esperado:
                problemas.append(f"{d}/{c['id']}: trechos fora do código (rode python tools/archify_painel.py)")
        for c in calculado[d]:
            if c not in ids:
                problemas.append(f"{d}: ancoras.json cita a caixa {c}, que não existe")
        for card in fonte.get("cards", []):
            for item in card.get("items", []):
                if _NUMERO_SOLTO.search(item):
                    problemas.append(f"{d}: cartão afirma um total de regras ({item!r}); o total mora no catálogo")
        pagina = PASTA / f"{d}.html"
        if not pagina.is_file():
            problemas.append(f"{d}.html não existe")
            continue
        texto = pagina.read_text(encoding="utf-8")
        if f'<html lang="{LOCALE}"' not in texto:
            problemas.append(f"{d}.html não está marcada como {LOCALE}")
        no_json = {(s["path"], s["line"], s["end_line"], s.get("label", "")) for lst in calculado[d].values() for s in lst}
        if ponteiros_do_html(texto) != no_json:
            problemas.append(f"{d}.html cita trechos diferentes do {d}.archify.json (regere a página)")
        if "mailto:" in texto or "data-copy-email=" in texto:
            problemas.append(f"{d}.html traz e-mail no menu de feedback (use sem_email_de_feedback)")
        if fonte["meta"]["repository"]["revision"] not in texto:
            problemas.append(f"{d}.html não fixa a revisão do {d}.archify.json")
    problemas += conferir_contagens()
    if not FICHA.is_file():
        problemas.append("autenticacao.json não existe")
    else:
        ficha = json.loads(FICHA.read_text(encoding="utf-8"))
        for nome, soma in ficha.get("arquivos", {}).items():
            caminho = PASTA / nome
            if not caminho.is_file() or sha256(caminho) != soma:
                problemas.append(f"autenticacao.json: SHA-256 de {nome} não confere")
        esperados = {f"{d}.html" for d in DIAGRAMAS} | {f"{d}.archify.json" for d in DIAGRAMAS} | {ANCORAS.name, TRADUCAO.name}
        if set(ficha.get("arquivos", {})) != esperados:
            problemas.append("autenticacao.json não cobre exatamente as páginas e as fontes")
    return problemas


def _chaves(constante):
    bloco = re.search(r"const " + constante + r" = \[(.*?)\n    \];", (RAIZ / "app" / "Empresas.php").read_text(encoding="utf-8"), re.S)
    return re.findall(r"^\s{8}'([a-z0-9_]+)'\s*=>", bloco.group(1), re.M) if bloco else []


def conferir_contagens():
    """Os números de fatores escritos nas caixas batem com Empresas::PESOS e PESOS_CONTRATO."""
    total = {"empresa": len(_chaves("PESOS")), "contrato": len(_chaves("PESOS_CONTRATO"))}
    problemas = []
    for d in DIAGRAMAS:
        texto = (PASTA / f"{d}.archify.json").read_text(encoding="utf-8")
        for alvo, padrao in (("empresa", r"[Ss]core por empresa \((\d+) fatores"), ("contrato", r"[Ss]core por contrato \((\d+)\)")):
            for n in re.findall(padrao, texto):
                if int(n) != total[alvo]:
                    problemas.append(f"{d}: diz {n} fatores no score por {alvo}; o código tem {total[alvo]}")
        fonte = json.loads(texto)
        for c in fonte["components"]:
            alvo = {"scoreEmp": "empresa", "scoreCon": "contrato"}.get(c["id"])
            m = re.match(r"(\d+) fatores", c.get("explanation", "")) if alvo else None
            if m and int(m.group(1)) != total[alvo]:
                problemas.append(f"{d}/{c['id']}: diz {m.group(1)} fatores; o código tem {total[alvo]}")
    if not all(total.values()):
        problemas.append("não consegui ler Empresas::PESOS ou PESOS_CONTRATO")
    return problemas


# ---------- geração ----------

def _git(*args):
    return subprocess.run(["git", *args], cwd=RAIZ, capture_output=True, text=True, check=True).stdout.strip()


def _node():
    """Resolve também launchers .CMD no Windows; CreateProcess não aplica PATHEXT ao nome solto."""
    executavel = shutil.which("node")
    if executavel is None:
        raise Erro("Node não encontrado no PATH; instale o Node para gerar as páginas")
    return executavel


def _archify():
    base = Path(os.environ.get("ARCHIFY_DIR", Path.home() / ".claude" / "skills" / "archify"))
    pacote = base / "package.json"
    if not pacote.is_file():
        raise Erro(f"archify não encontrado em {base} (instale de {ARCHIFY_ORIGEM} ou defina ARCHIFY_DIR)")
    versao = json.loads(pacote.read_text(encoding="utf-8")).get("version")
    if versao != ARCHIFY_VERSAO:
        raise Erro(f"archify {versao} em {base}; este projeto fixa {ARCHIFY_VERSAO} (mude ARCHIFY_VERSAO só depois de comparar a saída)")
    return base


def sem_email_de_feedback(texto):
    """O menu de feedback do modelo do archify traz o e-mail pessoal do autor da ferramenta (mailto e botão de copiar):
    tira esses dois itens e o separador. A issue no GitHub fica."""
    texto = re.sub(r'[ \t]*<a class="page-feedback-item"[^>]*href="mailto:[^"]*".*?</a>\n', "", texto, flags=re.S)
    texto = re.sub(r'[ \t]*<div class="page-feedback-divider"[^>]*></div>\n', "", texto)
    return re.sub(r'[ \t]*<button class="page-feedback-item page-feedback-copy"[^>]*data-copy-email=.*?</button>\n', "", texto, flags=re.S)


def gerar(revisao):
    base = _archify()
    calculado = trechos()
    citados = sorted({s["path"] for d in calculado.values() for lst in d.values() for s in lst})
    if subprocess.run(["git", "diff", "--quiet", revisao, "--", *citados], cwd=RAIZ).returncode != 0:
        raise Erro(f"o código citado difere do commit {revisao[:7]}: faça o commit do código e gere de novo")
    traducao = json.loads(TRADUCAO.read_text(encoding="utf-8"))
    for d in DIAGRAMAS:
        caminho = PASTA / f"{d}.archify.json"
        fonte = json.loads(caminho.read_text(encoding="utf-8"))
        for c in fonte["components"]:
            if c["id"] in calculado[d]:
                c["sources"] = calculado[d][c["id"]]
            else:
                c.pop("sources", None)
        fonte["meta"]["locale"] = LOCALE
        fonte["meta"]["output"] = f"docs/fluxos/archify/{d}.html"
        fonte["meta"]["repository"]["revision"] = revisao
        caminho.write_text(json.dumps(fonte, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
        with tempfile.TemporaryDirectory() as tmp:
            entrada = Path(tmp) / f"{d}.archify.json"
            fonte["meta"]["translations"] = traducao
            entrada.write_text(json.dumps(fonte, ensure_ascii=False), encoding="utf-8")
            saida = Path(tmp) / f"{d}.html"
            r = subprocess.run([_node(), str(base / "bin" / "archify.mjs"), "finalize", "architecture", str(entrada), str(saida),
                                "--repo-root", str(RAIZ), "--quality", "showcase", "--no-update-notice", "--json"],
                               capture_output=True, text=True)
            if r.returncode != 0 or not saida.is_file():
                raise Erro(f"archify falhou em {d}:\n{r.stdout[-2000:]}\n{r.stderr[-2000:]}")
            (PASTA / f"{d}.html").write_bytes(sem_email_de_feedback(saida.read_bytes().decode("utf-8")).encode("utf-8"))
        print(f"gerado docs/fluxos/archify/{d}.html")
    nomes = [f"{d}.html" for d in DIAGRAMAS] + [f"{d}.archify.json" for d in DIAGRAMAS] + [ANCORAS.name, TRADUCAO.name]
    ficha = json.loads(FICHA_FONTE.read_text(encoding="utf-8"))
    ficha["gerador"] = {"nome": "archify", "versao": ARCHIFY_VERSAO, "origem": ARCHIFY_ORIGEM,
                        "comando": "python tools/archify_painel.py"}
    ficha["revisao_do_codigo"] = revisao
    ficha["gerado_em"] = datetime.datetime.now(datetime.timezone.utc).astimezone().isoformat(timespec="seconds")
    ficha["arquivos"] = {n: sha256(PASTA / n) for n in nomes}
    FICHA.write_text(json.dumps(ficha, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    print("gravado docs/fluxos/archify/autenticacao.json")


def main():
    p = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    p.add_argument("--verificar", action="store_true")
    p.add_argument("--revisao", help="commit em que o código citado está (padrão: HEAD)")
    a = p.parse_args()
    if a.verificar:
        problemas = conferir()
        for x in problemas:
            print("✗", x)
        if not problemas:
            print("archify em dia com o código")
        return 1 if problemas else 0
    try:
        gerar(_git("rev-parse", a.revisao or "HEAD"))
    except (Erro, subprocess.CalledProcessError) as e:
        print("✗", e, file=sys.stderr)
        return 1
    problemas = conferir()
    for x in problemas:
        print("✗", x)
    return 1 if problemas else 0


if __name__ == "__main__":
    sys.exit(main())
