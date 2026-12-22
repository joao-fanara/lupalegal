<?php
declare(strict_types=1);
ob_start();
// $secti e $base vêm da rota (public/index.php): /licitacoes (governo inteiro) ou /transparencia/secti/licitacoes (SECTI e vinculadas).
$secti ??= false;
$base ??= $secti ? Acervo::SECAO_SECTI . '/licitacoes' : '/licitacoes';
$rota=$base;
$pref=$secti ? Acervo::SECAO_SECTI : '';
$f=Contratacoes::filtros($_GET,$secti);
$dados=Contratacoes::licitacoes($f);
$link=static fn(array $m): string => $rota.'?'.http_build_query(array_filter(array_merge($f,['pagina'=>1],$m),static fn($v)=>$v!==''));
?>
<header class="cabeca"><h1>Licitações</h1><p class="apoio">Editais, avisos, resultados e decisões de compras publicados no Diário pelo <?= $secti ? 'sistema da SECTI (SECTI e vinculadas)' : 'Poder Executivo do Estado do Rio de Janeiro' ?>, reunidos pelo processo. Acompanhe as publicações de cada fase e as contratações diretas identificadas.</p>
  <p class="contratacoes-atalhos"><a href="<?= e($pref.'/contratos?'.http_build_query(['recorte'=>$f['recorte']])) ?>">Consultar contratos e atas</a> <a href="<?= e($pref.'/prazos?'.http_build_query(['recorte'=>$f['recorte']])) ?>">Ver prazos e compromissos</a></p></header>
<?php require __DIR__.'/_contratacoes_filtros.php'; ?>
<div class="numeros-prazo contratacoes-numeros">
<?php foreach (['processos'=>'processos com número lido','publicacoes'=>'publicações nos filtros','homologados'=>'grupos com homologação publicada','diretas'=>'grupos com contratação direta'] as $k=>$nome): ?>
  <div class="numero-prazo"><strong><?= $dados['resumo'][$k] ?></strong><span><?= e($nome) ?></span></div>
<?php endforeach; ?></div>
<p class="apoio contratacoes-contexto">Ano de publicação: <?= $f['ano'] ?>. <?= $dados['resumo']['sem_processo'] ?> publicações sem número de processo ficam separadas. A fase é a da publicação identificada; não descreve a situação administrativa atual do certame. Classificação automática.</p>
<?php $titulo_grafico='Publicações por mês'; $unidade_grafico='publicações'; require __DIR__.'/_contratacoes_grafico.php'; ?>
<section class="quadro contratacoes-fases" aria-labelledby="licitacoes-fases"><h2 id="licitacoes-fases">Publicações por fase</h2>
  <p class="apoio">Cada publicação conta uma vez, na fase detectada. Dispensa e inexigibilidade identificam contratações diretas.</p>
  <table class="tabela-atos"><caption class="oculto-visualmente">Distribuição das publicações por fase em <?= $f['ano'] ?></caption>
  <thead><tr><th scope="col">Fase identificada</th><th scope="col">Publicações</th><th scope="col">Distribuição</th></tr></thead><tbody>
<?php $max_fase=max(1,...array_values($dados['fases'])); foreach ($dados['fases'] as $fase=>$n): if (!$n) {continue;} ?>
    <tr><th scope="row"><a href="<?= e($link(['fase'=>$f['fase']===$fase?'':$fase])) ?>"><?= e(Contratacoes::FASES[$fase]) ?></a></th><td><?= $n ?></td>
      <td><svg class="contratacoes-fase-barra" viewBox="0 0 200 16" aria-hidden="true"><rect class="contratacoes-barra" width="<?= round(200*$n/$max_fase,1) ?>" height="16" rx="2"/></svg></td></tr>
