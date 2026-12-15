<?php
/**
 * Alertas de contratação do painel: (1) inexigibilidade em série (RF-INX-2) e (2) contrato fora do ramo principal (RF-INX-4).
 * Contexto para verificação, fora do score; nunca na ficha pública.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$atualizar = isset($_GET['atualizar']);
$lista = Empresas::inexigibilidadesEmSerie($atualizar);
$fora = Empresas::foraDoRamoLista($atualizar);
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>
<h1 class="titulo">Alertas de contratação</h1>
<div class="aviso" role="note"><p><strong>Indício para verificação, não prova.</strong> Nada aqui entra no score. Inexigibilidade é legal quando a
  competição é inviável, e uma empresa pode ter mais de uma atividade; confira o processo e a justificativa antes de qualquer conclusão.
  Fonte: Portal de Compras (SIGA), Receita e Diário Oficial.</p></div>
<nav aria-label="Nesta página"><ul><li><a href="#serie">Inexigibilidade em série (<?= count($lista) ?>)</a></li><li><a href="#fora-do-ramo">Contrato fora do ramo principal (<?= count($fora) ?>)</a></li></ul></nav>
<section class="painel" aria-labelledby="serie">
<h2 id="serie">Inexigibilidade em série <span class="apoio">(<?= count($lista) ?>)</span></h2>
<p class="prosa">Empresas contratadas por inexigibilidade (SIGA) por duas ou mais unidades do Estado em uma janela de até 180 dias,
  somando R$ 5 milhões ou mais. Ficam de fora os entes públicos e as atividades em que isso é rotina (concessionárias, correios,
  bancos, administração pública). Os reforços são sinais de contexto, como CNAE de eventos, objeto de curso ou evento, sede fora do
  Rio, capital baixo diante do maior contrato e ramo do contrato só em CNAE secundário.</p>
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
<section class="painel" aria-labelledby="fora-do-ramo">
<h2 id="fora-do-ramo">Contrato fora do ramo principal <span class="apoio">(<?= count($fora) ?>)</span></h2>
<p class="prosa">Sociedades empresárias com R$ 1 milhão ou mais, desde 2021, numa categoria de objeto (curso, castração, evento, vigilância, refeição,
  limpeza, obra, locação de veículos, software) cujo ramo não é o CNAE principal da empresa na Receita, mas aparece só entre os CNAEs secundários.
  Quando nenhum CNAE cobre o objeto, o caso fica de fora: é outro sinal, ainda com muito ruído. A categoria vem de padrões de texto do objeto.</p>
<?php if (!$fora): ?>
  <p>Nenhuma empresa com contrato fora do ramo principal nos dados carregados.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Contratos fora do ramo principal, por valor, do maior para o menor</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Categoria do objeto</th><th scope="col">Valor</th><th scope="col">Contratos</th><th scope="col">Modalidades</th><th scope="col">CNAE principal</th><th scope="col">CNAE secundário que cobre</th></tr></thead>
    <tbody>
<?php foreach ($fora as $f): ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($f['raiz'])) ?>"><?= e($f['nome'] !== '' ? $f['nome'] : $f['raiz']) ?></a></th>
        <td><?= e($f['categoria']) ?></td><td><?= e($brl((float) $f['valor'])) ?></td><td><?= (int) $f['contratos'] ?></td>
        <td><?php $m = []; foreach ($f['modalidades'] as $t => $n) { $m[] = ($t !== '' ? $t : 'sem modalidade') . ' (' . (int) $n . ')'; } echo e(implode('; ', $m)); ?></td>
        <td><?= e((string) ($f['principal'] ?? '—')) ?></td><td><?= e($f['secundario']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Alertas de contratação';
require __DIR__ . '/_layout.php';
