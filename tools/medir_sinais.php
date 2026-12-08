<?php
// Bateria 2 de triagem (docs/triagem-bateria.md): para cada caso de dados/triagem/sinais.jsonl (sorteado em produção por sinal),
// abre a ficha do painel e mede ONDE a evidência da alegação aparece: no bloco "Para a triagem" (topo), só mais abaixo na ficha,
// ou em lugar nenhum. Roda NO SERVIDOR, só leitura; o link de acesso é criado aqui e revogado ao fim.
//   scp tools/medir_sinais.php hostgator-fanara:medir_sinais.php
//   ssh hostgator-fanara "php ~/medir_sinais.php; rm -f ~/medir_sinais.php" < dados/triagem/sinais.jsonl > dados/triagem/sinais-resultado.jsonl
declare(strict_types=1);
chdir(getenv('HOME') . '/doerj');
require 'app/bootstrap.php';
require 'app/PainelAcesso.php';
$token = PainelAcesso::criar('Bateria de sinais', 'Claude Code', 1, 'bateria-sinais');
$idAcesso = (int) Banco::valor("SELECT MAX(id) FROM painel_acesso WHERE criado_por = 'bateria-sinais'");
register_shutdown_function(static function () use ($idAcesso) { PainelAcesso::revogar($idAcesso, 'bateria-sinais'); fwrite(STDERR, "link revogado\n"); });
$jar = tempnam(sys_get_temp_dir(), 'bs');
$get = static function (string $url) use ($jar): string {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 90]);
    $r = (string) curl_exec($c); curl_close($c); return $r;
};
$get('https://doerj.rio/painel/entrar/' . $token);
unset($token);
$texto = static fn (string $h): string => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#<(script|svg|template)\b.*?</\1>#s', ' ', $h)), ENT_QUOTES, 'UTF-8')));
$secao = static function (string $html, string $id): string {
    return preg_match('#<h2 id="' . $id . '".*?(?=<h2 id="|$)#s', $html, $m) ? $m[0] : '';
};
// Evidência procurada por sinal: [regex no texto, seção da ficha onde ela mora]. Nos falsos, a evidência é a que DESMENTE.
$regras = [
    'socio_mesmo_orgao' => ['/dono em comum|sócio nas duas|mesmo dono/iu', 'c-vin'],
    'contato_mesmo_orgao' => ['/mesmo (endereço|telefone|e-mail)|mesmo grupo/iu', 'c-vin'],
    'recem_aberta' => ['/aberto menos de 12 meses|recém|abertura em \d{2}\/\d{2}\/\d{4}/iu', 'c-fat'],
    'sancao_vigente' => ['/\d+ vigentes?\b/u', 'c-san'],
    'sucessao' => ['/sucess/iu', 'c-fat'],
    'situacao' => ['/baixada|inapta|suspensa|nula/iu', 'c-rec'],
    'doacao' => ['/doa(ção|ções|dor)/iu', 'c-doacoes'],
    'saida_apos_sancao' => ['/sa(í|i)u .{0,40}depois do início de uma sanção|saída de sócio/iu', 'c-lt'],
    'falso_recem_aberta' => ['/abertura em \d{2}\/\d{2}\/\d{4}/u', 'c-rec'],
    'falso_vinculo' => ['/nenhum vínculo com outras contratadas/u', 'c-vin'],
];
foreach (array_filter(explode("\n", stream_get_contents(STDIN))) as $l) {
    $c = json_decode($l, true);
    [$re, $sec] = $regras[$c['sinal']];
    $html = $get('https://doerj.rio/painel/empresa/' . $c['raiz']);
    $tri = $texto($secao($html, 'c-tri'));
    $alvo = $texto($secao($html, $sec));
    $todo = $texto($html);
    $pos = preg_match($re, $todo, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : null;
    echo json_encode(['sinal' => $c['sinal'], 'raiz' => $c['raiz'], 'no_bloco' => (bool) preg_match($re, $tri), 'na_secao' => (bool) preg_match($re, $alvo),
        'em_algum_lugar' => $pos !== null, 'posicao_rel' => $pos !== null ? round($pos / max(1, strlen($todo)), 2) : null,
        'bloco' => mb_substr($tri, 0, 400)], JSON_UNESCAPED_UNICODE), "\n";
}
@unlink($jar);
