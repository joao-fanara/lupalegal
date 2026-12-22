<?php
declare(strict_types=1);
require_once RAIZ . '/app/Fluxos.php';
$param = static fn(string $k): string => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
$hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
$periodos = Fluxos::periodos((int)$param('ano'), $hoje);
$ano = (int)substr($periodos[2],0,4);
$pares = Fluxos::analisar($periodos);
$unidades = array_unique(array_column($pares,'unidade'));
sort($unidades, SORT_STRING);
$unidade = in_array($param('unidade'),$unidades,true) ? $param('unidade') : '';
$ordens = ['ganho'=>'Ganho de participação','n'=>'Número de instrumentos','atual'=>'Valor registrado'];
$ordem = isset($ordens[$param('ordem')]) ? $param('ordem') : 'ganho';
$minimo = in_array($param('minimo'), ['2','5'], true) ? (int)$param('minimo') : 1;
$lista = array_values(array_filter($pares, static fn($r) => $r['n'] >= $minimo && ($unidade === '' || $unidade === $r['unidade'])));
usort($lista, static fn($a,$b) => ($b[$ordem] ?? -INF) <=> ($a[$ordem] ?? -INF) ?: $b['atual'] <=> $a['atual'] ?: strcmp($a['unidade'].$a['cnpj'],$b['unidade'].$b['cnpj']));
$paginas = max(1,(int)ceil(count($lista)/25));
$pagina = max(1,min($paginas,(int)$param('pagina')));
$url = static fn(array $campos): string => '/painel/fluxos?'.http_build_query($campos + ['ano'=>$ano,'ordem'=>$ordem,'unidade'=>$unidade,'minimo'=>$minimo]);
$reais = static fn($n): string => 'R$ '.number_format((float)$n,2,',','.');
$pct = static fn($n): string => $n === null ? 'Sem ano anterior' : number_format($n,1,',','.').'%';
$selecionado = null;
foreach ($lista as $r) {
    if ($r['unidade'] === $unidade && $r['cnpj'] === $param('cnpj')) { $selecionado=$r; break; }
}
ob_start();
?>
<h1>Fluxos de contratação</h1>
<p>Quais fornecedores ganharam espaço no valor contratado por uma unidade? Compare a participação no valor registrado pelo SIGA e abra os instrumentos para conferir o objeto e o processo.</p>
<p class="apoio"><?= e(data_br($periodos[0]).' a '.data_br($periodos[1]).' e '.data_br($periodos[2]).' a '.data_br($periodos[3])) ?>. Instrumentos ativos ou encerrados na carga disponível, com valor positivo e unidade informada. Os valores são contratuais.</p>
<section class="painel" aria-label="Filtrar fluxos">
  <form class="filtros filtros--fluxos" action="/painel/fluxos" method="get">
    <p class="campo"><label for="fx-ano">Ano</label><select id="fx-ano" name="ano"><?php for ($a=(int)$hoje->format('Y'); $a>=2023; $a--): ?><option <?= $a===$ano?'selected':'' ?>><?= $a ?></option><?php endfor ?></select></p>
    <p class="campo"><label for="fx-unidade">Unidade</label><select id="fx-unidade" name="unidade"><option value="">Todas</option><?php foreach ($unidades as $u): ?><option <?= $u===$unidade?'selected':'' ?>><?= e($u) ?></option><?php endforeach ?></select></p>
    <p class="campo"><label for="fx-minimo">Mínimo de instrumentos por par</label><select id="fx-minimo" name="minimo"><?php foreach ([1,2,5] as $n): ?><option <?= $minimo===$n?'selected':'' ?>><?= $n ?></option><?php endforeach ?></select></p>
    <p class="campo"><label for="fx-ordem">Ordenar por</label><select id="fx-ordem" name="ordem"><?php foreach ($ordens as $k=>$v): ?><option value="<?= e($k) ?>" <?= $ordem===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach ?></select></p>
    <p class="campo campo--acoes"><button type="submit" class="botao">Aplicar</button> <a href="/painel/fluxos">Limpar</a></p>
  </form>
