<?php
/**
 * PLOA da SECTI (/transparencia/secti/ploa): o órgão 40000 e suas unidades, a função 19 (Ciência e Tecnologia) e o mínimo
 * constitucional da FAPERJ. Valores do projeto de lei; a função 19 e o mínimo vêm de ploa-AAAA-secti.json, conferidos à mão.
 *
 * @var array<string,mixed>|null $projeto  o ano escolhido (null se não há arquivo)
 * @var list<int> $anos
 */
declare(strict_types=1);
ob_start();

$n = static fn (int|float $v): string => Ploa::moeda($v);
$orgao = $projeto ? Ploa::orgao($projeto, '40000') : null;

if (!$projeto || !$orgao):
?>
<section class="abertura"><h1>PLOA da SECTI</h1>
  <p>Os dados do projeto de lei orçamentária ainda não foram carregados.</p></section>
<?php else:
    $ano = (int) $projeto['ano'];
    $S = Acervo::SECAO_SECTI;
    $f19 = Ploa::secti($ano);
    $etapas = Ploa::etapas($ano);
    $ultima = $etapas ? $etapas['etapas'][array_key_last($etapas['etapas'])] : null;
    $anterior = Ploa::anterior($ano);
    $orgaoAntes = $anterior ? Ploa::orgao($anterior, '40000') : null;
    $uos = $orgao['uos'];
    usort($uos, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);
    $extra = (int) ($orgao['uos_incluem_reserva'] ?? 0);
?>
<section class="abertura" aria-labelledby="titulo-ploa-secti">
  <span class="sobrelinha">Orçamento · SECTI e vinculadas</span>
  <h1 id="titulo-ploa-secti">PLOA <?= $ano ?>: o que está previsto para a SECTI</h1>
  <p>O que o projeto de lei orçamentária prevê para a Secretaria de Ciência, Tecnologia e Inovação e as unidades ligadas a ela.</p>
</section>

<div class="aviso" role="note">
  <strong>Isto é um projeto de lei, e o valor é previsto.</strong>
<?php if ($ultima): ?>
  <p><strong><?= e($ultima['situacao']) ?>.</strong> Ainda não é a lei orçamentária (LOA) sancionada. <a href="/ploa?ano=<?= $ano ?>#t-ploa-etapas">Compare a proposta com o total aprovado para o Estado</a>.</p>
<?php if ($ultima['orgaos'] === null): ?>
  <p>Os valores por órgão e por unidade orçamentária desta página ainda são os da proposta enviada pelo Executivo. O detalhamento aprovado aguarda a publicação dos anexos oficiais.</p>
<?php endif; ?>
  <p>Os números são previsão, não o que já foi gasto.</p>
<?php else: ?>
  <p>O PLOA <?= $ano ?> foi enviado à Assembleia Legislativa (Alerj) e pode mudar na votação. Os números são o que o Estado prevê destinar, não o que já foi gasto.</p>
<?php endif; ?>
  <p class="ploa-fonte">Fonte: <?= e($projeto['fonte'] ?? '') ?></p>
</div>

<?php if (count($anos) > 1): ?>
<form class="ploa-ano" action="<?= e($S) ?>/ploa" method="get">
  <label for="ploa-ano">Ano do projeto</label>
  <select id="ploa-ano" name="ano" data-aplica>
<?php foreach (array_reverse($anos) as $a): ?>
    <option value="<?= $a ?>"<?= $a === $ano ? ' selected' : '' ?>>PLOA <?= $a ?></option>
<?php endforeach; ?>
  </select>
  <button type="submit" class="botao-leve">Ver</button>
</form>
<?php endif; ?>

<section class="quadro" aria-labelledby="t-ploa-orgao">
  <h2 id="t-ploa-orgao">Órgão SECTI (40000), com as unidades</h2>
  <div class="ploa-numeros">
  <ul class="indicadores">
    <li><span class="indicador__rotulo">Total do órgão</span>
      <span class="indicador__valor"><?= e(Ploa::curta($orgao['total'])) ?></span>
      <span class="indicador__nota"><?= e($n($orgao['total'])) ?></span></li>
    <li><span class="indicador__rotulo">Recursos do Tesouro</span>
      <span class="indicador__valor"><?= e(Ploa::curta($orgao['tesouro'])) ?></span>
      <span class="indicador__nota"><?= e(Ploa::pct($orgao['tesouro'], $orgao['total'])) ?> do órgão</span></li>
    <li><span class="indicador__rotulo">Outras fontes</span>
      <span class="indicador__valor"><?= e(Ploa::curta($orgao['outras'])) ?></span>
      <span class="indicador__nota"><?= e(Ploa::pct($orgao['outras'], $orgao['total'])) ?> do órgão</span></li>
  </ul>
  </div>
  <h3 class="ploa-poder">Unidades orçamentárias (<?= count($uos) ?>)</h3>
  <p class="apoio">A porcentagem é a parte do total do órgão.</p>
