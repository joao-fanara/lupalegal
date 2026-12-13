<?php
/**
 * Teste retroativo da fila de risco (docs/indicios/teste-retroativo.md): a fila acerta mais que o acaso e mais que olhar as maiores fornecedoras?
 *
 *     php tools/teste_retroativo.php                          # os cortes 2022-01-01, 2023-01-01 e 2024-01-01, um processo por corte
 *     php tools/teste_retroativo.php --corte 2023-01-01 [--janela 24]
 *     php tools/teste_retroativo.php --matriz [--corte AAAA-MM-DD]   # JSONL por empresa, sem identificador (tools/modelo_retroativo.py); --lances no lugar de --matriz: "proposta igual e isolada" (lances do SIGA) contra R1, R2 e R5 por faixa de volume, e também controlada pelo número de lotes disputados (volume x lotes, só lotes); --socios no lugar de --matriz: sócio (até T) de OUTRA empresa punida, e "sucessora" (abriu depois da sanção dessa outra), contra R1, R2 e R5 por faixa de volume
 *
 * Roda no servidor (precisa do banco). Para cada corte T: universo (raízes com contrato no SIGA nos 3 anos antes de T, sem ente público, sem
 * sanção estadual vigente em T), rótulos R1 (sanção estadual grave), R2 (qualquer sanção estadual) e R3 (sanção federal, com ressalva) na janela
 * depois de T, e o score "como era em T" (Empresas::comCorte) em dois modos, estrito e completo, cada um com e sem a família de sanção.
 * R5 (fraude): três fontes por raiz e data (rt_eventos_r5); R5b (com o motivo misto do SIGA) só contagem e AUC.
 * R4 (tomada de contas no Diário) fica de fora: TomadasContas::daEmpresa casa por texto, sem filtro de data.
 *
 * Saída: JSON só de agregados na saída padrão (nenhum nome nem CNPJ). Um processo por corte cabe nos 120 s de CPU da hospedagem.
 * Resultado vai para docs/fluxos/medicoes/retroativo-AAAA.json (quem publica grava). Como refazer: docs/fluxos/18-medicoes.md.
 */

/** Intervalo de Wilson 95% para k acertos em n (k pode ser fracionário: empate na fronteira do topo). */
function rt_wilson(float $k, int $n): array
{
    if ($n <= 0) { return [null, null]; }
    $z = 1.96; $p = $k / $n; $d = 1 + $z * $z / $n;
    $c = ($p + $z * $z / (2 * $n)) / $d;
    $m = $z * sqrt($p * (1 - $p) / $n + $z * $z / (4 * $n * $n)) / $d;
    return [max(0.0, $c - $m), min(1.0, $c + $m)];
}

/** Área sob a curva ROC (Mann-Whitney, com posto médio nos empates). $p: pontuação por raiz; $y: raiz => 0 ou 1. Null sem os dois grupos. */
function rt_auc(array $p, array $y): ?float
{
    $raizes = array_keys($y);
    usort($raizes, static fn($a, $b) => $p[$a] <=> $p[$b]);
    $n = count($raizes); $soma = 0.0; $pos = 0;
    for ($i = 0; $i < $n;) {
        $j = $i;
        while ($j + 1 < $n && $p[$raizes[$j + 1]] == $p[$raizes[$i]]) { $j++; }
        $posto = ($i + $j) / 2 + 1;   // posto médio do grupo empatado (base 1)
        for ($x = $i; $x <= $j; $x++) { if ($y[$raizes[$x]]) { $soma += $posto; $pos++; } }
        $i = $j + 1;
    }
    $neg = $n - $pos;
    return $pos && $neg ? ($soma - $pos * ($pos + 1) / 2) / ($pos * $neg) : null;
}

/** Acertos nos $k primeiros por pontuação; o grupo empatado na fronteira entra pela parte esperada (nada de desempate por valor, que vazaria materialidade). */
function rt_topo(array $p, array $y, int $k): array
{
    $raizes = array_keys($y);
    usort($raizes, static fn($a, $b) => $p[$b] <=> $p[$a]);
    $n = count($raizes); $k = min($k, $n); $acertos = 0.0; $falta = $k;
    for ($i = 0; $i < $n && $falta > 0;) {
        $j = $i; $h = 0;
        while ($j < $n && $p[$raizes[$j]] == $p[$raizes[$i]]) { $h += $y[$raizes[$j]]; $j++; }
        $tam = $j - $i; $toma = min($tam, $falta);
        $acertos += $h * $toma / $tam; $falta -= $toma;
        $i = $j;
    }
    [$lo, $hi] = rt_wilson($acertos, $k);
    return ['k' => $k, 'acertos' => $acertos, 'precisao' => $k ? $acertos / $k : null, 'ic95' => [$lo, $hi]];
}

/** Medidas de uma ordenação contra um rótulo: precisão no topo (25, 50, 100, 200) com Wilson e lift, AUC e, se houver níveis, a taxa por nível. */
function rt_medir(array $p, array $y, ?array $niveis = null): array
{
    $n = count($y); $pos = array_sum($y); $base = $n ? $pos / $n : null;
    $topo = [];
    foreach ([25, 50, 100, 200] as $k) {
        if ($k > $n) { continue; }
        $t = rt_topo($p, $y, $k);
        $t['lift'] = $base ? $t['precisao'] / $base : null;
        $topo[$k] = $t;
    }
    $saida = ['n' => $n, 'positivos' => $pos, 'taxa_base' => $base, 'topo' => $topo, 'auc' => rt_auc($p, $y)];
    if ($niveis !== null) {
        foreach (['alto', 'medio', 'baixo'] as $nv) {
            $g = array_keys(array_filter($niveis, static fn($x) => $x === $nv));
            $h = array_sum(array_map(static fn($r) => $y[$r], $g));
            $saida['por_nivel'][$nv] = ['n' => count($g), 'acertos' => $h, 'taxa' => $g ? $h / count($g) : null, 'ic95' => rt_wilson($h, count($g))];
        }
    }
    return $saida;
}

/** Taxa do rótulo entre as empresas com e sem cada fator. $fatores: raiz => lista de fatores; $y: raiz => 0 ou 1 (o universo). */
function rt_por_fator(array $fatores, array $y): array
{
    $todos = [];
    foreach ($fatores as $lista) { foreach ($lista as $f) { $todos[$f] = true; } }
    $n = count($y); $pos = array_sum($y); $saida = [];
    ksort($todos);
    foreach (array_keys($todos) as $f) {
        $com = 0; $hc = 0;
        foreach ($y as $r => $v) { if (in_array($f, $fatores[$r] ?? [], true)) { $com++; $hc += $v; } }
        $sem = $n - $com; $hs = $pos - $hc;
        $saida[$f] = ['com' => ['n' => $com, 'acertos' => $hc, 'taxa' => $com ? $hc / $com : null, 'ic95' => rt_wilson($hc, $com)],
            'sem' => ['n' => $sem, 'acertos' => $hs, 'taxa' => $sem ? $hs / $sem : null, 'ic95' => rt_wilson($hs, $sem)]];
    }
    return $saida;
}

/** Faixas fixas de número de contratos até T (o volume é o confundidor: quem tem mais contratos é mais punido só por exposição). */
const RT_FAIXAS = ['1', '2-3', '4-9', '10-29', '30+'];

function rt_faixa(int $n): string
{
    return $n <= 1 ? '1' : ($n <= 3 ? '2-3' : ($n <= 9 ? '4-9' : ($n <= 29 ? '10-29' : '30+')));
}

/** Faixas de número de lotes disputados (modo --lances): quem disputa mais lotes tem mais chance de "proposta igual e isolada" só por exposição. */
const RT_FAIXAS_LOTES = ['1-2', '3-9', '10-29', '30-99', '100+'];

function rt_faixa_lotes(int $n): string
{
    return $n <= 2 ? '1-2' : ($n <= 9 ? '3-9' : ($n <= 29 ? '10-29' : ($n <= 99 ? '30-99' : '100+')));
}

/**
 * Razão de risco de Mantel-Haenszel com IC 95% (variância de Greenland-Robins de ln RR).
 * $tabelas: lista de estratos [com_pos, com_n, sem_pos, sem_n]. Estrato vazio ou sem positivos entra nas somas e contribui zero. RR null se R ou S for zero.
 */
