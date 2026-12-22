<?php

declare(strict_types=1);

/**
 * As consultas da área interna.
 *
 * Nada daqui é gravado em tabela: os painéis perguntam ao acervo na hora, pelo
 * índice de texto. Assim não existe coluna "ação dos 100 Dias" que uma consulta
 * pública pudesse deixar escapar. A exceção é `ato_prazo`, e ela não é interna —
 * é o extrato publicado no Diário, lido pelo `tools/doerj_prazos.py`.
 */
final class Interno
{
    /** Quantos dias antes do fim um prazo passa a pedir atenção. */
    public const ALERTA_DIAS = 90;

    /** A SECTI ou uma das sete vinculadas do art. 51, como aparecem nas partes de um extrato. */
    private const PARTE_DO_SISTEMA = '/\b(faperj|uerj|uenf|cecierj|faetec|fatec|funcierj)\b'
        . '|carlos chagas filho|universidade do estado do rio de janeiro|norte fluminense'
        . '|educa[cç][aã]o superior a dist[aâ]ncia|apoio [aà] escola t[eé]cnica'
        . '|secretaria de estado de ci[eê]ncia/iu';

    /** @return array{cem_dias: array, regimento: array} */
    public static function config(): array
    {
        static $c = null;
        if ($c === null) {
            $arquivo = RAIZ . '/config/interno.php';
            $c = is_file($arquivo) ? require $arquivo : [];
            $c += ['cem_dias' => [], 'regimento' => []];
        }
        return $c;
    }

    /** Leituras de arquivo de cache feitas neste processo (a prova confere que o memo de Empresas não relê o arquivo). */
    public static int $leituras = 0;

    /** Só para a prova: deixa o processo CLI receber o cache velho durante o marcador, como um pedido web. */
    public static bool $velhoNoCli = false;

    /** O cache de um arquivo, ou null se não existe ou não decodifica. */
    /** O valor já em cache, ou null: nunca calcula nem grava (para quem só quer aproveitar o que a área interna já calculou). */
    public static function doCache(string $nome): mixed
    {
        $pasta = is_dir(dirname(RAIZ) . '/doerj-var') ? dirname(RAIZ) . '/doerj-var/cache' : sys_get_temp_dir() . '/doerj-cache';
        $lido = self::lerCache($pasta . '/interno-' . preg_replace('/[^a-z0-9-]/', '', $nome) . '-' . sha1((string) Acervo::ultimaEdicao()) . '.json');
        return $lido['v'] ?? null;
    }

    private static function lerCache(string $arquivo): ?array
    {
        if (!is_file($arquivo)) { return null; }
        self::$leituras++;
        $lido = json_decode((string) file_get_contents($arquivo), true);
        return is_array($lido) ? $lido : null;
    }

