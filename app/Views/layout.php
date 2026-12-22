<?php
/**
 * O esqueleto de toda página: barra lateral flutuante, topo com a trilha e a
 * área de conteúdo. Desenho de 17/11/2026 (STEPS.md, "Redesign").
 *
 * @var string $conteudo  já escapado pela view que chamou
 * @var string $titulo
 * @var string|null $descricao
 */
declare(strict_types=1);

$homologacao = (bool) config_valor('homologacao', true);
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$visualDoerj = empty($paineis) && $caminho !== '/interno' && !str_starts_with($caminho, '/interno/');
$icone = static fn (string $nome): string =>
    '<svg class="icone" aria-hidden="true" focusable="false"><use href="#i-' . $nome . '"/></svg>';

/*
  O menu vai do geral ao particular: o portal do governo inteiro (Compras, Diário Oficial) e, no fim, o grupo SECTI com a
  visão geral e as mesmas consultas recortadas na SECTI e vinculadas, mais as páginas que só existem para ela
  (Acordos, Crédito suplementar, Radar de TAC, Pessoal). Reorganizado em 04/12/2026; a ordem da Resolução CGE 140/2022 deixou de valer.
*/
$menu = [
    '' => [['/', 'Início', 'inicio']],
    'Compras' => [
        ['/licitacoes', 'Licitações', 'edital'],
        ['/contratos', 'Contratos', 'contrato'],
        ['/empresas', 'Empresas', 'empresa'],
        ['/prazos', 'Prazos e compromissos', 'calendario'],
    ],
    'Orçamento' => [
        ['/ploa', 'PLOA', 'moedas'],
    ],
    'Diário Oficial' => array_merge(
        [['/busca', 'Buscar atos', 'lupa']],
        [['/leis', 'Leis estaduais', 'edital']],
        [['/sobre', 'Sobre o portal', 'info']],
    ),
    // Um item só: a navegação dos módulos da SECTI é a página inicial da seção (cartões). O item fica marcado na seção e em toda subpágina.
    'Pasta' => [
        [Acervo::SECAO_SECTI, 'SECTI', 'predio'],
    ],
];
$ultima = Acervo::ultimaEdicao();
// O item do menu da página: o de endereço mais longo que é o caminho ou o seu pai (/transparencia/secti/creditos/X -> /transparencia/secti/creditos;
// /transparencia/secti não pega /transparencia/secti/contratos). Exatamente um item leva aria-current; a trilha usa o grupo dele.
$itemAtual = '';
$grupoAtual = '';
foreach ($menu as $grupo => $itens) {
    foreach ($itens as [$href]) {
        $casa = $href === '/' ? $caminho === '/' : ($caminho === $href || str_starts_with($caminho, $href . '/'));
        if ($casa && strlen($href) > strlen($itemAtual)) {
            $itemAtual = $href;
            $grupoAtual = $href === '/' ? '' : $grupo;
        }
    }
}
$atual = static fn (string $r): string => $r === $itemAtual ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!--
  A recusa de indexação sai daqui e do .htaccess, e a repetição é deliberada:
  de lá ela cobre arquivo estático; daqui ela sobrevive a um servidor sem
  mod_headers. Ver docs/publicacao.md.
-->
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<title><?= e($titulo) ?> — DOERJ fácil</title>
<?php if (!empty($descricao)): ?>
<meta name="description" content="<?= e($descricao) ?>">
<?php endif; ?>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fontes/nunito-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(ativo('/assets/css/astryx-base.css')) ?>">
<link rel="stylesheet" href="<?= e(ativo('/assets/css/base.css')) ?>">
<?php if (!empty($css_extra)): ?>
<link rel="stylesheet" href="<?= e(ativo($css_extra)) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(ativo('/assets/css/tabela-cartoes.css')) ?>">
<?php if ($visualDoerj): ?>
<link rel="stylesheet" href="<?= e(ativo('/assets/css/doerj-visual.css')) ?>">
<?php endif; ?>
</head>
<body<?= $visualDoerj ? ' class="doerj-visual"' : '' ?>>
<?php require __DIR__ . '/_icones.php'; ?>

<a class="pular" href="#conteudo">Pular para o conteúdo</a>

<div class="casca">
<aside class="lateral" id="lateral" aria-label="Navegação">
  <a class="marca" href="/">
    <span class="marca__selo"><?= $icone('edital') ?></span>
    <span class="marca__nome">DOERJ fácil<small>Site independente, não oficial</small></span>
  </a>
<?php if ($ultima): ?>
  <p class="edicao">
    <span class="edicao__ponto" aria-hidden="true"></span>
    <span><strong>Atualizado</strong> até o Diário de <time datetime="<?= e($ultima) ?>"><?= e(data_br($ultima)) ?></time></span>
  </p>
<?php endif; ?>

<?php if (!empty($paineis)): ?>
  <nav class="menu" aria-label="Painéis da área interna">
    <p class="menu__grupo">Área interna</p>
