<?php
/**
 * Consulta à IA sobre um fator (como em /interno): o portal NÃO chama IA nenhuma; monta um texto sem nome de pessoa nem CPF
 * (Empresas::pacoteIa), que quem analisa copia, e guarda o parecer que cola de volta, com autor "NOME (INSTITUIÇÃO) via link".
 * A legenda (pseudônimo => nome real) fica só nesta tela, fora do texto copiável e do JSON. A IA ajuda, não decide.
 *
 * @var array $acesso
 * @var string $csrf
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
$texto = static fn (string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? trim((string) $_GET[$k]) : '';
[$alvo, $chave, $fator] = [$texto('alvo'), $texto('chave'), $texto('fator')];
$pacote = null;
$erro = '';
try {
    $pacote = Empresas::pacoteIa($alvo, $chave, $fator);
} catch (InvalidArgumentException $x) {
    $erro = $x->getMessage();
}
if ($pacote && isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="consulta-ia-' . date('Ymd') . '.json"');
    echo json_encode($pacote['dados'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);   // sem a legenda
    exit;
}
ob_start();
$revisao = $pacote ? (Empresas::revisoesAtivas()[$alvo][$chave][$fator] ?? null) : null;
$duvida = $revisao && $revisao['decisao'] === 'duvida' ? $revisao : null;
$volta = '/painel/consulta-ia?' . http_build_query(['alvo' => $alvo, 'chave' => $chave, 'fator' => $fator]);
$origem = $alvo === 'contrato' ? '/painel/contrato?' . http_build_query(['chave' => $chave]) : '/painel/empresa/' . $chave;
?>
<h1 class="titulo">Consulta à IA</h1>
<?= pn_aviso_do_get() ?>
<?php if (!$pacote): ?>
<section class="painel"><p class="aviso aviso--erro" role="alert"><?= e($erro ?: 'Caso não encontrado.') ?></p>
  <p><a href="/painel/">Voltar à visão geral</a></p></section>
<?php else: ?>
<section class="painel">
  <p class="aviso" role="note"><strong>A IA ajuda, não decide.</strong> O texto abaixo troca por pseudônimos os nomes completos (duas palavras ou mais) das pessoas já conhecidas e omite CPF. Nome abreviado, nome dentro da razão social de empresário individual ou MEI e pessoa citada só em texto livre do caso podem escapar: confira antes de enviar. Dos casos parecidos vão só a decisão e a data, sem o motivo. A legenda fica só nesta tela.</p>
  <p class="apoio">Fator: <strong><?= e($pacote['dados']['O fator em exame']['Fator']) ?></strong>. O portal não envia nada a serviço nenhum: você copia o texto, consulta a ferramenta que preferir e guarda o parecer aqui. <a href="<?= e($origem) ?>">Voltar ao caso</a>.</p>
</section>
<section class="painel" aria-labelledby="ia-texto-t"><h2 id="ia-texto-t">Texto para a ferramenta de IA</h2>
  <p class="campo"><label for="ia-texto" class="oculto-visualmente">Texto da consulta, sem nome de pessoa nem CPF</label>
    <textarea id="ia-texto" readonly rows="20"><?= e($pacote['texto']) ?></textarea></p>
  <p><button type="button" class="botao botao-copiar" data-copiar="<?= e($pacote['texto']) ?>" hidden>Copiar texto</button>
    <a href="<?= e($volta . '&json=1') ?>">Baixar os dados em JSON</a> <span class="apoio">(o mesmo conteúdo, sem a legenda)</span></p>
</section>
<section class="painel" aria-labelledby="ia-legenda-t"><h2 id="ia-legenda-t">Legenda das pessoas</h2>
  <p class="aviso aviso--erro" role="note"><strong>Só na tela, não envie.</strong> Ela liga cada "Pessoa" ao nome real. Fica fora do texto copiável e do JSON.</p>
<?php if (!$pacote['legenda']): ?>
  <p class="apoio">Nenhuma pessoa apareceu neste texto.</p>
<?php else: ?>
  <ul class="lista"><?php foreach ($pacote['legenda'] as $pseudonimo => $real): ?><li><strong><?= e((string) $pseudonimo) ?></strong>: <?= e((string) $real) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
</section>
<section class="painel" aria-labelledby="ia-parecer-t"><h2 id="ia-parecer-t">Parecer da IA</h2>
<?php if ($revisao && $revisao['parecer_ia'] !== null): ?>
  <p class="apoio">Guardado por <?= e((string) $revisao['parecer_por']) ?> em <?= data_br($revisao['parecer_em']) ?>, ferramenta: <?= e((string) $revisao['parecer_ferramenta']) ?>.
    É a resposta de uma ferramenta, não uma conclusão do portal: confira nos autos.</p>
  <div class="prosa"><?= nl2br(e((string) $revisao['parecer_ia'])) ?></div>
<?php else: ?>
  <p class="apoio">Nenhum parecer guardado para este fator.</p>
<?php endif; ?>
<?php if ($revisao && !$duvida): ?>
  <p class="apoio">Este fator já está marcado como falso positivo; o parecer só se guarda numa dúvida.</p>
<?php else: ?>
  <form method="post" action="/painel/">
    <h3>Guardar o parecer da IA</h3>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="parecer_ia">
    <input type="hidden" name="alvo" value="<?= e($alvo) ?>"><input type="hidden" name="chave" value="<?= e($chave) ?>">
    <input type="hidden" name="fator" value="<?= e($fator) ?>"><input type="hidden" name="volta" value="<?= e($volta) ?>">
    <p class="campo"><label for="ia-ferramenta">Ferramenta (nome e versão)</label><input id="ia-ferramenta" type="text" name="ferramenta" required maxlength="100"></p>
    <p class="campo"><label for="ia-parecer">Parecer (até 20.000 caracteres)</label><textarea id="ia-parecer" name="parecer" rows="10" required maxlength="20000"></textarea></p>
<?php if (!$duvida): ?>
    <p class="apoio">Este fator ainda não está em dúvida. Ao guardar o parecer, a dúvida é aberta com o motivo abaixo; o fator continua contando nos pontos.</p>
    <p class="campo"><label for="ia-motivo">O que ficou em dúvida (de 15 a 1000 caracteres)</label><textarea id="ia-motivo" name="motivo" rows="3" required minlength="15" maxlength="1000"></textarea></p>
<?php endif; ?>
    <button type="submit" class="botao">Guardar o parecer</button>
  </form>
<?php endif; ?>
</section>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Consulta à IA';
require __DIR__ . '/_layout.php';
