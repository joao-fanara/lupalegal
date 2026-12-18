<?php
declare(strict_types=1);

/** Consulta dos derivados do DOERJ. Contagens de publicação e instrumento são distintas. */
final class Contratacoes
{
    public const POR_PAGINA = 20;
    public const FASES = ['abertura'=>'Edital / aviso', 'suspensao'=>'Suspensão', 'reabertura'=>'Reabertura',
        'resultado'=>'Resultado', 'adjudicacao'=>'Adjudicação', 'homologacao'=>'Homologação',
        'revogacao'=>'Revogação', 'anulacao'=>'Anulação', 'dispensa'=>'Dispensa', 'inexigibilidade'=>'Inexigibilidade'];
    public const MODALIDADES = ['pregao'=>'Pregão', 'concorrencia'=>'Concorrência', 'tomada'=>'Tomada de preços',
        'convite'=>'Convite', 'leilao'=>'Leilão', 'credenciamento'=>'Credenciamento', 'dialogo'=>'Diálogo competitivo',
        'dispensa'=>'Dispensa', 'inexigibilidade'=>'Inexigibilidade'];
    public const SITUACOES = ['futuro'=>'Fim futuro', 'ate90'=>'Fim em até 90 dias', 'vencido'=>'Fim já alcançado',
        'sem_prazo'=>'Vigência não lida', 'rescindido'=>'Rescisão publicada'];

    /** Pesquisa pública de processos do SEI-RJ (pedida pelo usuário em 25/11/2026). Exige captcha e não aceita o número
     * pré-preenchido pelo endereço (testado): o link abre a pesquisa e o botão copia o número para colar lá. */
    public const SEI_PESQUISA = 'https://sei.rj.gov.br/sei/modulos/pesquisa/md_pesq_processo_pesquisar.php?acao_externa=protocolo_pesquisar'
        . '&acao_origem_externa=protocolo_pesquisar&id_orgao_acesso_externo=6';

    /** O número do processo, e, quando é processo do SEI, o link da pesquisa pública e o botão de copiar. HTML escapado. */
    public static function processoHtml(?string $processo, string $vazio = 'Processo não lido'): string
    {
        $p = trim((string)$processo);
        if ($p === '') { return e($vazio); }
        if (!preg_match('/^(?:SEI[- ]?)?(\d{6}\/\d{6}\/\d{4})$/i', $p, $m)) { return e($p); }
        $numero = 'SEI-' . $m[1];
        return e($p) . ' <a class="sei-link" href="' . e(self::SEI_PESQUISA) . '" target="_blank" rel="noopener noreferrer">Pesquisar no SEI</a>'
            . ' <button type="button" class="botao-copiar" data-copiar="' . e($numero) . '" hidden>Copiar nº</button>';
    }

    /** Linhas lidas por consulta ao agrupar os contratos (paginação por id): a memória não cresce com a tabela. */
    public static int $lote = 5000;   // público só para a prova reduzi-lo e exercitar a leitura em vários lotes

    /**
     * Os filtros da URL. `$secti` = a seção SECTI (Acervo::SECAO_SECTI): o recorte padrão é 'sistema' (SECTI e vinculadas) e só 'sistema' e as
     * entidades valem; nas páginas genéricas o padrão é 'governo' e valem também as pastas (`pasta:slug`). Ver Empresas::recorteValido.
     */
    public static function filtros(array $entrada, bool $secti = false): array
    {
        $texto = static fn(string $k): string => isset($entrada[$k]) && is_scalar($entrada[$k]) ? trim((string)$entrada[$k]) : '';
        $recorte = $texto('recorte');
        if (!Empresas::recorteValido($recorte, $secti)) { $recorte = Empresas::recortePadrao($secti); }
        $ano = $texto('ano');
        $ano = preg_match('/^\d{4}$/D', $ano) && (int)$ano >= 2008 && (int)$ano <= (int)date('Y') + 10 ? (int)$ano : (int)date('Y');
        return ['recorte'=>$recorte, 'ano'=>$ano, 'q'=>mb_substr($texto('q'),0,200),
            'fase'=>isset(self::FASES[$texto('fase')]) ? $texto('fase') : '',
            'modalidade'=>isset(self::MODALIDADES[$texto('modalidade')]) ? $texto('modalidade') : '',
            'tipo'=>in_array($texto('tipo'),['contrato','ata'],true) ? $texto('tipo') : '',
            'situacao'=>isset(self::SITUACOES[$texto('situacao')]) ? $texto('situacao') : '',
            'pagina'=>max(1,min(100000,(int)$texto('pagina')))];
    }

