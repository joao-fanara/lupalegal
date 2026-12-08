<?php
declare(strict_types=1);
$nomes_meses = ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
$maximo = max(1,...array_values($dados['meses']));
$teto = $maximo > 5 ? (int)(ceil($maximo/5)*5) : $maximo;
?>
<figure class="quadro grafico-prazos contratacoes-grafico">
  <figcaption><strong><?= e($titulo_grafico) ?> — <?= $f['ano'] ?></strong>
    <span class="apoio"><?= array_sum($dados['meses']) ?> <?= e($unidade_grafico) ?> neste gráfico.</span></figcaption>
  <div class="contratacoes-chart-scroll" tabindex="0" role="region" aria-label="Gráfico mensal com rolagem horizontal">
  <svg class="grafico contratacoes-svg" viewBox="0 0 780 230" role="img" aria-label="<?= e($titulo_grafico . ' em ' . $f['ano'] . '. Dados por mês na tabela após o gráfico.') ?>">
<?php foreach ([0,$teto] as $valor): $y=190-150*$valor/$teto; ?>
    <line class="grade" x1="38" x2="774" y1="<?= $y ?>" y2="<?= $y ?>"/>
    <text class="eixo" x="28" y="<?= $y+5 ?>" text-anchor="end"><?= $valor ?></text>
<?php endforeach; ?>
<?php foreach ($dados['meses'] as $mes=>$n): $x=38+($mes-1)*61.3; $h=150*$n/$teto; ?>
    <g><title><?= e($nomes_meses[$mes-1].'/'.$f['ano'].': '.$n.' '.$unidade_grafico) ?></title>
      <rect class="contratacoes-barra" x="<?= round($x+12,1) ?>" y="<?= round(190-$h,1) ?>" width="35" height="<?= round($h,1) ?>" rx="3"/>
<?php if ($n): ?><text class="eixo" x="<?= round($x+29.5,1) ?>" y="<?= round(181-$h,1) ?>" text-anchor="middle"><?= $n ?></text><?php endif; ?>
      <text class="eixo" x="<?= round($x+29.5,1) ?>" y="215" text-anchor="middle"><?= e($nomes_meses[$mes-1]) ?></text>
    </g>
<?php endforeach; ?>
  </svg></div>
  <details class="contratacoes-dados"><summary>Dados do gráfico por mês</summary>
    <table class="tabela-atos"><caption><?= e($titulo_grafico) ?> em <?= $f['ano'] ?></caption>
      <thead><tr><th scope="col">Mês</th><th scope="col"><?= e(ucfirst($unidade_grafico)) ?></th></tr></thead>
      <tbody><?php foreach ($dados['meses'] as $mes=>$n): ?><tr><th scope="row"><?= e($nomes_meses[$mes-1]) ?></th><td><?= $n ?></td></tr><?php endforeach; ?></tbody>
    </table>
  </details>
</figure>
