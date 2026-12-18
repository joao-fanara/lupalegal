<?php
/**
 * Prazos críticos do painel: o que vence, o que venceu, o que não tem vigência lida e o que está inconsistente.
 *
 * A tela é uma sala de situação, não um cadastro: mostra o fato e a origem, e não registra providência, responsável ou
 * reunião. O que os dados não sustentam (saldo de obra, execução, envio de informações) fica dito na própria página.
 *
 * @var array $acesso
 * @var string $csrf
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$opcoesPastas = Prazos::opcoesPastas();
$f = Prazos::filtros($_GET);
$rotuloPasta = $opcoesPastas[$f['pasta']] ?? 'Todas as pastas';
$d = Prazos::dados((string) $f['pasta'], isset($_GET['atualizar']));
$lista = Prazos::filtrar($d['itens'], $f);
$r = $d['resumo'];
$fmt = static fn (int $n): string => number_format($n, 0, ',', '.');
$link = static fn (array $mudancas = []): string => Prazos::url($f, $mudancas);
$rotuloDias = static function (?int $dias): string {
    if ($dias === null) {
        return 'sem vigência lida';
    }
    if ($dias === 0) {
        return 'vence hoje';
    }
    if ($dias > 0) {
        return 'vence em ' . $dias . ($dias === 1 ? ' dia' : ' dias');
    }
    $n = abs($dias);
    return 'venceu há ' . $n . ($n === 1 ? ' dia' : ' dias');
};
$urlContrato = static fn (array $i): string => '/painel/contrato?' . http_build_query(['chave' => (string) $i['chave']]);
$urlAto = static fn (string $id): string => '/ato/' . rawurlencode($id);
$dataHora = static fn (?string $s): string => $s
    ? (strlen($s) > 10 ? date('d/m/Y H:i', (int) strtotime($s)) : data_br($s))
    : 'sem data';
$listaObras = array_slice(Prazos::filtrar($d['itens'], ['janela' => '90', 'tipo' => '', 'continuado' => false, 'obra' => true, 'q' => '', 'pagina' => 1, 'pasta' => $f['pasta']])['itens'], 0, 5);
$listaContinuados = array_slice(Prazos::filtrar($d['itens'], ['janela' => '90', 'tipo' => '', 'continuado' => true, 'obra' => false, 'q' => '', 'pagina' => 1, 'pasta' => $f['pasta']])['itens'], 0, 5);
$hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
$selecionados = Prazos::selecionar($d['itens'], $f);
$grafico = Prazos::porMes($selecionados, $hoje);
$graficoW = 960; $graficoH = 250; $graficoL = 44; $graficoR = 14; $graficoTop = 18; $graficoBase = 34;
$graficoN = max(1, count($grafico['meses']));
$faixaX = ($graficoW - $graficoL - $graficoR) / $graficoN;
$barraW = $faixaX * 0.56;
$altura = $graficoH - $graficoTop - $graficoBase;
$tons = ['baixo', 'medio', 'alerta', 'vencido'];
$graficoSvg = [];
foreach ($grafico['meses'] as $idx => $m) {
    $cx = $graficoL + $faixaX * ($idx + 0.5);
    $x = $cx - $barraW / 2;
    $y = $graficoH - $graficoBase;
    $graficoSvg[] = '<g><title>' . e($m['rotulo'] . ': ' . $m['total'] . ' vencimento(s)') . '</title>';
    foreach ($tons as $faixa) {
        $c = (int) ($m['faixas'][$faixa] ?? 0);
        if ($c === 0) { continue; }
        $h = $altura * $c / $grafico['max'];
        $y -= $h;
        $graficoSvg[] = sprintf('<rect class="seg-mes seg-mes--%s" x="%.1f" y="%.1f" width="%.1f" height="%.1f"/>',
            $faixa, $x, $y + 1, $barraW, max(1, $h - 2));
    }
    $graficoSvg[] = '<text class="eixo" x="' . round($cx, 1) . '" y="' . ($graficoH - $graficoBase + 18) . '" text-anchor="middle">' . e($m['rotulo']) . '</text></g>';
}
$filtrosAtivos = [];
if ($f['janela'] !== '90') { $filtrosAtivos[] = 'janela'; }
if ($f['tipo'] !== '') { $filtrosAtivos[] = 'tipo'; }
if ($f['pasta'] !== '') { $filtrosAtivos[] = 'pasta: ' . $rotuloPasta; }
if ($f['q'] !== '') { $filtrosAtivos[] = 'busca'; }
if ($f['continuado']) { $filtrosAtivos[] = 'serviço continuado'; }
if ($f['obra']) { $filtrosAtivos[] = 'obra'; }
ob_start();
?>
<h1 class="titulo">Prazos críticos</h1>
<p class="prosa">Contratos e atas do Estado com vigência na janela de atenção: vencidos nos últimos 90 dias e futuros em até 90 dias. Pasta: <strong><?= e($rotuloPasta) ?></strong>. A página mostra o fato, a data e o ato que o publicou; <strong>não registra providência nem responsável</strong> e não muda o score.</p>
<p class="apoio">Cálculo em <?= e((string) $d['calculado']) ?> · Diário até <?= e(data_br($d['fontes']['diario'])) ?> · <?= $fmt((int) $r['total']) ?> contratos e atas na janela, <?= $fmt((int) $r['sem_prazo']) ?> sem vigência lida. Um item por contrato ou ata; original e aditivos ficam juntos, e vale o último instrumento com prazo.</p>

<?php
// RF-NAR-5: de que se compõe o total. Só mostra se a conta fecha (um item rescindido com data invertida, por exemplo, está fora do total e a quebraria).
$vencidosA = (int) $r['vencidos90']; $venceB = (int) $r['ate90']; $semC = (int) $r['sem_prazo']; $invertD = (int) $r['inconsistentes'];
if ($vencidosA + $venceB + $semC + $invertD === (int) $r['total']): ?>
<p class="apoio">Os <?= $fmt((int) $r['total']) ?> na janela são: <?= $fmt($vencidosA) ?> vencidos nos últimos 90 dias, <?= $fmt($venceB) ?> a vencer em até 90 dias (os de 30 e 60 dias estão dentro destes), <?= $fmt($semC) ?> sem vigência lida e <?= $fmt($invertD) ?> com datas invertidas.</p>
<?php endif; ?>
<section class="numeros" aria-label="Agenda de prazos conhecidos">
  <a class="painel numero numero--grande numero--alto" href="<?= e($link(['janela' => 'vencidos', 'pagina' => 1])) ?>">
    <strong><?= $fmt((int) $r['vencidos90']) ?></strong><span>vencidos nos últimos 90 dias</span>
  </a>
  <a class="painel numero numero--grande numero--medio" href="<?= e($link(['janela' => '30', 'pagina' => 1])) ?>">
    <strong><?= $fmt((int) $r['ate30']) ?></strong><span>vencem em até 30 dias</span>
  </a>
  <a class="painel numero numero--grande" href="<?= e($link(['janela' => '60', 'pagina' => 1])) ?>">
    <strong><?= $fmt((int) $r['ate60']) ?></strong><span>vencem em até 60 dias</span>
  </a>
  <a class="painel numero numero--grande" href="<?= e($link(['janela' => '90', 'pagina' => 1])) ?>">
    <strong><?= $fmt((int) $r['ate90']) ?></strong><span>vencem em até 90 dias</span>
  </a>
  <a class="painel numero numero--grande" href="<?= e($link(['janela' => '90', 'continuado' => true, 'pagina' => 1])) ?>">
    <strong><?= $fmt((int) $r['continuados90']) ?></strong><span>serviços continuados na janela</span>
  </a>
</section>
<h2 class="subtitulo" id="pz-sanear">Para sanear</h2>
<p class="apoio">Não são prazos a cumprir: são contratos e atas cujos dados de vigência faltam ou estão inconsistentes, a conferir no Diário.</p>
<section class="numeros" aria-labelledby="pz-sanear">
  <a class="painel numero numero--grande" href="<?= e($link(['janela' => 'sem', 'pagina' => 1])) ?>">
    <strong><?= $fmt((int) $r['sem_prazo']) ?></strong><span>sem vigência lida</span>
  </a>
  <div class="painel numero numero--grande">
    <strong><?= $fmt((int) $r['inconsistentes']) ?></strong><span>datas invertidas no Diário</span>
  </div>
</section>
<ul class="numeros-sec" aria-label="Outros números">
  <li><strong><?= $fmt((int) $r['obras90']) ?></strong> <span>obras na janela (sem saldo calculado)</span></li>
  <li><strong><?= $fmt((int) $d['pncp_total']) ?></strong> <span>publicações do PNCP antes da assinatura</span></li>
</ul>

<div class="corpo">
  <div class="corpo__principal">
    <section class="painel" aria-labelledby="pz-filtros">
      <h2 id="pz-filtros">Filtrar</h2>
      <form class="filtros filtros--prazos" action="/painel/prazos" method="get">
        <p class="campo"><label for="pz-janela">Janela</label><select id="pz-janela" name="janela">
          <option value="90"<?= $f['janela'] === '90' ? ' selected' : '' ?>>90 dias (vencidos recentes e futuros)</option>
          <option value="30"<?= $f['janela'] === '30' ? ' selected' : '' ?>>Vencem em até 30 dias</option>
          <option value="60"<?= $f['janela'] === '60' ? ' selected' : '' ?>>Vencem em até 60 dias</option>
          <option value="vencidos"<?= $f['janela'] === 'vencidos' ? ' selected' : '' ?>>Vencidos nos últimos 90 dias</option>
          <option value="sem"<?= $f['janela'] === 'sem' ? ' selected' : '' ?>>Sem vigência lida</option>
        </select></p>
        <p class="campo"><label for="pz-tipo">Tipo</label><select id="pz-tipo" name="tipo">
          <option value="">Todos</option>
          <option value="contrato"<?= $f['tipo'] === 'contrato' ? ' selected' : '' ?>>Contrato</option>
          <option value="ata"<?= $f['tipo'] === 'ata' ? ' selected' : '' ?>>Ata de registro de preços</option>
        </select></p>
        <p class="campo"><label for="pz-pasta">Pasta</label><select id="pz-pasta" name="pasta">
<?php foreach ($opcoesPastas as $slug => $nome): ?>
          <option value="<?= e((string) $slug) ?>"<?= $f['pasta'] === (string) $slug ? ' selected' : '' ?>><?= e((string) $nome) ?></option>
<?php endforeach; ?>
        </select></p>
        <p class="campo campo--busca"><label for="pz-q">Busca</label><input id="pz-q" type="search" name="q" value="<?= e((string) $f['q']) ?>" maxlength="120" placeholder="número, objeto, processo ou parte"></p>
        <p class="campo campo--acoes"><button type="submit" class="botao">Aplicar</button> <a href="/painel/prazos">Limpar</a></p>
        <p class="campo campo--checks">
          <label><input type="checkbox" name="continuado" value="1"<?= $f['continuado'] ? ' checked' : '' ?>> Só serviço continuado</label>
          <label><input type="checkbox" name="obra" value="1"<?= $f['obra'] ? ' checked' : '' ?>> Só obra</label>
        </p>
      </form>
      <?php if ($filtrosAtivos): ?>
      <p class="apoio">Filtros ativos: <?= e(implode(', ', $filtrosAtivos)) ?> · <?= $fmt((int) $lista['total']) ?> encontrados.</p>
      <?php endif; ?>
    </section>

    <figure class="painel grafico-mes" aria-labelledby="pz-grafico">
      <figcaption><strong id="pz-grafico">Vencimentos por mês</strong>
        <span class="apoio">Barras empilhadas por urgência; a tabela abaixo é a lista completa do filtro.</span>
      </figcaption>
      <ul class="legenda">
        <li><span class="marca-faixa marca-faixa--vencido" aria-hidden="true"></span>Já venceu</li>
        <li><span class="marca-faixa marca-faixa--alerta" aria-hidden="true"></span>Até 30 dias</li>
        <li><span class="marca-faixa marca-faixa--medio" aria-hidden="true"></span>31 a 60 dias</li>
        <li><span class="marca-faixa marca-faixa--baixo" aria-hidden="true"></span>61 a 90 dias</li>
      </ul>
<?php if ($grafico['total'] > 0): ?>
      <div class="grafico-mes__rolagem" tabindex="0" aria-label="Gráfico de vencimentos por mês, com rolagem horizontal">
      <svg viewBox="0 0 <?= $graficoW ?> <?= $graficoH ?>" role="img" aria-label="<?= e($grafico['total'] . ' vencimentos no gráfico; ' . $grafico['fora'] . ' fora do período.') ?>">
        <line class="grade" x1="<?= $graficoL ?>" x2="<?= $graficoW - $graficoR ?>" y1="<?= $graficoH - $graficoBase ?>" y2="<?= $graficoH - $graficoBase ?>"/>
        <line class="grade" x1="<?= $graficoL ?>" x2="<?= $graficoW - $graficoR ?>" y1="<?= $graficoTop ?>" y2="<?= $graficoTop ?>"/>
        <text class="eixo" x="<?= $graficoL - 6 ?>" y="<?= $graficoH - $graficoBase + 4 ?>" text-anchor="end">0</text>
        <text class="eixo" x="<?= $graficoL - 6 ?>" y="<?= $graficoTop + 4 ?>" text-anchor="end"><?= (int) $grafico['max'] ?></text>
        <?= implode("\n        ", $graficoSvg) ?>
      </svg>
      </div>
<?php else: ?>
      <p class="apoio">Nenhum vencimento com data no período do gráfico.<?= $grafico['fora'] ? ' ' . $grafico['fora'] . ' item(ns) sem data ou fora do período.' : '' ?></p>
<?php endif; ?>
      <p class="apoio"><?= $grafico['total'] ?> vencimento(s) no gráfico; <?= $grafico['fora'] ?> fora do período. Sem vigência lida não entra na barra.</p>
    </figure>

    <section class="painel" aria-labelledby="pz-lista">
      <h2 id="pz-lista">O que pede verificação</h2>
      <p class="apoio">Vencidos recentes primeiro; depois os futuros, do mais próximo ao mais distante. A situação é a data publicada, não a execução do contrato. Clique no instrumento para abrir a ficha; no ato, para ler a publicação.</p>
<?php if (!$lista['itens']): ?>
      <p class="vazio__titulo">Nenhum prazo neste filtro.</p>
      <p class="apoio">Ou não há contrato com essa vigência na pasta e na janela, ou a leitura não achou a data. "Sem vigência lida" mostra os casos em que a data não foi encontrada.</p>
<?php else: ?>
      <div class="tabela-rolagem" tabindex="0" aria-label="Prazos por contrato, tabela com rolagem horizontal">
      <table class="tabela">
        <caption><?= $fmt((int) $lista['total']) ?> contratos e atas no filtro. Um por contrato ou ata; o fim é o do último instrumento que trouxe prazo.</caption>
        <thead><tr><th scope="col">Situação</th><th scope="col">Instrumento</th><th scope="col">Órgão</th><th scope="col">Objeto</th><th scope="col">Fim</th><th scope="col">Origem</th></tr></thead>
        <tbody>
<?php foreach ($lista['itens'] as $i): ?>
<?php $dias = $i['dias'] === null ? null : (int) $i['dias']; ?>
          <tr>
            <td><strong><?= e($rotuloDias($dias)) ?></strong><?php if (!empty($i['inconsistencia'])): ?><br><span class="selo">data inconsistente</span><?php endif; ?></td>
            <td><a href="<?= e($urlContrato($i)) ?>"><?= e(ucfirst((string) $i['tipo']) . ' ' . (($i['numero'] ?? '') !== '' ? $i['numero'] : 'sem número')) ?></a>
              <?php if (!empty($i['processo'])): ?><br><span class="apoio"><?= e((string) $i['processo']) ?></span><?php endif; ?></td>
            <td><?= e(pn_sigla_diario((string) $i['entidade'])) ?><br><span class="apoio"><?= Texto::exibir(Empresas::rotuloOrgao((string) $i['entidade'])) ?></span></td>
            <td><?= Texto::exibir(mb_strimwidth((string) $i['objeto'], 0, 160, '…')) ?>
              <?php if (!empty($i['continuado'])): ?><br><span class="chip">serviço continuado (texto do objeto)</span><?php endif; ?>
              <?php if (!empty($i['obra'])): ?><br><span class="chip">obra (texto do objeto)</span><?php endif; ?>
              <?php if (!empty($i['inconsistencia'])): ?><br><span class="apoio"><?= e((string) $i['inconsistencia']) ?></span><?php endif; ?></td>
            <td><?= e(data_br($i['fim'])) ?><br><span class="apoio"><?= e((string) (($i['vigencia']['como'] ?? $i['ultimo']['como'] ?? ''))) ?></span></td>
            <td>Diário de <a href="<?= e($urlAto((string) $i['ultimo']['ato_id'])) ?>"><?= e(data_br($i['ultimo']['data_pub'])) ?></a></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
      </div>
<?php if ($lista['paginas'] > 1): ?>
      <nav class="paginacao" aria-label="Páginas dos prazos">
<?php if ($lista['pagina'] > 1): ?><a class="botao" href="<?= e($link(['pagina' => $lista['pagina'] - 1])) ?>">Anterior</a><?php endif; ?>
        <span>Página <?= (int) $lista['pagina'] ?> de <?= (int) $lista['paginas'] ?></span>
<?php if ($lista['pagina'] < $lista['paginas']): ?><a class="botao" href="<?= e($link(['pagina' => $lista['pagina'] + 1])) ?>">Próxima</a><?php endif; ?>
      </nav>
<?php endif; ?>
<?php endif; ?>
    </section>

    <section class="painel" id="inconsistencias" aria-labelledby="pz-inc">
      <h2 id="pz-inc">Inconsistências de data</h2>
      <p>Data de fim anterior à assinatura ou ao início, no instrumento que forneceu a vigência. É erro de leitura ou de origem que impede o alerta; <strong>não é juízo de irregularidade</strong>. Confira o ato antes de qualquer conclusão.</p>
<?php if ($d['inconsistencias']): ?>
      <ul class="lista lista--blocos">
<?php foreach (array_slice($d['inconsistencias'], 0, 20) as $i): ?>
        <li><a href="<?= e($urlContrato($i)) ?>"><?= e(ucfirst((string) $i['tipo']) . ' ' . (($i['numero'] ?? '') !== '' ? $i['numero'] : 'sem número')) ?></a>
          — <?= e((string) $i['inconsistencia']) ?> · <?= Texto::exibir(Empresas::rotuloOrgao((string) $i['entidade'])) ?>
          <span class="apoio">Diário de <a href="<?= e($urlAto((string) $i['ultimo']['ato_id'])) ?>"><?= e(data_br($i['ultimo']['data_pub'])) ?></a></span></li>
<?php endforeach; ?>
      </ul>
<?php else: ?>
      <p>Nenhuma data invertida nos contratos lidos.</p>
<?php endif; ?>

      <h3 class="subtitulo">PNCP: publicação antes da assinatura (<?= $fmt((int) $d['pncp_total']) ?>)</h3>
      <p class="apoio">Inconsistência na origem: o registro do PNCP foi publicado antes da data de assinatura que ele mesmo informa. O link abre o contrato no PNCP.</p>
<?php if ($d['pncp_inconsistentes']): ?>
      <ul class="lista lista--blocos">
<?php foreach ($d['pncp_inconsistentes'] as $p): ?>
<?php $lp = PncpPublicacao::link((string) $p['numero_controle']); ?>
        <li><strong<?= Texto::classeCaixa((string) ($p['fornecedor_nome'] ?? '')) !== '' ? ' class="caixa-alta"' : '' ?>><?= e((string) (($p['fornecedor_nome'] ?? '') !== '' ? $p['fornecedor_nome'] : 'fornecedor não informado')) ?></strong>
          <span class="apoio"><?= Texto::exibir(mb_strimwidth((string) ($p['objeto'] ?? ''), 0, 130, '…')) ?> · assinatura <?= e(data_br($p['assinatura'])) ?> · publicação <?= e(data_br($p['publicacao'])) ?><?= !empty($p['unidade_nome']) ? ' · ' . Texto::exibir((string) $p['unidade_nome']) : '' ?></span>
          <?php if ($lp): ?><a href="<?= e($lp) ?>" target="_blank" rel="noopener noreferrer">Ver no PNCP</a><?php endif; ?></li>
<?php endforeach; ?>
      </ul>
<?php if ($d['pncp_total'] > count($d['pncp_inconsistentes'])): ?><p class="apoio">Mostrando os <?= count($d['pncp_inconsistentes']) ?> mais recentes de <?= $fmt((int) $d['pncp_total']) ?>.</p><?php endif; ?>
<?php else: ?>
      <p>Nenhuma publicação do PNCP anterior à assinatura nos dados carregados.</p>
<?php endif; ?>
    </section>
  </div>

  <div class="corpo__lateral">
    <section class="painel" aria-labelledby="pz-fonte">
      <h2 id="pz-fonte">De onde vêm estes números</h2>
      <dl class="dados">
        <dt>Diário</dt><dd><?= e(data_br($d['fontes']['diario'])) ?></dd>
        <dt>Receita</dt><dd><?= $d['fontes']['receita'] ? 'edição ' . e((string) $d['fontes']['receita']) : 'sem edição carregada' ?></dd>
        <dt>SIGA</dt><dd><?= $d['fontes']['siga'] ? 'extração de ' . e(data_br($d['fontes']['siga'])) : 'sem extração' ?><?= $d['fontes']['siga_carregado'] ? '<br><span class="apoio">carga em ' . e($dataHora((string) $d['fontes']['siga_carregado'])) . '</span>' : '' ?></dd>
        <dt>PNCP</dt><dd><?= e($dataHora($d['fontes']['pncp'])) ?></dd>
        <dt>Cálculo</dt><dd><?= e((string) $d['calculado']) ?></dd>
      </dl>
      <p><a class="botao" href="<?= e($link(['atualizar' => 1])) ?>">Atualizar agora</a></p>
      <p class="apoio">A fonte é carregada uma vez por dia. Recarregar a tela não antecipa a carga, e esta página não promete atualização a cada dois minutos: o que muda de minuto a minuto é a hora do cálculo, não o dado.</p>
    </section>

    <section class="painel" aria-labelledby="pz-cont">
      <h2 id="pz-cont">Serviços continuados</h2>
      <p><strong><?= $fmt((int) $r['continuados90']) ?></strong> na janela. O selo vem do texto do objeto ("serviço continuado", "serviços contínuos", "execução continuada"); <strong>não é classificação jurídica</strong>. Confira o contrato antes de tratar como continuado.</p>
<?php if ($listaContinuados): ?>
      <ul class="lista lista--blocos">
<?php foreach ($listaContinuados as $i): ?>
        <li><a href="<?= e($urlContrato($i)) ?>"><?= e(ucfirst((string) $i['tipo']) . ' ' . (($i['numero'] ?? '') !== '' ? $i['numero'] : 'sem número')) ?></a>
          <span class="apoio"><?= e($rotuloDias($i['dias'] === null ? null : (int) $i['dias'])) ?> · <?= Texto::exibir(Empresas::rotuloOrgao((string) $i['entidade'])) ?></span></li>
<?php endforeach; ?>
      </ul>
<?php else: ?><p class="apoio">Nenhum serviço continuado na janela.</p><?php endif; ?>
      <p><a href="<?= e($link(['janela' => '90', 'continuado' => true, 'pagina' => 1])) ?>">Ver todos no filtro</a></p>
    </section>

    <section class="painel" aria-labelledby="pz-obras">
      <h2 id="pz-obras">Obras</h2>
      <p><strong><?= $fmt((int) $r['obras90']) ?></strong> na janela. O painel identifica obra pelo texto do objeto e mostra a vigência publicada; <strong>não calcula saldo a executar</strong>, medição ou pagamento. O extrato publica valor contratado, não execução.</p>
<?php if ($listaObras): ?>
      <ul class="lista lista--blocos">
<?php foreach ($listaObras as $i): ?>
        <li><a href="<?= e($urlContrato($i)) ?>"><?= e(ucfirst((string) $i['tipo']) . ' ' . (($i['numero'] ?? '') !== '' ? $i['numero'] : 'sem número')) ?></a>
          <span class="apoio"><?= e($rotuloDias($i['dias'] === null ? null : (int) $i['dias'])) ?> · <?= Texto::exibir(Empresas::rotuloOrgao((string) $i['entidade'])) ?></span></li>
<?php endforeach; ?>
      </ul>
<?php else: ?><p class="apoio">Nenhuma obra na janela.</p><?php endif; ?>
      <p><a href="<?= e($link(['janela' => '90', 'obra' => true, 'pagina' => 1])) ?>">Ver todas no filtro</a></p>
      <p class="apoio">Saldo de obra exigiria medição e pagamento (SIAFE-Rio/SIGA); o painel não tem essa fonte e não inventa o número.</p>
    </section>

    <section class="painel" aria-labelledby="pz-janela-nota">
      <h2 id="pz-janela-nota">Sobre a janela</h2>
      <p class="apoio">A janela é de 90 dias: vencidos nos últimos 90 e futuros em até 90. Contratos com fim fora dessa janela não entram nesta tela; ela é de atenção corrente, não inventário. Rescisão publicada não entra na conta. Sem vigência lida não é vencido: é dado que falta.</p>
      <p class="apoio">A página pública <a href="<?= e(portal('/prazos')) ?>">Prazos e compromissos</a> cobre o governo inteiro (a seção SECTI usa <a href="<?= e(portal(Acervo::SECAO_SECTI . '/prazos')) ?>">/transparencia/secti/prazos</a>) e lê a tabela de prazos do Diário; esta tela restrita agrupa os contratos por instrumento.</p>
    </section>
  </div>
</div>
<?php
$conteudo = ob_get_clean();
$titulo = 'Prazos críticos';
require __DIR__ . '/_layout.php';
