<?php
/**
 * Só para `tests/provar_pessoal.php`: carregado por `php -S -d auto_prepend_file=`.
 *
 * Faz o servidor embutido se comportar como o de produção diante de um
 * visitante: origem que não é local (o modo de desenvolvimento do config, que
 * abre a área a 127.0.0.1, não vale) e, só quando o teste manda o cabeçalho,
 * um REMOTE_USER como o Apache preencheria depois de conferir a senha.
 */
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
if (!empty($_SERVER['HTTP_X_TESTE_USUARIO'])) {
    $_SERVER['REMOTE_USER'] = $_SERVER['HTTP_X_TESTE_USUARIO'];
}
