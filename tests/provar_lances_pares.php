<?php
/** Prova de tools/lances_pares.php. Lógica pura e dados sintéticos em memória: não precisa de banco. Uso: php tests/provar_lances_pares.php */
declare(strict_types=1);
require dirname(__DIR__) . '/tools/lances_pares.php';

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}

/** Lote em centavos: [[raiz_int|0, centavos], ...] vira o vetor plano de lp_carregar (fornecedores locais 0, 1, ...). */
function plano(array $ps): array { $f = []; foreach ($ps as $i => [$r, $c]) { array_push($f, $i, $r, $c); } return $f; }
const Q = ['d' => 0.02, 'k' => 2, 'pos' => 'qualquer'];
$par = static fn(array $esp, array $ps): array => lp_empates(plano($ps), $esp);

// "<5"
checa('"<5": 0 e 5 passam, 1 a 4 viram "<5"', [lp_n(0), lp_n(1), lp_n(4), lp_n(5), lp_n(900)], [0, '<5', '<5', 5, 900]);

// bordas de isolamento
checa('2% exato não isola; 1 centavo a mais isola', [$par(Q, [[1, 10000], [2, 10000], [3, 10200]]), $par(Q, [[1, 10000], [2, 10000], [3, 10201]])], [[], [[1, 2]]]);
checa('0,5% e 1%: o mesmo vizinho a 1,5% isola',
    [$par(['d' => 0.005, 'k' => 2, 'pos' => 'qualquer'], [[1, 10000], [2, 10000], [3, 10150]]), $par(['d' => 0.01, 'k' => 2, 'pos' => 'qualquer'], [[1, 10000], [2, 10000], [3, 10150]]), $par(['d' => 0.02, 'k' => 2, 'pos' => 'qualquer'], [[1, 10000], [2, 10000], [3, 10150]])],
    [[[1, 2]], [[1, 2]], []]);
checa('5%: vizinho a 4% não isola, a 6% isola', [$par(['d' => 0.05, 'k' => 2, 'pos' => 'qualquer'], [[1, 10000], [2, 10000], [3, 10400]]), $par(['d' => 0.05, 'k' => 2, 'pos' => 'qualquer'], [[1, 10000], [2, 10000], [3, 10600]])], [[], [[1, 2]]]);
checa('k=2: três no mesmo valor não conta; k=3 conta com os três pares',
    [$par(Q, [[1, 100], [2, 100], [3, 100], [4, 90000]]), $par(['d' => 0.02, 'k' => 3, 'pos' => 'qualquer'], [[3, 100], [1, 100], [2, 100], [4, 90000]]), $par(['d' => 0.02, 'k' => 3, 'pos' => 'qualquer'], [[1, 100], [2, 100], [3, 90000], [4, 95000]])],
    [[], [[1, 2], [1, 3], [2, 3]], [[1, 2]]]);
checa('valor zero, raiz nula e raiz repetida não formam par', [$par(Q, [[1, 0], [2, 0], [3, 5000]]), $par(Q, [[0, 100], [2, 100], [3, 5000]]), $par(Q, [[7, 100], [7, 100], [3, 5000]])], [[], [], []]);
checa('"rel": precisa de 3 valores distintos; o mais próximo tem de estar além da mediana dos intervalos',
    [$par(['d' => 'rel', 'k' => 2, 'pos' => 'qualquer'], [[1, 100], [2, 100], [3, 500]]),   // 2 valores distintos: não isola
     $par(['d' => 'rel', 'k' => 2, 'pos' => 'qualquer'], [[1, 100], [2, 100], [3, 500], [4, 900]]),   // intervalos 400, 400: distância 400, não é > 400
     $par(['d' => 'rel', 'k' => 2, 'pos' => 'qualquer'], [[1, 100], [2, 100], [3, 600], [4, 700], [5, 800]]),   // intervalos 500, 100, 100: mediana 100, distância 500
     $par(['d' => 'rel', 'k' => 2, 'pos' => 'qualquer'], [[1, 100], [2, 100], [3, 150], [4, 400], [5, 650]])],   // intervalos 50, 250, 250: mediana 250, distância 50
    [[], [], [[1, 2]], []]);
checa('"topo": só o 1º ou o 2º menor valor distinto',
    [$par(['d' => 0.02, 'k' => 2, 'pos' => 'topo'], [[1, 100], [2, 100], [3, 500], [4, 900]]), $par(['d' => 0.02, 'k' => 2, 'pos' => 'topo'], [[3, 50], [1, 100], [2, 100], [4, 900]]), $par(['d' => 0.02, 'k' => 2, 'pos' => 'topo'], [[3, 50], [4, 70], [1, 100], [2, 100]]), $par(Q, [[3, 50], [4, 70], [1, 100], [2, 100]])],
    [[[1, 2]], [[1, 2]], [], [[1, 2]]]);

// igualdade com rt_iguais_lote na primária, em lotes sintéticos variados
mt_srand(7);
$difer = 0; $comEmpate = 0; $total = 0;
for ($it = 0; $it < 3000; $it++) {
    $m = mt_rand(3, 9); $rows = [];
    $base = [100, 10000, 99999][mt_rand(0, 2)];
    for ($i = 0; $i < $m; $i++) {
        $r = mt_rand(1, 12) === 1 ? null : (string)(1000 + mt_rand(0, 14));
        $cent = mt_rand(0, 2) ? $base + mt_rand(0, 1) * mt_rand(0, 3) * (int)($base / 50) : $base + mt_rand(-3, 3) * (int)($base / 50) + mt_rand(0, 1);
        if (mt_rand(0, 9) === 0) { $cent = 0; }
        $rows[] = ['id_lic' => 1, 'lote' => 1, 'fornecedor' => 'F' . ($i % max(2, $m - 1)), 'raiz' => $r, 'valor' => sprintf('%d.%02d', intdiv($cent, 100), $cent % 100), 'quando' => null];
    }
    $esperado = rt_iguais_lote($rows);
    $d = lp_carregar($rows);
    $mine = [];
    foreach ($d['lotes'] as $l) { foreach (lp_empates($l['f'], Q) as [$a, $b]) { $mine[$a] = $mine[$b] = true; } }
    $total++;
    $nm = count($mine); $ne = count($esperado);
    if ($nm !== $ne) { $difer++; }
    if ($ne) { $comEmpate++; }
}
checa('lp_empates (2%, 2, qualquer) tem o mesmo número de raízes que rt_iguais_lote em 3000 lotes variados', $difer, 0);
checa('(os lotes sintéticos têm empates suficientes para a igualdade valer algo)', $comEmpate > 100, true);
// igualdade de conjunto: mapeio raiz em texto -> inteiro pela ordem de primeira aparição, igual à de lp_carregar
mt_srand(11); $difConj = 0;
for ($it = 0; $it < 2000; $it++) {
    $m = mt_rand(3, 8); $rows = [];
    for ($i = 0; $i < $m; $i++) {
        $cent = [10000, 10000, 10100, 10250, 20000][mt_rand(0, 4)];
        $rows[] = ['id_lic' => 1, 'lote' => 1, 'fornecedor' => 'F' . $i, 'raiz' => mt_rand(1, 10) === 1 ? null : (string)(1000 + $i), 'valor' => sprintf('%d.%02d', intdiv($cent, 100), $cent % 100), 'quando' => null];
    }
    $d = lp_carregar($rows);
    if (!$d['lotes']) { continue; }
    $mine = [];
    foreach (lp_empates($d['lotes'][0]['f'], Q) as [$a, $b]) { $mine[$a] = $mine[$b] = true; }
    $mapa = []; foreach ($rows as $r) { if ($r['raiz'] !== null && !isset($mapa[$r['raiz']])) { $mapa[$r['raiz']] = count($mapa) + 1; } }
    $esp = []; foreach (rt_iguais_lote($rows) as $r) { $esp[$mapa[$r]] = true; }
    ksort($mine); ksort($esp);
    if ($mine !== $esp) { $difConj++; }
}
checa('o conjunto de raízes é o mesmo que o de rt_iguais_lote (raízes distintas por fornecedor)', $difConj, 0);

// carga: LAN-01, LAN-02, centavos
$L = static fn(string $lic, string $lote, string $f, ?string $r, string $v, ?string $q = '2020-05-01'): array => ['id_lic' => $lic, 'lote' => $lote, 'fornecedor' => $f, 'raiz' => $r, 'valor' => $v, 'quando' => $q];
$d = lp_carregar([$L('1', '1', 'A', 'a', '200.00'), $L('1', '1', 'A', 'a', '100.10'), $L('1', '1', 'B', 'b', '100.1'), $L('1', '1', 'C', 'c', '150'),
                  $L('1', '2', 'A', 'a', '10'), $L('1', '2', 'B', 'b', '10')]);
checa('carga: lote com 2 fornecedores sai (LAN-01); repetido fica com o menor (LAN-02); "100.1" = 10010 centavos', [count($d['lotes']), array_values(array_filter($d['lotes'][0]['f'], static fn($x, $i) => $i % 3 === 2, ARRAY_FILTER_USE_BOTH))], [1, [10010, 10010, 15000]]);
checa('centavos (S1): mesma terminação fora de ,00/,50, valores diferentes, raízes distintas',
    [lp_empates_centavos(plano([[1, 10037], [2, 25037], [3, 40000]])), lp_empates_centavos(plano([[1, 10050], [2, 25050]])), lp_empates_centavos(plano([[1, 10037], [2, 10037]])), lp_empates_centavos(plano([[1, 10037], [1, 25037], [3, 99]])), lp_empates_centavos(plano([[1, 137], [2, 237], [3, 337]]))],
    [[[1, 2]], [], [], [], [[1, 2], [1, 3], [2, 3]]]);

