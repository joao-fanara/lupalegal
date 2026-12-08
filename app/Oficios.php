<?php

declare(strict_types=1);

/**
 * O que o Diário responde, ofício por ofício (painel interno "Ofícios").
 *
 * Os números saem da base na hora, para a SECTI e as vinculadas (`atos.entidade_sistema`), de `$desde` em diante. Cada número
 * sai com a definição ao lado: "extrato", "instrumento" e "processo" não são a mesma contagem, e a página existe para não deixar
 * isso implícito. Contagem por palavra-chave é estimativa e é dita como tal. Item que o Diário não cobre fica sem número.
 */
final class Oficios
{
    public const DESDE = '2026-01-01';
    /** Janela do ofício 06, item 2 (vencimentos). */
    public const JANELA = ['2026-10-01', '2027-04-30'];
    /** Os cem primeiros dias de 2027, ofício 02, item 5. */
    public const CEM_DIAS = ['2027-01-01', '2027-04-10'];

    private const SISTEMA = 'a.entidade_sistema IS NOT NULL';

    /**
     * As medidas com cache em arquivo (as consultas de texto levam segundos). Sem pasta gravável, calcula na hora.
     *
     * @return array<string,mixed>
     */
    public static function medidasEmCache(string $desde, int $ttl, bool $forcar = false): array
    {
        $pasta = is_dir(dirname(RAIZ) . '/doerj-var') ? dirname(RAIZ) . '/doerj-var/cache' : sys_get_temp_dir() . '/doerj-cache';
        $arquivo = $pasta . '/oficios-' . $desde . '.json';
        if (!$forcar && is_file($arquivo) && time() - (int) filemtime($arquivo) < $ttl) {
            $lido = json_decode((string) file_get_contents($arquivo), true);
            if (is_array($lido)) {
                return $lido;
            }
        }
        $m = self::medidas($desde);
        if (is_dir($pasta) || @mkdir($pasta, 0700, true)) {
            @file_put_contents($arquivo, json_encode($m), LOCK_EX);
        }
        return $m;
    }

