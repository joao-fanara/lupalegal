<?php
/**
 * Mapa do Estado do RJ, página inteira: as cinco camadas como abas, cada uma uma pergunta, com achados escritos, legenda, o texto
 * equivalente ao desenho (tabela) e a lista do município escolhido.
 * @var array $acesso
 * @var string $csrf
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_mapa.php';
ob_start();
$camada = Mapa::camadaValida($_GET['camada'] ?? null);
$v = Mapa::visao(Mapa::dados(), $camada, Mapa::municipioValido($_GET['municipio'] ?? null), Mapa::ufValida($_GET['uf'] ?? null));
?>
<h1 class="titulo">Mapa do Estado do Rio de Janeiro</h1>
<?= pn_mapa_abas($camada) ?>
<section class="painel" aria-labelledby="m-pergunta">
  <h2 id="m-pergunta"><?= e($v['meta']['pergunta']) ?></h2>
  <p><strong>O que o padrão costuma indicar.</strong> <?= e($v['meta']['indica']) ?></p>
  <p><strong>O que ele não prova.</strong> <?= e($v['meta']['nao_prova']) ?></p>
</section>
<?php if ($v['selecionado'] === null): ?>
<p class="aviso dica" role="note"><strong>Escolha um município</strong> no mapa ou na tabela para ver a lista dele.</p>
<?php endif; ?>
<div class="mapa-quadro">
  <section class="painel painel--mapa" aria-label="Mapa">
    <?= pn_mapa_svg($v) ?>
  </section>
  <div class="mapa-lado">
    <section class="painel" aria-label="Legenda"><?= pn_mapa_legenda($v) ?></section>
    <section class="painel" aria-labelledby="m-achados">
      <h3 id="m-achados">Achados</h3>
      <ul class="lista lista--blocos achados">
<?php foreach ($v['achados'] as $a): ?>
        <li><?= e($a) ?></li>
<?php endforeach; ?>
      </ul>
    </section>
    <?= pn_mapa_como_ler() ?>
  </div>
</div>
<?= pn_mapa_lista($v) ?>
<?php if ($v['fora'] || $v['incerteza']): ?>
<section class="painel" aria-labelledby="m-incerteza">
  <h3 id="m-incerteza">Incerteza e o que fica fora do mapa</h3>
  <?= pn_mapa_incerteza($v) ?>
</section>
<?php endif; ?>
<section class="painel" aria-labelledby="m-tabela"><h3 id="m-tabela">Em texto: municípios desta camada</h3>
  <?= pn_mapa_tabela($v) ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Mapa';
require __DIR__ . '/_layout.php';
