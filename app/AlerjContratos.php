<?php

/**
 * Contratos em vigor da ALERJ (alerj_contrato, tools/doerj_alerj_contratos.py) cruzados com o SIGA, a Receita, as sanções e os vínculos.
 *
 * Mostra quem fornece à ALERJ (Poder Legislativo) e também ao Executivo, com que sanções e vínculos. Leitura pura, como Emendas: não
 * cria fator, não muda peso, score nem padrão. Contratar com a ALERJ não é indício. A página da ALERJ não traz data de início nem de fim.
 */
declare(strict_types=1);

final class AlerjContratos
{
    public const FILTROS = ['todos', 'executivo', 'sancao', 'vinculo', 'fora'];

    /** Aviso das duas telas. $carga: data (AAAA-MM-DD) da última carga, ou null. */
    public static function aviso(?string $carga): string
    {
        return 'Contratos em vigor publicados pela ALERJ, lidos em ' . ($carga ? date('d/m/Y', (int) strtotime($carga)) : 'data não carregada')
            . '. A ALERJ é o Poder Legislativo: contratar com ela não é indício e não entra no score.'
            . ' A página da ALERJ não traz data de início nem de fim; por isso não dá para saber se um contrato foi assinado durante uma sanção.';
    }

    /** Última carga: ['data_extracao' => 'AAAA-MM-DD', 'linhas' => n, 'carregado_em' => ...] ou null. */
    public static function carga(): ?array
    {
        return self::tolerante(static fn (): ?array => Banco::um("SELECT data_extracao, linhas, carregado_em FROM siga_extracao WHERE arquivo = 'ALERJ-CONTRATOS'"), null);
    }

    /** Contratos da raiz (8 dígitos): os vigentes (vistos na última carga) primeiro, depois por valor. Cada um leva 'vigente' (bool). */
    public static function porRaiz(string $raiz): array
    {
        if (!preg_match('/^\d{8}$/', $raiz)) {
            return [];
        }
        $linhas = self::tolerante(static fn (): array => Banco::todos(
            'SELECT c.*, (c.visto_ultimo = (SELECT MAX(visto_ultimo) FROM alerj_contrato)) AS vigente FROM alerj_contrato c WHERE c.cnpj LIKE ?'
            . ' ORDER BY vigente DESC, c.valor DESC, c.id', [$raiz . '%']), []);
        foreach ($linhas as &$l) {
            $l['vigente'] = (bool) $l['vigente'];
        }
        return $linhas;
    }

    /**
     * Uma linha por raiz de CNPJ contratada. $riscos: o score por empresa já lido (para o teste); sem ele, o do cache, se existir.
     *
     * @param string $filtro todos|executivo|sancao|vinculo|fora
     * @return array{linhas:list<array<string,mixed>>,resumo:array<string,mixed>}
     */
    public static function lista(string $filtro = 'todos', ?array $riscos = null): array
    {
        $vazio = ['linhas' => [], 'resumo' => ['raizes' => 0, 'contratos' => 0, 'valor' => 0.0, 'com_siga' => 0, 'valor_siga' => 0.0,
            'com_sancao' => 0, 'com_vinculo' => 0, 'carga' => null, 'descartados' => 0, 'carregada' => false]];
        return self::tolerante(static fn (): array => self::montar($filtro, $riscos), $vazio);
    }

