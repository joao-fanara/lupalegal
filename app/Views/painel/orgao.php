<?php
/**
 * Uma pasta: exposição em cinco eixos (radar e tabela equivalente), fornecedores mais frequentes e contratos com sanção na assinatura.
 * Chave desconhecida: 404 do painel.
 * @var array $acesso
 * @var string $chave  slug canônico da pasta (de /painel/orgao/{chave})
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_callouts.php';
require_once __DIR__ . '/_orgaos.php';
$d = Empresas::riscosContratosEmCache();
// Leitura por órgão (RF-ORG-4): a unidade do SIGA da pasta (sigla pelo nome por extenso) ou, sem pasta com esta chave, a sigla da própria unidade em minúsculas.
$orgao = null;
try { $orgao = isset($d['por_orgao'][$chave]) ? Leitura::orgaoCaso(Empresas::siglaOficial($chave)) : Leitura::orgaoPorChave($chave); } catch (Throwable $e) { error_log((string) $e); }
if (!isset($d['por_orgao'][$chave]) && $orgao === null) {
    http_response_code(404);
    ver('painel/erro', ['acesso' => $acesso, 'caminho' => $caminho ?? '', 'mensagem' => 'Página não encontrada.']);
    return;
}
ob_start();
if (!isset($d['por_orgao'][$chave])) {   // só a leitura por órgão: a unidade do SIGA não tem pasta com contratos avaliados no score
    $idOrgao = 'c-orgao';
?>
<p class="trilha"><a href="/painel/orgaos">Órgãos</a></p>
<h1 class="titulo"><?= e($orgao['sigla']) . ($orgao['nome'] !== '' ? ' - ' . Texto::exibir((string) $orgao['nome']) : '') ?></h1>
<?php require dirname(__DIR__) . '/_leitura_orgao.php'; ?>
<?php
    $conteudo = ob_get_clean();
    $titulo = $orgao['sigla'];
    require __DIR__ . '/_layout.php';
    return;
}
$o = $d['por_orgao'][$chave];
$periodos = Empresas::periodosOrgao($d['por_orgao']);
$periodo = pn_periodo($periodos);
$x = Empresas::exposicaoOrgaos(Empresas::soPastas($d['por_orgao'])[0], 30, $periodo);
$vazio = ['avaliados' => 0, 'com_indicio' => 0, 'eixos' => array_map(static fn () => ['n' => 0, 'prop' => 0.0, 'pct' => 0], Empresas::EIXOS_ORGAO)];
$p = ($x['pastas'][(string) $chave] ?? $vazio + ['nome' => $o['nome'], 'slug' => (string) $chave]) + ['pequena' => true];
$semDado = !isset($x['pastas'][(string) $chave]);
// Ao longo do tempo: cada bloco com contrato desta pasta, comparado só com as outras pastas do mesmo bloco.
$linha = [];
foreach (array_slice($periodos, 1) as $b) {
    $y = Empresas::exposicaoOrgaos(Empresas::soPastas($d['por_orgao'])[0], 30, $b)['pastas'][(string) $chave] ?? null;
    if ($y) { $linha[$b] = $y; }
}
$maxS = max([0.0, ...array_map(static fn ($y) => $y['eixos']['sancao']['prop'], $linha)]);
$maxI = max([0.0, ...array_map(static fn ($y) => $y['com_indicio'] / $y['avaliados'], $linha)]);
$fmt = static fn (int $n): string => number_format($n, 0, ',', '.');
$sancionados = array_values(array_filter($d['itens'], static fn ($c) => isset($c['fatores']['sancionada_na_assinatura']) && Empresas::canonico($c['orgao']) === (string) $chave));
?>
<p class="trilha"><a href="<?= e(pn_periodo_url('/painel/orgaos', $periodo)) ?>">Órgãos</a></p>
<h1 class="titulo"><?= Texto::exibir((string) $p['nome']) ?></h1>
<?= pn_aviso_orgaos() ?>
<?= pn_periodo_pilulas('/painel/orgao/' . $chave, $periodos, $periodo) ?>
<p class="apoio">Período: <?= e(pn_periodo_rotulo($periodo)) ?>.</p>
<section class="numeros" data-lupa-motion="numeros" aria-label="Números da pasta">
  <div class="painel numero numero--grande"><strong><?= $fmt($p['avaliados']) ?></strong><span>contratos avaliados</span></div>
  <div class="painel numero numero--grande numero--medio"><strong><?= $fmt($p['com_indicio']) ?></strong><span>com indício (risco alto ou médio)</span></div>
  <div class="painel numero numero--grande numero--alto"><strong><?= $fmt($p['eixos']['sancao']['n']) ?></strong><span>com sanção vigente na data da assinatura</span></div>
</section>
<section class="painel" data-lupa-motion="radar" aria-labelledby="o-eixos">
  <h2 id="o-eixos">Exposição em cinco eixos, <?= e(mb_strtolower(pn_periodo_rotulo($periodo))) ?></h2>
<?php if ($semDado): ?>
  <p class="aviso" role="note">Esta pasta não tem contrato avaliado neste período.</p>
<?php elseif ($p['pequena']): ?>
  <p class="aviso" role="note">Amostra pequena: esta pasta tem menos de <?= (int) $x['minimo'] ?> contratos avaliados. A proporção oscila muito com um caso só, por isso não há radar nem percentil.</p>
<?php else: ?>
  <?= pn_radar_svg($p, $x['medianas']) ?>
  <?= pn_radar_legenda() ?>
  <?= pn_callout_radar($p['eixos']) ?>
  <p class="apoio">Linha cheia, em ciano: esta pasta. Linha tracejada, em cinza: a mediana das <?= (int) $x['n_grandes'] ?> pastas com <?= (int) $x['minimo'] ?> contratos ou mais. Quanto mais longe do centro, maior a exposição relativa às outras pastas (percentil de 0 a 100).</p>
<?php endif; ?>
<?php if (!$semDado): ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Os cinco eixos desta pasta, tabela com rolagem horizontal"><table class="tabela">
    <caption>Os cinco eixos, em texto</caption>
    <thead><tr><th scope="col">Eixo</th><th scope="col" class="num">Proporção na pasta</th><?php if (!$p['pequena']): ?><th scope="col" class="num">Percentil (100 = maior exposição entre as <?= (int) $x['n_grandes'] ?> pastas)</th><th scope="col" class="num">Mediana das pastas</th><?php endif; ?></tr></thead>
    <tbody>
<?php foreach (Empresas::EIXOS_ORGAO as $k => [$rotulo]): ?>
      <tr><th scope="row"><?= e($rotulo) ?></th><td class="num"><?= e(pn_prop($p['eixos'][$k], $p['avaliados'])) ?></td>
<?php if (!$p['pequena']): ?>
        <td class="num"><?= (int) $p['eixos'][$k]['pct'] ?></td><td class="num"><?= e(pn_pct((float) $x['medianas'][$k]['prop'])) ?></td>
<?php endif; ?>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<?php if ($linha): ?>
<section class="painel" aria-labelledby="o-tempo">
  <h2 id="o-tempo">Ao longo do tempo</h2>
  <p class="apoio">Cada período é comparado só com as outras pastas do mesmo período. A barra compara com o maior valor da coluna; o número está sempre escrito.</p>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Exposição por período, tabela com rolagem horizontal"><table class="tabela">
    <caption>Sanção na assinatura e indício, por período</caption>
    <thead><tr><th scope="col">Período</th><th scope="col" class="num">Contratos avaliados</th><th scope="col" class="num">% com sanção na assinatura</th><th scope="col" class="num">% com indício</th><th scope="col">Amostra</th></tr></thead>
    <tbody>
<?php foreach ($linha as $b => $y): ?>
      <tr><th scope="row"><a href="<?= e(pn_periodo_url('/painel/orgao/' . $chave, $b)) ?>"><?= e(pn_periodo_rotulo($b)) ?></a></th><td class="num"><?= $fmt($y['avaliados']) ?></td>
        <?= pn_celula_pct((float) $y['eixos']['sancao']['prop'], $maxS) ?>
        <?= pn_celula_pct($y['com_indicio'] / $y['avaliados'], $maxI) ?>
        <td><?= $y['pequena'] ? 'Amostra pequena (menos de ' . (int) $x['minimo'] . ')' : 'Suficiente' ?><span class="oculto-visualmente">: <?= e(pn_prop($y['eixos']['sancao'], $y['avaliados'])) ?> com sanção na assinatura, <?= $fmt($y['com_indicio']) ?> com indício</span></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php if ($orgao): $idOrgao = 'c-orgao'; require dirname(__DIR__) . '/_leitura_orgao.php'; endif; ?>
<div class="corpo">
  <div class="corpo__principal">
    <section class="painel" aria-labelledby="o-forn"><h2 id="o-forn">Fornecedores mais frequentes</h2>
      <p class="apoio">Os 10 com mais contratos nesta pasta, de <?= $fmt((int) $o['n_fornecedores']) ?> fornecedores com CNPJ.</p>
      <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Fornecedores mais frequentes, tabela com rolagem horizontal"><table class="tabela">
        <thead><tr><th scope="col">Fornecedor</th><th scope="col">CNPJ</th><th scope="col" class="num">Contratos com a pasta</th><th scope="col">Nível da empresa</th></tr></thead>
        <tbody>
<?php foreach ($o['fornecedores'] as $f): ?>
          <tr><th scope="row"><a href="/painel/empresa/<?= e((string) $f['raiz']) ?>"><?= e($f['nome']) ?></a></th><td><?= e(Empresas::cnpjFormatado($f['cnpj'])) ?></td>
            <td class="num"><?= $fmt((int) $f['contratos']) ?></td><td><?= $f['nivel'] ? pn_nivel((string) $f['nivel']) : '<span class="apoio">Sem indício</span>' ?></td></tr>
<?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <section class="painel" aria-labelledby="o-sanc"><h2 id="o-sanc">Contratos com empresa sancionada na assinatura</h2>
<?php if ($sancionados): ?>
      <p class="apoio"><?= count($sancionados) ?> contrato<?= count($sancionados) > 1 ? 's' : '' ?>; mostrando até 30, os de maior pontuação.
        <a href="/painel/contratos?<?= e(http_build_query(['orgao' => $chave, 'fator' => 'sancionada_na_assinatura'])) ?>">Ver todos na lista de contratos</a></p>
      <?= pn_fila_contratos(array_slice($sancionados, 0, 30)) ?>
<?php else: ?>
      <p>Nenhum contrato desta pasta tem sanção vigente na data da assinatura, segundo os dados que o portal tem.</p>
<?php endif; ?>
    </section>
  </div>
  <div class="corpo__lateral">
    <section class="painel" data-lupa-motion="barras" aria-labelledby="o-fat"><h2 id="o-fat">Fatores mais frequentes nos contratos desta pasta</h2>
      <p class="apoio">Quantos contratos da pasta têm cada fator; clique para filtrar a lista de contratos.</p>
      <?= $o['fator'] ? pn_barras($o['fator'], Empresas::PESOS_CONTRATO, '/painel/contratos', ['orgao' => $chave]) : '<p>Nenhum fator ativo nos contratos desta pasta.</p>' ?>
    </section>
  </div>
</div>
<?php
$conteudo = ob_get_clean();
$titulo = $p['nome'];
$scripts = array_merge($scripts ?? [], ['/assets/js/dashboard-motion.js']);
require __DIR__ . '/_layout.php';
