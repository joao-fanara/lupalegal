<?php
/** Prova o Radar de TAC (/transparencia/secti/tac) em MySQL descartável; nunca usa config/config.php ou banco de produção. */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => 'doerj_tac_teste', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
require RAIZ . '/app/Tacs.php';
$falhas = 0;
function checa(string $nome, bool $ok): void { global $falhas; if (!$ok) {$falhas++;} echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; }
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_tac_teste');
$adm->exec('CREATE DATABASE doerj_tac_teste CHARACTER SET utf8mb4');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }
function ato(string $id, string $pub, ?string $entidade, string $texto): void {
    Banco::pdo()->prepare('INSERT INTO atos (id,data_pub,entidade_sistema,orgao) VALUES (?,?,?,?)')->execute([$id, $pub, $entidade, 'Ciência, Tecnologia e Inovação']);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id, $texto]);
}
ato('tac-faetec-1', '2026-08-18', 'faetec', 'o Termo de Compromisso (TAC) celebrado entre a Defensoria e a FAETEC');
ato('tac-faetec-2', '2026-09-01', 'faetec', 'em cumprimento ao Termo de Ajustamento de Conduta firmado com a Defensoria');
ato('uerj-concurso', '2019-03-01', 'uerj', 'convoca, conforme o Termo de Ajustamento de Conduta com o Ministério Público');
ato('regimento', '2026-01-10', 'secti', 'compete propor e acompanhar Termos de Ajustamento de Conduta');
ato('novo-<script>', '2026-11-03', 'uenf', 'Termo de Ajustamento de Conduta <script>alert(1)</script> com a UENF');
ato('fora-do-sistema', '2026-05-05', null, 'Termo de Ajustamento de Conduta do INEA');
ato('sem-tac', '2026-05-05', 'uerj', 'Portaria comum, sem nenhum termo');

$cur = [
    'tac-faetec-1' => ['classe' => 'parte', 'entidade' => 'faetec', 'tac' => 'TAC Defensoria x FAETEC', 'motivo' => 'celebração'],
    'tac-faetec-2' => ['classe' => 'cumprimento', 'entidade' => 'faetec', 'tac' => 'TAC Defensoria x FAETEC', 'motivo' => 'cumpre'],
    'uerj-concurso' => ['classe' => 'cumprimento', 'entidade' => 'uerj', 'tac' => 'TAC MPRJ concursos UERJ', 'motivo' => 'convoca'],
    'regimento' => ['classe' => 'norma', 'entidade' => '', 'tac' => '', 'motivo' => 'competência genérica'],
];
$hoje = new DateTimeImmutable('2026-11-04');
$m = Tacs::materias($cur);
$ids = array_column($m, 'id');
checa('acha só matérias do sistema que citam TAC', count($m) === 5 && !in_array('fora-do-sistema', $ids, true) && !in_array('sem-tac', $ids, true));
checa('acha a forma "Termo de Compromisso (TAC)"', in_array('tac-faetec-1', $ids, true));
$porId = array_column($m, null, 'id');
checa('sem curadoria vira "a conferir", e não some', $porId['novo-<script>']['classe'] === 'conferir');
$g = Tacs::grupos($m, $hoje);
$nomes = array_column($g, 'nome');
checa('norma fica fora do radar', count($g) === 3);
checa('o mesmo TAC vira um ponto só, e "parte" vence "cumprimento"',
    count(array_filter($g, static fn ($x) => $x['nome'] === 'TAC Defensoria x FAETEC')) === 1
    && array_values(array_filter($g, static fn ($x) => $x['nome'] === 'TAC Defensoria x FAETEC'))[0]['classe'] === 'parte');
checa('"a conferir" vem primeiro', $g[0]['classe'] === 'conferir');
$uerj = array_values(array_filter($g, static fn ($x) => $x['setor'] === 'uerj'))[0];
checa('anel pela idade: 2019 cai no terceiro anel', $uerj['anel'] === 2);
$dentro = true;
foreach ($g as $x) {
    [$px, $py] = Tacs::posicao($x);
    $r = hypot($px, $py);
    $ang = fmod(atan2($py, $px) + M_PI / 2 + 4 * M_PI, 2 * M_PI);
    $s = (int) floor($ang / (2 * M_PI) * count(Tacs::SETORES));
    $dentro = $dentro && $r > $x['anel'] / 4 && $r < ($x['anel'] + 1) / 4 && Tacs::SETORES[$s] === $x['setor'];
    $dentro = $dentro && Tacs::posicao($x) === [$px, $py];
}
checa('cada ponto cai no seu setor e no seu anel, sempre no mesmo lugar', $dentro);
checa('a curadoria do repositório só traz classes válidas', array_diff(array_unique(array_column(Tacs::curadoria(), 'classe')), ['parte', 'cumprimento', 'norma', 'fora']) === []);

// Rota real, servidor embutido do PHP.
$alvo = RAIZ . '/tmp/tac-http';
function copiar(string $origem, string $destino): void {
    if (!is_dir($destino)) { mkdir($destino, 0777, true); }
    foreach (new DirectoryIterator($origem) as $i) {
        if ($i->isDot()) { continue; }
        $i->isDir() ? copiar($i->getPathname(), $destino . '/' . $i->getFilename()) : copy($i->getPathname(), $destino . '/' . $i->getFilename());
    }
}
copiar(RAIZ . '/app', $alvo . '/app');
copiar(RAIZ . '/public', $alvo . '/public');
@mkdir($alvo . '/config');
file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export(['banco' => $cfg, 'debug' => true, 'homologacao' => true], true) . ';');
file_put_contents($alvo . '/router.php', '<?php $p=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH); '
    . '$r=realpath(__DIR__."/public".$p); if($r && is_file($r)){return false;} require __DIR__."/public/index.php";');
$s = stream_socket_server('tcp://127.0.0.1:0'); $endereco = stream_socket_get_name($s, false); fclose($s);
$proc = proc_open([PHP_BINARY, '-S', $endereco, '-t', $alvo . '/public', $alvo . '/router.php'], [0 => ['pipe', 'r'], 1 => ['file', $alvo . '/servidor.log', 'a'], 2 => ['file', $alvo . '/servidor.log', 'a']], $pipes, $alvo);
try {
    for ($i = 0; $i < 50; $i++) { $c = @stream_socket_client('tcp://' . $endereco, $errno, $erro, .1); if ($c) {fclose($c); break;} usleep(50000); }
    $html = (string) file_get_contents('http://' . $endereco . '/transparencia/secti/tac', false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30]]));
    $cab = implode("\n", $http_response_header ?? []);
    checa('rota responde 200', str_contains($cab, '200'));
    checa('desenha o radar e a tabela', str_contains($html, 'tac-radar__svg') && str_contains($html, 'tac-ponto--conferir') && str_contains($html, 'id="tac-0"'));
    checa('menu marca a seção SECTI', str_contains($html, 'href="/transparencia/secti" aria-current="page"'));
    checa('não injeta HTML do Diário', !str_contains($html, '<script>alert(1)'));
    checa('documento inteiro, sem erro PHP', str_contains($html, '</html>') && !str_contains($html, 'Fatal error') && !str_contains($html, 'Warning:') && !str_contains($html, 'Deprecated'));
} finally { proc_terminate($proc); }
exit($falhas ? 1 : 0);
