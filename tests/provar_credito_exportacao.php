<?php
/** Rodar depois de provar_credito.php. Usa somente doerj_credito_teste, com dados fictícios. */
declare(strict_types=1);
require __DIR__ . '/banco_teste.php';
define('RAIZ', dirname(__DIR__));
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => banco_teste_ler('doerj_credito_teste'), 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $chave, mixed $padrao = null): mixed { global $cfg; return $chave === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Credito.php';
require RAIZ . '/app/CreditoExportacao.php';
require RAIZ . '/app/Planilha.php';
$falhas = 0;
function confere(string $nome, bool $ok): void {
    global $falhas;
    echo ($ok ? 'ok    ' : 'FALHA ') . $nome . "\n";
    if (!$ok) { $falhas++; }
}
$agora = new DateTimeImmutable('2026-10-22T12:00:00-03:00');
$tmp = RAIZ . '/tmp/credito-exportacao';
if (!is_dir($tmp)) { mkdir($tmp, 0777, true); }
foreach (CreditoExportacao::TABELAS as $nome) {
    $t = CreditoExportacao::tabela($nome, ['zoom' => '2026']);
    confere($nome . ': todas as linhas correspondem ao cabeçalho', count(array_filter($t['linhas'],
        static fn (array $l): bool => count($l) !== count($t['cabecalho']))) === 0);
    $arquivo = $tmp . '/' . $nome . '.xlsx';
    file_put_contents($arquivo, Planilha::xlsx($t, $agora));
    $zip = new ZipArchive();
    confere($nome . ': XLSX é ZIP íntegro', $zip->open($arquivo, ZipArchive::CHECKCONS) === true);
    $xmlValido = true;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $doc = new DOMDocument();
        $xmlValido = $doc->loadXML($zip->getFromIndex($i), LIBXML_NONET) && $xmlValido;
    }
    confere($nome . ': partes XML bem formadas', $xmlValido);
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    confere($nome . ': ressalva legal e congelamento do cabeçalho', str_contains($sheet, 'sem valor legal') && str_contains($sheet, 'ySplit="5"'));
    $zip->close();
}
$zoom = CreditoExportacao::tabela('zoom', ['zoom' => '2026']);
$porNumero = array_column($zoom['linhas'], null, 0);
confere('zoom: republicação uma vez e ano correto', array_column($zoom['linhas'], 0) === ['2.002', '2.003', '3.003', '5.005', '6.006', '7.007', 'Total verificado no ano']);
confere('zoom: declarado divergente preservado; por UO, total e acumulado vazios',
    $porNumero['5.005'][3] === 999.0 && count(array_filter(array_slice($porNumero['5.005'], 4, 20), static fn ($v) => $v !== null)) === 0);
confere('zoom: total anual e unidades preservam valores completos', $porNumero['2.002'][6] === 4500.0 && $porNumero['Total verificado no ano'][20] === 5010.0);
$decretos = CreditoExportacao::tabela('decretos', ['ano' => '2025', 'uo' => '40430']);
confere('decretos: ano e UO filtram o arquivo', array_column($decretos['linhas'], 0) === ['1.001'] && $decretos['linhas'][0][4] === 1000.0);
confere('zoom: ano inválido usa o mais recente', CreditoExportacao::tabela('zoom', ['zoom' => '1900'])['linhas'] === $zoom['linhas']);
confere('filtros em formato de lista não quebram o download', CreditoExportacao::tabela('zoom', ['zoom' => ['2025']])['linhas'] === $zoom['linhas']);
confere('ano sem linhas da SECTI exporta só cabeçalhos e contexto', CreditoExportacao::tabela('secti', ['zoom' => '2025'])['linhas'] === []);
$recusou = false;
try { CreditoExportacao::tabela('inexistente', []); } catch (InvalidArgumentException) { $recusou = true; }
confere('montagem recusa tabela desconhecida', $recusou);
$cobertura = CreditoExportacao::tabela('cobertura', []);
confere('cobertura: contagens e valores lidos não somem', $cobertura['linhas'][1] === [2026, 7, 3, 8595.0]);
$secti = CreditoExportacao::tabela('secti', ['zoom' => '2026']);
confere('SECTI: só a UO 40010 e só anexo bom', count($secti['linhas']) === 1 && $secti['linhas'][0][8] === 200.0);
Banco::pdo()->beginTransaction();
try {
    Banco::pdo()->exec("INSERT INTO atos (id,tipo,numero,data_pub,ementa) VALUES ('2027-sem-leitura','Decreto','7.007','2027-01-05','ABRE CRÉDITO')");
    Banco::pdo()->exec("INSERT INTO credito_decreto (ato_id,numero,tipo_credito,beneficiario,valor_declarado) VALUES ('2027-sem-leitura','7.007','suplementar','FAPERJ',1)");
    $semLeitura = CreditoExportacao::tabela('zoom', ['zoom' => '2027']);
    confere('ano inteiro sem anexo bom não produz total zero', $semLeitura['linhas'][0][20] === null && $semLeitura['linhas'][1][20] === null);
} finally { Banco::pdo()->rollBack(); }
$especial = ['titulo' => 'Texto & números', 'contexto' => 'Dados fictícios', 'cabecalho' => ['Código', 'Valor'],
    'moeda' => [1], 'linhas' => [['=CMD(1)', 1.25], ['00123', null], ['texto & < >', 0.0], ['-SUM(1)', -2.5]]];
$csv = Planilha::csv($especial, $agora);
confere('CSV: UTF-8 com BOM, fórmula neutralizada e decimal brasileiro', str_starts_with($csv, "\xEF\xBB\xBF") && str_contains($csv, "'=CMD(1);1,25") && str_contains($csv, "'-SUM(1);-2,50"));
confere('CSV: nulo vazio e zero explícito', str_contains($csv, "00123;\n") && str_contains($csv, ';0,00'));
file_put_contents($tmp . '/especial.xlsx', Planilha::xlsx($especial, $agora));
$zip = new ZipArchive(); $zip->open($tmp . '/especial.xlsx');
$doc = new DOMDocument(); $doc->loadXML($zip->getFromName('xl/worksheets/sheet1.xml'), LIBXML_NONET);
$xp = new DOMXPath($doc); $xp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
confere('XLSX: dinheiro é número, não texto formatado', $xp->evaluate('string(//s:c[@r="B6"]/s:v)') === '1.25');
confere('XLSX: texto-fórmula e código com zero inicial continuam texto', $xp->evaluate('string(//s:c[@r="A6"]/s:is/s:t)') === '=CMD(1)'
    && $xp->evaluate('string(//s:c[@r="A7"]/s:is/s:t)') === '00123' && $xp->query('//s:f')->length === 0);
confere('XLSX: zero real, negativo e célula vazia distintos', $xp->evaluate('string(//s:c[@r="B8"]/s:v)') === '0.0'
    && $xp->evaluate('string(//s:c[@r="B9"]/s:v)') === '-2.5' && $xp->query('//s:c[@r="B7"]/s:v')->length === 0);
$zip->close();
echo $falhas ? "$falhas falha(s)\n" : "Exportações: tudo certo\n";
exit($falhas ? 1 : 0);