<?php
$linhas = array_map(static fn (array $u): array => ['nome' => $u['nome'], 'tesouro' => (int) $u['total'], 'outras' => 0], $uos);
$todo = $orgao['total'];
$rotulo = 'Valor por unidade da SECTI, PLOA ' . $ano;
$dividido = false;
require __DIR__ . '/_ploa_barras.php';
?>
<?php if ($extra > 0): ?>
  <p class="ressalva">A soma das unidades passa do total do órgão em <?= e($n($extra)) ?>: o volume das unidades do projeto inclui parte da Reserva de Contingência, que o total do órgão não conta.</p>
<?php endif; ?>
</section>

<?php if ($f19): $f = $f19['funcao']; $ti = 0; $nucleo = 0;
    foreach ($f19['unidades'] as $u) {
        if (in_array($u['codigo'], ['58350', '58010'], true)) { $ti += $u['total']; }
        if (in_array($u['codigo'], ['40410', '40610', '40010'], true)) { $nucleo += $u['total']; }
    } ?>
<section class="quadro" aria-labelledby="t-ploa-f19">
  <h2 id="t-ploa-f19">Função <?= (int) $f['codigo'] ?> – <?= e($f['nome']) ?></h2>
  <p>A função orçamentária reúne o gasto com ciência e tecnologia em todo o Estado, seja qual for a pasta que o executa.
    São <strong><?= e($n($f['total'])) ?></strong>, sendo <?= e($n($f['tesouro'])) ?> do Tesouro e <?= e($n($f['outras'])) ?> de outras fontes
    (<?= e($f['pagina']) ?>).</p>
<?php
$linhas = array_map(static fn (array $u): array => ['nome' => $u['nome'] . ' (' . $u['codigo'] . ')', 'tesouro' => (int) $u['total'], 'outras' => 0], $f19['unidades']);
usort($linhas, static fn (array $a, array $b): int => $b['tesouro'] <=> $a['tesouro']);
$todo = $f['total'];
$rotulo = 'Valor da função Ciência e Tecnologia por unidade, PLOA ' . $ano;
$dividido = false;
require __DIR__ . '/_ploa_barras.php';
?>
  <p>Cerca de <?= e(Ploa::curta($ti)) ?> da função estão na Secretaria de Transformação Digital e no Proderj, que é a TI do governo.
    O núcleo de fomento, FAPERJ, FATEC e SECTI, soma <?= e($n($nucleo)) ?>.</p>
<?php if (empty($f19['confere'])): ?>
  <p class="ressalva">Atenção: a soma das unidades não bate com o total da função. Confira o arquivo de dados.</p>
<?php endif; ?>
</section>

<?php if (!empty($f19['faperj'])): $fa = $f19['faperj']; ?>
<section class="quadro" aria-labelledby="t-ploa-faperj">
  <h2 id="t-ploa-faperj">FAPERJ: mínimo constitucional de <?= (int) $fa['percentual'] ?>%</h2>
  <p>A Constituição estadual (<?= e($fa['artigo']) ?>) manda destinar à FAPERJ, no mínimo, <?= (int) $fa['percentual'] ?>% da receita tributária líquida.
    Com receita de <strong><?= e($n($fa['receita_tributaria_liquida'])) ?></strong>, o mínimo é <strong><?= e($n($fa['minimo'])) ?></strong>.
    O projeto destina exatamente esse valor, e com <?= e($n($fa['convenio_uniao'])) ?> de convênio com a União chega a
    <strong><?= e($n($fa['total_projeto'])) ?></strong> (<?= e($fa['pagina']) ?>).</p>
</section>
<?php endif; ?>
<?php endif; ?>