</section>
<?php if ($lista):
$origem = $unidade ?: $lista[0]['unidade'];
$fluxos = array_slice(array_values(array_filter($lista,static fn($r)=>$r['unidade']===$origem)),0,6);
$total = $fluxos[0]['base_atual'];
$totalAnterior = $fluxos[0]['base_anterior'];
$restante = round($total - array_sum(array_column($fluxos, 'atual')), 2);
$restanteAnterior = round($totalAnterior - array_sum(array_column($fluxos, 'anterior')), 2);
if ($restante > 0 || $restanteAnterior > 0) {
    $antes = $totalAnterior > 0 ? 100 * $restanteAnterior / $totalAnterior : null;
    $agora = 100 * $restante / $total;
    $fluxos[] = ['nome'=>'Demais fornecedores', 'cnpj'=>null, 'atual'=>$restante,
        'pct_atual'=>$agora, 'pct_anterior'=>$antes, 'ganho'=>$antes === null ? null : $agora - $antes];
}
$x = static fn(float $p): string => number_format(max(0.0, min(100.0, $p)), 2, '.', '').'%';
$haltere = static function (?float $antes, float $agora, string $dica) use ($x): string {
    $g = '';
    foreach ([0, 25, 50, 75, 100] as $m) { $g .= '<line class="fluxo-haltere__grade" x1="'.$m.'%" x2="'.$m.'%" y1="2" y2="22"/>'; }
    if ($antes !== null) {
        $g .= '<line class="fluxo-haltere__traco'.($agora < $antes ? ' fluxo-haltere__traco--desce' : '').'" x1="'.$x($antes).'" x2="'.$x($agora).'" y1="12" y2="12"/>';
        $g .= '<circle class="fluxo-haltere__antes" cx="'.$x($antes).'" cy="12" r="5"/>';
    }
    $g .= '<circle class="fluxo-haltere__agora" cx="'.$x($agora).'" cy="12" r="6"/>';
    return '<svg class="fluxo-haltere__grafico" width="100%" height="24" aria-hidden="true" focusable="false"><title>'.e($dica).'</title>'.$g.'</svg>';
};
$variacao = static fn($g): string => $g === null ? 'sem ano anterior'
    : ($g > 0.05 ? '+'.number_format($g,1,',','.').' p.p.' : ($g < -0.05 ? '−'.number_format(abs($g),1,',','.').' p.p.' : 'estável'));
