<?php

declare(strict_types=1);

/**
 * As consultas do portal.
 *
 * Um arquivo só, e não um repositório por tabela: são poucas consultas e todas
 * falam do mesmo assunto. Separar em camadas aqui seria organizar a estante
 * antes de ter os livros.
 */
final class Acervo
{
    /** Os rótulos das onze categorias, na ordem em que a tela os mostra. */
    public const NATUREZAS = [
        'contratos'    => 'Contratos e convênios',
        'despachos'    => 'Despachos em processos',
        'compras'      => 'Compras e licitações',
        'academico'    => 'Ensino e vida acadêmica',
        'pessoal'      => 'Pessoal',
        'comissoes'    => 'Comissões e fiscalização',
        'governanca'   => 'Governança e normas',
        'retificacoes' => 'Retificações e republicações',
        'orcamento'    => 'Orçamento e finanças',
        'contencioso'  => 'Julgamento e contencioso',
        'fomento'      => 'Fomento e bolsas',
    ];

    /** As três subsecretarias da SECTI, que são os ramos de CT&I. */
    public const RAMOS = [
        'governanca'   => 'Governança do sistema estadual',
        'conhecimento' => 'Conhecimento, pesquisa e formação',
        'inovacao'     => 'Inovação e ambientes produtivos',
    ];

    /**
     * O prefixo da seção da SECTI (decisão de 04/12/2026): /transparencia/{pasta}/... Único lugar que o define; rota, menu e views
     * partem dele. Outras pastas seguirão o mesmo padrão, com o próprio prefixo.
     */
    public const SECAO_SECTI = '/transparencia/secti';

    public const ENTIDADES = [
        'secti'   => 'SECTI',
        'faperj'  => 'FAPERJ',
        'uerj'    => 'UERJ',
        'uenf'    => 'UENF',
        'cecierj' => 'CECIERJ',
        'faetec'  => 'FAETEC',
        'fatec'   => 'FATEC',
        'funcierj' => 'FUNCIERJ',
        // Matéria que cita três ou mais vinculadas e não foi publicada por
        // nenhuma delas: quase sempre decreto de crédito com a tabela de todas.
        'varias'  => 'Várias vinculadas',
    ];

    /*
      As subsecretarias da própria SECTI. O classificador (tools/vocabulario.py)
      as procura antes de "secretaria de estado de ciência", então a matéria que
      cita a SUBCON ou a SUBINOV fica com a sigla delas, e não com `secti`. Elas
      são a pasta: filtro e contagem da SECTI as incluem. Em 17/11/2026 a busca
      "SECTI" não achava a lista da Casa Civil de 06/11 que nomeou dois
      superintendentes da pasta, porque ela tinha ficado `subcon`.
    */
    public const SUBSECRETARIAS = ['subsis', 'subcon', 'subinov'];
    public const SECTI_SQL = "IN ('secti', 'subsis', 'subcon', 'subinov')";

    /**
     * O filtro de uma entidade em SQL. A SECTI leva as suas subsecretarias junto.
     *
     * Com `$comCargo`, entra também a matéria que decide um cargo da entidade
     * (tabela ato_entidade_cargo, migração 034), mesmo classificada como de outra:
     * a lista do Governador que nomeia a secretária de CT&I e um diretor do
     * CECIERJ fica "cecierj" na classificação, e sumia do filtro "SECTI". Só faz
     * sentido para a busca de atos e para a contagem de pessoal; contratos,
     * acordos e prazos são instrumentos, e ficam só com a classificação.
     *
     * @return array{0:string,1:array<string,string>}
     */
    public static function ondeEntidade(string $entidade, bool $comCargo = false, string $alias = 'a'): array
    {
        [$sql, $par] = $entidade === 'secti'
            ? [$alias . '.entidade_sistema ' . self::SECTI_SQL, []]
            : [$alias . '.entidade_sistema = :entidade', ['entidade' => $entidade]];
        if (!$comCargo) {
            return [$sql, $par];
        }
        $cargo = 'EXISTS (SELECT 1 FROM ato_entidade_cargo ec WHERE ec.ato_id = ' . $alias . '.id AND ec.entidade = :entidade_cargo)';
        return ['(' . $sql . ' OR ' . $cargo . ')', $par + ['entidade_cargo' => $entidade]];
    }

    public const POR_PAGINA = 20;

    /**
     * Até onde a lista pagina: 500 páginas, os 10 mil primeiros resultados. 17/12/2026: o robô da Meta (meta-externalagent), que
     * ignora o robots.txt, pedia a página 44 mil; o `OFFSET` de 900 mil linhas ordenava o acervo inteiro em arquivo temporário, e o
     * disco temporário do MySQL, dividido com a hospedagem, enchia ("No space left on device", 66 erros no log). Até a página 500 a
     * ordenação cabe na memória. Para ir além, filtra-se ou inverte-se a ordem.
     */
    public const MAX_PAGINAS = 500;

    /**
     * O que o menu "Ciência, tecnologia e inovação" lista: **a SECTI e as
     * vinculadas, pela entidade que publicou**, e não o palpite por palavra.
     *
     * Medido em 2026-10-03 sobre os 52.761 atos marcados `e_cti`: 50.271 são de
     * confiança alta, e 48.440 deles vêm de uma entidade do sistema (UERJ, FAETEC,
     * UENF, SECTI, CECIERJ, FAPERJ...). Os 2.490 de confiança média ou baixa e
     * os 1.805 que só "citam ICT estadual" eram ruído: uma resolução da Cultura
     * sobre gestor de parceria entrou por "termo de SUBCON", e a Agricultura por
     * citar uma ICT. Todo ato que cita a Secretaria por extenso (29.518) já tem
     * entidade, então esta definição não perde "o que é da SECTI". Os palpites
     * continuam marcados em `e_cti` e aparecem em `foraDoSistema()`.
     */
    public const CTI_SQL = 'a.entidade_sistema IS NOT NULL';

    /**
     * O que o filtro de TAC procura, em modo booleano do índice de texto: duas
     * frases exatas.
     *
     * "ajustamento de conduta" cobre "Termo de Ajustamento de Conduta" e
     * "Compromisso de Ajustamento de Conduta". "termo de compromisso tac" cobre
     * como o Decreto 50.435, de 18/08/2026, escreve o TAC da FAETEC com a
     * Defensoria: "Termo de Compromisso (TAC)" — o índice ignora a pontuação.
     *
     * A sigla TAC sozinha **não** entra: no Diário ela também é "Termo de Ajuste
     * de Contas", e 1.078 matérias a trazem, boa parte delas dessa outra coisa.
     * O custo é perder o TAC que só aparece como sigla.
     */
    public const TAC_BUSCA = '"ajustamento de conduta" "termo de compromisso tac"';

