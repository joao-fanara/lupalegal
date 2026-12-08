<?php
/**
 * Crédito suplementar do sistema SECTI: série histórica por unidade, por grupo de despesa, e os decretos.
 *
 * Ferramenta de trabalho da equipe da SECTI. Só anexo verificado entra em soma; decreto sem anexo lido mostra o valor declarado e a
 * ressalva. O texto vem de PDF sem valor legal.
 */
declare(strict_types=1);
ob_start();

$historico = Credito::serie();
$ano = (string) ($_GET['ano'] ?? '');
$uo = (string) ($_GET['uo'] ?? '');
$todos = ($_GET['todos'] ?? '') === '1';
if (!in_array((int) $ano, $historico['anos'], true)) {
    $ano = '';
}
if (!isset(Credito::UOS[$uo])) {
    $uo = '';
}
$lista = Credito::decretos(['ano' => $ano, 'uo' => $uo, 'todos' => $todos], 300);
$brl = static fn (float $v): string => Credito::brl($v, true);
$selo = ['verificado' => '<span class="selo selo--ativo">verificado</span>', 'divergente' => '<span class="selo selo--alterado">soma difere do declarado</span>',
    'nao_fechou' => '<span class="selo selo--alterado">lido, mas não fechou</span>', 'so_modalidades' => '<span class="selo selo--revogado">só modalidades lidas</span>', 'nao_lido' => '<span class="selo selo--revogado">não lido</span>'];
$anos = $historico['anos'];
// A série por unidade só começa onde há anexo lido; antes disso a tabela de cobertura (abaixo) diz o que existe.
$anos_serie = $historico['serie'] ? array_values(array_filter($anos, static fn (int $a): bool => $a >= min(array_keys($historico['serie'])))) : $anos;
$cel = static function (int $a, int|string $u, string $k) use ($historico): ?float {
    return isset($historico['serie'][$a][$u]) ? $historico['serie'][$a][$u][$k] : null;
};
$total_ano = static function (int $a, string $k) use ($historico): float {
    return array_sum(array_map(static fn (array $x): float => $x[$k], $historico['serie'][$a] ?? []));
};
$q = static fn (array $m): string => Acervo::SECAO_SECTI . '/creditos?' . http_build_query(array_filter($m + ['ano' => $ano, 'uo' => $uo, 'todos' => $todos ? '1' : ''], static fn ($v) => $v !== ''));

/**
 * Saldo líquido (acréscimo − redução) de uma unidade, ano a ano: barra para cima quando o crédito líquido foi positivo, para baixo quando a
 * unidade cedeu mais do que recebeu. A escala é POR UNIDADE (a SECTI move centenas de milhares e a FAETEC centenas de milhões; numa escala só a
 * SECTI sumiria), e o maior valor de cada unidade vem escrito. Ano sem anexo lido fica vazio, e não em zero.
 *
 * @param array<int,array<string,array{acrescimo:float,reducao:float,decretos:int}>> $serie
 * @param list<int> $anos
 */
$mini_saldo = static function (array $serie, array $anos, string $uo, string $sigla): string {
    $W = 560; $H = 150; $gl = 6; $gr = 6; $gt = 24; $gb = 122;
    $valores = [];
    foreach ($anos as $a) {
        if (isset($serie[$a][$uo])) {
            $valores[$a] = $serie[$a][$uo]['acrescimo'] - $serie[$a][$uo]['reducao'];
        }
    }
    $max = max(1.0, ...array_map('abs', $valores ?: [0.0]));
    $base = ($gt + $gb) / 2;
    $esc = ($base - $gt) / $max;
    $passo = ($W - $gl - $gr) / max(1, count($anos));   // sem anos (acervo vazio) dividia por zero
    $larg = min(46.0, $passo * 0.62);
    $o = ['<line class="grade eixo-zero" x1="' . $gl . '" x2="' . ($W - $gr) . '" y1="' . $base . '" y2="' . $base . '"/>'];
    foreach ($anos as $i => $a) {
        $x = round($gl + $i * $passo + ($passo - $larg) / 2, 1);
        $o[] = '<text class="eixo" x="' . round($gl + $i * $passo + $passo / 2, 1) . '" y="' . ($H - 6) . '" text-anchor="middle">' . $a . '</text>';
        if (!isset($valores[$a])) {
            $o[] = '<text class="eixo" x="' . round($gl + $i * $passo + $passo / 2, 1) . '" y="' . ($base + 4) . '" text-anchor="middle">—</text>';
            continue;
        }
        $v = $valores[$a];
        $s = $serie[$a][$uo];
        $h = max(1.0, abs($v) * $esc);
        $y = $v >= 0 ? $base - $h : $base;
        $dica = [$sigla . ' em ' . $a, 'Acréscimo: ' . Credito::brl($s['acrescimo']), 'Redução: ' . Credito::brl($s['reducao']),
                 'Saldo: ' . ($v >= 0 ? '+ ' : '− ') . Credito::brl(abs($v)), $s['decretos'] . ' decreto(s) com anexo lido'];
        $texto = ($v >= 0 ? '+' : '−') . ' ' . preg_replace('/^R\$ /', '', Credito::brl(abs($v), true));
        $o[] = '<g class="coluna" tabindex="0" data-dica="' . e(implode("\n", $dica)) . '" aria-label="' . e(implode('. ', $dica)) . '">'
            . '<rect class="coluna__fundo" x="' . round($gl + $i * $passo, 1) . '" y="' . $gt . '" width="' . round($passo, 1) . '" height="' . ($gb - $gt) . '"/>'
            . '<rect class="' . ($v >= 0 ? 'saldo-ganho' : 'saldo-cedeu') . '" x="' . $x . '" y="' . round($y, 1) . '" width="' . round($larg, 1) . '" height="' . round($h, 1) . '"/>'
            . '<text class="eixo eixo--valor" x="' . round($gl + $i * $passo + $passo / 2, 1) . '" y="' . round($v >= 0 ? $y - 4 : $y + $h + 12, 1) . '" text-anchor="middle">' . e($texto) . '</text></g>';
    }
    return '<svg viewBox="0 0 ' . $W . ' ' . $H . '" class="grafico-credito__svg grafico-mini" role="img" aria-label="Saldo líquido de ' . e($sigla) . ' por ano">'
        . implode('', $o) . '</svg>';
};