    private static function recorte(array $f): array
    {
        return match (true) {
            $f['recorte'] === 'governo' => ['1 = 1', []],
            $f['recorte'] === 'sistema' => ['a.entidade_sistema IS NOT NULL', []],
            str_starts_with($f['recorte'], 'pasta:') => Empresas::ondePasta(substr($f['recorte'], 6)),
            default => Acervo::ondeEntidade($f['recorte']),
        };
    }

    /**
     * O filtro de órgão da tela: grupo => [valor => rótulo]. Na seção SECTI, só 'sistema' e as entidades; nas genéricas, "Todo o
     * governo", cada pasta do Estado (a mesma lista de Prazos::opcoesPastas) e as opções da SECTI.
     *
     * @return array<string,array<string,string>>
     */
    public static function opcoesRecorte(bool $secti = false): array
    {
        $sistema = [];
        foreach (Acervo::ENTIDADES as $k => $nome) { if ($k !== 'varias') { $sistema[$k] = $nome; } }
        $sistema['sistema'] = 'SECTI e todas as vinculadas';
        if ($secti) { return ['SECTI e vinculadas' => $sistema]; }
        $pastas = [];
        foreach (Empresas::pastasReconhecidas() as $slug => $nome) { $pastas['pasta:' . $slug] = $nome; }
        return ['Todo o governo' => ['governo' => 'Todo o governo'], 'SECTI e vinculadas' => $sistema, 'Outras pastas do governo' => $pastas];
    }

    /** Linhas com a pasta no lugar do órgão quando não há entidade da SECTI (a mesma regra de Empresas e Prazos). */
    private static function comOrgao(array $l): array
    {
        $l['entidade_sistema'] ??= isset($l['orgao_slug']) ? Empresas::canonico((string)$l['orgao_slug']) : '?';
        return $l;
    }

    /** Identidade do contrato: órgão, processo, tipo e número; sem número ou processo lido, cada instrumento é um. */
    private static function chaveGrupo(array $l): string
    {
        // A ausência de número/processo não é evidência de identidade entre instrumentos.
        $identidade = !empty($l['processo']) && !empty($l['numero'])
            ? self::chave($l['processo']) . '|' . $l['tipo'] . '|' . $l['numero']
            : 'ato:' . $l['ato_id'] . ':' . $l['ordem'];
        return $l['entidade_sistema'] . '|' . $identidade;
    }

    /** A situação de um contrato pela vigência lida; `rescindido` vem do último instrumento. */
    public static function situacaoDe(?string $fim, bool $rescindido, DateTimeImmutable $hoje): string
    {
        return $rescindido ? 'rescindido' : ($fim === null ? 'sem_prazo' : ($fim < $hoje->format('Y-m-d') ? 'vencido' : 'futuro'));
    }

