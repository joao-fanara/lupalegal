<?php
/**
 * Prova a série, os decretos, o anexo discriminado e o CSV de crédito suplementar contra um MySQL de verdade.
 *
 *     DOERJ_PORT=3307 php tests/provar_credito.php
 *
 * Cria e APAGA o banco `doerj_credito_teste`. Só dados fictícios.
 */
declare(strict_types=1);

define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = [
    'host' => getenv('DOERJ_HOST') ?: '127.0.0.1',
    'porta' => (int) (getenv('DOERJ_PORT') ?: 3306),
    'nome' => '',
    'usuario' => getenv('DOERJ_USER') ?: 'root',
    'senha' => getenv('DOERJ_SENHA') ?: '',
];
function config_valor(string $chave, mixed $padrao = null): mixed
{
    global $cfg;
    return $chave === 'banco' ? $cfg : $padrao;
}
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Credito.php';

$falhas = 0;
function checa(string $oque, mixed $obtido, mixed $esperado): void
{
    global $falhas;
    if ($obtido === $esperado) {
        echo "  ok    $oque\n";
        return;
    }
    $falhas++;
    echo "  FALHA $oque\n        esperado: " . var_export($esperado, true) . "\n        obtido:   " . var_export($obtido, true) . "\n";
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_credito_teste', false);
banco_teste_publicar($adm, 'doerj_credito_teste', $cfg['nome']);
$pdo = Banco::pdo();
$migracoes = glob(RAIZ . '/backend/db/[0-9]*.sql');
sort($migracoes);
foreach ($migracoes as $m) {
    $pdo->exec((string) file_get_contents($m));
}

function edicao(string $data, int $n): int
{
    Banco::pdo()->prepare("INSERT INTO edicoes (data_pub, caderno, caderno_slug, sequencia, guid, url_pdf) VALUES (:d, 'Parte I', 'parte-i', 1, :g, 'https://www.ioerj.com.br/x')")
        ->execute(['d' => $data, 'g' => sprintf('00000000-0000-0000-0000-%012d', $n)]);
    return (int) Banco::pdo()->lastInsertId();
}
function decreto(string $id, string $data, string $numero, string $quem, bool $global, ?string $valor): void
{
    Banco::pdo()->prepare("INSERT INTO atos (id, tipo, numero, data_pub, ementa) VALUES (:i, 'Decreto', :n, :d, 'ABRE CRÉDITO SUPLEMENTAR')")
        ->execute(['i' => $id, 'n' => $numero, 'd' => $data]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id, texto) VALUES (:i, :t)')->execute(['i' => $id, 't' => 'texto']);
    Banco::pdo()->prepare("INSERT INTO credito_decreto (ato_id, numero, data_decreto, tipo_credito, beneficiario, e_global, valor_declarado, compensacao_itens,"
        . " compensacao_fundamento) VALUES (:i, :n, :d, 'suplementar', :q, :g, :v, '1,3', '§ 2º, itens 1, 3, do art. 120 da Lei Estadual nº 287')")
        ->execute(['i' => $id, 'n' => $numero, 'd' => $data, 'q' => $quem, 'g' => $global ? 1 : 0, 'v' => $valor]);
}
function linha(int $ed, string $ato, int $anexo, string $uo, string $nat, string $sent, string $valor, bool $ver = true, string $tipo = 'credito'): void
{
    Banco::pdo()->prepare("INSERT INTO credito_linha (edicao_id, ato_id, anexo, tipo, verificado, pagina, programa, uo, esfera, natureza, fonte, sentido, valor)"
        . " VALUES (:e, :a, :x, :t, :v, 1, :p, :u, 'F', :n, '1.500.100', :s, :val)")
        ->execute(['e' => $ed, 'a' => $ato, 'x' => $anexo, 't' => $tipo, 'v' => $ver ? 1 : 0, 'p' => $uo . '.12.364.0001.0001', 'u' => $uo, 'n' => $nat, 's' => $sent, 'val' => $valor]);
}

$e1 = edicao('2025-03-10', 1);
$e2 = edicao('2026-04-10', 2);
$e3 = edicao('2026-05-10', 3);
$e4 = edicao('2026-06-10', 4);
decreto('2025-03-10-decreto-1', '2025-03-10', '1.001', 'DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS', true, '1000.00');
decreto('2026-04-10-decreto-2', '2026-04-10', '2.002', 'DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS', true, '5777.00');
decreto('2026-04-10-decreto-2a', '2026-04-10', '2.003', 'FAPERJ', false, '10.00'); // outro decreto publicado no mesmo dia
decreto('2026-05-10-decreto-3', '2026-05-10', '3.003', 'FAPERJ', false, '300.00');                      // anexo não verificado
decreto('2026-06-10-decreto-4', '2026-06-10', '4.004', 'SECRETARIA DE ESTADO DA CASA CIVIL', false, '9.00'); // fora do sistema
decreto('2026-04-12-decreto-2b', '2026-04-12', '2.002', 'DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS', true, '5777.00');   // republicação do mesmo decreto
linha($e1, '2025-03-10-decreto-1', 1, '40430', '3190', 'acrescimo', '1000.00');                         // UERJ, folha
linha($e2, '2026-04-10-decreto-2', 1, '40430', '3190', 'acrescimo', '3000.00');                         // UERJ, folha
linha($e2, '2026-04-10-decreto-2', 1, '40430', '4490', 'acrescimo', '1500.00');                         // UERJ, investimento
linha($e2, '2026-04-10-decreto-2', 1, '40410', '3350', 'acrescimo', '500.00');                          // FAPERJ, repasse
linha($e2, '2026-04-10-decreto-2', 1, '40010', '3390', 'reducao', '200.00');                            // SECTI, redução
linha($e2, '2026-04-10-decreto-2', 1, '14010', '3390', 'acrescimo', '777.00');                          // fora do sistema
linha($e2, '2026-04-10-decreto-2a', 1, '40410', '3390', 'acrescimo', '10.00');                           // mesmo dia, outra coluna no gráfico
linha($e3, '2026-05-10-decreto-3', 1, '40410', '3390', 'acrescimo', '300.00', false);                   // não verificado
linha($e4, '2026-06-10-decreto-4', 1, '14010', '3390', 'acrescimo', '9.00');
$e5 = edicao('2026-07-10', 5);
decreto('2026-07-10-decreto-5', '2026-07-10', '5.005', 'FAPERJ', false, '999.00');   // anexo verificado, mas soma 100 ≠ 999: divergente
linha($e5, '2026-07-10-decreto-5', 1, '40430', '3190', 'acrescimo', '100.00');
Banco::pdo()->exec("INSERT INTO credito_anexo (edicao_id, anexo, ato_id, tipo, pagina_total, total_acrescimo, total_reducao, verificado) VALUES ($e5, 1, '2026-07-10-decreto-5', 'credito', 1, 100.00, 100.00, 1)");
$e6 = edicao('2026-08-10', 6);
decreto('2026-09-10-decreto-7', '2026-09-10', '7.007', 'DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS', true, '700.00');   // anexo não lido, título genérico
decreto('2026-08-10-decreto-6', '2026-08-10', '6.006', 'FAPERJ', false, '800.00');   // só o anexo de modalidades foi lido
linha($e6, '2026-08-10-decreto-6', 1, '40430', '3390', 'acrescimo', '50.00', true, 'modalidade');

Banco::pdo()->exec("INSERT INTO credito_programa (programa, nome, ocorrencias, de_total) VALUES ('40430.12.364.0001.0001', 'Integração Fictícia e Sociedade', 9, 10),"
    . " ('40010.12.364.0001.0001', 'Ação Fictícia da SECTI', 1, 3)");
$ac = Credito::acoes(2026, '40430');
checa('ações: UERJ 2026 com nome e valores (só decreto bom)', [$ac[0]['programa'], $ac[0]['nome'], $ac[0]['firme'], $ac[0]['acr']], ['40430.12.364.0001.0001', 'Integração Fictícia e Sociedade', true, 4500.0]);
checa('ações: nome com pouca confirmação não é firme', Credito::acoes(2026, '40010')[0]['firme'], false);
checa('ações: unidade sem anexo lido no ano fica vazia', Credito::acoes(2026, '40621'), []);
checa('nome do programa nas linhas do anexo', array_unique(array_column(Credito::linhas('2026-04-10-decreto-2'), 'programa_nome', 'uo'))['40430'] ?? null, 'Integração Fictícia e Sociedade');
checa('nome do programa nas linhas do ano da SECTI', Credito::linhasDoAno(2026, '40010')[0]['programa_nome'], 'Ação Fictícia da SECTI');
$s = Credito::serie();
checa('anos da série', $s['anos'], [2025, 2026]);
checa('UERJ 2026: só o verificado do sistema', $s['serie'][2026]['40430'], ['acrescimo' => 4500.0, 'reducao' => 0.0, 'decretos' => 1]);
checa('FAPERJ 2026: só entram os anexos verificados', $s['serie'][2026]['40410']['acrescimo'], 510.0);
checa('SECTI 2026: redução', $s['serie'][2026]['40010']['reducao'], 200.0);
checa('unidade fora do sistema não entra', isset($s['serie'][2026]['14010']), false);
checa('grupo folha 2026', $s['grupos'][2026]['folha']['acrescimo'], 3000.0);
checa('grupo repasse 2026 (3350)', $s['grupos'][2026]['repasse']['acrescimo'], 500.0);
checa('cobertura 2026: a republicação não conta duas vezes; 7 decretos, 3 com anexo bom (um fora do sistema)', [$s['cobertura'][2026]['decretos'], $s['cobertura'][2026]['com_anexo']], [7, 3]);
checa('valor declarado soma o do decreto, mesmo sem anexo', $s['cobertura'][2026]['declarado'], 5777.0 + 10.0 + 300.0 + 9.0 + 999.0 + 800.0 + 700.0);
checa('UERJ 2026: o decreto divergente não entra na soma', $s['serie'][2026]['40430']['acrescimo'], 4500.0);

$z = Credito::zoom(2026);
checa('zoom 2026: ordem pela data de publicação e fora do sistema excluído', array_column($z['decretos'], 'numero'), ['2.002', '2.003', '3.003', '5.005', '6.006', '7.007']);
$z2 = array_column($z['decretos'], null, 'numero');
checa('zoom 2026: dois decretos distintos foram publicados no mesmo dia', [$z2['2.002']['data_pub'], $z2['2.003']['data_pub']], ['2026-04-10', '2026-04-10']);
checa('zoom 2026: republicação do mesmo número conta uma vez', count(array_filter($z['decretos'], static fn (array $d): bool => $d['numero'] === '2.002')), 1);
checa('zoom 2026: acréscimos por UO só no decreto bom', [$z2['2.002']['acr'], $z2['2.002']['red']], [
    ['40010' => 0.0, '40410' => 500.0, '40430' => 4500.0, '40440' => null, '40450' => null, '40460' => null, '40610' => null, '40621' => null],
    ['40010' => 200.0, '40410' => 0.0, '40430' => 0.0, '40440' => null, '40450' => null, '40460' => null, '40610' => null, '40621' => null],
]);
checa('zoom 2026: sem valores por UO em divergente e só modalidades', [$z2['5.005']['acr'], $z2['5.005']['red'], $z2['6.006']['acr'], $z2['6.006']['red']], [
    ['40010' => null, '40410' => null, '40430' => null, '40440' => null, '40450' => null, '40460' => null, '40610' => null, '40621' => null],
    ['40010' => null, '40410' => null, '40430' => null, '40440' => null, '40450' => null, '40460' => null, '40610' => null, '40621' => null],
    ['40010' => null, '40410' => null, '40430' => null, '40440' => null, '40450' => null, '40460' => null, '40610' => null, '40621' => null],
    ['40010' => null, '40410' => null, '40430' => null, '40440' => null, '40450' => null, '40460' => null, '40610' => null, '40621' => null],
]);
checa('zoom 2026: inválidos não entram no gráfico nem no acumulado', [$z2['5.005']['acr_total'], $z2['5.005']['acumulado_acr'], $z2['6.006']['acr_total'], $z2['6.006']['acumulado_acr']], [null, null, null, null]);
checa('zoom 2026: valor declarado e status dos anexos inválidos', [$z2['5.005']['declarado'], $z2['5.005']['status'], $z2['6.006']['declarado'], $z2['6.006']['status']], [999.0, 'divergente', 800.0, 'so_modalidades']);
checa('zoom 2026: totais do ano e maior decreto', [$z['acr_ano'], $z['red_ano'], $z['max']], [5010.0, 200.0, 5000.0]);
checa('zoom 2026: acumulado após o segundo decreto do mesmo dia', $z2['2.003']['acumulado_acr'], 5010.0);

$l = Credito::decretos();
checa('lista padrão: os decretos do sistema, inclusive os sem anexo bom', array_column($l, 'numero'), ['6.006', '5.005', '3.003', '2.003', '2.002', '1.001']);
checa('todos os decretos (a republicação aparece como outra linha)', count(Credito::decretos(['todos' => true])), 9);
$st = [];
foreach (Credito::decretos(['todos' => true]) as $d) {
    $st[$d['numero']] = $d['status'];
}
checa('status dos decretos', $st, ['7.007' => 'nao_lido', '6.006' => 'so_modalidades', '5.005' => 'divergente', '4.004' => 'verificado', '3.003' => 'nao_fechou', '2.002' => 'verificado', '2.003' => 'verificado', '1.001' => 'verificado']);
checa('status pelo ato (divergente)', Credito::status('2026-07-10-decreto-5'), 'divergente');
checa('status pelo ato (só modalidades)', Credito::status('2026-08-10-decreto-6'), 'so_modalidades');
checa('acréscimo do divergente não aparece na lista', array_column(array_filter(Credito::decretos(['todos' => true]), fn ($d) => $d['numero'] === '5.005'), 'acr'), [null]);
checa('filtro por unidade', array_column(Credito::decretos(['uo' => '40410']), 'numero'), ['6.006', '5.005', '3.003', '2.003', '2.002']);
checa('filtro por ano', array_column(Credito::decretos(['ano' => '2025']), 'numero'), ['1.001']);
$decretos_2026 = array_column(Credito::decretos(['ano' => '2026']), null, 'numero');
checa('acréscimo do sistema no decreto 2', (float) $decretos_2026['2.002']['acr'], 5000.0);

$linhas = Credito::linhas('2026-04-10-decreto-2');
checa('anexo discriminado: só o sistema', count($linhas), 4);
checa('anexo inteiro', count(Credito::linhas('2026-04-10-decreto-2', true)), 5);
$t = Credito::totais('2026-04-10-decreto-2');
checa('totais do anexo inteiro', [$t['acrescimo'], $t['reducao'], $t['verificado']], [5777.0, 200.0, true]);
checa('anexo não verificado é dito', Credito::totais('2026-05-10-decreto-3')['verificado'], false);
checa('decreto inexistente', Credito::decreto('nao-existe'), null);
checa('decreto existente traz o fundamento', Credito::decreto('2026-04-10-decreto-2')['compensacao_fundamento'], '§ 2º, itens 1, 3, do art. 120 da Lei Estadual nº 287');

$csv = Credito::csv('linhas', new DateTimeImmutable('2026-10-22 10:00:00-03:00'));
checa('CSV de linhas: só unidades do sistema', substr_count($csv, '40430') >= 2 && !str_contains($csv, '14010'), true);
checa('CSV traz a ressalva', str_contains($csv, 'Só anexo VERIFICADO'), true);
$csv_d = Credito::csv('decretos', new DateTimeImmutable('now'));
checa('CSV de decretos: todos', substr_count($csv_d, 'decreto-'), 9);
$csv_registros = array_map('str_getcsv', array_filter(explode("\n", trim($csv_d)), static fn (string $l): bool => !str_starts_with($l, '#')));
$csv_por_ato = array_column(array_slice(array_values($csv_registros), 1), null, 12);
checa('CSV completo: status verificado corresponde ao anexo bom', [$csv_por_ato['2026-04-10-decreto-2'][7], $csv_por_ato['2026-07-10-decreto-5'][7]], ['sim', 'nao']);
checa('célula com fórmula sai neutralizada', Credito::celula('=CMD|x'), "'=CMD|x");
checa('número negativo continua número', Credito::celula('-5.00'), '-5.00');
checa('armadilha: chave numérica de array vira int no PHP; as views convertem com (string) antes de e()', gettype(array_key_first(Credito::UOS)), 'integer');
checa('R$ curto', Credito::brl(1500000000.0, true) . ' | ' . Credito::brl(2300000.0, true) . ' | ' . Credito::brl(1234.5), 'R$ 1,50 bi | R$ 2,3 mi | R$ 1.234,50');

// A conta da divergência: 4 reduções seguidas, sem par de acréscimo, explicam a diferença ao centavo.
$ls = [['sentido' => 'acrescimo', 'valor' => '100.00', 'pagina' => 1], ['sentido' => 'reducao', 'valor' => '100.00', 'pagina' => 1],
       ['sentido' => 'reducao', 'valor' => '30.00', 'pagina' => 2], ['sentido' => 'reducao', 'valor' => '12.50', 'pagina' => 2]];
$e = Credito::explicaDiferenca($ls, -42.50);
checa('explicação: linhas seguidas que somam a diferença', [$e['sentido'], count($e['linhas']), $e['valor']], ['reducao', 2, 42.5]);
checa('explicação: sem diferença, nada a explicar', Credito::explicaDiferenca($ls, 0.0), null);
checa('explicação: diferença que nenhuma sequência explica', Credito::explicaDiferenca($ls, 7.0), null);

$rep = [['sentido' => 'acrescimo', 'programa' => 'P', 'natureza' => '3390', 'fonte' => 'F', 'valor' => '10.00', 'pagina' => 1],
        ['sentido' => 'acrescimo', 'programa' => 'Q', 'natureza' => '3390', 'fonte' => 'F', 'valor' => '5.00', 'pagina' => 1],
        ['sentido' => 'acrescimo', 'programa' => 'P', 'natureza' => '3390', 'fonte' => 'F', 'valor' => '10.00', 'pagina' => 2]];
checa('repetidas: a 2ª ocorrência soma o excesso', array_column(Credito::repetidas($rep, 10.0) ?? [], 'pagina'), [2]);
checa('repetidas: excesso diferente não é explicado', Credito::repetidas($rep, 9.0), null);

$cf = Credito::conferencia('2026-07-10-decreto-5');
checa('conferência: traz o total impresso do anexo', [$cf[0]['impresso_acr'], $cf[0]['impresso_red'], $cf[0]['acrescimo']], [100.0, 100.0, 100.0]);
$cf2 = Credito::conferencia('2026-04-10-decreto-2');
checa('conferência: anexo sem total guardado não quebra', $cf2[0]['impresso_acr'], null);

$sp = Credito::saldoPorUo('2026-04-10-decreto-2');
checa('saldo por órgão: saldo = acréscimo − redução, e o total confere com o decreto', [round(array_sum(array_column($sp, 'saldo')), 2), round(array_sum(array_column($sp, 'acr')) - array_sum(array_column($sp, 'red')), 2)], [5577.0, 5577.0]);
checa('saldo por órgão: ordenado do que mais recebeu ao que mais cedeu', array_column($sp, 'saldo') === (function (array $x): array { rsort($x); return $x; })(array_column($sp, 'saldo')), true);
checa('saldo por órgão: decreto divergente não tem saldo', Credito::saldoPorUo('2026-07-10-decreto-5'), []);

$fs = Credito::fontes(2026, '40430');
checa('fontes: soma por fonte confere com as ações da mesma unidade', [round(array_sum(array_column($fs, 'acr')), 2), round(array_sum(array_column($fs, 'red')), 2)],
      [round(array_sum(array_column(Credito::acoes(2026, '40430'), 'acr')), 2), round(array_sum(array_column(Credito::acoes(2026, '40430'), 'red')), 2)]);

$mp = Credito::mesmoPeriodo('12-31');
checa('mesmo período até 31/12 = série do ano inteiro', round($mp[2026]['acr'], 2), round(array_sum(array_column($s['serie'][2026], 'acrescimo')), 2));
$mp0 = Credito::mesmoPeriodo('01-01');
checa('mesmo período: corte antes de qualquer publicação não traz nada', $mp0, []);

Banco::pdo()->exec("UPDATE credito_linha SET leitura = 'ocr_corrigida' WHERE ato_id = '2026-04-10-decreto-2' AND natureza = '3190' LIMIT 1");
$lo = Credito::leituraPorOcr('2026-04-10-decreto-2');
checa('leitura por OCR: conta linhas, corrigidas e páginas', [$lo['ocr'], $lo['corrigidas'], $lo['paginas']], [1, 1, [1]]);
checa('leitura por OCR: decreto só de texto não tem nada', Credito::leituraPorOcr('2025-03-10-decreto-1')['ocr'], 0);
Banco::pdo()->exec("UPDATE credito_linha SET leitura = 'texto' WHERE ato_id = '2026-04-10-decreto-2'");

echo $falhas === 0 ? "tudo certo\n" : "$falhas FALHA(S)\n";
exit($falhas === 0 ? 0 : 1);