// O zoom só oferece anos com anexo lido (os anteriores dariam um gráfico vazio).
$anos_zoom = $anos_serie;
$zoom_ano = (string) ($_GET['zoom'] ?? (string) (end($anos_zoom) ?: date('Y')));
if (!in_array((int) $zoom_ano, $anos_zoom, true)) {
    $zoom_ano = (string) (end($anos_zoom) ?: date('Y'));
}
$zoom = Credito::zoom((int) $zoom_ano);
$zoom_lido = count(array_filter($zoom['decretos'], static fn (array $d): bool => $d['acr_total'] !== null)) > 0;
$downloads = static function (string $tabela, string $rotulo) use ($q, $zoom_ano): string {
    $base = ['exportar' => $tabela, 'zoom' => $zoom_ano];
    return '<div class="downloads-tabela" role="group" aria-label="Baixar ' . e($rotulo) . '"><span>Baixar tabela</span>'
        . '<a href="' . e($q($base + ['formato' => 'csv'])) . '">CSV</a>'
        . '<a href="' . e($q($base + ['formato' => 'xlsx'])) . '">Excel (.xlsx)</a></div>';
};
$cores_uo = ['#E69F00', '#56B4E9', '#009E73', '#F0E442', '#0072B2', '#D55E00', '#CC79A7', '#333333'];
$cores_grupo = ['folha' => '#0072B2', 'custeio' => '#E69F00', 'investimento' => '#009E73', 'repasse' => '#CC79A7', 'outros' => '#777777'];

/**
 * Colunas empilhadas, UMA POR DECRETO, em ordem de publicação (e não na escala de datas: com 40 decretos no ano a escala de dias deixava cada
 * coluna com 2 px). Acréscimo para cima, redução para baixo, nas mesmas cores e mais clara. Faixas alternadas marcam os meses.
 * Cada coluna é um link para o decreto e leva `data-dica` (o script mostra a dica; sem script vale o <title>).
 *
 * @param list<array{data:string,href:string,dica:list<string>,acr:array<string,float>,red:array<string,float>}> $colunas
 * @param array<string,array{nome:string,cor:string}> $series
 */
$grafico = static function (array $colunas, array $series, string $rotulo): string {
    if (!$colunas) {
        return '<p class="vazio__titulo">Nenhum decreto com anexo lido neste ano.</p>';
    }
    $meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    $W = 1400; $gl = 104; $gr = 16; $gt = 18; $gb = 392; $H = 440;
    $plot = $W - $gl - $gr;
    $maxA = max(1.0, ...array_map(static fn (array $c): float => array_sum($c['acr']), $colunas));
    $maxR = max(0.0, ...array_map(static fn (array $c): float => array_sum($c['red']), $colunas));
    $base = $maxR > 0 ? $gt + ($gb - $gt) * $maxA / ($maxA + $maxR) : $gb;
    $escala = ($base - $gt) / $maxA;     // a mesma escala acima e abaixo: barra maior é valor maior
    $passo = $plot / count($colunas);
    $larg = max(6.0, min(34.0, $passo * 0.72));
    $o = [];
    // faixas de mês, alternadas, com o nome do mês embaixo
    $ini = 0;
    $n = count($colunas);
    for ($i = 1; $i <= $n; $i++) {
        $m0 = (int) substr($colunas[$ini]['data'], 5, 2);
        if ($i === $n || (int) substr($colunas[$i]['data'], 5, 2) !== $m0) {
            $x0 = $gl + $ini * $passo;
            $x1 = $gl + $i * $passo;
            if ($m0 % 2 === 0) {
                $o[] = '<rect class="faixa-mes" x="' . round($x0, 1) . '" y="' . $gt . '" width="' . round($x1 - $x0, 1) . '" height="' . ($gb - $gt) . '"/>';
            }
            $o[] = '<text class="eixo eixo--mes" x="' . round(($x0 + $x1) / 2, 1) . '" y="' . ($gb + 22) . '" text-anchor="middle">' . $meses[$m0 - 1] . '</text>';
            $ini = $i;
        }
    }
    // grade e rótulos do eixo (valores curtos, com margem para não cortar)
    $marcas = [$maxA, $maxA / 2, 0.0];
    if ($maxR > 0) {
        $marcas[] = -$maxR / 2;
        $marcas[] = -$maxR;
    }
    foreach ($marcas as $v) {
        $y = round($base - $v * $escala, 1);
        $o[] = '<line class="grade' . ($v == 0.0 ? ' eixo-zero' : '') . '" x1="' . $gl . '" x2="' . ($W - $gr) . '" y1="' . $y . '" y2="' . $y . '"/>';
        $o[] = '<text class="eixo" x="' . ($gl - 8) . '" y="' . ($y + 4) . '" text-anchor="end">' . ($v < 0 ? '− ' : '') . e(Credito::brl(abs($v), true)) . '</text>';
    }
    $o[] = '<defs><pattern id="listras-sem-anexo" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="6" height="6" class="listras__fundo"/><rect width="2.4" height="6" class="listras__traco"/></pattern></defs>';
    foreach ($colunas as $i => $c) {
        $x = round($gl + $i * $passo + ($passo - $larg) / 2, 1);
        $dica = implode("\n", $c['dica']);
        if (!empty($c['fantasma'])) {
            // Decreto sem anexo de crédito lido: não há valor do sistema para empilhar. Marca de altura fixa, listrada, com o valor declarado na dica.
            $o[] = '<a href="' . e($c['href']) . '" class="coluna coluna--sem-anexo" data-dica="' . e($dica) . '" aria-label="' . e(str_replace("\n", '. ', $dica)) . '"><title>' . e($dica) . '</title>'
                . '<rect class="coluna__fundo" x="' . round($gl + $i * $passo, 1) . '" y="' . $gt . '" width="' . round($passo, 1) . '" height="' . ($gb - $gt) . '"/>'
                . '<rect class="sem-anexo" x="' . $x . '" y="' . ($base - 22) . '" width="' . round($larg, 1) . '" height="22" fill="url(#listras-sem-anexo)"/></a>';
            continue;
        }
        $o[] = '<a href="' . e($c['href']) . '" class="coluna" data-dica="' . e($dica) . '" aria-label="' . e(str_replace("\n", '. ', $dica)) . '"><title>' . e($dica) . '</title>';
        $o[] = '<rect class="coluna__fundo" x="' . round($gl + $i * $passo, 1) . '" y="' . $gt . '" width="' . round($passo, 1) . '" height="' . ($gb - $gt) . '"/>';
        $y = $base;
        foreach ($series as $k => $s) {
            $v = (float) ($c['acr'][$k] ?? 0.0);
            if ($v > 0) {
                $h = max(1.0, $v * $escala);
                $y -= $h;
                $o[] = '<rect fill="' . $s['cor'] . '" x="' . $x . '" y="' . round($y, 1) . '" width="' . round($larg, 1) . '" height="' . round($h, 1) . '"/>';
            }
        }
        $y = $base;
        foreach ($series as $k => $s) {
            $v = (float) ($c['red'][$k] ?? 0.0);
            if ($v > 0) {
                $h = max(1.0, $v * $escala);
                $o[] = '<rect class="barra-reducao" fill="' . $s['cor'] . '" x="' . $x . '" y="' . round($y, 1) . '" width="' . round($larg, 1) . '" height="' . round($h, 1) . '"/>';
                $y += $h;
            }
        }
        $o[] = '</a>';
    }
    return '<div class="grafico-credito__rolante"><svg viewBox="0 0 ' . $W . ' ' . $H . '" class="grafico-credito__svg" role="img" aria-label="' . e($rotulo) . '">'
        . implode('', $o) . '</svg></div>';
};