function rt_mh(array $tabelas): array
{
    $R = $S = $P = 0.0;
    foreach ($tabelas as [$a, $n1, $c, $n0]) {
        $N = $n1 + $n0;
        if ($N <= 0) { continue; }
        $R += $a * $n0 / $N; $S += $c * $n1 / $N;
        $P += ($n1 * $n0 * ($a + $c) - $a * $c * $N) / ($N * $N);
    }
    if ($R <= 0 || $S <= 0) { return ['rr' => null, 'ic95' => [null, null]]; }
    $rr = $R / $S; $ep = sqrt(max(0.0, $P / ($R * $S)));
    return ['rr' => $rr, 'ic95' => [exp(log($rr) - 1.96 * $ep), exp(log($rr) + 1.96 * $ep)]];
}

/** Por fator, a tabela 2x2 em cada faixa de volume e o RR de MH nas faixas. $fatores: raiz => fatores; $y: raiz => 0/1; $faixa: raiz => faixa; $estratos: as chaves possíveis de $faixa (padrão: faixas de volume). */
function rt_estratificar(array $fatores, array $y, array $faixa, array $estratos = RT_FAIXAS): array
{
    $com = [];   // fator => faixa => [n, pos]
    foreach ($y as $r => $v) {
        foreach (array_unique($fatores[$r] ?? []) as $f) {
            $com[$f][$faixa[$r]][0] = ($com[$f][$faixa[$r]][0] ?? 0) + 1;
            $com[$f][$faixa[$r]][1] = ($com[$f][$faixa[$r]][1] ?? 0) + $v;
        }
    }
    $tot = [];   // faixa => [n, pos]
    foreach ($y as $r => $v) { $tot[$faixa[$r]][0] = ($tot[$faixa[$r]][0] ?? 0) + 1; $tot[$faixa[$r]][1] = ($tot[$faixa[$r]][1] ?? 0) + $v; }
    ksort($com);
    $saida = [];
    foreach ($com as $f => $porFaixa) {
        $tabs = [];
        foreach ($estratos as $fx) {
            [$cn, $cp] = $porFaixa[$fx] ?? [0, 0]; [$tn, $tp] = $tot[$fx] ?? [0, 0];
            $tabs[$fx] = ['com_pos' => $cp, 'com_n' => $cn, 'sem_pos' => $tp - $cp, 'sem_n' => $tn - $cn];
        }
        $saida[$f] = ['faixas' => $tabs, 'mh' => rt_mh(array_map('array_values', $tabs))];
    }
    return $saida;
}

/** AUC dentro de cada faixa e a média ponderada pelos pares positivo x negativo da faixa (faixa sem os dois grupos não entra). */
function rt_auc_faixas(array $p, array $y, array $faixa): array
{
    $saida = ['faixas' => []]; $soma = 0.0; $pares = 0;
    foreach (RT_FAIXAS as $fx) {
        $yf = []; foreach ($y as $r => $v) { if ($faixa[$r] === $fx) { $yf[$r] = $v; } }
        $pos = array_sum($yf); $pp = $pos * (count($yf) - $pos); $auc = rt_auc($p, $yf);
        $saida['faixas'][$fx] = ['n' => count($yf), 'positivos' => $pos, 'pares' => $pp, 'auc' => $auc];
        if ($auc !== null) { $soma += $auc * $pp; $pares += $pp; }
    }
    $saida['media_ponderada'] = $pares ? $soma / $pares : null;
    return $saida;
}

/** AUC da ordenação por (faixa de volume, pontos, número de contratos): a fila acrescenta algo ao volume? */
function rt_combinado(array $p, array $nContratos, array $y, array $faixa): ?float
{
    $chave = [];
    foreach ($y as $r => $_) { $chave[$r] = [array_search($faixa[$r], RT_FAIXAS, true), $p[$r], $nContratos[$r]]; }
    $raizes = array_keys($y);
    usort($raizes, static fn($a, $b) => $chave[$a] <=> $chave[$b]);
    $posto = []; $k = 0;
    foreach ($raizes as $i => $r) { if ($i && $chave[$r] != $chave[$raizes[$i - 1]]) { $k = $i; } $posto[$r] = $k; }
    return rt_auc($posto, $y);
}

/** MH somado: estratos = corte x faixa, a partir dos 'estratificado' de cada corte. Mesma empresa pode estar em mais de um corte (IC otimista). */
function rt_somar_estratos(array $cortes): array
{
    $tabs = [];
    foreach ($cortes as $c) {
        foreach ($c['estratificado'] ?? [] as $modo => $porRotulo) {
            foreach ($porRotulo as $rot => $porFator) {
                foreach ($porFator as $f => $d) {
                    foreach ($d['faixas'] as $t) { $tabs[$modo][$rot][$f][] = [$t['com_pos'], $t['com_n'], $t['sem_pos'], $t['sem_n']]; }
                }
            }
        }
    }
    foreach ($tabs as $modo => $a) { foreach ($a as $rot => $b) { foreach ($b as $f => $t) { $tabs[$modo][$rot][$f] = rt_mh($t); } ksort($tabs[$modo][$rot]); } }
    return $tabs;
}

/** Arredonda os decimais da saída (4 casas), sem mexer em inteiros. */
function rt_arredondar(mixed $v): mixed
{
    if (is_float($v)) { return round($v, 4); }
    return is_array($v) ? array_map('rt_arredondar', $v) : $v;
}

/** A família de sanção, para o score "sem sanção": os fatores que existem por causa de uma sanção. */
const RT_SANCAO = ['sancao_vigente', 'sancao_outro_ente', 'sancao_anterior', 'condenada_lei_12846', 'socio_sancionado', 'sucede_sancionada'];

/** Pontos e nível de uma empresa a partir dos fatores achados (antes de agrupar), com ou sem a família de sanção. */
function rt_pontuar(array $fatores, bool $semSancao): array
{
    $q = Empresas::fatoresQueContam(array_fill_keys(array_diff($fatores, $semSancao ? RT_SANCAO : []), ''));
    $pontos = Empresas::pontuar($q);
    return [$pontos, Empresas::nivel($pontos, $q, 'empresa')];
}

/** Sanção estadual grave (R1): suspensão, impedimento ou inidoneidade no enquadramento. Multa e advertência ficam só no R2. */
function rt_grave(?string $enquadramento): bool
{
    return preg_match('/suspens|impediment|inidone|proibi/', Empresas::semAcento((string)$enquadramento)) === 1;
}

/** Texto de motivo/fundamentação com cara de fraude (R5): conluio, frustrar licitação, falsificação, inidoneidade, improbidade, Lei 12.846, cartel. */
const RT_FRAUDE = '/fraud|conlui|frustr|falsific|inidone|improbidade|12\.?846|cartel|combina/';
/** Motivo do SIGA que mistura inexecução com fraude (110 registros em 09/12/2026): fora do R5, só no R5b. */
const RT_MOTIVO_MISTO = 'falha ou fraude na execucao do contrato';

function rt_fraude(?string $texto): bool
{
    return preg_match(RT_FRAUDE, Empresas::semAcento((string)$texto)) === 1;
}

/**
 * Dispositivo legal (fundamentação do CEIS/CNEP, sem acento e minúscula) que descreve fraude, e não inexecução: Lei 12.846 (qualquer artigo),
 * Lei 8.429, Lei 14.133 art. 155 VIII a XII, Lei 8.666 art. 88 II e III. O texto da Lei 10.520 art. 7º e da 8.666 art. 87 descreve inexecução
 * e só cita "fraudar"; a categoria "declaração de inidoneidade" é o tipo da pena. Por isso a regex olha o início da fundamentação, nunca a categoria.
 */
const RT_DISPOSITIVO_FRAUDE = '/^(?:lei 12846|lei 8429|lei 14133 - art\. 155, (?:viii|ix|x|xi|xii)\b|lei 8666 - art\. 88, (?:ii|iii)\b)/';

function rt_fraude_dispositivo(?string $fundamentacao): bool
{
    return preg_match(RT_DISPOSITIVO_FRAUDE, trim(Empresas::semAcento((string)$fundamentacao))) === 1;
}

/**
 * Eventos de fraude na janela (T, $fim], por fonte, cada um raiz => true. a: sanção estadual com motivo de fraude (só o motivo: o enquadramento
 * é o tipo da pena, "inidoneidade", e trazia casos de inexecução; menos o motivo misto); b: processo de responsabilização do Diário que não foi
 * arquivado ou absolvido; d: CEIS/CNEP com dispositivo legal de fraude (a fonte perde as vencidas); misto: só o motivo misto (R5b).
 * A fonte c (CGU-PJ) foi descartada em 09/12/2026: a coluna Entidade é o órgão público que conduz o processo, não a empresa.
 */
