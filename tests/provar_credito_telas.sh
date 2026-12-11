#!/bin/bash
# Render local das views de crédito contra o MySQL de teste (doerj_credito_teste, deixado cheio por tests/provar_credito.php).
cd "$(dirname "$0")/.."
DOERJ_BANCO_TESTE=$(cat tmp/banco-doerj_credito_teste.txt 2>/dev/null) || { echo "rode antes tests/provar_credito.php" >&2; exit 1; }
export DOERJ_BANCO_TESTE
rm -rf tmp/render && mkdir -p tmp/render/config && cp -r app tmp/render/app
grep -v "^<?php" config/config.exemplo.php > /dev/null
cat > tmp/render/config/config.php <<'PHP'
<?php
return ['banco' => ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307), 'nome' => getenv('DOERJ_BANCO_TESTE'), 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''], 'debug' => true, 'ambiente' => 'desenvolvimento'];
PHP
cat > tmp/render/run.php <<'PHP'
<?php
$_SERVER['REQUEST_URI'] = '/creditos'; $_SERVER['HTTP_HOST'] = 'localhost';
require __DIR__ . '/app/bootstrap.php';
require RAIZ . '/app/Credito.php';
set_error_handler(static function (int $nivel, string $mensagem, string $arquivo, int $linha): bool {
    if (!(error_reporting() & $nivel)) { return false; }
    throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
});
$falhas = 0;
function tenta(string $nome, callable $f) {
    global $falhas;
    try { ob_start(); $f(); $h = ob_get_clean(); echo "$nome: ok, " . strlen($h) . " bytes\n"; return $h; }
    catch (Throwable $e) { $falhas++; while (ob_get_level() > 0) ob_end_clean(); echo "$nome: " . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() . "\n"; return ''; }
}
function contem(string $nome, string $html, array $trechos): void {
    global $falhas;
    foreach ($trechos as $trecho) {
        if (!str_contains($html, $trecho)) { $falhas++; echo "$nome: faltou " . $trecho . "\n"; }
    }
}
$h = tenta('lista', fn () => ver('creditos'));
$_GET = ['ano' => '2026', 'uo' => '40430', 'todos' => '1']; tenta('lista filtrada', fn () => ver('creditos'));
$_GET = ['zoom' => '2026']; $hz = tenta('zoom por ano 2026', fn () => ver('creditos'));
contem('zoom 2026', $hz, ['Zoom em 2026', 'Decreto nº 2.002', '5.005', 'soma difere do declarado', 'grafico-credito__svg', 'data-dica=', 'Só a SECTI (UO 40010)', 'grafico.js']);
contem('topo da página', $hz, ['Como ler esta página', 'Os decretos mais recentes', 'id="ultimos"']);
contem('mesmo período', $hz, ['Mesmo período, ano a ano', 'grafico-periodo']);
contem('fontes de recurso', $hz, ['Por fonte de recurso', 'id="fontes"']);
contem('cards e exportações', $hz, ['class="pagina-creditos"', 'class="creditos-cards"', 'Valores por unidade', 'data-label="Publicado"', 'Excel (.xlsx)']);
foreach (['serie', 'zoom', 'secti', 'grupos', 'cobertura', 'decretos'] as $tabela) {
    contem('download ' . $tabela, $hz, ['exportar=' . $tabela, 'formato=csv', 'formato=xlsx']);
}
$dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">' . $hz);
$xp = new DOMXPath($dom);
if ($xp->query('//article[contains(@class,"credito-card")]')->length !== 7) {
    $falhas++; echo "cards: quantidade diferente dos decretos mais total anual\n";
}
if ($xp->evaluate('string(//div[h2="Quanto do Diário foi lido"]//tbody/tr[2]/td[2])') !== '7') {
    $falhas++; echo "cobertura: contagem desapareceu após os gráficos\n";
}
$divergente = $xp->query('//article[.//a[contains(.,"Decreto 5.005")]]')->item(0);
if (!$divergente || $xp->evaluate('string(./dl/div[3]/dd)', $divergente) !== 'R$ 999,00') {
    $falhas++; echo "card divergente: valor declarado não foi preservado\n";
} else {
    foreach ($xp->query('./dl/div[position()>3]/dd', $divergente) as $celula) {
        if (trim($celula->textContent) !== '—') { $falhas++; echo "card divergente: valor não lido virou número\n"; }
    }
}
if (!preg_match('/<svg\b(?=[^>]*class="grafico-credito__svg")[^>]*>.*?<\/svg>/s', $hz, $m)) {
    $falhas++; echo "zoom 2026: SVG não foi renderizado\n";
} elseif (!preg_match('/<a [^>]*coluna--sem-anexo[^>]*><title>Decreto nº 5\.005.*?<\/title>(.*?)<\/a>/s', $m[0], $fa) || preg_match('/<rect fill="#/', $fa[1])) {
    $falhas++; echo "zoom 2026: decreto sem anexo bom deve aparecer só como marca listrada, sem cor de unidade
";
} else {
    $posicoes = [];
    foreach (['2.002', '2.003'] as $numero) {
        $padrao = '/<a [^>]*class="coluna"[^>]*><title>Decreto nº ' . preg_quote($numero, '/') . '.*?<\/title>(.*?)<\/a>/s';
        if (!preg_match($padrao, $m[0], $g) || !preg_match('/<rect fill="[^"]+" x="([\d.]+)"/', $g[1], $x)) {
            $falhas++; echo "zoom 2026: coluna do decreto " . $numero . " não foi encontrada\n";
        } else { $posicoes[] = $x[1]; }
    }
    if (count($posicoes) === 2 && $posicoes[0] === $posicoes[1]) {
        $falhas++; echo "zoom 2026: colunas do mesmo dia se sobrepõem\n";
    }
}
$_GET = ['ano' => '2026', 'uo' => '40430', 'todos' => '1', 'zoom' => '2025'];
$hf = tenta('zoom preservando filtros', fn () => ver('creditos'));
contem('zoom preservando filtros', $hf, ['zoom=2026&amp;ano=2026&amp;uo=40430&amp;todos=1']);
contem('download preservando filtros', $hf, ['exportar=zoom&amp;zoom=2025&amp;formato=xlsx&amp;ano=2026&amp;uo=40430&amp;todos=1']);
$_GET = []; $d = Credito::decreto('2026-04-10-decreto-2');
$h2 = tenta('detalhe', fn () => ver('credito', ['d' => $d]));
$_GET = ['todas' => '1']; tenta('detalhe anexo inteiro', fn () => ver('credito', ['d' => $d]));
$dd = Credito::decreto('2026-07-10-decreto-5'); $_GET = []; $hd = tenta('detalhe divergente', fn () => ver('credito', ['d' => $dd]));
contem('detalhe divergente', $hd, ['A conta: por que este anexo entra', 'Valor declarado no decreto', 'Total impresso no anexo', 'Acréscimo somado dos anexos de crédito', 'Diferença:']);
contem('detalhe verificado: saldo por órgão', $h2, ['Quem recebeu e quem cedeu neste decreto', 'grafico-saldos', 'Ver em tabela']);
$h2c = $h2; contem('detalhe verificado', $h2c, ['A conta: por que este anexo entra', 'bate ao centavo']);
$d3 = Credito::decreto('2026-05-10-decreto-3'); $_GET = []; tenta('detalhe não verificado', fn () => ver('credito', ['d' => $d3]));
Banco::pdo()->beginTransaction();
try {
    Banco::pdo()->exec("INSERT INTO atos (id,tipo,numero,data_pub,ementa) VALUES ('2027-sem-leitura','Decreto','7.007','2027-01-05','ABRE CRÉDITO')");
    Banco::pdo()->exec("INSERT INTO credito_decreto (ato_id,numero,tipo_credito,beneficiario,valor_declarado) VALUES ('2027-sem-leitura','7.007','suplementar','FAPERJ',1)");
    $_GET = ['zoom' => '2027']; $hv = tenta('ano sem anexo bom', fn () => ver('creditos'));
    $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $hv); $xp = new DOMXPath($doc);
    if (trim($xp->evaluate('string(//table[contains(@class,"tabela-credito-zoom")]//tr[@class="linha-total"]/td[last()-4])')) !== '—') {
        $falhas++; echo "ano sem anexo bom: total não lido virou zero\n";
    }
} finally { Banco::pdo()->rollBack(); }
echo (str_contains($h, '4.500') || str_contains($h, '4,5 mil') ? '' : '') . (preg_match('/R\$ [\d.,]+/', $h, $m) ? 'primeiro valor na lista: ' . $m[0] : 'sem valor na lista') . "\n";
exit($falhas === 0 ? 0 : 1);
PHP
php tmp/render/run.php
