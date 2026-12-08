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
$d = Sancionados::lista($filtro);
$linhas = $d['linhas'];
$resumo = $d['resumo'];
$rotulos = [
    'todos' => 'Todas com sanção vigente',
    'alcanca' => 'Só as que alcançam o Estado',
    'posterior' => 'Só as com contrato posterior à sanção',
];
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$dataBr = static fn (?string $d): string => $d ? date('d/m/Y', (int) strtotime((string) $d)) : '—';
ob_start();
?>
<h1 class="titulo">Fornecedores sancionados</h1>
<p class="apoio">Empresas com sanção federal vigente no CEIS ou no CNEP <strong>e</strong> contrato no Portal de Compras do Estado.
Sanção de outro ente, em regra, não alcança o Estado (Lei 14.133, art. 156, §§ 4º e 5º); a coluna “alcança” aplica a mesma
regra da ficha da empresa. Contrato assinado <strong>antes</strong> da punição é história diferente de contrato assinado
<strong>depois</strong> — e é a segunda que merece verificação.</p>

<section class="painel" aria-labelledby="s-resumo">
  <h2 id="s-resumo">O que o cruzamento mostra</h2>
  <p class="apoio"><?= (int) $resumo['empresas'] ?> empresas com sanção federal vigente e contrato no Estado,
  somando <?= e($brl((float) $resumo['valor'])) ?> contratados. Destas, <?= (int) $resumo['alcancam'] ?> têm sanção que
  alcança o Estado do RJ, e em <?= (int) $resumo['posteriores'] ?> há contrato assinado depois do início da sanção.</p>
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
        <th scope="col">Contrato depois da sanção?</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($linhas as $l): ?>
<?php $ss = $l['sancoes']; usort($ss, static fn (array $x, array $y): int => $y['alcanca'] <=> $x['alcanca']); $s = $ss[0] ?? null; ?>
      <tr>
        <td><a href="/painel/empresa/<?= e($l['raiz']) ?>"><?= e($l['nome']) ?></a><br><small><?= e($l['cnpj']) ?></small></td>
        <td class="num"><?= (int) $l['n_contratos'] ?></td>
        <td class="num"><?= e($brl((float) $l['valor'])) ?></td>
        <td>
<?php if ($s): ?>
          <?= e($s['categoria'] ?: 'Sanção') ?> · <?= e($s['cadastro']) ?><br>
          <small><?= e($s['orgao']) ?> · <?= e($dataBr($s['inicio'])) ?> a <?= e($dataBr($s['fim'])) ?></small>
<?php if (count($ss) > 1): ?><br><small>e mais <?= count($ss) - 1 ?> <?= count($ss) > 2 ? 'sanções vigentes' : 'sanção vigente' ?> (ver a ficha)</small><?php endif; ?>
<?php endif; ?>
        </td>
        <td><?= $l['alcanca'] ? '<strong>Sim</strong>' : 'Não, de outro ente' ?></td>
        <td><?= !$l['alcanca'] ? 'Não se aplica: a sanção não alcança o Estado' : ($l['posterior'] ? '<strong>Sim</strong> — ' . (int) $l['depois'] . ' contrato(s)' : 'Anterior à sanção') ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Ordenado pelo valor contratado. A lista mostra as 300 primeiras; o filtro reduz antes do corte.
  A data do contrato no SIGA pode ser a de um termo aditivo — antes de afirmar “contratou depois”, confira o extrato no Diário.</p>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Fornecedores sancionados';
require __DIR__ . '/_layout.php';
