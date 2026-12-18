<?php

/**
 * Emendas impositivas da ALERJ (alerj_emenda, tools/doerj_alerj_emendas.py) cruzadas com a Receita, o SIGA e as sanções.
 *
 * Mostra quais entidades privadas (associação, fundação) recebem emenda por indicação de deputado, e se têm contrato com o
 * Estado ou sanção. Leitura pura, como Sancionados: não cria fator, não muda peso, score nem padrão. Receber emenda não é indício.
 * A execução (dotação, empenhado, liquidado, pago) é da EMENDA, não do pagamento ao beneficiário.
 */
declare(strict_types=1);

final class Emendas
{
    public const FILTROS = ['todos', 'contrato', 'sancao', 'impedida'];

    /** Aviso das duas telas. $carga: data (AAAA-MM-DD) da última carga, ou null. */
    public static function aviso(?string $carga): string
    {
        return 'Dados das emendas impositivas publicados pela ALERJ em ' . ($carga ? date('d/m/Y', (int) strtotime($carga)) : 'data não carregada')
            . ". O valor pago é da emenda, não prova o repasse à entidade. Emenda 'Impedida' tem impedimento técnico, não indica irregularidade."
            . ' Receber emenda não é indício.';
    }

    /** Última carga: ['data_extracao' => 'AAAA-MM-DD', 'linhas' => n, 'carregado_em' => ...] ou null. */
    public static function carga(): ?array
    {
        return self::tolerante(static fn (): ?array => Banco::um("SELECT data_extracao, linhas, carregado_em FROM siga_extracao WHERE arquivo = 'ALERJ-EMENDAS'"), null);
    }

    /** Emendas da raiz (8 dígitos), do exercício mais recente ao mais antigo. */
    public static function porRaiz(string $raiz): array
    {
        if (!preg_match('/^\d{8}$/', $raiz)) {
            return [];
        }
        return self::tolerante(static fn (): array => Banco::todos(
            'SELECT * FROM alerj_emenda WHERE cnpj LIKE ? ORDER BY ano DESC, numero DESC, identificador DESC', [$raiz . '%']), []);
    }

    /**
     * Uma linha por raiz beneficiária PRIVADA: natureza 2xxx/3xxx na Receita; sem natureza, só se alguma emenda é da modalidade 5 (OSC),
     * marcada "sem cadastro da Receita" quando a raiz nem está em empresa_receita. Ente público (1xxx) fica fora.
     *
     * @param string $filtro todos|contrato|sancao|impedida
     * @return array{linhas:list<array<string,mixed>>,resumo:array<string,mixed>}
     */
    public static function lista(string $filtro = 'todos', int $limite = 300): array
    {
        $vazio = ['linhas' => [], 'resumo' => ['entidades' => 0, 'emendas' => 0, 'valor' => 0.0, 'com_contrato' => 0, 'com_sancao' => 0,
            'sem_receita' => 0, 'carga' => null, 'carregada' => false]];
        return self::tolerante(static fn (): array => self::montar($filtro, $limite), $vazio);
    }

