<?php
/** Prova em MySQL descartável: DOERJ_PORT=3307 php tests/provar_cobertura.php. */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307), 'nome' => 'doerj_cobertura_teste', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $chave, mixed $padrao = null): mixed { global $cfg; return $chave === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Cobertura.php';
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_cobertura_teste');
$adm->exec('CREATE DATABASE doerj_cobertura_teste CHARACTER SET utf8mb4');
$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void { global $falhas; if ($valor !== $esperado) { $falhas++; echo "FALHA $nome: " . var_export($valor, true) . "\n"; } else { echo "ok $nome\n"; } }
try {
    $pdo = Banco::pdo();
    $migracoes = glob(RAIZ . '/backend/db/[0-9]*.sql'); sort($migracoes);
    foreach ($migracoes as $m) { $pdo->exec((string) file_get_contents($m)); }
    checa('acervo vazio', Cobertura::resumo(), []);
    checa('ano vazio', Cobertura::ano(2024)['totais']['edicoes'], 0);
    $pdo->exec("INSERT INTO edicoes (data_pub,caderno,caderno_slug,sequencia,guid,url_pdf,extraido_em) VALUES ('2026-01-02','Parte I','parte-i',1,'a','https://www.ioerj.com.br/a','2026-01-03'),('2026-01-02','Parte I extra','parte-i',2,'b','https://www.ioerj.com.br/b',NULL),('2026-03-10','Parte I','parte-i',1,'c','https://www.ioerj.com.br/c','2026-03-11'),('2025-12-31','Parte I','parte-i',1,'d','https://www.ioerj.com.br/d',NULL)");
    $pdo->exec("INSERT INTO atos (id,edicao_id,data_pub) VALUES ('a',1,'2026-01-02'),('b',1,'2026-01-02'),('c',NULL,'2026-02-01'),('d',4,'2025-12-31')");
    $r = Cobertura::resumo();
    checa('anos decrescentes', array_column($r, 'ano'), [2026,2025]);
    $d = Cobertura::ano(2026);
    checa('totais sem multiplicar edições por matérias', $d['totais'], ['ano'=>2026,'edicoes'=>3,'dias_observados'=>2,'primeira'=>'2026-01-02','ultima'=>'2026-03-10','pendentes'=>1,'sem_materias'=>2,'atos'=>3,'atos_sem_edicao'=>1]);
    checa('12 meses', count($d['meses']), 12);
    checa('duas edições no mesmo dia', count($d['meses'][1]['edicoes']), 2);
    checa('mês sem observação mantém atos avulsos', [$d['meses'][2]['edicoes'], $d['meses'][2]['atos']], [[],1]);
    checa('fonte preservada', $d['meses'][1]['edicoes'][0]['url_pdf'], 'https://www.ioerj.com.br/a');
    foreach ([0,999,10000] as $ano) { try { Cobertura::ano($ano); checa('ano inválido', false,true); } catch (InvalidArgumentException) { checa('ano inválido',true,true); } }
} finally { $adm->exec('DROP DATABASE doerj_cobertura_teste'); }
exit($falhas ? 1 : 0);
