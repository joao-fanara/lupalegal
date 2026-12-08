<?php
declare(strict_types=1);

/**
 * Radar de TAC: os termos de ajustamento de conduta que envolvem a SECTI e as vinculadas.
 *
 * O filtro de texto sozinho não serve. Em 04/11/2026, 299 matérias do sistema citavam
 * "ajustamento de conduta", e boa parte era ruído: regimento que dá competência para
 * "propor TACs", TAC do INEA que cita a UERJ de passagem, a LOA da Alerj. Por isso a
 * página junta duas coisas:
 *
 * 1. a busca, que acha toda matéria candidata (não perde a que chegou ontem);
 * 2. a curadoria em `app/dados/tac_curadoria.csv`, lida matéria por matéria, que diz
 *    o que cada uma é: `parte`, `cumprimento`, `norma` ou `fora`.
 *
 * Candidata sem curadoria aparece como "a conferir", no radar, e não some: um TAC
 * novo é justamente o que a gestão precisa ver primeiro.
 */
final class Tacs
{
    public const CURADORIA = RAIZ . '/app/dados/tac_curadoria.csv';

    /** Classes que entram no radar; `norma` e `fora` ficam na lista de descartadas, com o motivo. */
    public const CLASSES = [
        'parte'       => 'O sistema é parte do TAC',
        'cumprimento' => 'Ato que cumpre um TAC',
        'conferir'    => 'Novo, a conferir',
        'norma'       => 'Regra geral sobre TAC',
        'fora'        => 'TAC de outro órgão',
    ];

    /** Setores do radar, no sentido horário a partir do topo. */
    public const SETORES = ['secti', 'faperj', 'uerj', 'uenf', 'cecierj', 'faetec', 'outras'];

    /** Anéis, do centro para fora: idade da matéria mais recente do TAC, em anos. */
    public const ANEIS = [[1, 'último ano'], [3, '1 a 3 anos'], [8, '3 a 8 anos'], [PHP_INT_MAX, 'mais de 8 anos']];

    /** @return array<string, array{classe:string, entidade:string, tac:string, motivo:string}> */
    public static function curadoria(string $arquivo = self::CURADORIA): array
    {
        $saida = [];
        if (!is_readable($arquivo)) {
            return $saida;
        }
        $h = fopen($arquivo, 'r');
        fgetcsv($h, null, ';', '"', '');
        while (($l = fgetcsv($h, null, ';', '"', '')) !== false) {
            if (count($l) < 5 || !isset(self::CLASSES[$l[1]]) || $l[1] === 'conferir') {
                continue;
            }
            $saida[$l[0]] = ['classe' => $l[1], 'entidade' => $l[2], 'tac' => $l[3], 'motivo' => $l[4]];
        }
        fclose($h);
        return $saida;
    }

    /** Toda matéria do sistema que cita um TAC, com a curadoria aplicada. */
    public static function materias(?array $curadoria = null): array
    {
        $curadoria ??= self::curadoria();
        $linhas = Banco::todos(
            'SELECT a.id, a.data_pub, a.tipo, a.numero, a.rotulo, a.orgao, a.entidade_sistema, '
            . Acervo::TRECHO_TAC . ' AS trecho'
            . ' FROM atos a JOIN ato_corpo c ON c.ato_id = a.id'
            . ' WHERE ' . Acervo::CTI_SQL . ' AND MATCH(c.texto) AGAINST (:tac IN BOOLEAN MODE)'
            . ' ORDER BY a.data_pub DESC, a.id',
            ['tac' => Acervo::TAC_BUSCA]
        );
        foreach ($linhas as &$l) {
            $c = $curadoria[$l['id']] ?? null;
            $l['classe'] = $c['classe'] ?? 'conferir';
            $l['entidade'] = ($c['entidade'] ?? '') ?: (string) $l['entidade_sistema'];
            $l['tac'] = ($c['tac'] ?? '') ?: '';
            $l['motivo'] = $c['motivo'] ?? '';
        }
        return $linhas;
    }

    /**
     * Agrupa as matérias do radar por TAC (a mesma coluna `tac` da curadoria). Matéria
     * a conferir é um grupo sozinho. Cada grupo vira um ponto no radar.
     */
    public static function grupos(array $materias, DateTimeImmutable $hoje): array
    {
        $g = [];
        foreach ($materias as $m) {
            if (!in_array($m['classe'], ['parte', 'cumprimento', 'conferir'], true)) {
                continue;
            }
            $chave = $m['classe'] === 'conferir' || $m['tac'] === '' ? 'ato:' . $m['id'] : 'tac:' . $m['tac'];
            $g[$chave] ??= ['chave' => $chave, 'nome' => $m['tac'], 'classe' => $m['classe'], 'entidade' => $m['entidade'],
                'ultima' => $m['data_pub'], 'materias' => []];
            // `parte` pesa mais que `cumprimento` quando o mesmo TAC tem as duas.
            if ($m['classe'] === 'parte') {
                $g[$chave]['classe'] = 'parte';
            }
            $g[$chave]['ultima'] = max($g[$chave]['ultima'], $m['data_pub']);
            $g[$chave]['materias'][] = $m;
        }
        foreach ($g as &$x) {
            $x['setor'] = in_array($x['entidade'], self::SETORES, true) ? $x['entidade'] : 'outras';
            $anos = (int) (new DateTimeImmutable($x['ultima']))->diff($hoje)->y;
            $x['anel'] = 0;
            while ($anos >= self::ANEIS[$x['anel']][0]) {
                $x['anel']++;
            }
        }
        unset($x);
        uasort($g, static fn ($a, $b) => [$a['classe'] !== 'conferir', $b['ultima']] <=> [$b['classe'] !== 'conferir', $a['ultima']]);
        return array_values($g);
    }

    /**
     * Posição (x, y) de cada ponto num radar de raio 1, determinística: o mesmo dado
     * desenha o mesmo radar. Ângulo dentro do setor e raio dentro do anel vêm do crc32
     * da chave, com margem para o ponto não encostar na linha.
     */
    public static function posicao(array $grupo): array
    {
        $n = count(self::SETORES);
        $h = crc32($grupo['chave']);
        $s = array_search($grupo['setor'], self::SETORES, true);
        $ang = (($s + 0.12 + 0.76 * (($h & 0xFFFF) / 0xFFFF)) / $n) * 2 * M_PI - M_PI / 2;
        $r = ($grupo['anel'] + 0.2 + 0.6 * ((($h >> 16) & 0xFFFF) / 0xFFFF)) / count(self::ANEIS);
        return [round($r * cos($ang), 4), round($r * sin($ang), 4)];
    }
}
