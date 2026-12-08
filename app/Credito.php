<?php

declare(strict_types=1);

/**
 * Crédito suplementar do sistema SECTI: série histórica por unidade, decretos e os anexos discriminados.
 *
 * Spec: docs/superpowers/specs/2026-10-22-credito-suplementar-design.md.
 *
 * REGRA DE OURO: só soma o que é VERIFICADO (a soma do anexo bateu ao centavo com o TOTAL que o Diário imprime e o decreto declara esse
 * total). Decreto sem anexo verificado aparece com o valor DECLARADO e a ressalva; nunca com zero e nunca somado ao que foi lido.
 */
final class Credito
{
    /** As oito unidades orçamentárias do sistema, como o usuário as definiu (2026-10-22). Código → sigla. */
    public const UOS = [
        '40010' => 'SECTI', '40410' => 'FAPERJ', '40430' => 'UERJ', '40440' => 'FAETEC',
        '40450' => 'UENF', '40460' => 'CECIERJ', '40610' => 'FATEC', '40621' => 'FUNCIERJ',
    ];
    public const GRUPOS = ['folha' => 'Pessoal', 'custeio' => 'Custeio', 'investimento' => 'Investimento', 'repasse' => 'Repasse a terceiro setor',
                           'outros' => 'Outros'];
    private const CASE_GRUPO = "CASE WHEN l.natureza LIKE '31%' THEN 'folha' WHEN l.natureza IN ('3350', '4450') THEN 'repasse'"
        . " WHEN l.natureza LIKE '33%' THEN 'custeio' WHEN l.natureza LIKE '44%' THEN 'investimento' ELSE 'outros' END";

    /**
     * Decretos cujo anexo de CRÉDITO foi lido e verificado E cuja soma de acréscimo bate com o valor que o decreto declara (ou que não têm
     * valor declarado lido). Só as linhas desses decretos entram em soma. Medido em 2026-10-22: de 162 decretos com anexo verificado, 139
     * batiam; 22 só tinham o anexo de modalidades verificado (o de crédito não foi lido) e 1 (2020) somava quase o dobro do declarado.
     */
    private const BONS = "SELECT b.ato_id FROM (SELECT l2.ato_id, SUM(CASE WHEN l2.sentido = 'acrescimo' THEN l2.valor ELSE 0 END) AS acr,"
        . " MAX(d2.valor_declarado) AS decl FROM credito_linha l2 LEFT JOIN credito_decreto d2 ON d2.ato_id = l2.ato_id"
        . " WHERE l2.tipo = 'credito' AND l2.verificado = 1 AND l2.ato_id IS NOT NULL GROUP BY l2.ato_id) b"
        . " WHERE b.decl IS NULL OR ABS(b.acr - b.decl) < 0.01";

    private static function uos(): string
    {
        return "'" . implode("','", array_keys(self::UOS)) . "'";
    }

