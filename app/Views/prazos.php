<?php
/**
 * Prazos e compromissos: o que vence, quando, e o contexto de cada um.
 *
 * Página pública: os prazos vêm só dos extratos já publicados no Diário. A
 * tela responde a três perguntas, nesta ordem: quantos vencem logo (os números do topo), como os vencimentos se
 * distribuem no tempo (o gráfico), e o que é cada um (a tabela).
 *
 * O GRÁFICO É SVG FEITO AQUI, sem biblioteca e sem script. São colunas por mês,
 * seis meses para trás e dezoito para a frente, empilhadas pela faixa de
 * urgência. A cor segue a urgência e vem sempre com rótulo; o detalhe de cada
 * mês aparece ao passar o mouse, e a tabela logo abaixo é a versão que não
 * depende de enxergar cor.
 *
 * As quatro cores passaram pelo validador de paleta da skill de visualização:
 * vizinhas separadas por ΔE 19 para quem vê todas as cores e 13 para daltônicos,
 * todas acima de 3:1 contra o fundo. O cinza de "já venceu" lê como cinza de
 * propósito — é contexto, e não alerta.
 *
 */
declare(strict_types=1);
ob_start();

$hoje = new DateTimeImmutable('today');
$primeiro = $hoje->modify('first day of this month')->modify('-6 months');
$ultimo = $hoje->modify('first day of this month')->modify('+18 months')->modify('last day of this month');
// $secti e $base vêm da rota (public/index.php): /prazos (governo inteiro, por padrão) ou /transparencia/secti/prazos (SECTI e vinculadas).
$secti ??= false;
$base ??= $secti ? Acervo::SECAO_SECTI . '/prazos' : '/prazos';
$rota = $base;   // $base é reusada pelo gráfico mais abaixo; $rota guarda o endereço da página
$pref = $secti ? Acervo::SECAO_SECTI : '';
$recorte = is_string($_GET['recorte'] ?? null) ? $_GET['recorte'] : '';
if (!Empresas::recorteValido($recorte, $secti) && !($secti && $recorte === 'cti')) {
    $recorte = Empresas::recortePadrao($secti);
}

$itens = Interno::prazos($primeiro->format('Y-m-d'), $ultimo->format('Y-m-d'), $recorte);

// A ÁREA DOS TAC, NO TOPO
//
// Pedido do João em 2026-10-03: o TAC da FAETEC com a Defensoria (18/08/2026)
// dá 90 dias para abrir o concurso, e quem recebe o pedido de conferir precisa
// achá-lo sem procurar. Sai da busca, com o mesmo filtro de `/busca?tac=1`.
//
// O que isto NÃO é: o prazo de cada TAC. Ele está no termo, que o Diário em
// geral não publica. Aqui estão as matérias que citam um TAC, para abrir e ler.
// O Radar de TAC é da SECTI: a faixa só aparece em /transparencia/secti/prazos.
$tacs = $secti ? Acervo::buscar(['tac' => '1', 'de' => $hoje->modify('-12 months')->format('Y-m-d'),
                        'ordem' => 'data', 'dir' => 'desc']) : null;

$PRAZOS = [
    'semana'   => ['vencem esta semana', 0, 7],
    'mes'      => ['vencem em até 30 dias', 0, 30],
    'trimestre' => ['vencem em até 90 dias', 0, 90],
    'futuros'  => ['ainda por vencer', 0, PHP_INT_MAX],
    'vencidos' => ['venceram nos últimos 6 meses', PHP_INT_MIN, -1],
];
$dias_de = static fn (array $i): int => (int) $hoje->diff(new DateTimeImmutable($i['fim']))->format('%r%a');
$contagem = array_fill_keys(array_keys($PRAZOS), 0);
foreach ($itens as $i) {
    foreach ($PRAZOS as $k => [, $de, $ate]) {
        $d = $dias_de($i);
        $contagem[$k] += $d >= $de && $d <= $ate;
    }
}
// O cartão clicado filtra a lista, a linha do tempo e o gráfico; os números
// dos cartões continuam sendo os do total.
$prazo = (string) ($_GET['prazo'] ?? '');
if (isset($PRAZOS[$prazo])) {
    [, $de, $ate] = $PRAZOS[$prazo];
    $itens = array_values(array_filter($itens, static fn ($i) => $dias_de($i) >= $de && $dias_de($i) <= $ate));
} else {
    $prazo = '';
}
$link = static fn (string $p): string => $rota . '?' . http_build_query(array_filter(['recorte' => $recorte, 'prazo' => $p]));

