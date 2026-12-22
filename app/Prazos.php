<?php

declare(strict_types=1);

/**
 * Sala de situação dos prazos contratuais do painel: o que vence, o que venceu, o que não tem vigência lida e o que está
 * inconsistente na origem.
 *
 * A fonte é o Diário já lido (`contratacao_instrumento`) e o PNCP. Não há tabela nova: o agrupamento é o mesmo de
 * `Contratacoes::agruparContratos` (um item por contrato ou ata, com o último instrumento que trouxe `fim`). O painel NÃO calcula saldo
 * de obra, medição ou pagamento: o extrato publica valor contratado, não execução. O que não tem fonte fica fora, com o
 * motivo escrito na tela.
 *
 * O cache é o de `Interno::emCache`, com a data do dia na chave (o "faltam N dias" muda à meia-noite) e a última edição do
 * Diário (carga nova troca o arquivo). `?atualizar=1` força o recálculo; a página não promete atualização de dois minutos
 * porque a carga é diária.
 */
final class Prazos
{
    /** A janela de atenção: vencidos nos últimos 90 dias e futuros em até 90 dias. */
    public const JANELA_DIAS = 90;
    /** Itens por página da tabela. */
    public const POR_PAGINA = 50;

    /**
     * Os dados da tela, do cache do dia.
     *
     * @return array{itens:list<array<string,mixed>>,resumo:array<string,int>,inconsistencias:list<array<string,mixed>>,
     *     pncp_inconsistentes:list<array<string,mixed>>,pncp_total:int,fontes:array<string,?string>,calculado:string}
     */
    public static function dados(string $pasta = '', bool $forcar = false): array
    {
        $fuso = new DateTimeZone('America/Sao_Paulo');
        $hoje = new DateTimeImmutable('today', $fuso);
        $pasta = isset(self::opcoesPastas()[$pasta]) ? $pasta : '';
        $chave = preg_replace('/[^a-z0-9-]/', '', strtolower($pasta)) ?: 'todas';
        // A chave leva o dia: "faltam 12 dias" não pode ser servido de ontem. O nome é saneado por Interno::emCache.
        // Relatório de auditoria de 07/12/2026: a seção do PNCP lia o cache do dia mesmo depois de uma carga nova do PNCP, do SIGA
        // ou da Receita. A chave leva também a data de cada fonte (o Diário já entra pela própria chave de Interno::emCache).
        $versao = substr(sha1(json_encode(self::fontes())), 0, 10) . '-a9';   // a9 (17/12/2026): um contrato por fornecedor; hexadecimal, para Interno::emCache apagar a versão anterior
        $d = Interno::emCache('prazos-' . $chave . '-' . $hoje->format('Ymd') . '-' . $versao, static fn (): array => self::calcular($pasta, $hoje), $forcar, 'prazos-' . $chave, false);   // false: o prazo do dia não pode vir de ontem (sem o cache velho do aquecimento)
        $d['calculado'] ??= (new DateTimeImmutable('now', $fuso))->format('d/m/Y H:i');
        return $d;
    }

