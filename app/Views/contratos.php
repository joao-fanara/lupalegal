<?php
declare(strict_types=1);
ob_start();
// $secti e $base vêm da rota (public/index.php): /contratos (governo inteiro) ou /transparencia/secti/contratos (SECTI e vinculadas).
$secti ??= false;
$base ??= $secti ? Acervo::SECAO_SECTI . '/contratos' : '/contratos';
$rota = $base;
$pref = $secti ? Acervo::SECAO_SECTI : '';
$f = Contratacoes::filtros($_GET, $secti);
$dados = Contratacoes::contratos($f,new DateTimeImmutable('today'));
$link = static fn(array $m): string => $rota.'?'.http_build_query(array_filter(array_merge($f,['pagina'=>1],$m),static fn($v)=>$v!==''));
?>
<header class="cabeca"><h1>Contratos</h1>
  <p class="apoio">Contratos, atas de registro de preços e seus aditivos publicados no Diário pelo <?= $secti ? 'sistema da SECTI (SECTI e vinculadas)' : 'Poder Executivo do Estado do Rio de Janeiro' ?>. Consulte o objeto, as partes e a última vigência lida de cada instrumento.</p>
  <p class="contratacoes-atalhos"><a href="<?= e($pref.'/licitacoes?'.http_build_query(['recorte'=>$f['recorte']])) ?>">Consultar licitações</a> <a href="<?= e($pref.'/prazos?'.http_build_query(['recorte'=>$f['recorte']])) ?>">Ver prazos e compromissos</a></p>
</header>
<?php require __DIR__.'/_contratacoes_filtros.php'; ?>
<div class="numeros-prazo contratacoes-numeros">
  <a class="numero-prazo" href="<?= e($link(['situacao'=>''])) ?>"><strong><?= $dados['total'] ?></strong><span>contratos e atas neste recorte</span></a>
<?php foreach (['futuro'=>'com fim futuro lido','ate90'=>'com fim em até 90 dias','sem_prazo'=>'com vigência não lida'] as $k=>$nome): ?>
  <a class="numero-prazo" href="<?= e($link(['situacao'=>$f['situacao']===$k?'':$k])) ?>"<?= $f['situacao']===$k?' aria-current="true"':'' ?>><strong><?= $dados['resumo'][$k] ?></strong><span><?= e($nome) ?></span></a>
<?php endforeach; ?>
</div>
<p class="apoio contratacoes-contexto">Leitura automática dos extratos no acervo da Parte I. “Fim futuro” indica a data lida; não comprova execução ou ausência de rescisão. Os totais seguem os filtros. O ano escolhido altera apenas o gráfico.</p>
<?php $titulo_grafico='Fins de vigência por mês'; $unidade_grafico='contratos e atas'; require __DIR__.'/_contratacoes_grafico.php'; ?>
<section aria-labelledby="contratos-lista"><h2 id="contratos-lista">Contratos e atas identificados <span class="apoio">(<?= $dados['total'] ?>)</span></h2>
<?php if (!$dados['total']): ?>
  <div class="quadro vazio"><p>Nenhum contrato corresponde aos filtros.</p><p class="apoio">Tente outro recorte. A ausência na leitura do acervo não comprova ausência de contrato.</p><a href="<?= e($rota) ?>">Limpar filtros</a></div>
<?php else: ?>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Contratos e atas, tabela com rolagem horizontal">
  <table class="tabela-atos contratacoes-tabela"><caption class="oculto-visualmente">Último instrumento e histórico de publicações, agrupados por entidade, processo e número de contrato ou ata.</caption>
    <thead><tr><th scope="col">Instrumento e partes</th><th scope="col">Objeto</th><th scope="col">Vigência lida</th><th scope="col">Último valor publicado</th><th scope="col">Publicações no Diário</th></tr></thead>
    <tbody>
