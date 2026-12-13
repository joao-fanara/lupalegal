<?php

declare(strict_types=1);

/**
 * Grafo das relações de uma lei com outras normas, desenhado no servidor.
 *
 * Mesmo desenho do grafo da ficha de empresa (`Views/painel/_grafo.php`): SVG
 * montado no PHP, layout fixo e determinístico, sem física e sem JavaScript, sem
 * `style=""` e sem script inline (a CSP do site bloqueia os dois). A forma e a
 * cor saem da classe; a posição, dos atributos geométricos.
 *
 * A lei consultada fica em cima, e cada norma relacionada abaixo dela, uma por
 * linha. É o desenho que cabe ao lado da lista sem encolher o texto: com o
 * viewBox de 380 unidades numa coluna de ~430 px, o rótulo sai maior do que o
 * corpo da página, e não menor. A seta aponta de quem declara para quem recebe a
 * alteração ou a revogação; por isso uma relação inversa ("foi alterada por")
 * aponta de volta para cima. O rótulo diz o verbo, o `<title>` diz a frase
 * inteira, e a lista na página repete tudo com artigo e publicação.
 *
 * Nó de norma que está no catálogo é link para a ficha. Norma fora do catálogo
 * não vira link: o portal não tem para onde levar sem inventar endereço.
 */
final class LeisGrafo
{
    private const LARGURA = 380;
    private const CAIXA_CENTRO = 260;
    private const CAIXA_ALVO = 300;
    private const ALTURA_CAIXA = 56;

