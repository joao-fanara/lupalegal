<?php
/**
 * Prova do boletim diário do SIGA (RF-CGE-5): regras puras (Boletim::avaliar, sem banco) e geração em MySQL descartável.
 *
 *     DOERJ_PORT=3307 php tests/provar_boletim.php
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Boletim.php';
// Empresas só entra pela constante do critério; a classe inteira não precisa ser carregada para provar a constante (lida do fonte abaixo).

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}

/** Contrato novo de teste. */
function nc(int $codigo, string $cnpj, float $valor, string $proc = 'P1', string $unidade = 'SECRETARIA A', string $data = '2026-12-10', ?string $contratacao = null, array $extra = []): array {
    return $extra + ['codigo' => $codigo, 'contratacao' => $contratacao ?? ('C' . $codigo), 'processo' => $proc, 'unidade' => $unidade,
        'fornecedor' => 'FORNECEDOR ' . substr($cnpj, 0, 2), 'cnpj' => $cnpj, 'data_contratacao' => $data, 'valor_total' => $valor];
}
$A = '11111111000101'; $B = '22222222000102'; $C = '33333333000103';

// --- concentração do dia
$cinco = [nc(1, $A, 6000000), nc(2, $B, 1000000), nc(3, $C, 1000000), nc(4, $B, 1000000), nc(5, $C, 1000000)];   // A: 6 de 10 milhões (60%)
$r = Boletim::avaliar($cinco, []);
checa('concentração: 5 contratos e 60% em um fornecedor dispara', count($r['concentracao']), 1);
checa('concentração: traz a parcela, o valor e o total do dia', [$r['concentracao'][0]['raiz'], $r['concentracao'][0]['parte'], $r['concentracao'][0]['valor'], $r['concentracao'][0]['total_dia']], ['11111111', 60.0, 6000000.0, 10000000.0]);
checa('totais: contagem e valor novo do dia', [$r['novos'], $r['valor_novo'], $r['regras']], [5, 10000000.0, 'boletim-3']);
checa('concentração: com 4 contratos não dispara', count(Boletim::avaliar(array_slice($cinco, 0, 4), [])['concentracao']), 0);
$r49 = Boletim::avaliar([nc(1, $A, 4900000), nc(2, $B, 1275000), nc(3, $C, 1275000), nc(4, $B, 1275000), nc(5, $C, 1275000)], []);
checa('concentração: 49% não dispara', count($r49['concentracao']), 0);
$r50 = Boletim::avaliar([nc(1, $A, 5000000), nc(2, $B, 2000000), nc(3, $C, 1000000), nc(4, $B, 1000000), nc(5, $C, 1000000)], []);
checa('concentração: exatamente 50% dispara', count($r50['concentracao']), 1);
$rPeq = Boletim::avaliar([nc(1, $A, 600000), nc(2, $B, 100000), nc(3, $C, 100000), nc(4, $B, 100000), nc(5, $C, 100000)], []);
checa('concentração: 60% abaixo de R$ 1 milhão não dispara', count($rPeq['concentracao']), 0);

// --- repetição no mesmo dia
$tres2 = [nc(1, $A, 10, 'P1'), nc(2, $A, 10, 'P2'), nc(3, $A, 10, 'P2')];
$r = Boletim::avaliar($tres2, []);
checa('repetição: 3 contratos em 2 processos é sinal', [count($r['repeticao']['sinais']), count($r['repeticao']['mesmo_processo']), $r['repeticao']['sinais'][0]['processos'] ?? 0], [1, 0, 2]);
$r = Boletim::avaliar([nc(1, $A, 10, 'P1'), nc(2, $A, 10, 'P1'), nc(3, $A, 10, 'P1')], []);
checa('repetição: 3 no mesmo processo só é listada, não é sinal', [count($r['repeticao']['sinais']), count($r['repeticao']['mesmo_processo']), Boletim::contarSinais($r)], [0, 1, 0]);
$r = Boletim::avaliar([nc(1, $A, 10, 'P1'), nc(2, $A, 10, 'P2')], []);
checa('repetição: 2 contratos não chegam ao mínimo', [count($r['repeticao']['sinais']), count($r['repeticao']['mesmo_processo'])], [0, 0]);
$r = Boletim::avaliar([nc(1, $A, 10, 'P1', 'SEC A'), nc(2, $A, 10, 'P2', 'SEC B'), nc(3, $A, 10, 'P3', 'SEC A')], []);
checa('repetição: unidades diferentes não somam', count($r['repeticao']['sinais']), 0);
$r = Boletim::avaliar([nc(1, $A, 10, 'P1', 'SEC A', '2026-12-09'), nc(2, $A, 10, 'P2', 'SEC A', '2026-12-10'), nc(3, $A, 10, 'P3', 'SEC A', '2026-12-10')], []);
checa('repetição: datas de contratação diferentes não somam', count($r['repeticao']['sinais']), 0);

