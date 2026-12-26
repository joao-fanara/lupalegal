<?php
/**
 * Licitações da ALERJ (editais do SCL). Lista de acompanhamento: sem vencedor, sem CNPJ, fora do score e da ficha.
 *
 * @var array $acesso
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$filtro = is_string($_GET['f'] ?? null) ? $_GET['f'] : 'abertas';
if (!in_array($filtro, AlerjLicitacoes::FILTROS, true)) {
    $filtro = 'abertas';
}
$d = AlerjLicitacoes::lista($filtro);
$linhas = $d['linhas'];
$resumo = $d['resumo'];
$rotulos = [
    'abertas' => 'Abertas (ativas, sessão de hoje em diante)',
    'ativas' => 'Ativas',
    'suspensas' => 'Suspensas ou canceladas',
    'todas' => 'Todas',
];
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
ob_start();
?>
<h1 class="titulo">Licitações da ALERJ</h1>
<p class="apoio">Os editais que a Assembleia Legislativa publica no Sistema de Controle de Licitações: objeto, data da sessão, valor estimado e documentos.
É uma lista de acompanhamento: fica fora do score e da ficha das empresas.
Fonte: <a href="https://transparencia.alerj.rj.gov.br/licitacoes" rel="noopener">portal de transparência da ALERJ</a>.</p>
<p class="aviso" role="note"><?= e(AlerjLicitacoes::aviso($resumo['carga'])) ?></p>

<section class="painel" aria-labelledby="l-resumo">
  <h2 id="l-resumo">O que a lista mostra</h2>
<?php if (!$resumo['carregada']): ?>
  <p class="apoio">A base de licitações da ALERJ ainda não foi carregada neste ambiente. Não conclua nada pela ausência de linhas.</p>
<?php else: ?>
  <p class="apoio"><?= (int) $resumo['total'] ?> licitações guardadas, <?= (int) $resumo['abertas'] ?> abertas (ativas, com sessão de hoje em diante), somando
  <?= e($brl((float) $resumo['valor_abertas'])) ?> de valor estimado nas abertas.
  Por modalidade (letra da ALERJ): <?= e(implode('; ', array_map(
      static fn (string $l, int $n): string => $l . ' ' . (AlerjLicitacoes::MODALIDADES[$l][0] ?? '?') . ' (inferido): ' . $n,
      array_keys($resumo['por_modalidade']), $resumo['por_modalidade']))) ?>.
  <?= e($resumo['cobertura']) ?></p>
<?php endif; ?>
  <nav class="abas" aria-label="Filtrar a lista">
<?php foreach ($rotulos as $k => $r): ?>
    <a href="/painel/alerj-licitacoes<?= $k === 'abertas' ? '' : '?' . e(http_build_query(['f' => $k])) ?>"<?= $filtro === $k ? ' aria-current="page"' : '' ?><?= $k === 'abertas' ? ' aria-label="' . e($r) . '"' : '' ?>><?= e($k === 'abertas' ? 'Abertas' : $r) ?></a>
<?php endforeach; ?>
  </nav>
</section>

<section class="painel" aria-labelledby="l-lista">
  <h2 id="l-lista"><?= e($rotulos[$filtro]) ?> (<?= count($linhas) ?>)</h2>
<?php if (!$linhas): ?>
  <p><?= !$resumo['carregada']
      ? 'Nenhuma linha: a base de licitações da ALERJ não foi carregada neste ambiente.'
      : 'Nenhuma licitação neste filtro. A base está carregada; o filtro é que não tem resultado.' ?></p>
<?php else: ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Licitações da ALERJ, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Licitações da ALERJ, em ordem da data da sessão.</caption>
    <thead>
      <tr>
        <th scope="col">Sessão</th>
        <th scope="col">Licitação</th>
        <th scope="col">Modalidade (letra da ALERJ; nome inferido)</th>
        <th scope="col">Situação</th>
        <th scope="col">Objeto</th>
        <th scope="col" class="num">Valor estimado</th>
        <th scope="col">Documentos</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($linhas as $l): ?>
      <tr>
        <td><?= $l['sessao'] ? e(date('d/m/Y H:i', (int) strtotime((string) $l['sessao']))) : '—' ?></td>
        <td><?= e($l['titulo']) ?><?= $l['processo'] ? '<br><small>Processo ' . e((string) $l['processo']) . '</small>' : '' ?><?= $l['na_pagina'] ? '' : '<br><small>não aparece mais na página</small>' ?></td>
        <td><?= e($l['letra']) ?> · <?= e($l['modalidade']) ?></td>
        <td><?= e($l['situacao']) ?></td>
        <td><?= e($l['objeto']) ?></td>
        <td class="num"><?= $l['valor'] === null ? '—' : e($brl((float) $l['valor'])) ?></td>
        <td>
<?php if (!$l['documentos']): ?>
          nenhum
<?php else: ?>
          <ul>
<?php foreach ($l['documentos'] as $doc): ?>
            <li><a href="<?= e($doc['url']) ?>" rel="noopener" target="_blank"><?= e($doc['nome'] !== '' ? $doc['nome'] : 'arquivo ' . $doc['arquivo']) ?><span class="oculto-visualmente"> (abre na ALERJ, em nova aba)</span></a></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Ordenado pela data da sessão (as mais próximas primeiro em “Abertas”; as mais recentes primeiro nos outros filtros). Os documentos são ZIPs com o
  edital e os anexos, hospedados pela ALERJ: o Lupa não os guarda. O nome da modalidade é inferido do prefixo dos documentos, não vem da página.
  Licitação que deixou de aparecer na página continua aqui, marcada; isso não diz que foi encerrada.</p>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Licitações da ALERJ';
require __DIR__ . '/_layout.php';