// Gráfico do sistema: uma coluna por decreto bom, empilhada por unidade.
$series_uo = [];
foreach (Credito::UOS as $cod => $sigla) {
    $series_uo[(string) $cod] = ['nome' => $sigla, 'cor' => $cores_uo[count($series_uo)], 'classe' => 'marca-uo--' . count($series_uo)];
}
$col_sis = [];
foreach ($zoom['decretos'] as $d) {
    if ($d['acr_total'] === null) {
        $motivo = ['divergente' => 'o anexo foi lido, mas a soma não bate com o valor declarado',
                   'nao_fechou' => 'o anexo foi lido, mas as linhas não fecham com o total impresso (veja a conta na página do decreto)',
                   'so_modalidades' => 'só o anexo de modalidades foi lido; o de crédito não',
                   'nao_lido' => 'o anexo não foi lido'][$d['status']] ?? 'anexo não lido';
        $col_sis[] = ['data' => (string) $d['data_pub'], 'href' => Acervo::SECAO_SECTI . '/creditos/' . rawurlencode((string) $d['ato_id']), 'fantasma' => true, 'acr' => [], 'red' => [],
            'dica' => ['Decreto nº ' . $d['numero'] . ' — publicado em ' . data_br((string) $d['data_pub']) . ', assinado em ' . data_br((string) $d['data_decreto']),
                       'Valor declarado no decreto: ' . ($d['declarado'] !== null ? Credito::brl((float) $d['declarado']) : 'não lido') . ' (todos os órgãos)',
                       'Sem detalhe do sistema: ' . $motivo . '.',
                       'NÃO está somado nas colunas coloridas.', 'Clique para ver o decreto']];
        continue;
    }
    $dica = ['Decreto nº ' . $d['numero'] . ' — publicado em ' . data_br((string) $d['data_pub']) . ', assinado em ' . data_br((string) $d['data_decreto']),
             'Sistema: + ' . Credito::brl((float) $d['acr_total']) . '   − ' . Credito::brl((float) $d['red_total'])];
    $acr = [];
    $red = [];
    foreach (Credito::UOS as $cod => $sigla) {
        $va = (float) ($d['acr'][$cod] ?? 0);
        $vr = (float) ($d['red'][$cod] ?? 0);
        $acr[(string) $cod] = $va;
        $red[(string) $cod] = $vr;
        if ($va > 0 || $vr > 0) {
            $dica[] = $sigla . ': ' . ($va > 0 ? '+ ' . Credito::brl($va) : '') . ($va > 0 && $vr > 0 ? '   ' : '') . ($vr > 0 ? '− ' . Credito::brl($vr) : '');
        }
    }
    $dica[] = 'Acumulado no ano: + ' . Credito::brl((float) $d['acumulado_acr']) . '   − ' . Credito::brl((float) $d['acumulado_red']);
    $dica[] = 'Clique para ver o anexo linha a linha';
    $col_sis[] = ['data' => (string) $d['data_pub'], 'href' => Acervo::SECAO_SECTI . '/creditos/' . rawurlencode((string) $d['ato_id']), 'dica' => $dica, 'acr' => $acr, 'red' => $red];
}

