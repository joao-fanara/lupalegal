<?php
declare(strict_types=1);

/** Parcerias do sistema SECTI lidas no DOERJ (tools/doerj_acordos.py), reunidas por parceiro. */
final class Acordos
{
    public const POR_PAGINA = 20;
    public const TIPOS = ['municipio'=>'Municípios', 'publico'=>'Órgãos e entes públicos',
        'ensino'=>'Universidades e instituições de ensino e pesquisa', 'empresa'=>'Empresas', 'outro'=>'Outros'];

    public static function filtros(array $entrada): array
    {
        $texto = static fn(string $k): string => isset($entrada[$k]) && is_scalar($entrada[$k]) ? trim((string)$entrada[$k]) : '';
        $recorte = $texto('recorte');
        if ($recorte !== 'sistema' && (!isset(Acervo::ENTIDADES[$recorte]) || $recorte === 'varias')) { $recorte = 'sistema'; }
        $ano = $texto('ano');
        return ['recorte'=>$recorte, 'q'=>mb_substr($texto('q'),0,200),
            'tipo'=>isset(self::TIPOS[$texto('tipo')]) ? $texto('tipo') : '',
            'ano'=>preg_match('/^\d{4}$/D',$ano) && (int)$ano >= 2008 && (int)$ano <= (int)date('Y') ? (int)$ano : '',
            'pagina'=>max(1,min(100000,(int)$texto('pagina')))];
    }

    /** Minúsculas sem acento; o "'" sai porque o iconv do Windows translitera "á" como "'a". */
    private static function limpar(string $s): string
    {
        return preg_replace("/[\"'`^~]/", '', mb_strtolower(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s) ?: $s));
    }

    private static function chave(array $l): string
    {
        // ponytail: o mesmo parceiro escrito de dois jeitos vira duas linhas; só o município é normalizado.
        $nome = $l['municipio'] ?: (iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$l['parceiro']) ?: $l['parceiro']);
        return $l['entidade_sistema'] . '|' . preg_replace('/[^A-Z0-9]/', '', strtoupper($nome));
    }

    public static function agrupar(array $linhas, DateTimeImmutable $hoje): array
    {
        usort($linhas, static fn($x,$y) => [$y['data_pub'],$y['ato_id'],(int)$y['ordem']] <=> [$x['data_pub'],$x['ato_id'],(int)$x['ordem']]);
        $grupos = [];
        foreach ($linhas as $l) { $grupos[self::chave($l)][] = $l; }
        $saida = [];
        foreach ($grupos as $historico) {
            $fins = array_filter(array_column($historico,'fim'));
            $fim = $fins ? max($fins) : null;
            $saida[] = ['parceiro'=>$historico[0]['parceiro'], 'tipo'=>$historico[0]['tipo_parceiro'],
                'municipio'=>$historico[0]['municipio'], 'entidade'=>$historico[0]['entidade_sistema'],
                'fim'=>$fim, 'vigente'=>$fim !== null && $fim >= $hoje->format('Y-m-d'), 'historico'=>$historico];
        }
        usort($saida, static fn($x,$y) => [$y['historico'][0]['data_pub'],$x['parceiro']] <=> [$x['historico'][0]['data_pub'],$y['parceiro']]);
        return $saida;
    }

    public static function consultar(array $f, DateTimeImmutable $hoje): array
    {
        [$onde,$p] = $f['recorte'] === 'sistema' ? ['a.entidade_sistema IS NOT NULL',[]]
            : Acervo::ondeEntidade($f['recorte']);
        if ($f['ano'] !== '') { $onde .= ' AND YEAR(a.data_pub) = :ano'; $p['ano'] = $f['ano']; }
        if ($f['tipo'] !== '') { $onde .= ' AND i.tipo_parceiro = :tipo'; $p['tipo'] = $f['tipo']; }
        $linhas = Banco::todos('SELECT i.*,a.data_pub,a.entidade_sistema FROM acordo_instrumento i'
            . ' JOIN atos a ON a.id=i.ato_id WHERE ' . $onde . ' AND a.data_pub <= :hoje', $p + ['hoje'=>$hoje->format('Y-m-d')]);
        $q = self::limpar($f['q']);
        $itens = array_values(array_filter(self::agrupar($linhas,$hoje), static function(array $g) use ($q): bool {
            if ($q === '') { return true; }
            $alvo = implode("\n", array_map(static fn($h) => implode("\n", [$h['parceiro'],$h['instrumento'],$h['objeto'] ?? '',$h['processo'] ?? '',$h['numero'] ?? '']), $g['historico']));
            return str_contains(self::limpar($alvo), $q);
        }));
        $resumo = ['parceiros'=>count($itens), 'municipios'=>count(array_unique(array_filter(array_column($itens,'municipio')))),
            'vigentes'=>count(array_filter($itens, static fn($i) => $i['vigente'])),
            'publicacoes'=>array_sum(array_map(static fn($i) => count($i['historico']), $itens))];
        $paginas = max(1,(int)ceil(count($itens)/self::POR_PAGINA));
        $pagina = min($f['pagina'],$paginas);
        return ['itens'=>array_slice($itens,($pagina-1)*self::POR_PAGINA,self::POR_PAGINA), 'total'=>count($itens),
            'pagina'=>$pagina, 'paginas'=>$paginas, 'resumo'=>$resumo];
    }
}
