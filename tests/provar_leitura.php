<?php
/**
 * Prova o método de leitura de casos (app/Leitura.php, RF-MET-1 a RF-MET-6) sem banco, com fatos sintéticos que reproduzem a Empresa A.
 *     php tests/provar_leitura.php
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Empresas.php';

$falhas = 0;
$checa = static function (string $nome, bool $ok) use (&$falhas): void { if (!$ok) { $falhas++; } echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; };

// 1. Toda chave de PESOS (empresa) e todo alerta tem família; todo achado tem roteiro de três partes.
$semFamilia = array_diff(array_keys(Empresas::PESOS), array_keys(Leitura::FAMILIAS));
$checa('família: toda chave de Empresas::PESOS tem família (' . implode(',', $semFamilia) . ')', $semFamilia === []);
$alertas = ['serie_inexigibilidade', 'fora_do_ramo', 'preco_salto', 'preco_igual', 'preco_acima_mediana', 'porte_contratado', 'divergencia_siga_pncp', 'divergencia_diario_siga', 'socio_perto_contrato', 'emergencia_repetida'];
$checa('família: os dez alertas de contexto têm família, título e roteiro próprio', array_filter($alertas, static fn ($a) => !isset(Leitura::FAMILIAS[$a], Leitura::TITULOS_ALERTAS[$a], Leitura::ROTEIRO_ALERTAS[$a])) === []);
$checa('família: só as sete famílias conhecidas', array_diff(array_unique(Leitura::FAMILIAS), Leitura::NOMES_FAMILIA) === []);
$roteiroOk = true;
foreach (array_keys(Leitura::FAMILIAS) as $id) { $r = Leitura::roteiro($id); $roteiroOk = $roteiroOk && count($r) === 3 && !in_array('', $r, true); }
$checa('roteiro: todo achado tem explicação legítima, o que resolve e onde', $roteiroOk);

// 2. Empresa A sintética: fora do ramo desde 2025-12-09 (cadastro), série desde 2026-02-24 (modalidade), salto desde 2026-02-27 (preço).
$empresa_a = ['riscos' => [], 'universo' => [],
    'fora' => [['raiz' => '11111111', 'nome' => 'Empresa A', 'categoria' => 'curso/capacitação', 'valor' => 32684560.13, 'contratos' => 2, 'principal' => '8230001', 'secundario' => '8599604', 'modalidades' => ['Inexigibilidade' => 2], 'de' => '2025-12-09']],
    'serie' => [['raiz' => '11111111', 'nome' => 'Empresa A', 'serie' => ['unidades' => 2, 'contratos' => 2, 'valor' => 38799560.13, 'de' => '2025-12-09', 'ate' => '2026-02-24'], 'reforcos' => ['objeto de curso ou vaga'], 'apuracoes' => 0]],
    'preco' => ['saltos' => [['raiz' => '11111111', 'nome' => 'Empresa A', 'ato_id' => 'siga-1', 'data' => '2026-02-27', 'orgao' => 'SEGOV', 'fase' => 'item', 'quantidade' => 2158, 'unidade' => 'vaga', 'id_item' => 73478,
        'valor' => 19994560.0, 'preco' => 9265.32, 'anterior' => 2115.0, 'anterior_data' => '2025-12-09', 'vezes' => 4.38, 'excesso' => 15430000.0, 'fonte' => 'siga', 'processo' => '2026001271']], 'iguais' => [], 'acima_mediana' => []]];
$base = Leitura::montar($empresa_a);
$taxas = ['fora_do_ramo' => 40, 'serie_inexigibilidade' => 15, 'preco_salto' => 16];
$ach = Leitura::completar($base['11111111'], $taxas, 8327);
$checa('Empresa A: três achados, um por família (cadastro, modalidade, preço)', (static function () use ($ach) { $m = array_column($ach, 'familia', 'id'); ksort($m); return $m; })() === ['fora_do_ramo' => 'cadastro', 'preco_salto' => 'preço', 'serie_inexigibilidade' => 'modalidade']);
$checa('Empresa A: todos pistas (raridade abaixo de 10%)', array_unique(array_column($ach, 'grau')) === ['pista']);
$caso = Leitura::avaliar($ach, [], '2026-12-15');
$checa('Empresa A: caso padrão, padrao_desde 2026-02-27', [$caso['grau'], $caso['padrao_desde']] === ['padrao', '2026-02-27']);
$checa('Empresa A: documentos a pedir sem repetição, um por pista', count($caso['documentos']) === 3 && count(array_unique($caso['documentos'])) === 3);

// 3. Outros casos.
$pista = static fn (string $id, string $fam, ?string $desde, float $pct = 1.0): array => ['id' => $id, 'familia' => $fam, 'desde' => $desde, 'grau' => Leitura::grau($id, $pct), 'roteiro' => ['e', "doc $id", 'o']];
$tres = [$pista('preco_salto', 'preço', '2026-01-01'), $pista('preco_igual', 'preço', '2026-01-02'), $pista('preco_acima_mediana', 'preço', '2026-01-03')];
$checa('três pistas da mesma família não são padrão', Leitura::avaliar($tres, [], '2026-12-15')['grau'] === 'pista');
$longe = [$pista('fora_do_ramo', 'cadastro', '2023-01-01'), $pista('serie_inexigibilidade', 'modalidade', '2024-06-01'), $pista('preco_salto', 'preço', '2025-07-01')];
$checa('três famílias espalhadas em mais de 24 meses não são padrão', Leitura::avaliar($longe, [], '2026-12-15')['padrao_desde'] === null);
$perto = [$pista('fora_do_ramo', 'cadastro', '2024-07-01'), $pista('serie_inexigibilidade', 'modalidade', '2025-06-01'), $pista('preco_salto', 'preço', '2026-06-30')];
$checa('três famílias dentro de 24 meses (a primeira a 23 meses e 29 dias da terceira) são padrão na data da terceira', Leitura::avaliar($perto, [], '2026-12-15')['padrao_desde'] === '2026-06-30');
$comAnot = [$pista('fora_do_ramo', 'cadastro', '2026-01-01'), $pista('serie_inexigibilidade', 'modalidade', '2026-01-02'), $pista('socio_perto_contrato', 'tempo', '2026-01-03', 0.5)];
$checa('anotação não conta: socio_perto_contrato é anotação por mais raro que seja', [$comAnot[2]['grau'], Leitura::avaliar($comAnot, [], '2026-12-15')['grau']] === ['anotacao', 'pista']);
$checa('fator de peso 0 (contexto) é sempre anotação', Leitura::grau('valor_alto', 0.1) === 'anotacao' && Leitura::grau('sancao_vigente', 0.1) === 'pista');
$semData = [$pista('fora_do_ramo', 'cadastro', '2026-01-01'), $pista('serie_inexigibilidade', 'modalidade', '2026-01-02'), $pista('escalada', 'tempo', null)];
$checa('achado sem desde usa a primeira vez do histórico; sem histórico, hoje', [Leitura::avaliar($semData, ['escalada' => '2026-03-05'], '2026-12-15')['padrao_desde'], Leitura::avaliar($semData, [], '2026-12-15')['padrao_desde']] === ['2026-03-05', '2026-12-15']);

// 3b. Janela pela última evidência (calibragem de 15/12/2026): `ate` sustenta o achado por mais 24 meses.
$comAte = static fn (array $a, ?string $ate): array => $a + ['ate' => $ate];
$empresa_c = [$comAte($pista('fora_do_ramo', 'cadastro', '2021-11-10'), '2024-06-30'), $comAte($pista('preco_salto', 'preço', '2021-11-20'), '2024-06-15'), $comAte($pista('sancao_vigente', 'rede', null), null)];
$cv = Leitura::avaliar($empresa_c, ['sancao_vigente' => '2025-01-15'], '2026-03-01');
$checa('Empresa C sintética: cadastro e preço desde 2021-11 com evidência até 2024-06, rede sem data (primeira observação 2025-01-15) vira padrão em 2025-01-15, e a data é sinalada como sem data na fonte',
    [$cv['grau'], $cv['padrao_desde'], $cv['padrao_sem_data']] === ['padrao', '2025-01-15', true]);
$checa('sem a última evidência (só desde) a mesma Empresa C não vira padrão: a janela de 24 meses já passou', Leitura::avaliar([$pista('fora_do_ramo', 'cadastro', '2021-11-10'), $pista('preco_salto', 'preço', '2021-11-20'), $pista('sancao_vigente', 'rede', null)], ['sancao_vigente' => '2025-01-15'], '2026-03-01')['padrao_desde'] === null);
$nuncaCruzam = [$comAte($pista('fora_do_ramo', 'cadastro', '2020-01-01'), '2020-06-01'), $comAte($pista('serie_inexigibilidade', 'modalidade', '2022-09-01'), '2022-10-01'), $comAte($pista('preco_salto', 'preço', '2025-01-01'), '2025-02-01')];
$checa('três famílias cujas evidências nunca se cruzam em 24 meses não são padrão', Leitura::avaliar($nuncaCruzam, [], '2026-12-15')['padrao_desde'] === null);
$checa('padrão com datas na fonte não é sinalado como sem data', Leitura::avaliar($ach, [], '2026-12-15')['padrao_sem_data'] === false);
$checa('o achado da série e o do salto trazem `ate` (último contrato) na montagem', (static function () use ($base) { $m = array_column($base['11111111'], 'ate', 'id'); return [$m['serie_inexigibilidade'], $m['preco_salto']]; })() === ['2026-02-24', '2026-02-27']);

// 3c. Padrão vigente x encerrado (16/12/2026: dos 68 padrões, 38 valem hoje e 30 convergiram no passado). `padrao_ate` é null quando vale hoje; senão a última data com 3 ou mais famílias.
$s3med = [$comAte($pista('fora_do_ramo', 'cadastro', '2014-01-01'), '2014-03-01'), $comAte($pista('serie_inexigibilidade', 'modalidade', '2014-02-01'), '2014-04-01'), $comAte($pista('preco_salto', 'preço', '2014-03-01'), '2014-05-01')];
$e = Leitura::avaliar($s3med, [], '2026-12-15');
$checa('encerrado: padrão de 2014 sem nada na janela fica grau padrão com padrao_desde 2014-03-01 e padrao_ate 2016-03-01 (o menor fim de pista, 24 meses depois da evidência)', [$e['grau'], $e['padrao_desde'], $e['padrao_ate'], $e['familias_hoje']] === ['padrao', '2014-03-01', '2016-03-01', 0]);
$ev = Leitura::avaliar($ach, [], '2026-12-15');
$checa('vigente: Empresa A com 3 famílias valendo hoje tem padrao_ate null e 3 famílias hoje', [$ev['grau'], $ev['padrao_ate'], $ev['familias_hoje']] === ['padrao', null, 3]);
$voltou = array_merge($s3med, [$comAte($pista('preco_igual', 'preço', '2026-05-01'), '2026-05-01'), $comAte($pista('fora_do_ramo', 'cadastro', '2026-05-10'), '2026-05-10'), $comAte($pista('serie_inexigibilidade', 'modalidade', '2026-06-01'), '2026-06-01')]);
$vo = Leitura::avaliar($voltou, [], '2026-12-15');
$checa('vigente: convergiu em 2014, se encerrou e voltou a convergir em 2026 é vigente (padrao_ate null) e mantém padrao_desde 2014-03-01', [$vo['padrao_desde'], $vo['padrao_ate']] === ['2014-03-01', null]);
$umaViva = [$comAte($pista('fora_do_ramo', 'cadastro', '2020-01-01'), '2020-01-01'), $comAte($pista('serie_inexigibilidade', 'modalidade', '2020-02-01'), '2020-02-01'), $comAte($pista('preco_salto', 'preço', '2020-03-01'), '2025-01-01')];
$checa('encerrado: com uma pista ainda viva (preço até 2025) o padrão se encerrou quando a segunda família venceu, 2022-01-01', Leitura::avaliar($umaViva, [], '2026-12-15')['padrao_ate'] === '2022-01-01');
$checa('encerrado: no último dia (2016-03-01) ainda vale; no dia seguinte já não', [Leitura::padraoAte([['2014-01-01', 'cadastro', '2014-03-01'], ['2014-02-01', 'modalidade', '2014-04-01'], ['2014-03-01', 'preço', '2014-05-01']], '2016-03-01'), Leitura::padraoAte([['2014-01-01', 'cadastro', '2014-03-01'], ['2014-02-01', 'modalidade', '2014-04-01'], ['2014-03-01', 'preço', '2014-05-01']], '2016-03-02')] === [null, '2016-03-01']);
$checa('sem padrão não há padrao_ate (pista só) e o grau não muda', [Leitura::avaliar($tres, [], '2026-12-15')['padrao_ate'], Leitura::avaliar($tres, [], '2026-12-15')['grau']] === [null, 'pista']);
$ficha = static function (array $x): string { $leitura = $x + ['raiz' => '11111111', 'achados' => [], 'familias' => [], 'documentos' => [], 'padrao_sem_data' => false, 'versao' => 'v']; $idLeitura = 'c-leitura'; ob_start(); require dirname(__DIR__) . '/app/Views/_leitura_caso.php'; return (string) ob_get_clean(); };
$fv = $ficha(['grau' => 'padrao', 'padrao_desde' => '2026-02-27', 'padrao_ate' => null, 'familias_hoje' => 3]);
$fe = $ficha(['grau' => 'padrao', 'padrao_desde' => '2014-03-01', 'padrao_ate' => '2016-03-01', 'familias_hoje' => 0]);
$checa('ficha: padrão vigente diz "Padrão vigente desde 27/02/2026"; padrão encerrado diz "Padrão encerrado: de 01/03/2014 a 01/03/2016 (hoje 0 família(s) com pista valem" e nenhum diz "Virou padrão em"',
    [str_contains($fv, 'Padrão vigente desde</strong> 27/02/2026'), str_contains($fv, 'Padrão encerrado'), str_contains($fe, 'Padrão encerrado:</strong> de 01/03/2014 a 01/03/2016 (hoje 0 família(s) com pista valem'), str_contains($fe, 'Padrão vigente desde'), str_contains($fv . $fe, 'Virou padrão em')] === [true, false, true, false, false]);
$checa('texto em palavras simples: explica vigente x encerrado', str_contains(Leitura::PADRAO_EMPRESA, 'Padrão vigente é aquele em que os sinais ainda valem hoje') && str_contains(Leitura::PADRAO_EMPRESA, 'padrão encerrado é o que convergiu no passado e já não vale'));

// 4. Raridade.
$checa('raridade: achado com mais de 10% dos fornecedores vira anotação; 10% exato ainda é pista', [Leitura::grau('preco_salto', 10.01), Leitura::grau('preco_salto', 10.0)] === ['anotacao', 'pista']);
$checa('raridade: N de M e percentual', Leitura::raridade(16, 8327) === [16, 8327, 0.19]);

// 5. Quatro partes: todo achado publicado tem fato, raridade, roteiro e família.
$completo = static function (array $a): bool {
    return $a['fato'] !== '' && $a['familia'] !== '' && count($a['raridade']) === 3 && count($a['roteiro']) === 3 && !in_array('', $a['roteiro'], true) && in_array($a['grau'], ['anotacao', 'pista'], true);
};
$checa('quatro partes: fato, raridade, roteiro (explicação, o que resolve, onde) e família em todo achado', array_filter($ach, static fn ($a) => !$completo($a)) === []);
$checa('fato do salto tem números, data e fonte', str_contains($ach[array_search("preco_salto", array_column($ach, "id"))]["fato"], '2.158') && str_contains($ach[array_search("preco_salto", array_column($ach, "id"))]["fato"], '27/02/2026') && str_contains($ach[array_search("preco_salto", array_column($ach, "id"))]["fato"], 'SIGA'));

// 6. Contradições novas (puras).
$checa('divergência: mais de 1% e mais de R$ 10 mil', [Leitura::divergente(1000000, 1005000), Leitura::divergente(1000000, 1020000), Leitura::divergente(100000, 105000)] === [false, true, false]);
$checa('divergência: período mensal contra global (12 e 60 vezes) e valor zero não divergem; a divergência real diverge',
    [Leitura::divergente(6916.66, 82999.92), Leitura::divergente(82999.92, 6916.66), Leitura::divergente(1592.26, 95535.60), Leitura::divergente(43702.0, 524424.0), Leitura::divergente(1000000.0, 0.0), Leitura::divergente(0.0, 90000.0),
        Leitura::divergente(157497113.93, 99671672.10)] === [false, false, false, false, false, false, true]);
$checa('divergência: razão de 2,5 vezes com diferença grande diverge; razão a 3% de um inteiro diverge', [Leitura::divergente(100000.0, 250000.0), Leitura::divergente(100000.0, 1050000.0)] === [true, true]);
$checa('primeiro valor do extrato em R$', [Leitura::primeiroValor('Valor: R$ 1.234.567,89 (um milhão)'), Leitura::primeiroValor('sem valor')] === [1234567.89, null]);
$siga = [['raiz' => '22222222', 'pd' => '2600010001', 'valor' => 2000000.0, 'data' => '2026-01-10', 'contratacao' => 'C1'], ['raiz' => '33333333', 'pd' => '2600010002', 'valor' => 500000.0, 'data' => '2026-01-10', 'contratacao' => 'C2']];
$pncp = [['raiz' => '22222222', 'pd' => '2600010001', 'valor' => 2500000.0, 'assinatura' => '2026-01-12'], ['raiz' => '33333333', 'pd' => '2600010002', 'valor' => 500500.0, 'assinatura' => '2026-01-12']];
$sp = Leitura::cruzarSigaPncp($siga, $pncp);
$checa('SIGA contra PNCP: só a diferença de 25% diverge; data é a assinatura', [count($sp), $sp[0]['raiz'] ?? null, $sp[0]['data'] ?? null] === [1, '22222222', '2026-01-12']);
$checa('SIGA contra PNCP: casamento ambíguo (dois contratos no PNCP) fica de fora', Leitura::cruzarSigaPncp($siga, array_merge($pncp, [$pncp[0]])) === []);
// regras-fp-22: SIGA x PNCP só diverge quando nenhum valor do SIGA bate (itens, total) nem o extrato do Diário.
$comTotal = static fn (float $t): array => [array_merge($siga[0], ['total' => $t])];
$checa('SIGA contra PNCP: o total do SIGA bate com o PNCP, sem achado', Leitura::cruzarSigaPncp($comTotal(2500000.0), $pncp) === []);
$checa('SIGA contra PNCP: total zero ou ausente conta como divergente', [count(Leitura::cruzarSigaPncp($comTotal(0.0), $pncp)), count(Leitura::cruzarSigaPncp($siga, $pncp))] === [1, 1]);
$extrato = static fn (string $v): array => [['raiz' => '22222222', 'ato_id' => 'x0', 'valor' => $v, 'processo' => '26-0001/0001']];
$checa('SIGA contra PNCP: o extrato do Diário bate com o PNCP, sem achado; extrato de outro valor ou de outra raiz não salva',
    [Leitura::cruzarSigaPncp($comTotal(9000000.0), $pncp, $extrato('R$ 2.500.000,00')), count(Leitura::cruzarSigaPncp($comTotal(9000000.0), $pncp, $extrato('R$ 3.000.000,00'))),
        count(Leitura::cruzarSigaPncp($comTotal(9000000.0), $pncp, [['raiz' => '99999999'] + $extrato('R$ 2.500.000,00')[0]]))] === [[], 1, 1]);
$nada = Leitura::cruzarSigaPncp($comTotal(3000000.0), $pncp);
$fato = Leitura::montar(['siga_pncp' => $nada]);
$fato = json_encode($fato, JSON_UNESCAPED_UNICODE);
$checa('SIGA contra PNCP: nenhum bate, o achado cita os dois valores do SIGA e a menor diferença', str_contains($fato, 'R$ 2.000.000,00') && str_contains($fato, 'valor total do contrato no SIGA é R$ 3.000.000,00')
    && str_contains($fato, 'diferença de R$ 500.000,00'));
$ds = Leitura::cruzarDiarioSiga($siga, [['raiz' => '22222222', 'ato_id' => 'x1', 'valor' => 'R$ 3.000.000,00 (três milhões)', 'processo' => '26-0001/0001', 'data' => '2026-01-15']]);
$checa('Diário contra SIGA: processo comparado em dígitos, primeiro R$ do extrato, diferença achada', [count($ds), $ds[0]['outro'] ?? null] === [1, 3000000.0]);
$cont = Leitura::montar(['porte' => ['44444444' => ['01', Empresas::capacidadeEconomica(10000.0, '01', [2025 => 9000000.0])], '55555555' => ['05', Empresas::capacidadeEconomica(10000.0, '05', [2025 => 9000000.0])]],
    'siga_pncp' => $sp, 'diario_siga' => $ds, 'socio' => [['raiz' => '66666666', 'entrada' => '2025-03-01', 'data' => '2025-03-20', 'valor' => 3000000.0, 'codigo' => 99, 'dias' => 19]]]);
$checa('porte: ME com R$ 9 milhões no ano vira achado (desde 1º de janeiro); demais não', [array_map('strval', array_keys($cont)), $cont['44444444'][0]['id'], $cont['44444444'][0]['desde']] === [['44444444', '22222222', '66666666'], 'porte_contratado', '2025-01-01']);
$checa('sócio perto do contrato: sem nome da pessoa, sempre anotação', !str_contains(json_encode($cont['66666666']), 'nome') && Leitura::anotacaoPorNatureza('socio_perto_contrato'));

// 6b. Emergência repetida na mesma unidade (família modalidade): rodadas a 30 dias, janela de 24 meses, corte relativo à unidade.
$em = static fn (string $raiz, string $un, string $d, float $v = 1000.0): array => ['raiz' => $raiz, 'unidade' => $un, 'data' => $d, 'valor' => $v];
$achEm = static function (array $l): array { $m = []; foreach (Leitura::emergenciaRepetida($l) as $x) { $m[$x['raiz'] . '|' . $x['unidade']] = $x; } return $m; };
// Unidade pequena (corte 3): A tem 3 rodadas (dia 1 e dia 31 são a mesma rodada: 30 dias do início; dia 32 já é outra); B só 2.
$peq = $achEm([$em('A', 'U1', '2024-01-01'), $em('A', 'U1', '2024-01-31', 500.0), $em('A', 'U1', '2024-03-05'), $em('A', 'U1', '2024-06-01'),
    $em('B', 'U1', '2024-01-01'), $em('B', 'U1', '2024-01-02'), $em('B', 'U1', '2024-08-01')]);
$checa('emergência: 30 dias do início da rodada é a mesma rodada, 31 abre outra; unidade pequena tem corte 3', array_keys($peq) === ['A|U1'] && [$peq['A|U1']['rodadas'], $peq['A|U1']['contratos'], $peq['A|U1']['valor'], $peq['A|U1']['corte'], $peq['A|U1']['pares_unidade']] === [3, 4, 3500.0, 3, 2]);
$checa('emergência: desde e ate são a primeira e a última rodada da janela', [$peq['A|U1']['desde'], $peq['A|U1']['ate']] === ['2024-01-01', '2024-06-01']);
// Janela de 24 meses (730 dias entre o início da primeira e o da última rodada): quatro rodadas espaçadas por 300 dias dão 3 na janela (0, 300, 600), a 4ª (900) sai.
$jan = $achEm([$em('J', 'U1', '2020-01-01'), $em('J', 'U1', '2020-10-27'), $em('J', 'U1', '2021-08-23'), $em('J', 'U1', '2022-06-19')]);
$checa('emergência: janela de 730 dias: 4 rodadas a cada 300 dias valem 3 na janela, a mais recente em empate (2020-10-27 a 2022-06-19)', [$jan['J|U1']['rodadas'] ?? 0, $jan['J|U1']['desde'] ?? '', $jan['J|U1']['ate'] ?? ''] === [3, '2020-10-27', '2022-06-19']);
$checa('emergência: exatamente 730 dias entre a primeira e a última cabe na janela; 731 não', [isset($achEm([$em('K', 'U1', '2022-01-01'), $em('K', 'U1', '2022-06-01'), $em('K', 'U1', '2024-01-01')])['K|U1']), isset($achEm([$em('K', 'U1', '2022-01-01'), $em('K', 'U1', '2022-06-01'), $em('K', 'U1', '2024-01-02')])['K|U1'])] === [true, false]);
// Unidade grande (10 pares): 9 pares com 1 rodada e 1 com 4: o p90 (índice floor(0.9*9)=8) é 1, corte max(3, 2) = 3. Com 5 pares de 4 rodadas e 5 de 1: p90 = 4, corte 5.
$gr = [];
for ($i = 1; $i <= 9; $i++) { $gr[] = $em("G$i", 'U2', '2024-01-01'); }
foreach (['2024-01-01', '2024-03-01', '2024-05-01', '2024-07-01'] as $d) { $gr[] = $em('G10', 'U2', $d); }
$g1 = $achEm($gr);
$checa('emergência: unidade com 10 pares e p90 baixo fica no piso 3', array_keys($g1) === ['G10|U2'] && [$g1['G10|U2']['corte'], $g1['G10|U2']['pares_unidade']] === [3, 10]);
$gr = [];
for ($i = 1; $i <= 5; $i++) { $gr[] = $em("H$i", 'U3', '2024-01-01'); foreach (['2024-03-01', '2024-05-01', '2024-07-01'] as $d) { $gr[] = $em("M$i", 'U3', $d); } $gr[] = $em("M$i", 'U3', '2024-01-01'); }
$g2 = $achEm($gr);
$checa('emergência: unidade com 10 pares e p90 = 4 sobe o corte a 5, e quem tem 4 rodadas não é achado', $g2 === []);
$gr = [];
for ($i = 1; $i <= 9; $i++) { foreach (['2024-01-01', '2024-03-01', '2024-05-01', '2024-07-01'] as $d) { $gr[] = $em("P$i", 'U4', $d); } }
foreach (['2024-01-01', '2024-03-01', '2024-05-01', '2024-07-01', '2024-09-01'] as $d) { $gr[] = $em('Q', 'U4', $d); }
$g3 = $achEm($gr);
$checa('emergência: 10 pares, p90 = 4 (índice 8), corte 5: só o par de 5 rodadas é achado; a mesma raiz em unidade pequena fica no corte 3',
    array_keys($g3) === ['Q|U4'] && $g3['Q|U4']['corte'] === 5 && isset($achEm([$em('P1', 'U5', '2024-01-01'), $em('P1', 'U5', '2024-03-01'), $em('P1', 'U5', '2024-05-01')])['P1|U5']));
$mEm = Leitura::montar(['emergencia' => array_merge(array_values($peq), [['raiz' => 'A', 'unidade' => 'U9', 'rodadas' => 3, 'desde' => '2023-01-01', 'ate' => '2023-05-01', 'contratos' => 3, 'valor' => 10.0, 'corte' => 3, 'pares_unidade' => 4]])])['A'][0];
$checa('emergência: um achado por raiz, da unidade com mais rodadas, com "Mais 1 unidade(s)", família modalidade, desde e ate',
    [$mEm['id'], $mEm['familia'], $mEm['desde'], $mEm['ate'], str_contains($mEm['fato'], '3 rodadas de contratação emergencial na U1 entre 01/01/2024 e 01/06/2024 (SIGA): 4 contratos, R$ 3.500,00.'), str_contains($mEm['fato'], 'Mais 1 unidade(s)')]
    === ['emergencia_repetida', 'modalidade', '2024-01-01', '2024-06-01', true, true]);
$mEm2 = Leitura::montar(['emergencia' => $g3 ? array_values($g3) : []])['Q'][0];
$checa('emergência: unidade com 10 pares ou mais traz "acima de 90% dos 10 pares"', str_contains($mEm2['fato'], 'o corte é 5 rodadas em 24 meses (acima de 90% dos 10 pares empresa–unidade com emergência)'));

// 7. Vocabulário: nenhum texto gerado traz as palavras proibidas.
$textos = [$mEm['titulo'] . ' ' . $mEm['fato'], $mEm2['fato']];
foreach (array_merge($base['11111111'], ...array_values($cont)) as $a) { $textos[] = $a['titulo'] . ' ' . $a['fato']; }
foreach (array_keys(Leitura::FAMILIAS) as $id) { $textos[] = implode(' ', Leitura::roteiro($id)); $textos[] = Leitura::TITULOS_ALERTAS[$id] ?? (Empresas::PESOS[$id][1] ?? ''); }
$textos[] = Leitura::AVISO;
$textos[] = json_encode(Leitura::montarSemanal([], '2026-12-07', '2026-12-13'), JSON_UNESCAPED_UNICODE);
$textos[] = json_encode(Leitura::montarMensal([], [], [], [], [], null), JSON_UNESCAPED_UNICODE);
$achou = [];
foreach ($textos as $t) { foreach (Leitura::VOCABULARIO_PROIBIDO as $p) { if (stripos($t, $p) !== false) { $achou[$p] = true; } } }
$checa('vocabulário: nenhuma palavra proibida nos achados, roteiros e relatórios (' . implode(',', array_keys($achou)) . ')', $achou === []);

// 8. Histórico e relatórios (puros).
$linhas = [];
foreach ([['fora_do_ramo', 'cadastro', '2025-12-09'], ['serie_inexigibilidade', 'modalidade', '2026-02-24'], ['preco_salto', 'preço', '2026-02-27']] as [$id, $f, $d]) { $linhas[] = ['raiz' => '11111111', 'achado' => $id, 'familia' => $f, 'grau' => 'pista', 'primeira' => $d, 'ultima' => '2026-12-15']; }
$sem = Leitura::montarSemanal($linhas, '2026-02-23', '2026-03-01');
$checa('semanal: a Empresa A aparece como padrão novo na semana de 27/02/2026', [count($sem['padroes_novos']), $sem['padroes_novos'][0]['padrao_desde'] ?? null] === [1, '2026-02-27']);
$sEnc = Leitura::montarSemanal($linhas, '2026-02-23', '2026-03-01', [], ['11111111' => ['2026-02-27', '2026-02-28'], '22222222' => ['2014-03-01', '2016-03-01']]);
$checa('semanal: o padrão encerrado não conta como novo nem no total; o que se encerrou dentro da semana aparece em padroes_encerrados', [count($sEnc['padroes_novos']), $sEnc['total_de_padroes'], array_column($sEnc['padroes_encerrados'], 'raiz')] === [0, 0, ['11111111']]);
$checa('semanal: sem encerrados o relatório segue igual (Empresa A nova, nenhum encerrado)', [count($sem['padroes_encerrados']), $sem['total_de_padroes']] === [0, 1]);
$sem2 = Leitura::montarSemanal(array_merge($linhas, [['raiz' => '11111111', 'achado' => 'preco_igual', 'familia' => 'preço', 'grau' => 'pista', 'primeira' => '2026-06-10', 'ultima' => '2026-12-15'],
    ['raiz' => '11111111', 'achado' => 'porte_contratado', 'familia' => 'contradição', 'grau' => 'pista', 'primeira' => '2026-06-11', 'ultima' => '2026-12-15']]), '2026-06-08', '2026-06-14');
$checa('semanal: padrão antigo com achados novos; só o de família nova conta como "ganhou família"', [count($sem2['padroes_novos']), count($sem2['achados_novos_de_padroes_antigos']), array_column($sem2['padroes_que_ganharam_familia'], 'familia_nova')] === [0, 2, ['contradição']]);
$men = Leitura::montarMensal([['raiz' => '11111111', 'caso' => 'Empresa A', 'data' => '2026-08-31', 'fonte' => 'sindicância SETRAB (Diário)', 'conferida' => true], ['raiz' => '99999999', 'caso' => 'X', 'data' => '2026-01-01', 'fonte' => 'f', 'conferida' => false]],
    ['11111111' => '2026-02-27'], ['11111111' => 2, '77777777' => 1], ['11111111' => ['preco_salto']], ['preco_salto' => [16, 8327, 0.19]], ['preco_salto' => [10, 8000, 0.13]]);
$checa('mensal: Empresa A virou apuração com 185 dias de antecedência; o rótulo sem padrão fica em "sem padrão anterior"', [$men['padroes_que_viraram_apuracao'][0]['antecedencia_dias'], count($men['apuracoes_sem_padrao_anterior'])] === [185, 1]);
$checa('mensal: tomada em padrão, tomada fora, falso positivo e variação das taxas', [count($men['tomadas_de_contas_em_padroes']), $men['tomadas_de_contas_fora_de_padroes'], count($men['padroes_marcados_como_falso_positivo']), $men['taxas_de_base']['preco_salto']['variacao_pontos']] === [1, 1, 1, 0.06]);
$checa('períodos: semana e mês', [Leitura::semana('2026-W09'), Leitura::mes('2026-02'), Leitura::semanaAnterior('2026-12-14'), Leitura::mesAnterior('2026-12-01')] === [['2026-02-23', '2026-03-01'], ['2026-02-01', '2026-02-28'], '2026-W50', '2026-11']);

// 9. Relatório: grava, não sobrescreve em falha, e a falha aparece no seguinte.
$dir = sys_get_temp_dir() . '/leitura-prova-' . bin2hex(random_bytes(3));
Leitura::gravarRelatorio($dir, 'semanal-2026-W09', ['a' => 1]);
Leitura::registrarFalha($dir, '--semanal', 'banco fora', '2026-03-02 05:00:00');
$antes = file_get_contents($dir . '/semanal-2026-W09.json');
$checa('falha: o relatório anterior continua igual e a falha fica registrada', $antes === file_get_contents($dir . '/semanal-2026-W09.json') && count(Leitura::falhasPendentes($dir)) === 1);
Leitura::gravarRelatorio($dir, 'semanal-2026-W10', ['a' => 2]);
$w10 = Leitura::lerRelatorio('semanal-2026-W10', $dir);
$checa('falha: o próximo relatório mostra a falha anterior e a limpa', [count($w10['falhas_da_execucao_anterior']), Leitura::falhasPendentes($dir)] === [1, []]);
$checa('lista e leitura: só nomes válidos, do mais novo para o mais antigo', [array_keys(Leitura::listarRelatorios($dir)), Leitura::lerRelatorio('../x', $dir)] === [['semanal-2026-W10', 'semanal-2026-W09'], null]);
array_map('unlink', glob($dir . '/*')); rmdir($dir);

// 10. Leitura por órgão (RF-ORG, metodo.md seção 8), pura: 12 unidades. ZT01 tem os quatro sinais extremos; ZT02 só concentração; as outras são comuns.
$L = [];
$lin = static function (string $u, string $raiz, string $d, float $v, int $mod = 0, string $c = '', int $n = 1) use (&$L): void { $L[] = [$u, $raiz, $d, $v, $mod, $c, $n]; };
$cur = 'curso/capacitação';
$lin('ZT01', 'f1', '2026-03-10', 4e6, 1, $cur); foreach (['2026-02-10', '2026-02-20', '2026-03-01'] as $d) { $lin('ZT01', 'f2', $d, 1e6, 2, $cur); }
$lin('ZT01', 'f3', '2026-03-12', 2e6, 1, $cur); $lin('ZT01', 'f4', '2026-03-15', 1.5e6, 2); $lin('ZT01', 'f5', '2026-03-16', 0.5e6);
$lin('ZT02', 'g1', '2026-03-05', 6e6); $lin('ZT02', 'g2', '2026-03-05', 5e6);
for ($u = 3; $u <= 12; $u++) { foreach ($u === 4 ? ['h1', 'h2', 'p1', 'p2', 'p3'] : ['p1', 'p2', 'p3', 'p4', 'p5'] as $k) { $lin(sprintf('ZT%02d', $u), $k, '2026-03-05', 2.2e6, $u === 3 && $k === 'p1' ? 1 : 0); } }
$pad = ['f1' => '2026-01-01', 'f3' => '2026-01-01', 'h1' => '2026-01-01', 'h2' => '2026-01-01'];
$o = Leitura::orgaoAvaliar($L, $pad, '2026-12-15', ['ZT01' => 'Unidade de teste']);
$z1 = $o['unidades']['ZT01']; sort($z1['familias']);
$checa('órgão: universo de 12 unidades (R$ 10 milhões ou mais) e o corte dos 10% pega as 2 mais altas', $o['universo'] === 12 && abs($o['cortes']['concentracao'] - 10.5 / 11) < 1e-9 && abs($o['cortes']['fornecedores'] - 0.4) < 1e-9);
$checa('órgão: unidade com os quatro sinais extremos vira padrão com as quatro famílias', $z1['grau'] === 'padrao' && $z1['familias'] === ['concentração', 'finalidade', 'fornecedores', 'modalidade']);
$checa('órgão: concentração alta e comum nos outros sinais não é padrão', $o['unidades']['ZT02']['grau'] === 'pista' && $o['unidades']['ZT02']['familias'] === ['concentração']);
$checa('órgão: unidade comum fica sem pista; contratação direta de 20% e fornecedores em padrão de 40% são pistas de uma família só', [$o['unidades']['ZT05']['grau'], $o['unidades']['ZT03']['familias'], $o['unidades']['ZT04']['familias']] === ['anotacao', ['modalidade'], ['fornecedores']]);
$checa('órgão: série de inexigibilidade só em ZT01 (3 contratos em 365 dias do mesmo fornecedor); o corte 0 não torna pista quem tem 0', [$o['taxas']['org_serie'], $o['cortes']['serie'], isset(array_column($o['unidades']['ZT05']['achados'], null, 'id')['org_serie'])] === [1, 0.0, false]);
$checa('órgão: finalidade pede 10 vezes a parte do Estado e 20% do gasto (curso: 81,8% da unidade contra 6,8% do Estado)', [$o['taxas']['org_finalidade'], array_column($z1['achados'], 'grau', 'id')['org_finalidade']] === [1, 'pista']);
$ra = array_column($z1['achados'], 'raridade', 'id');
$checa('órgão: raridade em "N de M unidades" por sinal (concentração 2 de 12, série 1 de 12)', $ra['org_concentracao'] === [2, 12, 16.67] && $ra['org_serie'] === [1, 12, 8.33]);
$checa('órgão: fornecedor em padrão só vale a partir da data em que o caso virou padrão (em 31/05/2026 vale; padrão de 01/06/2026 ainda não)',
    [Leitura::orgaoAvaliar($L, ['f1' => '2026-06-01', 'f3' => '2026-01-01'], '2026-05-31')['unidades']['ZT01']['n_forn_padrao'], Leitura::orgaoAvaliar($L, $pad, '2026-05-31')['unidades']['ZT01']['n_forn_padrao']] === [1, 2]);
$checa('órgão: fornecedor cujo padrão já encerrou só conta se o intervalo [desde, ate] cruza a janela de 24 meses da unidade (encerrado em 2016 não conta; encerrado em 01/2026 conta; vigente conta)',
    [Leitura::orgaoAvaliar($L, ['f1' => ['2014-01-01', '2016-01-01'], 'f3' => ['2025-01-01', '2026-01-15']], '2026-05-31')['unidades']['ZT01']['n_forn_padrao'], Leitura::orgaoAvaliar($L, ['f1' => ['2014-01-01', '2016-01-01'], 'f3' => ['2026-01-01', null]], '2026-05-31')['unidades']['ZT01']['n_forn_padrao']] === [1, 1]);
$checa('órgão: a janela é de 24 meses móveis (sem contrato antes dela nem depois da data)', [Leitura::orgaoAvaliar($L, $pad, '2026-01-31')['universo'], Leitura::orgaoAvaliar($L, $pad, '2028-02-09')['universo'], Leitura::orgaoAvaliar($L, $pad, '2028-03-30')['universo']] === [0, 12, 0]);
$L2 = $L; $lin('ZT13', 'g1', '2026-03-05', 11e6);
$o2 = Leitura::orgaoAvaliar($L, $pad, '2026-12-15');
$checa('órgão: o corte é recalculado com os dados (outra unidade com 100% de concentração tira a pista de ZT01 e ele segue padrão com três famílias)',
    [$o2['universo'], $o2['cortes']['concentracao'], in_array('concentração', $o2['unidades']['ZT01']['familias'], true), $o2['unidades']['ZT01']['grau']] === [13, 1.0, false, 'padrao']);
$checa('órgão: o ente público não entra na conta porque a fonte só traz fornecedor privado (a linha de outra raiz muda o total, e o total é só o das linhas)', $z1['total'] === 11e6);
$roteiroOrg = true;
foreach (array_keys(Leitura::ORG_ACHADOS) as $id) { $r = Leitura::ROTEIRO_ORGAO[$id] ?? []; $roteiroOrg = $roteiroOrg && count($r) === 3 && !in_array('', $r, true) && in_array(Leitura::ORG_ACHADOS[$id][0], Leitura::ORG_FAMILIAS, true); }
$checa('órgão: todo achado tem família do órgão e roteiro de três partes', $roteiroOrg);
$achouO = [];
$textosO = [json_encode(Leitura::ORG_ACHADOS, JSON_UNESCAPED_UNICODE), json_encode(Leitura::ROTEIRO_ORGAO, JSON_UNESCAPED_UNICODE), json_encode($o['unidades'], JSON_UNESCAPED_UNICODE),
    Leitura::orgaoMinutaLai($z1 + ['de' => $o['de'], 'fim' => $o['fim']]), json_encode(Leitura::montarSemanalOrgaos([], '2026-12-07', '2026-12-13'), JSON_UNESCAPED_UNICODE), json_encode(Leitura::montarMensalOrgaos([], ['por_sigla' => [], 'sem_vinculo' => 0]), JSON_UNESCAPED_UNICODE)];
foreach ($textosO as $t) { foreach (Leitura::VOCABULARIO_PROIBIDO as $p) { if (stripos($t, $p) !== false) { $achouO[$p] = true; } } }
$checa('órgão: nenhuma palavra proibida nos achados, roteiros, minuta e relatórios (' . implode(',', array_keys($achouO)) . ')', $achouO === []);
$mi = Leitura::orgaoMinutaLai($z1 + ['de' => $o['de'], 'fim' => $o['fim']]);
$checa('órgão: a minuta de LAI traz os documentos (plano anual, regimento, delegação, processos SEI) e nenhum nome de fornecedor', str_contains($mi, 'Lei 12.527/2011') && str_contains($mi, 'Plano anual de contratações') && str_contains($mi, 'processos (SEI)') && !str_contains($mi, 'f1'));
$linhasO = [['sigla' => 'ZT01', 'nome' => 'Um', 'grau' => 'padrao', 'familias' => 'concentração,modalidade,fornecedores', 'padrao_desde' => '2026-03-31', 'familias_desde' => ['concentração' => '2026-03-31', 'modalidade' => '2026-03-31', 'fornecedores' => '2026-03-31'], 'cortes' => ['universo' => 12]],
    ['sigla' => 'ZT02', 'nome' => 'Dois', 'grau' => 'padrao', 'familias' => 'concentração,modalidade,fornecedores,finalidade', 'padrao_desde' => '2026-01-31', 'familias_desde' => ['concentração' => '2026-01-31', 'modalidade' => '2026-01-31', 'fornecedores' => '2026-01-31', 'finalidade' => '2026-04-02'], 'cortes' => ['universo' => 12]],
    ['sigla' => 'ZT03', 'nome' => '', 'grau' => 'pista', 'familias' => 'concentração', 'padrao_desde' => null, 'familias_desde' => ['concentração' => '2026-04-01'], 'cortes' => ['universo' => 12]]];
$so = Leitura::montarSemanalOrgaos($linhasO, '2026-03-30', '2026-04-05');
$checa('órgão semanal: ZT01 virou padrão na semana, ZT02 ganhou a família finalidade, ZT03 (pista) não aparece, total de 2 padrões e a medida da execução',
    [array_column($so['padroes_novos'], 'sigla'), array_column($so['ganharam_familia'], 'familia_nova', 'sigla'), $so['total_de_padroes'], $so['medida']] === [['ZT01'], ['ZT02' => 'finalidade'], 2, ['universo' => 12]]);
$mo = Leitura::montarMensalOrgaos(['ZT01' => '2026-03-31', 'ZT02' => '2026-05-01'], ['por_sigla' => ['ZT01' => ['2026-02-01', '2026-06-10'], 'ZT02' => ['2026-04-01'], 'XX' => ['2026-01-01']], 'sem_vinculo' => 3]);
$checa('órgão mensal: apuração depois do padrão com a antecedência em dias; só antes do padrão; unidade com apuração sem padrão; matérias sem vínculo e a limitação registrada',
    [$mo['padroes_com_apuracao_depois'][0]['antecedencia_dias'], array_column($mo['padroes_so_com_apuracao_antes'], 'sigla'), $mo['unidades_com_apuracao_sem_padrao'], $mo['apuracoes_sem_vinculo_com_unidade'], str_contains($mo['limitacao'], 'Sindicâncias')] === [71, ['ZT02'], 1, 3, true]);
$checa('órgão: série de 365 dias (3 datas) e corte do k-ésimo maior', [Leitura::temSerie(['2026-01-01', '2026-06-01', '2026-12-31']), Leitura::temSerie(['2026-01-01', '2026-06-01', '2027-01-02']), Leitura::corteTop([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]), Leitura::corteTop([5, 1])] === [true, false, 10.0, 5.0]);

// 9. Fundação (3069) e associação (3999) na leitura por empresa (16/12/2026): quais sinais valem e a explicação de fundação de apoio.
$fatoresSf = ['heterogeneo' => 'objetos muito diferentes', 'capital_irrisorio' => 'capital de R$ 0,00', 'recem_aberta' => 'aberta há 3 meses', 'dispensa_em_serie' => '3 dispensas seguidas'];
$foraSf = static fn (string $raiz): array => ['raiz' => $raiz, 'nome' => 'X', 'categoria' => 'eventos', 'valor' => 2000000.0, 'contratos' => 2, 'principal' => '9499500', 'secundario' => '8230001', 'modalidades' => ['Dispensa' => 2], 'de' => '2026-01-10'];
$socioSf = static fn (string $raiz): array => ['raiz' => $raiz, 'entrada' => '2026-03-01', 'dias' => 5, 'codigo' => 'C1', 'valor' => 2000000.0, 'data' => '2026-03-06'];
$porteSf = static fn (): array => ['01', ['avisos' => ['Declarada microempresa'], 'valor_ano' => 9000000.0, 'ano' => 2026]];
$sf = Leitura::montar(['riscos' => [['raiz' => '93000001', 'fatores' => $fatoresSf], ['raiz' => '93000002', 'fatores' => $fatoresSf], ['raiz' => '93000003', 'fatores' => $fatoresSf]],
    'sem_fins' => ['93000001' => true, '93000002' => false],
    'fora' => [$foraSf('93000001'), $foraSf('93000002'), $foraSf('93000003')], 'socio' => [$socioSf('93000001'), $socioSf('93000002'), $socioSf('93000003')],
    'porte' => ['93000001' => $porteSf(), '93000002' => $porteSf(), '93000003' => $porteSf()]]);
$idsSf = static fn (string $raiz): array => array_values(array_unique(array_column($sf[$raiz] ?? [], 'id')));
$idsSf1 = $idsSf('93000001'); sort($idsSf1);
$idsSf2 = $idsSf('93000002'); sort($idsSf2);
$idsSf3 = $idsSf('93000003'); sort($idsSf3);
$checa('sem fins: associação 3999 com CNAE da divisão 94 não recebe fora_do_ramo, heterogeneo, capital_irrisorio, porte_contratado nem socio_perto_contrato; recebe recem_aberta e dispensa_em_serie',
    $idsSf1 === ['dispensa_em_serie', 'recem_aberta']);
$checa('sem fins: fundação 3069 com CNAE específico recebe fora_do_ramo e heterogeneo, mas não capital_irrisorio, porte_contratado nem socio_perto_contrato',
    $idsSf2 === ['dispensa_em_serie', 'fora_do_ramo', 'heterogeneo', 'recem_aberta']);
$checa('sem fins: a sociedade empresária (2xxx) segue com todos os sinais', $idsSf3 === ['capital_irrisorio', 'dispensa_em_serie', 'fora_do_ramo', 'heterogeneo', 'porte_contratado', 'recem_aberta', 'socio_perto_contrato']);
$taxasSf = ['dispensa_em_serie' => 5, 'recem_aberta' => 5];
$cSf = array_column(Leitura::completar($sf['93000001'], $taxasSf, 1000), null, 'id');
$c2 = array_column(Leitura::completar($sf['93000003'], $taxasSf, 1000), null, 'id');
$checa('sem fins: associação recém-aberta com série de dispensa recebe os dois achados, de famílias cadastro e modalidade, como pistas',
    [$cSf['recem_aberta']['familia'], $cSf['dispensa_em_serie']['familia'], $cSf['recem_aberta']['grau'], $cSf['dispensa_em_serie']['grau']] === ['cadastro', 'modalidade', 'pista', 'pista']);
$checa('sem fins: a explicação de fundação de apoio (e o documento) aparece só no achado de modalidade de 3xxx',
    str_contains($cSf['dispensa_em_serie']['roteiro'][0], 'fundação de apoio') && str_contains($cSf['dispensa_em_serie']['roteiro'][0], 'Lei 13.019') && str_contains($cSf['dispensa_em_serie']['roteiro'][1], 'estatuto, registro ou credenciamento')
    && !str_contains($cSf['recem_aberta']['roteiro'][0], 'fundação de apoio') && !str_contains($c2['dispensa_em_serie']['roteiro'][0], 'fundação de apoio') && !str_contains($c2['dispensa_em_serie']['roteiro'][1], 'estatuto, registro'));
$vocSf = true;
foreach (Leitura::ROTEIRO_SEM_FINS as $t) { foreach (Leitura::VOCABULARIO_PROIBIDO as $p) { $vocSf = $vocSf && stripos($t, $p) === false; } }
$checa('sem fins: o texto novo não usa o vocabulário proibido', $vocSf);

// 10. Achado datado pelo fato (16/12/2026): o fato antigo sai da janela de 24 meses; só o vínculo estrutural fica sem data e vale hoje.
$taxasD = ['concentracao' => 5, 'dispensa_em_serie' => 5, 'socio_mesmo_orgao' => 5, 'servidor_mesmo' => 5, 'sancao_vigente' => 5, 'sancao_anterior' => 5, 'recem_aberta' => 5, 'escalada' => 5, 'situacao' => 5];
$grauD = static function (array $fatores, array $datas) use ($taxasD): string {
    $b = Leitura::montar(['riscos' => [['raiz' => '94000001', 'fatores' => $fatores, 'datas' => $datas]]]);
    return Leitura::avaliar(Leitura::completar($b['94000001'], $taxasD, 1000), [], '2026-12-15')['grau'];
};
$vinculos = ['socio_mesmo_orgao' => 'com X', 'servidor_mesmo' => 'nome igual'];
$checa('datado: concentração de 2012, com dois vínculos sem data e uma dispensa em série de 2026, não forma padrão em 2026 (são 2 famílias vigentes)',
    $grauD(['concentracao' => '96% em 2012'] + $vinculos + ['dispensa_em_serie' => 'x'], ['concentracao' => ['2012-01-01', '2012-12-31'], 'dispensa_em_serie' => ['2026-02-01', '2026-06-01']]) === 'pista');
$checa('datado: a mesma concentração em 2026 forma padrão (3 famílias)',
    $grauD(['concentracao' => '96% em 2026'] + $vinculos + ['dispensa_em_serie' => 'x'], ['concentracao' => ['2026-01-01', '2026-12-31'], 'dispensa_em_serie' => ['2026-02-01', '2026-06-01']]) === 'padrao');
$checa('datado: dispensa em série de 2015 a 2016 não conta em 2026; a de 2026 conta',
    [$grauD(['dispensa_em_serie' => 'x', 'concentracao' => 'y'] + $vinculos, ['dispensa_em_serie' => ['2015-03-01', '2016-02-01'], 'concentracao' => ['2026-01-01', '2026-12-31']]),
     $grauD(['dispensa_em_serie' => 'x', 'concentracao' => 'y'] + $vinculos, ['dispensa_em_serie' => ['2026-03-01', '2026-09-01'], 'concentracao' => ['2026-01-01', '2026-12-31']])] === ['pista', 'padrao']);
$checa('datado: sanção vigente (ate "hoje") conta em 2026; a anterior, encerrada em 2021, não',
    [$grauD(['sancao_vigente' => 'x', 'concentracao' => 'y', 'dispensa_em_serie' => 'z'], ['sancao_vigente' => ['2020-01-01', 'hoje'], 'concentracao' => ['2026-01-01', '2026-12-31'], 'dispensa_em_serie' => ['2026-03-01', '2026-09-01']]),
     $grauD(['sancao_anterior' => 'x', 'concentracao' => 'y', 'dispensa_em_serie' => 'z'], ['sancao_anterior' => ['2020-01-01', '2021-06-30'], 'concentracao' => ['2026-01-01', '2026-12-31'], 'dispensa_em_serie' => ['2026-03-01', '2026-09-01']])] === ['padrao', 'pista']);
$checa('datado: recém-aberta de 2008 não conta em 2026; a de 2026 conta',
    [$grauD(['recem_aberta' => 'x', 'concentracao' => 'y', 'dispensa_em_serie' => 'z'], ['recem_aberta' => ['2008-01-10', '2008-06-01'], 'concentracao' => ['2026-01-01', '2026-12-31'], 'dispensa_em_serie' => ['2026-03-01', '2026-09-01']]),
     $grauD(['recem_aberta' => 'x', 'concentracao' => 'y', 'dispensa_em_serie' => 'z'], ['recem_aberta' => ['2026-01-10', '2026-06-01'], 'concentracao' => ['2026-01-01', '2026-12-31'], 'dispensa_em_serie' => ['2026-03-01', '2026-09-01']])] === ['pista', 'padrao']);
$bD = Leitura::montar(['riscos' => [['raiz' => '94000001', 'fatores' => ['concentracao' => 'a', 'sancao_vigente' => 'b', 'socio_mesmo_orgao' => 'c'], 'datas' => ['concentracao' => ['2012-01-01', '2012-12-31'], 'sancao_vigente' => ['2020-01-01', 'hoje']]]]])['94000001'];
$mD = array_column($bD, null, 'id');
$checa('datado: o achado leva desde e ate do fato; sanção vigente fica com ate nulo (enquanto durar); vínculo sem data fica sem desde',
    [[$mD['concentracao']['desde'], $mD['concentracao']['ate']], [$mD['sancao_vigente']['desde'], $mD['sancao_vigente']['ate']], [$mD['socio_mesmo_orgao']['desde'], $mD['socio_mesmo_orgao']['ate']]] === [['2012-01-01', '2012-12-31'], ['2020-01-01', null], [null, null]]);

if ($falhas > 0) { fwrite(STDERR, $falhas . " falha(s)\n"); exit(1); }
echo "provar_leitura: tudo certo\n";
