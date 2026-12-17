<?php
/**
 * Relatórios do método de leitura de casos (RF-MET-6): lista dos JSON por período e o relatório legível (?r=semanal-AAAA-Www ou mensal-AAAA-MM).
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$nome = (string) ($_GET['r'] ?? '');
$rel = $nome !== '' ? Leitura::lerRelatorio($nome) : null;
if ($nome !== '' && $rel === null) { http_response_code(404); }
$lista = Leitura::listarRelatorios();
$linhaCaso = static fn (array $x): string => '<th scope="row"><a href="/painel/empresa/' . e(rawurlencode((string) $x['raiz'])) . '">' . e((string) (($x['nome'] ?? '') !== '' ? $x['nome'] : $x['raiz'])) . '</a></th>';
$tabela = static function (string $legenda, array $cols, array $linhas, callable $celulas) use ($linhaCaso): void {
    if (!$linhas) { echo '<p>Nenhum registro.</p>'; return; }
    echo '<div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>' . e($legenda) . '</caption><thead><tr><th scope="col">Empresa</th>';
    foreach ($cols as $c) { echo '<th scope="col">' . e($c) . '</th>'; }
    echo '</tr></thead><tbody>';
    foreach ($linhas as $x) { echo '<tr>' . $linhaCaso($x); foreach ($celulas($x) as $c) { echo '<td>' . e((string) $c) . '</td>'; } echo '</tr>'; }
    echo '</tbody></table></div>';
};
$d = static fn (?string $iso): string => $iso ? data_br($iso) : '—';
?>
<h1 class="titulo">Relatórios do método de leitura de casos</h1>
<div class="aviso" role="note"><p><strong><?= e(Leitura::AVISO) ?></strong> Um relatório por período, gerado no cron, com o JSON para conferência.
  O relatório que falha não apaga o anterior; a falha aparece no seguinte.</p></div>
<?php if ($nome !== '' && $rel === null): ?>
  <p>Relatório não encontrado. Veja a lista abaixo.</p>
<?php endif; ?>
<?php if ($rel): ?>
<section class="painel" aria-labelledby="rel-t">
<h2 id="rel-t">Relatório <?= e($rel['tipo']) ?> de <?= e($rel['periodo']) ?> <span class="apoio">(<?= e($d($rel['de'])) ?> a <?= e($d($rel['ate'])) ?>; gerado em <?= e($d($rel['gerado_em'])) ?>; regras <?= e((string) $rel['versao']) ?>)</span></h2>
<p><a href="/painel/relatorios?r=<?= e(rawurlencode($nome)) ?>&amp;json=1">JSON deste relatório</a></p>
<?php foreach ($rel['falhas_da_execucao_anterior'] ?? [] as $f): ?>
  <div class="aviso" role="note"><p><strong>Falha na execução anterior:</strong> <?= e((string) $f['comando']) ?> em <?= e((string) $f['quando']) ?>: <?= e((string) $f['erro']) ?></p></div>
<?php endforeach; ?>
<?php if ($rel['tipo'] === 'semanal'): ?>
  <p><?= (int) $rel['total_de_padroes'] ?> padrões vigentes no histórico atual (os encerrados ficam fora desta contagem e dos padrões novos). As datas são as da primeira observação de cada achado no histórico (o fator sem data na fonte só tem essa).</p>
  <h3>Padrões novos na semana (<?= count($rel['padroes_novos']) ?>)</h3>
  <?php $tabela('Padrões novos na semana', ['Famílias com pista', 'Padrão desde'], $rel['padroes_novos'], static fn ($x) => [implode(', ', $x['familias']), $d($x['padrao_desde'])]); ?>
  <h3>Padrões que se encerraram na semana (<?= count($rel['padroes_encerrados'] ?? []) ?>)</h3>
  <?php $tabela('Padrões que se encerraram na semana', ['Padrão de', 'até'], $rel['padroes_encerrados'] ?? [], static fn ($x) => [$d($x['padrao_desde']), $d($x['padrao_ate'])]); ?>
  <h3>Padrões que ganharam família (<?= count($rel['padroes_que_ganharam_familia']) ?>)</h3>
  <?php $tabela('Padrões que ganharam uma família de pista na semana', ['Família nova', 'Famílias com pista'], $rel['padroes_que_ganharam_familia'], static fn ($x) => [$x['familia_nova'], implode(', ', $x['familias'])]); ?>
  <h3>Achados novos dos padrões antigos (<?= count($rel['achados_novos_de_padroes_antigos']) ?>)</h3>
  <?php $tabela('Achados que apareceram na semana em padrões já existentes', ['Achado', 'Família', 'Grau', 'Primeira vez'], $rel['achados_novos_de_padroes_antigos'], static fn ($x) => [$x['achado'], $x['familia'], $x['grau'], $d($x['primeira'])]); ?>
  <?php $og = $rel['orgaos'] ?? null; if ($og): $linhaOrgao = static function (string $legenda, array $cols, array $linhas, callable $celulas): void {
      if (!$linhas) { echo '<p>Nenhum registro.</p>'; return; }
      echo '<div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>' . e($legenda) . '</caption><thead><tr><th scope="col">Unidade</th>';
      foreach ($cols as $c) { echo '<th scope="col">' . e($c) . '</th>'; }
      echo '</tr></thead><tbody>';
      foreach ($linhas as $x) { echo '<tr><th scope="row"><a href="/painel/orgao/' . e(rawurlencode(strtolower((string) $x['sigla']))) . '">' . e((string) $x['sigla'] . (($x['nome'] ?? '') !== '' ? ' - ' . $x['nome'] : '')) . '</a></th>'; foreach ($celulas($x) as $c) { echo '<td>' . e((string) $c) . '</td>'; } echo '</tr>'; }
      echo '</tbody></table></div>';
  }; ?>
  <h3>Órgãos</h3>
  <p><?= (int) $og['total_de_padroes'] ?> órgãos em padrão no histórico atual.<?php if (!empty($og['medida'])): $m = $og['medida']; ?> Última medida (<?= e($d($m['fim'] ?? null)) ?>): universo de <?= (int) $m['universo'] ?> unidades; cortes das 10% mais altas: concentração <?= e(number_format(100 * (float) $m['cortes']['concentracao'], 1, ',', '.')) ?>%, contratação direta <?= e(number_format(100 * (float) $m['cortes']['direta'], 1, ',', '.')) ?>%, série de inexigibilidade <?= (int) $m['cortes']['serie'] ?>, fornecedores em padrão <?= e(number_format(100 * (float) $m['cortes']['fornecedores'], 1, ',', '.')) ?>%; <?= (int) $m['em_padrao'] ?> em padrão.<?php endif; ?></p>
  <h4>Órgãos que viraram padrão na semana (<?= count($og['padroes_novos']) ?>)</h4>
  <?php $linhaOrgao('Órgãos que viraram padrão na semana', ['Famílias com pista', 'Padrão desde'], $og['padroes_novos'], static fn ($x) => [implode(', ', $x['familias']), $d($x['padrao_desde'])]); ?>
  <h4>Órgãos em padrão que ganharam família (<?= count($og['ganharam_familia']) ?>)</h4>
  <?php $linhaOrgao('Órgãos em padrão que ganharam uma família de pista na semana', ['Família nova', 'Famílias com pista'], $og['ganharam_familia'], static fn ($x) => [$x['familia_nova'], implode(', ', $x['familias'])]); ?>
  <?php endif; ?>
  <?php $evs = $rel['eventos'] ?? null; if ($evs): ?>
  <h3>Eventos</h3>
<?php if (isset($evs['erro'])): ?>
  <p><?= e((string) $evs['erro']) ?></p>
<?php else: ?>
  <?php if (!empty($evs['nota'])): ?><p class="aviso" role="note"><?= e((string) $evs['nota']) ?></p><?php endif; ?>
  <?php $linhaEvento = static function (string $legenda, array $cols, array $linhas, callable $celulas): void {
      if (!$linhas) { echo '<p>Nenhum registro.</p>'; return; }
      echo '<div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>' . e($legenda) . '</caption><thead><tr><th scope="col">Evento</th>';
      foreach ($cols as $c) { echo '<th scope="col">' . e($c) . '</th>'; }
      echo '</tr></thead><tbody>';
      foreach ($linhas as $x) { echo '<tr><th scope="row"><a href="/painel/evento/' . e(rawurlencode((string) $x['id'])) . '">' . e((string) $x['nome']) . '</a></th>'; foreach ($celulas($x) as $c) { echo '<td>' . e((string) $c) . '</td>'; } echo '</tr>'; }
      echo '</tbody></table></div>';
  }; ?>
  <h4>Eventos em padrão vigente (<?= count($evs['em_padrao']) ?>)</h4>
  <p class="apoio">Ainda não há histórico por evento (o histórico é a etapa seguinte): a lista mostra os eventos que estão em padrão no dia, sem dizer quando viraram.</p>
  <?php $linhaEvento('Eventos em padrão vigente', ['Edição', 'Famílias com pista'], $evs['em_padrao'], static fn ($x) => [$x['ano'], implode(', ', $x['familias'])]); ?>
  <h4>Edições novas de eventos do catálogo (<?= count($evs['edicoes_novas']) ?>)</h4>
  <?php $linhaEvento('Eventos com contrato novo na semana', ['Contratos', 'Unidades', 'Edições'], $evs['edicoes_novas'], static fn ($x) => [$x['contratos'], $x['unidades'], implode(', ', $x['edicoes'])]); ?>
  <h4>Candidatos a evento (<?= count($evs['candidatos']) ?>)</h4>
  <p class="apoio">Proposta automática, sem gravar nada: par de palavras raro no SIGA (40 contratos ou menos), em contratos de evento ou patrocínio de duas ou mais unidades nos últimos 18 meses, fora do vocabulário genérico. Quem confirma acrescenta o evento ao catálogo (app/dados/eventos.json); quem descarta acrescenta o termo ao vocabulário (app/dados/eventos-vocabulario.txt).</p>
<?php if (!$evs['candidatos']): ?>
  <p>Nenhum registro.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>Candidatos a evento</caption>
    <thead><tr><th scope="col">Termo</th><th scope="col">Unidades</th><th scope="col">Fornecedores</th><th scope="col">Valor</th><th scope="col">Contratos no SIGA</th><th scope="col">Exemplos de objeto</th></tr></thead><tbody>
<?php foreach ($evs['candidatos'] as $x): ?>
    <tr><th scope="row"><?= e((string) $x['termo']) ?></th><td><?= e(implode(', ', $x['unidades'])) ?></td><td><?= (int) $x['fornecedores'] ?></td><td><?= e('R$ ' . number_format((float) $x['valor'], 2, ',', '.')) ?></td><td><?= (int) $x['total_siga'] ?></td>
      <td><ul><?php foreach ($x['exemplos'] as $ex): ?><li><?= e((string) $ex) ?></li><?php endforeach; ?></ul></td></tr>
<?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<?php endif; ?>
  <?php endif; ?>
  <?php $ia = $rel['ia'] ?? ['disponivel' => false]; ?>
  <h3>IA redatora e contraditora</h3>
  <?php if (empty($ia['disponivel'])): ?>
    <p>Sem dados da IA neste relatório.</p>
  <?php else: ?>
    <p class="apoio">Gerado por IA, conferido automaticamente pelas travas (citação, números, vocabulário). Desde <?= e($d($ia['desde'])) ?>: <?= (int) $ia['gerados_desde'] ?> leituras, <?= number_format((int) $ia['tokens_in'], 0, ',', '.') ?> tokens de entrada e <?= number_format((int) $ia['tokens_out'], 0, ',', '.') ?> de saída; <?= (int) $ia['publicados_desde'] ?> resumos publicados.</p>
    <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>Leituras da IA por papel e status (todas as gravadas)</caption>
      <thead><tr><th scope="col">Papel</th><th scope="col">Status</th><th scope="col">Casos</th></tr></thead><tbody>
<?php foreach ($ia['contagem'] as $c): ?>
      <tr><th scope="row"><?= e((string) $c['papel']) ?></th><td><?= e((string) $c['status']) ?></td><td><?= (int) $c['n'] ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
    <h4>Amostra para revisão humana (<?= count($ia['amostra_para_revisao']) ?> resumos sorteados)</h4>
    <p class="apoio">Confira cada frase contra os achados que ela cita. A trava confere números e vocabulário, não o sentido.</p>
<?php foreach ($ia['amostra_para_revisao'] as $a): ?>
    <section aria-label="Resumo de <?= e((string) ($a['nome'] ?: $a['raiz'])) ?>"><p><strong><a href="/painel/empresa/<?= e(rawurlencode((string) $a['raiz'])) ?>"><?= e((string) ($a['nome'] ?: $a['raiz'])) ?></a></strong> <span class="apoio">(<?= e($d(substr((string) $a['gerado'], 0, 10))) ?>, <?= e((string) $a['modelo']) ?><?= $a['achados_conferiveis'] ? '' : '; achados mudaram depois, citações sem texto' ?>)</span></p>
      <ol><?php foreach ($a['frases'] as $f): ?><li><?= e((string) $f['texto']) ?><ul><?php foreach ($f['citados'] as $ct): ?><li class="apoio"><?= e((string) $ct) ?></li><?php endforeach; ?></ul></li><?php endforeach; ?></ol></section>
<?php endforeach; ?>
  <?php endif; ?>
<?php else: ?>
  <h3>Padrões que viraram apuração (<?= count($rel['padroes_que_viraram_apuracao']) ?>)</h3>
  <p class="apoio">Casos com apuração pública conhecida (docs/indicios/casos/rotulos.json) que já eram padrão antes da apuração, com a antecedência em dias.</p>
  <?php $tabela('Padrões que viraram apuração e antecedência', ['Caso', 'Apuração', 'Fonte', 'Padrão desde', 'Antecedência (dias)'], $rel['padroes_que_viraram_apuracao'], static fn ($x) => [$x['caso'], $d($x['data_apuracao']), $x['fonte'] . ($x['conferida'] ? '' : ' (não conferida)'), $d($x['padrao_desde']), $x['antecedencia_dias']]); ?>
  <h3>Apurações sem padrão anterior (<?= count($rel['apuracoes_sem_padrao_anterior']) ?>)</h3>
  <p class="apoio">O que o método não viu a tempo.</p>
  <?php $tabela('Apurações sem padrão anterior', ['Caso', 'Apuração', 'Fonte', 'Padrão desde'], $rel['apuracoes_sem_padrao_anterior'], static fn ($x) => [$x['caso'], $d($x['data_apuracao']), $x['fonte'], $d($x['padrao_desde'])]); ?>
  <h3>Tomadas de contas ligadas a padrões (<?= count($rel['tomadas_de_contas_em_padroes']) ?>)</h3>
  <?php $tabela('Padrões com matéria de tomada de contas no Diário', ['Matérias', 'Padrão desde'], $rel['tomadas_de_contas_em_padroes'], static fn ($x) => [$x['materias'], $d($x['padrao_desde'])]); ?>
  <p class="apoio">Fornecedores com achados e tomada de contas no Diário, mas sem padrão: <?= (int) $rel['tomadas_de_contas_fora_de_padroes'] ?>.</p>
  <h3>Padrões marcados como falso positivo no painel (<?= count($rel['padroes_marcados_como_falso_positivo']) ?>)</h3>
  <?php $tabela('Padrões com fator marcado como falso positivo', ['Fatores marcados', 'Padrão desde'], $rel['padroes_marcados_como_falso_positivo'], static fn ($x) => [implode(', ', $x['fatores']), $d($x['padrao_desde'])]); ?>
  <?php $og = $rel['orgaos'] ?? null; if ($og): ?>
  <h3>Órgãos: apurações contra a data do padrão</h3>
  <p><?= (int) $og['total_de_padroes'] ?> órgãos com padrão até o fim do mês; <?= count($og['padroes_com_apuracao_depois']) ?> com tomada de contas publicada depois de virarem padrão; <?= count($og['padroes_so_com_apuracao_antes']) ?> só com apuração anterior ao padrão; <?= (int) $og['unidades_com_apuracao_sem_padrao'] ?> unidades com apuração e sem padrão; <?= (int) $og['apuracoes_sem_vinculo_com_unidade'] ?> matérias sem vínculo com uma unidade do SIGA.</p>
  <p class="apoio"><strong>Limitação.</strong> <?= e((string) $og['limitacao']) ?></p>
  <?php if ($og['padroes_com_apuracao_depois']): ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>Órgãos em padrão com tomada de contas publicada depois do padrão</caption>
    <thead><tr><th scope="col">Unidade</th><th scope="col">Padrão desde</th><th scope="col">Apuração</th><th scope="col">Antecedência (dias)</th></tr></thead><tbody>
<?php foreach ($og['padroes_com_apuracao_depois'] as $x): ?>
    <tr><th scope="row"><a href="/painel/orgao/<?= e(rawurlencode(strtolower((string) $x['sigla']))) ?>"><?= e((string) $x['sigla']) ?></a></th><td><?= e($d($x['padrao_desde'])) ?></td><td><?= e($d($x['apuracao_depois_do_padrao'])) ?></td><td><?= (int) $x['antecedencia_dias'] ?></td></tr>
<?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
  <?php endif; ?>
  <h3>Taxas de base</h3>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>Raridade de cada achado, neste mês e no mês anterior</caption>
    <thead><tr><th scope="col">Achado</th><th scope="col">Fornecedores</th><th scope="col">Base</th><th scope="col">%</th><th scope="col">% no mês anterior</th><th scope="col">Variação (pontos)</th></tr></thead><tbody>
<?php foreach ($rel['taxas_de_base'] as $id => $t): ?>
    <tr><th scope="row"><?= e($id) ?></th><td><?= (int) $t['n'] ?></td><td><?= (int) $t['base'] ?></td><td><?= e(number_format((float) $t['pct'], 2, ',', '.')) ?></td>
      <td><?= $t['pct_anterior'] === null ? '—' : e(number_format((float) $t['pct_anterior'], 2, ',', '.')) ?></td><td><?= $t['variacao_pontos'] === null ? '—' : e(number_format((float) $t['variacao_pontos'], 2, ',', '.')) ?></td></tr>
<?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</section>
<?php endif; ?>
<section class="painel" aria-labelledby="rel-lista">
<h2 id="rel-lista">Relatórios disponíveis <span class="apoio">(<?= count($lista) ?>)</span></h2>
<?php if (!$lista): ?>
  <p>Nenhum relatório gerado ainda. O semanal sai na segunda-feira e o mensal no dia 1, depois da execução diária.</p>
<?php else: ?>
  <table class="tabela-atos relatorio-tabela"><caption>Relatórios do método de leitura de casos, do mais recente para o mais antigo</caption>
    <thead><tr><th scope="col">Período</th><th scope="col">Tipo</th><th scope="col">Relatório</th></tr></thead><tbody>
<?php foreach ($lista as $n => $i): ?>
    <tr><th scope="row"><?= e($i['periodo']) ?></th><td><?= e($i['tipo']) ?></td><td><a href="/painel/relatorios?r=<?= e(rawurlencode($n)) ?>">Ler</a> · <a href="/painel/relatorios?r=<?= e(rawurlencode($n)) ?>&amp;json=1">JSON</a></td></tr>
<?php endforeach; ?>
  </tbody></table>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Relatórios do método de leitura';
require __DIR__ . '/_layout.php';
