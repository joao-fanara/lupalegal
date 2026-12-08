<?php
/**
 * Prova o filtro de entidade com a tabela ato_entidade_cargo (migração 034) em MySQL
 * descartável; nunca usa config/config.php nem banco de produção.
 *
 * O caso real: a lista do Governador que nomeou a secretária de CT&I e um diretor
 * do CECIERJ ficou "cecierj" e sumia do filtro "SECTI" da busca.
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => 'doerj_entidade_cargo_teste', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
$falhas = 0;
function checa(string $nome, bool $ok): void { global $falhas; if (!$ok) {$falhas++;} echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; }
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_entidade_cargo_teste');
$adm->exec('CREATE DATABASE doerj_entidade_cargo_teste CHARACTER SET utf8mb4');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }

function ato(string $id, ?string $entidade, string $texto): void {
    Banco::pdo()->prepare('INSERT INTO atos (id, ano, data_pub, entidade_sistema, orgao) VALUES (?, 2026, ?, ?, ?)')
        ->execute([$id, '2026-10-0' . (strlen($id) % 9 + 1), $entidade, 'Atos do Governador']);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id, texto) VALUES (?, ?)')->execute([$id, $texto]);
}
function cargo(string $id, string $entidade, int $n): void {
    Banco::pdo()->prepare('INSERT INTO ato_entidade_cargo (ato_id, entidade, decisoes) VALUES (?, ?, ?)')->execute([$id, $entidade, $n]);
}

ato('lista', 'cecierj', 'NOMEAR FULANA para o cargo de Secretária de Estado da Secretaria de Estado de Ciência. NOMEAR BELTRANO, CECIERJ.');
cargo('lista', 'secti', 2);
cargo('lista', 'cecierj', 1);
ato('proprio', 'secti', 'NOMEAR CICLANO, do Gabinete do Secretário.');
ato('subsecretaria', 'subinov', 'NOMEAR FULANO, da SUBINOV.');
ato('faetec', 'faetec', 'NOMEAR JOANA, da FAETEC, vinculada à Secretaria de Estado de Ciência.');
cargo('faetec', 'faetec', 1);
ato('fusao', null, 'NOMEAR FULANO DA FUSAO, da SEDEICSCTI.');

$ids = static fn (array $f): array => array_column(Acervo::buscar($f + ['q' => '', 'natureza' => '', 'ramo' => '', 'tipo' => '',
    'cti' => '', 'tac' => '', 'status' => '', 'de' => '', 'ate' => '', 'ano' => '', 'orgao' => '', 'ordem' => '', 'dir' => ''])['itens'], 'id');

$secti = $ids(['entidade' => 'secti']);
sort($secti);
checa('SECTI traz a lista do Governador classificada como CECIERJ, por ter cargo da SECTI', in_array('lista', $secti, true));
checa('SECTI continua trazendo a matéria da própria pasta e a da subsecretaria', in_array('proprio', $secti, true) && in_array('subsecretaria', $secti, true));
checa('SECTI não traz a FAETEC que só cita a secretaria como vinculante', !in_array('faetec', $secti, true));
checa('SECTI não traz a SEDEICSCTI', !in_array('fusao', $secti, true));
checa('SECTI dá exatamente três matérias', $secti === ['lista', 'proprio', 'subsecretaria']);

$cecierj = $ids(['entidade' => 'cecierj']);
checa('CECIERJ continua com a lista (classificação e cargo)', $cecierj === ['lista']);
$faetec = $ids(['entidade' => 'faetec']);
checa('FAETEC segue só com a dela', $faetec === ['faetec']);

[$sql, $par] = Acervo::ondeEntidade('secti');
checa('sem cargo, o filtro fica só na classificação (contratos, acordos, prazos)', !str_contains($sql, 'ato_entidade_cargo') && $par === []);

Banco::pdo()->exec("DELETE FROM atos WHERE id = 'lista'");
checa('apagar a matéria apaga as linhas de cargo (chave estrangeira em cascata)',
    (int) Banco::pdo()->query("SELECT COUNT(*) FROM ato_entidade_cargo WHERE ato_id = 'lista'")->fetchColumn() === 0);

$adm->exec('DROP DATABASE IF EXISTS doerj_entidade_cargo_teste');
echo $falhas ? "$falhas falha(s)\n" : "tudo certo\n";
exit($falhas ? 1 : 0);
