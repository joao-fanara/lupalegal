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
$achado = static function (array $a): string {
    [$n, $m, $pct] = $a['raridade'];
    $h = '<li class="fator"><div class="fator__topo"><strong class="fator__nome">' . e($a['titulo']) . '</strong>'
        . '<span class="fator__peso">' . e($a['grau'] === 'pista' ? 'pista' : 'anotação') . '</span><span class="fator__fonte">família: ' . e($a['familia']) . '</span></div>'
        . '<p class="fator__detalhe"><strong>Fato.</strong> ' . e($a['fato'])
        . ($a['link'] ? ' <a href="' . e(portal($a['link'])) . '">Abrir a publicação no Diário</a>' : '')
        . ($a['desde'] ? ' Vale desde ' . e(data_br($a['desde'])) . '.' : '') . '</p>'
        . '<p class="fator__detalhe"><strong>Raridade.</strong> ' . e(number_format($n, 0, ',', '.')) . ' de ' . e(number_format($m, 0, ',', '.')) . ' fornecedores (' . e(number_format($pct, 1, ',', '.')) . '%) com contrato no SIGA desde 2019.</p>'
        . '<p class="fator__detalhe"><strong>Explicação legítima provável.</strong> ' . e($a['roteiro'][0]) . '. <strong>O que resolve.</strong> ' . e($a['roteiro'][1]) . '. <strong>Onde.</strong> ' . e($a['roteiro'][2]) . '.</p>'
        . '<p class="apoio"><strong>Família e grau.</strong> ' . e($a['familia']) . ', ' . e($a['grau'] === 'pista' ? 'pista (conta uma família)' : 'anotação (não conta para convergência)') . '.</p></li>';
    return $h;
};
?>
<section class="painel" aria-labelledby="<?= e($idLeitura) ?>"><h2 id="<?= e($idLeitura) ?>">Leitura do caso <span class="apoio">(<?= count($leitura['achados']) ?> achados)</span></h2>
<p class="aviso" role="note"><?= e(Leitura::AVISO) ?></p>
<p><strong>Grau do caso:</strong> <?= e($graus[$leitura['grau']] ?? $leitura['grau']) ?>.
<?php if ($leitura['familias']): ?> <strong>Famílias com pista:</strong> <?= e(implode(', ', $leitura['familias'])) ?>.<?php endif; ?>
<?php if ($leitura['padrao_desde']): ?> <strong>Virou padrão em</strong> <?= e(data_br($leitura['padrao_desde'])) ?> (pistas de três ou mais famílias, cada uma valendo até 24 meses depois da última evidência)<?= !empty($leitura['padrao_sem_data']) ? '; data da primeira observação (o fator não tem data na fonte)' : '' ?>.<?php endif; ?></p>
<?php if (!$leitura['achados']): ?>
  <p>Nenhum achado nas bases públicas consultadas. Isso não significa que está tudo certo: veja o que esta ficha não mostra.</p>
<?php else: ?>
  <?php if ($pistas): ?><h3>Pistas (<?= count($pistas) ?>)</h3><ul class="fatores"><?php foreach ($pistas as $a) { echo $achado($a); } ?></ul><?php endif; ?>
  <?php if ($anotacoes): ?><details><summary>Anotações (<?= count($anotacoes) ?>): fatos comuns ou coincidências, que não contam para convergência</summary><ul class="fatores"><?php foreach ($anotacoes as $a) { echo $achado($a); } ?></ul></details><?php endif; ?>
  <?php if ($leitura['documentos']): ?><h3>Documentos a pedir</h3><ul class="lista"><?php foreach ($leitura['documentos'] as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
  <p class="apoio">O mesmo pedido entra na minuta de LAI, mais abaixo.</p><?php endif; ?>
<?php endif; ?>
</section>
