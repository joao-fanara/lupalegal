<?php
/**
 * Leitura por evento (RF-EVT-4): grau da edição mais recente, uma tabela por edição, os achados nas quatro partes, os documentos a pedir e a minuta de LAI de
 * cada unidade. Id fora do catálogo: 404 do painel. HTML do servidor, sem JS.
 * @var array $acesso
 * @var string $chave  id do evento (de /painel/evento/{chave})
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
$ev = null;
try { $ev = Eventos::caso((string) $chave); } catch (Throwable $e) { error_log((string) $e); }
if ($ev === null) {
    http_response_code(404);
    ver('painel/erro', ['acesso' => $acesso, 'caminho' => $caminho ?? '', 'mensagem' => 'Página não encontrada.']);
    return;
}
ob_start();
$graus = ['padrao' => 'padrão', 'pista' => 'pista', 'anotacao' => 'anotação', 'nenhum' => 'nenhum achado'];
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$mods = [0 => 'outra (pregão ou similar)', 1 => 'dispensa', 2 => 'inexigibilidade'];
$raizes = [];
foreach ($ev['edicoes'] as $x) { foreach ($x['contratos'] as $c) { $raizes[$c[2]] = true; } }
$nomes = $raizes ? Leitura::orgaoNomes(array_keys($raizes)) : [];
$un = $ev['nomes_unidades'];
$achado = static function (array $a, int $ano) use ($ev): string {
    [$n, $m, $pct] = $a['raridade'];
    $rar = $ev['calculado']
        ? e(number_format($n, 0, ',', '.')) . ' de ' . e(number_format($m, 0, ',', '.')) . ' edições (' . e(number_format($pct, 1, ',', '.')) . '%) com pista neste sinal, entre as edições de todos os eventos do catálogo com fornecedor privado.'
        : 'Ainda não medida: o catálogo tem ' . (int) $ev['n_edicoes'] . ($ev['n_edicoes'] === 1 ? ' edição' : ' edições') . ' e o corte dos 10% mais altos só vale com ' . (int) $ev['minimo'] . ' ou mais. Por isso o achado é anotação.';
    return '<li class="fator" id="' . e('ev-' . $ano . '-' . $a['id']) . '"><div class="fator__topo"><strong class="fator__nome">' . e($a['titulo']) . '</strong>'
        . '<span class="fator__peso">' . e($a['grau'] === 'pista' ? 'pista' : 'anotação') . '</span><span class="fator__fonte">família: ' . e($a['familia']) . '</span></div>'
        . '<p class="fator__detalhe"><strong>Fato.</strong> ' . e($a['fato']) . '</p>'
        . '<p class="fator__detalhe"><strong>Raridade.</strong> ' . $rar . '</p>'
        . '<p class="fator__detalhe"><strong>Explicação legítima provável.</strong> ' . e($a['roteiro'][0]) . '. <strong>O que resolve.</strong> ' . e($a['roteiro'][1]) . '. <strong>Onde.</strong> ' . e($a['roteiro'][2]) . '.</p>'
        . '<p class="apoio"><strong>Família e grau.</strong> ' . e($a['familia']) . ', ' . e($a['grau'] === 'pista' ? 'pista (conta uma família)' : 'anotação (não conta para convergência)') . '.</p></li>';
};
$edicoes = array_reverse($ev['edicoes'], true);
$ultima = $ev['ultima'] !== null ? $ev['edicoes'][$ev['ultima']] : null;
?>
<p class="trilha"><a href="/painel/inexigibilidade-em-serie#eventos">Alertas de contratação, eventos</a></p>
<h1 class="titulo"><?= e($ev['nome']) ?></h1>
<div class="aviso" role="note"><p><strong><?= e(Eventos::AVISO) ?></strong> A leitura olha o conjunto dos contratos do evento; cada unidade e cada fornecedor explicam uma parte.</p></div>
<section class="painel" aria-labelledby="ev-leitura"><h2 id="ev-leitura">Leitura do evento <span class="apoio">(<?= count($ev['edicoes']) ?> edições com contrato)</span></h2>
<?php if ($ultima): ?>
<p><strong>Grau da edição mais recente (<?= (int) $ev['ultima'] ?>):</strong> <?= e($graus[$ev['grau']] ?? $ev['grau']) ?>.
<?php if ($ev['familias']): ?> <strong>Famílias com pista:</strong> <?= e(implode(', ', $ev['familias'])) ?>.<?php endif; ?>
<?php if ($ev['vigente']): ?> <strong>Padrão vigente</strong> na edição de <?= (int) $ev['ultima'] ?>.
<?php elseif ($ev['encerrado']): ?> <strong>Padrão encerrado:</strong> houve padrão em <?= e(implode(', ', $ev['padrao_anos'])) ?>; a edição mais recente já não o repete.<?php endif; ?></p>
<?php else: ?>
<p>Nenhum contrato do SIGA casa com este evento nos dados carregados.</p>
<?php endif; ?>
<?php if (!$ev['calculado']): ?>
<p class="aviso" role="note"><strong>Tudo aqui é anotação.</strong> O catálogo de eventos tem <?= (int) $ev['n_edicoes'] ?> <?= $ev['n_edicoes'] === 1 ? 'edição' : 'edições' ?> com contrato, e o corte dos 10% mais altos entre as edições só vale com <?= (int) $ev['minimo'] ?> ou mais. Enquanto isso, o painel mostra o fato, o número e o documento a pedir, mas não diz que uma edição é rara.</p>
<?php endif; ?>
<p class="prosa"><?= e(Eventos::PADRAO_EVENTO) ?></p>
<p class="apoio">O evento é uma entrada do catálogo confirmada por pessoa (<?= e((string) $ev['confirmado_por']) ?>, em <?= e(data_br((string) $ev['confirmado_em'])) ?>). O contrato entra pelo texto do objeto, quando ele traz um dos nomes: <?= e(implode('; ', $ev['apelidos'])) ?>.
  Edição é o ano da contratação. Contratos cancelados ficam fora. Ente público e estatal aparecem na tabela, mas não entram nos sinais.
  Organizador: <?= $ev['organizador'] !== null ? e((string) $ev['organizador']) . ' (fonte: ' . e((string) $ev['fonte_organizador']) . ')' : 'não informado (o catálogo só guarda o organizador com fonte)' ?>.</p>
</section>
<?php foreach ($edicoes as $ano => $x):
    $pistas = array_values(array_filter($x['achados'], static fn ($a) => $a['grau'] === 'pista'));
    $anot = array_values(array_filter($x['achados'], static fn ($a) => $a['grau'] !== 'pista')); ?>
<section class="painel" aria-labelledby="ev-<?= (int) $ano ?>"><h2 id="ev-<?= (int) $ano ?>">Edição de <?= (int) $ano ?> <span class="apoio">(<?= e($graus[$x['grau']] ?? $x['grau']) ?>)</span></h2>
  <p class="apoio"><?= (int) $x['unidades'] ?> unidade(s) e <?= (int) $x['fornecedores'] ?> fornecedor(es) nos sinais; <?= count($x['contratos']) ?> contrato(s), <?= e($brl((float) $x['total'])) ?>.
    <?php if ($x['familias']): ?>Famílias com pista: <?= e(implode(', ', $x['familias'])) ?>.<?php endif; ?></p>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Contratos da edição de <?= (int) $ano ?>, tabela com rolagem horizontal"><table class="tabela">
    <caption>Contratos do evento na edição de <?= (int) $ano ?> (SIGA)</caption>
    <thead><tr><th scope="col">Unidade</th><th scope="col">Fornecedor</th><th scope="col">Data</th><th scope="col">Modalidade</th><th scope="col" class="num">Valor</th><th scope="col" class="num">Quantidade</th><th scope="col" class="num">Preço unitário</th><th scope="col">Nos sinais</th></tr></thead>
    <tbody>
<?php foreach ($x['contratos'] as $c): ?>
      <tr><th scope="row"><a href="/painel/orgao/<?= e(rawurlencode(strtolower((string) $c[1]))) ?>"><?= e((string) $c[1]) ?></a></th>
        <td><a href="/painel/empresa/<?= e(rawurlencode((string) $c[2])) ?>"><?= e(($nomes[$c[2]] ?? '') !== '' ? $nomes[$c[2]] : (string) $c[2]) ?></a></td>
        <td><?= e(data_br((string) $c[3])) ?></td><td><?= e($mods[$c[5]] ?? '') ?></td><td class="num"><?= e($brl((float) $c[4])) ?></td>
        <td class="num"><?= $c[6] !== null ? e(number_format((float) $c[6], 0, ',', '.') . ' ' . $c[7]) : '<span class="apoio">não consta no objeto</span>' ?></td>
        <td class="num"><?= $c[6] !== null && $c[6] > 0 ? e($brl((float) $c[4] / (float) $c[6]) . ' por ' . $c[7]) : '<span class="apoio">não calculado</span>' ?></td>
        <td><?= $c[8] === 1 ? 'sim' : 'não (ente público, estatal ou fora do universo)' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php if (!$x['achados']): ?>
  <p>Nenhum achado nesta edição (nenhum contrato de fornecedor privado).</p>
<?php else: ?>
  <?php if ($pistas): ?><h3>Pistas (<?= count($pistas) ?>)</h3><ul class="fatores"><?php foreach ($pistas as $a) { echo $achado($a, (int) $ano); } ?></ul><?php endif; ?>
  <?php if ($anot): ?><h3>Anotações (<?= count($anot) ?>)</h3><p class="apoio">Sinais que não contam para convergência<?= $ev['calculado'] ? ': abaixo do corte' : ': o catálogo ainda é pequeno para o corte' ?>.</p><ul class="fatores"><?php foreach ($anot as $a) { echo $achado($a, (int) $ano); } ?></ul><?php endif; ?>
<?php endif; ?>
</section>
<?php endforeach; ?>
<?php if ($ultima && $ultima['documentos']): ?>
<section class="painel" aria-labelledby="ev-docs"><h2 id="ev-docs">Documentos a pedir (edição de <?= (int) $ev['ultima'] ?>)</h2>
  <ul class="lista"><?php foreach ($ultima['documentos'] as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
  <h3>Minuta de pedido de informação (LAI), uma por unidade</h3>
<?php foreach (array_values(array_unique(array_column($ultima['contratos'], 1))) as $i => $sigla): $mid = 'ev-minuta-' . $i; ?>
  <details class="minuta"><summary><?= e($sigla . (($un[$sigla] ?? '') !== '' ? ' - ' . $un[$sigla] : '')) ?></summary><p class="campo"><label for="<?= e($mid) ?>">Texto da minuta de LAI: <?= e((string) $sigla) ?></label>
    <textarea id="<?= e($mid) ?>" rows="16" readonly><?= e(Eventos::minutaLai($ev, (int) $ev['ultima'], (string) $sigla, (string) ($un[$sigla] ?? ''))) ?></textarea></p></details>
<?php endforeach; ?>
  <p class="apoio">Rascunho para a pessoa revisar e copiar. O painel não envia nada.</p>
</section>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = $ev['nome'];
require __DIR__ . '/_layout.php';
