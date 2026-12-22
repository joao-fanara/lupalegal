<?php
/**
 * Equivalência das otimizações do painel (18/12/2026): o resultado com memo/cache tem de ser o mesmo do cálculo direto.
 * (a) Empresas::pastaReconhecida memoizada == recalculada com esquecerPastas() a cada chamada, e esquecerPastas limpa o memo;
 * (b) TomadasContas::daEmpresa via cache == cálculo direto, limites 1, 4 e 20; (c) Empresas::linhasPastas via cache == consulta direta.
 * Banco MySQL descartável próprio.   DOERJ_PORT=3307 php tests/provar_desempenho_painel.php
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/TomadasContas.php';
$falhas = 0; $oks = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas, $oks;
    $ok = $valor === $esperado;
    $ok ? $oks++ : $falhas++;
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_desempenho_teste');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }
// O cache da família vive em disco e a chave só leva a última edição: limpar antes e depois.
$limpar = static function (): void {
    $pastas = [dirname(RAIZ) . '/doerj-var/cache', sys_get_temp_dir() . '/doerj-cache'];
    foreach ($pastas as $p) { foreach (glob($p . '/interno-{tomadas-raiz,pastas}-*', GLOB_BRACE) ?: [] as $f) { @unlink($f); } }
};
$limpar();
register_shutdown_function($limpar);

function ato(string $id, string $pub, ?string $nome = null, ?string $slug = null, string $texto = 'Texto fictício'): void {
    Banco::pdo()->prepare('INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug) VALUES (?,?,NULL,?,?)')->execute([$id, $pub, $nome, $slug]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id, $texto]);
}
function empresa(string $ato, string $nome, int $ordem = 0): void {
    Banco::pdo()->prepare("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES (?,'instrumento',?,'contratada',?,?,NULL,NULL)")
        ->execute([$ato, $ordem, $nome, strtolower($nome)]);
}

// ---- Pastas: grupos completos, uma grafia cortada e lixo
$orgaos = [['p-infra', 'Secretaria de Estado de Infraestrutura e Obras', 'secretaria-de-estado-de-infraestrutura-e-obras'],
    ['p-corte', 'Secretaria de estado de inf', 'secretaria-de-estado-de-inf'],
    ['p-saude', 'Secretaria de Estado de Saúde', 'secretaria-de-estado-de-saude'],
    ['p-varias', 'Várias vinculadas', 'varias'],
    ['p-aviso', 'Avisos, editais e termos de contratos', 'avisos-editais-e-termos-de-contratos']];
foreach ($orgaos as [$id, $nome, $slug]) { ato($id, '2026-01-10', $nome, $slug); empresa($id, 'EMPRESA ' . $id); }
$slugs = array_merge(array_column($orgaos, 2), ['', '?', 'secretaria-de-estado-de-xyz', 'secretaria-de-estado-de-infraestrutura-e-obras', 'gabinete-do-governador']);

// (a) pastaReconhecida
Empresas::esquecerPastas();
$comMemo = []; foreach ($slugs as $s) { $comMemo[$s] = Empresas::pastaReconhecida($s); }
$comMemo2 = []; foreach ($slugs as $s) { $comMemo2[$s] = Empresas::pastaReconhecida($s); }   // 2ª rodada: vem do memo
$semMemo = []; foreach ($slugs as $s) { Empresas::esquecerPastas(); $semMemo[$s] = Empresas::pastaReconhecida($s); }
checa('pastaReconhecida: memoizada == recalculada a cada chamada (' . count($slugs) . ' slugs)', $comMemo === $semMemo && $comMemo2 === $semMemo, true);
checa('pastaReconhecida: valores esperados (cortada false, completa true, lixo false)',
    [$semMemo['secretaria-de-estado-de-inf'], $semMemo['secretaria-de-estado-de-infraestrutura-e-obras'], $semMemo['secretaria-de-estado-de-saude'], $semMemo['varias'], $semMemo['?'], $semMemo['avisos-editais-e-termos-de-contratos']],
    [false, true, true, false, false, false]);
// esquecerPastas limpa o memo: tirando o grupo completo, a antes "cortada" passa a ser reconhecida.
Empresas::esquecerPastas();
checa('pastaReconhecida: com o grupo completo, a cortada é rejeitada (memo preenchido)', Empresas::pastaReconhecida('secretaria-de-estado-de-inf'), false);
Banco::pdo()->exec("DELETE FROM contratacao_empresa WHERE ato_id = 'p-infra'");
checa('pastaReconhecida: sem esquecerPastas o memo segue valendo', Empresas::pastaReconhecida('secretaria-de-estado-de-inf'), false);
Empresas::esquecerPastas();
checa('pastaReconhecida: esquecerPastas limpa o memo (e a versão do cache de pastas mudou com a tabela)', Empresas::pastaReconhecida('secretaria-de-estado-de-inf'), true);
checa('pastaReconhecida: mesmo slug, mesmo valor antes e depois de esquecerPastas quando nada mudou',
    [Empresas::pastaReconhecida('secretaria-de-estado-de-saude'), (static function (): bool { Empresas::esquecerPastas(); return Empresas::pastaReconhecida('secretaria-de-estado-de-saude'); })()], [true, true]);

// (c) linhasPastas: cache == consulta direta (e o cache segue a tabela)
$ordena = static function (array $l): array { usort($l, static fn($a, $b) => strcmp((string) $a['slug'], (string) $b['slug'])); return $l; };
$limpar();
$cache1 = Empresas::linhasPastas(); $cache2 = Empresas::linhasPastas(); $direto = Empresas::linhasPastas(true);
checa('linhasPastas: cache (frio e quente) == consulta direta (' . count($direto) . ' linhas)', $ordena($cache1) === $ordena($direto) && $ordena($cache2) === $ordena($direto) && count($direto) > 0, true);
empresa('p-saude', 'OUTRA DA SAUDE', 1);
checa('linhasPastas: após inserir em contratacao_empresa o cache acompanha a tabela', $ordena(Empresas::linhasPastas()) === $ordena(Empresas::linhasPastas(true)), true);
Empresas::comCorte('2026-01-01', false, static function () use ($ordena): void {
    checa('linhasPastas: com corte lê direto', $ordena(Empresas::linhasPastas()) === $ordena(Empresas::linhasPastas(true)), true);
});

// (b) TomadasContas::daEmpresa
$cn = static fn (string $raiz, string $filial = '0001', string $dv = '00'): string => substr($raiz, 0, 2) . '.' . substr($raiz, 2, 3) . '.' . substr($raiz, 5, 3) . '/' . $filial . '-' . $dv;
ato('t-a', '2026-03-01', null, null, 'INSTAURA TOMADA DE CONTAS. Empresa CNPJ ' . $cn('11111111') . ' e filial 11111111000211 e ' . $cn('22222222') . '.');
ato('t-b', '2026-03-02', null, null, 'Aviso: a Comissão de Tomada de Contas notifica a empresa CNPJ ' . $cn('22222222') . '.');
ato('t-sem', '2026-03-03', null, null, 'INSTAURA TOMADA DE CONTAS sem nenhum CNPJ citado.');
for ($i = 1; $i <= 25; $i++) { ato(sprintf('t-m%02d', $i), sprintf('2026-04-%02d', $i), null, null, 'INSTAURA TOMADA DE CONTAS. CNPJ ' . $cn('33333333') . '.'); }
$limpar();
$raizes = ['11111111', '22222222', '33333333', '44444444', 'abc', '1234567'];
$direta = TomadasContas::calcularPorRaiz();
$todos = true; $n = 0;
foreach ($raizes as $r) {
    foreach ([1, 4, 20] as $lim) {
        $esperado = preg_match('/^\d{8}$/D', $r) ? array_slice($direta[$r] ?? [], 0, $lim) : [];
        $n++; if (TomadasContas::daEmpresa($r, $lim) !== $esperado) { $todos = false; echo "  difere: $r limite $lim\n"; }
    }
}
checa("daEmpresa: via cache == cálculo direto ($n combinações de raiz e limite)", $todos, true);
checa('daEmpresa: segunda leitura (cache em disco, memo novo) == direta', array_map(static fn ($r) => json_decode(json_encode(TomadasContas::porRaiz(true)[$r] ?? []), true), $raizes) === array_map(static fn ($r) => json_decode(json_encode($direta[$r] ?? []), true), $raizes), true);
checa('daEmpresa: um ato com dois CNPJs da mesma raiz entra uma vez; raiz sem citação e raiz mal formada devolvem []',
    [count(TomadasContas::daEmpresa('11111111')), TomadasContas::daEmpresa('44444444'), TomadasContas::daEmpresa('abc')], [1, [], []]);
checa('daEmpresa: um ato que cita duas raízes entra em cada uma; a ordem é data_pub DESC',
    [array_column(TomadasContas::daEmpresa('22222222'), 'id'), array_column(TomadasContas::daEmpresa('11111111'), 'id')], [['t-b', 't-a'], ['t-a']]);
checa('daEmpresa: limite respeitado (1, 4, 20) e teto de 20 por raiz com 25 atos',
    [count(TomadasContas::daEmpresa('33333333', 1)), count(TomadasContas::daEmpresa('33333333', 4)), count(TomadasContas::daEmpresa('33333333', 20)), count(TomadasContas::daEmpresa('33333333', 50))], [1, 4, 20, 20]);
checa('daEmpresa: formato do item', array_keys(TomadasContas::daEmpresa('11111111')[0]), ['id', 'data_pub', 'orgao', 'rotulo', 'categoria', 'no']);

// ---- Interno::emCache: janela fria (marcador `aquecendo`) e trava
$pastaCache = is_dir(dirname(RAIZ) . '/doerj-var') ? dirname(RAIZ) . '/doerj-var/cache' : sys_get_temp_dir() . '/doerj-cache';
@mkdir($pastaCache, 0700, true);
$marcador = $pastaCache . '/aquecendo';
$fam = 'zz' . bin2hex(random_bytes(4));   // família única por execução: não encosta nos caches reais
$limparFam = static function () use ($pastaCache, $fam, $marcador): void { foreach (glob($pastaCache . '/interno-' . $fam . '-*') ?: [] as $f) { @unlink($f); } @unlink($marcador); };
register_shutdown_function($limparFam);
$conta = 0;
$calc = static function (string $v) use (&$conta): callable { return static function () use (&$conta, $v): string { $conta++; return $v; }; };
$arquivosFam = static fn (): array => array_map('basename', glob($pastaCache . '/interno-' . $fam . '-*.json') ?: []);
$semear = static function () use ($fam, $calc, $marcador, &$conta): void {   // deixa só o arquivo "velho" (v1) na família, sem marcador
    @unlink($marcador); Interno::emCache($fam . '-a1', $calc('velho'), true, $fam); $conta = 0;
};
@unlink($marcador);
$r = Interno::emCache($fam . '-a1', $calc('v1'), false, $fam);
checa('emCache: sem marcador e sem arquivo calcula (1 chamada) e grava', [$r, $conta, count($arquivosFam())], ['v1', 1, 1]);
$conta = 0; $r = Interno::emCache($fam . '-a1', $calc('outro'), false, $fam);
checa('emCache: arquivo existente é lido sem calcular', [$r, $conta], ['v1', 0]);
$semear(); touch($marcador);
$r = Interno::emCache($fam . '-a2', $calc('v2'), false, $fam);
checa('emCache: no CLI (cron, aquecimento) o marcador não vale: calcula', [$r, $conta], ['v2', 1]);
Interno::$velhoNoCli = true;   // daqui em diante, o processo se comporta como pedido web
$semear(); touch($marcador);
$r = Interno::emCache($fam . '-a2', $calc('v2'), false, $fam);
checa('emCache: marcador recente + nome novo devolve a versão velha, sem calcular e sem gravar o nome novo', [$r, $conta, count($arquivosFam()), str_contains(implode(',', $arquivosFam()), '-a2-')], ['velho', 0, 1, false]);
$semear(); touch($marcador, time() - 4 * 3600);
$r = Interno::emCache($fam . '-a2', $calc('v2'), false, $fam);
checa('emCache: marcador com 4 h (vencido) calcula e grava', [$r, $conta], ['v2', 1]);
$semear(); touch($marcador);
$r = Interno::emCache($fam . '-a2', $calc('v2'), false, $fam, false);
checa('emCache: $aceitaVelho = false com marcador calcula', [$r, $conta], ['v2', 1]);
$semear(); touch($marcador);
$r = Interno::emCache($fam . '-a2', $calc('v2'), true, $fam);
checa('emCache: $forcar com marcador calcula', [$r, $conta], ['v2', 1]);
@unlink($marcador); $limparFam(); $conta = 0;
Interno::emCache($fam . '-a1', $calc('v1'), false, $fam);
checa('emCache: a trava (.lock) é apagada ao fim', glob($pastaCache . '/interno-' . $fam . '-*.lock') ?: [], []);
touch($marcador); $limparFam(); touch($marcador); $conta = 0;
$r = Interno::emCache($fam . '-a1', $calc('v1'), false, $fam);
checa('emCache: marcador recente mas família vazia calcula normalmente', [$r, $conta], ['v1', 1]);
@unlink($marcador);
Interno::$velhoNoCli = false;

// ---- Memo do score por chave (riscosEmCache) e versão que muda com a revisão
Empresas::riscosEmCache(true);
$l0 = Interno::$leituras;
$a = Empresas::riscosEmCache(); $b = Empresas::riscosEmCache();
checa('riscosEmCache: duas chamadas seguidas devolvem o mesmo valor e não relêem o arquivo', [$a === $b, Interno::$leituras === $l0], [true, true]);
$v0 = Empresas::versaoRiscos();
Empresas::marcarDuvida('empresa', '12345678', (string) array_key_first(Empresas::PESOS), 'Motivo de teste com mais de quinze caracteres.', 'prova');
checa('versaoRiscos muda depois de gravar uma revisão (a versão é refeita a cada chamada no CLI)', Empresas::versaoRiscos() !== $v0, true);
Empresas::riscosEmCache();
checa('riscosEmCache: com a versão nova, devolve um valor consistente', is_array(Empresas::riscosEmCache()['itens'] ?? null), true);

echo "\n$oks ok, $falhas FALHA\n";
exit($falhas ? 1 : 0);
