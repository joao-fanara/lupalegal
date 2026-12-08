<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Fluxos.php';
$l = ['unidade'=>'Unidade A','cnpj'=>'00123456000100','nome'=>'Sociedade de teste','natureza'=>'2062','n'=>1];
$pares = Fluxos::comparar([
    $l + ['ano'=>2025,'valor'=>100],
    $l + ['ano'=>2026,'valor'=>50],
    array_merge($l,['cnpj'=>'00222222000100','natureza'=>null,'ano'=>2025,'valor'=>900]),
    array_merge($l,['unidade'=>'Unidade B','ano'=>2026,'valor'=>30])
],2026);
if (count($pares)!==2 || $pares[0]['ganho']!=90 || $pares[0]['base_anterior']!=1000
    || $pares[1]['ganho']!==null || $pares[0]['atual']!=50
    || Fluxos::periodos(2028,new DateTimeImmutable('2028-02-29'))!==['2027-01-01','2027-02-28','2028-01-01','2028-02-29']) {
    throw new RuntimeException('Falha na comparação de fluxos');
}
echo "Fluxos: base completa, queda em reais com ganho de participação, unidade sem base e ano bissexto conferidos.\n";
