<?php
/**
 * Fila completa dos contratos, paginada, com filtros de nível, órgão, fator e texto.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$d = Empresas::riscosContratosEmCache();
$orgaos = [];
Empresas::pastas();   // carrega o agrupamento das pastas antes de rotular
foreach ($d['itens'] as $c) { $o = Empresas::canonico($c['orgao']); if (Empresas::pastaReconhecida($o)) { $orgaos[$o] = Empresas::rotuloOrgao($o); } }
asort($orgaos);
$f = pn_filtros(Empresas::PESOS_CONTRATO, $orgaos);
$busca = pn_limpo($f['q']);
$digitos = preg_replace('/\D/', '', $f['q']);
$itens = array_values(array_filter($d['itens'], static fn ($c) => (!$f['nivel'] || $c['nivel'] === $f['nivel']) && (!$f['orgao'] || Empresas::canonico($c['orgao']) === $f['orgao'])
    && (!$f['fator'] || isset($c['fatores'][$f['fator']]))
    && ($busca === '' || str_contains(pn_limpo($c['empresa'] . ' ' . $c['numero'] . ' ' . $c['processo'] . ' ' . $c['objeto']), $busca)
        || ($digitos !== '' && (str_contains((string) $c['cnpj'], $digitos) || str_contains(preg_replace('/\D/', '', (string) $c['processo']), $digitos))))));
$paginas = max(1, (int) ceil(count($itens) / PN_POR_PAGINA));
$pagina = min($f['pagina'], $paginas);
?>
<h1 class="titulo">Contratos <span class="apoio">(<?= count($itens) ?>)</span></h1>
<?php if ($f['fator'] === 'sancionada_na_assinatura'): ?>
<p class="prosa">A sanção valia na data do contrato? Abra a ficha e compare o intervalo da restrição com a assinatura. Se ela faltar, confira qual data o painel usou.</p>
<?php else: ?>
<p class="apoio">Esta fila reúne contratos com indícios. Filtre a seleção e abra uma ficha para conferir a fonte e os documentos do processo.</p>
<?php endif; ?>
<section class="painel"><?= pn_form_filtros('/painel/contratos', $f, Empresas::PESOS_CONTRATO, $orgaos, 'Empresa, CNPJ, nº do contrato, processo ou objeto') ?><?= pn_etiquetas('/painel/contratos', $f, Empresas::PESOS_CONTRATO, $orgaos, count($itens)) ?></section>
<section class="painel" aria-label="Fila de contratos">
<?= count($itens) ? pn_fila_contratos(array_slice($itens, ($pagina - 1) * PN_POR_PAGINA, PN_POR_PAGINA), ($pagina - 1) * PN_POR_PAGINA + 1, false, ['pagina' => $pagina] + array_filter($f, static fn ($valor) => $valor !== '')) : '<p>Nenhum contrato com estes filtros.</p>' ?>
<?= pn_paginacao('/painel/contratos', $f, $pagina, $paginas) ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Contratos';
require __DIR__ . '/_layout.php';