// Gráfico só da SECTI (UO 40010): uma coluna por decreto, empilhada por tipo de despesa, com as linhas do anexo na dica.
$linhas_secti = Credito::linhasDoAno((int) $zoom_ano, '40010');
$series_grupo = [];
foreach (Credito::GRUPOS as $g => $nome) {
    $series_grupo[$g] = ['nome' => $nome, 'cor' => $cores_grupo[$g], 'classe' => 'marca-grupo--' . $g];
}
$por_dec = [];
foreach ($linhas_secti as $l) {
    $k = (string) $l['ato_id'];
    $por_dec[$k] ??= ['data' => (string) $l['data_pub'], 'numero' => (string) $l['numero'], 'decreto' => (string) $l['data_decreto'],
                      'acr' => array_fill_keys(array_keys(Credito::GRUPOS), 0.0), 'red' => array_fill_keys(array_keys(Credito::GRUPOS), 0.0), 'linhas' => []];
    $por_dec[$k][$l['sentido'] === 'acrescimo' ? 'acr' : 'red'][$l['grupo']] += (float) $l['valor'];
    $por_dec[$k]['linhas'][] = $l;
}
$col_secti = [];
$acum = 0.0;
foreach ($por_dec as $ato => $p) {
    $acum += array_sum($p['acr']) - array_sum($p['red']);
    $dica = ['Decreto nº ' . $p['numero'] . ' — publicado em ' . data_br($p['data']) . ', assinado em ' . data_br($p['decreto']),
             'SECTI: + ' . Credito::brl(array_sum($p['acr'])) . '   − ' . Credito::brl(array_sum($p['red']))];
    foreach (array_slice($p['linhas'], 0, 8) as $l) {
        $dica[] = ($l['sentido'] === 'acrescimo' ? '+ ' : '− ') . Credito::brl((float) $l['valor']) . '  ' . (Credito::GRUPOS[$l['grupo']] ?? $l['grupo'])
            . ' · natureza ' . $l['natureza'] . ' · ' . ($l['programa_nome'] ? $l['programa_nome'] . ' (' . $l['programa'] . ')' : 'programa ' . $l['programa']);
    }
    if (count($p['linhas']) > 8) {
        $dica[] = '… e mais ' . (count($p['linhas']) - 8) . ' linha(s) no anexo';
    }
    $dica[] = 'Saldo da SECTI acumulado no ano: ' . Credito::brl($acum);
    $dica[] = 'Clique para ver o anexo linha a linha';
    $col_secti[] = ['data' => $p['data'], 'href' => Acervo::SECAO_SECTI . '/creditos/' . rawurlencode((string) $ato), 'dica' => $dica, 'acr' => $p['acr'], 'red' => $p['red']];
}
// Para onde vai o crédito: por programa de trabalho/ação de uma unidade, no ano do zoom (só decreto com anexo bom).
$acao_uo = (string) ($_GET['acao_uo'] ?? '40010');
if (!isset(Credito::UOS[$acao_uo])) {
    $acao_uo = '40010';
}
$acoes = Credito::acoes((int) $zoom_ano, $acao_uo);
$top_acoes = array_slice($acoes, 0, 15);
$fontes_uo = Credito::fontes((int) $zoom_ano, $acao_uo);
$ultimos = Credito::decretos([], 5);
// Mesmo período em todos os anos: de 1º de janeiro até hoje (ano corrente) ou até 31/12 (ano passado no zoom).
$corte = (int) $zoom_ano === (int) date('Y') ? date('m-d') : '12-31';
$periodo = Credito::mesmoPeriodo($corte);
$corte_br = substr($corte, 3, 2) . '/' . substr($corte, 0, 2);
$grafico_acoes = static function (array $linhas, string $rotulo = 'Programa de trabalho', string $oque = 'ação'): string {
    if (!$linhas) {
        return '<p class="vazio__titulo">Nenhuma ' . $oque . ' com anexo lido para esta unidade neste ano.</p>';
    }
    $W = 1240; $rot = 470; $dir = 150; $gl = $rot; $plot = $W - $rot - $dir; $h_lin = 34; $topo = 8;
    $max = max(1.0, ...array_map(static fn (array $a): float => max($a['acr'], $a['red']), $linhas));
    $o = [];
    foreach ($linhas as $i => $a) {
        $y = $topo + $i * $h_lin;
        $nome = $a['nome'] ?? 'sem nome lido';
        $curto = mb_strlen($nome) > 62 ? mb_substr($nome, 0, 61) . '…' : $nome;
        $dica = [$nome . ($a['firme'] ? '' : ' (nome com pouca confirmação)'), $rotulo . ' ' . $a['programa'],
                 'Acréscimo: ' . Credito::brl($a['acr']), 'Redução: ' . Credito::brl($a['red']), 'Saldo: ' . ($a['acr'] >= $a['red'] ? '+ ' : '− ') . Credito::brl(abs($a['acr'] - $a['red'])),
                 $a['decretos'] . ' decreto(s) com anexo lido'];
        $o[] = '<g class="coluna" tabindex="0" data-dica="' . e(implode("\n", $dica)) . '" aria-label="' . e(implode('. ', $dica)) . '">'
            . '<rect class="coluna__fundo" x="0" y="' . $y . '" width="' . $W . '" height="' . $h_lin . '"/>'
            . '<text class="eixo eixo--acao" x="' . ($rot - 10) . '" y="' . ($y + 15) . '" text-anchor="end">' . e($curto) . '</text>'
            . '<text class="eixo eixo--codigo" x="' . ($rot - 10) . '" y="' . ($y + 28) . '" text-anchor="end">' . e($a['programa']) . '</text>'
            . '<rect class="saldo-ganho" x="' . $gl . '" y="' . ($y + 6) . '" width="' . round($plot * $a['acr'] / $max, 1) . '" height="10"/>'
            . '<rect class="saldo-cedeu" x="' . $gl . '" y="' . ($y + 18) . '" width="' . round($plot * $a['red'] / $max, 1) . '" height="10"/>'
            . '<text class="eixo eixo--valor" x="' . ($gl + $plot * $a['acr'] / $max + 6) . '" y="' . ($y + 15) . '">+ ' . e(preg_replace('/^R\$ /', '', Credito::brl($a['acr'], true))) . '</text>'
            . '<text class="eixo eixo--valor" x="' . ($gl + $plot * $a['red'] / $max + 6) . '" y="' . ($y + 27) . '">− ' . e(preg_replace('/^R\$ /', '', Credito::brl($a['red'], true))) . '</text>'
            . '</g>';
    }
    $H = $topo * 2 + count($linhas) * $h_lin;
    return '<div class="grafico-credito__rolante"><svg viewBox="0 0 ' . $W . ' ' . $H . '" class="grafico-credito__svg grafico-acoes" role="img" aria-label="Acréscimo e redução por ação">'
        . implode('', $o) . '</svg></div>';
};

?>

<div class="pagina-creditos">
<header class="cabeca">
  <h1>Crédito suplementar no sistema SECTI</h1>
  <p class="apoio">
    O que os decretos do Diário Oficial abriram de crédito suplementar para a SECTI e as suas vinculadas
    (<?= e(implode(', ', array_map(static fn ($c, $n) => "$n $c", array_keys(Credito::UOS), Credito::UOS))) ?>), por ano, por unidade e por tipo de despesa,
    com o anexo de cada decreto linha a linha. Só entra em soma o anexo <strong>verificado</strong>: aquele em que a soma das linhas
    bateu, ao centavo, com o total que o próprio Diário imprime. Texto extraído de PDF <strong>sem valor legal</strong>; confira na edição oficial.
  </p>
</header>

<details class="como-ler">
  <summary>Como ler esta página</summary>
  <dl>
    <dt>Acréscimo e redução</dt>
    <dd>O decreto de crédito não cria dinheiro do nada na tabela: ele aumenta a dotação de umas linhas do orçamento (acréscimo) e diminui a de outras (redução). Quem recebe tem acréscimo; quem cede tem redução.</dd>
    <dt>Saldo</dt>
    <dd>É acréscimo menos redução. Saldo positivo (verde) quer dizer que a unidade ficou com mais dotação. Saldo negativo (laranja), com menos.</dd>
    <dt>Anexo conferido</dt>
    <dd>O Diário traz, no fim de cada decreto, uma tabela com os valores linha a linha. O programa lê essa tabela e soma. Só entra nas contas do site o anexo em que a soma das linhas bate, ao centavo, com o total que o próprio anexo imprime e com o valor que o decreto declara.</dd>
    <dt>Barra listrada</dt>
    <dd>Decreto que existe, mas cujo anexo não foi lido ou não fechou a conta. O valor declarado aparece na dica, mas não entra em nenhuma soma.</dd>
    <dt>Tipo de despesa</dt>
    <dd>Custeio, investimento, pessoal e assim por diante. Vem da natureza da despesa de cada linha (os quatro primeiros dígitos).</dd>
    <dt>Fonte de recurso</dt>
    <dd>De onde sai o dinheiro daquela linha: impostos ordinários, recursos próprios, convênios, royalties. O Diário imprime a legenda no fim do anexo.</dd>
    <dt>Valor sem valor legal</dt>
    <dd>Tudo aqui foi extraído de PDF. Serve para consulta e análise. Para qualquer uso oficial, confira na edição do Diário Oficial.</dd>
  </dl>
