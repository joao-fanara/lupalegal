<?php
/**
 * Contratos em vigor da ALERJ (Poder Legislativo), cruzados com o SIGA, as sanções e os vínculos.
 * Leitura pura: não altera score, fator nem padrão. Contratar com a ALERJ não é indício.
 *
 * @var array $acesso
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$filtro = is_string($_GET['f'] ?? null) ? $_GET['f'] : 'todos';
if (!in_array($filtro, AlerjContratos::FILTROS, true)) {
    $filtro = 'todos';
}
$d = AlerjContratos::lista($filtro);
$linhas = $d['linhas'];
$resumo = $d['resumo'];
$rotulos = [
    'todos' => 'Todas as empresas',
    'executivo' => 'Com contrato no Executivo (SIGA)',
    'sancao' => 'Com sanção registrada',
    'vinculo' => 'Com vínculo societário ou de contato',
    'fora' => 'Fora da última carga',
];
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
ob_start();
?>
<h1 class="titulo">Contratos da ALERJ</h1>
<p class="apoio">Empresas com contrato em vigor com a Assembleia Legislativa, o que o Executivo contratou das mesmas empresas e as sanções e vínculos que
elas têm. É uma leitura de contexto: fica fora do score.
Fonte: <a href="https://transparencia.alerj.rj.gov.br/orcamento-e-financas/contratos/dados" rel="noopener">portal de transparência da ALERJ</a>.</p>
<p class="aviso" role="note"><?= e(AlerjContratos::aviso($resumo['carga'])) ?></p>

<section class="painel" aria-labelledby="a-resumo">
  <h2 id="a-resumo">O que o cruzamento mostra</h2>
<?php if (!$resumo['carregada']): ?>
  <p class="apoio">A base de contratos da ALERJ ainda não foi carregada neste ambiente. Não conclua nada pela ausência de linhas.</p>
<?php else: ?>
  <p class="apoio"><?= (int) $resumo['raizes'] ?> empresas (raízes de CNPJ), somando <?= (int) $resumo['contratos'] ?> contratos e <?= e($brl((float) $resumo['valor'])) ?>.
  Destas, <?= (int) $resumo['com_siga'] ?> têm contrato no Portal de Compras do Estado (<?= e($brl((float) $resumo['valor_siga'])) ?>),
  <?= (int) $resumo['com_sancao'] ?> têm sanção registrada e <?= (int) $resumo['com_vinculo'] ?> têm vínculo com outra empresa.
  <?= (int) $resumo['descartados'] ?> contratos da última carga ficaram de fora por não terem CNPJ válido.</p>
<?php endif; ?>
  <nav class="abas" aria-label="Filtrar a lista">
<?php foreach ($rotulos as $k => $r): ?>
    <a href="/painel/alerj-contratos<?= $k === 'todos' ? '' : '?' . e(http_build_query(['f' => $k])) ?>"<?= $filtro === $k ? ' aria-current="page"' : '' ?>><?= e($r) ?></a>
<?php endforeach; ?>
  </nav>
</section>

<section class="painel" aria-labelledby="a-lista">
  <h2 id="a-lista"><?= e($rotulos[$filtro]) ?> (<?= count($linhas) ?>)</h2>
<?php if (!$linhas): ?>
  <p><?= !$resumo['carregada']
      ? 'Nenhuma linha: a base de contratos da ALERJ não foi carregada neste ambiente.'
      : 'Nenhuma empresa neste filtro. A base está carregada; o filtro é que não tem resultado.' ?></p>
<?php else: ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Empresas com contrato com a ALERJ, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Empresas com contrato em vigor com a ALERJ, em ordem do valor dos contratos.</caption>
    <thead>
      <tr>
        <th scope="col">Empresa</th>
        <th scope="col" class="num">Contratos</th>
        <th scope="col" class="num">Valor</th>
        <th scope="col" class="num">Em vigor na última carga</th>
        <th scope="col">Modalidades</th>
        <th scope="col">Objetos</th>
        <th scope="col">Contratos no SIGA</th>
        <th scope="col">Sanções</th>
        <th scope="col" class="num">Vínculos</th>
        <th scope="col">Nível no score</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($linhas as $l): ?>
      <tr>
        <td><a href="/painel/empresa/<?= e($l['raiz']) ?>"><?= e($l['nome']) ?></a><br><small>raiz <?= e($l['raiz']) ?></small></td>
        <td class="num"><?= (int) $l['contratos'] ?></td>
        <td class="num"><?= e($brl((float) $l['valor'])) ?></td>
        <td class="num"><?= (int) $l['vigentes'] ?></td>
        <td><?= e(implode('; ', $l['modalidades'])) ?></td>
        <td><?= e(implode('; ', $l['objetos'])) ?></td>
        <td><?= $l['n_siga'] > 0 ? (int) $l['n_siga'] . ' · ' . e($brl((float) $l['valor_siga'])) : 'nenhum' ?></td>
        <td><?= $l['n_sancoes'] > 0 ? (int) $l['n_sancoes'] . ($l['sancao_vigente'] ? ' · alguma vigente' : '') : 'nenhuma' ?></td>
        <td class="num"><?= (int) $l['vinculos'] ?></td>
        <td><?= e($l['nivel'] ?? '—') ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Ordenado pelo valor dos contratos. “Em vigor na última carga” conta os contratos que a página da ALERJ ainda mostrava; o que sai da lista
  continua aqui, com a data em que foi visto pela última vez. A sanção é de qualquer fonte e vigência, e o nível no score só aparece se o score já estava calculado.
  Pessoa física e documento sem CNPJ válido não entram.</p>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Contratos da ALERJ';
require __DIR__ . '/_layout.php';