    /**
     * O trecho em volta da menção ao TAC, para a lista mostrar por que a matéria
     * está ali: começa 50 caracteres antes e segue por 300. A célula da lista
     * mostra só duas linhas, então a janela tem de começar colada à menção; com
     * 140 antes, o "Termo de Compromisso (TAC)" ficava fora da parte visível. Quando não há a
     * expressão por extenso, procura "(TAC)", que é como o Decreto 50.435 a
     * escreve; sem nenhum dos dois, cai no começo do texto. Vai para o SQL, e é
     * por isso que o teste do esquema a lê daqui.
     */
    public const TRECHO_TAC = "SUBSTRING(c.texto, GREATEST(COALESCE(NULLIF(LOCATE('ajustamento de conduta', c.texto), 0), NULLIF(LOCATE('(tac)', c.texto), 0), 1) - 50, 1), 300)";

    /**
     * As ordenações da lista, as mesmas do Portal de Normas da UFF.
     *
     * O SQL sai daqui, e não do endereço: a ordem entra no `ORDER BY`, que não
     * aceita parâmetro, então o que vem do visitante só escolhe uma chave desta
     * lista. A data de publicação desempata sempre, para a ordem não mudar entre
     * uma página e a seguinte.
     */
    /** Acima de tantos resultados, o termo é "comum" e a página começa pelo índice de data (ver `buscar`). */
    public static int $termo_comum = 20000;

    public const ORDENS = [
        'data'    => ['Data', 'a.data_pub %s, a.numero %s'],
        // Cada ordem tem índice (migrações 074 e 076) e a data desempata na mesma direção: com direção mista o MySQL 5.7 não usa
        // o índice e ordena o acervo inteiro em arquivo temporário (RNF-14). `especie` é a coluna gerada COALESCE(tipo, rotulo).
        'especie' => ['Espécie e número', 'a.especie %s, a.numero %s, a.data_pub %s'],
        'orgao'   => ['Órgão', 'a.orgao %s, a.data_pub %s'],
        'status'  => ['Status', 'a.status %s, a.data_pub %s'],
    ];

    /** @return array<string,int> */
    public static function panorama(): array
    {
        $linha = Banco::um(
            // `dias` e `edicoes` não são a mesma conta, e a home chamava um
            // pelo nome do outro: 179 dias de publicação viraram "179 edições"
            // onde havia 214. O Diário sai uma vez por dia útil, mas publica
            // suplemento quando precisa, e o suplemento é edição.
            'SELECT COUNT(*) AS atos, SUM(entidade_sistema IS NOT NULL) AS cti,'
            . ' COUNT(DISTINCT data_pub) AS dias,'
            . ' (SELECT COUNT(*) FROM edicoes) AS edicoes,'
            . ' MIN(data_pub) AS primeiro, MAX(data_pub) AS ultimo FROM atos'
        ) ?? [];
        return array_map(
            static fn ($v) => is_numeric($v) ? (int) $v : $v,
            $linha
        );
    }

