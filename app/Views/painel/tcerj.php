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
$dias = static fn (int|float|null $v): string => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',') . ($v == 1 ? ' dia' : ' dias');
$quando = static fn (?string $v): string => $v ? data_br($v) : '—';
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
  <h2 id="t-idade">Última tentativa e última consulta válida</h2>
  <p class="apoio">A tentativa pode ter dado erro; a consulta válida é a última que terminou ok ou parcial. A idade conta da consulta válida, só das raízes elegíveis que têm uma.</p>
<?php if (!$c['migracao_056']): ?>
  <p class="aviso" role="note">Migração 056 pendente: indicadores de última consulta válida, quedas e descartes indisponíveis.</p>
  <div class="tabela-rolagem">
  <table class="tabela">
    <tbody>
      <tr><th scope="row">Última tentativa</th><td class="num"><?= e($quando($c['ultima_tentativa'])) ?></td></tr>
    </tbody>
  </table>
  </div>
<?php else: ?>
  <div class="tabela-rolagem">
  <table class="tabela">
    <tbody>
      <tr><th scope="row">Última tentativa</th><td class="num"><?= e($quando($c['ultima_tentativa'])) ?></td></tr>
      <tr><th scope="row">Última consulta válida</th><td class="num"><?= e($quando($c['ultima_valida'])) ?></td></tr>
      <tr><th scope="row">Idade da consulta válida: mediana</th><td class="num"><?= e($dias($c['idade_mediana'])) ?></td></tr>
      <tr><th scope="row">Idade da consulta válida: percentil 95</th><td class="num"><?= e($dias($c['idade_p95'])) ?></td></tr>
      <tr><th scope="row">Idade da consulta válida: máxima</th><td class="num"><?= e($dias($c['idade_max'])) ?></td></tr>
      <tr><th scope="row">Raízes com erro na última tentativa e consulta válida anterior</th><td class="num"><?= e($n($c['erro_com_valida'])) ?></td></tr>
      <tr><th scope="row">Raízes que caíram para zero documentos na última consulta</th><td class="num"><?= e($n($c['quedas'])) ?></td></tr>
      <tr><th scope="row">Documentos descartados na última consulta, por formato</th><td class="num"><?= e($n($c['descartados_formato'])) ?></td></tr>
      <tr><th scope="row">Documentos descartados na última consulta, sem o CNPJ no recorte</th><td class="num"><?= e($n($c['descartados_sem_cnpj'])) ?></td></tr>
    </tbody>
  </table>
  </div>
<?php if ($c['quedas'] > 0): ?>
  <p class="aviso" role="note">Mudança brusca: confira se a fonte mudou de formato.</p>
<?php endif; ?>
<?php endif; ?>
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
