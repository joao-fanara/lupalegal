<?php

declare(strict_types=1);

/**
 * Consulta de tomada de contas no acervo do Diário Oficial (/painel/tomada-de-contas).
 *
 * Tomada de contas é o procedimento administrativo que apura responsabilidade quando a
 * prestação de contas é omitida ou reprovada sem regularização, ou quando há irregularidade
 * que cause (ou possa causar) dano ao erário. No DOERJ ela aparece sobretudo como:
 *
 *   - instauração de tomada de contas (a abertura do procedimento, inclusive o TITC da UERJ);
 *   - tomada de contas especial (instaurada quando a prestação de contas é omitida ou reprovada);
 *   - formação/redesignação da comissão permanente de tomada de contas;
 *   - revogação ou alteração de tomadas já instauradas;
 *   - avisos em que a comissão notifica um responsável.
 *
 * A busca é pelo índice de texto completo (a mesma peneira de `Acervo::TAC_BUSCA`), com as duas
 * formas — singular e plural —, porque o Diário escreve "tomada de contas" e "tomadas de contas".
 * A classificação por categoria é AUTOMÁTICA e heurística (a partir do começo do texto de cada
 * matéria); a tela a marca como tal e mostra sempre o trecho da menção, para a pessoa conferir.
 * O total de matérias que citam o termo é pequeno (centenas), então a consulta lê todas as linhas
 * de uma vez e filtra/pagina em PHP — o que mantém o filtro de categoria correto e a página leve.
 *
 * Requer Empresas.php carregado (usa Empresas::semAcento).
 */
final class TomadasContas
{
    /** Frases buscadas no índice de texto completo, em modo booleano (singular e plural). */
    public const BUSCA = '"tomada de contas" "tomadas de contas"';

    /** CNPJ no texto, com ou sem pontos/barras/traço (mesma forma de tools/doerj_contratacoes.py, `_CNPJ`). */
    private const CNPJ_RE = '/(?<!\d)(\d{2})\.?(\d{3})\.?(\d{3})\s?\/?\s?(\d{4})\s?-?\s?(\d{2})(?!\d)/u';

    /** Rótulos curtos do nó no grafo, por categoria. */
    public const NO_GRAFO = [
        'especial'    => 'Tomada especial',
        'instauracao' => 'Tomada de contas',
        'comissao'    => 'Comissão de TC',
        'revogacao'   => 'Revogação de TC',
        'aviso'       => 'Aviso de TC',
        'contexto'    => 'Menciona TC',
    ];

    public const POR_PAGINA = 30;

    /** As categorias, na ordem em que a tela as mostra. A ordem não é a da classificação. */
    public const CATEGORIAS = [
        'especial'    => 'Tomada de contas especial',
        'instauracao' => 'Instauração',
        'comissao'    => 'Comissão',
        'revogacao'   => 'Revogação ou alteração',
        'aviso'       => 'Aviso ou notificação',
        'contexto'    => 'Menção de competência (contexto)',
    ];

    /**
     * Classifica uma matéria pelo seu texto (ou pelo começo dele), por regras heurísticas e
     * em ordem de especificidade. A tela marca o resultado como classificação automática.
     */
    public static function classificar(string $texto): string
    {
        $t = Empresas::semAcento($texto);
        // 1. Especial: a espécie própria, instaurada quando a prestação de contas é omitida ou reprovada.
        if (preg_match('/tomadas?\s+de\s+contas\s+especia(?:l|is)/u', $t)) {
            return 'especial';
        }
        // 2. Aviso/notificação: a comissão chama ou intima um responsável; não abre, forma nem fecha.
        if (preg_match('/\baviso\b/u', $t) && preg_match('/notific|intim|convoc/u', $t)) {
            return 'aviso';
        }
        // 3. Revogação ou alteração: desfaz ou muda um ato anterior de tomada de contas. O "revoga"
        //    tem de mirar uma resolução/portaria/tomada, e não o fecho-padrão "revogadas as disposições".
        if (preg_match('/revog(?:ar|a|ada|ado|ou)?\s+(?:a\s+|o\s+)?(?:resoluc|portar|tomada|deliberac)/u', $t)) {
            return 'revogacao';
        }
        if (preg_match('/alter(?:ar|a|ada|ado|ou)?\s+(?:a\s+|o\s+)?(?:resoluc|portar|tomada|deliberac)/u', $t)) {
            return 'revogacao';
        }
        // 4. Comissão: forma, constitui ou reorganiza a comissão (a estrutura, não um processo específico).
        //    "designa comissão" fica de fora de propósito: é o que uma instauração faz, e a instauração
        //    é a categoria correta para ela.
        if (preg_match('/(formacao|constitui|redesign|recompos|compor)\w*\s+/u', $t) && preg_match('/\bcomissao\b/u', $t)) {
            return 'comissao';
        }
        // 5. Contexto: menção de competência dentro de norma de outro assunto. Vem antes da instauração
        //    porque o Decreto do TED, por exemplo, manda "instaurar tomada de contas quando cabível" sem
        //    ser, ele próprio, uma instauração.
        if (preg_match('/descentraliz|regimento interno|suprimento de fundos|eliminacao de documentos|concurso publico|minuta-padrao|estrutura organizacional|tabela de temporalidade|plano anual de auditoria/u', $t)) {
            return 'contexto';
        }
        // 6. Instauração: abre uma tomada de contas (inclusive o TITC da auditoria geral da UERJ).
        if (preg_match('/\binstaur/u', $t)) {
            return 'instauracao';
        }
        return 'contexto';
    }