    private static function montar(string $filtro, int $limite): array
    {
        $raizes = 'SELECT LEFT(cnpj, 8) FROM alerj_emenda WHERE cnpj IS NOT NULL';
        $base = Banco::todos(
            'SELECT LEFT(e.cnpj, 8) AS raiz, COUNT(*) AS emendas, SUM(e.valor) AS valor, SUM(COALESCE(e.pago, 0)) AS pago,'
            . " SUM(e.categoria = 'Impedida') AS impedidas, MAX(e.modalidade LIKE '5%') AS osc, MIN(e.beneficiario) AS beneficiario,"
            . ' MIN(r.raiz) AS na_receita, MIN(r.natureza) AS natureza, MIN(r.razao_social) AS razao'
            . ' FROM alerj_emenda e LEFT JOIN empresa_receita r ON r.raiz = LEFT(e.cnpj, 8)'
            . ' WHERE e.cnpj IS NOT NULL GROUP BY LEFT(e.cnpj, 8)');
        $linhas = [];
        foreach ($base as $b) {
            $nat = (string) ($b['natureza'] ?? '');
            if (!(preg_match('/^[23]/', $nat) === 1 || ($nat === '' && (int) $b['osc'] === 1))) {
                continue;
            }
            $linhas[(string) $b['raiz']] = [
                'raiz' => (string) $b['raiz'], 'nome' => (string) (($b['razao'] ?? '') !== '' ? $b['razao'] : $b['beneficiario']),
                'natureza' => $nat !== '' ? $nat : null, 'sem_receita' => $b['na_receita'] === null,
                'emendas' => (int) $b['emendas'], 'valor' => (float) $b['valor'], 'pago' => (float) $b['pago'],
                'autores' => [], 'orgaos' => [], 'impedidas' => (int) $b['impedidas'],
                'n_contratos' => 0, 'valor_contratos' => 0.0, 'unidades' => [], 'sancao' => null,
            ];
        }
        foreach (Banco::todos('SELECT DISTINCT LEFT(cnpj, 8) AS raiz, autor, orgao FROM alerj_emenda WHERE cnpj IS NOT NULL ORDER BY autor, orgao') as $x) {
            if (isset($linhas[$x['raiz']])) {
                $linhas[$x['raiz']]['autores'][(string) $x['autor']] = true;
                if ($x['orgao'] !== null && $x['orgao'] !== '') {
                    $linhas[$x['raiz']]['orgaos'][(string) $x['orgao']] = true;
                }
            }
        }
        foreach (Banco::todos('SELECT LEFT(s.cnpj, 8) AS raiz, s.unidade, COUNT(*) AS n, SUM(s.valor_total) AS v FROM siga_contrato s'
            . ' WHERE CHAR_LENGTH(s.cnpj) = 14 AND LEFT(s.cnpj, 8) IN (' . $raizes . ') AND ' . Empresas::sigaValido('s.')
            . ' GROUP BY LEFT(s.cnpj, 8), s.unidade') as $c) {
            if (isset($linhas[$c['raiz']])) {
                $linhas[$c['raiz']]['n_contratos'] += (int) $c['n'];
                $linhas[$c['raiz']]['valor_contratos'] += (float) $c['v'];
                $linhas[$c['raiz']]['unidades'][(string) $c['unidade']] = true;
            }
        }
        // Sanção federal (PJ), do SIGA ou do CADIM da ALERJ, de qualquer vigência: fica a mais recente, com a fonte e a data.
        $sancoes = Banco::todos("SELECT LEFT(cnpj, 8) AS raiz, 'CGU' AS fonte, inicio AS data FROM sancao_federal WHERE tipo_pessoa = 'J' AND cnpj IS NOT NULL"
            . ' AND LEFT(cnpj, 8) IN (' . $raizes . ')'
            . " UNION ALL SELECT LEFT(cnpj, 8), 'Estado (SIGA)', COALESCE(efetivacao, inicio) FROM siga_sancao WHERE LEFT(cnpj, 8) IN (" . $raizes . ')');
        // CADIM da ALERJ (migração 077): sem a tabela, só ele fica de fora e a lista segue.
        $sancoes = array_merge($sancoes, self::tolerante(static fn (): array => Banco::todos(
            "SELECT LEFT(cnpj, 8) AS raiz, 'CADIM (ALERJ)' AS fonte, inicio AS data FROM alerj_sancao WHERE LEFT(cnpj, 8) IN (" . $raizes . ')'), []));
        foreach ($sancoes as $s) {
            if (isset($linhas[$s['raiz']]) && ($linhas[$s['raiz']]['sancao'] === null || (string) $s['data'] > (string) $linhas[$s['raiz']]['sancao']['data'])) {
                $linhas[$s['raiz']]['sancao'] = ['fonte' => (string) $s['fonte'], 'data' => $s['data']];
            }
        }
        $saida = [];
        foreach ($linhas as $l) {
            $l['autores'] = array_keys($l['autores']);
            $l['orgaos'] = array_keys($l['orgaos']);
            sort($l['autores']);
            sort($l['orgaos']);
            $l['unidades'] = array_keys($l['unidades']);
            $saida[] = $l;
        }
        usort($saida, static fn (array $x, array $y): int => $y['valor'] <=> $x['valor']);

        $carga = self::carga();
        $resumo = [
            'entidades' => count($saida), 'emendas' => (int) array_sum(array_column($saida, 'emendas')),
            'valor' => (float) array_sum(array_column($saida, 'valor')),
            'com_contrato' => count(array_filter($saida, static fn (array $l): bool => $l['n_contratos'] > 0)),
            'com_sancao' => count(array_filter($saida, static fn (array $l): bool => $l['sancao'] !== null)),
            'sem_receita' => count(array_filter($saida, static fn (array $l): bool => $l['sem_receita'])),
            'carga' => $carga['data_extracao'] ?? null, 'carregada' => (int) Banco::valor('SELECT COUNT(*) FROM alerj_emenda') > 0,
        ];
        $saida = match ($filtro) {
            'contrato' => array_values(array_filter($saida, static fn (array $l): bool => $l['n_contratos'] > 0)),
            'sancao' => array_values(array_filter($saida, static fn (array $l): bool => $l['sancao'] !== null)),
            'impedida' => array_values(array_filter($saida, static fn (array $l): bool => $l['impedidas'] > 0)),
            default => $saida,
        };
        return ['linhas' => array_slice($saida, 0, $limite), 'resumo' => $resumo];
    }

    /** Sem a migração 075 (tabela inexistente) devolve o padrão, sem quebrar a tela; qualquer outro erro do banco continua aparecendo. */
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
