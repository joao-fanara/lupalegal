<?php
/**
 * PLOA (Projeto de Lei Orçamentária Anual) por pasta: quanto cada órgão deve receber, com gráficos e tabela. Valores do projeto
 * de lei enviado à Alerj; sem banco (app/dados/ploa-AAAA.json).
 *
 * @var array<string,mixed>|null $projeto  o ano escolhido (null se não há arquivo)
 * @var list<int> $anos                  os anos disponíveis, do mais antigo ao mais novo
 */
declare(strict_types=1);
ob_start();

$n = static fn (int|float $v): string => Ploa::moeda($v);
$icone = static fn (string $nome): string =>
    '<svg class="icone" aria-hidden="true" focusable="false"><use href="#i-' . $nome . '"/></svg>';

if (!$projeto):
?>
<section class="abertura"><h1>PLOA: quanto cada pasta deve receber</h1>
  <p>Os dados do projeto de lei orçamentária ainda não foram carregados.</p></section>
<?php else:
    $ano = (int) $projeto['ano'];
    $grupos = Ploa::porPoder($projeto);
    $exec = $grupos['Poder Executivo'] ?? [];
    $outros = array_diff_key($grupos, ['Poder Executivo' => 1]);
    $tesouroTotal = array_sum(array_column($projeto['orgaos'], 'tesouro'));
    $outrasTotal = array_sum(array_column($projeto['orgaos'], 'outras'));
    $linha = static fn (array $o): array => ['nome' => $o['nome'], 'tesouro' => (int) $o['tesouro'], 'outras' => (int) $o['outras']];
    $anterior = Ploa::anterior($ano);
    $etapas = Ploa::etapas($ano);
    $ultima = $etapas ? $etapas['etapas'][array_key_last($etapas['etapas'])] : null;
    $comparados = [];
    if ($anterior) {
        foreach ($projeto['orgaos'] as $o) {
            $antes = Ploa::orgao($anterior, (string) $o['codigo']);
            if ($antes) { $comparados[] = ['nome' => $o['nome'], 'antes' => (int) $antes['total'], 'agora' => (int) $o['total']]; }
        }
        usort($comparados, static fn (array $a, array $b): int => $b['agora'] <=> $a['agora']);
    }
?>
<section class="abertura" aria-labelledby="titulo-ploa">
  <span class="sobrelinha">Orçamento do Estado do Rio de Janeiro</span>
  <h1 id="titulo-ploa">PLOA <?= $ano ?>: quanto cada pasta deve receber</h1>
  <p>O projeto de lei orçamentária anual (PLOA) diz quanto o Estado prevê gastar no ano, por órgão. Aqui está o que cada pasta recebe no projeto.</p>
</section>

<div class="aviso" role="note">
  <strong>Isto é um projeto de lei, e o valor é previsto.</strong>
<?php if ($ultima): ?>
  <p><strong><?= e($ultima['situacao']) ?>.</strong> Ainda não é a lei orçamentária (LOA) sancionada.</p>
<?php if ($ultima['orgaos'] === null): ?>
  <p>Os valores por órgão e por unidade orçamentária desta página ainda são os da proposta enviada pelo Executivo. O detalhamento aprovado aguarda a publicação dos anexos oficiais.</p>
<?php endif; ?>
  <p>Os números são previsão, não o que já foi gasto.</p>
<?php else: ?>
  <p>O PLOA <?= $ano ?> foi enviado à Assembleia Legislativa (Alerj) e pode mudar na votação. Os números são o que o Estado prevê destinar a cada órgão, não o que já foi gasto.</p>
<?php endif; ?>
  <p class="ploa-fonte">Fonte: <?= e($projeto['fonte'] ?? '') ?></p>
</div>

<?php if (count($anos) > 1): ?>
<form class="ploa-ano" action="/ploa" method="get">
  <label for="ploa-ano">Ano do projeto</label>
  <select id="ploa-ano" name="ano" data-aplica>
<?php foreach (array_reverse($anos) as $a): ?>
    <option value="<?= $a ?>"<?= $a === $ano ? ' selected' : '' ?>>PLOA <?= $a ?></option>
<?php endforeach; ?>
  </select>
  <button type="submit" class="botao-leve">Ver</button>
