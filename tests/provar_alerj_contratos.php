<?php
/**
 * Prova do cruzamento dos contratos da ALERJ (RF-ACT-4): AlerjContratos::lista, filtros e porRaiz, em MySQL descartável.
 * Só dados fictícios (nomes e CNPJs inventados): o repositório é público.
 *
 *     DOERJ_PORT=3307 php tests/provar_alerj_contratos.php
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/AlerjContratos.php';

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_alerj_contratos_teste');
$pdo = Banco::pdo();

// Sem a migração 078 a tela não quebra: lista vazia, base "não carregada".
$sem = AlerjContratos::lista();
checa('sem a tabela: lista vazia e base não carregada, sem exceção', [$sem['linhas'], $sem['resumo']['carregada'], AlerjContratos::porRaiz('90000001'), AlerjContratos::carga()], [[], false, [], null]);

foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { $pdo->exec(file_get_contents($arquivo)); }
checa('tabela vazia: base não carregada', AlerjContratos::lista()['resumo']['carregada'], false);

$A = '90000001000129'; $B = '90000002000173'; $C = '90000003000118';
function ac(string $numero, string $cnpj, string $nome, float $valor, string $objeto, string $modalidade, string $visto): void {
    global $pdo;
    $pdo->prepare('INSERT INTO alerj_contrato (numero,cnpj,contratado,valor,objeto,modalidade,situacao,tipo,visto_primeiro,visto_ultimo) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$numero, $cnpj, $nome, $valor, $objeto, $modalidade, 'Em Vigor', 'Despesa', '2026-12-01', $visto]);
}
ac('01/2025', $A, 'EMPRESA MODELO ALFA', 1000, 'Objeto A1', 'Pregão', '2026-12-18');
ac('02/2025', $A, 'EMPRESA MODELO ALFA', 5000, 'Objeto A2', 'Dispensa', '2026-12-18');
ac('03/2025', $B, 'EMPRESA MODELO BETA', 300, 'Objeto B1', 'Pregão', '2026-12-18');
ac('04/2024', $C, 'EMPRESA MODELO GAMA', 200000, 'Objeto C1', 'Pregão', '2026-12-01');      // saiu da lista na última carga
$pdo->prepare('INSERT INTO empresa_receita (raiz,razao_social,natureza,edicao) VALUES (?,?,?,?)')->execute(['90000001', 'EMPRESA MODELO ALFA DA RECEITA LTDA', '2062', '2026-12']);
$ct = $pdo->prepare('INSERT INTO siga_contrato (codigo,contratacao,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,data_contratacao,valor_total,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
$ct->execute([1, 'K1', 'SEI-1/1/2026', '1', 'SECRETARIA TESTE UM', 'EMPRESA MODELO ALFA', 'x', $A, '2026-03-01', 7000, null]);
$ct->execute([2, 'K2', 'SEI-2/2/2026', '2', 'SECRETARIA TESTE DOIS', 'EMPRESA MODELO ALFA', 'x', $A, '2026-03-02', 9000, 'Cancelado']);   // cancelado não conta
$ct->execute([3, 'K3', 'SEI-3/3/2026', '3', 'SECRETARIA TESTE UM', 'EMPRESA MODELO GAMA', 'x', $C, '2026-03-02', 4000, 'Rejeitado']);   // rejeitado não conta
$pdo->prepare("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,fim) VALUES ('CEIS','J',?,'EMPRESA MODELO ALFA','x','Multa','2020-05-01','2099-01-01')")->execute([$A]);
$pdo->prepare("INSERT INTO empresa_vinculo (raiz_a,raiz_b,tipo,edicao) VALUES ('90000002','90000009','socio','2026-12'), ('90000002','90000009','endereco','2026-12'), ('90000001','90000002','sociedade','2026-12')")->execute();
$pdo->prepare("REPLACE INTO siga_extracao VALUES ('ALERJ-CONTRATOS','2026-12-18',6,'2026-12-18 03:00:00')")->execute();

$d = AlerjContratos::lista();
$por = array_column($d['linhas'], null, 'raiz');
checa('lista: uma linha por raiz, em ordem do valor (C, A, B)', array_column($d['linhas'], 'raiz'), ['90000003', '90000001', '90000002']);
checa('A: nome da Receita, 2 contratos, R$ 6 mil, 2 vigentes, modalidades e objetos',
    [$por['90000001']['nome'], $por['90000001']['contratos'], $por['90000001']['valor'], $por['90000001']['vigentes'], $por['90000001']['modalidades'], $por['90000001']['objetos']],
    ['EMPRESA MODELO ALFA DA RECEITA LTDA', 2, 6000.0, 2, ['Dispensa', 'Pregão'], ['Objeto A2', 'Objeto A1']]);
checa('B: sem Receita usa o nome do contratado', $por['90000002']['nome'], 'EMPRESA MODELO BETA');
checa('A: contrato cancelado no SIGA não conta (1 contrato, R$ 7 mil)', [$por['90000001']['n_siga'], $por['90000001']['valor_siga']], [1, 7000.0]);
checa('C: contrato rejeitado no SIGA não conta', [$por['90000003']['n_siga'], $por['90000003']['valor_siga']], [0, 0.0]);
checa('A: 1 sanção, vigente; B e C sem sanção', [$por['90000001']['n_sancoes'], $por['90000001']['sancao_vigente'], $por['90000002']['n_sancoes'], $por['90000003']['n_sancoes']], [1, true, 0, 0]);
checa('vínculos: o par A-B conta para os dois, B-9 uma vez só apesar dos dois tipos', [$por['90000001']['vinculos'], $por['90000002']['vinculos'], $por['90000003']['vinculos']], [1, 2, 0]);
checa('nível: sem o score em cache fica nulo e não dispara cálculo', array_column($d['linhas'], 'nivel'), [null, null, null]);
$n = AlerjContratos::lista('todos', ['itens' => [['raiz' => '90000001', 'nivel' => 'medio'], ['raiz' => '90000002', 'nivel' => 'baixo']]]);
checa('nível: vem do score por empresa quando ele é dado', array_column($n['linhas'], 'nivel', 'raiz'), ['90000003' => null, '90000001' => 'medio', '90000002' => 'baixo']);
checa('resumo: 3 raízes, 4 contratos, R$ 206.300, 1 com SIGA (R$ 7 mil), 1 com sanção, 2 com vínculo, carga, 3 descartados (6 lidos - 3 gravados vigentes)',
    $d['resumo'], ['raizes' => 3, 'contratos' => 4, 'valor' => 206300.0, 'com_siga' => 1, 'valor_siga' => 7000.0, 'com_sancao' => 1, 'com_vinculo' => 2,
        'carga' => '2026-12-18', 'carregada' => true, 'descartados' => 3]);
checa('filtro executivo: só A', array_column(AlerjContratos::lista('executivo')['linhas'], 'raiz'), ['90000001']);
checa('filtro sancao: só A', array_column(AlerjContratos::lista('sancao')['linhas'], 'raiz'), ['90000001']);
checa('filtro vinculo: A e B', array_column(AlerjContratos::lista('vinculo')['linhas'], 'raiz'), ['90000001', '90000002']);
checa('filtro fora: só C (nenhum contrato visto na última carga)', array_column(AlerjContratos::lista('fora')['linhas'], 'raiz'), ['90000003']);
checa('filtro desconhecido vale "todos"; o resumo não muda com o filtro', [count(AlerjContratos::lista('xyz')['linhas']), AlerjContratos::lista('fora')['resumo']['raizes']], [3, 3]);

$p = AlerjContratos::porRaiz('90000003');
checa('porRaiz: contrato fora da última carga vem marcado não vigente', [array_column($p, 'numero'), array_column($p, 'vigente')], [['04/2024'], [false]]);
$p = AlerjContratos::porRaiz('90000001');
checa('porRaiz: vigentes primeiro, por valor (5 mil antes de 1 mil)', [array_column($p, 'numero'), array_column($p, 'vigente')], [['02/2025', '01/2025'], [true, true]]);
$pdo->exec("UPDATE alerj_contrato SET visto_ultimo = '2026-12-01' WHERE numero = '02/2025'");
$p = AlerjContratos::porRaiz('90000001');
checa('porRaiz: o vigente vem antes mesmo com valor menor', array_column($p, 'numero'), ['01/2025', '02/2025']);
checa('porRaiz: raiz sem contrato ou malformada devolve vazio', [AlerjContratos::porRaiz('90000009'), AlerjContratos::porRaiz("9000' OR 1=1")], [[], []]);
checa('aviso: o texto da especificação com a data da carga', AlerjContratos::aviso('2026-12-18'),
    'Contratos em vigor publicados pela ALERJ, lidos em 18/12/2026. A ALERJ é o Poder Legislativo: contratar com ela não é indício e não entra no score. A página da ALERJ não traz data de início nem de fim; por isso não dá para saber se um contrato foi assinado durante uma sanção.');
exit($falhas ? 1 : 0);
