<?php
/**
 * Prova a leitura da sanção na assinatura (RF-NAR-1, AD-NAR-1) sem banco: eventos em ordem, data usada e leitura pela outra data.
 *     php tests/provar_narrativa.php
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Empresas.php';

$falhas = 0;
$checa = static function (string $nome, bool $ok) use (&$falhas): void { if (!$ok) { $falhas++; } echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; };
$base = ['inicio' => '2025-10-03', 'fim' => '2025-11-21', 'assinatura' => '2025-10-06', 'publicacao' => '2025-12-08', 'base' => 'assinatura',
    'tipo' => 'Suspensão', 'fonte' => 'SIGA', 'orgao' => 'SEPLAG', 'origem' => 'diario'];
$datas = static fn(array $l): array => array_column($l['eventos'], 0);
$usadas = static fn(array $l): array => array_values(array_column(array_filter($l['eventos'], static fn($e) => $e[3]), 0));

// Caso do estudo: sanção 03/10 a 21/11, assinatura 06/10, publicação 08/12.
$l = Empresas::leituraSancaoAssinatura($base);
$checa('caso do estudo: eventos em ordem cronológica (início, assinatura, fim, publicação)', $datas($l) === ['2025-10-03', '2025-10-06', '2025-11-21', '2025-12-08']);
$checa('caso do estudo: só a assinatura é a data usada', $usadas($l) === ['2025-10-06']);
$checa('caso do estudo: a outra data cita o fim em 21/11/2025 e a publicação em 08/12/2025',
    $l['outra_data'] === 'Pela data de publicação (08/12/2025), o intervalo já tinha terminado em 21/11/2025.');
$checa('caso do estudo: a frase diz que a assinatura cai no intervalo, com as datas em dd/mm/aaaa',
    str_contains($l['frase'], 'assinatura indicada pelo painel, 06/10/2025') && str_contains($l['frase'], 'de 03/10/2025 a 21/11/2025'));

// Publicação também dentro do intervalo; antes do início.
$l2 = Empresas::leituraSancaoAssinatura(['publicacao' => '2025-11-01'] + $base);
$checa('publicação também dentro: "A publicação também cai dentro do intervalo."', $l2['outra_data'] === 'A publicação também cai dentro do intervalo.');
$l3 = Empresas::leituraSancaoAssinatura(['publicacao' => '2025-09-01'] + $base);
$checa('publicação antes do início: o intervalo ainda não tinha começado', str_contains((string) $l3['outra_data'], 'ainda não tinha começado') && str_contains((string) $l3['outra_data'], '03/10/2025'));

// Sem assinatura lida: vale a primeira publicação.
$sem = Empresas::leituraSancaoAssinatura(['assinatura' => null, 'base' => 'publicacao', 'publicacao' => '2025-11-10'] + $base);
$checa('sem assinatura: só início, publicação e fim, a publicação é a usada, e a outra data avisa', $datas($sem) === ['2025-10-03', '2025-11-10', '2025-11-21']
    && $usadas($sem) === ['2025-11-10'] && $sem['outra_data'] === 'Sem data de assinatura lida: o painel usou a primeira publicação.');

// Sanção sem data final: nenhum evento de fim e a frase diz "sem data final".
$sf = Empresas::leituraSancaoAssinatura(['fim' => null] + $base);
$checa('sanção sem fim: nenhum evento de fim e a frase diz que não há data final', $datas($sf) === ['2025-10-03', '2025-10-06', '2025-12-08']
    && str_contains($sf['frase'], 'não tem data final') && str_contains((string) $sf['outra_data'], 'também cai dentro'));

// Contrato só no SIGA: a contratação é a data usada e não há outra data.
$sg = Empresas::leituraSancaoAssinatura(['assinatura' => null, 'publicacao' => '2025-10-20', 'base' => 'contratacao', 'origem' => 'siga'] + $base);
$checa('SIGA: a contratação é a data usada, rotulada como SIGA, e não há outra data', $usadas($sg) === ['2025-10-20'] && $sg['outra_data'] === null
    && in_array('Contratação registrada no SIGA', array_column($sg['eventos'], 1), true) && !in_array('Primeira publicação no Diário', array_column($sg['eventos'], 1), true));

// Intervalo de sanção em palavras (RF-NAR-4): nunca "— a —".
require dirname(__DIR__) . '/app/Views/painel/_pecas.php';
$checa('pn_intervalo_sancao: de X a Y; a partir de X, sem data final; até Y; datas não informadas na fonte',
    [pn_intervalo_sancao('2025-10-03', '2025-11-21'), pn_intervalo_sancao('2025-10-03', null), pn_intervalo_sancao(null, '2025-11-21'), pn_intervalo_sancao(null, null)]
    === ['de 03/10/2025 a 21/11/2025', 'a partir de 03/10/2025, sem data final', 'até 21/11/2025', 'datas não informadas na fonte']);

// A rota é fixa, mesmo que a URL recebida inclua outros campos.
$_GET['fila'] = ['pagina' => '3', 'orgao' => 'pasta', 'nivel' => 'medio', 'q' => 'A & B', 'url' => '//fora', 'fator' => ['x']];
$checa('retorno preserva página e recorte, ignora arrays e destinos externos',
    pn_volta_fila('/painel/contratos', 'abc') === '/painel/contratos?nivel=medio&orgao=pasta&q=A+%26+B&pagina=3#' . pn_item_fila('abc'));
$_GET['fila'] = '//fora';
$checa('sem contexto de lista a ficha volta à fila padrão', pn_volta_fila('/painel/empresas', 'abc') === '/painel/empresas');
unset($_GET['fila']);

require dirname(__DIR__) . '/app/Mapa.php';
require dirname(__DIR__) . '/app/Views/painel/_mapa.php';
$vazio = pn_mapa_svg(['meta' => Mapa::CAMADAS['sedes'], 'pontos' => [], 'linhas' => []], 'sedes-rj', true);
$checa('sem sedes o mapa compacto mantém o contorno e não inventa destinos',
    str_contains($vazio, '<path class="mun"') && !str_contains($vazio, 'mun-link'));

// O score não mudou: o peso do fator continua o decidido em regras-fp-11.
$checa('peso de sancionada_na_assinatura intacto (50)', Empresas::REVISAO_FATORES['contrato']['sancionada_na_assinatura'][0] === 50);
exit($falhas ? 1 : 0);
