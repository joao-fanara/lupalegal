<?php
/**
 * Aba Fornecedores sancionados: quem contrata com o Estado e consta no CEIS/CNEP.
 * Leitura pura — não altera score. O que interessa é a data: contrato assinado depois da sanção.
 *
 * @var array $acesso
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$filtro = is_string($_GET['filtro'] ?? null) ? $_GET['filtro'] : 'todos';
if (!in_array($filtro, ['todos', 'alcanca', 'posterior'], true)) {
    $filtro = 'todos';
}
$filtroCadim = is_string($_GET['cadim'] ?? null) ? $_GET['cadim'] : 'todos';
if (!in_array($filtroCadim, ['todos', 'alcanca', 'posterior'], true)) {
    $filtroCadim = 'todos';
}
$cd = Sancionados::cadim($filtroCadim);
$rotulosCadim = [
    'todos' => 'Todas as empresas do CADIM com contrato',
    'alcanca' => 'Só as que alcançam o Estado',
    'posterior' => 'Só as com contrato durante a sanção',
];
// Link de filtro do CADIM mantendo o filtro da lista federal (e vice-versa não precisa: os links da federal já zeram o do CADIM).
$pn_query_cadim = static function (string $federal, string $cadim): string {
    $q = array_filter(['filtro' => $federal !== 'todos' ? $federal : null, 'cadim' => $cadim !== 'todos' ? $cadim : null]);
    return $q ? '?' . http_build_query($q) : '';
};
$d = Sancionados::lista($filtro);
$linhas = $d['linhas'];
$resumo = $d['resumo'];
$rotulos = [
    'todos' => 'Todas com sanção vigente',
    'alcanca' => 'Só as que alcançam o Estado',
    'posterior' => 'Só as com contrato depois do intervalo da sanção',
];
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$dataBr = static fn (?string $d): string => $d ? date('d/m/Y', (int) strtotime((string) $d)) : '—';
ob_start();
?>
<h1 class="titulo">Fornecedores sancionados</h1>
<p class="apoio">Empresas com sanção federal vigente no CEIS ou no CNEP <strong>e</strong> contrato no Portal de Compras do Estado.
Sanção de outro ente, em regra, não alcança o Estado (Lei 14.133, art. 156, §§ 4º e 5º); a coluna “alcança” aplica a mesma
regra da ficha da empresa. Contrato assinado <strong>antes</strong> da punição é história diferente de contrato assinado
<strong>durante</strong> ou <strong>depois</strong> dela — e é o contrato durante/depois que merece verificação.</p>

<section class="painel" aria-labelledby="s-resumo">
  <h2 id="s-resumo">O que o cruzamento mostra</h2>
  <p class="apoio"><?= (int) $resumo['empresas'] ?> empresas com sanção federal vigente e contrato no Estado,
  somando <?= e($brl((float) $resumo['valor'])) ?> contratados. Destas, <?= (int) $resumo['alcancam'] ?> têm sanção que
  alcança o Estado do RJ, e em <?= (int) $resumo['posteriores'] ?> há contrato assinado depois do intervalo da sanção.</p>
  <nav class="abas" aria-label="Filtrar a lista">
<?php foreach ($rotulos as $k => $r): ?>
    <a href="/painel/sancionados<?= $k === 'todos' ? '' : '?' . e(http_build_query(['filtro' => $k])) ?>"<?= $filtro === $k ? ' aria-current="page"' : '' ?>><?= e($r) ?></a>
<?php endforeach; ?>
  </nav>
</section>

<section class="painel" aria-labelledby="s-lista">
  <h2 id="s-lista"><?= e($rotulos[$filtro]) ?> (<?= count($linhas) ?>)</h2>
<?php if (!$linhas): ?>
  <p>Nenhuma empresa neste filtro. Isso pode significar base sem carga da CGU ou do SIGA — confira a data da última extração antes de concluir qualquer coisa.</p>
<?php else: ?>
  <div class="tabela-rolagem">
  <table class="tabela">
    <thead>
      <tr>
        <th scope="col">Empresa</th>
        <th scope="col" class="num">Contratos</th>
        <th scope="col" class="num">Valor contratado</th>
        <th scope="col">Sanção vigente</th>
        <th scope="col">Alcança o Estado?</th>
        <th scope="col">Contrato no intervalo da sanção</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($linhas as $l): ?>
<?php $ss = $l['sancoes']; usort($ss, static fn (array $x, array $y): int => $y['alcanca'] <=> $x['alcanca']); $s = $ss[0] ?? null; ?>
      <tr>
        <td><a<?= Texto::classeCaixa((string) $l['nome']) !== '' ? ' class="caixa-alta"' : '' ?> href="/painel/empresa/<?= e($l['raiz']) ?>"><?= e($l['nome']) ?></a><br><small><?= e($l['cnpj']) ?></small></td>
        <td class="num"><?= (int) $l['n_contratos'] ?></td>
        <td class="num"><?= e($brl((float) $l['valor'])) ?></td>
        <td>
<?php if ($s): ?>
          <?= e($s['categoria'] ?: 'Sanção') ?> · <?= e($s['cadastro']) ?><br>
          <small><?= Texto::exibir((string) $s['orgao']) ?> · <?= e(pn_intervalo_sancao($s['inicio'], $s['fim'])) ?></small>
<?php if (count($ss) > 1): ?><br><small>e mais <?= count($ss) - 1 ?> <?= count($ss) > 2 ? 'sanções vigentes' : 'sanção vigente' ?> (ver a ficha)</small><?php endif; ?>
<?php endif; ?>
        </td>
        <td><?= $l['alcanca'] ? '<strong>Sim</strong>' : 'Não, de outro ente' ?></td>
        <td><?php
          if (!$l['alcanca']) {
              echo 'Não se aplica: a sanção não alcança o Estado';
          } else {
              $partes = [];
              foreach (['antes' => 'antes', 'durante' => 'durante', 'depois' => 'depois'] as $k => $rot) {
                  if (!empty($l['periodos'][$k])) {
                      $n = (int) $l['periodos'][$k];
                      $partes[] = $k === 'depois' ? '<strong>' . $n . ' ' . $rot . '</strong>' : $n . ' ' . $rot;
                  }
              }
              echo $partes ? implode(' · ', $partes) . ' da sanção' : 'Sem data comparável';
          }
        ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Ordenado pelo valor contratado. A lista mostra as 300 primeiras; o filtro reduz antes do corte.
  A data do contrato no SIGA pode ser a de um termo aditivo — antes de afirmar “contratou depois”, confira o extrato no Diário.</p>
<?php endif; ?>
</section>

<section class="painel" id="cadim" aria-labelledby="s-cadim">
  <h2 id="s-cadim">CADIM da ALERJ</h2>
  <p class="apoio"><?= e(Sancionados::cadimAviso($cd['resumo']['carga'])) ?></p>
<?php if (!$cd['resumo']['carregada']): ?>
  <p>A base do CADIM da ALERJ ainda não foi carregada neste ambiente. Não conclua nada pela ausência de linhas.</p>
<?php else: ?>
  <p class="apoio"><?= (int) $cd['resumo']['cadim_pj'] ?> registros de pessoa jurídica no CADIM; <?= (int) $cd['resumo']['empresas'] ?> empresas com contrato no Portal de Compras do Estado,
  somando <?= e($brl((float) $cd['resumo']['valor'])) ?> contratados. Destas, <?= (int) $cd['resumo']['alcancam'] ?> têm sanção que alcança o Estado
  e em <?= (int) $cd['resumo']['posteriores'] ?> há contrato assinado durante a vigência de uma sanção que alcança o Estado.</p>
<?php endif; ?>
  <nav class="abas" aria-label="Filtrar a lista do CADIM">
<?php foreach ($rotulosCadim as $k => $r): ?>
    <a href="/painel/sancionados<?= e($pn_query_cadim($filtro, $k)) ?>#cadim"<?= $filtroCadim === $k ? ' aria-current="page"' : '' ?>><?= e($r) ?></a>
<?php endforeach; ?>
  </nav>
<?php if ($cd['resumo']['carregada']): ?>
  <h3><?= e($rotulosCadim[$filtroCadim]) ?> (<?= count($cd['linhas']) ?>)</h3>
<?php if (!$cd['linhas']): ?>
  <p>Nenhuma empresa neste filtro. A base do CADIM está carregada; o filtro, ou a falta de contrato no SIGA, é que não tem resultado.</p>
<?php else: ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Empresas do CADIM da ALERJ com contrato no Estado, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Empresas com sanção no CADIM da ALERJ e contrato no Portal de Compras do Estado.</caption>
    <thead>
      <tr>
        <th scope="col">Empresa</th>
        <th scope="col" class="num">Contratos</th>
        <th scope="col" class="num">Valor contratado</th>
        <th scope="col">Sanções no CADIM</th>
        <th scope="col">Alcança o Estado?</th>
        <th scope="col">Contrato durante a sanção?</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($cd['linhas'] as $l): ?>
      <tr>
        <td><a<?= Texto::classeCaixa((string) $l['nome']) !== '' ? ' class="caixa-alta"' : '' ?> href="/painel/empresa/<?= e($l['raiz']) ?>"><?= e($l['nome']) ?></a><br><small><?= e($l['cnpj']) ?></small></td>
        <td class="num"><?= (int) $l['n_contratos'] ?></td>
        <td class="num"><?= e($brl((float) $l['valor'])) ?></td>
        <td>
<?php foreach ($l['sancoes'] as $s): ?>
          <?= e($s['tipo']) ?> <?= $s['vigente'] ? '<span class="selo">vigente</span>' : '<span class="apoio">(' . e($s['situacao'] ?: 'encerrada') . ')</span>' ?><br>
          <small><?= e(pn_intervalo_sancao($s['inicio'], $s['fim'])) ?><?= $s['processo'] !== '' ? ' · processo ' . e($s['processo']) : '' ?></small><br>
<?php endforeach; ?>
        </td>
        <td><?= $l['alcanca'] ? '<strong>Sim</strong>' : 'Não: vale para o órgão que puniu' ?></td>
        <td><?= !$l['alcanca'] ? 'Não se aplica' : ($l['posterior'] ? '<strong>Sim</strong> — ' . (int) $l['depois'] . ' contrato(s)' : 'Não') ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Ordenado pelo valor contratado; mostra as 300 primeiras. “Durante a sanção” é contrato com data posterior ao início de uma sanção que alcança o Estado
  e dentro da vigência. A data do contrato no SIGA pode ser a de um termo aditivo: confira o extrato no Diário.
  <a href="https://transparencia.alerj.rj.gov.br/licitacoes/empresas-sancionadas" rel="noopener">Consultar o CADIM no portal da ALERJ</a>.</p>
<?php endif; ?>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Fornecedores sancionados';
require __DIR__ . '/_layout.php';
