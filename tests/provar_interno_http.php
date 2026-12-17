<?php
/**
 * Abre cada painel da área interna numa cópia local com a área liberada (ambiente de desenvolvimento, só 127.0.0.1)
 * e confere que todos respondem 200, sem "Deu errado" nem aviso do PHP. Usa o banco de provar_contratacoes.php.
 *
 *     DOERJ_PORT=3307 php tests/provar_contratacoes.php && DOERJ_PORT=3307 php tests/provar_interno_http.php
 *
 * Criado em 25/11/2026: dois painéis (risco e servidores) quebraram em produção com `max([1], array)` e as provas só
 * conferiam a área fechada (403).
 */
declare(strict_types=1);
require __DIR__ . '/banco_teste.php';
$raiz = dirname(__DIR__);
$alvo = $raiz . '/tmp/interno-http';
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
    'debug' => true, 'ambiente' => 'desenvolvimento', 'interno_local_sem_senha' => true];
file_put_contents($alvo . '/config/config.php', '<?php return ' . var_export($cfg, true) . ';');
file_put_contents($alvo . '/router.php', '<?php $p=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH); '
    . '$r=realpath(__DIR__."/public".$p); if($r && is_file($r) && str_starts_with($r,realpath(__DIR__."/public").DIRECTORY_SEPARATOR)){return false;} require __DIR__."/public/index.php";');
