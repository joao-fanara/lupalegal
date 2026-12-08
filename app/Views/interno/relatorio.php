<?php
/**
 * ÁREA RESTRITA. Relatório consolidado para a corregedoria, para imprimir ou salvar em PDF pelo navegador.
 * Tem nome de sócio e CPF mascarado (detalhe dos vínculos): não sai da área interna.
 *
 * @var array $paineis
 * @var string $painel
 * @var string $quem
 */
declare(strict_types=1);
ob_start();
$agora = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
$r = Empresas::relatorio($_GET, new DateTimeImmutable('today'));
$base = 'https://' . preg_replace('/[^a-z0-9.:-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'doerj.rio'));
$sigla = [Empresas::class, 'sigla'];
?>
<div class="nao-imprime">
<header class="cabeca"><h1>Relatório para a Corregedoria</h1>
  <p class="apoio">Consolida, para um conjunto de contratadas, o que o Diário publicou (contratos, aditivos, licitações), o cadastro na Receita, os alertas e os vínculos entre elas com o detalhe da área restrita. Escolha o conjunto; depois use Imprimir (Ctrl+P) e "Salvar como PDF".</p>
</header>
<div class="relatorio-formularios">
  <form class="quadro quadro--filtros" action="/interno/" method="get"><input type="hidden" name="p" value="relatorio"><input type="hidden" name="modo" value="nome">
    <p class="campo"><label for="rel-nome"><strong>Nome citado na denúncia</strong></label>
      <input id="rel-nome" name="nome" minlength="4" maxlength="200" value="<?= e(($_GET['modo'] ?? '') === 'nome' ? (string)($_GET['nome'] ?? '') : '') ?>" placeholder="Parte do nome, antigo ou atual" required></p>
    <p class="apoio">Procura em todos os nomes com que a empresa aparece no Diário e na razão social de hoje, e junta as contratadas ligadas a ela.</p>
    <button type="submit" class="botao-leve">Gerar relatório</button></form>
  <form class="quadro quadro--filtros" action="/interno/" method="get"><input type="hidden" name="p" value="relatorio"><input type="hidden" name="modo" value="grupo">
    <p class="campo"><label for="rel-cnpj"><strong>Grupo de empresas ligadas</strong> — CNPJ de partida</label>
      <input id="rel-cnpj" name="cnpj" inputmode="numeric" maxlength="20" value="<?= e(($_GET['modo'] ?? '') === 'grupo' ? (string)($_GET['cnpj'] ?? '') : '') ?>" placeholder="00.000.000/0000-00" required></p>
    <p class="apoio">Entra a empresa e todas as contratadas ligadas a ela por sócio, sociedade, endereço, telefone ou e-mail, em cadeia.</p>
    <button type="submit" class="botao-leve">Gerar relatório</button></form>
  <form class="quadro quadro--filtros" action="/interno/" method="get"><input type="hidden" name="p" value="relatorio"><input type="hidden" name="modo" value="lista">
    <p class="campo"><label for="rel-lista"><strong>Lista de CNPJs</strong> — um por linha</label>
      <textarea id="rel-lista" name="cnpjs" rows="4" maxlength="4000" required><?= e(($_GET['modo'] ?? '') === 'lista' ? (string)($_GET['cnpjs'] ?? '') : '') ?></textarea></p>
    <button type="submit" class="botao-leve">Gerar relatório</button></form>
  <form class="quadro quadro--filtros" action="/interno/" method="get"><input type="hidden" name="p" value="relatorio"><input type="hidden" name="modo" value="orgao">
    <p class="campo"><label for="rel-orgao"><strong>Órgão contratante</strong></label>
      <select id="rel-orgao" name="orgao" required>
        <optgroup label="SECTI e vinculadas">
<?php foreach (Acervo::ENTIDADES as $k => $nome): if ($k === 'varias') { continue; } ?>
          <option value="<?= e($k) ?>"<?= ($_GET['orgao'] ?? '') === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></optgroup>
        <optgroup label="Outras pastas">
<?php foreach (Empresas::pastas() as $pasta): $v = 'pasta:' . $pasta['slug']; ?>
          <option value="<?= e($v) ?>"<?= ($_GET['orgao'] ?? '') === $v ? ' selected' : '' ?>><?= e($pasta['nome']) ?></option>
<?php endforeach; ?></optgroup>
      </select></p>
    <p class="apoio">Entram as contratadas do órgão que têm vínculo com outra contratada do mesmo órgão ou situação irregular na Receita.</p>
    <button type="submit" class="botao-leve">Gerar relatório</button></form>
</div>
</div>
<?php if ($r === null): ?>
<?php if (!empty($_GET['modo'])): ?><div class="quadro vazio"><p>Pedido inválido. Confira o CNPJ ou o órgão.</p></div><?php endif; ?>
<?php elseif (!$r['fichas']): ?>
<div class="quadro vazio"><p>Nenhuma contratada encontrada para este pedido.</p><p class="apoio"><?= e($r['descricao']) ?>. Só entram empresas com CNPJ identificado nos contratos e licitações lidos do Diário.</p></div>
<?php else: ?>
<article class="relatorio">
  <header class="relatorio-cabeca">
    <p class="relatorio-rotulo">Uso interno · contém dados pessoais (nome de sócio e CPF mascarado)</p>
    <h1>Relatório de contratadas para a Corregedoria</h1>
    <p><strong>Conjunto:</strong> <?= e($r['descricao']) ?>.</p>
    <p class="apoio">Gerado em <?= e($agora->format('d/m/Y \à\s H:i')) ?> por <?= e($quem) ?>, no Portal de Normas DOERJ. Base da Receita: edição <?= e((string)($r['edicao'] ?: 'não carregada')) ?>.
<?php if ($r['total'] > count($r['fichas'])): ?> <strong>O conjunto tem <?= $r['total'] ?> empresas; o relatório traz as <?= count($r['fichas']) ?> primeiras.</strong><?php endif; ?></p>
  </header>

  <section aria-labelledby="rel-resumo"><h2 id="rel-resumo">1. Resumo</h2>
    <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><tbody>
      <tr><th scope="row">Empresas</th><td><?= count($r['fichas']) ?></td></tr>
      <tr><th scope="row">Contratos e atas (aditivos não contam à parte)</th><td><?= $r['resumo']['contratos'] ?></td></tr>
      <tr><th scope="row">Publicações de licitação</th><td><?= $r['resumo']['licitacoes'] ?></td></tr>
      <tr><th scope="row">Pares com vínculo dentro do conjunto</th><td><?= count($r['vinculos']) ?></td></tr>
      <tr><th scope="row">Empresas com troca de nome (mesmo CNPJ)</th><td><?= $r['resumo']['trocas'] ?></td></tr>
      <tr><th scope="row">Possíveis sucessões (CNPJ novo, mesmos donos)</th><td><?= $r['resumo']['sucessoes'] ?></td></tr>
      <tr><th scope="row">Alertas</th><td><?= $r['resumo']['alertas'] ?></td></tr>
    </tbody></table></div>
    <h3>Órgãos contratantes</h3>
    <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><thead><tr><th scope="col">Órgão</th><th scope="col">Empresas do conjunto</th><th scope="col">Contratos e atas</th><th scope="col">Licitações</th></tr></thead><tbody>
<?php foreach ($r['orgaos'] as $o => $n): ?>
      <tr><th scope="row"><?= e(Empresas::rotuloOrgao($o)) ?></th><td><?= $n['empresas'] ?></td><td><?= $n['contratos'] ?></td><td><?= $n['licitacoes'] ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
  </section>

  <section aria-labelledby="rel-sinais"><h2 id="rel-sinais">2. Sinais de troca de nome ou de sucessão</h2>
<?php $trocas = array_filter($r['fichas'], static fn($f) => $f['troca_nome']); $sucessoes = array_filter($r['vinculos'], static fn($v) => $v['sucessao']); ?>
<?php if (!$trocas && !$sucessoes): ?><p>Nenhum sinal de troca de nome nem de sucessão no conjunto.</p><?php endif; ?>
<?php if ($trocas): ?>
    <h3>Mesmo CNPJ, nome trocado</h3>
    <ul>
<?php foreach ($trocas as $f): $tn = $f['troca_nome']; ?>
      <li><strong><?= e(Empresas::cnpjFormatado($f['cnpj'])) ?></strong>:
        <?= e(implode(' → ', array_map(static fn($g) => $g['nome'] . ' (' . data_br($g['primeira']) . ' a ' . data_br($g['ultima']) . ')', $tn['diario']))) ?><?= $tn['diario'] && $tn['receita'] ? '; ' : '' ?><?= $tn['receita'] ? 'hoje na Receita: ' . e($tn['receita']) : '' ?>.</li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($sucessoes): ?>
    <h3>CNPJ novo, mesmos donos ou mesmo endereço (possível sucessão)</h3>
<?php foreach ($sucessoes as $v): $su = $v['sucessao']; ?>
    <div class="empresas-sucessao"><strong><?= e($su['antecessora']) ?> → <?= e($su['sucessora']) ?></strong><ul><?php foreach ($su['motivos'] as $mo): ?><li><?= e($mo) ?></li><?php endforeach; ?></ul></div>
<?php endforeach; ?>
<?php endif; ?>
  </section>

  <section aria-labelledby="rel-vinculos"><h2 id="rel-vinculos">3. Vínculos entre as empresas do conjunto</h2>
<?php if (!$r['vinculos']): ?><p>Nenhum vínculo detectado entre as empresas do conjunto.</p><?php else: ?>
    <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><thead><tr><th scope="col">Empresas</th><th scope="col">Vínculo e o que coincide</th></tr></thead><tbody>
<?php foreach ($r['vinculos'] as $v): ?>
      <tr><td><?= e($v['a']['nome']) ?><br><span class="apoio"><?= e(Empresas::cnpjFormatado($v['a']['cnpj'])) ?></span><br><?= e($v['b']['nome']) ?><br><span class="apoio"><?= e(Empresas::cnpjFormatado($v['b']['cnpj'])) ?></span></td>
        <td><p><?= e(ucfirst(implode('; ', array_map(static fn($t) => Empresas::VINCULOS[$t] ?? $t, $v['tipos'])))) ?></p>
          <?php if ($v['detalhes']): ?><ul class="empresas-detalhe"><?php foreach ($v['detalhes'] as $det): ?><li><?= e($det['detalhe']) ?></li><?php endforeach; ?></ul><?php endif; ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
  </section>

  <section aria-labelledby="rel-empresas"><h2 id="rel-empresas">4. Empresas</h2>
<?php foreach ($r['fichas'] as $n => $f): $cad = $f['cadastro']; ?>
    <section class="relatorio-empresa" aria-labelledby="rel-e<?= $n ?>">
      <h3 id="rel-e<?= $n ?>">4.<?= $n + 1 ?> <?= e($f['nome']) ?></h3>
      <p><strong>CNPJ</strong> <?= e(Empresas::cnpjFormatado($f['cnpj'])) ?> (<?= e(Empresas::ORIGENS[$f['origem']] ?? 'origem não registrada') ?>).
<?php if ($cad): ?> Receita: <?= $cad['abertura'] ? 'aberta em ' . data_br($cad['abertura']) . ', ' : '' ?>situação <?= e(mb_strtolower((string)$cad['situacao'])) ?><?= $cad['uf'] ? ', matriz em ' . e($cad['uf']) : '' ?>.<?php endif; ?>
        Primeira publicação no acervo: <?= data_br($f['primeira']) ?>; última: <?= data_br($f['ultima']) ?>.
        Ficha: <?= e($base . Empresas::endereco($f)) ?></p>
<?php if ($cap = Empresas::capacidadeDaRaiz(substr((string)$f['cnpj'], 0, 8))) { $idCap = 'rel-cap' . $n; require dirname(__DIR__) . '/_capacidade.php'; } ?>
<?php if ($inex = Empresas::inexigibilidades(substr((string)$f['cnpj'], 0, 8))) { $idInex = 'rel-inex' . $n; require dirname(__DIR__) . '/_inexigibilidade.php'; } ?>
<?php if (count($f['nomes']) > 1): ?><p class="apoio">Grafias no Diário: <?= e(implode('; ', $f['nomes'])) ?></p><?php endif; ?>
<?php if ($f['alertas']): ?><p><strong>Alertas:</strong> <?= e(implode('; ', array_column($f['alertas'], 'texto'))) ?>.</p><?php endif; ?>
<?php if ($f['sancoes']): ?>      <p><strong>Sanções (Estado, pelo Portal de Compras/SIGA; e federais, pelo CEIS e CNEP da CGU):</strong></p>
      <ul class="empresas-detalhe"><?php foreach ($f['sancoes'] as $s): ?><li><?= e($s['tipo']) ?><?= $s['vigente'] ? ' (vigente)' : '' ?>, <?= e((string)($s['fonte'] ?? 'Estado (SIGA)')) ?>, <?= e((string)$s['orgao']) ?>, <?= $s['efetivacao'] ? 'aplicada em ' . data_br($s['efetivacao']) : '' ?><?= $s['fim'] ? ', até ' . data_br($s['fim']) : '' ?>. <?= e((string)$s['motivo']) ?> <?= e((string)$s['processo']) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if ($f['contratos']): ?>
      <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>Contratos e atas (<?= count($f['contratos']) ?>)</caption>
        <thead><tr><th scope="col">Instrumento</th><th scope="col">Órgão</th><th scope="col">Objeto</th><th scope="col">Vigência lida</th><th scope="col">Último valor publicado</th><th scope="col">Publicação</th></tr></thead><tbody>
<?php foreach ($f['contratos'] as $c): ?>
        <tr><td><?= e(($c['tipo'] === 'ata' ? 'Ata ' : 'Contrato ') . ($c['numero'] ?: 's/ nº')) ?><br><span class="apoio"><?= Contratacoes::processoHtml($c['processo'], 'processo não lido') ?></span></td>
          <td><?= e($sigla($c['entidade'])) ?></td>
          <td><?= e(mb_strimwidth((string)$c['objeto'], 0, 300, '…') ?: 'não lido') ?></td>
          <td><?= e(Contratacoes::SITUACOES[$c['situacao']]) ?><?= $c['fim'] ? ', ' . data_br($c['fim']) : '' ?></td>
          <td><?= e($c['ultimo']['valor'] ?: 'não lido') ?></td>
          <td><?= data_br($c['ultimo']['data_pub']) ?><br><span class="apoio"><?= e($base . '/ato/' . rawurlencode($c['ultimo']['ato_id'])) ?></span><?= count($c['historico']) > 1 ? '<br><span class="apoio">' . (count($c['historico']) - 1) . ' aditivo(s) ou apostila(s)</span>' : '' ?></td></tr>
<?php endforeach; ?>
      </tbody></table></div>
<?php endif; ?>
<?php if ($f['licitacoes']): ?>
      <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>Publicações de licitação (<?= count($f['licitacoes']) ?>)</caption>
        <thead><tr><th scope="col">Data</th><th scope="col">Fase</th><th scope="col">Órgão</th><th scope="col">Modalidade e número</th><th scope="col">Processo</th><th scope="col">Publicação</th></tr></thead><tbody>
<?php foreach ($f['licitacoes'] as $l): ?>
        <tr><td><?= data_br($l['data_pub']) ?></td><td><?= e(Contratacoes::FASES[$l['fase']] ?? $l['fase']) ?></td><td><?= e($sigla($l['entidade_sistema'])) ?></td>
          <td><?= e(trim((Contratacoes::MODALIDADES[$l['modalidade']] ?? '') . ' ' . ($l['numero_licitacao'] ?? ''))) ?></td><td><?= e((string)$l['processo_licitacao']) ?></td>
          <td class="apoio"><?= e($base . '/ato/' . rawurlencode($l['ato_id'])) ?></td></tr>
<?php endforeach; ?>
      </tbody></table></div>
<?php endif; ?>
<?php $lt = Empresas::linhaDoTempo(substr((string)$f['cnpj'], 0, 8), true, $f['contratos'], $f['licitacoes'], $f['sancoes']);
      $coinc = Empresas::coincidenciasTempo($lt, $cad['natureza'] ?? null); ?>
<?php if ($lt): ?>
      <p><strong>Linha do tempo societária</strong> <span class="apoio">(base da Receita comparada entre edições; coincidência de datas não é prova, confira o contexto)</span></p>
<?php if ($coinc): ?>      <ul class="empresas-detalhe"><?php foreach ($coinc as $c): ?><li><strong><?= e($c['texto']) ?></strong> (<?= e(data_br($c['data'])) ?>)</li><?php endforeach; ?></ul>
<?php endif; ?>
<?php $compacto = true; require __DIR__ . '/../_linha_tempo.php'; ?>
<?php endif; ?>
<?php $dc = Empresas::doacoes(substr((string)$f['cnpj'], 0, 8), true, $cad['natureza'] ?? null, $f['contratos'], (string)$f['nome']); ?>
<?php if (!empty($dc['doacoes'])): ?>
      <p><strong>Doações eleitorais (TSE)</strong> <span class="apoio">(sócios e candidatos pelo nome e 6 dígitos do CPF mascarado; indício para verificação, não prova; fora do score; dado pessoal)</span></p>
<?php $compacto = true; require __DIR__ . '/../_doacoes.php'; ?>
<?php endif; ?>
    </section>
<?php endforeach; ?>
  </section>

  <section aria-labelledby="rel-metodo"><h2 id="rel-metodo">5. Fontes, método e ressalvas</h2>
    <ul>
      <li>Contratos, aditivos e licitações: leitura automática das matérias do Diário Oficial do Estado do Rio de Janeiro (Poder Executivo) carregadas no portal. O PDF do IOERJ consultado não tem valor legal; a publicação oficial é a do IOERJ. A ausência de uma publicação aqui não prova que ela não exista.</li>
      <li>Valor: o publicado em cada instrumento, sem somar aditivos; não é valor pago.</li>
      <li>CNPJ: o escrito na publicação, com dígitos verificadores conferidos, ou o achado pela razão social exata na base aberta da Receita (correspondência única). Confirme o CNPJ antes de qualquer providência.</li>
      <li>Cadastro e vínculos: base aberta do CNPJ da Receita Federal, edição <?= e((string)($r['edicao'] ?: '—')) ?>, que mostra o quadro de hoje, não o da data do contrato. Sócio em comum é a mesma combinação de nome e CPF mascarado (6 de 11 dígitos), e homônimos são possíveis. Endereço, telefone e e-mail repetidos em mais de 10 empresas da base não contam.</li>
      <li>Sanções: extração diária de sanções do Portal de Compras do Estado (SIGA), ligadas pela raiz do CNPJ. Quando a empresa antiga de uma possível sucessão foi sancionada, isso aparece primeiro entre os motivos.</li>
      <li>Troca de nome: o mesmo CNPJ aparece no Diário com nomes que não se parecem (menos da metade das palavras distintivas em comum), ou a razão social de hoje na Receita não se parece com o último nome do Diário. Possível sucessão: CNPJ mais novo, ligado por sócio, sociedade ou endereço, que começa a aparecer no máximo um ano antes de o antigo deixar de aparecer e continua depois dele. Reorganização societária legítima (incorporação, fusão, cisão) produz o mesmo desenho.</li>
      <li><strong>Vínculo e alerta são indícios para verificação, não prova de irregularidade.</strong></li>
    </ul>
  </section>
</article>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Relatório para a Corregedoria';
$larga = true;
require dirname(__DIR__) . '/layout.php';
