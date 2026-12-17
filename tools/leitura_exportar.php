<?php
/**
 * Exporta os casos no formato que a IA redatora e contraditora lê (RF-MET-7; tools/leitura_ia.py).
 *
 *     php tools/leitura_exportar.php RAIZ [RAIZ...]
 *
 * Imprime um JSON: lista de {raiz, nome, grau, padrao_desde, padrao_ate, versao, achados, refs, assinatura}. Os achados levam id (A1...), família, grau,
 * título, fato, raridade ("N de M fornecedores (X%)"), explicação legítima, documento e onde; sem nome de pessoa física. Não grava nada.
 */
declare(strict_types=1);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname(__DIR__) . '/app/bootstrap.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/TomadasContas.php';

$raizes = array_values(array_filter(array_slice($argv, 1), static fn ($r) => preg_match('/^\d{8}$/', $r) === 1));
if (!$raizes) { fwrite(STDERR, "uso: php tools/leitura_exportar.php RAIZ [RAIZ...]\n"); exit(2); }
try {
    echo json_encode(array_map([Leitura::class, 'exportarIA'], $raizes), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'falha: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
