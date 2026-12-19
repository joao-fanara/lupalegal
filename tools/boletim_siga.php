<?php
/**
 * Gera o boletim diário dos contratos SIGA novos (RF-CGE-5) e grava em siga_boletim. Roda no cron depois da carga do SIGA.
 *
 *     php tools/boletim_siga.php [--dia=AAAA-MM-DD]
 *
 * Sem --dia, usa o dia da última carga registrada (siga_contrato_visto). Erro: sai com código 1 e o boletim anterior fica intacto
 * (Boletim::gerar só grava depois de calcular tudo). Dia sem carga não grava nada; dia com carga e sem contratos novos grava "nenhum"; dia em que o zip do SIGA não avançou grava "sem extração nova".
 */
declare(strict_types=1);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname(__DIR__) . '/app/bootstrap.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/Boletim.php';

$dia = null;
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--dia=(\d{4}-\d{2}-\d{2})$/D', $a, $m) === 1 && checkdate((int) substr($m[1], 5, 2), (int) substr($m[1], 8, 2), (int) substr($m[1], 0, 4))) { $dia = $m[1]; continue; }
    fwrite(STDERR, "uso: php tools/boletim_siga.php [--dia=AAAA-MM-DD]\n");
    exit(2);
}
try {
    $dia ??= Boletim::diaPadrao();
    if ($dia === null) { echo "Boletim SIGA: nenhuma carga registrada ainda; nada a gravar.\n"; exit(0); }
    $d = Boletim::gerar($dia);
    if (!empty($d['sem_extracao_nova'])) {
        echo 'Boletim SIGA ' . $dia . ': o SIGA não publicou extração nova (última extração ' . ($d['extracao'] ? date('d/m/Y', (int) strtotime((string) $d['extracao'])) : 'sem registro') . "); nada de novo para avaliar.\n";
        exit(0);
    }
    echo 'Boletim SIGA ' . $dia . ': ' . $d['novos'] . ' contrato(s) novo(s), ' . $d['tardios']['total'] . ' de entrada tardia, ' . count($d['reaparicoes']) . ' reaparição(ões), ' . Boletim::contarSinais($d) . " sinal(is).\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Boletim SIGA falhou, o anterior foi mantido: ' . $e->getMessage() . "\n");
    exit(1);
}
