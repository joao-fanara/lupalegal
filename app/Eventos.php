<?php
declare(strict_types=1);

/**
 * Leitura por evento (docs/indicios/leitura-por-evento.md; RF-EVT-1 a RF-EVT-6, AD-EVT-1): terceiro recorte do método, depois da empresa e do órgão.
 * O evento é uma entrada do catálogo app/dados/eventos.json, confirmada por pessoa; o contrato entra pelo objeto normalizado (apelido com fronteira de palavra).
 * Edição = ano da contratação. Cinco sinais por edição, cada um com fato, raridade, explicação legítima, documento que decide e família; com menos de
 * MINIMO_EDICOES edições no catálogo o corte dos 10% não é calculado e tudo fica anotação. Não afirma irregularidade.
 */
final class Eventos
{
    /** Com menos edições que isto, o corte dos 10% mais altos não vale: tudo é anotação. */
    public const MINIMO_EDICOES = 30;
    /** Variação do preço unitário entre edições seguidas, e diferença entre unidades na mesma edição, que fazem pista de preço. */
    public const PRECO_VARIACAO = 0.50;
    public const PRECO_DISPERSAO = 0.20;

    public const FAMILIAS = ['compra dispersa', 'modalidade', 'preço', 'fornecedores', 'exclusividade'];

    /** Achados do evento: id => [família, título]. */
    public const ACHADOS = [
        'ev_dispersa' => ['compra dispersa', 'Várias unidades compraram o mesmo evento na mesma edição'],
        'ev_modalidade' => ['modalidade', 'Parte do valor da edição em inexigibilidade ou dispensa'],
        'ev_preco' => ['preço', 'Preço unitário do evento'],
        'ev_fornecedores' => ['fornecedores', 'Valor da edição pago a fornecedores em padrão'],
        'ev_exclusividade' => ['exclusividade', 'Mais de um fornecedor, ou troca de fornecedor, no mesmo evento'],
    ];

    /** Roteiro (explicação legítima provável, o que resolve, onde), da tabela de leitura-por-evento.md. */
    public const ROTEIRO = [
        'ev_dispersa' => ['Presença conjunta do Estado decidida pelo governo, com cada órgão pagando a sua parte do espaço ou da cota',
            'Ato de coordenação central (Casa Civil, SEDEICS) que decidiu a presença conjunta, ou a ausência dele, e a divisão de custos entre as unidades',
            'Diário Oficial, processos SEI de cada unidade e SIGA'],
        'ev_modalidade' => ['Quem comercializa o espaço ou a cota é exclusivo, o que autoriza a inexigibilidade (art. 74 da Lei 14.133; art. 30 da Lei 13.303)',
            'Carta de exclusividade e quem a emite (organizador ou representante), com a pesquisa de preços de cada processo',
            'Processo de cada contratação (SEI), justificativa de inexigibilidade e SIGA'],
        'ev_preco' => ['Tabela pública do organizador, reajustada, com montagem incluída; quantidade ou formato diferente entre as edições e as unidades',
            'Tabela de preços para expositores privados da mesma edição, a pesquisa de preços de cada processo e, quando o objeto não traz a quantidade, o processo com a área ou o número de cotas',
            'Processo de cada contratação (SEI), site oficial do evento e SIGA'],
        'ev_fornecedores' => ['O fornecedor em padrão pode ter explicação própria para os sinais que a leitura por empresa encontrou',
            'A ficha do fornecedor no painel, com os fatos e os documentos que decidem cada pista',
            'Ficha do fornecedor e processos SEI'],
        'ev_exclusividade' => ['Montadora e organizadora diferentes, cada uma com o seu contrato; troca do contrato entre o organizador e a montadora',
            'As cartas de exclusividade lado a lado, de cada fornecedor e de cada edição, e quem as emitiu',
            'Processos SEI de cada contratação e SIGA'],
    ];

    /** Aviso fixo das telas do evento. */
    public const AVISO = 'Indício para verificação, não acusação. O sistema afirma o fato e o quanto ele é raro; não afirma irregularidade.';
    public const PADRAO_EVENTO = 'Em palavras simples: cada sinal sozinho (muitas unidades no mesmo evento, compra sem licitação, preço que muda muito, fornecedores já em padrão, troca de fornecedor) costuma ter explicação e fica como pista. Padrão é quando sinais de três tipos diferentes aparecem na mesma edição do evento. Padrão vigente é o da edição mais recente; padrão encerrado é o de uma edição anterior, que a mais recente já não repete.';

    // ---------------------------------------------------------------------------------------------------------------
    // Catálogo e casamento (puros)
    // ---------------------------------------------------------------------------------------------------------------

