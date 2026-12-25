<?php
/**
 * Prova PncpPublicacao (art. 94, indicador do órgão fora do score) num MySQL descartável (porta 3307 por padrão).
 * A página do painel e o aviso na ficha do contrato são provados em provar_painel_http.php.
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
require RAIZ . '/app/Mapa.php';
require RAIZ . '/app/PncpPublicacao.php';
$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_pncp_publicacao_teste');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }

// atraso(): puro, com fim de semana e feriado nacional (Tiradentes 21/04/2026 e Dia do Trabalho 01/05/2026 caem em dias úteis).
$a = static fn (string $ass, string $pub): array => PncpPublicacao::atraso(['assinatura' => $ass, 'publicacao' => $pub]);
checa('atraso: 10 dias úteis é no prazo', $a('2026-05-04', '2026-05-18 10:00:00'), ['dias' => 10, 'status' => 'no_prazo']);
checa('atraso: 11 dias úteis é fora se direta', $a('2026-05-04', '2026-05-19'), ['dias' => 11, 'status' => 'fora_se_direta']);
checa('atraso: 20 dias úteis ainda é fora se direta', $a('2026-05-04', '2026-06-01'), ['dias' => 20, 'status' => 'fora_se_direta']);
checa('atraso: 21 dias úteis é fora', $a('2026-05-04', '2026-06-02'), ['dias' => 21, 'status' => 'fora']);
checa('atraso: publicação antes da assinatura é inconsistente', $a('2026-05-04', '2026-05-01'), ['dias' => null, 'status' => 'inconsistente']);
checa('atraso: mesmo dia é 0 e no prazo', $a('2026-05-04', '2026-05-04 23:59:59'), ['dias' => 0, 'status' => 'no_prazo']);
checa('atraso: sexta para segunda conta 1 (fim de semana não conta)', $a('2026-05-08', '2026-05-11')['dias'], 1);
checa('atraso: feriado nacional não conta (Tiradentes)', $a('2026-04-17', '2026-04-22')['dias'], 2);
checa('atraso: feriado e fim de semana juntos', $a('2026-04-20', '2026-05-05')['dias'], 9);
checa('atraso: sem data devolve nulos', PncpPublicacao::atraso(['assinatura' => null, 'publicacao' => '2026-05-01']), ['dias' => null, 'status' => null]);
checa('atraso: fevereiro inválido não vira alerta', $a('2026-02-29', '2026-04-01'), ['dias' => null, 'status' => null]);
checa('atraso: dia impossível na assinatura', $a('2026-02-30', '2026-04-01'), ['dias' => null, 'status' => null]);
checa('atraso: mês impossível não lança exceção', $a('2026-13-01', '2027-02-01'), ['dias' => null, 'status' => null]);
checa('atraso: data impossível na publicação', $a('2026-02-01', '2026-02-30'), ['dias' => null, 'status' => null]);
checa('atraso: sufixo malformado não vira data válida', $a('2026-07-06', '2026-07-15x'), ['dias' => null, 'status' => null]);
checa('atraso: horário impossível não vira data válida', $a('2026-07-06', '2026-07-15 25:30:00'), ['dias' => null, 'status' => null]);
checa('atraso: bissexto válido é preservado', $a('2024-02-28', '2024-02-29'), ['dias' => 1, 'status' => 'no_prazo']);
checa('atraso: formato ISO com hora e fração válido', $a('2026-07-06', '2026-07-15T10:30:00.123'), ['dias' => 7, 'status' => 'no_prazo']);
checa('link: número de controle de contrato vira link do PNCP, sem zeros à esquerda', PncpPublicacao::link('42498600000171-2-005263/2026'), 'https://pncp.gov.br/app/contratos/42498600000171/2026/5263');
checa('link: formato desconhecido não gera link', PncpPublicacao::link('42498600000171-1-005263/2026'), null);

// Fora do score: nenhum fator de publicação no PNCP em PESOS nem PESOS_CONTRATO.
$chaves = array_merge(array_keys(Empresas::PESOS), array_keys(Empresas::PESOS_CONTRATO));
checa('fora do score: nenhum fator do art. 94 nos pesos', array_values(array_filter($chaves, static fn ($k) => (bool) preg_match('/art94|pncp_pub|publicacao_pncp|fora_do_prazo/i', (string) $k))), []);

function contrato(string $n, string $tipo, string $unidade, ?string $proc, string $ass, string $pub): void {
    Banco::pdo()->prepare('INSERT INTO pncp_contrato (numero_controle,tipo,processo,processo_digitos,unidade_nome,fornecedor_nome,objeto,assinatura,publicacao,coletado) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$n, $tipo, $proc, $proc === null ? null : preg_replace('/\D/', '', $proc), $unidade, 'EMPRESA LTDA', str_repeat('objeto longo ', 30), $ass, $pub, '2026-11-27 06:00:00']);
}
$T = PncpPublicacao::TIPO;
$pre = '42498600000171-2-';
contrato($pre . '000001/2026', $T, 'UNIDADE A', 'SEI-260001/000123/2026', '2026-05-04', '2026-05-18 10:00:00');   // 10
contrato($pre . '000002/2026', $T, 'UNIDADE A', 'SEI-260001/000124/2026', '2026-05-04', '2026-05-19 10:00:00');   // 11
contrato($pre . '000003/2026', $T, 'UNIDADE A', 'SEI-260001/000125/2026', '2026-05-04', '2026-06-02 10:00:00');   // 21
contrato($pre . '000004/2026', 'Empenho', 'UNIDADE A', 'SEI-260001/000126/2026', '2026-05-04', '2026-09-02 10:00:00');   // outro tipo: fora
contrato($pre . '000005/2023', $T, 'UNIDADE A', 'SEI-260001/000127/2023', '2023-05-04', '2023-09-02 10:00:00');   // antes de 2024: fora
contrato($pre . '000006/2026', $T, 'UNIDADE B', 'SEI-260001/000123/2026', '2026-05-04', '2026-07-01 10:00:00');   // >20 (e mesmo processo da A/1)
contrato($pre . '000007/2026', $T, 'UNIDADE B', 'SEI-260001/000130/2026', '2026-05-04', '2026-08-03 10:00:00');   // >20, mais atrasado
contrato($pre . '000008/2026', $T, 'UNIDADE B', 'SEI-260001/000131/2026', '2026-05-04', '2026-05-01 10:00:00');   // inconsistente
contrato($pre . '000009/2026', $T, 'UNIDADE B', null, '2026-05-04', '2026-05-05 10:00:00');                      // 1, sem processo

$u = PncpPublicacao::porUnidade();
checa('porUnidade: ordenado por mais de 20 desc (B antes de A)', array_column($u, 'unidade'), ['UNIDADE B', 'UNIDADE A']);
checa('porUnidade: B agrega', array_intersect_key($u[0], array_flip(['total', 'ate10', 'de11a20', 'mais20', 'inconsistentes'])), ['total' => 4, 'ate10' => 1, 'de11a20' => 0, 'mais20' => 2, 'inconsistentes' => 1]);
checa('porUnidade: A agrega (só termo inicial, só de 2024 em diante)', array_intersect_key($u[1], array_flip(['total', 'ate10', 'de11a20', 'mais20', 'inconsistentes'])), ['total' => 3, 'ate10' => 1, 'de11a20' => 1, 'mais20' => 1, 'inconsistentes' => 0]);
checa('porUnidade: mediana de A (10, 11, 21) é 11', $u[1]['mediana'], 11.0);
checa('porUnidade: o desde muda o universo (2023 entra)', array_sum(array_column(PncpPublicacao::porUnidade('2023-01-01'), 'total')), 8);

$at = PncpPublicacao::atrasadosDaUnidade('UNIDADE B');
checa('atrasadosDaUnidade: só os de mais de 20, o mais atrasado primeiro, com link', array_map(static fn ($r) => [$r['numero_controle'], $r['link']], $at),
    [[$pre . '000007/2026', 'https://pncp.gov.br/app/contratos/42498600000171/2026/7'], [$pre . '000006/2026', 'https://pncp.gov.br/app/contratos/42498600000171/2026/6']]);
checa('atrasadosDaUnidade: objeto curto', mb_strlen($at[0]['objeto']) <= 161, true);
checa('atrasadosDaUnidade: o limite vale', count(PncpPublicacao::atrasadosDaUnidade('UNIDADE B', 1)), 1);
checa('atrasadosDaUnidade: unidade desconhecida', PncpPublicacao::atrasadosDaUnidade('NAO EXISTE'), []);

$p = PncpPublicacao::doProcesso('SEI-260001/000123/2026');
checa('doProcesso: casa por dígitos (formatos diferentes) e traz o atraso', array_map(static fn ($r) => [$r['numero_controle'], $r['status']], $p),
    [[$pre . '000001/2026', 'no_prazo'], [$pre . '000006/2026', 'fora']]);
checa('doProcesso: só dígitos também casa', count(PncpPublicacao::doProcesso('2600010001232026')), 2);
checa('doProcesso: processo sem registro e vazio', [PncpPublicacao::doProcesso('SEI-999999/000001/2026'), PncpPublicacao::doProcesso('')], [[], []]);

exit($falhas ? 1 : 0);
