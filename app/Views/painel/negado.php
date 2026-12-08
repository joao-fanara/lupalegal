<?php
/** Link inválido, expirado, revogado ou sessão ausente: a mesma página nos quatro casos (não diz o motivo). */
declare(strict_types=1);
ob_start();
?>
<section class="painel painel--curto"><h1>Acesso não liberado</h1>
  <p>Este link expirou ou não é válido. Peça um novo a quem o enviou.</p></section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Acesso não liberado';
$acesso = null;
require __DIR__ . '/_layout.php';
