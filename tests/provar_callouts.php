<?php
declare(strict_types=1);
require __DIR__ . '/../app/Views/painel/_callouts.php';
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ativo(string $p): string {return $p;}
function data_br(?string $iso): string {return $iso ?: '-';}
$acesso=['nome'=>'Teste','instituicao'=>'Base fictícia','expira'=>'2027-01-03 15:00:00'];
$caminho='/painel/empresa/00000000';
if (getenv('LUPA_TEMA_CLARO')==='1') $_COOKIE['painel_tema']='claro';
$modo=$argv[1]??'visual';
if ($modo==='checks') {
  $checks=[
    pn_callout_investigar('fora')==='',
    pn_callout_investigar('<script>')==='',
    pn_callout_radar([])==='',
    pn_callout_radar(['sancao'=>['pct'=>100,'n'=>0]])==='',
    pn_callout_radar(['sancao'=>['pct'=>101,'n'=>1]])==='',
    str_contains(pn_callout_radar(['sancao'=>['pct'=>92,'n'=>1],'prazo'=>['pct'=>54,'n'=>2]]),'data-callout="radar_sancao"'),
    str_contains(pn_callout_radar(['direta'=>['pct'=>92,'n'=>1],'prazo'=>['pct'=>92,'n'=>2]]),'data-callout="radar_empate"'),
    str_contains(pn_callout_radar(['top5'=>['pct'=>100,'n'=>2],'sancao'=>['pct'=>90,'n'=>1]]),'data-callout="radar_top5"'),
    str_contains(pn_callout_radar(['sancao'=>['pct'=>100,'n'=>0],'prazo'=>['pct'=>70,'n'=>3]]),'data-callout="radar_prazo"'),
  ];
  foreach(['sancao','tce','grafo','vigencia','pncp','preco','radar_indicio'] as $k) {
    $s=pn_callout_investigar($k);
    $checks[]=str_contains($s,'Próximo passo') && str_contains($s,'<details') && !str_contains($s,'<script') && !str_contains($s,'style=');
  }
  if (in_array(false,$checks,true)) exit(1);
  echo count($checks)." checks\n"; exit;
}
ob_start(); ?>
<div class="ficha-fux">
  <section class="ficha-etapa" id="exemplo-empresa">
    <p class="apoio">PRÉVIA · DADOS FICTÍCIOS</p><h1>Empresa XYZ</h1>
    <section class="painel triagem"><h2>Para a triagem</h2><dl class="dados"><dt>Sanções</dt><dd>1 registro vigente</dd><dt>Órgãos contratantes</dt><dd>2 registros</dd><dt>Valor contratado</dt><dd>R$ 120.000,00</dd></dl></section>
    <?= pn_callout_investigar('sancao') ?>
    <section class="painel"><h2 id="c-san">Registros de sanção</h2><p>Registro de exemplo para verificação.</p></section>
  </section>
  <section class="painel"><h2>Contrato XYZ/2026 • Datas e vigência</h2><dl class="dados"><dt>Fim da vigência</dt><dd>Não informado</dd></dl>
    <?= pn_callout_investigar('vigencia') ?><h2 id="etapa-06">Roteiro de conferência</h2>
  </section>
  <section class="painel"><h2>Grafo de relações</h2><p>Há relações documentais a conferir.</p><?= pn_callout_investigar('grafo') ?></section>
</div>
<?php $conteudo=ob_get_clean(); $titulo='Callouts (dados fictícios)'; require __DIR__.'/../app/Views/painel/_layout.php';
