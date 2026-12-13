<?php
/**
 * Um contrato do Diário com seus aditivos: fatores, histórico, órgão, processo (SEI), objeto e a empresa.
 * @var array $acesso
 * @var string $csrf
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_preco_medicamento.php';
$chave = is_string($_GET['chave'] ?? null) ? trim($_GET['chave']) : '';
$c = null;
foreach (Empresas::riscosContratosEmCache()['itens'] as $i) {
    if ($chave !== '' && $i['chave'] === $chave) { $c = $i; break; }
}
// Só com fator de contexto (valor, peso 0): fora da fila, mas a ficha abre e mostra o valor.
$c ??= $chave !== '' ? (Empresas::riscosContratosEmCache()['contexto'][$chave] ?? null) : null;
if (!$c) {
    http_response_code(404);
    $mensagem = 'Este contrato não aparece no score por contrato.';
    require __DIR__ . '/erro.php';
    return;
}
if (($_GET['resumo'] ?? '') === '1') {   // RF-NAR-3: o resumo de uma página (GET, ou POST da decisão do analista, sem gravar nada)
    require __DIR__ . '/_contrato_resumo.php';
    return;
}
ob_start();
$soSiga = ($c['origem'] ?? 'diario') === 'siga';
$historico = $soSiga ? [] : pn_historico_contrato($chave);
$precoMed = ctype_digit((string) ($c['siga'] ?? '')) ? PrecoMedicamento::doContrato((int) $c['siga']) : [];   // contexto, fora do score
$calculado = Empresas::riscosContratosEmCache()['calculado'] ?? null;
// Conformidade do órgão no PNCP (art. 94): indicador do órgão, fora do score. O mais antigo dos registros do mesmo processo.
$pncp = array_values(array_filter(PncpPublicacao::doProcesso(preg_replace('/\D/', '', (string) $c['processo'])), static fn ($r) => $r['status'] !== null));
// Prefere o termo inicial; o processo pode ter tambem empenhos e termos de adesao.
$pncp1 = array_values(array_filter($pncp, static fn ($r) => $r['tipo'] === PncpPublicacao::TIPO))[0] ?? $pncp[0] ?? null;
?>
<nav class="trilha" aria-label="Voltar"><a href="<?= e(pn_volta_fila('/painel/contratos', (string) $chave)) ?>">← Contratos</a></nav>
<h1 class="titulo"><?= e(ucfirst((string) $c['tipo']) . ' ' . $c['numero']) ?></h1>
<?= pn_aviso_do_get() ?>
<?php if (!empty($c['sancao_assinatura'])): ?>
<?= pn_pergunta_triagem($c, $soSiga) ?>
<?php endif; ?>
<p class="ficha-cnpj"><?= pn_pontos_ficha((int) $c['pontos'], (string) $c['nivel']) ?> · <?= e((string) $c['orgao_nome']) ?><?= $soSiga ? ' <span class="selo">só no SIGA</span>' : '' ?></p>
<?php if (empty($c['sancao_assinatura'])): ?>
<p class="nao-imprimir"><a href="<?= e(pn_url_resumo_contrato((string) $c['chave'])) ?>">Resumo para outra pessoa (1 página)</a></p>
<?php endif; ?>
<?= pn_botao_imprimir() ?>
<?php if ($pncp1 && $pncp1['status'] === 'inconsistente'): ?>
<p class="aviso">No PNCP a publicação (<?= data_br($pncp1['publicacao']) ?>) é anterior à assinatura (<?= data_br($pncp1['assinatura']) ?>): dado inconsistente na origem. Indicador do órgão, fora do score.</p>
<?php elseif ($pncp1 && $pncp1['status'] !== 'no_prazo'): ?>
<p class="aviso">Publicado no PNCP <?= (int) $pncp1['dias'] ?> dias úteis depois da assinatura (art. 94 da Lei 14.133: contrato ineficaz até a publicação). Indicador do órgão, fora do score.<?= $pncp1['status'] === 'fora_se_direta' ? ' Dentro do prazo de 20 dias úteis da licitação; fora do de 10 da contratação direta.' : '' ?><?= $pncp1['link'] ? ' <a href="' . e($pncp1['link']) . '" rel="noopener noreferrer" target="_blank">Ver no PNCP</a>' : '' ?></p>
<?php elseif ($pncp1): ?>
<p class="apoio">Publicado no PNCP em <?= data_br($pncp1['publicacao']) ?>.</p>
<?php endif; ?>
<?php if ($calculado): ?><p class="so-impressao apoio">Pontuação calculada em <?= data_br($calculado) ?>.</p><?php endif; ?>
<div class="grade">
  <section class="painel" aria-labelledby="k-dados"><h2 id="k-dados">O contrato</h2>
    <dl class="dados">
      <dt>Empresa</dt><dd><a href="/painel/empresa/<?= e((string) $c['raiz']) ?>"><?= e((string) $c['empresa']) ?></a> <span class="apoio"><?= e(Empresas::cnpjFormatado((string) $c['cnpj'])) ?></span></dd>
      <dt>Órgão</dt><dd><?= e((string) $c['orgao_nome']) ?></dd>
      <dt>Processo</dt><dd><?= Contratacoes::processoHtml($c['processo']) ?></dd>
      <dt>Objeto</dt><dd><?= e((string) ($c['objeto'] ?: 'Objeto não lido no extrato')) ?></dd>
<?php if ($soSiga): ?>
      <dt>Contratado</dt><dd>em <?= data_br($c['primeira']) ?> (data da contratação no SIGA)</dd>
<?php else: ?>
      <dt>Publicado</dt><dd>de <?= data_br($c['primeira']) ?> a <?= data_br($c['ultima']) ?> (<?= (int) $c['instrumentos'] ?> instrumento<?= (int) $c['instrumentos'] === 1 ? '' : 's' ?>)</dd>
<?php endif; ?>
      <dt>Fim da vigência</dt><dd><?= data_br($c['fim']) ?> · <?= e(Contratacoes::SITUACOES[$c['situacao']] ?? (string) $c['situacao']) ?></dd>
<?php if ($c['valor'] !== null): ?>
      <dt>Valor no SIGA</dt><dd>R$ <?= number_format((float) $c['valor'], 2, ',', '.') ?><?= $c['siga'] ? ' (SIGA ' . e((string) $c['siga']) . ')' : '' ?></dd>
<?php endif; ?>
    </dl>
  </section>
<?php if ($precoMed): ?>
  <section class="painel" aria-labelledby="k-preco-med"><h2 id="k-preco-med">Preço de medicamento</h2>
    <?= pn_preco_medicamento_nota() ?>
    <?= pn_preco_medicamento_tabela($precoMed, 'Medicamentos deste contrato do SIGA contra a mediana nacional e contra outros órgãos do Estado') ?>
  </section>
<?php endif; ?>
  <section class="painel" aria-labelledby="k-fat"><h2 id="k-fat">Fatores</h2>
    <p class="apoio">Indício para verificação, não prova de irregularidade.</p>
    <?= pn_fatores($c, 'contrato', (string) $c['chave'], $csrf, !empty($c['sancao_assinatura']) ? 'sancionada_na_assinatura' : '') ?>
    <?= pn_tres_perguntas($c, 'contrato', (bool) $precoMed) ?>
  </section>
</div>
<?= pn_minutas('contrato', (string) $c['chave'], false) ?>
<section class="painel" aria-labelledby="k-his"><h2 id="k-his">Histórico de publicações</h2>
<?php if ($soSiga): ?>
  <p class="apoio">Só no SIGA: sem extrato no Diário. Sem o Diário não se veem aditivos, vigência somada nem rescisão; só os fatores que o SIGA permite calcular foram avaliados.</p>
<?php elseif ($historico): ?>
  <ol class="lista"><?php foreach ($historico as $h): ?><li><?= e($h['texto']) ?> <a class="apoio" href="<?= e(portal('/ato/' . rawurlencode($h['ato_id']))) ?>">Abrir a publicação no Diário</a></li><?php endforeach; ?></ol>
<?php else: ?>
  <p class="apoio">Sem histórico de instrumentos carregado.</p>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = ucfirst((string) $c['tipo']) . ' ' . $c['numero'];
require __DIR__ . '/_layout.php';
