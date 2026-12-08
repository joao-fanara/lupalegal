<?php
/**
 * Erro dentro do painel (404 ou 500).
 * @var string $mensagem
 * @var array $voltar  opcional: [endereço, texto]; padrão, a visão geral do painel
 */
declare(strict_types=1);
ob_start();
$voltar ??= ['/painel/', 'Voltar à visão geral'];   // [endereço, texto do link]
?>
<section class="painel painel--curto"><h1><?= e($mensagem) ?></h1>
  <p><a href="<?= e($voltar[0]) ?>"><?= e($voltar[1]) ?></a></p></section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Erro';
$acesso ??= null;
require __DIR__ . '/_layout.php';