    /** @param list<array> $grupos saída de Leis::relacoes() */
    public static function svg(array $grupos, array $lei): string
    {
        // Um nó por norma, com as relações que levam até ela. Duas relações para
        // o mesmo nó (altera e revoga) viram uma aresta só, com o rótulo
        // composto: duas linhas quase paralelas só produziriam dois rótulos
        // sobrepostos no mesmo ponto.
        $nos = [];
        foreach ($grupos as $g) {
            $chave = $g['alvo']['tipo'] . '|' . $g['alvo']['numero'] . '|' . ($g['alvo']['ano'] ?? '');
            $nos[$chave] ??= ['alvo' => $g['alvo'], 'grupos' => []];
            $nos[$chave]['grupos'][] = $g;
        }
        $nos = array_values($nos);
        $quantos = max(1, count($nos));
        $yCentro = 40;
        $altura = 192 + 88 * ($quantos - 1);
        $xCentro = (self::LARGURA - self::CAIXA_CENTRO) / 2;
        $xAlvo = (self::LARGURA - self::CAIXA_ALVO) / 2;
        $baseCentro = $yCentro + self::ALTURA_CAIXA / 2;

        $arestas = '';
        $rotulos = '';
        $caixas = '';
        foreach ($nos as $i => $no) {
            $y = 140 + 88 * $i;
            $gruposDoNo = $no['grupos'];
            $sentidos = array_column($gruposDoNo, 'sentido');
            $inversa = !array_diff($sentidos, ['alterada_por', 'revogada_por']);
            $temAltera = (bool) array_intersect($sentidos, ['altera', 'alterada_por']);
            $temRevoga = (bool) array_intersect($sentidos, ['revoga', 'revogada_por']);
            $parcial = false;
            foreach ($gruposDoNo as $g) {
                $revogaParcial = in_array($g['sentido'], ['revoga', 'revogada_por'], true)
                    && $g['dispositivos'] !== [];
                $parcial = $parcial || $revogaParcial;
            }
            $verbo = $temAltera && $temRevoga ? 'mista' : ($temAltera ? 'altera' : 'revoga');
            $rotulo = match (true) {
                $temAltera && $temRevoga => 'altera e revoga' . ($parcial ? ' em parte' : ''),
                $temAltera => 'altera',
                $parcial => 'revoga em parte',
                default => 'revoga',
            };
            $frases = implode(' ', array_map([self::class, 'frase'], $gruposDoNo));

            $x1 = self::LARGURA / 2;
            $y1 = $inversa ? $y - self::ALTURA_CAIXA / 2 : $baseCentro;
            $x2 = self::LARGURA / 2;
            $y2 = $inversa ? $baseCentro : $y - self::ALTURA_CAIXA / 2;
            $arestas .= '<line class="gl-aresta gl-aresta--' . $verbo . '" x1="' . self::n($x1) . '" y1="' . self::n($y1)
                . '" x2="' . self::n($x2) . '" y2="' . self::n($y2) . '" marker-end="url(#gl-seta-' . $verbo . ')">'
                . '<title>' . e($frases) . '</title></line>';
            $ty = ($y1 + $y2) / 2 + 4;
            $rotulos .= '<text class="gl-rotulo" x="' . self::n(self::LARGURA / 2 + 10) . '" y="' . self::n($ty)
                . '" text-anchor="start">' . e($rotulo) . '<title>' . e($frases) . '</title></text>';

            $alvo = $no['alvo'];
            $rotuloNo = self::corta((string) $alvo['rotulo'], 34);
            $nota = $alvo['id'] !== null ? 'no acervo' : 'fora do catálogo';
            $dentro = '<rect class="gl-caixa" x="' . self::n($xAlvo) . '" y="' . self::n($y - self::ALTURA_CAIXA / 2)
                . '" width="' . self::CAIXA_ALVO . '" height="' . self::ALTURA_CAIXA . '" rx="10"/>'
                . '<text class="gl-titulo" x="' . self::n($xAlvo + 16) . '" y="' . self::n($y - 2) . '">' . e($rotuloNo) . '</text>'
                . '<text class="gl-nota" x="' . self::n($xAlvo + 16) . '" y="' . self::n($y + 16) . '">' . e($nota) . '</text>';
            if ($alvo['id'] !== null) {
                $caixas .= '<a class="gl-no gl-no--link" href="/leis/' . e((string) $alvo['id']) . '">'
                    . '<title>' . e($alvo['rotulo'] . ' — abrir a ficha') . '</title>' . $dentro . '</a>';
            } else {
                $caixas .= '<g class="gl-no gl-no--fora"><title>'
                    . e($alvo['rotulo'] . ' — fora do catálogo do piloto; veja a publicação de origem') . '</title>'
                    . $dentro . '</g>';
            }
        }

        $centro = '<g class="gl-no gl-no--atual">'
            . '<rect class="gl-caixa gl-caixa--atual" x="' . self::n($xCentro) . '" y="' . self::n($yCentro - self::ALTURA_CAIXA / 2)
            . '" width="' . self::CAIXA_CENTRO . '" height="' . self::ALTURA_CAIXA . '" rx="10"/>'
            . '<text class="gl-titulo" x="' . self::n($xCentro + 16) . '" y="' . self::n($yCentro - 2) . '">'
            . e(self::corta(Leis::rotulo($lei), 30)) . '</text>'
            . '<text class="gl-nota" x="' . self::n($xCentro + 16) . '" y="' . self::n($yCentro + 16) . '">esta lei</text></g>';

        $frases = implode(' ', array_map([self::class, 'frase'], $grupos));
        $resumo = count($grupos) . (count($grupos) === 1 ? ' relação' : ' relações');
        return '<svg class="gl-svg" role="img" aria-labelledby="gl-titulo gl-desc" viewBox="0 0 ' . self::LARGURA . ' '
            . self::n($altura) . '" preserveAspectRatio="xMidYMid meet" focusable="false">'
            . '<title id="gl-titulo">Grafo das relações da ' . e(Leis::rotulo($lei)) . ' com outras leis</title>'
            . '<desc id="gl-desc">' . e($resumo . '. ' . $frases
                . ' A lista ao lado repete o mesmo conteúdo, com o artigo e a publicação que sustentam cada relação.') . '</desc>'
            . '<defs>'
            . '<marker id="gl-seta-altera" viewBox="0 0 10 8" refX="9" refY="4" markerWidth="10" markerHeight="8" markerUnits="userSpaceOnUse" orient="auto">'
            . '<path class="gl-seta gl-seta--altera" d="M0,0 L10,4 L0,8 z"/></marker>'
            . '<marker id="gl-seta-revoga" viewBox="0 0 10 8" refX="9" refY="4" markerWidth="10" markerHeight="8" markerUnits="userSpaceOnUse" orient="auto">'
            . '<path class="gl-seta gl-seta--revoga" d="M0,0 L10,4 L0,8 z"/></marker>'
            . '<marker id="gl-seta-mista" viewBox="0 0 10 8" refX="9" refY="4" markerWidth="10" markerHeight="8" markerUnits="userSpaceOnUse" orient="auto">'
            . '<path class="gl-seta gl-seta--mista" d="M0,0 L10,4 L0,8 z"/></marker>'
            . '</defs>' . $arestas . $rotulos . $caixas . $centro . '</svg>';
    }

    /** A frase inteira da relação, para o `<title>` e para a descrição do SVG. */
    public static function frase(array $g): string
    {
        $alvo = (string) $g['alvo']['rotulo'];
        $dispositivos = $g['dispositivos'] !== [];
        return match ($g['sentido']) {
            'altera' => 'Esta lei altera a ' . $alvo . '.',
            'revoga' => 'Esta lei ' . ($dispositivos ? 'revoga dispositivos da ' : 'revoga a ') . $alvo . '.',
            'alterada_por' => 'A ' . $alvo . ' altera esta lei.',
            default => 'A ' . $alvo . ($dispositivos ? ' revoga dispositivos desta lei.' : ' revoga esta lei.'),
        };
    }

    /** Número geométrico curto (sem depender de locale). */
    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }

    private static function corta(string $texto, int $limite): string
    {
        return mb_strlen($texto) > $limite ? rtrim(mb_substr($texto, 0, $limite - 1)) . '…' : $texto;
    }
}
