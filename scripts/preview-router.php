<?php
/**
 * Roteador exclusivo da prévia local, com a cópia e o banco fictícios das provas.
 * O token nasce apenas na memória do processo de `npm run dev`; nada é lido de produção.
 */
declare(strict_types=1);

$alvo = dirname(__DIR__) . '/tmp/painel-http';
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($caminho === '/') {
    $token = (string) getenv('LUPALEGAL_PREVIA_TOKEN');
    if (preg_match('/^[0-9a-f]{64}$/D', $token) !== 1) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Prévia local sem acesso fictício configurado.');
    }
    header('Cache-Control: no-store');
    header('Location: /painel/entrar/' . $token, true, 303);
    exit;
}

// A entrada pública do domínio restrito, sem autenticar e sem consultar o painel.
if ($caminho === '/entrada') {
    $_SERVER['REQUEST_URI'] = '/';
    require $alvo . '/public/painel/index.php';
    exit;
}

// Arquivos estáticos reais continuam sob o documento público da cópia de teste.
$publico = realpath($alvo . '/public');
$arquivo = realpath($alvo . '/public' . $caminho);
if ($publico !== false && $arquivo !== false && is_file($arquivo)
    && str_starts_with($arquivo, $publico . DIRECTORY_SEPARATOR) && !str_ends_with($arquivo, '.php')) {
    return false;
}

if (str_starts_with($caminho, '/painel')) {
    require $alvo . '/public/painel/index.php';
} else {
    require $alvo . '/public/index.php';
}