    /**
     * Data do Diário mais recente no acervo, para o cabeçalho dizer até quando
     * os dados vão. Nulo se o banco não responder: o cabeçalho também desenha a
     * página de erro, e não pode ser ele a derrubá-la.
     */
    public static function ultimaEdicao(): ?string
    {
        try {
            return Banco::um('SELECT MAX(data_pub) AS d FROM edicoes')['d'] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Os grupos de natureza de despesa da lente 2, na ordem em que aparecem. */
    public const GRUPOS_DESPESA = [
        'folha'        => 'Folha (31)',
        'custeio'      => 'Custeio (33)',
        'repasse'      => 'Repasse a entidade sem fins lucrativos (3350, 4450)',
        'investimento' => 'Investimento (44)',
        'outros'       => 'Outros',
    ];

    /**
     * Tudo o que a página do histórico da SECTI (lente 2) mostra, desde 2019.
     *
     * @return array<string,mixed>
     */
    public static function historicoSecti(): array
    {
        // A contagem de nomeações lê o texto de 3,6 mil matérias (1,5 s), e o
        // acervo só muda uma vez por dia, quando o cron carrega.
        // A chave inclui a última edição e as contagens das duas tabelas de apoio:
        // carga nova (do cron ou à mão) troca o arquivo, e a página não segura
        // por 6 h o que já ficou velho.
        $estado = Banco::todos('SELECT (SELECT COUNT(*) FROM pasta_titular) AS t, (SELECT COUNT(*) FROM credito_linha) AS c,'
            . ' (SELECT COUNT(*) FROM ato_entidade_cargo) AS e')[0];
        // A data do bootstrap e a deste arquivo entram porque a montagem dos períodos e
        // as consultas moram neles: código novo, cache novo.
        $chave = md5(self::ultimaEdicao() . '|' . $estado['t'] . '|' . $estado['c'] . '|' . $estado['e'] . '|'
            . @filemtime(__DIR__ . '/bootstrap.php') . '|' . @filemtime(__FILE__));
        $cache = sys_get_temp_dir() . '/doerj-historico-secti-' . $chave . '.json';
        if (is_file($cache) && filemtime($cache) > time() - 6 * 3600) {
            $dados = json_decode((string) file_get_contents($cache), true);
            if (is_array($dados)) {
                return $dados;
            }
        }
        $dados = self::calcularHistoricoSecti();
        @file_put_contents($cache, json_encode($dados), LOCK_EX);
        return $dados;
    }

    /** @return array<string,mixed> */
    private static function calcularHistoricoSecti(): array
    {
        $dias = array_map(
            static fn (array $r): array => [$r['data_pub'], $r['pasta'], $r['titular'], (int) $r['interino']],
            Banco::todos(
                // Um dia por edição lida; a pasta só entra se a capa a listou.
                'SELECT d.data_pub, MIN(t.pasta) AS pasta, MIN(t.titular) AS titular,'
                . ' COALESCE(MIN(t.interino), 0) AS interino'
                . ' FROM (SELECT DISTINCT data_pub FROM pasta_titular WHERE data_pub >= :de) d'
                . ' LEFT JOIN pasta_titular t ON t.data_pub = d.data_pub AND t.pasta LIKE :pasta'
                . ' GROUP BY d.data_pub ORDER BY d.data_pub',
                ['de' => '2019-01-01', 'pasta' => '%TECNOLOGIA%']
            )
        );

        $porAno = static function (array $linhas, string $coluna): array {
            $t = [];
            foreach ($linhas as $l) {
                $t[(int) $l['ano']][$l[$coluna]] = (int) $l['n'];
            }
            return $t;
        };

        $vinculadas = $porAno(Banco::todos(
            // As subsecretarias contam como SECTI (ver SUBSECRETARIAS).
            'SELECT YEAR(data_pub) AS ano,'
            . " CASE WHEN entidade_sistema " . self::SECTI_SQL . " THEN 'secti' ELSE entidade_sistema END AS e,"
            . ' COUNT(*) AS n FROM atos'
            . " WHERE data_pub >= '2019-01-01' AND entidade_sistema IS NOT NULL"
            . ' GROUP BY YEAR(data_pub), e'
        ), 'e');

        $normas = $porAno(Banco::todos(
            'SELECT YEAR(data_pub) AS ano, tipo AS t, COUNT(*) AS n FROM atos'
            . " WHERE data_pub >= '2019-01-01' AND entidade_sistema " . self::SECTI_SQL . " AND tipo IS NOT NULL"
            . ' GROUP BY YEAR(data_pub), tipo'
        ), 't');

        // "NOMEAR"/"EXONERAR" no corpo: é como o ato de pessoal da pasta se
        // escreve. Contagem de matérias, não de pessoas — uma matéria nomeia
        // várias. Entra também a lista de outro órgão que decide cargo da SECTI
        // (ato_entidade_cargo): é onde saem a nomeação e a exoneração do secretário.
        [$daSecti, $parSecti] = self::ondeEntidade('secti', true);
        $pessoal = [];
        foreach (Banco::todos(
            'SELECT YEAR(a.data_pub) AS ano,'
            . " SUM(c.texto LIKE '%NOMEAR %' OR c.texto LIKE '%NOMEIA %') AS nomeia,"
            . " SUM(c.texto LIKE '%EXONERAR %' OR c.texto LIKE '%EXONERA %') AS exonera"
            . ' FROM atos a JOIN ato_corpo c ON c.ato_id = a.id'
            . " WHERE a.data_pub >= '2019-01-01' AND " . $daSecti
            . ' GROUP BY YEAR(a.data_pub)',
            $parSecti
        ) as $l) {
            $pessoal[(int) $l['ano']] = ['nomeia' => (int) $l['nomeia'], 'exonera' => (int) $l['exonera']];
        }

        // Só anexo verificado: a soma bateu com o TOTAL impresso e o decreto
        // declara esse total. UO 40xxx é o sistema da SECTI.
        $dinheiro = [];
        foreach (Banco::todos(
            'SELECT YEAR(e.data_pub) AS ano,'
            . " CASE WHEN l.natureza LIKE '31%' THEN 'folha'"
            . "      WHEN l.natureza IN ('3350', '4450') THEN 'repasse'"
            . "      WHEN l.natureza LIKE '33%' THEN 'custeio'"
            . "      WHEN l.natureza LIKE '44%' THEN 'investimento'"
            . "      ELSE 'outros' END AS grupo,"
            . ' l.sentido, SUM(l.valor) AS valor'
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id'
            . " WHERE l.verificado = 1 AND l.tipo = 'credito' AND l.uo LIKE '40%'"
            . ' GROUP BY YEAR(e.data_pub), grupo, l.sentido'
        ) as $l) {
            $dinheiro[(int) $l['ano']][$l['grupo']][$l['sentido']] = (float) $l['valor'];
        }

        $cobertura = [];
        foreach (Banco::todos(
            'SELECT YEAR(e.data_pub) AS ano, COUNT(DISTINCT l.edicao_id, l.anexo) AS anexos,'
            . ' COUNT(DISTINCT CASE WHEN l.verificado = 1 THEN l.edicao_id * 1000 + l.anexo END) AS ok'
            . ' FROM credito_linha l JOIN edicoes e ON e.id = l.edicao_id'
            . " WHERE l.tipo = 'credito'"
            . ' GROUP BY YEAR(e.data_pub)'
        ) as $l) {
            $cobertura[(int) $l['ano']] = ['anexos' => (int) $l['anexos'], 'ok' => (int) $l['ok']];
        }

        return [
            'periodos'   => periodos_de_titulares($dias),
            'vinculadas' => $vinculadas,
            'normas'     => $normas,
            'pessoal'    => $pessoal,
            'dinheiro'   => $dinheiro,
            'cobertura'  => $cobertura,
        ];
    }

    /**
     * As vinculadas e quantas matérias cada uma tem.
     *
     * Só as de `ENTIDADES`. O classificador também marca matéria das próprias
     * subsecretarias — SUBSIS, SUBCON, SUBINOV —, que não são vinculadas, e a
     * home mostrava "subcon" solto no meio da FAPERJ e da UERJ.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function porEntidade(): array
    {
        return array_values(array_filter(
            Banco::todos(
                // As subsecretarias entram na conta da SECTI, e não somem.
                "SELECT CASE WHEN entidade_sistema " . self::SECTI_SQL . " THEN 'secti'"
                . ' ELSE entidade_sistema END AS entidade_sistema, COUNT(*) AS atos FROM atos'
                . ' WHERE entidade_sistema IS NOT NULL'
                . ' GROUP BY 1 ORDER BY atos DESC'
            ),
            static fn (array $l): bool => isset(self::ENTIDADES[$l['entidade_sistema']])
        ));
    }

    /** @return array<int,array<string,mixed>> */
    public static function foraDoSistema(): array
    {
        // Confiança baixa fica de fora aqui de propósito: esta lista existe
        // para mostrar onde há CT&I fora da SECTI, e um contrato de impressora
        // que entrou pela palavra "tecnologia" não é isso.
        return Banco::todos(
            "SELECT orgao, COUNT(*) AS atos FROM atos"
            . " WHERE e_cti = 1 AND entidade_sistema IS NULL"
            . " AND confianca IN ('alta','media')"
            . " GROUP BY orgao ORDER BY atos DESC LIMIT 12"
        );
    }

    /** @return array<string,int> */
    public static function porNatureza(): array
    {
        $linhas = Banco::todos(
            'SELECT natureza, COUNT(*) AS n FROM ato_natureza GROUP BY natureza'
        );
        return array_column($linhas, 'n', 'natureza');
    }

    /**
     * O termo escrito para o índice de texto completo, ou `null` quando ele não
     * serve e a busca tem de varrer tudo.
     *
     * Duas formas, conforme o que a pessoa digitou:
     *
     * - **Uma palavra só** vira `palavra*`, busca por prefixo. Sem o asterisco,
     *   quem digita "tecnolog" recebia as dez matérias que trazem essa letra
     *   solta e nenhuma das milhares que falam de tecnologia — pior que lento,
     *   porque parece uma resposta.
     * - **Mais de uma palavra**, ou palavra com pontuação como "SEI-260005",
     *   vira frase entre aspas. Aspas exigem as palavras juntas e na ordem, que
     *   é o que `LIKE '%a b%'` também faz. E fora das aspas o hífen significaria
     *   "sem esta palavra" no modo booleano, o que inverteria a busca.
     *
     * Devolve `null` quando nenhum token chega a três caracteres, que é o
     * mínimo que o InnoDB indexa: peneirar por um termo que o índice não conhece
     * devolveria vazio e esconderia o que o `LIKE` acharia.
     *
     * **O que esta peneira não sabe achar** é pedaço no meio de palavra —
     * "Duarte" procurando por "arte". É o preço aceito para a busca responder
     * em meio segundo em vez de quatro e meio, e a tela de resultado vazio diz
     * isso a quem procura.
     */
    private static function frase(string $q): ?string
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $uteis = array_filter($tokens, static fn($t) => mb_strlen($t) >= 3);
        if (!$uteis) {
            return null;
        }
        if (count($tokens) === 1) {
            return $tokens[0] . '*';
        }
        return '"' . str_replace('"', ' ', $q) . '"';
    }

    /**
     * Número de processo inteiro, escrito de qualquer jeito, ou `null` quando o termo não é um.
     *
     * O mesmo processo está no acervo como "SEI-NNNNNN/NNNNNN/AAAA" e "SEINNNNNN/NNNNNN/AAAA": quando a linha quebra depois
     * do hífen, o extrator junta as partes e o hífen some. Para o índice, "SEINNNNNN" é uma palavra só, e nem a frase nem o
     * `LIKE` da busca comum casam uma grafia com a outra. No formato antigo ("E-NN/NNN.NNN/AAAA") varia também o ponto.
     *
     * `ft` são as frases possíveis (qualquer uma serve) para o índice de texto peneirar; `regex` confirma os algarismos, na
     * ordem e sem algarismo vizinho. Grupo de menos de três algarismos não está no índice: fica só na confirmação.
     *
     * A primeira separação tem de ser barra, no termo e no texto: "NN.NNN/AAAA" é número de lei, e continua na busca literal.
     *
     * @return array{ft:string,regex:string}|null
     */
    private static function processo(string $q): ?array
    {
        $prefixo = '/^(?:SEI|E)?[\s\p{Pd}]*(?:[A-Z][\s\p{Pd}]*)?';
        if (!preg_match($prefixo . '(\d{2,6})\s*\/\s*(\d{3,7})(?:\s*[\/.]\s*(\d{3,7}))?\s*[\/.]\s*((?:19|20)\d{2})$/iuD', $q, $m)
            && !preg_match($prefixo . '(\d{6})(\d{6})()((?:19|20)\d{2})$/iuD', $q, $m)) {
            return null;
        }
        [, $orgao, $meio, $resto, $ano] = $m;
        $meio .= $resto;
        $partido = strlen($meio) > 5 ? substr($meio, 0, 3) . ' ' . substr($meio, 3) : $meio;
        $frases = [];
        foreach (strlen($orgao) > 2 ? [$orgao . ' ', 'SEI' . $orgao . ' '] : [''] as $inicio) {
            foreach (array_unique([$meio, $partido]) as $numero) {
                $frases[] = '"' . $inicio . $numero . ' ' . $ano . '"';
            }
        }
        $sep = '[[:space:]]*[/.]?[[:space:]]*';
        return [
            'ft' => implode(' ', $frases),
            'regex' => '(^|[^0-9])' . $orgao . '[[:space:]]*/[[:space:]]*' . str_replace(' ', $sep, $partido) . $sep . $ano . '([^0-9]|$)',
        ];
    }

    /**
     * O `ORDER BY` pedido, sempre de dentro de `ORDENS`.
     *
     * O `a.id` no fim é o desempate que faltava. Metade das matérias de um dia
     * não tem número, e sem uma chave única no fim o MySQL fica livre para
     * devolver os empatados em qualquer ordem — e a mesma matéria pode cair em
     * duas páginas, ou em nenhuma.
     */
    private static function ordem(array $f): string
    {
        $sql = (self::ORDENS[$f['ordem'] ?? ''] ?? self::ORDENS['data'])[1];
        $dir = ($f['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC';
        // O desempate por id vai na mesma direção (17/12/2026): com direção mista o MySQL 5.7 não usa o índice ix_data_numero e
        // ordena o acervo inteiro em arquivo temporário a cada página depois da primeira (migração 074).
        return str_replace('%s', $dir, $sql) . ', a.id ' . $dir;
    }

    /**
     * Os anos que o acervo tem, do mais recente, com quantos dias de cada.
     *
     * O menu mostrava "2024" como se houvesse o ano todo, e eram 227 matérias
     * de um dia só — as amostras de 2010, 2013, 2018, 2021 e 2024 foram
     * coletadas para testar o extrator em Diário antigo, e não para cobrir o
     * ano. O João perguntou por que havia buracos nas datas. A resposta tem de
     * estar na tela, e não só na conversa.
     *
     * @return array<int,array{ano:int,dias:int,primeiro:string,ultimo:string}>
     */
    public static function anos(): array
    {
        return array_map(
            static fn (array $l): array => [
                'ano' => (int) $l['ano'],
                'dias' => (int) $l['dias'],
                'primeiro' => (string) $l['primeiro'],
                'ultimo' => (string) $l['ultimo'],
            ],
            Banco::todos(
                'SELECT YEAR(data_pub) AS ano, COUNT(DISTINCT data_pub) AS dias,'
                . ' MIN(data_pub) AS primeiro, MAX(data_pub) AS ultimo'
                . ' FROM atos GROUP BY YEAR(data_pub) ORDER BY ano DESC'
            )
        );
    }

    /**
     * Como o ano aparece no menu: o número, e quanto dele o acervo tem.
     *
     * Ano completo é só o número. Um dia só diz qual. Ano pela metade diz até
     * quando. Duzentos dias úteis é o que um ano tem de Diário, com folga.
     */
    public static function rotuloDoAno(array $a): string
    {
        $dm = static fn (string $iso): string => substr(data_br($iso), 0, 5);
        if ($a['dias'] === 1) {
            return $a['ano'] . ' — só o dia ' . $dm($a['primeiro']);
        }
        if ($a['dias'] < 200) {
            return $a['ano'] . ' — de ' . $dm($a['primeiro']) . ' a ' . $dm($a['ultimo']);
        }
        return (string) $a['ano'];
    }

    /**
     * Os órgãos, para o filtro, em ordem alfabética.
     *
     * Ficam de fora os nomes que começam por "D.O." ou "do Estado": são o
     * cabeçalho de página de 2010, que o extrator da época leu como nome de
     * órgão. Estão no acervo, mas oferecer "D.O. 23 Ano XXXVI" como órgão no
     * menu seria mostrar o defeito como se fosse opção.
     *
     * @return array<string,string> slug => nome
     */
    public static function orgaos(): array
    {
        $linhas = Banco::todos(
            "SELECT orgao_slug, MIN(orgao) AS orgao FROM atos"
            . " WHERE orgao_slug <> '' AND orgao NOT LIKE 'D.O.%'"
            . " AND orgao NOT LIKE 'do Estado%'"
            . " GROUP BY orgao_slug ORDER BY orgao"
        );
        return array_column($linhas, 'orgao', 'orgao_slug');
    }

    /**
     * A busca, com os filtros combinando entre si.
     *
     * Até 2026-09-23 havia aqui uma segunda tentativa: quando a peneira do
     * índice não achava nada, a busca refazia varrendo o texto inteiro, para o
     * caso de alguém procurar um pedaço no meio de uma palavra. Saiu depois de
     * medida. Em todos os termos testados — números de ato como "50.477" e
     * "4.312/2009", processos inteiros e pela metade, nomes —, quando o índice
     * achava zero a varredura também achava zero. Ela nunca devolveu nada, e
     * custava 10 segundos a cada erro de digitação.
     *
     * @return array{itens: array<int,array<string,mixed>>, total: int}
     */
    public static function buscar(array $f, int $pagina = 1): array
    {
        $onde = [];
        $p = [];

        if (!empty($f['q'])) {
            // A PENEIRA E A CONFIRMAÇÃO
            //
            // O `LIKE '%termo%'` não usa índice: o MySQL lê as linhas todas,
            // sempre. Com 1.979 atos isso custava 30 ms e não incomodava
            // ninguém. Com 50 mil e 152 milhões de caracteres passou a custar
            // **4,5 segundos**, que é tempo de a pessoa achar que o site quebrou.
            //
            // O `MATCH` sobre o índice `ft_texto` responde a mesma coisa em 4
            // milésimos. Mas ele casa palavra inteira, e quem procura um pedaço
            // — "tecnolog" dentro de "tecnologia" — não acharia nada.
            //
            // Então os dois juntos: o índice **peneira** as linhas candidatas e
            // o `LIKE` **confirma** cada uma. O resultado é o do `LIKE` sozinho
            // para palavra inteira e começo de palavra, e a busca custa 0,1 s.
            // Termo curto demais para o índice vai direto ao `LIKE` — ver
            // `frase()`.
            //
            // Quatro marcadores diferentes para o mesmo valor, e não `:q`
            // repetido: com preparo nativo — que é o que usamos, porque a
            // emulação transforma parâmetro em concatenação — **o MySQL aceita
            // cada nome uma vez só**. Repetido, ele devolve "Invalid parameter
            // number" e a busca inteira cai.
            $processo = self::processo($f['q']);
            $frase = $processo ? $processo['ft'] : self::frase($f['q']);
            if ($frase !== null) {
                $onde[] = 'MATCH(c.texto) AGAINST (:ft IN BOOLEAN MODE)';
                $p['ft'] = $frase;
            }
            // UMA PALAVRA SÓ: A CONFIRMAÇÃO SOBRA
            //
            // `palavra*` no índice já exige a palavra no texto, e o `AND` com o
            // `MATCH` acima faz do `OR` do `LIKE` apenas um filtro que nunca
            // acrescenta linha. Para "decreto", que está em quase todo ato, esse
            // filtro lia o texto de dezenas de milhares de matérias, duas vezes
            // (contagem e página): 130 s em produção. Frase e termo curto
            // continuam confirmados pelo `LIKE`.
            $so_palavra = $frase !== null && $frase === trim($f['q']) . '*';
            if ($processo) {
                $onde[] = 'c.texto REGEXP :processo';
                $p['processo'] = $processo['regex'];
            } elseif (!$so_palavra) {
                $onde[] = '(a.ementa LIKE :q1 OR a.cabecalho LIKE :q2'
                    . ' OR a.numero LIKE :q3 OR c.texto LIKE :q4)';
                $termo = '%' . $f['q'] . '%';
                $p['q1'] = $p['q2'] = $p['q3'] = $p['q4'] = $termo;
            }
        }
        if (!empty($f['natureza'])) {
            $onde[] = 'EXISTS (SELECT 1 FROM ato_natureza n'
                . ' WHERE n.ato_id = a.id AND n.natureza = :natureza)';
            $p['natureza'] = $f['natureza'];
        }
        if (!empty($f['ramo'])) {
            $onde[] = 'EXISTS (SELECT 1 FROM ato_ramo r'
                . ' WHERE r.ato_id = a.id AND r.ramo = :ramo)';
            $p['ramo'] = $f['ramo'];
        }
        if (!empty($f['entidade'])) {
            [$sql, $par] = self::ondeEntidade($f['entidade'], true);
            $onde[] = $sql;
            $p += $par;
        }
        if (!empty($f['cti'])) {
            $onde[] = self::CTI_SQL;
        }
        if (!empty($f['tac'])) {
            $onde[] = 'MATCH(c.texto) AGAINST (:tac IN BOOLEAN MODE)';
            $p['tac'] = self::TAC_BUSCA;
        }
        if (!empty($f['tipo'])) {
            $onde[] = 'a.tipo = :tipo';
            $p['tipo'] = $f['tipo'];
        }
        if (!empty($f['status'])) {
            $onde[] = 'a.status = :status';
            $p['status'] = $f['status'];
        }
        if (!empty($f['de'])) {
            $onde[] = 'a.data_pub >= :de';
            $p['de'] = $f['de'];
        }
        if (!empty($f['ate'])) {
            $onde[] = 'a.data_pub <= :ate';
            $p['ate'] = $f['ate'];
        }
        // O ano vira intervalo de datas, e não `YEAR(a.data_pub) = :ano`:
        // função aplicada à coluna impede o MySQL de usar o índice de data.
        if (!empty($f['ano'])) {
            $onde[] = 'a.data_pub BETWEEN :ano_ini AND :ano_fim';
            $p['ano_ini'] = $f['ano'] . '-01-01';
            $p['ano_fim'] = $f['ano'] . '-12-31';
        }
        if (!empty($f['orgao'])) {
            $onde[] = 'a.orgao_slug = :orgao';
            $p['orgao'] = $f['orgao'];
        }

        // A ORDEM DAS TABELAS DECIDE SE O ÍNDICE É USADO
        //
        // Escrito como `atos a LEFT JOIN ato_corpo c`, o MySQL é obrigado a
        // começar por `atos` — é o que `LEFT JOIN` significa — e a peneira do
        // índice de texto, que vive em `ato_corpo`, só pode ser aplicada depois
        // de já ter varrido 39 mil linhas. A contagem levava 3 segundos mesmo
        // com o `MATCH` no `WHERE`.
        //
        // Invertido, com junção interna a partir de `ato_corpo`, o otimizador
        // entra pelo índice: 25 milésimos. A junção interna não perde nada,
        // porque a relação é de um para um — 50.062 atos, 50.062 corpos, zero
        // órfãos, garantidos pela chave estrangeira.
        //
        // O corpo entra mesmo sem busca porque 83% das matérias não trazem
        // ementa, e sem o começo do texto a linha da lista fica muda: uma data,
        // um órgão e nada que diga do que o ato trata.
        // `q` e `tac` olham o texto, que mora em `ato_corpo`: as duas entram
        // pelo índice de texto, e a contagem também precisa da junção.
        $no_texto = !empty($f['q']) || !empty($f['tac']);
        $de = $no_texto
            ? 'ato_corpo c JOIN atos a ON a.id = c.ato_id'
            : 'atos a JOIN ato_corpo c ON c.ato_id = a.id';
        $filtro = $onde ? ' WHERE ' . implode(' AND ', $onde) : '';

        // A contagem dispensa o corpo quando ninguém busca texto: arrastar 152
        // milhões de caracteres para contar linhas custava 2,2 segundos.
        $conta = $no_texto ? $de : 'atos a';

        // SÓ TEXTO: A CONTAGEM NÃO PRECISA DE `atos`
        //
        // Com o filtro todo no índice de texto (uma palavra, ou `tac`), a
        // contagem sai de `ato_corpo` sozinha: 0,26 s para "decreto". Com a
        // junção eram 258 mil buscas em `atos`, 67 s em produção. A relação é
        // de um para um (ver acima), então o número é o mesmo.
        $so_texto = $no_texto && $onde
            && !array_filter($onde, static fn ($c) => !str_starts_with($c, 'MATCH(c.texto)'));
        $total = (int) Banco::valor(
            'SELECT COUNT(*) FROM ' . ($so_texto ? 'ato_corpo c' : $conta) . $filtro,
            $p
        );

        // O deslocamento entra interpolado porque `LIMIT` não aceita parâmetro
        // em preparo de servidor. É inteiro forçado logo acima, e não vem de
        // texto do visitante.
        $pagina = max(1, $pagina);
        if ($pagina > self::MAX_PAGINAS) {
            return ['itens' => [], 'total' => $total];
        }
        $salto = ($pagina - 1) * self::POR_PAGINA;

        // PRIMEIRO A PÁGINA, DEPOIS O TEXTO
        //
        // Pedir o texto junto com o `OFFSET` fazia o MySQL ler o começo de
        // cada matéria que ia pular: para mostrar a página 2.504, lia 50 mil
        // textos e jogava 50.040 fora — 5 segundos. Enquanto a paginação era só
        // "Anterior" e "Próxima", ninguém chegava lá; com a numerada, o fim da
        // lista fica a um clique. Então a página é escolhida só com `atos`, que
        // é leve, e o texto é buscado para as vinte que sobraram.
        // TERMO COMUM, ORDEM POR DATA: COMEÇAR PELO ÍNDICE DE DATA
        //
        // Se quase todo ato casa ("decreto": 258 mil), começar pelo índice de
        // texto obriga a ordenar todos eles, e o `JOIN` com `atos` custava
        // 62 s. Começando por `atos`, em ordem de data, o MySQL para ao achar a
        // página: 3,5 s. Para termo raro a conta se inverte (25 s contra 3 s),
        // por isso só vale acima do limiar.
        //
        // A ordem tem desempate por `numero`, que o índice não cobre. Então
        // primeiro acha-se a data da última linha da página (só `data_pub`,
        // `id`) e a página é ordenada entre as linhas até essa data: tudo que
        // vem antes dela na ordem completa está nesse conjunto.
        $ids = null;
        if ($so_texto && $total > self::$termo_comum && (isset(self::ORDENS[$f['ordem'] ?? '']) ? $f['ordem'] : 'data') === 'data') {
            $asc = ($f['dir'] ?? '') === 'asc';
            $de_atos = 'atos a STRAIGHT_JOIN ato_corpo c ON c.ato_id = a.id';
            $limite = Banco::valor(
                'SELECT a.data_pub FROM ' . $de_atos . $filtro . ' ORDER BY a.data_pub ' . ($asc ? 'ASC' : 'DESC')
                . ', a.id LIMIT 1 OFFSET ' . ($salto + self::POR_PAGINA - 1),
                $p
            );
            if ($limite) {
                $ids = array_column(Banco::todos(
                    'SELECT a.id FROM ' . $de_atos . $filtro . ' AND a.data_pub ' . ($asc ? '<=' : '>=') . ' :limite_data'
                    . ' ORDER BY ' . self::ordem($f)
                    . ' LIMIT ' . self::POR_PAGINA . ' OFFSET ' . $salto,
                    $p + ['limite_data' => $limite]
                ), 'id');
            }
        }
        $ids ??= array_column(Banco::todos(
            'SELECT a.id FROM ' . $conta . $filtro
            . ' ORDER BY ' . self::ordem($f)
            . ' LIMIT ' . self::POR_PAGINA . ' OFFSET ' . $salto,
            $p
        ), 'id');
        if (!$ids) {
            return ['itens' => [], 'total' => $total];
        }
        $marcas = [];
        $pi = [];
        foreach (array_values($ids) as $k => $id) {
            $marcas[] = ':i' . $k;
            $pi['i' . $k] = $id;
        }

        // As relações vêm como texto concatenado, e não numa segunda consulta
        // por linha: vinte atos por página dariam vinte idas ao banco para
        // mostrar uma etiqueta.
        $itens = Banco::todos(
            'SELECT a.id, a.tipo, a.numero, a.data_pub, a.data_ato, a.orgao,'
            . ' a.unidade, a.ementa, a.ementa_inferida, a.cabecalho, a.rotulo, a.processo,'
            . ' a.e_cti, a.confianca, a.entidade_sistema, a.pagina, a.status,'
            . ' LEFT(c.texto, 700) AS inicio,'
            . (!empty($f['tac']) ? ' ' . self::TRECHO_TAC . ' AS trecho,' : '')
            . ' (SELECT GROUP_CONCAT(DISTINCT r.tipo_relacao ORDER BY r.tipo_relacao)'
            . '  FROM ato_relacoes r WHERE r.ato_id = a.id) AS relacoes'
            . ' FROM atos a JOIN ato_corpo c ON c.ato_id = a.id'
            . ' WHERE a.id IN (' . implode(', ', $marcas) . ')'
            . ' ORDER BY ' . self::ordem($f),
            $pi
        );

        return ['itens' => $itens, 'total' => $total];
    }

    /** @return array<string,mixed>|null */
    public static function ato(string $id): ?array
    {
        $ato = Banco::um(
            'SELECT a.*, c.texto, e.data_pub AS edicao_data, e.caderno,'
            . ' e.numero AS edicao_numero, e.paginas, e.url_pdf'
            . ' FROM atos a'
            . ' LEFT JOIN ato_corpo c ON c.ato_id = a.id'
            . ' LEFT JOIN edicoes e ON e.id = a.edicao_id'
            . ' WHERE a.id = :id',
            ['id' => $id]
        );
        if (!$ato) {
            return null;
        }

        $ato['naturezas'] = array_column(
            Banco::todos(
                'SELECT natureza, origem FROM ato_natureza WHERE ato_id = :id',
                ['id' => $id]
            ),
            'origem',
            'natureza'
        );
        $ato['ramos'] = array_column(
            Banco::todos(
                'SELECT ramo, origem FROM ato_ramo WHERE ato_id = :id',
                ['id' => $id]
            ),
            'origem',
            'ramo'
        );
        $ato['relacoes'] = Banco::todos(
            'SELECT tipo_relacao, ato_destino_texto, ato_destino_id, externo,'
            . ' parcial, dispositivo, origem'
            . ' FROM ato_relacoes WHERE ato_id = :id ORDER BY tipo_relacao',
            ['id' => $id]
        );
        // Quem alterou ou revogou este ato. É a pergunta que as pessoas fazem,
        // e ela se responde do outro lado da tabela.
        $ato['recebidas'] = Banco::todos(
            'SELECT r.tipo_relacao, r.parcial, r.dispositivo, r.origem,'
            . ' o.id, o.tipo, o.numero, o.data_pub'
            . ' FROM ato_relacoes r JOIN atos o ON o.id = r.ato_id'
            . ' WHERE r.ato_destino_id = :id ORDER BY o.data_pub DESC',
            ['id' => $id]
        );
        $ato['familia'] = self::familia($id);

        return $ato;
    }

    /**
     * A família de um ato: tudo que se liga a ele por alterações, revogações,
     * retificações, republicações e regulamentações, direta ou indiretamente,
     * nos dois sentidos. Só entram ligações já resolvidas para um ato do acervo.
     * Citação fica de fora de propósito: um decreto muito citado juntaria
     * metade do acervo numa família só.
     *
     * @return array{total:int,atos:array<int,array<string,mixed>>,ligacoes:array<string,array<int,array<string,mixed>>>}
     */
    public static function familia(string $id, int $limite = 60): array
    {
        $vazia = ['total' => 0, 'atos' => [], 'ligacoes' => []];
        // A produção roda MySQL 5.7, sem WITH RECURSIVE: a busca é em PHP, sobre
        // as ligações resolvidas (~2 mil linhas em 11/2026).
        // ponytail: lê todas as ligações a cada ficha; se passar de dezenas de
        // milhares, guardar um familia_id em ato_relacoes no cron.
        $vizinhos = [];
        foreach (Banco::todos(
            'SELECT ato_id, ato_destino_id FROM ato_relacoes'
            . " WHERE ato_destino_id IS NOT NULL AND externo = 0 AND tipo_relacao <> 'Cita'"
        ) as $l) {
            $vizinhos[$l['ato_id']][] = $l['ato_destino_id'];
            $vizinhos[$l['ato_destino_id']][] = $l['ato_id'];
        }
        // O conjunto de visitados faz a busca parar em ciclo (A altera B, B altera A).
        $visitados = [$id => true];
        $fila = [$id];
        while ($fila) {
            foreach ($vizinhos[array_pop($fila)] ?? [] as $v) {
                if (!isset($visitados[$v])) {
                    $visitados[$v] = true;
                    $fila[] = $v;
                }
            }
        }
        $ids = array_map('strval', array_keys($visitados));
        if (count($ids) < 2) {
            return $vazia;
        }

        // Os mais recentes primeiro cortam o excesso de uma família-estrela
        // (um decreto alterado 109 vezes); o próprio ato sempre fica.
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $atos = Banco::todos(
            'SELECT id, tipo, numero, ano, data_pub, orgao FROM atos WHERE id IN (' . $marcas . ')'
            . ' ORDER BY (id = ?) DESC, data_pub DESC, id LIMIT ' . $limite,
            [...$ids, $id]
        );
        // O corte já foi feito; na tela vale a ordem do tempo, mais novo primeiro.
        usort($atos, static fn (array $x, array $y): int => [$y['data_pub'], $y['id']] <=> [$x['data_pub'], $x['id']]);
        $mostrados = array_column($atos, 'id');
        $marcas = implode(',', array_fill(0, count($mostrados), '?'));
        $ligacoes = [];
        foreach (Banco::todos(
            'SELECT ato_id, ato_destino_id, tipo_relacao, parcial, dispositivo, origem'
            . ' FROM ato_relacoes WHERE ato_id IN (' . $marcas . ')'
            . ' AND ato_destino_id IN (' . $marcas . ") AND tipo_relacao <> 'Cita'",
            [...$mostrados, ...$mostrados]
        ) as $l) {
            $ligacoes[$l['ato_id']][] = $l;
        }

        return ['total' => count($ids), 'atos' => $atos, 'ligacoes' => $ligacoes];
    }

    /*
      PESSOAL DO DIA (/pessoal)

      Para quem cuida do RH e abre o Diário toda manhã: as matérias de pessoal da
      SECTI (com as subsecretarias) e das vinculadas numa edição, mais a matéria de
      outro órgão que decide um cargo delas (a lista do Governador, ato_entidade_cargo).
      "Pessoal" é a classificação automática por vocabulário (tools/vocabulario.py)
      e erra para os dois lados; a página diz isso. Nada aqui é novo para o público:
      é o mesmo texto da busca, já com o ID funcional mascarado.
    */
    /*
      Extrato (de contrato, termo, ata) sai: entra em "pessoal" pela "NOMEAÇÃO: Portaria" do gestor e
      pela matrícula dos fiscais. Medido em 25/11/2026: 75 das 385 matérias de 90 dias, nenhuma de
      contratação temporária. Se um dia vier contratação temporária publicada como extrato, ela some daqui.
    */
    private const PESSOAL_DO_SISTEMA = "(COALESCE(a.rotulo, '') NOT LIKE 'EXTRATO%' AND ((a.entidade_sistema IS NOT NULL"
        . " AND EXISTS (SELECT 1 FROM ato_natureza n WHERE n.ato_id = a.id AND n.natureza = 'pessoal'))"
        . ' OR EXISTS (SELECT 1 FROM ato_entidade_cargo ec WHERE ec.ato_id = a.id)))';

    /**
     * As matérias de pessoal do sistema numa data, por entidade, e à parte as de
     * pessoal de órgão de fora que citam a SECTI pelo nome: é assim que aparece a
     * cessão de um servidor para a pasta, publicada por quem cede.
     *
     * @return array{grupos: array<string, list<array<string,mixed>>>, total: int, citam: list<array<string,mixed>>}
     */
    public static function pessoalDoDia(string $data): array
    {
        $campos = 'a.id, a.tipo, a.numero, a.data_pub, a.orgao, a.unidade, a.ementa, a.rotulo, a.processo,'
            . ' a.entidade_sistema, a.pagina, LEFT(c.texto, 700) AS inicio';
        $ordem = ' ORDER BY CAST(a.pagina AS UNSIGNED), a.id';
        $itens = Banco::todos(
            "SELECT $campos, (SELECT GROUP_CONCAT(ec.entidade) FROM ato_entidade_cargo ec WHERE ec.ato_id = a.id) AS cargos"
            . ' FROM atos a JOIN ato_corpo c ON c.ato_id = a.id'
            . ' WHERE a.data_pub = :d AND ' . self::PESSOAL_DO_SISTEMA . $ordem,
            ['d' => $data]
        );
        $citam = Banco::todos(
            "SELECT $campos FROM atos a JOIN ato_corpo c ON c.ato_id = a.id"
            . " WHERE a.data_pub = :d AND a.entidade_sistema IS NULL AND COALESCE(a.rotulo, '') NOT LIKE 'EXTRATO%'"
            . " AND EXISTS (SELECT 1 FROM ato_natureza n WHERE n.ato_id = a.id AND n.natureza = 'pessoal')"
            . ' AND NOT EXISTS (SELECT 1 FROM ato_entidade_cargo ec WHERE ec.ato_id = a.id)'
            // A colação do texto ignora acento e caixa: "Ciencia" e "CIÊNCIA" casam também.
            . " AND (c.texto LIKE '%Ciência, Tecnologia e Inovação%' OR c.texto LIKE '%SECTI%')" . $ordem,
            ['d' => $data]
        );
        return ['grupos' => self::pessoalPorEntidade($itens), 'total' => count($itens), 'citam' => $citam];
    }

    /**
     * Cada matéria entra em toda entidade de que trata: a que a publicou e as que
     * têm cargo decidido nela. A lista que nomeia alguém na SECTI e outro no CECIERJ
     * aparece nas duas. Subsecretaria conta como SECTI; a ordem é a de ENTIDADES, e
     * entidade fora dela vai para o fim em vez de sumir.
     *
     * @param list<array<string,mixed>> $itens
     * @return array<string, list<array<string,mixed>>>
     */
    public static function pessoalPorEntidade(array $itens): array
    {
        $grupos = array_fill_keys(array_keys(self::ENTIDADES), []);
        foreach ($itens as $a) {
            $de = array_merge([(string) $a['entidade_sistema']], explode(',', (string) ($a['cargos'] ?? '')));
            $de = array_map(static fn (string $e): string => in_array($e, self::SUBSECRETARIAS, true) ? 'secti' : $e, $de);
            foreach (array_unique(array_filter($de)) as $e) {
                $grupos[$e][] = $a;
            }
        }
        return array_filter($grupos);
    }

    /**
     * As últimas edições até `$ate`, cada uma com quantas matérias de pessoal do
     * sistema trouxe (a mesma regra de `pessoalDoDia`, contada uma vez por matéria).
     *
     * @return array<string,int>  data => matérias, da mais recente para a mais antiga
     */
    public static function pessoalPorEdicao(string $ate, int $quantas = 10): array
    {
        $datas = array_column(Banco::todos(
            'SELECT DISTINCT data_pub FROM edicoes WHERE data_pub <= :ate ORDER BY data_pub DESC LIMIT ' . max(1, $quantas),
            ['ate' => $ate]
        ), 'data_pub');
        if (!$datas) {
            return [];
        }
        $n = array_column(Banco::todos(
            'SELECT a.data_pub, COUNT(*) AS n FROM atos a WHERE a.data_pub BETWEEN :de AND :ate AND '
            . self::PESSOAL_DO_SISTEMA . ' GROUP BY a.data_pub',
            ['de' => end($datas), 'ate' => $datas[0]]
        ), 'n', 'data_pub');
        $r = [];
        foreach ($datas as $d) {
            $r[$d] = (int) ($n[$d] ?? 0);
        }
        return $r;
    }

    /** @return array<int,string> */
    public static function tipos(): array
    {
        return array_column(
            Banco::todos(
                'SELECT tipo, COUNT(*) AS n FROM atos WHERE tipo IS NOT NULL'
                . ' GROUP BY tipo HAVING n > 1 ORDER BY n DESC LIMIT 14'
            ),
            'tipo'
        );
    }
}
