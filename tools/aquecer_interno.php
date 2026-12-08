<?php
/**
 * Recalcula o cache da área interna depois da carga do dia (cron): contagens do 100 Dias e do Regimento, as
 * matérias de cada item e as medidas dos Ofícios. Sem isto, o primeiro visitante depois da carga esperaria 30 a 70 s.
 *
 *     php tools/aquecer_interno.php
 */
declare(strict_types=1);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname(__DIR__) . '/app/bootstrap.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Pessoal.php';   // Oficios usa Pessoal (o aquecimento morria aqui sem aviso)
require RAIZ . '/app/Oficios.php';
$inicio = microtime(true);
$cfg = Interno::config();
foreach (['cem-dias' => 'cem_dias', 'regimento' => 'regimento'] as $painel => $chave) {
    $itens = Interno::contarEmCache($painel, $cfg[$chave], true);
    foreach ($itens as $item) {
        unset($item['n']);
        Interno::materiasEmCache($painel, $item, true);
    }
    echo $painel, ': ', count($itens), ' itens', PHP_EOL;
}
Oficios::medidasEmCache(Oficios::DESDE, 21600, true);
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
echo 'risco: ', count(Empresas::riscosEmCache(true)['itens']), ' empresas com fator', PHP_EOL;
echo 'risco por contrato: ', count(Empresas::riscosContratosEmCache(true)['itens']), ' contratos com fator; pico ', round(memory_get_peak_usage(true) / 1048576), ' MB', PHP_EOL;
require RAIZ . '/app/Mapa.php';
Mapa::dados(true);   // camadas do mapa do painel por link (26/11/2026)
echo 'mapa do painel ok', PHP_EOL;
echo 'ofícios ok; ', round(microtime(true) - $inicio, 1), ' s', PHP_EOL;
