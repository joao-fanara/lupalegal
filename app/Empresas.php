<?php
declare(strict_types=1);

/**
 * Empresas nomeadas nos contratos e nas licitações (tabela `contratacao_empresa`, migração 035).
 *
 * A chave da empresa é o CNPJ: o do texto, senão o achado pela razão social (`empresa_cnpj_razao`,
 * migração 036). Sem CNPJ, a chave é o nome normalizado, e a página diz que é "sem CNPJ". Contratos
 * contam como em /contratos: um contrato e seus aditivos são um só (Contratacoes::agruparContratos).
 */
final class Empresas
{
    public const POR_PAGINA = 25;
    public const RELACOES = ['contrato' => 'Com contrato ou ata', 'licitacao' => 'Com licitação ou contratação direta'];
    public const ORIGENS = ['texto' => 'CNPJ escrito na publicação', 'razao' => 'CNPJ achado pela razão social na base da Receita',
        'aproximada' => 'CNPJ provável, por nome aproximado na base da Receita: confira',
        'confirmada' => 'CNPJ por nome aproximado, confirmado por outra fonte (SIGA ou texto da matéria)',
        'siga' => 'CNPJ do Portal de Compras do Estado (SIGA), pelo mesmo processo ou nome',
        'manual' => 'CNPJ conferido manualmente'];

    /**
     * Um recorte de órgão é aceito? 'sistema' e as chaves de SECTI e vinculadas valem sempre; 'governo' e 'pasta:slug' só nas
     * páginas genéricas (`$secti` falso). Ponto comum de Empresas, Contratações e Prazos públicos (04/12/2026).
     */
    public static function recorteValido(string $recorte, bool $secti = false): bool
    {
        return $recorte === 'sistema' || (isset(Acervo::ENTIDADES[$recorte]) && $recorte !== 'varias')
            || (!$secti && ($recorte === 'governo' || (bool)preg_match('/^pasta:[a-z0-9-]{3,120}$/D', $recorte)));
    }

    /** O recorte quando nenhum (ou um inválido) é escolhido: o governo inteiro; na seção SECTI, a SECTI e vinculadas. */
    public static function recortePadrao(bool $secti = false): string
    {
        return $secti ? 'sistema' : 'governo';
    }

    public static function filtros(array $entrada, bool $secti = false): array
    {
        $texto = static fn(string $k): string => isset($entrada[$k]) && is_scalar($entrada[$k]) ? trim((string)$entrada[$k]) : '';
        $recorte = $texto('recorte');
        if (!self::recorteValido($recorte, $secti)) { $recorte = self::recortePadrao($secti); }
        $ano = $texto('ano');
        $ano = preg_match('/^\d{4}$/D', $ano) && (int)$ano >= 2008 && (int)$ano <= (int)date('Y') ? (int)$ano : 0;
        return ['recorte' => $recorte, 'ano' => $ano, 'q' => mb_substr($texto('q'), 0, 200),
            'relacao' => isset(self::RELACOES[$texto('relacao')]) ? $texto('relacao') : '',
            'cnpj' => in_array($texto('cnpj'), ['com', 'sem'], true) ? $texto('cnpj') : '',
            'processo' => mb_substr($texto('processo'), 0, 60),
            'pagina' => max(1, min(100000, (int)$texto('pagina')))];
    }

    /** Endereço da ficha: o CNPJ, ou "n-" e o nome normalizado com hífens no lugar dos espaços. */
    public static function endereco(array $empresa): string
    {
        return '/empresas/' . ($empresa['cnpj'] ?: 'n-' . rawurlencode(str_replace(' ', '-', $empresa['nome_normalizado'])));
    }

    public static function cnpjFormatado(?string $c): string
    {
        return $c && strlen($c) === 14 ? substr($c, 0, 2) . '.' . substr($c, 2, 3) . '.' . substr($c, 5, 3) . '/'
            . substr($c, 8, 4) . '-' . substr($c, 12) : '';
    }

    /** Nome escrito de cada pasta (orgao_slug), lido das linhas consultadas. */
    private static array $nomesOrgao = [];

    public static function rotuloOrgao(?string $k): string
    {
        return Acervo::ENTIDADES[$k] ?? self::$nomesOrgao[$k] ?? ucfirst(str_replace('-', ' ', (string)$k));
    }

    /** Sigla curta para cabeçalho de tabela: a chave da SECTI e vinculadas, ou as iniciais da pasta. */
    public static function sigla(?string $k): string
    {
        if (isset(Acervo::ENTIDADES[$k])) { return strtoupper((string)$k); }
        $se = str_starts_with((string)$k, 'secretaria-de-estado-');
        $palavras = array_filter(explode('-', $se ? substr((string)$k, 21) : (string)$k),
            static fn($w) => $w !== '' && !in_array($w, ['de', 'da', 'do', 'das', 'dos', 'e', 'a', 'o'], true));
        return ($se ? 'SE' : '') . strtoupper(implode('', array_map(static fn($w) => $w[0], $palavras))) ?: '?';
    }

    /**
     * Sigla oficial por nome de órgão, tirada das unidades do SIGA ("SIGLA - NOME"): chavePasta(nome) => sigla. Com mais de uma sigla para o
     * mesmo nome vale a mais usada (empate: a menor); chave com menos de 8 letras não entra (nome genérico une órgãos diferentes).
     * Cache em Interno::emCache, com chave que muda quando os contratos do SIGA mudam.
     * @return array<string,string>
     */
    public static function siglasSiga(): array
    {
        static $mapa = null;
        if ($mapa !== null) { return $mapa; }
        $v = (string) Banco::valor("SELECT CONCAT(COUNT(*), '-', COALESCE(MAX(codigo), 0)) FROM siga_contrato");
        return $mapa = Interno::emCache('siglas-siga-' . substr(sha1($v), 0, 10), static function (): array {
            $cont = [];
            foreach (Banco::todos("SELECT unidade, COUNT(*) AS n FROM siga_contrato WHERE unidade LIKE '% - %' GROUP BY unidade") as $u) {
                [$sg, $nome] = explode(' - ', (string) $u['unidade'], 2);
                $sg = strtoupper(trim($sg)); $k = self::chavePasta($nome);
                if (preg_match('/^[A-Z0-9][A-Z0-9-]{1,19}$/D', $sg) !== 1 || strlen($k) < 8) { continue; }
                $cont[$k][$sg] = ($cont[$k][$sg] ?? 0) + (int) $u['n'];
            }
            $mapa = [];
            foreach ($cont as $k => $siglas) { uksort($siglas, 'strcmp'); arsort($siglas); $mapa[$k] = (string) array_key_first($siglas); }
            return $mapa;
        }, false, 'siglas-siga');
    }

    /** Sigla do órgão do Diário com a do SIGA quando o nome por extenso casa (SEE => SEEDUC); sem casamento, a de sempre. Só o painel usa. */
    public static function siglaOficial(?string $k): string
    {
        $s = self::sigla($k);
        if (isset(Acervo::ENTIDADES[$k])) { return $s; }
        return self::siglasSiga()[self::chavePasta(self::rotuloOrgao($k))] ?? $s;
    }

    /** slug de pasta => slug canônico do grupo; e canônico => [nome, slugs]. Preenchidos por gruposPastas(). */
    private static ?array $canonico = null;
    private static array $grupos = [];

    /** Chave de comparação do nome de uma pasta: sem acento, sem ligação, "Rio de Janeiro" ou "Estado", sem plural. */
    public static function chavePasta(string $nome): string
    {
        $ws = preg_split('/[^a-z]+/', self::semAcento($nome), -1, PREG_SPLIT_NO_EMPTY);
        $ws = array_filter($ws, static fn($w) => strlen($w) > 1 && !in_array($w, ['de', 'do', 'da', 'dos', 'das', 'rio', 'janeiro', 'estado', 'id'], true));
        return implode('', array_map(static fn($w) => strlen($w) > 4 ? rtrim($w, 's') : $w, $ws));
    }

    /**
     * Junta as grafias da mesma pasta (25/11/2026, pedido do usuário: o filtro repetia "Defesa Civil e Corpo de Bombeiro/
     * Bombeiros Militar", "Comsumidor", "eEconomia", "Criativa P"...). Mesma chave, ou até 2 letras de diferença na chave
     * inteira (erro de digitação). Nomes de fato diferentes, como "Energia" e "Emprego" na antiga Desenvolvimento Econômico,
     * ficam separados. O nome do grupo é a grafia mais usada. Puro sobre a lista: [slug, nome, n] => grupos.
     */
    public static function agruparPastas(array $linhas): array
    {
        usort($linhas, static fn($x, $y) => (int)$y['n'] <=> (int)$x['n']);
        $grupos = [];
        foreach ($linhas as $l) {
            $k = self::chavePasta((string)$l['nome']);
            $alvo = null;
            foreach ($grupos as $gk => $g) {
                if ($gk === $k || (strlen($k) >= 10 && levenshtein(substr($gk, 0, 255), substr($k, 0, 255)) <= 2)) { $alvo = $gk; break; }
            }
            if ($alvo === null) {
                $grupos[$k] = ['slug' => $l['slug'], 'nome' => $l['nome'], 'slugs' => [$l['slug']], 'n' => (int)$l['n']];
            } else {
                $grupos[$alvo]['slugs'][] = $l['slug'];
                $grupos[$alvo]['n'] += (int)$l['n'];
            }
        }
        // Nome cortado (cabeçalho do Diário truncado): um grupo cuja chave é prefixo próprio da chave de outro grupo (único, ou o menor
        // que é prefixo de todos os candidatos), com ≥ 12 caracteres, e cujo nome termina no meio de uma palavra do nome completo, é fundido nele. "Defesa Civil" (nome inteiro)
        // não funde em "Defesa Civil e Corpo de Bombeiros".
        $chaves = array_keys($grupos);
        usort($chaves, static fn($x, $y) => strlen((string)$x) <=> strlen((string)$y));
        foreach ($chaves as $curta) {
            $curta = (string)$curta;
            $alvo = self::alvoCortado($curta, $grupos[$curta]['nome'], array_map(static fn($g) => $g['nome'], $grupos));
            if ($alvo === null) { continue; }
            $grupos[$alvo]['slugs'] = array_merge($grupos[$alvo]['slugs'], $grupos[$curta]['slugs']);
            $grupos[$alvo]['n'] += $grupos[$curta]['n'];
            unset($grupos[$curta]);
        }
        return array_values($grupos);
    }

    /**
     * Para a chave $curta (nome $nomeCurto), a chave do grupo completo de que ela é o nome cortado, ou null. Regra única de agruparPastas()
     * e canonico(). $nomes: chave => nome dos grupos. Candidatos: chaves com $curta como prefixo próprio; vários → vale a menor, se for
     * prefixo de todas (sem esse grupo comum, "infraestr" → "...cidades" e "...obras", não funde); e o nome tem que terminar no meio de palavra.
     */
    private static function alvoCortado(string $curta, string $nomeCurto, array $nomes): ?string
    {
        if (strlen($curta) < 12) { return null; }
        $alvos = array_values(array_filter(array_keys($nomes), static fn($k) => (string)$k !== $curta && str_starts_with((string)$k, $curta)));
        usort($alvos, static fn($x, $y) => strlen((string)$x) <=> strlen((string)$y));
        if ($alvos === []) { return null; }
        $menor = (string)$alvos[0];
        if (count(array_filter($alvos, static fn($k) => str_starts_with((string)$k, $menor))) !== count($alvos)
            || !self::nomeCortado($nomeCurto, (string)$nomes[$alvos[0]])) { return null; }
        return $menor;
    }

    /** O nome curto é o longo cortado no meio de uma palavra? (palavras iguais até a penúltima, a última é prefixo próprio) */
    private static function nomeCortado(string $curto, string $longo): bool
    {
        $pal = static fn(string $n): array => preg_split('/[^a-z0-9]+/', self::semAcento($n), -1, PREG_SPLIT_NO_EMPTY);
        $c = $pal($curto);
        $l = $pal($longo);
        $n = count($c);
        if ($n === 0 || $n > count($l) || array_slice($c, 0, $n - 1) !== array_slice($l, 0, $n - 1)) { return false; }
        return strlen($c[$n - 1]) < strlen($l[$n - 1]) && str_starts_with($l[$n - 1], $c[$n - 1]);
    }

    /** Esquece o agrupamento calculado (só para provas que mudam as pastas no meio da execução). */
    public static function esquecerPastas(): void
    {
        self::$canonico = null;
        self::$grupos = [];
    }

    private static function gruposPastas(): void
    {
        if (self::$canonico !== null) { return; }
        self::$canonico = [];
        $linhas = Banco::todos('SELECT a.orgao_slug AS slug, MIN(a.orgao) AS nome, COUNT(*) AS n FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
            . ' WHERE a.orgao_slug IS NOT NULL AND a.entidade_sistema IS NULL GROUP BY a.orgao_slug');
        foreach (self::agruparPastas($linhas) as $g) {
            self::$grupos[$g['slug']] = $g;
            self::$nomesOrgao[$g['slug']] = $g['nome'];
            foreach ($g['slugs'] as $sl) { self::$canonico[$sl] = $g['slug']; }
        }
    }

    /** WHERE da pasta: todas as grafias do grupo. */
    public static function ondePasta(string $canonico): array
    {
        $p = [];
        foreach (self::slugsDaPasta($canonico) as $i => $sl) { $p['pasta' . $i] = $sl; }
        return ['a.orgao_slug IN (' . implode(',', array_map(static fn($k) => ':' . $k, array_keys($p))) . ')', $p];
    }

    /** A pasta canônica de um slug (as chaves da SECTI e vinculadas passam direto). */
    public static function canonico(?string $orgao): string
    {
        $o = (string)$orgao;
        if ($o === '' || isset(Acervo::ENTIDADES[$o])) { return $o; }
        self::gruposPastas();
        if (!isset(self::$canonico[$o])) {
            // Slug de pasta que não está na tabela de pastas (órgãos do SIGA/score por contrato): mesma regra do nome cortado.
            $nome = ucfirst(str_replace('-', ' ', $o));
            $nomes = [];
            foreach (self::$grupos as $g) { $nomes[self::chavePasta($g['nome'])] = $g['nome']; }
            $alvo = self::alvoCortado(self::chavePasta($nome), $nome, $nomes);
            $g = $alvo === null ? null : array_values(array_filter(self::$grupos, static fn($x) => self::chavePasta($x['nome']) === $alvo))[0] ?? null;
            self::$canonico[$o] = $g['slug'] ?? $o;
        }
        return self::$canonico[$o];
    }

    /**
     * É pasta de verdade? (26/11/2026, pedido do usuário: o filtro e a aba Órgãos mostravam "Várias vinculadas", "?", "AVISOS, EDITAIS E
     * TERMOS DE CONTRATOS", "Coordenadoria Regional Centro Sul I" e cabeçalhos cortados como "Secretaria de estado de inf".) Recebe o slug
     * JÁ canônico. Fica de fora: vazio, "?", "varias"; o que não começa como órgão do Estado (secretaria, gabinete, procuradoria,
     * controladoria, defensoria, governadoria, vice-governadoria, fundação, instituto); nome com "secretaria de estado" repetido (leitura colada); e nome
     * cortado no meio de uma palavra de outra pasta.
     */
    public static function pastaReconhecida(?string $slug): bool
    {
        $o = (string)$slug;
        if ($o === '' || $o === '?' || $o === 'varias') { return false; }
        if (isset(Acervo::ENTIDADES[$o])) { return true; }
        if (!preg_match('/^(?:secretaria|gabinete|procuradoria|controladoria|defensoria|governadoria|vice-governadoria|fundacao|instituto)-/', $o)
            || substr_count($o, 'secretaria-de-estado') > 1) { return false; }
        self::gruposPastas();
        // Cortado no meio de uma palavra de outra pasta ("…de inf" em "…de Infraestrutura e Obras", "…policia p" em "…Polícia Penal").
        // Não basta a chave ser prefixo: ela tira conectivos e plurais, e "Transportes" pareceria o começo de "Transporte e Mobilidade".
        $nome = str_replace('-', ' ', $o);
        foreach (self::$grupos as $g) {
            if (self::nomeCortado($nome, (string)$g['nome'])) { return false; }
        }
        return true;
    }

    /** O 'por_orgao' só com as pastas reconhecidas, e quantos contratos do período ficaram de fora. */
    public static function soPastas(array $porOrgao, string $periodo = 'todos'): array
    {
        $fora = 0;
        foreach ($porOrgao as $slug => $o) {
            if (!self::pastaReconhecida((string)$slug)) { $fora += (int)($o['periodos'][$periodo]['avaliados'] ?? 0); unset($porOrgao[$slug]); }
        }
        return [$porOrgao, $fora];
    }


    /** Lista "a,b,c" de órgãos (GROUP_CONCAT) com as pastas já canônicas e sem repetição. */
    public static function orgaosCanonicos(?string $lista): array
    {
        return array_values(array_unique(array_filter(array_map([self::class, 'canonico'], explode(',', (string)$lista)))));
    }

    /** Pastas fora da SECTI com empresa nos contratos ou licitações, para o filtro: uma por grupo de grafias. */
    public static function pastas(): array
    {
        self::gruposPastas();
        $lista = array_map(static fn($g) => ['slug' => $g['slug'], 'nome' => $g['nome']], self::$grupos);
        usort($lista, static fn($x, $y) => strcmp(self::semAcento($x['nome']), self::semAcento($y['nome'])));
        return $lista;
    }

    /** As pastas reconhecidas (slug => nome), em ordem alfabética sem acento: a lista dos filtros de órgão (Prazos, Contratações). */
    public static function pastasReconhecidas(): array
    {
        $saida = [];
        foreach (self::pastas() as $p) {
            if (self::pastaReconhecida($p['slug'])) { $saida[$p['slug']] = $p['nome']; }
        }
        uasort($saida, static fn(string $a, string $b): int => strcasecmp(self::semAcento($a), self::semAcento($b)));
        return $saida;
    }

    /** Todos os slugs do grupo de uma pasta canônica (para o filtro SQL). */
    public static function slugsDaPasta(string $canonico): array
    {
        self::gruposPastas();
        return self::$grupos[self::canonico($canonico)]['slugs'] ?? [$canonico];
    }

    private const SQL = 'SELECT e.ato_id, e.fonte, e.ordem, e.papel, e.nome, e.nome_normalizado, e.cnpj_divergente, e.razao_do_cnpj,'
        . ' COALESCE(e.cnpj, r.cnpj) AS cnpj, CASE WHEN e.cnpj IS NOT NULL THEN e.origem_cnpj WHEN r.cnpj IS NOT NULL THEN r.origem END AS origem,'
        . ' r.razao_receita, r.situacao AS situacao_receita, r.uf AS uf_receita, r.criterio, r.edicao,'
        . ' a.data_pub, a.entidade_sistema, a.orgao_slug, a.orgao,'
        . ' i.tipo, i.numero, i.instrumento, i.partes, i.objeto, i.valor, i.processo, i.assinatura, i.inicio, i.fim, i.como, i.rescisao,'
        . ' l.fase, l.modalidade, l.numero AS numero_licitacao, l.processo AS processo_licitacao, l.objeto AS objeto_licitacao'
        . ' FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
        . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
        . ' LEFT JOIN contratacao_instrumento i ON e.fonte = \'instrumento\' AND i.ato_id = e.ato_id AND i.ordem = e.ordem'
        . ' LEFT JOIN licitacao_publicacao l ON e.fonte = \'licitacao\' AND l.ato_id = e.ato_id';

    /** Reúne as linhas por empresa. Pura: recebe as linhas da consulta, devolve as empresas. */
    public static function agrupar(array $linhas, DateTimeImmutable $hoje): array
    {
        $grupos = [];
        foreach ($linhas as $l) {
            // Fora da SECTI não há entidade_sistema: a pasta (orgao_slug) faz o papel de órgão, também no agrupamento dos contratos.
            $l['entidade_sistema'] = $l['entidade_sistema'] ?? (isset($l['orgao_slug']) ? self::canonico($l['orgao_slug']) : '?');
            if (isset($l['orgao_slug'], $l['orgao']) && !isset(self::$nomesOrgao[$l['orgao_slug']])) {
                self::$nomesOrgao[$l['orgao_slug']] = $l['orgao'];
            }
            // Matriz e filiais juntas: a chave é a raiz do CNPJ (8 primeiros dígitos).
            $chave = $l['cnpj'] ? substr($l['cnpj'], 0, 8) : 'n:' . $l['nome_normalizado'];
            $grupos[$chave][] = $l;
        }
        $saida = [];
        foreach ($grupos as $chave => $ls) {
            $nomes = array_count_values(array_column($ls, 'nome'));
            arsort($nomes);
            $instr = array_values(array_filter($ls, static fn($l) => $l['fonte'] === 'instrumento' && $l['tipo'] !== null));
            $lic = array_values(array_filter($ls, static fn($l) => $l['fonte'] === 'licitacao' && $l['fase'] !== null));
            $contratos = $instr ? Contratacoes::agruparContratos($instr, $hoje) : [];
            $entidades = [];
            foreach ($contratos as $c) { $entidades[$c['entidade']]['contratos'] = ($entidades[$c['entidade']]['contratos'] ?? 0) + 1; }
            foreach ($lic as $p) { $entidades[$p['entidade_sistema']]['licitacoes'] = ($entidades[$p['entidade_sistema']]['licitacoes'] ?? 0) + 1; }
            uasort($entidades, static fn($x, $y) => [($y['contratos'] ?? 0), ($y['licitacoes'] ?? 0)] <=> [($x['contratos'] ?? 0), ($x['licitacoes'] ?? 0)]);
            $datas = array_column($ls, 'data_pub');
            $grafias = [];
            foreach ($ls as $l) {
                $g = $grafias[$l['nome']] ?? [$l['data_pub'], $l['data_pub']];
                $grafias[$l['nome']] = [min($g[0], $l['data_pub']), max($g[1], $l['data_pub'])];
            }
            $receita = null;
            foreach ($ls as $l) { if (in_array($l['origem'], ['razao', 'confirmada', 'manual'], true)) { $receita = $l; break; } }
            $origens = array_values(array_unique(array_filter(array_column($ls, 'origem'))));
            $cnpjs = array_count_values(array_filter(array_column($ls, 'cnpj')));
            ksort($cnpjs);
            $saida[] = ['chave' => $chave, 'cnpj' => array_key_first($cnpjs) === null ? null : (string)array_key_first($cnpjs),
                'cnpjs' => $cnpjs, 'nome' => array_key_first($nomes),
                'nomes' => array_keys($nomes), 'nome_normalizado' => $ls[0]['nome_normalizado'],
                'origem' => in_array('texto', $origens, true) ? 'texto' : ($origens[0] ?? null), 'receita' => $receita,
                'contratos' => $contratos, 'licitacoes' => $lic, 'entidades' => $entidades,
                'primeira' => min($datas), 'ultima' => max($datas), 'grafias' => $grafias,
                // CNPJ publicado no Diário que na Receita é de outro titular (migração 039): não juntou, mas a ficha avisa.
                'divergentes' => array_values(array_unique(array_filter(array_map(static fn($l) => $l['cnpj_divergente'] ?? null
                    ? $l['cnpj_divergente'] . '|' . $l['razao_do_cnpj'] : null, $ls))))];
        }
        usort($saida, static fn($x, $y) => [count($y['contratos']), count($y['licitacoes']), $x['nome']]
            <=> [count($x['contratos']), count($x['licitacoes']), $y['nome']]);
        return $saida;
    }

    private static function recorte(array $f): array
    {
        [$onde, $p] = match (true) {
            $f['recorte'] === 'sistema' => ['a.entidade_sistema IS NOT NULL', []],
            $f['recorte'] === 'governo' => ['1 = 1', []],
            str_starts_with($f['recorte'], 'pasta:') => self::ondePasta(substr($f['recorte'], 6)),
            default => Acervo::ondeEntidade($f['recorte']),
        };
        if ($f['ano']) {
            $onde .= ' AND a.data_pub BETWEEN :inicio AND :fim';
            $p += ['inicio' => $f['ano'] . '-01-01', 'fim' => $f['ano'] . '-12-31'];
        }
        return [$onde, $p];
    }

    private static function contem(array $e, string $q): bool
    {
        if ($q === '') { return true; }
        $digitos = preg_replace('/\D/', '', $q);
        if (strlen($digitos) >= 8 && str_contains(implode(' ', array_keys($e['cnpjs'] ?? [$e['cnpj'] => 1])), $digitos)) { return true; }
        $palavras = self::palavrasBusca($q);
        foreach ($e['nomes'] as $nome) {
            $n = self::semAcento($nome);
            if (count(array_filter($palavras, static fn ($w) => str_contains($n, $w))) === count($palavras)) { return true; }
        }
        return false;
    }

    /**
     * Palavras da busca por nome: sem acento, de 2 letras ou mais, sem conectivos; a empresa casa se o nome tiver todas, em qualquer ordem.
     * Palavra digitada toda em maiúsculas, com 2 a 4 letras (DAS, ME, SA), é sigla e fica: "DAS Engenharia" não vira "Engenharia".
     * Se nenhuma sobra (ex.: "de ltda"), o termo inteiro vale como trecho, como antes.
     */
    public static function palavrasBusca(string $q): array
    {
        $q = trim($q);
        $p = [];
        foreach (preg_split('/\s+/u', $q) ?: [] as $w) {
            $s = self::semAcento($w);
            if (mb_strlen($s) >= 2 && (preg_match('/^\p{Lu}{2,4}$/u', $w) || !in_array($s, ['de', 'da', 'do', 'das', 'dos', 'e', 'ltda', 'me', 'sa', 'eireli'], true))) { $p[$s] = $s; }
        }
        return $p ? array_values($p) : ($q === '' ? [] : [self::semAcento($q)]);
    }

