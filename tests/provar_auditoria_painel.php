<?php
/**
 * Prova a tela /painel/auditoria sem banco: desenha a view para cada documento, para o catálogo (com filtro) e para a cobertura,
 * e confere o que a CSP e o leitor exigem. Roda em qualquer PHP 8.3, depois de python tools/auditoria_painel.py:
 *
 *     php tests/provar_auditoria_painel.php
 */
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require RAIZ . '/app/Empresas.php';

$falhas = 0;
$checa = static function (string $nome, bool $ok) use (&$falhas): void {
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n";
};

function render(array $get): string
{
    $_GET = $get;
    $_COOKIE['painel_tema'] = 'claro';
    $_SERVER['REQUEST_URI'] = '/painel/auditoria';
    $acesso = ['nome' => 'Teste', 'instituicao' => 'SECTI', 'expira' => '2026-12-30 15:00:00'];
    $csrf = str_repeat('a', 64);
    $caminho = '/painel/auditoria';
    ob_start();
    require RAIZ . '/app/Views/painel/auditoria.php';
    return (string) ob_get_clean();
}

$base = RAIZ . '/app/dados/auditoria';
$indice = json_decode((string) file_get_contents($base . '/indice.json'), true);
$regras = json_decode((string) file_get_contents($base . '/regras.json'), true);
$ids = array_flip(array_column($regras, 'id'));
$slugs = array_flip(array_column($indice, 'slug'));
$checa('índice gerado com a introdução e os documentos numerados', isset($slugs['leia-me']) && count($indice) >= 18);

$desenhos = 0;
foreach ($indice as $d) {
    $h = render(['doc' => $d['slug']]);
    $nome = 'documento ' . $d['slug'];
    $checa($nome . ': sem style, onclick nem javascript:', !preg_match('~\sstyle=|\sonclick=|javascript:~i', $h));
    $checa($nome . ': item do índice marcado como atual', str_contains($h, '?doc=' . $d['slug'] . '" aria-current="page"'));
    preg_match_all('~<img src="/painel/auditoria/desenho/([a-z0-9-]+)\.svg"~', $h, $m);
    $checa($nome . ': um desenho por fluxograma, todos com SVG gerado',
        count($m[1]) === (int) $d['desenhos'] && !array_filter($m[1], static fn ($n) => !is_file($base . '/desenhos/' . $n . '.svg')));
    $desenhos += count($m[1]);
    preg_match_all('~href="/painel/auditoria\?doc=([a-z0-9-]+)~', $h, $m);
    $checa($nome . ': links internos levam a documentos que existem',
        !array_filter($m[1], static fn ($s) => !isset($slugs[$s]) && !in_array($s, ['catalogo', 'cobertura', 'autenticacao'], true)));
    preg_match_all('~href="/painel/auditoria\?doc=catalogo#([A-Z]{3}-\d{2})"~', $h, $m);
    $checa($nome . ': códigos de regra ligados ao catálogo existem', !array_filter($m[1], static fn ($i) => !isset($ids[$i])));
}
$checa('todos os desenhos do índice aparecem nas páginas', $desenhos === array_sum(array_column($indice, 'desenhos')));

$h = render(['doc' => 'catalogo']);
$checa('catálogo: uma linha por regra, com âncora', substr_count($h, '<tr id="') === count($regras) && str_contains($h, '<tr id="EMP-23">'));
$checa('catálogo: arquivo e linha de cada regra', str_contains($h, '<code>app/Empresas.php:'));
$h = render(['doc' => 'catalogo', 'area' => 'coletores']);
$checa('catálogo: filtro por tema', substr_count($h, '<tr id="') === count(array_filter($regras, static fn ($r) => $r['area'] === 'coletores'))
    && str_contains($h, '<option value="coletores" selected>'));
$h = render(['doc' => 'catalogo', 'q' => 'fracionamento']);
$checa('catálogo: procura por palavra, sem acento nem caixa', str_contains($h, '<tr id="EMP-23">') && !str_contains($h, '<tr id="ACE-01">'));
$h = render(['doc' => 'catalogo', 'q' => '<script>']);
$checa('catálogo: termo procurado sai escapado', !str_contains($h, '<script>') || substr_count($h, '<script') === substr_count(render(['doc' => 'catalogo']), '<script'));
$h = render(['doc' => 'cobertura']);
$checa('cobertura: as duas listas, com links para regras', str_contains($h, 'Funções do código chamadas pelas telas') && str_contains($h, 'Funções definidas nas próprias telas')
    && str_contains($h, '?doc=catalogo#ACE-11'));
$h = render(['doc' => 'autenticacao']);
$ficha = json_decode((string) file_get_contents(RAIZ . '/app/dados/auditoria/autenticacao.json'), true);
$checa('autenticação: ficha com commit, gerador e SHA-256 de cada arquivo servido', str_contains($h, 'Autenticação da peça')
    && str_contains($h, (string) $ficha['revisao_do_codigo']) && substr_count($h, 'class="auditoria__hash"') === count($ficha['publicados']) + 1);
$checa('autenticação: o que ainda não existe aparece como "Não há"', substr_count($h, '<strong>Não há.</strong>') === 3);
$checa('autenticação: SHA-256 confere com os arquivos gerados', !array_filter(array_keys($ficha['publicados']),
    static fn ($n) => hash('sha256', str_replace("\r\n", "\n", (string) file_get_contents(RAIZ . '/app/dados/auditoria/' . $n))) !== $ficha['publicados'][$n]));
$h = render(['doc' => '../../config/config']);
$checa('doc desconhecido cai na introdução', str_contains($h, '<h2>Como auditar</h2>'));
$h = render([]);
$checa('menu: Auditoria no grupo Entender, acesa nesta tela', str_contains($h, '<a href="/painel/auditoria" aria-current="page">Auditoria</a>'));
$checa('arquivos: catálogo, cobertura e visão interativa', str_contains($h, 'href="/painel/auditoria/regras.json"')
    && str_contains($h, 'href="/painel/auditoria/cobertura.json"') && str_contains($h, 'href="/painel/auditoria/archify/painel-visao-geral.html"'));
foreach (glob($base . '/desenhos/*.svg') as $svg) {
    if (preg_match('~<script|<foreignObject|\son[a-z]+\s*=~i', (string) file_get_contents($svg))) { $checa('SVG sem script: ' . basename($svg), false); }
}
$checa('SVGs sem script nem HTML embutido', true);

if ($falhas > 0) {
    fwrite(STDERR, $falhas . " falha(s)\n");
    exit(1);
}
echo "0 falhas\n";
