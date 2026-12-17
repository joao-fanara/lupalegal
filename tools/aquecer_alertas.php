<?php
/**
 * Aquece, num processo PHP por lista (o limite é de 120 s de CPU por processo), os caches das listas pesadas do painel
 * "Alertas de contratação" e a base do método de leitura de casos. Roda no cron depois de aquecer_interno.php e antes de leitura_casos.php.
 *
 *     php tools/aquecer_alertas.php inexigibilidade|fora-do-ramo|preco-unidade|leitura|orgaos|eventos|eventos-candidatos
 */
declare(strict_types=1);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname(__DIR__) . '/app/bootstrap.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/TomadasContas.php';
$lista = $argv[1] ?? '';
$inicio = microtime(true);
switch ($lista) {
    case 'inexigibilidade': $n = count(Empresas::inexigibilidadesEmSerie(true)); break;
    case 'fora-do-ramo': $n = count(Empresas::foraDoRamoLista(true)) . ' (com fundação e associação: ' . count(Empresas::foraDoRamoLista(true, true)) . ')'; break;   // a segunda lista é a da leitura por empresa
    case 'preco-unidade': Empresas::precosUnidadeLista(true, true); $p = Empresas::precosUnidadeLista(true); $n = count($p['saltos']) . ' saltos, ' . count($p['iguais']) . ' preços iguais, ' . count($p['acima_mediana'] ?? []) . ' acima da mediana'; break;
    case 'leitura':
        $b = Leitura::base(true);
        $n = count($b['achados']) . ' raízes com achado, universo de ' . $b['universo'] . '; taxas: ' . json_encode($b['taxas'], JSON_UNESCAPED_UNICODE);
        break;
    case 'orgaos':   // leitura por órgão (RF-ORG): a fonte (uma leitura do siga_contrato) e a base de hoje; é o que mais gasta CPU, por isso um processo só para ele
        Leitura::orgaoFonte(true);
        $b = Leitura::orgaoBase(true);
        $n = $b['universo'] . ' unidades no universo; cortes: ' . json_encode($b['cortes']) . '; pistas por sinal: ' . json_encode($b['taxas']);
        break;
    case 'eventos':   // leitura por evento (RF-EVT): a fonte (uma leitura do siga_contrato) e a base de hoje
        Eventos::fonte(true);
        $b = Eventos::base(true);
        $n = count($b['eventos']) . ' evento(s), ' . $b['n_edicoes'] . ' edição(ões)' . ($b['calculado'] ? '' : ' (menos de ' . $b['minimo'] . ': tudo anotação)');
        break;
    case 'eventos-candidatos':   // candidatos a evento do relatório semanal: duas leituras do siga_contrato, por isso um processo só para eles
        $n = count(Eventos::candidatos(date('Y-m-d'), true)) . ' candidato(s)';
        break;
    default: fwrite(STDERR, "uso: php tools/aquecer_alertas.php inexigibilidade|fora-do-ramo|preco-unidade|leitura|orgaos|eventos|eventos-candidatos\n"); exit(2);
}
echo $lista, ': ', $n, '; ', round(microtime(true) - $inicio, 1), ' s; pico ', round(memory_get_peak_usage(true) / 1048576), ' MB', PHP_EOL;
