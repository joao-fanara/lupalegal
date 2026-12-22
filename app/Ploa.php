<?php
declare(strict_types=1);

/**
 * PLOA (Projeto de Lei Orçamentária Anual) por pasta. Sem banco: lê `app/dados/ploa-AAAA.json` (gerado por
 * `tools/ploa_extrair.py`). Todos os anos presentes entram; nada é amarrado a um ano.
 *
 * Estrutura de cada arquivo: {ano, projeto, unidade, fonte, total, orgaos:[{codigo, nome, poder, total, tesouro, outras,
 * uos:[{codigo, nome, total, pagina_pdf}], uos_incluem_reserva}]}; o item codigo "reserva" é a Reserva de Contingência.
 * Em alguns órgãos a soma das UOs passa do total do órgão: `uos_incluem_reserva` é a diferença (o Volume II aloca parte da
 * Reserva dentro dessas UOs).
 *
 * Os valores da função 19 (Ciência e Tecnologia) e do mínimo da FAPERJ ficam em `ploa-AAAA-secti.json`, conferidos à mão no
 * PDF; o nome não casa com o padrão dos anos de propósito.
 *
 * As etapas da votação (proposta, aprovada pela Alerj e, quando houver, sancionada) ficam em `ploa-AAAA-etapas.json`, sem tocar
 * na proposta por órgão.
 */
final class Ploa
{
    public const PODERES = ['Executivo' => 'Poder Executivo', 'Legislativo' => 'Poder Legislativo', 'Judiciário' => 'Poder Judiciário',
        'MP' => 'Ministério Público', 'DPGE' => 'Defensoria Pública'];

    /** Pasta dos arquivos; a prova HTTP usa uma cópia da aplicação, então não precisa trocá-la. */
    public static function pasta(): string
    {
        return dirname(__DIR__) . '/app/dados';
    }

    /**
     * Os anos disponíveis, do mais antigo ao mais novo.
     *
     * @return array<int,array<string,mixed>> ano => dados
     */
    public static function anos(): array
    {
        $anos = [];
        foreach (glob(self::pasta() . '/ploa-[0-9][0-9][0-9][0-9].json') ?: [] as $arquivo) {
            $d = json_decode((string) file_get_contents($arquivo), true);
            if (is_array($d) && isset($d['ano'], $d['orgaos'], $d['total'])) {
                $anos[(int) $d['ano']] = $d;
            }
        }
        ksort($anos);
        return $anos;
    }

    /** O ano pedido, se existir; senão o mais recente. Null sem nenhum arquivo. */
    public static function escolher(mixed $pedido): ?array
    {
        $anos = self::anos();
        if (!$anos) { return null; }
        $ano = is_string($pedido) && preg_match('/^\d{4}$/D', $pedido) ? (int) $pedido : 0;
        return $anos[$ano] ?? $anos[max(array_keys($anos))];
    }

    /** O ano imediatamente anterior ao dado que tem arquivo; null se não há (então não há comparativo). */
    public static function anterior(int $ano): ?array
    {
        $antes = array_filter(array_keys(self::anos()), static fn (int $a): bool => $a < $ano);
        return $antes ? self::anos()[max($antes)] : null;
    }

    public static function orgao(array $dados, string $codigo): ?array
    {
        foreach ($dados['orgaos'] as $o) {
            if ((string) $o['codigo'] === $codigo) { return $o; }
        }
        return null;
    }

    /** A série de um órgão entre os anos: ano => órgão. */
    public static function serie(string $codigo): array
    {
        $s = [];
        foreach (self::anos() as $ano => $d) {
            if ($o = self::orgao($d, $codigo)) { $s[$ano] = $o; }
        }
        return $s;
    }

