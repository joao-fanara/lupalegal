<?php
declare(strict_types=1);
/** @var array $e  ficha de Empresas::ficha() */
ob_start();
$nomeEntidade = [Empresas::class, 'rotuloOrgao'];
$cores = ['futuro' => 'empresas-gantt--futuro', 'vencido' => 'empresas-gantt--vencido', 'rescindido' => 'empresas-gantt--rescindido'];
$rec = $e['receita'];
?>
<nav class="trilha-local" aria-label="Voltar"><a href="/empresas">← Empresas</a></nav>
<header class="cabeca"><h1><?= e($e['nome']) ?></h1>
<?php if ($e['cnpj']): ?>
  <p class="empresas-ficha-cnpj"><strong>CNPJ <?= e(Empresas::cnpjFormatado($e['cnpj'])) ?></strong>
    <span class="selo<?= $e['origem'] === 'texto' ? '' : ' selo--fraco' ?>"><?= e(Empresas::ORIGENS[$e['origem']] ?? 'origem não registrada') ?></span></p>
<?php if (count($e['cnpjs']) > 1): ?>
  <p class="apoio" id="empresa-estabelecimentos">Matriz e filiais juntas nesta ficha (mesma raiz do CNPJ):
<?php foreach ($e['cnpjs'] as $c => $n): $c = (string)$c; ?>
    <a href="/empresas/<?= e($c) ?>"<?= $c === $e['cnpj'] ? ' aria-current="page"' : '' ?>><?= e(Empresas::cnpjFormatado($c)) ?></a> (<?= substr($c, 8, 4) === '0001' ? 'matriz, ' : '' ?><?= (int)$n ?> <?= (int)$n === 1 ? 'publicação' : 'publicações' ?>)<?= $c === (string)array_key_last($e['cnpjs']) ? '.' : ';' ?>
<?php endforeach; ?></p>
<?php endif; ?>
<?php if ($rec): ?>
  <p class="apoio">Na Receita (edição <?= e($rec['edicao']) ?>): <?= e($rec['razao_receita']) ?>, situação <?= e(mb_strtolower((string)$rec['situacao_receita'])) ?><?= $rec['uf_receita'] ? ', sede em ' . e($rec['uf_receita']) : '' ?>. Correspondência <?= e($rec['criterio']) ?> pelo nome; confira antes de usar.</p>
<?php endif; ?>
<?php else: ?>
  <p><span class="selo selo--fraco">sem CNPJ</span> <span class="apoio">A publicação não traz o número e a razão social não teve correspondência única na base da Receita.</span></p>
<?php endif; ?>
<?php if ($e['divergentes'] || $e['outros_nomes']): ?>
  <div class="empresas-troca" id="empresa-cnpj-divergente">
<?php foreach ($e['divergentes'] as $d): [$cnpjD, $titular] = explode('|', $d, 2); ?>
    <p><strong>CNPJ publicado que não é desta empresa:</strong> o Diário escreveu <a href="/empresas/<?= e($cnpjD) ?>"><?= e(Empresas::cnpjFormatado($cnpjD)) ?></a>, que na Receita é de <strong><?= e($titular) ?></strong>. Por isso esta empresa não foi juntada a esse número.</p>
<?php endforeach; ?>
<?php if ($e['outros_nomes']): ?>
    <p><strong>Este CNPJ aparece no Diário com o nome de outras empresas:</strong></p>
    <ul><?php foreach ($e['outros_nomes'] as $o): ?><li><?= e($o['nome']) ?> <span class="apoio">(<?= (int)$o['n'] ?> <?= (int)$o['n'] === 1 ? 'publicação' : 'publicações' ?>, <?= data_br($o['primeira']) ?><?= $o['primeira'] !== $o['ultima'] ? ' a ' . data_br($o['ultima']) : '' ?>)</span></li><?php endforeach; ?></ul>
<?php endif; ?>
    <p class="apoio">Pode ser erro de publicação do órgão ou troca de nome da empresa: confira na matéria e na Receita.</p></div>
<?php endif; ?>
<?php if ($e['troca_nome']): $tn = $e['troca_nome']; ?>
  <div class="empresas-troca" id="empresa-nomes"><p><strong>Nomes com este CNPJ</strong></p>