function rt_eventos_r5(string $corte, string $fim): array
{
    $e = ['a' => [], 'b' => [], 'd' => [], 'misto' => []];
    foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, motivo, COALESCE(efetivacao, inicio) AS quando FROM siga_sancao') as $s) {
        if (!$s['quando'] || $s['quando'] <= $corte || $s['quando'] > $fim) { continue; }
        if (trim(Empresas::semAcento((string)$s['motivo'])) === RT_MOTIVO_MISTO) { $e['misto'][$s['raiz']] = true; }
        elseif (rt_fraude($s['motivo'])) { $e['a'][$s['raiz']] = true; }
    }
    foreach (Banco::todos("SELECT raiz, fase FROM responsabilizacao_pj WHERE fonte = 'doerj' AND data_fase > ? AND data_fase <= ?", [$corte, $fim]) as $x) {
        if ($x['raiz'] !== null && preg_match('/arquiv|absolv/', Empresas::semAcento((string)$x['fase'])) !== 1) { $e['b'][$x['raiz']] = true; }
    }
    foreach (Banco::todos("SELECT DISTINCT LEFT(cnpj, 8) AS raiz, fundamentacao FROM sancao_federal WHERE tipo_pessoa = 'J' AND cnpj IS NOT NULL AND inicio > ? AND inicio <= ?", [$corte, $fim]) as $s) {
        if (rt_fraude_dispositivo($s['fundamentacao'])) { $e['d'][$s['raiz']] = true; }
    }
    return $e;
}

/**
 * Universo, rótulos e comparações de um corte T (o que rt_corte e rt_matriz têm em comum): raízes com contrato nos 3 anos antes de T, rótulos R1, R2,
 * R3, R5 e R5b na janela depois de T, valor e número de contratos até T e a faixa de volume. Só em memória, por raiz.
 */
function rt_base(string $corte, int $janela): array
{
    $fim = date('Y-m-d', strtotime("$corte +$janela months -1 day"));   // 2024-01-01 + 24 meses termina em 31/12/2025
    $ini = date('Y-m-d', strtotime("$corte -3 years"));
    $valido = " AND data_contratacao IS NOT NULL AND (status IS NULL OR status NOT IN ('Cancelado', 'Rejeitado'))";
    // Universo: contrato assinado nos 3 anos antes de T; sem ente público (natureza 1xxx) nem empresa que abriu depois de T; sem sanção estadual vigente em T.
    $universo = [];
    foreach (Banco::todos("SELECT DISTINCT LEFT(cnpj, 8) AS raiz FROM siga_contrato WHERE cnpj REGEXP '^[0-9]{14}\$' AND data_contratacao > ? AND data_contratacao <= ?" . $valido, [$ini, $corte]) as $x) {
        $universo[$x['raiz']] = true;
    }
    $n0 = count($universo);
    foreach (Banco::todos('SELECT raiz, natureza, abertura FROM empresa_receita') as $r) {
        if (isset($universo[$r['raiz']]) && (Empresas::ehAdministracaoPublica($r['natureza'] !== null ? (string)$r['natureza'] : null) || ($r['abertura'] && $r['abertura'] > $corte))) { unset($universo[$r['raiz']]); }
    }
    $r1 = $r2 = [];
    foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, enquadramento, status, fim, COALESCE(efetivacao, inicio) AS quando FROM siga_sancao') as $s) {
        if (!$s['quando']) { continue; }
        if ($s['quando'] <= $corte) {
            if (Empresas::sancaoVigente($s, $corte)) { unset($universo[$s['raiz']]); }
        } elseif ($s['quando'] <= $fim) {
            $r2[$s['raiz']] = true;
            if (rt_grave($s['enquadramento'])) { $r1[$s['raiz']] = true; }
        }
    }
    $r3 = [];
    foreach (Banco::todos("SELECT DISTINCT LEFT(cnpj, 8) AS raiz FROM sancao_federal WHERE tipo_pessoa = 'J' AND inicio > ? AND inicio <= ?", [$corte, $fim]) as $s) { $r3[$s['raiz']] = true; }
    $rotulos = ['R1' => [], 'R2' => [], 'R3' => [], 'R5' => []];
    $ev5 = rt_eventos_r5($corte, $fim);
    $r5b = [];
    foreach ($universo as $raiz => $_) {
        $rotulos['R1'][$raiz] = isset($r1[$raiz]) ? 1 : 0;
        $rotulos['R2'][$raiz] = isset($r2[$raiz]) ? 1 : 0;
        $rotulos['R3'][$raiz] = isset($r3[$raiz]) ? 1 : 0;
        $rotulos['R5'][$raiz] = (isset($ev5['a'][$raiz]) || isset($ev5['b'][$raiz]) || isset($ev5['c'][$raiz]) || isset($ev5['d'][$raiz])) ? 1 : 0;
        $r5b[$raiz] = ($rotulos['R5'][$raiz] || isset($ev5['misto'][$raiz])) ? 1 : 0;
    }
    // Comparações: valor contratado e número de contratos até T (toda a história, não só os 3 anos).
    $valor = $nContratos = [];
    foreach (Banco::todos("SELECT LEFT(cnpj, 8) AS raiz, SUM(valor_total) AS v, COUNT(*) AS n FROM siga_contrato WHERE cnpj REGEXP '^[0-9]{14}\$' AND data_contratacao <= ?" . $valido . ' GROUP BY LEFT(cnpj, 8)', [$corte]) as $x) {
        if (isset($universo[$x['raiz']])) { $valor[$x['raiz']] = (float)$x['v']; $nContratos[$x['raiz']] = (int)$x['n']; }
    }
    foreach ($universo as $raiz => $_) { $valor[$raiz] ??= 0.0; $nContratos[$raiz] ??= 0; }
    $faixa = array_map('rt_faixa', $nContratos);

    return compact('fim', 'n0', 'universo', 'rotulos', 'ev5', 'r5b', 'valor', 'nContratos', 'faixa');
}

