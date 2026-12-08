<?php
/**
 * Capacidade econômica (contexto, fora do score), da ficha do painel e do relatório da área interna. Nunca na ficha pública.
 *
 * @var array $cap  Empresas::capacidadeDaRaiz()
 * @var string $idCap  id do título, para o aria-labelledby
 */
declare(strict_types=1);
$brl = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>
<section class="painel capacidade" aria-labelledby="<?= e($idCap) ?>"><h2 id="<?= e($idCap) ?>">Capacidade econômica <span class="apoio">(contexto, fora do score)</span></h2>
  <dl class="dados">
    <dt>Capital social</dt><dd><?= $cap['capital'] !== null ? e($brl($cap['capital'])) : 'não informado' ?></dd>
    <dt>Porte declarado</dt><dd><?= e($cap['porte']) ?></dd>
    <dt>Contratado no SIGA, maior ano</dt><dd><?= $cap['ano'] !== null ? e($brl($cap['valor_ano']) . ' em ' . $cap['ano']) : 'nenhum contrato no SIGA' ?></dd>
    <dt>Contratado no SIGA, total</dt><dd><?= e($brl($cap['total'])) ?></dd>
    <dt>Maior ano sobre o capital</dt><dd><?= $cap['razao'] !== null ? e(number_format($cap['razao'], 1, ',', '.')) . ' vez(es)' : '—' ?></dd>
  </dl>
<?php foreach ($cap['avisos'] as $aviso): ?>
  <p class="aviso"><?= e($aviso) ?></p>
<?php endforeach; ?>
  <p class="apoio">Fonte: Receita (edição <?= e($cap['edicao']) ?>) e Portal de Compras (SIGA). Contexto para verificação, não pontua e não é prova de irregularidade.</p>
</section>