$FAIXAS = [
    'alerta'  => 'Vence em até 90 dias',
    'ano'     => 'Vence em até 1 ano',
    'depois'  => 'Vence depois de 1 ano',
    'vencido' => 'Já venceu',
];
$por_faixa = array_fill_keys(array_keys($FAIXAS), []);
$por_mes = [];
foreach ($itens as $i) {
    $f = Interno::faixa($i['fim'], $hoje);
    $i['faixa'] = $f;
    $i['dias'] = (int) $hoje->diff(new DateTimeImmutable($i['fim']))->format('%r%a');
    $por_faixa[$f][] = $i;
    $por_mes[substr($i['fim'], 0, 7)][$f] = ($por_mes[substr($i['fim'], 0, 7)][$f] ?? 0) + 1;
}

// --------------------------------------------------------------- o gráfico
$MES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
$MES_LONGO = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto',
              'setembro', 'outubro', 'novembro', 'dezembro'];
$meses = [];
for ($m = $primeiro; $m <= $ultimo; $m = $m->modify('+1 month')) {
    $meses[] = $m;
}
$L = 34; $R = 6; $T = 18; $B = 38; $W = 960; $H = 250;
$largura = $W - $L - $R;
$altura = $H - $T - $B;
$faixa_x = $largura / count($meses);
$barra = min(26, $faixa_x * 0.62);
$maior = max([1, ...array_map('array_sum', $por_mes ?: [[0]])]);
$teto = $maior <= 5 ? $maior : (int) (ceil($maior / 5) * 5);
$y = static fn (float $v): float => $T + $altura - $altura * $v / $teto;
$ORDEM = ['vencido', 'alerta', 'ano', 'depois'];