<?php foreach ($paineis as $chave => $nome): ?>
    <a href="/interno/?p=<?= e($chave) ?>"<?= ($painel ?? '') === $chave ? ' aria-current="page"' : '' ?>><?= $icone('pasta') ?><?= e($nome) ?></a>
<?php endforeach; ?>
    <p class="menu__grupo">Portal</p>
    <a href="/"><?= $icone('inicio') ?>Portal público</a>
  </nav>
<?php else: ?>
  <form class="busca-lateral" action="/busca" method="get" role="search">
    <label for="q-lateral" class="oculto-visualmente">Buscar no Diário</label>
    <?= $icone('lupa') ?>
    <input id="q-lateral" type="search" name="q" placeholder="Buscar no Diário">
    <kbd aria-hidden="true">/</kbd>
  </form>

  <nav class="menu" aria-label="Navegação principal">
<?php foreach ($menu as $grupo => $itens): ?>
<?php if ($grupo !== ''): ?>
    <p class="menu__grupo"><?= e($grupo) ?></p>
<?php endif; ?>
<?php foreach ($itens as [$href, $nome, $ic]): ?>
    <a href="<?= e($href) ?>"<?= $atual($href) ?>><?= $icone($ic) ?><?= e($nome) ?></a>
<?php endforeach; ?>
<?php endforeach; ?>
  </nav>
<?php endif; ?>

  <div class="lateral__pe">
    <p>Fonte: Diário Oficial do Estado do Rio de Janeiro, Parte I, publicado pela
      <a href="https://www.ioerj.com.br/">Imprensa Oficial</a>.</p>
<?php if ($homologacao): ?>
    <p>Ambiente de homologação. Não é publicação oficial do órgão.</p>
<?php endif; ?>
  </div>
</aside>

<div class="principal">
  <header class="topo">
    <button class="menu-botao" type="button" aria-controls="lateral" aria-expanded="false"><?= $icone('menu') ?>Menu</button>
    <nav class="trilha" aria-label="Você está em">
      <ol>
        <li><a href="/">DOERJ fácil</a></li>
<?php if ($grupoAtual !== '' && empty($paineis)): ?>
        <li><?= e($grupoAtual) ?></li>
<?php endif; ?>
<?php if ($itemAtual === Acervo::SECAO_SECTI && $caminho !== Acervo::SECAO_SECTI): ?>
        <li><a href="<?= e(Acervo::SECAO_SECTI) ?>">SECTI</a></li>
<?php endif; ?>
<?php if ($caminho === Acervo::SECAO_SECTI): ?>
        <li><span aria-current="page">SECTI</span></li>
<?php elseif ($caminho !== '/'): ?>
        <li><span aria-current="page"><?= e($titulo) ?></span></li>
<?php endif; ?>
      </ol>
    </nav>
<?php if (empty($paineis) && !str_starts_with($caminho, '/busca')): ?>
    <a class="topo__acao" href="/busca"><?= $icone('lupa') ?>Buscar atos</a>
<?php endif; ?>
  </header>
  <p class="faixa-interna faixa-nao-oficial" role="note">
    Site independente: <strong>não é o site oficial do Governo do Estado do Rio de Janeiro</strong>
    nem da Imprensa Oficial. A publicação oficial está em <a href="https://www.ioerj.com.br/">ioerj.com.br</a>.
  </p>
<?php if (!empty($paineis)): ?>
  <p class="faixa-interna">
    Área interna da SECTI. O conteúdo desta página não é público — não o encaminhe
    nem imprima para fora da equipe.
  </p>
<?php endif; ?>

  <main class="pagina<?= !empty($larga) ? ' pagina--larga' : '' ?>" id="conteudo">
<?= $conteudo ?>
  </main>

  <footer class="rodape">
    <?= $icone('alerta') ?>
    <div>
      <p>
        <strong>DOERJ fácil é uma iniciativa independente, sem vínculo com o Governo do
        Estado do Rio de Janeiro nem com a Imprensa Oficial (IOERJ).</strong> O endereço
        doerj.rio não é um canal do governo.
      </p>
      <p>
        <strong>O arquivo de origem não tem valor legal</strong> — é o próprio IOERJ
        que o nomeia assim. Para uso que exija a publicação oficial, consulte a fonte.
      </p>
      <p>
        A classificação por categoria e por tema é automática, feita por
        vocabulário, e está marcada como tal em cada ato. Ela erra, e por isso
        aparece identificada em vez de silenciosa.
      </p>
<?php if ($visualDoerj): ?>
      <p><small>Projeto do <a href="https://labs.fanara.com.br/">Fanara Labs</a></small></p>
<?php endif; ?>
    </div>
  </footer>
</div>
</div>

<script src="<?= e(ativo('/assets/js/menu.js')) ?>" defer></script>
<script src="<?= e(ativo('/assets/js/copiar.js')) ?>" defer></script>
<script src="<?= e(ativo('/assets/js/tabela-cartoes.js')) ?>" defer></script>
</body>
</html>
