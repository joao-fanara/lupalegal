"""Gera o catálogo do piloto a partir das publicações conferidas no DOERJ."""

import json
import re
import subprocess
import tempfile
from pathlib import Path

from doerj_download import BASE, Ioerj, chave
from doerj_leis_relacoes import achar


RAIZ = Path(__file__).resolve().parents[1]
OCORRENCIAS = [
    ("ordinaria", 11381, 2026, "2026-11-30", "2780792", "1d0e8898e49a353203258ebf0048c1d3"),
    ("ordinaria", 11247, 2026, "2026-07-02", "2745917", "58d503d0d261fcde03258e29000742db"),
    ("ordinaria", 11246, 2026, "2026-07-02", "2745916", "ccb2b3f5b955fa5a03258e29000742db"),
    ("ordinaria", 11241, 2026, "2026-06-30", "2745240", "53bac75f219b0b9f03258e260042c5cc"),
    ("ordinaria", 11225, 2026, "2026-06-11", "2741030", None),
    ("ordinaria", 11199, 2026, "2026-05-29", "2738599", "645490495d1efb5403258e060045428a"),
    ("ordinaria", 11196, 2026, "2026-05-25", "2737220", "feef23864c9a917f03258e0200408c80"),
    ("ordinaria", 11182, 2026, "2026-05-15", "2735058", "f49fefb04296c87a03258df80044901b"),
    ("complementar", 226, 2025, "2025-12-05", "2699101", "b4f159249600253203258d5a0038d027"),
    ("ordinaria", 10444, 2024, "2024-07-04", "2577952", None),
    ("ordinaria", 10434, 2024, "2024-06-28", "2576214", "9a15be63f3ab9f3303258b4a005c355c"),
    ("ordinaria", 10435, 2024, "2024-06-28", "2576215", None),
    ("ordinaria", 10436, 2024, "2024-06-28", "2576216", "8b11e982b0d9520503258b4a005cc56a"),
    ("ordinaria", 10437, 2024, "2024-06-28", "2576217", None),
    ("complementar", 219, 2024, "2024-06-07", "2571167", "c6b631af3c0ecedc03258b940064d280"),
    ("complementar", 215, 2023, "2023-11-28", "2527823", "b3537c796a26535d03258a9200642877"),
]
VISOES = {
    226: "f25edae7e64db53b032564fe005262ef",
    219: "leicomp",
    215: "a99e317a9cfec383032568620071f5d2",
}
GUIA_11381 = "2BC34690-4D1F-4833-8F15-AF8C85D15257"
INICIO_CORPO = re.compile(r"(?im)^O Governador do Estado do Rio de Janeiro\b")
VETO = re.compile(r"(?im)^RAZÕES\s+(?:DE|DO)\s+VETO\b")
NOTA_REPUBLICACAO = re.compile(r"(?im)^\*?Republicad[oa]\s+por ter saído[^\n]*\s*\Z")


def carregar(edicao, materia):
    nome = f"{edicao}-parte-i-poder-executivo"
    extraido = RAIZ / "extraido" / f"{nome}.jsonl"
    if materia == "2780792" and not extraido.exists():
        with tempfile.TemporaryDirectory() as pasta:
            pdf = Path(pasta) / "edicao.pdf"
            pdf.write_bytes(Ioerj().pdf(GUIA_11381))
            pagina = subprocess.check_output(
                ["pdftotext", "-f", "1", "-l", "1", "-enc", "UTF-8", str(pdf), "-"]
            ).decode("utf-8")
        trecho = re.search(r"(?ms)^LEI Nº 11\.381 DE[^\n]*\n.*?(?=^Id: 2780792\s*$)", pagina)
        if not trecho:
            raise ValueError("A matéria 2780792 não foi delimitada na primeira página.")
        return trecho[0], 1, f"{BASE}/mostra_edicao.php?k={chave(GUIA_11381)}"
    with extraido.open(encoding="utf-8") as linhas:
        for linha in linhas:
            ato = json.loads(linha)
            if str(ato["id_ioerj"]) == materia:
                break
        else:
            raise ValueError(f"Matéria {materia} ausente em {extraido.name}")
    manifesto = RAIZ / "dados" / edicao[:4] / edicao[5:7] / f"{nome}.json"
    return ato["texto"], int(ato["pagina"]), json.loads(manifesto.read_text(encoding="utf-8"))["url_pdf"]


def gerar():
    leis = []
    for tipo, numero, ano, edicao, materia, documento in OCORRENCIAS:
        bruto, pagina, pdf = carregar(edicao, materia)
        cabecalho, _, restante = bruto.strip().partition("\n")
        inicio = INICIO_CORPO.search(restante)
        if not inicio or str(numero) not in cabecalho.replace(".", ""):
            raise ValueError(f"Cabeçalho ou ementa incompatível na matéria {materia}")
        ementa = " ".join(restante[:inicio.start()].split())
        corpo = restante[inicio.start():]
        nota = NOTA_REPUBLICACAO.search(corpo)
        if nota:
            corpo = corpo[:nota.start()]
        divisao = VETO.search(corpo)
        veto = corpo[divisao.start():].strip() if divisao else ""
        texto = corpo[:divisao.start()].strip() if divisao else corpo.strip()
        if not re.search(r"(?im)^Rio de Janeiro,\s*\d", texto):
            raise ValueError(f"Fecho não encontrado na matéria {materia}")
        visao = VISOES.get(numero, "c8aa0900025feef6032564ec0060dfff")
        leis.append({
            "id": f"{tipo}-{numero}-{ano}",
            "tipo": tipo,
            "numero": numero,
            "ano": ano,
            "titulo": " ".join(cabecalho.lstrip("*").split()),
            "ementa": ementa,
            "edicao": edicao,
            "pagina": pagina,
            "materia": materia,
            "pdf": f"{pdf}#page={pagina}",
            "alerj": f"https://alerjln1.alerj.rj.gov.br/contlei.nsf/{visao}/{documento}?OpenDocument" if documento else None,
            "texto": texto,
            "veto": veto,
            "nota_republicacao": nota[0].strip().lstrip("*") if nota else "",
            "relacoes": achar(ementa, texto),
        })
    (RAIZ / "app" / "dados" / "leis-piloto.json").write_text(
        json.dumps(leis, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )


if __name__ == "__main__":
    gerar()
