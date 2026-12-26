<?php
/** Render da view com fixtures fictícias: sem banco e sem consultas externas. */
declare(strict_types=1);
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function portal(string $s): string { return 'https://example.invalid' . $s; }
function data_br(string $s): string { return implode('/', array_reverse(explode('-', $s))); }
final class Leitura
{
    public const AVISO = 'Indício para verificação, não acusação. O sistema afirma o fato e o quanto ele é raro; não afirma irregularidade.';
    public const PADRAO_EMPRESA = 'Em palavras simples: cada sinal sozinho (um preço fora da curva, contratações seguidas sem licitação, um cadastro que não combina com o contrato) costuma ter explicação comum e fica como pista. Padrão é quando sinais de três tipos diferentes aparecem na mesma empresa em até 24 meses um do outro, o que acontece com poucas empresas e por isso merece conferência. Anotação é um fato registrado que não é raro. Padrão vigente é aquele em que os sinais ainda valem hoje; padrão encerrado é o que convergiu no passado e já não vale, e fica na lista só para consulta.';
    public static array $iaFixture = [];
    public static function paraIA(array $l): array { return ['assinatura' => 'fixture', 'refs' => ['A1' => 'divergencia', 'A2' => 'coincidencia']]; }
    public static function iaDoCaso(string $raiz, string $assinatura): array { return self::$iaFixture; }
}
function renderizar(array $achados, bool $completa = false, array $documentos = ['Instrumento assinado'], bool $contexto = true): string
{
    $leitura = ['raiz' => '00000000', 'achados' => $achados, 'grau' => $achados ? 'pista' : 'nenhum',
        'familias' => $achados ? ['preço'] : [], 'padrao_desde' => null, 'documentos' => $documentos];
    $idLeitura = $achados ? 'caso-xyz' : 'caso-sem-achado';
    if ($contexto) { $idRelacoesLeitura = 'etapa-04'; $idLimitesLeitura = 'c-nao'; $idMinutasLeitura = 'minutas-t'; }
    ob_start();
    require dirname(__DIR__) . '/app/Views/_leitura_caso.php';
    return (string) ob_get_clean();
}
$pista = ['id' => 'divergencia', 'grau' => 'pista', 'familia' => 'preço', 'titulo' => 'Comparação da empresa XYZ',
    'fato' => 'Valores diferentes & datas', 'link' => '/documento-ficticio', 'desde' => '2026-01-30',
    'raridade' => [2, 100, 2.0], 'roteiro' => ['Pode ser mensal e global', 'Instrumento assinado <teste>', 'Autos do processo']];
$anotacao = array_replace($pista, ['id' => 'coincidencia', 'titulo' => 'Anotação fictícia de coincidência', 'grau' => 'anotacao', 'link' => '', 'desde' => null]);
$html = renderizar([$pista, $anotacao]);
$sem = renderizar([]);
$completa = renderizar([$pista, $anotacao], true);
$semFonte = renderizar([$anotacao], false, [], false);
$semMinuta = renderizar([$pista], false, ['Instrumento assinado'], false);
Leitura::$iaFixture = ['redatora' => ['modelo' => 'fixture', 'gerado' => '2026-01-31', 'conteudo' => ['frases' => [['texto' => 'Resumo ilustrativo', 'achados' => ['A2']]]]]];
$iaRedatora = renderizar([$pista, $anotacao]);
Leitura::$iaFixture = ['contraditora' => ['modelo' => 'fixture', 'gerado' => '2026-01-31', 'conteudo' => ['explicacoes' => [['explicacao' => 'Alternativa fictícia', 'documento' => 'Documento fictício', 'achado' => 'A2']]]]];
$iaContraditora = renderizar([$pista, $anotacao]);
Leitura::$iaFixture = ['redatora' => ['modelo' => 'fixture', 'gerado' => '2026-01-31', 'conteudo' => ['frases' => [['texto' => 'Resumo ilustrativo', 'achados' => ['A1']]]]]];
$iaSoPista = renderizar([$pista, $anotacao]);
Leitura::$iaFixture = [];
final class Empresas
{
    public static bool $temMinuta = false;
    public static function minutas(string $alvo, string $chave): array
    {
        if (!self::$temMinuta) { throw new InvalidArgumentException('Caso fictício sem score'); }
        return ['lai' => 'Pedido fictício', 'tce' => 'Representação fictícia', 'mp' => 'Notícia fictícia', 'legenda' => []];
    }
}
require_once dirname(__DIR__) . '/app/Views/painel/_pecas.php';
$minutaAusente = pn_minutas('empresa', '00000000', true);
Empresas::$temMinuta = true;
$minutaPresente = pn_minutas('empresa', '00000000', true);