    /**
     * Cache da área interna, válido até entrar edição nova no acervo (a chave leva a última edição carregada).
     * As buscas de texto do 100 Dias e do Regimento varriam as 880 mil matérias a cada visita: 34 s e 67 s em
     * 25/11/2026. O cron recalcula depois de cada carga (tools/aquecer_interno.php); $forcar refaz na hora.
     * Fica em doerj-var/cache, pasta 0700 fora da web; só números e listas de matérias públicas, nada pessoal.
     * $familia: o começo de nome comum às versões do mesmo cálculo (ex.: 'prazos-todas' para 'prazos-todas-20261207-ab12'),
     * para a gravação apagar as versões antigas; sem ela, só sai o arquivo de nome igual de outra edição (auditoria de 07/12/2026).
     *
     * Janela fria depois da carga (18/12/2026): a carga das 09:15 muda a chave de todos os caches e o aquecimento só termina ~10:05; nesse
     * intervalo cada visitante recalculava na hora. Enquanto o cron mantém o marcador `<pasta>/aquecendo` (com menos de 3 h), um cache
     * que ainda não existe devolve o valor da versão mais recente da família (sem calcular nem gravar). $aceitaVelho = false recusa isso
     * (Prazos: o prazo do dia não pode vir de ontem). Quem vai calcular pega a trava `<arquivo>.lock`, e confere de novo se outro pedido
     * calculou enquanto esperava.
     */
    public static function emCache(string $nome, callable $calcular, bool $forcar = false, string $familia = '', bool $aceitaVelho = true): mixed
    {
        $pasta = is_dir(dirname(RAIZ) . '/doerj-var') ? dirname(RAIZ) . '/doerj-var/cache' : sys_get_temp_dir() . '/doerj-cache';
        $arquivo = $pasta . '/interno-' . preg_replace('/[^a-z0-9-]/', '', $nome) . '-' . sha1((string) Acervo::ultimaEdicao()) . '.json';
        $prefixo = preg_replace('/[^a-z0-9-]/', '', $familia !== '' ? $familia : $nome);
        // Depois do prefixo, só segmentos de dígitos hexadecimais (versão, data, edição): 'riscos' não apaga 'riscos-contratos'.
        $daFamilia = static fn (string $f): bool => (bool) preg_match('/^interno-' . preg_quote($prefixo, '/') . '(-[0-9a-f]+)+\.json$/', basename($f));
        if (!$forcar && ($lido = self::lerCache($arquivo)) !== null) {
            return $lido['v'];
        }
        $marcador = $pasta . '/aquecendo';
        // Só pedido web recebe o cache velho: o cron e o aquecimento (CLI) calculam sempre, para nenhum cache novo ser montado sobre um velho.
        if (!$forcar && $aceitaVelho && (PHP_SAPI !== 'cli' || self::$velhoNoCli) && is_file($marcador) && time() - (int) @filemtime($marcador) < 10800) {
            $velho = null;
            $mais = -1;
            foreach (glob($pasta . '/interno-' . $prefixo . '-*.json') ?: [] as $f) {
                if ($daFamilia($f) && ($t = (int) @filemtime($f)) > $mais) { $mais = $t; $velho = $f; }
            }
            if ($velho !== null && ($lido = self::lerCache($velho)) !== null) {
                return $lido['v'];
            }
        }
        $dirOk = is_dir($pasta) || @mkdir($pasta, 0700, true);
        $trava = $dirOk ? @fopen($arquivo . '.lock', 'c') : false;
        if ($trava && !flock($trava, LOCK_EX)) { fclose($trava); $trava = false; }
        try {
            if ($trava && !$forcar && ($lido = self::lerCache($arquivo)) !== null) {
                return $lido['v'];   // outro pedido calculou enquanto esperávamos a trava
            }
            $valor = $calcular();
            if ($dirOk) {
                foreach (glob($pasta . '/interno-' . $prefixo . '-*.json') ?: [] as $velho) {
                    if ($velho !== $arquivo && $daFamilia($velho)) { @unlink($velho); }
                }
                @file_put_contents($arquivo, json_encode(['v' => $valor]), LOCK_EX);
            }
            return $valor;
        } finally {
            if ($trava) { flock($trava, LOCK_UN); fclose($trava); @unlink($arquivo . '.lock'); }
        }
    }

    /** As contagens de um painel (100 Dias ou Regimento), do cache. */
    public static function contarEmCache(string $painel, array $itens, bool $forcar = false): array
    {
        return self::emCache('contar-' . $painel . '-' . substr(sha1(json_encode($itens)), 0, 10), static fn () => self::contar($itens), $forcar);
    }

    /** As matérias de um item, do cache. */
    public static function materiasEmCache(string $painel, array $item, bool $forcar = false): array
    {
        unset($item['n']);   // a página passa o item já contado; o cron, não: a chave tem de ser a mesma
        return self::emCache('materias-' . $painel . '-' . substr(sha1(json_encode($item)), 0, 16), static fn () => self::materias($item), $forcar);
    }

    /** O mesmo filtro nos dois lugares que usam uma expressão. */
    private static function onde(array $item): string
    {
        return 'MATCH(c.texto) AGAINST (:expr IN BOOLEAN MODE)'
            . (!empty($item['so_cti']) ? ' AND a.e_cti = 1' : '');
    }

    /**
     * Quantas matérias o índice acha para cada item.
     *
     * @return array<int,array<string,mixed>> os itens, cada um com `n`
     */
    public static function contar(array $itens): array
    {
        foreach ($itens as $k => $item) {
            $itens[$k]['n'] = (int) Banco::valor(
                'SELECT COUNT(*) FROM ato_corpo c JOIN atos a ON a.id = c.ato_id WHERE '
                . self::onde($item),
                ['expr' => $item['expr']]
            );
        }
        return $itens;
    }

