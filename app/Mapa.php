<?php

declare(strict_types=1);

/**
 * Mapa do Estado do RJ no painel por link (/painel/): cinco camadas, cada uma é uma pergunta, todas no nível do MUNICÍPIO.
 *
 * Não há endereço exato: isso também protege MEI e empresário individual, cuja sede costuma ser a casa da pessoa. Administração
 * pública (natureza 1xxx) fica de fora. O mapa é contexto para quem verifica: indício, nunca prova (docs/falsos-positivos.md).
 *
 * A malha vem de app/dados/malha-rj.php (gerada por tools/gerar_malha_rj.py): 92 municípios com x, y (centro) e d (contorno SVG).
 * Os números saem dos caches de risco que o painel já usa e de consultas por chave; o resultado fica em Interno::emCache.
 */
final class Mapa
{
    /** Código IBGE de "Rio de Janeiro": o nome do município é o do Estado, então nunca é lido de texto livre. */
    public const IBGE_CAPITAL = 3304557;

    public const MAX_LIGACOES = 40;

    public const CAMADAS = [
        'sedes' => ['aba' => 'Sedes', 'unidade' => 'empresas', 'pergunta' => 'Onde ficam as sedes das empresas com indício?',
            'indica' => 'Muitas empresas de risco alto e médio com sede no mesmo município costumam indicar onde estão as redes de fornecedores e onde a verificação local rende mais.',
            'nao_prova' => 'Sede num município não prova irregularidade: a maior parte das empresas do Estado está na capital e na Região Metropolitana, e a sede cadastrada na Receita pode não ser onde a empresa trabalha.'],
        'execucao' => ['aba' => 'Execução', 'unidade' => 'contratos', 'pergunta' => 'Onde se executam os contratos com indício?',
            'indica' => 'Muitos contratos de risco alto e médio no mesmo município costumam indicar uma unidade, um programa ou uma região que contrata muito e com pouca competição.',
            'nao_prova' => 'O local é lido do texto da unidade contratante ou do objeto; município citado pode ser só referência, e a falta de citação não quer dizer que o contrato seja estadual.'],
        'longe' => ['aba' => 'Longe da sede', 'unidade' => 'contratos', 'pergunta' => 'Quem atua longe da sede?',
            'indica' => 'Empresa com sede num canto do Estado e contrato no outro pode indicar fornecedor sem capacidade local ou contratação dirigida.',
            'nao_prova' => 'Serviço remoto, compra de material e empresas de porte regional atendem longe da sede sem irregularidade. É mais contexto que fator: não entra no score.'],
        'redes' => ['aba' => 'Mesmo endereço', 'unidade' => 'empresas', 'pergunta' => 'Redes de empresas no mesmo endereço?',
            'indica' => 'Várias contratadas no mesmo endereço costumam indicar um mesmo grupo atuando por empresas diferentes, sem concorrência real entre elas.',
            'nao_prova' => 'Endereço de contabilidade ou de coworking junta empresas sem relação nenhuma; o endereço sozinho não prova combinação nem vínculo societário.'],
        'fracionamento' => ['aba' => 'Fracionamento', 'unidade' => 'empresas', 'pergunta' => 'Onde se concentra o fracionamento?',
            'indica' => 'Várias dispensas por valor da mesma empresa na mesma unidade, somando acima do limite legal, podem indicar divisão da compra para fugir da licitação.',
            'nao_prova' => 'Compras recorrentes e legítimas de pequeno valor também somam acima do limite; o fator não separa obra de compra nem olha o objeto.'],
    ];

    /** Palavra que, logo antes do nome do município, indica rua, título ou homenagem ("Rua Duque de Caxias", "Dr. Resende"). */
    private const ANTES_DE_NOME = ['rua', 'r', 'av', 'avenida', 'travessa', 'tv', 'praca', 'pca', 'rodovia', 'rod', 'estrada', 'est', 'alameda', 'largo', 'beco',
        'viaduto', 'ponte', 'dr', 'dra', 'doutor', 'doutora', 'prof', 'professor', 'professora', 'gen', 'general', 'marechal', 'coronel', 'cel', 'major',
        'cap', 'capitao', 'ministro', 'senador', 'presidente', 'governador', 'deputado', 'prefeito', 'vereador', 'almirante'];