// metades
$ids = []; for ($i = 1; $i <= 40; $i++) { $ids[$i] = crc32((string)$i) % 2 === 1 ? 1 : 2; }
$rowsH = []; foreach ([1, 2, 3, 4, 5, 6] as $i) { foreach (['a', 'b', 'c'] as $f) { $rowsH[] = $L((string)$i, '1', $f, $f, '10', $i <= 2 ? '2018-12-31' : ($i <= 4 ? '2019-01-01' : null)); } }
$dh = lp_carregar($rowsH);
checa('metades: crc32(id_lic) % 2 = 1 é a metade 1', array_map(static fn($l) => $l['h'], $dh['lotes']), array_map(static fn($i) => crc32((string)$i) % 2 === 1 ? 1 : 2, [1, 2, 3, 4, 5, 6]));
checa('metades no tempo: antes de 2019-01-01 = 1, depois = 2, sem data = fora (0)', array_map(static fn($l) => $l['ht'], $dh['lotes']), [1, 1, 2, 2, 0, 0]);

// MH e permutação determinística com semente
$est = [['N' => 20, 'n1' => 8, 'masks' => [1, 1, 1, 1, 1, 1, 1], 'tot' => [7], 'a' => [6]], ['N' => 30, 'n1' => 10, 'masks' => [1, 1, 1], 'tot' => [3], 'a' => [1]]];
mt_srand(5); $p1 = lp_perm($est, 1, 300); mt_srand(5); $p2 = lp_perm($est, 1, 300);
checa('permutação: mesma semente, mesmo resultado', $p1 === $p2, true);
checa('permutação: o RR é o de rt_mh e o p é (1+k)/(1+n)', [$p1[0]['rr'] === rt_mh([[6, 8, 1, 12], [1, 10, 2, 20]])['rr'], abs($p1[0]['p'] * 301 - round($p1[0]['p'] * 301)) < 1e-9, $p1[0]['p'] > 0 && $p1[0]['p'] < 0.05], [true, true, true]);
$nulo = [['N' => 40, 'n1' => 20, 'masks' => [1, 1, 1, 1], 'tot' => [4], 'a' => [2]]];
mt_srand(5); $pn = lp_perm($nulo, 1, 500);
checa('permutação: exposição sem relação com o desfecho dá RR 1 e p grande', [$pn[0]['rr'], $pn[0]['p'] > 0.3], [1.0, true]);
checa('permutação: sem exposição ou sem desfecho, RR e p são nulos', [lp_perm([['N' => 5, 'n1' => 0, 'masks' => [1], 'tot' => [1], 'a' => [0]]], 1, 10)[0]['p'], lp_perm([], 1, 10)[0]['rr']], [null, null]);

// caminho completo em memória: par plantado contra dados sem par
function sintetico(int $lotes, int $raizes, int $semente, bool $plantar): array
{
    mt_srand($semente); $rows = [];
    for ($i = 0; $i < $lotes; $i++) {
        $m = mt_rand(4, 8); $in = [];
        $plant = $plantar && mt_rand(1, 10) <= 8;
        if ($plant) { $in = [1, 2]; }
        while (count($in) < $m) { $r = mt_rand(1, $raizes); if (!in_array($r, $in, true)) { $in[] = $r; } }
        shuffle($in);
        $empate = $plant ? (mt_rand(1, 10) <= 7) : mt_rand(1, 10) <= 2;
        $par = $empate ? ($plant ? [1, 2] : array_slice($in, 0, 2)) : [];
        $cent = 100000 + mt_rand(0, 900000);
        foreach ($in as $j => $r) {
            $v = in_array($r, $par, true) ? 55555 : 100000 + $j * 100000 + mt_rand(0, 90000);
            $rows[] = ['id_lic' => (string)(intdiv($i, 2) + 1), 'lote' => (string)($i % 2 + 1), 'fornecedor' => 'F' . $r, 'raiz' => sprintf('%08d', $r), 'valor' => sprintf('%d.%02d', intdiv($v, 100), $v % 100), 'quando' => '2020-01-01'];
        }
    }
    return $rows;
}
$dp = lp_carregar(sintetico(900, 30, 3, true));
$r = lp_especificacao($dp, LP_PRIMARIA, 300);
checa('fumaça: par plantado dá P1 com RR > 1 e p pequeno', [$r['p1']['rr'] > 1.5, $r['p1']['p'] < 0.05], [true, true]);
checa('fumaça: o mesmo par some no F1 (desfecho com outra empresa) e no placebo', [$r['f1']['rr'] === null || $r['f1']['rr'] < $r['p1']['rr'] / 2, isset($r['f2']['p'])], [true, true]);
$dn = lp_carregar(sintetico(900, 30, 4, false));
$rn = lp_especificacao($dn, LP_PRIMARIA, 300);
checa('fumaça: sem par plantado, p não é pequeno', $rn['p1']['p'] === null || $rn['p1']['p'] > 0.05, true);
checa('fumaça: determinístico por especificação', lp_especificacao($dn, LP_PRIMARIA, 300) == $rn, true);
$ps = lp_parte($dp, 'primaria', 0, 19, 100, 20);
checa('lp_parte primária devolve a especificação 8 com 100 permutações', [$ps['primaria']['indice'], $ps['primaria']['permutacoes']], [8, 100]);
checa('lp_parte grade 6-9 pula a primária', array_keys(lp_parte($dp, 'grade', 6, 9, 100, 20)['grade']), [6, 7, 9]);
$f3 = lp_f3($dp, lp_pares_por_lote($dp, Q), 30);
checa('F3: o par plantado dá fração de lotes em pares repetidos acima do nulo U (o nulo P, que já pesa a propensão do par, explica mais)', [$f3['nulo_U']['fracao_lotes_em_pares_2mais']['p'] < 0.1, $f3['nulo_P']['fracao_lotes_em_pares_2mais']['p'] >= $f3['nulo_U']['fracao_lotes_em_pares_2mais']['p'], $f3['simulacoes']], [true, true, 30]);
checa('F3: histograma em 4 faixas, sem identificar ninguém', array_keys($f3['excesso_por_par_sob_U']), ['menor_que_1', '1_a_2', '2_a_5', '5_ou_mais']);
$j = json_encode(['a' => $r, 'f3' => $f3, 'c' => lp_contagens($dp)]);
checa('a saída não traz id de licitação nem raiz em texto', [str_contains($j, '00000001'), str_contains($j, 'F1')], [false, false]);

// S1, S2, S3, S4 no caminho completo
$s1 = lp_s1($dp, lp_pares_por_lote($dp, Q), 100, 20);
checa('S1 devolve P1, F1, F3 (só U) e a sobreposição', [isset($s1['p1']['rr']), isset($s1['f1']), array_keys($s1['f3']) === ['observado', 'simulacoes', 'nulo_U', 'excesso_por_par_sob_U'], isset($s1['sobreposicao'])], [true, true, true, true]);
$s2 = lp_s2($dp, lp_pares_por_lote($dp, Q));
checa('S2: fração entre 0 e 1', $s2['fracao'] >= 0 && $s2['fracao'] <= 1, true);
checa('S4 (metades no tempo) roda e usa só lotes com data', lp_parte($dp, 's4', 0, 19, 100, 20)['s4']['lotes_metade2'] >= 0, true);
// S3 com lances sintéticos: o parceiro "suprime" (1 linha na fase lance) nos lotes em que B está
$lan = [];
foreach (sintetico(900, 30, 3, true) as $k => $row) { if ($row['raiz'] !== '00000000') { $lan[] = [$row['id_lic'], $row['lote'], $row['raiz']]; $lan[] = [$row['id_lic'], $row['lote'], $row['raiz']]; } }
$d3 = lp_carregar(sintetico(900, 30, 3, true), $lan);
checa('S3: lotes com etapa de lances ativa são contados', count($d3['ativo']) > 0, true);
checa('S3 roda e devolve P1 e o placebo', array_keys(lp_s3($d3, lp_pares_por_lote($d3, Q), 100)), ['empresas_focais', 'lotes_metade2_ativos', 'p1', 'f2']);

// ===== Segundo estágio (--punicao): lógica pura, sem banco =====
$R8 = static fn(int $n): string => sprintf('%08d', $n);
$cent = static fn(int $c): string => sprintf('%d.%02d', intdiv($c, 100), $c % 100);
/** Acrescenta um lote ($ps: [[raiz_n, centavos], ...]), fornecedor = a raiz; $quando null = sem data. */
function loteP(array &$rows, int $lic, ?string $quando, array $ps): void
{
    global $R8, $cent;
    foreach ($ps as [$r, $c]) { $rows[] = ['id_lic' => (string)$lic, 'lote' => '1', 'fornecedor' => 'F' . $r, 'raiz' => $R8($r), 'valor' => $cent($c), 'quando' => $quando]; }
}
$T = '2022-01-01'; $FIM = '2023-12-31';
$lic = 0; $fill = 5000; $rows = [];
$empate = static function (int $a, int $b, ?string $q, int $vezes = 1) use (&$rows, &$lic, &$fill): void { for ($i = 0; $i < $vezes; $i++) { loteP($rows, ++$lic, $q, [[$a, 10000], [$b, 10000], [++$fill, 50000]]); } };
$junto = static function (int $a, int $b, ?string $q, int $vezes) use (&$rows, &$lic, &$fill): void { for ($i = 0; $i < $vezes; $i++) { loteP($rows, ++$lic, $q, [[$a, 10000], [$b, 20000], [++$fill, 50000]]); } };
$A = 1; $B = 2; $C = 3; $G = 4; $H = 5; $E = 6; $F = 7; $I = 8; $J = 9; $K = 10; $M = 11; $N = 12; $O = 13; $P = 14; $Q = 15; $RR = 16; $S = 17; $U = 18; $V = 19;
$empate($A, $B, '2021-05-01', 2); $empate($A, $C, '2021-05-01', 3); $empate($G, $H, '2021-05-01', 5);
$junto($E, $F, '2021-05-01', 4); $junto($E, $H, '2021-05-01', 3); $junto(20, 21, '2021-05-01', 2); $junto($I, $J, '2021-05-01', 4); $empate($I, $J, '2021-05-01', 1);
$empate($K, $M, '2022-01-01'); $empate($K, $M, '2023-12-31'); $empate($K, $M, '2022-07-07');   // só depois de T (T e o fim da janela entram)
$empate($N, $O, '2021-05-01'); $empate($N, $O, '2022-06-01', 2);
$empate($P, $Q, '2021-05-01', 3);
$empate($RR, $S, '2022-06-01', 2); $empate($RR, $S, '2024-01-01');   // um dia depois do fim da janela: fora
$empate($U, $V, '2021-12-31', 2); $empate($U, $V, '2022-01-01');   // o de T não é "antes de T"
$empate(30, 31, null, 3);   // sem data: fora dos dois lados
$d = lp_carregar($rows, [], [$T]);
$idr = static fn(int $n): int => $d['mapa'][$R8($n)];
$s = lp_sinais_par($d, $T, $FIM, [$idr($C) => true]);
$nomes = static fn(int $n): array => array_keys($s['sinais'][$idr($n)] ?? []);
$ord = static function (array $x): array { sort($x); return $x; };
checa('limiar 3 contra 2: o par com 3 empates dá par_repetido nos dois; o com 2 só dá par_repetido_2',
    [$ord($nomes($B)), $ord($nomes($C)), in_array('par_repetido', $nomes($A), true), in_array('par_repetido_2', $nomes($A), true)],
    [['par_repetido_2'], ['par_repetido', 'par_repetido_2'], true, true]);
