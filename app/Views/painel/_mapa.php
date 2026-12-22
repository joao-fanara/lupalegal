<?php
/**
 * Peças do mapa do painel por link: SVG desenhado no servidor (sem JavaScript, sem style=""; tamanho por atributo, cor por classe),
 * legenda, tabela em texto, lista do município escolhido e o "Como ler este mapa" (details). Os números vêm de Mapa::visao().
 * Município é o menor nível: não há endereço exato (MEI e empresário individual ficam protegidos).
 */
declare(strict_types=1);

if (!function_exists('pn_mapa_url')) {
    function pn_mapa_url(string $camada, ?int $municipio = null, ?string $uf = null): string
    {
        return '/painel/mapa?' . http_build_query(array_filter(['camada' => $camada, 'municipio' => $municipio, 'uf' => $uf], static fn ($v) => $v !== null));
    }

    function pn_mapa_n(int $n, string $unidade): string
    {
        return $n . ' ' . ($n === 1 ? rtrim($unidade, 's') : $unidade);
    }

    /** "5 empresas (2 alto, 3 médio)". */
    function pn_mapa_contagem(array $p, string $unidade, array $niveis): string
    {
        $partes = [];
        foreach ($niveis as $nv) { if ($p[$nv] > 0) { $partes[] = $p[$nv] . ' ' . PN_NIVEIS[$nv][0]; } }
        return pn_mapa_n((int) $p['n'], $unidade) . ' (' . implode(', ', $partes) . ')';
    }

    /** A forma do nível dentro do círculo: triângulo (alto), losango (médio), ponto (baixo). */
    function pn_mapa_glifo(string $nivel, float $x, float $y, float $r): string
    {
        $g = round(max(2.5, $r * .5), 1);
        $f = static fn (float $v): string => (string) round($v, 1);
        if ($nivel === 'alto') {
            return '<polygon class="glifo glifo--alto" points="' . $f($x) . ',' . $f($y - $g) . ' ' . $f($x + $g) . ',' . $f($y + $g * .8) . ' ' . $f($x - $g) . ',' . $f($y + $g * .8) . '"/>';
        }
        if ($nivel === 'medio') {
            return '<polygon class="glifo glifo--medio" points="' . $f($x) . ',' . $f($y - $g) . ' ' . $f($x + $g) . ',' . $f($y) . ' ' . $f($x) . ',' . $f($y + $g) . ' ' . $f($x - $g) . ',' . $f($y) . '"/>';
        }
        return '<circle class="glifo glifo--baixo" cx="' . $f($x) . '" cy="' . $f($y) . '" r="' . $f($g * .6) . '"/>';
    }

    /**
     * Nome dos 8 municípios de maior contagem da camada, ao lado do círculo (à esquerda se não couber à direita), em texto do próprio SVG.
     * Caixa estimada: 0,55 da fonte por letra; o nome que bate em outro já posto é pulado (a tabela traz todos). aria-hidden: o link já diz o nome.
     */
    function pn_mapa_nomes(array $v, float $largura): string
    {
        $fs = 20.0; $malha = Mapa::malha()['municipios']; $caixas = []; $h = '';
        foreach (array_slice($v['pontos'], 0, 8) as $p) {
            $r = $v['camada'] === 'longe' ? 7 : (int) $p['r'];
            $w = mb_strlen($p['nome']) * $fs * .55;
            $dir = $p['x'] + $r + 4 + $w <= $largura;
            $x0 = $dir ? $p['x'] + $r + 4 : $p['x'] - $r - 4 - $w;
            $b = [$x0, $p['y'] - $fs * .8, $x0 + $w, $p['y'] + $fs * .3];
            foreach ($caixas as $o) { if ($b[0] < $o[2] && $b[2] > $o[0] && $b[1] < $o[3] && $b[3] > $o[1]) { continue 2; } }
            $caixas[] = $b;
            $h .= '<text class="mapa-rot" x="' . round($dir ? $x0 : $x0 + $w, 1) . '" y="' . round($p['y'] + $fs * .3, 1) . '" text-anchor="' . ($dir ? 'start' : 'end') . '" aria-hidden="true">' . e($p['nome']) . '</text>';
        }
        return $h;
    }

    /** O mapa do RJ: contorno fino de todos os municípios, apagados os sem dado; os com dado são links com círculo (ou ponta de linha). */
    function pn_mapa_svg(array $v, string $id = 'mapa', bool $compacto = false): string
    {
        $malha = Mapa::malha();
        $unidade = $v['meta']['unidade'];
        $selecionado = $v['selecionado']['ibge'] ?? null;
        $comDado = array_column($v['pontos'], null, 'ibge');
        $f = static fn (float $n): string => (string) round($n, 1);
        $h = '<svg class="mapa-svg" viewBox="0 0 ' . $f($malha['largura']) . ' ' . $f($malha['altura']) . '" role="group" aria-labelledby="' . $id . '-t ' . $id . '-d" focusable="false">'
            . '<title id="' . $id . '-t">' . e($v['meta']['pergunta']) . '</title>'
            . '<desc id="' . $id . '-d">Mapa do Estado do Rio de Janeiro por município. Cada município com dado é um link para a lista dele. ' . ($compacto ? 'Também é possível escolher pelo nome.' : 'A tabela abaixo traz os mesmos números em texto.') . '</desc>';
        foreach ($malha['municipios'] as $ibge => $m) {
            if (!isset($comDado[$ibge])) { $h .= '<path class="mun" d="' . e($m['d']) . '"/>'; }
        }
        foreach ($v['linhas'] as $l) {
            $a = $malha['municipios'][$l['de']];
            $b = $malha['municipios'][$l['para']];
            $h .= '<line class="liga liga--' . e($l['nivel']) . '" x1="' . $f($a['x']) . '" y1="' . $f($a['y']) . '" x2="' . $f($b['x']) . '" y2="' . $f($b['y']) . '" stroke-width="2">'
                . '<title>' . e($l['empresa'] . ': sede em ' . $a['nome'] . ', contrato em ' . $b['nome'] . ' (' . $l['rotulo'] . ')') . '</title></line>'
                . '<circle class="liga-fim liga-fim--' . e($l['nivel']) . '" cx="' . $f($b['x']) . '" cy="' . $f($b['y']) . '" r="4"/>';
        }
        $pontos = $v['pontos'];
        usort($pontos, static fn ($x, $y) => $y['n'] <=> $x['n']);   // os grandes por baixo, os pequenos por cima
        foreach ($pontos as $p) {
            $m = $malha['municipios'][$p['ibge']];
            $r = $v['camada'] === 'longe' ? 7 : $p['r'];
            $texto = $p['nome'] . ': ' . pn_mapa_contagem($p, $unidade, $v['niveis']);
            if ($compacto) {
                $h .= '<a class="mun-link" tabindex="-1" href="' . e(pn_mapa_url($v['camada'], $p['ibge'])) . '#municipio" aria-label="' . e($texto) . '"><title>' . e($texto) . '</title>'
                    . '<path class="mun mun--dado" d="' . e($m['d']) . '"/></a>';
                continue;
            }
            $h .= '<a class="mun-link" href="' . e(pn_mapa_url($v['camada'], $p['ibge'])) . '#municipio" aria-label="' . e($texto) . '"><title>' . e($texto) . '</title>'
                . '<path class="mun mun--dado' . ($selecionado === $p['ibge'] ? ' mun--sel' : '') . '" d="' . e($m['d']) . '"/>'
                . '<circle class="ponto ponto--' . e($p['nivel']) . '" cx="' . $f($p['x']) . '" cy="' . $f($p['y']) . '" r="' . $r . '"/>'
                . pn_mapa_glifo($p['nivel'], $p['x'], $p['y'], (float) $r) . '</a>';
        }
        if ($selecionado !== null && !isset($comDado[$selecionado])) {   // escolhido sem dado nesta camada: só o contorno em destaque
            $h .= '<path class="mun mun--sel" d="' . e($malha['municipios'][$selecionado]['d']) . '"/>';
        }
        if (!$compacto) { $h .= pn_mapa_nomes($v, (float) $malha['largura']); }
        return $h . '</svg>';
    }

    /** Legenda: os níveis (cor, forma e rótulo, como no resto do painel) e os tamanhos. */
    function pn_mapa_legenda(array $v): string
    {
        $h = '<div class="mapa-legenda"><p class="apoio"><strong>Legenda.</strong> Cor, forma e rótulo dizem o nível mais grave do município:</p><ul class="legenda">';
        foreach ($v['niveis'] as $nv) { $h .= '<li>' . pn_nivel($nv) . '</li>'; }
        $h .= '</ul>';
        if ($v['camada'] === 'longe') {
            $h .= '<p class="apoio">Cada linha liga o município da sede ao do contrato (ponto cheio na ponta). Contexto, não fator de risco.</p>';
        } elseif ($v['faixas']) {
            $h .= '<p class="apoio">Tamanho do círculo (escala aproximada), pela quantidade de ' . e($v['meta']['unidade']) . ' no município:</p><ul class="legenda">';
            foreach ($v['faixas'] as [$de, $ate, $r]) {
                $h .= '<li><svg class="legenda__bolinha" width="' . (int) round($r + 2) . '" height="' . (int) round($r + 2) . '" viewBox="' . (-$r - 2) . ' ' . (-$r - 2) . ' ' . (2 * $r + 4) . ' ' . (2 * $r + 4) . '" aria-hidden="true" focusable="false"><circle class="ponto ponto--legenda" cx="0" cy="0" r="' . $r . '"/></svg> '
                    . ($de === $ate ? pn_mapa_n($de, $v['meta']['unidade']) : $de . ' a ' . $ate . ' ' . $v['meta']['unidade']) . '</li>';
            }
            $h .= '</ul>';
        }
        $nenhum = ($v['meta']['unidade'] === 'contratos' ? 'nenhum contrato' : 'nenhuma empresa');
        $h .= '<ul class="legenda"><li><svg class="legenda__bolinha" width="22" height="14" viewBox="0 0 22 14" aria-hidden="true" focusable="false"><rect class="mun" x="1" y="1" width="20" height="12" rx="3"/></svg> contorno claro: ' . $nenhum . ' com indício neste município</li></ul>';
        return $h . '</div>';
    }

    function pn_mapa_como_ler(): string
    {
        return '<details class="painel painel--nota como-ler"><summary>Como ler este mapa</summary><ul class="lista lista--fina">'
            . '<li>O menor nível é o <strong>município</strong>: não há endereço exato. Empresa individual e MEI não aparecem por endereço, só pelo município.</li>'
            . '<li>Cada camada responde a uma pergunta; um município pintado é um lugar para <strong>verificar</strong>, não uma conclusão.</li>'
            . '<li>Contratos sem local conhecido não entram no mapa: são contados à parte.</li>'
            . '<li>Indício para verificação, nunca prova de irregularidade. Entes da administração pública ficam de fora.</li></ul></details>';
    }

    /** O texto que equivale ao mapa: município, região imediata e contagens. As 12 primeiras linhas à vista, o resto em <details>. */
    function pn_mapa_tabela(array $v): string
    {
        if (!$v['pontos']) { return '<p class="apoio">Nenhum município com dado nesta camada.</p>'; }
        $niveis = $v['niveis'];
        $max = max(1, ...array_map(static fn ($p) => (int) $p['n'], $v['pontos']));
        $cabeca = '<thead><tr><th scope="col">Município</th><th scope="col">Região imediata</th>';
        foreach ($niveis as $nv) { $cabeca .= '<th scope="col" class="num">' . e(PN_NIVEIS[$nv][0]) . '</th>'; }
        $cabeca .= '<th scope="col" class="num">Total</th></tr></thead>';
        $tabela = static function (array $linhas, string $caption) use ($v, $niveis, $max, $cabeca): string {
            $h = '<div class="tabela-rolagem"><table class="tabela">' . $caption . $cabeca . '<tbody>';
            foreach ($linhas as $p) {
                $h .= '<tr><th scope="row"><a href="' . e(pn_mapa_url($v['camada'], $p['ibge'])) . '#municipio">' . e($p['nome']) . '</a></th><td>' . e($p['regiao']) . '</td>';
                foreach ($niveis as $nv) { $h .= '<td class="num">' . (int) $p[$nv] . '</td>'; }
                $h .= '<td class="num"><span class="tabela__total"><span class="tabela__trilho" aria-hidden="true"><span class="tabela__barra ' . classe_passo('fatia-', 100 * (int) $p['n'] / $max) . '"></span></span><strong>' . (int) $p['n'] . '</strong></span></td></tr>';
            }
            return $h . '</tbody></table></div>';
        };
        $h = $tabela(array_slice($v['pontos'], 0, 12), '<caption>Municípios desta camada, em texto (do maior para o menor)</caption>');
        $resto = array_slice($v['pontos'], 12);
        if ($resto) {
            $h .= '<details class="mais"><summary>Ver os outros ' . count($resto) . ' municípios</summary>'
                . $tabela($resto, '<caption class="oculto-visualmente">Continuação: os outros municípios desta camada</caption>') . '</details>';
        }
        return $h . '<p class="apoio">Região imediata: agrupamento de municípios vizinhos do IBGE.</p>';
    }

    /** As empresas ou os contratos do município escolhido, cada um com o link para o cartão. */
    function pn_mapa_lista(array $v): string
    {
        $s = $v['selecionado'];
        if ($s === null) { return ''; }   // sem município escolhido não há painel: a dica fica na lateral do mapa
        $h = '<section class="painel" id="municipio" aria-labelledby="mun-t"><h3 id="mun-t">' . e($s['nome'])
            . ($s['regiao'] !== null ? ' <span class="apoio">(região imediata de ' . e($s['regiao']) . ')</span>' : ' <span class="apoio">(fora do mapa)</span>') . '</h3>';
        if (!$s['itens']) {
            return $h . '<p class="apoio">Nenhum item neste município nesta camada. <a href="' . e(pn_mapa_url($v['camada'])) . '">Limpar a escolha</a></p></section>';
        }
        $h .= '<p class="apoio">' . e(pn_mapa_n((int) $s['n'], $v['meta']['unidade'])) . ' nesta camada. <a href="' . e(pn_mapa_url($v['camada'])) . '">Limpar a escolha</a></p><ol class="fila">';
        $malha = Mapa::malha()['municipios'];
        foreach ($s['itens'] as $i) {
            if (isset($i['chave'])) {
                $extra = $v['camada'] === 'longe' ? 'sede em ' . $malha[$i['de']]['nome'] . ', contrato em ' . $malha[$i['para']]['nome']
                    : 'local lido ' . ($i['precisao'] === 'unidade' ? 'da unidade contratante' : 'do objeto (menos firme)');
                $h .= '<li class="fila__item"><div class="fila__corpo"><a class="fila__nome" href="/painel/contrato?' . e(http_build_query(['chave' => $i['chave']])) . '">' . e($i['rotulo']) . ' · ' . e($i['empresa']) . '</a>'
                    . '<span class="apoio">' . e($extra) . '</span></div><div class="fila__nota"><strong>' . (int) $i['pontos'] . '</strong> ' . pn_nivel($i['nivel']) . '</div></li>';
            } else {
                $h .= '<li class="fila__item"><div class="fila__corpo"><a class="fila__nome' . Texto::classeCaixa((string) $i['nome']) . '" href="/painel/empresa/' . e($i['raiz']) . '">' . e($i['nome']) . '</a></div>'
                    . '<div class="fila__nota"><strong>' . (int) $i['pontos'] . '</strong> ' . pn_nivel($i['nivel']) . '</div></li>';
            }
        }
        return $h . '</ol></section>';
    }

    /** O que fica fora do mapa e a incerteza: etiquetas com o número, e as ressalvas em texto corrido curto. */
    function pn_mapa_incerteza(array $v): string
    {
        $h = '';
        if ($v['fora']) {
            $h .= '<p class="chips">';
            $escolhida = $v['selecionado']['uf'] ?? null;
            foreach ($v['fora'] as $f) {
                [$rotulo, $n] = $f;
                $miolo = e($rotulo) . ': <strong>' . (int) $n . '</strong> ' . ($n === 1 ? rtrim($v['meta']['unidade'], 's') : e($v['meta']['unidade']));
                $h .= isset($f[2]) ? '<a class="chip" href="' . e(pn_mapa_url($v['camada'], null, $f[2])) . '#municipio"' . ($f[2] === $escolhida ? ' aria-current="true"' : '') . '>' . $miolo . '</a>'
                    : '<span class="chip">' . $miolo . '</span>';
            }
            $h .= '</p>';
        }
        foreach ($v['incerteza'] as $texto) { $h .= '<p class="apoio">' . e($texto) . '</p>'; }
        return $h;
    }

    /** Abas das cinco camadas. */
    function pn_mapa_abas(string $ativa): string
    {
        $h = '<nav class="abas" aria-label="Camadas do mapa">';
        foreach (Mapa::CAMADAS as $k => $c) { $h .= '<a href="' . e(pn_mapa_url($k)) . '"' . ($k === $ativa ? ' aria-current="page"' : '') . '>' . e($c['aba']) . '</a>'; }
        return $h . '</nav>';
    }
}
