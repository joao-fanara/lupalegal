<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Leis.php';
require dirname(__DIR__) . '/app/LeisGrafo.php';

$leis = Leis::catalogo();
$meta = Leis::meta();

/** A seção de relações como o visitante a recebe. */
$secao = static function (array $leis, array $lei): string {
    $grupos = Leis::relacoes($leis, $lei);
    ob_start();
    require dirname(__DIR__) . '/app/Views/_lei_relacoes.php';
    return (string) ob_get_clean();
};

/** Uma lei sintética, para provar o que o acervo ainda não tem. */
$leiFalsa = static fn (string $id, string $tipo, int $numero, int $ano, array $relacoes, string $edicao = '2026-01-10'): array => [
    'id' => $id, 'tipo' => $tipo, 'numero' => $numero, 'ano' => $ano,
    'titulo' => 'LEI Nº ' . $numero, 'ementa' => 'INSTITUI', 'edicao' => $edicao,
    'pagina' => 1, 'materia' => '1', 'pdf' => 'https://exemplo/' . $numero . '#page=1',
    'texto' => '', 'veto' => '', 'nota_republicacao' => '', 'relacoes' => $relacoes,
];

$pilotada = $leis['ordinaria-11182-2026'] ?? null;
$textoPilotada = $pilotada ? (Leis::carregar($pilotada)['texto'] ?? '') : '';
$gruposPilotada = $pilotada ? Leis::relacoes($leis, $pilotada) : [];
$dispositivosPilotada = $pilotada ? (Leis::carregar($pilotada)['dispositivos'] ?? []) : [];
$grupo8203 = null;
foreach ($gruposPilotada as $g) {
    if (($g['alvo']['numero'] ?? 0) === 8203 && ($g['alvo']['ano'] ?? 0) === 2018) {
        $grupo8203 = $g;
    }
}

