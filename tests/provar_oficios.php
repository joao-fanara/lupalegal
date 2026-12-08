<?php
/**
 * Prova as medidas do painel "Ofícios" contra um MySQL de verdade.
 *
 *     DOERJ_PORT=3307 php tests/provar_oficios.php
 *
 * Cria e APAGA o banco `doerj_oficios_teste`. Só dados fictícios.
 */
declare(strict_types=1);

define('RAIZ', dirname(__DIR__));
$cfg = [
    'host' => getenv('DOERJ_HOST') ?: '127.0.0.1',
    'porta' => (int) (getenv('DOERJ_PORT') ?: 3306),
    'nome' => 'doerj_oficios_teste',
    'usuario' => getenv('DOERJ_USER') ?: 'root',
    'senha' => getenv('DOERJ_SENHA') ?: '',
];
function config_valor(string $chave, mixed $padrao = null): mixed
{
    global $cfg;
    return $chave === 'banco' ? $cfg : $padrao;
}
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Pessoal.php';
require RAIZ . '/app/Oficios.php';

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

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_oficios_teste');
$adm->exec('CREATE DATABASE doerj_oficios_teste CHARACTER SET utf8mb4');
$pdo = Banco::pdo();
$migracoes = glob(RAIZ . '/backend/db/[0-9]*.sql');
sort($migracoes);
foreach ($migracoes as $m) {
    $pdo->exec((string) file_get_contents($m));
}

function ato(string $id, string $data, ?string $entidade, string $texto = '', string $tipo = 'Extrato'): void
{
    Banco::pdo()->prepare("INSERT INTO atos (id, tipo, numero, data_pub, entidade_sistema, ementa) VALUES (:i, :t, '1', :d, :e, 'x')")
        ->execute(['i' => $id, 't' => $tipo, 'd' => $data, 'e' => $entidade]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id, texto) VALUES (:i, :x)')->execute(['i' => $id, 'x' => $texto]);
}
function prazo(string $ato, int $ordem, string $instr, ?string $proc, ?string $fim, ?string $valor = 'R$ 10,00'): void
{
    Banco::pdo()->prepare(
        "INSERT INTO ato_prazo (ato_id, ordem, instrumento, partes, objeto, valor, processo, assinatura, fim, como)"
        . " VALUES (:a, :o, :i, 'Secretaria de Estado de Ciência, Tecnologia e Inovação e EMPRESA FICTICIA', 'objeto', :v, :p, '2026-02-01', :f, 'explicito')"
    )->execute(['a' => $ato, 'o' => $ordem, 'i' => $instr, 'v' => $valor, 'p' => $proc, 'f' => $fim]);
}

ato('2026-03-01-e1', '2026-03-01', 'secti', 'fiscal de contrato designado; dispensa de licitação');
ato('2026-03-02-e2', '2026-03-02', 'secti', 'termo de rescisão contratual; inexigibilidade');
ato('2026-03-03-e3', '2026-03-03', null, 'fiscal de contrato de órgão fora do sistema');
ato('2025-12-01-e4', '2025-12-01', 'secti', 'fiscal de contrato do ano passado');
ato('2026-04-01-d1', '2026-04-01', 'faperj', 'abre crédito suplementar', 'Decreto');
prazo('2026-03-01-e1', 0, 'Contrato nº 001/2026', 'SEI-1/2026', '2026-11-30');
prazo('2026-03-01-e1', 1, '1º Termo Aditivo ao Contrato nº 001/2026', 'SEI-1/2026', '2027-02-28');
prazo('2026-03-02-e2', 0, 'Convênio nº 002/2026', 'SEI-2/2026', '2027-01-15', null);
prazo('2026-03-02-e2', 1, 'Termo de Compromisso de Estágio de Letras', 'SEI-3/2026', '2026-12-31');
prazo('2026-03-02-e2', 2, 'Termo de Cooperação nº 003/2026', 'SEI-4/2026', '2028-01-01');
prazo('2026-03-03-e3', 0, 'Contrato nº 009/2026', 'SEI-9/2026', '2026-11-01');          // fora do sistema: não conta
prazo('2025-12-01-e4', 0, 'Contrato nº 008/2025', 'SEI-8/2025', '2026-12-01');          // antes de 2026: não conta
$pdo->exec("INSERT INTO edicoes (data_pub, caderno, caderno_slug, sequencia, guid, url_pdf) VALUES ('2026-04-01', 'Parte I', 'parte-i', 1,"
    . " '00000000-0000-0000-0000-000000000009', 'https://www.ioerj.com.br/x')");
$ed = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO credito_linha (edicao_id, ato_id, anexo, tipo, pagina, programa, uo, natureza, sentido, valor) VALUES ("
    . "$ed, '2026-04-01-d1', 1, 'credito', 1, '40001.01.001.0001.0001', '40001', '3390', 'acrescimo', 1.50)");

$m = Oficios::medidas('2026-01-01');
checa('instrumentos só do sistema e do ano', $m['instrumentos'], 5);
checa('extratos distintos', $m['extratos'], 2);
checa('processos distintos', $m['processos'], 4);
checa('contrato', $m['tipos']['contrato'], ['instrumentos' => 1, 'extratos' => 1]);
checa('aditivo', $m['tipos']['aditivo'], ['instrumentos' => 1, 'extratos' => 1]);
checa('convênio', $m['tipos']['convenio']['instrumentos'], 1);
checa('estágio fica separado de outros', [$m['tipos']['estagio']['instrumentos'], $m['tipos']['outros']['instrumentos']], [1, 1]);
checa('campo valor só conta o preenchido', $m['campos']['valor'], 4);
checa('janela: último instrumento de cada processo (SEI-1, 2, 3 e 8 vencem na janela; o de 2025 conta)', $m['janela'], 4);
checa('janela bruta: contrato, aditivo, convênio, estágio e o de 2025', $m['janela_bruto'], 5);
checa('fiscal: só matérias do sistema e do ano', $m['fiscal'], 1);
checa('dispensa', $m['dispensa'], 1);
checa('inexigibilidade', $m['inexigibilidade'], 1);
checa('rescisão', $m['rescisao'], 1);
checa('decreto de crédito suplementar', $m['credito_decretos'], 1);
checa('linhas de crédito', [$m['credito_linhas'], $m['credito_atos']], [1, 1]);
checa('pessoal começa zerado', $m['pessoal'], ['candidato' => 0, 'conferido' => 0, 'nomeacao' => 0, 'exoneracao' => 0]);

@unlink(sys_get_temp_dir() . '/doerj-cache/oficios-2026-01-01.json');
$c1 = Oficios::medidasEmCache('2026-01-01', 3600);
ato('2026-05-01-e5', '2026-05-01', 'secti', 'fiscal de contrato novo');
checa('cache: a segunda leitura repete a primeira', Oficios::medidasEmCache('2026-01-01', 3600)['fiscal'], $c1['fiscal']);
checa('cache: forçar recalcula', Oficios::medidasEmCache('2026-01-01', 3600, true)['fiscal'], $c1['fiscal'] + 1);

echo $falhas === 0 ? "tudo certo\n" : "$falhas FALHA(S)\n";
exit($falhas === 0 ? 0 : 1);