/** Tudo de um corte T: universo, rótulos, quatro scores e as comparações. Só agregados. */
function rt_corte(string $corte, int $janela): array
{
    ['fim' => $fim, 'n0' => $n0, 'universo' => $universo, 'rotulos' => $rotulos, 'ev5' => $ev5, 'r5b' => $r5b, 'valor' => $valor, 'nContratos' => $nContratos, 'faixa' => $faixa] = rt_base($corte, $janela);
    $saida = ['corte' => $corte, 'janela_meses' => $janela, 'janela_fim' => $fim, 'universo' => ['n' => count($universo), 'antes_dos_filtros' => $n0],
        'rotulos' => [], 'scores' => [], 'comparacoes' => [], 'por_fator' => []];
    foreach ($rotulos as $nome => $y) { $saida['rotulos'][$nome] = ['positivos' => array_sum($y), 'taxa_base' => count($y) ? array_sum($y) / count($y) : null]; }
    // R5 por fonte (a: sanção estadual, b: Diário, d: CEIS/CNEP), só raízes do universo; um positivo pode estar em mais de uma fonte.
    $saida['rotulos']['R5']['por_fonte'] = array_map(static fn($f) => count(array_intersect_key($f, $universo)), ['a' => $ev5['a'], 'b' => $ev5['b'], 'd' => $ev5['d']]);
    $saida['rotulos']['R5']['fonte_d_perde_as_vencidas'] = true;   // CEIS/CNEP: a CGU tira as sanções vencidas, então d é piso e subestima os cortes antigos
    $saida['rotulos']['R5b'] = ['positivos' => array_sum($r5b), 'taxa_base' => count($r5b) ? array_sum($r5b) / count($r5b) : null,
        'definicao' => 'R5 mais o motivo "Falha ou fraude na execução do contrato" do SIGA (mistura inexecução); só contagem e AUC'];
    $saida['rotulos']['R5b']['por_fonte'] = ['misto' => count(array_intersect_key($ev5['misto'], $universo))];
    foreach ($rotulos as $nome => $y) {
        $saida['comparacoes']['materialidade'][$nome] = rt_medir($valor, $y);
        $saida['comparacoes']['n_contratos'][$nome] = rt_medir($nContratos, $y);
        $saida['comparacoes']['acaso'][$nome] = ['taxa_base' => $saida['rotulos'][$nome]['taxa_base']];
    }
    $saida['faixas_volume'] = [];
    foreach (RT_FAIXAS as $fx) {
        $g = array_keys(array_filter($faixa, static fn($f) => $f === $fx));
        $saida['faixas_volume'][$fx] = ['n' => count($g), 'R1' => array_sum(array_map(static fn($r) => $rotulos['R1'][$r], $g)), 'R2' => array_sum(array_map(static fn($r) => $rotulos['R2'][$r], $g)), 'R5' => array_sum(array_map(static fn($r) => $rotulos['R5'][$r], $g))];
    }
    foreach (['R1', 'R2', 'R5'] as $nome) { $saida['auc_dentro_das_faixas']['materialidade'][$nome] = rt_auc_faixas($valor, $rotulos[$nome], $faixa); }
    $saida['comparacoes']['materialidade']['R5b'] = ['auc' => rt_auc($valor, $r5b)];
    $saida['comparacoes']['n_contratos']['R5b'] = ['auc' => rt_auc($nContratos, $r5b)];
    foreach (['estrito' => true, 'completo' => false] as $modo => $estrito) {
        $itens = array_column(Empresas::comCorte($corte, $estrito, static fn () => Empresas::riscos())['itens'], null, 'raiz');
        $brutos = [];
        foreach ($universo as $raiz => $_) { $brutos[$raiz] = array_keys($itens[$raiz]['brutos'] ?? []); }
        foreach (['com_sancao' => false, 'sem_sancao' => true] as $fam => $tira) {
            $pontos = $niveis = [];
            foreach ($universo as $raiz => $_) {
                [$pontos[$raiz], $niveis[$raiz]] = rt_pontuar($brutos[$raiz], $tira);
            }
            foreach ($rotulos as $nome => $y) { $saida['scores'][$modo . '_' . $fam][$nome] = rt_medir($pontos, $y, $niveis); }
            $saida['scores'][$modo . '_' . $fam]['R5b'] = ['auc' => rt_auc($pontos, $r5b)];
            foreach (['R1', 'R2', 'R5'] as $nome) {
                $saida['auc_dentro_das_faixas'][$modo . '_' . $fam][$nome] = rt_auc_faixas($pontos, $rotulos[$nome], $faixa);
                $saida['combinado'][$modo . '_' . $fam][$nome] = ['auc' => rt_combinado($pontos, $nContratos, $rotulos[$nome], $faixa)];
            }
        }
        foreach (['R1', 'R2', 'R5'] as $nome) { $saida['estratificado'][$modo][$nome] = rt_estratificar($brutos, $rotulos[$nome], $faixa); }
        foreach ($rotulos as $nome => $y) { $saida['por_fator'][$modo][$nome] = rt_por_fator($brutos, $y); }
        unset($itens);
    }
    $saida['avisos'] = ['R3 é viciado para cortes antigos: a CGU tira do cadastro as sanções vencidas (385 iniciadas em 2018 contra 7.037 em 2026 na base); leia como piso.',
        'Rótulos medem punição, não fraude; todos são piso. Fatores de peso 0 de empresa sem pontos não aparecem na tabela por fator (riscos() não lista essa empresa).',
        'O modo completo traz a foto atual da Receita (capital, sócios, vínculos, servidores): ganho dele sobre o estrito é suspeito de vazamento.',
        'R5 (fraude) junta: a) sanção estadual com o MOTIVO de fraude (o enquadramento é o tipo da pena e não conta; menos "Falha ou fraude na execução do contrato"), b) processos de responsabilização do Diário não arquivados, d) CEIS/CNEP cujo dispositivo legal (início da fundamentação) é de fraude: Lei 12.846, Lei 8.429, Lei 14.133 art. 155 VIII a XII, Lei 8.666 art. 88 II e III (perde as vencidas). O CGU-PJ foi descartado: a coluna Entidade é o órgão público, não a empresa. Poucos positivos por janela: intervalos largos; o resultado diz se há sinal, não quanto. docs/indicios/fontes-rotulo-fraude.md.',
        'Família de sanção removida em "sem_sancao": ' . implode(', ', RT_SANCAO) . '.'];
    return rt_arredondar($saida);
}

/**
 * Matriz por empresa para o modelo (tools/modelo_retroativo.py): raiz => linha, uma por empresa do universo. A linha não leva raiz, CNPJ nem nome;
 * quem imprime (--matriz) descarta a chave. f: todos os fatores de PESOS (0/1), antes do agrupamento, no modo completo; f_estrito: o mesmo no estrito
 * (sem a foto atual da Receita). Pontos: a soma da fila sobre esses fatores, com e sem a família de sanção, nos dois modos. Só roda no servidor e não sai dele.
 */
function rt_matriz(string $corte, int $janela): array
{
    ['universo' => $universo, 'rotulos' => $rotulos, 'valor' => $valor, 'nContratos' => $nContratos, 'faixa' => $faixa] = rt_base($corte, $janela);
    $brutos = [];
    foreach (['estrito' => true, 'completo' => false] as $modo => $estrito) {
        $itens = array_column(Empresas::comCorte($corte, $estrito, static fn () => Empresas::riscos())['itens'], null, 'raiz');
        foreach ($universo as $raiz => $_) { $brutos[$modo][$raiz] = array_keys($itens[$raiz]['brutos'] ?? []); }
        unset($itens);
    }
    $todos = array_keys(Empresas::PESOS);
    $flags = static fn(array $achados): array => array_map(static fn($f) => in_array($f, $achados, true) ? 1 : 0, array_combine($todos, $todos));
    $linhas = [];
    ksort($universo);
    foreach ($universo as $raiz => $_) {
        $linhas[$raiz] = ['corte' => $corte, 'faixa' => $faixa[$raiz], 'n_contratos' => $nContratos[$raiz], 'valor' => round($valor[$raiz], 2),
            'pontos_fila_completo_sem_sancao' => rt_pontuar($brutos['completo'][$raiz], true)[0],
            'pontos_fila_completo_com_sancao' => rt_pontuar($brutos['completo'][$raiz], false)[0],
            'pontos_fila_estrito_sem_sancao' => rt_pontuar($brutos['estrito'][$raiz], true)[0],
            'pontos_fila_estrito_com_sancao' => rt_pontuar($brutos['estrito'][$raiz], false)[0],
            'f' => $flags($brutos['completo'][$raiz]), 'f_estrito' => $flags($brutos['estrito'][$raiz]),
            'R1' => $rotulos['R1'][$raiz], 'R5' => $rotulos['R5'][$raiz]];
    }
    return $linhas;
}

/** Valor decimal em string ("123.45", "100.1") para centavos inteiros, sem float. */
function rt_centavos(string $v): int
{
    [$i, $d] = array_pad(explode('.', trim($v), 2), 2, '');
    return (int)$i * 100 + (int)substr(str_pad($d, 2, '0'), 0, 2);
}

/** Raízes com proposta igual e isolada num único lote. $forn: lista de ['fornecedor','raiz','valor'] (um lote). Regras em docs/fluxos/18-medicoes.md, "Piloto dos lances do SIGA". */
function rt_iguais_lote(array $forn): array
{
    $por = [];   // fornecedor => [raiz, centavos]: repetido fica com o menor valor
    foreach ($forn as $l) {
        $c = rt_centavos((string)$l['valor']);
        if (!isset($por[$l['fornecedor']]) || $c < $por[$l['fornecedor']][1]) { $por[$l['fornecedor']] = [$l['raiz'], $c]; }
    }
    if (count($por) < 3) { return []; }
    $grupos = [];
    foreach ($por as $nome => [$raiz, $c]) { $grupos[$c][] = $raiz; }
    $achadas = [];
    foreach ($grupos as $v => $raizes) {
        if ($v <= 0 || count($raizes) !== 2 || $raizes[0] === null || $raizes[1] === null || $raizes[0] === $raizes[1]) { continue; }
        $isolada = true;
        foreach ($por as [, $w]) { if ($w !== $v && abs($w - $v) * 50 <= $v) { $isolada = false; break; } }   // |w-v| > 2% de v
        if ($isolada) { $achadas[$raizes[0]] = true; $achadas[$raizes[1]] = true; }
    }
    return array_keys($achadas);
}

