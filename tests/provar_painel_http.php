<?php
/**
 * Prova o painel de monitoramento por link (/painel/) numa cópia local, com servidor PHP embutido e o banco de
 * provar_contratacoes.php (que já aplica a migração 046).
 *
 *     DOERJ_PORT=3307 php tests/provar_contratacoes.php && DOERJ_PORT=3307 php tests/provar_painel_http.php
 *
 * Confere: acesso só com link válido (403 sem sessão, com token errado, expirado ou revogado, sempre a mesma página);
 * 303 para /painel/ com cookie HttpOnly e Path=/painel/; revogar vale no pedido seguinte; dado pessoal (sócia, CPF mascarado)
 * só com sessão; POST com csrf grava "em dúvida" e o parecer com autor "via link"; POST de falso positivo, de decisão e
 * de desfazer é recusado; cabeçalhos (CSP, no-referrer, no-store); nenhum style=""; log das páginas sem o token.
 */
declare(strict_types=1);
require __DIR__ . '/banco_teste.php';
$raiz = dirname(__DIR__);
$alvo = $raiz . '/tmp/painel-http';
function copiar(string $origem, string $destino): void {
    if (!is_dir($destino)) { mkdir($destino, 0777, true); }
    foreach (new DirectoryIterator($origem) as $i) {
        if ($i->isDot()) { continue; }
        $d = $destino . '/' . $i->getFilename();
        if ($i->isDir()) { copiar($i->getPathname(), $d); } else { copy($i->getPathname(), $d); }
    }
}
copiar($raiz . '/app', $alvo . '/app');
copiar($raiz . '/public', $alvo . '/public');
if (!is_dir($alvo . '/config')) { mkdir($alvo . '/config'); }
$cfg = ['banco' => ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int)(getenv('DOERJ_PORT') ?: 3307),
    'nome' => banco_teste_ler('doerj_contratacoes_teste'), 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''],
    'debug' => true, 'ambiente' => 'desenvolvimento', 'dossies_dir' => $alvo . '/dossies'];
file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export($cfg, true) . ';');
// O mesmo que o .htaccess faz: /painel/... vai para public/painel/index.php; o resto, para o portal.
file_put_contents($alvo . '/router.php', '<?php $p=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH); '
    . '$r=realpath(__DIR__."/public".$p); if($r && is_file($r) && str_starts_with($r,realpath(__DIR__."/public").DIRECTORY_SEPARATOR) && !str_ends_with($r,".php")){return false;} '
    . 'if(($_SERVER["HTTP_HOST"]??"")==="lupalegal.rio" && !preg_match("~^/(assets|painel)/~",$p)){require __DIR__."/public/painel/index.php";}'
    . 'elseif(str_starts_with($p,"/painel")){require __DIR__."/public/painel/index.php";}else{require __DIR__."/public/index.php";}');

// O serviço, da cópia (mesmo banco do servidor).
require $alvo . '/app/bootstrap.php';
require $alvo . '/app/PainelAcesso.php';
$pdo = Banco::pdo();

$falhas = 0;
$checa = static function (string $nome, bool $ok) use (&$falhas): void { if (!$ok) { $falhas++; } echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; };

$s = stream_socket_server('tcp://127.0.0.1:0'); $endereco = stream_socket_get_name($s, false); fclose($s);
// Sem OPcache: a prova reescreve config/config.php entre pedidos (painel_url), e o cache serviria a versão velha (CI, 07/12/2026).
$proc = proc_open([PHP_BINARY, '-d', 'opcache.enable=0', '-d', 'opcache.enable_cli=0', '-S', $endereco, '-t', $alvo . '/public', $alvo . '/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $alvo . '/servidor.log', 'a'], 2 => ['file', $alvo . '/servidor.log', 'a']], $pipes, $alvo);
$req = static function (string $caminho, ?array $post = null, string $cookie = '', array $extra = []) use ($endereco): array {
    $http = ['ignore_errors' => true, 'timeout' => 90, 'follow_location' => 0, 'method' => $post === null ? 'GET' : 'POST'];
    $cab = $cookie !== '' ? 'Cookie: ' . $cookie . "\r\n" : '';
    foreach ($extra as $k => $v) { $cab .= $k . ': ' . $v . "\r\n"; }
    if ($post !== null) { $http['content'] = http_build_query($post); $cab .= "Content-Type: application/x-www-form-urlencoded\r\n"; }
    $http['header'] = $cab;
    $corpo = (string)file_get_contents('http://' . $endereco . $caminho, false, stream_context_create(['http' => $http]));
    $h = $http_response_header ?? [];
    $r = ['status' => (int)(preg_match('~ (\d{3}) ~', $h[0] ?? '', $m) ? $m[1] : 0), 'local' => '', 'cookie' => '', 'setcookie' => '', 'cab' => implode("\n", $h), 'corpo' => $corpo];
    foreach ($h as $linha) {
        if (stripos($linha, 'Location:') === 0) { $r['local'] = trim(substr($linha, 9)); }
        if (preg_match('/^Set-Cookie:\s*(doerj_painel=[^;]+)/i', $linha, $m)) { $r['cookie'] = $m[1]; $r['setcookie'] = $linha; }
    }
    return $r;
};
try {
    for ($i = 0; $i < 50; $i++) { $c = @stream_socket_client('tcp://' . $endereco, $errno, $erro, .1); if ($c) { fclose($c); break; } usleep(50000); }
    $pdo->exec('DELETE FROM painel_acesso_log');
    $pdo->exec('DELETE FROM painel_acesso');
    $pdo->exec('DELETE FROM risco_revisao');
    // O cache do score tem a contagem e o maior id de risco_revisao na chave; num banco recém-criado os ids se repetem e a chave
    // coincidiria com a de outra prova. Em produção o id nunca volta.
    $pdo->exec('ALTER TABLE risco_revisao AUTO_INCREMENT = ' . random_int(100000, 900000));
    $pdo->exec("DELETE FROM atos WHERE id LIKE 'org-%'"); $pdo->exec("DELETE FROM siga_sancao WHERE orgao = 'TESTE'");
    // O cache do score não tem os contratos na chave: sem apagá-lo, o de outra execução (com ou sem estes contratos) seria servido.
    $limparCache = static function (): void { foreach (glob(sys_get_temp_dir() . '/doerj-cache/interno-*') ?: [] as $f) { @unlink($f); } };
    $limparCache();
    // Duas pastas com 31 contratos da ZETA (sem indício), para a aba Órgãos ter amostra: A em 2020 (5 com sanção vigente na assinatura), B em 2024 (2 com sanção).
    $pdo->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES "
        . "('11222333000181','ZETA LTDA','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','SEI-1/1/2020','2020-03-01','2020-03-01','2020-06-30','Teste','TESTE','Decorrido'),"
        . "('11222333000181','ZETA LTDA','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','SEI-1/1/2024','2024-02-01','2024-02-01','2024-03-31','Teste','TESTE','Decorrido')");
    foreach ([['a', 2020, 5], ['b', 2024, 2]] as [$pz, $ano, $comSancao]) {
        for ($i = 0; $i < 31; $i++) {
            $id = "org-$pz-$i";
            $dt = $i < $comSancao ? "$ano-0" . ($ano === 2020 ? '4' : '2') . '-10' : "$ano-09-10";
            $pdo->prepare("INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug) VALUES (?,?,NULL,?,?)")->execute([$id, $dt, $pz === 'a' ? 'FUNDAÇÃO AURORA' : 'INSTITUTO BOREAL', $pz === 'a' ? 'fundacao-aurora' : 'instituto-boreal']);
            $pdo->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id, 'Texto fictício']);
            $pdo->prepare('INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,rescisao) VALUES (?,0,?,?,?,?,?,?,?,?,?,?,?,0)')
                ->execute([$id, 'contrato', "T$i/$ano-$pz", "Contrato nº T$i/$ano", 'Estado e Empresa Fictícia', 'Serviço de limpeza', 'R$ 10,00', sprintf('SEI-99%s001/%06d/%d', $pz === 'a' ? '1' : '2', $i, $ano), $dt, $dt, $ano . '-12-31', 'datas explícitas']);
            $pdo->prepare('INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES (?,?,0,?,?,?,?,?)')
                ->execute([$id, 'instrumento', 'contratada', 'ZETA LTDA', 'zeta ltda', '11222333000181', 'texto']);
        }
    }
    $negado = 'Este link expirou ou não é válido. Peça um novo a quem o enviou.';
    $htmls = [];   // todo HTML do painel visto, para a prova do style=""

    // Serviço: token de 64 hex, só o hash no banco; truncamento do IP; autor com "via link" mesmo com nome e instituição longos.
    $token = PainelAcesso::criar('Maria Teste', 'Tribunal de Contas Fictício', 48, 'joao');
    $linha = $pdo->query('SELECT * FROM painel_acesso')->fetch(PDO::FETCH_ASSOC);
    $checa('serviço: o token tem 64 hex e o banco guarda só o sha256, em nenhuma coluna o token', preg_match('/^[0-9a-f]{64}$/D', $token) === 1
        && $linha['token_hash'] === hash('sha256', $token) && !str_contains(json_encode($linha), $token) && $linha['criado_por'] === 'joao'
        && strtotime($linha['expira']) - strtotime($linha['criado']) >= 48 * 3600 - 5);
    $checa('serviço: validade fora de 24/48/72 h e 30 dias vira 48 horas; 30 dias = 720 h', (function () use ($pdo) {
        PainelAcesso::criar('Teste Horas', 'Inst', 5, 'joao'); PainelAcesso::criar('Teste Horas 24', 'Inst', 24, 'joao');
        PainelAcesso::criar('Teste Horas 30d', 'Inst', 720, 'joao'); PainelAcesso::criar('Teste Horas 9999', 'Inst', 9999, 'joao');
        $h = $pdo->query("SELECT TIMESTAMPDIFF(HOUR, criado, expira) FROM painel_acesso WHERE nome LIKE 'Teste Horas%' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', $h) === [48, 24, 720, 48];
    })());
    $checa('serviço: rótulo da validade ("48 horas", "30 dias")', PainelAcesso::rotuloHoras(48) === '48 horas' && PainelAcesso::rotuloHoras(72) === '72 horas'
        && PainelAcesso::rotuloHoras(720) === '30 dias');
    // 30 dias continua revogável e reutilizável até vencer: entra duas vezes, revoga, e a terceira entrada e a sessão aberta caem.
    $checa('serviço: link de 30 dias entra de novo, e revogar derruba', (function () use ($pdo) {
        $t = PainelAcesso::criar('Teste Horas Piloto', 'Inst', 720, 'joao');
        $a1 = PainelAcesso::entrar($t); $a2 = PainelAcesso::entrar($t);
        $ok = $a1 && $a2 && $a1['id'] === $a2['id'] && PainelAcesso::valido((int) $a1['id']) !== null;
        PainelAcesso::revogar((int) $a1['id'], 'joao');
        return $ok && PainelAcesso::entrar($t) === null && PainelAcesso::valido((int) $a1['id']) === null;
    })());
    $pdo->exec("DELETE FROM painel_acesso WHERE nome LIKE 'Teste Horas%'");
    $checa('serviço: IP truncado (IPv4 /24, IPv6 /48, inválido vira null)', PainelAcesso::ipTruncado('203.0.113.77') === '203.0.113.0'
        && PainelAcesso::ipTruncado('2001:db8:abcd:1234:5678::1') === '2001:db8:abcd::' && PainelAcesso::ipTruncado('lixo') === null);
    $longo = PainelAcesso::autor(['nome' => str_repeat('N', 120), 'instituicao' => str_repeat('I', 160)]);
    $checa('serviço: autor longo continua terminando em " via link" e cabe em 100 caracteres', mb_strlen($longo) <= 100 && str_ends_with($longo, ' via link'));
    $checa('serviço: token malformado ou desconhecido não entra', PainelAcesso::entrar('abc') === null && PainelAcesso::entrar(str_repeat('0', 64)) === null && PainelAcesso::entrar(strtoupper($token)) === null
        && PainelAcesso::entrar($token) !== null);

    // Sem sessão.
    $sem = $req('/painel/');
    $checa('sem sessão: /painel/ dá 403 com a página de acesso não liberado (a entrada fica na home do lupalegal.rio), sem cookie novo e sem dado do banco', $sem['status'] === 403
        && !str_contains($sem['corpo'], 'action="/painel/entrar"') && str_contains($sem['corpo'], $negado) && $sem['cookie'] === '' && !str_contains($sem['corpo'], 'FULANA'));
    $checa('sem sessão: POST /painel/ e /painel/empresas também dão 403', $req('/painel/', ['acao' => 'duvida'])['status'] === 403 && $req('/painel/empresas')['status'] === 403);
    $checa('sem sessão: empresa e consulta dão 403 e não vazam a sócia', $req('/painel/empresa/29962016')['status'] === 403 && !str_contains($req('/painel/empresa/29962016')['corpo'], 'FULANA')
        && $req('/painel/consulta-ia?alvo=empresa&chave=29962016&fator=situacao')['status'] === 403);

    // Entrada pelo link.
    $e = $req('/painel/entrar/' . $token);
    $cookie = $e['cookie'];
    $checa('entrar/TOKEN: 303 para /painel/, o token não fica na barra', $e['status'] === 303 && $e['local'] === '/painel/' && !str_contains($e['local'], $token));
    $checa('entrar: cookie doerj_painel HttpOnly, Path=/painel/, SameSite=Lax, sem validade (fecha com o navegador)', $cookie !== ''
        && stripos($e['setcookie'], 'HttpOnly') !== false && stripos($e['setcookie'], 'path=/painel/') !== false && stripos($e['setcookie'], 'SameSite=Lax') !== false
        && stripos($e['setcookie'], 'expires=') === false && stripos($e['setcookie'], 'max-age') === false);
    $https = $req('/painel/entrar?t=' . $token, null, '', ['X-Forwarded-Proto' => 'https']);
    $checa('entrar?t=TOKEN também funciona, e atrás do proxy https o cookie sai Secure', $https['status'] === 303 && stripos($https['setcookie'], 'secure') !== false);
    $checa('entrar só por GET', $req('/painel/entrar/' . $token, [])['status'] === 403);

    // Busca única da Visão geral (/painel/busca): decide o destino, 303, sem sessão 403, termo fora do log.
    $gBusca = $req('/painel/', null, $cookie);
    $checa('busca: a Visão geral abre com o formulário GET para /painel/busca, com rótulo visível, campo termo e apoio ligado por aria-describedby',
        $gBusca['status'] === 200 && preg_match('~<form class="filtros" action="/painel/busca" method="get">~', $gBusca['corpo']) === 1
        && str_contains($gBusca['corpo'], '<label class="busca-rotulo" for="g-termo">Empresa, CNPJ ou processo</label>')
        && str_contains($gBusca['corpo'], 'name="termo"') && str_contains($gBusca['corpo'], 'aria-describedby="g-termo-apoio"') && str_contains($gBusca['corpo'], 'id="g-termo-apoio"'));
    $checa('entrada por tarefa e perguntas antes do panorama factual',
        str_contains($gBusca['corpo'], 'O que você precisa pesquisar hoje?')
        && str_contains($gBusca['corpo'], 'href="#g-termo"><strong>Partir de uma denúncia ou manifestação</strong>')
        && str_contains($gBusca['corpo'], 'href="/painel/empresas"><strong>Pesquisar fornecedor e histórico</strong>')
        && str_contains($gBusca['corpo'], 'href="/painel/contratos"><strong>Examinar contratos e aditivos</strong>')
        && str_contains($gBusca['corpo'], 'href="/painel/prazos"><strong>Acompanhar prazos e publicações</strong>')
        && str_contains($gBusca['corpo'], 'href="/painel/pncp"')
        && str_contains($gBusca['corpo'], 'href="/painel/fluxos"')
        && str_contains($gBusca['corpo'], 'href="/painel/empresas?fator=socio_mesmo_orgao"')
        && strpos($gBusca['corpo'], 'Perguntas para conferir') < strpos($gBusca['corpo'], 'O acervo em números'));
    $checa('abertura sem filas de risco, ranking ou mapa de sedes',
        !str_contains($gBusca['corpo'], 'Empresas em evidência')
        && !str_contains($gBusca['corpo'], 'Contratos em evidência')
        && !str_contains($gBusca['corpo'], 'Panorama da triagem')
        && !str_contains($gBusca['corpo'], 'id="sedes-rj-t"')
        && !str_contains($gBusca['corpo'], 'Contratos com risco alto ou médio'));
    foreach (['empresas?q=ALFA', 'contratos?fator=sancionada_na_assinatura'] as $recorte) {
        $lista = $req('/painel/' . $recorte, null, $cookie)['corpo'];
        preg_match('~id="(item-[a-f0-9]+)"[^>]*>.*?class="fila__nome[^"]*" href="([^"]+)"~s', $lista, $alvoFila);
        $fichaFila = $alvoFila ? $req(html_entity_decode($alvoFila[2]), null, $cookie)['corpo'] : '';
        $checa('retorno ao item e filtro de ' . $recorte, $alvoFila && str_contains($fichaFila, 'href="/painel/' . $recorte . '#' . $alvoFila[1] . '"'));
    }
    $destinosBusca = [
        '12.345.678/0001-90'     => '/painel/empresas?q=12.345.678%2F0001-90',
        '12345678'               => '/painel/empresas?q=12345678',
        'SEI-150016/212531/2025' => '/painel/empresas?processo=SEI-150016%2F212531%2F2025',
        '320001/000578/2024'     => '/painel/empresas?processo=320001%2F000578%2F2024',
        'E-35/192/32/2019'       => '/painel/empresas?processo=E-35%2F192%2F32%2F2019',
        'Perkin Elmer'           => '/painel/empresas?q=Perkin+Elmer',
        ''                       => '/painel/empresas',
    ];
    $okBusca = 0;
    foreach ($destinosBusca as $termo => $destino) {
        $r = $req('/painel/busca?' . http_build_query(['termo' => (string) $termo]), null, $cookie);
        if ($r['status'] === 303 && $r['local'] === $destino) { $okBusca++; }
    }
    $checa('busca: CNPJ e raiz vão para q; SEI, processo com barra e E- vão para processo; nome vai para q; vazio vai para /painel/empresas (todos 303)', $okBusca === count($destinosBusca));
    $sBusca = $req('/painel/busca?termo=Perkin');
    $checa('busca: sem sessão /painel/busca dá 403 e não redireciona', $sBusca['status'] === 403 && $sBusca['local'] === '');
    $req('/painel/busca?termo=' . rawurlencode('Termo-Sigiloso-Zeta 98.765.432/0001-10'), null, $cookie);
    $req('/painel/busca?termo=' . rawurlencode('SEI-777777/000000/2031'), null, $cookie);
    $logBusca = implode("\n", $pdo->query('SELECT caminho FROM painel_acesso_log')->fetchAll(PDO::FETCH_COLUMN));
    $checa('busca: o termo (nome, CNPJ, processo) não vai para o log de páginas vistas, e a rota nem é registrada', !str_contains($logBusca, 'Sigiloso') && !str_contains($logBusca, '98.765.432')
        && !str_contains($logBusca, '777777') && !str_contains($logBusca, '/painel/busca'));
    // Tema claro opcional: cookie painel_tema, escolhido por GET, sem JavaScript.
    $tEsc = $req('/painel/empresas', null, $cookie);
    $checa('tema: sem cookie o <html> não leva data-tema e o link oferece "Usar tema claro"', $tEsc['status'] === 200 && preg_match('~<html lang="pt-BR">~', $tEsc['corpo']) === 1
        && !str_contains($tEsc['corpo'], 'data-tema') && str_contains($tEsc['corpo'], '>Usar tema claro</a>') && !str_contains($tEsc['corpo'], 'Usar tema escuro')
        && str_contains($tEsc['corpo'], 'href="/painel/tema?para=claro&amp;volta=%2Fpainel%2Fempresas"'));
    $tSet = $req('/painel/tema?para=claro&volta=/painel/empresas', null, $cookie);
    $checa('tema: GET /painel/tema?para=claro dá 303 para a página de origem e grava painel_tema=claro (Path=/painel, HttpOnly, Max-Age de 1 ano, SameSite=Lax)',
        $tSet['status'] === 303 && $tSet['local'] === '/painel/empresas' && preg_match('~^Set-Cookie: painel_tema=claro;~mi', $tSet['cab']) === 1
        && preg_match('~^Set-Cookie: painel_tema=claro;.*Path=/painel(;|$)~mi', $tSet['cab']) === 1 && preg_match('~^Set-Cookie: painel_tema=claro;.*HttpOnly~mi', $tSet['cab']) === 1
        && preg_match('~^Set-Cookie: painel_tema=claro;.*SameSite=Lax~mi', $tSet['cab']) === 1 && preg_match('~^Set-Cookie: painel_tema=claro;.*Max-Age=3153\d{4}~mi', $tSet['cab']) === 1
        && !preg_match('~^Set-Cookie: painel_tema=claro;.*;\s*Secure~mi', $tSet['cab']));
    $tSeg = $req('/painel/tema?para=claro', null, $cookie, ['X-Forwarded-Proto' => 'https']);
    $checa('tema: atrás do proxy https o cookie do tema sai Secure; sem "volta" cai em /painel/', $tSeg['status'] === 303 && $tSeg['local'] === '/painel/'
        && preg_match('~^Set-Cookie: painel_tema=claro;.*;\s*Secure~mi', $tSeg['cab']) === 1);
    $tCla = $req('/painel/empresas', null, $cookie . '; painel_tema=claro');
    $checa('tema: com o cookie claro o <html> leva data-tema="claro" e o link oferece "Usar tema escuro" (volta para a mesma página); a prova de inline continua',
        $tCla['status'] === 200 && str_contains($tCla['corpo'], '<html lang="pt-BR" data-tema="claro">') && str_contains($tCla['corpo'], '>Usar tema escuro</a>')
        && str_contains($tCla['corpo'], 'href="/painel/tema?para=escuro&amp;volta=%2Fpainel%2Fempresas"') && !str_contains($tCla['corpo'], 'Usar tema claro')
        && !preg_match('/\sstyle\s*=/i', $tCla['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $tCla['corpo']) && !preg_match('/\sonclick\s*=/i', $tCla['corpo']));
    $tOutro = [$req('/painel/empresas', null, $cookie . '; painel_tema=Claro'), $req('/painel/empresas', null, $cookie . '; painel_tema=escuro'), $req('/painel/empresas', null, $cookie . '; painel_tema=claro%20')];
    $checa('tema: valor de cookie diferente de "claro" (Claro, escuro, claro com sufixo) é ignorado', array_sum(array_map(static fn ($r) => $r['status'] === 200 && !str_contains($r['corpo'], 'data-tema') ? 1 : 0, $tOutro)) === 3);
    $tEscolhe = $req('/painel/tema?para=escuro&volta=/painel/mapa%3Fcamada%3Dexecucao', null, $cookie . '; painel_tema=claro');
    $checa('tema: voltar ao escuro grava painel_tema=escuro e preserva a consulta da página de origem', $tEscolhe['status'] === 303 && $tEscolhe['local'] === '/painel/mapa?camada=execucao'
        && preg_match('~^Set-Cookie: painel_tema=escuro;~mi', $tEscolhe['cab']) === 1);
    $tRuim = ['https://exemplo.com', '//exemplo.com', '/interno', '/painel/../interno', '/painel//exemplo.com', "/painel/\r\nSet-Cookie: a=b", '/painel\\exemplo', 'painel/empresas', '/paineis'];
    $checa('tema: "volta" que não é caminho de /painel (esquema, //, barra invertida, .., quebra de linha, outra área) cai em /painel/ e nunca sai do painel',
        array_sum(array_map(function ($v) use ($req, $cookie) { $r = $req('/painel/tema?' . http_build_query(['para' => 'claro', 'volta' => $v]), null, $cookie);
            return $r['status'] === 303 && $r['local'] === '/painel/' && !str_contains($r['cab'], 'Set-Cookie: a=b') ? 1 : 0; }, $tRuim)) === count($tRuim));
    $tInv = [$req('/painel/tema', null, $cookie), $req('/painel/tema?para=roxo', null, $cookie), $req('/painel/tema?para[]=claro', null, $cookie)];
    $checa('tema: "para" ausente, desconhecido ou em lista é recusado (400) e não grava cookie', array_sum(array_map(static fn ($r) => $r['status'] === 400 && !str_contains($r['cab'], 'painel_tema') ? 1 : 0, $tInv)) === 3);
    $tSem = $req('/painel/tema?para=claro&volta=/painel/');
    $checa('tema: sem sessão /painel/tema dá 403 como as outras páginas, sem gravar cookie', $tSem['status'] === 403 && str_contains($tSem['corpo'], $negado) && !str_contains($tSem['cab'], 'painel_tema'));
    $checa('tema: a página de acesso negado não oferece o link nem data-tema (sem acesso não há o que escolher)', !str_contains($tSem['corpo'], 'Usar tema') && !str_contains($tSem['corpo'], 'data-tema="claro"'));
    $tNeg = $req('/painel/', null, 'painel_tema=claro');
    $checa('tema: o cookie do tema sozinho não abre o painel (403)', $tNeg['status'] === 403 && str_contains($tNeg['corpo'], $negado) && !str_contains($tNeg['corpo'], 'name="csrf"') && $tNeg['cookie'] === '');
    $css = $req('/assets/css/painel.css')['corpo'];
    $checa('tema: painel.css tem o bloco claro com color-scheme light e a impressão continua branca nos dois temas', preg_match('~html\[data-tema="claro"\] \{\s*color-scheme: light;~', $css) === 1
        && preg_match('~@media print \{.*?body \{ background: #fff none; color: #000;~s', $css) === 1 && strrpos($css, 'html[data-tema="claro"] {') < strrpos($css, '@media print'));
    $checa('tema: nenhuma cor literal clara/escura fora do :root, do bloco claro e da impressão (#fff, rgb(255 255 255…), rgb(0 0 0…)), salvo a moldura branca das figuras do manual', (function () use ($css) {
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        $css = preg_replace('~:root \{.*?\n\}~s', '', $css, 1);
        $css = preg_replace('~html\[data-tema="claro"\] \{.*?\n\}~s', '', $css, 1);
        $css = preg_replace('~@media print \{.*\z~s', '', $css);
        $css = str_replace('.manual img { display: block; max-width: 100%; height: auto; margin: 1rem 0; background: #fff;', '.manual img {', $css);
        return !preg_match('~#fff\b|rgba?\(\s*255[ ,]+255[ ,]+255|rgba?\(\s*0[ ,]+0[ ,]+0~i', $css);
    })());

    $checa('fluxos: restrito por sessão e com exploração de unidades', $req('/painel/fluxos')['status'] === 403
        && str_contains($req('/painel/fluxos', null, $cookie)['corpo'], 'Unidades e fornecedores')
        && str_contains($req('/painel/fluxos', null, $cookie)['corpo'], 'fluxo-haltere__agora')
        && !str_contains($req('/painel/fluxos', null, $cookie)['corpo'], 'fluxo-ramos')
        && !str_contains($req('/painel/fluxos', null, $cookie)['corpo'], ' style='));

    // A visão geral.
    $g = $req('/painel/', null, $cookie);
    $htmls[] = $g['corpo'];
    $checa('visão geral: 200, com o nome, a instituição, a validade e o aviso permanente', $g['status'] === 200 && str_contains($g['corpo'], 'Acesso de Maria Teste (Tribunal de Contas Fictício)')
        && preg_match('~válido até <time[^>]*>\d{2}/\d{2}/\d{4} \d{2}:\d{2}</time>~', $g['corpo']) === 1
        && str_contains($g['corpo'], 'Pesquisa e verificação documental. Indícios para verificação, não prova de irregularidade. Dados pessoais protegidos pela LGPD: uso restrito à fiscalização.'));
    $checa('visão geral: panorama factual e percursos, sem filas, mapa, cartão aninhado ou bloco final redundante', str_contains($g['corpo'], 'Empresas avaliadas com CNPJ')
        && str_contains($g['corpo'], 'Contratos avaliados') && str_contains($g['corpo'], 'Empresas com sanção vigente')
        && str_contains($g['corpo'], '<section class="abertura__percurso" data-lupa-motion="percurso" aria-labelledby="g-percurso">')
        && str_contains($g['corpo'], '<ol class="percurso">') && str_contains($g['corpo'], 'Da pergunta à fonte')
        && !str_contains($g['corpo'], 'Um acervo, diferentes trabalhos')
        && !str_contains($g['corpo'], 'Empresas em evidência') && !str_contains($g['corpo'], 'Contratos em evidência')
        && !str_contains($g['corpo'], 'Onde ficam as sedes das empresas com indício?')
        && str_contains($g['corpo'], 'href="/painel/empresas"') && str_contains($g['corpo'], 'href="/painel/contratos"'));
    $checa('movimento: visão geral inclui script local e marcadores explícitos, sem contagem falsa', str_contains($g['corpo'], '/assets/js/dashboard-motion.js') && str_contains($g['corpo'], 'data-lupa-motion="numeros"') && str_contains($g['corpo'], 'data-lupa-motion="percurso"'));
    $motion = $req('/assets/js/dashboard-motion.js');
    $checa('movimento: script local servido sem redirecionar', $motion['status'] === 200 && str_contains($motion['corpo'], 'IntersectionObserver'));
    $checa('cabeçalhos: CSP, no-referrer, no-store e noindex', str_contains($g['cab'], "default-src 'self'") && stripos($g['cab'], 'Referrer-Policy: no-referrer') !== false
        && stripos($g['cab'], 'Cache-Control: no-store, private') !== false && stripos($g['cab'], 'X-Robots-Tag: noindex') !== false && substr_count(strtolower($g['cab']), 'referrer-policy') === 1);
    $checa('tema: só painel.css (não o base.css) e nenhum JS embutido', str_contains($g['corpo'], '/assets/css/painel.css') && !str_contains($g['corpo'], '/css/base.css') && !preg_match('~<script(?![^>]*\bsrc=)~', $g['corpo']));
    $css = $req('/assets/css/painel.css');
    $checa('painel.css abre e respeita prefers-reduced-motion', $css['status'] === 200 && str_contains($css['corpo'], 'prefers-reduced-motion') && !str_contains($css['corpo'], 'style='));

    // Prazos críticos: a sala de situação usa o mesmo vínculo, mostra a origem e não inventa saldo de obra.
    $limparCache();
    $pz = $req('/painel/prazos', null, $cookie);
    $htmls[] = $pz['corpo'];
    $checa('prazos: 200, título, cards, filtros, origem e aviso de que não registra providência',
        $pz['status'] === 200 && str_contains($pz['corpo'], '<h1 class="titulo">Prazos críticos</h1>')
        && str_contains($pz['corpo'], 'vencidos nos últimos 90 dias') && str_contains($pz['corpo'], 'name="janela"')
        && str_contains($pz['corpo'], 'name="pasta"') && str_contains($pz['corpo'], 'Todas as pastas')
        && str_contains($pz['corpo'], 'De onde vêm estes números') && str_contains($pz['corpo'], 'Atualizar agora')
        && str_contains($pz['corpo'], 'não registra providência nem responsável')
        && str_contains($pz['corpo'], 'A fonte é carregada uma vez por dia')
        && str_contains($pz['corpo'], 'não calcula saldo a executar') && str_contains($pz['corpo'], 'href="/ato/'));
    $checa('prazos: menu com aria-current, sem style inline, sem script inline e sem erro PHP',
        str_contains($pz['corpo'], '<a href="/painel/prazos" aria-current="page">Prazos críticos</a>')
        && !preg_match('/\sstyle\s*=/i', $pz['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $pz['corpo'])
        && !str_contains($pz['corpo'], 'Warning') && !str_contains($pz['corpo'], 'Notice'));
    $checa('prazos: filtro de 30 dias e o recálculo forçado respondem; sem sessão é 403',
        $req('/painel/prazos?janela=30&continuado=1', null, $cookie)['status'] === 200
        && $req('/painel/prazos?atualizar=1', null, $cookie)['status'] === 200
        && $req('/painel/prazos')['status'] === 403);

    // Boletim diário do SIGA (RF-CGE-5): dois boletins de fixture; o mais recente é o padrão, ?dia= inválido cai nele, sem sessão é 403.
    $bol = static fn (string $dia, array $d) => $pdo->prepare('REPLACE INTO siga_boletim (dia,gerado_em,regras,dados) VALUES (?,?,?,?)')->execute([$dia, $dia . ' 22:00:00', 'boletim-1', json_encode($d, JSON_UNESCAPED_UNICODE)]);
    $pdo->exec('DELETE FROM siga_boletim');
    $bolVazio = $req('/painel/boletim', null, $cookie);
    $htmls[] = $bolVazio['corpo'];
    $bol('2026-12-09', ['dia' => '2026-12-09', 'regras' => 'boletim-1', 'novos' => 0, 'valor_novo' => 0, 'concentracao' => [], 'repeticao' => ['sinais' => [], 'mesmo_processo' => []], 'precos' => [], 'sem_itens' => [], 'reaparicoes' => []]);
    $bol('2026-12-10', ['dia' => '2026-12-10', 'regras' => 'boletim-1', 'novos' => 5, 'valor_novo' => 10000000.0,
        'concentracao' => [['raiz' => '11111111', 'fornecedor' => 'ALFA SINTETICA LTDA', 'contratos' => 1, 'valor' => 6000000.0, 'parte' => 60.0, 'total_dia' => 10000000.0, 'contratos_dia' => 5]],
        'repeticao' => ['sinais' => [['raiz' => '22222222', 'fornecedor' => 'BETA SINTETICA LTDA', 'unidade' => 'SECRETARIA A', 'data' => '2026-12-10', 'contratos' => 3, 'processos' => 2, 'valor' => 30.0, 'codigos' => [1, 2, 3]]],
            'mesmo_processo' => [['raiz' => '33333333', 'fornecedor' => 'GAMA SINTETICA LTDA', 'unidade' => 'SECRETARIA B', 'data' => '2026-12-10', 'contratos' => 3, 'processos' => 1, 'valor' => 30.0, 'codigos' => [4, 5, 6]]]],
        'precos' => [['codigo' => 1, 'contratacao' => 'K1', 'raiz' => '11111111', 'fornecedor' => 'ALFA SINTETICA LTDA', 'unidade' => 'SECRETARIA A', 'id_item' => 1, 'descricao' => 'LUVA DE TESTE', 'qtde' => 100.0, 'vl_unit' => 50.0, 'mediana' => 10.0, 'razao' => 5.0, 'n_compras' => 8, 'excesso' => 4000000.0]],
        'sem_itens' => ['K2'], 'reaparicoes' => [['codigo' => 7, 'contratacao' => 'K7', 'unidade' => 'SECRETARIA A', 'fornecedor' => 'ALFA SINTETICA LTDA', 'raiz' => '11111111', 'valor' => 5.0]],
        'cancelados' => ['total' => 1, 'valor' => 50.0, 'codigos' => [987]]]);
    $bo = $req('/painel/boletim', null, $cookie);
    $boAnt = $req('/painel/boletim?dia=2026-12-09', null, $cookie);
    $boRuim = $req('/painel/boletim?dia=' . rawurlencode("2026-12-10' OR 1=1"), null, $cookie);
    $boInex = $req('/painel/boletim?dia=2020-01-01', null, $cookie);
    $htmls[] = $bo['corpo']; $htmls[] = $boAnt['corpo'];
    $checa('boletim: sem boletim gerado a página abre com a explicação, sem erro', $bolVazio['status'] === 200 && str_contains($bolVazio['corpo'], 'Ainda não há boletim') && !str_contains($bolVazio['corpo'], 'Warning'));
    $checa('boletim: 200, um h1, aviso de pista e não irregularidade, os três blocos, a reaparição e o histórico',
        $bo['status'] === 200 && substr_count($bo['corpo'], '<h1') === 1 && str_contains($bo['corpo'], 'Boletim diário do SIGA')
        && str_contains($bo['corpo'], 'pistas para verificação, não irregularidade') && str_contains($bo['corpo'], 'Boletim de 10/12/2026')
        && str_contains($bo['corpo'], 'Concentração do dia') && str_contains($bo['corpo'], '60,0%') && str_contains($bo['corpo'], 'Repetição no mesmo dia')
        && str_contains($bo['corpo'], 'mesmo processo, provável itens de um único certame') && str_contains($bo['corpo'], 'Preço acima da mediana do Estado')
        && str_contains($bo['corpo'], 'LUVA DE TESTE') && str_contains($bo['corpo'], 'confira a unidade de fornecimento antes de comparar')
        && str_contains($bo['corpo'], 'itens ainda não carregados') && str_contains($bo['corpo'], 'Reaparições') && str_contains($bo['corpo'], 'Últimos boletins')
        && str_contains($bo['corpo'], 'href="/painel/boletim?dia=2026-12-09"') && str_contains($bo['corpo'], 'href="/painel/empresa/11111111"'));
    $checa('boletim: cancelados são ditos à parte, com valor e código; boletim antigo, sem essa chave, não mostra a linha',
        str_contains($bo['corpo'], '1 contrato(s) que já chegaram') && str_contains($bo['corpo'], 'R$ 50,00') && str_contains($bo['corpo'], '987') && !str_contains($boAnt['corpo'], 'cancelados ou rejeitados'));
    $checa('boletim: tabelas com caption e th scope, menu aceso, sem style inline, sem script inline, sem CPF',
        substr_count($bo['corpo'], '<caption') >= 4 && substr_count($bo['corpo'], '<table') === substr_count($bo['corpo'], '<caption') && str_contains($bo['corpo'], '<th scope="col">')
        && str_contains($bo['corpo'], '<a href="/painel/boletim" aria-current="page">Boletim SIGA</a>')
        && !preg_match('/\sstyle\s*=/i', $bo['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $bo['corpo']) && !preg_match('/\d{3}\.\d{3}\.\d{3}-\d{2}/', $bo['corpo']));
    $checa('boletim: ?dia= antigo mostra aquele dia ("nenhum contrato novo"); inválido ou inexistente cai no mais recente sem erro',
        $boAnt['status'] === 200 && str_contains($boAnt['corpo'], 'Boletim de 09/12/2026') && str_contains($boAnt['corpo'], 'Nenhum contrato novo nesta carga')
        && $boRuim['status'] === 200 && str_contains($boRuim['corpo'], 'Boletim de 10/12/2026') && $boInex['status'] === 200 && str_contains($boInex['corpo'], 'Boletim de 10/12/2026'));
    $checa('boletim: sem sessão é 403 e não vaza o fornecedor', $req('/painel/boletim')['status'] === 403 && !str_contains($req('/painel/boletim')['corpo'], 'ALFA SINTETICA'));
    $pdo->exec('DELETE FROM siga_boletim');

    // Cobertura do SIGA: empresa só no SIGA aparece na fila com a etiqueta e a ficha abre com os contratos do SIGA e a sanção.
    $fs = $req('/painel/empresas?q=73000001', null, $cookie);
    $ff = $req('/painel/empresa/73000001', null, $cookie);
    $htmls[] = $fs['corpo']; $htmls[] = $ff['corpo'];
    $checa('cobertura SIGA: a fila traz a empresa só do SIGA com a etiqueta e a ficha abre com contrato do SIGA, sanção e sem ficha pública',
        $fs['status'] === 200 && str_contains($fs['corpo'], 'só no SIGA') && $ff['status'] === 200 && str_contains($ff['corpo'], 'Contratos no Portal de Compras (SIGA)')
        && str_contains($ff['corpo'], 'Contrato 80') && str_contains($ff['corpo'], 'Inidoneidade') && !str_contains($ff['corpo'], 'Ficha pública') && !str_contains($ff['corpo'], 'Warning') && !str_contains($ff['corpo'], 'Notice'));
    // Bateria 2 (28/11/2026): empresa só no SIGA com cadastro na Receita. O bloco da triagem tem de mostrar situação e abertura, não "sem cadastro".
    $pdo->exec("DELETE FROM empresa_receita WHERE raiz = '73000001'");
    $pdo->exec("INSERT INTO empresa_receita (raiz, razao_social, situacao, data_situacao, abertura, edicao) VALUES ('73000001', 'SIGA SANCIONADA TESTE LTDA', 'Baixada', '2024-04-01', '2019-03-15', '2026-10')");
    $fc = $req('/painel/empresa/73000001', null, $cookie);
    $pdo->exec("DELETE FROM empresa_receita WHERE raiz = '73000001'");
    $triFc = preg_match('#<h2 id="c-tri".*?(?=<h2 id="|$)#s', $fc['corpo'], $mt) ? $mt[0] : '';
    $checa('bateria 2: ficha só no SIGA com cadastro mostra no bloco da triagem a situação e a abertura (e não "sem cadastro")',
        $fc['status'] === 200 && str_contains($triFc, 'Baixada') && str_contains($triFc, 'abertura em 15/03/2019') && !str_contains($triFc, 'sem cadastro da Receita carregado'));
    // Listas.
    $le = $req('/painel/empresas', null, $cookie);
    $lc = $req('/painel/contratos', null, $cookie);
    $htmls[] = $le['corpo']; $htmls[] = $lc['corpo'];
    $checa('listas: empresas e contratos abrem, com filtros e a OMEGA DIGITAL (raiz da ALFA) na busca', $le['status'] === 200 && $lc['status'] === 200 && str_contains($le['corpo'], 'name="nivel"') && str_contains($le['corpo'], '/painel/empresa/') && str_contains($req('/painel/empresas?q=omega', null, $cookie)['corpo'], 'OMEGA DIGITAL')
        && str_contains($lc['corpo'], 'name="orgao"') && str_contains($lc['corpo'], '/painel/contrato?chave='));
    $filtradas = [$req('/painel/empresas?nivel=alto&q=alfa&pagina=1', null, $cookie), $req('/painel/empresas?q=zzzz', null, $cookie), $req('/painel/contratos?nivel=alto&q=gama', null, $cookie), $req('/painel/contratos?fator=aditivo_apos_fim', null, $cookie)];
    $checa('listas: filtros e busca sem resultado respondem 200', array_sum(array_map(static fn ($r) => $r['status'] === 200 ? 1 : 0, $filtradas)) === 4 && str_contains($filtradas[1]['corpo'], 'Nenhum nome igual no acervo'));
    // Filtro de órgãos: o rótulo é o nome publicado do grupo, nunca o slug com ucfirst (nome cortado no filtro, 26/11/2026).
    $rotulosOk = true; $nOpcoes = 0;
    foreach ([$le['corpo'], $lc['corpo']] as $pagina) {
        preg_match('~<select id="f-orgao".*?</select>~s', $pagina, $sel);
        preg_match_all('~<option value="([^"]+)"[^>]*>([^<]*)</option>~', $sel[0] ?? '', $ops, PREG_SET_ORDER);
        foreach ($ops as [, $v, $r]) {
            $nOpcoes++;
            $v = html_entity_decode($v, ENT_QUOTES); $r = html_entity_decode($r, ENT_QUOTES);
            if ($r === ucfirst(str_replace('-', ' ', $v)) && !isset(Acervo::ENTIDADES[$v])) { $rotulosOk = false; echo "  rótulo do slug cru: $v
"; }
        }
    }
    $checa('filtro de órgãos do painel: nenhum rótulo vem do slug (ucfirst) e há opções', $rotulosOk && $nOpcoes > 0);
    preg_match('~href="(/painel/contrato\?chave=[^"]+)"~', $lc['corpo'], $m);
    $urlContrato = html_entity_decode($m[1] ?? '', ENT_QUOTES);
    $ct = $req($urlContrato, null, $cookie);
    $htmls[] = $ct['corpo'];
    $checa('contrato: abre com fatores, histórico, processo e link para a empresa', $urlContrato !== '' && $ct['status'] === 200 && str_contains($ct['corpo'], 'Histórico de publicações')
        && str_contains($ct['corpo'], 'Fatores') && str_contains($ct['corpo'], '/painel/empresa/') && str_contains($ct['corpo'], 'Pesquisar no SEI'));
    $checa('contrato: seis etapas narrativas na ordem do HTML, sem a grade de três colunas',
        str_contains($ct['corpo'], 'ficha-narrativa') && str_contains($ct['corpo'], 'Etapa 01 · Identidade do contrato')
        && strpos($ct['corpo'], 'id="ficha-etapa-01"') < strpos($ct['corpo'], 'id="ficha-etapa-02"')
        && strpos($ct['corpo'], 'id="ficha-etapa-02"') < strpos($ct['corpo'], 'id="ficha-etapa-03"')
        && strpos($ct['corpo'], 'id="ficha-etapa-03"') < strpos($ct['corpo'], 'id="ficha-etapa-04"')
        && strpos($ct['corpo'], 'id="ficha-etapa-04"') < strpos($ct['corpo'], 'id="ficha-etapa-05"')
        && strpos($ct['corpo'], 'id="ficha-etapa-05"') < strpos($ct['corpo'], 'id="ficha-etapa-06"')
        && strpos($ct['corpo'], 'id="k-fat"') < strpos($ct['corpo'], 'id="k-dados"')
        && strpos($ct['corpo'], 'id="k-dados"') < strpos($ct['corpo'], 'id="k-his"')
        && strpos($ct['corpo'], 'id="k-his"') < strpos($ct['corpo'], 'id="minutas-t"')
        && str_contains($ct['corpo'], 'id="k-nao"') && str_contains($ct['corpo'], 'O que esta ficha não mostra')
        && !str_contains($ct['corpo'], '<div class="grade">'));
    $checa('F3: ficha do contrato traz "Como verificar" em cada fator e as três minutas em textarea somente leitura, sem CPF',
        str_contains($ct['corpo'], '<details class="roteiro"><summary>Como verificar</summary>') && str_contains($ct['corpo'], 'Minutas para revisão') && substr_count($ct['corpo'], '<textarea') >= 3
        && substr_count($ct['corpo'], 'readonly>Minuta para revisão humana.') === 3 && !preg_match('/\*{3}\d{6}\*{2}/', $ct['corpo']));
    $checa('contrato inexistente: 404 dentro do painel', $req('/painel/contrato?chave=nao|existe', null, $cookie)['status'] === 404 && $req('/painel/nada', null, $cookie)['status'] === 404);

    // Publicação no PNCP (art. 94): indicador do órgão, fora do score. Todo processo de contrato do Diário ganha um registro do PNCP atrasado
    // (assinatura 05/01/2026, publicação 02/03/2026: mais de 20 dias úteis) e um segundo, em dia, só para o processo ALFA.
    $pdo->exec('DELETE FROM pncp_contrato');
    $nPncp = 0;
    foreach ($pdo->query("SELECT DISTINCT processo FROM contratacao_instrumento WHERE processo IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $procSei) {
        $pdo->prepare('INSERT INTO pncp_contrato (numero_controle,tipo,processo,processo_digitos,unidade_nome,fornecedor_nome,objeto,assinatura,publicacao,coletado) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([sprintf('42498600000171-2-%06d/2026', ++$nPncp), 'Contrato (termo inicial)', $procSei, substr(preg_replace('/\D/', '', $procSei), 0, 40), 'UNIDADE <TESTE>', 'EMPRESA FICTÍCIA LTDA', 'Objeto <b>x</b>', '2026-01-05', '2026-03-02 10:00:00', '2026-11-27 06:00:00']);
    }
    $pdo->prepare('INSERT INTO pncp_contrato (numero_controle,tipo,processo,processo_digitos,unidade_nome,assinatura,publicacao,coletado) VALUES (?,?,?,?,?,?,?,?)')
        ->execute(['42498600000171-2-900001/2026', 'Contrato (termo inicial)', 'SEI-999999/000001/2026', '9999990000012026', 'UNIDADE EM DIA', '2026-05-04', '2026-05-05 10:00:00', '2026-11-27 06:00:00']);
    $pn = $req('/painel/pncp', null, $cookie);
    $htmls[] = $pn['corpo'];
    $checa('PNCP: 200, título, explicação do art. 94, "fora do score", universo e a tabela por unidade com cabeçalho scope', $pn['status'] === 200 && str_contains($pn['corpo'], '<h1 class="titulo">Publicação no PNCP (art. 94)</h1>')
        && str_contains($pn['corpo'], 'condição indispensável para a eficácia') && str_contains($pn['corpo'], 'Indicador do órgão, fora do score') && str_contains($pn['corpo'], '42.498.600/0001-71')
        && str_contains($pn['corpo'], 'Autarquias e fundações com CNPJ próprio ficam de fora') && str_contains($pn['corpo'], '<th scope="col" class="num">Mais de 20</th>')
        && str_contains($pn['corpo'], 'aria-label="Contratos por unidade, tabela com rolagem horizontal"') && str_contains($pn['corpo'], 'href="/painel/pncp?unidade=UNIDADE%20%3CTESTE%3E#p-lista"'));
    $checa('PNCP: a unidade vem escapada e a unidade com mais de 20 vem antes da que está em dia', !str_contains($pn['corpo'], 'UNIDADE <TESTE>') && str_contains($pn['corpo'], 'UNIDADE &lt;TESTE&gt;')
        && strpos($pn['corpo'], 'UNIDADE &lt;TESTE&gt;') < strpos($pn['corpo'], 'UNIDADE EM DIA'));
    $pu = $req('/painel/pncp?unidade=' . rawurlencode('UNIDADE <TESTE>'), null, $cookie);
    $htmls[] = $pu['corpo'];
    $checa('PNCP: a unidade abre a lista dos atrasados, com número de controle e link do PNCP, sem o objeto cru', $pu['status'] === 200 && str_contains($pu['corpo'], 'mais de 20 dias úteis (' . $nPncp . ')')
        && str_contains($pu['corpo'], 'href="https://pncp.gov.br/app/contratos/42498600000171/2026/1"') && str_contains($pu['corpo'], '<td class="num">') && !str_contains($pu['corpo'], '<b>x</b>') && str_contains($pu['corpo'], 'Objeto &lt;b&gt;x&lt;/b&gt;'));
    $checa('PNCP: sem sessão é 403, e o menu leva à página', $req('/painel/pncp')['status'] === 403 && str_contains($g['corpo'], 'href="/painel/pncp"') && str_contains($pn['corpo'], '<a href="/painel/pncp" aria-current="page">PNCP</a>'));
    $limparCache();
    // O contrato 1/2024 da ALFA, processo SEI-260001/000001/2024 (a busca da lista casa pelos dígitos do processo).
    // Desde as decisões 8 e 9 (08/12/2026) este contrato só tem contexto (empresa_medio, peso 0) e sai da fila: a chave vem do score (fila ou contexto).
    // Em outro processo PHP: calcular o score aqui deixaria estado estático que muda o md5 do grafo, provado mais abaixo.
    $scriptCt = $alvo . '/chave-contrato.php';
    file_put_contents($scriptCt, '<?php require __DIR__ . "/app/bootstrap.php"; foreach (["Interno", "Contratacoes", "Empresas", "PncpPublicacao"] as $c) { require_once __DIR__ . "/app/" . $c . ".php"; }'
        . ' $r = Empresas::riscosContratos(Empresas::riscos()); foreach (array_merge($r["itens"], $r["contexto"]) as $i) { if (($i["processo"] ?? "") === "SEI-260001/000001/2024") { echo $i["chave"]; break; } }');
    $chaveCt = trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($scriptCt)));
    unlink($scriptCt);
    $cp = $req('/painel/contrato?chave=' . rawurlencode($chaveCt), null, $cookie);
    $checa('contrato com processo no PNCP: aviso de conformidade com os dias úteis, a lei, "fora do score" e o link', $cp['status'] === 200
        && preg_match('~<p class="aviso">Publicado no PNCP \d{2,} dias úteis depois da assinatura \(art\. 94 da Lei 14\.133: contrato ineficaz até a publicação\)\. Indicador do órgão, fora do score\.~', $cp['corpo']) === 1
        && str_contains($cp['corpo'], 'Ver no PNCP'));
    $pdo->exec("UPDATE pncp_contrato SET publicacao = '2026-01-08 10:00:00'");
    $cn = $req('/painel/contrato?chave=' . rawurlencode($chaveCt), null, $cookie);
    $checa('contrato publicado no prazo: só a data, sem o aviso destacado', $cn['status'] === 200 && str_contains($cn['corpo'], 'Publicado no PNCP em 08/01/2026.') && !str_contains($cn['corpo'], 'contrato ineficaz até a publicação'));
    $pdo->exec('DELETE FROM pncp_contrato');
    $cs = $req('/painel/contrato?chave=' . rawurlencode($chaveCt), null, $cookie);
    $checa('contrato sem registro no PNCP: nenhum aviso', $cs['status'] === 200 && !str_contains($cs['corpo'], 'Publicado no PNCP') && !str_contains($cs['corpo'], 'No PNCP a publicação'));
    $checa('PNCP sem dados: a página avisa em vez de quebrar', str_contains($req('/painel/pncp', null, $cookie)['corpo'], 'Ainda não há contratos do PNCP carregados'));
    $limparCache();
    // P3 (08/12/2026): contrato que só existe no SIGA (sem par no Diário), de empresa com sanção vigente na contratação, entra na fila de contratos; a ficha abre
    // (200, sem warning) com "Só no SIGA: sem extrato no Diário", e a lista traz a etiqueta "só no SIGA".
    $pdo->exec("INSERT INTO siga_contrato (codigo,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao,emergencial,regime) VALUES (98201,'SEI-76/001/2026','760012026','UNID SO SIGA','SO SIGA LTDA','so siga ltda','76000001000100','Ativo','2026-05-01',500000,'Pregão','N','Lei 14.133/2021')");
    $pdo->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES ('76000001000100','SO SIGA LTDA','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','P','2026-01-01','2026-01-01',NULL,'m','TESTE','Vigente')");
    $limparCache();
    // Preço de medicamento (contexto, fora do score; migração 059): a SO SIGA tem uma compra a 3x a mediana do BPS, uma a 2x o menor preço do Estado e uma igual à referência.
    $pdo->exec("DELETE FROM preco_medicamento WHERE raiz = '76000001'");
    foreach ([['2026000771', 3.0, 1000, 1.0, 5, null], ['2026000772', 2.0, 100, null, 0, 1.0], ['2026000773', 1.0, 50, 1.0, 5, null]] as [$ctr, $pago, $qt, $med, $nb, $estado]) {
        $pdo->prepare("INSERT INTO preco_medicamento (contratacao,codigo_siga,raiz,unidade,ano,id_item,medicamento,chave,qtde,vl_unit,bps_n,bps_mediana,bps_p25,bps_p75,estado_n,estado_min,estado_min_unidade,estado_min_contratacao,carregado_em) VALUES (?,98201,'76000001','UNID <SO SIGA>',2026,1,?,?,?,?,?,?,?,?,?,?,?,?,NOW())")
            ->execute([$ctr, 'FLUOXETINA 20 MG, comprimido', 'FLUOXETINA | 20 MG | COMPRIMIDO', $qt, $pago, $nb, $med, $med !== null ? 0.8 : null, $med !== null ? 1.3 : null, $estado !== null ? 1 : 0, $estado, $estado !== null ? 'SES' : null, $estado !== null ? '2026000999' : null]);
    }
    $chaveSiga = 'siga:760012026|76000001';
    $fs = $req('/painel/contrato?chave=' . rawurlencode($chaveSiga), null, $cookie);
    $ls = $req('/painel/contratos?q=SO+SIGA', null, $cookie);
    $htmls[] = $fs['corpo'];
    $pmC = $req('/painel/contrato?chave=' . rawurlencode($chaveSiga), null, $cookie);
    $pmE = $req('/painel/empresa/76000001', null, $cookie);
    $htmls[] = $pmC['corpo']; $htmls[] = $pmE['corpo'];
    $pdo->exec("DELETE FROM preco_medicamento WHERE raiz = '76000001'");
    $pmS = $req('/painel/contrato?chave=' . rawurlencode($chaveSiga), null, $cookie);
    // Narrativa investigativa (RF-NAR-1 a 3): a pergunta e as datas vêm antes da pontuação; o resumo; a decisão do analista por POST, sem gravar nada.
    $urlRes = '/painel/contrato?chave=' . rawurlencode($chaveSiga) . '&resumo=1';
    $nrRes = $req($urlRes, null, $cookie);
    $htmls[] = $fs['corpo']; $htmls[] = $nrRes['corpo'];
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $nrRes['corpo'], $mCs); $csrfRes = $mCs[1] ?? '';
    $nRev = static function () use ($pdo): int { return (int) $pdo->query('SELECT COUNT(*) FROM risco_revisao')->fetchColumn(); };
    $revAntes = $nRev();
    $decOk = $req($urlRes, ['csrf' => $csrfRes, 'acao' => 'decisao_resumo', 'decisao' => 'afastado', 'observacao' => "Certidão <b>juntada</b> SEGREDO-JUSTIFICATIVA"], $cookie);
    $decVazia = $req($urlRes, ['csrf' => $csrfRes, 'acao' => 'decisao_resumo', 'decisao' => 'afastado', 'observacao' => ''], $cookie);
    $decRuim = $req($urlRes, ['csrf' => $csrfRes, 'acao' => 'decisao_resumo', 'decisao' => 'inventada', 'observacao' => 'x'], $cookie);
    $decCsrf = $req($urlRes, ['csrf' => str_repeat('0', 64), 'acao' => 'decisao_resumo', 'decisao' => 'pendente', 'observacao' => 'x'], $cookie);
    $decSem = $req($urlRes, ['csrf' => $csrfRes, 'acao' => 'decisao_resumo', 'decisao' => 'pendente', 'observacao' => 'x']);
    array_push($htmls, $decOk['corpo'], $decVazia['corpo'], $decRuim['corpo']);
    $txtRes = static fn (string $c): string => preg_match('~<textarea readonly class="resumo__texto"[^>]*>(.*?)</textarea>~s', $c, $m) ? html_entity_decode($m[1]) : '';
    $logRes = implode("\n", $pdo->query('SELECT caminho FROM painel_acesso_log')->fetchAll(PDO::FETCH_COLUMN));
    $checa('RF-NAR-1/2: a ficha do contrato com sanção na assinatura abre pela pergunta e pelas datas, ANTES de "de 100 pontos", com "O que pode mudar a leitura", "O que pedir primeiro", as duas ações e o "Como verificar" aberto',
        $fs['status'] === 200 && ($pRes = strpos($fs['corpo'], 'A restrição alcançava a empresa na assinatura?')) !== false && $pRes < (int) strpos($fs['corpo'], ' de 100 pontos')
        && str_contains($fs['corpo'], 'Contrato · triagem em aberto') && str_contains($fs['corpo'], '<time datetime="2026-01-01">01/01/2026</time>') && str_contains($fs['corpo'], '<time datetime="2026-05-01">01/05/2026</time>')
        && str_contains($fs['corpo'], 'data usada pelo painel') && str_contains($fs['corpo'], 'não tem data final') && str_contains($fs['corpo'], 'O que o painel encontrou') && str_contains($fs['corpo'], 'O que pode mudar a leitura')
        && str_contains($fs['corpo'], 'O que pedir primeiro') && str_contains($fs['corpo'], '>Conferir documentos</a>') && str_contains($fs['corpo'], '>Registrar por que o sinal pode não se aplicar</a>')
        && str_contains($fs['corpo'], 'duvida=sancionada_na_assinatura#duvida-sancionada_na_assinatura">Registrar') && !str_contains($fs['corpo'], 'id="duvida-sancionada_na_assinatura" open') && str_contains($fs['corpo'], 'id="duvida-sancionada_na_assinatura"') && str_contains($fs['corpo'], 'Registrar dúvida não tira o fator da pontuação')
        && str_contains($fs['corpo'], '<details class="roteiro" open>') && str_contains($fs['corpo'], 'resumo=1">Resumo para outra pessoa (1 página)</a>') && !preg_match('/Warning|Notice|Deprecated|Fatal error/', $fs['corpo']));
    $fsDuv = $req('/painel/contrato?chave=' . rawurlencode($chaveSiga) . '&duvida=sancionada_na_assinatura', null, $cookie);
    $checa('RF-NAR-2: o link "Registrar por que o sinal pode não se aplicar" abre o formulário de dúvida do fator sem JS', $fsDuv['status'] === 200 && str_contains($fsDuv['corpo'], 'id="duvida-sancionada_na_assinatura" open>'));
    $checa('RF-NAR-3: o resumo (GET) traz o rótulo "Texto gerado pelo painel", a pergunta, as datas, a ressalva, o pedido, os limites, o aviso, o formulário com csrf e o texto copiável sem nome de pessoa',
        $nrRes['status'] === 200 && $csrfRes !== '' && str_contains($nrRes['corpo'], 'Texto gerado pelo painel') && str_contains($nrRes['corpo'], 'Resumo de triagem: ') && str_contains($nrRes['corpo'], 'A restrição alcançava a empresa na assinatura?')
        && str_contains($nrRes['corpo'], 'O que pode mudar a leitura') && str_contains($nrRes['corpo'], 'O que esta ficha não mostra') && str_contains($nrRes['corpo'], 'Indícios para verificação, não prova de irregularidade.')
        && str_contains($nrRes['corpo'], 'Pendente de documento') && str_contains($nrRes['corpo'], 'Incluir no resumo') && str_contains($nrRes['corpo'], 'Voltar à ficha completa') && !str_contains($nrRes['corpo'], 'Decisão do analista <span')
        && str_contains($txtRes($nrRes['corpo']), '01/01/2026') && str_contains($txtRes($nrRes['corpo']), 'Consultado pelo painel (Tribunal de Contas Fictício)') && !str_contains($txtRes($nrRes['corpo']), 'Maria Teste')
        && preg_match('/\sstyle\s*=|\sonclick\s*=|<script(?![^>]*\ssrc=)/i', $nrRes['corpo']) === 0 && $req('/painel/contrato?chave=' . rawurlencode($chaveSiga) . '&resumo=1')['status'] === 403);
    $checa('RF-NAR-3: POST válido devolve a decisão rotulada "observação humana, não gravada", escapada, também no texto copiável; nada é gravado (sem tabela, sem log, sem endereço)',
        $decOk['status'] === 200 && str_contains($decOk['corpo'], 'Decisão do analista <span class="apoio">(observação humana, não gravada)</span>') && str_contains($decOk['corpo'], 'Certidão &lt;b&gt;juntada&lt;/b&gt; SEGREDO-JUSTIFICATIVA')
        && !str_contains($decOk['corpo'], '<b>juntada</b>') && str_contains($txtRes($decOk['corpo']), 'DECISÃO DO ANALISTA') && str_contains($txtRes($decOk['corpo']), 'Sinal afastado com justificativa') && str_contains($txtRes($decOk['corpo']), 'SEGREDO-JUSTIFICATIVA')
        && $nRev() === $revAntes && !str_contains($logRes, 'SEGREDO') && !str_contains($logRes, 'afastado') && $decOk['local'] === '' && !str_contains($decOk['cab'], 'SEGREDO'));
    $checa('RF-NAR-3: POST inválido (afastado sem justificativa; decisão inventada) mostra o erro e o resumo sem decisão; CSRF errado e sem sessão são recusados',
        $decVazia['status'] === 200 && str_contains($decVazia['corpo'], 'Decisão não incluída') && !str_contains($decVazia['corpo'], '(observação humana, não gravada)</span>') && !str_contains($txtRes($decVazia['corpo']), 'DECISÃO DO ANALISTA')
        && str_contains($decRuim['corpo'], 'Decisão não incluída') && !str_contains($txtRes($decRuim['corpo']), 'DECISÃO DO ANALISTA') && $decCsrf['status'] === 403 && !str_contains($decCsrf['corpo'], 'Decisão do analista') && $decSem['status'] === 403);
    $checa('RF-NAR-8: pergunta C sem "caro", com a nota de preço em aberto e a remissão ao preço de medicamento na ficha do contrato; sem a seção, sem a remissão',
        str_contains($pmC['corpo'], 'Concentrou') === false && str_contains($pmC['corpo'], 'O contrato cresceu além do previsto?') && str_contains($pmC['corpo'], 'Há preço comparável para o mesmo item?') && str_contains($pmC['corpo'], 'o score não compara preço')
        && str_contains($pmC['corpo'], 'veja a seção Preço de medicamento (contexto, fora do score)') && !str_contains($pmC['corpo'], 'Está caro') && !str_contains($pmS['corpo'], 'veja a seção Preço de medicamento'));
    $pdo->exec("DELETE FROM siga_contrato WHERE codigo = 98201"); $pdo->exec("DELETE FROM siga_sancao WHERE cnpj = '76000001000100'"); $limparCache();
    $checa('P3: a ficha de um contrato só do SIGA (chave siga:) abre com 200, traz "Só no SIGA: sem extrato no Diário", o selo, o fator da sanção e não mostra aviso do PHP',
        $fs['status'] === 200 && str_contains($fs['corpo'], 'Só no SIGA: sem extrato no Diário') && str_contains($fs['corpo'], '<span class="selo">só no SIGA</span>')
        && str_contains($fs['corpo'], 'Empresa com sanção que impede contratar com o Estado na data da assinatura') && str_contains($fs['corpo'], 'SIGA 98201')
        && !preg_match('/Warning|Notice|Deprecated|Fatal error/', $fs['corpo']));
    $checa('P3: a lista de contratos traz o item só do SIGA com a etiqueta "só no SIGA"', $ls['status'] === 200 && str_contains($ls['corpo'], 'SIGA 98201') && str_contains($ls['corpo'], 'só no SIGA'));
    $checa('preço de medicamento (contrato): h2 próprio, tabela com legenda e th scope, 3 linhas, razão 3,00, "sem 5 compras no BPS" e nota "fora do score"; unidade escapada',
        $pmC['status'] === 200 && str_contains($pmC['corpo'], '<h2 id="k-preco-med">Preço de medicamento</h2>') && str_contains($pmC['corpo'], '<caption>') && str_contains($pmC['corpo'], '<th scope="col">Medicamento</th>')
        && substr_count($pmC['corpo'], '<th scope="row">FLUOXETINA 20 MG, comprimido</th>') === 3 && str_contains($pmC['corpo'], '3,00 vezes') && str_contains($pmC['corpo'], 'sem 5 compras no BPS')
        && str_contains($pmC['corpo'], 'R$ 3,00') && str_contains($pmC['corpo'], 'Contexto, fora do score') && str_contains($pmC['corpo'], 'UNID &lt;SO SIGA&gt;') && !str_contains($pmC['corpo'], 'UNID <SO SIGA>')
        && strpos($pmC['corpo'], 'id="k-fat"') < strpos($pmC['corpo'], 'id="k-dados"') && strpos($pmC['corpo'], 'id="k-dados"') < strpos($pmC['corpo'], 'id="k-preco-med"')
        && strpos($pmC['corpo'], 'id="k-preco-med"') < strpos($pmC['corpo'], 'id="k-his"')
        && !preg_match('/Warning|Notice|Deprecated|Fatal error/', $pmC['corpo']));
    $checa('callout contextual do preço: ficha real, orientação e âncora do roteiro', $pmC['status'] === 200
        && substr_count($pmC['corpo'], 'data-callout="preco"') === 1 && str_contains($pmC['corpo'], 'id="etapa-06"')
        && strpos($pmC['corpo'], 'data-callout="preco"') > strpos($pmC['corpo'], 'id="k-preco-med"'));
    $checa('preço de medicamento (empresa): resumo "2 de 3 compras ... 1,5 vez ou mais", só as que destoam, coluna Contratação SIGA e a de razão 1 fora',
        $pmE['status'] === 200 && str_contains($pmE['corpo'], '<h2 id="k-preco-med">Preço de medicamento') && str_contains($pmE['corpo'], '2 de 3 compras de medicamento com comparação ficaram 1,5 vez ou mais acima da referência')
        && str_contains($pmE['corpo'], '<th scope="col">Contratação SIGA</th>') && str_contains($pmE['corpo'], '2026000771') && str_contains($pmE['corpo'], '2026000772') && !str_contains($pmE['corpo'], '2026000773')
        && !preg_match('/Warning|Notice|Deprecated|Fatal error/', $pmE['corpo']));
    $checa('preço de medicamento: sem linhas a ficha do contrato não mostra a seção', $pmS['status'] === 200 && !str_contains($pmS['corpo'], 'k-preco-med') && !str_contains($pmS['corpo'], 'Preço de medicamento'));

    // UX do painel (26/11/2026): página "Como funciona", escala e corte junto ao número, etiquetas de filtro, paginação, impressão, link ao Diário.
    require_once $alvo . '/app/Empresas.php'; require_once $alvo . '/app/Views/painel/_pecas.php';
    $cf = $req('/painel/como-funciona', null, $cookie);
    $htmls[] = $cf['corpo'];
    $checa('como funciona: 200, com as duas tabelas de pesos geradas de PESOS e PESOS_CONTRATO (um <tr> por fator), glossário e cortes do nível', $cf['status'] === 200
        && substr_count($cf['corpo'], '<tr><th scope="row">') === count(Empresas::PESOS) + count(Empresas::PESOS_CONTRATO)
        && str_contains($cf['corpo'], e(Empresas::PESOS['sancao_vigente'][1])) && str_contains($cf['corpo'], e(Empresas::PESOS_CONTRATO['prazo_curto'][1]))
        && str_contains($cf['corpo'], '<th scope="col" class="num">Peso</th>') && str_contains($cf['corpo'], 'Nível de risco') && str_contains($cf['corpo'], 'a partir de 50 pontos')
        && str_contains($cf['corpo'], 'Ele não acusa ninguém') && str_contains($cf['corpo'], 'valor legal'));
    $checa('como funciona: sem style, <script> inline nem onclick; link no menu com aria-current', !preg_match('/\sstyle\s*=/i', $cf['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $cf['corpo'])
        && !preg_match('/\sonclick\s*=/i', $cf['corpo']) && preg_match('~<a href="/painel/como-funciona" aria-current="page">Como funciona~', $cf['corpo']) === 1
        && str_contains($g['corpo'], 'href="/painel/como-funciona"') && str_contains($g['corpo'], 'não medem culpa'));
    $checa('como funciona: seção das doações eleitorais com os indícios A, B e D, fora da pontuação, e o glossário remete a ela', str_contains($cf['corpo'], 'id="cf-doa"')
        && str_contains($cf['corpo'], 'não entram na pontuação') && str_contains($cf['corpo'], 'A · Doação a eleito') && str_contains($cf['corpo'], 'B · Doação em bloco')
        && str_contains($cf['corpo'], 'D · Parlamentar sócio') && str_contains($cf['corpo'], 'href="#cf-doa"'));
    $checa('como funciona: sem sessão dá 403',$req('/painel/como-funciona')['status'] === 403);
    // Manual (28/11/2026): o HTML gerado de docs/manual-painel.md, dentro do layout do painel.
    $mn = $req('/painel/manual', null, $cookie);
    $htmls[] = $mn['corpo'];
    $checa('manual: 200 com sessão, sumário, figura, menu com aria-current, link no Como funciona e nenhum style=""', $mn['status'] === 200
        && str_contains($mn['corpo'], '<nav class="manual__sumario"') && str_contains($mn['corpo'], '<article class="manual">')
        && preg_match('~<img loading="lazy" [^>]*src="/assets/manual/[^"]+\.png"~', $mn['corpo']) === 1
        && preg_match('~<a href="/painel/manual" aria-current="page">Manual~', $mn['corpo']) === 1
        && str_contains($cf['corpo'], 'href="/painel/manual"') && !preg_match('/\sstyle\s*=/i', $mn['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $mn['corpo']));
    $checa('manual: sem sessão dá 403', $req('/painel/manual')['status'] === 403);
    // Tomada de contas (30/11/2026): consulta ao acervo com classificação automática, cruzamento do SEI e nó no grafo da empresa.
    $tc = $req('/painel/tomada-de-contas', null, $cookie);
    $htmls[] = $tc['corpo'];
    $checa('tomada de contas: 200 com sessão, título, filtros de ano/órgão/tipo, aviso de classificação automática, menu e sem style/script', $tc['status'] === 200
        && str_contains($tc['corpo'], '<h1 class="titulo">Tomada de contas') && str_contains($tc['corpo'], 'name="ano"')
        && str_contains($tc['corpo'], 'name="orgao"') && str_contains($tc['corpo'], 'name="categoria"')
        && str_contains($tc['corpo'], 'Classificação automática, para navegar') && str_contains($tc['corpo'], 'tomada de contas especial')
        && preg_match('~<a href="/painel/tomada-de-contas" aria-current="page">Tomada de contas~', $tc['corpo']) === 1
        && !preg_match('/\sstyle\s*=/i', $tc['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $tc['corpo']));
    $checa('tomada de contas: sem sessão dá 403', $req('/painel/tomada-de-contas')['status'] === 403);
    $checa('tomada de contas: acervo vazio mostra o estado de nenhuma matéria', str_contains($tc['corpo'], 'Nenhuma matéria com estes filtros'));
    // Fictícia: tomada de contas que cita o CNPJ da ALFA (raiz 29962016) e o processo SEI; a ficha ganha o nó no grafo, e a página cruza o SEI.
    $pdo->exec("INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug,rotulo,tipo,numero,processo) VALUES ('tc-teste','2026-11-01',NULL,'SECRETARIA TESTE','secretaria-teste','INSTAURA TOMADA DE CONTAS ESPECIAL','Resolução','1/2026','SEI-260006/000121/2024')");
    $pdo->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute(['tc-teste', 'INSTAURA TOMADA DE CONTAS ESPECIAL para apurar dano ao erário, nos autos do processo SEI-260006/000121/2024, contra a empresa CNPJ 29.962.016/0001-67.']);
    $tc2 = $req('/painel/tomada-de-contas', null, $cookie);
    $htmls[] = $tc2['corpo'];
    $checa('tomada de contas: a matéria aparece com o selo da categoria, o link ao Diário e o processo SEI ligado à busca por processo', str_contains($tc2['corpo'], 'Tomada de contas especial')
        && str_contains($tc2['corpo'], 'href="/ato/tc-teste"') && str_contains($tc2['corpo'], 'SEI-260006/000121/2024')
        && str_contains($tc2['corpo'], '/painel/empresas?processo=SEI-260006') && str_contains($tc2['corpo'], 'cruzar com órgãos, empresas e contratos'));
    $empT = $req('/painel/empresa/29962016', null, $cookie);
    $htmls[] = $empT['corpo'];
    $checa('tomada de contas: a ficha da empresa citada por CNPJ ganha o nó no grafo, a lista em texto e a legenda', $empT['status'] === 200
        && str_contains($empT['corpo'], 'Tomadas de contas que citam a empresa') && preg_match('~class="g-no g-no--tomada"~', $empT['corpo']) === 1
        && str_contains($empT['corpo'], 'href="/ato/tc-teste"') && str_contains($empT['corpo'], 'lg--tomada'));
    $pdo->exec("DELETE FROM atos WHERE id = 'tc-teste'");
    $pdo->exec("DELETE FROM ato_corpo WHERE ato_id = 'tc-teste'");
    $checa('visão geral: números no formato pt-BR e explicação da base em cada cartão factual',
        preg_match_all('~<article class="painel numero">.*?</article>~s', $g['corpo'], $cards) === 3
        && count(array_filter($cards[0], static fn ($h) =>
            preg_match('~<strong>[\d.]+</strong>.*<p class="numero__base">[^<]+</p>~s', $h) === 1)) === 3
        && str_contains($g['corpo'], 'não medem culpa'));
    $checa('pn_corte: o corte de cada nível vem de Empresas::nivelRisco', pn_corte('alto') === 'a partir de 50, com dois tipos de sinal ou violação objetiva' && pn_corte('medio') === 'de 25 a 49' && pn_corte('baixo') === 'abaixo de 25'
        && Empresas::nivelRisco(50) === 'alto' && Empresas::nivelRisco(49) === 'medio' && Empresas::nivelRisco(25) === 'medio' && Empresas::nivelRisco(24) === 'baixo');
    $checa('listas: rótulo da busca certo (empresas: nome ou CNPJ; contratos: inclui nº, processo e objeto)', str_contains($le['corpo'], '>Empresa, CNPJ ou número do processo citado na denúncia</label>')
        && !str_contains($le['corpo'], 'número ou objeto') && str_contains($lc['corpo'], '>Empresa, CNPJ, nº do contrato, processo ou objeto</label>'));
    $fe = $req('/painel/empresas?nivel=alto&q=alfa', null, $cookie);
    $fc = $req('/painel/contratos?nivel=alto', null, $cookie);
    $htmls[] = $fe['corpo']; $htmls[] = $fc['corpo'];
    $checa('listas: ?nivel=alto mostra a etiqueta "Nível: Alto", o link "Remover filtro" sem aquele filtro, "Limpar todos" e o total', $fe['status'] === 200 && str_contains($fe['corpo'], 'Nível: Alto')
        && str_contains($fe['corpo'], 'Remover filtro Nível: Alto') && str_contains($fe['corpo'], 'Busca: &quot;alfa&quot;') && str_contains($fe['corpo'], 'href="/painel/empresas?q=alfa"><span aria-hidden')
        && str_contains($fe['corpo'], 'href="/painel/empresas?nivel=alto"><span aria-hidden') && str_contains($fe['corpo'], 'Limpar todos') && preg_match('~\d+ encontrados~', $fe['corpo']) === 1
        && str_contains($fc['corpo'], 'Remover filtro Nível: Alto') && str_contains($fc['corpo'], 'href="/painel/contratos"><span aria-hidden')
        && !str_contains($le['corpo'], 'class="etiquetas"') && !str_contains($le['corpo'], 'encontrados'));
    $checa('filas: "de 100 pontos" junto da nota, sem mudar o número visível', str_contains($le['corpo'], '<span class="oculto-visualmente"> de 100 pontos</span>') && str_contains($lc['corpo'], '<span class="oculto-visualmente"> de 100 pontos</span>'));
    $f1 = ['nivel' => 'alto', 'orgao' => '', 'fator' => '', 'q' => 'ab', 'pagina' => 3];
    $pg = pn_paginacao('/painel/empresas', $f1, 3, 9);
    $checa('paginação: Primeira, Anterior, Próxima, Última e "Ir para a página" (GET, número de 1 ao máximo, filtros em hidden, sem a página)', str_contains($pg, '>Primeira</a>') && str_contains($pg, '>Última</a>')
        && str_contains($pg, 'href="/painel/empresas?nivel=alto&amp;q=ab&amp;pagina=9"') && str_contains($pg, 'href="/painel/empresas?nivel=alto&amp;q=ab"') && str_contains($pg, 'Ir para a página')
        && str_contains($pg, 'type="number" name="pagina" min="1" max="9"') && str_contains($pg, '<input type="hidden" name="nivel" value="alto">') && str_contains($pg, '<input type="hidden" name="q" value="ab">')
        && substr_count($pg, 'type="hidden"') === 2 && pn_paginacao('/painel/empresas', $f1, 1, 1) === '' && !str_contains(pn_paginacao('/painel/empresas', $f1, 1, 9), '>Primeira<'));
    $checa('contrato: "N de 100 pontos" com o nível e o corte, botão data-imprimir oculto, data do cálculo só na impressão', preg_match('~<strong>\d+ de 100 pontos</strong> <span class="nivel nivel--(alto|medio|baixo)">~', $ct['corpo']) === 1
        && preg_match('~\((a partir de 50, com dois tipos de sinal ou violação objetiva|pontuação na faixa alta, sem dois tipos de sinal|de 25 a 49|abaixo de 25)\)~u', $ct['corpo']) === 1 && str_contains($ct['corpo'], '<button type="button" class="botao" data-imprimir hidden>Imprimir esta ficha</button>')
        && str_contains($ct['corpo'], 'class="so-impressao') && str_contains($ct['corpo'], 'Pontuação calculada em'));
    $checa('contrato: cada linha do histórico liga à publicação em /ato/ (Diário)', preg_match_all('~<li>[^<]+ <a class="apoio" href="/ato/[^"]+">Abrir a publicação no Diário</a></li>~', $ct['corpo']) >= 1);
    $mp = $req('/painel/mapa', null, $cookie);
    $posDica = strpos($mp['corpo'], 'Escolha um município</strong> no mapa'); $posQuadro = strpos($mp['corpo'], '<div class="mapa-quadro">');
    $checa('mapa: a dica "Escolha um município" vem destacada (aviso) antes do quadro do mapa, e não mais na coluna lateral', $mp['status'] === 200 && $posDica !== false && $posQuadro !== false && $posDica < $posQuadro
        && str_contains($mp['corpo'], 'class="aviso dica"') && substr_count($mp['corpo'], 'ver a lista dele') === 1);
    $js = $req('/assets/js/copiar.js');
    $checa('copiar.js liga [data-imprimir] a window.print()', $js['status'] === 200 && str_contains($js['corpo'], 'data-imprimir') && str_contains($js['corpo'], 'window.print()'));
    $css2 = $req('/assets/css/painel.css');
    $checa('painel.css: @media print (esconde nav, filtros, dúvida e botões), 15px mínimo e cursor pointer nos municípios', str_contains($css2['corpo'], '@media print') && preg_match('~@media print.*\.cab__nav.*details\.fp.*\.botao~s', $css2['corpo']) === 1
        && !preg_match('~\.(cab__aviso|nivel|chip|selo|fila__pos|botao-copiar|cab__marca)[^}]*font-size: \.875rem~', $css2['corpo']) && str_contains($css2['corpo'], '.mun-link .mun--dado { cursor: pointer; }'));

    // O cartão da empresa: a sócia e o CPF mascarado só com sessão.
    $emp = $req('/painel/empresa/29962016', null, $cookie);
    $htmls[] = $emp['corpo'];
    // Capacidade econômica (contexto, fora do score): ME com R$ 6 mi no SIGA num ano mostra a seção e o aviso; ente público (natureza 1xxx) não; ficha pública nunca.
    $pdo->exec("UPDATE empresa_receita SET capital_social = 50000, porte = '01' WHERE raiz IN ('29962016', '71111111')");
    $pdo->exec("INSERT INTO siga_contrato (codigo,processo,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao) VALUES (98001,'SEI-98/001/2025','F','f','29962016000167',6000000,'SES','2025-03-01'),(98002,'SEI-98/002/2025','F','f','71111111000111',6000000,'SES','2025-03-01')");
    $capEmp = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $capEnte = $req('/painel/empresa/71111111', null, $cookie);
    $capPub = $req('/empresas/29962016000167')['corpo'];
    $pdo->exec("DELETE FROM siga_contrato WHERE codigo IN (98001, 98002)");
    $pdo->exec("UPDATE empresa_receita SET capital_social = NULL, porte = NULL WHERE raiz IN ('29962016', '71111111')");
    $checa('capacidade: ficha do painel mostra capital, porte, SIGA e o aviso da ME; ente público 1xxx e ficha pública não têm a seção',
        str_contains($capEmp, 'Capacidade econômica') && str_contains($capEmp, 'R$ 50.000,00') && str_contains($capEmp, 'microempresa') && str_contains($capEmp, 'R$ 6.000.000,00 em 2025')
        && str_contains($capEmp, 'Declarada ME, com R$ 6.000.000,00') && str_contains($capEmp, 'Receita (edição 2026-10) e Portal de Compras (SIGA)') && str_contains($capEmp, '120,0 vez')
        && $capEnte['status'] === 200 && !str_contains($capEnte['corpo'], 'Capacidade econômica') && !str_contains($capPub, 'Capacidade econômica'));
    // Inexigibilidade em várias unidades (contexto, fora do score): 2 unidades mostram o título e o texto; a ficha pública nunca.
    $pdo->exec("INSERT INTO siga_contrato (codigo,processo,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao,tipo_aquisicao) VALUES (98011,'SEI-98/011/2025','F','f','29962016000167',1000,'UNID X','2025-03-01','Inexigibilidade'),(98012,'SEI-98/012/2025','F','f','29962016000167',500,'UNID Y','2025-04-01','Inexigibilidade')");
    $inxEmp = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $inxPub = $req('/empresas/29962016000167')['corpo'];
    $pdo->exec("DELETE FROM siga_contrato WHERE codigo IN (98011, 98012)");
    $checa('inexigibilidade: ficha do painel mostra o título com a contagem, as unidades e o texto da CGE; ficha pública não',
        str_contains($inxEmp, 'Contratada por inexigibilidade em 2 unidades') && str_contains($inxEmp, 'UNID X') && str_contains($inxEmp, 'Decreto 50.254') && !str_contains($inxPub, 'por inexigibilidade em'));
    // Inexigibilidade em série (RF-INX-2): contratos fictícios da ALFA (raiz 29962016) em 2 unidades, 5 mi cada, em 10 dias; ficha e página nova mostram, a pública nunca.
    $pdo->exec("INSERT INTO siga_contrato (codigo,processo,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao,tipo_aquisicao,objeto) VALUES (98021,'SEI-98/021/2025','ALFA SERIE','alfa serie','29962016000167',5000000,'UNID X','2025-03-01','Inexigibilidade','vagas em cursos'),(98022,'SEI-98/022/2025','ALFA SERIE','alfa serie','29962016000167',5000000,'UNID Y','2025-03-10','Inexigibilidade','vagas')");
    // Contrato fora do ramo principal (RF-INX-4): a ALFA vira 2062 com CNAE principal de construção e secundário de ensino (85), e os 10 mi em "vagas em cursos" ficam fora do ramo.
    $alfaAntes = $pdo->query("SELECT natureza, cnae FROM empresa_receita WHERE raiz = '29962016'")->fetch(PDO::FETCH_NUM);
    $pdo->exec("UPDATE empresa_receita SET natureza = '2062', cnae = '4120400' WHERE raiz = '29962016'");
    $pdo->exec("INSERT INTO empresa_cnae (raiz,cnae,principal,edicao) VALUES ('29962016','4120400',1,'2026-10'),('29962016','8599604',0,'2026-10')");
    $serEmp = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $serPub = $req('/empresas/29962016000167')['corpo'];
    $serPg = $req('/painel/inexigibilidade-em-serie?atualizar=1', null, $cookie);
    $serSem = $req('/painel/inexigibilidade-em-serie');
    $pdo->exec("DELETE FROM empresa_cnae WHERE raiz = '29962016'");
    $semFora = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $pdo->exec("UPDATE empresa_receita SET natureza = " . ($alfaAntes[0] === null ? 'NULL' : $pdo->quote($alfaAntes[0])) . ", cnae = " . ($alfaAntes[1] === null ? 'NULL' : $pdo->quote($alfaAntes[1])) . " WHERE raiz = '29962016'");
    $pdo->exec("DELETE FROM siga_contrato WHERE codigo IN (98021, 98022)");
    $htmls[] = $serPg['corpo'];
    $checa('inexigibilidade em série: ficha do painel mostra o alerta (2 unidades, R$ 10.000.000,00, fora do score); ficha pública não',
        str_contains($serEmp, 'Inexigibilidade em série:') && str_contains($serEmp, '2 unidades em até 180 dias (de 01/03/2025 a 10/03/2025), R$ 10.000.000,00') && str_contains($serEmp, 'fora do score') && !str_contains($serPub, 'Inexigibilidade em série'));
    $checa('fora do ramo: ficha do painel mostra o bloco (categoria, valor, CNAE principal e secundário) e o aviso; sem empresa_cnae e na ficha pública não',
        str_contains($serEmp, 'Contrato fora do ramo principal') && str_contains($serEmp, 'curso/capacitação') && str_contains($serEmp, 'R$ 10.000.000,00') && str_contains($serEmp, '4120400') && str_contains($serEmp, '8599604')
        && str_contains($serEmp, 'está só entre as atividades secundárias') && str_contains($serEmp, 'não pontua') && !str_contains($semFora, 'Contrato fora do ramo principal') && !str_contains($serPub, 'fora do ramo'));
    $checa('alertas de contratação: a página tem um h1, as duas seções com h2 e âncora, caption e th scope em cada tabela, o reforço do ramo e a empresa nas duas listas',
        substr_count($serPg['corpo'], '<h1') === 1 && str_contains($serPg['corpo'], '<h2 id="serie">') && str_contains($serPg['corpo'], '<h2 id="fora-do-ramo">') && substr_count($serPg['corpo'], '<caption>') === 3
        && str_contains($serPg['corpo'], 'ramo do contrato só em CNAE secundário') && substr_count($serPg['corpo'], 'href="/painel/empresa/29962016"') === 2 && str_contains($serPg['corpo'], '<th scope="col">CNAE secundário que cobre</th>'));
    // Preço por unidade (RF-PU-4): dois despachos fictícios da ALFA (2.115 e 9.265,32 por vaga) mostram a tabela e o aviso de salto na ficha do painel; nunca na pública.
    // Salto só de fornecedor privado (calibragem de 15/12/2026): a ALFA vira 2062 enquanto dura o bloco.
    $alfaPu = $pdo->query("SELECT natureza FROM empresa_receita WHERE raiz = '29962016'")->fetchColumn();
    $pdo->exec("UPDATE empresa_receita SET natureza = '2062' WHERE raiz = '29962016'");
    foreach ([['pu-http-1', '2025-12-11', 6000, 12690000.00], ['pu-http-2', '2026-02-26', 2158, 19994560.00]] as [$pid, $pdt, $pq, $pv]) {
        $pdo->exec("INSERT INTO atos (id,data_pub,entidade_sistema,orgao) VALUES ('$pid','$pdt','secti','SEGOV')");
        $pdo->exec("INSERT INTO licitacao_publicacao (ato_id,fase,trecho,quantidade,unidade,valor) VALUES ('$pid','inexigibilidade','x',$pq,'vaga',$pv)");
        $pdo->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj) VALUES ('$pid','licitacao',0,'favorecida','ALFA SERIE','alfa serie','29962016000167')");
    }
    $pdo->exec("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (98031,'2026009999','1','SEGOV','ALFA SERIE','alfa serie','29962016000167','Ativo','2026-01-10',300000,'Inexigibilidade')");
    $pdo->exec("INSERT INTO siga_item (contratacao,id_item,descricao,qtde,vl_unit) VALUES ('2026009999',73478,'VAGA EM CURSO Unidade: VAGA',100,3000)");
    $puEmp = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $puPub = $req('/empresas/29962016000167')['corpo'];
    $puPg = $req('/painel/inexigibilidade-em-serie?atualizar=1', null, $cookie)['corpo'];
    $pdo->exec("UPDATE empresa_receita SET natureza = " . ($alfaPu === false || $alfaPu === null ? 'NULL' : $pdo->quote((string) $alfaPu)) . " WHERE raiz = '29962016'");
    $pdo->exec("DELETE FROM atos WHERE id LIKE 'pu-http-%'");
    $pdo->exec("DELETE FROM siga_item WHERE contratacao = '2026009999'"); $pdo->exec('DELETE FROM siga_contrato WHERE codigo = 98031');
    $htmls[] = $puEmp; $htmls[] = $puPg;
    $checa('preço por unidade: a ficha do painel traz a tabela (caption, th scope, R$ 2.115,00 e R$ 9.265,32) e o aviso de salto, e a página de alertas lista o salto; a ficha pública não',
        str_contains($puEmp, 'Preço por unidade nos despachos') && str_contains($puEmp, '<th scope="col">Preço por unidade</th>') && str_contains($puEmp, 'R$ 2.115,00') && str_contains($puEmp, 'R$ 9.265,32')
        && str_contains($puEmp, 'Preço por vaga subiu de R$ 2.115,00 para R$ 9.265,32 (4,4 vezes) em 26/02/2026') && str_contains($puPg, 'Saltos de preço por unidade') && str_contains($puEmp, 'item do contrato (SIGA)') && str_contains($puEmp, '(item 73478: VAGA EM CURSO') && !str_contains($puPub, 'Preço por unidade'));
    $checa('alertas de contratação: a seção de preço por unidade tem h2 com âncora, o aviso de indício e as quatro listas (h3), sem tabela quando não há despacho',
        str_contains($serPg['corpo'], '<h2 id="preco-unidade">') && str_contains($serPg['corpo'], 'É indício, não acusação') && substr_count($serPg['corpo'], '<h3>') === 7 && str_contains($serPg['corpo'], 'href="#preco-unidade"'));
    $checa('inexigibilidade em série: página nova 200 com sessão, um h1, caption, th scope, link da ficha, menu ativo, sem style/script; sem sessão 403',
        $serPg['status'] === 200 && str_contains($serPg['corpo'], '<th scope="col">Valor na janela</th>')
        && str_contains($serPg['corpo'], 'href="/painel/empresa/29962016"') && str_contains($serPg['corpo'], 'R$ 10.000.000,00') && str_contains($serPg['corpo'], 'Indício para verificação, não prova')
        && preg_match('~<a href="/painel/inexigibilidade-em-serie" aria-current="page">Alertas de contratação~', $serPg['corpo']) === 1
        && !preg_match('/\sstyle\s*=/i', $serPg['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $serPg['corpo']) && $serSem['status'] === 403);
    // Método de leitura de casos (RF-MET-4, RF-MET-6): ficha com "Leitura do caso" no início da etapa 07, seção #casos nos alertas e página de relatórios.
    $pdo->exec("INSERT INTO caso_historico (raiz,grau,familias,padrao_desde,primeira,ultima,versao) VALUES ('29962016','padrao','preço,cadastro,modalidade','2026-02-27','2026-02-27','2999-01-01','x')");
    $limparCache();
    $lcFicha = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    // IA redatora e contraditora (RF-MET-7): a ficha mostra o resumo e as outras explicações só com status ok e assinatura igual à dos achados de hoje.
    foreach (['Interno', 'Contratacoes', 'Empresas', 'TomadasContas'] as $iaClasse) { require_once $alvo . '/app/' . $iaClasse . '.php'; }
    $iaEx = Leitura::exportarIA('29962016');
    $iaFrases = json_encode(['frases' => [['texto' => 'Resumo de prova da redatora.', 'achados' => ['A1']], ['texto' => 'Frase com id que não existe.', 'achados' => ['A99']]]], JSON_UNESCAPED_UNICODE);
    $iaExpl = json_encode(['explicacoes' => [['achado' => 'A1', 'explicacao' => 'Explicação de prova da contraditora.', 'documento' => 'Documento de prova']]], JSON_UNESCAPED_UNICODE);
    $iaIns = $pdo->prepare("INSERT INTO ia_leitura (raiz,papel,versao_regras,assinatura,modelo,versao_prompt,gerado,status,conteudo) VALUES ('29962016',?,'v',?,'claude-prova','x','2026-12-15 05:00:00',?,?)");
    $iaIns->execute(['redatora', $iaEx['assinatura'], 'ok', $iaFrases]);
    $iaIns->execute(['contraditora', $iaEx['assinatura'], 'ok', $iaExpl]);
    $limparCache();
    $iaFicha = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $pdo->exec("UPDATE ia_leitura SET assinatura = '" . str_repeat('0', 40) . "' WHERE raiz = '29962016'");
    $limparCache();
    $iaVelha = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $pdo->exec("UPDATE ia_leitura SET assinatura = '" . $iaEx['assinatura'] . "', status = 'travado' WHERE raiz = '29962016'");
    $limparCache();
    $iaTravada = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $pdo->exec("DELETE FROM ia_leitura WHERE raiz = '29962016'");
    // Leitura por órgão (RF-ORG-4): 12 unidades ZT01..ZT12 com datas relativas a hoje (a janela é de 24 meses móveis). ZT01 tem os quatro sinais extremos; ZT02 só concentração.
    $zn = 0;
    $zt = static function (string $unid, string $raiz, int $dias, float $valor, string $tipo, string $obj) use ($pdo, &$zn): void {
        $pdo->prepare("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao,objeto) VALUES (?,?,?,?,?,?,?,'Ativo',?,?,?,?)")
            ->execute([98000 + ++$zn, 'ZP' . $zn, '94' . str_pad((string)$zn, 6, '0', STR_PAD_LEFT), $unid . ' - Unidade de teste ' . $unid, 'FORNECEDOR ' . $raiz, 'fornecedor ' . $raiz, $raiz . '000100', date('Y-m-d', strtotime("-$dias days")), $valor, $tipo, $obj]);
    };
    foreach (array_merge(range(1, 5), range(11, 12), range(21, 25), range(31, 32)) as $zi) {
        $pdo->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social,porte,capital_social) VALUES (?,'2010-01-01','Ativa','RJ','2026-10','2062',?,'05',10000)")->execute(['78' . str_pad((string)$zi, 6, '0', STR_PAD_LEFT), 'FORNECEDOR DE ORGAO ' . $zi]);
    }
    $zc = 'Curso de capacitação de servidores';
    $zt('ZT01', '78000001', 100, 4000000, 'Dispensa - Especial', $zc); foreach ([100, 90, 80] as $zd) { $zt('ZT01', '78000002', $zd, 1000000, 'Inexigibilidade', $zc); }
    $zt('ZT01', '78000003', 95, 2000000, 'Dispensa - Especial', $zc); $zt('ZT01', '78000004', 94, 1500000, 'Inexigibilidade', 'Serviço técnico'); $zt('ZT01', '78000005', 93, 500000, 'Pregão', 'Serviço técnico');
    $zt('ZT02', '78000011', 70, 6000000, 'Pregão', 'Material de consumo'); $zt('ZT02', '78000012', 70, 5000000, 'Pregão', 'Material de consumo');
    for ($zu = 3; $zu <= 12; $zu++) { foreach ($zu === 4 ? [31, 32, 21, 22, 23] : range(21, 25) as $zk) { $zt(sprintf('ZT%02d', $zu), '78' . str_pad((string)$zk, 6, '0', STR_PAD_LEFT), 60, 2200000, $zu === 3 && $zk === 21 ? 'Dispensa - Especial' : 'Pregão', 'Material de consumo'); } }
    $pdo->exec("INSERT INTO caso_historico (raiz,grau,familias,padrao_desde,primeira,ultima,versao) VALUES ('78000001','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2999-01-01','x'),('78000003','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2999-01-01','x'),"
        . "('78000031','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2999-01-01','x'),('78000032','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2999-01-01','x')");
    $pdo->exec("INSERT INTO caso_historico (raiz,grau,familias,padrao_desde,padrao_ate,primeira,ultima,versao) VALUES ('78000098','padrao','preço,cadastro,rede','2014-03-01','2016-03-01','2014-03-01','2999-01-01','x')");   // padrão encerrado
    $limparCache();
    $ogDia = Leitura::orgaoDiario(date('Y-m-d'));
    $ogPg = $req('/painel/orgao/zt01', null, $cookie);
    $pdo->exec("UPDATE orgao_historico SET padrao_desde = '2026-02-27' WHERE sigla = 'ZT02'");   // já foi padrão, hoje é pista
    $ogPg2 = $req('/painel/orgao/zt02', null, $cookie);
    $pdo->exec("UPDATE orgao_historico SET padrao_desde = NULL WHERE sigla = 'ZT02'");
    $ogNada = $req('/painel/orgao/zt99', null, $cookie);
    $ogSem = $req('/painel/orgao/zt01');
    $lcAlertas = $req('/painel/inexigibilidade-em-serie', null, $cookie);
    $dirRel = Leitura::pastaRelatorios();
    Leitura::gravarRelatorio($dirRel, 'semanal-2026-W09', ['tipo' => 'semanal', 'periodo' => '2026-W09', 'de' => '2026-02-23', 'ate' => '2026-03-01', 'gerado_em' => '2026-03-02', 'versao' => 'abc']
        + Leitura::montarSemanal([['raiz' => '29962016', 'achado' => 'preco_salto', 'familia' => 'preço', 'grau' => 'pista', 'primeira' => '2026-02-27', 'ultima' => '2026-03-01'],
            ['raiz' => '29962016', 'achado' => 'fora_do_ramo', 'familia' => 'cadastro', 'grau' => 'pista', 'primeira' => '2026-02-25', 'ultima' => '2026-03-01'],
            ['raiz' => '29962016', 'achado' => 'serie_inexigibilidade', 'familia' => 'modalidade', 'grau' => 'pista', 'primeira' => '2026-02-24', 'ultima' => '2026-03-01']], '2026-02-23', '2026-03-01', ['29962016' => 'ALFA SERIE'])
        + ['orgaos' => Leitura::montarSemanalOrgaos([['sigla' => 'ZT01', 'nome' => 'Unidade de teste ZT01', 'grau' => 'padrao', 'familias' => 'concentração,modalidade,fornecedores', 'padrao_desde' => '2026-02-27', 'familias_desde' => [], 'cortes' => ['fim' => '2026-03-01', 'universo' => 12, 'em_padrao' => 1, 'cortes' => ['concentracao' => 0.95, 'direta' => 0.5, 'serie' => 0.0, 'fornecedores' => 0.4]]]], '2026-02-23', '2026-03-01')]
        + ['ia' => ['disponivel' => true, 'desde' => '2026-02-23', 'gerados_desde' => 2, 'tokens_in' => 1500, 'tokens_out' => 300, 'publicados_desde' => 1, 'contagem' => [['papel' => 'redatora', 'status' => 'ok', 'n' => 1]],
            'amostra_para_revisao' => [['raiz' => '29962016', 'nome' => 'ALFA SERIE', 'gerado' => '2026-03-01 05:00:00', 'modelo' => 'm', 'achados_conferiveis' => true, 'frases' => [['texto' => 'Frase da amostra.', 'achados' => ['A1'], 'citados' => ['A1: Titulo. Fato.']]]]]]]);
    Leitura::gravarRelatorio($dirRel, 'mensal-2026-02', ['tipo' => 'mensal', 'periodo' => '2026-02', 'de' => '2026-02-01', 'ate' => '2026-02-28', 'gerado_em' => '2026-03-01', 'versao' => 'abc']
        + Leitura::montarMensal([['raiz' => '29962016', 'caso' => 'ALFA', 'data' => '2026-08-31', 'fonte' => 'teste', 'conferida' => true]], ['29962016' => '2026-02-27'], [], [], ['preco_salto' => [1, 100, 1.0]], null)
        + ['orgaos' => Leitura::montarMensalOrgaos(['ZT01' => '2026-02-27'], ['por_sigla' => ['ZT01' => ['2026-04-10']], 'sem_vinculo' => 2])]);
    $lrLista = $req('/painel/relatorios', null, $cookie);
    $lrSem = $req('/painel/relatorios?r=semanal-2026-W09', null, $cookie);
    $lrMen = $req('/painel/relatorios?r=mensal-2026-02', null, $cookie);
    $lrJson = $req('/painel/relatorios?r=mensal-2026-02&json=1', null, $cookie);
    $lrRuim = $req('/painel/relatorios?r=..%2Fconfig', null, $cookie);
    $lrSemSessao = $req('/painel/relatorios');
    // Leitura por evento (RF-EVT) e dossiês (RF-EVT-6): fixture com o Rio Innovation Week em 2025 (duas unidades, mesma montadora, inexigibilidade), um contrato cancelado,
    // um ente público, um objeto com "triwall" (o apelido "riw" não casa) e uma unidade do universo do órgão (ZT01) com um contrato pequeno no evento.
    foreach ([[41, '2062'], [42, '2062'], [43, '1031']] as [$zi, $nat]) {
        $pdo->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social,porte,capital_social) VALUES (?,'2010-01-01','Ativa','RJ','2026-10','$nat',?,'05',10000)")->execute(['78' . str_pad((string) $zi, 6, '0', STR_PAD_LEFT), 'FORNECEDOR DE EVENTO ' . $zi]);
    }
    $zeN = 0;
    $ze = static function (string $unid, string $raiz, string $data, float $valor, string $tipo, string $obj, string $status = 'Ativo') use ($pdo, &$zeN): void {
        $pdo->prepare("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao,objeto) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([99000 + ++$zeN, 'ZE' . $zeN, '95' . str_pad((string) $zeN, 6, '0', STR_PAD_LEFT), $unid . ' - Unidade de evento ' . $unid, 'FORNECEDOR ' . $raiz, 'fornecedor ' . $raiz, $raiz . '000100', $status, $data, $valor, $tipo, $obj]);
    };
    $ze('ZE01', '78000041', '2025-05-10', 200000, 'Inexigibilidade', 'Locação de estande de 100 m² no Rio Innovation Week 2025');
    $ze('ZE02', '78000041', '2025-05-11', 220000, 'Inexigibilidade', 'Locação de estande de 100 m² na RIW');
    $ze('ZE03', '78000042', '2024-05-12', 80000, 'Pregão', 'Estande de 80 m² no Rio Innovation Week 2024');
    $ze('ZE04', '78000041', '2025-06-01', 999000, 'Inexigibilidade', 'Estande no Rio Innovation Week cancelado', 'Cancelado');
    $ze('ZE05', '78000043', '2025-05-12', 150000, 'Inexigibilidade', 'Estande no Rio Innovation Week (ente público)');
    $ze('ZE06', '78000042', '2025-05-13', 30000, 'Pregão', 'Aquisição de caixas triwall para almoxarifado');
    $ze('ZT01', '78000005', '2025-05-14', 1000, 'Pregão', 'Cota de patrocínio do Rio Innovation Week');
    if (!is_dir($alvo . '/dossies')) { mkdir($alvo . '/dossies', 0777, true); }
    file_put_contents($alvo . '/dossies/teste-um.md', "# Dossiê de prova (fixture)\n\nDados de produção coletados em 10/12/2026.\n\nTexto com raiz 78000041 e [evento](/painel/evento/rio-innovation-week).\n");
    $limparCache();
    $evPg = $req('/painel/evento/rio-innovation-week', null, $cookie);
    $evSem = $req('/painel/evento/rio-innovation-week');
    $evNada = $req('/painel/evento/nao-existe', null, $cookie);
    $evRuim = $req('/painel/evento/Maiuscula_Invalida', null, $cookie);
    $evAl = $req('/painel/inexigibilidade-em-serie', null, $cookie);
    $evEmp = $req('/painel/empresa/78000041', null, $cookie);
    $evOrg = $req('/painel/orgao/zt01', null, $cookie);
    $evBase = Eventos::base()['eventos']['rio-innovation-week'];
    Leitura::gravarRelatorio($dirRel, 'semanal-2025-W19', ['tipo' => 'semanal', 'periodo' => '2025-W19', 'de' => '2025-05-05', 'ate' => '2025-05-11', 'gerado_em' => '2025-05-12', 'versao' => 'abc']
        + Leitura::montarSemanal([], '2025-05-05', '2025-05-11') + ['orgaos' => Leitura::montarSemanalOrgaos([], '2025-05-05', '2025-05-11'),
        'eventos' => Eventos::montarSemanal(Eventos::base(), [['termo' => 'festival aurora', 'unidades' => ['U1', 'U2'], 'fornecedores' => 1, 'valor' => 500000.0, 'contratos' => 2, 'total_siga' => 7, 'exemplos' => ['Patrocínio do Festival Aurora']]], '2025-05-05', '2025-05-11')]);
    $evRel = $req('/painel/relatorios?r=semanal-2025-W19', null, $cookie);
    $dsLista = $req('/painel/dossies', null, $cookie);
    $dsUm = $req('/painel/dossies/teste-um', null, $cookie);
    $dsRuim = $req('/painel/dossies/Teste_Invalido', null, $cookie);
    $dsNada = $req('/painel/dossies/nao-existe', null, $cookie);
    $dsSem = $req('/painel/dossies');
    $gravaCfg0 = static function (array $extra) use ($cfg, $alvo): void { file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export($extra + $cfg, true) . ';'); };
    $gravaCfg0(['dossies_dir' => $alvo . '/nao-existe']);
    $dsVazio = $req('/painel/dossies', null, $cookie);
    $gravaCfg0([]);
    $htmls[] = $evPg['corpo']; $htmls[] = $evAl['corpo']; $htmls[] = $evRel['corpo']; $htmls[] = $dsLista['corpo']; $htmls[] = $dsUm['corpo']; $htmls[] = $dsVazio['corpo'];
    $checa('evento: /painel/evento/rio-innovation-week abre com um h1, o catálogo pequeno dito (tudo anotação), as duas edições com tabela (caption, th scope), o preço unitário por m² e os achados nas quatro partes',
        $evPg['status'] === 200 && substr_count($evPg['corpo'], '<h1') === 1 && str_contains($evPg['corpo'], '<h1 class="titulo">Rio Innovation Week</h1>') && str_contains($evPg['corpo'], 'Tudo aqui é anotação')
        && str_contains($evPg['corpo'], '<h2 id="ev-2025">Edição de 2025') && str_contains($evPg['corpo'], '<h2 id="ev-2024">Edição de 2024') && str_contains($evPg['corpo'], '<caption>Contratos do evento na edição de 2025 (SIGA)</caption>')
        && str_contains($evPg['corpo'], '>Preço unitário</th>') && str_contains($evPg['corpo'], 'R$ 2.000,00 por m²') && str_contains($evPg['corpo'], '<strong>Fato.</strong>') && str_contains($evPg['corpo'], '<strong>Raridade.</strong> Ainda não medida')
        && str_contains($evPg['corpo'], '<strong>Explicação legítima provável.</strong>') && str_contains($evPg['corpo'], 'Carta de exclusividade') && str_contains($evPg['corpo'], 'Documentos a pedir'));
    $checa('evento: cancelado fora, ente público mostrado e fora dos sinais, "riw" não casa "triwall", link para a ficha do fornecedor e minuta de LAI por unidade em textarea somente leitura com label',
        !str_contains($evPg['corpo'], '999.000,00') && str_contains($evPg['corpo'], 'não (ente público, estatal ou fora do universo)') && str_contains($evPg['corpo'], '150.000,00') && !str_contains($evPg['corpo'], 'triwall') && !str_contains($evPg['corpo'], '30.000,00')
        && str_contains($evPg['corpo'], 'href="/painel/empresa/78000041"') && str_contains($evPg['corpo'], 'href="/painel/orgao/ze01"')
        && preg_match('~<label for="ev-minuta-\d+">Texto da minuta de LAI: ZE01</label>\s*<textarea id="ev-minuta-\d+"[^>]*readonly>~', $evPg['corpo']) === 1 && str_contains($evPg['corpo'], 'Lei 12.527/2011')
        && !preg_match('/\sstyle\s*=/i', $evPg['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $evPg['corpo']));
    $checa('evento: base calculada (2 edições, ZT01 só no evento do órgão), sem sessão 403, id fora do catálogo ou inválido 404',
        $evBase['ultima'] === 2025 && count($evBase['edicoes']) === 2 && $evBase['edicoes'][2025]['unidades'] === 4 && $evBase['edicoes'][2025]['unidades_sinais'] === 3 && !$evBase['vigente'] && $evSem['status'] === 403 && $evNada['status'] === 404 && $evRuim['status'] === 404);
    $checa('evento: a página de alertas traz a seção Eventos (vigentes e encerrados vazios, com o porquê; o catálogo listado com link) e a navegação',
        $evAl['status'] === 200 && str_contains($evAl['corpo'], '<h2 id="eventos">') && str_contains($evAl['corpo'], 'href="#eventos"') && str_contains($evAl['corpo'], '<h3>Padrão vigente (0)</h3>') && str_contains($evAl['corpo'], '<h3>Padrão encerrado (0)</h3>')
        && str_contains($evAl['corpo'], 'Nenhum evento pode estar em padrão ainda') && str_contains($evAl['corpo'], 'href="/painel/evento/rio-innovation-week"') && str_contains($evAl['corpo'], '<caption>Eventos do catálogo sem padrão</caption>'));
    $checa('evento: a ficha da empresa e a página do órgão trazem "Contratos em eventos do catálogo" com link para o evento; empresa sem contrato em evento não traz',
        str_contains($evEmp['corpo'], 'Contratos em eventos do catálogo') && str_contains($evEmp['corpo'], 'href="/painel/evento/rio-innovation-week"') && str_contains($evOrg['corpo'], 'Contratos em eventos do catálogo') && str_contains($evOrg['corpo'], 'href="/painel/evento/rio-innovation-week"')
        && !str_contains($req('/painel/empresa/78000011', null, $cookie)['corpo'], 'Contratos em eventos do catálogo'));
    $checa('evento: o relatório semanal traz o bloco Eventos (edições novas, candidatos com termo e exemplo, a nota do catálogo pequeno)',
        $evRel['status'] === 200 && str_contains($evRel['corpo'], '<h3>Eventos</h3>') && str_contains($evRel['corpo'], 'Edições novas de eventos do catálogo (1)') && str_contains($evRel['corpo'], 'href="/painel/evento/rio-innovation-week"')
        && str_contains($evRel['corpo'], 'Candidatos a evento (1)') && str_contains($evRel['corpo'], 'festival aurora') && str_contains($evRel['corpo'], 'Patrocínio do Festival Aurora') && str_contains($evRel['corpo'], 'o corte dos 10% mais altos só vale com 30 ou mais'));
    $checa('dossiês: a lista mostra o dossiê com título, data e o aviso de texto escrito com IA e não revisado; o dossiê abre com um h1, o aviso, a data e a raiz virando link; sem sessão 403',
        $dsLista['status'] === 200 && str_contains($dsLista['corpo'], 'ainda não revisado por pessoa') && !str_contains($dsLista['corpo'], 'Texto revisado por pessoa') && str_contains($dsLista['corpo'], 'href="/painel/dossies/teste-um"') && str_contains($dsLista['corpo'], '10/12/2026') && str_contains($dsLista['corpo'], '<th scope="col">Revisão</th>') && str_contains($dsLista['corpo'], '<span class="selo">não revisado</span>')
        && $dsUm['status'] === 200 && substr_count($dsUm['corpo'], '<h1') === 1 && str_contains($dsUm['corpo'], 'Dossiê de prova (fixture)') && str_contains($dsUm['corpo'], 'Texto escrito com IA a partir dos dados do Lupa, ainda não revisado por pessoa')
        && str_contains($dsUm['corpo'], 'raiz <a href="/painel/empresa/78000041">78000041</a>') && str_contains($dsUm['corpo'], 'href="/painel/evento/rio-innovation-week"') && $dsSem['status'] === 403);
    $checa('dossiês: slug inválido ou sem arquivo dá 404; diretório ausente não quebra e diz que não há dossiê',
        $dsRuim['status'] === 404 && $dsNada['status'] === 404 && $dsVazio['status'] === 200 && str_contains($dsVazio['corpo'], 'Nenhum dossiê neste servidor'));
    $pdo->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '78%' AND unidade LIKE 'ZE%'"); $pdo->exec("DELETE FROM siga_contrato WHERE codigo = 99007"); $pdo->exec("DELETE FROM empresa_receita WHERE raiz LIKE '78%' AND razao_social LIKE 'FORNECEDOR DE EVENTO%'");
    array_map('unlink', glob($alvo . '/dossies/*') ?: []);
    $pdo->exec("DELETE FROM caso_historico WHERE raiz = '29962016'");
    $pdo->exec("DELETE FROM caso_historico WHERE raiz LIKE '7800%'"); $pdo->exec("DELETE FROM orgao_historico"); $pdo->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '78%' AND unidade LIKE 'ZT%'"); $pdo->exec("DELETE FROM empresa_receita WHERE raiz LIKE '78%' AND razao_social LIKE 'FORNECEDOR DE ORGAO%'");
    $limparCache();
    array_map('unlink', glob($dirRel . '/*.json') ?: []);
    $htmls[] = $lcFicha; $htmls[] = $lcAlertas['corpo']; $htmls[] = $lrLista['corpo']; $htmls[] = $lrSem['corpo']; $htmls[] = $lrMen['corpo'];
    $checa('leitura do caso: a ficha traz a seção no início da etapa 07 (antes das minutas), o aviso fixo e o grau da empresa',
        strpos($lcFicha, 'id="ficha-etapa-07"') !== false && strpos($lcFicha, 'Leitura do caso') > strpos($lcFicha, 'id="ficha-etapa-07"')
        && str_contains($lcFicha, 'Indício para verificação, não acusação. O sistema afirma o fato e o quanto ele é raro; não afirma irregularidade.') && str_contains($lcFicha, '<strong>Grau do caso:</strong>'));
    $lcCaso = Leitura::caso('29962016');
    preg_match('~<dt>Indícios</dt><dd>(.*?)</dd>~s', $lcFicha, $lcInd);
    $checa('leitura do caso (' . $lcCaso['grau'] . '): a linha Indícios da triagem não diz só "nenhum fator": traz a leitura e o link para a etapa 07',
        in_array($lcCaso['grau'], ['padrao', 'pista'], true) && str_contains($lcInd[1] ?? '', 'leitura do caso: ' . ($lcCaso['grau'] === 'padrao' ? 'padrão' : 'pista'))
        && str_contains($lcInd[1] ?? '', '<a href="#c-leitura">') && str_contains($lcInd[1] ?? '', 'ver etapa 07') && str_contains($lcFicha, 'id="c-leitura"'));
    $checa('IA: a ficha tem achados para a IA (' . count($iaEx['achados']) . ') e sem ia_leitura não mostra resumo nem explicações geradas',
        count($iaEx['achados']) > 0 && !str_contains($lcFicha, 'gerado por IA') && !str_contains($lcFicha, 'Outras explicações possíveis'));
    $checa('IA: com ia_leitura ok e assinatura igual, mostra o resumo (gerado por IA, conferido automaticamente; modelo e data) com os ids ligados ao achado e as outras explicações (não verificadas)',
        str_contains($iaFicha, '<h3>Resumo <span class="apoio">(gerado por IA, conferido automaticamente; modelo claude-prova, 15/12/2026)</span></h3>') && str_contains($iaFicha, 'Resumo de prova da redatora.')
        && str_contains($iaFicha, '<a href="#c-leitura-' . $iaEx['refs']['A1'] . '">A1</a>') && str_contains($iaFicha, 'id="c-leitura-' . $iaEx['refs']['A1'] . '"') && str_contains($iaFicha, 'A99')
        && !str_contains($iaFicha, 'href="#c-leitura-A99"') && str_contains($iaFicha, '<h3>Outras explicações possíveis <span class="apoio">(geradas por IA, não verificadas;')
        && str_contains($iaFicha, 'Explicação de prova da contraditora.') && str_contains($iaFicha, 'Documento de prova'));
    $checa('IA: com a assinatura desatualizada ou o resumo travado, a ficha não mostra o texto gerado',
        !str_contains($iaVelha, 'Resumo de prova da redatora.') && !str_contains($iaVelha, 'Explicação de prova') && !str_contains($iaVelha, 'gerado por IA')
        && !str_contains($iaTravada, 'Resumo de prova da redatora.') && !str_contains($iaTravada, 'Explicação de prova'));
    $checa('IA: o envio ao modelo tem ids A1.., a assinatura é o sha1 dos achados e o id real do achado não vai', 
        $iaEx['assinatura'] === sha1(json_encode($iaEx['achados'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) && $iaEx['achados'][0]['id'] === 'A1' && !isset($iaEx['achados'][0]['achado']));
    $checa('leitura do caso: alertas de contratação ganham a seção #casos no topo, com a tabela (caption, th scope), o link da ficha e a data do padrão',
        $lcAlertas['status'] === 200 && strpos($lcAlertas['corpo'], '<h2 id="casos">') < strpos($lcAlertas['corpo'], '<h2 id="serie">') && str_contains($lcAlertas['corpo'], '<caption>Casos com padrão')
        && str_contains($lcAlertas['corpo'], 'href="/painel/empresa/29962016"') && str_contains($lcAlertas['corpo'], '27/02/2026') && str_contains($lcAlertas['corpo'], 'preço, cadastro, modalidade'));
    $htmls[] = $ogPg['corpo']; $htmls[] = $ogPg2['corpo'];
    $checa('padrão vigente x encerrado: alertas separam "Padrão vigente" e "Padrão encerrado" (colunas "Padrão de" e "até"), a navegação traz os dois números e o encerrado fica só na segunda tabela',
        preg_match('~<h2 id="casos">Padrão vigente <span class="apoio">\((\d+)\)~', $lcAlertas['corpo'], $pv) === 1 && preg_match('~<h2 id="encerrados">Padrão encerrado <span class="apoio">\((\d+)\)~', $lcAlertas['corpo'], $pe) === 1 && (int) $pe[1] === 1 && (int) $pv[1] >= 1
        && str_contains($lcAlertas['corpo'], '>Padrão vigente (' . $pv[1] . ')</a>') && str_contains($lcAlertas['corpo'], '>Padrão encerrado (1)</a>')
        && str_contains($lcAlertas['corpo'], '<th scope="col">Padrão de</th><th scope="col">até</th>') && str_contains($lcAlertas['corpo'], '01/03/2016')
        && strpos($lcAlertas['corpo'], 'href="/painel/empresa/78000098"') > strpos($lcAlertas['corpo'], '<h2 id="encerrados">') && strpos($lcAlertas['corpo'], 'href="/painel/empresa/29962016"') < strpos($lcAlertas['corpo'], '<h2 id="encerrados">')
        && str_contains($lcAlertas['corpo'], 'padrão encerrado é o que convergiu no passado'));
    $checa('padrão vigente x encerrado: a ficha diz "Padrão vigente desde X" ou "Padrão encerrado: de X a Y (hoje N famílias valem)" e a página do órgão que já foi padrão diz "Foi padrão desde X; hoje não é"',
        !str_contains($lcFicha, 'Virou padrão em') && ($lcCaso['padrao_desde'] === null || str_contains($lcFicha, $lcCaso['padrao_ate'] === null ? 'Padrão vigente desde' : 'Padrão encerrado:'))
        && str_contains($ogPg2['corpo'], 'Foi padrão desde</strong> 27/02/2026; hoje não é') && !str_contains($ogPg['corpo'], 'Foi padrão desde'));
    $checa('leitura do órgão: /painel/orgao/zt01 (sigla da unidade do SIGA) abre a seção com o grau padrão, as quatro famílias, a raridade em unidades, o roteiro e os documentos a pedir; sem sessão 403; unidade fora do universo 404',
        $ogPg['status'] === 200 && substr_count($ogPg['corpo'], '<h1') === 1 && str_contains($ogPg['corpo'], 'Leitura do órgão') && str_contains($ogPg['corpo'], '<strong>Grau do órgão:</strong> padrão')
        && str_contains($ogPg['corpo'], 'Famílias com pista:') && str_contains($ogPg['corpo'], 'unidades (') && str_contains($ogPg['corpo'], '<strong>Explicação legítima provável.</strong>')
        && str_contains($ogPg['corpo'], 'Plano anual de contratações') && str_contains($ogPg['corpo'], 'Documentos a pedir') && str_contains($ogPg['corpo'], 'ZT01 - Unidade de teste ZT01') && $ogSem['status'] === 403 && $ogNada['status'] === 404);
    $checa('leitura do órgão: os fornecedores da unidade em padrão têm link para a ficha, a minuta de LAI vem em textarea somente leitura com label, e a unidade comum mostra só a pista de concentração (grau pista)',
        str_contains($ogPg['corpo'], 'href="/painel/empresa/78000001"') && str_contains($ogPg['corpo'], 'href="/painel/empresa/78000003"') && preg_match('~<label for="c-orgao-minuta">Texto da minuta de LAI: ZT01</label>\s*<textarea id="c-orgao-minuta"[^>]*readonly>~', $ogPg['corpo']) === 1
        && str_contains($ogPg['corpo'], 'Lei 12.527/2011') && str_contains($ogPg2['corpo'], '<strong>Grau do órgão:</strong> pista') && !str_contains($ogPg2['corpo'], 'Virou padrão em')
        && !preg_match('/\sstyle\s*=/i', $ogPg['corpo']) && !preg_match('~<script(?![^>]*\ssrc=)~i', $ogPg['corpo']));
    $checa('leitura do órgão: a página de alertas traz "Órgãos com padrão" com a tabela (caption, th scope), o link da unidade e a data do padrão; o semanal e o mensal trazem as tabelas de órgãos',
        str_contains($lcAlertas['corpo'], '<h2 id="orgaos">') && str_contains($lcAlertas['corpo'], '<caption>Órgãos com padrão') && str_contains($lcAlertas['corpo'], 'href="/painel/orgao/zt01"') && str_contains($lcAlertas['corpo'], 'ZT01 - Unidade de teste ZT01')
        && !str_contains($lcAlertas['corpo'], 'href="/painel/orgao/zt02"') && str_contains($lcAlertas['corpo'], 'href="#orgaos"') && ($ogDia['padroes'] ?? 0) === 1
        && str_contains($lrSem['corpo'], 'Órgãos que viraram padrão na semana (1)') && str_contains($lrSem['corpo'], 'Padrões que se encerraram na semana (0)') && str_contains($lrSem['corpo'], 'href="/painel/orgao/zt01"') && str_contains($lrSem['corpo'], 'universo')
        && str_contains($lrMen['corpo'], 'Órgãos: apurações contra a data do padrão') && str_contains($lrMen['corpo'], '<td>42</td>') && str_contains($lrMen['corpo'], 'Limitação.'));
    $checa('relatórios: lista os dois períodos com link de leitura e JSON; um h1, caption e th scope; menu ativo; sem sessão 403',
        $lrLista['status'] === 200 && substr_count($lrLista['corpo'], '<h1') === 1 && str_contains($lrLista['corpo'], 'r=semanal-2026-W09') && str_contains($lrLista['corpo'], 'r=mensal-2026-02')
        && str_contains($lrLista['corpo'], '<caption>Relatórios do método de leitura de casos') && str_contains($lrLista['corpo'], '<th scope="col">Período</th>')
        && str_contains($lrLista['corpo'], '<a href="/painel/relatorios" aria-current="page">Relatórios</a>') && $lrSemSessao['status'] === 403);
    $checa('relatórios: o semanal traz a seção da IA (tokens, contagem por status e a amostra para revisão com o achado citado)',
        str_contains($lrSem['corpo'], 'IA redatora e contraditora') && str_contains($lrSem['corpo'], '1.500 tokens de entrada') && str_contains($lrSem['corpo'], '<caption>Leituras da IA por papel e status')
        && str_contains($lrSem['corpo'], 'Amostra para revisão humana (1 resumos sorteados)') && str_contains($lrSem['corpo'], 'Frase da amostra.') && str_contains($lrSem['corpo'], 'A1: Titulo. Fato.'));
    $checa('relatórios: o semanal mostra o padrão novo (ALFA SERIE, 27/02/2026) e o mensal a antecedência de 185 dias e a tabela de taxas; JSON com tipo application/json; nome inválido 404',
        $lrSem['status'] === 200 && str_contains($lrSem['corpo'], 'Padrões novos na semana (1)') && str_contains($lrSem['corpo'], 'ALFA SERIE')
        && str_contains($lrMen['corpo'], '<td>185</td>') && str_contains($lrMen['corpo'], '<caption>Raridade de cada achado') && str_contains($lrMen['corpo'], '<th scope="row">preco_salto</th>')
        && $lrJson['status'] === 200 && str_contains($lrJson['cab'], 'application/json') && (json_decode($lrJson['corpo'], true)['tipo'] ?? '') === 'mensal' && $lrRuim['status'] === 404);
    $checa('empresa: "N de 100 pontos" com o corte do nível, botão data-imprimir oculto e, se a empresa tem contrato, "Publicação no Diário" ligada a /ato/', preg_match('~<strong>\d+ de 100 pontos</strong> <span class="nivel nivel--(alto|medio|baixo)">.*?\((a partir de 50|de 25 a 49|abaixo de 25|pontuação na faixa alta, sem dois tipos de sinal)\)~s', $emp['corpo']) === 1
        && (str_contains($emp['corpo'], '<button type="button" class="botao" data-imprimir hidden>Imprimir esta ficha</button>') || str_contains($emp['corpo'], '?completa=1">Imprimir esta ficha</a>'))   // I5: o botão vira link quando alguma lista recolhe
        && (!str_contains($emp['corpo'], 'Contrato nº') && !preg_match('~<strong>Contrato ~', $emp['corpo']) || preg_match('~href="/ato/[^"]+">Publicação no Diário</a>~', $emp['corpo']) === 1));
    $checa('cartão: mostra a sócia e o CPF mascarado (dado privado), os fatores, as sanções e o link da ficha pública', $emp['status'] === 200 && str_contains($emp['corpo'], 'FULANA DE TAL')
        && str_contains($emp['corpo'], '***123456**') && str_contains($emp['corpo'], 'Score e fatores') && str_contains($emp['corpo'], 'Vínculos com outras contratadas') && str_contains($emp['corpo'], 'Sanções')
        && str_contains($emp['corpo'], '/empresas/29962016000167') && str_contains($emp['corpo'], 'GAMA'));
    $gj = $req('/painel/empresa/29962016000167?grafo=json', null, $cookie);
    $jd = json_decode($gj['corpo'], true);
    $checa('grafo: exporta JSON com o mesmo modelo (nós, arestas, aviso; sem CPF) e exige sessão', $gj['status'] === 200
        && is_array($jd) && ($jd['formato'] ?? '') === 'lupalegal.grafo/1' && count($jd['nos'] ?? []) >= 2 && count($jd['arestas'] ?? []) >= 1
        && str_contains((string) ($jd['aviso'] ?? ''), 'não prova de irregularidade')
        && !str_contains($gj['corpo'], '***') && !str_contains($gj['corpo'], 'style='));
    $gg = $req('/painel/empresa/29962016000167?grafo=graphml', null, $cookie);
    $checa('grafo: exporta GraphML com nós e arestas, sem CPF', $gg['status'] === 200
        && str_contains($gg['corpo'], '<graphml') && str_contains($gg['corpo'], '<node') && str_contains($gg['corpo'], '<edge')
        && !str_contains($gg['corpo'], '***'));
    $checa('grafo: exportação sem sessão também é 403', $req('/painel/empresa/29962016000167?grafo=json')['status'] === 403);
    $checa('cartão: linha do tempo societária com nome e CPF mascarado, aviso de coincidência e contagem de edições', str_contains($emp['corpo'], 'Linha do tempo societária')
        && str_contains($emp['corpo'], 'Entrada de sócio: BELTRANO EVENTO DE TESTE (Sócio-Administrador)') && str_contains($emp['corpo'], 'Saída de sócio: CICLANA EVENTO DE TESTE (visto pela última vez na edição 2026-07)')
        && str_contains($emp['corpo'], 'Com uma edição só, saídas de sócios ainda não aparecem.') && !str_contains($emp['corpo'], 'style="'));
    $checa('cartão: doações eleitorais (TSE) com nome, CPF mascarado, candidato e valor, e os indícios D e B com o aviso', str_contains($emp['corpo'], 'Doações eleitorais (TSE)') && str_contains($emp['corpo'], 'DOADORA HTTP UM DE TESTE (CPF ***515151**, Sócia) doou em 2022 a CANDIDATO HTTP FICTICIO UM')
        && str_contains($emp['corpo'], 'já era sócio') && str_contains($emp['corpo'], 'R$ 4.321,00') && str_contains($emp['corpo'], 'Indício para verificação, não prova; fora do score.')
        && preg_match('~<strong>D</strong> · Parlamentar eleito em 2022 \(deputado estadual\) consta como sócio; a empresa tem \d+ contratos? iniciados? no mandato\. Constituição, art\. 54~u', $emp['corpo']) === 1
        && str_contains($emp['corpo'], '<strong>B</strong> · 2 sócios doaram ao mesmo candidato (CANDIDATO HTTP FICTICIO UM, deputado federal, 2022), total R$ 5.555,00')
        && str_contains($emp['corpo'], 'A própria empresa doou em 2014') && !str_contains($emp['corpo'], 'style="'));
    // O grafo de relações: SVG do servidor (acessível, sem CPF), com a cópia grande no <dialog>, sem style= nem script inline.
    $svgs = preg_match_all('#<svg class="grafo-svg".*?</svg>#s', $emp['corpo'], $mg) ? $mg[0] : [];
    $todoSvg = implode('', $svgs);
    $checa('grafo: dois SVG (pequeno e ampliado) com role=img, título, descrição com o resumo, ids sem repetição e a sócia como nó', count($svgs) === 2 && str_contains($todoSvg, 'role="img"')
        && str_contains($svgs[0], '<title id="gm-t">Grafo de relações de') && str_contains($svgs[1], '<title id="gg-t">') && preg_match('#<desc id="gm-d">\d+ vínculos?, \d+ sócios?, \d+ sanções?, \d+ órgãos?\.#u', $svgs[0]) === 1
        && str_contains($svgs[0], 'FULANA DE TAL'));
    $checa('grafo: botão "Ampliar o grafo" e <dialog> com Fechar, dialogo.js carregado, e nó de vinculada que leva à ficha dela', str_contains($emp['corpo'], 'data-abre="grafo-grande"') && str_contains($emp['corpo'], '<dialog class="grafo-dialogo" id="grafo-grande"')
        && str_contains($emp['corpo'], 'data-fecha') && str_contains($emp['corpo'], '/assets/js/dialogo.js') && preg_match('#<a class="g-no g-no--vinc" data-no="v\d+" data-x="[\d.]+" data-y="[\d.]+" href="/painel/empresa/\d{8}"#', $todoSvg) === 1);
    $checa('callout contextual do grafo: junto ao grafo real, não repetido no diálogo', substr_count($emp['corpo'], 'data-callout="grafo"') === 1
        && strpos($emp['corpo'], 'data-callout="grafo"') > strpos($emp['corpo'], 'class="grafo--mini"')
        && strpos($emp['corpo'], 'data-callout="grafo"') < strpos($emp['corpo'], 'id="grafo-grande"'));
    $checa('grafo: nenhum CPF no SVG, nenhum style= nem <script> inline na ficha (a CSP bloqueia)', !str_contains($todoSvg, '***') && !preg_match('#\d{3}\.?\d{3}\.?\d{3}-?\d{2}#', $todoSvg) && !str_contains($emp['corpo'], 'style=')
        && !preg_match('#<script(?![^>]*\bsrc=)#i', $emp['corpo']));
    // Candidatos das doações (indícios A, B e D) no grafo: a ficha de teste tem o B e o D; a entrada fixa abaixo é fictícia.
    $checa('grafo: a ficha com indícios de doação tem o nó de candidato, a aresta de doação, a legenda e o resumo, sem CPF', str_contains($todoSvg, 'g-no--candidato') && str_contains($todoSvg, 'g-candidato') && str_contains($todoSvg, 'g-aresta--doacao')
        && str_contains($svgs[0], 'CANDIDATO HTTP FICTICIO UM') && preg_match('#<desc id="gm-d">[^<]*Candidatos com doação em indício: \d+\.#u', $svgs[0]) === 1 && str_contains($emp['corpo'], 'candidato com doação em indício'));
    require_once $alvo . '/app/Interno.php'; require_once $alvo . '/app/Empresas.php'; require_once $alvo . '/app/Views/painel/_pecas.php'; require_once $alvo . '/app/Views/painel/_grafo.php';
    $grFx = static function (): array {
        $vinc = [];
        foreach ([['90000011', 'VINCULADA ALFA DE TESTE LTDA', ['socio'], ['SOCIA UM DE TESTE'], false], ['90000012', 'VINCULADA BETA DE TESTE LTDA', ['endereco', 'telefone'], [], false],
            ['90000013', 'VINCULADA GAMA DE TESTE LTDA', ['socio'], ['SOCIO DOIS DE TESTE'], true], ['90000014', 'VINCULADA DELTA DE TESTE LTDA', ['email'], [], false]] as [$r, $grn, $t, $d, $su]) {
            $vinc[] = ['outra' => [$r, $grn], 'tipos' => $t, 'detalhes' => $d, 'comuns' => [], 'sucessao' => $su];
        }
        return [['raiz' => '90000001', 'nome' => 'EMPRESA FIXTURE DE TESTE LTDA', 'nivel' => 'alto'],
            [['nome' => 'SOCIA UM DE TESTE', 'qualificacao' => 'Sócia-Administradora'], ['nome' => 'SOCIO DOIS DE TESTE', 'qualificacao' => ''], ['nome' => 'SOCIA TRES DE TESTE', 'qualificacao' => 'Sócia']], $vinc,
            [['tipo' => 'Suspensão', 'vigente' => true, 'orgao' => 'ORGAO TESTE'], ['tipo' => 'Impedimento', 'vigente' => false, 'orgao' => 'OUTRO TESTE']],
            ['secti' => 3, 'detran-rj' => 2, 'secretaria-de-estado-de-saude' => 1]];
    };
    $grD = static fn (string $cand, string $cargo, int $ano, array $doa, bool $pj, float $valor, array $org = [], array $pastas = [], bool $proprio = false): array
        => ['candidato' => $cand, 'cargo' => $cargo, 'ano' => $ano, 'doadores' => $doa, 'pj' => $pj, 'valor' => $valor, 'orgaos' => $org, 'pastas' => $pastas] + ($proprio ? ['proprio' => true] : []);
    $semDoacao = md5(pn_grafo_empresa(...$grFx(), ...['gm']));
    // Marcação do arrasto (data-*, grupo da aresta): tirada ela, o desenho é o mesmo byte a byte do de antes (md5 antigo), ou seja, nada mudou de lugar.
    $grSemMarca = static fn (string $h): string => preg_replace('#<g class="g-ar-g"[^>]*>(.*?)</g>#s', '$1', preg_replace('# data-(?:no|x|y|arrastavel)(?:="[^"]*")?#', '', $h));
    $checa('grafo: com a marcação do arrasto tirada, o SVG sem doações tem as mesmas coordenadas de antes (md5 do desenho com a regra dos rótulos; os rótulos que não cabem saem ocultos, o resto não mexe); o ampliado só ganha data-arrastavel',
        md5($grSemMarca(pn_grafo_empresa(...$grFx(), ...['gm']))) === 'c483830d61a72d4b7511f3068873d3e4'
        && md5($grSemMarca(pn_grafo_empresa(...$grFx(), ...['gm', [], true]))) === 'c483830d61a72d4b7511f3068873d3e4'
        && !str_contains(pn_grafo_empresa(...$grFx(), ...['gm']), 'data-arrastavel') && str_contains(pn_grafo_empresa(...$grFx(), ...['gg', [], true]), 'focusable="false" data-arrastavel>'));
    // Metade de baixo em coluna (19/12/2026): 8 órgãos e 6 sanções não se cobrem; cada nó tem a sua faixa de altura (>= 28 px) e sigla repetida vira nome.
    $grCol = pn_grafo_empresa(['raiz' => '90000001', 'nome' => 'EMPRESA COLUNA DE TESTE', 'nivel' => 'alto'], [], [],
        array_map(static fn ($t) => ['tipo' => $t, 'vigente' => false, 'orgao' => 'ORGAO TESTE'], ['Multa', 'Impedimento', 'Multa de Mora', 'Suspensão', 'Advertência', 'Multa']),
        ['secretaria-de-estado-de-saude' => 9, 'secretaria-de-estado-de-seguranca' => 8, 'uerj' => 7, 'detran-rj' => 6, 'cedae' => 5, 'secti' => 4, 'faperj' => 3, 'ceperj' => 2]);
    preg_match_all('#<g class="g-no g-no--(?:orgao|sancao|mais)" data-no="[^"]+" data-x="([^"]+)" data-y="([^"]+)"#', $grCol, $grP, PREG_SET_ORDER);
    $grLado = []; foreach ($grP as [, $px, $py]) { $grLado[(float) $px > PG_CX ? 'd' : 'e'][] = (float) $py; }
    $grPasso = true; foreach ($grLado as $ys) { sort($ys); for ($i = 1; $i < count($ys); $i++) { $grPasso = $grPasso && $ys[$i] - $ys[$i - 1] >= 28; } }
    $checa('grafo: órgãos à direita e sanções à esquerda em coluna, cada nó a 28 px ou mais do vizinho; segunda linha menor (g-rot--sub); sigla repetida (SES) vira o nome sem "Secretaria de Estado de"',
        count($grLado['d'] ?? []) === 8 && count($grLado['e'] ?? []) === 6 && $grPasso && str_contains($grCol, 'g-rot g-rot--sub') && substr_count($grCol, '>SES<') === 0);
    $grMarca = static function (string $h): bool {   // ids data-no únicos e toda aresta aponta para nós que existem no mesmo SVG
        preg_match_all('#data-no="([^"]+)"#', $h, $n); preg_match_all('#data-de="([^"]*)" data-para="([^"]*)"#', $h, $e);
        return count($n[1]) > 5 && count($n[1]) === count(array_unique($n[1])) && in_array('c', $n[1], true) && count($e[1]) > 5
            && array_diff(array_merge($e[1], $e[2]), $n[1]) === [] && !in_array('', array_merge($e[1], $e[2]), true);
    };
    $checa('grafo: data-no únicos e data-de/data-para sempre apontam para um nó existente (sem doações, com candidatos, com "+N", com o excedente)',
        $grMarca(pn_grafo_empresa(...$grFx(), ...['gm'])) && $grMarca(pn_grafo_empresa(...$grFx(), ...['gg', [], true]))
        && $grMarca(pn_grafo_empresa(...$grFx(), ...['gm', [['codigo' => 'B', 'ano' => 2022, 'texto' => 'b', 'grafo' => $grD('CANDIDATO MARCA', 'governador', 2022, ['SOCIA UM DE TESTE'], true, 10.0, ['secti'], ['Pasta'])]]])));
    $grJs = $req('/assets/js/grafo.js');
    $checa('grafo.js: servido como JavaScript, referenciado na ficha; "Reorganizar" nasce hidden; só o ampliado é arrastável; sem style nem script inline',
        str_contains($emp['corpo'], '/assets/js/grafo.js') && str_contains($emp['corpo'], 'data-reorganiza hidden') && count($svgs) === 2 && !str_contains($svgs[0], 'data-arrastavel') && str_contains($svgs[1], 'data-arrastavel')
        && ($grJs['status'] ?? 0) === 200 && stripos((string) ($grJs['cab'] ?? ''), 'content-type: text/javascript') !== false || stripos((string) ($grJs['cab'] ?? ''), 'content-type: application/javascript') !== false && str_contains((string) ($grJs['corpo'] ?? ''), 'setPointerCapture') && !str_contains($emp['corpo'], 'style="'));
    $checa('grafo sem doações: estável (md5 com a marcação do arrasto; o desenho em si é provado acima), com [] e com indícios sem "grafo" — entrada fixa, com [] e com indícios sem "grafo"', $semDoacao === '9aa0e3c8ab437d27cdc802470dba68e3'
        && md5(pn_grafo_empresa(...$grFx(), ...['gm', []])) === $semDoacao && md5(pn_grafo_empresa(...$grFx(), ...['gm', [['codigo' => 'B', 'ano' => 2022, 'texto' => 'x']]])) === $semDoacao
        && !str_contains(pn_grafo_legenda(), 'candidato') && str_contains(pn_grafo_legenda(true), 'candidato com doação em indício'));
    // F1 e F2 (08/12/2026), depois do md5 do grafo: riscosContratosEmCache preenche os nomes de órgão em memória e mudaria o rótulo no desenho.: "As três perguntas" nas duas fichas; contrato só com valor (peso 0) fora da fila, mas com ficha que abre e mostra o valor.
    foreach (['Interno', 'Acervo', 'Contratacoes', 'Prazos', 'PncpPublicacao'] as $classe) { require_once $alvo . '/app/' . $classe . '.php'; }
    $ctxCt = array_values(array_filter(Empresas::riscosContratosEmCache()['contexto'] ?? [], static fn ($c) => $c['numero'] === 'CTX1/2026'))[0] ?? null;
    $pgCtx = $ctxCt ? $req('/painel/contrato?chave=' . rawurlencode((string) $ctxCt['chave']), null, $cookie) : ['status' => 0, 'corpo' => ''];
    $pgEmp = $req('/painel/empresa/29962016', null, $cookie);
    $pgEmpCtx = $req('/painel/empresa/72999001', null, $cookie);
    $htmls[] = $pgCtx['corpo']; $htmls[] = $pgEmpCtx['corpo'];
    $mensagemSemFator = 'Nenhum fator encontrado nesta pergunta. O painel não encontrou, nas bases consultadas, um sinal pertencente a este grupo. Essa ausência não encerra a verificação.';
    $checa('três perguntas: a ficha da empresa e a do contrato explicam quando não há fator encontrado',
        $pgEmp['status'] === 200 && str_contains($pgEmp['corpo'], 'As três perguntas') && str_contains($pgEmp['corpo'], 'A. Deveria ter sido licitado?') && str_contains($pgEmp['corpo'], 'C. Esta empresa ficou com fatia grande ou crescente da unidade?') && str_contains($pgEmp['corpo'], 'Preço:') && str_contains($pgEmp['corpo'], 'o score não compara preço') && !str_contains($pgEmp['corpo'], 'Está caro')
        && str_contains($pgEmp['corpo'], $mensagemSemFator) && !str_contains($pgEmp['corpo'], 'sem sinal nesta pergunta')
        && str_contains($ct['corpo'], 'As três perguntas') && str_contains($ct['corpo'], 'B. Quem está por trás?') && str_contains($ct['corpo'], $mensagemSemFator) && !str_contains($ct['corpo'], 'sem sinal nesta pergunta')
        && str_contains($pgEmp['corpo'], 'id="ficha-etapa-01"') && str_contains($pgEmp['corpo'], 'id="ficha-etapa-07"')
        && preg_match_all('~<section class="ficha-etapa[^"]*" id="etapa-0\d"(?: tabindex="-1")? data-etapa="[1-4]"~', $pgEmp['corpo']) === 7 && str_contains($pgEmp['corpo'], 'id="etapa-04" tabindex="-1" data-etapa="4" aria-labelledby="ficha-etapa-04"')
        && str_contains($pgEmp['corpo'], '<nav class="ficha-indice nao-imprimir" aria-label="Etapas desta ficha">') && str_contains($pgEmp['corpo'], 'href="#etapa-07"') && str_contains($pgEmp['corpo'], '<footer class="rodape-painel">')
        && str_contains($pgEmp['corpo'], 'Identidade da empresa') && str_contains($pgEmp['corpo'], 'O que já foi encontrado nas fontes?')
        && str_contains($pgEmp['corpo'], 'Que relações precisam de contexto?') && str_contains($pgEmp['corpo'], 'Como a composição societária mudou?')
        && str_contains($pgEmp['corpo'], 'O que foi contratado?') && str_contains($pgEmp['corpo'], 'O que conferir agora?')
        && (static function (string $h): bool {
            $ordem = static fn (string $a, string $b): bool => ($p = strpos($h, $a)) !== false && ($q = strpos($h, $b)) !== false && $p < $q;
            return $ordem('id="ficha-etapa-01"', 'id="ficha-etapa-02"') && $ordem('id="ficha-etapa-02"', 'id="ficha-etapa-03"')
                && $ordem('id="ficha-etapa-03"', 'id="ficha-etapa-04"') && $ordem('id="ficha-etapa-04"', 'id="ficha-etapa-05"')
                && $ordem('id="ficha-etapa-05"', 'id="ficha-etapa-06"') && $ordem('id="ficha-etapa-06"', 'id="ficha-etapa-07"')
                && $ordem('Por que esta empresa está na fila?', 'Grafo de relações') && $ordem('id="c-gra"', 'id="c-soc"') && $ordem('id="c-soc"', 'id="c-con"');
        })($pgEmp['corpo']));
    $checa('contrato só com valor: fora da fila, a ficha abre (200), mostra o valor do SIGA, o rótulo de contexto e 0 pontos; a empresa só com valor também abre',
        $ctxCt !== null && $pgCtx['status'] === 200 && str_contains($pgCtx['corpo'], 'R$ 5.000.000,00') && str_contains($pgCtx['corpo'], 'contexto, não soma pontos') && str_contains($pgCtx['corpo'], '0 de 100 pontos')
        && !str_contains($pgCtx['corpo'], 'A pontuação está na faixa alta, mas') && $pgEmpCtx['status'] === 200 && str_contains($pgEmpCtx['corpo'], '5.000.000'));
    $grInd = [
        ['codigo' => 'A', 'ano' => 2022, 'texto' => 'a', 'grafo' => $grD('CANDIDATO FICTICIO UM', 'deputado estadual', 2022, ['SOCIA UM DE TESTE', 'SOCIO FORA DO DESENHO'], true, 7000.0, ['secti', 'orgao-que-nao-existe'], ['Secretaria de Ciência e Tecnologia'])],
        ['codigo' => 'B', 'ano' => 2022, 'texto' => 'b', 'grafo' => $grD('Candidato Ficticio Um', 'deputado estadual', 2022, ['SOCIA UM DE TESTE', 'SOCIO DOIS DE TESTE'], false, 5555.0)],
        ['codigo' => 'D', 'ano' => 2018, 'texto' => 'd', 'grafo' => $grD('SOCIO DOIS DE TESTE', 'deputado federal', 2018, ['SOCIO DOIS DE TESTE'], false, 0.0, [], [], true)],
    ];
    $comCand = pn_grafo_empresa(...$grFx(), ...['gm', $grInd]);
    $checa('grafo com candidatos: um nó por candidato (A e B do mesmo candidato se fundem), forma própria, rótulo com cargo e ano, título com os indícios e o valor',
        substr_count($comCand, 'class="g-no g-no--candidato"') === 2 && substr_count($comCand, 'g-forma g-candidato') === 2 && str_contains($comCand, '>candidato a deputado estadual, 2022</text>') && str_contains($comCand, '>candidato a deputado federal, 2018</text>')
        && str_contains($comCand, '<title>CANDIDATO FICTICIO UM · deputado estadual 2022 · indício A, B · R$ 7.000,00</title>') && str_contains($comCand, '<title>SOCIO DOIS DE TESTE · deputado federal 2018 · indício D</title>'));
    $checa('grafo com candidatos: arestas de doação com valor (sócio, sócio fora do desenho, empresa), "é o sócio (eleito)" e do candidato ao órgão desenhado "chefiou a pasta"',
        str_contains($comCand, 'class="g-aresta g-aresta--doacao"') && str_contains($comCand, '>doou (total R$ 7.000,00)<') && str_contains($comCand, '>sócio doou (total R$ 7.000,00)<') && str_contains($comCand, '>a empresa doou (total R$ 7.000,00)<')
        && str_contains($comCand, '>é o sócio (eleito)<') && substr_count($comCand, '>chefiou a pasta<') === 1 && !str_contains($comCand, 'contrato no mandato'));
    $umaFonte = pn_grafo_empresa(...$grFx(), ...['gm', [['codigo' => 'B', 'ano' => 2022, 'texto' => 'b', 'grafo' => $grD('CANDIDATO SO UM', 'governador', 2022, ['SOCIA TRES DE TESTE'], false, 1234.5, ['detran-rj'])]]]);
    $checa('grafo com candidatos: uma fonte só diz "doou R$ X"; sem pasta o rótulo do órgão é "contrato no mandato"; o desenho muda (vinculadas encolhem)', str_contains($umaFonte, '>doou R$ 1.234,50<') && str_contains($umaFonte, '>contrato no mandato<') && $umaFonte !== $semDoacao
        && str_contains($umaFonte, 'cx="' . pn_grafo_num(pn_grafo_pos(4, 250, 400, 205)[3][0]) . '"') && !str_contains($umaFonte, 'cx="' . pn_grafo_num(pn_grafo_pos(4, 250, 470, 205)[3][0]) . '"'));
    $grMuitos = [];
    foreach (range(1, 6) as $grn) { $grMuitos[] = ['codigo' => 'B', 'ano' => 2020 + $grn, 'texto' => 'b', 'grafo' => $grD('CANDIDATO NUMERO ' . $grn, 'deputado estadual', 2020 + $grn, ['SOCIA UM DE TESTE'], false, 100.0 * $grn)]; }
    $grMx = pn_grafo_empresa(...$grFx(), ...['gm', $grMuitos]);
    $checa('grafo com candidatos: no máximo 4 nós, o excedente vira "+N candidatos" (3 nós e o "+3")', substr_count($grMx, 'class="g-no g-no--candidato"') === 3 && str_contains($grMx, 'g-no--mais') && str_contains($grMx, '>+3 candidatos<') && str_contains($grMx, 'Candidatos com doação em indício: 6.'));
    $grDois = pn_grafo_empresa(...$grFx(), ...['gm', $grInd]) . pn_grafo_empresa(...$grFx(), ...['gg', $grInd]);
    preg_match_all('#\bid="([^"]+)"#', $grDois, $grIds);
    $checa('grafo com candidatos: ids únicos nos dois SVG, nenhum CPF (nem mascarado), nenhum style= nem <script>', count($grIds[1]) === 4 && count(array_unique($grIds[1])) === 4 && !str_contains($grDois, '***') && !preg_match('#\d{3}\.?\d{3}\.?\d{3}-?\d{2}#', $grDois)
        && !str_contains($grDois, 'style=') && !str_contains($grDois, '<script'));
    $checa('painel.css tem as classes do candidato, da aresta de doação e da legenda', str_contains($css2['corpo'], '.g-aresta--doacao') && str_contains($css2['corpo'], '.g-candidato') && str_contains($css2['corpo'], '.lg--candidato'));
    // Rótulos de aresta (só os de doação têm texto visível; o tipo do vínculo vai no nó) no grafo denso: nenhum par visível se sobrepõe, nenhum cai em nó; o que não coube fica oculto e o tipo vai no <title> da linha.
    [$grE, $grS, , $grSan, $grO] = $grFx(); $grVd = [];
    foreach (range(1, 8) as $grn) { $grVd[] = ['outra' => ['9000002' . $grn, 'VINCULADA DENSA ' . $grn], 'tipos' => ['socio', 'telefone'], 'detalhes' => ['SOCIA UM DE TESTE', 'SOCIO DOIS DE TESTE', 'SOCIA TRES DE TESTE'], 'comuns' => [], 'sucessao' => false]; }
    $grDens = pn_grafo_empresa($grE, $grS, $grVd, $grSan, $grO, 'gg', $grInd, true);
    preg_match_all('#<text class="g-ar" x="([\d.-]+)" y="([\d.-]+)" text-anchor="middle">([^<]*)#u', $grDens, $grR, PREG_SET_ORDER);
    preg_match_all('#data-no="[^"]+" data-x="([\d.-]+)" data-y="([\d.-]+)"#', $grDens, $grNs, PREG_SET_ORDER);
    $grBate = false;
    foreach ($grR as $i => $r) {
        $w = mb_strlen(html_entity_decode($r[3])) * 5.9 + 4; $x0 = $r[1] - $w / 2; $x1 = $r[1] + $w / 2; $y0 = $r[2] - 13; $y1 = $r[2] + 5;
        foreach ($grNs as $n) { if ($x0 < $n[1] + 12 && $x1 > $n[1] - 12 && $y0 < $n[2] + 12 && $y1 > $n[2] - 12) { $grBate = true; } }
        foreach ($grR as $j => $o) {
            if ($j <= $i) { continue; }
            $ow = mb_strlen(html_entity_decode($o[3])) * 5.9 + 4;
            if ($x0 < $o[1] + $ow / 2 && $x1 > $o[1] - $ow / 2 && $y0 < $o[2] + 5 && $y1 > $o[2] - 13) { $grBate = true; }
        }
    }
    $checa('grafo denso: ' . count($grR) . ' rótulos de aresta visíveis (doação), nenhum sobre outro nem sobre nó; o que não coube vira g-ar--oculto com o tipo no <title> da linha',
        count($grR) >= 3 && !$grBate && preg_match_all('#<line [^>]*><title>[^<]+</title></line>#', $grDens) >= substr_count($grDens, 'g-ar--oculto')
        && !str_contains($grDens, '>sócio em comum</text>') && str_contains($grDens, '<title>Sócio em comum</title></line>'));
    $checa('painel.css: rótulo oculto, grafo pequeno sem rótulos e o arrasto com touch-action: none (o dedo arrasta em vez de rolar)',
        preg_match('#\.g-ar--oculto[^{]*\{[^}]*display:\s*none#', $css2['corpo']) === 1 && preg_match('#\.grafo--mini \.g-ar[^{]*\{[^}]*display:\s*none#', $css2['corpo']) === 1
        && preg_match('#\.grafo-svg--arrasta\s*\{[^}]*touch-action:\s*none#', $css2['corpo']) === 1);
    $checa('grafo.js: pointer events com captura e pointercancel, sem mouse*; ignora um segundo dedo', str_contains((string) ($grJs['corpo'] ?? ''), "'pointercancel'") && str_contains((string) ($grJs['corpo'] ?? ''), 'isPrimary') && !preg_match('#mouse(?:down|move|up)#', (string) ($grJs['corpo'] ?? '')));
    $checa('cartão: por CNPJ de 14 dígitos também abre; empresa que não existe dá 404', $req('/painel/empresa/29962016000167', null, $cookie)['status'] === 200 && $req('/painel/empresa/11111111', null, $cookie)['status'] === 404);
    $checa('cartão: não tem botão de falso positivo nem de decidir dúvida', !str_contains($emp['corpo'], 'Marcar como falso positivo') && !str_contains($emp['corpo'], 'decidir_duvida')
        && !str_contains($emp['corpo'], 'falso_positivo"') && str_contains($emp['corpo'], 'Marcar como em dúvida'));

    // POST: csrf e ações permitidas.
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $emp['corpo'], $m);
    $csrf = $m[1] ?? '';
    preg_match('/name="alvo" value="empresa"><input type="hidden" name="chave" value="29962016"><input type="hidden" name="fator" value="([a-z_]+)"/', $emp['corpo'], $m);
    $fator = $m[1] ?? '';
    $linhas = static fn (): int => (int)$pdo->query('SELECT COUNT(*) FROM risco_revisao')->fetchColumn();
    $motivo = 'Conferi: o fator precisa de nova verificação <b>x</b>.';
    $campos = ['acao' => 'duvida', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => $fator, 'motivo' => $motivo, 'volta' => '/painel/empresa/29962016'];
    $sc = $req('/painel/', $campos, $cookie);
    $errado = $req('/painel/', $campos + ['csrf' => str_repeat('0', 64)], $cookie);
    $checa('dúvida: POST sem csrf e com csrf errado é 403 e não grava', $csrf !== '' && $fator !== '' && $sc['status'] === 403 && $errado['status'] === 403 && $linhas() === 0);
    $semSessao = $req('/painel/', $campos + ['csrf' => $csrf]);
    $checa('dúvida: POST sem sessão é 403 e não grava', $semSessao['status'] === 403 && $linhas() === 0);
    $ok = $req('/painel/', $campos + ['csrf' => $csrf], $cookie);
    $reg = $pdo->query('SELECT decisao, autor FROM risco_revisao')->fetch(PDO::FETCH_NUM) ?: [];
    $checa('dúvida: POST com csrf grava, com autor "NOME (INSTITUIÇÃO) via link", e volta ao cartão (PRG)', $ok['status'] === 303 && $ok['local'] === '/painel/empresa/29962016?aviso=ok'
        && $linhas() === 1 && $reg === ['duvida', 'Maria Teste (Tribunal de Contas Fictício) via link']);
    $emp2 = $req('/painel/empresa/29962016?aviso=ok', null, $cookie);
    $checa('dúvida: o cartão mostra o selo, o motivo escapado, o autor e o aviso', str_contains($emp2['corpo'], 'em dúvida</span>') && str_contains($emp2['corpo'], 'nova verificação &lt;b&gt;x&lt;/b&gt;')
        && !str_contains($emp2['corpo'], '<b>x</b>') && str_contains($emp2['corpo'], 'via link') && str_contains($emp2['corpo'], 'Registro gravado.'));
    $dup = $req('/painel/', $campos + ['csrf' => $csrf], $cookie);
    $checa('dúvida: duplicada avisa e não grava; motivo curto avisa', $dup['status'] === 303 && str_contains($dup['local'], 'aviso=invalido') && $linhas() === 1
        && str_contains($req($dup['local'], null, $cookie)['corpo'], 'Não gravado: Este fator já está em dúvida.'));
    $idDuvida = (int)$pdo->query('SELECT id FROM risco_revisao')->fetchColumn();
    $recusas = [
        $req('/painel/', ['acao' => 'falso_positivo', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => 'valor_alto', 'motivo' => 'Marcando falso positivo pelo link, o que não pode.', 'csrf' => $csrf], $cookie),
        $req('/painel/', ['acao' => 'decidir_duvida', 'id' => (string)$idDuvida, 'decisao' => 'falso_positivo', 'motivo' => 'Decidindo a dúvida pelo link, o que não pode.', 'csrf' => $csrf], $cookie),
        $req('/painel/', ['acao' => 'revogar_fp', 'id' => (string)$idDuvida, 'motivo' => 'Desfazendo pelo link, o que não pode.', 'csrf' => $csrf], $cookie),
        $req('/painel/', ['acao' => 'qualquer', 'csrf' => $csrf], $cookie)];
    $checa('POST de falso positivo, de decidir dúvida, de desfazer e de ação desconhecida é recusado (403) e nada muda',
        array_sum(array_map(static fn ($r) => $r['status'] === 403 ? 1 : 0, $recusas)) === 4 && $linhas() === 1
        && (int)$pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE decisao = 'falso_positivo' OR revogado IS NOT NULL")->fetchColumn() === 0);
    $ext = $req('/painel/', ['acao' => 'duvida', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => $fator, 'motivo' => $motivo, 'csrf' => $csrf, 'volta' => 'https://exemplo.com/x'], $cookie);
    $crlf = $req('/painel/', ['acao' => 'duvida', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => $fator, 'motivo' => $motivo, 'csrf' => $csrf, 'volta' => "/painel/\r\nSet-Cookie: a=b"], $cookie);
    $pr = $req('/painel/', ['acao' => 'duvida', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => $fator, 'motivo' => $motivo, 'csrf' => $csrf, 'volta' => '//exemplo.com/x'], $cookie);
    $checa('PRG: volta para fora de /painel/ ou com quebra de linha cai em /painel/', $ext['local'] === '/painel/?aviso=invalido' && $crlf['local'] === '/painel/?aviso=invalido' && $pr['local'] === '/painel/?aviso=invalido'
        && !str_contains($crlf['cab'], 'Set-Cookie: a=b'));

    // Visão geral: "conferidas" conta as revisões ativas com decisão `confirmado` (antes procurava um valor que não existe e dava sempre 0).
    $pdo->exec("INSERT INTO risco_revisao (alvo,chave,fator,decisao,motivo,autor,criado) VALUES ('contrato','prova-conferida','emergencial','confirmado','Conferência fictícia da prova.','ana',NOW())");
    $nConf = (int) $pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE decisao = 'confirmado' AND revogado IS NULL")->fetchColumn();
    $checa('Visão geral: a contagem de conferidas segue as revisões confirmadas ativas', $nConf > 0 && str_contains($req('/painel/', null, $cookie)['corpo'], 'Ativas: ' . $nConf . ' conferidas'));
    $pdo->exec("DELETE FROM risco_revisao WHERE chave = 'prova-conferida'");

    // Consulta à IA e parecer.
    $url = '/painel/consulta-ia?alvo=empresa&chave=29962016&fator=' . $fator;
    $ia = $req($url, null, $cookie);
    $htmls[] = $ia['corpo'];
    preg_match('~<textarea id="ia-texto"[^>]*>(.*?)</textarea>~s', $ia['corpo'], $mt);
    $antes = substr($ia['corpo'], 0, (int)strpos($ia['corpo'], 'id="ia-legenda-t"'));
    $semNome = static fn (string $t): bool => !stripos($t, 'fulana') && !str_contains($t, '123456');
    $checa('consulta à IA: abre, com o aviso, o texto e o botão de copiar, sem nome nem CPF antes da legenda', $ia['status'] === 200 && str_contains($ia['corpo'], 'A IA ajuda, não decide.')
        && str_contains($mt[1] ?? '', 'CONSULTA SOBRE UM INDÍCIO DE RISCO') && str_contains($ia['corpo'], 'data-copiar=') && $semNome($antes) && str_contains($ia['corpo'], 'Só na tela, não envie'));
    $js = $req($url . '&json=1', null, $cookie);
    $checa('consulta à IA: o JSON é válido e não tem nome nem CPF', $js['status'] === 200 && is_array(json_decode($js['corpo'], true)) && $semNome($js['corpo']));
    $pc = ['acao' => 'parecer_ia', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => $fator, 'ferramenta' => 'Ferramenta X 1', 'parecer' => "Parece se sustentar <b>x</b>.\nConferir.", 'volta' => $url];
    $semP = $req('/painel/', $pc, $cookie);
    $okP = $req('/painel/', $pc + ['csrf' => $csrf], $cookie);
    $lp = implode('/', $pdo->query('SELECT parecer_ferramenta, parecer_por, decisao FROM risco_revisao')->fetch(PDO::FETCH_NUM) ?: []);
    $checa('parecer: sem csrf é 403; com csrf grava na dúvida ativa, com autor "via link", e volta à consulta', $semP['status'] === 403 && $okP['status'] === 303
        && str_starts_with($okP['local'], '/painel/consulta-ia?') && str_contains($okP['local'], 'aviso=ok') && $linhas() === 1
        && $lp === 'Ferramenta X 1/Maria Teste (Tribunal de Contas Fictício) via link/duvida');
    $ia2 = $req($url, null, $cookie);
    $checa('parecer: a página mostra o parecer escapado, com ferramenta e autor', str_contains($ia2['corpo'], 'Parece se sustentar &lt;b&gt;x&lt;/b&gt;.<br />') && !str_contains($ia2['corpo'], '<b>x</b>') && str_contains($ia2['corpo'], 'Guardado por Maria Teste'));
    $checa('consulta à IA: caso inexistente avisa sem quebrar', str_contains($req('/painel/consulta-ia?alvo=empresa&chave=00000000&fator=' . $fator, null, $cookie)['corpo'], 'Caso não encontrado no score.'));

    // Mapa do RJ: as cinco camadas, o texto equivalente, o município escolhido, o ente público fora, sem sessão 403.
    foreach (glob(sys_get_temp_dir() . '/doerj-cache/interno-mapa-*') ?: [] as $velho) { @unlink($velho); }   // o cache do mapa vale pela versão dos dados, não pelo código
    $checa('mapa: sem sessão dá 403 e não mostra o mapa', ($semM = $req('/painel/mapa'))['status'] === 403 && !str_contains(strstr($semM['corpo'], '<main') ?: $semM['corpo'], '<svg'));
    $pergunta = ['sedes' => 'Onde ficam as sedes das empresas com indício?', 'execucao' => 'Onde se executam os contratos com indício?', 'longe' => 'Quem atua longe da sede?',
        'redes' => 'Redes de empresas no mesmo endereço?', 'fracionamento' => 'Onde se concentra o fracionamento?'];
    $camadasOk = true;
    $todas = '';
    foreach ($pergunta as $k => $texto) {
        $m = $req('/painel/mapa?camada=' . $k, null, $cookie);
        $htmls[] = $m['corpo'];
        $todas .= $m['corpo'];
        $ok = $m['status'] === 200 && str_contains($m['corpo'], '<svg') && str_contains($m['corpo'], $texto) && str_contains($m['corpo'], '<table') && str_contains($m['corpo'], 'Como ler este mapa')
            && str_contains($m['corpo'], 'O que ele não prova') && str_contains($m['corpo'], 'Achados') && str_contains($m['corpo'], 'class="mun-link"') && str_contains($m['corpo'], 'aria-current="page"');
        if (!$ok) { echo "  camada $k: status {$m['status']}\n"; }
        $camadasOk = $camadasOk && $ok;
    }
    $checa('mapa: as cinco camadas abrem com sessão, com svg, municípios em link, tabela em texto, achados, "não prova" e a caixa "Como ler"', $camadasOk);
    $checa('mapa: o ente público da fixture não aparece em nenhuma camada, nem o link do cartão dele', !str_contains($todas, 'UNIVERSIDADE FICTICIA') && !str_contains($todas, '/painel/empresa/71111111'));
    $sed = $req('/painel/mapa?camada=sedes', null, $cookie);
    $checa('mapa sedes: Niterói e Cabo Frio na tabela e como link com título, sede em SP nos achados, sem CPF nem endereço', str_contains($sed['corpo'], 'camada=sedes&amp;municipio=3303302') && str_contains($sed['corpo'], 'Niterói: 1 empresa (')
        && str_contains($sed['corpo'], 'Cabo Frio') && str_contains($sed['corpo'], 'sede fora do RJ (SP)') && !preg_match('/\*\*\*\d{6}\*\*/', $sed['corpo']) && !str_contains($sed['corpo'], 'FULANA'));
    $mun = $req('/painel/mapa?camada=sedes&municipio=3303302', null, $cookie);
    $htmls[] = $mun['corpo'];
    $checa('mapa: ?municipio= destaca o município e lista as empresas dele com link para o cartão', $mun['status'] === 200 && str_contains($mun['corpo'], 'mun--sel') && str_contains($mun['corpo'], 'href="/painel/empresa/29962016"')
        && !str_contains($mun['corpo'], '/painel/empresa/75555555'));
    $ufp = $req('/painel/mapa?camada=sedes&uf=SP', null, $cookie);
    $htmls[] = $ufp['corpo'];
    $checa('mapa: a etiqueta "Sede em SP" é link e ?uf=SP lista as empresas de SP com link para o cartão, sem as do RJ', str_contains($sed['corpo'], '<a class="chip" href="/painel/mapa?camada=sedes&amp;uf=SP#municipio">')
        && $ufp['status'] === 200 && str_contains($ufp['corpo'], 'Sede em SP <span class="apoio">(fora do mapa)</span>') && str_contains($ufp['corpo'], 'aria-current="true"')
        && str_contains($ufp['corpo'], 'href="/painel/empresa/39726824"') && !str_contains($ufp['corpo'], 'href="/painel/empresa/29962016"'));
    $exe = $req('/painel/mapa?camada=execucao&municipio=3302403', null, $cookie);
    $htmls[] = $exe['corpo'];
    $checa('mapa execução: o contrato localizado pela unidade aparece com link para o contrato e a precisão; a incerteza diz quantos ficaram sem local', str_contains($exe['corpo'], 'href="/painel/contrato?chave=')
        && str_contains($exe['corpo'], 'da unidade contratante') && str_contains($exe['corpo'], 'sem local') && str_contains($exe['corpo'], 'pelo texto do objeto'));
    $lg = $req('/painel/mapa?camada=longe', null, $cookie);
    $checa('mapa longe: tem linhas entre municípios e a ressalva de que é contexto', str_contains($lg['corpo'], '<line class="liga') && str_contains($lg['corpo'], 'não entra no score'));
    $inv = $req('/painel/mapa?camada=xx&municipio=999', null, $cookie);
    $checa('mapa: camada e município inválidos caem na camada padrão, sem município escolhido', $inv['status'] === 200 && str_contains($inv['corpo'], 'Onde ficam as sedes') && !str_contains($inv['corpo'], 'mun--sel'));
    $checa('visão geral: mapa sob demanda, sem mapa compacto na abertura, e o menu tem Mapa',
        !str_contains($g['corpo'], '<svg class="mapa-svg"') && !str_contains($g['corpo'], 'sedes-rj-t')
        && str_contains($g['corpo'], 'href="/painel/mapa"') && str_contains($g['corpo'], '>Mapa</a>'));
    $checa('visão geral: 3 cartões factuais, sem classes de risco nem linha secundária de falsos positivos',
        substr_count($g['corpo'], '<article class="painel numero">') === 3 && str_contains($g['corpo'], 'Empresas avaliadas com CNPJ')
        && str_contains($g['corpo'], 'Contratos avaliados') && str_contains($g['corpo'], 'Empresas com sanção vigente')
        && !str_contains($g['corpo'], 'numero--alto') && !str_contains($g['corpo'], 'numero--medio')
        && !str_contains($g['corpo'], 'numero--contrato') && !str_contains($g['corpo'], '<ul class="numeros-sec"'));
    $checa('visão geral: sem as duas colunas de rankings, filas-resumo ou barras de fatores na abertura',
        !str_contains($g['corpo'], 'corpo__principal') && !str_contains($g['corpo'], 'corpo__lateral')
        && !str_contains($g['corpo'], 'fila--resumo') && !str_contains($g['corpo'], 'class="fila__pos"')
        && !str_contains($g['corpo'], 'class="trilho"') && !str_contains($g['corpo'], '<ol class="barras">'));
    // Peças puras: chips (3 + "+N"), tabela do mapa (12 linhas, resto em details, barra por classe) e lista sem município escolhido.
    require_once $alvo . '/app/Views/painel/_pecas.php'; require_once $alvo . '/app/Views/painel/_mapa.php';
    $pesosT = ['a' => [10, 'Sanção vigente'], 'b' => [0, 'Contexto, não soma pontos: valor alto'], 'c' => [5, 'Sócio em comum'], 'd' => [0, 'Contexto, não soma pontos: rescisão']];
    $lf = pn_lista_fatores(['fatores' => ['a' => 1, 'b' => 1, 'c' => 1, 'd' => 1]], $pesosT);
    $checa('fila: fatores em lista (um li cada, ordem mantida, sem " · "), contexto num grupo com o rótulo uma vez só',
        substr_count($lf, '<li>') === 4 && !str_contains($lf, ' · ') && substr_count($lf, 'Contexto, não soma pontos:') === 1
        && strpos($lf, 'Sanção vigente') < strpos($lf, 'Sócio em comum') && strpos($lf, 'Sócio em comum') < strpos($lf, 'fila__contexto')
        && str_contains($lf, '<li>valor alto</li>') && pn_lista_fatores(['fatores' => []], $pesosT) === '<span class="apoio">Nenhum fator ativo</span>');
    $it = ['fatores' => ['a' => 'x', 'b' => 'x', 'c' => 'x', 'd' => 'x', 'e' => 'x']];
    $ps = array_fill_keys(['a', 'b', 'c', 'd', 'e'], [1, 'F']);
    $chips = pn_chips($it, $ps);
    $pt = array_map(static fn ($i) => ['ibge' => 3300000 + $i, 'nome' => 'Mun ' . $i, 'regiao' => 'R', 'alto' => 1, 'medio' => 0, 'baixo' => 0, 'n' => 20 - $i], range(0, 14));
    $tab = pn_mapa_tabela(['camada' => 'sedes', 'niveis' => ['alto', 'medio'], 'pontos' => $pt]);
    $checa('peças: etiquetas mostram 3 e "+2"; tabela do mapa tem 12 linhas e "Ver os outros 3 municípios" com cabeçalho repetido e barra .fatia-N',
        substr_count($chips, 'class="chip"') === 3 && str_contains($chips, '+2') && substr_count($tab, '<tr><th scope="row">') === 15 && str_contains($tab, '<summary>Ver os outros 3 municípios</summary>')
        && substr_count($tab, '<thead>') === 2 && preg_match('~^.*?<details~s', $tab, $antes) && substr_count($antes[0], '<tr><th scope="row">') === 12 && str_contains($tab, 'tabela__barra fatia-20')
        && pn_mapa_lista(['selecionado' => null]) === '');
    $checa('mapa: "Como ler" é details fechado; sem município há a dica e nenhum painel "Município escolhido"; com município o painel aparece e a dica some; incerteza em etiquetas',
        str_contains($sed['corpo'], '<details class="painel painel--nota como-ler"><summary>Como ler este mapa') && !str_contains($sed['corpo'], 'como-ler" open') && str_contains($sed['corpo'], 'class="aviso dica"')
        && !str_contains($sed['corpo'], 'Município escolhido') && !str_contains($sed['corpo'], 'id="municipio"') && str_contains($sed['corpo'], 'tabela__barra fatia-')
        && str_contains($mun['corpo'], 'id="municipio"') && !str_contains($mun['corpo'], 'class="aviso dica"') && str_contains($sed['corpo'], '<p class="chips"><a class="chip" href="/painel/mapa?camada=sedes&amp;uf=SP#municipio">Sede em SP: <strong>'));

    // Etiquetas que se explicam (18/12/2026): só texto e apresentação; cada rótulo diz o que é e quem é sem hover nem legenda.
    require_once $alvo . '/app/Views/painel/_orgaos.php';
    $etq = pn_grafo_empresa(...$grFx(), ...['gm']);
    $checa('etiquetas do grafo: sanção com tipo e "vigente"/"não vigente" (sem "antiga"), centro com o nível, órgão com "N contratos ou atas", vinculada com o tipo do vínculo embaixo',
        str_contains($etq, '>Suspensão</text>') && str_contains($etq, '>vigente</text>') && str_contains($etq, '>não vigente</text>') && !str_contains($etq, 'Sanção antiga') && !str_contains($etq, '>Sanção vigente<')
        && str_contains($etq, '>risco alto</text>') && str_contains($etq, '>3 contratos ou atas</text>') && str_contains($etq, '>1 contrato ou ata</text>')
        && str_contains($etq, '>sócio em comum</text>') && str_contains($etq, '>mesmo endereço · mesmo telefone</text>')
        && !str_contains($etq, '>sócio em comum</text></g>') && str_contains($etq, '<title>Sócio em comum</title></line>'));
    $etqSigla = pn_grafo_empresa(['raiz' => '1', 'nome' => 'SEM NIVEL', 'nivel' => null], [], [], [], ['de-do' => 2]);
    $checa('etiquetas do grafo: órgão sem sigla usa o nome (nunca "?"); sem nível não há segunda linha no centro; sócio é círculo vazado; legenda em dois grupos antes do desenho',
        !str_contains($etqSigla, '>?</text>') && str_contains($etqSigla, '>De do</text>') && !str_contains($etqSigla, '>risco ') && str_contains($etq, 'g-forma g-socio') && preg_match('#\.g-socio\s*\{[^}]*fill:\s*var\(--painel\)#', $css2['corpo']) === 1
        && str_contains(pn_grafo_legenda(), 'Empresas — a forma indica o risco') && str_contains(pn_grafo_legenda(), 'Outros elementos') && str_contains(pn_grafo_legenda(), '+N: mais itens do mesmo tipo')
        && strpos($emp['corpo'], 'grafo-legenda-grupos') < strpos($emp['corpo'], '<svg class="grafo-svg"'));
    $etqBen = pn_grafo_empresa(...$grFx(), ...['gm', [], false, [], [['rotulo' => 'Lei X', 'fonte' => 'SEFAZ-RJ'], ['rotulo' => 'Incentivo CPPDE', 'fonte' => 'CODIN/CPPDE']]]);
    $checa('etiquetas do grafo: benefício diz a fonte; candidato diz "candidato a <cargo>, <ano>"', str_contains($etqBen, '>benefício · SEFAZ</text>') && str_contains($etqBen, '>incentivo · CODIN</text>') && str_contains($comCand, '>candidato a deputado estadual, 2022</text>'));
    $etqPasta = ['nome' => 'Pasta Ficticia', 'eixos' => array_map(static fn () => ['pct' => 60], Empresas::EIXOS_ORGAO)];
    $etqRadar = pn_radar_svg($etqPasta, array_map(static fn () => ['pct' => 50], Empresas::EIXOS_ORGAO));
    $checa('radar: eixos por extenso ("Concentração nos 5 maiores fornecedores", "Empresa de risco alto ou médio") e legenda em HTML (escala, área cheia, tracejado)',
        str_contains($etqRadar, '>Concentração nos<tspan') && str_contains($etqRadar, '>5 maiores fornecedores</tspan>') && str_contains($etqRadar, '>alto ou médio</tspan>')
        && str_contains(pn_radar_legenda(), 'percentil entre as pastas') && str_contains(pn_radar_legenda(), 'área cheia: esta pasta') && str_contains(pn_radar_legenda(), 'tracejado: mediana das pastas'));
    $checa('mapa: nomes dos maiores municípios no desenho, unidade na legenda de tamanho, item "contorno claro", nota de "Região imediata" visível',
        str_contains($sed['corpo'], '<text class="mapa-rot"') && str_contains($sed['corpo'], '1 empresa</li>') && str_contains($sed['corpo'], 'contorno claro: nenhuma empresa com indício neste município')
        && str_contains($sed['corpo'], 'Região imediata: agrupamento de municípios vizinhos do IBGE'));
    $fxp = $req('/painel/fluxos', null, $cookie)['corpo'];
    $checa('fluxos: cabeçalhos por extenso, anos reais nas colunas, "Sem ano anterior" no lugar de "sem base", limiar de "estável" no texto',
        str_contains($fxp, 'Fatia da unidade') && str_contains($fxp, 'Variação (pontos percentuais, p.p.)') && preg_match('#Participação em 20\d\d</th><th>Participação em 20\d\d</th>#', $fxp) === 1
        && str_contains($fxp, 'Sem ano anterior') && !preg_match('#sem base#i', $fxp) && str_contains($fxp, 'até 0,05 p.p.'));

    // Aba Órgãos.
    $proibidas = '/mandato|governador|governo de|risco do órgão|órgão suspeito/iu';
    $oa = $req('/painel/orgaos', null, $cookie);
    $htmls[] = $oa['corpo'];
    $aviso = 'Mostra com quem a pasta contrata e em que condições, segundo os dados públicos. Não avalia a gestão do órgão nem prova irregularidade; serve para orientar a verificação.';
    $checa('órgãos: 200, título, aviso fixo, seletor de período (só blocos com contrato), tabela com cabeçalho scope, rolagem com tabindex e aria-label, as duas pastas em link e barras .fatia-N',
        $oa['status'] === 200 && str_contains($oa['corpo'], 'Órgãos: exposição a fornecedores com indício') && str_contains($oa['corpo'], $aviso) && str_contains($oa['corpo'], 'aria-label="Período"')
        && str_contains($oa['corpo'], '>Todo o período<') && str_contains($oa['corpo'], '>2019–2022<') && str_contains($oa['corpo'], '>2023–2026<') && !str_contains($oa['corpo'], '2015–2018')
        && str_contains($oa['corpo'], '<th scope="col"') && str_contains($oa['corpo'], 'tabindex="0" role="region" aria-label="Exposição por pasta') && str_contains($oa['corpo'], 'href="/painel/orgao/fundacao-aurora"')
        && str_contains($oa['corpo'], 'href="/painel/orgao/instituto-boreal"') && preg_match('~tabela__barra fatia-\d+~', $oa['corpo']) === 1 && str_contains($oa['corpo'], 'Amostra pequena (menos de 30 contratos)') && str_contains($oa['corpo'], 'aria-current="page"'));
    $ordA = strpos($oa['corpo'], '/painel/orgao/fundacao-aurora'); $ordB = strpos($oa['corpo'], '/painel/orgao/instituto-boreal');
    $oc = $req('/painel/orgaos?ordem=contratos', null, $cookie); $ox = $req('/painel/orgaos?ordem=xx&periodo=1999-2002', null, $cookie); $oi = $req('/painel/orgaos?ordem=indicio', null, $cookie);
    $checa('órgãos: ordem padrão pela sanção na assinatura (A, com 5, antes de B, com 2); ordem e período inválidos caem no padrão; ordem válida marca a aba certa',
        $ordA < $ordB && preg_match('~<a href="/painel/orgaos\?ordem=sancao" aria-current="page">~', $ox['corpo']) === 1 && preg_match('~<a href="/painel/orgaos"[^>]*aria-current="page">Todo o período~', $ox['corpo']) === 1
        && preg_match('~<a href="/painel/orgaos\?ordem=contratos" aria-current="page">~', $oc['corpo']) === 1 && preg_match('~<a href="/painel/orgaos\?ordem=indicio" aria-current="page">~', $oi['corpo']) === 1);
    $o20 = $req('/painel/orgaos?periodo=2019-2022&ordem=indicio', null, $cookie);
    $o24 = $req('/painel/orgaos?periodo=2023-2026', null, $cookie);
    $htmls[] = $o20['corpo']; $htmls[] = $o24['corpo'];
    $checa('órgãos: o período filtra e o corte de 30 vale dentro dele; a ordenação e os links da pasta preservam o período',
        str_contains($o20['corpo'], 'href="/painel/orgao/fundacao-aurora?periodo=2019-2022"') && !str_contains($o20['corpo'], 'instituto-boreal') && str_contains($o20['corpo'], 'href="/painel/orgaos?ordem=sancao&amp;periodo=2019-2022"')
        && str_contains($o24['corpo'], 'href="/painel/orgao/instituto-boreal?periodo=2023-2026"') && !str_contains($o24['corpo'], 'fundacao-aurora')
        && preg_match('~<a href="/painel/orgaos\?ordem=indicio&amp;periodo=2019-2022" aria-current="page">~', $o20['corpo']) === 1 && str_contains($o20['corpo'], 'href="/painel/orgaos?ordem=indicio"'));
    $fa = $req('/painel/orgao/fundacao-aurora', null, $cookie);
    $htmls[] = $fa['corpo'];
    $checa('ficha: aviso, três números, radar SVG com title e desc, tabela alternativa com percentil e mediana, fornecedores com link, sancionados com "ver todos" e fatores com link filtrado',
        $fa['status'] === 200 && str_contains($fa['corpo'], $aviso) && str_contains($fa['corpo'], 'contratos avaliados') && str_contains($fa['corpo'], '<svg class="radar"') && str_contains($fa['corpo'], '<title id="radar-t">')
        && str_contains($fa['corpo'], '<desc id="radar-d">') && substr_count($fa['corpo'], 'class="radar-eixo"') === 5 && str_contains($fa['corpo'], 'radar-mediana') && str_contains($fa['corpo'], 'radar-pasta')
        && str_contains($fa['corpo'], 'Mediana das pastas') && str_contains($fa['corpo'], 'Percentil (100 = maior exposição entre as ') && str_contains($fa['corpo'], '16,1% (5 de 31)') && str_contains($fa['corpo'], 'href="/painel/empresa/11222333"')
        && str_contains($fa['corpo'], 'Fornecedores mais frequentes') && str_contains($fa['corpo'], 'href="/painel/contrato?chave=') && str_contains($fa['corpo'], 'href="/painel/contratos?orgao=fundacao-aurora&amp;fator=sancionada_na_assinatura"')
        && str_contains($fa['corpo'], 'Fatores mais frequentes nos contratos desta pasta') && str_contains($fa['corpo'], 'orgao=fundacao-aurora&amp;fator='));
    $checa('movimento: radar e barras da ficha usam os marcadores e preservam geometria SVG', str_contains($fa['corpo'], 'data-lupa-motion="radar"') && str_contains($fa['corpo'], 'data-lupa-motion="barras"') && str_contains($fa['corpo'], 'class="radar-pasta" pathLength="1" points=') && str_contains($fa['corpo'], '/assets/js/dashboard-motion.js'));
    $fl = $req('/painel/contratos?orgao=fundacao-aurora&fator=sancionada_na_assinatura', null, $cookie);
    $checa('ficha: o link "ver todos" abre a lista de contratos já filtrada pela pasta e pelo fator (5 contratos)', $fl['status'] === 200 && str_contains($fl['corpo'], 'Contratos <span class="apoio">(5)</span>'));
    preg_match('~id="o-tempo">.*?</section>~s', $fa['corpo'], $tempo);
    $checa('ficha: "Ao longo do tempo" tem só os períodos com contrato da pasta, com termômetro, % com indício, n e a amostra marcada',
        ($tempo[0] ?? '') !== '' && str_contains($tempo[0], 'periodo=2019-2022') && !str_contains($tempo[0], 'periodo=2023-2026') && str_contains($tempo[0], 'Suficiente') && str_contains($tempo[0], '16,1% (5 de 31)')
        && substr_count($tempo[0], 'tabela__barra fatia-') === 2 && !str_contains($tempo[0], '<svg'));
    $fp2 = $req('/painel/orgao/fundacao-aurora?periodo=2023-2026', null, $cookie);
    $fp3 = $req('/painel/orgao/fundacao-aurora?periodo=2019-2022', null, $cookie);
    $htmls[] = $fp2['corpo']; $htmls[] = $fp3['corpo'];
    $checa('ficha: período sem contrato da pasta avisa e não desenha radar; período com contrato mostra o radar e o seletor preserva a chave',
        $fp2['status'] === 200 && str_contains($fp2['corpo'], 'não tem contrato avaliado neste período') && !str_contains($fp2['corpo'], '<svg class="radar"') && str_contains($fp3['corpo'], '<svg class="radar"')
        && str_contains($fp3['corpo'], 'href="/painel/orgao/fundacao-aurora"') && str_contains($fp3['corpo'], 'href="/painel/orgaos?periodo=2019-2022"'));
    $fs = $req('/painel/orgao/secretaria-de-estado-de-saude', null, $cookie);
    $htmls[] = $fs['corpo'];
    $checa('ficha de amostra pequena: nota, tabela dos eixos sem percentil e sem radar', $fs['status'] === 200 && str_contains($fs['corpo'], 'Amostra pequena: esta pasta tem menos de 30 contratos') && !str_contains($fs['corpo'], '<svg class="radar"')
        && str_contains($fs['corpo'], 'Os cinco eixos, em texto') && !str_contains($fs['corpo'], '>Percentil<'));
    $f404 = $req('/painel/orgao/nao-existe-esta-pasta', null, $cookie);
    $f404b = $req('/painel/orgao/Maiuscula_Invalida', null, $cookie);
    $checa('ficha: chave desconhecida ou malformada dá 404 do painel; sem sessão, 403', $f404['status'] === 404 && str_contains($f404['corpo'], 'Página não encontrada') && $f404b['status'] === 404
        && $req('/painel/orgaos')['status'] === 403 && $req('/painel/orgao/fundacao-aurora')['status'] === 403);
    $g2 = $req('/painel/', null, $cookie);
    $checa('visão geral: panorama factual não reintroduz cartão de Órgãos ou recorte de maior exposição',
        !str_contains($g2['corpo'], '>Órgãos</h2>') && !str_contains($g2['corpo'], 'Ver todos os órgãos')
        && !preg_match('~\d+,\d% \(\d+ de \d+\)~', $g2['corpo']) && str_contains($g2['corpo'], 'href="/painel/orgaos"'));
    $todos = $oa['corpo'] . $oc['corpo'] . $o20['corpo'] . $o24['corpo'] . $fa['corpo'] . $fp2['corpo'] . $fp3['corpo'] . $fs['corpo'] . $g2['corpo'];
    $checa('órgãos: nenhuma página usa as palavras proibidas ("mandato", "governador", "governo de", "risco do órgão", "órgão suspeito")', preg_match($proibidas, $todos) === 0);
    $checa('órgãos: menu com a aba Órgãos marcada na lista e na ficha', preg_match('~<a href="/painel/orgaos" aria-current="page">Órgãos~', $oa['corpo']) === 1 && preg_match('~<a href="/painel/orgaos" aria-current="page">Órgãos~', $fa['corpo']) === 1);

    // Triagem de denúncia (A1, A2, A4): busca no acervo todo, busca por processo e o bloco "O que esta ficha não mostra".
    // Fixtures do próprio bloco, apagadas ao fim: uma empresa só no Diário e sem fator (no processo SEI-991001/000000/2020 da ZETA) e uma só no SIGA.
    $pdo->exec("DELETE FROM contratacao_empresa WHERE nome = 'LIMPEZA CLARA LTDA'"); $pdo->exec("DELETE FROM contratacao_instrumento WHERE ato_id = 'org-a-0' AND ordem = 1"); $pdo->exec('DELETE FROM siga_contrato WHERE codigo IN (98101, 98102)');
    $pdo->exec("INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,rescisao) SELECT ato_id,1,tipo,'T0b/2020-a',instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,0 FROM contratacao_instrumento WHERE ato_id = 'org-a-0' AND ordem = 0");
    $pdo->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES ('org-a-0','instrumento',1,'contratada','LIMPEZA CLARA LTDA','limpeza clara ltda','45723174000110','texto')");
    $pdo->exec("INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao) VALUES "
        . "(98101,'SEI-98/101/2025','981012025','SIGA SOZINHA SA','siga sozinha sa','45999888000177',1000,'SES','2025-03-01'),(98102,'SEI-98/102/2025','981022025','PESSOA FISICA TESTE','pessoa fisica teste','12345678901',1000,'SES','2025-03-01')");
    $t0 = microtime(true);
    $bNome = $req('/painel/empresas?q=' . rawurlencode('limpéza clara'), null, $cookie);
    $tNome = microtime(true) - $t0; $t0 = microtime(true);
    $bCnpj = $req('/painel/empresas?q=' . rawurlencode('45.723.174/0001-10'), null, $cookie);
    $tCnpj = microtime(true) - $t0;
    $bNada = $req('/painel/empresas?q=' . rawurlencode('qqwwzz inexistente'), null, $cookie);
    $bSiga = $req('/painel/empresas?q=' . rawurlencode('siga sozinha'), null, $cookie);
    $bPf = $req('/painel/empresas?q=' . rawurlencode('pessoa fisica teste'), null, $cookie);
    $bFila = $req('/painel/empresas?q=zeta', null, $cookie);
    array_push($htmls, $bNome['corpo'], $bCnpj['corpo'], $bNada['corpo'], $bSiga['corpo'], $bFila['corpo']);
    $filaDe = static fn (string $c): string => explode('No acervo, sem indício na fila', $c)[0];
    $checa('A1: busca por nome (sem acento) de empresa no acervo e sem fator: seção "No acervo", link para o painel, fora da fila',
        $bNome['status'] === 200 && str_contains($bNome['corpo'], 'No acervo, sem indício na fila (1)') && str_contains($bNome['corpo'], 'href="/painel/empresa/45723174"')
        && str_contains($bNome['corpo'], '45.723.174/0001-10') && !str_contains($filaDe($bNome['corpo']), 'LIMPEZA CLARA') && str_contains($bNome['corpo'], 'Nenhuma empresa na fila de risco com estes filtros.')
        && str_contains($bNome['corpo'], 'Os filtros de nível, órgão e fator não se aplicam aqui.'));
    $checa('A1: busca pelo CNPJ (só dígitos ou formatado) de empresa fora da fila aparece na seção',
        str_contains($bCnpj['corpo'], 'No acervo, sem indício na fila (1)') && str_contains($bCnpj['corpo'], 'LIMPEZA CLARA LTDA')
        && str_contains($req('/painel/empresas?q=45723174', null, $cookie)['corpo'], 'href="/painel/empresa/45723174"'));
    $checa('A1: termo inexistente: a mensagem de fora do acervo, sem a seção', $bNada['status'] === 200 && str_contains($bNada['corpo'], 'Nenhum nome igual no acervo')
        && str_contains($bNada['corpo'], 'SIGA') && !str_contains($bNada['corpo'], 'No acervo, sem indício na fila'));
    $checa('A1: empresa da fila continua só na fila (não repete no acervo)', $bFila['status'] === 200 && str_contains($bFila['corpo'], 'ZETA') && !str_contains($bFila['corpo'], 'No acervo, sem indício na fila'));
    $checa('A1: empresa só no SIGA aparece como "só no SIGA"; CPF (11 dígitos) do SIGA nunca aparece', str_contains($bSiga['corpo'], 'SIGA SOZINHA SA') && str_contains($bSiga['corpo'], 'só no SIGA')
        && !str_contains($bPf['corpo'], 'PESSOA FISICA TESTE') && !str_contains($bPf['corpo'], '12345678901') && str_contains($bPf['corpo'], 'Nenhum nome igual no acervo'));
    $bCurta = $req('/painel/empresas?q=li', null, $cookie)['corpo'];
    $checa('A1: busca por texto curto (2 letras) não varre o acervo nem diz "fora do acervo"', !str_contains($bCurta, 'No acervo, sem indício na fila')
        && !str_contains($bCurta, 'Nenhum nome igual no acervo'));
    // Empresa da fila escondida só pelo filtro de nível: nunca "fora do acervo" (achado na revisão, 27/11/2026).
    $checa('A1: empresa da fila fora do filtro de nível não vira "fora do acervo"', !str_contains($filtradas[0]['corpo'], 'Nenhum nome igual no acervo')
        && !str_contains($req('/painel/empresas?fator=condenada_lei_12846&q=zeta', null, $cookie)['corpo'], 'Nenhum nome igual no acervo'));

    $sSiga = $req('/painel/empresa/45999888', null, $cookie);
    $s404 = $req('/painel/empresa/12121212', null, $cookie);
    $sDiario = $req('/painel/empresa/45723174', null, $cookie);
    array_push($htmls, $sSiga['corpo'], $s404['corpo'], $sDiario['corpo']);
    $checa('A1: ficha de empresa só no SIGA e sem fator: 200, seção do SIGA, selo, nome do SIGA, sem aviso de PHP',
        $sSiga['status'] === 200 && str_contains($sSiga['corpo'], 'Contratos no Portal de Compras (SIGA)') && str_contains($sSiga['corpo'], 'só no SIGA') && str_contains($sSiga['corpo'], 'SIGA SOZINHA SA')
        && str_contains($sSiga['corpo'], '45.999.888/0001-77') && str_contains($sSiga['corpo'], 'Nenhum indício encontrado') && !preg_match('/Warning|Notice|Deprecated|Fatal/', $sSiga['corpo']));
    $checa('A1: raiz que não está em lugar nenhum dá 404 com a mensagem nova', $s404['status'] === 404 && str_contains($s404['corpo'], 'Diário a partir de 2019') && str_contains($s404['corpo'], 'nunca tenha contratado'));
    $checa('A1: ficha de empresa só no Diário e sem fator abre, sem a seção do SIGA', $sDiario['status'] === 200 && str_contains($sDiario['corpo'], 'LIMPEZA CLARA LTDA') && !str_contains($sDiario['corpo'], 'Contratos no Portal de Compras (SIGA)')
        && !preg_match('/Warning|Notice|Deprecated|Fatal/', $sDiario['corpo']));

    $pr = $req('/painel/empresas?processo=' . rawurlencode('SEI-991001/000000/2020'), null, $cookie);
    $prCurto = $req('/painel/empresas?processo=123', null, $cookie);
    $prVazio = $req('/painel/empresas?processo=' . rawurlencode('SEI-880000/000000/2030'), null, $cookie);
    $prSiga = $req('/painel/empresas?processo=' . rawurlencode('SEI-98/101/2025'), null, $cookie);
    array_push($htmls, $pr['corpo'], $prCurto['corpo'], $prVazio['corpo'], $prSiga['corpo']);
    $checa('A2: processo das fixtures: nome, CNPJ, link do painel, publicação e nível (ou "sem indício na fila"); não mostra a fila',
        $pr['status'] === 200 && str_contains($pr['corpo'], 'SEI-991001/000000/2020') && str_contains($pr['corpo'], 'No Diário (') && str_contains($pr['corpo'], 'LIMPEZA CLARA LTDA')
        && str_contains($pr['corpo'], 'href="/painel/empresa/45723174"') && str_contains($pr['corpo'], '45.723.174/0001-10') && str_contains($pr['corpo'], 'sem indício na fila')
        && str_contains($pr['corpo'], 'href="/ato/org-a-0"') && str_contains($pr['corpo'], 'ZETA LTDA') && str_contains($pr['corpo'], 'name="termo"') && str_contains($pr['corpo'], 'value="SEI-991001/000000/2020"') && !str_contains($pr['corpo'], 'name="processo"') && str_contains($pr['corpo'], 'href="/painel/empresas">Limpar')
        && !str_contains($pr['corpo'], 'aria-label="Fila de empresas"'));
    $checa('A2: processo com menos de 8 dígitos pede o número completo', $prCurto['status'] === 200 && str_contains($prCurto['corpo'], 'pelo menos 8 dígitos'));
    $checa('A2: processo sem ninguém: a mensagem dos dois acervos', str_contains($prVazio['corpo'], 'Nenhuma empresa neste processo no Diário (contratos e licitações a partir de 2019) nem no SIGA.'));
    $checa('A2: processo no SIGA: seção do SIGA com link para o painel; nunca CPF', str_contains($prSiga['corpo'], 'No Portal de Compras (SIGA) (1)') && str_contains($prSiga['corpo'], 'href="/painel/empresa/45999888"')
        && !str_contains($prSiga['corpo'], '12345678901'));
    $caminhosBusca = implode("\n", $pdo->query("SELECT caminho FROM painel_acesso_log")->fetchAll(PDO::FETCH_COLUMN));
    $checa('A2: o log nunca guarda o termo de busca (q) nem o processo', !str_contains($caminhosBusca, 'processo') && !str_contains($caminhosBusca, 'limp') && !str_contains($caminhosBusca, '991001')
        && !str_contains($caminhosBusca, 'q=') && !str_contains($caminhosBusca, '45723174000110') && !str_contains($caminhosBusca, '123'));

    $checa('A4: a ficha traz "O que esta ficha não mostra", "Para a triagem" e o link âncora perto do topo',
        str_contains($sDiario['corpo'], '<h2 id="c-nao" tabindex="-1">O que esta ficha não mostra</h2>') && str_contains($sDiario['corpo'], '<strong>Para a triagem:</strong>') && str_contains($sDiario['corpo'], 'href="#c-nao"')
        && str_contains($sSiga['corpo'], 'Para a triagem') && strpos($sDiario['corpo'], 'href="#c-nao"') < strpos($sDiario['corpo'], 'id="c-nao"') && str_contains($sDiario['corpo'], 'Empenhos e pagamentos (SIAFE-Rio)'));
    // Bateria de denúncias (27/11/2026): contratos do SIGA ao lado dos do Diário, palavras em qualquer ordem, "você quis dizer" e razão social com alerta.
    // Fixtures próprias (raízes 46100200 e 46100300), apagadas ao fim, com o cache do score limpo antes e depois.
    $apagaBateria = static function () use ($pdo, $limparCache): void {
        $pdo->exec("DELETE FROM contratacao_empresa WHERE cnpj IN ('46100200000150', '46100300000140')");
        $pdo->exec('DELETE FROM siga_contrato WHERE codigo IN (98201, 98202)');
        $pdo->exec("DELETE FROM empresa_receita WHERE raiz = '46100300'");
        $limparCache();
    };
    $apagaBateria();
    $pdo->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES "
        . "('org-a-0','instrumento',5,'contratada','EVOLUÇÃO COMÉRCIO E DISTRIBUIDORA LTDA','evolucao comercio e distribuidora ltda','46100200000150','texto'),"
        . "('org-a-0','instrumento',6,'contratada','CONSTRUTORA ZYNDOMAR LTDA','construtora zyndomar ltda','46100300000140','texto')");
    $pdo->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,razao_social) VALUES ('46100300','2010-01-01','Ativa','RJ','2026-10','CONSTRUTORA ZYNDOMAR LTDA - EM RECUPERACAO JUDICIAL')");
    $pdo->exec("INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao) VALUES "
        . "(98201,'SEI-98/201/2025','982012025','CONSTRUTORA ZYNDOMAR LTDA','construtora zyndomar ltda','46100300000140',1000,'DETRAN-RJ TESTE','2025-03-01'),"
        . "(98202,'SEI-98/202/2025','982022025','PESSOA FISICA ZYNDOMAR','pessoa fisica zyndomar','46100300901',1000,'CPF-ORGAO','2025-03-01')");
    $bFicha = $req('/painel/empresa/46100300', null, $cookie);
    $bOrdem = $req('/painel/empresas?q=' . rawurlencode('distribuidora evolucao'), null, $cookie);
    $bConect = $req('/painel/empresas?q=' . rawurlencode('Evolução e Distribuidora Ltda'), null, $cookie);
    $bFilaOrdem = $req('/painel/empresas?q=' . rawurlencode('digital omega'), null, $cookie);
    $t0 = microtime(true);
    $bTypo = $req('/painel/empresas?q=zindomar', null, $cookie);
    $tTypo1 = microtime(true) - $t0; $t0 = microtime(true);
    $req('/painel/empresas?q=zindomar', null, $cookie);
    $tTypo2 = microtime(true) - $t0;
    array_push($htmls, $bFicha['corpo'], $bOrdem['corpo'], $bTypo['corpo']);
    $checa('B1: ficha com Diário E SIGA mostra a seção do SIGA com a unidade e o processo, o aviso de sobreposição e sem o selo "só no SIGA"',
        $bFicha['status'] === 200 && str_contains($bFicha['corpo'], 'Contratos no Portal de Compras (SIGA)') && str_contains($bFicha['corpo'], 'DETRAN-RJ TESTE')
        && str_contains($bFicha['corpo'], 'processo SEI-98/201/2025') && str_contains($bFicha['corpo'], 'podem se sobrepor') && !str_contains($bFicha['corpo'], 'só no SIGA')
        && !str_contains($bFicha['corpo'], 'CPF-ORGAO'));
    $checa('B2: palavras fora de ordem acham no acervo, e conectivos (e, ltda) não atrapalham', str_contains($bOrdem['corpo'], 'href="/painel/empresa/46100200"')
        && str_contains($bConect['corpo'], 'href="/painel/empresa/46100200"') && !str_contains($bOrdem['corpo'], 'Você quis dizer'));
    $checa('B2: palavras fora de ordem acham também na fila', str_contains($bFilaOrdem['corpo'], 'OMEGA DIGITAL') && str_contains($bFilaOrdem['corpo'], 'href="/painel/empresa/'));
    $checa('B2: erro de digitação traz "Você quis dizer" com link da ficha e não afirma ausência do acervo',
        $bTypo['status'] === 200 && str_contains($bTypo['corpo'], 'Você quis dizer') && str_contains($bTypo['corpo'], 'href="/painel/empresa/46100300"')
        && str_contains($bTypo['corpo'], 'CONSTRUTORA ZYNDOMAR LTDA') && str_contains($bTypo['corpo'], 'Nenhum nome igual no acervo')
        && !str_contains($bTypo['corpo'], 'Nenhuma empresa com este nome'));
    $checa('B2: termo sem parecido não traz sugestão', !str_contains($bNada['corpo'], 'Você quis dizer'));
    $checa('B3: razão social "EM RECUPERACAO JUDICIAL" mostra o selo no topo; ficha comum não mostra',
        str_contains($bFicha['corpo'], 'consta na razão social da Receita') && str_contains($bFicha['corpo'], 'EM RECUPERACAO JUDICIAL</span>')
        && !str_contains($sDiario['corpo'], 'consta na razão social da Receita'));
    $apagaBateria();
    fwrite(STDERR, sprintf("tempo sugestão: 1ª %.2fs (monta o cache), 2ª %.2fs\n", $tTypo1, $tTypo2));
    $pdo->exec("DELETE FROM contratacao_empresa WHERE nome = 'LIMPEZA CLARA LTDA'"); $pdo->exec("DELETE FROM contratacao_instrumento WHERE ato_id = 'org-a-0' AND ordem = 1"); $pdo->exec('DELETE FROM siga_contrato WHERE codigo IN (98101, 98102)'); $limparCache();
    fwrite(STDERR, sprintf("tempo busca nome %.2fs, busca CNPJ %.2fs\n", $tNome, $tCnpj));

    // Rodada 2 da bateria (27/11/2026): siglas na busca por nome, termo inteiro primeiro, sanção de empresa fora do acervo e resumo de órgãos na ficha.
    // Fixtures próprias (raízes 461005 a 461009 e contratos SIGA 983xx), apagadas ao fim, com o cache do score limpo antes e depois.
    $apagaR2 = static function () use ($pdo, $limparCache): void {
        $pdo->exec("DELETE FROM contratacao_empresa WHERE cnpj IN ('46100500000130', '46100600000120', '46100700000110', '46101000000100')");
        $pdo->exec("DELETE FROM sancao_federal WHERE orgao = 'ORGAO TESTE FED'");
        $pdo->exec("DELETE FROM siga_sancao WHERE orgao = 'ORGAO TESTE SIGA'");
        $pdo->exec('DELETE FROM siga_contrato WHERE codigo BETWEEN 98300 AND 98330');
        $limparCache();
    };
    $apagaR2();
    $checa('R2.1: sigla toda em maiúsculas (2 a 4 letras) não é descartada; em minúsculas ou mista, é conectivo',
        Empresas::palavrasBusca('DAS Engenharia') === ['das', 'engenharia'] && Empresas::palavrasBusca('das engenharia') === ['engenharia']
        && Empresas::palavrasBusca('Engenharia ME') === ['engenharia', 'me'] && Empresas::palavrasBusca('Engenharia Me') === ['engenharia'] && Empresas::palavrasBusca('de ltda') === ['de ltda']);
    $checa('R2.1: o termo inteiro como trecho vem primeiro, e o resto mantém a ordem',
        Empresas::trechoPrimeiro(['b x', 'a das engenharia', 'c das', 'D DAS ENGENHARIA'], 'DAS Engenharia', static fn ($n) => $n) === ['a das engenharia', 'D DAS ENGENHARIA', 'b x', 'c das']
        && Empresas::trechoPrimeiro(['b', 'a'], '', static fn ($n) => $n) === ['b', 'a']);
    $pdo->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES "
        . "('org-a-0','instrumento',7,'contratada','DAS ENGENHARIA FORTE LTDA','das engenharia forte ltda','46100500000130','texto'),"
        . "('org-b-0','instrumento',8,'contratada','ENGENHARIA E ASSOCIADOS DAS LTDA','engenharia e associados das ltda','46100600000120','texto'),"
        . "('org-b-0','instrumento',9,'contratada','ENGENHARIA SOLITARIA LTDA','engenharia solitaria ltda','46100700000110','texto')");
    $rDas = $req('/painel/empresas?q=' . rawurlencode('DAS Engenharia'), null, $cookie);
    $rDasMin = $req('/painel/empresas?q=' . rawurlencode('das engenharia'), null, $cookie);
    $pFo = strpos($rDas['corpo'], 'DAS ENGENHARIA FORTE'); $pAs = strpos($rDas['corpo'], 'ENGENHARIA E ASSOCIADOS DAS');
    $checa('R2.1: "DAS Engenharia" acha as duas com DAS e não a que só tem Engenharia; o nome com o trecho exato vem antes, mesmo sendo o mais antigo',
        $rDas['status'] === 200 && $pFo !== false && $pAs !== false && $pFo < $pAs && !str_contains($rDas['corpo'], 'ENGENHARIA SOLITARIA'));
    $checa('R2.1: "das engenharia" em minúsculas trata DAS como conectivo (comportamento de antes)', str_contains($rDasMin['corpo'], 'ENGENHARIA SOLITARIA'));
    // Sanções: J com CEIS vigente (e uma pessoa física de mesmo nome), J do SIGA já vencida, e uma pessoa física sozinha.
    $colF = 'cadastro,codigo,tipo_pessoa,cnpj,cpf_mascarado,nome,nome_normalizado,categoria,inicio,fim,publicacao,orgao,uf,esfera,abrangencia,fundamentacao,processo';
    $pdo->exec("INSERT INTO sancao_federal ($colF) VALUES "
        . "('CEIS','R2-1','J','46100800000110',NULL,'ZZSANCIONADA MODELO LTDA','zzsancionada modelo ltda','Impedimento de Licitar e Contratar','2020-01-01','2099-01-01','2020-01-02','ORGAO TESTE FED','RJ','ESTADUAL','Órgão','Lei 14.133','PROC-FED-1'),"
        . "('CEIS','R2-2','F',NULL,'***123456**','ZZSANCIONADA MODELO LTDA','zzsancionada modelo ltda','Impedimento de Licitar e Contratar','2020-01-01','2099-01-01','2020-01-02','ORGAO TESTE FED','RJ','ESTADUAL','Órgão','Lei 14.133','PROC-PF-1'),"
        . "('CNEP','R2-3','F',NULL,'***654321**','WWPESSOA FISICA SANCIONADA','wwpessoa fisica sancionada','Multa','2020-01-01',NULL,NULL,'ORGAO TESTE FED','RJ','ESTADUAL','Órgão','Lei 12.846','PROC-PF-2')");
    $pdo->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES "
        . "('46100900000100','YYSIGA PUNIDA LTDA','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','SEI-R2/9/2019','2019-03-01','2019-03-01','2019-06-30','Teste','ORGAO TESTE SIGA','Decorrido')");
    $t0 = microtime(true);
    $rSanNome = $req('/painel/empresas?q=' . rawurlencode('zzsancionada modelo'), null, $cookie);
    $tSanNome = microtime(true) - $t0; $t0 = microtime(true);
    $rSanRaiz = $req('/painel/empresas?q=' . rawurlencode('46.100.800/0001-10'), null, $cookie);
    $tSanRaiz = microtime(true) - $t0;
    $rSanSiga = $req('/painel/empresas?q=46100900', null, $cookie);
    $rSanPf = $req('/painel/empresas?q=' . rawurlencode('wwpessoa fisica'), null, $cookie);
    $rFilaZeta = $req('/painel/empresas?q=zeta', null, $cookie);
    array_push($htmls, $rSanNome['corpo'], $rSanSiga['corpo'], $rSanPf['corpo'], $rDas['corpo']);
    $secao = static fn (string $c): string => str_contains($c, 'id="c-sancoes"') ? explode('</section>', explode('id="c-sancoes"', $c)[1])[0] : '';
    $sNome = $secao($rSanNome['corpo']); $sSiga = $secao($rSanSiga['corpo']);
    $checa('R2.2: empresa punida e sem contrato aparece pela busca por nome: CNPJ formatado, CEIS, categoria, órgão, início e fim, vigente hoje, processo',
        $rSanNome['status'] === 200 && str_contains($rSanNome['corpo'], 'Sanções de empresas fora do acervo (1)') && str_contains($sNome, 'ZZSANCIONADA MODELO LTDA')
        && str_contains($sNome, '46.100.800/0001-10') && str_contains($sNome, 'CEIS') && str_contains($sNome, 'Impedimento de Licitar e Contratar')
        && str_contains($sNome, 'ORGAO TESTE FED') && str_contains($sNome, 'de 01/01/2020 a 01/01/2099') && str_contains($sNome, 'vigente hoje')
        && str_contains($sNome, 'PROC-FED-1') && !str_contains($rSanNome['corpo'], 'Nenhum nome igual no acervo') && str_contains($rSanNome['corpo'], 'tem contrato no acervo, mas há sanção registrada'));
    $checa('R2.2: pessoa física de mesmo nome não aparece (nem CPF mascarado nem o processo dela), e a busca só por nome de pessoa física não mostra nada',
        !str_contains($rSanNome['corpo'], '123456') && !str_contains($rSanNome['corpo'], 'PROC-PF-1') && !str_contains($rSanPf['corpo'], 'WWPESSOA') && !str_contains($rSanPf['corpo'], '654321')
        && !str_contains($rSanPf['corpo'], 'c-sancoes') && str_contains($rSanPf['corpo'], 'Nenhum nome igual no acervo'));
    $checa('R2.2: a mesma empresa pela raiz do CNPJ; a do SIGA pela raiz, com "Portal de Compras", enquadramento e "não vigente hoje"',
        str_contains($secao($rSanRaiz['corpo']), 'ZZSANCIONADA MODELO LTDA') && str_contains($rSanSiga['corpo'], 'Sanções de empresas fora do acervo (1)') && str_contains($sSiga, 'YYSIGA PUNIDA LTDA')
        && str_contains($sSiga, 'Portal de Compras') && str_contains($sSiga, 'Suspensão') && str_contains($sSiga, 'não vigente hoje') && str_contains($sSiga, 'SEI-R2/9/2019'));
    $checa('R2.2: empresa que está na fila não repete na seção de sanções', !str_contains($rFilaZeta['corpo'], 'c-sancoes') && str_contains($rFilaZeta['corpo'], 'ZETA'));
    // Mais de 30 linhas: o aviso. 31 sanções a mais da mesma empresa punida.
    $vals = [];
    for ($i = 0; $i < 31; $i++) { $vals[] = "('CEIS','R2-9$i','J','46100800000110',NULL,'ZZSANCIONADA MODELO LTDA','zzsancionada modelo ltda','Multa','2021-01-01','2021-02-01',NULL,'ORGAO TESTE FED','RJ','ESTADUAL','Órgão','x','P$i')"; }
    $pdo->exec("INSERT INTO sancao_federal ($colF) VALUES " . implode(',', $vals));
    $rMuitas = $req('/painel/empresas?q=46100800', null, $cookie);
    $checa('R2.2: mais de 30 sanções: 30 linhas e o aviso com o total', str_contains($rMuitas['corpo'], '(30 de 32)') && str_contains($rMuitas['corpo'], 'Mostrando as 30 primeiras de 32')
        && substr_count($secao($rMuitas['corpo']), '<li>') === 30);
    // Resumo de órgãos na ficha: ZETA (Diário em duas pastas) com contratos do SIGA em DETRAN (2) e em 13 outras unidades, no formato "SIGLA - NOME".
    $vals = ["(98300,'SEI-R2/300','98300','ZETA LTDA','zeta ltda','11222333000181',1,'DETRAN - Departamento de Trânsito do RJ','2025-03-01')",
        "(98301,'SEI-R2/301','98301','ZETA LTDA','zeta ltda','11222333000181',1,'DETRAN - Departamento de Trânsito do RJ','2025-03-02')"];
    $vals[] = "(98329,'SEI-R2/329','98329','PESSOA FISICA ZYNDOMAR','pessoa fisica zyndomar','46100300901',1,'CPF-ORGAO','2025-03-01')";
    $vals[] = "(98330,'SEI-R2/330','98330','CONSTRUTORA ZYNDOMAR LTDA','construtora zyndomar ltda','46100300000140',1,'DETRAN-RJ TESTE','2025-03-01')";
    for ($i = 2; $i < 15; $i++) { $vals[] = sprintf("(983%02d,'SEI-R2/3%02d','983%02d','ZETA LTDA','zeta ltda','11222333000181',1,'UN%02d - Unidade teste %02d','2025-03-03')", $i, $i, $i, $i, $i); }
    $pdo->exec('INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao) VALUES ' . implode(',', $vals));
    $rFichaZ = $req('/painel/empresa/11222333', null, $cookie);
    $rFichaB = $req('/painel/empresa/46100300', null, $cookie);
    array_push($htmls, $rFichaZ['corpo'], $rFichaB['corpo']);
    // Item 3 (27/11/2026): o resumo de órgãos virou a linha "Órgãos contratantes" do bloco "Para a triagem", no topo da ficha.
    $bloco = static fn (string $c): string => str_contains($c, 'id="c-tri"') ? explode('</section>', explode('id="c-tri"', $c)[1])[0] : '';
    $fora = static fn (string $c): string => str_replace($bloco($c), '', $c);
    $resumo = static fn (string $c): string => str_contains($bloco($c), '<dt>Órgãos contratantes</dt>') ? explode('</dd>', explode('<dt>Órgãos contratantes</dt><dd>', $bloco($c))[1])[0] : '';
    $rz = $resumo($rFichaZ['corpo']); $bz = $bloco($rFichaZ['corpo']);
    $checa('R2.3/I3: a ficha traz o bloco "Para a triagem" logo abaixo do cabeçalho, antes de "Score e fatores", com as cinco linhas e a linha do que não mostra',
        $rFichaZ['status'] === 200 && str_contains($rFichaZ['corpo'], '<section class="painel triagem" aria-labelledby="c-tri"><h2 id="c-tri">Para a triagem</h2>')
        && strpos($rFichaZ['corpo'], 'id="c-tri"') < strpos($rFichaZ['corpo'], 'id="c-fat"') && strpos($rFichaZ['corpo'], 'id="c-tri"') < strpos($rFichaZ['corpo'], 'id="c-rec"')
        && str_contains($bz, '<dt>Situação na Receita</dt>') && str_contains($bz, '<dt>Sanções</dt>') && str_contains($bz, '<dt>Órgãos contratantes</dt>')
        && str_contains($bz, '<dt>Valor contratado no Estado</dt>') && str_contains($bz, '<dt>Indícios</dt>') && str_contains($bz, 'O que esta ficha não mostra: autos do SEI, pagamentos (SIAFE-Rio)')
        && str_contains($bz, 'href="#c-nao"') && str_contains($rFichaZ['corpo'], 'id="c-nao"'));
    $checa('R2.3/I3: o bloco é só fato: sem pontos nem cor de nível (nivel--), e a linha antiga "Órgãos contratantes:" não existe fora dele',
        $bz !== '' && !str_contains($bz, 'nivel--') && !str_contains($bz, 'ponto') && !str_contains($fora($rFichaZ['corpo']), 'Órgãos contratantes:') && !str_contains($rFichaZ['corpo'], 'Órgãos contratantes:'));
    $checa('R2.3: o resumo traz sigla, nome por extenso e quantidade, das duas fontes, cada sigla com link para o órgão citado',
        str_contains($rz, '<strong>DETRAN</strong></a> <span class="apoio">Departamento de Trânsito do RJ</span> (2)') && str_contains($rz, 'href="/painel/empresa/11222333?orgao=DETRAN#c-con"')
        && preg_match('/<strong>FA<\/strong><\/a> <span class="apoio">[^<]*AURORA[^<]*<\/span> \(31\)/iu', $rz) === 1);
    $checa('R2.3: ordenado pela quantidade (Diário com 31 antes do SIGA com 2), no máximo 12 órgãos, com "e mais N"',
        strpos($rz, '(31)') < strpos($rz, '>DETRAN<') && substr_count($rz, '<strong>') === 12 && preg_match('/e mais [1-9]\d*</', $rz) === 1);
    $checa('R2.3: empresa só do SIGA: o resumo vem da unidade do SIGA, sem a de CPF', str_contains($resumo($rFichaB['corpo']), '<strong>DETRAN-RJ TESTE</strong>') && !str_contains($resumo($rFichaB['corpo']), 'CPF-ORGAO'));
    $checa('I3: sem Receita e sem SIGA, o bloco diz "sem cadastro da Receita carregado" e "sem valor no SIGA"; sem sanção, "nenhuma registrada (CEIS, CNEP e SIGA)"',
        str_contains($bloco($sDiario['corpo']), 'sem cadastro da Receita carregado') && str_contains($bloco($sDiario['corpo']), 'sem valor no SIGA') && str_contains($bloco($sDiario['corpo']), 'nenhuma registrada (CEIS, CNEP e SIGA)')
        && str_contains($bloco($sDiario['corpo']), 'nenhum fator') && str_contains($bloco($sDiario['corpo']), 'nenhum vínculo'));
    $checa('I3: com valor do SIGA e fatores, o bloco traz o valor, o número de contratos e os links para fatores e vínculos',
        preg_match('/R\$ [\d.,]+ em \d+ contratos? no SIGA/', $bz) === 1 && str_contains($bz, 'href="#c-fat"') && str_contains($bloco($req('/painel/empresa/29962016', null, $cookie)['corpo']), 'href="#c-san"'));

    // Decisões do TCE-RJ (migração 055): contexto da ficha, FORA DO SCORE. ALFA (raiz 29962016) ganha 3 votos (inseridos fora da ordem de exibição); a
    // construtora só do SIGA (46100300) não tem consulta. O score da ALFA não pode mudar com os votos.
    $linhaCnpj = static fn (string $c): string => preg_match('~<p class="ficha-cnpj">.*?</p>~s', $c, $mm) ? $mm[0] : '';
    $limparCache();
    $alfaAntes = $linhaCnpj($req('/painel/empresa/29962016', null, $cookie)['corpo']);
    $pdo->exec("INSERT INTO tcerj_consulta (raiz, consultado_em, total, status) VALUES ('29962016', '2026-12-10 08:00:00', 3, 'ok')");
    $semVoto = "INSERT INTO tcerj_voto (raiz,cnpj,processo,numero,dv,ano,natureza,orgao,data,sessao,relator,colegiado,guid,categoria,medida,trecho) VALUES ";
    $pdo->exec($semVoto . "('29962016','29962016000167','112728-7/2024',112728,7,2024,'REPRESENTAÇÃO - ORDINÁRIA','SEPM - SECRETARIA','2023-03-15','Sessão de 15/03/2023-O-PLEN','ASM','O-PLEN','39b0283a-95d5-43fa-b774-164adbb3de35','VOTO','mencao','COMUNICAÇÃO à ALFA LTDA, CNPJ 29.962.016/0001-67 <b>negrito</b>'),"
        . "('29962016','29962016000167','100644-5/2022',100644,5,2022,'DENÚNCIA','FS - FUNDAÇÃO SAÚDE','2025-01-10','Sessão de 10/01/2025-O-PLEN','MMW','O-PLEN','49b0283a-95d5-43fa-b774-164adbb3de35','VOTO','autora','Representação formulada pela ALFA LTDA, CNPJ 29.962.016/0001-67'),"
        . "('29962016','29962016000167','112728-7/2024',112728,7,2024,'REPRESENTAÇÃO - ORDINÁRIA','SEPM - SECRETARIA','2024-05-10','Sessão de 10/05/2024-O-PLEN Relator:MMW','MMW','O-PLEN','59b0283a-95d5-43fa-b774-164adbb3de35','VOTO','pagamento','se abstenha de realizar pagamentos à ALFA LTDA (CNPJ 29.962.016/0001-67)')");
    $limparCache();
    $rTce = $req('/painel/empresa/29962016', null, $cookie);
    $secTce = str_contains($rTce['corpo'], 'id="c-tce"') ? explode('</section>', explode('id="c-tce"', $rTce['corpo'])[1])[0] : '';
    $checa('TCE-RJ: a ficha tem a seção c-tce depois das sanções, com a contagem, os rótulos, a data da consulta e o rodapé "Fora do score"',
        $rTce['status'] === 200 && strpos($rTce['corpo'], 'id="c-san"') < strpos($rTce['corpo'], 'id="c-tce"') && str_contains($secTce, 'Decisões do TCE-RJ <span class="apoio">(3)</span>')
        && str_contains($secTce, 'Possível suspensão ou retenção de pagamento') && str_contains($secTce, 'Empresa autora do pedido') && str_contains($secTce, 'Mencionada no documento')
        && str_contains($secTce, 'Consultado no TCE-RJ em 10/12/2026.') && str_contains($secTce, 'Classificação automática pelo trecho do voto: confira no PDF. Cautelar não é condenação; citação não é culpa. Fora do score.')
        && str_contains($secTce, 'SEPM - SECRETARIA · REPRESENTAÇÃO - ORDINÁRIA · 10/05/2024 · Sessão de 10/05/2024-O-PLEN · relator MMW')
        && str_contains($secTce, 'A ausência de medida do TCE-RJ não atesta regularidade: o Tribunal decide com seus próprios limites, e a decisão pode ser revista.'));
    $checa('TCE-RJ: link do PDF no endereço do TCE ("indentificador"), número do processo em texto e trecho escapado',
        str_contains($secTce, 'href="https://www.tcerj.tc.br/documento-webapi-externo/api/documento/processo/112728/7/2024/indentificador/59b0283a-95d5-43fa-b774-164adbb3de35">Voto (PDF)</a>')
        && str_contains($secTce, 'Processo 112728-7/2024') && str_contains($secTce, '&lt;b&gt;negrito&lt;/b&gt;') && !str_contains($secTce, '<b>negrito'));
    $checa('TCE-RJ: ordem pagamento, menção, autora (a autora, mais recente, vem por último: empresa autora não é alvo)',
        ($p1 = strpos($secTce, 'Possível suspensão ou retenção')) < ($p2 = strpos($secTce, 'Mencionada no documento')) && $p2 < strpos($secTce, 'Empresa autora do pedido') && $p1 !== false);
    $bTce = $bloco($rTce['corpo']);
    $checa('TCE-RJ: o bloco de triagem tem a linha "TCE-RJ: 3 documentos do TCE-RJ mencionam o CNPJ; em 1 a leitura automática indica possível medida (processos 112728-7/2024), a conferir no documento" com link para #c-tce',
        str_contains($bTce, '<dt>TCE-RJ</dt><dd><a href="#c-tce">3 documentos do TCE-RJ mencionam o CNPJ; em 1 a leitura automática indica possível medida (processos 112728-7/2024), a conferir no documento</a></dd>'));
    $checa('TCE-RJ: o score da ALFA não muda com os votos (nenhum fator, nenhum ponto)', $alfaAntes !== '' && $linhaCnpj($rTce['corpo']) === $alfaAntes && !str_contains($bTce, 'nivel--'));
    $rTceR = $req('/painel/empresa/29962016?resumo=1', null, $cookie);
    $secTceR = str_contains($rTceR['corpo'], 'id="c-tce"') ? explode('</section>', explode('id="c-tce"', $rTceR['corpo'])[1])[0] : '';
    $checa('TCE-RJ: o resumo de triagem mostra só a medida de pagamento (sem menção nem autora), o rodapé e a linha no texto copiável',
        str_contains($secTceR, '(1)') && str_contains($secTceR, 'Possível suspensão ou retenção de pagamento') && !str_contains($secTceR, 'Empresa autora') && !str_contains($secTceR, 'Mencionada no documento')
        && str_contains($secTceR, 'Fora do score.') && str_contains($rTceR['corpo'], 'TCE-RJ: 3 documentos do TCE-RJ mencionam o CNPJ; em 1 a leitura automática indica possível medida (processos 112728-7/2024), a conferir no documento'));
    $checa('TCE-RJ: empresa sem consulta explica que ainda não foi pesquisada, com a contagem (nunca "nenhum voto") e a linha do bloco também',
        ($rSem = $req('/painel/empresa/46100300', null, $cookie)) && str_contains($rSem['corpo'], 'Esta empresa ainda não foi pesquisada; até agora ') && preg_match('~até agora \d+ de \d+ empresas foram pesquisadas~', $rSem['corpo']) && str_contains($rSem['corpo'], 'href="https://www.tcerj.tc.br"')
        && str_contains($bloco($rSem['corpo']), '<dt>TCE-RJ</dt><dd><a href="#c-tce">ainda não pesquisado no TCE-RJ (a busca é feita aos poucos; não significa que não haja processo)</a></dd>')
        && !str_contains($rSem['corpo'], 'Nenhum documento do TCE-RJ'));
    // Mais de 5: a ficha recolhe o resto; a completa mostra tudo.
    $pdo->exec($semVoto . implode(',', array_map(static fn (int $i) => "('29962016','29962016000167','1000$i-1/2020',1000$i,1,2020,'X','ORG','2022-0$i-01','S',NULL,NULL,'6{$i}b0283a-95d5-43fa-b774-164adbb3de35','VOTO','mencao','CNPJ 29.962.016/0001-67')", range(1, 4))));
    $limparCache();
    $secTce7 = static fn (string $c): string => explode('</section>', explode('id="c-tce"', $c)[1])[0];
    $checa('TCE-RJ: com 7 votos a ficha mostra 5 e recolhe "Ver os outros 2"; a ficha completa não recolhe',
        str_contains($secTce7($req('/painel/empresa/29962016', null, $cookie)['corpo']), 'Ver os outros 2') && !str_contains($secTce7($req('/painel/empresa/29962016?completa=1', null, $cookie)['corpo']), 'Ver os outros'));
    $pdo->exec("UPDATE tcerj_consulta SET status = 'erro', consultado_em = '2026-12-11 09:00:00' WHERE raiz = '29962016'"); $limparCache();
    $secErro = $secTce7($req('/painel/empresa/29962016', null, $cookie)['corpo']);
    $checa('TCE-RJ: consulta com erro avisa que os dados podem estar desatualizados e mantém os votos',
        str_contains($secErro, 'Última consulta ao TCE-RJ falhou em 11/12/2026; os dados podem estar desatualizados.') && str_contains($secErro, 'Possível suspensão ou retenção de pagamento'));
    $pdo->exec("UPDATE tcerj_consulta SET status = 'parcial' WHERE raiz = '29962016'"); $limparCache();
    $rParc = $req('/painel/empresa/29962016', null, $cookie);
    $checa('TCE-RJ: consulta parcial avisa que pode haver mais documentos (seção e linha copiável) e mantém os votos',
        str_contains($secTce7($rParc['corpo']), '<p class="aviso" role="note">Consulta ao TCE-RJ incompleta em 11/12/2026: pode haver mais documentos.</p>')
        && str_contains($rParc['corpo'], '; consulta parcial em 11/12/2026, pode haver mais documentos'));
    $pdo->exec("UPDATE tcerj_consulta SET status = 'ok' WHERE raiz = '29962016'"); $pdo->exec("DELETE FROM tcerj_voto WHERE raiz = '29962016'"); $limparCache();
    $checa('TCE-RJ: consulta ok sem votos diz "Nenhum voto do TCE-RJ cita este CNPJ (consultado em ...)"',
        str_contains($secTce7($req('/painel/empresa/29962016', null, $cookie)['corpo']), 'Nenhum voto do TCE-RJ cita este CNPJ (consultado em 11/12/2026).'));
    // Cobertura do TCE-RJ (RF-TCE-4): 20 raízes elegíveis com consulta, idades de última consulta válida de 1 a 20 dias (mediana 10,5, P95 19, máxima 20) e as demais nunca consultadas.
    // r0 ok com 2 documentos e descartes 1/2; r1 parcial; r2 erro com consulta válida anterior; r3 ok que caiu de 3 documentos para 0 (descartes 4/0); r4 a r19 ok.
    $pdo->exec('DELETE FROM tcerj_voto'); $pdo->exec('DELETE FROM tcerj_consulta');
    $elegiveis = $pdo->query("SELECT DISTINCT r FROM (SELECT LEFT(cnpj, 8) r FROM contratacao_empresa WHERE cnpj <> '' AND CHAR_LENGTH(cnpj) = 14 UNION SELECT LEFT(cnpj, 8) FROM siga_contrato WHERE CHAR_LENGTH(cnpj) = 14) x WHERE r REGEXP '^[0-9]{8}$' ORDER BY r")->fetchAll(PDO::FETCH_COLUMN);
    $rOk = $elegiveis[0]; $hoje = (string) $pdo->query('SELECT NOW()')->fetchColumn();
    foreach (array_slice($elegiveis, 0, 20) as $i => $r) {
        $st = [1 => 'parcial', 2 => 'erro'][$i] ?? 'ok'; $valida = date('Y-m-d H:i:s', strtotime($hoje . ' -' . ($i + 1) . ' days'));
        [$antes, $docsN, $df, $dc] = [0 => [2, 2, 1, 2], 3 => [3, 0, 4, 0]][$i] ?? [0, 0, 0, 0];
        $pdo->exec("INSERT INTO tcerj_consulta (raiz, consultado_em, total, status, ultima_ok_em, documentos, documentos_antes, descartados_formato, descartados_sem_cnpj)"
            . " VALUES ('$r', '" . ($st === 'erro' ? $hoje : $valida) . "', 2, '$st', '$valida', $docsN, $antes, $df, $dc)");
    }
    foreach ([['a', 'pagamento', '1-1/2024', 1, 1, 2024], ['b', 'mencao', '2-2/2024', 2, 2, 2024]] as [$g, $med, $procTce, $nu, $dv, $an]) {
        $pdo->exec("INSERT INTO tcerj_voto (raiz,cnpj,processo,numero,dv,ano,guid,categoria,medida,trecho) VALUES ('$rOk','{$rOk}000100','$procTce',$nu,$dv,$an,'{$g}9b0283a-95d5-43fa-b774-164adbb3de35','VOTO','$med','x')");
    }
    $limparCache();
    $sCob = $req('/painel/tcerj', null, $cookie);
    $celula = static fn (string $rot): string => preg_match('~<th scope="row">' . preg_quote($rot, '~') . '</th><td class="num">([^<]*)</td>~u', $sCob['corpo'], $m) ? $m[1] : '?';
    $n = count($elegiveis);
    $checa('cobertura TCE-RJ: /painel/tcerj mostra elegíveis, nunca consultadas, ok, parcial e erro do cenário, com h1 e a frase de leitura pura',
        $sCob['status'] === 200 && substr_count($sCob['corpo'], '<h1') === 1 && str_contains($sCob['corpo'], 'Leitura pura: nada aqui muda score, fila ou classificação.')
        && $celula('Elegíveis') === (string) $n && $celula('Nunca consultadas') === (string) ($n - 20) && $celula('Consulta completa (ok)') === '18'
        && $celula('Consulta parcial') === '1' && $celula('Última consulta com erro') === '1');
    $coberturaIdades = [
        'ultima_tentativa' => $celula('Última tentativa'), 'ultima_valida' => $celula('Última consulta válida'),
        'mediana' => $celula('Idade da consulta válida: mediana'), 'p95' => $celula('Idade da consulta válida: percentil 95'),
        'maxima' => $celula('Idade da consulta válida: máxima'),
    ];
    $coberturaIdadesOk = $celula('Última tentativa') === data_br($hoje) && $celula('Última consulta válida') === data_br(date('Y-m-d H:i:s', strtotime($hoje . ' -1 day')))
        && $celula('Idade da consulta válida: mediana') === '10,5 dias' && $celula('Idade da consulta válida: percentil 95') === '19 dias' && $celula('Idade da consulta válida: máxima') === '20 dias';
    $checa('cobertura TCE-RJ: última tentativa (hoje) e última consulta válida (1 dia atrás) separadas; idade: mediana 10,5, P95 19 (nearest-rank), máxima 20'
        . ($coberturaIdadesOk ? '' : ' — obtido: ' . json_encode($coberturaIdades, JSON_UNESCAPED_UNICODE)), $coberturaIdadesOk);
    $checa('cobertura TCE-RJ: 1 raiz com erro e consulta válida anterior, 1 que caiu para zero documentos (com o aviso de mudança brusca), descartes somados 5 por formato e 2 sem CNPJ',
        $celula('Raízes com erro na última tentativa e consulta válida anterior') === '1' && $celula('Raízes que caíram para zero documentos na última consulta') === '1'
        && preg_match('~<p class="aviso" role="note">Mudança brusca: confira se a fonte mudou de formato\.</p>~', $sCob['corpo'])
        && $celula('Documentos descartados na última consulta, por formato') === '5' && $celula('Documentos descartados na última consulta, sem o CNPJ no recorte') === '2'
        && !str_contains($sCob['corpo'], 'Migração 056 pendente'));
    $checa('cobertura TCE-RJ: 2 documentos, 2 GUID, 2 processos, 1 raiz, 1 por medida',
        $celula('Documentos (linhas)') === '2' && $celula('Documentos distintos (GUID)') === '2' && $celula('Processos distintos') === '2' && $celula('Raízes com documento') === '1'
        && preg_match('~Possível suspensão ou retenção de pagamento</th><td class="num">1</td>~u', $sCob['corpo']) && preg_match('~Mencionada no documento</th><td class="num">1</td>~u', $sCob['corpo'])
        && preg_match('~Possível multa</th><td class="num">0</td>~u', $sCob['corpo']));
    // Sem a migração 056 (coluna desconhecida): o núcleo continua e a página avisa.
    $pdo->exec('ALTER TABLE tcerj_consulta DROP COLUMN descartados_sem_cnpj'); $limparCache();
    $sSem056 = $req('/painel/tcerj', null, $cookie);
    $checa('cobertura TCE-RJ: sem a migração 056 a página mostra o núcleo e avisa "Migração 056 pendente"',
        $sSem056['status'] === 200 && str_contains($sSem056['corpo'], 'Migração 056 pendente: indicadores de última consulta válida, quedas e descartes indisponíveis.')
        && str_contains($sSem056['corpo'], 'Consulta completa (ok)') && !str_contains($sSem056['corpo'], 'Mudança brusca'));
    $pdo->exec("ALTER TABLE tcerj_consulta ADD COLUMN descartados_sem_cnpj INT UNSIGNED NOT NULL DEFAULT 0"); $limparCache();
    $checa('cobertura TCE-RJ: sem sessão /painel/tcerj dá 403 e não mostra números', ($sSemCob = $req('/painel/tcerj'))['status'] === 403 && !str_contains($sSemCob['corpo'], 'Elegíveis'));
    $pdo->exec('DELETE FROM tcerj_consulta'); $limparCache();

    // Item 4: ?orgao=SIGLA põe primeiro, com selo, os contratos do órgão e marca a sigla no bloco; nada some da lista.
    $secaoContr = static fn (string $c, string $id): string => str_contains($c, 'id="' . $id . '"') ? explode('</section>', explode('id="' . $id . '"', $c)[1])[0] : '';
    $fSem = $secaoContr($rFichaZ['corpo'], 'c-con');
    $oIB = $req('/painel/empresa/11222333?orgao=ib', null, $cookie); $oDET = $req('/painel/empresa/11222333?orgao=DETRAN', null, $cookie);
    $oNao = $req('/painel/empresa/11222333?orgao=ZZXX', null, $cookie); $oBad = $req('/painel/empresa/11222333?orgao=' . rawurlencode('<script>alert(1)</script>'), null, $cookie);
    array_push($htmls, $oIB['corpo'], $oDET['corpo'], $oNao['corpo'], $oBad['corpo']);
    preg_match('/Contratos com IB: (\d+)/', $oIB['corpo'], $mIB); $nIB = (int) ($mIB[1] ?? 0);
    $cIB = $secaoContr($oIB['corpo'], 'c-con');
    $cDET = $secaoContr($oDET['corpo'], 'c-siga');
    $checa('I4: ?orgao=SIGLA (em minúsculas também): "Contratos com IB: N", a sigla marcada com aria-current e a classe, e o link "limpar"',
        $oIB['status'] === 200 && $nIB > 0 && str_contains($bloco($oIB['corpo']), 'class="orgao-citado" aria-current="true"') && str_contains($oIB['corpo'], 'href="/painel/empresa/11222333#c-tri">limpar</a>')
        && !str_contains($rFichaZ['corpo'], 'orgao-citado') && preg_match('/Contratos com [A-Z0-9-]+:/', $rFichaZ['corpo']) === 0);
    $checa('I4: no Diário, os contratos do órgão vêm primeiro com o selo "órgão citado", são N, e a lista tem os mesmos contratos de antes',
        substr_count($cIB, 'órgão citado') === $nIB && str_contains(explode('</li>', $cIB)[0], 'órgão citado') && !str_contains($fSem, 'órgão citado')
        && substr_count($cIB, '<li>') === substr_count($fSem, '<li>') && substr_count($cIB, '<li>') > $nIB);
    $checa('I4: no SIGA, os contratos da unidade com a mesma sigla (DETRAN) vêm primeiro com o selo, e nenhum some',
        str_contains($oDET['corpo'], 'Contratos com DETRAN: 2') && substr_count($cDET, 'órgão citado') === 2 && str_contains(explode('</li>', $cDET)[0], 'órgão citado')
        && substr_count($cDET, '<li>') === substr_count($secaoContr($rFichaZ['corpo'], 'c-siga'), '<li>'));
    $checa('I4: sigla que não está na ficha: a frase de nenhum contrato, sem selo; sigla inválida (<script>) é ignorada, sem eco',
        str_contains($oNao['corpo'], 'Nenhum contrato com ZZXX nesta ficha (Diário desde 2019, SIGA desde 2011)') && !str_contains($oNao['corpo'], 'órgão citado')
        && $oBad['status'] === 200 && preg_match('/Contratos com [A-Z0-9-]+:/', $oBad['corpo']) === 0 && !str_contains($oBad['corpo'], 'Nenhum contrato com') && !str_contains($oBad['corpo'], '<script>') && !str_contains($oBad['corpo'], 'alert(1)'));
    $checa('I4: o link "Resumo de triagem (1 página)" da ficha preserva o órgão', str_contains($oDET['corpo'], 'href="/painel/empresa/11222333?orgao=DETRAN&amp;resumo=1">Resumo de triagem (1 página)</a>')
        && str_contains($rFichaZ['corpo'], 'href="/painel/empresa/11222333?resumo=1">Resumo de triagem (1 página)</a>'));

    // Item 5: listas longas recolhidas (10 visíveis + <details class="mais">); ?orgao= mantém os do órgão citado fora; ?completa=1 não recolhe nada.
    $antes = static fn (string $sec): string => explode('<details class="mais">', $sec)[0];
    $dentro = static fn (string $sec): string => str_contains($sec, '<details class="mais">') ? explode('</details>', explode('<details class="mais">', $sec)[1])[0] : '';
    $rComp = $req('/painel/empresa/11222333?completa=1', null, $cookie); $rCompO = $req('/painel/empresa/11222333?orgao=FA&completa=1', null, $cookie);
    $rFA = $req('/painel/empresa/11222333?orgao=FA', null, $cookie);
    array_push($htmls, $rComp['corpo'], $rCompO['corpo'], $rFA['corpo']);
    $dSem = $secaoContr($rFichaZ['corpo'], 'c-con'); $sSem = $secaoContr($rFichaZ['corpo'], 'c-siga');
    $nD = substr_count($dSem, '<li>'); $nS = substr_count($sSem, '<li>');
    $checa('I5: Diário com mais de 10: 10 fora do details e "Ver os outros N" com N certo, o resto dentro, sem perder nenhum',
        $nD > 10 && substr_count($antes($dSem), '<li>') === 10 && str_contains($dSem, '<summary>Ver os outros ' . ($nD - 10) . '</summary>') && substr_count($dentro($dSem), '<li>') === $nD - 10
        && substr_count($dSem, '<details class="mais"') === 1 && !str_contains($dSem, '<details class="mais" open'));
    $checa('I5: SIGA com mais de 10 faz o mesmo',
        $nS > 10 && substr_count($antes($sSem), '<li>') === 10 && str_contains($sSem, '<summary>Ver os outros ' . ($nS - 10) . '</summary>') && substr_count($dentro($sSem), '<li>') === $nS - 10);
    $ltSem = $secaoContr($rFichaZ['corpo'], 'c-lt'); $nL = substr_count($ltSem, '<time ') + substr_count($ltSem, '<span>sem data</span>');
    $checa('I5: linha do tempo com mais de 10 eventos recolhe o excedente; com 10 ou menos não há details', ($nL > 10
        ? substr_count($antes($ltSem), '<li>') === 10 && str_contains($ltSem, '<summary>Ver os outros ' . ($nL - 10) . '</summary>') && substr_count($dentro($ltSem), '<li>') === $nL - 10
        : !str_contains($ltSem, '<details class="mais"')));
    $pequena = $req('/painel/empresa/29962016', null, $cookie)['corpo'];
    $semExcesso = static fn (string $sec): bool => substr_count($sec, '<li>') > 10 || !str_contains($sec, '<details class="mais"');
    $checa('I5: lista com 10 ou menos não ganha details (Diário, SIGA e linha do tempo); sem nenhuma lista recolhida o botão de imprimir continua o de antes',
        $semExcesso($secaoContr($pequena, 'c-con')) && $semExcesso($secaoContr($pequena, 'c-siga')) && $semExcesso($secaoContr($pequena, 'c-lt'))
        && (str_contains($pequena, '<details class="mais"') || str_contains($pequena, '<button type="button" class="botao" data-imprimir hidden>Imprimir esta ficha</button>')));
    $dFA = $secaoContr($rFA['corpo'], 'c-con'); preg_match('/Contratos com FA: (\d+)/', $rFA['corpo'], $mFA); $nFA = (int) ($mFA[1] ?? 0);
    $checa('I5: ?orgao= com mais de 10 do órgão: todos ficam fora do details (corte = max(10, N do órgão)); com poucos, os 10 de sempre',
        $nFA > 10 && substr_count($antes($dFA), 'órgão citado') === $nFA && substr_count($antes($dFA), '<li>') === max(10, $nFA) && !str_contains($dentro($dFA), 'órgão citado')
        && substr_count($antes($cIB), '<li>') === max(10, $nIB) && !str_contains($dentro($cIB), 'órgão citado'));
    $cComp = $secaoContr($rComp['corpo'], 'c-con'); $sComp = $secaoContr($rComp['corpo'], 'c-siga'); $lComp = $secaoContr($rComp['corpo'], 'c-lt');
    $checa('I5: ?completa=1 não recolhe nada (nenhum <details class="mais"> fechado) e traz todos os itens das três listas',
        $rComp['status'] === 200 && !str_contains($rComp['corpo'], '<details class="mais">') && preg_match('~<details class="mais"(?![^>]*\sopen)~', $rComp['corpo']) === 0
        && substr_count($cComp, '<li>') === $nD && substr_count($sComp, '<li>') === $nS && substr_count($lComp, '<li>') === substr_count($ltSem, '<li>')
        && !str_contains($rCompO['corpo'], '<details class="mais">') && substr_count($secaoContr($rCompO['corpo'], 'c-con'), '<li>') === $nD);
    $checa('I5: a ficha recolhida troca o botão por um link para ?completa=1 (com o órgão) e avisa que a impressão leva a completa; a completa tem o botão data-imprimir e o link de volta',
        str_contains($rFichaZ['corpo'], 'href="/painel/empresa/11222333?completa=1">Imprimir esta ficha</a>') && str_contains($rFichaZ['corpo'], 'A impressão leva a ficha completa.')
        && !str_contains($rFichaZ['corpo'], 'data-imprimir') && str_contains($rFA['corpo'], 'href="/painel/empresa/11222333?orgao=FA&amp;completa=1">Imprimir esta ficha</a>')
        && str_contains($rComp['corpo'], '<button type="button" class="botao" data-imprimir hidden>Imprimir esta ficha</button>') && !str_contains($rComp['corpo'], 'A impressão leva a ficha completa.')
        && str_contains($rComp['corpo'], 'href="/painel/empresa/11222333">Voltar à ficha recolhida</a>'));
    $checa('I5: o resumo (?resumo=1) não mudou: sem details', !preg_match('~<main[^>]*>.*<details~s', $req('/painel/empresa/11222333?resumo=1', null, $cookie)['corpo']));
    $cssP = $req('/assets/css/painel.css', null, $cookie)['corpo'];
    $checa('I5: painel.css traz details.mais com summary em link, ponteiro e foco visível', str_contains($cssP, '.mais summary { cursor: pointer; color: var(--link)') && str_contains($cssP, '.mais summary:focus-visible'));
    $pub = $req('/empresas/11222333000181');
    $checa('I5: a ficha pública não usa o details recolhido nem ?completa', $pub['status'] === 200 && !str_contains($pub['corpo'], 'class="mais"') && !str_contains($pub['corpo'], 'completa=1'));

    // Item 6: ?resumo=1, uma página para o ofício: quem consultou, as bases, o bloco, sanções, contratos; sem sócio, CPF, grafo nem inline.
    $rRes = $req('/painel/empresa/11222333?resumo=1&orgao=DETRAN', null, $cookie); $rResSem = $req('/painel/empresa/11222333?resumo=1', null, $cookie);
    $rResPf = $req('/painel/empresa/29962016?resumo=1', null, $cookie);
    array_push($htmls, $rRes['corpo'], $rResSem['corpo'], $rResPf['corpo']);
    $area = static fn (string $c): string => preg_match('~<textarea[^>]*>(.*?)</textarea>~s', $c, $m) ? html_entity_decode($m[1]) : '';
    $tx = $area($rRes['corpo']);
    $checa('I6: o resumo traz "Consultado por NOME (INSTITUIÇÃO)", as bases, o bloco da triagem, as sanções e os contratos com o órgão citado',
        $rRes['status'] === 200 && str_contains($rRes['corpo'], 'Consultado por Maria Teste (Tribunal de Contas Fictício) em ') && preg_match('/Bases: Receita [^,]+, SIGA de [\d\/—]+, Diário até [\d\/—]+\./u', $rRes['corpo']) === 1
        && str_contains($rRes['corpo'], '<h2 id="c-tri">Para a triagem</h2>') && str_contains($rRes['corpo'], '<h2 id="c-san">Sanções') && str_contains($rRes['corpo'], 'Contratos com DETRAN (2)')
        && str_contains($rRes['corpo'], 'Indícios para verificação, não prova de irregularidade') && str_contains($rRes['corpo'], 'O que esta ficha não mostra') && str_contains($rRes['corpo'], 'Contratos com DETRAN: 2'));
    $checa('I6: o resumo não tem sócio, CPF, grafo, linha do tempo, doações, nem o score e os fatores; o resumo sem órgão lista os 10 mais recentes',
        !str_contains($rResPf['corpo'], 'FULANA') && !str_contains($rResPf['corpo'], 'CPF') && !str_contains($rResPf['corpo'], '***') && !str_contains(strstr($rResPf['corpo'], '<main') ?: $rResPf['corpo'], '<svg') && !str_contains($rResPf['corpo'], 'Linha do tempo')
        && !str_contains($rResPf['corpo'], 'Doações') && !str_contains($rResPf['corpo'], 'id="c-fat"') && !str_contains(strstr($rRes['corpo'], '<main') ?: $rRes['corpo'], '<svg')
        && str_contains($rResSem['corpo'], 'Contratos mais recentes (10 de ') && substr_count($secaoContr($rResSem['corpo'], 'c-con'), '<li>') === 10 && str_contains($rResSem['corpo'], 'Mais '));
    $checa('I6: o texto para copiar é um textarea readonly com as mesmas informações em texto puro (sem HTML, sem sócio), e o botão copia o campo; imprimir e voltar',
        str_contains($rRes['corpo'], '<textarea readonly class="resumo__texto" id="resumo-texto"') && str_contains($rRes['corpo'], 'data-copiar-de="resumo-texto" hidden>Copiar resumo</button>')
        && str_contains($tx, 'RESUMO DE TRIAGEM') && str_contains($tx, 'Consultado pelo painel (Tribunal de Contas Fictício)') && !str_contains($tx, 'Maria Teste') && str_contains($tx, 'Sanções: ') && str_contains($tx, 'Órgãos contratantes: ') && str_contains($tx, 'Contratos com DETRAN: 2')
        && str_contains($tx, '- Contrato SIGA ') && str_contains($tx, 'Indícios para verificação, não prova de irregularidade') && !str_contains($tx, '<') && !str_contains($area($rResPf['corpo']), 'FULANA')
        && max(array_map('strlen', explode("\n", $tx))) < 260
        && str_contains($rRes['corpo'], 'data-imprimir hidden>Imprimir</button>') && str_contains($rRes['corpo'], 'href="/painel/empresa/11222333?orgao=DETRAN">Voltar à ficha completa</a>'));
    $checa('I6: o resumo não tem inline (style, onclick, script sem src) e o copiar.js trata data-copiar-de',
        preg_match('/\sstyle\s*=|\sonclick\s*=|<script(?![^>]*\ssrc=)/i', $rRes['corpo']) === 0 && str_contains((string) file_get_contents($raiz . '/public/assets/js/copiar.js'), 'data-copiar-de'));
    $checa('RF-NAR-4: o resumo da empresa traz "Por que esta empresa está na fila" com os fatores e as três perguntas, a nota de preço, sem "— a —" e sem nome de sócio no HTML nem no texto copiável',
        str_contains($rResPf['corpo'], 'Por que esta empresa está na fila') && str_contains($rResPf['corpo'], 'As três perguntas') && str_contains($area($rResPf['corpo']), 'Por que esta empresa está na fila (')
        && str_contains($area($rResPf['corpo']), 'As três perguntas:') && str_contains($area($rResPf['corpo']), '- Preço: Há preço comparável para o mesmo item?') && !str_contains($rResPf['corpo'], '— a —') && !str_contains($area($rResPf['corpo']), '— a —')
        && !str_contains($rRes['corpo'], '— a —') && !str_contains($area($rRes['corpo']), '— a —') && !str_contains($area($rResPf['corpo']), 'FULANA') && !str_contains($rResPf['corpo'], 'FULANA'));
    $rSemSessao = $req('/painel/empresa/11222333?resumo=1');
    $checa('I6: o resumo também exige a sessão do painel', $rSemSessao['status'] === 403 && !str_contains($rSemSessao['corpo'], 'Consultado por'));

    // Item 2: Empresas com a busca primeiro; os filtros da fila ficam num details, aberto só quando algum está ativo.
    $eVazia = $req('/painel/empresas', null, $cookie); $eNivel = $req('/painel/empresas?nivel=alto', null, $cookie); $eQ = $req('/painel/empresas?q=zeta&fator=sancao_vigente', null, $cookie);
    $eProc = $req('/painel/empresas?processo=' . rawurlencode('SEI-991001/000000/2020'), null, $cookie);
    array_push($htmls, $eVazia['corpo'], $eNivel['corpo'], $eQ['corpo'], $eProc['corpo']);
    $checa('I2: Empresas abre com o formulário da busca única (/painel/busca, name="termo", rótulo e exemplos) antes dos filtros',
        $eVazia['status'] === 200 && str_contains($eVazia['corpo'], '<form class="filtros" action="/painel/busca" method="get">') && str_contains($eVazia['corpo'], 'name="termo"')
        && str_contains($eVazia['corpo'], 'Empresa, CNPJ ou número do processo citado na denúncia') && str_contains($eVazia['corpo'], 'Exemplos: nome da empresa, 12.345.678/0001-90')
        && strpos($eVazia['corpo'], 'action="/painel/busca"') < strpos($eVazia['corpo'], '<details class="filtro-fila"'));
    $checa('I2: os filtros da fila ficam em <details> com "Filtrar a fila de risco", fechado sem filtro e aberto com ?nivel=alto; sem o formulário antigo de processo',
        preg_match('~<details class="filtro-fila">\s*<summary>Filtrar a fila de risco</summary>~', $eVazia['corpo']) === 1 && preg_match('~<details class="filtro-fila" open>\s*<summary>Filtrar a fila de risco</summary>~', $eNivel['corpo']) === 1
        && strpos($eNivel['corpo'], '<details class="filtro-fila"') < strpos($eNivel['corpo'], 'name="nivel"') && strpos($eNivel['corpo'], 'name="nivel"') < strpos($eNivel['corpo'], '</details>', strpos($eNivel['corpo'], '<details class="filtro-fila"'))
        && !str_contains($eVazia['corpo'], 'name="processo"') && !str_contains($eVazia['corpo'], 'Buscar processo') && !str_contains($eVazia['corpo'], 'id="f-proc"'));
    $checa('I2: os filtros continuam GET (nivel, orgao, fator) e levam o termo atual num campo oculto; a busca única mostra o termo atual',
        str_contains($eQ['corpo'], '<details class="filtro-fila" open>') && str_contains($eQ['corpo'], '<input type="hidden" name="q" value="zeta">') && str_contains($eQ['corpo'], 'name="termo" id="e-termo" value="zeta"')
        && str_contains($eQ['corpo'], 'name="fator"') && str_contains($eQ['corpo'], 'name="orgao"') && !str_contains($eVazia['corpo'], 'name="q"'));
    $checa('I2: o resultado por processo continua igual (empresas, publicação, SEI), com o número no campo da busca e os filtros fechados',
        str_contains($eProc['corpo'], 'aria-label="Resultado do processo"') && str_contains($eProc['corpo'], 'No Diário (') && str_contains($eProc['corpo'], 'value="SEI-991001/000000/2020"') && !str_contains($eProc['corpo'], '<details class="filtro-fila" open>'));
    // Sanção de empresa fora do acervo E nome parecido no acervo: a página mostra as duas coisas (caso Litoranea x Lytorânea, bateria de 27/11).
    $pdo->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES ('org-a-0','instrumento',10,'contratada','ZZSANCIONADO MODELO LTDA','zzsancionado modelo ltda','46101000000100','texto')");
    $eSan = $req('/painel/empresas?q=' . rawurlencode('zzsancionada modelo'), null, $cookie);
    array_push($htmls, $eSan['corpo']);
    $checa('I2: busca que casa com sanção fora do acervo e tem nome parecido no acervo mostra as duas: a seção de sanções (com a conferência do CNPJ) e o "Você quis dizer"',
        $eSan['status'] === 200 && str_contains($eSan['corpo'], 'Sanções de empresas fora do acervo (') && str_contains($eSan['corpo'], 'ZZSANCIONADA MODELO LTDA') && str_contains($eSan['corpo'], 'Confira o CNPJ antes de concluir')
        && str_contains($eSan['corpo'], 'Você quis dizer') && str_contains($eSan['corpo'], 'ZZSANCIONADO MODELO LTDA') && str_contains($eSan['corpo'], 'href="/painel/empresa/46101000"'));
    $apagaR2();
    fwrite(STDERR, sprintf("tempo sanção fora do acervo (banco de teste, poucas linhas): nome %.2fs, CNPJ %.2fs\n", $tSanNome, $tSanRaiz));

    // Nenhum style="" em nenhuma página do painel (a CSP bloquearia).
    $checa('nenhuma página do painel tem style="" nem atributo style', array_sum(array_map(static fn ($h) => preg_match('/\sstyle\s*=/i', $h), $htmls)) === 0 && count($htmls) >= 6);

    // Log.
    $id = (int)$pdo->query('SELECT id FROM painel_acesso')->fetchColumn();
    $req('/painel/empresa/29962016', null, $cookie); $req('/painel/empresa/29962016', null, $cookie);
    $caminhos = $pdo->query("SELECT caminho FROM painel_acesso_log WHERE acesso_id = $id")->fetchAll(PDO::FETCH_COLUMN);
    $todoLog = json_encode($pdo->query('SELECT * FROM painel_acesso_log')->fetchAll(PDO::FETCH_ASSOC));
    // A regra é a do PainelAcesso::registrar: a mesma página não é gravada duas vezes em menos de 1 minuto. Comparar com a rodada inteira falhava quando o teste passava de 1 minuto.
    $repetidoEmUmMinuto = (int)$pdo->query("SELECT COUNT(*) FROM painel_acesso_log a JOIN painel_acesso_log b ON b.acesso_id = a.acesso_id AND b.caminho = a.caminho AND b.id > a.id AND b.quando < a.quando + INTERVAL 1 MINUTE WHERE a.acesso_id = $id")->fetchColumn();
    $checa('log: registra as páginas vistas, no máximo 1 por minuto por caminho, sem o token e sem a busca', $repetidoEmUmMinuto === 0 && in_array('/painel', $caminhos, true)
        && in_array('/painel/empresa/29962016', $caminhos, true) && in_array('/painel/entrar', $caminhos, true) && !str_contains($todoLog, $token) && !str_contains($todoLog, 'q=alfa') && !str_contains($todoLog, 'omega') && !str_contains($todoLog, 'zzzz'));
    $checa('log: IP truncado e primeiro e último acesso marcados', $pdo->query("SELECT COUNT(*) FROM painel_acesso_log WHERE ip = '127.0.0.0'")->fetchColumn() > 0
        && $pdo->query("SELECT primeiro_acesso IS NOT NULL AND ultimo_acesso >= primeiro_acesso FROM painel_acesso WHERE id = $id")->fetchColumn() == 1);

    // Token errado, expirado e revogado: sempre a mesma página.
    $erradoT = $req('/painel/entrar/' . str_repeat('a', 64));
    $curto = $req('/painel/entrar/abc');
    $vazio = $req('/painel/entrar');
    $tokenExp = PainelAcesso::criar('Pedro Expirado', 'Inst', 24, 'joao');
    $pdo->exec("UPDATE painel_acesso SET expira = DATE_SUB(NOW(), INTERVAL 1 HOUR) WHERE nome = 'Pedro Expirado'");
    $exp = $req('/painel/entrar/' . $tokenExp);
    $tokenRev = PainelAcesso::criar('Rita Revogada', 'Inst', 24, 'joao');
    $idRev = (int)$pdo->query("SELECT id FROM painel_acesso WHERE nome = 'Rita Revogada'")->fetchColumn();
    PainelAcesso::revogar($idRev, 'joao');
    $rev = $req('/painel/entrar/' . $tokenRev);
    $checa('token errado, malformado, ausente, expirado e revogado: 403 com a mesma página, sem dizer o motivo, sem cookie',
        array_sum(array_map(static fn ($r) => $r['status'] === 403 && str_contains($r['corpo'], $negado) && $r['cookie'] === '' ? 1 : 0, [$erradoT, $curto, $vazio, $exp, $rev])) === 5
        && !preg_match('/revogad|expirou em|inexistente/i', $exp['corpo'] . $rev['corpo']));

    // Expiração e revogação com a sessão aberta: valem no pedido seguinte.
    $tokenB = PainelAcesso::criar('Bruno Sessao', 'Inst B', 24, 'joao');
    $cB = $req('/painel/entrar/' . $tokenB)['cookie'];
    $idB = (int)$pdo->query("SELECT id FROM painel_acesso WHERE nome = 'Bruno Sessao'")->fetchColumn();
    $antes = $req('/painel/', null, $cB)['status'];
    PainelAcesso::revogar($idB, 'joao');
    $depois = $req('/painel/', null, $cB);
    $checa('revogar com a sessão aberta: o pedido seguinte dá 403, nas páginas e no POST', $antes === 200 && $depois['status'] === 403 && str_contains($depois['corpo'], $negado)
        && $req('/painel/empresa/29962016', null, $cB)['status'] === 403 && $req('/painel/', ['acao' => 'duvida', 'csrf' => $csrf], $cB)['status'] === 403);
    $tokenC = PainelAcesso::criar('Carla Expira', 'Inst C', 24, 'joao');
    $cC = $req('/painel/entrar/' . $tokenC)['cookie'];
    $okC = $req('/painel/', null, $cC)['status'];
    $pdo->exec("UPDATE painel_acesso SET expira = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE nome = 'Carla Expira'");
    $checa('expirar com a sessão aberta: o pedido seguinte dá 403', $okC === 200 && $req('/painel/', null, $cC)['status'] === 403);
    $checa('a sessão do link A não vale para o acesso revogado de B (cookie de outro)', $req('/painel/', null, $cookie)['status'] === 200);

    // Siglas unificadas (28/11/2026): o Diário ganha a sigla do SIGA quando o nome casa; ?orgao= aceita prefixo com hífen e órgão renomeado.
    // Fixtures próprias (raiz 46200100), apagadas logo abaixo: um contrato do Diário na "Secretaria de Estado de Educação" (que o Diário abreviaria SEE)
    // e contratos do SIGA em SEEDUC (2), PESAGRO-RIO, SEIOP e SETRANS.
    $limpaSg = static function () use ($pdo, $limparCache): void {
        $pdo->exec("DELETE FROM contratacao_empresa WHERE cnpj = '46200100000199'"); $pdo->exec("DELETE FROM contratacao_instrumento WHERE ato_id = 'org-sg-1'");
        $pdo->exec("DELETE FROM ato_corpo WHERE ato_id = 'org-sg-1'"); $pdo->exec("DELETE FROM atos WHERE id = 'org-sg-1'"); $pdo->exec('DELETE FROM siga_contrato WHERE codigo BETWEEN 98400 AND 98410'); $limparCache();
    };
    $limpaSg();
    $pdo->prepare('INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug) VALUES (?,?,NULL,?,?)')->execute(['org-sg-1', '2025-05-10', 'SECRETARIA DE ESTADO DE EDUCAÇÃO', 'secretaria-de-estado-de-educacao']);
    $pdo->exec("INSERT INTO ato_corpo (ato_id,texto) VALUES ('org-sg-1','Texto fictício')");
    $pdo->exec("INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,rescisao) VALUES ('org-sg-1',0,'contrato','SG1/2025','Contrato nº SG1/2025','Estado e Empresa Fictícia','Serviço','R\$ 10,00','SEI-99/400/2025','2025-05-10','2025-05-10','2025-12-31','datas explícitas',0)");
    $pdo->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES ('org-sg-1','instrumento',0,'contratada','SIGLAS TESTE LTDA','siglas teste ltda','46200100000199','texto')");
    $pdo->exec('INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao) VALUES '
        . "(98400,'SEI-98/400','98400','SIGLAS TESTE LTDA','siglas teste ltda','46200100000199',1,'SEEDUC - SECRETARIA DE ESTADO DE EDUCAÇÃO','2025-03-01'),"
        . "(98401,'SEI-98/401','98401','SIGLAS TESTE LTDA','siglas teste ltda','46200100000199',1,'SEEDUC - SECRETARIA DE ESTADO DE EDUCAÇÃO','2025-03-02'),"
        . "(98402,'SEI-98/402','98402','SIGLAS TESTE LTDA','siglas teste ltda','46200100000199',1,'PESAGRO-RIO - EMPR DE PESQUISA AGROPECUÁRIA DO EST DO RJ','2025-03-03'),"
        . "(98403,'SEI-98/403','98403','SIGLAS TESTE LTDA','siglas teste ltda','46200100000199',1,'SEIOP - SECRETARIA DE ESTADO DE INFRAESTRUTURA E OBRAS PUBLICAS','2025-03-04'),"
        . "(98404,'SEI-98/404','98404','SIGLAS TESTE LTDA','siglas teste ltda','46200100000199',1,'SETRANS - SECRETARIA DE ESTADO DE TRANSPORTES','2025-03-05')");
    $limparCache();
    $sgGet = static fn (string $q) => $req('/painel/empresa/46200100' . $q, null, $cookie);
    $rSg = $sgGet(''); $rPes = $sgGet('?orgao=pesagro'); $rSec = $sgGet('?orgao=SECID'); $rTram = $sgGet('?orgao=SETRAM'); $rSee = $sgGet('?orgao=SEE'); $rEdu = $sgGet('?orgao=SEEDUC'); $rPre = $sgGet('?orgao=PES');
    array_push($htmls, $rSg['corpo'], $rPes['corpo'], $rSec['corpo'], $rTram['corpo'], $rSee['corpo'], $rEdu['corpo'], $rPre['corpo']);
    $rzSg = $resumo($rSg['corpo']);
    $checa('siglas: o órgão do Diário com o mesmo nome do SIGA ganha a sigla do SIGA e se junta no resumo (SEEDUC 3 = 1 do Diário + 2 do SIGA; nada de SEE)',
        $rSg['status'] === 200 && str_contains($rzSg, '<strong>SEEDUC</strong></a> <span class="apoio">') && str_contains($rzSg, '(3)') && !str_contains($rzSg, '>SEE<')
        && substr_count($rzSg, '<strong>SEEDUC</strong>') === 1 && !str_contains($rSg['corpo'], 'citado como'));
    $checa('siglas: o mapa nome => sigla sai das unidades do SIGA e a sigla do Diário só muda no painel (a pública não usa SEEDUC)',
        (Empresas::siglasSiga()[Empresas::chavePasta('Secretaria de Estado de Educação')] ?? '') === 'SEEDUC' && Empresas::sigla('secretaria-de-estado-de-educacao') === 'SEE'
        && !preg_match('~<abbr[^>]*>SEEDUC</abbr>~', $req('/empresas/46200100000199')['corpo']));
    $checa('siglas: ?orgao=SEEDUC marca no Diário (selo) e no SIGA (2), total 3, sem "citado como"',
        str_contains($rEdu['corpo'], 'Contratos com SEEDUC: 3') && substr_count($secaoContr($rEdu['corpo'], 'c-con'), 'órgão citado') === 1 && substr_count($secaoContr($rEdu['corpo'], 'c-siga'), 'órgão citado') === 2
        && !str_contains($rEdu['corpo'], 'citado como'));
    $checa('siglas: ?orgao=PESAGRO marca PESAGRO-RIO (prefixo com hífen), com "(citado como PESAGRO)"; PES (sem hífen) não casa',
        str_contains($rPes['corpo'], 'Contratos com PESAGRO: 1') && substr_count($secaoContr($rPes['corpo'], 'c-siga'), 'órgão citado') === 1 && str_contains($rPes['corpo'], 'class="orgao-citado" aria-current="true"><a')
        && str_contains($bloco($rPes['corpo']), '(citado como PESAGRO)') && str_contains($rPre['corpo'], 'Nenhum contrato com PES nesta ficha') && !str_contains($rPre['corpo'], 'órgão citado'));
    $checa('siglas: ?orgao=SECID NÃO marca a SEIOP (SECID é outro órgão no SIGA); SETRAM marca SETRANS',
        str_contains($rSec['corpo'], 'Nenhum contrato com SECID nesta ficha') && !str_contains($rSec['corpo'], 'órgão citado')
        && str_contains($rTram['corpo'], 'Contratos com SETRAM: 1') && str_contains($bloco($rTram['corpo']), '(citado como SETRAM)') && substr_count($secaoContr($rTram['corpo'], 'c-siga'), 'órgão citado') === 1);
    $checa('siglas: ?orgao=SEE (a sigla antiga do Diário) casa SEEDUC: 3 contratos, "(citado como SEE)"',
        str_contains($rSee['corpo'], 'Contratos com SEE: 3') && str_contains($bloco($rSee['corpo']), '(citado como SEE)'));
    $checa('siglas: pn_orgao_casa: igual, equivalente e prefixo com hífen casam; prefixo sem hífen, outro órgão e citado vazio não',
        pn_orgao_casa('PESAGRO-RIO', 'PESAGRO') && pn_orgao_casa('DETRAN-RJ', 'DETRAN') && !pn_orgao_casa('SEIOP', 'SECID') && pn_orgao_casa('SETRANS', 'SETRAM') && pn_orgao_casa('SEEDUC', 'SEE')
        && pn_orgao_casa('SEEDUC', 'SEEDUC') && !pn_orgao_casa('PESAGRO-RIO', 'PES') && !pn_orgao_casa('SETRANS', 'SEIOP') && !pn_orgao_casa('SEEDUC', '')
        && pn_orgao_equivalencias() === ['SETRAM' => 'SETRANS', 'SEE' => 'SEEDUC']);
    $limpaSg();

    // Lupa Legal (lupalegal.rio): tela de entrada em "/", POST /painel/entrar, redirecionamento de outro host quando painel_url existe.
    $lupa = ['Host' => 'lupalegal.rio'];   // o servidor da prova é http: o Origin certo é http://lupalegal.rio
    $r0 = $req('/', null, '', $lupa);
    $checa('lupalegal.rio: GET / dá 200 com o formulário (POST /painel/entrar, campo codigo com label) e nenhum dado do banco',
        $r0['status'] === 200 && str_contains($r0['corpo'], 'action="/painel/entrar"') && str_contains($r0['corpo'], 'name="codigo"') && str_contains($r0['corpo'], 'for="entrada-codigo"')
        && substr_count($r0['corpo'], '<h1') === 1 && !str_contains($r0['corpo'], 'Acesso de ') && !str_contains($r0['corpo'], 'href="/painel/empresas"') && !preg_match('~\d{2}\.?\d{3}\.?\d{3}/?\d{4}~', $r0['corpo'])
        && !str_contains($r0['corpo'], ' style=') && $r0['cookie'] === '' && !str_contains($r0['cab'], 'Set-Cookie'));
    $checa('lupalegal.rio: home é página própria: um h1, sem style= nem script embutido, 4 passos (h3 em ol.passos), form, #entrar, lupa.css e lupa.js (que existem)',
        substr_count($r0['corpo'], '<h1') === 1 && !preg_match('~\sstyle\s*=~i', $r0['corpo']) && !preg_match('~<style|<script(?![^>]*src=)~i', $r0['corpo'])
        && substr_count($r0['corpo'], '<ol class="passos">') === 1 && preg_match('~<ol class="passos">(?:(?!</ol>).)*Uma publicação abre o caminho(?:(?!</ol>).)*O acervo reúne as peças(?:(?!</ol>).)*As relações ampliam o contexto(?:(?!</ol>).)*Você confere e decide~s', $r0['corpo'])
        && preg_match_all('~<h3>~', preg_replace('~^.*?<ol class="passos">|</ol>.*$~s', '', $r0['corpo'])) === 4 && str_contains($r0['corpo'], 'id="entrar"') && str_contains($r0['corpo'], 'href="#entrar"') && str_contains($r0['corpo'], 'id="como-funciona"')
        && str_contains($r0['corpo'], '/assets/css/lupa.css') && str_contains($r0['corpo'], '/assets/js/lupa.js') && !str_contains($r0['corpo'], '_layout')
        && $req('/assets/css/lupa.css', null, '', $lupa)['status'] === 200 && $req('/assets/js/lupa.js', null, '', $lupa)['status'] === 200 && $req('/assets/painel/lupa.svg', null, '', $lupa)['status'] === 200);
    $checa('lupalegal.rio: dobra "O acervo acompanha a sua tarefa" tem 4 grupos expansíveis sem JavaScript e as 21 telas no HTML, e a ilustração de segurança vazia em HTML (desenho só por CSS)',
        str_contains($r0['corpo'], 'id="por-dentro"') && str_contains($r0['corpo'], '<h2 id="titulo-dentro">O acervo acompanha a sua tarefa</h2>')
        && str_contains($r0['corpo'], '<h1 id="titulo-hero">Do documento à <em class="serifa">verificação</em>.</h1>')
        && substr_count($r0['corpo'], '<details class="menu-grupo"') === 4 && substr_count($r0['corpo'], '<details class="menu-grupo" open>') === 1
        && substr_count($r0['corpo'], '<summary><strong>') === 4 && substr_count($r0['corpo'], '<li><strong>') === 21
        && preg_match('~<div class="cofre" aria-hidden="true"><div class="cofre-cena">(?:<i class="cofre-[a-z]+(?: [a-z0-9]+)?"></i>)+</div></div>~', $r0['corpo']) === 1);
    // Cena 3D do hero: decorativa (aria-hidden), com fallback estático e script do próprio site (CSP), sem style inline.
    $cj = $req('/assets/js/cena-rj.js', null, '', $lupa);
    $checa('mapa público: exemplo independente do acervo sem links municipais restritos',
        str_contains($r0['corpo'], 'Exemplo fictício') && str_contains($r0['corpo'], 'Onde o serviço foi prestado?')
        && !str_contains($r0['corpo'], 'class="mun-link"'));
    $checa('lupalegal.rio: cena do hero: figure aria-hidden com fallback malha-rj.svg (alt vazio), cena-rj.js referenciado e servido, sem style inline nem biblioteca externa',
        preg_match('~<figure class="cena" aria-hidden="true">\s*<img class="cena-fallback" src="/assets/painel/malha-rj\.svg[^"]*" alt="" width="510" height="317">~', $r0['corpo']) === 1
        && preg_match('~<script src="/assets/js/cena-rj\.js[^"]*" defer></script>~', $r0['corpo']) === 1 && !preg_match('~\sstyle\s*=~i', $r0['corpo']) && !preg_match('~(?:src|href)="https?://~', $r0['corpo'])
        && $cj['status'] === 200 && str_contains($cj['corpo'], "getContext('webgl'") && str_contains($cj['corpo'], 'prefers-reduced-motion') && !str_contains($cj['corpo'], 'http')
        && $req('/assets/painel/malha-rj.svg', null, '', $lupa)['status'] === 200
        && strpos($r0['corpo'], 'id="entrar"') < strpos($r0['corpo'], 'class="cena"') && strpos($r0['corpo'], 'class="cena"') < strpos($r0['corpo'], 'id="como-funciona"'));
    // Seção das fontes: HTML real (sem JS), 7 siglas na ordem, entre o hero e "Como funciona"; palco flutuante em fontes.js (próprio, sem style inline).
    $fj = $req('/assets/js/fontes.js', null, '', $lupa);
    $checa('lupalegal.rio: seção "Um acervo, várias fontes públicas": section com aria-labelledby, h2, 8 siglas na ordem em ul.fontes, ícones aria-hidden sem link, entre o hero e Como funciona, e fontes.js 200',
        preg_match('~<section id="fontes" class="fontes-secao" aria-labelledby="titulo-fontes">~', $r0['corpo']) === 1 && str_contains($r0['corpo'], '<h2 id="titulo-fontes">Um acervo, várias fontes públicas</h2>')
        && str_contains($r0['corpo'], 'O LupaLegal reúne oito bases para você pesquisar as peças do mesmo caso sem recomeçar a busca em cada portal.') && substr_count($r0['corpo'], '<li class="fonte">') === 8
        && preg_match('~<ul class="fontes">(?:(?!</ul>).)*>IOERJ<(?:(?!</ul>).)*>SIGA<(?:(?!</ul>).)*>CGU<(?:(?!</ul>).)*>PNCP<(?:(?!</ul>).)*>RFB<(?:(?!</ul>).)*>TSE<(?:(?!</ul>).)*>BPS<(?:(?!</ul>).)*>IBGE<(?:(?!</ul>).)*</ul>~s', $r0['corpo']) === 1
        && substr_count($r0['corpo'], 'class="fonte-ico"') === 8 && substr_count($r0['corpo'], 'aria-hidden="true" focusable="false"><path') >= 8
        && preg_match('~<ul class="fontes">(?:(?!</ul>).)*(href=|onclick)~s', $r0['corpo']) === 0
        && strpos($r0['corpo'], 'class="cena"') < strpos($r0['corpo'], 'id="fontes"') && strpos($r0['corpo'], 'id="fontes"') < strpos($r0['corpo'], 'id="como-funciona"')
        && preg_match('~<script src="/assets/js/fontes\.js[^"]*" defer></script>~', $r0['corpo']) === 1
        && $fj['status'] === 200 && str_contains($fj['corpo'], 'aria-hidden') && str_contains($fj['corpo'], 'prefers-reduced-motion') && !str_contains($fj['corpo'], 'http'));
    $checa('lupalegal.rio: o resto fora de /painel é 404 (nem o portal público nem /index.php)', $req('/empresas', null, '', $lupa)['status'] === 404 && $req('/index.php', null, '', $lupa)['status'] === 404);
    $lk = PainelAcesso::criar('Lupa Teste', 'Inst', 48, 'joao');
    $pL = $req('/painel/entrar', ['codigo' => '  Meu link: https://lupalegal.rio/painel/entrar/' . strtoupper($lk) . '  '], '', $lupa + ['Origin' => 'http://lupalegal.rio']);
    $checa('POST /painel/entrar com o link inteiro (e hex em maiúsculas): 303 para /painel/ e a sessão funciona',
        $pL['status'] === 303 && $pL['local'] === '/painel/' && $pL['cookie'] !== '' && $req('/painel/', null, $pL['cookie'], $lupa)['status'] === 200);
    $lk2 = PainelAcesso::criar('Lupa Teste 2', 'Inst', 48, 'joao');
    $pC = $req('/painel/entrar', ['codigo' => $lk2], '', $lupa);
    $checa('POST /painel/entrar só com o código (sem Origin) também entra', $pC['status'] === 303 && $pC['cookie'] !== '');
    $lk3 = PainelAcesso::criar('Lupa Teste 3', 'Inst', 48, 'joao');
    $checa('POST /painel/entrar com código inválido ou vazio: 403, sem cookie', ($pI = $req('/painel/entrar', ['codigo' => 'abc'], '', $lupa))['status'] === 403 && $pI['cookie'] === ''
        && $req('/painel/entrar', ['codigo' => str_repeat('0', 64)], '', $lupa)['status'] === 403 && $req('/painel/entrar', [], '', $lupa)['status'] === 403);
    $pO = $req('/painel/entrar', ['codigo' => $lk3], '', $lupa + ['Origin' => 'https://evil.example']);
    $checa('POST /painel/entrar com Origin de outro site: 403, sem cookie (e o link continua valendo)', $pO['status'] === 403 && $pO['cookie'] === ''
        && $req('/painel/entrar', ['codigo' => $lk3], '', $lupa + ['Origin' => 'https://lupalegal.rio'])['status'] === 403
        && $req('/painel/entrar', ['codigo' => $lk3], '', $lupa + ['Origin' => 'http://lupalegal.rio'])['status'] === 303);
    $checa('POST /painel/entrar com o link da Maria, via formulário, não grava o token no log',
        !str_contains(json_encode($pdo->query('SELECT caminho FROM painel_acesso_log')->fetchAll(PDO::FETCH_COLUMN)), $lk));
    $gravaCfg = static function (array $extra) use ($cfg, $alvo): void { file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export($extra + $cfg, true) . ';'); };
    $gravaCfg(['painel_url' => 'https://lupalegal.rio/']);
    $rd = $req('/painel/entrar/abc?x=1', null, '', ['Host' => 'doerj.rio']);
    $checa('painel_url preenchido: outro host recebe 301 para o painel, com caminho e consulta preservados', $rd['status'] === 301 && $rd['local'] === 'https://lupalegal.rio/painel/entrar/abc?x=1');
    $checa('painel_url preenchido: no próprio host não redireciona (host sem porta, em maiúsculas)', $req('/painel/entrar/abc', null, '', ['Host' => 'LupaLegal.rio'])['status'] === 403
        && $req('/', null, '', ['Host' => 'lupalegal.rio'])['status'] === 200);
    // O lupalegal.rio não serve o portal: o link "Ficha pública" relativo dava 404 do painel (11/12/2026). Ali ele sai absoluto.
    $fLupa = $req('/painel/empresa/29962016000167', null, $pL['cookie'], $lupa)['corpo'];
    $checa('painel_url preenchido: no domínio do painel, a ficha pública aponta para o portal (https://doerj.rio/empresas/...)',
        str_contains($fLupa, 'href="https://doerj.rio/empresas/29962016000167"') && !str_contains($fLupa, 'href="/empresas/'));
    $gravaCfg([]);
    $checa('painel_url vazio: a ficha pública continua relativa', str_contains($req('/painel/empresa/29962016000167', null, $pL['cookie'], $lupa)['corpo'], 'href="/empresas/29962016000167"'));
    $checa('painel_url vazio: nada muda (sem 301; /painel/entrar/abc dá 403 em qualquer host)', $req('/painel/entrar/abc?x=1', null, '', ['Host' => 'doerj.rio'])['status'] === 403 && $req('/painel/entrar/abc')['status'] === 403);

    // Sócio em comum com empresa sancionada (11/12/2026): contexto da ficha do painel, sem pontos e fora de qualquer página pública. Dados sintéticos,
    // raízes 771000xx; A é a ALFA (29962016), que tem ficha pública. Pares: ANA (foto em A e em B1), BRUNO (evento em A; saída registrada em B2).
    // Não ligam: homônima com outro CPF, pessoa sem CPF, B de administração pública (natureza 1015) e B sem sanção.
    $limpaSs = static function () use ($pdo, $limparCache): void {
        $pdo->exec("DELETE FROM empresa_socio WHERE raiz LIKE '771000%' OR (raiz = '29962016' AND nome LIKE '%SINTETIC%')");
        $pdo->exec("DELETE FROM empresa_evento WHERE raiz LIKE '771000%' OR (raiz = '29962016' AND pessoa LIKE '%SINTETIC%')");
        $pdo->exec("DELETE FROM empresa_receita WHERE raiz LIKE '771000%'");
        $pdo->exec("DELETE FROM siga_sancao WHERE cnpj LIKE '771000%' OR (cnpj LIKE '29962016%' AND orgao = 'TESTE-SS')");
        $limparCache();
    };
    $limpaSs();
    $paginaAntes = $req('/painel/empresa/29962016000167', null, $cookie);
    $so = $pdo->prepare('INSERT INTO empresa_socio (raiz, nome, nome_normalizado, cpf_mascarado, qualificacao, entrada, edicao) VALUES (?,?,?,?,?,?,?)');
    foreach ([['29962016', 'ANA SINTETICA TESTE', '***111111**', 'Sócio-Administrador', '2019-03-01'], ['29962016', 'CARLA SEM CPF SINTETICA', null, 'Sócio', '2019-03-01'],
        ['29962016', 'DORA HOMONIMA SINTETICA', '***444444**', 'Sócio', '2019-03-01'],
        ['77100001', 'ANA SINTETICA TESTE', '***111111**', 'Sócio', '2015-08-01'], ['77100001', 'CARLA SEM CPF SINTETICA', null, 'Sócio', '2015-08-01'],
        ['77100001', 'DORA HOMONIMA SINTETICA', '***999999**', 'Sócio', '2015-08-01'],
        ['77100002', 'ANA SINTETICA TESTE', '***111111**', 'Sócio', '2015-08-01'], ['77100003', 'ANA SINTETICA TESTE', '***111111**', 'Sócio', '2015-08-01']] as [$r, $n, $c, $q, $en]) {
        $so->execute([$r, $n, Empresas::nomePessoa($n), $c, $q, $en, '2026-10']);
    }
    $pdo->exec("INSERT INTO empresa_evento (raiz, tipo, data, data_min, edicao, pessoa, cpf_mascarado, qualificacao) VALUES "
        . "('29962016','socio_entrada','2020-02-01',NULL,'2026-10','BRUNO SINTETICO TESTE','***333333**','Administrador'),"
        . "('77100004','socio_entrada','2018-05-01',NULL,'2026-10','BRUNO SINTETICO TESTE','***333333**','Sócio'),"
        . "('77100004','socio_saida','2021-01-10','2020-12-01','2026-10','BRUNO SINTETICO TESTE','***333333**','Sócio')");
    $pdo->exec("INSERT INTO empresa_receita (raiz, razao_social, natureza, situacao, abertura, edicao) VALUES ('77100002','BETA SINTETICA LTDA','2062','Ativa','2010-01-01','2026-10'),"
        . "('77100003','MUNICIPIO SINTETICO','1015','Ativa','2000-01-01','2026-10'),('77100004','GAMA SINTETICA LTDA','2062','Ativa','2010-01-01','2026-10')");
    $pdo->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES "
        . "('77100002000100','BETA SINTETICA LTDA','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','SEI-1/2/2020','2020-05-10','2020-05-10','2022-05-09','Teste','TESTE-SS','Decorrido'),"
        . "('77100002000100','BETA SINTETICA LTDA','Lei 8.666/93, art. 87, Inc. II. (Multa)','SEI-9/9/2018','2018-04-01','2018-04-01',NULL,'Teste','TESTE-SS','Decorrido'),"
        . "('77100003000100','MUNICIPIO SINTETICO','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','SEI-5/5/2020','2020-05-10','2020-05-10',NULL,'Teste','TESTE-SS','Decorrido'),"
        . "('77100004000100','GAMA SINTETICA LTDA','Lei 8.666/93, art. 87, Inc. II. (Multa)','SEI-7/7/2021','2021-06-01','2021-06-01',NULL,'Teste','TESTE-SS','Decorrido'),"
        . "('29962016000167','ALFA','Lei 8.666/93, art. 87, Inc. I. (Advertência)','SEI/1-2-2020','2020-09-01','2020-09-01',NULL,'Teste','TESTE-SS','Decorrido')");
    $limparCache();
    $t0 = microtime(true);
    $pares = Empresas::sociosEmSancionadas('29962016');
    $ms = (microtime(true) - $t0) * 1000;
    echo sprintf("tempo de sociosEmSancionadas na prova: %.1f ms\n", $ms);
    $chaves = array_map(static fn ($p) => $p['b_raiz'] . ':' . $p['pessoa'], $pares);
    $checa('socios em sancionadas: só ANA em B1 (suspensão de 2020) e BRUNO em B2 (multa de 2021, por evento); homônima, sem CPF, ente público e sem sanção ficam fora; mais grave primeiro',
        $chaves === ['77100002:ANA SINTETICA TESTE', '77100004:BRUNO SINTETICO TESTE'] && $pares[0]['b_nome'] === 'BETA SINTETICA LTDA' && count($pares[0]['outras']) === 1
        && $pares[0]['mesmo_processo'] !== null && $pares[1]['mesmo_processo'] === null && $pares[0]['foto_a'] && $pares[0]['foto_b'] && !$pares[1]['foto_a'] && !$pares[1]['foto_b']
        && $pares[1]['saidas_b'] === [['data' => '2021-01-10', 'data_min' => '2020-12-01']] && $pares[0]['entrada_b'] === '2015-08-01' && $pares[1]['entrada_a'] === '2020-02-01');
    $fSs = $req('/painel/empresa/29962016000167', null, $cookie);
    $rSs = $req('/painel/empresa/29962016000167?resumo=1', null, $cookie);
    $pubSs = $req('/empresas/29962016000167');
    array_push($htmls, $fSs['corpo'], $rSs['corpo']);
    $secSs = preg_match('#<h2 id="c-socsan".*?</section>#s', $fSs['corpo'], $mSs) ? $mSs[0] : '';
    $checa('ficha do painel com sessão: seção "Sócio em comum com empresa sancionada (2)", aviso da Lei 14.133, links das B, frases e rodapé, sem Warning/Notice',
        $fSs['status'] === 200 && str_contains($secSs, 'Sócio em comum com empresa sancionada <span class="apoio">(2)</span>') && str_contains($secSs, 'Sócio em comum não prova irregularidade')
        && str_contains($secSs, 'href="/painel/empresa/77100002"') && str_contains($secSs, 'href="/painel/empresa/77100004"')
        && str_contains($secSs, 'ANA SINTETICA TESTE é sócio-administrador desta empresa desde 01/03/2019 e consta como sócio da BETA SINTETICA LTDA desde 01/08/2015.')
        && str_contains($secSs, 'Consta na BETA SINTETICA LTDA desde antes da sanção e continua no quadro.') && str_contains($secSs, 'tem o mesmo processo (SEI/1-2-2020)')
        && str_contains($secSs, 'Saiu da GAMA SINTETICA LTDA até 10/01/2021, antes da sanção.') && str_contains($secSs, 'Fora do score.')
        && !preg_match('/sucessora|herdou|punida/i', $secSs) && substr_count($secSs, 'burlar') === 1
        && !str_contains($fSs['corpo'], 'Warning') && !str_contains($fSs['corpo'], 'Notice'));
    $checa('ficha do painel: sanções vêm na etapa das fontes e o bloco de sócio sancionado fica depois de "Vínculos com outras contratadas"; sem sessão dá 403 e não vaza',
        strpos($fSs['corpo'], 'id="c-san"') < strpos($fSs['corpo'], 'id="c-vin"') && strpos($fSs['corpo'], 'id="c-vin"') < strpos($fSs['corpo'], 'id="c-socsan"')
        && $req('/painel/empresa/29962016000167')['status'] === 403 && !str_contains($req('/painel/empresa/29962016000167')['corpo'], 'BETA SINTETICA'));
    $checa('resumo de triagem (?resumo=1) e página pública da empresa não trazem o bloco nem a pessoa; a ficha sem pares também não',
        $rSs['status'] === 200 && !str_contains($rSs['corpo'], 'socsan') && !str_contains($rSs['corpo'], 'Sócio em comum') && !str_contains($rSs['corpo'], 'ANA SINTETICA')
        && $pubSs['status'] === 200 && !str_contains($pubSs['corpo'], 'Sócio em comum') && !str_contains($pubSs['corpo'], 'ANA SINTETICA') && !str_contains($pubSs['corpo'], 'BETA SINTETICA')
        && $paginaAntes['status'] === 200 && !str_contains($paginaAntes['corpo'], 'c-socsan'));
    $cab = static fn (string $h): string => preg_match('#<p class="ficha-cnpj">.*?</p>#s', $h, $m) ? $m[0] : '';
    $checa('o bloco não dá pontos: o cabeçalho da ficha (CNPJ e pontuação) é o mesmo com e sem pares', $cab($paginaAntes['corpo']) !== '' && $cab($paginaAntes['corpo']) === $cab($fSs['corpo']));
    $limpaSs();
    $checa('depois de limpar os dados sintéticos a ficha volta a não ter o bloco', !str_contains($req('/painel/empresa/29962016000167', null, $cookie)['corpo'], 'c-socsan'));

    // Benefícios fiscais (14/12/2026): uma empresa que só existe nas bases de benefícios (sem ficha do Diário
    // nem do SIGA) abre a ficha, mostra as duas fontes (SEFAZ e CODIN/CPPDE) e o grafo; o pedido indeferido
    // fica na lista de texto e não vira nó de incentivo.
    $limpaBen = static function () use ($pdo): void {
        $pdo->exec("DELETE FROM beneficio_fiscal WHERE raiz = '78200001'");
        $pdo->exec("DELETE FROM beneficio_cppde WHERE raiz = '78200001'");
        $pdo->exec("DELETE FROM beneficio_fiscal WHERE raiz = '78200002'");
        $pdo->exec("DELETE FROM empresa_doacao WHERE raiz = '78200001'");
    };
    $limpaBen();
    $insBef = $pdo->prepare('INSERT INTO beneficio_fiscal (chave,cnpj,raiz,nome,nome_chave,inscricao_estadual,processo,legislacao,legislacoes,tipos,desoneracoes,inicio,fim,status,presente,coletado_em,atualizado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?)');
    $insBef->execute(['b-sint-1', '78200001000100', '78200001', 'BENEFICIO SINTETICO LTDA', 'beneficiosinteticoltda', '123', 'SEI-7/8/2026', 'Lei nº 9.025/2020', '[]', 'Isenção; Diferimento', '[]', '2026-01-01', '2030-12-31', 'ENQUADRADO', '2026-12-14 23:00:00', '2026-12-14 23:00:00']);
    $insCpp = $pdo->prepare('INSERT INTO beneficio_cppde (chave,planilha,linha,processo,empresa,empresa_chave,cnpj,raiz,cnpj_origem,norma,resultado,renuncia,investimento,empregos,publicacao_texto,publicacao_mais_recente,presente,coletado_em,atualizado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?)');
    $insCpp->execute(['c-sint-1', 'Lei 9.025', 2, 'SEI-7/8/2026', 'BENEFICIO SINTETICO LTDA', 'beneficiosinteticoltda', '78200001000100', '78200001', 'processo', 'Lei nº 9.025/2020', 'Deferido', 1000000, 500000, 10, '01/11/2025', '2025-11-01', '2026-12-14 23:00:00', '2026-12-14 23:00:00']);
    $insCpp->execute(['c-sint-2', 'Lei 6.979', 2, 'SEI-9/9/2026', 'BENEFICIO SINTETICO LTDA', 'beneficiosinteticoltda', '78200001000100', '78200001', 'processo', 'Lei nº 6.979/2015', 'Indeferido', null, null, null, '01/10/2025', '2025-10-01', '2026-12-14 23:00:00', '2026-12-14 23:00:00']);
    $bf = $req('/painel/empresa/78200001', null, $cookie);
    $checa('benefícios: empresa só nas bases de benefícios abre ficha, mostra SEFAZ + CPPDE, valores, aviso e sem Warning',
        $bf['status'] === 200 && str_contains($bf['corpo'], 'BENEFICIO SINTETICO LTDA') && str_contains($bf['corpo'], 'id="c-ben"')
        && str_contains($bf['corpo'], 'Lei nº 9.025/2020') && str_contains($bf['corpo'], 'Lei nº 6.979/2015')
        && str_contains($bf['corpo'], 'Isenção') && str_contains($bf['corpo'], 'R$ 1.000.000,00')
        && str_contains($bf['corpo'], 'Indeferido') && str_contains($bf['corpo'], 'não é, por si, indício')
        && !str_contains($bf['corpo'], 'Warning') && !str_contains($bf['corpo'], 'Notice'));
    // Com a empresa e um só benefício são 2 nós: o grafo não é desenhado e a ficha diz isso (o nó segue no JSON, conferido abaixo).
    $checa('benefícios: com 2 nós o grafo da ficha não é desenhado e a frase explica; sem botão nem diálogo',
        str_contains($bf['corpo'], 'O grafo não é desenhado: com só 2 nós') && !str_contains($bf['corpo'], 'g-no--beneficio')
        && !str_contains($bf['corpo'], 'id="grafo-grande"') && !str_contains($bf['corpo'], 'data-abre="grafo-grande"'));
    $bj = $req('/painel/empresa/78200001?grafo=json', null, $cookie);
    $bjd = json_decode($bj['corpo'], true);
    $nodesBen = array_values(array_filter($bjd['nos'] ?? [], static fn (array $n): bool => ($n['tipo'] ?? '') === 'beneficio_fiscal'));
    $checa('benefícios: JSON leva o nó da SEFAZ com o incentivo CPPDE anexado e deixa o indeferido fora do grafo',
        $bj['status'] === 200 && count($nodesBen) === 1 && ($nodesBen[0]['fonte'] ?? '') === 'SEFAZ-RJ'
        && ($nodesBen[0]['incentivo_resultado'] ?? '') === 'Deferido' && (float) ($nodesBen[0]['incentivo_renuncia'] ?? 0) === 1000000.0
        && !str_contains($bj['corpo'], 'Lei nº 6.979/2015') && in_array('SEFAZ-RJ BEFIS (benefícios fiscais de ICMS)', $bjd['fontes'] ?? [], true)
        && in_array('CODIN CPPDE (pedidos e decisões de incentivo)', $bjd['fontes'] ?? [], true));
    $bg = $req('/painel/empresa/78200001?grafo=graphml', null, $cookie);
    $checa('benefícios: GraphML declara e leva os campos do nó, sem CPF',
        $bg['status'] === 200 && str_contains($bg['corpo'], 'beneficio_fiscal') && str_contains($bg['corpo'], 'incentivo_renuncia')
        && str_contains($bg['corpo'], '<node') && str_contains($bg['corpo'], '<edge') && !str_contains($bg['corpo'], '***'));
    $bl = $req('/painel/beneficios?base=sefaz&q=78200001', null, $cookie);
    $bc = $req('/painel/beneficios?base=cppde&q=BENEFICIO', null, $cookie);
    $checa('benefícios: a base lista SEFAZ e CPPDE, com valores, e exige sessão',
        $bl['status'] === 200 && str_contains($bl['corpo'], 'BENEFICIO SINTETICO LTDA') && str_contains($bl['corpo'], 'Lei nº 9.025/2020')
        && $bc['status'] === 200 && str_contains($bc['corpo'], 'Lei nº 9.025/2020') && str_contains($bc['corpo'], 'Deferido')
        && $req('/painel/beneficios')['status'] === 403);
    $blCnpj = $req('/painel/beneficios?base=sefaz&q=' . rawurlencode('78.200.001/0001-00'), null, $cookie);
    $bcCnpj = $req('/painel/beneficios?base=cppde&q=' . rawurlencode('78.200.001/0001-00'), null, $cookie);
    $checa('benefícios: a busca por CNPJ com pontuação encontra a empresa nas duas bases',
        $blCnpj['status'] === 200 && str_contains($blCnpj['corpo'], 'BENEFICIO SINTETICO LTDA') && str_contains($blCnpj['corpo'], 'Lei nº 9.025/2020')
        && $bcCnpj['status'] === 200 && str_contains($bcCnpj['corpo'], 'BENEFICIO SINTETICO LTDA') && str_contains($bcCnpj['corpo'], 'Indeferido'));
    $checa('caminhos: ficha com benefício mostra lista expansível, cartões de valores e fontes, roteiro e retorno',
        str_contains($bf['corpo'], 'Caminhos de verificação a partir dos benefícios') && str_contains($bf['corpo'], 'data-caminhos')
        && str_contains($bf['corpo'], 'caminho-BEN-VAL-01') && str_contains($bf['corpo'], 'caminho-BEN-FON-01')
        && str_contains($bf['corpo'], 'class="caminho__abertura" open')
        && !str_contains($bf['corpo'], 'data-caminhos-anterior')
        && str_contains($bf['corpo'], 'O que isso não prova') && str_contains($bf['corpo'], 'Copiar roteiro de verificação')
        && str_contains($bf['corpo'], 'Deu retorno?') && !str_contains($bf['corpo'], 'Warning'));
    $checa('caminhos: base de benefícios mostra a lista expansível e o link da biblioteca',
        str_contains($bl['corpo'], 'Caminhos de verificação a partir desta base') && str_contains($bl['corpo'], 'data-caminhos')
        && str_contains($bl['corpo'], 'caminho-BEN-CON-01') && str_contains($bl['corpo'], 'class="caminho__abertura" open')
        && str_contains($bl['corpo'], 'Ver a biblioteca de caminhos de verificação'));
    // T26 (18/12/2026): doação a eleito antes do benefício, fora do score. Cartão na ficha e filtro em /painel/beneficios.
    $pdo->prepare('INSERT INTO empresa_doacao (raiz,ano,tipo,origem,doador_nome,cpf_mascarado,era_socio,candidato_nome,candidato_cargo,eleito,data) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute(['78200001', 2022, 'socio', 'direta', 'DOADOR FICTICIO', '***000001**', 'sim', 'CANDIDATO FICTICIO', 'DEPUTADO ESTADUAL', 1, '2022-08-20']);
    $insBef->execute(['b-sint-2', '78200002000100', '78200002', 'OUTRA EMPRESA SINTETICA', 'outraempresasintetica', '124', 'SEI-7/9/2026', 'Lei nº 9.025/2020', '[]', 'Isenção', '[]', '2026-01-01', '2030-12-31', 'ENQUADRADO', '2026-12-14 23:00:00', '2026-12-14 23:00:00']);
    $bfd = $req('/painel/empresa/78200001', null, $cookie);
    $semFiltro = $req('/painel/beneficios?base=sefaz&q=SINTETIC', null, $cookie);
    $comFiltro = $req('/painel/beneficios?base=sefaz&q=SINTETIC&doacao=1', null, $cookie);
    $comFiltroC = $req('/painel/beneficios?base=cppde&doacao=1', null, $cookie);
    $checa('T26: a ficha mostra o cartão BEN-DOA-01 como uso restrito, sem nome de pessoa nem CPF no cartão',
        str_contains($bfd['corpo'], 'caminho-BEN-DOA-01') && str_contains($bfd['corpo'], 'Doação a eleito antes do benefício')
        && str_contains($bfd['corpo'], 'sócio que já era sócio doou a candidato eleito a deputado estadual')
        && str_contains($bfd['corpo'], 'início de fruição na SEFAZ') && str_contains($bfd['corpo'], 'uso restrito') && !str_contains($bfd['corpo'], 'Warning')
        && !str_contains(explode('</article>', explode('id="caminho-BEN-DOA-01"', $bfd['corpo'])[1] ?? '')[0], 'FICTICIO'));
    $checa('T26: sem o filtro as duas empresas aparecem; com doacao=1 só a que dispara, nas duas abas, e o filtro segue nas abas e na contagem',
        str_contains($semFiltro['corpo'], 'OUTRA EMPRESA SINTETICA') && str_contains($semFiltro['corpo'], 'BENEFICIO SINTETICO LTDA')
        && $comFiltro['status'] === 200 && str_contains($comFiltro['corpo'], 'BENEFICIO SINTETICO LTDA') && !str_contains($comFiltro['corpo'], 'OUTRA EMPRESA SINTETICA')
        && str_contains($comFiltro['corpo'], 'name="doacao" type="checkbox" value="1" checked') && str_contains($comFiltro['corpo'], '<label for="b-doacao">Só empresas com doação a eleito antes do benefício (dado restrito)</label>')
        && str_contains($comFiltro['corpo'], 'base=cppde&amp;q=SINTETIC&amp;doacao=1') && str_contains($comFiltro['corpo'], 'recorte de doação a eleito antes do benefício ligado')
        && str_contains($comFiltro['corpo'], 'não conduta de ninguém')
        && $comFiltroC['status'] === 200 && str_contains($comFiltroC['corpo'], 'Lei nº 9.025/2020') && !str_contains($comFiltroC['corpo'], 'Lei nº 6.979/2015 </td>')
        && !str_contains($semFiltro['corpo'], 'recorte de doação') && $req('/painel/beneficios?doacao=1')['status'] === 403);
    $limpaBen();
    $checa('benefícios: sem as linhas sintéticas, a empresa volta a não existir no painel',
        $req('/painel/empresa/78200001', null, $cookie)['status'] === 404);

    // Caminhos de verificação: biblioteca, rota, feedback estruturado e cartão em contrato.
    $lib = $req('/painel/caminhos', null, $cookie);
    $libSem = $req('/painel/caminhos');
    $checa('caminhos: biblioteca exige sessão e lista as dez trilhas, com retorno e limite',
        $libSem['status'] === 403 && $lib['status'] === 200
        && str_contains($lib['corpo'], 'Benefício e contrato no mesmo período')
        && str_contains($lib['corpo'], 'Dados restritos: servidores e doações')
        && str_contains($lib['corpo'], 'class="caminho__abertura" open')
        && str_contains($lib['corpo'], 'uso restrito') && substr_count($lib['corpo'], 'caminho__retorno') === 10
        && str_contains($lib['corpo'], 'Doação a eleito antes do benefício')
        && str_contains($lib['corpo'], 'O que isso não prova'));
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $lib['corpo'], $mCam);
    $csrfCam = $mCam[1] ?? '';
    $nCam = static function () use ($pdo): int { return (int) $pdo->query('SELECT COUNT(*) FROM caminho_feedback')->fetchColumn(); };
    $antesCam = $nCam();
    $camOk = $req('/painel/', ['acao' => 'caminho_feedback', 'caminho' => 'BEN-CON-01', 'alvo' => 'biblioteca',
        'chave' => 'BEN-CON-01', 'resposta' => 'ajudou', 'volta' => '/painel/caminhos', 'csrf' => $csrfCam], $cookie);
    $camDuplo = $req('/painel/', ['acao' => 'caminho_feedback', 'caminho' => 'BEN-CON-01', 'alvo' => 'biblioteca',
        'chave' => 'BEN-CON-01', 'resposta' => 'ajudou', 'volta' => '/painel/caminhos', 'csrf' => $csrfCam], $cookie);
    $camInvalido = $req('/painel/', ['acao' => 'caminho_feedback', 'caminho' => 'BEN-X', 'alvo' => 'empresa',
        'chave' => '29962016', 'resposta' => 'ajudou', 'volta' => '/painel/caminhos', 'csrf' => $csrfCam], $cookie);
    $checa('caminhos: retorno com sessão e CSRF grava uma vez, ignora duplicata e recusa caminho inventado',
        $camOk['status'] === 303 && $camOk['local'] === '/painel/caminhos?aviso=ok'
        && $camDuplo['status'] === 303 && $camInvalido['status'] === 303 && $nCam() === $antesCam + 1);
    $camErrado = $req('/painel/', ['acao' => 'caminho_feedback', 'caminho' => 'BEN-CON-01', 'alvo' => 'biblioteca',
        'chave' => 'BEN-CON-01', 'resposta' => 'ajudou', 'volta' => '/painel/caminhos', 'csrf' => str_repeat('0', 64)], $cookie);
    $checa('caminhos: retorno com CSRF errado é 403 e não grava', $camErrado['status'] === 403 && $nCam() === $antesCam + 1);
    $pdo->exec("INSERT INTO beneficio_fiscal (chave,cnpj,raiz,nome,nome_chave,processo,legislacao,tipos,inicio,fim,status,presente,coletado_em,atualizado_em) VALUES ('bf-cam-alfa','29962016000167','29962016','ALFA SINTETICA','alfasintetica','SEI-CAM/2025','Lei nº 1/2025','Isenção','2020-01-01','2030-12-31','ENQUADRADO',1,'2026-12-15 10:00:00','2026-12-15 10:00:00')");
    $cf = $req('/painel/contrato?chave=' . rawurlencode($chaveCt), null, $cookie);
    $pdo->exec("DELETE FROM beneficio_fiscal WHERE chave = 'bf-cam-alfa'");
    $checa('caminhos: contrato de empresa com benefício mostra o caminho de contrato e o retorno',
        $cf['status'] === 200 && str_contains($cf['corpo'], 'Caminhos de verificação a partir do benefício')
        && str_contains($cf['corpo'], 'caminho-BEN-CON-01') && str_contains($cf['corpo'], 'Benefício e contrato no mesmo período')
        && str_contains($cf['corpo'], 'Deu retorno?') && !str_contains($cf['corpo'], 'Warning'));
    $pdo->exec('DELETE FROM caminho_feedback');

    // A9 (17/12/2026): ata com dois fornecedores no mesmo número e processo. Cada ficha abre pela chave qualificada (#raiz) e mostra o seu fornecedor; a chave
    // antiga (sem #) mostra a página de escolha com os dois, sem abrir nenhum; a revisão de um fornecedor não aparece na ficha do outro.
    $procAta = 'SEI-745100/000001/2026';
    foreach ([['a', 'EMPRESA A ATA HTTP', '74510001000100', 9601, 'S', 'Dispensa - Especial'], ['b', 'EMPRESA B ATA HTTP', '74510002000100', 9602, 'N', 'Dispensa - Especial']] as [$k, $nmAta, $cnAta, $codAta, $emAta, $tpAta]) {
        $pdo->prepare("INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug) VALUES (?,?,NULL,'SECRETARIA DE ESTADO DE SAÚDE','secretaria-de-estado-de-saude')")->execute(['ata9h-' . $k, '2026-05-10']);
        $pdo->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute(['ata9h-' . $k, 'Texto fictício']);
        $pdo->prepare('INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,rescisao) VALUES (?,0,?,?,?,?,?,?,?,?,?,?,?,0)')
            ->execute(['ata9h-' . $k, 'contrato', 'ATAHTTP9/2026', 'Ata de Registro de Preços nº ATAHTTP9/2026', 'Estado e Empresa Fictícia', 'Objeto fictício da ata', 'R$ 10,00', $procAta, '2026-05-10', '2026-05-10', '2027-05-10', 'datas explícitas']);
        $pdo->prepare('INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj) VALUES (?,?,0,?,?,?,?)')->execute(['ata9h-' . $k, 'instrumento', 'contratada', $nmAta, strtolower($nmAta), $cnAta]);
        $pdo->prepare('INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj,valor_total,valor_pago,tipo_aquisicao,emergencial) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$codAta, $procAta, preg_replace('/\D/', '', $procAta), $nmAta, strtolower($nmAta), $cnAta, 100000, 0, $tpAta, $emAta]);
    }
    $limparCache();
    $lAta = $req('/painel/contratos', null, $cookie);
    preg_match_all('~href="(/painel/contrato\?chave=([^"&]+))~', $lAta['corpo'], $mAta);
    $chavesAta = array_values(array_filter(array_unique(array_map('urldecode', $mAta[2])), static fn ($c) => str_contains($c, 'ATAHTTP9')));   // a fila toda vem na lista
    sort($chavesAta);
    $baseAta = $chavesAta ? Empresas::chaveBaseContrato($chavesAta[0]) : '';
    $fA = $chavesAta ? $req('/painel/contrato?chave=' . rawurlencode($chavesAta[0]), null, $cookie) : ['status' => 0, 'corpo' => ''];
    $fB = count($chavesAta) > 1 ? $req('/painel/contrato?chave=' . rawurlencode($chavesAta[1]), null, $cookie) : ['status' => 0, 'corpo' => ''];
    $checa('A9: a fila traz dois links de ficha para a ata, com chaves qualificadas distintas (#74510001 e #74510002) e a mesma base',
        count($chavesAta) === 2 && str_ends_with($chavesAta[0], '#74510001') && str_ends_with($chavesAta[1], '#74510002') && Empresas::chaveBaseContrato($chavesAta[1]) === $baseAta && !str_contains($baseAta, '#'));
    $checa('A9: cada ficha mostra o seu fornecedor e não o do outro',
        $fA['status'] === 200 && $fB['status'] === 200 && str_contains($fA['corpo'], 'EMPRESA A ATA HTTP') && !str_contains($fA['corpo'], 'EMPRESA B ATA HTTP')
        && str_contains($fB['corpo'], 'EMPRESA B ATA HTTP') && !str_contains($fB['corpo'], 'EMPRESA A ATA HTTP'));
    $cAnt = $req('/painel/contrato?chave=' . rawurlencode($baseAta), null, $cookie);
    $checa('A9: a chave antiga (sem #) não abre ficha: mostra "2 fornecedores" com a empresa, a raiz e um link para cada ficha qualificada',
        $cAnt['status'] === 200 && str_contains($cAnt['corpo'], 'Esta chave tem 2 fornecedores') && str_contains($cAnt['corpo'], 'EMPRESA A ATA HTTP') && str_contains($cAnt['corpo'], 'EMPRESA B ATA HTTP')
        && str_contains($cAnt['corpo'], '74510001') && str_contains($cAnt['corpo'], '74510002') && str_contains($cAnt['corpo'], 'chave=' . rawurlencode($chavesAta[0])) && str_contains($cAnt['corpo'], 'chave=' . rawurlencode($chavesAta[1]))
        && !str_contains($cAnt['corpo'], 'Etapa 01') && !preg_match('/\sstyle\s*=|\sonclick\s*=|<script(?![^>]*\ssrc=)/i', $cAnt['corpo']));
    $pdo->prepare("INSERT INTO risco_revisao (alvo,chave,fator,decisao,motivo,autor,criado) VALUES ('contrato',?,'emergencial','falso_positivo','Motivo-A9-so-do-fornecedor-A, conferido.','ana',NOW())")->execute([$chavesAta[0]]);
    $limparCache();
    $fA2 = $req('/painel/contrato?chave=' . rawurlencode($chavesAta[0]), null, $cookie);
    $fB2 = $req('/painel/contrato?chave=' . rawurlencode($chavesAta[1]), null, $cookie);
    $checa('A9: a revisão marcada no fornecedor A aparece na ficha de A e não na de B',
        str_contains($fA2['corpo'], 'Motivo-A9-so-do-fornecedor-A') && !str_contains($fB2['corpo'], 'Motivo-A9-so-do-fornecedor-A') && $fB2['status'] === 200);
    $pdo->exec("DELETE FROM risco_revisao WHERE motivo LIKE 'Motivo-A9-%'");
    $pdo->exec("DELETE FROM contratacao_empresa WHERE ato_id LIKE 'ata9h-%'"); $pdo->exec("DELETE FROM contratacao_instrumento WHERE ato_id LIKE 'ata9h-%'");
    $pdo->exec("DELETE FROM ato_corpo WHERE ato_id LIKE 'ata9h-%'"); $pdo->exec("DELETE FROM atos WHERE id LIKE 'ata9h-%'"); $pdo->exec("DELETE FROM siga_contrato WHERE codigo IN (9601, 9602)");
    $limparCache();

    // Emendas da ALERJ (RF-EMD-4/5, 17/12/2026): lista restrita, aviso, filtros em <a href> e bloco na ficha só quando há emenda.
    $pdo->exec("DELETE FROM alerj_emenda WHERE identificador LIKE 'EMDH-%'");
    $pdo->exec("DELETE FROM empresa_receita WHERE raiz IN ('90000001', '90000002')");
    $pdo->exec("DELETE FROM siga_extracao WHERE arquivo = 'ALERJ-EMENDAS'");
    $limparEmd = static function () use ($pdo): void {
        $pdo->exec("DELETE FROM alerj_emenda WHERE identificador LIKE 'EMDH-%'"); $pdo->exec("DELETE FROM empresa_receita WHERE raiz IN ('90000001', '90000002')");
        $pdo->exec("DELETE FROM siga_extracao WHERE arquivo = 'ALERJ-EMENDAS'");
    };
    $rEmdVazia = $req('/painel/emendas', null, $cookie);
    $checa('emendas: base não carregada diz por quê, sem tabela de linhas', $rEmdVazia['status'] === 200 && str_contains($rEmdVazia['corpo'], 'ainda não foi carregada') && !str_contains($rEmdVazia['corpo'], '<tbody>'));
    $ie = $pdo->prepare('INSERT INTO alerj_emenda (identificador,ano,numero,autor,valor,orgao,objeto,beneficiario,cnpj,modalidade,categoria,dotacao,empenhado,liquidado,pago) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $ie->execute(['EMDH-1', 2026, 1, 'DEPUTADA TESTE ALFA', 100000, 'SECRETARIA TESTE UM', 'Objeto <b>de teste</b>', 'ASSOCIACAO MODELO HTTP', '90000001000129', '5 - OSC', 'Impedida', 100000, 60000, 40000, 30000]);
    $ie->execute(['EMDH-2', 2025, 3, 'DEPUTADO TESTE GAMA', 20000, 'SECRETARIA TESTE DOIS', 'Outro objeto', 'FUNDACAO MODELO HTTP', '90000002000173', '3 - Finalidade Definida', 'Revisada', null, null, null, null]);
    $pdo->exec("INSERT INTO empresa_receita (raiz,razao_social,natureza,edicao) VALUES ('90000002','FUNDACAO MODELO HTTP LTDA','3069','2026-12')");
    $pdo->exec("REPLACE INTO siga_extracao VALUES ('ALERJ-EMENDAS','2026-12-10',2,'2026-12-11 03:00:00')");
    $avisoEmd = "O valor pago é da emenda, não prova o repasse à entidade. Emenda &#039;Impedida&#039; tem impedimento técnico, não indica irregularidade. Receber emenda não é indício.";
    $rEmd = $req('/painel/emendas', null, $cookie);
    $rEmdI = $req('/painel/emendas?f=impedida', null, $cookie);
    $rEmdS = $req('/painel/emendas?f=sancao', null, $cookie);
    array_push($htmls, $rEmd['corpo'], $rEmdI['corpo'], $rEmdS['corpo']);
    $checa('emendas: sem sessão dá 403 e não vaza; com sessão 200 com o aviso e a data da carga',
        $req('/painel/emendas')['status'] === 403 && !str_contains($req('/painel/emendas')['corpo'], 'MODELO HTTP')
        && $rEmd['status'] === 200 && str_contains($rEmd['corpo'], 'Dados das emendas impositivas publicados pela ALERJ em 10/12/2026.') && str_contains($rEmd['corpo'], $avisoEmd));
    $checa('emendas: tabela no HTML cru, com cabeçalhos, as duas entidades ligadas à ficha, valor e autor; HTML do objeto não entra',
        str_contains($rEmd['corpo'], '<table class="tabela">') && str_contains($rEmd['corpo'], '<th scope="col">Entidade</th>') && str_contains($rEmd['corpo'], '<th scope="col">Deputados autores</th>')
        && str_contains($rEmd['corpo'], 'href="/painel/empresa/90000001"') && str_contains($rEmd['corpo'], 'href="/painel/empresa/90000002"') && str_contains($rEmd['corpo'], 'ASSOCIACAO MODELO HTTP')
        && str_contains($rEmd['corpo'], 'sem cadastro da Receita') && str_contains($rEmd['corpo'], 'R$ 100.000,00') && str_contains($rEmd['corpo'], 'DEPUTADA TESTE ALFA'));
    $checa('emendas: filtros são links <a href> (?f=); impedida mostra só a entidade com emenda impedida; sanção vazia diz que a base está carregada',
        str_contains($rEmd['corpo'], 'href="/painel/emendas?f=contrato"') && str_contains($rEmd['corpo'], 'href="/painel/emendas?f=impedida"') && str_contains($rEmdI['corpo'], 'aria-current="page"')
        && str_contains($rEmdI['corpo'], 'ASSOCIACAO MODELO HTTP') && !str_contains($rEmdI['corpo'], 'FUNDACAO MODELO HTTP')
        && str_contains($rEmdS['corpo'], 'A base está carregada; o filtro é que não tem resultado') && !preg_match('/\sstyle\s*=|\sonclick\s*=|<script(?![^>]*\ssrc=)/i', $rEmd['corpo']));
    $fEmd = $req('/painel/empresa/90000001', null, $cookie);
    $fEmd2 = $req('/painel/empresa/90000002', null, $cookie);
    $fSem = $req('/painel/empresa/29962016000167', null, $cookie);
    array_push($htmls, $fEmd['corpo'], $fEmd2['corpo']);
    $checa('ficha: entidade só nas emendas abre (não dá 404) com o bloco, o aviso, autor, valor, empenhado, pago e o link da ALERJ; fica na etapa 03',
        $fEmd['status'] === 200 && str_contains($fEmd['corpo'], 'id="c-emd"') && str_contains($fEmd['corpo'], 'Emendas parlamentares (ALERJ)') && str_contains($fEmd['corpo'], 'ASSOCIACAO MODELO HTTP')
        && str_contains($fEmd['corpo'], 'DEPUTADA TESTE ALFA') && str_contains($fEmd['corpo'], 'R$ 60.000,00') && str_contains($fEmd['corpo'], 'R$ 30.000,00') && str_contains($fEmd['corpo'], 'Impedida')
        && str_contains($fEmd['corpo'], 'transparencia.alerj.rj.gov.br') && str_contains($fEmd['corpo'], $avisoEmd) && str_contains($fEmd['corpo'], 'só nas emendas da ALERJ')
        && strpos($fEmd['corpo'], 'id="ficha-etapa-03"') < strpos($fEmd['corpo'], 'id="c-emd"') && strpos($fEmd['corpo'], 'id="c-emd"') < strpos($fEmd['corpo'], 'id="ficha-etapa-04"')
        && str_contains($fEmd['corpo'], '<th scope="col">Órgão executor</th>'));
    $checa('ficha: execução ausente aparece como traço e a ficha da raiz com Receita também abre; ficha sem emenda não tem o bloco; sem sessão dá 403',
        $fEmd2['status'] === 200 && str_contains($fEmd2['corpo'], 'id="c-emd"') && str_contains($fEmd2['corpo'], 'FUNDACAO MODELO HTTP')
        && $fSem['status'] === 200 && !str_contains($fSem['corpo'], 'c-emd') && $req('/painel/empresa/90000001')['status'] === 403);
    $limparEmd();
    $checa('ficha: sem a emenda a raiz volta a dar 404', $req('/painel/empresa/90000001', null, $cookie)['status'] === 404);

    // CADIM da ALERJ (RF-CAD-5, 18/12/2026): seção em /painel/sancionados com aviso, filtros em <a href>, e bloco na ficha só quando há registro.
    $limparCad = static function () use ($pdo): void {
        $pdo->exec("DELETE FROM alerj_sancao WHERE id_alerj IN (990001, 990002, 990003)"); $pdo->exec("DELETE FROM siga_contrato WHERE codigo IN (9701, 9702)");
        $pdo->exec("DELETE FROM siga_extracao WHERE arquivo = 'ALERJ-CADIM'");
    };
    $limparCad();
    $rCadVazia = $req('/painel/sancionados', null, $cookie);
    $checa('cadim: base não carregada diz por quê, sem tabela da seção', $rCadVazia['status'] === 200 && str_contains($rCadVazia['corpo'], 'id="s-cadim"') && str_contains($rCadVazia['corpo'], 'CADIM da ALERJ ainda não foi carregada'));
    $isc = $pdo->prepare('INSERT INTO alerj_sancao (id_alerj,cnpj,nome,tipo,situacao,processo,inicio,fim) VALUES (?,?,?,?,?,?,?,?)');
    $isc->execute([990001, '91000001000191', 'EMPRESA CADIM HTTP UM', 'Declaração de Inidoneidade', 'Vigente', 'PROC-CAD-1/2024', '2024-01-01', '2999-01-01']);
    $isc->execute([990002, '91000002000136', 'EMPRESA CADIM HTTP DOIS', 'Suspensão temporária', 'Vigente', 'PROC-CAD-2/2024', '2024-01-01', '2999-01-01']);
    $isc->execute([990003, '91000003000181', 'EMPRESA CADIM SEM CONTRATO', 'Proibição de contratar', 'Vigente', 'PROC-CAD-3/2024', '2024-01-01', '2999-01-01']);
    $pdo->exec("INSERT INTO siga_contrato (codigo,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total) VALUES (9701,'SEI-97/001/2025','970012025','UNID TESTE','EMPRESA CADIM HTTP UM','x','91000001000191','Ativo','2025-03-01',12345),(9702,'SEI-97/002/2025','970022025','UNID TESTE','EMPRESA CADIM HTTP DOIS','x','91000002000136','Ativo','2025-03-01',500)");
    $pdo->exec("REPLACE INTO siga_extracao VALUES ('ALERJ-CADIM','2026-12-18',9,'2026-12-18 03:00:00')");
    $avisoCad = 'Sanções do Cadastro de Inadimplentes da ALERJ, publicado no portal de transparência da Assembleia, lido em 18/12/2026. Só pessoa jurídica: a página da ALERJ também traz pessoas físicas, que o Lupa não guarda. Suspensão vale para o órgão que puniu; inidoneidade e proibição de contratar alcançam o Estado. No score: inidoneidade e proibição vigentes contam como sanção vigente; as demais, como sanção anterior. Suspensão aplicada pela ALERJ não impede contrato com o Executivo.';
    $rCad = $req('/painel/sancionados', null, $cookie);
    $rCadA = $req('/painel/sancionados?cadim=alcanca', null, $cookie);
    $rCadP = $req('/painel/sancionados?cadim=posterior', null, $cookie);
    array_push($htmls, $rCad['corpo'], $rCadA['corpo']);
    $checa('cadim: sem sessão dá 403 e não vaza; com sessão 200 com o aviso e a seção depois da lista federal',
        $req('/painel/sancionados')['status'] === 403 && !str_contains($req('/painel/sancionados')['corpo'], 'CADIM HTTP')
        && $rCad['status'] === 200 && str_contains($rCad['corpo'], htmlspecialchars($avisoCad, ENT_QUOTES)) && strpos($rCad['corpo'], 'id="s-lista"') < strpos($rCad['corpo'], 'id="s-cadim"'));
    $checa('cadim: tabela no HTML cru com as duas empresas com contrato, ligadas à ficha; a sem contrato não entra; valor e processo aparecem',
        str_contains($rCad['corpo'], 'href="/painel/empresa/91000001"') && str_contains($rCad['corpo'], 'href="/painel/empresa/91000002"') && str_contains($rCad['corpo'], 'EMPRESA CADIM HTTP UM')
        && !str_contains($rCad['corpo'], 'EMPRESA CADIM SEM CONTRATO') && str_contains($rCad['corpo'], "R$\u{a0}12.345,00") && str_contains($rCad['corpo'], 'PROC-CAD-1/2024')
        && str_contains($rCad['corpo'], '<th scope="col">Sanções no CADIM</th>') && str_contains($rCad['corpo'], '3 registros de pessoa jurídica'));
    $checa('cadim: filtros são links <a href> com âncora; alcança mostra só a inidoneidade; posterior idem (contrato de 2025 dentro da vigência)',
        str_contains($rCad['corpo'], 'href="/painel/sancionados?cadim=alcanca#cadim"') && str_contains($rCad['corpo'], 'href="/painel/sancionados?cadim=posterior#cadim"')
        && str_contains($rCadA['corpo'], 'aria-current="page"') && str_contains($rCadA['corpo'], 'EMPRESA CADIM HTTP UM') && !str_contains($rCadA['corpo'], 'EMPRESA CADIM HTTP DOIS')
        && str_contains($rCadP['corpo'], 'EMPRESA CADIM HTTP UM') && !str_contains($rCadP['corpo'], 'EMPRESA CADIM HTTP DOIS')
        && !preg_match('/\sstyle\s*=|\sonclick\s*=|<script(?![^>]*\ssrc=)/i', $rCad['corpo']));
    $fCad = $req('/painel/empresa/91000001', null, $cookie);
    $fCad2 = $req('/painel/empresa/91000003', null, $cookie);
    $fSemCad = $req('/painel/empresa/29962016000167', null, $cookie);
    array_push($htmls, $fCad['corpo']);
    $checa('cadim (RF-CAD-7): a ficha mostra o CADIM na lista comum de sanções da etapa 03 (tipo, fonte ALERJ (CADIM), processo, alcance, vigente) e não tem mais o bloco separado; ficha sem registro não o traz',
        $fCad['status'] === 200 && !str_contains($fCad['corpo'], 'id="c-cadim"') && str_contains($fCad['corpo'], 'Declaração de Inidoneidade') && str_contains($fCad['corpo'], 'ALERJ (CADIM)') && str_contains($fCad['corpo'], 'PROC-CAD-1/2024')
        && str_contains($fCad['corpo'], 'Alcança o Estado') && !str_contains($fCad['corpo'], 'CADIM da ALERJ</h2>')
        && ($e3 = strpos($fCad['corpo'], 'id="ficha-etapa-03"')) !== false && ($c3 = strpos($fCad['corpo'], 'ALERJ (CADIM)', $e3)) !== false && $c3 < strpos($fCad['corpo'], 'id="ficha-etapa-04"')
        && $fSemCad['status'] === 200 && !str_contains($fSemCad['corpo'], 'ALERJ (CADIM)') && $req('/painel/empresa/91000001')['status'] === 403);
    $limparCad();
    $checa('cadim: sem os registros a seção volta a dizer que a base não foi carregada', str_contains($req('/painel/sancionados', null, $cookie)['corpo'], 'CADIM da ALERJ ainda não foi carregada'));

    // Contratos da ALERJ (RF-ACT-5, 18/12/2026): lista restrita, aviso, filtros em <a href> e bloco na ficha só quando há contrato.
    $limparAct = static function () use ($pdo): void {
        $pdo->exec("DELETE FROM alerj_contrato WHERE numero LIKE 'ACTH-%'"); $pdo->exec("DELETE FROM siga_extracao WHERE arquivo = 'ALERJ-CONTRATOS'");
    };
    $limparAct();
    $rActVazia = $req('/painel/alerj-contratos', null, $cookie);
    $checa('alerj-contratos: base não carregada diz por quê, sem tabela de linhas', $rActVazia['status'] === 200 && str_contains($rActVazia['corpo'], 'ainda não foi carregada') && !str_contains($rActVazia['corpo'], '<tbody>'));
    $iac = $pdo->prepare('INSERT INTO alerj_contrato (numero,cnpj,contratado,valor,objeto,modalidade,situacao,tipo,visto_primeiro,visto_ultimo) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $iac->execute(['ACTH-1', '90000001000129', 'EMPRESA ALERJ HTTP UM', 12345.67, 'Objeto <b>de teste</b>', 'Pregão', 'Em Vigor', 'Despesa', '2026-12-01', '2026-12-18']);
    $iac->execute(['ACTH-2', '90000002000173', 'EMPRESA ALERJ HTTP DOIS', 500, 'Outro objeto', 'Dispensa', 'Em Vigor', 'Despesa', '2026-12-01', '2026-12-01']);
    $pdo->exec("REPLACE INTO siga_extracao VALUES ('ALERJ-CONTRATOS','2026-12-18',3,'2026-12-18 03:00:00')");
    $avisoAct = 'Contratos em vigor publicados pela ALERJ, lidos em 18/12/2026. A ALERJ é o Poder Legislativo: contratar com ela não é indício e não entra no score.';
    $rAct = $req('/painel/alerj-contratos', null, $cookie);
    $rActF = $req('/painel/alerj-contratos?f=fora', null, $cookie);
    $rActS = $req('/painel/alerj-contratos?f=sancao', null, $cookie);
    array_push($htmls, $rAct['corpo'], $rActF['corpo'], $rActS['corpo']);
    $checa('alerj-contratos: sem sessão dá 403 e não vaza; com sessão 200 com o aviso e a data da carga',
        $req('/painel/alerj-contratos')['status'] === 403 && !str_contains($req('/painel/alerj-contratos')['corpo'], 'ALERJ HTTP')
        && $rAct['status'] === 200 && str_contains($rAct['corpo'], $avisoAct) && str_contains($rAct['corpo'], 'não dá para saber se um contrato foi assinado durante uma sanção'));
    $checa('alerj-contratos: tabela no HTML cru, com cabeçalhos, as duas empresas ligadas à ficha e o valor; HTML do objeto não entra',
        str_contains($rAct['corpo'], '<table class="tabela">') && str_contains($rAct['corpo'], '<th scope="col">Empresa</th>') && str_contains($rAct['corpo'], '<th scope="col">Contratos no SIGA</th>')
        && str_contains($rAct['corpo'], 'href="/painel/empresa/90000001"') && str_contains($rAct['corpo'], 'href="/painel/empresa/90000002"') && str_contains($rAct['corpo'], 'EMPRESA ALERJ HTTP UM')
        && str_contains($rAct['corpo'], 'R$ 12.345,67') && !str_contains($rAct['corpo'], '<b>de teste</b>'));
    $checa('alerj-contratos: filtros são links <a href> (?f=); fora mostra só a empresa fora da última carga; sanção vazia diz que a base está carregada; o link do menu existe',
        str_contains($rAct['corpo'], 'href="/painel/alerj-contratos?f=executivo"') && str_contains($rAct['corpo'], 'href="/painel/alerj-contratos?f=fora"') && str_contains($rActF['corpo'], 'aria-current="page"')
        && str_contains($rActF['corpo'], 'EMPRESA ALERJ HTTP DOIS') && !str_contains($rActF['corpo'], 'EMPRESA ALERJ HTTP UM')
        && str_contains($rActS['corpo'], 'A base está carregada; o filtro é que não tem resultado') && !preg_match('/\sstyle\s*=|\sonclick\s*=|<script(?![^>]*\ssrc=)/i', $rAct['corpo'])
        && str_contains($rAct['corpo'], '>Contratos da ALERJ</a>'));
    $fAct = $req('/painel/empresa/90000001', null, $cookie);
    $fAct2 = $req('/painel/empresa/90000002', null, $cookie);
    $fSemAct = $req('/painel/empresa/29962016000167', null, $cookie);
    array_push($htmls, $fAct['corpo'], $fAct2['corpo']);
    $checa('ficha: empresa só nos contratos da ALERJ abre (não dá 404) com o bloco, o aviso, número, valor, objeto, modalidade e o link da ALERJ; fica na etapa 03',
        $fAct['status'] === 200 && str_contains($fAct['corpo'], 'id="c-alc"') && str_contains($fAct['corpo'], 'Contratos com a ALERJ') && str_contains($fAct['corpo'], 'EMPRESA ALERJ HTTP UM')
        && str_contains($fAct['corpo'], 'ACTH-1') && str_contains($fAct['corpo'], 'R$ 12.345,67') && str_contains($fAct['corpo'], 'Pregão') && str_contains($fAct['corpo'], 'ainda aparece')
        && str_contains($fAct['corpo'], 'transparencia.alerj.rj.gov.br') && str_contains($fAct['corpo'], $avisoAct) && str_contains($fAct['corpo'], 'só nos contratos da ALERJ')
        && strpos($fAct['corpo'], 'id="ficha-etapa-03"') < strpos($fAct['corpo'], 'id="c-alc"') && strpos($fAct['corpo'], 'id="c-alc"') < strpos($fAct['corpo'], 'id="ficha-etapa-04"'));
    $checa('ficha: contrato que saiu da lista diz que não aparece mais; ficha sem contrato não tem o bloco; sem sessão dá 403',
        $fAct2['status'] === 200 && str_contains($fAct2['corpo'], 'não aparece mais') && $fSemAct['status'] === 200 && !str_contains($fSemAct['corpo'], 'c-alc') && $req('/painel/empresa/90000001')['status'] === 403);
    $limparAct();
    $checa('ficha: sem o contrato a raiz volta a dar 404', $req('/painel/empresa/90000001', null, $cookie)['status'] === 404);

    // Licitações da ALERJ (RF-ALI-5, 18/12/2026): lista restrita, aviso, filtros em <a href>, documentos que abrem na ALERJ.
    $limparAli = static function () use ($pdo): void {
        $pdo->exec("DELETE FROM alerj_licitacao WHERE id_scl >= 990000000"); $pdo->exec("DELETE FROM siga_extracao WHERE arquivo = 'ALERJ-LICITACOES'");
    };
    $limparAli();
    $rAliVazia = $req('/painel/alerj-licitacoes', null, $cookie);
    $checa('alerj-licitacoes: base não carregada diz por quê, sem tabela de linhas', $rAliVazia['status'] === 200 && str_contains($rAliVazia['corpo'], 'ainda não foi carregada') && !str_contains($rAliVazia['corpo'], '<tbody>'));
    $ial = $pdo->prepare('INSERT INTO alerj_licitacao (id_scl,modalidade,situacao,titulo,processo,sessao,objeto,valor_estimado,documentos,visto_primeiro,visto_ultimo) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $ial->execute([990000001, 'E', 'Ativa', 'Licitação ALI HTTP UM', '1/2026', '2099-01-10 11:00:00', 'Objeto <b>de teste</b>', 12345.67,
        json_encode([['arquivo' => 7001, 'nome' => 'EDITAL ALI HTTP']]), '2026-12-01', '2026-12-18']);
    $ial->execute([990000002, 'C', 'Suspensa', 'Licitação ALI HTTP DOIS', null, '2020-05-01 10:00:00', 'Outro objeto', null, '[]', '2026-12-01', '2026-12-18']);
    $pdo->exec("REPLACE INTO siga_extracao VALUES ('ALERJ-LICITACOES','2026-12-18',2,'2026-12-18 03:00:00')");
    $avisoAli = 'Licitações publicadas pela ALERJ no Sistema de Controle de Licitações, lidas em 18/12/2026.';
    $rAli = $req('/painel/alerj-licitacoes', null, $cookie);
    $rAliS = $req('/painel/alerj-licitacoes?f=suspensas', null, $cookie);
    $rAliA = $req('/painel/alerj-licitacoes?f=ativas', null, $cookie);
    array_push($htmls, $rAli['corpo'], $rAliS['corpo'], $rAliA['corpo']);
    $checa('alerj-licitacoes: sem sessão dá 403 e não vaza; com sessão 200 com o aviso, a data da carga e o nome inferido',
        $req('/painel/alerj-licitacoes')['status'] === 403 && !str_contains($req('/painel/alerj-licitacoes')['corpo'], 'ALI HTTP')
        && $rAli['status'] === 200 && str_contains($rAli['corpo'], $avisoAli) && str_contains($rAli['corpo'], 'O nome da modalidade é inferido') && str_contains($rAli['corpo'], 'Pregão eletrônico'));
    $checa('alerj-licitacoes: tabela no HTML cru com cabeçalhos, a aberta, o valor e o documento como link para a ALERJ; HTML do objeto não entra; a suspensa fica de fora',
        str_contains($rAli['corpo'], '<table class="tabela">') && str_contains($rAli['corpo'], '<th scope="col" class="num">Valor estimado</th>') && str_contains($rAli['corpo'], 'Licitação ALI HTTP UM')
        && str_contains($rAli['corpo'], 'R$ 12.345,67') && str_contains($rAli['corpo'], 'href="https://transparencia.alerj.rj.gov.br/licitacoes/scl/arquivos/7001"') && str_contains($rAli['corpo'], 'rel="noopener"')
        && !str_contains($rAli['corpo'], '<b>de teste</b>') && !str_contains($rAli['corpo'], 'Licitação ALI HTTP DOIS'));
    $checa('alerj-licitacoes: filtros são links <a href> (?f=); suspensas mostra só a suspensa; o link do menu existe; sem estilo nem script embutido',
        str_contains($rAli['corpo'], 'href="/painel/alerj-licitacoes?f=suspensas"') && str_contains($rAli['corpo'], 'href="/painel/alerj-licitacoes?f=todas"') && str_contains($rAliS['corpo'], 'aria-current="page"')
        && str_contains($rAliS['corpo'], 'Licitação ALI HTTP DOIS') && !str_contains($rAliS['corpo'], 'Licitação ALI HTTP UM') && !preg_match('/\sstyle\s*=|\sonclick\s*=|<script(?![^>]*\ssrc=)/i', $rAli['corpo'])
        && str_contains($rAli['corpo'], '>Licitações da ALERJ</a>'));
    $limparAli();

    // A lista e a lista de acessos no serviço.
    $lista = array_column(PainelAcesso::lista(), 'situacao', 'nome');
    $checa('serviço: lista traz situação ativo, expirado e revogado, sem o hash', ($lista['Maria Teste'] ?? '') === 'ativo' && ($lista['Pedro Expirado'] ?? '') === 'expirado' && ($lista['Rita Revogada'] ?? '') === 'revogado'
        && !str_contains(json_encode(PainelAcesso::lista()), 'token_hash') && count(PainelAcesso::acessos($id)) > 3);
    // Revogar com a sessão aberta (a própria Maria): último, para não atrapalhar os testes acima.
    PainelAcesso::revogar($id, 'joao');
    $checa('revogar o link da Maria: a sessão dela cai na hora', $req('/painel/', null, $cookie)['status'] === 403);

    $pdo->exec("DELETE FROM atos WHERE id LIKE 'org-%'"); $pdo->exec("DELETE FROM siga_sancao WHERE orgao = 'TESTE'"); $pdo->exec('DELETE FROM pncp_contrato'); $limparCache();
    $pdo->exec('DELETE FROM risco_revisao');
    $pdo->exec('DELETE FROM painel_acesso_log');
    $pdo->exec('DELETE FROM painel_acesso');
} finally { proc_terminate($proc); proc_close($proc); }
exit($falhas ? 1 : 0);