    /**
     * @return array<string,mixed> as medidas, todas inteiros ou listas de inteiros
     */
    public static function medidas(string $desde = self::DESDE): array
    {
        $p = ['d' => $desde];
        $um = static fn (string $sql, array $par = []): int => (int) (Banco::todos($sql, $par)[0]['n'] ?? 0);
        $base = 'FROM ato_prazo p JOIN atos a ON a.id = p.ato_id WHERE a.data_pub >= :d AND ' . self::SISTEMA;
        $m = [];

        // Estágio é o termo de compromisso do estudante: não é contrato do órgão. Fica separado de "outros".
        $tipos = Banco::todos(
            "SELECT CASE WHEN p.instrumento LIKE '%est_gio%' THEN 'estagio'"
            . " WHEN p.instrumento LIKE '%aditiv%' THEN 'aditivo'"
            . " WHEN p.instrumento LIKE '%ata de registro%' THEN 'ata'"
            . " WHEN p.instrumento LIKE '%conv_nio%' THEN 'convenio'"
            . " WHEN p.instrumento LIKE '%contrato%' THEN 'contrato' ELSE 'outros' END AS t,"
            . " COUNT(*) AS linhas, COUNT(DISTINCT p.ato_id) AS extratos $base GROUP BY t",
            $p
        );
        $m['tipos'] = [];
        foreach ($tipos as $t) {
            $m['tipos'][$t['t']] = ['instrumentos' => (int) $t['linhas'], 'extratos' => (int) $t['extratos']];
        }
        $m['instrumentos'] = $um("SELECT COUNT(*) AS n $base", $p);
        $m['extratos'] = $um("SELECT COUNT(DISTINCT p.ato_id) AS n $base", $p);
        $m['processos'] = $um("SELECT COUNT(DISTINCT p.processo) AS n $base", $p);
        $campos = Banco::todos(
            "SELECT SUM(p.valor IS NOT NULL AND p.valor <> '') AS valor, SUM(p.partes IS NOT NULL AND p.partes <> '') AS partes,"
            . " SUM(p.processo IS NOT NULL AND p.processo <> '') AS processo, SUM(p.assinatura IS NOT NULL) AS assinatura,"
            . " SUM(p.fim IS NOT NULL) AS vigencia $base",
            $p
        )[0];
        $m['campos'] = array_map('intval', $campos);

        // Vencimento: o último instrumento de cada processo (Interno::prazos), e a contagem bruta ao lado.
        $m['janela'] = count(Interno::prazos(self::JANELA[0], self::JANELA[1], 'varias'));
        // Sem o corte de data de publicação: contrato publicado em 2025 que vence na janela também importa (Interno::prazos faz o mesmo).
        $m['janela_bruto'] = $um('SELECT COUNT(*) AS n FROM ato_prazo p JOIN atos a ON a.id = p.ato_id WHERE ' . self::SISTEMA
            . ' AND p.fim BETWEEN :i AND :f', ['i' => self::JANELA[0], 'f' => self::JANELA[1]]);
        $m['cem_dias'] = count(Interno::prazos(self::CEM_DIAS[0], self::CEM_DIAS[1], 'varias'));

        // Por palavra-chave no texto da matéria: estimativa, não contagem conferida.
        $j = 'FROM atos a JOIN ato_corpo c ON c.ato_id = a.id WHERE a.data_pub >= :d AND ' . self::SISTEMA;
        $m['fiscal'] = $um("SELECT COUNT(*) AS n $j AND (c.texto LIKE '%fiscal de contrato%' OR c.texto LIKE '%fiscais de contrato%'"
            . " OR c.texto LIKE '%comiss_o de fiscaliza%' OR c.texto LIKE '%gestor de contrato%')", $p);
        $m['dispensa'] = $um("SELECT COUNT(*) AS n $j AND c.texto LIKE '%dispensa de licita%'", $p);
        $m['inexigibilidade'] = $um("SELECT COUNT(*) AS n $j AND c.texto LIKE '%inexigibilidade%'", $p);
        $m['rescisao'] = $um("SELECT COUNT(*) AS n $j AND (c.texto LIKE '%rescis_o contratual%' OR c.texto LIKE '%extrato de rescis%'"
            . " OR c.texto LIKE '%termo de rescis%')", $p);
        $m['credito_decretos'] = $um("SELECT COUNT(*) AS n $j AND a.tipo LIKE 'Decreto%' AND c.texto LIKE '%cr_dito suplementar%'", $p);
        $cl = Banco::todos(
            'SELECT COUNT(*) AS linhas, COUNT(DISTINCT l.ato_id) AS atos FROM credito_linha l JOIN atos a ON a.id = l.ato_id'
            . ' WHERE a.data_pub >= :d AND ' . self::SISTEMA,
            $p
        )[0];
        $m['credito_linhas'] = (int) $cl['linhas'];
        $m['credito_atos'] = (int) $cl['atos'];

        // Dirigentes: o que o observatório de pessoal leu. "Candidato" é lido pelo programa e não conferido por pessoa.
        $pes = Banco::todos(
            'SELECT tipo, estado, COUNT(*) AS n FROM pessoal_decisao WHERE orgao_cargo LIKE :o AND data_pub >= :d'
            . " AND tipo IN ('nomeacao', 'exoneracao') AND estado IN ('candidato', 'conferido') GROUP BY tipo, estado",
            ['o' => '%' . Pessoal::ORGAO_PADRAO . '%', 'd' => $desde]
        );
        $m['pessoal'] = ['candidato' => 0, 'conferido' => 0, 'nomeacao' => 0, 'exoneracao' => 0];
        foreach ($pes as $r) {
            $m['pessoal'][$r['estado']] += (int) $r['n'];
            $m['pessoal'][$r['tipo']] += (int) $r['n'];
        }
        return $m;
    }
}