    /** O termo inteiro (sem acento, espaços únicos), para quem busca por nome: os nomes que o contêm como trecho vão primeiro. */
    public static function termoInteiro(string $q): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::semAcento($q)));
    }

    /** Ordem estável: os itens cujo nome contém o termo inteiro como trecho (sem acento, sem caixa) antes dos que só casam palavra por palavra. */
    public static function trechoPrimeiro(array $itens, string $q, callable $nome): array
    {
        $t = self::termoInteiro($q);
        if ($t === '') { return $itens; }
        $achou = static fn ($i): bool => str_contains(self::termoInteiro((string) $nome($i)), $t);
        $a = $b = [];
        foreach ($itens as $i) { if ($achou($i)) { $a[] = $i; } else { $b[] = $i; } }
        return array_merge($a, $b);
    }

    public static function lista(array $f, DateTimeImmutable $hoje): array
    {
        [$onde, $p] = self::recorte($f);
        $todas = self::listaAgregada($onde, $p);
        $itens = array_values(array_filter($todas, static fn($e) => self::contem($e, $f['q'])
            && (!$f['relacao'] || ($f['relacao'] === 'contrato' ? $e['n_contratos'] : $e['n_licitacoes']))
            && (!$f['cnpj'] || ($f['cnpj'] === 'com') === (bool)$e['cnpj'])));
        $totalContratos = array_sum(array_column($itens, 'n_contratos'));
        $top5 = array_sum(array_column(array_slice($itens, 0, 5), 'n_contratos'));
        // Mapa de calor: as 10 empresas com mais contratos × os 8 órgãos que mais contratam entre elas.
        $linhasMapa = array_slice(array_values(array_filter($itens, static fn($e) => $e['n_contratos'])), 0, 10);
        $colunas = [];
        foreach ($linhasMapa as $e) { foreach ($e['entidades'] as $ent => $n) { $colunas[$ent] = ($colunas[$ent] ?? 0) + ($n['contratos'] ?? 0); } }
        arsort($colunas);
        $resumo = ['empresas' => count($itens), 'com_cnpj' => count(array_filter($itens, static fn($e) => (bool)$e['cnpj'])),
            'contratos' => $totalContratos, 'licitacoes' => array_sum(array_column($itens, 'n_licitacoes')), 'top5' => $top5];
        $paginas = max(1, (int)ceil(count($itens) / self::POR_PAGINA));
        $pagina = min($f['pagina'], $paginas);
        return ['itens' => array_slice($itens, ($pagina - 1) * self::POR_PAGINA, self::POR_PAGINA), 'total' => count($itens),
            'pagina' => $pagina, 'paginas' => $paginas, 'resumo' => $resumo,
            'ranking' => array_slice(array_values(array_filter($itens, static fn($e) => $e['n_contratos'])), 0, 15),
            'mapa' => ['linhas' => $linhasMapa, 'colunas' => array_slice(array_keys(array_filter($colunas)), 0, 8)]];
    }

    /**
     * A lista inteira contada no banco, uma linha por empresa e órgão. Agrupar no PHP as 72 mil linhas do governo
     * inteiro estourou os 512 MB da hospedagem (25/11/2026). Mesma regra de contagem da ficha: um contrato e seus
     * aditivos são um só (órgão, processo, tipo e número; sem número ou processo, cada instrumento). Sem
     * REGEXP_REPLACE: a produção é MySQL 5.7.
     */
    public static function listaAgregada(string $onde, array $p): array
    {
        $chave = "COALESCE(LEFT(COALESCE(e.cnpj, r.cnpj), 8), CONCAT('n:', e.nome_normalizado))";   // matriz e filiais juntas
        $orgao = 'COALESCE(a.entidade_sistema, a.orgao_slug)';
        $proc = "UPPER(REPLACE(REPLACE(REPLACE(REPLACE(i.processo, '-', ''), '/', ''), '.', ''), ' ', ''))";
        Banco::pdo()->exec('SET SESSION group_concat_max_len = 65536');
        $linhas = Banco::todos('SELECT ' . $chave . ' AS chave_empresa, ' . $orgao . ' AS chave_orgao, MIN(COALESCE(e.cnpj, r.cnpj)) AS cnpj,'
            . ' GROUP_CONCAT(DISTINCT COALESCE(e.cnpj, r.cnpj)) AS cnpjs,'
            . ' MAX(e.nome_normalizado) AS nome_normalizado, GROUP_CONCAT(DISTINCT e.nome SEPARATOR \'\n\') AS nomes,'
            . " MAX(e.cnpj IS NOT NULL) AS tem_texto, MAX(r.origem) AS origem_r, MAX(a.data_pub) AS ultima, MIN(a.data_pub) AS primeira, MAX(a.orgao) AS orgao_nome,"
            . " COUNT(DISTINCT CASE WHEN e.fonte = 'instrumento' AND i.tipo IS NOT NULL THEN"
            . "   IF(i.processo <> '' AND i.numero <> '', CONCAT(" . $proc . ", '|', i.tipo, '|', i.numero), CONCAT('ato:', e.ato_id, ':', e.ordem)) END) AS contratos,"
            . " COUNT(DISTINCT CASE WHEN e.fonte = 'licitacao' AND l.fase IS NOT NULL THEN e.ato_id END) AS licitacoes"
            . ' FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
            . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
            . " LEFT JOIN contratacao_instrumento i ON e.fonte = 'instrumento' AND i.ato_id = e.ato_id AND i.ordem = e.ordem"
            . " LEFT JOIN licitacao_publicacao l ON e.fonte = 'licitacao' AND l.ato_id = e.ato_id"
            . ' WHERE ' . $onde . ' GROUP BY chave_empresa, chave_orgao', $p);
        $empresas = [];
        foreach ($linhas as $l) {
            if ($l['orgao_nome'] && !isset(self::$nomesOrgao[$l['chave_orgao']])) { self::$nomesOrgao[$l['chave_orgao']] = $l['orgao_nome']; }
            $e = &$empresas[$l['chave_empresa']];
            $e ??= ['chave' => $l['chave_empresa'], 'cnpj' => $l['cnpj'], 'nome_normalizado' => $l['nome_normalizado'], 'nomes' => [], 'cnpjs' => [],
                'tem_texto' => false, 'origem_r' => null, 'n_contratos' => 0, 'n_licitacoes' => 0, 'entidades' => [], 'ultima' => '', 'primeira' => '9999'];
            foreach (explode("\n", (string)$l['nomes']) as $n) { $e['nomes'][$n] = ($e['nomes'][$n] ?? 0) + 1; }
            foreach (array_filter(explode(',', (string)$l['cnpjs'])) as $c) { $e['cnpjs'][$c] = 1; }
            $e['cnpj'] = $e['cnpj'] && $l['cnpj'] ? min($e['cnpj'], $l['cnpj']) : ($e['cnpj'] ?: $l['cnpj']);
            $e['tem_texto'] = $e['tem_texto'] || $l['tem_texto'];
            $e['origem_r'] = $e['origem_r'] ?: $l['origem_r'];
            $e['n_contratos'] += (int)$l['contratos'];
            $e['n_licitacoes'] += (int)$l['licitacoes'];
            if ((int)$l['contratos'] || (int)$l['licitacoes']) {
                $o = self::canonico($l['chave_orgao']);
                $e['entidades'][$o] = ['contratos' => ($e['entidades'][$o]['contratos'] ?? 0) + (int)$l['contratos'],
                    'licitacoes' => ($e['entidades'][$o]['licitacoes'] ?? 0) + (int)$l['licitacoes']];
            }
            $e['ultima'] = max($e['ultima'], (string)$l['ultima']);
            $e['primeira'] = min($e['primeira'], (string)$l['primeira']);
            unset($e);
        }
        $saida = [];
        foreach ($empresas as $e) {
            arsort($e['nomes']);
            uasort($e['entidades'], static fn($x, $y) => [$y['contratos'], $y['licitacoes']] <=> [$x['contratos'], $x['licitacoes']]);
            ksort($e['cnpjs']);
            $e['nome'] = (string)array_key_first($e['nomes']);
            $e['nomes'] = array_keys($e['nomes']);
            $e['origem'] = $e['cnpj'] ? ($e['tem_texto'] ? 'texto' : $e['origem_r']) : null;
            $saida[] = $e;
        }
        usort($saida, static fn($x, $y) => [$y['n_contratos'], $y['n_licitacoes'], $x['nome']] <=> [$x['n_contratos'], $x['n_licitacoes'], $y['nome']]);
        return $saida;
    }

    /**
     * Empresas de um processo, no Diário e no SIGA. Com 16 dígitos (SEI) o Diário casa por LIKE no número com barras; outro
     * formato casa pelos dígitos (um scan, aceitável). SIGA por processo_digitos. Do SIGA só entra fornecedor com CNPJ de 14
     * dígitos: nada de CPF nem de pessoa física. Não consulta o SEI (captcha).
     */
    public static function porProcesso(string $entrada): array
    {
        $entrada = mb_substr(trim($entrada), 0, 60);
        $d = preg_replace('/\D/', '', $entrada);
        $r = ['entrada' => $entrada, 'digitos' => $d, 'numero' => $entrada, 'curto' => strlen($d) < 8, 'diario' => [], 'siga' => []];
        if ($r['curto'] || strlen($d) > 40) { $r['curto'] = true; return $r; }
        if (strlen($d) === 16) {
            $r['numero'] = 'SEI-' . substr($d, 0, 6) . '/' . substr($d, 6, 6) . '/' . substr($d, 12);
            $cond = '%s LIKE :p'; $p = ['p' => '%' . substr($d, 0, 6) . '/' . substr($d, 6, 6) . '/' . substr($d, 12) . '%'];
        } else {
            $cond = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(UPPER(%s), 'SEI', ''), '-', ''), '/', ''), '.', ''), ' ', '') = :p"; $p = ['p' => $d];
        }
        $base = 'SELECT e.nome, e.nome_normalizado, e.papel, COALESCE(e.cnpj, r.cnpj) AS cnpj, e.ato_id, a.data_pub FROM contratacao_empresa e'
            . ' JOIN atos a ON a.id = e.ato_id LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
            . " AND r.origem <> 'aproximada'";   // aproximado só aparece na ficha, com o aviso de conferir
        $linhas = array_merge(
            Banco::todos($base . " JOIN contratacao_instrumento i ON e.fonte = 'instrumento' AND i.ato_id = e.ato_id AND i.ordem = e.ordem WHERE "
                . sprintf($cond, 'i.processo') . ' ORDER BY a.data_pub DESC LIMIT 300', $p),
            Banco::todos($base . " JOIN licitacao_publicacao l ON e.fonte = 'licitacao' AND l.ato_id = e.ato_id WHERE "
                . sprintf($cond, 'l.processo') . ' ORDER BY a.data_pub DESC LIMIT 300', $p));
        usort($linhas, static fn($x, $y) => [$y['data_pub'], $y['ato_id']] <=> [$x['data_pub'], $x['ato_id']]);
        foreach ($linhas as $l) {
            $k = $l['cnpj'] ? substr($l['cnpj'], 0, 8) : 'n:' . $l['nome_normalizado'];
            $x = &$r['diario'][$k];
            $x ??= ['nome' => $l['nome'], 'nome_normalizado' => $l['nome_normalizado'], 'cnpj' => $l['cnpj'], 'papeis' => [], 'ato_id' => $l['ato_id'], 'data_pub' => $l['data_pub'], 'n' => 0];
            $x['papeis'][$l['papel']] = 1; $x['n']++;
            unset($x);
        }
        foreach ($r['diario'] as &$x) { $x['papeis'] = array_keys($x['papeis']); }
        unset($x);
        $r['diario'] = array_values($r['diario']);
        $vistos = [];
        foreach (Banco::todos('SELECT fornecedor, cnpj FROM siga_contrato WHERE processo_digitos = :d ORDER BY fornecedor LIMIT 200', ['d' => $d]) as $s) {
            if (!preg_match('/^\d{14}$/D', (string)$s['cnpj']) || isset($vistos[$s['cnpj']]) || count($vistos) >= 30) { continue; }
            $vistos[$s['cnpj']] = 1;
            $r['siga'][] = ['fornecedor' => $s['fornecedor'], 'cnpj' => $s['cnpj'], 'ficha' => self::temFicha($s['cnpj'])];
        }
        return $r;
    }

    private static function temFicha(string $cnpj): bool
    {
        $c = substr($cnpj, 0, 8) . '%';
        return (bool)Banco::valor('SELECT 1 FROM contratacao_empresa WHERE cnpj LIKE :c LIMIT 1', ['c' => $c])
            || (bool)Banco::valor('SELECT 1 FROM empresa_cnpj_razao WHERE cnpj LIKE :c LIMIT 1', ['c' => $c]);
    }

    /** Ficha sem CNPJ: fornecedores do SIGA nos mesmos processos das publicações dela. Pista, não confirmação. */
    public static function pistasCnpj(array $e): array
    {
        $procs = [];
        foreach ($e['contratos'] as $c) { $procs[preg_replace('/\D/', '', (string)$c['processo'])] ??= $c['processo']; }
        foreach ($e['licitacoes'] as $l) { $procs[preg_replace('/\D/', '', (string)($l['processo_licitacao'] ?? ''))] ??= $l['processo_licitacao']; }
        $procs = array_slice(array_filter($procs, static fn($v, $k) => strlen((string)$k) >= 8 && strlen((string)$k) <= 40, ARRAY_FILTER_USE_BOTH), 0, 50, true);
        if (!$procs) { return []; }
        $ds = array_map('strval', array_keys($procs));
        // Agrupado por CNPJ: o mesmo fornecedor em muitos dos processos da empresa é a pista forte; em um só, fraca.
        $saida = [];
        foreach (Banco::todos('SELECT processo_digitos AS d, fornecedor, cnpj FROM siga_contrato WHERE processo_digitos IN (' . implode(',', array_fill(0, count($ds), '?'))
            . ') ORDER BY processo_digitos, fornecedor LIMIT 1000', $ds) as $s) {
            if (!preg_match('/^\d{14}$/D', (string)$s['cnpj'])) { continue; }
            $x = &$saida[$s['cnpj']];
            $x ??= ['cnpj' => $s['cnpj'], 'fornecedor' => $s['fornecedor'], 'processos' => [], 'de' => count($procs)];
            $x['processos'][$s['d']] = $procs[$s['d']];
            unset($x);
        }
        foreach ($saida as &$x) { $x['n'] = count($x['processos']); $x['processos'] = array_values($x['processos']); }
        unset($x);
        uasort($saida, static fn($a, $b) => [$b['n'], $a['cnpj']] <=> [$a['n'], $b['cnpj']]);
        return array_slice(array_values($saida), 0, 20);
    }

    /** A empresa pela chave do endereço; null se não houver nada publicado com ela no acervo carregado. */
    public static function ficha(string $chave, DateTimeImmutable $hoje): ?array
    {
        if (preg_match('/^\d{14}$/D', $chave)) {
            // Sem COALESCE no filtro: com ele o banco varria a tabela inteira a cada ficha (relatório de 38 s em 25/11/2026).
            // A raiz inteira (matriz e filiais); LIKE com prefixo usa o índice de cnpj.
            $onde = '(e.cnpj LIKE :cnpj OR (e.cnpj IS NULL AND e.nome_normalizado IN (SELECT nome_normalizado FROM empresa_cnpj_razao WHERE cnpj LIKE :cnpj2)))';
            $p = ['cnpj' => substr($chave, 0, 8) . '%', 'cnpj2' => substr($chave, 0, 8) . '%'];
        } elseif (str_starts_with($chave, 'n-') && preg_match('/^[a-z0-9& ]{1,300}$/D', $nn = str_replace('-', ' ', substr($chave, 2)))) {
            $onde = 'e.nome_normalizado = :nn AND e.cnpj IS NULL AND r.cnpj IS NULL';
            $p = ['nn' => $nn];
        } else {
            return null;
        }
        $grupos = self::agrupar(Banco::todos(self::SQL . ' WHERE ' . $onde, $p), $hoje);
        if (!$grupos) { return null; }
        $e = $grupos[0];
        if (isset($e['cnpjs'][$chave])) { $e['cnpj'] = $chave; }   // o CNPJ pedido no endereço fica no cabeçalho
        $eventos = [];
        foreach ($e['contratos'] as $c) {
            foreach ($c['historico'] as $h) {
                $eventos[] = ['data' => $h['data_pub'], 'tipo' => $h === $c['historico'][array_key_last($c['historico'])] ? 'Contrato' : 'Aditivo ou apostila',
                    'titulo' => $h['instrumento'], 'entidade' => $h['entidade_sistema'], 'ato_id' => $h['ato_id']];
            }
        }
        foreach ($e['licitacoes'] as $l) {
            $eventos[] = ['data' => $l['data_pub'], 'tipo' => Contratacoes::FASES[$l['fase']] ?? $l['fase'],
                'titulo' => trim((Contratacoes::MODALIDADES[$l['modalidade']] ?? '') . ' ' . ($l['numero_licitacao'] ?? '')) ?: 'Publicação de licitação',
                'entidade' => $l['entidade_sistema'], 'ato_id' => $l['ato_id']];
        }
        usort($eventos, static fn($x, $y) => [$y['data'], $y['ato_id']] <=> [$x['data'], $x['ato_id']]);
        $raiz = $e['cnpj'] ? substr($e['cnpj'], 0, 8) : null;
        $cadastro = $raiz ? Banco::um('SELECT * FROM empresa_receita WHERE raiz = :r', ['r' => $raiz]) : null;
        $vinculos = $raiz ? self::vinculosDe($raiz, array_keys($e['entidades'])) : [];
        $pistas = $e['cnpj'] ? [] : self::pistasCnpj($e);
        return $e + ['pistas' => $pistas, 'eventos' => $eventos, 'gantt' => self::gantt($e['contratos']), 'cadastro' => $cadastro,
            'troca_nome' => $troca = self::trocaDeNome($e['grafias'], $cadastro['razao_social'] ?? null),
            'sancoes' => $sancoes = ($raiz ? self::sancoesDe($raiz) : []),
            'tcerj' => $raiz ? self::votosTcerj($raiz) : ['consulta' => null, 'votos' => []],
            // Outras empresas a que o Diário atribuiu este CNPJ: erro de publicação ou troca de nome, a verificar.
            'outros_nomes' => $outros = ($raiz ? Banco::todos('SELECT e.nome, COUNT(*) AS n, MIN(a.data_pub) AS primeira, MAX(a.data_pub) AS ultima'
                . ' FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id WHERE e.cnpj_divergente LIKE :r GROUP BY e.nome ORDER BY n DESC',
                ['r' => $raiz . '%']) : []),
            'siga_data' => $raiz ? Banco::valor("SELECT data_extracao FROM siga_extracao WHERE arquivo = 'SANCOES'") : null,
            'vinculos' => $vinculos, 'alertas' => array_merge(self::alertasSancao($sancoes),
                $e['divergentes'] ? [['tipo' => 'cnpj', 'texto' => 'O Diário publicou para esta empresa um CNPJ que na Receita é de outra', 'ancora' => '#empresa-cnpj-divergente']] : [],
                $outros ? [['tipo' => 'cnpj', 'texto' => 'Este CNPJ aparece no Diário com o nome de ' . count($outros) . (count($outros) === 1 ? ' outra empresa' : ' outras empresas'),
                    'ancora' => '#empresa-cnpj-divergente']] : [], $troca ? [['tipo' => 'nome', 'texto' => 'Nome mudou com o mesmo CNPJ',
                'ancora' => '#empresa-nomes']] : [], self::alertas($e['primeira'], $cadastro, $vinculos))];
    }

    public const VINCULOS = ['socio' => 'sócio ou administrador em comum', 'sociedade' => 'uma é sócia da outra',
        'endereco' => 'mesmo endereço', 'telefone' => 'mesmo telefone', 'email' => 'mesmo e-mail'];

    /**
     * Nome, CNPJ, órgãos e publicações de cada raiz de CNPJ, por consultas que usam os índices de `cnpj` (o do texto e o
     * achado pela Receita ou SIGA). Substitui os filtros por LEFT(COALESCE(...)), que varriam a tabela inteira.
     */
    public static function empresasPorRaiz(array $raizes): array
    {
        $saida = [];
        foreach (array_chunk(array_values(array_unique(array_map('strval', $raizes))), 300) as $lote) {
            $par = [];
            $condE = [];
            $condR = [];
            foreach ($lote as $i => $r) {
                if (!preg_match('/^\d{8}$/D', $r)) { continue; }
                $par['e' . $i] = $r . '%';
                $par['r' . $i] = $r . '%';
                $condE[] = 'e.cnpj LIKE :e' . $i;
                $condR[] = 'r.cnpj LIKE :r' . $i;
            }
            if (!$condE) { continue; }
            $campos = ' MIN(e.nome) AS nome, GROUP_CONCAT(DISTINCT COALESCE(a.entidade_sistema, a.orgao_slug)) AS orgaos, COUNT(DISTINCT e.ato_id) AS publicacoes';
            $linhas = array_merge(
                Banco::todos('SELECT LEFT(e.cnpj, 8) AS raiz, MIN(e.cnpj) AS cnpj,' . $campos . ' FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
                    . ' WHERE ' . implode(' OR ', $condE) . ' GROUP BY LEFT(e.cnpj, 8)', array_intersect_key($par, array_flip(array_map(static fn($c) => substr($c, strpos($c, ':') + 1), $condE)))),
                Banco::todos('SELECT LEFT(r.cnpj, 8) AS raiz, MIN(r.cnpj) AS cnpj,' . $campos . ' FROM empresa_cnpj_razao r'
                    . ' JOIN contratacao_empresa e ON e.nome_normalizado = r.nome_normalizado AND e.cnpj IS NULL JOIN atos a ON a.id = e.ato_id'
                    . ' WHERE ' . implode(' OR ', $condR) . ' GROUP BY LEFT(r.cnpj, 8)', array_intersect_key($par, array_flip(array_map(static fn($c) => substr($c, strpos($c, ':') + 1), $condR))))
            );
            foreach ($linhas as $l) {
                $x = $saida[$l['raiz']] ?? null;
                $saida[$l['raiz']] = $x === null ? $l : ['raiz' => $l['raiz'], 'cnpj' => min($x['cnpj'], $l['cnpj']), 'nome' => $x['nome'],
                    'orgaos' => implode(',', array_unique(array_merge(explode(',', (string)$x['orgaos']), explode(',', (string)$l['orgaos'])))),
                    'publicacoes' => (int)$x['publicacoes'] + (int)$l['publicacoes']];
            }
        }
        return $saida;
    }

    /** Outras contratadas com vínculo detectado, mais fortes primeiro (sociedade, sócio, órgão em comum). */
    public static function vinculosDe(string $raiz, array $orgaos): array
    {
        $pares = Banco::todos('SELECT IF(raiz_a = :r1, raiz_b, raiz_a) AS outra, GROUP_CONCAT(tipo ORDER BY tipo) AS tipos FROM empresa_vinculo'
            . ' WHERE raiz_a = :r2 OR raiz_b = :r3 GROUP BY outra', ['r1' => $raiz, 'r2' => $raiz, 'r3' => $raiz]);
        if (!$pares) { return []; }
        $nomes = self::empresasPorRaiz(array_column($pares, 'outra'));
        $saida = [];
        foreach ($pares as $par) {
            $n = $nomes[$par['outra']] ?? null;
            if (!$n) { continue; }
            $tipos = explode(',', $par['tipos']);
            $comuns = array_values(array_intersect($orgaos, self::orgaosCanonicos($n['orgaos'])));
            $saida[] = ['cnpj' => $n['cnpj'], 'nome' => $n['nome'], 'nome_normalizado' => '', 'tipos' => $tipos, 'orgaos_comuns' => $comuns,
                'forte' => (bool)array_intersect($tipos, ['socio', 'sociedade'])];
        }
        usort($saida, static fn($x, $y) => [$y['forte'], (bool)$y['orgaos_comuns'], count($y['tipos']), $x['nome']]
            <=> [$x['forte'], (bool)$x['orgaos_comuns'], count($x['tipos']), $y['nome']]);
        return $saida;
    }

    /** Selos do topo da ficha. Cada um é indício para verificação, com a evidência na própria ficha. */
    public static function alertas(string $primeira, ?array $cadastro, array $vinculos): array
    {
        $a = [];
        if ($cadastro && $cadastro['abertura']) {
            $meses = (int)round((strtotime($primeira) - strtotime($cadastro['abertura'])) / (86400 * 30.44));
            if ($meses < 12) {
                $a[] = ['tipo' => 'recente', 'texto' => 'CNPJ aberto ' . ($meses <= 0 ? 'depois da' : ($meses === 1 ? '1 mês antes da' : $meses . ' meses antes da'))
                    . ' primeira publicação aqui', 'ancora' => '#empresa-cadastro'];
            }
        }
        if ($cadastro && $cadastro['situacao'] && $cadastro['situacao'] !== 'Ativa') {
            $a[] = ['tipo' => 'situacao', 'texto' => 'Situação na Receita: ' . mb_strtolower($cadastro['situacao']), 'ancora' => '#empresa-cadastro'];
        }
        $fortes = count(array_filter($vinculos, static fn($v) => $v['forte']));
        if ($fortes) {
            $a[] = ['tipo' => 'socio', 'texto' => $fortes . ($fortes === 1 ? ' contratada' : ' contratadas') . ' com sócio em comum ou ligação societária', 'ancora' => '#empresa-vinculos'];
        }
        if (count($vinculos) > $fortes) {
            $n = count($vinculos) - $fortes;
            $a[] = ['tipo' => 'contato', 'texto' => $n . ($n === 1 ? ' contratada' : ' contratadas') . ' com mesmo endereço, telefone ou e-mail', 'ancora' => '#empresa-vinculos'];
        }
        return $a;
    }

    /**
     * ÁREA RESTRITA (/interno/?p=empresas). Todos os pares com vínculo, com o detalhe que a página pública não mostra
     * (nome do sócio, CPF mascarado, qualificação, contato em comum). Nunca chamar de uma rota pública.
     */
    public static function vinculosInterno(array $entrada): array
    {
        $texto = static fn(string $k): string => isset($entrada[$k]) && is_scalar($entrada[$k]) ? trim((string)$entrada[$k]) : '';
        $f = ['recorte' => $texto('recorte') === 'governo' ? 'governo' : 'secti',
            'tipo' => isset(self::VINCULOS[$texto('tipo')]) ? $texto('tipo') : '',
            'orgao' => $texto('orgao') === '1', 'q' => mb_substr($texto('q'), 0, 200),
            'pagina' => max(1, min(100000, (int)$texto('pagina')))];
        $f['sucessao'] = $texto('sucessao') === '1';
        $receita = [];
        foreach (Banco::todos('SELECT raiz, abertura, situacao, data_situacao, cnae, razao_social FROM empresa_receita') as $x) { $receita[$x['raiz']] = $x; }
        $sancionadas = [];
        foreach (Banco::todos("SELECT LEFT(cnpj, 8) AS raiz, CONCAT('(', categoria, ')') AS enquadramento, COALESCE(publicacao, inicio) AS quando,"
            . " CONCAT('CGU ', cadastro, ': ', orgao) AS orgao FROM sancao_federal WHERE tipo_pessoa = 'J'") as $s) {
            $sancionadas[$s['raiz']][] = self::tipoSancao((string)$s['enquadramento']) . ($s['quando'] ? ' em ' . self::dataBr($s['quando']) : '') . ' (' . $s['orgao'] . ')';
        }
        foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, enquadramento, COALESCE(efetivacao, inicio) AS quando, orgao FROM siga_sancao') as $s) {
            $sancionadas[$s['raiz']][] = self::tipoSancao((string)$s['enquadramento']) . ($s['quando'] ? ' em ' . self::dataBr($s['quando']) : '')
                . ($s['orgao'] ? ' (' . $s['orgao'] . ')' : '');
        }
        $info = [];
        foreach (Banco::todos('SELECT LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz, MIN(COALESCE(e.cnpj, r.cnpj)) AS cnpj, MIN(e.nome) AS nome,'
            . ' MIN(a.data_pub) AS primeira, MAX(a.data_pub) AS ultima,'
            . ' GROUP_CONCAT(DISTINCT COALESCE(a.entidade_sistema, a.orgao_slug)) AS orgaos, MAX(a.entidade_sistema IS NOT NULL) AS secti'
            . ' FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
            . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
            . ' WHERE COALESCE(e.cnpj, r.cnpj) IS NOT NULL GROUP BY LEFT(COALESCE(e.cnpj, r.cnpj), 8)') as $i) {
            if (!empty($receita[$i['raiz']]['razao_social'])) { $i['nome'] = $receita[$i['raiz']]['razao_social']; }   // não a primeira grafia lida no Diário
            $info[$i['raiz']] = $i + ($receita[$i['raiz']] ?? ['abertura' => null, 'situacao' => null, 'data_situacao' => null, 'cnae' => null, 'razao_social' => null])
                + ['sancoes' => $sancionadas[$i['raiz']] ?? []];
        }
        $detalhes = [];
        foreach (Banco::todos('SELECT raiz_a, raiz_b, tipo, detalhe FROM empresa_vinculo_detalhe ORDER BY id') as $d) {
            $detalhes[$d['raiz_a'] . '|' . $d['raiz_b']][] = $d;
        }
        $limpar = static fn(string $s): string => self::semAcento($s);
        $itens = [];
        foreach (Banco::todos('SELECT raiz_a, raiz_b, GROUP_CONCAT(tipo ORDER BY tipo) AS tipos FROM empresa_vinculo GROUP BY raiz_a, raiz_b') as $par) {
            $a = $info[$par['raiz_a']] ?? null;
            $b = $info[$par['raiz_b']] ?? null;
            if (!$a || !$b) { continue; }
            $tipos = explode(',', $par['tipos']);
            $comuns = array_values(array_intersect(self::orgaosCanonicos($a['orgaos']), self::orgaosCanonicos($b['orgaos'])));
            $det = array_map(static fn($d) => ['detalhe' => strtr($d['detalhe'], [$par['raiz_a'] => $a['nome'], $par['raiz_b'] => $b['nome']])] + $d,
                $detalhes[$par['raiz_a'] . '|' . $par['raiz_b']] ?? []);
            // "Mesmos donos" exige a pessoa como dona nas duas empresas. Diretor ou conselheiro em comum é estrutura normal de
            // sociedade anônima (Telefônica, Claro, Localiza apareciam no topo do risco por isso, 25/11/2026).
            $dono = (bool)array_filter($det, static fn($x) => $x['tipo'] === 'socio' && self::donoNasDuas((string)$x['detalhe']));
            $efetivos = array_values(array_diff($tipos, $dono ? ['sociedade'] : ['socio', 'sociedade']));
            $item = ['a' => $a, 'b' => $b, 'tipos' => $tipos, 'comuns' => $comuns, 'detalhes' => $det, 'dono' => $dono,
                'forte' => $dono, 'sucessao' => self::sucessao($a, $b, $efetivos)];
            if (($f['recorte'] === 'secti' && !$a['secti'] && !$b['secti']) || ($f['tipo'] && !in_array($f['tipo'], $tipos, true))
                || ($f['orgao'] && !$comuns) || ($f['sucessao'] && !$item['sucessao'])) { continue; }
            if ($f['q'] !== '' && !str_contains($limpar($a['nome'] . ' ' . $b['nome'] . ' ' . $a['cnpj'] . ' ' . $b['cnpj'] . ' '
                . implode(' ', array_column($det, 'detalhe'))), $limpar($f['q']))) { continue; }
            $itens[] = $item;
        }
        usort($itens, static fn($x, $y) => [(bool)$y['sucessao'], $y['forte'], (bool)$y['comuns'], count($y['tipos']), $x['a']['nome']]
            <=> [(bool)$x['sucessao'], $x['forte'], (bool)$x['comuns'], count($x['tipos']), $y['a']['nome']]);
        $paginas = max(1, (int)ceil(count($itens) / 50));
        $pagina = min($f['pagina'], $paginas);
        return ['f' => $f, 'todos' => $itens, 'itens' => array_slice($itens, ($pagina - 1) * 50, 50), 'total' => count($itens),
            'pagina' => $pagina, 'paginas' => $paginas,
            'edicao' => Banco::valor('SELECT MAX(edicao) FROM empresa_vinculo')];
    }

    private static function dataBr(?string $iso): string
    {
        return $iso ? implode('/', array_reverse(explode('-', substr($iso, 0, 10)))) : '—';
    }

    /**
     * O detalhe de um sócio em comum ("NOME (CPF ...): Sócio-Administrador em A; Diretor em B") mostra a pessoa como dona
     * nas duas empresas? Dona: sócio, titular, empresário. Diretor, conselheiro, presidente, procurador: não.
     */
    public static function donoNasDuas(string $detalhe): bool
    {
        // Pessoa física: empresa sócia de duas contratadas é holding ou consorciada (grupo), não "laranja".
        if (!str_contains($detalhe, '(CPF')) { return false; }
        $partes = explode(';', (string)substr($detalhe, (int)strrpos($detalhe, '):') + 2));
        if (count($partes) < 2) { return false; }
        foreach ($partes as $q) {
            if (!preg_match('/s[óo]ci|titular|empres[áa]ri/iu', $q) || preg_match('/procurador|representante/iu', $q)) { return false; }
        }
        return true;
    }

    /** Palavras que não distinguem empresas: forma jurídica, porte e ligações. */
    private const PALAVRAS_VAZIAS = ['ltda', 'me', 'epp', 'eireli', 'sa', 's', 'a', 'de', 'da', 'do', 'das', 'dos', 'e', 'em', 'cia',
        'comercio', 'servicos', 'industria', 'empresa', 'grupo', 'brasil', 'rio', 'janeiro', 'rj', 'mei', 'slu', 'limitada'];

    /** Mesmo nome escrito de outro jeito (abreviação, acento, forma jurídica)? Metade ou mais das palavras distintivas em comum. */
    public static function nomesParecidos(string $x, string $y): bool
    {
        $palavras = static function (string $s): array {
            $s = self::semAcento($s);
            return array_values(array_diff(array_unique(preg_split('/[^a-z0-9]+/', $s, -1, PREG_SPLIT_NO_EMPTY)), self::PALAVRAS_VAZIAS));
        };
        [$a, $b] = [$palavras($x), $palavras($y)];
        if (!$a || !$b) { return $a === $b; }
        return count(array_intersect($a, $b)) / min(count($a), count($b)) >= 0.5;
    }

    /**
     * Troca de nome com o mesmo CNPJ: os nomes do Diário em grupos de grafias parecidas, em ordem de data. Mais de um
     * grupo = o nome mudou. 'receita' traz a razão social de hoje quando ela não se parece com o último nome do Diário.
     */
    public static function trocaDeNome(array $grafias, ?string $razaoReceita): ?array
    {
        uasort($grafias, static fn($x, $y) => $x[0] <=> $y[0]);
        $grupos = [];
        foreach ($grafias as $nome => [$primeira, $ultima]) {
            foreach ($grupos as &$g) {
                if (self::nomesParecidos($g['nome'], (string)$nome)) {
                    $g['primeira'] = min($g['primeira'], $primeira);
                    $g['ultima'] = max($g['ultima'], $ultima);
                    continue 2;
                }
            }
            unset($g);
            $grupos[] = ['nome' => (string)$nome, 'primeira' => $primeira, 'ultima' => $ultima];
        }
        unset($g);
        usort($grupos, static fn($x, $y) => $x['primeira'] <=> $y['primeira']);
        $ultimo = end($grupos)['nome'] ?? '';
        $receita = $razaoReceita && $ultimo && !self::nomesParecidos($razaoReceita, $ultimo) ? $razaoReceita : null;
        return count($grupos) > 1 || $receita ? ['diario' => count($grupos) > 1 ? $grupos : [], 'receita' => $receita] : null;
    }

    /**
     * Possível sucessão: CNPJ novo, mesmos donos ou mesmo endereço, aparecendo quando o antigo deixa de aparecer.
     * $x e $y: nome, primeira e ultima (publicações no acervo), abertura, situacao, data_situacao, cnae. Indício, não prova:
     * reorganização societária legítima produz o mesmo desenho.
     */
    public static function sucessao(array $x, array $y, array $tipos): ?array
    {
        if (!array_intersect($tipos, ['socio', 'sociedade', 'endereco'])) { return null; }
        $inicio = static fn(array $e): string => (string)($e['abertura'] ?: $e['primeira']);
        [$velha, $nova] = $inicio($x) <= $inicio($y) ? [$x, $y] : [$y, $x];
        // A nova tem de começar a aparecer perto ou depois do fim da antiga, e continuar depois dela.
        $limite = date('Y-m-d', strtotime($velha['ultima'] . ' -365 days'));
        if ($nova['primeira'] < $limite || $nova['ultima'] <= $velha['ultima']) { return null; }
        $motivos = ['a nova aparece no Diário a partir de ' . self::dataBr($nova['primeira']) . '; a antiga, até ' . self::dataBr($velha['ultima'])];
        if ($nova['abertura'] && $nova['abertura'] > $velha['ultima']) {
            $motivos[] = 'a nova foi aberta em ' . self::dataBr($nova['abertura']) . ', depois da última publicação da antiga';
        }
        if (!empty($velha['sancoes'])) {
            // O desenho clássico da fraude: a antiga é punida e os mesmos donos voltam com outro CNPJ.
            array_unshift($motivos, 'a antiga foi sancionada no Estado: ' . implode('; ', array_slice($velha['sancoes'], 0, 3)));
        }
        if ($velha['situacao'] && $velha['situacao'] !== 'Ativa') {
            $motivos[] = 'a antiga está ' . mb_strtolower($velha['situacao']) . ($velha['data_situacao'] ? ' desde ' . self::dataBr($velha['data_situacao']) : '');
        }
        if ($velha['cnae'] && $velha['cnae'] === $nova['cnae']) { $motivos[] = 'mesmo ramo de atividade (CNAE ' . $velha['cnae'] . ')'; }
        $motivos[] = 'ligadas por ' . implode(', ', array_map(static fn($t) => self::VINCULOS[$t] ?? $t, array_intersect($tipos, ['socio', 'sociedade', 'endereco'])));
        return ['antecessora' => $velha['nome'], 'sucessora' => $nova['nome'], 'motivos' => $motivos];
    }

    public const RELATORIO_MAX = 60;

    /**
     * ÁREA RESTRITA. Relatório consolidado para a corregedoria. Modos:
     *   grupo  CNPJ de partida; entra o grupo inteiro ligado por qualquer vínculo (busca em largura)
     *   lista  CNPJs colados à mão (14 ou 8 dígitos, com ou sem pontuação)
     *   orgao  contratadas de um órgão (chave da SECTI ou pasta:slug) com vínculo entre si ou alerta na Receita
     * Devolve null sem pedido; com pedido, as fichas (até RELATORIO_MAX), os vínculos internos com detalhe e o resumo.
     */
    public static function relatorio(array $entrada, DateTimeImmutable $hoje): ?array
    {
        $texto = static fn(string $k): string => isset($entrada[$k]) && is_scalar($entrada[$k]) ? trim((string)$entrada[$k]) : '';
        $modo = in_array($texto('modo'), ['grupo', 'lista', 'orgao', 'nome'], true) ? $texto('modo') : '';
        $raizes = [];
        $descricao = '';
        $partida = [];
        if ($modo === 'nome') {
            // Denúncia costuma trazer um nome, às vezes o antigo: procura em todas as grafias do Diário e na razão social de hoje.
            $termo = trim(preg_replace('/[^a-z0-9& ]+/', ' ', self::semAcento($texto('nome'))));
            if (mb_strlen($termo) < 4) { return null; }
            $partida = array_map('strval', array_column(Banco::todos('SELECT DISTINCT LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz FROM contratacao_empresa e'
                . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
                . ' WHERE COALESCE(e.cnpj, r.cnpj) IS NOT NULL AND e.nome_normalizado LIKE :t1'
                . ' UNION SELECT raiz FROM empresa_receita WHERE razao_social LIKE :t2 LIMIT 30', ['t1' => '%' . $termo . '%', 't2' => '%' . $termo . '%']), 'raiz'));
            $descricao = 'Empresas cujo nome no Diário ou razão social contém "' . $texto('nome') . '" e as contratadas ligadas a elas';
        } elseif ($modo === 'grupo' && preg_match('/^\d{8}/', $r0 = preg_replace('/\D/', '', $texto('cnpj')))) {
            $partida = [substr($r0, 0, 8)];
            $descricao = 'Grupo de contratadas ligadas por vínculo, a partir do CNPJ ' . self::cnpjFormatado(str_pad($r0, 14, '0'));
        }
        if ($partida) {
            $fila = $partida;
            $raizes = array_fill_keys($partida, true);
            while ($fila && count($raizes) <= 200) {
                $r = array_shift($fila);
                foreach (Banco::todos('SELECT IF(raiz_a = :r1, raiz_b, raiz_a) AS o FROM empresa_vinculo WHERE raiz_a = :r2 OR raiz_b = :r3',
                    ['r1' => $r, 'r2' => $r, 'r3' => $r]) as $v) {
                    if (!isset($raizes[$v['o']])) { $raizes[$v['o']] = true; $fila[] = $v['o']; }
                }
            }
            $raizes = array_map('strval', array_keys($raizes));
        } elseif ($modo === 'nome') {
            $raizes = [];
        } elseif ($modo === 'lista') {
            preg_match_all('/\d{2}\.?\d{3}\.?\d{3}(?:\s*\/?\s*\d{4}\s*-?\s*\d{2})?/', $texto('cnpjs'), $m);
            $raizes = array_values(array_unique(array_map(static fn($c) => substr(preg_replace('/\D/', '', $c), 0, 8), $m[0])));
            $descricao = 'Lista de ' . count($raizes) . ' CNPJs informada na área interna';
        } elseif ($modo === 'orgao' && ($org = $texto('orgao')) !== '') {
            $chave = str_starts_with($org, 'pasta:') ? substr($org, 6) : $org;
            if (!preg_match('/^[a-z0-9-]{2,120}$/D', $chave)) { return null; }
            $doOrgao = array_column(Banco::todos('SELECT DISTINCT LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
                . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
                . ' WHERE COALESCE(e.cnpj, r.cnpj) IS NOT NULL AND ' . (isset(Acervo::ENTIDADES[$chave]) ? 'a.entidade_sistema = :o0'
                    : 'a.entidade_sistema IS NULL AND a.orgao_slug IN (' . implode(',', array_map(static fn($i) => ':o' . $i, array_keys(self::slugsDaPasta($chave)))) . ')'),
                isset(Acervo::ENTIDADES[$chave]) ? ['o0' => $chave] : array_combine(array_map(static fn($i) => 'o' . $i, array_keys(self::slugsDaPasta($chave))), self::slugsDaPasta($chave))), 'raiz');
            $set = array_fill_keys(array_map('strval', $doOrgao), true);
            $com = [];
            foreach (Banco::todos('SELECT raiz_a, raiz_b FROM empresa_vinculo') as $v) {
                if (isset($set[$v['raiz_a']], $set[$v['raiz_b']])) { $com[$v['raiz_a']] = $com[$v['raiz_b']] = true; }
            }
            foreach (Banco::todos("SELECT raiz FROM empresa_receita WHERE situacao <> 'Ativa'") as $v) {
                if (isset($set[$v['raiz']])) { $com[$v['raiz']] = true; }
            }
            $raizes = array_map('strval', array_keys($com));
            $descricao = 'Contratadas de ' . self::rotuloOrgao($chave) . ' com vínculo entre si ou situação irregular na Receita';
        } else {
            return null;
        }
        $total = count($raizes);
        $fichas = [];
        $porRaiz = self::empresasPorRaiz(array_slice($raizes, 0, self::RELATORIO_MAX));
        foreach (array_slice($raizes, 0, self::RELATORIO_MAX) as $raiz) {
            $cnpj = $porRaiz[$raiz]['cnpj'] ?? null;
            if ($cnpj && ($ficha = self::ficha((string)$cnpj, $hoje))) { $fichas[] = $ficha; }
        }
        $no = array_fill_keys(array_map(static fn($f) => substr($f['cnpj'], 0, 8), $fichas), true);
        $vinculos = $fichas ? array_values(array_filter(self::vinculosInterno(['recorte' => 'governo'])['todos'],
            static fn($v) => isset($no[$v['a']['raiz']], $no[$v['b']['raiz']]))) : [];
        $orgaos = [];
        foreach ($fichas as $f) {
            foreach ($f['entidades'] as $o => $n) {
                $orgaos[$o]['contratos'] = ($orgaos[$o]['contratos'] ?? 0) + ($n['contratos'] ?? 0);
                $orgaos[$o]['licitacoes'] = ($orgaos[$o]['licitacoes'] ?? 0) + ($n['licitacoes'] ?? 0);
                $orgaos[$o]['empresas'] = ($orgaos[$o]['empresas'] ?? 0) + 1;
            }
        }
        uasort($orgaos, static fn($x, $y) => $y['contratos'] <=> $x['contratos']);
        return ['modo' => $modo, 'descricao' => $descricao, 'total' => $total, 'fichas' => $fichas, 'vinculos' => array_values($vinculos),
            'orgaos' => $orgaos, 'edicao' => Banco::valor('SELECT MAX(edicao) FROM empresa_vinculo'),
            'resumo' => ['contratos' => array_sum(array_map(static fn($f) => count($f['contratos']), $fichas)),
                'licitacoes' => array_sum(array_map(static fn($f) => count($f['licitacoes']), $fichas)),
                'alertas' => array_sum(array_map(static fn($f) => count($f['alertas']), $fichas)),
                'sucessoes' => count(array_filter($vinculos, static fn($v) => $v['sucessao'])),
                'trocas' => count(array_filter($fichas, static fn($f) => $f['troca_nome']))]];
    }

    /** Minúsculas sem acento. Sem iconv: o TRANSLIT do PHP no Windows devolve "sa'ude" para "saúde". */
    public static function semAcento(string $s): string
    {
        return strtr(mb_strtolower($s), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
            'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n', 'ý' => 'y', 'º' => 'o', 'ª' => 'a']);
    }

    /** Nome de pessoa comparável: a mesma regra de tools/doerj_socios.py (normalizar_nome). */
    public static function nomePessoa(string $nome): string
    {
        $s = self::semAcento($nome);
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', $s)));
    }

    private static function slug(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '-', self::semAcento($s)), '-');
    }

    /** O órgão do cargo (texto do Diário) é um dos órgãos com que a empresa contrata (chaves da SECTI ou pastas)? */
    public static function mesmoOrgao(?string $orgaoCargo, array $orgaosEmpresa): bool
    {
        $c = self::slug((string)$orgaoCargo);
        if ($c === '') { return false; }
        // Pessoal escreve o órgão por extenso; a SECTI e as vinculadas estão pela sigla.
        $extenso = ['secti' => ['ciencia-tecnologia-e-inovacao', 'ciencia-e-tecnologia', 'secti'], 'uerj' => ['universidade-do-estado-do-rio-de-janeiro', 'uerj'],
            'uenf' => ['norte-fluminense', 'uenf'], 'faperj' => ['carlos-chagas', 'amparo-a-pesquisa', 'faperj'],
            'cecierj' => ['educacao-superior-a-distancia', 'cecierj'], 'faetec' => ['apoio-a-escola-tecnica', 'faetec'],
            'fatec' => ['fatec'], 'funcierj' => ['funcierj']];
        foreach ($orgaosEmpresa as $o) {
            foreach ($extenso[$o] ?? [] as $trecho) {
                if (str_contains('-' . $c . '-', '-' . $trecho . '-') || str_contains($c, $trecho . '-') || str_ends_with($c, $trecho)) { return true; }
            }
            foreach (array_filter([(string)$o, isset(Acervo::ENTIDADES[$o]) ? self::slug(Acervo::ENTIDADES[$o]) : '']) as $cand) {
                if ($cand === $c || (strlen($cand) >= 12 && (str_contains($c, $cand) || str_contains($cand, $c)))) { return true; }
            }
        }
        return false;
    }

    /**
     * ÁREA RESTRITA (/interno/?p=servidores). Pessoas nomeadas ou exoneradas no Diário (acervo de pessoal) cujo nome
     * completo é igual ao de um sócio pessoa física de uma contratada (empresa_socio). Situação pela última decisão
     * lida: nomeação = servidor; exoneração = ex-servidor. Nome igual é indício (homônimos existem): o painel diz quantos
     * CPFs mascarados diferentes os sócios com esse nome têm. Nunca chamar de rota pública.
     */
    public static function servidoresEmpresas(): array
    {
        $pessoas = [];
        foreach (Banco::todos("SELECT pessoa, tipo, data_pub, cargo, orgao_cargo, id_ioerj FROM pessoal_decisao"
            . " WHERE pessoa IS NOT NULL AND estado <> 'rejeitado' AND tipo IN ('nomeacao', 'exoneracao') ORDER BY data_pub, id") as $d) {
            $k = self::nomePessoa($d['pessoa']);
            if (count(explode(' ', $k)) < 2) { continue; }
            $p = $pessoas[$k] ?? ['nome' => $d['pessoa'], 'nomeacoes' => 0, 'exoneracoes' => 0, 'cargo' => null, 'orgao' => null];
            $p[$d['tipo'] === 'nomeacao' ? 'nomeacoes' : 'exoneracoes']++;
            $p['situacao'] = $d['tipo'] === 'nomeacao' ? 'servidor' : 'ex-servidor';
            $p['data'] = $d['data_pub'];
            $p['id_ioerj'] = $d['id_ioerj'];
            $p['cargo'] = $d['cargo'] ?: $p['cargo'];
            $p['orgao'] = $d['orgao_cargo'] ?: $p['orgao'];
            $pessoas[$k] = $p;
        }
        $socios = [];
        $cpfs = [];
        foreach (Banco::todos('SELECT raiz, nome_normalizado, qualificacao, entrada, cpf_mascarado FROM empresa_socio') as $s) {
            $cpfs[$s['nome_normalizado']][(string)$s['cpf_mascarado']] = true;
            if (isset($pessoas[$s['nome_normalizado']])) { $socios[$s['nome_normalizado']][] = $s; }
        }
        $raizes = array_values(array_unique(array_merge([], ...array_map(static fn($l) => array_column($l, 'raiz'), array_values($socios)))));
        $empresas = [];
        foreach (array_chunk($raizes, 500) as $lote) {
            $marcas = implode(',', array_map(static fn($i) => ':r' . $i, array_keys($lote)));
            $par = [];
            foreach ($lote as $i => $r) { $par['r' . $i] = (string)$r; }
            foreach (Banco::todos('SELECT LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz, MIN(COALESCE(e.cnpj, r.cnpj)) AS cnpj, MIN(e.nome) AS nome,'
                . ' GROUP_CONCAT(DISTINCT COALESCE(a.entidade_sistema, a.orgao_slug)) AS orgaos, COUNT(DISTINCT e.ato_id) AS publicacoes'
                . ' FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
                . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
                . ' WHERE LEFT(COALESCE(e.cnpj, r.cnpj), 8) IN (' . $marcas . ') GROUP BY LEFT(COALESCE(e.cnpj, r.cnpj), 8)', $par) as $x) {
                $empresas[$x['raiz']] = $x;
            }
        }
        $itens = [];
        $resumo = ['servidor' => ['total' => 0, 'com' => 0, 'mesmo' => 0], 'ex-servidor' => ['total' => 0, 'com' => 0, 'mesmo' => 0]];
        $porOrgao = [];
        foreach ($pessoas as $k => $p) {
            $sit = $p['situacao'];
            $resumo[$sit]['total']++;
            $o = $p['orgao'] ?: 'órgão não lido';
            $porOrgao[$o][$sit]['total'] = ($porOrgao[$o][$sit]['total'] ?? 0) + 1;
            $lig = [];
            foreach ($socios[$k] ?? [] as $s) {
                $emp = $empresas[$s['raiz']] ?? null;
                if (!$emp) { continue; }
                $orgs = self::orgaosCanonicos($emp['orgaos']);
                $lig[] = $s + ['empresa' => $emp['nome'], 'cnpj' => $emp['cnpj'], 'orgaos' => $orgs, 'publicacoes' => (int)$emp['publicacoes'],
                    'mesmo_orgao' => self::mesmoOrgao($p['orgao'], $orgs)];
            }
            if (!$lig) { continue; }
            $mesmo = (bool)array_filter($lig, static fn($l) => $l['mesmo_orgao']);
            $resumo[$sit]['com']++;
            $resumo[$sit]['mesmo'] += (int)$mesmo;
            $porOrgao[$o][$sit]['com'] = ($porOrgao[$o][$sit]['com'] ?? 0) + 1;
            $itens[] = $p + ['empresas' => $lig, 'mesmo_orgao' => $mesmo, 'cpfs_com_esse_nome' => count($cpfs[$k] ?? [])];
        }
        usort($itens, static fn($x, $y) => [$y['mesmo_orgao'], $x['situacao'] === 'servidor', $x['nome']] <=> [$x['mesmo_orgao'], $y['situacao'] === 'servidor', $y['nome']]);
        $orgaos = [];
        foreach ($porOrgao as $o => $v) {
            $t = ($v['servidor']['total'] ?? 0) + ($v['ex-servidor']['total'] ?? 0);
            if ($t >= 20) {
                $orgaos[] = ['orgao' => $o, 'servidores' => $v['servidor']['total'] ?? 0, 'servidores_com' => $v['servidor']['com'] ?? 0,
                    'ex' => $v['ex-servidor']['total'] ?? 0, 'ex_com' => $v['ex-servidor']['com'] ?? 0, 'total' => $t];
            }
        }
        usort($orgaos, static fn($x, $y) => ($y['servidores_com'] + $y['ex_com']) / $y['total'] <=> ($x['servidores_com'] + $x['ex_com']) / $x['total']);
        $periodo = Banco::um("SELECT MIN(data_pub) AS de, MAX(data_pub) AS ate FROM pessoal_decisao WHERE pessoa IS NOT NULL");
        return ['resumo' => $resumo, 'orgaos' => array_slice($orgaos, 0, 20), 'itens' => $itens, 'periodo' => $periodo,
            'edicao' => Banco::valor('SELECT MAX(edicao) FROM empresa_socio')];
    }

    /**
     * ÁREA RESTRITA. Busca pelo nome do sócio (pedido do usuário em 25/11/2026): as contratadas de que ele é sócio e se
     * o mesmo nome aparece nomeado ou exonerado no Diário (vínculo com o Estado). Agrupa por nome + CPF mascarado, porque
     * dois sócios com o mesmo nome e máscaras diferentes são pessoas diferentes. Nome de pessoa: só /interno.
     */
    public static function buscarSocio(string $termo): array
    {
        $nn = self::nomePessoa($termo);
        if (mb_strlen($nn) < 6 || count(explode(' ', $nn)) < 2) { return ['termo' => $nn, 'pessoas' => [], 'curto' => true]; }
        $socios = Banco::todos('SELECT raiz, nome, nome_normalizado, cpf_mascarado, qualificacao, entrada FROM empresa_socio'
            . ' WHERE nome_normalizado LIKE :q ORDER BY nome LIMIT 300', ['q' => '%' . $nn . '%']);
        $empresas = self::empresasPorRaiz(array_column($socios, 'raiz'));
        $nomes = array_flip(array_column($socios, 'nome_normalizado'));
        $decisoes = [];
        foreach (Banco::todos("SELECT pessoa, tipo, data_pub, cargo, orgao_cargo, id_ioerj FROM pessoal_decisao"
            . " WHERE pessoa IS NOT NULL AND estado <> 'rejeitado' AND tipo IN ('nomeacao', 'exoneracao') ORDER BY data_pub") as $d) {
            $k = self::nomePessoa($d['pessoa']);
            if (isset($nomes[$k])) { $decisoes[$k][] = $d; }
        }
        $pessoas = [];
        foreach ($socios as $s) {
            $chave = $s['nome_normalizado'] . '|' . $s['cpf_mascarado'];
            $pessoas[$chave] ??= ['nome' => $s['nome'], 'cpf_mascarado' => $s['cpf_mascarado'], 'empresas' => [],
                'estado' => $decisoes[$s['nome_normalizado']] ?? [],
                'sancoes' => array_map([self::class, 'sancaoFederal'], Banco::todos("SELECT * FROM sancao_federal WHERE tipo_pessoa = 'F'"
                    . ' AND nome_normalizado = :n AND cpf_mascarado = :c', ['n' => $s['nome_normalizado'], 'c' => (string)$s['cpf_mascarado']]))];
            $emp = $empresas[$s['raiz']] ?? null;
            $pessoas[$chave]['empresas'][] = $s + ['empresa' => $emp['nome'] ?? null, 'cnpj' => $emp['cnpj'] ?? null,
                'orgaos' => $emp ? self::orgaosCanonicos($emp['orgaos']) : [], 'publicacoes' => (int)($emp['publicacoes'] ?? 0)];
        }
        $homonimos = array_count_values(array_map(static fn($p) => self::nomePessoa($p['nome']), $pessoas));
        foreach ($pessoas as &$p) { $p['homonimos'] = $homonimos[self::nomePessoa($p['nome'])] ?? 1; }
        unset($p);
        return ['termo' => $nn, 'pessoas' => array_values($pessoas), 'curto' => false];
    }

    /**
     * Pesos do score de risco (pedido do usuário em 25/11/2026). Escolhas deste portal, não norma: cada fator é um
     * indício para priorizar a verificação, e a página mostra a tabela. Ajustar aqui muda o score de todas as empresas.
     */
    public const PESOS = [
        'sancao_vigente'   => [30, 'Sanção vigente (Estado ou federal)', 'Portal de Compras (SIGA) e CGU (CEIS e CNEP)'],
        'condenada_lei_12846' => [25, 'Condenada por ato lesivo à administração pública (Lei 12.846, PAR)', 'CGU (CNEP)'],
        'sancao_outro_ente' => [15, 'Sanção vigente de outro ente (município, outro estado ou União) que, em regra, não alcança o Estado', 'CGU (CEIS e CNEP)'],
        'sancao_anterior'  => [10, 'Sanção anterior (Estado ou federal)', 'Portal de Compras (SIGA) e CGU (CEIS e CNEP)'],
        'socio_sancionado' => [20, 'Sócio pessoa física sancionado no CEIS ou CNEP', 'Receita (sócios) e CGU (CEIS e CNEP)'],
        'sucede_sancionada' => [30, 'Possível sucessora de empresa sancionada (CNPJ novo, mesmos donos ou endereço)', 'Receita (sócios, endereço) e SIGA (sanções)'],
        'sucessao'         => [15, 'Possível sucessão de outra contratada (CNPJ novo, mesmos donos ou endereço)', 'Receita (sócios, endereço, abertura) e Diário'],
        'servidor_mesmo'   => [25, 'Sócio com nome igual ao de servidor do mesmo órgão que contrata a empresa', 'Receita (sócios) e Diário (nomeações)'],
        'servidor'         => [12, 'Sócio com nome igual ao de servidor do Estado', 'Receita (sócios) e Diário (nomeações)'],
        'ex_servidor'      => [6,  'Sócio com nome igual ao de ex-servidor do Estado', 'Receita (sócios) e Diário (exonerações)'],
        'socio_mesmo_orgao' => [15, 'Dono em comum (sócio nas duas) com outra contratada do mesmo órgão', 'Receita (sócios)'],
        'contato_mesmo_orgao' => [8, 'Mesmo endereço, telefone ou e-mail, ou mesmo grupo societário, de outra contratada do mesmo órgão', 'Receita (estabelecimentos e sócios)'],
        'recem_aberta'     => [12, 'CNPJ aberto menos de 12 meses antes da primeira publicação no Diário', 'Receita (abertura) e Diário'],
        'situacao'         => [15, 'Situação irregular na Receita (baixada, inapta, suspensa ou nula)', 'Receita (situação cadastral)'],
        'cnpj_divergente'  => [5,  'O Diário publicou CNPJ desta empresa com nome de outra (erro de publicação ou troca de nome)', 'Diário e Receita'],
        'valor_alto'       => [10, 'Valor contratado no Estado de R$ 10 milhões ou mais', 'Portal de Compras (SIGA), contratos'],
        'valor_medio'      => [5,  'Valor contratado no Estado de R$ 1 milhão ou mais', 'Portal de Compras (SIGA), contratos'],
        // Os três abaixo vêm do guia "Red Flags in Public Procurement" (Open Contracting, 2024): R011/R049/R055 (fracionamento),
        // R040/R050 (concentração) e R052 (compra pequena seguida de outras muito maiores). Independentes de todos os grupos.
        'fracionamento'    => [20, 'Várias dispensas por valor na mesma unidade, no mesmo ano, que somadas passam do limite legal', 'Portal de Compras (SIGA), contratos'],
        'concentracao'     => [10, 'Fica com mais da metade do valor contratado por uma unidade num ano', 'Portal de Compras (SIGA), contratos'],
        'escalada'         => [10, 'Primeira contratação pequena e, em até 24 meses, uma muito maior na mesma unidade', 'Portal de Compras (SIGA), contratos'],
        // R048 "Heterogeneous supplier" (mesmo guia): fornecedor de objetos muito diferentes entre si. Fora de grupos.
        'heterogeneo'      => [8, 'Contratos de objetos muito diferentes entre si (fornecedor heterogêneo)', 'Diário e Portal de Compras (SIGA)'],
    ];

    /**
     * Categoria do objeto => radicais (texto sem acento e minúsculo). Vale a PRIMEIRA categoria, na ordem daqui, com algum radical no texto.
     * ponytail: busca por trecho, sem fronteira de palavra (o que dá "luva" em "luvas" dá "show" em "showroom"); ajustar o radical se um caso mostrar choque.
     */
    public const CATEGORIAS_OBJETO = [
        'saude' => ['medicament', 'hospitalar', 'medico', 'cirurg', 'cateter', 'laborator', 'odontolog', 'gasoterap', 'contraste', 'luva', 'seringa', 'farmac', 'exame', 'clinica', 'radiodiag', 'ortese', 'protese'],
        'alimentacao' => ['alimenta', 'generos aliment', 'refeic', 'merenda', 'lanche', 'cafe ', 'quentinha', 'nutric'],
        'limpeza' => ['limpeza', 'conservacao', 'higien', 'dedetiz', 'saneant', 'lavanderia'],
        'obras' => ['obra', 'reforma', 'engenharia', 'constru', 'pavimenta', 'drenagem', 'edificac'],
        'informatica' => ['informatica', 'software', 'sistema de', 'computador', 'notebook', 'nobreak', 'certificado digital', 'impressora', 'licenca de uso', 'rede de dados', 'servidor de', 'datacenter'],
        'veiculos' => ['veicul', 'combustiv', 'pneu', 'frete', 'transporte', 'viatura', 'oficina mecanica'],
        'seguranca' => ['vigilancia', 'seguranca patrimonial', 'monitoramento eletronico', 'armament', 'colete'],
        'eventos' => ['evento', 'feira', 'show', 'apresentacao artistica', 'festival', 'palco', 'sonorizacao'],
        'capacitacao' => ['curso', 'capacitacao', 'treinamento', 'consultoria', 'pesquisa', 'assessoria'],
        'escritorio' => ['escritorio', 'papel a4', 'caneta', 'grafic', 'impressos', 'confeccao de', 'expediente'],
        'predial' => ['manutencao predial', 'ar condicionado', 'climatiz', 'elevador', 'eletric', 'hidraul', 'carpete'],
        'comunicacao' => ['publicidade', 'jornal', 'telefon', 'telecomunic', 'internet', 'link de dados'],
        'mobiliario' => ['mobiliario', 'moveis', 'cadeira', 'armario'],
        'vestuario' => ['uniforme', 'vestuario', 'fardamento', 'calcado', 'enxoval'],
    ];

    private const ROTULOS_OBJETO = ['saude' => 'saúde', 'alimentacao' => 'alimentação', 'limpeza' => 'limpeza', 'obras' => 'obras',
        'informatica' => 'informática', 'veiculos' => 'veículos', 'seguranca' => 'segurança', 'eventos' => 'eventos', 'capacitacao' => 'capacitação',
        'escritorio' => 'escritório', 'predial' => 'manutenção predial', 'comunicacao' => 'comunicação', 'mobiliario' => 'mobiliário', 'vestuario' => 'vestuário'];

    /** Categoria do objeto de um contrato (a primeira de CATEGORIAS_OBJETO com radical no texto) ou null (genérico, vazio). Pura. */
    public static function categoriaObjeto(?string $objeto): ?string
    {
        // Radical só no início de palavra ("curso" não casa com "recurso") e sem "mão de obra" (terceirização não é obra). Revisão de 25/11/2026.
        $t = str_replace(' mao de obra ', ' ', ' ' . trim((string)preg_replace('/[^a-z0-9]+/', ' ', strtolower(self::semAcento((string)$objeto)))) . ' ');
        foreach (self::CATEGORIAS_OBJETO as $cat => $radicais) {
            foreach ($radicais as $r) {
                if (str_contains($t, ' ' . $r)) { return $cat; }
            }
        }
        return null;
    }

    /**
     * Detalhe do fator se a contagem (categoria => contratos) marca: 20 ou mais objetos (o Cardinal R048 só calcula a partir de 20
     * processos; era 8 até 26/11/2026), 5 ou mais categorias, nenhuma com 70% ou mais. Pura.
     */
    public static function detalheHeterogeneo(array $contagem): ?string
    {
        $n = array_sum($contagem);
        if ($n < 20 || count($contagem) < 5 || max($contagem) * 10 >= 7 * $n) { return null; }
        arsort($contagem);
        $top = [];
        foreach (array_slice($contagem, 0, 5, true) as $c => $q) { $top[] = self::ROTULOS_OBJETO[$c] . ' ' . $q; }
        return $n . ' contratos em ' . count($contagem) . ' áreas: ' . implode(', ', $top) . (count($contagem) > 5 ? ', ...' : '');
    }

    /**
     * Calibragem 1 (26/11/2026; regra da Rosie/Serenata de Amor, MIT): a situação irregular só conta se começou enquanto a empresa
     * ainda estava ativa com o Estado, isto é, até a data de referência. Sem data da situação, conta (não há como provar o contrário).
     * Sem referência, conta. Datas Y-m-d. Pura.
     */
    public static function situacaoConta(?string $dataSituacao, ?string $referencia): bool
    {
        return $dataSituacao === null || $dataSituacao === '' || $referencia === null || $referencia === '' || $dataSituacao <= $referencia;
    }

    /**
     * Data de referência da calibragem 1: a mais recente entre a última publicação da empresa no Diário, a última data_contratacao no SIGA
     * e o menor entre hoje e o maior fim no SIGA (contrato ainda vigente com a empresa irregular conta). Null se não há nenhuma. Pura.
     */
    public static function referenciaSituacao(?string $ultimaPublicacao, ?string $ultimaContratacao, ?string $maiorFim, string $hoje): ?string
    {
        $c = array_filter([$ultimaPublicacao ?: null, $ultimaContratacao ?: null, $maiorFim ? min($maiorFim, $hoje) : null]);
        return $c ? max($c) : null;
    }

    /**
     * Calibragem 5: o sócio tem poder de administração (Lei 14.133, art. 160: administradores e sócios com poderes de administração)?
     * Pela qualificação da Receita: administrador (inclui Sócio-Administrador), diretor, presidente, titular, empresário e gerente
     * (inclui Sócio-Gerente). Procurador, conselheiro, sócio sem outra qualificação e nulo ficam fora (sem prova de administração). Pura.
     */
    public static function qualificacaoAdministra(?string $qualificacao): bool
    {
        return $qualificacao !== null && preg_match('/administrador|diretor|presidente|titular|empresari|gerente/', self::semAcento(mb_strtolower($qualificacao))) === 1;
    }

    /**
     * Calibragem 2: regime do contrato. $regimeSiga é o texto do SIGA (Lei 8.666/1993, 14.133/2021 ou 13.303/2016); sem ele, pela data da
     * primeira publicação (a 8.666 deixou de valer para contratações novas em 30/12/2023): antes de 2024-01-01, 8.666; depois, 14.133.
     * Devolve [chave '8666'|'14133'|'13303', origem 'SIGA'|'presumido']. Pura.
     */
    public static function regimeContrato(?string $regimeSiga, string $dataPrimeiraPublicacao): array
    {
        foreach (['14.133' => '14133', '13.303' => '13303', '8.666' => '8666'] as $t => $chave) {
            if ($regimeSiga !== null && str_contains($regimeSiga, (string)$t)) { return [$chave, 'SIGA']; }
        }
        return [$dataPrimeiraPublicacao < '2024-01-01' ? '8666' : '14133', 'presumido'];
    }

    /**
     * Calibragem 2: vigência máxima (meses somados os aditivos) por regime. Lei 8.666, art. 57, II: 60; Lei 14.133, arts. 106 e 107: 120
     * (decenal); Lei 13.303 (estatais), art. 71: 60 (conferido de memória, não no texto da lei). Pura.
     */
    public static function limiteVigenciaMeses(string $regime): int
    {
        return $regime === '14133' ? 120 : 60;
    }

    /**
     * Calibragem 3b: vigência de contratação emergencial acima do prazo legal, com 30 dias de tolerância: Lei 14.133, art. 75, VIII (até
     * 1 ano); Lei 8.666, art. 24, IV (180 dias; a 13.303, art. 29, XV, também). Sem início ou sem fim, não marca. Pura.
     */
    public static function emergencialPrazoExcedido(?string $inicio, ?string $fim, string $regime): bool
    {
        if (!$inicio || !$fim) { return false; }
        $limite = (new DateTimeImmutable($inicio))->modify($regime === '14133' ? '+12 months +30 days' : '+210 days');
        return new DateTimeImmutable($fim) > $limite;
    }

    /**
     * Intervalo mínimo entre dois elos do encadeamento de emergenciais (emergencialRecontratado): compras paralelas, com dias de diferença
     * (NOVA LINEA, FSERJ, 18 e 19/09/2024), não são recontratação. ponytail: 90 dias é o corte escolhido na conferência do topo da fila; ajustar se a amostra pedir.
     */
    public const EMERGENCIAL_INTERVALO_MINIMO_DIAS = 90;

    /** Palavras de compra que não distinguem um objeto de outro (mesmoObjeto). Acrescentar o que a conferência em produção pedir. */
    public const PALAVRAS_GENERICAS_OBJETO = ['aquisicao', 'contratacao', 'emergencial', 'emergencia', 'insumos', 'vitais', 'grade', 'geral', 'grande',
        'medicamento', 'medicamentos', 'industrializado', 'industrializados', 'material', 'materiais', 'item', 'itens', 'servico', 'servicos',
        'fornecimento', 'prestacao', 'empresa', 'especializada', 'atender', 'demanda', 'unidade', 'fundacao', 'saude', 'estado', 'para', 'pelo',
        'pela', 'conforme', 'termo', 'referencia', 'processo', 'objeto', 'presente', 'apostilamento', 'contrato', 'lote'];

    /**
     * Calibragem 3 (corrigida em 26/11/2026, ADI 6890): dois objetos são o MESMO se a similaridade de Jaccard entre as palavras distintivas
     * (sem acento, minúsculas, 4 letras ou mais, fora de PALAVRAS_GENERICAS_OBJETO) é 0,5 ou mais. Objeto vazio ou sem palavra distintiva: false
     * (não acusa). Pura.
     */
    public static function mesmoObjeto(?string $a, ?string $b): bool
    {
        $palavras = static function (?string $t): array {
            $p = preg_split('/[^a-z0-9]+/', strtolower(self::semAcento((string)$t)), -1, PREG_SPLIT_NO_EMPTY);
            return array_values(array_unique(array_filter($p, static fn($w) => strlen($w) >= 4 && !in_array($w, self::PALAVRAS_GENERICAS_OBJETO, true))));
        };
        [$x, $y] = [$palavras($a), $palavras($b)];
        if (!$x || !$y) { return false; }
        return count(array_intersect($x, $y)) / count(array_unique(array_merge($x, $y))) >= 0.5;
    }

    /**
     * Calibragem 3a (corrigida em 26/11/2026): emergencial recontratado pela MESMA situação emergencial com prazo total acima do legal. STF, ADI 6890
     * (plenário virtual, 06/09/2024, rel. Zanin): a vedação de recontratar a mesma empresa só incide quando é pela mesma situação emergencial e o
     * prazo total passa de 1 ano; a empresa pode ser contratada em outra emergência. $e e cada item de $outras (as emergenciais da mesma raiz):
     * codigo, p (processo, só dígitos), processo, unidade, d (data_contratacao), fim, objeto. Encadeia para trás: de $e busca a emergencial anterior
     * (de 90 dias a 36 meses antes) de mesma unidade, processo diferente e mesmo objeto, e dela a anterior, e assim por diante. Marca se
     * do início do encadeamento (data_contratacao da primeira) até o fim do último (fim; sem fim, a data da contratação) passa do prazo do regime
     * (emergencialPrazoExcedido). Devolve ['anterior' => a imediatamente anterior, 'primeira' => a primeira do encadeamento, 'n' => tamanho], ou null. Pura.
     */
    public static function emergencialRecontratado(array $e, array $outras, string $regime): ?array
    {
        $cadeia = [$e];
        for ($cur = $e; ;) {
            $achou = null;
            foreach ($outras as $o) {
                if ($o['codigo'] === $cur['codigo'] || $o['unidade'] !== $cur['unidade'] || $o['p'] === '' || $cur['p'] === '' || $o['p'] === $cur['p']
                    || $o['d'] >= $cur['d'] || (new DateTimeImmutable($o['d']))->modify('+36 months') < new DateTimeImmutable($cur['d'])
                    || (new DateTimeImmutable($o['d']))->modify('+' . self::EMERGENCIAL_INTERVALO_MINIMO_DIAS . ' days') > new DateTimeImmutable($cur['d'])
                    || !self::mesmoObjeto($o['objeto'] ?? null, $cur['objeto'] ?? null)) { continue; }
                if ($achou === null || $o['d'] > $achou['d']) { $achou = $o; }
            }
            if ($achou === null) { break; }
            $cadeia[] = $cur = $achou;
        }
        if (count($cadeia) < 2) { return null; }
        $primeira = $cadeia[count($cadeia) - 1];
        if (!self::emergencialPrazoExcedido($primeira['d'], ($e['fim'] ?: $e['d']), $regime)) { return null; }
        return ['anterior' => $cadeia[1], 'primeira' => $primeira, 'n' => count($cadeia)];
    }

    /**
     * Calibragem 3: contratações emergenciais do SIGA (válidas) por código, com o que a marca: ['recontratado' => detalhe|null,
     * 'prazo' => detalhe|null, 'sem_datas' => true se o SIGA não tem início e fim (aí vale a vigência do Diário, em quem chama), 'regime']. Só entram
     * as que marcam ou que não têm datas. Lê sem buffer só as emergenciais (HostGator: 512 MB).
     */
    private static function emergenciaisSiga(): array
    {
        $porRaiz = [];
        $pdo = Banco::pdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        try {
            $q = $pdo->query('SELECT codigo, LEFT(cnpj, 8) AS raiz, unidade, processo, processo_digitos AS p, data_contratacao AS d, inicio, fim, regime, LEFT(objeto, 300) AS objeto'
                . " FROM siga_contrato WHERE emergencial = 'S' AND " . self::sigaValido());
            foreach ($q as $r) {
                $r['p'] = (string)$r['p'];
                $porRaiz[$r['raiz']][] = $r;
            }
            $q->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        $saida = [];
        foreach ($porRaiz as $lista) {
            foreach ($lista as $e) {
                [$regime] = self::regimeContrato($e['regime'], $e['d']);
                $a = self::emergencialRecontratado($e, $lista, $regime);
                $prazo = self::emergencialPrazoExcedido($e['inicio'], $e['fim'], $regime);
                if (!$a && !$prazo && ($e['inicio'] && $e['fim'])) { continue; }
                $saida[(int)$e['codigo']] = [
                    'recontratado' => $a ? 'recontratado pela mesma situação emergencial: processo ' . ($e['processo'] ?: $e['p']) . ' em ' . self::dataBr($e['d']) . ' (SIGA ' . $e['codigo']
                        . '), mesma empresa, unidade (' . $e['unidade'] . ') e objeto, depois do processo ' . ($a['anterior']['processo'] ?: $a['anterior']['p']) . ' em '
                        . self::dataBr($a['anterior']['d']) . ' (SIGA ' . $a['anterior']['codigo'] . ')' . ($a['n'] > 2 ? ', encadeamento de ' . $a['n'] . ' emergenciais desde ' . self::dataBr($a['primeira']['d']) : '')
                        . '; prazo total acima de ' . ($regime === '14133' ? '1 ano e 30 dias de tolerância (Lei 14.133, art. 75, VIII' : '180 dias e 30 dias de tolerância (Lei 8.666, art. 24, IV')
                        . '; STF, ADI 6890: a vedação vale para a mesma emergência com prazo total acima do legal)' : null,
                    'prazo' => $prazo ? 'acima do prazo legal: vigência de ' . self::dataBr($e['inicio']) . ' a ' . self::dataBr($e['fim']) . ' (SIGA ' . $e['codigo'] . '), mais que '
                        . ($regime === '14133' ? '1 ano (Lei 14.133, art. 75, VIII)' : '180 dias (Lei 8.666, art. 24, IV)') . ' e 30 dias de tolerância' : null,
                    'sem_datas' => !($e['inicio'] && $e['fim'])];
            }
        }
        return $saida;
    }

    /**
     * Por raiz, quantos contratos há em cada categoria de objeto (SIGA válido, um por codigo, e instrumentos do Diário, um por contrato).
     * Duas leituras sem buffer, só raiz e objeto, guardando só os contadores (HostGator: 512 MB).
     */
    private static function contagemObjetos(): array
    {
        $contagem = [];
        $pdo = Banco::pdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        try {
            $q = $pdo->query('SELECT LEFT(cnpj, 8) AS raiz, objeto FROM siga_contrato WHERE ' . self::sigaValido() . ' AND objeto IS NOT NULL');
            foreach ($q as $r) {
                if ($c = self::categoriaObjeto($r['objeto'])) { $contagem[$r['raiz']][$c] = ($contagem[$r['raiz']][$c] ?? 0) + 1; }
            }
            $q->closeCursor();
            $q = $pdo->query('SELECT LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz, i.ato_id, i.ordem, LEFT(i.objeto, 300) AS objeto'
                . ' FROM contratacao_empresa e JOIN contratacao_instrumento i ON i.ato_id = e.ato_id AND i.ordem = e.ordem'
                . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
                . " WHERE e.fonte = 'instrumento' AND i.tipo IS NOT NULL AND i.objeto IS NOT NULL AND COALESCE(e.cnpj, r.cnpj) IS NOT NULL"
                . " AND (e.cnpj IS NOT NULL OR r.origem <> 'aproximada')");
            $vistos = [];   // a mesma contratação com duas linhas da mesma raiz conta uma vez
            foreach ($q as $r) {
                $k = $r['raiz'] . '|' . $r['ato_id'] . '|' . $r['ordem'];
                if (isset($vistos[$k])) { continue; }
                $vistos[$k] = true;
                if ($c = self::categoriaObjeto($r['objeto'])) { $contagem[$r['raiz']][$c] = ($contagem[$r['raiz']][$c] ?? 0) + 1; }
            }
            $q->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        return $contagem;
    }

    /** Linhas do SIGA que contam em fracionamento, concentração e escalada: com data e unidade, sem contratação cancelada ou rejeitada. */
    private static function sigaValido(string $a = ''): string
    {
        return "({$a}data_contratacao IS NOT NULL AND {$a}unidade IS NOT NULL AND ({$a}status IS NULL OR {$a}status NOT IN ('Cancelado', 'Rejeitado')))";
    }

    /** Maior limite de dispensa por valor (obras, 14.133 desde 2026): pré-filtro do SQL do fracionamento. */
    private const LIMITE_OBRA_MAX = 130984.20;

    /**
     * Limite de dispensa por valor de uma contratação. Compras e serviços: art. 75, II da Lei 14.133 (R$ 50.000,00; decretos 11.317/2022, 11.871/2023,
     * 12.343/2024 e 12.807/2025) e art. 24, II da 8.666 (R$ 8.000,00; R$ 17.600,00 desde 19/07/2018, Decreto 9.412). Obras e serviços de engenharia:
     * art. 75, I da 14.133 (R$ 100.000,00 até 2022; depois 114.416,65, 119.812,02, 125.451,15 e 130.984,20 pelos mesmos decretos) e art. 24, I da 8.666
     * (10% do convite de obras: R$ 15.000,00; R$ 33.000,00 desde 19/07/2018). Conferido nos decretos em 25/11/2026. Sem regime, vale a 8.666;
     * a 13.303 (estatais) fica de fora na consulta. Pura.
     */
    public static function limiteDispensa(bool $nova, string $data, bool $obra): float
    {
        if ($nova) {
            $anos = $obra ? [2023 => 114416.65, 2024 => 119812.02, 2025 => 125451.15, 2026 => 130984.20] : [2023 => 57208.33, 2024 => 59906.02, 2025 => 62725.59, 2026 => 65492.11];
            return $data < '2023-01-01' ? ($obra ? 100000.00 : 50000.00) : $anos[min(2026, (int)substr($data, 0, 4))];
        }
        return $data < '2018-07-19' ? ($obra ? 15000.00 : 8000.00) : ($obra ? 33000.00 : 17600.00);
    }

    /**
     * Fatores calculados sobre o SIGA inteiro (127 mil linhas), agregados no SQL: [[raiz, fator, detalhe], ...]. Marcar só o que já está
     * no score fica com quem chama. A escalada lê as linhas em ordem, sem buffer, guardando só a primeira de cada raiz e unidade (HostGator: 512 MB).
     */
    public static function fatoresSiga(): array
    {
        $brl = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
        $saida = [];
        // Fracionamento: 3 ou mais dispensas por valor, cada uma até o limite, que somadas passam dele. Mesma unidade, ano civil, regime, limite e
        // tipo (obra ou compra: limites diferentes, não se somam). O SIGA não separa obra de compra: a categoria vem do objeto (categoriaObjeto).
        // ponytail: as linhas candidatas (até o limite de obras, milhares) vêm sem buffer e o grupo é montado aqui; objeto genérico vale como compra
        // (limite menor: pode acusar a mais). Se virar centenas de milhares de linhas, pré-filtrar no SQL por palavra-chave do objeto.
        $acum = [];
        $pdo = Banco::pdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        try {
            $q = $pdo->query('SELECT LEFT(cnpj, 8) AS raiz, unidade, data_contratacao AS d, valor_total AS v, (regime = \'Lei 14.133/2021\') AS nova, LEFT(objeto, 300) AS objeto'
                . ' FROM siga_contrato WHERE ' . self::sigaValido() . ' AND (regime IS NULL OR regime <> \'Lei 13.303/2016\')'
                . ' AND (emergencial IS NULL OR emergencial <> \'S\') AND tipo_aquisicao IN (\'Pequenas Compras\', \'Dispensa de Licitação\','
                . ' \'Processo Eletrônico de Dispensa - Lei 14.133/21\') AND valor_total <= ' . self::LIMITE_OBRA_MAX);
            foreach ($q as $r) {
                $obra = self::categoriaObjeto($r['objeto']) === 'obras';
                $limite = self::limiteDispensa((bool)$r['nova'], $r['d'], $obra);
                if ((float)$r['v'] > $limite) { continue; }
                $k = implode('|', [$r['raiz'], $r['unidade'], substr($r['d'], 0, 4), (int)$r['nova'], (int)$obra, $limite]);
                $a = &$acum[$k];
                $a ??= ['raiz' => $r['raiz'], 'unidade' => $r['unidade'], 'ano' => substr($r['d'], 0, 4), 'nova' => (bool)$r['nova'], 'obra' => $obra, 'limite' => $limite, 'n' => 0, 'soma' => 0.0];
                $a['n']++; $a['soma'] += (float)$r['v'];
                unset($a);
            }
            $q->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        $grupos = [];
        foreach ($acum as $g) {
            if ($g['n'] >= 3 && $g['soma'] > $g['limite']) { $grupos[$g['raiz']][] = $g; }
        }
        unset($acum);
        foreach ($grupos as $raiz => $lista) {
            usort($lista, static fn($x, $y) => $y['soma'] <=> $x['soma']);
            $g = $lista[0];
            $saida[] = [(string)$raiz, 'fracionamento', $g['n'] . ' dispensas na ' . $g['unidade'] . ' em ' . $g['ano'] . ', somando ' . $brl($g['soma'])
                . ' (limite de ' . ($g['obra'] ? 'obras' : 'compras e serviços') . ' de ' . $brl($g['limite']) . ' por contratação, Lei ' . ($g['nova'] ? '14.133/2021' : '8.666/1993') . ')'
                . (count($lista) > 1 ? ' e mais ' . (count($lista) - 1) : '')];
        }
        // Concentração: por unidade e ano, sem inexigibilidade (concessionárias de luz e água seriam sempre as maiores).
        $f = static fn(string $a): string => self::sigaValido($a) . " AND ({$a}tipo_aquisicao IS NULL OR {$a}tipo_aquisicao NOT LIKE '%inexigibilidade%')";
        foreach (Banco::todos('SELECT g.unidade, g.ano, g.total, LEFT(c.cnpj, 8) AS raiz, SUM(c.valor_total) AS v FROM siga_contrato c JOIN ('
            . ' SELECT unidade, YEAR(data_contratacao) AS ano, SUM(valor_total) AS total FROM siga_contrato WHERE ' . $f('') . ' GROUP BY unidade, YEAR(data_contratacao)'
            . ' HAVING SUM(valor_total) >= 5000000 AND COUNT(*) >= 10 AND COUNT(DISTINCT LEFT(cnpj, 8)) >= 3) g'
            . ' ON c.unidade = g.unidade AND YEAR(c.data_contratacao) = g.ano WHERE ' . $f('c.')
            . ' GROUP BY g.unidade, g.ano, g.total, LEFT(c.cnpj, 8) HAVING SUM(c.valor_total) * 2 >= g.total ORDER BY v DESC') as $c) {
            $saida[] = [(string)$c['raiz'], 'concentracao', number_format(100 * (float)$c['v'] / (float)$c['total'], 0) . '% de ' . $brl((float)$c['total']) . ' na ' . $c['unidade'] . ' em ' . $c['ano']];
        }
        // Escalada: a primeira contratação da raiz na unidade tem de ser de R$ 1 a R$ 100 mil; depois (em outro dia: no mesmo dia são itens do
        // mesmo processo, conferência de 25/11/2026), em até 24 meses, uma de 20 vezes ou mais e de R$ 1 milhão ou mais.
        $pdo = Banco::pdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $achadas = [];
        try {
            $q = $pdo->query('SELECT LEFT(cnpj, 8) AS raiz, unidade, data_contratacao AS d, valor_total AS v FROM siga_contrato WHERE ' . self::sigaValido()
                . ' ORDER BY LEFT(cnpj, 8), unidade, data_contratacao, codigo');
            $chave = null; $a = null; $ate = null;
            foreach ($q as $r) {
                if ($chave !== $r['raiz'] . '|' . $r['unidade']) {
                    $chave = $r['raiz'] . '|' . $r['unidade'];
                    $a = ($r['v'] !== null && (float)$r['v'] >= 1 && (float)$r['v'] <= 100000) ? $r : null;
                    $ate = $a ? (new DateTimeImmutable($a['d']))->modify('+24 months')->format('Y-m-d') : null;
                    continue;
                }
                if ($a && $r['d'] > $a['d'] && $r['d'] <= $ate && $r['v'] !== null && (float)$r['v'] >= 1e6 && (float)$r['v'] >= 20 * (float)$a['v'] && !isset($achadas[$r['raiz']])) {
                    $achadas[$r['raiz']] = $brl((float)$a['v']) . ' em ' . self::dataBr($a['d']) . ', depois ' . $brl((float)$r['v']) . ' em ' . self::dataBr($r['d']) . ', na ' . $r['unidade'];
                }
            }
            $q->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        foreach ($achadas as $raiz => $detalhe) { $saida[] = [(string)$raiz, 'escalada', $detalhe]; }
        foreach (self::contagemObjetos() as $raiz => $contagem) {
            if ($d = self::detalheHeterogeneo($contagem)) { $saida[] = [(string)$raiz, 'heterogeneo', $d]; }
        }
        return $saida;
    }

    /** O score do cache da área interna; refeito quando muda a edição da Receita, a extração do SIGA ou o Diário. */
    public static function riscosEmCache(bool $forcar = false): array
    {
        return Interno::emCache('riscos-' . substr(sha1(self::versaoRiscos()), 0, 12), static fn () => self::riscos(), $forcar, 'riscos');
    }

    /** O que, se mudar, invalida o score por empresa (e o por contrato, que parte dele). */
    public static function versaoRiscos(): string
    {
        // 'em_duvida-1': o formato do item mudou com a migração 045; sem isto, o cache antigo (sem a chave) seria servido depois da publicação.
        // 'regras-fp-2': fracionamento de obras, aditivo sem número e casamento do prazo curto (A2, A3, A6) mudam o resultado sem mudar os dados.
        // 'regras-fp-8' (26/11/2026): fator condenada_lei_12846 (CNEP, Lei 12.846) no grupo das sanções.
        // 'regras-fp-7' (26/11/2026): recem_aberta exige abertura antes do primeiro ato (abertura depois não conta).
        // 'regras-fp-6' (26/11/2026): a fila inclui as contratadas do SIGA sem contrato lido no Diário (origem 'siga').
        // 'regras-fp-5' (26/11/2026): elos do encadeamento a 90 dias ou mais um do outro e ente público fora do emergencial_irregular.
        // 'regras-fp-4' (26/11/2026): emergencial recontratado só pelo mesmo objeto e com prazo total acima do legal (ADI 6890).
        // 'regras-fp-3' (26/11/2026): calibragens 1 a 5 (situação com data de referência, vigência por regime, emergencial irregular, heterogêneo com
        // mínimo de 20, sócio sancionado só administrador) mudam o resultado sem mudar os dados. O score por contrato usa esta mesma versão.
        return implode('|', ['em_duvida-1', 'natureza-1', 'regras-fp-8', 'orgaos-2',Banco::valor('SELECT MAX(edicao) FROM empresa_receita'), Banco::valor('SELECT MAX(data_extracao) FROM siga_extracao'),
            Banco::valor('SELECT COUNT(*) FROM empresa_vinculo'), Banco::valor('SELECT COUNT(*) FROM empresa_socio'), sha1(json_encode(self::PESOS)),
            // Marcar ou desfazer um falso positivo vale na hora, sem esperar o cron.
            Banco::valor("SELECT CONCAT(COUNT(*), '-', COALESCE(MAX(id), 0), '-', COALESCE(MAX(revogado), '')) FROM risco_revisao")]);
    }

    /** Fatores revisáveis por alvo: o fator tem de existir nos pesos do alvo. */
    public const REVISAO_FATORES = ['empresa' => self::PESOS, 'contrato' => self::PESOS_CONTRATO];

    /** Texto de 15 a 1000 caracteres, aparado; senão, erro legível (a tela mostra a mensagem). */
    private static function motivoValido(string $motivo): string
    {
        $motivo = trim($motivo);
        $n = mb_strlen($motivo);
        if ($n < 15 || $n > 1000) { throw new InvalidArgumentException('O motivo precisa ter de 15 a 1000 caracteres.'); }
        return $motivo;
    }

    private static function autorValido(string $autor): string
    {
        $autor = mb_substr(trim($autor), 0, 100);
        if ($autor === '') { throw new InvalidArgumentException('Autor ausente.'); }
        return $autor;
    }

    /** Valida alvo, chave, fator, motivo e autor; devolve [chave, motivo, autor] aparados. */
    private static function revisaoValida(string $alvo, string $chave, string $fator, string $motivo, string $autor): array
    {
        if (!isset(self::REVISAO_FATORES[$alvo])) { throw new InvalidArgumentException('Alvo inválido.'); }
        $chave = trim($chave);
        if ($alvo === 'empresa' ? !preg_match('/^\d{8}$/', $chave) : ($chave === '' || mb_strlen($chave) > 191)) { throw new InvalidArgumentException('Chave inválida.'); }
        if (!isset(self::REVISAO_FATORES[$alvo][$fator])) { throw new InvalidArgumentException('Fator inexistente.'); }
        return [$chave, self::motivoValido($motivo), self::autorValido($autor)];
    }

    /** A marcação ativa (falso positivo ou dúvida) do alvo e fator, ou null. */
    private static function revisaoAtiva(string $alvo, string $chave, string $fator): ?array
    {
        return Banco::um("SELECT * FROM risco_revisao WHERE alvo = ? AND chave = ? AND fator = ? AND revogado IS NULL ORDER BY decisao = 'falso_positivo' DESC, id DESC", [$alvo, $chave, $fator]);
    }

    /**
     * Serializa as gravações de revisão de um alvo e fator (relatório de auditoria de 07/12/2026: conferir e inserir eram dois
     * passos, e dois pedidos simultâneos gravavam uma dúvida e um falso positivo ativos ao mesmo tempo). GET_LOCK do MySQL vale
     * para a conexão, por isso cobre também a transação aninhada de guardarParecer; a trava já tomada nesta chamada não se pede de novo.
     */
    /** Segundos de espera pela trava de revisão (as provas baixam para não esperar). */
    public static int $esperaTrava = 10;

    private static function comTrava(string $alvo, string $chave, string $fator, callable $f): mixed
    {
        static $tomadas = [];
        $nome = 'risco_revisao:' . sha1($alvo . '|' . $chave . '|' . $fator);
        if (isset($tomadas[$nome])) { return $f(); }
        $q = Banco::pdo()->prepare('SELECT GET_LOCK(?, ?)');
        $q->execute([$nome, self::$esperaTrava]);
        if ((int)$q->fetchColumn() !== 1) { throw new InvalidArgumentException('Outra revisão deste fator está sendo gravada agora. Tente de novo.'); }
        $tomadas[$nome] = true;
        try { return $f(); } finally {
            unset($tomadas[$nome]);
            Banco::pdo()->prepare('SELECT RELEASE_LOCK(?)')->execute([$nome]);
        }
    }

    /** Roda $f numa transação; se o chamador já abriu uma (as provas abrem), só roda. */
    private static function emTransacao(callable $f): void
    {
        $pdo = Banco::pdo();
        if ($pdo->inTransaction()) { $f(); return; }
        $pdo->beginTransaction();
        try { $f(); $pdo->commit(); } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    }

    /**
     * Marca um fator de uma empresa (chave: raiz do CNPJ) ou de um contrato (chave: Contratacoes::agruparContratos) como
     * falso positivo. Ele deixa de contar no score desse alvo e fica visível, riscado, com o motivo (migração 044).
     * Fator em dúvida não se marca direto: a dúvida se decide (decidirDuvida), para o parecer da IA ir junto.
     * @throws InvalidArgumentException dado inválido ou fator já marcado; nada é gravado
     */
    public static function marcarFalsoPositivo(string $alvo, string $chave, string $fator, string $motivo, string $autor): void
    {
        [$chave, $motivo, $autor] = self::revisaoValida($alvo, $chave, $fator, $motivo, $autor);
        self::comTrava($alvo, $chave, $fator, static function () use ($alvo, $chave, $fator, $motivo, $autor): void {
            if ($a = self::revisaoAtiva($alvo, $chave, $fator)) {
                throw new InvalidArgumentException($a['decisao'] === 'duvida' ? 'Este fator está em dúvida: decida a dúvida em vez de marcar direto.' : 'Este fator já está marcado como falso positivo.');
            }
            Banco::pdo()->prepare('INSERT INTO risco_revisao (alvo, chave, fator, motivo, autor, criado) VALUES (?, ?, ?, ?, ?, NOW())')
                ->execute([$alvo, $chave, $fator, $motivo, $autor]);
        });
    }

    /**
     * Marca um fator como EM DÚVIDA (migração 045): fica registrado para decidir depois, e o fator CONTINUA contando no score
     * (dúvida não absolve). Mesmas validações de marcarFalsoPositivo; não duplica dúvida nem abre dúvida sobre falso positivo ativo.
     * @return int o id da dúvida
     */
    public static function marcarDuvida(string $alvo, string $chave, string $fator, string $motivo, string $autor): int
    {
        [$chave, $motivo, $autor] = self::revisaoValida($alvo, $chave, $fator, $motivo, $autor);
        return self::comTrava($alvo, $chave, $fator, static function () use ($alvo, $chave, $fator, $motivo, $autor): int {
            if ($a = self::revisaoAtiva($alvo, $chave, $fator)) {
                throw new InvalidArgumentException($a['decisao'] === 'duvida' ? 'Este fator já está em dúvida.' : 'Este fator já está marcado como falso positivo.');
            }
            Banco::pdo()->prepare("INSERT INTO risco_revisao (alvo, chave, fator, decisao, motivo, autor, criado) VALUES (?, ?, ?, 'duvida', ?, ?, NOW())")
                ->execute([$alvo, $chave, $fator, $motivo, $autor]);
            return (int)Banco::pdo()->lastInsertId();
        });
    }

    /**
     * Decide uma dúvida ativa: 'falso_positivo' (cria a marcação de falso positivo com o mesmo motivo e leva o parecer da IA junto)
     * ou 'manter' (o fator segue valendo; só encerra a dúvida). A dúvida é revogada, nunca apagada. Em transação.
     * @throws InvalidArgumentException decisão ou motivo inválido, ou dúvida inexistente ou já decidida
     */
    public static function decidirDuvida(int $id, string $decisao, string $motivo, string $autor): void
    {
        if (!in_array($decisao, ['falso_positivo', 'manter'], true)) { throw new InvalidArgumentException('Decisão inválida.'); }
        $motivo = self::motivoValido($motivo);
        $autor = self::autorValido($autor);
        $alvo = Banco::um('SELECT alvo, chave, fator FROM risco_revisao WHERE id = ?', [$id]);
        if (!$alvo) { throw new InvalidArgumentException('Dúvida inexistente ou já decidida.'); }
        self::comTrava($alvo['alvo'], $alvo['chave'], $alvo['fator'], static fn () => self::emTransacao(static function () use ($id, $decisao, $motivo, $autor): void {
            $d = Banco::um("SELECT * FROM risco_revisao WHERE id = ? AND decisao = 'duvida' AND revogado IS NULL", [$id]);
            if (!$d) { throw new InvalidArgumentException('Dúvida inexistente ou já decidida.'); }
            $q = Banco::pdo()->prepare("UPDATE risco_revisao SET revogado = NOW(), revogado_por = ?, motivo_revogacao = ? WHERE id = ? AND decisao = 'duvida' AND revogado IS NULL");
            $q->execute([$autor, $motivo, $id]);
            if ($q->rowCount() !== 1) { throw new InvalidArgumentException('Dúvida inexistente ou já decidida.'); }
            if ($decisao === 'falso_positivo') {
                Banco::pdo()->prepare('INSERT INTO risco_revisao (alvo, chave, fator, motivo, autor, criado, parecer_ia, parecer_ferramenta, parecer_em, parecer_por) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)')
                    ->execute([$d['alvo'], $d['chave'], $d['fator'], $motivo, $autor, $d['parecer_ia'], $d['parecer_ferramenta'], $d['parecer_em'], $d['parecer_por']]);
            }
        }));
    }

    /**
     * Guarda o parecer que o analista colou de uma ferramenta de IA na dúvida ativa do alvo e fator; sem dúvida ativa, abre uma
     * com o $motivo. O parecer ajuda, não decide: só é exibido (escapado). Guardar de novo substitui o anterior.
     * @throws InvalidArgumentException ferramenta, parecer ou motivo inválido; falso positivo ativo no mesmo fator
     */
    public static function guardarParecer(string $alvo, string $chave, string $fator, string $ferramenta, string $parecer, string $autor, string $motivo = ''): void
    {
        $ferramenta = trim($ferramenta);
        if ($ferramenta === '' || mb_strlen($ferramenta) > 100) { throw new InvalidArgumentException('Informe a ferramenta de IA (até 100 caracteres).'); }
        $parecer = trim($parecer);
        if ($parecer === '' || mb_strlen($parecer) > 20000) { throw new InvalidArgumentException('O parecer precisa ter de 1 a 20.000 caracteres.'); }
        $autor = self::autorValido($autor);
        self::comTrava($alvo, trim($chave), $fator, static fn () => self::emTransacao(static function () use ($alvo, $chave, $fator, $ferramenta, $parecer, $autor, $motivo): void {
            $d = self::revisaoAtiva($alvo, trim($chave), $fator);
            $id = $d && $d['decisao'] === 'duvida' ? (int)$d['id'] : self::marcarDuvida($alvo, $chave, $fator, $motivo, $autor);
            Banco::pdo()->prepare('UPDATE risco_revisao SET parecer_ia = ?, parecer_ferramenta = ?, parecer_em = NOW(), parecer_por = ? WHERE id = ?')
                ->execute([$parecer, $ferramenta, $autor, $id]);
        }));
    }

    /** Desfaz um falso positivo ativo. A linha nunca é apagada: só ganha data, autor e motivo da revogação. A dúvida se encerra em decidirDuvida. */
    public static function revogarFalsoPositivo(int $id, string $motivo, string $autor): void
    {
        $motivo = self::motivoValido($motivo);
        $autor = self::autorValido($autor);
        $q = Banco::pdo()->prepare("UPDATE risco_revisao SET revogado = NOW(), revogado_por = ?, motivo_revogacao = ? WHERE id = ? AND decisao = 'falso_positivo' AND revogado IS NULL");
        $q->execute([$autor, $motivo, $id]);
        if ($q->rowCount() !== 1) { throw new InvalidArgumentException('Marcação inexistente ou já desfeita.'); }
    }

    /** As marcações ativas (falso positivo ou dúvida; no máximo uma por alvo e fator): [alvo][chave][fator] => linha. */
    public static function revisoesAtivas(): array
    {
        $r = [];
        return self::ativaPorFator(Banco::todos('SELECT * FROM risco_revisao WHERE revogado IS NULL ORDER BY id'));
    }

    /**
     * Uma linha ativa por alvo, chave e fator. Se houver duas (gravação simultânea antes da trava de 07/12/2026), o falso positivo
     * prevalece sobre a dúvida, e entre iguais vale a mais recente: o fator descartado não volta ao score por uma dúvida posterior. Pura.
     * @param list<array<string,mixed>> $linhas ativas, em ordem de id
     */
    public static function ativaPorFator(array $linhas): array
    {
        $r = [];
        foreach ($linhas as $l) {
            $atual = $r[$l['alvo']][$l['chave']][$l['fator']] ?? null;
            if ($atual !== null && $atual['decisao'] === 'falso_positivo' && $l['decisao'] === 'duvida') { continue; }
            $r[$l['alvo']][$l['chave']][$l['fator']] = $l;
        }
        return $r;
    }

    /**
     * Separa as marcações ativas. Falso positivo: o fator sai de $fatores (por referência) e vai para o primeiro retorno, com o detalhe
     * original, motivo, autor, criado e id. Dúvida: o fator FICA em $fatores (dúvida não absolve) e vai para o segundo retorno.
     * @return array{0: array, 1: array} [descartados, em_duvida]
     */
    private static function descartar(array &$fatores, array $marcas): array
    {
        $fora = [];
        $duvida = [];
        foreach ($marcas as $fator => $m) {
            if (!isset($fatores[$fator])) { continue; }
            $dados = ['detalhe' => $fatores[$fator], 'motivo' => $m['motivo'], 'autor' => $m['autor'], 'criado' => $m['criado'], 'id' => (int)$m['id']];
            if ($m['decisao'] === 'duvida') { $duvida[$fator] = $dados; continue; }
            $fora[$fator] = $dados;
            unset($fatores[$fator]);
        }
        return [$fora, $duvida];
    }

    /** O contrato da chave estável, em texto (entidade|processo|tipo|número, ou entidade|ato:ID:ORDEM). */
    private static function rotuloContrato(string $chave): string
    {
        $p = explode('|', $chave);
        if (count($p) === 4) { return ucfirst($p[2]) . ' ' . $p[3] . ' · ' . self::rotuloOrgao($p[0]) . ' · processo ' . $p[1]; }
        return 'Instrumento ' . ($p[1] ?? $chave) . ' · ' . self::rotuloOrgao($p[0]);
    }

    /**
     * Página de falsos positivos: todas as marcações (ativas e revogadas), mais recentes primeiro, e o resumo por fator.
     * $filtros: 'fator' (chave de um dos pesos), 'situacao' ('ativa' ou 'revogada') e 'decisao' ('falso_positivo' ou 'duvida';
     * a fila de dúvidas é decisao=duvida e situacao=ativa). Fator com 3 ou mais falsos positivos ativos é sinal de regra a revisar
     * (dúvida não conta). O resumo não depende dos filtros.
     */
    public static function falsosPositivos(array $filtros = []): array
    {
        $fator = (string)($filtros['fator'] ?? '');
        $situacao = in_array($filtros['situacao'] ?? '', ['ativa', 'revogada'], true) ? (string)$filtros['situacao'] : '';
        $decisao = in_array($filtros['decisao'] ?? '', ['falso_positivo', 'duvida'], true) ? (string)$filtros['decisao'] : '';
        $todas = Banco::todos('SELECT * FROM risco_revisao ORDER BY id DESC');
        $rotulo = static fn(string $alvo, string $f): string => self::REVISAO_FATORES[$alvo][$f][1] ?? $f;
        $resumo = [];
        $duvidas = 0;
        foreach ($todas as $l) {
            $duvidas += $l['revogado'] === null && $l['decisao'] === 'duvida';
            if ($l['revogado'] === null && $l['decisao'] === 'falso_positivo') {
                $k = $l['alvo'] . ':' . $l['fator'];
                $resumo[$k] ??= ['alvo' => $l['alvo'], 'fator' => $l['fator'], 'rotulo' => $rotulo($l['alvo'], $l['fator']), 'ativos' => 0, 'destaque' => false];
                $resumo[$k]['destaque'] = ++$resumo[$k]['ativos'] >= 3;
            }
        }
        usort($resumo, static fn($a, $b) => [$b['ativos'], $a['rotulo']] <=> [$a['ativos'], $b['rotulo']]);
        $itens = array_values(array_filter($todas, static fn($l) => ($fator === '' || $l['fator'] === $fator) && ($decisao === '' || $l['decisao'] === $decisao)
            && ($situacao === '' || ($situacao === 'ativa') === ($l['revogado'] === null))));
        $raizes = array_column(array_filter($itens, static fn($l) => $l['alvo'] === 'empresa'), 'chave');
        $empresas = self::empresasPorRaiz($raizes);
        foreach ($raizes as $raiz) {   // a razão social da Receita, quando há, vale mais que o nome escrito no Diário
            if ($rs = Banco::valor('SELECT MIN(razao_social) FROM empresa_receita WHERE raiz = ?', [$raiz])) { $empresas[$raiz]['nome'] = $rs; }
        }
        foreach ($itens as &$l) {
            $l['rotulo_fator'] = $rotulo($l['alvo'], $l['fator']);
            $l['ativa'] = $l['revogado'] === null;
            $l['tem_parecer'] = $l['parecer_ia'] !== null;
            if ($l['alvo'] === 'empresa') {
                $l['empresa'] = $empresas[$l['chave']] ?? ['nome' => '', 'cnpj' => null];
                $l['rotulo_alvo'] = $l['empresa']['nome'] ?: 'Raiz ' . $l['chave'];
            } else {
                $l['rotulo_alvo'] = self::rotuloContrato($l['chave']);
            }
        }
        unset($l);
        return ['itens' => $itens, 'total' => count($todas), 'resumo' => $resumo, 'duvidas_abertas' => $duvidas,
            'filtros' => ['fator' => $fator, 'situacao' => $situacao, 'decisao' => $decisao]];
    }

    /** CSV da página de falsos positivos (área interna), com as linhas já filtradas: decisão e se há parecer da IA (o texto do parecer não sai). Sem CPF nem pessoa física. */
    public static function falsosPositivosCsv(array $itens): string
    {
        $h = fopen('php://temp', 'w+');
        fwrite($h, "\u{FEFF}");
        fputcsv($h, ['Data', 'Alvo', 'Empresa ou contrato', 'Chave', 'Fator', 'Decisão', 'Motivo', 'Autor', 'Situação', 'Desfeito ou decidido em', 'Desfeito ou decidido por', 'Motivo de desfazer ou decidir', 'Parecer da IA'], ';', '"', '');
        $seguro = static fn(?string $t): string => $t !== null && preg_match('/^[=+\-@	
]/', $t) ? "'" . $t : (string)$t;   // texto livre não vira fórmula na planilha
        foreach ($itens as $l) {
            $duvida = $l['decisao'] === 'duvida';
            fputcsv($h, [$l['criado'], $l['alvo'], $seguro($l['rotulo_alvo']), $seguro($l['chave']), $l['rotulo_fator'], $duvida ? 'em dúvida' : 'falso positivo', $seguro($l['motivo']), $l['autor'],
                $l['ativa'] ? 'ativa' : ($duvida ? 'decidida' : 'desfeita'), $l['revogado'], $l['revogado_por'], $seguro($l['motivo_revogacao']), $l['tem_parecer'] ? 'sim' : 'não'], ';', '"', '');
        }
        rewind($h);
        return (string)stream_get_contents($h);
    }

    public const PERGUNTA_IA = 'Este fator se sustenta para este caso, ou é falso positivo? Explique com base só nos dados abaixo e diga o que o analista deveria conferir nos autos. Você ajuda; a decisão é do analista.';

    /** Erros que o portal já cometeu (docs/falsos-positivos.md); vão em todo pacote para a IA não repeti-los. */
    public const CAUTELAS_IA = [
        'Nome igual não é a mesma pessoa: homônimos existem.',
        'O Diário publica com atraso e às vezes com o CNPJ errado.',
        'Sanção de outro ente (município, outro estado ou União) em regra não alcança o Estado do RJ (Lei 14.133, art. 156, §§ 4º e 5º).',
        'Contrato prorrogado paga acima do valor original; só sem aditivo publicado isso é indício.',
        'Contratações no mesmo dia podem ser itens do mesmo processo, e não fracionamento.',
        'Vínculo entre empresas é indício, não prova.',
    ];

    /** "Pessoa A", "Pessoa B"... (depois de Z, "Pessoa 27", ...). */
    private static function pseudonimo(int $i): string
    {
        return 'Pessoa ' . ($i < 26 ? chr(65 + $i) : (string)($i + 1));
    }

    /** O texto em minúsculas e sem acento, um caractere para cada caractere do original (os índices coincidem). */
    private static function dobrar(string $s): string
    {
        $o = '';
        foreach (mb_str_split($s) as $c) { $m = self::semAcento($c); $o .= mb_strlen($m) === 1 ? $m : $c; }
        return $o;
    }

    /** Nome normalizado (sem caixa, acento nem pontuação) => nome real, só nomes de 2 palavras ou mais, os mais longos primeiro. */
    private static function mapaNomes(array $nomes): array
    {
        $mapa = [];
        foreach ($nomes as $n) {
            $k = self::nomePessoa((string)$n);
            if (substr_count($k, ' ') >= 1 && !isset($mapa[$k])) { $mapa[$k] = trim((string)$n); }
        }
        uksort($mapa, static fn($a, $b) => strlen($b) <=> strlen($a));
        return $mapa;
    }

    /**
     * Troca cada nome do $mapa por "Pessoa X" e apaga CPF. $feitos (por referência): nome normalizado => [pseudônimo, nome real];
     * a mesma pessoa leva o mesmo pseudônimo em todas as chamadas que compartilham $feitos. Os pseudônimos saem na ordem em que
     * o nome aparece.
     */
    private static function trocarNomes(string $texto, array $mapa, array &$feitos): string
    {
        $orig = mb_str_split($texto);
        $dobrado = self::dobrar($texto);
        $achados = [];   // [início, fim, nome normalizado]
        foreach ($mapa as $k => $real) {
            $er = '/(?<![a-z0-9])' . implode('[^a-z0-9]{1,4}', array_map(static fn($t) => preg_quote($t, '/'), explode(' ', (string)$k))) . '(?![a-z0-9])/u';
            if (!preg_match_all($er, $dobrado, $m, PREG_OFFSET_CAPTURE)) { continue; }
            foreach ($m[0] as [$trecho, $deslocamento]) {
                $ini = mb_strlen(substr($dobrado, 0, $deslocamento));
                $fim = $ini + mb_strlen($trecho);
                foreach ($achados as [$a, $b]) { if ($ini < $b && $fim > $a) { continue 2; } }   // um nome mais longo já cobriu este trecho
                $achados[] = [$ini, $fim, (string)$k];
            }
        }
        usort($achados, static fn($x, $y) => $x[0] <=> $y[0]);
        foreach ($achados as [, , $k]) { $feitos[$k] ??= [self::pseudonimo(count($feitos)), $mapa[$k]]; }
        foreach (array_reverse($achados) as [$ini, $fim, $k]) { array_splice($orig, $ini, $fim - $ini, [$feitos[$k][0]]); }
        // CPF: mascarado como a Receita publica (***123456**) ou com 11 dígitos, com ou sem pontuação ou espaços. CNPJ (14 dígitos) fica.
        return preg_replace(['/\*{2,3}[.\-]?\d{3}[.\-]?\d{3}[.\-]?\*{2,3}/u', '/(?<!\d)\d{3}[. ]?\d{3}[. ]?\d{3}[- ]?\d{2}(?!\d)/'], '[CPF omitido]', implode('', $orig));
    }

    /**
     * Tira de um texto os nomes de pessoas ($nomes, com qualquer caixa e acento) e todo CPF. Cada pessoa distinta vira "Pessoa A",
     * "Pessoa B"... de forma consistente. Puro. Só casa o nome COMPLETO (2 palavras ou mais): nome abreviado ou parcial escapa.
     * @return array{0: string, 1: array<string,string>} [texto sem pessoas, legenda pseudônimo => nome real]
     */
    public static function pseudonimizar(string $texto, array $nomes): array
    {
        $feitos = [];
        $texto = self::trocarNomes($texto, self::mapaNomes($nomes), $feitos);
        return [$texto, array_column($feitos, 1, 0)];
    }

    /** Nomes de pessoas que podem aparecer no pacote: sócios das raízes (e das ligadas por vínculo) e os nomes dos detalhes de vínculo. */
    private static function nomesDePessoas(string $raiz): array
    {
        $raizes = [$raiz];
        foreach (Banco::todos('SELECT raiz_a, raiz_b FROM empresa_vinculo WHERE raiz_a = ? OR raiz_b = ?', [$raiz, $raiz]) as $v) { array_push($raizes, $v['raiz_a'], $v['raiz_b']); }
        $raizes = array_values(array_unique($raizes));
        $in = implode(',', array_fill(0, count($raizes), '?'));
        $nomes = [];
        foreach (Banco::todos("SELECT nome, cpf_mascarado FROM empresa_socio WHERE raiz IN ($in)", $raizes) as $s) {
            // Sócio sem CPF mascarado e com cara de empresa é pessoa jurídica: o nome dela é público e fica.
            if (!str_starts_with((string)$s['cpf_mascarado'], '***') && preg_match('/\b(ltda|s\.?\/?a|eireli|epp|me|cia|holding|fundacao|associacao|consorcio)\b/', self::semAcento((string)$s['nome']))) { continue; }
            $nomes[] = (string)$s['nome'];
        }
        // Os detalhes de vínculo vêm como "NOME (CPF ***dddddd**): qualificação ..."; vários separados por ; | ou quebra de linha.
        foreach (Banco::todos("SELECT detalhe FROM empresa_vinculo_detalhe WHERE raiz_a IN ($in) OR raiz_b IN ($in)", array_merge($raizes, $raizes)) as $d) {
            if (preg_match_all('/(?:^|[;|\n]\s*)([^;|\n(]{3,}?) \(CPF /u', (string)$d['detalhe'], $m)) { array_push($nomes, ...array_map('trim', $m[1])); }
        }
        return $nomes;
    }

    /** O histórico de instrumentos do contrato (mais antigo primeiro): [data, título]. Consulta pontual; o painel não guarda isso. */
    public static function historicoContrato(string $chave): array
    {
        $p = explode('|', $chave);
        $base = 'SELECT i.*, a.data_pub, a.entidade_sistema, a.orgao_slug FROM contratacao_instrumento i JOIN atos a ON a.id = i.ato_id WHERE ';
        if (count($p) === 4) { $linhas = Banco::todos($base . 'i.tipo = ? AND i.numero = ?', [$p[2], $p[3]]); }
        elseif (preg_match('/^ato:(.+):(\d+)$/D', $p[1] ?? '', $m)) { $linhas = Banco::todos($base . 'i.ato_id = ? AND i.ordem = ?', [$m[1], (int)$m[2]]); }
        else { return []; }
        foreach ($linhas as &$l) { $l['entidade_sistema'] ??= isset($l['orgao_slug']) ? self::canonico($l['orgao_slug']) : '?'; }
        unset($l);
        foreach (Contratacoes::agruparContratos($linhas, new DateTimeImmutable('today')) as $g) {
            if ($g['chave'] === $chave) { return array_reverse(array_map(static fn($h) => self::dataBr($h['data_pub']) . ': ' . ($h['instrumento'] ?: 'instrumento sem título'), $g['historico'])); }
        }
        return [];
    }

    /** O cadastro da Receita de uma raiz, em linhas de rótulo => valor. */
    private static function cadastroParaIa(string $raiz): array
    {
        $r = Banco::um('SELECT * FROM empresa_receita WHERE raiz = ?', [$raiz]);
        if (!$r) { return ['Receita' => 'raiz sem cadastro na base da Receita carregada']; }
        return ['Razão social na Receita' => (string)$r['razao_social'], 'Situação na Receita' => (string)$r['situacao'] . ($r['data_situacao'] ? ' desde ' . self::dataBr($r['data_situacao']) : ''),
            'Abertura' => self::dataBr($r['abertura']), 'CNAE principal' => (string)($r['cnae'] ?: 'não informado')];
    }

    /**
     * Fundamento do fator no catálogo de indícios (app/indicios.json, gerado por docs/indicios/validar.py): o catálogo explica, não pontua.
     * $alvo 'contrato' usa a chave "contrato:<fator>"; qualquer outro, a chave do fator da empresa.
     *
     * @return array|null tipologia, nome, evidencia, validacao, referencias [{ref, url}], falsos_positivos, nota; null se não houver
     */
    public static function fundamento(string $alvo, string $fator): ?array
    {
        static $todos = null;
        $todos ??= (static function (): array {
            $json = @file_get_contents(__DIR__ . '/indicios.json');
            return ($json !== false ? json_decode($json, true)['fatores'] ?? null : null) ?: [];
        })();
        return $todos[($alvo === 'contrato' ? 'contrato:' : '') . $fator] ?? null;
    }

    /**
     * Pacote de evidência para o analista consultar uma IA SOBRE UM FATOR de um caso (empresa ou contrato). A IA ajuda, não decide.
     * Não consulta serviço externo: só monta o texto, que o analista copia. NENHUMA pessoa física sai com nome nem CPF (nem no
     * texto, nem nos dados): sócios e nomes de vínculo viram "Pessoa A", "Pessoa B"..., e a legenda fica só para a tela.
     * $riscos: o retorno de riscos() (empresa) ou riscosContratos() (contrato); sem ele, o do cache.
     *
     * @return array{texto: string, dados: array, legenda: array<string,string>}
     * @throws InvalidArgumentException alvo, chave ou fator que não existem no score
     */
    public static function pacoteIa(string $alvo, string $chave, string $fator, ?array $riscos = null): array
    {
        if (!isset(self::REVISAO_FATORES[$alvo])) { throw new InvalidArgumentException('Alvo inválido.'); }
        $chave = trim($chave);
        $pesos = self::REVISAO_FATORES[$alvo];
        if (!isset($pesos[$fator])) { throw new InvalidArgumentException('Fator inexistente.'); }
        $riscos ??= $alvo === 'empresa' ? self::riscosEmCache() : self::riscosContratosEmCache();
        $caso = null;
        foreach ($riscos['itens'] as $i) {
            if (($alvo === 'empresa' ? (string)$i['raiz'] : $i['chave']) === $chave) { $caso = $i; break; }
        }
        if (!$caso) { throw new InvalidArgumentException('Caso não encontrado no score.'); }
        $todos = $caso['fatores'] + array_map(static fn($d) => $d['detalhe'], $caso['descartados']);
        if (!isset($todos[$fator])) { throw new InvalidArgumentException('O fator não aparece neste caso.'); }
        $raiz = (string)$caso['raiz'];
        $marca = static fn(string $k): string => isset($caso['descartados'][$k]) ? 'marcado como falso positivo por um analista' : (isset($caso['em_duvida'][$k]) ? 'em dúvida (continua contando nos pontos)' : 'contando nos pontos');
        $revisao = $caso['descartados'][$fator] ?? $caso['em_duvida'][$fator] ?? null;

        $dados = ['A pergunta' => self::PERGUNTA_IA];
        $dados['O fator em exame'] = ['Fator' => $pesos[$fator][1], 'Peso' => '+' . $pesos[$fator][0] . ' pontos', 'Fonte' => $pesos[$fator][2],
            'Detalhe calculado' => (string)$todos[$fator], 'Situação no portal' => $marca($fator)]
            + (($fund = self::fundamento($alvo, $fator)) ? ['Fundamento' => $fund['nome'] . ' (' . $fund['tipologia'] . '); grau: ' . $fund['evidencia'] . '; validação empírica: ' . $fund['validacao']
                . '; base: ' . ($fund['referencias'] ? implode(' | ', array_map(static fn ($r) => $r['ref'] . ($r['url'] ? ' <' . $r['url'] . '>' : ''), $fund['referencias'])) : 'critério deste portal'),
                'Pode ser falso quando' => implode('; ', $fund['falsos_positivos'])] : [])
            + ($revisao ? ['Motivo do analista' => (string)$revisao['motivo']] : []);
        if ($alvo === 'empresa') {
            $pub = self::empresasPorRaiz([$raiz])[$raiz]['publicacoes'] ?? 0;
            $dados['O caso: empresa'] = ['Empresa' => (string)$caso['nome'], 'CNPJ' => self::cnpjFormatado($caso['cnpj'])] + self::cadastroParaIa($raiz)
                + ['Órgãos com que contrata' => implode(', ', array_map([self::class, 'sigla'], $caso['orgaos'])), 'Contratos no SIGA' => (string)$caso['contratos_siga']
                . ($caso['valor'] !== null ? ' (R$ ' . number_format($caso['valor'], 2, ',', '.') . ')' : ''), 'Publicações no Diário' => (string)$pub,
                'Pontos no score' => $caso['pontos'] . ' (' . $caso['nivel'] . ')'];
        } else {
            $dados['O caso: contrato'] = ['Contrato' => ucfirst((string)$caso['tipo']) . ' ' . $caso['numero'], 'Órgão' => (string)$caso['orgao_nome'], 'Processo' => (string)$caso['processo'],
                'Objeto' => (string)$caso['objeto'], 'Primeira publicação' => self::dataBr($caso['primeira']), 'Última publicação' => self::dataBr($caso['ultima']),
                'Fim da vigência' => self::dataBr($caso['fim']), 'Situação' => Contratacoes::SITUACOES[$caso['situacao']] ?? (string)$caso['situacao'],
                'Valor no SIGA' => $caso['valor'] !== null ? 'R$ ' . number_format($caso['valor'], 2, ',', '.') . ' (contrato ' . $caso['siga'] . ')' : 'sem contrato casado no SIGA',
                'Instrumentos do histórico' => self::historicoContrato($chave), 'Pontos no score' => $caso['pontos'] . ' (' . $caso['nivel'] . ')'];
            $dados['A empresa do contrato'] = ['Empresa' => (string)$caso['empresa'], 'CNPJ' => self::cnpjFormatado($caso['cnpj'])] + self::cadastroParaIa($raiz);
        }
        $dados['Os outros fatores deste caso'] = [];
        foreach ($todos as $k => $detalhe) {
            if ($k !== $fator) { $dados['Os outros fatores deste caso'][] = $pesos[$k][1] . ' (+' . $pesos[$k][0] . ', ' . $marca($k) . '): ' . $detalhe; }
        }
        if (!$dados['Os outros fatores deste caso']) { $dados['Os outros fatores deste caso'] = 'Nenhum.'; }
        $f = $riscos['fontes'] ?? [];
        $dados['Fontes e datas dos dados'] = ['Receita (edição)' => (string)($f['Receita'] ?? 'sem edição'), 'SIGA (extração)' => self::dataBr($f['SIGA'] ?? null),
            'Diário (até)' => self::dataBr($f['Diário'] ?? null), 'Score calculado em' => self::dataBr($riscos['calculado'] ?? null)];
        // Relatório de auditoria de 07/12/2026: o motivo de outro caso é texto livre de analista e pode citar pessoa que a troca de
        // nomes deste caso não conhece. Vai só a decisão e a data; o motivo fica na área interna, no caso de origem.
        $parecidos = [];
        foreach (Banco::todos('SELECT decisao, criado FROM risco_revisao WHERE alvo = ? AND fator = ? AND chave <> ? AND revogado IS NULL ORDER BY id DESC LIMIT 5', [$alvo, $fator, $chave]) as $p) {
            $parecidos[] = ($p['decisao'] === 'duvida' ? 'Em dúvida' : 'Falso positivo') . ' em ' . self::dataBr($p['criado']) . ' (motivo não incluído: texto livre de outro caso)';
        }
        $dados['Casos parecidos já revisados (mesmo fator, outros alvos)'] = $parecidos ?: 'Nenhum.';
        $dados['Cautelas'] = self::CAUTELAS_IA;

        $texto = 'CONSULTA SOBRE UM INDÍCIO DE RISCO';
        foreach ($dados as $titulo => $conteudo) {
            $texto .= "\n\n## " . $titulo . "\n";
            if (is_string($conteudo)) { $texto .= $conteudo; continue; }
            foreach ($conteudo as $k => $v) {
                $rotulo = is_int($k) ? '' : $k . ': ';
                if (!is_array($v)) { $texto .= '- ' . $rotulo . $v . "\n"; continue; }
                $texto .= '- ' . $rotulo . ($v ? '' : 'nenhum') . "\n";
                foreach ($v as $x) { $texto .= '  - ' . $x . "\n"; }
            }
            $texto = rtrim($texto, "\n");
        }
        // Pessoas: troca no texto e nos dados, com os mesmos pseudônimos.
        $mapa = self::mapaNomes(self::nomesDePessoas($raiz));
        $feitos = [];
        $texto = self::trocarNomes($texto, $mapa, $feitos) . "\n";
        array_walk_recursive($dados, static function (&$v) use ($mapa, &$feitos): void { if (is_string($v)) { $v = self::trocarNomes($v, $mapa, $feitos); } });
        return ['texto' => $texto, 'dados' => $dados, 'legenda' => array_column($feitos, 1, 0)];
    }

    /** Detalhe do fator da Lei 12.846: a condenação mais recente (a lista vem da mais recente) e "e mais N". Puro. */
    public static function detalheCondenacao(array $lista): string
    {
        $f = $lista[0];
        $art = preg_match('/\bart\.?\s*5[^-–—]*/iu', (string)$f['enquadramento'], $m) ? ', ' . trim($m[0]) : '';
        return $f['tipo'] . ($f['efetivacao'] ? ' em ' . self::dataBr($f['efetivacao']) : '') . ' (' . $f['fonte'] . ', ' . $f['orgao'] . $art . ')'
            . (count($lista) > 1 ? ' e mais ' . (count($lista) - 1) : '');
    }

    /** Alto, médio ou baixo. */
    public static function nivelRisco(int $pontos): string
    {
        return $pontos >= 50 ? 'alto' : ($pontos >= 25 ? 'medio' : 'baixo');
    }

    /** Os fatores que contam: em cada grupo (sanção, sucessão, sócio servidor, valor), só o mais grave. */
    public static function fatoresQueContam(array $fatores): array
    {
        return self::soOMaisGrave($fatores, [['sancao_vigente', 'condenada_lei_12846', 'sancao_outro_ente', 'sancao_anterior'], ['sucede_sancionada', 'sucessao'],
            ['servidor_mesmo', 'servidor', 'ex_servidor'], ['valor_alto', 'valor_medio']]);
    }

    /** Soma dos fatores que contam (teto 100). $fatores: chave de PESOS => detalhe. Puro, para testar os pesos. */
    public static function pontuar(array $fatores): int
    {
        return min(100, array_sum(array_map(static fn($k) => self::PESOS[$k][0], array_keys(self::fatoresQueContam($fatores)))));
    }

    /** Teto de receita bruta anual da EPP (LC 123, art. 3º, II), em R$. */
    private const TETO_EPP = 4800000.0;
    private const PORTES = ['00' => 'não informado', '01' => 'microempresa', '03' => 'empresa de pequeno porte', '05' => 'demais'];

    /**
     * Capacidade econômica de uma contratada, como CONTEXTO da ficha (fora do score): capital social declarado, porte e o valor contratado no
     * SIGA por ano. A razão é do ano de maior valor sobre o capital. Valor do SIGA não é faturamento: os avisos dizem isso. Puro.
     *
     * @param array<int|string,float|int> $sigaPorAno ano => valor contratado
     * @return array{porte:string,capital:?float,ano:?int,valor_ano:float,total:float,razao:?float,avisos:list<string>}
     */
    public static function capacidadeEconomica(?float $capital, ?string $porte, array $sigaPorAno): array
    {
        $brl = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
        $ano = null; $maior = 0.0; $total = 0.0;
        foreach ($sigaPorAno as $a => $v) {
            $total += (float)$v;
            if ((float)$v > $maior) { $maior = (float)$v; $ano = (int)$a; }
        }
        $razao = $capital !== null && $capital > 0 ? $maior / $capital : null;
        $avisos = [];
        if (in_array($porte, ['01', '03'], true) && $maior > self::TETO_EPP) {
            $avisos[] = 'Declarada ' . ($porte === '01' ? 'ME' : 'EPP') . ', com ' . $brl($maior) . ' contratados no SIGA em ' . $ano . '. O teto da EPP é de receita bruta anual (LC 123, art. 3º), não de valor de contrato: confira se o contrato é plurianual ou de registro de preços.';
        }
        if ($razao !== null && $razao >= 100) {
            $avisos[] = 'Contratou no SIGA em ' . $ano . ' ' . number_format($razao, 0, ',', '.') . ' vezes o capital social declarado. Sociedades de profissionais (advocacia, medicina) têm capital baixo por natureza; valor global ou de vários anos aparece inteiro no ano da contratação.';
        }
        return ['porte' => self::PORTES[$porte ?? ''] ?? 'não informado', 'capital' => $capital, 'ano' => $ano, 'valor_ano' => $maior,
            'total' => $total, 'razao' => $razao, 'avisos' => $avisos];
    }

    /** A capacidade econômica de uma raiz, com a edição da Receita; null sem cadastro ou para ente público (natureza 1xxx). */
    public static function capacidadeDaRaiz(string $raiz): ?array
    {
        $r = Banco::um('SELECT capital_social, porte, natureza, edicao FROM empresa_receita WHERE raiz = ?', [$raiz]);
        if (!$r || self::ehAdministracaoPublica($r['natureza'] !== null ? (string)$r['natureza'] : null)) { return null; }
        $porAno = [];
        foreach (Banco::todos('SELECT YEAR(data_contratacao) AS ano, SUM(valor_total) AS v FROM siga_contrato WHERE LEFT(cnpj, 8) = ? AND ' . self::sigaValido()
            . ' GROUP BY YEAR(data_contratacao)', [$raiz]) as $x) {
            $porAno[(int)$x['ano']] = (float)$x['v'];
        }
        return self::capacidadeEconomica($r['capital_social'] !== null ? (float)$r['capital_social'] : null, $r['porte'] !== null ? (string)$r['porte'] : null, $porAno)
            + ['edicao' => (string)$r['edicao']];
    }

    /**
     * Contexto (fora do score): as unidades do Estado que contrataram a raiz por inexigibilidade no SIGA, com contratos, valor e período.
     * null com menos de 2 unidades ou para ente público (natureza 1xxx). Ordenado por valor.
     * @return ?array{unidades:list<array{unidade:string,n:int,valor:float,de:string,ate:string}>,n:int}
     */
    public static function inexigibilidades(string $raiz): ?array
    {
        $nat = Banco::valor('SELECT natureza FROM empresa_receita WHERE raiz = ?', [$raiz]);
        if (self::ehAdministracaoPublica($nat !== null && $nat !== false ? (string)$nat : null)) { return null; }
        $un = [];
        foreach (Banco::todos("SELECT unidade, COUNT(*) AS n, COALESCE(SUM(valor_total), 0) AS v, MIN(data_contratacao) AS de, MAX(data_contratacao) AS ate FROM siga_contrato WHERE LEFT(cnpj, 8) = ? AND tipo_aquisicao LIKE '%nexigib%' AND "
            . self::sigaValido() . ' GROUP BY unidade ORDER BY v DESC, unidade', [$raiz]) as $x) {
            $un[] = ['unidade' => (string)$x['unidade'], 'n' => (int)$x['n'], 'valor' => (float)$x['v'], 'de' => (string)$x['de'], 'ate' => (string)$x['ate']];
        }
        return count($un) < 2 ? null : ['unidades' => $un, 'n' => count($un)];
    }

    /** Natureza jurídica da Receita: 1xxx é administração pública (Naturezas.zip). Puro. */
    public static function ehAdministracaoPublica(?string $natureza): bool
    {
        return $natureza !== null && str_starts_with($natureza, '1');
    }

    /**
     * Consórcio: natureza 2151 (de Sociedades), 1210 ou 1228 (Públicos), ou, para quem não tem natureza, o nome que começa por
     * "Consórcio". Atenção: 2160 é "Grupo de Sociedades", não consórcio. Puro.
     */
    public static function ehConsorcio(?string $natureza, string $nome): bool
    {
        return in_array($natureza, ['2151', '1210', '1228'], true) || preg_match('/^cons[óo]rcio/iu', $nome) === 1;
    }

    /**
     * ÁREA RESTRITA. Score de risco de cada contratada com CNPJ: fila para a corregedoria verificar primeiro. Cada fator
     * traz o detalhe, a fonte e a data dos dados. Reúne o que o portal já calcula (sanções, sucessão, servidores sócios,
     * vínculos, Receita, valores do SIGA).
     */
    public static function riscos(): array
    {
        $vinc = self::vinculosInterno(['recorte' => 'governo']);
        $hoje = date('Y-m-d');
        $empresas = [];   // raiz => dados e fatores
        $ultimaPub = [];  // raiz => última publicação no Diário (referência da situação)
        $info = static function (array $x) use (&$empresas): void {
            $empresas[$x['raiz']] ??= ['raiz' => $x['raiz'], 'cnpj' => $x['cnpj'], 'nome' => $x['nome'], 'orgaos' => self::orgaosCanonicos($x['orgaos']),
                'secti' => (bool)$x['secti'], 'primeira' => $x['primeira'], 'origem' => 'diario', 'unidades_siga' => [], 'fatores' => []];
        };
        foreach (Banco::todos('SELECT LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz, MIN(COALESCE(e.cnpj, r.cnpj)) AS cnpj, MIN(e.nome) AS nome,'
            . ' MIN(a.data_pub) AS primeira, MAX(a.data_pub) AS ultima, GROUP_CONCAT(DISTINCT COALESCE(a.entidade_sistema, a.orgao_slug)) AS orgaos,'
            . ' MAX(a.entidade_sistema IS NOT NULL) AS secti FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
            . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
            . " WHERE COALESCE(e.cnpj, r.cnpj) IS NOT NULL AND (e.cnpj IS NOT NULL OR r.origem <> 'aproximada')"
            . ' GROUP BY LEFT(COALESCE(e.cnpj, r.cnpj), 8)') as $x) {
            $info($x);
            $ultimaPub[$x['raiz']] = $x['ultima'];
        }
        // Cobertura (A8, 26/11/2026): contratada do SIGA sem contrato lido no Diário também entra na fila. Nome: o MIN dos fornecedores da raiz (estável,
        // sem subconsulta; a razão social da Receita o substitui quando houver). Primeira: a primeira contratação no SIGA. Órgãos: o SIGA só tem a
        // "unidade" em texto livre, sem mapa para o órgão canônico; fica `orgaos` vazio e `unidades_siga` (até 3) para exibir. Ente público sai adiante (A1).
        foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, MIN(cnpj) AS cnpj, MIN(fornecedor) AS nome, MIN(data_contratacao) AS primeira,'
            . " GROUP_CONCAT(DISTINCT unidade ORDER BY unidade SEPARATOR '|') AS unidades FROM siga_contrato"
            . " WHERE cnpj REGEXP '^[0-9]{14}$' AND " . self::sigaValido() . ' GROUP BY LEFT(cnpj, 8)') as $x) {
            if (isset($empresas[$x['raiz']])) { continue; }
            $info(['raiz' => $x['raiz'], 'cnpj' => $x['cnpj'], 'nome' => $x['nome'], 'orgaos' => '', 'secti' => 0, 'primeira' => $x['primeira']]);
            $empresas[$x['raiz']]['origem'] = 'siga';
            $empresas[$x['raiz']]['unidades_siga'] = array_slice(explode('|', (string)$x['unidades']), 0, 3);
        }
        // Calibragem 1: por raiz, a última contratação e o maior fim no SIGA (linhas válidas), para a data de referência da situação.
        $sigaRef = [];
        foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, MAX(data_contratacao) AS d, MAX(fim) AS fim FROM siga_contrato WHERE ' . self::sigaValido() . ' GROUP BY LEFT(cnpj, 8)') as $x) {
            $sigaRef[$x['raiz']] = $x;
        }
        $marcar = static function (string $raiz, string $fator, string $detalhe) use (&$empresas): void {
            if (isset($empresas[$raiz]) && !isset($empresas[$raiz]['fatores'][$fator])) { $empresas[$raiz]['fatores'][$fator] = $detalhe; }
        };
        $condenacoes = [];   // raiz => condenações do CNEP (Lei 12.846), da mais recente à mais antiga
        foreach (Banco::todos("SELECT * FROM sancao_federal WHERE tipo_pessoa = 'J' ORDER BY COALESCE(publicacao, inicio) DESC") as $s) {
            $f = self::sancaoFederal($s);
            if ($s['cadastro'] === 'CNEP') { $condenacoes[substr($s['cnpj'], 0, 8)][] = $f; }
            $marcar(substr($s['cnpj'], 0, 8), $f['vigente'] ? (self::alcancaEstado($s) ? 'sancao_vigente' : 'sancao_outro_ente') : 'sancao_anterior',
                $f['tipo'] . ($f['efetivacao'] ? ' em ' . self::dataBr($f['efetivacao']) : '') . ' (' . $f['fonte'] . ', ' . $f['orgao'] . ')');
        }
        // Lei 12.846 (26/11/2026): o CNEP é o cadastro das sanções dessa lei; qualquer categoria é condenação apurada em PAR e não expira.
        foreach ($condenacoes as $raiz => $lista) { $marcar((string)$raiz, 'condenada_lei_12846', self::detalheCondenacao($lista)); }
        // Sócio pessoa física no CEIS/CNEP: mesmo nome e mesmo CPF mascarado (6 dígitos) que a Receita mostra.
        // Calibragem 5: só sócio com poder de administração (Lei 14.133, art. 160); qualificação nula não conta.
        foreach (Banco::todos("SELECT s.raiz, s.nome, s.qualificacao, f.categoria, f.cadastro, f.orgao, f.fim FROM empresa_socio s JOIN sancao_federal f"
            . " ON f.tipo_pessoa = 'F' AND f.nome_normalizado = s.nome_normalizado AND f.cpf_mascarado = s.cpf_mascarado") as $s) {
            if (!self::qualificacaoAdministra($s['qualificacao'])) { continue; }
            $marcar($s['raiz'], 'socio_sancionado', $s['nome'] . ' (' . $s['qualificacao'] . '): ' . $s['categoria'] . ' (CGU ' . $s['cadastro'] . ', ' . $s['orgao'] . ($s['fim'] ? ', até ' . self::dataBr($s['fim']) : '') . ')');
        }
        foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, enquadramento, status, fim, COALESCE(efetivacao, inicio) AS quando, orgao FROM siga_sancao ORDER BY quando DESC') as $s) {
            $texto = self::tipoSancao((string)$s['enquadramento']) . ($s['quando'] ? ' em ' . self::dataBr($s['quando']) : '') . ($s['orgao'] ? ' (' . $s['orgao'] . ')' : '');
            $marcar($s['raiz'], self::sancaoVigente($s) ? 'sancao_vigente' : 'sancao_anterior', $texto);
        }
        $naturezas = [];
        foreach (Banco::todos('SELECT raiz, abertura, situacao, data_situacao, razao_social, natureza FROM empresa_receita') as $r) {
            $e = $empresas[$r['raiz']] ?? null;
            if (!$e) { continue; }
            $naturezas[$r['raiz']] = (string)$r['natureza'];
            if ($r['razao_social']) { $empresas[$r['raiz']]['nome'] = $r['razao_social']; }
            if ($r['situacao'] && $r['situacao'] !== 'Ativa') {
                // Calibragem 1 (26/11/2026): baixa ou inaptidão depois do último ato com o Estado é o fim normal da empresa, não indício.
                $ref = self::referenciaSituacao($ultimaPub[$r['raiz']] ?? null, $sigaRef[$r['raiz']]['d'] ?? null, $sigaRef[$r['raiz']]['fim'] ?? null, $hoje);
                if (self::situacaoConta($r['data_situacao'], $ref)) {
                    $marcar($r['raiz'], 'situacao', $r['situacao'] . ($r['data_situacao'] ? ' desde ' . self::dataBr($r['data_situacao']) : ' (sem data da situação)')
                        . ($ref ? '; último ato com o Estado em ' . self::dataBr($ref) : ''));
                }
            }
            // Abertura depois do primeiro ato não é "recém-aberta" (dado da Receita reaberto ou corrigido): só 0 a 12 meses antes. Conferência de 26/11/2026.
            if ($r['abertura'] && $e['primeira'] && $r['abertura'] <= $e['primeira'] && strtotime($e['primeira']) - strtotime($r['abertura']) < 365 * 86400) {
                $marcar($r['raiz'], 'recem_aberta', 'aberta em ' . self::dataBr($r['abertura']) . '; ' . ($e['origem'] === 'siga' ? 'primeira contratação no SIGA' : 'primeira publicação')
                    . ' em ' . self::dataBr($e['primeira']));
            }
        }
        foreach ($vinc['todos'] as $v) {
            [$a, $b] = [$v['a']['raiz'], $v['b']['raiz']];
            if ($v['comuns']) {
                $orgs = implode(', ', array_map([self::class, 'sigla'], $v['comuns']));
                // Dono em comum pesa como sócio; só diretor/conselheiro em comum, sociedade (grupo declarado) ou contato, como contato.
                if (!$v['dono'] && !array_intersect($v['tipos'], ['sociedade', 'endereco', 'telefone', 'email'])) { continue; }
                $tipo = $v['dono'] ? 'socio_mesmo_orgao' : 'contato_mesmo_orgao';
                $marcar($a, $tipo, 'com ' . $v['b']['nome'] . ' (' . $orgs . ')');
                $marcar($b, $tipo, 'com ' . $v['a']['nome'] . ' (' . $orgs . ')');
            }
            if ($v['sucessao']) {
                $sucessora = $v['sucessao']['sucessora'] === $v['a']['nome'] ? $v['a'] : $v['b'];
                $antiga = $sucessora === $v['a'] ? $v['b'] : $v['a'];
                $fator = !empty($antiga['sancoes']) ? 'sucede_sancionada' : 'sucessao';
                $marcar($sucessora['raiz'], $fator, $antiga['nome'] . ' -> ' . $sucessora['nome'] . ': ' . implode('; ', $v['sucessao']['motivos']));
            }
        }
        foreach (self::servidoresEmpresas()['itens'] as $p) {
            foreach ($p['empresas'] as $l) {
                $fator = $p['situacao'] === 'servidor' ? ($l['mesmo_orgao'] ? 'servidor_mesmo' : 'servidor') : 'ex_servidor';
                $marcar($l['raiz'], $fator, 'nome igual ao de ' . ($p['situacao'] === 'servidor' ? 'servidor' : 'ex-servidor') . ' (' . $p['cargo'] . ', ' . $p['orgao'] . ')');
            }
        }
        foreach (Banco::todos('SELECT DISTINCT LEFT(cnpj_divergente, 8) AS raiz FROM contratacao_empresa WHERE cnpj_divergente IS NOT NULL') as $d) {
            $marcar($d['raiz'], 'cnpj_divergente', 'há publicação com este CNPJ e nome de outra empresa');
        }
        $valores = [];
        foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, SUM(valor_total) AS v, COUNT(*) AS n FROM siga_contrato GROUP BY LEFT(cnpj, 8)') as $s) {
            $valores[$s['raiz']] = ['valor' => (float)$s['v'], 'contratos' => (int)$s['n']];
            if ((float)$s['v'] >= 1e7) { $marcar($s['raiz'], 'valor_alto', 'R$ ' . number_format((float)$s['v'], 0, ',', '.') . ' em ' . $s['n'] . ' contratos'); }
            elseif ((float)$s['v'] >= 1e6) { $marcar($s['raiz'], 'valor_medio', 'R$ ' . number_format((float)$s['v'], 0, ',', '.') . ' em ' . $s['n'] . ' contratos'); }
        }
        foreach (self::fatoresSiga() as [$raiz, $fator, $detalhe]) { $marcar($raiz, $fator, $detalhe); }
        $saida = [];
        $rev = self::revisoesAtivas();
        $publicas = 0;
        foreach ($empresas as $raiz => $e) {
            // A1: ente da administração pública (natureza 1xxx) contratado por outro órgão não é fornecedor a pontuar.
            if (self::ehAdministracaoPublica($naturezas[$raiz] ?? null)) { $publicas++; continue; }
            if (self::ehConsorcio($naturezas[$raiz] ?? null, (string)$e['nome'])) {
                // Consórcio nasce para o contrato e tem as consorciadas como sócias: novo e "sucessor" por natureza.
                unset($e['fatores']['recem_aberta'], $e['fatores']['sucessao'], $e['fatores']['sucede_sancionada']);
            }
            [$e['descartados'], $e['em_duvida']] = self::descartar($e['fatores'], $rev['empresa'][$raiz] ?? []);
            if (!$e['fatores'] && !$e['descartados']) { continue; }
            $e['fatores'] = self::fatoresQueContam($e['fatores']);
            $e['pontos'] = self::pontuar($e['fatores']);
            $e['nivel'] = self::nivelRisco($e['pontos']);
            $e['valor'] = $valores[$raiz]['valor'] ?? null;
            $e['contratos_siga'] = $valores[$raiz]['contratos'] ?? 0;
            $saida[] = $e;
        }
        usort($saida, static fn($x, $y) => [$y['pontos'], $y['valor'] ?? 0] <=> [$x['pontos'], $x['valor'] ?? 0]);
        return ['itens' => $saida, 'total' => count($empresas), 'excluidas_publicas' => $publicas, 'calculado' => $hoje,
            'fontes' => ['Receita' => Banco::valor('SELECT MAX(edicao) FROM empresa_receita'),
                'SIGA' => Banco::valor("SELECT MAX(data_extracao) FROM siga_extracao"), 'Diário' => Acervo::ultimaEdicao()]];
    }

    /**
     * Pesos do score de risco POR CONTRATO (pedido do usuário em 25/11/2026). Mesmo espírito de PESOS: indício para
     * priorizar a verificação, nunca prova. Grupos (em GRUPOS_CONTRATO): só o mais grave de cada um conta.
     */
    public const PESOS_CONTRATO = [
        'sancionada_na_assinatura' => [30, 'Empresa com sanção que impede contratar com o Estado na data da assinatura', 'Portal de Compras (SIGA), CGU (CEIS e CNEP) e Diário'],
        'empresa_alto'      => [20, 'Empresa contratada com risco alto no score por empresa', 'Score por empresa'],
        'empresa_medio'     => [10, 'Empresa contratada com risco médio no score por empresa', 'Score por empresa'],
        // Calibragem 3 (26/11/2026): Lei 14.133, art. 75, VIII (até 1 ano; vedadas prorrogação e recontratação da mesma empresa); Lei 8.666,
        // art. 24, IV (180 dias, vedada a prorrogação); TCU Ac. 1.156/2020-1ª Câmara; STF, ADI 6890 (a recontratação só é vedada pela mesma emergência, com prazo total acima do legal). Fator novo: passa pela conferência do topo da fila em produção.
        'emergencial_irregular' => [25, 'Emergencial recontratado com a mesma empresa ou acima do prazo legal', 'Portal de Compras (SIGA) e Diário'],
        'emergencial'       => [15, 'Contratação emergencial', 'Portal de Compras (SIGA), contratos'],
        'contratacao_direta' => [8, 'Contratação direta (dispensa ou inexigibilidade)', 'Portal de Compras (SIGA), contratos'],
        'aditivo_apos_fim'  => [15, 'Aditivo assinado mais de 30 dias depois do fim da vigência anterior', 'Diário'],
        'pago_acima'        => [15, 'Valor pago mais de 25% acima do valor do contrato, sem aditivo publicado', 'Portal de Compras (SIGA) e Diário'],
        'vigencia_longa'    => [8,  'Vigência acima do máximo legal (60 meses na Lei 8.666; 10 anos na 14.133), somados os aditivos', 'Diário'],
        'muitos_aditivos'   => [8,  'Cinco ou mais aditivos ou apostilas', 'Diário'],
        'rescindido'        => [5,  'Rescisão publicada', 'Diário'],
        'valor_alto'        => [10, 'Contrato de R$ 10 milhões ou mais', 'Portal de Compras (SIGA), contratos'],
        'valor_medio'       => [5,  'Contrato de R$ 1 milhão ou mais', 'Portal de Compras (SIGA), contratos'],
        'prazo_curto'       => [15, 'Prazo de propostas abaixo do mínimo legal (menos de 8 dias úteis no PNCP)', 'PNCP (Portal Nacional de Contratações Públicas)'],
    ];

    public const GRUPOS_CONTRATO = [['empresa_alto', 'empresa_medio'], ['emergencial_irregular', 'emergencial', 'contratacao_direta'], ['valor_alto', 'valor_medio']];

    /** Menor prazo de propostas da Lei 14.133 (art. 55, I, a: bens, menor preço ou maior desconto), em dias úteis. */
    public const PRAZO_MINIMO_DIAS_UTEIS = 8;

    /** Feriados nacionais do ano (Y-m-d => true): os fixos, o 20/11 a partir de 2024, Sexta-feira Santa e Corpus Christi (pela Páscoa). */
    private static function feriadosNacionais(int $ano): array
    {
        static $cache = [];
        if (isset($cache[$ano])) { return $cache[$ano]; }
        $fixos = ['01-01', '04-21', '05-01', '09-07', '10-12', '11-02', '11-15', '12-25'] + ($ano >= 2024 ? [8 => '11-20'] : []);
        // Páscoa (algoritmo gregoriano anônimo): sem depender da extensão calendar.
        $a = $ano % 19; $b = intdiv($ano, 100); $c = $ano % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31); $dia = ($h + $l - 7 * $m + 114) % 31 + 1;
        $pascoa = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));
        $out = [];
        foreach ($fixos as $f) { $out[$ano . '-' . $f] = true; }
        $out[$pascoa->modify('-2 days')->format('Y-m-d')] = true;
        $out[$pascoa->modify('+60 days')->format('Y-m-d')] = true;
        return $cache[$ano] = $out;
    }

    /**
     * Dias úteis estritamente depois de $de e até $ate inclusive (datas Y-m-d; o horário é ignorado). Pula sábado, domingo e
     * feriado NACIONAL. Feriado estadual e ponto facultativo (Carnaval, etc.) NÃO entram: contar menos feriados dá mais dias úteis
     * e, portanto, menos marcações de prazo curto (lado conservador). $ate <= $de dá 0.
     */
    public static function diasUteis(string $de, string $ate): int
    {
        $d = new DateTimeImmutable(substr($de, 0, 10));
        $fim = new DateTimeImmutable(substr($ate, 0, 10));
        $n = 0;
        for ($d = $d->modify('+1 day'); $d <= $fim; $d = $d->modify('+1 day')) {
            if ((int)$d->format('N') < 6 && !isset(self::feriadosNacionais((int)$d->format('Y'))[$d->format('Y-m-d')])) { $n++; }
        }
        return $n;
    }

    /** Em cada grupo, só o fator mais grave (o primeiro do grupo que existir). */
    private static function soOMaisGrave(array $fatores, array $grupos): array
    {
        foreach ($grupos as $grupo) {
            $achou = false;
            foreach ($grupo as $k) {
                if ($achou) { unset($fatores[$k]); }
                $achou = $achou || isset($fatores[$k]);
            }
        }
        return $fatores;
    }

    /** Soma dos fatores de contrato que contam (teto 100). Puro, para testar os grupos. */
    public static function pontuarContrato(array $fatores): int
    {
        return min(100, array_sum(array_map(static fn($k) => self::PESOS_CONTRATO[$k][0], array_keys(self::soOMaisGrave($fatores, self::GRUPOS_CONTRATO)))));
    }

    /** O score de contratos em cache: refeito quando muda a versão do score por empresa ou os pesos de contrato. */
    public static function riscosContratosEmCache(bool $forcar = false): array
    {
        return Interno::emCache('riscos-contratos-' . substr(sha1(self::versaoRiscos() . '|' . json_encode(self::PESOS_CONTRATO)
            // O PNCP é carregado no mesmo dia do SIGA, então a data da extração não muda: vale a contagem e a última coleta.
            . '|' . Banco::valor("SELECT CONCAT(COUNT(*), '-', COALESCE(MAX(coletado), '')) FROM pncp_compra")), 0, 12),
            static fn () => self::riscosContratos(), $forcar, 'riscos-contratos');
    }

    /**
     * Prazo de propostas de uma compra do PNCP: [dias úteis, divulgação Y-m-d], ou null se não vale medir (sem datas, encerramento antes da
     * divulgação, cancelada, revogada, anulada ou deserta). Divulgação = a mais antiga entre publicação e abertura.
     * Limite: o mínimo é o do art. 55, I, a (8 dias úteis, vale para qualquer objeto); serviço comum exige 10, e esses casos de 8 ou 9 não são pegos.
     */
    public static function diasUteisDaCompra(array $p): ?array
    {
        if (empty($p['encerramento']) || preg_match('/cancel|revog|anul|desert/', self::semAcento((string)($p['situacao'] ?? '')))) { return null; }
        $datas = array_filter([substr((string)($p['publicacao'] ?? ''), 0, 10), substr((string)($p['abertura'] ?? ''), 0, 10)]);
        $de = $datas ? min($datas) : null;
        $ate = substr((string)$p['encerramento'], 0, 10);
        return $de && $ate >= $de ? [self::diasUteis($de, $ate), $de] : null;
    }

    /**
     * A compra do PNCP é desta contratação? O PNCP não traz o CNPJ, então o processo sozinho não basta (A6): exige a mesma área de objeto
     * (categoriaObjeto) ou, se uma das duas for genérica, valor homologado entre 0,5 e 2 vezes o valor do contrato no SIGA. Devolve o motivo
     * ("objeto compatível: área X" ou "valor compatível") ou null. Duas áreas diferentes não casam, mesmo com valor próximo. Pura.
     */
    public static function compraCompativel(?string $objetoCompra, ?string $objetoContrato, ?float $homologado, ?float $valorContrato): ?string
    {
        $a = self::categoriaObjeto($objetoCompra);
        $b = self::categoriaObjeto($objetoContrato);
        if ($a !== null && $b !== null) { return $a === $b ? 'objeto compatível: área ' . self::ROTULOS_OBJETO[$a] : null; }
        return $homologado > 0 && $valorContrato > 0 && $homologado >= 0.5 * $valorContrato && $homologado <= 2 * $valorContrato ? 'valor compatível' : null;
    }

    /** A sanção da lista (raiz já filtrada) que cobria a data: inicio <= data <= fim; sem fim, sem data final. */
    private static function sancaoNaData(array $faixas, string $data): ?array
    {
        foreach ($faixas as $s) {
            if ($s['inicio'] && $s['inicio'] <= $data && (!$s['fim'] || $s['fim'] >= $data)) { return $s; }
        }
        return null;
    }

    /**
     * Junta ao contrato numerado os instrumentos sem número que são aditivo, apostila ou termo (título), com o mesmo processo e a mesma contratada
     * (as linhas já são de uma só raiz): sem isto, o aditivo vira um contrato à parte e o principal perde o histórico (aditivo depois do fim, muitos
     * aditivos, vigência). Se o processo tem mais de um contrato numerado da raiz, é ambíguo e não junta. Só vale no score por contrato: a lista
     * pública de contratos (Contratacoes::agruparContratos) continua como está. Devolve [linhas, quantos instrumentos foram juntados]. Pura.
     */
    public static function juntarAditivosSemNumero(array $linhas): array
    {
        $principais = [];   // processo (dígitos) => identidade => linha de um contrato numerado
        foreach ($linhas as $l) {
            $d = preg_replace('/\D/', '', (string)$l['processo']);
            if ($d !== '' && (string)$l['numero'] !== '') {
                $principais[$d][strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $l['processo'])) . '|' . $l['tipo'] . '|' . $l['numero'] . '|' . $l['entidade_sistema']] ??= $l;
            }
        }
        $juntados = 0;
        foreach ($linhas as &$l) {
            $d = preg_replace('/\D/', '', (string)$l['processo']);
            if ($d === '' || (string)$l['numero'] !== '' || count($principais[$d] ?? []) !== 1
                || !preg_match('/aditiv|apostil|termo de|prorroga/', self::semAcento((string)$l['instrumento']))) { continue; }
            $p = reset($principais[$d]);
            [$l['numero'], $l['tipo'], $l['processo'], $l['entidade_sistema']] = [$p['numero'], $p['tipo'], $p['processo'], $p['entidade_sistema']];
            $juntados++;
        }
        return [$linhas, $juntados];
    }

    /**
     * ÁREA RESTRITA. Score de risco de cada contrato do Diário (contrato com seus aditivos, Contratacoes::agruparContratos)
     * cuja contratada tem CNPJ, em todo o governo. Fila para verificação: indício, não prova. HostGator: colunas mínimas,
     * SIGA e sanções por consulta indexada, nada de ficha() por contrato.
     *
     * @param array|null $riscosEmpresas o retorno de riscos(); sem ele, o do cache
     */
    public static function riscosContratos(?array $riscosEmpresas = null, ?DateTimeImmutable $hoje = null): array
    {
        $hoje ??= new DateTimeImmutable('today');
        $empresas = [];   // 'r'.raiz => nível e rótulos dos fatores que contam (o prefixo evita chave numérica)
        foreach (($riscosEmpresas ?? self::riscosEmCache())['itens'] as $e) {
            $empresas['r' . $e['raiz']] = ['nivel' => $e['nivel'], 'fatores' => array_keys($e['fatores'])];
        }
        // 1. Instrumentos do Diário com contratada de CNPJ (o de origem "aproximada" fica de fora, como no score por empresa).
        // Sem buffer: o driver não guarda uma segunda cópia do resultado (HostGator, 512 MB). Termina o laço antes de outra consulta.
        self::gruposPastas();   // consulta própria: tem que vir antes do resultado sem buffer
        Banco::pdo()->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $linhas = Banco::pdo()->query('SELECT e.ato_id, e.ordem, e.nome, COALESCE(e.cnpj, r.cnpj) AS cnpj, a.data_pub, a.entidade_sistema, a.orgao_slug, a.orgao,'
            . ' i.tipo, i.numero, i.processo, LEFT(i.objeto, 200) AS objeto, LEFT(i.instrumento, 120) AS instrumento, i.assinatura, i.inicio, i.fim, i.rescisao'
            . ' FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id JOIN contratacao_instrumento i ON i.ato_id = e.ato_id AND i.ordem = e.ordem'
            . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
            . " WHERE e.fonte = 'instrumento' AND i.tipo IS NOT NULL AND COALESCE(e.cnpj, r.cnpj) IS NOT NULL AND (e.cnpj IS NOT NULL OR r.origem <> 'aproximada')");
        $porRaiz = [];
        $processos = [];
        foreach ($linhas as $l) {
            if (isset($l['orgao_slug'], $l['orgao']) && !isset(self::$nomesOrgao[$l['orgao_slug']])) { self::$nomesOrgao[$l['orgao_slug']] = $l['orgao']; }
            $l['entidade_sistema'] = $l['entidade_sistema'] ?? (isset($l['orgao_slug']) ? self::canonico($l['orgao_slug']) : '?');
            $l['partes'] = null;
            unset($l['orgao_slug'], $l['orgao']);
            $porRaiz['r' . substr($l['cnpj'], 0, 8)][] = $l;
            $d = substr(preg_replace('/\D/', '', (string)$l['processo']), 0, 40);
            if ($d !== '') { $processos['p' . $d] = true; }
        }
        unset($linhas);
        Banco::pdo()->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        // 2. SIGA: só os contratos dos processos que o Diário cita, em lotes pela chave indexada; por processo e raiz.
        $siga = [];
        foreach (array_chunk(array_keys($processos), 1000) as $lote) {
            $lote = array_map(static fn($k) => substr($k, 1), $lote);
            foreach (Banco::todos('SELECT codigo, processo_digitos AS p, LEFT(cnpj, 8) AS raiz, valor_total, valor_pago, tipo_aquisicao, emergencial, regime FROM siga_contrato'
                . ' WHERE processo_digitos IN (' . implode(',', array_fill(0, count($lote), '?')) . ')', $lote) as $s) {
                if (!isset($porRaiz['r' . $s['raiz']])) { continue; }
                // Um resumo por processo e raiz (não as linhas): o de maior valor_total, e se algum é emergencial ou contratação direta.
                $k = 'p' . $s['p'] . '|' . $s['raiz'];
                $g = &$siga[$k];
                $g ??= ['codigo' => null, 'valor_total' => -1.0, 'valor_pago' => 0.0, 'emergencial' => null, 'direta' => null, 'regime' => null, 'emerg' => []];
                if ((float)$s['valor_total'] > $g['valor_total']) { [$g['codigo'], $g['valor_total'], $g['valor_pago'], $g['regime']] = [$s['codigo'], (float)$s['valor_total'], (float)$s['valor_pago'], $s['regime']]; }
                if ($s['emergencial'] === 'S') { $g['emergencial'] ??= $s['codigo']; $g['emerg'][] = (int)$s['codigo']; }
                if (preg_match('/dispensa|inexigibilidade/', self::semAcento((string)$s['tipo_aquisicao']))) { $g['direta'] ??= [$s['tipo_aquisicao'], $s['codigo']]; }
                unset($g);
            }
        }
        // 2a. Calibragem 3: emergenciais do SIGA recontratados ou acima do prazo legal, por código.
        $emergIrreg = self::emergenciaisSiga();
        // 2b. PNCP: compras dos mesmos processos (a compra não traz fornecedor: casa pelo processo e, no contrato, também por objeto ou valor, A6).
        // Guarda todas as de prazo curto por processo; no contrato vale a compatível de menor prazo útil.
        $pncp = [];
        foreach (array_chunk(array_keys($processos), 1000) as $lote) {
            $lote = array_map(static fn($k) => substr($k, 1), $lote);
            foreach (Banco::todos('SELECT numero_controle, processo_digitos AS p, publicacao, abertura, encerramento, situacao, objeto, valor_homologado FROM pncp_compra'
                . ' WHERE encerramento IS NOT NULL AND processo_digitos IN (' . implode(',', array_fill(0, count($lote), '?')) . ')', $lote) as $p) {
                $dias = self::diasUteisDaCompra($p);
                if ($dias !== null && $dias[0] < self::PRAZO_MINIMO_DIAS_UTEIS) {
                    $pncp['p' . $p['p']][] = ['dias' => $dias[0], 'de' => $dias[1], 'ate' => substr($p['encerramento'], 0, 10), 'nc' => $p['numero_controle'],
                        'objeto' => $p['objeto'], 'homologado' => $p['valor_homologado'] === null ? null : (float)$p['valor_homologado']];
                }
            }
        }
        unset($processos);
        // Ente público (natureza 1xxx) fora do emergencial_irregular, como a fila de empresas (A1 de falsos-positivos.md).
        $publicas = array_flip(array_column(Banco::todos("SELECT raiz FROM empresa_receita WHERE natureza LIKE '1%'"), 'raiz'));
        // 3. Sanções que impedem contratar com o Estado, por raiz.
        $sancoes = [];
        foreach (Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, enquadramento, inicio, fim, orgao, status FROM siga_sancao') as $s) {
            $tipo = self::tipoSancao((string)$s['enquadramento']);
            // Sem data final, só a que está vigente hoje (conferência de 25/11/2026: suspensão de 2004 sem fim, já decorrida, pontuava em 2020).
            if (!$s['fim'] && $s['status'] !== 'Vigente') { continue; }
            if (isset($porRaiz['r' . $s['raiz']]) && preg_match('/suspens|impediment|inidone/iu', $tipo)) {
                $sancoes['r' . $s['raiz']][] = ['tipo' => $tipo, 'fonte' => 'Estado (SIGA)', 'orgao' => (string)$s['orgao'], 'inicio' => $s['inicio'], 'fim' => $s['fim']];
            }
        }
        foreach (Banco::todos("SELECT * FROM sancao_federal WHERE tipo_pessoa = 'J'") as $s) {
            $r = 'r' . substr((string)$s['cnpj'], 0, 8);
            if (!isset($porRaiz[$r]) || !self::alcancaEstado($s)) { continue; }
            if (!$s['fim'] && !preg_match('/impediment|proibi|inidone|suspens/iu', (string)$s['categoria'])) { continue; }
            $f = self::sancaoFederal($s);
            $sancoes[$r][] = ['tipo' => $f['tipo'], 'fonte' => $f['fonte'], 'orgao' => $f['orgao'], 'inicio' => $s['inicio'], 'fim' => $s['fim']];
        }
        // 4. Cada contrato.
        $itens = [];
        $avaliados = 0;
        $po = [];          // pasta canônica => contadores (só números: HostGator, 512 MB)
        $forn = [];        // pasta canônica => 'r'.raiz => contratos com a pasta
        $nomeRaiz = [];    // 'r'.raiz => [nome, cnpj] do último instrumento visto
        $canonicos = [];
        $juntados = 0;   // aditivos sem número juntados ao contrato principal (A3)
        $rev = self::revisoesAtivas();
        foreach (array_keys($porRaiz) as $r) {
            $raiz = substr($r, 1);
            [$linhasRaiz, $n] = self::juntarAditivosSemNumero($porRaiz[$r]);
            $juntados += $n;
            foreach (Contratacoes::agruparContratos($linhasRaiz, $hoje) as $c) {
                $avaliados++;
                $h = $c['historico'];            // do mais recente para o mais antigo
                $original = $h[count($h) - 1];
                $ultimo = $c['ultimo'];
                $org = $canonicos[(string)$c['entidade']] ??= self::canonico($c['entidade']);
                // Assinatura depois da publicação é leitura errada (havia contratos "assinados" em 2027+): vale a data de publicação.
                $as = (string)$original['assinatura'];
                $bl = self::blocoPeriodo($as !== '' && $as <= (string)$original['data_pub'] ? $as : $original['data_pub']);
                foreach ($bl === null ? ['todos'] : ['todos', $bl] as $b) {
                    $po[$org][$b] ??= ['avaliados' => 0, 'com_indicio' => 0, 'fator' => []];
                    $po[$org][$b]['avaliados']++;
                    $forn[$org][$b][$r] = ($forn[$org][$b][$r] ?? 0) + 1;
                }
                $nomeRaiz[$r] = [(string)$ultimo['nome'], (string)$ultimo['cnpj']];
                $dataBase = $original['assinatura'] ?: $original['data_pub'];
                $fatores = [];
                // Calibragem 2: regime do contrato SIGA casado; sem ele (ou sem regime nele), presumido pela data da primeira publicação.
                $d = substr(preg_replace('/\D/', '', (string)$c['processo']), 0, 40);
                $sg = $d === '' ? null : ($siga['p' . $d . '|' . $raiz] ?? null);
                [$regime, $regimeOrigem] = self::regimeContrato($sg['regime'] ?? null, (string)$original['data_pub']);
                $regimeTxt = 'Lei ' . ['8666' => '8.666', '14133' => '14.133', '13303' => '13.303'][$regime] . ' (' . ($regimeOrigem === 'SIGA' ? 'regime do SIGA' : 'regime presumido pela data') . ')';
                if ($s = self::sancaoNaData($sancoes[$r] ?? [], $dataBase)) {
                    $fatores['sancionada_na_assinatura'] = $s['tipo'] . ' (' . $s['fonte'] . ($s['orgao'] !== '' ? ', ' . $s['orgao'] : '') . '), de ' . self::dataBr($s['inicio'])
                        . ($s['fim'] ? ' a ' . self::dataBr($s['fim']) : ', sem data final') . '; ' . ($original['assinatura'] ? 'contrato assinado em ' : 'primeira publicação em ') . self::dataBr($dataBase);
                }
                $emp = $empresas[$r] ?? null;
                if ($emp && in_array($emp['nivel'], ['alto', 'medio'], true)) {
                    $fatores['empresa_' . $emp['nivel']] = 'risco ' . $emp['nivel'] . ': ' . implode('; ', array_map(static fn($k) => self::PESOS[$k][1], $emp['fatores']));
                }
                // SIGA casado: mesmo processo e mesma raiz; vários, vale o de maior valor_total (e qualquer um emergencial ou direto).
                if ($sg) {
                    if ($sg['emergencial']) {
                        $fatores['emergencial'] = 'marcado como emergencial no SIGA (contrato ' . $sg['emergencial'] . ')';
                        // Calibragem 3: recontratado (SIGA), acima do prazo (SIGA, ou a vigência somada do Diário se o SIGA não tem as datas).
                        $ir = null;
                        foreach ($sg['emerg'] as $cod) { if (isset($emergIrreg[$cod])) { $ir = $emergIrreg[$cod]; break; } }
                        $detalheIr = $ir['recontratado'] ?? $ir['prazo'] ?? null;
                        if ($detalheIr === null && $ir && $ir['sem_datas']) {
                            $fimD = max(array_filter(array_column($h, 'fim')) ?: [null]);
                            $iniD = $original['inicio'] ?: $dataBase;
                            if (self::emergencialPrazoExcedido($iniD, $fimD, $regime)) {
                                $detalheIr = 'acima do prazo legal: vigência de ' . self::dataBr($iniD) . ' a ' . self::dataBr($fimD) . ' (Diário, somados os aditivos), mais que '
                                    . ($regime === '14133' ? '1 ano (Lei 14.133, art. 75, VIII)' : '180 dias (Lei 8.666, art. 24, IV)') . ' e 30 dias de tolerância; ' . $regimeTxt;
                            }
                        }
                        if ($detalheIr !== null && !isset($publicas[$raiz])) { $fatores['emergencial_irregular'] = $detalheIr; }
                    } elseif ($sg['direta']) {
                        $fatores['contratacao_direta'] = $sg['direta'][0] . ' (SIGA, contrato ' . $sg['direta'][1] . ')';
                    }
                }
                $pc = null;
                foreach ($d === '' ? [] : ($pncp['p' . $d] ?? []) as $x) {
                    $compat = self::compraCompativel($x['objeto'], $c['objeto'], $x['homologado'], $sg ? (float)$sg['valor_total'] : null);
                    if ($compat !== null && ($pc === null || $x['dias'] < $pc['dias'])) { $pc = $x + ['compat' => $compat]; }
                }
                if ($pc) {
                    $fatores['prazo_curto'] = $pc['dias'] . ' dias úteis entre a divulgação (' . self::dataBr($pc['de']) . ') e o fim das propostas (' . self::dataBr($pc['ate'])
                        . '); mínimo legal de ' . self::PRAZO_MINIMO_DIAS_UTEIS . ' (Lei 14.133, art. 55, I, a). PNCP ' . $pc['nc'] . '; ' . $pc['compat'];
                }
                // Aditivo assinado depois do fim conhecido do instrumento anterior (rescisão não é aditivo).
                $fimAnterior = null;
                foreach (array_reverse($h) as $i => $x) {
                    if ($i > 0 && $fimAnterior && empty($x['rescisao'])) {
                        // Tolerância de 30 dias também com assinatura: o fim é lido do texto e os casos de 1 a 3 dias dominavam (conferência de 25/11/2026).
                        $depois = ($x['assinatura'] ?: $x['data_pub']) > date('Y-m-d', strtotime($fimAnterior . ' +30 days'));
                        if ($depois) {
                            $fatores['aditivo_apos_fim'] = ($x['instrumento'] ?: 'instrumento') . ': ' . ($x['assinatura'] ? 'assinado em ' . self::dataBr($x['assinatura'])
                                : 'publicado em ' . self::dataBr($x['data_pub']) . ', sem data de assinatura') . ', depois do fim da vigência anterior, em ' . self::dataBr($fimAnterior);
                            break;
                        }
                    }
                    if ($x['fim']) { $fimAnterior = $x['fim']; }
                }
                // Só sem aditivo publicado: com prorrogações, pagar mais que o valor original é o normal (conferência de 25/11/2026).
                if ($sg && count($h) === 1 && (float)$sg['valor_total'] > 0 && (float)$sg['valor_pago'] > 1.25 * (float)$sg['valor_total']) {
                    $fatores['pago_acima'] = 'pago R$ ' . number_format((float)$sg['valor_pago'], 2, ',', '.') . ' de um contrato de R$ ' . number_format((float)$sg['valor_total'], 2, ',', '.') . ' (SIGA ' . $sg['codigo'] . ')';
                }
                $maisLonge = max(array_filter(array_column($h, 'fim')) ?: [null]);
                $inicio = $original['inicio'] ?: $dataBase;
                $limiteMeses = self::limiteVigenciaMeses($regime);
                if ($maisLonge && new DateTimeImmutable($inicio . ' +' . $limiteMeses . ' months') < new DateTimeImmutable($maisLonge)) {
                    $fatores['vigencia_longa'] = 'de ' . self::dataBr($inicio) . ' a ' . self::dataBr($maisLonge) . ', acima de ' . $limiteMeses . ' meses; ' . $regimeTxt;
                }
                if (count($h) - 1 >= 5) { $fatores['muitos_aditivos'] = (count($h) - 1) . ' instrumentos além do original'; }
                if ($c['situacao'] === 'rescindido') { $fatores['rescindido'] = 'rescisão publicada em ' . self::dataBr($ultimo['data_pub']); }
                if ($sg && (float)$sg['valor_total'] >= 1e6) {
                    $fatores[(float)$sg['valor_total'] >= 1e7 ? 'valor_alto' : 'valor_medio'] = 'R$ ' . number_format((float)$sg['valor_total'], 2, ',', '.') . ' (SIGA ' . $sg['codigo'] . ')';
                }
                [$descartados, $duvidas] = self::descartar($fatores, $rev['contrato'][$c['chave']] ?? []);
                if (!$fatores && !$descartados) { continue; }
                $fatores = self::soOMaisGrave($fatores, self::GRUPOS_CONTRATO);
                $pontos = self::pontuarContrato($fatores);
                foreach ($bl === null ? ['todos'] : ['todos', $bl] as $b) {
                    foreach (array_keys($fatores) as $k) { $po[$org][$b]['fator'][$k] = ($po[$org][$b]['fator'][$k] ?? 0) + 1; }
                    if (in_array(self::nivelRisco($pontos), ['alto', 'medio'], true)) { $po[$org][$b]['com_indicio']++; }
                }
                $itens[] = ['chave' => $c['chave'], 'numero' => $c['numero'], 'tipo' => $c['tipo'], 'orgao' => $c['entidade'], 'orgao_nome' => self::rotuloOrgao($c['entidade']),
                    'processo' => $c['processo'], 'empresa' => $ultimo['nome'], 'cnpj' => $ultimo['cnpj'], 'raiz' => $raiz, 'objeto' => $c['objeto'],
                    'primeira' => $original['data_pub'], 'ultima' => $ultimo['data_pub'], 'fim' => $c['fim'], 'situacao' => $c['situacao'],
                    'instrumentos' => count($h), 'siga' => $sg['codigo'] ?? null, 'valor' => $sg ? (float)$sg['valor_total'] : null,
                    'fatores' => $fatores, 'descartados' => $descartados, 'em_duvida' => $duvidas, 'pontos' => $pontos, 'nivel' => self::nivelRisco($pontos)];
            }
            unset($porRaiz[$r]);
        }
        usort($itens, static fn($x, $y) => [$y['pontos'], $y['ultima']] <=> [$x['pontos'], $x['ultima']]);
        $porNivel = array_count_values(array_column($itens, 'nivel'));
        $porFator = [];
        foreach ($itens as $i) { foreach (array_keys($i['fatores']) as $k) { $porFator[$k] = ($porFator[$k] ?? 0) + 1; } }
        arsort($porFator);
        // Por pasta (exposição a fornecedores com indício): contadores e os 10 fornecedores mais frequentes.
        $porOrgao = [];
        foreach ($po as $o => $blocos) {
            $periodos = [];
            foreach ($blocos as $b => $x) {
                $f = $forn[$o][$b];
                arsort($f);
                arsort($x['fator']);
                $periodos[$b] = $x + ['top5' => array_sum(array_slice($f, 0, 5)), 'n_fornecedores' => count($f)];
            }
            ksort($periodos);
            $f = $forn[$o]['todos'];
            arsort($f);
            $top = [];
            foreach (array_slice($f, 0, 10, true) as $r => $n) {
                $top[] = ['raiz' => substr($r, 1), 'nome' => $nomeRaiz[$r][0], 'cnpj' => $nomeRaiz[$r][1], 'contratos' => $n, 'nivel' => $empresas[$r]['nivel'] ?? null];
            }
            $porOrgao[(string)$o] = $periodos['todos'] + ['nome' => self::rotuloOrgao((string)$o), 'fornecedores' => $top, 'periodos' => $periodos];
        }
        unset($po, $forn, $nomeRaiz);
        return ['itens' => $itens, 'total' => $avaliados, 'por_orgao' => $porOrgao, 'aditivos_juntados' => $juntados, 'por_nivel' => $porNivel, 'por_fator' => $porFator, 'calculado' => $hoje->format('Y-m-d'),
            'fontes' => ['Receita' => Banco::valor('SELECT MAX(edicao) FROM empresa_receita'),
                'SIGA' => Banco::valor('SELECT MAX(data_extracao) FROM siga_extracao'), 'Diário' => Acervo::ultimaEdicao()]];
    }

    /** Os cinco eixos de exposição de uma pasta: chave => [rótulo, rótulo curto do radar, fatores que contam (null = os 5 maiores fornecedores)]. */
    public const EIXOS_ORGAO = [
        'sancao' => ['Contratou empresa com sanção vigente na data da assinatura', 'Sanção na assinatura', ['sancionada_na_assinatura']],
        'indicio' => ['Contratou empresa de risco alto ou médio', 'Empresa de risco', ['empresa_alto', 'empresa_medio']],
        'direta' => ['Contratação direta ou emergencial', 'Direta ou emergencial', ['contratacao_direta', 'emergencial', 'emergencial_irregular']],
        'prazo' => ['Prazo de propostas abaixo do mínimo legal', 'Prazo curto', ['prazo_curto']],
        'top5' => ['Concentração nos 5 maiores fornecedores', 'Concentração', null],
    ];

    /**
     * Exposição de cada pasta a fornecedores com indício (não avalia o órgão). Cada eixo é a proporção sobre os contratos avaliados;
     * o percentil (0 = menor exposição, 100 = maior; empate fica no percentil mais baixo) e a mediana só consideram as pastas com
     * $minimo ou mais contratos avaliados; as menores ficam marcadas 'pequena', sem percentil.
     *
     * @param array  $porOrgao o 'por_orgao' de riscosContratos()
     * @param string $periodo  'todos' ou um bloco ('2019-2022'): percentis e corte de $minimo valem dentro dele
     */
    public static function exposicaoOrgaos(array $porOrgao, int $minimo = 30, string $periodo = 'todos'): array
    {
        $pastas = [];
        foreach ($porOrgao as $slug => $o) {
            $nome = $o['nome'] ?? null;
            $o = $o['periodos'][$periodo] ?? [];
            $o['nome'] = $nome;
            $a = (int)($o['avaliados'] ?? 0);
            if ($a <= 0) { continue; }
            $eixos = [];
            foreach (self::EIXOS_ORGAO as $k => [, , $fatores]) {
                $n = $fatores === null ? (int)$o['top5'] : array_sum(array_map(static fn($f) => (int)($o['fator'][$f] ?? 0), $fatores));
                $eixos[$k] = ['n' => $n, 'prop' => $n / $a, 'pct' => null];
            }
            $pastas[(string)$slug] = ['slug' => (string)$slug, 'nome' => (string)($o['nome'] ?? self::rotuloOrgao((string)$slug)), 'avaliados' => $a,
                'com_indicio' => (int)$o['com_indicio'], 'eixos' => $eixos, 'pequena' => $a < $minimo];
        }
        $grandes = array_keys(array_filter($pastas, static fn($p) => !$p['pequena']));
        $mediana = static function (array $v): float {
            sort($v);
            $m = intdiv(count($v), 2);
            return !$v ? 0.0 : (count($v) % 2 ? (float)$v[$m] : ($v[$m - 1] + $v[$m]) / 2);
        };
        $medianas = [];
        foreach (array_keys(self::EIXOS_ORGAO) as $k) {
            $props = array_map(static fn($s) => $pastas[$s]['eixos'][$k]['prop'], $grandes);
            foreach ($grandes as $s) {
                $v = $pastas[$s]['eixos'][$k]['prop'];
                $menores = count(array_filter($props, static fn($x) => $x < $v - 1e-12));
                $pastas[$s]['eixos'][$k]['pct'] = count($props) > 1 ? (int)round(100 * $menores / (count($props) - 1)) : 0;
            }
            $medianas[$k] = ['prop' => $mediana($props), 'pct' => $mediana(array_map(static fn($s) => $pastas[$s]['eixos'][$k]['pct'], $grandes))];
        }
        return ['pastas' => $pastas, 'medianas' => $medianas, 'n_grandes' => count($grandes), 'minimo' => $minimo];
    }

    /** Bloco de quatro anos (a partir de 2007) de uma data AAAA-MM-DD: '2019-2022'; sem data válida ou antes de 2007, null (só em 'todos'). */
    public static function blocoPeriodo(?string $data): ?string
    {
        if (!preg_match('/^(\d{4})-\d{2}-\d{2}/', (string)$data, $m) || (int)$m[1] < 2007) { return null; }
        $ini = 2007 + 4 * intdiv((int)$m[1] - 2007, 4);
        return $ini . '-' . ($ini + 3);
    }

    /** Períodos com algum contrato: 'todos' e os blocos, em ordem. */
    public static function periodosOrgao(array $porOrgao): array
    {
        $ks = [];
        foreach ($porOrgao as $o) { foreach (array_keys($o['periodos'] ?? []) as $k) { $ks[$k] = true; } }
        unset($ks['todos']);
        $ks = array_keys($ks);
        sort($ks);
        return ['todos', ...$ks];
    }

    /** CSV do painel de risco por contrato, com os itens já filtrados. Sem dado pessoal, mas só a área restrita o oferece. */
    public static function riscosContratosCsv(array $itens): string
    {
        $h = fopen('php://temp', 'w+');
        fwrite($h, "\u{FEFF}");
        fputcsv($h, ['Posição', 'Contrato', 'Tipo', 'Órgão', 'Processo', 'Empresa', 'CNPJ', 'Objeto', 'Primeira publicação', 'Última publicação', 'Fim da vigência',
            'Situação', 'Pontos', 'Nível', 'Fatores', 'Contrato no SIGA'], ';', '"', '');
        foreach ($itens as $i => $c) {
            fputcsv($h, [$i + 1, $c['numero'], $c['tipo'], $c['orgao_nome'], $c['processo'], $c['empresa'], self::cnpjFormatado($c['cnpj']), $c['objeto'],
                $c['primeira'], $c['ultima'], $c['fim'], $c['situacao'], $c['pontos'], $c['nivel'],
                implode(' | ', array_map(static fn($k, $v) => self::PESOS_CONTRATO[$k][1] . ' (+' . self::PESOS_CONTRATO[$k][0] . '): ' . $v, array_keys($c['fatores']), $c['fatores'])),
                $c['siga']], ';', '"', '');
        }
        rewind($h);
        return (string)stream_get_contents($h);
    }

    /** CSV do painel interno, com os filtros aplicados. Tem dado pessoal: sai só da área restrita. */
    public static function vinculosInternoCsv(array $dados): string
    {
        $h = fopen('php://temp', 'w+');
        fwrite($h, "\u{FEFF}");
        fputcsv($h, ['Empresa A', 'CNPJ A', 'Empresa B', 'CNPJ B', 'Vínculos', 'Órgãos em comum', 'Detalhe'], ';', '"', '');
        foreach ($dados['todos'] as $i) {
            fputcsv($h, [$i['a']['nome'], self::cnpjFormatado($i['a']['cnpj']), $i['b']['nome'], self::cnpjFormatado($i['b']['cnpj']),
                implode('; ', array_map(static fn($t) => self::VINCULOS[$t] ?? $t, $i['tipos'])), implode(', ', $i['comuns']),
                implode(' | ', array_map(static fn($d) => $d['tipo'] . ': ' . $d['detalhe'], $i['detalhes']))], ';', '"', '');
        }
        rewind($h);
        return (string)stream_get_contents($h);
    }

    /**
     * Sanções da raiz do CNPJ, as mais recentes primeiro: do Estado (Portal de Compras/SIGA) e federais da CGU (CEIS e
     * CNEP, migração 041; só pessoa jurídica aqui). Mesmo formato para as duas fontes; dado público.
     */
    public static function sancoesDe(string $raiz): array
    {
        $estado = array_map(static fn($s) => $s + ['fonte' => 'Estado (SIGA)', 'tipo' => self::tipoSancao((string)$s['enquadramento']), 'vigente' => self::sancaoVigente($s)],
            Banco::todos('SELECT * FROM siga_sancao WHERE cnpj LIKE :r', ['r' => $raiz . '%']));
        $federal = array_map(static fn($s) => self::sancaoFederal($s), Banco::todos("SELECT * FROM sancao_federal WHERE tipo_pessoa = 'J' AND cnpj LIKE :r", ['r' => $raiz . '%']));
        $todas = array_merge($estado, $federal);
        usort($todas, static fn($x, $y) => (string)($y['efetivacao'] ?? $y['inicio']) <=> (string)($x['efetivacao'] ?? $x['inicio']));
        return $todas;
    }

    /**
     * Votos e acórdãos do TCE-RJ que citam o CNPJ da raiz (migração 055, tools/doerj_tcerj.py), do mais recente ao mais antigo, e a
     * última consulta da raiz. Contexto para verificação, FORA DO SCORE. Sem a migração (tabela inexistente) volta vazio, sem quebrar.
     * @return array{consulta:?array,votos:list<array>}
     */
    public static function votosTcerj(string $raiz): array
    {
        try {
            return ['consulta' => Banco::um('SELECT * FROM tcerj_consulta WHERE raiz = :r', ['r' => $raiz]),
                'votos' => Banco::todos('SELECT * FROM tcerj_voto WHERE raiz = :r ORDER BY data DESC, id DESC', ['r' => $raiz])];
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { throw $e; }   // só "tabela não existe": qualquer outro erro do banco continua aparecendo
            return ['consulta' => null, 'votos' => []];
        }
    }

    /**
     * Cobertura da coleta do TCE-RJ (RF-TCE-4), leitura pura. Raízes elegíveis: as mesmas de `raizes()` em tools/doerj_tcerj.py (contratacao_empresa
     * e siga_contrato, CNPJ de 14 caracteres, por LEFT(cnpj, 8)); as que não têm 8 dígitos (CNPJ alfanumérico) ficam fora da fila e só são contadas.
     * Sem a migração 055 (tabela inexistente) volta null; sem a 056, volta o núcleo com migracao_056 = false.
     * @return array<string,mixed>|null
     */
    public static function coberturaTcerj(): ?array
    {
        $elegiveis = "(SELECT LEFT(cnpj, 8) AS raiz FROM contratacao_empresa WHERE cnpj <> '' AND CHAR_LENGTH(cnpj) = 14"
            . ' UNION SELECT LEFT(cnpj, 8) FROM siga_contrato WHERE CHAR_LENGTH(cnpj) = 14)';
        try {
            $fora = (int) Banco::valor("SELECT COUNT(*) FROM $elegiveis r WHERE r.raiz NOT REGEXP '^[0-9]{8}$'");
            $status = ['nunca' => 0, 'ok' => 0, 'parcial' => 0, 'erro' => 0];
            foreach (Banco::todos("SELECT COALESCE(c.status, 'nunca') AS s, COUNT(*) AS n FROM $elegiveis r LEFT JOIN tcerj_consulta c ON c.raiz = r.raiz"
                . " WHERE r.raiz REGEXP '^[0-9]{8}\$' GROUP BY s") as $l) {
                $status[$l['s']] = (int) $l['n'];
            }
            $docs = Banco::um('SELECT COUNT(*) AS documentos, COUNT(DISTINCT guid) AS guids, COUNT(DISTINCT processo) AS processos, COUNT(DISTINCT raiz) AS raizes FROM tcerj_voto');
            $medidas = [];
            foreach (Banco::todos('SELECT medida, COUNT(*) AS n FROM tcerj_voto GROUP BY medida') as $l) { $medidas[$l['medida']] = (int) $l['n']; }
            $c = ['elegiveis' => array_sum($status), 'fora_do_formato' => $fora, 'status' => $status,
                'ultima_tentativa' => Banco::valor('SELECT MAX(consultado_em) FROM tcerj_consulta'), 'docs' => $docs, 'medidas' => $medidas];
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { throw $e; }
            return null;
        }
        try {   // colunas da migração 056: sem elas a página mostra o núcleo e avisa
            $num = "r.raiz REGEXP '^[0-9]{8}$'";
            $idades = array_map('intval', array_column(Banco::todos("SELECT DATEDIFF(CURDATE(), DATE(c.ultima_ok_em)) AS d FROM $elegiveis r JOIN tcerj_consulta c ON c.raiz = r.raiz"
                . " WHERE $num AND c.ultima_ok_em IS NOT NULL ORDER BY d"), 'd'));
            $n = count($idades);
            $x = Banco::um("SELECT SUM(c.status = 'erro' AND c.ultima_ok_em IS NOT NULL) AS erro_com_valida, SUM(c.documentos_antes > 0 AND c.documentos = 0) AS quedas,"
                . ' SUM(c.descartados_formato) AS d_formato, SUM(c.descartados_sem_cnpj) AS d_sem_cnpj'
                . " FROM $elegiveis r JOIN tcerj_consulta c ON c.raiz = r.raiz WHERE $num");
            return $c + ['migracao_056' => true, 'ultima_valida' => Banco::valor('SELECT MAX(ultima_ok_em) FROM tcerj_consulta'), 'idade_max' => $n ? max($idades) : null,
                'idade_mediana' => $n ? ($n % 2 ? $idades[intdiv($n, 2)] : ($idades[$n / 2 - 1] + $idades[$n / 2]) / 2) : null,
                'idade_p95' => $n ? $idades[(int) ceil(0.95 * $n) - 1] : null,   // nearest-rank
                'erro_com_valida' => (int) $x['erro_com_valida'], 'quedas' => (int) $x['quedas'], 'descartados_formato' => (int) $x['d_formato'], 'descartados_sem_cnpj' => (int) $x['d_sem_cnpj']];
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S22') { throw $e; }   // só "coluna desconhecida": a migração 056 não foi aplicada
            return $c + ['migracao_056' => false];
        }
    }

    /** Linha de sancao_federal no formato das sanções do SIGA (as views usam os mesmos campos). */
    public static function sancaoFederal(array $s): array
    {
        return ['fonte' => 'CGU (' . $s['cadastro'] . ')', 'tipo' => (string)($s['categoria'] ?: 'Sanção'), 'enquadramento' => $s['fundamentacao'],
            'orgao' => trim((string)$s['orgao'] . ($s['uf'] ? ' — ' . $s['uf'] : '') . ($s['esfera'] ? ', ' . mb_strtolower((string)$s['esfera']) : '')),
            'efetivacao' => $s['publicacao'] ?: $s['inicio'], 'inicio' => $s['inicio'], 'fim' => $s['fim'], 'processo' => $s['processo'],
            'motivo' => $s['abrangencia'], 'status' => null, 'vigente' => self::sancaoFederalVigente($s)];
    }

    /**
     * A sanção federal impede contratar com o Estado do RJ? Inidoneidade vale para toda a Administração; impedimento e
     * suspensão valem, em regra, só para o ente que sancionou (Lei 14.133, art. 156, §§ 4º e 5º), salvo abrangência
     * declarada em todas as esferas, ou quando o próprio Estado do RJ sancionou.
     */
    public static function alcancaEstado(array $s): bool
    {
        return (bool)preg_match('/inidone/iu', (string)$s['categoria']) || str_starts_with((string)$s['abrangencia'], 'Todas as Esferas')
            || (($s['uf'] ?? '') === 'RJ' && strtoupper((string)$s['esfera']) === 'ESTADUAL');
    }

    /** Federal vigente: fim ainda não alcançado; sem fim, só se impede contratar (impedimento, suspensão, inidoneidade). */
    public static function sancaoFederalVigente(array $s): bool
    {
        if (!empty($s['fim'])) { return $s['fim'] >= date('Y-m-d'); }
        return (bool)preg_match('/impediment|proibi|inidone|suspens/iu', (string)$s['categoria']);
    }

    /** "Lei 8.666/93, art. 87, Inc. III. (Suspensão)" -> "Suspensão". */
    public static function tipoSancao(string $enquadramento): string
    {
        return preg_match('/\(([^()]+)\)\s*$/', trim($enquadramento), $m) ? $m[1] : ($enquadramento ?: 'Sanção');
    }

    /** Vigente pelo status do SIGA ou pelo fim ainda não alcançado. Multa e advertência não impedem contratar. */
    public static function sancaoVigente(array $s): bool
    {
        return ($s['status'] ?? '') === 'Vigente' || (!empty($s['fim']) && $s['fim'] >= date('Y-m-d'));
    }

    public static function alertasSancao(array $sancoes): array
    {
        $vigentes = array_filter($sancoes, static fn($s) => $s['vigente']);
        if ($vigentes) {
            $s = reset($vigentes);
            return [['tipo' => 'sancao', 'texto' => 'Sanção vigente, ' . ($s['fonte'] ?? 'Estado (SIGA)') . ': ' . $s['tipo'] . ($s['fim'] ? ' até ' . self::dataBr($s['fim']) : ''), 'ancora' => '#empresa-sancoes']];
        }
        return $sancoes ? [['tipo' => 'sancao-antiga', 'texto' => count($sancoes) . (count($sancoes) === 1 ? ' sanção anterior' : ' sanções anteriores') . ' (Estado ou CGU)',
            'ancora' => '#empresa-sancoes']] : [];
    }

    /** Raízes com sanção vigente, para o selo da lista. */
    public static function raizesSancionadas(): array
    {
        $r = [];
        foreach (Banco::todos('SELECT cnpj, status, fim FROM siga_sancao') as $s) {
            if (self::sancaoVigente($s)) { $r[substr($s['cnpj'], 0, 8)] = true; }
        }
        foreach (Banco::todos("SELECT cnpj, fim, categoria FROM sancao_federal WHERE tipo_pessoa = 'J'") as $s) {
            if (self::sancaoFederalVigente($s)) { $r[substr($s['cnpj'], 0, 8)] = true; }
        }
        return $r;
    }

    /** Raízes com algum vínculo detectado, para o selo da lista. */
    public static function raizesComVinculo(): array
    {
        return array_fill_keys(array_column(Banco::todos('SELECT raiz_a AS r FROM empresa_vinculo UNION SELECT raiz_b FROM empresa_vinculo'), 'r'), true);
    }

    /**
     * Linha do tempo de uma raiz: eventos da Receita (empresa_evento, comparando edições mensais) junto de contratos,
     * publicações de licitação e sanções, por data crescente (sem data por último). Cada item: data, data_min, tipo, rotulo, fonte
     * (e `para` nas mudanças de situação). Com $restrito = false o evento de sócio vira "mudança no quadro societário detectada" e
     * pessoa, CPF e qualificação (DADO PESSOAL) nem entram no array. Tabela ausente ou vazia: só contratos, licitações e sanções.
     */
    public static function linhaDoTempo(string $raiz, bool $restrito, array $contratos = [], array $licitacoes = [], array $sancoes = []): array
    {
        $itens = [];
        try {
            $eventos = Banco::todos('SELECT tipo, data, data_min, edicao, pessoa, cpf_mascarado, qualificacao, `de`, `para` FROM empresa_evento WHERE raiz = :r', ['r' => $raiz]);
        } catch (Throwable $e) {
            $eventos = [];   // migração 050 ainda não aplicada: a tela segue sem os eventos da Receita
        }
        foreach ($eventos as $v) {
            $fonte = 'Receita Federal (edição ' . $v['edicao'] . ')';
            $i = ['data' => $v['data'] ?: null, 'data_min' => $v['data_min'] ?: null, 'tipo' => $v['tipo'], 'fonte' => $fonte];
            $de = (string)($v['de'] ?? '');
            $para = (string)($v['para'] ?? '');
            switch ($v['tipo']) {
                case 'abertura': $i['rotulo'] = 'Abertura da empresa'; break;
                case 'situacao': $i['rotulo'] = 'Situação cadastral: ' . ($de !== '' ? 'de ' . $de . ' para ' . $para : $para); $i['para'] = $para; break;
                case 'sede': $i['rotulo'] = 'Sede mudou de ' . $de . ' para ' . $para; break;
                case 'natureza': $i['rotulo'] = 'Natureza jurídica mudou de ' . $de . ' para ' . $para; break;
                case 'razao': $i['rotulo'] = 'Razão social mudou de ' . $de . ' para ' . $para; break;
                case 'socio_entrada':
                case 'socio_saida':
                    $entrada = $v['tipo'] === 'socio_entrada';
                    if ($restrito) {
                        $i['pessoa'] = (string)$v['pessoa'];
                        $i['cpf_mascarado'] = $v['cpf_mascarado'];
                        $i['qualificacao'] = $v['qualificacao'];
                        $i['rotulo'] = $entrada ? 'Entrada de sócio: ' . $v['pessoa'] . ($v['qualificacao'] ? ' (' . $v['qualificacao'] . ')' : '')
                            : 'Saída de sócio: ' . $v['pessoa'] . ' (visto pela última vez na edição ' . substr((string)($v['data_min'] ?: $v['data']), 0, 7) . ')';
                    } else {
                        $i['rotulo'] = $entrada ? 'Mudança no quadro societário detectada' : 'Saída do quadro societário detectada';
                    }
                    break;
                default: continue 2;
            }
            $itens[] = $i;
        }
        foreach ($contratos as $c) {
            $data = self::dataInicioContrato($c);
            $itens[] = ['data' => $data ?: null, 'data_min' => null, 'tipo' => 'contrato', 'fonte' => 'Diário Oficial',
                'rotulo' => (($c['tipo'] ?? '') === 'ata' ? 'Ata ' : 'Contrato ') . (($c['numero'] ?? '') ?: 's/ nº') . (($c['entidade'] ?? '') ? ' (' . self::sigla((string)$c['entidade']) . ')' : '')];
        }
        foreach ($licitacoes as $l) {
            $itens[] = ['data' => ($l['data_pub'] ?? null) ?: null, 'data_min' => null, 'tipo' => 'licitacao', 'fonte' => 'Diário Oficial',
                'rotulo' => 'Licitação: ' . (Contratacoes::FASES[$l['fase'] ?? ''] ?? ($l['fase'] ?? 'publicação')) . ' '
                    . trim((Contratacoes::MODALIDADES[$l['modalidade'] ?? ''] ?? '') . ' ' . ($l['numero_licitacao'] ?? '')) . (($l['entidade_sistema'] ?? '') ? ' (' . self::sigla((string)$l['entidade_sistema']) . ')' : '')];
        }
        foreach ($sancoes as $s) {
            $itens[] = ['data' => ($s['inicio'] ?? null) ?: (($s['efetivacao'] ?? null) ?: null), 'data_min' => null, 'tipo' => 'sancao',
                'fonte' => (string)($s['fonte'] ?? 'Estado (SIGA)'), 'rotulo' => 'Sanção: ' . ($s['tipo'] ?? 'sanção')];
        }
        foreach ($itens as $n => &$i) { $i['_n'] = $n; }
        unset($i);
        usort($itens, static fn($x, $y) => [$x['data'] === null, (string)$x['data'], $x['_n']] <=> [$y['data'] === null, (string)$y['data'], $y['_n']]);
        return array_map(static function ($i) { unset($i['_n']); return $i; }, $itens);
    }

    /** Início de um contrato da ficha: vigência (início), senão início, assinatura ou publicação do primeiro instrumento. Puro. */
    public static function dataInicioContrato(array $c): ?string
    {
        $hist = $c['historico'] ?? [];
        $primeira = $hist ? $hist[array_key_last($hist)] : [];
        return (($c['vigencia']['inicio'] ?? null) ?: (($primeira['inicio'] ?? null) ?: (($primeira['assinatura'] ?? null) ?: ($primeira['data_pub'] ?? null)))) ?: null;
    }

    /** Cargos a que a Constituição (art. 54) proíbe contrato com o poder público para a empresa de que o parlamentar é sócio; senador tem mandato de 8 anos. */
    private const CARGOS_ART54 = ['DEPUTADO ESTADUAL' => 4, 'DEPUTADO FEDERAL' => 4, 'SENADOR' => 8];

    /** Primeiro e último dia do mandato de governador e vice eleitos em $eleicao. EC 111/2021: posse em 6 de janeiro a partir da
     *  eleição de 2026; os eleitos em 2022 ficam até a posse dos sucessores, em 6 de janeiro de 2027. Puro. */
    public static function mandatoGovernador(int $eleicao): array
    {
        $de = $eleicao >= 2026 ? ($eleicao + 1) . '-01-06' : ($eleicao + 1) . '-01-01';
        $ate = $eleicao >= 2022 ? ($eleicao + 5) . '-01-05' : ($eleicao + 4) . '-12-31';
        return [$de, $ate];
    }

    /**
     * Doações eleitorais do TSE ligadas à raiz (empresa_doacao, migração 051; tools/tse_doacoes.py). FORA do score. Tabela ausente: [].
     * $restrito = false (ficha pública): só ['publico' => frases únicas] ("Doação eleitoral de sócio detectada (2022)"); nome, CPF,
     * qualificação, candidato, partido e valor (DADO PESSOAL ou leitura política) nem são lidos do banco. Só contam sócio com
     * era_socio 'sim', a própria empresa (pj, até 2014) e candidato que já era sócio.
     * $restrito = true: ['doacoes' => linhas, 'indicios' => [['codigo' => 'D'|'B'|'A', 'texto', 'ano', 'grafo' => dados para o grafo do painel (candidato, cargo,
     * ano, doadores = nomes, pj, valor, orgaos, pastas; D traz 'proprio' => true), sem CPF]]].
     * D: parlamentar (deputado estadual ou federal, senador) eleito que já era sócio e a empresa tem contrato iniciado no mandato
     * (1º/fev do ano seguinte, 4 anos; senador 8). Governador, vice e suplente aparecem como informação, sem indício. Ente público
     * (1xxx) e consórcio: sem indício. B: 2 ou mais sócios (pessoas distintas) doando ao mesmo candidato na mesma eleição.
     * A (26/11/2026, a pedido): doação de sócio (era_socio 'sim') ou da própria empresa a candidato ELEITO, seguida de contrato iniciado no
     * mandato (indicioA: governador e vice com qualquer órgão do Executivo; parlamentar só com a pasta que chefiou, por pasta_titular) que é o
     * primeiro da empresa com o órgão depois da doação ou contratação direta no SIGA. Fora do score; só a área restrita.
     * $contratos: $ficha['contratos'] (datas pelo mesmo critério de linhaDoTempo). Indício para verificação, não prova.
     */
    public static function doacoes(string $raiz, bool $restrito, ?string $natureza = null, array $contratos = [], string $nome = ''): array
    {
        try {
            $linhas = Banco::todos($restrito
                ? 'SELECT ano, tipo, origem, doador_nome, cpf_mascarado, qualificacao, era_socio, candidato_nome, candidato_cargo, partido, eleito, situacao, data, valor FROM empresa_doacao WHERE raiz = :r ORDER BY ano DESC, tipo, data, id'
                : 'SELECT ano, tipo, era_socio FROM empresa_doacao WHERE raiz = :r ORDER BY ano, tipo', ['r' => $raiz]);
        } catch (Throwable $e) {
            return [];   // migração 051 ainda não aplicada
        }
        if (!$restrito) {
            $frases = [];
            foreach ($linhas as $l) {
                $f = ['socio' => 'Doação eleitoral de sócio detectada', 'pj' => 'Doação eleitoral da empresa detectada', 'candidato' => 'Sócio que foi candidato a cargo eletivo detectado'][$l['tipo']] ?? null;
                if ($f !== null && ($l['tipo'] === 'pj' || $l['era_socio'] === 'sim')) { $frases[$f . ' (' . $l['ano'] . ')'] = true; }
            }
            return ['publico' => array_keys($frases)];
        }
        $indicios = [];
        $semIndicio = self::ehAdministracaoPublica($natureza) || self::ehConsorcio($natureza, $nome);
        if (!$semIndicio) {
            $inicios = array_values(array_filter(array_map([self::class, 'dataInicioContrato'], $contratos)));
            foreach ($linhas as $l) {
                $cargo = mb_strtoupper((string)$l['candidato_cargo']);
                if ($l['tipo'] !== 'candidato' || (int)$l['eleito'] !== 1 || $l['era_socio'] !== 'sim' || !isset(self::CARGOS_ART54[$cargo])) { continue; }
                $de = ($l['ano'] + 1) . '-02-01';
                $ate = ($l['ano'] + self::CARGOS_ART54[$cargo] + 1) . '-01-31';
                $n = count(array_filter($inicios, static fn($d) => $d >= $de && $d <= $ate));
                if ($n > 0) {
                    $indicios[] = ['codigo' => 'D', 'ano' => (int)$l['ano'], 'texto' => 'Parlamentar eleito em ' . $l['ano'] . ' (' . mb_strtolower($cargo) . ') consta como sócio; a empresa tem '
                        . ($n === 1 ? '1 contrato iniciado' : $n . ' contratos iniciados') . ' no mandato. Constituição, art. 54: indício a verificar (exceção: contrato de cláusulas uniformes).',
                        'grafo' => ['candidato' => (string)($l['candidato_nome'] !== '' && $l['candidato_nome'] !== null ? $l['candidato_nome'] : $l['doador_nome']), 'cargo' => mb_strtolower($cargo), 'ano' => (int)$l['ano'],
                            'doadores' => [(string)$l['doador_nome']], 'pj' => false, 'valor' => (float)$l['valor'], 'orgaos' => [], 'pastas' => [], 'proprio' => true]];
                }
            }
        }
        $sobrenome = static function (string $nome): string {
            $t = array_values(array_filter(explode(' ', self::nomePessoa($nome)), static fn($p) => $p !== '' && !in_array($p, ['junior', 'jr', 'filho', 'neto', 'sobrinho'], true)));
            return $t ? $t[array_key_last($t)] : '';
        };
        $blocos = [];
        foreach ($linhas as $l) {
            if ($l['tipo'] === 'socio' && $l['era_socio'] === 'sim' && (string)$l['candidato_nome'] !== '') { $blocos[$l['ano'] . '|' . $l['candidato_nome']][] = $l; }
        }
        foreach ($blocos as $g) {
            $pessoas = [];
            $nomesDoadores = [];
            $total = 0.0;
            foreach ($g as $l) { $pessoas[$l['doador_nome'] . '|' . $l['cpf_mascarado']] = $sobrenome((string)$l['doador_nome']); $nomesDoadores[(string)$l['doador_nome']] = true; $total += (float)$l['valor']; }
            if (count($pessoas) < 2) { continue; }
            $sobs = array_filter(array_values($pessoas));
            $familia = ($sobs ? max(array_count_values($sobs)) : 0) >= 2 || in_array($sobrenome((string)$g[0]['candidato_nome']), $sobs, true);
            $indicios[] = ['codigo' => 'B', 'ano' => (int)$g[0]['ano'], 'texto' => count($pessoas) . ' sócios doaram ao mesmo candidato (' . $g[0]['candidato_nome'] . ', ' . mb_strtolower((string)$g[0]['candidato_cargo']) . ', ' . $g[0]['ano']
                . '), total R$ ' . number_format($total, 2, ',', '.') . ($familia ? ' — mesmo sobrenome: pode ser família' : ''),
                'grafo' => ['candidato' => (string)$g[0]['candidato_nome'], 'cargo' => mb_strtolower((string)$g[0]['candidato_cargo']), 'ano' => (int)$g[0]['ano'],
                    'doadores' => array_keys($nomesDoadores), 'pj' => false, 'valor' => $total, 'orgaos' => [], 'pastas' => []]];
        }
        if (!$semIndicio) { array_push($indicios, ...self::indicioA($linhas, $contratos, $raiz)); }
        usort($indicios, static fn($a, $b) => [$b['ano'], $a['codigo'], $a['texto']] <=> [$a['ano'], $b['codigo'], $b['texto']]);
        return ['doacoes' => $linhas, 'indicios' => $indicios];
    }

    /** @var array<string, list<array{pasta: string, de: string, ate: string}>>|null titular (nomePessoa) => períodos em cada pasta; lido uma vez por processo. */
    private static ?array $titularesPasta = null;

    /**
     * Indício A de doacoes(): doação (pj ou sócio que já era sócio) a candidato eleito + contrato iniciado no mandato, que seja o primeiro da
     * empresa com o órgão depois da doação ou contratação direta no SIGA. Um indício por (ano, candidato). Para verificação: doação não prova favorecimento.
     * @return list<array{codigo: string, ano: int, texto: string, grafo: array}>
     */
    private static function indicioA(array $linhas, array $contratos, string $raiz): array
    {
        $cts = [];
        foreach ($contratos as $c) { if (($ini = self::dataInicioContrato($c)) !== null) { $cts[] = [$ini, $c]; } }
        $grupos = [];
        foreach ($linhas as $l) {
            if ((int)$l['eleito'] !== 1 || (string)$l['candidato_nome'] === '' || !($l['tipo'] === 'pj' || ($l['tipo'] === 'socio' && $l['era_socio'] === 'sim'))) { continue; }
            $g = &$grupos[$l['ano'] . '|' . $l['candidato_nome'] . '|' . $l['candidato_cargo']];
            $g ??= ['ano' => (int)$l['ano'], 'cand' => $l['candidato_nome'], 'cargo' => mb_strtoupper((string)$l['candidato_cargo']), 'data' => null, 'pessoas' => [], 'nomes' => [], 'pj' => false, 'total' => 0.0];
            if ($l['data'] !== null && ($g['data'] === null || $l['data'] < $g['data'])) { $g['data'] = $l['data']; }
            if ($l['tipo'] === 'pj') { $g['pj'] = true; } else { $g['pessoas'][$l['doador_nome'] . '|' . $l['cpf_mascarado']] = true; $g['nomes'][(string)$l['doador_nome']] = true; }
            $g['total'] += (float)$l['valor'];
            unset($g);
        }
        if (!$cts || !$grupos) { return []; }
        $mand = [];   // [grupo, de, ate, pastas: null = Executivo todo, [] = só a pasta do titular]
        foreach ($grupos as $g) {
            $a = $g['ano'];
            if (in_array($g['cargo'], ['GOVERNADOR', 'VICE-GOVERNADOR'], true)) { $mand[] = [$g, ...self::mandatoGovernador($a), null]; }
            elseif (isset(self::CARGOS_ART54[$g['cargo']])) { $mand[] = [$g, ($a + 1) . '-02-01', ($a + self::CARGOS_ART54[$g['cargo']] + 1) . '-01-31', []]; }
        }
        if (self::$titularesPasta === null && array_filter($mand, static fn($m) => $m[3] === [])) {
            self::$titularesPasta = [];
            try {
                // ponytail: período = MIN..MAX(data_pub) por (titular, pasta); lacunas ficam unidas. Separar por mês sem capa se der falso positivo.
                foreach (Banco::todos('SELECT titular, pasta, MIN(data_pub) de, MAX(data_pub) ate FROM pasta_titular GROUP BY titular, pasta') as $t) {
                    self::$titularesPasta[self::nomePessoa((string)$t['titular'])][] = ['pasta' => $t['pasta'], 'de' => $t['de'], 'ate' => $t['ate']];
                }
            } catch (Throwable $e) { self::$titularesPasta = []; }   // migração 014 ausente: nenhum A parlamentar
        }
        // Contratos na janela (para parlamentar, com a pasta no período do titular), antes do filtro "primeiro com o órgão ou direta".
        $cand = [];
        foreach ($mand as [$g, $de, $ate, $pastas]) {
            $ctr = [];
            $nomes = [];
            if ($pastas === null) {
                foreach ($cts as [$ini, $c]) { if ($ini >= $de && $ini <= $ate) { $ctr[] = [$ini, $c]; } }
            } else {
                foreach (self::$titularesPasta[self::nomePessoa((string)$g['cand'])] ?? [] as $p) {
                    foreach ($cts as [$ini, $c]) {
                        if ($ini >= max($de, $p['de']) && $ini <= min($ate, $p['ate']) && self::mesmoOrgao($p['pasta'], [(string)$c['entidade']])) { $ctr[$c['chave'] ?? count($ctr)] = [$ini, $c]; $nomes[$p['pasta']] = true; }
                    }
                }
            }
            if ($ctr) { $cand[] = [$g, $ctr, array_keys($nomes)]; }
        }
        if (!$cand) { return []; }
        // Contratação direta (SIGA): uma consulta para todos os processos candidatos.
        $digitos = static fn(array $c): string => preg_replace('/\D/', '', (string)($c['processo'] ?? ''));
        $procs = [];
        foreach ($cand as [, $ctr]) { foreach ($ctr as [, $c]) { if (($d = $digitos($c)) !== '') { $procs[$d] = true; } } }
        $diretos = [];
        if ($procs) {
            try {
                $q = array_map('strval', array_keys($procs));
                foreach (Banco::todos('SELECT DISTINCT processo_digitos p, tipo_aquisicao, emergencial FROM siga_contrato WHERE LEFT(cnpj, 8) = ? AND processo_digitos IN (' . implode(',', array_fill(0, count($q), '?')) . ')', array_merge([$raiz], $q)) as $s) {
                    if ($s['emergencial'] === 'S' || preg_match('/dispensa|inexigibilidade/', self::semAcento((string)$s['tipo_aquisicao']))) { $diretos[(string)$s['p']] = true; }
                }
            } catch (Throwable $e) { $diretos = []; }
        }
        $saida = [];
        foreach ($cand as [$g, $ctr, $pastas]) {
            $dataDoacao = $g['data'] ?? ($g['ano'] . '-10-01');
            $primeiros = $diretas = $conta = 0;
            $orgaosA = [];
            foreach ($ctr as [, $c]) {
                // (a) nenhum contrato da raiz com a mesma entidade começou antes da doação; ou (b) contratação direta no SIGA.
                $primeiro = !array_filter($cts, static fn($o) => $o[1]['entidade'] === $c['entidade'] && $o[0] < $dataDoacao);
                $direta = ($d = $digitos($c)) !== '' && isset($diretos[$d]);
                if ($primeiro || $direta) { $orgaosA[(string)$c['entidade']] = true; $conta++; $primeiros += $primeiro ? 1 : 0; $diretas += $direta ? 1 : 0; }
            }
            if ($conta === 0) { continue; }
            $n = count($g['pessoas']);
            $socios = $n === 1 ? '1 sócio' : $n . ' sócios';
            $quem = $g['pj'] ? 'a empresa doou' . ($n ? ' e ' . $socios : '') : $socios;
            $saida[] = ['codigo' => 'A', 'ano' => $g['ano'], 'texto' => 'Doação a candidato eleito em ' . $g['ano'] . ' (' . $g['cand'] . ', ' . mb_strtolower($g['cargo']) . '): ' . $quem . ', total R$ ' . number_format($g['total'], 2, ',', '.')
                . '; a empresa tem ' . ($conta === 1 ? '1 contrato iniciado' : $conta . ' contratos iniciados') . ' no mandato com ' . ($pastas ? 'a pasta que ele chefiou (' . implode(', ', $pastas) . ')' : 'o Executivo')
                . ' (' . $primeiros . ($primeiros === 1 ? ' primeiro' : ' primeiros') . ' com o órgão depois da doação, ' . $diretas . ' por contratação direta). Indício a verificar: doação não prova favorecimento.',
                'grafo' => ['candidato' => (string)$g['cand'], 'cargo' => mb_strtolower($g['cargo']), 'ano' => $g['ano'], 'doadores' => array_keys($g['nomes']), 'pj' => $g['pj'],
                    'valor' => $g['total'], 'orgaos' => array_keys($orgaosA), 'pastas' => array_values($pastas)]];
        }
        return $saida;
    }

    /** Quantas edições mensais da Receita aparecem em empresa_evento (0 se a tabela não existe). */
    public static function edicoesComparadas(): int
    {
        try { return (int)Banco::valor('SELECT COUNT(DISTINCT edicao) FROM empresa_evento'); } catch (Throwable $e) { return 0; }
    }

    /**
     * Coincidências de datas na linha do tempo (saída de linhaDoTempo), só para a área restrita e FORA do score: sócio que entra até
     * 180 dias antes do primeiro contrato; abertura ou situação que passou a Ativa até 365 dias antes do primeiro contrato; entrada ou
     * saída de sócio até 180 dias depois do início de uma sanção. Ente público (natureza 1xxx): nenhuma. É coincidência de datas, não prova.
     * @return list<array{texto: string, data: string}>
     */
    public static function coincidenciasTempo(array $linha, ?string $natureza): array
    {
        if (self::ehAdministracaoPublica($natureza)) { return []; }
        $dias = static function (string $de, string $ate): int {
            return (int)(new DateTimeImmutable(substr($de, 0, 10)))->diff(new DateTimeImmutable(substr($ate, 0, 10)))->format('%r%a');
        };
        $n = static fn(int $d): string => $d . ($d === 1 ? ' dia' : ' dias');
        $contratos = array_filter(array_column(array_filter($linha, static fn($i) => $i['tipo'] === 'contrato'), 'data'));
        $achados = [];
        if ($contratos) {
            $primeiro = min($contratos);
            foreach ($linha as $i) {
                if (!$i['data']) { continue; }
                $d = $dias($i['data'], $primeiro);   // dias entre o evento e o primeiro contrato (>= 0: o evento veio antes)
                if ($i['tipo'] === 'socio_entrada' && $d >= 0 && $d <= 180) {
                    $achados[] = ['texto' => 'Sócio entrou ' . $n($d) . ' antes do primeiro contrato com o Estado (coincidência de datas, a verificar)', 'data' => $i['data']];
                } elseif ($i['tipo'] === 'abertura' && $d >= 0 && $d <= 365) {
                    $achados[] = ['texto' => 'Empresa aberta ' . $n($d) . ' antes do primeiro contrato com o Estado (coincidência de datas, a verificar)', 'data' => $i['data']];
                } elseif ($i['tipo'] === 'situacao' && ($i['para'] ?? '') === 'Ativa' && $d >= 0 && $d <= 365) {
                    $achados[] = ['texto' => 'Situação passou a Ativa ' . $n($d) . ' antes do primeiro contrato com o Estado (coincidência de datas, a verificar)', 'data' => $i['data']];
                }
            }
        }
        foreach ($linha as $s) {
            if ($s['tipo'] !== 'sancao' || !$s['data']) { continue; }
            foreach ($linha as $i) {
                if (!in_array($i['tipo'], ['socio_entrada', 'socio_saida'], true) || !$i['data']) { continue; }
                $d = $dias($s['data'], $i['data']);
                if ($d >= 0 && $d <= 180) {
                    $achados[] = ['texto' => ($i['tipo'] === 'socio_entrada' ? 'Sócio entrou ' : 'Sócio saiu ') . $n($d) . ' depois do início de uma sanção (coincidência de datas, a verificar)', 'data' => $i['data']];
                }
            }
        }
        usort($achados, static fn($x, $y) => $x['data'] <=> $y['data']);
        return $achados;
    }

    /** Barras de vigência: começo lido (início, assinatura ou primeira publicação) até o fim lido. Sem fim, fora do gráfico. */
    public static function gantt(array $contratos): array
    {
        $barras = [];
        foreach ($contratos as $c) {
            if (!$c['fim']) { continue; }
            $primeira = $c['historico'][array_key_last($c['historico'])];
            $inicio = $c['vigencia']['inicio'] ?? null ?: ($primeira['inicio'] ?: ($primeira['assinatura'] ?: $primeira['data_pub']));
            if ($inicio > $c['fim']) { $inicio = $c['fim']; }
            $barras[] = ['rotulo' => ($c['tipo'] === 'ata' ? 'Ata ' : 'Contrato ') . ($c['numero'] ?: 's/ nº'), 'inicio' => $inicio,
                'fim' => $c['fim'], 'situacao' => $c['situacao'], 'aditivos' => count($c['historico']) - 1,
                'entidade' => $c['entidade'], 'ato_id' => $c['ultimo']['ato_id']];
        }
        usort($barras, static fn($x, $y) => [$x['inicio'], $x['fim']] <=> [$y['inicio'], $y['fim']]);
        return $barras;
    }
}