checa('L* = mediana (não a média) dos lotes juntos dos pares com 3+ empates (3, 5 e 3 -> 3)', $s['L'], 3.0);
checa('F2: parceiro com >= L* lotes juntos (igual conta) e 0 empates sinaliza; com menos lotes (2), ou com 1 empate, não',
    [$nomes($E), $nomes($F), in_array('par_placebo', $nomes($H), true), $nomes(20), $nomes($I), $nomes($J)], [['par_placebo'], ['par_placebo'], true, [], [], []]);
checa('F2: quem tem empate com o parceiro (par_repetido) não vira placebo por ele', in_array('par_placebo', $nomes($A), true), false);
checa('F3: par_repetido_pos usa só lotes de T até o fim da janela (T e o fim entram; um dia depois, não; sem data, não)',
    [$nomes($K), $nomes($M), in_array('par_repetido_pos', $nomes($RR), true), in_array('par_repetido_pos', $nomes($N), true), $nomes(30)], [['par_repetido_pos'], ['par_repetido_pos'], false, false, []]);
checa('F3: o sinal de antes (par_repetido) só olha lotes antes de T (o lote de T e os de depois não contam)',
    [in_array('par_repetido', $nomes($K), true), in_array('par_repetido', $nomes($N), true), in_array('par_repetido', $nomes($P), true), in_array('par_repetido', $nomes($U), true), in_array('par_repetido_2', $nomes($U), true)], [false, false, true, false, true]);
checa('parceiro_punido: só quem tem par_repetido com um parceiro punido antes do corte', [in_array('parceiro_punido', $nomes($A), true), in_array('parceiro_punido', $nomes($C), true), in_array('parceiro_punido', $nomes($B), true), in_array('parceiro_punido', array_keys(lp_sinais_par($d, $T, $FIM)['sinais'][$idr($A)] ?? []), true)], [true, false, false, false]);
checa('lotes de empate da empresa (F1): A tem 5 (2 com B, 3 com C); K, sem empate antes de T, não aparece', [$s['nEmp'][$idr($A)], isset($s['nEmp'][$idr($K)])], [5, false]);
checa('faixas do número de lotes de empate: 1, 2-4, 5-14, 15+', array_map('lp_faixa_empate', [1, 2, 4, 5, 14, 15]), ['1', '2-4', '2-4', '5-14', '5-14', '15+']);
checa('um par repetido em dois valores do mesmo lote vale um lote', lp_empate_contagens([[[1, 2], [1, 2]], [[1, 2]]])[0], [lp_chave(1, 2) => 2]);
checa('mediana: ímpar, par, vazia', [lp_mediana([5, 3, 9]), lp_mediana([3, 5]), lp_mediana([])], [5.0, 4.0, null]);
checa('efeito mínimo detectável: exp(2,8 x EP), EP = (ln sup - ln inf) / 3,92', [round(lp_emd([0.5, 2.0]), 4), lp_emd([null, 2.0]), lp_emd([0.0, 2.0])], [round(exp(2.8 * log(4.0) / 3.92), 4), null, null]);

// cobertas e lotes disputados por raiz: todos os lotes antes de T, mesmo com 2 fornecedores (como rt_lances), sem os sem data nem os de T em diante
$r2 = []; loteP($r2, 1, '2021-01-01', [[1, 100], [2, 200], [3, 300]]); loteP($r2, 2, '2021-02-01 10:00:00', [[1, 100], [2, 200]]); loteP($r2, 3, '2022-01-01', [[1, 100], [2, 200], [3, 300]]); loteP($r2, 4, null, [[1, 100], [4, 100], [5, 300]]);
$dc = lp_carregar($r2, [], [$T]);
checa('lotes disputados por raiz antes de T: lote de 2 fornecedores conta, o de T e o sem data não; "q" guarda só a data', [$dc['cob'][$T][$dc['mapa'][$R8(1)]], $dc['cob'][$T][$dc['mapa'][$R8(3)]], isset($dc['cob'][$T][$dc['mapa'][$R8(4)]]), count($dc['lotes']), $dc['lotes'][0]['q']], [2, 1, false, 3, '2021-01-01']);

// permutação: semente por sorteio, independente do estado do gerador
$est = [['N' => 20, 'n1' => 8, 'masks' => [1, 1, 1, 1, 1, 1, 1], 'tot' => [7], 'a' => [6]], ['N' => 30, 'n1' => 10, 'masks' => [1, 1, 1], 'tot' => [3], 'a' => [1]]];
mt_srand(1); $q1 = lp_perm($est, 1, 200, LP_SEMENTE + 200); mt_srand(99999); mt_rand(); $q2 = lp_perm($est, 1, 200, LP_SEMENTE + 200);
$meio = [['N' => 40, 'n1' => 20, 'masks' => [1, 1, 1, 1], 'tot' => [4], 'a' => [3]]];
mt_srand(1); $m1 = lp_perm($meio, 1, 400, LP_SEMENTE + 200); mt_srand(99999); $m2 = lp_perm($meio, 1, 400, LP_SEMENTE + 200); mt_srand(5); $m3 = lp_perm($meio, 1, 400);
checa('permutação com semente por sorteio: o resultado não depende do estado anterior do gerador (p de meio de faixa, para valer algo)', [$q1 === $q2, $m1 === $m2, $m1[0]['p'] > 0.05 && $m1[0]['p'] < 0.95, $m1[0]['p'] !== $m3[0]['p']], [true, true, true, true]);
checa('permutação com semente: p = (1 + k) / 201 e o RR é o de MH', [abs($q1[0]['p'] * 201 - round($q1[0]['p'] * 201)) < 1e-9, $q1[0]['rr'] === rt_mh([[6, 8, 1, 12], [1, 10, 2, 20]])['rr']], [true, true]);

// o caminho completo: empresas de par repetido punidas dão RR > 1 e p pequeno; sem relação, p grande
/** 12 pares com 3 empates ($qSinal), 12 empresas de empates espalhados (3 parceiros, nenhum repetido), 96 sem empate; cada uma com 4 lotes. Rótulos por grupo. */
function plantado(string $qSinal, array $pos): array
{
    $rows = []; $lic = 0; $f = 100000; $uni = []; $y = [];
    $normal = static function (int $r, int $n) use (&$rows, &$lic, &$f): void { for ($i = 0; $i < $n; $i++) { loteP($rows, ++$lic, '2021-03-01', [[$r, 10000], [++$f, 20000], [++$f, 40000]]); } };
    $tie = static function (int $a, int $b, string $q) use (&$rows, &$lic, &$f): void { loteP($rows, ++$lic, $q, [[$a, 10000], [$b, 10000], [++$f, 50000]]); };
    $grupo = [];
    for ($p = 0; $p < 12; $p++) {   // sinal: raízes 1..24
        $a = 2 * $p + 1; $b = $a + 1;
        for ($i = 0; $i < 3; $i++) { $tie($a, $b, $qSinal); }
        $normal($a, 1); $normal($b, 1);
        $grupo['sinal'][] = $a; $grupo['sinal'][] = $b;
    }
    for ($i = 0; $i < 12; $i++) {   // espalhados: raízes 101..112, grau 3 (vizinhos +1 e +6, cada aresta um lote), um lote normal a mais
        $grupo['espalhado'][] = 101 + $i;
        $tie(101 + $i, 101 + ($i + 1) % 12, '2021-03-01');
        if ($i < 6) { $tie(101 + $i, 101 + $i + 6, '2021-03-01'); }
        $normal(101 + $i, 1);
    }
    for ($i = 0; $i < 96; $i++) { $normal(201 + $i, 4); $grupo['normal'][] = 201 + $i; }
    foreach ($grupo as $g => $rs) { foreach ($rs as $k => $r) { $uni[sprintf('%08d', $r)] = true; $y[sprintf('%08d', $r)] = $k < $pos[$g] ? 1 : 0; } }
    return [$rows, $uni, $y];
}
function rodaPlantado(string $qSinal, array $pos, array $punidas = [], int $nperm = 300): array
{
    global $T, $FIM;
    [$rows, $uni, $y] = plantado($qSinal, $pos);
    $d = lp_carregar($rows, [], [$T]);
    $faixa = array_map(static fn($_) => '4-9', $uni);
    $pun = []; foreach ($punidas as $n) { $pun[$d['mapa'][sprintf('%08d', $n)]] = true; }
    $c = lp_punicao_corte($d, $T, $FIM, $uni, ['R1' => $y, 'R2' => $y, 'R5' => array_map(static fn($_) => 0, $y)], $faixa, $pun);
    return [$c, lp_punicao_publicar([$c], $nperm), array_keys($uni)];
}
[$cp, $pp, $unis] = rodaPlantado('2021-03-01', ['sinal' => 20, 'espalhado' => 3, 'normal' => 1], [1]);
checa('plantado: 132 cobertas, 24 com par_repetido, 36 com algum empate, L* = 3', [$cp['cobertas'], $cp['com_sinal']['par_repetido'], $cp['com_um_lote_de_empate'], $cp['L_estrela']], [132, 24, 36, 3.0]);
$pr = $pp['permutacao_R1_somada']['primaria_par_repetido'];
checa('plantado: par repetido punido dá RR > 1 e p de permutação pequeno', [$pr['rr'] > 5, $pr['p'] < 0.05, $pp['somado']['sinais']['R1']['par_repetido']['rr'] === $pr['rr']], [true, true, true]);
checa('plantado: F1 (só quem tem empate, estratos por lotes de empate) também > 1', [$pp['permutacao_R1_somada']['f1_volume_de_empate']['rr'] > 1], [true]);
checa('plantado: a saída traz o efeito mínimo detectável e a regra de decisão', [$pr['emd'] > 1, array_keys($pp['regra_de_decisao']), $pp['regra_de_decisao']['leitura']],
    [true, ['condicao_1_rr_acima_de_1_e_p_abaixo_de_0_05', 'condicao_2_placebo_p_0_05_ou_mais_ou_rr_menor_que_metade', 'leitura', 'emd_da_primaria'], 'placebo_indeterminado']);
