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
require RAIZ . '/app/TomadasContas.php';
require RAIZ . '/app/PncpPublicacao.php';   // Prazos usa a classe; sem ela a seção do PNCP era gravada zerada, sem aviso
require RAIZ . '/app/Prazos.php';
// Prazos antes dos riscos: o cálculo usa ~280 MB, e os riscos por contrato ficam ~130 MB na memória até o fim do processo
// (memo de Empresas). Na ordem inversa o processo passou dos 512 MB em 21/12/2026 e o cron parou aqui.
foreach (array_filter(['', 'sistema'], static fn ($p) => isset(Prazos::opcoesPastas()[$p])) as $p) { Prazos::dados($p, true); }   // prazos do dia (a chave leva a data; não podem vir do cache velho)
echo 'prazos aquecidos', PHP_EOL;
echo 'risco: ', count(Empresas::riscosEmCache(true)['itens']), ' empresas com fator', PHP_EOL;
echo 'risco por contrato: ', count(Empresas::riscosContratosEmCache(true)['itens']), ' contratos com fator; pico ', round(memory_get_peak_usage(true) / 1048576), ' MB', PHP_EOL;
require RAIZ . '/app/Mapa.php';
Mapa::dados(true);   // camadas do mapa do painel por link (26/11/2026)
echo 'mapa do painel ok', PHP_EOL;
echo 'tomadas por raiz: ', count(TomadasContas::porRaiz(true)), ' raízes citadas; pastas: ', count(Empresas::linhasPastas(false, true)), PHP_EOL;
echo 'ofícios ok; ', round(microtime(true) - $inicio, 1), ' s', PHP_EOL;
