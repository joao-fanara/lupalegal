<?php
/**
 * Prova o observatório de pessoal contra um MySQL de verdade.
 *
 *     DOERJ_PORT=3307 php tests/provar_pessoal.php
 *
 * Cria e APAGA o banco `doerj_pessoal_teste`. Ligação pelo ambiente, como
 * `provar_esquema.py`: DOERJ_HOST, DOERJ_PORT, DOERJ_USER, DOERJ_SENHA.
 * Só pessoas e identificadores fictícios.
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
require RAIZ . '/app/Pessoal.php';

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
function recusa(string $oque, callable $f, string $classe): void
{
    try {
        $f();
        checa($oque, 'aceitou', $classe);
    } catch (Throwable $e) {
        checa($oque, $e::class, $classe);
    }
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_pessoal_teste');
$pdo = Banco::pdo();
$migracoes = glob(RAIZ . '/backend/db/[0-9]*.sql');
sort($migracoes);
foreach ($migracoes as $m) {
    $pdo->exec((string) file_get_contents($m));
}

function semear(string $chave, string $data, string $tipo, ?string $pessoa, string $estado = 'candidato', ?string $orgao = 'Secretaria de Estado de Teste A', ?string $pendencia = null): int
{
    Banco::pdo()->prepare(
        'INSERT INTO pessoal_decisao (chave, id_ioerj, data_pub, pagina_materia, ordem, tipo, pessoa, cargo, simbolo,'
        . ' orgao_publica, orgao_cargo, pendencia, evidencia, estado) VALUES (:c, :i, :d, 3, 0, :t, :p, :cg, :s, :op, :oc, :pe, :ev, :e)'
    )->execute(['c' => sha1($chave), 'i' => '900' . substr($chave, -1), 'd' => $data, 't' => $tipo, 'p' => $pessoa,
        'cg' => $pessoa ? 'Assistente' : null, 's' => 'DAI-5', 'op' => 'Secretaria de Estado de Teste A',
        'oc' => $orgao, 'pe' => $pendencia, 'ev' => "EVIDENCIA $chave", 'e' => $estado]);
    return (int) Banco::pdo()->lastInsertId();
}

$a = semear('a', '2026-01-10', 'nomeacao', 'MARIA FICTICIA UM');
$b = semear('b', '2026-02-10', 'exoneracao', 'JOAO FICTICIO DOIS');
$c = semear('c', '2026-03-10', 'nomeacao', null, 'candidato', null, 'anexo');
$d = semear('d', '2026-04-10', 'nomeacao', '=CMD|FORMULA', 'candidato', 'Secretaria de Estado de Teste B');

echo "revisar()\n";
recusa('conferir sem justificativa é recusado', fn () => Pessoal::revisar($a, 'conferir', 1, '  ', 'rev1'), InvalidArgumentException::class);
recusa('conferir sem identidade do revisor é recusado', fn () => Pessoal::revisar($a, 'conferir', 1, 'ok', ' '), InvalidArgumentException::class);
recusa('conferir com pendência de anexo é recusado', fn () => Pessoal::revisar($c, 'conferir', 1, 'ok', 'rev1'), InvalidArgumentException::class);
recusa('conferir sem órgão do cargo é recusado', fn () => Pessoal::revisar($b, 'conferir', 1, 'ok', 'rev1', ['orgao_cargo' => '']), InvalidArgumentException::class);
checa('nada mudou depois das recusas', (int) Banco::valor('SELECT COUNT(*) FROM pessoal_auditoria'), 0);

checa('conferir devolve a versão nova', Pessoal::revisar($a, 'conferir', 1, 'conferido na fonte', 'rev1', ['pessoa_chave' => 'P1']), 2);
checa('estado virou conferido', Banco::valor('SELECT estado FROM pessoal_decisao WHERE id = :i', ['i' => $a]), 'conferido');

// Concorrência: dois revisores abriram a versão 1 de B; o segundo perde.
Pessoal::revisar($b, 'conferir', 1, 'primeiro', 'rev1', ['pessoa_chave' => 'P2']);
recusa('segundo revisor com versão velha recebe conflito', fn () => Pessoal::revisar($b, 'rejeitar', 1, 'segundo', 'rev2'), ConflitoDeVersao::class);
checa('o conflito não gravou nada', Banco::valor('SELECT estado FROM pessoal_decisao WHERE id = :i', ['i' => $b]), 'conferido');

echo "auditoria\n";
$h = Pessoal::historico($a);
checa('uma linha de histórico por revisão', count($h), 1);
checa('autor vem do argumento do servidor', $h[0]['autor'], 'rev1');
checa('justificativa guardada', $h[0]['justificativa'], 'conferido na fonte');
checa('antes e depois guardam a mudança', [json_decode($h[0]['anterior'], true)['estado'], json_decode($h[0]['novo'], true)['estado']], ['candidato', 'conferido']);

echo "corrigir desfaz a conferência, sem apagar histórico\n";
Pessoal::revisar($a, 'corrigir', 2, 'nome estava errado', 'rev2', ['pessoa' => 'MARIA FICTICIA CORRIGIDA']);
checa('voltou a candidato', Banco::valor('SELECT estado FROM pessoal_decisao WHERE id = :i', ['i' => $a]), 'candidato');
checa('histórico agora tem duas linhas', count(Pessoal::historico($a)), 2);

$SEM = ['de' => '', 'ate' => '', 'orgao' => ''];  // os dados do teste não são da SECTI nem de hoje: sem os padrões da página
echo "indicadores, lista e CSV usam o mesmo filtro\n";
Pessoal::revisar($a, 'conferir', 3, 'reconferido', 'rev2');            // conferido, com chave P1
$sem_chave = semear('e', '2026-05-10', 'nomeacao', 'ANA FICTICIA TRES');
Pessoal::revisar($sem_chave, 'conferir', 1, 'sem identidade', 'rev1');  // conferido, sem pessoa_chave
$f = Pessoal::filtros($SEM);
$ind = Pessoal::indicadores($f);
checa('decisões conferidas', $ind['conferidas'], 3);
checa('pessoas distintas só contam com chave', $ind['pessoas_distintas'], 2);
checa('conferidas sem identidade separadas', $ind['sem_identidade'], 1);
checa('candidatas a conferir', $ind['por_estado']['candidato'] ?? 0, 2);
checa('contar == linhas listadas', Pessoal::contar($f), count(Pessoal::listar($f)));

$f2 = Pessoal::filtros($SEM + ['de' => '2026-02-01', 'ate' => '2026-02-28', 'tipo' => 'exoneracao']);
checa('filtro de período e tipo na lista', array_map('intval', array_column(Pessoal::listar($f2), 'id')), [$b]);
checa('o mesmo filtro nos indicadores', Pessoal::indicadores($f2)['conferidas'], 1);
$csv = Pessoal::csv($f2, new DateTimeImmutable('2026-10-20 10:00:00-03:00'));
checa('CSV traz a data de geração', str_contains($csv, 'gerado em 2026-10-20 10:00:00'), true);
checa('CSV traz só as linhas do filtro', substr_count($csv, 'EVIDENCIA'), 1);
$pad = Pessoal::filtros([]);
checa('padrão: De = início do ano', $pad['de'], '2026-01-01');
checa('padrão: Até = hoje (relativo)', $pad['ate'], (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d'));
checa('padrão: órgão pré-preenchido', $pad['orgao'], 'Ciência, Tecnologia e Inovação');
$vz = Pessoal::filtros(['de' => '', 'ate' => '', 'orgao' => '']);
checa('campo enviado vazio continua vazio', [$vz['de'], $vz['ate'], $vz['orgao']], ['', '', '']);
$td = Pessoal::filtros($SEM + ['estado' => 'todos']);
checa('situação Todas não filtra por estado', Pessoal::contar($td) > Pessoal::contar(Pessoal::filtros($SEM + ['estado' => 'conferido'])), true);
checa('filtro inválido vira padrão', Pessoal::filtros($SEM + ['tipo' => 'x', 'estado' => 'y', 'de' => 'ontem'])['estado'], 'todos');
$csv_d = Pessoal::csv(Pessoal::filtros($SEM + ['estado' => 'candidato', 'tipo' => 'nomeacao', 'pessoa' => 'FORMULA']), new DateTimeImmutable('now'));
checa('célula que começa com = sai neutralizada', str_contains($csv_d, "'=CMD|FORMULA"), true);
checa('curinga LIKE do visitante não casa tudo', Pessoal::contar(Pessoal::filtros($SEM + ['estado' => 'candidato', 'pessoa' => '%'])), 0);

echo "anexos: papel definido por um revisor, e identidade pelo ID funcional\n";
$ins = Banco::pdo()->prepare('INSERT INTO pessoal_anexo_linha (chave, id_ioerj, data_pub, pagina_materia, anexo, ordem, pessoa, id_funcional, cargo, simbolo)'
    . " VALUES (:c, '7001', '2026-09-16', 2, :a, :o, :p, :f, 'Assessor', 'DAS-8')");
foreach ([['x1', 'III', 0, 'FULANO ANEXO UM', '1000001'], ['x2', 'III', 1, 'CICLANO ANEXO DOIS', '1000002'],
          ['x3', 'III', 2, 'BELTRANO ANEXO TRES', '1000003'], ['x4', 'IV', 0, 'FULANO ANEXO UM', '1000001']] as [$c1, $a1, $o1, $p1, $f1]) {
    $ins->execute(['c' => sha1($c1), 'a' => $a1, 'o' => $o1, 'p' => $p1, 'f' => $f1]);
}
$i0 = Pessoal::indicadores_de_anexo($f);
checa('anexo sem papel não entra em total nenhum', [$i0['por_papel'], $i0['sem_papel']], [[], ['anexos' => 2, 'linhas' => 4]]);
checa('a lista traz os dois anexos, sem papel', array_map(null, array_column(Pessoal::anexos($f), 'anexo'), array_column(Pessoal::anexos($f), 'papel')), [['III', null], ['IV', null]]);
recusa('papel sem justificativa é recusado', fn () => Pessoal::definir_papel_do_anexo('7001', 'III', 'transferencia', 0, ' ', 'rev1'), InvalidArgumentException::class);
recusa('papel inválido é recusado', fn () => Pessoal::definir_papel_do_anexo('7001', 'III', 'inventado', 0, 'art. 7º', 'rev1'), InvalidArgumentException::class);
recusa('anexo inexistente é recusado', fn () => Pessoal::definir_papel_do_anexo('7001', 'IX', 'outro', 0, 'art. 7º', 'rev1'), InvalidArgumentException::class);
checa('definir o papel devolve a versão 1', Pessoal::definir_papel_do_anexo('7001', 'III', 'transferencia', 0, 'art. 7º: transferidos vagos e ocupados', 'rev1'), 1);
recusa('segundo revisor, ainda na versão 0, recebe conflito', fn () => Pessoal::definir_papel_do_anexo('7001', 'III', 'exoneracao', 0, 'outra leitura', 'rev2'), ConflitoDeVersao::class);
$i1 = Pessoal::indicadores_de_anexo($f);
checa('linhas do anexo com papel contam nesse papel', $i1['por_papel'], ['transferencia' => ['linhas' => 3, 'pessoas' => 3]]);
checa('o anexo sem papel continua à parte', $i1['sem_papel'], ['anexos' => 1, 'linhas' => 1]);
checa('redefinir devolve a versão 2', Pessoal::definir_papel_do_anexo('7001', 'III', 'nomeacao', 1, 'revisei', 'rev2'), 2);
$hist = Banco::todos('SELECT autor, papel_antes, papel_depois FROM pessoal_anexo_papel_hist WHERE id_ioerj = :i ORDER BY id', ['i' => '7001']);
checa('o histórico guarda quem, e o antes e o depois', $hist, [
    ['autor' => 'rev1', 'papel_antes' => null, 'papel_depois' => 'transferencia'],
    ['autor' => 'rev2', 'papel_antes' => 'transferencia', 'papel_depois' => 'nomeacao']]);
checa('as linhas do anexo carregam o ID funcional', array_column(Pessoal::linhas_do_anexo('7001', 'III'), 'id_funcional'), ['1000001', '1000002', '1000003']);

$g = semear('g', '2026-06-10', 'nomeacao', 'JOSE FICTICIO QUATRO');
Banco::pdo()->prepare("UPDATE pessoal_decisao SET id_funcional = '1000009' WHERE id = :i")->execute(['i' => $g]);
$antes = Pessoal::indicadores($f);
Pessoal::revisar($g, 'conferir', 1, 'conferido, identificado pelo ID funcional', 'rev1');
$depois = Pessoal::indicadores($f);
checa('ID funcional identifica a pessoa sem código do revisor',
    [$depois['pessoas_distintas'] - $antes['pessoas_distintas'], $depois['sem_identidade'] - $antes['sem_identidade']], [1, 0]);
$csv_sem = Pessoal::csv(Pessoal::filtros($SEM + ['de' => '2026-06-01', 'ate' => '2026-06-30']), new DateTimeImmutable('now'));
$csv_com = Pessoal::csv(Pessoal::filtros($SEM + ['de' => '2026-06-01', 'ate' => '2026-06-30']), new DateTimeImmutable('now'), true);
checa('CSV padrão não leva o ID funcional', [str_contains($csv_sem, '1000009'), str_contains($csv_sem, 'id_funcional')], [false, false]);
checa('CSV pedido com ID leva o ID funcional', [str_contains($csv_com, '1000009'), str_contains($csv_com, 'id_funcional')], [true, true]);

echo "ficha da pessoa: linha do tempo, retornos e links\n";
$pdo_t = Banco::pdo();
$pdo_t->exec("INSERT INTO edicoes (data_pub, caderno, caderno_slug, sequencia, guid, url_pdf)"
    . " VALUES ('2026-07-01', 'Parte I (Poder Executivo)', 'parte-i-poder-executivo', 1, '00000000-0000-0000-0000-000000000001',"
    . " 'https://www.ioerj.com.br/portal/modules/conteudoonline/mostra_edicao.php?k=ABC')");
$ed_id = (int) $pdo_t->lastInsertId();
foreach ([['2026-07-01', '9001'], ['2026-08-15', '9002'], ['2026-09-16', '9004']] as [$dt, $im]) {
    $pdo_t->prepare('INSERT INTO atos (id, edicao_id, id_ioerj, tipo, data_pub) VALUES (:i, :e, :m, :t, :d)')
        ->execute(['i' => "$dt-teste-$im", 'e' => $ed_id, 'm' => $im, 't' => 'Ato', 'd' => $dt]);
}
// Isca: a mesma matéria (mesmo id_ioerj e data) em OUTRA edição do dia, com id que vem antes na ordem alfabética. Sem o desempate pela
// página em que a matéria começa, a ficha apontaria para o PDF errado (achado da revisão do Codex, 2026-10-21).
$pdo_t->exec("UPDATE atos SET pagina = '3' WHERE id = '2026-07-01-teste-9001'");
$pdo_t->exec("INSERT INTO edicoes (data_pub, caderno, caderno_slug, sequencia, guid, url_pdf)"
    . " VALUES ('2026-07-01', 'Parte I (Poder Executivo)', 'parte-i-poder-executivo', 2, '00000000-0000-0000-0000-000000000002',"
    . " 'https://www.ioerj.com.br/portal/modules/conteudoonline/mostra_edicao.php?k=OUTRA')");
$pdo_t->prepare("INSERT INTO atos (id, edicao_id, id_ioerj, tipo, data_pub, pagina) VALUES ('2026-07-01-aaa-9001', :e, '9001', 'Ato', '2026-07-01', '9')")
    ->execute(['e' => (int) $pdo_t->lastInsertId()]);
$r1 = semear('r1', '2026-07-01', 'exoneracao', 'RETORNA FICTICIA CINCO', 'conferido');   // matéria 9001
$r2 = semear('r2', '2026-08-15', 'nomeacao', 'RETORNA FICTICIA CINCO', 'conferido');     // matéria 9002
$r3 = semear('r3', '2026-07-20', 'exoneracao', 'RETORNA FICTICIA CINCO', 'rejeitado');   // não conta como saída
$r4 = semear('r4', '2026-08-01', 'exoneracao', 'RETORNA FICTICIA CINCO', 'conferido');   // cita "transferência": continua sendo saída
$pdo_t->prepare("UPDATE pessoal_decisao SET id_funcional = '2000001' WHERE id IN (:a, :b, :c, :d)")->execute(['a' => $r1, 'b' => $r2, 'c' => $r3, 'd' => $r4]);
$pdo_t->prepare('UPDATE pessoal_decisao SET transferencia = 1 WHERE id = :i')->execute(['i' => $r4]);
$pdo_t->prepare("INSERT INTO pessoal_anexo_linha (chave, id_ioerj, data_pub, pagina_materia, anexo, ordem, pessoa, id_funcional, cargo, simbolo)"
    . " VALUES (:c, '9004', '2026-09-16', 5, 'II', 0, 'RETORNA FICTICIA CINCO', '2000001', 'Assessor', 'DAS-8')")->execute(['c' => sha1('r5')]);
Pessoal::definir_papel_do_anexo('9004', 'II', 'nomeacao', 0, 'art. 1º: nomeados', 'rev1');
$xss = semear('xs', '2026-05-20', 'nomeacao', '<b>XSS FICTICIO</b>');

$fi = Pessoal::pessoa('F2000001');
checa('a ficha acha a pessoa pelo ID funcional', [$fi['nome'], $fi['id_funcional'], $fi['por_nome']], ['RETORNA FICTICIA CINCO', '2000001', false]);
checa('traz as quatro decisões e a linha de anexo', [count($fi['decisoes']), count($fi['anexos'])], [4, 1]);
checa('um retorno só: a rejeitada não é saída, a saída mais recente antes da volta vale, o anexo depois não abre outro',
    [count($fi['retornos']), $fi['retornos'][0]['saida']['data'], $fi['retornos'][0]['volta']['data'], $fi['retornos'][0]['dias']], [1, '2026-08-01', '2026-08-15', 14]);
checa('o ato do portal resolve pela matéria e pela data', $fi['decisoes'][0]['ato_id'], '2026-07-01-teste-9001');
checa('duas edições com a mesma matéria: vale a da página certa, e não a de id menor', [$fi['decisoes'][0]['ato_id'], str_contains((string) $fi['decisoes'][0]['url_pdf'], 'k=ABC')], ['2026-07-01-teste-9001', true]);
checa('a decisão sem ato no portal fica sem link', $fi['decisoes'][2]['ato_id'], null);
checa('o papel do anexo vem junto da linha', $fi['anexos'][0]['papel'], 'nomeacao');
checa('a fonte abre o PDF na página da matéria', Pessoal::url_fonte($fi['decisoes'][0]['url_pdf'], $fi['decisoes'][0]['pagina_materia']),
    'https://www.ioerj.com.br/portal/modules/conteudoonline/mostra_edicao.php?k=ABC#page=3');
checa('só o domínio do IOERJ por HTTPS vira link', [Pessoal::url_fonte('javascript:alert(1)', 1), Pessoal::url_fonte(null, 1), Pessoal::url_fonte('https://exemplo.test/x.php?k=1', 1), Pessoal::url_fonte('http://www.ioerj.com.br/x.php?k=1', 1), Pessoal::url_fonte('https://www.ioerj.com.br.exemplo.test/x.php', 1)], [null, null, null, null, null]);
checa('chave desconhecida não acha ninguém', [Pessoal::pessoa('F9999999'), Pessoal::pessoa('N:NINGUEM'), Pessoal::pessoa('')], [null, null, null]);
checa('sem ID nem código, a ficha é por nome e avisa', [Pessoal::pessoa('N:ANA FICTICIA TRES')['por_nome'] ?? null], [true]);
checa('com código do revisor e sem ID, a chave é o código', Pessoal::pessoa('P2')['nome'] ?? null, 'JOAO FICTICIO DOIS');
checa('as linhas de anexo do mesmo ID entram na ficha', count(Pessoal::pessoa('F1000001')['anexos'] ?? []), 2);

$lista = array_column(Pessoal::pessoas($f, 200)['linhas'], null, 'chave');
checa('a lista junta decisões e anexo da mesma pessoa pelo ID',
    [(int) $lista['F2000001']['nomeacoes'], (int) $lista['F2000001']['exoneracoes'], (int) $lista['F2000001']['anexos'], (int) $lista['F2000001']['conferidas']],
    [1, 2, 1, 3]);   // a rejeitada (r3) fica de fora; r4 cita transferência e conta como exoneração
checa('quem só aparece em anexo também está na lista', [(int) $lista['F1000001']['anexos'], (int) $lista['F1000001']['nomeacoes']], [2, 0]);
checa('a lista usa a mesma chave da ficha (ID, código do revisor, nome)', isset($lista['F1000009'], $lista['P1'], $lista['N:ANA FICTICIA TRES']), true);
$todas = array_column(Pessoal::pessoas($f, 200)['linhas'], 'chave');
checa('paginar não perde nem repete ninguém',
    [...array_column(Pessoal::pessoas($f, 3, 0)['linhas'], 'chave'), ...array_column(Pessoal::pessoas($f, 3, 3)['linhas'], 'chave')], array_slice($todas, 0, 6));
checa('o filtro de pessoa vale na lista', array_column(Pessoal::pessoas(Pessoal::filtros($SEM + ['pessoa' => 'RETORNA']))['linhas'], 'chave'), ['F2000001']);

echo "busca: uma palavra sem o LIKE dá o mesmo que com ele\n";
require_once RAIZ . '/app/Acervo.php';
foreach ([['b1', 'O decreto cria a Secretaria de Tecnologia.'], ['b2', 'Subdecreto sobre tecnologias novas e DECRETOS antigos.'],
          ['b3', 'Portaria sem relação alguma.'], ['b4', 'Decreto-lei de 1969, tecnologia agrícola.']] as [$bi, $bt]) {
    $pdo_t->prepare("INSERT INTO atos (id, tipo, data_pub, ementa) VALUES (:i, 'Ato', '2026-01-02', NULL)")->execute(['i' => $bi]);
    $pdo_t->prepare('INSERT INTO ato_corpo (ato_id, texto) VALUES (:i, :t)')->execute(['i' => $bi, 't' => $bt]);
}
foreach (['decreto', 'tecnolog', 'DECRETOS', 'inexistente'] as $q) {
    $com_like = (int) Banco::valor('SELECT COUNT(*) FROM ato_corpo c JOIN atos a ON a.id = c.ato_id'
        . ' WHERE MATCH(c.texto) AGAINST (:ft IN BOOLEAN MODE) AND (a.ementa LIKE :q1 OR a.cabecalho LIKE :q2 OR a.numero LIKE :q3 OR c.texto LIKE :q4)',
        ['ft' => $q . '*', 'q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%", 'q4' => "%$q%"]);
    $achados = Acervo::buscar(['q' => $q]);
    checa("'$q': mesma contagem, e a lista traz tantos quanto a contagem", [$achados['total'], count($achados['itens'])], [$com_like, $com_like]);
}
// Caminho de termo comum (página pelo índice de data) tem de dar a MESMA página e ordem do caminho normal.
foreach (['b5' => '2026-01-02', 'b6' => '2026-01-03', 'b7' => '2026-01-03'] as $bi => $bd) {
    $pdo_t->prepare("INSERT INTO atos (id, tipo, numero, data_pub) VALUES (:i, 'Ato', :n, :d)")->execute(['i' => $bi, 'n' => substr($bi, 1), 'd' => $bd]);
    $pdo_t->prepare('INSERT INTO ato_corpo (ato_id, texto) VALUES (:i, :t)')->execute(['i' => $bi, 't' => 'decreto comum ' . $bi]);
}
foreach (['desc', 'asc'] as $dir) {
    Acervo::$termo_comum = 20000;
    $normal = Acervo::buscar(['q' => 'decreto', 'dir' => $dir, 'ordem' => '']);
    Acervo::$termo_comum = 0;
    $rapido = Acervo::buscar(['q' => 'decreto', 'dir' => $dir, 'ordem' => '']);   // a web manda ordem vazia
    Acervo::$termo_comum = 20000;
    checa("termo comum, $dir: mesma ordem e mesmo total",
        [array_column($rapido['itens'], 'id'), $rapido['total']], [array_column($normal['itens'], 'id'), $normal['total']]);
    $pg2n = Acervo::buscar(['q' => 'decreto', 'dir' => $dir], 2);
    Acervo::$termo_comum = 0;
    $pg2r = Acervo::buscar(['q' => 'decreto', 'dir' => $dir], 2);
    Acervo::$termo_comum = 20000;
    checa("termo comum, $dir: página 2 igual", array_column($pg2r['itens'], 'id'), array_column($pg2n['itens'], 'id'));
}

$alem = Acervo::buscar(['q' => 'decreto'], Acervo::MAX_PAGINAS + 1);   // 17/12/2026: o robô pedia a página 44 mil e enchia o disco temporário do MySQL
checa('busca: depois da página MAX_PAGINAS, lista vazia sem consultar a página, e o total continua', [count($alem['itens']), $alem['total'] > 0], [0, true]);

// RNF-14 (17/12/2026): cada ordem roda sobre o seu índice (074, 075), com a data e o id na mesma direção; página 2 não repete a 1.
foreach (array_keys(Acervo::ORDENS) as $ordem) {
    foreach (['desc', 'asc'] as $dir) {
        $p1 = array_column(Acervo::buscar(['ordem' => $ordem, 'dir' => $dir], 1)['itens'], 'id');
        $p2 = array_column(Acervo::buscar(['ordem' => $ordem, 'dir' => $dir], 2)['itens'], 'id');
        checa("busca: ordem $ordem $dir traz a página 1 e a 2 sem repetir", [$p1 !== [], array_intersect($p1, $p2)], [true, []]);
    }
}

echo "área interna por HTTP (cópia em pasta temporária, com config próprio)\n";
// A cópia tem o seu config/config.php apontando para o banco de teste: o config
// local de quem roda não é lido nem alterado.
function copiar(string $de, string $para): void
{
    mkdir($para, 0777, true);
    foreach (scandir($de) as $n) {
        if ($n === '.' || $n === '..') {
            continue;
        }
        is_dir("$de/$n") ? copiar("$de/$n", "$para/$n") : copy("$de/$n", "$para/$n");
    }
}
$raiz_web = sys_get_temp_dir() . '/doerj-web-' . bin2hex(random_bytes(4));
copiar(RAIZ . '/app', "$raiz_web/app");
copiar(RAIZ . '/public', "$raiz_web/public");
mkdir("$raiz_web/config");
file_put_contents("$raiz_web/config/config.php", '<?php return ' . var_export([
    'ambiente' => 'desenvolvimento', 'debug' => false, 'banco' => $cfg, 'homologacao' => true,
    'interno_local_sem_senha' => true,   // ligado de propósito: o prepend simula origem remota, e isto não pode abrir nada
], true) . ';');

$porta = 18000 + random_int(0, 999);
$proc = proc_open([PHP_BINARY, '-d', 'auto_prepend_file=' . __DIR__ . '/prepend_remoto.php', '-S', "127.0.0.1:$porta",
    '-t', "$raiz_web/public"], [1 => ['file', "$raiz_web/saida.log", 'a'], 2 => ['file', "$raiz_web/erro.log", 'a']], $pipes);
// Em arquivo, não em pipe: o servidor escreve uma linha de log por requisição, e com o pipe sem ninguém lendo
// o buffer enche (poucos KB no Windows) e o servidor trava no meio da prova.
try {
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $porta); $i++) {
        usleep(100000);
    }
    /** @return array{0:int,1:array<string,string>,2:string} status, cabeçalhos (minúsculos), corpo */
    $pedido = static function (string $metodo, string $url, array $cab = [], array $corpo = []) use ($porta): array {
        if ($metodo === 'POST') {
            $cab[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'ignore_errors' => true, 'follow_location' => 0,
            'header' => implode("\r\n", $cab), 'content' => http_build_query($corpo)]]);
        $texto = (string) @file_get_contents("http://127.0.0.1:$porta$url", false, $ctx);
        $h = [];
        foreach ($http_response_header ?? [] as $linha) {
            if (str_contains($linha, ':')) {
                [$k, $v] = explode(':', $linha, 2);
                $h[strtolower($k)] = trim($v);
            }
        }
        preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? '', $m);
        return [(int) ($m[1] ?? 0), $h, $texto];
    };
    $basic = ['Authorization: Basic ' . base64_encode('intruso:qualquer')];
    $rev = ['X-Teste-Usuario: rev.web'];

    echo "  sem a identidade do servidor\n";
    checa('tela: 403', $pedido('GET', '/interno/?p=pessoal')[0], 403);
    checa('CSV: 403', $pedido('GET', '/interno/?p=pessoal&csv=1')[0], 403);
    checa('revisão: 403', $pedido('POST', '/interno/?p=pessoal')[0], 403);
    checa('PHP_AUTH_USER forjado não autoriza a tela', $pedido('GET', '/interno/?p=pessoal', $basic)[0], 403);
    checa('PHP_AUTH_USER forjado não autoriza o CSV', $pedido('GET', '/interno/?p=pessoal&csv=1', $basic)[0], 403);

    echo "  autenticado\n";
    [$st, $cab, $html] = $pedido('GET', '/interno/?p=pessoal&de=&ate=&orgao=', $rev);
    checa('tela abre', $st, 200);
    checa('resposta restrita não é guardada', $cab['cache-control'] ?? '', 'no-store, private');
    checa('mostra os indicadores', str_contains($html, 'decisões conferidas'), true);
    checa('mostra a decisão semeada', str_contains($html, 'ANA FICTICIA TRES'), true);
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $html, $tk);
    preg_match('/doerj_interno=[^;]+/', $cab['set-cookie'] ?? '', $ck);
    $token = $tk[1] ?? '';
    $cookie = ['Cookie: ' . ($ck[0] ?? '')];
    checa('a tela traz token CSRF e cookie de sessão', [$token !== '', ($ck[0] ?? '') !== ''], [true, true]);
    checa('o cookie de sessão é HttpOnly e SameSite=Strict', [
        str_contains($cab['set-cookie'] ?? '', 'HttpOnly'), str_contains($cab['set-cookie'] ?? '', 'SameSite=Strict')], [true, true]);

    preg_match('/name="id" value="' . $sem_chave . '".*?name="versao" value="(\d+)"/s', $html, $vv);
    $dados = ['csrf' => $token, 'id' => $sem_chave, 'versao' => (int) ($vv[1] ?? 0), 'acao' => 'corrigir',
              'justificativa' => 'conferi no Diário', 'pessoa' => 'ANA FICTICIA CORRIGIDA', 'autor' => 'hacker'];
    [$st] = $pedido('POST', '/interno/?p=pessoal', array_merge($rev, $cookie), ['csrf' => 'errado'] + $dados);
    checa('token CSRF errado: 403', $st, 403);
    [$st, $cab] = $pedido('POST', '/interno/?p=pessoal', array_merge($rev, $cookie), $dados);
    checa('revisão válida redireciona', [$st, str_contains($cab['location'] ?? '', 'aviso=ok')], [303, true]);
    $h = Pessoal::historico($sem_chave)[0];
    checa('o autor é o usuário do servidor, não o campo do formulário', $h['autor'], 'rev.web');
    [$st, $cab] = $pedido('POST', '/interno/?p=pessoal', array_merge($rev, $cookie), $dados);
    checa('mesma versão de novo: conflito', [$st, str_contains($cab['location'] ?? '', 'aviso=conflito')], [303, true]);
    [, $cab] = $pedido('POST', '/interno/?p=pessoal', array_merge($rev, $cookie), ['justificativa' => ' ', 'versao' => 99] + $dados);
    checa('justificativa vazia: aviso de inválido', str_contains($cab['location'] ?? '', 'aviso=invalido'), true);

    [$st, , $secti] = $pedido('GET', '/transparencia/secti/historico');
    checa('/transparencia/secti/historico abre sem identidade', $st, 200);
    checa('/transparencia/secti/historico tem o link restrito e não chama matéria de nomeação', [str_contains($secti, '/interno/?p=pessoal'),
        str_contains($secti, '<th>Nomeações</th>')], [true, false]);

    checa('a tela lista os anexos', [str_contains($html, 'Anexos de decretos'), str_contains($html, 'FULANO ANEXO UM')], [true, true]);

    echo "  ficha da pessoa\n";
    checa('a lista de pessoas linka a ficha', str_contains($html, 'ficha=F2000001'), true);
    checa('ficha sem identidade: 403', $pedido('GET', '/interno/?p=pessoal&ficha=F2000001')[0], 403);
    [$st, $cab, $fh] = $pedido('GET', '/interno/?p=pessoal&ficha=F2000001', $rev);
    checa('ficha abre e não é guardada', [$st, $cab['cache-control'] ?? ''], [200, 'no-store, private']);
    checa('mostra nome, ID funcional e o intervalo do retorno',
        [str_contains($fh, 'RETORNA FICTICIA CINCO'), str_contains($fh, '2000001'), str_contains($fh, '14 dias')], [true, true, true]);
    checa('linka o ato no portal e o PDF na página',
        [str_contains($fh, 'href="/ato/2026-07-01-teste-9001"'), str_contains($fh, 'href="https://www.ioerj.com.br/portal/modules/conteudoonline/mostra_edicao.php?k=ABC#page=3"')], [true, true]);
    checa('o link externo não vaza a origem', str_contains($fh, 'rel="noopener noreferrer"'), true);
    [$st, , $fh404] = $pedido('GET', '/interno/?p=pessoal&ficha=F9999999', $rev);
    checa('ficha inexistente: 404', [$st, str_contains($fh404, 'Pessoa não encontrada')], [404, true]);
    [$st, , $fx] = $pedido('GET', '/interno/?p=pessoal&ficha=' . rawurlencode('N:<b>XSS FICTICIO</b>'), $rev);
    checa('nome com HTML sai escapado na ficha', [$st, str_contains($fx, '&lt;b&gt;XSS FICTICIO'), str_contains($fx, '<b>XSS')], [200, true, false]);
    checa('nome com HTML sai escapado na lista', str_contains($html, '&lt;b&gt;XSS FICTICIO') && !str_contains($html, '<b>XSS'), true);
    checa('ficha com chave estranha não quebra', $pedido('GET', '/interno/?p=pessoal&ficha=' . rawurlencode("F1' OR 1=1 --"), $rev)[0], 404);
    preg_match('/name="id_ioerj" value="7001">\s*<input type="hidden" name="anexo" value="IV">\s*<input type="hidden" name="versao" value="(\d+)"/', $html, $va);
    [$st, $cab] = $pedido('POST', '/interno/?p=pessoal', array_merge($rev, $cookie), [
        'csrf' => $token, 'acao' => 'papel_anexo', 'id_ioerj' => '7001', 'anexo' => 'IV', 'papel' => 'exoneracao',
        'versao' => (int) ($va[1] ?? -1), 'justificativa' => 'art. 8º', 'autor' => 'hacker', 'volta' => '']);
    checa('papel de anexo por HTTP redireciona', [$st, str_contains($cab['location'] ?? '', 'aviso=ok')], [303, true]);
    checa('o autor do papel é o usuário do servidor',
        Banco::valor("SELECT autor FROM pessoal_anexo_papel WHERE id_ioerj = '7001' AND anexo = 'IV'"), 'rev.web');
    [, $cab] = $pedido('POST', '/interno/?p=pessoal', array_merge($rev, $cookie), [
        'csrf' => $token, 'acao' => 'papel_anexo', 'id_ioerj' => '7001', 'anexo' => 'IV', 'papel' => 'outro',
        'versao' => 0, 'justificativa' => 'versão velha', 'volta' => '']);
    checa('papel de anexo com versão velha: conflito', str_contains($cab['location'] ?? '', 'aviso=conflito'), true);
    [$st] = $pedido('POST', '/interno/?p=pessoal', $rev, ['acao' => 'papel_anexo', 'id_ioerj' => '7001', 'anexo' => 'IV', 'papel' => 'outro',
        'versao' => 2, 'justificativa' => 'sem token', 'csrf' => 'errado']);
    checa('papel de anexo sem token CSRF: 403', $st, 403);

    [$st, $cab, $csv_http] = $pedido('GET', '/interno/?p=pessoal&csv=1&estado=candidato&de=&ate=&orgao=', $rev);
    checa('CSV baixa como anexo', [$st, str_contains($cab['content-disposition'] ?? '', 'attachment')], [200, true]);
    checa('CSV sai como text/csv', str_starts_with($cab['content-type'] ?? '', 'text/csv'), true);
    checa('CSV traz a linha revisada', str_contains($csv_http, 'ANA FICTICIA CORRIGIDA'), true);

    echo "  A1: o CSV sem ID não leva número isolado na evidência\n";
    Banco::pdo()->prepare('UPDATE pessoal_decisao SET evidencia = :e WHERE id = :i')->execute([
        'e' => 'NOMEAR ANA FICTICIA. registro 87654321 da folha. Processo SEI-150001/001119/2026.', 'i' => $g]);
    [, , $csv_a1] = $pedido('GET', '/interno/?p=pessoal&csv=1&de=2026-06-01&ate=2026-06-30&orgao=', $rev);
    checa('sem com_id: o número isolado sai e o processo fica',
        [str_contains($csv_a1, '87654321'), str_contains($csv_a1, '150001/001119/2026')], [false, true]);
    [, , $csv_a1b] = $pedido('GET', '/interno/?p=pessoal&csv=1&com_id=1&de=2026-06-01&ate=2026-06-30&orgao=', $rev);
    checa('com com_id: a evidência sai como está', str_contains($csv_a1b, '87654321'), true);

    echo "  A6: a sessão e o token são presos ao usuário autenticado\n";
    [, $cab_a, $html_a] = $pedido('GET', '/interno/?p=pessoal', ['X-Teste-Usuario: usuario.a']);
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $html_a, $ta);
    preg_match('/doerj_interno=[^;]+/', $cab_a['set-cookie'] ?? '', $ka);
    [, $cab_b, $html_b] = $pedido('GET', '/interno/?p=pessoal', ['X-Teste-Usuario: usuario.b', 'Cookie: ' . ($ka[0] ?? '')]);
    preg_match('/name="csrf" value="([0-9a-f]{64})"/', $html_b, $tb);
    preg_match('/doerj_interno=[^;]+/', $cab_b['set-cookie'] ?? '', $kb);
    checa('outro usuário com o cookie alheio recebe sessão e token novos',
        [($ta[1] ?? 'a') !== ($tb[1] ?? 'a'), ($ka[0] ?? 'a') !== ($kb[0] ?? 'a')], [true, true]);
    [$st_b] = $pedido('POST', '/interno/?p=pessoal', ['X-Teste-Usuario: usuario.b', 'Cookie: ' . ($kb[0] ?? '')],
        ['csrf' => $ta[1] ?? 'x', 'acao' => 'rejeitar', 'id' => 1, 'versao' => 1, 'justificativa' => 'teste']);
    checa('o token do usuário A não vale na sessão do usuário B', $st_b, 403);

    echo "  A4: o desvio de desenvolvimento não abre a área em produção\n";
    foreach (['producao' => true, 'desenvolvimento' => false] as $amb => $deve_fechar) {
        $raiz2 = sys_get_temp_dir() . '/doerj-web2-' . bin2hex(random_bytes(4));
        copiar(RAIZ . '/app', "$raiz2/app");
        copiar(RAIZ . '/public', "$raiz2/public");
        mkdir("$raiz2/config");
        file_put_contents("$raiz2/config/config.php", '<?php return ' . var_export([
            'ambiente' => $amb, 'debug' => false, 'banco' => $cfg, 'homologacao' => true,
            'interno_local_sem_senha' => true], true) . ';');
        $porta2 = 19000 + random_int(0, 999);
        // Sem o prepend: a origem é de verdade 127.0.0.1, como atrás de um proxy reverso local.
        $proc2 = proc_open([PHP_BINARY, '-S', "127.0.0.1:$porta2", '-t', "$raiz2/public"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);
        for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $porta2); $i++) {
            usleep(100000);
        }
        @file_get_contents("http://127.0.0.1:$porta2/interno/?p=pessoal", false, stream_context_create(['http' => ['ignore_errors' => true]]));
        preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? '', $m2);
        proc_terminate($proc2);
        proc_close($proc2);
        $limpar = static function (string $d) use (&$limpar): void {
            foreach (array_diff(scandir($d), ['.', '..']) as $n) {
                is_dir("$d/$n") ? $limpar("$d/$n") : unlink("$d/$n");
            }
            rmdir($d);
        };
        $limpar($raiz2);
        checa("ambiente=$amb, chave ligada, origem local, sem usuário: " . ($deve_fechar ? '403' : 'abre'),
            ((int) ($m2[1] ?? 0)) === 403, $deve_fechar);
    }
} finally {
    proc_terminate($proc);
    proc_close($proc);
    $apagar = static function (string $d) use (&$apagar): void {
        foreach (array_diff(scandir($d), ['.', '..']) as $n) {
            is_dir("$d/$n") ? $apagar("$d/$n") : unlink("$d/$n");
        }
        rmdir($d);
    };
    $apagar($raiz_web);
}

$adm->exec('DROP DATABASE IF EXISTS ' . $cfg['nome']);
echo $falhas ? "\n$falhas FALHA(S)\n" : "\ntudo certo\n";
exit($falhas ? 1 : 0);