$tests = [
    'rótulos de sinais e texto de legenda' => str_contains($html, '>Pista</span>') && str_contains($html, '>Anotação</span>') && str_contains($html, 'não conta para convergência'),
    'ícone decorativo não é anunciado' => str_contains($html, 'svg aria-hidden="true" focusable="false"'),
    'fonte e data preservadas' => str_contains($html, 'https://example.invalid/documento-ficticio') && str_contains($html, '30/01/2026'),
    'raridade preservada' => str_contains($html, '2 de 100 fornecedores') && str_contains($html, '>2,0%</strong>'),
    'documento, local, alternativa' => str_contains($html, 'Próximo passo') && str_contains($html, 'Instrumento assinado &lt;teste&gt;') && str_contains($html, 'Autos do processo') && str_contains($html, 'Pode ser mensal e global'),
    'escapamento e URL não inventada' => !str_contains($html, '<teste>') && substr_count($html, 'href="https://example.invalid/documento-ficticio"') === 2 && !str_contains($semFonte, 'href="https://example.invalid'),
    'âncoras e documento a pedir' => str_contains($html, 'id="caso-xyz-divergencia"') && str_contains($html, 'Documentos a pedir'),
    'ausência não certifica regularidade' => str_contains($sem, 'Sem achado no recorte') && str_contains($sem, 'Isso não significa que está tudo certo'),
    'sem inventar roteiro vazio' => pn_evidencia_proximo([]) === '',
    'tipo desconhecido falha fechado' => pn_evidencia_sinal('outro') === '',
    'ficha completa abre método e anotações' => str_contains($completa, 'class="evidencia-metodo" open') && str_contains($completa, 'class="evidencia-anotacoes" open'),
    'divulgação nativa do método, sem esconder ação' => str_contains($html, '<details class="evidencia-metodo"><summary>') && str_contains($html, 'Entenda este sinal') && str_contains($html, '/painel/manual'),
    'aviso e método originais no disclosure' => str_contains($html, e(Leitura::AVISO)) && str_contains($html, e(Leitura::PADRAO_EMPRESA)),
    'limite curto próximo da raridade' => str_contains($html, 'Frequência no recorte, não irregularidade.'),
    'alternativa não afirma probabilidade' => str_contains($html, 'Possível explicação a conferir.') && !str_contains($html, 'Explicação legítima provável.'),
    'sem achado não repete legenda fora do disclosure' => !str_contains($sem, 'Como ler:') && str_contains($sem, 'Nenhum achado nas bases públicas consultadas.'),
    'lateral só com achados, fontes e documentos disponíveis' => str_contains($html, 'class="evidencia-mesa__lateral"') && str_contains($html, 'Fontes dos achados') && !str_contains($sem, 'class="evidencia-mesa__lateral"') && str_contains($semFonte, 'Nenhum link de publicação listado') && str_contains($semFonte, 'Nenhum documento listado'),
    'âncoras existentes só quando fornecidas' => str_contains($html, 'href="#etapa-04"') && str_contains($html, 'href="#c-nao"') && str_contains($html, 'href="#minutas-t"') && !str_contains($semFonte, 'href="#etapa-04"') && !str_contains($semFonte, 'href="#minutas-t"'),
    'denominador vazio não indica regularidade' => str_contains(pn_evidencia_raridade([0, 0, 0.0]), 'Denominador vazio: frequência não aferível.'),
    'ordem de leitura preservada' => strpos($html, 'class="evidencia-mesa__fatos"') < strpos($html, 'class="evidencia-mesa__lateral"'),
    'ressalva material fora do disclosure em leitura com e sem achado' => str_contains(preg_replace('~<details\b.*?</details>~s', '', $html), '<p class="apoio evidencia-ressalva">Indício para verificação, não prova de irregularidade.</p>') && str_contains(preg_replace('~<details\b.*?</details>~s', '', $sem), 'Indício para verificação, não prova de irregularidade.'),
    'famílias distintas e base vazia com sentinel 100 não parece frequência' => str_contains($html, 'Pistas de uma mesma família contam uma única família') && str_contains(pn_evidencia_raridade([0, 0, 100.0]), 'não é uma frequência medida') && !str_contains(pn_evidencia_raridade([0, 0, 100.0]), '100,0%'),
    '100% medido com denominador válido permanece' => str_contains(pn_evidencia_raridade([2, 2, 100.0]), '>100,0%</strong>') && str_contains(pn_evidencia_raridade([2, 2, 100.0]), '2 de 2 fornecedores'),
    'fontes repetidas têm nome acessível distinto' => str_contains($html, 'aria-label="Abrir a publicação no Diário: Comparação da empresa XYZ (divergencia, cartão)"') && str_contains($html, 'aria-label="Abrir a publicação no Diário: Comparação da empresa XYZ (divergencia, lista de fontes)"'),
    'IA citando anotação abre details sem JS, pista não abre' => str_contains($iaRedatora, 'class="evidencia-anotacoes" open') && str_contains($iaContraditora, 'class="evidencia-anotacoes" open') && str_contains($iaRedatora, 'href="#caso-xyz-coincidencia"') && !str_contains($iaSoPista, 'class="evidencia-anotacoes" open'),
    'minutas só disponíveis quando gerador emite seção: teste de ausência e presença' => $minutaAusente === '' && str_contains($minutaPresente, 'id="minutas-t" tabindex="-1"') && !str_contains($semMinuta, 'href="#minutas-t"') && !str_contains($semMinuta, 'minuta de LAI'),
    'sem JS ou CSS inline' => !str_contains($html, '<script') && !str_contains($html, 'style='),
];
$falhas = 0;
foreach ($tests as $nome => $ok) { echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; if (!$ok) { $falhas++; } }
if ($falhas) { exit(1); }
if (($argv[1] ?? '') === '--ia-html') { echo "<!-- PREVIA-FICTICIA -->
" . $iaRedatora; }
if (($argv[1] ?? '') === '--html') { echo "<!-- PREVIA-FICTICIA -->\n" . $html . $sem; }
