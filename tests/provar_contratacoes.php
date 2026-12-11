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
    [['recem_aberta', 'servidor_mesmo', 'cnpj_divergente'], 42]);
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
$rc = Empresas::riscosContratos(Empresas::riscos(), $hoje);
$porNumero = [];
foreach ($rc['itens'] as $i) { $porNumero[$i['numero']] = $i; }
$fat = static fn(string $n): array => array_keys($porNumero[$n]['fatores'] ?? []);
checa('conferência: aditivo 3 dias depois, pago acima com aditivo e suspensão antiga sem fim não pontuam',
    [in_array('aditivo_apos_fim', $fat('CF1/2025'), true), in_array('pago_acima', $fat('PA1/2024'), true), isset($porNumero['ZZ1/2026'])], [false, false, false]);
checa('contrato: assinado dentro do impedimento do SIGA, empresa de risco alto e valor do SIGA', [$fat('R1/2025'), $porNumero['R1/2025']['pontos'], $porNumero['R1/2025']['nivel'], $porNumero['R1/2025']['siga']],
    [['sancionada_na_assinatura', 'empresa_alto', 'valor_alto'], 60, 'alto', 9003]);
checa('contrato: o detalhe da sanção traz tipo, fonte, órgão, período e a data da assinatura', $porNumero['R1/2025']['fatores']['sancionada_na_assinatura'],
    'Impedimento (Estado (SIGA), SES - SAÚDE), de 01/05/2025 a 31/12/2099; contrato assinado em 01/06/2025');
checa('contrato: aditivo assinado depois do fim da vigência anterior', [$fat('AD1/2025'), $porNumero['AD1/2025']['fatores']['aditivo_apos_fim'] ?? null],
    [['empresa_medio', 'aditivo_apos_fim'], '1º Termo Aditivo ao Contrato nº AD1/2025: assinado em 05/03/2026, depois do fim da vigência anterior, em 31/12/2025']);
checa('contrato: emergencial (qualquer um do processo), pago acima de 125% do maior valor, e a raiz de outra empresa não casa',
    [$fat('EM1/2026'), $porNumero['EM1/2026']['siga'], $porNumero['EM1/2026']['pontos']], [['empresa_medio', 'emergencial', 'pago_acima'], 9001, 40]);
checa('contrato: atraso de publicação de 10 dias sem assinatura não é aditivo após o fim; de 46 dias é', [$fat('AT1/2025'), $fat('AT2/2025')],
    [['empresa_medio'], ['empresa_medio', 'aditivo_apos_fim']]);
checa('contrato: inexigibilidade é contratação direta; "Pequenas Compras" não', [$fat('DI1/2026'), $fat('PC1/2026')], [['empresa_medio', 'contratacao_direta'], ['empresa_medio']]);
checa('contrato: vigência de mais de 60 meses, cinco aditivos e rescisão publicada (rescisão não é aditivo após o fim)', $fat('LG1/2019'),
    ['empresa_medio', 'vigencia_longa', 'muitos_aditivos', 'rescindido']);
checa('contrato: fila por pontos e depois pela publicação mais recente', [array_column($rc['itens'], 'numero')[0], array_slice(array_column($rc['itens'], 'pontos'), 0, 2) === [60, 50]],
    ['R1/2025', true]);