    /** Objeto em minúsculas, sem acento, "x + y" vira "xy" e o que não é letra nem dígito vira espaço. Puro. */
    public static function normalizar(string $texto): string
    {
        $t = strtr(mb_strtolower($texto), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n']);
        $t = (string)preg_replace('/(?<=[a-z0-9])\s*\+\s*(?=[a-z0-9])/', '', $t);
        return trim((string)preg_replace('/[^a-z0-9]+/', ' ', $t));
    }

    /** O texto normalizado contém a expressão como palavra inteira ("riw" não casa "triwall"). Puro. */
    public static function contem(string $normalizado, string $expressao): bool
    {
        return $expressao !== '' && str_contains(' ' . $normalizado . ' ', ' ' . $expressao . ' ');
    }

    /** Termos do vocabulário genérico (app/dados/eventos-vocabulario.txt), normalizados. @return list<string> */
    public static function vocabulario(): array
    {
        static $v = null;
        if ($v === null) {
            $v = [];
            foreach (file(RAIZ . '/app/dados/eventos-vocabulario.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
                if ($l[0] !== '#' && ($t = self::normalizar($l)) !== '') { $v[] = $t; }
            }
        }
        return $v;
    }

    /** O termo é igual a um do vocabulário genérico, ou o contém, ou está contido nele (palavra inteira). Puro. */
    public static function generico(string $termo, ?array $vocabulario = null): bool
    {
        $t = self::normalizar($termo);
        foreach ($vocabulario ?? self::vocabulario() as $g) {
            if (self::contem($t, $g) || self::contem($g, $t)) { return true; }
        }
        return false;
    }

    /** O catálogo (app/dados/eventos.json). @return list<array<string,mixed>> */
    public static function catalogo(): array
    {
        static $c = null;
        return $c ??= (array)json_decode((string)file_get_contents(RAIZ . '/app/dados/eventos.json'), true, 16, JSON_THROW_ON_ERROR);
    }

    /** Problemas do catálogo (ids repetidos, apelido vazio ou genérico, campo faltando); vazio quando está certo. Puro. @return list<string> */
    public static function validar(array $catalogo, ?array $vocabulario = null): array
    {
        $p = []; $ids = []; $ap = [];
        foreach ($catalogo as $i => $e) {
            $id = (string)($e['id'] ?? '');
            if (!preg_match('/^[a-z0-9-]{1,80}$/D', $id)) { $p[] = "entrada $i: id inválido"; }
            if (isset($ids[$id])) { $p[] = "id repetido: $id"; }
            $ids[$id] = true;
            if (trim((string)($e['nome'] ?? '')) === '') { $p[] = "$id: nome vazio"; }
            if (!is_array($e['apelidos'] ?? null) || !$e['apelidos']) { $p[] = "$id: sem apelidos"; }
            foreach ((array)($e['apelidos'] ?? []) as $a) {
                $n = self::normalizar((string)$a);
                if ($n === '') { $p[] = "$id: apelido vazio"; continue; }
                if (self::generico($n, $vocabulario)) { $p[] = "$id: apelido genérico: $a"; }
                if (isset($ap[$n]) && $ap[$n] !== $id) { $p[] = "apelido \"$a\" em $id e em {$ap[$n]}"; }
                $ap[$n] = $id;
            }
            if (($e['organizador'] ?? null) !== null && trim((string)($e['fonte_organizador'] ?? '')) === '') { $p[] = "$id: organizador sem fonte"; }
            if (trim((string)($e['confirmado_por'] ?? '')) === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string)($e['confirmado_em'] ?? ''))) { $p[] = "$id: falta quem confirmou ou quando"; }
        }
        return $p;
    }

    /** Ids dos eventos do catálogo cujo apelido casa o objeto (palavra inteira). Puro. @return list<string> */
    public static function casar(string $objeto, array $catalogo): array
    {
        $n = self::normalizar($objeto);
        $ids = [];
        foreach ($catalogo as $e) {
            foreach ($e['apelidos'] as $a) {
                if (self::contem($n, self::normalizar((string)$a))) { $ids[] = (string)$e['id']; break; }
            }
        }
        return $ids;
    }