checa('plantado: parceiro_punido com 1 empresa sai como "<5" (nunca o número 1)', [$pp['cortes'][0]['com_sinal']['parceiro_punido'], $pp['somado']['sinais']['R1']['parceiro_punido']['empresas_com_sinal']], ['<5', '<5']);
mt_srand(3); [, $pp2] = rodaPlantado('2021-03-01', ['sinal' => 20, 'espalhado' => 3, 'normal' => 1], [1]);
checa('plantado: a saída é a mesma em duas execuções', $pp2 == $pp, true);
[, $pn] = rodaPlantado('2021-03-01', ['sinal' => 6, 'espalhado' => 3, 'normal' => 24]);
$rn = $pn['permutacao_R1_somada']['primaria_par_repetido'];
checa('sem relação (25% de punidas em todos os grupos): RR 1 e p grande; sem o corte da regra, "evidência insuficiente"', [round($rn['rr'], 6), $rn['p'] > 0.3, $pn['regra_de_decisao']['leitura']], [1.0, true, 'evidencia_insuficiente']);
[$cf3, $pf3] = rodaPlantado('2022-06-01', ['sinal' => 20, 'espalhado' => 3, 'normal' => 1]);
checa('F3: com os empates só depois de T, par_repetido some e par_repetido_pos é das 24 empresas (e o F3 em R1 aparece)', [$cf3['com_sinal']['par_repetido'], $cf3['com_sinal']['par_repetido_pos'], array_key_exists('p', $pf3['permutacao_R1_somada']['f3_placebo_de_corte'])], [0, 24, true]);
$jj = json_encode($pp);
$vaza = []; foreach ($unis as $u) { if (str_contains($jj, $u)) { $vaza[] = 'raiz'; } } foreach ([1, 24, 105, 205] as $u) { if (str_contains($jj, 'F' . $u . '"')) { $vaza[] = 'F'; } }
checa('a saída do segundo estágio não traz raiz, fornecedor nem id de licitação', $vaza, []);
checa('lp_resumo: 3 empresas e 1 positiva saem "<5"; 10 e 7 saem como número', [lp_resumo([['faixas' => [['com_pos' => 1, 'com_n' => 3, 'sem_pos' => 0, 'sem_n' => 10]]]], ['rr' => null, 'ic95' => [null, null]])['empresas_com_sinal'], lp_resumo([['faixas' => [['com_pos' => 7, 'com_n' => 10, 'sem_pos' => 0, 'sem_n' => 10]]]], ['rr' => 2.0, 'ic95' => [1.0, 4.0]])['positivas_entre_elas']], ['<5', 7]);
$rg = static fn(?float $rr1, ?float $p1, ?float $rr2, ?float $p2): string => lp_regra(['rr' => $rr1, 'p' => $p1, 'ic95' => [1.0, 3.0]], ['rr' => $rr2, 'p' => $p2, 'ic95' => [1.0, 3.0]])['leitura'];
checa('regra de decisão: (1) falha -> evidência insuficiente; (2) por p >= 0,05 ou por RR < metade; placebo forte -> sem separação',
    [$rg(2.0, 0.2, 1.0, 0.5), $rg(0.9, 0.01, 1.0, 0.5), $rg(2.0, 0.01, 1.0, 0.2), $rg(2.0, 0.01, 0.9, 0.01), $rg(2.0, 0.01, 1.5, 0.01), $rg(2.0, 0.01, null, null)],
    ['evidencia_insuficiente', 'evidencia_insuficiente', 'antecipa_punicao', 'antecipa_punicao', 'primaria_sem_separacao_do_placebo', 'placebo_indeterminado']);

// ===== Desfecho contínuo (--desconto): lógica pura, sem banco =====
checa('percentil: posto médio nos empates de r', lp_desc_percentis([10.0, 20.0, 40.0, 20.0]), [0.25, 0.625, 1.0, 0.625]);
checa('faixas de lotes e de mediana', [lp_desc_faixa_lotes(1), lp_desc_faixa_lotes(2), lp_desc_faixa_lotes(5), lp_desc_faixa_lotes(6), lp_desc_faixa_lotes(21), lp_desc_faixa_mediana(3.0), lp_desc_faixa_mediana(3.5), lp_desc_faixa_mediana(5.0), lp_desc_faixa_mediana(9.0), lp_desc_faixa_mediana(10.0)], [0, 1, 1, 2, 3, 0, 1, 1, 2, 3]);
$ob = static fn(string $k, array $rs, array $xs): array => array_map(static fn($r, $x) => [$k, $r, $x], $rs, $xs);
$e1 = lp_desc_montar($ob('A', [1.0, 2.0, 3.0, 4.0], [false, false, true, true]));
checa('dif à mão: expostas com os maiores r, percentis .25 .5 .75 1 -> .875 - .375 = .5', [count($e1), lp_desc_dif($e1), lp_desc_dif($e1, 'r')], [1, 0.5, 2.0]);
checa('estrato sem controle (ou sem exposta) sai', [count(lp_desc_montar($ob('A', [1.0, 2.0], [true, true]))), count(lp_desc_montar($ob('A', [1.0, 2.0], [false, false]))), lp_desc_dif([])], [0, 0, null]);
$e2 = lp_desc_montar(array_merge($ob('A', [1.0, 2.0, 3.0, 4.0], [false, false, true, true]), $ob('B', [5.0, 5.0, 5.0], [true, false, false]), $ob('C', [1.0, 2.0], [true, true])));
checa('ponderada pelo número de expostas: A (2 expostas, dif .5) e B (1 exposta, empate total, dif 0) -> 1/3; C sai', [count($e2), round(lp_desc_dif($e2), 9)], [2, round(1 / 3, 9)]);

$tm = lp_desc_perm(lp_desc_montar($ob('A', [0.6, 0.7, 0.8, 0.9, 1.0, 1.1, 1.2, 1.3, 1.4, 1.5], [false, false, false, false, false, false, true, true, true, true])), 2000, 5);
checa('um estrato com as expostas nos maiores r: dif > 0 e p pequeno (1/210 de chance)', [$tm["dif"] > 0.49, $tm['p'] < 0.02, $tm['detectavel'] > 0], [true, true, true]);
$tn = lp_desc_perm(lp_desc_montar($ob('A', [0.6, 0.7, 0.8, 0.9, 1.0, 1.1, 1.2, 1.3, 1.4, 1.5], [true, true, true, true, false, false, false, false, false, false])), 2000, 5);
checa('as expostas nos menores r: dif < 0 e p perto de 1', [$tn["dif"] < -0.49, $tn['p'] > 0.95], [true, true]);
checa('mesma semente, mesmo resultado; sem estrato informativo, tudo null', [lp_desc_perm($e2, 300, 7) == lp_desc_perm($e2, 300, 7), lp_desc_perm([], 10, 1)], [true, ['dif' => null, 'p' => null, 'detectavel' => null]]);
$tt = lp_desc_teste($ob('A', [1.0, 2.0, 3.0, 4.0, 9.0], [false, false, true, true, true]), 200, 9);
checa('teste: contagens (3 expostas, 2 controles "<5"), medianas de r', [$tt['n_expostas'], $tt['n_controles'], $tt['estratos_usados'], $tt['mediana_r_expostas'], $tt['mediana_r_controles']], ["<5", "<5", "<5", 4.0, 1.5]);
$rg = static fn(float $d, float $p, ?float $d1, ?float $p1): string => lp_desc_regra(['dif' => $d, 'p' => $p, 'detectavel' => 0.1], ['dif' => $d1, 'p' => $p1])['leitura'];
checa('regra: sinal de preço, exposição, sem efeito, inconclusivo, sem dados',
    [$rg(0.06, 0.01, 0.0, 0.5), $rg(0.06, 0.01, 0.02, 0.01), $rg(0.06, 0.01, 0.07, 0.01), $rg(0.06, 0.2, 0.0, 0.5), $rg(0.03, 0.01, 0.0, 0.5), $rg(0.06, 0.01, 0.04, 0.01), lp_desc_regra(['dif' => null, 'p' => null, 'detectavel' => null], ['dif' => null, 'p' => null])['leitura']],
    ['sinal_de_preco', 'sinal_de_preco', 'exposicao_nao_par', 'sem_efeito_detectavel', 'inconclusivo', 'inconclusivo', 'sem_dados']);
