<?php

declare(strict_types=1);

$titulo = 'Leis estaduais';
$descricao = 'Consulte leis estaduais do Rio de Janeiro e leia o texto publicado no Diário Oficial.';
$css_extra = '/assets/css/leis.css';
$anos = array_keys($acervo['por_ano'] ?? []);
$primeiroAno = $anos ? min($anos) : '';
$ultimoAno = $anos ? max($anos) : '';
$semFiltro = $q === '' && $tipo === '' && $ano === '';
$linkPagina = static function (int $n) use ($q, $tipo, $ano): string {
    $parametros = array_filter(
        ['q' => $q, 'tipo' => $tipo, 'ano' => $ano, 'pagina' => $n > 1 ? $n : null],
        static fn ($v): bool => $v !== null && $v !== '');
    return '/leis' . ($parametros ? '?' . http_build_query($parametros) : '');
};
ob_start();
?>
<h1>Leis estaduais</h1>
<p class="prosa">Busque pelo número ou pelo assunto e leia o texto publicado no Diário Oficial.</p>
<p class="prosa"><strong>Acervo.</strong> <?= number_format((int) ($acervo['total'] ?? 0), 0, ',', '.') ?> leis de
<?= e((string) $primeiroAno) ?> a <?= e((string) $ultimoAno) ?>, com texto completo de
<?= number_format((int) ($acervo['com_texto'] ?? 0), 0, ',', '.') ?> publicações do Diário Oficial.
<?php if (!empty($acervo['numero_repetido'])): ?>
  <?= (int) $acervo['numero_repetido'] ?> <?= $acervo['numero_repetido'] === 1 ? 'numeração tem' : 'numerações têm' ?>
  mais de uma publicação, mantidas separadas.
<?php endif; ?>
</p>
<p class="apoio">Para reuso em outros sistemas: <a href="/dados/leis.jsonl.gz">catálogo em JSONL compactado</a>
e <a href="/dados/manifesto.json">manifesto com hash e contagens</a>.</p>

<form class="quadro quadro--filtros" action="/leis" method="get" role="search" aria-label="Buscar leis">
  <label for="lei-q">Número ou assunto</label>
  <div class="busca">
    <input id="lei-q" type="search" name="q" value="<?= e($q) ?>" maxlength="160"
           placeholder="Lei 11.182 ou educação de jovens e adultos">
    <button type="submit" class="busca__botao">Buscar</button>
  </div>
  <div class="grade-filtros">
    <p class="campo">
      <label for="lei-tipo">Tipo</label>
      <select id="lei-tipo" name="tipo">
        <option value="">Todos</option>
        <option value="ordinaria"<?= $tipo === 'ordinaria' ? ' selected' : '' ?>>Lei ordinária</option>
        <option value="complementar"<?= $tipo === 'complementar' ? ' selected' : '' ?>>Lei complementar</option>
      </select>
    </p>
    <p class="campo">
      <label for="lei-ano">Ano</label>
      <select id="lei-ano" name="ano">
        <option value="">Todos</option>
<?php foreach ($anos as $opcao): ?>
        <option value="<?= $opcao ?>"<?= $ano === (string) $opcao ? ' selected' : '' ?>><?= $opcao ?></option>
<?php endforeach; ?>
      </select>
    </p>
  </div>
<?php if (!$semFiltro): ?>
  <a href="/leis">Limpar filtros</a>
<?php endif; ?>
</form>

<h2>
<?php if ($semFiltro): ?>
  As <?= count($resultados) ?> mais recentes de <?= number_format($total, 0, ',', '.') ?> leis
<?php else: ?>
  <?= number_format($total, 0, ',', '.') ?> <?= $total === 1 ? 'lei encontrada' : 'leis encontradas' ?>
<?php endif; ?>
</h2>
<?php if (!$resultados): ?>
<p class="prosa">Tente outro número ou use menos palavras. Para ampliar a pesquisa, <a href="/busca">busque nos atos do Diário Oficial</a>.</p>
<?php else: ?>
<ol class="cartoes cartoes--leis" start="<?= ($pagina - 1) * $por_pagina + 1 ?>">
<?php foreach ($resultados as $lei): ?>
  <li class="cartao-ato">
    <a class="cartao-ato__nome" href="/leis/<?= e($lei['id']) ?>"><?= e($lei['titulo']) ?></a>
    <p class="cartao-ato__meta">Publicado em <?= data_br($lei['edicao']) ?><?php if (($lei['texto_chars'] ?? 0) === 0): ?> · somente identificação<?php endif; ?></p>
    <p class="cartao-ato__ementa"><?= e($lei['ementa']) ?></p>
  </li>
<?php endforeach; ?>
</ol>
<?php if ($paginas > 1): ?>
<nav class="paginacao" aria-label="Páginas de resultados">
<?php if ($pagina > 1): ?>
  <a class="paginacao__passo" href="<?= e($linkPagina($pagina - 1)) ?>">‹ Anterior</a>
<?php else: ?>
  <span class="paginacao__passo" aria-disabled="true">‹ Anterior</span>
<?php endif; ?>
<?php foreach (janela_paginas($pagina, $paginas) as $n): ?>
<?php if ($n === null): ?>
  <span class="paginacao__buraco" aria-hidden="true">…</span>
<?php elseif ($n === $pagina): ?>
  <a class="paginacao__numero" href="<?= e($linkPagina($n)) ?>" aria-current="page" aria-label="Página <?= $n ?>"><?= number_format($n, 0, ',', '.') ?></a>
<?php else: ?>
  <a class="paginacao__numero" href="<?= e($linkPagina($n)) ?>" aria-label="Página <?= $n ?>"><?= number_format($n, 0, ',', '.') ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($pagina < $paginas): ?>
  <a class="paginacao__passo" href="<?= e($linkPagina($pagina + 1)) ?>">Próxima ›</a>
<?php else: ?>
  <span class="paginacao__passo" aria-disabled="true">Próxima ›</span>
<?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
require __DIR__ . '/layout.php';