    /**
     * Os órgãos de cada poder, do maior para o menor; a Reserva de Contingência fica num grupo próprio.
     *
     * @return array<string,list<array<string,mixed>>> rótulo do poder => órgãos
     */
    public static function porPoder(array $dados): array
    {
        $g = [];
        foreach (self::PODERES as $chave => $rotulo) { $g[$rotulo] = []; }
        $g['Reserva de Contingência'] = [];
        foreach ($dados['orgaos'] as $o) {
            $grupo = $o['codigo'] === 'reserva' ? 'Reserva de Contingência' : (self::PODERES[$o['poder']] ?? $o['poder']);
            $g[$grupo][] = $o;
        }
        foreach ($g as &$lista) { usort($lista, static fn (array $a, array $b): int => $b['total'] <=> $a['total']); }
        unset($lista);
        return array_filter($g);
    }

    /** Variação percentual de $antes para $agora; null se não há base. */
    public static function variacao(int|float $antes, int|float $agora): ?float
    {
        return $antes > 0 ? 100 * ($agora - $antes) / $antes : null;
    }

    /** "R$ 6.783.141.451". */
    public static function moeda(int|float $v): string
    {
        return 'R$ ' . number_format((float) $v, 0, ',', '.');
    }

    /** "R$ 6,78 bi", "R$ 770,0 mi"; abaixo de um milhão, o valor inteiro. */
    public static function curta(int|float $v): string
    {
        $v = (float) $v;
        return match (true) {
            abs($v) >= 1e9 => 'R$ ' . number_format($v / 1e9, 2, ',', '.') . ' bi',
            abs($v) >= 1e6 => 'R$ ' . number_format($v / 1e6, 1, ',', '.') . ' mi',
            default => self::moeda($v),
        };
    }

    public static function pct(int|float $parte, int|float $todo): string
    {
        return $todo > 0 ? number_format(100 * $parte / $todo, 1, ',', '.') . '%' : '—';
    }

    /** Variação formatada com sinal: "+8,3%". */
    public static function pctVar(?float $v): string
    {
        return $v === null ? '—' : ($v >= 0 ? '+' : '−') . number_format(abs($v), 1, ',', '.') . '%';
    }

    /** Diferença em reais com sinal: "+R$ 206.117.933". */
    public static function diferenca(int $antes, int $agora): string
    {
        $d = $agora - $antes;
        return ($d > 0 ? '+' : ($d < 0 ? '−' : '')) . self::moeda(abs($d));
    }

    /**
     * As etapas do orçamento de um ano, da proposta à mais recente, ou null se o ano não tem o arquivo, só tem a proposta ou
     * algum total não fecha (melhor não mostrar do que mostrar conta errada). O déficit é calculado aqui. `orgaos` de uma etapa
     * só passa se a soma dos órgãos fecha com a despesa e a das UOs com cada órgão: detalhamento parcial vira null.
     *
     * @return array{ano:int,versao:int,conferido_em:string,etapas:list<array<string,mixed>>}|null
     */
    public static function etapas(int $ano): ?array
    {
        $arquivo = self::pasta() . '/ploa-' . $ano . '-etapas.json';
        return is_file($arquivo) ? self::validarEtapas(json_decode((string) file_get_contents($arquivo), true)) : null;
    }

    /** A validação de etapas(), sem arquivo, para a prova. */
    public static function validarEtapas(mixed $d): ?array
    {
        if (!is_array($d) || count($d['etapas'] ?? []) < 2) { return null; }
        foreach ($d['etapas'] as &$etapa) {
            $v = $etapa['valores'];
            if ($v['despesa_fiscal'] + $v['despesa_seguridade'] !== $v['despesa'] || $v['receita_bruta'] - $v['deducoes'] !== $v['receita_liquida']) {
                return null;
            }
            $etapa['valores']['deficit'] = $v['despesa'] - $v['receita_liquida'];
            $orgaos = $etapa['orgaos'] ?? null;
            $fecha = is_array($orgaos) && array_sum(array_column($orgaos, 'total')) === $v['despesa'];
            foreach ($fecha ? $orgaos : [] as $o) {
                $fecha = $fecha && (empty($o['uos']) || array_sum(array_column($o['uos'], 'total')) === $o['total'] + (int) ($o['uos_incluem_reserva'] ?? 0));
            }
            $etapa['orgaos'] = $fecha ? $orgaos : null;
        }
        unset($etapa);
        return $d;
    }

