<?php

declare(strict_types=1);

/**
 * Publicação dos contratos no PNCP dentro do prazo (art. 94 da Lei 14.133). INDICADOR DO ÓRGÃO, fora do score: a obrigação de
 * publicar é do órgão, não da empresa. Nada aqui entra em Empresas::PESOS nem em PESOS_CONTRATO.
 *
 * Prazo: 10 dias úteis da assinatura na contratação direta, 20 na licitação. O portal ainda não separa os dois casos; por isso
 * 'fora_se_direta' (11 a 20) é "fora do prazo só se for direta" e 'fora' (mais de 20) é fora em qualquer caso.
 * Dias úteis: Empresas::diasUteis (sem sábado, domingo e feriado nacional). Requer Empresas carregada.
 * Dado do fornecedor só de pessoa jurídica (a carga não grava CPF nem nome de pessoa física), mas esta classe nem o lê.
 */
final class PncpPublicacao
{
    public const TIPO = 'Contrato (termo inicial)';
    public const CNPJ_ORGAO = '42498600000171';
    public const STATUS = [
        'no_prazo' => 'No prazo (até 10 dias úteis)',
        'fora_se_direta' => 'De 11 a 20 dias úteis (fora do prazo se for contratação direta)',
        'fora' => 'Mais de 20 dias úteis (fora do prazo em qualquer caso)',
        'inconsistente' => 'Publicado antes da assinatura (dado inconsistente)',
    ];

    /**
     * Puro. $linha traz 'assinatura' e 'publicacao' (Y-m-d, a publicação pode ter hora). Devolve ['dias' => ?int, 'status' => ?string];
     * sem uma das datas civis válidas, os dois são null.
     */
    public static function atraso(array $linha): array
    {
        $a = self::dataCivil($linha['assinatura'] ?? null);
        $p = self::dataCivil($linha['publicacao'] ?? null);
        if ($a === null || $p === null) {
            return ['dias' => null, 'status' => null];
        }
        if ($p < $a) {
            return ['dias' => null, 'status' => 'inconsistente'];
        }
        $dias = Empresas::diasUteis($a, $p);
        return ['dias' => $dias, 'status' => $dias <= 10 ? 'no_prazo' : ($dias <= 20 ? 'fora_se_direta' : 'fora')];
    }

    /** Link do contrato no PNCP, a partir do número de controle (CNPJ-2-sequencial/ano); sem link se o formato não for esse. */
    public static function link(string $numeroControle): ?string
    {
        return preg_match('~^([A-Za-z0-9]{12}\d{2})-2-(\d+)/(\d{4})$~D', $numeroControle, $m)
            ? 'https://pncp.gov.br/app/contratos/' . $m[1] . '/' . $m[3] . '/' . (int) $m[2] : null;
    }

    /**
     * Por unidade do órgão (só termo inicial, assinatura a partir de $desde), ordenado por "mais de 20 dias úteis" decrescente.
     * @return list<array{unidade:string,total:int,ate10:int,de11a20:int,mais20:int,inconsistentes:int,mediana:?float}>
     */
    public static function porUnidade(string $desde = '2024-01-01'): array
    {
        $por = [];
        foreach (Banco::todos('SELECT unidade_nome, assinatura, publicacao FROM pncp_contrato WHERE tipo = ? AND assinatura >= ? AND unidade_nome IS NOT NULL',
            [self::TIPO, $desde]) as $l) {
            $r = self::atraso($l);
            if ($r['status'] === null) { continue; }
            $u = $l['unidade_nome'];
            $por[$u] ??= ['unidade' => $u, 'total' => 0, 'ate10' => 0, 'de11a20' => 0, 'mais20' => 0, 'inconsistentes' => 0, 'dias' => []];
            $por[$u]['total']++;
            match ($r['status']) {
                'no_prazo' => $por[$u]['ate10']++, 'fora_se_direta' => $por[$u]['de11a20']++,
                'fora' => $por[$u]['mais20']++, 'inconsistente' => $por[$u]['inconsistentes']++,
            };
            if ($r['dias'] !== null) { $por[$u]['dias'][] = $r['dias']; }
        }
        foreach ($por as &$u) {
            $d = $u['dias']; sort($d); $n = count($d);
            $u['mediana'] = $n ? ($n % 2 ? (float) $d[intdiv($n, 2)] : ($d[$n / 2 - 1] + $d[$n / 2]) / 2) : null;
            unset($u['dias']);
        }
        unset($u);
        $lista = array_values($por);
        usort($lista, static fn ($a, $b) => [$b['mais20'], $b['total'], $a['unidade']] <=> [$a['mais20'], $a['total'], $b['unidade']]);
        return $lista;
    }

    /**
     * Os contratos da unidade publicados com mais de 20 dias úteis, do mais atrasado ao menos.
     * @return list<array<string,mixed>>
     */
    public static function atrasadosDaUnidade(string $unidade, int $limite = 200, string $desde = '2024-01-01'): array
    {
        $out = [];
        foreach (Banco::todos('SELECT numero_controle, processo, fornecedor_nome, objeto, assinatura, publicacao FROM pncp_contrato
            WHERE tipo = ? AND assinatura >= ? AND unidade_nome = ?', [self::TIPO, $desde, $unidade]) as $l) {
            $r = self::atraso($l);
            if ($r['status'] !== 'fora') { continue; }
            $objeto = (string) $l['objeto'];
            $out[] = ['numero_controle' => $l['numero_controle'], 'processo' => $l['processo'], 'fornecedor' => $l['fornecedor_nome'],
                'objeto' => mb_strlen($objeto) > 160 ? mb_substr($objeto, 0, 160) . '…' : $objeto, 'assinatura' => $l['assinatura'],
                'publicacao' => $l['publicacao'], 'dias' => $r['dias'], 'link' => self::link((string) $l['numero_controle'])];
        }
        usort($out, static fn ($a, $b) => [$b['dias'], $a['numero_controle']] <=> [$a['dias'], $b['numero_controle']]);
        return array_slice($out, 0, max(0, $limite));
    }

    /**
     * Registros do PNCP do mesmo processo (casa por dígitos), cada um com o atraso. Qualquer tipo (empenho, termo de adesão...).
     * @return list<array<string,mixed>>
     */
    public static function doProcesso(string $processoDigitos): array
    {
        $d = substr(preg_replace('/\D/', '', $processoDigitos), 0, 40);
        if ($d === '') { return []; }
        $out = [];
        foreach (Banco::todos('SELECT numero_controle, tipo, unidade_nome, assinatura, publicacao FROM pncp_contrato WHERE processo_digitos = ?
            ORDER BY assinatura, numero_controle', [$d]) as $l) {
            $out[] = $l + self::atraso($l) + ['link' => self::link((string) $l['numero_controle'])];
        }
        return $out;
    }

    /** Data civil válida, com hora opcional como no DATETIME do banco. */
    private static function dataCivil(mixed $valor): ?string
    {
        if (!is_string($valor) || !preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T](?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d{1,6})?)?$/D', $valor, $m)) {
            return null;
        }
        $d = $m[1];
        return checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4)) ? $d : null;
    }
}