/** raiz => número de lotes distintos (id_lic + lote) em que ela teve proposta igual e isolada. $linhas: ['id_lic','lote','fornecedor','raiz','valor'], fase 'proposta'. */
function rt_iguais_isoladas(array $linhas): array
{
    $lotes = [];
    foreach ($linhas as $l) { $lotes[$l['id_lic'] . '|' . $l['lote']][] = $l; }
    $n = [];
    foreach ($lotes as $lote) { foreach (rt_iguais_lote($lote) as $raiz) { $n[$raiz] = ($n[$raiz] ?? 0) + 1; } }
    return $n;
}

/**
 * Propostas das licitações com COALESCE(abertura, publicacao) < $corte, em fluxo: blocos de id_lic ordenados, um lote por vez na memória.
 * 'iguais': rt_iguais_isoladas; 'cobertas': raiz => true para quem fez proposta nessas licitações;
 * 'lotes': raiz => número de lotes distintos (id_lic|lote) em que fez proposta (cada lote conta uma vez por raiz).
 */
function rt_lances(string $corte): array
{
    $ids = array_column(Banco::todos('SELECT id FROM siga_licitacao WHERE COALESCE(abertura, publicacao) < ? ORDER BY id', [$corte]), 'id');
    $iguais = $cobertas = $lotes = [];
    foreach (array_chunk($ids, 500) as $bloco) {
        $q = implode(',', array_fill(0, count($bloco), '?'));
        $lote = []; $chave = null; $vistos = [];   // $vistos: raiz => true no lote corrente
        $fecha = static function () use (&$lote, &$iguais, &$lotes, &$vistos) { foreach (rt_iguais_lote($lote) as $r) { $iguais[$r] = ($iguais[$r] ?? 0) + 1; } foreach ($vistos as $r => $_) { $lotes[$r] = ($lotes[$r] ?? 0) + 1; } $lote = []; $vistos = []; };
        foreach (Banco::todos("SELECT id_lic, lote, fornecedor, raiz, valor FROM siga_lance WHERE fase = 'proposta' AND id_lic IN ($q) ORDER BY id_lic, lote", $bloco) as $l) {
            $k = $l['id_lic'] . '|' . $l['lote'];
            if ($k !== $chave) { $fecha(); $chave = $k; }
            if ($l['raiz'] !== null) { $cobertas[$l['raiz']] = true; $vistos[$l['raiz']] = true; }
            $lote[] = $l;
        }
        $fecha();
    }
    return ['iguais' => $iguais, 'cobertas' => $cobertas, 'lotes' => $lotes];
}

/** Um corte do modo --lances: o universo restrito às raízes que fizeram proposta antes de T, o fator "igual e isolada" e a estratificação por faixa. */
function rt_lances_corte(string $corte, int $janela): array
{
    ['universo' => $universo, 'rotulos' => $rotulos, 'faixa' => $faixa] = rt_base($corte, $janela);
    $l = rt_lances($corte);
    $cob = array_intersect_key($universo, $l['cobertas']);
    $fatores = [];
    foreach ($cob as $r => $_) {
        $n = $l['iguais'][$r] ?? 0;
        $fatores[$r] = array_merge($n >= 1 ? ['igual_isolada'] : [], $n >= 2 ? ['igual_isolada_2'] : []);
    }
    $fl = [];   // raiz => faixa de lotes disputados
    foreach ($cob as $r => $_) { $fl[$r] = rt_faixa_lotes($l['lotes'][$r] ?? 0); }
    $saida = ['corte' => $corte, 'universo_total' => count($universo), 'cobertas' => count($cob),
        'com_fator' => ['igual_isolada' => count(array_filter($fatores, static fn($f) => $f)), 'igual_isolada_2' => count(array_filter($fatores, static fn($f) => count($f) > 1))],
        'positivos' => [], 'estratificado' => []];
    $cruzado = [];   // as 25 chaves volume|lotes
    foreach (RT_FAIXAS as $a) { foreach (RT_FAIXAS_LOTES as $b) { $cruzado[] = $a . '|' . $b; } }
    foreach (['R1', 'R2', 'R5'] as $nome) {
        $y = array_intersect_key($rotulos[$nome], $cob);
        $saida['positivos'][$nome] = array_sum($y);
        $saida['estratificado']['lances'][$nome] = rt_estratificar($fatores, $y, $faixa);
        $volLotes = []; foreach ($cob as $r => $_) { $volLotes[$r] = $faixa[$r] . '|' . $fl[$r]; }
        $saida['estratificado']['lances_lotes'][$nome] = rt_estratificar($fatores, $y, $volLotes, $cruzado);
        $saida['estratificado']['lances_so_lotes'][$nome] = rt_estratificar($fatores, $y, $fl, RT_FAIXAS_LOTES);
    }
    foreach (RT_FAIXAS_LOTES as $fx) {   // só agregados: empresas cobertas, com o fator e positivos por faixa de lotes
        $g = array_keys(array_filter($fl, static fn($x) => $x === $fx));
        $saida['faixas_lotes'][$fx] = ['n' => count($g), 'com_igual_isolada' => count(array_filter($g, static fn($r) => !empty($fatores[$r])))];
        foreach (['R1', 'R2', 'R5'] as $nome) { $saida['faixas_lotes'][$fx]['positivos'][$nome] = array_sum(array_intersect_key($rotulos[$nome], array_flip($g))); }
    }
    return rt_arredondar($saida);
}

/** Licitações com lances coletados (situacao 'ok') por ano de COALESCE(abertura, publicacao). */
function rt_lances_cobertura(): array
{
    $c = [];
    foreach (Banco::todos("SELECT YEAR(COALESCE(l.abertura, l.publicacao)) AS ano, COUNT(*) AS n FROM siga_lance_coleta c JOIN siga_licitacao l ON l.id = c.id_lic WHERE c.situacao = 'ok' GROUP BY YEAR(COALESCE(l.abertura, l.publicacao)) ORDER BY ano") as $x) { $c[(string)$x['ano']] = (int)$x['n']; }
    return $c;
}

/** Qualificação de quem manda na empresa (administrador, diretor, presidente, titular, empresário, gerente), sem acento nem caixa. */
function rt_qualificacao_admin(?string $q): bool
{
    return preg_match('/administrador|diretor|presidente|titular|empresario|gerente/', Empresas::semAcento((string)$q)) === 1;
}

/**
 * Lógica pura do modo --socios, sem banco. $socios: lista de ['raiz','nome' (normalizado),'cpf' (mascarado),'qualificacao','entrada' (data)]: só entra quem tem
 * entrada <= $corte, nome e cpf não vazios (a pessoa é o par nome+cpf; homônimo com outro cpf não liga). $sancoes: raiz => lista de ['data','grave'];
 * conta a de data <= $corte. $abertura: raiz => data de abertura. Devolve raiz do $universo => fatores: socio_punida, socio_punida_grave, socio_punida_admin
 * (a pessoa é administradora em A) e sucessora_socio (A abriu depois da primeira sanção de B, e até $corte). B é outra raiz que partilha a pessoa em $corte.
 */
function rt_socios_fatores(array $socios, array $sancoes, array $abertura, array $universo, string $corte): array
{
    $punida = [];   // raiz B => [data da primeira sanção até T, alguma grave]
    foreach ($sancoes as $raiz => $lista) {
        foreach ($lista as $s) {
            if (!$s['data'] || $s['data'] > $corte) { continue; }
            $p = $punida[$raiz] ?? [$s['data'], false];
            $punida[$raiz] = [min($p[0], $s['data']), $p[1] || $s['grave']];
        }
    }
    $pessoas = [];   // "nome|cpf" => raiz => administradora?
    foreach ($socios as $s) {
        if ($s['entrada'] === null || $s['entrada'] > $corte || (string)$s['nome'] === '' || (string)$s['cpf'] === '') { continue; }
        $k = $s['nome'] . '|' . $s['cpf'];
        $pessoas[$k][$s['raiz']] = ($pessoas[$k][$s['raiz']] ?? false) || rt_qualificacao_admin($s['qualificacao']);
    }
    $f = [];
    foreach ($pessoas as $raizes) {
        if (count($raizes) < 2) { continue; }
        foreach ($raizes as $a => $admin) {
            if (!isset($universo[$a])) { continue; }
            foreach ($raizes as $b => $_) {
                if ($b === $a || !isset($punida[$b])) { continue; }
                $f[$a]['socio_punida'] = true;
                if ($punida[$b][1]) { $f[$a]['socio_punida_grave'] = true; }
                if ($admin) { $f[$a]['socio_punida_admin'] = true; }
                if (!empty($abertura[$a]) && $abertura[$a] > $punida[$b][0] && $abertura[$a] <= $corte) { $f[$a]['sucessora_socio'] = true; }
            }
        }
    }
    return array_map('array_keys', $f);
}