</details>

<?php if ($ultimos): ?>
<div class="quadro" id="ultimos">
  <h2>Os decretos mais recentes</h2>
  <p class="apoio">Os cinco últimos publicados que mexem com o sistema SECTI (ou citam uma unidade dele no título). Clique no número para ver o anexo e a conta.</p>
  <ul class="lista-ultimos">
<?php foreach ($ultimos as $d): ?>
    <li><a href="<?= Acervo::SECAO_SECTI ?>/creditos/<?= e(rawurlencode((string) $d['ato_id'])) ?>">Decreto <?= e($d['numero']) ?></a>
      <span class="apoio"><?= e(data_br($d['data_pub'])) ?> · <?= e($d['e_global'] ? 'diversos órgãos' : (string) $d['beneficiario']) ?></span>
      <span class="apoio"><?= $d['valor_declarado'] !== null ? e(Credito::brl((float) $d['valor_declarado'])) : 'valor não lido' ?></span>
      <?= $selo[$d['status']] ?? '' ?></li>
<?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="quadro">
  <h2>Série histórica por unidade</h2>
  <?= $downloads('serie', 'série histórica por unidade') ?>
  <p class="apoio">Acréscimo e redução em cada ano de publicação, só do que foi lido e verificado: o anexo de crédito fechou com o total impresso e a soma bate com o valor declarado no decreto. Um traço (—) é &ldquo;não lido&rdquo;, e não zero. Antes de <?= e((string) ($anos_serie[0] ?? '')) ?> não há anexo lido (a tabela &ldquo;Quanto do Diário foi lido&rdquo; mostra o que existe).</p>
  <div class="tabela-rolante">
  <table class="tabela-atos tabela-creditos-card">
    <thead><tr><th scope="col">Unidade</th>
<?php foreach ($anos_serie as $a): ?><th scope="col" class="col-numero"><?= $a ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
<?php foreach (['acrescimo' => 'Acréscimo', 'reducao' => 'Redução'] as $k => $titulo): ?>
      <tr class="credito-grupo"><th colspan="<?= count($anos_serie) + 1 ?>" scope="colgroup"><?= e($titulo) ?></th></tr>
<?php foreach (Credito::UOS as $cod => $sigla): ?>
      <tr><td><a href="<?= e($q(['uo' => $cod])) ?>#decretos"><?= e($sigla) ?></a> <small><?= e((string) $cod) ?></small></td>
<?php foreach ($anos_serie as $a): $v = $cel($a, $cod, $k); ?>
        <td class="col-numero" data-label="<?= $a ?>"><?= $v === null ? '—' : e($brl($v)) ?></td>
<?php endforeach; ?></tr>
<?php endforeach; ?>
      <tr><td><strong>Sistema</strong></td>
<?php foreach ($anos_serie as $a): ?><td class="col-numero" data-label="<?= $a ?>"><strong><?= isset($historico['serie'][$a]) ? e($brl($total_ano($a, $k))) : '—' ?></strong></td><?php endforeach; ?></tr>
<?php endforeach; ?>
      <tr class="credito-grupo"><th colspan="<?= count($anos_serie) + 1 ?>" scope="colgroup">Saldo (acréscimo − redução)</th></tr>
      <tr><td><strong>Sistema</strong></td>
<?php foreach ($anos_serie as $a): ?><td class="col-numero" data-label="<?= $a ?>"><strong><?= isset($historico['serie'][$a]) ? e($brl($total_ano($a, 'acrescimo') - $total_ano($a, 'reducao'))) : '—' ?></strong></td><?php endforeach; ?></tr>
    </tbody>
  </table>
  </div>
</div>

<div class="quadro" id="zoom-ano">
  <h2>Ano a ano, decreto a decreto</h2>
  <p class="apoio">Zoom em <?= e((string) $zoom_ano) ?>. As colunas acima do eixo mostram acréscimos por unidade; abaixo, reduções. Só anexos de crédito verificados e compatíveis com o valor declarado entram no gráfico e no acumulado. Passe sobre uma coluna para ver o detalhe. Texto extraído de PDF sem valor legal.</p>
  <nav class="anos-zoom" aria-label="Selecionar ano do zoom">
<?php foreach ($anos_zoom as $a): ?>
    <a href="<?= e($q(['zoom' => (string) $a])) ?>#zoom-ano"<?= (string) $a === $zoom_ano ? ' aria-current="page"' : '' ?>><?= $a ?></a>
<?php endforeach; ?>
  </nav>
  <figure class="grafico-credito">
    <figcaption><strong>Sistema SECTI: cada coluna é um decreto</strong><span class="apoio">Em ordem de publicação. Acréscimo acima do eixo, empilhado por unidade; redução abaixo, na mesma cor e mais clara. A marca listrada é um decreto cujo anexo de crédito não foi lido: o valor declarado está na dica, mas não entra nas cores. Passe o mouse (ou o foco do teclado) numa coluna para ver os valores; clique para abrir o anexo.</span></figcaption>
    <ul class="legenda-credito" aria-label="Unidades orçamentárias">
      <li><span class="marca-sem-anexo" aria-hidden="true"></span>Decreto sem anexo lido (valor na dica)</li>
<?php foreach ($series_uo as $cod => $s): ?>
      <li><span class="<?= e($s['classe']) ?>" aria-hidden="true"></span><?= e($s['nome']) ?> (<?= e((string) $cod) ?>)</li>
<?php endforeach; ?>
    </ul>
    <?= $grafico($col_sis, $series_uo, 'Acréscimos e reduções de cada decreto de crédito suplementar em ' . $zoom_ano . ' para o sistema SECTI') ?>
  </figure>

  <figure class="grafico-credito" id="zoom-secti">
    <figcaption><strong>Só a SECTI (UO 40010), decreto a decreto</strong><span class="apoio">Empilhado por tipo de despesa. A dica mostra as linhas do anexo (natureza e programa de trabalho).</span></figcaption>
    <ul class="legenda-credito" aria-label="Tipos de despesa">
<?php foreach ($series_grupo as $g => $s): ?>
      <li><span class="<?= e($s['classe']) ?>" aria-hidden="true"></span><?= e($s['nome']) ?></li>
