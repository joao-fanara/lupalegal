<?php
/**
 * Peças da aba Órgãos: exposição de cada pasta a fornecedores com indício. Linguagem fixa: "exposição", nunca "risco do órgão".
 * Tamanhos por classe .fatia-N (a CSP bloqueia style=""); o radar é SVG com atributos geométricos.
 */
declare(strict_types=1);

const PN_ORGAOS_AVISO = 'Mostra com quem a pasta contrata e em que condições, segundo os dados públicos. Não avalia a gestão do órgão nem prova irregularidade; serve para orientar a verificação.';

/** Rótulos de eixo do radar quando o curto de Empresas::EIXOS_ORGAO não basta: uma ou duas linhas. */
const PN_RADAR_ROTULOS = ['indicio' => ['Empresa de risco', 'alto ou médio'], 'top5' => ['Concentração nos', '5 maiores fornecedores']];

if (!function_exists('pn_pct')) {
    /** Proporção como percentual com uma casa: "3,1%". */
    function pn_pct(float $prop): string
    {
        return number_format(100 * $prop, 1, ',', '.') . '%';
    }

    /** "3,1% (12 de 388)". */
    function pn_prop(array $eixo, int $avaliados): string
    {
        return pn_pct((float) $eixo['prop']) . ' (' . number_format((int) $eixo['n'], 0, ',', '.') . ' de ' . number_format($avaliados, 0, ',', '.') . ')';
    }

    /** Rótulo do período: 'todos' ou um bloco de quatro anos a partir de 2007 ('2019-2022'). */
    function pn_periodo_rotulo(string $p): string
    {
        return $p === 'todos' ? 'Todo o período' : str_replace('-', '–', $p);
    }

    /** O período pedido em ?periodo=, validado contra os que têm contrato; inválido cai em 'todos'. */
    function pn_periodo(array $lista): string
    {
        $g = $_GET['periodo'] ?? '';
        return is_string($g) && in_array($g, $lista, true) ? $g : 'todos';
    }

    /** Endereço de uma página de órgãos preservando o período (o padrão não vai na URL). */
    function pn_periodo_url(string $base, string $periodo, array $q = []): string
    {
        if ($periodo !== 'todos') { $q['periodo'] = $periodo; }
        return $base . ($q ? '?' . http_build_query($q) : '');
    }

    /** Seletor de período em pílulas. */
    function pn_periodo_pilulas(string $base, array $lista, string $atual, array $q = []): string
    {
        $h = '<nav class="abas" aria-label="Período">';
        foreach ($lista as $p) {
            $h .= '<a href="' . e(pn_periodo_url($base, $p, $q)) . '"' . ($p === $atual ? ' aria-current="page"' : '') . '>' . e(pn_periodo_rotulo($p)) . '</a>';
        }
        return $h . '</nav>';
    }

    function pn_aviso_orgaos(): string
    {
        return '<p class="aviso" role="note">' . e(PN_ORGAOS_AVISO) . '</p>';
    }

    /** Ordem pedida na URL: sancao (padrão), indicio ou contratos. */
    function pn_orgaos_ordem(): string
    {
        $o = isset($_GET['ordem']) && is_string($_GET['ordem']) ? $_GET['ordem'] : '';
        return in_array($o, ['sancao', 'indicio', 'contratos'], true) ? $o : 'sancao';
    }

    function pn_orgaos_ordenar(array $pastas, string $ordem): array
    {
        $chave = static fn (array $p): float => match ($ordem) {
            'indicio' => $p['com_indicio'] / $p['avaliados'],
            'contratos' => (float) $p['avaliados'],
            default => (float) $p['eixos']['sancao']['prop'],
        };
        usort($pastas, static fn ($x, $y) => [$chave($y), $y['avaliados'], $x['nome']] <=> [$chave($x), $x['avaliados'], $y['nome']]);
        return $pastas;
    }

    /** Célula percentual: barra fina proporcional ao maior da coluna (se $max > 0) e o número sempre escrito. */
    function pn_celula_pct(float $prop, float $max): string
    {
        $barra = $max > 0 ? '<span class="tabela__trilho" aria-hidden="true"><span class="tabela__barra ' . classe_passo('fatia-', 100 * $prop / $max) . '"></span></span>' : '';
        return '<td class="num"><span class="tabela__total">' . $barra . '<span>' . e(pn_pct($prop)) . '</span></span></td>';
    }

    /** A tabela da lista; $destaque liga as barras (pastas com amostra suficiente). */
    function pn_orgaos_tabela(array $pastas, string $legenda, bool $destaque, string $periodo = 'todos'): string
    {
        $cols = [
            fn ($p) => $p['com_indicio'] / $p['avaliados'], fn ($p) => $p['eixos']['sancao']['prop'], fn ($p) => $p['eixos']['direta']['prop'],
            fn ($p) => $p['eixos']['prazo']['prop'], fn ($p) => $p['eixos']['top5']['prop'],
        ];
        $max = array_map(static fn ($f) => $destaque && $pastas ? max(array_map($f, $pastas)) : 0.0, $cols);
        $h = '<div class="tabela-rolagem" tabindex="0" role="region" aria-label="' . e($legenda) . ', tabela com rolagem horizontal"><table class="tabela">'
            . '<caption>' . e($legenda) . '</caption><thead><tr><th scope="col">Pasta</th><th scope="col" class="num">Contratos avaliados</th>'
            . '<th scope="col" class="num">% com indício</th><th scope="col" class="num">% com sanção na assinatura</th><th scope="col" class="num">% direta ou emergencial</th>'
            . '<th scope="col" class="num">% prazo curto</th><th scope="col" class="num">% nos 5 maiores fornecedores</th></tr></thead><tbody>';
        foreach ($pastas as $p) {
            $h .= '<tr><th scope="row"><a href="' . e(pn_periodo_url('/painel/orgao/' . $p['slug'], $periodo)) . '">' . e($p['nome']) . '</a></th><td class="num">' . number_format($p['avaliados'], 0, ',', '.') . '</td>';
            foreach ($cols as $i => $f) { $h .= pn_celula_pct((float) $f($p), $max[$i]); }
            $h .= '</tr>';
        }
        return $h . '</tbody></table></div>';
    }

    /** Pontos "x,y" de um polígono com um valor de 0 a 100 por eixo. */
    function pn_radar_pontos(array $valores, float $cx, float $cy, float $raio): string
    {
        $n = count($valores);
        $p = [];
        foreach (array_values($valores) as $i => $v) {
            $a = deg2rad(-90 + 360 * $i / $n);
            $r = $raio * max(0, min(100, $v)) / 100;
            $p[] = number_format($cx + $r * cos($a), 1, '.', '') . ',' . number_format($cy + $r * sin($a), 1, '.', '');
        }
        return implode(' ', $p);
    }

    /**
     * Radar de cinco eixos (percentis): polígono da pasta e, tracejado, o das medianas. Quem não enxerga o desenho lê <title>, <desc>
     * e a tabela que vem logo abaixo na página.
     */
    function pn_radar_svg(array $pasta, array $medianas): string
    {
        [$cx, $cy, $raio] = [290.0, 175.0, 120.0];
        $eixos = Empresas::EIXOS_ORGAO;
        $n = count($eixos);
        $h = '<svg class="radar" viewBox="0 0 580 350" role="img" aria-labelledby="radar-t radar-d" xmlns="http://www.w3.org/2000/svg">'
            . '<title id="radar-t">Exposição de ' . e($pasta['nome']) . ' em cinco eixos, em percentil entre as pastas</title>'
            . '<desc id="radar-d">Radar de cinco eixos, de 0 (menor exposição) a 100 (maior), com a pasta e a mediana das pastas. Os mesmos números estão na tabela abaixo.</desc>';
        foreach ([25, 50, 75, 100] as $anel) {
            $h .= '<polygon class="radar-anel" points="' . pn_radar_pontos(array_fill(0, $n, $anel), $cx, $cy, $raio) . '"/>';
        }
        foreach (array_keys($eixos) as $i => $chave) {
            $linhas = PN_RADAR_ROTULOS[$chave] ?? [$eixos[$chave][1]];
            $a = deg2rad(-90 + 360 * $i / $n);
            $h .= '<line class="radar-eixo" x1="' . $cx . '" y1="' . $cy . '" x2="' . number_format($cx + $raio * cos($a), 1, '.', '') . '" y2="' . number_format($cy + $raio * sin($a), 1, '.', '') . '"/>';
            $lx = $cx + ($raio + 14) * cos($a);
            $ly = $cy + ($raio + 14) * sin($a) + (sin($a) > .5 ? 12 : 4);
            $ancora = cos($a) > .3 ? 'start' : (cos($a) < -.3 ? 'end' : 'middle');
            $x = number_format($lx, 1, '.', '');
            $h .= '<text class="radar-rotulo" x="' . $x . '" y="' . number_format($ly, 1, '.', '') . '" text-anchor="' . $ancora . '">' . e($linhas[0])
                . (isset($linhas[1]) ? '<tspan x="' . $x . '" dy="15">' . e($linhas[1]) . '</tspan>' : '') . '</text>';
        }
        foreach ([25, 50, 75, 100] as $anel) {
            $h .= '<text class="radar-escala" x="' . ($cx + 3) . '" y="' . number_format($cy - $raio * $anel / 100 + 11, 1, '.', '') . '">' . $anel . '</text>';
        }
        $med = array_map(static fn ($m) => $m['pct'], $medianas);
        $pas = array_map(static fn ($e) => (int) $e['pct'], $pasta['eixos']);
        $h .= '<polygon class="radar-mediana" points="' . pn_radar_pontos($med, $cx, $cy, $raio) . '"/>'
            . '<polygon class="radar-pasta" pathLength="1" points="' . pn_radar_pontos($pas, $cx, $cy, $raio) . '"/>';
        return $h . '</svg>';
    }

    /** Legenda em HTML do radar, visível sem hover: escala e as duas linhas do desenho. */
    function pn_radar_legenda(): string
    {
        return '<ul class="legenda radar-legenda"><li>Escala: percentil entre as pastas (0 = menor exposição, 100 = maior)</li>'
            . '<li><span class="radar-legenda__cheia" aria-hidden="true">▰</span> área cheia: esta pasta</li>'
            . '<li><span class="radar-legenda__tracejada" aria-hidden="true">╌╌</span> tracejado: mediana das pastas</li></ul>';
    }
}
