<?php
/** Prova a família de atos (Acervo::familia) em MySQL descartável; nunca usa config/config.php ou banco de produção. */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => 'doerj_familia_teste', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
$falhas = 0;
function checa(string $nome, bool $ok): void { global $falhas; if (!$ok) {$falhas++;} echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; }
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_familia_teste');
$adm->exec('CREATE DATABASE doerj_familia_teste CHARACTER SET utf8mb4');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }

function ato(string $id, string $pub): void {
    Banco::pdo()->prepare('INSERT INTO atos (id,tipo,numero,ano,data_pub) VALUES (?,?,?,?,?)')
        ->execute([$id, 'Decreto', substr($id, -3), (int) substr($pub, 0, 4), $pub]);
}
function rel(string $de, ?string $para, string $tipo = 'Altera', int $externo = 0): void {
    Banco::pdo()->prepare('INSERT INTO ato_relacoes (ato_id,tipo_relacao,ato_destino_texto,ato_destino_id,externo) VALUES (?,?,?,?,?)')
        ->execute([$de, $tipo, 'alvo', $para, $externo]);
}

// Cadeia de três (c altera b, b altera a), com ciclo (a altera c) e uma citação.
foreach (['a01' => '2020-01-01', 'b02' => '2021-01-01', 'c03' => '2022-01-01', 'd04' => '2023-01-01',
          'sozinho' => '2024-01-01', 'par1' => '2024-02-01', 'par2' => '2024-03-01', 'externo' => '2024-04-01'] as $id => $pub) { ato($id, $pub); }
rel('b02', 'a01'); rel('c03', 'b02'); rel('a01', 'c03');      // ciclo: tem de terminar
rel('d04', 'a01', 'Cita');                                     // citação não junta
rel('par2', 'par1', 'Revoga');
rel('externo', null, 'Regulamenta', 1);                        // alvo fora do acervo

$f = Acervo::familia('a01');
$ids = array_column($f['atos'], 'id');
checa('cadeia com ciclo termina e traz os três', $f['total'] === 3 && count($ids) === 3);
checa('ordem do tempo, mais novo primeiro', $ids === ['c03', 'b02', 'a01']);
checa('citação não puxa o ato citante para a família', !in_array('d04', $ids, true));
checa('a partir de qualquer ponto da cadeia a família é a mesma',
    Acervo::familia('c03')['total'] === 3 && Acervo::familia('b02')['total'] === 3);
checa('ligações entre membros vêm junto', count($f['ligacoes']['c03'] ?? []) === 1 && $f['ligacoes']['c03'][0]['ato_destino_id'] === 'b02');
checa('ato sem ligação resolvida tem família vazia', Acervo::familia('sozinho')['total'] === 0 && Acervo::familia('externo')['total'] === 0);
checa('um par é família de dois (a tela só mostra a partir de três)', Acervo::familia('par1')['total'] === 2);
checa('ato que só cita não tem família', Acervo::familia('d04')['total'] === 0);

// Estrela: um decreto alterado 70 vezes. O corte mostra os mais recentes e o próprio ato.
ato('hub001', '2010-01-01');
for ($i = 1; $i <= 70; $i++) { $id = sprintf('sat%03d', $i); ato($id, date('Y-m-d', strtotime("2011-01-01 +$i days"))); rel($id, 'hub001'); }
$h = Acervo::familia('hub001', 10);
checa('estrela: total real, lista cortada', $h['total'] === 71 && count($h['atos']) === 10);
checa('estrela: o ato consultado fica mesmo sendo o mais antigo e com o corte', in_array('hub001', array_column($h['atos'], 'id'), true));
$s = Acervo::familia('sat001', 10);
checa('estrela vista de um satélite: total real e o próprio satélite no corte', in_array('sat001', array_column($s['atos'], 'id'), true) && $s['total'] === 71);
exit($falhas ? 1 : 0);
