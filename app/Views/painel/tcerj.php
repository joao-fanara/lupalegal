<?php
/**
 * Cobertura da coleta do TCE-RJ (RF-TCE-4): quantas raízes de CNPJ já foram consultadas e o que foi gravado. Leitura pura.
 *
 * @var array $acesso
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$c = Empresas::coberturaTcerj();
$n = static fn (int|float|null $v): string => number_format((float) $v, 0, ',', '.');
$dias = static fn (int|float|null $v): string => $v === null ? '—' : $n($v) . ($v == 1 ? ' dia' : ' dias');
ob_start();
?>
<h1 class="titulo">Cobertura do TCE-RJ</h1>
<p class="apoio">Leitura pura: nada aqui muda score, fila ou classificação.</p>
<?php if ($c === null): ?>
<p class="apoio">A coleta do TCE-RJ ainda não foi instalada neste banco (migração 055).</p>
<?php else: ?>
<section class="painel" aria-labelledby="t-raizes">
  <h2 id="t-raizes">Raízes de CNPJ</h2>
  <p class="apoio">Elegíveis: raízes de 8 dígitos dos contratos do Diário e do SIGA, as mesmas da fila da coleta.</p>
  <div class="tabela-rolagem">
  <table class="tabela">
    <tbody>
      <tr><th scope="row">Elegíveis</th><td class="num"><?= e($n($c['elegiveis'])) ?></td></tr>
      <tr><th scope="row">Nunca consultadas</th><td class="num"><?= e($n($c['status']['nunca'])) ?></td></tr>
      <tr><th scope="row">Consulta completa (ok)</th><td class="num"><?= e($n($c['status']['ok'])) ?></td></tr>
      <tr><th scope="row">Consulta parcial</th><td class="num"><?= e($n($c['status']['parcial'])) ?></td></tr>
      <tr><th scope="row">Última consulta com erro</th><td class="num"><?= e($n($c['status']['erro'])) ?></td></tr>
      <tr><th scope="row">Fora do formato numérico (não entram na fila)</th><td class="num"><?= e($n($c['fora_do_formato'])) ?></td></tr>
    </tbody>
  </table>
  </div>
</section>

<section class="painel" aria-labelledby="t-idade">
  <h2 id="t-idade">Idade da última consulta sem erro</h2>
  <div class="tabela-rolagem">
  <table class="tabela">
    <tbody>
      <tr><th scope="row">Mais antiga</th><td class="num"><?= e($dias($c['mais_antiga_dias'])) ?></td></tr>
      <tr><th scope="row">Mediana</th><td class="num"><?= e($dias($c['mediana_dias'])) ?></td></tr>
      <tr><th scope="row">Último lote</th><td class="num"><?= e($c['ultimo_lote'] ? data_br((string) $c['ultimo_lote']) : '—') ?></td></tr>
    </tbody>
  </table>
  </div>
</section>

<section class="painel" aria-labelledby="t-docs">
  <h2 id="t-docs">Documentos gravados</h2>
  <div class="tabela-rolagem">
  <table class="tabela">
    <tbody>
      <tr><th scope="row">Documentos (linhas)</th><td class="num"><?= e($n((int) $c['docs']['documentos'])) ?></td></tr>
      <tr><th scope="row">Documentos distintos (GUID)</th><td class="num"><?= e($n((int) $c['docs']['guids'])) ?></td></tr>
      <tr><th scope="row">Processos distintos</th><td class="num"><?= e($n((int) $c['docs']['processos'])) ?></td></tr>
      <tr><th scope="row">Raízes com documento</th><td class="num"><?= e($n((int) $c['docs']['raizes'])) ?></td></tr>
    </tbody>
  </table>
  </div>
  <h3>Documentos por medida (leitura automática)</h3>
  <div class="tabela-rolagem">
  <table class="tabela">
    <thead><tr><th scope="col">Medida</th><th scope="col" class="num">Documentos</th></tr></thead>
    <tbody>
<?php foreach (pn_tcerj_medidas() as $k => $rotulo): ?>
      <tr><th scope="row"><?= e($rotulo) ?></th><td class="num"><?= e($n($c['medidas'][$k] ?? 0)) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Cobertura do TCE-RJ';
require __DIR__ . '/_layout.php';