checa('pregão da Lei 8.666: casa "Pregão Eletrônico", não a Lei 14.133', [lp_desc_pregao_8666('Pregão Eletrônico'), lp_desc_pregao_8666('Pregão (Lei 14.133)'), lp_desc_pregao_8666('Concorrência'), lp_desc_pregao_8666(null)], [true, false, false, false]);

// planta: o par (1,2) empata isolado em 6 licitações da metade 1; na metade 2, 10 licitações com o par empatado fecham com pouco desconto (r .95), 30 sem o par fecham com r de .60 a .89
function idsPorMetade(int $h1, int $h2): array { $a = $b = []; for ($i = 1000; count($a) < $h1 || count($b) < $h2; $i++) { if (crc32((string)$i) % 2 === 1) { if (count($a) < $h1) { $a[] = $i; } } elseif (count($b) < $h2) { $b[] = $i; } } return [$a, $b]; }
[$m1, $m2] = idsPorMetade(6, 40);
$rowsD = []; $lics = []; $f = 7000;
foreach ($m1 as $id) { loteP($rowsD, $id, '2021-05-01', [[1, 10000], [2, 10000], [++$f, 50000]]); }
foreach ($m2 as $k => $id) {
    $exp = $k < 10;
    loteP($rowsD, $id, '2021-05-01', $exp ? [[1, 10000], [2, 10000], [++$f, 50000]] : [[++$f, 10000], [++$f, 20000], [++$f, 50000]]);
    $lics[] = ['id' => $id, 'srp' => 'N', 'valor_estimado' => '100.00', 'valor_homologado' => $exp ? '95.00' : sprintf('%.2f', 60 + ($k - 10)), 'abertura' => '2021-05-01 10:00:00', 'publicacao' => null, 'modalidade' => 'Pregão Eletrônico'];
}
$lics[] = ['id' => $m1[0], 'srp' => 'N', 'valor_estimado' => '0', 'valor_homologado' => '5', 'abertura' => null, 'publicacao' => null, 'modalidade' => 'x'];   // estimado zero: fora
$lics[] = ['id' => $m2[0], 'srp' => 'N', 'valor_estimado' => '10', 'valor_homologado' => '50', 'abertura' => null, 'publicacao' => null, 'modalidade' => 'x'];   // r = 5: fora
$dD = lp_carregar($rowsD);
checa('lp_carregar traz licmapa e nl (participantes por lote, por licitação)', [count($dD['licmapa']), $dD['nl'][$dD['licmapa'][(string)$m2[0]]]], [46, [3]]);
$exD = lp_desc_exposicoes($dD);
checa('exposições: 1 par repetido, 10 licitações E1 (todas da metade 2), 16 com E2 (6 da metade 1 e 10), sem placebo', [$exD['pares_repetidos'], count($exD['E1']), count($exD['E2']), count($exD['F1']), $exD['pares_placebo']], [1, 10, 16, 0, 0]);
$jD = lp_desc_medir($dD, $lics, 500);
$pD = $jD['testes']['primaria'];
checa('planta: primária com 10 expostas e 30 controles, dif perto de 0,5, p < 0,01', [$pD['n_expostas'], $pD['n_controles'], $pD["dif"] > 0.49, $pD['p'] < 0.01, $pD['mediana_r_expostas'], $pD['dif_r_ponderada'] > 0.2], [10, 30, true, true, 0.95, true]);
checa('planta: F2 (srp S) e F1 (sem placebo) sem expostas; E2 vê as 10; contagens da saída; regra', [$jD['testes']['F2']['n_expostas'], $jD['testes']['F1']['n_expostas'], $jD['testes']['E2']['n_expostas'], $jD['contagens']['metade2'], $jD['contagens']['pares_repetidos'], $jD['regra_de_decisao']['leitura']], [0, 0, 10, 40, '<5', 'sinal_de_preco']);
mt_srand(1);
checa('planta: a saída é a mesma em duas execuções e não traz id de licitação nem raiz', [lp_desc_medir($dD, $lics, 500) == $jD, str_contains(json_encode($jD), (string)$m2[0]), str_contains(json_encode($jD), '00000001')], [true, false, false]);

// ===== Desfecho contínuo (--orgaos): lógica pura, sem banco =====
checa('HHI à mão: 1 órgão = 1; dois órgãos iguais = 0,5; 3/1 = 0,625; vazio = 0', [lp_org_hhi(['a' => 7]), lp_org_hhi([5, 5]), lp_org_hhi([3, 1]), lp_org_hhi([])], [1.0, 0.5, 0.625, 0.0]);
checa('faixas de vitórias e de órgãos', [lp_org_faixa_vitorias(3), lp_org_faixa_vitorias(4), lp_org_faixa_vitorias(5), lp_org_faixa_vitorias(9), lp_org_faixa_vitorias(10), lp_org_faixa_vitorias(29), lp_org_faixa_vitorias(30),
    lp_org_faixa_orgaos(2), lp_org_faixa_orgaos(3), lp_org_faixa_orgaos(4), lp_org_faixa_orgaos(5), lp_org_faixa_orgaos(9), lp_org_faixa_orgaos(10)], [0, 0, 1, 1, 2, 2, 3, 0, 1, 1, 2, 2, 3]);
$lic2 = static function (int $n, int $de = 20000): array { $r = []; for ($i = $de; count($r) < $n; $i++) { if (crc32((string)$i) % 2 === 0) { $r[] = $i; } } return $r; };   // licitações da metade 2
$L = $lic2(40);
// X: 6 licitações (4 vencidas no órgão A, 2 participadas em B, C): vitórias concentradas, participação espalhada. Y: vence em 3 órgãos diferentes (D < 0)
$lin = [];
foreach ([0, 1, 2, 3] as $k) { $lin[] = [$L[$k], '00000001', $k === 0 ? 0 : 1, 'A']; }
$lin[] = [$L[0], '00000001', 1, 'A'];   // mesma licitação, dois itens vencidos: conta uma vez só
$lin[] = [$L[4], '00000001', 0, 'B']; $lin[] = [$L[5], '00000001', 0, 'C'];
foreach ([6, 7, 8] as $k) { $lin[] = [$L[$k], '00000002', 1, ['A', 'B', 'C'][$k - 6]]; }
$lin[] = [$L[9], '00000003', 1, 'A']; $lin[] = [$L[10], '00000003', 1, 'A']; $lin[] = [$L[11], '00000003', 1, 'A']; $lin[] = [$L[12], '00000003', 1, 'A'];   // 1 órgão só: fora
$lin[] = [$L[13], '00000004', 1, 'A']; $lin[] = [$L[14], '00000004', 1, 'B'];   // 2 vitórias: fora
$lin[] = [$L[15], '00000005', 1, null]; $lin[] = [$L[16], '00000005', 1, '']; $lin[] = [$L[17], '00000005', 1, 'A'];   // unidade nula/vazia saem
$h1 = 1; while (crc32((string)$h1) % 2 !== 1) { $h1++; }
$lin[] = [$h1, '00000001', 1, 'A'];   // metade 1: não entra no desfecho
$oe = lp_org_empresas($lin);
checa('universo: só 00000001 (2+ órgãos e 3+ vitórias; 4 vitórias em A apesar de 2 itens na primeira) e 00000002 (3 vitórias em 3 órgãos)', array_keys($oe['u']), ['00000001', '00000002']);
$x = $oe['u']['00000001'];
checa('concentrada: vitórias A=4 (HHI 1), participações A=4,B=1,C=1 (HHI 18/36 = 0,5) -> D = 0,5 > 0; topo = 1', [$x['nv'], $x['no'], round($x['D'], 9), round($x['HP'], 9), $x['topo']], [4, 3, 0.5, 0.5, 1.0]);
$y = $oe['u']['00000002'];
checa('espalhada: vitórias e participações iguais em 3 órgãos -> D = 0, topo = 1/3', [round($y['D'], 9), round($y['topo'], 9)], [0.0, round(1 / 3, 9)]);
checa('licitações por metade (com unidade): 16 na metade 2 (as 2 de unidade nula/vazia saem), 1 na metade 1', [$oe['lics']], [[1 => 1, 2 => 16]]);
$oe1 = lp_org_empresas($lin, 1);
checa('a metade 1 só vê a sua licitação (universo vazio)', [$oe1['u']], [[]]);

