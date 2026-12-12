<?php
// Bateria de triagem do Painel de Indícios RJ (docs/triagem-bateria.md). Roda NO SERVIDOR, só leitura:
//   scp tools/medir_triagem.php hostgator-fanara:medir_triagem.php
//   ssh hostgator-fanara "php ~/medir_triagem.php; rm -f ~/medir_triagem.php" < dados/triagem/bateria.csv > dados/triagem/resultado.jsonl
// A bateria (casos reais da CGE-RJ reescritos como denúncia) fica em dados/, fora do Git.
// Bateria de triagem: para cada denúncia (CSV pela entrada padrão), faz o que o triador faria no painel de produção
// (busca por termo ou processo, depois a ficha) e extrai o que a ficha mostra. Só leitura. O link de acesso é criado aqui,
// nunca sai do servidor e é revogado ao fim, mesmo em erro.
declare(strict_types=1);
chdir(getenv('HOME') . '/doerj');
require 'app/bootstrap.php';
require 'app/PainelAcesso.php';
$token = PainelAcesso::criar('Bateria de triagem', 'Claude Code', 1, 'bateria-triagem');
$idAcesso = (int) Banco::valor("SELECT MAX(id) FROM painel_acesso WHERE criado_por = 'bateria-triagem'");
register_shutdown_function(static function () use ($idAcesso) { PainelAcesso::revogar($idAcesso, 'bateria-triagem'); fwrite(STDERR, "link revogado\n"); });
$base = 'https://lupalegal.rio';   // o painel saiu do doerj.rio (que responde 301 em /painel); 301 não é resposta
$jar = tempnam(sys_get_temp_dir(), 'bt');
$get = static function (string $url) use ($jar): array {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 90, CURLOPT_FOLLOWLOCATION => false]);
    $t = microtime(true);
    $corpo = (string) curl_exec($c);
    $r = ['status' => curl_getinfo($c, CURLINFO_HTTP_CODE), 'corpo' => $corpo, 's' => round(microtime(true) - $t, 2)];
    curl_close($c);
    return $r;
};
$get($base . '/painel/entrar/' . $token);
unset($token);
$texto = static fn (string $h): string => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#<(script|svg)\b.*?</\1>#s', ' ', $h)), ENT_QUOTES, 'UTF-8')));
$secoes = static function (string $html): array {
    $partes = preg_split('#(?=<h2 id=")#', $html);
    $s = [];
    foreach ($partes as $p) { if (preg_match('#^<h2 id="([^"]+)"#', $p, $m)) { $s[$m[1]] = $p; } }
    return $s;
};
$raizes = static function (string $html): array {
    preg_match_all('#href="/painel/empresa/(\d{8})"#', $html, $m);
    return array_values(array_unique($m[1]));
};
$linhas = array_map(static fn ($l) => str_getcsv($l, ';'), array_filter(explode("\n", stream_get_contents(STDIN))));
$cab = array_shift($linhas);
foreach ($linhas as $l) {
    $d = array_combine($cab, array_pad($l, count($cab), ''));
    $out = ['id' => $d['id'], 'tipo' => $d['tipo'], 'gabarito' => $d['gabarito'], 'tentativas' => []];
    $alvo = null;
    $buscas = [];
    foreach (array_filter(explode('|', $d['termos'])) as $t) { $buscas[] = ['q', $t]; }
    if ($d['processo'] !== '') { $buscas[] = ['processo', $d['processo']]; }
    foreach ($buscas as [$campo, $valor]) {
        $r = $get($base . '/painel/empresas?' . $campo . '=' . rawurlencode($valor));
        $achadas = $raizes($r['corpo']);
        $txt = $texto($r['corpo']);
        $msg = preg_match('/(fora do acervo|nenhum[a]? [^.]*|não está no acervo[^.]*|termo curto[^.]*)/iu', $txt, $mm) ? $mm[1] : '';
        $sancFora = preg_match('#Sanções de empresas fora do acervo \((\d+)\)#u', $txt, $ms) ? (int) $ms[1] : 0;
        $gabNaSancao = $d['gabarito'] !== '' && str_contains(preg_replace('/\D/', '', $txt), $d['gabarito']);
        $rank = $d['gabarito'] !== '' ? array_search($d['gabarito'], $achadas, true) : false;
        $out['tentativas'][] = ['campo' => $campo, 'valor' => $valor, 'status' => $r['status'], 's' => $r['s'], 'n' => count($achadas),
            'rank' => $rank === false ? null : $rank + 1, 'primeiras' => array_slice($achadas, 0, 5), 'msg' => $msg, 'sancoes_fora' => $sancFora,
            'gabarito_no_texto' => $gabNaSancao];
        if ($alvo === null) {
            if ($d['gabarito'] !== '' && $rank !== false) { $alvo = $d['gabarito']; }
            elseif ($d['gabarito'] === '' && $achadas) { $alvo = $achadas[0]; $out['alvo_presumido'] = true; }
        }
    }
    $out['alvo'] = $alvo;
    if ($alvo !== null) {
        $f = $get($base . '/painel/empresa/' . $alvo);
        $s = $secoes($f['corpo']);
        $cont = static function (string $id) use ($s): ?int { return isset($s[$id]) && preg_match('#<h2[^>]*>[^<]*<span class="apoio">\((\d+)\)#', $s[$id], $m) ? (int) $m[1] : (isset($s[$id]) ? -1 : null); };
        $con = $texto(($s['c-con'] ?? '') . ' ' . ($s['c-siga'] ?? ''));
        $orgao = $d['orgao'];
        $fo = $orgao !== '' ? $get($base . '/painel/empresa/' . $alvo . '?orgao=' . rawurlencode($orgao)) : null;
        $tfo = $fo ? $texto($fo['corpo']) : '';
        $citados = null;
        if ($fo && preg_match('#Contratos com ' . preg_quote($orgao, '#') . '(?: \((\d+)\)|: (\d+))#u', $tfo, $mc)) { $citados = (int) ($mc[1] !== '' ? $mc[1] : $mc[2]); }
        elseif ($fo && str_contains($tfo, 'Nenhum contrato com ' . $orgao)) { $citados = 0; }
        $out['ficha'] = [
            'contratos_do_orgao_citado' => $citados,
            'status' => $f['status'], 's' => $f['s'], 'nome' => preg_match('#<h1 class="titulo">([^<]+)#', $f['corpo'], $m) ? html_entity_decode($m[1]) : '',
            'contratos' => $cont('c-con'), 'siga' => $cont('c-siga'), 'orgao_citado_aparece' => $orgao !== '' && stripos($con, $orgao) !== false,
            'inexigibilidade' => substr_count(mb_strtolower($con), 'inexigibilidade'), 'emergencial' => substr_count(mb_strtolower($con), 'emergencia'),
            'sancoes' => $cont('c-san'), 'vinculos' => $cont('c-vin'), 'socios' => $cont('c-soc'), 'linha_tempo' => $cont('c-lt'),
            'servidores_nome_igual' => isset($s['c-srv']), 'doacoes' => $cont('c-doacoes'),
            'fatores' => mb_substr($texto($s['c-fat'] ?? ''), 0, 600), 'receita' => mb_substr($texto($s['c-rec'] ?? ''), 0, 500),
        ];
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE), "\n";
}
@unlink($jar);