$s = stream_socket_server('tcp://127.0.0.1:0'); $endereco = stream_socket_get_name($s, false); fclose($s);
$proc = proc_open([PHP_BINARY, '-S', $endereco, '-t', $alvo . '/public', $alvo . '/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $alvo . '/servidor.log', 'a'], 2 => ['file', $alvo . '/servidor.log', 'a']], $pipes, $alvo);
$falhas = 0;
try {
    for ($i = 0; $i < 50; $i++) { $c = @stream_socket_client('tcp://' . $endereco, $errno, $erro, .1); if ($c) { fclose($c); break; } usleep(50000); }
    foreach (['cem-dias', 'regimento', 'pessoal', 'oficios', 'empresas', 'empresas&sucessao=1', 'servidores', 'servidores&socio=Fulana+de+Tal',
              'riscos', 'riscos&recorte=governo&nivel=alto', 'riscos&recorte=governo&csv=1', 'contratos-risco&atualizar=1', 'contratos-risco&nivel=alto&orgao=secretaria-de-estado-de-saude&q=gama', 'contratos-risco&fator=aditivo_apos_fim&csv=1', 'relatorio', 'relatorio&modo=grupo&cnpj=29962016000167',
              'falsos-positivos', 'falsos-positivos&csv=1', 'precisao', 'relatorio&modo=nome&nome=omega+digital', 'relatorio&modo=orgao&orgao=uerj', 'empresas&csv=1',
              'links', 'retornos-caminhos'] as $p) {
        $html = (string)file_get_contents('http://' . $endereco . '/interno/index.php?p=' . $p, false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60]]));
        $cab = implode("\n", $http_response_header ?? []);
        $ok = str_contains($cab, ' 200 ') && !str_contains($html, 'Deu errado') && !preg_match('/(Warning|Fatal error|Deprecated|Notice):/', $html);
        if (!$ok) { $falhas++; }
        echo ($ok ? 'ok ' : 'FALHA ') . 'painel interno ' . $p . "\n";
    }
    // Capacidade econômica na ficha do relatório interno (contexto, fora do score).
    $pdoCap = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['banco']['host'], $cfg['banco']['porta'], $cfg['banco']['nome']), $cfg['banco']['usuario'], $cfg['banco']['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdoCap->exec("UPDATE empresa_receita SET capital_social = 50000, porte = '01' WHERE raiz = '29962016'");
    $pdoCap->exec("INSERT INTO siga_contrato (codigo,processo,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao) VALUES (98003,'SEI-98/003/2025','F','f','29962016000167',6000000,'SES','2025-03-01')");
    $relCap = (string)file_get_contents('http://' . $endereco . '/interno/index.php?p=relatorio&modo=grupo&cnpj=29962016000167', false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60]]));
    $pdoCap->exec("DELETE FROM siga_contrato WHERE codigo = 98003");
    $pdoCap->exec("UPDATE empresa_receita SET capital_social = NULL, porte = NULL WHERE raiz = '29962016'");
    $ok = str_contains($relCap, 'Capacidade econômica') && str_contains($relCap, 'Declarada ME, com R$ 6.000.000,00 contratados no SIGA em 2025') && str_contains($relCap, 'Receita (edição 2026-10) e Portal de Compras (SIGA)');
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . "relatório interno traz a capacidade econômica da empresa
";
    // Inexigibilidade em várias unidades na ficha do relatório interno (contexto, fora do score).
    $pdoCap->exec("INSERT INTO siga_contrato (codigo,processo,fornecedor,nome_normalizado,cnpj,valor_total,unidade,data_contratacao,tipo_aquisicao) VALUES (98013,'SEI-98/013/2025','F','f','29962016000167',1000,'UNID X','2025-03-01','Inexigibilidade'),(98014,'SEI-98/014/2025','F','f','29962016000167',500,'UNID Y','2025-04-01','Inexigibilidade')");
    $relInx = (string)file_get_contents('http://' . $endereco . '/interno/index.php?p=relatorio&modo=grupo&cnpj=29962016000167', false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60]]));
    $pdoCap->exec("DELETE FROM siga_contrato WHERE codigo IN (98013, 98014)");
    $ok = str_contains($relInx, 'Contratada por inexigibilidade em 2 unidades') && str_contains($relInx, 'UNID Y') && str_contains($relInx, 'fora do score');
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . "relatório interno traz a inexigibilidade em várias unidades
";
    // A ficha de cada empresa do relatório traz a linha do tempo societária (restrita: com o nome do sócio).
    $rel = (string)file_get_contents('http://' . $endereco . '/interno/index.php?p=relatorio&modo=grupo&cnpj=29962016000167', false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60]]));
    $ok = str_contains($rel, 'Linha do tempo societária') && str_contains($rel, 'Entrada de sócio: BELTRANO EVENTO DE TESTE');
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . "relatório interno traz a linha do tempo societária
";
    $ok = str_contains($rel, 'Doações eleitorais (TSE)') && str_contains($rel, 'DOADORA HTTP UM DE TESTE (CPF ***515151**') && str_contains($rel, 'Indício para verificação, não prova; fora do score.')
        && str_contains($rel, '2 sócios doaram ao mesmo candidato (CANDIDATO HTTP FICTICIO UM, deputado federal, 2022), total R$ 5.555,00')
        && str_contains($rel, 'Parlamentar eleito em 2022 (deputado estadual) consta como sócio') && !str_contains($rel, 'style="');
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . "relatório interno traz as doações eleitorais com nome e os indícios D e B
";
    // 200 não basta: o painel de risco por contrato tem que listar o contrato da fixture, com fator e link do processo, e o CSV tem que ter linhas.
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60]]);
    $html = (string)file_get_contents('http://' . $endereco . '/interno/index.php?p=contratos-risco', false, $ctx);
    $csv = (string)file_get_contents('http://' . $endereco . '/interno/index.php?p=contratos-risco&csv=1', false, $ctx);
    $ok = str_contains($html, 'R1/2025') && str_contains($html, 'Empresa com sanção que impede contratar') && str_contains($html, 'Pesquisar no SEI')
        && str_contains($csv, 'Posição;Contrato') && substr_count($csv, "\n") > 5 && !str_contains($html, '<script>alert');
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . "conteúdo do painel e do CSV de risco por contrato
";
    // Registro de falsos positivos (migração 044): painel e CSV abrem; POST sem csrf é 403 e não grava; com csrf grava e redireciona (PRG).
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['banco']['host'], $cfg['banco']['porta'], $cfg['banco']['nome']), $cfg['banco']['usuario'], $cfg['banco']['senha'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $linhas = static fn(): int => (int)$pdo->query('SELECT COUNT(*) FROM risco_revisao')->fetchColumn();
    $pdo->exec('DELETE FROM risco_revisao');
    $req = static function (string $caminho, ?array $post = null, string $cookie = '') use ($endereco): array {
        $http = ['ignore_errors' => true, 'timeout' => 60, 'follow_location' => 0, 'method' => $post === null ? 'GET' : 'POST'];
        $cab = $cookie !== '' ? 'Cookie: ' . $cookie . "\r\n" : '';
        if ($post !== null) { $http['content'] = http_build_query($post); $cab .= "Content-Type: application/x-www-form-urlencoded\r\n"; }
        $http['header'] = $cab;
        $corpo = (string)file_get_contents('http://' . $endereco . '/interno/index.php' . $caminho, false, stream_context_create(['http' => $http]));
        $h = $http_response_header ?? [];
        $local = '';
        foreach ($h as $linha) { if (stripos($linha, 'Location:') === 0) { $local = trim(substr($linha, 9)); } }
        $ck = '';
        foreach ($h as $linha) { if (preg_match('/^Set-Cookie:\s*(doerj_interno=[^;]+)/i', $linha, $m)) { $ck = $m[1]; } }
        return ['status' => (int)(preg_match('~ (\d{3}) ~', $h[0] ?? '', $m2) ? $m2[1] : 0), 'local' => $local, 'cookie' => $ck, 'corpo' => $corpo];
    };
    $checaHttp = static function (string $nome, bool $ok) use (&$falhas): void { if (!$ok) { $falhas++; } echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; };
    $sg = $req('?p=riscos&recorte=governo&q=73000001');
    $checaHttp('cobertura SIGA: a fila interna mostra a empresa só do SIGA com a etiqueta em texto e sem link para a ficha pública', $sg['status'] === 200 && str_contains($sg['corpo'], 'só no SIGA') && str_contains($sg['corpo'], '73.000.001/0001-00') && !str_contains($sg['corpo'], '/empresas/73000001000100'));
    $pg = $req('?p=riscos&recorte=governo');
    $cookie = $pg['cookie'];
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $pg['corpo'], $m);
    $csrf = $m[1] ?? '';
    preg_match('/name="alvo" value="empresa"><input type="hidden" name="chave" value="(\d{8})"><input type="hidden" name="fator" value="([a-z_]+)"/', $pg['corpo'], $m);
    [$raiz, $fator] = [$m[1] ?? '', $m[2] ?? ''];
    $checaHttp('falso positivo: o painel de risco traz o formulário com csrf, empresa e fator', $pg['status'] === 200 && $csrf !== '' && $raiz !== '' && str_contains($pg['corpo'], 'Marcar como falso positivo') && str_contains($pg['corpo'], 'minlength="15"'));
    $motivo = 'Conferido: o fator não se aplica a esta empresa <b>x</b>.';
    $campos = ['acao' => 'falso_positivo', 'alvo' => 'empresa', 'chave' => $raiz, 'fator' => $fator, 'motivo' => $motivo, 'volta' => '/interno/?p=riscos&recorte=governo'];
    $sem = $req('?p=riscos', $campos, $cookie);
    $errado = $req('?p=riscos', $campos + ['csrf' => str_repeat('0', 64)], $cookie);
    $checaHttp('falso positivo: POST sem csrf e com csrf errado é 403 e não grava', $sem['status'] === 403 && $errado['status'] === 403 && $linhas() === 0);
    $ok = $req('?p=riscos', $campos + ['csrf' => $csrf], $cookie);
    $checaHttp('falso positivo: POST com csrf grava e redireciona de volta ao painel', $ok['status'] === 303 && $ok['local'] === '/interno/?p=riscos&recorte=governo&aviso=ok' && $linhas() === 1
        && (string)$pdo->query('SELECT autor FROM risco_revisao')->fetchColumn() === 'local');
    $pg2 = $req('?p=riscos&recorte=governo&aviso=ok', null, $cookie);
    $checaHttp('falso positivo: o painel mostra o fator riscado com o motivo escapado, o autor e o desfazer, e o aviso',
        str_contains($pg2['corpo'], '<del>') && str_contains($pg2['corpo'], 'falso positivo: Conferido: o fator não se aplica a esta empresa &lt;b&gt;x&lt;/b&gt;.') && !str_contains($pg2['corpo'], '<b>x</b>')
        && str_contains($pg2['corpo'], '<summary>Desfazer</summary>') && str_contains($pg2['corpo'], 'Registro gravado.'));
    $volta = $req('?p=riscos', ['csrf' => $csrf, 'acao' => 'falso_positivo', 'alvo' => 'empresa', 'chave' => $raiz, 'fator' => $fator, 'motivo' => $motivo, 'volta' => 'https://exemplo.com/x'], $cookie);
    $checaHttp('falso positivo: duplicata e volta externa: avisa, e só volta para /interno/', $volta['status'] === 303 && $volta['local'] === '/interno/?p=riscos&aviso=invalido' && $linhas() === 1);
    $curto = $req('?p=contratos-risco', ['csrf' => $csrf, 'acao' => 'falso_positivo', 'alvo' => 'contrato', 'chave' => 'x|y', 'fator' => 'valor_alto', 'motivo' => 'curto', 'volta' => "/interno/?p=contratos-risco\r\nSet-Cookie: a=b"], $cookie);
    $checaHttp('falso positivo: motivo curto não grava e a volta com quebra de linha é recusada', $curto['status'] === 303 && $curto['local'] === '/interno/?p=contratos-risco&aviso=invalido' && $linhas() === 1);
    $pc = $req('?p=contratos-risco&aviso=invalido', null, $cookie);
    $checaHttp('falso positivo: o painel de contratos mostra o aviso de erro com a mensagem', str_contains($pc['corpo'], 'Não gravado: O motivo precisa ter de 15 a 1000 caracteres.') && str_contains($pc['corpo'], 'name="chave"'));
    $lista = $req('?p=falsos-positivos', null, $cookie);
    $csv = $req('?p=falsos-positivos&csv=1', null, $cookie);
    $checaHttp('falso positivo: a página lista a marcação, com filtro e CSV', $lista['status'] === 200 && str_contains($lista['corpo'], 'Conferido: o fator não se aplica') && str_contains($lista['corpo'], 'Marcações ativas por fator')
        && str_contains($csv['corpo'], 'Data;Alvo') && str_contains($csv['corpo'], 'Conferido') && $csv['status'] === 200
        && str_contains($req('?p=falsos-positivos&situacao=revogada', null, $cookie)['corpo'], 'Nenhum registro com estes filtros.'));
    $id = (int)$pdo->query('SELECT id FROM risco_revisao')->fetchColumn();
    $rev = $req('?p=riscos', ['csrf' => $csrf, 'acao' => 'revogar_fp', 'id' => (string)$id, 'motivo' => 'Marcado por engano, o fator se aplica.', 'volta' => '/interno/?p=riscos&recorte=governo'], $cookie);
    $checaHttp('falso positivo: desfazer grava a revogação, não apaga a linha e o fator volta a contar', $rev['status'] === 303 && $linhas() === 1
        && $pdo->query('SELECT revogado IS NOT NULL FROM risco_revisao')->fetchColumn() == 1
        && !str_contains($req('?p=riscos&recorte=governo', null, $cookie)['corpo'], '<del>'));
    // Em dúvida e consulta à IA (migração 045): a página não tem o nome da sócia nem o CPF (só a legenda, fora do texto), o JSON também não;
    // POST sem csrf é 403; com csrf marca a dúvida, guarda o parecer e decide a dúvida. A IA ajuda, não decide.
    $pdo->exec('DELETE FROM risco_revisao');
    $pgG = $req('?p=riscos&recorte=governo', null, $cookie);
    preg_match('/name="alvo" value="empresa"><input type="hidden" name="chave" value="29962016"><input type="hidden" name="fator" value="([a-z_]+)"/', $pgG['corpo'], $m);
    $fatorA = $m[1] ?? '';
    $checaHttp('consulta à IA: o painel de risco tem os formulários de falso positivo e de dúvida e o link da consulta', $fatorA !== '' && str_contains($pgG['corpo'], 'Marcar como em dúvida')
        && str_contains($pgG['corpo'], 'name="acao" value="duvida"') && str_contains($pgG['corpo'], 'p=consulta-ia&amp;alvo=empresa&amp;chave=29962016&amp;fator=' . $fatorA) && str_contains($pgG['corpo'], 'Preparar consulta à IA'));
    $semNome = static fn(string $t): bool => !str_contains($t, 'FULANA') && !stripos($t, 'fulana') && !str_contains($t, '123456') && !str_contains($t, '789-01');
    $motivoD = 'Conferi: Fulana de Tal (CPF ***123456**) é só homônima do servidor <b>x</b>.';
    $campD = ['acao' => 'duvida', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => $fatorA, 'motivo' => $motivoD, 'volta' => '/interno/?p=riscos&recorte=governo'];
    $semC = $req('?p=riscos', $campD, $cookie);
    $checaHttp('dúvida: POST sem csrf é 403 e não grava', $semC['status'] === 403 && $linhas() === 0);
    $okD = $req('?p=riscos', $campD + ['csrf' => $csrf], $cookie);
    $checaHttp('dúvida: POST com csrf grava, com decisão duvida e o usuário autenticado, e volta ao painel', $okD['status'] === 303 && $okD['local'] === '/interno/?p=riscos&recorte=governo&aviso=ok' && $linhas() === 1
        && $pdo->query("SELECT CONCAT(decisao, '/', autor) FROM risco_revisao")->fetchColumn() === 'duvida/local');
    $pgD = $req('?p=riscos&recorte=governo&aviso=ok', null, $cookie);
    $checaHttp('dúvida: o painel mostra o selo "em dúvida", o motivo escapado e o "Decidir", e o fator continua contando (não vira falso positivo)',
        str_contains($pgD['corpo'], 'em dúvida</span>') && str_contains($pgD['corpo'], '<summary>Decidir</summary>') && str_contains($pgD['corpo'], 'homônima do servidor &lt;b&gt;x&lt;/b&gt;') && !str_contains($pgD['corpo'], '<del>'));
    $dupD = $req('?p=riscos', $campD + ['csrf' => $csrf], $cookie);
    $checaHttp('dúvida: duplicada avisa e não grava', $dupD['status'] === 303 && str_contains($dupD['local'], 'aviso=invalido') && $linhas() === 1);
    $url = '?p=consulta-ia&alvo=empresa&chave=29962016&fator=' . $fatorA;
    $ia = $req($url, null, $cookie);
    preg_match('~<textarea id="ia-texto"[^>]*>(.*?)</textarea>~s', $ia['corpo'], $mt);
    $antesLegenda = substr($ia['corpo'], 0, (int)strpos($ia['corpo'], 'id="ia-legenda-t"'));
    $legenda = substr($ia['corpo'], (int)strpos($ia['corpo'], 'id="ia-legenda-t"'));
    $checaHttp('consulta à IA: abre, tem o aviso, o textarea e o botão de copiar, e a pergunta', $ia['status'] === 200 && str_contains($ia['corpo'], 'A IA ajuda, não decide.') && ($mt[1] ?? '') !== '' && str_contains($ia['corpo'], 'data-copiar=')
        && str_contains($mt[1] ?? '', 'CONSULTA SOBRE UM INDÍCIO DE RISCO') && str_contains($ia['corpo'], 'Guardar o parecer da IA'));
    $checaHttp('consulta à IA: o textarea e o botão de copiar não têm o nome da sócia nem o CPF; a legenda tem', $semNome($antesLegenda) && str_contains($mt[1] ?? '', 'Pessoa A') && str_contains($legenda, 'FULANA DE TAL') && str_contains($legenda, 'Só na tela, não envie'));
    $js = $req($url . '&json=1', null, $cookie);
    $dj = json_decode($js['corpo'], true);
    $checaHttp('consulta à IA: o JSON abre, é válido e não tem o nome nem o CPF nem a legenda', $js['status'] === 200 && is_array($dj) && isset($dj['O fator em exame']) && $semNome($js['corpo']) && !isset($dj['legenda']) && !str_contains($js['corpo'], 'legenda'));
    $checaHttp('consulta à IA: caso inexistente avisa sem quebrar', str_contains($req('?p=consulta-ia&alvo=empresa&chave=00000000&fator=' . $fatorA, null, $cookie)['corpo'], 'Caso não encontrado no score.')
        && $req('?p=consulta-ia', null, $cookie)['status'] === 200);
    $campP = ['acao' => 'parecer_ia', 'alvo' => 'empresa', 'chave' => '29962016', 'fator' => $fatorA, 'ferramenta' => 'Ferramenta X 1', 'parecer' => "O fator parece se sustentar <b>x</b>.\nConferir nos autos.",
        'volta' => '/interno/' . $url];
    $semP = $req('?p=consulta-ia', $campP, $cookie);
    $errP = $req('?p=consulta-ia', $campP + ['csrf' => str_repeat('0', 64)], $cookie);
    $checaHttp('parecer: POST sem csrf e com csrf errado é 403 e não grava', $semP['status'] === 403 && $errP['status'] === 403 && (int)$pdo->query('SELECT COUNT(*) FROM risco_revisao WHERE parecer_ia IS NOT NULL')->fetchColumn() === 0);
    $vazio = $req('?p=consulta-ia', ['ferramenta' => '  '] + $campP + ['csrf' => $csrf], $cookie);
    $checaHttp('parecer: sem ferramenta não grava e avisa', $vazio['status'] === 303 && str_contains($vazio['local'], 'aviso=invalido') && (int)$pdo->query('SELECT COUNT(*) FROM risco_revisao WHERE parecer_ia IS NOT NULL')->fetchColumn() === 0);
    $okP = $req('?p=consulta-ia', $campP + ['csrf' => $csrf], $cookie);
    $linhaP = implode('/', $pdo->query('SELECT parecer_ferramenta, parecer_por, parecer_em IS NOT NULL, decisao FROM risco_revisao')->fetch(PDO::FETCH_NUM));
    $checaHttp('parecer: POST com csrf grava na dúvida ativa (sem abrir outra), com ferramenta e autor, e volta à consulta', $okP['status'] === 303 && str_starts_with($okP['local'], '/interno/?p=consulta-ia&alvo=empresa&chave=29962016&fator=' . $fatorA)
        && str_contains($okP['local'], 'aviso=ok') && $linhas() === 1 && $linhaP === 'Ferramenta X 1/local/1/duvida');
    $ia2 = $req($url . '&aviso=ok', null, $cookie);
    $checaHttp('parecer: a página mostra o parecer guardado, escapado, com ferramenta e autor', str_contains($ia2['corpo'], 'O fator parece se sustentar &lt;b&gt;x&lt;/b&gt;.<br />') && !str_contains($ia2['corpo'], '<b>x</b>')
        && str_contains($ia2['corpo'], 'Ferramenta X 1') && str_contains($ia2['corpo'], 'Guardado por local') && str_contains($ia2['corpo'], 'Registro gravado.'));
    $idDuv = (int)$pdo->query("SELECT id FROM risco_revisao WHERE decisao = 'duvida' AND revogado IS NULL")->fetchColumn();
    $semDec = $req('?p=riscos', ['acao' => 'decidir_duvida', 'id' => (string)$idDuv, 'decisao' => 'falso_positivo', 'motivo' => 'Conferido nos autos: não se aplica.'], $cookie);
    $checaHttp('decidir: POST sem csrf é 403 e a dúvida segue aberta', $semDec['status'] === 403 && (int)$pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE decisao = 'duvida' AND revogado IS NULL")->fetchColumn() === 1);
    $ruim = $req('?p=riscos', ['csrf' => $csrf, 'acao' => 'decidir_duvida', 'id' => (string)$idDuv, 'decisao' => 'talvez', 'motivo' => 'Conferido nos autos: não se aplica.', 'volta' => '/interno/?p=riscos&recorte=governo'], $cookie);
    $checaHttp('decidir: decisão inválida avisa e não muda nada', $ruim['status'] === 303 && str_contains($ruim['local'], 'aviso=invalido') && $linhas() === 1);
    $dec = $req('?p=riscos', ['csrf' => $csrf, 'acao' => 'decidir_duvida', 'id' => (string)$idDuv, 'decisao' => 'falso_positivo', 'motivo' => 'Conferido nos autos: não se aplica.', 'volta' => '/interno/?p=riscos&recorte=governo'], $cookie);
    $fpL = $pdo->query("SELECT decisao, motivo, parecer_ferramenta, autor FROM risco_revisao WHERE decisao = 'falso_positivo' AND revogado IS NULL")->fetch(PDO::FETCH_ASSOC);
    $checaHttp('decidir: como falso positivo, cria a marcação com o motivo e o parecer, encerra a dúvida e o fator aparece riscado',
        $dec['status'] === 303 && str_contains($dec['local'], 'aviso=ok') && $linhas() === 2 && $fpL === ['decisao' => 'falso_positivo', 'motivo' => 'Conferido nos autos: não se aplica.', 'parecer_ferramenta' => 'Ferramenta X 1', 'autor' => 'local']
        && (int)$pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE decisao = 'duvida' AND revogado IS NOT NULL")->fetchColumn() === 1 && str_contains($req('?p=riscos&recorte=governo', null, $cookie)['corpo'], '<del>'));
    $fpPg = $req('?p=falsos-positivos&decisao=duvida', null, $cookie);
    $fpCsv = $req('?p=falsos-positivos&csv=1', null, $cookie);
    $checaHttp('falsos positivos: filtro por decisão, coluna decisão, parecer e CSV com decisão', $fpPg['status'] === 200 && str_contains($fpPg['corpo'], 'Decidida') && str_contains($fpPg['corpo'], 'com parecer da IA (Ferramenta X 1')
        && str_contains($fpPg['corpo'], '<th scope="col">Decisão</th>') && str_contains($fpPg['corpo'], 'Preparar consulta à IA') && !str_contains($fpPg['corpo'], 'Falso positivo</td>')
        && str_contains($fpCsv['corpo'], 'Decisão;Motivo') && str_contains($fpCsv['corpo'], '"em dúvida"') && str_contains($fpCsv['corpo'], 'Parecer da IA'));
    // "manter" pelo POST, num contrato do painel de contratos
    $pcs = $req('?p=contratos-risco', null, $cookie);
    preg_match('/name="alvo" value="contrato"><input type="hidden" name="chave" value="([^"]+)"><input type="hidden" name="fator" value="([a-z_]+)"/', $pcs['corpo'], $mc);
    [$chaveC, $fatorC] = [html_entity_decode($mc[1] ?? '', ENT_QUOTES), $mc[2] ?? ''];
    $dC = $req('?p=contratos-risco', ['csrf' => $csrf, 'acao' => 'duvida', 'alvo' => 'contrato', 'chave' => $chaveC, 'fator' => $fatorC, 'motivo' => 'Dúvida sobre o contrato: conferir o processo.', 'volta' => '/interno/?p=contratos-risco'], $cookie);
    $idC = (int)$pdo->query("SELECT id FROM risco_revisao WHERE alvo = 'contrato' AND decisao = 'duvida' AND revogado IS NULL")->fetchColumn();
    $mantem = $req('?p=contratos-risco', ['csrf' => $csrf, 'acao' => 'decidir_duvida', 'id' => (string)$idC, 'decisao' => 'manter', 'motivo' => 'Conferido: o fator se sustenta, segue valendo.', 'volta' => '/interno/?p=contratos-risco'], $cookie);
    $checaHttp('decidir "manter" pelo POST: dúvida de contrato encerrada, nenhuma marcação nova de falso positivo', $chaveC !== '' && $dC['status'] === 303 && $idC > 0 && $mantem['status'] === 303 && str_contains($mantem['local'], 'aviso=ok')
        && (int)$pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE alvo = 'contrato' AND revogado IS NOT NULL AND decisao = 'duvida'")->fetchColumn() === 1
        && (int)$pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE alvo = 'contrato' AND decisao = 'falso_positivo'")->fetchColumn() === 0);
    $iaC = $req('?p=consulta-ia&alvo=contrato&chave=' . rawurlencode($chaveC) . '&fator=' . $fatorC, null, $cookie);
    $checaHttp('consulta à IA do contrato abre, com o histórico, sem pessoa', $iaC['status'] === 200 && str_contains($iaC['corpo'], '## O caso: contrato') && str_contains($iaC['corpo'], 'Instrumentos do histórico') && $semNome($iaC['corpo']));
    // Links do painel (migração 046): o painel abre, cria o link (mostra UMA vez, e o banco guarda só o hash) e revoga.
    $pdo->exec('DELETE FROM painel_acesso_log');
    $pdo->exec('DELETE FROM painel_acesso');
    $pl = $req('?p=links', null, $cookie);
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $pl['corpo'], $m);
    $csrfL = $m[1] ?? '';
    $checaHttp('links: o painel abre, no menu, com o formulário de criar (validade padrão 48 h)', $pl['status'] === 200 && $csrfL !== '' && str_contains($pl['corpo'], 'Criar link')
        && str_contains($pl['corpo'], '<option value="48" selected>') && str_contains($pl['corpo'], '/interno/?p=links') && str_contains($pl['corpo'], 'Nenhum link criado.'));
    $camposL = ['acao' => 'criar_link', 'nome' => 'Ana <b>Links</b>', 'instituicao' => 'Órgão X', 'horas' => '72'];
    $semL = $req('?p=links', $camposL, $cookie);
    $checaHttp('links: criar sem csrf é 403 e não cria', $semL['status'] === 403 && (int)$pdo->query('SELECT COUNT(*) FROM painel_acesso')->fetchColumn() === 0);
    $vazioL = $req('?p=links', ['csrf' => $csrfL, 'acao' => 'criar_link', 'nome' => ' ', 'instituicao' => 'X', 'horas' => '48'], $cookie);
    $checaHttp('links: nome em branco avisa e não cria', $vazioL['status'] === 303 && str_contains($vazioL['local'], 'aviso=invalido') && (int)$pdo->query('SELECT COUNT(*) FROM painel_acesso')->fetchColumn() === 0);
    $crL = $req('?p=links', $camposL + ['csrf' => $csrfL], $cookie);
    $plNovo = $req('?p=links&aviso=ok', null, $cookie);
    preg_match('~/painel/entrar/([0-9a-f]{64})~', $plNovo['corpo'], $mt);
    $tokenL = $mt[1] ?? '';
    $linhaL = $pdo->query('SELECT * FROM painel_acesso')->fetch(PDO::FETCH_ASSOC) ?: [];
    $checaHttp('links: criar com csrf grava (hash, 72 h, criado por "local"), volta ao painel e mostra o link completo com o aviso e o botão de copiar',
        $crL['status'] === 303 && $crL['local'] === '/interno/?p=links&aviso=ok' && $tokenL !== '' && ($linhaL['token_hash'] ?? '') === hash('sha256', $tokenL) && $linhaL['criado_por'] === 'local'
        && (int)$pdo->query('SELECT TIMESTAMPDIFF(HOUR, criado, expira) FROM painel_acesso')->fetchColumn() === 72 && !str_contains(json_encode($linhaL), $tokenL)
        && str_contains($plNovo['corpo'], 'Copie agora: ele não será mostrado de novo.') && str_contains($plNovo['corpo'], 'data-copiar="http://' . $endereco . '/painel/entrar/' . $tokenL . '"'));
    $plDepois = $req('?p=links', null, $cookie);
    $checaHttp('links: depois, a lista mostra a pessoa escapada e ativa, sem o link; o token não aparece de novo', !str_contains($plDepois['corpo'], '/painel/entrar/') && !str_contains($plDepois['corpo'], $tokenL)
        && str_contains($plDepois['corpo'], 'Ana &lt;b&gt;Links&lt;/b&gt;') && !str_contains($plDepois['corpo'], 'Ana <b>') && str_contains($plDepois['corpo'], '>ativo<') && str_contains($plDepois['corpo'], '>Revogar<'));
    $idL = (int)$pdo->query('SELECT id FROM painel_acesso')->fetchColumn();
    $verL = $req('?p=links&acessos=' . $idL, null, $cookie);
    $checaHttp('links: "ver acessos" abre', $verL['status'] === 200 && str_contains($verL['corpo'], 'Acessos do link ' . $idL) && str_contains($verL['corpo'], 'Nenhum acesso registrado.'));
    $semR = $req('?p=links', ['acao' => 'revogar_link', 'id' => (string)$idL], $cookie);
    $checaHttp('links: revogar sem csrf é 403 e o link segue ativo', $semR['status'] === 403 && $pdo->query('SELECT revogado IS NULL FROM painel_acesso')->fetchColumn() == 1);
    $rvL = $req('?p=links', ['csrf' => $csrfL, 'acao' => 'revogar_link', 'id' => (string)$idL], $cookie);
    $checaHttp('links: revogar com csrf grava a revogação (quem e quando), mostra "revogado" e esconde o botão; revogar de novo avisa',
        $rvL['status'] === 303 && $pdo->query("SELECT revogado IS NOT NULL AND revogado_por = 'local' FROM painel_acesso")->fetchColumn() == 1
        && str_contains($req('?p=links', null, $cookie)['corpo'], '>revogado<') && !str_contains($req('?p=links', null, $cookie)['corpo'], '>Revogar<')
        && str_contains($req('?p=links', ['csrf' => $csrfL, 'acao' => 'revogar_link', 'id' => (string)$idL], $cookie)['local'], 'aviso=invalido'));
    $pdo->exec('DELETE FROM painel_acesso_log');
    $pdo->exec('DELETE FROM painel_acesso');
    // RF-CGE-4 (072): conferência (confirmado e inconclusivo) e a página de precisão por fator.
    $pdo->exec('DELETE FROM risco_revisao');
    $vazioPr = $req('?p=precisao');
    $checaHttp('precisão: a página abre sem conferência e avisa', $vazioPr['status'] === 200 && str_contains($vazioPr['corpo'], 'Nenhuma conferência registrada') && str_contains($vazioPr['corpo'], 'Precisão por fator'));
    $pgCf = $req('?p=riscos&recorte=governo&amostra=a-20261217-http', null, $cookie);
    $checaHttp('conferência: o painel traz "Confirmar" e "Inconclusivo", e a amostra da URL vai em campo oculto (só quando a URL a traz e é válida)', $pgCf['status'] === 200 && str_contains($pgCf['corpo'], '<summary>Confirmar</summary>') && str_contains($pgCf['corpo'], '<summary>Inconclusivo</summary>')
        && str_contains($pgCf['corpo'], 'name="amostra" value="a-20261217-http"') && !str_contains($pg['corpo'], 'name="amostra"') && !str_contains($req('?p=riscos&recorte=governo&amostra=A%20B', null, $cookie)['corpo'], 'name="amostra"'));
    $campCf = ['acao' => 'conferencia', 'resultado' => 'confirmado', 'alvo' => 'empresa', 'chave' => $raiz, 'fator' => $fator, 'motivo' => 'Conferi nos autos: o fator se sustenta.', 'amostra' => 'a-20261217-http',
        'volta' => '/interno/?p=riscos&recorte=governo&amostra=a-20261217-http'];
    $semCf = $req('?p=riscos', $campCf, $cookie);
    $errCf = $req('?p=riscos', $campCf + ['csrf' => str_repeat('0', 64)], $cookie);
    $checaHttp('conferência: POST sem csrf e com csrf errado é 403 e não grava', $semCf['status'] === 403 && $errCf['status'] === 403 && $linhas() === 0);
    $okCf = $req('?p=riscos', $campCf + ['csrf' => $csrf, 'autor' => 'intruso'], $cookie);
    $checaHttp('conferência: POST com csrf grava (confirmado, autor = usuário autenticado, amostra e versão das regras) e volta ao painel com a amostra',
        $okCf['status'] === 303 && $okCf['local'] === '/interno/?p=riscos&recorte=governo&amostra=a-20261217-http&aviso=ok' && $linhas() === 1
        && $pdo->query("SELECT CONCAT_WS('/', decisao, autor, amostra, regra_versao) FROM risco_revisao")->fetchColumn() === 'confirmado/local/a-20261217-http/regras-fp-22');
    $ruimCf = $req('?p=riscos', ['resultado' => 'talvez'] + $campCf + ['csrf' => $csrf], $cookie);
    $ruimAm = $req('?p=riscos', ['amostra' => 'A B'] + $campCf + ['csrf' => $csrf], $cookie);
    $checaHttp('conferência: resultado e amostra inválidos avisam e não gravam', str_contains($ruimCf['local'], 'aviso=invalido') && str_contains($ruimAm['local'], 'aviso=invalido') && $linhas() === 1);
    $troca = $req('?p=riscos', ['resultado' => 'inconclusivo', 'motivo' => 'Falta o documento original para decidir.'] + $campCf + ['csrf' => $csrf], $cookie);
    $checaHttp('conferência: uma nova marcação substitui a anterior (a antiga fica revogada, a nova ativa)', $troca['status'] === 303 && $linhas() === 2
        && (int)$pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE revogado IS NULL AND decisao = 'inconclusivo'")->fetchColumn() === 1 && (int)$pdo->query("SELECT COUNT(*) FROM risco_revisao WHERE revogado IS NOT NULL AND decisao = 'confirmado'")->fetchColumn() === 1);
    $selo = $req('?p=riscos&recorte=governo&q=' . $raiz, null, $cookie);
    $checaHttp('conferência: o fator conferido segue na fila (sem riscar), com o selo, o motivo e a versão', $selo['status'] === 200 && str_contains($selo['corpo'], '<span class="selo">inconclusivo</span>') && str_contains($selo['corpo'], 'regras-fp-22') && !str_contains($selo['corpo'], '<del>'));
    $pdo->exec('DELETE FROM risco_revisao');
    $campCf2 = ['resultado' => 'confirmado', 'amostra' => 'a-20261217-http'] + $campCf;
    $req('?p=riscos', $campCf2 + ['csrf' => $csrf], $cookie);
    $req('?p=riscos', ['chave' => $raiz . '', 'acao' => 'falso_positivo', 'motivo' => 'Conferido: não se aplica, caso de teste.'] + $campCf2 + ['csrf' => $csrf], $cookie);
    $prec = $req('?p=precisao', null, $cookie);
    $checaHttp('precisão: a página mostra a tabela com o fator, a versão, n pequeno e as colunas de amostra', $prec['status'] === 200 && str_contains($prec['corpo'], '<th scope="col">Intervalo (95%)</th>') && str_contains($prec['corpo'], 'regras-fp-22')
        && str_contains($prec['corpo'], 'amostra pequena') && str_contains($prec['corpo'], 'Precisão só amostra') && str_contains($prec['corpo'], 'não prova de irregularidade') && str_contains($prec['corpo'], 'Precisão por fator</a>'));
    $pdo->exec('DELETE FROM risco_revisao');
    $so1 = $req('?p=precisao&alvo=empresa&fator=' . $fator . '&n=5&semente=abc123', null, $cookie);
    $so2 = $req('?p=precisao&alvo=empresa&fator=' . $fator . '&n=5&semente=abc123', null, $cookie);
    $lista = static function (string $h): array { preg_match_all('~<li><a href="(/interno/\?p=riscos[^"]+)">~', $h, $mm); return $mm[1]; };
    $checaHttp('precisão: o sorteio com semente fixa lista as mesmas empresas duas vezes, com a semente, o identificador e o link para o painel com a amostra',
        $so1['status'] === 200 && $lista($so1['corpo']) !== [] && $lista($so1['corpo']) === $lista($so2['corpo']) && str_contains($so1['corpo'], 'Refaça o mesmo sorteio com esta semente.') && str_contains($so1['corpo'], 'Semente usada: <strong>abc123</strong>')
        && str_contains($so1['corpo'], 'a-' . date('Ymd') . '-abc123') && str_contains($lista($so1['corpo'])[0], 'amostra=a-' . date('Ymd') . '-abc123') && str_contains($lista($so1['corpo'])[0], 'fator=' . $fator) && count($lista($so1['corpo'])) <= 5);
    $semSem = $req('?p=precisao&alvo=empresa&fator=' . $fator . '&n=2', null, $cookie);
    $ruimSem = $req('?p=precisao&alvo=empresa&fator=' . $fator . '&semente=ABC', null, $cookie);
    $checaHttp('precisão: sem semente sorteia uma nova e a mostra; semente inválida avisa', $semSem['status'] === 200 && preg_match('~Semente usada: <strong>[a-z0-9]{8}</strong>~', $semSem['corpo']) === 1 && $ruimSem['status'] === 200 && str_contains($ruimSem['corpo'], 'Semente inválida'));
    $pdo->exec('DELETE FROM risco_revisao');
} finally { proc_terminate($proc); proc_close($proc); }
exit($falhas ? 1 : 0);
