<?php
/**
 * Migra as chaves de contrato já gravadas para a chave qualificada pela raiz (A9, 17/12/2026; RF-CTR-1, AD-CHV).
 *
 *     php tools/migrar_chave_contrato.php              só mostra o plano (não grava)
 *     php tools/migrar_chave_contrato.php --aplicar    grava, numa transação
 *
 * Tabelas: risco_revisao (alvo = 'contrato') e caminho_feedback (alvo = 'contrato'). Só as linhas cuja chave NÃO tem '#'.
 * Para cada uma, olha o cache atual (Empresas::riscosContratosEmCache) pelos itens com aquela chave_contrato:
 *   1 item   -> a chave nova é a do item (base#raiz);
 *   vários   -> a raiz do item que a ficha antiga abria (o primeiro de 'itens'; sem ele, o último do 'contexto', que sobrescrevia os outros);
 *               a linha é listada como "ambígua, conferir", porque a revisão era de uma ata com mais de um fornecedor;
 *   nenhum   -> não mexe; listada como "órfã".
 * Não migra e lista: chave nova maior que a coluna (caminho_feedback.chave tem 120) e chave nova que já existe na unique de caminho_feedback.
 * Idempotente: a segunda execução não acha linha sem '#' que o cache resolva. Só ids e chaves vão para a saída; nunca motivo, autor ou CPF.
 */
declare(strict_types=1);

/**
 * @param array $cache o retorno de Empresas::riscosContratosEmCache() (itens e contexto)
 * @return array{unicas:list<array>,ambiguas:list<array>,orfas:list<array>,longas:list<array>,conflitos:list<array>,gravadas:int}
 */
function migrar_chave_contrato(array $cache, bool $aplicar): array
{
    $porBase = [];   // chave_contrato => [item que a ficha antiga abria, nº de itens]
    $n = [];
    foreach ($cache['itens'] as $i) {
        $b = (string) ($i['chave_contrato'] ?? '');
        $n[$b] = ($n[$b] ?? 0) + 1;
        $porBase[$b] ??= ['chave' => (string) $i['chave'], 'fila' => true];   // o primeiro da fila
    }
    foreach ($cache['contexto'] as $i) {
        $b = (string) ($i['chave_contrato'] ?? '');
        $n[$b] = ($n[$b] ?? 0) + 1;
        if (!($porBase[$b]['fila'] ?? false)) { $porBase[$b] = ['chave' => (string) $i['chave'], 'fila' => false]; }   // sem fila, o último do contexto
    }
    $limites = ['risco_revisao' => 191, 'caminho_feedback' => 120];
    $linhas = [];
    foreach (Banco::todos("SELECT id, chave FROM risco_revisao WHERE alvo = 'contrato' AND chave NOT LIKE '%#%'") as $l) { $linhas[] = ['risco_revisao', (int) $l['id'], (string) $l['chave'], null]; }
    foreach (Banco::todos("SELECT id, chave, acesso_id, caminho, resposta FROM caminho_feedback WHERE alvo = 'contrato' AND chave NOT LIKE '%#%'") as $l) { $linhas[] = ['caminho_feedback', (int) $l['id'], (string) $l['chave'], $l]; }
    $r = ['unicas' => [], 'ambiguas' => [], 'orfas' => [], 'longas' => [], 'conflitos' => [], 'gravadas' => 0];
    $grava = [];
    foreach ($linhas as [$tabela, $id, $antiga, $fb]) {
        $q = ['tabela' => $tabela, 'id' => $id, 'antiga' => $antiga];
        if (!isset($porBase[$antiga])) { $r['orfas'][] = $q; continue; }
        $nova = $porBase[$antiga]['chave'];
        $q['nova'] = $nova;
        if (mb_strlen($nova) > $limites[$tabela]) { $r['longas'][] = $q; continue; }
        if ($fb !== null && Banco::valor('SELECT COUNT(*) FROM caminho_feedback WHERE acesso_id = ? AND caminho = ? AND alvo = ? AND chave = ? AND resposta = ?',
            [$fb['acesso_id'], $fb['caminho'], 'contrato', $nova, $fb['resposta']])) { $r['conflitos'][] = $q; continue; }
        $r[$n[$antiga] > 1 ? 'ambiguas' : 'unicas'][] = $q;
        $grava[] = $q;
    }
    if ($aplicar && $grava) {
        $pdo = Banco::pdo();
        $dono = !$pdo->inTransaction();   // dentro de uma transação de quem chama (as provas), ela decide o commit
        if ($dono) { $pdo->beginTransaction(); }
        try {
            foreach ($grava as $q) {
                $s = $pdo->prepare('UPDATE ' . $q['tabela'] . " SET chave = ? WHERE id = ? AND alvo = 'contrato' AND chave = ?");
                $s->execute([$q['nova'], $q['id'], $q['antiga']]);
                $r['gravadas'] += $s->rowCount();
            }
            if ($dono) { $pdo->commit(); }
        } catch (Throwable $e) {
            if ($dono) { $pdo->rollBack(); }
            throw $e;
        }
    }
    return $r;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['HTTP_HOST'] = 'localhost';
    require dirname(__DIR__) . '/app/bootstrap.php';
    require RAIZ . '/app/Interno.php';
    require RAIZ . '/app/Contratacoes.php';
    require RAIZ . '/app/Empresas.php';
    $aplicar = in_array('--aplicar', $argv, true);
    $r = migrar_chave_contrato(Empresas::riscosContratosEmCache(), $aplicar);
    echo ($aplicar ? 'APLICADO' : 'PLANO (nada foi gravado; use --aplicar)'), PHP_EOL;
    foreach (['unicas' => 'chave única: migra', 'ambiguas' => 'ambíguas, conferir (migra para o fornecedor que a ficha antiga abria)',
        'orfas' => 'órfãs (sem item no cache; não mexe)', 'longas' => 'chave nova não cabe na coluna (não mexe)', 'conflitos' => 'a chave nova já existe (não mexe)'] as $k => $rotulo) {
        echo $rotulo, ': ', count($r[$k]), PHP_EOL;
        if ($k !== 'unicas') { foreach ($r[$k] as $q) { echo '  ', $q['tabela'], ' #', $q['id'], ' ', $q['antiga'], isset($q['nova']) ? ' -> ' . $q['nova'] : '', PHP_EOL; } }
    }
    if ($aplicar) { echo 'linhas gravadas: ', $r['gravadas'], PHP_EOL; }
}
