<?php
/**
 * Um contrato do Diário com seus aditivos: fatores, histórico, órgão, processo (SEI), objeto e a empresa.
 * @var array $acesso
 * @var string $csrf
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
$chave = is_string($_GET['chave'] ?? null) ? trim($_GET['chave']) : '';
$c = null;
foreach (Empresas::riscosContratosEmCache()['itens'] as $i) {
    if ($chave !== '' && $i['chave'] === $chave) { $c = $i; break; }
}
if (!$c) {
    http_response_code(404);
    $mensagem = 'Este contrato não aparece no score por contrato.';
    require __DIR__ . '/erro.php';
    return;
}
ob_start();
$historico = pn_historico_contrato($chave);
$calculado = Empresas::riscosContratosEmCache()['calculado'] ?? null;
// Conformidade do órgão no PNCP (art. 94): indicador do órgão, fora do score. O mais antigo dos registros do mesmo processo.
$pncp = array_values(array_filter(PncpPublicacao::doProcesso(preg_replace('/\D/', '', (string) $c['processo'])), static fn ($r) => $r['status'] !== null));
// Prefere o termo inicial; o processo pode ter tambem empenhos e termos de adesao.
$pncp1 = array_values(array_filter($pncp, static fn ($r) => $r['tipo'] === PncpPublicacao::TIPO))[0] ?? $pncp[0] ?? null;
?>
<nav class="trilha" aria-label="Voltar"><a href="/painel/contratos">← Contratos</a></nav>
<h1 class="titulo"><?= e(ucfirst((string) $c['tipo']) . ' ' . $c['numero']) ?></h1>
<?= pn_aviso_do_get() ?>
<p class="ficha-cnpj"><?= pn_pontos_ficha((int) $c['pontos'], (string) $c['nivel']) ?> · <?= e((string) $c['orgao_nome']) ?></p>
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
      <dt>Publicado</dt><dd>de <?= data_br($c['primeira']) ?> a <?= data_br($c['ultima']) ?> (<?= (int) $c['instrumentos'] ?> instrumento<?= (int) $c['instrumentos'] === 1 ? '' : 's' ?>)</dd>
      <dt>Fim da vigência</dt><dd><?= data_br($c['fim']) ?> · <?= e(Contratacoes::SITUACOES[$c['situacao']] ?? (string) $c['situacao']) ?></dd>
<?php if ($c['valor'] !== null): ?>
      <dt>Valor no SIGA</dt><dd>R$ <?= number_format((float) $c['valor'], 2, ',', '.') ?><?= $c['siga'] ? ' (SIGA ' . e((string) $c['siga']) . ')' : '' ?></dd>
<?php endif; ?>
    </dl>
  </section>
  <section class="painel" aria-labelledby="k-fat"><h2 id="k-fat">Fatores</h2>
    <p class="apoio">Indício para verificação, não prova de irregularidade.</p>
    <?= pn_fatores($c, 'contrato', (string) $c['chave'], $csrf) ?>
  </section>
</div>
<section class="painel" aria-labelledby="k-his"><h2 id="k-his">Histórico de publicações</h2>
<?php if ($historico): ?>
  <ol class="lista"><?php foreach ($historico as $h): ?><li><?= e($h['texto']) ?> <a class="apoio" href="<?= e(portal('/ato/' . rawurlencode($h['ato_id']))) ?>">Abrir a publicação no Diário</a></li><?php endforeach; ?></ol>
<?php else: ?>
  <p class="apoio">Sem histórico de instrumentos carregado.</p>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = ucfirst((string) $c['tipo']) . ' ' . $c['numero'];
require __DIR__ . '/_layout.php';
