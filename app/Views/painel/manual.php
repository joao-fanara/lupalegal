<?php
/**
 * O manual conceitual do painel. O HTML vem de app/dados/manual-painel.html, GERADO por tools/manual_painel.py a partir de
 * docs/manual-painel.md (a fonte oficial). Nunca edite o HTML à mão: AGENTS.md, "Regra: manual do Painel de Indícios RJ".
 * @var array $acesso
 */
declare(strict_types=1);
$arquivo = RAIZ . '/app/dados/manual-painel.html';
$html = is_file($arquivo) ? (string) file_get_contents($arquivo) : '';
$conteudo = $html === ''
    ? '<h1 class="titulo">Manual</h1><p class="apoio">O manual ainda não foi gerado neste servidor.</p>'
    : '<h1 class="titulo">Manual</h1><article class="manual">' . $html . '</article>';
$titulo = 'Manual';
require __DIR__ . '/_layout.php';
