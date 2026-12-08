<?php
/**
 * Prova a página pública "Pessoal no Diário" (/pessoal) em MySQL descartável:
 * as consultas do Acervo e a rota de verdade, por HTTP. Nunca usa config/config.php.
 *
 *     php tests/provar_pessoal_publico.php        (DOERJ_HOST, DOERJ_PORT, DOERJ_USER, DOERJ_SENHA)
 *
 * Só nomes e matérias fictícios.
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
$banco = 'doerj_pessoal_publico_teste';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => $banco, 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
$falhas = 0;
function checa(string $nome, bool $ok): void { global $falhas; if (!$ok) {$falhas++;} echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; }

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$adm->exec("DROP DATABASE IF EXISTS $banco");
$adm->exec("CREATE DATABASE $banco CHARACTER SET utf8mb4");
$migracoes = glob(RAIZ . '/backend/db/[0-9]*.sql');
sort($migracoes);
foreach ($migracoes as $m) { Banco::pdo()->exec((string) file_get_contents($m)); }

function edicao(string $data, string $caderno): void {
    Banco::pdo()->prepare('INSERT INTO edicoes (data_pub, caderno, caderno_slug, guid, url_pdf) VALUES (?, ?, ?, UUID(), ?)')
        ->execute([$data, $caderno, $caderno, 'https://www.ioerj.com.br/portal/modules/conteudoonline/mostra_edicao.php?k=x']);
}
/** @param list<string> $naturezas @param list<string> $cargos */
function ato(string $id, string $data, ?string $entidade, int $pagina, array $naturezas, array $cargos, string $texto, ?string $ementa = null): void {
    $pdo = Banco::pdo();
    $pdo->prepare('INSERT INTO atos (id, ano, data_pub, entidade_sistema, orgao, unidade, rotulo, pagina, ementa) VALUES (?, 2026, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$id, $data, $entidade, 'Secretaria de Estado de Ciência, Tecnologia e Inovação', null, 'ATO DO SECRETÁRIO', (string) $pagina, $ementa]);
    $pdo->prepare('INSERT INTO ato_corpo (ato_id, texto) VALUES (?, ?)')->execute([$id, $texto]);
    foreach ($naturezas as $n) { $pdo->prepare('INSERT INTO ato_natureza (ato_id, natureza) VALUES (?, ?)')->execute([$id, $n]); }
    foreach ($cargos as $c) { $pdo->prepare('INSERT INTO ato_entidade_cargo (ato_id, entidade, decisoes) VALUES (?, ?, 1)')->execute([$id, $c]); }
}

edicao('2026-11-23', 'parte-i');
edicao('2026-11-24', 'parte-i');
edicao('2026-11-25', 'parte-i');
edicao('2026-11-25', 'parte-i-extra');   // edição extra: a data conta uma vez
ato('gov-lista', '2026-11-25', null, 1, ['pessoal'], ['secti', 'cecierj'], 'NOMEAR FULANA DE TAL para o cargo de Superintendente da SECTI e BELTRANO para Diretor do CECIERJ.');
ato('secti-nomeia', '2026-11-25', 'secti', 2, ['pessoal'], ['secti'], 'NOMEAR CICLANO para o cargo de Assessor.');
ato('subcon-lista', '2026-11-25', 'subcon', 3, ['pessoal'], [], 'CONCEDE licença-prêmio a servidor da SUBCON.');
ato('uerj-licenca', '2026-11-25', 'uerj', 4, ['pessoal'], [], 'CONCEDE licença especial a servidora da UERJ.');
ato('uerj-contrato', '2026-11-25', 'uerj', 5, ['contratos'], [], 'EXTRATO DE CONTRATO de serviço de limpeza.');
ato('xss', '2026-11-25', 'faetec', 6, ['pessoal'], [], 'APOSENTA servidor.', '<script>alert(1)</script> aposentadoria');
ato('uerj-extrato', '2026-11-25', 'uerj', 9, ['pessoal', 'contratos'], [], 'EXTRATO. GESTOR: Fulano, matrícula funcional 1. NOMEAÇÃO: Portaria 1/2026.');
Banco::pdo()->exec("UPDATE atos SET rotulo = 'EXTRATO DE INSTRUMENTO CONTRATUAL' WHERE id = 'uerj-extrato'");
ato('cede', '2026-11-25', null, 7, ['pessoal'], [], 'CEDE servidor para a Secretaria de Estado de Ciencia, Tecnologia e Inovacao, sem prejuizo.');
ato('cede-saude', '2026-11-25', null, 8, ['pessoal'], [], 'CEDE servidor para a Secretaria de Estado de Saúde.');
ato('faperj-1', '2026-11-24', 'faperj', 1, ['pessoal'], [], 'EXONERA servidor da FAPERJ.');
ato('desconhecida', '2026-11-24', 'uezo', 2, ['pessoal'], [], 'NOMEIA servidor.');

$dia = Acervo::pessoalDoDia('2026-11-25');
$ids = static fn (array $l): array => array_column($l, 'id');
checa('o dia conta cada matéria uma vez (5: lista, SECTI, subsecretaria, UERJ, FAETEC)', $dia['total'] === 5);
checa('grupos na ordem de ENTIDADES', array_keys($dia['grupos']) === ['secti', 'uerj', 'cecierj', 'faetec']);
checa('SECTI traz a lista do Governador, a própria e a da subsecretaria, pela página', $ids($dia['grupos']['secti']) === ['gov-lista', 'secti-nomeia', 'subcon-lista']);
checa('a lista que decide cargo do CECIERJ aparece também no CECIERJ', $ids($dia['grupos']['cecierj']) === ['gov-lista']);
checa('matéria do sistema que não é de pessoal fica de fora', $ids($dia['grupos']['uerj']) === ['uerj-licenca']);
checa('de fora do sistema, só a que cita a SECTI, mesmo sem acento', $ids($dia['citam']) === ['cede']);
checa('entidade fora da lista vai para o fim em vez de sumir',
    array_keys(Acervo::pessoalPorEntidade([['id' => 'x', 'entidade_sistema' => 'uezo', 'cargos' => null], ['id' => 'y', 'entidade_sistema' => 'uenf', 'cargos' => '']])) === ['uenf', 'uezo']);
checa('as edições, da mais recente, com zero no dia sem pessoal',
    Acervo::pessoalPorEdicao('2026-11-25') === ['2026-11-25' => 5, '2026-11-24' => 2, '2026-11-23' => 0]);
checa('a fita para na data pedida e respeita o tamanho', Acervo::pessoalPorEdicao('2026-11-24', 1) === ['2026-11-24' => 2]);
checa('antes da primeira edição, fita vazia', Acervo::pessoalPorEdicao('2026-01-01') === []);

// A rota de verdade, por HTTP, com uma cópia do app apontando para o banco de teste.
$alvo = RAIZ . '/tmp/pessoal-http';
function copiar(string $origem, string $destino): void {
    if (!is_dir($destino)) { mkdir($destino, 0777, true); }
    foreach (new DirectoryIterator($origem) as $i) {
        if ($i->isDot()) { continue; }
        $d = $destino . '/' . $i->getFilename();
        $i->isDir() ? copiar($i->getPathname(), $d) : copy($i->getPathname(), $d);
    }
}
copiar(RAIZ . '/app', $alvo . '/app');
copiar(RAIZ . '/public', $alvo . '/public');
if (!is_dir($alvo . '/config')) { mkdir($alvo . '/config'); }
file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export(['banco' => $cfg, 'debug' => true, 'homologacao' => true], true) . ';');
file_put_contents($alvo . '/router.php', '<?php $p=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH); '
    . '$r=realpath(__DIR__."/public".$p); if($r && is_file($r) && str_starts_with($r,realpath(__DIR__."/public").DIRECTORY_SEPARATOR)){return false;} require __DIR__."/public/index.php";');
