<?php
/**
 * Leitura do caso (RF-MET-4): grau do caso e famílias, quando virou padrão, os achados em quatro partes (fato, raridade, explicações
 * legítimas e documento que decide, família e grau), as anotações recolhidas e os documentos a pedir. Só no painel; nunca na ficha pública.
 *
 * @var array $leitura  Leitura::caso()
 * @var string $idLeitura  id do título, para o aria-labelledby
 */
declare(strict_types=1);
$graus = ['padrao' => 'padrão', 'pista' => 'pista', 'anotacao' => 'anotação', 'nenhum' => 'nenhum achado'];
$pistas = array_values(array_filter($leitura['achados'], static fn ($a) => $a['grau'] === 'pista'));
$anotacoes = array_values(array_filter($leitura['achados'], static fn ($a) => $a['grau'] !== 'pista'));
$achado = static function (array $a) use ($idLeitura): string {
    [$n, $m, $pct] = $a['raridade'];
    $h = '<li class="fator" id="' . e($idLeitura . '-' . $a['id']) . '"><div class="fator__topo"><strong class="fator__nome">' . e($a['titulo']) . '</strong>'
        . '<span class="fator__peso">' . e($a['grau'] === 'pista' ? 'pista' : 'anotação') . '</span><span class="fator__fonte">família: ' . e($a['familia']) . '</span></div>'
        . '<p class="fator__detalhe"><strong>Fato.</strong> ' . e($a['fato'])
        . ($a['link'] ? ' <a href="' . e(portal($a['link'])) . '">Abrir a publicação no Diário</a>' : '')
        . ($a['desde'] ? ' Vale desde ' . e(data_br($a['desde'])) . '.' : '') . '</p>'
        . '<p class="fator__detalhe"><strong>Raridade.</strong> ' . e(number_format($n, 0, ',', '.')) . ' de ' . e(number_format($m, 0, ',', '.')) . ' fornecedores (' . e(number_format($pct, 1, ',', '.')) . '%) com contrato no SIGA desde 2019.</p>'
        . '<p class="fator__detalhe"><strong>Explicação legítima provável.</strong> ' . e($a['roteiro'][0]) . '. <strong>O que resolve.</strong> ' . e($a['roteiro'][1]) . '. <strong>Onde.</strong> ' . e($a['roteiro'][2]) . '.</p>'
        . '<p class="apoio"><strong>Família e grau.</strong> ' . e($a['familia']) . ', ' . e($a['grau'] === 'pista' ? 'pista (conta uma família)' : 'anotação (não conta para convergência)') . '.</p></li>';
    return $h;
};
// IA (RF-MET-7): só o que passou nas travas e só se os achados de hoje são os que a IA leu (assinatura igual).
$ia = $leitura['achados'] ? Leitura::paraIA($leitura) : null;
$iaTexto = $ia ? Leitura::iaDoCaso((string) $leitura['raiz'], $ia['assinatura']) : [];
$citados = static function (array $ids) use ($ia, $idLeitura): string {
    $l = [];
    foreach ($ids as $i) {
        $real = $ia['refs'][$i] ?? null;
        $l[] = $real !== null ? '<a href="#' . e($idLeitura . '-' . $real) . '">' . e($i) . '</a>' : e((string) $i);
    }
    return implode(', ', $l);
};
$rotuloIA = static fn (array $x): string => 'gerado por IA, conferido automaticamente; modelo ' . e($x['modelo']) . ', ' . e(data_br(substr($x['gerado'], 0, 10)));
?>
<section class="painel" aria-labelledby="<?= e($idLeitura) ?>"><h2 id="<?= e($idLeitura) ?>">Leitura do caso <span class="apoio">(<?= count($leitura['achados']) ?> achados)</span></h2>
<p class="aviso" role="note"><?= e(Leitura::AVISO) ?></p>
<p><strong>Grau do caso:</strong> <?= e($graus[$leitura['grau']] ?? $leitura['grau']) ?>.
<?php if ($leitura['familias']): ?> <strong>Famílias com pista:</strong> <?= e(implode(', ', $leitura['familias'])) ?>.<?php endif; ?>
<?php if ($leitura['padrao_desde'] && ($leitura['padrao_ate'] ?? null)): ?> <strong>Padrão encerrado:</strong> de <?= e(data_br($leitura['padrao_desde'])) ?> a <?= e(data_br($leitura['padrao_ate'])) ?> (hoje <?= (int) ($leitura['familias_hoje'] ?? 0) ?> família(s) com pista valem; para ser padrão são três ou mais).
<?php elseif ($leitura['padrao_desde']): ?> <strong>Padrão vigente desde</strong> <?= e(data_br($leitura['padrao_desde'])) ?> (pistas de três ou mais famílias, cada uma valendo até 24 meses depois da última evidência)<?= !empty($leitura['padrao_sem_data']) ? '; data da primeira observação (o fator não tem data na fonte)' : '' ?>.<?php endif; ?></p>
<p class="prosa"><?= e(Leitura::PADRAO_EMPRESA) ?></p>
<?php if (!empty($iaTexto['redatora']['conteudo']['frases'])): $r = $iaTexto['redatora']; ?>
  <h3>Resumo <span class="apoio">(<?= $rotuloIA($r) ?>)</span></h3>
  <ul class="lista"><?php foreach ($r['conteudo']['frases'] as $f): ?><li><?= e((string) $f['texto']) ?> <span class="apoio">(achados <?= $citados((array) $f['achados']) ?>)</span></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if (!empty($iaTexto['contraditora']['conteudo']['explicacoes'])): $c = $iaTexto['contraditora']; ?>
  <h3>Outras explicações possíveis <span class="apoio">(geradas por IA, não verificadas; modelo <?= e($c['modelo']) ?>, <?= e(data_br(substr($c['gerado'], 0, 10))) ?>)</span></h3>
  <ul class="lista"><?php foreach ($c['conteudo']['explicacoes'] as $x): ?><li><?= e((string) $x['explicacao']) ?> <strong>O que decidiria.</strong> <?= e((string) $x['documento']) ?> <span class="apoio">(achado <?= $citados([(string) $x['achado']]) ?>)</span></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if (!$leitura['achados']): ?>
  <p>Nenhum achado nas bases públicas consultadas. Isso não significa que está tudo certo: veja o que esta ficha não mostra.</p>
<?php else: ?>
  <?php if ($pistas): ?><h3>Pistas (<?= count($pistas) ?>)</h3><ul class="fatores"><?php foreach ($pistas as $a) { echo $achado($a); } ?></ul><?php endif; ?>
  <?php if ($anotacoes): ?><details><summary>Anotações (<?= count($anotacoes) ?>): fatos comuns ou coincidências, que não contam para convergência</summary><ul class="fatores"><?php foreach ($anotacoes as $a) { echo $achado($a); } ?></ul></details><?php endif; ?>
  <?php if ($leitura['documentos']): ?><h3>Documentos a pedir</h3><ul class="lista"><?php foreach ($leitura['documentos'] as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
  <p class="apoio">O mesmo pedido entra na minuta de LAI, mais abaixo.</p><?php endif; ?>
<?php endif; ?>
</section>