    /**
     * Calcula a tela sem cache. Público para a prova e para o `?atualizar=1`.
     *
     * @return array<string,mixed>
     */
    public static function calcular(string $pasta, DateTimeImmutable $hoje): array
    {
        $pasta = isset(self::opcoesPastas()[$pasta]) ? $pasta : '';
        [$onde, $par] = self::consulta($pasta);
        $de = $hoje->modify('-90 days')->format('Y-m-d');
        $ate = $hoje->modify('+90 days')->format('Y-m-d');
        $par += ['de' => $de, 'ate' => $ate, 'hoje' => $hoje->format('Y-m-d')];
        $linhas = Banco::todos(
            'SELECT i.*, a.data_pub, a.entidade_sistema, a.orgao_slug, a.orgao, a.unidade'
            . ' FROM contratacao_instrumento i JOIN atos a ON a.id = i.ato_id'
            . ' WHERE ' . $onde
            . ' AND a.data_pub <= :hoje'
            . ' AND (i.fim IS NULL OR i.fim BETWEEN :de AND :ate'
            . ' OR (i.assinatura IS NOT NULL AND i.fim < i.assinatura)'
            . ' OR (i.inicio IS NOT NULL AND i.fim < i.inicio))'
            . ' ORDER BY a.data_pub DESC, i.ato_id, i.ordem',
            $par
        );
        // Relatório de auditoria de 07/12/2026: o filtro de fim vale por instrumento, e o aditivo que prorrogou para depois da
        // janela ficava de fora; o contrato agrupava com o fim antigo e aparecia "vencendo em até 30 dias". Traz o histórico
        // inteiro dos processos que entraram (mesmos filtros de pasta e de data de publicação) e só então agrupa.
        $processos = array_values(array_unique(array_filter(array_column($linhas, 'processo'))));
        if ($processos) {
            $vistos = [];
            foreach ($linhas as $l) { $vistos[$l['ato_id'] . ':' . $l['ordem']] = true; }
            foreach (array_chunk($processos, 500) as $lote) {
                $ph = [];
                $parLote = $par;
                foreach ($lote as $i => $proc) { $ph[] = ':proc' . $i; $parLote['proc' . $i] = $proc; }
                unset($parLote['de'], $parLote['ate']);
                $resto = Banco::todos(
                    'SELECT i.*, a.data_pub, a.entidade_sistema, a.orgao_slug, a.orgao, a.unidade'
                    . ' FROM contratacao_instrumento i JOIN atos a ON a.id = i.ato_id'
                    . ' WHERE ' . $onde . ' AND a.data_pub <= :hoje AND i.processo IN (' . implode(',', $ph) . ')',
                    $parLote
                );
                foreach ($resto as $l) {
                    if (!isset($vistos[$l['ato_id'] . ':' . $l['ordem']])) { $vistos[$l['ato_id'] . ':' . $l['ordem']] = true; $linhas[] = $l; }
                }
            }
        }
        foreach ($linhas as &$l) {
            if ($l['entidade_sistema'] === null && !empty($l['orgao_slug'])) {
                $l['entidade_sistema'] = Empresas::canonico((string) $l['orgao_slug']);
            }
        }
        unset($l);

        $itens = [];
        foreach (Contratacoes::agruparPorFornecedor($linhas, $hoje) as $g) {   // A9: a ata de vários fornecedores, um por fornecedor
            $g['continuado'] = self::servicoContinuado($g['objeto'] ?? null);
            $g['obra'] = Empresas::categoriaObjeto($g['objeto'] ?? null) === 'obras';
            $g['inconsistencia'] = self::inconsistenciaDatas($g);
            // Com o histórico inteiro, a vigência do grupo pode ter saído da janela (aditivo que prorrogou): sai da tela.
            if ($g['fim'] !== null && $g['inconsistencia'] === null && ($g['fim'] < $de || $g['fim'] > $ate)) {
                continue;
            }
            $itens[] = $g;
        }

        $inconsistencias = array_values(array_filter($itens, static fn (array $i): bool => $i['inconsistencia'] !== null));
        usort($inconsistencias, static fn (array $a, array $b): int => [(string) ($b['fim'] ?? ''), (string) $b['chave']] <=> [(string) ($a['fim'] ?? ''), (string) $a['chave']]);

        $pncp = [];
        $pncpTotal = 0;
        try {
            $pncp = self::pncpInconsistentes();
            $pncpTotal = self::totalPncpInconsistentes();
        } catch (\Throwable) {
            // Instalação antiga, sem a tabela do PNCP: a seção fica vazia e a tela continua abrindo.
        }

        return [
            'itens' => $itens,
            'resumo' => self::resumo($itens),
            'inconsistencias' => $inconsistencias,
            'pncp_inconsistentes' => $pncp,
            'pncp_total' => $pncpTotal,
            'fontes' => self::fontes(),
            'calculado' => (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('d/m/Y H:i'),
        ];
    }

    /**
     * As pastas do filtro: todas as reconhecidas, mais os atalhos "SECTI e vinculadas" e "Só SECTI".
     * A página é restrita; a pública `/prazos` usa a mesma lista de pastas (Empresas::pastasReconhecidas), com o recorte
     * "Todo o governo" por padrão (04/12/2026).
     *
     * @return array<string,string> slug => rótulo
     */
    public static function opcoesPastas(): array
    {
        static $opcoes = null;
        if ($opcoes !== null) {
            return $opcoes;
        }
        $opcoes = ['' => 'Todas as pastas', 'sistema' => 'SECTI e vinculadas', 'secti' => 'SECTI'];
        foreach (Acervo::ENTIDADES as $k => $nome) {
            if ($k !== 'secti' && $k !== 'varias') {
                $opcoes[$k] = $nome;
            }
        }
        return $opcoes += Empresas::pastasReconhecidas();
    }

    /**
     * O WHERE do recorte. `sistema` = SECTI + vinculadas; `secti` = só a pasta; uma pasta do Estado = o grupo de
     * grafias (`orgao_slug`) daquela pasta; vazio = todas as pastas reconhecidas.
     *
     * @return array{0:string,1:array<string,string>}
     */
    private static function consulta(string $pasta): array
    {
        if ($pasta === 'sistema') {
            return ['a.entidade_sistema IS NOT NULL', []];
        }
        if ($pasta !== '' && isset(Acervo::ENTIDADES[$pasta]) && $pasta !== 'varias') {
            return Acervo::ondeEntidade($pasta);
        }
        if ($pasta !== '') {
            $par = [];
            $ph = [];
            foreach (Empresas::slugsDaPasta($pasta) as $i => $slug) {
                $k = 'p' . $i;
                $ph[] = ':' . $k;
                $par[$k] = $slug;
            }
            if ($ph) {
                return ['a.entidade_sistema IS NULL AND a.orgao_slug IN (' . implode(',', $ph) . ')', $par];
            }
        }

        // Todas as pastas reconhecidas: a SECTI (entidade_sistema) e as demais pelo grupo de grafias do órgão.
        $par = [];
        $ph = [];
        foreach (self::slugsReconhecidos() as $i => $slug) {
            $k = 'p' . $i;
            $ph[] = ':' . $k;
            $par[$k] = $slug;
        }
        return [$ph
            ? '(a.entidade_sistema IS NOT NULL OR a.orgao_slug IN (' . implode(',', $ph) . '))'
            : 'a.entidade_sistema IS NOT NULL', $par];
    }

    /**
     * Todos os slugs de pasta que o painel reconhece como órgão do Estado. A lista vem de `Empresas::pastas()`, a mesma
     * dos filtros de contratos e da aba Órgãos; pasta fora dela não entra no "Todas".
     *
     * @return list<string>
     */
    private static function slugsReconhecidos(): array
    {
        static $slugs = null;
        if ($slugs !== null) {
            return $slugs;
        }
        $mapa = [];
        foreach (Empresas::pastas() as $p) {
            if (!Empresas::pastaReconhecida($p['slug'])) {
                continue;
            }
            foreach (Empresas::slugsDaPasta($p['slug']) as $slug) {
                $mapa[$slug] = true;
            }
        }
        return $slugs = array_keys($mapa);
    }

    /** Texto do objeto diz, de forma explícita, que o serviço é continuado. Pura; não é classificação jurídica. */
    public static function servicoContinuado(?string $objeto): bool
    {
        $t = ' ' . trim((string) preg_replace('/\s+/u', ' ', mb_strtolower((string) $objeto))) . ' ';
        // "serviço(s) continuado(s)", "serviço(s) contínuo(s)", com "de natureza" no meio, e "execução continuada".
        return preg_match('/\bservi[cç]os?\s+(?:de\s+)?(?:natureza\s+)?(?:continuad[oa]s?|cont[ií]nu[oa]s?)\b/u', $t) === 1
            || preg_match('/\bexecu[cç][aã]o\s+continuada\b/u', $t) === 1;
    }

    /**
     * A inconsistência de data do item, se houver. Usa o instrumento que forneceu a vigência (um aditivo pode ter
     * assinatura posterior à do original; comparar com a do original daria falso positivo). Pura.
     */
    public static function inconsistenciaDatas(array $item): ?string
    {
        $fim = $item['fim'] ?? null;
        if (!$fim) {
            return null;
        }
        $fonte = $item['vigencia'] ?? $item['ultimo'] ?? [];
        $assinatura = $fonte['assinatura'] ?? null;
        $inicio = $fonte['inicio'] ?? null;
        if ($assinatura && $fim < $assinatura) {
            return 'fim anterior à assinatura (' . data_br($assinatura) . ')';
        }
        if ($inicio && $fim < $inicio) {
            return 'fim anterior ao início (' . data_br($inicio) . ')';
        }
        return null;
    }

    /**
     * Contagens da tela. `ate30`/`ate60`/`ate90` são cumulativos (até 30 está contido em até 60). `vencidos90` são os
     * vencidos nos últimos 90 dias; o que venceu antes disso fica fora da consulta (a tela é de atenção corrente).
     *
     * @param list<array<string,mixed>> $itens
     * @return array<string,int>
     */
    public static function resumo(array $itens): array
    {
        $r = ['total' => 0, 'vencidos90' => 0, 'ate30' => 0, 'ate60' => 0, 'ate90' => 0,
            'sem_prazo' => 0, 'rescindidos' => 0, 'continuados90' => 0, 'obras90' => 0, 'inconsistentes' => 0];
        foreach ($itens as $i) {
            if (!empty($i['inconsistencia'])) {
                // A data inconsistente impede o alerta (manual, 25): conta só como inconsistência, não como vencimento
                // (relatório de auditoria de 07/12/2026: entrava também em "até 30 dias").
                $r['inconsistentes']++;
            }
            if (($i['situacao'] ?? '') === 'rescindido') {
                $r['rescindidos']++;
                continue;
            }
            $r['total']++;
            if (($i['situacao'] ?? '') === 'sem_prazo') {
                $r['sem_prazo']++;
            }
            if (!empty($i['inconsistencia'])) {
                continue;
            }
            $dias = $i['dias'] ?? null;
            if ($dias !== null) {
                if ($dias < 0 && $dias >= -self::JANELA_DIAS) {
                    $r['vencidos90']++;
                }
                if ($dias >= 0 && $dias <= 30) {
                    $r['ate30']++;
                }
                if ($dias >= 0 && $dias <= 60) {
                    $r['ate60']++;
                }
                if ($dias >= 0 && $dias <= 90) {
                    $r['ate90']++;
                }
                if ($dias >= -self::JANELA_DIAS && $dias <= self::JANELA_DIAS) {
                    if (!empty($i['continuado'])) {
                        $r['continuados90']++;
                    }
                    if (!empty($i['obra'])) {
                        $r['obras90']++;
                    }
                }
            }
        }
        return $r;
    }

    /** Filtros da URL, já validados. `janela=90` é o padrão; `recorte=sistema` é o padrão. */
    public static function filtros(array $entrada): array
    {
        $t = static fn (string $k): string => isset($entrada[$k]) && is_scalar($entrada[$k]) ? trim((string) $entrada[$k]) : '';
        $pasta = $t('pasta');
        return [
            'janela' => in_array($t('janela'), ['30', '60', '90', 'vencidos', 'sem'], true) ? $t('janela') : '90',
            'tipo' => in_array($t('tipo'), ['contrato', 'ata'], true) ? $t('tipo') : '',
            'continuado' => $t('continuado') === '1',
            'obra' => $t('obra') === '1',
            'q' => mb_substr($t('q'), 0, 120),
            'pagina' => max(1, min(10000, (int) $t('pagina'))),
            'pasta' => isset(self::opcoesPastas()[$pasta]) ? $pasta : '',
        ];
    }

    /**
     * Aplica os filtros, sem paginar. A janela de 90 inclui os vencidos recentes e os futuros; `vencidos` só os
     * recentes; `sem` só a vigência não lida.
     *
     * @param list<array<string,mixed>> $itens
     * @return list<array<string,mixed>>
     */
    public static function selecionar(array $itens, array $f): array
    {
        $janela = $f['janela'];
        $lista = [];
        foreach ($itens as $i) {
            if (($i['situacao'] ?? '') === 'rescindido' || !empty($i['inconsistencia'])) {
                continue;   // data inconsistente impede o alerta: fica só na lista de inconsistências
            }
            $dias = $i['dias'] ?? null;
            $naJanela = $dias !== null && $dias >= -self::JANELA_DIAS && $dias <= self::JANELA_DIAS;
            $ok = match ($janela) {
                '30' => $dias !== null && $dias >= 0 && $dias <= 30,
                '60' => $dias !== null && $dias >= 0 && $dias <= 60,
                '90' => $naJanela,
                'vencidos' => $dias !== null && $dias < 0 && $dias >= -self::JANELA_DIAS,
                'sem' => ($i['situacao'] ?? '') === 'sem_prazo',
                default => true,
            };
            if (!$ok || ($f['tipo'] !== '' && ($i['tipo'] ?? '') !== $f['tipo'])
                || (!empty($f['continuado']) && empty($i['continuado'])) || (!empty($f['obra']) && empty($i['obra']))
                || !self::contem($i, (string) $f['q'])) {
                continue;
            }
            $lista[] = $i;
        }

        usort($lista, static function (array $a, array $b): int {
            $da = $a['dias'] ?? null;
            $db = $b['dias'] ?? null;
            // Vencidos primeiro (o mais recente antes), depois futuros (o mais próximo antes), depois sem vigência.
            $ga = ($a['situacao'] ?? '') === 'vencido' ? 0 : ($da === null ? 2 : 1);
            $gb = ($b['situacao'] ?? '') === 'vencido' ? 0 : ($db === null ? 2 : 1);
            if ($ga !== $gb) {
                return $ga <=> $gb;
            }
            if ($ga === 0) {
                return (int) $db <=> (int) $da;
            }
            if ($ga === 2) {
                return [(string) ($a['numero'] ?? ''), (string) $a['chave']] <=> [(string) ($b['numero'] ?? ''), (string) $b['chave']];
            }
            return (int) $da <=> (int) $db;
        });

        return $lista;
    }

    /**
     * Aplica os filtros e pagina a lista.
     *
     * @param list<array<string,mixed>> $itens
     * @return array{itens:list<array<string,mixed>>,total:int,pagina:int,paginas:int}
     */
    public static function filtrar(array $itens, array $f): array
    {
        $lista = self::selecionar($itens, $f);
        $total = count($lista);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, (int) $f['pagina']), $paginas);
        return ['itens' => array_slice($lista, ($pagina - 1) * self::POR_PAGINA, self::POR_PAGINA), 'total' => $total,
            'pagina' => $pagina, 'paginas' => $paginas];
    }

    /**
     * Contagem por mês de fim e por faixa de urgência, para o gráfico de barras empilhadas. Pura.
     * Meses fora da janela de -2 a +3 meses e itens sem fim ficam em `fora`.
     *
     * @param list<array<string,mixed>> $itens
     * @return array{meses:list<array{chave:string,rotulo:string,total:int,faixas:array<string,int>}>,total:int,fora:int,max:int}
     */
    public static function porMes(array $itens, DateTimeImmutable $hoje, int $meses = 6): array
    {
        $meses = max(1, min(12, $meses));
        $inicio = $hoje->modify('first day of this month')->modify('-2 months');
        $mapa = [];
        $chaves = [];
        $rotulos = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        for ($n = 0; $n < $meses; $n++) {
            $m = $inicio->modify('+' . $n . ' months');
            $chave = $m->format('Y-m');
            $chaves[$chave] = true;
            $mapa[$chave] = ['chave' => $chave, 'rotulo' => $rotulos[(int) $m->format('n') - 1] . '/' . $m->format('Y'),
                'total' => 0, 'faixas' => ['vencido' => 0, 'alerta' => 0, 'medio' => 0, 'baixo' => 0]];
        }
        $total = 0;
        $fora = 0;
        foreach ($itens as $i) {
            $fim = (string) ($i['fim'] ?? '');
            $chave = substr($fim, 0, 7);
            $dias = $i['dias'] ?? null;
            if ($fim === '' || $dias === null || !isset($chaves[$chave])) {
                $fora++;
                continue;
            }
            $faixa = $dias < 0 ? 'vencido' : ($dias <= 30 ? 'alerta' : ($dias <= 60 ? 'medio' : ($dias <= 90 ? 'baixo' : 'fora')));
            if ($faixa === 'fora') {
                $fora++;
                continue;
            }
            $mapa[$chave]['faixas'][$faixa]++;
            $mapa[$chave]['total']++;
            $total++;
        }
        $max = 1;
        foreach ($mapa as $m) {
            $max = max($max, $m['total']);
        }
        return ['meses' => array_values($mapa), 'total' => $total, 'fora' => $fora, 'max' => $max];
    }

    /** Busca por palavras em número, objeto, partes, processo e entidade. Sem acento e sem caixa. */
    private static function contem(array $i, string $q): bool
    {
        if ($q === '') {
            return true;
        }
        $alvo = Empresas::semAcento(mb_strtolower(implode(' ', array_map('strval', [
            $i['numero'] ?? '', $i['objeto'] ?? '', $i['partes'] ?? '', $i['processo'] ?? '', $i['entidade'] ?? '',
        ]))));
        foreach (preg_split('/\s+/u', Empresas::semAcento(mb_strtolower($q))) ?: [] as $w) {
            if ($w !== '' && !str_contains($alvo, $w)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Endereço da tela com os filtros atuais, menos os padrões. `atualizar` nunca é herdado: só o botão o acrescenta.
     */
    public static function url(array $f, array $mudancas = []): string
    {
        $q = array_merge(array_diff_key($f, ['atualizar' => 1]), $mudancas);
        if (($q['janela'] ?? '90') === '90') {
            unset($q['janela']);
        }
        if (($q['pasta'] ?? '') === '') {
            unset($q['pasta']);
        }
        foreach (['tipo', 'q'] as $k) {
            if (($q[$k] ?? '') === '') {
                unset($q[$k]);
            }
        }
        if (empty($q['continuado'])) {
            unset($q['continuado']);
        }
        if (empty($q['obra'])) {
            unset($q['obra']);
        }
        if (($q['pagina'] ?? 1) <= 1) {
            unset($q['pagina']);
        }
        return '/painel/prazos' . ($q ? '?' . http_build_query($q) : '');
    }

    /** Os registros do PNCP com publicação anterior à assinatura (o mesmo critério de PncpPublicacao::atraso). */
    public static function pncpInconsistentes(int $limite = 20): array
    {
        $limite = max(1, min(100, $limite));
        return Banco::todos(
            'SELECT numero_controle, processo, fornecedor_nome, objeto, assinatura, publicacao, unidade_nome'
            . ' FROM pncp_contrato WHERE tipo = :tipo AND assinatura IS NOT NULL AND publicacao IS NOT NULL'
            . ' AND DATE(publicacao) < assinatura ORDER BY assinatura DESC, numero_controle LIMIT ' . $limite,
            ['tipo' => PncpPublicacao::TIPO]
        );
    }

    /** Quantos registros do PNCP têm publicação anterior à assinatura. */
    public static function totalPncpInconsistentes(): int
    {
        return (int) Banco::valor(
            'SELECT COUNT(*) FROM pncp_contrato WHERE tipo = :tipo AND assinatura IS NOT NULL AND publicacao IS NOT NULL'
            . ' AND DATE(publicacao) < assinatura',
            ['tipo' => PncpPublicacao::TIPO]
        );
    }

    /**
     * Datas de cada base. `null` quando a tabela está vazia ou a consulta falha: a tela escreve "sem data", não inventa.
     *
     * @return array<string,?string>
     */
    public static function fontes(): array
    {
        $siga = $pncp = $receita = [];
        try {
            $siga = Banco::um('SELECT MAX(data_extracao) AS extracao, MAX(carregado_em) AS carregado FROM siga_extracao') ?: [];
            $pncp = Banco::um('SELECT MAX(coletado) AS coletado FROM pncp_contrato') ?: [];
            $receita = Banco::um('SELECT MAX(edicao) AS edicao FROM empresa_receita') ?: [];
        } catch (\Throwable) {
            // Instalação antiga, sem a tabela: a tela mostra "sem data" em vez de não abrir.
        }
        return [
            'diario' => Acervo::ultimaEdicao(),
            'siga' => $siga['extracao'] ?? null,
            'siga_carregado' => $siga['carregado'] ?? null,
            'pncp' => $pncp['coletado'] ?? null,
            'receita' => $receita['edicao'] ?? null,
        ];
    }
}
