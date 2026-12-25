<?php
/**
 * Home do Lupa Legal (lupalegal.rio, "/"): página própria (não usa _layout.php), sem sessão, sem banco e sem nenhum dado.
 * O formulário envia o link ou o código para /painel/entrar (POST), que decide. Tem de ler inteira sem CSS e sem JavaScript;
 * o JS só enfeita: fontes.js faz o palco flutuante das fontes, lupa.js anima o palco "Como funciona" e cena-rj.js desenha a cena 3D do hero (decorativa, sem dado). CSP: nada de style="" nem script embutido.
 */
declare(strict_types=1);

$passos = [
    ['Uma publicação abre o caminho', 'Um contrato, aditivo, dispensa ou licitação no Diário Oficial pode ser o ponto de partida para uma pergunta de trabalho.'],
    ['O acervo reúne as peças', 'As edições são lidas e ligadas a empresas, contratos, prazos e outras bases públicas, sem exigir uma busca isolada em cada portal.'],
    ['As relações ampliam o contexto', 'Cadastro de CNPJ, sócios, sanções e PNCP ajudam a reconstruir o histórico e a perceber conexões entre os documentos.'],
    ['Você confere e decide', 'Cada informação aponta para sua origem. O servidor verifica o documento, interpreta o contexto e fundamenta o próximo passo.'],
];
// A folha do Diário é só desenho: 18 linhas abstratas, 4 delas são as linhas-alvo (índice => largura). Nenhum texto real.
$largs = [300, 240, 260, 180, 310, 250, 200, 320, 230, 290, 250, 280, 170, 300, 240, 240, 220, 150];
$alvos = [2 => 260, 6 => 200, 11 => 280, 15 => 240];
$n = 0;
$ult = ['x' => 0, 'y' => 0];
// Ícones: Phosphor Icons 2.1.1, peso regular (MIT, https://github.com/phosphor-icons/core; Copyright (c) 2023 Phosphor Icons). Paths copiados; nenhum logotipo oficial.
$fontes = [
    ['IOERJ', 'Diário Oficial do Estado do Rio de Janeiro', 'Atos, contratos, aditivos e licitações publicados todo dia.',
        'M88,112a8,8,0,0,1,8-8h80a8,8,0,0,1,0,16H96A8,8,0,0,1,88,112Zm8,40h80a8,8,0,0,0,0-16H96a8,8,0,0,0,0,16ZM232,64V184a24,24,0,0,1-24,24H32A24,24,0,0,1,8,184.11V88a8,8,0,0,1,16,0v96a8,8,0,0,0,16,0V64A16,16,0,0,1,56,48H216A16,16,0,0,1,232,64Zm-16,0H56V184a23.84,23.84,0,0,1-1.37,8H208a8,8,0,0,0,8-8Z'],
    ['SIGA', 'Sistema Integrado de Gestão de Aquisições do RJ', 'Compras, pregões e fornecedores do Estado.',
        'M230.14,58.87A8,8,0,0,0,224,56H62.68L56.6,22.57A8,8,0,0,0,48.73,16H24a8,8,0,0,0,0,16h18L67.56,172.29a24,24,0,0,0,5.33,11.27,28,28,0,1,0,44.4,8.44h45.42A27.75,27.75,0,0,0,160,204a28,28,0,1,0,28-28H91.17a8,8,0,0,1-7.87-6.57L80.13,152h116a24,24,0,0,0,23.61-19.71l12.16-66.86A8,8,0,0,0,230.14,58.87ZM104,204a12,12,0,1,1-12-12A12,12,0,0,1,104,204Zm96,0a12,12,0,1,1-12-12A12,12,0,0,1,200,204Zm4-74.57A8,8,0,0,1,196.1,136H77.22L65.59,72H214.41Z'],
    ['CGU', 'Cadastros de sanções CEIS e CNEP', 'Empresas punidas e impedidas de contratar com o poder público.',
        'M243.32,116.69l-16-16a16,16,0,0,0-20.84-1.53L156.84,49.52a16,16,0,0,0-1.52-20.84l-16-16a16,16,0,0,0-22.63,0l-64,64a16,16,0,0,0,0,22.63l16,16a16,16,0,0,0,20.83,1.52L96.69,124,31.31,189.38A25,25,0,0,0,66.63,224.7L132,159.32l7.17,7.16a16,16,0,0,0,1.52,20.84l16,16a16,16,0,0,0,22.63,0l64-64A16,16,0,0,0,243.32,116.69ZM80,104,64,88l64-64,16,16ZM55.32,213.38a9,9,0,0,1-12.69,0,9,9,0,0,1,0-12.68L108,135.32,120.69,148ZM101,105.66,145.66,61,195,110.34,150.35,155ZM168,192l-16-16,4-4h0l56-56h0l4-4,16,16Z'],
    ['PNCP', 'Portal Nacional de Contratações Públicas', 'Contratos e licitações publicados em todo o país.',
        'M128,24h0A104,104,0,1,0,232,128,104.12,104.12,0,0,0,128,24Zm88,104a87.61,87.61,0,0,1-3.33,24H174.16a157.44,157.44,0,0,0,0-48h38.51A87.61,87.61,0,0,1,216,128ZM102,168H154a115.11,115.11,0,0,1-26,45A115.27,115.27,0,0,1,102,168Zm-3.9-16a140.84,140.84,0,0,1,0-48h59.88a140.84,140.84,0,0,1,0,48ZM40,128a87.61,87.61,0,0,1,3.33-24H81.84a157.44,157.44,0,0,0,0,48H43.33A87.61,87.61,0,0,1,40,128ZM154,88H102a115.11,115.11,0,0,1,26-45A115.27,115.27,0,0,1,154,88Zm52.33,0H170.71a135.28,135.28,0,0,0-22.3-45.6A88.29,88.29,0,0,1,206.37,88ZM107.59,42.4A135.28,135.28,0,0,0,85.29,88H49.63A88.29,88.29,0,0,1,107.59,42.4ZM49.63,168H85.29a135.28,135.28,0,0,0,22.3,45.6A88.29,88.29,0,0,1,49.63,168Zm98.78,45.6a135.28,135.28,0,0,0,22.3-45.6h35.66A88.29,88.29,0,0,1,148.41,213.6Z'],
    ['RFB', 'Receita Federal, cadastro de CNPJ', 'Empresas, sócios, endereço e data de abertura.',
        'M240,208H224V96a16,16,0,0,0-16-16H144V32a16,16,0,0,0-24.88-13.32L39.12,72A16,16,0,0,0,32,85.34V208H16a8,8,0,0,0,0,16H240a8,8,0,0,0,0-16ZM208,96V208H144V96ZM48,85.34,128,32V208H48ZM112,112v16a8,8,0,0,1-16,0V112a8,8,0,1,1,16,0Zm-32,0v16a8,8,0,0,1-16,0V112a8,8,0,1,1,16,0Zm0,56v16a8,8,0,0,1-16,0V168a8,8,0,0,1,16,0Zm32,0v16a8,8,0,0,1-16,0V168a8,8,0,0,1,16,0Z'],
    ['TSE', 'Tribunal Superior Eleitoral', 'Doações de campanha.',
        'M224,48V208a16,16,0,0,1-16,16H136a8,8,0,0,1,0-16h72V48H48v96a8,8,0,0,1-16,0V48A16,16,0,0,1,48,32H208A16,16,0,0,1,224,48ZM125.66,154.34a8,8,0,0,0-11.32,0L64,204.69,45.66,186.34a8,8,0,0,0-11.32,11.32l24,24a8,8,0,0,0,11.32,0l56-56A8,8,0,0,0,125.66,154.34Z'],
    ['BPS', 'Banco de Preços em Saúde, Ministério da Saúde', 'Preço pago por medicamento em compras públicas do país.',
        'M216.42,39.6a53.26,53.26,0,0,0-75.32,0L39.6,141.09a53.26,53.26,0,0,0,75.32,75.31h0L216.43,114.91A53.31,53.31,0,0,0,216.42,39.6ZM103.61,205.09h0a37.26,37.26,0,0,1-52.7-52.69L96,107.31,148.7,160ZM205.11,103.6,160,148.69,107.32,96l45.1-45.09a37.26,37.26,0,0,1,52.69,52.69ZM189.68,82.34a8,8,0,0,1,0,11.32l-24,24a8,8,0,1,1-11.31-11.32l24-24A8,8,0,0,1,189.68,82.34Z'],
    ['IBGE', 'Instituto Brasileiro de Geografia e Estatística', 'Malha dos municípios do Estado, para o mapa.',
        'M228.92,49.69a8,8,0,0,0-6.86-1.45L160.93,63.52,99.58,32.84a8,8,0,0,0-5.52-.6l-64,16A8,8,0,0,0,24,56V200a8,8,0,0,0,9.94,7.76l61.13-15.28,61.35,30.68A8.15,8.15,0,0,0,160,224a8,8,0,0,0,1.94-.24l64-16A8,8,0,0,0,232,200V56A8,8,0,0,0,228.92,49.69ZM104,52.94l48,24V203.06l-48-24ZM40,62.25l48-12v127.5l-48,12Zm176,131.5-48,12V78.25l48-12Z'],
];
// Google Analytics só nesta página (pedido do responsável, 17/12/2026), e só com `ga_id` na config. A CSP desta resposta
// abre os domínios do Google; o painel restrito continua com a CSP sem terceiros de cabecalhos_de_seguranca().
$gaId = (string) config_valor('ga_id', '');
if (!preg_match('/^G-[A-Z0-9]{4,20}$/D', $gaId)) {
    $gaId = '';
}
if ($gaId !== '') {
    $g = 'https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com';
    header(
        "Content-Security-Policy: default-src 'self'; img-src 'self' data: $g; "
        . "style-src 'self'; script-src 'self' https://www.googletagmanager.com; connect-src 'self' $g; "
        . "base-uri 'none'; form-action 'self'; frame-ancestors 'self'"
    );
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title>LupaLegal.rio</title>
<link rel="icon" href="<?= e(ativo('/assets/painel/lupa.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(ativo('/assets/css/astryx-base.css')) ?>">
<link rel="stylesheet" href="<?= e(ativo('/assets/css/lupa.css')) ?>">
<link rel="stylesheet" href="<?= e(ativo('/assets/lupa/video-apresentacao.css')) ?>">
<script src="<?= e(ativo('/assets/js/lupa.js')) ?>" defer></script>
<script src="<?= e(ativo('/assets/js/cena-rj.js')) ?>" defer></script>
<script src="<?= e(ativo('/assets/js/fontes.js')) ?>" defer></script>
<?php if ($gaId !== ''): ?>
<script src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>" async></script>
<script src="<?= e(ativo('/assets/js/ga.js')) ?>" data-ga="<?= e($gaId) ?>"></script>
<?php endif; ?>
</head>
<body>
<header class="topo">
  <div class="miolo">
    <span class="marca"><svg width="40" height="40" viewBox="0 0 120 120" aria-hidden="true" focusable="false"><clipPath id="lupa-lente"><circle cx="68" cy="52" r="33.4"/></clipPath><path d="M38.5 81.5L14 106" stroke="#56ceb7" stroke-width="14" stroke-linecap="round"/><circle cx="68" cy="52" r="38" fill="#10212d" stroke="#56ceb7" stroke-width="9"/><path d="M44.9 58.6A24 24 0 0 1 79.3 30.8" fill="none" stroke="#c6f432" stroke-width="5.5"/><circle cx="86.9" cy="37.2" r="3.9" fill="#c6f432"/><g clip-path="url(#lupa-lente)"><path transform="translate(43.5 41.5) scale(.53)" d="M0.0 58.0L4.2 61.4L4.8 60.7L6.3 60.5L7.6 61.2L9.2 59.1L7.9 59.1L7.7 58.2L5.0 58.2L4.4 57.6L5.2 54.4L6.2 53.8L11.4 52.8L11.9 51.6L13.3 51.8L14.0 51.0L14.9 52.8L16.3 52.7L17.5 53.6L19.7 53.2L20.8 51.6L25.7 50.7L26.9 51.1L27.9 50.8L34.1 54.1L37.4 53.1L41.8 52.7L44.3 51.5L43.5 50.2L42.7 50.3L41.6 48.8L43.6 48.0L42.5 47.6L41.3 48.3L41.1 47.5L42.6 46.3L44.7 46.0L46.0 45.2L47.1 45.5L47.4 46.6L46.5 47.2L46.4 48.1L44.7 49.9L45.6 50.8L45.3 51.6L50.1 52.1L58.8 51.1L72.6 51.9L73.0 50.1L73.8 49.9L74.3 48.6L75.9 47.5L74.2 46.3L73.6 44.9L73.8 43.2L74.5 41.8L75.3 41.8L79.3 38.3L79.4 37.7L81.5 36.2L87.5 33.9L93.5 32.4L98.9 29.6L99.5 28.9L98.4 22.5L98.7 20.2L97.8 20.0L97.2 17.9L97.6 16.8L100.0 14.0L100.0 12.6L99.1 12.3L98.9 11.5L98.0 11.5L96.7 10.7L94.2 11.4L92.9 10.7L92.0 11.2L89.1 10.2L87.9 10.6L86.6 9.8L85.7 9.9L80.4 7.9L80.9 5.3L80.4 4.2L80.6 3.6L80.2 1.2L76.7 0.0L76.0 0.7L75.4 0.7L75.3 1.8L74.1 3.9L72.6 3.8L69.7 4.9L71.5 6.3L68.3 9.7L68.7 11.4L67.7 12.2L67.7 14.2L66.5 15.3L66.1 16.4L66.9 17.0L64.6 19.5L64.3 20.8L65.9 21.0L66.6 21.5L66.7 22.4L51.1 28.2L46.2 31.3L45.4 31.1L44.4 31.5L44.2 30.9L44.7 29.8L42.9 30.0L42.1 29.5L39.3 29.2L36.3 30.8L33.7 31.2L33.0 30.4L32.3 31.0L31.7 30.7L29.5 31.3L28.3 30.7L23.2 32.6L20.1 33.2L18.7 34.5L16.1 35.4L15.2 34.9L14.5 35.2L11.6 35.1L8.8 36.9L7.5 36.7L5.9 38.0L4.1 37.6L2.2 38.4L2.0 38.7L3.4 38.9L5.6 42.2L6.2 42.3L6.2 43.4L8.7 43.4L9.6 44.2L12.9 42.7L13.4 43.5L14.0 43.0L16.4 43.4L17.9 44.1L18.4 45.0L18.2 45.7L16.1 47.2L16.5 47.8L15.8 48.7L12.9 49.4L11.9 49.2L10.8 49.9L10.0 49.1L2.5 52.3L1.7 56.5L0.4 57.1Z" fill="#2a9d96"/></g></svg><span>Lupa<span class="marca-legal">Legal</span><span class="marca-rio">.rio</span></span></span>
    <nav aria-label="Principal"><a href="#entrar">Entrar</a></nav>
  </div>
</header>
<main>
  <section class="hero" aria-labelledby="titulo-hero">
    <div class="miolo">
      <div class="hero-texto entra">
        <p class="rotulo">Infraestrutura de pesquisa para o serviço público</p>
        <h1 id="titulo-hero">Do documento à <em class="serifa">verificação</em>.</h1>
        <p><strong>Documentos públicos reunidos para quem precisa entender, conferir e decidir.</strong></p>
        <p>Acompanhe a vida pública das contratações do Rio de Janeiro — do Diário Oficial aos aditivos, prazos e sanções. O LupaLegal organiza a informação. O servidor constrói a verificação.</p>
        <a class="video-atalho" href="#video-apresentacao"><span aria-hidden="true">▶</span> Veja a LupaLegal em ação</a>
      </div>
      <div class="entra">
        <form id="entrar" class="cartao" method="post" action="/painel/entrar">
          <label for="entrada-codigo">Cole o link ou o código que você recebeu</label>
          <input id="entrada-codigo" class="campo" type="text" name="codigo" required autocomplete="off" spellcheck="false">
          <button type="submit" class="botao">Entrar</button>
          <p class="miudo">O link é pessoal, tem validade e pode ser revogado a qualquer momento.</p>
        </form>
      </div>
      <div class="mapa-exemplo">
      <figure class="cena" aria-hidden="true">
        <img class="cena-fallback" src="<?= e(ativo('/assets/painel/malha-rj.svg')) ?>" alt="" width="510" height="317">
      </figure>
      <details>
        <summary>Onde o serviço foi prestado?</summary>
        <p><strong>Exemplo fictício.</strong> Uma empresa de Niterói foi contratada para reformar uma escola em Petrópolis. Em qual cidade procurar o contrato?</p>
        <p>Na camada <strong>Sedes</strong>, procure a empresa em Niterói. Na camada <strong>Execução</strong>, procure a obra em Petrópolis. Confira o endereço no contrato antes de planejar a visita.</p>
      </details>
      </div>
    </div>
  </section>

  <section id="video-apresentacao" class="video-publico" aria-labelledby="titulo-video">
    <div class="miolo">
      <div class="video-cabecalho">
        <p class="rotulo">Demonstração · 1 min 22 s</p>
        <h2 id="titulo-video">Veja a LupaLegal em ação</h2>
        <p>Uma análise de contratações, da primeira pergunta à conferência das fontes. Veja como o acervo ajuda o servidor a investigar relações e entender o contexto.</p>
      </div>
      <figure>
        <video controls playsinline preload="none" width="1920" height="1080"
               poster="<?= e(ativo('/assets/lupa/video-apresentacao-20261224.jpg')) ?>"
               aria-label="Demonstração da análise documental na LupaLegal">
          <source src="<?= e(ativo('/assets/lupa/video-apresentacao-20261224.mp4')) ?>" type="video/mp4">
          <track kind="captions" srclang="pt-BR" label="Português (Brasil)" src="<?= e(ativo('/assets/lupa/video-apresentacao-20261224.vtt')) ?>">
          Seu navegador não reproduz este vídeo.
        </video>
        <figcaption>Exemplo com dados fictícios. Os vínculos e os pontos de atenção exigem conferência humana. <br>
          <a href="<?= e(ativo('/assets/lupa/video-apresentacao-20261224.mp4')) ?>">Abrir o vídeo diretamente</a>
        </figcaption>
      </figure>
    </div>
  </section>

  <section id="fontes" class="fontes-secao" aria-labelledby="titulo-fontes">
    <div class="miolo">
      <h2 id="titulo-fontes">Um acervo, várias fontes públicas</h2>
      <p class="fontes-frase">O LupaLegal reúne oito bases para você pesquisar as peças do mesmo caso sem recomeçar a busca em cada portal.</p>
      <ul class="fontes">
<?php foreach ($fontes as [$sigla, $nomeFonte, $descFonte, $dIcone]): ?>
        <li class="fonte">
          <svg class="fonte-ico" width="28" height="28" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false"><path d="<?= e($dIcone) ?>"/></svg>
          <strong class="fonte-sigla"><?= e($sigla) ?></strong>
          <span class="fonte-nome"><?= e($nomeFonte) ?></span>
          <span class="fonte-desc"><?= e($descFonte) ?></span>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section id="como-funciona" class="palco" aria-labelledby="titulo-como">
    <div class="miolo palco-pino">
      <h2 id="titulo-como">Como funciona</h2>
      <div class="palco-corpo">
        <svg class="folha" width="400" height="560" viewBox="0 0 400 560" role="img" aria-label="Desenho de uma página do Diário Oficial com uma lupa sobre quatro linhas, uma por passo">
          <rect class="papel" x="1" y="1" width="398" height="558" rx="6" fill="#10212d" stroke="#37515d" stroke-width="2"/>
          <rect class="barra" x="40" y="40" width="170" height="10" rx="5" fill="#37515d"/>
          <rect class="barra" x="40" y="58" width="110" height="6" rx="3" fill="#37515d"/>
<?php foreach ($largs as $i => $w): $y = 100 + $i * 24; $alvo = isset($alvos[$i]); ?>
<?php if ($alvo): $n++; $ult = ['x' => 40 + $w / 2, 'y' => $y + 3]; endif; ?>
          <rect class="linha<?= $alvo ? ' alvo-' . $n . ' acesa' : '' ?>" x="40" y="<?= $y ?>" width="<?= $w ?>" height="6" rx="3" fill="<?= $alvo ? '#56ceb7' : '#37515d' ?>"/>
<?php endforeach; ?>
          <g class="lupa" transform="translate(<?= $ult['x'] ?> <?= $ult['y'] ?>)">
            <circle r="46" fill="#56ceb7" fill-opacity=".08" stroke="#56ceb7" stroke-width="4"/>
            <line x1="33" y1="33" x2="80" y2="80" stroke="#56ceb7" stroke-width="9" stroke-linecap="round"/>
          </g>
        </svg>
        <ol class="passos">
<?php foreach ($passos as [$t, $p]): ?>
          <li><h3><?= e($t) ?></h3><p><?= e($p) ?></p></li>
<?php endforeach; ?>
        </ol>
      </div>
    </div>
  </section>

  <section id="por-dentro" class="por-dentro" aria-labelledby="titulo-dentro">
    <div class="miolo">
      <p class="rotulo">Por dentro</p>
      <h2 id="titulo-dentro">O acervo acompanha a sua tarefa</h2>
      <p class="lide">Pesquise um caso, acompanhe mudanças, explore contextos e entenda cada critério. Os módulos continuam disponíveis sem transformar a abertura em uma lista de suspeitas.</p>
<?php
$menu = [
    'Pesquisar' => [
        ['Visão geral', 'Uma pergunta de trabalho, a busca no acervo e os caminhos para conferir documentos e relações.'],
        ['Empresas', 'Cadastro, contratos, licitações, sócios, sanções, vínculos e histórico reunidos na mesma ficha.'],
        ['Contratos', 'Atos e aditivos com filtros por órgão, data, fator e texto, sempre ligados à publicação de origem.'],
        ['Contratos da ALERJ', 'Contratos da Assembleia relacionados ao cadastro, às contratações do Executivo e às sanções já reunidas.'],
        ['Licitações da ALERJ', 'Editais publicados pela Assembleia, com objeto, sessão, valor estimado, situação e documentos.'],
        ['Sanções', 'Registros do CEIS, do CNEP e do Portal de Compras do Estado para conferir alcance e vigência.'],
        ['Órgãos', 'Contratações e fornecedores por unidade, com recortes de período e acesso aos documentos.'],
        ['Mapa', 'Sedes e locais de execução nos 92 municípios, sem confundir endereço cadastral com local do serviço.'],
    ],
    'Acompanhar' => [
        ['Prazos críticos', 'Contratos e atas que vencem ou venceram, com o ato que os publicou.'],
        ['PNCP', 'A publicação do contrato no Portal Nacional e a comparação com o ato estadual.'],
        ['Boletim SIGA', 'Mudanças e concentrações nas contratações registradas a cada dia.'],
        ['Fluxos', 'Como a participação dos fornecedores muda entre períodos e unidades.'],
        ['Alertas de contratação', 'Sequências de contratações para examinar no contexto dos processos e das publicações.'],
    ],
    'Explorar' => [
        ['Benefícios fiscais', 'Normas, processos e valores de benefícios de ICMS e pedidos de incentivo.'],
        ['Emendas', 'Recursos e autores de emendas relacionados aos registros públicos disponíveis.'],
        ['Tomada de contas', 'Instaurações, comissões e revogações publicadas no Diário Oficial.'],
        ['Relatórios', 'Recortes e sínteses derivados do acervo para apoiar a conferência.'],
        ['Dossiês', 'Narrativas auxiliares que exigem fontes identificáveis e revisão humana.'],
    ],
    'Entender' => [
        ['Como funciona', 'Fontes, cobertura, critérios, fatores e limites do cálculo.'],
        ['Manual', 'O passo a passo para pesquisar, conferir e registrar o trabalho.'],
        ['Auditoria', 'As regras em fluxogramas tirados do próprio código.'],
    ],
];
?>
      <div class="janela entra">
        <div class="janela-barra" aria-hidden="true"></div>
        <div class="janela-menu">
<?php foreach ($menu as $grupo => $itens): ?>
          <details class="menu-grupo"<?= $grupo === 'Pesquisar' ? ' open' : '' ?>>
            <summary><strong><?= e($grupo) ?></strong><span><?= count($itens) ?> destinos</span></summary>
            <ul>
<?php foreach ($itens as [$item, $desc]): ?>
              <li><strong><?= e($item) ?></strong> <span><?= e($desc) ?></span></li>
<?php endforeach; ?>
            </ul>
          </details>
<?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <section class="faixa" aria-labelledby="titulo-acesso">
    <div class="miolo">
      <h2 id="titulo-acesso">Feito para o trabalho público</h2>
      <p>Ouvidorias, corregedorias, equipes de compras, gestores de contratos e outros servidores podem partir de perguntas diferentes e encontrar os documentos no mesmo acervo. A proposta é reduzir o trabalho de procurar, relacionar e conferir o que o Estado já publica.</p>
      <p>O acesso é fechado. Entra só quem recebeu um link pessoal de quem coordena o painel. Cada acesso tem validade, fica registrado e pode ser cortado na hora.</p>
      <p>Não tem link? Peça a quem coordena o acesso ao painel.</p>
      <a class="botao botao--sec" href="#entrar">Voltar ao campo de entrada</a>
      <div class="cofre" aria-hidden="true"><div class="cofre-cena"><i class="cofre-tri"></i><i class="cofre-pasta pa"></i><i class="cofre-pasta pb"></i><i class="cofre-doc d1"></i><i class="cofre-doc d2"></i><i class="cofre-doc d3"></i><i class="cofre-doc d4"></i><i class="cofre-doc d5"></i><i class="cofre-cad c1"></i><i class="cofre-cad c2"></i><i class="cofre-cad c3"></i></div></div>
    </div>
  </section>
</main>
<footer class="rodape">
  <div class="miolo">
    <p class="rodape-lgpd"><strong>Respeita a LGPD</strong> (Lei 13.709/2018). Os CPFs aparecem mascarados, como a Receita Federal publica, e o número completo nunca é gravado. Todas as fontes são públicas: Diário Oficial do Estado, bases abertas da Receita Federal, do TSE e dos portais de transparência. Dados pessoais só no painel de acesso restrito, para uso na fiscalização.</p>
    <p>LupaLegal.rio · site independente, não oficial. Não é canal do Governo do Estado do Rio de Janeiro nem da Imprensa Oficial. A consulta não substitui a publicação oficial no Diário Oficial.</p>
  </div>
</footer>
</body>
</html>
