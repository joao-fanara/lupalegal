<?php
declare(strict_types=1);

/**
 * Método de leitura de casos (docs/indicios/metodo.md, RF-MET-1 a RF-MET-6, AD-MET-1).
 *
 * Não recalcula sinal nenhum: lê os fatores de Empresas::riscos, os alertas de contexto (série de inexigibilidade, fora do ramo, preço por
 * unidade) e quatro contradições novas, e os traduz em ACHADOS de quatro partes (fato, raridade, explicações legítimas com o documento
 * que decide, família), com grau (anotação ou pista) e, por fornecedor, o grau do caso (padrão: pistas de 3 ou mais famílias em 24 meses).
 * As taxas de base saem da mesma passada sobre todos os fornecedores e ficam em cache. O sistema afirma o fato e o quanto ele é raro;
 * não afirma irregularidade.
 */
final class Leitura
{
    /** Palavras que o sistema não escreve afirmando um fato (metodo.md, seção 3). Um teste varre os textos gerados. */
    public const VOCABULARIO_PROIBIDO = ['fraude', 'superfaturamento', 'direcionamento', 'desvio', 'propina', 'conluio', 'esquema'];

    /** Raridade máxima, em % dos fornecedores, para um achado ser pista (acima disso é anotação). */
    public const LIMITE_PISTA = 10.0;
    /** Janela do padrão, em meses. */
    public const JANELA_MESES = 24;
    /** Famílias de achados que o método conta; "materialidade" (valor contratado) é contexto e nunca conta. */
    public const NOMES_FAMILIA = ['preço', 'modalidade', 'cadastro', 'rede', 'tempo', 'contradição', 'materialidade'];

    /**
     * Família de cada achado (metodo.md, seção 2): fatores de Empresas::PESOS (empresa) e alertas de contexto. Sinais da mesma família não
     * se somam. Escolhas fora da tabela do método, para revisão: concentracao em "tempo" (contratos em sequência na mesma unidade);
     * heterogeneo em "cadastro" (CNAE incompatível); contato_mesmo_orgao e os concorrentes ligados em "rede"; socio_perto_contrato em "tempo";
     * valor_alto e valor_medio em "materialidade" (só contexto).
     */
    public const FAMILIAS = [
        // preço
        'preco_salto' => 'preço', 'preco_igual' => 'preço', 'preco_acima_mediana' => 'preço',
        // modalidade
        'serie_inexigibilidade' => 'modalidade', 'dispensa_em_serie' => 'modalidade', 'fracionamento' => 'modalidade', 'emergencia_repetida' => 'modalidade',
        // cadastro
        'fora_do_ramo' => 'cadastro', 'heterogeneo' => 'cadastro', 'recem_aberta' => 'cadastro', 'situacao' => 'cadastro',
        'capital_irrisorio' => 'cadastro', 'cnpj_divergente' => 'cadastro',
        // rede
        'sancao_vigente' => 'rede', 'condenada_lei_12846' => 'rede', 'sancao_outro_ente' => 'rede', 'sancao_anterior' => 'rede',
        'socio_sancionado' => 'rede', 'sucede_sancionada' => 'rede', 'sucessao' => 'rede', 'servidor_mesmo' => 'rede', 'servidor' => 'rede',
        'ex_servidor' => 'rede', 'socio_mesmo_orgao' => 'rede', 'contato_mesmo_orgao' => 'rede', 'concorrente_ligado_dono' => 'rede',
        'concorrente_ligado_contato' => 'rede',
        // tempo
        'escalada' => 'tempo', 'concentracao' => 'tempo', 'socio_perto_contrato' => 'tempo',
        // contradição
        'porte_contratado' => 'contradição', 'divergencia_siga_pncp' => 'contradição', 'divergencia_diario_siga' => 'contradição',
        // contexto de materialidade
        'valor_alto' => 'materialidade', 'valor_medio' => 'materialidade',
    ];

    /** Título dos alertas de contexto (os fatores usam o rótulo de Empresas::PESOS). */
    public const TITULOS_ALERTAS = [
        'serie_inexigibilidade' => 'Inexigibilidade em série', 'fora_do_ramo' => 'Contrato fora do ramo principal',
        'preco_salto' => 'Salto de preço por unidade', 'preco_igual' => 'Mesmo preço por unidade em fornecedores diferentes',
        'preco_acima_mediana' => 'Preço por unidade acima da mediana do Estado', 'porte_contratado' => 'Porte declarado contra valor contratado',
        'divergencia_siga_pncp' => 'Valor do contrato diferente entre o SIGA e o PNCP', 'divergencia_diario_siga' => 'Valor do extrato do Diário diferente do SIGA',
        'socio_perto_contrato' => 'Sócio que entra perto de um contrato grande', 'emergencia_repetida' => 'Emergência repetida na mesma unidade',
    ];

    /**
     * Roteiro dos alertas de contexto, no formato de Empresas::ROTEIRO: [explicação legítima provável, o que resolve, onde].
     * Os fatores do score usam Empresas::ROTEIRO['empresa'].
     */
    public const ROTEIRO_ALERTAS = [
        'serie_inexigibilidade' => ['Fornecedor único ou profissional de notória especialização que várias unidades precisam ao mesmo tempo (Lei 14.133, art. 74); a empresa pode ter mais de uma atividade',
            'Justificativa de inexigibilidade de cada contrato (exclusividade, notória especialização), a pesquisa de preços e se as unidades compraram o mesmo objeto cada uma por conta própria',
            'Processo de cada contratação (SEI), justificativa de inexigibilidade e SIGA'],
        'fora_do_ramo' => ['Empresa com mais de uma atividade registrada: o CNAE secundário cobre o objeto e o contrato é compatível com o ramo declarado',
            'Atestados de capacidade técnica da habilitação para o objeto contratado e a justificativa da escolha do fornecedor',
            'Processo de contratação (SEI) e Receita (CNAE principal e secundários)'],
        'preco_salto' => ['Curso ou item diferente sob o mesmo código de catálogo (outra carga horária, outro conteúdo, outra modalidade), preço de tabela pública do fornecedor que mudou, ou pacote que passou a incluir mais itens',
            'Termo de Referência com a descrição e a carga horária de cada compra, a pesquisa de preços e a proposta da empresa nas duas compras',
            'Processo de cada contratação (SEI) e SIGA (itens do contrato)'],
        'preco_igual' => ['Preço de tabela pública ou de ata de registro de preços compartilhada, que leva empresas diferentes ao mesmo valor',
            'Pesquisa de preços, propostas das duas empresas e a tabela pública ou a ata que fixa o preço',
            'Processo de cada contratação (SEI), ata de registro de preços e SIGA'],
        'preco_acima_mediana' => ['Item com especificação diferente da maioria das compras sob o mesmo código (marca, apresentação, embalagem, entrega parcelada) ou compra pequena a preço de varejo',
            'Especificação do item no Termo de Referência, pesquisa de preços do processo e proposta da empresa',
            'Processo (SEI) e SIGA (itens e mediana do Estado)'],
        'porte_contratado' => ['Cadastro de porte desatualizado na Receita (a empresa cresceu e não foi reenquadrada), ou contrato plurianual ou de registro de preços cujo valor global cai inteiro no ano da contratação sem ser receita do ano',
            'DEFIS ou ECF do ano e a declaração de enquadramento como ME ou EPP apresentada na habilitação',
            'Processo de contratação (SEI) e Receita (porte)'],
        'divergencia_siga_pncp' => ['Aditivo ou reajuste lançado só em um dos sistemas, valor estimado publicado no lugar do contratado, o SIGA registrar o valor estimado e o PNCP o contratado, com o desconto da disputa, ou item cadastrado depois',
            'Contrato assinado (termo inicial) com o valor original e os termos aditivos, para dizer qual cadastro está certo',
            'Processo (SEI), SIGA e PNCP'],
        'divergencia_diario_siga' => ['Extrato com valor global ou estimado, ou de termo aditivo, contra o valor original dos itens no SIGA; erro de digitação no extrato',
            'Contrato assinado, extrato publicado e a planilha de itens do SIGA',
            'Diário Oficial, processo (SEI) e SIGA'],
        'socio_perto_contrato' => ['Coincidência: sucessão familiar, entrada de investidor ou reorganização societária sem relação com o contrato',
            'Alteração contratual na Junta Comercial, com a data e o motivo da entrada, e a data da habilitação no processo',
            'Junta Comercial e Receita (quadro de sócios)'],
        'emergencia_repetida' => ['Licitação regular atrasada ou deserta, que obriga a contratar de novo em caráter emergencial, ou emergências distintas, cada uma por uma situação diferente',
            'Termo de referência e justificativa da emergência de cada rodada: a Lei 14.133, art. 75, VIII, limita a contratação a um ano e veda recontratar a mesma empresa pelo mesmo inciso na mesma situação',
            'Processo de cada contratação (SEI), justificativa da emergência e SIGA'],
    ];

    /** Natureza da empresa avaliada na leitura por empresa e na por órgão: sociedade empresária (2xxx), fundação privada (3069) e associação privada (3999); decisão de 16/12/2026. */
    private const NATUREZA_AVALIADA = "(r.natureza LIKE '2%' OR r.natureza IN ('3069', '3999'))";

    /** Sinais que não valem para fundação e associação (ruído próprio de entidade sem fins lucrativos): capital zero é normal, o QSA de associação é a diretoria de cada mandato. */
    public const SEM_FINS_NAO_VALE = ['capital_irrisorio', 'porte_contratado', 'socio_perto_contrato'];

    /** Acrescentado às explicações e ao documento dos achados de modalidade de fundação e associação (natureza 3xxx). */
    public const ROTEIRO_SEM_FINS = ['fundação de apoio contratada por dispensa para pesquisa, ensino ou desenvolvimento institucional (art. 75, XV, da Lei 14.133; art. 29, VII, da Lei 13.303), ou parceria com organização da sociedade civil (Lei 13.019) ou contrato de gestão com organização social',
        'estatuto, registro ou credenciamento como fundação de apoio, plano de trabalho e prestação de contas'];

    /** Aviso fixo da ficha de caso. */
    public const AVISO = 'Indício para verificação, não acusação. O sistema afirma o fato e o quanto ele é raro; não afirma irregularidade.';
    /** "Padrão" em palavras simples, para as telas (16/12/2026: o termo do método não se explica sozinho). */
    public const PADRAO_EMPRESA = 'Em palavras simples: cada sinal sozinho (um preço fora da curva, contratações seguidas sem licitação, um cadastro que não combina com o contrato) costuma ter explicação comum e fica como pista. Padrão é quando sinais de três tipos diferentes aparecem na mesma empresa em até 24 meses um do outro, o que acontece com poucas empresas e por isso merece conferência. Anotação é um fato registrado que não é raro. Padrão vigente é aquele em que os sinais ainda valem hoje; padrão encerrado é o que convergiu no passado e já não vale, e fica na lista só para consulta.';
    public const PADRAO_ORGAO = 'Em palavras simples: cada sinal sozinho (gasto concentrado em poucos fornecedores, muita compra sem licitação, fornecedores já em padrão, compra fora do comum para a unidade) costuma ter explicação e fica como pista. Padrão é quando sinais de três tipos diferentes aparecem na mesma unidade nos últimos 24 meses, o que acontece com poucas unidades e por isso merece conferência.';

