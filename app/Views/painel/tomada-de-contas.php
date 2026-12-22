<?php
/**
 * Tomada de contas no Diário: o que o DOERJ publicou sobre instauração, comissão, revogação e
 * tomadas de contas especiais. Classificação automática (a tela marca) e trecho de cada menção.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$f = [
    'ano' => isset($_GET['ano']) && preg_match('/^\d{4}$/D', (string) $_GET['ano']) ? (string) $_GET['ano'] : '',
    'orgao' => isset($_GET['orgao']) && is_scalar($_GET['orgao']) && preg_match('/^[a-z0-9-]{1,120}$/D', (string) $_GET['orgao']) ? (string) $_GET['orgao'] : '',
    'categoria' => isset($_GET['categoria']) && isset(TomadasContas::CATEGORIAS[(string) $_GET['categoria']]) ? (string) $_GET['categoria'] : '',
    'pagina' => max(1, (int) ($_GET['pagina'] ?? 1)),
];
$r = TomadasContas::materias($f);
$processosDaPagina = array_values(array_filter(array_unique(array_column($r['itens'], 'processo')), 'is_string'));
$vinculos = $processosDaPagina ? TomadasContas::empresasPorProcessos($processosDaPagina) : [];
$titulo = static function (array $m): string {
    $r = trim((string) ($m['rotulo'] ?? ''));
    if ($r === '' && !empty($m['tipo'])) {
        $r = (string) $m['tipo'] . (!empty($m['numero']) ? ' nº ' . $m['numero'] : '');
    }
    return $r === '' ? 'Matéria sem título' : $r;
};
$empresasDoProcesso = static function (string $processo) use ($vinculos): array {
    return $vinculos[preg_replace('/\D/', '', $processo)] ?? [];
};
$vinculoHtml = static function (array $m) use ($empresasDoProcesso): string {
    $processo = trim((string) ($m['processo'] ?? ''));
    if ($processo === '') {
        return '';
    }
    $h = '<span class="apoio">Processo ' . e($processo)
        . ' · <a class="apoio" href="/painel/empresas?' . e(http_build_query(['processo' => $processo])) . '">cruzar com órgãos, empresas e contratos</a>';
    $empresas = $empresasDoProcesso($processo);
    if ($empresas) {
        $n = count($empresas);
        $h .= ' · ' . $n . ' empresa' . ($n === 1 ? '' : 's') . ' vinculada' . ($n === 1 ? '' : 's') . ': ';
        $nomes = [];
        foreach (array_slice($empresas, 0, 3) as $em) {
            $nomes[] = ($em['raiz'] !== null && $em['raiz'] !== ''
                ? '<a class="apoio" href="/painel/empresa/' . e(rawurlencode($em['raiz'])) . '">' . e($em['nome']) . '</a>' : e($em['nome']))
                . ($em['orgao'] !== '' ? ' <span class="apoio">(' . Texto::exibir((string) $em['orgao']) . ')</span>' : '');
        }
        $h .= implode('; ', $nomes) . ($n > 3 ? ' <span class="apoio">e mais ' . ($n - 3) . '</span>' : '');
    }
    return $h . '</span>';
};
?>
<h1 class="titulo">Tomada de contas <span class="apoio">(<?= number_format($r['total'], 0, ',', '.') ?>)</span></h1>
<p class="prosa"><strong>A pergunta:</strong> o que o Diário publicou sobre instauração, comissão e revogação de tomada de contas? <strong>Fase observada:</strong> a fase publicada no ato (instauração, comissão, revogação ou tomada especial), não o andamento interno do processo.</p>
<p class="prosa">A tomada de contas é o procedimento administrativo que apura responsabilidade quando a prestação de contas é omitida
  ou reprovada sem regularização, ou quando há irregularidade que cause (ou possa causar) dano ao dinheiro público: levanta os
  fatos, identifica os responsáveis, quantifica o prejuízo e busca o ressarcimento aos cofres públicos. No Estado do Rio, os atos
  do Diário citam sobretudo a Deliberação TCE-RJ nº 279/2017 e a Resolução CGE nº 107/2021. A <strong>tomada de contas especial</strong>
  é instaurada quando a prestação de contas é omitida ou reprovada sem regularização.</p>
<div class="aviso">
  <p><strong>Classificação automática, para navegar — não é a natureza jurídica do ato.</strong> Cada matéria recebe um rótulo de
    categoria por regras de texto; o trecho da menção fica ao lado para você conferir. O texto vem do PDF que a Imprensa Oficial
    publica como "sem valor legal": a prova continua sendo a edição oficial, aberta pelo link de cada item.</p>
</div>
<section class="painel" aria-label="Filtrar tomadas de contas">
  <form class="filtros" action="/painel/tomada-de-contas" method="get">
    <p class="campo"><label for="tc-ano">Ano</label><select id="tc-ano" name="ano"><option value="">Todos</option>
      <?php foreach ($r['anos'] as $a): ?><option value="<?= e((string) $a) ?>"<?= $f['ano'] === (string) $a ? ' selected' : '' ?>><?= e((string) $a) ?></option><?php endforeach; ?>
    </select></p>
    <p class="campo"><label for="tc-orgao">Órgão</label><select id="tc-orgao" name="orgao"><option value="">Todos</option>
      <?php foreach ($r['orgaos'] as $slug => $nome): ?><option value="<?= e((string) $slug) ?>"<?= $f['orgao'] === (string) $slug ? ' selected' : '' ?>><?= e((string) $nome) ?></option><?php endforeach; ?>
    </select></p>
    <p class="campo"><label for="tc-categoria">Tipo</label><select id="tc-categoria" name="categoria"><option value="">Qualquer</option>
      <?php foreach (TomadasContas::CATEGORIAS as $k => $rot): ?><option value="<?= e($k) ?>"<?= $f['categoria'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option><?php endforeach; ?>
    </select></p>
    <p class="campo campo--acoes"><button type="submit" class="botao">Aplicar</button> <a href="/painel/tomada-de-contas">Limpar</a></p>
  </form>
  <?php if ($f['ano'] !== '' || $f['orgao'] !== '' || $f['categoria'] !== ''): ?>
  <div class="filtros-ativos"><ul class="etiquetas" aria-label="Filtros ativos">
    <?php foreach ([['ano', 'Ano', $f['ano']], ['orgao', 'Órgão', $f['orgao'] !== '' ? ($r['orgaos'][$f['orgao']] ?? $f['orgao']) : ''], ['categoria', 'Tipo', $f['categoria'] !== '' ? TomadasContas::CATEGORIAS[$f['categoria']] : '']] as [$k, $rot, $v]):
        if ($v === '') { continue; }
    ?>
    <li class="etiqueta"><?= e($rot . ': ' . $v) ?> <a href="<?= e(pn_url_lista('/painel/tomada-de-contas', $f, [$k])) ?>"><span aria-hidden="true">×</span><span class="oculto-visualmente">Remover filtro <?= e($rot . ': ' . $v) ?></span></a></li>
    <?php endforeach; ?>
  </ul></div>
  <?php endif; ?>
</section>
<section class="painel" aria-label="Matérias sobre tomada de contas">
<?php if (!$r['itens']): ?>
  <p>Nenhuma matéria com estes filtros<?= $f['ano'] === '' && $f['orgao'] === '' && $f['categoria'] === '' ? ' no acervo' : '' ?>.</p>
<?php else: ?>
  <ol class="lista lista--blocos">
  <?php foreach ($r['itens'] as $m): ?>
    <li><span class="selo"><?= e(TomadasContas::CATEGORIAS[$m['categoria']]) ?></span>
      <a href="<?= e(portal('/ato/' . rawurlencode((string) $m['id']))) ?>"><strong><?= e(mb_strimwidth($titulo($m), 0, 160, '…')) ?></strong></a>
      <span class="apoio"><?= TomadasContas::orgaoRuido((string) $m['orgao']) ? 'Órgão não identificado' : Texto::exibir((string) $m['orgao']) ?> · <?= data_br((string) $m['data_pub']) ?><?= $m['pagina'] ? ' · p. ' . e((string) $m['pagina']) : '' ?> ·
        <a class="apoio" href="<?= e(portal('/ato/' . rawurlencode((string) $m['id']))) ?>">Abrir a publicação no Diário</a></span>
      <?= $vinculoHtml($m) ?>
      <span class="apoio"><?= e((string) $m['trecho']) ?></span></li>
  <?php endforeach; ?>
  </ol>
  <?= pn_paginacao('/painel/tomada-de-contas', $f, $f['pagina'], $r['paginas']) ?>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Tomada de contas';
require __DIR__ . '/_layout.php';
