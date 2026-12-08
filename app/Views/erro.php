<?php
/** @var int $codigo @var string $mensagem */
declare(strict_types=1);
ob_start();
?>
<h1><?= (int) $codigo === 404 ? 'Não achei' : ((int) $codigo === 401 ? 'Área restrita' : 'Deu errado') ?></h1>
<p class="prosa"><?= e($mensagem) ?></p>
<?php if ((int) $codigo === 404): ?>
<p class="prosa">
  O acervo cobre o Diário de março de 2008 até hoje, e não o Diário inteiro: a
  fonte não tem nada antes disso. Se o ato que você procura é de uma data que ainda
  não foi coletada, ele não está aqui — e nesse caso a falta é nossa, não sua.
</p>
<p><a href="/busca">Buscar no que já existe</a> · <a href="/">Voltar ao início</a></p>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = (int) $codigo === 404 ? 'Não achei' : ((int) $codigo === 401 ? 'Área restrita' : 'Erro');
require __DIR__ . '/layout.php';
