<?php
declare(strict_types=1);
ob_start();
// $secti e $base vêm da rota (public/index.php): /empresas (governo inteiro) ou /transparencia/secti/empresas (SECTI e vinculadas).
$secti ??= false;
$base ??= $secti ? Acervo::SECAO_SECTI . '/empresas' : '/empresas';
$rota = $base;
$pref = $secti ? Acervo::SECAO_SECTI : '';
$f = Empresas::filtros($_GET, $secti);
$dados = Empresas::lista($f, new DateTimeImmutable('today'));
$link = static fn(array $m): string => $rota . '?' . http_build_query(array_filter(array_merge($f, ['pagina' => 1], $m), static fn($v) => $v !== '' && $v !== 0));
$r = $dados['resumo'];
$comVinculo = Empresas::raizesComVinculo();
$sancionadas = Empresas::raizesSancionadas();
$proc = $f['processo'] !== '' ? Empresas::porProcesso($f['processo']) : null;
$ativos = count(array_filter(array_intersect_key($f, array_flip(['q', 'processo', 'relacao', 'cnpj'])), static fn($v) => $v !== '')) + (int)(bool)$f['ano'];
?>
<header class="cabeca"><h1>Empresas</h1>
  <p class="apoio">Empresas nomeadas nos contratos, atas e licitações publicados no Diário. Cada empresa reúne tudo o que foi lido sobre ela; o CNPJ vem da publicação ou, quando ela não traz, da base aberta da Receita.</p>
  <p class="contratacoes-atalhos"><a href="<?= e($pref . '/contratos?' . http_build_query(['recorte' => $f['recorte']])) ?>">Consultar contratos</a> <a href="<?= e($pref . '/licitacoes?' . http_build_query(['recorte' => $f['recorte']])) ?>">Consultar licitações</a></p>
</header>
<details class="recolhe-filtros" open>
  <summary class="botao-leve"><svg class="icone" aria-hidden="true" focusable="false"><use href="#i-filtro"/></svg>Filtros<?php if ($ativos): ?> <span class="contador"><?= $ativos ?> <span class="oculto-visualmente">ativos</span></span><?php endif; ?></summary>
<form class="quadro quadro--filtros contratacoes-filtros" action="<?= e($rota) ?>" method="get">
  <p class="campo contratacoes-busca"><label for="empresas-q">Nome ou CNPJ da empresa</label>
    <input id="empresas-q" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="200" placeholder="Ex.: 29.962.016/0001-67 ou parte do nome"></p>
  <p class="campo"><label for="empresas-processo">Processo (SEI ou outro)</label>
    <input id="empresas-processo" type="search" name="processo" value="<?= e($f['processo']) ?>" maxlength="60" placeholder="Ex.: SEI-260001/000001/2024"></p>
  <p class="campo"><label for="empresas-entidade">Órgão contratante</label>
    <select id="empresas-entidade" name="recorte" data-aplica>
<?php foreach (Contratacoes::opcoesRecorte($secti) as $grupo => $opcoes): if (!$opcoes) { continue; } ?>
      <optgroup label="<?= e($grupo) ?>">