/**
 * Placebo de grupo (docs/fluxos/18-medicoes.md): mesmas regras de pessoa e data de rt_socios_fatores. Para cada raiz A do $universo:
 * 'grupo' = nº de OUTRAS raízes distintas que partilham com A alguma pessoa em $corte; 'punida' = alguma dessas raízes tem sanção com data <= $corte.
 */
function rt_socios_grupo(array $socios, array $sancoes, array $universo, string $corte): array
{
    $punida = [];
    foreach ($sancoes as $raiz => $lista) {
        foreach ($lista as $s) { if ($s['data'] && $s['data'] <= $corte) { $punida[$raiz] = true; } }
    }
    $pessoas = [];   // "nome|cpf" => raiz => true
    foreach ($socios as $s) {
        if ($s['entrada'] === null || $s['entrada'] > $corte || (string)$s['nome'] === '' || (string)$s['cpf'] === '') { continue; }
        $pessoas[$s['nome'] . '|' . $s['cpf']][$s['raiz']] = true;
    }
    $viz = [];   // raiz A => outra raiz => true
    foreach ($pessoas as $raizes) {
        if (count($raizes) < 2) { continue; }
        foreach ($raizes as $a => $_) {
            if (!isset($universo[$a])) { continue; }
            foreach ($raizes as $b => $__) { if ($b !== $a) { $viz[$a][$b] = true; } }
        }
    }
    $g = [];
    foreach ($universo as $a => $_) {
        $v = $viz[$a] ?? [];
        $g[$a] = ['grupo' => count($v), 'punida' => (bool)array_intersect_key($v, $punida)];
    }
    return $g;
}

/** Faixa do tamanho do grupo (teste P e G do placebo). */
function rt_faixa_grupo(int $n): string
{
    return $n <= 0 ? '0' : ($n === 1 ? '1' : ($n <= 4 ? '2-4' : '5+'));
}

/** Só os dígitos de um número de processo ('' se não houver). */
function rt_processo_digitos(?string $p): string
{
    return preg_replace('/\D+/', '', (string)$p);
}

/** Qualificação de dono (mesmo critério de Empresas::donoNasDuas, que só lê o texto do vínculo): sócio, titular ou empresário, e não procurador nem representante. */
function rt_qualificacao_dono(?string $q): bool
{
    return preg_match('/s[óo]ci|titular|empres[áa]ri/iu', (string)$q) === 1 && preg_match('/procurador|representante/iu', (string)$q) !== 1;
}

/**
 * Pares A-B do desenho das variantes restritas (docs/fluxos/18-medicoes.md). Mesmas regras de pessoa e data de rt_socios_fatores: A do $universo, B outra raiz
 * com a mesma pessoa (nome+cpf, entrada <= $corte) e punida (sanção com data <= $corte). $saidas: lista de ['raiz','nome','cpf','data'].
 * Cada par (uma pessoa em comum): a, b, v1 (a pessoa estava em B numa data de sanção de B: menor entrada <= data, sem saída registrada de B antes dela, e sem saída registrada de A até $corte), adq (entrou em B
 * depois da primeira sanção), v3 (qualificação de dono em A e em B), v4 (B tem sanção estadual), saida (a pessoa tem saída de B até $corte), procs (processos de B, só dígitos).
 */
function rt_socios_pares(array $socios, array $saidas, array $sancoes, array $universo, string $corte): array
{
    $sanB = []; $procs = []; $primeira = [];
    foreach ($sancoes as $raiz => $lista) {
        foreach ($lista as $s) {
            if (!$s['data'] || $s['data'] > $corte) { continue; }
            $sanB[$raiz][] = $s;
            $primeira[$raiz] = isset($primeira[$raiz]) ? min($primeira[$raiz], $s['data']) : $s['data'];
            $d = rt_processo_digitos($s['processo'] ?? null);
            if ($d !== '') { $procs[$raiz][$d] = true; }
        }
    }
    $pessoas = [];   // "nome|cpf" => raiz => [menor entrada, dono?]
    foreach ($socios as $s) {
        if ($s['entrada'] === null || $s['entrada'] > $corte || (string)$s['nome'] === '' || (string)$s['cpf'] === '') { continue; }
        $k = $s['nome'] . '|' . $s['cpf'];
        $p = $pessoas[$k][$s['raiz']] ?? [$s['entrada'], false];
        $pessoas[$k][$s['raiz']] = [min($p[0], $s['entrada']), $p[1] || rt_qualificacao_dono($s['qualificacao'])];
    }
    $sai = [];   // "nome|cpf" => raiz => datas de saída <= T
    foreach ($saidas as $s) {
        if (empty($s['data']) || $s['data'] > $corte || (string)$s['nome'] === '' || (string)$s['cpf'] === '') { continue; }
        $sai[$s['nome'] . '|' . $s['cpf']][$s['raiz']][] = $s['data'];
    }
    $pares = [];
    foreach ($pessoas as $k => $raizes) {
        if (count($raizes) < 2) { continue; }
        foreach ($raizes as $a => [$entA, $donoA]) {
            if (!isset($universo[$a])) { continue; }
            foreach ($raizes as $b => [$entB, $donoB]) {
                if ($b === $a || !isset($sanB[$b])) { continue; }
                $datasSaida = $sai[$k][$b] ?? [];
                $v1 = false;
                foreach (isset($sai[$k][$a]) ? [] : $sanB[$b] as $s) {   // saída da pessoa de A até T: não está mais em A no corte, desfaz V1
                    if ($entB <= $s['data'] && !array_filter($datasSaida, static fn($d) => $d < $s['data'])) { $v1 = true; break; }
                }
                $pares[] = ['a' => $a, 'b' => $b, 'v1' => $v1, 'adq' => $entB > $primeira[$b], 'v3' => $donoA && $donoB,
                    'v4' => (bool)array_filter($sanB[$b], static fn($s) => ($s['origem'] ?? '') === 'estadual'), 'saida' => (bool)$datasSaida, 'procs' => $procs[$b] ?? []];
            }
        }
    }
    return $pares;
}

/** V2: raízes A que recebem, na janela, sanção estadual com o mesmo número de processo (só dígitos) de alguma B ligada a elas. $janelaProc: raiz => [dígitos => true]. */
function rt_socios_excluidas_v2(array $pares, array $janelaProc): array
{
    $ex = [];
    foreach ($pares as $p) {
        if (isset($ex[$p['a']]) || empty($janelaProc[$p['a']])) { continue; }
        if (array_intersect_key($janelaProc[$p['a']], $p['procs'])) { $ex[$p['a']] = true; }
    }
    return $ex;
}

/**
 * Variantes satisfeitas por raiz A do $universo: 'v1_sobreposicao', 'v3_dono_nas_duas', 'v4_so_estadual', 'v5_restrita' (V1 e V3 e não excluída por V2) e 'adquirente'
 * (só contagem). V1, V3, V4 e adquirente valem por A (alguma B); a V5 é a interseção em A, não no mesmo par. $pares: resultado de rt_socios_pares, se já calculado.
 */
function rt_socios_variantes(array $socios, array $saidas, array $sancoes, array $janelaProc, array $universo, string $corte, ?array $pares = null): array
{
    $pares ??= rt_socios_pares($socios, $saidas, $sancoes, $universo, $corte);
    $ex = rt_socios_excluidas_v2($pares, $janelaProc);
    $tem = [];
    foreach ($pares as $p) {
        foreach (['v1' => 'v1_sobreposicao', 'v3' => 'v3_dono_nas_duas', 'v4' => 'v4_so_estadual', 'adq' => 'adquirente'] as $c => $nome) {
            if ($p[$c]) { $tem[$p['a']][$nome] = true; }
        }
        // V5 por registro: a MESMA pessoa estava na MESMA B na punição (V1) e é dona em A e em B (V3); e A não foi excluída por V2.
        if ($p['v1'] && $p['v3'] && !isset($ex[$p['a']])) { $tem[$p['a']]['v5_restrita'] = true; }
    }
    // Só adquirente (desenho de 11/12): ligação de adquirente e nenhuma V1 em A, para separar quem assumiu a punida de quem estava nela.
    foreach ($tem as $a => $v) { if (isset($v['adquirente']) && !isset($v['v1_sobreposicao'])) { $tem[$a]['so_adquirente'] = true; } }
    return array_map('array_keys', $tem);
}

