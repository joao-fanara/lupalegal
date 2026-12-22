<?php
/**
 * Resumo de triagem de um contrato (RF-NAR-3): uma página para imprimir e copiar, no padrão do resumo da empresa. Incluído por contrato.php.
 * O texto gerado pelo painel fica separado da decisão do analista, que chega por POST, só é devolvida na página e NÃO é gravada
 * (sem banco, sem log com o conteúdo, sem sessão, sem endereço).
 *
 * @var array $acesso
 * @var string $csrf
 * @var array $c  o item do contrato
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
$f = 'sancionada_na_assinatura';
$pesos = Empresas::REVISAO_FATORES['contrato'];
$cache = Empresas::riscosContratosEmCache();
$fontes = $cache['fontes'] ?? [];
$sa = $c['sancao_assinatura'] ?? null;
$leitura = $sa ? Empresas::leituraSancaoAssinatura($sa) : null;
$nomeC = ucfirst((string) $c['tipo']) . ' ' . $c['numero'];
$chaveC = (string) $c['chave'];
$urlFicha = '/painel/contrato?' . http_build_query(['chave' => $chaveC]);
$urlResumo = pn_url_resumo_contrato($chaveC);

// Decisão do analista: validada e devolvida, nada mais.
$opcoes = ['pendente' => 'Pendente de documento', 'afastado' => 'Sinal afastado com justificativa', 'aprofundar' => 'Aprofundar análise'];
$form = ['decisao' => '', 'observacao' => ''];
$decisao = null;
$erroDecisao = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $op = is_string($_POST['decisao'] ?? null) ? $_POST['decisao'] : '';
    $obs = is_string($_POST['observacao'] ?? null) ? str_replace("\r\n", "\n", $_POST['observacao']) : '';
    $obs = trim((string) preg_replace('/[^\P{C}\n]+/u', '', $obs));   // sem caracteres de controle, só a quebra de linha
    $form = ['decisao' => $op, 'observacao' => $obs];
    if (!isset($opcoes[$op])) { $erroDecisao = 'Escolha uma das três decisões.'; }
    elseif (mb_strlen($obs) > 1000) { $erroDecisao = 'A observação passa de 1000 caracteres.'; }
    elseif ($op === 'afastado' && $obs === '') { $erroDecisao = 'Para afastar o sinal, escreva a justificativa.'; }
    else { $decisao = ['rotulo' => $opcoes[$op], 'observacao' => $obs]; }
}

// Quem consultou: na tela, com nome; no texto copiável, só a instituição (o ofício e a planilha não levam nome de pessoa física).
$bases = 'Bases: Receita ' . ($fontes['Receita'] ?? '—') . ', SIGA de ' . data_br($fontes['SIGA'] ?? null) . ', Diário até ' . data_br($fontes['Diário'] ?? null) . '.';
$quando = date('d/m/Y H:i');
$consulta = 'Consultado por ' . $acesso['nome'] . ' (' . $acesso['instituicao'] . ') em ' . $quando . '. ' . $bases;
$consultaTxt = 'Consultado pelo painel (' . $acesso['instituicao'] . ') em ' . $quando . '. ' . $bases;
$calculo = !empty($cache['calculado']) ? 'Pontuação e fatores calculados em ' . data_br((string) $cache['calculado']) . '.' : '';
$detalhes = pn_sem_pessoas(array_map('strval', $c['fatores']), (string) $c['raiz']);   // sem nome de pessoa física nem CPF, no HTML e no texto
$outros = $sa ? pn_outros_sinais($c, $f) : [];
$naoMostra = pn_texto_nao_mostra();
$aviso = 'Indícios para verificação, não prova de irregularidade.';
$cnpjTxt = Empresas::cnpjFormatado((string) $c['cnpj']);

$txt = ['RESUMO DE TRIAGEM DE CONTRATO', 'Texto gerado pelo painel. ' . $aviso, '', $nomeC . ' - ' . $c['empresa'] . ' - CNPJ ' . $cnpjTxt,
    'Órgão: ' . $c['orgao_nome'], 'Processo: ' . ($c['processo'] ?: 'não informado'), 'Objeto: ' . ($c['objeto'] ?: 'objeto não lido no extrato'), $consultaTxt];
if ($calculo !== '') { $txt[] = $calculo; }
$txt[] = '';
if ($leitura) {
    $r = Empresas::ROTEIRO['contrato'][$f];
    array_push($txt, 'PERGUNTA EM ABERTO: A restrição alcançava a empresa na assinatura?', $leitura['frase'] . ' Falta conferir o ato que definiu os efeitos da restrição.', '', 'O que o painel encontrou:');
    foreach ($leitura['eventos'] as [$data, $rotulo, $nota, $usada]) { $txt[] = '- ' . data_br($data) . ': ' . $rotulo . ($usada ? ' (data usada pelo painel)' : '') . '. ' . $nota; }
    if ($leitura['outra_data'] !== null) { $txt[] = $leitura['outra_data']; }
    array_push($txt, '', 'O que pode mudar a leitura: ' . $r[0] . '. O ato pode ter alcance diferente do indicado, ter sido suspenso ou envolver outro destinatário; a data usada pode pertencer a outro instrumento. Nenhuma dessas explicações foi confirmada.',
        'O que pedir primeiro: ' . $r[1] . '. Onde: ' . $r[2] . '.');
    if ($outros) { array_push($txt, '', 'Outros sinais, à parte (uma dúvida sobre um não confirma o outro): ' . implode('; ', $outros) . '.'); }
} else {
    $txt[] = 'Fatores (' . count($c['fatores']) . '):';
    foreach ($c['fatores'] as $k => $_) {
        $txt[] = '- ' . $pesos[$k][1] . ' (fonte: ' . $pesos[$k][2] . '): ' . $detalhes[$k];
        if (isset(Empresas::ROTEIRO['contrato'][$k])) { $txt[] = '  O que resolve: ' . Empresas::ROTEIRO['contrato'][$k][1] . '.'; }
    }
}
array_push($txt, '', 'O que esta ficha não mostra: ' . $naoMostra, $aviso);
if ($decisao) {
    array_push($txt, '', 'DECISÃO DO ANALISTA (observação humana; o painel não grava): ' . $decisao['rotulo'] . ($decisao['observacao'] !== '' ? '. Justificativa ou observação: ' . $decisao['observacao'] : '.'));
}
ob_start();
?>
<div class="resumo-pagina">
<nav class="trilha nao-imprimir" aria-label="Voltar"><a href="<?= e($urlFicha) ?>">← Voltar à ficha completa</a></nav>
<h1 class="titulo">Resumo de triagem: <?= e($nomeC) ?></h1>
<p class="apoio"><?= e($consulta) ?><?= $calculo !== '' ? ' ' . e($calculo) : '' ?></p>
<section class="painel" aria-labelledby="r-gerado"><p class="rotulo">Texto gerado pelo painel</p><h2 id="r-gerado">O contrato</h2>
  <dl class="dados">
    <dt>Empresa</dt><dd><?= e((string) $c['empresa']) ?> <span class="apoio">CNPJ <?= e($cnpjTxt) ?></span></dd>
    <dt>Órgão</dt><dd><?= Texto::exibir((string) $c['orgao_nome']) ?></dd>
    <dt>Processo</dt><dd><?= e((string) ($c['processo'] ?: 'não informado')) ?></dd>
    <dt>Objeto</dt><dd><?= Texto::exibir((string) ($c['objeto'] ?: 'Objeto não lido no extrato')) ?></dd>
  </dl>
</section>
<?php if ($leitura): $r = Empresas::ROTEIRO['contrato'][$f]; ?>
<section class="painel pergunta-triagem" aria-labelledby="r-pergunta"><p class="rotulo">Contrato · triagem em aberto</p>
  <h2 id="r-pergunta">A restrição alcançava a empresa na assinatura?</h2>
  <p><?= e($leitura['frase']) ?> Falta conferir o ato que definiu os efeitos da restrição.</p>
  <h3 class="subtitulo">O que o painel encontrou</h3>
  <ol class="lista pergunta-datas">
<?php foreach ($leitura['eventos'] as [$data, $rotulo, $nota, $usada]): ?>
    <li><time datetime="<?= e($data) ?>"><?= e(data_br($data)) ?></time> <strong><?= e($rotulo) ?></strong><?= $usada ? ' <span class="selo">data usada pelo painel</span>' : '' ?> <span class="apoio"><?= e($nota) ?></span></li>
<?php endforeach; ?>
  </ol>
<?php if ($leitura['outra_data'] !== null): ?>
  <p><?= e($leitura['outra_data']) ?></p>
<?php endif; ?>
  <h3 class="subtitulo">O que pode mudar a leitura</h3>
  <p><?= e($r[0]) ?>. O ato pode ter alcance diferente do indicado, ter sido suspenso ou envolver outro destinatário; a data usada pode pertencer a outro instrumento. Nenhuma dessas explicações foi confirmada.</p>
  <h3 class="subtitulo">O que pedir primeiro</h3>
  <p><?= e($r[1]) ?>.</p><p><strong>Onde:</strong> <?= e($r[2]) ?>.</p>
</section>
<?php if ($outros): ?>
<section class="painel" aria-labelledby="r-outros"><h2 id="r-outros">Outros sinais, à parte</h2>
  <p><?= e(implode('; ', $outros)) ?>. Uma dúvida sobre um não confirma o outro.</p>
</section>
<?php endif; else: ?>
<section class="painel" aria-labelledby="r-fatores"><h2 id="r-fatores">Fatores <span class="apoio">(<?= count($c['fatores']) ?>)</span></h2>
  <ul class="lista lista--fina">
<?php foreach ($c['fatores'] as $k => $_): ?>
    <li><strong><?= e($pesos[$k][1]) ?></strong> <span class="apoio">[<?= e($pesos[$k][2]) ?>]</span>: <?= e($detalhes[$k]) ?>
<?php if (isset(Empresas::ROTEIRO['contrato'][$k])): ?>
      <br><span class="apoio">O que resolve: <?= e(Empresas::ROTEIRO['contrato'][$k][1]) ?>.</span>
<?php endif; ?></li>
<?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<section class="painel" aria-labelledby="r-nao"><h2 id="r-nao">O que esta ficha não mostra</h2>
  <p class="apoio"><?= e($naoMostra) ?></p>
</section>
<p class="aviso" role="note"><?= e($aviso) ?></p>
<?php if ($decisao): ?>
<section class="painel decisao-analista" aria-labelledby="r-decisao"><h2 id="r-decisao">Decisão do analista <span class="apoio">(observação humana, não gravada)</span></h2>
  <p><strong><?= e($decisao['rotulo']) ?></strong></p>
<?php if ($decisao['observacao'] !== ''): ?>
  <p class="decisao-analista__texto"><?= nl2br(e($decisao['observacao'])) ?></p>
<?php endif; ?>
  <p class="apoio">Esta decisão existe só nesta página e no texto abaixo: o painel não a guarda. Ao sair da página, ela some.</p>
</section>
<?php endif; ?>
<section class="painel nao-imprimir" aria-labelledby="r-registrar"><h2 id="r-registrar">Registrar a decisão do analista</h2>
  <p class="apoio">Opcional. A decisão entra no resumo desta página e no texto copiável; o painel não grava nada.</p>
<?php if ($erroDecisao !== null): ?>
  <p class="aviso aviso--erro" role="alert">Decisão não incluída: <?= e($erroDecisao) ?></p>
<?php endif; ?>
  <form method="post" action="<?= e($urlResumo) ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="decisao_resumo">
    <fieldset><legend>Decisão</legend>
<?php foreach ($opcoes as $k => $rot): ?>
      <p class="campo"><label><input type="radio" name="decisao" value="<?= e($k) ?>" required<?= $form['decisao'] === $k ? ' checked' : '' ?>> <?= e($rot) ?></label></p>
<?php endforeach; ?>
    </fieldset>
    <p class="campo"><label for="obs-decisao">Justificativa ou observação (de 0 a 1000 caracteres; obrigatória para afastar o sinal)</label>
    <textarea id="obs-decisao" name="observacao" rows="4" maxlength="1000"><?= e($form['observacao']) ?></textarea></p>
    <button type="submit" class="botao">Incluir no resumo</button>
  </form>
</section>
<section class="painel nao-imprimir" aria-labelledby="c-copia"><h2 id="c-copia">Copiar resumo</h2>
  <p class="campo"><label for="resumo-texto">Texto puro, para o ofício ou a planilha (o texto do painel não traz nome de pessoa física; a observação do analista sai como foi escrita)</label>
  <textarea readonly class="resumo__texto" id="resumo-texto" rows="16"><?= e(implode("\n", $txt)) ?></textarea></p>
  <p><button type="button" class="botao" data-copiar-de="resumo-texto" hidden>Copiar resumo</button></p>
</section>
<p class="nao-imprimir"><button type="button" class="botao" data-imprimir hidden>Imprimir</button> <a class="botao" href="<?= e($urlFicha) ?>">Voltar à ficha completa</a></p>
</div>
<?php
$conteudo = ob_get_clean();
$titulo = 'Resumo de triagem: ' . $nomeC;
require __DIR__ . '/_layout.php';
