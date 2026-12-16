<?php
/**
 * Executor do método de leitura de casos (RF-MET-5 e RF-MET-6; docs/indicios/metodo.md, seção 6).
 *
 *     php tools/leitura_casos.php --diario [--bloco N/M]   recalcula os casos e grava o histórico (cron diário, depois dos aquecimentos)
 *     php tools/leitura_casos.php --reconstruir [--refazer]  preenche o histórico pela data dos fatos, só onde não há linha (uma vez); --refazer apaga antes as linhas reconstruídas
 *     php tools/leitura_casos.php --semanal [AAAA-Www]     relatório semanal em app/dados/relatorios (sem argumento: a semana anterior)
 *     php tools/leitura_casos.php --mensal [AAAA-MM]       relatório mensal (sem argumento: o mês anterior)
 *
 * Falha não apaga o relatório anterior: fica registrada em falhas.json e o próximo relatório a mostra.
 */
declare(strict_types=1);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname(__DIR__) . '/app/bootstrap.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/TomadasContas.php';

$modo = $argv[1] ?? '';
$arg = $argv[2] ?? null;
$hoje = date('Y-m-d');
$dir = Leitura::pastaRelatorios();
$inicio = microtime(true);
try {
    switch ($modo) {
        case '--diario':
            $bloco = null;
            if ($arg === '--bloco' && preg_match('~^(\d+)/(\d+)$~', $argv[3] ?? '', $m) && (int)$m[1] >= 1 && (int)$m[1] <= (int)$m[2]) { $bloco = [(int)$m[1], (int)$m[2]]; }
            $r = Leitura::diario($hoje, $bloco);
            echo 'diário: ', $r['casos'], ' casos, ', $r['achados'], ' achados, ', $r['padroes'], ' padrões', PHP_EOL;
            break;
        case '--reconstruir':
            $r = Leitura::reconstruir($hoje, in_array('--refazer', $argv, true));
            echo 'reconstruído: ', $r['casos'], ' casos, ', $r['achados'], ' achados', PHP_EOL;
            break;
        case '--semanal':
            $p = $arg ?? Leitura::semanaAnterior($hoje);
            echo 'gravado ', Leitura::gravarRelatorio($dir, 'semanal-' . $p, Leitura::relatorioSemanal($p, $hoje)), PHP_EOL;
            break;
        case '--mensal':
            $p = $arg ?? Leitura::mesAnterior($hoje);
            echo 'gravado ', Leitura::gravarRelatorio($dir, 'mensal-' . $p, Leitura::relatorioMensal($p, $hoje, $dir)), PHP_EOL;
            break;
        default:
            fwrite(STDERR, "uso: php tools/leitura_casos.php --diario [--bloco N/M] | --reconstruir [--refazer] | --semanal [AAAA-Www] | --mensal [AAAA-MM]\n");
            exit(2);
    }
} catch (Throwable $e) {
    Leitura::registrarFalha($dir, trim($modo . ' ' . (string)$arg), $e->getMessage(), date('Y-m-d H:i:s'));
    fwrite(STDERR, 'falha: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
echo round(microtime(true) - $inicio, 1), ' s; pico ', round(memory_get_peak_usage(true) / 1048576), ' MB', PHP_EOL;