    /** Pasta dos relatórios em JSON. */
    public static function pastaRelatorios(): string
    {
        return RAIZ . '/app/dados/relatorios';
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Puro: graus, padrão, raridade
    // ---------------------------------------------------------------------------------------------------------------

    /** O achado é anotação por natureza (não vira pista por mais raro que seja): sócio perto do contrato, fator de peso 0 (contexto) e materialidade. */
    public static function anotacaoPorNatureza(string $id): bool
    {
        return $id === 'socio_perto_contrato' || (self::FAMILIAS[$id] ?? '') === 'materialidade' || (isset(Empresas::PESOS[$id]) && Empresas::PESOS[$id][0] === 0);
    }

    /** 'pista' se a raridade é de 10% ou menos e o achado não é anotação por natureza; senão 'anotacao'. */
    public static function grau(string $id, float $pct): string
    {
        return $pct <= self::LIMITE_PISTA && !self::anotacaoPorNatureza($id) ? 'pista' : 'anotacao';
    }

    /** Raridade [n, base, pct] com duas casas. */
    public static function raridade(int $n, int $base): array
    {
        return [$n, $base, $base > 0 ? round(100 * $n / $base, 2) : 100.0];
    }

    /** Famílias com pista valendo na data t: o achado já valia (desde <= t) e a última evidência está a 24 meses ou menos (t <= ate + 24 meses). Puro. */
    private static function familiasEm(array $eventos, string $t): int
    {
        $familias = [];
        foreach ($eventos as $e) {
            if ($e[0] <= $t && $t <= self::fimDaPista($e)) { $familias[$e[1]] = true; }
        }
        return count($familias);
    }

    /** Último dia em que a pista vale: a última evidência (ou o dia) mais 24 meses. */
    private static function fimDaPista(array $e): string
    {
        return (new DateTimeImmutable($e[2] ?? $e[0]))->modify('+' . self::JANELA_MESES . ' months')->format('Y-m-d');
    }

    /**
     * A primeira data em que 3 famílias passaram a ter pista dentro de 24 meses, ou null. Puro.
     * @param list<array{0:string,1:string,2?:string}> $eventos [desde, família, ate] de cada pista; sem `ate`, vale só no dia (e 24 meses depois)
     */
    public static function padraoDesde(array $eventos): ?string
    {
        usort($eventos, static fn ($a, $b) => strcmp($a[0], $b[0]));
        foreach ($eventos as [$t]) {
            if (self::familiasEm($eventos, $t) >= 3) { return $t; }
        }
        return null;
    }

    /**
     * Até quando o padrão valeu: null se não há padrão ou se ele vale em `$hoje` (3 ou mais famílias na data, pela mesma regra de padraoDesde); senão a última data
     * até `$hoje` em que 3 ou mais valiam. O número de famílias só muda no `desde` de uma pista (sobe) ou no dia seguinte ao fim dela (desce), então a última data
     * é um `desde` ou um fim (ate + 24 meses). Quem convergiu, se encerrou e voltou a convergir está vigente. Puro.
     */
    public static function padraoAte(array $eventos, string $hoje): ?string
    {
        if (self::padraoDesde($eventos) === null || self::familiasEm($eventos, $hoje) >= 3) { return null; }
        $datas = [];
        foreach ($eventos as $e) { $datas[$e[0]] = true; $datas[self::fimDaPista($e)] = true; }
        krsort($datas);
        foreach (array_keys($datas) as $t) {
            if ($t <= $hoje && self::familiasEm($eventos, (string)$t) >= 3) { return (string)$t; }
        }
        return null;
    }

    /**
     * Grau do caso, a partir dos achados já com grau (cada um: id, familia, desde, grau, roteiro). Puro.
     * Achado sem `desde` usa a primeira vez do histórico ($primeiras: id => data) e, sem histórico, $hoje.
     * `ate` é a data da última evidência; sem data na fonte, o estado é atual e vale hoje. `padrao_sem_data`: o padrão depende de achado sem data na fonte.
     * @return array{grau:string,familias:list<string>,padrao_desde:?string,padrao_ate:?string,familias_hoje:int,padrao_sem_data:bool,documentos:list<string>}
     */
    public static function avaliar(array $achados, array $primeiras, string $hoje): array
    {
        $eventos = []; $familias = []; $docs = []; $semData = [];
        foreach ($achados as $a) {
            if ($a['grau'] !== 'pista') { continue; }
            $sem = $a['desde'] === null;
            $desde = (string)($a['desde'] ?? $primeiras[$a['id']] ?? $hoje);
            $eventos[] = [$desde, $a['familia'], $sem || (array_key_exists('ate', $a) && $a['ate'] === null) ? $hoje : (string)($a['ate'] ?? $desde)];   // desde sem ate: vale enquanto durar (sanção vigente, situação)
            if ($sem) { $semData[$desde] = true; }
            $familias[$a['familia']] = true;
            $docs[$a['roteiro'][1]] = true;
        }
        $padrao = self::padraoDesde($eventos);
        return ['grau' => $padrao !== null ? 'padrao' : ($eventos ? 'pista' : ($achados ? 'anotacao' : 'nenhum')),
            'familias' => array_keys($familias), 'padrao_desde' => $padrao, 'padrao_ate' => $padrao !== null ? self::padraoAte($eventos, $hoje) : null, 'familias_hoje' => self::familiasEm($eventos, $hoje), 'padrao_sem_data' => $padrao !== null && isset($semData[$padrao]), 'documentos' => array_keys($docs)];
    }

    /** Roteiro [explicação, o que resolve, onde] de um achado: o do fator ou o do alerta. */
    public static function roteiro(string $id, bool $semFins = false): array
    {
        $r = Empresas::ROTEIRO['empresa'][$id] ?? self::ROTEIRO_ALERTAS[$id];
        if ($semFins && (self::FAMILIAS[$id] ?? '') === 'modalidade') { $r[0] .= '; ou ' . self::ROTEIRO_SEM_FINS[0]; $r[1] .= '; ' . self::ROTEIRO_SEM_FINS[1]; }
        return $r;
    }

    /** Completa os achados de uma raiz com raridade, roteiro e grau. @param list<array> $base achados sem raridade; $taxas: id => n */
    public static function completar(array $base, array $taxas, int $universo): array
    {
        $saida = [];
        foreach ($base as $a) {
            $r = self::raridade((int)($taxas[$a['id']] ?? 0), $universo);
            $saida[] = $a + ['raridade' => $r, 'roteiro' => self::roteiro($a['id'], !empty($a['sem_fins'])), 'grau' => self::grau($a['id'], $r[2])];
        }
        return $saida;
    }

    /** Divergência de valor: mais de 1% e mais de R$ 10 mil, sem valor zero e sem razão próxima de um inteiro de 2 a 60 (RF-MET-3, calibragem de 15/12/2026). Puro. */
    public static function divergente(float $referencia, float $outro): bool
    {
        if ($referencia <= 0.0 || $outro <= 0.0) { return false; }   // valor zerado: o campo não foi preenchido
        $d = abs($referencia - $outro);
        if (!($d > 10000.0 && $d > 0.01 * $referencia)) { return false; }
        $razao = max($referencia, $outro) / min($referencia, $outro);   // unidade de período: valor mensal contra o global (2 a 60 vezes, com folga de 2%)
        for ($k = 2; $k <= 60; $k++) { if (abs($razao / $k - 1) < 0.02) { return false; } }
        return true;
    }

    /** O primeiro "R$ ..." de um texto, em número, ou null. Puro. */
    public static function primeiroValor(string $texto): ?float
    {
        if (!preg_match('/R\$\s*([0-9]{1,3}(?:\.[0-9]{3})*(?:,[0-9]{1,2})?|[0-9]+(?:,[0-9]{1,2})?)/u', $texto, $m)) { return null; }
        return (float)str_replace(',', '.', str_replace('.', '', $m[1]));
    }

    private static function dig(?string $v): string
    {
        return substr((string)preg_replace('/\D/', '', (string)$v), 0, 40);
    }

    private static function brl(float $v): string
    {
        return 'R$ ' . number_format($v, 2, ',', '.');
    }

    private static function br(?string $iso): string
    {
        return $iso !== null && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $iso, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string)$iso;
    }

    /**
     * SIGA contra PNCP (RF-MET-3b). $siga: raiz, pd (processo em dígitos), valor (original dos itens), total (valor total do contrato no SIGA), data, contratacao. $pncp: raiz, pd, valor, assinatura.
     * Só compara quando o processo e a raiz têm uma contratação no SIGA e um contrato no PNCP (casamento ambíguo fica de fora). Puro.
     * regras-fp-22: é divergência só se NENHUM valor bate com o PNCP: nem a soma dos itens, nem o total do SIGA (ausente ou zero conta como divergente), nem o extrato do Diário ($diario: raiz, processo, valor) da mesma raiz e processo.
     * @return list<array{raiz:string,pd:string,siga:float,total:float,outro:float,data:string,contratacao:string}>
     */
    public static function cruzarSigaPncp(array $siga, array $pncp, array $diario = []): array
    {
        $dg = [];
        foreach ($diario as $d) {
            $v = self::primeiroValor((string)$d['valor']);
            if ($v !== null && $v > 0.0) { $dg[$d['raiz'] . '|' . self::dig($d['processo'])][] = $v; }
        }
        $s = []; $p = [];
        foreach ($siga as $x) { $s[$x['raiz'] . '|' . $x['pd']][] = $x; }
        foreach ($pncp as $x) { $p[$x['raiz'] . '|' . $x['pd']][] = $x; }
        $saida = [];
        foreach ($s as $k => $ls) {
            if (count($ls) !== 1 || count($p[$k] ?? []) !== 1) { continue; }
            $a = (float)$ls[0]['valor']; $b = (float)$p[$k][0]['valor']; $t = (float)($ls[0]['total'] ?? 0);
            if (self::divergente($a, $b) && ($t <= 0.0 || self::divergente($t, $b))
                && !array_filter($dg[$k] ?? [], static fn (float $v): bool => !self::divergente($v, $b))) {
                $saida[] = ['raiz' => (string)$ls[0]['raiz'], 'pd' => (string)$ls[0]['pd'], 'siga' => $a, 'total' => $t, 'outro' => $b,
                    'data' => (string)($p[$k][0]['assinatura'] ?: $ls[0]['data']), 'contratacao' => (string)$ls[0]['contratacao']];
            }
        }
        return $saida;
    }

    /**
     * Extrato do Diário contra o SIGA (RF-MET-3c). $diario: raiz, ato_id, processo, valor (texto do extrato), data. Mesma regra de casamento. Puro.
     * @return list<array{raiz:string,ato_id:string,siga:float,outro:float,data:string,contratacao:string}>
     */
    public static function cruzarDiarioSiga(array $siga, array $diario): array
    {
        $s = [];
        foreach ($siga as $x) { $s[$x['raiz'] . '|' . $x['pd']][] = $x; }
        $saida = [];
        foreach ($diario as $d) {
            $k = $d['raiz'] . '|' . self::dig($d['processo']);
            $valor = self::primeiroValor((string)$d['valor']);
            if ($valor === null || count($s[$k] ?? []) !== 1) { continue; }
            $a = (float)$s[$k][0]['valor'];
            if (self::divergente($a, $valor)) {
                $saida[] = ['raiz' => (string)$d['raiz'], 'ato_id' => (string)$d['ato_id'], 'siga' => $a, 'outro' => $valor,
                    'data' => (string)$d['data'], 'contratacao' => (string)$s[$k][0]['contratacao']];
            }
        }
        return $saida;
    }

    /**
     * Emergência repetida na mesma unidade (família modalidade). $linhas: raiz, unidade, data (AAAA-MM-DD), valor, uma por contrato emergencial.
     * Por par (raiz, unidade): rodada nova quando a data está a mais de 30 dias do início da rodada anterior; o máximo de rodadas numa janela de 730 dias
     * (do início da primeira ao início da última); desde/ate = primeira e última rodada da janela de máximo (a mais recente, em empate).
     * Corte relativo à unidade: com 10 pares ou mais, max(3, p90 + 1), p90 no índice floor(0.9 * (n - 1)) dos máximos ordenados; com menos, 3. Achado: máximo >= corte. Puro.
     * @return list<array{raiz:string,unidade:string,rodadas:int,desde:string,ate:string,contratos:int,valor:float,corte:int,pares_unidade:int}>
     */
    public static function emergenciaRepetida(array $linhas): array
    {
        $pares = [];
        foreach ($linhas as $l) { $pares[(string)$l['raiz'] . '|' . (string)$l['unidade']][] = [substr((string)$l['data'], 0, 10), (float)$l['valor']]; }
        $dia = static fn (string $d): int => intdiv((int)strtotime($d . ' 00:00:00 UTC'), 86400);
        $res = [];
        foreach ($pares as $chave => $cs) {
            usort($cs, static fn ($a, $b) => strcmp($a[0], $b[0]));
            $rod = [];   // [início, contratos, valor]
            foreach ($cs as [$d, $v]) {
                if ($rod === [] || $dia($d) - $dia(end($rod)[0]) > 30) { $rod[] = [$d, 0, 0.0]; }
                $k = array_key_last($rod); $rod[$k][1]++; $rod[$k][2] += $v;
            }
            $melhor = null;
            foreach ($rod as $i => $r) {
                $j = $i;
                while (isset($rod[$j + 1]) && $dia($rod[$j + 1][0]) - $dia($r[0]) <= 730) { $j++; }
                if ($melhor === null || $j - $i + 1 >= $melhor[0]) { $melhor = [$j - $i + 1, $i, $j]; }
            }
            [$n, $i, $j] = $melhor;
            $fatia = array_slice($rod, $i, $n);
            [$raiz, $un] = explode('|', $chave, 2);
            $res[] = ['raiz' => $raiz, 'unidade' => $un, 'rodadas' => $n, 'desde' => $rod[$i][0], 'ate' => $rod[$j][0], 'contratos' => array_sum(array_column($fatia, 1)), 'valor' => array_sum(array_column($fatia, 2))];
        }
        $porUnidade = [];
        foreach ($res as $r) { $porUnidade[$r['unidade']][] = $r['rodadas']; }
        $saida = [];
        foreach ($res as $r) {
            $m = $porUnidade[$r['unidade']]; sort($m);
            $corte = count($m) >= 10 ? max(3, $m[(int)floor(0.9 * (count($m) - 1))] + 1) : 3;
            if ($r['rodadas'] >= $corte) { $saida[] = $r + ['corte' => $corte, 'pares_unidade' => count($m)]; }
        }
        return $saida;
    }