    /**
     * Quantidade que o objeto traz, com a unidade de medida: m², cota ou inscrição. Só quando há uma quantidade só (duas diferentes ou duas unidades: null).
     * Não se deduz a área do preço. Puro. @return array{0:float,1:string}|null
     */
    public static function quantidade(string $objeto): ?array
    {
        $o = mb_strtolower($objeto);
        $num = '(\d{1,3}(?:\.\d{3})+(?:,\d+)?|\d+(?:,\d+)?)';
        $achou = [];
        $padroes = ['m²' => $num . '\s*(?:m²|m2|m\s*\^\s*2|metros?\s+quadrados?)(?![a-z0-9])', 'cota' => $num . '\s*(?:\([^)]{0,40}\)\s*)?cotas?\b',
            'inscrição' => $num . '\s*(?:\([^)]{0,40}\)\s*)?inscri(?:ç|c)(?:ões|oes|ão|ao)'];
        foreach ($padroes as $un => $re) {
            if (preg_match_all('/' . $re . '/u', $o, $m)) {
                foreach ($m[1] as $x) { $achou[$un][(string)(float)str_replace(',', '.', str_replace('.', '', $x))] = (float)str_replace(',', '.', str_replace('.', '', $x)); }
            }
        }
        if (count($achou) !== 1) { return null; }
        $un = (string)array_key_first($achou);
        return count($achou[$un]) === 1 && reset($achou[$un]) > 0 ? [(float)reset($achou[$un]), $un] : null;
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Fonte (banco, em cache)
    // ---------------------------------------------------------------------------------------------------------------

    /** 12 primeiros caracteres do sha1 do código, do catálogo, do vocabulário e da versão das regras de Leitura. */
    public static function versao(): string
    {
        static $v = null;
        return $v ??= substr(sha1((string)file_get_contents(__FILE__) . '|' . (string)file_get_contents(RAIZ . '/app/dados/eventos.json') . '|' . (string)file_get_contents(RAIZ . '/app/dados/eventos-vocabulario.txt') . '|' . Leitura::versao()), 0, 12);
    }

    /**
     * Contratos do SIGA (sem cancelados) cujo objeto casa com um evento do catálogo. Linha: [evento, sigla, raiz, data, valor, modalidade (0 outra, 1 dispensa, 2 inexigibilidade),
     * quantidade|null, medida|'', nos_sinais (1 fornecedor privado; 0 ente público, estatal ou fora do universo), código, objeto]; `nomes`: sigla => nome por extenso.
     * Uma leitura do siga_contrato: em cache, aquecido por `tools/aquecer_alertas.php eventos`.
     * @return array{linhas:list<array>,nomes:array<string,string>}
     */
    public static function fonte(bool $forcar = false): array
    {
        return Interno::emCache('eventos-linhas-' . self::versao(), static fn () => self::fonteCalcular(), $forcar, 'eventos-linhas');
    }

    private static function fonteCalcular(): array
    {
        $catalogo = self::catalogo();
        $privadas = Leitura::raizesPrivadas(true);
        $pdo = Banco::pdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $linhas = []; $nomes = [];
        try {
            $q = $pdo->query("SELECT codigo, SUBSTRING_INDEX(unidade, ' - ', 1) AS un, unidade, LEFT(cnpj, 8) AS raiz, data_contratacao AS d, valor_total AS v, tipo_aquisicao AS tipo, objeto"
                . ' FROM siga_contrato WHERE ' . Empresas::sigaValido() . " AND data_contratacao >= '2019-01-01' AND valor_total > 0 AND CHAR_LENGTH(cnpj) = 14 AND objeto IS NOT NULL");
            foreach ($q as $r) {
                $o = (string)$r['objeto'];
                if (!($ids = self::casar($o, $catalogo))) { continue; }
                $un = trim((string)$r['un']);
                if ($un === '') { continue; }
                if (!isset($nomes[$un]) && ($p = strpos((string)$r['unidade'], ' - ')) !== false) { $nomes[$un] = trim(substr((string)$r['unidade'], $p + 3)); }
                $t = (string)$r['tipo'];
                $mod = stripos($t, 'nexigib') !== false ? 2 : (stripos($t, 'ispensa') !== false ? 1 : 0);
                $qtd = self::quantidade($o);
                foreach ($ids as $id) {
                    $linhas[] = [$id, $un, (string)$r['raiz'], (string)$r['d'], round((float)$r['v'], 2), $mod, $qtd[0] ?? null, $qtd[1] ?? '', isset($privadas[(string)$r['raiz']]) ? 1 : 0, (int)$r['codigo'], mb_substr($o, 0, 400)];
                }
            }
            $q->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        return ['linhas' => $linhas, 'nomes' => $nomes];
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Avaliação (pura)
    // ---------------------------------------------------------------------------------------------------------------

    private static function pct(float $x): string { return number_format(100 * $x, 1, ',', '.') . '%'; }
    private static function brl(float $v): string { return 'R$ ' . number_format($v, 2, ',', '.'); }
    private static function mediana(array $v): float { sort($v); $n = count($v); return $n % 2 ? (float)$v[intdiv($n, 2)] : ((float)$v[$n / 2 - 1] + (float)$v[$n / 2]) / 2; }

    /**
     * A leitura por evento: por evento e edição, os sinais, os cortes dos 10% mais altos entre todas as edições do catálogo (só com MINIMO_EDICOES ou mais; senão tudo é
     * anotação), os achados em quatro partes e o grau da edição (padrão: pistas de 3 ou mais famílias). Puro.
     * @param list<array> $linhas saída de fonte()['linhas']; $padroes: raiz => [padrao_desde, padrao_ate|null] (Leitura::orgaoPadroes)
     * @return array{fim:string,minimo:int,n_edicoes:int,calculado:bool,cortes:array<string,float>,taxas:array<string,int>,eventos:array<string,array>}
     */
    public static function avaliar(array $linhas, array $catalogo, array $padroes, string $hoje): array
    {
        $por = [];
        foreach ($linhas as $l) { $por[$l[0]][substr((string)$l[3], 0, 4)][] = $l; }
        // 1. Fatos por edição (os sinais só olham os fornecedores privados; ente público e estatal aparecem na tabela, não nos sinais).
        $ed = [];
        foreach ($catalogo as $e) {
            $id = (string)$e['id'];
            $anos = array_keys($por[$id] ?? []);
            sort($anos);
            foreach ($anos as $ano) {
                $cs = $por[$id][$ano];
                $sin = array_values(array_filter($cs, static fn (array $c): bool => $c[8] === 1));
                $unSin = $forn = []; $total = $direta = $padrao = 0.0; $precos = [];
                foreach ($sin as $c) {
                    $unSin[$c[1]] = ($unSin[$c[1]] ?? 0.0) + $c[4];
                    $forn[$c[2]] = ($forn[$c[2]] ?? 0.0) + $c[4];
                    $total += $c[4];
                    if ($c[5] > 0) { $direta += $c[4]; }
                    if (isset($padroes[$c[2]]) && ((array)$padroes[$c[2]])[0] <= $ano . '-12-31' && (((array)$padroes[$c[2]])[1] ?? $ano . '-12-31') >= $ano . '-01-01') { $padrao += $c[4]; }
                    if ($c[6] !== null && $c[6] > 0 && $c[7] !== '') { $precos[$c[7]][$c[1]]['v'] = ($precos[$c[7]][$c[1]]['v'] ?? 0.0) + $c[4]; $precos[$c[7]][$c[1]]['q'] = ($precos[$c[7]][$c[1]]['q'] ?? 0.0) + $c[6]; }
                }
                $pu = [];
                foreach ($precos as $medida => $us) { foreach ($us as $u => $x) { $pu[$medida][$u] = $x['v'] / $x['q']; } }
                arsort($forn);
                $ed[$id][$ano] = ['ano' => (int)$ano, 'contratos' => $cs, 'n_sinais' => count($sin), 'unidades' => count($unSin), 'unidades_todas' => count(array_unique(array_column($cs, 1))),
                    'fornecedores' => $forn, 'total' => $total, 'total_todos' => array_sum(array_column($cs, 4)), 'direta' => $direta, 'padrao' => $padrao, 'pu' => $pu];
            }
        }
        $nEd = 0;
        foreach ($ed as $porAno) { $nEd += count($porAno); }
        $calculado = $nEd >= self::MINIMO_EDICOES;
        // 2. Cortes dos 10% mais altos, entre todas as edições com contrato no universo dos sinais.
        $univ = [];
        foreach ($ed as $porAno) { foreach ($porAno as $x) { if ($x['n_sinais'] > 0) { $univ[] = $x; } } }
        $cortes = [
            'dispersa' => $calculado ? Leitura::corteTop(array_map(static fn (array $x): float => (float)$x['unidades'], $univ)) : 0.0,
            'modalidade' => $calculado ? Leitura::corteTop(array_map(static fn (array $x): float => $x['total'] > 0 ? $x['direta'] / $x['total'] : 0.0, $univ)) : 0.0,
            'fornecedores' => $calculado ? Leitura::corteTop(array_map(static fn (array $x): float => $x['total'] > 0 ? $x['padrao'] / $x['total'] : 0.0, $univ)) : 0.0,
        ];
        // 3. Sinais de cada edição (ativo = o fato existe; pista = ativo e acima do corte, ou regra fixa, e só com o catálogo grande o bastante).
        $sig = [];
        foreach ($ed as $id => $porAno) {
            $anos = array_keys($porAno);
            foreach ($anos as $i => $ano) {
                $x = $porAno[$ano];
                if ($x['n_sinais'] === 0) { $sig[$id][$ano] = []; continue; }
                $ant = $i > 0 ? $porAno[$anos[$i - 1]] : null;
                $s = [];
                $s['ev_dispersa'] = ['ativo' => $x['unidades'] >= 2, 'acima' => $x['unidades'] >= 2 && $x['unidades'] >= $cortes['dispersa'], 'valor' => $x['unidades']];
                $parte = $x['total'] > 0 ? $x['direta'] / $x['total'] : 0.0;
                $s['ev_modalidade'] = ['ativo' => $parte > 0, 'acima' => $parte > 0 && $parte >= $cortes['modalidade'], 'valor' => $parte];
                $pf = $x['total'] > 0 ? $x['padrao'] / $x['total'] : 0.0;
                $s['ev_fornecedores'] = ['ativo' => $pf > 0, 'acima' => $pf > 0 && $pf >= $cortes['fornecedores'], 'valor' => $pf];
                $disp = []; $var = [];
                foreach ($x['pu'] as $medida => $us) {
                    if (count($us) >= 2 && min($us) > 0 && (max($us) - min($us)) / min($us) >= self::PRECO_DISPERSAO) { $disp[$medida] = [min($us), max($us)]; }
                    if ($ant !== null && isset($ant['pu'][$medida])) {
                        $a = self::mediana($ant['pu'][$medida]); $b = self::mediana($us);
                        if ($a > 0 && abs($b / $a - 1) >= self::PRECO_VARIACAO) { $var[$medida] = [$ant['ano'], $a, $b]; }
                    }
                }
                $s['ev_preco'] = ['ativo' => true, 'acima' => $disp !== [] || $var !== [], 'valor' => count($disp) + count($var), 'disp' => $disp, 'var' => $var, 'tem_preco' => $x['pu'] !== []];
                $troca = $ant !== null && $ant['n_sinais'] > 0 && array_intersect_key($x['fornecedores'], $ant['fornecedores']) === [];
                $s['ev_exclusividade'] = ['ativo' => count($x['fornecedores']) > 1 || $troca, 'acima' => count($x['fornecedores']) > 1 || $troca, 'valor' => count($x['fornecedores']), 'troca' => $troca, 'anterior' => $ant['ano'] ?? null];
                $sig[$id][$ano] = $s;
            }
        }
        $taxas = array_fill_keys(array_keys(self::ACHADOS), 0);
        $baseUniv = count($univ);
        foreach ($sig as $porAno) { foreach ($porAno as $s) { foreach ($s as $k => $v) { if ($calculado && $v['acima'] && $v['ativo']) { $taxas[$k]++; } } } }
        // 4. Achados, famílias e grau.
        $fmtJanela = ' (SIGA, contratos com fornecedor privado)';
        $nota = $calculado ? '' : ' Anotação: o catálogo tem ' . $nEd . ($nEd === 1 ? ' edição' : ' edições') . ' e o corte dos 10% mais altos só vale com ' . self::MINIMO_EDICOES . ' ou mais.';
        $out = [];
        foreach ($catalogo as $e) {
            $id = (string)$e['id'];
            $edicoes = [];
            foreach ($ed[$id] ?? [] as $ano => $x) {
                $s = $sig[$id][$ano] ?? [];
                $ach = [];
                foreach ($s as $aid => $v) {
                    if (!$v['ativo']) { continue; }
                    $fato = match ($aid) {
                        'ev_dispersa' => $x['unidades'] . ' unidades tiveram contrato com este evento em ' . $ano . $fmtJanela . '; o corte das 10% de edições mais altas é ' . ($calculado ? (int)$cortes['dispersa'] : 'indisponível') . '.',
                        'ev_modalidade' => self::pct($v['valor']) . ' do valor da edição (' . self::brl($x['direta']) . ' de ' . self::brl($x['total']) . ') foi contratado por dispensa ou inexigibilidade' . $fmtJanela . '; o corte das 10% de edições mais altas é ' . ($calculado ? self::pct($cortes['modalidade']) : 'indisponível') . '.',
                        'ev_fornecedores' => self::pct($v['valor']) . ' do valor da edição (' . self::brl($x['padrao']) . ') foi pago a fornecedor que a leitura por empresa já classifica como padrão' . $fmtJanela . '; o corte das 10% de edições mais altas é ' . ($calculado ? self::pct($cortes['fornecedores']) : 'indisponível') . '.',
                        'ev_exclusividade' => ($x['n_sinais'] > 0 && count($x['fornecedores']) > 1 ? count($x['fornecedores']) . ' fornecedores venderam espaço ou cota na edição de ' . $ano . '.' : '')
                            . ($v['troca'] ? ' Nenhum fornecedor da edição de ' . $v['anterior'] . ' repete em ' . $ano . ' (troca de fornecedor entre edições seguidas).' : ''),
                        'ev_preco' => self::fatoPreco($v, $x, $ano),
                    };
                    $pista = $calculado && $v['acima'];
                    $ach[] = ['id' => $aid, 'familia' => self::ACHADOS[$aid][0], 'titulo' => self::ACHADOS[$aid][1], 'fato' => trim($fato) . $nota, 'raridade' => Leitura::raridade($taxas[$aid], $baseUniv),
                        'roteiro' => self::ROTEIRO[$aid], 'grau' => $pista ? 'pista' : 'anotacao', 'ano' => (int)$ano];
                }
                $pistas = array_values(array_filter($ach, static fn (array $a): bool => $a['grau'] === 'pista'));
                $fam = array_values(array_unique(array_column($pistas, 'familia')));
                $edicoes[(int)$ano] = ['ano' => (int)$ano, 'contratos' => $x['contratos'], 'unidades' => $x['unidades_todas'], 'unidades_sinais' => $x['unidades'], 'fornecedores' => count($x['fornecedores']),
                    'total' => round($x['total_todos'], 2), 'achados' => $ach, 'familias' => $fam,
                    'grau' => count($fam) >= 3 ? 'padrao' : ($pistas ? 'pista' : ($ach ? 'anotacao' : 'nenhum')),
                    'documentos' => array_keys(array_flip(array_column(array_column($ach, 'roteiro'), 1)))];
            }
            ksort($edicoes);
            $ultimo = $edicoes ? $edicoes[array_key_last($edicoes)] : null;
            $padraoAnos = array_keys(array_filter($edicoes, static fn (array $d): bool => $d['grau'] === 'padrao'));
            $out[$id] = $e + ['edicoes' => $edicoes, 'ultima' => $ultimo['ano'] ?? null, 'grau' => $ultimo['grau'] ?? 'nenhum', 'familias' => $ultimo['familias'] ?? [],
                'padrao_anos' => $padraoAnos, 'vigente' => $ultimo !== null && $ultimo['grau'] === 'padrao', 'encerrado' => $ultimo !== null && $ultimo['grau'] !== 'padrao' && $padraoAnos !== []];
        }
        return ['fim' => $hoje, 'minimo' => self::MINIMO_EDICOES, 'n_edicoes' => $nEd, 'calculado' => $calculado, 'cortes' => $cortes, 'taxas' => $taxas, 'eventos' => $out];
    }

    private static function fatoPreco(array $v, array $x, int|string $ano): string
    {
        if (!$v['tem_preco']) {
            return 'Nenhum contrato desta edição traz a quantidade (m², cotas ou inscrições) no objeto; o preço unitário não foi calculado, e a área não se deduz do preço. O documento a pedir é o processo, com a área ou o número de cotas.';
        }
        $t = [];
        foreach ($x['pu'] as $medida => $us) { $t[] = count($us) . ' unidade(s) com preço por ' . $medida . ' de ' . self::brl(min($us)) . ' a ' . self::brl(max($us)); }
        $f = 'Preço unitário em ' . $ano . ': ' . implode('; ', $t) . '.';
        foreach ($v['disp'] as $medida => [$a, $b]) { $f .= ' Diferença de ' . self::pct(($b - $a) / $a) . ' entre unidades na mesma edição (por ' . $medida . '); o corte é ' . self::pct(self::PRECO_DISPERSAO) . '.'; }
        foreach ($v['var'] as $medida => [$anoAnt, $a, $b]) { $f .= ' Variação de ' . self::pct($b / $a - 1) . ' no preço por ' . $medida . ' contra a edição de ' . $anoAnt . ' (' . self::brl($a) . ' para ' . self::brl($b) . '); o corte é ' . self::pct(self::PRECO_VARIACAO) . '.'; }
        return $f;
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Telas, cron e relatório
    // ---------------------------------------------------------------------------------------------------------------

    /** A leitura de hoje, sobre a fonte em cache e os padrões atuais de fornecedor. */
    public static function calcular(?string $hoje = null): array
    {
        $f = self::fonte();
        return self::avaliar($f['linhas'], self::catalogo(), Leitura::orgaoPadroes(), $hoje ?? date('Y-m-d')) + ['nomes_unidades' => $f['nomes'], 'versao' => self::versao()];
    }

    /** Base em cache da versão (cada processo lê uma vez). `aquecer_alertas.php eventos` a recalcula. */
    public static function base(bool $forcar = false): array
    {
        return Interno::emCache('eventos-' . self::versao(), static fn () => self::calcular(), $forcar, 'eventos');
    }

    /** O evento pelo id da URL (letras minúsculas, dígitos e hífen), ou null. */
    public static function caso(string $id): ?array
    {
        $b = self::base();
        $e = $b['eventos'][$id] ?? null;
        return $e === null ? null : $e + ['fim' => $b['fim'], 'calculado' => $b['calculado'], 'n_edicoes' => $b['n_edicoes'], 'minimo' => $b['minimo'], 'cortes' => $b['cortes'], 'taxas' => $b['taxas'], 'nomes_unidades' => $b['nomes_unidades']];
    }

    /**
     * Lista dos eventos para a página de alertas: vigentes (padrão na edição mais recente), encerrados (padrão numa edição anterior) e os demais.
     * @return array{vigentes:list<array>,encerrados:list<array>,outros:list<array>,calculado:bool,n_edicoes:int,minimo:int}
     */
    public static function lista(): array
    {
        $b = self::base();
        $v = $e = $o = [];
        foreach ($b['eventos'] as $x) {
            $l = ['id' => (string)$x['id'], 'nome' => (string)$x['nome'], 'grau' => $x['grau'], 'familias' => $x['familias'], 'ultima' => $x['ultima'], 'padrao_anos' => $x['padrao_anos'], 'edicoes' => count($x['edicoes'])];
            if ($x['vigente']) { $v[] = $l; } elseif ($x['encerrado']) { $e[] = $l; } else { $o[] = $l; }
        }
        return ['vigentes' => $v, 'encerrados' => $e, 'outros' => $o, 'calculado' => $b['calculado'], 'n_edicoes' => $b['n_edicoes'], 'minimo' => $b['minimo']];
    }

    /** Contratos de um conjunto de linhas que estão em eventos do catálogo, agrupados por evento (para a ficha da empresa e a página do órgão). @return list<array> */
    private static function agrupar(callable $filtro): array
    {
        $cat = [];
        foreach (self::catalogo() as $e) { $cat[(string)$e['id']] = (string)$e['nome']; }
        $g = [];
        foreach (self::fonte()['linhas'] as $l) {
            if (!$filtro($l)) { continue; }
            $x = &$g[$l[0]];
            $x ??= ['id' => (string)$l[0], 'nome' => $cat[$l[0]] ?? $l[0], 'contratos' => 0, 'valor' => 0.0, 'anos' => []];
            $x['contratos']++; $x['valor'] += $l[4]; $x['anos'][substr((string)$l[3], 0, 4)] = true;
            unset($x);
        }
        foreach ($g as &$x) { $x['anos'] = array_keys($x['anos']); sort($x['anos']); $x['valor'] = round($x['valor'], 2); }
        unset($x);
        return array_values($g);
    }

    /** Contratos do fornecedor (raiz do CNPJ) em eventos do catálogo. */
    public static function doFornecedor(string $raiz): array
    {
        return self::agrupar(static fn (array $l): bool => $l[2] === $raiz);
    }

    /** Contratos da unidade (sigla do SIGA) em eventos do catálogo. */
    public static function doOrgao(string $sigla): array
    {
        return self::agrupar(static fn (array $l): bool => $l[1] === $sigla);
    }

    /** Minuta de LAI endereçada a uma unidade da edição, com os documentos dos achados. Sem nome de fornecedor nem de pessoa. Puro. */
    public static function minutaLai(array $evento, int $ano, string $sigla, string $nomeUnidade = ''): string
    {
        $ed = $evento['edicoes'][$ano];
        $contratos = array_values(array_filter($ed['contratos'], static fn (array $c): bool => $c[1] === $sigla));
        $l = ['Minuta para revisão humana. Indício para verificação, não acusação.', '', 'Identificação',
            '- Unidade: ' . $sigla . ($nomeUnidade !== '' ? ' - ' . $nomeUnidade : '') . ' (SIGA)', '- Evento: ' . $evento['nome'] . ', edição de ' . $ano . ' (ano da contratação)', '', 'Fatos observados'];
        foreach ($contratos as $c) { $l[] = '- Contrato ' . $c[9] . ' (SIGA), de ' . date('d/m/Y', (int)strtotime((string)$c[3])) . ', ' . self::brl((float)$c[4]) . '.'; }
        foreach ($ed['achados'] as $a) { $l[] = '- ' . $a['titulo'] . ' (família: ' . $a['familia'] . '): ' . $a['fato']; }
        $l[] = ''; $l[] = 'Pedido (Lei 12.527/2011, Lei de Acesso à Informação)';
        foreach ($ed['documentos'] as $d) { $l[] = '- ' . $d . '.'; }
        if (!$ed['documentos']) { $l[] = '- Processo (SEI) da contratação, com a justificativa da escolha do evento e do fornecedor e a pesquisa de preços.'; }
        $l[] = ''; $l[] = 'Solicito cópia ou acesso aos documentos acima, no prazo da lei.';
        return implode("\n", $l) . "\n";
    }

    /**
     * Bloco do relatório semanal (RF-EVT-4): eventos em padrão vigente hoje, edições com contrato novo na semana e candidatos a evento. Sem histórico de evento
     * (RF-EVT-7, P2), "novo em padrão" ainda não se sabe: a lista mostra os que estão em padrão no dia. Puro. @param list<array> $candidatos
     */
    public static function montarSemanal(array $base, array $candidatos, string $de, string $ate): array
    {
        $padrao = $novas = [];
        foreach ($base['eventos'] as $e) {
            if ($e['vigente']) { $padrao[] = ['id' => (string)$e['id'], 'nome' => (string)$e['nome'], 'ano' => $e['ultima'], 'familias' => $e['familias']]; }
            $n = 0; $un = []; $anos = [];
            foreach ($e['edicoes'] as $ano => $x) {
                foreach ($x['contratos'] as $c) { if ($c[3] >= $de && $c[3] <= $ate) { $n++; $un[$c[1]] = true; $anos[$ano] = true; } }
            }
            if ($n > 0) { $novas[] = ['id' => (string)$e['id'], 'nome' => (string)$e['nome'], 'contratos' => $n, 'unidades' => count($un), 'edicoes' => array_keys($anos)]; }
        }
        return ['em_padrao' => $padrao, 'edicoes_novas' => $novas, 'candidatos' => $candidatos, 'n_edicoes' => $base['n_edicoes'], 'minimo' => $base['minimo'], 'calculado' => $base['calculado'],
            'nota' => $base['calculado'] ? null : 'O catálogo tem ' . $base['n_edicoes'] . ' edições; o corte dos 10% mais altos só vale com ' . $base['minimo'] . ' ou mais. Até lá, todo achado de evento é anotação.'];
    }

    /** O bloco semanal de hoje. */
    public static function semanal(string $de, string $ate, ?string $hoje = null): array
    {
        return self::montarSemanal(self::base(), self::candidatos($hoje ?? $ate), $de, $ate);
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Candidatos (proposta automática; nada é gravado no catálogo)
    // ---------------------------------------------------------------------------------------------------------------

    /** Pares de palavras consecutivas do texto normalizado (cada palavra com 3 letras ou mais, sem ser só dígitos). Puro. @return list<string> */
    public static function pares(string $normalizado): array
    {
        $p = explode(' ', $normalizado);
        $r = [];
        for ($i = 0, $k = count($p) - 1; $i < $k; $i++) {
            if (strlen($p[$i]) >= 3 && strlen($p[$i + 1]) >= 3 && !ctype_digit($p[$i]) && !ctype_digit($p[$i + 1])) { $r[$p[$i] . ' ' . $p[$i + 1]] = true; }
        }
        return array_keys($r);
    }

    /**
     * Candidatos a evento: par de palavras que aparece em 40 contratos ou menos no SIGA inteiro, em contratos de categoria evento ou patrocínio de 2 ou mais unidades
     * nos 18 meses até `$hoje`, e que não é vocabulário genérico nem já é apelido do catálogo. `$eventoPorPar`: par => [unidades, fornecedores, valor, exemplos] (18 meses);
     * `$totalPorPar`: par => contratos no SIGA inteiro. Puro.
     * @return list<array{termo:string,unidades:list<string>,fornecedores:int,valor:float,contratos:int,total_siga:int,exemplos:list<string>}>
     */
    public static function montarCandidatos(array $eventoPorPar, array $totalPorPar, array $catalogo, ?array $vocabulario = null): array
    {
        $apelidos = [];
        foreach ($catalogo as $e) { foreach ($e['apelidos'] as $a) { $apelidos[] = self::normalizar((string)$a); } }
        $c = [];
        foreach ($eventoPorPar as $par => $x) {
            $total = $totalPorPar[$par] ?? 0;
            if ($total > 40 || count($x['unidades']) < 2 || self::generico((string)$par, $vocabulario)) { continue; }
            foreach ($apelidos as $a) { if (self::contem((string)$par, $a) || self::contem($a, (string)$par)) { continue 2; } }
            $c[] = ['termo' => (string)$par, 'unidades' => array_keys($x['unidades']), 'fornecedores' => count($x['fornecedores']), 'valor' => round($x['valor'], 2), 'contratos' => $x['contratos'],
                'total_siga' => $total, 'exemplos' => array_slice($x['exemplos'], 0, 3)];
        }
        usort($c, static fn (array $a, array $b) => [count($b['unidades']), $b['valor']] <=> [count($a['unidades']), $a['valor']]);
        return $c;
    }

    /** Candidatos de hoje, em cache (duas leituras do siga_contrato: aquecido por `aquecer_alertas.php eventos-candidatos`). */
    public static function candidatos(string $hoje, bool $forcar = false): array
    {
        return Interno::emCache('eventos-candidatos-' . self::versao() . '-' . substr($hoje, 0, 7), static fn () => self::candidatosCalcular($hoje), $forcar, 'eventos-candidatos');
    }

    private static function candidatosCalcular(string $hoje): array
    {
        $de = (new DateTimeImmutable($hoje))->modify('-18 months')->format('Y-m-d');
        $pdo = Banco::pdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $evento = []; $cat = [];
        try {
            $q = $pdo->query("SELECT SUBSTRING_INDEX(unidade, ' - ', 1) AS un, LEFT(cnpj, 8) AS raiz, valor_total AS v, objeto FROM siga_contrato WHERE " . Empresas::sigaValido()
                . " AND data_contratacao >= '" . $de . "' AND data_contratacao <= '" . $hoje . "' AND objeto IS NOT NULL");
            foreach ($q as $r) {
                $o = (string)$r['objeto'];
                if (isset($cat[$o])) { $c = $cat[$o]; } else { $c = Empresas::categoriaRamoObjeto($o) ?? ''; if (count($cat) < 50000) { $cat[$o] = $c; } }
                if ($c !== 'evento' && stripos($o, 'patroc') === false) { continue; }
                foreach (self::pares(self::normalizar($o)) as $par) {
                    $x = &$evento[$par];
                    $x ??= ['unidades' => [], 'fornecedores' => [], 'valor' => 0.0, 'contratos' => 0, 'exemplos' => []];
                    $x['unidades'][trim((string)$r['un'])] = true; $x['fornecedores'][(string)$r['raiz']] = true; $x['valor'] += (float)$r['v']; $x['contratos']++;
                    if (count($x['exemplos']) < 3) { $x['exemplos'][] = mb_substr($o, 0, 200); }
                    unset($x);
                }
            }
            $q->closeCursor();
            $evento = array_filter($evento, static fn (array $x): bool => count($x['unidades']) >= 2);
            $total = array_fill_keys(array_keys($evento), 0);
            if ($evento) {
                $q = $pdo->query('SELECT objeto FROM siga_contrato WHERE ' . Empresas::sigaValido() . ' AND objeto IS NOT NULL');
                foreach ($q as $r) { foreach (self::pares(self::normalizar((string)$r['objeto'])) as $par) { if (isset($total[$par])) { $total[$par]++; } } }
                $q->closeCursor();
            }
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        return self::montarCandidatos($evento, $total, self::catalogo());
    }
}
