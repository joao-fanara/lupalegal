<?php
declare(strict_types=1);
ob_start();
$f = Acordos::filtros($_GET);
$dados = Acordos::consultar($f,new DateTimeImmutable('today'));
$link = static fn(array $m): string => Acervo::SECAO_SECTI . '/acordos?'.http_build_query(array_filter(array_merge($f,['pagina'=>1],$m),static fn($v)=>$v!==''));
?>
<header class="cabeca"><h1>Acordos e convênios</h1>
  <p class="apoio">Convênios, termos de cooperação, acordos e protocolos de intenções firmados pela SECTI e pelas vinculadas, reunidos por instituição parceira. Não inclui convênios de estágio, doações e acordos de não divulgação.</p>
  <p class="contratacoes-atalhos"><a href="<?= e(Acervo::SECAO_SECTI . '/prazos?'.http_build_query(['recorte'=>$f['recorte']])) ?>">Ver vencimentos em Prazos</a> <a href="<?= Acervo::SECAO_SECTI ?>/contratos">Consultar contratos</a></p>
</header>
<?php $ativos = count(array_filter(array_intersect_key($f, array_flip(['q', 'tipo', 'situacao', 'fase', 'modalidade'])), static fn ($v) => $v !== '')); ?>
<details class="recolhe-filtros" open>
  <summary class="botao-leve"><svg class="icone" aria-hidden="true" focusable="false"><use href="#i-filtro"/></svg>Filtros<?php if ($ativos): ?> <span class="contador"><?= $ativos ?> <span class="oculto-visualmente">ativos</span></span><?php endif; ?></summary>
<form class="quadro quadro--filtros contratacoes-filtros" action="<?= Acervo::SECAO_SECTI ?>/acordos" method="get">
  <p class="campo contratacoes-busca"><label for="acordos-q">Parceiro, município, processo ou objeto</label>
    <input id="acordos-q" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="200" placeholder="Ex.: Maricá"></p>
  <p class="campo"><label for="acordos-entidade">Entidade</label><select id="acordos-entidade" name="recorte" data-aplica>
    <option value="sistema"<?= $f['recorte'] === 'sistema' ? ' selected' : '' ?>>SECTI e todas as vinculadas</option>
<?php foreach (Acervo::ENTIDADES as $k=>$nome): if ($k === 'varias') {continue;} ?>
    <option value="<?= e($k) ?>"<?= $f['recorte'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></select></p>
  <p class="campo"><label for="acordos-tipo">Tipo de parceiro</label><select id="acordos-tipo" name="tipo" data-aplica>
    <option value="">Todos</option>
<?php foreach (Acordos::TIPOS as $k=>$nome): ?>
    <option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></select></p>
  <p class="campo"><label for="acordos-ano">Ano de publicação</label>
    <input id="acordos-ano" type="number" name="ano" min="2008" max="<?= (int)date('Y') ?>" value="<?= e((string)$f['ano']) ?>" placeholder="Todos"></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Aplicar filtros</button> <a href="<?= Acervo::SECAO_SECTI ?>/acordos">Limpar filtros</a></div>
</form>
</details>
<div class="numeros-prazo contratacoes-numeros">
  <a class="numero-prazo" href="<?= e($link(['tipo'=>''])) ?>"><strong><?= $dados['resumo']['parceiros'] ?></strong><span>instituições parceiras</span></a>
  <a class="numero-prazo" href="<?= e($link(['tipo'=>$f['tipo']==='municipio'?'':'municipio'])) ?>"<?= $f['tipo']==='municipio'?' aria-current="true"':'' ?>><strong><?= $dados['resumo']['municipios'] ?></strong><span>municípios</span></a>
  <span class="numero-prazo"><strong><?= $dados['resumo']['vigentes'] ?></strong><span>com término futuro lido</span></span>
  <span class="numero-prazo"><strong><?= $dados['resumo']['publicacoes'] ?></strong><span>publicações no Diário</span></span>
</div>
<section aria-labelledby="acordos-lista"><h2 id="acordos-lista">Instituições parceiras <span class="apoio">(<?= $dados['total'] ?>)</span></h2>
<?php if (!$dados['total']): ?>
  <div class="quadro vazio"><p>Nenhum acordo corresponde aos filtros.</p><p class="apoio">A ausência na leitura do acervo não comprova ausência de parceria.</p><a href="<?= Acervo::SECAO_SECTI ?>/acordos">Limpar filtros</a></div>
<?php else: ?>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Acordos por parceiro, tabela com rolagem horizontal">
  <table class="tabela-atos contratacoes-tabela"><caption class="oculto-visualmente">Instituições parceiras e as publicações de cada acordo, da mais recente para a mais antiga.</caption>
    <thead><tr><th scope="col">Parceiro</th><th scope="col">Pela SECTI</th><th scope="col">Instrumentos publicados</th><th scope="col">Término lido</th></tr></thead>
    <tbody>
<?php foreach ($dados['itens'] as $i): ?>
      <tr>
        <td><strong><?= e($i['parceiro']) ?></strong><p class="apoio"><?= e(Acordos::TIPOS[$i['tipo']] ?? $i['tipo']) ?><?= $i['municipio'] ? ' · '.e($i['municipio']) : '' ?></p></td>
        <td><?= e(Acervo::ENTIDADES[$i['entidade']] ?? $i['entidade']) ?></td>
        <td><ol class="contratacoes-historico">
<?php foreach ($i['historico'] as $h): ?>
          <li><time datetime="<?= e($h['data_pub']) ?>"><?= data_br($h['data_pub']) ?></time>
            <a href="/ato/<?= e(rawurlencode($h['ato_id'])) ?>"><?= e($h['instrumento']) ?></a>
            <span class="selo"><?= $h['fonte'] === 'extrato' ? 'Extrato' : 'Portaria de gestor' ?></span>
<?php if ($h['objeto']): ?><p class="contratacoes-objeto"><?= e(mb_strimwidth($h['objeto'],0,240,'…')) ?></p><?php endif; ?>
            <p class="contratacoes-processo"><?= Contratacoes::processoHtml($h['processo']) ?></p></li>
<?php endforeach; ?></ol></td>
        <td><?= $i['fim'] ? '<strong>'.data_br($i['fim']).'</strong>' : '<span class="apoio">Não lido</span>' ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; require __DIR__.'/_contratacoes_paginacao.php'; ?>
</section>
<details class="ressalva prosa contratacoes-metodo"><summary>Como estes dados foram lidos</summary>
  <p>Duas fontes do Diário: o extrato do instrumento (campos INSTRUMENTO, PARTES e OBJETO) e a portaria que designa gestor, fiscal ou coordenador do acordo. Muitos convênios com municípios só aparecem nessa portaria. O parceiro é o que sobra das partes depois de retirar a SECTI e a vinculada.</p>
  <p>As publicações são reunidas pelo nome do parceiro dentro de cada entidade. Um mesmo parceiro escrito de formas diferentes pode aparecer em duas linhas; municípios são reunidos pelo nome do município. O término vem do extrato; a portaria não traz prazo. Os vencimentos também aparecem em <a href="/prazos">Prazos</a>.</p>
  <p>Classificação automática, sem conferência manual. Uma publicação não reconhecida pode deixar uma parceria de fora.</p>
</details>
<script src="<?= e(ativo('/assets/js/busca.js')) ?>" defer></script>
<?php $conteudo=ob_get_clean(); $titulo='Acordos e convênios'; $larga=true; require __DIR__.'/layout.php'; ?>
