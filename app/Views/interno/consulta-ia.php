<?php
/**
 * ÁREA RESTRITA. Consulta à IA sobre um fator de um caso (migração 045). O portal NÃO chama IA nenhuma: monta um texto sem nome de
 * pessoa nem CPF (Empresas::pacoteIa), que o analista copia e leva à ferramenta que escolher, e guarda o parecer que ele cola de volta.
 * A IA ajuda, não decide: a decisão é do analista, com nome e motivo (marcar falso positivo, marcar em dúvida, decidir a dúvida).
 * A legenda (pseudônimo => nome real) fica só nesta tela, fora do texto copiável e fora do JSON.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/_falso-positivo.php';
$texto = static fn(string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? trim((string)$_GET[$k]) : '';
[$alvo, $chave, $fator] = [$texto('alvo'), $texto('chave'), $texto('fator')];
$pacote = null;
$erro = '';
try {
    $pacote = Empresas::pacoteIa($alvo, $chave, $fator);
} catch (InvalidArgumentException $x) {
    $erro = $x->getMessage();
}
if ($pacote && isset($_GET['json'])) {
    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="consulta-ia-' . date('Ymd') . '.json"');
    echo json_encode($pacote['dados'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);   // sem a legenda
    exit;
}
$revisao = $pacote ? (Empresas::revisoesAtivas()[$alvo][$chave][$fator] ?? null) : null;
$duvida = $revisao && $revisao['decisao'] === 'duvida' ? $revisao : null;
$volta = '/interno/?' . http_build_query(['p' => 'consulta-ia', 'alvo' => $alvo, 'chave' => $chave, 'fator' => $fator]);
?>
<header class="cabeca"><h1>Consulta à IA</h1>
<?= fp_aviso((string)($aviso ?? '')) ?>
<?php if (!$pacote): ?>
  <p class="aviso aviso--revogado" role="alert"><?= e($erro ?: 'Caso não encontrado.') ?></p>
  <p><a href="/interno/?p=riscos">Voltar ao risco das contratadas</a> · <a href="/interno/?p=contratos-risco">risco por contrato</a></p>
</header>
<?php else: ?>
  <p class="aviso" role="note"><strong>A IA ajuda, não decide.</strong> O texto abaixo troca por pseudônimos os nomes completos (duas palavras ou mais) das pessoas já conhecidas e omite CPF. Nome abreviado, nome dentro da razão social de empresário individual ou MEI e pessoa citada só em texto livre do caso podem escapar: confira antes de enviar. Dos casos parecidos vão só a decisão e a data, sem o motivo. A legenda fica só nesta tela.</p>
  <p class="apoio">Fator: <strong><?= e($pacote['dados']['O fator em exame']['Fator']) ?></strong>. O portal não envia nada a serviço nenhum: você copia o texto, consulta a ferramenta que preferir e guarda o parecer aqui. Quem decide é o analista, com nome e motivo, nos painéis de <a href="/interno/?p=riscos">risco das contratadas</a> e de <a href="/interno/?p=contratos-risco">risco por contrato</a>.</p>
</header>
<section aria-labelledby="ia-texto-t"><h2 id="ia-texto-t">Texto para a ferramenta de IA</h2>
  <p class="campo"><label for="ia-texto" class="oculto-visualmente">Texto da consulta, sem nome de pessoa nem CPF</label>
    <textarea id="ia-texto" readonly rows="24" cols="100"><?= e($pacote['texto']) ?></textarea></p>
  <p><button type="button" class="botao-copiar" data-copiar="<?= e($pacote['texto']) ?>" hidden>Copiar texto</button>
    <a href="<?= e($volta . '&json=1') ?>">Baixar os dados em JSON</a> <span class="apoio">(o mesmo conteúdo, sem a legenda)</span></p>
</section>
<section aria-labelledby="ia-legenda-t" class="quadro"><h2 id="ia-legenda-t">Legenda das pessoas</h2>
  <p class="aviso aviso--revogado" role="note"><strong>Só na tela, não envie.</strong> Ela liga cada "Pessoa" ao nome real. Fica fora do texto copiável e do JSON.</p>
<?php if (!$pacote['legenda']): ?>
  <p class="apoio">Nenhuma pessoa apareceu neste texto.</p>
<?php else: ?>
  <table class="tabela-atos"><caption class="oculto-visualmente">Pseudônimo e nome real; só na tela.</caption>
    <thead><tr><th scope="col">No texto</th><th scope="col">Nome real</th></tr></thead><tbody>
<?php foreach ($pacote['legenda'] as $pseudonimo => $real): ?>
      <tr><td><?= e((string)$pseudonimo) ?></td><td><?= e((string)$real) ?></td></tr>
<?php endforeach; ?>
    </tbody></table>
<?php endif; ?>
</section>
<section aria-labelledby="ia-parecer-t"><h2 id="ia-parecer-t">Parecer da IA</h2>
<?php if ($revisao && $revisao['parecer_ia'] !== null): ?>
  <div class="quadro"><p class="apoio">Guardado por <?= e((string)$revisao['parecer_por']) ?> em <?= data_br($revisao['parecer_em']) ?>, ferramenta: <?= e((string)$revisao['parecer_ferramenta']) ?>.
    É a resposta de uma ferramenta, não uma conclusão do portal: confira nos autos.</p>
    <div class="prosa"><?= nl2br(e((string)$revisao['parecer_ia'])) ?></div></div>
<?php else: ?>
  <p class="apoio">Nenhum parecer guardado para este fator.</p>
<?php endif; ?>
<?php if ($revisao && $revisao['decisao'] === 'falso_positivo'): ?>
  <p class="apoio">Este fator já está marcado como falso positivo; o parecer só se guarda numa dúvida.</p>
<?php else: ?>
  <form method="post" action="/interno/?p=consulta-ia" class="quadro">
    <h3>Guardar o parecer da IA</h3>
    <input type="hidden" name="csrf" value="<?= e((string)$csrf) ?>"><input type="hidden" name="acao" value="parecer_ia">
    <input type="hidden" name="alvo" value="<?= e($alvo) ?>"><input type="hidden" name="chave" value="<?= e($chave) ?>">
    <input type="hidden" name="fator" value="<?= e($fator) ?>"><input type="hidden" name="volta" value="<?= e($volta) ?>">
    <p class="campo"><label for="ia-ferramenta">Ferramenta (nome e versão)</label><input id="ia-ferramenta" type="text" name="ferramenta" required maxlength="100"></p>
    <p class="campo"><label for="ia-parecer">Parecer (até 20.000 caracteres)</label><textarea id="ia-parecer" name="parecer" rows="10" required maxlength="20000"></textarea></p>
<?php if (!$duvida): ?>
    <p class="apoio">Este fator ainda não está em dúvida. Ao guardar o parecer, a dúvida é aberta com o motivo abaixo; o fator continua contando nos pontos.</p>
    <p class="campo"><label for="ia-motivo">O que ficou em dúvida (de 15 a 1000 caracteres)</label><textarea id="ia-motivo" name="motivo" rows="3" required minlength="15" maxlength="1000"></textarea></p>
<?php endif; ?>
    <button type="submit" class="botao-leve">Guardar o parecer</button>
  </form>
<?php endif; ?>
</section>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Consulta à IA';
$larga = true;
require dirname(__DIR__) . '/layout.php';