$ordenada = true;
for ($i = 1; $i < count($rc['itens']); $i++) {
    $a = $rc['itens'][$i - 1]; $b = $rc['itens'][$i];
    $ordenada = $ordenada && [$b['pontos'], $b['ultima']] <= [$a['pontos'], $a['ultima']];
}
checa('contrato: ordem da fila inteira', $ordenada, true);
$raizes = array_unique(array_column($rc['itens'], 'raiz')); sort($raizes);
checa('contrato: só entra quem tem CNPJ (BETA e DELTA não têm)', $raizes, ['29962016', '39726824']);
checa('contrato: resumo por nível e por fator', [array_sum($rc['por_nivel']) === count($rc['itens']), $rc['por_fator']['aditivo_apos_fim'], $rc['por_fator']['sancionada_na_assinatura'], $rc['total'] > count($rc['itens'])],
    [true, 2, 2, true]);   // sancionada: R1/2025 e o contrato 9/2026 de GAMA, sem assinatura (vale a 1ª publicação)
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
    Empresas::pontuarContrato(array_fill_keys(array_keys(Empresas::PESOS_CONTRATO), 'x'))], [20, 15, 10, 16, 100]);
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
function fxSiga(string $raiz, string $unidade, string $data, float $v, ?string $tipo, ?string $regime, ?string $emerg = 'N', string $status = 'Ativo', string $objeto = 'objeto fictício'): void {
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
$fi = array_column(Empresas::riscos()['itens'], null, 'raiz');
$tem = static fn(int $n, string $fator): ?string => $fi[(string)$fx[$n]]['fatores'][$fator] ?? null;
checa('fracionamento: 8.666 em 2017, 14.133 em 2026 (sem acento e sem caixa; 2º grupo), sem regime antes e depois de 19/07/2018',
    [$tem(1, 'fracionamento'), $tem(3, 'fracionamento'), $tem(9, 'fracionamento'), $tem(10, 'fracionamento'), $fi[(string)$fx[1]]['pontos']],
    ['3 dispensas na UNID A em 2017, somando R$ 21.000,00 (limite de compras e serviços de R$ 8.000,00 por contratação, Lei 8.666/1993)',
     '3 dispensas na UNID A em 2026, somando R$ 90.000,00 (limite de compras e serviços de R$ 65.492,11 por contratação, Lei 14.133/2021) e mais 1',
     '3 dispensas na UNID A em 2018, somando R$ 9.000,00 (limite de compras e serviços de R$ 8.000,00 por contratação, Lei 8.666/1993)',
     '3 dispensas na UNID A em 2018, somando R$ 21.000,00 (limite de compras e serviços de R$ 17.600,00 por contratação, Lei 8.666/1993)', 20]);
checa('fracionamento: não pontua abaixo do limite, com emergencial, cancelada, Dispensa - Especial, estatal, acima do limite cada uma',
    array_map(fn($n) => $tem($n, 'fracionamento'), [2, 4, 5, 6, 7, 8, 11]), array_fill(0, 7, null));
checa('fracionamento de obras: 14.133 (150 mil > 130.984,20) e 8.666 (36 mil > 33 mil) pontuam; 120 mil, obra + 2 compras e 8.666 antes de 19/07/2018 não',
    [$tem(12, 'fracionamento'), $tem(13, 'fracionamento'), $tem(14, 'fracionamento'), $tem(15, 'fracionamento'), $tem(16, 'fracionamento')],
    ['3 dispensas na UNID A em 2026, somando R$ 150.000,00 (limite de obras de R$ 130.984,20 por contratação, Lei 14.133/2021)', null, null,
     '3 dispensas na UNID A em 2018, somando R$ 36.000,00 (limite de obras de R$ 33.000,00 por contratação, Lei 8.666/1993)', null]);
checa('limiteDispensa: obras e compras, 14.133 por ano e 8.666 antes e depois de 19/07/2018', [Empresas::limiteDispensa(true, '2022-12-31', true), Empresas::limiteDispensa(true, '2023-06-01', true),
    Empresas::limiteDispensa(true, '2024-06-01', true), Empresas::limiteDispensa(true, '2025-06-01', true), Empresas::limiteDispensa(true, '2027-01-01', true),
    Empresas::limiteDispensa(false, '2018-07-18', true), Empresas::limiteDispensa(false, '2018-07-19', true), Empresas::limiteDispensa(true, '2026-01-01', false), Empresas::limiteDispensa(false, '2018-07-19', false)],
    [100000.00, 114416.65, 119812.02, 125451.15, 130984.20, 15000.00, 33000.00, 65492.11, 17600.00]);
checa('concentração: 60% da UNID C pontua; 2 fornecedores, fatia menor e inexigibilidade não',
    [$tem(20, 'concentracao'), $tem(21, 'concentracao'), $tem(22, 'concentracao'), $tem(23, 'concentracao'), $tem(24, 'concentracao'), $tem(25, 'concentracao')],
    ['60% de R$ 10.000.000,00 na UNID C em 2026', null, null, null, null, null]);
checa('escalada: 10 meses pontua; 30 meses, outra unidade, cancelada e abaixo de R$ 1 milhão não',
    [$tem(30, 'escalada'), $tem(31, 'escalada'), $tem(32, 'escalada'), $tem(33, 'escalada'), $tem(34, 'escalada'), $tem(35, 'escalada')],
    ['R$ 50.000,00 em 10/01/2025, depois R$ 1.500.000,00 em 10/11/2025, na UNID E', null, null, null, null, null]);
checa('os três fatores novos somam com os outros grupos e valem 20, 10 e 10', [Empresas::PESOS['fracionamento'][0], Empresas::PESOS['concentracao'][0], Empresas::PESOS['escalada'][0],
    Empresas::pontuar(['fracionamento' => 'x', 'concentracao' => 'x', 'escalada' => 'x', 'valor_alto' => 'x', 'valor_medio' => 'x'])], [20, 10, 10, 50]);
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
sigaContrato(9200, 'SEI-777/000001/2026', '71111111000111', 12000000, 0, 'Dispensa de Licitação', 'S');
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
    [2, 4, 2, 1, 2, 3]);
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
$semNumero = array_values(array_filter($rcA3['itens'], static fn($i) => ($i['numero'] ?? '') === ''));
checa('A3: o aditivo sem número junta ao principal (aditivo_apos_fim e 2 instrumentos); em processo com 2 contratos numerados não junta',
    [isset($a3['A3C/2025']['fatores']['aditivo_apos_fim']), $a3['A3C/2025']['instrumentos'], isset($a3['A3D/2025']['fatores']['aditivo_apos_fim']), isset($a3['A3E/2025']['fatores']['aditivo_apos_fim']), $rcA3['aditivos_juntados']],
    [true, 2, false, false, 1]);
