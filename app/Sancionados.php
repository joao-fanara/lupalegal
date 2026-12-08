<?php

/**
 * Fornecedores sancionados: cruza o cadastro federal (sancao_federal: CEIS e CNEP) com os contratos do SIGA.
 *
 * Responde duas perguntas que a ficha da empresa não responde sozinha:
 *   1. quais fornecedores do Estado têm sanção federal vigente — e quais delas alcançam o Estado do RJ;
 *   2. em quais deles o contrato foi ASSINADO DEPOIS do início da sanção (o que merece verificação, porque
 *      contrato anterior à punição é história diferente).
 *
 * Leitura pura: não cria fator, não muda peso nem score. A regra de alcance é a mesma da ficha
 * (Empresas::alcancaEstado), para não existirem duas verdades sobre a mesma sanção.
 */
declare(strict_types=1);

final class Sancionados
{
    /** O contrato foi assinado depois do início da sanção? Compara só a data (AAAA-MM-DD). */
    public static function posterior(?string $contrato, ?string $inicio): bool
    {
        $c = substr((string) $contrato, 0, 10);
        $i = substr((string) $inicio, 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $c) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $i)) {
            return false;
        }
        return $c > $i;
    }

    /**
     * Empresas com sanção federal vigente e ao menos um contrato no SIGA.
     *
     * @param string $filtro todos|alcanca|posterior
     * @param int    $limite máximo de empresas devolvidas (as de maior valor primeiro)
     * @return array{linhas:list<array<string,mixed>>,resumo:array<string,int>}
     */
    public static function lista(string $filtro = 'todos', int $limite = 300): array
    {
        // Vigência igual à da ficha: fim no futuro, ou sem fim quando a categoria impede contratar.
        $vigente = "(s.fim IS NOT NULL AND s.fim >= CURDATE())"
            . " OR (s.fim IS NULL AND s.categoria REGEXP 'impediment|proibi|inidone|suspens')";

        $sql = 'SELECT s.cnpj, s.cadastro, s.categoria, s.orgao, s.inicio, s.fim, s.abrangencia, s.uf, s.esfera,'
            . ' s.processo AS processo_sancao, c.fornecedor, c.unidade, c.data_contratacao, c.valor_total, c.processo'
            . ' FROM sancao_federal s JOIN siga_contrato c ON c.cnpj = s.cnpj'
            . ' WHERE s.tipo_pessoa = \'J\' AND (' . $vigente . ')'
            . ' AND c.data_contratacao IS NOT NULL AND (c.status IS NULL OR c.status NOT IN (\'Cancelado\', \'Rejeitado\'))';

        $porCnpj = [];
        foreach (Banco::todos($sql) as $r) {
            $cnpj = (string) $r['cnpj'];
            $alvo = &$porCnpj[$cnpj];
            if (!isset($alvo)) {
                $alvo = ['cnpj' => $cnpj, 'raiz' => substr($cnpj, 0, 8), 'nome' => (string) $r['fornecedor'],
                    'valor' => 0.0, 'contratos' => [], 'sancoes' => [], 'alcanca' => false, 'posterior' => false,
                    'depois' => 0, 'orgaos' => []];
            }
            $chaveContrato = (string) $r['processo'] . '|' . (string) $r['data_contratacao'] . '|' . (string) $r['valor_total'];
            if (!isset($alvo['contratos'][$chaveContrato])) {
                $alvo['contratos'][$chaveContrato] = true;
                $alvo['valor'] += (float) $r['valor_total'];
            }
            $alvo['orgaos'][(string) $r['unidade']] = true;

            $chaveSancao = (string) $r['processo_sancao'] . '|' . (string) $r['inicio'];
            if (!isset($alvo['sancoes'][$chaveSancao])) {
                $alvo['sancoes'][$chaveSancao] = [
                    'cadastro' => (string) $r['cadastro'], 'categoria' => (string) $r['categoria'],
                    'orgao' => (string) $r['orgao'], 'inicio' => $r['inicio'], 'fim' => $r['fim'],
                    'alcanca' => Empresas::alcancaEstado($r),
                ];
            }
            if ($alvo['sancoes'][$chaveSancao]['alcanca']) {
                $alvo['alcanca'] = true;
                if (self::posterior($r['data_contratacao'], $r['inicio'])) {
                    $alvo['posterior'] = true;
                    $alvo['depois']++;
                }
            }
            unset($alvo);
        }

        $linhas = [];
        foreach ($porCnpj as $a) {
            $a['n_contratos'] = count($a['contratos']);
            $a['orgaos'] = array_keys($a['orgaos']);
            $a['sancoes'] = array_values($a['sancoes']);
            unset($a['contratos']);
            $linhas[] = $a;
        }
        usort($linhas, static fn (array $x, array $y): int => $y['valor'] <=> $x['valor']);

        $resumo = [
            'empresas' => count($linhas),
            'alcancam' => count(array_filter($linhas, static fn (array $l): bool => $l['alcanca'])),
            'posteriores' => count(array_filter($linhas, static fn (array $l): bool => $l['posterior'])),
            'valor' => (float) array_sum(array_column($linhas, 'valor')),
        ];

        if ($filtro === 'alcanca') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => $l['alcanca']));
        } elseif ($filtro === 'posterior') {
            $linhas = array_values(array_filter($linhas, static fn (array $l): bool => $l['posterior']));
        }

        return ['linhas' => array_slice($linhas, 0, $limite), 'resumo' => $resumo];
    }
}