// --- preço: a avaliação recebe linhas já filtradas, ignora contratação que não é nova e mostra o que o painel pede
$linhaPreco = ['contratacao' => 'C1', 'id_item' => 77, 'descricao' => 'LUVA', 'qtde' => '100.0000', 'vl_unit' => '50.0000', 'mediana' => '10.0000', 'razao' => '5.00', 'n_compras' => 8, 'excesso' => '4000000.00'];
$r = Boletim::avaliar([nc(1, $A, 10)], [$linhaPreco, ['contratacao' => 'OUTRA'] + $linhaPreco]);
checa('preço: linha de contrato novo entra com descrição, quantidade, valor, mediana, razão e compras; contratação não nova sai',
    [count($r['precos']), $r['precos'][0]['descricao'], $r['precos'][0]['qtde'], $r['precos'][0]['vl_unit'], $r['precos'][0]['mediana'], $r['precos'][0]['razao'], $r['precos'][0]['n_compras']],
    [1, 'LUVA', 100.0, 50.0, 10.0, 5.0, 8]);
checa('itens: contrato sem itens carregados vai para a lista própria, sem concluir nada', Boletim::avaliar([nc(1, $A, 10, 'P1', 'S', '2026-12-10', 'CX', ['itens' => 0]), nc(2, $A, 10, 'P1', 'S', '2026-12-10', 'CY', ['itens' => 1])], [])['sem_itens'], ['CX']);

// --- reaparição não gera sinal; dia vazio
$reap = [nc(9, $A, 99000000), nc(10, $A, 99000000), nc(11, $A, 99000000), nc(12, $A, 99000000), nc(13, $A, 99000000)];
$r = Boletim::avaliar([], [], $reap);
checa('reaparição: listada à parte e sem nenhum sinal', [count($r['reaparicoes']), Boletim::contarSinais($r), $r['novos']], [5, 0, 0]);
$r = Boletim::avaliar([], []);
checa('dia vazio: zero contratos, zero sinais', [$r['novos'], $r['valor_novo'], Boletim::contarSinais($r), $r['sem_itens']], [0, 0.0, 0, []]);

// --- o critério de preço é o do alerta existente (um só texto, na constante de Empresas)
$empresas = (string) file_get_contents(RAIZ . '/app/Empresas.php');
checa('critério: a constante existe e é a mesma usada pela lista de alertas',
    preg_match("/const SIGA_ACIMA_MEDIANA = 'p\.n_compras >= 5 AND p\.razao >= 3 AND p\.excesso >= 1000000 AND p\.suspeita_unidade = 0 AND i\.qtde > 1';/", $empresas) === 1
    && str_contains($empresas, "WHERE ' . self::SIGA_ACIMA_MEDIANA . ' ORDER BY p.excesso DESC LIMIT 50"), true);
if (preg_match("/const SIGA_ACIMA_MEDIANA = '([^']*)';/", $empresas, $m) === 1) {   // só a constante: o resto da classe não é preciso para a geração
    eval('final class Empresas { public const SIGA_ACIMA_MEDIANA = ' . var_export($m[1], true) . '; }');
}

