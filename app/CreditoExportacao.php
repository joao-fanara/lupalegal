<?php

declare(strict_types=1);

/** Cada arquivo representa uma tabela da página, usando as mesmas consultas e limites. */
final class CreditoExportacao
{
    public const TABELAS = ['serie', 'zoom', 'secti', 'grupos', 'cobertura', 'decretos'];

    public static function tabela(string $nome, array $f): array
    {
        if (!in_array($nome, self::TABELAS, true)) {
            throw new InvalidArgumentException('Tabela de crédito desconhecida.');
        }
        foreach (['ano', 'uo', 'zoom', 'todos'] as $chave) {
            if (isset($f[$chave]) && !is_scalar($f[$chave])) {
                $f[$chave] = '';
            }
        }
        $h = Credito::serie();
        $anos = $h['serie'] ? array_values(array_filter($h['anos'], static fn (int $a): bool => $a >= min(array_keys($h['serie'])))) : $h['anos'];
        $anoZoom = (int) ($f['zoom'] ?? 0);
        if (!in_array($anoZoom, $anos, true)) {
            $anoZoom = $anos ? max($anos) : (int) date('Y');
        }
        $t = ['titulo' => '', 'cabecalho' => [], 'linhas' => [], 'moeda' => [], 'contexto' => 'Série histórica do sistema SECTI'];
        if ($nome === 'serie') {
            $t['titulo'] = 'Série histórica por unidade';
            $t['cabecalho'] = ['Movimento', 'Unidade', 'UO', ...array_map('strval', $anos)];
            $t['moeda'] = array_keys(array_slice($t['cabecalho'], 3, null, true));
            foreach (['acrescimo' => 'Acréscimo', 'reducao' => 'Redução'] as $sentido => $rotulo) {
                foreach (Credito::UOS as $cod => $sigla) {
                    $t['linhas'][] = [$rotulo, $sigla, (string) $cod, ...array_map(static fn (int $a): ?float => $h['serie'][$a][$cod][$sentido] ?? null, $anos)];
                }
                $t['linhas'][] = [$rotulo, 'Sistema', null, ...array_map(static fn (int $a): ?float =>
                    isset($h['serie'][$a]) ? array_sum(array_column($h['serie'][$a], $sentido)) : null, $anos)];
            }
            $t['linhas'][] = ['Saldo', 'Sistema', null, ...array_map(static fn (int $a): ?float =>
                isset($h['serie'][$a]) ? array_sum(array_column($h['serie'][$a], 'acrescimo')) - array_sum(array_column($h['serie'][$a], 'reducao')) : null, $anos)];
        } elseif ($nome === 'grupos') {
            $t['titulo'] = 'Por tipo de despesa (acréscimo)';
            $t['cabecalho'] = ['Grupo', ...array_map('strval', $anos)];
            $t['moeda'] = array_keys(array_slice($t['cabecalho'], 1, null, true));
            foreach (Credito::GRUPOS as $g => $rotulo) {
                $t['linhas'][] = [$rotulo, ...array_map(static fn (int $a): ?float => $h['grupos'][$a][$g]['acrescimo'] ?? null, $anos)];
            }
        } elseif ($nome === 'cobertura') {
            $t['titulo'] = 'Quanto do Diário foi lido';
            $t['cabecalho'] = ['Ano', 'Decretos de crédito', 'Com anexo verificado', 'Valor declarado nos decretos'];
            $t['moeda'] = [3];
            foreach ($h['anos'] as $a) {
                $c = $h['cobertura'][$a] ?? [];
                $t['linhas'][] = [$a, $c['decretos'] ?? null, $c['com_anexo'] ?? null, $c['declarado'] ?? null];
            }
        } elseif ($nome === 'zoom') {
            $z = Credito::zoom($anoZoom);
            $t['titulo'] = 'Ano a ano, decreto a decreto';
            $t['contexto'] = 'Ano de publicação: ' . $anoZoom . ' · Sistema SECTI · Republicações contadas uma vez';
            $t['cabecalho'] = ['Decreto', 'Publicado', 'Data do decreto', 'Valor declarado'];
            foreach (['Acréscimo', 'Redução'] as $sentido) {
                foreach (Credito::UOS as $cod => $sigla) {
                    $t['cabecalho'][] = $sentido . ' ' . $sigla . ' (' . $cod . ')';
                }
            }
            array_push($t['cabecalho'], 'Acréscimo sistema', 'Redução sistema', 'Acumulado acréscimo', 'Acumulado redução', 'Status do anexo');
            $t['moeda'] = range(3, 23);
            foreach ($z['decretos'] as $d) {
                $t['linhas'][] = [(string) $d['numero'], $d['data_pub'], $d['data_decreto'], $d['declarado'],
                    ...array_values($d['acr']), ...array_values($d['red']), $d['acr_total'], $d['red_total'],
                    $d['acumulado_acr'], $d['acumulado_red'], $d['status']];
            }
            $totais = [];
            foreach (['acr', 'red'] as $sentido) {
                foreach (Credito::UOS as $cod => $sigla) {
                    $valores = array_filter(array_column(array_column($z['decretos'], $sentido), $cod), static fn ($v): bool => $v !== null);
                    $totais[] = $valores ? array_sum($valores) : null;
                }
            }
            $lido = count(array_filter($z['decretos'], static fn (array $d): bool => $d['acr_total'] !== null)) > 0;
            $t['linhas'][] = ['Total verificado no ano', null, null, null, ...$totais,
                $lido ? $z['acr_ano'] : null, $lido ? $z['red_ano'] : null,
                $lido ? $z['acr_ano'] : null, $lido ? $z['red_ano'] : null, null];
        } elseif ($nome === 'secti') {
            $t['titulo'] = 'Linhas da SECTI';
            $t['contexto'] = 'Ano de publicação: ' . $anoZoom . ' · UO 40010 · Só anexos de crédito bons';
            $t['cabecalho'] = ['Decreto', 'Publicado', 'Programa de trabalho', 'Nome do programa', 'Natureza', 'Tipo de despesa', 'Fonte', 'Sentido', 'Valor'];
            $t['moeda'] = [8];
            foreach (Credito::linhasDoAno($anoZoom, '40010') as $l) {
                $t['linhas'][] = [(string) $l['numero'], $l['data_pub'], (string) $l['programa'], (string) ($l['programa_nome'] ?? ''), (string) $l['natureza'],
                    Credito::GRUPOS[$l['grupo']] ?? $l['grupo'], (string) $l['fonte'], $l['sentido'], (float) $l['valor']];
            }
        } else {
            $ano = in_array((int) ($f['ano'] ?? ''), $h['anos'], true) ? (string) $f['ano'] : '';
            $uo = isset(Credito::UOS[(string) ($f['uo'] ?? '')]) ? (string) $f['uo'] : '';
            $todos = ($f['todos'] ?? '') === '1';
            $t['titulo'] = 'Decretos de crédito';
            $t['contexto'] = 'Ano: ' . ($ano ?: 'todos') . ' · Unidade: ' . ($uo ? Credito::UOS[$uo] : 'sistema')
                . ' · ' . ($todos ? 'Todos os órgãos' : 'Recorte do sistema SECTI') . ' · Até 300 publicações, como na página';
            $t['cabecalho'] = ['Decreto', 'Publicado', 'Para quem', 'Valor declarado', 'Acréscimo do sistema (lido)', 'Anexo'];
            $t['moeda'] = [3, 4];
            foreach (Credito::decretos(['ano' => $ano, 'uo' => $uo, 'todos' => $todos], 300) as $d) {
                $t['linhas'][] = [(string) $d['numero'], $d['data_pub'], $d['e_global'] ? 'Diversos órgãos' : $d['beneficiario'],
                    $d['valor_declarado'] !== null ? (float) $d['valor_declarado'] : null,
                    $d['acr'] !== null ? (float) $d['acr'] : null, $d['status']];
            }
        }
        return $t;
    }
}
