<?php
/** Alternativa móvel do zoom, a partir dos mesmos dados da tabela desktop. */
$cartoes = $zoom['decretos'];
$tem_lido = count(array_filter($cartoes, static fn (array $d): bool => $d['acr_total'] !== null)) > 0;
$cartoes[] = ['numero' => 'Total verificado no ano', 'ato_id' => null, 'data_pub' => null, 'data_decreto' => null,
    'declarado' => null, 'status' => null, 'acr' => $total_uo['acr'], 'red' => $total_uo['red'],
    'acr_total' => $tem_lido ? $zoom['acr_ano'] : null, 'red_total' => $tem_lido ? $zoom['red_ano'] : null,
    'acumulado_acr' => $tem_lido ? $zoom['acr_ano'] : null, 'acumulado_red' => $tem_lido ? $zoom['red_ano'] : null];
$exato = static fn (?float $v): string => $v === null ? '—' : e(Credito::brl($v));
?>
<div class="creditos-cards" aria-label="Decretos do ano, em cards">
<?php foreach ($cartoes as $card): ?>
  <article class="credito-card<?= $card['ato_id'] === null ? ' credito-card--total' : '' ?>">
    <header class="credito-card__cabeca">
      <h4><?php if ($card['ato_id'] !== null): ?><a href="<?= Acervo::SECAO_SECTI ?>/creditos/<?= e(rawurlencode((string) $card['ato_id'])) ?>">Decreto <?= e((string) $card['numero']) ?></a><?php else: ?><?= e($card['numero']) ?><?php endif; ?></h4>
      <?php if ($card['status'] !== null): ?><?= $selo[$card['status']] ?><?php endif; ?>
    </header>
    <dl class="credito-card__valores">
<?php if ($card['ato_id'] !== null): ?>
      <div><dt>Publicado</dt><dd><?= e(data_br($card['data_pub'])) ?></dd></div>
      <div><dt>Data do decreto</dt><dd><?= e(data_br($card['data_decreto'])) ?></dd></div>
      <div><dt>Valor declarado</dt><dd><?= $exato($card['declarado']) ?></dd></div>
<?php endif; ?>
      <div><dt>Acréscimo do sistema</dt><dd><?= $exato($card['acr_total']) ?></dd></div>
      <div><dt>Redução do sistema</dt><dd><?= $exato($card['red_total']) ?></dd></div>
      <div><dt>Acumulado acréscimo</dt><dd><?= $exato($card['acumulado_acr']) ?></dd></div>
      <div><dt>Acumulado redução</dt><dd><?= $exato($card['acumulado_red']) ?></dd></div>
    </dl>
    <details class="credito-card__unidades">
      <summary>Valores por unidade</summary>
      <dl>
<?php foreach (Credito::UOS as $cod => $sigla): ?>
        <div><dt><?= e($sigla) ?> <small><?= e((string) $cod) ?></small></dt>
          <dd><span>Acréscimo</span><strong><?= $exato($card['acr'][$cod]) ?></strong><span>Redução</span><strong><?= $exato($card['red'][$cod]) ?></strong></dd></div>
<?php endforeach; ?>
      </dl>
    </details>
  </article>
<?php endforeach; ?>
</div>
