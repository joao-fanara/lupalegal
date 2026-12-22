<?php
/** MySQL descartável; nunca usa config/config.php ou banco de produção. */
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
require RAIZ . '/app/Mapa.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/TomadasContas.php';
$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_contratacoes_teste', false);
banco_teste_publicar($adm, 'doerj_contratacoes_teste', $cfg['nome']);
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }
Banco::pdo()->beginTransaction();
function ato(string $id, string $pub, string $entidade = 'secti'): void {
    Banco::pdo()->prepare('INSERT INTO atos (id,data_pub,entidade_sistema) VALUES (?,?,?)')->execute([$id,$pub,$entidade]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id,'Texto fictício']);
}
function inst(string $id, string $numero, ?string $proc, ?string $fim, string $nome, int $rescisao = 0): void {
    Banco::pdo()->prepare('INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,fim,como,rescisao) VALUES (?,0,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$id,'contrato',$numero,$nome,'SECTI e Empresa Fictícia','Objeto <script>alert(1)</script>','R$ 10,00',$proc,$fim,'datas explícitas',$rescisao]);
}
ato('original','2024-01-01'); inst('original','1/2024','SEI-260001/000001/2024','2026-12-31','Contrato nº 001/2024');
ato('aditivo','2026-01-01'); inst('aditivo','1/2024','SEI260001/000001/2024','2027-12-31','1º Termo Aditivo ao Contrato nº 001/2024');
ato('reajuste','2026-02-01'); inst('reajuste','1/2024','SEI-260001/000001/2024',null,'2º Termo Aditivo ao Contrato nº 001/2024');
ato('outro-numero','2026-02-02'); inst('outro-numero','2/2026','SEI-260001/000001/2024',null,'Contrato nº 002/2026');
ato('sem-processo-a','2026-02-02'); inst('sem-processo-a','3/2026',null,'2026-11-01','Contrato nº 003/2026');
ato('sem-processo-b','2026-02-03'); inst('sem-processo-b','3/2026',null,'2026-12-01','Contrato nº 003/2026');
ato('rescisao','2026-03-01'); inst('rescisao','4/2026','SEI-260001/000004/2026','2027-01-01','Rescisão do Contrato nº 4/2026',1);
ato('vinculada','2026-02-01','uerj'); inst('vinculada','1/2026','SEI-260007/000001/2026','2026-12-01','Contrato nº 1/2026');
$hoje = new DateTimeImmutable('2026-10-23');
$f = Contratacoes::filtros(['recorte'=>'secti','ano'=>'2027']);
$r = Contratacoes::contratos($f, $hoje);
checa('contratos distintos no mesmo SEI e sem processo não se confundem', $r['total'], 5);
$primeiro = array_values(array_filter($r['itens'], fn($x) => $x['numero'] === '1/2024'))[0];
checa('original e aditivos juntos', count($primeiro['historico']), 3);
checa('último instrumento preservado', $primeiro['ultimo']['ato_id'], 'reajuste');
checa('vigência anterior mantém fonte própria', $primeiro['vigencia']['ato_id'], 'aditivo');
checa('sem vigência aparece', $r['resumo']['sem_prazo'], 1);
checa('rescisão não conta como fim futuro', $r['resumo']['rescindido'], 1);
checa('gráfico ignora rescisão e usa vigência conhecida', array_sum($r['meses']), 1);
checa('sistema inclui vinculada', Contratacoes::contratos(Contratacoes::filtros(['recorte'=>'sistema']),$hoje)['total'], 6);
checa('busca objeto e filtros', Contratacoes::contratos(Contratacoes::filtros(['q'=>'fictícia','situacao'=>'sem_prazo']),$hoje)['total'], 1);
checa('filtros malformados voltam ao padrão (governo)', Contratacoes::filtros(['recorte'=>['uerj'],'ano'=>'2026 OR 1','pagina'=>-1])['recorte'], 'governo');
checa('seção SECTI: padrão é o sistema e governo/pasta não valem', [Contratacoes::filtros([],true)['recorte'], Contratacoes::filtros(['recorte'=>'governo'],true)['recorte'], Contratacoes::filtros(['recorte'=>'pasta:secretaria-de-estado-de-saude'],true)['recorte'], Contratacoes::filtros(['recorte'=>'uerj'],true)['recorte']], ['sistema','sistema','sistema','uerj']);
checa('genérico aceita governo, pasta e entidade; pasta inválida volta ao governo', [Contratacoes::filtros(['recorte'=>'governo'])['recorte'], Contratacoes::filtros(['recorte'=>'pasta:secretaria-de-estado-de-saude'])['recorte'], Contratacoes::filtros(['recorte'=>'uerj'])['recorte'], Contratacoes::filtros(['recorte'=>'pasta:x; DROP'])['recorte']], ['governo','pasta:secretaria-de-estado-de-saude','uerj','governo']);
checa('fase inválida removida', Contratacoes::filtros(['fase'=>'<script>'])['fase'], '');
checa('busca por processo SEI completo com barras', Contratacoes::contratos(Contratacoes::filtros(['q'=>'SEI-260001/000001/2024']),$hoje)['total'], 2);
checa('busca por número de contrato com barra', Contratacoes::contratos(Contratacoes::filtros(['q'=>'2/2026']),$hoje)['total'], 1);

function evento(string $id, string $pub, string $fase, ?string $proc): void {
    ato($id,$pub);
    Banco::pdo()->prepare('INSERT INTO licitacao_publicacao (ato_id,fase,modalidade,numero,processo,objeto,trecho) VALUES (?,?,?,?,?,?,?)')
        ->execute([$id,$fase,'pregao','1/2026',$proc,'Papel fictício <img src=x onerror=alert(1)>','Trecho fictício']);
}
evento('edital','2026-01-01','abertura','SEI-260001/000010/2026');
evento('homologacao','2026-03-01','homologacao','SEI260001/000010/2026');
evento('dispensa','2026-04-01','dispensa',null);
evento('outro-sem-processo','2026-04-01','resultado',null);
evento('passado','2025-04-01','abertura','SEI-260001/000009/2025');
$r = Contratacoes::licitacoes(Contratacoes::filtros(['ano'=>2026]));
checa('publicações e processos têm contagens distintas', [$r['total'],$r['resumo']['publicacoes']], [3,4]);
checa('sem processo são publicações independentes', $r['resumo']['sem_processo'], 2);
checa('publicações mensais reconciliam', array_sum($r['meses']), 4);
checa('busca de licitação por SEI com barras', Contratacoes::licitacoes(Contratacoes::filtros(['ano'=>2026,'q'=>'SEI-260001/000010/2026']))['total'], 1);
$r = Contratacoes::licitacoes(Contratacoes::filtros(['ano'=>2026,'fase'=>'abertura']));
checa('fase encontra processo com evento anterior', $r['total'], 1);
checa('histórico preservado ao filtrar fase', count($r['itens'][0]['eventos']), 2);
checa('gráfico conta publicações filtradas', array_sum($r['meses']), 1);
checa('ano antigo selecionável', Contratacoes::licitacoes(Contratacoes::filtros(['ano'=>2025]))['total'], 1);
for ($i=0;$i<22;$i++) { evento('pagina-'.$i,'2026-05-01','resultado','SEI-260001/'.str_pad((string)(100+$i),6,'0',STR_PAD_LEFT).'/2026'); }
$r = Contratacoes::licitacoes(Contratacoes::filtros(['ano'=>2026,'pagina'=>2]));
checa('paginação usa conjunto completo', [$r['total'], count($r['itens'])], [25,5]);

// Empresas (migrações 035 e 036). ALFA tem CNPJ no extrato original e chega ao mesmo CNPJ pela razão social
// nos aditivos; BETA não tem CNPJ e tem HTML no nome.
function empresa(string $ato, string $fonte, string $nome, string $nn, ?string $cnpj): void {
    Banco::pdo()->prepare('INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES (?,?,0,?,?,?,?,?)')
        ->execute([$ato,$fonte,$fonte === 'instrumento' ? 'contratada' : 'adjudicataria',$nome,$nn,$cnpj,$cnpj ? 'texto' : null]);
}
empresa('original','instrumento','ALFA LTDA','alfa ltda','29962016000167');
empresa('aditivo','instrumento','Alfa Ltda.','alfa ltda',null);
empresa('reajuste','instrumento','ALFA LTDA','alfa ltda',null);
empresa('vinculada','instrumento','ALFA LTDA','alfa ltda','29962016000167');
empresa('outro-numero','instrumento','BETA <b>X</b> SA','beta b x b sa',null);
empresa('homologacao','licitacao','ALFA LTDA','alfa ltda',null);
Banco::pdo()->prepare("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,razao_receita,situacao,uf,criterio,candidatos,edicao) VALUES ('alfa ltda','29962016000167','ALFA LTDA','Ativa','RJ','única',1,'2026-10')")->execute();
checa('mandato de governador eleito em 2018 (posse em 1º de janeiro)', Empresas::mandatoGovernador(2018), ['2019-01-01', '2022-12-31']);
checa('mandato de governador eleito em 2022 vai até a posse do sucessor (EC 111/2021)', Empresas::mandatoGovernador(2022), ['2023-01-01', '2027-01-05']);
checa('mandato de governador eleito em 2026 começa em 6 de janeiro (EC 111/2021)', Empresas::mandatoGovernador(2026), ['2027-01-06', '2031-01-05']);
$r = Empresas::lista(Empresas::filtros(['recorte'=>'secti']), $hoje);
checa('empresas do recorte SECTI', $r['total'], 2);
$alfa = $r['itens'][0];
checa('original e aditivos de ALFA contam como um contrato', [$alfa['nome'], $alfa['n_contratos']], ['ALFA LTDA', 1]);
checa('CNPJ do texto e da razão social juntam a mesma empresa', [$alfa['cnpj'], $alfa['origem'], $alfa['n_licitacoes']], ['29962016000167','texto',1]);
checa('vinculada entra no recorte do sistema', Empresas::lista(Empresas::filtros(['recorte'=>'sistema']),$hoje)['itens'][0]['n_contratos'], 2);
checa('filtro sem CNPJ', array_column(Empresas::lista(Empresas::filtros(['cnpj'=>'sem']),$hoje)['itens'],'nome'), ['BETA <b>X</b> SA']);
checa('busca por CNPJ formatado', Empresas::lista(Empresas::filtros(['q'=>'29.962.016/0001']),$hoje)['total'], 1);
checa('filtro só licitação', Empresas::lista(Empresas::filtros(['relacao'=>'licitacao']),$hoje)['total'], 1);
checa('filtro de ano', Empresas::lista(Empresas::filtros(['ano'=>'2024']),$hoje)['total'], 1);
checa('filtros malformados voltam ao padrão', Empresas::filtros(['recorte'=>['x'],'ano'=>'1 OR 1','cnpj'=>'<x>'])['cnpj'].Empresas::filtros(['ano'=>'1 OR 1'])['ano'], '0');
$ficha = Empresas::ficha('29962016000167', $hoje);
checa('ficha junta publicações de todas as entidades', [count($ficha['eventos']), count($ficha['gantt']), count($ficha['entidades'])], [5, 2, 2]);
checa('ficha mostra dado da Receita', $ficha['receita']['edicao'] ?? null, '2026-10');
checa('ficha pelo nome, sem CNPJ', Empresas::ficha('n-beta-b-x-b-sa', $hoje)['nome'] ?? null, 'BETA <b>X</b> SA');
checa('chave inválida não consulta', [Empresas::ficha('n-<script>', $hoje), Empresas::ficha('123', $hoje), Empresas::ficha('n-alfa-ltda', $hoje)], [null, null, null]);
// Outra pasta do governo: sem entidade_sistema, identificada pelo orgao_slug.
Banco::pdo()->prepare("INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug) VALUES ('saude','2026-03-01',NULL,'SECRETARIA DE ESTADO DE SAÚDE','secretaria-de-estado-de-saude')")->execute();
Banco::pdo()->prepare("INSERT INTO ato_corpo (ato_id,texto) VALUES ('saude','Texto fictício')")->execute();
inst('saude','9/2026','SEI-080001/000009/2026','2027-03-01','Contrato nº 9/2026');
empresa('saude','instrumento','GAMA LTDA','gama ltda','39726824000189');
checa('recorte secti continua só na SECTI', Empresas::lista(Empresas::filtros(['recorte'=>'secti']),$hoje)['total'], 2);
checa('padrão genérico é o governo; na seção SECTI, o sistema', [Empresas::filtros([])['recorte'], Empresas::filtros([],true)['recorte']], ['governo','sistema']);
$g = Empresas::lista(Empresas::filtros(['recorte'=>'governo']),$hoje);
checa('todo o governo inclui a outra pasta', [$g['total'], in_array('GAMA LTDA', array_column($g['itens'],'nome'), true)], [3, true]);
checa('filtro por pasta', array_column(Empresas::lista(Empresas::filtros(['recorte'=>'pasta:secretaria-de-estado-de-saude']),$hoje)['itens'],'nome'), ['GAMA LTDA']);
checa('pasta inválida volta ao governo', Empresas::filtros(['recorte'=>'pasta:x; DROP'])['recorte'], 'governo');
checa('lista de pastas para o filtro', array_column(Empresas::pastas(),'slug'), ['secretaria-de-estado-de-saude']);
checa('sigla e nome da pasta', [Empresas::sigla('secretaria-de-estado-de-saude'), Empresas::sigla('uerj'), Empresas::rotuloOrgao('secretaria-de-estado-de-saude')],
    ['SES', 'UERJ', 'SECRETARIA DE ESTADO DE SAÚDE']);
$gama = Empresas::ficha('39726824000189', $hoje);
checa('ficha de empresa de outra pasta', [count($gama['contratos']), array_keys($gama['entidades'])], [1, ['secretaria-de-estado-de-saude']]);
// Contratos no governo inteiro e por pasta (04/12/2026): leitura em lotes, resumo por contrato e histórico só da página.
$gov = Contratacoes::contratos(Contratacoes::filtros(['recorte'=>'governo','ano'=>'2027']),$hoje);
checa('contratos: governo = SECTI e vinculadas mais a outra pasta', [$gov['total'], Contratacoes::contratos(Contratacoes::filtros(['recorte'=>'sistema','ano'=>'2027']),$hoje)['total']], [7, 6]);
$pasta = Contratacoes::contratos(Contratacoes::filtros(['recorte'=>'pasta:secretaria-de-estado-de-saude']),$hoje);
checa('contratos: pasta traz só o seu contrato, com o nome da pasta', [$pasta['total'], $pasta['itens'][0]['numero'], Empresas::rotuloOrgao($pasta['itens'][0]['entidade'])], [1, '9/2026', 'SECRETARIA DE ESTADO DE SAÚDE']);
checa('contratos: busca no governo acha o da pasta pelo texto', Contratacoes::contratos(Contratacoes::filtros(['recorte'=>'governo','q'=>'9/2026']),$hoje)['total'], 1);
$resumoDe = static fn(array $itens): array => array_map(static fn($i) => [$i['chave'],$i['situacao'],$i['fim'],$i['ultimo']['ato_id'],count($i['historico'])], $itens);
$velho = Contratacoes::agruparContratos(Banco::todos('SELECT i.*,a.data_pub,a.entidade_sistema FROM contratacao_instrumento i JOIN atos a ON a.id=i.ato_id WHERE a.entidade_sistema IS NOT NULL AND a.data_pub <= :h',['h'=>$hoje->format('Y-m-d')]),$hoje);
$novo = Contratacoes::contratos(Contratacoes::filtros(['recorte'=>'sistema']),$hoje);
checa('contratos: o resumo por lotes dá o mesmo que agruparContratos (chave, situação, fim, último, histórico, ordem)', $resumoDe($novo['itens']), $resumoDe($velho));
Contratacoes::$lote = 2;
$emLotes = Contratacoes::contratos(Contratacoes::filtros(['recorte'=>'governo','ano'=>'2027']),$hoje);
Contratacoes::$lote = 5000;
checa('contratos: ler em lotes de 2 linhas não muda o resultado', [$resumoDe($emLotes['itens']), $emLotes['resumo'], $emLotes['meses']], [$resumoDe($gov['itens']), $gov['resumo'], $gov['meses']]);
// A9 (17/12/2026): ata de registro de preço com vários fornecedores na mesma chave = um contrato por fornecedor.
$ataIns = static function (string $id, string $num, ?string $fim, string $nome, ?string $cnpj, string $pub): void {
    Banco::pdo()->prepare("INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug) VALUES (?,?,NULL,'PASTA DE TESTE','pasta-teste-ata')")->execute([$id,$pub]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id,'Texto fictício']);
    inst($id,$num,'SEI-990001/000001/2026',$fim,'Instrumento ' . $id);
    if ($nome !== '') { empresa($id,'instrumento',$nome,strtolower($nome),$cnpj); }
};
$ataIns('ata-a','7/2026','2027-02-01','Empresa A','11111111000191','2026-01-01');
$ataIns('ata-b','7/2026','2027-06-01','Empresa B','22222222000191','2026-01-02');
$ataIns('ata-adit','7/2026','2027-09-01','','','2026-03-01');   // aditivo sem fornecedor: entra nos dois
$ataIns('uni-a','8/2026','2027-02-01','Empresa A','11111111000191','2026-01-03');
$ataIns('uni-adit','8/2026','2027-09-01','','','2026-03-02');
$ataIns('uni-b','9/2026',null,'Empresa B','22222222000191','2026-01-04');
$ataIns('uni-b-adit','9/2026',null,'Empresa B','22222222000191','2026-02-04');   // dois instrumentos do mesmo fornecedor: um contrato só
$fAta = Contratacoes::filtros(['recorte'=>'pasta:pasta-teste-ata','ano'=>'2027']);
$ataDe = static fn(array $r): array => array_map(static fn($i) => [$i['numero'], $i['chave'] !== '' && str_contains($i['chave'],'#') ? substr($i['chave'],strrpos($i['chave'],'#')) : '-', array_column($i['historico'],'ato_id')], $r['itens']);
$ata = Contratacoes::contratos($fAta,$hoje);
$esperado = [['7/2026','#11111111',['ata-adit','ata-a']],['7/2026','#22222222',['ata-adit','ata-b']],['8/2026','-',['uni-adit','uni-a']],['9/2026','-',['uni-b-adit','uni-b']]];
$ordenar = static function (array $x): array { usort($x, static fn($a,$b) => [$a[0],$a[1]] <=> [$b[0],$b[1]]); return $x; };
checa('contratos A9: ata com 2 fornecedores = 2 itens, aditivo anônimo nos dois; 1 fornecedor + aditivo anônimo = 1 item', $ordenar($ataDe($ata)), $esperado);
checa('contratos A9: o total e o resumo contam um por fornecedor', [$ata['total'], array_sum($ata['resumo'])], [4, 4]);
$partes = static function (array $r): array { $o = []; foreach ($r['itens'] as $i) { foreach ($i['historico'] as $h) { if ($h['ato_id'] === 'ata-a' || $h['ato_id'] === 'ata-b') { $o[$i['numero'] . $h['ato_id']] = $i['ultimo']['ato_id'] . '/' . $i['fim']; } } } ksort($o); return $o; };
checa('contratos A9: vigência pelo maior ato do grupo (o aditivo anônimo, nos dois)', $partes($ata), ['7/2026ata-a' => 'ata-adit/2027-09-01', '7/2026ata-b' => 'ata-adit/2027-09-01']);
Contratacoes::$lote = 2;
$ataLotes = Contratacoes::contratos($fAta,$hoje);
Contratacoes::$lote = 1;
$ataLote1 = Contratacoes::contratos($fAta,$hoje);
Contratacoes::$lote = 5000;
checa('contratos A9: lotes de 2 e de 1 linha dão o mesmo resultado', [$ordenar($ataDe($ataLotes)), $ataLotes['resumo']], [$esperado, $ata['resumo']]);
checa('contratos A9: lote de 1 linha idem', [$ordenar($ataDe($ataLote1)), $ataLote1['resumo']], [$esperado, $ata['resumo']]);
Banco::pdo()->exec("DELETE FROM contratacao_empresa WHERE ato_id LIKE 'ata-%' OR ato_id LIKE 'uni-%'");
Banco::pdo()->exec("DELETE FROM contratacao_instrumento WHERE ato_id LIKE 'ata-%' OR ato_id LIKE 'uni-%'");
Banco::pdo()->exec("DELETE FROM ato_corpo WHERE ato_id LIKE 'ata-%' OR ato_id LIKE 'uni-%'");
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'ata-%' OR id LIKE 'uni-%'");
checa('opções de órgão: genérico tem governo e a pasta; a seção SECTI só o sistema', [array_keys(Contratacoes::opcoesRecorte(false)['Outras pastas do governo']), array_keys(Contratacoes::opcoesRecorte(true)), isset(Contratacoes::opcoesRecorte(true)['SECTI e vinculadas']['governo'])], [['pasta:secretaria-de-estado-de-saude'], ['SECTI e vinculadas'], false]);
checa('licitações: o governo mostra o nome da pasta (órgão fora da SECTI)', Contratacoes::licitacoes(Contratacoes::filtros(['recorte'=>'governo','ano'=>2026]))['total'] >= Contratacoes::licitacoes(Contratacoes::filtros(['recorte'=>'sistema','ano'=>2026]))['total'], true);
// Fase 5: cadastro na Receita e vínculo entre ALFA (29962016) e GAMA (39726824), que contratam com órgãos diferentes.
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao) VALUES ('29962016','2023-06-01','Ativa','RJ','2026-10'),('39726824','2010-01-01','Baixada','SP','2026-10')");
Banco::pdo()->exec("INSERT INTO empresa_vinculo (raiz_a,raiz_b,tipo,edicao) VALUES ('29962016','39726824','socio','2026-10'),('29962016','39726824','telefone','2026-10')");
$alfa5 = Empresas::ficha('29962016000167', $hoje);
checa('vínculo aparece dos dois lados, com tipos e sem dado pessoal', [count($alfa5['vinculos']), $alfa5['vinculos'][0]['nome'], $alfa5['vinculos'][0]['tipos'], $alfa5['vinculos'][0]['forte']],
    [1, 'GAMA LTDA', ['socio', 'telefone'], true]);
checa('alertas de ALFA: recém-aberta e sócio em comum', array_column($alfa5['alertas'], 'tipo'), ['recente', 'socio']);
checa('alertas de GAMA: situação irregular e sócio em comum', array_column(Empresas::ficha('39726824000189', $hoje)['alertas'], 'tipo'), ['situacao', 'socio']);
checa('raízes com vínculo para o selo da lista', array_map('strval', array_keys(Empresas::raizesComVinculo())), ['29962016', '39726824']);
checa('empresa sem CNPJ não consulta vínculo', Empresas::ficha('n-beta-b-x-b-sa', $hoje)['vinculos'], []);
Banco::pdo()->exec("INSERT INTO empresa_vinculo_detalhe (raiz_a,raiz_b,tipo,detalhe) VALUES ('29962016','39726824','socio','FULANA DE TAL (CPF ***123456**): Sócio-Administrador em 29962016; Sócio em 39726824')");
$vi = Empresas::vinculosInterno([]);
checa('interno: par com detalhe e órgãos em comum', [$vi['total'], $vi['itens'][0]['detalhes'][0]['tipo'], $vi['itens'][0]['comuns']], [1, 'socio', []]);
checa('interno: busca pelo nome do sócio', Empresas::vinculosInterno(['q'=>'fulana'])['total'], 1);
checa('interno: filtro de mesmo órgão e de tipo', [Empresas::vinculosInterno(['orgao'=>'1'])['total'], Empresas::vinculosInterno(['tipo'=>'email'])['total']], [0, 0]);
checa('interno: CSV leva o detalhe', str_contains(Empresas::vinculosInternoCsv($vi), 'FULANA DE TAL'), true);
checa('público não carrega o detalhe', str_contains(json_encode(Empresas::ficha('29962016000167', $hoje), JSON_UNESCAPED_UNICODE), 'FULANA'), false);
// Relatório para a corregedoria (área restrita).
$g = Empresas::relatorio(['modo'=>'grupo','cnpj'=>'29.962.016/0001-67'], $hoje);
checa('relatório por grupo junta a empresa ligada, com o detalhe', [array_column($g['fichas'],'nome'), count($g['vinculos']), $g['vinculos'][0]['detalhes'][0]['detalhe'] ?? null],
    [['ALFA LTDA','GAMA LTDA'], 1, 'FULANA DE TAL (CPF ***123456**): Sócio-Administrador em ALFA LTDA; Sócio em GAMA LTDA']);
checa('relatório por grupo resume órgãos', array_keys($g['orgaos']), ['secti','uerj','secretaria-de-estado-de-saude']);
checa('relatório por lista de CNPJs', array_column(Empresas::relatorio(['modo'=>'lista','cnpjs'=>"39.726.824/0001-89\n99999999"], $hoje)['fichas'],'nome'), ['GAMA LTDA']);
checa('relatório por órgão pega situação irregular', array_column(Empresas::relatorio(['modo'=>'orgao','orgao'=>'pasta:secretaria-de-estado-de-saude'], $hoje)['fichas'],'nome'), ['GAMA LTDA']);
checa('relatório por órgão sem vínculo interno nem alerta fica vazio', Empresas::relatorio(['modo'=>'orgao','orgao'=>'uerj'], $hoje)['fichas'], []);
checa('relatório sem pedido ou com entrada inválida', [Empresas::relatorio([], $hoje), Empresas::relatorio(['modo'=>'orgao','orgao'=>"x' OR 1"], $hoje), Empresas::relatorio(['modo'=>'grupo','cnpj'=>'abc'], $hoje)], [null, null, null]);
// Corregedoria: troca de nome e possível sucessão.
checa('nomes parecidos e diferentes', [Empresas::nomesParecidos('ALFA LTDA', 'Alfa Ltda.'), Empresas::nomesParecidos('Alfa Comércio de Papéis Ltda', 'ALFA PAPEIS EIRELI'),
    Empresas::nomesParecidos('ALFA COMERCIO LTDA', 'OMEGA SERVICOS LTDA')], [true, true, false]);
$tn = Empresas::trocaDeNome(['ALFA LTDA'=>['2024-01-01','2025-01-01'], 'Alfa Ltda.'=>['2024-03-01','2024-04-01'], 'OMEGA SOLUCOES LTDA'=>['2025-06-01','2026-01-01']], 'OMEGA SOLUCOES LTDA');
checa('troca de nome no Diário em ordem de data', [array_column($tn['diario'],'nome'), $tn['diario'][0]['ultima'], $tn['receita']], [['ALFA LTDA','OMEGA SOLUCOES LTDA'], '2025-01-01', null]);
checa('razão social de hoje diferente do último nome do Diário', Empresas::trocaDeNome(['ALFA LTDA'=>['2024-01-01','2025-01-01']], 'ZETA OBRAS LTDA'), ['diario'=>[], 'receita'=>'ZETA OBRAS LTDA']);
checa('sem troca de nome', Empresas::trocaDeNome(['ALFA LTDA'=>['2024-01-01','2025-01-01'], 'Alfa Ltda'=>['2025-01-01','2025-02-01']], 'ALFA LTDA'), null);
$velha = ['nome'=>'VELHA OBRAS LTDA','primeira'=>'2020-01-01','ultima'=>'2023-05-01','abertura'=>'2015-01-01','situacao'=>'Baixada','data_situacao'=>'2023-08-01','cnae'=>'4120400'];
$nova = ['nome'=>'NOVA CONSTRUCOES LTDA','primeira'=>'2023-09-01','ultima'=>'2026-01-01','abertura'=>'2023-07-10','situacao'=>'Ativa','data_situacao'=>null,'cnae'=>'4120400'];
$su = Empresas::sucessao($nova, $velha, ['socio']);
checa('possível sucessão: antiga para, nova começa, mesmo sócio e ramo', [$su['antecessora'] ?? null, $su['sucessora'] ?? null, count($su['motivos'] ?? [])],
    ['VELHA OBRAS LTDA', 'NOVA CONSTRUCOES LTDA', 5]);
checa('sem sucessão quando as duas convivem', Empresas::sucessao(['primeira'=>'2019-01-01'] + $nova, $velha, ['socio']), null);
checa('sem sucessão só por telefone', Empresas::sucessao($nova, $velha, ['telefone']), null);
checa('sem sucessão quando a nova some antes da antiga', Empresas::sucessao(['ultima'=>'2023-04-01'] + $nova, $velha, ['endereco']), null);
Banco::pdo()->exec("UPDATE empresa_receita SET razao_social='OMEGA DIGITAL LTDA' WHERE raiz='29962016'");
$fa = Empresas::ficha('29962016000167', $hoje);
checa('ficha: razão social de hoje diferente vira troca de nome e selo', [$fa['troca_nome']['receita'] ?? null, $fa['alertas'][0]['tipo']], ['OMEGA DIGITAL LTDA', 'nome']);
$rn = Empresas::relatorio(['modo'=>'nome','nome'=>'omega digital'], $hoje);
checa('relatório pelo nome da denúncia acha pela razão social de hoje e traz o grupo', [array_column($rn['fichas'],'nome'), $rn['resumo']['trocas']], [['ALFA LTDA','GAMA LTDA'], 1]);
checa('relatório pelo nome curto demais', Empresas::relatorio(['modo'=>'nome','nome'=>'ab'], $hoje), null);
checa('painel interno filtra possível sucessão', Empresas::vinculosInterno(['sucessao'=>'1'])['total'], 0);
Banco::pdo()->exec("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,razao_receita,criterio,candidatos,origem,edicao) VALUES ('beta b x b sa','11444777000161','BETA X SA','única (nome limpo)',1,'aproximada','2026-10')");
$beta = array_values(array_filter(Empresas::lista(Empresas::filtros(['recorte'=>'secti']),$hoje)['itens'], fn($x) => $x['nome'] === 'BETA <b>X</b> SA'))[0];
checa('CNPJ aproximado aparece com a origem marcada', [$beta['cnpj'], $beta['origem'], Empresas::ORIGENS['aproximada']],
    ['11444777000161', 'aproximada', 'CNPJ provável, por nome aproximado na base da Receita: confira']);
// 'confirmada' (aproximada com prova do SIGA ou do texto) conta no score como 'razao'; 'aproximada' fica de fora.
$totalAprox = Empresas::riscos()['total'];
Banco::pdo()->exec("UPDATE empresa_cnpj_razao SET origem = 'confirmada', criterio = 'mesmo processo no SIGA: SEI-1/2/2025' WHERE nome_normalizado = 'beta b x b sa'");
$beta = array_values(array_filter(Empresas::lista(Empresas::filtros(['recorte'=>'secti']),$hoje)['itens'], fn($x) => $x['nome'] === 'BETA <b>X</b> SA'))[0];
checa('CNPJ confirmado aparece com a origem e o rótulo próprios', [$beta['cnpj'], $beta['origem'], Empresas::ORIGENS['confirmada']],
    ['11444777000161', 'confirmada', 'CNPJ por nome aproximado, confirmado por outra fonte (SIGA ou texto da matéria)']);
checa('score: confirmada entra (uma empresa a mais) e aproximada fica fora', Empresas::riscos()['total'] - $totalAprox, 1);
Banco::pdo()->exec("UPDATE empresa_cnpj_razao SET origem = 'aproximada' WHERE nome_normalizado = 'beta b x b sa'");
checa('score: voltando a aproximada, sai de novo', Empresas::riscos()['total'], $totalAprox);
// SIGA: sanções e CNPJ pelo Portal de Compras.
checa('tipo e vigência da sanção', [Empresas::tipoSancao('Lei Federal Nº 8.666/93, art. 87, Inc. III. (Suspensão)'),
    Empresas::sancaoVigente(['status'=>'Decorrido','fim'=>'2099-01-01']), Empresas::sancaoVigente(['status'=>'Multado','fim'=>null])], ['Suspensão', true, false]);
Banco::pdo()->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES "
    . "('39726824000189','GAMA LTDA','Lei 10.520/02, art. 7º. (Impedimento)','SEI-1/2/2025','2025-05-01','2025-05-01','2099-12-31','Inexecução','SES - SAÚDE','Vigente')");
$gs = Empresas::ficha('39726824000189', $hoje);
checa('ficha mostra sanção vigente como primeiro alerta', [count($gs['sancoes']), $gs['alertas'][0]['tipo'], $gs['alertas'][0]['texto']],
    [1, 'sancao', 'Sanção vigente, Estado (SIGA): Impedimento até 31/12/2099']);
checa('selo de sanção na lista', array_map('strval', array_keys(Empresas::raizesSancionadas())), ['39726824']);
$velhaS = $velha + ['sancoes' => ['Suspensão em 01/06/2023 (SES)']];
checa('sucessão: sanção da antiga vem primeiro entre os motivos', Empresas::sucessao($nova, $velhaS, ['socio'])['motivos'][0],
    'a antiga foi sancionada no Estado: Suspensão em 01/06/2023 (SES)');
Banco::pdo()->exec("INSERT INTO empresa_cnpj_razao (nome_normalizado,cnpj,razao_receita,criterio,candidatos,origem,edicao) VALUES ('delta ltda','11222333000181','DELTA LTDA','mesmo processo no SIGA',1,'siga','2026-11-25')");
checa('origem SIGA tem rótulo', Empresas::ORIGENS['siga'], 'CNPJ do Portal de Compras do Estado (SIGA), pelo mesmo processo ou nome');
// CNPJ publicado que é de outro titular (migração 039): a empresa não se junta a ele, e as duas fichas avisam.
ato('padaria','2026-04-02'); inst('padaria','8/2026','SEI-260001/000008/2026','2027-01-01','Contrato nº 8/2026');
Banco::pdo()->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj_divergente,razao_do_cnpj) VALUES ('padaria','instrumento',0,'contratada','PADARIA BOM PAO LTDA','padaria bom pao ltda','29962016000167','ALFA LTDA')");
$pad = Empresas::ficha('n-padaria-bom-pao-ltda', $hoje);
checa('empresa com CNPJ divergente fica pelo nome e avisa', [$pad['cnpj'], $pad['divergentes'], $pad['alertas'][0]['tipo']], [null, ['29962016000167|ALFA LTDA'], 'cnpj']);
$alfaD = Empresas::ficha('29962016000167', $hoje);
checa('titular do CNPJ vê o outro nome', [array_column($alfaD['outros_nomes'], 'nome'), in_array('cnpj', array_column($alfaD['alertas'], 'tipo'), true)], [['PADARIA BOM PAO LTDA'], true]);
// Servidores e empresas (área interna): FULANA é sócia de ALFA e foi nomeada na SECTI; CICRANO, sócio de GAMA, foi exonerado.
$dec = Banco::pdo()->prepare("INSERT INTO pessoal_decisao (chave,id_ioerj,data_pub,ordem,tipo,pessoa,cargo,orgao_cargo,evidencia) VALUES (?,?,?,?,?,?,?,?,'x')");
$dec->execute([sha1('1'),'9001','2026-02-01',0,'nomeacao','Fulana de Tal','Assessor','Secretaria de Estado de Ciência, Tecnologia e Inovação']);
$dec->execute([sha1('2'),'9002','2026-03-01',0,'nomeacao','Cicrano Souza','Assessor','Secretaria de Estado de Saúde']);
$dec->execute([sha1('3'),'9003','2026-06-01',0,'exoneracao','CICRANO SOUZA','Assessor','Secretaria de Estado de Saúde']);
$dec->execute([sha1('4'),'9004','2026-06-01',0,'nomeacao','Beltrano Lima','Assessor','Secretaria de Estado de Saúde']);
Banco::pdo()->exec("INSERT INTO empresa_socio (raiz,nome,nome_normalizado,cpf_mascarado,qualificacao,entrada,edicao) VALUES "
    . "('29962016','FULANA DE TAL','fulana de tal','***123456**','Sócio-Administrador','2020-01-01','2026-10'),"
    . "('39726824','CICRANO SOUZA','cicrano souza','***654321**','Sócio','2019-05-01','2026-10'),"
    . "('39726824','FULANA DE TAL','fulana de tal','***999999**','Sócio','2021-01-01','2026-10')");
// Órgão com 20 ou mais pessoas: é o que faz aparecer o gráfico por órgão (quebrou em produção em 25/11/2026).
for ($i = 0; $i < 20; $i++) { $dec->execute([sha1('massa' . $i), '95' . $i, '2026-07-01', $i, 'nomeacao', 'Pessoa Teste ' . $i, 'Assessor', 'Secretaria de Estado de Saúde']); }
$se = Empresas::servidoresEmpresas();
checa('servidores e ex-servidores: totais e quem tem empresa', [$se['resumo']['servidor']['total'], $se['resumo']['servidor']['com'], $se['resumo']['ex-servidor']['total'], $se['resumo']['ex-servidor']['com'], count($se['orgaos'])], [22, 1, 1, 1, 1]);
$fulana = array_values(array_filter($se['itens'], fn($x) => $x['nome'] === 'Fulana de Tal'))[0];
checa('servidora sócia de empresa que contrata com o mesmo órgão, com aviso de homônimo', [$fulana['situacao'], $fulana['mesmo_orgao'], count($fulana['empresas']), $fulana['cpfs_com_esse_nome']], ['servidor', true, 2, 2]);
$cic = array_values(array_filter($se['itens'], fn($x) => $x['nome'] === 'Cicrano Souza'))[0];
checa('ex-servidor pela última decisão e mesmo órgão pela pasta', [$cic['situacao'], $cic['mesmo_orgao']], ['ex-servidor', true]);
checa('mesmo órgão pelo nome do órgão', [Empresas::mesmoOrgao('Secretaria de Estado de Saúde', ['secretaria-de-estado-de-saude']), Empresas::mesmoOrgao('Polícia Militar', ['uerj'])], [true, false]);
$bs = Empresas::buscarSocio('fulana de tal');
checa('busca de sócio: duas pessoas pelo CPF, empresas e vínculo com o Estado', [count($bs['pessoas']), $bs['pessoas'][0]['homonimos'], count($bs['pessoas'][0]['estado']), $bs['pessoas'][0]['empresas'][0]['empresa'] !== null], [2, 2, 1, true]);
checa('busca de sócio curta não consulta', Empresas::buscarSocio('ana')['curto'], true);
// Score de risco (área interna).
checa('score: grupos não se somam, teto e níveis', [Empresas::pontuar(['sancao_vigente'=>'x','sancao_anterior'=>'y']), Empresas::pontuar(['servidor_mesmo'=>'x','servidor'=>'y','ex_servidor'=>'z']),
    Empresas::pontuar(array_fill_keys(array_keys(Empresas::PESOS), 'x')), Empresas::nivelRisco(50), Empresas::nivelRisco(49), Empresas::nivelRisco(24)], [30, 25, 100, 'alto', 'medio', 'baixo']);
$rs = Empresas::riscos();
$porNome = array_column($rs['itens'], null, 'cnpj');
checa('GAMA: sanção vigente, situação irregular e sócio servidor (o mais grave do grupo; o ex-servidor não soma)', [array_keys($porNome['39726824000189']['fatores']), $porNome['39726824000189']['pontos'], $porNome['39726824000189']['nivel']],
    [['sancao_vigente', 'situacao', 'servidor'], 57, 'alto']);
checa('ALFA: recém-aberta, servidora do mesmo órgão e CNPJ publicado com outro nome', [array_keys($porNome['29962016000167']['fatores']), $porNome['29962016000167']['pontos']],
    [['recem_aberta', 'servidor_mesmo', 'cnpj_divergente'], 37]);   // cnpj_divergente é contexto (decisão 8, 08/12/2026)
checa('fila ordenada pelos pontos e nome pela Receita', [array_column($rs['itens'], 'cnpj')[0], $porNome['29962016000167']['nome']], ['39726824000189', 'OMEGA DIGITAL LTDA']);
checa('dono nas duas empresas, não diretor', [Empresas::donoNasDuas('ANA (CPF ***1**): Sócio-Administrador em A; Sócio em B'),
    Empresas::donoNasDuas('ANA (CPF ***1**): Diretor em A; Sócio em B'), Empresas::donoNasDuas('ANA (CPF ***1**): Conselheiro de Administração em A; Presidente em B'),
    Empresas::donoNasDuas('HOLDING SA (CNPJ 11.222.333/0001-44): Sócio em A; Sócio em B')], [true, false, false, false]);
// CEIS/CNEP (migração 041): sanção federal da empresa e sócio pessoa física sancionado (mesmo nome e CPF mascarado).
checa('vigência federal: pelo fim; sem fim, só o que impede contratar', [Empresas::sancaoFederalVigente(['fim'=>'2099-01-01','categoria'=>'Multa']),
    Empresas::sancaoFederalVigente(['fim'=>null,'categoria'=>'Inidoneidade - Legislação Estadual']), Empresas::sancaoFederalVigente(['fim'=>null,'categoria'=>'Multa']),
    Empresas::sancaoFederalVigente(['fim'=>'2020-01-01','categoria'=>'Suspensão'])], [true, true, false, false]);
Banco::pdo()->exec("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,cpf_mascarado,nome,nome_normalizado,categoria,inicio,fim,publicacao,orgao,uf,esfera) VALUES "
    . "('CEIS','J','29962016000167',NULL,'ALFA LTDA','alfa ltda','Impedimento/proibição de contratar com prazo determinado','2026-01-01','2099-01-01','2026-01-02','Prefeitura de Niterói','RJ','MUNICIPAL'),"
    . "('CNEP','F',NULL,'***654321**','CICRANO SOUZA','cicrano souza','Multa','2024-01-01',NULL,'2024-01-02','CGU',NULL,'FEDERAL'),"
    . "('CEIS','F',NULL,'***000000**','CICRANO SOUZA','cicrano souza','Inidoneidade','2024-01-01',NULL,NULL,'TCU',NULL,'FEDERAL')");
$alfaF = Empresas::ficha('29962016000167', $hoje);
checa('ficha: sanção federal com a fonte, vigente, e alerta', [count($alfaF['sancoes']), $alfaF['sancoes'][0]['fonte'], $alfaF['sancoes'][0]['vigente'], $alfaF['alertas'][0]['texto']],
    [1, 'CGU (CEIS)', true, 'Sanção vigente, CGU (CEIS): Impedimento/proibição de contratar com prazo determinado até 01/01/2099']);
checa('selo de sanção na lista inclui a federal', array_map('strval', array_keys(Empresas::raizesSancionadas())), ['39726824', '29962016']);
$rs2 = array_column(Empresas::riscos()['itens'], null, 'cnpj');
checa('score: sanção federal da empresa; sócio sancionado só com o CPF igual E poder de administração (calibragem 5: o sócio simples não conta)', [isset($rs2['29962016000167']['fatores']['sancao_outro_ente']),
    $rs2['39726824000189']['fatores']['socio_sancionado'] ?? null], [true, null]);
checa('alcance: inidoneidade e todas as esferas alcançam; impedimento municipal não', [Empresas::alcancaEstado(['categoria'=>'Declaração de Inidoneidade','abrangencia'=>null,'uf'=>'SP','esfera'=>'MUNICIPAL']),
    Empresas::alcancaEstado(['categoria'=>'Impedimento','abrangencia'=>'Todas as Esferas em todos os Poderes','uf'=>'SP','esfera'=>'MUNICIPAL']),
    Empresas::alcancaEstado(['categoria'=>'Suspensão','abrangencia'=>null,'uf'=>'RJ','esfera'=>'ESTADUAL']),
    Empresas::alcancaEstado(['categoria'=>'Impedimento','abrangencia'=>'No órgão sancionador','uf'=>'RJ','esfera'=>'MUNICIPAL'])], [true, true, true, false]);
checa('score: impedimento municipal conta como outro ente, não como vigente no Estado', array_keys(array_intersect_key($rs2['29962016000167']['fatores'], ['sancao_vigente'=>1,'sancao_outro_ente'=>1])), ['sancao_outro_ente']);
checa('busca de sócio mostra a sanção federal só do mesmo CPF', array_column(Empresas::buscarSocio('cicrano souza')['pessoas'][0]['sancoes'], 'fonte'), ['CGU (CNEP)']);
// Matriz e filial: a mesma raiz de CNPJ é uma empresa só, na lista e na ficha; o CNPJ do endereço fica no cabeçalho.
ato('filial','2026-08-01'); inst('filial','30/2026','SEI-260001/000030/2026','2027-08-01','Contrato nº 30/2026');
empresa('filial','instrumento','ALFA LTDA FILIAL RIO','alfa ltda filial rio','29962016000248');
$filial = Empresas::ficha('29962016000248', $hoje);
$matriz = Empresas::ficha('29962016000167', $hoje);
checa('ficha da filial reúne a raiz e mostra o CNPJ pedido', [$filial['cnpj'], array_map('strval', array_keys($filial['cnpjs'])), count($filial['contratos']) === count($matriz['contratos']), $matriz['cnpj']],
    ['29962016000248', ['29962016000167', '29962016000248'], true, '29962016000167']);
$lg = array_values(array_filter(Empresas::lista(Empresas::filtros(['recorte'=>'governo']),$hoje)['itens'], fn($x) => str_starts_with((string)$x['cnpj'], '29962016')));
checa('lista: uma linha por raiz, com o CNPJ da matriz', [count($lg), $lg[0]['cnpj'], array_map('strval', array_keys($lg[0]['cnpjs']))], [1, '29962016000167', ['29962016000167', '29962016000248']]);
checa('busca pelo CNPJ da filial acha a empresa', array_column(Empresas::lista(Empresas::filtros(['recorte'=>'governo','q'=>'29.962.016/0002-48']),$hoje)['itens'], 'cnpj'), ['29962016000167']);
// Score de risco por contrato (área interna). GAMA (Saúde) tem impedimento do SIGA de 01/05/2025 a 31/12/2099; ALFA é de risco alto por empresa.
function atoPasta(string $id, string $pub): void {
    Banco::pdo()->prepare("INSERT INTO atos (id,data_pub,entidade_sistema,orgao,orgao_slug) VALUES (?,?,NULL,'SECRETARIA DE ESTADO DE SAÚDE','secretaria-de-estado-de-saude')")->execute([$id, $pub]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id, 'Texto fictício']);
}
function instr(string $ato, ?string $numero, string $proc, ?string $assinatura, ?string $inicio, ?string $fim, string $nome, int $rescisao = 0, string $objeto = 'Objeto de risco'): void {
    Banco::pdo()->prepare('INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,rescisao) VALUES (?,0,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$ato, 'contrato', $numero, $nome, 'Estado e Empresa Fictícia', $objeto, 'R$ 10,00', $proc, $assinatura, $inicio, $fim, 'datas explícitas', $rescisao]);
}
function sigaContrato(int $cod, string $proc, string $cnpj, float $total, float $pago, ?string $tipo, ?string $emerg): void {
    Banco::pdo()->prepare('INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj,valor_total,valor_pago,tipo_aquisicao,emergencial) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$cod, $proc, preg_replace('/\D/', '', $proc), 'FORNECEDOR', 'fornecedor', $cnpj, $total, $pago, $tipo, $emerg]);
}
// C1: GAMA assinou em 01/06/2025, dentro do impedimento; no SIGA, R$ 12 milhões.
atoPasta('rc1', '2025-06-15'); instr('rc1', 'R1/2025', 'SEI-080001/000101/2025', '2025-06-01', '2025-06-01', '2026-06-01', 'Contrato nº R1/2025');
empresa('rc1', 'instrumento', 'GAMA LTDA', 'gama ltda', '39726824000189');
sigaContrato(9003, 'SEI-080001/000101/2025', '39726824000189', 12000000, 12000000, 'Pregão Eletrônico - Lei 8.666', 'N');
// CTX: empresa e contrato que só têm o valor (R$ 5 milhões no SIGA, peso 0): fora das duas filas, e a ficha do contrato abre (F2, 08/12/2026).
ato('ctx1', '2026-02-01', 'uerj'); instr('ctx1', 'CTX1/2026', 'SEI-090001/000001/2026', '2026-02-01', '2026-02-01', '2027-02-01', 'Contrato nº CTX1/2026');
empresa('ctx1', 'instrumento', 'CTX VALOR LTDA', 'ctx valor ltda', '72999001000100');
sigaContrato(9390, 'SEI-090001/000001/2026', '72999001000100', 5000000, 0, 'Pregão Eletrônico', 'N');
// C2: ALFA, aditivo assinado em 05/03/2026, depois do fim da vigência (31/12/2025).
ato('ad-orig', '2025-01-10'); instr('ad-orig', 'AD1/2025', 'SEI-260001/000202/2025', '2025-01-10', '2025-01-10', '2025-12-31', 'Contrato nº AD1/2025');
ato('ad-1', '2026-03-10'); instr('ad-1', 'AD1/2025', 'SEI-260001/000202/2025', '2026-03-05', null, '2026-12-31', '1º Termo Aditivo ao Contrato nº AD1/2025');
empresa('ad-orig', 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); empresa('ad-1', 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
// C3: ALFA, emergencial no SIGA (dois contratos no mesmo processo: vale o de maior valor) e pago 30% acima.
ato('em-1', '2026-04-01'); instr('em-1', 'EM1/2026', 'SEI-260001/000303/2026', '2026-03-30', '2026-04-01', '2026-12-01', 'Contrato nº EM1/2026');
empresa('em-1', 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
sigaContrato(9001, 'SEI-260001/000303/2026', '29962016000167', 100000, 130000, 'Dispensa - Especial', 'S');
sigaContrato(9002, 'SEI-260001/000303/2026', '29962016000248', 50000, 90000, 'Pregão', 'N');
sigaContrato(9004, 'SEI-260001/000303/2026', '39726824000189', 999999999, 0, null, 'S');   // outra raiz: não casa
// C4: ALFA, aditivo publicado 10 dias depois do fim e sem assinatura (atraso de publicação: não é fator); C4b: 46 dias (é).
ato('at-orig', '2025-02-01'); instr('at-orig', 'AT1/2025', 'SEI-260001/000404/2025', '2025-02-01', null, '2025-12-31', 'Contrato nº AT1/2025');
ato('at-1', '2026-01-10'); instr('at-1', 'AT1/2025', 'SEI-260001/000404/2025', null, null, '2026-12-31', '1º Termo Aditivo ao Contrato nº AT1/2025');
ato('atb-orig', '2025-02-01'); instr('atb-orig', 'AT2/2025', 'SEI-260001/000505/2025', '2025-02-01', null, '2025-12-31', 'Contrato nº AT2/2025');
ato('atb-1', '2026-02-15'); instr('atb-1', 'AT2/2025', 'SEI-260001/000505/2025', null, null, '2026-12-31', '1º Termo Aditivo ao Contrato nº AT2/2025');
foreach (['at-orig', 'at-1', 'atb-orig', 'atb-1'] as $a) { empresa($a, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); }
// C5: contratação direta (Inexigibilidade) e C6: "Pequenas Compras", que não conta como direta.
ato('dir-1', '2026-05-01'); instr('dir-1', 'DI1/2026', 'SEI-260001/000606/2026', '2026-05-01', null, '2026-12-31', 'Contrato nº DI1/2026');
ato('pc-1', '2026-05-02'); instr('pc-1', 'PC1/2026', 'SEI-260001/000707/2026', '2026-05-02', null, '2026-12-31', 'Contrato nº PC1/2026');
empresa('dir-1', 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); empresa('pc-1', 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
sigaContrato(9005, 'SEI-260001/000606/2026', '29962016000167', 5000, 5000, 'Inexigibilidade - 14.133/2021', 'N');
sigaContrato(9006, 'SEI-260001/000707/2026', '29962016000167', 5000, 5000, 'Pequenas Compras', 'N');
// regras-fp-7 (26/11/2026): ALFA foi aberta em 2023 e este contrato é de 2019; com a abertura depois do primeiro ato ela deixa de ser
// recém-aberta e cai de risco alto para médio, por isso os contratos dela abaixo esperam empresa_medio (antes o erro a mantinha em alto).
// C7: ALFA, 2019 a 2025 (73 meses) com cinco aditivos, todos assinados dentro da vigência, e uma rescisão assinada depois do fim (não é aditivo).
ato('lg-0', '2019-01-02'); instr('lg-0', 'LG1/2019', 'SEI-260001/000808/2019', '2019-01-01', '2019-01-01', '2020-01-01', 'Contrato nº LG1/2019');
foreach ([[1, '2019-12-01', '2021-01-01'], [2, '2020-12-01', '2022-01-01'], [3, '2021-12-01', '2023-01-01'], [4, '2022-12-01', '2024-01-01'], [5, '2023-12-01', '2025-02-01']] as [$n, $ass, $fim]) {
    ato('lg-' . $n, substr($ass, 0, 4) . '-12-05'); instr('lg-' . $n, 'LG1/2019', 'SEI-260001/000808/2019', $ass, null, $fim, $n . 'º Termo Aditivo ao Contrato nº LG1/2019');
}
ato('lg-6', '2025-06-05'); instr('lg-6', 'LG1/2019', 'SEI-260001/000808/2019', '2025-06-01', null, null, 'Rescisão do Contrato nº LG1/2019', 1);
foreach (range(0, 6) as $n) { empresa('lg-' . $n, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); }
// PS1: ALFA, três aditivos de 30 dias (regras-fp-15, prorrogacoes_curtas). PS2: cinco aditivos de 30 dias, para o grupo com muitos_aditivos.
foreach ([['PS1/2026', '001101', 3], ['PS2/2026', '001102', 5]] as [$ps, $pr, $qt]) {
    $k = strtolower(substr($ps, 0, 3)); $fimPs = new DateTimeImmutable('2026-01-31');
    ato($k . '-0', '2026-01-02'); instr($k . '-0', $ps, 'SEI-260001/' . $pr . '/2026', '2026-01-01', '2026-01-01', '2026-01-31', 'Contrato nº ' . $ps);
    empresa($k . '-0', 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
    foreach (range(1, $qt) as $n) {
        $fimPs = $fimPs->modify('+30 days');
        ato($k . '-' . $n, '2026-01-' . sprintf('%02d', 10 + $n)); instr($k . '-' . $n, $ps, 'SEI-260001/' . $pr . '/2026', '2026-01-' . sprintf('%02d', 10 + $n), null, $fimPs->format('Y-m-d'), $n . 'º Termo Aditivo ao Contrato nº ' . $ps);
        empresa($k . '-' . $n, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
    }
}
// regras-fp-16: GAMA (impedimento de 01/05/2025 em diante). RS1: só o termo de rescisão, assinado na sanção. RS2: contrato antes da sanção, rescisão durante.
// RS3: contrato assinado durante a sanção, rescisão depois (continua ganhando sancionada_na_assinatura, com a data do contrato).
ato('rs1-1', '2025-06-02'); instr('rs1-1', 'RS1/2025', 'SEI-080001/000151/2025', '2025-06-01', null, null, 'Rescisão do Contrato nº RS1/2025', 1);
ato('rs2-0', '2025-03-02'); instr('rs2-0', 'RS2/2025', 'SEI-080001/000152/2025', '2025-03-01', '2025-03-01', '2026-03-01', 'Contrato nº RS2/2025');
ato('rs2-1', '2025-06-02'); instr('rs2-1', 'RS2/2025', 'SEI-080001/000152/2025', '2025-06-01', null, null, 'Rescisão do Contrato nº RS2/2025', 1);
ato('rs3-0', '2025-06-12'); instr('rs3-0', 'RS3/2025', 'SEI-080001/000153/2025', '2025-06-10', '2025-06-10', '2026-06-10', 'Contrato nº RS3/2025');
ato('rs3-1', '2026-01-16'); instr('rs3-1', 'RS3/2025', 'SEI-080001/000153/2025', '2026-01-15', null, null, 'Rescisão do Contrato nº RS3/2025', 1);
foreach (['rs1-1', 'rs2-0', 'rs2-1', 'rs3-0', 'rs3-1'] as $a) { empresa($a, 'instrumento', 'GAMA LTDA', 'gama ltda', '39726824000189'); }
// C8: empresa sem nenhum indício (ZETA): é avaliada, mas fica fora da fila.
ato('zz-1', '2026-05-03'); instr('zz-1', 'ZZ1/2026', 'SEI-260001/000909/2026', '2026-05-03', null, '2026-12-31', 'Contrato nº ZZ1/2026');
empresa('zz-1', 'instrumento', 'ZETA LTDA', 'zeta ltda', '11222333000181');
// Conferência de 25/11/2026 em produção: três casos que NÃO devem pontuar.
// C9: aditivo assinado 3 dias depois do fim lido (a data de fim vem do texto; tolerância de 30 dias).
ato('cf-0', '2025-03-01'); instr('cf-0', 'CF1/2025', 'SEI-260001/001001/2025', '2025-03-01', null, '2025-12-31', 'Contrato nº CF1/2025');
ato('cf-1', '2026-01-08'); instr('cf-1', 'CF1/2025', 'SEI-260001/001001/2025', '2026-01-03', null, '2026-12-31', '1º Termo Aditivo ao Contrato nº CF1/2025');
// C10: pago o dobro do valor no SIGA, mas com aditivo publicado (prorrogação): não é pago_acima.
ato('pa-0', '2024-03-01'); instr('pa-0', 'PA1/2024', 'SEI-260001/001101/2024', '2024-03-01', null, '2025-03-01', 'Contrato nº PA1/2024');
ato('pa-1', '2025-02-10'); instr('pa-1', 'PA1/2024', 'SEI-260001/001101/2024', '2025-02-01', null, '2026-03-01', '1º Termo Aditivo ao Contrato nº PA1/2024');
foreach (['cf-0', 'cf-1', 'pa-0', 'pa-1'] as $a) { empresa($a, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); }
sigaContrato(9007, 'SEI-260001/001101/2024', '29962016000167', 100000, 200000, 'Pregão', 'N');
// C11: suspensão do SIGA de 2004, sem data final e já decorrida: não conta para contrato de 2026.
Banco::pdo()->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES "
    . "('11222333000181','ZETA LTDA','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','SEI-9/9/2004','2004-01-27','2004-01-27',NULL,'Atraso','PCERJ','Decorrido')");
$mGama = Empresas::minutas('empresa', '39726824', $rs);
$aviso = 'Minuta para revisão humana. Indício para verificação, não acusação.';
$cpfRx = '/\*{2,3}|(?<!\d)\d{3}[. ]?\d{3}[. ]?\d{3}[- ]?\d{2}(?!\d)/';
$tudo = $mGama['lai'] . $mGama['tce'] . $mGama['mp'];
checa('minutas (F3): as três começam com o aviso e levam o CNPJ; TCE cita o TCMRio e o MP cita a PGJ',
    [str_starts_with($mGama['lai'], $aviso), str_starts_with($mGama['tce'], $aviso), str_starts_with($mGama['mp'], $aviso),
     str_contains($mGama['lai'], '39.726.824/0001-89'), str_contains($mGama['tce'], '39.726.824/0001-89'), str_contains($mGama['mp'], '39.726.824/0001-89'),
     str_contains($mGama['tce'], 'TCMRio'), str_contains($mGama['mp'], 'PGJ')], array_fill(0, 8, true));
checa('minutas (F3): sem nome de sócio nem CPF no caso real; fatos com a fonte e pedido do roteiro',
    [stripos($tudo, 'cicrano') !== false, stripos($tudo, 'fulana') !== false, preg_match($cpfRx, $tudo),
     str_contains($mGama['lai'], 'Sanção vigente (Estado ou federal) (fonte: Portal de Compras (SIGA), CGU (CEIS e CNEP) e ALERJ (CADIM))'), str_contains($mGama['lai'], 'documentos acima')],
    [false, false, 0, true, true]);
// Pseudonimização: se o detalhe do fator trouxer o nome do sócio e o CPF mascarado, a minuta troca por "Pessoa A" e some o CPF.
$rsNome = $rs;
foreach ($rsNome['itens'] as &$it) { if ($it['raiz'] === '39726824') { $it['fatores']['servidor'] = 'CICRANO SOUZA (CPF ***654321**) com nome igual ao de servidor'; } }
unset($it);
$mNome = Empresas::minutas('empresa', '39726824', $rsNome);
$tudoN = $mNome['lai'] . $mNome['tce'] . $mNome['mp'];
checa('minutas (F3): nome de sócio no detalhe vira "Pessoa A" nas três, CPF mascarado some, e a legenda (fora da minuta) guarda o nome',
    [stripos($tudoN, 'cicrano') !== false, preg_match($cpfRx, $tudoN), substr_count($tudoN, 'Pessoa A') >= 3, $mNome['legenda']],
    [false, 0, true, ['Pessoa A' => 'CICRANO SOUZA']]);
$mCont = Empresas::minutas('contrato', array_column(Empresas::riscosContratos($rs, $hoje)['itens'], 'chave', 'numero')['R1/2025'], Empresas::riscosContratos($rs, $hoje));
checa('minutas (F3): contrato traz número, processo e órgão; fator de contexto (empresa_alto) vai na seção Contexto e não nos fatos',
    [str_contains($mCont['lai'], 'Contrato R1/2025'), str_contains($mCont['lai'], 'SEI-080001/000101/2025'), str_contains($mCont['lai'], 'Órgão: '), str_starts_with($mCont['mp'], $aviso),
     preg_match($cpfRx, $mCont['lai'] . $mCont['tce'] . $mCont['mp'])],
    [true, true, true, true, 0]);
$rc = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$porNumero = [];
foreach ($rc['itens'] as $i) { $porNumero[$i['numero']] = $i; }
$fat = static fn(string $n): array => array_keys($porNumero[$n]['fatores'] ?? []);
checa('conferência: aditivo 3 dias depois, pago acima com aditivo e suspensão antiga sem fim não pontuam',
    [in_array('aditivo_apos_fim', $fat('CF1/2025'), true), in_array('pago_acima', $fat('PA1/2024'), true), isset($porNumero['ZZ1/2026'])], [false, false, false]);
checa('contrato: assinado dentro do impedimento do SIGA, empresa de risco alto e valor do SIGA (empresa_alto e valor são contexto; sanção na assinatura vale 50 e basta para alto)', [$fat('R1/2025'), $porNumero['R1/2025']['pontos'], $porNumero['R1/2025']['nivel'], $porNumero['R1/2025']['siga']],
    [['sancionada_na_assinatura', 'empresa_alto', 'valor_alto'], 50, 'alto', 9003]);   // decisões 8 e 9: empresa_alto e valor_alto aparecem e não somam; peso 50 (regras-fp-11) basta para a violação objetiva
checa('contrato: o item guarda as perguntas respondidas e tem o grupo de contexto (fora da fila)', [$porNumero['R1/2025']['perguntas'], isset($rc['contexto'])], [['B'], true]);
$ctx = array_values(array_filter($rc['contexto'], static fn($c) => $c['numero'] === 'CTX1/2026'));
checa('F2: contrato só com valor (peso 0) fica fora da fila e dentro do contexto, com o valor e sem pontos; a empresa só com valor também sai da fila',
    [isset($porNumero['CTX1/2026']), count($ctx), $ctx[0]['pontos'] ?? null, array_keys($ctx[0]['fatores'] ?? []), $ctx[0]['valor'] ?? null, $ctx[0]['nivel'] ?? null, $ctx[0]['perguntas'] ?? null,
     isset(array_column(Empresas::riscos()['itens'], null, 'raiz')['72999001'])], [false, 1, 0, ['valor_medio'], 5000000.0, 'baixo', [], false]);
checa('contrato: o detalhe da sanção traz tipo, fonte, órgão, período e a data da assinatura', $porNumero['R1/2025']['fatores']['sancionada_na_assinatura'],
    'Impedimento (Estado (SIGA), SES - SAÚDE), de 01/05/2025 a 31/12/2099; contrato assinado em 01/06/2025');
checa('contrato: aditivo assinado depois do fim da vigência anterior', [$fat('AD1/2025'), $porNumero['AD1/2025']['fatores']['aditivo_apos_fim'] ?? null],
    [['empresa_medio', 'aditivo_apos_fim'], '1º Termo Aditivo ao Contrato nº AD1/2025: assinado em 05/03/2026, depois do fim da vigência anterior, em 31/12/2025']);
checa('contrato: emergencial (qualquer um do processo), pago acima de 125% do maior valor, e a raiz de outra empresa não casa',
    [$fat('EM1/2026'), $porNumero['EM1/2026']['siga'], $porNumero['EM1/2026']['pontos']], [['empresa_medio', 'emergencial', 'pago_acima'], 9001, 30]);
checa('contrato: atraso de publicação de 10 dias sem assinatura não é aditivo após o fim; de 46 dias é', [$fat('AT1/2025'), $fat('AT2/2025')],
    [[], ['empresa_medio', 'aditivo_apos_fim']]);   // AT1 só com contexto sai da fila

checa('contrato: inexigibilidade é contratação direta; "Pequenas Compras" não', [$fat('DI1/2026'), $fat('PC1/2026')], [['empresa_medio', 'contratacao_direta'], []]);
checa('contrato: vigência de mais de 60 meses, cinco aditivos e rescisão publicada (rescisão não é aditivo após o fim)', $fat('LG1/2019'),
    ['empresa_medio', 'vigencia_longa', 'muitos_aditivos', 'rescindido']);
checa('regras-fp-15 (e): contrato com 3 aditivos de 30 dias ganha prorrogacoes_curtas, com o detalhe da quantidade e das extensões',
    [$porNumero['PS1/2026']['fatores']['prorrogacoes_curtas'] ?? null, $fat('PS1/2026')], ['3 prorrogações seguidas de 30, 30 e 30 dias', ['empresa_medio', 'prorrogacoes_curtas']]);
checa('regras-fp-15 (f): com muitos_aditivos também presente, só o de maior peso soma (10, não 18)',
    [$fat('PS2/2026'), $porNumero['PS2/2026']['pontos'] ?? null, Empresas::pontuarContrato(['prorrogacoes_curtas' => 'x', 'muitos_aditivos' => 'y'])], [['empresa_medio', 'prorrogacoes_curtas'], 10, 10]);
checa('regras-fp-15: peso 10, pergunta C, fora da violação objetiva e fora do score por empresa',
    [Empresas::PESOS_CONTRATO['prorrogacoes_curtas'][0], Empresas::PERGUNTAS_CONTRATO['prorrogacoes_curtas'], in_array('prorrogacoes_curtas', Empresas::VIOLACAO_OBJETIVA['contrato'], true), isset(Empresas::PESOS['prorrogacoes_curtas'])],
    [10, 'C', false, false]);
$hPc = static fn(array $ext, array $extra = []): array => (static function () use ($ext, $extra) {
    $d = new DateTimeImmutable('2026-01-31'); $h = [['fim' => $d->format('Y-m-d'), 'rescisao' => 0]];
    foreach ($ext as $i => $e) { $d = $d->modify('+' . $e . ' days'); $h[] = ['fim' => $d->format('Y-m-d'), 'rescisao' => 0]; if (isset($extra[$i])) { $h[] = $extra[$i]; } }
    return $h;
})();
checa('regras-fp-15 (a-d): função pura de prorrogações curtas',
    [Empresas::prorrogacoesCurtas($hPc([30, 30, 60, 23, 31, 61])), Empresas::prorrogacoesCurtas($hPc([10, 12, 1])), Empresas::prorrogacoesCurtas($hPc([30, 120, 30, 30])),
     Empresas::prorrogacoesCurtas($hPc([30, 30, 30], [0 => ['fim' => '2030-01-01', 'rescisao' => 1]])), Empresas::prorrogacoesCurtas($hPc([30, 30])),
     Empresas::prorrogacoesCurtas($hPc([30, 3, 30, 30])), Empresas::prorrogacoesCurtas([['fim' => null, 'rescisao' => 0]])],
    [[6, [30, 30, 60, 23, 31, 61]], null, null, [3, [30, 30, 30]], null, null, null]);
$ctxAll = array_merge($rc['itens'], $rc['contexto']);
$fatRs = static function (string $n) use ($ctxAll): ?array { foreach ($ctxAll as $i) { if ($i['numero'] === $n) { return $i['fatores']; } } return null; };
checa('regras-fp-16: rescisão sozinha (a) e contrato anterior à sanção com rescisão durante (b) não ganham sancionada_na_assinatura; (c) assinado na sanção continua, com a data do contrato',
    [isset($fatRs('RS1/2025')['sancionada_na_assinatura']), isset($fatRs('RS2/2025')['sancionada_na_assinatura']), $fatRs('RS3/2025')['sancionada_na_assinatura'] ?? null],
    [false, false, 'Impedimento (Estado (SIGA), SES - SAÚDE), de 01/05/2025 a 31/12/2099; contrato assinado em 10/06/2025']);
checa('contrato: fila por pontos e depois pela publicação mais recente', [array_column($rc['itens'], 'numero')[0], array_column($rc['itens'], 'pontos')[0] === 50],
    ['R1/2025', true]);
$ordenada = true;
for ($i = 1; $i < count($rc['itens']); $i++) {
    $a = $rc['itens'][$i - 1]; $b = $rc['itens'][$i];
    $ordenada = $ordenada && [$b['pontos'], $b['valor'] ?? 0, $b['ultima']] <= [$a['pontos'], $a['valor'] ?? 0, $a['ultima']];
}
checa('contrato: ordem da fila inteira', $ordenada, true);
$raizes = array_unique(array_column($rc['itens'], 'raiz')); sort($raizes);
checa('contrato: só entra quem tem CNPJ (BETA e DELTA não têm)', $raizes, ['29962016', '39726824']);
checa('contrato: resumo por nível e por fator', [array_sum($rc['por_nivel']) === count($rc['itens']), $rc['por_fator']['aditivo_apos_fim'], $rc['por_fator']['sancionada_na_assinatura'], $rc['total'] > count($rc['itens'])],
    [true, 2, 3, true]);   // sancionada: R1/2025, RS3/2025 (regras-fp-16) e o contrato 9/2026 de GAMA, sem assinatura (vale a 1ª publicação)
// Sanção federal que impede só no outro ente não conta; a que alcança o Estado, com fim, conta na data certa.
Banco::pdo()->exec("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,fim,orgao,uf,esfera) VALUES "
    . "('CEIS','J','29962016000167','ALFA LTDA','alfa ltda','Declaração de Inidoneidade','2025-01-01','2025-03-01','CGU','RJ','FEDERAL')");
$rc2 = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$porNumero = [];
foreach ($rc2['itens'] as $i) { $porNumero[$i['numero']] = $i; }
checa('contrato: inidoneidade federal vigente na assinatura (01/2025) conta; fora do período (LG1/2019, EM1/2026) não', [isset($porNumero['AD1/2025']['fatores']['sancionada_na_assinatura']),
    isset($porNumero['AT1/2025']['fatores']['sancionada_na_assinatura']), isset($porNumero['EM1/2026']['fatores']['sancionada_na_assinatura']), isset($porNumero['LG1/2019']['fatores']['sancionada_na_assinatura'])],
    [true, true, false, false]);
checa('contrato: o detalhe da sanção federal traz a fonte e o órgão', $porNumero['AD1/2025']['fatores']['sancionada_na_assinatura'],
    'Declaração de Inidoneidade (CGU (CEIS), CGU — RJ, federal), de 01/01/2025 a 01/03/2025; contrato assinado em 10/01/2025');
checa('contrato: pontuar os grupos (só o mais grave) e o teto', [Empresas::pontuarContrato(['empresa_alto' => 'x', 'empresa_medio' => 'y']), Empresas::pontuarContrato(['emergencial' => 'x', 'contratacao_direta' => 'y']),
    Empresas::pontuarContrato(['valor_alto' => 'x', 'valor_medio' => 'y']), Empresas::pontuarContrato(['muitos_aditivos' => 'x', 'vigencia_longa' => 'y']),
    Empresas::pontuarContrato(array_fill_keys(array_keys(Empresas::PESOS_CONTRATO), 'x'))], [0, 15, 0, 16, 100]);   // valor não soma (F2, 08/12/2026)
checa('contrato: o CSV tem o cabeçalho, uma linha por item e o fator com o peso', [substr_count(Empresas::riscosContratosCsv($rc2['itens']), "\n"), str_contains(Empresas::riscosContratosCsv($rc2['itens']), 'Contratação emergencial (+15): ')],
    [count($rc2['itens']) + 1, true]);
// Um acordo com processo do SEI: faz /acordos chamar o link do SEI (quebrou em produção em 25/11/2026).
ato('acordo-1','2026-05-01');
Banco::pdo()->exec("INSERT INTO acordo_instrumento (ato_id,ordem,fonte,tipo,instrumento,parceiro,tipo_parceiro,processo,fim,como) VALUES ('acordo-1',0,'extrato','convenio','Convênio nº 1/2026','Instituto Teste','outros','SEI-260001/000777/2026','2027-05-01','datas explícitas')");
// Grafias da mesma pasta (25/11/2026): juntam no filtro e nos gráficos; nomes de fato diferentes ficam separados.
$gp = Empresas::agruparPastas([
    ['slug'=>'cul', 'nome'=>'Secretaria de Estado de Cultura e Economia Criativa', 'n'=>3438], ['slug'=>'cul2', 'nome'=>'Secretaria de Estado deCultura e Economia Criativa', 'n'=>109],
    ['slug'=>'cul3', 'nome'=>'Secretaria de Estado de Cultura e Economia Criativa P', 'n'=>8], ['slug'=>'cul4', 'nome'=>'Secretaria de Estado de Cultura eEconomia Criativa', 'n'=>1],
    ['slug'=>'ene', 'nome'=>'Secretaria de Estado de Desenvolvimento Econômico, Energia e Relações Internacionais', 'n'=>701],
    ['slug'=>'emp', 'nome'=>'Secretaria de Estado de Desenvolvimento Econômico, Emprego e Relações Internacionais', 'n'=>117],
    ['slug'=>'emp2', 'nome'=>'Secretaria de Estado de Desenvolvimento Econômico, Emprego e Relalções Internacionais', 'n'=>66],
    ['slug'=>'con', 'nome'=>'Secretaria de Estado de Defesa do Consumidor', 'n'=>186], ['slug'=>'con2', 'nome'=>'Secretaria de Estado de Defesa do Comsumidor do Rio de Janeiro', 'n'=>1],
    ['slug'=>'bom', 'nome'=>'Secretaria de Estado de Defesa Civil e Corpo de Bombeiros Militar', 'n'=>62], ['slug'=>'bom2', 'nome'=>'Secretaria de Estado de Defesa Civil e Corpo de Bombeiro Militar', 'n'=>1],
    ['slug'=>'dc', 'nome'=>'Secretaria de Estado de Defesa Civil', 'n'=>50]]);
checa('pastas: grafias juntas, nomes diferentes separados', array_map(fn($g) => [$g['slug'], $g['slugs']], $gp),
    [['cul', ['cul','cul2','cul3','cul4']], ['ene', ['ene']], ['con', ['con','con2']], ['emp', ['emp','emp2']], ['bom', ['bom','bom2']], ['dc', ['dc']]]);
// Nome cortado (cabeçalho truncado): funde no único nome completo que começa igual; com 2+ candidatos, ou nome inteiro, não funde.
$gt = Empresas::agruparPastas([
    ['slug'=>'ic', 'nome'=>'Secretaria de Estado de Infraestrutura e Cidades', 'n'=>500], ['slug'=>'io', 'nome'=>'Secretaria de Estado de Infraestrutura e Obras', 'n'=>400],
    ['slug'=>'pl', 'nome'=>'Secretaria de Estado de Planejamento e Gestão', 'n'=>300], ['slug'=>'pl1', 'nome'=>'Secretaria de estado de planej', 'n'=>7],
    ['slug'=>'in1', 'nome'=>'Secretaria de estado de inf', 'n'=>5], ['slug'=>'in2', 'nome'=>'Secretaria de Estado de Infraestr', 'n'=>3],
    ['slug'=>'de', 'nome'=>'Secretaria de Estado de Desenvolvimento Econômico', 'n'=>200], ['slug'=>'de2', 'nome'=>'Secretaria de Estado de Desenvolvimento Econômico e Geração de Emprego e Renda', 'n'=>150],
    ['slug'=>'de3', 'nome'=>'Secretaria de Estado de Desenvolvimento Econômico, Indústria, Comércio e Serviços', 'n'=>120], ['slug'=>'de4', 'nome'=>'Secretaria de estado de desenvolvimento economic', 'n'=>4],
    ['slug'=>'dc', 'nome'=>'Secretaria de Estado de Defesa Civil', 'n'=>50], ['slug'=>'bm', 'nome'=>'Secretaria de Estado de Defesa Civil e Corpo de Bombeiros Militar', 'n'=>62]]);
checa('pastas: nome cortado funde no único completo; 2+ candidatos e nome inteiro não fundem',
    array_map(fn($g) => [$g['slug'], $g['slugs'], $g['n']], $gt),
    [['ic', ['ic'], 500], ['io', ['io'], 400], ['pl', ['pl', 'pl1'], 307], ['de', ['de', 'de4'], 204], ['de2', ['de2'], 150], ['de3', ['de3'], 120], ['bm', ['bm'], 62], ['dc', ['dc'], 50], ['in2', ['in2', 'in1'], 8]]);
// Duas grafias da Saúde no acervo de teste: o filtro pela pasta pega as duas.
Banco::pdo()->exec("UPDATE atos SET orgao='SECRETARIA DE ESTADO DE SAÚDE', orgao_slug='secretaria-de-estado-de-saude' WHERE id='saude'");
ato('saude-2','2026-03-05','secti'); Banco::pdo()->exec("UPDATE atos SET entidade_sistema=NULL, orgao='SECRETARIA DE ESTADO DE SAUDE DO RIO DE JANEIRO', orgao_slug='secretaria-de-estado-de-saude-do-rio-de-janeiro' WHERE id='saude-2'");
inst('saude-2','10/2026','SEI-080001/000010/2026','2027-03-01','Contrato nº 10/2026');
empresa('saude-2','instrumento','DELTA SAUDE LTDA','delta saude ltda',null);
Empresas::esquecerPastas();
checa('filtro da pasta junta as grafias', [count(Empresas::pastas()), Empresas::lista(Empresas::filtros(['recorte'=>'pasta:secretaria-de-estado-de-saude']),$hoje)['total']], [1, 2]);
// Slug cortado que NÃO está na tabela de pastas (órgão vindo do SIGA/score): canoniza para o grupo completo; ambíguo não.
foreach ([['pl-1', 'secretaria-de-estado-de-planejamento-e-gestao', 'Secretaria de Estado de Planejamento e Gestão'],
          ['ic-1', 'secretaria-de-estado-de-infraestrutura-e-cidades', 'Secretaria de Estado de Infraestrutura e Cidades'],
          ['io-1', 'secretaria-de-estado-de-infraestrutura-e-obras', 'Secretaria de Estado de Infraestrutura e Obras']] as [$id, $sl, $nm]) {
    ato($id, '2026-03-05', 'secti'); Banco::pdo()->prepare('UPDATE atos SET entidade_sistema=NULL, orgao=?, orgao_slug=? WHERE id=?')->execute([$nm, $sl, $id]);
    empresa($id, 'instrumento', 'PASTA ' . $id . ' LTDA', 'pasta ' . $id . ' ltda', null);
}
Empresas::esquecerPastas();
checa('canonico: slug cortado fora da tabela vai ao grupo completo; ambíguo e nome inteiro ficam',
    [Empresas::canonico('secretaria-de-estado-de-planej'), Empresas::canonico('secretaria-de-estado-de-infraestr'), Empresas::canonico('secretaria-de-estado-de-planejamento-e-gestao'), Empresas::canonico('secretaria-de-estado-de-xyz')],
    ['secretaria-de-estado-de-planejamento-e-gestao', 'secretaria-de-estado-de-infraestr', 'secretaria-de-estado-de-planejamento-e-gestao', 'secretaria-de-estado-de-xyz']);
checa('canonico: rótulo do slug cortado é o nome do grupo', Empresas::rotuloOrgao(Empresas::canonico('secretaria-de-estado-de-planej')), 'Secretaria de Estado de Planejamento e Gestão');
checa('endereço da ficha', [Empresas::endereco($alfa), Empresas::endereco(['cnpj'=>null,'nome_normalizado'=>'a & b'])], ['/empresas/29962016000167','/empresas/n-a-%26-b']);
// Fatores do score sobre o SIGA (migração 043): fracionamento, concentração e escalada. Cada empresa fictícia tem um caso; o que NÃO deve
// pontuar fica sem o fator. Raízes 71000xxx, sem relação com ALFA e GAMA (os checks delas não mudam).
function fxEmpresa(int $n): string {
    $raiz = (string)(71000000 + $n);
    ato('fx-' . $n, '2026-06-01'); empresa('fx-' . $n, 'instrumento', 'FX EMPRESA ' . $n . ' LTDA', 'fx empresa ' . $n . ' ltda', $raiz . '000100');
    return $raiz;
}
$fxCod = 80000;
function fxSiga(string $raiz, string $unidade, string $data, float $v, ?string $tipo, ?string $regime, ?string $emerg = 'N', string $status = 'Ativo', string $objeto = 'Serviço de limpeza e conservação predial'): void {
    global $fxCod;
    Banco::pdo()->prepare('INSERT INTO siga_contrato (codigo,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao,emergencial,regime,objeto) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([++$fxCod, $unidade, 'FX', 'fx', $raiz . '000100', $status, $data, $v, $tipo, $emerg, $regime, $objeto]);
}
$L14 = 'Lei 14.133/2021'; $L8 = 'Lei 8.666/1993';
$fx = [];
$novo = static function (int $n) use (&$fx): string { return $fx[$n] = fxEmpresa($n); };
// Fracionamento.
$r = $novo(1); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2017-03-0$i", 7000, 'Pequenas Compras', $L8); }                       // soma 21.000 > 8.000: pontua
$r = $novo(2); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2025-03-0$i", 5000, 'Dispensa de Licitação', $L14); }                // 15.000 < 62.725,59: não
$r = $novo(3);                                                                                                                          // 90.000 > 65.492,11: pontua; sem acento e caixa; e um 2º grupo menor
fxSiga($r, 'UNID A', '2026-03-01', 30000, 'Processo Eletrônico de Dispensa - Lei 14.133/21', $L14); fxSiga($r, 'UNID A', '2026-03-02', 30000, 'dispensa de licitacao', $L14);
fxSiga($r, 'UNID A', '2026-03-03', 30000, 'DISPENSA DE LICITAÇÃO', $L14);
foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID B', "2026-04-0$i", 25000, 'Pequenas Compras', $L14); }
$r = $novo(4); fxSiga($r, 'UNID A', '2026-03-01', 30000, 'Pequenas Compras', $L14); fxSiga($r, 'UNID A', '2026-03-02', 30000, 'Pequenas Compras', $L14);
fxSiga($r, 'UNID A', '2026-03-03', 30000, 'Pequenas Compras', $L14, 'S');                                                              // emergencial entre as 3: não
$r = $novo(5); fxSiga($r, 'UNID A', '2026-03-01', 30000, 'Pequenas Compras', $L14); fxSiga($r, 'UNID A', '2026-03-02', 30000, 'Pequenas Compras', $L14);
fxSiga($r, 'UNID A', '2026-03-03', 30000, 'Pequenas Compras', $L14, 'N', 'Cancelado');                                                // cancelada entre as 3: não
$r = $novo(6); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 30000, 'Dispensa - Especial', $L14); }                  // 'Dispensa - Especial' não conta
$r = $novo(7); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 30000, 'Pequenas Compras', 'Lei 13.303/2016'); }         // estatal: fora
$r = $novo(8); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2019-03-0$i", 20000, 'Pequenas Compras', $L8); }                     // cada uma acima do limite de 17.600: não
$r = $novo(9); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2018-07-1" . (4 + $i), 3000, 'Pequenas Compras', null); }             // 15-17/07/2018, limite 8.000: soma 9.000, pontua (sem regime vale a 8.666)
$r = $novo(10); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2018-07-2$i", 7000, 'Pequenas Compras', null); }                    // desde 19/07/2018 o limite é 17.600: soma 21.000 > 17.600 pontua; ...
$r = $novo(11); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2018-07-2$i", 5000, 'Pequenas Compras', null); }                    // ... e 15.000 < 17.600: não
// A2: o limite de obras (art. 75, I) vale para objeto de obras; obra e compra não se somam.
$r = $novo(12); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 50000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', 'Obra de reforma do prédio da sede'); }   // 150.000 > 130.984,20: pontua como obra
$r = $novo(13); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 40000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', 'Obra de reforma do prédio da sede'); }   // 120.000 < 130.984,20: não (pelo limite de compras pontuaria)
$r = $novo(14); fxSiga($r, 'UNID A', '2026-03-01', 40000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', 'Obra de reforma do prédio da sede');
foreach ([2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 40000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', 'Material de expediente'); }                                   // 1 obra + 2 compras: nenhum grupo chega a 3
$r = $novo(15); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2018-07-2$i", 12000, 'Pequenas Compras', null, 'N', 'Ativo', 'Obra de pavimentação'); }                       // 8.666 desde 19/07/2018: 36.000 > 33.000, cada uma abaixo: pontua como obra
$r = $novo(16); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2018-07-0$i", 4000, 'Pequenas Compras', null, 'N', 'Ativo', 'Obra de pavimentação'); }                        // antes de 19/07/2018: 12.000 < 15.000: não
// Concentração: UNID C em 2026 tem 10 contratos, 3 fornecedores e R$ 10 milhões; a raiz 20 fica com 60%.
$r20 = $novo(20); $r21 = $novo(21); $r22 = $novo(22); $r23 = $novo(23);
foreach ([1, 2, 3, 4] as $i) { fxSiga($r20, 'UNID C', "2026-05-0$i", 1500000, 'Pregão Eletrônico - Lei 8.666', $L8); fxSiga($r21, 'UNID C', "2026-05-0$i", 500000, 'Pregão', $L8); }
foreach ([1, 2] as $i) { fxSiga($r22, 'UNID C', "2026-05-0$i", 1000000, 'Pregão', $L8); fxSiga($r23, 'UNID C', "2026-06-0$i", 20000000, 'Inexigibilidade - 14.133/2021', $L14); }
// UNID D: só 2 fornecedores, a raiz 24 tem 75% e não pontua.
$r24 = $novo(24); $r25 = $novo(25);
foreach ([1, 2, 3, 4, 5, 6] as $i) { fxSiga($r24, 'UNID D', "2026-05-0$i", 1000000, 'Pregão', $L8); }
foreach ([1, 2, 3, 4] as $i) { fxSiga($r25, 'UNID D', "2026-05-1$i", 500000, 'Pregão', $L8); }
// Escalada.
$r = $novo(30); fxSiga($r, 'UNID E', '2025-01-10', 50000, 'Pregão', $L8); fxSiga($r, 'UNID E', '2025-11-10', 1500000, 'Pregão', $L8);       // 10 meses depois: pontua
$r = $novo(31); fxSiga($r, 'UNID E', '2023-01-10', 50000, 'Pregão', $L8); fxSiga($r, 'UNID E', '2025-07-10', 1500000, 'Pregão', $L8);       // 30 meses: não
$r = $novo(32); fxSiga($r, 'UNID E', '2025-01-10', 50000, 'Pregão', $L8); fxSiga($r, 'UNID F', '2025-06-10', 1500000, 'Pregão', $L8);       // outra unidade: não
$r = $novo(33); fxSiga($r, 'UNID E', '2025-01-10', 50000, 'Pregão', $L8); fxSiga($r, 'UNID E', '2025-06-10', 1500000, 'Pregão', $L8, 'N', 'Cancelado'); // cancelada: não
$r = $novo(34); fxSiga($r, 'UNID E', '2025-01-10', 50000, 'Pregão', $L8); fxSiga($r, 'UNID E', '2025-06-10', 900000, 'Pregão', $L8);        // abaixo de R$ 1 milhão: não
$r = $novo(35); fxSiga($r, 'UNID E', '2025-01-10', 5000, 'Pregão', $L8); fxSiga($r, 'UNID E', '2025-01-10', 1500000, 'Pregão', $L8);         // mesmo dia (itens do mesmo processo): não
// F1 (08/12/2026): ramo do objeto, igualdade no teto, centavos, ano sem limite e fornecedores ligados por dono.
$AGUA = 'Fornecimento de água mineral'; $ALIM = 'Fornecimento de alimentação'; $LIMP = 'Serviço de limpeza predial'; $GEN = 'PEDIDO DE EMPENHO';
$r = $novo(80); foreach ([1, 2] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 30000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', $AGUA); } fxSiga($r, 'UNID A', '2026-03-03', 30000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', $LIMP);   // água (genérica) + limpeza: não soma
$r = $novo(81); foreach ([1, 2] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 30000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', $ALIM); } fxSiga($r, 'UNID A', '2026-03-03', 30000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', $LIMP);   // alimentação + limpeza: não soma
$r = $novo(82); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 30000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', $LIMP); } foreach ([4, 5] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 30000, 'Dispensa de Licitação', $L14, 'N', 'Ativo', $GEN); }   // mesmo ramo pontua; genérico fica fora
$r = $novo(83); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 65492.11, 'Dispensa de Licitação', $L14); }                // cada uma igual ao teto: não é candidata
$r = $novo(84); fxSiga($r, 'UNID A', '2026-03-01', 20000.00, 'Dispensa de Licitação', $L14); fxSiga($r, 'UNID A', '2026-03-02', 20000.00, 'Dispensa de Licitação', $L14); fxSiga($r, 'UNID A', '2026-03-03', 25492.11, 'Dispensa de Licitação', $L14);   // soma = 65.492,11: pontua
$r = $novo(85); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 21830.71, 'Dispensa de Licitação', $L14); }                // 65.492,13 passa do teto por 2 centavos: pontua
$r = $novo(86); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 21830.70, 'Dispensa de Licitação', $L14); }                // 65.492,10 fica 1 centavo abaixo: não
$r = $novo(87); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2027-03-0$i", 30000, 'Dispensa de Licitação', $L14); }                  // 2027: sem limite conhecido, não avaliável
// Duas raízes com dono em comum, 2 dispensas do mesmo ramo, unidade e ano cada (nenhuma passa sozinha); só contato em comum; só diretor em comum.
$ligar = static fn(int $a, int $b, string $tipo, string $detalhe) => Banco::pdo()->prepare('INSERT INTO empresa_vinculo_detalhe (raiz_a,raiz_b,tipo,detalhe) VALUES (?,?,?,?)')->execute([(string)(71000000 + $a), (string)(71000000 + $b), $tipo, $detalhe]);
$r = $novo(90); foreach ([1, 2] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 20000, 'Dispensa de Licitação', $L14); }
$r = $novo(91); foreach ([3, 4] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 20000, 'Dispensa de Licitação', $L14); }
$ligar(90, 91, 'socio', 'ANA (CPF ***123456**): Sócio-Administrador em 71000090; Sócio em 71000091');
$r = $novo(92); foreach ([1, 2] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 20000, 'Dispensa de Licitação', $L14); }
$r = $novo(93); foreach ([3, 4] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 20000, 'Dispensa de Licitação', $L14); }
$ligar(92, 93, 'telefone', '(21) 99999-0000'); $ligar(92, 93, 'endereco', 'Rua Fictícia, 1');
$r = $novo(94); foreach ([1, 2] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 20000, 'Dispensa de Licitação', $L14); }
$r = $novo(95); foreach ([3, 4] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 20000, 'Dispensa de Licitação', $L14); }
$ligar(94, 95, 'socio', 'ANA (CPF ***123456**): Diretor em 71000094; Sócio em 71000095');
// Uma raiz passa sozinha (3 dispensas) e a ligada, com 1, soma ao grupo: só a ligada recebe o detalhe "junto com".
$r = $novo(96); foreach ([1, 2, 3] as $i) { fxSiga($r, 'UNID A', "2026-03-0$i", 25000, 'Dispensa de Licitação', $L14); }
$r = $novo(97); fxSiga($r, 'UNID A', '2026-03-05', 20000, 'Dispensa de Licitação', $L14);
$ligar(96, 97, 'socio', 'ANA (CPF ***123456**): Sócio em 71000096; Sócio em 71000097');
// F2: empresa só com valor (peso 0) fica fora da fila.
$r = $novo(100); fxSiga($r, 'UNID Z', '2026-03-01', 2000000, 'Pregão', $L14, 'N', 'Ativo', 'Contratação sem categoria');
$fi = array_column(Empresas::riscos()['itens'], null, 'raiz');
$contFp = Empresas::$contagemFracionamento;
$tem = static fn(int $n, string $fator): ?string => $fi[(string)$fx[$n]]['fatores'][$fator] ?? null;
checa('fracionamento: 8.666 em 2017, 14.133 em 2026 (sem acento e sem caixa; 2º grupo), sem regime antes e depois de 19/07/2018',
    [$tem(1, 'fracionamento'), $tem(3, 'fracionamento'), $tem(9, 'fracionamento'), $tem(10, 'fracionamento'), $fi[(string)$fx[1]]['pontos']],
    ['3 dispensas de limpeza na UNID A em 2017, somando R$ 21.000,00 (limite de compras e serviços de R$ 8.000,00 por contratação, Lei 8.666/1993); maior parcela 88% do limite; 2 dias entre a primeira e a última',
     '3 dispensas de limpeza na UNID A em 2026, somando R$ 90.000,00 (limite de compras e serviços de R$ 65.492,11 por contratação, Lei 14.133/2021); maior parcela 46% do limite; 2 dias entre a primeira e a última e mais 1',
     '3 dispensas de limpeza na UNID A em 2018, somando R$ 9.000,00 (limite de compras e serviços de R$ 8.000,00 por contratação, Lei 8.666/1993); maior parcela 38% do limite; 2 dias entre a primeira e a última',
     '3 dispensas de limpeza na UNID A em 2018, somando R$ 21.000,00 (limite de compras e serviços de R$ 17.600,00 por contratação, Lei 8.666/1993); maior parcela 40% do limite; 2 dias entre a primeira e a última', 20]);
checa('fracionamento: não pontua abaixo do limite, com emergencial, cancelada, Dispensa - Especial, estatal, acima do limite cada uma',
    array_map(fn($n) => $tem($n, 'fracionamento'), [2, 4, 5, 6, 7, 8, 11]), array_fill(0, 7, null));
checa('fracionamento de obras: 14.133 (150 mil > 130.984,20) e 8.666 (36 mil > 33 mil) pontuam; 120 mil, obra + 2 compras e 8.666 antes de 19/07/2018 não',
    [$tem(12, 'fracionamento'), $tem(13, 'fracionamento'), $tem(14, 'fracionamento'), $tem(15, 'fracionamento'), $tem(16, 'fracionamento')],
    ['3 dispensas de obras na UNID A em 2026, somando R$ 150.000,00 (limite de obras de R$ 130.984,20 por contratação, Lei 14.133/2021); maior parcela 38% do limite; 2 dias entre a primeira e a última', null, null,
     '3 dispensas de obras na UNID A em 2018, somando R$ 36.000,00 (limite de obras de R$ 33.000,00 por contratação, Lei 8.666/1993); maior parcela 36% do limite; 2 dias entre a primeira e a última', null]);
checa('limiteDispensa: obras e compras, 14.133 por ano e 8.666 antes e depois de 19/07/2018', [Empresas::limiteDispensa(true, '2022-12-31', true), Empresas::limiteDispensa(true, '2023-06-01', true),
    Empresas::limiteDispensa(true, '2024-06-01', true), Empresas::limiteDispensa(true, '2025-06-01', true), Empresas::limiteDispensa(true, '2026-12-31', true),
    Empresas::limiteDispensa(false, '2018-07-18', true), Empresas::limiteDispensa(false, '2018-07-19', true), Empresas::limiteDispensa(true, '2026-01-01', false), Empresas::limiteDispensa(false, '2018-07-19', false)],
    [100000.00, 114416.65, 119812.02, 125451.15, 130984.20, 15000.00, 33000.00, 65492.11, 17600.00]);
checa('concentração: 60% da UNID C pontua; 2 fornecedores, fatia menor e inexigibilidade não',
    [$tem(20, 'concentracao'), $tem(21, 'concentracao'), $tem(22, 'concentracao'), $tem(23, 'concentracao'), $tem(24, 'concentracao'), $tem(25, 'concentracao')],
    ['60% de R$ 10.000.000,00 na UNID C em 2026', null, null, null, null, null]);
checa('escalada: 10 meses pontua; 30 meses, outra unidade, cancelada e abaixo de R$ 1 milhão não',
    [$tem(30, 'escalada'), $tem(31, 'escalada'), $tem(32, 'escalada'), $tem(33, 'escalada'), $tem(34, 'escalada'), $tem(35, 'escalada')],
    ['R$ 50.000,00 em 10/01/2025, depois R$ 1.500.000,00 em 10/11/2025, na UNID E', null, null, null, null, null]);
checa('os três fatores novos somam com os outros grupos e valem 20, 10 e 10 (valor não soma)', [Empresas::PESOS['fracionamento'][0], Empresas::PESOS['concentracao'][0], Empresas::PESOS['escalada'][0],
    Empresas::pontuar(['fracionamento' => 'x', 'concentracao' => 'x', 'escalada' => 'x', 'valor_alto' => 'x', 'valor_medio' => 'x'])], [20, 10, 10, 40]);
checa('fracionamento por ramo: água mineral (genérica) + limpeza e alimentação + limpeza do mesmo fornecedor não somam',
    [$tem(80, 'fracionamento'), $tem(81, 'fracionamento'), isset($fi[(string)$fx[80]]), isset($fi[(string)$fx[81]])], [null, null, false, false]);
checa('fracionamento por ramo: 3 de limpeza pontuam e as 2 de objeto genérico ficam fora da soma',
    $tem(82, 'fracionamento'), '3 dispensas de limpeza na UNID A em 2026, somando R$ 90.000,00 (limite de compras e serviços de R$ 65.492,11 por contratação, Lei 14.133/2021); maior parcela 46% do limite; 2 dias entre a primeira e a última');
checa('fracionamento: linha igual ao teto não é candidata; soma exatamente igual ao teto pontua',
    [$tem(83, 'fracionamento'), str_contains((string)$tem(84, 'fracionamento'), 'somando R$ 65.492,11 (limite de compras e serviços de R$ 65.492,11')], [null, true]);
checa('fracionamento em centavos: 3 x 21.830,71 = 65.492,13 passa; 3 x 21.830,70 = 65.492,10 não',
    [str_contains((string)$tem(85, 'fracionamento'), 'somando R$ 65.492,13'), $tem(86, 'fracionamento')], [true, null]);
checa('limiteDispensa: 14.133 depois de 2026 é null (não avaliável); 2026 continua com limite; 8.666 não depende do ano',
    [Empresas::limiteDispensa(true, '2027-03-01', false), Empresas::limiteDispensa(true, '2027-03-01', true), Empresas::limiteDispensa(true, '2026-12-31', false), Empresas::limiteDispensa(false, '2030-01-01', false)],
    [null, null, 65492.11, 17600.00]);
checa('fracionamento: linhas de 2027 ficam fora (não avaliável) e as de objeto genérico são contadas', [$tem(87, 'fracionamento'), $contFp['sem_limite'] >= 3, $contFp['objeto_generico'] >= 2], [null, true, true]);
checa('fracionamento societário: duas raízes com dono em comum recebem o mesmo fator, com a outra no detalhe e o dono em comum',
    [$tem(90, 'fracionamento'), $tem(91, 'fracionamento')],
    ['4 dispensas de limpeza na UNID A em 2026, somando R$ 80.000,00 junto com FX EMPRESA 91 LTDA (dono em comum) (limite de compras e serviços de R$ 65.492,11 por contratação, Lei 14.133/2021); maior parcela 31% do limite; 3 dias entre a primeira e a última',
     '4 dispensas de limpeza na UNID A em 2026, somando R$ 80.000,00 junto com FX EMPRESA 90 LTDA (dono em comum) (limite de compras e serviços de R$ 65.492,11 por contratação, Lei 14.133/2021); maior parcela 31% do limite; 3 dias entre a primeira e a última']);
checa('fracionamento societário: só contato (telefone, endereço) ou só diretor em comum não liga ninguém',
    [$tem(92, 'fracionamento'), $tem(93, 'fracionamento'), $tem(94, 'fracionamento'), $tem(95, 'fracionamento')], [null, null, null, null]);
checa('fracionamento societário: quem já passava sozinha fica com o detalhe próprio; a ligada recebe o do grupo, "junto com" a outra',
    [$tem(96, 'fracionamento'), str_contains((string)$tem(97, 'fracionamento'), 'somando R$ 95.000,00 junto com FX EMPRESA 96 LTDA (dono em comum)'), $contFp['grupos_ligados'] >= 2],
    ['3 dispensas de limpeza na UNID A em 2026, somando R$ 75.000,00 (limite de compras e serviços de R$ 65.492,11 por contratação, Lei 14.133/2021); maior parcela 38% do limite; 2 dias entre a primeira e a última', true, true]);
checa('F2: empresa só com valor (peso 0) fica fora da fila, e o peso do valor é 0 nos dois scores',
    [isset($fi[(string)$fx[100]]), Empresas::PESOS['valor_alto'][0], Empresas::PESOS['valor_medio'][0], Empresas::PESOS_CONTRATO['valor_alto'][0], Empresas::PESOS_CONTRATO['valor_medio'][0],
     Empresas::pontuar(['valor_alto' => 'x']), Empresas::pontuarContrato(['valor_medio' => 'x', 'valor_alto' => 'y'])], [false, 0, 0, 0, 0, 0, 0]);
checa('F2: o fracionamento ainda soma 20 e o item da fila guarda as perguntas respondidas', [Empresas::pontuar(['fracionamento' => 'x']), $fi[(string)$fx[1]]['perguntas'], $fi[(string)$fx[1]]['nivel']], [20, ['A'], 'baixo']);
// Três perguntas e convergência (F2).
$mapaOk = static fn(array $pesos, array $mapa): array => [array_keys(array_diff_key($pesos, $mapa)), array_keys(array_diff_key($mapa, $pesos)),
    array_values(array_filter($mapa, static fn($p) => $p !== null && !isset(Empresas::PERGUNTAS[$p])))];
checa('três perguntas: todo fator de PESOS e de PESOS_CONTRATO tem pergunta (A, B, C ou null), sem sobra', [$mapaOk(Empresas::PESOS, Empresas::PERGUNTAS_EMPRESA), $mapaOk(Empresas::PESOS_CONTRATO, Empresas::PERGUNTAS_CONTRATO)],
    [[[], [], []], [[], [], []]]);
checa('roteiro (F3): todo fator de PESOS e de PESOS_CONTRATO tem roteiro de três textos não vazios, sem sobra',
    [array_keys(array_diff_key(Empresas::PESOS, Empresas::ROTEIRO['empresa'])), array_keys(array_diff_key(Empresas::ROTEIRO['empresa'], Empresas::PESOS)),
     array_keys(array_diff_key(Empresas::PESOS_CONTRATO, Empresas::ROTEIRO['contrato'])), array_keys(array_diff_key(Empresas::ROTEIRO['contrato'], Empresas::PESOS_CONTRATO)),
     array_filter(array_merge(...array_values(Empresas::ROTEIRO)), static fn($r) => count($r) !== 3 || in_array('', array_map('trim', $r), true))],
    [[], [], [], [], []]);
checa('três perguntas: as respostas do usuário (fracionamento A; sanção B; concentração C; valor sem pergunta)',
    [Empresas::PERGUNTAS_EMPRESA['fracionamento'], Empresas::PERGUNTAS_EMPRESA['sancao_vigente'], Empresas::PERGUNTAS_EMPRESA['heterogeneo'], Empresas::PERGUNTAS_EMPRESA['concentracao'], Empresas::PERGUNTAS_EMPRESA['valor_alto'], Empresas::PERGUNTAS_EMPRESA['cnpj_divergente'],
     Empresas::PERGUNTAS_CONTRATO['prazo_curto'], Empresas::PERGUNTAS_CONTRATO['empresa_medio'], Empresas::PERGUNTAS_CONTRATO['pago_acima'], Empresas::PERGUNTAS_CONTRATO['rescindido']],
    ['A', 'B', 'B', 'C', null, null, 'A', null, 'C', null]);
checa('pergunta C separada de preço (12/12/2026): chaves A/B/C intactas, texto por escopo, nenhum "caro", preço sem letra; perguntas e nível dos mesmos fatores não mudam', [
    array_keys(Empresas::PERGUNTAS), array_keys(Empresas::PERGUNTAS_TEXTO['empresa']), array_keys(Empresas::PERGUNTAS_TEXTO['contrato']),
    stripos(json_encode([Empresas::PERGUNTAS, Empresas::PERGUNTAS_TEXTO], JSON_UNESCAPED_UNICODE), 'caro'), isset(Empresas::PERGUNTAS['P']), Empresas::PERGUNTA_PRECO,
    Empresas::perguntasDe(['concentracao' => 'x', 'sancao_vigente' => 'y', 'fracionamento' => 'z'], 'empresa'), Empresas::letrasPerguntas(['pago_acima' => 'x', 'sancionada_na_assinatura' => 'y'], 'contrato'),
    Empresas::nivelRisco(60), Empresas::nivelRisco(25)], [
    ['A', 'B', 'C'], ['A', 'B', 'C'], ['A', 'B', 'C'], false, false, 'Há preço comparável para o mesmo item?',
    ['A' => ['fracionamento'], 'B' => ['sancao_vigente'], 'C' => ['concentracao']], ['B', 'C'],
    'alto', 'medio']);
checa('perguntasDe: agrupa por pergunta (lista ou fator => detalhe), ignora contexto', [Empresas::perguntasDe(['fracionamento', 'sucessao', 'valor_alto'], 'empresa'), Empresas::perguntasDe(['pago_acima' => 'x', 'empresa_alto' => 'y'], 'contrato'),
    Empresas::letrasPerguntas(['escalada' => 'x', 'situacao' => 'y'], 'empresa'), Empresas::letrasPerguntas(['valor_medio' => 'x'], 'empresa')],
    [['A' => ['fracionamento'], 'B' => [], 'C' => []], ['A' => [], 'B' => [], 'C' => ['pago_acima']], ['B', 'C'], []]);
checa('nivel: 60 pontos só com fatores B é médio; com A + B é alto; sanção vigente (violação objetiva) é alto mesmo sozinha',
    [Empresas::nivel(60, ['socio_sancionado' => 'x', 'servidor_mesmo' => 'y'], 'empresa'), Empresas::nivel(60, ['socio_sancionado' => 'x', 'fracionamento' => 'y'], 'empresa'),
     Empresas::nivel(60, ['sancao_vigente' => 'x'], 'empresa'), Empresas::nivel(60, ['escalada' => 'x', 'concentracao' => 'y'], 'empresa'), Empresas::nivel(60, ['concentracao' => 'x', 'socio_sancionado' => 'y'], 'empresa')],
    ['medio', 'alto', 'alto', 'medio', 'alto']);
checa('nivel: abaixo de 50 vale a faixa dos pontos (49 e 25 médio, 24 baixo); a lista de fatores também aceita chaves soltas',
    [Empresas::nivel(49, ['sancao_vigente'], 'empresa'), Empresas::nivel(25, [], 'empresa'), Empresas::nivel(24, [], 'empresa'), Empresas::nivel(50, ['fracionamento', 'servidor'], 'empresa')], ['medio', 'medio', 'baixo', 'alto']);
checa('nivel de contrato: sancionada na assinatura + empresa de risco alto (50, só B) é alto pela violação objetiva; só empresa_alto (contexto) com 55 é médio; emergencial irregular é violação',
    [Empresas::nivel(50, ['sancionada_na_assinatura' => 'x', 'empresa_alto' => 'y'], 'contrato'), Empresas::nivel(55, ['empresa_alto' => 'y'], 'contrato'),
     Empresas::nivel(50, ['emergencial_irregular' => 'x'], 'contrato'), Empresas::nivel(50, ['emergencial_irregular' => 'x'], 'empresa'), Empresas::nivel(55, ['emergencial' => 'x', 'pago_acima' => 'y'], 'contrato')],
    ['alto', 'medio', 'alto', 'medio', 'alto']);
checa('nivelRisco continua sendo a faixa por pontos (pn_limites depende dela)', [Empresas::nivelRisco(50), Empresas::nivelRisco(49), Empresas::nivelRisco(25), Empresas::nivelRisco(24)], ['alto', 'medio', 'medio', 'baixo']);
// Fornecedor heterogêneo (R048): objetos reais do SIGA classificados por categoriaObjeto.
checa('categoriaObjeto: casos reais, prioridade pela ordem e genéricos',
    array_map([Empresas::class, 'categoriaObjeto'], ['Aquisição de medicamentos diversos.', 'AQUISIÇÃO DE PAPEL HIGIÊNICO', 'FEIRA EXPO-RELIGIÃO 2019', 'Aquisição de Softwares',
        'PEDIDO DE EMPENHO', 'Aquisição com instalação de carpete para o auditório', 'Contratação da prestação do serviço de capacitação para 11 servidores',
        'CONTRATAÇÃO DE CLÍNICA ESPECIALIZADA EM RADIODIAGNÓSTICO', 'Renovação de assinatura do Jornal Folha de São Paulo', 'AQUISIÇÃO DE CANETAS MARCA TEXTO E OUTROS',
        'Aquisição de luvas e uniformes para obra', 'Serviço de limpeza e conservação predial', 'Curso de gestão de obras', '', null, 'SOLICITAÇÃO DE COMPRA']),
    ['saude', 'limpeza', 'eventos', 'informatica', null, 'predial', 'capacitacao', 'saude', 'comunicacao', 'escritorio', 'saude', 'limpeza', 'obras', null, null, null]);
checa('categoria: radical no início de palavra e sem mão de obra', [Empresas::categoriaObjeto('Fornecimento de mão de obra terceirizada de limpeza'), Empresas::categoriaObjeto('Gestão de recursos humanos'), Empresas::categoriaObjeto('Mão de obra de apoio administrativo'), Empresas::categoriaObjeto('AQUISIÇÃO DE MEDICAMENTOS')], ['limpeza', null, null, 'saude']);
$O = ['saude' => 'Aquisição de medicamentos', 'obras' => 'Obra de reforma', 'eventos' => 'Festival de música', 'informatica' => 'Aquisição de software',
    'limpeza' => 'Serviço de limpeza', 'veiculos' => 'Aquisição de pneus', 'escritorio' => 'Compra de canetas', 'nulo' => 'PEDIDO DE EMPENHO'];
$hetero = static function (int $n, array $q) use ($novo, $O): void {   // $q: categoria => quantidade de contratos com o objeto dela
    $r = $novo($n); $i = 0;
    foreach ($q as $c => $qtd) { for ($j = 0; $j < $qtd; $j++) { fxSiga($r, 'UNID H', '2026-0' . (1 + $i++ % 9) . '-01', 1000, 'Pregão', 'Lei 14.133/2021', 'N', 'Ativo', $O[$c]); } }
};
$hetero(40, ['saude' => 5, 'obras' => 5, 'eventos' => 4, 'informatica' => 3, 'limpeza' => 3]);                                 // 20 em 5, maior 25%: pontua (o mínimo exato)
$hetero(41, ['saude' => 5, 'obras' => 5, 'eventos' => 5, 'informatica' => 5]);                                                    // 20 em 4: não
$hetero(42, ['saude' => 25, 'obras' => 4, 'eventos' => 2, 'informatica' => 2, 'limpeza' => 2]);                                   // 35 em 5, 25 numa só (71%): não
$hetero(43, ['saude' => 24, 'obras' => 3, 'eventos' => 3, 'informatica' => 3, 'limpeza' => 2]);                                   // 35 em 5, 69%: pontua
$hetero(44, ['saude' => 5, 'obras' => 4, 'eventos' => 4, 'informatica' => 2, 'limpeza' => 2, 'veiculos' => 2]);                  // 19 em 6: não (calibragem 4: o mínimo era 8)
$hetero(45, ['saude' => 14, 'obras' => 6, 'eventos' => 2, 'informatica' => 2, 'limpeza' => 2, 'veiculos' => 2, 'escritorio' => 2, 'nulo' => 5]); // 30 em 7 (genéricos não contam), 5 maiores no detalhe
$hetero(46, ['saude' => 2, 'obras' => 2, 'eventos' => 2, 'informatica' => 1, 'limpeza' => 1]);                                   // 8 em 5: pontuava até 26/11/2026 (mínimo 8), agora não
$fi = array_column(Empresas::riscos()['itens'], null, 'raiz');
$tem = static fn(int $n, string $fator): ?string => $fi[(string)$fx[$n]]['fatores'][$fator] ?? null;
checa('heterogêneo (calibragem 4, mínimo 20): 20 em 5 áreas pontua (e 24 de 35 = 69% numa só); 8 em 5, 19 em 6, 20 em 4 e 71% numa só não; genéricos não contam e o detalhe traz as 5 maiores',
    [$tem(40, 'heterogeneo'), $tem(41, 'heterogeneo'), $tem(42, 'heterogeneo'), $tem(43, 'heterogeneo'), $tem(44, 'heterogeneo'), $tem(45, 'heterogeneo'), $tem(46, 'heterogeneo')],
    ['20 contratos em 5 áreas: saúde 5, obras 5, eventos 4, informática 3, limpeza 3', null, null,
     '35 contratos em 5 áreas: saúde 24, obras 3, eventos 3, informática 3, limpeza 2', null,
     '30 contratos em 7 áreas: saúde 14, obras 6, eventos 2, informática 2, limpeza 2, ...', null]);
checa('calibragem 4: detalheHeterogeneo, mínimo de 20 contratos', [Empresas::detalheHeterogeneo(['saude' => 4, 'obras' => 4, 'eventos' => 4, 'informatica' => 4, 'limpeza' => 3]) === null,
    Empresas::detalheHeterogeneo(['saude' => 4, 'obras' => 4, 'eventos' => 4, 'informatica' => 4, 'limpeza' => 4]) !== null], [true, true]);
checa('heterogêneo vale 8 e soma com os outros grupos', [Empresas::PESOS['heterogeneo'][0], Empresas::pontuar(['heterogeneo' => 'x', 'escalada' => 'x'])], [8, 18]);
// Registro de falsos positivos por caso (migração 044): marcar tira o fator da conta e o mantém visível; desfazer o devolve.
$versao = new ReflectionMethod(Empresas::class, 'versaoRiscos');
$linhasFp = static fn(): int => (int)Banco::valor('SELECT COUNT(*) FROM risco_revisao');
$lanca = static function (callable $f): string { try { $f(); return 'sem erro'; } catch (InvalidArgumentException $e) { return $e->getMessage(); } };
$motivoOk = 'Fator não se aplica: conferido no processo.';
$alfaFp = static fn(): array => array_column(Empresas::riscos()['itens'], null, 'raiz')['29962016'];
$a0 = $alfaFp();
$fatorE = array_key_first($a0['fatores']);
$v0 = $versao->invoke(null);
$rc0 = array_column(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], null, 'numero');
$c0 = $rc0['AD1/2025'];
checa('fp: o contrato do risco tem chave estável (entidade|processo|tipo|número)', [str_contains($c0['chave'], '|contrato|AD1/2025'), strlen($c0['chave']) <= 191, $c0['descartados']], [true, true, []]);
$n0 = $linhasFp();
checa('fp: validações lançam erro e não gravam',
    [$lanca(fn() => Empresas::marcarFalsoPositivo('pessoa', '29962016', $fatorE, $motivoOk, 'ana')),
     $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '2996201', $fatorE, $motivoOk, 'ana')),
     $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', 'inventado', $motivoOk, 'ana')),
     $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', 'aditivo_apos_fim', $motivoOk, 'ana')),   // fator de contrato num alvo empresa
     $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', $fatorE, '  curto  ', 'ana')),
     $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', $fatorE, str_repeat('x', 1001), 'ana')),
     $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', $fatorE, $motivoOk, '  ')),
     $lanca(fn() => Empresas::marcarFalsoPositivo('contrato', '', 'aditivo_apos_fim', $motivoOk, 'ana')),
     $lanca(fn() => Empresas::marcarFalsoPositivo('contrato', str_repeat('x', 192), 'aditivo_apos_fim', $motivoOk, 'ana')),
     $linhasFp()],
    ['Alvo inválido.', 'Chave inválida.', 'Fator inexistente.', 'Fator inexistente.', 'O motivo precisa ter de 15 a 1000 caracteres.',
     'O motivo precisa ter de 15 a 1000 caracteres.', 'Autor ausente.', 'Chave inválida.', 'Chave inválida.', $n0]);
Empresas::marcarFalsoPositivo('empresa', '29962016', $fatorE, $motivoOk, 'ana');
$a1 = $alfaFp();
checa('fp empresa: o fator sai de fatores e entra em descartados, com motivo e autor; o alvo continua na lista; os pontos refletem',
    [isset($a1['fatores'][$fatorE]), $a1['descartados'][$fatorE]['detalhe'] === $a0['fatores'][$fatorE], $a1['descartados'][$fatorE]['motivo'], $a1['descartados'][$fatorE]['autor'],
     $a1['pontos'] === Empresas::pontuar($a1['fatores']), $a1['pontos'] < $a0['pontos'] || $a0['pontos'] === 100],
    [false, true, $motivoOk, 'ana', true, true]);
checa('fp empresa: a versão do cache muda ao marcar', $versao->invoke(null) !== $v0, true);
checa('fp: duplicata ativa é recusada sem gravar', [$lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', $fatorE, $motivoOk, 'bia')), $linhasFp()],
    ['Este fator já está marcado como falso positivo.', $n0 + 1]);
Empresas::marcarFalsoPositivo('contrato', $c0['chave'], 'aditivo_apos_fim', $motivoOk, 'ana');
$rcE = array_column(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], null, 'numero');
$c1 = $rcE['AD1/2025'];
checa('fp contrato: o fator sai, entra em descartados, os pontos caem e o contrato continua na lista',
    [isset($c1['fatores']['aditivo_apos_fim']), isset($c1['descartados']['aditivo_apos_fim']), $c1['pontos'] === Empresas::pontuarContrato($c1['fatores']), $c1['pontos'] < $c0['pontos']],
    [false, true, true, true]);
checa('fp contrato: outro contrato com o mesmo fator não é afetado', isset($rcE['AT2/2025']['fatores']['aditivo_apos_fim']) === isset($rc0['AT2/2025']['fatores']['aditivo_apos_fim']), true);
$id = (int)Banco::valor("SELECT id FROM risco_revisao WHERE alvo = 'empresa' AND revogado IS NULL");
checa('fp: desfazer exige motivo e marcação ativa',
    [$lanca(fn() => Empresas::revogarFalsoPositivo($id, 'curto', 'ana')), $lanca(fn() => Empresas::revogarFalsoPositivo(999999, $motivoOk, 'ana'))],
    ['O motivo precisa ter de 15 a 1000 caracteres.', 'Marcação inexistente ou já desfeita.']);
Empresas::revogarFalsoPositivo($id, 'Marcado por engano, o fator se aplica.', 'bia');
Empresas::revogarFalsoPositivo((int)Banco::valor("SELECT id FROM risco_revisao WHERE alvo = 'contrato' AND revogado IS NULL"), 'Marcado por engano, o fator se aplica.', 'bia');
$a2 = $alfaFp();
$c2 = array_column(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], null, 'numero')['AD1/2025'];
checa('fp: desfazer devolve o fator e os pontos, empresa e contrato; o histórico fica (revogado, por quem e por quê)',
    [$a2['pontos'] === $a0['pontos'], isset($a2['fatores'][$fatorE]), $a2['descartados'], $c2['pontos'] === $c0['pontos'], $c2['descartados'], $linhasFp(),
     Banco::valor('SELECT CONCAT(revogado_por, \'/\', motivo_revogacao) FROM risco_revisao WHERE id = ?', [$id]),
     $lanca(fn() => Empresas::revogarFalsoPositivo($id, $motivoOk, 'ana'))],
    [true, true, [], true, [], $n0 + 2, 'bia/Marcado por engano, o fator se aplica.', 'Marcação inexistente ou já desfeita.']);
checa('fp: depois de desfeito, dá para marcar de novo (nova linha)', [$lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', $fatorE, $motivoOk, 'ana')), $linhasFp()], ['sem erro', $n0 + 3]);
foreach (['11222333', '39726824'] as $raiz) { Empresas::marcarFalsoPositivo('empresa', $raiz, $fatorE, $motivoOk, 'ana'); }
$fp = Empresas::falsosPositivos([]);
$res = array_values(array_filter($fp['resumo'], static fn($r) => $r['alvo'] === 'empresa' && $r['fator'] === $fatorE))[0];
checa('fp: resumo por fator conta as ativas e destaca 3 ou mais; a lista traz ativas e desfeitas com o nome da empresa',
    [$res['ativos'], $res['destaque'], $fp['total'], count(Empresas::falsosPositivos(['situacao' => 'revogada'])['itens']), count(Empresas::falsosPositivos(['fator' => 'aditivo_apos_fim'])['itens']),
     array_column(array_filter($fp['itens'], static fn($l) => $l['chave'] === '29962016' && $l['ativa']), 'rotulo_alvo')],
    [3, true, $n0 + 5, 2, 1, ['OMEGA DIGITAL LTDA']]);
checa('fp: o CSV traz o motivo', str_contains(Empresas::falsosPositivosCsv(Empresas::falsosPositivos([])['itens']), $motivoOk), true);
// Em dúvida e consulta à IA (migração 045). A IA ajuda, não decide: dúvida não tira o fator; o pacote não leva pessoa nem CPF.
Banco::pdo()->exec('DELETE FROM risco_revisao');
$a0 = $alfaFp();
$vD = $versao->invoke(null);
$idD = Empresas::marcarDuvida('empresa', '29962016', $fatorE, 'Conferi: Fulana de Tal (CPF ***123456**, CPF 123.456.789-01) é só homônima do servidor.', 'ana');
$aD = $alfaFp();
checa('dúvida: o fator e os pontos não mudam, o fator entra em em_duvida (com o id) e a versão do cache muda',
    [$aD['pontos'] === $a0['pontos'], isset($aD['fatores'][$fatorE]), $aD['descartados'], isset($aD['em_duvida'][$fatorE]), $aD['em_duvida'][$fatorE]['id'] === $idD, $versao->invoke(null) !== $vD],
    [true, true, [], true, true, true]);
checa('dúvida: duplicada e falso positivo direto sobre dúvida são recusados', [$lanca(fn() => Empresas::marcarDuvida('empresa', '29962016', $fatorE, $motivoOk, 'bia')),
    $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', '29962016', $fatorE, $motivoOk, 'bia')), $lanca(fn() => Empresas::marcarDuvida('pessoa', '29962016', $fatorE, $motivoOk, 'bia')),
    $lanca(fn() => Empresas::marcarDuvida('empresa', '29962016', $fatorE, 'curto', 'bia')), $linhasFp()],
    ['Este fator já está em dúvida.', 'Este fator está em dúvida: decida a dúvida em vez de marcar direto.', 'Alvo inválido.', 'O motivo precisa ter de 15 a 1000 caracteres.', 1]);
checa('dúvida: não se desfaz como falso positivo', $lanca(fn() => Empresas::revogarFalsoPositivo($idD, $motivoOk, 'ana')), 'Marcação inexistente ou já desfeita.');
Empresas::marcarDuvida('contrato', $c0['chave'], 'aditivo_apos_fim', $motivoOk, 'ana');
$cD = array_column(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], null, 'numero')['AD1/2025'];
checa('dúvida de contrato: o fator e os pontos ficam, e vai para em_duvida', [$cD['pontos'] === $c0['pontos'], isset($cD['fatores']['aditivo_apos_fim']), $cD['descartados'], isset($cD['em_duvida']['aditivo_apos_fim'])], [true, true, [], true]);
// parecer da IA
checa('parecer: ferramenta, parecer e motivo são validados',
    [$lanca(fn() => Empresas::guardarParecer('empresa', '29962016', $fatorE, '  ', 'Parecer.', 'ana')), $lanca(fn() => Empresas::guardarParecer('empresa', '29962016', $fatorE, 'Ferramenta X', '   ', 'ana')),
     $lanca(fn() => Empresas::guardarParecer('empresa', '29962016', $fatorE, 'Ferramenta X', str_repeat('p', 20001), 'ana')), $lanca(fn() => Empresas::guardarParecer('empresa', '39726824', 'valor_medio', 'Ferramenta X', 'Parecer.', 'ana')),
     $lanca(fn() => Empresas::guardarParecer('empresa', '39726824', 'valor_medio', 'Ferramenta X', 'Parecer.', 'ana', 'curto')), $linhasFp()],
    ['Informe a ferramenta de IA (até 100 caracteres).', 'O parecer precisa ter de 1 a 20.000 caracteres.', 'O parecer precisa ter de 1 a 20.000 caracteres.',
     'O motivo precisa ter de 15 a 1000 caracteres.', 'O motivo precisa ter de 15 a 1000 caracteres.', 2]);
Empresas::guardarParecer('empresa', '29962016', $fatorE, 'Ferramenta X 1', 'O fator não parece se sustentar <b>x</b>.', 'ana');
$linhaD = Banco::um('SELECT * FROM risco_revisao WHERE id = ?', [$idD]);
checa('parecer: grava na dúvida ativa, com ferramenta, autor e data', [$linhaD['parecer_ia'], $linhaD['parecer_ferramenta'], $linhaD['parecer_por'], $linhaD['parecer_em'] !== null, $linhasFp()],
    ['O fator não parece se sustentar <b>x</b>.', 'Ferramenta X 1', 'ana', true, 2]);
Empresas::guardarParecer('empresa', '39726824', 'valor_medio', 'Ferramenta Y', 'Parecer sobre GAMA.', 'bia', $motivoOk);
checa('parecer: sem dúvida ativa, o motivo cria a dúvida junto', Banco::um("SELECT decisao, parecer_ia, autor FROM risco_revisao WHERE chave = '39726824' AND revogado IS NULL"),
    ['decisao' => 'duvida', 'parecer_ia' => 'Parecer sobre GAMA.', 'autor' => 'bia']);
// pacote para a IA: nenhuma pessoa nem CPF no texto nem nos dados; a legenda tem o nome real
$pk = Empresas::pacoteIa('empresa', '29962016', $fatorE, Empresas::riscos());
$json = json_encode($pk['dados'], JSON_UNESCAPED_UNICODE);
$sem = static fn(string $t): array => [str_contains($t, 'FULANA'), str_contains($t, 'Fulana'), str_contains($t, '123456'), str_contains($t, '789-01'), str_contains($t, '12345678901')];
checa('pacote da empresa: sem nome nem CPF da sócia no texto e nos dados; ela vira Pessoa A; a legenda a tem', [$sem($pk['texto']), $sem($json), str_contains($pk['texto'], 'Pessoa A'), str_contains($json, 'Pessoa A'), $pk['legenda']],
    [[false, false, false, false, false], [false, false, false, false, false], true, true, ['Pessoa A' => 'FULANA DE TAL']]);
checa('pacote da empresa: traz pergunta, fator com peso e fonte, empresa com CNPJ e Receita, outros fatores, fontes e cautelas; sem a legenda nos dados',
    [str_starts_with($pk['texto'], 'CONSULTA SOBRE UM INDÍCIO DE RISCO'), str_contains($pk['texto'], Empresas::PERGUNTA_IA), str_contains($pk['texto'], '+' . Empresas::PESOS[$fatorE][0] . ' pontos'),
     str_contains($pk['texto'], Empresas::PESOS[$fatorE][2]), str_contains($pk['texto'], '29.962.016/0001-67'), str_contains($pk['texto'], 'Situação na Receita'),
     str_contains($pk['texto'], '## Os outros fatores deste caso'), str_contains($pk['texto'], '## Fontes e datas dos dados'), str_contains($pk['texto'], Empresas::CAUTELAS_IA[0]),
     array_keys($pk['dados']) === ['A pergunta', 'O fator em exame', 'O caso: empresa', 'Os outros fatores deste caso', 'Fontes e datas dos dados', 'Casos parecidos já revisados (mesmo fator, outros alvos)', 'Cautelas'],
     str_contains($json, 'legenda')],
    [true, true, true, true, true, true, true, true, true, true, false]);
Empresas::marcarFalsoPositivo('empresa', '11222333', $fatorE, 'Parecido: o mesmo fator em outra empresa, nome de Fulana de Tal citado.', 'ana');
$pk2 = Empresas::pacoteIa('empresa', '29962016', $fatorE, Empresas::riscos());
checa('pacote: casos parecidos trazem decisão e data, sem o texto livre do outro caso (auditoria de 07/12/2026)',
    [str_contains($pk2['texto'], 'Parecido: o mesmo fator'), str_contains($pk2['texto'], 'Fulana'), str_contains($pk2['texto'], '(motivo não incluído: texto livre de outro caso)'), $sem($pk2['texto'])],
    [false, false, true, [false, false, false, false, false]]);
// revisões: falso positivo prevalece sobre dúvida gravada ao mesmo tempo; trava contra gravação simultânea (auditoria de 07/12/2026)
$fp = ['id' => 1, 'alvo' => 'empresa', 'chave' => '12345678', 'fator' => 'x', 'decisao' => 'falso_positivo'];
$du = ['id' => 2, 'alvo' => 'empresa', 'chave' => '12345678', 'fator' => 'x', 'decisao' => 'duvida'];
checa('revisões: com falso positivo e dúvida ativos, vale o falso positivo, em qualquer ordem',
    [Empresas::ativaPorFator([$fp, $du])['empresa']['12345678']['x']['id'], Empresas::ativaPorFator([$du, $fp])['empresa']['12345678']['x']['id'],
     Empresas::ativaPorFator([$du, ['id' => 3] + $du])['empresa']['12345678']['x']['id']], [1, 1, 3]);
$outra = new PDO('mysql:host=' . (getenv('DOERJ_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DOERJ_PORT') ?: '3306'), getenv('DOERJ_USER') ?: 'root', (string) getenv('DOERJ_SENHA'));
// GET_LOCK vale para o servidor MySQL inteiro (não por banco): serializa esta seção entre execuções simultâneas.
$serie = fopen(sys_get_temp_dir() . '/doerj_prova_trava_revisao.lock', 'c');
flock($serie, LOCK_EX);
$outra->query("SELECT GET_LOCK('risco_revisao:" . sha1('empresa|39726824|' . $fatorE) . "', 0)");
Empresas::$esperaTrava = 1;
$nTrava = $linhasFp();
checa('revisões: com a trava tomada por outra conexão, a gravação recusa sem gravar nada',
    [$lanca(fn() => Empresas::marcarDuvida('empresa', '39726824', $fatorE, $motivoOk, 'bia')), $linhasFp() === $nTrava],
    ['Outra revisão deste fator está sendo gravada agora. Tente de novo.', true]);
$outra->query("SELECT RELEASE_LOCK('risco_revisao:" . sha1('empresa|39726824|' . $fatorE) . "')");
flock($serie, LOCK_UN);
Empresas::$esperaTrava = 10;
$pkc = Empresas::pacoteIa('contrato', $c0['chave'], 'aditivo_apos_fim', Empresas::riscosContratos(Empresas::riscos(), $hoje));
checa('pacote do contrato: número, órgão, processo, histórico de instrumentos com data e título e a empresa; nenhuma pessoa',
    [str_contains($pkc['texto'], 'AD1/2025'), str_contains($pkc['texto'], '## O caso: contrato'), str_contains($pkc['texto'], '## A empresa do contrato'), str_contains($pkc['texto'], 'Instrumentos do histórico:'),
     count($pkc['dados']['O caso: contrato']['Instrumentos do histórico']) >= 1, $sem($pkc['texto']), $sem(json_encode($pkc['dados'], JSON_UNESCAPED_UNICODE))],
    [true, true, true, true, true, [false, false, false, false, false], [false, false, false, false, false]]);
checa('pacote: caso, fator ou alvo inexistentes lançam erro', [$lanca(fn() => Empresas::pacoteIa('empresa', '00000000', $fatorE, Empresas::riscos())), $lanca(fn() => Empresas::pacoteIa('empresa', '29962016', 'inventado', Empresas::riscos())),
    $lanca(fn() => Empresas::pacoteIa('pessoa', '29962016', $fatorE, Empresas::riscos())), $lanca(fn() => Empresas::pacoteIa('empresa', '29962016', 'sancao_vigente', ['itens' => [['raiz' => '29962016', 'fatores' => [], 'descartados' => []]]]))],
    ['Caso não encontrado no score.', 'Fator inexistente.', 'Alvo inválido.', 'O fator não aparece neste caso.']);
// pseudonimização (pura): nome no formato do vínculo, caixas e acentos diferentes, dois nomes, CPF mascarado e de 11 dígitos
[$ps, $leg] = Empresas::pseudonimizar('FULANA DE TAL (CPF ***123456**): Sócio-Administrador; fúlana  de tal e Beltrano Ñandú Silva, CPF 123.456.789-01 ou 12345678901 ou 123 456 78901 e ***.123.456-**. CNPJ 29.962.016/0001-67 e 29962016000167.',
    ['FULANA DE TAL', 'Beltrano Nandu Silva']);
checa('pseudonimizar: nenhum nome nem dígito de CPF sobra, o CNPJ fica e a legenda está certa',
    [$ps, $leg], ['Pessoa A (CPF [CPF omitido]): Sócio-Administrador; Pessoa A e Pessoa B, CPF [CPF omitido] ou [CPF omitido] ou [CPF omitido] e [CPF omitido]. CNPJ 29.962.016/0001-67 e 29962016000167.',
    ['Pessoa A' => 'FULANA DE TAL', 'Pessoa B' => 'Beltrano Nandu Silva']]);
checa('pseudonimizar: pseudônimo na ordem em que o nome aparece; nome parecido, mais longo ou sem nomes não quebra',
    [Empresas::pseudonimizar('Beltrano Silva, depois Fulana de Tal; Fulana de Talho fica; Fulana de Tal Souza é uma só.', ['Fulana de Tal', 'Fulana de Tal Souza', 'BELTRANO SILVA']),
     Empresas::pseudonimizar('Sem ninguém, CPF 111.222.333-44.', []), Empresas::pseudonimizar('Maria só.', ['Maria'])],
    [['Pessoa A, depois Pessoa B; Fulana de Talho fica; Pessoa C é uma só.', ['Pessoa A' => 'BELTRANO SILVA', 'Pessoa B' => 'Fulana de Tal', 'Pessoa C' => 'Fulana de Tal Souza']],
     ['Sem ninguém, CPF [CPF omitido].', []], ['Maria só.', []]]);
// decidir a dúvida: falso positivo (tira o fator e leva o parecer) e manter (só encerra)
checa('decidir: decisão, motivo e dúvida são validados', [$lanca(fn() => Empresas::decidirDuvida($idD, 'talvez', $motivoOk, 'bia')), $lanca(fn() => Empresas::decidirDuvida($idD, 'manter', 'curto', 'bia')),
    $lanca(fn() => Empresas::decidirDuvida(999999, 'manter', $motivoOk, 'bia')), $lanca(fn() => Empresas::decidirDuvida($idD, 'manter', $motivoOk, ' '))],
    ['Decisão inválida.', 'O motivo precisa ter de 15 a 1000 caracteres.', 'Dúvida inexistente ou já decidida.', 'Autor ausente.']);
$nAntes = $linhasFp();
Empresas::decidirDuvida($idD, 'falso_positivo', 'Conferido nos autos: o fator não se aplica.', 'bia');
$aF = $alfaFp();
$fpNovo = Banco::um("SELECT * FROM risco_revisao WHERE alvo = 'empresa' AND chave = '29962016' AND decisao = 'falso_positivo' AND revogado IS NULL");
$duvidaVelha = Banco::um('SELECT revogado IS NOT NULL AS r, revogado_por, motivo_revogacao, parecer_ia FROM risco_revisao WHERE id = ?', [$idD]);
checa('decidir como falso positivo: o fator sai dos pontos, o parecer vai junto, a dúvida é revogada (não apagada) e a decisão fica registrada',
    [isset($aF['fatores'][$fatorE]), $aF['descartados'][$fatorE]['motivo'], $aF['em_duvida'], $fpNovo['autor'], $fpNovo['parecer_ia'], $fpNovo['parecer_ferramenta'], $fpNovo['parecer_por'],
     (int)$duvidaVelha['r'], $duvidaVelha['revogado_por'], $duvidaVelha['motivo_revogacao'], $duvidaVelha['parecer_ia'] !== null, $linhasFp() - $nAntes,
     $lanca(fn() => Empresas::decidirDuvida($idD, 'manter', $motivoOk, 'bia'))],
    [false, 'Conferido nos autos: o fator não se aplica.', [], 'bia', 'O fator não parece se sustentar <b>x</b>.', 'Ferramenta X 1', 'ana', 1, 'bia', 'Conferido nos autos: o fator não se aplica.', true, 1, 'Dúvida inexistente ou já decidida.']);
checa('não cria dúvida nem guarda parecer com falso positivo ativo no mesmo fator', [$lanca(fn() => Empresas::marcarDuvida('empresa', '29962016', $fatorE, $motivoOk, 'bia')),
    $lanca(fn() => Empresas::guardarParecer('empresa', '29962016', $fatorE, 'Ferramenta X', 'Parecer.', 'bia', $motivoOk))], ['Este fator já está marcado como falso positivo.', 'Este fator já está marcado como falso positivo.']);
$idC = (int)Banco::valor("SELECT id FROM risco_revisao WHERE alvo = 'contrato' AND decisao = 'duvida' AND revogado IS NULL");
$nAntes = $linhasFp();
Empresas::decidirDuvida($idC, 'manter', 'Conferido: o fator se sustenta, segue valendo.', 'bia');
$cM = array_column(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], null, 'numero')['AD1/2025'];
checa('decidir "manter": só encerra a dúvida (nenhuma linha nova), o fator e os pontos seguem e o contrato sai de em_duvida',
    [$linhasFp() - $nAntes, isset($cM['fatores']['aditivo_apos_fim']), $cM['pontos'] === Empresas::pontuarContrato($cM['fatores']), $cM['em_duvida'], $cM['descartados'],
     Banco::valor('SELECT motivo_revogacao FROM risco_revisao WHERE id = ?', [$idC])],
    [0, true, true, [], [], 'Conferido: o fator se sustenta, segue valendo.']);
// página e CSV: filtro por decisão, dúvida não conta para "regra a revisar", CSV com decisão e parecer
$fp2 = Empresas::falsosPositivos(['decisao' => 'duvida', 'situacao' => 'ativa']);
checa('fila de dúvidas: filtro por decisão, contagem de abertas e dúvida fora do resumo de regra a revisar',
    [count($fp2['itens']), $fp2['itens'][0]['chave'], $fp2['itens'][0]['tem_parecer'], $fp2['duvidas_abertas'], count(Empresas::falsosPositivos(['decisao' => 'duvida'])['itens']),
     array_sum(array_column(array_filter($fp2['resumo'], static fn($r) => $r['fator'] === 'valor_medio'), 'ativos'))],
    [1, '39726824', true, 1, 3, 0]);
$csvD = Empresas::falsosPositivosCsv(Empresas::falsosPositivos([])['itens']);
checa('fp: o CSV traz a decisão e se há parecer, sem o texto do parecer', [str_contains($csvD, ';"em dúvida";'), str_contains($csvD, ';"falso positivo";'), str_contains($csvD, ';decidida;'), str_contains($csvD, 'Parecer da IA'),
    str_contains($csvD, ';sim'), str_contains($csvD, 'Parecer sobre GAMA')], [true, true, true, true, true, false]);
// A1 e A4 (docs/falsos-positivos.md): natureza jurídica da Receita. Todas abertas pouco antes da primeira publicação e baixadas (entram na fila).
foreach ([['ente', '71111111000111', 'UNIVERSIDADE FICTICIA DO ESTADO', '1023'], ['consn', '72222222000122', 'ALFA CONSORCIADAS SA', '2151'], ['consp', '74444444000144', 'BETA CONSORCIO PUBLICO', '1210'],
    ['consnome', '73333333000133', 'CONSÓRCIO FICTÍCIO DE OBRAS', null], ['comum', '75555555000155', 'COMUM SERVICOS LTDA', '2062']] as [$id, $cnpj, $nome, $nat]) {
    ato($id, '2026-06-01'); inst($id, '77/2026', null, '2027-06-01', 'Contrato nº 77/2026');
    empresa($id, 'instrumento', $nome, strtolower($nome), $cnpj);
    Banco::pdo()->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social) VALUES (?,'2026-05-01','Baixada','RJ','2026-10',?,?)")->execute([substr($cnpj, 0, 8), $nat, $nome]);
}
$rn = Empresas::riscos();
$rnr = array_column($rn['itens'], null, 'raiz');
checa('A1: raiz com natureza 1xxx sai da fila e é contada (1023 e consórcio público 1210)', [isset($rnr['71111111']), isset($rnr['74444444']), $rn['excluidas_publicas']], [false, false, 2]);
checa('A4: consórcio pela natureza 2151 (nome sem "Consórcio") perde recém-aberta e fica pela situação', array_keys($rnr['72222222']['fatores']), ['situacao']);
checa('A4: consórcio pelo nome (sem natureza) continua valendo', array_keys($rnr['73333333']['fatores']), ['situacao']);
checa('A4: empresa comum recém-aberta mantém o fator', array_keys($rnr['75555555']['fatores']), ['situacao', 'recem_aberta']);
checa('natureza: 1xxx é administração; consórcio é 2151, 1210, 1228 ou nome; 2160 (grupo de sociedades) não é', [Empresas::ehAdministracaoPublica('1023'), Empresas::ehAdministracaoPublica('2062'), Empresas::ehAdministracaoPublica(null),
    Empresas::ehConsorcio('2151', 'X'), Empresas::ehConsorcio('1228', 'X'), Empresas::ehConsorcio(null, 'Consórcio Y'), Empresas::ehConsorcio('2160', 'Grupo Z'), Empresas::ehConsorcio(null, 'X Consórcio')],
    [true, false, false, true, true, true, false, false]);
// Mapa do painel (app/Mapa.php). Parte pura: o texto que cita município, tamanhos e frases.
checa('mapa: a capital só quando o texto diz município ou cidade do Rio de Janeiro', [Mapa::municipiosNoTexto('Manutenção de escolas no Município do Rio de Janeiro'), Mapa::municipiosNoTexto('Governo do Estado do Rio de Janeiro'), Mapa::municipiosNoTexto('cidade do Rio de Janeiro e Niterói')], [[3304557], [], [3304557, 3303302]]);
checa('mapa: município no texto (acento e caixa, "Rio de Janeiro" nunca, o mais longo primeiro, logradouro e título não contam)', [
    Mapa::municipiosNoTexto('Clínica de radiodiagnóstico para a região de Angra dos Reis'), Mapa::municipiosNoTexto('Serviço em todo o Estado do Rio de Janeiro'),
    Mapa::municipiosNoTexto('Obra de contenção em RIO BONITO'), Mapa::municipiosNoTexto('NITERÓI e macae'), Mapa::municipiosNoTexto('Rua Duque de Caxias, 100, Duque de Caxias'),
    Mapa::municipiosNoTexto('Hospital Dr. Resende'), Mapa::municipiosNoTexto('Búzios e Armação dos Búzios'), Mapa::municipiosNoTexto('Barra do Piraí'),
    Mapa::municipiosNoTexto('Varre-Sai, Rio das Ostras'), Mapa::municipiosNoTexto('Rio de Janeiro e Cabo Frio'), Mapa::municipiosNoTexto('')],
    [[3300100], [], [3304300], [3303302, 3302403], [3301702], [], [3300233], [3300308], [3306156, 3304524], [3300704], []]);
checa('mapa: raio por raiz quadrada em 5 tamanhos, faixas sem buraco, concentração e frase', [Mapa::raio(0, 10), Mapa::raio(1, 100), Mapa::raio(100, 100), Mapa::raio(25, 100),
    array_sum(array_map(static fn($f) => $f[1] - $f[0] + 1, Mapa::faixasDeRaio(100))), Mapa::concentracao(['A' => 5, 'B' => 3, 'C' => 1, 'D' => 1], 10), Mapa::juntar(['A', 'B', 'C']), Mapa::juntar(['A', 'B']), Mapa::juntar(['A'])],
    [0, 8, 30, 17, 100, ['k' => 3, 'pct' => 90, 'nomes' => ['A', 'B', 'C']], 'A, B e C', 'A e B', 'A']);
// Mapa: parte com banco. Sedes por município (Niterói, Cabo Frio, Macaé), um ente público com contrato emergencial que não pode aparecer,
// vínculos de endereço (um deles com o ente) e contratos localizados pela unidade do SIGA e pelo objeto.
foreach (['29962016' => [3303302, 'Niterói'], '75555555' => [3300704, 'Cabo Frio'], '73333333' => [3300704, 'Cabo Frio'], '72222222' => [3302403, 'Macaé'], '71111111' => [3302403, 'Macaé']] as $raiz => [$ibge, $nm]) {
    Banco::pdo()->prepare("UPDATE empresa_receita SET municipio_ibge = ?, municipio_nome = ?, uf = 'RJ' WHERE raiz = ?")->execute([$ibge, $nm, (string)$raiz]);
}
foreach (['71000001', '71000003'] as $raiz) {
    Banco::pdo()->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,municipio_ibge,municipio_nome) VALUES (?,'2010-01-01','Ativa','RJ','2026-10','2062',3302403,'Macaé')")->execute([$raiz]);
}
Banco::pdo()->exec("INSERT INTO empresa_vinculo (raiz_a,raiz_b,tipo,edicao) VALUES ('72222222','75555555','endereco','2026-10'),('73333333','75555555','endereco','2026-10'),('71111111','75555555','endereco','2026-10')");
Banco::pdo()->exec("UPDATE contratacao_instrumento SET processo = 'SEI-777/000001/2026' WHERE ato_id = 'ente'");
sigaContrato(9200, 'SEI-777/000001/2026', '71111111000111', 12000000, 20000000, 'Dispensa de Licitação', 'S');   // emergencial + pago acima (30, médio; o valor não soma)
sigaContrato(9201, 'SEI-260001/000202/2025', '29962016000167', 100000, 100000, 'Pregão Eletrônico', 'N');
Banco::pdo()->exec("UPDATE siga_contrato SET unidade = 'Hospital Estadual de Macaé' WHERE codigo IN (9200, 9201)");
Banco::pdo()->exec("UPDATE siga_contrato SET unidade = 'Almoxarifado Central' WHERE codigo = 9003");
Banco::pdo()->exec("UPDATE contratacao_instrumento SET objeto = 'Clínica para a região de Angra dos Reis' WHERE ato_id = 'rc1'");
$rE = Empresas::riscos();
$rC = Empresas::riscosContratos($rE, $hoje);
$cEnte = array_values(array_filter($rC['itens'], static fn($c) => $c['raiz'] === '71111111'));
checa('mapa: o contrato do ente público existe no score de contratos (a prova de que o mapa o deixa de fora é a seguinte)', [count($cEnte), in_array($cEnte[0]['nivel'] ?? '', ['alto', 'medio'], true)], [1, true]);
$mp = Mapa::calcular($rE, $rC);
$raizesDe = static fn(array $g): array => array_column($g['itens'] ?? [], 'raiz');
checa('mapa sedes: Niterói e Cabo Frio com uma empresa cada, sede em SP à parte, Macaé fora (ente excluído; consórcios são risco baixo)', [$mp['sedes']['por_mun'][3303302]['n'], $mp['sedes']['por_mun'][3300704]['n'],
    isset($mp['sedes']['por_mun'][3302403]), $mp['sedes']['fora_uf'], $mp['sedes']['sem_sede'], array_sum(array_column($mp['sedes']['por_mun'], 'n')) + 1 + $mp['sedes']['sem_sede'] === $mp['sedes']['total']],
    [1, 1, false, ['SP' => 1], 0, true]);
checa('mapa fracionamento: duas empresas em Macaé, as outras sem sede conhecida; mapa redes: Cabo Frio 2, Macaé 1, 2 pares (o par com o ente não conta)',
    [$mp['fracionamento']['por_mun'][3302403]['n'], $mp['fracionamento']['sem_sede'], $mp['redes']['por_mun'][3300704]['n'], $mp['redes']['por_mun'][3302403]['n'], $mp['redes']['pares'], $mp['redes']['total']],
    [2, 11, 2, 1, 2, 3]);   // sem sede: 4 do fracionamento antigo + 7 dos fixtures de 08/12/2026 (ramo, teto, centavos, ligadas)
checa('mapa execução: unidade do SIGA (Macaé) e objeto (Angra), nada do ente público, contrato sem local contado à parte', [array_column($mp['execucao']['por_mun'][3302403]['itens'], 'precisao'),
    array_column($mp['execucao']['por_mun'][3300100]['itens'], 'precisao'), in_array('71111111', array_merge(...array_map($raizesDe, $mp['execucao']['por_mun'])), true),
    $mp['execucao']['unidade'] + $mp['execucao']['objeto'] + $mp['execucao']['sem_local'] === $mp['execucao']['total'], $mp['execucao']['sem_local'] > 0],
    [['unidade'], ['objeto'], false, true, true]);
$ligA = array_values(array_filter($mp['longe']['linhas'], static fn($l) => $l['raiz'] === '29962016'));
checa('mapa longe: ALFA, sede em Niterói e contrato em Macaé; GAMA (sede em SP) não liga; no máximo 40', [count($ligA), $ligA[0]['de'] ?? null, $ligA[0]['para'] ?? null,
    count(array_filter($mp['longe']['linhas'], static fn($l) => $l['raiz'] === '39726824')), count($mp['longe']['linhas']) <= Mapa::MAX_LIGACOES], [1, 3303302, 3302403, 0, true]);
$vi = Mapa::visao($mp, 'sedes', 3300704);
checa('mapa visão: achados escritos (concentração e fora do RJ), município escolhido com a lista, camada e município inválidos caem no padrão', [count($vi['achados']) >= 3,
    str_contains(implode(' ', $vi['achados']), 'sede fora do RJ (SP)'), array_column($vi['selecionado']['itens'], 'raiz'), Mapa::camadaValida('x; DROP'), Mapa::municipioValido('3304557'), Mapa::municipioValido('9999999'), Mapa::municipioValido(['x'])],
    [true, true, ['75555555'], 'sedes', 3304557, null, null]);
$vu = Mapa::visao($mp, 'sedes', null, 'SP');
checa('mapa fora do RJ: a etiqueta "Sede em SP" abre a lista de SP; UF sem lista ou inválida não escolhe nada; município vence a UF',
    [$vu['selecionado']['nome'], $vu['selecionado']['n'], array_column($vu['selecionado']['itens'], 'raiz') === array_column($mp['sedes']['fora_itens']['SP'], 'raiz'), $vu['fora'][0][2],
     Mapa::visao($mp, 'sedes', null, 'AM')['selecionado'], Mapa::ufValida('sp'), Mapa::ufValida('SP'), Mapa::ufValida('sem'), Mapa::ufValida(['SP']), Mapa::visao($mp, 'sedes', 3300704, 'SP')['selecionado']['ibge'],
     Mapa::visao($mp, 'fracionamento', null, 'sem')['selecionado']['n'] === $mp['fracionamento']['sem_sede']],
    ['Sede em SP', 1, true, 'SP', null, null, 'SP', 'sem', null, 3300704, true]);
// A3: aditivo publicado sem número volta ao contrato principal (mesmo processo e raiz); com dois contratos numerados no processo, não junta.
ato('a3p', '2025-03-01'); instr('a3p', 'A3C/2025', 'SEI-260001/003001/2025', '2025-03-01', null, '2025-12-31', 'Contrato nº A3C/2025');
ato('a3a', '2026-02-20'); instr('a3a', null, 'SEI-260001/003001/2025', '2026-02-09', null, '2026-12-31', 'Termo Aditivo ao Contrato de 2025');   // 40 dias depois do fim, sem número
ato('a3q', '2025-03-01'); instr('a3q', 'A3D/2025', 'SEI-260001/003002/2025', '2025-03-01', null, '2025-12-31', 'Contrato nº A3D/2025');
ato('a3r', '2025-03-02'); instr('a3r', 'A3E/2025', 'SEI-260001/003002/2025', '2025-03-02', null, '2025-12-31', 'Contrato nº A3E/2025');
ato('a3b', '2026-02-20'); instr('a3b', null, 'SEI-260001/003002/2025', '2026-02-09', null, '2026-12-31', 'Termo Aditivo ao Contrato de 2025');   // ambíguo: dois contratos no processo
ato('a3c', '2026-02-20'); instr('a3c', null, 'SEI-260001/003001/2025', '2026-02-09', null, '2026-12-31', 'Ata de registro de preços');          // sem número, mas não é aditivo: fica à parte
foreach (['a3p', 'a3a', 'a3q', 'a3r', 'a3b', 'a3c'] as $a) { empresa($a, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); }
$rcA3 = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$a3 = array_column($rcA3['itens'], null, 'numero');
$semNumero = array_values(array_filter(array_merge($rcA3['itens'], $rcA3['contexto']), static fn($i) => ($i['numero'] ?? '') === ''));
checa('A3: o aditivo sem número junta ao principal (aditivo_apos_fim e 2 instrumentos); em processo com 2 contratos numerados não junta',
    [isset($a3['A3C/2025']['fatores']['aditivo_apos_fim']), $a3['A3C/2025']['instrumentos'], isset($a3['A3D/2025']['fatores']['aditivo_apos_fim']), isset($a3['A3E/2025']['fatores']['aditivo_apos_fim']), $rcA3['aditivos_juntados']],
    [true, 2, false, false, 1]);
checa('A3: continuam à parte (na fila ou no contexto) o aditivo ambíguo e a ata sem número', array_column($semNumero, 'processo'), ['SEI-260001/003002/2025', 'SEI-260001/003001/2025']);
checa('A3: juntarAditivosSemNumero não junta sem processo', Empresas::juntarAditivosSemNumero([['processo' => '', 'numero' => null, 'tipo' => 'contrato', 'instrumento' => 'Termo Aditivo', 'entidade_sistema' => 'x']])[1], 0);
Banco::pdo()->exec("DELETE FROM atos WHERE id IN ('a3p','a3a','a3q','a3r','a3b','a3c')");
// regras-fp-17: contratoCitado (número do contrato no título, depois no objeto) e a junção dos aditivos sem número por ele.
checa('regras-fp-17: contratoCitado lê N/AAAA do título (zeros à esquerda saem, ano de 2 dígitos vira 20AA) e recusa o que não é número de contrato',
    [Empresas::contratoCitado('Sexto Termo Aditivo ao Contrato de Gestão nº 003/2021'), Empresas::contratoCitado('Aditivo nº 15 ao Contrato CEDAE nº 032/2004 (DM)'),
     Empresas::contratoCitado('Segundo Termo Aditivo ao Contrato de Gestão 003/2021'), Empresas::contratoCitado('Termo Aditivo nº 01 ao Contrato 042/10'),
     Empresas::contratoCitado('Contrato IPEM/RJ n° 002/2021'), Empresas::contratoCitado('1º Termo Aditivo ao Contrato nº 18/014'),
     Empresas::contratoCitado('Termo Aditivo', 'prorrogação do Contrato nº 7/21'), Empresas::contratoCitado('Termo Aditivo ao Contrato de Gestão 10/03/2024'),
     Empresas::contratoCitado('Aditivo ao Contrato nº 5/2020', 'Contrato nº 9/2021')],
    ['3/2021', '32/2004', '3/2021', null, '2/2021', null, '7/2021', null, '5/2020']);
// (b) dois contratos numerados no processo: cada aditivo sem número cai no grupo do contrato que cita. (c) sem contrato numerado: o original lido sem número e três
// aditivos de 30 dias viram um só contrato (o original entra na sequência: são 3 diferenças de fim, logo 4 instrumentos).
ato('f7a', '2025-03-01'); instr('f7a', '0101/2025', 'SEI-260002/007001/2025', '2025-03-01', null, '2025-12-31', 'Contrato nº 0101/2025');
ato('f7b', '2025-03-02'); instr('f7b', '102/2025', 'SEI-260002/007001/2025', '2025-03-02', null, '2025-12-31', 'Contrato nº 102/2025');
ato('f7c', '2025-06-01'); instr('f7c', null, 'SEI-260002/007001/2025', '2025-06-01', null, '2026-06-30', '1º Termo Aditivo ao Contrato nº 101/2025');
ato('f7d', '2025-06-02'); instr('f7d', null, 'SEI-260002/007001/2025', '2025-06-02', null, '2026-06-30', '1º Termo Aditivo ao Contrato nº 102/25');
ato('f7e', '2025-06-03'); instr('f7e', null, 'SEI-260002/007001/2025', '2025-06-03', null, '2027-12-31', '2º Termo Aditivo ao Contrato nº 102/2025');
ato('f7f', '2025-02-01'); instr('f7f', null, 'SEI-260002/007002/2025', '2025-02-01', '2025-02-01', '2025-03-03', 'Contrato de Gestão nº 007/2021');
foreach ([3 => '2025-04-02', 4 => '2025-05-02', 5 => '2025-06-01'] as $n => $fimC) {
    ato('f7g' . $n, '2025-0' . ($n + 1) . '-01'); instr('f7g' . $n, null, 'SEI-260002/007002/2025', '2025-0' . ($n + 1) . '-01', null, $fimC, $n . 'º Termo Aditivo ao Contrato de Gestão nº 007/2021');
}
foreach (['f7a', 'f7b', 'f7c', 'f7d', 'f7e', 'f7f', 'f7g3', 'f7g4', 'f7g5'] as $a) { empresa($a, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); }
$rcF7 = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$f7 = array_column(array_merge($rcF7['itens'], $rcF7['contexto']), null, 'numero');
checa('regras-fp-17 (b): em processo com dois contratos numerados, cada aditivo sem número cai no contrato que cita (2 e 3 instrumentos), e nenhum fica à parte',
    [$f7['0101/2025']['instrumentos'] ?? null, $f7['102/2025']['instrumentos'] ?? null, count(array_filter(array_merge($rcF7['itens'], $rcF7['contexto']), static fn($i) => $i['processo'] === 'SEI-260002/007001/2025'))], [2, 3, 2]);
checa('regras-fp-17 (c): sem contrato numerado no processo, o original sem número e três aditivos do mesmo contrato citado viram um contrato, com prorrogacoes_curtas',
    [$f7['7/2021']['instrumentos'] ?? null, $f7['7/2021']['fatores']['prorrogacoes_curtas'] ?? null, count(array_filter(array_merge($rcF7['itens'], $rcF7['contexto']), static fn($i) => $i['processo'] === 'SEI-260002/007002/2025')), $rcF7['aditivos_juntados'] - $rcA3['aditivos_juntados']],
    [4, '3 prorrogações seguidas de 30, 30 e 30 dias', 1, 6]);
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'f7%'");
// (d) salvaguarda de aditivo_apos_fim (falso positivo #9): o 2º aditivo só se compara com o fim do 1º; sem fim lido no 1º, não há comparação.
ato('f8a', '2025-01-10'); instr('f8a', 'F8A/2025', 'SEI-260002/008001/2025', '2025-01-10', null, '2025-06-30', 'Contrato nº F8A/2025');
ato('f8b', '2025-06-25'); instr('f8b', 'F8A/2025', 'SEI-260002/008001/2025', '2025-06-20', null, null, '1º Termo Aditivo ao Contrato nº F8A/2025');
ato('f8c', '2025-09-20'); instr('f8c', 'F8A/2025', 'SEI-260002/008001/2025', '2025-09-15', null, '2025-12-31', '2º Termo Aditivo ao Contrato nº F8A/2025');
ato('f8d', '2025-01-10'); instr('f8d', 'F8B/2025', 'SEI-260002/008002/2025', '2025-01-10', null, '2025-06-30', 'Contrato nº F8B/2025');
ato('f8e', '2025-06-25'); instr('f8e', 'F8B/2025', 'SEI-260002/008002/2025', '2025-06-20', null, '2025-08-31', '1º Termo Aditivo ao Contrato nº F8B/2025');
ato('f8f', '2025-12-20'); instr('f8f', 'F8B/2025', 'SEI-260002/008002/2025', '2025-12-15', null, '2026-03-31', '2º Termo Aditivo ao Contrato nº F8B/2025');
foreach (['f8a', 'f8b', 'f8c', 'f8d', 'f8e', 'f8f'] as $a) { empresa($a, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167'); }
$f8 = array_column(array_merge(($rcF8 = Empresas::riscosContratos(Empresas::riscos(), $hoje))['itens'], $rcF8['contexto']), null, 'numero');
checa('regras-fp-17 (d): 2º aditivo depois do fim do 1º não ganha aditivo_apos_fim quando o 1º não tem fim lido; com fim lido no anterior continua ganhando',
    [isset($f8['F8A/2025']['fatores']['aditivo_apos_fim']), isset($f8['F8B/2025']['fatores']['aditivo_apos_fim'])], [false, true]);
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'f8%'");
// R003, prazo de propostas curto (PNCP): dias úteis (fim de semana, feriado nacional fixo, Sexta-feira Santa, Corpus Christi, 20/11 só desde 2024).
checa('diasUteis: sexta a segunda = 1; sexta a sábado seguinte = 5; mesmo dia ou invertido = 0', [Empresas::diasUteis('2026-03-06', '2026-03-09'), Empresas::diasUteis('2026-03-06', '2026-03-14'),
    Empresas::diasUteis('2026-03-06', '2026-03-06'), Empresas::diasUteis('2026-03-09', '2026-03-06'), Empresas::diasUteis('2026-03-06 10:00:00', '2026-03-09 09:00:00')], [1, 5, 0, 0, 1]);
checa('diasUteis: Tiradentes (21/04, fixo), Sexta-feira Santa (03/04/2026) e Corpus Christi (04/06/2026) não contam', [Empresas::diasUteis('2026-04-20', '2026-04-22'),
    Empresas::diasUteis('2026-04-02', '2026-04-06'), Empresas::diasUteis('2026-06-03', '2026-06-05')], [1, 1, 1]);
checa('diasUteis: 20/11 é feriado desde 2024, não em 2023; Páscoa de 2025 (20/04) leva a Sexta-feira Santa a 18/04', [Empresas::diasUteis('2023-11-17', '2023-11-20'), Empresas::diasUteis('2024-11-18', '2024-11-22'),
    Empresas::diasUteis('2025-04-17', '2025-04-21')], [1, 3, 0]);
function pncpCompra(string $n, string $proc, string $pub, ?string $abertura, ?string $enc, string $situacao = 'Divulgada no PNCP', ?string $objeto = 'Obra de reforma predial', ?float $homolog = null): void {
    Banco::pdo()->prepare('INSERT INTO pncp_compra (numero_controle,ano,sequencial,modalidade,modalidade_nome,processo,processo_digitos,objeto,valor_homologado,publicacao,abertura,encerramento,situacao,srp,coletado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute(['42498600000171-1-' . $n . '/2026', 2026, (int)$n, 6, 'Pregão - Eletrônico', $proc, preg_replace('/\D/', '', $proc), $objeto, $homolog, $pub, $abertura, $enc, $situacao, 0, '2026-10-23 06:00:00']);
}
$rcAntes = Empresas::riscosContratos(Empresas::riscos(), $hoje);
// Contratos do Diário (ALFA, risco alto por empresa), cada um com a compra do PNCP no mesmo processo.
foreach ([['pz5', 'PZ5/2026', '000501'], ['pz7', 'PZ7/2026', '000701'], ['pz8', 'PZ8/2026', '000801'], ['pzc', 'PZC/2026', '000901'], ['pzi', 'PZI/2026', '001001'], ['pzs', 'PZS/2026', '001101']] as [$id, $num, $seq]) {
    ato($id, '2025-06-02'); instr($id, $num, 'SEI-260001/' . $seq . '/2026', '2026-06-01', null, '2026-12-31', 'Contrato nº ' . $num, 0, 'Reforma do prédio da escola');
    empresa($id, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
}
// A6: o processo sozinho não casa. PZX: compra de medicamento e contrato de obra; PZG/PZH: objeto genérico, vale o valor homologado (0,5 a 2 vezes o do SIGA);
// PZN: genérico dos dois lados e sem valor na compra.
foreach ([['pzx', 'PZX/2026', '001201', 'Reforma do prédio da escola'], ['pzg', 'PZG/2026', '001301', 'Serviços diversos'], ['pzh', 'PZH/2026', '001401', 'Serviços diversos'], ['pzn', 'PZN/2026', '001501', 'Serviços diversos']] as [$id, $num, $seq, $obj]) {
    ato($id, '2025-06-02'); instr($id, $num, 'SEI-260001/' . $seq . '/2026', '2026-06-01', null, '2026-12-31', 'Contrato nº ' . $num, 0, $obj);
    empresa($id, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
}
sigaContrato(9101, 'SEI-260001/001301/2026', '29962016000167', 100000, 0, 'Pregão', 'N'); sigaContrato(9102, 'SEI-260001/001401/2026', '29962016000167', 100000, 0, 'Pregão', 'N');
sigaContrato(9103, 'SEI-260001/001501/2026', '29962016000167', 100000, 0, 'Pregão', 'N');
// 5 dias úteis (04/05 a 11/05/2026); no mesmo processo há outra compra de 20 dias: vale a de menor prazo.
pncpCompra('000005', 'SEI-260001/000501/2026', '2026-05-04 10:00:00', '2026-05-05 09:00:00', '2026-05-11 09:00:00');
pncpCompra('000006', 'SEI-260001/000501/2026', '2026-05-04 10:00:00', '2026-05-05 09:00:00', '2026-05-25 09:00:00');
pncpCompra('000007', 'SEI-260001/000701/2026', '2026-05-04 10:00:00', null, '2026-05-13 09:00:00');                        // 7 dias úteis: abaixo
pncpCompra('000008', 'SEI-260001/000801/2026', '2026-05-04 10:00:00', '2026-05-05 09:00:00', '2026-05-14 09:00:00');       // 8 dias úteis: no mínimo, não marca
pncpCompra('000009', 'SEI-260001/000901/2026', '2026-05-04 10:00:00', '2026-05-05 09:00:00', '2026-05-11 09:00:00', 'Cancelada');   // cancelada: ignora
pncpCompra('000010', 'SEI-260001/001001/2026', '2026-05-11 10:00:00', null, '2026-05-06 09:00:00');                       // encerramento antes da divulgação: ignora
pncpCompra('000012', 'SEI-260001/001201/2026', '2026-05-04 10:00:00', null, '2026-05-11 09:00:00', 'Divulgada no PNCP', 'Aquisição de medicamentos para a rede');   // outra área: não marca
pncpCompra('000013', 'SEI-260001/001301/2026', '2026-05-04 10:00:00', null, '2026-05-11 09:00:00', 'Divulgada no PNCP', 'Serviços de apoio', 120000.00);     // genérico, 1,2 vez o valor: marca
pncpCompra('000014', 'SEI-260001/001401/2026', '2026-05-04 10:00:00', null, '2026-05-11 09:00:00', 'Divulgada no PNCP', 'Serviços de apoio', 300000.00);     // genérico, 3 vezes o valor: não
pncpCompra('000015', 'SEI-260001/001501/2026', '2026-05-04 10:00:00', null, '2026-05-11 09:00:00', 'Divulgada no PNCP', 'Serviços de apoio');               // genérico e sem valor: não
pncpCompra('000011', 'SEI-999999/000001/2026', '2026-05-04 10:00:00', null, '2026-05-06 09:00:00');                       // sem contrato no Diário: não muda nada
Banco::pdo()->exec("INSERT INTO pncp_compra (numero_controle,processo_digitos,publicacao,abertura,encerramento,situacao,coletado) VALUES ('sem-datas','2600010011012026','2026-05-04 10:00:00',NULL,NULL,'Divulgada no PNCP','2026-10-23 06:00:00')");   // sem encerramento (PZS)
$rcPz = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$pz = [];
foreach ($rcPz['itens'] as $i) { $pz[$i['numero']] = $i; }
$fatPz = static fn(string $n): array => array_keys($pz[$n]['fatores'] ?? []);
checa('prazo_curto: 5 dias úteis casa por processo e pontua (15; empresa média é contexto); vale a compra de menor prazo', [in_array('prazo_curto', $fatPz('PZ5/2026'), true), $pz['PZ5/2026']['pontos'], $pz['PZ5/2026']['fatores']['prazo_curto'] ?? null],
    [true, 15, '5 dias úteis entre a divulgação (04/05/2026) e o fim das propostas (11/05/2026); mínimo legal de 8 (Lei 14.133, art. 55, I, a). PNCP 42498600000171-1-000005/2026; objeto compatível: área obras']);
checa('prazo_curto: 7 dias úteis marca (divulgação = a publicação, sem abertura); 8 dias úteis não', [in_array('prazo_curto', $fatPz('PZ7/2026'), true), in_array('prazo_curto', $fatPz('PZ8/2026'), true)], [true, false]);
checa('prazo_curto: compra cancelada, encerramento antes da divulgação e compra sem encerramento não marcam', [in_array('prazo_curto', $fatPz('PZC/2026'), true), in_array('prazo_curto', $fatPz('PZI/2026'), true), in_array('prazo_curto', $fatPz('PZS/2026'), true)], [false, false, false]);
checa('prazo_curto: compra sem contrato no Diário não muda nada (só PZ5 e PZ7 pontuam; o resto da fila fica igual)', [$rcPz['por_fator']['prazo_curto'] ?? 0, $rcPz['total'] - $rcAntes['total'], count($rcPz['itens']) - count($rcAntes['itens'])], [3, 10, 3]);   // os outros 7 só têm contexto e ficam fora da fila

checa('prazo_curto A6: objeto de outra área (medicamento x obra) não marca; genérico com valor homologado compatível marca; incompatível ou sem valor não',
    [in_array('prazo_curto', $fatPz('PZX/2026'), true), $pz['PZG/2026']['fatores']['prazo_curto'] ?? null, in_array('prazo_curto', $fatPz('PZH/2026'), true), in_array('prazo_curto', $fatPz('PZN/2026'), true)],
    [false, '5 dias úteis entre a divulgação (04/05/2026) e o fim das propostas (11/05/2026); mínimo legal de 8 (Lei 14.133, art. 55, I, a). PNCP 42498600000171-1-000013/2026; valor compatível', false, false]);
checa('compraCompativel: mesma área; áreas diferentes (mesmo com valor igual); genérico com valor de 0,5, 2 e 2,01 vezes; sem valor do contrato ou da compra',
    [Empresas::compraCompativel('Reforma de escola', 'Obra de pavimentação', null, null), Empresas::compraCompativel('Medicamentos', 'Obra de pavimentação', 100.0, 100.0),
     Empresas::compraCompativel(null, 'Obra', 50.0, 100.0), Empresas::compraCompativel('Serviços', null, 200.0, 100.0), Empresas::compraCompativel('Serviços', null, 201.0, 100.0),
     Empresas::compraCompativel('Serviços', 'Obra', 100.0, null), Empresas::compraCompativel('Serviços', 'Obra', null, 100.0)],
    ['objeto compatível: área obras', null, 'valor compatível', 'valor compatível', null, null, null]);
checa('prazo_curto: o peso e o grupo (fora de grupos: soma com os outros)', [Empresas::PESOS_CONTRATO['prazo_curto'][0], Empresas::pontuarContrato(['prazo_curto' => 'x', 'empresa_alto' => 'y'])], [15, 15]);
// A7 (regras-fp-18): pregão só de serviço (natureza_itens S no PNCP) tem mínimo de 10 dias úteis; material, mista e não coletada ficam em 8.
// Todas com 9 dias úteis (04/05 a 15/05/2026), menos PZV5: 7 dias com material.
foreach ([['pzv1', 'PZV1/2026', '001601', '000021', '2026-05-15 09:00:00', 'S'], ['pzv2', 'PZV2/2026', '001602', '000022', '2026-05-15 09:00:00', 'M'], ['pzv3', 'PZV3/2026', '001603', '000023', '2026-05-15 09:00:00', 'MS'],
          ['pzv4', 'PZV4/2026', '001604', '000024', '2026-05-15 09:00:00', null], ['pzv5', 'PZV5/2026', '001605', '000025', '2026-05-13 09:00:00', 'M']] as [$id, $num, $seq, $nc, $enc, $nat]) {
    ato($id, '2025-06-02'); instr($id, $num, 'SEI-260001/' . $seq . '/2026', '2026-06-01', null, '2026-12-31', 'Contrato nº ' . $num, 0, 'Reforma do prédio da escola');
    empresa($id, 'instrumento', 'ALFA LTDA', 'alfa ltda', '29962016000167');
    pncpCompra($nc, 'SEI-260001/' . $seq . '/2026', '2026-05-04 10:00:00', null, $enc);
    Banco::pdo()->prepare('UPDATE pncp_compra SET natureza_itens = ?, natureza_coletada = ? WHERE numero_controle = ?')->execute([$nat, $nat === null ? null : '2026-12-08 06:00:00', '42498600000171-1-' . $nc . '/2026']);
}
$pv = [];
foreach (Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'] as $i) { $pv[$i['numero']] = $i; }
$fatPv = static fn(string $n): bool => isset($pv[$n]['fatores']['prazo_curto']);
checa('prazo_curto A7: 9 dias úteis marca só quando os itens são todos serviço (S); M, MS e não coletada não marcam; 7 dias com M continua marcando',
    [$fatPv('PZV1/2026'), $fatPv('PZV2/2026'), $fatPv('PZV3/2026'), $fatPv('PZV4/2026'), $fatPv('PZV5/2026')], [true, false, false, false, true]);
checa('prazo_curto A7: o texto do serviço cita o mínimo de 10 e o art. 55, II, a; o de material continua com 8 e o art. 55, I, a',
    [$pv['PZV1/2026']['fatores']['prazo_curto'] ?? null, $pv['PZV5/2026']['fatores']['prazo_curto'] ?? null],
    ['9 dias úteis entre a divulgação (04/05/2026) e o fim das propostas (15/05/2026); mínimo legal de 10 para serviço comum (Lei 14.133, art. 55, II, a; itens declarados como serviço no PNCP). PNCP 42498600000171-1-000021/2026; objeto compatível: área obras',
     '7 dias úteis entre a divulgação (04/05/2026) e o fim das propostas (13/05/2026); mínimo legal de 8 (Lei 14.133, art. 55, I, a). PNCP 42498600000171-1-000025/2026; objeto compatível: área obras']);
checa('prazo_curto A7: o rótulo do peso e a constante do serviço', [Empresas::PRAZO_MINIMO_SERVICO_DIAS_UTEIS, str_contains(Empresas::PESOS_CONTRATO['prazo_curto'][1], '10 para serviço comum')], [10, true]);
// Filtro por processo: Diário + SIGA (CNPJ de 14 dígitos; CPF e documento mascarado nunca saem) e pistas de CNPJ na ficha sem CNPJ.
Banco::pdo()->exec("INSERT INTO siga_contrato (codigo,processo,processo_digitos,fornecedor,nome_normalizado,cnpj) VALUES (9301,'SEI-260001/000303/2026','2600010003032026','PESSOA FISICA TESTE','pessoa fisica teste','***123456**')");
$pp = Empresas::porProcesso('sei 260001/000303/2026');
checa('processo: SEI acha a empresa do Diário e os fornecedores do SIGA, sem CPF',
    [$pp['curto'], array_column($pp['diario'], 'cnpj'), array_column($pp['siga'], 'cnpj'), in_array('PESSOA FISICA TESTE', array_column($pp['siga'], 'fornecedor'), true)],
    [false, ['29962016000167'], ['29962016000167', '29962016000248', '39726824000189'], false]);
checa('processo: entrada só com dígitos dá o mesmo resultado; curta é recusada; sem resultado volta vazio',
    [Empresas::porProcesso('2600010003032026')['numero'], Empresas::porProcesso('1234567')['curto'], Empresas::porProcesso('99999999')['diario'], Empresas::porProcesso('99999999')['siga']],
    ['SEI-260001/000303/2026', true, [], []]);
ato('pista-1', '2026-05-01'); instr('pista-1', 'PI1/2026', 'SEI-260001/000303/2026', '2026-05-01', '2026-05-01', '2026-12-01', 'Contrato nº PI1/2026');
empresa('pista-1', 'instrumento', 'SEM CNPJ PISTA LTDA', 'sem cnpj pista ltda', null);
$pistas = Empresas::ficha('n-sem-cnpj-pista-ltda', $hoje)['pistas'];
checa('ficha sem CNPJ: pistas do SIGA no mesmo processo, sem CPF', [array_column($pistas, 'cnpj'), array_column($pistas, 'processos')[0], array_column($pistas, 'n'), $pistas[0]['de']],
    [['29962016000167', '29962016000248', '39726824000189'], ['SEI-260001/000303/2026'], [1, 1, 1], 1]);
checa('ficha com CNPJ não tem pistas', Empresas::ficha('29962016000167', $hoje)['pistas'], []);
Banco::pdo()->exec("DELETE FROM atos WHERE id = 'pista-1'"); Banco::pdo()->exec('DELETE FROM siga_contrato WHERE codigo = 9301');
// ExposiÃ§Ã£o por pasta (aba Ã“rgÃ£os): contadores de riscosContratos() e a conta pura de percentil, mediana e corte de 30.
$rcO = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$po = $rcO['por_orgao'];
$somaA = array_sum(array_column($po, 'avaliados'));
$somaFator = [];
foreach ($po as $o) { foreach ($o['fator'] as $k => $n) { $somaFator[$k] = ($somaFator[$k] ?? 0) + $n; } }
ksort($somaFator); $pf = $rcO['por_fator']; ksort($pf);
$indicio = count(array_filter($rcO['itens'], static fn($i) => in_array($i['nivel'], ['alto', 'medio'], true)));
checa('por_orgao: avaliados somam o total, fatores somam o por_fator, com_indicio soma os itens de nÃ­vel alto ou mÃ©dio',
    [$somaA === $rcO['total'], $somaFator === $pf, array_sum(array_column($po, 'com_indicio')) === $indicio], [true, true, true]);
$blocosOk = true;
foreach ($po as $o) {
    $blocosOk = $blocosOk && $o['periodos']['todos']['avaliados'] === $o['avaliados'] && $o['periodos']['todos']['fator'] === $o['fator'] && $o['top5'] === $o['periodos']['todos']['top5']
        && count($o['fornecedores']) <= 10 && $o['top5'] <= $o['avaliados'];
    $soma = 0;
    foreach ($o['periodos'] as $b => $x) { if ($b !== 'todos') { $blocosOk = $blocosOk && preg_match('/^(\d{4})-(\d{4})$/D', $b, $m) && (int)$m[1] >= 2007 && (int)$m[2] - (int)$m[1] === 3; $soma += $x['avaliados']; } }
    $blocosOk = $blocosOk && $soma <= $o['avaliados'];
}
checa('por_orgao: o total repete o bloco "todos", os blocos tÃªm quatro anos a partir de 2007 e nÃ£o passam do total', $blocosOk, true);
checa('blocoPeriodo: limites dos blocos, antes de 2007 e sem data sÃ³ entram no total',
    [Empresas::blocoPeriodo('2007-01-01'), Empresas::blocoPeriodo('2010-12-31'), Empresas::blocoPeriodo('2011-01-01'), Empresas::blocoPeriodo('2022-06-30'), Empresas::blocoPeriodo('2023-01-01'),
        Empresas::blocoPeriodo('2026-12-31'), Empresas::blocoPeriodo('2027-01-01'), Empresas::blocoPeriodo('2006-12-31'), Empresas::blocoPeriodo(null), Empresas::blocoPeriodo('')],
    ['2007-2010', '2007-2010', '2011-2014', '2019-2022', '2023-2026', '2023-2026', '2027-2030', null, null, null]);
$mk = static fn(int $a, int $sanc, int $ind = 0, ?int $a2 = null) => ['nome' => 'P', 'avaliados' => $a, 'com_indicio' => $ind, 'fator' => ['sancionada_na_assinatura' => $sanc], 'top5' => 0,
    'periodos' => ['todos' => ['avaliados' => $a, 'com_indicio' => $ind, 'fator' => ['sancionada_na_assinatura' => $sanc], 'top5' => 0]]
        + ($a2 === null ? [] : ['2019-2022' => ['avaliados' => $a2, 'com_indicio' => 0, 'fator' => ['sancionada_na_assinatura' => 0], 'top5' => 0]])];
$sint = ['a' => $mk(100, 0), 'b' => $mk(100, 10), 'c' => $mk(100, 20), 'd' => $mk(100, 30), 'e' => $mk(29, 29), 'f' => $mk(30, 30), 'g' => $mk(100, 20, 0, 40)];
$ex = Empresas::exposicaoOrgaos($sint);
$pct = static fn(string $k) => $ex['pastas'][$k]['eixos']['sancao']['pct'];
checa('exposiÃ§Ã£o: percentil por posiÃ§Ã£o (empate no mais baixo), 30 contratos entram e 29 ficam como amostra pequena, sem percentil',
    [$pct('a'), $pct('b'), $pct('c'), $pct('g'), $pct('d'), $pct('f'), $ex['pastas']['e']['pequena'], $ex['pastas']['e']['eixos']['sancao']['pct'], $ex['pastas']['f']['pequena'], $ex['n_grandes']],
    [0, 20, 40, 40, 80, 100, true, null, false, 6]);
checa('exposiÃ§Ã£o: mediana das proporÃ§Ãµes entre as pastas de 30 ou mais, e as pequenas ficam de fora dela', [round($ex['medianas']['sancao']['prop'], 4), $ex['medianas']['indicio']['prop']], [0.2, 0.0]);
$ex2 = Empresas::exposicaoOrgaos($sint, 30, '2019-2022');
checa('exposiÃ§Ã£o por bloco: sÃ³ as pastas com contrato no bloco, percentil e corte dentro dele (40 contratos entram, sem sanÃ§Ã£o)', [array_keys($ex2['pastas']), $ex2['n_grandes'], $ex2['pastas']['g']['eixos']['sancao']['pct'], $ex2['pastas']['g']['avaliados']],
    [['g'], 1, 0, 40]);
checa('periodosOrgao: "todos" primeiro e depois sÃ³ os blocos que existem', [Empresas::periodosOrgao($sint), Empresas::periodosOrgao([])], [['todos', '2019-2022'], ['todos']]);
checa('pastaReconhecida: fora o que não é pasta (vinculadas em conjunto, vazio, aviso, subunidade, leitura colada); pastas e vinculadas ficam', array_map([Empresas::class, 'pastaReconhecida'], ['varias', '?', '', 'avisos-editais-e-termos-de-contratos', 'coordenadoria-regional-centro-sul-i', 'servicos-secretaria-de-estado-de-graficos-ioerj', 'secretaria-de-estado-de-x-secretaria-de-estado-de-x', 'uerj', 'secretaria-de-estado-de-saude', 'gabinete-do-governador', 'procuradoria-geral-do-estado']), [false, false, false, false, false, false, false, true, true, true, true]);
// Linha do tempo societária (migração 050): ordem, sem dado pessoal quando não restrita, e coincidências de datas.
$evi = static fn(string $t, ?string $d, string $ed, ?string $p = null, ?string $cpf = null, ?string $q = null, ?string $de = null, ?string $para = null, ?string $dmin = null) =>
    Banco::pdo()->prepare('INSERT INTO empresa_evento (raiz,tipo,data,data_min,edicao,pessoa,cpf_mascarado,qualificacao,`de`,`para`) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute(['99887766', $t, $d, $dmin, $ed, $p, $cpf, $q, $de, $para]);
checa('linhaDoTempo: tabela vazia só traz contrato', array_column(Empresas::linhaDoTempo('99887766', true, [['tipo' => 'contrato', 'numero' => '1/2024', 'entidade' => 'secti', 'historico' => [['data_pub' => '2024-01-01']], 'vigencia' => []]]), 'tipo'), ['contrato']);
$evi('socio_entrada', '2023-12-01', '2026-10', 'Fulano Inventado de Teste', '***123456**', 'Sócio-Administrador');
$evi('socio_saida', '2026-10-01', '2026-10', 'Beltrana Inventada de Teste', '***654321**', 'Sócia', null, null, '2026-07-01');
$evi('abertura', '2023-10-20', '2026-10');
$evi('situacao', null, '2026-10', null, null, null, null, 'Baixada');
$evi('situacao', '2024-02-10', '2026-10', null, null, null, 'Inapta', 'Ativa');
$evi('sede', '2025-01-01', '2026-10', null, null, null, 'NITEROI', 'RIO DE JANEIRO');
$contr = [['tipo' => 'contrato', 'numero' => '7/2024', 'entidade' => 'secti', 'historico' => [['data_pub' => '2024-02-01', 'inicio' => null, 'assinatura' => '2024-01-30']], 'vigencia' => ['inicio' => '2024-02-20']],
    ['tipo' => 'ata', 'numero' => '8/2025', 'entidade' => 'uerj', 'historico' => [['data_pub' => '2025-03-01'], ['data_pub' => '2025-02-01', 'inicio' => null, 'assinatura' => null]], 'vigencia' => []]];
$lic = [['data_pub' => '2023-12-30', 'fase' => 'edital', 'modalidade' => 'pregao', 'numero_licitacao' => '5/2023', 'entidade_sistema' => 'secti']];
$san = [['inicio' => '2024-06-01', 'efetivacao' => '2024-05-20', 'tipo' => 'Impedimento', 'fonte' => 'Estado (SIGA)']];
$lt = Empresas::linhaDoTempo('99887766', true, $contr, $lic, $san);
$datas = array_column($lt, 'data');
$sem = array_values(array_filter($datas, fn($d) => $d !== null));
$ord = $sem; sort($ord);
checa('linhaDoTempo: datas crescentes e sem data por último', [$sem === $ord, $datas[array_key_last($datas)]], [true, null]);
checa('linhaDoTempo: contrato usa vigência, depois início/assinatura/publicação do primeiro instrumento', [array_values(array_column(array_filter($lt, fn($i) => $i['tipo'] === 'contrato'), 'data'))], [['2024-02-20', '2025-02-01']]);
checa('linhaDoTempo: sanção usa início', array_values(array_column(array_filter($lt, fn($i) => $i['tipo'] === 'sancao'), 'data')) === ['2024-06-01'], true);
checa('linhaDoTempo restrita traz nome, CPF mascarado e qualificação', [str_contains(json_encode($lt, JSON_UNESCAPED_UNICODE), 'Fulano Inventado de Teste'), str_contains(json_encode($lt), '***123456**'), str_contains(json_encode($lt, JSON_UNESCAPED_UNICODE), 'Sócio-Administrador')], [true, true, true]);
$rot = array_column($lt, 'rotulo');
checa('linhaDoTempo: rótulos de saída, entrada, sede e situação em português', [in_array('Saída de sócio: Beltrana Inventada de Teste (visto pela última vez na edição 2026-07)', $rot, true), in_array('Entrada de sócio: Fulano Inventado de Teste (Sócio-Administrador)', $rot, true),
    in_array('Sede mudou de NITEROI para RIO DE JANEIRO', $rot, true), in_array('Situação cadastral: Baixada', $rot, true)], [true, true, true, true]);
$pub = Empresas::linhaDoTempo('99887766', false, $contr, $lic, $san);
$js = json_encode($pub, JSON_UNESCAPED_UNICODE);
checa('linhaDoTempo pública: sem nome, CPF nem qualificação no array', [str_contains($js, 'Fulano'), str_contains($js, 'Beltrana'), str_contains($js, '***'), str_contains($js, 'Sócio-Administrador'), str_contains($js, 'pessoa'), str_contains($js, 'cpf_mascarado'), str_contains($js, 'qualificacao')], [false, false, false, false, false, false, false]);
checa('linhaDoTempo pública: rótulos genéricos', [in_array('Mudança no quadro societário detectada', array_column($pub, 'rotulo'), true), in_array('Saída do quadro societário detectada', array_column($pub, 'rotulo'), true)], [true, true]);
$it = static fn(string $tipo, string $data, array $x = []) => ['data' => $data, 'data_min' => null, 'tipo' => $tipo, 'rotulo' => '', 'fonte' => ''] + $x;
$c1 = $it('contrato', '2024-02-20');
checa('coincidência: sócio entrou 42 dias antes do primeiro contrato', array_column(Empresas::coincidenciasTempo([$it('socio_entrada', '2024-01-09'), $c1], '2062'), 'texto'),
    ['Sócio entrou 42 dias antes do primeiro contrato com o Estado (coincidência de datas, a verificar)']);
checa('coincidência: limite de 180 dias entra, 181 não', [count(Empresas::coincidenciasTempo([$it('socio_entrada', '2023-08-24'), $c1], null)), count(Empresas::coincidenciasTempo([$it('socio_entrada', '2023-08-23'), $c1], null))], [1, 0]);
checa('coincidência: sócio que entrou depois do contrato não dispara', count(Empresas::coincidenciasTempo([$it('socio_entrada', '2024-02-21'), $c1], null)), 0);
checa('coincidência: abertura até 365 dias antes (limite)', [count(Empresas::coincidenciasTempo([$it('abertura', '2023-02-20'), $c1], null)), count(Empresas::coincidenciasTempo([$it('abertura', '2023-02-19'), $c1], null))], [1, 0]);
checa('coincidência: situação que passou a Ativa sim, outra situação não', [count(Empresas::coincidenciasTempo([$it('situacao', '2024-01-01', ['para' => 'Ativa']), $c1], null)), count(Empresas::coincidenciasTempo([$it('situacao', '2024-01-01', ['para' => 'Baixada']), $c1], null))], [1, 0]);
checa('coincidência: só o primeiro contrato conta', count(Empresas::coincidenciasTempo([$it('socio_entrada', '2025-05-01'), $it('contrato', '2024-02-20'), $it('contrato', '2025-06-01')], null)), 0);

// Sócio em comum com empresa sancionada: a frase é pura (dados fictícios). Linhas: [0] pessoa, [1] tempo, [2] sanção, [3] mesmo processo.
$ref = ['tipo' => 'Suspensão', 'orgao' => 'SECRETARIA FICTICIA', 'efetivacao' => '2020-05-10', 'inicio' => '2020-05-09', 'fim' => '2022-05-09', 'processo' => 'SEI-1/2/2020', 'vigente' => false];
$par = static fn(array $x = []): array => $x + ['pessoa' => 'ANA FICTICIA', 'qual_a' => 'Sócio-Administrador', 'qual_b' => 'Sócio', 'entrada_a' => '2019-03-01', 'entrada_b' => '2015-08-01',
    'foto_a' => true, 'foto_b' => true, 'saidas_a' => [], 'saidas_b' => [], 'b_raiz' => '77100002', 'b_nome' => 'Beta Ltda', 'ref' => $ref, 'outras' => [], 'mesmo_processo' => null];
$f = static fn(array $x = []): array => Empresas::fraseSocioSancionada($par($x));
checa('frase: linha principal, consta, com datas', $f()[0], 'ANA FICTICIA é sócio-administrador desta empresa desde 01/03/2019 e consta como sócio da Beta Ltda desde 01/08/2015.');
checa('frase: constou quando não está na foto atual de B', $f(['foto_b' => false])[0], 'ANA FICTICIA é sócio-administrador desta empresa desde 01/03/2019 e constou como sócio da Beta Ltda desde 01/08/2015.');
checa('frase: fora da foto atual de A, "foi"/"constou", não "é"', [$f(['foto_a' => false])[0], $f(['foto_a' => false, 'qual_a' => null, 'entrada_a' => null])[0]],
    ['ANA FICTICIA foi sócio-administrador desta empresa desde 01/03/2019 e consta como sócio da Beta Ltda desde 01/08/2015.', 'ANA FICTICIA constou no quadro desta empresa e consta como sócio da Beta Ltda desde 01/08/2015.']);
checa('frase: sem qualificação e sem data', $f(['qual_a' => null, 'qual_b' => null, 'entrada_a' => null, 'entrada_b' => null])[0], 'ANA FICTICIA consta no quadro desta empresa e consta no quadro da Beta Ltda.');
checa('tempo 1: na foto de B desde antes da sanção', $f()[1], 'Consta na Beta Ltda desde antes da sanção e continua no quadro.');
checa('tempo 2: entrou 6 meses depois da sanção', $f(['entrada_b' => '2020-11-10'])[1], 'Entrou na Beta Ltda 6 meses depois da sanção.');
checa('tempo 2: menos de 1 mês vira dias; 1 mês é "mês"', [$f(['entrada_b' => '2020-05-25'])[1], $f(['entrada_b' => '2020-06-10', 'foto_b' => false])[1]], ['Entrou na Beta Ltda 15 dias depois da sanção.', 'Entrou na Beta Ltda 1 mês depois da sanção.']);
checa('tempo 3: saiu de B até a data, antes da sanção', $f(['foto_b' => false, 'saidas_b' => [['data' => '2020-01-15', 'data_min' => '2019-12-01']]])[1], 'Saiu da Beta Ltda até 15/01/2020, antes da sanção.');
checa('tempo 4: estava na data da sanção, saiu depois', $f(['foto_b' => false, 'saidas_b' => [['data' => '2021-03-15', 'data_min' => '2021-02-01']]])[1], 'Estava na Beta Ltda na data da sanção: saiu depois, entre 01/02/2021 e 15/03/2021.');
checa('tempo 5: saída em volta da data da sanção', $f(['foto_b' => false, 'saidas_b' => [['data' => '2020-06-15', 'data_min' => '2020-04-01']]])[1], 'Saiu da Beta Ltda entre 01/04/2020 e 15/06/2020, perto da data da sanção: não dá para dizer se antes ou depois.');
checa('tempo 6: sem entrada nem saída conhecidas', $f(['foto_b' => false, 'entrada_b' => null])[1], 'Não se sabe se estava na Beta Ltda na data da sanção.');
checa('tempo: saída de A acrescenta a frase', $f(['saidas_a' => [['data' => '2025-02-10', 'data_min' => '2025-01-05']]])[1], 'Consta na Beta Ltda desde antes da sanção e continua no quadro. Saiu desta empresa entre 05/01/2025 e 10/02/2025.');
checa('sanção: sem vigência, com órgão, data e processo', $f()[2], 'A Beta Ltda recebeu suspensão de SECRETARIA FICTICIA em 10/05/2020, processo SEI-1/2/2020.');
checa('sanção: vigente com fim e vigente sem fim', [$f(['ref' => ['vigente' => true] + $ref])[2], $f(['ref' => ['vigente' => true, 'fim' => null] + $ref])[2]],
    ['A Beta Ltda recebeu suspensão de SECRETARIA FICTICIA em 10/05/2020, vigente até 09/05/2022, processo SEI-1/2/2020.', 'A Beta Ltda recebeu suspensão de SECRETARIA FICTICIA em 10/05/2020, vigente, processo SEI-1/2/2020.']);
checa('sanção: mais n sanções (uma, mesmo ano; várias, anos diferentes)', [mb_substr($f(['outras' => [['inicio' => '2018-04-01']]])[2], -27), mb_substr($f(['outras' => [['inicio' => '2018-04-01'], ['efetivacao' => '2023-01-02', 'inicio' => '2022-12-01']]])[2], -35)],
    [' Tem mais 1 sanção em 2018.', ' Tem mais 2 sanções de 2018 a 2023.']);
// Referência por par: lista já em ordem (grave e recente primeiro); prefere a do período em que a pessoa estava em B.
$sl = [['tipo' => 'Suspensão', 'efetivacao' => '2026-05-28'], ['tipo' => 'Suspensão', 'efetivacao' => '2022-03-10'], ['tipo' => 'Multa', 'efetivacao' => '2019-01-01']];
$rs = static fn(?string $e, bool $foto, array $sai = []): int => Empresas::referenciaSancao($sl, $e, $foto, $sai);
checa('referência: saiu de B em 2024, fica a suspensão de 2022 (não a de 2026)', $rs('2018-03-28', false, [['data' => '2024-05-01', 'data_min' => '2024-02-01']]), 1);
checa('referência: no período só a multa, fica a multa', $rs('2018-03-28', false, [['data' => '2020-05-01', 'data_min' => '2020-02-01']]), 2);
checa('referência: no quadro desde 2018, fica a mais grave e recente', $rs('2018-03-28', true), 0);
checa('referência: período desconhecido ou sem sanção no período, a primeira', [$rs(null, false), $rs('2018-01-01', false), $rs('2027-01-01', true), $rs('2016-01-01', false, [['data' => '2017-01-01', 'data_min' => null]])], [0, 0, 0, 0]);
checa('referência: saída perto da sanção conta só até o início da janela', $rs('2018-03-28', false, [['data' => '2022-06-01', 'data_min' => '2022-03-01']]), 2);
$mp = $f(['mesmo_processo' => ['data' => '2021-01-04', 'processo' => 'SEI 1.2.2020']]);
checa('mesmo processo: linha condicional só quando há', [count($f()), $mp[3] ?? ''], [3, 'A sanção desta empresa de 04/01/2021 tem o mesmo processo (SEI 1.2.2020): pode ser extensão da sanção da Beta Ltda. Confira o ato.']);
$todas = array_merge($f(), $mp, $f(['foto_b' => false, 'saidas_b' => [['data' => '2020-06-15', 'data_min' => '2020-04-01']], 'outras' => [['inicio' => '2018-04-01']]]));
checa('frase: nenhuma linha usa sucessora, burla, herdou ou punida', preg_match('/sucessora|burla|herdou|punida/iu', implode(' ', $todas)), 0);
checa('coincidência: sócio entrou ou saiu até 180 dias depois do início de sanção', [count(Empresas::coincidenciasTempo([$it('sancao', '2024-06-01'), $it('socio_saida', '2024-11-28')], null)), count(Empresas::coincidenciasTempo([$it('sancao', '2024-06-01'), $it('socio_entrada', '2024-11-29')], null)),
    count(Empresas::coincidenciasTempo([$it('sancao', '2024-06-01'), $it('socio_entrada', '2024-05-31')], null))], [1, 0, 0]);
checa('coincidência: ente público (natureza 1xxx) não recebe nenhuma', Empresas::coincidenciasTempo([$it('socio_entrada', '2024-01-09'), $c1], '1023'), []);
checa('coincidência: sem contrato, sem coincidência de contrato', Empresas::coincidenciasTempo([$it('socio_entrada', '2024-01-09'), $it('abertura', '2024-01-01')], null), []);
// Doações eleitorais (migração 051): indícios D e B, só na área restrita e FORA do score.
$doa = static function (string $tipo, int $ano, string $era, array $x = []) {
    $x += ['origem' => 'direta', 'nome' => null, 'cpf' => null, 'qual' => null, 'cand' => 'CANDIDATO TESTE UM', 'cargo' => 'DEPUTADO ESTADUAL', 'partido' => 'XYZ', 'eleito' => 1, 'sit' => 'ELEITO', 'data' => null, 'valor' => null, 'raiz' => '99887766'];
    Banco::pdo()->prepare('INSERT INTO empresa_doacao (raiz,ano,tipo,origem,doador_nome,cpf_mascarado,qualificacao,era_socio,candidato_nome,candidato_cargo,partido,eleito,situacao,data,valor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$x['raiz'], $ano, $tipo, $x['origem'], $x['nome'], $x['cpf'], $x['qual'], $era, $x['cand'], $x['cargo'], $x['partido'], $x['eleito'], $x['sit'], $x['data'], $x['valor']]);
};
$ct = static fn(string $ini) => [['tipo' => 'contrato', 'numero' => '1/2020', 'entidade' => 'secti', 'historico' => [['data_pub' => $ini]], 'vigencia' => []]];
$dcod = static fn(array $r, string $c) => array_values(array_filter($r['indicios'] ?? [], static fn($i) => $i['codigo'] === $c));
$nD = static fn(?string $nat, array $contr, string $nome = '') => count($dcod(Empresas::doacoes('99887766', true, $nat, $contr, $nome), 'D'));
checa('doações: tabela vazia dá listas vazias, restrita e pública', [Empresas::doacoes('99887766', true), Empresas::doacoes('99887766', false)], [['doacoes' => [], 'indicios' => []], ['publico' => []]]);
$doa('candidato', 2018, 'sim', ['nome' => 'POLITICO SOCIO TESTE', 'cpf' => '***111222**', 'data' => '2018-10-07']);
checa('indício D: parlamentar eleito sócio e contrato iniciado no mandato (2019-02-01 a 2023-01-31, limites incluídos)', [$nD(null, $ct('2020-03-01')), $nD(null, $ct('2019-02-01')), $nD(null, $ct('2023-01-31'))], [1, 1, 1]);
checa('indício D: contrato fora do mandato (antes de 1º/fev/2019 ou depois de 31/jan/2023) ou sem contrato não conta', [$nD(null, $ct('2019-01-31')), $nD(null, $ct('2023-02-01')), $nD(null, [])], [0, 0, 0]);
$dd = $dcod(Empresas::doacoes('99887766', true, null, $ct('2020-03-01')), 'D')[0];
checa('indício D: texto com o artigo 54, a exceção e o ano', [str_contains($dd['texto'], 'Parlamentar eleito em 2018 (deputado estadual) consta como sócio; a empresa tem 1 contrato iniciado no mandato.'),
    str_contains($dd['texto'], 'Constituição, art. 54: indício a verificar (exceção: contrato de cláusulas uniformes).'), $dd['ano']], [true, true, 2018]);
checa('indício D: dados do grafo (candidato, cargo em minúsculas, ano, o sócio que é o candidato, "proprio") e sem CPF', [$dd['grafo']['candidato'], $dd['grafo']['cargo'], $dd['grafo']['ano'], $dd['grafo']['doadores'], $dd['grafo']['proprio'] ?? false, $dd['grafo']['pj'], $dd['grafo']['orgaos'], str_contains(json_encode($dd['grafo']), '***')],
    [$dd['grafo']['candidato'], 'deputado estadual', 2018, ['POLITICO SOCIO TESTE'], true, false, [], false]);
checa('indício D: ente público (1xxx) e consórcio (natureza 2151 ou nome) não recebem; empresa comum recebe', [$nD('1023', $ct('2020-03-01')), $nD('2151', $ct('2020-03-01')), $nD(null, $ct('2020-03-01'), 'Consórcio Fictício X'), $nD('2062', $ct('2020-03-01'))], [0, 0, 0, 1]);
Banco::pdo()->exec('DELETE FROM empresa_doacao');
$doa('candidato', 2018, 'sim', ['nome' => 'P UM', 'cpf' => '***111222**', 'eleito' => 0, 'sit' => 'SUPLENTE', 'cargo' => 'DEPUTADO FEDERAL']);
$doa('candidato', 2018, 'sim', ['nome' => 'P DOIS', 'cpf' => '***111223**', 'cargo' => 'GOVERNADOR']);
$doa('candidato', 2018, 'sim', ['nome' => 'P TRES', 'cpf' => '***111224**', 'cargo' => 'VICE-GOVERNADOR']);
$doa('candidato', 2018, 'depois', ['nome' => 'P QUATRO', 'cpf' => '***111225**']);
checa('indício D: suplente, governador, vice-governador e quem virou sócio depois não geram indício', Empresas::doacoes('99887766', true, null, $ct('2020-03-01'))['indicios'], []);
$doa('candidato', 2018, 'sim', ['nome' => 'P CINCO', 'cpf' => '***111226**', 'cargo' => 'SENADOR']);
checa('indício D: senador tem mandato de 8 anos (contrato em 2026 conta, em fev/2027 não) e o texto diz senador', [$nD(null, $ct('2026-06-01')), str_contains($dcod(Empresas::doacoes('99887766', true, null, $ct('2026-06-01')), 'D')[0]['texto'] ?? '', '(senador)'), $nD(null, $ct('2027-02-01'))], [1, true, 0]);
Banco::pdo()->exec('DELETE FROM empresa_doacao');
$cdt = 'CANDIDATA TESTE DOIS DA SILVA';
$doa('socio', 2022, 'sim', ['nome' => 'JOAO ALVO PRIMEIRO', 'cpf' => '***333444**', 'cand' => $cdt, 'cargo' => 'DEPUTADO FEDERAL', 'valor' => '1000.50']);
checa('indício B: um sócio só não é bloco', Empresas::doacoes('99887766', true)['indicios'], []);
$doa('socio', 2022, 'sim', ['nome' => 'MARIA OUTRA SEGUNDA', 'cpf' => '***555666**', 'cand' => $cdt, 'cargo' => 'DEPUTADO FEDERAL', 'valor' => '2000.00']);
$b = $dcod(Empresas::doacoes('99887766', true), 'B');
checa('indício B: 2 sócios no mesmo candidato e ano, com o total e sem aviso de família quando os sobrenomes diferem', [count($b), $b[0]['texto'] ?? '', $b[0]['ano'] ?? 0],
    [1, '2 sócios doaram ao mesmo candidato (CANDIDATA TESTE DOIS DA SILVA, deputado federal, 2022), total R$ 3.000,50', 2022]);
checa('indício B: dados do grafo (candidato, cargo, ano, nomes dos 2 sócios sem CPF, valor total, sem órgãos nem pastas)', [$b[0]['grafo']['candidato'] ?? '', $b[0]['grafo']['cargo'] ?? '', $b[0]['grafo']['ano'] ?? 0, count($b[0]['grafo']['doadores'] ?? []), in_array('MARIA OUTRA SEGUNDA', $b[0]['grafo']['doadores'] ?? [], true),
    $b[0]['grafo']['valor'] ?? 0, $b[0]['grafo']['pj'] ?? null, $b[0]['grafo']['orgaos'] ?? 1, $b[0]['grafo']['pastas'] ?? 1, str_contains(json_encode($b[0]['grafo'] ?? []), '***'), isset($b[0]['grafo']['proprio'])],
    ['CANDIDATA TESTE DOIS DA SILVA', 'deputado federal', 2022, 2, true, 3000.5, false, [], [], false, false]);
$doa('socio', 2022, 'sim', ['nome' => 'ANA FAMILIA SILVA', 'cpf' => '***777888**', 'cand' => $cdt, 'cargo' => 'DEPUTADO FEDERAL', 'valor' => '10.00']);
$b = $dcod(Empresas::doacoes('99887766', true), 'B');
checa('indício B: sobrenome igual ao do candidato acrescenta o aviso de família', [str_contains($b[0]['texto'], '3 sócios'), str_ends_with($b[0]['texto'], ' — mesmo sobrenome: pode ser família')], [true, true]);
Banco::pdo()->exec("DELETE FROM empresa_doacao WHERE doador_nome = 'ANA FAMILIA SILVA'");
$doa('socio', 2022, 'sim', ['nome' => 'JOSE ALVO IGUAL', 'cpf' => '***999000**', 'cand' => 'OUTRO CANDIDATO', 'valor' => '5']);
$doa('socio', 2022, 'sim', ['nome' => 'PAULO ALVO IGUAL', 'cpf' => '***999111**', 'cand' => 'OUTRO CANDIDATO', 'valor' => '5']);
$bb = array_column($dcod(Empresas::doacoes('99887766', true), 'B'), 'texto');
$fam = array_values(array_filter($bb, fn($t) => str_contains($t, 'pode ser família')));
checa('indício B: sobrenome comum entre os doadores acrescenta o aviso (só no bloco que o tem)', [count($bb), count($fam), count($fam) === 1 && str_contains($fam[0], 'OUTRO CANDIDATO')], [2, 1, true]);
$doa('socio', 2018, 'depois', ['nome' => 'TARDIO UM TESTE', 'cpf' => '***121212**', 'cand' => 'CAND TARDIO']);
$doa('socio', 2018, 'depois', ['nome' => 'TARDIO DOIS TESTE', 'cpf' => '***343434**', 'cand' => 'CAND TARDIO']);
checa('indício B: quem virou sócio depois da doação não conta', count(array_filter($dcod(Empresas::doacoes('99887766', true), 'B'), fn($i) => $i['ano'] === 2018)), 0);
$doa('pj', 2014, 'sim', ['origem' => 'originaria', 'cand' => 'CAND PJ']);
$doa('candidato', 2018, 'incerto', ['nome' => 'INCERTO TESTE', 'cpf' => '***565656**']);
$pubd = Empresas::doacoes('99887766', false);
checa('doações públicas: só frases únicas (sócio sim, empresa pj), sem quem entrou depois ou de data incerta', $pubd, ['publico' => ['Doação eleitoral da empresa detectada (2014)', 'Doação eleitoral de sócio detectada (2022)']]);
$jd = json_encode($pubd, JSON_UNESCAPED_UNICODE);
checa('doações públicas: nenhum nome, CPF, candidato, partido nem valor', [str_contains($jd, 'ALVO'), str_contains($jd, '***'), str_contains($jd, 'CANDIDATA'), str_contains($jd, 'XYZ'), str_contains($jd, '1000'), str_contains($jd, 'cpf'), str_contains($jd, 'valor')], [false, false, false, false, false, false, false]);
$doa('candidato', 2018, 'sim', ['nome' => 'PARLAMENTAR SOCIO TESTE', 'cpf' => '***787878**', 'cand' => 'PARLAMENTAR SOCIO TESTE']);
checa('doações públicas: candidato que já era sócio vira a frase própria', in_array('Sócio que foi candidato a cargo eletivo detectado (2018)', Empresas::doacoes('99887766', false)['publico'], true), true);
// Indício A (26/11/2026): doação a eleito + contrato iniciado no mandato, só o primeiro com o órgão ou contratação direta no SIGA.
Banco::pdo()->exec('DELETE FROM empresa_doacao');
Banco::pdo()->exec("DELETE FROM pasta_titular WHERE titular LIKE '%TESTE A'");
Banco::pdo()->exec('DELETE FROM siga_contrato WHERE codigo IN (9701, 9702)');
Banco::pdo()->exec("INSERT INTO pasta_titular (data_pub, pasta, titular, interino) VALUES ('2019-03-01', 'Secretaria de Estado de Ciência, Tecnologia e Inovação', 'DEPUTADO PASTA TESTE A', 0), ('2020-12-31', 'Secretaria de Estado de Ciência, Tecnologia e Inovação', 'Deputado Pasta Teste A', 0)");
$ctA = static fn(string $ini, string $ent = 'secti', string $proc = '') => ['tipo' => 'contrato', 'numero' => '1/2020', 'entidade' => $ent, 'processo' => $proc, 'historico' => [['data_pub' => $ini]], 'vigencia' => []];
$nA = static fn(string $cand, array $contr, ?string $nat = null) => count(array_filter($dcod(Empresas::doacoes('99887766', true, $nat, $contr), 'A'), static fn($i) => str_contains($i['texto'], '(' . $cand . ',')));
$gov = ['cand' => 'GOVERNADOR TESTE A', 'cargo' => 'GOVERNADOR', 'data' => '2018-10-07'];
$doa('socio', 2018, 'sim', $gov + ['nome' => 'SOCIO GOV UM', 'cpf' => '***101010**', 'valor' => '1000.00']);
$doa('socio', 2018, 'sim', $gov + ['nome' => 'SOCIO GOV DOIS', 'cpf' => '***202020**', 'valor' => '2000.00']);
$a1 = $dcod(Empresas::doacoes('99887766', true, null, [$ctA('2019-03-01')]), 'A');
checa('indício A: governador eleito, sócio sim, contrato no mandato e sem contrato anterior com o órgão', [count($a1), $a1[0]['ano'] ?? 0, str_contains($a1[0]['texto'] ?? '', 'com o Executivo'), str_contains($a1[0]['texto'] ?? '', '2 sócios, total R$ 3.000,00'),
    str_contains($a1[0]['texto'] ?? '', '(GOVERNADOR TESTE A, governador)'), str_contains($a1[0]['texto'] ?? '', '1 primeiro com o órgão depois da doação, 0 por contratação direta')], [1, 2018, true, true, true, true]);
checa('indício A (governador): dados do grafo com os 2 sócios doadores, valor total, o órgão do contrato que contou e nenhuma pasta', [$a1[0]['grafo']['candidato'] ?? '', $a1[0]['grafo']['cargo'] ?? '', $a1[0]['grafo']['doadores'] ?? [], $a1[0]['grafo']['valor'] ?? 0, $a1[0]['grafo']['orgaos'] ?? [], $a1[0]['grafo']['pastas'] ?? 1, $a1[0]['grafo']['pj'] ?? null],
    ['GOVERNADOR TESTE A', 'governador', ['SOCIO GOV UM', 'SOCIO GOV DOIS'], 3000.0, ['secti'], [], false]);
$antes = [$ctA('2017-05-01'), $ctA('2019-03-01', 'secti', '2019/000123')];
checa('indício A: já tinha contrato com a mesma entidade antes da doação, não conta', $nA('GOVERNADOR TESTE A', $antes), 0);
checa('indício A: contrato antes da doação em outra entidade não impede o primeiro com o órgão', $nA('GOVERNADOR TESTE A', [$ctA('2017-05-01', 'uerj'), $ctA('2019-03-01')]), 1);
Banco::pdo()->exec("INSERT INTO siga_contrato (codigo, processo, processo_digitos, fornecedor, nome_normalizado, cnpj, tipo_aquisicao, emergencial) VALUES (9701, '2019/000123', '2019000123', 'F', 'F', '99887766000100', 'Dispensa de Licitação', 'N')");
$a2 = $dcod(Empresas::doacoes('99887766', true, null, $antes), 'A');
checa('indício A: contratação direta no SIGA (dispensa, mesmo processo e raiz) conta mesmo não sendo a primeira', [count($a2), str_contains($a2[0]['texto'] ?? '', '0 primeiros com o órgão depois da doação, 1 por contratação direta')], [1, true]);
Banco::pdo()->exec("UPDATE siga_contrato SET tipo_aquisicao = 'Pregão', emergencial = 'S' WHERE codigo = 9701");
checa('indício A: emergencial no SIGA também conta', $nA('GOVERNADOR TESTE A', $antes), 1);
Banco::pdo()->exec("UPDATE siga_contrato SET tipo_aquisicao = 'Pregão', emergencial = 'N' WHERE codigo = 9701");
checa('indício A: licitado no SIGA não conta como direta', $nA('GOVERNADOR TESTE A', $antes), 0);
Banco::pdo()->exec("UPDATE siga_contrato SET tipo_aquisicao = 'Inexigibilidade', cnpj = '11222333000100' WHERE codigo = 9701");
checa('indício A: contratação direta de outra raiz não conta', $nA('GOVERNADOR TESTE A', $antes), 0);
Banco::pdo()->exec('DELETE FROM siga_contrato WHERE codigo = 9701');
checa('indício A: mandato do governador de 1º/jan/2019 a 31/dez/2022, limites incluídos; um dia fora não conta',
    [$nA('GOVERNADOR TESTE A', [$ctA('2018-12-31')]), $nA('GOVERNADOR TESTE A', [$ctA('2019-01-01')]), $nA('GOVERNADOR TESTE A', [$ctA('2022-12-31')]), $nA('GOVERNADOR TESTE A', [$ctA('2023-01-01')])], [0, 1, 1, 0]);
checa('indício A: contrato sem data é ignorado', $nA('GOVERNADOR TESTE A', [['tipo' => 'contrato', 'numero' => 'x', 'entidade' => 'secti', 'historico' => [], 'vigencia' => []]]), 0);
// Sem data de doação vale 1º/out do ano; contrato antes disso na mesma entidade conta como anterior.
Banco::pdo()->exec("UPDATE empresa_doacao SET data = NULL");
checa('indício A: doação sem data usa 1º/out/2018 (contrato de 30/set/2018 é anterior; o de 2/out/2018 não é, mas está fora do mandato)', [$nA('GOVERNADOR TESTE A', [$ctA('2018-09-30'), $ctA('2019-03-01')]), $nA('GOVERNADOR TESTE A', [$ctA('2018-10-02'), $ctA('2019-03-01')])], [0, 1]);
$doa('pj', 2018, 'sim', ['origem' => 'direta', 'cand' => 'VICE TESTE A', 'cargo' => 'Vice-Governador', 'valor' => '500.00', 'data' => '2018-09-01']);
$av = $dcod(Empresas::doacoes('99887766', true, null, [$ctA('2019-03-01')]), 'A');
checa('indício A: doação da própria empresa a vice-governador diz "a empresa doou"', [count(array_filter($av, fn($i) => str_contains($i['texto'], 'VICE TESTE A, vice-governador): a empresa doou, total R$ 500,00;')))], [1]);
// Parlamentar: só com a pasta que chefiou, no período de titular.
$dep = ['cand' => 'Deputado Pasta Teste A', 'cargo' => 'DEPUTADO ESTADUAL', 'data' => '2018-10-01'];
$doa('socio', 2018, 'sim', $dep + ['nome' => 'SOCIO DEP UM', 'cpf' => '***303030**', 'valor' => '100.00']);
$doa('socio', 2018, 'sim', ['cand' => 'DEPUTADO SEM PASTA', 'cargo' => 'DEPUTADO ESTADUAL', 'nome' => 'SOCIO SEM PASTA', 'cpf' => '***404040**', 'valor' => '100.00']);
$ad = $dcod(Empresas::doacoes('99887766', true, null, [$ctA('2020-06-01')]), 'A');
$adep = array_values(array_filter($ad, fn($i) => str_contains($i['texto'], 'Deputado Pasta Teste A')));
checa('indício A: deputado estadual titular da pasta, contrato com a pasta no período, traz o nome da pasta', [count($adep), str_contains($adep[0]['texto'] ?? '', 'com a pasta que ele chefiou (Secretaria de Estado de Ciência, Tecnologia e Inovação)'), str_contains($adep[0]['texto'] ?? '', '1 sócio, total R$ 100,00')], [1, true, true]);
checa('indício A (parlamentar): dados do grafo com a sócia doadora, o órgão do contrato e a pasta que ele chefiou', [$adep[0]['grafo']['cargo'] ?? '', $adep[0]['grafo']['doadores'] ?? [], $adep[0]['grafo']['valor'] ?? 0, $adep[0]['grafo']['orgaos'] ?? [], $adep[0]['grafo']['pastas'] ?? []],
    ['deputado estadual', ['SOCIO DEP UM'], 100.0, ['secti'], ['Secretaria de Estado de Ciência, Tecnologia e Inovação']]);
checa('indício A: contrato com outra pasta (UERJ) não conta', $nA('Deputado Pasta Teste A', [$ctA('2020-06-01', 'uerj')]), 0);
checa('indício A: contrato com a pasta fora do período de titular (antes de 1º/mar/2019 ou depois de 31/dez/2020) não conta', [$nA('Deputado Pasta Teste A', [$ctA('2019-02-15')]), $nA('Deputado Pasta Teste A', [$ctA('2021-03-01')]), $nA('Deputado Pasta Teste A', [$ctA('2019-03-01')]), $nA('Deputado Pasta Teste A', [$ctA('2020-12-31')])], [0, 0, 1, 1]);
checa('indício A: deputado que não aparece em pasta_titular não recebe, mesmo com contrato com qualquer órgão', [$nA('DEPUTADO SEM PASTA', [$ctA('2020-06-01')]), $nA('DEPUTADO SEM PASTA', [$ctA('2020-06-01', 'uerj')])], [0, 0]);
// Quem não conta: não eleito, sócio que entrou depois, ente público, consórcio; e o modo público não muda.
Banco::pdo()->exec('DELETE FROM empresa_doacao');
$doa('socio', 2018, 'sim', ['cand' => 'NAO ELEITO TESTE A', 'cargo' => 'GOVERNADOR', 'eleito' => 0, 'sit' => 'NÃO ELEITO', 'nome' => 'S1', 'cpf' => '***505050**']);
$doa('socio', 2018, 'depois', ['cand' => 'DEPOIS TESTE A', 'cargo' => 'GOVERNADOR', 'nome' => 'S2', 'cpf' => '***606060**']);
$doa('socio', 2018, 'incerto', ['cand' => 'INCERTO TESTE A', 'cargo' => 'GOVERNADOR', 'nome' => 'S3', 'cpf' => '***707070**']);
$doa('socio', 2018, 'sim', ['cand' => 'SUPLENTE TESTE A', 'cargo' => 'SUPLENTE', 'nome' => 'S4', 'cpf' => '***808080**']);
checa('indício A: não eleito, sócio que entrou depois, sócio de data incerta e cargo fora da lista não geram', Empresas::doacoes('99887766', true, null, [$ctA('2019-03-01')])['indicios'], []);
$doa('socio', 2018, 'sim', $gov + ['nome' => 'SOCIO GOV UM', 'cpf' => '***101010**', 'valor' => '1000.00']);
checa('indício A: ente público (1xxx) e consórcio (natureza 2151 ou nome) não recebem; empresa comum recebe', [$nA('GOVERNADOR TESTE A', [$ctA('2019-03-01')], '1023'), $nA('GOVERNADOR TESTE A', [$ctA('2019-03-01')], '2151'), count($dcod(Empresas::doacoes('99887766', true, null, [$ctA('2019-03-01')], 'Consórcio Fictício X'), 'A')), $nA('GOVERNADOR TESTE A', [$ctA('2019-03-01')], '2062')], [0, 0, 0, 1]);
$pubA = json_encode(Empresas::doacoes('99887766', false), JSON_UNESCAPED_UNICODE);
checa('indício A: modo público não muda (só frases; nenhuma menção a indício, candidato ou mandato)', [Empresas::doacoes('99887766', false), str_contains($pubA, 'GOVERNADOR'), str_contains($pubA, 'mandato'), str_contains($pubA, 'indicios')], [['publico' => ['Doação eleitoral de sócio detectada (2018)']], false, false, false]);
Banco::pdo()->exec('DELETE FROM empresa_doacao');
Banco::pdo()->exec("DELETE FROM pasta_titular WHERE titular LIKE '%TESTE A'");
Banco::pdo()->exec('DELETE FROM siga_contrato WHERE codigo IN (9701, 9702)');
checa('doações: fora do score (nenhum peso de doação em PESOS)', array_values(array_filter(array_keys(Empresas::PESOS), fn($k) => str_contains($k, 'doac') || str_contains($k, 'eleit'))), []);
Banco::pdo()->exec('DELETE FROM empresa_doacao');
Banco::pdo()->exec('DELETE FROM empresa_evento');
// Sai da base o que só serviu a esta prova: a lista pública de contratos é paginada e a prova HTTP espera a fila de antes.
Banco::pdo()->exec("DELETE FROM atos WHERE id IN ('pz5','pz7','pz8','pzc','pzi','pzs','pzx','pzg','pzh','pzn','pzv1','pzv2','pzv3','pzv4','pzv5')"); Banco::pdo()->exec('DELETE FROM pncp_compra');
Banco::pdo()->exec('DELETE FROM siga_contrato WHERE codigo IN (9101, 9102, 9103)');
Banco::pdo()->exec('DELETE FROM risco_revisao');   // as provas seguintes e a prova HTTP partem sem marcações
// RF-CGE-4 (072): precisão por fator. Confirmado e inconclusivo MANTÊM o fator no score (pontos, nível e fila idênticos); só o falso positivo o tira.
$riscoE = static fn(string $raiz): array => array_column(Empresas::riscos()['itens'], null, 'raiz')[$raiz];
$riscoC = static fn(string $chave): array => array_column(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], null, 'chave')[$chave];
$assina = static fn(array $i): array => [$i['pontos'], $i['nivel'], array_keys($i['fatores'])];
$filaE = static fn(): array => array_column(Empresas::riscos()['itens'], 'raiz');
$filaC = static fn(): array => array_column(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], 'chave');
$comPeso = static fn(array $i, array $pesos): string => (string)array_key_first(array_filter($i['fatores'], static fn($v, $k) => ($pesos[$k][0] ?? 0) > 0, ARRAY_FILTER_USE_BOTH));
$candE = array_values(array_filter(Empresas::riscos()['itens'], static fn($i) => $i['pontos'] > 0 && $comPeso($i, Empresas::PESOS) !== ''));
$candC = array_values(array_filter(Empresas::riscosContratos(Empresas::riscos(), $hoje)['itens'], static fn($i) => $i['pontos'] > 0 && $comPeso($i, Empresas::PESOS_CONTRATO) !== ''));
checa('cge-4: a base da prova tem 3 empresas e 2 contratos com fator de peso', [count($candE) >= 3, count($candC) >= 2], [true, true]);
[$e1, $e2, $e3] = array_map(fn($i) => [$i['raiz'], $comPeso($i, Empresas::PESOS)], array_slice($candE, 0, 3));
[$k1, $k2] = array_map(fn($i) => [$i['chave'], $comPeso($i, Empresas::PESOS_CONTRATO)], array_slice($candC, 0, 2));
Banco::pdo()->exec("INSERT INTO risco_revisao (alvo, chave, fator, motivo, autor, criado) VALUES ('empresa', '90000099', '" . $e1[1] . "', 'Linha antiga, da 044, sem versão nem amostra.', 'ana', '2026-11-25 10:00:00')");
$antigas = Banco::todos('SELECT * FROM risco_revisao ORDER BY id');
$pop0 = (function () use ($e1) { Empresas::riscosEmCache(true); return Empresas::populacaoConferencia('empresa', $e1[1]); })();
foreach ([['empresa', $e1, 'confirmado', $riscoE, $filaE], ['empresa', $e2, 'inconclusivo', $riscoE, $filaE], ['contrato', $k1, 'confirmado', $riscoC, $filaC], ['contrato', $k2, 'inconclusivo', $riscoC, $filaC]] as [$alvo, $x, $res, $risco, $fila]) {
    [$chave, $fator] = $x;
    $antes = [$assina($risco($chave)), $fila()];
    $vAntes = $versao->invoke(null);
    Empresas::marcarConferencia($alvo, $chave, $fator, $res, $motivoOk, 'ana', 'a-20261217-abc123');
    $dep = $risco($chave);
    checa("cge-4 $res ($alvo): pontos, nível, fatores e fila idênticos; o fator vai para conferidos (com a versão) e não para descartados nem dúvida; o cache do score é invalidado",
        [$assina($dep) === $antes[0], $fila() === $antes[1], $dep['conferidos'][$fator]['decisao'], $dep['conferidos'][$fator]['versao'], $dep['conferidos'][$fator]['autor'], $dep['descartados'], $dep['em_duvida'], $versao->invoke(null) !== $vAntes],
        [true, true, $res, Empresas::VERSAO_REGRAS, 'ana', [], [], true]);
}
$linhaE1 = Banco::um("SELECT regra_versao, amostra, decisao FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND revogado IS NULL", [$e1[0]]);
checa('cge-4: a conferência grava a versão das regras e a amostra', [$linhaE1['regra_versao'], $linhaE1['amostra'], $linhaE1['decisao']], [Empresas::VERSAO_REGRAS, 'a-20261217-abc123', 'confirmado']);
// falso positivo continua tirando o fator
$antes3 = $riscoE($e3[0]);
Empresas::marcarFalsoPositivo('empresa', $e3[0], $e3[1], $motivoOk, 'ana', 'a-20261217-abc123');
$dep3 = $riscoE($e3[0]);
checa('cge-4 falso positivo: o fator sai dos fatores e entra em descartados; conferidos vazio ou omitido', [isset($dep3['fatores'][$e3[1]]), isset($dep3['descartados'][$e3[1]]), $dep3['conferidos'] ?? [], isset($antes3['fatores'][$e3[1]])], [false, true, [], true]);
// substituição: confirmado -> inconclusivo -> falso positivo deixa só a última ativa; as antigas ficam revogadas com motivo
[$r3, $f3] = [$e2[0], $e2[1]];   // e2 já tem um inconclusivo ativo
$idCf = (int)Banco::valor("SELECT id FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? AND revogado IS NULL", [$r3, $f3]);
Empresas::marcarConferencia('empresa', $r3, $f3, 'confirmado', $motivoOk, 'bia');
Empresas::marcarFalsoPositivo('empresa', $r3, $f3, $motivoOk, 'cris');
$cad = Banco::todos("SELECT decisao, revogado IS NULL AS ativa, revogado_por, motivo_revogacao FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? ORDER BY id", [$r3, $f3]);
checa('cge-4 substituição: inconclusivo -> confirmado -> falso positivo; só a última fica ativa e as antigas, revogadas por quem substituiu e com o motivo',
    array_map(static fn($l) => [$l['decisao'], (int)$l['ativa'], $l['revogado_por'], $l['motivo_revogacao']], $cad),
    [['inconclusivo', 0, 'bia', 'Substituída por nova marcação.'], ['confirmado', 0, 'cris', 'Substituída por nova marcação.'], ['falso_positivo', 1, null, null]]);
$nl = $linhasFp();
checa('cge-4: falso positivo ativo bloqueia a conferência (e a recusa não grava)', [$lanca(fn() => Empresas::marcarConferencia('empresa', $r3, $f3, 'confirmado', $motivoOk, 'ana')), $linhasFp() - $nl], ['Este fator já está marcado como falso positivo.', 0]);
Empresas::revogarFalsoPositivo((int)Banco::valor("SELECT id FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? AND revogado IS NULL", [$r3, $f3]), 'Marcado por engano, o fator se aplica.', 'ana');
$idD3 = Empresas::marcarDuvida('empresa', $r3, $f3, $motivoOk, 'ana');
checa('cge-4: dúvida ativa bloqueia a conferência e o falso positivo direto', [$lanca(fn() => Empresas::marcarConferencia('empresa', $r3, $f3, 'inconclusivo', $motivoOk, 'ana')),
    $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', $r3, $f3, $motivoOk, 'ana')), $linhasFp() - $nl], ['Este fator está em dúvida: decida a dúvida.', 'Este fator está em dúvida: decida a dúvida em vez de marcar direto.', 1]);
Empresas::guardarParecer('empresa', $r3, $f3, 'Ferramenta X 1', 'Parecer de teste.', 'ana');
Empresas::decidirDuvida($idD3, 'confirmado', 'Conferido nos autos: o fator se sustenta.', 'bia', 'a-20261217-abc123');
$dc = Banco::um("SELECT decisao, regra_versao, amostra, parecer_ia, autor FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? AND revogado IS NULL", [$r3, $f3]);
checa('cge-4 decidirDuvida "confirmado": nasce a conferência com o parecer da IA, a versão e a amostra; a dúvida é revogada; o fator segue no score',
    [$dc['decisao'], $dc['regra_versao'], $dc['amostra'], $dc['parecer_ia'], $dc['autor'], (int)Banco::valor('SELECT revogado IS NOT NULL FROM risco_revisao WHERE id = ?', [$idD3]), isset($riscoE($r3)['fatores'][$f3])],
    ['confirmado', Empresas::VERSAO_REGRAS, 'a-20261217-abc123', 'Parecer de teste.', 'bia', 1, true]);
$idD3b = Empresas::marcarDuvida('empresa', $r3, $f3, $motivoOk, 'ana');   // dúvida sobre conferência ativa: substitui
checa('cge-4: dúvida sobre uma conferência ativa a revoga com motivo', [Banco::valor("SELECT COUNT(*) FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? AND revogado IS NULL", [$r3, $f3]),
    Banco::valor("SELECT motivo_revogacao FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? AND decisao = 'confirmado' AND revogado IS NOT NULL", [$r3, $f3])], [1, 'Substituída por nova marcação.']);
Empresas::decidirDuvida($idD3b, 'inconclusivo', 'Falta o documento original para decidir.', 'bia');
$di = Banco::um("SELECT decisao, amostra FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? AND revogado IS NULL", [$r3, $f3]);
checa('cge-4 decidirDuvida "inconclusivo" (avulsa) e "manter" segue aceito', [$di['decisao'], $di['amostra']], ['inconclusivo', null]);
checa('cge-4: resultado e amostra inválidos são recusados sem gravar', [$lanca(fn() => Empresas::marcarConferencia('empresa', $r3, $f3, 'talvez', $motivoOk, 'ana')),
    $lanca(fn() => Empresas::marcarConferencia('empresa', $r3, $f3, 'confirmado', $motivoOk, 'ana', 'ABC')), $lanca(fn() => Empresas::marcarConferencia('empresa', $r3, $f3, 'confirmado', $motivoOk, 'ana', str_repeat('a', 61))),
    $lanca(fn() => Empresas::marcarFalsoPositivo('empresa', $r3, $f3, $motivoOk, 'ana', 'a b')), $lanca(fn() => Empresas::marcarConferencia('empresa', $r3, $f3, 'confirmado', 'curto', 'ana')),
    $lanca(fn() => Empresas::marcarConferencia('empresa', '123', $f3, 'confirmado', $motivoOk, 'ana')), $lanca(fn() => Empresas::marcarConferencia('empresa', $r3, $f3, 'confirmado', $motivoOk, 'ana', '')),
    Banco::valor("SELECT amostra IS NULL FROM risco_revisao WHERE alvo = 'empresa' AND chave = ? AND fator = ? AND revogado IS NULL", [$r3, $f3])],
    ['Resultado inválido.', 'Amostra inválida.', 'Amostra inválida.', 'Amostra inválida.', 'O motivo precisa ter de 15 a 1000 caracteres.', 'Chave inválida.', 'sem erro', 1]);
checa('cge-4: toda linha nova grava a versão das regras (falso positivo, dúvida, decisão da dúvida, conferência) e as linhas antigas ficam intactas',
    [(int)Banco::valor('SELECT COUNT(*) FROM risco_revisao WHERE id > ? AND (regra_versao IS NULL OR regra_versao <> ?)', [(int)end($antigas)['id'], Empresas::VERSAO_REGRAS]),
     (int)Banco::valor('SELECT COUNT(*) FROM risco_revisao WHERE id > ?', [(int)end($antigas)['id']]) > 8, Banco::todos('SELECT * FROM risco_revisao WHERE id <= ? ORDER BY id', [(int)end($antigas)['id']]) === $antigas, $antigas[count($antigas) - 1]['regra_versao']],
    [0, true, true, null]);
// população da amostra: o fator conta hoje e ainda não foi marcado nesta versão
$pop1 = (function () use ($e1) { Empresas::riscosEmCache(true); return Empresas::populacaoConferencia('empresa', $e1[1]); })();
checa('cge-4: a população exclui quem já tem marcação ativa nesta versão das regras', [in_array($e1[0], $pop0, true), in_array($e1[0], $pop1, true), count($pop0) - count($pop1) >= 1,
    $lanca(fn() => Empresas::populacaoConferencia('empresa', 'inventado')), $lanca(fn() => Empresas::populacaoConferencia('pessoa', $e1[1]))], [true, false, true, 'Fator inexistente.', 'Fator inexistente.']);
// ativaPorFator: o falso positivo prevalece sobre qualquer outra; entre as demais, a mais recente
$mk = static fn(int $id, string $d): array => ['alvo' => 'empresa', 'chave' => '1', 'fator' => 'x', 'decisao' => $d, 'id' => $id];
checa('cge-4: ativaPorFator, falso positivo prevalece; entre as demais vale a mais recente',
    [Empresas::ativaPorFator([$mk(1, 'falso_positivo'), $mk(2, 'confirmado')])['empresa']['1']['x']['id'], Empresas::ativaPorFator([$mk(1, 'confirmado'), $mk(2, 'falso_positivo'), $mk(3, 'duvida')])['empresa']['1']['x']['id'],
     Empresas::ativaPorFator([$mk(1, 'duvida'), $mk(2, 'inconclusivo')])['empresa']['1']['x']['id'], Empresas::ativaPorFator([$mk(1, 'confirmado'), $mk(2, 'duvida')])['empresa']['1']['x']['id']], [1, 2, 2, 2]);
// página e CSV
$fpC = Empresas::falsosPositivos(['decisao' => 'confirmado']);
$csvC = Empresas::falsosPositivosCsv(Empresas::falsosPositivos([])['itens']);
checa('cge-4: o filtro de decisão reconhece os 4 valores; o CSV traz decisão, situação, versão da regra e amostra',
    [count($fpC['itens']) >= 2, $fpC['filtros']['decisao'], Empresas::falsosPositivos(['decisao' => 'inconclusivo'])['filtros']['decisao'], Empresas::falsosPositivos(['decisao' => 'qualquer'])['filtros']['decisao'],
     str_contains($csvC, 'Versão da regra') && str_contains($csvC, ';Amostra'), str_contains($csvC, ';confirmado;'), str_contains($csvC, ';inconclusivo;'), str_contains($csvC, ';substituída;'), str_contains($csvC, Empresas::VERSAO_REGRAS), str_contains($csvC, 'sem versão'), str_contains($csvC, 'a-20261217-abc123')],
    [true, 'confirmado', 'inconclusivo', '', true, true, true, true, true, true, true]);
// precisão: sobre as linhas ativas, por fator e versão; dúvida e revogadas fora; amostra separada de avulsa
Banco::pdo()->exec('DELETE FROM risco_revisao');
$fP = $e1[1];
Banco::pdo()->exec("INSERT INTO risco_revisao (alvo, chave, fator, motivo, autor, criado) VALUES ('empresa', '90000020', '" . $fP . "', 'Linha antiga, da 044, sem versão nem amostra.', 'ana', '2026-11-25 10:00:00')");
$am = 'a-20261217-pr';
foreach (range(1, 6) as $i) { Empresas::marcarConferencia('empresa', sprintf('9000%04d', $i), $fP, 'confirmado', $motivoOk, 'ana', $am); }
foreach ([7, 8] as $i) { Empresas::marcarFalsoPositivo('empresa', sprintf('9000%04d', $i), $fP, $motivoOk, 'ana', $am); }
Empresas::marcarConferencia('empresa', '90000009', $fP, 'inconclusivo', $motivoOk, 'ana', $am);
Empresas::marcarConferencia('empresa', '90000010', $fP, 'confirmado', $motivoOk, 'ana');
Empresas::marcarDuvida('empresa', '90000011', $fP, $motivoOk, 'ana');
Empresas::marcarConferencia('empresa', '90000012', $fP, 'confirmado', $motivoOk, 'ana', $am);
Empresas::marcarConferencia('empresa', '90000012', $fP, 'inconclusivo', $motivoOk, 'ana', $am);   // a confirmada fica revogada e não conta
$pr = array_column(Empresas::precisaoPorFator(), null, 'versao');
$pv = array_values(array_filter(Empresas::precisaoPorFator(), static fn($r) => $r['alvo'] === 'empresa' && $r['fator'] === $fP));
$g = $pr[Empresas::VERSAO_REGRAS];
checa('cge-4 precisão: confirmados, rejeitados, inconclusivos, n e precisão; dúvida e revogadas fora; amostra e avulsas separadas',
    [count($pv), $g['confirmados'], $g['rejeitados'], $g['inconclusivos'], $g['n'], round($g['precisao'], 4), $g['de_amostra'], $g['avulsas'], $g['amostra_confirmados'], $g['amostra_rejeitados'], $g['amostra_n'], $g['amostra_precisao'], $g['rotulo']],
    [2, 7, 2, 2, 9, round(7 / 9, 4), 10, 1, 6, 2, 8, 0.75, Empresas::PESOS[$fP][1]]);
checa('cge-4 precisão: intervalo de Wilson total e só da amostra; a linha antiga entra como "sem versão"', [array_map(fn($x) => round($x, 3), $g['amostra_intervalo']), array_map(fn($x) => round($x, 3), $g['intervalo']), $pr['sem versão']['rejeitados'], $pr['sem versão']['n'], $pr['sem versão']['precisao'], $pr['sem versão']['avulsas'],
    array_map(fn($x) => round($x, 3), $pr['sem versão']['intervalo'])], [[0.409, 0.929], array_map(fn($x) => round($x, 3), Empresas::wilson(7, 9)), 1, 1, 0.0, 1, [0.0, 0.793]]);
checa('wilson: valores conhecidos (6 de 8, 0 de 5, 8 de 8), n zero e entrada inválida', [array_map(fn($x) => round($x, 3), Empresas::wilson(6, 8)), array_map(fn($x) => round($x, 3), Empresas::wilson(0, 5)), array_map(fn($x) => round($x, 3), Empresas::wilson(8, 8)),
    Empresas::wilson(0, 0), Empresas::wilson(3, 2), Empresas::wilson(-1, 4)], [[0.409, 0.929], [0.0, 0.434], [0.676, 1.0], null, null, null]);
// amostra com semente fixa: pura, determinística, independente da ordem da população
$pop = array_map(static fn($i) => sprintf('%08d', $i), range(1, 30));
$h = []; foreach ($pop as $c) { $h[$c] = sha1('abc|' . $c); } asort($h, SORT_STRING);
$esperada = array_map('strval', array_slice(array_keys($h), 0, 5));
$a1 = Empresas::amostraConferencia($pop, 5, 'abc');
$todos = Empresas::amostraConferencia($pop, 100, 'abc');
$sorted = $todos; sort($sorted);
checa('amostraConferencia: mesma semente = mesma lista (e a de sha1 independente), ordem da população não importa, outra semente muda, n maior devolve tudo, n zero devolve nada, duplicata sai',
    [$a1, Empresas::amostraConferencia($pop, 5, 'abc'), Empresas::amostraConferencia(array_reverse($pop), 5, 'abc'), Empresas::amostraConferencia($pop, 5, 'xyz') !== $a1, count($todos), $sorted === $pop, Empresas::amostraConferencia($pop, 0, 'abc'),
     Empresas::amostraConferencia(['1', '1', 1], 3, 'abc'), array_slice($todos, 0, 5)],
    [$esperada, $esperada, $esperada, true, 30, true, [], ['1'], $esperada]);
$na = Empresas::novaAmostra('empresa', $e1[1], 3, 'abc123');
checa('novaAmostra: identificador a-AAAAMMDD-semente, n respeitado, repetível com a mesma semente, semente e n validados',
    [$na['id'], $na['semente'], count($na['itens']) <= 3, $na === Empresas::novaAmostra('empresa', $e1[1], 3, 'abc123'), Empresas::novaAmostra('empresa', $e1[1], 500, 'abc123')['n'], Empresas::novaAmostra('empresa', $e1[1], 0, 'abc123')['n'],
     $lanca(fn() => Empresas::novaAmostra('empresa', $e1[1], 3, 'ABC')), $lanca(fn() => Empresas::novaAmostra('empresa', $e1[1], 3, str_repeat('a', 21))), preg_match('/^[a-z0-9]{8}$/', Empresas::novaAmostra('empresa', $e1[1], 3)['semente'])],
    ['a-' . date('Ymd') . '-abc123', 'abc123', true, true, 50, 1, 'Semente inválida: use de 1 a 20 letras minúsculas e números.', 'Semente inválida: use de 1 a 20 letras minúsculas e números.', 1]);
Banco::pdo()->exec('DELETE FROM risco_revisao');   // as provas seguintes e a prova HTTP partem sem marcações
// Eventos da linha do tempo da ALFA para as provas HTTP: a ficha pública não pode ter o nome nem o CPF; o painel tem.
Banco::pdo()->exec("INSERT INTO empresa_evento (raiz,tipo,data,data_min,edicao,pessoa,cpf_mascarado,qualificacao,`de`,`para`) VALUES "
    . "('29962016','socio_entrada','2023-12-01',NULL,'2026-10','BELTRANO EVENTO DE TESTE','***777888**','Sócio-Administrador',NULL,NULL),"
    . "('29962016','socio_saida','2026-10-01','2026-07-01','2026-10','CICLANA EVENTO DE TESTE','***999111**','Sócia',NULL,NULL),"
    . "('29962016','sede','2025-01-01',NULL,'2026-10',NULL,NULL,NULL,'NITEROI','RIO DE JANEIRO')");
// Doações eleitorais da ALFA para as provas HTTP: o painel e o /interno têm nome, CPF mascarado, candidato e valor; a ficha pública só as frases.
Banco::pdo()->exec("INSERT INTO empresa_doacao (raiz,ano,tipo,origem,doador_nome,cpf_mascarado,qualificacao,era_socio,candidato_nome,candidato_cargo,partido,eleito,situacao,data,valor) VALUES "
    . "('29962016',2022,'candidato',NULL,'POLITICO SOCIO HTTP DE TESTE','***414141**','Sócio-Administrador','sim','POLITICO SOCIO HTTP DE TESTE','DEPUTADO ESTADUAL','PTT',1,'ELEITO POR QP','2022-10-02',NULL),"
    . "('29962016',2022,'socio','direta','DOADORA HTTP UM DE TESTE','***515151**','Sócia','sim','CANDIDATO HTTP FICTICIO UM','DEPUTADO FEDERAL','PTT',0,'SUPLENTE','2022-09-10',4321.00),"
    . "('29962016',2022,'socio','direta','DOADOR HTTP DOIS SOUZA','***616161**','Sócio','sim','CANDIDATO HTTP FICTICIO UM','DEPUTADO FEDERAL','PTT',0,'SUPLENTE','2022-09-12',1234.00),"
    . "('29962016',2014,'pj','direta',NULL,NULL,NULL,'sim','CANDIDATO PJ HTTP DE TESTE','DEPUTADO FEDERAL','PTT',0,'NÃO ELEITO','2014-09-05',9999.00)");
// Calibragens de 26/11/2026 (aprovadas pelo usuário): situação com data de referência, vigência por regime, emergencial irregular,
// heterogêneo com mínimo de 20 (acima, junto ao heterogêneo) e sócio sancionado só administrador. Raízes 72000xxx, sem relação com as outras provas.
$cbCod = 95000;
function cbRaiz(int $n): string { return (string)(72000000 + $n); }
function cbEmpresa(int $n, string $pub): string {   // empresa só com uma publicação no Diário (para o score por empresa)
    $r = cbRaiz($n);
    ato('cb-e' . $n, $pub); empresa('cb-e' . $n, 'instrumento', 'CB EMPRESA ' . $n . ' LTDA', 'cb empresa ' . $n . ' ltda', $r . '000100');
    return $r;
}
function cbReceita(string $raiz, string $situacao, ?string $dataSituacao): void {
    Banco::pdo()->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,data_situacao) VALUES (?,'2000-01-01',?,'RJ','2026-10',?)")->execute([$raiz, $situacao, $dataSituacao]);
}
function cbSiga(string $raiz, string $proc, string $unidade, ?string $d, ?string $ini, ?string $fim, ?string $regime, string $emerg = 'N', string $objeto = 'objeto fictício'): void {
    global $cbCod;
    Banco::pdo()->prepare("INSERT INTO siga_contrato (codigo,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,inicio,fim,emergencial,regime,objeto,tipo_aquisicao) VALUES (?,?,?,?,'CB','cb',?,'Ativo',?,?,?,?,?,?,'Pregão')")
        ->execute([++$cbCod, $proc, preg_replace('/\D/', '', $proc), $unidade, $raiz . '000100', $d, $ini, $fim, $emerg, $regime, $objeto]);
}
function cbDiario(string $raiz, string $num, string $proc, string $pub, ?string $ini, ?string $fim): void {
    $id = 'cb-' . $num;
    atoPasta($id, $pub); instr($id, $num, $proc, $pub, $ini, $fim, 'Contrato nº ' . $num);
    empresa($id, 'instrumento', 'CB EMPRESA ' . $raiz . ' LTDA', 'cb empresa ' . $raiz . ' ltda', $raiz . '000100');
}
function cbProc(int $k): string { return sprintf('SEI-720001/%06d/2025', $k); }

// Calibragem 1: situação.
checa('calibragem 1: situacaoConta compara a data da situação com a referência (sem data ou sem referência, conta)',
    [Empresas::situacaoConta('2021-05-03', '2022-02-10'), Empresas::situacaoConta('2022-02-10', '2022-02-10'), Empresas::situacaoConta('2022-02-11', '2022-02-10'),
     Empresas::situacaoConta(null, '2022-02-10'), Empresas::situacaoConta('2023-01-01', null)], [true, true, false, true, true]);
checa('calibragem 1: referenciaSituacao é a mais recente entre publicação, contratação e o menor entre hoje e o maior fim',
    [Empresas::referenciaSituacao('2022-02-10', '2021-01-01', null, '2026-11-26'), Empresas::referenciaSituacao('2020-01-01', '2023-05-05', '2022-01-01', '2026-11-26'),
     Empresas::referenciaSituacao('2020-01-01', null, '2030-01-01', '2026-11-26'), Empresas::referenciaSituacao('2020-01-01', null, '2024-03-03', '2026-11-26'),
     Empresas::referenciaSituacao(null, null, null, '2026-11-26')], ['2022-02-10', '2023-05-05', '2026-11-26', '2024-03-03', null]);
$r = cbEmpresa(1, '2022-02-10'); cbReceita($r, 'Baixada', '2021-05-03');                                                 // baixa antes do último ato: pontua
$r = cbEmpresa(2, '2022-02-10'); cbReceita($r, 'Baixada', '2023-01-15');                                                 // baixa um ano depois do último ato: não
$r = cbEmpresa(3, '2020-01-01'); cbReceita($r, 'Baixada', '2023-01-15'); cbSiga($r, 'SIGA-S3', 'UNID S', '2023-03-01', null, null, null);   // contratou depois da baixa pelo SIGA: pontua
$r = cbEmpresa(4, '2020-01-01'); cbReceita($r, 'Inapta', '2024-06-01'); cbSiga($r, 'SIGA-S4', 'UNID S', '2021-01-01', '2021-01-01', '2099-12-31', null);   // contrato ainda vigente: pontua
$r = cbEmpresa(5, '2020-01-01'); cbReceita($r, 'Inapta', '2024-06-01'); cbSiga($r, 'SIGA-S5', 'UNID S', '2021-01-01', '2021-01-01', '2023-01-01', null);   // vigência acabou antes: não
$r = cbEmpresa(6, '2022-02-10'); cbReceita($r, 'Baixada', null);                                                          // sem data da situação: pontua
$cbi = array_column(Empresas::riscos()['itens'], null, 'raiz');
$cbSit = static fn(int $n): ?string => $cbi[cbRaiz($n)]['fatores']['situacao'] ?? null;
checa('calibragem 1: baixa antes do último ato pontua, com a data de referência no detalhe', $cbSit(1), 'Baixada desde 03/05/2021; último ato com o Estado em 10/02/2022');
checa('calibragem 1: baixa um ano depois do último ato não pontua', $cbSit(2), null);
checa('calibragem 1: contratação no SIGA depois da baixa, ou contrato ainda vigente, pontua; vigência que acabou antes da inaptidão não',
    [$cbSit(3), $cbSit(4) !== null, $cbSit(5)], ['Baixada desde 15/01/2023; último ato com o Estado em 01/03/2023', true, null]);
checa('calibragem 1: sem data da situação continua pontuando e o detalhe avisa', $cbSit(6), 'Baixada (sem data da situação); último ato com o Estado em 10/02/2022');

// Calibragem 5: sócio sancionado só se administra (Lei 14.133, art. 160).
checa('calibragem 5: qualificacaoAdministra (lista explícita; procurador, conselheiro, sócio simples e nulo ficam fora)',
    array_map([Empresas::class, 'qualificacaoAdministra'], ['Sócio-Administrador', 'Administrador', 'Diretor', 'Presidente', 'Titular de Empresa Individual Imobiliária', 'Empresário', 'Sócio-Gerente',
        'Procurador', 'Conselheiro de Administração', 'Sócio', 'Sócio Capitalista', 'Sócio Ostensivo', 'Representante Legal', '', null]),
    [true, true, true, true, true, true, true, false, false, false, false, false, false, false, false]);
$cbSocios = [[11, 'Sócio-Administrador', 'ADM UM'], [12, 'Diretor', 'ADM DOIS'], [13, 'Procurador', 'PROC TRES'], [14, 'Sócio', 'SOCIO QUATRO'], [15, null, 'NULO CINCO']];
foreach ($cbSocios as [$n, $q, $nome]) {
    $r = cbEmpresa($n, '2026-01-10');
    $cpf = '***' . str_repeat((string)($n % 10), 6) . '**';
    Banco::pdo()->prepare('INSERT INTO empresa_socio (raiz,nome,nome_normalizado,cpf_mascarado,qualificacao,entrada,edicao) VALUES (?,?,?,?,?,?,?)')->execute([$r, $nome, strtolower($nome), $cpf, $q, '2020-01-01', '2026-10']);
    Banco::pdo()->prepare("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,cpf_mascarado,nome,nome_normalizado,categoria,inicio,fim,publicacao,orgao,uf,esfera) VALUES ('CEIS','F',NULL,?,?,?,'Inidoneidade','2024-01-01',NULL,NULL,'TCU',NULL,'FEDERAL')")
        ->execute([$cpf, $nome, strtolower($nome)]);
}
$cbi = array_column(Empresas::riscos()['itens'], null, 'raiz');
$cbSoc = static fn(int $n): ?string => $cbi[cbRaiz($n)]['fatores']['socio_sancionado'] ?? null;
checa('calibragem 5: sócio-administrador e diretor sancionados pontuam (com a qualificação no detalhe); procurador, sócio simples e qualificação nula não',
    [$cbSoc(11), $cbSoc(12), $cbSoc(13), $cbSoc(14), $cbSoc(15)],
    ['ADM UM (Sócio-Administrador): Inidoneidade (CGU CEIS, TCU)', 'ADM DOIS (Diretor): Inidoneidade (CGU CEIS, TCU)', null, null, null]);

// Calibragem 2: vigência longa pelo regime (8.666: 60 meses; 14.133: 120 meses; sem SIGA, pela data da primeira publicação).
checa('calibragem 2: regimeContrato e limiteVigenciaMeses', [Empresas::regimeContrato('Lei 14.133/2021', '2019-01-01'), Empresas::regimeContrato('Lei 8.666/1993', '2025-01-01'),
    Empresas::regimeContrato('Lei 13.303/2016', '2025-01-01'), Empresas::regimeContrato(null, '2023-12-31'), Empresas::regimeContrato(null, '2024-01-01'),
    Empresas::limiteVigenciaMeses('8666'), Empresas::limiteVigenciaMeses('14133'), Empresas::limiteVigenciaMeses('13303')],
    [['14133', 'SIGA'], ['8666', 'SIGA'], ['13303', 'SIGA'], ['8666', 'presumido'], ['14133', 'presumido'], 60, 120, 60]);
$r = cbRaiz(21); cbDiario($r, 'CBV1/2019', cbProc(2101), '2019-01-02', '2019-01-01', '2025-02-01');                       // sem SIGA, 2019: 8.666 presumida, 73 meses: pontua
$r = cbRaiz(22); cbDiario($r, 'CBV2/2024', cbProc(2201), '2024-03-01', '2024-03-01', '2031-03-01');                       // sem SIGA, 2024: 14.133 presumida, 84 meses: não
$r = cbRaiz(23); cbDiario($r, 'CBV3/2023', cbProc(2301), '2023-06-01', '2023-06-01', '2031-06-01'); cbSiga($r, cbProc(2301), 'UNID V', '2023-06-01', null, null, 'Lei 14.133/2021');   // o regime do SIGA vale mais que a data: 96 meses, não
$r = cbRaiz(24); cbDiario($r, 'CBV4/2025', cbProc(2401), '2025-01-01', '2025-01-01', '2031-01-01'); cbSiga($r, cbProc(2401), 'UNID V', '2025-01-01', null, null, 'Lei 8.666/1993');   // 72 meses na 8.666: pontua
$r = cbRaiz(25); cbDiario($r, 'CBV5/2025', cbProc(2501), '2025-01-01', '2025-01-01', '2036-01-01');                       // 14.133 presumida, 132 meses: pontua
$r = cbRaiz(26); cbDiario($r, 'CBV6/2025', cbProc(2601), '2025-01-01', '2025-01-01', '2035-01-01');                       // 14.133, exatamente 120 meses: não
// Calibragem 3: emergencial recontratado ou acima do prazo legal.
$emg = static function (int $n, string $proc, string $unid, string $d, ?string $ini, ?string $fim, ?string $regime, string $objeto = 'objeto fictício', ?string $diarioIni = null, ?string $diarioFim = null) {
    $r = cbRaiz($n);
    cbSiga($r, $proc, $unid, $d, $ini, $fim, $regime, 'S', $objeto);
    return $r;
};
$pr = 3000;
$P = static function () use (&$pr): string { return cbProc(++$pr); };
// Recontratado (corrigido em 26/11/2026, STF ADI 6890): só a MESMA situação emergencial (mesmo objeto) com prazo total acima do legal.
$INS = 'Aquisição emergencial de insulina glargina caneta'; $FIO = 'Aquisição emergencial de fio de sutura nylon'; $LAM = 'Aquisição emergencial de lâmina de dermátomo';
$ce = static function (int $n, string $tag, string $unid, string $d, string $fim, string $objeto, ?string $proc = null) use ($emg, $P, $L14): string {   // emergencial no SIGA e contrato no Diário
    $proc ??= $P();
    $r = $emg($n, $proc, $unid, $d, $d, $fim, $L14, $objeto);
    cbDiario($r, 'CBE' . $tag, $proc, $d, $d, $fim);
    return $proc;
};
// E1: mesmo objeto, 14 meses no total (jan/2025 a mar/2026): a recontratação pontua, a primeira não.
$p1a = $ce(31, '1A/2025', 'UNID E', '2025-01-10', '2025-04-10', $INS); $p1b = $ce(31, '1B/2026', 'UNID E', '2026-03-10', '2026-03-31', $INS);
// E2: mesmo objeto, mas 10 meses no total: não. E3: outra unidade: não. E4: mesmo dia: não.
$ce(32, '2A/2025', 'UNID E', '2025-03-01', '2025-06-01', $INS); $ce(32, '2B/2025', 'UNID E', '2025-10-01', '2026-01-01', $INS);
$ce(33, '3A/2025', 'UNID E1', '2025-01-10', '2025-04-10', $INS); $ce(33, '3B/2026', 'UNID E2', '2026-03-10', '2026-03-31', $INS);
$ce(34, '4A/2026', 'UNID E', '2026-03-10', '2026-03-31', $INS); $ce(34, '4B/2026', 'UNID E', '2026-03-10', '2026-03-31', $INS);
// E5: o caso real da Fundação Saúde: itens diferentes do mesmo distribuidor em emergenciais separados (14 meses a 16 meses): não.
$ce(35, '5A/2025', 'UNID E', '2025-01-10', '2025-04-10', $INS); $ce(35, '5B/2026', 'UNID E', '2026-03-10', '2026-03-31', $FIO); $ce(35, '5C/2026', 'UNID E', '2026-05-10', '2026-05-31', $LAM);
// E6: mesmo objeto, anterior há mais de 36 meses: não. E7: objeto vazio: não (não acusa).
$ce(36, '6A/2021', 'UNID E', '2021-01-01', '2021-03-01', $INS); $ce(36, '6B/2025', 'UNID E', '2025-04-10', '2025-05-01', $INS);
$ce(37, '7A/2025', 'UNID E', '2025-01-10', '2025-04-10', ''); $ce(37, '7B/2026', 'UNID E', '2026-03-10', '2026-03-31', '');
// E8: dois emergenciais do mesmo processo: não é outro processo.
$p8 = $ce(38, '8A/2025', 'UNID E', '2025-01-10', '2025-04-10', $INS); $ce(38, '8B/2026', 'UNID E', '2026-03-10', '2026-03-31', $INS, $p8);
// E9: encadeamento de três (jan/2025, set/2025, mar/2026; 17 meses no total): só a última pontua.
$ce(39, '9A/2025', 'UNID E', '2025-01-10', '2025-04-10', $INS); $ce(39, '9B/2025', 'UNID E', '2025-09-10', '2025-12-10', $INS); $ce(39, '9C/2026', 'UNID E', '2026-03-10', '2026-06-10', $INS);
// E9 a E13: acima do prazo. 14.133: 12 meses + 30 dias; 8.666: 180 + 30 dias; sem datas no SIGA, vale o Diário.
$r = $emg(41, $pa = $P(), 'UNID F', '2026-01-01', '2026-01-01', '2027-02-01', $L14); cbDiario($r, 'CBE9/2026', $pa, '2026-01-05', '2026-01-01', '2026-02-01');     // 13 meses no SIGA: pontua
$r = $emg(42, $pa = $P(), 'UNID F', '2026-01-01', '2026-01-01', '2027-01-31', $L14); cbDiario($r, 'CBE10/2026', $pa, '2026-01-05', '2026-01-01', '2026-02-01');    // 12 meses + 30 dias: não
$r = $emg(43, $pa = $P(), 'UNID F', '2020-01-01', '2020-01-01', '2020-07-30', $L8); cbDiario($r, 'CBE11/2020', $pa, '2020-01-05', '2020-01-01', '2020-02-01');     // 211 dias na 8.666: pontua
$r = $emg(44, $pa = $P(), 'UNID F', '2020-01-01', '2020-01-01', '2020-07-29', $L8); cbDiario($r, 'CBE12/2020', $pa, '2020-01-05', '2020-01-01', '2020-02-01');     // 210 dias: não
$r = $emg(45, $pa = $P(), 'UNID F', '2026-02-01', null, null, null); cbDiario($r, 'CBE13/2026', $pa, '2026-02-05', '2026-02-01', '2027-06-01');                       // SIGA sem datas: vale o Diário, 16 meses: pontua
$r = $emg(46, $pa = $P(), 'UNID F', '2026-02-01', null, null, null); cbDiario($r, 'CBE14/2026', $pa, '2026-02-05', '2026-02-01', '2027-01-01');                       // Diário com 11 meses: não
$r = cbRaiz(47); cbSiga($r, $pa = $P(), 'UNID F', '2026-01-01', '2026-01-01', '2027-06-01', $L14, 'N'); cbDiario($r, 'CBE15/2026', $pa, '2026-01-05', '2026-01-01', '2027-06-01');   // não emergencial: não
$rcb = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$cbn = [];
foreach ($rcb['itens'] as $i) { $cbn[$i['numero']] = $i; }
$cbf = static fn(string $n): array => array_values(array_diff(array_keys($cbn[$n]['fatores'] ?? []), ['empresa_alto', 'empresa_medio']));
checa('calibragem 2: vigência longa por regime (8.666 presumida e do SIGA pontuam; 14.133 presumida e do SIGA até 120 meses não; 132 meses na 14.133 pontua)',
    [$cbf('CBV1/2019'), $cbf('CBV2/2024'), $cbf('CBV3/2023'), $cbf('CBV4/2025'), $cbf('CBV5/2025'), $cbf('CBV6/2025')],
    [['vigencia_longa'], [], [], ['vigencia_longa'], ['vigencia_longa'], []]);
checa('calibragem 2: o detalhe cita o regime e de onde veio', [$cbn['CBV1/2019']['fatores']['vigencia_longa'], $cbn['CBV4/2025']['fatores']['vigencia_longa'], $cbn['CBV5/2025']['fatores']['vigencia_longa']],
    ['de 01/01/2019 a 01/02/2025, acima de 60 meses; Lei 8.666 (regime presumido pela data)', 'de 01/01/2025 a 01/01/2031, acima de 60 meses; Lei 8.666 (regime do SIGA)',
     'de 01/01/2025 a 01/01/2036, acima de 120 meses; Lei 14.133 (regime presumido pela data)']);
checa('calibragem 3: mesmo objeto com 14 meses no total pontua (a recontratação, não a primeira); 10 meses, outra unidade, mesmo dia, itens diferentes (caso real), mais de 36 meses, objeto vazio e mesmo processo não',
    [$cbf('CBE1A/2025'), $cbf('CBE1B/2026'), $cbf('CBE2B/2025'), $cbf('CBE3B/2026'), $cbf('CBE4B/2026'), $cbf('CBE5B/2026'), $cbf('CBE5C/2026'), $cbf('CBE6B/2025'), $cbf('CBE7B/2026'), $cbf('CBE8B/2026')],
    [['emergencial'], ['emergencial_irregular'], ['emergencial'], ['emergencial'], ['emergencial'], ['emergencial'], ['emergencial'], ['emergencial'], ['emergencial'], ['emergencial']]);
checa('calibragem 3: encadeamento de três emergenciais do mesmo objeto: só a última, com 17 meses no total, pontua; o detalhe conta o encadeamento',
    [$cbf('CBE9A/2025'), $cbf('CBE9B/2025'), $cbf('CBE9C/2026'), str_contains($cbn['CBE9C/2026']['fatores']['emergencial_irregular'] ?? '', 'encadeamento de 3 emergenciais desde 10/01/2025')],
    [['emergencial'], ['emergencial'], ['emergencial_irregular'], true]);
checa('calibragem 3: o detalhe do recontratado cita a ADI 6890, as duas contratações (processos, datas, SIGA) e a unidade',
    array_map(static fn($t) => str_contains($cbn['CBE1B/2026']['fatores']['emergencial_irregular'], $t),
        ['ADI 6890', 'processo ' . $p1b . ' em 10/03/2026 (SIGA ', 'depois do processo ' . $p1a . ' em 10/01/2025 (SIGA ', 'UNID E']), [true, true, true, true]);
checa('calibragem 3: acima do prazo (14.133: 12 meses + 30 dias; 8.666: 180 + 30 dias; sem datas no SIGA vale o Diário)',
    [$cbf('CBE9/2026'), $cbf('CBE10/2026'), $cbf('CBE11/2020'), $cbf('CBE12/2020'), $cbf('CBE13/2026'), $cbf('CBE14/2026'), $cbf('CBE15/2026')],
    [['emergencial_irregular'], ['emergencial'], ['emergencial_irregular'], ['emergencial'], ['emergencial_irregular'], ['emergencial'], []]);
checa('calibragem 3: o detalhe do prazo diz a base legal e a fonte', [str_contains($cbn['CBE9/2026']['fatores']['emergencial_irregular'], 'acima do prazo legal: vigência de 01/01/2026 a 01/02/2027 (SIGA'),
    str_contains($cbn['CBE9/2026']['fatores']['emergencial_irregular'], 'Lei 14.133, art. 75, VIII'), str_contains($cbn['CBE11/2020']['fatores']['emergencial_irregular'], 'Lei 8.666, art. 24, IV'),
    str_contains($cbn['CBE13/2026']['fatores']['emergencial_irregular'], '(Diário, somados os aditivos)')], [true, true, true, true]);
checa('calibragem 3: fator novo de 25 pontos, no grupo do emergencial (só o mais grave conta) e visível no eixo de contratação direta',
    [Empresas::PESOS_CONTRATO['emergencial_irregular'][0], Empresas::pontuarContrato(['emergencial_irregular' => 'x', 'emergencial' => 'y', 'contratacao_direta' => 'z']),
     Empresas::pontuarContrato(['emergencial' => 'y', 'contratacao_direta' => 'z']), $cbn['CBE1B/2026']['pontos'], in_array('emergencial_irregular', Empresas::EIXOS_ORGAO['direta'][2], true)],
    [25, 25, 15, 25, true]);
$o = static fn(int $c, string $p, string $d, ?string $fim, string $objeto, string $u = 'U'): array => ['codigo' => $c, 'p' => $p, 'processo' => 'P' . $p, 'unidade' => $u, 'd' => $d, 'fim' => $fim, 'objeto' => $objeto];
checa('calibragem 3: emergencialRecontratado e emergencialPrazoExcedido, puras',
    [Empresas::emergencialRecontratado($o(2, '2', '2026-03-10', '2026-03-31', $INS), [$o(1, '1', '2025-01-10', '2025-04-10', $INS)], '14133')['anterior']['codigo'] ?? null,
     Empresas::emergencialRecontratado($o(2, '2', '2026-03-10', '2026-03-31', $FIO), [$o(1, '1', '2025-01-10', '2025-04-10', $INS)], '14133'),
     Empresas::emergencialRecontratado($o(2, '2', '2026-03-10', '2026-03-31', $INS), [$o(1, '1', '2025-01-10', '2025-04-10', $INS)], '14133') !== null,
     Empresas::emergencialRecontratado($o(2, '2', '2025-07-10', '2025-08-10', $INS), [$o(1, '1', '2025-01-10', '2025-04-10', $INS)], '14133'),
     Empresas::emergencialRecontratado($o(2, '2', '2025-07-10', '2025-08-10', $INS), [$o(1, '1', '2025-01-10', '2025-04-10', $INS)], '8666') !== null,
     Empresas::emergencialPrazoExcedido('2026-01-01', '2027-01-31', '14133'), Empresas::emergencialPrazoExcedido('2026-01-01', '2027-02-01', '14133'),
     Empresas::emergencialPrazoExcedido('2020-01-01', '2020-07-29', '8666'), Empresas::emergencialPrazoExcedido('2020-01-01', '2020-07-30', '13303'), Empresas::emergencialPrazoExcedido(null, '2027-02-01', '14133')],
    [1, null, true, null, true, false, true, false, true, false]);
checa('calibragem 3: mesmoObjeto (Jaccard >= 0,5 das palavras distintivas; genéricas e curtas fora; vazio não acusa)',
    [Empresas::mesmoObjeto($INS, $FIO), Empresas::mesmoObjeto($INS, 'AQUISIÇÃO DE INSULINA GLARGINA'), Empresas::mesmoObjeto('insulina glargina caneta', 'insulina glargina'),
     Empresas::mesmoObjeto('insulina glargina caneta', 'insulina nph agulha'), Empresas::mesmoObjeto('', $INS), Empresas::mesmoObjeto(null, null),
     Empresas::mesmoObjeto('Aquisição de insumos vitais para a unidade', 'Aquisição de insumos vitais para a unidade'), Empresas::mesmoObjeto('Fio de sutura', 'Fio de sutura')],
    [false, true, true, false, false, false, false, true]);
// Ajuste de 26/11/2026: elos a 90 dias ou mais; ente público (natureza 1xxx) fora do emergencial_irregular.
$ce(50, 'AA/2025', 'UNID E', '2025-01-10', '2025-04-10', $INS); $ce(50, 'AB/2025', 'UNID E', '2025-05-10', '2026-03-31', $INS);      // 120 dias, total de 14 meses: pontua
$ce(51, 'BA/2025', 'UNID E', '2025-01-10', '2025-12-31', $INS); $ce(51, 'BB/2025', 'UNID E', '2025-01-11', '2026-02-10', $INS);      // 1 dia (compras paralelas): não
$ce(52, 'CA/2026', 'UNID G', '2026-01-01', '2027-02-01', $INS); $ce(53, 'CB/2026', 'UNID G', '2026-01-01', '2027-02-01', $INS);       // acima do prazo (b): 52 é ente público, 53 não
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza) VALUES ('" . cbRaiz(52) . "','2000-01-01','Ativa','RJ','2026-10','1015'),('" . cbRaiz(53) . "','2000-01-01','Ativa','RJ','2026-10','2062')");
$rcb = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$cbn = [];
foreach ($rcb['itens'] as $i) { $cbn[$i['numero']] = $i; }
$cbf = static fn(string $n): array => array_values(array_diff(array_keys($cbn[$n]['fatores'] ?? []), ['empresa_alto', 'empresa_medio']));
checa('ajuste: 120 dias entre os elos pontua; 1 dia de diferença (compras paralelas) não; ente público fica sem o emergencial_irregular, empresa comum não',
    [$cbf('CBEAB/2025'), $cbf('CBEBB/2025'), $cbf('CBECA/2026'), $cbf('CBECB/2026')],
    [['emergencial_irregular'], ['emergencial'], ['emergencial'], ['emergencial_irregular']]);
checa('ajuste: emergencialRecontratado exige 90 dias entre os elos (1 dia com prazo total longo não; 90 dias sim)',
    [Empresas::emergencialRecontratado($o(2, '2', '2025-01-11', '2026-03-31', $INS), [$o(1, '1', '2025-01-10', '2025-02-10', $INS)], '14133'),
     Empresas::emergencialRecontratado($o(2, '2', '2025-04-10', '2026-03-31', $INS), [$o(1, '1', '2025-01-10', '2025-02-10', $INS)], '14133') !== null,
     Empresas::emergencialRecontratado($o(2, '2', '2025-04-09', '2026-03-31', $INS), [$o(1, '1', '2025-01-10', '2025-02-10', $INS)], '14133')],
    [null, true, null]);
// Cobertura do SIGA (A8, 26/11/2026): contratada do SIGA sem contrato lido no Diário entra na fila com origem 'siga'. 73000001: só no SIGA, inidoneidade
// federal vigente, aberta pouco antes da primeira contratação; 73000002: ente público (natureza 1xxx), fica fora; 73000003: só contrato cancelado, não entra.
$antesRs = Empresas::riscos();
$antesSiga = array_column($antesRs['itens'], null, 'cnpj');
fxSiga('73000001', 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', 2500000.0, 'Pregão', $L14);
fxSiga('73000002', 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', 2500000.0, 'Pregão', $L14);
fxSiga('73000003', 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', 2500000.0, 'Pregão', $L14, 'N', 'Cancelado');
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza) VALUES ('73000001','2026-05-01','Ativa','RJ','2026-10','2062'),('73000002','2001-01-01','Ativa','RJ','2026-10','1015')");
Banco::pdo()->exec("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,cpf_mascarado,nome,nome_normalizado,categoria,inicio,fim,publicacao,orgao,uf,esfera) VALUES "
    . "('CEIS','J','73000001000100',NULL,'FX','fx','Declaração de Inidoneidade','2026-01-01','2099-01-01','2026-01-02','CGU',NULL,'FEDERAL')");
$rSiga = Empresas::riscos();
$porSiga = array_column($rSiga['itens'], null, 'cnpj');
$soSiga = $porSiga['73000001000100'] ?? null;
checa('cobertura SIGA: empresa só no SIGA entra na fila com origem siga, nome do SIGA, sem órgão e com a unidade',
    [$soSiga['origem'] ?? null, $soSiga['nome'] ?? null, $soSiga['orgaos'] ?? null, $soSiga['unidades_siga'] ?? null, $soSiga['primeira'] ?? null],
    ['siga', 'FX', [], ['SECRETARIA DE TESTE DO SIGA'], '2026-06-01']);
checa('cobertura SIGA: a sanção federal vigente dela pontua, e a empresa recém-aberta diz "primeira contratação no SIGA"',
    [isset($soSiga['fatores']['sancao_vigente']), $soSiga['fatores']['recem_aberta'] ?? null, isset($soSiga['fatores']['valor_medio'])],
    [true, 'aberta em 01/05/2026; primeira contratação no SIGA em 01/06/2026', true]);
// Conferência de 26/11/2026 (regras-fp-7): abertura DEPOIS do primeiro ato (Farma-Rápida: aberta em 2017, primeiro contrato em 2011) não é recém-aberta.
fxSiga('73000004', 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', 2500000.0, 'Pregão', $L14);
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza) VALUES ('73000004','2026-08-01','Ativa','RJ','2026-10','2062')");
$depois = array_column(Empresas::riscos()['itens'], null, 'cnpj')['73000004000100'] ?? null;
checa('recém-aberta: abertura depois da primeira contratação não conta (só 0 a 12 meses antes)', isset($depois['fatores']['recem_aberta']), false);
// capital_irrisorio (regras-fp-19, 08/12/2026): capital abaixo de 1% do maior contrato de R$ 1 milhão ou mais, só sociedade empresária sem as de capital simbólico.
// 11: limitada, capital 5.000 e contrato de 2.000.000 (0,25%): marca. 12: mesma, natureza 2240 (sociedade simples): não. 13: capital 0: não.
// 14: capital 30.000 (1,5%): não. 15: contrato de 900.000: não. 16: capital 5.000 e contrato de 2.000.000 só cancelado: não (contrato fora do válido).
$codCap = $fxCod + 1;
foreach ([['73000011', '2062', 5000, 2000000.0], ['73000012', '2240', 5000, 2000000.0], ['73000013', '2062', 0, 2000000.0], ['73000014', '2062', 30000, 2000000.0],
    ['73000015', '2062', 5000, 900000.0], ['73000016', '2062', 5000, 2000000.0]] as [$rzC, $natC, $capC, $valC]) {
    fxSiga($rzC, 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', $valC, 'Pregão', $L14, 'N', $rzC === '73000016' ? 'Cancelado' : 'Ativo');
    Banco::pdo()->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,capital_social) VALUES (?,'2000-01-01','Ativa','RJ','2026-10',?,?)")->execute([$rzC, $natC, $capC]);
}
$capIt = array_column(Empresas::riscos()['itens'], null, 'cnpj');
checa('capital_irrisorio: marca só a sociedade limitada com capital abaixo de 1% do contrato (2240, capital 0, 1,5%, contrato menor e cancelado não)',
    array_map(static fn($r) => isset($capIt[$r . '000100']['fatores']['capital_irrisorio']), ['73000011', '73000012', '73000013', '73000014', '73000015', '73000016']),
    [true, false, false, false, false, false]);
checa('capital_irrisorio: detalhe com capital, contrato, código do SIGA e percentual; peso 10 e pergunta B',
    [$capIt['73000011000100']['fatores']['capital_irrisorio'] ?? null, Empresas::PESOS['capital_irrisorio'][0], Empresas::PERGUNTAS_EMPRESA['capital_irrisorio']],
    ['capital social de R$ 5.000,00 (Receita, hoje) e contrato de R$ 2.000.000,00 (SIGA ' . $codCap . ', 01/06/2026): 0,25% do contrato', 10, 'B']);
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7300001%'"); Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7300001%'");
checa('cobertura SIGA: ente público e contrato cancelado ficam fora; a do Diário continua origem diario e com os mesmos pontos',
    [isset($porSiga['73000002000100']), isset($porSiga['73000003000100']), $rSiga['excluidas_publicas'] - $antesRs['excluidas_publicas'],
     $porSiga['29962016000167']['origem'], $porSiga['29962016000167']['pontos'] === $antesSiga['29962016000167']['pontos'], count($porSiga) - count($antesSiga)],
    [false, false, 1, 'diario', true, 1]);
checa('cobertura SIGA: a ficha do Diário é nula e a das sanções abre sem erro para a empresa só do SIGA',
    [Empresas::ficha('73000001000100', $hoje), count(Empresas::sancoesDe('73000001'))], [null, 1]);
// Lei 12.846 (regras-fp-8, 26/11/2026): CNEP de pessoa jurídica, qualquer categoria e mesmo antigo, vale 25 e não soma com a sanção que o próprio CNEP gera.
// 73000005: só multa antiga no CNEP (25, não 10); 73000006: inidoneidade vigente no CEIS e multa no CNEP (conta só 30); 73000007: só CEIS antigo (10).
foreach (['73000005', '73000006', '73000007'] as $rzL) { fxSiga($rzL, 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', 100000.0, 'Pregão', $L14); }
Banco::pdo()->exec("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,fundamentacao,inicio,fim,publicacao,orgao,uf,esfera) VALUES "
    . "('CNEP','J','73000005000100','L5','l5','Multa','LEI 12846 - ART. 5º, IV, D - Frustrar licitação','2015-01-01',NULL,'2015-01-02','CGU',NULL,'FEDERAL'),"
    . "('CNEP','J','73000005000100','L5','l5','Publicação extraordinária da decisão condenatória',NULL,'2012-01-01',NULL,'2012-01-02','CGU',NULL,'FEDERAL'),"
    . "('CEIS','J','73000006000100','L6','l6','Declaração de Inidoneidade',NULL,'2026-01-01','2099-01-01','2026-01-02','CGU',NULL,'FEDERAL'),"
    . "('CNEP','J','73000006000100','L6','l6','Multa','LEI 12846 - ART. 5º, I','2015-01-01',NULL,'2015-01-02','CGU',NULL,'FEDERAL'),"
    . "('CEIS','J','73000007000100','L7','l7','Impedimento/proibição de contratar com prazo determinado',NULL,'2015-01-01','2016-01-01','2015-01-02','CGU',NULL,'FEDERAL')");
$pL = array_column(Empresas::riscos()['itens'], null, 'cnpj');
$fL = static fn(string $c): array => array_intersect_key($pL[$c]['fatores'], array_flip(['sancao_vigente', 'condenada_lei_12846', 'sancao_outro_ente', 'sancao_anterior']));
checa('Lei 12.846: só CNEP antigo dispara condenada_lei_12846 (25), não a sanção anterior (10)', [array_keys($fL('73000005000100')), Empresas::pontuar($fL('73000005000100'))], [['condenada_lei_12846'], 25]);
checa('Lei 12.846: detalhe com categoria, data, órgão, artigo e "e mais N"', $pL['73000005000100']['fatores']['condenada_lei_12846'], 'Multa em 02/01/2015 (CGU (CNEP), CGU, federal, ART. 5º, IV, D) e mais 1');
checa('Lei 12.846: inidoneidade vigente e multa no CNEP contam só o grupo (30)', [array_keys($fL('73000006000100')), Empresas::pontuar($fL('73000006000100'))], [['sancao_vigente'], 30]);
checa('Lei 12.846: só CEIS antigo continua sancao_anterior (10)', [array_keys($fL('73000007000100')), Empresas::pontuar($fL('73000007000100'))], [['sancao_anterior'], 10]);
checa('Lei 12.846: peso 25, rótulo, fonte e grupo (vigente > condenada > outro ente > anterior)', [Empresas::PESOS['condenada_lei_12846'], Empresas::pontuar(['condenada_lei_12846' => 'x', 'sancao_anterior' => 'y']),
    Empresas::pontuar(['condenada_lei_12846' => 'x', 'sancao_outro_ente' => 'y'])], [[25, 'Condenada por ato lesivo à administração pública (Lei 12.846, PAR)', 'CGU (CNEP)'], 25, 25]);
// Dispensa em série (P1), 13.979 como contratação direta (P2) e contrato só do SIGA na fila de contratos (P3), 08/12/2026. Raízes 7500xxxx, apagadas ao fim.
function dsSiga(int $cod, int $n, string $proc, string $unidade, string $d, ?string $fim, string $objeto, string $tipo = 'Dispensa - Especial', ?string $regime = 'Lei 8.666/1993', string $emerg = 'N', float $v = 1000000.0, ?string $ini = null): void {
    Banco::pdo()->prepare('INSERT INTO siga_contrato (codigo,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,inicio,fim,emergencial,regime,objeto,tipo_aquisicao,valor_total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$cod, $proc, preg_replace('/\D/', '', $proc), $unidade, 'DS EMPRESA ' . $n, 'ds empresa ' . $n, (75000000 + $n) . '000100', 'Ativo', $d, $ini, $fim, $emerg, $regime, $objeto, $tipo, $v]);
}
$OBJ = 'Serviço de vigilância patrimonial armada';
$dsTres = static function (int $n, int $cod, string $unidade = 'UNID DS', array $objs = [], array $unids = []) use ($OBJ): void {
    foreach (['2022-01-10', '2022-07-10', '2023-01-10'] as $i => $d) {
        dsSiga($cod + $i, $n, sprintf('SEI-75%06d/%06d/2022', $n, $i + 1), $unids[$i] ?? $unidade, $d, null, $objs[$i] ?? $OBJ);
    }
};
$dsTres(1, 99100);                                                                       // (a) três seguidas, 6 meses entre elas, mesmo objeto e unidade: marca
$dsTres(8, 99110);                                                                       // (a) o mesmo, com a terceira também no Diário
dsSiga(99120, 2, 'SEI-75000002/000001/2022', 'UNID DS', '2022-01-10', null, $OBJ); dsSiga(99121, 2, 'SEI-75000002/000002/2022', 'UNID DS', '2022-07-10', null, $OBJ);   // (b) só duas
$dsTres(3, 99130, 'UNID DS', ['Fornecimento de gêneros alimentícios perecíveis', 'Locação de veículos leves com motorista', 'Manutenção preventiva de elevadores']);   // (b) objetos diferentes
$dsTres(4, 99140, 'UNID DS', [], ['UNID DS', 'UNID OUTRA', 'UNID TERCEIRA']);              // (b) unidades diferentes
$dsTres(5, 99150); $dsTres(6, 99160); $dsTres(7, 99170);                                  // (c) 5: ente público (1015); 6: empresa pública (2011); 7: sociedade de economia mista (2038)
dsSiga(99180, 9, 'SEI-75000009/000001/2025', 'UNID DS', '2025-03-01', null, $OBJ, 'Dispensa de Licitação', 'Lei 14.133/2021');   // (d) só contratação direta: fora da fila
dsSiga(99181, 10, 'SEI-75000010/000001/2025', 'UNID DS', '2025-03-01', null, $OBJ, 'Lei Fed. 13.979/20 art. 4º - Combate Corona Vírus', 'Lei 14.133/2021');   // (e) 13.979 é contratação direta (no Diário)
dsSiga(99182, 11, 'SEI-75000011/000001/2025', 'UNID DS', '2025-03-01', null, $OBJ, 'Pregão', 'Lei 14.133/2021', 'N', 3000000.0);   // sancionada na assinatura, só no SIGA
dsSiga(99183, 12, 'SEI-75000012/000001/2026', 'UNID DS', '2026-01-01', '2027-06-01', $OBJ, 'Pregão', 'Lei 14.133/2021', 'S', 500000.0, '2026-01-01');   // emergencial acima do prazo, só no SIGA
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza) VALUES ('75000001','2000-01-01','Ativa','RJ','2026-10','2062'),('75000005','2000-01-01','Ativa','RJ','2026-10','1015'),"
    . "('75000006','2000-01-01','Ativa','RJ','2026-10','2011'),('75000007','2000-01-01','Ativa','RJ','2026-10','2038'),('75000008','2000-01-01','Ativa','RJ','2026-10','2062')");
Banco::pdo()->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES ('75000011000100','DS EMPRESA 11','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','P','2024-01-01','2024-01-01',NULL,'m','ORGAO DS','Vigente')");
cbDiario('75000008', 'DS8/2022', 'SEI-75000008/000003/2022', '2023-01-15', '2023-01-10', '2024-01-10');
cbDiario('75000010', 'DS10/2025', 'SEI-75000010/000001/2025', '2025-03-05', '2025-03-01', '2025-12-01');
$rsDs = Empresas::riscos();
$rcDs = Empresas::riscosContratos($rsDs, $hoje);
$eDs = array_column($rsDs['itens'], null, 'raiz');
$cDs = array_column(array_merge($rcDs['itens'], array_values($rcDs['contexto'])), null, 'chave');
$fDs = static fn(string $raiz): array => array_keys($eDs[$raiz]['fatores'] ?? []);
$kDs = static fn(int $n, int $i): string => 'siga:75' . sprintf('%06d', $n) . sprintf('%06d', $i) . '2022|' . (75000000 + $n) . '#' . (75000000 + $n);   // A9: a chave do painel leva '#raiz'
checa('dispensa em série (a): três Dispensa - Especial seguidas, 6 meses entre elas, mesmo objeto e unidade: marca a empresa; o detalhe cita unidade, n, período e soma',
    [in_array('dispensa_em_serie', $fDs('75000001'), true), $eDs['75000001']['fatores']['dispensa_em_serie'] ?? null],
    [true, '3 dispensas seguidas ("Dispensa - Especial") na UNID DS, do mesmo objeto, de 10/01/2022 a 10/01/2023, somando R$ 3.000.000,00; prazo total acima do da emergência (Lei 8.666, art. 24, IV: 180 dias, vedada a prorrogação; Lei 14.133, art. 75, VIII: 1 ano; 30 dias de tolerância). O SIGA não marca estas como emergenciais']);
checa('dispensa em série (a): no contrato (só no SIGA) marca só a terceira, com os processos, datas, SIGA, n da cadeia, "desde", a base legal e o aviso de que o SIGA não marca emergencial',
    [isset($cDs[$kDs(1, 1)]), isset($cDs[$kDs(1, 2)]), array_keys($cDs[$kDs(1, 3)]['fatores'] ?? []),
     array_map(static fn($t) => str_contains($cDs[$kDs(1, 3)]['fatores']['dispensa_em_serie'] ?? '', $t),
        ['processo SEI-75000001/000003/2022 em 10/01/2023 (SIGA 99102)', 'depois do processo SEI-75000001/000002/2022 em 10/07/2022 (SIGA 99101)', 'encadeamento de 3 dispensas desde 10/01/2022', 'UNID DS',
         'Lei 8.666, art. 24, IV', 'Lei 14.133, art. 75, VIII', 'O SIGA não marca estas como emergenciais']), $cDs[$kDs(1, 3)]['pontos'] ?? null],
    [false, false, ['dispensa_em_serie', 'valor_medio'], [true, true, true, true, true, true, true], 25]);
checa('dispensa em série: com a terceira também no Diário, o fator vai para o contrato do Diário (sem origem) e não nasce item só do SIGA para a mesma chave',
    [array_keys(array_column($rcDs['itens'], null, 'numero')['DS8/2022']['fatores'] ?? []), isset(array_column($rcDs['itens'], null, 'numero')['DS8/2022']['origem']), isset($cDs[$kDs(8, 3)])],
    [['dispensa_em_serie', 'valor_medio'], false, false]);
checa('dispensa em série (b): duas só, objetos diferentes ou unidades diferentes não marcam (empresa)', [$fDs('75000002'), $fDs('75000003'), $fDs('75000004')], [[], [], []]);
checa('dispensa em série (b): nem o contrato (só no SIGA) dessas raízes entra na fila', array_filter(array_keys($cDs), static fn($k) => preg_match('/\|7500000[234]$/', $k) === 1), []);
checa('dispensa em série (c): ente público (1015), empresa pública (2011) e sociedade de economia mista (2038) não marcam, na empresa nem no contrato',
    [$fDs('75000005'), $fDs('75000006'), $fDs('75000007'), array_filter(array_keys($cDs), static fn($k) => preg_match('/\|7500000[567]$/', $k) === 1)], [[], [], [], []]);
checa('P3 (d): contrato só no SIGA com dispensa em série entra na fila com chave siga:processo|raiz, origem siga, número SIGA, unidade como órgão e 0 instrumentos',
    [array_diff_key($cDs[$kDs(1, 3)] ?? [], ['fatores' => 1, 'descartados' => 1, 'em_duvida' => 1, 'conferidos' => 1, 'perguntas' => 1])],
    [['chave' => $kDs(1, 3), 'chave_contrato' => substr($kDs(1, 3), 0, -9), 'numero' => 'SIGA 99102', 'tipo' => 'contrato', 'orgao' => 'siga:UNID DS', 'orgao_nome' => 'UNID DS', 'processo' => 'SEI-75000001/000003/2022',
      'empresa' => 'DS EMPRESA 1', 'cnpj' => '75000001000100', 'raiz' => '75000001', 'objeto' => $OBJ, 'primeira' => '2023-01-10', 'ultima' => '2023-01-10', 'fim' => null,
      'situacao' => 'sem_prazo', 'instrumentos' => 0, 'siga' => '99102', 'valor' => 1000000.0, 'pontos' => 25, 'nivel' => 'medio', 'origem' => 'siga']]);
checa('P3 (d): só com contratação direta (Dispensa de Licitação) não entra na fila; a ficha da empresa não muda', array_filter(array_keys($cDs), static fn($k) => str_ends_with($k, '|75000009')), []);
checa('P3: sancionada na assinatura só no SIGA entra (50, alto, data da contratação) e o emergencial acima do prazo só no SIGA também; sem aditivo, pago nem vigência',
    [array_keys($cDs['siga:75000011000001' . '2025|75000011#75000011']['fatores'] ?? ['x' => 1]), $cDs['siga:750000110000012025|75000011#75000011']['pontos'] ?? null, $cDs['siga:750000110000012025|75000011#75000011']['nivel'] ?? null,
     array_keys($cDs['siga:750000120000012026|75000012#75000012']['fatores'] ?? ['x' => 1]), $cDs['siga:750000120000012026|75000012#75000012']['situacao'] ?? null],
    [['sancionada_na_assinatura', 'empresa_medio', 'valor_medio'], 50, 'alto', ['emergencial_irregular'], 'futuro']);
checa('P3: o contrato só do SIGA conta nos órgãos (chave siga:unidade) e no total avaliado', [$rcDs['por_orgao']['siga:UNID DS']['avaliados'] > 0, $rcDs['por_orgao']['siga:UNID DS']['fator']['dispensa_em_serie'] ?? 0, $rcDs['por_orgao']['siga:UNID DS']['nome']], [true, 1, 'UNID DS']);
checa('P2: o tipo Lei Fed. 13.979/20 art. 4º é contratação direta (contrato com Diário)', array_keys(array_column($rcDs['itens'], null, 'numero')['DS10/2025']['fatores'] ?? []), ['contratacao_direta', 'valor_medio']);
checa('dispensa em série: peso 25 no contrato e 20 na empresa, pergunta A, fora da violação objetiva, no eixo de contratação direta',
    [Empresas::PESOS_CONTRATO['dispensa_em_serie'][0], Empresas::PESOS['dispensa_em_serie'][0], Empresas::PERGUNTAS_CONTRATO['dispensa_em_serie'], Empresas::PERGUNTAS_EMPRESA['dispensa_em_serie'],
     in_array('dispensa_em_serie', Empresas::VIOLACAO_OBJETIVA['contrato'], true), in_array('dispensa_em_serie', Empresas::EIXOS_ORGAO['direta'][2], true)], [25, 20, 'A', 'A', false, true]);
checa('dispensa em série (f): grupo com o emergencial_irregular e os outros da contratação conta só o mais grave',
    [Empresas::pontuarContrato(['emergencial_irregular' => 'x', 'dispensa_em_serie' => 'y']), Empresas::pontuarContrato(['dispensa_em_serie' => 'y', 'emergencial' => 'z', 'contratacao_direta' => 'w']),
     Empresas::pontuarContrato(['emergencial_irregular' => 'x', 'dispensa_em_serie' => 'y', 'emergencial' => 'z', 'contratacao_direta' => 'w'])], [25, 25, 25]);
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7500%'");
Banco::pdo()->exec("DELETE FROM siga_sancao WHERE cnpj LIKE '7500%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7500%'");
// Cache: o score por empresa e o por contrato têm a mesma versão, com a versão das regras (muda a cada calibragem) e o hash dos pesos.
$vr = (new ReflectionMethod(Empresas::class, 'versaoRiscos'))->invoke(null);
checa('calibragens: a versão do cache do score tem a marca das regras (regras-fp-22, 17/12/2026; o do contrato parte dela e do hash dos pesos de contrato)',
    [str_contains($vr, 'regras-fp-22') && str_contains($vr, Empresas::VERSAO_REGRAS), sha1(json_encode(Empresas::PESOS_CONTRATO)) !== sha1(json_encode(array_diff_key(Empresas::PESOS_CONTRATO, ['emergencial_irregular' => 1])))], [true, true]);
checa('regras-fp-13: frase-padrão do SIGA não é mesmo objeto ("conforme contrato em anexo" x "conforme documento em anexo"); objeto real continua casando',
    [Empresas::mesmoObjeto('CONFORME CONTRATO EM ANEXO', 'CONFORME DOCUMENTO EM ANEXO'), Empresas::mesmoObjeto('CONFORME ANEXO', 'Conforme Anexo'),
     Empresas::mesmoObjeto('Conforme Processo em comento', 'Conforme processo em comento (SEI-080001/002641/2022)'), Empresas::mesmoObjeto('Vigilância patrimonial armada', 'Serviço de vigilância patrimonial armada')],
    [false, false, false, true]);
// regras-fp-14 (08/12/2026): duas federais vigentes "Todas as Esferas" na mesma raiz (a sem publicação, TRF4 desde 10/03, e a municipal publicada depois) mais a cópia da
// primeira em outra filial: o detalhe é o da que impede há mais tempo (TRF4) e conta só 1 outra (a cópia da filial não é distinta).
fxSiga('75000090', 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', 100000.0, 'Pregão', $L14);
Banco::pdo()->exec("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,fim,publicacao,orgao,uf,esfera,abrangencia) VALUES "
    . "('CEIS','J','75000090000100','F90','f90','Impedimento/proibição de contratar com prazo determinado','2026-08-07','2099-01-01','2026-08-20','Prefeitura de Caxias do Sul',NULL,'MUNICIPAL','Todas as Esferas'),"
    . "('CEIS','J','75000090000100','F90','f90','Impedimento/proibição de contratar com prazo determinado','2026-03-10','2099-01-01',NULL,'TRF4',NULL,'FEDERAL','Todas as Esferas'),"
    . "('CEIS','J','75000090000272','F90','f90','Impedimento/proibição de contratar com prazo determinado','2026-03-10','2099-01-01',NULL,'TRF4',NULL,'FEDERAL','Todas as Esferas')");
$dV = array_column(Empresas::riscos()['itens'], null, 'cnpj')['75000090000100']['fatores']['sancao_vigente'] ?? '';
checa('regras-fp-14: detalhe de sancao_vigente mostra a que impede há mais tempo (TRF4) e conta as demais distintas (filial repetida não conta)',
    [str_contains($dV, 'TRF4'), str_contains($dV, 'Caxias'), str_ends_with($dV, 'e mais 1 vigente(s)')], [true, false, true]);
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '75000090%'");
Banco::pdo()->exec("DELETE FROM sancao_federal WHERE cnpj LIKE '75000090%'");
// Fundamento (catálogo de indícios): todo fator do score tem item com um dos 5 graus; o helper escapa e devolve '' sem item.
$semFundamento = [];
foreach (['empresa' => Empresas::PESOS, 'contrato' => Empresas::PESOS_CONTRATO] as $alvoF => $pesosF) {
    foreach (array_keys($pesosF) as $kF) {
        if (!in_array(Empresas::fundamento($alvoF, $kF)['evidencia'] ?? null, ['lei', 'jurisprudencia', 'auditoria', 'estudo', 'opiniao'], true)) { $semFundamento[] = "$alvoF:$kF"; }
    }
}
checa('fundamento: todo fator do score tem fundamento no catálogo', $semFundamento, []);
if (!function_exists('e')) { function e(?string $t): string { return htmlspecialchars($t ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } }
preg_match('/function fundamento_html\(.*?\R\}\R/s', file_get_contents(RAIZ . '/app/bootstrap.php'), $mF);
eval($mF[0]);   // o bootstrap tem efeitos colaterais; carrega só o helper
$htmlF = fundamento_html('empresa', 'fracionamento');
checa('fundamento_html: monta o recolhível com base e grau', str_starts_with($htmlF, '<details class="fundamento"><summary>Fundamento</summary>') && str_contains($htmlF, 'Grau: lei') && str_contains($htmlF, 'rel="noopener noreferrer"'), true);
checa('fundamento_html: fator inexistente devolve vazio', fundamento_html('empresa', 'nao_existe'), '');
checa('fundamento_html: só as tags do helper, sem < vindo do catálogo', str_contains(strip_tags($htmlF), '<'), false);
// Capacidade econômica (contexto da ficha, fora do score): função pura.
$ceMe = Empresas::capacidadeEconomica(1000000.0, '01', [2024 => 5000000.0, 2025 => 100000.0]);
checa('capacidade: ME com R$ 5 mi num ano avisa do teto da EPP, no ano certo, e não é razão de 100x', [count($ceMe['avisos']), $ceMe['ano'], $ceMe['total'], str_contains($ceMe['avisos'][0] ?? '', 'Declarada ME, com R$ 5.000.000,00 contratados no SIGA em 2024')], [1, 2024, 5100000.0, true]);
$ceEpp = Empresas::capacidadeEconomica(1000000.0, '03', [2024 => 4000000.0]);
checa('capacidade: EPP com R$ 4 mi (abaixo do teto) e razão 4x não avisa', [$ceEpp['avisos'], $ceEpp['razao'], $ceEpp['porte']], [[], 4.0, 'empresa de pequeno porte']);
$ceRaz = Empresas::capacidadeEconomica(10000.0, '05', [2025 => 1000000.0]);
checa('capacidade: razão de 100x avisa, com a ressalva das sociedades de profissionais; porte 05 não gera aviso de porte', [count($ceRaz['avisos']), str_contains($ceRaz['avisos'][0] ?? '', 'Contratou no SIGA em 2025 100 vezes o capital social'), str_contains($ceRaz['avisos'][0] ?? '', 'Sociedades de profissionais')], [1, true, true]);
checa('capacidade: 99x não avisa', Empresas::capacidadeEconomica(10000.0, '05', [2025 => 990000.0])['avisos'], []);
$ceZero = Empresas::capacidadeEconomica(0.0, '05', [2025 => 90000000.0]);
checa('capacidade: capital 0 ou nulo: sem razão e sem aviso (porte 05 com valor alto também)', [$ceZero['razao'], $ceZero['avisos'], Empresas::capacidadeEconomica(null, null, [2025 => 1e9])['razao'], Empresas::capacidadeEconomica(null, null, [])['ano']], [null, [], null, null]);
checa('capacidade: ME no teto exato (4,8 mi) não avisa', Empresas::capacidadeEconomica(null, '01', [2024 => 4800000.0])['avisos'], []);
// Inexigibilidade em várias unidades (contexto, fora do score): só SIGA, raízes 7400xxxx, apagadas abaixo.
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza) VALUES ('74000003','2000-01-01','Ativa','RJ','2026-10','2062'),('74000004','2000-01-01','Ativa','RJ','2026-10','1015')");
foreach ([[97401, '74000001', 'UNID A', 300.0], [97402, '74000001', 'UNID B', 900.0], [97403, '74000001', 'UNID B', 100.0], [97404, '74000001', 'UNID C', 50.0], [97405, '74000002', 'UNID A', 10.0],
          [97406, '74000003', 'UNID A', 10.0], [97407, '74000003', 'UNID B', 10.0], [97408, '74000004', 'UNID A', 10.0], [97409, '74000004', 'UNID B', 10.0]] as [$cod, $r, $un, $val]) {
    Banco::pdo()->prepare("INSERT INTO siga_contrato (codigo,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (?,?,'IX','ix',?,'Ativo','2025-05-01',?,'Inexigibilidade')")->execute([$cod, $un, $r . '000100', $val]);
}
Banco::pdo()->exec("INSERT INTO siga_contrato (codigo,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (97410,'UNID D','IX','ix','74000002000100','Ativo','2025-05-01',10,'Pregão')");
$ix = Empresas::inexigibilidades('74000001');
checa('inexigibilidade: 3 unidades distintas, ordenadas por valor, com contagem e soma', [$ix['n'] ?? null, array_column($ix['unidades'] ?? [], 'unidade'), array_column($ix['unidades'] ?? [], 'n'), array_column($ix['unidades'] ?? [], 'valor')], [3, ['UNID B', 'UNID A', 'UNID C'], [2, 1, 1], [1000.0, 300.0, 50.0]]);
checa('inexigibilidade: uma unidade só (e outra modalidade não conta) devolve null', Empresas::inexigibilidades('74000002'), null);
checa('inexigibilidade: ente público (natureza 1xxx) devolve null mesmo com 2 unidades; privada com 2 devolve', [Empresas::inexigibilidades('74000004'), Empresas::inexigibilidades('74000003')['n'] ?? null], [null, 2]);
// Inexigibilidade em série (RF-INX-2): funções puras e a lista (Empresa A fictícia, raiz 7410xxxx; dados reais do caso Empresa A no Diário e no SIGA).
$empresa_a = [['unidade' => 'SEGOV', 'data' => '2025-12-09', 'valor' => 12690000.0], ['unidade' => 'SETRAB', 'data' => '2026-02-24', 'valor' => 6115000.0], ['unidade' => 'SEGOV', 'data' => '2026-02-27', 'valor' => 19994560.13]];
checa('série: Empresa A = 2 unidades, 3 contratos, R$ 38.799.560,13, de 2025-12-09 a 2026-02-27', Empresas::serieInexigibilidade($empresa_a), ['unidades' => 2, 'contratos' => 3, 'valor' => 38799560.13, 'de' => '2025-12-09', 'ate' => '2026-02-27']);
checa('série: duas unidades a 200 dias não é série', Empresas::serieInexigibilidade([['unidade' => 'A', 'data' => '2025-01-01', 'valor' => 6e6], ['unidade' => 'B', 'data' => '2025-07-20', 'valor' => 6e6]]), null);
checa('série: 180 dias exatos (inclusive) é série', Empresas::serieInexigibilidade([['unidade' => 'A', 'data' => '2025-01-01', 'valor' => 6e6], ['unidade' => 'B', 'data' => '2025-06-30', 'valor' => 6e6]])['unidades'] ?? null, 2);
checa('série: R$ 4,9 milhões não é série', Empresas::serieInexigibilidade([['unidade' => 'A', 'data' => '2025-01-01', 'valor' => 2.4e6], ['unidade' => 'B', 'data' => '2025-01-10', 'valor' => 2.5e6]]), null);
checa('série: uma unidade só não é série, por mais contratos e valor que tenha', Empresas::serieInexigibilidade([['unidade' => 'A', 'data' => '2025-01-01', 'valor' => 9e6], ['unidade' => 'A', 'data' => '2025-01-10', 'valor' => 9e6]]), null);
$empate = Empresas::serieInexigibilidade([['unidade' => 'A', 'data' => '2024-01-01', 'valor' => 3e6], ['unidade' => 'B', 'data' => '2024-01-05', 'valor' => 3e6],
    ['unidade' => 'C', 'data' => '2025-01-01', 'valor' => 5e6], ['unidade' => 'D', 'data' => '2025-01-05', 'valor' => 5e6]]);
checa('série: empate de unidades escolhe a janela de maior valor', [$empate['valor'] ?? null, $empate['de'] ?? null], [10000000.0, '2025-01-01']);
checa('rotina: CNAE 3514000, natureza 1031 e natureza 2011 são rotina; Empresa A (8230001, 2054) e sem dados não', [Empresas::rotinaInexigibilidade(null, '3514000'), Empresas::rotinaInexigibilidade('1031', null), Empresas::rotinaInexigibilidade('2011', '8230001'),
    Empresas::rotinaInexigibilidade('2054', '8230001'), Empresas::rotinaInexigibilidade(null, null)], [true, true, true, false, false]);
checa('reforços da Empresa A: CNAE de eventos, curso ou vaga, fora do RJ; capital de 5,0% do maior contrato não conta', Empresas::reforcosInexigibilidade('8230001', 'SP', 1000000.0, '2054', 19994560.0, 'Aquisição de vagas em cursos'),
    ['CNAE de eventos (82.30)', 'objeto de curso ou vaga', 'sede fora do RJ']);
checa('reforços: evento e capital abaixo de 5% (natureza 2xxx) contam; sede no RJ e UF vazia não', Empresas::reforcosInexigibilidade(null, 'RJ', 100000.0, '2062', 19994560.0, 'Patrocínio de festival'), ['objeto de evento ou patrocínio', 'capital abaixo de 5% do maior contrato']);
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,cnae,capital_social,razao_social) VALUES ('74100001','2000-01-01','Ativa','SP','2026-10','2054','8230001',1000000,'Empresa A TESTE SA'),('74100002','2000-01-01','Ativa','RJ','2026-10','2062','3514000',1,'ENERGIA TESTE')");
foreach ([[97501, '74100001', 'SEGOV', '2025-12-09', 12690000, 'Aquisição de vagas em cursos'], [97502, '74100001', 'SETRAB', '2026-02-24', 6115000, 'vagas'], [97503, '74100001', 'SEGOV', '2026-02-27', 19994560.13, 'itinerários formativos'],
          [97504, '74100002', 'SEGOV', '2025-12-09', 9000000, 'energia'], [97505, '74100002', 'SETRAB', '2025-12-10', 9000000, 'energia']] as [$cod, $r, $un, $dt, $val, $obj]) {
    Banco::pdo()->prepare("INSERT INTO siga_contrato (codigo,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao,objeto) VALUES (?,?,'Empresa A TESTE','empresa_a',?,'Ativo',?,?,'Inexigibilidade',?)")->execute([$cod, $un, $r . '000100', $dt, $val, $obj]);
}
$ixs = Empresas::inexigibilidades('74100001');
checa('ficha: Empresa A tem série e reforços; empresa de rotina (CNAE 35) tem 2 unidades mas nenhuma série', [$ixs['serie']['valor'] ?? null, $ixs['reforcos'] ?? null, Empresas::inexigibilidades('74100002')['serie']],
    [38799560.13, ['CNAE de eventos (82.30)', 'objeto de curso ou vaga', 'sede fora do RJ'], null]);
$lista = array_values(array_filter(Empresas::inexigibilidadesEmSerie(true), static fn ($x) => str_starts_with($x['raiz'], '7410')));
checa('lista: só a Empresa A (a de rotina fica de fora), com série, reforços e 0 apurações (sem tomada de contas citando)', [array_column($lista, 'raiz'), $lista[0]['serie']['unidades'] ?? null, $lista[0]['apuracoes'] ?? null, $lista[0]['nome'] ?? null], [['74100001'], 2, 0, 'Empresa A TESTE']);
// Contrato fora do ramo principal (RF-INX-4): categorias de objeto, ramo só no secundário e a lista (raízes 7420xxxx; a Empresa A fictícia 74100001 continua acima).
checa('ramo: "Aquisição de vagas em cursos" é curso; treinamento acessório de equipamento não é categoria', [Empresas::categoriaRamoObjeto('Aquisição de vagas em cursos'), Empresas::categoriaRamoObjeto('fornecimento de equipamento com treinamento')], ['curso/capacitação', null]);
checa('ramo (regras-fp-22): "eventos climáticos", desassoreamento e drenagem não são evento; evento de verdade segue',
    [Empresas::categoriaRamoObjeto('prevenção de eventos climáticos extremos'), Empresas::categoriaRamoObjeto('desassoreamento de rios'), Empresas::categoriaRamoObjeto('organização de evento cultural'), Empresas::categoriaRamoObjeto('mitigação de eventos de chuva')],
    [null, null, 'evento', null]);
checa('ramo: desobstrução de estradas não é limpeza; castração é castração; "mão de obra" não é obra; refeições é refeição; vale-refeição não é refeição',
    [Empresas::categoriaRamoObjeto('locação de máquinas para desobstrução de estradas'), Empresas::categoriaRamoObjeto('serviços de castração de cães e gatos'), Empresas::categoriaRamoObjeto('contratação de mão de obra'),
     Empresas::categoriaRamoObjeto('fornecimento de refeições'), Empresas::categoriaRamoObjeto('vale-refeição')], [null, 'castração/veterinária', null, 'refeição preparada', null]);
checa('ramo: Empresa A (principal 8230001, secundário 8599604) em curso devolve 8599604; Empresa C (6203100, 7500100) em castração devolve 7500100',
    [Empresas::ramoForaDoPrincipal('curso/capacitação', '8230001', ['8230001', '8599604']), Empresas::ramoForaDoPrincipal('castração/veterinária', '6203100', ['6203100', '7500100'])], ['8599604', '7500100']);
checa('ramo: principal compatível devolve null; nenhum CNAE compatível devolve null; categoria desconhecida devolve null',
    [Empresas::ramoForaDoPrincipal('curso/capacitação', '8599604', ['8599604', '4120400']), Empresas::ramoForaDoPrincipal('curso/capacitação', '4120400', ['4120400', '4321500']), Empresas::ramoForaDoPrincipal('x', '4120400', ['8599604'])], [null, null, null]);
Banco::pdo()->exec("INSERT INTO empresa_cnae (raiz,cnae,principal,edicao) VALUES ('74100001','8230001',1,'2026-10'),('74100001','8599604',0,'2026-10'),('74100002','3514000',1,'2026-10'),('74100002','8599604',0,'2026-10')");
$fr = Empresas::foraDoRamo('74100001');
checa('ficha: a Empresa A fictícia (2054) tem curso/capacitação fora do ramo, R$ 32.684.560,13 em 2 contratos (o objeto só "vagas" não é categoria), 8599604 cobre; energia sem contrato de categoria e sem série não marca',
    [$fr[0]['categoria'] ?? null, $fr[0]['valor'] ?? null, $fr[0]['contratos'] ?? null, $fr[0]['secundario'] ?? null, $fr[0]['principal'] ?? null, Empresas::foraDoRamo('74100002')], ['curso/capacitação', 32684560.13, 2, '8599604', '8230001', null]);
$fl = array_values(array_filter(Empresas::foraDoRamoLista(true), static fn ($x) => str_starts_with($x['raiz'], '7410')));
checa('lista: só a Empresa A fictícia, com nome e modalidades', [array_column($fl, 'raiz'), $fl[0]['modalidades'] ?? null, $fl[0]['nome'] ?? null], [['74100001'], ['Inexigibilidade' => 2], 'Empresa A TESTE']);
checa('reforço da série: a lista de inexigibilidades marca "ramo do contrato só em CNAE secundário" na Empresa A fictícia', in_array('ramo do contrato só em CNAE secundário', Empresas::inexigibilidades('74100001')['reforcos'] ?? [], true), true);
checa('reforço da série: a lista em cache também', in_array('ramo do contrato só em CNAE secundário', array_values(array_filter(Empresas::inexigibilidadesEmSerie(true), static fn ($x) => $x['raiz'] === '74100001'))[0]['reforcos'] ?? [], true), true);
// Preço por unidade (RF-PU-1..4): linhas sintéticas (Empresa A: 6.000 vagas por R$ 12.690.000 em 2025-12-11 e 2.158 por R$ 19.994.560 em 2026-02-26; dois fornecedores com 7.200 inscrições por R$ 6.120.000).
$pl = static fn (string $raiz, string $ato, string $data, int $q, string $un, float $v) => ['raiz' => $raiz, 'nome' => 'N' . $raiz, 'ato_id' => $ato, 'data' => $data, 'orgao' => 'SEGOV', 'fase' => 'inexigibilidade', 'quantidade' => $q, 'unidade' => $un, 'valor' => $v, 'privada' => true];
$pu = Empresas::alertasPrecoUnidade([$pl('74300001', 'pu-b', '2026-02-26', 2158, 'vaga', 19994560.0), $pl('74300001', 'pu-a', '2025-12-11', 6000, 'vaga', 12690000.0),
    $pl('74300002', 'pu-c', '2026-03-01', 7200, 'inscricao', 6120000.0), $pl('74300003', 'pu-d', '2026-03-02', 7200, 'inscricao', 6120000.0), $pl('74300004', 'pu-e', '2026-03-03', 50, 'vaga', 1500000.0)]);
checa('preço por unidade: salto da Empresa A (2.115 para 9.265,32, 4,38 vezes) e só ele', [count($pu['saltos']), $pu['saltos'][0]['ato_id'] ?? null, $pu['saltos'][0]['anterior'] ?? null, $pu['saltos'][0]['preco'] ?? null, $pu['saltos'][0]['vezes'] ?? null], [1, 'pu-b', 2115.0, 9265.32, 4.38]);
checa('preço por unidade: dois fornecedores com 7.200 inscrições por R$ 6.120.000 dão o preço igual 850,00; a Empresa A (um fornecedor) e 50 vagas não', [count($pu['iguais']), array_column($pu['iguais'][0] ?? [], 'raiz'), $pu['iguais'][0][0]['preco'] ?? null], [1, ['74300002', '74300003'], 850.0]);
checa('preço por unidade: maiores por unidade só com 100 ou mais e mediana (vaga: 2.115 e 9.265,32 -> 5.690,16)', [array_keys($pu['maiores']), $pu['maiores']['vaga']['mediana'] ?? null, $pu['maiores']['vaga']['n'] ?? null, $pu['maiores']['inscricao']['mediana'] ?? null], [['inscricao', 'vaga'], 5690.16, 2, 850.0]);
checa('preço por unidade: salto só na mesma unidade, com 365 dias e valor de R$ 1 milhão; abaixo disso não',
    [count(Empresas::alertasPrecoUnidade([$pl('7', 'a', '2025-01-01', 100, 'vaga', 100000.0), $pl('7', 'b', '2025-06-01', 100, 'inscricao', 5000000.0)])['saltos']),
     count(Empresas::alertasPrecoUnidade([$pl('7', 'a', '2024-01-01', 100, 'vaga', 100000.0), $pl('7', 'b', '2025-06-01', 100, 'vaga', 5000000.0)])['saltos']),
     count(Empresas::alertasPrecoUnidade([$pl('7', 'a', '2025-01-01', 100, 'vaga', 100000.0), $pl('7', 'b', '2025-06-01', 100, 'vaga', 900000.0)])['saltos']),
     count(Empresas::alertasPrecoUnidade([$pl('7', 'a', '2025-01-01', 100, 'vaga', 100000.0), $pl('7', 'b', '2025-06-01', 100, 'vaga', 5000000.0)])['saltos'])], [0, 0, 0, 1]);
// Calibragem de 15/12/2026 (RF-PU-2): quantidade 1 não salta, ente público (Correios, natureza 1xxx) não salta nem iguala, e os saltos saem por excesso.
$semPriv = static fn (array $l): array => ['privada' => false] + $l;
checa('preço por unidade: quantidade 1 (contrato global) não salta, nem o ente público; 100 unidades privadas saltam',
    [count(Empresas::alertasPrecoUnidade([$pl('7', 'a', '2025-01-01', 1, 'servico', 100000.0), $pl('7', 'b', '2025-06-01', 1, 'servico', 5000000.0)])['saltos']),
     count(Empresas::alertasPrecoUnidade([$semPriv($pl('7', 'a', '2025-01-01', 100, 'vaga', 100000.0)), $semPriv($pl('7', 'b', '2025-06-01', 100, 'vaga', 5000000.0))])['saltos']),
     count(Empresas::alertasPrecoUnidade([$pl('7', 'a', '2025-01-01', 100, 'vaga', 100000.0), $pl('7', 'b', '2025-06-01', 100, 'vaga', 5000000.0)])['saltos'])], [0, 0, 1]);
checa('preço por unidade: preço igual só entre privadas',
    [count(Empresas::alertasPrecoUnidade([$semPriv($pl('71', 'x', '2025-01-01', 200, 'vaga', 20000.0)), $pl('72', 'y', '2025-01-02', 200, 'vaga', 20000.0)])['iguais']),
     count(Empresas::alertasPrecoUnidade([$pl('71', 'x', '2025-01-01', 200, 'vaga', 20000.0), $pl('72', 'y', '2025-01-02', 200, 'vaga', 20000.0)])['iguais'])], [0, 1]);
$ex = Empresas::alertasPrecoUnidade([$pl('81', 'a1', '2025-01-01', 100, 'vaga', 100000.0), $pl('81', 'a2', '2025-06-01', 100, 'vaga', 2000000.0),
    $pl('82', 'b1', '2025-01-01', 1000, 'vaga', 1000000.0), $pl('82', 'b2', '2025-06-01', 1000, 'vaga', 3000000.0)]);
checa('preço por unidade: saltos por excesso decrescente ((preço - anterior) x quantidade), não por vezes (19 vezes de 81 fica atrás de 3 vezes de 82)',
    [array_column($ex['saltos'], 'raiz'), array_column($ex['saltos'], 'excesso')], [['82', '81'], [2000000.0, 1900000.0]]);
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social) VALUES ('74300001','2000-01-01','Ativa','SP','2026-10','2054','Empresa A PU TESTE'),('74310001','2000-01-01','Ativa','SP','2026-10','2054','Empresa A SIGA'),('74320001','2000-01-01','Ativa','SP','2026-10','2062','Empresa B SIGA'),('74330001','2000-01-01','Ativa','SP','2026-10','2062','OG SIGA')");
foreach ([['pu-1', '2025-12-11', 6000, 12690000.00, 'dispensa'], ['pu-2', '2026-02-26', 2158, 19994560.00, 'inexigibilidade']] as [$id, $dt, $q, $v, $fase]) {
    ato($id, $dt);
    Banco::pdo()->prepare('INSERT INTO licitacao_publicacao (ato_id,fase,trecho,quantidade,unidade,valor) VALUES (?,?,?,?,?,?)')->execute([$id, $fase, 'Trecho fictício', $q, 'vaga', $v]);
    Banco::pdo()->prepare("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj) VALUES (?,'licitacao',0,'favorecida','Empresa A PU TESTE','empresa_a pu teste','74300001000100')")->execute([$id]);
}
// Extratos (RF-PU-5): o do mesmo processo do despacho (formato SEI diferente) é descartado; o de outro processo entra com fonte 'extrato'.
foreach ([['pu-3', '2026-03-10', 'SEI-260001/000009/2026'], ['pu-4', '2026-03-11', 'SEI-260001/000001/2026']] as [$id, $dt, $proc]) {
    ato($id, $dt);
    Banco::pdo()->prepare("INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,instrumento,como,processo,quantidade,unidade,valor_num) VALUES (?,0,'contrato','Contrato nº 1/2026','x',?,300,'vaga',600000)")->execute([$id, $proc]);
    Banco::pdo()->prepare("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj) VALUES (?,'instrumento',0,'contratada','Empresa A PU TESTE','empresa_a pu teste','74300001000100')")->execute([$id]);
}
Banco::pdo()->exec("UPDATE licitacao_publicacao SET processo = 'SEI-260001/000001/2026' WHERE ato_id = 'pu-2'");
$fp = Empresas::precosUnidade('74300001');
checa('extrato: o de processo já com despacho (pu-4) cai; o de outro processo (pu-3) entra com fonte extrato e preço 2.000,00', [array_column($fp['linhas'] ?? [], 'ato_id'), array_column($fp['linhas'] ?? [], 'fonte'), $fp['linhas'][2]['preco'] ?? null],
    [['pu-1', 'pu-2', 'pu-3'], ['despacho', 'despacho', 'extrato'], 2000.0]);
checa('ficha: três linhas (2 despachos e 1 extrato) do mais antigo ao mais novo, preços 2.115,00 e 9.265,32 e o salto só na segunda; raiz sem despacho devolve null', [array_column($fp['linhas'] ?? [], 'ato_id'), array_column($fp['linhas'] ?? [], 'preco'), array_column($fp['linhas'] ?? [], 'salto'), Empresas::precosUnidade('74399999')], [['pu-1', 'pu-2', 'pu-3'], [2115.0, 9265.32, 2000.0], [false, true, false], null]);
checa('lista: a raiz da Empresa A fictícia aparece nos saltos', array_column(array_filter(Empresas::precosUnidadeLista(true)['saltos'], static fn ($x) => $x['raiz'] === '74300001'), 'ato_id'), ['pu-2']);
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'pu-%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7430%'");
// Itens do SIGA (RF-PU-6, AD-PU-2): Empresa A item 73478 (6.000 a 2.115 e 2.158 a 9.265,3198), Empresa B e Empresa D item 92401 (7.200 a 850), raízes 7431xxxx.
foreach ([[97601, '2025010381', '7431000100', '2025-12-11', 12690000.00, '2600010002025'], [97602, '2026001271', '7431000100', '2026-02-26', 19994560.00, '2600010002026'],
          [97603, '2024006295', '7432000100', '2024-08-01', 6120000.00, '2600010003024'], [97604, '2025004505', '7433000100', '2025-06-10', 6120000.00, '2600010004025']] as [$cod, $ctr, $cnpj, $dt, $val, $pd]) {
    Banco::pdo()->prepare("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (?,?,?,'SEGOV','FORN SIGA','forn siga',?,'Ativo',?,?,'Inexigibilidade')")->execute([$cod, $ctr, $pd, $cnpj . '00', $dt, $val]);
}
foreach ([['2025010381', 73478, 'VAGA EM CURSO Unidade: VAGA', 6000, 2115], ['2026001271', 73478, 'VAGA EM CURSO Unidade: VAGA', 2158, 9265.3198], ['2024006295', 92401, 'INSCRICAO EM SEMINARIO', 7200, 850], ['2025004505', 92401, 'INSCRICAO EM SEMINARIO', 7200, 850]] as [$ctr, $it, $ds, $q, $vu]) {
    Banco::pdo()->prepare('INSERT INTO siga_item (contratacao,id_item,descricao,qtde,vl_unit) VALUES (?,?,?,?,?)')->execute([$ctr, $it, $ds, $q, $vu]);
}
// Despacho do Diário do mesmo contrato da Empresa A (mesmo valor, 2 dias depois) cai; despacho de outro contrato (R$ 500 mil, mesma raiz) fica.
foreach ([['pu2-1', '2025-12-13', 'SEI-999/001/2025', 12690000.00, 6000], ['pu2-2', '2026-04-01', 'SEI-999/002/2026', 500000.00, 250]] as [$id, $dt, $proc, $v, $q]) {
    ato($id, $dt);
    Banco::pdo()->prepare('INSERT INTO licitacao_publicacao (ato_id,fase,trecho,processo,quantidade,unidade,valor) VALUES (?,?,?,?,?,?,?)')->execute([$id, 'inexigibilidade', 'Trecho fictício', $proc, $q, 'vaga', $v]);
    Banco::pdo()->prepare("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj) VALUES (?,'licitacao',0,'favorecida','Empresa A SIGA','empresa_a siga','74310001000100')")->execute([$id]);
}
$fs = Empresas::precosUnidade('74310001');
checa('siga: a ficha da Empresa A tem 2 itens do SIGA e o despacho de outro contrato; o do mesmo contrato (mesmo valor em 30 dias) foi descartado', [array_column($fs['linhas'] ?? [], 'ato_id'), array_column($fs['linhas'] ?? [], 'fonte')], [['siga-' . Banco::valor("SELECT id FROM siga_item WHERE contratacao = '2025010381'"), 'siga-' . Banco::valor("SELECT id FROM siga_item WHERE contratacao = '2026001271'"), 'pu2-2'], ['siga', 'siga', 'despacho']]);
checa('siga: salto Empresa A pelo item 73478, de 2.115,00 a 9.265,32, 4,38 vezes, fonte siga; a unidade vem de "Unidade: VAGA"', [$fs['saltos'][0]['fonte'] ?? null, $fs['saltos'][0]['anterior'] ?? null, $fs['saltos'][0]['preco'] ?? null, $fs['saltos'][0]['vezes'] ?? null, $fs['saltos'][0]['unidade'] ?? null], ['siga', 2115.0, 9265.32, 4.38, 'vaga']);
$lp = Empresas::precosUnidadeLista(true);
$ig = array_values(array_filter($lp['iguais'], static fn ($g) => ($g[0]['chave'] ?? '') === 'item:92401'));
checa('siga: Empresa B e Empresa D têm o preço igual 850,00 no item 92401, raízes diferentes', [count($ig), array_column($ig[0] ?? [], 'raiz'), $ig[0][0]['preco'] ?? null], [1, ['74320001', '74330001'], 850.0]);
Banco::pdo()->exec("INSERT INTO siga_item_preco (item_id,contratacao,id_item,ano,vl_unit,mediana,n_compras,razao,excesso,suspeita_unidade) SELECT id,contratacao,id_item,2025,vl_unit,100,6,4.00,2000000,0 FROM siga_item WHERE contratacao = '2025004505'");
Banco::pdo()->exec("INSERT INTO siga_item_preco (item_id,contratacao,id_item,ano,vl_unit,mediana,n_compras,razao,excesso,suspeita_unidade) SELECT id,contratacao,id_item,2024,vl_unit,85,6,10.00,2000000,1 FROM siga_item WHERE contratacao = '2024006295'");
$lp = Empresas::precosUnidadeLista(true);
Banco::pdo()->exec("UPDATE siga_item SET qtde = 1 WHERE contratacao = '2025004505'");
$lp1 = Empresas::precosUnidadeLista(true);
checa('siga (regras-fp-22): item de quantidade 1 (lote) não entra em "acima da mediana"', array_column($lp1['acima_mediana'] ?? [], 'razao'), []);
Banco::pdo()->exec("UPDATE siga_item SET qtde = 7200 WHERE contratacao = '2025004505'");
$lp = Empresas::precosUnidadeLista(true);
checa('siga: "acima da mediana" lista só o de razão 4 sem suspeita de unidade (o de razão 10 é caixa x unidade)', array_column($lp['acima_mediana'] ?? [], 'razao'), ['4.00']);
Banco::pdo()->exec("DELETE FROM siga_item_preco WHERE id_item = 92401");
Banco::pdo()->exec("DELETE FROM siga_item WHERE id_item IN (73478, 92401)");
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '743%'");
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'pu2-%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '743%'");
Banco::pdo()->exec("DELETE FROM empresa_cnae WHERE raiz LIKE '7410%'");
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7410%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7410%'");
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7400%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7400%'");
// Participantes do SIGA (regras-fp-20, 08/12/2026): concorrente_ligado_dono (25), concorrente_ligado_contato (10 desde regras-fp-21) e proposta_unica (contrato, 5). Raízes 7600xxxx, apagadas ao fim.
function lgLic(int $id, string $numero, string $modalidade, string $status, string $homolog, ?string $proc = null): void {
    Banco::pdo()->prepare('INSERT INTO siga_licitacao (id,numero,unidade,modalidade,status,homologacao) VALUES (?,?,?,?,?,?)')->execute([$id, $numero, 'UNID LIC', $modalidade, $status, $homolog . ' 10:00:00']);
    if ($proc !== null) { Banco::pdo()->prepare('INSERT INTO siga_licitacao_processo (id_licitacao,processo_digitos) VALUES (?,?)')->execute([$id, preg_replace('/\D/', '', $proc)]); }
}
function lgPart(int $lic, int $item, int $raiz, int $venceu): void {
    Banco::pdo()->prepare('INSERT INTO siga_participante (id_licitacao,id_item,raiz,cnpj,vencedor) VALUES (?,?,?,?,?)')->execute([$lic, $item, (string)$raiz, $raiz . '000100', $venceu]);
}
$PEL = 'Pregão Eletrônico - 14.133/2021'; $DISPL = 'Processo Eletrônico de Dispensa - Lei 14.133/21';
foreach ([76000001, 76000002, 76000003, 76000004, 76000005, 76000006, 76000007, 76000008, 76000009, 76000010, 76000011, 76000012, 76000020, 76000021, 76000022, 76000023, 76000029, 76000050, 76000051, 76000052, 76000053, 76000056, 76000057, 76000058, 76000059, 76000060, 76000061] as $rzL) {
    fxSiga((string)$rzL, 'SECRETARIA DE TESTE DO SIGA', '2026-06-01', 1500000.0, 'Pregão', $L14);
    Banco::pdo()->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,capital_social) VALUES (?,'2000-01-01','Ativa','RJ','2026-10',?,?)")->execute([(string)$rzL, $rzL === 76000050 ? '2054' : ($rzL === 76000052 ? '2011' : ($rzL === 76000060 ? '2151' : '2062')), $rzL === 76000057 ? 150000000 : 5000]);
}
// Vínculos: 01-02 sócio dono nas duas; 03-04 só telefone; 05-06 dono; 07-08 sociedade; 09-10 sócio sem ser dono (diretor); 11-12 dono.
Banco::pdo()->exec("INSERT INTO empresa_vinculo (raiz_a,raiz_b,tipo,edicao) VALUES ('76000001','76000002','socio','2026-10'),('76000003','76000004','telefone','2026-10'),('76000005','76000006','socio','2026-10'),"
    . "('76000007','76000008','sociedade','2026-10'),('76000009','76000010','socio','2026-10'),('76000011','76000012','socio','2026-10'),('76000030','76000031','endereco','2026-10'),('76000050','76000051','telefone','2026-10'),('76000052','76000053','endereco','2026-10'),('76000056','76000057','telefone','2026-10'),('76000058','76000059','socio','2026-10'),('76000058','76000059','telefone','2026-10'),('76000060','76000061','sociedade','2026-10')");
Banco::pdo()->exec("INSERT INTO empresa_vinculo_detalhe (raiz_a,raiz_b,tipo,detalhe) VALUES ('76000001','76000002','socio','FULANO DE TAL (CPF ***111111**): Sócio em 76000001; Sócio-Administrador em 76000002'),"
    . "('76000005','76000006','socio','FULANO DE TAL (CPF ***111111**): Sócio em 76000005; Sócio em 76000006'),('76000009','76000010','socio','BELTRANO (CPF ***222222**): Diretor em 76000009; Diretor em 76000010'),"
    . "('76000011','76000012','socio','FULANO DE TAL (CPF ***111111**): Sócio em 76000011; Sócio em 76000012')");
// (a) 01 vence 2 itens de PE 001/26 e 1 de PE 007/26 contra 02 (ligada por dono); só a PE 001/26 é do processo do contrato de 01.
lgLic(760001, 'PE 001/26', $PEL, 'Homologado', '2026-03-10', 'SEI-760001/000001/2026');
lgLic(760002, 'PE 007/26', $PEL, 'Homologado', '2026-05-20', 'SEI-760009/000001/2026');
foreach ([[760001, 1], [760001, 2], [760002, 1]] as [$lc, $it]) { lgPart($lc, $it, 76000001, 1); lgPart($lc, $it, 76000002, 0); }
// (b) 04 vence contra 03, ligada só por telefone: contexto.
lgLic(760003, 'PE 002/26', $PEL, 'Homologado', '2026-03-15', 'SEI-760002/000001/2026'); lgPart(760003, 1, 76000004, 1); lgPart(760003, 1, 76000003, 0);
// (h) 51 vence contra 50 (S.A. fechada, 2054) e 53 vence contra 52 (empresa pública, 2011), ligadas só por contato: a exclusão estrutural não marca.
lgLic(760008, 'PE 008/26', $PEL, 'Homologado', '2026-03-25'); lgPart(760008, 1, 76000051, 1); lgPart(760008, 1, 76000050, 0);
lgLic(760009, 'PE 009/26', $PEL, 'Homologado', '2026-03-26'); lgPart(760009, 1, 76000053, 1); lgPart(760009, 1, 76000052, 0);
// (i) 57 tem capital de R$ 150 mi e vence contra 56 (só telefone); 59 vence contra 58 (sócio não dono E telefone: é contato pelo telefone).
lgLic(760013, 'PE 013/26', $PEL, 'Homologado', '2026-03-27'); lgPart(760013, 1, 76000057, 1); lgPart(760013, 1, 76000056, 0);
lgLic(760014, 'PE 014/26', $PEL, 'Homologado', '2026-03-28'); lgPart(760014, 1, 76000059, 1); lgPart(760014, 1, 76000058, 0);
// (j) regras-fp-22: 61 vence contra 60, consórcio (natureza 2151) ligado a ela por sociedade: mesma parte do lado da contratada, não marca.
lgLic(760015, 'PE 015/26', $PEL, 'Homologado', '2026-03-29'); lgPart(760015, 1, 76000061, 1); lgPart(760015, 1, 76000060, 0);
// (c) 05 e 06 (ligadas por dono) na mesma licitação, em itens diferentes; 29 é só o terceiro que tira a proposta única.
lgLic(760004, 'PE 003/26', $PEL, 'Homologado', '2026-03-20', 'SEI-760003/000001/2026');
lgPart(760004, 1, 76000005, 1); lgPart(760004, 1, 76000029, 0); lgPart(760004, 2, 76000006, 1); lgPart(760004, 2, 76000029, 0);
// Sociedade (07-08), sócio sem ser dono (09-10) e licitação revogada (11-12: sem resultado, não conta).
lgLic(760005, 'PE 004/26', $PEL, 'Homologado', '2026-03-21'); lgPart(760005, 1, 76000007, 1); lgPart(760005, 1, 76000008, 0);
lgLic(760006, 'PE 005/26', $PEL, 'Adjudicado', '2026-03-22'); lgPart(760006, 1, 76000009, 1); lgPart(760006, 1, 76000010, 0);
lgLic(760007, 'PE 006/26', $PEL, 'Revogado', '2026-03-23'); lgPart(760007, 1, 76000011, 1); lgPart(760007, 1, 76000012, 0);
// (e) proposta única: 20 vence 2 itens sozinha; 21 vence 2 itens e num deles há outro participante; 22 vence sozinha uma dispensa eletrônica; 23 não tem licitação.
lgLic(760010, 'PE 010/26', $PEL, 'Homologado', '2026-04-10', 'SEI-760020/000001/2026'); lgPart(760010, 1, 76000020, 1); lgPart(760010, 2, 76000020, 1);
lgLic(760011, 'PE 011/26', $PEL, 'Homologado', '2026-04-11', 'SEI-760021/000001/2026'); lgPart(760011, 1, 76000021, 1); lgPart(760011, 2, 76000021, 1); lgPart(760011, 2, 76000029, 0);
lgLic(760012, 'DE 012/26', $DISPL, 'Homologado', '2026-04-12', 'SEI-760022/000001/2026'); lgPart(760012, 1, 76000022, 1);
foreach ([[1, 'PU1/2026', 'SEI-760001/000001/2026'], [4, 'PU2/2026', 'SEI-760002/000001/2026'], [5, 'PU3/2026', 'SEI-760003/000001/2026'], [20, 'PU4/2026', 'SEI-760020/000001/2026'],
    [21, 'PU5/2026', 'SEI-760021/000001/2026'], [22, 'PU6/2026', 'SEI-760022/000001/2026'], [23, 'PU7/2026', 'SEI-760023/000001/2026'], [30, 'PU8/2026', 'SEI-760030/000001/2026'], [31, 'PU9/2026', 'SEI-760031/000001/2026']] as [$nL, $numL, $procL]) {
    $atoL = 'pu-' . $nL;
    atoPasta($atoL, '2026-04-01'); instr($atoL, $numL, $procL, '2026-04-01', '2026-04-01', '2027-04-01', 'Contrato nº ' . $numL);
    empresa($atoL, 'instrumento', 'LG EMPRESA ' . $nL, 'lg empresa ' . $nL, (76000000 + $nL) . '000100');
}
// (SIGA só) 40: contrato só do SIGA, suspensa vigente na data (qualifica) e vencedora única de um pregão do mesmo processo.
Banco::pdo()->exec("INSERT INTO siga_contrato (codigo,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (76040,'SEI-760040/000001/2026','7600400000012026','UNID LIC','LG 40','lg 40','76000040000100','Ativo','2026-02-01',100000,'Pregão')");
Banco::pdo()->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,motivo,orgao,status) VALUES ('76000040000100','LG 40','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','P','2024-01-01','2024-01-01',NULL,'m','ORGAO LG','Vigente')");
lgLic(760040, 'PE 040/26', $PEL, 'Homologado', '2026-01-20', 'SEI-760040/000001/2026'); lgPart(760040, 1, 76000040, 1);
$rsLg = Empresas::riscos();
$rcLg = Empresas::riscosContratos($rsLg, $hoje);
$eLg = array_column($rsLg['itens'], null, 'raiz');
$cLg = array_column(array_merge($rcLg['itens'], array_values($rcLg['contexto'])), null, 'numero');
$fLg = static fn(string $raiz): array => array_keys($eLg[$raiz]['fatores'] ?? ['x' => 1]);
checa('concorrente ligado (a): vencedora que disputou com raiz ligada por dono leva o fator, com itens, licitações, vencidos, a mais recente e o CNPJ da outra (sem nome de pessoa)',
    $eLg['76000001']['fatores']['concorrente_ligado_dono'] ?? null,
    'disputou 3 itens em 2 licitações do SIGA com empresa ligada (sócio dono nas duas) e venceu 3; a mais recente: PE 007/26, UNID LIC, 20/05/2026; empresa ligada: 76.000.002/0001-00');
checa('concorrente ligado (d): a ligada que perdeu tudo não leva nada', [$fLg('76000002'), isset($eLg['76000002']['fatores']['concorrente_ligado_dono']), isset($eLg['76000002']['fatores']['concorrente_ligado_contato'])], [['capital_irrisorio', 'valor_medio'], false, false]);
checa('concorrente ligado (b): vínculo só de telefone vira contexto (peso 0): aparece, não soma e não vira dono',
    [$eLg['76000004']['fatores']['concorrente_ligado_contato'] ?? null, isset($eLg['76000004']['fatores']['concorrente_ligado_dono']), $eLg['76000004']['pontos'], Empresas::PESOS['concorrente_ligado_contato'][0]],
    ['disputou 1 item em 1 licitação do SIGA com empresa ligada (telefone) e venceu 1; a mais recente: PE 002/26, UNID LIC, 15/03/2026; empresa ligada: 76.000.003/0001-00', false, 20, 10]);
checa('concorrente ligado: par só de contato com S.A. fechada (2054) ou empresa pública (2011) não marca nenhum dos dois lados',
    [isset($eLg['76000051']['fatores']['concorrente_ligado_contato']), isset($eLg['76000050']['fatores']['concorrente_ligado_contato']), isset($eLg['76000053']['fatores']['concorrente_ligado_contato']), isset($eLg['76000052']['fatores']['concorrente_ligado_contato'])],
    [false, false, false, false]);
checa('concorrente ligado (i): par de contato com capital de R$ 150 mi numa das raízes não marca; sócio não dono junto com telefone é contato só pelo telefone',
    [isset($eLg['76000057']['fatores']['concorrente_ligado_contato']), isset($eLg['76000056']['fatores']['concorrente_ligado_contato']), $eLg['76000059']['fatores']['concorrente_ligado_contato'] ?? null],
    [false, false, 'disputou 1 item em 1 licitação do SIGA com empresa ligada (telefone) e venceu 1; a mais recente: PE 014/26, UNID LIC, 28/03/2026; empresa ligada: 76.000.058/0001-00']);
checa('concorrente ligado (j, regras-fp-22): consórcio e consorciada ligados por sociedade não marcam; a sociedade entre duas empresas comuns (07 vence 08) segue marcando; parConsorcio',
    [isset($eLg['76000061']['fatores']['concorrente_ligado_dono']), Empresas::parConsorcio(['sociedade'], '2151', '2062'), Empresas::parConsorcio(['sociedade'], '2151', '2151'), Empresas::parConsorcio(['telefone'], '2151', '2062')],
    [false, true, false, false]);
checa('concorrente ligado: contato_mesmo_orgao e concorrente_ligado_contato são o mesmo vínculo e contam só o maior (10); com dono, o dono conta e o contato some',
    [array_keys(Empresas::fatoresQueContam(['contato_mesmo_orgao' => 'x', 'concorrente_ligado_contato' => 'y'])), Empresas::pontuar(['contato_mesmo_orgao' => 'x', 'concorrente_ligado_contato' => 'y']),
     array_keys(Empresas::fatoresQueContam(['concorrente_ligado_dono' => 'x', 'concorrente_ligado_contato' => 'y', 'contato_mesmo_orgao' => 'z']))],
    [['concorrente_ligado_contato'], 10, ['concorrente_ligado_dono', 'contato_mesmo_orgao']]);
checa('concorrente ligado (c): ligadas em itens diferentes da mesma licitação não marcam', [$fLg('76000005'), $fLg('76000006')], [['capital_irrisorio', 'valor_medio'], ['capital_irrisorio', 'valor_medio']]);
checa('concorrente ligado: sociedade conta como dono; (h) sócio não dono (diretor) sozinho não marca nenhum dos dois; licitação revogada não conta',
    [$eLg['76000007']['fatores']['concorrente_ligado_dono'] ?? null, isset($eLg['76000008']['fatores']['concorrente_ligado_dono']), isset($eLg['76000009']['fatores']['concorrente_ligado_contato']), isset($eLg['76000009']['fatores']['concorrente_ligado_dono']), $fLg('76000011')],
    ['disputou 1 item em 1 licitação do SIGA com empresa ligada (sociedade) e venceu 1; a mais recente: PE 004/26, UNID LIC, 21/03/2026; empresa ligada: 76.000.008/0001-00', false,
     false, false, ['capital_irrisorio', 'valor_medio']]);
checa('concorrente ligado: dono pesa 25 e contato 10; os dois são o grupo (só o mais grave conta), no score da empresa e do contrato; pergunta B',
    [Empresas::PESOS['concorrente_ligado_dono'][0], Empresas::pontuar(['concorrente_ligado_dono' => 'x', 'concorrente_ligado_contato' => 'y']), Empresas::pontuarContrato(['concorrente_ligado_dono' => 'x', 'concorrente_ligado_contato' => 'y']),
     Empresas::PESOS_CONTRATO['concorrente_ligado_dono'][0], Empresas::PESOS_CONTRATO['concorrente_ligado_contato'][0], Empresas::PERGUNTAS_EMPRESA['concorrente_ligado_dono'], Empresas::PERGUNTAS_CONTRATO['concorrente_ligado_contato'],
     array_keys(Empresas::fatoresQueContam(['concorrente_ligado_dono' => 'x', 'concorrente_ligado_contato' => 'y']))],
    [25, 25, 25, 25, 10, 'B', 'B', ['concorrente_ligado_dono']]);
checa('concorrente ligado: contrato de 01 só olha a licitação do SEU processo (1 licitação, 2 itens) e pontua 25',
    [$cLg['PU1/2026']['fatores']['concorrente_ligado_dono'] ?? null, $cLg['PU1/2026']['pontos'] ?? null, $cLg['PU1/2026']['perguntas'] ?? null],
    ['disputou 2 itens em 1 licitação do SIGA com empresa ligada (sócio dono nas duas) e venceu 2; a mais recente: PE 001/26, UNID LIC, 10/03/2026; empresa ligada: 76.000.002/0001-00', 25, ['B']]);
checa('concorrente ligado: contrato de 04 (só telefone) pontua 10 e não é mais contexto', [array_keys($cLg['PU2/2026']['fatores'] ?? []), $cLg['PU2/2026']['pontos'] ?? null, isset($rcLg['contexto'][$cLg['PU2/2026']['chave'] ?? ''])], [['concorrente_ligado_contato'], 10, false]);
checa('concorrente ligado (c) e proposta única com terceiro participante: o contrato de 05 não leva nenhum fator novo', isset($cLg['PU3/2026']), false);
checa('proposta única (e): pregão homologado em que todo item vencido teve um só participante marca 5 no contrato, pergunta A',
    [$cLg['PU4/2026']['fatores']['proposta_unica'] ?? null, $cLg['PU4/2026']['pontos'] ?? null, $cLg['PU4/2026']['perguntas'] ?? null, Empresas::PESOS_CONTRATO['proposta_unica'][0]],
    ['venceu 2 itens com um só participante com CNPJ na licitação PE 010/26 (Pregão Eletrônico - 14.133/2021, UNID LIC, 10/04/2026)', 5, ['A'], 5]);
checa('proposta única (e): com dois participantes em um item não marca; dispensa eletrônica com um participante não marca; contrato sem licitação casada não avalia nenhum dos três',
    [isset($cLg['PU5/2026']), isset($cLg['PU6/2026']), isset($cLg['PU7/2026'])], [false, false, false]);
checa('proposta única e ligados no contrato só do SIGA: entra pelo sancionada_na_assinatura e leva o proposta_unica da licitação do mesmo processo',
    [array_keys(array_column(array_merge($rcLg['itens'], array_values($rcLg['contexto'])), null, 'chave')['siga:7600400000012026|76000040#76000040']['fatores'] ?? ['x' => 1])], [['sancionada_na_assinatura', 'empresa_medio', 'proposta_unica']]);
// (g) selo de vínculo: só par em que as duas raízes são do acervo (Diário); 01-02, 03-04 etc. têm raiz que só aparece em siga_participante.
$svLg = Empresas::raizesComVinculo();
checa('selo de vínculo: par com raiz só do SIGA não acende; par com as duas no acervo acende', [isset($svLg['76000001']), isset($svLg['76000002']), isset($svLg['76000004']), isset($svLg['76000030']), isset($svLg['76000031'])], [false, false, false, true, true]);
foreach (['siga_participante', 'siga_licitacao_processo'] as $tbL) { Banco::pdo()->exec("DELETE FROM $tbL WHERE " . ($tbL === 'siga_participante' ? 'id_licitacao' : 'id_licitacao') . ' >= 760000'); }
Banco::pdo()->exec('DELETE FROM siga_licitacao WHERE id >= 760000');
Banco::pdo()->exec("DELETE FROM empresa_vinculo WHERE raiz_a LIKE '7600%'"); Banco::pdo()->exec("DELETE FROM empresa_vinculo_detalhe WHERE raiz_a LIKE '7600%'");
Banco::pdo()->exec("DELETE FROM siga_sancao WHERE cnpj LIKE '7600%'"); Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7600%'"); Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7600%'");
foreach (['contratacao_empresa', 'contratacao_instrumento', 'ato_corpo'] as $tb) { Banco::pdo()->exec("DELETE FROM $tb WHERE ato_id LIKE 'pu-%'"); }
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'pu-%'");
// Teste retroativo (docs/indicios/teste-retroativo.md): Empresas::comCorte monta o score "como era em T". Raízes 7700xxxx, apagadas ao fim.
// A: contrato de 2022 e outro, grande, de 2023; sanção estadual de 2022 já terminada (status "Vigente" é de hoje) e outra de 2023. B: abriu em 2024.
// C: contrato de R$ 5 mi e capital de R$ 1.000 (foto atual). E-F e G-H: sócio dono em comum; E vence F em 2022 e G vence H em 2023.
// J: federal 2022-2025 (vigente em T, vencida hoje). K: federal de 2023. L: baixada em 2024 (depois de T).
require_once RAIZ . '/tools/teste_retroativo.php';
$TR = '2023-01-01';
foreach ([1, 2, 3, 4, 5, 6, 7, 9, 10, 11] as $nR) {
    $rzR = (string)(77000000 + $nR);
    fxSiga($rzR, 'SECRETARIA DO TESTE RETROATIVO', '2022-06-01', $nR === 3 ? 5000000.0 : 2000000.0, 'Pregão', $L14);
    Banco::pdo()->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,capital_social,data_situacao) VALUES (?,?,?,'RJ','2026-10','2062',?,?)")
        ->execute([$rzR, $nR === 2 ? '2024-01-01' : '2000-01-01', $nR === 11 ? 'Baixada' : 'Ativa', $nR === 3 ? 1000 : 5000000, $nR === 11 ? '2024-01-01' : null]);
}
fxSiga('77000001', 'SECRETARIA DO TESTE RETROATIVO', '2023-06-01', 30000000.0, 'Pregão', $L14);
fxSiga('77000011', 'SECRETARIA DO TESTE RETROATIVO', '2023-06-01', 100000.0, 'Pregão', $L14);
Banco::pdo()->exec("UPDATE siga_contrato SET fim = '2025-12-31' WHERE cnpj = '77000011000100'");
// M: escalada (R$ 50 mil em 2022 e R$ 2 mi em 2023): só com o contrato de 2023, que o corte tira.
fxSiga('77000012', 'SECRETARIA DO TESTE RETROATIVO', '2022-06-01', 50000.0, 'Pregão', $L14); fxSiga('77000012', 'SECRETARIA DO TESTE RETROATIVO', '2023-06-01', 2000000.0, 'Pregão', $L14);
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,capital_social) VALUES ('77000012','2000-01-01','Ativa','RJ','2026-10','2062',5000000)");
Banco::pdo()->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,efetivacao,inicio,fim,orgao,status) VALUES "
    . "('77000001000100','A','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','2022-03-01','2022-03-01','2022-09-01','SEC TESTE','Vigente'),"
    . "('77000001000100','A','Lei 8.666/93, art. 87, Inc. III. (Impedimento)','2023-03-01','2023-03-01','2026-03-01','SEC TESTE','Vigente'),"
    . "('77000002000100','B','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','2022-03-01','2022-03-01',NULL,'SEC TESTE','Vigente')");
Banco::pdo()->exec("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,fim,orgao,uf,esfera,abrangencia) VALUES "
    . "('CEIS','J','77000009000100','J','j','Inidoneidade','2022-05-01','2025-05-01','ORGAO','RJ','ESTADUAL','Todas as Esferas'),"
    . "('CEIS','J','77000010000100','K','k','Impedimento de licitar','2023-06-01',NULL,'ORGAO','RJ','ESTADUAL','Todas as Esferas')");
Banco::pdo()->exec("INSERT INTO empresa_vinculo (raiz_a,raiz_b,tipo,edicao) VALUES ('77000004','77000005','socio','2026-10'),('77000006','77000007','socio','2026-10')");
Banco::pdo()->exec("INSERT INTO empresa_vinculo_detalhe (raiz_a,raiz_b,tipo,detalhe) VALUES ('77000004','77000005','socio','FULANO DE TAL (CPF ***111111**): Sócio em 77000004; Sócio em 77000005'),"
    . "('77000006','77000007','socio','FULANO DE TAL (CPF ***111111**): Sócio em 77000006; Sócio em 77000007')");
lgLic(770001, 'PE 001/22', $PEL, 'Homologado', '2022-05-01'); lgPart(770001, 1, 77000004, 1); lgPart(770001, 1, 77000005, 0);
lgLic(770002, 'PE 002/23', $PEL, 'Homologado', '2023-05-01'); lgPart(770002, 1, 77000006, 1); lgPart(770002, 1, 77000007, 0);
$fat = static fn(array $r, string $raiz): ?array => isset($r[$raiz]) ? array_keys($r[$raiz]['brutos'] ?? $r[$raiz]['fatores']) : null;
$sem = Empresas::riscos();
$trEst = array_column(Empresas::comCorte($TR, true, static fn() => Empresas::riscos())['itens'], null, 'raiz');
$trCom = array_column(Empresas::comCorte($TR, false, static fn() => Empresas::riscos())['itens'], null, 'raiz');
$semI = array_column($sem['itens'], null, 'raiz');
$tem = static fn(?array $f, string $k): ?bool => $f === null ? null : in_array($k, $f, true);
checa('retroativo: corte nulo devolve o mesmo score de sempre (itens, pontos, níveis e fatores), sem o campo do corte',
    [json_encode(Empresas::comCorte(null, true, static fn() => Empresas::riscos())), isset($sem['itens'][0]['brutos'])], [json_encode($sem), false]);
checa('retroativo: depois de comCorte o estado volta (riscos() sem corte continua igual)', json_encode(Empresas::riscos()), json_encode($sem));
checa('retroativo: corte inválido é recusado', $lanca(fn() => Empresas::comCorte('2023-1-1', true, static fn() => 1)), 'corte inválido: 2023-1-1');
checa('retroativo: empresa que abriu depois de T não existe (B: fora; sem corte, entra com a sanção)', [isset($trEst['77000002']), isset($trCom['77000002']), isset($semI['77000002'])], [false, false, true]);
checa('retroativo: sanção estadual terminada antes de T é anterior (o status "Vigente" de hoje não vaza) e a de depois de T não entra; sem corte é vigente',
    [$fat($trEst, '77000001') && in_array('sancao_anterior', $fat($trEst, '77000001'), true), $tem($fat($trEst, '77000001'), 'sancao_vigente'), $tem($fat($semI, '77000001') ?? [], 'sancao_vigente')], [true, false, true]);
checa('retroativo: valor só até T (contrato de 2023 não conta): médio com corte, alto sem', [$tem($fat($trEst, '77000001'), 'valor_medio'), $tem($fat($trEst, '77000001'), 'valor_alto'), $tem($fat($semI, '77000001'), 'valor_alto')], [true, false, true]);
checa('retroativo: federal vigente em T e vencida hoje: vigente com corte, anterior sem corte', [$tem($fat($trEst, '77000009'), 'sancao_vigente'), $tem($fat($semI, '77000009'), 'sancao_anterior')], [true, true]);
checa('retroativo: federal que começou depois de T não entra (K); sem corte entra como vigente', [isset($trEst['77000010']), isset($trCom['77000010']), $tem($fat($semI, '77000010'), 'sancao_vigente')], [false, false, true]);
checa('retroativo: situação cadastral com data depois de T não conta (L); sem corte conta', [$tem($fat($trEst, '77000011') ?? [], 'situacao'), $tem($fat($semI, '77000011'), 'situacao')], [false, true]);
checa('retroativo: o filtro das linhas do SIGA corta (escalada de 2023 não existe em T; sem corte existe)', [isset($trEst['77000012']['brutos']['escalada']), $tem($fat($semI, '77000012'), 'escalada')], [false, true]);
checa('retroativo: foto atual: capital irrisório (C) só no modo completo (estrito desliga); sem corte também marca', [isset($trEst['77000003']), $tem($fat($trCom, '77000003'), 'capital_irrisorio'), $tem($fat($semI, '77000003'), 'capital_irrisorio')], [false, true, true]);
checa('retroativo: concorrente ligado: com a licitação de antes de T (E) só no completo; com a de depois de T (G) não entra em corte nenhum; sem corte, os dois',
    [isset($trEst['77000004']), $tem($fat($trCom, '77000004'), 'concorrente_ligado_dono'), isset($trCom['77000006']), $tem($fat($semI, '77000004'), 'concorrente_ligado_dono'), $tem($fat($semI, '77000006'), 'concorrente_ligado_dono')], [false, true, false, true, true]);
checa('retroativo: com corte o cache não é lido nem gravado (a data de cálculo é a do corte)', [Empresas::comCorte($TR, true, static fn() => Empresas::riscosEmCache())['calculado'], Empresas::riscos()['calculado'] === date('Y-m-d')], [$TR, true]);
Empresas::marcarFalsoPositivo('empresa', '77000003', 'capital_irrisorio', 'Capital conferido no processo, teste retroativo', 'ana');
$trRev = array_column(Empresas::comCorte($TR, false, static fn() => Empresas::riscos())['itens'], null, 'raiz');
checa('retroativo: revisão humana é ignorada no corte (vazaria o futuro) e vale sem corte', [$tem(array_keys($trRev['77000003']['brutos'] ?? []), 'capital_irrisorio'), isset(array_column(Empresas::riscos()['itens'], null, 'raiz')['77000003']['fatores']['capital_irrisorio'])], [true, false]);
Banco::pdo()->exec("DELETE FROM risco_revisao WHERE chave LIKE '7700%'");
checa('retroativo: vigência em data passada (sancaoVigente e sancaoFederalVigente com $em)',
    [Empresas::sancaoVigente(['status' => 'Vigente', 'fim' => '2022-01-01'], '2023-01-01'), Empresas::sancaoVigente(['status' => 'Vigente', 'fim' => null], '2023-01-01'), Empresas::sancaoVigente(['status' => 'Decorrido', 'fim' => '2024-01-01'], '2023-01-01'),
     Empresas::sancaoVigente(['status' => 'Multado', 'fim' => null], '2023-01-01'), Empresas::sancaoFederalVigente(['fim' => '2025-01-01', 'categoria' => 'x'], '2023-01-01'), Empresas::sancaoFederalVigente(['fim' => '2025-01-01', 'categoria' => 'x'], '2026-01-01')],
    [false, true, true, false, true, false]);
// Medidas do tools/teste_retroativo.php.
$yAuc = ['a' => 1, 'b' => 1, 'c' => 0, 'd' => 0];
checa('retroativo: AUC 1 na ordem certa, 0 na invertida, 0,5 com tudo empatado, null sem positivos',
    [rt_auc(['a' => 3, 'b' => 2, 'c' => 1, 'd' => 0], $yAuc), rt_auc(['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3], $yAuc), rt_auc(['a' => 1, 'b' => 1, 'c' => 1, 'd' => 1], $yAuc), rt_auc(['a' => 1, 'b' => 2], ['a' => 0, 'b' => 0])], [1.0, 0.0, 0.5, null]);
checa('retroativo: topo com empate na fronteira conta a parte esperada (2 de 4 positivos, k=2: 1 acerto)', [rt_topo(['a' => 1, 'b' => 1, 'c' => 1, 'd' => 1], $yAuc, 2)['acertos'], rt_topo(['a' => 3, 'b' => 2, 'c' => 1, 'd' => 0], $yAuc, 2)['acertos']], [1.0, 2.0]);
checa('retroativo: Wilson 95% de 5 em 10 é 0,2366 a 0,7634; sem amostra é null', [array_map(static fn($x) => round($x, 4), rt_wilson(5, 10)), rt_wilson(0, 0)], [[0.2366, 0.7634], [null, null]]);
checa('retroativo: score sem a família de sanção tira os pontos dela e mantém os outros', [rt_pontuar(['sancao_vigente', 'valor_alto'], false)[0], rt_pontuar(['sancao_vigente', 'valor_alto'], true)[0], rt_pontuar(['sancao_vigente', 'capital_irrisorio'], true)[0]], [30, 0, 10]);
$pfR = rt_por_fator(['a' => ['f'], 'b' => ['f'], 'c' => []], ['a' => 1, 'b' => 0, 'c' => 0])['f'];
checa('retroativo: por fator conta com e sem (2 raízes com o fator, 1 acerto; 1 sem, 0 acerto)', [$pfR['com']['n'], $pfR['com']['acertos'], $pfR['sem']['n'], $pfR['sem']['acertos']], [2, 1, 1, 0]);
// Estratificação por volume (MH, AUC por faixa, combinado).
$mhA = rt_mh([[2, 10, 1, 10], [4, 20, 2, 20]]);
checa('retroativo: MH com RR 2 em cada faixa dá 2, com IC que contém 2', [round($mhA['rr'], 6), $mhA['ic95'][0] < 2 && $mhA['ic95'][1] > 2], [2.0, true]);
checa('retroativo: MH com fator só numa faixa usa só ela (faixa sem o fator contribui zero)', round(rt_mh([[2, 10, 1, 10], [0, 0, 3, 20]])['rr'], 6), 2.0);
checa('retroativo: MH sem positivos entre os sem o fator, ou sem nenhum positivo, é null', [rt_mh([[2, 10, 0, 10]])['rr'], rt_mh([[0, 10, 0, 10]]), rt_mh([])['rr']], [null, ['rr' => null, 'ic95' => [null, null]], null]);
checa('retroativo: faixas de volume nos limites', array_map('rt_faixa', [0, 1, 2, 3, 4, 9, 10, 29, 30, 500]), ['1', '1', '2-3', '2-3', '4-9', '4-9', '10-29', '10-29', '30+', '30+']);
$fxE = ['a' => '1', 'b' => '1', 'c' => '30+', 'd' => '30+', 'e' => '30+'];
$estE = rt_estratificar(['a' => ['f'], 'c' => ['f'], 'd' => ['f']], ['a' => 1, 'b' => 0, 'c' => 1, 'd' => 0, 'e' => 0], $fxE)['f'];
checa('retroativo: estratificado monta a 2x2 por faixa e o MH (faixa 1: 1/1 vs 0/1; 30+: 1/2 vs 0/1) é null sem positivo entre os sem', [$estE['faixas']['1'], $estE['faixas']['30+'], $estE['faixas']['2-3']['com_n'], $estE['mh']['rr']],
    [['com_pos' => 1, 'com_n' => 1, 'sem_pos' => 0, 'sem_n' => 1], ['com_pos' => 1, 'com_n' => 2, 'sem_pos' => 0, 'sem_n' => 1], 0, null]);
// AUC dentro das faixas: perfeita em cada faixa (1), inversa na outra (0); média ponderada pelos pares.
$aF = rt_auc_faixas(['a' => 3, 'b' => 2, 'c' => 1, 'd' => 0, 'e' => 1], ['a' => 1, 'b' => 0, 'c' => 0, 'd' => 1, 'e' => 0], ['a' => '1', 'b' => '1', 'c' => '1', 'd' => '30+', 'e' => '30+']);
checa('retroativo: AUC por faixa e média ponderada pelos pares (faixa 1: 2 pares, AUC 1; 30+: 1 par, AUC 0; faixa sem positivo: null)', [$aF['faixas']['1']['auc'], $aF['faixas']['30+']['auc'], $aF['faixas']['4-9']['auc'], $aF['faixas']['1']['pares'], round($aF['media_ponderada'], 6)], [1.0, 0.0, null, 2, round(2 / 3, 6)]);
// Combinado: o volume manda; dentro da faixa o score desempata; sem score útil sobra o volume. Raízes a,b na faixa 1, c,d na 30+: positivos a e c.
$yC = ['a' => 1, 'b' => 0, 'c' => 1, 'd' => 0];
checa('retroativo: combinado ordena por faixa, depois pontos, depois contratos (0,375: tudo empatado em pontos, só o volume ordena; 0,75: o score acerta dentro de cada faixa, mas a faixa 30+ fica acima da 1)',
    [rt_combinado(['a' => 0, 'b' => 0, 'c' => 0, 'd' => 0], ['a' => 1, 'b' => 1, 'c' => 40, 'd' => 50], $yC, ['a' => '1', 'b' => '1', 'c' => '30+', 'd' => '30+']),
     rt_combinado(['a' => 9, 'b' => 0, 'c' => 9, 'd' => 0], ['a' => 1, 'b' => 1, 'c' => 40, 'd' => 50], $yC, ['a' => '1', 'b' => '1', 'c' => '30+', 'd' => '30+'])],
    [0.375, 0.75]);
$somaC = rt_somar_estratos([['estratificado' => ['estrito' => ['R1' => ['f' => $estE]]]], ['estratificado' => ['estrito' => ['R1' => ['f' => ['faixas' => ['1' => ['com_pos' => 4, 'com_n' => 20, 'sem_pos' => 2, 'sem_n' => 20]]]]]]]]);
checa('retroativo: MH somado junta os estratos de todos os cortes', round($somaC['estrito']['R1']['f']['rr'], 4), round(rt_mh([[1, 1, 0, 1], [1, 2, 0, 1], [0, 0, 0, 0], [0, 0, 0, 0], [0, 0, 0, 0], [4, 20, 2, 20]])['rr'], 4));
// rt_iguais_isoladas (modo --lances): proposta igual e isolada, por lote, em centavos inteiros.
$pl = static fn(string $lic, string $lote, string $f, ?string $raiz, string $v): array => ['id_lic' => $lic, 'lote' => $lote, 'fornecedor' => $f, 'raiz' => $raiz, 'valor' => $v];
checa('lances [LAN-01]: par igual e isolado conta para as duas raízes; lote com 2 fornecedores não conta',
    [rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'b', '100.00'), $pl('1', '1', 'C', 'c', '150.00')]),
     rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'b', '100.00')])],
    [['a' => 1, 'b' => 1], []]);
checa('lances [LAN-03]: terceiro com o mesmo valor desfaz o par; valor 0 nunca conta',
    [rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'b', '100.00'), $pl('1', '1', 'C', 'c', '100.00'), $pl('1', '1', 'D', 'd', '300.00')]),
     rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '0.00'), $pl('1', '1', 'B', 'b', '0.00'), $pl('1', '1', 'C', 'c', '5.00')])],
    [[], []]);
checa('lances [LAN-04]: outro fornecedor a 1,5% não deixa isolar; a 2,5% deixa; exatos 2% ainda não isolam (precisa ser mais que 2%)',
    [rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'b', '100.00'), $pl('1', '1', 'C', 'c', '101.50')]),
     rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'b', '100.00'), $pl('1', '1', 'C', 'c', '102.50')]),
     rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'b', '100.00'), $pl('1', '1', 'C', 'c', '102.00')])],
    [[], ['a' => 1, 'b' => 1], []]);
checa('lances [LAN-03]: raiz nula ou a mesma raiz não conta',
    [rt_iguais_isoladas([$pl('1', '1', 'A', null, '100.00'), $pl('1', '1', 'B', 'b', '100.00'), $pl('1', '1', 'C', 'c', '150.00')]),
     rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'a', '100.00'), $pl('1', '1', 'C', 'c', '150.00')])],
    [[], []]);
checa('lances [LAN-02]: fornecedor repetido fica com o menor valor; "100.10" e "100.1" são iguais',
    [rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '200.00'), $pl('1', '1', 'A', 'a', '100.10'), $pl('1', '1', 'B', 'b', '100.1'), $pl('1', '1', 'C', 'c', '150.00')]),
     [rt_centavos('100.10'), rt_centavos('100.1'), rt_centavos('7'), rt_centavos('0.05')]],
    [['a' => 1, 'b' => 1], [10010, 10010, 700, 5]]);
checa('lances: dois lotes da mesma licitação contam 2; o mesmo lote em outra licitação é outro lote',
    rt_iguais_isoladas([$pl('1', '1', 'A', 'a', '100.00'), $pl('1', '1', 'B', 'b', '100.00'), $pl('1', '1', 'C', 'c', '150.00'),
                        $pl('1', '2', 'A', 'a', '80.00'), $pl('1', '2', 'B', 'b', '80.00'), $pl('1', '2', 'C', 'c', '150.00'),
                        $pl('2', '1', 'A', 'a', '60.00'), $pl('2', '1', 'B', 'b', '60.00'), $pl('2', '1', 'C', 'c', '150.00')]),
    ['a' => 3, 'b' => 3]);
checa('lances: faixas de lotes nas bordas', array_map('rt_faixa_lotes', [1, 2, 3, 9, 10, 29, 30, 99, 100]), ['1-2', '1-2', '3-9', '3-9', '10-29', '10-29', '30-99', '30-99', '100+']);
$fxL = ['a' => '1|1-2', 'b' => '1|1-2', 'c' => '30+|3-9'];
$cruL = []; foreach (RT_FAIXAS as $va) { foreach (RT_FAIXAS_LOTES as $vb) { $cruL[] = $va . '|' . $vb; } }
$estL = rt_estratificar(['a' => ['f'], 'c' => ['f']], ['a' => 1, 'b' => 0, 'c' => 0], $fxL, $cruL)['f'];
checa('lances: rt_estratificar com estratos próprios (25 chaves volume x lotes) preserva as tabelas e não depende de RT_FAIXAS', [count($estL['faixas']), $estL['faixas']['1|1-2'], $estL['faixas']['30+|3-9']],
    [25, ['com_pos' => 1, 'com_n' => 1, 'sem_pos' => 0, 'sem_n' => 1], ['com_pos' => 0, 'com_n' => 1, 'sem_pos' => 0, 'sem_n' => 0]]);
// rt_lances lê do banco: só propostas de licitações com COALESCE(abertura, publicacao) < corte (aqui: abertura nula usa a publicação).
Banco::pdo()->exec("INSERT INTO siga_licitacao (id, abertura, publicacao) VALUES (770100, '2022-06-01', NULL), (770101, '2024-06-01', NULL), (770102, NULL, '2022-01-01')");
$lgIns = Banco::pdo()->prepare('INSERT INTO siga_lance (id_lic, lote, fase, ordem, fornecedor, raiz, valor) VALUES (?, ?, ?, ?, ?, ?, ?)');
foreach ([[770100, '1', 'proposta', 1, 'A', '78000001', '100.00'], [770100, '1', 'proposta', 2, 'B', '78000002', '100.00'], [770100, '1', 'proposta', 3, 'C', '78000003', '150.00'], [770100, '1', 'lance', 4, 'C', '78000003', '100.00'],
          [770101, '1', 'proposta', 1, 'A', '78000001', '100.00'], [770101, '1', 'proposta', 2, 'E', '78000005', '100.00'], [770101, '1', 'proposta', 3, 'C', '78000003', '150.00'],
          [770102, '1', 'proposta', 1, 'A', '78000001', '90.00'], [770102, '1', 'proposta', 2, 'B', '78000002', '90.00'], [770102, '1', 'proposta', 3, 'D', null, '200.00'],
          [770102, '2', 'proposta', 1, 'A', '78000001', '70.00'], [770102, '2', 'proposta', 2, 'B', '78000002', '70.00'], [770102, '2', 'proposta', 3, 'C', '78000003', '70.00']] as $lg) { $lgIns->execute($lg); }
$lgR = rt_lances('2023-01-01');
ksort($lgR['iguais']); ksort($lgR['cobertas']); ksort($lgR['lotes']);
checa('lances: rt_lances conta lotes das licitações antes do corte (usa a publicação sem abertura), ignora a fase lance e as licitações depois do corte',
    [$lgR['iguais'], array_keys($lgR['cobertas'])], [[78000001 => 2, 78000002 => 2], [78000001, 78000002, 78000003]]);
checa('lances: rt_lances traz os lotes disputados por raiz (inteiros >= 1, cada lote uma vez; toda raiz de iguais está em lotes)',
    [$lgR['lotes'], array_values(array_filter($lgR['lotes'], static fn($n) => !is_int($n) || $n < 1)), array_diff_key($lgR['iguais'], $lgR['lotes'])],
    [[78000001 => 3, 78000002 => 3, 78000003 => 2], [], []]);
Banco::pdo()->exec('DELETE FROM siga_lance WHERE id_lic >= 770100'); Banco::pdo()->exec('DELETE FROM siga_licitacao WHERE id >= 770100');
// Modo --socios (sócio de OUTRA empresa punida): lógica pura de rt_socios_fatores, em T = 2022-12-31.
$sc = static fn(string $raiz, string $nome, string $cpf, ?string $q, ?string $entrada): array => ['raiz' => $raiz, 'nome' => $nome, 'cpf' => $cpf, 'qualificacao' => $q, 'entrada' => $entrada];
$TS = '2022-12-31';
$uniS = array_fill_keys(['a', 'b', 'x', 'd', 'e', 'f', 'h', 'i', 'j'], true);
$socS = [
    $sc('a', 'joao silva', '***111111**', 'Sócio-Administrador', '2020-01-01'), $sc('b', 'joao silva', '***111111**', 'Sócio', '2020-01-01'),   // a e b: a pessoa em comum
    $sc('x', 'maria souza', '***222222**', 'Sócio', '2020-01-01'),                                                                                  // x pune a si mesma: não liga
    $sc('d', 'joao silva', '***111111**', 'Sócio', '2023-01-01'),                                                                                  // entrou depois de T
    $sc('e', 'joao silva', '***111111**', 'Sócio', '2021-06-01'),                                                                                  // veio de evento, fora da foto atual
    $sc('f', 'ana lima', '***333333**', 'Sócio', '2020-01-01'), $sc('g', 'ana lima', '***333333**', 'Sócio', '2020-01-01'),                          // g punida só depois de T
    $sc('h', 'joao silva', '***111111**', 'Sócio', '2020-01-01'),                                                                                  // h abriu antes da sanção de b
    $sc('i', 'joao silva', '***999999**', 'Sócio-Administrador', '2020-01-01'),                                                                    // homônimo, outro cpf
    $sc('j', 'joao silva', '***111111**', 'Sócio', null),                                                                                          // sem data de entrada: não conta
];
$sanS = ['b' => [['data' => '2021-05-01', 'grave' => false]], 'x' => [['data' => '2021-05-01', 'grave' => true]], 'g' => [['data' => '2023-06-01', 'grave' => true]], 'z' => [['data' => '2022-01-01', 'grave' => true]]];
$abeS = ['a' => '2022-01-01', 'e' => '2022-02-01', 'h' => '2019-01-01', 'f' => '2000-01-01'];
$fS = rt_socios_fatores($socS, $sanS, $abeS, $uniS, $TS);
checa('socios: sócio de outra punida liga; admin e sucessora só quando a qualificação e a abertura pedem; não-grave não vira grave',
    [$fS['a'] ?? null, $fS['h'] ?? null], [['socio_punida', 'socio_punida_admin', 'sucessora_socio'], ['socio_punida']]);
checa('socios: evento de entrada antes de T conta (e); entrada depois de T, sem data, a si mesma, sanção depois de T e homônimo com outro cpf não ligam',
    [array_keys($fS), $fS['e'] ?? null], [['a', 'e', 'h'], ['socio_punida', 'sucessora_socio']]);
$sanG = $sanS; $sanG['b'][] = ['data' => '2022-03-01', 'grave' => true];
checa('socios: sanção grave de B até T dá socio_punida_grave; a primeira sanção de B continua a que decide a sucessora (a abriu depois dela)',
    [rt_socios_fatores($socS, $sanG, $abeS, $uniS, $TS)['a'], rt_socios_fatores($socS, $sanG, ['a' => '2021-01-01'], $uniS, $TS)['a']],
    [['socio_punida', 'socio_punida_grave', 'socio_punida_admin', 'sucessora_socio'], ['socio_punida', 'socio_punida_grave', 'socio_punida_admin']]);
checa('socios: abertura de A depois de T não vale como sucessora; sem sócio compartilhado não há fator',
    [rt_socios_fatores($socS, $sanS, ['a' => '2023-02-01'], ['a' => true], $TS)['a'], rt_socios_fatores([$sc('a', 'p', '***1**', 'Sócio', '2020-01-01')], $sanS, $abeS, $uniS, $TS)],
    [['socio_punida', 'socio_punida_admin'], []]);
// placebo de grupo: rt_socios_grupo. a liga b (duas pessoas, conta 1), e (entrou antes de T) e g (punida só depois de T); d entrou depois de T; i é homônimo com outro cpf; k não tem ligação.
$socP = array_merge($socS, [$sc('a', 'carlos', '***666666**', 'Sócio', '2020-01-01'), $sc('b', 'carlos', '***666666**', 'Sócio', '2020-01-01'), $sc('k', 'solo', '***555555**', 'Sócio', '2020-01-01')]);
$gP = rt_socios_grupo($socP, $sanS, array_fill_keys(['a', 'b', 'd', 'f', 'i', 'k', 'x'], true), $TS);
checa('socios: rt_socios_grupo conta raízes distintas (a liga b por duas pessoas e conta 1), ignora entrada depois de T e homônimo com outro cpf, marca punida só com sanção até T, e raiz sem ligação sai com grupo 0',
    [$gP['a'], $gP['d'], $gP['f'], $gP['i'], $gP['k'], $gP['x']],
    [['grupo' => 3, 'punida' => true], ['grupo' => 0, 'punida' => false], ['grupo' => 1, 'punida' => false], ['grupo' => 0, 'punida' => false], ['grupo' => 0, 'punida' => false], ['grupo' => 0, 'punida' => false]]);
checa('socios: rt_faixa_grupo nas fronteiras (0, 1, 2, 4, 5)', array_map('rt_faixa_grupo', [0, 1, 2, 4, 5]), ['0', '1', '2-4', '2-4', '5+']);
checa('socios: administrador por qualificação (sem acento nem caixa)', array_map('rt_qualificacao_admin', ['Sócio-Administrador', 'DIRETOR', 'Presidente', 'Titular Pessoa Física', 'Empresário', 'Gerente', 'Sócio', null]),
    [true, true, true, true, true, true, false, false]);
// rt_socios_carregar e rt_socios_corte no banco: raízes 7801xxxx, apagadas ao fim. 1: sócia na foto (entrada 2020); 2: punida em 2021; 3: só no evento de entrada de 2021; 4: entrou na foto em 2023.
$pdoS = Banco::pdo();
$pdoS->exec("INSERT INTO empresa_socio (raiz,nome,nome_normalizado,cpf_mascarado,qualificacao,entrada,edicao) VALUES ('78010001','Rita Alves','rita alves','***444444**','Sócio-Administrador','2020-01-01','2026-10'),"
    . "('78010002','Rita Alves','rita alves','***444444**','Sócio','2020-01-01','2026-10'),('78010004','Rita Alves','rita alves','***444444**','Sócio','2023-01-01','2026-10')");
$pdoS->exec("INSERT INTO empresa_evento (raiz,tipo,data,data_min,edicao,pessoa,cpf_mascarado,qualificacao,`de`,`para`) VALUES ('78010003','socio_entrada',NULL,'2021-01-01','2026-10','RITA ÁLVES','***444444**','Sócio',NULL,NULL),"
    . "('78010003','socio_saida','2021-02-01','2021-02-01','2026-10','RITA ALVES','***444444**','Sócio',NULL,NULL)");
$pdoS->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,efetivacao,inicio,fim,orgao,status) VALUES ('78010002000100','B','Lei 8.666/93, art. 87, Inc. III. (Suspensão)','2021-05-01','2021-05-01',NULL,'SEC TESTE','Vigente')");
[$cS, $sS, $aS] = rt_socios_carregar($TS);
$cS = array_values(array_filter($cS, static fn($s) => str_starts_with($s['raiz'], '78010')));
usort($cS, static fn($a, $b) => strcmp($a['raiz'], $b['raiz']));
checa('socios: rt_socios_carregar traz foto com entrada <= T e evento de entrada (nome normalizado como a foto), sem a entrada de 2023 nem a saída',
    [array_column($cS, 'raiz'), array_unique(array_column($cS, 'nome')), array_map('strval', array_keys(array_filter($sS, static fn($k) => str_starts_with((string)$k, '78010'), ARRAY_FILTER_USE_KEY)))],
    [['78010001', '78010002', '78010003'], ['rita alves'], ['78010002']]);
$fC = rt_socios_fatores($cS, $sS, $aS, ['78010001' => true, '78010003' => true], $TS);
checa('socios: com dados do banco, 1 e 3 (sócia de 2, punida em 2021) ligam', array_map('strval', array_keys($fC)), ['78010001', '78010003']);
$pdoS->exec("DELETE FROM empresa_socio WHERE raiz LIKE '7801%'"); $pdoS->exec("DELETE FROM empresa_evento WHERE raiz LIKE '7801%'"); $pdoS->exec("DELETE FROM siga_sancao WHERE cnpj LIKE '7801%'");
$rt = rt_corte($TR, 24);
$rtS = rt_socios_corte($TR, 24);
checa('socios: rt_socios_corte traz com_grupo, os rótulos do placebo P e do teste G, e rt_somar_estratos soma os dois modos novos',
    [is_int($rtS['com_grupo']), array_keys($rtS['estratificado']['placebo']), array_keys($rtS['estratificado']['grupo'])],
    [true, ['R1', 'R2', 'R5'], ['R1', 'R2', 'R5']]);
$estP = rt_estratificar(['p' => ['grupo_sem_punida'], 'q' => [], 'r' => []], ['p' => 1, 'q' => 0, 'r' => 0], ['p' => '1', 'q' => '1', 'r' => '1']);
checa('socios: rt_somar_estratos soma também os modos placebo e grupo', array_keys(rt_somar_estratos([['estratificado' => ['placebo' => ['R2' => $estP]]]])), ['placebo']);
checa('socios: rt_socios_corte roda no banco, traz os 4 fatores, os 3 rótulos e só agregados', [array_keys($rtS['com_fator']), array_keys($rtS['estratificado']['socios']), $rtS['universo_total'] > 0, str_contains(json_encode($rtS), '77000001')],
    [['socio_punida', 'socio_punida_grave', 'socio_punida_admin', 'sucessora_socio'], ['R1', 'R2', 'R5'], true, false]);
// Variantes restritas (rt_socios_pares / rt_socios_variantes), T = 2022-12-31. Cada cenário é um par A-B com uma pessoa em comum.
$vS = []; $vSan = []; $vUni = []; $vSai = []; $vJan = [];
$vPar = static function (string $n, string $qA, string $qB, string $entB, array $sanB, ?string $saidaB = null) use (&$vS, &$vSan, &$vUni, &$vSai, $sc): void {
    $vS[] = $sc("a$n", "pessoa $n", "***$n**", $qA, '2020-01-01'); $vS[] = $sc("b$n", "pessoa $n", "***$n**", $qB, $entB);
    $vUni["a$n"] = true; $vSan["b$n"] = $sanB;
    if ($saidaB) { $vSai[] = ['raiz' => "b$n", 'nome' => "pessoa $n", 'cpf' => "***$n**", 'data' => $saidaB]; }
};
$est = static fn(string $proc = '10/2021'): array => [['data' => '2021-05-01', 'grave' => false, 'processo' => $proc, 'origem' => 'estadual']];
$fed = [['data' => '2021-05-01', 'grave' => true, 'processo' => '77', 'origem' => 'federal']];
$vPar('1', 'Sócio', 'Sócio', '2020-01-01', $est());                                  // tudo: V1, V3, V4, V5
$vPar('2', 'Sócio', 'Sócio', '2021-09-01', $est());                                  // entrou em B depois da sanção: adquirente, não V1
$vPar('3', 'Sócio', 'Sócio', '2020-01-01', $est(), '2021-01-01');                    // saiu de B antes da sanção: não V1
$vPar('4', 'Diretor', 'Sócio', '2020-01-01', $est());                                // diretor em A: não V3
$vPar('5', 'Sócio-Administrador', 'Sócio-Administrador', '2020-01-01', $est());      // dono nas duas
$vPar('6', 'Sócio', 'Procurador', '2020-01-01', $est());                             // procurador em B: não V3
$vPar('7', 'Sócio', 'Sócio', '2020-01-01', $fed);                                    // B só federal: V1 sim, V4 não
$vPar('8', 'Sócio', 'Sócio', '2020-01-01', $est('55.1/2021'));                       // A recebe o mesmo processo na janela: excluída por V2
$vPar('9', 'Sócio', 'Sócio', '2020-01-01', $est('55.1/2021'));                       // A recebe outro processo: não exclui
$vPar('10', 'Sócio', 'Sócio', '2020-01-01', [['data' => '2021-05-01', 'grave' => true, 'processo' => '55-2/2021', 'origem' => 'federal']]);   // processo federal igual (só dígitos): exclui
$vPar('11', 'Sócio', 'Sócio', '2020-01-01', $est(), '2023-03-01');                   // saída depois de T não vale
$vPar('12', 'Sócio', 'Sócio', '2020-01-01', [['data' => '2021-05-01', 'grave' => false, 'processo' => null, 'origem' => 'estadual']]);   // B sem processo: A com processo na janela não é excluída
$vPar('13', 'Sócio', 'Sócio', '2020-01-01', $est());   // a pessoa saiu de A antes de T: desfaz V1
$vSai[] = ['raiz' => 'a13', 'nome' => 'pessoa 13', 'cpf' => '***13**', 'data' => '2022-01-01'];
$vJan = ['a8' => ['5512021' => true], 'a9' => ['9999' => true], 'a10' => ['5522021' => true], 'a12' => ['1' => true]];
$vV = rt_socios_variantes($vS, $vSai, $vSan, $vJan, $vUni, $TS);
$vq = static fn(string $n): array => $vV["a$n"] ?? [];
// V5 por registro: V1 por uma pessoa (diretor em A) e V3 por outra (entrou em B depois da sanção) não somam V5.
$v5x = rt_socios_variantes([$sc('ax', 'pessoa p', '***p**', 'Diretor', '2020-01-01'), $sc('bx', 'pessoa p', '***p**', 'Sócio', '2020-01-01'),
    $sc('ax', 'pessoa q', '***q**', 'Sócio', '2020-01-01'), $sc('bx', 'pessoa q', '***q**', 'Sócio', '2021-09-01')], [], ['bx' => $est()], [], ['ax' => true], $TS);
checa('variantes V5: V1 e V3 vindos de pessoas diferentes não fazem V5', (static function (array $x) { sort($x); return $x; })($v5x['ax'] ?? []), ['adquirente', 'v1_sobreposicao', 'v3_dono_nas_duas', 'v4_so_estadual']);
checa('adquirente: só adquirente quando não há V1 em A (cenário 2 sim; com V1 de outra pessoa, não)', [in_array('so_adquirente', $vq('2'), true), in_array('so_adquirente', $v5x['ax'] ?? [], true), in_array('so_adquirente', $vq('1'), true)], [true, false, false]);
checa('variantes V1: entrada antes da sanção conta; entrada depois não conta e vira adquirente; saída registrada antes da sanção tira; saída depois de T não tira',
    [in_array('v1_sobreposicao', $vq('1'), true), in_array('v1_sobreposicao', $vq('2'), true), in_array('adquirente', $vq('2'), true), in_array('adquirente', $vq('1'), true), in_array('v1_sobreposicao', $vq('3'), true), in_array('adquirente', $vq('3'), true), in_array('v1_sobreposicao', $vq('11'), true), in_array('v1_sobreposicao', $vq('13'), true)],
    [true, false, true, false, false, false, true, false]);
checa('variantes V3: diretor numa ponta não conta; sócio-administrador nas duas conta; procurador não',
    [in_array('v3_dono_nas_duas', $vq('4'), true), in_array('v3_dono_nas_duas', $vq('5'), true), in_array('v3_dono_nas_duas', $vq('6'), true)], [false, true, false]);
checa('variantes V4: só sanção federal de B não conta', [in_array('v4_so_estadual', $vq('7'), true), in_array('v1_sobreposicao', $vq('7'), true), in_array('v4_so_estadual', $vq('1'), true)], [false, true, true]);
checa('variantes V2: mesmo processo (só dígitos, estadual ou federal) exclui A; outro processo, ou B sem processo, não',
    [array_keys(rt_socios_excluidas_v2(rt_socios_pares($vS, $vSai, $vSan, $vUni, $TS), $vJan))], [['a8', 'a10']]);
checa('variantes V5: é V1 e V3 e não excluída por V2', [in_array('v5_restrita', $vq('1'), true), in_array('v5_restrita', $vq('8'), true), in_array('v5_restrita', $vq('9'), true), in_array('v5_restrita', $vq('10'), true), in_array('v5_restrita', $vq('2'), true), in_array('v5_restrita', $vq('4'), true), in_array('v5_restrita', $vq('12'), true)],
    [true, false, true, false, false, false, true]);
checa('variantes: conjunto exato de nomes de A1', $vq('1'), ['v1_sobreposicao', 'v3_dono_nas_duas', 'v4_so_estadual', 'v5_restrita']);
checa('variantes: cobertura conta pares A-B distintos e os com saída registrada até T (saída depois de T não conta)', rt_socios_cobertura(rt_socios_pares($vS, $vSai, $vSan, $vUni, $TS)), ['ligacoes' => 13, 'com_saida_registrada' => 1]);
// estratos: sem_extensao e v5_restrita tiram as excluídas do $y; v1 não tira
$eV = rt_socios_estratos_variantes($vV, ['a1' => ['socio_punida'], 'a8' => ['socio_punida'], 'a9' => ['socio_punida']], ['a8' => true], ['a1' => 1, 'a8' => 1, 'a9' => 0, 'a2' => 0], ['a1' => '1', 'a8' => '1', 'a9' => '1', 'a2' => '1'], ['1']);
checa('variantes: estratos de sem_extensao e v5_restrita tiram a excluída pelo V2 do total; v1 e v4 a mantêm',
    [$eV['sem_extensao']['faixas']['1'], $eV['v5_restrita']['faixas']['1'], $eV['v1_sobreposicao']['faixas']['1']],
    [['com_pos' => 1, 'com_n' => 2, 'sem_pos' => 0, 'sem_n' => 1], ['com_pos' => 1, 'com_n' => 2, 'sem_pos' => 0, 'sem_n' => 1], ['com_pos' => 2, 'com_n' => 3, 'sem_pos' => 0, 'sem_n' => 1]]);
// rt_socios_saidas e rt_socios_janela no banco (raízes 7802xxxx, apagadas ao fim): saída até T, sanção estadual na janela (T, fim] com processo.
$pdoS->exec("INSERT INTO empresa_evento (raiz,tipo,data,data_min,edicao,pessoa,cpf_mascarado,qualificacao,`de`,`para`) VALUES ('78020002','socio_saida','2022-06-01','2022-06-01','2026-10','JOSÉ X','***1**','Sócio',NULL,NULL),"
    . "('78020002','socio_saida','2023-06-01','2023-06-01','2026-10','JOSÉ X','***1**','Sócio',NULL,NULL)");
$pdoS->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,orgao,status) VALUES ('78020001000100','A','Lei 8.666/93, art. 87, Inc. III. (Multa)','12.3/2023','2023-06-01','2023-06-01',NULL,'O','Vigente'),"
    . "('78020001000100','A','Lei 8.666/93, art. 87, Inc. III. (Multa)','999','2025-01-01','2025-01-01',NULL,'O','Vigente'),"
    . "('78020001000100','A','Lei 8.666/93, art. 87, Inc. III. (Multa)','555','2022-01-01','2022-01-01',NULL,'O','Decorrido'),"
    . "('78020001000100','A','Lei 8.666/93, art. 87, Inc. III. (Multa)',NULL,'2023-07-01','2023-07-01',NULL,'O','Vigente')");
checa('variantes: rt_socios_saidas traz a saída até T com a pessoa normalizada e rt_socios_janela só a sanção estadual da janela com processo (só dígitos)',
    [array_values(array_filter(rt_socios_saidas($TS), static fn($s) => str_starts_with($s['raiz'], '78020'))), array_filter(rt_socios_janela($TS, '2024-12-31'), static fn($k) => str_starts_with((string)$k, '78020'), ARRAY_FILTER_USE_KEY)],
    [[['raiz' => '78020002', 'nome' => 'jose x', 'cpf' => '***1**', 'data' => '2022-06-01']], [78020001 => [1232023 => true]]]);
$pdoS->exec("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,inicio,processo) VALUES ('CEIS','J','78020003000100','M','m','Multa','2021-01-01','1'),('CEIS','J','78020004000100','I','i','Impedimento de licitar e contratar','2021-01-01','2')");
$fedS = rt_socios_carregar($TS)[1];
checa('variantes: federal só é grave se a categoria impede (multa não, impedimento sim); a federal traz origem e processo',
    [$fedS[78020003][0]['grave'], $fedS[78020004][0]['grave'], $fedS[78020004][0]['origem'], $fedS[78020004][0]['processo']], [false, true, 'federal', '2']);
$pdoS->exec("DELETE FROM sancao_federal WHERE cnpj LIKE '7802%'");
$exAntes = rt_exclusoes_sem_fim($TS);
foreach (['78030001', '78030002', '78030003', '78030004'] as $rzE) { fxSiga($rzE, 'UNIDADE EXCL', '2022-06-01', 1000.0, 'Pregão', 'Lei 14.133/2021'); }
$pdoS->exec("INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,processo,efetivacao,inicio,fim,orgao,status) VALUES ('78030001000100','E','x','1','2021-01-01','2021-01-01',NULL,'O','Vigente'),"
    . "('78030002000100','E','x','2','2021-01-01','2021-01-01','2030-01-01','O','Vigente'),('78030003000100','E','x','3','2021-01-01','2021-01-01',NULL,'O','Decorrido'),('78030004000100','E','x','4','2023-06-01','2023-06-01',NULL,'O','Vigente')");
checa('exclusoes_sem_fim: conta só a raiz com sanção estadual vigente sem fim até T (com fim, decorrida e depois de T não)', rt_exclusoes_sem_fim($TS) - $exAntes, 1);
$pdoS->exec("DELETE FROM siga_sancao WHERE cnpj LIKE '7803%'"); $pdoS->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7803%'");
$pdoS->exec("DELETE FROM empresa_evento WHERE raiz LIKE '7802%'"); $pdoS->exec("DELETE FROM siga_sancao WHERE cnpj LIKE '7802%'");
checa('variantes: rt_socios_corte traz cobertura, com_variante e os modos variantes e variantes_grupo (R1, R2, R5), e a soma por estratos os cobre',
    [array_keys($rtS['cobertura']), array_keys($rtS['com_variante']), array_keys($rtS['estratificado']['variantes']), array_keys($rtS['estratificado']['variantes_grupo']), is_int($rtS['exclusoes_sem_fim']), str_contains(json_encode($rtS), '77000001')],
    [['ligacoes', 'com_saida_registrada'], ['v1_sobreposicao', 'v3_dono_nas_duas', 'v4_so_estadual', 'v5_restrita', 'adquirente', 'so_adquirente', 'excluidas_v2', 'sem_extensao'], ['R1', 'R2', 'R5'], ['R1', 'R2', 'R5'], true, false]);
checa('variantes: rt_somar_estratos soma os modos variantes e variantes_grupo', array_keys(rt_somar_estratos([['estratificado' => ['variantes' => ['R2' => $eV], 'variantes_grupo' => ['R2' => $eV]]]])), ['variantes', 'variantes_grupo']);
checa('retroativo: o corte traz faixas, estratificado, AUC por faixa e combinado, e só agregados', [array_map('strval', array_keys($rt['faixas_volume'])), array_sum(array_column($rt['faixas_volume'], 'n')) === $rt['universo']['n'], isset($rt['estratificado']['estrito']['R1']), isset($rt['auc_dentro_das_faixas']['estrito_com_sancao']['R1']['media_ponderada']), isset($rt['auc_dentro_das_faixas']['materialidade']['R2']), array_key_exists('auc', $rt['combinado']['completo_sem_sancao']['R1'])],
    [['1', '2-3', '4-9', '10-29', '30+'], true, true, true, true, true]);
checa('retroativo: o corte completo roda e só traz agregados (nenhuma raiz nem CNPJ de empresa no JSON), com as 4 variantes de score e os 3 rótulos',
    [array_keys($rt['scores']), array_keys($rt['rotulos']), str_contains(json_encode($rt), '77000001'), $rt['rotulos']['R1']['positivos'] >= 1, $rt['rotulos']['R3']['positivos'] >= 1, array_key_exists('auc', $rt['scores']['estrito_com_sancao']['R1']), isset($rt['comparacoes']['materialidade']['R1']), isset($rt['por_fator']['completo']['R1'])],
    [['estrito_com_sancao', 'estrito_sem_sancao', 'completo_com_sancao', 'completo_sem_sancao'], ['R1', 'R2', 'R3', 'R5', 'R5b'], false, true, true, true, true, true]);
// R5 (fraude) do teste retroativo (docs/indicios/fontes-rotulo-fraude.md): evento de cada fonte antes e depois de T. Janela de T=2023-01-01: até 2024-12-31.
// 20: sanção SIGA com motivo de conluio (a). 21: "Falha ou fraude na execução do contrato" (fora do R5, dentro do R5b). 22: PAR no Diário (b). 23: PAR arquivado (fora).
// 24: PAR de antes de T (fora). 25: CEIS com Lei 14.133 art. 155, IX (d). 26: SIGA com enquadramento "inidoneidade" e motivo de inexecução (fora: o enquadramento é a pena).
// 27: CEIS com Lei 12.846 (d). 28: conluio de antes de T (fora). 29: conluio depois da janela (fora). 30: CEIS Lei 10.520 art. 7º (fora). 31: CEIS Lei 14.133 art. 155, III (fora).
foreach (range(20, 31) as $nR5) {
    $rzR5 = (string)(77000000 + $nR5);
    fxSiga($rzR5, 'SECRETARIA DO TESTE RETROATIVO', '2022-06-01', 100000.0, 'Pregão', $L14);
    Banco::pdo()->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,capital_social) VALUES (?,'2000-01-01','Ativa','RJ','2026-10','2062',5000000)")->execute([$rzR5]);
}
$sanR5 = Banco::pdo()->prepare('INSERT INTO siga_sancao (cnpj,fornecedor,enquadramento,motivo,efetivacao,inicio,fim,orgao,status) VALUES (?,?,?,?,?,?,?,?,?)');
foreach ([['77000020', '2023-05-01', 'atos ilícitos visando frustrar os objetivos da licitação (conluio)', 'Decorrido', 'Lei 8.666/93, art. 87, Inc. III. (Multa)'],
          ['77000021', '2023-05-01', 'Falha ou fraude na execução do contrato', 'Decorrido', 'Lei 8.666/93, art. 87, Inc. III. (Multa)'],
          ['77000026', '2023-05-01', 'inexecução total ou parcial de contrato', 'Decorrido', 'art. 87, inc. iv (inidoneidade)'],
          ['77000028', '2022-03-01', 'Conluio entre licitantes', 'Decorrido', 'Lei 8.666/93, art. 87, Inc. III. (Multa)'],
          ['77000029', '2025-03-01', 'Conluio entre licitantes', 'Decorrido', 'Lei 8.666/93, art. 87, Inc. III. (Multa)']] as [$cR5, $dR5, $mR5, $stR5, $enR5]) {
    $sanR5->execute([$cR5 . '000100', 'X', $enR5, $mR5, $dR5, $dR5, '2022-12-31', 'SEC TESTE', $stR5]);
}
$parR5 = Banco::pdo()->prepare('INSERT INTO responsabilizacao_pj (fonte,processo,raiz,nome_empresa,assunto,data_instauracao,fase,data_fase,ato_id,casamento) VALUES (?,?,?,?,?,?,?,?,?,?)');
foreach ([['doerj', 'p22', '77000022', 'instauracao', '2023-04-01'], ['doerj', 'p23', '77000023', 'arquivamento', '2023-04-01'], ['doerj', 'p24', '77000024', 'instauracao', '2022-06-01']] as [$fR5, $pR5, $rR5, $faR5, $dtR5]) {
    $parR5->execute([$fR5, $pR5, $rR5, 'EMPRESA TESTE LTDA', 'PAR (Lei 12.846)', $dtR5, $faR5, $dtR5, $pR5, 'cnpj']);
}
$fedR5 = Banco::pdo()->prepare("INSERT INTO sancao_federal (cadastro,tipo_pessoa,cnpj,nome,nome_normalizado,categoria,fundamentacao,inicio,fim,orgao,uf,esfera,abrangencia) VALUES ('CEIS','J',?,'Z','z','Declaração de Inidoneidade',?,'2023-09-01',NULL,'ORGAO','RJ','ESTADUAL','Todas as Esferas')");
foreach ([['77000025', 'LEI 14133 - Art. 155, IX - Comportamento inidôneo'], ['77000027', 'LEI 12846 - ART. 5º, IV, D - Frustrar licitação'],
          ['77000030', 'LEI 10520 - Art. 7º - Fraudar na execução do contrato'], ['77000031', 'LEI 14133 - Art. 155, III - Inexecução total do contrato']] as [$rFed, $fuFed]) {
    $fedR5->execute([$rFed . '000100', $fuFed]);
}
$ev5 = rt_eventos_r5('2023-01-01', '2024-12-31');
$meus5 = static fn(array $m): array => array_values(array_map('strval', array_filter(array_keys($m), static fn($r) => (int)$r >= 77000020 && (int)$r <= 77000031)));
checa('retroativo R5: cada fonte acha só o evento da janela (a: sanção com motivo de conluio; b: PAR não arquivado; d: CEIS com dispositivo de fraude: 14.133 art. 155 IX e 12.846)',
    [$meus5($ev5['a']), $meus5($ev5['b']), $meus5($ev5['d'])], [['77000020'], ['77000022'], ['77000025', '77000027']]);
checa('retroativo R5: "Falha ou fraude na execução" fica fora do R5 e só no R5b; conluio de antes de T e depois da janela não conta', [$meus5($ev5['misto']), in_array('77000021', $meus5($ev5['a']), true), in_array('77000028', $meus5($ev5['a']), true), in_array('77000029', $meus5($ev5['a']), true)], [['77000021'], false, false, false]);
checa('retroativo R5: PAR arquivado e PAR de antes de T ficam fora', [in_array('77000023', $meus5($ev5['b']), true), in_array('77000024', $meus5($ev5['b']), true)], [false, false]);
checa('retroativo R5: enquadramento com inidoneidade e motivo de inexecução fica fora (a fonte a olha só o motivo)', [in_array('77000026', $meus5($ev5['a']), true), in_array('77000026', $meus5($ev5['misto']), true)], [false, false]);
checa('retroativo R5: fundamentação Lei 10.520 art. 7º e Lei 14.133 art. 155, III ficam fora do d (descrevem inexecução, mesmo com "inidoneidade" na categoria)', [in_array('77000030', $meus5($ev5['d']), true), in_array('77000031', $meus5($ev5['d']), true)], [false, false]);
checa('retroativo R5: a regex de fraude do motivo (sem acento, minúsculas) e o dispositivo legal do d (início da fundamentação)', [rt_fraude('Atos ilícitos... CONLUIO'), rt_fraude('Multa por atraso'), rt_fraude('Inidoneidade'),
    rt_fraude_dispositivo('LEI 12846 - ART. 5º, I'), rt_fraude_dispositivo('LEI 8429 - Art. 11'), rt_fraude_dispositivo('LEI 14133 - Art. 155, XII'), rt_fraude_dispositivo('LEI 14133 - Art. 155, X - atos'), rt_fraude_dispositivo('LEI 14133 - Art. 155, XIII'),
    rt_fraude_dispositivo('LEI 8666 - Art. 88, III'), rt_fraude_dispositivo('LEI 8666 - Art. 87, III'), rt_fraude_dispositivo('LEI 10520 - Art. 7º'), rt_fraude_dispositivo('Texto cita a Lei 12846'), rt_fraude_dispositivo(null)],
    [true, false, true, true, true, true, true, false, true, false, false, false, false]);
$rt5 = rt_corte($TR, 24);
checa('retroativo R5: o corte traz o R5 com contagem por fonte, e o R5b só com contagem e AUC; R5 entra nas medidas de R1 e R2',
    [$rt5['rotulos']['R5']['positivos'] >= 4, $rt5['rotulos']['R5']['por_fonte'], $rt5['rotulos']['R5b']['positivos'] > $rt5['rotulos']['R5']['positivos'], $rt5['rotulos']['R5']['fonte_d_perde_as_vencidas'],
     isset($rt5['scores']['estrito_com_sancao']['R5']['topo']), array_keys($rt5['scores']['estrito_com_sancao']['R5b']), isset($rt5['comparacoes']['materialidade']['R5']['auc']), isset($rt5['auc_dentro_das_faixas']['completo_sem_sancao']['R5']['media_ponderada']),
     isset($rt5['estratificado']['estrito']['R5']), array_key_exists('auc', $rt5['combinado']['completo_com_sancao']['R5']), isset($rt5['por_fator']['completo']['R5']), isset($rt5['faixas_volume']['30+']['R5'])],
    [true, ['a' => 1, 'b' => 1, 'd' => 2], true, true, true, ['auc'], true, true, true, true, true, true]);
checa('retroativo R5: o JSON do corte não leva raiz nem nome de empresa do R5', [str_contains(json_encode($rt5), '77000020'), str_contains(json_encode($rt5), 'EMPRESA TESTE')], [false, false]);
// --matriz (tools/modelo_retroativo.py): uma linha por empresa do universo, sem identificador, com os fatores brutos 0/1 nos dois modos.
$mx = rt_matriz($TR, 24);
$mxJson = array_map('json_encode', array_values($mx));
$mxIdent = array_sum(array_map(static fn($j) => preg_match('/77000\d{3}|SECRETARIA|EMPRESA|\d{14}/', $j), $mxJson));
$mxFlags = array_unique(array_merge(...array_map(static fn($l) => array_merge(array_values($l['f']), array_values($l['f_estrito'])), array_values($mx))));
sort($mxFlags);
checa('retroativo --matriz: uma linha por empresa do universo, sem raiz, CNPJ nem nome, com as chaves esperadas e fatores só 0/1',
    [count($mx) === $rt5['universo']['n'], $mxIdent, array_keys(reset($mx)), array_keys(reset($mx)['f']) === array_keys(Empresas::PESOS), array_keys(reset($mx)['f_estrito']) === array_keys(Empresas::PESOS), $mxFlags],
    [true, 0, ['corte', 'faixa', 'n_contratos', 'valor', 'pontos_fila_completo_sem_sancao', 'pontos_fila_completo_com_sancao', 'pontos_fila_estrito_sem_sancao', 'pontos_fila_estrito_com_sancao', 'f', 'f_estrito', 'R1', 'R5'], true, true, [0, 1]]);
$mxA = $mx['77000001']; $mxC = $mx['77000003'];
checa('retroativo --matriz: a sanção de 2022 vira sancao_anterior e a de 2023 é o R1; a sanção sai dos pontos "sem sanção"; R5 bate com o corte',
    [$mxA['f']['sancao_anterior'], $mxA['R1'], $mxA['pontos_fila_completo_com_sancao'] > $mxA['pontos_fila_completo_sem_sancao'], $mx['77000020']['R5'], $mx['77000021']['R5'], array_sum(array_column($mx, 'R5')) === $rt5['rotulos']['R5']['positivos']],
    [1, 1, true, 1, 0, true]);
checa('retroativo --matriz: o modo estrito desliga a foto atual da Receita (capital irrisório só no completo) e a faixa e o volume contam só até T (o contrato de 2023 fica de fora)',
    [$mxC['f']['capital_irrisorio'], $mxC['f_estrito']['capital_irrisorio'], $mxA['faixa'], $mxA['n_contratos'], $mxA['valor']],
    [1, 0, '1', 1, 2000000.0]);
$mxFila = array_column(Empresas::comCorte($TR, false, static fn () => Empresas::riscos())['itens'], 'pontos', 'raiz');
checa('retroativo --matriz: os pontos da matriz (com sanção) são os da fila no mesmo corte', array_sum(array_map(static fn($r) => ($mx[$r]['pontos_fila_completo_com_sancao'] ?? 0) === ($mxFila[$r] ?? 0) ? 0 : 1, array_keys($mx))), 0);
// rt_processo(--matriz): o pai copia o pipe do filho; redirecionado a arquivo, os tres cortes se acumulam em vez de o ultimo sobrescrever (filho de mentira: 2 linhas por corte).
$mxTmp = tempnam(sys_get_temp_dir(), 'mx'); $mxFilho = tempnam(sys_get_temp_dir(), 'mf');
file_put_contents($mxFilho, '<?php $c = $argv[array_search("--corte", $argv) + 1]; echo "$c a
$c b
";');
$mxPai = tempnam(sys_get_temp_dir(), 'mp');
file_put_contents($mxPai, '<?php require ' . var_export(RAIZ . '/tools/teste_retroativo.php', true) . '; foreach (["2022-01-01", "2023-01-01", "2024-01-01"] as $c) { rt_processo($c, 24, true, ' . var_export($mxFilho, true) . '); }');
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($mxPai) . ' > ' . escapeshellarg($mxTmp));
checa('retroativo --matriz sem --corte redirecionado: as linhas dos tres cortes se acumulam (nao sobrescrevem)', file($mxTmp, FILE_IGNORE_NEW_LINES), ['2022-01-01 a', '2022-01-01 b', '2023-01-01 a', '2023-01-01 b', '2024-01-01 a', '2024-01-01 b']);
unlink($mxTmp); unlink($mxFilho); unlink($mxPai);
Banco::pdo()->exec("DELETE FROM responsabilizacao_pj WHERE processo IN ('p22','p23','p24')");
foreach (['siga_participante', 'siga_licitacao_processo'] as $tbR) { Banco::pdo()->exec("DELETE FROM $tbR WHERE id_licitacao >= 770000"); }
Banco::pdo()->exec('DELETE FROM siga_licitacao WHERE id >= 770000');
Banco::pdo()->exec("DELETE FROM empresa_vinculo WHERE raiz_a LIKE '7700%'"); Banco::pdo()->exec("DELETE FROM empresa_vinculo_detalhe WHERE raiz_a LIKE '7700%'");
Banco::pdo()->exec("DELETE FROM siga_sancao WHERE cnpj LIKE '7700%'"); Banco::pdo()->exec("DELETE FROM sancao_federal WHERE cnpj LIKE '7700%'");
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7700%'"); Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7700%'");
// CADIM da ALERJ nos fatores de sanção (RF-CAD-7, 18/12/2026). Raízes 7900xxxx: 01 inidoneidade vigente, 02 suspensão vigente, 03 proibição sem fim e Vigente a partir de 2023-06,
// 04 inidoneidade encerrada, 05 proibição desde 2022-01 sem fim e Vigente. Todas com contrato no SIGA; 03 e 05 também com contrato de 2022 (para o corte de 2023-01-01).
$cdIns = Banco::pdo()->prepare('INSERT INTO alerj_sancao (id_alerj,cnpj,nome,tipo,situacao,processo,inicio,fim) VALUES (?,?,?,?,?,?,?,?)');
foreach ([[791001, '79000001000100', 'Declaração de Inidoneidade', 'Vigente', '2024-01-01', '2999-01-01'], [791002, '79000002000100', 'Suspensão temporária', 'Vigente', '2024-01-01', '2999-01-01'],
    [791003, '79000003000100', 'Proibição de contratar', 'Vigente', '2023-06-01', null], [791004, '79000004000100', 'Declaração de Inidoneidade', 'Encerrada', '2020-01-01', '2021-01-01'],
    [791005, '79000005000100', 'Proibição de contratar', 'Vigente', '2022-01-01', null]] as [$cdId, $cdCnpj, $cdTipo, $cdSit, $cdIni, $cdFim]) {
    $cdIns->execute([$cdId, $cdCnpj, 'EMPRESA MODELO CADIM', $cdTipo, $cdSit, 'P-' . $cdId, $cdIni, $cdFim]);
}
$cdCt = Banco::pdo()->prepare("INSERT INTO siga_contrato (codigo,processo,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (?,?,?,'UNID CADIM',?,?,?,'Ativo',?,100000,'Pregão')");
foreach ([[79101, '79000001', '2025-03-01'], [79102, '79000002', '2025-03-01'], [79103, '79000003', '2025-03-01'], [79104, '79000004', '2025-03-01'], [79105, '79000005', '2025-03-01'],
    [79113, '79000003', '2022-06-01'], [79115, '79000005', '2022-06-01']] as [$cdCod, $cdRz, $cdDt]) {
    $cdCt->execute([$cdCod, 'SEI-' . $cdCod . '/000001/2025', $cdCod . '0000012025', 'EMPRESA MODELO CADIM', 'x', $cdRz . '000100', $cdDt]);
}
$cdRs = Empresas::riscos();
$cdE = array_column($cdRs['itens'], null, 'raiz');
$cdRc = Empresas::riscosContratos($cdRs, $hoje);
$cdC = array_column(array_merge($cdRc['itens'], array_values($cdRc['contexto'])), null, 'chave');
$cdF = static fn(array $m, string $k): array => array_keys($m[$k]['fatores'] ?? []);
$cdSan = static fn(array $m, string $r): array => array_values(array_intersect($cdF($m, $r), ['sancao_vigente', 'sancao_anterior']));
checa('cadim: inidoneidade vigente = sancao_vigente, com o tipo, o início e a fonte; suspensão vigente e inidoneidade encerrada = sancao_anterior; nenhum dos dois vira vigente por engano',
    [$cdE['79000001']['fatores']['sancao_vigente'] ?? null, $cdSan($cdE, '79000001'), $cdSan($cdE, '79000002'), $cdSan($cdE, '79000004'), $cdSan($cdE, '79000003')],
    ['Declaração de Inidoneidade em 01/01/2024 (ALERJ, CADIM)', ['sancao_vigente'], ['sancao_anterior'], ['sancao_anterior'], ['sancao_vigente']]);
checa('cadim: o rótulo de fonte dos quatro fatores cita a ALERJ (CADIM)',
    array_map(static fn($k) => str_contains(Empresas::PESOS[$k][2] ?? Empresas::PESOS_CONTRATO[$k][2], 'ALERJ (CADIM)'), ['sancao_vigente', 'sancao_anterior', 'sucede_sancionada', 'sancionada_na_assinatura']), [true, true, true, true]);
$cdSa = static function (string $raiz) use ($cdC): bool {   // algum contrato da raiz com sancionada_na_assinatura (a chave do SIGA termina em #raiz)
    foreach ($cdC as $c) { if (str_contains((string)$c['chave'], '#' . $raiz) && isset($c['fatores']['sancionada_na_assinatura'])) { return true; } }
    return false;
};
checa('cadim: contrato assinado durante inidoneidade/proibição do CADIM ganha sancionada_na_assinatura; durante suspensão e depois do fim, não',
    [$cdSa('79000001'), $cdSa('79000002'), $cdSa('79000004'), $cdSa('79000003')], [true, false, false, true]);
checa('cadim: sancoesDe traz o CADIM com a fonte, o órgão, o início e o alcance; suspensão não é vigente; o selo acende só com a que alcança e está vigente',
    [array_map(static fn($s) => [$s['fonte'], $s['tipo'], $s['orgao'], $s['efetivacao'], $s['vigente'], $s['processo']], Empresas::sancoesDe('79000001')),
     Empresas::sancoesDe('79000002')[0]['vigente'], str_contains(Empresas::sancoesDe('79000002')[0]['motivo'], 'não impede'),
     array_map(static fn($r) => isset(Empresas::raizesSancionadas()[$r]), ['79000001', '79000002', '79000003', '79000004'])],
    [[['ALERJ (CADIM)', 'Declaração de Inidoneidade', 'ALERJ', '2024-01-01', true, 'P-791001']], false, true, [true, false, true, false]]);
checa('cadim: a lista de alertas da ficha vê o CADIM (sanção vigente, fonte ALERJ)', Empresas::alertasSancao(Empresas::sancoesDe('79000001'))[0]['texto'], 'Sanção vigente, ALERJ (CADIM): Declaração de Inidoneidade até 01/01/2999');
// Corte de 2023-01-01: 03 (início em 2023-06) não conta; 05 (desde 2022-01, sem fim, Vigente) conta, vigente em T pela regra "sem fim, situação Vigente".
$cdT = array_column(Empresas::comCorte('2023-01-01', true, static fn() => Empresas::riscos())['itens'], null, 'raiz');
checa('cadim: no corte só entra o registro com início até T (03 fora, 05 vigente); sem corte as duas são vigentes',
    [$cdSan($cdT, '79000003'), $cdSan($cdT, '79000005'), $cdSan($cdE, '79000003'), $cdSan($cdE, '79000005')], [[], ['sancao_vigente'], ['sancao_vigente'], ['sancao_vigente']]);
Banco::pdo()->exec("DELETE FROM alerj_sancao WHERE id_alerj BETWEEN 791001 AND 791005"); Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7900%'");
checa('cadim: apagados os registros, os fatores de sanção somem das raízes (nada fica em cache)', Empresas::sancoesDe('79000001'), []);
// Método de leitura de casos (RF-MET-3 a RF-MET-6, AD-MET-1): raízes 7800xxxx. A 78000001 é ME com R$ 6 milhões em 2025, contrato com valor diferente no SIGA, no PNCP e no Diário,
// e um sócio que entra 10 dias antes do contrato; as outras dez só dão base ao universo.
$M = Banco::pdo();
foreach (range(1, 11) as $i) {
    $r = '7800' . str_pad((string)$i, 4, '0', STR_PAD_LEFT);
    $M->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social,porte,capital_social) VALUES (?,'2010-01-01','Ativa','RJ','2026-10','2062',?,?,10000)")->execute([$r, 'LEITURA ' . $i, $i === 1 ? '01' : '05']);
    $M->prepare("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (?,?,?,'SEGOV',?,?,?,'Ativo','2025-02-20',?,'Pregão')")
        ->execute([98700 + $i, 'LM' . $i, '91000' . $i, 'LEITURA ' . $i, 'leitura ' . $i, $r . '000100', $i === 1 ? 6000000 : 5000]);
}
$M->exec("INSERT INTO siga_item (contratacao,id_item,descricao,qtde,vl_unit) VALUES ('LM1',500,'ITEM',100,20000)");
$M->exec("INSERT INTO pncp_contrato (numero_controle,tipo,processo_digitos,fornecedor_ni,valor_inicial,assinatura,coletado) VALUES ('lm-1','Contrato (termo inicial)','910001','78000001000100',2500000,'2025-02-22',NOW())");
ato('lm-ato', '2025-03-01');
$M->exec("INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,valor,processo,assinatura,como,rescisao) VALUES ('lm-ato',0,'contrato','1/2025','Contrato nº 1/2025','R$ 3.000.000,00 (três milhões)','SEI-910001','2025-02-21','x',0)");
$M->exec("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj) VALUES ('lm-ato','instrumento',0,'contratada','LEITURA 1','leitura 1','78000001000100')");
$M->exec("INSERT INTO empresa_socio (raiz,nome,nome_normalizado,entrada,edicao) VALUES ('78000001','SOCIO FICTICIO','socio ficticio','2025-02-10','2026-10')");
$M->exec("UPDATE siga_contrato SET valor_total = 6000000 WHERE codigo = 98701");
$fl = Leitura::fontes();
checa('leitura: universo com as 11 raízes privadas com contrato desde 2019', count(array_filter(array_keys($fl['universo']), static fn ($r) => str_starts_with((string)$r, '7800'))), 11);
checa('leitura: porte (ME com R$ 6 milhões em 2025, ano 2025) só na 78000001', [array_map('strval', array_keys(array_filter($fl['porte'], static fn ($p, $r) => str_starts_with((string)$r, '7800'), ARRAY_FILTER_USE_BOTH))), $fl['porte']['78000001'][1]['ano']], [['78000001'], 2025]);
checa('leitura: SIGA contra PNCP diverge (R$ 2.000.000,00 contra R$ 2.500.000,00) e Diário contra SIGA também (R$ 3.000.000,00)',
    [array_column($fl['siga_pncp'], 'siga', 'raiz')['78000001'] ?? null, array_column($fl['diario_siga'], 'outro', 'raiz')['78000001'] ?? null], [2000000.0, 3000000.0]);
checa('leitura: sócio a 10 dias do contrato de R$ 6 milhões', [array_column($fl['socio'], 'dias', 'raiz')['78000001'] ?? null, (float) (array_column($fl['socio'], 'valor', 'raiz')['78000001'] ?? 0)], [10, 6000000.0]);
$bl = Leitura::base(true);
$ids = array_values(array_intersect(array_column($bl['achados']['78000001'] ?? [], 'id'), ['porte_contratado', 'divergencia_siga_pncp', 'divergencia_diario_siga', 'socio_perto_contrato']));
sort($ids);
$fat = array_values(array_intersect(array_column($bl['achados']['78000001'] ?? [], 'id'), ['capital_irrisorio', 'concentracao', 'valor_medio'])); sort($fat);
checa('leitura: os fatores do score (capital irrisório, concentração, valor) também viram achado da 78000001', $fat, ['capital_irrisorio', 'concentracao', 'valor_medio']);
checa('leitura: a 78000001 tem os quatro achados novos; as outras dez nenhum', [$ids, count(array_filter(array_keys($bl['achados']), static fn ($r) => str_starts_with((string)$r, '7800') && (string)$r !== '78000001'))],
    [['divergencia_diario_siga', 'divergencia_siga_pncp', 'porte_contratado', 'socio_perto_contrato'], 0]);
// Calibragem de 15/12/2026: estatal (2011) e serviço regulado (CNAE 35) com o mesmo porte contratado ficam fora do universo e dos achados.
foreach ([['78000012', '2062', '3511501'], ['78000013', '2011', null], ['78000014', '2062', '8599604']] as [$rx, $nat, $cn]) {
    $M->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social,porte,capital_social,cnae) VALUES (?,'2010-01-01','Ativa','RJ','2026-10',?,?,'01',10000,?)")->execute([$rx, $nat, 'LEITURA ' . $rx, $cn]);
    $M->prepare("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (?,?,?,'SEGOV',?,?,?,'Ativo','2025-02-20',6000000,'Pregão')")
        ->execute([98800 + (int) substr($rx, -2), 'LX' . $rx, '92' . substr($rx, -6), 'LEITURA ' . $rx, 'leitura ' . $rx, $rx . '000100']);
}
$bx = Leitura::base(true);
checa('leitura: estatal (2011) e CNAE 35 ficam fora do universo e dos achados; a privada comum com o mesmo porte entra',
    [isset($bx['achados']['78000012']), isset($bx['achados']['78000013']), isset($bx['achados']['78000014']), isset(Leitura::fontes()['universo']['78000012']), isset(Leitura::fontes()['universo']['78000013']), isset(Leitura::fontes()['universo']['78000014'])],
    [false, false, true, false, false, true]);
$M->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '78000012%' OR cnpj LIKE '78000013%' OR cnpj LIKE '78000014%'"); $M->exec("DELETE FROM empresa_receita WHERE raiz IN ('78000012', '78000013', '78000014')");
// 16/12/2026: associação privada (3999, CNAE 9499500, capital zero) com R$ 6 milhões e o porte declarado ME entra no universo da leitura por empresa e vira caso no histórico,
// sem os sinais que não valem para ela (capital irrisório, porte contratado, sócio perto do contrato); a fundação (3069) e o Sistema S (3077) com a mesma situação: só a fundação entra.
foreach ([['78000015', '3999', '9499500'], ['78000016', '3069', '8599604'], ['78000017', '3077', '9499500']] as [$rx, $nat, $cn]) {
    $M->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social,porte,capital_social,cnae) VALUES (?,'2025-01-15','Ativa','RJ','2026-10',?,?,'01',0,?)")->execute([$rx, $nat, 'LEITURA ' . $rx, $cn]);
    $M->prepare("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao) VALUES (?,?,?,'SEGOV',?,?,?,'Ativo','2025-02-20',6000000,'Pregão')")
        ->execute([98900 + (int) substr($rx, -2), 'LS' . $rx, '94' . substr($rx, -6), 'LEITURA ' . $rx, 'leitura ' . $rx, $rx . '000100']);
}
$M->exec("INSERT INTO empresa_socio (raiz,nome,nome_normalizado,entrada,edicao) VALUES ('78000015','DIRETOR FICTICIO','diretor ficticio','2025-02-10','2026-10')");
Empresas::riscosEmCache(true);   // o cache do score é anterior às raízes novas
$bs = Leitura::base(true);
$fs = Leitura::fontes();
$idsA = array_column($bs['achados']['78000015'] ?? [], 'id');
checa('leitura: associação (3999) e fundação (3069) entram no universo da leitura por empresa; Sistema S (3077) não; a lista restrita a 2xxx não as inclui',
    [isset($fs['universo']['78000015']), isset($fs['universo']['78000016']), isset($fs['universo']['78000017']), isset(Leitura::raizesPrivadas()['78000015'])], [true, true, false, false]);
checa('leitura: a associação (CNAE da divisão 94), aberta um mês antes do contrato, tem o achado recem_aberta e o contexto de valor, mas não capital_irrisorio, porte_contratado nem socio_perto_contrato',
    [in_array('recem_aberta', $idsA, true) && in_array('valor_medio', $idsA, true), array_intersect($idsA, ['capital_irrisorio', 'porte_contratado', 'socio_perto_contrato', 'fora_do_ramo', 'heterogeneo'])], [true, []]);
checa('leitura: a fundação e a associação contam na base das taxas (universo cresce em dois) e a associação está em no_universo', [in_array('78000015', $bs['no_universo'], true), $bs['universo'] === count($fs['universo'])], [true, true]);
$ra = array_column($bs['achados']['78000015'] ?? [], null, 'id')['recem_aberta'] ?? [];
checa('leitura: recem_aberta vem datado pelo fato (abertura em 15/01/2025 até a primeira contratação em 20/02/2025)', [$ra['desde'] ?? null, $ra['ate'] ?? null], ['2025-01-15', '2025-02-20']);
$d = Leitura::diario('2026-12-16');
checa('leitura: a associação com achados vira caso no histórico (caso_historico) com a versão das regras de hoje', [Banco::valor("SELECT versao FROM caso_historico WHERE raiz = '78000015'"), $d['casos'] >= 1], [Leitura::versao(), true]);
$M->exec("DELETE FROM achado_historico WHERE raiz LIKE '7800%'"); $M->exec("DELETE FROM caso_historico WHERE raiz LIKE '7800%'");
$M->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '78000015%' OR cnpj LIKE '78000016%' OR cnpj LIKE '78000017%'"); $M->exec("DELETE FROM empresa_receita WHERE raiz IN ('78000015', '78000016', '78000017')");
$M->exec("DELETE FROM empresa_socio WHERE raiz = '78000015'");
Leitura::base(true);
$c1 = Leitura::caso('78000001', [], '2026-12-15');
$comDesde = array_column($c1['achados'], 'desde', 'id');
checa('leitura: desde = 1º de janeiro (porte), assinatura (PNCP), data do extrato (Diário) e entrada do sócio; a anotação por natureza não conta família',
    [$comDesde['porte_contratado'], $comDesde['divergencia_siga_pncp'], $comDesde['divergencia_diario_siga'], $comDesde['socio_perto_contrato'], array_column($c1['achados'], 'grau', 'id')['socio_perto_contrato']],
    ['2025-01-01', '2025-02-22', '2025-02-21', '2025-02-10', 'anotacao']);
checa('leitura: raridade N de M do porte no universo (1 de pelo menos 11)', [$c1['achados'][array_search('porte_contratado', array_column($c1['achados'], 'id'))]['raridade'][0], $bl['universo'] >= 11], [1, true]);
// Histórico: o diário grava, mantém a primeira e atualiza a última; o reconstruído só preenche onde não há linha.
$M->exec("DELETE FROM achado_historico WHERE raiz LIKE '7800%'"); $M->exec("DELETE FROM caso_historico WHERE raiz LIKE '7800%'");
$d0 = Leitura::reconstruir('2026-12-14');
$M->exec("UPDATE achado_historico SET primeira = '2000-01-01' WHERE raiz = '78000001' AND reconstruido = 1 LIMIT 1");
$d1 = Leitura::reconstruir('2026-12-14', true);
checa('histórico: --refazer apaga as linhas reconstruídas e as regrava (a data adulterada volta)', [$d0 === $d1, Banco::valor("SELECT COUNT(*) FROM achado_historico WHERE raiz = '78000001' AND primeira = '2000-01-01'")], [true, 0]);
$h = array_column(Banco::todos("SELECT achado, primeira, reconstruido FROM achado_historico WHERE raiz = '78000001'"), null, 'achado');
checa('histórico: a reconstrução grava os achados com data (agora seis) com primeira = desde e reconstruído = 1', [count($h), $h['porte_contratado']['primeira'], (int) $h['porte_contratado']['reconstruido']], [6, '2025-01-01', 1]);   // seis com data: os quatro da leitura mais capital_irrisorio e concentracao, datados pelo fato (16/12/2026)
$d2 = Leitura::diario('2026-12-15');
$d3 = Leitura::diario('2026-12-16');
$h = array_column(Banco::todos("SELECT achado, primeira, ultima, reconstruido FROM achado_historico WHERE raiz = '78000001'"), null, 'achado');
checa('histórico: o diário mantém a primeira e o reconstruído, e a última vira a data da execução', [count($h) >= 4, $h['porte_contratado']['primeira'], $h['porte_contratado']['ultima'], (int) $h['porte_contratado']['reconstruido']], [true, '2025-01-01', '2026-12-16', 1]);
checa('histórico: caso gravado com a versão das regras e um caso por raiz com achado', [Banco::valor("SELECT versao FROM caso_historico WHERE raiz = '78000001'"), $d3['casos'] >= 1], [Leitura::versao(), true]);
$M->exec("INSERT INTO caso_historico (raiz,grau,familias,padrao_desde,primeira,ultima,versao) VALUES ('78000002','padrao','preço,cadastro,rede','2026-02-27','2026-02-27','2999-01-01','x'),('78000003','padrao','preço,cadastro,rede','2026-03-05','2026-03-05','2999-01-01','x'),('78000004','pista','preço','2026-03-06','2026-03-05','2999-01-01','x')");
checa('painel: casos com padrão do mais recente para o mais antigo, só os de grau padrão', array_column(Leitura::casosComPadrao(), 'raiz'), ['78000003', '78000002']);
// Padrão vigente x encerrado (migração 070): padrao_ate NULL = vigente; preenchido = encerrado (convergiu no passado e já não vale).
checa('migração 070: caso_historico tem a coluna padrao_ate (DATE, aceita NULL)', Banco::todos("SELECT DATA_TYPE AS t, IS_NULLABLE AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'caso_historico' AND COLUMN_NAME = 'padrao_ate'"), [['t' => 'date', 'n' => 'YES']]);
$M->exec("INSERT INTO caso_historico (raiz,grau,familias,padrao_desde,padrao_ate,primeira,ultima,versao) VALUES ('78000005','padrao','preço,cadastro,rede','2014-03-01','2016-03-01','2014-03-01','2999-01-01','x'),('78000006','padrao','preço,cadastro,rede','2015-03-01','2017-03-01','2015-03-01','2999-01-01','x')");
$cp = Leitura::casosComPadrao();
checa('painel: vigentes primeiro (padrao_ate nulo, do mais recente ao mais antigo) e depois os encerrados pelo fim mais recente, com padrao_ate', [array_column($cp, 'raiz'), array_column($cp, 'padrao_ate', 'raiz')], [['78000003', '78000002', '78000006', '78000005'], ['78000003' => null, '78000002' => null, '78000006' => '2017-03-01', '78000005' => '2016-03-01']]);
checa('painel: o padrão encerrado entra em orgaoPadroes com [desde, ate] e o vigente com ate nulo', [Leitura::orgaoPadroes()['78000005'] ?? null, Leitura::orgaoPadroes()['78000002'] ?? null], [['2014-03-01', '2016-03-01'], ['2026-02-27', null]]);
$sPad = Leitura::montarSemanal([], '2016-02-29', '2016-03-06', [], ['78000005' => ['2014-03-01', '2016-03-01']]);
checa('semanal: o padrão encerrado em 01/03/2016 aparece em padroes_encerrados da semana de 29/02 a 06/03/2016', array_column($sPad['padroes_encerrados'], 'padrao_ate', 'raiz'), ['78000005' => '2016-03-01']);
$M->exec("UPDATE caso_historico SET padrao_ate = '2000-01-01' WHERE raiz = '78000001'");
Leitura::diario('2026-12-16');
checa('histórico: a execução diária sobrescreve padrao_ate com o valor do dia (o adulterado volta a NULL: o caso não é padrão encerrado)', Banco::valor("SELECT padrao_ate FROM caso_historico WHERE raiz = '78000001'"), null);
$M->exec("DELETE FROM caso_historico WHERE raiz IN ('78000005', '78000006')");
// IA redatora e contraditora (RF-MET-7): exportação com ids A1.., assinatura do JSON; relatório semanal com contagem, tokens e amostra de 3 sorteada pela semana.
$ex = Leitura::exportarIA('78000001');
checa('IA: a exportação traz os achados do caso com ids A1.., sem o id real, e a assinatura é o sha1 do JSON', [count($ex['achados']) >= 4, $ex['achados'][0]['id'], isset($ex['achados'][0]['achado']), $ex['assinatura'] === sha1(json_encode($ex['achados'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $ex['grau']], [true, 'A1', false, true, Leitura::caso('78000001')['grau']]);
checa('IA: raridade no formato "N de M fornecedores (X%)" e roteiro (explicação, documento, onde)', [preg_match('/^\d+ de [\d.]+ fornecedores \(\d+,\d{2}%\)$/', $ex['achados'][0]['raridade']), $ex['achados'][0]['documento'] !== '', $ex['achados'][0]['onde'] !== ''], [1, true, true]);
checa('IA: achados iguais dão a mesma assinatura e achado alterado dá outra', [Leitura::paraIA(Leitura::caso('78000001'))['assinatura'] === $ex['assinatura'], Leitura::paraIA(['achados' => array_map(static fn ($a) => ['fato' => $a['fato'] . ' x'] + $a, Leitura::caso('78000001')['achados'])])['assinatura'] !== $ex['assinatura']], [true, true]);
$socio = ['id' => 'socio_sancionado', 'familia' => 'rede', 'grau' => 'pista', 'titulo' => 't', 'fato' => 'FULANO DE TAL (Sócio-Administrador): Inidoneidade (CGU CEIS, X)', 'raridade' => [1, 100, 1.0], 'roteiro' => ['e', 'd', 'o']];
checa('IA: o fato do sócio sancionado perde o nome da pessoa física', [str_contains(json_encode(Leitura::paraIA(['achados' => [$socio]])['achados']), 'FULANO'), Leitura::paraIA(['achados' => [$socio]])['achados'][0]['fato']], [false, 'Sócio pessoa física (Sócio-Administrador): Inidoneidade (CGU CEIS, X)']);
$M->exec("DELETE FROM ia_leitura WHERE raiz LIKE '7800%'");
$M->exec("INSERT INTO ia_leitura (raiz,papel,versao_regras,assinatura,modelo,versao_prompt,gerado,status,conteudo,tokens_in,tokens_out) VALUES"
    . " ('78000001','redatora','v','" . $ex['assinatura'] . "','m','red-2','2026-12-14 05:00:00','ok','{\"frases\":[{\"texto\":\"Frase.\",\"achados\":[\"A1\"]}]}',1000,200),"
    . " ('78000001','contraditora','v','" . $ex['assinatura'] . "','m','con-1','2026-12-14 05:01:00','ok','{\"explicacoes\":[]}',500,100),"
    . " ('78000002','redatora','v','x','m','red-2','2026-12-14 05:02:00','ok','{\"frases\":[{\"texto\":\"Outra.\",\"achados\":[\"A1\"]}]}',1000,200),"
    . " ('78000003','redatora','v','x','m','red-2','2026-12-14 05:03:00','travado',NULL,1000,200),"
    . " ('78000004','redatora','v','x','m','red-2','2026-12-01 05:03:00','ok','{\"frases\":[]}',1000,200),"
    . " ('78000005','redatora','v','x','m','red-2','2026-12-14 05:04:00','ok','{\"frases\":[{\"texto\":\"Mais uma.\",\"achados\":[\"A1\"]}]}',1000,200)");
$ria = Leitura::relatorioIA('2026-W50', '2026-12-07');
$statusIA = array_column($ria['contagem'], 'n', 'papel');
checa('IA: relatório semanal conta por papel e status e soma os tokens desde o início da semana', [$ria['disponivel'], $ria['gerados_desde'], $ria['tokens_in'], $ria['tokens_out'], $ria['publicados_desde'], count($ria['contagem'])], [true, 5, 4500, 900, 3, 3]);
checa('IA: a amostra tem até 3 resumos publicados da semana, é a mesma para a mesma semana e traz o achado citado quando a assinatura bate', [count($ria['amostra_para_revisao']), Leitura::relatorioIA('2026-W50', '2026-12-07')['amostra_para_revisao'] === $ria['amostra_para_revisao'],
    array_column($ria['amostra_para_revisao'], 'achados_conferiveis', 'raiz')['78000001'] ?? null, array_column($ria['amostra_para_revisao'], 'raiz') === array_unique(array_column($ria['amostra_para_revisao'], 'raiz'))], [3, true, true, true]);
$M->exec("DELETE FROM ia_leitura WHERE raiz LIKE '7800%'");
$M->exec("DELETE FROM caso_historico WHERE raiz LIKE '7800%'"); $M->exec("DELETE FROM achado_historico WHERE raiz LIKE '7800%'");
$M->exec("DELETE FROM pncp_contrato WHERE numero_controle = 'lm-1'"); $M->exec("DELETE FROM siga_item WHERE contratacao = 'LM1'"); $M->exec("DELETE FROM empresa_socio WHERE raiz = '78000001'");
$M->exec("DELETE FROM atos WHERE id = 'lm-ato'"); $M->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7800%'"); $M->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7800%'");
Leitura::base(true);
// Leitura por órgão (RF-ORG-1 a RF-ORG-5, metodo.md seção 8): unidades ZT01 a ZT12 (fornecedores 7900xxxx). ZT01 tem os quatro sinais extremos (concentração, contratação direta com série
// de inexigibilidade, fornecedores em padrão e curso e capacitação atípico) e um ente público como fornecedor de R$ 50 milhões, que não entra na conta; ZT02 só tem concentração alta;
// ZT03 a ZT12 são comuns (cinco fornecedores de R$ 2,2 milhões cada, em pregão), com um pouco de dispensa em ZT03 e dois fornecedores em padrão em ZT04.
$ZN = 0;
$zt = static function (string $unid, string $raiz, string $data, float $valor, string $tipo, string $obj) use ($M, &$ZN): void {
    $M->prepare("INSERT INTO siga_contrato (codigo,contratacao,processo_digitos,unidade,fornecedor,nome_normalizado,cnpj,status,data_contratacao,valor_total,tipo_aquisicao,objeto) VALUES (?,?,?,?,?,?,?,'Ativo',?,?,?,?)")
        ->execute([99000 + ++$ZN, 'ZT' . $ZN, '93' . str_pad((string)$ZN, 6, '0', STR_PAD_LEFT), $unid . ' - Unidade de teste ' . $unid, 'FORNECEDOR ' . $raiz, 'fornecedor ' . $raiz, $raiz . '000100', $data, $valor, $tipo, $obj]);
};
foreach (array_merge(range(1, 5), range(11, 12), range(21, 25), range(31, 32), [90]) as $i) {
    $r = '79' . str_pad((string)$i, 6, '0', STR_PAD_LEFT);
    $M->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social,porte,capital_social) VALUES (?,'2010-01-01','Ativa','RJ','2026-10',?,?,'05',10000)")->execute([$r, $i === 90 ? '1015' : '2062', 'ORGAO TESTE ' . $i]);
}
// 16/12/2026: fundação privada (3069) entra na leitura por órgão; Sistema S (3077) não. Unidade ZX01, fora das contas das ZT.
foreach (['79000013' => '3069', '79000014' => '3077', '79000015' => '3069'] as $r => $n) { $M->prepare("INSERT INTO empresa_receita (raiz,abertura,situacao,uf,edicao,natureza,razao_social,porte,capital_social) VALUES (?,'2010-01-01','Ativa','RJ','2026-10',?,?,'05',0)")->execute([$r, $n, 'ORGAO TESTE ' . $r]); }
$curso = 'Curso de capacitação de servidores';
$zt('ZX01', '79000013', '2026-02-10', 300000, 'Inexigibilidade', 'Evento'); $zt('ZX01', '79000014', '2026-02-10', 300000, 'Inexigibilidade', 'Curso');
$zt('ZY01', '79000015', '2026-02-10', 12000000, 'Pregão', 'Material de consumo');
$zt('ZT01', '79000001', '2026-02-10', 4000000, 'Dispensa - Especial', $curso);
foreach (['2026-02-10', '2026-02-20', '2026-03-01'] as $d) { $zt('ZT01', '79000002', $d, 1000000, 'Inexigibilidade', $curso); }
$zt('ZT01', '79000003', '2026-02-12', 2000000, 'Dispensa - Especial', $curso);
$zt('ZT01', '79000004', '2026-02-15', 1500000, 'Inexigibilidade', 'Serviço técnico especializado');
$zt('ZT01', '79000005', '2026-02-16', 500000, 'Pregão', 'Serviço técnico especializado');
$zt('ZT01', '79000090', '2026-02-16', 50000000, 'Pregão', 'Serviço público');
$zt('ZT02', '79000011', '2026-03-05', 6000000, 'Pregão', 'Material de consumo'); $zt('ZT02', '79000012', '2026-03-05', 5000000, 'Pregão', 'Material de consumo');
for ($u = 3; $u <= 12; $u++) {
    $un = 'ZT' . str_pad((string)$u, 2, '0', STR_PAD_LEFT);
    foreach ($u === 4 ? [31, 32, 21, 22, 23] : range(21, 25) as $k) { $zt($un, '79' . str_pad((string)$k, 6, '0', STR_PAD_LEFT), '2026-03-05', 2200000, $u === 3 && $k === 21 ? 'Dispensa - Especial' : 'Pregão', 'Material de consumo'); }
}
$M->exec("DELETE FROM orgao_historico"); $M->exec("DELETE FROM caso_historico WHERE raiz LIKE '7900%'");
$M->exec("INSERT INTO caso_historico (raiz,grau,familias,padrao_desde,primeira,ultima,versao) VALUES ('79000001','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2026-12-15','x'),('79000003','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2026-12-15','x'),"
    . "('79000031','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2026-12-15','x'),('79000032','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2026-12-15','x'),"
    . "('79000015','padrao','preço,cadastro,rede','2026-01-01','2026-01-01','2026-12-15','x')");   // 79000015: fundação (3069) em padrão, agora possível pela leitura por empresa
$of = Leitura::orgaoFonte(true);
$ofZ = array_values(array_filter($of['linhas'], static fn ($l) => str_starts_with((string)$l[0], 'ZT')));
checa('órgão: a fonte lê a sigla antes do " - " e deixa de fora o ente público (natureza 1015), com o nome por extenso', [count(array_filter($ofZ, static fn ($l) => $l[1] === '79000090')), count($ofZ), $of['nomes']['ZT01'] ?? null], [0, 59, 'Unidade de teste ZT01']);
checa('órgão: fundação privada (3069) entra na fonte; Sistema S (3077) fica fora; raizesPrivadas() sem o parâmetro segue só com 2xxx e a leitura por empresa (fontes) inclui a fundação',
    [count(array_filter($of['linhas'], static fn ($l) => $l[1] === '79000013')), count(array_filter($of['linhas'], static fn ($l) => $l[1] === '79000014')), isset(Leitura::raizesPrivadas()['79000013']), isset(Leitura::fontes()['universo']['79000013']), isset(Leitura::fontes()['universo']['79000014'])], [1, 0, false, true, false]);
$pz = Leitura::orgaoPadroes();
$evX1 = Leitura::orgaoAvaliar(array_values(array_filter($of['linhas'], static fn ($l) => str_starts_with((string)$l[0], 'ZY'))), $pz, '2026-12-15');
checa('órgão: o fornecedor 3xxx em padrão (fundação 79000015) entra no sinal "fornecedores" da unidade ZY01: 1 fornecedor e 100% do valor', [$evX1['unidades']['ZY01']['n_forn_padrao'], $evX1['unidades']['ZY01']['forn_padrao'], in_array('org_fornecedores', array_column($evX1['unidades']['ZY01']['achados'], 'id'), true)], [1, [['79000015', 12000000.0]], true]);
$ev = Leitura::orgaoAvaliar($ofZ, $pz, '2026-12-15', $of['nomes']);
$z1 = $ev['unidades']['ZT01']; $z2 = $ev['unidades']['ZT02'];
sort($z1['familias']);
checa('órgão: universo de 12 unidades; o ente público de R$ 50 milhões não entra no total de ZT01 (R$ 11 milhões) nem entre os maiores', [$ev['universo'], $z1['total'], in_array('79000090', array_column($z1['maiores'], 0), true)], [12, 11000000.0, false]);
checa('órgão: ZT01 (os quatro sinais extremos) vira padrão com as quatro famílias', [$z1['grau'], $z1['familias']], ['padrao', ['concentração', 'finalidade', 'fornecedores', 'modalidade']]);
checa('órgão: ZT02, com concentração alta e comum nos outros sinais, não vira padrão (uma família)', [$z2['grau'], $z2['familias']], ['pista', ['concentração']]);
checa('órgão: unidades comuns sem pista e a raridade "N de M unidades" (concentração em 2 de 12)', [$ev['unidades']['ZT05']['grau'], $ev['unidades']['ZT05']['familias'], array_column($z1['achados'], 'raridade', 'id')['org_concentracao']], ['anotacao', [], [2, 12, 16.67]]);
$cz = $ev['cortes'];
$zt('ZT13', '79000011', '2026-03-05', 11000000, 'Pregão', 'Material de consumo');
$ofX = array_values(array_filter(Leitura::orgaoFonte(true)['linhas'], static fn ($l) => str_starts_with((string)$l[0], 'ZT')));
$ev2 = Leitura::orgaoAvaliar($ofX, $pz, '2026-12-15');
checa('órgão: o corte dos 10% é recalculado com os dados (uma unidade nova com 100% de concentração sobe o corte e tira a pista de ZT01)', [$ev2['universo'], $ev2['cortes']['concentracao'] > $cz['concentracao'], in_array('concentração', $ev2['unidades']['ZT01']['familias'], true), $ev2['unidades']['ZT01']['grau']], [13, true, false, 'padrao']);
$M->exec("DELETE FROM siga_contrato WHERE unidade LIKE 'ZT13 %'");
// Histórico: a reconstrução avalia o fim de cada trimestre (os contratos são de fevereiro e março de 2026, os padrões de empresa valem desde janeiro); o diário mantém a primeira e o padrão desde.
$r0 = Leitura::orgaoReconstruir('2026-12-15');
$h = Banco::um("SELECT * FROM orgao_historico WHERE sigla = 'ZT01'");
checa('órgão: a reconstrução grava ZT01 em padrão desde o primeiro fim de trimestre com os contratos (31/03/2026), marcada como reconstruída, com os cortes em JSON',
    [$h['grau'], $h['padrao_desde'], (int)$h['reconstruido'], $h['primeira'], json_decode((string)$h['cortes'], true)['universo'] >= 12, $h['versao_regras'] === Leitura::versao(), $r0['trimestres']], ['padrao', '2026-03-31', 1, '2026-03-31', true, true, 23]);
$M->exec("UPDATE orgao_historico SET primeira = '2000-01-01' WHERE sigla = 'ZT01'");
Leitura::orgaoReconstruir('2026-12-15', true);
checa('órgão: --refazer apaga as linhas reconstruídas e as regrava (a data adulterada volta)', Banco::valor("SELECT primeira FROM orgao_historico WHERE sigla = 'ZT01'"), '2026-03-31');
$M->exec("UPDATE orgao_historico SET padrao_desde = '2026-03-31' WHERE sigla = 'ZT02'");
$d1 = Leitura::orgaoDiario('2026-12-16');
$h = Banco::um("SELECT * FROM orgao_historico WHERE sigla = 'ZT01'");
$fd = json_decode((string)$h['familias_desde'], true);
checa('órgão: o diário mantém o padrão desde e a primeira família, a última vira a data da execução e o universo vem na medida', [$h['padrao_desde'], $h['ultima'], $fd['finalidade'], $d1['universo'] >= 12, $d1['padroes'] >= 1], ['2026-03-31', '2026-12-16', '2026-03-31', true, true]);
$cs = Leitura::orgaoCaso('ZT01');
checa('órgão: o caso traz a leitura de hoje e a data do padrão do histórico; unidade fora do universo não tem caso', [$cs['grau'], $cs['padrao_desde'], $cs['sigla'], Leitura::orgaoCaso('ZT99'), Leitura::orgaoPorChave('zt01')['sigla']], ['padrao', '2026-03-31', 'ZT01', null, 'ZT01']);
checa('órgão: a lista de alertas traz ZT01 em padrão vigente com o nome; ZT02 (uma família hoje, já foi padrão na reconstrução) vem como "foi padrão" (vigente = false), depois dos vigentes', [array_column(Leitura::orgaosComPadrao(), 'vigente', 'sigla')['ZT01'] ?? null, array_column(Leitura::orgaosComPadrao(), 'vigente', 'sigla')['ZT02'] ?? null, array_column(Leitura::orgaosComPadrao(), 'nome', 'sigla')['ZT01'] ?? null, array_search('ZT01', array_column(Leitura::orgaosComPadrao(), 'sigla')) < array_search('ZT02', array_column(Leitura::orgaosComPadrao(), 'sigla'))], [true, false, 'Unidade de teste ZT01', true]);
$linhasOrg = array_map(static fn ($x) => ['familias_desde' => json_decode((string)$x['familias_desde'], true), 'cortes' => json_decode((string)$x['cortes'], true)] + $x,
    Banco::todos('SELECT sigla, nome, grau, familias, padrao_desde, familias_desde, cortes FROM orgao_historico WHERE ultima = (SELECT MAX(ultima) FROM orgao_historico)'));
$sOrg = Leitura::montarSemanalOrgaos($linhasOrg, '2026-03-30', '2026-04-05');
checa('órgão: o semanal de 30/03 a 05/04/2026 lista ZT01 como padrão novo e traz a medida (universo e cortes)', [in_array('ZT01', array_column($sOrg['padroes_novos'], 'sigla'), true), $sOrg['medida']['universo'] >= 12, isset($sOrg['medida']['cortes']['concentracao'])], [true, true, true]);
$M->exec("DELETE FROM orgao_historico"); $M->exec("DELETE FROM caso_historico WHERE raiz LIKE '7900%'");
$M->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7900%'"); $M->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7900%'");
Leitura::orgaoFonte(true); Leitura::orgaoBase(true);
// As fixtures das calibragens (ids 'cb-*', raízes 7200xxxx) saem do banco, que provar_painel_http.php e provar_contratacoes_http.php reaproveitam:
// os contratos delas ficam na Saúde (atoPasta) e tiravam a pasta da "amostra pequena" do painel (achado em 27/11/2026).
foreach (['contratacao_empresa', 'contratacao_instrumento', 'ato_corpo'] as $tb) { Banco::pdo()->exec("DELETE FROM $tb WHERE ato_id LIKE 'cb-%'"); }
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'cb-%'");
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7200%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7200%'");
// A9 (17/12/2026): ata de registro de preço com três fornecedores no mesmo número e processo: um item por raiz, chave qualificada '#raiz', nada se perde no contexto.
$procAta = 'SEI-745000/000001/2026';
foreach ([['a', 'EMPRESA A ATA', '74500001000100'], ['b', 'EMPRESA B ATA', '74500002000100'], ['c', 'EMPRESA C ATA', '74500003000100']] as [$k, $nomeAta, $cnpjAta]) {
    atoPasta('ata9-' . $k, '2026-05-10'); instr('ata9-' . $k, 'ATA9/2026', $procAta, '2026-05-10', '2026-05-10', '2027-05-10', 'Ata de Registro de Preços nº ATA9/2026');
    empresa('ata9-' . $k, 'instrumento', $nomeAta, strtolower($nomeAta), $cnpjAta);
}
sigaContrato(9501, $procAta, '74500001000100', 100000, 0, 'Dispensa - Especial', 'S');   // A: emergencial (fila)
sigaContrato(9502, $procAta, '74500002000100', 5000000, 0, 'Pregão Eletrônico', 'N');    // B: só valor (contexto)
sigaContrato(9503, $procAta, '74500003000100', 5000000, 0, 'Pregão Eletrônico', 'N');    // C: só valor (contexto)
$ra = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$todosAta = array_filter(array_merge($ra['itens'], array_values($ra['contexto'])), static fn($i) => ($i['numero'] ?? '') === 'ATA9/2026');
$qa = static fn(string $raiz): string => Empresas::chaveContratoPainel($todosAta ? reset($todosAta)['chave_contrato'] : '', $raiz);
checa('A9: a ata de 3 fornecedores gera 3 itens (1 na fila, 2 no contexto), com a mesma chave_contrato e chaves qualificadas distintas',
    [count($todosAta), count(array_unique(array_column($todosAta, 'chave'))), count(array_unique(array_column($todosAta, 'chave_contrato'))),
     isset($ra['contexto'][$qa('74500002')]), isset($ra['contexto'][$qa('74500003')]), count(array_filter($ra['itens'], static fn($i) => $i['chave'] === $qa('74500001')))],
    [3, 3, 1, true, true, 1]);
checa('A9: a chave termina em #raiz e as funções de chave se completam (base, raiz; chave antiga sem #; corte em 191)',
    [str_ends_with($qa('74500001'), '#74500001'), Empresas::chaveBaseContrato($qa('74500001')) === reset($todosAta)['chave_contrato'], Empresas::raizDaChaveContrato($qa('74500001')),
     Empresas::raizDaChaveContrato('a|b|ata|1/2025'), Empresas::chaveBaseContrato('a|b|ata|1/2025'), strlen(Empresas::chaveContratoPainel(str_repeat('x', 300), '12345678')), substr(Empresas::chaveContratoPainel(str_repeat('x', 300), '12345678'), -9)],
    [true, true, '74500001', null, 'a|b|ata|1/2025', 191, '#12345678']);
// A revisão de um fornecedor não vale para os outros da mesma ata: B marca o valor médio como falso positivo; C e A seguem iguais.
Empresas::marcarFalsoPositivo('contrato', $qa('74500002'), 'valor_medio', $motivoOk, 'ana');
$rb = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$todosB = array_column(array_merge($rb['itens'], array_values($rb['contexto'])), null, 'chave');
checa('A9: o falso positivo de B (chave qualificada) aparece só em B; C continua no contexto com o fator e A não ganha descarte',
    [array_keys($todosB[$qa('74500002')]['descartados']), isset($rb['contexto'][$qa('74500002')]), array_keys($todosB[$qa('74500003')]['fatores']), isset($rb['contexto'][$qa('74500003')]),
     $todosB[$qa('74500001')]['descartados'], count(array_filter(array_merge($rb['itens'], array_values($rb['contexto'])), static fn($i) => ($i['numero'] ?? '') === 'ATA9/2026'))],
    [['valor_medio'], false, ['valor_medio'], true, [], 3]);
$hA = Empresas::historicoContrato($qa('74500001'));
checa('A9: o histórico do fornecedor A traz só o instrumento dele (3 instrumentos da ata, de raízes diferentes); a chave antiga traz os 3', [count($hA), count(Empresas::historicoContrato(reset($todosAta)['chave_contrato']))], [1, 3]);
Banco::pdo()->exec("DELETE FROM risco_revisao WHERE chave LIKE '%#7450000%'");
foreach (['contratacao_empresa', 'contratacao_instrumento', 'ato_corpo'] as $tb) { Banco::pdo()->exec("DELETE FROM $tb WHERE ato_id LIKE 'ata9-%'"); }
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'ata9-%'");
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7450000%'");
// Migrador das chaves gravadas (tools/migrar_chave_contrato.php): única, ambígua (a ficha antiga abria o primeiro da fila), órfã, chave longa para o feedback; plano não grava; idempotente.
require_once RAIZ . '/tools/migrar_chave_contrato.php';
$it = static fn(string $base, string $raiz): array => ['chave' => Empresas::chaveContratoPainel($base, $raiz), 'chave_contrato' => $base, 'raiz' => $raiz];
$cacheMig = ['itens' => [$it('o|p|ata|1/2026', '74500011'), $it('o|p|ata|2/2026', '74500021'), $it('o|p|ata|2/2026', '74500022')],
    'contexto' => [$it('o|p|ata|3/2026', '74500031'), $it('o|p|ata|3/2026', '74500032')]];
$longa = str_repeat('l', 105) . '|p|ata|4/2026';   // base de 118: com '#74500041' passa de 120 (cabe em risco_revisao, não em caminho_feedback)
$cacheMig['itens'][] = $it($longa, '74500041');
$insRev = Banco::pdo()->prepare("INSERT INTO risco_revisao (alvo, chave, fator, motivo, autor, criado) VALUES ('contrato', ?, 'valor_medio', 'Motivo fictício de teste da migração.', 'ana', NOW())");
foreach (['o|p|ata|1/2026', 'o|p|ata|2/2026', 'o|p|ata|3/2026', 'o|p|ata|9/2026', $longa, Empresas::chaveContratoPainel('o|p|ata|1/2026', '74500011')] as $kk) { $insRev->execute([$kk]); }
$insFb = Banco::pdo()->prepare("INSERT INTO caminho_feedback (caminho, alvo, chave, resposta, acesso_id, criado) VALUES ('teste-mig', 'contrato', ?, 'ajudou', 9, NOW())");
foreach (['o|p|ata|2/2026', $longa] as $kk) { $insFb->execute([$kk]); }
$chavesMig = static fn(string $t): array => array_column(Banco::todos("SELECT chave FROM $t WHERE alvo = 'contrato' AND " . ($t === 'caminho_feedback' ? "caminho = 'teste-mig'" : "fator = 'valor_medio'") . ' ORDER BY id'), 'chave');
$antes = $chavesMig('risco_revisao');
$plano = migrar_chave_contrato($cacheMig, false);
checa('migrador: o plano conta 2 únicas (ata 1 e a chave longa na revisão), 3 ambíguas (revisão da ata 2, da ata 3 e feedback da ata 2), 1 órfã e 1 chave longa para o feedback, e não grava',
    [count($plano['unicas']), count($plano['ambiguas']), count($plano['orfas']), array_column($plano['longas'], 'tabela'), $plano['gravadas'], $chavesMig('risco_revisao') === $antes], [2, 3, 1, ['caminho_feedback'], 0, true]);
$ap = migrar_chave_contrato($cacheMig, true);
checa('migrador --aplicar: única vira base#raiz; ambígua vai para o primeiro da fila (74500021) e, sem fila, para o último do contexto (74500032); órfã e a já qualificada ficam; chave longa migra na revisão e fica no feedback',
    [$chavesMig('risco_revisao'), $chavesMig('caminho_feedback'), $ap['gravadas']],
    [['o|p|ata|1/2026#74500011', 'o|p|ata|2/2026#74500021', 'o|p|ata|3/2026#74500032', 'o|p|ata|9/2026', $longa . '#74500041', 'o|p|ata|1/2026#74500011'], ['o|p|ata|2/2026#74500021', $longa], 5]);
$ap2 = migrar_chave_contrato($cacheMig, true);
checa('migrador: idempotente (segunda execução não grava nada; sobram a órfã e a chave longa do feedback)', [$ap2['gravadas'], count($ap2['orfas']), count($ap2['longas']), count($ap2['unicas']) + count($ap2['ambiguas'])], [0, 1, 1, 0]);
Banco::pdo()->exec("DELETE FROM risco_revisao WHERE chave LIKE 'o|p|ata|%' OR chave LIKE 'lll%'");
Banco::pdo()->exec("DELETE FROM caminho_feedback WHERE caminho = 'teste-mig'");
Banco::pdo()->commit();
exit($falhas ? 1 : 0);
