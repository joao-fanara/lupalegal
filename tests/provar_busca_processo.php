<?php
/**
 * Prova que a busca do acervo acha o número de processo em qualquer grafia, em MySQL descartável.
 *
 * O caso: na quebra de linha depois de "SEI-", o extrator junta as partes e o hífen some ("SEI999001/000084/2031").
 * O índice de texto passa a ver "SEI999001" como uma palavra só. Todos os números aqui são inventados.
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
$falhas = 0;
function checa(string $nome, mixed $veio, mixed $espera): void {
    global $falhas; $ok = $veio === $espera; $falhas += (int) !$ok;
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' veio ' . json_encode($veio) . ', esperado ' . json_encode($espera)) . "\n";
}
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_busca_processo_teste');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }

function ato(string $id, string $texto): void {
    Banco::pdo()->prepare("INSERT INTO atos (id, data_pub, ementa) VALUES (?, '2031-01-02', NULL)")->execute([$id]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id, texto) VALUES (?, ?)')->execute([$id, $texto]);
}
$ids = static function (string $q): array {
    $r = Acervo::buscar(['q' => $q]);
    $ids = array_column($r['itens'], 'id');
    sort($ids);
    return $r['total'] === count($ids) ? $ids : ['total diferente dos itens'];
};

// O mesmo processo, em cada grafia que o texto pode trazer.
ato('sei-colado', 'EXTRATO DE TERMO. Processo nº SEI999001/000084/2031. Objeto: apoio.');
ato('sei-hifen', 'EXTRATO DE CONTRATO. Processo nº SEI-999001/000084/2031.');
ato('sei-espaco', "PORTARIA. Processo SEI - 999001/000084/\n2031, publicada.");
// Parecidos, que não podem aparecer.
ato('outro-orgao', 'Processo nº SEI-999002/000084/2031.');
ato('outra-sequencia', 'Processo nº SEI999001/000085/2031.');
ato('outro-ano', 'Processo nº SEI999001/000084/2030.');
ato('digito-a-mais', 'Processo nº SEI-9990011/000084/2031 e SEI-999001/0000841/2031.');
ato('numeros-soltos', 'Lotes 999001, 000084 e 2031 do edital.');
// O formato antigo.
ato('antigo-hifen', 'DESPACHO. Processo nº E-97/003.123/2010. Autorizo.');
ato('antigo-colado', 'DESPACHO. Processo nº E97/003.123/2010. Autorizo.');
ato('antigo-sem-ponto', 'DESPACHO. Processo nº E-97/003123/2010. Autorizo.');
ato('antigo-outra-pasta', 'DESPACHO. Processo nº E-98/003.123/2010. Autorizo.');
ato('antigo-outro-numero', 'DESPACHO. Processo nº E-97/003.124/2010. Autorizo.');
// Número de lei tem ponto onde o processo tem barra.
ato('lei', 'Nos termos da Lei nº 97.004/2010.');
ato('antigo-tres-grupos', 'Consta do E-97/004/2010.');
// O SEI com prefixo de duas casas.
ato('sei-curto', 'Processo nº SEI98/001234/2019.');
ato('sei-curto-outro', 'Processo nº SEI-97/001234/2019.');

$sei = ['sei-colado', 'sei-espaco', 'sei-hifen'];
foreach (['SEI-999001/000084/2031', 'SEI999001/000084/2031', 'SEI - 999001/000084/2031', 'SEI 999001/000084/2031',
          'sei-999001/000084/2031', 'SEI–999001/000084/2031', '999001/000084/2031', '999001 / 000084 / 2031',
          '9990010000842031', 'SEI-9990010000842031'] as $q) {
    checa("SEI: $q", $ids($q), $sei);
}
$antigo = ['antigo-colado', 'antigo-hifen', 'antigo-sem-ponto'];
foreach (['E-97/003.123/2010', 'E97/003.123/2010', 'E - 97/003.123/2010', '97/003.123/2010', 'E-97/003/123/2010', 'E-97/003123/2010'] as $q) {
    checa("antigo: $q", $ids($q), $antigo);
}
foreach (['SEI-98/001234/2019', 'SEI98/001234/2019', '98/001234/2019'] as $q) {
    checa("SEI curto: $q", $ids($q), ['sei-curto']);
}
checa('processo que não existe', $ids('SEI-999001/777777/2031'), []);
checa('processo combina com outro filtro', Acervo::buscar(['q' => 'SEI-999001/000084/2031', 'ano' => '2030'])['total'], 0);

// O que não é processo inteiro continua como era.
checa('palavra comum', count($ids('processo')), 14);
checa('começo de palavra', $ids('autoriz'), ['antigo-colado', 'antigo-hifen', 'antigo-outra-pasta', 'antigo-outro-numero', 'antigo-sem-ponto']);
checa('frase', $ids('EXTRATO DE TERMO'), ['sei-colado']);
checa('número de lei não vira processo', $ids('97.004/2010'), ['lei']);
checa('processo antigo de três grupos', $ids('E97/004/2010'), ['antigo-tres-grupos']);
checa('processo pela metade segue literal', $ids('SEI-999001/000084'), ['sei-hifen']);

echo $falhas ? "$falhas falha(s)\n" : "tudo certo\n";
exit($falhas ? 1 : 0);
