<?php
/**
 * Prova do CADIM da ALERJ em Sancionados (RF-CAD-4): cruzamento com o SIGA, alcance pelo tipo, contrato durante a sanção,
 * tabela ausente sem quebrar e o filtro "sanção" das Emendas. MySQL descartável, só dados fictícios (repositório público).
 *
 *     DOERJ_PORT=3307 php tests/provar_sancionados.php
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/Emendas.php';
require RAIZ . '/app/Sancionados.php';

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_sancionados_teste');
$pdo = Banco::pdo();

// Alcance pelo tipo e vigência: lógica pura.
checa('alcance: inidoneidade e proibição alcançam o Estado; suspensão, advertência e multa não',
    array_map([Sancionados::class, 'cadimAlcanca'], ['Declaração de Inidoneidade', 'PROIBIÇÃO DE CONTRATAR', 'Suspensão temporária', 'Advertência', 'Multa']),
    [true, true, false, false, false]);
checa('vigente: fim >= hoje; sem fim vale a situação',
    [Sancionados::cadimVigente('2999-01-01', 'Encerrada'), Sancionados::cadimVigente(date('Y-m-d'), null), Sancionados::cadimVigente('2020-01-01', 'Vigente'),
        Sancionados::cadimVigente(null, 'Vigente'), Sancionados::cadimVigente('', 'vigente'), Sancionados::cadimVigente(null, 'Encerrada'), Sancionados::cadimVigente(null, null)],
    [true, true, false, true, true, false, false]);
checa('posterior: assinatura depois do início e dentro do fim; sem fim vale a situação; contrato antes do início ou depois do fim não',
    [Sancionados::cadimPosterior('2025-03-01', '2024-01-01', '2999-01-01', 'Vigente'), Sancionados::cadimPosterior('2023-01-01', '2024-01-01', '2999-01-01', 'Vigente'),
        Sancionados::cadimPosterior('2023-01-01', '2021-01-01', '2022-01-01', 'Encerrada'), Sancionados::cadimPosterior('2025-01-01', '2024-06-01', null, 'Vigente'),
        Sancionados::cadimPosterior('2025-01-01', '2024-06-01', null, 'Encerrada'), Sancionados::cadimPosterior('2025-01-01', null, '2999-01-01', 'Vigente')],
    [true, false, false, true, false, false]);

// A data civil deve ser válida; ausência de fim é diferente de fim malformado.
checa('federal: datas inválidas, invertidas e fora do calendário não viram vigência',
    [Sancionados::periodoContrato('2026-01-01', '2024-01-01', '31/12/2024'),
        Sancionados::periodoContrato('2026-01-01', '2024-99-99', '2028-01-01'),
        Sancionados::periodoContrato('2023-02-29', '2023-01-01', null),
        Sancionados::periodoContrato('2026-01-01', '2025-01-01', '2024-12-31')],
    ['indefinido', 'indefinido', 'indefinido', 'indefinido']);
checa('federal: limites inclusivos, antes/depois e fim ausente continuam iguais',
    [Sancionados::periodoContrato('2024-02-29', '2024-02-29', '2024-03-01'),
        Sancionados::periodoContrato('2024-03-01', '2024-02-29', '2024-03-01'),
        Sancionados::periodoContrato('2024-03-02', '2024-02-29', '2024-03-01'),
        Sancionados::periodoContrato('2024-02-28', '2024-02-29', '2024-03-01'),
        Sancionados::periodoContrato('2025-01-01', '2024-02-29', null)],
    ['durante', 'durante', 'depois', 'antes', 'durante']);

// Sem a migração 077 (e sem as outras tabelas) nada quebra.
checa('sem a tabela: lista vazia, base não carregada, ficha vazia, carga nula, sem exceção',
    [Sancionados::cadim()['linhas'], Sancionados::cadim()['resumo']['carregada'], Sancionados::cadimPorRaiz('90000001'), Sancionados::cadimCarga()],
    [[], false, [], null]);

foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { $pdo->exec(file_get_contents($arquivo)); }
checa('tabela vazia: base não carregada', Sancionados::cadim()['resumo']['carregada'], false);

$A = '90000001000129'; $B = '90000002000173'; $C = '90000003000118'; $D = '90000004000162'; $E = '90000005000107'; $F = '90000006000151';
$sc = $pdo->prepare('INSERT INTO alerj_sancao (id_alerj,cnpj,nome,tipo,situacao,processo,inicio,fim) VALUES (?,?,?,?,?,?,?,?)');
$sc->execute([1, $A, 'EMPRESA MODELO A', 'Declaração de Inidoneidade', 'Vigente', 'P1/2024', '2024-01-01', '2999-01-01']);
$sc->execute([2, $A, 'EMPRESA MODELO A', 'Advertência', 'Encerrada', 'P2/2019', '2019-01-01', '2019-02-01']);
$sc->execute([3, $B, 'EMPRESA MODELO B', 'Suspensão temporária', 'Vigente', 'P3/2024', '2024-01-01', '2999-01-01']);
$sc->execute([4, $C, 'EMPRESA MODELO C', 'Declaração de Inidoneidade', 'Encerrada', 'P4/2021', '2021-01-01', '2022-01-01']);
$sc->execute([5, $D, 'EMPRESA MODELO D', 'Proibição de contratar', 'Vigente', 'P5/2024', '2024-01-01', '2999-01-01']);   // sem contrato no SIGA
$sc->execute([6, $E, 'EMPRESA MODELO E', 'Proibição de contratar', 'Vigente', 'P6/2024', '2024-06-01', null]);
$sc->execute([7, $F, 'EMPRESA MODELO F', 'Proibição de contratar', 'Encerrada', 'P7/2020', '2020-01-01', null]);
$pdo->exec("REPLACE INTO siga_extracao VALUES ('ALERJ-CADIM','2026-12-18',12,'2026-12-18 03:00:00')");

$ct = $pdo->prepare('INSERT INTO siga_contrato (codigo,contratacao,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,data_contratacao,valor_total,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
$ct->execute([1, 'K1', 'SEI-1/1/2023', '1', 'SECRETARIA TESTE UM', 'EMPRESA MODELO A', 'x', $A, '2023-06-01', 1000, null]);       // antes da sanção
$ct->execute([2, 'K2', 'SEI-2/2/2025', '2', 'SECRETARIA TESTE DOIS', 'EMPRESA MODELO A', 'x', $A, '2025-03-01', 2000, null]);   // durante
$ct->execute([3, 'K3', 'SEI-3/3/2025', '3', 'SECRETARIA TESTE UM', 'EMPRESA MODELO A', 'x', $A, '2025-04-01', 9000, 'Cancelado']); // cancelado: fora
$ct->execute([4, 'K4', 'SEI-4/4/2025', '4', 'SECRETARIA TESTE UM', 'EMPRESA MODELO B', 'x', $B, '2025-03-01', 500, null]);       // suspensão: não alcança
$ct->execute([5, 'K5', 'SEI-5/5/2021', '5', 'SECRETARIA TESTE UM', 'EMPRESA MODELO C', 'x', $C, '2021-06-01', 300, null]);       // dentro da vigência já encerrada
$ct->execute([6, 'K6', 'SEI-6/6/2023', '6', 'SECRETARIA TESTE UM', 'EMPRESA MODELO C', 'x', $C, '2023-06-01', 100, null]);       // depois do fim
$ct->execute([7, 'K7', 'SEI-7/7/2025', '7', 'SECRETARIA TESTE DOIS', 'EMPRESA MODELO E', 'x', $E, '2025-01-01', 700, null]);     // sem fim, situação Vigente
$ct->execute([8, 'K8', 'SEI-8/8/2021', '8', 'SECRETARIA TESTE UM', 'EMPRESA MODELO F', 'x', $F, '2021-01-01', 50, null]);        // sem fim, Encerrada

$d = Sancionados::cadim();
$por = array_column($d['linhas'], null, 'raiz');
checa('D (sanção sem contrato no SIGA) fica fora; uma linha por CNPJ', array_key_exists('90000004', $por), false);
checa('lista: A (R$ 3 mil), E (700), B (500), C (400), F (50)', array_column($d['linhas'], 'raiz'), ['90000001', '90000005', '90000002', '90000003', '90000006']);
checa('A: contrato cancelado não conta (2 contratos, R$ 3.000, 2 órgãos), alcança, posterior em 1 contrato; as duas sanções, a que alcança primeiro',
    [$por['90000001']['n_contratos'], $por['90000001']['valor'], count($por['90000001']['orgaos']), $por['90000001']['alcanca'], $por['90000001']['posterior'], $por['90000001']['depois'],
        array_column($por['90000001']['sancoes'], 'tipo')],
    [2, 3000.0, 2, true, true, 1, ['Declaração de Inidoneidade', 'Advertência']]);
checa('B: suspensão não alcança o Estado e não é posterior', [$por['90000002']['alcanca'], $por['90000002']['posterior']], [false, false]);
checa('C: inidoneidade já encerrada, contrato dentro da vigência é posterior (1), o de depois do fim não', [$por['90000003']['alcanca'], $por['90000003']['posterior'], $por['90000003']['depois']], [true, true, 1]);
checa('E: sem fim e situação Vigente: posterior', [$por['90000005']['posterior'], $por['90000005']['sancoes'][0]['vigente']], [true, true]);
checa('F: sem fim e situação Encerrada: alcança mas não é posterior', [$por['90000006']['alcanca'], $por['90000006']['posterior']], [true, false]);
checa('resumo: 5 empresas, 4 alcançam (A, C, E, F), 3 posteriores (A, C, E), R$ 4.650 contratados, 7 registros no CADIM, data da carga',
    $d['resumo'], ['empresas' => 5, 'alcancam' => 4, 'posteriores' => 3, 'valor' => 4650.0, 'cadim_pj' => 7, 'carga' => '2026-12-18', 'carregada' => true]);
checa('filtro alcanca: A, E, C, F (sem B)', array_column(Sancionados::cadim('alcanca')['linhas'], 'raiz'), ['90000001', '90000005', '90000003', '90000006']);
checa('filtro posterior: A, E, C', array_column(Sancionados::cadim('posterior')['linhas'], 'raiz'), ['90000001', '90000005', '90000003']);
checa('o resumo não muda com o filtro; limite corta depois do filtro', [Sancionados::cadim('posterior')['resumo']['empresas'], array_column(Sancionados::cadim('todos', 1)['linhas'], 'raiz')], [5, ['90000001']]);
checa('a lista federal não muda: sem sancao_federal, vazia', Sancionados::lista()['linhas'], []);
// Lista federal (CEIS/CNEP): só traz sanção vigente, então o contrato que merece verificação é o assinado durante ela.
$sf = $pdo->prepare("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,fim,orgao,uf,esfera,processo) VALUES ('CEIS','J',?,'EMPRESA MODELO','x',?,?,?,'ORGAO TESTE',?,?,?)");
$sf->execute([$A, 'Impedimento/proibição de contratar', '2024-01-01', '2999-01-01', 'RJ', 'Estadual', 'F1']);   // K1 antes, K2 durante
$sf->execute([$B, 'Suspensão', '2024-01-01', '2999-01-01', 'SP', 'Municipal', 'F2']);                          // outro ente: não alcança
$sf->execute([$C, 'Declaração de Inidoneidade', '2021-01-01', '2022-01-01', 'RJ', 'Estadual', 'F3']);          // encerrada: fora da lista
$sf->execute([$E, 'Declaração de Inidoneidade', '2025-01-01', null, 'SP', 'Municipal', 'F4']);                 // sem fim; K7 assinado no dia do início
$sf->execute([$F, 'Declaração de Inidoneidade', '2024-01-01', '2999-01-01', 'SP', 'Municipal', 'F5']);         // só contrato anterior
$fd = Sancionados::lista();
$pf = array_column($fd['linhas'], null, 'raiz');
checa('federal: A tem 1 contrato antes e 1 durante; E, assinado no dia do início, é durante; F só antes; B não alcança; C encerrada fora',
    [$pf['90000001']['periodos'], $pf['90000005']['periodos'], $pf['90000006']['periodos'], $pf['90000002']['alcanca'], isset($pf['90000003'])],
    [['antes' => 1, 'durante' => 1], ['durante' => 1], ['antes' => 1], false, false]);
checa('federal: resumo e filtro posterior trazem quem tem contrato durante a sanção (A e E)',
    [$fd['resumo']['posteriores'], array_column(Sancionados::lista('posterior')['linhas'], 'raiz')], [2, ['90000001', '90000005']]);
$pdo->exec('DELETE FROM sancao_federal');

// Dois registros de origens diferentes com processo e início iguais não são o mesmo registro.
// O JOIN multiplica cada sanção pelos contratos, mas não deve multiplicar o valor contratado.
$scf = $pdo->prepare("INSERT INTO sancao_federal (cadastro,codigo,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,fim,orgao,uf,esfera,processo) VALUES (?,?,'J',?,'EMPRESA MODELO','x',?,'2024-01-01','2999-01-01','ORGAO TESTE',?,?,'XYZ-1')");
$semAlcance = ['CEIS', 'XYZ-C1', $A, 'Suspensão', 'SP', 'Municipal'];
$comAlcance = ['CNEP', 'XYZ-C2', $A, 'Declaração de Inidoneidade', 'RJ', 'Estadual'];
foreach ([[$semAlcance, $comAlcance], [$comAlcance, $semAlcance]] as $ordem) {
    foreach ($ordem as $dados) { $scf->execute($dados); }
    $federal = Sancionados::lista();
    $linha = $federal['linhas'][0];
    checa('federal: registros CEIS/CNEP distintos, alcance preservado e contratos sem dupla soma, qualquer ordem',
        [count($linha['sancoes']), $linha['alcanca'], $linha['posterior'], $linha['n_contratos'], $linha['valor'], $federal['resumo']['posteriores']],
        [2, true, true, 2, 3000.0, 1]);
    $pdo->exec('DELETE FROM sancao_federal');
}


$p = Sancionados::cadimPorRaiz('90000001');
checa('porRaiz: da mais recente à mais antiga, com vigente e alcanca', [array_column($p, 'id_alerj'), array_column($p, 'vigente'), array_column($p, 'alcanca')], [[1, 2], [true, false], [true, false]]);
checa('porRaiz: raiz sem registro ou malformada devolve vazio', [Sancionados::cadimPorRaiz('90000009'), Sancionados::cadimPorRaiz("9000' OR 1=1")], [[], []]);
checa('aviso: o texto da especificação com a data da carga', Sancionados::cadimAviso('2026-12-18'),
    'Sanções do Cadastro de Inadimplentes da ALERJ, publicado no portal de transparência da Assembleia, lido em 18/12/2026. Só pessoa jurídica: a página da ALERJ também traz pessoas físicas, que o Lupa não guarda. Suspensão vale para o órgão que puniu; inidoneidade e proibição de contratar alcançam o Estado. No score: inidoneidade e proibição vigentes contam como sanção vigente; as demais, como sanção anterior. Suspensão aplicada pela ALERJ não impede contrato com o Executivo.');

// Emendas: o filtro e a coluna "sanção" passam a considerar o CADIM; sem a tabela da 077 a lista de emendas segue.
$pdo->prepare('INSERT INTO alerj_emenda (identificador,ano,numero,autor,valor,orgao,objeto,beneficiario,cnpj,modalidade,categoria) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
    ->execute(['T1', 2026, 1, 'DEPUTADA TESTE ALFA', 100000, 'SECRETARIA TESTE UM', 'Objeto', 'ASSOCIACAO MODELO D', $D, '5 - OSC', 'Revisada']);
$pdo->prepare('INSERT INTO alerj_emenda (identificador,ano,numero,autor,valor,orgao,objeto,beneficiario,cnpj,modalidade,categoria) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
    ->execute(['T2', 2026, 2, 'DEPUTADA TESTE ALFA', 20000, 'SECRETARIA TESTE UM', 'Objeto', 'ASSOCIACAO MODELO G', '90000007000196', '5 - OSC', 'Revisada']);
$em = Emendas::lista('sancao');
checa('Emendas: filtro sanção traz a entidade só com sanção do CADIM, com a fonte e a data de início; a outra fica fora',
    [array_column($em['linhas'], 'raiz'), $em['linhas'][0]['sancao'] ?? null, $em['resumo']['com_sancao']], [['90000004'], ['fonte' => 'CADIM (ALERJ)', 'data' => '2024-01-01'], 1]);
$pdo->exec('DROP TABLE alerj_sancao');
checa('Emendas sem a tabela do CADIM: a lista segue, sem sanção', [count(Emendas::lista()['linhas']), Emendas::lista('sancao')['linhas']], [2, []]);
checa('Sancionados::cadim sem a tabela (depois de existir) volta vazio', Sancionados::cadim()['resumo']['carregada'], false);
checa('RF-CAD-7: sem a tabela do CADIM, sancoesDe, o selo e o score seguem sem o CADIM e sem exceção',
    [Empresas::sancoesDe('90000001'), isset(Empresas::raizesSancionadas()['90000001']), is_array(Empresas::riscos()['itens'])], [[], false, true]);
exit($falhas ? 1 : 0);