// planta ponta a ponta: o par (1,2) empata isolado em 6 licitações da metade 1 (par repetido). Expostas: raízes 1 e 2, vitórias todas em A, participação também em B e C.
// Controles: raízes 11..40, vitórias e participações espalhadas em A, B, C (D = 0).
[$m1, $m2] = idsPorMetade(6, 400);
$rowsO = []; $fo = 8000;
foreach ($m1 as $id) { loteP($rowsO, $id, '2021-05-01', [[1, 10000], [2, 10000], [++$fo, 50000]]); }
$linO = []; $cursor = 0; $prox = static function () use (&$cursor, $m2): int { return $m2[$cursor++]; };
foreach ([1, 2] as $r) {   // expostas: 6 vitórias em A, 1 participação em B e 1 em C
    for ($k = 0; $k < 6; $k++) { $linO[] = [$prox(), sprintf('%08d', $r), 1, 'A']; }
    $linO[] = [$prox(), sprintf('%08d', $r), 0, 'B']; $linO[] = [$prox(), sprintf('%08d', $r), 0, 'C'];
}
foreach (range(11, 40) as $r) {   // controles: 2 vitórias em A, 2 em B, 2 em C
    foreach (['A', 'A', 'B', 'B', 'C', 'C'] as $un) { $linO[] = [$prox(), sprintf('%08d', $r), 1, $un]; }
}
$dO = lp_carregar($rowsO);
$exO = lp_org_expostas($dO);
checa('expostas: 1 par repetido, 2 empresas em E1, nenhuma placebo', [$exO['pares_repetidos'], count($exO['E1']), count($exO['F1']), $exO['pares_placebo']], [1, 2, 0, 0]);
$jO = lp_org_medir($dO, $linO, 500);
$pO = $jO['testes']['primaria'];
checa('planta: primária com 2 expostas ("<5") e 30 controles, dif > 0 (expostas concentram mais) e p < 0,1', [$pO['n_expostas'], $pO['n_controles'], $pO['dif'] > 0, $pO['p'] < 0.1], ['<5', 30, true, true]);
checa('planta: contagens da saída e chaves de cada teste', [$jO['contagens']['empresas_no_universo'], array_keys($pO), array_keys($jO['testes'])],
    [32, ['n_expostas', 'n_controles', 'estratos_usados', 'dif', 'p', 'detectavel', 'mediana_expostas', 'mediana_controles'], ['primaria', 'F1', 'F2', 'S1', 'S2', 'S3']]);
mt_srand(1);
$jj = json_encode($jO);
checa('planta: mesma saída em duas execuções; sem raiz, id de licitação nem unidade', [lp_org_medir($dO, $linO, 500) == $jO, str_contains($jj, '00000001'), str_contains($jj, (string)$m2[0]), str_contains($jj, '"A"')], [true, false, false, false]);
checa('regra: usa o rótulo de divisão de mercado', [lp_org_regra(['dif' => 0.06, 'p' => 0.01, 'detectavel' => 0.1], ['dif' => 0.0, 'p' => 0.5])['leitura'], lp_org_regra(['dif' => 0.06, 'p' => 0.2, 'detectavel' => 0.1], ['dif' => 0.0, 'p' => 0.5])['leitura']], ['sinal_de_divisao_de_mercado', 'sem_efeito_detectavel']);

// ===== Rodízio dentro do órgão (--rodizio): lógica pura, sem banco =====
$zr = static fn(array $m): ?float => ($z = lp_rod_z($m)) === null ? null : round($z, 6);
checa('z de corridas à mão: ABAB (R=4, E=3, Var=2/3 pela fórmula) = +sqrt(1,5); AABB = -sqrt(1,5)', [$zr([1, 2, 1, 2]), $zr([1, 1, 2, 2]), $zr([2, 1, 2, 1])], [round(sqrt(1.5), 6), -round(sqrt(1.5), 6), round(sqrt(1.5), 6)]);
checa('z: sequência só com A sai, n = 3 sai, n = 4 com 1 B entra', [$zr([1, 1, 1, 1]), $zr([2, 2, 2, 2]), $zr([1, 2, 1]), $zr([1, 1, 1, 2]) !== null], [null, null, null, true]);
checa('z: ABABAB = AAABBB com sinal trocado e média dos dois é 0 (n = 6, E = 4, Var = 2*9*12/(36*5) = 1,2)', [$zr([1, 2, 1, 2, 1, 2]), $zr([1, 1, 1, 2, 2, 2]), round((float)$zr([1, 2, 1, 2, 1, 2]) + (float)$zr([1, 1, 1, 2, 2, 2]), 6)], [round(2 / sqrt(1.2), 6), -round(3 / sqrt(1.2), 6) + 0.0 === 0.0 ? 0.0 : round((2 - 4) / sqrt(1.2), 6), round(2 / sqrt(1.2) + (2 - 4) / sqrt(1.2), 6)]);
checa('faixas: itens 2, 3-5, 6+; participantes 2, 3, 4-5, 6-9, 10+; z do histograma', [lp_rod_faixa_itens(2), lp_rod_faixa_itens(3), lp_rod_faixa_itens(5), lp_rod_faixa_itens(6),
    lp_rod_faixa_part(2), lp_rod_faixa_part(3), lp_rod_faixa_part(4), lp_rod_faixa_part(5), lp_rod_faixa_part(6), lp_rod_faixa_part(9), lp_rod_faixa_part(10),
    lp_rod_faixa_z(-2.0), lp_rod_faixa_z(-1.5), lp_rod_faixa_z(0.0), lp_rod_faixa_z(1.0), lp_rod_faixa_z(2.0), lp_rod_faixa_z(2.1)], [0, 1, 1, 2, 0, 1, 2, 2, 3, 3, 4, 0, 1, 2, 3, 4, 5]);

// ordem: por data e por crc32 dão sequências diferentes sobre as mesmas licitações
$cr = []; for ($i = 100; count($cr) < 4; $i++) { $cr[crc32((string)$i)] = $i; }   // 4 licitações com crc32 distintos
$licsC = array_values($cr); $ents = []; $qq = [];
foreach ($licsC as $k => $l) { $ents[] = $l * 4 + ($k % 2 === 0 ? 1 : 2); $qq[$l] = '2021-01-0' . ($k + 1); }   // por data (a ordem de $licsC): ABAB
$porCrc = $licsC; usort($porCrc, static fn($a, $b) => crc32((string)$a) <=> crc32((string)$b));
$esperCrc = array_map(static fn($l) => ($l * 4 + 1) === $ents[array_search($l, $licsC, true)] ? 1 : 2, $porCrc);
checa('ordem: por data ABAB; por crc32 a ordem do crc32; desempate de data igual pelo id', [lp_rod_marcas($ents, $qq), lp_rod_marcas($ents, $qq, true), lp_rod_marcas([9 * 4 + 1, 8 * 4 + 2], [8 => '2021-01-01', 9 => '2021-01-01'])], [[1, 2, 1, 2], $esperCrc, [2, 1]]);

// coleta: itens disputados pelos dois, empate de itens, licitação sem item comum, unidade vazia, metade 1
$pk = lp_chave(1, 2);
$exMin = ['tipo' => [$pk => 1], 'mapa' => ['00000001' => 1, '00000002' => 2], 'n_repetidos' => 1, 'n_placebo' => 0, 'sobrepostos' => 0, 'placebo_cortado' => false];
$h2 = $lic2(8, 30000); $hh1 = 1; while (crc32((string)$hh1) % 2 !== 1) { $hh1++; }
$ln = [
    [$h2[0], 1, '00000001', 1, 'U', '2021-01-01'], [$h2[0], 1, '00000002', 0, 'U', '2021-01-01'],                                   // A vence: entra, marca A
    [$h2[1], 1, '00000001', 1, 'U', '2021-01-02'], [$h2[1], 1, '00000002', 0, 'U', '2021-01-02'],                                   // item 1: A vence
    [$h2[1], 2, '00000001', 0, 'U', '2021-01-02'], [$h2[1], 2, '00000002', 1, 'U', '2021-01-02'],                                   // item 2: B vence -> 1 x 1: empate sai
    [$h2[2], 1, '00000001', 1, 'U', '2021-01-03'], [$h2[2], 2, '00000002', 1, 'U', '2021-01-03'],                                   // sem item disputado pelos dois: não entra
    [$h2[3], 1, '00000001', 0, 'U', '2021-01-04'], [$h2[3], 1, '00000002', 1, 'U', '2021-01-04'],                                   // B vence: entra, marca B
    [$h2[4], 1, '00000001', 1, '  ', '2021-01-05'], [$h2[4], 1, '00000002', 0, '  ', '2021-01-05'],                                 // unidade só espaços: sai
    [$h2[5], 1, '00000001', 1, null, '2021-01-06'], [$h2[5], 1, '00000002', 0, null, '2021-01-06'],                                 // unidade nula: sai
    [$hh1, 1, '00000001', 1, 'U', '2021-01-07'], [$hh1, 1, '00000002', 0, 'U', '2021-01-07'],                                       // metade 1: sai
    [$h2[6], 1, '00000001', 0, 'V', '2021-01-08'], [$h2[6], 1, '00000002', 0, 'V', '2021-01-08'],                                   // ninguém venceu: não entra
];
$Sm = lp_rod_coletar($exMin, $ln);
$uU = $Sm['pares'][$pk]['u'][$Sm['un']['U']] ?? null;
checa('sequência do par: só as licitações 0 (A) e 3 (B); empate de itens, sem item comum, unidade vazia/nula e metade 1 ficam de fora', [lp_rod_marcas($uU, $Sm['q']), count($Sm['pares'][$pk]['u']), $Sm['nlic']], [[1, 2], 1, 5]);
checa('repartição: a licitação com 2 itens disputados e 1 x 1 vitórias conta como sucesso na faixa 2', [$Sm['pares'][$pk]['rep']], [[0 => [1, 1]]]);
checa('cobertura: itens disputados pelos dois (5) e vencidos por A ou B (4); a faixa de 2 participantes', [$Sm['pares'][$pk]['cob']], [[0 => [5, 4]]]);