    /**
     * Traduz as fontes em achados por raiz, sem raridade nem grau. Puro: $f traz 'riscos' (itens de Empresas::riscos), 'serie', 'fora', 'preco'
     * (Empresas::precosUnidadeLista), 'emergencia' (saída de emergenciaRepetida), 'porte' (raiz => [porte, capacidadeEconomica]), 'siga_pncp', 'diario_siga' (saídas de cruzar*) e 'socio'.
     * 'sem_fins' (raiz => true se o CNAE principal é da divisão 94): fundação (3069) e associação (3999). Para elas não valem SEM_FINS_NAO_VALE, nem fora_do_ramo e
     * heterogeneo quando o CNAE é da divisão 94 (organizações associativas: o CNAE não descreve a atividade); o achado leva `sem_fins` e o roteiro de modalidade ganha a fundação de apoio.
     * @return array<string,list<array>> raiz => achados (id, familia, titulo, fato, link, desde)
     */
    public static function montar(array $f): array
    {
        $out = [];
        $semFins = $f['sem_fins'] ?? [];
        $add = static function (string $raiz, string $id, string $titulo, string $fato, ?string $link, ?string $desde, ?string $ate = null) use (&$out, $semFins): void {
            $sf = isset($semFins[$raiz]);
            if ($sf && (in_array($id, self::SEM_FINS_NAO_VALE, true) || ($semFins[$raiz] && in_array($id, ['fora_do_ramo', 'heterogeneo'], true)))) { return; }
            $out[$raiz][] = ['id' => $id, 'familia' => self::FAMILIAS[$id], 'titulo' => $titulo, 'fato' => $fato, 'link' => $link, 'desde' => $desde, 'ate' => $desde === null || $ate === 'hoje' ? null : ($ate ?? $desde)]
                + ($sf ? ['sem_fins' => true] : []);
        };
        foreach ($f['riscos'] ?? [] as $item) {
            foreach ($item['fatores'] as $k => $detalhe) {
                if (!isset(self::FAMILIAS[$k], Empresas::PESOS[$k])) { continue; }
                $dt = $item['datas'][$k] ?? null;   // [desde, ate] do próprio fato (Empresas::riscos); sem data só o vínculo estrutural (metodo.md, seção 3)
                $add((string)$item['raiz'], $k, Empresas::PESOS[$k][1], rtrim((string)$detalhe, '. ') . ' (fonte: ' . Empresas::PESOS[$k][2] . ').', null, $dt[0] ?? null, $dt[1] ?? null);
            }
        }
        foreach ($f['serie'] ?? [] as $i) {
            $s = $i['serie'];
            $add((string)$i['raiz'], 'serie_inexigibilidade', self::TITULOS_ALERTAS['serie_inexigibilidade'],
                $s['unidades'] . ' unidades do Estado contrataram a empresa por inexigibilidade entre ' . self::br($s['de']) . ' e ' . self::br($s['ate']) . ' (SIGA): '
                . $s['contratos'] . ' contratos, ' . self::brl((float)$s['valor']) . '.' . ($i['reforcos'] ? ' Reforços: ' . implode('; ', $i['reforcos']) . '.' : ''), null, (string)$s['ate'], (string)$s['ate']);
        }
        $emerg = [];
        foreach ($f['emergencia'] ?? [] as $x) { $emerg[(string)$x['raiz']][] = $x; }
        foreach ($emerg as $raiz => $ls) {
            usort($ls, static fn ($a, $b) => $b['rodadas'] <=> $a['rodadas'] ?: $b['valor'] <=> $a['valor'] ?: strcmp($a['unidade'], $b['unidade']));
            $e = $ls[0];
            $corte = $e['pares_unidade'] >= 10
                ? 'o corte é ' . $e['corte'] . ' rodadas em 24 meses (acima de 90% dos ' . $e['pares_unidade'] . ' pares empresa–unidade com emergência)'
                : 'o corte é ' . $e['corte'] . ' rodadas em 24 meses (a unidade tem só ' . $e['pares_unidade'] . ' pares empresa–unidade com emergência, poucos para um corte próprio)';
            $add((string)$raiz, 'emergencia_repetida', self::TITULOS_ALERTAS['emergencia_repetida'],
                $e['rodadas'] . ' rodadas de contratação emergencial na ' . $e['unidade'] . ' entre ' . self::br($e['desde']) . ' e ' . self::br($e['ate']) . ' (SIGA): '
                . $e['contratos'] . ' contratos, ' . self::brl((float)$e['valor']) . '. Na unidade, ' . $corte . '.'
                . (count($ls) > 1 ? ' Mais ' . (count($ls) - 1) . ' unidade(s) nas mesmas condições.' : ''), null, $e['desde'], $e['ate']);
        }
        $fora = [];
        foreach ($f['fora'] ?? [] as $x) { $fora[(string)$x['raiz']][] = $x; }
        foreach ($fora as $raiz => $ls) {
            $c = $ls[0]; $de = array_filter(array_column($ls, 'de'));
            $mod = []; foreach ($c['modalidades'] as $t => $n) { $mod[] = ($t !== '' ? $t : 'sem modalidade') . ' (' . $n . ')'; }
            $add((string)$raiz, 'fora_do_ramo', self::TITULOS_ALERTAS['fora_do_ramo'],
                self::brl((float)$c['valor']) . ' em ' . $c['contratos'] . ' contrato(s) de ' . $c['categoria'] . ' desde 2021 (SIGA; modalidades: ' . implode(', ', $mod)
                . '), com o CNAE principal ' . ($c['principal'] ?? 'não informado') . ' e o ramo só no CNAE secundário ' . $c['secundario'] . ' (Receita).'
                . (count($ls) > 1 ? ' Mais ' . (count($ls) - 1) . ' categoria(s) nas mesmas condições.' : ''), null, $de ? min($de) : null, ($ate = array_filter(array_column($ls, 'ate'))) ? max($ate) : null);
        }
        $saltos = [];
        foreach ($f['preco']['saltos'] ?? [] as $s) { $saltos[(string)$s['raiz']][] = $s; }   // já por excesso decrescente
        foreach ($saltos as $raiz => $ls) {
            $s = $ls[0];
            $unid = ($s['fonte'] ?? '') === 'siga' ? $s['unidade'] . ' (item ' . ($s['id_item'] ?? '') . ')' : Empresas::rotuloUnidade((string)$s['unidade'], (int)$s['quantidade'] !== 1);
            $fonte = ($s['fonte'] ?? '') === 'siga' ? 'SIGA, contratação ' . ($s['processo'] ?? '') : ($s['fonte'] === 'extrato' ? 'extrato no Diário' : 'despacho no Diário');
            $add((string)$raiz, 'preco_salto', self::TITULOS_ALERTAS['preco_salto'],
                number_format((int)$s['quantidade'], 0, ',', '.') . ' ' . $unid . ' a ' . self::brl((float)$s['preco']) . ' em ' . self::br($s['data']) . ' (' . $fonte . '); o menor preço anterior da mesma empresa, no mesmo item, foi '
                . self::brl((float)$s['anterior']) . ' em ' . self::br($s['anterior_data']) . ': ' . number_format((float)$s['vezes'], 2, ',', '.') . ' vezes, excesso de ' . self::brl((float)$s['excesso']) . '.'
                . (count($ls) > 1 ? ' Mais ' . (count($ls) - 1) . ' salto(s) da mesma empresa.' : ''),
                ($s['fonte'] ?? '') === 'siga' ? null : '/ato/' . rawurlencode((string)$s['ato_id']), min(array_column($ls, 'data')), max(array_column($ls, 'data')));
        }
        $iguais = [];
        foreach ($f['preco']['iguais'] ?? [] as $g) {
            $raizes = array_unique(array_column($g, 'raiz'));
            foreach ($raizes as $raiz) {
                $iguais[(string)$raiz][] = ['g' => $g, 'raizes' => $raizes];
            }
        }
        foreach ($iguais as $raiz => $gs) {
            $g = $gs[0]['g'];
            $meu = array_values(array_filter($g, static fn ($l) => (string)$l['raiz'] === (string)$raiz));
            $outros = []; foreach ($g as $l) { if ((string)$l['raiz'] !== (string)$raiz) { $outros[(string)$l['raiz']] = (string)($l['nome'] ?: $l['raiz']); } }
            $datas = array_column($g, 'data'); sort($datas);
            $l = $meu[0];
            $add((string)$raiz, 'preco_igual', self::TITULOS_ALERTAS['preco_igual'],
                number_format((int)$l['quantidade'], 0, ',', '.') . ' unidades a ' . self::brl((float)$l['preco']) . ' em ' . self::br($l['data'])
                . ', ao centavo o mesmo preço por unidade de ' . implode('; ', array_values($outros)) . ' (' . (($l['fonte'] ?? '') === 'siga' ? 'mesmo item ' . ($l['id_item'] ?? '') . ' no SIGA' : 'mesma unidade no Diário') . ').'
                . (count($gs) > 1 ? ' Mais ' . (count($gs) - 1) . ' grupo(s) de preço igual.' : ''),
                ($l['fonte'] ?? '') === 'siga' ? null : '/ato/' . rawurlencode((string)$l['ato_id']), $datas[1] ?? $datas[0], end($datas));
        }
        $acima = [];
        foreach ($f['preco']['acima_mediana'] ?? [] as $x) { $acima[(string)$x['raiz']][] = $x; }
        foreach ($acima as $raiz => $ls) {
            $x = $ls[0];
            $add((string)$raiz, 'preco_acima_mediana', self::TITULOS_ALERTAS['preco_acima_mediana'],
                'Item ' . $x['id_item'] . ' (' . mb_substr((string)$x['descricao'], 0, 80) . '), ' . number_format((float)$x['quantidade'], 0, ',', '.') . ' unidades a ' . self::brl((float)$x['preco'])
                . ' em ' . self::br($x['data']) . ', ' . number_format((float)$x['razao'], 1, ',', '.') . ' vezes a mediana do Estado (' . self::brl((float)$x['mediana']) . ', ' . $x['n_compras']
                . ' compras no ano); excesso de ' . self::brl((float)$x['excesso']) . ' (SIGA).', null, min(array_column($ls, 'data')), max(array_column($ls, 'data')));
        }
        foreach ($f['porte'] ?? [] as $raiz => [$codigo, $cap]) {
            if (!str_starts_with((string)($cap['avisos'][0] ?? ''), 'Declarada')) { continue; }
            $add((string)$raiz, 'porte_contratado', self::TITULOS_ALERTAS['porte_contratado'],
                'Declarada ' . ($codigo === '01' ? 'microempresa' : 'empresa de pequeno porte') . ' na Receita, com ' . self::brl((float)$cap['valor_ano']) . ' contratados no SIGA em ' . $cap['ano']
                . ', acima do teto de receita bruta anual de R$ 4.800.000,00 da EPP (LC 123, art. 3º). Valor de contrato não é faturamento.', null, $cap['ano'] . '-01-01', $cap['ano'] . '-12-31');
        }
        $primeiro = static function (array $ls): array { usort($ls, static fn ($a, $b) => strcmp($a['data'], $b['data'])); return $ls; };
        $porRaiz = static function (array $l): array { $m = []; foreach ($l as $x) { $m[(string)$x['raiz']][] = $x; } return $m; };
        foreach ($porRaiz($f['siga_pncp'] ?? []) as $raiz => $ls) {
            $x = $primeiro($ls)[0];
            $add((string)$raiz, 'divergencia_siga_pncp', self::TITULOS_ALERTAS['divergencia_siga_pncp'],
                'Contratação ' . $x['contratacao'] . ', assinada em ' . self::br($x['data']) . ': o valor original dos itens no SIGA é ' . self::brl($x['siga']) . ' e o valor total do contrato no SIGA é '
                . ($x['total'] > 0 ? self::brl($x['total']) : 'zero ou ausente') . '; o PNCP registra ' . self::brl($x['outro']) . ' no termo inicial do mesmo processo (diferença de '
                . self::brl(min(abs($x['siga'] - $x['outro']), $x['total'] > 0 ? abs($x['total'] - $x['outro']) : INF)) . ').'
                . (count($ls) > 1 ? ' Mais ' . (count($ls) - 1) . ' contrato(s) com diferença.' : ''), null, $x['data'], max(array_column($ls, 'data')));
        }
        foreach ($porRaiz($f['diario_siga'] ?? []) as $raiz => $ls) {
            $x = $primeiro($ls)[0];
            $add((string)$raiz, 'divergencia_diario_siga', self::TITULOS_ALERTAS['divergencia_diario_siga'],
                'Contratação ' . $x['contratacao'] . ': o extrato publicado em ' . self::br($x['data']) . ' traz o valor ' . self::brl($x['outro']) . ' e o valor original dos itens no SIGA é '
                . self::brl($x['siga']) . ' (diferença de ' . self::brl(abs($x['siga'] - $x['outro'])) . ').'
                . (count($ls) > 1 ? ' Mais ' . (count($ls) - 1) . ' extrato(s) com diferença.' : ''), '/ato/' . rawurlencode($x['ato_id']), $x['data'], max(array_column($ls, 'data')));
        }
        foreach ($f['socio'] ?? [] as $x) {
            $add((string)$x['raiz'], 'socio_perto_contrato', self::TITULOS_ALERTAS['socio_perto_contrato'],
                'Um sócio entrou em ' . self::br($x['entrada']) . ', a ' . (int)$x['dias'] . ' dia(s) do contrato ' . $x['codigo'] . ' de ' . self::brl((float)$x['valor']) . ', assinado em '
                . self::br($x['data']) . ' (SIGA e Receita). A data de entrada é diferente da data de abertura da empresa.', null, $x['entrada']);
        }
        return $out;
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Fontes (banco) e cache
    // ---------------------------------------------------------------------------------------------------------------

    /** 12 primeiros caracteres do sha1 de Leitura.php, do catálogo e da versão das regras do score. */
    public static function versao(): string
    {
        static $v = null;
        $catalogo = RAIZ . '/docs/indicios/catalogo.yml';
        return $v ??= substr(sha1((string)file_get_contents(__FILE__) . '|' . (is_file($catalogo) ? (string)file_get_contents($catalogo) : '') . '|' . Empresas::versaoRiscos()), 0, 12);
    }

    /** SIGA: valor original (soma de quantidade x valor unitário dos itens) por contratação privada com processo. */
    private static function sigaOriginais(): array
    {
        return Banco::todos('SELECT c.raiz, c.pd, c.d AS data, c.contratacao, c.total, SUM(i.qtde * i.vl_unit) AS valor'
            . ' FROM siga_item i JOIN (SELECT contratacao, MIN(LEFT(cnpj, 8)) AS raiz, MIN(processo_digitos) AS pd, MIN(data_contratacao) AS d, SUM(valor_total) AS total FROM siga_contrato'
            . ' WHERE contratacao IS NOT NULL AND ' . Empresas::sigaValido() . ' GROUP BY contratacao) c ON c.contratacao = i.contratacao'
            . ' JOIN empresa_receita r ON r.raiz = c.raiz AND ' . self::NATUREZA_AVALIADA
            . " WHERE i.qtde > 0 AND i.vl_unit > 0 AND c.pd IS NOT NULL AND c.pd <> '' GROUP BY c.contratacao, c.raiz, c.pd, c.d, c.total HAVING valor > 0");
    }

    /**
     * Fornecedores privados com contrato no SIGA desde 2019 (raiz => true): o universo da leitura por empresa e a regra de "fornecedor privado" da leitura por órgão.
     * Ente público e estatal (natureza 1xxx, 2011, 2038) e serviço regulado (CNAE principal 35-38, 53, 61, 64-66, 84) ficam fora, como na inexigibilidade em série.
     * Com $semFinsLucrativos (leitura por órgão e, desde a extensão de 16/12/2026, a leitura por empresa), entram também fundação privada (3069) e associação privada (3999);
     * Sistema S (3077), sindicato, condomínio e organização religiosa continuam fora.
     * @return array<string,true>
     */
    public static function raizesPrivadas(bool $semFinsLucrativos = false): array
    {
        $universo = [];
        $natureza = $semFinsLucrativos ? self::NATUREZA_AVALIADA : "r.natureza LIKE '2%'";
        foreach (Banco::todos("SELECT DISTINCT LEFT(s.cnpj, 8) AS raiz, r.natureza, r.cnae FROM siga_contrato s JOIN empresa_receita r ON r.raiz = LEFT(s.cnpj, 8) WHERE " . $natureza
            . " AND s.data_contratacao >= '2019-01-01' AND " . Empresas::sigaValido('s.')) as $x) {
            if (!Empresas::rotinaInexigibilidade($x['natureza'] !== null ? (string)$x['natureza'] : null, $x['cnae'] !== null ? (string)$x['cnae'] : null)) { $universo[(string)$x['raiz']] = true; }
        }
        return $universo;
    }

    /** Lê todas as fontes do banco (listas em cache do Empresas e consultas em lote). Pesado: roda no aquecimento do cron. */
    public static function fontes(): array
    {
        $universo = self::raizesPrivadas(true);
        $semFins = [];
        foreach (Banco::todos("SELECT raiz, cnae FROM empresa_receita WHERE natureza IN ('3069', '3999')") as $x) { $semFins[(string)$x['raiz']] = str_starts_with((string)preg_replace('/\D/', '', (string)$x['cnae']), '94'); }
        $porte = [];
        $cadastro = [];
        foreach (Banco::todos("SELECT r.raiz, r.porte, r.capital_social, YEAR(s.data_contratacao) AS ano, SUM(s.valor_total) AS v FROM empresa_receita r JOIN siga_contrato s ON LEFT(s.cnpj, 8) = r.raiz"
            . " WHERE r.natureza LIKE '2%' AND r.porte IN ('01', '03') AND " . Empresas::sigaValido('s.') . ' GROUP BY r.raiz, r.porte, r.capital_social, YEAR(s.data_contratacao)') as $x) {
            $cadastro[(string)$x['raiz']] = [(string)$x['porte'], $x['capital_social'] !== null ? (float)$x['capital_social'] : null];
            $porAno[(string)$x['raiz']][(int)$x['ano']] = (float)$x['v'];
        }
        foreach ($cadastro as $raiz => [$codigo, $capital]) { $porte[$raiz] = [$codigo, Empresas::capacidadeEconomica($capital, $codigo, $porAno[$raiz])]; }
        $siga = self::sigaOriginais();
        foreach ($siga as &$x) { $x['pd'] = self::dig($x['pd']); }
        unset($x);
        try {
            $pncp = Banco::todos("SELECT LEFT(fornecedor_ni, 8) AS raiz, processo_digitos AS pd, valor_inicial AS valor, assinatura FROM pncp_contrato WHERE tipo = 'Contrato (termo inicial)'"
                . " AND valor_inicial IS NOT NULL AND fornecedor_ni IS NOT NULL AND processo_digitos IS NOT NULL AND processo_digitos <> ''");
        } catch (PDOException $e) { $pncp = []; }
        foreach ($pncp as &$x) { $x['pd'] = self::dig($x['pd']); }
        unset($x);
        try {
            $diario = Banco::todos('SELECT LEFT(e.cnpj, 8) AS raiz, i.ato_id, i.valor, i.processo, COALESCE(i.assinatura, a.data_pub) AS data FROM contratacao_instrumento i'
                . " JOIN contratacao_empresa e ON e.ato_id = i.ato_id AND e.fonte = 'instrumento' AND e.ordem = i.ordem AND e.papel = 'contratada' AND e.cnpj IS NOT NULL"
                . ' JOIN atos a ON a.id = i.ato_id JOIN empresa_receita r ON r.raiz = LEFT(e.cnpj, 8) AND ' . self::NATUREZA_AVALIADA
                . " WHERE i.tipo = 'contrato' AND i.rescisao = 0 AND i.valor LIKE '%R\$%' AND i.processo IS NOT NULL AND i.instrumento NOT LIKE '%ditiv%' AND i.instrumento NOT LIKE '%postil%'");
        } catch (PDOException $e) { $diario = []; }
        $emergencia = self::emergenciaRepetida(Banco::todos('SELECT LEFT(s.cnpj, 8) AS raiz, s.unidade, s.data_contratacao AS data, s.valor_total AS valor FROM siga_contrato s'
            . " JOIN empresa_receita r ON r.raiz = LEFT(s.cnpj, 8) AND r.natureza LIKE '2%' WHERE " . Empresas::sigaValido('s.') . " AND s.data_contratacao >= '2021-01-01'"
            . " AND (s.emergencial = 'S' OR s.objeto LIKE '%emergenc%')"));
        $socio = [];
        foreach (Banco::todos("SELECT s.raiz, s.entrada, c.data_contratacao AS data, c.valor_total AS valor, c.codigo, ABS(DATEDIFF(c.data_contratacao, s.entrada)) AS dias"
            . ' FROM empresa_socio s JOIN empresa_receita r ON r.raiz = s.raiz'
            . ' JOIN siga_contrato c ON LEFT(c.cnpj, 8) = s.raiz AND c.valor_total >= 1000000 AND c.data_contratacao BETWEEN DATE_SUB(s.entrada, INTERVAL 30 DAY) AND DATE_ADD(s.entrada, INTERVAL 30 DAY)'
            . " WHERE r.natureza LIKE '2%' AND s.entrada IS NOT NULL AND (r.abertura IS NULL OR s.entrada <> r.abertura) AND " . Empresas::sigaValido('c.') . ' ORDER BY s.entrada, c.codigo') as $x) {
            $socio[(string)$x['raiz']] ??= $x;
        }
        return ['universo' => $universo, 'riscos' => Empresas::riscosEmCache()['itens'], 'serie' => Empresas::inexigibilidadesEmSerie(), 'fora' => Empresas::foraDoRamoLista(false, true),
            'preco' => Empresas::precosUnidadeLista(false, true), 'sem_fins' => $semFins, 'porte' => $porte, 'siga_pncp' => self::cruzarSigaPncp($siga, $pncp, $diario),
            'diario_siga' => self::cruzarDiarioSiga($siga, $diario), 'socio' => array_values($socio), 'emergencia' => $emergencia];
    }

    /** Raízes (as dadas) de ente público, estatal ou serviço regulado: sem achado na leitura. @return array<string,true> */
    private static function deRotina(array $raizes): array
    {
        $fora = [];
        foreach (array_chunk($raizes, 1000) as $lote) {
            foreach (Banco::todos('SELECT raiz, natureza, cnae FROM empresa_receita WHERE raiz IN (' . implode(',', array_fill(0, count($lote), '?')) . ')', $lote) as $x) {
                if (Empresas::rotinaInexigibilidade($x['natureza'] !== null ? (string)$x['natureza'] : null, $x['cnae'] !== null ? (string)$x['cnae'] : null)) { $fora[(string)$x['raiz']] = true; }
            }
        }
        return $fora;
    }

    /** Calcula tudo numa passada: achados por raiz (só as do universo e as demais com achado), taxas de base e tamanho do universo. */
    public static function calcular(): array
    {
        $f = self::fontes();
        $achados = self::montar($f);
        foreach (self::deRotina(array_map('strval', array_keys($achados))) as $raiz => $_) { unset($achados[$raiz]); }
        $taxas = [];
        $noUniverso = [];
        foreach ($achados as $raiz => $ls) {
            if (!isset($f['universo'][$raiz])) { continue; }
            $noUniverso[] = (string)$raiz;
            foreach (array_unique(array_column($ls, 'id')) as $id) { $taxas[$id] = ($taxas[$id] ?? 0) + 1; }
        }
        ksort($taxas);
        return ['versao' => self::versao(), 'calculado' => date('Y-m-d'), 'universo' => count($f['universo']), 'taxas' => $taxas, 'achados' => $achados, 'no_universo' => $noUniverso];
    }

    /** Tudo de Leitura::calcular, em cache da versão das regras (cada processo lê uma vez). */
    public static function base(bool $forcar = false): array
    {
        static $memo = null;
        if ($memo !== null && !$forcar) { return $memo; }
        return $memo = Interno::emCache('leitura-' . self::versao(), static fn () => self::calcular(), $forcar, 'leitura');
    }

    /** Taxas de base: id => [n, base, pct], para todo achado que existe. */
    public static function taxas(): array
    {
        $b = self::base();
        $t = [];
        foreach ($b['taxas'] as $id => $n) { $t[$id] = self::raridade((int)$n, (int)$b['universo']); }
        return $t;
    }

    /** Achados de uma raiz com as quatro partes e o grau. @return list<array> */
    public static function achados(string $raiz): array
    {
        $b = self::base();
        return self::completar($b['achados'][$raiz] ?? [], $b['taxas'], (int)$b['universo']);
    }

    /** Primeira vez de cada achado no histórico (id => data), para os que não têm `desde`. Sem a tabela: []. */
    public static function primeiras(string $raiz): array
    {
        try { return array_column(Banco::todos('SELECT achado, primeira FROM achado_historico WHERE raiz = ?', [$raiz]), 'primeira', 'achado'); }
        catch (PDOException $e) { return []; }
    }

    /**
     * O caso de uma raiz: achados, famílias com pista, grau, quando virou padrão e os documentos a pedir.
     * @return array{raiz:string,achados:list<array>,grau:string,familias:list<string>,padrao_desde:?string,documentos:list<string>,versao:string}
     */
    public static function caso(string $raiz, ?array $primeiras = null, ?string $hoje = null): array
    {
        $achados = self::achados($raiz);
        $a = self::avaliar($achados, $primeiras ?? self::primeiras($raiz), $hoje ?? date('Y-m-d'));
        return ['raiz' => $raiz, 'achados' => $achados, 'grau' => $a['grau'], 'familias' => $a['familias'], 'padrao_desde' => $a['padrao_desde'], 'padrao_ate' => $a['padrao_ate'], 'familias_hoje' => $a['familias_hoje'],
            'padrao_sem_data' => $a['padrao_sem_data'], 'documentos' => $a['documentos'], 'versao' => self::versao()];
    }

    // ---------------------------------------------------------------------------------------------------------------
    // IA redatora e contraditora (RF-MET-7, AD-MET-2)
    // ---------------------------------------------------------------------------------------------------------------

    /**
     * Os achados de um caso no formato que vai ao modelo (ids A1, A2... pela ordem da lista), sem nome de pessoa física: o fato do sócio sancionado
     * perde o nome. `refs` liga cada id ao id do achado (A1 => preco_salto), para a ficha apontar a lista; não vai ao modelo.
     * `assinatura` é o sha1 do JSON dos achados enviados: se algo muda, o resumo gerado fica desatualizado. Puro.
     * @param array{achados:list<array>} $caso saída de Leitura::caso
     * @return array{achados:list<array<string,string>>,refs:array<string,string>,assinatura:string}
     */
    public static function paraIA(array $caso): array
    {
        $achados = $refs = [];
        foreach ($caso['achados'] as $i => $a) {
            $id = 'A' . ($i + 1);
            [$n, $m, $pct] = $a['raridade'];
            $fato = $a['id'] === 'socio_sancionado' ? (string)preg_replace('/^.*? \(/u', 'Sócio pessoa física (', $a['fato'], 1) : $a['fato'];
            $achados[] = ['id' => $id, 'familia' => $a['familia'], 'grau' => $a['grau'], 'titulo' => $a['titulo'], 'fato' => $fato,
                'raridade' => number_format($n, 0, ',', '.') . ' de ' . number_format($m, 0, ',', '.') . ' fornecedores (' . number_format($pct, 2, ',', '') . '%)',
                'explicacao_legitima' => $a['roteiro'][0], 'documento' => $a['roteiro'][1], 'onde' => $a['roteiro'][2]];
            $refs[$id] = $a['id'];
        }
        return ['achados' => $achados, 'refs' => $refs, 'assinatura' => sha1(json_encode($achados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))];
    }

    /** O caso de uma raiz como o executor da IA o lê: nome (empresário individual sem nome), grau, padrão, versão das regras e paraIA. */
    public static function exportarIA(string $raiz): array
    {
        $caso = self::caso($raiz);
        $r = Banco::um('SELECT razao_social, natureza FROM empresa_receita WHERE raiz = ?', [$raiz]) ?: [];
        $nome = (string)($r['natureza'] ?? '') === '2135' || ($r['razao_social'] ?? '') === '' ? 'Empresário individual (nome omitido)' : (string)$r['razao_social'];
        return ['raiz' => $raiz, 'nome' => $nome, 'grau' => $caso['grau'], 'padrao_desde' => $caso['padrao_desde'], 'padrao_ate' => $caso['padrao_ate'], 'versao' => $caso['versao']] + self::paraIA($caso);
    }

    /**
     * O que a IA gerou para a raiz e ainda vale: linhas `ok` cuja assinatura é a dos achados de hoje. Sem a tabela ou sem linha: [].
     * @return array<string,array{gerado:string,modelo:string,conteudo:array}> papel => linha
     */
    public static function iaDoCaso(string $raiz, string $assinatura): array
    {
        try { $linhas = Banco::todos("SELECT papel, gerado, modelo, conteudo FROM ia_leitura WHERE raiz = ? AND assinatura = ? AND status = 'ok' AND conteudo IS NOT NULL", [$raiz, $assinatura]); }
        catch (PDOException $e) { return []; }
        $m = [];
        foreach ($linhas as $x) { $m[(string)$x['papel']] = ['gerado' => (string)$x['gerado'], 'modelo' => (string)$x['modelo'], 'conteudo' => json_decode((string)$x['conteudo'], true) ?: []]; }
        return $m;
    }

    /**
     * Seção "IA" do relatório semanal: linhas por papel e status, tokens do que foi gerado desde `$de` e uma amostra de $n resumos publicados
     * (gerados desde `$de`), sorteada com semente fixa (o período), para revisão humana. Cada frase vem com os achados que cita, se a assinatura ainda bate.
     * @return array<string,mixed>
     */
    public static function relatorioIA(string $periodo, string $de, int $n = 3): array
    {
        try {
            $contagem = Banco::todos('SELECT papel, status, COUNT(*) AS n FROM ia_leitura GROUP BY papel, status ORDER BY papel, status');
            $t = Banco::um('SELECT COUNT(*) AS n, COALESCE(SUM(tokens_in), 0) AS tin, COALESCE(SUM(tokens_out), 0) AS tout FROM ia_leitura WHERE gerado >= ?', [$de]) ?: [];
            $pub = Banco::todos("SELECT raiz, assinatura, gerado, modelo, conteudo FROM ia_leitura WHERE papel = 'redatora' AND status = 'ok' AND conteudo IS NOT NULL AND gerado >= ? ORDER BY raiz", [$de]);
        } catch (PDOException $e) { return ['disponivel' => false]; }
        mt_srand(crc32($periodo));
        $ordem = array_keys($pub);
        for ($i = count($ordem) - 1; $i > 0; $i--) { $j = mt_rand(0, $i); [$ordem[$i], $ordem[$j]] = [$ordem[$j], $ordem[$i]]; }   // Fisher-Yates com semente: shuffle() não é estável entre versões
        $amostra = [];
        foreach (array_slice($ordem, 0, $n) as $k) {
            $x = $pub[$k];
            $e = null;
            try { $e = self::exportarIA((string)$x['raiz']); } catch (Throwable $ex) { error_log((string)$ex); }
            $vale = $e !== null && $e['assinatura'] === (string)$x['assinatura'];
            $porId = $vale ? array_column($e['achados'], null, 'id') : [];
            $frases = [];
            foreach ((json_decode((string)$x['conteudo'], true) ?: [])['frases'] ?? [] as $f) {
                $frases[] = ['texto' => $f['texto'], 'achados' => $f['achados'], 'citados' => array_map(static fn ($i) => isset($porId[$i]) ? $i . ': ' . $porId[$i]['titulo'] . '. ' . $porId[$i]['fato'] : $i, $f['achados'])];
            }
            $amostra[] = ['raiz' => (string)$x['raiz'], 'nome' => $e['nome'] ?? '', 'gerado' => (string)$x['gerado'], 'modelo' => (string)$x['modelo'], 'achados_conferiveis' => $vale, 'frases' => $frases];
        }
        return ['disponivel' => true, 'contagem' => $contagem, 'desde' => $de, 'gerados_desde' => (int)($t['n'] ?? 0), 'tokens_in' => (int)($t['tin'] ?? 0), 'tokens_out' => (int)($t['tout'] ?? 0),
            'publicados_desde' => count($pub), 'amostra_para_revisao' => $amostra];
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Histórico (RF-MET-5)
    // ---------------------------------------------------------------------------------------------------------------

    /** Todo o histórico de achados: raiz => [achado => primeira]. */
    public static function primeirasTodas(): array
    {
        $m = [];
        try { foreach (Banco::todos('SELECT raiz, achado, primeira FROM achado_historico') as $x) { $m[(string)$x['raiz']][(string)$x['achado']] = (string)$x['primeira']; } }
        catch (PDOException $e) { return []; }
        return $m;
    }

    /**
     * Execução diária: recalcula o caso de cada raiz com achado do universo e grava o histórico (a primeira vez se mantém; a última vira hoje).
     * $bloco [n, m]: só as raízes de índice congruente a n-1 módulo m (para repartir a CPU). @return array{casos:int,achados:int,padroes:int}
     */
    public static function diario(string $hoje, ?array $bloco = null): array
    {
        $b = self::base();
        $primeiras = self::primeirasTodas();
        $pdo = Banco::pdo();
        $a = $pdo->prepare('INSERT INTO achado_historico (raiz, achado, familia, grau, primeira, ultima, versao, reconstruido) VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
            . ' ON DUPLICATE KEY UPDATE familia = VALUES(familia), grau = VALUES(grau), ultima = VALUES(ultima), versao = VALUES(versao)');
        $c = $pdo->prepare('INSERT INTO caso_historico (raiz, grau, familias, padrao_desde, padrao_ate, primeira, ultima, versao, reconstruido) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)'
            . ' ON DUPLICATE KEY UPDATE grau = VALUES(grau), familias = VALUES(familias), ultima = VALUES(ultima), versao = VALUES(versao), padrao_ate = VALUES(padrao_ate),'
            . ' padrao_desde = IF(padrao_desde IS NULL, VALUES(padrao_desde), IF(VALUES(padrao_desde) IS NULL, padrao_desde, LEAST(padrao_desde, VALUES(padrao_desde))))');
        $n = ['casos' => 0, 'achados' => 0, 'padroes' => 0];
        $raizes = $b['no_universo'];
        sort($raizes);
        $proprio = !$pdo->inTransaction();   // numa prova a transação já é de quem chamou
        if ($proprio) { $pdo->beginTransaction(); }
        foreach ($raizes as $i => $raiz) {
            if ($bloco !== null && $i % $bloco[1] !== $bloco[0] - 1) { continue; }
            $caso = self::caso($raiz, $primeiras[$raiz] ?? [], $hoje);
            foreach ($caso['achados'] as $x) {
                $a->execute([$raiz, $x['id'], $x['familia'], $x['grau'], $x['desde'] ?? $hoje, $hoje, $caso['versao']]);
                $n['achados']++;
            }
            $datas = array_map(static fn ($x) => $x['desde'] ?? $primeiras[$raiz][$x['id']] ?? $hoje, $caso['achados']);
            $c->execute([$raiz, $caso['grau'], implode(',', $caso['familias']), $caso['padrao_desde'], $caso['padrao_ate'], $datas ? min($datas) : $hoje, $hoje, $caso['versao']]);
            $n['casos']++; $n['padroes'] += $caso['grau'] === 'padrao' ? 1 : 0;
            if ($proprio && $n['casos'] % 500 === 0) { $pdo->commit(); $pdo->beginTransaction(); }
        }
        if ($proprio) { $pdo->commit(); }
        return $n;
    }

    /**
     * Reconstrução única: onde ainda não há linha, grava o histórico a partir de `desde` (primeira = desde, reconstruído = 1) e o padrão pela regra.
     * Achado sem `desde` fica para a execução diária. $refazer apaga antes as linhas reconstruídas. @return array{casos:int,achados:int}
     */
    public static function reconstruir(string $hoje, bool $refazer = false): array
    {
        $b = self::base();
        $pdo = Banco::pdo();
        if ($refazer) {   // apaga só o que a reconstrução gravou antes (reconstruido = 1); o que o diário gravou fica
            $pdo->exec('DELETE FROM achado_historico WHERE reconstruido = 1');
            $pdo->exec('DELETE FROM caso_historico WHERE reconstruido = 1');
        }
        $tem = [];
        foreach (Banco::todos('SELECT raiz, achado FROM achado_historico') as $x) { $tem[$x['raiz'] . '|' . $x['achado']] = true; }
        $temCaso = array_flip(array_column(Banco::todos('SELECT raiz FROM caso_historico'), 'raiz'));
        $a = $pdo->prepare('INSERT IGNORE INTO achado_historico (raiz, achado, familia, grau, primeira, ultima, versao, reconstruido) VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
        $c = $pdo->prepare('INSERT IGNORE INTO caso_historico (raiz, grau, familias, padrao_desde, padrao_ate, primeira, ultima, versao, reconstruido) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
        $n = ['casos' => 0, 'achados' => 0];
        $proprio = !$pdo->inTransaction();
        if ($proprio) { $pdo->beginTransaction(); }
        foreach ($b['no_universo'] as $raiz) {
            $caso = self::caso((string)$raiz, [], $hoje);
            $comData = array_filter($caso['achados'], static fn ($x) => $x['desde'] !== null);
            foreach ($comData as $x) {
                if (isset($tem[$raiz . '|' . $x['id']])) { continue; }
                $a->execute([$raiz, $x['id'], $x['familia'], $x['grau'], $x['desde'], $hoje, $caso['versao']]);
                $n['achados']++;
            }
            if ($comData && !isset($temCaso[$raiz])) {
                $c->execute([$raiz, $caso['grau'], implode(',', $caso['familias']), $caso['padrao_desde'], $caso['padrao_ate'], min(array_column($comData, 'desde')), $hoje, $caso['versao']]);
                $n['casos']++;
            }
        }
        if ($proprio) { $pdo->commit(); }
        return $n;
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Relatórios (RF-MET-6)
    // ---------------------------------------------------------------------------------------------------------------

    /** Segunda e domingo de uma semana ISO "AAAA-Www". */
    public static function semana(string $periodo): array
    {
        if (!preg_match('/^(\d{4})-W(\d{2})$/', $periodo, $m)) { throw new InvalidArgumentException('Semana inválida: ' . $periodo); }
        $seg = (new DateTimeImmutable('today'))->setISODate((int)$m[1], (int)$m[2], 1);
        return [$seg->format('Y-m-d'), $seg->modify('+6 days')->format('Y-m-d')];
    }

    /** Primeiro e último dia de um mês "AAAA-MM". */
    public static function mes(string $periodo): array
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $periodo) || (int)substr($periodo, 5) < 1 || (int)substr($periodo, 5) > 12) { throw new InvalidArgumentException('Mês inválido: ' . $periodo); }
        $i = new DateTimeImmutable($periodo . '-01');
        return [$i->format('Y-m-d'), $i->modify('last day of this month')->format('Y-m-d')];
    }

    /** Semana ISO anterior a $hoje, "AAAA-Www". */
    public static function semanaAnterior(string $hoje): string
    {
        return (new DateTimeImmutable($hoje))->modify('-7 days')->format('o-\WW');
    }

    /** Mês anterior a $hoje, "AAAA-MM". */
    public static function mesAnterior(string $hoje): string
    {
        return (new DateTimeImmutable(substr($hoje, 0, 8) . '01'))->modify('-1 month')->format('Y-m');
    }

    /**
     * Padrões do histórico: por raiz, a data (observada) em que 3 famílias passaram a ter pista no histórico, usando a primeira vez de cada achado.
     * Puro. @param list<array{raiz:string,achado:string,familia:string,grau:string,primeira:string}> $linhas linhas atuais do achado_historico
     * @return array<string,array{observada:?string,linhas:list<array>}>
     */
    public static function padroesDoHistorico(array $linhas): array
    {
        $por = [];
        foreach ($linhas as $l) { $por[(string)$l['raiz']][] = $l; }
        $saida = [];
        foreach ($por as $raiz => $ls) {
            $ev = [];
            foreach ($ls as $l) { if ($l['grau'] === 'pista') { $ev[] = [(string)$l['primeira'], (string)$l['familia'], (string)($l['ultima'] ?? $l['primeira'])]; } }
            $saida[$raiz] = ['observada' => self::padraoDesde($ev), 'linhas' => $ls];
        }
        return $saida;
    }

    /**
     * Relatório semanal a partir das linhas atuais do histórico. Puro. `$encerrados`: raiz => [desde, ate] dos casos cujo padrão já não vale (caso_historico.padrao_ate);
     * eles não contam como padrão novo nem no total, e os que se encerraram na semana (ate dentro dela) vão em `padroes_encerrados`.
     * @return array<string,mixed>
     */
    public static function montarSemanal(array $linhas, string $de, string $ate, array $nomes = [], array $encerrados = []): array
    {
        $novos = $ganharam = $achadosNovos = $fim = [];
        $total = 0;
        foreach ($encerrados as $raiz => [$desde, $a]) {
            if ($a >= $de && $a <= $ate) { $fim[] = ['raiz' => (string)$raiz, 'nome' => $nomes[$raiz] ?? '', 'padrao_desde' => $desde, 'padrao_ate' => $a]; }
        }
        foreach (self::padroesDoHistorico($linhas) as $raiz => $p) {
            if ($p['observada'] === null || isset($encerrados[$raiz])) { continue; }
            $total++;
            $nome = $nomes[$raiz] ?? '';
            $pistas = array_filter($p['linhas'], static fn ($l) => $l['grau'] === 'pista');
            $familias = array_values(array_unique(array_column($pistas, 'familia')));
            if ($p['observada'] >= $de && $p['observada'] <= $ate) {
                $novos[] = ['raiz' => $raiz, 'nome' => $nome, 'familias' => $familias, 'padrao_desde' => $p['observada']];
                continue;
            }
            if ($p['observada'] > $ate) { continue; }
            $antes = array_unique(array_column(array_filter($pistas, static fn ($l) => $l['primeira'] < $de), 'familia'));
            foreach ($p['linhas'] as $l) {
                if ($l['primeira'] < $de || $l['primeira'] > $ate) { continue; }
                $nova = $l['grau'] === 'pista' && !in_array($l['familia'], $antes, true);
                $achadosNovos[] = ['raiz' => $raiz, 'nome' => $nome, 'achado' => $l['achado'], 'familia' => $l['familia'], 'grau' => $l['grau'], 'primeira' => $l['primeira'], 'nova_familia' => $nova];
                if ($nova) { $ganharam[$raiz] = ['raiz' => $raiz, 'nome' => $nome, 'familias' => $familias, 'familia_nova' => $l['familia']]; }
            }
        }
        return ['padroes_novos' => $novos, 'padroes_encerrados' => $fim, 'padroes_que_ganharam_familia' => array_values($ganharam), 'achados_novos_de_padroes_antigos' => $achadosNovos, 'total_de_padroes' => $total];
    }

    /** Linhas atuais do histórico (as da última execução gravada). */
    private static function linhasAtuais(): array
    {
        return Banco::todos('SELECT raiz, achado, familia, grau, primeira, ultima FROM achado_historico WHERE ultima = (SELECT MAX(ultima) FROM achado_historico)');
    }

    private static function nomes(array $raizes): array
    {
        if (!$raizes) { return []; }
        $n = [];
        foreach (array_chunk(array_values($raizes), 500) as $lote) {
            foreach (Banco::todos('SELECT raiz, razao_social FROM empresa_receita WHERE raiz IN (' . implode(',', array_fill(0, count($lote), '?')) . ')', $lote) as $x) { $n[(string)$x['raiz']] = (string)$x['razao_social']; }
        }
        return $n;
    }

    /** @return array<string,mixed> o relatório semanal de uma semana "AAAA-Www", do banco */
    public static function relatorioSemanal(string $periodo, string $hoje): array
    {
        [$de, $ate] = self::semana($periodo);
        $linhas = self::linhasAtuais();
        $encerrados = [];
        try { foreach (Banco::todos("SELECT raiz, padrao_desde, padrao_ate FROM caso_historico WHERE grau = 'padrao' AND padrao_ate IS NOT NULL") as $x) { $encerrados[(string)$x['raiz']] = [(string)$x['padrao_desde'], (string)$x['padrao_ate']]; } }
        catch (PDOException $e) { $encerrados = []; }
        $nomes = self::nomes(array_unique(array_merge(array_column($linhas, 'raiz'), array_keys($encerrados))));
        return ['tipo' => 'semanal', 'periodo' => $periodo, 'de' => $de, 'ate' => $ate, 'gerado_em' => $hoje, 'versao' => self::versao(), 'aviso' => self::AVISO]
            + self::montarSemanal($linhas, $de, $ate, $nomes, $encerrados) + ['ia' => self::relatorioIA($periodo, $de), 'orgaos' => self::montarSemanalOrgaos(self::orgaosAtuais(), $de, $ate), 'eventos' => self::eventosDaSemana($de, $ate, $hoje)];
    }

    /** Bloco de eventos do semanal (RF-EVT-4); se falhar, o resto do relatório sai e o bloco diz que não saiu. */
    private static function eventosDaSemana(string $de, string $ate, string $hoje): array
    {
        try { return Eventos::semanal($de, $ate, $hoje); }
        catch (Throwable $e) { error_log((string)$e); return ['erro' => 'O bloco de eventos não saiu nesta execução: ' . $e->getMessage()]; }
    }

    /**
     * Relatório mensal (metodo.md, seção 4). $rotulos: lista de {raiz, caso, data, fonte, conferida}; $padroes: raiz => padrao_desde (casos em padrão);
     * $tomadas: raiz => matérias de apuração no Diário; $falsos: raiz => fatores marcados como falso positivo; $taxas e $taxasAnteriores: id => [n, base, pct]. Puro.
     * @return array<string,mixed>
     */
    public static function montarMensal(array $rotulos, array $padroes, array $tomadas, array $falsos, array $taxas, ?array $taxasAnteriores, array $nomes = []): array
    {
        $viraram = $semPadrao = [];
        foreach ($rotulos as $r) {
            $pd = $padroes[$r['raiz']] ?? null;
            $linha = ['raiz' => $r['raiz'], 'caso' => $r['caso'], 'data_apuracao' => $r['data'], 'fonte' => $r['fonte'], 'conferida' => (bool)$r['conferida'], 'padrao_desde' => $pd];
            if ($pd !== null && $pd <= $r['data']) {
                $viraram[] = $linha + ['antecedencia_dias' => (int)((strtotime($r['data']) - strtotime($pd)) / 86400)];
            } else {
                $semPadrao[] = $linha;
            }
        }
        $tomadasPadrao = $tomadasSem = [];
        foreach ($tomadas as $raiz => $n) {
            if (isset($padroes[$raiz])) { $tomadasPadrao[] = ['raiz' => $raiz, 'nome' => $nomes[$raiz] ?? '', 'materias' => $n, 'padrao_desde' => $padroes[$raiz]]; }
            else { $tomadasSem[] = ['raiz' => $raiz, 'nome' => $nomes[$raiz] ?? '', 'materias' => $n]; }
        }
        $fp = [];
        foreach ($falsos as $raiz => $fatores) { if (isset($padroes[$raiz])) { $fp[] = ['raiz' => $raiz, 'nome' => $nomes[$raiz] ?? '', 'fatores' => $fatores, 'padrao_desde' => $padroes[$raiz]]; } }
        $variacao = [];
        foreach ($taxas as $id => $t) {
            $ant = $taxasAnteriores[$id] ?? null;
            $variacao[$id] = ['n' => $t[0], 'base' => $t[1], 'pct' => $t[2], 'pct_anterior' => $ant[2] ?? null, 'variacao_pontos' => $ant === null ? null : round($t[2] - $ant[2], 2)];
        }
        return ['padroes_que_viraram_apuracao' => $viraram, 'apuracoes_sem_padrao_anterior' => $semPadrao, 'tomadas_de_contas_em_padroes' => $tomadasPadrao,
            'tomadas_de_contas_fora_de_padroes' => count($tomadasSem), 'tomadas_de_contas_fora_de_padroes_amostra' => array_slice($tomadasSem, 0, 50),
            'padroes_marcados_como_falso_positivo' => $fp, 'total_de_padroes' => count($padroes), 'taxas_de_base' => $variacao];
    }

    /** @return array<string,mixed> o relatório mensal de "AAAA-MM", do banco e dos rótulos em docs/indicios/casos/rotulos.json */
    public static function relatorioMensal(string $periodo, string $hoje, ?string $dir = null): array
    {
        [$de, $ate] = self::mes($periodo);
        $dir ??= self::pastaRelatorios();
        $rotulos = json_decode((string)@file_get_contents(RAIZ . '/docs/indicios/casos/rotulos.json'), true) ?: [];
        $padroes = [];
        foreach (Banco::todos("SELECT raiz, padrao_desde FROM caso_historico WHERE padrao_desde IS NOT NULL AND padrao_desde <= ?", [$ate]) as $x) { $padroes[(string)$x['raiz']] = (string)$x['padrao_desde']; }
        $todas = array_column(Banco::todos('SELECT raiz FROM caso_historico'), 'raiz');
        $tomadas = TomadasContas::contagemPorRaiz(array_values(array_unique(array_merge($todas, array_column($rotulos, 'raiz')))));
        $falsos = [];
        foreach (Banco::todos("SELECT chave, fator FROM risco_revisao WHERE alvo = 'empresa' AND decisao = 'falso_positivo' AND revogado IS NULL ORDER BY id") as $x) { $falsos[(string)$x['chave']][] = (string)$x['fator']; }
        $ant = null;
        $arq = $dir . '/mensal-' . (new DateTimeImmutable($de))->modify('-1 month')->format('Y-m') . '.json';
        if (is_file($arq)) { $ant = (json_decode((string)file_get_contents($arq), true) ?: [])['taxas_de_base'] ?? null; $ant = $ant ? array_map(static fn ($t) => [$t['n'], $t['base'], $t['pct']], $ant) : null; }
        $nomes = self::nomes(array_unique(array_merge(array_keys($padroes), array_keys($tomadas), array_column($rotulos, 'raiz'))));
        return ['tipo' => 'mensal', 'periodo' => $periodo, 'de' => $de, 'ate' => $ate, 'gerado_em' => $hoje, 'versao' => self::versao(), 'aviso' => self::AVISO]
            + self::montarMensal($rotulos, $padroes, $tomadas, $falsos, self::taxas(), $ant, $nomes) + ['orgaos' => self::mensalOrgaos($ate)];
    }

    /** Grava o relatório sem sobrescrever o anterior se algo falhar no meio: escreve num temporário e renomeia. Junta as falhas pendentes e as limpa. */
    public static function gravarRelatorio(string $dir, string $nome, array $dados): string
    {
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) { throw new RuntimeException('Não consegui criar ' . $dir); }
        $falhas = self::falhasPendentes($dir);
        $dados['falhas_da_execucao_anterior'] = $falhas;
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $destino = $dir . '/' . $nome . '.json';
        $tmp = $destino . '.tmp';
        if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false || !rename($tmp, $destino)) { @unlink($tmp); throw new RuntimeException('Não consegui gravar ' . $destino); }
        if ($falhas) { @unlink($dir . '/falhas.json'); }
        return $destino;
    }

