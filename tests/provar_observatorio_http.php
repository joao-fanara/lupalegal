<?php
/** Rotas reais em cópia isolada, com o banco fictício de provar_contratacoes.php. */
declare(strict_types=1);
require __DIR__ . '/banco_teste.php';
$raiz = dirname(__DIR__);
$alvo = $raiz . '/tmp/observatorio-http';
function copiarObservatorio(string $origem, string $destino): void {
    if (!is_dir($destino)) { mkdir($destino, 0777, true); }
    foreach (new DirectoryIterator($origem) as $item) {
        if ($item->isDot()) { continue; }
        $d = $destino . '/' . $item->getFilename();
        if ($item->isDir()) { copiarObservatorio($item->getPathname(), $d); }
        else { copy($item->getPathname(), $d); }
    }
}
copiarObservatorio($raiz . '/app', $alvo . '/app');
copiarObservatorio($raiz . '/public', $alvo . '/public');
if (!is_dir($alvo . '/config')) { mkdir($alvo . '/config'); }
$cfg = ['banco' => ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1',
    'porta' => (int) (getenv('DOERJ_PORT') ?: 3307), 'nome' => banco_teste_ler('doerj_contratacoes_teste'),
    'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''],
    'debug' => true, 'homologacao' => true];
file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export($cfg, true) . ';');
file_put_contents($alvo . '/router.php', '<?php require __DIR__."/public/index.php";');
$s = stream_socket_server('tcp://127.0.0.1:0');
$endereco = stream_socket_get_name($s, false); fclose($s);
$proc = proc_open([PHP_BINARY, '-S', $endereco, $alvo . '/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $alvo . '/servidor.log', 'a'], 2 => ['file', $alvo . '/servidor.log', 'a']], $pipes, $alvo);
$falhas = 0;
function provaObservatorio(string $nome, bool $ok): void {
    global $falhas;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n";
}
try {
    for ($i = 0; $i < 50; $i++) {
        $s = @stream_socket_client('tcp://' . $endereco, $errno, $erro, .1);
        if ($s) { fclose($s); break; } usleep(50000);
    }
    foreach (['observatorio', 'metodologia', 'cobertura', 'processo', 'fomento'] as $rota) {
        $html = (string) file_get_contents('http://' . $endereco . '/' . $rota,
            false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30]]));
        $headers = implode("\n", $http_response_header ?? []);
        provaObservatorio($rota . ' 200', str_contains($headers, '200 OK'));
        provaObservatorio($rota . ' HTML sem erro', str_contains($html, '</html>') && !preg_match('/Fatal error|Warning:|Deprecated:/', $html));
        provaObservatorio($rota . ' origem documental', str_contains($html, 'Imprensa Oficial'));
        provaObservatorio($rota . ' link metodologia', str_contains($html, 'href="/metodologia"'));
        provaObservatorio($rota . ' cabeçalhos segurança', str_contains($headers, 'Content-Security-Policy:') && str_contains($headers, 'X-Robots-Tag:'));
    }
    foreach (['cobertura?ano[]=2026', 'processo?processo[]=x&entidade[]=secti', 'fomento?q[]=x&ano[]=2026&pagina[]=2'] as $rota) {
        $html = (string) file_get_contents('http://' . $endereco . '/' . $rota,
            false, stream_context_create(['http' => ['ignore_errors' => true]]));
        provaObservatorio($rota . ' não gera erro PHP', !preg_match('/Fatal error|Warning:|Deprecated:/', $html));
    }
    $html = (string) file_get_contents('http://' . $endereco . '/');
    provaObservatorio('home não deduz completude', !str_contains($html, 'estão completos') && !str_contains($html, 'está completo'));
    provaObservatorio('home conduz à cobertura', str_contains($html, 'href="/cobertura"'));
    $html = (string) file_get_contents('http://' . $endereco . '/transparencia/secti/historico');
    provaObservatorio('titulares são observações', str_contains($html, 'não comprovam as datas de posse ou exoneração'));
} finally { proc_terminate($proc); proc_close($proc); }
exit($falhas ? 1 : 0);
