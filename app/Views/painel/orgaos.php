<?php
/**
 * Aba Órgãos: exposição de cada pasta a fornecedores com indício. Não avalia o órgão; orienta a verificação.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_orgaos.php';
ob_start();
$d = Empresas::riscosContratosEmCache();
$periodos = Empresas::periodosOrgao($d['por_orgao'] ?? []);
$periodo = pn_periodo($periodos);
[$porPasta, $foraDaAba] = Empresas::soPastas($d['por_orgao'] ?? [], $periodo);
$x = Empresas::exposicaoOrgaos($porPasta, 30, $periodo);
$ordem = pn_orgaos_ordem();
$grandes = pn_orgaos_ordenar(array_filter($x['pastas'], static fn ($p) => !$p['pequena']), $ordem);
$pequenas = pn_orgaos_ordenar(array_filter($x['pastas'], static fn ($p) => $p['pequena']), 'contratos');
$rotulos = ['sancao' => 'sanção na assinatura', 'indicio' => 'indício', 'contratos' => 'contratos avaliados'];
?>
<p><a class="botao" href="/painel/fluxos">Explorar fluxos de contratação</a></p>
<h1 class="titulo">Órgãos: exposição a fornecedores com indício</h1>
<?= pn_aviso_orgaos() ?>
<?= pn_periodo_pilulas('/painel/orgaos', $periodos, $periodo, $ordem !== 'sancao' ? ['ordem' => $ordem] : []) ?>
<section class="painel" aria-labelledby="o-lista">
  <h2 id="o-lista">Pastas com <?= (int) $x['minimo'] ?> contratos avaliados ou mais (<?= count($grandes) ?>), <?= e(mb_strtolower(pn_periodo_rotulo($periodo))) ?></h2>
  <nav class="abas" aria-label="Ordenar a lista">
<?php foreach ($rotulos as $k => $r): ?>
    <a href="<?= e(pn_periodo_url('/painel/orgaos', $periodo, ['ordem' => $k])) ?>"<?= $ordem === $k ? ' aria-current="page"' : '' ?>>Ordenar por <?= e($r) ?></a>
<?php endforeach; ?>
  </nav>
  <p class="apoio">Cada coluna é a proporção sobre os contratos avaliados da pasta. A barra compara com a maior da coluna; o número está sempre escrito.</p>
<?= $grandes ? pn_orgaos_tabela($grandes, 'Exposição por pasta, ordenada por ' . $rotulos[$ordem], true, $periodo) : '<p>Nenhuma pasta com contratos suficientes.</p>' ?>
</section>
<?php if ($pequenas): ?>
<section class="painel" aria-labelledby="o-pequena">
  <h2 id="o-pequena">Amostra pequena (menos de <?= (int) $x['minimo'] ?> contratos)</h2>
  <p class="apoio">Poucos contratos: a proporção oscila muito com um caso só, por isso não há percentil nem comparação.</p>
<?= pn_orgaos_tabela($pequenas, 'Pastas de amostra pequena', false, $periodo) ?>
</section>
<?php endif; ?>
<?php if ($foraDaAba): ?>
<p class="apoio"><?= number_format($foraDaAba, 0, ',', '.') ?> contratos ficam fora desta aba porque a publicação não identifica a pasta com clareza (cabeçalho cortado, conjunto de vinculadas ou subunidade).</p>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Órgãos';
require __DIR__ . '/_layout.php';
