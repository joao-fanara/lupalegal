<?php
/**
 * Tabela de preço de medicamento das fichas do contrato e da empresa (contexto, fora do score). Dados de PrecoMedicamento.
 * Sem JS: tabela semântica com legenda, th com scope; o texto diz tudo, a cor não carrega informação.
 */
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/PrecoMedicamento.php';

if (!function_exists('pn_preco_reais')) {
    /** R$ com 2 casas; abaixo de R$ 1, 4 (o preço de um comprimido costuma ter centavos de centavo). */
    function pn_preco_reais(float $v): string
    {
        return 'R$ ' . number_format($v, abs($v) < 1 ? 4 : 2, ',', '.');
    }

    /** Nota fixa do bloco: o que é, de onde vem a referência e por que a diferença não prova nada. */
    function pn_preco_medicamento_nota(): string
    {
        return '<p class="apoio">Contexto, fora do score. Só comprimido e cápsula. A mediana nacional vem do Banco de Preços em Saúde '
            . '(compras públicas registradas por estados e municípios), no mesmo ano, e só vale com 5 ou mais compras. Genérico e marca, importação '
            . 'por falta do produto e compra pequena explicam parte das diferenças; o SIGA não informa a marca.</p>';
    }

    /** @param array<int,array<string,mixed>> $linhas de PrecoMedicamento::doContrato ou ::daEmpresa */
    function pn_preco_medicamento_tabela(array $linhas, string $legenda, bool $comContratacao = false): string
    {
        $h = '<div class="tabela-rolagem" tabindex="0" role="region" aria-label="' . e($legenda) . ', tabela com rolagem horizontal"><table class="tabela">'
            . '<caption>' . e($legenda) . '</caption><thead><tr><th scope="col">Medicamento</th>'
            . ($comContratacao ? '<th scope="col">Contratação SIGA</th>' : '')
            . '<th scope="col" class="num">Ano</th><th scope="col" class="num">Quantidade</th><th scope="col" class="num">Preço pago (unidade)</th>'
            . '<th scope="col" class="num">Mediana nacional no ano (BPS: n compras; faixa p25–p75)</th>'
            . '<th scope="col" class="num">Menor preço pago por outro órgão do Estado no ano (órgão)</th>'
            . '<th scope="col" class="num">Pago / mediana</th></tr></thead><tbody>';
        foreach ($linhas as $l) {
            $bps = $l['bps_mediana'] !== null
                ? pn_preco_reais((float) $l['bps_mediana']) . '<br><span class="apoio">' . (int) $l['bps_n'] . ' compras; ' . pn_preco_reais((float) $l['bps_p25']) . ' a ' . pn_preco_reais((float) $l['bps_p75']) . '</span>'
                : '<span class="apoio">sem 5 compras no BPS' . ((int) $l['bps_n'] > 0 ? ' (' . (int) $l['bps_n'] . ')' : '') . '</span>';
            $estado = $l['estado_min'] !== null
                ? pn_preco_reais((float) $l['estado_min']) . '<br><span class="apoio">' . e((string) $l['estado_min_unidade']) . '; contratação ' . e((string) $l['estado_min_contratacao'])
                    . '; ' . (int) $l['estado_n'] . ' outra' . ((int) $l['estado_n'] === 1 ? '' : 's') . '</span>'
                : '<span class="apoio">nenhuma outra compra no ano</span>';
            $razao = $l['razao_bps'] !== null ? number_format((float) $l['razao_bps'], 2, ',', '.') . ' vez' . (round((float) $l['razao_bps'], 2) === 1.0 ? '' : 'es') : '<span class="apoio">sem 5 compras no BPS</span>';
            if ($l['razao_estado'] !== null) {
                $razao .= '<br><span class="apoio">' . number_format((float) $l['razao_estado'], 2, ',', '.') . ' do menor do Estado</span>';
            }
            $h .= '<tr><th scope="row">' . e((string) $l['medicamento']) . '</th>'
                . ($comContratacao ? '<td>' . e((string) $l['contratacao']) . '</td>' : '')
                . '<td class="num">' . (int) $l['ano'] . '</td><td class="num">' . number_format((float) $l['qtde'], 0, ',', '.') . '</td>'
                . '<td class="num">' . pn_preco_reais((float) $l['vl_unit']) . '<br><span class="apoio">' . e((string) ($l['unidade'] ?: 'órgão não informado')) . '</span></td>'
                . '<td class="num">' . $bps . '</td><td class="num">' . $estado . '</td><td class="num">' . $razao . '</td></tr>';
        }
        return $h . '</tbody></table></div>';
    }
}
