<?php
/** PrecoMedicamento contra um MySQL descartável (só a migração 059): doContrato, daEmpresa (filtro, ordem, limite, resumo) e tabela ausente. */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/PrecoMedicamento.php';
$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_preco_med_teste');
try {
    $pdo = Banco::pdo();
    $pdo->exec(file_get_contents(RAIZ . '/backend/db/059-preco-medicamento.sql'));
    $ins = $pdo->prepare('INSERT INTO preco_medicamento (contratacao,codigo_siga,raiz,unidade,ano,id_item,medicamento,chave,qtde,vl_unit,bps_n,bps_mediana,bps_p25,bps_p75,estado_n,estado_min,estado_min_unidade,estado_min_contratacao,carregado_em)'
        . " VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'2026-12-09 10:00:00')");
    $nova = static function (string $contratacao, ?int $cod, ?string $raiz, float $preco, float $qtde, ?float $med, ?float $estado, string $nome = 'FLUOXETINA 20 MG, comprimido') use ($ins): void {
        $ins->execute([$contratacao, $cod, $raiz, 'FUNDACAO SAUDE', 2023, 100, $nome, 'FLUOXETINA | 20 MG | COMPRIMIDO', $qtde, $preco,
            $med !== null ? 8 : 3, $med, $med !== null ? $med * 0.8 : null, $med !== null ? $med * 1.3 : null, $estado !== null ? 2 : 0, $estado, $estado !== null ? 'SES' : null, $estado !== null ? '2023000999' : null]);
    };
    // Empresa 11222333: 1) 3x a mediana (excesso (3-1)*1000=2000); 2) 1,5x exato da mediana (entra, excesso 500); 3) 1,49x (fora);
    // 4) só o Estado: 2x o menor de outro órgão (excesso (2-1)*100=100); 5) sem referência nenhuma acima; 6) bps 2x e estado 4x: o excesso usa a MAIOR referência.
    $nova('2023000001', 7001, '11222333', 3.0, 1000, 1.0, null);
    $nova('2023000002', 7001, '11222333', 3.0, 1000, 2.0, null, 'ESPIRONOLACTONA 25 MG, comprimido');
    $nova('2023000003', 7002, '11222333', 2.98, 1000, 2.0, null);
    $nova('2023000004', 7002, '11222333', 2.0, 100, null, 1.0);
    $nova('2023000005', 7002, '11222333', 1.0, 500, 1.0, 1.0);
    $nova('2023000006', 7003, '11222333', 4.0, 10, 2.0, 1.0);
    // Outra empresa, que não pode aparecer na primeira.
    $nova('2023000007', 7004, '99888777', 50.0, 1000, 1.0, null);
    $nova('2023000008', null, null, 50.0, 1000, 1.0, null);

    $c = PrecoMedicamento::doContrato(7001);
    checa('doContrato: só as linhas do código, ordenadas por medicamento', array_column($c, 'contratacao'), ['2023000002', '2023000001']);
    checa('doContrato: razão com a mediana e sem estado', [round($c[1]['razao_bps'], 2), $c[1]['razao_estado']], [3.0, null]);
    checa('doContrato: razão com o menor preço do Estado', round(PrecoMedicamento::doContrato(7002)[1]['razao_estado'], 2), 2.0);
    $semBps = PrecoMedicamento::doContrato(7002);
    checa('doContrato: sem mediana (menos de 5 compras) a razão é nula e o bps_n fica', [$semBps[1]['razao_bps'], (int) $semBps[1]['bps_n']], [null, 3]);
    checa('doContrato: código desconhecido devolve []', PrecoMedicamento::doContrato(1), []);

    $e = PrecoMedicamento::daEmpresa('11222333');
    checa('daEmpresa: resumo conta todas as compras com comparação e as que destoam', $e['resumo'], ['comparadas' => 6, 'destoam' => 4]);
    checa('daEmpresa: 1,5x entra; 1,49x e "igual à referência" ficam fora; ordem pelo excesso estimado ((pago - referência) x quantidade)',
        array_column($e['linhas'], 'contratacao'), ['2023000001', '2023000002', '2023000004', '2023000006']);
    checa('daEmpresa: excesso de cada uma (com as duas referências, a MAIOR: 6 usa a mediana 2,00 e não o menor do Estado 1,00)',
        array_map(static fn ($l) => round($l['excesso'], 2), $e['linhas']), [2000.0, 1000.0, 100.0, 20.0]);
    checa('daEmpresa: outra empresa não aparece', in_array('2023000007', array_column($e['linhas'], 'contratacao'), true), false);
    $rigido = PrecoMedicamento::daEmpresa('11222333', 3.0);
    checa('daEmpresa: razão mínima parametrizável (3,0: só as de 3x ou mais)', array_column(PrecoMedicamento::daEmpresa('11222333', 3.0)['linhas'], 'contratacao'), ['2023000001', '2023000006']);
    checa('daEmpresa: raiz mal formada e sem compras', [PrecoMedicamento::daEmpresa('abc'), PrecoMedicamento::daEmpresa('12345678')], [[], ['resumo' => ['comparadas' => 0, 'destoam' => 0], 'linhas' => []]]);
    // Limite de 20, ordenado: 25 compras de 2x com quantidades diferentes.
    for ($i = 1; $i <= 25; $i++) { $nova(sprintf('2024%06d', $i), 8000 + $i, '55555555', 2.0, (float) $i, 1.0, null); }
    $m = PrecoMedicamento::daEmpresa('55555555');
    checa('daEmpresa: no máximo 20 linhas, o resumo conta as 25, e a primeira é a de maior excesso', [count($m['linhas']), $m['resumo'], (float) $m['linhas'][0]['qtde']], [20, ['comparadas' => 25, 'destoam' => 25], 25.0]);
    // Tabela ausente: contexto não derruba a ficha.
    $pdo->exec('DROP TABLE preco_medicamento');
    checa('tabela ausente: doContrato e daEmpresa devolvem [] sem erro', [PrecoMedicamento::doContrato(7001), PrecoMedicamento::daEmpresa('11222333')], [[], []]);
} finally {
    $adm->exec('DROP DATABASE IF EXISTS ' . $cfg['nome']);
}
echo $falhas === 0 ? "preço de medicamento: tudo certo\n" : "preço de medicamento: $falhas falha(s)\n";
exit($falhas === 0 ? 0 : 1);