<?php endforeach; ?>
    </ul>
    <?= $grafico($col_secti, $series_grupo, 'Acréscimos e reduções da SECTI em cada decreto de crédito suplementar de ' . $zoom_ano) ?>
<?php if ($linhas_secti): ?>
    <details class="detalhe-secti">
      <summary>As <?= count($linhas_secti) ?> linhas da SECTI em <?= e($zoom_ano) ?>, uma a uma</summary>
      <?= $downloads('secti', 'linhas da SECTI em ' . $zoom_ano) ?>
      <div class="tabela-rolante">
      <table class="tabela-atos tabela-creditos-card">
        <thead><tr><th scope="col">Decreto</th><th scope="col">Publicado</th><th scope="col">Programa de trabalho</th><th scope="col">Natureza</th>
          <th scope="col">Tipo de despesa</th><th scope="col">Fonte</th><th scope="col">Sentido</th><th scope="col" class="col-numero">Valor</th></tr></thead>
        <tbody>
<?php foreach ($linhas_secti as $l): ?>
          <tr><td><a href="<?= Acervo::SECAO_SECTI ?>/creditos/<?= e(rawurlencode((string) $l['ato_id'])) ?>">Decreto <?= e((string) $l['numero']) ?></a></td><td data-label="Publicado"><?= e(data_br((string) $l['data_pub'])) ?></td>
            <td data-label="Programa de trabalho"><?= $l['programa_nome'] ? e((string) $l['programa_nome']) . '<br>' : '' ?><code><?= e((string) $l['programa']) ?></code></td><td data-label="Natureza"><?= e((string) $l['natureza']) ?></td><td data-label="Tipo de despesa"><?= e(Credito::GRUPOS[$l['grupo']] ?? (string) $l['grupo']) ?></td>
            <td data-label="Fonte"><?= e((string) $l['fonte']) ?></td><td data-label="Sentido"><?= $l['sentido'] === 'acrescimo' ? 'acréscimo' : 'redução' ?></td><td class="col-numero" data-label="Valor"><?= e(Credito::brl((float) $l['valor'])) ?></td></tr>
<?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </details>
<?php endif; ?>
  </figure>
  <h3>Decretos publicados em <?= e((string) $zoom_ano) ?></h3>
  <?= $downloads('zoom', 'decretos publicados em ' . $zoom_ano) ?>
  <?php $valor = static fn (?float $v): string => $v === null ? '—' : e($brl($v)); ?>
  <div class="tabela-rolante">
  <table class="tabela-atos tabela-credito-zoom">
    <thead>
      <tr><th rowspan="2" scope="col">Decreto</th><th rowspan="2" scope="col">Publicado</th><th rowspan="2" scope="col">Data do decreto</th><th rowspan="2" scope="col" class="col-numero">Valor declarado</th>
        <th colspan="8" scope="colgroup">Acréscimo por UO</th><th colspan="8" scope="colgroup">Redução por UO</th>
        <th rowspan="2" scope="col" class="col-numero">Acréscimo sistema</th><th rowspan="2" scope="col" class="col-numero">Redução sistema</th><th rowspan="2" scope="col" class="col-numero">Acumulado acréscimo</th><th rowspan="2" scope="col" class="col-numero">Acumulado redução</th><th rowspan="2" scope="col">Anexo</th></tr>
      <tr><?php foreach (Credito::UOS as $cod => $sigla): ?><th scope="col" title="<?= e((string) $cod) ?>"><?= e($sigla) ?></th><?php endforeach; ?><?php foreach (Credito::UOS as $cod => $sigla): ?><th scope="col" title="<?= e((string) $cod) ?>"><?= e($sigla) ?></th><?php endforeach; ?></tr>
    </thead>
    <tbody>
<?php foreach ($zoom['decretos'] as $d): ?>
      <tr><th scope="row"><a href="<?= Acervo::SECAO_SECTI ?>/creditos/<?= e(rawurlencode((string) $d['ato_id'])) ?>"><?= e((string) $d['numero']) ?></a></th>
        <td><?= e(data_br((string) $d['data_pub'])) ?></td><td><?= e(data_br((string) $d['data_decreto'])) ?></td>
        <td class="col-numero"><?= $d['declarado'] === null ? '—' : e($brl($d['declarado'])) ?></td>
<?php foreach (Credito::UOS as $cod => $sigla): ?><td class="col-numero"><?= $valor($d['acr'][$cod]) ?></td><?php endforeach; ?>
<?php foreach (Credito::UOS as $cod => $sigla): ?><td class="col-numero"><?= $valor($d['red'][$cod]) ?></td><?php endforeach; ?>
        <td class="col-numero"><?= $valor($d['acr_total']) ?></td><td class="col-numero"><?= $valor($d['red_total']) ?></td>
        <td class="col-numero"><?= $valor($d['acumulado_acr']) ?></td><td class="col-numero"><?= $valor($d['acumulado_red']) ?></td><td><?= $selo[$d['status']] ?? e($d['status']) ?></td></tr>
<?php endforeach; ?>
<?php $total_uo = ['acr' => [], 'red' => []]; foreach (['acr', 'red'] as $sentido) { foreach (Credito::UOS as $cod => $sigla) { $valores = array_map(static fn (array $d): ?float => $d[$sentido][$cod], array_filter($zoom['decretos'], static fn (array $d): bool => $d[$sentido][$cod] !== null)); $total_uo[$sentido][$cod] = $valores ? array_sum($valores) : null; } } ?>
      <tr class="linha-total"><th scope="row" colspan="3">Total verificado no ano</th><td class="col-numero">—</td>
<?php foreach (Credito::UOS as $cod => $sigla): ?><td class="col-numero"><?= $valor($total_uo['acr'][$cod]) ?></td><?php endforeach; ?>
<?php foreach (Credito::UOS as $cod => $sigla): ?><td class="col-numero"><?= $valor($total_uo['red'][$cod]) ?></td><?php endforeach; ?>
        <td class="col-numero"><?= $zoom_lido ? e($brl($zoom['acr_ano'])) : '—' ?></td><td class="col-numero"><?= $zoom_lido ? e($brl($zoom['red_ano'])) : '—' ?></td>
        <td class="col-numero"><?= $zoom_lido ? e($brl($zoom['acr_ano'])) : '—' ?></td><td class="col-numero"><?= $zoom_lido ? e($brl($zoom['red_ano'])) : '—' ?></td><td>—</td></tr>
    </tbody>
  </table>
  </div>
  <?php require __DIR__ . '/_creditos_cards.php'; ?>
</div>

