<?php

declare(strict_types=1);

final class Leis
{
    private const INDICE = __DIR__ . '/dados/leis/indice.json';
    private const BUSCA = __DIR__ . '/dados/leis/busca.txt';
    private const TEXTOS = __DIR__ . '/dados/leis/texto/';

    /** O catálogo, por id. O texto de cada lei fica fora dele, para não carregar 15 MB por página. */
    public static function catalogo(): array
    {
        static $catalogo = null;
        if ($catalogo === null) {
            $dados = json_decode(
                file_get_contents(self::INDICE), true, 512, JSON_THROW_ON_ERROR);
            $catalogo = array_column($dados['leis'], null, 'id');
        }
        return $catalogo;
    }

    /** @return array{gerado_em:string,fonte:string,total:int,com_texto:int,com_veto:int,com_relacoes:int,numero_repetido:int,por_ano:array} */
    public static function meta(): array
    {
        static $meta = null;
        if ($meta === null) {
            $dados = json_decode(
                file_get_contents(self::INDICE), true, 512, JSON_THROW_ON_ERROR);
            $meta = $dados['meta'] ?? [];
        }
        return $meta;
    }

    /** Anexa o texto da publicação, lido só quando a ficha abre. */
    public static function carregar(array $lei): array
    {
        static $cache = [];
        $ano = (int) $lei['ano'];
        if (!isset($cache[$ano])) {
            $arquivo = self::TEXTOS . $ano . '.json';
            $cache[$ano] = is_file($arquivo)
                ? json_decode(file_get_contents($arquivo), true, 512, JSON_THROW_ON_ERROR)
                : [];
        }
        return $lei + ($cache[$ano][$lei['id']] ?? ['texto' => '', 'veto' => '']);
    }

    /**
     * Busca por número ou por termos do texto.
     *
     * Número vem primeiro e é exato: 5 mil leis não podem depender de ranking.
     * Termos leem `busca.txt`, uma linha por lei com o texto já sem acento e em
     * minúsculas — o arquivo é lido em fluxo, sem decodificar 15 MB de JSON na
     * memória a cada consulta. Quem casa no título ou na ementa vem antes de
     * quem casa só no corpo.
     */
    public static function buscar(array $leis, string $busca, string $tipo, string $ano = ''): array
    {
        $consulta = self::normalizar($busca);
        $filtra = static fn (array $lei): bool =>
            ($tipo === '' || $lei['tipo'] === $tipo) && ($ano === '' || (string) $lei['ano'] === $ano);

        if ($consulta === '') {
            return array_values(array_filter($leis, $filtra));
        }

        $numero = [];
        preg_match('/^(?:(lei complementar|lei ordinaria|lei|lc)\s+)?(?:n[.º°o]*\s+)?([\d.]+)(?:\s*\/\s*(\d{4}))?$/', $consulta, $numero);
        if ($numero) {
            $tipoConsulta = match ($numero[1]) {
                'lc', 'lei complementar' => 'complementar',
                'lei ordinaria' => 'ordinaria',
                default => '',
            };
            $resultado = [];
            foreach ($leis as $lei) {
                if (!$filtra($lei)) {
                    continue;
                }
                if ((int) str_replace('.', '', $numero[2]) === $lei['numero']
                    && (!isset($numero[3]) || (int) $numero[3] === $lei['ano'])
                    && ($tipoConsulta === '' || $tipoConsulta === $lei['tipo'])) {
                    $resultado[] = $lei;
                }
            }
            return $resultado;
        }

        $termos = preg_split('/[^a-z0-9]+/', $consulta, -1, PREG_SPLIT_NO_EMPTY);
        $pontos = [];
        $arquivo = fopen(self::BUSCA, 'rb');
        if ($arquivo === false) {
            return [];
        }
        while (($linha = fgets($arquivo)) !== false) {
            $campos = explode("\t", $linha, 3);
            if (count($campos) < 3) {
                continue;
            }
            [$identificador, $curto, $texto] = $campos;
            $lei = $leis[$identificador] ?? null;
            if ($lei === null || !$filtra($lei)) {
                continue;
            }
            foreach ($termos as $termo) {
                if (!str_contains($curto, $termo) && !str_contains($texto, $termo)) {
                    continue 2;
                }
            }
            $pontos[$identificador] = 0;
            foreach ($termos as $termo) {
                if (str_contains($curto, $termo)) {
                    $pontos[$identificador] += 2;
                }
            }
        }
        fclose($arquivo);

        $ids = array_keys($pontos);
        usort($ids, static fn (string $a, string $b): int =>
            [$pontos[$b], $leis[$b]['ano'], $leis[$b]['numero']]
            <=> [$pontos[$a], $leis[$a]['ano'], $leis[$a]['numero']]);
        return array_map(static fn (string $id): array => $leis[$id], $ids);
    }