    private static function montar(string $filtro, ?array $riscos): array
    {
        $ultimo = '(SELECT MAX(visto_ultimo) FROM alerj_contrato)';
        $raizes = 'SELECT LEFT(cnpj, 8) FROM alerj_contrato';
        $linhas = [];
        foreach (Banco::todos('SELECT LEFT(c.cnpj, 8) AS raiz, COUNT(*) AS n, SUM(c.valor) AS valor, SUM(c.visto_ultimo = ' . $ultimo . ') AS vigentes,'
            . ' MIN(c.contratado) AS contratado, MIN(r.razao_social) AS razao FROM alerj_contrato c LEFT JOIN empresa_receita r ON r.raiz = LEFT(c.cnpj, 8)'
            . ' GROUP BY LEFT(c.cnpj, 8)') as $b) {
            $linhas[(string) $b['raiz']] = [
                'raiz' => (string) $b['raiz'], 'nome' => (string) (($b['razao'] ?? '') !== '' ? $b['razao'] : $b['contratado']),
                'contratos' => (int) $b['n'], 'valor' => (float) $b['valor'], 'vigentes' => (int) $b['vigentes'],
                'modalidades' => [], 'objetos' => [], 'n_siga' => 0, 'valor_siga' => 0.0, 'n_sancoes' => 0, 'sancao_vigente' => false,
                'vinculos' => 0, 'nivel' => null,
            ];
        }
        foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, modalidade, objeto FROM alerj_contrato ORDER BY valor DESC, id') as $x) {
            $l = &$linhas[$x['raiz']];
            if (($x['modalidade'] ?? '') !== '') {
                $l['modalidades'][(string) $x['modalidade']] = true;
            }
            if (($x['objeto'] ?? '') !== '' && count($l['objetos']) < 3) {
                $l['objetos'][(string) $x['objeto']] = true;
            }
            unset($l);
        }
        foreach (Banco::todos('SELECT LEFT(s.cnpj, 8) AS raiz, COUNT(*) AS n, SUM(s.valor_total) AS v FROM siga_contrato s'
            . ' WHERE CHAR_LENGTH(s.cnpj) = 14 AND LEFT(s.cnpj, 8) IN (' . $raizes . ') AND ' . Empresas::sigaValido('s.')
            . ' GROUP BY LEFT(s.cnpj, 8)') as $c) {
            if (isset($linhas[$c['raiz']])) {
                $linhas[$c['raiz']]['n_siga'] = (int) $c['n'];
                $linhas[$c['raiz']]['valor_siga'] = (float) $c['v'];
            }
        }
        // Pares de vínculo (empresa_vinculo) com a raiz, de qualquer tipo: cada par (a, b) conta uma vez, mesmo com vários tipos.
        foreach (Banco::todos('SELECT raiz, COUNT(*) AS n FROM (SELECT raiz_a AS raiz, raiz_b AS outra FROM empresa_vinculo WHERE raiz_a IN (' . $raizes . ')'
            . ' UNION SELECT raiz_b, raiz_a FROM empresa_vinculo WHERE raiz_b IN (' . $raizes . ')) p GROUP BY raiz') as $v) {
            if (isset($linhas[$v['raiz']])) {
                $linhas[$v['raiz']]['vinculos'] = (int) $v['n'];
            }
        }
        $riscos ??= Empresas::riscosSeEmCache();
        $niveis = [];
        foreach (($riscos['itens'] ?? []) as $i) {
            $niveis[(string) ($i['raiz'] ?? '')] = (string) ($i['nivel'] ?? '');
        }
        $saida = [];
        foreach ($linhas as $raiz => $l) {
            $sancoes = Empresas::sancoesDe((string) $raiz);
            $l['n_sancoes'] = count($sancoes);
            $l['sancao_vigente'] = (bool) array_filter($sancoes, static fn (array $s): bool => !empty($s['vigente']));
            $l['nivel'] = ($niveis[$raiz] ?? '') !== '' ? $niveis[$raiz] : null;
            $l['modalidades'] = array_keys($l['modalidades']);
            $l['objetos'] = array_keys($l['objetos']);
            $saida[] = $l;
        }
        usort($saida, static fn (array $x, array $y): int => $y['valor'] <=> $x['valor']);

        $carga = self::carga();
        $vigentesTotal = (int) array_sum(array_column($saida, 'vigentes'));
        $comSiga = array_filter($saida, static fn (array $l): bool => $l['n_siga'] > 0);
        $resumo = [
            'raizes' => count($saida), 'contratos' => (int) array_sum(array_column($saida, 'contratos')),
            'valor' => (float) array_sum(array_column($saida, 'valor')),
            'com_siga' => count($comSiga), 'valor_siga' => (float) array_sum(array_column($comSiga, 'valor_siga')),
            'com_sancao' => count(array_filter($saida, static fn (array $l): bool => $l['n_sancoes'] > 0)),
            'com_vinculo' => count(array_filter($saida, static fn (array $l): bool => $l['vinculos'] > 0)),
            'carga' => $carga['data_extracao'] ?? null, 'carregada' => $saida !== [],
            // lidos na última carga menos os gravados: documento que não é CNPJ válido (a carga só grava os válidos)
            'descartados' => $carga ? max(0, (int) $carga['linhas'] - $vigentesTotal) : 0,
        ];
        $saida = match ($filtro) {
            'executivo' => array_values(array_filter($saida, static fn (array $l): bool => $l['n_siga'] > 0)),
            'sancao' => array_values(array_filter($saida, static fn (array $l): bool => $l['n_sancoes'] > 0)),
            'vinculo' => array_values(array_filter($saida, static fn (array $l): bool => $l['vinculos'] > 0)),
            'fora' => array_values(array_filter($saida, static fn (array $l): bool => $l['vigentes'] === 0)),
            default => $saida,
        };
        return ['linhas' => $saida, 'resumo' => $resumo];
    }

    /** Sem a migração 078 (tabela inexistente) devolve o padrão, sem quebrar a tela; qualquer outro erro do banco continua aparecendo. */
    private static function tolerante(callable $f, mixed $padrao): mixed
    {
        try {
            return $f();
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            return $padrao;
        }
    }
}