    /**
     * O trecho da matéria ao redor da primeira menção a "tomada de contas", com quebras de linha
     * achatadas, para a lista mostrar por que a matéria está ali. Sem menção no trecho lido, cai no
     * começo do texto.
     */
    public static function trecho(string $texto): string
    {
        $limite = 340;
        $recorte = static fn (int $inicio, int $tam): string => trim((string) preg_replace('/\s+/u', ' ', mb_substr($texto, $inicio, $tam)));
        if (preg_match('/tomadas?\s+de\s+contas/iu', $texto, $m, PREG_OFFSET_CAPTURE)) {
            $pos = mb_strlen(substr($texto, 0, (int) $m[0][1]));   // o preg_match conta bytes; o recorte abaixo, caracteres
            $inicio = max(0, $pos - 60);
            $t = $recorte($inicio, $limite);
            return ($inicio > 0 ? '…' : '') . $t . (mb_strlen($texto) > $inicio + $limite ? '…' : '');
        }
        return $recorte(0, $limite) . (mb_strlen($texto) > $limite ? '…' : '');
    }

    /**
     * Cabeçalho de página ou de seção que o extrator leu como órgão nas edições antigas (2008–2010):
     * "D.O. 23 Ano XXXVI…", "19 D.O. Ano…", "DIÁRIO OFICIAL…", "ATOS DO PODER EXECUTIVO",
     * "Atos do Governador", "Atos do Interventor", "do Estado do Rio…". Não é pasta e não vai ao filtro
     * nem ao rótulo da matéria — o mesmo critério de `Acervo::orgaos`, mais os cabeçalhos de seção.
     */
    public static function orgaoRuido(string $nome): bool
    {
        $n = trim($nome);
        if ($n === '') {
            return true;
        }
        if (preg_match('/\bD\.?\s*O\./i', $n) || str_contains(Empresas::semAcento($n), 'diario oficial')) {
            return true;
        }
        if (preg_match('/^do\s+estado\b/i', $n)) {
            return true;
        }
        return (bool) preg_match('/^atos?\s+do\b/i', $n);
    }

