<?php
/**
 * Retrato agregado do score, para o diário de versões (docs/fluxos/versoes.json, campo retrato).
 *
 *     php tools/retrato_score.php > docs/fluxos/retratos/regras-fp-N.json
 *
 * Roda no servidor depois da publicação e do recálculo dos caches. Só contagens: nenhum nome, CNPJ ou processo sai daqui.
 * Comparar dois retratos mostra o efeito de uma versão da lógica sobre a fila (quantos casos cada fator marca, por nível).
 */
$app = dirname(__DIR__) . '/app/';
require $app . 'bootstrap.php';
foreach (['Interno', 'Contratacoes', 'Empresas', 'Mapa', 'PainelAcesso', 'PncpPublicacao', 'Prazos', 'Sancionados', 'TomadasContas'] as $m) {
    if (is_file($app . $m . '.php')) { require_once $app . $m . '.php'; }
}

function retrato(array $itens, array $pesos): array
{
    $niveis = ['alto' => 0, 'medio' => 0, 'baixo' => 0];
    $fatores = array_fill_keys(array_keys($pesos), ['casos' => 0, 'alto' => 0, 'medio' => 0, 'baixo' => 0]);
    $pontos = [];
    foreach ($itens as $i) {
        $n = $i['nivel'];
        $niveis[$n] = ($niveis[$n] ?? 0) + 1;
        $pontos[] = (int)$i['pontos'];
        foreach (array_keys($i['fatores'] ?? []) as $f) {
            $fatores[$f] ??= ['casos' => 0, 'alto' => 0, 'medio' => 0, 'baixo' => 0];
            $fatores[$f]['casos']++;
            $fatores[$f][$n] = ($fatores[$f][$n] ?? 0) + 1;
        }
    }
    sort($pontos);
    $q = static fn (float $p) => $pontos ? $pontos[(int)floor($p * (count($pontos) - 1))] : null;
    ksort($fatores);
    return ['total' => count($itens), 'niveis' => $niveis, 'pontos' => ['mediana' => $q(.5), 'p90' => $q(.9), 'max' => $q(1)],
            'fatores' => $fatores];
}

preg_match('/regras-fp-\d+/',Empresas::versaoRiscos(), $m);
$e = Empresas::riscosEmCache();
$c = Empresas::riscosContratosEmCache();
echo json_encode([
    'versao' => $m[0] ?? null,
    'gerado_em' => date('c'),
    'empresas' => retrato($e['itens'], Empresas::PESOS),
    'contratos' => retrato($c['itens'], Empresas::PESOS_CONTRATO),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