/** Cobertura: pares A-B distintos (pessoa comum, B punida até T) e quantos têm saída de B registrada para alguma pessoa em comum. */
function rt_socios_cobertura(array $pares): array
{
    $l = [];
    foreach ($pares as $p) { $k = $p['a'] . '|' . $p['b']; $l[$k] = ($l[$k] ?? false) || $p['saida']; }
    return ['ligacoes' => count($l), 'com_saida_registrada' => count(array_filter($l))];
}

/**
 * Estratificação das variantes. $variantes: raiz => nomes (rt_socios_variantes); $fatores: raiz => fatores de rt_socios_fatores (para 'sem_extensao' = socio_punida
 * menos as excluídas); $excluidas: raiz => true (V2), que saem do $y de 'sem_extensao' e 'v5_restrita'; $y, $faixa, $estratos como em rt_estratificar.
 */
function rt_socios_estratos_variantes(array $variantes, array $fatores, array $excluidas, array $y, array $faixa, array $estratos = RT_FAIXAS): array
{
    $yEx = array_diff_key($y, $excluidas);
    $porFator = ['v1_sobreposicao' => $y, 'sem_extensao' => $yEx, 'v3_dono_nas_duas' => $y, 'v4_so_estadual' => $y, 'v5_restrita' => $yEx, 'adquirente' => $y, 'so_adquirente' => $y];
    $saida = [];
    foreach ($porFator as $f => $yf) {
        $fat = [];
        foreach ($yf as $r => $_) {
            if ($f === 'sem_extensao' ? in_array('socio_punida', $fatores[$r] ?? [], true) : in_array($f, $variantes[$r] ?? [], true)) { $fat[$r] = [$f]; }
        }
        $saida += rt_estratificar($fat, $yf, $faixa, $estratos);
    }
    return $saida;
}

/** Saídas de sócio (evento socio_saida) com data <= $corte: lista de ['raiz','nome','cpf','data'], a pessoa normalizada como nas entradas. */
function rt_socios_saidas(string $corte): array
{
    $saidas = [];
    foreach (Banco::todos("SELECT raiz, pessoa, cpf_mascarado AS cpf, COALESCE(data, data_min) AS data FROM empresa_evento WHERE tipo = 'socio_saida' AND COALESCE(data, data_min) <= ?", [$corte]) as $e) {
        $saidas[] = ['raiz' => $e['raiz'], 'nome' => Empresas::nomePessoa((string)$e['pessoa']), 'cpf' => $e['cpf'], 'data' => $e['data']];
    }
    return $saidas;
}

/** Sanções estaduais com data em ($corte, $fim] e processo (só dígitos) preenchido: raiz => [dígitos => true]. */
function rt_socios_janela(string $corte, string $fim): array
{
    $j = [];
    foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, processo FROM siga_sancao WHERE COALESCE(efetivacao, inicio) > ? AND COALESCE(efetivacao, inicio) <= ?', [$corte, $fim]) as $s) {
        $d = rt_processo_digitos($s['processo']);
        if ($d !== '') { $j[$s['raiz']][$d] = true; }
    }
    return $j;
}

/** Carrega, uma vez por corte e com consultas agregadas, os sócios (foto com entrada, mais eventos de entrada), as sanções até T e as aberturas. */
function rt_socios_carregar(string $corte): array
{
    $socios = [];
    foreach (Banco::todos('SELECT raiz, nome_normalizado AS nome, cpf_mascarado AS cpf, qualificacao, entrada FROM empresa_socio WHERE entrada <= ?', [$corte]) as $s) { $socios[] = $s; }
    foreach (Banco::todos("SELECT raiz, pessoa, cpf_mascarado AS cpf, qualificacao, COALESCE(data, data_min) AS entrada FROM empresa_evento WHERE tipo = 'socio_entrada' AND COALESCE(data, data_min) <= ?", [$corte]) as $e) {
        $socios[] = ['raiz' => $e['raiz'], 'nome' => Empresas::nomePessoa((string)$e['pessoa']), 'cpf' => $e['cpf'], 'qualificacao' => $e['qualificacao'], 'entrada' => $e['entrada']];
    }
    $sancoes = [];
    foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, enquadramento, processo, COALESCE(efetivacao, inicio) AS quando FROM siga_sancao WHERE COALESCE(efetivacao, inicio) <= ?', [$corte]) as $s) {
        $sancoes[$s['raiz']][] = ['data' => $s['quando'], 'grave' => rt_grave($s['enquadramento']), 'processo' => $s['processo'], 'origem' => 'estadual'];
    }
    foreach (Banco::todos("SELECT LEFT(cnpj, 8) AS raiz, processo, categoria, MIN(inicio) AS quando FROM sancao_federal WHERE tipo_pessoa = 'J' AND cnpj IS NOT NULL AND inicio <= ? GROUP BY LEFT(cnpj, 8), processo, categoria", [$corte]) as $s) {
        $sancoes[$s['raiz']][] = ['data' => $s['quando'], 'grave' => preg_match('/impediment|proibi|inidone|suspens/iu', (string)$s['categoria']) === 1, 'processo' => $s['processo'], 'origem' => 'federal'];   // grave só a que impede (mesmo critério de Empresas::sancaoFederalVigente); multa e advertência não
    }
    $abertura = [];
    foreach (Banco::todos('SELECT raiz, abertura FROM empresa_receita WHERE abertura IS NOT NULL') as $r) { $abertura[$r['raiz']] = $r['abertura']; }
    return [$socios, $sancoes, $abertura];
}

/**
 * Raízes que rt_base tira do universo por sanção estadual vigente em T SEM data de fim (a vigência vem do status de hoje, Empresas::sancaoVigente): têm contrato
 * válido nos 3 anos antes de T, não são ente público nem abriram depois de T e têm sanção estadual até T sem fim com status "Vigente". Não muda o universo.
 */
function rt_exclusoes_sem_fim(string $corte): int
{
    $sem = [];
    foreach (Banco::todos("SELECT DISTINCT LEFT(cnpj, 8) AS raiz FROM siga_sancao WHERE fim IS NULL AND status = 'Vigente' AND COALESCE(efetivacao, inicio) <= ?", [$corte]) as $x) { $sem[$x['raiz']] = true; }
    if (!$sem) { return 0; }
    $ini = date('Y-m-d', strtotime("$corte -3 years"));
    $cand = [];
    foreach (Banco::todos("SELECT DISTINCT LEFT(cnpj, 8) AS raiz FROM siga_contrato WHERE cnpj REGEXP '^[0-9]{14}\$' AND data_contratacao > ? AND data_contratacao <= ? AND data_contratacao IS NOT NULL AND (status IS NULL OR status NOT IN ('Cancelado', 'Rejeitado'))", [$ini, $corte]) as $x) {
        if (isset($sem[$x['raiz']])) { $cand[$x['raiz']] = true; }
    }
    foreach (Banco::todos('SELECT raiz, natureza, abertura FROM empresa_receita') as $r) {
        if (isset($cand[$r['raiz']]) && (Empresas::ehAdministracaoPublica($r['natureza'] !== null ? (string)$r['natureza'] : null) || ($r['abertura'] && $r['abertura'] > $corte))) { unset($cand[$r['raiz']]); }
    }
    return count($cand);
}

