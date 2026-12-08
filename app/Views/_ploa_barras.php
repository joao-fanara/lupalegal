<?php
/**
 * Lista de barras horizontais empilhadas (Tesouro x outras fontes), uma linha por item, do maior para o menor.
 *
 * @var list<array{nome:string,tesouro:int,outras:int}> $linhas
 * @var int|float $todo     base do percentual de cada linha
 * @var string $rotulo      nome da lista para o leitor de tela
 * @var bool $dividido      false para valores sem divisão entre Tesouro e outras fontes (as unidades)
 */
declare(strict_types=1);

$dividido = $dividido ?? true;
$max = max(1, ...array_map(static fn (array $l): int => $l['tesouro'] + $l['outras'], $linhas));
?>
<ul class="ploa-lista" aria-label="<?= e($rotulo) ?>">
<?php foreach ($linhas as $l): $total = $l['tesouro'] + $l['outras']; ?>
  <li class="ploa-linha">
    <span class="ploa-nome"><?= e($l['nome']) ?></span>
    <?= Ploa::barra((float) $l['tesouro'], (float) $l['outras'], (float) $max) ?>
    <span class="ploa-valor"><strong><?= e(Ploa::curta($total)) ?></strong> <span class="ploa-pct"><?= e(Ploa::pct($total, $todo)) ?></span></span>
  </li>
<?php endforeach; ?>
</ul>
<?php if ($dividido): ?>
<p class="ploa-legenda"><span class="ploa-chave ploa-chave--t" aria-hidden="true"></span> Tesouro
  <span class="ploa-chave ploa-chave--o" aria-hidden="true"></span> Outras fontes</p>
<?php endif; ?>
