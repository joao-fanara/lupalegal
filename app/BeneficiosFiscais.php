<?php
declare(strict_types=1);

/**
 * Benefícios fiscais de ICMS (SEFAZ-RJ) e incentivos deliberados pela CPPDE (CODIN).
 *
 * É contexto para a ficha e para o grafo, nunca fator de score: receber benefício fiscal é dado público e,
 * por si, não é indício de irregularidade. As duas fontes entram por ferramentas separadas:
 * tools/sefaz_beneficios.py (CNPJ de estabelecimento) e tools/codin_cppde.py (sem CNPJ, ligado por processo
 * SEI ou pelo nome exato e marcado em `cnpj_origem`).
 */
final class BeneficiosFiscais
{
    public const POR_PAGINA = 50;
    public const FONTES = ['sefaz' => 'SEFAZ-RJ', 'cppde' => 'CODIN/CPPDE'];
    public const LIGACOES = [
        'processo' => 'processo SEI igual ao de um benefício da SEFAZ-RJ',
        'nome_sefaz' => 'nome empresarial igual ao de um benefício da SEFAZ-RJ (uma só raiz)',
        'nome_receita' => 'nome normalizado já confirmado na base da Receita',
    ];

    /** O que as duas fontes dizem de uma raiz. `grafo` já é a lista pronta para o desenho e a exportação. */
    public static function daEmpresa(string $raiz): array
    {
        $sefaz = Banco::todos(
            'SELECT id, chave, cnpj, raiz, nome, inscricao_estadual, processo, legislacao, legislacao_titulo,'
            . ' legislacoes, tipos, desoneracoes, inicio, fim, status, coletado_em FROM beneficio_fiscal'
            . ' WHERE raiz = :r AND presente = 1 ORDER BY nome, legislacao, inicio DESC, id DESC',
            ['r' => $raiz]
        );
        foreach ($sefaz as &$s) {
            $s['legislacoes_lista'] = self::jsonLista($s['legislacoes'] ?? '');
            $s['desoneracoes_lista'] = self::jsonLista($s['desoneracoes'] ?? '');
        }
        unset($s);
        $cppde = Banco::todos(
            'SELECT id, chave, planilha, linha, processo, empresa, empresa_chave, cnpj, raiz, cnpj_origem,'
            . ' municipio, cnae, norma, classificacao, data_protocolo, data_protocolo_texto, renuncia,'
            . ' renuncia_texto, investimento, investimento_texto, empregos, empregos_texto, clientes,'
            . ' clientes_texto, area_armazenagem, area_armazenagem_texto, publicacao_texto,'
            . ' publicacao_mais_recente, resultado, coletado_em FROM beneficio_cppde'
            . ' WHERE raiz = :r AND presente = 1 ORDER BY publicacao_mais_recente DESC, id DESC',
            ['r' => $raiz]
        );
        return [
            'sefaz' => $sefaz,
            'cppde' => $cppde,
            'coleta' => [
                'sefaz' => Banco::valor('SELECT MAX(coletado_em) FROM beneficio_fiscal WHERE presente = 1'),
                'cppde' => Banco::valor('SELECT MAX(coletado_em) FROM beneficio_cppde WHERE presente = 1'),
            ],
            'grafo' => self::paraGrafo($sefaz, $cppde),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    private static function jsonLista(mixed $json): array
    {
        if (!is_string($json) || $json === '') {
            return [];
        }
        $lista = json_decode($json, true);
        return is_array($lista) ? $lista : [];
    }

    /**
     * Nós de benefício/incentivo para o grafo. Um benefício da SEFAZ vira um nó; se a CPPDE tiver deliberação
     * deferida no mesmo processo, ela é anexada ao nó. Pedido deferido da CPPDE sem benefício correspondente na
     * SEFAZ ganha nó próprio. Pedido indeferido ou baixado em diligência fica só na ficha, fora do grafo.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function paraGrafo(array $sefaz, array $cppde): array
    {
        $deferidos = [];
        foreach ($cppde as $c) {
            if (mb_strtolower(trim((string) ($c['resultado'] ?? ''))) !== 'deferido') {
                continue;
            }
            $p = self::processoChave((string) ($c['processo'] ?? ''));
            $chave = $p !== '' ? $p : 'sem-processo|' . (string) ($c['empresa_chave'] ?? '') . '|' . (string) ($c['norma'] ?? '');
            $deferidos[$chave][] = $c;
        }
        $nos = [];
        $usados = [];
        foreach ($sefaz as $s) {
            $p = self::processoChave((string) ($s['processo'] ?? ''));
            $incentivo = null;
            if ($p !== '' && isset($deferidos[$p])) {
                $incentivo = self::maisRecente($deferidos[$p]);
                $usados[$p] = true;
            }
            $nos[] = self::noDe($s, 'sefaz', $incentivo);
        }
        foreach ($deferidos as $chave => $lista) {
            if (isset($usados[$chave])) {
                continue;
            }
            $nos[] = self::noDe(self::maisRecente($lista), 'cppde', null);
        }
        return $nos;
    }

    private static function maisRecente(array $linhas): ?array
    {
        if (!$linhas) {
            return null;
        }
        usort($linhas, static fn(array $a, array $b): int => [
            (string) ($b['publicacao_mais_recente'] ?? ''), (int) ($b['id'] ?? 0),
        ] <=> [(string) ($a['publicacao_mais_recente'] ?? ''), (int) ($a['id'] ?? 0)]);
        return $linhas[0];
    }

    private static function processoChave(string $processo): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $processo));
    }

    private static function normaCurta(string $norma): string
    {
        $primeira = trim(explode(';', $norma, 2)[0]);
        $primeira = (string) preg_replace('/\b(?:Nº|N°|No\.?|N\.?)\s*/iu', '', $primeira);
        return trim($primeira);
    }

    /** @return array<string,mixed> */
    private static function noDe(array $linha, string $fonte, ?array $incentivo): array
    {
        $sefaz = $fonte === 'sefaz';
        $norma = (string) ($sefaz ? ($linha['legislacao'] ?? '') : ($linha['norma'] ?? ''));
        $rotulo = self::normaCurta($norma) ?: ($sefaz ? 'Benefício fiscal' : 'Incentivo CPPDE');
        $inc = $incentivo ?? ($sefaz ? null : $linha);
        $no = [
            'id' => 'beneficio-' . substr(sha1(($sefaz ? 's:' : 'c:') . ($linha['chave'] ?? '')), 0, 12),
            'chave' => ($sefaz ? 's:' : 'c:') . ($linha['chave'] ?? ''),
            'fonte' => $sefaz ? 'SEFAZ-RJ' : 'CODIN/CPPDE',
            'rotulo' => $rotulo,
            'norma' => $norma,
            'tipos' => $sefaz ? (string) ($linha['tipos'] ?? '') : '',
            'inicio' => $sefaz ? ($linha['inicio'] ?? null) : null,
            'fim' => $sefaz ? ($linha['fim'] ?? null) : null,
            'processo' => (string) ($linha['processo'] ?? ''),
            'cnpj' => $linha['cnpj'] ?? null,
            'situacao' => $sefaz ? (string) ($linha['status'] ?? '') : (string) ($linha['resultado'] ?? ''),
            'incentivo_resultado' => $inc['resultado'] ?? null,
            'incentivo_publicacao' => $inc['publicacao_mais_recente'] ?? null,
            'incentivo_renuncia' => isset($inc['renuncia']) ? (float) $inc['renuncia'] : null,
            'incentivo_investimento' => isset($inc['investimento']) ? (float) $inc['investimento'] : null,
            'incentivo_empregos' => isset($inc['empregos']) ? (int) $inc['empregos'] : null,
        ];
        return $no;
    }

    public static function filtros(array $entrada): array
    {
        $base = strtolower(trim((string) ($entrada['base'] ?? 'sefaz')));
        if (!isset(self::FONTES[$base])) {
            $base = 'sefaz';
        }
        return [
            'base' => $base,
            'q' => mb_substr(trim((string) ($entrada['q'] ?? '')), 0, 200),
            'pagina' => max(1, min(100000, (int) ($entrada['pagina'] ?? 1))),
            'doacao' => (string) ($entrada['doacao'] ?? '') === '1' ? '1' : '',
        ];
    }

    /** @return array<string,mixed> */
    public static function listar(array $f): array
    {
        return $f['base'] === 'cppde' ? self::listarCppde($f) : self::listarSefaz($f);
    }

    /** Recorte T26 (doacao = '1'): só as raízes que disparam o gatilho de CaminhosBeneficios::raizesComDoacao. */
    private static function recorteDoacao(array $f, string &$where, array &$p): void
    {
        if (($f['doacao'] ?? '') !== '1') {
            return;
        }
        $raizes = CaminhosBeneficios::raizesComDoacao();
        $ph = [];
        foreach ($raizes as $i => $r) {
            $p['d' . $i] = $r;
            $ph[] = ':d' . $i;
        }
        $where .= $ph ? ' AND raiz IN (' . implode(',', $ph) . ')' : ' AND 1 = 0';
    }

    /** @return array<string,mixed> */
    private static function listarSefaz(array $f): array
    {
        [$where, $p] = self::ondeSefaz($f['q']);
        self::recorteDoacao($f, $where, $p);
        $total = (int) Banco::valor("SELECT COUNT(*) FROM beneficio_fiscal WHERE $where", $p);
        $pagina = self::pagina($f['pagina'], $total);
        $desloc = ($pagina - 1) * self::POR_PAGINA;
        $itens = Banco::todos(
            "SELECT id, cnpj, raiz, nome, legislacao, tipos, inicio, fim, processo, status, coletado_em"
            . " FROM beneficio_fiscal WHERE $where ORDER BY nome, inicio DESC, id DESC"
            . ' LIMIT ' . self::POR_PAGINA . ' OFFSET ' . $desloc,
            $p
        );
        return ['itens' => $itens, 'total' => $total, 'pagina' => $pagina, 'paginas' => self::paginas($total)];
    }

    /** @return array<string,mixed> */
    private static function listarCppde(array $f): array
    {
        [$where, $p] = self::ondeCppde($f['q']);
        self::recorteDoacao($f, $where, $p);
        $total = (int) Banco::valor("SELECT COUNT(*) FROM beneficio_cppde WHERE $where", $p);
        $pagina = self::pagina($f['pagina'], $total);
        $desloc = ($pagina - 1) * self::POR_PAGINA;
        $itens = Banco::todos(
            "SELECT id, planilha, linha, processo, empresa, cnpj, raiz, cnpj_origem, municipio, norma,"
            . " data_protocolo, renuncia, renuncia_texto, investimento, investimento_texto, empregos,"
            . " empregos_texto, publicacao_texto, publicacao_mais_recente, resultado"
            . " FROM beneficio_cppde WHERE $where ORDER BY publicacao_mais_recente DESC, id DESC"
            . ' LIMIT ' . self::POR_PAGINA . ' OFFSET ' . $desloc,
            $p
        );
        return ['itens' => $itens, 'total' => $total, 'pagina' => $pagina, 'paginas' => self::paginas($total)];
    }

    /** @return array{0:string,1:array<string,string>} */
    private static function ondeSefaz(string $q): array
    {
        if ($q === '') {
            return ['presente = 1', []];
        }
        $p = [];
        $cond = self::condicoes($q, ['nome', 'cnpj', 'processo', 'legislacao', 'tipos'], $p);
        return ['presente = 1 AND (' . implode(' OR ', $cond) . ')', $p];
    }

    /** @return array{0:string,1:array<string,string>} */
    private static function ondeCppde(string $q): array
    {
        if ($q === '') {
            return ['presente = 1', []];
        }
        $p = [];
        $cond = self::condicoes($q, ['empresa', 'cnpj', 'processo', 'norma', 'resultado', 'municipio'], $p);
        return ['presente = 1 AND (' . implode(' OR ', $cond) . ')', $p];
    }

    /** @return array<int,string> */
    private static function condicoes(string $q, array $campos, array &$p): array
    {
        $cond = [];
        $cnpj = (string) preg_replace('/[^A-Za-z0-9]/', '', $q);
        foreach ($campos as $i => $campo) {
            $k = 'q' . $i;
            $cond[] = $campo . ' LIKE :' . $k;
            $p[$k] = '%' . ($campo === 'cnpj' && $cnpj !== '' ? $cnpj : $q) . '%';
        }
        return $cond;
    }

    private static function paginas(int $total): int
    {
        return max(1, (int) ceil($total / self::POR_PAGINA));
    }

    private static function pagina(int $pedida, int $total): int
    {
        return min($pedida, self::paginas($total));
    }

    /** Contagem de cada base para os rótulos das abas, sem filtro de busca. @return array<string,int> */
    public static function totais(): array
    {
        return [
            'sefaz' => (int) Banco::valor('SELECT COUNT(*) FROM beneficio_fiscal WHERE presente = 1'),
            'cppde' => (int) Banco::valor('SELECT COUNT(*) FROM beneficio_cppde WHERE presente = 1'),
        ];
    }

    /** Valor em reais para exibir; mantém o texto original quando a fonte não deu número. */
    public static function dinheiro(mixed $valor, ?string $texto = null): string
    {
        if ($valor !== null && $valor !== '') {
            return 'R$ ' . number_format((float) $valor, 2, ',', '.');
        }
        return $texto !== null && $texto !== '' ? $texto : 'não informado';
    }

    public static function quantidade(mixed $valor, ?string $texto = null): string
    {
        if ($valor !== null && $valor !== '') {
            return number_format((float) $valor, 0, ',', '.');
        }
        return $texto !== null && $texto !== '' ? $texto : 'não informado';
    }
}
