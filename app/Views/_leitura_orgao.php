<?php
/**
 * Leitura do órgão (RF-ORG-4): grau da unidade e famílias, os achados em quatro partes (fato com número, raridade entre as unidades, explicação legítima
 * e documento que decide, família), os fornecedores dela em padrão com link para a ficha, os documentos a pedir e a minuta de LAI. Só no painel.
 *
 * @var array $orgao  Leitura::orgaoCaso()
 * @var string $idOrgao  id do título, para o aria-labelledby
 */
declare(strict_types=1);
$graus = ['padrao' => 'padrão', 'pista' => 'pista', 'anotacao' => 'anotação', 'nenhum' => 'nenhum achado'];
$pistas = array_values(array_filter($orgao['achados'], static fn ($a) => $a['grau'] === 'pista'));
$anotacoes = array_values(array_filter($orgao['achados'], static fn ($a) => $a['grau'] !== 'pista'));
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$achado = static function (array $a) use ($idOrgao): string {
    [$n, $m, $pct] = $a['raridade'];
    return '<li class="fator" id="' . e($idOrgao . '-' . $a['id']) . '"><div class="fator__topo"><strong class="fator__nome">' . e($a['titulo']) . '</strong>'
        . '<span class="fator__peso">' . e($a['grau'] === 'pista' ? 'pista' : 'anotação') . '</span><span class="fator__fonte">família: ' . e($a['familia']) . '</span></div>'
        . '<p class="fator__detalhe"><strong>Fato.</strong> ' . e($a['fato']) . '</p>'
        . '<p class="fator__detalhe"><strong>Raridade.</strong> ' . e(number_format($n, 0, ',', '.')) . ' de ' . e(number_format($m, 0, ',', '.')) . ' unidades (' . e(number_format($pct, 1, ',', '.')) . '%) com pista neste sinal, entre as unidades com R$ 10 milhões ou mais em contratos com fornecedor privado em 24 meses.</p>'
        . '<p class="fator__detalhe"><strong>Explicação legítima provável.</strong> ' . e($a['roteiro'][0]) . '. <strong>O que resolve.</strong> ' . e($a['roteiro'][1]) . '. <strong>Onde.</strong> ' . e($a['roteiro'][2]) . '.</p>'
        . '<p class="apoio"><strong>Família e grau.</strong> ' . e($a['familia']) . ', ' . e($a['grau'] === 'pista' ? 'pista (conta uma família)' : 'anotação (não conta para convergência)') . '.</p></li>';
};
$nomes = $orgao['forn_padrao'] ? Leitura::orgaoNomes(array_column($orgao['forn_padrao'], 0)) : [];
$maioresNomes = Leitura::orgaoNomes(array_column($orgao['maiores'], 0));
$mid = $idOrgao . '-minuta';
?>
<section class="painel" aria-labelledby="<?= e($idOrgao) ?>"><h2 id="<?= e($idOrgao) ?>">Leitura do órgão <span class="apoio">(<?= e($orgao['sigla']) ?>; <?= count($orgao['achados']) ?> achados)</span></h2>
<p class="aviso" role="note"><?= e(Leitura::AVISO) ?> A leitura olha o conjunto dos contratos da unidade; cada fornecedor isolado explica uma parte e o órgão explica o resto.</p>
<p><strong>Grau do órgão:</strong> <?= e($graus[$orgao['grau']] ?? $orgao['grau']) ?>.
<?php if ($orgao['familias']): ?> <strong>Famílias com pista:</strong> <?= e(implode(', ', $orgao['familias'])) ?>.<?php endif; ?>
<?php if ($orgao['padrao_desde'] && $orgao['grau'] !== 'padrao'): ?> <strong>Foi padrão desde</strong> <?= e(data_br($orgao['padrao_desde'])) ?>; hoje não é (a janela de 24 meses de hoje não tem pistas de três famílias).
<?php elseif ($orgao['padrao_desde']): ?> <strong>Virou padrão em</strong> <?= e(data_br($orgao['padrao_desde'])) ?> (pistas de três ou mais famílias na janela de 24 meses; a data é a do primeiro fim de trimestre desde 2021 em padrão ou, depois disso, a da primeira execução diária).<?php endif; ?></p>
<p class="prosa"><?= e(Leitura::PADRAO_ORGAO) ?></p>
<p class="apoio">Janela de 24 meses, de <?= e(data_br($orgao['de'])) ?> a <?= e(data_br($orgao['fim'])) ?>; <?= e($brl((float) $orgao['total'])) ?> em contratos com fornecedor privado (SIGA). Universo: <?= (int) $orgao['universo'] ?> unidades com R$ 10 milhões ou mais.
  Cortes das 10% de unidades mais altas, medidos nesta execução: concentração <?= e(number_format(100 * $orgao['cortes']['concentracao'], 1, ',', '.')) ?>%, contratação direta <?= e(number_format(100 * $orgao['cortes']['direta'], 1, ',', '.')) ?>%,
  série de inexigibilidade <?= (int) $orgao['cortes']['serie'] ?> fornecedor(es), fornecedores em padrão <?= e(number_format(100 * $orgao['cortes']['fornecedores'], 1, ',', '.')) ?>%.</p>