<?php if ($orgaoAntes): ?>
<?php
$antesPorCodigo = array_column($orgaoAntes['uos'], null, 'codigo');
$itens = [['nome' => 'SECTI (órgão todo)', 'antes' => (int) $orgaoAntes['total'], 'agora' => (int) $orgao['total']]];
foreach ($uos as $u) {
    if (isset($antesPorCodigo[$u['codigo']])) { $itens[] = ['nome' => $u['nome'], 'antes' => (int) $antesPorCodigo[$u['codigo']]['total'], 'agora' => (int) $u['total']]; }
}
$anoAntes = (int) $anterior['ano'];
$anoAgora = $ano;
?>
<section class="quadro" aria-labelledby="t-ploa-comp">
  <h2 id="t-ploa-comp">PLOA <?= $anoAntes ?> e PLOA <?= $anoAgora ?></h2>
  <p class="apoio">O órgão e cada unidade, com o valor do projeto do ano anterior e o do atual, e a variação. São projetos de lei, não o gasto realizado.</p>
<?php require __DIR__ . '/_ploa_comparativo.php'; ?>
</section>
<?php endif; ?>

<?php $serieOrgao = Ploa::serie('40000'); if (count($serieOrgao) > 1):
    $anosSerie = array_keys($serieOrgao);
    $colunas = [];
    foreach ($serieOrgao as $a => $o) { $colunas[] = ['rotulo' => (string) $a, 'tesouro' => (int) $o['tesouro'], 'outras' => (int) $o['outras']]; }
    $descColunas = 'Total do órgão SECTI por ano: ' . implode('; ', array_map(static fn (array $c): string => $c['rotulo'] . ', ' . Ploa::curta($c['tesouro'] + $c['outras']), $colunas)) . '.';
    $linhasUo = Ploa::serieUos('40000', $ano);
    $notas = [];
    foreach ($linhasUo as $l) {
        $presentes = array_keys(array_filter($l['valores'], static fn ($v) => $v !== null));
        if (count($presentes) < count($anosSerie)) {
            $notas[] = $l['nome'] . ' (' . $l['codigo'] . ') aparece só ' . (count($presentes) === 1 ? 'no projeto de ' : 'nos projetos de ')
                . implode(' e ', count($presentes) > 2 ? [implode(', ', array_slice($presentes, 0, -1)), end($presentes)] : $presentes) . '; nos outros anos não está entre as unidades da SECTI.';
        }
        $prev = null;
        foreach ($l['valores'] as $a => $v) {
            if ($v !== null && $prev !== null && $prev[1] > 0 && $v >= 10 * $prev[1]) {
                $notas[] = $l['nome'] . ' (' . $l['codigo'] . ') vai de ' . Ploa::curta($prev[1]) . ' em ' . $prev[0] . ' para ' . Ploa::curta($v) . ' em ' . $a . '.';
            }
            if ($v !== null) { $prev = [$a, $v]; }
        }
    }
?>
<section class="quadro" aria-labelledby="t-ploa-serie">
  <h2 id="t-ploa-serie">Série histórica: PLOA <?= min($anosSerie) ?> a <?= max($anosSerie) ?></h2>
  <p class="ressalva">Valores nominais, sem correção pela inflação, e de projetos de lei: não são a lei aprovada nem o gasto realizado. As unidades podem mudar de escopo entre os anos.</p>
  <h3 class="ploa-poder">Total do órgão SECTI por ano</h3>
  <?= Ploa::colunas($colunas, $descColunas) ?>
  <p class="ploa-legenda"><span class="ploa-chave ploa-chave--t" aria-hidden="true"></span> Tesouro
    <span class="ploa-chave ploa-chave--o" aria-hidden="true"></span> Outras fontes</p>
  <h3 class="ploa-poder">Unidades, <?= min($anosSerie) ?> a <?= max($anosSerie) ?></h3>
  <p class="apoio">Ordenado pelo valor de <?= $ano ?>. A mini-barra de cada ano usa a escala da própria linha. O traço (—) é o ano em que a unidade não aparece no projeto.</p>
<?php
$linhas = $linhasUo;
$anoEscolhido = $ano;
$legenda = 'Valor previsto por unidade da SECTI em cada PLOA';
$coluna = 'Unidade';
require __DIR__ . '/_ploa_serie_tabela.php';
?>
<?php if ($notas): ?>
  <ul class="ploa-notas">
<?php foreach ($notas as $nota): ?>
    <li><?= e($nota) ?></li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>
<?php endif; ?>

<p class="apoio"><a href="/ploa">Ver o PLOA de todas as pastas</a></p>
<?php endif; ?>

<?php
$conteudo = ob_get_clean();
$titulo = 'PLOA da SECTI';
$larga = true;
$descricao = 'O que o projeto de lei orçamentária prevê para a SECTI-RJ e as unidades ligadas a ela, a função Ciência e Tecnologia e o mínimo da FAPERJ. Valor previsto, não gasto.';
require __DIR__ . '/layout.php';