    private static function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        return strtr($texto, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o',
            'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
        ]);
    }

    /** Rótulo curto e estável: "Lei nº 11.182/2026", "Lei Complementar nº 226/2025". */
    public static function rotulo(array $lei): string
    {
        $numero = number_format((int) $lei['numero'], 0, ',', '.');
        return ($lei['tipo'] === 'complementar' ? 'Lei Complementar' : 'Lei') . ' nº ' . $numero . '/' . $lei['ano'];
    }

    /**
     * As relações da lei, agrupadas por sentido e alvo.
     *
     * Uma lei altera a outra em mais de um artigo: a 11.246 mexe na ementa, no
     * art. 2º e no art. 4º da 2.174. Três declarações viram uma linha só, com os
     * dispositivos juntos — senão a lista repete o mesmo alvo e o grafo desenha
     * três setas para o mesmo nó.
     *
     * O sentido inverso ("foi alterada por") é calculado aqui, e não gravado no
     * catálogo: quem declara é sempre a lei que altera, e uma relação escrita
     * dos dois lados seria uma segunda fonte para o mesmo fato, livre para
     * divergir. O alvo só ganha ficha local quando tipo, número e ano batem com
     * **uma única** lei do catálogo; sem ano não há identidade confirmada, e com
     * duas ocorrências da mesma numeração o vínculo fica só como referência —
     * ambiguidade resolvida na sorte é pior que ambiguidade declarada.
     *
     * @return list<array{sentido:string,alvo:array,dispositivos:list<string>,origem:?array,publicacao:array,declarante:array}>
     */
    public static function relacoes(array $leis, array $lei): array
    {
        $indice = [];
        foreach ($leis as $outra) {
            $indice[$outra['tipo'] . '|' . (int) $outra['numero'] . '|' . (int) $outra['ano']][] = $outra;
        }

        $grupos = [];
        foreach (($lei['relacoes'] ?? []) as $r) {
            $alvo = self::alvoDaRelacao($r, $indice);
            $chave = $r['sentido'] . '|' . $alvo['tipo'] . '|' . $alvo['numero'] . '|' . ($alvo['ano'] ?? '');
            $grupos[$chave] ??= [
                'sentido' => (string) $r['sentido'], 'alvo' => $alvo, 'dispositivos' => [],
                'origem' => null, 'publicacao' => self::publicacao($lei), 'declarante' => $lei,
            ];
            self::juntarRelacao($grupos[$chave], $r);
        }

        foreach ($leis as $outra) {
            if ($outra['id'] === $lei['id']) {
                continue;
            }
            foreach (($outra['relacoes'] ?? []) as $r) {
                if (!self::apontaPara($r, $lei)) {
                    continue;
                }
                $sentido = $r['sentido'] === 'altera' ? 'alterada_por' : 'revogada_por';
                $alvo = [
                    'id' => $outra['id'], 'tipo' => $outra['tipo'], 'numero' => (int) $outra['numero'],
                    'ano' => (int) $outra['ano'], 'rotulo' => self::rotulo($outra),
                ];
                $chave = $sentido . '|' . $alvo['tipo'] . '|' . $alvo['numero'] . '|' . $alvo['ano'];
                $grupos[$chave] ??= [
                    'sentido' => $sentido, 'alvo' => $alvo, 'dispositivos' => [],
                    'origem' => null, 'publicacao' => self::publicacao($outra), 'declarante' => $outra,
                ];
                self::juntarRelacao($grupos[$chave], $r);
            }
        }

        $ordem = ['altera' => 0, 'revoga' => 1, 'alterada_por' => 2, 'revogada_por' => 3];
        uasort($grupos, static fn (array $a, array $b): int =>
            [$ordem[$a['sentido']] ?? 9, $a['alvo']['rotulo']] <=> [$ordem[$b['sentido']] ?? 9, $b['alvo']['rotulo']]);
        return array_values($grupos);
    }

    /** @return array{id:?string,tipo:string,numero:int,ano:?int,rotulo:string} */
    private static function alvoDaRelacao(array $r, array $indice): array
    {
        $alvo = [
            'id' => null,
            'tipo' => (string) ($r['tipo_alvo'] ?? ''),
            'numero' => (int) ($r['numero_alvo'] ?? 0),
            'ano' => isset($r['ano_alvo']) ? (int) $r['ano_alvo'] : null,
            'rotulo' => trim((string) ($r['alvo'] ?? '')),
        ];
        if ($alvo['ano'] !== null) {
            $chave = $alvo['tipo'] . '|' . $alvo['numero'] . '|' . $alvo['ano'];
            $candidatas = $indice[$chave] ?? [];
            $alvo['id'] = count($candidatas) === 1 ? $candidatas[0]['id'] : null;
        }
        return $alvo;
    }

    /** A declaração diz respeito a esta lei? Tipo, número e ano, os três. */
    private static function apontaPara(array $r, array $lei): bool
    {
        return (string) ($r['tipo_alvo'] ?? '') === (string) $lei['tipo']
            && (int) ($r['numero_alvo'] ?? 0) === (int) $lei['numero']
            && (int) ($r['ano_alvo'] ?? 0) === (int) $lei['ano'];
    }

    /** Funde a declaração no grupo: dispositivos em ordem e a origem mais específica. */
    private static function juntarRelacao(array &$grupo, array $r): void
    {
        $dispositivo = trim((string) ($r['dispositivo'] ?? ''));
        if ($dispositivo !== '' && !in_array($dispositivo, $grupo['dispositivos'], true)) {
            $grupo['dispositivos'][] = $dispositivo;
        }
        $origem = [
            'artigo' => (string) ($r['artigo'] ?? ''),
            'trecho' => (string) ($r['trecho'] ?? ''),
            'dispositivo' => $dispositivo !== '' ? $dispositivo : null,
        ];
        if ($grupo['origem'] === null
            || ($grupo['origem']['dispositivo'] === null && $origem['dispositivo'] !== null)) {
            $grupo['origem'] = $origem;
        }
    }

    /** @return array{edicao:string,pagina:int,materia:string,pdf:string} */
    private static function publicacao(array $lei): array
    {
        return [
            'edicao' => (string) $lei['edicao'],
            'pagina' => (int) $lei['pagina'],
            'materia' => (string) $lei['materia'],
            'pdf' => (string) $lei['pdf'],
        ];
    }
}