checa('A3: continuam à parte o aditivo ambíguo e a ata sem número', array_column($semNumero, 'processo'), ['SEI-260001/003002/2025', 'SEI-260001/003001/2025']);
checa('A3: juntarAditivosSemNumero não junta sem processo', Empresas::juntarAditivosSemNumero([['processo' => '', 'numero' => null, 'tipo' => 'contrato', 'instrumento' => 'Termo Aditivo', 'entidade_sistema' => 'x']])[1], 0);
Banco::pdo()->exec("DELETE FROM atos WHERE id IN ('a3p','a3a','a3q','a3r','a3b','a3c')");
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
checa('prazo_curto: 5 dias úteis casa por processo e pontua (15 + empresa média 10); vale a compra de menor prazo', [in_array('prazo_curto', $fatPz('PZ5/2026'), true), $pz['PZ5/2026']['pontos'], $pz['PZ5/2026']['fatores']['prazo_curto'] ?? null],
    [true, 25, '5 dias úteis entre a divulgação (04/05/2026) e o fim das propostas (11/05/2026); mínimo legal de 8 (Lei 14.133, art. 55, I, a). PNCP 42498600000171-1-000005/2026; objeto compatível: área obras']);
checa('prazo_curto: 7 dias úteis marca (divulgação = a publicação, sem abertura); 8 dias úteis não', [in_array('prazo_curto', $fatPz('PZ7/2026'), true), in_array('prazo_curto', $fatPz('PZ8/2026'), true)], [true, false]);
checa('prazo_curto: compra cancelada, encerramento antes da divulgação e compra sem encerramento não marcam', [in_array('prazo_curto', $fatPz('PZC/2026'), true), in_array('prazo_curto', $fatPz('PZI/2026'), true), in_array('prazo_curto', $fatPz('PZS/2026'), true)], [false, false, false]);
checa('prazo_curto: compra sem contrato no Diário não muda nada (só PZ5 e PZ7 pontuam; o resto da fila fica igual)', [$rcPz['por_fator']['prazo_curto'] ?? 0, $rcPz['total'] - $rcAntes['total'], count($rcPz['itens']) - count($rcAntes['itens'])], [3, 10, 10]);
checa('prazo_curto A6: objeto de outra área (medicamento x obra) não marca; genérico com valor homologado compatível marca; incompatível ou sem valor não',
    [in_array('prazo_curto', $fatPz('PZX/2026'), true), $pz['PZG/2026']['fatores']['prazo_curto'] ?? null, in_array('prazo_curto', $fatPz('PZH/2026'), true), in_array('prazo_curto', $fatPz('PZN/2026'), true)],
    [false, '5 dias úteis entre a divulgação (04/05/2026) e o fim das propostas (11/05/2026); mínimo legal de 8 (Lei 14.133, art. 55, I, a). PNCP 42498600000171-1-000013/2026; valor compatível', false, false]);
