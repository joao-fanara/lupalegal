<?php
/**
 * Lista de eventos de Empresas::linhaDoTempo. Usa só o que a linha traz: com restrito = false não há nome nem CPF para mostrar.
 *
 * @var array $lt        saída de Empresas::linhaDoTempo
 * @var bool  $compacto  lista fina (relatório), em vez da lista com selo
 */
declare(strict_types=1);
?>
<?php if ($compacto ?? false): ?>
<ul class="empresas-detalhe">
<?php foreach ($lt as $i): ?>
  <li><?= $i['data'] ? e(data_br($i['data'])) : 'sem data' ?>: <?= e($i['rotulo']) ?> <span class="apoio">(<?= e($i['fonte']) ?>)</span></li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<ol class="quadro empresas-tempo">
<?php foreach ($lt as $i): ?>
  <li><?php if ($i['data']): ?><time datetime="<?= e($i['data']) ?>"><?= e(data_br($i['data'])) ?></time><?php else: ?><span>sem data</span><?php endif; ?>
    <span><?= e($i['rotulo']) ?></span> <span class="apoio"><?= e($i['fonte']) ?></span></li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
