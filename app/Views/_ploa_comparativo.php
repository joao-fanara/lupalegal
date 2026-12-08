<?php
/**
 * Comparativo entre dois projetos de lei: por item, a barra do ano anterior e a do atual, com a variação. Só se chama
 * quando existe um ano anterior; com um ano só, quem chama não inclui este bloco.
 *
 * @var list<array{nome:string,antes:int,agora:int}> $itens
 * @var int $anoAntes
 * @var int $anoAgora
 */
declare(strict_types=1);

$max = max(1, ...array_map(static fn (array $i): int => max($i['antes'], $i['agora']), $itens));
?>
<ul class="ploa-lista ploa-comparativo" aria-label="Comparativo entre o PLOA <?= $anoAntes ?> e o PLOA <?= $anoAgora ?>">
<?php foreach ($itens as $i): $v = Ploa::variacao($i['antes'], $i['agora']); ?>
  <li class="ploa-linha ploa-linha--par">
    <span class="ploa-nome"><?= e($i['nome']) ?></span>
    <span class="ploa-par">
      <span class="ploa-par__linha"><span class="ploa-ano"><?= $anoAntes ?></span><?= Ploa::barra((float) $i['antes'], 0.0, (float) $max) ?><span class="ploa-par__valor"><?= e(Ploa::curta($i['antes'])) ?></span></span>
      <span class="ploa-par__linha"><span class="ploa-ano"><?= $anoAgora ?></span><?= Ploa::barra((float) $i['agora'], 0.0, (float) $max) ?><span class="ploa-par__valor"><?= e(Ploa::curta($i['agora'])) ?></span></span>
    </span>
    <span class="ploa-valor"><strong class="<?= $v !== null && $v < 0 ? 'ploa-queda' : 'ploa-alta' ?>"><?= e(Ploa::pctVar($v)) ?></strong></span>
  </li>
<?php endforeach; ?>
</ul>
