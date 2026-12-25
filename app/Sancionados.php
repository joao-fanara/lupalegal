<?php

/**
 * Fornecedores sancionados: cruza o cadastro federal (sancao_federal: CEIS e CNEP) com os contratos do SIGA.
 *
 * Responde duas perguntas que a ficha da empresa não responde sozinha:
 *   1. quais fornecedores do Estado têm sanção federal vigente — e quais delas alcançam o Estado do RJ;
 *   2. em quais deles o contrato foi ASSINADO DURANTE a sanção (o que merece verificação, porque
 *      contrato anterior à punição é história diferente).
 *
 * Leitura pura: não cria fator, não muda peso nem score. A regra de alcance é a mesma da ficha
 * (Empresas::alcancaEstado), para não existirem duas verdades sobre a mesma sanção.
 */
declare(strict_types=1);

final class Sancionados
{
    /** O contrato foi assinado depois do início da sanção? Compara só a data (AAAA-MM-DD). */
    public static function posterior(?string $contrato, ?string $inicio): bool
    {
        $c = substr((string) $contrato, 0, 10);
        $i = substr((string) $inicio, 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $c) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $i)) {
            return false;
        }
        return $c > $i;
    }

    /** Data civil válida; o campo pode trazer hora, mas a comparação é apenas por dia. */
    private static function dataCivil(?string $valor): ?string
    {
        if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T](?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d{1,6})?)?$/D', (string) $valor, $m)) {
            return null;
        }
        $d = $m[1];
        if (!checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4))) {
            return null;
        }
        return $d;
    }

    /**
     * Onde o contrato cai em relação ao intervalo da sanção: antes, durante ou depois.
     * Sem fim declarado, contrato a partir do início conta como durante (a sanção segue).
     * Datas ausentes (exceto fim), inválidas ou intervalo invertido devolvem 'indefinido'.
     */
    public static function periodoContrato(?string $contrato, ?string $inicio, ?string $fim): string
    {
        $c = self::dataCivil($contrato);
        $i = self::dataCivil($inicio);
        $f = self::dataCivil($fim);
        // Fim ausente não é fim malformado: não transformar este último em sanção sem prazo.
        if ($c === null || $i === null || ($fim !== null && $fim !== '' && $f === null)
            || ($f !== null && $f < $i)) {
            return 'indefinido';
        }
        if ($c < $i) {
            return 'antes';
        }
        if ($f !== null && $c > $f) {
            return 'depois';
        }
        return 'durante';
    }

    /**
     * Empresas com sanção federal vigente e ao menos um contrato no SIGA.
     * 'posterior' é o contrato assinado do início da sanção em diante. Como só entra sanção vigente, ele cai sempre durante ela;
     * "depois do fim" não existe aqui (até 22/12/2026 o filtro procurava isso e dava sempre zero).
     *
     * @param string $filtro todos|alcanca|posterior
     * @param int    $limite máximo de empresas devolvidas (as de maior valor primeiro)
     * @return array{linhas:list<array<string,mixed>>,resumo:array<string,int>}
     */
    public static function lista(string $filtro = 'todos', int $limite = 300): array
    {
        // Vigência igual à da ficha: fim no futuro, ou sem fim quando a categoria impede contratar.
        $vigente = "(s.fim IS NOT NULL AND s.fim >= CURDATE())"
            . " OR (s.fim IS NULL AND s.categoria REGEXP 'impediment|proibi|inidone|suspens')";

        $sql = 'SELECT s.id AS id_sancao, s.cnpj, s.cadastro, s.categoria, s.orgao, s.inicio, s.fim, s.abrangencia, s.uf, s.esfera,'
            . ' s.processo AS processo_sancao, c.fornecedor, c.unidade, c.data_contratacao, c.valor_total, c.processo'
            . ' FROM sancao_federal s JOIN siga_contrato c ON c.cnpj = s.cnpj'
            . ' WHERE s.tipo_pessoa = \'J\' AND (' . $vigente . ')'
            . ' AND c.data_contratacao IS NOT NULL AND (c.status IS NULL OR c.status NOT IN (\'Cancelado\', \'Rejeitado\'))';

        $porCnpj = [];
        foreach (Banco::todos($sql) as $r) {
            $cnpj = (string) $r['cnpj'];
            $alvo = &$porCnpj[$cnpj];
            if (!isset($alvo)) {
                $alvo = ['cnpj' => $cnpj, 'raiz' => substr($cnpj, 0, 8), 'nome' => (string) $r['fornecedor'],
                    'valor' => 0.0, 'contratos' => [], 'sancoes' => [], 'alcanca' => false, 'posterior' => false,
                    'periodo' => [], 'orgaos' => []];
            }
            $chaveContrato = (string) $r['processo'] . '|' . (string) $r['data_contratacao'] . '|' . (string) $r['valor_total'];
            if (!isset($alvo['contratos'][$chaveContrato])) {
                $alvo['contratos'][$chaveContrato] = true;
                $alvo['valor'] += (float) $r['valor_total'];
            }
            $alvo['orgaos'][(string) $r['unidade']] = true;

            // Um registro da fonte pode aparecer em vários contratos. Use sua PK, não o processo/data,
            // que podem coincidir em sanções distintas (inclusive CEIS e CNEP).
            $chaveSancao = (string) $r['id_sancao'];
            if (!isset($alvo['sancoes'][$chaveSancao])) {
                $alvo['sancoes'][$chaveSancao] = [
                    'cadastro' => (string) $r['cadastro'], 'categoria' => (string) $r['categoria'],
                    'orgao' => (string) $r['orgao'], 'inicio' => $r['inicio'], 'fim' => $r['fim'],
                    'alcanca' => Empresas::alcancaEstado($r),
                ];
            }
            if ($alvo['sancoes'][$chaveSancao]['alcanca']) {
                $alvo['alcanca'] = true;
                $periodo = self::periodoContrato($r['data_contratacao'], $r['inicio'], $r['fim']);
                // Se um dos registros indica vigência durante o contrato, preserve essa evidência.
                $ordem = ['indefinido' => 0, 'antes' => 1, 'depois' => 2, 'durante' => 3];
                $atual = $alvo['periodo'][$chaveContrato] ?? 'indefinido';
                if ($ordem[$periodo] > $ordem[$atual]) {
                    $alvo['periodo'][$chaveContrato] = $periodo;
                }
                if ($periodo === 'durante') {
                    $alvo['posterior'] = true;
                }
            }
            unset($alvo);
        }

        $linhas = [];
        foreach ($porCnpj as $a) {
            $a['n_contratos'] = count($a['contratos']);
            $a['orgaos'] = array_keys($a['orgaos']);
            $a['sancoes'] = array_values($a['sancoes']);
            $a['periodos'] = array_count_values(array_values($a['periodo']));
            unset($a['contratos'], $a['periodo']);
            $linhas[] = $a;
        }
        usort($linhas, static fn (array $x, array $y): int => $y['valor'] <=> $x['valor']);

        $resumo = [
            'empresas' => count($linhas),
            'alcancam' => count(array_filter($linhas, static fn (array $l): bool => $l['alcanca'])),
            'posteriores' => count(array_filter($linhas, static fn (array $l): bool => $l['posterior'])),
            'valor' => (float) array_sum(array_column($linhas, 'valor')),
        ];

        if ($filtro === 'alcanca') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => $l['alcanca']));
        } elseif ($filtro === 'posterior') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => $l['posterior']));
        }

        return ['linhas' => array_slice($linhas, 0, $limite), 'resumo' => $resumo];
    }

    /** Sanção do CADIM da ALERJ que alcança o Estado: inidoneidade e proibição de contratar. Suspensão, advertência e multa valem para o órgão que puniu. */
    public static function cadimAlcanca(string $tipo): bool
    {
        return Empresas::cadimAlcanca($tipo);
    }

    /** Aviso da seção e do bloco da ficha. $carga: data (AAAA-MM-DD) da última carga, ou null. */
    public static function cadimAviso(?string $carga): string
    {
        return 'Sanções do Cadastro de Inadimplentes da ALERJ, publicado no portal de transparência da Assembleia, lido em '
            . ($carga ? date('d/m/Y', (int) strtotime($carga)) : 'data não carregada')
            . '. Só pessoa jurídica: a página da ALERJ também traz pessoas físicas, que o Lupa não guarda.'
            . ' Suspensão vale para o órgão que puniu; inidoneidade e proibição de contratar alcançam o Estado.'
            . ' No score: inidoneidade e proibição vigentes contam como sanção vigente; as demais, como sanção anterior. Suspensão aplicada pela ALERJ não impede contrato com o Executivo.';
    }

    /** Vigente hoje: fim >= hoje; sem fim, vale a situação "Vigente" que a página mostrava no dia da carga. */
    public static function cadimVigente(?string $fim, ?string $situacao): bool
    {
        return $fim !== null && $fim !== '' ? substr($fim, 0, 10) >= date('Y-m-d') : strcasecmp(trim((string) $situacao), 'Vigente') === 0;
    }

    /** Sanção que alcança o Estado, vigente na data da assinatura do contrato e iniciada antes dela (fim vazio: vale a situação da carga). */
    public static function cadimPosterior(?string $contrato, ?string $inicio, ?string $fim, ?string $situacao): bool
    {
        if (!self::posterior($contrato, $inicio)) {
            return false;
        }
        return $fim !== null && $fim !== '' ? substr((string) $contrato, 0, 10) <= substr($fim, 0, 10) : strcasecmp(trim((string) $situacao), 'Vigente') === 0;
    }

    /**
     * Empresas com registro no CADIM da ALERJ (alerj_sancao) e ao menos um contrato válido no SIGA, uma linha por CNPJ. Leitura pura.
     * Lista todas as sanções do CNPJ (vigentes ou não), cada uma com `vigente` e `alcanca`.
     *
     * @param string $filtro todos|alcanca|posterior
     * @return array{linhas:list<array<string,mixed>>,resumo:array<string,mixed>}
     */
    public static function cadim(string $filtro = 'todos', int $limite = 300): array
    {
        $vazio = ['linhas' => [], 'resumo' => ['empresas' => 0, 'alcancam' => 0, 'posteriores' => 0, 'valor' => 0.0, 'cadim_pj' => 0, 'carga' => null, 'carregada' => false]];
        return self::tolerante(static fn (): array => self::montarCadim($filtro, $limite), $vazio);
    }

    /** Sanções do CADIM de uma raiz (8 dígitos), da mais recente à mais antiga, com `vigente` e `alcanca`. Sem a tabela, vazio. */
    public static function cadimPorRaiz(string $raiz): array
    {
        if (!preg_match('/^\d{8}$/', $raiz)) {
            return [];
        }
        return self::tolerante(static function () use ($raiz): array {
            $saida = [];
            foreach (Banco::todos('SELECT * FROM alerj_sancao WHERE cnpj LIKE ? ORDER BY inicio DESC, id_alerj DESC', [$raiz . '%']) as $r) {
                $r['vigente'] = self::cadimVigente($r['fim'], $r['situacao']);
                $r['alcanca'] = self::cadimAlcanca((string) $r['tipo']);
                $saida[] = $r;
            }
            return $saida;
        }, []);
    }

    /** Última carga do CADIM: ['data_extracao' => 'AAAA-MM-DD', 'linhas' => n (total lido)] ou null. Sem a tabela de controle, null. */
    public static function cadimCarga(): ?array
    {
        return self::tolerante(static fn (): ?array => Banco::um("SELECT data_extracao, linhas FROM siga_extracao WHERE arquivo = 'ALERJ-CADIM'"), null);
    }

    private static function montarCadim(string $filtro, int $limite): array
    {
        $sql = 'SELECT a.id_alerj, a.cnpj, a.tipo, a.situacao, a.processo AS processo_sancao, a.inicio, a.fim,'
            . ' c.fornecedor, c.unidade, c.data_contratacao, c.valor_total, c.processo'
            . ' FROM alerj_sancao a JOIN siga_contrato c ON c.cnpj = a.cnpj WHERE ' . Empresas::sigaValido('c.');
        $porCnpj = [];
        foreach (Banco::todos($sql) as $r) {
            $cnpj = (string) $r['cnpj'];
            $alvo = &$porCnpj[$cnpj];
            if (!isset($alvo)) {
                $alvo = ['cnpj' => $cnpj, 'raiz' => substr($cnpj, 0, 8), 'nome' => (string) $r['fornecedor'], 'valor' => 0.0,
                    'contratos' => [], 'sancoes' => [], 'alcanca' => false, 'posterior' => false, 'depois' => 0, 'orgaos' => [], 'pares' => []];
            }
            $chaveContrato = (string) $r['processo'] . '|' . (string) $r['data_contratacao'] . '|' . (string) $r['valor_total'];
            if (!isset($alvo['contratos'][$chaveContrato])) {
                $alvo['contratos'][$chaveContrato] = true;
                $alvo['valor'] += (float) $r['valor_total'];
            }
            $alvo['orgaos'][(string) $r['unidade']] = true;
            $id = (int) $r['id_alerj'];
            if (!isset($alvo['sancoes'][$id])) {
                $alvo['sancoes'][$id] = ['tipo' => (string) $r['tipo'], 'situacao' => (string) $r['situacao'], 'processo' => (string) $r['processo_sancao'],
                    'inicio' => $r['inicio'], 'fim' => $r['fim'], 'vigente' => self::cadimVigente($r['fim'], $r['situacao']),
                    'alcanca' => self::cadimAlcanca((string) $r['tipo'])];
            }
            $par = $chaveContrato . '|' . $id;
            if (!isset($alvo['pares'][$par]) && $alvo['sancoes'][$id]['alcanca'] && self::cadimPosterior($r['data_contratacao'], $r['inicio'], $r['fim'], $r['situacao'])) {
                $alvo['pares'][$par] = true;
                $alvo['posterior'] = true;
                $alvo['depois']++;
            }
            unset($alvo);
        }
        $linhas = [];
        foreach ($porCnpj as $a) {
            $a['n_contratos'] = count($a['contratos']);
            $a['orgaos'] = array_keys($a['orgaos']);
            $a['sancoes'] = array_values($a['sancoes']);
            usort($a['sancoes'], static fn (array $x, array $y): int => [(int) $y['alcanca'], (int) $y['vigente']] <=> [(int) $x['alcanca'], (int) $x['vigente']]);
            $a['alcanca'] = (bool) array_filter($a['sancoes'], static fn (array $s): bool => $s['alcanca']);
            unset($a['contratos'], $a['pares']);
            $linhas[] = $a;
        }
        usort($linhas, static fn (array $x, array $y): int => $y['valor'] <=> $x['valor']);
        $carga = self::cadimCarga();
        $resumo = [
            'empresas' => count($linhas),
            'alcancam' => count(array_filter($linhas, static fn (array $l): bool => $l['alcanca'])),
            'posteriores' => count(array_filter($linhas, static fn (array $l): bool => $l['posterior'])),
            'valor' => (float) array_sum(array_column($linhas, 'valor')),
            'cadim_pj' => (int) Banco::valor('SELECT COUNT(*) FROM alerj_sancao'),
            'carga' => $carga['data_extracao'] ?? null, 'carregada' => (int) Banco::valor('SELECT COUNT(*) FROM alerj_sancao') > 0,
        ];
        if ($filtro === 'alcanca') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => $l['alcanca']));
        } elseif ($filtro === 'posterior') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => $l['posterior']));
        }
        return ['linhas' => array_slice($linhas, 0, $limite), 'resumo' => $resumo];
    }

    /** Sem a migração 077 (tabela inexistente) devolve o padrão, sem quebrar a tela; qualquer outro erro do banco continua aparecendo. */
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
