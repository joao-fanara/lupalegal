<?php
declare(strict_types=1);
ob_start();

$panorama = Acervo::panorama();
$naturezas = Acervo::porNatureza();
$n = static fn (int|float $x): string => number_format((float) $x, 0, ',', '.');
$icone = static fn (string $nome): string =>
    '<svg class="icone" aria-hidden="true" focusable="false"><use href="#i-' . $nome . '"/></svg>';

// "De 15/06/2010 a 22/09/2026" dava a entender dezesseis anos de Diário, e
// entre uma ponta e outra havia cinco dias soltos. A frase diz o que há.
$anos = Acervo::anos();
$cheios = array_filter($anos, static fn ($a) => $a['dias'] >= 200);
$parciais = array_filter($anos, static fn ($a) => $a['dias'] > 1 && $a['dias'] < 200);
$amostras = array_filter($anos, static fn ($a) => $a['dias'] === 1);
$lista = static fn (array $xs): string => preg_replace('/, ([^,]+)$/', ' e $1', implode(', ', array_column($xs, 'ano')));
$anosCheios = array_column($cheios, 'ano');
sort($anosCheios);
$faixaCheios = match (count($anosCheios)) {
    0 => '',
    1 => (string) reset($anosCheios),
    default => reset($anosCheios) . ' a ' . end($anosCheios),
};

// Barras por categoria: maior primeiro, largura relativa à maior (SVG, porque a
// CSP não deixa `style=` na página).
$categorias = [];
foreach (Acervo::NATUREZAS as $chave => $nome) {
    $categorias[$chave] = ['nome' => $nome, 'n' => (int) ($naturezas[$chave] ?? 0)];
}
uasort($categorias, static fn ($a, $b) => $b['n'] <=> $a['n']);
$maior = max(1, ...array_column($categorias, 'n'));

$consultas = [
    ['/licitacoes', 'edital', 'Licitações', 'Editais, avisos, resultados e contratações diretas do Poder Executivo, reunidos pelo processo.', 'Ver licitações'],
    ['/contratos', 'contrato', 'Contratos', 'Contratos, atas de registro de preços e aditivos, com objeto, partes e última vigência lida.', 'Consultar contratos'],
    ['/empresas', 'empresa', 'Empresas', 'As empresas nomeadas nos contratos e licitações, com tudo o que o Diário publicou sobre cada uma.', 'Ver empresas'],
    ['/prazos', 'calendario', 'Prazos e compromissos', 'Contratos, convênios e aditivos pela data em que acabam, para nada vencer sem aviso.', 'Ver vencimentos'],
    ['/ploa', 'moedas', 'PLOA', 'O projeto de lei orçamentária: quanto cada pasta deve receber, com gráficos. Valor previsto, não gasto.', 'Ver o orçamento'],
    ['/busca', 'lupa', 'Buscar atos', 'Decretos, resoluções, extratos e demais atos do Diário, por assunto, órgão ou número.', 'Buscar no Diário'],
    [Acervo::SECAO_SECTI, 'predio', 'SECTI', 'A Secretaria de Ciência, Tecnologia e Inovação e as vinculadas: histórico, compras, acordos, crédito, TAC e pessoal.', 'Abrir a seção SECTI'],
];
?>

<section class="abertura abertura--consulta" aria-labelledby="titulo-inicio">
  <div class="abertura__consulta">
  <span class="sobrelinha">Diário Oficial do RJ · Poder Executivo</span>
  <h1 id="titulo-inicio">Consulte o <em>Diário Oficial do RJ</em></h1>
  <p class="abertura__descricao">
    Encontre atos do Poder Executivo por assunto, órgão ou processo, mesmo sem
    saber a data. Abra a publicação original direto do resultado.
  </p>

  <form class="busca-heroi" action="/busca" method="get" role="search">
    <label for="q"><?= $icone('lupa') ?><span class="oculto-visualmente">Buscar no acervo</span></label>
    <input type="search" id="q" name="q" autocomplete="off"
           placeholder="Ato, órgão, assunto ou processo SEI">
    <button type="submit" class="botao">Buscar<?= $icone('seta') ?></button>
  </form>

  <p class="contratacoes-atalhos abertura__atalhos">
    <a href="/leis"><?= $icone('edital') ?>Consultar leis estaduais</a>
  </p>

  <p class="selo-status"><?= $icone('ok') ?><span>
<?php if ($cheios): ?>
    <?= count($cheios) === 1 ? 'O ano' : 'Os anos' ?> de <?= e($lista($cheios)) ?> <?= count($cheios) === 1 ? 'está completo' : 'estão completos' ?>.
<?php endif; ?>
<?php foreach ($parciais as $a): ?>
    De <?= $a['ano'] ?>, o acervo vai de <?= substr(data_br($a['primeiro']), 0, 5) ?> a <?= substr(data_br($a['ultimo']), 0, 5) ?>.