    /** @return array<int,array<string,mixed>> as matérias de um item, as mais novas primeiro */
    public static function materias(array $item, int $limite = 60): array
    {
        return Banco::todos(
            'SELECT a.id, a.data_pub, a.tipo, a.numero, a.rotulo, a.orgao, a.ementa,'
            . ' LEFT(c.texto, 700) AS inicio'
            . ' FROM ato_corpo c JOIN atos a ON a.id = c.ato_id WHERE ' . self::onde($item)
            . ' ORDER BY a.data_pub DESC, a.id LIMIT ' . max(1, min(200, $limite)),
            ['expr' => $item['expr']]
        );
    }

    /**
     * Os instrumentos que vencem numa janela, do que acaba antes ao que acaba
     * depois.
     *
     * UM POR PROCESSO. O mesmo contrato aparece no extrato original e em cada
     * termo aditivo, e cada um traz a sua data de fim. Vale a do extrato mais
     * recente — é o aditivo que prorrogou. Sem isto, o contrato de 2024
     * prorrogado em 2026 apareceria duas vezes, uma delas vencida.
     *
     * O limite é que dois instrumentos distintos no mesmo processo viram um.
     * É raro no acervo — convênio costuma ter processo próprio —, e está dito na
     * tela.
     *
     * @param string $recorte a chave de uma entidade de `Acervo::ENTIDADES` (só ela), 'sistema' (a SECTI e todas
     *        as vinculadas) ou 'cti' (todo o recorte de CT&I)
     * @return array<int,array<string,mixed>>
     */
    public static function prazos(string $desde, string $ate, string $recorte): array
    {
        $so_uma = isset(Acervo::ENTIDADES[$recorte]) && $recorte !== 'varias';
        $sistema = $recorte !== 'cti';
        [$umaSql, $umaPar] = $so_uma ? Acervo::ondeEntidade($recorte) : ['', []];
        $quem = $recorte === 'cti'
            ? '(a.entidade_sistema IS NOT NULL OR a.e_cti = 1)'
            : ($so_uma ? $umaSql : 'a.entidade_sistema IS NOT NULL');
        // Páginas genéricas (04/12/2026): 'governo' = sem filtro de órgão; 'pasta:slug' = as grafias da pasta (Empresas::ondePasta).
        // A regra "a SECTI é parte" só vale para a matéria classificada como da SECTI; a das demais pastas passa inteira.
        $governo = $recorte === 'governo' || str_starts_with($recorte, 'pasta:');
        if ($recorte === 'governo') {
            [$quem, $umaPar] = ['1 = 1', []];
        } elseif ($governo) {
            [$quem, $umaPar] = Empresas::ondePasta(substr($recorte, 6));
        }
        // Traz também o que venceu antes da janela, para saber se um processo
        // foi prorrogado para dentro dela ou para fora.
        $linhas = Banco::todos(
            'SELECT p.*, a.data_pub, a.entidade_sistema, a.orgao, a.unidade'
            . ' FROM ato_prazo p JOIN atos a ON a.id = p.ato_id'
            . ' WHERE ' . $quem
            . ' ORDER BY a.data_pub DESC, p.ato_id, p.ordem',
            $umaPar
        );

        $vistos = [];
        $saida = [];
        $candidatos = [];
        foreach ($linhas as $l) {
            // Compromisso da SECTI é aquele em que a SECTI ou uma vinculada é
            // PARTE. Matéria que só cita uma vinculada no texto trazia contrato
            // da Polícia Militar e estágio da Procuradoria — 144 de 1.293. Se o
            // extrato não lista as partes (há os que escrevem "CONTRATANTE"),
            // vale quem publicou.
            $daSecti = $sistema && (!$governo || $l['entidade_sistema'] !== null);
            if ($daSecti && $l['partes'] && !preg_match(self::PARTE_DO_SISTEMA, $l['partes'])) {
                continue;
            }
            // Termo de estágio: por lei a escola do estudante assina junto, e a
            // UERJ aparecia como parte do estágio que a Fazenda concede. Aqui
            // conta só quem concede, que é a primeira parte. O convênio de
            // estágio da UENF com uma empresa continua, porque ali a UENF vem
            // primeiro.
            if ($daSecti
                && preg_match('/est[aá]gi/iu', ($l['instrumento'] ?? '') . ' ' . ($l['objeto'] ?? ''))) {
                $primeira = preg_split('/,?\s+e\s+(?:a|o)\s+|,\s+(?:a|o)\s+estudante/iu', (string) $l['partes'], 2)[0];
                if (!preg_match(self::PARTE_DO_SISTEMA, $primeira)) {
                    continue;
                }
            }
            $candidatos[] = $l;
        }
        // O último instrumento de cada processo. A9 (17/12/2026): no processo com 2+ fornecedores (ata de registro de preço), o último
        // de cada fornecedor; o instrumento sem fornecedor identificado vale para os que ainda não têm um mais novo. Só os processos
        // com algum prazo na janela consultam o fornecedor.
        $chaveDe = static fn (array $l): string => $l['processo'] ? 'p:' . strtoupper(preg_replace('/\W/', '', $l['processo'])) : 'i:' . $l['id'];
        $naJanela = [];
        foreach ($candidatos as $l) {
            if ($l['processo'] && $l['fim'] >= $desde && $l['fim'] <= $ate) { $naJanela[$chaveDe($l)] = true; }
        }
        $forn = self::fornecedores(array_values(array_unique(array_map(static fn ($l) => $l['ato_id'],
            array_filter($candidatos, static fn ($l) => isset($naJanela[$chaveDe($l)]))))));
        $raizes = [];
        foreach ($candidatos as $l) {
            if (isset($forn[$l['ato_id'] . '|' . $l['ordem']])) { $raizes[$chaveDe($l)][$forn[$l['ato_id'] . '|' . $l['ordem']]] = true; }
        }
        foreach ($candidatos as $l) {
            $chave = $chaveDe($l);
            if (count($raizes[$chave] ?? []) < 2) {
                $abertos = isset($vistos[$chave]) ? [] : [''];
            } else {
                $r = $forn[$l['ato_id'] . '|' . $l['ordem']] ?? null;
                $abertos = array_filter($r !== null ? [$r] : array_keys($raizes[$chave]), static fn ($x) => !isset($vistos[$chave . '#' . $x]));
            }
            if (!$abertos) {
                continue;
            }
            foreach ($abertos as $x) { $vistos[$x === '' ? $chave : $chave . '#' . $x] = true; }
            if ($l['fim'] >= $desde && $l['fim'] <= $ate) {
                $saida[] = $l;
            }
        }
        usort($saida, static fn ($x, $y) => [$x['fim'], $x['id']] <=> [$y['fim'], $y['id']]);
        return $saida;
    }