// --- geração em MySQL
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_boletim_teste');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }
$pdo = Banco::pdo();
function sc(int $codigo, string $contratacao, string $cnpj, float $valor, string $proc, string $dataCarga, ?string $primeira, ?string $reapareceu = null, ?string $dataContr = '2026-12-10'): void {
    global $pdo;
    $pdo->prepare('INSERT INTO siga_contrato (codigo,contratacao,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,data_contratacao,valor_total) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$codigo, $contratacao, $proc, preg_replace('/\D/', '', $proc), 'SECRETARIA A', 'FORNECEDOR ' . substr($cnpj, 0, 2), 'fornecedor', $cnpj, $dataContr, $valor]);
    $pdo->prepare('INSERT INTO siga_contrato_visto (codigo, primeira_carga, ultima_carga, reapareceu_em) VALUES (?,?,?,?)')->execute([$codigo, $primeira, $dataCarga, $reapareceu]);
}
function item(string $contratacao, int $idItem, string $desc, float $qtde, float $vl, float $mediana, int $n, float $razao, float $excesso, int $suspeita): void {
    global $pdo;
    $pdo->prepare('INSERT INTO siga_item (contratacao,id_item,descricao,qtde,vl_unit) VALUES (?,?,?,?,?)')->execute([$contratacao, $idItem, $desc, $qtde, $vl]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO siga_item_preco (item_id,contratacao,id_item,ano,vl_unit,mediana,n_compras,razao,excesso,suspeita_unidade) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$id, $contratacao, $idItem, 2026, $vl, $mediana, $n, $razao, $excesso, $suspeita]);
}
$dia = '2026-12-10';
sc(1, 'K1', $A, 6000000, 'SEI-1/1/2026', $dia, $dia);       // novos do dia: 5 contratos, A com 60%
sc(2, 'K2', $B, 1000000, 'SEI-2/2/2026', $dia, $dia);
sc(3, 'K3', $C, 1000000, 'SEI-3/3/2026', $dia, $dia);
sc(4, 'K4', $B, 1000000, 'SEI-2/2/2026', $dia, $dia);
sc(5, 'K5', $C, 1000000, 'SEI-3/3/2026', $dia, $dia);
sc(6, 'K6', $C, 5, 'SEI-6/6/2026', $dia, null);               // já existia quando o boletim começou: nunca é novo
sc(7, 'K7', $A, 5, 'SEI-7/7/2026', $dia, '2026-12-01', $dia); // reaparição de um contrato visto antes: não é novo
sc(8, 'K8', $A, 5, 'SEI-8/8/2026', '2026-12-09', '2026-12-09'); // novo de outro dia
item('K1', 1, 'ITEM QUE ENTRA', 100, 50, 10, 8, 5, 4000000, 0);
item('K1', 2, 'SUSPEITA DE UNIDADE', 100, 50, 10, 8, 5, 4000000, 1);
item('K1', 3, 'QUANTIDADE 1', 1, 5000000, 10, 8, 500000, 4999990, 0);
item('K1', 4, 'POUCAS COMPRAS', 100, 50, 10, 4, 5, 4000000, 0);
item('K1', 5, 'RAZAO BAIXA', 100, 20, 10, 8, 2, 1500000, 0);
item('K8', 6, 'DE OUTRO DIA', 100, 50, 10, 8, 5, 4000000, 0);
$d = Boletim::gerar($dia);
checa('gerar: 5 novos (não entram o já existente, a reaparição nem o novo de outro dia)', [$d['novos'], count($d['reaparicoes']), $d['valor_novo']], [5, 1, 10000000.0]);
checa('gerar: preço só com o critério do alerta existente e só dos contratos novos do dia', array_column($d['precos'], 'descricao'), ['ITEM QUE ENTRA']);
checa('gerar: concentração de A (60%) e contratações sem item carregado na lista própria', [count($d['concentracao']), $d['sem_itens']], [1, ['K2', 'K3', 'K4', 'K5']]);
$lido = Boletim::ler($dia);
checa('gerar: grava um boletim por dia, com a versão das regras', [$lido['regras'], $lido['dados']['novos'], (int) Banco::valor('SELECT COUNT(*) FROM siga_boletim')], ['boletim-3', 5, 1]);
Boletim::gerar($dia);
checa('gerar: de novo no mesmo dia substitui, não duplica', (int) Banco::valor('SELECT COUNT(*) FROM siga_boletim'), 1);