<?php endforeach; ?>
<?php if ($amostras): ?>
    De <?= e($lista($amostras)) ?> há só um dia de cada, coletado como amostra.
<?php endif; ?>
  </span></p>
  </div>

  <div class="abertura__fluxo" aria-labelledby="titulo-fluxo-diario">
    <div class="abertura__fluxo-cabeca">
      <span>Como funciona</span>
      <h2 id="titulo-fluxo-diario">Do Diário à sua busca</h2>
    </div>
    <ol class="abertura__etapas">
      <li>
        <span class="abertura__etapa-icone" aria-hidden="true"><?= $icone('edital') ?></span>
        <div><strong>Edição oficial</strong><span>A Imprensa Oficial publica o Diário.</span></div>
      </li>
      <li>
        <span class="abertura__etapa-icone" aria-hidden="true"><?= $icone('pasta') ?></span>
        <div><strong>Atos organizados</strong><span>O DOERJ fácil separa e classifica os atos.</span></div>
      </li>
      <li>
        <span class="abertura__etapa-icone" aria-hidden="true"><?= $icone('lupa') ?></span>
        <div><strong>Busca com fonte</strong><span>Você encontra o ato e a edição de origem.</span></div>
      </li>
    </ol>
  </div>
</section>

<section class="quadro" aria-labelledby="t-acervo">
  <h2 id="t-acervo" class="oculto-visualmente">O acervo em números</h2>
  <ul class="indicadores">
    <li><span class="indicador__rotulo">Matérias no acervo</span>
      <span class="indicador__valor"><?= $n($panorama['atos'] ?? 0) ?></span>
      <span class="indicador__nota">em <?= $n($panorama['dias'] ?? 0) ?> dias de Diário</span></li>
    <li><span class="indicador__rotulo">Edições</span>
      <span class="indicador__valor"><?= $n($panorama['edicoes'] ?? 0) ?></span>
      <span class="indicador__nota">contando suplementos</span></li>
    <li><span class="indicador__rotulo">Anos completos</span>
      <span class="indicador__valor"><?= count($cheios) ?></span>
      <span class="indicador__nota"><?= e($faixaCheios ?: 'nenhum ainda') ?></span></li>
    <li><span class="indicador__rotulo">Recorte de CT&amp;I</span>
      <span class="indicador__valor"><?= $n($panorama['cti'] ?? 0) ?></span>
      <span class="indicador__nota"><?= !empty($panorama['atos']) ? number_format(100 * ($panorama['cti'] ?? 0) / $panorama['atos'], 1, ',', '.') . '% do acervo' : '' ?></span></li>
  </ul>
</section>

<div class="secao-titulo">
  <h2>Consultas prontas</h2>
  <p>O que o Diário publicou sobre compras e contratos do Poder Executivo do Estado, já reunido e explicado.</p>
</div>
<ul class="atalhos">
<?php foreach ($consultas as [$href, $ic, $nome, $texto, $acao]): ?>
  <li><a class="quadro atalho" href="<?= e($href) ?>">
    <span class="atalho__icone"><?= $icone($ic) ?></span>
    <h3><?= e($nome) ?></h3>
    <p><?= e($texto) ?></p>
    <span class="atalho__ir"><?= e($acao) ?> <span aria-hidden="true">→</span></span>
  </a></li>
<?php endforeach; ?>
</ul>

<div class="secao-titulo">
  <h2>O acervo por categoria</h2>
  <p>O que o ato faz. Uma matéria pode estar em mais de uma — um despacho que autoriza um contrato é as duas coisas.</p>
</div>
<section class="quadro" aria-labelledby="t-cat">
  <div class="quadro__cabeca"><div><h3 id="t-cat">Matérias por categoria</h3><p>Todo o Poder Executivo</p></div><a href="/busca">Buscar <span aria-hidden="true">→</span></a></div>
  <ul class="barras">
<?php foreach ($categorias as $chave => $c): ?>
    <li><a href="<?= e(url_com(['natureza' => $chave], '/busca')) ?>">
      <span><?= e($c['nome']) ?></span>
      <svg class="barras__trilho" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect width="<?= round(100 * $c['n'] / $maior, 1) ?>" height="6" rx="3"/></svg>
      <span class="barras__n"><?= $n($c['n']) ?></span>
    </a></li>
<?php endforeach; ?>
  </ul>
</section>

<?php
$conteudo = ob_get_clean();
$titulo = 'Início';
$css_extra = '/assets/css/doerj-abertura.css';
$larga = true;
$descricao = 'Atos do Poder Executivo do Estado do Rio de Janeiro, publicados '
    . 'no Diário Oficial, com busca por assunto.';
require __DIR__ . '/layout.php';
