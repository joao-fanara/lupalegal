<?php
/**
 * Visão geral do painel por link: o que olhar primeiro, as duas filas (10 primeiros), os fatores mais frequentes e o resumo do mapa (o mapa em si fica na aba Mapa).
 * @var array $acesso
 * @var string $csrf
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_mapa.php';
require_once __DIR__ . '/_orgaos.php';
ob_start();
$emp = Empresas::riscosEmCache();
$con = Empresas::riscosContratosEmCache();
$mapa = Mapa::visao(Mapa::dados(), 'sedes');
$nivel = array_count_values(array_column($emp['itens'], 'nivel'));
$sancionadas = count(array_filter($emp['itens'], static fn ($e) => isset($e['fatores']['sancao_vigente'])));
$fp = (int) Banco::valor("SELECT COUNT(*) FROM risco_revisao WHERE decisao = 'falso_positivo' AND revogado IS NULL");
$porFatorE = [];
foreach ($emp['itens'] as $e) { foreach (array_keys($e['fatores']) as $k) { $porFatorE[$k] = ($porFatorE[$k] ?? 0) + 1; } }
$porFatorC = [];
foreach ($con['itens'] as $c) { foreach (array_keys($c['fatores']) as $k) { $porFatorC[$k] = ($porFatorC[$k] ?? 0) + 1; } }
$perOrg = array_slice(Empresas::periodosOrgao($con['por_orgao'] ?? []), -1)[0];   // o bloco mais recente com contrato (ou 'todos')
$expo = Empresas::exposicaoOrgaos(Empresas::soPastas($con['por_orgao'] ?? [])[0], 30, $perOrg);
$topSancao = array_slice(pn_orgaos_ordenar(array_filter($expo['pastas'], static fn ($p) => !$p['pequena'] && $p['eixos']['sancao']['n'] > 0), 'sancao'), 0, 3);
$nContratosIndicio = count(array_filter($con['itens'], static fn ($c) => in_array($c['nivel'], ['alto', 'medio'], true)));
$fmt = static fn (int $n): string => number_format($n, 0, ',', '.');
$prop = static fn (int $n, int $total): string => $total > 0 ? number_format(100 * $n / $total, 1, ',', '.') . '%' : '—';   // pt-BR, 1 casa
$destaques = [
    [(int) ($nivel['alto'] ?? 0), (int) $emp['total'], 'Empresas com risco alto', 'das empresas avaliadas', 'alto'],
    [(int) ($nivel['medio'] ?? 0), (int) $emp['total'], 'Empresas com risco médio', 'das empresas avaliadas', 'medio'],
    [$nContratosIndicio, (int) $con['total'], 'Contratos com risco alto ou médio', 'dos contratos avaliados · risco alto ou médio', 'contrato'],
];
$secundarios = [
    [(int) $emp['total'], 'empresas avaliadas (com CNPJ) · ' . $fmt(count($emp['itens'])) . ' listadas (com ao menos um fator)'],
    [$sancionadas, 'com sanção vigente que alcança o Estado'],
    [$fp, 'marcações de falso positivo em vigor (contagem, não taxa de erro)'],
];
?>
<?= pn_aviso_do_get() ?>
<section class="abertura" aria-labelledby="g-titulo">
  <div class="abertura__busca">
    <p class="secao-rotulo">Triagem</p>
    <h1 id="g-titulo">Visão geral</h1>
    <p class="abertura__descricao">Consulte empresas e contratos do Estado e identifique quais indícios verificar primeiro. <a href="/painel/como-funciona">Como funciona</a></p>
    <form class="filtros" action="/painel/busca" method="get">
      <label class="oculto-visualmente" for="g-termo">Empresa, CNPJ ou número do processo citado na denúncia</label>
      <span class="busca-entrada" data-icone="busca"><input type="search" name="termo" id="g-termo" maxlength="120" placeholder="Empresa, CNPJ ou processo" aria-describedby="g-termo-apoio"></span>
      <button type="submit" class="botao">Buscar</button>
    </form>
    <p class="apoio" id="g-termo-apoio">A busca inclui todo o acervo, inclusive empresas fora da fila. Pontuação não é acusação.</p>
  </div>
  <a class="atlas" href="<?= e(pn_mapa_url('sedes')) ?>">
    <span class="atlas__nome">Estado do Rio de Janeiro</span>
    <span class="atlas__malha" aria-hidden="true"></span>
    <span class="atlas__link">Explorar mapa <span aria-hidden="true">↗</span></span>
  </a>
  <div class="fontes-resumo">
    <span class="com-icone" data-icone="fontes">Fontes</span>
    <span>Receita <b><?= e((string) ($emp['fontes']['Receita'] ?? '—')) ?></b></span>
    <span>SIGA <b><?= data_br($emp['fontes']['SIGA'] ?? null) ?></b></span>
    <span>Diário <b><?= data_br($emp['fontes']['Diário'] ?? null) ?></b></span>
    <span class="fontes-resumo__calculo com-icone" data-icone="relogio">Calculado em <?= data_br($emp['calculado']) ?></span>
  </div>
</section>
<section class="numeros" aria-label="Números do painel">
<?php foreach ($destaques as [$n, $total, $rotulo, $base, $nv]): ?>
  <article class="painel numero numero--grande numero--<?= e($nv) ?>">
    <h2 class="numero__titulo"><span class="icone-quadro" data-icone="<?= e($nv) ?>" aria-hidden="true"></span><?= e($rotulo) ?></h2>
    <strong><?= $fmt($n) ?></strong>
    <p class="numero__base"><b><?= $prop($n, $total) ?></b> <?= e($base) ?> <span>(<?= $fmt($total) ?>)</span></p>
  </article>
<?php endforeach; ?>
</section>
<ul class="numeros-sec" aria-label="Outros números">
<?php foreach ($secundarios as [$n, $rotulo]): ?>
  <li><strong><?= $fmt($n) ?></strong> <span><?= e($rotulo) ?></span></li>
<?php endforeach; ?>
</ul>
<p><a class="botao" href="/painel/fluxos">Explorar fluxos de contratação</a></p>
<div class="corpo">
  <div class="corpo__principal">
    <section class="painel" aria-labelledby="g-emp"><div class="bloco-titulo">
      <div><h2 id="g-emp" class="com-icone" data-icone="empresas">Empresas em evidência</h2>
      <p class="apoio">As 10 de maior pontuação.</p></div>
      <a class="ver-fila" href="/painel/empresas">Ver todas (<?= $fmt(count($emp['itens'])) ?>) <span aria-hidden="true">→</span></a>
    </div>
      <?= $emp['itens'] ? pn_fila_empresas(array_slice($emp['itens'], 0, 10), 1, true) : '<p class="apoio">Nenhum item na fila de empresas.</p>' ?>
    </section>
    <section class="painel" aria-labelledby="g-con"><div class="bloco-titulo">
      <div><h2 id="g-con" class="com-icone" data-icone="contratos">Contratos em evidência</h2>
      <p class="apoio">Os 10 de maior pontuação.</p></div>
      <a class="ver-fila" href="/painel/contratos">Ver todos (<?= $fmt(count($con['itens'])) ?>) <span aria-hidden="true">→</span></a>
    </div>
      <?= $con['itens'] ? pn_fila_contratos(array_slice($con['itens'], 0, 10), 1, true) : '<p class="apoio">Nenhum item na fila de contratos.</p>' ?>
    </section>
  </div>
  <div class="corpo__lateral">
    <section class="painel" aria-labelledby="g-fe"><h2 id="g-fe" class="com-icone" data-icone="barras">Fatores mais frequentes</h2>
      <h3 class="subtitulo">Nas empresas</h3>
      <p class="apoio">Quantas empresas têm cada fator; clique para filtrar a lista.</p>
      <?= pn_barras($porFatorE, Empresas::PESOS, '/painel/empresas') ?>
      <h3 class="subtitulo" id="g-fc">Nos contratos</h3>
      <p class="apoio">Quantos contratos têm cada fator; clique para filtrar a lista.</p>
      <?= pn_barras($porFatorC, Empresas::PESOS_CONTRATO, '/painel/contratos') ?>
    </section>
    <section class="painel" aria-labelledby="g-org"><h2 id="g-org" class="com-icone" data-icone="orgaos">Órgãos</h2>
      <p class="apoio"><?= e(pn_periodo_rotulo($perOrg)) ?>. Pastas (com <?= (int) $expo['minimo'] ?> contratos avaliados ou mais) com maior proporção de contratos com empresa sancionada na data da assinatura.</p>
<?php if ($topSancao): ?>
      <ol class="lista lista--blocos">
<?php foreach ($topSancao as $p): ?>
        <li><a href="<?= e(pn_periodo_url('/painel/orgao/' . $p['slug'], $perOrg)) ?>"><?= e($p['nome']) ?></a> <span class="apoio"><?= e(pn_prop($p['eixos']['sancao'], $p['avaliados'])) ?></span></li>
<?php endforeach; ?>
      </ol>
<?php else: ?>
      <p class="apoio">Nenhuma pasta com contrato assinado por empresa sancionada.</p>
<?php endif; ?>
      <p><a href="<?= e(pn_periodo_url('/painel/orgaos', $perOrg)) ?>">Ver todos os órgãos</a></p>
      <p class="apoio"><?= e(PN_ORGAOS_AVISO) ?></p>
    </section>
    <section class="painel" aria-labelledby="g-mapa"><h2 id="g-mapa" class="com-icone" data-icone="mapa"><?= e($mapa['meta']['pergunta']) ?></h2>
      <ul class="lista lista--blocos achados">
<?php foreach (array_slice($mapa['achados'], 0, 3) as $a): ?>
        <li><?= e($a) ?></li>
<?php endforeach; ?>
      </ul>
      <p><a class="botao" href="<?= e(pn_mapa_url('sedes')) ?>">Abrir o mapa</a> <span class="apoio">com as outras quatro camadas.</span></p>
    </section>
  </div>
</div>
<?php
$conteudo = ob_get_clean();
$titulo = 'Visão geral';
require __DIR__ . '/_layout.php';