$svg = [];
foreach ([0, $teto / 2, $teto] as $g) {
    $gy = round($y($g), 1);
    $svg[] = "<line class=\"grade\" x1=\"$L\" x2=\"" . ($W - $R) . "\" y1=\"$gy\" y2=\"$gy\"/>";
    $svg[] = '<text class="eixo" x="' . ($L - 6) . '" y="' . ($gy + 4) . '" text-anchor="end">'
        . e(rtrim(rtrim(number_format($g, 1, ',', ''), '0'), ',')) . '</text>';
}
foreach ($meses as $k => $m) {
    $cx = $L + $faixa_x * ($k + 0.5);
    $chave = $m->format('Y-m');
    $contas = $por_mes[$chave] ?? [];
    $total = array_sum($contas);
    $partes = [];
    foreach ($ORDEM as $f) {
        if (!empty($contas[$f])) {
            $partes[] = $contas[$f] . ' ' . mb_strtolower($FAIXAS[$f]);
        }
    }
    $dica = $MES_LONGO[(int) $m->format('n') - 1] . ' de ' . $m->format('Y') . ': '
        . ($total === 0 ? 'nenhum vencimento' : $total . ($total === 1 ? ' vence' : ' vencem')
        . ' — ' . implode('; ', $partes));
    $svg[] = '<g class="mes"><title>' . e($dica) . '</title>';
    // A área de toque é a coluna inteira, e não só a barra: mês com um
    // vencimento só teria dois pixels para apontar.
    $svg[] = '<rect class="alvo" x="' . round($L + $faixa_x * $k, 1) . "\" y=\"$T\" width=\""
        . round($faixa_x, 1) . "\" height=\"$altura\"/>";
    $base = $T + $altura;
    $x0 = $cx - $barra / 2;
    $x1 = $cx + $barra / 2;
    $visiveis = array_values(array_filter($ORDEM, static fn ($f) => !empty($contas[$f])));
    foreach ($visiveis as $n => $f) {
        $h = $altura * $contas[$f] / $teto;
        // 2 px de fundo entre um segmento e o de baixo, para a borda se ver
        // sem depender da cor.
        $yb = $base - ($n > 0 ? 2 : 0);
        $yt = min($base - $h, $yb - 1);
        if ($n === count($visiveis) - 1) {
            // Ponta arredondada só no segmento de cima, o que encosta no ar; a
            // base fica reta, apoiada no eixo.
            $r = min(4, ($yb - $yt) / 2, $barra / 2);
            $svg[] = sprintf(
                '<path class="seg seg--%s" d="M%.1f %.1f V%.1f Q%.1f %.1f %.1f %.1f H%.1f Q%.1f %.1f %.1f %.1f V%.1f Z"/>',
                $f, $x0, $yb, $yt + $r, $x0, $yt, $x0 + $r, $yt, $x1 - $r, $x1, $yt, $x1, $yt + $r, $yb
            );
        } else {
            $svg[] = sprintf('<rect class="seg seg--%s" x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>',
                $f, $x0, $yt, $barra, $yb - $yt);
        }
        $base -= $h;
    }
    $svg[] = '</g>';
    $svg[] = '<text class="eixo" x="' . round($cx, 1) . '" y="' . ($T + $altura + 15) . '" text-anchor="middle">'
        . $MES[(int) $m->format('n') - 1] . '</text>';
    if ($k === 0 || $m->format('n') === '1') {
        $svg[] = '<text class="eixo eixo--ano" x="' . round($cx, 1) . '" y="' . ($T + $altura + 30)
            . '" text-anchor="middle">' . $m->format('Y') . '</text>';
    }
}
// A linha de hoje, no ponto do mês em que hoje está.
$k_hoje = (int) (($hoje->format('Y') - $primeiro->format('Y')) * 12 + $hoje->format('n') - $primeiro->format('n'));
$hx = round($L + $faixa_x * ($k_hoje + ($hoje->format('j') - 1) / (int) $hoje->format('t')), 1);
$svg[] = "<line class=\"hoje\" x1=\"$hx\" x2=\"$hx\" y1=\"" . ($T - 6) . '" y2="' . ($T + $altura) . '"/>';
$svg[] = "<text class=\"hoje__rotulo\" x=\"$hx\" y=\"" . ($T - 8) . '" text-anchor="middle">hoje</text>';

// ------------------------------------------- a linha do tempo, um ponto por prazo
$JANELA = 180;
$alem = 0;
$pontos = [];
$pilha = [];
$LT = 14; $RT = 14; $WT = 960; $R_PONTO = 6;
$cands = [];
foreach ($itens as $i) {
    $dias = (int) $hoje->diff(new DateTimeImmutable($i['fim']))->format('%r%a');
    if ($dias < 0) {
        continue;
    }
    if ($dias > $JANELA) {
        $alem++;
        continue;
    }
    $px = round($LT + ($WT - $LT - $RT) * $dias / $JANELA, 1);
    // Pontos que caem na mesma coluna sobem um sobre o outro, para nenhum
    // esconder o de baixo.
    $col = (int) floor($px / ($R_PONTO * 2 + 1));
    $n = $pilha[$col] = ($pilha[$col] ?? -1) + 1;
    $cands[] = [$i, $px, $n];
}
// A altura acompanha a coluna mais cheia: com altura fixa, os pontos de cima
// batiam no teto e se sobrepunham.
$HT = 50 + (max([0, ...$pilha]) + 1) * ($R_PONTO * 2 + 1);
foreach ($cands as [$i, $px, $n]) {
    $pontos[] = sprintf(
        '<circle class="ponto ponto--%s" cx="%.1f" cy="%.1f" r="%d"><title>%s</title></circle>',
        Interno::faixa($i['fim'], $hoje), $px, $HT - 26 - $n * ($R_PONTO * 2 + 1), $R_PONTO,
        e(data_br($i['fim']) . ' — ' . ($i['instrumento'] ?: 'Instrumento') . ' — ' . mb_substr((string) $i['partes'], 0, 120))
    );
}
$marcas_t = [];
foreach ([0, 30, 60, 90, 120, 150, 180] as $d) {
    $mx = round($LT + ($WT - $LT - $RT) * $d / $JANELA, 1);
    $marcas_t[] = "<line class=\"grade\" x1=\"$mx\" x2=\"$mx\" y1=\"" . ($HT - 22) . "\" y2=\"" . ($HT - 16) . "\"/>"
        . "<text class=\"eixo\" x=\"$mx\" y=\"" . ($HT - 4) . "\" text-anchor=\"" . ($d === 0 ? 'start' : ($d === $JANELA ? 'end' : 'middle')) . "\">"
        . ($d === 0 ? 'hoje' : "+{$d} d") . '</text>';
}

