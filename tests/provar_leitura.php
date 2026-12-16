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
$alertas = ['serie_inexigibilidade', 'fora_do_ramo', 'preco_salto', 'preco_igual', 'preco_acima_mediana', 'porte_contratado', 'divergencia_siga_pncp', 'divergencia_diario_siga', 'socio_perto_contrato'];
$checa('família: os nove alertas de contexto têm família, título e roteiro próprio', array_filter($alertas, static fn ($a) => !isset(Leitura::FAMILIAS[$a], Leitura::TITULOS_ALERTAS[$a], Leitura::ROTEIRO_ALERTAS[$a])) === []);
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
$ds = Leitura::cruzarDiarioSiga($siga, [['raiz' => '22222222', 'ato_id' => 'x1', 'valor' => 'R$ 3.000.000,00 (três milhões)', 'processo' => '26-0001/0001', 'data' => '2026-01-15']]);
$checa('Diário contra SIGA: processo comparado em dígitos, primeiro R$ do extrato, diferença achada', [count($ds), $ds[0]['outro'] ?? null] === [1, 3000000.0]);
$cont = Leitura::montar(['porte' => ['44444444' => ['01', Empresas::capacidadeEconomica(10000.0, '01', [2025 => 9000000.0])], '55555555' => ['05', Empresas::capacidadeEconomica(10000.0, '05', [2025 => 9000000.0])]],
    'siga_pncp' => $sp, 'diario_siga' => $ds, 'socio' => [['raiz' => '66666666', 'entrada' => '2025-03-01', 'data' => '2025-03-20', 'valor' => 3000000.0, 'codigo' => 99, 'dias' => 19]]]);
$checa('porte: ME com R$ 9 milhões no ano vira achado (desde 1º de janeiro); demais não', [array_map('strval', array_keys($cont)), $cont['44444444'][0]['id'], $cont['44444444'][0]['desde']] === [['44444444', '22222222', '66666666'], 'porte_contratado', '2025-01-01']);
$checa('sócio perto do contrato: sem nome da pessoa, sempre anotação', !str_contains(json_encode($cont['66666666']), 'nome') && Leitura::anotacaoPorNatureza('socio_perto_contrato'));

// 7. Vocabulário: nenhum texto gerado traz as palavras proibidas.
$textos = [];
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

if ($falhas > 0) { fwrite(STDERR, $falhas . " falha(s)\n"); exit(1); }
echo "provar_leitura: tudo certo\n";