<?php if ($tn['diario']): ?>    <ol><?php foreach ($tn['diario'] as $g): ?><li><?= e($g['nome']) ?> <span class="apoio">(no Diário de <?= data_br($g['primeira']) ?> a <?= data_br($g['ultima']) ?>)</span></li><?php endforeach; ?></ol><?php endif; ?>
<?php if ($tn['receita']): ?>    <p>Hoje na Receita: <strong><?= e($tn['receita']) ?></strong></p><?php endif; ?>
    <p class="apoio">Mesmo CNPJ com outro nome: a empresa é a mesma pessoa jurídica, com o mesmo histórico e as mesmas sanções.</p></div>
<?php endif; ?>
<?php if (count($e['nomes']) > 1): ?>
  <details class="empresas-nomes"><summary>Escrita de <?= count($e['nomes']) ?> modos no Diário</summary><ul><?php foreach ($e['nomes'] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul></details>
<?php endif; ?>
<?php if ($e['cadastro']): $cad = $e['cadastro']; ?>
  <p class="apoio" id="empresa-cadastro">Cadastro na Receita (edição <?= e($cad['edicao']) ?>): <?= $cad['abertura'] ? 'aberta em ' . data_br($cad['abertura']) . ', ' : '' ?>situação <?= e(mb_strtolower((string)$cad['situacao'])) ?><?= $cad['uf'] ? ', matriz em ' . e($cad['uf']) : '' ?>. Primeira publicação neste acervo: <?= data_br($e['primeira']) ?>.</p>
<?php endif; ?>
<?php if ($e['alertas']): ?>
  <div class="empresas-alertas" role="note" aria-label="Indícios para verificação">
<?php foreach ($e['alertas'] as $al): ?>
    <a class="selo empresas-alerta empresas-alerta--<?= e($al['tipo']) ?>" href="<?= e($al['ancora']) ?>"><svg class="icone" aria-hidden="true" focusable="false"><use href="#i-alerta"/></svg><?= e($al['texto']) ?></a>
<?php endforeach; ?>
    <p class="apoio">Indícios para verificação, calculados automaticamente sobre a base aberta da Receita. Não são prova de irregularidade.</p>
  </div>
<?php endif; ?>
  <p class="contratacoes-atalhos"><a href="<?= e('/busca?' . http_build_query(['q' => $e['cnpj'] ? Empresas::cnpjFormatado($e['cnpj']) : $e['nome']])) ?>">Outros atos que citam <?= $e['cnpj'] ? 'o CNPJ' : 'o nome' ?></a>
<?php if ($e['cnpj']): ?> <a href="<?= e('/busca?' . http_build_query(['q' => $e['nome']])) ?>">Outros atos que citam o nome</a><?php endif; ?></p>
</header>
<div class="numeros-prazo contratacoes-numeros">
  <div class="numero-prazo"><strong><?= count($e['contratos']) ?></strong><span>contratos e atas</span></div>
  <div class="numero-prazo"><strong><?= count(array_filter($e['contratos'], static fn($c) => $c['situacao'] === 'futuro')) ?></strong><span>com fim futuro lido</span></div>
  <div class="numero-prazo"><strong><?= count($e['licitacoes']) ?></strong><span>publicações de licitação</span></div>
  <div class="numero-prazo"><strong><?= count($e['entidades']) ?></strong><span><?= count($e['entidades']) === 1 ? 'órgão' : 'órgãos' ?></span></div>
</div>
<div class="empresas-graficos">
<?php if ($e['gantt']):
    $ini = new DateTimeImmutable(min(array_column(array_slice($e['gantt'], -40), 'inicio')));
    $fim = new DateTimeImmutable(max(array_column($e['gantt'], 'fim')));
    $hoje = new DateTimeImmutable('today');
    $dias = max(1, (int)$ini->diff($fim)->days);
    $x = static fn(string $d): float => 190 + 570 * (int)$ini->diff(new DateTimeImmutable($d))->format('%r%a') / $dias;
    $barras = array_slice($e['gantt'], -40);
    $altura = 40 + 24 * count($barras); ?>
<figure class="quadro empresas-figura empresas-figura--larga">
  <figcaption><strong>Vigências</strong> <span class="apoio">Uma barra por contrato, do início lido ao último fim lido (aditivos incluídos).<?= count($e['gantt']) > 40 ? ' Mostra os 40 mais recentes; todos estão na tabela abaixo.' : '' ?></span></figcaption>
  <div class="contratacoes-chart-scroll" tabindex="0" role="region" aria-label="Gráfico de vigências com rolagem horizontal">
  <svg class="grafico empresas-gantt" viewBox="0 0 780 <?= $altura ?>" role="img" aria-label="<?= e('Vigências de ' . count($e['gantt']) . ' contratos, de ' . $ini->format('Y') . ' a ' . $fim->format('Y') . '. Dados na tabela após o gráfico.') ?>">
<?php for ($ano = (int)$ini->format('Y') + 1; $ano <= (int)$fim->format('Y'); $ano++): $xa = $x($ano . '-01-01'); ?>
    <line class="grade" x1="<?= round($xa, 1) ?>" x2="<?= round($xa, 1) ?>" y1="10" y2="<?= $altura - 18 ?>"/>
    <text class="eixo" x="<?= round($xa, 1) ?>" y="<?= $altura - 4 ?>" text-anchor="middle"><?= $ano ?></text>
<?php endfor; ?>
<?php if ($hoje >= $ini && $hoje <= $fim): $xh = $x($hoje->format('Y-m-d')); ?>
    <line class="empresas-gantt-hoje" x1="<?= round($xh, 1) ?>" x2="<?= round($xh, 1) ?>" y1="6" y2="<?= $altura - 18 ?>"/>
    <text class="eixo" x="<?= round($xh, 1) ?>" y="8" text-anchor="middle">hoje</text>
<?php endif; ?>
<?php foreach ($barras as $k => $b): $y = 16 + 24 * $k; $x1 = $x($b['inicio']); $x2 = max($x1 + 3, $x($b['fim'])); ?>
    <g><title><?= e($b['rotulo'] . ' (' . Empresas::sigla($b['entidade']) . '): ' . data_br($b['inicio']) . ' a ' . data_br($b['fim']) . ($b['aditivos'] ? ', ' . $b['aditivos'] . ' aditivo(s)' : '')) ?></title>
      <text class="eixo" x="182" y="<?= $y + 13 ?>" text-anchor="end"><?= e(mb_strimwidth($b['rotulo'], 0, 22, '…')) ?></text>
      <rect class="<?= $cores[$b['situacao']] ?? 'empresas-gantt--futuro' ?>" x="<?= round($x1, 1) ?>" y="<?= $y ?>" width="<?= round($x2 - $x1, 1) ?>" height="16" rx="3"/></g>
<?php endforeach; ?>
  </svg></div>
  <p class="empresas-legenda apoio"><span class="empresas-gantt--futuro"></span> fim futuro <span class="empresas-gantt--vencido"></span> fim já alcançado <span class="empresas-gantt--rescindido"></span> rescisão publicada</p>
  <details class="contratacoes-dados"><summary>Dados do gráfico</summary>
    <table class="tabela-atos"><caption>Vigências lidas</caption>
      <thead><tr><th scope="col">Instrumento</th><th scope="col">Órgão</th><th scope="col">Início</th><th scope="col">Fim</th><th scope="col">Aditivos</th></tr></thead>
      <tbody><?php foreach ($e['gantt'] as $b): ?><tr><th scope="row"><a href="/ato/<?= e(rawurlencode($b['ato_id'])) ?>"><?= e($b['rotulo']) ?></a></th><td><?= e(Empresas::sigla($b['entidade'])) ?></td><td><?= data_br($b['inicio']) ?></td><td><?= data_br($b['fim']) ?></td><td><?= $b['aditivos'] ?></td></tr><?php endforeach; ?></tbody>
    </table>
  </details>
</figure>
<?php endif; ?>
<?php if ($e['entidades']): $max = max(1, ...array_values(array_map(static fn($x) => ($x['contratos'] ?? 0) + ($x['licitacoes'] ?? 0), $e['entidades']))); ?>
<figure class="quadro empresas-figura">
  <figcaption><strong>Por órgão</strong> <span class="apoio">Contratos e publicações de licitação.</span></figcaption>
  <ol class="empresas-barras">
<?php foreach ($e['entidades'] as $ent => $n): $t = ($n['contratos'] ?? 0) + ($n['licitacoes'] ?? 0); ?>
    <li><span><?= e($nomeEntidade($ent)) ?></span>
      <span class="empresas-barra <?= classe_passo('fatia-', 100 * $t / $max) ?>"><span class="oculto-visualmente">: </span><?= (int)($n['contratos'] ?? 0) ?> contr. · <?= (int)($n['licitacoes'] ?? 0) ?> licit.</span></li>
<?php endforeach; ?>
  </ol>
</figure>
<?php endif; ?>
</div>
<?php if ($e['vinculos']):
    $viz = array_slice($e['vinculos'], 0, 12);
    $nv = count($viz); ?>
<section aria-labelledby="empresa-vinculos"><h2 id="empresa-vinculos">Vínculos detectados <span class="apoio">(<?= count($e['vinculos']) ?> <?= count($e['vinculos']) === 1 ? 'contratada' : 'contratadas' ?>)</span></h2>
  <p class="apoio empresas-vinculos-aviso">Outras empresas que aparecem nos contratos e licitações do Estado e que, na base aberta da Receita, têm sócio ou administrador em comum com esta, uma ligação societária, ou o mesmo endereço, telefone ou e-mail. É indício para verificação, não prova de irregularidade: homônimos e endereços compartilhados acontecem. Não mostramos nomes de pessoas nem dados de contato.</p>
  <div class="empresas-graficos">
  <figure class="quadro empresas-figura">
    <figcaption><strong>Rede desta empresa</strong> <span class="apoio">Linha cheia: sócio ou ligação societária. Tracejada: endereço, telefone ou e-mail.<?= count($e['vinculos']) > 12 ? ' Mostra 12; todas estão na lista.' : '' ?></span></figcaption>
    <svg class="grafico empresas-rede" viewBox="0 0 600 360" role="img" aria-label="<?= e('Rede de vínculos com ' . count($e['vinculos']) . (count($e['vinculos']) === 1 ? ' contratada' : ' contratadas') . '. A lista ao lado tem os mesmos vínculos.') ?>">
<?php foreach ($viz as $i => $v): $ang = -M_PI / 2 + 2 * M_PI * $i / max(1, $nv); $x = 300 + 215 * cos($ang); $y = 180 + 135 * sin($ang); ?>
      <line class="empresas-rede-<?= $v['forte'] ? 'forte' : 'contato' ?>" x1="300" y1="180" x2="<?= round($x, 1) ?>" y2="<?= round($y, 1) ?>"/>
<?php endforeach; ?>
<?php foreach ($viz as $i => $v): $ang = -M_PI / 2 + 2 * M_PI * $i / max(1, $nv); $x = 300 + 215 * cos($ang); $y = 180 + 135 * sin($ang); ?>
      <a href="<?= e(Empresas::endereco($v)) ?>"><g><title><?= e($v['nome'] . ': ' . implode(', ', array_map(static fn($t) => Empresas::VINCULOS[$t] ?? $t, $v['tipos']))) ?></title>
        <circle class="empresas-rede-no<?= $v['orgaos_comuns'] ? ' empresas-rede-no--comum' : '' ?>" cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="9"/>
        <text class="eixo" x="<?= round($x, 1) ?>" y="<?= round($y + ($y >= 180 ? 24 : -15), 1) ?>" text-anchor="middle"><?= e(mb_strimwidth($v['nome'], 0, 26, '…')) ?></text></g></a>
<?php endforeach; ?>
      <circle class="empresas-rede-centro" cx="300" cy="180" r="14"/>
      <text class="eixo empresas-rede-rotulo" x="300" y="210" text-anchor="middle"><?= e(mb_strimwidth($e['nome'], 0, 30, '…')) ?></text>
    </svg>
    <p class="empresas-legenda apoio"><span class="empresas-rede-no--comum"></span> contrata com algum dos mesmos órgãos</p>
  </figure>
  <div class="quadro empresas-figura">
    <ol class="empresas-vinculos">
<?php foreach ($e['vinculos'] as $v): ?>
      <li><a href="<?= e(Empresas::endereco($v)) ?>"><strong><?= e($v['nome']) ?></strong></a>
        <span><?= e(ucfirst(implode('; ', array_map(static fn($t) => Empresas::VINCULOS[$t] ?? $t, $v['tipos'])))) ?></span>
<?php if ($v['orgaos_comuns']): ?>
        <span class="apoio">Também contrata com: <?= e(implode(', ', array_map([Empresas::class, 'sigla'], $v['orgaos_comuns']))) ?></span>
<?php endif; ?></li>
<?php endforeach; ?>
    </ol>
  </div>
  </div>
</section>
<?php endif; ?>
<?php if ($e['sancoes']): ?>
<section aria-labelledby="empresa-sancoes"><h2 id="empresa-sancoes">Sanções <span class="apoio">(<?= count($e['sancoes']) ?>)</span></h2>
  <p class="apoio">Penalidades aplicadas a este CNPJ por órgãos do Estado, segundo o Portal de Compras (SIGA)<?= $e['siga_data'] ? ', extração de ' . data_br($e['siga_data']) : '' ?>, e por órgãos de qualquer esfera, segundo os cadastros federais CEIS e CNEP da CGU. Multa e advertência não impedem de contratar; suspensão, impedimento e declaração de inidoneidade, enquanto vigentes, impedem. Impedimento e suspensão aplicados por outro ente (município, outro estado, União) valem, em regra, só para ele; a declaração de inidoneidade vale para toda a Administração.</p>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Sanções, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Sanções aplicadas a esta empresa, do Estado e dos cadastros federais.</caption>
    <thead><tr><th scope="col">Sanção</th><th scope="col">Fonte</th><th scope="col">Órgão</th><th scope="col">Período</th><th scope="col">Situação</th><th scope="col">Motivo e processo</th></tr></thead>
    <tbody>
<?php foreach ($e['sancoes'] as $s): ?>
      <tr><td><strong><?= e($s['tipo']) ?></strong><br><span class="apoio"><?= e((string)$s['enquadramento']) ?></span></td>
        <td><?= e((string)($s['fonte'] ?? 'Estado (SIGA)')) ?></td>
        <td><?= e((string)$s['orgao']) ?></td>
        <td><?= $s['efetivacao'] ? 'Aplicada em ' . data_br($s['efetivacao']) : '' ?><?= $s['inicio'] || $s['fim'] ? '<br>' . data_br($s['inicio']) . ' a ' . data_br($s['fim']) : '' ?></td>
        <td><?php if ($s['vigente']): ?><span class="selo empresas-alerta empresas-alerta--socio">vigente</span><?php else: ?><?= e((string)$s['status']) ?><?php endif; ?></td>
        <td><?= e((string)$s['motivo']) ?><br><span class="apoio"><?= Contratacoes::processoHtml($s['processo'], '') ?></span></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php if ($e['contratos']): ?>
<?php if ($e['pistas']): ?>
<section aria-labelledby="empresa-pistas"><h2 id="empresa-pistas">Pistas de CNPJ pelo processo </h2>
  <p class="apoio">Fornecedores registrados no SIGA no mesmo processo. Não confirma que seja esta empresa: o processo pode ter vários fornecedores. Quanto mais processos desta empresa trazem o mesmo CNPJ, mais forte a pista. Confira o contrato no SEI.</p>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Pistas de CNPJ, tabela com rolagem horizontal">
  <table class="tabela-atos"><caption class="oculto-visualmente">Fornecedores do SIGA nos processos desta empresa.</caption>
    <thead><tr><th scope="col">Fornecedor no SIGA</th><th scope="col">CNPJ</th><th scope="col">Em quantos processos desta empresa</th><th scope="col">Processos</th></tr></thead>
    <tbody>
<?php foreach ($e['pistas'] as $p): ?>
      <tr><td><?= e($p['fornecedor']) ?></td><td><?= e(Empresas::cnpjFormatado($p['cnpj'])) ?></td><td><?= $p['n'] ?> de <?= $p['de'] ?></td>
        <td><?= implode('<br>', array_map(static fn($pr) => Contratacoes::processoHtml($pr), array_slice($p['processos'], 0, 3))) ?><?= $p['n'] > 3 ? '<br>e mais ' . ($p['n'] - 3) : '' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<section aria-labelledby="empresa-contratos"><h2 id="empresa-contratos">Contratos e atas <span class="apoio">(<?= count($e['contratos']) ?>)</span></h2>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Contratos da empresa, tabela com rolagem horizontal">
  <table class="tabela-atos contratacoes-tabela"><caption class="oculto-visualmente">Contratos e atas desta empresa, com o último instrumento publicado.</caption>
    <thead><tr><th scope="col">Instrumento</th><th scope="col">Objeto</th><th scope="col">Vigência lida</th><th scope="col">Último valor publicado</th><th scope="col">Publicações</th></tr></thead>
    <tbody>
<?php foreach ($e['contratos'] as $c): ?>
      <tr><td><strong><?= e(($c['tipo'] === 'ata' ? 'Ata ' : 'Contrato ') . ($c['numero'] ?: 'sem número lido')) ?></strong>
          <p class="apoio"><?= e($nomeEntidade($c['entidade'])) ?></p><p class="contratacoes-processo"><?= Contratacoes::processoHtml($c['processo']) ?></p></td>
        <td><p class="contratacoes-objeto"><?= e($c['objeto'] ?: 'Objeto não lido no extrato') ?></p></td>
        <td><span class="selo"><?= e(Contratacoes::SITUACOES[$c['situacao']]) ?></span><?php if ($c['fim']): ?><p><strong><?= data_br($c['fim']) ?></strong></p><?php endif; ?></td>
        <td><p class="contratacoes-valor"><?= e($c['ultimo']['valor'] ?: 'Valor não lido') ?></p><p class="apoio">Não é saldo nem soma dos aditivos.</p></td>
        <td><a href="/ato/<?= e(rawurlencode($c['ultimo']['ato_id'])) ?>">Ver último instrumento</a>
          <p class="apoio"><?= count($c['historico']) ?> <?= count($c['historico']) === 1 ? 'publicação' : 'publicações' ?></p></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php if ($e['cnpj']): $ltp = Empresas::linhaDoTempo(substr((string)$e['cnpj'], 0, 8), false, $e['contratos'], $e['licitacoes'], $e['sancoes']);
    $ltp = array_values(array_filter($ltp, static fn($i) => !in_array($i['tipo'], ['contrato', 'licitacao', 'sancao'], true)));
    if ($ltp): ?>
<section aria-labelledby="empresa-cadastral"><h2 id="empresa-cadastral">Linha do tempo cadastral <span class="apoio">(<?= count($ltp) ?>)</span></h2>
  <p class="apoio">Mudanças no quadro societário aparecem sem nome; vínculo detectado é indício para verificação.</p>
<?php $lt = $ltp; $compacto = false; require __DIR__ . '/_linha_tempo.php'; ?>
</section>
<?php endif; endif; ?>
<?php if ($e['cnpj']): $dcp = Empresas::doacoes(substr((string)$e['cnpj'], 0, 8), false)['publico'] ?? [];
    if ($dcp): ?>
<section aria-labelledby="empresa-doacoes"><h2 id="empresa-doacoes">Doações eleitorais</h2>
  <p class="apoio">Cruzamento automático com os dados abertos do TSE; indício para verificação, não prova. Detalhes só para a fiscalização.</p>
  <ul class="lista"><?php foreach ($dcp as $fr): ?><li><?= e($fr) ?></li><?php endforeach; ?></ul>
</section>
<?php endif; endif; ?>
<section aria-labelledby="empresa-tempo"><h2 id="empresa-tempo">Linha do tempo <span class="apoio">(<?= count($e['eventos']) ?> publicações)</span></h2>
  <ol class="quadro empresas-tempo">
<?php foreach ($e['eventos'] as $ev): ?>
    <li><time datetime="<?= e($ev['data']) ?>"><?= data_br($ev['data']) ?></time>
      <span class="selo selo--neutro"><?= e($ev['tipo']) ?></span>
      <a href="/ato/<?= e(rawurlencode($ev['ato_id'])) ?>"><?= e(mb_strimwidth($ev['titulo'] ?? '', 0, 160, '…')) ?></a>
      <span class="apoio"><abbr title="<?= e(Empresas::rotuloOrgao($ev['entidade'])) ?>"><?= e(Empresas::sigla($ev['entidade'])) ?></abbr></span></li>
<?php endforeach; ?>
  </ol>
</section>
<details class="ressalva prosa contratacoes-metodo"><summary>De onde vêm estes dados</summary>
  <p>Tudo aqui foi lido automaticamente das publicações do Diário Oficial carregadas no portal (SECTI e vinculadas e, desde 25/11/2026, as demais pastas do governo). A falta de uma publicação aqui não prova que ela não exista. Cada linha leva à matéria e ao PDF de origem, que não tem valor legal: a publicação oficial é a do IOERJ.</p>
  <p>O valor mostrado é o do instrumento publicado, sem somar aditivos. Vigência, quando lida, é a do último instrumento que trouxe prazo.</p>
</details>
<?php $conteudo = ob_get_clean(); $titulo = $e['nome']; $larga = true; require __DIR__ . '/layout.php'; ?>