$resumo_grafico = sprintf(
    '%d instrumentos vencem entre %s e %s: %d em até 90 dias, %d em até 1 ano, %d depois, e %d já venceram nos últimos seis meses.',
    count($itens), $MES[(int) $primeiro->format('n') - 1] . '/' . $primeiro->format('Y'),
    $MES[(int) $ultimo->format('n') - 1] . '/' . $ultimo->format('Y'),
    count($por_faixa['alerta']), count($por_faixa['ano']), count($por_faixa['depois']), count($por_faixa['vencido'])
);

$falta = static function (int $dias): string {
    if ($dias < 0) {
        return 'venceu há ' . -$dias . ($dias === -1 ? ' dia' : ' dias');
    }
    return $dias === 0 ? 'vence hoje' : 'faltam ' . $dias . ($dias === 1 ? ' dia' : ' dias');
};
?>

<header class="cabeca">
  <h1>Prazos e compromissos</h1>
  <p class="apoio">
    Os contratos, convênios, acordos e termos aditivos publicados no Diário
    <?= $secti ? 'pela SECTI e pelas vinculadas' : 'pelo Poder Executivo do Estado do Rio de Janeiro' ?>, pela
    data em que acabam. Para que nenhum compromisso vença sem que ninguém perceba.
    As parcerias da SECTI com instituições estão reunidas em <a href="<?= Acervo::SECAO_SECTI ?>/acordos">Acordos</a>.
  </p>
</header>

<?php if ($secti): ?>
<aside class="tac-faixa" aria-labelledby="tac-titulo">
  <div class="tac-faixa__linha">
    <strong id="tac-titulo">TAC</strong>
    <span class="tac-faixa__conta">
<?php if ($tacs['total']): ?>
      <?= number_format($tacs['total'], 0, ',', '.') ?> matérias nos últimos 12 meses citam um termo de ajustamento de conduta
<?php else: ?>
      Nenhuma matéria nos últimos 12 meses cita um termo de ajustamento de conduta
<?php endif; ?>
    </span>
    <a href="<?= Acervo::SECAO_SECTI ?>/tac">Radar de TAC da SECTI e vinculadas</a>
    <form class="tac-busca" action="/busca" method="get" role="search">
      <input type="hidden" name="tac" value="1">
      <label for="tac-q" class="oculto-visualmente">Filtrar os TAC por nome ou assunto</label>
      <input id="tac-q" type="search" name="q" placeholder="Filtrar por nome (ex.: FAETEC)">
      <button type="submit" class="botao-leve">Buscar</button>
    </form>
  </div>
<?php if ($tacs['itens']): ?>
  <details class="tac-detalhe">
    <summary>Ver os mais recentes</summary>
    <p class="apoio">
      O prazo de um TAC está no próprio termo, que o Diário em geral não publica:
      abra a matéria para ver a data de assinatura e conte o prazo a partir dela.
    </p>
    <ol class="tac-lista">
<?php foreach (array_slice($tacs['itens'], 0, 8) as $t): ?>
      <li>
        <strong><?= data_br($t['data_pub']) ?></strong>
        <a href="/ato/<?= e($t['id']) ?>"><?= e($t['tipo'] ? $t['tipo'] . ' ' . $t['numero'] : (rotulo_legivel($t['rotulo']) ?: 'Matéria')) ?></a>
        <span class="apoio"><?= e(orgao_curto($t['orgao'])) ?></span>
      </li>
