<?php

declare(strict_types=1);

/**
 * Preço de medicamento (comprimido e cápsula) como CONTEXTO nas fichas do contrato e da empresa. FORA DO SCORE: nenhum peso, fator
 * ou cache de score lê esta classe. Os dados vêm de preco_medicamento (migração 059, carga por tools/doerj_preco_medicamento.py):
 * cada linha traz o preço pago, a mediana nacional do Banco de Preços em Saúde no ano (só com 5 ou mais compras) e o menor preço
 * pago por OUTRA contratação do Estado no mesmo ano. Se a tabela não existe (migração não aplicada), tudo devolve [].
 */
final class PrecoMedicamento
{
    public const RAZAO_MINIMA = 1.5;
    public const LIMITE_EMPRESA = 20;

    /**
     * As linhas de um contrato do SIGA (siga_contrato.codigo), com as razões já calculadas.
     * @return array<int,array<string,mixed>>
     */
    public static function doContrato(int $codigoSiga): array
    {
        $linhas = self::consultar('SELECT * FROM preco_medicamento WHERE codigo_siga = ? ORDER BY medicamento, ano, id_item, id', [$codigoSiga]);
        return array_map([self::class, 'completar'], $linhas ?? []);
    }

    /**
     * As compras de uma empresa (raiz do CNPJ, 8 dígitos) que ficaram a $razaoMin vezes a mediana nacional ou o menor preço de outro
     * órgão do Estado, ou mais; as 20 de maior excesso estimado ((preço - referência) x quantidade). Com a tabela ausente, [].
     * @return array{resumo: array{comparadas: int, destoam: int}, linhas: array<int,array<string,mixed>>}|array{}
     */
    public static function daEmpresa(string $raiz, float $razaoMin = self::RAZAO_MINIMA): array
    {
        if (!preg_match('/^\d{8}$/', $raiz)) {
            return [];
        }
        $todas = self::consultar('SELECT * FROM preco_medicamento WHERE raiz = ?', [$raiz]);
        if ($todas === null) {
            return [];
        }
        $destoam = [];
        foreach (array_map([self::class, 'completar'], $todas) as $l) {
            // Referências que a compra superou por $razaoMin ou mais; o excesso usa a MAIOR delas (a leitura que menos acusa).
            $refs = array_filter([
                $l['razao_bps'] !== null && $l['razao_bps'] >= $razaoMin ? (float) $l['bps_mediana'] : null,
                $l['razao_estado'] !== null && $l['razao_estado'] >= $razaoMin ? (float) $l['estado_min'] : null,
            ], static fn ($v) => $v !== null);
            if ($refs) {
                $l['excesso'] = ((float) $l['vl_unit'] - max($refs)) * (float) $l['qtde'];
                $destoam[] = $l;
            }
        }
        usort($destoam, static fn ($a, $b) => $b['excesso'] <=> $a['excesso'] ?: $a['id'] <=> $b['id']);
        return ['resumo' => ['comparadas' => count($todas), 'destoam' => count($destoam)], 'linhas' => array_slice($destoam, 0, self::LIMITE_EMPRESA)];
    }

    /** Acrescenta razao_bps (pago / mediana) e razao_estado (pago / menor preço de outro órgão), nulas sem a referência. */
    private static function completar(array $l): array
    {
        $pago = (float) $l['vl_unit'];
        $l['razao_bps'] = $l['bps_mediana'] !== null && (float) $l['bps_mediana'] > 0 ? $pago / (float) $l['bps_mediana'] : null;
        $l['razao_estado'] = $l['estado_min'] !== null && (float) $l['estado_min'] > 0 ? $pago / (float) $l['estado_min'] : null;
        return $l;
    }

    /** @return array<int,array<string,mixed>>|null null se a tabela não existe */
    private static function consultar(string $sql, array $parametros): ?array
    {
        try {
            return Banco::todos($sql, $parametros);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1146 || $e->getCode() === '42S02') {   // tabela ainda não criada: é contexto, a ficha abre sem ele
                return null;
            }
            throw $e;
        }
    }
}