    /**
     * As matérias que citam tomada de contas, já classificadas, com filtros de ano, órgão e categoria
     * aplicados e a paginação feita em PHP. `$f` traz os valores já validados pela view.
     *
     * @param array{ano:string,orgao:string,categoria:string,pagina:int} $f
     * @return array{itens:list<array<string,mixed>>,total:int,paginas:int,anos:list<int>,orgaos:array<string,string>}
     */
    public static function materias(array $f): array
    {
        $linhas = Banco::todos(
            'SELECT a.id, a.data_pub, a.tipo, a.numero, a.orgao, a.orgao_slug, a.entidade_sistema,'
            . ' a.pagina, a.rotulo, a.processo, SUBSTRING(c.texto, 1, 4000) AS texto'
            . ' FROM ato_corpo c JOIN atos a ON a.id = c.ato_id'
            . ' WHERE MATCH(c.texto) AGAINST (:t IN BOOLEAN MODE)'
            . ' ORDER BY a.data_pub DESC, a.id',
            ['t' => self::BUSCA]
        );
        $anos = [];
        $orgaos = [];
        foreach ($linhas as &$l) {
            $texto = (string) $l['texto'];
            $l['categoria'] = self::classificar($texto);
            $l['trecho'] = self::trecho($texto);
            unset($l['texto']);
            $anos[(int) mb_substr((string) $l['data_pub'], 0, 4)] = 1;
            if ($l['orgao_slug'] !== '' && !self::orgaoRuido((string) $l['orgao'])) {
                $orgaos[(string) $l['orgao_slug']] = (string) $l['orgao'];
            }
        }
        unset($l);
        krsort($anos);
        asort($orgaos, SORT_STRING);
        if ($f['ano'] !== '') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => mb_substr((string) $l['data_pub'], 0, 4) === $f['ano']));
        }
        if ($f['orgao'] !== '') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => (string) $l['orgao_slug'] === $f['orgao']));
        }
        if ($f['categoria'] !== '') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => (string) $l['categoria'] === $f['categoria']));
        }
        $total = count($linhas);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, $f['pagina']), $paginas);
        $itens = array_slice($linhas, ($pagina - 1) * self::POR_PAGINA, self::POR_PAGINA);

        return ['itens' => $itens, 'total' => $total, 'paginas' => $paginas, 'anos' => array_keys($anos), 'orgaos' => $orgaos];
    }

    /**
     * As tomadas de contas que citam a empresa pela raiz do CNPJ, para o grafo da ficha: o texto da
     * matéria traz um CNPJ (com ou sem pontuação) cujos oito primeiros dígitos são a raiz. Sem validar
     * os dígitos verificadores de propósito: a relação é "mencionada no texto" e o link leva à publicação,
     * onde a pessoa confere. Não casa por nome — só CNPJ — para não inventar vínculo com homônimo.
     *
     * @return list<array{id:string,data_pub:string,orgao:string,rotulo:string,categoria:string,no:string}>
     */
    public static function daEmpresa(string $raiz, int $limite = 4): array
    {
        if (!preg_match('/^\d{8}$/D', $raiz)) {
            return [];
        }
        return array_slice(self::porRaiz()[$raiz] ?? [], 0, $limite);
    }

    /** Quantas matérias por raiz o índice guarda (o limite de daEmpresa é parâmetro, mas nenhum chamador passa de 20). */
    public const POR_RAIZ = 20;

    /** @var ?array<string,list<array<string,string>>> memo do processo */
    private static ?array $porRaiz = null;

    /**
     * raiz => matérias de tomada de contas que citam a raiz (mais recentes primeiro, até POR_RAIZ). A consulta FULLTEXT de todas as tomadas
     * roda uma vez e fica em cache (Interno::emCache: a chave leva a última edição, que é quando ato_corpo muda) e em memória.
     *
     * @return array<string,list<array{id:string,data_pub:string,orgao:string,rotulo:string,categoria:string,no:string}>>
     */
    public static function porRaiz(bool $forcar = false): array
    {
        if (!$forcar && self::$porRaiz !== null) {
            return self::$porRaiz;
        }
        if (!class_exists('Interno', false)) { require_once RAIZ . '/app/Interno.php'; }
        return self::$porRaiz = Interno::emCache('tomadas-raiz-v1', static fn (): array => self::calcularPorRaiz(), $forcar, 'tomadas-raiz');
    }

    /** O cálculo direto de porRaiz, sem cache (a prova o compara com o cache). */
    public static function calcularPorRaiz(): array
    {
        $linhas = Banco::todos(
            'SELECT a.id, a.data_pub, a.orgao, a.rotulo, SUBSTRING(c.texto, 1, 4000) AS texto'
            . ' FROM ato_corpo c JOIN atos a ON a.id = c.ato_id'
            . ' WHERE MATCH(c.texto) AGAINST (:t IN BOOLEAN MODE)'
            . ' ORDER BY a.data_pub DESC, a.id',
            ['t' => self::BUSCA]
        );
        $saida = [];
        foreach ($linhas as $l) {
            $texto = (string) $l['texto'];
            if (!preg_match_all(self::CNPJ_RE, $texto, $m, PREG_SET_ORDER)) {
                continue;
            }
            $raizes = [];
            foreach ($m as $cnpj) {
                $dig = $cnpj[1] . $cnpj[2] . $cnpj[3] . $cnpj[4] . $cnpj[5];
                if (strlen($dig) === 14) {
                    $raizes[substr($dig, 0, 8)] = true;
                }
            }
            if (!$raizes) {
                continue;
            }
            $categoria = self::classificar($texto);
            $item = ['id' => (string) $l['id'], 'data_pub' => (string) $l['data_pub'], 'orgao' => (string) $l['orgao'],
                'rotulo' => trim((string) $l['rotulo']), 'categoria' => $categoria, 'no' => self::NO_GRAFO[$categoria] ?? 'Tomada de contas'];
            foreach (array_keys($raizes) as $r) {
                $r = (string) $r;
                if (count($saida[$r] ?? []) < self::POR_RAIZ) {
                    $saida[$r][] = $item;
                }
            }
        }
        return $saida;
    }

    /**
     * Empresas ligadas aos processos dados, para o cruzamento do SEI da tomada de contas com órgãos,
     * empresas e contratos: a mesma regra de `Empresas::porProcesso` (casa pelos dígitos, sem consultar
     * o SEI). Diário por `contratacao_instrumento.processo` e `licitacao_publicacao.processo`; SIGA por
     * `processo_digitos` (só fornecedor com CNPJ de 14 dígitos). Só nome/raiz/órgão, nunca pessoa física.
     *
     * @param list<string> $processos  números de processo como os atos escrevem (SEI-... ou E-...)
     * @return array<string, list<array{nome:string,raiz:?string,orgao:string}>>  dígitos do processo => empresas
     */
    public static function empresasPorProcessos(array $processos): array
    {
        $pares = [];
        foreach (array_values(array_unique(array_filter($processos, 'is_string'))) as $i => $p) {
            $d = preg_replace('/\D/', '', $p);
            if (strlen($d) < 8 || strlen($d) > 40) {
                continue;
            }
            $pares[$i] = $d;
        }
        if (!$pares) {
            return [];
        }
        $condicao = static function (string $coluna) use ($pares): array {
            $partes = [];
            $par = [];
            foreach ($pares as $i => $d) {
                $partes[] = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(UPPER($coluna), 'SEI', ''), '-', ''), '/', ''), '.', ''), ' ', '') = :d$i";
                $par["d$i"] = $d;
            }
            return ['(' . implode(' OR ', $partes) . ')', $par];
        };
        $saida = [];
        foreach (['x', 'l'] as $col) {
            [$onde, $par] = $condicao($col . '.processo');
            $sql = 'SELECT ' . $col . '.processo AS p, e.nome, e.nome_normalizado, COALESCE(e.cnpj, r.cnpj) AS cnpj, a.orgao'
                . ' FROM ' . ($col === 'x' ? 'contratacao_instrumento x JOIN contratacao_empresa e ON e.fonte = \'instrumento\' AND e.ato_id = x.ato_id AND e.ordem = x.ordem'
                    : 'licitacao_publicacao l JOIN contratacao_empresa e ON e.fonte = \'licitacao\' AND e.ato_id = l.ato_id')
                . ' JOIN atos a ON a.id = ' . $col . '.ato_id'
                . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL AND r.origem <> \'aproximada\''
                . ' WHERE ' . $onde;
            foreach (Banco::todos($sql, $par) as $linha) {
                $d = preg_replace('/\D/', '', (string) $linha['p']);
                if (strlen($d) < 8) {
                    continue;
                }
                $raiz = $linha['cnpj'] ? substr((string) $linha['cnpj'], 0, 8) : null;
                $chave = $raiz ?? 'n:' . (string) $linha['nome_normalizado'];
                $saida[$d][$chave] ??= ['nome' => (string) $linha['nome'], 'raiz' => $raiz, 'orgao' => (string) $linha['orgao']];
            }
        }
        // SIGA: fornecedor com CNPJ de 14 dígitos, no mesmo processo.
        $ds = array_values($pares);
        foreach (Banco::todos('SELECT processo_digitos AS d, fornecedor, LEFT(cnpj, 8) AS raiz FROM siga_contrato'
            . ' WHERE processo_digitos IN (' . implode(',', array_fill(0, count($ds), '?')) . ') AND CHAR_LENGTH(cnpj) = 14', $ds) as $linha) {
            $saida[(string) $linha['d']][(string) $linha['raiz']] ??= ['nome' => (string) $linha['fornecedor'], 'raiz' => (string) $linha['raiz'], 'orgao' => ''];
        }
        return $saida;
    }

    /**
     * Quantas matérias de tomada de contas citam cada raiz (a mesma regra de `daEmpresa`, sem o limite), numa consulta só: para listas com muitas empresas.
     * @param list<string> $raizes
     * @return array<string,int>  raiz => matérias (só as com pelo menos uma)
     */
    public static function contagemPorRaiz(array $raizes): array
    {
        $alvo = array_flip(array_filter($raizes, static fn ($r) => preg_match('/^\d{8}$/D', (string) $r) === 1));
        if (!$alvo) {
            return [];
        }
        $saida = [];
        foreach (Banco::todos('SELECT SUBSTRING(c.texto, 1, 4000) AS texto FROM ato_corpo c WHERE MATCH(c.texto) AGAINST (:t IN BOOLEAN MODE)', ['t' => self::BUSCA]) as $l) {
            if (!preg_match_all(self::CNPJ_RE, (string) $l['texto'], $m, PREG_SET_ORDER)) {
                continue;
            }
            $citadas = [];
            foreach ($m as $cnpj) {
                $dig = $cnpj[1] . $cnpj[2] . $cnpj[3] . $cnpj[4] . $cnpj[5];
                if (isset($alvo[substr($dig, 0, 8)])) {
                    $citadas[substr($dig, 0, 8)] = true;
                }
            }
            foreach ($citadas as $r => $_) {
                $saida[$r] = ($saida[$r] ?? 0) + 1;
            }
        }
        return $saida;
    }
}