<?php endforeach; ?>
    </ol>
    <p><a href="<?= e(url_com(['tac' => 1, 'de' => $hoje->modify('-12 months')->format('Y-m-d')], '/busca')) ?>">Ver as <?= number_format($tacs['total'], 0, ',', '.') ?> matérias com o trecho de cada uma</a></p>
  </details>
<?php endif; ?>
</aside>
<?php endif; ?>

<form class="quadro quadro--filtros filtro-interno" action="<?= e($rota) ?>" method="get">
<?php if ($prazo): ?>
  <input type="hidden" name="prazo" value="<?= e($prazo) ?>">
<?php endif; ?>
  <p class="campo">
    <label for="recorte">Entidade</label>
    <select id="recorte" name="recorte" data-aplica>
<?php foreach (Contratacoes::opcoesRecorte($secti) as $grupo => $opcoes): if (!$opcoes) { continue; } ?>
      <optgroup label="<?= e($grupo) ?>">
<?php foreach ($opcoes as $chave => $nome): ?>
        <option value="<?= e($chave) ?>"<?= $recorte === $chave ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
<?php if ($secti && $grupo === 'SECTI e vinculadas'): ?>
        <option value="cti"<?= $recorte === 'cti' ? ' selected' : '' ?>>Todo o recorte de ciência, tecnologia e inovação</option>
<?php endif; ?>
      </optgroup>
<?php endforeach; ?>
    </select>
  </p>
  <noscript><button type="submit" class="botao-leve">Mostrar</button></noscript>
</form>

<div class="numeros-prazo">
<?php foreach ($PRAZOS as $k => [$rotulo]): ?>
<?php $faixa = ['semana' => 'alerta', 'mes' => 'alerta', 'trimestre' => 'alerta', 'futuros' => 'ano', 'vencidos' => 'vencido'][$k]; ?>
  <a class="numero-prazo<?= in_array($k, ['semana', 'mes'], true) && $contagem[$k] > 0 ? ' numero-prazo--alerta' : '' ?>"
     href="<?= e($link($prazo === $k ? '' : $k)) ?>"<?= $prazo === $k ? ' aria-current="true" title="Clique para tirar o filtro"' : '' ?>>
    <strong><?= $contagem[$k] ?></strong>
    <span><span class="marca-faixa marca-faixa--<?= $faixa ?>" aria-hidden="true"></span><?= e($rotulo) ?></span>
  </a>
<?php endforeach; ?>
</div>
<?php if ($prazo): ?>
<p class="apoio">Filtro ativo: <?= e($PRAZOS[$prazo][0]) ?> (<?= count($itens) ?>).
  <a href="<?= e($link('')) ?>">Ver todos</a></p>
<?php endif; ?>

