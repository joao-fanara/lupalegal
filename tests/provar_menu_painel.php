<?php
/**
 * Prova o menu do painel sem banco: renderiza app/Views/painel/_layout.php com um acesso de teste e confere
 * agrupamento, ordem, ativo nas fichas e o menu do celular. Roda em qualquer PHP 8.3:
 *
 *     php tests/provar_menu_painel.php
 */
declare(strict_types=1);

function ativo(string $p): string { return $p; }

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$falhas = 0;
$checa = static function (string $nome, bool $ok) use (&$falhas): void {
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n";
};

function render(string $caminho): string
{
    $_COOKIE['painel_tema'] = 'claro';
    $_SERVER['REQUEST_URI'] = $caminho;
    $acesso = ['nome' => 'Teste', 'instituicao' => 'SECTI', 'expira' => '2026-12-30 15:00:00'];
    $titulo = 'Teste';
    $conteudo = '<p>ok</p>';
    ob_start();
    require __DIR__ . '/../app/Views/painel/_layout.php';
    return (string) ob_get_clean();
}

$h = render('/painel');

$checa('menu: marca própria, nome legível e link fora do nav',
    preg_match('~<a class="cab__marca" href="/painel/">\s*<svg class="marca-svg"[^>]*aria-hidden="true".*?</svg><span class="marca-nome">Lupa<span class="marca-legal">Legal</span><span class="marca-rio">\.rio</span></span>.*?</a>~s', $h) === 1
    && strpos($h, 'class="cab__marca"') < strpos($h, '<nav class="cab__nav"'));
$checa('identidade: favicon próprio e ícones nos vinte e um destinos dos dois menus',
    preg_match('~<link rel="icon" href="[^"]*lupa\.svg~', $h) === 1
    && substr_count($h, '<li data-icone=') === 42);
$checa('cabeçalho: marca e acesso na mesma faixa, acima do aviso e da navegação',
    preg_match('~<div class="cab__topo">.*class="cab__marca".*class="cab__acesso".*</div>~s', $h) === 1
    && strpos($h, 'class="cab__topo"') < strpos($h, 'class="cab__aviso"')
    && strpos($h, 'class="cab__aviso"') < strpos($h, 'class="cab__linha"'));
$checa('menu: quatro grupos no desktop e quatro no celular', substr_count($h, '<div class="cab__grupo') === 8);
$checa('menu: rótulos na ordem Pesquisar, Acompanhar, Explorar, Entender',
    preg_match('~>Pesquisar</p>.*>Acompanhar</p>.*>Explorar</p>.*>Entender</p>~s', $h) === 1);
$checa('menu: destinos na ordem das tarefas',
    preg_match('~>Visão geral</a>.*>Empresas</a>.*>Contratos</a>.*>Contratos da ALERJ</a>.*>Licitações da ALERJ</a>.*>Sanções</a>.*>Órgãos</a>.*>Mapa</a>.*>Prazos críticos</a>.*>PNCP</a>.*>Boletim SIGA</a>.*>Fluxos</a>.*>Alertas de contratação</a>.*>Benefícios fiscais</a>.*>Emendas</a>.*>Tomada de contas</a>.*>Relatórios</a>.*>Dossiês</a>.*>Como funciona</a>.*>Manual</a>.*>Auditoria</a>~s', $h) === 1);
$checa('menu: Sanções substitui Sancionados', str_contains($h, '>Sanções</a>') && !str_contains($h, '>Sancionados</a>'));
$checa('menu: celular é details/summary nativo', str_contains($h, '<details class="cab__menu">') && str_contains($h, '<summary>Menu</summary>'));
$checa('menu: ids dos grupos são únicos', substr_count($h, 'id="cab-grupo-d-0"') === 1
    && substr_count($h, 'id="cab-grupo-m-0"') === 1
    && substr_count($h, 'id="cab-grupo-d-3"') === 1
    && substr_count($h, 'id="cab-grupo-m-3"') === 1);
