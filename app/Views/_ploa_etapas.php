<?php
/**
 * O total do Estado em cada etapa do orçamento (proposta, aprovado pela Alerj e, quando houver, LOA sancionada), com a diferença
 * da primeira para a última. Só totais: o valor por órgão de uma etapa depende de anexo oficial.
 *
 * @var array{conferido_em:string,etapas:list<array<string,mixed>>} $etapas  de Ploa::etapas
 * @var array<string,mixed> $ultima  a etapa mais recente
 * @var int $ano
 */
declare(strict_types=1);
$primeira = $etapas['etapas'][0];
$rubricas = ['despesa' => 'Despesa total', 'despesa_fiscal' => 'Despesa do Orçamento Fiscal', 'despesa_seguridade' => 'Despesa da Seguridade Social',
    'receita_bruta' => 'Receita bruta', 'deducoes' => 'Deduções da receita', 'receita_liquida' => 'Receita líquida', 'deficit' => 'Déficit previsto'];
?>
<section class="quadro" aria-labelledby="t-ploa-etapas">
  <h2 id="t-ploa-etapas">Orçamento <?= $ano ?>: proposta e valor aprovado</h2>
  <p class="apoio">Total do Estado, em reais. O déficit é a despesa total menos a receita líquida.</p>
  <div class="tabela-rolante">
    <table class="tabela-atos ploa-tabela ploa-etapas">
      <caption class="oculto-visualmente">Total do Estado em cada etapa do orçamento de <?= $ano ?></caption>
      <thead><tr><th scope="col">Item</th>
<?php foreach ($etapas['etapas'] as $etapa): ?>
        <th scope="col" class="num"><?= e($etapa['rotulo']) ?></th>
<?php endforeach; ?>
        <th scope="col" class="num">Diferença</th></tr></thead>
      <tbody>
<?php foreach ($rubricas as $chave => $nome): ?>
        <tr><th scope="row"><?= e($nome) ?></th>
<?php foreach ($etapas['etapas'] as $etapa): ?>
          <td class="num"><?= e(Ploa::moeda($etapa['valores'][$chave])) ?></td>
<?php endforeach; ?>
          <td class="num"><?= e(Ploa::diferenca($primeira['valores'][$chave], $ultima['valores'][$chave])) ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <h3 class="ploa-poder">Fontes</h3>
  <ul class="ploa-notas">
<?php foreach ($etapas['etapas'] as $etapa): foreach ($etapa['fontes'] as $fonte): ?>
    <li><?= e($etapa['rotulo']) ?>: <a href="<?= e($fonte['url']) ?>" rel="noopener"><?= e($fonte['titulo']) ?></a></li>
<?php endforeach; endforeach; ?>
  </ul>
  <p class="apoio">Situação conferida em <?= e(data_br($etapas['conferido_em'])) ?>. Os PDFs do Diário Oficial servem para consulta e não têm valor legal.</p>
</section>
