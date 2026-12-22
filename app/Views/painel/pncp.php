<?php
/**
 * Publicação dos contratos no PNCP (art. 94 da Lei 14.133): indicador do órgão, fora do score. Tabela por unidade; ?unidade=
 * abre a lista dos contratos publicados com mais de 20 dias úteis.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$desde = '2024-01-01';
$unidades = PncpPublicacao::porUnidade($desde);
$unidade = is_string($_GET['unidade'] ?? null) ? (string) $_GET['unidade'] : '';
$fmt = static fn (int $n): string => number_format($n, 0, ',', '.');
$total = array_sum(array_column($unidades, 'total'));
$mais20 = array_sum(array_column($unidades, 'mais20'));
?>
<h1 class="titulo">Publicação no PNCP (art. 94)</h1>
<p class="prosa"><strong>A pergunta:</strong> quais contratos exigem conferir a publicação no PNCP? <strong>Fase observada:</strong> a publicação do termo inicial, contada da assinatura; aditamentos e a execução ficam fora desta tela.</p>
<p class="prosa">A divulgação do contrato no Portal Nacional de Contratações Públicas é condição indispensável para a eficácia do contrato e dos aditamentos
  (Lei 14.133, art. 94): o prazo é de 10 dias úteis da assinatura na contratação direta e de 20 na licitação. Nos contratos de urgência a eficácia
  começa na assinatura, mas os prazos são os mesmos, sob pena de nulidade (§ 1º).</p>
<div class="aviso">
  <p><strong>Indicador do órgão, fora do score.</strong> A obrigação de publicar é do órgão, não da empresa: nada daqui altera a pontuação de empresas ou contratos.</p>
  <p>Universo: o CNPJ 42.498.600/0001-71 (Estado do Rio de Janeiro, administração direta e fundos). Autarquias e fundações com CNPJ próprio ficam de fora.
    O portal ainda não separa contratação direta de licitação; por isso destaca os contratos com mais de 20 dias úteis, que estão fora do prazo em qualquer caso.
    Dias úteis sem sábado, domingo e feriado nacional (feriado estadual e ponto facultativo não entram). Só termos iniciais de contrato, assinados a partir de <?= data_br($desde) ?>.
    Indício para verificação: lote de publicações e dado errado na origem também geram atraso aparente.</p>
</div>
<?php if (!$unidades): ?>
<section class="painel"><p>Ainda não há contratos do PNCP carregados.</p></section>
<?php else: ?>
<section class="painel" aria-labelledby="p-un"><h2 id="p-un">Por unidade</h2>
  <p class="apoio"><?= $fmt((int) $total) ?> contratos, <?= $fmt((int) $mais20) ?> com mais de 20 dias úteis entre a assinatura e a publicação.</p>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Contratos por unidade, tabela com rolagem horizontal"><table class="tabela">
    <caption>Contratos por unidade, ordenados pelos publicados com mais de 20 dias úteis</caption>
    <thead><tr><th scope="col">Unidade</th><th scope="col" class="num">Contratos</th><th scope="col" class="num">Até 10</th><th scope="col" class="num">11 a 20</th>
      <th scope="col" class="num">Mais de 20</th><th scope="col" class="num">Antes da assinatura</th><th scope="col" class="num">Mediana (dias úteis)</th></tr></thead>
    <tbody>
<?php foreach ($unidades as $u): ?>
      <tr><th scope="row"><a href="/painel/pncp?unidade=<?= e(rawurlencode($u['unidade'])) ?>#p-lista"><?= e($u['unidade']) ?></a></th>
        <td class="num"><?= $fmt($u['total']) ?></td><td class="num"><?= $fmt($u['ate10']) ?></td><td class="num"><?= $fmt($u['de11a20']) ?></td>
        <td class="num"><?= $fmt($u['mais20']) ?></td><td class="num"><?= $fmt($u['inconsistentes']) ?></td>
        <td class="num"><?= $u['mediana'] === null ? '—' : e(number_format($u['mediana'], 1, ',', '.')) ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<?php if ($unidade !== ''): $lista = PncpPublicacao::atrasadosDaUnidade($unidade, 200, $desde); ?>
<section class="painel" aria-labelledby="p-lista"><h2 id="p-lista"><?= e($unidade) ?>: mais de 20 dias úteis (<?= count($lista) ?>)</h2>
<?php if ($lista): ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Contratos publicados com atraso, tabela com rolagem horizontal"><table class="tabela">
    <caption>Do mais atrasado ao menos (até 200)</caption>
    <thead><tr><th scope="col">Contrato no PNCP</th><th scope="col">Processo</th><th scope="col">Fornecedor</th><th scope="col">Objeto</th>
      <th scope="col">Assinatura</th><th scope="col">Publicação</th><th scope="col" class="num">Dias úteis</th></tr></thead>
    <tbody>
<?php foreach ($lista as $c): ?>
      <tr><th scope="row"><?= $c['link'] ? '<a href="' . e($c['link']) . '" rel="noopener noreferrer" target="_blank">' . e($c['numero_controle']) . '</a>' : e($c['numero_controle']) ?></th>
        <td><?= e((string) ($c['processo'] ?? '—')) ?></td><td<?= Texto::classeCaixa((string) ($c['fornecedor'] ?? '')) !== '' ? ' class="caixa-alta"' : '' ?>><?= e((string) ($c['fornecedor'] ?? '—')) ?></td><td><?= Texto::exibir((string) $c['objeto']) ?></td>
        <td><?= data_br($c['assinatura']) ?></td><td><?= data_br($c['publicacao']) ?></td><td class="num"><?= (int) $c['dias'] ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
<?php else: ?>
  <p>Nenhum contrato desta unidade com mais de 20 dias úteis.</p>
<?php endif; ?>
</section>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Publicação no PNCP';
require __DIR__ . '/_layout.php';