    /** Registra uma falha de execução para o próximo relatório mostrar. */
    public static function registrarFalha(string $dir, string $comando, string $erro, string $quando): void
    {
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        $f = self::falhasPendentes($dir);
        $f[] = ['quando' => $quando, 'comando' => $comando, 'erro' => mb_substr($erro, 0, 500)];
        @file_put_contents($dir . '/falhas.json', json_encode($f, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    public static function falhasPendentes(string $dir): array
    {
        $a = $dir . '/falhas.json';
        return is_file($a) ? (json_decode((string)file_get_contents($a), true) ?: []) : [];
    }

    /** Relatórios existentes, do mais novo para o mais antigo: nome => ['tipo','periodo']. */
    public static function listarRelatorios(?string $dir = null): array
    {
        $dir ??= self::pastaRelatorios();
        $l = [];
        foreach (glob($dir . '/*.json') ?: [] as $a) {
            $n = basename($a, '.json');
            if (preg_match('/^(semanal|mensal)-(\d{4}-(?:W\d{2}|\d{2}))$/', $n, $m)) { $l[$n] = ['tipo' => $m[1], 'periodo' => $m[2]]; }
        }
        krsort($l);
        return $l;
    }

    /** Um relatório pelo nome (só os nomes válidos), ou null. */
    public static function lerRelatorio(string $nome, ?string $dir = null): ?array
    {
        if (!preg_match('/^(semanal-\d{4}-W\d{2}|mensal-\d{4}-\d{2})$/', $nome)) { return null; }
        $a = ($dir ?? self::pastaRelatorios()) . '/' . $nome . '.json';
        return is_file($a) ? (json_decode((string)file_get_contents($a), true) ?: null) : null;
    }

    /** Casos em padrão para a página de alertas: raiz, nome, famílias, padrao_desde, padrao_ate (null = vigente). Vigentes primeiro, do mais recente ao mais antigo; depois os encerrados, pelo fim. Sem a tabela: []. */
    public static function casosComPadrao(): array
    {
        try {
            $l = Banco::todos("SELECT c.raiz, c.familias, c.padrao_desde, c.padrao_ate, r.razao_social AS nome FROM caso_historico c LEFT JOIN empresa_receita r ON r.raiz = c.raiz"
                . " WHERE c.grau = 'padrao' AND c.ultima = (SELECT MAX(ultima) FROM caso_historico) ORDER BY c.padrao_ate IS NULL DESC, c.padrao_ate DESC, c.padrao_desde DESC, c.raiz");
        } catch (PDOException $e) { return []; }
        return array_map(static fn ($x) => ['raiz' => (string)$x['raiz'], 'nome' => (string)($x['nome'] ?? ''), 'familias' => array_filter(explode(',', (string)$x['familias'])),
            'padrao_desde' => (string)$x['padrao_desde'], 'padrao_ate' => $x['padrao_ate'] !== null ? (string)$x['padrao_ate'] : null], $l);
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Leitura por órgão (RF-ORG-1 a RF-ORG-5, AD-ORG-1; metodo.md, seção 8)
    // ---------------------------------------------------------------------------------------------------------------

    /** Valor mínimo, em contratos com fornecedor privado na janela, para a unidade entrar no universo. */
    public const ORG_MINIMO = 10_000_000.0;
    /** Finalidade: parte mínima da categoria no gasto da unidade e razão mínima contra a parte dela no Estado. */
    public const ORG_FINALIDADE_PARTE = 0.20;
    public const ORG_FINALIDADE_RAZAO = 10.0;
    /** Primeiro fim de trimestre da reconstrução do histórico. */
    public const ORG_PRIMEIRO_TRIMESTRE = '2021-03-31';
    /** Famílias do órgão (metodo.md, seção 8). Padrão = pistas de 3 ou mais delas. */
    public const ORG_FAMILIAS = ['concentração', 'modalidade', 'fornecedores', 'finalidade'];

    /** Achados do órgão: id => [família, título]. Modalidade tem dois sinais (contratação direta e série de inexigibilidade). */
    public const ORG_ACHADOS = [
        'org_concentracao' => ['concentração', 'Valor concentrado em poucos fornecedores'],
        'org_direta' => ['modalidade', 'Parte do valor em dispensa e inexigibilidade'],
        'org_serie' => ['modalidade', 'Série de inexigibilidades com o mesmo fornecedor'],
        'org_fornecedores' => ['fornecedores', 'Valor contratado com fornecedores em padrão'],
        'org_finalidade' => ['finalidade', 'Categoria de objeto atípica para a unidade'],
    ];

    /** Roteiro dos achados do órgão (RF-ORG-3), no formato de Empresas::ROTEIRO: [explicação legítima provável, o que resolve, onde]. */
    public const ROTEIRO_ORGAO = [
        'org_concentracao' => ['Central de compras ou órgão-meio que compra para outros órgãos; unidade pequena com um único serviço essencial, que tem poucos fornecedores; ou programa de governo com fornecedor definido em lei ou convênio',
            'Plano anual de contratações, regimento e finalidade legal da unidade, ato que delega a compra e processos (SEI) dos maiores contratos com cada um dos quatro maiores fornecedores',
            'Diário Oficial (regimento e delegação), plano anual de contratações no portal do órgão, processos SEI e SIGA'],
        'org_direta' => ['Contratação direta prevista em lei para o objeto (dispensa por valor ou por emergência, inexigibilidade por fornecedor exclusivo, Lei 14.133, arts. 74 e 75); unidade que compra serviço essencial único; ou programa de governo com fornecedor definido em lei ou convênio',
            'Plano anual de contratações, justificativa de cada dispensa ou inexigibilidade, regimento e finalidade legal da unidade e processos (SEI) dos maiores contratos',
            'Processos SEI, plano anual de contratações no portal do órgão e SIGA (tipo de aquisição)'],
        'org_serie' => ['Fornecedor único ou de notória especialização que a unidade precisa várias vezes no ano, ou serviço essencial renovado por etapas',
            'Justificativa de inexigibilidade de cada contrato, pesquisa de preços, plano anual de contratações e se o objeto cabia numa só contratação',
            'Processos SEI de cada contratação e SIGA'],
        'org_fornecedores' => ['Central de compras ou órgão-meio que contrata fornecedores grandes e regulares, que também atendem outras unidades; o padrão do fornecedor é pista para verificação, não conclusão',
            'Ficha de cada fornecedor em padrão (os fatos e os documentos que decidem cada pista) e os processos (SEI) dos maiores contratos da unidade com eles',
            'Ficha do fornecedor no painel, processos SEI e SIGA'],
        'org_finalidade' => ['A categoria pode ser a finalidade legal da unidade (escola de governo que compra cursos, unidade de saúde que compra serviço clínico) ou programa de governo com fornecedor definido em lei ou convênio',
            'Regimento e finalidade legal da unidade, ato que delega a compra, plano anual de contratações e processos (SEI) dos maiores contratos da categoria',
            'Diário Oficial (regimento e delegação), plano anual de contratações no portal do órgão, processos SEI e SIGA (objeto)'],
    ];

    /** Parte, em %, com uma casa decimal. */
    private static function pct1(float $x): string
    {
        return number_format(100 * $x, 1, ',', '.') . '%';
    }

    /** Há 3 ou mais datas (AAAA-MM-DD) dentro de 365 dias, contando a partir de qualquer uma delas. Puro. */
    public static function temSerie(array $datas): bool
    {
        sort($datas);
        for ($i = 0, $k = count($datas) - 2; $i < $k; $i++) {
            if (strtotime($datas[$i + 2] . ' UTC') - strtotime($datas[$i] . ' UTC') <= 365 * 86400) { return true; }
        }
        return false;
    }

    /** Valor do k-ésimo maior, com k = 10% das unidades arredondado para cima (as 10% mais altas). Puro. */
    public static function corteTop(array $valores): float
    {
        rsort($valores);
        return $valores ? (float)$valores[max(1, intdiv(count($valores) + 9, 10)) - 1] : 0.0;
    }

    /**
     * Contratos do SIGA com fornecedor privado, agrupados por unidade, fornecedor, dia, modalidade e categoria de objeto, desde 2019 (a primeira janela de
     * 24 meses termina em março de 2021). Linhas [sigla, raiz, data, valor, modalidade (0 outra, 1 dispensa, 2 inexigibilidade), categoria ('' sem), contratos];
     * `nomes`: sigla => nome por extenso. Pesado (uma leitura do siga_contrato): em cache, aquecido por `tools/aquecer_alertas.php orgaos`.
     * @return array{linhas:list<array>,nomes:array<string,string>}
     */
    public static function orgaoFonte(bool $forcar = false): array
    {
        return Interno::emCache('orgaos-linhas-' . self::versao(), static fn () => self::orgaoFonteCalcular(), $forcar, 'orgaos-linhas');
    }

    private static function orgaoFonteCalcular(): array
    {
        $privadas = self::raizesPrivadas(true);
        $pdo = Banco::pdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $agg = []; $nomes = []; $cat = [];
        try {
            $q = $pdo->query("SELECT SUBSTRING_INDEX(unidade, ' - ', 1) AS un, unidade, LEFT(cnpj, 8) AS raiz, data_contratacao AS d, valor_total AS v, tipo_aquisicao AS tipo, objeto"
                . ' FROM siga_contrato WHERE ' . Empresas::sigaValido() . " AND data_contratacao >= '2019-01-01' AND valor_total > 0 AND CHAR_LENGTH(cnpj) = 14");
            foreach ($q as $r) {
                $raiz = (string)$r['raiz'];
                $un = trim((string)$r['un']);
                if ($un === '' || !isset($privadas[$raiz])) { continue; }
                if (!isset($nomes[$un]) && ($p = strpos((string)$r['unidade'], ' - ')) !== false) { $nomes[$un] = trim(substr((string)$r['unidade'], $p + 3)); }
                $t = (string)$r['tipo'];
                $mod = stripos($t, 'nexigib') !== false ? 2 : (stripos($t, 'ispensa') !== false ? 1 : 0);
                $o = (string)$r['objeto'];
                if (isset($cat[$o])) { $c = $cat[$o]; } else { $c = Empresas::categoriaRamoObjeto($o) ?? ''; if (count($cat) < 50000) { $cat[$o] = $c; } }
                $k = $un . "\t" . $raiz . "\t" . $r['d'] . "\t" . $mod . "\t" . $c;
                if (isset($agg[$k])) { $agg[$k][0] += (float)$r['v']; $agg[$k][1]++; } else { $agg[$k] = [(float)$r['v'], 1]; }
            }
            $q->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        $linhas = [];
        foreach ($agg as $k => [$v, $n]) {
            [$un, $raiz, $d, $mod, $c] = explode("\t", (string)$k);
            $linhas[] = [$un, $raiz, $d, round($v, 2), (int)$mod, $c, $n];
        }
        return ['linhas' => $linhas, 'nomes' => $nomes];
    }

    /** Fornecedores em padrão na leitura por empresa: raiz => [padrao_desde, padrao_ate (null = vigente)] (caso_historico). Sem a tabela: []. @return array<string,array{0:string,1:?string}> */
    public static function orgaoPadroes(): array
    {
        try {
            $m = [];
            foreach (Banco::todos("SELECT raiz, padrao_desde, padrao_ate FROM caso_historico WHERE grau = 'padrao' AND padrao_desde IS NOT NULL") as $x) { $m[(string)$x['raiz']] = [(string)$x['padrao_desde'], $x['padrao_ate'] !== null ? (string)$x['padrao_ate'] : null]; }
            return $m;
        } catch (PDOException $e) { return []; }
    }

    /**
     * A leitura por órgão numa data: sinais, cortes dos 10% mais altos, pistas, achados com as quatro partes e grau de cada unidade do universo
     * (R$ 10 milhões ou mais em contratos com fornecedor privado nos 24 meses até `$fim`). Puro.
     * @param list<array> $linhas saída de orgaoFonte()['linhas']; $padroes: raiz => padrao_desde, ou [padrao_desde, padrao_ate|null] (fornecedores em padrão; vale o que tem o intervalo de padrão, até `padrao_ate` ou sem fim, cruzando a janela de 24 meses);
     *        $nomes: sigla => nome por extenso
     * @return array{fim:string,de:string,universo:int,cortes:array<string,float>,taxas:array<string,int>,unidades:array<string,array>}
     */
    public static function orgaoAvaliar(array $linhas, array $padroes, string $fim, array $nomes = []): array
    {
        $de = (new DateTimeImmutable($fim))->modify('-' . self::JANELA_MESES . ' months')->format('Y-m-d');
        $un = []; $estado = 0.0; $estadoCat = [];
        foreach ($linhas as [$u, $raiz, $d, $v, $mod, $c, $n]) {
            if ($d <= $de || $d > $fim) { continue; }
            if (!isset($un[$u])) { $un[$u] = ['total' => 0.0, 'direta' => 0.0, 'padrao' => 0.0, 'raiz' => [], 'padrao_raiz' => [], 'cat' => [], 'inex' => []]; }
            $x = &$un[$u];
            $x['total'] += $v;
            $x['raiz'][$raiz] = ($x['raiz'][$raiz] ?? 0.0) + $v;
            if ($mod > 0) { $x['direta'] += $v; }
            if ($mod === 2) { for ($i = 0; $i < min($n, 50); $i++) { $x['inex'][$raiz][] = $d; } }
            if (isset($padroes[$raiz]) && ((array)$padroes[$raiz])[0] <= $fim && (((array)$padroes[$raiz])[1] ?? $fim) > $de) { $x['padrao'] += $v; $x['padrao_raiz'][$raiz] = ($x['padrao_raiz'][$raiz] ?? 0.0) + $v; }
            if ($c !== '') { $x['cat'][$c] = ($x['cat'][$c] ?? 0.0) + $v; $estadoCat[$c] = ($estadoCat[$c] ?? 0.0) + $v; }
            unset($x);
            $estado += $v;
        }
        $univ = array_filter($un, static fn (array $x): bool => $x['total'] >= self::ORG_MINIMO);
        ksort($univ);
        $M = count($univ);
        $sin = [];
        foreach ($univ as $u => $x) {
            arsort($x['raiz']);
            $maiores = array_slice($x['raiz'], 0, 4, true);
            $serie = [];
            foreach ($x['inex'] as $raiz => $datas) { if (self::temSerie($datas)) { $serie[] = (string)$raiz; } }
            $fin = [];
            foreach ($x['cat'] as $c => $v) {
                $p = $v / $x['total']; $e = $estado > 0 ? ($estadoCat[$c] ?? 0.0) / $estado : 0.0;
                if ($p >= self::ORG_FINALIDADE_PARTE && $p >= self::ORG_FINALIDADE_RAZAO * $e) { $fin[] = ['categoria' => (string)$c, 'parte' => $p, 'parte_estado' => $e, 'valor' => $v]; }
            }
            usort($fin, static fn ($a, $b) => $b['parte'] <=> $a['parte']);
            arsort($x['padrao_raiz']);
            $sin[$u] = ['concentracao' => array_sum($maiores) / $x['total'], 'direta' => $x['direta'] / $x['total'], 'serie' => count($serie), 'fornecedores' => $x['padrao'] / $x['total'],
                'finalidade' => $fin, 'maiores' => $maiores, 'valor_direta' => $x['direta'], 'valor_padrao' => $x['padrao'], 'padrao_raiz' => $x['padrao_raiz'], 'serie_raizes' => $serie, 'total' => $x['total']];
        }
        $cortes = [];
        foreach (['concentracao', 'direta', 'serie', 'fornecedores'] as $k) { $cortes[$k] = self::corteTop(array_column($sin, $k)); }
        $pista = [];
        foreach ($sin as $u => $s) {
            $pista[$u] = ['org_concentracao' => $s['concentracao'] > 0 && $s['concentracao'] >= $cortes['concentracao'], 'org_direta' => $s['direta'] > 0 && $s['direta'] >= $cortes['direta'],
                'org_serie' => $s['serie'] > 0 && $s['serie'] >= $cortes['serie'], 'org_fornecedores' => $s['fornecedores'] > 0 && $s['fornecedores'] >= $cortes['fornecedores'],
                'org_finalidade' => $s['finalidade'] !== []];
        }
        $taxas = [];
        foreach (array_keys(self::ORG_ACHADOS) as $id) { $taxas[$id] = count(array_filter($pista, static fn (array $p): bool => $p[$id])); }
        $out = [];
        foreach ($sin as $u => $s) {
            $ach = [];
            $add = static function (string $id, string $fato) use (&$ach, $taxas, $M, $pista, $u): void {
                $ach[] = ['id' => $id, 'familia' => self::ORG_ACHADOS[$id][0], 'titulo' => self::ORG_ACHADOS[$id][1], 'fato' => $fato, 'link' => null, 'desde' => null, 'ate' => null,
                    'raridade' => self::raridade($taxas[$id], $M), 'roteiro' => self::ROTEIRO_ORGAO[$id], 'grau' => $pista[$u][$id] ? 'pista' : 'anotacao'];
            };
            $janela = 'nos 24 meses até ' . self::br($fim) . ' (SIGA, contratos com fornecedor privado)';
            $add('org_concentracao', 'Os 4 maiores fornecedores receberam ' . self::pct1($s['concentracao']) . ' dos ' . self::brl($s['total']) . ' contratados pela unidade ' . $janela . '; o corte das 10% de unidades mais altas é ' . self::pct1($cortes['concentracao']) . '.');
            if ($s['direta'] > 0) { $add('org_direta', self::pct1($s['direta']) . ' do valor (' . self::brl($s['valor_direta']) . ' de ' . self::brl($s['total']) . ') foi contratado por dispensa ou inexigibilidade ' . $janela . '; o corte das 10% de unidades mais altas é ' . self::pct1($cortes['direta']) . '.'); }
            if ($s['serie'] > 0) { $add('org_serie', $s['serie'] . ' fornecedor(es) com 3 ou mais contratos por inexigibilidade em 365 dias nesta unidade ' . $janela . '; o corte das 10% de unidades mais altas é ' . (int)$cortes['serie'] . '.'); }
            if ($s['fornecedores'] > 0) { $add('org_fornecedores', self::pct1($s['fornecedores']) . ' do valor (' . self::brl($s['valor_padrao']) . ') foi contratado com ' . count($s['padrao_raiz']) . ' fornecedor(es) que a leitura por empresa já classifica como padrão ' . $janela . '; o corte das 10% de unidades mais altas é ' . self::pct1($cortes['fornecedores']) . '.'); }
            if ($s['finalidade']) {
                $f = $s['finalidade'][0];
                $add('org_finalidade', 'Contratos de ' . $f['categoria'] . ' somam ' . self::pct1($f['parte']) . ' do gasto da unidade (' . self::brl($f['valor']) . ') ' . $janela . ', ' . number_format($f['parte_estado'] > 0 ? $f['parte'] / $f['parte_estado'] : 0, 1, ',', '.')
                    . ' vezes a parte dessa categoria no gasto do Estado (' . self::pct1($f['parte_estado']) . ').' . (count($s['finalidade']) > 1 ? ' Mais ' . (count($s['finalidade']) - 1) . ' categoria(s) nas mesmas condições.' : ''));
            }
            $pistas = array_values(array_filter($ach, static fn (array $a): bool => $a['grau'] === 'pista'));
            $familias = array_values(array_unique(array_column($pistas, 'familia')));
            $out[$u] = ['sigla' => (string)$u, 'nome' => (string)($nomes[$u] ?? ''), 'total' => round($s['total'], 2), 'achados' => $ach, 'familias' => $familias,
                'grau' => count($familias) >= 3 ? 'padrao' : ($pistas ? 'pista' : ($ach ? 'anotacao' : 'nenhum')),
                'documentos' => array_keys(array_flip(array_column(array_column($pistas, 'roteiro'), 1))),
                'maiores' => array_map(static fn ($raiz, $v) => [(string)$raiz, round($v, 2)], array_keys($s['maiores']), array_values($s['maiores'])),
                'forn_padrao' => array_map(static fn ($raiz, $v) => [(string)$raiz, round($v, 2)], array_keys(array_slice($s['padrao_raiz'], 0, 20, true)), array_values(array_slice($s['padrao_raiz'], 0, 20, true))),
                'n_forn_padrao' => count($s['padrao_raiz'])];
        }
        return ['fim' => $fim, 'de' => $de, 'universo' => $M, 'estado_total' => round($estado, 2), 'cortes' => $cortes, 'taxas' => $taxas, 'unidades' => $out];
    }

    /** A leitura por órgão de hoje, calculada sobre a fonte em cache e os padrões atuais. */
    public static function orgaoCalcular(?string $hoje = null): array
    {
        $f = self::orgaoFonte();
        return self::orgaoAvaliar($f['linhas'], self::orgaoPadroes(), $hoje ?? date('Y-m-d'), $f['nomes']) + ['versao' => self::versao()];
    }

    /** Base da leitura por órgão em cache da versão das regras (cada processo lê uma vez). O cron diário a recalcula depois dos padrões de empresa. */
    public static function orgaoBase(bool $forcar = false, ?string $hoje = null): array
    {
        return Interno::emCache('orgaos-' . self::versao(), static fn () => self::orgaoCalcular($hoje), $forcar, 'orgaos');
    }

    /** O caso de uma unidade (sigla do SIGA): a leitura de hoje mais o que o histórico guarda (padrão desde). null se a unidade não está no universo. */
    public static function orgaoCaso(string $sigla): ?array
    {
        $b = self::orgaoBase();
        $u = $b['unidades'][$sigla] ?? null;
        if ($u === null) { return null; }
        try { $h = Banco::um('SELECT padrao_desde FROM orgao_historico WHERE sigla = ?', [$sigla]) ?: []; } catch (PDOException $e) { $h = []; }
        return $u + ['padrao_desde' => $h['padrao_desde'] ?? null, 'fim' => $b['fim'], 'de' => $b['de'], 'universo' => $b['universo'], 'cortes' => $b['cortes'], 'taxas' => $b['taxas'], 'versao' => $b['versao']];
    }

    /** O caso de uma unidade pela chave da URL (a sigla em minúsculas), ou null. */
    public static function orgaoPorChave(string $chave): ?array
    {
        foreach (array_keys(self::orgaoBase()['unidades']) as $sigla) {
            if (strtolower((string)$sigla) === $chave) { return self::orgaoCaso((string)$sigla); }
        }
        return null;
    }

    /** Minuta de LAI do órgão com os documentos das pistas (RF-ORG-4). Sem nome de fornecedor nem de pessoa. Puro. @param array $caso saída de orgaoCaso */
    public static function orgaoMinutaLai(array $caso): string
    {
        $pistas = array_values(array_filter($caso['achados'], static fn (array $a): bool => $a['grau'] === 'pista'));
        $l = ['Minuta para revisão humana. Indício para verificação, não acusação.', '', 'Identificação',
            '- Unidade: ' . $caso['sigla'] . ($caso['nome'] !== '' ? ' - ' . $caso['nome'] : '') . ' (SIGA)',
            '- Janela: de ' . self::br($caso['de']) . ' a ' . self::br($caso['fim']) . ' (24 meses)', '', 'Fatos observados'];
        foreach ($pistas as $a) { $l[] = '- ' . $a['titulo'] . ' (família: ' . $a['familia'] . '): ' . $a['fato']; }
        if (!$pistas) { $l[] = '- Nenhum.'; }
        $l[] = ''; $l[] = 'Pedido (Lei 12.527/2011, Lei de Acesso à Informação)';
        foreach ($caso['documentos'] as $d) { $l[] = '- ' . $d . '.'; }
        if (!$caso['documentos']) { $l[] = '- Plano anual de contratações, regimento e finalidade legal da unidade, ato de delegação da compra e processos (SEI) dos maiores contratos.'; }
        $l[] = ''; $l[] = 'Solicito cópia ou acesso aos documentos acima, no prazo da lei.';
        return implode("\n", $l) . "\n";
    }

    /** Nomes dos fornecedores (raiz => razão social), para a página do órgão. */
    public static function orgaoNomes(array $raizes): array
    {
        return self::nomes($raizes);
    }

    /** Linhas gravadas por orgaoDiario/orgaoReconstruir: sigla => [padrao_desde, familias_desde (família => data), primeira]. */
    private static function orgaoExistentes(): array
    {
        $m = [];
        foreach (Banco::todos('SELECT sigla, padrao_desde, familias_desde, primeira FROM orgao_historico') as $x) {
            $m[(string)$x['sigla']] = ['padrao_desde' => $x['padrao_desde'], 'familias_desde' => json_decode((string)$x['familias_desde'], true) ?: [], 'primeira' => (string)$x['primeira']];
        }
        return $m;
    }

    /** Resumo medido de uma avaliação (universo, cortes e quantas unidades em cada grau), gravado em `cortes` e mostrado no relatório. */
    public static function orgaoMedida(array $b): array
    {
        $graus = array_count_values(array_column($b['unidades'], 'grau'));
        return ['fim' => $b['fim'], 'universo' => $b['universo'], 'cortes' => $b['cortes'], 'taxas' => $b['taxas'], 'em_padrao' => $graus['padrao'] ?? 0, 'com_pista' => $graus['pista'] ?? 0];
    }

    private static function orgaoGravar(array $linhas, bool $reconstruido, bool $ignorar): void
    {
        $pdo = Banco::pdo();
        $sql = 'INSERT' . ($ignorar ? ' IGNORE' : '') . ' INTO orgao_historico (sigla, nome, grau, familias, padrao_desde, familias_desde, primeira, ultima, reconstruido, versao_regras, cortes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            . ($ignorar ? '' : ' ON DUPLICATE KEY UPDATE nome = VALUES(nome), grau = VALUES(grau), familias = VALUES(familias), padrao_desde = VALUES(padrao_desde), familias_desde = VALUES(familias_desde),'
                . ' ultima = VALUES(ultima), versao_regras = VALUES(versao_regras), cortes = VALUES(cortes)');
        $st = $pdo->prepare($sql);
        $proprio = !$pdo->inTransaction();
        if ($proprio) { $pdo->beginTransaction(); }
        foreach ($linhas as $l) {
            $st->execute([$l['sigla'], $l['nome'] !== '' ? $l['nome'] : null, $l['grau'], implode(',', $l['familias']), $l['padrao_desde'], json_encode($l['familias_desde'], JSON_UNESCAPED_UNICODE),
                $l['primeira'], $l['ultima'], $reconstruido ? 1 : 0, self::versao(), json_encode($l['medida'], JSON_UNESCAPED_UNICODE)]);
        }
        if ($proprio) { $pdo->commit(); }
    }

    /**
     * Execução diária do órgão: recalcula a base (com os padrões de empresa já gravados), grava o histórico (a primeira vez, o padrão desde e a primeira data de cada
     * família se mantêm; a última vira hoje). @return array{unidades:int,padroes:int,universo:int,cortes:array<string,float>}
     */
    public static function orgaoDiario(string $hoje): array
    {
        $b = self::orgaoBase(true, $hoje);
        $ex = self::orgaoExistentes();
        $medida = self::orgaoMedida($b);
        $linhas = [];
        foreach ($b['unidades'] as $sigla => $u) {
            $e = $ex[$sigla] ?? null;
            $fd = $e['familias_desde'] ?? [];
            foreach ($u['familias'] as $f) { $fd[$f] ??= $hoje; }
            $linhas[] = ['sigla' => (string)$sigla, 'nome' => $u['nome'], 'grau' => $u['grau'], 'familias' => $u['familias'], 'familias_desde' => $fd, 'primeira' => $e['primeira'] ?? $hoje, 'ultima' => $hoje,
                'padrao_desde' => $e['padrao_desde'] ?? ($u['grau'] === 'padrao' ? $hoje : null), 'medida' => $medida];
        }
        self::orgaoGravar($linhas, false, false);
        return ['unidades' => count($linhas), 'padroes' => $medida['em_padrao'], 'universo' => $b['universo'], 'cortes' => $b['cortes']];
    }

    /**
     * Reconstrução única: avalia a janela de 24 meses no fim de cada trimestre desde 2021 (com os padrões de empresa que já valiam naquela data) e grava, onde ainda
     * não há linha, o primeiro trimestre em padrão (`padrao_desde`), em que cada família teve pista e o primeiro em que a unidade esteve no universo; grau, famílias e
     * cortes são os de hoje. $refazer apaga antes as linhas reconstruídas. @return array{unidades:int,trimestres:int,padroes:int}
     */
    public static function orgaoReconstruir(string $hoje, bool $refazer = false): array
    {
        $f = self::orgaoFonte();
        $padroes = self::orgaoPadroes();
        $primeira = $padrao = $fam = [];
        $n = 0;
        for ($m = new DateTimeImmutable(substr(self::ORG_PRIMEIRO_TRIMESTRE, 0, 8) . '01'); ($dia = $m->modify('last day of this month')->format('Y-m-d')) <= $hoje; $m = $m->modify('+3 months')) {
            $a = self::orgaoAvaliar($f['linhas'], $padroes, $dia, $f['nomes']);
            $n++;
            foreach ($a['unidades'] as $s => $u) {
                $primeira[$s] ??= $dia;
                if ($u['grau'] === 'padrao') { $padrao[$s] ??= $dia; }
                foreach ($u['familias'] as $fa) { $fam[$s][$fa] ??= $dia; }
            }
        }
        $b = self::orgaoAvaliar($f['linhas'], $padroes, $hoje, $f['nomes']);
        $medida = self::orgaoMedida($b);
        if ($refazer) { Banco::pdo()->exec('DELETE FROM orgao_historico WHERE reconstruido = 1'); }
        $linhas = [];
        foreach ($primeira as $s => $p) {
            $u = $b['unidades'][$s] ?? null;
            $fd = $fam[$s] ?? [];
            if ($u) { foreach ($u['familias'] as $fa) { $fd[$fa] ??= $hoje; } }
            $linhas[] = ['sigla' => (string)$s, 'nome' => $u['nome'] ?? (string)($f['nomes'][$s] ?? ''), 'grau' => $u['grau'] ?? 'fora_do_universo', 'familias' => $u['familias'] ?? [], 'familias_desde' => $fd, 'primeira' => $p, 'ultima' => $hoje,
                'padrao_desde' => $padrao[$s] ?? (($u['grau'] ?? '') === 'padrao' ? $hoje : null), 'medida' => $medida];
        }
        foreach ($b['unidades'] as $s => $u) {
            if (isset($primeira[$s])) { continue; }
            $linhas[] = ['sigla' => (string)$s, 'nome' => $u['nome'], 'grau' => $u['grau'], 'familias' => $u['familias'], 'familias_desde' => array_fill_keys($u['familias'], $hoje), 'primeira' => $hoje, 'ultima' => $hoje,
                'padrao_desde' => $u['grau'] === 'padrao' ? $hoje : null, 'medida' => $medida];
        }
        self::orgaoGravar($linhas, true, true);
        return ['unidades' => count($linhas), 'trimestres' => $n, 'padroes' => $medida['em_padrao']];
    }

    /** Linhas da última execução do histórico de órgão, com `familias_desde` e `cortes` já em array. Sem a tabela: []. */
    private static function orgaosAtuais(): array
    {
        try {
            $l = Banco::todos('SELECT sigla, nome, grau, familias, padrao_desde, familias_desde, primeira, ultima, cortes FROM orgao_historico WHERE ultima = (SELECT MAX(ultima) FROM orgao_historico) ORDER BY sigla');
        } catch (PDOException $e) { return []; }
        return array_map(static fn (array $x) => ['familias_desde' => json_decode((string)$x['familias_desde'], true) ?: [], 'cortes' => json_decode((string)$x['cortes'], true) ?: []] + $x, $l);
    }

    /** Mês dos órgãos a partir do banco: padrões do histórico até `$ate` e as apurações de tomada de contas do Diário. */
    private static function mensalOrgaos(string $ate): array
    {
        try { $padroes = array_column(Banco::todos('SELECT sigla, padrao_desde FROM orgao_historico WHERE padrao_desde IS NOT NULL AND padrao_desde <= ?', [$ate]), 'padrao_desde', 'sigla'); }
        catch (PDOException $e) { $padroes = []; }
        return self::montarMensalOrgaos($padroes, self::apuracoesPorOrgao($ate));
    }

    /**
     * Órgãos com padrão para a página de alertas, do mais recente ao mais antigo: sigla, nome, famílias, padrao_desde e `vigente` (grau de hoje é padrão; o grau do órgão
     * é recalculado na janela móvel). Os que já foram padrão e hoje não são vêm depois, com vigente = false. Sem a tabela: [].
     */
    public static function orgaosComPadrao(): array
    {
        $l = array_map(static fn (array $x) => ['sigla' => (string)$x['sigla'], 'nome' => (string)($x['nome'] ?? ''), 'familias' => array_filter(explode(',', (string)$x['familias'])), 'padrao_desde' => (string)$x['padrao_desde'],
            'vigente' => $x['grau'] === 'padrao'], array_values(array_filter(self::orgaosAtuais(), static fn (array $x): bool => $x['padrao_desde'] !== null)));
        usort($l, static fn (array $a, array $b) => [$b['vigente'], $b['padrao_desde'], $a['sigla']] <=> [$a['vigente'], $a['padrao_desde'], $b['sigla']]);
        return $l;
    }

    /**
     * Relatório semanal dos órgãos (RF-ORG-5): quem virou padrão na semana, quem ganhou uma família de pista e a medida da execução (universo, cortes, quantos em padrão). Puro.
     * @param list<array> $linhas saída de orgaosAtuais()
     * @return array{padroes_novos:list<array>,ganharam_familia:list<array>,total_de_padroes:int,medida:?array}
     */
    public static function montarSemanalOrgaos(array $linhas, string $de, string $ate): array
    {
        $novos = $ganharam = [];
        $total = 0;
        foreach ($linhas as $l) {
            if ($l['grau'] !== 'padrao' || $l['padrao_desde'] === null) { continue; }
            $total++;
            $fam = array_values(array_filter(explode(',', (string)$l['familias'])));
            $base = ['sigla' => (string)$l['sigla'], 'nome' => (string)($l['nome'] ?? ''), 'familias' => $fam];
            if ($l['padrao_desde'] > $ate) { continue; }
            if ($l['padrao_desde'] >= $de) { $novos[] = $base + ['padrao_desde' => (string)$l['padrao_desde']]; continue; }
            foreach ($fam as $f) {
                $d = $l['familias_desde'][$f] ?? null;
                if ($d !== null && $d >= $de && $d <= $ate) { $ganharam[] = $base + ['familia_nova' => $f, 'desde' => (string)$d, 'padrao_desde' => (string)$l['padrao_desde']]; }
            }
        }
        return ['padroes_novos' => $novos, 'ganharam_familia' => $ganharam, 'total_de_padroes' => $total, 'medida' => $linhas[0]['cortes'] ?? null];
    }

    /**
     * Apurações de tomada de contas (especial e instauração) publicadas no Diário até `$ate`, por unidade do SIGA. O vínculo é o nome do órgão que publicou a matéria,
     * casado com a sigla do SIGA pelo nome por extenso (Empresas::siglasSiga): só o que casa entra em `por_sigla`; o resto é contado em `sem_vinculo`.
     * @return array{por_sigla:array<string,list<string>>,sem_vinculo:int}
     */
    public static function apuracoesPorOrgao(string $ate): array
    {
        $por = []; $sem = 0;
        try {
            $mapa = Empresas::siglasSiga();
            foreach (['especial', 'instauracao'] as $cat) {
                $p = 1;
                do {
                    $r = TomadasContas::materias(['ano' => '', 'orgao' => '', 'categoria' => $cat, 'pagina' => $p]);
                    foreach ($r['itens'] as $i) {
                        if ((string)$i['data_pub'] > $ate) { continue; }
                        $s = $mapa[Empresas::chavePasta((string)$i['orgao'])] ?? null;
                        if ($s === null) { $sem++; } else { $por[$s][] = (string)$i['data_pub']; }
                    }
                } while (++$p <= $r['paginas']);
            }
        } catch (Throwable $e) { error_log((string)$e); }
        foreach ($por as &$d) { sort($d); }
        unset($d);
        return ['por_sigla' => $por, 'sem_vinculo' => $sem];
    }

    /**
     * Mês dos órgãos (RF-ORG-5): as apurações de tomada de contas por unidade contra a data em que a unidade virou padrão. Puro.
     * @param array<string,string> $padroes sigla => padrao_desde (órgãos em padrão até o fim do mês); $apuracoes: saída de apuracoesPorOrgao
     */
    public static function montarMensalOrgaos(array $padroes, array $apuracoes): array
    {
        $com = $antes = [];
        foreach ($padroes as $sigla => $pd) {
            $datas = $apuracoes['por_sigla'][$sigla] ?? [];
            if (!$datas) { continue; }
            $apos = array_values(array_filter($datas, static fn ($d) => $d >= $pd));
            $linha = ['sigla' => (string)$sigla, 'padrao_desde' => $pd, 'apuracoes' => count($datas), 'primeira_apuracao' => $datas[0]];
            if ($apos) { $com[] = $linha + ['apuracao_depois_do_padrao' => $apos[0], 'antecedencia_dias' => (int)((strtotime($apos[0]) - strtotime($pd)) / 86400)]; }
            else { $antes[] = $linha; }
        }
        $semPadrao = array_diff(array_keys($apuracoes['por_sigla']), array_keys($padroes));
        return ['total_de_padroes' => count($padroes), 'padroes_com_apuracao_depois' => $com, 'padroes_so_com_apuracao_antes' => $antes, 'unidades_com_apuracao_sem_padrao' => count($semPadrao),
            'apuracoes_sem_vinculo_com_unidade' => (int)$apuracoes['sem_vinculo'],
            'limitacao' => 'O vínculo é o nome do órgão que publicou a matéria de tomada de contas no Diário, casado com a sigla do SIGA pelo nome por extenso; pode não ser a unidade apurada. '
                . 'Sindicâncias e decisões do TCE-RJ não têm vínculo por unidade nos dados e ficam de fora.'];
    }
}
