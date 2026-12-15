<?php
/**
 * Inexigibilidade em série (RF-INX-2): empresas contratadas por inexigibilidade por 2 ou mais unidades do Estado em até 180 dias,
 * a R$ 5 milhões ou mais na janela. Contexto para verificação, fora do score; nunca na ficha pública.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$lista = Empresas::inexigibilidadesEmSerie(isset($_GET['atualizar']));
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>
<h1 class="titulo">Inexigibilidade em série <span class="apoio">(<?= count($lista) ?>)</span></h1>
<p class="prosa">Empresas contratadas por inexigibilidade (SIGA) por duas ou mais unidades do Estado em uma janela de até 180 dias,
  somando R$ 5 milhões ou mais. Ficam de fora os entes públicos e as atividades em que isso é rotina (concessionárias, correios,
  bancos, administração pública). Os reforços são sinais de contexto, como CNAE de eventos, objeto de curso ou evento, sede fora do
  Rio e capital baixo diante do maior contrato.</p>
<div class="aviso" role="note"><p><strong>Indício para verificação, não prova.</strong> Não entra no score. Inexigibilidade é legal quando a
  competição é inviável; confira o processo e a justificativa antes de qualquer conclusão. Fonte: Portal de Compras (SIGA) e Diário Oficial.</p></div>
<section class="painel" aria-label="Empresas com inexigibilidade em série">
<?php if (!$lista): ?>
  <p>Nenhuma empresa com inexigibilidade em série nos dados carregados.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Empresas com inexigibilidade em série, por valor na janela, do maior para o menor</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Unidades</th><th scope="col">Contratos</th><th scope="col">Valor na janela</th><th scope="col">Período</th><th scope="col">Reforços</th><th scope="col">Apurações no Diário</th></tr></thead>
    <tbody>
<?php foreach ($lista as $i): $s = $i['serie']; ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($i['raiz'])) ?>"><?= e($i['nome'] !== '' ? $i['nome'] : $i['raiz']) ?></a></th>
        <td><?= (int) $s['unidades'] ?></td><td><?= (int) $s['contratos'] ?></td><td><?= e($brl((float) $s['valor'])) ?></td>
        <td><?= e(data_br($s['de'])) ?> a <?= e(data_br($s['ate'])) ?></td>
        <td><?= $i['reforcos'] ? e(implode('; ', $i['reforcos'])) : '<span class="apoio">nenhum</span>' ?></td>
        <td><?= (int) $i['apuracoes'] ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Inexigibilidade em série';
require __DIR__ . '/_layout.php';
