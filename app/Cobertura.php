<?php
declare(strict_types=1);

/** Presença documental observada; não estima inventário esperado ou completude. */
final class Cobertura
{
    private static function vazio(int $ano): array
    {
        return ['ano'=>$ano,'edicoes'=>0,'dias_observados'=>0,'primeira'=>null,'ultima'=>null,'pendentes'=>0,'sem_materias'=>0,'atos'=>0,'atos_sem_edicao'=>0];
    }

    /** Totais por ano de publicação, inclusive matérias sem edição associada. */
    public static function resumo(): array
    {
        $anos = [];
        foreach (Banco::todos('SELECT YEAR(e.data_pub) ano, COUNT(*) edicoes, COUNT(DISTINCT e.data_pub) dias_observados,
            MIN(e.data_pub) primeira, MAX(e.data_pub) ultima, SUM(e.extraido_em IS NULL) pendentes,
            SUM(NOT EXISTS (SELECT 1 FROM atos a WHERE a.edicao_id = e.id)) sem_materias
            FROM edicoes e GROUP BY YEAR(e.data_pub)') as $linha) {
            $ano = (int) $linha['ano'];
            $anos[$ano] = self::vazio($ano);
            foreach ($linha as $chave => $valor) { $anos[$ano][$chave] = in_array($chave, ['primeira','ultima'], true) ? $valor : (int) $valor; }
        }
        foreach (Banco::todos('SELECT YEAR(data_pub) ano, COUNT(*) atos, SUM(edicao_id IS NULL) atos_sem_edicao FROM atos GROUP BY YEAR(data_pub)') as $linha) {
            $ano = (int) $linha['ano'];
            $anos[$ano] ??= self::vazio($ano);
            $anos[$ano]['atos'] = (int) $linha['atos'];
            $anos[$ano]['atos_sem_edicao'] = (int) $linha['atos_sem_edicao'];
        }
        krsort($anos);
        return array_values($anos);
    }

    /** View: $resumo = resumo(); $detalhe = ano($anoValidado). Quatro consultas fixas, sem N+1. */
    public static function ano(int $ano): array
    {
        if ($ano < 1000 || $ano > 9999) { throw new InvalidArgumentException('Ano deve ter quatro dígitos.'); }
        $totais = self::vazio($ano);
        foreach (self::resumo() as $linha) { if ($linha['ano'] === $ano) { $totais = $linha; break; } }
        $meses = [];
        for ($mes = 1; $mes <= 12; $mes++) { $meses[$mes] = ['edicoes'=>[], 'atos'=>0]; }
        $limites = ['de'=>sprintf('%04d-01-01', $ano), 'ate'=>sprintf('%04d-12-31', $ano)];
        foreach (Banco::todos('SELECT e.id, e.data_pub, e.caderno, e.sequencia, e.numero, e.url_pdf, e.extraido_em, COUNT(a.id) atos
            FROM edicoes e LEFT JOIN atos a ON a.edicao_id = e.id
            WHERE e.data_pub BETWEEN :de AND :ate
            GROUP BY e.id, e.data_pub, e.caderno, e.sequencia, e.numero, e.url_pdf, e.extraido_em
            ORDER BY e.data_pub, e.sequencia, e.id', $limites) as $edicao) {
            $edicao['id'] = (int) $edicao['id'];
            $edicao['atos'] = (int) $edicao['atos'];
            $meses[(int) substr($edicao['data_pub'],5,2)]['edicoes'][] = $edicao;
        }
        foreach (Banco::todos('SELECT MONTH(data_pub) mes, COUNT(*) atos FROM atos WHERE data_pub BETWEEN :de AND :ate GROUP BY MONTH(data_pub)', $limites) as $linha) {
            $meses[(int) $linha['mes']]['atos'] = (int) $linha['atos'];
        }
        return ['ano'=>$ano,'totais'=>$totais,'meses'=>$meses];
    }
}