// permutação no nível do par: todas as células do par mudam juntas (os sorteios só podem ser as 6 rotulagens possíveis dos pares)
$pp = [['r' => true, 'c' => [0 => [3, 30]]], ['r' => true, 'c' => [0 => [1, 0]]], ['r' => false, 'c' => [0 => [1, 0]]], ['r' => false, 'c' => [0 => [2, 0]]]];
$perm = lp_rod_perm($pp, 1, 300, 5, true);
$conj = []; foreach ([[0, 1], [0, 2], [0, 3], [1, 2], [1, 3], [2, 3]] as $rep) {
    $n1 = $s1 = $n0 = $s0 = 0; foreach ($pp as $i => $p) { [$n, $s] = $p['c'][0]; if (in_array($i, $rep, true)) { $n1 += $n; $s1 += $s; } else { $n0 += $n; $s0 += $s; } }
    $conj[] = round($s1 / $n1 - $s0 / $n0, 9);
}
$fora = array_filter($perm['sorteios'], static fn($x) => !in_array(round($x, 9), $conj, true));
checa('permutação: 300 sorteios, todos iguais a alguma das 6 rotulagens inteiras de pares; a observada está entre elas e p = (1 + #>=)/(1 + 300)', [count($perm['sorteios']), count($fora), in_array(round($perm['dif'], 9), $conj, true), $perm['p'] === (1 + count(array_filter($perm['sorteios'], static fn($x) => $x >= $perm['dif'] - 1e-12))) / 301], [300, 0, true, true]);
checa('permutação: mesma semente, mesmo resultado; sem os dois grupos, tudo null', [lp_rod_perm($pp, 1, 100, 3) == lp_rod_perm($pp, 1, 100, 3), lp_rod_perm([['r' => true, 'c' => [0 => [1, 1]]]], 1, 10, 1)], [true, ['dif' => null, 'p' => null, 'detectavel' => null]]);
$rg = static fn(float $d, float $p, float $d1, int $n): string => lp_rod_regra(['dif' => $d, 'p' => $p, 'detectavel' => 0.1], ['dif' => $d1, 'p' => 0.5], $n)['leitura'];
checa('regra: so_descricao (< 30 sequências), sinal, sem efeito, inconclusivo (dif < 0,3; F1 >= metade)', [$rg(0.5, 0.01, 0.0, 29), $rg(0.5, 0.01, 0.1, 30), $rg(0.5, 0.2, 0.0, 30), $rg(0.2, 0.01, 0.0, 30), $rg(0.5, 0.01, 0.25, 30), $rg(0.3, 0.049, 0.14, 100)],
    ['so_descricao', 'sinal_de_rodizio', 'sem_efeito_detectavel', 'inconclusivo', 'inconclusivo', 'sinal_de_rodizio']);

// planta ponta a ponta: 6 pares repetidos (3 lotes com empate isolado cada, metade 1) e 6 placebo (5 lotes juntos sem empate); na metade 2 cada par disputa 8 licitações num órgão:
// repetidos alternam (ABABABAB, z > 0), placebo em blocos (AAAABBBB, z < 0)
[$m1, $m2] = idsPorMetade(48, 96);
$rowsR = []; $fr = 9000; $c1 = 0; $c2 = 0; $linR = [];
foreach (range(0, 5) as $i) {   // repetidos: raízes 2i+1 e 2i+2
    $a = 2 * $i + 1; $b = 2 * $i + 2;
    for ($k = 0; $k < 3; $k++) { loteP($rowsR, $m1[$c1++], '2021-05-01', [[$a, 10000], [$b, 10000], [++$fr, 50000]]); }
    for ($k = 0; $k < 8; $k++) { $id = $m2[$c2++]; $w = $k % 2 === 0 ? $a : $b; $linR[] = [$id, 1, sprintf('%08d', $a), (int)($w === $a), 'U1', sprintf('2021-02-%02d', $k + 1)]; $linR[] = [$id, 1, sprintf('%08d', $b), (int)($w === $b), 'U1', sprintf('2021-02-%02d', $k + 1)]; }
}
foreach (range(0, 5) as $i) {   // placebo: raízes 21+2i e 22+2i
    $a = 21 + 2 * $i; $b = 22 + 2 * $i;
    for ($k = 0; $k < 5; $k++) { loteP($rowsR, $m1[$c1++], '2021-05-01', [[$a, 10000], [$b, 20000], [++$fr, 50000]]); }
    for ($k = 0; $k < 8; $k++) { $id = $m2[$c2++]; $w = $k < 4 ? $a : $b; $linR[] = [$id, 1, sprintf('%08d', $a), (int)($w === $a), 'U1', sprintf('2021-02-%02d', $k + 1)]; $linR[] = [$id, 1, sprintf('%08d', $b), (int)($w === $b), 'U1', sprintf('2021-02-%02d', $k + 1)]; }
}
$dR = lp_carregar($rowsR);
$exR = lp_rod_pares($dR);
checa('pares: 6 repetidos, 6 placebo, nenhum nos dois grupos', [$exR['n_repetidos'], $exR['n_placebo'], $exR['sobrepostos'], count($exR['tipo'])], [6, 6, 0, 12]);
$jR = lp_rod_medir($dR, $linR, 500);
$pR = $jR['testes']['primaria'];
checa('planta: primária com 6 e 6 pares, 6 e 6 sequências, dif perto de 4,58 (2,29 contra -2,29) e p pequeno', [$pR['n_pares_repetidos'], $pR['n_pares_placebo'], $pR['n_obs_repetidos'], $pR['n_obs_placebo'], round($pR['dif'], 2), $pR['p'] < 0.02, $pR['detectavel'] > 0], [6, 6, 6, 6, 4.58, true, true]);
checa('planta: F1 (ordem por crc32) perde a diferença e a contagem de sequências válidas e o histograma', [abs($jR['testes']['F1']['dif']) < $pR['dif'] / 2, $jR['contagens']['sequencias_validas_repetidos'], $jR['contagens']['sequencias_validas_placebo'], $jR['histograma_z']['repetidos']['>2'], $jR['histograma_z']['placebo']['-2..-1'], $jR['histograma_z']['placebo']['<=-2']], [true, 6, 6, 6, 0, 6]);
checa('planta: menos de 30 sequências -> so_descricao; contagens e chaves da saída', [$jR['regra_de_decisao']['leitura'], $jR['contagens']['licitacoes_metade2'], $jR['contagens']['pares_repetidos_com_licitacao_junta_metade2'], array_keys($jR['testes']), array_keys($pR)],
    ['so_descricao', 96, 6, ['primaria', 'F1', 'equilibrio', 'reparticao', 'cobertura'], ['n_pares_repetidos', 'n_pares_placebo', 'n_obs_repetidos', 'n_obs_placebo', 'media_repetidos', 'media_placebo', 'dif', 'p', 'detectavel']]);
checa('planta: equilibrio com n = 8 (todas as sequências com A e B); cobertura 2 participantes, todos itens vencidos; reparticao sem observações', [(float)$jR['testes']['equilibrio']['media_repetidos'], (float)$jR['testes']['cobertura']['media_placebo'], $jR['testes']['reparticao']['n_obs_repetidos']], [1.0, 1.0, 0]);
$jj = json_encode($jR);
mt_srand(1);
checa('planta: mesma saída em duas execuções; sem raiz, id de licitação nem órgão', [lp_rod_medir($dR, $linR, 500) == $jR, str_contains($jj, '00000001'), str_contains($jj, '"' . $m2[0] . '"'), str_contains($jj, 'U1')], [true, false, false, false]);

// ===== Rodízio com força (--rodizio-forca): lógica pura, sem banco =====
checa('força: mínimo de 5 disputadas (4 sai, 5 entra, 0 vitórias entra com taxa 0)', [lp_rf_taxas([1 => [4, 4], 2 => [5, 2], 3 => [10, 0]])], [[2 => 0.4, 3 => 0.0]]);
checa('razão min/max; as duas 0 dão 1; uma 0 e outra > 0 dá 0', [lp_rf_razao(0.2, 0.4), lp_rf_razao(0.4, 0.2), lp_rf_razao(0.0, 0.0), lp_rf_razao(0.0, 0.3)], [0.5, 0.5, 1.0, 0.0]);
checa('faixas da razão: <0,25 | 0,25-0,5 | 0,5-0,8 | >=0,8 (as bordas caem para cima)', array_map('lp_rf_faixa_razao', [0.24, 0.25, 0.49, 0.5, 0.79, 0.8, 1.0, lp_rf_razao(0.4, 0.5)]), [0, 1, 1, 2, 2, 3, 3, 3]);
checa('faixas da força média: <0,2 | 0,2-0,4 | >=0,4; e da sequência 3 | 4-5 | 6-9 | 10+', [array_map('lp_rf_faixa_media', [0.19, 0.2, 0.39, 0.4, 0.9]), array_map('lp_rf_faixa_seq', [3, 4, 5, 6, 9, 10, 40])], [[0, 1, 1, 2, 2], [0, 1, 1, 2, 2, 3, 3]]);
checa('faixas do par: razão 1 (as duas 0) com média 0 -> [3, 0]; 0,1 e 0,5 -> razão 0,2 e média 0,3 -> [0, 1]', [lp_rf_faixas_par(0.0, 0.0), lp_rf_faixas_par(0.1, 0.5)], [[3, 0], [0, 1]]);

// células do par: equilíbrio por tamanho da sequência (n >= 3), repartição por faixa de itens
$ev = static fn(array $marcas): array => array_map(static fn($m, $i) => $i * 4 + $m, $marcas, array_keys($marcas));
[$ceq, $crp] = lp_rf_celulas(['u' => [0 => $ev([1, 2, 1, 2]), 1 => $ev([1, 1, 1]), 2 => $ev([2, 1])], 'rep' => [0 => [3, 1], 2 => [1, 1]]], 3, 2);
checa('células: sequência de 4 com A e B -> 1/1 na faixa 1; de 3 só com A -> 0/1 na faixa 0; de 2 sai; repartição vai para (razão*3+média)*3+faixa', [$ceq, $crp], [[45 => [1, 1], 44 => [1, 0]], [33 => [3, 1], 35 => [1, 1]]]);