// Falha no meio: o boletim anterior fica intacto.
$antes = (string) Banco::valor('SELECT dados FROM siga_boletim WHERE dia = ?', [$dia]);
$pdo->exec('RENAME TABLE siga_item_preco TO siga_item_preco_fora');
$erro = null;
try { Boletim::gerar($dia); } catch (Throwable $e) { $erro = $e; }
$pdo->exec('RENAME TABLE siga_item_preco_fora TO siga_item_preco');
checa('falha no meio: a exceção sobe e o boletim anterior não muda', [$erro instanceof PDOException, (string) Banco::valor('SELECT dados FROM siga_boletim WHERE dia = ?', [$dia])], [true, $antes]);
// O mesmo, pelo script de linha de comando: sai com código diferente de zero.
// (o script usa config/config.php; aqui só se prova que ele recusa argumento inválido com código 2)
$saida = []; $codigo = 0;
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(RAIZ . '/tools/boletim_siga.php') . ' --dia=2026-13-45 2>&1', $saida, $codigo);
checa('script: data inválida sai com código 2 e não grava', $codigo, 2);

// Dia com carga e sem novos grava "nenhum"; dia sem carga não grava nada.
sc(20, 'K20', $A, 5, 'SEI-20/20/2026', '2026-12-11', null);   // carga de 11/12 sem nenhum contrato novo
$d11 = Boletim::gerar('2026-12-11');
checa('dia com carga e sem novos grava boletim "nenhum"', [$d11['novos'], Boletim::contarSinais($d11), (int) Banco::valor("SELECT COUNT(*) FROM siga_boletim WHERE dia = '2026-12-11'")], [0, 0, 1]);
checa('dia padrão do script é o da última carga; dia sem carga nada grava', [Boletim::diaPadrao(), (int) Banco::valor("SELECT COUNT(*) FROM siga_boletim WHERE dia = '2026-12-12'")], ['2026-12-11', 0]);
checa('escolha do dia: inválido, inexistente e vazio caem no mais recente; válido é respeitado', [Boletim::diaEscolhido('lixo'), Boletim::diaEscolhido('2020-01-01'), Boletim::diaEscolhido(null), Boletim::diaEscolhido($dia)], ['2026-12-11', '2026-12-11', '2026-12-11', $dia]);
checa('histórico: do mais recente ao mais antigo, com novos e sinais', array_map(static fn ($h) => [$h['dia'], $h['novos'], $h['sinais']], Boletim::historico()), [['2026-12-11', 0, 0], [$dia, 5, 2]]);

// --- entrada tardia (RF-CGE-5, boletim-2): o "novo" olha a data de contratação
[$rec, $tar] = Boletim::separarTardios([nc(1, $A, 1, 'P1', 'S', '2026-11-20'), nc(2, $A, 1, 'P1', 'S', '2026-11-19'), nc(3, $A, 1, 'P1', 'S', ''), nc(4, $A, 1, 'P1', 'S', 'lixo'), nc(5, $A, 1, 'P1', 'S', '2026-12-25')], '2026-12-20');
checa('tardio: limite exato de 30 dias é novo, 31 é tardio; data vazia, inválida e futura ficam em novos', [array_column($rec, 'codigo'), array_column($tar, 'codigo')], [[1, 3, 4, 5], [2]]);

$dt = '2026-12-20';
for ($i = 0; $i < 5; $i++) { sc(30 + $i, 'T' . $i, $A, 6000000, 'SEI-T' . $i . '/2013', $dt, $dt, null, '2013-05-05'); }   // 5 contratos de 2013, 3+ processos: dispararia concentração e repetição se fossem novos
sc(40, 'T5', $B, 7, 'SEI-T5/2026', $dt, $dt, null, '2026-11-19');   // 31 dias: tardio
sc(41, 'T6', $B, 7, 'SEI-T6/2026', $dt, $dt, null, '2026-11-20');   // 30 dias: novo
sc(42, 'T7', $B, 7, 'SEI-T7/2026', $dt, $dt, null, null);           // sem data: novo
item('T0', 90, 'TARDIO COM PRECO ALTO', 100, 50, 10, 8, 5, 4000000, 0);
$g = Boletim::gerar($dt);
checa('tardio: só contratos recentes e sem data viram novos; os antigos vão para tardios', [$g['novos'], $g['valor_novo'], $g['tardios']['total'], $g['tardios']['valor'], $g['tardios']['por_ano']], [2, 14.0, 6, 30000007.0, ['2013' => 5, '2026' => 1]]);
checa('tardio não conta sinal: nem concentração, nem repetição, nem preço', [Boletim::contarSinais($g), $g['precos'], count($g['repeticao']['mesmo_processo'])], [0, [], 0]);
checa('tardio: a lista vem pelo maior valor, com data e fornecedor', [$g['tardios']['lista'][0]['valor_total'], $g['tardios']['lista'][0]['data_contratacao'], count($g['tardios']['lista']), end($g['tardios']['lista'])['codigo']], [6000000.0, '2013-05-05', 6, 40]);
checa('tardio: o boletim gravado traz as versões e a lista', [Boletim::ler($dt)['dados']['tardios']['total'], Boletim::ler($dt)['regras']], [6, 'boletim-3']);

