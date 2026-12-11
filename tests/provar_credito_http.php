<?php
/** Integração da rota real: dados fictícios deixados por provar_credito.php. */
declare(strict_types=1);
require __DIR__ . '/banco_teste.php';
$raiz = dirname(__DIR__);
$alvo = $raiz . '/tmp/credito-http';
function copiar(string $origem, string $destino): void {
    if (!is_dir($destino)) { mkdir($destino, 0777, true); }
    foreach (new DirectoryIterator($origem) as $item) {
        if ($item->isDot()) { continue; }
        if ($item->isDir()) { copiar($item->getPathname(), $destino . '/' . $item->getFilename()); }
        else { copy($item->getPathname(), $destino . '/' . $item->getFilename()); }
    }
}
copiar($raiz . '/app', $alvo . '/app');
copiar($raiz . '/public', $alvo . '/public');
if (!is_dir($alvo . '/config')) { mkdir($alvo . '/config', 0777, true); }
$cfg = ['banco' => ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => banco_teste_ler('doerj_credito_teste'), 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''],
    'debug' => true, 'ambiente' => 'desenvolvimento'];
file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export($cfg, true) . ';');
file_put_contents($alvo . '/router.php', '<?php $p = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH); '
    . '$r = realpath(__DIR__ . "/public" . $p); if ($r && is_file($r) && str_starts_with($r, realpath(__DIR__ . "/public") . DIRECTORY_SEPARATOR)) { return false; } require __DIR__ . "/public/index.php";');
$socket = stream_socket_server('tcp://127.0.0.1:0');
$endereco = stream_socket_get_name($socket, false); fclose($socket);
$processo = proc_open([PHP_BINARY, '-S', $endereco, '-t', $alvo . '/public', $alvo . '/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $alvo . '/servidor.log', 'a'], 2 => ['file', $alvo . '/servidor.log', 'a']], $pipes, $alvo);
if (!is_resource($processo)) { throw new RuntimeException('Servidor de teste não iniciou.'); }
$falhas = 0;
function validar(string $nome, bool $ok): void {
    global $falhas;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok    ' : 'FALHA ') . $nome . "\n";
}
function obter(string $url): array {
    $body = file_get_contents($url, false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 15]]));
    return [$body, implode("\n", $http_response_header ?? [])];
}
try {
    for ($i = 0; $i < 50; $i++) {
        $s = @stream_socket_client('tcp://' . $endereco, $errno, $erro, .1);
        if ($s) { fclose($s); break; }
        usleep(50000);
    }
    foreach (['serie', 'zoom', 'secti', 'grupos', 'cobertura', 'decretos'] as $tabela) {
        foreach (['csv', 'xlsx'] as $formato) {
            [$body, $headers] = obter('http://' . $endereco . '/transparencia/secti/creditos?exportar=' . $tabela . '&formato=' . $formato . '&zoom=2026');
            validar($tabela . ' ' . $formato . ': attachment HTTP 200 e formato correto', str_contains($headers, '200 OK')
                && str_contains($headers, 'Content-Disposition: attachment;') && str_contains($headers, '.' . $formato . '"')
                && ($formato === 'csv' ? str_contains($headers, 'text/csv') && str_starts_with($body, "\xEF\xBB\xBF")
                    : str_contains($headers, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') && str_starts_with($body, "PK\x03\x04")));
        }
    }
    [$body, $headers] = obter('http://' . $endereco . '/transparencia/secti/creditos?exportar=decretos&formato=csv&ano=2025&uo=40430');
    validar('CSV pela rota mantém ano e UO', str_contains($body, '1.001') && !str_contains($body, '2.002') && str_contains($body, '1000,00'));
    foreach (['exportar=inexistente', 'exportar=zoom&formato=exe', 'exportar[]=zoom'] as $query) {
        [$body, $headers] = obter('http://' . $endereco . '/transparencia/secti/creditos?' . $query);
        validar('rota recusa download inválido: ' . $query, str_contains($headers, '400 Bad Request') && !str_contains($headers, 'attachment'));
    }
    [$body, $headers] = obter('http://' . $endereco . '/transparencia/secti/creditos?csv=decretos');
    validar('CSV legado continua compatível', str_contains($headers, 'text/csv') && str_contains($body, '# Crédito suplementar'));
    [$body, $headers] = obter('http://' . $endereco . '/transparencia/secti/creditos?zoom=2026');
    validar('página real renderiza sem avisos', str_contains($headers, '200 OK') && str_contains($body, 'creditos-cards') && !str_contains($body, 'Warning:'));
} finally {
    proc_terminate($processo); proc_close($processo);
    foreach ($pipes as $pipe) { if (is_resource($pipe)) { fclose($pipe); } }
}
echo $falhas ? "$falhas falha(s)\n" : "Downloads HTTP: tudo certo\n";
exit($falhas ? 1 : 0);