// estatística à mão: 2 estratos com os dois grupos, 1 só com repetido e 1 só com placebo (saem)
//   estrato 0: repetido 3/4 contra placebo 1/4 (dif 0,5; peso 4); estrato 1: repetido 3/6 contra placebo 2/2 (dif -0,5; peso 6)  =>  (4*0,5 - 6*0,5)/10 = -0,1
$ps = [['r' => true, 'c' => [0 => [4, 3], 1 => [3, 2]]], ['r' => true, 'c' => [1 => [3, 1], 2 => [2, 2]]], ['r' => false, 'c' => [0 => [4, 1], 1 => [2, 2]]], ['r' => false, 'c' => [3 => [1, 1]]]];
$tf = lp_rf_teste($ps, 4, 200, 7);
checa('estatística ponderada à mão: dif = -0,1; estrato sem um dos grupos sai (2 usados de 4); n e proporções brutas', [round($tf['dif'], 9), $tf['estratos_usados'], $tf['n_obs_repetidos'], $tf['n_obs_placebo'], $tf['n_pares_repetidos'], $tf['n_pares_placebo'], round($tf['prop_bruta_repetidos'], 6), round($tf['prop_bruta_placebo'], 6)],
    [-0.1, 2, 12, 7, '<5', '<5', round(8 / 12, 6), round(4 / 7, 6)]);
$rf = static fn(?float $d, ?float $p): string => lp_rf_regra(['dif' => $d, 'p' => $p, 'detectavel' => 0.1])['leitura'];
checa('regra: dif >= 0,10 e p < 0,05 -> além da força; p >= 0,05 ou dif < 0,05 -> explicado; resto inconclusivo; sem estrato -> sem_dados', [$rf(0.10, 0.04), $rf(0.2, 0.05), $rf(0.04, 0.01), $rf(0.07, 0.01), $rf(0.05, 0.01), $rf(0.5, 0.049), $rf(-0.2, 0.9), $rf(null, null)],
    ['divisao_alem_da_forca', 'explicado_pela_forca', 'explicado_pela_forca', 'inconclusivo', 'inconclusivo', 'divisao_alem_da_forca', 'explicado_pela_forca', 'sem_dados']);

// força na leitura do fluxo: cada licitação da metade 1 conta uma vez por raiz; vencer = vencedor 1 em algum item; unidade vazia sai; raiz sem proposta não entra; a metade 2 não conta
$h1 = []; for ($i = 40000; count($h1) < 3; $i++) { if (crc32((string)$i) % 2 === 1) { $h1[] = $i; } }
$h2f = $lic2(1, 40000);
$exF = ['tipo' => [lp_chave(1, 2) => 1], 'mapa' => ['00000001' => 1, '00000002' => 2], 'n_repetidos' => 1, 'n_placebo' => 0, 'sobrepostos' => 0, 'placebo_cortado' => false];
$lnF = [
    [$h1[0], 1, '00000001', 0, 'U', '2021-01-01'], [$h1[0], 2, '00000001', 1, 'U', '2021-01-01'], [$h1[0], 1, '00000002', 0, 'U', '2021-01-01'],   // A com dois itens (vence um): 1 disputada, 1 vencida; B: 1 e 0
    [$h1[1], 1, '00000001', 0, 'U', '2021-01-02'], [$h1[1], 1, '00000002', 1, 'U', '2021-01-02'], [$h1[1], 1, '99999999', 1, 'U', '2021-01-02'],      // A 2/1, B 2/1; raiz sem proposta ignorada
    [$h1[2], 1, '00000001', 1, ' ', '2021-01-03'], [$h1[2], 1, '00000002', 1, null, '2021-01-03'],                                                 // unidade vazia/nula: sai
    [$h2f[0], 1, '00000001', 1, 'U', '2021-01-04'], [$h2f[0], 1, '00000002', 0, 'U', '2021-01-04'],                                                // metade 2: não conta para a força
];
$SF = lp_rod_coletar($exF, $lnF, true);
checa('força no fluxo: A 2 disputadas/1 vencida, B 2/1, só raízes com proposta; sem o flag nada é acumulado', [$SF['forca'], lp_rod_coletar($exF, $lnF)['forca']], [[1 => [2, 1], 2 => [2, 1]], []]);

// ponta a ponta: 6 pares repetidos e 6 placebo, todos com a mesma força (2 vitórias em 5 licitações cada raiz: razão 1, média 0,4: um só estrato de força);
// um 7º repetido sem força (4 licitações só) sai inteiro. Na metade 2, cada par tem 4 licitações no órgão U1: repetidos dividem (ABAB); placebo: um só vence ($bal = false) ou divide igual ($bal = true).
$plantarF = static function (bool $bal) use ($lic2): array {
    [$m1, $m2] = idsPorMetade(120, 60);
    $rows = []; $lin = []; $fr = 9000; $c1 = 0; $c2 = 0;
    $grupo = static function (int $a, int $b, int $nl, bool $isolado, int $nforca, bool $dividem) use (&$rows, &$lin, &$fr, &$c1, &$c2, $m1, $m2): void {
        for ($k = 0; $k < $nl; $k++) { loteP($rows, $m1[$c1++], '2021-05-01', [[$a, 10000], [$b, $isolado ? 10000 : 20000], [++$fr, 50000]]); }
        for ($k = 0; $k < $nforca; $k++) {   // força: cada raiz vence 2 de 5 (a nas licitações 0 e 1, b nas 2 e 3); a primeira tem uma segunda linha de A sem vitória (conta uma vez só)
            $id = $m1[$c1++];
            $lin[] = [$id, 1, sprintf('%08d', $a), (int)($k < 2), 'U1', '2021-03-01']; $lin[] = [$id, 1, sprintf('%08d', $b), (int)($k === 2 || $k === 3), 'U1', '2021-03-01'];
            if ($k === 0) { $lin[] = [$id, 2, sprintf('%08d', $a), 0, 'U1', '2021-03-01']; }
        }
        for ($k = 0; $k < 4; $k++) {
            $id = $m2[$c2++]; $w = $dividem ? ($k % 2 === 0 ? $a : $b) : $a;
            $lin[] = [$id, 1, sprintf('%08d', $a), (int)($w === $a), 'U1', sprintf('2021-02-%02d', $k + 1)]; $lin[] = [$id, 1, sprintf('%08d', $b), (int)($w === $b), 'U1', sprintf('2021-02-%02d', $k + 1)];
        }
    };
    foreach (range(0, 5) as $i) { $grupo(2 * $i + 1, 2 * $i + 2, 3, true, 5, true); }     // repetidos: raízes 1..12
    $grupo(13, 14, 3, true, 4, true);                                                       // repetido sem força (4 licitações): sai
    foreach (range(0, 5) as $i) { $grupo(21 + 2 * $i, 22 + 2 * $i, 5, false, 5, $bal); }   // placebo: raízes 21..32
    return [lp_carregar($rows), $lin];
};
[$dF, $linF] = $plantarF(false);
$jF = lp_rf_medir($dF, $linF, 500);
$pF = $jF['testes']['primaria'];
checa('planta: 7 repetidos (6 com força), 6 placebo; 24 empresas com força; primária 6 x 6 pares e 6 x 6 obs, 1 estrato, dif = 1, p pequeno', [$jF['contagens']['pares_repetidos'], $jF['contagens']['pares_repetidos_com_forca'], $jF['contagens']['pares_placebo_com_forca'], $jF['contagens']['empresas_com_forca_medida'],
    $pF['n_pares_repetidos'], $pF['n_pares_placebo'], $pF['n_obs_repetidos'], $pF['n_obs_placebo'], $pF['estratos_usados'], round($pF['dif'], 6), $pF['p'] < 0.02, $pF['detectavel'] > 0], [7, 6, 6, 24, 6, 6, 6, 6, 1, 1.0, true, true]);
checa('planta: repetidos divididos 100% x placebo 0%; razão 1 -> faixa >= 0,8; regra = divisão além da força', [(float)$pF['prop_bruta_repetidos'], (float)$pF['prop_bruta_placebo'], (float)$jF['checagem_da_forca_por_faixa_da_razao']['razao>=0,8']['placebo']['prop_equilibrio'], $jF['checagem_da_forca_por_faixa_da_razao']['razao>=0,8']['repetidos']['n_obs'], $jF['checagem_da_forca_por_faixa_da_razao']['razao<0,25']['placebo']['n_obs'], $jF['regra_de_decisao']['leitura']],
    [1.0, 0.0, 0.0, 6, 0, 'divisao_alem_da_forca']);
checa('planta: repartição sem observações (um item por licitação) -> dif null; chaves do teste e dos testes', [$jF['testes']['reparticao']['n_obs_repetidos'], $jF['testes']['reparticao']['dif'], array_keys($jF['testes']), array_keys($pF)],
    [0, null, ['primaria', 'reparticao'], ['n_pares_repetidos', 'n_pares_placebo', 'n_obs_repetidos', 'n_obs_placebo', 'prop_bruta_repetidos', 'prop_bruta_placebo', 'estratos_usados', 'dif', 'p', 'detectavel']]);
[$dG, $linG] = $plantarF(true);
$jG = lp_rf_medir($dG, $linG, 500);
checa('planta com o mesmo equilíbrio nos dois grupos: dif = 0, p alto, regra = explicado pela força', [round($jG['testes']['primaria']['dif'], 6), $jG['testes']['primaria']['p'] > 0.5, $jG['regra_de_decisao']['leitura']], [0.0, true, 'explicado_pela_forca']);
$jj = json_encode($jF);
checa('planta: mesma saída em duas execuções; sem raiz, id de licitação nem órgão', [lp_rf_medir($dF, $linF, 500) == $jF, str_contains($jj, '00000001'), str_contains($jj, 'U1'), str_contains($jj, '"' . $linF[0][0] . '"')], [true, false, false, false]);

echo $falhas ? "\n$falhas FALHA(S)\n" : "\ntudo ok\n";
exit($falhas ? 1 : 0);
