<?php
/**
 * Benefícios fiscais de ICMS (SEFAZ-RJ) e pedidos de incentivo da CPPDE (CODIN) na ficha da empresa.
 *
 * @var array $beneficios  BeneficiosFiscais::daEmpresa($raiz)
 */
declare(strict_types=1);
$sefaz = $beneficios['sefaz'] ?? [];
$cppde = $beneficios['cppde'] ?? [];
$coletaSefaz = $beneficios['coleta']['sefaz'] ?? null;
$coletaCppde = $beneficios['coleta']['cppde'] ?? null;
$ligacoes = [];
foreach ($cppde as $c) {
    if (!empty($c['cnpj_origem'])) {
        $ligacoes[$c['cnpj_origem']] = BeneficiosFiscais::LIGACOES[$c['cnpj_origem']] ?? $c['cnpj_origem'];
    }
}
$dataCarga = static fn (?string $c): string => $c ? ' (última carga em ' . data_br(substr((string) $c, 0, 10)) . ')' : '';
if (!$sefaz && !$cppde) {   // nada a mostrar: uma linha só, a explicação da ausência recolhida
    echo pn_vazio('c-ben', 'Benefícios fiscais e incentivos', 'Nenhum benefício fiscal ou pedido de incentivo localizado',
        '<p class="apoio">Nenhum benefício fiscal tributário de ICMS de caráter não geral localizado na consulta pública da SEFAZ-RJ para esta raiz' . e($dataCarga($coletaSefaz)) . '. A ausência nesta base não prova que a empresa nunca recebeu benefício: o recorte é de caráter não geral e a consulta é uma fotografia.</p>'
        . '<p class="apoio">Nenhum pedido localizado na planilha de resultados da CPPDE para esta raiz' . e($dataCarga($coletaCppde)) . '. Pedidos que a CODIN não permitiu ligar de forma unívoca a esta raiz não entram aqui. Essa ausência não encerra a verificação.</p>');
    return;
}
?>
<section class="painel" aria-labelledby="c-ben">
  <h2 id="c-ben">Benefícios fiscais e incentivos <span class="apoio">(<?= count($sefaz) ?> + <?= count($cppde) ?>)</span></h2>
  <p class="apoio">Dado público de pessoa jurídica. Receber benefício ou incentivo fiscal não é, por si, indício de irregularidade; é contexto para conferir a finalidade, as contrapartidas e o processo. Fica fora do score.</p>

  <h3>Benefícios fiscais de ICMS (SEFAZ-RJ)</h3>
<?php if ($sefaz): ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Benefícios fiscais de ICMS da SEFAZ-RJ, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Benefícios fiscais tributários de ICMS, de caráter não geral, da consulta pública da SEFAZ-RJ.</caption>
    <thead><tr><th scope="col">Norma</th><th scope="col">Benefício</th><th scope="col">Início da fruição</th><th scope="col">Fim</th><th scope="col">Processo</th><th scope="col">Situação</th><th scope="col">Estabelecimento</th></tr></thead>
    <tbody>
<?php foreach ($sefaz as $s): ?>
      <tr>
        <td><strong><?= e((string) ($s['legislacao'] ?: 'Norma não informada')) ?></strong></td>
        <td><?= e((string) ($s['tipos'] ?: 'tipo não informado')) ?></td>
        <td><?= $s['inicio'] ? data_br((string) $s['inicio']) : '—' ?></td>
        <td><?= $s['fim'] ? data_br((string) $s['fim']) : '—' ?></td>
        <td><?= $s['processo'] !== '' ? Contratacoes::processoHtml((string) $s['processo'], '') : '—' ?></td>
        <td><?= e((string) ($s['status'] ?: '—')) ?></td>
        <td><?= e(Empresas::cnpjFormatado((string) $s['cnpj'])) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Situação publicada na consulta pública da SEFAZ-RJ<?= $coletaSefaz ? ' em ' . data_br(substr((string) $coletaSefaz, 0, 10)) : '' ?>. A base publica os benefícios de caráter não geral em vigor; benefícios gerais, dependentes do produto, não entram nessa relação.</p>
<?php else: ?>
  <p class="apoio">Nenhum benefício fiscal tributário de ICMS de caráter não geral localizado na consulta pública da SEFAZ-RJ para esta raiz<?= $coletaSefaz ? ' (última carga em ' . data_br(substr((string) $coletaSefaz, 0, 10)) . ')' : '' ?>. A ausência nesta base não prova que a empresa nunca recebeu benefício: o recorte é de caráter não geral e a consulta é uma fotografia.</p>
<?php endif; ?>

  <h3>Pedidos e decisões de incentivo (CODIN/CPPDE)</h3>
<?php if ($cppde): ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Pedidos e decisões da CPPDE, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Resultados das deliberações da Comissão Permanente de Políticas para o Desenvolvimento Econômico (CPPDE) ligados a esta raiz.</caption>
    <thead><tr><th scope="col">Norma</th><th scope="col">Resultado</th><th scope="col">Publicação</th><th scope="col">Renúncia estimada (5 anos)</th><th scope="col">Investimento</th><th scope="col">Empregos incrementais</th><th scope="col">Processo</th><th scope="col">Município</th></tr></thead>
    <tbody>
<?php foreach ($cppde as $c): ?>
      <tr>
        <td><strong><?= e((string) $c['norma']) ?></strong><?php if (!empty($c['classificacao'])): ?><br><span class="apoio"><?= e((string) $c['classificacao']) ?></span><?php endif; ?></td>
        <td><?= e((string) ($c['resultado'] ?: 'não informado')) ?></td>
        <td><?= $c['publicacao_texto'] ? e((string) $c['publicacao_texto']) : ($c['publicacao_mais_recente'] ? data_br((string) $c['publicacao_mais_recente']) : '—') ?></td>
        <td><?= e(BeneficiosFiscais::dinheiro($c['renuncia'], $c['renuncia_texto'])) ?></td>
        <td><?= e(BeneficiosFiscais::dinheiro($c['investimento'], $c['investimento_texto'])) ?></td>
        <td><?= e(BeneficiosFiscais::quantidade($c['empregos'], $c['empregos_texto'])) ?></td>
        <td><?= $c['processo'] !== '' ? Contratacoes::processoHtml((string) $c['processo'], '') : '—' ?></td>
        <td><?= e((string) ($c['municipio'] ?: '—')) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">A planilha da CODIN não traz CNPJ. A ligação com esta ficha foi feita <?= e(implode('; ', $ligacoes)) ?: 'pela raiz do CNPJ' ?>; confira o processo SEI e a deliberação. A "Renúncia estimada (5 anos)" é uma estimativa da própria planilha, não o valor efetivamente deixado de arrecadar<?= $coletaCppde ? '; planilha carregada em ' . data_br(substr((string) $coletaCppde, 0, 10)) : '' ?>.</p>
<?php else: ?>
  <p class="apoio">Nenhum pedido localizado na planilha de resultados da CPPDE para esta raiz<?= $coletaCppde ? ' (última carga em ' . data_br(substr((string) $coletaCppde, 0, 10)) . ')' : '' ?>. Pedidos que a CODIN não permitiu ligar de forma unívoca a esta raiz não entram aqui.</p>
<?php endif; ?>
</section>
