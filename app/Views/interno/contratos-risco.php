<?php
/**
 * ÁREA RESTRITA. Score de risco por contrato: fila para a corregedoria verificar primeiro.
 * Indícios somados com pesos explícitos (Empresas::PESOS_CONTRATO); não é conclusão de irregularidade.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/_falso-positivo.php';
$d = Empresas::riscosContratosEmCache(isset($_GET['atualizar']));
$texto = static fn(string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? trim((string)$_GET[$k]) : '';
$orgaos = [];
foreach ($d['itens'] as $c) { $orgaos[$c['orgao']] = $c['orgao_nome']; }
asort($orgaos);
$f = ['nivel' => in_array($texto('nivel'), ['alto', 'medio', 'baixo'], true) ? $texto('nivel') : '',
    'orgao' => isset($orgaos[$texto('orgao')]) ? $texto('orgao') : '',
    'fator' => isset(Empresas::PESOS_CONTRATO[$texto('fator')]) ? $texto('fator') : '', 'q' => mb_substr($texto('q'), 0, 120), 'pagina' => max(1, (int)$texto('pagina'))];
$limpar = [Empresas::class, 'semAcento'];
$busca = $limpar($f['q']);
$digitos = preg_replace('/\D/', '', $f['q']);
$itens = array_values(array_filter($d['itens'], static fn($c) => (!$f['nivel'] || $c['nivel'] === $f['nivel']) && (!$f['orgao'] || $c['orgao'] === $f['orgao'])
    && (!$f['fator'] || isset($c['fatores'][$f['fator']]))
    && ($busca === '' || str_contains($limpar($c['empresa'] . ' ' . $c['numero'] . ' ' . $c['processo'] . ' ' . $c['objeto']), $busca)
        || ($digitos !== '' && (str_contains((string)$c['cnpj'], $digitos) || str_contains(preg_replace('/\D/', '', (string)$c['processo']), $digitos))))));
if (isset($_GET['csv'])) {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="risco-contratos-' . date('Ymd') . '.csv"');
    echo Empresas::riscosContratosCsv($itens);
    exit;
}
$porNivel = array_count_values(array_column($itens, 'nivel'));
$porFator = [];
foreach ($itens as $c) { foreach (array_keys($c['fatores']) as $k) { $porFator[$k] = ($porFator[$k] ?? 0) + 1; } }
arsort($porFator);
$paginas = max(1, (int)ceil(count($itens) / 50));
$pagina = min($f['pagina'], $paginas);
$link = static fn(array $m): string => '/interno/?' . http_build_query(array_filter(['p' => 'contratos-risco'] + array_merge($f, ['pagina' => 1], $m),
    static fn($v, $k) => $v !== '' && !($k === 'pagina' && $v === 1), ARRAY_FILTER_USE_BOTH));
$rotulo = ['alto' => 'Alto', 'medio' => 'Médio', 'baixo' => 'Baixo'];
$maxFator = max([1, ...array_values($porFator)]);
?>
<header class="cabeca"><h1>Risco por contrato</h1>
<?= fp_aviso((string)($aviso ?? '')) ?>
  <p class="apoio">Fila de prioridade para verificação: cada contrato publicado no Diário (com seus aditivos) soma pontos pelos indícios encontrados: sanção que impedia contratar na data da assinatura, risco da empresa, contratação emergencial ou direta, aditivo assinado depois do fim da vigência, valor pago acima do contratado, vigência longa, muitos aditivos, rescisão e valor. <strong>Uso interno.</strong> Pontuação alta pede verificação; <strong>é um indício, nunca prova de irregularidade</strong>. Os pesos são escolhas deste portal para priorizar e mudam com a experiência de uso.</p>
  <p class="apoio"><strong>Falso positivo.</strong> Se um fator não se aplica a este contrato, abra "Marcar como falso positivo" no fator e escreva o motivo. Ele deixa de contar nos pontos, mas continua na lista, riscado, com o motivo, quem marcou e quando; dá para desfazer. O registro nunca é apagado: fica no <a href="/interno/?p=falsos-positivos">histórico de falsos positivos</a>. Sem saber, use "Marcar como em dúvida": o fator continua contando nos pontos e a dúvida se decide depois. "Preparar consulta à IA" monta um texto sem nome de pessoa nem CPF; a IA ajuda, a decisão é de quem analisa.</p>
  <p class="apoio">Dados: Receita <?= e((string)($d['fontes']['Receita'] ?? '—')) ?>, SIGA de <?= data_br($d['fontes']['SIGA'] ?? null) ?>, Diário até <?= data_br($d['fontes']['Diário'] ?? null) ?>. Calculado em <?= data_br($d['calculado']) ?>. Veja também o <a href="/interno/?p=riscos">risco por empresa</a>.</p>
</header>
<form class="quadro quadro--filtros contratacoes-filtros" action="/interno/" method="get">
  <input type="hidden" name="p" value="contratos-risco">
  <p class="campo contratacoes-busca"><label for="cr-q">Empresa, número, processo ou objeto</label><input id="cr-q" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="120"></p>
  <p class="campo"><label for="cr-orgao">Órgão</label><select id="cr-orgao" name="orgao"><option value="">Todos</option>
<?php foreach ($orgaos as $k => $n): ?><option value="<?= e((string)$k) ?>"<?= $f['orgao'] === (string)$k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></p>
  <p class="campo"><label for="cr-nivel">Nível</label><select id="cr-nivel" name="nivel"><option value="">Todos</option>
<?php foreach ($rotulo as $k => $n): ?><option value="<?= $k ?>"<?= $f['nivel'] === $k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></p>
  <p class="campo"><label for="cr-fator">Fator</label><select id="cr-fator" name="fator"><option value="">Qualquer</option>
<?php foreach (Empresas::PESOS_CONTRATO as $k => [$pts, $nome]): ?><option value="<?= e($k) ?>"<?= $f['fator'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option><?php endforeach; ?></select></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Aplicar</button> <a href="/interno/?p=contratos-risco">Limpar</a>
    <a href="<?= e($link(['csv' => '1'])) ?>">Baixar CSV (<?= count($itens) ?>)</a></div>
</form>
<div class="numeros-prazo contratacoes-numeros">
<?php foreach ($rotulo as $k => $n): ?>
  <a class="numero-prazo" href="<?= e($link(['nivel' => $f['nivel'] === $k ? '' : $k])) ?>"<?= $f['nivel'] === $k ? ' aria-current="true"' : '' ?>><strong><?= (int)($porNivel[$k] ?? 0) ?></strong><span>risco <?= mb_strtolower($n) ?> (<?= $k === 'alto' ? '50 pontos ou mais e dois tipos de sinal' : ($k === 'medio' ? '25 a 49' : 'até 24') ?>)</span></a>
<?php endforeach; ?>
  <div class="numero-prazo"><strong><?= count($itens) ?></strong><span>contratos com algum fator, de <?= (int)$d['total'] ?> avaliados</span></div>
</div>
<figure class="quadro empresas-figura">
  <figcaption><strong>Fatores mais frequentes</strong> <span class="apoio">Quantos contratos do recorte têm cada fator; clique para filtrar.</span></figcaption>
  <ol class="empresas-barras">
<?php foreach ($porFator as $k => $n): ?>
    <li><a href="<?= e($link(['fator' => $k])) ?>"><?= e(Empresas::PESOS_CONTRATO[$k][1]) ?></a> <span class="apoio">(+<?= Empresas::PESOS_CONTRATO[$k][0] ?>)</span>
      <span class="empresas-barra <?= classe_passo('fatia-', 100 * $n / $maxFator) ?>"><span class="oculto-visualmente">: </span><?= $n ?></span></li>
<?php endforeach; ?>
  </ol>
</figure>
<section aria-labelledby="cr-fila"><h2 id="cr-fila">Fila <span class="apoio">(<?= count($itens) ?>)</span></h2>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Fila de risco por contrato, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Contratos pelo score de risco, maior primeiro; no empate, a publicação mais recente.</caption>
    <thead><tr><th scope="col">#</th><th scope="col">Contrato</th><th scope="col">Empresa</th><th scope="col">Pontos</th><th scope="col">Fatores (fonte)</th></tr></thead>
    <tbody>
<?php foreach (array_slice($itens, ($pagina - 1) * 50, 50) as $i => $c): ?>
      <tr><td><?= ($pagina - 1) * 50 + $i + 1 ?></td>
        <td><strong><?= e(ucfirst((string)$c['tipo'])) ?> <?= e((string)$c['numero']) ?></strong><br><span class="apoio"><?= e($c['orgao_nome']) ?></span><?= ($c['origem'] ?? 'diario') === 'siga' ? ' <span class="selo">só no SIGA</span>' : '' ?>
          <br><?= Contratacoes::processoHtml($c['processo']) ?>
          <br><span class="apoio"><?= e(mb_strimwidth((string)$c['objeto'], 0, 200, '…')) ?></span>
          <br><span class="apoio">Publicado de <?= data_br($c['primeira']) ?> a <?= data_br($c['ultima']) ?>; fim da vigência <?= data_br($c['fim']) ?>; <?= e(Contratacoes::SITUACOES[$c['situacao']] ?? $c['situacao']) ?></span></td>
        <td><a href="<?= e(Empresas::endereco(['cnpj' => $c['cnpj'], 'nome_normalizado' => ''])) ?>"><strong><?= e($c['empresa']) ?></strong></a><br><span class="apoio"><?= e(Empresas::cnpjFormatado($c['cnpj'])) ?></span></td>
        <td><strong><?= (int)$c['pontos'] ?></strong><br><span class="selo empresas-alerta<?= $c['nivel'] === 'alto' ? ' empresas-alerta--socio' : '' ?>"><?= $rotulo[$c['nivel']] ?></span></td>
        <td><ul class="empresas-detalhe"><?php foreach ($c['fatores'] as $k => $v): ?><li><strong><?= e(Empresas::PESOS_CONTRATO[$k][1]) ?></strong> (+<?= Empresas::PESOS_CONTRATO[$k][0] ?>): <?= e($v) ?><?php if (str_starts_with($k, 'empresa_')): ?> <a href="<?= e(Empresas::endereco(['cnpj' => $c['cnpj'], 'nome_normalizado' => ''])) ?>">ver ficha</a><?php endif; ?> <span class="apoio">[<?= e(Empresas::PESOS_CONTRATO[$k][2]) ?>]</span><?= fundamento_html('contrato', $k) ?><?= isset($c['em_duvida'][$k]) ? fp_em_duvida('contratos-risco', 'contrato', (string)$c['chave'], $k, $c['em_duvida'][$k], (string)$csrf) : (isset($c['conferidos'][$k]) ? fp_conferido($c['conferidos'][$k]) : '') . fp_acoes('contratos-risco', 'contrato', (string)$c['chave'], $k, (string)$csrf) ?></li><?php endforeach; ?>
          <?php foreach ($c['descartados'] ?? [] as $k => $dsc): ?><li><?= fp_descartado('contratos-risco', Empresas::PESOS_CONTRATO[$k][1], $dsc, (string)$csrf, 'contrato', (string)$c['chave'], $k) ?></li><?php endforeach; ?></ul></td></tr>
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
<?php foreach (Empresas::PESOS_CONTRATO as $k => [$pts, $nome, $fonte]): ?><tr><td><?= e($nome) ?></td><td>+<?= $pts ?></td><td><?= e($fonte) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <p>Dentro de cada grupo vale só o fator mais grave: risco da empresa (alto ou médio), modalidade (emergencial ou contratação direta) e valor (alto ou médio). Teto de 100 pontos. Alto: 50 ou mais; médio: 25 a 49; baixo: até 24.</p>
  <p>A unidade é o contrato do Diário com seus aditivos e apostilas, todo o governo, só com contratada de CNPJ (do texto ou da Receita pela razão social exata; o "aproximado" fica de fora). A sanção conta se estava em vigor na data de assinatura do contrato original (ou, sem ela, da primeira publicação): suspensão, impedimento ou inidoneidade do Estado (SIGA) ou da CGU (CEIS e CNEP) que alcance o Estado. Aditivo após o fim: assinado depois do fim da vigência anterior; sem data de assinatura, só se publicado mais de 30 dias depois, para não confundir com atraso de publicação. Valor, valor pago, modalidade e emergência vêm do contrato do SIGA com o mesmo processo e a mesma empresa (raiz do CNPJ); havendo mais de um, vale o de maior valor. Contratos sem esse par no SIGA não pontuam por esses fatores.</p>
</details>
<?php
$conteudo = ob_get_clean();
$titulo = 'Risco por contrato';
$larga = true;
require dirname(__DIR__) . '/layout.php';
