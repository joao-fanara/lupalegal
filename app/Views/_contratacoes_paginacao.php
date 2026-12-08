<?php declare(strict_types=1); ?>
<?php if ($dados['paginas'] > 1): ?>
<nav class="contratacoes-paginacao" aria-label="Páginas dos resultados">
<?php if ($dados['pagina'] > 1): ?><a class="botao-leve" href="<?= e($link(['pagina'=>$dados['pagina']-1])) ?>">Anterior</a><?php endif; ?>
  <span>Página <?= $dados['pagina'] ?> de <?= $dados['paginas'] ?></span>
<?php if ($dados['pagina'] < $dados['paginas']): ?><a class="botao-leve" href="<?= e($link(['pagina'=>$dados['pagina']+1])) ?>">Próxima</a><?php endif; ?>
</nav>
<?php endif; ?>