checa('compraCompativel: mesma área; áreas diferentes (mesmo com valor igual); genérico com valor de 0,5, 2 e 2,01 vezes; sem valor do contrato ou da compra',
    [Empresas::compraCompativel('Reforma de escola', 'Obra de pavimentação', null, null), Empresas::compraCompativel('Medicamentos', 'Obra de pavimentação', 100.0, 100.0),
     Empresas::compraCompativel(null, 'Obra', 50.0, 100.0), Empresas::compraCompativel('Serviços', null, 200.0, 100.0), Empresas::compraCompativel('Serviços', null, 201.0, 100.0),
     Empresas::compraCompativel('Serviços', 'Obra', 100.0, null), Empresas::compraCompativel('Serviços', 'Obra', null, 100.0)],
    ['objeto compatível: área obras', null, 'valor compatível', 'valor compatível', null, null, null]);
checa('prazo_curto: o peso e o grupo (fora de grupos: soma com os outros)', [Empresas::PESOS_CONTRATO['prazo_curto'][0], Empresas::pontuarContrato(['prazo_curto' => 'x', 'empresa_alto' => 'y'])], [15, 35]);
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
Banco::pdo()->exec("DELETE FROM atos WHERE id IN ('pz5','pz7','pz8','pzc','pzi','pzs','pzx','pzg','pzh','pzn')"); Banco::pdo()->exec('DELETE FROM pncp_compra');
Banco::pdo()->exec('DELETE FROM siga_contrato WHERE codigo IN (9101, 9102, 9103)');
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
// Cache: o score por empresa e o por contrato têm a mesma versão, com a versão das regras (muda a cada calibragem) e o hash dos pesos.
$vr = (new ReflectionMethod(Empresas::class, 'versaoRiscos'))->invoke(null);
checa('calibragens: a versão do cache do score tem a marca das regras de 26/11/2026 (o do contrato parte dela e do hash dos pesos de contrato)',
    [str_contains($vr, 'regras-fp-8'), sha1(json_encode(Empresas::PESOS_CONTRATO)) !== sha1(json_encode(array_diff_key(Empresas::PESOS_CONTRATO, ['emergencial_irregular' => 1])))], [true, true]);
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
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7400%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7400%'");
// As fixtures das calibragens (ids 'cb-*', raízes 7200xxxx) saem do banco, que provar_painel_http.php e provar_contratacoes_http.php reaproveitam:
// os contratos delas ficam na Saúde (atoPasta) e tiravam a pasta da "amostra pequena" do painel (achado em 27/11/2026).
foreach (['contratacao_empresa', 'contratacao_instrumento', 'ato_corpo'] as $tb) { Banco::pdo()->exec("DELETE FROM $tb WHERE ato_id LIKE 'cb-%'"); }
Banco::pdo()->exec("DELETE FROM atos WHERE id LIKE 'cb-%'");
Banco::pdo()->exec("DELETE FROM siga_contrato WHERE cnpj LIKE '7200%'");
Banco::pdo()->exec("DELETE FROM empresa_receita WHERE raiz LIKE '7200%'");
Banco::pdo()->commit();
exit($falhas ? 1 : 0);
