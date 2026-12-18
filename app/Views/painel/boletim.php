<?php
/**
 * Boletim diário dos contratos SIGA novos (RF-CGE-5): fato novo separado de reaparição e de simples recarga, só regras fixas, sem IA.
 * Leitura pura: não muda score nem fila. Sinal é pista para verificação, nunca acusação.
 *
 * @var array $acesso
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$dia = Boletim::diaEscolhido(is_string($_GET['dia'] ?? null) ? $_GET['dia'] : null);
$b = $dia !== null ? Boletim::ler($dia) : null;
$d = $b['dados'] ?? [];
$historico = Boletim::historico();
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$num = static fn (float $v): string => rtrim(rtrim(number_format($v, 4, ',', '.'), '0'), ',');
$ficha = static fn (array $l): string => ($l['raiz'] ?? '') !== ''
    ? '<a' . (Texto::classeCaixa((string) $l['fornecedor']) !== '' ? ' class="caixa-alta"' : '') . ' href="/painel/empresa/' . e((string) $l['raiz']) . '">' . e((string) $l['fornecedor']) . '</a>' : e((string) $l['fornecedor']);
$codigos = static fn (array $c): string => e(implode(', ', array_slice($c, 0, 12))) . (count($c) > 12 ? ' e mais ' . (count($c) - 12) : '');
ob_start();
?>
<h1 class="titulo">Boletim diário do SIGA</h1>
<p class="prosa">Contratos que apareceram <strong>pela primeira vez</strong> na carga do dia no Portal de Compras do Estado (SIGA), lidos com regras fixas, sem inteligência artificial. Os dados são os do SIGA na data da carga. <strong>Os sinais são pistas para verificação, não irregularidade</strong>; vale o PDF e o registro oficial. O boletim não muda a pontuação nem a fila.</p>
<p class="apoio">&ldquo;Novo&rdquo; quer dizer primeira aparição na carga, não data de contratação. O primeiro dia só marca a base: contratos que já existiam nunca entram como novos. Contrato que sumiu de uma carga e voltou aparece à parte, como reaparição.</p>

<?php if ($b === null): ?>
<section class="painel" aria-labelledby="bo-vazio">
  <h2 id="bo-vazio">Ainda não há boletim</h2>
  <p>O primeiro boletim sai depois da segunda carga do SIGA com o registro de contratos vistos. Isso não quer dizer que não houve contratos: quer dizer que ainda não há base para separar o que é novo.</p>
</section>
<?php else: ?>
<h2 class="subtitulo" id="bo-dia">Boletim de <?= e(data_br($dia)) ?></h2>
<p class="apoio">Gerado em <?= e(date('d/m/Y H:i', (int) strtotime($b['gerado_em']))) ?> · regras <?= e($b['regras']) ?>.</p>
<section class="numeros" aria-labelledby="bo-dia">
  <div class="painel numero numero--grande"><strong><?= (int) ($d['novos'] ?? 0) ?></strong><span>contratos novos</span></div>
  <div class="painel numero numero--grande"><strong><?= e($brl((float) ($d['valor_novo'] ?? 0))) ?></strong><span>valor dos contratos novos</span></div>
  <div class="painel numero numero--grande"><strong><?= Boletim::contarSinais($d) ?></strong><span>sinais para verificar</span></div>
  <div class="painel numero numero--grande"><strong><?= count($d['reaparicoes'] ?? []) ?></strong><span>reaparições</span></div>
</section>
<?php if ((int) ($d['novos'] ?? 0) === 0): ?>
<p><strong>Nenhum contrato novo nesta carga.</strong> <?= count($d['reaparicoes'] ?? []) ? 'Houve reaparições, listadas abaixo.' : '' ?></p>
<?php endif; ?>

<section class="painel" aria-labelledby="bo-conc">
  <h2 id="bo-conc">Concentração do dia</h2>
  <p class="apoio">Com <?= Boletim::CONCENTRACAO_MIN_CONTRATOS ?> ou mais contratos novos no dia: o fornecedor que soma <?= (int) (Boletim::CONCENTRACAO_PARTE * 100) ?>% ou mais do valor novo do dia e pelo menos <?= e($brl(Boletim::CONCENTRACAO_VALOR_MIN)) ?>. <?= e(Boletim::EXPLICA_CONCENTRACAO) ?></p>
<?php if (!($d['concentracao'] ?? [])): ?>
  <p>Nenhum sinal de concentração neste dia.</p>
<?php else: ?>
  <div class="tabela-rolagem"><table class="tabela">
    <caption class="oculto-visualmente">Fornecedores que concentram o valor dos contratos novos do dia</caption>
    <thead><tr><th scope="col">Fornecedor</th><th scope="col" class="num">Contratos</th><th scope="col" class="num">Valor</th><th scope="col" class="num">Parcela do dia</th><th scope="col" class="num">Total do dia</th></tr></thead>
    <tbody>
<?php foreach ($d['concentracao'] as $l): ?>
      <tr><td><?= $ficha($l) ?></td><td class="num"><?= (int) $l['contratos'] ?> de <?= (int) $l['contratos_dia'] ?></td><td class="num"><?= e($brl((float) $l['valor'])) ?></td><td class="num"><?= e(number_format((float) $l['parte'], 1, ',', '.')) ?>%</td><td class="num"><?= e($brl((float) $l['total_dia'])) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>

<section class="painel" aria-labelledby="bo-rep">
  <h2 id="bo-rep">Repetição no mesmo dia</h2>
  <p class="apoio">Mesmo fornecedor, mesma unidade e mesma data de contratação com <?= Boletim::REPETICAO_MIN_CONTRATOS ?> ou mais contratos novos. Conta como sinal só com 2 ou mais processos distintos. <?= e(Boletim::EXPLICA_REPETICAO) ?></p>
<?php $rep = $d['repeticao'] ?? ['sinais' => [], 'mesmo_processo' => []]; ?>
<?php if (!$rep['sinais']): ?>
  <p>Nenhum sinal de repetição neste dia.</p>
<?php else: ?>
  <div class="tabela-rolagem"><table class="tabela">
    <caption class="oculto-visualmente">Contratos novos repetidos no mesmo dia, com 2 ou mais processos</caption>
    <thead><tr><th scope="col">Fornecedor</th><th scope="col">Unidade</th><th scope="col">Data da contratação</th><th scope="col" class="num">Contratos</th><th scope="col" class="num">Processos</th><th scope="col" class="num">Valor</th><th scope="col">Códigos SIGA</th></tr></thead>
    <tbody>
<?php foreach ($rep['sinais'] as $l): ?>
      <tr><td><?= $ficha($l) ?></td><td><?= Texto::exibir((string) $l['unidade']) ?></td><td><?= e(data_br($l['data'])) ?></td><td class="num"><?= (int) $l['contratos'] ?></td><td class="num"><?= (int) $l['processos'] ?></td><td class="num"><?= e($brl((float) $l['valor'])) ?></td><td><?= $codigos($l['codigos']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
<?php if ($rep['mesmo_processo']): ?>
  <h3>Só listados: <?= e(Boletim::EXPLICA_MESMO_PROCESSO) ?></h3>
  <p class="apoio">Não contam como sinal: contratos de um mesmo processo costumam ser itens de um único certame.</p>
  <div class="tabela-rolagem"><table class="tabela">
    <caption class="oculto-visualmente">Contratos novos repetidos no mesmo dia, de um único processo (não contam como sinal)</caption>
    <thead><tr><th scope="col">Fornecedor</th><th scope="col">Unidade</th><th scope="col">Data da contratação</th><th scope="col" class="num">Contratos</th><th scope="col" class="num">Valor</th><th scope="col">Códigos SIGA</th></tr></thead>
    <tbody>
<?php foreach ($rep['mesmo_processo'] as $l): ?>
      <tr><td><?= $ficha($l) ?></td><td><?= Texto::exibir((string) $l['unidade']) ?></td><td><?= e(data_br($l['data'])) ?></td><td class="num"><?= (int) $l['contratos'] ?></td><td class="num"><?= e($brl((float) $l['valor'])) ?></td><td><?= $codigos($l['codigos']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>

<section class="painel" aria-labelledby="bo-preco">
  <h2 id="bo-preco">Preço acima da mediana do Estado</h2>
  <p class="apoio">Itens dos contratos novos que atendem ao mesmo critério do alerta de Alertas de contratação: 5 ou mais compras no ano, 3 vezes a mediana ou mais, excesso de R$ 1 milhão ou mais, sem suspeita de unidade e com quantidade maior que 1. <?= e(Boletim::EXPLICA_PRECO) ?></p>
<?php if (!($d['precos'] ?? [])): ?>
  <p>Nenhum item dos contratos novos atende ao critério.</p>
<?php else: ?>
  <div class="tabela-rolagem"><table class="tabela">
    <caption class="oculto-visualmente">Itens de contratos novos com valor unitário acima da mediana do Estado</caption>
    <thead><tr><th scope="col">Item</th><th scope="col">Fornecedor</th><th scope="col" class="num">Quantidade</th><th scope="col" class="num">Valor unitário</th><th scope="col" class="num">Mediana</th><th scope="col" class="num">Razão</th><th scope="col" class="num">Compras</th></tr></thead>
    <tbody>
<?php foreach ($d['precos'] as $l): ?>
      <tr><td><?= e($l['descricao']) ?><br><small><?= e($l['unidade']) ?> · confira a unidade de fornecimento antes de comparar</small></td><td><?= $ficha($l) ?></td><td class="num"><?= e($num((float) $l['qtde'])) ?></td><td class="num"><?= e($brl((float) $l['vl_unit'])) ?></td><td class="num"><?= e($brl((float) $l['mediana'])) ?></td><td class="num"><?= e(number_format((float) $l['razao'], 1, ',', '.')) ?>×</td><td class="num"><?= (int) $l['n_compras'] ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
<?php if ($d['sem_itens'] ?? []): ?>
  <p class="apoio"><?= count($d['sem_itens']) ?> contratação(ões) nova(s) com <strong>itens ainda não carregados</strong>: para elas não há comparação de preço, e isso não quer dizer que o preço esteja normal (<?= $codigos($d['sem_itens']) ?>).</p>
<?php endif; ?>
</section>

<section class="painel" aria-labelledby="bo-reap">
  <h2 id="bo-reap">Reaparições</h2>
  <p class="apoio">Contratos que faltaram em uma carga e voltaram. Não são fatos novos e não geram sinal; costuma ser instabilidade da fonte.</p>
<?php if (!($d['reaparicoes'] ?? [])): ?>
  <p>Nenhuma reaparição neste dia.</p>
<?php else: ?>
  <div class="tabela-rolagem"><table class="tabela">
    <caption class="oculto-visualmente">Contratos que reapareceram na carga do dia</caption>
    <thead><tr><th scope="col">Código SIGA</th><th scope="col">Fornecedor</th><th scope="col">Unidade</th><th scope="col" class="num">Valor</th></tr></thead>
    <tbody>
<?php foreach (array_slice($d['reaparicoes'], 0, 100) as $l): ?>
      <tr><td><?= (int) $l['codigo'] ?></td><td><?= $ficha($l) ?></td><td><?= Texto::exibir((string) $l['unidade']) ?></td><td class="num"><?= e($brl((float) $l['valor'])) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php if (count($d['reaparicoes']) > 100): ?><p class="apoio">Mostradas as 100 primeiras de <?= count($d['reaparicoes']) ?>.</p><?php endif; ?>
<?php endif; ?>
</section>
<?php endif; ?>

<section class="painel" aria-labelledby="bo-hist">
  <h2 id="bo-hist">Últimos boletins</h2>
<?php if (!$historico): ?>
  <p>Nenhum boletim gerado ainda.</p>
<?php else: ?>
  <ul class="lista">
<?php foreach ($historico as $h): ?>
    <li><a href="/painel/boletim?<?= e(http_build_query(['dia' => $h['dia']])) ?>"<?= $h['dia'] === $dia ? ' aria-current="page"' : '' ?>><?= e(data_br($h['dia'])) ?></a>
      <span class="apoio"><?= $h['novos'] ?> contrato(s) novo(s) · <?= $h['sinais'] ?> sinal(is)</span></li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Boletim diário do SIGA';
require __DIR__ . '/_layout.php';