<?php foreach ($dados['itens'] as $i): ?>
      <tr>
        <td class="doerj-linha-titulo"><strong><?= e(($i['tipo']==='ata'?'Ata ':'Contrato ').($i['numero'] ?: 'sem número lido')) ?></strong>
          <p class="apoio"><?= e(Empresas::rotuloOrgao($i['entidade'])) ?></p>
          <p class="contratacoes-processo"><?= Contratacoes::processoHtml($i['processo']) ?></p>
          <p class="contratacoes-partes"><?= e($i['partes'] ?: 'Partes não lidas') ?></p></td>
        <td><p class="contratacoes-objeto"><?= e($i['objeto'] ?: 'Objeto não lido no extrato') ?></p></td>
        <td><span class="selo"><?= e(Contratacoes::SITUACOES[$i['situacao']]) ?></span>
<?php if ($i['vigencia']): ?>
          <p><strong><?= data_br($i['fim']) ?></strong></p>
<?php if ($i['vigencia']['inicio']): ?><p class="apoio">Início lido: <?= data_br($i['vigencia']['inicio']) ?></p><?php endif; ?>
          <p class="apoio"><?= e($i['vigencia']['como']) ?></p>
          <a href="/ato/<?= e(rawurlencode($i['vigencia']['ato_id'])) ?>">Fonte da vigência</a>
<?php if ($i['vigencia']['ato_id'] !== $i['ultimo']['ato_id']): ?><p class="apoio">Vigência lida em publicação anterior ao último instrumento.</p><?php endif; ?>
<?php else: ?><p class="apoio">O extrato não informa prazo legível ou a leitura não o identificou.</p><?php endif; ?>
        </td>
        <td><p class="contratacoes-valor"><?= e($i['ultimo']['valor'] ?: 'Valor não lido') ?></p><p class="apoio">Do instrumento publicado em <?= data_br($i['ultimo']['data_pub']) ?>. Não é saldo nem soma dos aditivos.</p></td>
        <td><a href="/ato/<?= e(rawurlencode($i['ultimo']['ato_id'])) ?>">Ver último instrumento</a>
          <details class="contratacoes-historico"><summary><?= count($i['historico']) ?> <?= count($i['historico'])===1?'publicação':'publicações' ?></summary><ol>
<?php foreach ($i['historico'] as $h): ?>
            <li><time datetime="<?= e($h['data_pub']) ?>"><?= data_br($h['data_pub']) ?></time>
              <a href="/ato/<?= e(rawurlencode($h['ato_id'])) ?>"><?= e($h['instrumento']) ?></a>
              <p class="apoio"><?= e($h['valor'] ?: 'Valor não lido') ?>; fim: <?= $h['fim'] ? data_br($h['fim']) : 'não lido' ?>.</p></li>
<?php endforeach; ?></ol></details></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; require __DIR__.'/_contratacoes_paginacao.php'; ?>
</section>
<details class="ressalva prosa contratacoes-metodo"><summary>Como estes dados foram lidos</summary>
  <p>Um contrato e seus aditivos são reunidos pelo órgão, processo e número do contrato. Dois contratos de números diferentes no mesmo processo ficam separados. Sem número ou processo lido, cada instrumento aparece separado. A linha mostra o último instrumento publicado e a vigência mais recente que pôde ser lida, com fonte própria.</p>
  <p>A data pode estar explícita ou ser calculada pela duração do extrato. Rescisões só são marcadas quando identificadas no instrumento lido. Uma publicação ausente ou não reconhecida pode mudar a situação real. Convênios e cooperações da SECTI estão em <a href="<?= Acervo::SECAO_SECTI ?>/acordos">Acordos</a>; os vencimentos de todos os instrumentos, em <a href="<?= e($pref) ?>/prazos">Prazos</a>.</p>
  <p>Classificação automática. A fonte é o Diário carregado, não a planilha de transição. Pagamentos, saldos e providências internas não são deduzidos dos extratos.</p>
</details>
<script src="<?= e(ativo('/assets/js/busca.js')) ?>" defer></script>
<?php $conteudo=ob_get_clean(); $titulo='Contratos'; $larga=true; require __DIR__.'/layout.php'; ?>
