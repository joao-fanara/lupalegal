<?php
/**
 * Auditoria das ocorrências positivas de R2 do fator socio_punida (parecer do Codex, 11/12/2026).
 * Reusa rt_base, rt_socios_carregar e rt_socios_fatores; confere as contagens 5, 6 e 12 e lista, por ocorrência,
 * os atos estaduais de A na janela e as sanções (estaduais e federais) das empresas B ligadas até o corte.
 * Não exporta nome nem CPF de sócio. A saída é por empresa: guarde FORA do repositório (a regra é só agregados no git).
 *     php tools/extrair_ocorrencias_r2.php "$PWD" > ocorrencias-r2.json
 */
if (PHP_SAPI !== 'cli' || empty($argv[1])) { exit(2); }
$repo = rtrim($argv[1], '/');
require "$repo/app/bootstrap.php";
foreach (['Interno','Contratacoes','Empresas','Mapa','PainelAcesso','PncpPublicacao','Prazos','Sancionados','TomadasContas'] as $modulo) {
    $arquivo = "$repo/app/$modulo.php";
    if (is_file($arquivo)) { require_once $arquivo; }
}
require "$repo/tools/teste_retroativo.php";
$relatorio = [];
foreach (['2022-01-01'=>5, '2023-01-01'=>6, '2024-01-01'=>12] as $corte => $esperado) {
    $base = rt_base($corte, 24);
    [$socios, $sancoes, $aberturas] = rt_socios_carregar($corte);
    $fatores = rt_socios_fatores($socios, $sancoes, $aberturas, $base['universo'], $corte);
    $positivos = [];
    foreach ($fatores as $a => $lista) {
        if (!in_array('socio_punida', $lista, true) || empty($base['rotulos']['R2'][$a])) { continue; }
        $positivos[$a] = [];
    }
    $porPessoa = [];
    foreach ($socios as $s) {
        if (!$s['nome'] || !$s['cpf'] || !$s['entrada'] || $s['entrada'] > $corte) { continue; }
        $porPessoa[$s['nome'].'|'.$s['cpf']][$s['raiz']] = true;
    }
    foreach ($porPessoa as $raizes) {
        foreach (array_intersect_key($raizes, $positivos) as $a => $_) {
            foreach (array_intersect_key($raizes, $sancoes) as $b => $_b) {
                if ($a !== $b) { $positivos[$a][$b] = true; }
            }
        }
    }
    $estadual = 'SELECT id,processo,orgao,enquadramento,motivo,COALESCE(efetivacao,inicio) AS data_ato FROM siga_sancao WHERE LEFT(cnpj,8)=? AND COALESCE(efetivacao,inicio)';
    $casos = [];
    foreach ($positivos as $a => $ligadas) {
        $atosA = Banco::todos($estadual.' > ? AND COALESCE(efetivacao,inicio) <= ?', [$a,$corte,$base['fim']]);
        $empresasB = [];
        foreach ($ligadas as $b => $_) {
            $empresasB[] = ['raiz_b'=>(string)$b, 'siga'=>Banco::todos($estadual.' <= ?', [$b,$corte]),
                'ceis_cnep'=>Banco::todos("SELECT cadastro,codigo,processo,orgao,categoria,inicio FROM sancao_federal WHERE tipo_pessoa='J' AND LEFT(cnpj,8)=? AND inicio<=?", [$b,$corte])];
        }
        $casos[] = ['raiz_a'=>(string)$a,'atos_a'=>$atosA,'empresas_b'=>$empresasB];
    }
    $relatorio[$corte] = ['esperado'=>$esperado,'encontrado'=>count($casos),'casos'=>$casos];
}
echo json_encode($relatorio, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