$checa('menu: sem style, onclick ou javascript:', !preg_match('~\sstyle=|\sonclick=|javascript:~i', $h));

$checa('ativo: Visão geral em /painel',
    str_contains(render('/painel'), '<a href="/painel/" aria-current="page">Visão geral</a>'));
$checa('ativo: Empresas na ficha da empresa',
    str_contains(render('/painel/empresa/12345678000190'), '<a href="/painel/empresas" aria-current="page">Empresas</a>'));
$checa('ativo: Contratos na ficha do contrato',
    str_contains(render('/painel/contrato'), '<a href="/painel/contratos" aria-current="page">Contratos</a>'));
$checa('ativo: Órgãos na ficha do órgão',
    str_contains(render('/painel/orgao/secti'), '<a href="/painel/orgaos" aria-current="page">Órgãos</a>'));
$checa('ativo: Fluxos nos dois menus', substr_count(render('/painel/fluxos'), '<a href="/painel/fluxos" aria-current="page">Fluxos</a>') === 2);
$checa('ativo: Prazos críticos',
    str_contains(render('/painel/prazos'), '<a href="/painel/prazos" aria-current="page">Prazos críticos</a>'));
$checa('ativo: Benefícios fiscais',
    str_contains(render('/painel/beneficios'), '<a href="/painel/beneficios" aria-current="page">Benefícios fiscais</a>'));
$checa('ativo: Boletim SIGA', substr_count(render('/painel/boletim'), '<a href="/painel/boletim" aria-current="page">Boletim SIGA</a>') === 2);
$checa('ativo: Relatórios', str_contains(render('/painel/relatorios'), '<a href="/painel/relatorios" aria-current="page">Relatórios</a>'));
$checa('ativo: Auditoria', str_contains(render('/painel/auditoria'), '<a href="/painel/auditoria" aria-current="page">Auditoria</a>'));
$checa('ativo: nenhum item aceso fora do menu', !str_contains(render('/painel/consulta-ia'), 'aria-current="page"'));

$css = (string) file_get_contents(__DIR__ . '/../public/assets/css/painel.css');
$regraCss = static function (string $css, string $seletor): string {
    return preg_match('~' . preg_quote($seletor, '~') . '\s*\{([^}]*)\}~', $css, $m) === 1 ? $m[1] : '';
};
$nav = $regraCss($css, '.cab__nav');
$grupo = $regraCss($css, '.cab__grupo');
$navA = $regraCss($css, '.cab__nav a');
$compacto = preg_match('~@media \(min-width: 1480px\) and \(max-width: 1599px\) \{(.*?)\n\}~s', $css, $m) === 1 ? $m[1] : '';
$checa('menu: barra do desktop quebra os itens em linhas dentro de cada grupo',
    str_contains($nav, 'flex-wrap: nowrap') && str_contains($nav, 'gap: .4rem')
    && str_contains($grupo, 'min-width: 0') && str_contains($grupo, 'flex: 0 1 auto')
    && str_contains($regraCss($css, '.cab__nav ul'), 'flex-wrap: wrap')
    && str_contains($regraCss($css, '.cab__nav ul'), 'gap: 0')
    && str_contains($navA, 'padding: .45rem .26rem') && str_contains($navA, 'gap: .18em'));
$checa('menu: faixa compacta não reintroduz o padding que vazava em 1480 px nem trava a quebra',
    str_contains($compacto, 'padding: .55rem .26rem') && !str_contains($compacto, 'padding-left: .9rem')
    && !str_contains($compacto, 'flex-wrap: nowrap'));
$sprite = (string) file_get_contents(__DIR__ . '/../public/assets/painel/icones.svg');
$checa('menu: Benefícios fiscais usa o presente no sprite',
    str_contains($regraCss($css, '[data-icone="beneficios"]'), '--glifo: 21')
    && str_contains($sprite, 'id="presente"') && str_contains($sprite, 'viewBox="0 0 528 24"'));

if ($falhas > 0) {
    fwrite(STDERR, $falhas . " falha(s)\n");
    exit(1);
}
echo "0 falhas\n";