<?php foreach ($opcoes as $k => $nome): ?>
        <option value="<?= e($k) ?>"<?= $f['recorte'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
      </optgroup>
<?php endforeach; ?>
    </select></p>
  <p class="campo"><label for="empresas-relacao">Relação</label><select id="empresas-relacao" name="relacao" data-aplica>
    <option value="">Contratos e licitações</option>
<?php foreach (Empresas::RELACOES as $k => $nome): ?>
    <option value="<?= e($k) ?>"<?= $f['relacao'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></select></p>
  <p class="campo"><label for="empresas-cnpj">CNPJ</label><select id="empresas-cnpj" name="cnpj" data-aplica>
    <option value="">Com e sem CNPJ</option>
    <option value="com"<?= $f['cnpj'] === 'com' ? ' selected' : '' ?>>Com CNPJ</option>
    <option value="sem"<?= $f['cnpj'] === 'sem' ? ' selected' : '' ?>>Sem CNPJ</option></select></p>
  <p class="campo"><label for="empresas-ano">Ano de publicação</label>
    <input id="empresas-ano" type="number" name="ano" min="2008" max="<?= (int)date('Y') ?>" value="<?= $f['ano'] ?: '' ?>" placeholder="Todos"></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Aplicar filtros</button>
    <a href="<?= e($rota) ?>">Limpar filtros</a></div>
</form>
</details>
<?php if ($proc): ?>
<section class="quadro empresas-processo" aria-labelledby="empresas-processo-titulo">
<?php if ($proc['curto']): ?>
  <h2 id="empresas-processo-titulo">Empresas no processo</h2>
  <p>Informe o número completo do processo.</p>
<?php else: ?>
  <h2 id="empresas-processo-titulo">Empresas no processo <?= e($proc['numero']) ?></h2>
  <p class="contratacoes-processo"><?= Contratacoes::processoHtml($proc['numero']) ?></p>
<?php if (!$proc['diario'] && !$proc['siga']): ?>
  <p>Nenhuma empresa encontrada neste processo no Diário nem no SIGA. Pesquise o número no SEI pelo link acima.</p>
<?php else: ?>
  <h3>No Diário <span class="apoio">(<?= count($proc['diario']) ?>)</span></h3>
<?php if ($proc['diario']): ?>
  <ul class="empresas-processo-lista">
<?php foreach ($proc['diario'] as $x): ?>
    <li><a href="<?= e(Empresas::endereco($x)) ?>"><strong><?= e($x['nome']) ?></strong></a>
      <span class="apoio"><?= $x['cnpj'] ? e(Empresas::cnpjFormatado($x['cnpj'])) : 'sem CNPJ' ?>; <?= e(implode(', ', $x['papeis'])) ?>; <a href="<?= e('/ato/' . $x['ato_id']) ?>">publicado em <?= e(data_br($x['data_pub'])) ?></a></span></li>
<?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="apoio">Nenhuma empresa com este processo nas publicações do Diário.</p>
<?php endif; ?>
  <h3>No SIGA <span class="apoio">(<?= count($proc['siga']) ?>)</span></h3>
<?php if ($proc['siga']): ?>
  <ul class="empresas-processo-lista">
<?php foreach ($proc['siga'] as $s): ?>
    <li><?php if ($s['ficha']): ?><a href="/empresas/<?= e($s['cnpj']) ?>"><strong><?= e($s['fornecedor']) ?></strong></a><?php else: ?><strong><?= e($s['fornecedor']) ?></strong><?php endif; ?>
      <span class="apoio"><?= e(Empresas::cnpjFormatado($s['cnpj'])) ?></span></li>
<?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="apoio">Nenhum fornecedor com CNPJ neste processo no SIGA.</p>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</section>
<?php endif; ?>
<div class="numeros-prazo contratacoes-numeros">
  <div class="numero-prazo"><strong><?= $r['empresas'] ?></strong><span>empresas neste recorte</span></div>
  <a class="numero-prazo" href="<?= e($link(['cnpj' => $f['cnpj'] === 'com' ? '' : 'com'])) ?>"<?= $f['cnpj'] === 'com' ? ' aria-current="true"' : '' ?>><strong><?= $r['com_cnpj'] ?></strong><span>com CNPJ identificado</span></a>
  <div class="numero-prazo"><strong><?= $r['contratos'] ?></strong><span>contratos e atas</span></div>
  <div class="numero-prazo"><strong><?= $r['licitacoes'] ?></strong><span>publicações de licitação com empresa</span></div>
</div>
<?php if ($r['contratos']): ?>
<p class="quadro empresas-concentracao"><strong><?= number_format(100 * $r['top5'] / $r['contratos'], 0, ',', '.') ?>%</strong>
  dos <?= $r['contratos'] ?> contratos e atas deste recorte estão com as 5 empresas com mais contratos.</p>
<?php endif; ?>
<?php if ($dados['ranking']): $max = $dados['ranking'][0]['n_contratos']; $mapa = count($dados['mapa']['colunas']) >= 2; ?>
<div class="empresas-graficos">
<?php if (!$mapa): ?>
<figure class="quadro empresas-figura">
  <figcaption><strong>Empresas com mais contratos</strong> <span class="apoio">As empresas com mais contratos e atas com o Estado neste recorte; aditivos não contam à parte.</span></figcaption>
  <ol class="empresas-barras">
<?php foreach ($dados['ranking'] as $e): $n = $e['n_contratos']; ?>
    <li><a href="<?= e(Empresas::endereco($e)) ?>"><?= e($e['nome']) ?></a>
      <span class="empresas-barra <?= classe_passo('fatia-', 100 * $n / $max) ?>"><span class="oculto-visualmente">: </span><?= $n ?></span></li>
<?php endforeach; ?>
  </ol>
</figure>
<?php else: ?>
<figure class="quadro empresas-figura">
  <figcaption><strong>Empresas e órgãos contratantes</strong> <span class="apoio">Quantos contratos e atas as 10 empresas com mais contratos têm com cada órgão, e o total de cada uma; cor mais forte, mais contratos.</span></figcaption>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Mapa de calor empresa por órgão, com rolagem horizontal">
  <table class="empresas-mapa" data-cartoes="nao"><caption class="oculto-visualmente">Contratos e atas das 10 empresas que mais contratam, por órgão contratante, com o total.</caption>
    <thead><tr><th scope="col">Empresa</th><?php foreach ($dados['mapa']['colunas'] as $ent): ?><th scope="col"><abbr title="<?= e(Empresas::rotuloOrgao($ent)) ?>"><?= e(Empresas::sigla($ent)) ?></abbr></th><?php endforeach; ?><th scope="col">Total</th></tr></thead>
    <tbody>
<?php $topo = max(1, ...array_map(static fn($e) => max(array_map(static fn($x) => $x['contratos'] ?? 0, $e['entidades']) ?: [0]), $dados['mapa']['linhas']));
foreach ($dados['mapa']['linhas'] as $e): ?>
      <tr><th scope="row"><a href="<?= e(Empresas::endereco($e)) ?>"><?= e($e['nome']) ?></a></th>
<?php foreach ($dados['mapa']['colunas'] as $ent): $n = $e['entidades'][$ent]['contratos'] ?? 0; ?>
        <td class="<?= $n ? classe_passo('calor-', 10 + 50 * $n / $topo) : 'calor-0 empresas-mapa--zero' ?>"><?= $n ?: '·' ?></td>
<?php endforeach; ?>
        <td><strong><?= (int)$e['n_contratos'] ?></strong></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</figure>
<?php endif; ?>
</div>
<?php endif; ?>
<section aria-labelledby="empresas-lista"><h2 id="empresas-lista">Empresas <span class="apoio">(<?= $dados['total'] ?>)</span></h2>
<?php if (!$dados['total']): ?>
  <div class="quadro vazio"><p>Nenhuma empresa corresponde aos filtros.</p><p class="apoio">Tente outro órgão ou ano. A empresa pode estar num extrato que a leitura automática não separou.</p><a href="<?= e($rota) ?>">Limpar filtros</a></div>
<?php else: ?>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Empresas, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Empresas ordenadas pelo número de contratos e atas.</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">CNPJ</th><th scope="col">Contratos e atas</th><th scope="col">Licitações</th><th scope="col">Órgãos</th><th scope="col">Última publicação</th></tr></thead>
    <tbody>
<?php foreach ($dados['itens'] as $e): ?>
      <tr><td class="doerj-linha-titulo"><a href="<?= e(Empresas::endereco($e)) ?>"><strong><?= e($e['nome']) ?></strong></a>
<?php if ($e['cnpj'] && isset($sancionadas[substr($e['cnpj'], 0, 8)])): ?> <span class="selo empresas-alerta empresas-alerta--socio">sanção vigente</span><?php endif; ?>
<?php if ($e['cnpj'] && isset($comVinculo[substr($e['cnpj'], 0, 8)])): ?> <span class="selo empresas-alerta">vínculo detectado</span><?php endif; ?>
<?php if (count($e['nomes']) > 1): ?><p class="apoio">Também escrita de <?= count($e['nomes']) - 1 ?> outro<?= count($e['nomes']) > 2 ? 's' : '' ?> modo<?= count($e['nomes']) > 2 ? 's' : '' ?></p><?php endif; ?></td>
        <td class="empresas-cnpj"><?php if ($e['cnpj']): ?><?= e(Empresas::cnpjFormatado($e['cnpj'])) ?>
          <p class="apoio"><?= ['texto' => 'da publicação', 'aproximada' => 'nome aproximado: confira', 'confirmada' => 'nome aproximado, confirmado', 'siga' => 'do Portal de Compras (SIGA)'][$e['origem']] ?? 'pela razão social' ?></p><?php else: ?><span class="selo selo--fraco">sem CNPJ</span><?php endif; ?></td>
        <td><?= $e['n_contratos'] ?></td>
        <td><?= $e['n_licitacoes'] ?></td>
        <td><?= e(implode(', ', array_map([Empresas::class, 'sigla'], array_slice(array_keys($e['entidades']), 0, 3)))) ?><?= count($e['entidades']) > 3 ? ' e mais ' . (count($e['entidades']) - 3) : '' ?></td>
        <td><time datetime="<?= e($e['ultima']) ?>"><?= data_br($e['ultima']) ?></time></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; require __DIR__ . '/_contratacoes_paginacao.php'; ?>
</section>
<details class="ressalva prosa contratacoes-metodo"><summary>Como estes dados foram lidos</summary>
  <p>O nome da empresa é lido do campo PARTES dos extratos de contrato e das frases "em favor da empresa", "contratação da empresa" das publicações de licitação. Leitura automática: um nome pode sair cortado, e a mesma empresa escrita de jeitos diferentes só se junta quando as duas formas chegam ao mesmo CNPJ.</p>
  <p>O CNPJ vale só com os dígitos verificadores certos. Quando a publicação não traz o número, ele é procurado pela razão social exata na base aberta da Receita, e só é aceito se houver uma única empresa com esse nome (ou uma única ativa). Nesses casos a ficha diz "pela razão social": confira antes de usar.</p>
  <p><?= $secti ? 'Esta página mostra a SECTI e as vinculadas por padrão; o governo inteiro está em <a href="/empresas">Empresas</a>.' : 'O padrão é o governo inteiro; cada pasta e a SECTI e as vinculadas usam a mesma leitura, e a pasta é a que encabeça a matéria no Diário.' ?> As siglas do mapa são abreviações deste portal, com o nome completo ao passar o mouse.</p>
  <p>Contagem de contratos como em <a href="<?= e($pref) ?>/contratos">Contratos</a>: um contrato e seus aditivos contam uma vez. Os números não somam valores; o Diário publica o valor de cada instrumento, não o que foi pago.</p>
</details>
<script src="<?= e(ativo('/assets/js/busca.js')) ?>" defer></script>
<?php $conteudo = ob_get_clean(); $titulo = 'Empresas'; $larga = true; require __DIR__ . '/layout.php'; ?>