/** Um corte do modo --socios: o universo de rt_base, os fatores de sócio em empresa punida e a estratificação por faixa. Só agregados. */
function rt_socios_corte(string $corte, int $janela): array
{
    ['universo' => $universo, 'rotulos' => $rotulos, 'faixa' => $faixa, 'fim' => $fim] = rt_base($corte, $janela);
    [$socios, $sancoes, $abertura] = rt_socios_carregar($corte);
    $fatores = rt_socios_fatores($socios, $sancoes, $abertura, $universo, $corte);
    $grupo = rt_socios_grupo($socios, $sancoes, $universo, $corte);
    $pares = rt_socios_pares($socios, rt_socios_saidas($corte), $sancoes, $universo, $corte);
    unset($socios, $sancoes, $abertura);
    $janelaProc = rt_socios_janela($corte, $fim);
    $variantes = rt_socios_variantes([], [], [], $janelaProc, $universo, $corte, $pares);
    $excluidas = rt_socios_excluidas_v2($pares, $janelaProc);
    $cobertura = rt_socios_cobertura($pares);
    unset($pares, $janelaProc);
    $nomes = ['socio_punida', 'socio_punida_grave', 'socio_punida_admin', 'sucessora_socio'];
    $saida = ['corte' => $corte, 'universo_total' => count($universo), 'com_fator' => [], 'com_grupo' => count(array_filter($grupo, static fn($g) => $g['grupo'] >= 1)), 'positivos' => [], 'estratificado' => []];
    $saida['cobertura'] = $cobertura;
    $saida['exclusoes_sem_fim'] = rt_exclusoes_sem_fim($corte);
    foreach ($nomes as $n) { $saida['com_fator'][$n] = count(array_filter($fatores, static fn($f) => in_array($n, $f, true))); }
    // placebo P: sem socio_punida, grupo >= 1 contra não ter grupo. G: só com grupo, socio_punida contra o resto, por faixa de contratos x faixa do grupo.
    $fatP = []; $fatG = []; $faixaG = []; $estG = [];
    foreach (RT_FAIXAS as $fx) { foreach (['1', '2-4', '5+'] as $fg) { $estG[] = "$fx|$fg"; } }
    foreach ($grupo as $r => $g) {
        if ($g['grupo'] >= 1) { $faixaG[$r] = $faixa[$r] . '|' . rt_faixa_grupo($g['grupo']); $fatG[$r] = $fatores[$r] ?? []; }
        if ($g['grupo'] >= 1 && !isset($fatores[$r])) { $fatP[$r] = ['grupo_sem_punida']; }
    }
    $cv = ['v1_sobreposicao' => 0, 'v3_dono_nas_duas' => 0, 'v4_so_estadual' => 0, 'v5_restrita' => 0, 'adquirente' => 0, 'so_adquirente' => 0];
    foreach ($variantes as $v) { foreach ($v as $n) { $cv[$n]++; } }
    $cv['excluidas_v2'] = count($excluidas);
    $cv['sem_extensao'] = count(array_filter($fatores, static fn($f, $r) => in_array('socio_punida', $f, true) && !isset($excluidas[$r]), ARRAY_FILTER_USE_BOTH));
    $saida['com_variante'] = $cv;
    foreach (['R1', 'R2', 'R5'] as $nome) {
        $saida['positivos'][$nome] = array_sum($rotulos[$nome]);
        $saida['estratificado']['socios'][$nome] = rt_estratificar($fatores, $rotulos[$nome], $faixa);
        $yP = array_diff_key($rotulos[$nome], array_intersect_key($fatores, $rotulos[$nome]));   // universo sem socio_punida
        $yG = array_intersect_key($rotulos[$nome], $faixaG);
        $saida['estratificado']['placebo'][$nome] = rt_estratificar($fatP, $yP, $faixa);
        $saida['estratificado']['grupo'][$nome] = rt_estratificar(array_map(static fn($f) => array_intersect($f, ['socio_punida']), $fatG), $yG, $faixaG, $estG);
        $saida['estratificado']['variantes'][$nome] = rt_socios_estratos_variantes($variantes, $fatores, $excluidas, $rotulos[$nome], $faixa);
        $saida['estratificado']['variantes_grupo'][$nome] = rt_socios_estratos_variantes($variantes, $fatores, $excluidas, $yG, $faixaG, $estG);
    }
    return rt_arredondar($saida);
}

/** Roda o corte $c em um processo próprio e devolve os cortes do JSON dele. */
function rt_processo(string $c, int $janela, bool $matriz = false, string $script = __FILE__): array
{
    if ($matriz) {   // o filho imprime o JSONL; o pai copia por pipe (nada em memória)
        $proc = proc_open([PHP_BINARY, $script, '--matriz', '--corte', $c, '--janela', (string)$janela], [1 => ['pipe', 'w'], 2 => STDERR], $pipes);
        if (is_resource($proc)) { stream_copy_to_stream($pipes[1], STDOUT); }   // copia em blocos para a nossa saida; STDOUT direto no filho faria cada corte sobrescrever o arquivo redirecionado
        if (!is_resource($proc) || proc_close($proc) !== 0) { fwrite(STDERR, "a matriz do corte $c falhou
"); exit(1); }
        return [];
    }
    $proc = proc_open([PHP_BINARY, __FILE__, '--corte', $c, '--janela', (string)$janela], [1 => ['pipe', 'w'], 2 => STDERR], $pipes);
    if (!is_resource($proc)) { fwrite(STDERR, "não abriu o processo do corte $c\n"); exit(1); }
    $saida = stream_get_contents($pipes[1]);
    if (proc_close($proc) !== 0 || !($j = json_decode($saida, true))) { fwrite(STDERR, "o corte $c falhou\n"); exit(1); }
    return $j;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $app = dirname(__DIR__) . '/app/';
    require $app . 'bootstrap.php';
    foreach (['Interno', 'Contratacoes', 'Empresas', 'Mapa', 'PainelAcesso', 'PncpPublicacao', 'Prazos', 'Sancionados', 'TomadasContas'] as $m) {
        if (is_file($app . $m . '.php')) { require_once $app . $m . '.php'; }
    }
    $o = getopt('', ['corte:', 'janela:', 'matriz', 'lances', 'socios']);
    $janela = (int)($o['janela'] ?? 24);
    if ($janela < 1 || $janela > 60 || (isset($o['corte']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string)$o['corte']))) { fwrite(STDERR, "uso: php tools/teste_retroativo.php [--corte AAAA-MM-DD] [--janela 24] [--matriz | --lances | --socios]\n"); exit(2); }
    if (isset($o['matriz'])) {   // JSONL por empresa, para tools/modelo_retroativo.py; sem --corte, um processo por corte
        if (!isset($o['corte'])) { foreach (['2022-01-01', '2023-01-01', '2024-01-01'] as $c) { rt_processo($c, $janela, true); } exit(0); }
        foreach (rt_matriz((string)$o['corte'], $janela) as $linha) { echo json_encode($linha, JSON_UNESCAPED_UNICODE), "\n"; }
        exit(0);
    }
    if (isset($o['lances'])) {   // a proposta igual e isolada antecipa sanção? Só agregados; os cortes no mesmo processo (rt_base de cada vez, liberada ao fim)
        $cs = [];
        foreach (isset($o['corte']) ? [(string)$o['corte']] : ['2022-01-01', '2023-01-01', '2024-01-01'] as $c) { $cs[] = rt_lances_corte($c, $janela); }
        $json = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Piloto dos lances do SIGA)', 'janela_meses' => $janela,
            'cobertura' => ['licitacoes_com_lances_por_ano' => rt_lances_cobertura()], 'cortes' => $cs];
        if (count($cs) > 1) {
            $json['estratificado_somado'] = rt_arredondar(rt_somar_estratos($cs));
            $json['aviso'] = 'estratificado_somado: a mesma empresa pode estar em mais de um corte, então o intervalo somado é otimista (estreito demais).';
        }
        echo json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    if (isset($o['socios'])) {   // sócio de empresa já punida antecipa sanção? Só agregados; os cortes no mesmo processo
        $cs = [];
        foreach (isset($o['corte']) ? [(string)$o['corte']] : ['2022-01-01', '2023-01-01', '2024-01-01'] as $c) { $cs[] = rt_socios_corte($c, $janela); }
        $json = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Sócios de empresa punida)', 'janela_meses' => $janela, 'cortes' => $cs];
        if (count($cs) > 1) {
            $json['estratificado_somado'] = rt_arredondar(rt_somar_estratos($cs));
            $json['aviso'] = 'estratificado_somado: a mesma empresa pode estar em mais de um corte, então o intervalo somado é otimista (estreito demais).';
        }
        echo json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    preg_match('/regras-fp-\d+/', Empresas::versaoRiscos(), $m);
    $cortes = [];
    if (isset($o['corte'])) {
        $cortes[] = rt_corte((string)$o['corte'], $janela);
    } else {
        foreach (['2022-01-01', '2023-01-01', '2024-01-01'] as $c) { $cortes[] = rt_processo($c, $janela)['cortes'][0]; }
    }
    $json = ['versao' => $m[0] ?? null, 'gerado_em' => date('c'), 'desenho' => 'docs/indicios/teste-retroativo.md', 'cortes' => $cortes];
    if (!isset($o['corte'])) {
        $json['estratificado_somado'] = rt_arredondar(rt_somar_estratos($cortes));
        $json['aviso'] = 'estratificado_somado: a mesma empresa pode estar em mais de um corte, então o intervalo somado é otimista (estreito demais).';
    }
    echo json_encode($json,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
}