// --- cancelado ou rejeitado não conta (boletim-3): foi o caso de 21/12/2026, em que um contrato cancelado completou o mínimo da repetição
[$val, $fora] = Boletim::separarCancelados([nc(1, $A, 5, extra: ['status' => 'Ativo']), nc(2, $A, 7, extra: ['status' => 'Cancelado']), nc(3, $A, 9, extra: ['status' => 'Rejeitado']), nc(4, $A, 1, extra: ['status' => null]), nc(5, $A, 1)]);
checa('cancelado: Cancelado e Rejeitado saem; ativo, nulo e sem status ficam', [array_column($val, 'codigo'), $fora], [[1, 4, 5], ['total' => 2, 'valor' => 16.0, 'codigos' => [2, 3]]]);
$dc = '2026-12-05';
sc(50, 'X0', $A, 95, 'SEI-X0/2026', $dc, $dc, null, '2026-12-04');
sc(51, 'X1', $A, 50, '', $dc, $dc, null, '2026-12-04');
sc(52, 'X2', $A, 50, 'SEI-X2/2026', $dc, $dc, null, '2026-12-04');
item('X1', 91, 'PRECO ALTO EM CONTRATO CANCELADO', 100, 50, 10, 8, 5, 4000000, 0);
$g = Boletim::gerar($dc);
checa('cancelado: com os três válidos, repetição e preço disparam (controle)', [$g['novos'], count($g['repeticao']['sinais']), count($g['precos']), $g['cancelados']['total']], [3, 1, 1, 0]);
$pdo->exec("UPDATE siga_contrato SET status = 'Cancelado' WHERE codigo = 51");
$g = Boletim::gerar($dc);
checa('cancelado: sai da contagem, do valor e das regras, e fica contado à parte', [$g['novos'], $g['valor_novo'], Boletim::contarSinais($g), $g['cancelados']], [2, 145.0, 0, ['total' => 1, 'valor' => 50.0, 'codigos' => [51]]]);
$empresasFonte = (string) file_get_contents(RAIZ . '/app/Empresas.php');
checa('cancelado: o critério é o mesmo de Empresas::sigaValido', str_contains($empresasFonte, "status NOT IN ('" . implode("', '", Boletim::STATUS_FORA) . "')"), true);

// --- dia sem extração nova: ninguém foi marcado na carga do dia; grava o aviso e não avalia regra nenhuma
$pdo->exec("INSERT INTO siga_extracao VALUES ('CONTRATOS', '2026-12-20', 10, '2026-12-21 09:21:00')");
checa('dia padrão: o da última carga dos contratos, mesmo sem ninguém marcado nela (zip parado)', Boletim::diaPadrao(), '2026-12-21');
$s = Boletim::gerar('2026-12-21');
checa('sem extração nova: grava o aviso com a data da última extração e nada avaliado', [$s['sem_extracao_nova'], $s['extracao'], $s['novos'], $s['tardios']['total'], $s['reaparicoes'], Boletim::contarSinais($s), $s['regras']], [true, '2026-12-20', 0, 0, [], 0, 'boletim-3']);
checa('sem extração nova: o histórico marca o dia; os outros não', array_map(static fn ($h) => [$h['dia'], $h['sem_extracao_nova']], array_slice(Boletim::historico(), 0, 3)), [['2026-12-21', true], [$dt, false], ['2026-12-11', false]]);

exit($falhas ? 1 : 0);
