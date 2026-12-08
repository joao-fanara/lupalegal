<?php
/**
 * Série entre os anos: uma linha por item, uma coluna por ano com o valor e uma mini-barra (na escala da própria linha, para
 * ver a trajetória), e a variação do primeiro ao último ano em que o item existe. Ano sem o item: "—".
 *
 * @var list<array<string,mixed>> $linhas  de Ploa::montarSerie
 * @var list<int> $anosSerie
 * @var int $anoEscolhido
 * @var string $legenda   <caption> da tabela
 * @var string $coluna    cabeçalho da primeira coluna
 */
declare(strict_types=1);
?>
<div class="tabela-rolante">
  <table class="tabela-atos ploa-tabela ploa-serie">
    <caption><?= e($legenda) ?></caption>
    <thead><tr><th scope="col"><?= e($coluna) ?></th>
<?php foreach ($anosSerie as $a): ?>
      <th scope="col" class="num<?= $a === $anoEscolhido ? ' ploa-escolhido' : '' ?>"><?= $a ?></th>
<?php endforeach; ?>
      <th scope="col" class="num">Variação</th></tr></thead>
    <tbody>
<?php foreach ($linhas as $l): $maxLinha = max(1, ...array_map('intval', array_filter($l['valores'], static fn ($v) => $v !== null))); ?>
      <tr>
        <th scope="row"><?= e($l['nome']) ?></th>
<?php foreach ($anosSerie as $a): $v = $l['valores'][$a]; ?>
        <td class="num<?= $a === $anoEscolhido ? ' ploa-escolhido' : '' ?>">
<?php if ($v === null): ?>
          <span title="não existia neste projeto" aria-hidden="true">—</span><span class="oculto-visualmente">não existia neste projeto</span>
<?php else: ?>
          <span class="ploa-cel__valor"><?= e(Ploa::curta($v)) ?></span>
          <?= Ploa::barra((float) $v, 0.0, (float) $maxLinha) ?>
<?php endif; ?>
        </td>
<?php endforeach; ?>
        <td class="num">
<?php if ($l['variacao'] === null): ?>
          <span title="sem dois anos para comparar">—</span>
<?php else: ?>
          <strong class="<?= $l['variacao'] < 0 ? 'ploa-queda' : 'ploa-alta' ?>"><?= e(Ploa::pctVar($l['variacao'])) ?></strong>
<?php if ($l['primeiro'] !== min($anosSerie) || $l['ultimo'] !== max($anosSerie)): ?>
          <span class="ploa-cel__faixa"><?= $l['primeiro'] ?>–<?= $l['ultimo'] ?></span>
<?php endif; ?>
<?php endif; ?>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