$s = stream_socket_server('tcp://127.0.0.1:0');
$endereco = stream_socket_get_name($s, false);
fclose($s);
$proc = proc_open([PHP_BINARY, '-S', $endereco, '-t', $alvo . '/public', $alvo . '/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $alvo . '/servidor.log', 'a'], 2 => ['file', $alvo . '/servidor.log', 'a']], $pipes, $alvo);
function obter(string $caminho): array {
    global $endereco;
    $html = file_get_contents('http://' . $endereco . $caminho, false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30]]));
    return [(string) $html, implode("\n", $http_response_header ?? [])];
}
$limpa = static fn (string $html): bool => str_contains($html, '</html>') && !preg_match('/(Warning|Fatal error|Deprecated|Notice):/', $html);
try {
    for ($i = 0; $i < 50; $i++) { $c = @stream_socket_client('tcp://' . $endereco, $errno, $erro, .1); if ($c) { fclose($c); break; } usleep(50000); }

    [$html, $cab] = obter('/transparencia/secti/pessoal');
    checa('/pessoal responde 200 sem erro de PHP', str_contains($cab, ' 200 ') && $limpa($html));
    checa('sem data, abre a edição mais recente, marcada na fita',
        str_contains($html, 'Diário de quarta-feira, 25/11/2026') && preg_match('#href="/transparencia/secti/pessoal\?data=2026-11-25" aria-current="page"#', $html) === 1);
    checa('a fita mostra o número de cada edição', str_contains($html, '/transparencia/secti/pessoal?data=2026-11-24') && str_contains($html, '/transparencia/secti/pessoal?data=2026-11-23'));
    checa('atalhos e seções por entidade', str_contains($html, 'href="#pessoal-secti"') && str_contains($html, 'id="pessoal-cecierj"'));
    checa('cartão leva à matéria e marca a nomeação', str_contains($html, 'href="/ato/gov-lista"') && str_contains($html, 'Nomeação ou exoneração'));
    checa('texto do Diário sai escapado', !str_contains($html, '<script>alert(1)') && str_contains($html, '&lt;script&gt;alert(1)'));
    checa('seção de outros órgãos que citam a SECTI', str_contains($html, 'Outros órgãos que citam a SECTI') && str_contains($html, '/ato/cede') && !str_contains($html, '/ato/cede-saude'));
    checa('matéria fora do recorte não aparece', !str_contains($html, '/ato/uerj-contrato'));
    checa('extrato de contrato que caiu em pessoal não aparece', !str_contains($html, '/ato/uerj-extrato'));
    checa('link para 30 dias na busca com o filtro de pessoal', str_contains($html, '/busca?natureza=pessoal&amp;entidade=uerj&amp;de=2026-10-26&amp;ate=2026-11-25'));
    checa('o menu marca a seção SECTI', str_contains($html, 'href="/transparencia/secti" aria-current="page"'));

    [$html] = obter('/transparencia/secti/pessoal?data=2026-11-23');
    checa('edição sem pessoal diz isso e oferece a conferência', str_contains($html, 'nenhuma matéria') && str_contains($html, '/busca?cti=1&amp;de=2026-11-23&amp;ate=2026-11-23') && $limpa($html));
    checa('data antiga oferece voltar à mais recente', str_contains($html, '>Mais recente</a>'));

    [$html] = obter('/transparencia/secti/pessoal?data=2026-11-22');
    checa('domingo: sem Diário carregado, com o dia da semana', str_contains($html, 'Não há Diário carregado de 22/11/2026, domingo') && $limpa($html));

    foreach (['/transparencia/secti/pessoal?data=2026-02-30', '/transparencia/secti/pessoal?data[]=x', '/transparencia/secti/pessoal?data=%3Cscript%3E'] as $rota) {
        [$html, $cab] = obter($rota);
        checa('entrada inválida cai na mais recente: ' . $rota, str_contains($cab, ' 200 ') && str_contains($html, 'Diário de quarta-feira, 25/11/2026') && !str_contains($html, '<script>') && $limpa($html));
    }
} finally {
    proc_terminate($proc);
    proc_close($proc);
    $adm->exec("DROP DATABASE IF EXISTS $banco");
}
echo $falhas ? "$falhas falha(s)\n" : "tudo certo\n";
exit($falhas ? 1 : 0);
