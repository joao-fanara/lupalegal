<?php
/**
 * ÁREA RESTRITA. Score de risco das contratadas: fila para a corregedoria verificar primeiro.
 * Indícios somados com pesos explícitos (Empresas::PESOS); não é conclusão de irregularidade.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/_falso-positivo.php';
$d = Empresas::riscosEmCache(isset($_GET['atualizar']));
$texto = static fn(string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? trim((string)$_GET[$k]) : '';
$f = ['recorte' => $texto('recorte') === 'governo' ? 'governo' : 'secti', 'nivel' => in_array($texto('nivel'), ['alto', 'medio', 'baixo'], true) ? $texto('nivel') : '',
    'fator' => isset(Empresas::PESOS[$texto('fator')]) ? $texto('fator') : '', 'q' => mb_substr($texto('q'), 0, 120), 'pagina' => max(1, (int)$texto('pagina'))];
$limpar = [Empresas::class, 'semAcento'];
$itens = array_values(array_filter($d['itens'], static fn($e) => ($f['recorte'] === 'governo' || $e['secti'])
    && (!$f['nivel'] || $e['nivel'] === $f['nivel']) && (!$f['fator'] || isset($e['fatores'][$f['fator']]))
    && ($f['q'] === '' || str_contains($limpar($e['nome'] . ' ' . $e['cnpj']), $limpar($f['q'])) || str_contains($e['cnpj'], preg_replace('/\D/', '', $f['q']) ?: '#'))));
if (isset($_GET['csv'])) {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="risco-contratadas-' . date('Ymd') . '.csv"');
    $h = fopen('php://output', 'w');
    fwrite($h, "\u{FEFF}");
    fputcsv($h, ['Posição', 'Empresa', 'CNPJ', 'Pontos', 'Nível', 'Fatores', 'Valor contratado no SIGA (R$)', 'Órgãos', 'Origem'], ';', '"', '');
    foreach ($itens as $i => $e) {
        fputcsv($h, [$i + 1, $e['nome'], Empresas::cnpjFormatado($e['cnpj']), $e['pontos'], $e['nivel'],
            implode(' | ', array_map(static fn($k, $v) => Empresas::PESOS[$k][1] . ' (+' . Empresas::PESOS[$k][0] . '): ' . $v, array_keys($e['fatores']), $e['fatores'])),
            $e['valor'] !== null ? number_format($e['valor'], 2, ',', '') : '', implode(', ', $e['orgaos'] ?: ($e['unidades_siga'] ?? [])),
            ($e['origem'] ?? 'diario') === 'siga' ? 'só no SIGA' : 'Diário'], ';', '"', '');
    }
    exit;
}
$porNivel = array_count_values(array_column($itens, 'nivel'));
$porFator = [];
foreach ($itens as $e) { foreach (array_keys($e['fatores']) as $k) { $porFator[$k] = ($porFator[$k] ?? 0) + 1; } }
arsort($porFator);
$paginas = max(1, (int)ceil(count($itens) / 50));
$pagina = min($f['pagina'], $paginas);
$link = static fn(array $m): string => '/interno/?' . http_build_query(array_filter(['p' => 'riscos'] + array_merge($f, ['pagina' => 1], $m),
    static fn($v, $k) => $v !== '' && !($k === 'pagina' && $v === 1), ARRAY_FILTER_USE_BOTH));
$rotulo = ['alto' => 'Alto', 'medio' => 'Médio', 'baixo' => 'Baixo'];
$maxFator = max([1, ...array_values($porFator)]);
?>
<header class="cabeca"><h1>Risco das contratadas</h1>
<?= fp_aviso((string)($aviso ?? '')) ?>
  <p class="apoio">Fila de prioridade para verificação: cada empresa soma pontos pelos indícios encontrados (sanções, possível sucessão, sócio servidor, vínculos com outra contratada do mesmo órgão, cadastro na Receita, valor contratado). <strong>Uso interno.</strong> Pontuação alta pede verificação; não prova irregularidade.</p>
  <p class="apoio"><strong>Falso positivo.</strong> Se um fator não se aplica a esta empresa, abra "Marcar como falso positivo" no fator e escreva o motivo. Ele deixa de contar nos pontos, mas continua na lista, riscado, com o motivo, quem marcou e quando; dá para desfazer. O registro nunca é apagado: fica no <a href="/interno/?p=falsos-positivos">histórico de falsos positivos</a>. Sem saber, use "Marcar como em dúvida": o fator continua contando nos pontos e a dúvida se decide depois. "Preparar consulta à IA" monta um texto sem nome de pessoa nem CPF; a IA ajuda, a decisão é de quem analisa.</p>
  <p class="apoio">Entes da administração pública contratados (<?= (int)($d['excluidas_publicas'] ?? 0) ?>) ficam fora do score.</p>
  <p class="apoio">Dados: Receita <?= e((string)($d['fontes']['Receita'] ?? '—')) ?>, SIGA de <?= data_br($d['fontes']['SIGA'] ?? null) ?>, Diário até <?= data_br($d['fontes']['Diário'] ?? null) ?>. Calculado em <?= data_br($d['calculado']) ?>. Veja também o <a href="/interno/?p=contratos-risco">risco por contrato</a>.</p>
</header>
<form class="quadro quadro--filtros contratacoes-filtros" action="/interno/" method="get">
  <input type="hidden" name="p" value="riscos">
  <p class="campo contratacoes-busca"><label for="rs-q">Empresa ou CNPJ</label><input id="rs-q" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="120"></p>
  <p class="campo"><label for="rs-recorte">Recorte</label><select id="rs-recorte" name="recorte">
    <option value="secti">Contratam com a SECTI ou vinculadas</option><option value="governo"<?= $f['recorte'] === 'governo' ? ' selected' : '' ?>>Todo o governo</option></select></p>
  <p class="campo"><label for="rs-nivel">Nível</label><select id="rs-nivel" name="nivel"><option value="">Todos</option>
<?php foreach ($rotulo as $k => $n): ?><option value="<?= $k ?>"<?= $f['nivel'] === $k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></p>
  <p class="campo"><label for="rs-fator">Fator</label><select id="rs-fator" name="fator"><option value="">Qualquer</option>
<?php foreach (Empresas::PESOS as $k => [$pts, $nome]): ?><option value="<?= e($k) ?>"<?= $f['fator'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option><?php endforeach; ?></select></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Aplicar</button> <a href="/interno/?p=riscos">Limpar</a>
    <a href="<?= e($link(['csv' => '1'])) ?>">Baixar CSV (<?= count($itens) ?>)</a></div>
</form>
<div class="numeros-prazo contratacoes-numeros">
<?php foreach ($rotulo as $k => $n): ?>
  <a class="numero-prazo" href="<?= e($link(['nivel' => $f['nivel'] === $k ? '' : $k])) ?>"<?= $f['nivel'] === $k ? ' aria-current="true"' : '' ?>><strong><?= (int)($porNivel[$k] ?? 0) ?></strong><span>risco <?= mb_strtolower($n) ?> (<?= $k === 'alto' ? '50 pontos ou mais e dois tipos de sinal' : ($k === 'medio' ? '25 a 49' : 'até 24') ?>)</span></a>
<?php endforeach; ?>
  <div class="numero-prazo"><strong><?= count($itens) ?></strong><span>empresas com algum fator, de <?= $d['total'] ?> com CNPJ</span></div>
</div>
<figure class="quadro empresas-figura">
  <figcaption><strong>Fatores mais frequentes</strong> <span class="apoio">Quantas empresas do recorte têm cada fator; clique para filtrar.</span></figcaption>
  <ol class="empresas-barras">
<?php foreach ($porFator as $k => $n): ?>
    <li><a href="<?= e($link(['fator' => $k])) ?>"><?= e(Empresas::PESOS[$k][1]) ?></a> <span class="apoio">(+<?= Empresas::PESOS[$k][0] ?>)</span>
      <span class="empresas-barra <?= classe_passo('fatia-', 100 * $n / $maxFator) ?>"><span class="oculto-visualmente">: </span><?= $n ?></span></li>
<?php endforeach; ?>
  </ol>
</figure>
<section aria-labelledby="rs-fila"><h2 id="rs-fila">Fila <span class="apoio">(<?= count($itens) ?>)</span></h2>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Fila de risco, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Empresas pelo score de risco, maior primeiro; no empate, maior valor contratado.</caption>
    <thead><tr><th scope="col">#</th><th scope="col">Empresa</th><th scope="col">Pontos</th><th scope="col">Fatores (fonte)</th><th scope="col">Valor no SIGA</th></tr></thead>
    <tbody>
<?php foreach (array_slice($itens, ($pagina - 1) * 50, 50) as $i => $e): ?>
      <tr><td><?= ($pagina - 1) * 50 + $i + 1 ?></td>
        <td><?php if (($e['origem'] ?? 'diario') === 'siga'): ?><strong><?= e($e['nome']) ?></strong><?php else: ?><a href="<?= e(Empresas::endereco(['cnpj' => $e['cnpj'], 'nome_normalizado' => ''])) ?>"><strong><?= e($e['nome']) ?></strong></a><?php endif; ?><br><span class="apoio"><?= e(Empresas::cnpjFormatado($e['cnpj'])) ?> · <?= e(implode(', ', array_map([Empresas::class, 'sigla'], array_slice($e['orgaos'], 0, 4)))) ?><?php if (($e['origem'] ?? 'diario') === 'siga'): ?><?= e(implode('; ', $e['unidades_siga'] ?? [])) ?> <span class="selo">só no SIGA</span><?php endif; ?></span></td>
        <td><strong><?= $e['pontos'] ?></strong><br><span class="selo empresas-alerta<?= $e['nivel'] === 'alto' ? ' empresas-alerta--socio' : '' ?>"><?= $rotulo[$e['nivel']] ?></span></td>
        <td><ul class="empresas-detalhe"><?php foreach ($e['fatores'] as $k => $v): ?><li><strong><?= e(Empresas::PESOS[$k][1]) ?></strong> (+<?= Empresas::PESOS[$k][0] ?>): <?= e($v) ?> <span class="apoio">[<?= e(Empresas::PESOS[$k][2]) ?>]</span><?= fundamento_html('empresa', $k) ?><?= isset($e['em_duvida'][$k]) ? fp_em_duvida('riscos', 'empresa', (string)$e['raiz'], $k, $e['em_duvida'][$k], (string)$csrf) : (isset($e['conferidos'][$k]) ? fp_conferido($e['conferidos'][$k]) : '') . fp_acoes('riscos', 'empresa', (string)$e['raiz'], $k, (string)$csrf) ?></li><?php endforeach; ?>
          <?php foreach ($e['descartados'] ?? [] as $k => $dsc): ?><li><?= fp_descartado('riscos', Empresas::PESOS[$k][1], $dsc, (string)$csrf, 'empresa', (string)$e['raiz'], $k) ?></li><?php endforeach; ?></ul></td>
        <td><?= $e['valor'] !== null ? 'R$ ' . number_format($e['valor'], 0, ',', '.') . '<br><span class="apoio">' . $e['contratos_siga'] . ' contratos</span>' : '—' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php if ($paginas > 1): ?>
  <nav class="contratacoes-paginacao" aria-label="Páginas">
<?php if ($pagina > 1): ?><a class="botao-leve" href="<?= e($link(['pagina' => $pagina - 1])) ?>">Anterior</a><?php endif; ?>
    <span>Página <?= $pagina ?> de <?= $paginas ?></span>
<?php if ($pagina < $paginas): ?><a class="botao-leve" href="<?= e($link(['pagina' => $pagina + 1])) ?>">Próxima</a><?php endif; ?>
  </nav>
<?php endif; ?>
</section>
<details class="ressalva prosa"><summary>Como o score é calculado (pesos e fontes)</summary>
  <table class="tabela-atos"><thead><tr><th scope="col">Fator</th><th scope="col">Pontos</th><th scope="col">Fonte</th></tr></thead><tbody>
<?php foreach (Empresas::PESOS as $k => [$pts, $nome, $fonte]): ?><tr><td><?= e($nome) ?></td><td>+<?= $pts ?></td><td><?= e($fonte) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <p>Dentro de cada grupo vale só o fator mais grave: sanção (vigente ou anterior), sucessão (de sancionada ou não), sócio servidor (do mesmo órgão, do Estado ou ex-servidor) e valor (alto ou médio). Teto de 100 pontos. Alto: 50 ou mais; médio: 25 a 49; baixo: até 24.</p>
  <p>Entram as empresas com CNPJ do texto, da Receita pela razão social exata ou do SIGA; CNPJ "aproximado" fica de fora até ser conferido. Valor é a soma dos contratos da empresa no SIGA em todo o Estado, sem descontar aditivos nem cancelamentos. Os pesos são escolhas deste portal para priorizar; mudam com a experiência de uso.</p>
</details>
<?php
$conteudo = ob_get_clean();
$titulo = 'Risco das contratadas';
$larga = true;
require dirname(__DIR__) . '/layout.php';