    /**
     * A série por ano e unidade (só anexo verificado) e a cobertura de cada ano.
     *
     * @return array{anos:list<int>,serie:array<int,array<string,array{acrescimo:float,reducao:float,decretos:int}>>,grupos:array<int,array<string,array{acrescimo:float,reducao:float}>>,cobertura:array<int,array{decretos:int,declarado:float,com_anexo:int}>}
     */
    public static function serie(): array
    {
        $serie = [];
        foreach (Banco::todos(
            'SELECT YEAR(e.data_pub) AS ano, l.uo, COUNT(DISTINCT l.ato_id) AS decretos,'
            . " SUM(CASE WHEN l.sentido = 'acrescimo' THEN l.valor ELSE 0 END) AS acrescimo,"
            . " SUM(CASE WHEN l.sentido = 'reducao' THEN l.valor ELSE 0 END) AS reducao"
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND l.uo IN (" . self::uos() . ') AND l.ato_id IN (' . self::BONS . ')'
            . ' GROUP BY YEAR(e.data_pub), l.uo'
        ) as $l) {
            $serie[(int) $l['ano']][$l['uo']] = ['acrescimo' => (float) $l['acrescimo'], 'reducao' => (float) $l['reducao'], 'decretos' => (int) $l['decretos']];
        }
        $grupos = [];
        foreach (Banco::todos(
            'SELECT YEAR(e.data_pub) AS ano, ' . self::CASE_GRUPO . ' AS grupo,'
            . " SUM(CASE WHEN l.sentido = 'acrescimo' THEN l.valor ELSE 0 END) AS acrescimo,"
            . " SUM(CASE WHEN l.sentido = 'reducao' THEN l.valor ELSE 0 END) AS reducao"
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND l.uo IN (" . self::uos() . ') AND l.ato_id IN (' . self::BONS . ')'
            . ' GROUP BY YEAR(e.data_pub), grupo'
        ) as $l) {
            $grupos[(int) $l['ano']][$l['grupo']] = ['acrescimo' => (float) $l['acrescimo'], 'reducao' => (float) $l['reducao']];
        }
        $cobertura = [];
        // Uma vez por número de decreto: o republicado ("*DECRETO") e a retificação são outra matéria do mesmo decreto. Vale o valor da
        // publicação mais recente, e tem anexo se qualquer uma das publicações tem.
        foreach (Banco::todos(
            'SELECT ano, COUNT(*) AS decretos, SUM(declarado) AS declarado, SUM(com_anexo) AS com_anexo FROM ('
            . ' SELECT YEAR(a.data_pub) AS ano, d.numero,'
            . " SUBSTRING_INDEX(GROUP_CONCAT(d.valor_declarado ORDER BY a.data_pub DESC, d.ato_id DESC SEPARATOR ';'), ';', 1) AS declarado,"
            . ' MAX(d.ato_id IN (' . self::BONS . ')) AS com_anexo'
            . ' FROM credito_decreto d JOIN atos a ON a.id = d.ato_id GROUP BY YEAR(a.data_pub), d.numero) t GROUP BY ano'
        ) as $l) {
            $cobertura[(int) $l['ano']] = ['decretos' => (int) $l['decretos'], 'declarado' => (float) $l['declarado'],
                                           'com_anexo' => (int) $l['com_anexo']];
        }
        $anos = array_values(array_unique(array_merge(array_keys($serie), array_keys($cobertura))));
        sort($anos);
        return ['anos' => $anos, 'serie' => $serie, 'grupos' => $grupos, 'cobertura' => $cobertura];
    }

    /**
     * Os decretos de crédito, do mais novo ao mais velho, com o que foi lido do anexo para o sistema.
     *
     * @param array{ano?:string,uo?:string,todos?:bool} $f
     * @return list<array<string,mixed>>
     */
    public static function decretos(array $f = [], int $limite = 300): array
    {
        $onde = ['1 = 1'];
        $p = [];
        if (($f['ano'] ?? '') !== '' && ctype_digit((string) $f['ano'])) {
            $onde[] = 'YEAR(a.data_pub) = :ano';
            $p['ano'] = (int) $f['ano'];
        }
        $uo = (string) ($f['uo'] ?? '');
        $sis = "l.uo IN (" . self::uos() . ')';
        if (isset(self::UOS[$uo])) {
            $sis = 'l.uo = ' . Banco::pdo()->quote($uo);
        }
        $linhas = "SELECT l.ato_id, COUNT(*) AS linhas, SUM(l.tipo = 'credito' AND l.verificado = 1) AS cred_ver, SUM(l.tipo = 'credito') AS cred_lido, SUM(l.tipo = 'modalidade') AS mods,"
            . " SUM(CASE WHEN $sis AND l.tipo = 'credito' AND l.verificado = 1 AND l.sentido = 'acrescimo' THEN l.valor END) AS acr,"
            . " SUM(CASE WHEN $sis AND l.tipo = 'credito' AND l.verificado = 1 AND l.sentido = 'reducao' THEN l.valor END) AS red,"
            . " SUM(CASE WHEN l.tipo = 'credito' AND l.verificado = 1 AND l.sentido = 'acrescimo' THEN l.valor END) AS acr_total"
            . ' FROM credito_linha l WHERE l.ato_id IS NOT NULL GROUP BY l.ato_id';
        $sql = 'SELECT d.*, a.data_pub, a.ementa, x.linhas, x.cred_ver, x.cred_lido, x.mods, (d.ato_id IN (' . self::BONS . ')) AS bom,'
            . ' CASE WHEN d.ato_id IN (' . self::BONS . ') THEN x.acr END AS acr, CASE WHEN d.ato_id IN (' . self::BONS . ') THEN x.red END AS red'
            . ' FROM credito_decreto d JOIN atos a ON a.id = d.ato_id LEFT JOIN (' . $linhas . ') x ON x.ato_id = d.ato_id'
            . ' WHERE ' . implode(' AND ', $onde)
            // O decreto toca o sistema se o anexo verificado traz linha dele; ou, sem anexo lido, se o título cita uma unidade do sistema.
            . (empty($f['todos']) ? ' AND ((d.ato_id IN (' . self::BONS . ') AND (x.acr IS NOT NULL OR x.red IS NOT NULL))'
                . ' OR (d.ato_id NOT IN (' . self::BONS . ') AND ' . self::tituloDoSistema() . '))' : '')
            . ' ORDER BY a.data_pub DESC, d.ato_id DESC LIMIT ' . (int) $limite;
        return array_map(static function (array $d): array {
            $d['status'] = self::statusDe((int) $d['bom'], (int) ($d['cred_ver'] ?? 0), (int) ($d['mods'] ?? 0), (int) ($d['cred_lido'] ?? 0));
            return $d;
        }, Banco::todos($sql, $p));
    }

    /**
     * O zoom em um ano: cada decreto, na ordem de publicação, com o acréscimo e a redução de cada unidade do sistema (só decreto com
     * anexo de crédito verificado e soma igual ao declarado) e o acumulado no ano. Republicação e retificação contam uma vez por número.
     *
     * @return array{ano:int,decretos:list<array<string,mixed>>,max:float,acr_ano:float,red_ano:float}
     */
    public static function zoom(int $ano): array
    {
        $por_ato = [];
        foreach (Banco::todos(
            "SELECT l.ato_id, l.uo, SUM(CASE WHEN l.sentido = 'acrescimo' THEN l.valor ELSE 0 END) AS acr,"
            . " SUM(CASE WHEN l.sentido = 'reducao' THEN l.valor ELSE 0 END) AS red"
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND YEAR(e.data_pub) = :ano AND l.uo IN (" . self::uos() . ') AND l.ato_id IN (' . self::BONS . ')'
            . ' GROUP BY l.ato_id, l.uo',
            ['ano' => $ano]
        ) as $l) {
            $por_ato[$l['ato_id']][$l['uo']] = ['acr' => (float) $l['acr'], 'red' => (float) $l['red']];
        }
        // Um por número: o que tem anexo de crédito vence; entre iguais, a publicação mais recente.
        $por_numero = [];
        foreach (self::decretos(['ano' => (string) $ano, 'todos' => true], 2000) as $d) {
            $n = (string) $d['numero'];
            $tem = isset($por_ato[$d['ato_id']]);
            if (!isset($por_numero[$n]) || ($tem && !$por_numero[$n]['_tem'])) {
                $d['_tem'] = $tem;
                $por_numero[$n] = $d;
            }
        }
        $lista = [];
        foreach ($por_numero as $d) {
            $u = $por_ato[$d['ato_id']] ?? [];
            // Entra o decreto que toca o sistema (linha do sistema no anexo bom) e todo decreto sem anexo bom: sem o anexo não há como saber se toca o
            // sistema, e escondê-lo faria o ano parecer menor. Fica fora só o decreto com anexo bom que não tem linha do sistema.
            if (!$u && $d['status'] === 'verificado') {
                continue;
            }
            $acr = []; $red = [];
            foreach (self::UOS as $cod => $sigla) {
                $acr[$cod] = isset($u[$cod]) ? $u[$cod]['acr'] : null;
                $red[$cod] = isset($u[$cod]) ? $u[$cod]['red'] : null;
            }
            $bom = $d['status'] === 'verificado' && $u !== [];
            $lista[] = ['ato_id' => $d['ato_id'], 'numero' => $d['numero'], 'data_pub' => $d['data_pub'], 'data_decreto' => $d['data_decreto'],
                        'status' => $d['status'], 'declarado' => $d['valor_declarado'] !== null ? (float) $d['valor_declarado'] : null,
                        'beneficiario' => $d['beneficiario'], 'e_global' => (bool) $d['e_global'], 'cita_sistema' => self::citaOSistema((string) $d['beneficiario']),
                        'acr' => $bom ? $acr : array_fill_keys(array_keys(self::UOS), null),
                        'red' => $bom ? $red : array_fill_keys(array_keys(self::UOS), null),
                        'acr_total' => $bom ? array_sum(array_map('floatval', $acr)) : null,
                        'red_total' => $bom ? array_sum(array_map('floatval', $red)) : null];
        }
        usort($lista, static fn (array $x, array $y): int => [$x['data_pub'], $x['numero']] <=> [$y['data_pub'], $y['numero']]);
        $ac = 0.0; $re = 0.0; $max = 0.0;
        foreach ($lista as &$d) {
            if ($d['acr_total'] === null || $d['red_total'] === null) {
                $d['acumulado_acr'] = null;
                $d['acumulado_red'] = null;
                continue;
            }
            $ac += $d['acr_total'];
            $re += $d['red_total'];
            $d['acumulado_acr'] = $ac;
            $d['acumulado_red'] = $re;
            $max = max($max, $d['acr_total'], $d['red_total']);
        }
        unset($d);
        return ['ano' => $ano, 'decretos' => $lista, 'max' => $max, 'acr_ano' => $ac, 'red_ano' => $re];
    }

    /**
     * As linhas de uma unidade num ano, só de decreto bom (anexo de crédito verificado e soma igual ao declarado), com o decreto de cada uma.
     *
     * @return list<array<string,mixed>>
     */
    public static function linhasDoAno(int $ano, string $uo): array
    {
        return Banco::todos(
            'SELECT l.ato_id, d.numero, d.data_decreto, a.data_pub, l.anexo, l.pagina, l.programa, cp.nome AS programa_nome, l.natureza, l.fonte, l.sentido, l.valor,'
            . ' ' . self::CASE_GRUPO . ' AS grupo'
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id JOIN credito_decreto d ON d.ato_id = l.ato_id JOIN atos a ON a.id = l.ato_id'
            . ' LEFT JOIN credito_programa cp ON cp.programa = l.programa'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND YEAR(e.data_pub) = :ano AND l.uo = :uo AND l.ato_id IN (" . self::BONS . ')'
            . ' ORDER BY a.data_pub, d.numero, l.sentido, l.programa, l.natureza, l.id',
            ['ano' => $ano, 'uo' => $uo]
        );
    }

    /**
     * O mesmo recorte do calendário em todos os anos: tudo o que foi publicado de 1º de janeiro até `$corte` (mês-dia, "10-22"), por unidade do sistema.
     * Serve para comparar 2026 até hoje com 2025 até o mesmo dia, e não com o ano inteiro. Só decreto aceito nas contas.
     *
     * @return array<int,array{acr:float,red:float,decretos:int,por_uo:array<string,float>}>
     */
    public static function mesmoPeriodo(string $corte): array
    {
        $saida = [];
        foreach (Banco::todos(
            'SELECT YEAR(e.data_pub) AS ano, l.uo, COUNT(DISTINCT l.ato_id) AS decretos,'
            . " SUM(CASE WHEN l.sentido = 'acrescimo' THEN l.valor ELSE 0 END) AS acr, SUM(CASE WHEN l.sentido = 'reducao' THEN l.valor ELSE 0 END) AS red"
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND l.uo IN (" . self::uos() . ') AND l.ato_id IN (' . self::BONS . ")"
            . " AND DATE_FORMAT(e.data_pub, '%m-%d') <= :corte GROUP BY YEAR(e.data_pub), l.uo",
            ['corte' => $corte]
        ) as $l) {
            $a = (int) $l['ano'];
            $saida[$a] ??= ['acr' => 0.0, 'red' => 0.0, 'decretos' => 0, 'por_uo' => []];
            $saida[$a]['acr'] += (float) $l['acr'];
            $saida[$a]['red'] += (float) $l['red'];
            $saida[$a]['por_uo'][(string) $l['uo']] = (float) $l['acr'];
        }
        foreach (Banco::todos(
            'SELECT YEAR(e.data_pub) AS ano, COUNT(DISTINCT l.ato_id) AS decretos FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND l.uo IN (" . self::uos() . ') AND l.ato_id IN (' . self::BONS . ")"
            . " AND DATE_FORMAT(e.data_pub, '%m-%d') <= :corte GROUP BY YEAR(e.data_pub)",
            ['corte' => $corte]
        ) as $l) {
            $saida[(int) $l['ano']]['decretos'] = (int) $l['decretos'];
        }
        ksort($saida);
        return $saida;
    }

    /**
     * De que fonte de recurso vem e para onde vai o crédito de uma unidade num ano (só decreto bom). Mesma forma de `acoes()`: em 'programa' vai o código da fonte.
     *
     * @return list<array{programa:string,nome:?string,firme:bool,acr:float,red:float,decretos:int}>
     */
    public static function fontes(int $ano, string $uo): array
    {
        $r = Banco::todos(
            'SELECT l.fonte, f.nome, f.ocorrencias, f.de_total, COUNT(DISTINCT l.ato_id) AS decretos,'
            . " SUM(CASE WHEN l.sentido = 'acrescimo' THEN l.valor ELSE 0 END) AS acr, SUM(CASE WHEN l.sentido = 'reducao' THEN l.valor ELSE 0 END) AS red"
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id LEFT JOIN credito_fonte f ON f.fonte = l.fonte'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND YEAR(e.data_pub) = :ano AND l.uo = :uo AND l.fonte IS NOT NULL AND l.ato_id IN (" . self::BONS . ')'
            . ' GROUP BY l.fonte, f.nome, f.ocorrencias, f.de_total ORDER BY SUM(l.valor) DESC, l.fonte',
            ['ano' => $ano, 'uo' => $uo]
        );
        return array_map(static fn (array $l): array => [
            'programa' => (string) $l['fonte'], 'nome' => $l['nome'] !== null ? (string) $l['nome'] : null,
            'firme' => $l['nome'] !== null && (int) $l['ocorrencias'] * 2 > (int) $l['de_total'],
            'acr' => (float) $l['acr'], 'red' => (float) $l['red'], 'decretos' => (int) $l['decretos'],
        ], $r);
    }

    /**
     * Para onde vai o crédito de uma unidade num ano: por programa de trabalho/ação, com o nome impresso no Diário, só de decreto bom.
     * Ordenado pelo maior movimento (acréscimo + redução).
     *
     * @return list<array{programa:string,nome:?string,firme:bool,acr:float,red:float,decretos:int}>
     */
    public static function acoes(int $ano, string $uo): array
    {
        $r = Banco::todos(
            'SELECT l.programa, cp.nome, cp.ocorrencias, cp.de_total, COUNT(DISTINCT l.ato_id) AS decretos,'
            . " SUM(CASE WHEN l.sentido = 'acrescimo' THEN l.valor ELSE 0 END) AS acr, SUM(CASE WHEN l.sentido = 'reducao' THEN l.valor ELSE 0 END) AS red"
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id LEFT JOIN credito_programa cp ON cp.programa = l.programa'
            . " WHERE l.tipo = 'credito' AND l.verificado = 1 AND YEAR(e.data_pub) = :ano AND l.uo = :uo AND l.ato_id IN (" . self::BONS . ')'
            . ' GROUP BY l.programa, cp.nome, cp.ocorrencias, cp.de_total ORDER BY SUM(l.valor) DESC, l.programa',
            ['ano' => $ano, 'uo' => $uo]
        );
        return array_map(static fn (array $l): array => [
            'programa' => (string) $l['programa'], 'nome' => $l['nome'] !== null ? (string) $l['nome'] : null,
            // nome "firme": o mais frequente é a maioria das ocorrências do código; com uma só ocorrência, vale o que há
            'firme' => $l['nome'] !== null && (int) $l['ocorrencias'] * 2 > (int) $l['de_total'],
            'acr' => (float) $l['acr'], 'red' => (float) $l['red'], 'decretos' => (int) $l['decretos'],
        ], $r);
    }

    private static function citaOSistema(string $titulo): bool
    {
        foreach (['Ciência, Tecnologia e Inovação', 'FAPERJ', 'UERJ', 'FAETEC', 'UENF', 'CECIERJ', 'FATEC', 'FUNCIERJ', 'Carlos Chagas Filho',
                  'Universidade do Estado do Rio de Janeiro', 'Norte Fluminense', 'Escola Técnica'] as $x) {
            if (mb_stripos($titulo, $x) !== false) {
                return true;
            }
        }
        return false;
    }

    /** verificado | divergente (anexo de crédito verificado, mas a soma não bate com o declarado) | nao_fechou (anexo de crédito lido, mas as linhas não fecham com o total impresso) | so_modalidades | nao_lido */
    public static function statusDe(int $bom, int $cred_ver, int $mods, int $cred_lido = 0): string
    {
        return $bom ? 'verificado' : ($cred_ver > 0 ? 'divergente' : ($cred_lido > 0 ? 'nao_fechou' : ($mods > 0 ? 'so_modalidades' : 'nao_lido')));
    }

    /** Título que cita o sistema: a SECTI pelo nome por extenso ou uma das vinculadas pela sigla ou pelo nome. */
    private static function tituloDoSistema(): string
    {
        $c = [];
        foreach (['Ciência, Tecnologia e Inovação', 'FAPERJ', 'UERJ', 'FAETEC', 'UENF', 'CECIERJ', 'FATEC', 'FUNCIERJ', 'Carlos Chagas Filho',
                  'Universidade do Estado do Rio de Janeiro', 'Norte Fluminense', 'Escola Técnica'] as $t) {
            $c[] = 'd.beneficiario LIKE ' . Banco::pdo()->quote('%' . $t . '%');
        }
        return '(' . implode(' OR ', $c) . ')';
    }

    /** @return array<string,mixed>|null */
    public static function decreto(string $ato_id): ?array
    {
        $r = Banco::todos(
            'SELECT d.*, a.data_pub, a.ementa, a.pagina FROM credito_decreto d JOIN atos a ON a.id = d.ato_id WHERE d.ato_id = :i',
            ['i' => $ato_id]
        );
        return $r[0] ?? null;
    }

    /**
     * As linhas do anexo, discriminadas. Por padrão só as do sistema; `$todas` traz o anexo inteiro.
     *
     * @return list<array<string,mixed>>
     */
    public static function linhas(string $ato_id, bool $todas = false): array
    {
        return Banco::todos(
            'SELECT l.anexo, l.tipo, l.verificado, l.pagina, l.programa, cp.nome AS programa_nome, l.uo, l.esfera, l.natureza, l.fonte, l.sentido, l.valor, l.leitura,'
            . ' ' . self::CASE_GRUPO . ' AS grupo FROM credito_linha l LEFT JOIN credito_programa cp ON cp.programa = l.programa WHERE l.ato_id = :i'
            . ($todas ? '' : ' AND l.uo IN (' . self::uos() . ')')
            . ' ORDER BY l.anexo, l.uo, l.programa, l.natureza, l.sentido, l.id',
            ['i' => $ato_id]
        );
    }

    /**
     * Totais das linhas de um decreto: o que o anexo (todas as unidades) soma contra o que o decreto declara.
     *
     * @return array{acrescimo:float,reducao:float,verificado:bool,linhas:int}
     */
    public static function status(string $ato_id): string
    {
        $r = Banco::todos(
            "SELECT SUM(tipo = 'credito' AND verificado = 1) AS cv, SUM(tipo = 'credito') AS cl, SUM(tipo = 'modalidade') AS m, (:i IN (" . self::BONS . ')) AS bom FROM credito_linha WHERE ato_id = :i2',
            ['i' => $ato_id, 'i2' => $ato_id]
        )[0];
        return self::statusDe((int) $r['bom'], (int) $r['cv'], (int) $r['m'], (int) $r['cl']);
    }

    /**
     * A conta que mostra por que um anexo não foi aceito: por anexo de crédito, o que as linhas somam contra o valor declarado, e o
     * acréscimo contra a redução (em remanejamento os dois totais impressos são iguais). Quando a diferença é exatamente a soma de linhas
     * seguidas, diz quais são. É aritmética sobre o que foi lido; não afirma a causa.
     *
     * @return list<array{anexo:int,acrescimo:float,reducao:float,impresso_acr:?float,impresso_red:?float,linhas:int,paginas:string,explicacao:?array}>
     */
    public static function conferencia(string $ato_id): array
    {
        $todas = Banco::todos(
            "SELECT l.id, l.anexo, l.pagina, l.programa, l.natureza, l.fonte, l.sentido, l.valor FROM credito_linha l WHERE l.ato_id = :i AND l.tipo = 'credito' ORDER BY l.anexo, l.id",
            ['i' => $ato_id]
        );
        $por = [];
        foreach ($todas as $l) {
            $por[(int) $l['anexo']][] = $l;
        }
        $impressos = [];
        foreach (Banco::todos("SELECT anexo, total_acrescimo, total_reducao, pagina_total FROM credito_anexo WHERE ato_id = :i AND tipo = 'credito'", ['i' => $ato_id]) as $r) {
            $impressos[(int) $r['anexo']] = $r;
        }
        $saida = [];
        foreach ($por as $anexo => $ls) {
            $acr = $red = 0.0;
            foreach ($ls as $l) {
                $l['sentido'] === 'acrescimo' ? $acr += (float) $l['valor'] : $red += (float) $l['valor'];
            }
            $paginas = array_column($ls, 'pagina');
            $saida[] = ['anexo' => $anexo, 'acrescimo' => round($acr, 2), 'reducao' => round($red, 2), 'linhas' => count($ls),
                        'impresso_acr' => isset($impressos[$anexo]) ? (float) $impressos[$anexo]['total_acrescimo'] : null,
                        'impresso_red' => isset($impressos[$anexo]) && $impressos[$anexo]['total_reducao'] !== null ? (float) $impressos[$anexo]['total_reducao'] : null,
                        'paginas' => min($paginas) . ($paginas && min($paginas) !== max($paginas) ? ' a ' . max($paginas) : ''),
                        'explicacao' => self::explicaDiferenca($ls, round($acr - $red, 2))];
        }
        return $saida;
    }

    /**
     * Linhas seguidas, do mesmo sentido, que somam exatamente a diferença (acréscimo − redução). Diferença positiva: sobra acréscimo, então
     * as linhas são de acréscimo sem par; negativa, de redução. Devolve a mais curta, ou null.
     *
     * @param list<array<string,mixed>> $ls
     * @return array{sentido:string,linhas:list<array<string,mixed>>,valor:float}|null
     */
    public static function explicaDiferenca(array $ls, float $dif): ?array
    {
        if (abs($dif) < 0.005) {
            return null;
        }
        $sentido = $dif > 0 ? 'acrescimo' : 'reducao';
        $alvo = abs($dif);
        $n = count($ls);
        for ($tam = 1; $tam <= 12; $tam++) {
            for ($i = 0; $i + $tam <= $n; $i++) {
                $soma = 0.0;
                $ok = true;
                for ($k = $i; $k < $i + $tam; $k++) {
                    if ($ls[$k]['sentido'] !== $sentido) {
                        $ok = false;
                        break;
                    }
                    $soma += (float) $ls[$k]['valor'];
                }
                if ($ok && abs($soma - $alvo) < 0.005) {
                    return ['sentido' => $sentido, 'linhas' => array_slice($ls, $i, $tam), 'valor' => round($soma, 2)];
                }
            }
        }
        return null;
    }

    /**
     * Quando o acréscimo lido passa do declarado: as repetições de linhas idênticas de acréscimo (mesmo programa, natureza, fonte e valor)
     * somam exatamente o excesso? Se sim, devolve as repetições (a 2ª ocorrência em diante). É aritmética: não diz se o Diário repetiu o
     * bloco ou se o programa leu duas vezes.
     *
     * @param list<array<string,mixed>> $ls
     * @return list<array<string,mixed>>|null
     */
    public static function repetidas(array $ls, float $excesso): ?array
    {
        if ($excesso < 0.005) {
            return null;
        }
        $vistas = [];
        $extras = [];
        $soma = 0.0;
        foreach ($ls as $l) {
            if ($l['sentido'] !== 'acrescimo') {
                continue;
            }
            $k = $l['programa'] . '|' . $l['natureza'] . '|' . $l['fonte'] . '|' . $l['valor'];
            if (isset($vistas[$k])) {
                $extras[] = $l;
                $soma += (float) $l['valor'];
            }
            $vistas[$k] = true;
        }
        return $extras && abs($soma - $excesso) < 0.005 ? $extras : null;
    }

    /** As linhas de crédito do decreto, na ordem de leitura (para a conta da divergência). @return list<array<string,mixed>> */
    public static function linhasDeCredito(string $ato_id): array
    {
        return Banco::todos(
            "SELECT l.anexo, l.pagina, l.programa, l.natureza, l.fonte, l.sentido, l.valor FROM credito_linha l WHERE l.ato_id = :i AND l.tipo = 'credito' ORDER BY l.anexo, l.id",
            ['i' => $ato_id]
        );
    }

    /**
     * Quem recebeu e quem cedeu num decreto, órgão a órgão (todas as unidades do anexo, não só o sistema SECTI). Só decreto que entra nas contas
     * (anexo conferido e igual ao declarado); senão devolve vazio. Saldo = acréscimo − redução; ordenado do que mais recebeu ao que mais cedeu.
     *
     * @return list<array{uo:string,nome:?string,sistema:bool,acr:float,red:float,saldo:float}>
     */
    public static function saldoPorUo(string $ato_id): array
    {
        $r = Banco::todos(
            'SELECT l.uo, u.nome,'
            . " SUM(CASE WHEN l.sentido = 'acrescimo' THEN l.valor ELSE 0 END) AS acr, SUM(CASE WHEN l.sentido = 'reducao' THEN l.valor ELSE 0 END) AS red"
            . ' FROM credito_linha l LEFT JOIN credito_uo u ON u.uo = l.uo'
            . " WHERE l.ato_id = :i AND l.tipo = 'credito' AND l.verificado = 1 AND l.ato_id IN (" . self::BONS . ')'
            . ' GROUP BY l.uo, u.nome',
            ['i' => $ato_id]
        );
        $saida = array_map(static function (array $l): array {
            $uo = (string) $l['uo'];
            $acr = round((float) $l['acr'], 2);
            $red = round((float) $l['red'], 2);
            return ['uo' => $uo, 'nome' => self::UOS[$uo] ?? ($l['nome'] !== null ? (string) $l['nome'] : null), 'sistema' => isset(self::UOS[$uo]),
                    'acr' => $acr, 'red' => $red, 'saldo' => round($acr - $red, 2)];
        }, $r);
        usort($saida, static fn (array $a, array $b): int => [$b['saldo'], $a['uo']] <=> [$a['saldo'], $b['uo']]);
        return $saida;
    }

    /**
     * Quantas linhas do anexo vieram de figura lida por OCR, e em que páginas. `corrigidas` são as em que um dígito foi trocado por outro
     * parecido porque só essa troca fechava o total impresso.
     *
     * @return array{ocr:int,corrigidas:int,paginas:list<int>}
     */
    public static function leituraPorOcr(string $ato_id): array
    {
        $r = Banco::todos(
            "SELECT COUNT(*) AS n, SUM(leitura = 'ocr_corrigida') AS c, GROUP_CONCAT(DISTINCT pagina ORDER BY pagina) AS pags FROM credito_linha WHERE ato_id = :i AND tipo = 'credito' AND leitura <> 'texto'",
            ['i' => $ato_id]
        )[0];
        return ['ocr' => (int) $r['n'], 'corrigidas' => (int) $r['c'], 'paginas' => $r['pags'] !== null ? array_map('intval', explode(',', (string) $r['pags'])) : []];
    }

    public static function totais(string $ato_id): array
    {
        $r = Banco::todos(
            "SELECT SUM(CASE WHEN tipo = 'credito' AND sentido = 'acrescimo' THEN valor ELSE 0 END) AS acr,"
            . " SUM(CASE WHEN tipo = 'credito' AND sentido = 'reducao' THEN valor ELSE 0 END) AS red,"
            . ' MIN(verificado) AS ver, COUNT(*) AS n FROM credito_linha WHERE ato_id = :i',
            ['i' => $ato_id]
        )[0];
        return ['acrescimo' => (float) $r['acr'], 'reducao' => (float) $r['red'], 'verificado' => (int) $r['n'] > 0 && (int) $r['ver'] === 1, 'linhas' => (int) $r['n']];
    }

    /** CSV (UTF-8, vírgula) das linhas do sistema ou dos decretos. Célula que começa com = + - @ sai com apóstrofo. */
    public static function csv(string $o_que, DateTimeImmutable $agora): string
    {
        $cab = ["# Crédito suplementar do sistema SECTI — gerado em " . $agora->format('Y-m-d H:i:sP'),
                '# Só anexo VERIFICADO entra em soma. Texto extraído de PDF sem valor legal; confira na edição oficial.'];
        $fp = fopen('php://temp', 'w+');
        if ($o_que === 'decretos') {
            fputcsv($fp, ['decreto', 'data_publicacao', 'tipo', 'beneficiario', 'valor_declarado', 'acrescimo_sistema_lido', 'reducao_sistema_lida',
                          'anexo_verificado', 'compensacao_fundamento', 'o_decreto_diz', 'lei_orcamentaria', 'processos', 'ato_id']);
            foreach (self::decretos(['todos' => true], 5000) as $d) {
                fputcsv($fp, array_map([self::class, 'celula'], [$d['numero'], $d['data_pub'], $d['tipo_credito'], $d['beneficiario'], $d['valor_declarado'],
                    $d['acr'], $d['red'], $d['status'] === 'verificado' ? 'sim' : 'nao', $d['compensacao_fundamento'], $d['compensacao_palavras'],
                    $d['lei_orcamentaria'], $d['processos'], $d['ato_id']]));
            }
        } else {
            fputcsv($fp, ['decreto', 'data_publicacao', 'ato_id', 'unidade', 'sigla', 'programa_de_trabalho', 'esfera', 'natureza', 'grupo', 'fonte', 'sentido',
                          'valor', 'tipo_linha', 'verificado', 'anexo', 'pagina']);
            foreach (Banco::todos(
                'SELECT d.numero, a.data_pub, l.ato_id, l.uo, l.programa, l.esfera, l.natureza, ' . self::CASE_GRUPO . ' AS grupo, l.fonte, l.sentido, l.valor,'
                . ' l.tipo, l.verificado, l.anexo, l.pagina FROM credito_linha l JOIN credito_decreto d ON d.ato_id = l.ato_id JOIN atos a ON a.id = l.ato_id'
                . ' WHERE l.uo IN (' . self::uos() . ') ORDER BY a.data_pub, l.ato_id, l.anexo, l.uo, l.programa'
            ) as $l) {
                fputcsv($fp, array_map([self::class, 'celula'], [$l['numero'], $l['data_pub'], $l['ato_id'], $l['uo'], self::UOS[$l['uo']] ?? '',
                    $l['programa'], $l['esfera'], $l['natureza'], $l['grupo'], $l['fonte'], $l['sentido'], $l['valor'], $l['tipo'],
                    $l['verificado'] ? 'sim' : 'nao', $l['anexo'], $l['pagina']]));
            }
        }
        rewind($fp);
        return implode("\n", $cab) . "\n" . stream_get_contents($fp);
    }

    public static function celula(mixed $v): string
    {
        $s = $v === null ? '' : (string) $v;
        return $s !== '' && strpbrk($s[0], "=+-@\t\r") !== false && !is_numeric($s) ? "'" . $s : $s;
    }

    /** "R$ 1.234.567,89"; milhões e bilhões por extenso curto quando pedido. */
    public static function brl(float $v, bool $curto = false): string
    {
        if ($curto && abs($v) >= 1e9) {
            return 'R$ ' . number_format($v / 1e9, 2, ',', '.') . ' bi';
        }
        if ($curto && abs($v) >= 1e6) {
            return 'R$ ' . number_format($v / 1e6, 1, ',', '.') . ' mi';
        }
        return 'R$ ' . number_format($v, 2, ',', '.');
    }
}