</form>
<?php endif; ?>

<?php if ($etapas) { require __DIR__ . '/_ploa_etapas.php'; } ?>

<section class="quadro" aria-labelledby="t-ploa-numeros">
  <h2 id="t-ploa-numeros" class="oculto-visualmente">Os números do PLOA <?= $ano ?></h2>
  <ul class="indicadores">
    <li><span class="indicador__rotulo"><?= $etapas ? 'Total da proposta' : 'Total do projeto' ?></span>
      <span class="indicador__valor"><?= e(Ploa::curta($projeto['total'])) ?></span>
      <span class="indicador__nota"><?= e($n($projeto['total'])) ?></span></li>
    <li><span class="indicador__rotulo">Recursos do Tesouro</span>
      <span class="indicador__valor"><?= e(Ploa::curta($tesouroTotal)) ?></span>
      <span class="indicador__nota"><?= e(Ploa::pct($tesouroTotal, $projeto['total'])) ?> do total</span></li>
    <li><span class="indicador__rotulo">Outras fontes</span>
      <span class="indicador__valor"><?= e(Ploa::curta($outrasTotal)) ?></span>
      <span class="indicador__nota"><?= e(Ploa::pct($outrasTotal, $projeto['total'])) ?> do total</span></li>
  </ul>
</section>

<section class="quadro" aria-labelledby="t-ploa-exec">
  <h2 id="t-ploa-exec">Poder Executivo: valor por órgão</h2>
  <p class="apoio">Do maior para o menor. A barra mostra quanto vem do Tesouro e quanto de outras fontes; a porcentagem é a parte do total do projeto.</p>
<?php
$linhas = array_map($linha, $exec);
$todo = $projeto['total'];
$rotulo = 'Valor por órgão do Poder Executivo, PLOA ' . $ano;
require __DIR__ . '/_ploa_barras.php';
?>
</section>

<?php if ($outros): ?>
<section class="quadro" aria-labelledby="t-ploa-outros">
  <h2 id="t-ploa-outros">Demais poderes e Reserva de Contingência</h2>
<?php foreach ($outros as $poder => $orgaos):
    $linhas = array_map($linha, $orgaos);
    $rotulo = $poder . ', PLOA ' . $ano;
?>
  <h3 class="ploa-poder"><?= e($poder) ?></h3>
<?php require __DIR__ . '/_ploa_barras.php'; ?>
<?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($comparados): ?>
<section class="quadro" aria-labelledby="t-ploa-comp">
  <h2 id="t-ploa-comp">PLOA <?= (int) $anterior['ano'] ?> e PLOA <?= $ano ?>, por órgão</h2>
  <p class="apoio">Cada órgão com o valor do projeto do ano anterior e o do atual, e a variação. São projetos de lei, não o gasto realizado.</p>
<?php
$itens = $comparados;
$anoAntes = (int) $anterior['ano'];
$anoAgora = $ano;
require __DIR__ . '/_ploa_comparativo.php';
?>
</section>
<?php endif; ?>

<?php if (count($anos) > 1):
    $totais = [];
    foreach (Ploa::anos() as $a => $d) {
        $totais[] = ['rotulo' => (string) $a, 'tesouro' => (int) array_sum(array_column($d['orgaos'], 'tesouro')), 'outras' => (int) array_sum(array_column($d['orgaos'], 'outras'))];
    }
    $descTotais = 'Total do PLOA por ano: ' . implode('; ', array_map(static fn (array $t): string => $t['rotulo'] . ', ' . Ploa::curta($t['tesouro'] + $t['outras']), $totais)) . '.';