    /**
     * Fornecedor de cada instrumento dos atos: ato_id|ordem => raiz do CNPJ. A mesma consulta de Contratacoes::fornecedoresDosInstrumentos,
     * repetida aqui porque Interno::prazos roda também onde Contratacoes ainda não foi carregado (aquecimento dos Ofícios).
     */
    private static function fornecedores(array $atos): array
    {
        $forn = [];
        foreach (array_chunk($atos, 500) as $parte) {
            foreach (Banco::todos('SELECT e.ato_id, e.ordem, LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz FROM contratacao_empresa e'
                . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
                . " WHERE e.fonte = 'instrumento' AND e.ato_id IN (" . implode(',', array_fill(0, count($parte), '?')) . ')', $parte) as $e) {
                if ($e['raiz'] !== null) { $forn[$e['ato_id'] . '|' . $e['ordem']] = (string) $e['raiz']; }
            }
        }
        return $forn;
    }

    /**
     * A faixa de urgência de um prazo, contada de hoje.
     *
     * @return 'vencido'|'alerta'|'ano'|'depois'
     */
    public static function faixa(string $fim, DateTimeImmutable $hoje): string
    {
        $dias = (int) $hoje->diff(new DateTimeImmutable($fim))->format('%r%a');
        return match (true) {
            $dias < 0 => 'vencido',
            $dias <= self::ALERTA_DIAS => 'alerta',
            $dias <= 365 => 'ano',
            default => 'depois',
        };
    }
}
