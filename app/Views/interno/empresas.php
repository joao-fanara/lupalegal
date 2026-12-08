<?php
/**
 * ÁREA RESTRITA. Vínculos entre contratadas com o detalhe que a página pública não mostra: nome do sócio,
 * CPF mascarado como a Receita publica, qualificação em cada empresa e o contato em comum.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
$d = Empresas::vinculosInterno($_GET);
$f = $d['f'];
$link = static fn(array $m): string => '/interno/?' . http_build_query(array_filter(['p' => 'empresas', 'recorte' => $f['recorte'],
    'tipo' => $f['tipo'], 'orgao' => $f['orgao'] ? '1' : '', 'sucessao' => $f['sucessao'] ? '1' : '', 'q' => $f['q']] + $m, static fn($v) => $v !== '' && $v !== null));
?>
<header class="cabeca"><h1>Empresas e vínculos</h1>
  <p class="apoio">Pares de contratadas com vínculo detectado na base aberta da Receita<?= $d['edicao'] ? ' (edição ' . e($d['edicao']) . ')' : '' ?>, com o que explica cada um. <strong>Uso interno:</strong> tem nome de pessoa e CPF mascarado. Vínculo é indício para verificação, não prova de irregularidade. A página pública mostra só "vínculo detectado".</p>
</header>
<form class="quadro quadro--filtros contratacoes-filtros" action="/interno/" method="get">
  <input type="hidden" name="p" value="empresas">
  <p class="campo contratacoes-busca"><label for="vi-q">Empresa, CNPJ, sócio ou endereço</label>
    <input id="vi-q" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="200"></p>
  <p class="campo"><label for="vi-recorte">Recorte</label><select id="vi-recorte" name="recorte">
    <option value="secti">Ao menos uma contrata com a SECTI ou vinculadas</option>
    <option value="governo"<?= $f['recorte'] === 'governo' ? ' selected' : '' ?>>Todo o governo</option></select></p>
  <p class="campo"><label for="vi-tipo">Tipo de vínculo</label><select id="vi-tipo" name="tipo">
    <option value="">Todos</option>
<?php foreach (Empresas::VINCULOS as $k => $nome): ?>
    <option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e(ucfirst($nome)) ?></option>
<?php endforeach; ?></select></p>
  <p class="campo"><label><input type="checkbox" name="orgao" value="1"<?= $f['orgao'] ? ' checked' : '' ?>> Só as que contratam com o mesmo órgão</label></p>
  <p class="campo"><label><input type="checkbox" name="sucessao" value="1"<?= $f['sucessao'] ? ' checked' : '' ?>> Só possível sucessão (CNPJ novo, mesmos donos)</label></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Aplicar filtros</button>
    <a href="/interno/?p=empresas">Limpar filtros</a>
    <a href="<?= e($link(['csv' => '1'])) ?>">Baixar CSV (<?= $d['total'] ?> pares)</a></div>
</form>
<section aria-labelledby="vi-lista"><h2 id="vi-lista">Pares <span class="apoio">(<?= $d['total'] ?>)</span></h2>
<?php if (!$d['total']): ?>
  <div class="quadro vazio"><p>Nenhum par com esses filtros.</p><p class="apoio">Se a lista inteira está vazia, os vínculos ainda não foram gravados (tools/doerj_vinculos.py).</p></div>
<?php else: ?>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Pares com vínculo, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Pares de contratadas com vínculo, os societários primeiro.</caption>
    <thead><tr><th scope="col">Empresas</th><th scope="col">Vínculo</th><th scope="col">Detalhe</th><th scope="col">Órgãos em comum</th></tr></thead>
    <tbody>
<?php foreach ($d['itens'] as $i): ?>
      <tr><td><?php foreach (['a', 'b'] as $lado): $x = $i[$lado]; ?>
          <p><a href="<?= e(Empresas::endereco(['cnpj' => $x['cnpj'], 'nome_normalizado' => ''])) ?>"><strong><?= e($x['nome']) ?></strong></a><br><span class="apoio"><?= e(Empresas::cnpjFormatado($x['cnpj'])) ?></span></p>
<?php endforeach; ?></td>
        <td><?php foreach ($i['tipos'] as $t): ?><span class="selo empresas-alerta<?= in_array($t, ['socio', 'sociedade'], true) ? ' empresas-alerta--socio' : '' ?>"><?= e(Empresas::VINCULOS[$t] ?? $t) ?></span> <?php endforeach; ?></td>
        <td><?php if ($i['sucessao']): $su = $i['sucessao']; ?><div class="empresas-sucessao"><strong>Possível sucessão:</strong> <?= e($su['antecessora']) ?> → <?= e($su['sucessora']) ?><ul><?php foreach ($su['motivos'] as $mo): ?><li><?= e($mo) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
          <?php if ($i['detalhes']): ?><ul class="empresas-detalhe"><?php foreach ($i['detalhes'] as $det): ?><li><?= e($det['detalhe']) ?></li><?php endforeach; ?></ul><?php else: ?><span class="apoio">sem detalhe gravado</span><?php endif; ?></td>
        <td><?= $i['comuns'] ? e(implode(', ', array_map([Empresas::class, 'sigla'], $i['comuns']))) : '<span class="apoio">nenhum</span>' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php if ($d['paginas'] > 1): ?>
  <nav class="contratacoes-paginacao" aria-label="Páginas">
<?php if ($d['pagina'] > 1): ?><a class="botao-leve" href="<?= e($link(['pagina' => $d['pagina'] - 1])) ?>">Anterior</a><?php endif; ?>
    <span>Página <?= $d['pagina'] ?> de <?= $d['paginas'] ?></span>
<?php if ($d['pagina'] < $d['paginas']): ?><a class="botao-leve" href="<?= e($link(['pagina' => $d['pagina'] + 1])) ?>">Próxima</a><?php endif; ?>
  </nav>
<?php endif; ?>
<?php endif; ?>
</section>
<details class="ressalva prosa"><summary>Como os vínculos são calculados</summary>
  <p>Sócio em comum: mesma pessoa no quadro societário das duas empresas (nome e CPF mascarado iguais; o CPF mascarado mostra só 6 dos 11 dígitos, então homônimos com a mesma máscara são possíveis). Ligação societária: uma contratada consta como sócia da outra. Endereço, telefone ou e-mail: igual em algum estabelecimento das duas, desde que não se repita em mais de 10 empresas da base inteira (contabilidade, coworking).</p>
  <p>Possível sucessão: duas contratadas ligadas por sócio, sociedade ou endereço, em que a mais nova (pela abertura do CNPJ) começa a aparecer no Diário no máximo um ano antes de a antiga deixar de aparecer e continua depois dela. Reforçam o indício: a antiga baixada ou inapta, a nova aberta depois da última publicação da antiga e o mesmo CNAE. Reorganização societária legítima (incorporação, cisão) produz o mesmo desenho.</p>
  <p>Só entram empresas que aparecem nos contratos ou licitações lidos do Diário com CNPJ identificado. A base da Receita mostra o quadro de hoje, não o da data do contrato.</p>
</details>
<?php
$conteudo = ob_get_clean();
$titulo = 'Empresas e vínculos';
$larga = true;
require dirname(__DIR__) . '/layout.php';
