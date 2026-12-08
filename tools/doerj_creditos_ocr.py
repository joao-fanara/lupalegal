"""Leitura por OCR dos anexos de crédito que o Diário publica como IMAGEM.

    python tools/doerj_creditos_ocr.py --autoteste
    python tools/doerj_creditos_ocr.py PDF [PDF ...]        (mostra o que o OCR leu e se o anexo fechou)

Algumas edições trazem parte do anexo como figura embutida na página (decreto 50.467, 10/09/2026: as páginas 1 e 2). Aí o PDF não tem texto
naquele trecho e o leitor de `doerj_creditos.py` não vê linha nenhuma. Este módulo faz OCR dessas figuras e devolve "palavras" no mesmo formato
do PyMuPDF — (x0, y0, x1, y1, texto), nas coordenadas da PÁGINA — para entrarem em `anexos()` junto com as do texto. O resto do leitor não muda.

COMO A LEITURA É PROVADA

OCR erra dígito (6 por 8, por exemplo). Por isso o resultado só vale quando o anexo FECHA: a soma das linhas, lida pelo OCR e pelo texto juntos,
tem de bater, ao centavo, com os dois totais que o anexo imprime em texto. Um dígito errado desfaz a soma e o anexo sai "não verificado", como
qualquer outro. O OCR nunca aprova nada sozinho.

Normalização: o OCR troca vírgula por ponto ("494.822.34"), então o valor é lido pelos dígitos, e os dois últimos são os centavos.
Código de programa e fonte também são refeitos pelos dígitos. Precisa de `rapidocr-onnxruntime` (opcional: sem ele, nada muda).
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

_MOTOR = None

PROGRAMA_SOLTO = re.compile(r"^(\d{5})[.\s:,]{0,2}(\d{2})[.\s:,]{0,2}(\d{3})[.\s:,]{0,2}(\d{4})[.\s:,]{0,2}(\d{4})$")
NATUREZA_SOLTA = re.compile(r"^(\d{4})[.,:]00$")
FONTE_SOLTA = re.compile(r"^(\d)[.,:](\d{3})[.,:](\d{3})$")
VALOR_SOLTO = re.compile(r"^\d{1,3}(?:[.,:\s]?\d{3})*[.,:]\d{2}$")


def normaliza(token: str) -> str:
    """Devolve o token no formato que `doerj_creditos` reconhece, ou como veio se não for programa, natureza, fonte nem valor."""
    t = token.strip()
    m = PROGRAMA_SOLTO.match(t)
    if m:
        return ".".join(m.groups())
    m = NATUREZA_SOLTA.match(t)
    if m:
        return m.group(1) + ".00"
    m = FONTE_SOLTA.match(t)
    if m:
        return ".".join(m.groups())
    if VALOR_SOLTO.match(t):
        digitos = re.sub(r"\D", "", t)
        if len(digitos) >= 3:
            inteiro, centavos = digitos[:-2], digitos[-2:]
            agrupado = f"{int(inteiro):,}".replace(",", ".")
            return f"{agrupado},{centavos}"
    return t


def palavras_do_ocr(caixas: list[tuple[list[list[float]], str, float]], bbox: tuple[float, float, float, float], largura: int, altura: int) -> list[tuple]:
    """Caixas do OCR (texto por linha, em pixels da figura) viram palavras (x0, y0, x1, y1, texto) nas coordenadas da página.

    `bbox` é onde a figura está na página; a escala vem da razão entre o tamanho dela na página e em pixels. Caixa com vários tokens é
    repartida em partes proporcionais ao número de caracteres.
    """
    ex = (bbox[2] - bbox[0]) / largura
    ey = (bbox[3] - bbox[1]) / altura
    saida = []
    for caixa, texto, _confianca in caixas:
        x0, y0 = caixa[0]
        x1, y1 = caixa[2]
        tokens = texto.split()
        if not tokens:
            continue
        total = sum(len(t) for t in tokens) + (len(tokens) - 1)
        corte = x0
        for t in tokens:
            fatia = (x1 - x0) * len(t) / total
            saida.append((bbox[0] + corte * ex, bbox[1] + y0 * ey, bbox[0] + (corte + fatia) * ex, bbox[1] + y1 * ey, normaliza(t), "ocr"))
            corte += fatia + (x1 - x0) / total
    return saida


def _motor():
    global _MOTOR
    if _MOTOR is None:
        from rapidocr_onnxruntime import RapidOCR

        _MOTOR = RapidOCR()
    return _MOTOR


def palavras_de_imagem(pagina, ja_tem_programa: bool = False) -> list[tuple]:
    """OCR das figuras largas da página (as que parecem tabela de anexo). Sem o motor instalado, devolve vazio.

    `ja_tem_programa`: a página já tem código de programa em texto; então a figura não é anexo escondido e não gasta OCR.
    """
    if ja_tem_programa:
        return []
    try:
        motor = _motor()
    except ImportError:
        return []
    import fitz
    import numpy as np

    saida: list[tuple] = []
    for info in pagina.get_image_info(xrefs=True):
        largura, altura = info["width"], info["height"]
        if not info.get("xref") or largura < 800 or altura < 200:
            continue
        pix = fitz.Pixmap(pagina.parent, info["xref"])
        if pix.n >= 5:
            pix = fitz.Pixmap(fitz.csRGB, pix)
        imagem = np.frombuffer(pix.samples, dtype=np.uint8).reshape(pix.height, pix.width, pix.n)
        if pix.n == 1:
            imagem = np.repeat(imagem, 3, axis=2)
        resultado, _ = motor(imagem)
        saida += palavras_do_ocr(resultado or [], tuple(info["bbox"]), pix.width, pix.height)
    return saida


def autoteste() -> int:
    assert normaliza("494.822.34") == "494.822,34"
    assert normaliza("10.535.554,70") == "10.535.554,70"
    assert normaliza("1:500:100") == "1.500.100"
    assert normaliza("1353020.122.0002.0016") == "13530.20.122.0002.0016"
    assert normaliza("14330.06.125.0479.,4764") == "14330.06.125.0479.4764"          # vírgula a mais no meio
    assert normaliza("3220.00") == "3220.00"
    assert normaliza("Aplicacoes") == "Aplicacoes"
    assert normaliza("71202626142") == "71202626142"          # número de emenda: não é valor nem programa
    assert normaliza("1,500.100") == "1.500.100"
    # Uma caixa com dois tokens, numa figura de 942 px mostrada em 471 pt: as coordenadas dobram de escala para metade.
    p = palavras_do_ocr([([[100, 10], [300, 10], [300, 30], [100, 30]], "3390.00 1:500:100", 0.9)], (50, 200, 521, 400), 942, 400)
    assert [w[4] for w in p] == ["3390.00", "1.500.100"], p
    assert abs(p[0][0] - (50 + 100 * 0.5)) < 1e-6 and abs(p[0][1] - (200 + 10 * 0.5)) < 1e-6, p
    assert p[0][2] <= p[1][0], p
    print("autoteste credito_ocr: tudo certo")
    return 0


def main() -> int:
    if "--autoteste" in sys.argv:
        return autoteste()
    sys.path.insert(0, str(Path(__file__).resolve().parent))
    import fitz

    from doerj_creditos import anexos, palavras_da_pagina, PROGRAMA

    for caminho in [Path(a) for a in sys.argv[1:] if not a.startswith("--")]:
        doc = fitz.open(caminho)
        paginas = []
        for pg in doc:
            palavras = palavras_da_pagina(pg)
            palavras += palavras_de_imagem(pg, ja_tem_programa=any(PROGRAMA.match(w[4]) for w in palavras))
            paginas.append(palavras)
        for a in anexos(paginas):
            print(f"{caminho.name}: anexo fechado na pág. {a['pagina_total']}, impresso {a['total_acrescimo']} / {a['total_reducao']}, "
                  f"{len(a['linhas'])} linhas, verificado={a['verificado']}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
