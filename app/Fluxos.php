<?php
declare(strict_types=1);

/** Comparação descritiva de carteiras. O CNPJ completo identifica o destinatário no SIGA. */
final class Fluxos
{
    private const BASE = "b.status IN ('Ativo','Encerrado') AND b.valor_total > 0 AND b.unidade <> ''
        AND (b.data_contratacao BETWEEN ? AND ? OR b.data_contratacao BETWEEN ? AND ?)";

    public static function periodos(int $ano, DateTimeImmutable $hoje): array
    {
        $atual = (int) $hoje->format('Y');
        if ($ano < 2023 || $ano > $atual) { $ano = $atual; }
        $fim = $ano === $atual ? $hoje->format('m-d') : '12-31';
        $anterior = $ano - 1;
        $fimAnterior = $fim === '02-29' ? '02-28' : $fim;
        return ["$anterior-01-01", "$anterior-$fimAnterior", "$ano-01-01", "$ano-$fim"];
    }

    public static function analisar(array $periodos): array
    {
        $sql = "SELECT b.unidade,b.cnpj,YEAR(b.data_contratacao) ano, MAX(r.razao_social) nome,
            MAX(r.natureza) natureza, SUM(b.valor_total) valor, COUNT(*) n
            FROM siga_contrato b LEFT JOIN empresa_receita r ON r.raiz=LEFT(b.cnpj,8)
            WHERE " . self::BASE . " GROUP BY b.unidade,b.cnpj,YEAR(b.data_contratacao)";
        return self::comparar(Banco::todos($sql, $periodos), (int) substr($periodos[2], 0, 4));
    }

    public static function comparar(array $linhas, int $ano): array
    {
        $totais = $pares = [];
        foreach ($linhas as $l) {
            $u = $l['unidade'];
            $p = (int) $l['ano'] === $ano ? 'atual' : 'anterior';
            $v = (float) $l['valor'];
            $totais[$u][$p] = ($totais[$u][$p] ?? 0) + $v;
            if (!in_array($l['natureza'], ['2046','2054','2062'], true) || !preg_match('/^[A-Za-z0-9]{12}\d{2}$/D', $l['cnpj'])) { continue; }
            $k = $u . '|' . $l['cnpj'];
            $pares[$k] ??= ['unidade'=>$u, 'cnpj'=>$l['cnpj'], 'nome'=>$l['nome'] ?: $l['cnpj'],
                'atual'=>0.0, 'anterior'=>0.0, 'n'=>0, 'n_anterior'=>0];
            $pares[$k][$p] = $v;
            $pares[$k][$p === 'atual' ? 'n' : 'n_anterior'] = (int) $l['n'];
        }
        foreach ($pares as &$r) {
            $t = $totais[$r['unidade']];
            foreach (['atual','anterior'] as $p) {
                $r['base_'.$p] = $t[$p] ?? 0;
                $r['pct_'.$p] = empty($t[$p]) ? null : 100 * $r[$p] / $t[$p];
            }
            $r['ganho'] = isset($r['pct_atual'], $r['pct_anterior']) ? $r['pct_atual'] - $r['pct_anterior'] : null;
        }
        unset($r);
        return array_values($pares);
    }

    public static function instrumentos(array $periodos, string $unidade, string $cnpj): array
    {
        return Banco::todos("SELECT b.codigo,b.processo,b.data_contratacao,b.valor_total FROM siga_contrato b
            WHERE " . self::BASE . " AND b.unidade=? AND b.cnpj=? ORDER BY b.data_contratacao DESC,b.codigo",
            [...$periodos, $unidade, $cnpj]);
    }
}