$casos = [
    // --- o acervo ---
    [count($leis) > 4500, 'o acervo tem mais de 4.500 leis'],
    [($meta['total'] ?? 0) === count($leis), 'a meta e o catálogo batem'],
    [count(array_filter(array_keys($leis), static fn ($id): bool => ($leis[$id]['id'] ?? null) === $id)) === count($leis), 'o id é a chave do catálogo'],
    [($meta['com_texto'] ?? 0) > 4500, 'mais de 4.500 leis têm texto'],
    [count(array_keys($meta['por_ano'] ?? [])) >= 19, 'o acervo cobre 2008 a 2026'],
    [isset($leis['ordinaria-7185-2016']), 'lei de 2016 recuperada da reextração'],
    [$leis['ordinaria-7185-2016']['texto_chars'] > 500, 'a lei de 2016 tem corpo'],
    [str_contains($textoPilotada, 'Modifique-se o caput do artigo 2º'), '11.182 com o texto da alteração'],
    [array_column($dispositivosPilotada, 'caminho') === ['art-1', 'art-2'], '11.182 com artigos ancorados'],
    [in_array('art-2', array_column(Leis::carregar($leis['ordinaria-8203-2018'])['dispositivos'] ?? [], 'caminho'), true), 'a 8.203 tem o art. 2º ancorado'],
    [isset($leis['ordinaria-11381-2026']), '11.381 preservada pelo piloto curado'],
    [str_contains(Leis::carregar($leis['ordinaria-11196-2026'])['veto'], 'RAZÕES DE VETO'), 'veto da 11.196 carregado'],
    [isset($leis['ordinaria-10444-2024']) && str_contains($leis['ordinaria-10444-2024']['ementa'], 'ENTREGADORES'), '10.444 do Selo preservada'],

    // --- busca por número e por assunto ---
    [array_column(Leis::buscar($leis, 'Lei 11.182/2026', ''), 'id') === ['ordinaria-11182-2026'], 'número com ano'],
    [array_column(Leis::buscar($leis, 'LC 219', ''), 'id') === ['complementar-219-2024'], 'lei complementar'],
    [array_column(Leis::buscar($leis, 'Lei 7185/2016', ''), 'id') === ['ordinaria-7185-2016'], 'lei de 2016 por número'],
    [in_array('ordinaria-7188-2016', array_column(Leis::buscar($leis, 'ogum xoroque', ''), 'id'), true), 'assunto sem acento'],
    [in_array('ordinaria-11241-2026', array_column(Leis::buscar($leis, 'tecnologia', ''), 'id'), true), 'robótica na busca por tecnologia'],
    [Leis::buscar($leis, '11182/2025', '') === [], 'ano divergente'],
    [count(Leis::buscar($leis, '', '', '2016')) > 200, 'filtro por ano'],
    [count(Leis::buscar($leis, '', 'complementar')) > 100, 'filtro por espécie'],
    [count(Leis::buscar($leis, '', '')) === count($leis), 'busca vazia devolve o acervo'],

    // --- relações entre leis ---
    [$grupo8203 !== null && $grupo8203['sentido'] === 'altera', '11.182 altera a 8.203/2018'],
    [$grupo8203 !== null && ($grupo8203['alvo']['id'] ?? null) === 'ordinaria-8203-2018', 'a 8.203 tem ficha no catálogo (identificação pela SEPLAG)'],
    [isset($leis['ordinaria-8203-2018']) && $leis['ordinaria-8203-2018']['texto_chars'] > 0, 'a 8.203 recuperou o texto da Parte II'],
    [str_contains(Leis::carregar($leis['ordinaria-8203-2018'])['texto'], 'mercado de trabalho formal'), 'texto da 8.203 carregado'],
    [$grupo8203 !== null && $grupo8203['dispositivos'] === ['caput do artigo 2º'], 'o dispositivo alterado é o caput do art. 2º'],
    [$grupo8203 !== null && $grupo8203['origem']['artigo'] === 'Art. 1º', 'a origem é o art. 1º da 11.182'],
    [
        (static function (array $leis): bool {
            $g = Leis::relacoes($leis, $leis['complementar-215-2023']);
            $altera = array_values(array_filter($g, static fn (array $x): bool => $x['sentido'] === 'altera'));
            $revoga = array_values(array_filter($g, static fn (array $x): bool => $x['sentido'] === 'revoga'));
            return count($altera) === 1 && count($altera[0]['dispositivos']) === 28
                && count($revoga) === 1 && count($revoga[0]['dispositivos']) === 3;
        })($leis),
        'LC 215 altera e revoga dispositivos da LC 106'],
    [
        (static fn (array $leis): bool => Leis::relacoes($leis, $leis['ordinaria-10436-2024']) === [])($leis),
        'lei sem relação declarada fica sem grupo',
    ],

    // --- o grafo e a lista ---
    [
        (static function (string $html): bool {
            return str_contains($html, 'class="gl-svg"')
                && str_contains($html, 'role="img"')
                && str_contains($html, '<title id="gl-titulo">')
                && str_contains($html, '<desc id="gl-desc">')
                && str_contains($html, 'Lei nº 8.203/2018')
                && str_contains($html, 'href="/leis/ordinaria-8203-2018"')
                && str_contains($html, 'no acervo')
                && str_contains($html, '>altera<');
        })($secao($leis, $pilotada)),
        'o grafo liga a 11.182 à ficha da 8.203',
    ],
    [
        (static function (string $html): bool {
            return str_contains($html, 'Foi alterada pela')
                && str_contains($html, 'href="/leis/ordinaria-11182-2026"')
                && str_contains($html, '>altera<');
        })($secao($leis, $leis['ordinaria-8203-2018'])),
        'a ficha da 8.203 mostra a relação inversa',
    ],
    [
        (static function (array $leis, callable $leiFalsa) use ($secao): bool {
            $fora = $leiFalsa('ordinaria-9005-2026', 'ordinaria', 9005, 2026, [[
                'sentido' => 'altera', 'tipo_alvo' => 'ordinaria', 'numero_alvo' => 9999,
                'ano_alvo' => 2020, 'alvo' => 'Lei nº 9.999/2020', 'artigo' => 'Ementa',
                'trecho' => 'ALTERA A LEI Nº 9.999', 'dispositivo' => null,
            ]]);
            $html = $secao([$fora['id'] => $fora], $fora);
            return str_contains($html, 'fora do catálogo')
                && !str_contains($html, 'href="/leis/');
        })($leis, $leiFalsa),
        'alvo sem ficha é mostrado sem link inventado',
    ],
    [
        (static function (array $leis, callable $leiFalsa): bool {
            $alvo = $leiFalsa('ordinaria-9002-2025', 'ordinaria', 9002, 2025, []);
            $altera = $leiFalsa('ordinaria-9001-2026', 'ordinaria', 9001, 2026, [[
                'sentido' => 'altera', 'tipo_alvo' => 'ordinaria', 'numero_alvo' => 9002,
                'ano_alvo' => 2025, 'alvo' => 'Lei nº 9.002/2025', 'artigo' => 'Art. 1º',
                'trecho' => 'Modifique-se o caput do art. 2º da Lei nº 9.002.',
                'dispositivo' => 'caput do art. 2º',
            ]]);
            $leis = [$alvo['id'] => $alvo, $altera['id'] => $altera];
            $g = Leis::relacoes($leis, $alvo);
            $svg = LeisGrafo::svg($g, $alvo);
            return count($g) === 1 && $g[0]['sentido'] === 'alterada_por'
                && $g[0]['alvo']['id'] === 'ordinaria-9001-2026'
                && $g[0]['publicacao']['edicao'] === '2026-01-10'
                && str_contains($svg, 'href="/leis/ordinaria-9001-2026"')
                && str_contains($svg, 'no acervo')
                && str_contains($svg, 'A Lei nº 9.001/2026 altera esta lei.');
        })($leis, $leiFalsa),
        'relação inversa aponta para a ficha de quem alterou',
    ],
    [
        (static function (string $html): bool {
            return str_contains($html, '<strong>Altera a</strong>')
                && str_contains($html, 'caput do artigo 2º')
                && str_contains($html, 'Declarado no Art. 1º')
                && str_contains($html, 'DOERJ de 15/05/2026, Parte I, p. 1')
                && str_contains($html, 'https://www.ioerj.com.br/');
        })($secao($leis, $pilotada)),
        'lista traz artigo, trecho e publicação',
    ],
    [
        (static function (string $html): bool {
            return str_contains($html, '28 dispositivos atingidos')
                && substr_count($html, '<details') === 1
                && str_contains($html, 'Revoga dispositivos da');
        })($secao($leis, $leis['complementar-215-2023'])),
        'muitos dispositivos viram details, sem perder a contagem',
    ],
    [
        (static function (string $html): bool {
            return str_contains($html, 'não declara alteração nem revogação')
                && !str_contains($html, 'gl-svg');
        })($secao($leis, $leis['ordinaria-10436-2024'])),
        'lei sem relação tem estado vazio, não seção muda',
    ],
    [
        (static function (array $leis, callable $leiFalsa) use ($secao): bool {
            $mau = $leiFalsa('ordinaria-9003-2026', 'ordinaria', 9003, 2026, [[
                'sentido' => 'revoga', 'tipo_alvo' => 'ordinaria', 'numero_alvo' => 9004,
                'ano_alvo' => 2020, 'alvo' => 'Lei nº <script>alert(1)</script>',
                'artigo' => 'Art. 1º', 'trecho' => 'Revoga-se a Lei nº 9004 <b>agora</b>.',
                'dispositivo' => 'art. 2º <i>inteiro</i>',
            ]]);
            $html = $secao([$mau['id'] => $mau], $mau);
            return str_contains($html, '&lt;script&gt;') && !str_contains($html, '<script>')
                && str_contains($html, '&lt;b&gt;agora&lt;/b&gt;')
                && str_contains($html, '&lt;i&gt;inteiro&lt;/i&gt;');
        })($leis, $leiFalsa),
        'texto importado é escapado antes de renderizar',
    ],
];
foreach ($casos as [$passou, $nome]) {
    if (!$passou) {
        fwrite(STDERR, "Falhou: $nome\n");
        exit(1);
    }
}
echo count($casos) . " verificações de leis passaram.\n";
