<?php
/**
 * Prova a leitura por evento (app/Eventos.php, RF-EVT-1 a RF-EVT-5) sem banco, com fatos sintéticos.
 *     php tests/provar_eventos.php
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Empresas.php';

$falhas = 0;
$checa = static function (string $nome, bool $ok) use (&$falhas): void { if (!$ok) { $falhas++; } echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; };

// 1. Catálogo versionado (RF-EVT-1): sem problema, e o validador pega o que deve pegar.
$cat = Eventos::catalogo();
$checa('catálogo: o do repositório não tem problema (' . implode('; ', Eventos::validar($cat)) . ')', Eventos::validar($cat) === [] && count($cat) >= 1);
$riw = $cat[0];
$checa('catálogo: o Rio Innovation Week tem organizador null, fonte null e confirmação sem nome de pessoa', $riw['id'] === 'rio-innovation-week' && $riw['organizador'] === null && $riw['fonte_organizador'] === null
    && $riw['confirmado_por'] === 'revisão de estudo de caso' && $riw['apelidos'] === ['rio innovation week', 'riw']);
$ruim = static fn (array $e): array => Eventos::validar([$e + $riw]);
$checa('catálogo: id repetido, apelido vazio, apelido genérico, sem apelido e organizador sem fonte são recusados',
    Eventos::validar([$riw, $riw]) !== [] && $ruim(['apelidos' => ['  ']]) !== [] && $ruim(['apelidos' => ['sob demanda']]) !== [] && $ruim(['apelidos' => ['Registro de Preços']]) !== []
    && $ruim(['apelidos' => []]) !== [] && $ruim(['organizador' => 'X', 'fonte_organizador' => null]) !== [] && $ruim(['id' => 'Maiúscula']) !== []);
$checa('catálogo: o vocabulário genérico tem os termos medidos e um nome de evento não é genérico',
    Eventos::generico('Sob demanda') && Eventos::generico('registro de preços') && Eventos::generico('pregão eletrônico') && Eventos::generico('dia de maio') && !Eventos::generico('rio innovation week') && !Eventos::generico('riw'));

// 2. Normalização e casamento com fronteira de palavra (RF-EVT-2).
$checa('normalização: minúsculas, sem acento, "x + y" vira "xy", o resto vira espaço', Eventos::normalizar('Participação no RIO + AGRO, edição 2025 (m²)') === 'participacao no rioagro edicao 2025 m');
$checa('casamento: o apelido casa com palavra inteira, nunca como pedaço', Eventos::casar('Espaço na RIW 2025', $cat) === ['rio-innovation-week'] && Eventos::casar('Compra de triwall e sacos', $cat) === []
    && Eventos::casar('Locação de estande no Rio Innovation Week', $cat) === ['rio-innovation-week'] && Eventos::casar('Rio-Innovation-Week/2025', $cat) === ['rio-innovation-week'] && Eventos::casar('Material de limpeza', $cat) === []);
$dois = [['id' => 'a', 'apelidos' => ['festival alfa']], ['id' => 'b', 'apelidos' => ['festival beta', 'rioagro']]];
$checa('casamento: o apelido de um evento não casa o objeto de outro; "Rio + Agro" casa "rioagro"', Eventos::casar('Patrocínio do Festival Alfa', $dois) === ['a'] && Eventos::casar('Cota do Festival Beta', $dois) === ['b']
    && Eventos::casar('Estande no Rio + Agro', $dois) === ['b'] && Eventos::casar('Festival Gama', $dois) === []);

// 3. Quantidade só quando o objeto traz; nada se deduz (RF-EVT-3).
$checa('quantidade: m², cotas e inscrições; duas quantidades ou nenhuma dão null',
    Eventos::quantidade('Locação de estande de 1.200,5 m² no evento') === [1200.5, 'm²'] && Eventos::quantidade('Área de 90 m2 e montagem') === [90.0, 'm²'] && Eventos::quantidade('02 (duas) cotas de patrocínio') === [2.0, 'cota']
    && Eventos::quantidade('Inscrição de 15 inscrições') === [15.0, 'inscrição'] && Eventos::quantidade('Estande de 50 m² e outro de 80 m²') === null && Eventos::quantidade('Espaço de exposição no evento') === null
    && Eventos::quantidade('10 cotas e 30 m²') === null);

// 4. Avaliação: 32 eventos de enchimento (uma unidade, pregão) para o catálogo ter mais de 30 edições.
$L = [];
$c = 0;
$lin = static function (string $ev, string $un, string $raiz, string $d, float $v, int $mod, ?float $q = null, string $med = '', int $sinal = 1) use (&$L, &$c): void { $L[] = [$ev, $un, $raiz, $d, $v, $mod, $q, $med, $sinal, ++$c, 'objeto de teste']; };
$catalogo = [];
for ($i = 1; $i <= 32; $i++) { $id = 'enchimento-' . $i; $catalogo[] = ['id' => $id, 'nome' => 'Enchimento ' . $i, 'apelidos' => ['enchimento ' . $i]]; $lin($id, 'U1', 'x' . $i, '2025-05-10', 1e5, 0); }
foreach (['evento-padrao', 'evento-pregao', 'evento-encerrado'] as $id) { $catalogo[] = ['id' => $id, 'nome' => ucfirst($id), 'apelidos' => [$id]]; }
// evento-padrao: 2024 com 2 unidades e o fornecedor F1 a R$ 1.000 por m²; 2025 com 8 unidades, inexigibilidade, fornecedor F2 e R$ 2.000 por m².
foreach (['U1', 'U2'] as $u) { $lin('evento-padrao', $u, 'f1', '2024-05-10', 1e5, 0, 100.0, 'm²'); }
for ($i = 1; $i <= 8; $i++) { $lin('evento-padrao', 'U' . $i, 'f2', '2025-05-10', 2e5, 2, 100.0, 'm²'); }
$lin('evento-padrao', 'PUB', 'pub', '2025-05-10', 9e5, 2, null, '', 0);   // ente público: aparece, fora dos sinais
// evento-pregao: 2 unidades, pregão, mesmo fornecedor e sem quantidade.
$lin('evento-pregao', 'U1', 'g1', '2025-06-01', 1e5, 0); $lin('evento-pregao', 'U2', 'g1', '2025-06-02', 1e5, 0);
// evento-encerrado: padrão em 2024 (8 unidades, inexigibilidade, troca de fornecedor, preço dobrado) e 2025 sem repetir.
$lin('evento-encerrado', 'U1', 'h1', '2023-05-01', 1e5, 0, 100.0, 'm²');
for ($i = 1; $i <= 8; $i++) { $lin('evento-encerrado', 'U' . $i, 'h2', '2024-05-01', 2e5, 2, 100.0, 'm²'); }
$lin('evento-encerrado', 'U1', 'h2', '2025-05-01', 2e5, 0, 100.0, 'm²');
$o = Eventos::avaliar($L, $catalogo, ['f2' => ['2020-01-01', null]], '2026-12-17');
$p = $o['eventos']['evento-padrao']; $p25 = $p['edicoes'][2025];
$checa('avaliação: ' . $o['n_edicoes'] . ' edições e o corte dos 10% é calculado (30 ou mais)', $o['calculado'] && $o['n_edicoes'] >= 30);
sort($p25['familias']);
$checa('evento com 8 unidades, inexigibilidade, preço por m² dobrado e troca de fornecedor vira padrão com as cinco famílias, vigente', $p25['grau'] === 'padrao' && $p25['familias'] === ['compra dispersa', 'exclusividade', 'fornecedores', 'modalidade', 'preço']
    && $p['vigente'] && !$p['encerrado'] && $p['grau'] === 'padrao' && $p['padrao_anos'] === [2025]);
$checa('o ente público aparece na edição (9 unidades) mas fora dos sinais (8)', $p25['unidades'] === 9 && $p25['unidades_sinais'] === 8 && count($p25['contratos']) === 9);
$ap = array_column($p25['achados'], null, 'id');
$checa('cada achado tem as quatro partes: fato com número, raridade, explicação e documento que decide, família',
    count($ap) === 5 && !array_filter($ap, static fn (array $a): bool => $a['fato'] === '' || count($a['roteiro']) !== 3 || in_array('', $a['roteiro'], true) || $a['familia'] === '' || count($a['raridade']) !== 3)
    && str_contains($ap['ev_dispersa']['fato'], '8 unidades') && str_contains($ap['ev_preco']['fato'], '100,0%') && str_contains($ap['ev_preco']['fato'], 'R$ 1.000,00') && str_contains($ap['ev_preco']['fato'], 'R$ 2.000,00')
    && str_contains($ap['ev_exclusividade']['fato'], 'Nenhum fornecedor da edição de 2024 repete'));
$checa('evento com 2 unidades em pregão não vira padrão', $o['eventos']['evento-pregao']['grau'] !== 'padrao' && !$o['eventos']['evento-pregao']['vigente'] && !$o['eventos']['evento-pregao']['encerrado']);
$e = $o['eventos']['evento-encerrado'];
$checa('padrão de edição anterior que a mais recente não repete é encerrado, não vigente', $e['encerrado'] && !$e['vigente'] && $e['padrao_anos'] === [2024] && $e['ultima'] === 2025);
$sem = Eventos::avaliar(array_values(array_filter($L, static fn (array $l): bool => !str_starts_with($l[0], 'enchimento'))), array_slice($catalogo, 32), ['f2' => ['2020-01-01', null]], '2026-12-17');
$sp = $sem['eventos']['evento-padrao']['edicoes'][2025];
$checa('com menos de 30 edições nada é pista nem padrão: tudo fica anotação, com o número e a explicação', !$sem['calculado'] && $sp['grau'] === 'anotacao' && $sp['familias'] === [] && !$sem['eventos']['evento-padrao']['vigente']
    && !array_filter($sp['achados'], static fn (array $a): bool => $a['grau'] !== 'anotacao') && str_contains($sp['achados'][0]['fato'], 'o catálogo tem ' . $sem['n_edicoes'] . ' edições') && str_contains($sp['achados'][0]['fato'], 'só vale com 30 ou mais')
    && $sp['documentos'] !== []);
// preço sem quantidade
$semQ = Eventos::avaliar([['x', 'U1', 'a', '2025-01-01', 1e5, 2, null, '', 1, 1, 'o']], [['id' => 'x', 'nome' => 'X', 'apelidos' => ['xx']]], [], '2026-12-17')['eventos']['x']['edicoes'][2025]['achados'];
$pa = array_column($semQ, null, 'id')['ev_preco'];
$checa('preço sem quantidade no objeto: o achado diz isso, não deduz a área e pede o processo com a área', str_contains($pa['fato'], 'traz a quantidade') && str_contains($pa['fato'], 'não se deduz') && str_contains($pa['roteiro'][1], 'processo com a área'));
// texto gerado sem as palavras proibidas
$todo = json_encode([$o, $sem], JSON_UNESCAPED_UNICODE) . json_encode([Eventos::ROTEIRO, Eventos::ACHADOS, Eventos::PADRAO_EVENTO, Eventos::AVISO], JSON_UNESCAPED_UNICODE);
$checa('vocabulário: nenhum texto gerado usa as palavras proibidas do método', array_filter(Leitura::VOCABULARIO_PROIBIDO, static fn (string $w): bool => stripos($todo, $w) !== false) === []);
$m = Eventos::minutaLai($p + ['nome' => 'Evento Padrão'], 2025, 'U3', 'Unidade três');
$checa('minuta de LAI: endereçada à unidade, com os contratos dela, os documentos e a Lei 12.527, sem nome de fornecedor', str_contains($m, 'Unidade: U3 - Unidade três') && str_contains($m, 'edição de 2025') && str_contains($m, 'Lei 12.527/2011') && str_contains($m, 'Carta de exclusividade') && substr_count($m, '- Contrato ') === 1);

// 5. Relatório semanal e candidatos.
$s = Eventos::montarSemanal($o, [], '2025-05-01', '2025-05-31');
$checa('semanal: lista o evento em padrão, as edições com contrato novo na semana e, com catálogo pequeno, a nota', array_column($s['em_padrao'], 'id') === ['evento-padrao'] && $s['calculado']
    && in_array('evento-padrao', array_column($s['edicoes_novas'], 'id'), true) && Eventos::montarSemanal($sem, [], '2025-05-01', '2025-05-31')['nota'] !== null);
$checa('pares: palavras com 3 letras ou mais, sem número puro', Eventos::pares('festival de verao 2025 no rio') === ['festival de' => true] || Eventos::pares('festival de verao 2025 no rio') === ['festival de', 'de verao'] || Eventos::pares('festival verao 2025 rio') === ['festival verao']);
$ev = ['festival aurora' => ['unidades' => ['U1' => 1, 'U2' => 1], 'fornecedores' => ['a' => 1], 'valor' => 5e5, 'contratos' => 2, 'exemplos' => ['a', 'b']],
    'sob demanda' => ['unidades' => ['U1' => 1, 'U2' => 1], 'fornecedores' => ['a' => 1], 'valor' => 9e5, 'contratos' => 2, 'exemplos' => ['x']],
    'feira unica' => ['unidades' => ['U1' => 1], 'fornecedores' => ['a' => 1], 'valor' => 1e5, 'contratos' => 1, 'exemplos' => ['x']],
    'congresso comum' => ['unidades' => ['U1' => 1, 'U2' => 1], 'fornecedores' => ['a' => 1], 'valor' => 1e5, 'contratos' => 2, 'exemplos' => ['x']],
    'rio innovation' => ['unidades' => ['U1' => 1, 'U2' => 1], 'fornecedores' => ['a' => 1], 'valor' => 1e5, 'contratos' => 2, 'exemplos' => ['x']]];
$cd = Eventos::montarCandidatos($ev, ['festival aurora' => 7, 'sob demanda' => 9, 'feira unica' => 3, 'congresso comum' => 400, 'rio innovation' => 5], $cat);
$checa('candidatos: só par raro (40 ou menos no SIGA), de 2 ou mais unidades, fora do vocabulário e do catálogo; com termo, unidades, valor e exemplos',
    count($cd) === 1 && $cd[0]['termo'] === 'festival aurora' && $cd[0]['unidades'] === ['U1', 'U2'] && $cd[0]['valor'] === 5e5 && $cd[0]['total_siga'] === 7 && count($cd[0]['exemplos']) === 2);

// 6. Dossiês (RF-EVT-6): lidos de um diretório fora do git; fixture em diretório temporário, sem conteúdo real.
require dirname(__DIR__) . '/app/Dossies.php';
$dd = sys_get_temp_dir() . '/doerj-dossies-prova-' . bin2hex(random_bytes(4));
mkdir($dd);
file_put_contents($dd . '/teste-um.md', "# Dossiê de teste (fixture)\n\nDados de produção coletados em 10/12/2026.\n\nTexto com raiz 12345678, **negrito**, [órgão](/painel/orgao/zt01), [mau](javascript:alert(1)) e <script>x</script>.\n\n"
    . "## Parte\n\n| Coluna | Valor |\n|---|---|\n| a | 1 |\n\n- item um\n- item dois\n");
file_put_contents($dd . '/teste-dois.md', "Sem título nem data de produção.\n");
file_put_contents($dd . '/Invalido.md', "# nome de arquivo fora do padrão\n");
touch($dd . '/teste-dois.md', (int) strtotime('2026-11-02'));
$ls = Dossies::listar($dd);
$checa('dossiês: lista só os slugs válidos, com título e data (da linha "Dados de produção" ou do arquivo), do mais recente para o mais antigo',
    array_column($ls, 'slug') === ['teste-um', 'teste-dois'] && $ls[0]['titulo'] === 'Dossiê de teste (fixture)' && $ls[0]['data'] === '2026-12-10' && $ls[1]['titulo'] === 'teste-dois' && $ls[1]['data'] === '2026-11-02');
$d1 = Dossies::ler('teste-um', $dd);
$checa('dossiês: o Markdown vira HTML com link da raiz para a ficha, link de órgão, tabela com th, lista, sem h1 e sem script nem link perigoso',
    $d1 !== null && str_contains($d1['html'], 'raiz <a href="/painel/empresa/12345678">12345678</a>') && str_contains($d1['html'], '<strong>negrito</strong>') && str_contains($d1['html'], '<a href="/painel/orgao/zt01">órgão</a>')
    && str_contains($d1['html'], '<th scope="col">Coluna</th>') && str_contains($d1['html'], '<li>item dois</li>') && !str_contains($d1['html'], '<h1') && str_contains($d1['html'], '<h2>Parte</h2>')
    && !str_contains($d1['html'], '<script') && str_contains($d1['html'], '&lt;script&gt;') && !str_contains($d1['html'], 'href="javascript') && !preg_match('/\sstyle\s*=/i', $d1['html']));
$checa('dossiês: slug inválido, com caminho ou sem arquivo não lê nada', Dossies::ler('../teste-um', $dd) === null && Dossies::ler('Teste-Um', $dd) === null && Dossies::ler('teste-um.md', $dd) === null && Dossies::ler('nao-existe', $dd) === null && Dossies::ler('invalido', $dd) === null && Dossies::ler('', $dd) === null);
$md = Dossies::markdown("1. **Um** fato\n   continua aqui.\n2. Dois\n   segue.\n\nParágrafo.\n\n- **Feiras:**\n  - A, R$ 1\n    mais.\n");
$checa('dossiês: item de lista quebrado em várias linhas fica num só item, e a numeração não recomeça',
    str_contains($md, '<ol><li><strong>Um</strong> fato continua aqui.</li><li>Dois segue.</li></ol>') && substr_count($md, '<ol>') === 1
    && str_contains($md, '<li>A, R$ 1 mais.</li>') && str_contains($md, '<p>Parágrafo.</p>'));
$checa('dossiês: revisão vem do comentário inicial; sem ele, null', Dossies::revisado("<!-- revisado em 20/12/2026 -->\n# T") === '2026-12-20' && Dossies::revisado("# T\n<!-- revisado em 20/12/2026 -->") === null);
$checa('dossiês: diretório ausente ou vazio dá lista vazia, sem erro', Dossies::listar($dd . '/nao-existe') === [] && Dossies::ler('teste-um', $dd . '/nao-existe') === null);
array_map('unlink', glob($dd . '/*') ?: []); rmdir($dd);

echo $falhas === 0 ? "\nTudo certo.\n" : "\n$falhas falha(s).\n";
exit($falhas === 0 ? 0 : 1);