<?php if (!$orgao['achados']): ?>
  <p>Nenhum achado nas bases públicas consultadas. Isso não significa que está tudo certo.</p>
<?php else: ?>
  <?php if ($pistas): ?><h3>Pistas (<?= count($pistas) ?>)</h3><ul class="fatores"><?php foreach ($pistas as $a) { echo $achado($a); } ?></ul><?php endif; ?>
  <?php if ($anotacoes): ?><details><summary>Anotações (<?= count($anotacoes) ?>): sinais abaixo do corte, que não contam para convergência</summary><ul class="fatores"><?php foreach ($anotacoes as $a) { echo $achado($a); } ?></ul></details><?php endif; ?>
<?php endif; ?>
  <h3>Maiores fornecedores da unidade na janela</h3>
  <ul class="lista"><?php foreach ($orgao['maiores'] as [$raiz, $v]): ?><li><a href="/painel/empresa/<?= e(rawurlencode((string) $raiz)) ?>"><?= e(($maioresNomes[$raiz] ?? '') !== '' ? $maioresNomes[$raiz] : (string) $raiz) ?></a> <span class="apoio">(<?= e($brl((float) $v)) ?>)</span></li><?php endforeach; ?></ul>
  <h3>Fornecedores da unidade em padrão na leitura por empresa (<?= (int) $orgao['n_forn_padrao'] ?>)</h3>
<?php if ($orgao['forn_padrao']): ?>
  <ul class="lista"><?php foreach ($orgao['forn_padrao'] as [$raiz, $v]): ?><li><a href="/painel/empresa/<?= e(rawurlencode((string) $raiz)) ?>"><?= e(($nomes[$raiz] ?? '') !== '' ? $nomes[$raiz] : (string) $raiz) ?></a> <span class="apoio">(<?= e($brl((float) $v)) ?> na janela)</span></li><?php endforeach; ?></ul>
<?php else: ?>
  <p>Nenhum fornecedor desta unidade está em padrão na janela.</p>
<?php endif; ?>
<?php if ($orgao['documentos']): ?>
  <h3>Documentos a pedir</h3><ul class="lista"><?php foreach ($orgao['documentos'] as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
  <details class="minuta"><summary>Minuta de pedido de informação (LAI) do órgão</summary><p class="campo"><label for="<?= e($mid) ?>">Texto da minuta de LAI: <?= e($orgao['sigla']) ?></label>
    <textarea id="<?= e($mid) ?>" rows="18" readonly><?= e(Leitura::orgaoMinutaLai($orgao)) ?></textarea></p>
    <p class="apoio">Rascunho para a pessoa revisar e copiar. O painel não envia nada.</p></details>
<?php endif; ?>
</section>
<?php try { $eventosDoCatalogo = Eventos::doOrgao((string) $orgao['sigla']); $idEventos = 'c-orgao-eventos'; require __DIR__ . '/_eventos_do_catalogo.php'; } catch (Throwable $e) { error_log((string) $e); } ?>