<figure class="quadro grafico-prazos">
  <figcaption>
    <strong>Linha do tempo — próximos <?= $JANELA ?> dias</strong>
    <span class="apoio"><?= count($pontos) ?> compromissos, um ponto cada<?= $alem ? '; mais ' . $alem . ' vencem depois desta janela (veja abaixo)' : '' ?>. Passe o mouse sobre um ponto.</span>
  </figcaption>
  <ul class="legenda">
    <li><span class="marca-faixa marca-faixa--alerta" aria-hidden="true"></span>Vence em até 90 dias</li>
    <li><span class="marca-faixa marca-faixa--ano" aria-hidden="true"></span>Vence em até 1 ano</li>
  </ul>
  <svg viewBox="0 0 <?= $WT ?> <?= $HT ?>" role="img" class="grafico"
       aria-label="<?= e(count($pontos) . ' compromissos vencem nos próximos ' . $JANELA . ' dias; a lista completa está abaixo.') ?>">
    <line class="grade" x1="<?= $LT ?>" x2="<?= $WT - $RT ?>" y1="<?= $HT - 22 ?>" y2="<?= $HT - 22 ?>"/>
    <?= implode("
    ", $marcas_t) ?>
    <?= implode("
    ", $pontos) ?>
  </svg>
</figure>

<figure class="quadro grafico-prazos">
  <figcaption>
    <strong>Vencimentos por mês</strong>
    <span class="apoio">Passe o mouse sobre um mês para ver o detalhe.</span>
  </figcaption>
  <ul class="legenda">
<?php foreach ($ORDEM as $f): ?>
    <li><span class="marca-faixa marca-faixa--<?= $f ?>" aria-hidden="true"></span><?= e($FAIXAS[$f]) ?></li>
<?php endforeach; ?>
  </ul>
  <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="<?= e($resumo_grafico) ?>" class="grafico">
    <?= implode("\n    ", $svg) ?>
  </svg>
</figure>

<?php if (!$itens): ?>
<div class="quadro vazio">
  <p class="vazio__titulo">Nenhum prazo nesta janela.</p>
  <p class="vazio__dica">
    Ou os prazos ainda não foram lidos do acervo, ou nenhum extrato publicado
    tem vigência que termine entre <?= data_br($primeiro->format('Y-m-d')) ?> e
    <?= data_br($ultimo->format('Y-m-d')) ?>.
  </p>
</div>
<?php endif; ?>

<?php foreach (['alerta', 'ano', 'depois', 'vencido'] as $f): ?>
<?php if ($por_faixa[$f]): ?>
<section class="quadro faixa-prazos">
  <h2><span class="marca-faixa marca-faixa--<?= $f ?>" aria-hidden="true"></span><?= e($FAIXAS[$f]) ?>
    <span class="apoio">(<?= count($por_faixa[$f]) ?>)</span></h2>
  <div class="tabela-rolante">
  <table class="tabela-atos tabela-prazos">
    <thead>
      <tr>
        <th scope="col" class="col-data">Termina</th>
        <th scope="col">Instrumento e partes</th>
        <th scope="col">Objeto</th>
        <th scope="col" class="col-valor">Valor</th>
        <th scope="col" class="col-acao">Fonte</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($f === 'vencido' ? array_reverse($por_faixa[$f]) : $por_faixa[$f] as $i): ?>
      <tr>
        <td class="col-data">
          <strong><?= data_br($i['fim']) ?></strong>
          <span class="apoio prazo-falta"><?= e($falta($i['dias'])) ?></span>
        </td>
        <td>
          <span class="especie__nome"><?= e($i['instrumento'] ?: 'Instrumento sem nome no extrato') ?></span>
          <p class="ementa"><?= e($i['partes'] ?: '') ?></p>
        </td>
        <td><p class="ementa" title="<?= e($i['objeto'] ?? '') ?>"><?= e($i['objeto'] ?: '—') ?></p></td>
        <td class="col-valor"><?= e($i['valor'] ?: '—') ?></td>
        <td class="col-acao">
          <a href="/ato/<?= e($i['ato_id']) ?>">Ver extrato<span class="oculto-visualmente"> de <?= e($i['instrumento'] ?? '') ?></span> <span aria-hidden="true">›</span></a>
          <span class="apoio prazo-como" title="De onde saiu a data de término"><?= e($i['como']) ?></span>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php endif; ?>
<?php endforeach; ?>

<div class="ressalva prosa">
  <p>
    <strong>De onde vêm estes prazos.</strong> Dos extratos publicados no Diário
    Oficial. Um compromisso cujo extrato saiu antes do período que o acervo cobre
    não aparece aqui — por isso o acervo está sendo estendido para os anos
    anteriores.
  </p>
  <p>
    Vale um por processo: quando o contrato foi prorrogado, conta o termo aditivo
    mais recente. E a data de término, quando o extrato não a escreve por extenso,
    é calculada — a coluna "Fonte" diz de onde saiu cada uma.
  </p>
</div>

<script src="<?= e(ativo('/assets/js/busca.js')) ?>" defer></script>

<?php
$conteudo = ob_get_clean();
$titulo = 'Prazos e compromissos';
$larga = true;
require __DIR__ . '/layout.php';