?>
<section class="quadro" aria-labelledby="t-ploa-serie">
  <h2 id="t-ploa-serie">Série histórica: PLOA <?= min($anos) ?> a <?= max($anos) ?></h2>
  <p class="ressalva">Valores nominais, sem correção pela inflação, e de projetos de lei: não são a lei aprovada nem o gasto realizado. Os órgãos podem mudar de escopo entre os anos (fusões, criações, trocas de nome), então compare com cuidado.</p>
  <h3 class="ploa-poder">Total geral por ano</h3>
  <?= Ploa::colunas($totais, $descTotais) ?>
  <p class="ploa-legenda"><span class="ploa-chave ploa-chave--t" aria-hidden="true"></span> Tesouro
    <span class="ploa-chave ploa-chave--o" aria-hidden="true"></span> Outras fontes</p>
  <h3 class="ploa-poder">Por órgão, <?= min($anos) ?> a <?= max($anos) ?></h3>
  <p class="apoio">Ordenado pelo valor de <?= $ano ?>. A mini-barra de cada ano usa a escala da própria linha. O traço (—) é o ano em que o órgão não existia no projeto; a variação vai do primeiro ao último ano em que ele existe.</p>
<?php
$linhas = Ploa::serieOrgaos($ano);
$anosSerie = $anos;
$anoEscolhido = $ano;
$legenda = 'Valor previsto por órgão em cada PLOA';
$coluna = 'Órgão';
require __DIR__ . '/_ploa_serie_tabela.php';
?>
</section>
<?php endif; ?>

<section class="quadro" aria-labelledby="t-ploa-tabela">
  <h2 id="t-ploa-tabela">Todos os órgãos, por poder</h2>
  <p class="apoio">Abra um órgão para ver as unidades orçamentárias (UOs) que o compõem.</p>
<?php foreach ($grupos as $poder => $orgaos): ?>
  <div class="tabela-rolante">
    <table class="tabela-atos ploa-tabela">
      <caption><?= e($poder) ?></caption>
      <thead><tr><th scope="col">Órgão</th><th scope="col" class="num">Total</th><th scope="col" class="num">Tesouro</th>
        <th scope="col" class="num">Outras fontes</th><th scope="col" class="num">% do total</th></tr></thead>
      <tbody>
<?php foreach ($orgaos as $o): $uos = $o['uos'] ?? []; $extra = (int) ($o['uos_incluem_reserva'] ?? 0); ?>
        <tr>
          <th scope="row">
<?php if ($uos): $maxUo = max(1, ...array_column($uos, 'total')); ?>
            <details class="ploa-uos">
              <summary><?= e($o['nome']) ?></summary>
              <ul class="ploa-uos__lista">
<?php foreach ($uos as $u): ?>
                <li><span class="ploa-nome"><?= e($u['nome']) ?></span>
                  <?= Ploa::barra((float) $u['total'], 0.0, (float) $maxUo) ?>
                  <span class="ploa-valor"><?= e($n($u['total'])) ?></span></li>
<?php endforeach; ?>
              </ul>
<?php if ($extra > 0): ?>
              <p class="ressalva">A soma das unidades passa do total do órgão em <?= e($n($extra)) ?>: o volume das unidades do projeto inclui parte da Reserva de Contingência, que o total do órgão não conta.</p>
<?php endif; ?>
            </details>
<?php else: ?>
            <?= e($o['nome']) ?>
<?php if (!empty($o['fora_das_uos'])): ?>
            <span class="ressalva ploa-nota">Em <?= $ano ?>, <?= e($n($o['fora_das_uos'])) ?> da reserva ficam a cargo do Fundo Soberano e fora das sínteses das unidades.</span>
<?php endif; ?>
<?php endif; ?>
          </th>
          <td class="num"><?= e($n($o['total'])) ?></td>
          <td class="num"><?= e($n($o['tesouro'])) ?></td>
          <td class="num"><?= e($n($o['outras'])) ?></td>
          <td class="num"><?= e(Ploa::pct($o['total'], $projeto['total'])) ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endforeach; ?>
</section>
<?php endif; ?>

<?php
$conteudo = ob_get_clean();
$titulo = $projeto ? 'PLOA ' . $projeto['ano'] . ': quanto cada pasta deve receber' : 'PLOA';
$larga = true;
$descricao = !empty($etapas) ? 'Orçamento do Estado do Rio de Janeiro para ' . $projeto['ano'] . ': a proposta do Executivo e o total aprovado pela Alerj, lado a lado, e quanto cada pasta deve receber na proposta. Valor previsto, não gasto.'
    : 'O projeto de lei orçamentária anual do Estado do Rio de Janeiro: quanto cada pasta deve receber, com gráficos e tabela. Valor previsto, não gasto.';
require __DIR__ . '/layout.php';
