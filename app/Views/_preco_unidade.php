<?php
/**
 * Preço por unidade nos despachos de contratação direta (contexto, fora do score), da ficha do painel. Nunca na ficha pública.
 *
 * @var array $preco  Empresas::precosUnidade()
 * @var string $idPreco  id do título, para o aria-labelledby
 */
declare(strict_types=1);
$brl = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>
<section class="painel capacidade" aria-labelledby="<?= e($idPreco) ?>"><h2 id="<?= e($idPreco) ?>">Preço por unidade nos despachos <span class="apoio">(contexto, fora do score)</span></h2>
<?php foreach ($preco['saltos'] as $s): ?>
  <div class="aviso"><p>Preço por <?= e(($s['fonte'] ?? '') === 'siga' ? 'unidade do item ' . $s['id_item'] : Empresas::rotuloUnidade($s['unidade'])) ?> subiu de <?= e($brl((float)$s['anterior'])) ?> para <?= e($brl((float)$s['preco'])) ?> (<?= e(number_format((float)$s['vezes'], 1, ',', '.')) ?> vezes) em <?= e(data_br($s['data'])) ?>. É indício para verificação, não prova: o objeto pode ter mudado.</p></div>
<?php endforeach; ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Itens de contrato do SIGA (R$ 100 mil ou mais), despachos de dispensa e inexigibilidade e extratos de contrato com quantidade lida, do mais antigo ao mais novo</caption>
    <thead><tr><th scope="col">Data</th><th scope="col">Órgão</th><th scope="col">Quantidade</th><th scope="col">Valor</th><th scope="col">Preço por unidade</th><th scope="col">Fonte</th><th scope="col">Publicação</th></tr></thead>
    <tbody>
<?php foreach ($preco['linhas'] as $l): ?>
      <tr><th scope="row"><?= e(data_br($l['data'])) ?></th><td><?= e((string)($l['orgao'] ?? '')) ?></td>
        <td><?= e(number_format((int)$l['quantidade'], 0, ',', '.')) ?> <?= e($l['fonte'] === 'siga' ? $l['unidade'] . ' (item ' . $l['id_item'] . ': ' . mb_substr((string)$l['descricao'], 0, 80) . ')' : Empresas::rotuloUnidade($l['unidade'], (int)$l['quantidade'] !== 1)) ?></td>
        <td><?= e($brl((float)$l['valor'])) ?></td><td><?= e($brl((float)$l['preco'])) ?><?= $l['salto'] ? ' (salto)' : '' ?></td>
        <td><?= e(['siga' => 'item do contrato (SIGA)', 'extrato' => 'extrato do contrato', 'despacho' => 'despacho'][$l['fonte']] ?? $l['fonte']) ?></td>
        <td><?= $l['fonte'] === 'siga' ? 'Contratação ' . e((string)$l['processo']) : '<a href="' . e(portal('/ato/' . rawurlencode((string)$l['ato_id']))) . '">Abrir a publicação no Diário</a>' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="apoio">Fonte: itens dos contratos do Portal de Compras (SIGA) e, para o que não está lá, o texto do despacho ou do extrato no Diário Oficial (o mesmo contrato conta uma vez, pela primeira fonte); quantidade, unidade e valor saem de padrões de texto e o que for ambíguo fica de fora. Confira no despacho.</p>
</section>
