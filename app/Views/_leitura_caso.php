<?php
/**
 * Leitura do caso (RF-MET-4): grau do caso e famílias, quando virou padrão, os achados em quatro partes (fato, raridade, explicações
 * legítimas e documento que decide, família e grau), as anotações recolhidas e os documentos a pedir. Só no painel; nunca na ficha pública.
 *
 * @var array $leitura  Leitura::caso()
 * @var string $idLeitura  id do título, para o aria-labelledby
 */
declare(strict_types=1);
require_once __DIR__ . '/painel/_evidencias.php';
$graus = ['padrao' => 'padrão', 'pista' => 'pista', 'anotacao' => 'anotação', 'nenhum' => 'nenhum achado'];
$pistas = array_values(array_filter($leitura['achados'], static fn ($a) => $a['grau'] === 'pista'));
$anotacoes = array_values(array_filter($leitura['achados'], static fn ($a) => $a['grau'] !== 'pista'));
$achado = static function (array $a) use ($idLeitura): string {
    $h = '<li class="fator evidencia-ficha" id="' . e($idLeitura . '-' . $a['id']) . '" tabindex="-1"><div class="fator__topo"><strong class="fator__nome">' . e($a['titulo']) . '</strong>'
        . pn_evidencia_sinal($a['grau'] === 'pista' ? 'pista' : 'anotacao') . '<span class="fator__fonte">família: ' . e($a['familia']) . '</span></div>'
        . '<p class="fator__detalhe evidencia-fato">' . pn_evidencia_sinal('fato') . ' ' . e($a['fato']) . '</p>'
        . ($a['link'] || $a['desde'] ? '<p class="evidencia-fonte">'
            . ($a['link'] ? '<a href="' . e(portal($a['link'])) . '" aria-label="' . e('Abrir a publicação no Diário: ' . $a['titulo'] . ' (' . $a['id'] . ', cartão)') . '">Abrir a publicação no Diário</a>' : '')
            . ($a['desde'] ? ' <span class="apoio">Vale desde ' . e(data_br($a['desde'])) . '.</span>' : '') . '</p>' : '')
        . pn_evidencia_raridade($a['raridade']) . pn_evidencia_proximo($a['roteiro']) . '</li>';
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
// Anotações citadas pela IA já nascem abertas; links não dependem de fragmento abrir details.
$refsCitadas = [];
foreach ($iaTexto['redatora']['conteudo']['frases'] ?? [] as $frase) {
    foreach ((array) ($frase['achados'] ?? []) as $ref) { $refsCitadas[] = (string) $ref; }
}
foreach ($iaTexto['contraditora']['conteudo']['explicacoes'] ?? [] as $explicacao) {
    $refsCitadas[] = (string) ($explicacao['achado'] ?? '');
}
$idsCitados = array_values(array_intersect_key($ia['refs'] ?? [], array_fill_keys($refsCitadas, true)));
$abreAnotacoes = !empty($completa) || array_intersect(array_column($anotacoes, 'id'), $idsCitados) !== [];
$fontesLeitura = array_values(array_filter($leitura['achados'], static fn ($a) => !empty($a['link'])));
$rotuloIA = static fn (array $x): string => 'gerado por IA, conferido automaticamente; modelo ' . e($x['modelo']) . ', ' . e(data_br(substr($x['gerado'], 0, 10)));
?>
<section class="painel evidencia-mesa" aria-labelledby="<?= e($idLeitura) ?>"><div class="evidencia-cabecalho"><h2 id="<?= e($idLeitura) ?>">Leitura do caso <span class="apoio">(<?= count($leitura['achados']) ?> achados)</span></h2>
<?= pn_evidencia_legenda(Leitura::PADRAO_EMPRESA, Leitura::AVISO, !empty($completa)) ?></div>
<p class="apoio evidencia-ressalva">Indício para verificação, não prova de irregularidade.</p>
<div class="evidencia-mesa__grade<?= !$leitura['achados'] ? ' evidencia-mesa__grade--vazio' : '' ?>"><div class="evidencia-mesa__fatos">
<p><strong>Grau do caso:</strong> <?= e($graus[$leitura['grau']] ?? $leitura['grau']) ?>.
<?php if ($leitura['familias']): ?> <strong>Famílias com pista:</strong> <?= e(implode(', ', $leitura['familias'])) ?>.<?php endif; ?>
<?php if ($leitura['padrao_desde'] && ($leitura['padrao_ate'] ?? null)): ?> <strong>Padrão encerrado:</strong> de <?= e(data_br($leitura['padrao_desde'])) ?> a <?= e(data_br($leitura['padrao_ate'])) ?> (hoje <?= (int) ($leitura['familias_hoje'] ?? 0) ?> família(s) com pista valem; para ser padrão são três ou mais famílias distintas).
<?php elseif ($leitura['padrao_desde']): ?> <strong>Padrão vigente desde</strong> <?= e(data_br($leitura['padrao_desde'])) ?> (pistas de três ou mais famílias distintas, cada uma valendo até 24 meses depois da última evidência)<?= !empty($leitura['padrao_sem_data']) ? '; data da primeira observação (o fator não tem data na fonte)' : '' ?>.<?php endif; ?></p>

<?php if (!empty($iaTexto['redatora']['conteudo']['frases'])): $r = $iaTexto['redatora']; ?>
  <h3>Resumo <span class="apoio">(<?= $rotuloIA($r) ?>)</span></h3>
  <ul class="lista"><?php foreach ($r['conteudo']['frases'] as $f): ?><li><?= e((string) $f['texto']) ?> <span class="apoio">(achados <?= $citados((array) $f['achados']) ?>)</span></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if (!empty($iaTexto['contraditora']['conteudo']['explicacoes'])): $c = $iaTexto['contraditora']; ?>
  <h3>Outras explicações possíveis <span class="apoio">(geradas por IA, não verificadas; modelo <?= e($c['modelo']) ?>, <?= e(data_br(substr($c['gerado'], 0, 10))) ?>)</span></h3>
  <ul class="lista"><?php foreach ($c['conteudo']['explicacoes'] as $x): ?><li><?= e((string) $x['explicacao']) ?> <strong>O que decidiria.</strong> <?= e((string) $x['documento']) ?> <span class="apoio">(achado <?= $citados([(string) $x['achado']]) ?>)</span></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if (!$leitura['achados']): ?>
  <p><?= pn_evidencia_sinal('ausencia') ?>. Nenhum achado nas bases públicas consultadas. Isso não significa que está tudo certo: veja <?php if (!empty($idLimitesLeitura)): ?><a href="#<?= e($idLimitesLeitura) ?>">o que esta ficha não mostra</a><?php else: ?>o que esta ficha não mostra<?php endif; ?>.</p>
<?php else: ?>
  <?php if ($pistas): ?><h3>Pistas (<?= count($pistas) ?>)</h3><ul class="fatores"><?php foreach ($pistas as $a) { echo $achado($a); } ?></ul><?php endif; ?>
  <?php if ($anotacoes): ?><details class="evidencia-anotacoes"<?= $abreAnotacoes ? ' open' : '' ?>><summary>Anotações (<?= count($anotacoes) ?>): fatos comuns ou coincidências, que não contam para convergência</summary><ul class="fatores"><?php foreach ($anotacoes as $a) { echo $achado($a); } ?></ul></details><?php endif; ?>
<?php endif; ?>
</div>
<?php if ($leitura['achados']): ?>
<aside class="evidencia-mesa__lateral" aria-labelledby="<?= e($idLeitura . '-documentos') ?>">
  <div class="evidencia-lateral__bloco"><h3 id="<?= e($idLeitura . '-documentos') ?>">Documentos e fontes</h3>
    <?php if ($leitura['documentos']): ?><h4>Documentos a pedir</h4><ul class="lista evidencia-docs"><?php foreach ($leitura['documentos'] as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
      <?php if (!empty($idMinutasLeitura)): ?><p class="apoio">Consulte a <a href="#<?= e($idMinutasLeitura) ?>">minuta de LAI</a> para revisão, mais abaixo.</p><?php endif; ?>
    <?php else: ?><p class="apoio">Nenhum documento listado para pedir nesta leitura.</p><?php endif; ?>
    <?php if ($fontesLeitura): ?><h4>Fontes dos achados</h4><ul class="lista evidencia-docs">
      <?php foreach ($fontesLeitura as $a): ?><li><strong><?= e($a['titulo']) ?></strong> <span class="apoio"><?= $a['grau'] === 'pista' ? 'Pista' : 'Anotação' ?></span> <a href="<?= e(portal($a['link'])) ?>" aria-label="<?= e('Abrir a publicação no Diário: ' . $a['titulo'] . ' (' . $a['id'] . ', lista de fontes)') ?>">Abrir a publicação no Diário</a><?= $a['desde'] ? ' <span class="apoio">Vale desde ' . e(data_br($a['desde'])) . '.</span>' : '' ?></li><?php endforeach; ?>
    </ul><?php else: ?><p class="apoio">Nenhum link de publicação listado nos achados desta leitura.</p><?php endif; ?>
  </div>
  <?php if (!empty($idRelacoesLeitura) || !empty($idLimitesLeitura)): ?>
  <div class="evidencia-lateral__bloco"><h3>Outras seções da ficha</h3>
    <ul class="lista evidencia-docs"><?php if (!empty($idRelacoesLeitura)): ?><li><a href="#<?= e($idRelacoesLeitura) ?>">Que relações precisam de contexto?</a></li><?php endif; ?>
    <?php if (!empty($idLimitesLeitura)): ?><li><a href="#<?= e($idLimitesLeitura) ?>">O que esta ficha não mostra</a></li><?php endif; ?></ul>
  </div>
  <?php endif; ?>
</aside>
<?php endif; ?>
</div>
</section>