<div class="quadro">
  <h2>Quem ganhou e quem cedeu: saldo líquido por unidade</h2>
  <p class="apoio">Acréscimo menos redução em cada ano, só do que foi lido e verificado. Quase todo decreto tira de um lugar para pôr em outro, então o saldo diz mais do que o valor bruto: barra para cima, a unidade recebeu mais do que cedeu; para baixo, cedeu mais. A escala é de cada unidade (a SECTI move centenas de milhares; a FAETEC, centenas de milhões). Passe o mouse para ver acréscimo, redução e saldo.</p>
  <div class="grafico-credito minis">
<?php foreach (Credito::UOS as $cod => $sigla): ?>
    <figure class="mini"><figcaption><strong><?= e($sigla) ?></strong> <small><?= e((string) $cod) ?></small></figcaption><?= $mini_saldo($historico['serie'], $anos_serie, (string) $cod, $sigla) ?></figure>
<?php endforeach; ?>
  </div>
</div>

<?php if (count($periodo) > 1): ?>
<div class="quadro" id="mesmo-periodo">
  <h2>Mesmo período, ano a ano: de 01/01 até <?= e($corte_br) ?></h2>
  <p class="apoio">Comparar 2026 até hoje com 2025 inteiro engana: o ano corrente ainda não terminou. Aqui cada ano é cortado no <strong>mesmo dia</strong> (de 1º de janeiro até <?= e($corte_br) ?>),
    então a comparação é justa. Valores são o <strong>acréscimo</strong> das unidades do sistema SECTI, só de decretos com anexo conferido. O ano em destaque é o do zoom.
    Anos mais antigos podem aparecer menores do que foram: nem todo anexo antigo pôde ser lido (veja a cobertura mais abaixo).</p>
