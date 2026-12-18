<?php
/**
 * Emendas impositivas da ALERJ a entidades privadas (associações e fundações), cruzadas com contratos e sanções.
 * Leitura pura: não altera score, fator nem padrão. Receber emenda não é indício.
 *
 * @var array $acesso
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$filtro = is_string($_GET['f'] ?? null) ? $_GET['f'] : 'todos';
if (!in_array($filtro, Emendas::FILTROS, true)) {
    $filtro = 'todos';
}
$d = Emendas::lista($filtro);
$linhas = $d['linhas'];
$resumo = $d['resumo'];
$rotulos = [
    'todos' => 'Todas as entidades',
    'contrato' => 'Com contrato no Estado (SIGA)',
    'sancao' => 'Com sanção registrada',
    'impedida' => 'Com emenda impedida',
];
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
ob_start();
?>
<h1 class="titulo">Emendas parlamentares da ALERJ</h1>
<p class="apoio">Entidades privadas (associações e fundações) que aparecem como beneficiárias de emendas impositivas da ALERJ, com o deputado autor,
a secretaria que executa a emenda e o que o Estado já contratou ou sancionou na mesma entidade. É uma leitura de contexto: fica fora do score.
Fonte: <a href="https://transparencia.alerj.rj.gov.br/section/report/121" rel="noopener">portal de transparência da ALERJ</a>.</p>
<p class="aviso" role="note"><?= e(Emendas::aviso($resumo['carga'])) ?></p>

<section class="painel" aria-labelledby="e-resumo">
  <h2 id="e-resumo">O que o cruzamento mostra</h2>
<?php if (!$resumo['carregada']): ?>
  <p class="apoio">A base de emendas da ALERJ ainda não foi carregada neste ambiente. Não conclua nada pela ausência de linhas.</p>
<?php else: ?>
  <p class="apoio"><?= (int) $resumo['entidades'] ?> entidades privadas com CNPJ, somando <?= (int) $resumo['emendas'] ?> emendas e <?= e($brl((float) $resumo['valor'])) ?>.
  Destas, <?= (int) $resumo['com_contrato'] ?> têm contrato no Portal de Compras do Estado, <?= (int) $resumo['com_sancao'] ?> têm sanção registrada
  e <?= (int) $resumo['sem_receita'] ?> não têm cadastro da Receita carregado.</p>
<?php endif; ?>
  <nav class="abas" aria-label="Filtrar a lista">
<?php foreach ($rotulos as $k => $r): ?>
    <a href="/painel/emendas<?= $k === 'todos' ? '' : '?' . e(http_build_query(['f' => $k])) ?>"<?= $filtro === $k ? ' aria-current="page"' : '' ?>><?= e($r) ?></a>
<?php endforeach; ?>
  </nav>
</section>

<section class="painel" aria-labelledby="e-lista">
  <h2 id="e-lista"><?= e($rotulos[$filtro]) ?> (<?= count($linhas) ?>)</h2>
<?php if (!$linhas): ?>
  <p><?= !$resumo['carregada']
      ? 'Nenhuma linha: a base de emendas da ALERJ não foi carregada neste ambiente.'
      : 'Nenhuma entidade neste filtro. A base está carregada; o filtro é que não tem resultado.' ?></p>
<?php else: ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Entidades beneficiárias de emendas da ALERJ, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Entidades privadas beneficiárias de emendas impositivas da ALERJ, em ordem do valor das emendas.</caption>
    <thead>
      <tr>
        <th scope="col">Entidade</th>
        <th scope="col">Natureza</th>
        <th scope="col" class="num">Emendas</th>
        <th scope="col" class="num">Valor das emendas</th>
        <th scope="col" class="num">Pago (da emenda)</th>
        <th scope="col">Deputados autores</th>
        <th scope="col">Órgãos executores</th>
        <th scope="col" class="num">Emendas impedidas</th>
        <th scope="col">Contratos no SIGA</th>
        <th scope="col">Sanção</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($linhas as $l): ?>
      <tr>
        <td><a href="/painel/empresa/<?= e($l['raiz']) ?>"><?= e($l['nome']) ?></a><br><small>raiz <?= e($l['raiz']) ?><?= $l['sem_receita'] ? ' · sem cadastro da Receita' : '' ?></small></td>
        <td><?= e($l['natureza'] ?? '—') ?></td>
        <td class="num"><?= (int) $l['emendas'] ?></td>
        <td class="num"><?= e($brl((float) $l['valor'])) ?></td>
        <td class="num"><?= e($brl((float) $l['pago'])) ?></td>
        <td><?= e(implode('; ', $l['autores'])) ?></td>
        <td><?= e(implode('; ', $l['orgaos'])) ?></td>
        <td class="num"><?= (int) $l['impedidas'] ?></td>
        <td><?php if ($l['n_contratos'] > 0): ?><?= (int) $l['n_contratos'] ?> · <?= e($brl((float) $l['valor_contratos'])) ?><br><small><?= e(implode('; ', array_slice($l['unidades'], 0, 3))) ?><?= count($l['unidades']) > 3 ? ' e mais ' . (count($l['unidades']) - 3) : '' ?></small><?php else: ?>nenhum<?php endif; ?></td>
        <td><?= $l['sancao'] ? e($l['sancao']['fonte']) . ' · ' . e(data_br((string) $l['sancao']['data'])) : 'nenhuma' ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Ordenado pelo valor das emendas; a lista mostra as 300 primeiras e o filtro reduz antes do corte. Entra a entidade privada: natureza
  jurídica 2xxx ou 3xxx na Receita, ou, sem cadastro, a que recebeu emenda da modalidade “5 - OSC”. Ente público não entra. A sanção é a mais recente,
  de qualquer vigência.</p>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Emendas parlamentares da ALERJ';
require __DIR__ . '/_layout.php';
