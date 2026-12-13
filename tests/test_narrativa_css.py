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


def test_ficha_tem_etapas_narrativas_com_layout_linear_e_impressao():
    """A ficha restrita usa etapas semânticas; a ordem vem do HTML, não do CSS."""
    assert ".ficha-narrativa" in CSS
    assert ".ficha-etapa" in CSS
    assert ".ficha-etapa__cabeca" in CSS
    assert ".ficha-etapa__numero" in CSS
    assert ".ficha-etapa__rotulo" in CSS
    assert re.search(r"\.ficha-etapa\s*\{[^}]*border:\s*1px solid var\(--vidro-borda\)", CSS, re.S)
    assert re.search(r"@media print \{\s*\.ficha-narrativa.*?\.ficha-etapa", CSS, re.S)
    assert not re.search(r"\.ficha-etapa[^{]*\{[^}]*\border:\s*-?\d", CSS, re.S)


def test_fatores_tem_medida_de_leitura_e_acoes_em_linha():
    """O box Score e fatores não vira uma parede de texto: detalhe com medida e ações na mesma faixa."""
    assert ".fator__topo" in CSS
    assert re.search(r"\.fator__nome\s*\{\s*color:\s*var\(--marca-lima\)", CSS)
    assert 'html[data-tema="claro"] .fator__nome' in CSS
    assert re.search(r"\.fator__detalhe\s*\{[^}]*max-width:\s*78ch", CSS, re.S)
    assert re.search(r"\.fator__acoes\s*\{[^}]*display:\s*flex", CSS, re.S)
    assert re.search(r"\.fator__acoes > details\[open\]\s*\{[^}]*flex-basis:\s*100%", CSS, re.S)
    assert ".pergunta__resposta" in CSS
    assert re.search(r"\.perguntas li\s*\{[^}]*max-width:\s*80ch", CSS, re.S)


def test_ficha_nao_reordena_etapas_no_celular():
    """Breakpoints só ajustam espaçamento; não podem trocar a sequência investigativa."""
    blocos = re.findall(r"@media \(max-width: 759px\)\s*\{(.*?)\n\}", CSS, re.S)
    assert blocos, "breakpoint móvel não encontrado"
    assert any(".ficha-etapa" in b for b in blocos), "o breakpoint móvel não trata da ficha"
    for bloco in blocos:
        assert "order:" not in bloco
        assert "grid-template-areas" not in bloco
