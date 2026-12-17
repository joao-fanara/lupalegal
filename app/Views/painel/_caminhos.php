<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/CaminhosBeneficios.php';

/**
 * Peças de "Caminhos de verificação". Os caminhos são perguntas de conferência; não são conclusão,
 * não têm cor de risco e não alteram o score. Cada caminho é uma linha expansível nativa
 * (details/summary): sem JavaScript todas começam abertas; o script fecha as linhas e reabre a
 * trilha apontada na âncora.
 *
 * @param array<string,mixed> $c
 */
function pn_caminho_card(array $c, string $csrf, string $alvo, string $chave): string
{
    $ancora = (string) ($c['ancora'] ?? ('caminho-' . (string) ($c['id'] ?? '')));
    $titulo = (string) ($c['titulo'] ?? '');
    $rotulo = (string) ($c['rotulo_fato'] ?? 'Por que aparece');
    $porque = (string) ($c['porque'] ?? '');
    $h = '<li class="caminho" id="' . e($ancora) . '"><article class="caminho__corpo">';
    $h .= '<details class="caminho__abertura" open><summary>'
        . '<span class="caminho__linha">'
        . '<span class="caminho__titulo" role="heading" aria-level="3">' . e($titulo) . '</span>'
        . '<span class="caminho__fato"><span class="caminho__rotulo">' . e($rotulo) . ':</span> ' . e($porque) . '</span>';
    if (!empty($c['restrito'])) {
        $h .= '<span class="caminho__escopo"><span class="selo">uso restrito</span></span>';
    }
    $h .= '</span></summary><div class="caminho__detalhe">';
    if (!empty($c['resumo'])) {
        $h .= '<p class="caminho__resumo">' . e((string) $c['resumo']) . '</p>';
    }
    $h .= '<div class="caminho__grade"><div class="caminho__conferir"><h4>O que conferir</h4><ul class="caminho__passos">';
    foreach (($c['conferir'] ?? []) as $passo) {
        $h .= '<li>' . e((string) $passo) . '</li>';
    }
    $h .= '</ul></div><div class="caminho__notas">';
    $h .= '<p class="caminho__limite"><strong>O que isso não prova:</strong> ' . e((string) ($c['limites'] ?? '')) . '</p>';
    $h .= '<p class="caminho__fontes"><strong>Fontes:</strong> ' . e((string) ($c['fontes'] ?? '')) . '</p>';
    $links = [];
    foreach (($c['links'] ?? []) as $l) {
        if (!is_array($l) || !isset($l[0], $l[1])) {
            continue;
        }
        $links[] = '<a href="' . e((string) $l[1]) . '">' . e((string) $l[0]) . '</a>';
    }
    if ($links) {
        $h .= '<p class="caminho__links"><strong>Onde continuar:</strong> ' . implode(' · ', $links) . '</p>';
    }
    $h .= '</div></div>';
    if ($csrf !== '' && $alvo !== '') {
        $h .= '<details class="caminho__retorno"><summary>Deu retorno?</summary>'
            . '<form method="post" action="/painel/">'
            . '<input type="hidden" name="csrf" value="' . e($csrf) . '">'
            . '<input type="hidden" name="acao" value="caminho_feedback">'
            . '<input type="hidden" name="caminho" value="' . e((string) ($c['id'] ?? '')) . '">'
            . '<input type="hidden" name="alvo" value="' . e($alvo) . '">'
            . '<input type="hidden" name="chave" value="' . e($chave) . '">'
            . '<input type="hidden" name="volta" value="' . e(pn_volta()) . '">'
            . '<fieldset><legend>Este caminho ajudou a orientar a conferência?</legend>'
            . '<button type="submit" class="botao" name="resposta" value="ajudou">Ajudou</button> '
            . '<button type="submit" class="botao" name="resposta" value="nao_se_aplica">Não se aplica</button> '
            . '<button type="submit" class="botao" name="resposta" value="ja_sabia">Já sabia</button>'
            . '</fieldset><p class="apoio">Retorno estruturado, sem texto livre; não grava nome de pessoa nem CPF.</p>'
            . '</form></details>';
    }
    return $h . '</div></details></article></li>';
}

/**
 * Lista expansível de caminhos de uma empresa, de um contrato ou da base de benefícios.
 *
 * @param array<int,array<string,mixed>> $caminhos
 */
function pn_caminhos_rail(string $id, string $titulo, array $caminhos, string $csrf, string $alvo, string $chave, string $contexto, bool $mostrarVazio = true): string
{
    $id = (string) preg_replace('/[^A-Za-z0-9_-]/', '', $id);
    $textoId = $id . '-roteiro';
    $listaId = $id . '-lista';
    $h = '<section class="painel caminhos" aria-labelledby="' . e($id) . '" data-caminhos>'
        . '<h2 id="' . e($id) . '">' . e($titulo) . ' <span class="apoio">(' . count($caminhos) . ')</span></h2>'
        . '<p class="apoio">Caminhos são perguntas de conferência. O painel não conclui que algo tenha acontecido; ele mostra o que comparar, onde olhar e o que uma coincidência não prova.</p>';
    if ($caminhos) {
        $h .= '<ul class="caminhos__lista" id="' . e($listaId) . '" aria-label="Caminhos de verificação">';
        foreach ($caminhos as $c) {
            $h .= pn_caminho_card($c, $csrf, $alvo, $chave);
        }
        $h .= '</ul>';
        $texto = CaminhosBeneficios::textoRoteiro($caminhos, $contexto);
        $h .= '<details class="caminhos__roteiro"><summary>Copiar roteiro de verificação</summary>'
            . '<p class="campo"><label for="' . e($textoId) . '">Roteiro em texto puro, sem nome de pessoa física nem CPF</label>'
            . '<textarea readonly class="resumo__texto" id="' . e($textoId) . '" rows="14">' . e($texto) . '</textarea></p>'
            . '<p><button type="button" class="botao" data-copiar-de="' . e($textoId) . '" hidden>Copiar roteiro</button></p></details>';
    } elseif ($mostrarVazio) {
        $h .= '<p class="apoio">Nenhum caminho específico apareceu com os dados atuais. A biblioteca explica as perguntas que ainda podem ser feitas.</p>';
    }
    $h .= '<p class="apoio"><a href="/painel/caminhos">Ver a biblioteca de caminhos de verificação</a></p></section>';
    return $h;
}

/**
 * Lista vertical usada na página da biblioteca. Cada trilha vira uma linha expansível, com âncora e retorno.
 *
 * @param array<string,array<string,mixed>> $trilhas
 */
function pn_caminhos_biblioteca(array $trilhas, string $csrf): string
{
    $h = '<ul class="caminhos caminhos--biblioteca" data-caminhos aria-label="Biblioteca de caminhos de verificação">';
    foreach ($trilhas as $id => $t) {
        $card = [
            'id' => (string) $id,
            'ancora' => (string) $id,
            'titulo' => (string) ($t['titulo'] ?? ''),
            'rotulo_fato' => 'Pergunta',
            'porque' => (string) ($t['pergunta'] ?? ''),
            'resumo' => (string) ($t['resumo'] ?? ''),
            'conferir' => $t['passos'] ?? [],
            'limites' => (string) ($t['limites'] ?? ''),
            'fontes' => (string) ($t['fontes'] ?? ''),
            'links' => [['Base de benefícios fiscais', '/painel/beneficios']],
            'restrito' => empty($t['publico']),
        ];
        $h .= pn_caminho_card($card, $csrf, 'biblioteca', (string) $id);
    }
    return $h . '</ul>';
}