<?php endforeach; ?><?php if (!$dados['resumo']['publicacoes']): ?><tr><td colspan="3">Nenhuma publicação identificada neste recorte.</td></tr><?php endif; ?></tbody></table>
</section>
<section aria-labelledby="licitacoes-lista"><h2 id="licitacoes-lista">Processos e publicações <span class="apoio">(<?= $dados['total'] ?> grupos)</span></h2>
<?php if (!$dados['total']): ?>
  <div class="quadro vazio"><p>Nenhuma publicação de licitação corresponde aos filtros.</p><p class="apoio">Tente outro ano ou remova os filtros. A cobertura depende das matérias presentes no acervo da Parte I.</p><a href="<?= e($rota) ?>">Limpar filtros</a></div>
<?php else: ?>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Processos e publicações de licitações, tabela com rolagem horizontal">
  <table class="tabela-atos contratacoes-tabela contratacoes-tabela--licitacoes"><caption class="oculto-visualmente">Publicações de <?= $f['ano'] ?> agrupadas por entidade e processo.</caption>
    <thead><tr><th scope="col">Processo e entidade</th><th scope="col">Objeto ou trecho publicado</th><th scope="col">Última publicação no ano</th><th scope="col">Publicações do processo no ano</th></tr></thead><tbody>
<?php foreach ($dados['itens'] as $g): $u=$g['eventos'][0]; ?>
      <tr><td class="doerj-linha-titulo"><strong class="contratacoes-processo"><?= Contratacoes::processoHtml($g['processo']) ?></strong><p class="apoio"><?= e(Empresas::rotuloOrgao($g['entidade'])) ?></p></td>
        <td><p class="contratacoes-objeto"><?= e($u['objeto'] ?: 'Objeto não lido') ?></p></td>
        <td><strong><?= data_br($u['data_pub']) ?></strong><p><?= e(Contratacoes::FASES[$u['fase']]) ?></p>
          <p class="apoio"><?= e(Contratacoes::MODALIDADES[$u['modalidade']] ?? 'Modalidade não lida') ?><?= $u['numero']?' nº '.e($u['numero']):'' ?></p>
          <a href="/ato/<?= e(rawurlencode($u['ato_id'])) ?>">Ver publicação</a></td>
        <td><details class="contratacoes-historico"<?= count($g['eventos'])<=3?' open':'' ?>><summary><?= count($g['eventos']) ?> <?= count($g['eventos'])===1?'publicação':'publicações' ?> no período</summary><ol>
<?php foreach ($g['eventos'] as $evento): ?>
          <li><time datetime="<?= e($evento['data_pub']) ?>"><?= data_br($evento['data_pub']) ?></time>
            <a href="/ato/<?= e(rawurlencode($evento['ato_id'])) ?>"><?= e(Contratacoes::FASES[$evento['fase']]) ?></a>
            <p class="apoio"><?= e(Contratacoes::MODALIDADES[$evento['modalidade']] ?? 'Modalidade não lida') ?><?= $evento['numero']?' nº '.e($evento['numero']):'' ?></p></li>
<?php endforeach; ?></ol></details></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; require __DIR__.'/_contratacoes_paginacao.php'; ?></section>
<details class="ressalva prosa contratacoes-metodo"><summary>Como estas publicações foram identificadas</summary>
  <p>O leitor procura avisos, editais e decisões explícitas de compras no texto do Diário. Referências a licitação na fundamentação de contrato, designação de fiscal ou concurso acadêmico não bastam. A detecção pode deixar de reconhecer uma fase ou um formato de publicação.</p>
  <p>Publicações com o mesmo órgão e processo são agrupadas. Sem processo lido, cada matéria fica separada. O filtro de fase ou modalidade encontra os processos com publicação correspondente; o histórico mantém as demais publicações daquele processo no ano. Os gráficos contam somente as publicações que atendem aos filtros.</p>
  <p>Uma matéria que trata de vários processos mantém apenas o processo identificado na extração. O acervo cobre a Parte I; avisos publicados em outros cadernos ou portais podem faltar. Nenhuma contagem equivale a inventário completo de licitações ou contratos.</p>
</details>
<script src="<?= e(ativo('/assets/js/busca.js')) ?>" defer></script>
<?php $conteudo=ob_get_clean(); $titulo='Licitações'; $larga=true; require __DIR__.'/layout.php'; ?>
