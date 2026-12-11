"""Trava a narrativa em CSS: a animação das barras só liga dentro de @supports e de
prefers-reduced-motion: no-preference, e nada esconde conteúdo por padrão (a página lê sem CSS/JS)."""
import re
from pathlib import Path

CSS = (Path(__file__).resolve().parents[1] / "public/assets/css/painel.css").read_text(encoding="utf-8")


def test_animacao_so_dentro_do_suporte_e_sem_movimento_reduzido():
    m = re.search(r"@supports \(animation-timeline: view\(\)\) \{\s*@media \(prefers-reduced-motion: no-preference\) \{(.*?)\n  \}\n\}", CSS, re.S)
    assert m, "bloco @supports + prefers-reduced-motion ausente"
    corpo = m.group(1)
    assert "animation-timeline: --grafico-mes" in corpo and "@keyframes seg-mes-sobe" in corpo


def test_fora_do_bloco_nao_ha_animacao_nem_ocultacao_das_barras():
    fora = re.sub(r"@supports \(animation-timeline: view\(\)\) \{.*?\n  \}\n\}", "", CSS, flags=re.S)
    assert "seg-mes-sobe" not in fora
    assert not re.search(r"\.seg-mes[^{]*\{[^}]*(opacity:\s*0|display:\s*none|scaleY\(0\))", fora)
