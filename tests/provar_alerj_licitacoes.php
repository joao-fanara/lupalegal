<?php
/**
 * Prova das licitações da ALERJ (RF-ALI-4): AlerjLicitacoes::lista, filtros, ordem e tabela ausente, em MySQL descartável.
 * Só dados fictícios (títulos, processos e objetos inventados): o repositório é público.
 *
 *     DOERJ_PORT=3307 php tests/provar_alerj_licitacoes.php
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/AlerjLicitacoes.php';

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_alerj_licitacoes_teste');
$pdo = Banco::pdo();

// Sem a migração 079 a tela não quebra: lista vazia, base "não carregada".
$sem = AlerjLicitacoes::lista();
checa('sem a tabela: lista vazia e base não carregada, sem exceção', [$sem['linhas'], $sem['resumo']['carregada'], AlerjLicitacoes::carga()], [[], false, null]);

foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { $pdo->exec(file_get_contents($arquivo)); }
checa('tabela vazia: base não carregada', AlerjLicitacoes::lista()['resumo']['carregada'], false);

$ins = $pdo->prepare('INSERT INTO alerj_licitacao (id_scl,modalidade,situacao,titulo,processo,sessao,objeto,valor_estimado,documentos,visto_primeiro,visto_ultimo) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
$doc = json_encode([['arquivo' => 7001, 'nome' => 'EDITAL TESTE'], ['arquivo' => 7002, 'nome' => 'ANEXO']], JSON_UNESCAPED_UNICODE);
//          id    letra situação     título   processo  sessão                 objeto     valor    docs   visto_primeiro  visto_ultimo
$ins->execute([1, 'E', 'Ativa',     'Licitação 1', '1/2026', '2026-12-20 11:00:00', 'Objeto 1', 1000.50, $doc,  '2026-12-01', '2026-12-18']);   // aberta, sessão próxima
$ins->execute([2, 'E', 'Ativa',     'Licitação 2', '2/2026', '2027-02-01 09:00:00', 'Objeto 2', 2000,    '[]',  '2026-12-01', '2026-12-18']);   // aberta, sessão distante
$ins->execute([3, 'C', 'Ativa',     'Licitação 3', null,     '2026-12-18 08:00:00', 'Objeto 3', null,    '[]',  '2026-12-01', '2026-12-18']);   // ativa, sessão hoje: aberta (de hoje em diante)
$ins->execute([4, 'P', 'Ativa',     'Licitação 4', '4/2024', '2024-06-12 10:00:00', 'Objeto 4', 500,     '[]',  '2026-12-01', '2026-12-01']);   // ativa com sessão passada, fora da página
$ins->execute([5, 'R', 'Suspensa',  'Licitação 5', '5/2026', '2027-03-01 10:00:00', 'Objeto 5', 700,     '[]',  '2026-12-01', '2026-12-18']);   // suspensa, não é aberta
$ins->execute([6, 'T', 'Cancelada', 'Licitação 6', '6/2023', '2023-03-01 10:00:00', 'Objeto 6', null,    '[]',  '2026-12-01', '2026-12-18']);
$pdo->prepare("REPLACE INTO siga_extracao VALUES ('ALERJ-LICITACOES','2026-12-18',6,'2026-12-18 03:00:00')")->execute();

$hoje = '2026-12-18';
$d = AlerjLicitacoes::lista('abertas', $hoje);
checa('abertas: só Ativa com sessão de hoje em diante, a mais próxima primeiro (3, 1, 2)', array_column($d['linhas'], 'id'), [3, 1, 2]);
checa('ativas: as 4 ativas, da sessão mais recente para a mais antiga (2, 1, 3, 4)', array_column(AlerjLicitacoes::lista('ativas', $hoje)['linhas'], 'id'), [2, 1, 3, 4]);
checa('suspensas: Suspensa e Cancelada, mais recente primeiro (5, 6)', array_column(AlerjLicitacoes::lista('suspensas', $hoje)['linhas'], 'id'), [5, 6]);
checa('todas: as 6, da sessão mais recente para a mais antiga', array_column(AlerjLicitacoes::lista('todas', $hoje)['linhas'], 'id'), [5, 2, 1, 3, 4, 6]);
checa('filtro desconhecido vale "abertas"', array_column(AlerjLicitacoes::lista('xyz', $hoje)['linhas'], 'id'), [3, 1, 2]);
checa('abertas muda com a data: em 2026-12-21 a licitação 3 (sessão 18/12) e a 1 (20/12) saem', array_column(AlerjLicitacoes::lista('abertas', '2026-12-21')['linhas'], 'id'), [2]);

$por = array_column(AlerjLicitacoes::lista('todas', $hoje)['linhas'], null, 'id');
checa('linha: letra, nome provável inferido, situação, título, processo, sessão, objeto e valor',
    [$por[1]['letra'], $por[1]['modalidade'], $por[1]['situacao'], $por[1]['titulo'], $por[1]['processo'], $por[1]['sessao'], $por[1]['objeto'], $por[1]['valor']],
    ['E', 'Pregão eletrônico', 'Ativa', 'Licitação 1', '1/2026', '2026-12-20 11:00:00', 'Objeto 1', 1000.5]);
checa('linha: documentos com link absoluto para a ALERJ, na ordem da página', $por[1]['documentos'], [
    ['arquivo' => 7001, 'nome' => 'EDITAL TESTE', 'url' => 'https://transparencia.alerj.rj.gov.br/licitacoes/scl/arquivos/7001'],
    ['arquivo' => 7002, 'nome' => 'ANEXO', 'url' => 'https://transparencia.alerj.rj.gov.br/licitacoes/scl/arquivos/7002']]);
checa('sem valor e sem processo ficam nulos', [$por[3]['valor'], $por[3]['processo']], [null, null]);
checa('ainda aparece na página: a visto_ultimo igual ao mais recente', [$por[1]['na_pagina'], $por[4]['na_pagina']], [true, false]);
checa('resumo: 6 no total, 3 abertas, R$ 3.000,50 estimados nas abertas, por modalidade, carga, cobertura', $d['resumo'],
    ['total' => 6, 'abertas' => 3, 'valor_abertas' => 3000.5, 'por_modalidade' => ['C' => 1, 'E' => 2, 'P' => 1, 'R' => 1, 'T' => 1], 'carga' => '2026-12-18',
     'cobertura' => 'Só as 20 primeiras de cada modalidade; o que a página deixou de mostrar fica guardado.', 'carregada' => true]);
checa('resumo não muda com o filtro', AlerjLicitacoes::lista('suspensas', $hoje)['resumo'], $d['resumo']);
checa('modalidade desconhecida vira "Não identificada"', (function () use ($pdo, $ins, $hoje) {
    $ins->execute([7, 'Z', 'Ativa', 'Licitação 7', null, '2027-01-01 10:00:00', 'Objeto 7', null, '[]', '2026-12-01', '2026-12-18']);
    return array_column(AlerjLicitacoes::lista('todas', $hoje)['linhas'], 'modalidade', 'id')[7];
})(), 'Não identificada');
checa('aviso: o texto da especificação com a data da carga', AlerjLicitacoes::aviso('2026-12-18'),
    'Licitações publicadas pela ALERJ no Sistema de Controle de Licitações, lidas em 18/12/2026. A página só deixa ler as 20 primeiras de cada modalidade (a paginação do site responde com erro); o Lupa guarda o que já viu. Não traz vencedor nem CNPJ: é acompanhamento, sem ligação com as empresas nem com o score. O nome da modalidade é inferido do prefixo dos documentos.');
exit($falhas ? 1 : 0);