<?php
    $max_p = max(1.0, ...array_map(static fn (array $x): float => $x['acr'], $periodo));
    $W = 900; $H = 230; $gb = 190; $gt = 28; $n = count($periodo); $passo = $W / $n; $larg = min(70.0, $passo * 0.6);
    $cols = [];
    $i = 0;
    foreach ($periodo as $a => $x) {
        $h = max(1.0, ($gb - $gt) * $x['acr'] / $max_p);
        $cx = $passo * $i + $passo / 2;
        $dica = [$a . ': de 01/01 até ' . $corte_br, 'Acréscimo no período: ' . Credito::brl($x['acr']), 'Redução no período: ' . Credito::brl($x['red']), $x['decretos'] . ' decreto(s) com anexo conferido'];
        $cols[] = '<g class="coluna" tabindex="0" data-dica="' . e(implode("
", $dica)) . '" aria-label="' . e(implode('. ', $dica)) . '">'
            . '<rect class="coluna__fundo" x="' . round($passo * $i, 1) . '" y="0" width="' . round($passo, 1) . '" height="' . $H . '"/>'
            . '<rect class="' . ((int) $a === (int) $zoom_ano ? 'barra-ano-zoom' : 'saldo-ganho') . '" x="' . round($cx - $larg / 2, 1) . '" y="' . round($gb - $h, 1) . '" width="' . round($larg, 1) . '" height="' . round($h, 1) . '"/>'
            . '<text class="eixo eixo--valor" x="' . round($cx, 1) . '" y="' . round($gb - $h - 6, 1) . '" text-anchor="middle">' . e(preg_replace('/^R\$ /', '', Credito::brl($x['acr'], true))) . '</text>'
            . '<text class="eixo" x="' . round($cx, 1) . '" y="' . ($gb + 20) . '" text-anchor="middle">' . $a . '</text></g>';
        $i++;
    }
?>
  <figure class="grafico-credito">
    <figcaption><strong>Acréscimo do sistema SECTI, de 01/01 até <?= e($corte_br) ?> de cada ano</strong><span class="apoio">Passe o mouse para ver acréscimo, redução e número de decretos.</span></figcaption>
    <div class="grafico-credito__rolante"><svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="grafico-credito__svg grafico-periodo" role="img" aria-label="Acréscimo de 1º de janeiro até <?= e($corte_br) ?>, por ano">
      <?= implode('', $cols) ?></svg></div>
  </figure>
  <div class="tabela-rolante">
  <table class="tabela-atos tabela-creditos-card">
    <thead><tr><th scope="col">Ano</th>
<?php foreach (Credito::UOS as $cod => $sigla): ?><th scope="col" class="col-numero"><?= e($sigla) ?></th><?php endforeach; ?>
      <th scope="col" class="col-numero">Total</th><th scope="col" class="col-numero">Decretos</th></tr></thead>
    <tbody>
<?php foreach ($periodo as $a => $x): ?>
      <tr<?= (int) $a === (int) $zoom_ano ? ' aria-current="true"' : '' ?>><th scope="row"><?= $a ?></th>
<?php foreach (Credito::UOS as $cod => $sigla): ?>
        <td class="col-numero" data-label="<?= e($sigla) ?>"><?= isset($x['por_uo'][(string) $cod]) ? e(Credito::brl($x['por_uo'][(string) $cod])) : '—' ?></td>
<?php endforeach; ?>
        <td class="col-numero" data-label="Total"><strong><?= e(Credito::brl($x['acr'])) ?></strong></td><td class="col-numero" data-label="Decretos"><?= (int) $x['decretos'] ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php endif; ?>
<div class="quadro" id="acoes">
  <h2>Para onde vai o crédito: por ação, em <?= e((string) $zoom_ano) ?></h2>
  <p class="apoio">As ações (programas de trabalho) de uma unidade que mais receberam e mais cederam crédito no ano, com o nome como o Diário o imprime (abreviado). Verde = acréscimo; laranja = redução. Só decretos com anexo de crédito lido e conferido. O ano é o do zoom acima.</p>
  <nav class="anos-zoom" aria-label="Escolher a unidade">
<?php foreach (Credito::UOS as $cod => $sigla): ?>
    <a href="<?= e($q(['zoom' => $zoom_ano, 'acao_uo' => (string) $cod])) ?>#acoes"<?= (string) $cod === $acao_uo ? ' aria-current="page"' : '' ?>><?= e($sigla) ?></a>
<?php endforeach; ?>
  </nav>
  <figure class="grafico-credito">
    <figcaption><strong><?= e(Credito::UOS[$acao_uo]) ?> (<?= e($acao_uo) ?>): as <?= count($top_acoes) ?> ações de maior movimento</strong><span class="apoio">Passe o mouse para ver o nome inteiro, o código e os valores.</span></figcaption>
    <?= $grafico_acoes($top_acoes) ?>
  </figure>
<?php if (count($acoes) > count($top_acoes)): ?>
  <p class="apoio">Mostrando as <?= count($top_acoes) ?> maiores de <?= count($acoes) ?> ações. A tabela completa está nos downloads das linhas.</p>
<?php endif; ?>
  <h3 id="fontes">Por fonte de recurso</h3>
  <p class="apoio">A fonte diz de onde sai o dinheiro de cada linha do anexo: impostos ordinários, recursos próprios, convênios, royalties e assim por diante. O nome é o da legenda que o Diário
    imprime no fim do anexo. Verde = acréscimo naquela fonte; laranja = redução. Mesma unidade e mesmo ano da seção acima.</p>
  <figure class="grafico-credito">
    <figcaption><strong><?= e(Credito::UOS[$acao_uo]) ?> (<?= e($acao_uo) ?>): fontes de recurso, <?= e((string) $zoom_ano) ?></strong><span class="apoio">Passe o mouse para ver o código e os valores.</span></figcaption>
    <?= $grafico_acoes($fontes_uo, 'Fonte', 'fonte') ?>
  </figure>
</div>

<div class="quadro">
  <h2>Por tipo de despesa (acréscimo)</h2>
  <?= $downloads('grupos', 'tipos de despesa') ?>
  <div class="tabela-rolante">
  <table class="tabela-atos tabela-creditos-card">
    <thead><tr><th scope="col">Grupo</th>
<?php foreach ($anos_serie as $a): ?><th scope="col" class="col-numero"><?= $a ?></th><?php endforeach; ?></tr></thead>
    <tbody>
<?php foreach (Credito::GRUPOS as $g => $nome): ?>
      <tr><td><?= e($nome) ?></td>
<?php foreach ($anos_serie as $a): $v = $historico['grupos'][$a][$g]['acrescimo'] ?? null; ?>
        <td class="col-numero" data-label="<?= $a ?>"><?= $v === null ? '—' : e($brl($v)) ?></td>
<?php endforeach; ?></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Pessoal = natureza 31xx; custeio = 33xx (menos 3350); investimento = 44xx (menos 4450); repasse = 3350 e 4450; outros = o resto.</p>
</div>

<div class="quadro">
  <h2>Quanto do Diário foi lido</h2>
  <?= $downloads('cobertura', 'cobertura de leitura do Diário') ?>
  <p class="apoio">Decretos de crédito encontrados em cada ano e quantos têm anexo verificado. Anexo publicado como imagem (2019 e parte de 2020) não é lido.</p>
  <div class="tabela-rolante">
  <table class="tabela-atos tabela-creditos-card">
    <thead><tr><th scope="col">Ano</th><th scope="col" class="col-numero">Decretos de crédito</th><th scope="col" class="col-numero">Com anexo verificado</th><th scope="col" class="col-numero">Valor declarado nos decretos</th></tr></thead>
    <tbody>
<?php foreach ($anos as $a): $c = $historico['cobertura'][$a] ?? null; ?>
      <tr><td><?= $a ?></td><td class="col-numero" data-label="Decretos de crédito"><?= $c ? number_format($c['decretos'], 0, ',', '.') : '—' ?></td>
        <td class="col-numero" data-label="Com anexo verificado"><?= $c ? number_format($c['com_anexo'], 0, ',', '.') : '—' ?></td>
        <td class="col-numero" data-label="Valor declarado"><?= $c ? e($brl($c['declarado'])) : '—' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="quadro" id="decretos">
  <h2>Decretos<?= $ano !== '' ? ' de ' . e($ano) : '' ?><?= $uo !== '' ? ' — ' . e(Credito::UOS[$uo]) : '' ?></h2>
  <?= $downloads('decretos', 'lista de decretos') ?>
  <p class="apoio">
    <?= $todos ? 'Todos os decretos de crédito.' : 'Os que têm linha do sistema no anexo verificado, ou que citam uma unidade do sistema no título e não têm anexo lido.' ?>
    <a href="<?= e($q(['todos' => $todos ? '' : '1'])) ?>"><?= $todos ? 'Só os do sistema' : 'Ver todos os decretos de crédito' ?></a>
    Decreto republicado ou retificado aparece uma vez por publicação; nas contas de cobertura ele conta uma vez.
    <?php if ($ano !== '' || $uo !== ''): ?> · <a href="<?= Acervo::SECAO_SECTI ?>/creditos#decretos">Limpar filtros</a><?php endif; ?>
    · CSV completo, sem filtros: <a href="<?= Acervo::SECAO_SECTI ?>/creditos?csv=decretos">decretos</a> · <a href="<?= Acervo::SECAO_SECTI ?>/creditos?csv=linhas">linhas dos anexos (sistema)</a>
  </p>
<?php if (!$lista): ?>
  <p class="vazio__titulo">Nenhum decreto neste recorte.</p>
<?php else: ?>
  <div class="tabela-rolante">
  <table class="tabela-atos tabela-creditos-card">
    <thead><tr><th scope="col">Decreto</th><th scope="col">Publicado</th><th scope="col">Para quem</th><th scope="col" class="col-numero">Valor declarado</th>
      <th scope="col" class="col-numero">Acréscimo do sistema (lido)</th><th scope="col">Anexo</th></tr></thead>
    <tbody>
<?php foreach ($lista as $d): ?>
      <tr>
        <td><a href="<?= Acervo::SECAO_SECTI ?>/creditos/<?= e(rawurlencode((string) $d['ato_id'])) ?>"><?= e($d['numero']) ?></a>
          <?php if ($d['tipo_credito'] !== 'suplementar'): ?><br><small><?= e($d['tipo_credito']) ?></small><?php endif; ?></td>
        <td data-label="Publicado"><?= e(data_br($d['data_pub'])) ?></td>
        <td data-label="Para quem"><?= e($d['e_global'] ? 'Diversos órgãos' : (string) $d['beneficiario']) ?></td>
        <td class="col-numero" data-label="Valor declarado"><?= $d['valor_declarado'] !== null ? e(Credito::brl((float) $d['valor_declarado'])) : '—' ?></td>
        <td class="col-numero" data-label="Acréscimo do sistema (lido)"><?= $d['acr'] !== null ? e(Credito::brl((float) $d['acr'])) : '—' ?></td>
        <td data-label="Anexo"><?= $selo[$d['status']] ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>

</div>
<?php
?>
<script src="<?= e(ativo('/assets/js/grafico.js')) ?>" defer></script>
<?php
$conteudo = ob_get_clean();
$titulo = 'Crédito suplementar';
$larga = true;
require __DIR__ . '/layout.php';