?>
<section class="painel"><h2>Quem ganhou espaço na unidade</h2>
<p class="fluxo-unidade"><?= e($origem) ?></p>
<p class="apoio">Cada linha é uma empresa. O círculo vazio marca a fatia dela no valor contratado pela unidade em <?= $ano-1 ?>; o círculo cheio, em <?= $ano ?>. Traço para a direita: a empresa ganhou espaço. Variação: a diferença entre as duas fatias, em pontos percentuais (p.p.); de 10% para 12% são +2,0 p.p. Estável: variação de até 0,05 p.p., para mais ou para menos. Sem ano anterior: a unidade não tinha valor registrado em <?= $ano-1 ?>, então não há fatia para comparar. Total da unidade: <?= e($reais($totalAnterior)) ?> de <?= e(data_br($periodos[0]).' a '.data_br($periodos[1])) ?> e <?= e($reais($total)) ?> de <?= e(data_br($periodos[2]).' a '.data_br($periodos[3])) ?>.</p>
<?php if ($totalAnterior > 0 && abs($total / $totalAnterior - 1) >= 0.5): ?>
<p class="aviso" role="note">O total da unidade <?= $total < $totalAnterior ? 'caiu' : 'subiu' ?> de <?= e($reais($totalAnterior)) ?> para <?= e($reais($total)) ?> (<?= $total < $totalAnterior ? '−' : '+' ?><?= e(number_format(abs($total / $totalAnterior - 1) * 100, 0, ',', '.')) ?>%). Confira os instrumentos e a cobertura dos dois períodos antes de interpretar as variações de participação.</p>
<?php endif ?>
<div class="fluxo-haltere fluxo-haltere--cabeca" aria-hidden="true"><span class="fluxo-legenda"><svg width="14" height="14"><circle class="fluxo-haltere__antes" cx="7" cy="7" r="5"/></svg> <?= $ano-1 ?> <svg width="14" height="14"><circle class="fluxo-haltere__agora" cx="7" cy="7" r="6"/></svg> <?= $ano ?></span><span class="fluxo-escala"><span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span></span><span class="fluxo-haltere__pct">Fatia da unidade</span><span class="fluxo-haltere__var">Variação (pontos percentuais, p.p.)</span></div>
<ol class="fluxo-halteres"><?php foreach ($fluxos as $r): $ganho = $r['ganho'] ?? null; ?><li class="fluxo-haltere<?= $r['cnpj'] === null ? ' fluxo-haltere--demais' : '' ?>">
<div class="fluxo-haltere__nome"><?php if ($r['cnpj'] !== null): ?><a href="<?= e($url(['unidade'=>$origem,'cnpj'=>$r['cnpj']]).'#instrumentos') ?>"><?= e($r['nome']) ?></a><?php else: ?><b>Demais fornecedores</b><?php endif ?><span class="apoio"><?= e($reais($r['atual'])) ?> em <?= $ano ?></span></div>
<?= $haltere($r['pct_anterior'], (float)$r['pct_atual'], ($ano-1).': '.$pct($r['pct_anterior']).' → '.$ano.': '.$pct($r['pct_atual'])) ?>
<div class="fluxo-haltere__pct"><?= e($pct($r['pct_anterior'])) ?> → <strong><?= e($pct($r['pct_atual'])) ?></strong></div>
<div class="fluxo-haltere__var"><?= e($variacao($ganho)) ?></div>
</li><?php endforeach ?></ol>
<p class="apoio">Até seis empresas, na ordem escolhida em Ordenar por. Demais fornecedores reúne o resto da unidade. Clique no nome para ver os contratos.</p></section>
<?php endif; if ($selecionado): $r=$selecionado; ?>
<section id="instrumentos" class="painel"><h2><?= e($r['nome']) ?></h2><p><?= e($unidade.' · CNPJ '.$r['cnpj']) ?> · <a href="/painel/empresa/<?= e($r['cnpj']) ?>">Abrir ficha</a></p>
<?php foreach (['anterior','atual'] as $p): ?><p><?= $p==='atual'?$ano:$ano-1 ?> · <?= e($reais($r[$p]).' de '.$reais($r['base_'.$p]).' na unidade · '.$pct($r['pct_'.$p])) ?></p><?php endforeach ?>
<details open><summary>Instrumentos dos dois períodos</summary><ul><?php foreach (Fluxos::instrumentos($periodos,$unidade,$r['cnpj']) as $item): ?><li>SIGA <?= (int)$item['codigo'] ?> · <?= e(data_br($item['data_contratacao']).' · '.$reais($item['valor_total']).' · '.($item['processo'] ?: 'Processo não informado')) ?></li><?php endforeach ?></ul></details></section>
<?php endif ?>
<section class="painel"><h2>Unidades e fornecedores</h2><p><?= count($lista) ?> pares de unidade e CNPJ no período atual. A lista cobre sociedades limitadas e anônimas identificadas na Receita. Todos os fornecedores elegíveis entram no total da unidade. Crescimento pode refletir um único contrato, mudança do objeto ou redução do volume contratado pela unidade.</p>
<div tabindex="0" role="region" aria-label="Tabela comparativa" class="fluxos-tabela"><table class="tabela"><thead><tr><th>Fornecedor e unidade</th><th>Instrumentos</th><th>Valor atual</th><th>Participação em <?= $ano-1 ?></th><th>Participação em <?= $ano ?></th><th>Variação (pontos percentuais, p.p.)</th></tr></thead><tbody>
<?php foreach (array_slice($lista,25*($pagina-1),25) as $r): ?><tr><td><a href="<?= e($url(['unidade'=>$r['unidade'],'cnpj'=>$r['cnpj']]).'#instrumentos') ?>"><?= e($r['nome']) ?></a><br><?= e($r['unidade']) ?></td><td><?= $r['n'] ?></td><td><?= e($reais($r['atual'])) ?></td><td><?= e($pct($r['pct_anterior'])) ?></td><td><?= e($pct($r['pct_atual'])) ?></td><td><?= $r['ganho']===null?'Sem ano anterior':e(number_format($r['ganho'],1,',','.').' p.p.') ?></td></tr><?php endforeach ?></tbody></table></div>
<p><?php if ($pagina>1): ?><a href="<?= e($url(['pagina'=>$pagina-1])) ?>">Anterior</a> · <?php endif ?>Página <?= $pagina ?> de <?= $paginas ?><?php if ($pagina<$paginas): ?> · <a href="<?= e($url(['pagina'=>$pagina+1])) ?>">Próxima</a><?php endif ?></p></section>
<?php
$titulo='Fluxos de contratação';
$conteudo=ob_get_clean();
require __DIR__.'/_layout.php';
