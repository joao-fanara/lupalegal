<?php
/**
 * Inexigibilidade em várias unidades (contexto, fora do score), da ficha do painel e do relatório da área interna. Nunca na ficha pública.
 *
 * @var array $inex  Empresas::inexigibilidades()
 * @var string $idInex  id do título, para o aria-labelledby
 */
declare(strict_types=1);
$brl = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$dia = static fn(string $d): string => date('d/m/Y', (int)strtotime($d));
?>
<section class="painel capacidade" aria-labelledby="<?= e($idInex) ?>"><h2 id="<?= e($idInex) ?>">Contratada por inexigibilidade em <?= (int)$inex['n'] ?> unidades <span class="apoio">(contexto, fora do score)</span></h2>
<?php if (!empty($inex['serie'])): $sr = $inex['serie']; ?>
  <div class="aviso"><p><strong>Inexigibilidade em série:</strong> <?= (int)$sr['unidades'] ?> unidades em até 180 dias (de <?= e($dia($sr['de'])) ?> a <?= e($dia($sr['ate'])) ?>), <?= e($brl($sr['valor'])) ?>.
    <?php if (!empty($inex['reforcos'])): ?>Reforços: <?= e(implode('; ', $inex['reforcos'])) ?>.<?php endif; ?>
    É contexto para verificação, fora do score, e não prova de irregularidade.</p></div>
<?php endif; ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <thead><tr><th scope="col">Unidade</th><th scope="col">Contratos</th><th scope="col">Valor</th><th scope="col">Período</th></tr></thead>
    <tbody>
<?php foreach ($inex['unidades'] as $u): ?>
      <tr><td><?= e($u['unidade']) ?></td><td><?= (int)$u['n'] ?></td><td><?= e($brl($u['valor'])) ?></td><td><?= e($dia($u['de'])) ?><?= $u['de'] !== $u['ate'] ? ' a ' . e($dia($u['ate'])) : '' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="apoio">Inexigibilidade em vários órgãos é comum e legítima para concessionárias (luz, água), Correios, cursos e vale-transporte. Merece atenção quando o objeto é serviço por notória especialização ou evento: foi o padrão de casos apontados pela CGE-RJ em 2026 (ação coordenada do Decreto 50.254).</p>
  <p class="apoio">Fonte: Portal de Compras (SIGA). Contexto para verificação, não pontua e não é prova de irregularidade.</p>
</section>