    private const APELIDOS = ['buzios' => 3300233, 'parati' => 3303807];

    /** @return array{largura: float, altura: float, municipios: array<int, array<string, mixed>>} */
    public static function malha(): array
    {
        static $m;
        return $m ??= require RAIZ . '/app/dados/malha-rj.php';
    }

    /** Minúsculas, sem acento, só letras e números separados por um espaço. */
    public static function norma(string $texto): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Empresas::semAcento($texto)));
    }

    /** Nomes normalizados dos municípios (sem a capital), os mais longos primeiro, com os apelidos. @return list<array{0: string, 1: int}> */
    private static function padroes(): array
    {
        static $p;
        if ($p === null) {
            $p = [];
            foreach (self::malha()['municipios'] as $ibge => $m) {
                if ($ibge !== self::IBGE_CAPITAL) { $p[] = [self::norma((string) $m['nome']), (int) $ibge]; }
            }
            foreach (self::APELIDOS as $nome => $ibge) { $p[] = [$nome, $ibge]; }
            usort($p, static fn ($a, $b) => strlen($b[0]) <=> strlen($a[0]));
        }
        return $p;
    }

    /**
     * Códigos IBGE dos municípios do RJ citados no texto, na ordem em que aparecem. Pura. Nome sem acento e sem caixa, com fronteira de
     * palavra, o mais longo primeiro (o trecho achado sai do texto, então "Rio Bonito" não vira outro). Nunca "Rio de Janeiro", que é
     * também o nome do Estado. Nome logo depois de "Rua", "Av.", "Dr." e afins é logradouro ou homenagem, e não conta.
     * Heurística: uma pessoa de sobrenome Resende sem título antes ainda vira o município (contexto, nunca fator de risco).
     * @return list<int>
     */
    public static function municipiosNoTexto(string $texto): array
    {
        $t = ' ' . self::norma($texto) . ' ';
        $achados = [];   // posição => ibge
        // A capital só quando o texto diz que é o município ("município/cidade do Rio de Janeiro"): sem isso 98% dos contratos ficavam sem
        // local na conferência de 26/11/2026, e "Rio de Janeiro" sozinho é quase sempre o nome do Estado.
        if (preg_match('/ (?:municipio|cidade) do rio de janeiro /', $t, $m, PREG_OFFSET_CAPTURE)) { $achados[$m[0][1]] = 3304557; }
        foreach (self::padroes() as [$nome, $ibge]) {
            $agulha = ' ' . $nome . ' ';
            for ($de = 0; ($i = strpos($t, $agulha, $de)) !== false; $de = $i + strlen($nome) + 1) {
                $antes = substr($t, 0, $i);
                $anterior = preg_match('/(\S+)\s*$/', $antes, $m) ? $m[1] : '';
                if (!in_array($anterior, self::ANTES_DE_NOME, true)) { $achados[$i] = $ibge; }
                $t = substr($t, 0, $i + 1) . str_repeat('_', strlen($nome)) . substr($t, $i + 1 + strlen($nome));   // o trecho não casa de novo
            }
        }
        ksort($achados);
        return array_values(array_unique($achados));
    }

    /** "A", "A e B", "A, B e C". Puro. */
    public static function juntar(array $nomes): string
    {
        $nomes = array_values(array_map('strval', $nomes));
        return count($nomes) <= 1 ? ($nomes[0] ?? '') : implode(', ', array_slice($nomes, 0, -1)) . ' e ' . $nomes[count($nomes) - 1];
    }

    /** Raio (unidades do SVG) pela contagem: raiz quadrada, em 5 tamanhos. Puro. A escala nunca parte de menos de 10, para um só item não virar o maior círculo. */
    public static function raio(int $n, int $max): int
    {
        if ($n <= 0 || $max <= 0) { return 0; }
        $max = max($max, 10);
        return [0, 8, 12, 17, 23, 30][max(1, min(5, (int) ceil(5 * sqrt($n / $max))))];
    }

    /** Legenda de tamanhos: [[de, ate, raio], ...] sem faixa vazia. Puro. @return list<array{0: int, 1: int, 2: int}> */
    public static function faixasDeRaio(int $max): array
    {
        $faixas = [];
        for ($n = 1; $n <= $max; $n++) {
            $r = self::raio($n, $max);
            if ($faixas && $faixas[count($faixas) - 1][2] === $r) { $faixas[count($faixas) - 1][1] = $n; } else { $faixas[] = [$n, $n, $r]; }
        }
        return $faixas;
    }

    /**
     * Quantos municípios (até $k) reúnem a maior parte de um total, e qual fatia. Puro. $porMun: rótulo => contagem.
     * @return array{k: int, pct: int, nomes: list<string>}
     */
    public static function concentracao(array $porMun, int $total, int $k = 3): array
    {
        $nomes = array_keys($porMun);
        usort($nomes, static fn ($a, $b) => [$porMun[$b], $a] <=> [$porMun[$a], $b]);
        $nomes = array_slice($nomes, 0, $k);
        $soma = array_sum(array_map(static fn ($n) => $porMun[$n], $nomes));
        return ['k' => count($nomes), 'pct' => $total > 0 ? (int) round(100 * $soma / $total) : 0, 'nomes' => $nomes];
    }

    /** Nível mais grave de um conjunto de contagens {alto, medio, baixo}. */
    private static function maisGrave(array $c): string
    {
        return ($c['alto'] ?? 0) > 0 ? 'alto' : (($c['medio'] ?? 0) > 0 ? 'medio' : 'baixo');
    }

    /** Onde fica a sede: ['mun' => ibge] se o município da Receita é um dos 92; ['uf' => 'SP'] se é de fora; [] se não se sabe. */
    private static function ondeFicaASede(array $r): array
    {
        if (isset($r['municipio_ibge']) && isset(self::malha()['municipios'][(int) $r['municipio_ibge']])) { return ['mun' => (int) $r['municipio_ibge']]; }
        $uf = strtoupper(trim((string) ($r['uf'] ?? '')));
        return $uf !== '' && $uf !== 'RJ' ? ['uf' => $uf] : [];
    }

    /**
     * Agrupa itens ([raiz, nome, nivel, pontos]) pela sede. Devolve por_mun (contagens por nível e a lista), fora_uf, sem_sede, total
     * e fora_itens (a lista de quem ficou fora do mapa, por UF ou 'sem', para as etiquetas virarem links).
     * @param array<string, array> $sedes raiz => resultado de ondeFicaASede
     */
    private static function agruparPorSede(array $itens, array $sedes): array
    {
        $r = ['por_mun' => [], 'fora_uf' => [], 'sem_sede' => 0, 'total' => count($itens), 'fora_itens' => []];
        foreach ($itens as $i) {
            $s = $sedes[$i['raiz']] ?? [];
            if (isset($s['mun'])) {
                $g = &$r['por_mun'][$s['mun']];
                $g ??= ['n' => 0, 'alto' => 0, 'medio' => 0, 'baixo' => 0, 'itens' => []];
                $g['n']++;
                $g[$i['nivel']]++;
                $g['itens'][] = $i;
                unset($g);
            } elseif (isset($s['uf'])) {
                $r['fora_uf'][$s['uf']] = ($r['fora_uf'][$s['uf']] ?? 0) + 1;
                $r['fora_itens'][$s['uf']][] = $i;
            } else {
                $r['sem_sede']++;
                $r['fora_itens']['sem'][] = $i;
            }
        }
        $ordem = static fn ($a, $b) => [$b['pontos'], $a['nome']] <=> [$a['pontos'], $b['nome']];
        foreach ($r['por_mun'] as &$g) { usort($g['itens'], $ordem); }
        unset($g);
        foreach ($r['fora_itens'] as &$l) { usort($l, $ordem); }
        unset($l);
        arsort($r['fora_uf']);
        return $r;
    }

    /**
     * Calcula as cinco camadas. Sem argumentos, parte dos caches de risco; com argumentos (provas), dos resultados dados.
     * Só empresas e contratos com algum indício entram (risco alto e médio; nas camadas de endereço e de fracionamento, o que a camada pergunta).
     */
    public static function calcular(?array $emp = null, ?array $con = null): array
    {
        $emp ??= Empresas::riscosEmCache();
        $con ??= Empresas::riscosContratosEmCache();
        $sedes = [];
        $publicas = [];
        foreach (Banco::todos('SELECT raiz, municipio_ibge, uf, natureza FROM empresa_receita') as $r) {
            $sedes[$r['raiz']] = self::ondeFicaASede($r);
            if (Empresas::ehAdministracaoPublica($r['natureza'] === null ? null : (string) $r['natureza'])) { $publicas[$r['raiz']] = true; }
        }
        $item = static fn (array $e): array => ['raiz' => (string) $e['raiz'], 'nome' => (string) $e['nome'], 'nivel' => (string) $e['nivel'], 'pontos' => (int) $e['pontos']];
        $empresas = array_values(array_filter($emp['itens'], static fn ($e) => !isset($publicas[$e['raiz']])));
        $graves = array_map($item, array_filter($empresas, static fn ($e) => in_array($e['nivel'], ['alto', 'medio'], true)));
        $dados = ['sedes' => self::agruparPorSede($graves, $sedes)];
        $dados['fracionamento'] = self::agruparPorSede(array_map($item, array_filter($empresas, static fn ($e) => isset($e['fatores']['fracionamento']))), $sedes);

        // Redes: pares de endereço entre contratadas do score (as duas pontas têm de estar no score; ente público já saiu dele).
        $conhecidas = array_column($empresas, null, 'raiz');
        $envolvidas = [];
        $pares = 0;
        foreach (array_chunk(array_map('strval', array_keys($conhecidas)), 800) as $lote) {
            foreach (Banco::todos("SELECT raiz_a, raiz_b FROM empresa_vinculo WHERE tipo = 'endereco' AND raiz_a IN (" . implode(',', array_fill(0, count($lote), '?')) . ')', $lote) as $v) {
                if (isset($conhecidas[$v['raiz_b']])) { $pares++; $envolvidas[$v['raiz_a']] = $envolvidas[$v['raiz_b']] = true; }
            }
        }
        $dados['redes'] = self::agruparPorSede(array_map($item, array_intersect_key($conhecidas, $envolvidas)), $sedes) + ['pares' => $pares];

        // Execução e distância: o local de cada contrato com indício, da unidade do SIGA e, sem ela, do objeto.
        $contratos = array_values(array_filter($con['itens'], static fn ($c) => in_array($c['nivel'], ['alto', 'medio'], true) && !isset($publicas[$c['raiz']])));
        $unidades = [];
        $codigos = array_values(array_unique(array_filter(array_column($contratos, 'siga'))));
        foreach (array_chunk($codigos, 800) as $lote) {
            foreach (Banco::todos('SELECT codigo, unidade FROM siga_contrato WHERE codigo IN (' . implode(',', array_fill(0, count($lote), '?')) . ')', $lote) as $u) {
                $unidades[(int) $u['codigo']] = (string) $u['unidade'];
            }
        }
        $exe = ['por_mun' => [], 'unidade' => 0, 'objeto' => 0, 'sem_local' => 0, 'total' => count($contratos)];
        $ligacoes = [];
        $elegiveis = [];
        foreach ($contratos as $c) {
            $precisao = 'unidade';
            $locais = $c['siga'] ? self::municipiosNoTexto($unidades[(int) $c['siga']] ?? '') : [];
            if (!$locais) { $precisao = 'objeto'; $locais = self::municipiosNoTexto((string) $c['objeto']); }
            if (!$locais) { $exe['sem_local']++; continue; }
            $exe[$precisao]++;
            $linha = ['chave' => (string) $c['chave'], 'rotulo' => ucfirst((string) $c['tipo']) . ' ' . $c['numero'], 'empresa' => (string) $c['empresa'], 'raiz' => (string) $c['raiz'],
                'nivel' => (string) $c['nivel'], 'pontos' => (int) $c['pontos'], 'precisao' => $precisao];
            foreach ($locais as $mun) {
                $g = &$exe['por_mun'][$mun];
                $g ??= ['n' => 0, 'alto' => 0, 'medio' => 0, 'baixo' => 0, 'itens' => []];
                $g['n']++;
                $g[$c['nivel']]++;
                $g['itens'][] = $linha;
                unset($g);
                $de = $sedes[$c['raiz']]['mun'] ?? null;
                if ($de !== null && $de !== $mun) { $ligacoes[] = $linha + ['de' => $de, 'para' => $mun]; $elegiveis[$linha['chave']] = true; }
            }
        }
        foreach ($exe['por_mun'] as &$g) { usort($g['itens'], static fn ($a, $b) => [$b['pontos'], $a['chave']] <=> [$a['pontos'], $b['chave']]); }
        unset($g);
        $dados['execucao'] = $exe;
        usort($ligacoes, static fn ($a, $b) => [$b['pontos'], $a['chave'], $a['para']] <=> [$a['pontos'], $b['chave'], $b['para']]);
        $mostradas = array_slice($ligacoes, 0, self::MAX_LIGACOES);
        $longe = ['linhas' => $mostradas, 'por_mun' => [], 'contratos_elegiveis' => count($elegiveis), 'ligacoes_elegiveis' => count($ligacoes)];
        foreach ($mostradas as $l) {
            foreach ([$l['de'], $l['para']] as $mun) {
                $g = &$longe['por_mun'][$mun];
                $g ??= ['n' => 0, 'alto' => 0, 'medio' => 0, 'baixo' => 0, 'itens' => []];
                $g['n']++;
                $g[$l['nivel']]++;
                $g['itens'][] = $l;
                unset($g);
            }
        }
        $dados['longe'] = $longe;
        return $dados;
    }

    /** As cinco camadas em cache, na versão dos riscos (sem isso, a visão geral calcularia tudo a cada pedido). */
    public static function dados(bool $forcar = false): array
    {
        return Interno::emCache('mapa-' . substr(sha1(Empresas::versaoRiscos() . '|' . json_encode(Empresas::PESOS_CONTRATO) . '|mapa-3'), 0, 12), static fn () => self::calcular(), $forcar, 'mapa');
    }

    /** Camada pedida na URL, validada. */
    public static function camadaValida(mixed $k): string
    {
        return is_string($k) && isset(self::CAMADAS[$k]) ? $k : 'sedes';
    }

    /** Município pedido na URL (código IBGE de um dos 92), ou null. */
    public static function municipioValido(mixed $m): ?int
    {
        return is_string($m) && preg_match('/^\d{7}$/D', $m) && isset(self::malha()['municipios'][(int) $m]) ? (int) $m : null;
    }

    /** UF pedida na URL (duas letras maiúsculas ou 'sem', sede sem município), ou null. Se a camada a tem, visao() decide. */
    public static function ufValida(mixed $u): ?string
    {
        return is_string($u) && preg_match('/^(?:[A-Z]{2}|sem)$/D', $u) ? $u : null;
    }

    private static function pct(int $parte, int $todo): int
    {
        return $todo > 0 ? (int) round(100 * $parte / $todo) : 0;
    }

    /** Frase "3 municípios concentram 58% das 19 empresas de risco alto: A, B e C." */
    private static function fraseConcentracao(array $porMun, int $total, string $o, string $rotulo): ?string
    {
        if ($total < 1 || !$porMun) { return null; }
        $nomes = array_map(static fn ($ibge) => (string) self::malha()['municipios'][$ibge]['nome'], array_keys($porMun));
        $c = self::concentracao(array_combine($nomes, array_values($porMun)), $total);
        if ($total === 1) { return 'Há um único caso, em ' . $c['nomes'][0] . '.'; }
        if ($c['k'] === 1 && $c['pct'] === 100) { return 'Todas as ' . $total . ' ' . $rotulo . ' estão em ' . $c['nomes'][0] . '.'; }
        return $c['k'] . ($c['k'] === 1 ? ' município concentra ' : ' municípios concentram ') . $c['pct'] . '% ' . $o . ' ' . $total . ' ' . $rotulo . ': ' . self::juntar($c['nomes']) . '.';
    }

    /** O que vem de fora do mapa: sede em outro estado e sede sem município; o terceiro valor é a chave da lista (?uf=). @return list<array{0: string, 1: int, 2: string}> */
    private static function fora(array $g): array
    {
        $r = [];
        foreach ($g['fora_uf'] ?? [] as $uf => $n) { $r[] = ['Sede em ' . $uf, (int) $n, (string) $uf]; }
        if (($g['sem_sede'] ?? 0) > 0) { $r[] = ['Sede sem município identificado', (int) $g['sem_sede'], 'sem']; }
        return $r;
    }

    /**
     * O que a página desenha e escreve para uma camada. $d: Mapa::dados(); $municipio: o escolhido (ou null); $uf: a etiqueta de
     * fora do mapa escolhida (UF ou 'sem'), usada só sem município e só se a camada tem essa lista.
     * @return array<string, mixed>
     */
    public static function visao(array $d, string $camada, ?int $municipio = null, ?string $uf = null): array
    {
        $camada = self::camadaValida($camada);
        $meta = self::CAMADAS[$camada];
        $malha = self::malha()['municipios'];
        $c = $d[$camada];
        $porMun = $c['por_mun'];
        $max = max([0, ...array_map(static fn ($g) => $g['n'], $porMun)]);
        $pontos = [];
        foreach ($porMun as $ibge => $g) {
            $m = $malha[(int) $ibge];
            $pontos[] = ['ibge' => (int) $ibge, 'nome' => (string) $m['nome'], 'regiao' => (string) $m['regiao'], 'x' => (float) $m['x'], 'y' => (float) $m['y'], 'n' => $g['n'],
                'alto' => $g['alto'], 'medio' => $g['medio'], 'baixo' => $g['baixo'], 'nivel' => self::maisGrave($g), 'r' => self::raio($g['n'], $max)];
        }
        usort($pontos, static fn ($a, $b) => [$b['n'], $a['nome']] <=> [$a['n'], $b['nome']]);   // tabela: do maior para o menor
        $achados = [];
        $incerteza = [];
        $fora = [];
        $total = 0;
        $niveis = ['alto', 'medio'];
        switch ($camada) {
            case 'sedes':
            case 'fracionamento':
                $total = (int) $c['total'];
                $niveis = $camada === 'sedes' ? ['alto', 'medio'] : ['alto', 'medio', 'baixo'];
                $fora = self::fora($c);
                $foraN = array_sum($c['fora_uf']);
                if ($total === 0) { $achados[] = $camada === 'sedes' ? 'Nenhuma empresa com risco alto ou médio.' : 'Nenhuma empresa com o fator de fracionamento.'; break; }
                $achados[] = $camada === 'sedes' ? $total . ' empresas com risco alto ou médio.' : $total . ' empresas têm indício de fracionamento.';
                $altoTotal = array_sum(array_column($porMun, 'alto'));
                $nivelFrase = $camada === 'sedes' && $altoTotal > 0 ? 'alto' : null;
                $base = $nivelFrase ? array_map(static fn ($g) => $g['alto'], array_filter($porMun, static fn ($g) => $g['alto'] > 0)) : array_map(static fn ($g) => $g['n'], $porMun);
                $achados[] = self::fraseConcentracao($base, $nivelFrase ? $altoTotal : array_sum($base), 'das', $nivelFrase ? 'empresas de risco alto com sede no RJ' : 'empresas com sede no RJ');
                if ($foraN > 0) { $achados[] = self::pct((int) $foraN, $total) . '% das empresas ' . ($camada === 'sedes' ? 'com indício' : 'com fracionamento') . ' têm sede fora do RJ (' . self::juntar(array_keys($c['fora_uf'])) . ').'; }
                if ($c['sem_sede'] > 0) { $achados[] = $c['sem_sede'] . ' ' . ($c['sem_sede'] === 1 ? 'empresa está' : 'empresas estão') . ' sem município de sede identificado e não aparece' . ($c['sem_sede'] === 1 ? '' : 'm') . ' no mapa.'; }
                break;
            case 'execucao':
                $total = (int) $c['total'];
                $niveis = ['alto', 'medio'];
                $loc = $c['unidade'] + $c['objeto'];
                $achados[] = $total === 0 ? 'Nenhum contrato com risco alto ou médio.' : $loc . ' dos ' . $total . ' contratos com indício foram localizados em município do RJ; ' . $c['sem_local'] . ' (' . self::pct($c['sem_local'], $total) . '%) ficaram sem local e estão fora do mapa.';
                $achados[] = self::fraseConcentracao(array_map(static fn ($g) => $g['n'], $porMun), (int) array_sum(array_column($porMun, 'n')), 'das', 'localizações');
                $incerteza[] = 'Local do contrato: ' . $c['unidade'] . ' pela unidade contratante (a mais firme), ' . $c['objeto'] . ' pelo texto do objeto (a mais fraca) e ' . $c['sem_local'] . ' sem local.';
                $incerteza[] = 'O município do Rio de Janeiro nunca é lido do texto, porque o nome é o do Estado: contratos da capital ficam entre os sem local, e o mapa subestima a capital. Contrato que cita dois municípios conta nos dois.';
                if ($c['sem_local'] > 0) { $fora[] = ['Contratos sem local (fora do mapa)', (int) $c['sem_local']]; }
                break;
            case 'longe':
                $total = (int) $c['contratos_elegiveis'];
                $niveis = ['alto', 'medio'];
                $achados[] = $total === 0 ? 'Nenhum contrato com indício tem sede e local de execução conhecidos em municípios diferentes.'
                    : $total . ' contratos com indício têm sede e local de execução conhecidos e em municípios diferentes; o mapa mostra as ' . count($c['linhas']) . ' ligações de maior pontuação (no máximo ' . self::MAX_LIGACOES . ').';
                $rotas = [];
                foreach ($c['linhas'] as $l) { $k = $malha[$l['de']]['nome'] . ' → ' . $malha[$l['para']]['nome']; $rotas[$k] = ($rotas[$k] ?? 0) + 1; }
                arsort($rotas);
                if ($rotas && reset($rotas) >= 2) { $achados[] = 'A rota mais repetida é ' . key($rotas) . ' (' . reset($rotas) . ' contratos).'; }
                $incerteza[] = 'Só entram contratos de empresa com sede num município do RJ e com local de execução lido do texto; as linhas ligam o centro de um município ao do outro, sem endereço. Sem limite de distância: municípios vizinhos também aparecem.';
                break;
            case 'redes':
                $total = (int) $c['total'];
                $niveis = ['alto', 'medio', 'baixo'];
                $fora = self::fora($c);
                $achados[] = $total === 0 ? 'Nenhuma contratada do score divide endereço com outra.' : $total . ' empresas contratadas dividem endereço com outra contratada, em ' . $c['pares'] . ' pares.';
                if ($total > 0) {
                    $achados[] = self::fraseConcentracao(array_map(static fn ($g) => $g['n'], $porMun), (int) array_sum(array_column($porMun, 'n')), 'das', 'empresas dessas redes com sede no RJ');
                    $foraN = array_sum($c['fora_uf']) + $c['sem_sede'];
                    if ($foraN > 0) { $achados[] = self::pct($foraN, $total) . '% dessas empresas têm sede fora do RJ ou sem município identificado.'; }
                }
                $incerteza[] = 'Endereço de contabilidade ou de coworking junta empresas sem relação: o vínculo por endereço é indício de rede só depois de conferido.';
                break;
        }
        $achados = array_values(array_filter($achados, static fn ($a) => $a !== null && $a !== ''));
        $sel = null;
        if ($municipio !== null) {
            $g = $porMun[$municipio] ?? null;
            $sel = ['ibge' => $municipio, 'nome' => (string) $malha[$municipio]['nome'], 'regiao' => (string) $malha[$municipio]['regiao'], 'n' => $g['n'] ?? 0, 'itens' => $g['itens'] ?? []];
        } elseif ($uf !== null && isset($c['fora_itens'][$uf])) {
            $l = $c['fora_itens'][$uf];
            $sel = ['ibge' => null, 'uf' => $uf, 'nome' => $uf === 'sem' ? 'Sede sem município identificado' : 'Sede em ' . $uf, 'regiao' => null, 'n' => count($l), 'itens' => $l];
        }
        return ['camada' => $camada, 'meta' => $meta, 'pontos' => $pontos, 'linhas' => $camada === 'longe' ? $c['linhas'] : [], 'max' => $max, 'faixas' => self::faixasDeRaio($max),
            'achados' => $achados, 'incerteza' => $incerteza, 'fora' => $fora, 'niveis' => $niveis, 'total' => $total, 'selecionado' => $sel];
    }
}
