<?php
/**
 * Prova do cruzamento das emendas da ALERJ (RF-EMD-3): Emendas::lista, filtros e porRaiz, em MySQL descartável.
 * Só dados fictícios (nomes e CNPJs inventados): o repositório é público.
 *
 *     DOERJ_PORT=3307 php tests/provar_emendas.php
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/Emendas.php';

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_emendas_teste');
$pdo = Banco::pdo();

// Sem a migração 075 a tela não quebra: lista vazia, base "não carregada".
$sem = Emendas::lista();
checa('sem a tabela: lista vazia e base não carregada, sem exceção', [$sem['linhas'], $sem['resumo']['carregada'], Emendas::porRaiz('90000001')], [[], false, []]);

foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { $pdo->exec(file_get_contents($arquivo)); }
checa('tabela vazia: base não carregada', Emendas::lista()['resumo']['carregada'], false);

$A = '90000001000129'; $B = '90000002000173'; $C = '90000003000118'; $D = '90000004000162'; $E = '90000005000107';
function em(string $id, int $ano, int $num, string $autor, float $valor, ?string $cnpj, string $mod, string $cat, string $orgao, ?float $pago, string $benef): void {
    global $pdo;
    $pdo->prepare('INSERT INTO alerj_emenda (identificador,ano,numero,autor,valor,orgao,objeto,beneficiario,cnpj,modalidade,categoria,dotacao,empenhado,liquidado,pago) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$id, $ano, $num, $autor, $valor, $orgao, 'Objeto de teste', $benef, $cnpj, $mod, $cat, $pago === null ? null : $valor, $pago, $pago, $pago]);
}
em('T1', 2026, 1, 'DEPUTADA TESTE ALFA', 100000, $A, '5 - OSC', 'Impedida', 'SECRETARIA TESTE UM', 1000, 'ASSOCIACAO MODELO A');
em('T2', 2025, 7, 'DEPUTADO TESTE GAMA', 50000, $A, '5 - OSC', 'Revisada', 'SECRETARIA TESTE DOIS', null, 'ASSOCIACAO MODELO A');
em('T3', 2026, 2, 'DEPUTADA TESTE ALFA', 30000, $B, '3 - Finalidade Definida', 'Revisada', 'SECRETARIA TESTE UM', 30000, 'ASSOCIACAO MODELO B');
em('T4', 2026, 3, 'DEPUTADA TESTE ALFA', 900000, $C, '3 - Finalidade Definida', '', 'SECRETARIA TESTE UM', 0, 'PREFEITURA FICTICIA C');
em('T5', 2026, 4, 'DEPUTADA TESTE ALFA', 800000, $D, '3 - Finalidade Definida', '', 'SECRETARIA TESTE UM', 0, 'ENTIDADE MODELO D');
em('T6', 2026, 5, 'DEPUTADO TESTE GAMA', 20000, $E, '3 - Finalidade Definida', 'Revisada', 'SECRETARIA TESTE DOIS', 5, 'EMPRESA MODELO E');
em('T7', 2026, 6, 'DEPUTADO TESTE GAMA', 10000, null, '1 - Execucao Direta', '', 'SECRETARIA TESTE DOIS', 0, 'SEM CNPJ');
$rec = $pdo->prepare('INSERT INTO empresa_receita (raiz,razao_social,natureza,edicao) VALUES (?,?,?,?)');
$rec->execute(['90000002', 'ASSOCIACAO MODELO B DA RECEITA', '3999', '2026-12']);
$rec->execute(['90000003', 'MUNICIPIO FICTICIO C', '1031', '2026-12']);
$rec->execute(['90000005', 'EMPRESA MODELO E LTDA', '2062', '2026-12']);
$ct = $pdo->prepare('INSERT INTO siga_contrato (codigo,contratacao,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,data_contratacao,valor_total,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
$ct->execute([1, 'K1', 'SEI-1/1/2026', '1', 'SECRETARIA TESTE UM', 'ASSOCIACAO MODELO B', 'x', $B, '2026-03-01', 5000, null]);
$ct->execute([2, 'K2', 'SEI-2/2/2026', '2', 'SECRETARIA TESTE DOIS', 'ASSOCIACAO MODELO B', 'x', $B, '2026-03-02', 7000, 'Cancelado']);   // cancelado não conta
$ct->execute([3, 'K3', 'SEI-3/3/2026', '3', 'SECRETARIA TESTE UM', 'PREFEITURA FICTICIA C', 'x', $C, '2026-03-02', 9000000, null]);         // ente público: fora da lista
$pdo->prepare("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,fim) VALUES ('CEIS','J',?,'EMPRESA MODELO E LTDA','x','Multa','2020-05-01','2021-05-01')")->execute([$E]);
$pdo->prepare("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,cpf_mascarado,nome,nome_normalizado,categoria,inicio) VALUES ('CEIS','F',NULL,'***123456**','PESSOA FISICA TESTE','x','Multa','2024-01-01')")->execute([]);
$pdo->prepare("REPLACE INTO siga_extracao VALUES ('ALERJ-EMENDAS','2026-12-10',7,'2026-12-11 03:00:00')")->execute();

$d = Emendas::lista();
$por = array_column($d['linhas'], null, 'raiz');
checa('lista: só entidade privada (A sem Receita e OSC, B associação, E empresa); ente público e modalidade 3 sem Receita ficam fora',
    array_column($d['linhas'], 'raiz'), ['90000001', '90000002', '90000005']);
checa('lista: ordem pelo valor das emendas', array_column($d['linhas'], 'raiz'), ['90000001', '90000002', '90000005']);
checa('A: OSC sem Receita marcada, nome do beneficiário, 2 emendas, R$ 150 mil, pago só do que tem execução, 1 impedida, 2 autores, 2 órgãos',
    [$por['90000001']['sem_receita'], $por['90000001']['nome'], $por['90000001']['emendas'], $por['90000001']['valor'], $por['90000001']['pago'], $por['90000001']['impedidas'], $por['90000001']['autores'], $por['90000001']['orgaos']],
    [true, 'ASSOCIACAO MODELO A', 2, 150000.0, 1000.0, 1, ['DEPUTADA TESTE ALFA', 'DEPUTADO TESTE GAMA'], ['SECRETARIA TESTE DOIS', 'SECRETARIA TESTE UM']]);
checa('B: nome da Receita, natureza, sem marca de "sem cadastro", contrato cancelado não conta (1 contrato, R$ 5 mil, 1 unidade)',
    [$por['90000002']['nome'], $por['90000002']['natureza'], $por['90000002']['sem_receita'], $por['90000002']['n_contratos'], $por['90000002']['valor_contratos'], $por['90000002']['unidades']],
    ['ASSOCIACAO MODELO B DA RECEITA', '3999', false, 1, 5000.0, ['SECRETARIA TESTE UM']]);
checa('E: sanção federal PJ de qualquer vigência com a fonte e a data; pessoa física não conta', [$por['90000005']['sancao'], $por['90000001']['sancao']], [['fonte' => 'CGU', 'data' => '2020-05-01'], null]);
checa('resumo: 3 entidades, 4 emendas... só as das entidades listadas, 1 com contrato, 1 com sanção, 1 sem Receita, data da carga',
    $d['resumo'], ['entidades' => 3, 'emendas' => 4, 'valor' => 200000.0, 'com_contrato' => 1, 'com_sancao' => 1, 'sem_receita' => 1, 'carga' => '2026-12-10', 'carregada' => true]);
checa('filtro contrato: só B', array_column(Emendas::lista('contrato')['linhas'], 'raiz'), ['90000002']);
checa('filtro sancao: só E', array_column(Emendas::lista('sancao')['linhas'], 'raiz'), ['90000005']);
checa('filtro impedida: só A', array_column(Emendas::lista('impedida')['linhas'], 'raiz'), ['90000001']);
checa('filtro desconhecido vale "todos"; o resumo não muda com o filtro', [count(Emendas::lista('xyz')['linhas']), Emendas::lista('sancao')['resumo']['entidades']], [3, 3]);
checa('limite corta depois do filtro e da ordem', array_column(Emendas::lista('todos', 1)['linhas'], 'raiz'), ['90000001']);

$p = Emendas::porRaiz('90000001');
checa('porRaiz: mais recentes primeiro (2026 antes de 2025), execução nula preservada', [array_column($p, 'identificador'), $p[1]['pago']], [['T1', 'T2'], null]);
checa('porRaiz: raiz sem emenda ou malformada devolve vazio', [Emendas::porRaiz('90000009'), Emendas::porRaiz("9000' OR 1=1")], [[], []]);
checa('aviso: o texto da especificação com a data da carga', Emendas::aviso('2026-12-10'),
    "Dados das emendas impositivas publicados pela ALERJ em 10/12/2026. O valor pago é da emenda, não prova o repasse à entidade. Emenda 'Impedida' tem impedimento técnico, não indica irregularidade. Receber emenda não é indício.");
exit($falhas ? 1 : 0);
