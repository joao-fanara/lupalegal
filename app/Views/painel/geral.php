<?php
/**
 * Visão geral do painel: entrada por uma pergunta de trabalho, percursos pelo acervo e panorama factual.
 * Não ranqueia empresas ou contratos e não repete score, filas de risco ou mapa na abertura.
 *
 * @var array $acesso
 * @var string $csrf
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$emp = Empresas::riscosEmCache();
$con = Empresas::riscosContratosEmCache();
$sancionadas = count(array_filter($emp['itens'], static fn ($e) => isset($e['fatores']['sancao_vigente'])));
$revisao = Banco::um("SELECT COUNT(*) AS total, SUM(decisao = 'falso_positivo' AND revogado IS NULL) AS fp,"
    . " SUM(decisao = 'duvida' AND revogado IS NULL) AS duvida, SUM(decisao = 'confirmado' AND revogado IS NULL) AS conferido,"
    . " MIN(criado) AS inicio, MAX(criado) AS fim FROM risco_revisao") ?? [];
$fmt = static fn (int $n): string => number_format($n, 0, ',', '.');
?>
<?= pn_aviso_do_get() ?>
<section class="abertura" aria-labelledby="g-titulo">
  <div class="abertura__busca">
    <h1 id="g-titulo">O que você precisa pesquisar hoje?</h1>
    <p class="lide">Comece por uma empresa, um CNPJ ou um processo. O LupaLegal reúne as publicações e os registros relacionados; você confere as fontes e constrói a verificação.</p>
    <label class="busca-rotulo" for="g-termo">Empresa, CNPJ ou processo</label>
    <form class="filtros" action="/painel/busca" method="get">
      <span class="busca-entrada" data-icone="busca"><input type="search" name="termo" id="g-termo" maxlength="120" placeholder="Digite sua pesquisa" aria-describedby="g-termo-apoio"></span>
      <button type="submit" class="botao">Pesquisar no acervo</button>
    </form>
    <p class="apoio" id="g-termo-apoio">A pesquisa alcança todo o acervo, inclusive empresas fora das listas analíticas. Para buscar por número de contrato ou objeto, <a href="/painel/contratos#f-q">use a pesquisa de contratos</a>.</p>
    <nav class="tarefas" aria-label="Comece pela sua tarefa">
      <a href="#g-termo"><strong>Partir de uma denúncia ou manifestação</strong><span>Comece pelo nome, CNPJ ou processo citado.</span></a>
      <a href="/painel/empresas"><strong>Pesquisar fornecedor e histórico</strong><span>Consulte cadastro, contratações e relações.</span></a>
      <a href="/painel/contratos"><strong>Examinar contratos e aditivos</strong><span>Filtre atos e volte às publicações.</span></a>
      <a href="/painel/prazos"><strong>Acompanhar prazos e publicações</strong><span>Veja vencimentos e mudanças recentes.</span></a>
    </nav>
  </div>
  <section class="abertura__percurso" data-lupa-motion="percurso" aria-labelledby="g-percurso">
    <h2 id="g-percurso">Da pergunta à fonte</h2>
    <ol class="percurso">
      <li><div><strong>Localize</strong>Encontre a empresa, o processo ou o contrato no acervo.</div></li>
      <li><div><strong>Reconstrua</strong>Consulte publicações, datas, aditivos e histórico.</div></li>
      <li><div><strong>Relacione</strong>Examine vínculos, sanções e outros registros quando ajudarem a compreender o caso.</div></li>
      <li><div><strong>Confira</strong>Abra a fonte oficial, registre o que foi verificado e decida o próximo passo.</div></li>
    </ol>
    <p class="apoio">O sistema organiza a informação. A interpretação e a decisão continuam sendo humanas.</p>
  </section>
  <div class="fontes-resumo">
    <span class="com-icone" data-icone="fontes">Fontes</span>
    <span>Receita <b><?= e((string) ($emp['fontes']['Receita'] ?? '—')) ?></b></span>
    <span>SIGA <b><?= data_br($emp['fontes']['SIGA'] ?? null) ?></b></span>
    <span>Diário <b><?= data_br($emp['fontes']['Diário'] ?? null) ?></b></span>
    <span class="fontes-resumo__calculo com-icone" data-icone="relogio">Calculado em <?= data_br($emp['calculado']) ?></span>
  </div>
</section>

<section class="roteiro" aria-labelledby="g-perguntas">
  <div class="bloco-titulo">
    <div>
      <h2 id="g-perguntas">Perguntas para conferir</h2>
    </div>
    <a href="/painel/como-funciona">Entenda os critérios e as fontes</a>
  </div>
  <ul>
    <li><a href="/painel/contratos?fator=sancionada_na_assinatura">A sanção valia na data do contrato?</a>
      <span>Confira a data usada, o alcance da restrição e o cadastro de origem.</span></li>
    <li><a href="/painel/pncp">O contrato aparece no PNCP?</a>
      <span>Compare a publicação estadual com o Portal Nacional antes de concluir que há uma omissão.</span></li>
    <li><a href="/painel/prazos?continuado=1">Quais serviços continuados exigem atenção?</a>
      <span>Consulte vencimentos e procure aditivos antes de avaliar a continuidade do serviço.</span></li>
    <li><a href="/painel/fluxos">Como a participação dos fornecedores mudou?</a>
      <span>Compare períodos e unidades e volte aos contratos que formam cada valor.</span></li>
    <li><a href="/painel/empresas?fator=socio_mesmo_orgao">Quais relações societárias aparecem nos registros?</a>
      <span>Examine os vínculos encontrados e confira sua data e sua origem no cadastro oficial.</span></li>
  </ul>
</section>

<h2 class="subtitulo">O acervo em números</h2>
<p class="apoio">Um panorama do que está disponível para pesquisa. Estas contagens descrevem cobertura e registros encontrados; não medem culpa nem substituem a conferência documental.</p>
<section class="numeros" data-lupa-motion="numeros" aria-label="Panorama factual do acervo">
  <article class="painel numero">
    <h2 class="numero__titulo">Empresas avaliadas com CNPJ</h2>
    <strong><?= $fmt((int) $emp['total']) ?></strong>
    <p class="numero__base">Cadastros disponíveis para pesquisa e cruzamento.</p>
  </article>
  <article class="painel numero">
    <h2 class="numero__titulo">Contratos avaliados</h2>
    <strong><?= $fmt((int) $con['total']) ?></strong>
    <p class="numero__base">Atos reunidos para consulta de histórico, datas e publicações.</p>
  </article>
  <article class="painel numero">
    <h2 class="numero__titulo">Empresas com sanção vigente</h2>
    <strong><?= $fmt($sancionadas) ?></strong>
    <p class="numero__base">Registros que alcançam o Estado no recorte avaliado; confira alcance e vigência na fonte.</p>
  </article>
</section>
<?php $nRev = (int) ($revisao['total'] ?? 0); ?>
<p class="apoio"><?php if ($nRev > 0): ?>Revisões registradas: <?= $fmt($nRev) ?>, de <?= e(data_br((string) ($revisao['inicio'] ?? ''))) ?> a <?= e(data_br((string) ($revisao['fim'] ?? ''))) ?>. Ativas: <?= $fmt((int) ($revisao['conferido'] ?? 0)) ?> conferidas, <?= $fmt((int) ($revisao['fp'] ?? 0)) ?> falsos positivos e <?= $fmt((int) ($revisao['duvida'] ?? 0)) ?> dúvidas.<?php else: ?>Nenhuma revisão registrada até agora.<?php endif; ?>
“Conferido” registra que a revisão olhou o fator e ele procede; não muda pontuação, fila ou classificação.</p>
<?php
$conteudo = ob_get_clean();
$titulo = 'Visão geral';
$scripts = array_merge($scripts ?? [], ['/assets/js/dashboard-motion.js']);
require __DIR__ . '/_layout.php';