    /** Palavras de ligação que não contam para saber se o nome de um órgão mudou. */
    private const LIGACAO = ['de', 'da', 'do', 'das', 'dos', 'e', 'em', 'a', 'o', 'estado', 'secretaria'];

    /** As palavras que contam num nome: minúsculas, sem acento, sem as de ligação, ordenadas. */
    private static function palavras(string $nome): array
    {
        $n = mb_strtolower(strtr($nome, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o',
            'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c', 'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'É' => 'E',
            'Ê' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ú' => 'U', 'Ç' => 'C']));
        $p = array_diff(array_filter(preg_split('/[^a-z0-9]+/', $n) ?: []), self::LIGACAO);
        $p = array_values(array_unique($p));
        sort($p);
        return $p;
    }

    /**
     * Critério para mostrar o nome antigo ao lado do atual: o nome mudou de forma relevante quando o conjunto de palavras
     * (sem acento, sem "de/da/do/das/dos/e/em", sem "Estado" e "Secretaria") é outro. Só grafia ("de Cidades" x "das Cidades",
     * maiúsculas, acento, pontuação) não conta.
     */
    public static function mesmoNome(string $a, string $b): bool
    {
        return self::palavras($a) === self::palavras($b);
    }

    /**
     * A série de itens entre os anos, uma linha por código: nome (o do ano mais recente em que existe, com
     * "(até AAAA: nome antigo)" se o anterior era diferente de forma relevante), valores por ano (null onde o item não existe)
     * e variação do primeiro ao último ano em que existe. Ordem: valor no ano $ordem (quem não existe nele vai depois),
     * depois o valor mais recente.
     *
     * @param array<int,list<array{codigo:int|string,nome:string,total:int}>> $porAno ano => itens, do mais antigo ao mais novo
     * @return list<array{codigo:string,nome:string,valores:array<int,?int>,primeiro:int,ultimo:int,variacao:?float}>
     */
    public static function montarSerie(array $porAno, int $ordem): array
    {
        $anos = array_keys($porAno);
        $itens = [];
        foreach ($porAno as $ano => $lista) {
            foreach ($lista as $i) {
                $itens[(string) $i['codigo']][$ano] = $i;
            }
        }
        $linhas = [];
        foreach ($itens as $codigo => $porAnoItem) {
            $existentes = array_keys($porAnoItem);
            $primeiro = min($existentes);
            $ultimo = max($existentes);
            $nome = $porAnoItem[$ultimo]['nome'];
            for ($k = count($existentes) - 2; $k >= 0; $k--) {
                $a = $existentes[$k];
                if (!self::mesmoNome($porAnoItem[$a]['nome'], $nome)) {
                    $nome .= ' (até ' . $a . ': ' . $porAnoItem[$a]['nome'] . ')';
                    break;
                }
            }
            $valores = [];
            foreach ($anos as $a) { $valores[$a] = isset($porAnoItem[$a]) ? (int) $porAnoItem[$a]['total'] : null; }
            $linhas[] = ['codigo' => (string) $codigo, 'nome' => $nome, 'valores' => $valores, 'primeiro' => $primeiro, 'ultimo' => $ultimo,
                'variacao' => $primeiro < $ultimo ? self::variacao($valores[$primeiro], $valores[$ultimo]) : null];
        }
        usort($linhas, static fn (array $x, array $y): int =>
            [$y['valores'][$ordem] ?? -1, $y['valores'][$y['ultimo']]] <=> [$x['valores'][$ordem] ?? -1, $x['valores'][$x['ultimo']]]);
        return $linhas;
    }

    /** A série de todos os órgãos entre os anos (a Reserva de Contingência entra como um item). */
    public static function serieOrgaos(int $ordem): array
    {
        return self::montarSerie(array_map(static fn (array $d): array => $d['orgaos'], self::anos()), $ordem);
    }

    /** A série das unidades orçamentárias de um órgão entre os anos. */
    public static function serieUos(string $codigo, int $ordem): array
    {
        $porAno = [];
        foreach (self::anos() as $ano => $d) {
            if (($o = self::orgao($d, $codigo)) && !empty($o['uos'])) { $porAno[$ano] = $o['uos']; }
        }
        return self::montarSerie($porAno, $ordem);
    }

    /**
     * Colunas verticais empilhadas (Tesouro, outras fontes), uma por item, com o valor em cima e o rótulo embaixo, em SVG.
     * `$descricao` vai no aria-label com os valores, porque o leitor de tela não lê os textos de dentro do SVG.
     *
     * @param list<array{rotulo:string,tesouro:int,outras:int}> $itens
     */
    public static function colunas(array $itens, string $descricao): string
    {
        $n = max(1, count($itens));
        $max = max(1, ...array_map(static fn (array $i): int => $i['tesouro'] + $i['outras'], $itens ?: [['tesouro' => 1, 'outras' => 0]]));
        $largura = 320; $altura = 190; $topo = 26; $base = $altura - 24;
        $faixa = $largura / $n;
        $larg = min(64.0, $faixa * 0.6);
        $svg = '<svg class="ploa-colunas" viewBox="0 0 ' . $largura . ' ' . $altura . '" role="img" aria-label="' . htmlspecialchars($descricao, ENT_QUOTES) . '">';
        foreach (array_values($itens) as $k => $i) {
            $x = round($k * $faixa + ($faixa - $larg) / 2, 2);
            $centro = round($k * $faixa + $faixa / 2, 2);
            $ht = round(($base - $topo) * $i['tesouro'] / $max, 2);
            $ho = round(($base - $topo) * $i['outras'] / $max, 2);
            $svg .= '<rect class="ploa-t" x="' . $x . '" y="' . ($base - $ht) . '" width="' . round($larg, 2) . '" height="' . $ht . '"/>'
                . '<rect class="ploa-o" x="' . $x . '" y="' . ($base - $ht - $ho) . '" width="' . round($larg, 2) . '" height="' . $ho . '"/>'
                . '<text class="ploa-col-valor" x="' . $centro . '" y="' . ($base - $ht - $ho - 6) . '" text-anchor="middle">' . htmlspecialchars(self::curta($i['tesouro'] + $i['outras'])) . '</text>'
                . '<text class="ploa-col-ano" x="' . $centro . '" y="' . ($altura - 7) . '" text-anchor="middle">' . htmlspecialchars($i['rotulo']) . '</text>';
        }
        return $svg . '</svg>';
    }

    /**
     * Uma barra empilhada (Tesouro, outras fontes) em SVG, na escala 0 a $max. Decorativa (aria-hidden): o valor vem escrito ao lado,
     * então o leitor de tela não perde nada. SVG e não `style=`, porque a CSP não deixa estilo em linha.
     */
    public static function barra(float $tesouro, float $outras, float $max): string
    {
        $max = max($max, 1.0);
        $t = round(100 * $tesouro / $max, 3);
        $o = round(100 * $outras / $max, 3);
        return '<svg class="ploa-barra" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
            . '<rect class="ploa-t" x="0" y="0" width="' . $t . '" height="10"/>'
            . '<rect class="ploa-o" x="' . $t . '" y="0" width="' . $o . '" height="10"/></svg>';
    }

    /**
     * Os valores conferidos à mão da SECTI num ano (função 19 e mínimo da FAPERJ), ou null se o ano não tem o arquivo.
     * `confere` diz se a soma das unidades bate com o total da função e se o mínimo da FAPERJ fecha.
     */
    public static function secti(int $ano): ?array
    {
        $arquivo = self::pasta() . '/ploa-' . $ano . '-secti.json';
        $d = is_file($arquivo) ? json_decode((string) file_get_contents($arquivo), true) : null;
        if (!is_array($d) || !isset($d['funcao'], $d['unidades'])) { return null; }
        $f = $d['faperj'] ?? null;
        $d['confere'] = array_sum(array_column($d['unidades'], 'total')) === $d['funcao']['total']
            && $d['funcao']['tesouro'] + $d['funcao']['outras'] === $d['funcao']['total']
            && (!$f || $f['minimo'] + $f['convenio_uniao'] === $f['total_projeto']);
        return $d;
    }
}