    private static function chave(string $s): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($s));
    }

    private static function contem(array $dados, string $q): bool
    {
        if ($q === '') { return true; }
        $limpar = static fn(string $s): string => mb_strtolower(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s) ?: $s);
        $valores = [];
        array_walk_recursive($dados,static function($v) use (&$valores): void { if (is_scalar($v)) {$valores[]=(string)$v;} });
        return str_contains($limpar(implode("\n",$valores)), $limpar($q));
    }

    private static function ordem(array $x, array $y): int
    {
        return [$y['data_pub'],$y['ato_id'],(int)($y['ordem'] ?? 0)] <=> [$x['data_pub'],$x['ato_id'],(int)($x['ordem'] ?? 0)];
    }

    public static function agruparContratos(array $linhas, DateTimeImmutable $hoje): array
    {
        usort($linhas, [self::class,'ordem']);
        $grupos = [];
        foreach ($linhas as $l) {
            $grupos[self::chaveGrupo($l)][] = $l;
        }
        $saida = [];
        foreach ($grupos as $chaveGrupo => $historico) {
            $ultimo = $historico[0];
            $vigencia = null;
            foreach ($historico as $h) { if ($h['fim']) { $vigencia = $h; break; } }
            $fim = $vigencia['fim'] ?? null;
            $situacao = self::situacaoDe($fim, !empty($ultimo['rescisao']), $hoje);
            $dias = $fim ? (int)$hoje->diff(new DateTimeImmutable($fim))->format('%r%a') : null;
            $objeto = $ultimo['objeto'];
            $partes = $ultimo['partes'];
            foreach ($historico as $h) { $objeto = $objeto ?: $h['objeto']; $partes = $partes ?: $h['partes']; }
            // 'chave': a identidade estável do contrato (registro de falsos positivos, Empresas::marcarFalsoPositivo), cortada a 191.
            $saida[] = ['chave'=>mb_substr((string)$chaveGrupo,0,191),'numero'=>$ultimo['numero'],'tipo'=>$ultimo['tipo'],'processo'=>$ultimo['processo'],
                'entidade'=>$ultimo['entidade_sistema'],'ultimo'=>$ultimo,'vigencia'=>$vigencia,'fim'=>$fim,
                'objeto'=>$objeto,'partes'=>$partes,'dias'=>$dias,'situacao'=>$situacao,'historico'=>$historico];
        }
        usort($saida, [self::class,'ordemContratos']);
        return $saida;
    }

    /** A ordem da lista de contratos: situação, fim, número e o último ato. */
    private static function ordemContratos(array $x, array $y): int
    {
        $ordem = ['futuro'=>0,'sem_prazo'=>1,'vencido'=>2,'rescindido'=>3];
        return [$ordem[$x['situacao']],$x['fim'] ?? '9999', $x['numero'], $x['ultimo']['ato_id']]
            <=> [$ordem[$y['situacao']],$y['fim'] ?? '9999', $y['numero'], $y['ultimo']['ato_id']];
    }

    /**
     * `agruparContratos` separando a ata de vários fornecedores (A9, 17/12/2026): a chave com 2+ raízes de CNPJ vira um contrato
     * por raiz (chave 'base#raiz', como no painel), e o instrumento sem fornecedor identificado entra em todos. Com 0 ou 1
     * fornecedor, o mesmo de `agruparContratos`. Lê os fornecedores no banco (`fornecedoresDosInstrumentos`).
     */
    public static function agruparPorFornecedor(array $linhas, DateTimeImmutable $hoje): array
    {
        $forn = self::fornecedoresDosInstrumentos(array_values(array_unique(array_column($linhas,'ato_id'))));
        $porBase = [];
        foreach ($linhas as $l) { $porBase[self::chaveGrupo($l)][$forn[$l['ato_id'] . '|' . $l['ordem']] ?? ''][] = $l; }
        $simples = [];
        $saida = [];
        foreach ($porBase as $base => $raizes) {
            $anonimo = $raizes[''] ?? [];
            unset($raizes['']);
            if (count($raizes) < 2) { array_push($simples, ...$anonimo, ...array_merge([], ...array_values($raizes))); continue; }
            foreach ($raizes as $raiz => $ls) {
                $g = self::agruparContratos(array_merge($ls, $anonimo), $hoje)[0];
                $g['chave'] = Empresas::chaveContratoPainel((string)$base, (string)$raiz);
                $saida[] = $g;
            }
        }
        $saida = array_merge(self::agruparContratos($simples, $hoje), $saida);
        usort($saida, [self::class,'ordemContratos']);
        return $saida;
    }

    /** Junta dois resumos de grupo (ids, último instrumento, vigência, busca); null é o neutro. Pura. */
    private static function juntarResumos(?array $a, ?array $b): array
    {
        if ($a === null || $b === null) { return $a ?? $b; }
        $g = $a;
        $g['ids'] = array_merge($a['ids'], $b['ids']);
        if ($b['ut'] > $a['ut']) { foreach (['ut','numero','tipo','rescisao'] as $k) { $g[$k] = $b[$k]; } }
        if ($b['vt'] !== null && ($a['vt'] === null || $b['vt'] > $a['vt'])) { $g['vt'] = $b['vt']; $g['fim'] = $b['fim']; }
        $g['q'] = $a['q'] || $b['q'];
        return $g;
    }

    /**
     * Fornecedor de cada instrumento dos atos (A9, a mesma regra de Empresas::instrumentosDoContrato): a raiz do CNPJ da empresa
     * com fonte 'instrumento', pelo CNPJ do texto ou, sem ele, pelo da razão social. Em pedaços de 500 atos.
     *
     * @return array<string,string> ato_id|ordem => raiz (só os identificados)
     */
    public static function fornecedoresDosInstrumentos(array $atos): array
    {
        $forn = [];
        foreach (array_chunk($atos, 500) as $parte) {
            foreach (Banco::todos('SELECT e.ato_id, e.ordem, LEFT(COALESCE(e.cnpj, r.cnpj), 8) AS raiz FROM contratacao_empresa e'
                . ' LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL'
                . " WHERE e.fonte = 'instrumento' AND e.ato_id IN (" . implode(',', array_fill(0, count($parte), '?')) . ')', $parte) as $e) {
                if ($e['raiz'] !== null) { $forn[$e['ato_id'] . '|' . $e['ordem']] = $e['raiz']; }
            }
        }
        return $forn;
    }

    /**
     * Os contratos e atas do recorte, um por contrato (órgão, processo, tipo e número), com o resumo e o gráfico do ano.
     *
     * O padrão agora é o governo inteiro (73 mil instrumentos em 04/12/2026), e agrupar tudo no PHP já estourou os 512 MB da
     * hospedagem (Empresas::listaAgregada, 25/11/2026). Então: (1) lê em lotes de `$lote` linhas, por id, só as colunas do
     * agrupamento (o texto só quando há busca); (2) guarda por contrato um resumo pequeno (ids, último instrumento, vigência lida);
     * (3) filtra, ordena e pagina o resumo; (4) só a página (20 contratos) volta ao banco para trazer o histórico completo.
     * A leitura passa por toda a tabela do recorte, porque a situação de cada contrato depende do conjunto de seus aditivos; o que
     * não cresce é a memória (um resumo por contrato, sem os textos).
     * Ata com vários fornecedores (A9, 17/12/2026): a chave do agrupamento se repete entre eles, então, com 2+ raízes de CNPJ na
     * mesma chave, sai um contrato por fornecedor (chave 'base#raiz'); o instrumento sem fornecedor identificado (aditivo) entra em todos,
     * como no painel. Com 0 ou 1 fornecedor o resultado é o mesmo de `agruparContratos`; só vale quando a chave não é compartilhada.
     */
    public static function contratos(array $f, DateTimeImmutable $hoje): array
    {
        [$onde,$p] = self::recorte($f);
        $p += ['hoje'=>$hoje->format('Y-m-d')];
        $consulta = 'SELECT i.id,i.ato_id,i.ordem,i.tipo,i.numero,i.processo,i.fim,i.rescisao,a.data_pub,a.entidade_sistema,a.orgao_slug'
            . ($f['q'] !== '' ? ',i.instrumento,i.partes,i.objeto,i.valor' : '')
            . ' FROM contratacao_instrumento i JOIN atos a ON a.id=i.ato_id WHERE i.id > :ult AND ' . $onde
            . ' AND a.data_pub <= :hoje ORDER BY i.id LIMIT ' . self::$lote;
        $grupos = [];   // chaveGrupo => raiz do fornecedor ('' = sem fornecedor identificado) => resumo
        $ult = 0;
        do {
            $lote = Banco::todos($consulta, $p + ['ult'=>$ult]);
            $forn = self::fornecedoresDosInstrumentos(array_values(array_unique(array_column($lote,'ato_id'))));
            foreach ($lote as $l) {
                $ult = (int)$l['id'];
                $l = self::comOrgao($l);
                $t = [$l['data_pub'],$l['ato_id'],(int)$l['ordem']];
                $g = &$grupos[self::chaveGrupo($l)][$forn[$l['ato_id'] . '|' . $l['ordem']] ?? ''];
                $g ??= ['ids'=>[],'ut'=>null,'numero'=>null,'tipo'=>'','rescisao'=>false,'vt'=>null,'fim'=>null,'q'=>false];
                $g['ids'][] = $ult;
                if ($g['ut'] === null || $t > $g['ut']) { $g['ut'] = $t; $g['numero'] = $l['numero']; $g['tipo'] = $l['tipo']; $g['rescisao'] = !empty($l['rescisao']); }
                if ($l['fim'] && ($g['vt'] === null || $t > $g['vt'])) { $g['vt'] = $t; $g['fim'] = $l['fim']; }
                if (!$g['q'] && self::contem($l,$f['q'])) { $g['q'] = true; }
                unset($g);
            }
        } while (count($lote) === self::$lote);
        // 0 ou 1 fornecedor: um grupo só (como agruparContratos). 2+: um grupo por raiz, e o instrumento sem fornecedor ('') entra em todos.
        $porRaiz = $grupos;
        $grupos = [];
        foreach ($porRaiz as $chaveGrupo => $raizes) {
            $anonimo = $raizes[''] ?? null;
            unset($raizes['']);
            if (count($raizes) < 2) { $grupos[$chaveGrupo] = self::juntarResumos(array_values($raizes)[0] ?? null, $anonimo); continue; }
            foreach ($raizes as $raiz => $g) { $grupos[Empresas::chaveContratoPainel($chaveGrupo,(string)$raiz)] = self::juntarResumos($g, $anonimo); }
        }
        unset($porRaiz);
        $ate90 = $hoje->modify('+90 days')->format('Y-m-d');
        $ordemSituacao = ['futuro'=>0,'sem_prazo'=>1,'vencido'=>2,'rescindido'=>3];
        $resumo = ['futuro'=>0,'ate90'=>0,'vencido'=>0,'sem_prazo'=>0,'rescindido'=>0];
        $meses = array_fill(1,12,0);
        $itens = [];
        foreach ($grupos as $chave => $g) {
            $situacao = self::situacaoDe($g['fim'],$g['rescisao'],$hoje);
            $em90 = $situacao === 'futuro' && $g['fim'] <= $ate90;   // "fim em até 90 dias": hoje + 90 dias inclusive
            if (($f['tipo'] && $g['tipo'] !== $f['tipo']) || ($f['q'] !== '' && !$g['q'])
                || ($f['situacao'] && ($f['situacao'] === 'ate90' ? !$em90 : $situacao !== $f['situacao']))) { continue; }
            $resumo[$situacao]++;
            $resumo['ate90'] += (int)$em90;
            if ($g['fim'] && $situacao !== 'rescindido' && (int)substr($g['fim'],0,4) === $f['ano']) { $meses[(int)substr($g['fim'],5,2)]++; }
            $itens[] = ['chave'=>$chave,'ids'=>$g['ids'],'ordem'=>[$ordemSituacao[$situacao],$g['fim'] ?? '9999',$g['numero'],$g['ut'][1]]];
        }
        unset($grupos);
        usort($itens, static fn($x,$y) => $x['ordem'] <=> $y['ordem']);
        $pagina = self::paginar($itens,$f);
        $ids = array_merge(...array_column($pagina['itens'],'ids') ?: [[]]);
        $porId = [];
        if ($ids) {
            $linhas = Banco::todos('SELECT i.*,a.data_pub,a.entidade_sistema,a.orgao_slug FROM contratacao_instrumento i'
                . ' JOIN atos a ON a.id=i.ato_id WHERE i.id IN (' . implode(',',array_fill(0,count($ids),'?')) . ')', $ids);
            foreach ($linhas as $l) { $porId[(int)$l['id']] = self::comOrgao($l); }
        }
        // cada item monta o histórico pelos seus ids (o aditivo anônimo pode estar em mais de um item)
        $pagina['itens'] = array_map(static function($i) use ($porId,$hoje) {
            $c = self::agruparContratos(array_map(static fn($id) => $porId[$id], $i['ids']),$hoje)[0];
            $c['chave'] = mb_substr($i['chave'],0,191);
            return $c;
        }, $pagina['itens']);
        return $pagina + ['resumo'=>$resumo,'meses'=>$meses];
    }

    public static function agruparLicitacoes(array $linhas): array
    {
        usort($linhas,[self::class,'ordem']);
        $grupos = [];
        foreach ($linhas as $l) {
            $chave = $l['entidade_sistema'] . '|' . (!empty($l['processo']) ? self::chave($l['processo']) : 'ato:'.$l['ato_id']);
            if (!isset($grupos[$chave])) {
                $grupos[$chave] = ['processo'=>$l['processo'],'entidade'=>$l['entidade_sistema'],'eventos'=>[]];
            }
            $grupos[$chave]['eventos'][] = $l;
        }
        return array_values($grupos);
    }

    public static function licitacoes(array $f): array
    {
        [$onde,$p] = self::recorte($f);
        $linhas = array_map([self::class,'comOrgao'], Banco::todos('SELECT l.*,a.data_pub,a.entidade_sistema,a.orgao_slug FROM licitacao_publicacao l'
            . ' JOIN atos a ON a.id=l.ato_id WHERE ' . $onde . ' AND a.data_pub BETWEEN :inicio AND :fim',
            $p + ['inicio'=>$f['ano'].'-01-01','fim'=>min($f['ano'].'-12-31',date('Y-m-d'))]));
        $itens = [];
        $meses = array_fill(1,12,0);
        $fases = array_fill_keys(array_keys(self::FASES),0);
        $resumo = ['publicacoes'=>0,'homologados'=>0,'diretas'=>0,'sem_processo'=>0,'processos'=>0];
        foreach (self::agruparLicitacoes($linhas) as $g) {
            if (!self::contem($g,$f['q'])) { continue; }
            $eventos = array_values(array_filter($g['eventos'],static fn($e) => (!$f['fase'] || $e['fase'] === $f['fase'])
                && (!$f['modalidade'] || $e['modalidade'] === $f['modalidade'])));
            if (!$eventos) { continue; }
            $itens[] = $g;
            $resumo[$g['processo'] ? 'processos' : 'sem_processo']++;
            $resumo['publicacoes'] += count($eventos);
            $resumo['homologados'] += (int)in_array('homologacao',array_column($eventos,'fase'),true);
            $resumo['diretas'] += (int)(bool)array_intersect(['dispensa','inexigibilidade'],array_column($eventos,'fase'));
            foreach ($eventos as $e) {
                $meses[(int)substr($e['data_pub'],5,2)]++;
                $fases[$e['fase']]++;
            }
        }
        return self::paginar($itens,$f) + ['resumo'=>$resumo,'meses'=>$meses,'fases'=>$fases];
    }

    private static function paginar(array $itens, array $f): array
    {
        $total = count($itens);
        $paginas = max(1,(int)ceil($total/self::POR_PAGINA));
        $pagina = min($f['pagina'],$paginas);
        return ['itens'=>array_slice($itens,($pagina-1)*self::POR_PAGINA,self::POR_PAGINA),
            'total'=>$total,'pagina'=>$pagina,'paginas'=>$paginas];
    }
}
