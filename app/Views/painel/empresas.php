<?php
/**
 * Fila completa das empresas, paginada, com filtros de nível, órgão, fator e texto.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$d = Empresas::riscosEmCache();
$orgaos = [];
Empresas::pastas();   // carrega o agrupamento das pastas: sem isso o rótulo cai no slug cru ("Secretaria de estado de inf")
foreach ($d['itens'] as $e) { foreach (Empresas::orgaosCanonicos(implode(',', $e['orgaos'])) as $o) { if (Empresas::pastaReconhecida($o)) { $orgaos[$o] = Empresas::rotuloOrgao($o); } } }
asort($orgaos);
$f = pn_filtros(Empresas::PESOS, $orgaos);
$busca = pn_limpo($f['q']);
$digitos = preg_replace('/\D/', '', $f['q']);
$palavras = Empresas::palavrasBusca($f['q']);   // palavras em qualquer ordem, como na busca do acervo
$casaNome = static fn (string $nome): bool => count(array_filter($palavras, static fn ($w) => str_contains(pn_limpo($nome), $w))) === count($palavras);
$itens = array_values(array_filter($d['itens'], static fn ($e) => (!$f['nivel'] || $e['nivel'] === $f['nivel']) && (!$f['orgao'] || in_array($f['orgao'], Empresas::orgaosCanonicos(implode(',', $e['orgaos'])), true))
    && (!$f['fator'] || isset($e['fatores'][$f['fator']]))
    && ($busca === '' || $casaNome($e['nome']) || ($digitos !== '' && str_contains((string) $e['cnpj'], $digitos)))));
if ($busca !== '') { $itens = Empresas::trechoPrimeiro($itens, $f['q'], static fn ($e) => $e['nome']); }   // o termo inteiro no nome vem antes; o resto fica na ordem da fila
$paginas = max(1, (int) ceil(count($itens) / PN_POR_PAGINA));
$pagina = min($f['pagina'], $paginas);
$processo = pn_processo();
// Busca por texto: além da fila (que descarta quem não tem fator), procura no acervo as empresas que não estão em nenhum item dela.
$acervo = $busca !== '' && $processo === '' ? pn_acervo($f['q'], array_flip(array_map('strval', array_column($d['itens'], 'raiz')))) : [];
// Com filtro de nível, órgão ou fator, a empresa pode estar na fila e ter ficado de fora só pelo filtro: aí não se diz "fora do acervo".
$casaFila = $busca !== '' && array_filter($d['itens'], static fn ($e) => $casaNome($e['nome']) || ($digitos !== '' && str_contains((string) $e['cnpj'], $digitos))) !== [];
$curta = mb_strlen(trim($f['q'])) < 3 && strlen($digitos) < 8;   // pn_acervo não varre o acervo com termo tão curto
// Empresa punida que nunca contratou no acervo: as sanções (CEIS, CNEP, SIGA) de quem não está na fila nem na lista acima. Só pessoa jurídica.
$sancoes = $busca !== '' && $processo === '' ? pn_sancoes_fora($f['q'], array_flip(array_map('strval', array_merge(array_column($d['itens'], 'raiz'), array_filter(array_column($acervo, 'raiz')))))) : ['linhas' => [], 'total' => 0, 'mais' => false];
// A sugestão vale mesmo havendo sanção: a sanção pode ser de OUTRA empresa com palavra igual no nome (bateria de 27/11, D25).
$sugestoes = $busca !== '' && $processo === '' && !$acervo && !$casaFila && !$curta && strlen($digitos) < 8 ? pn_sugestoes($f['q']) : [];
$vazio = $busca === '' ? 'Nenhuma empresa com estes filtros.'
    : ($acervo || $casaFila ? 'Nenhuma empresa na fila de risco com estes filtros.' . ($acervo ? ' As do acervo, sem indício na fila, estão abaixo.' : '')
    : ($sancoes['linhas'] ? 'Nenhuma empresa com este nome ou CNPJ tem contrato no acervo, mas há sanção registrada: veja abaixo. Confira o CNPJ antes de concluir que é a empresa da denúncia.' . ($sugestoes ? ' Há também nomes parecidos no acervo:' : '')
    : ($curta ? 'Nenhuma empresa na fila com este termo. Para buscar no acervo todo, use pelo menos 3 letras do nome ou 8 dígitos do CNPJ.'
    : 'Nenhum nome igual no acervo. Confira a grafia, busque pelo CNPJ ou por outra palavra do nome. O acervo cobre os contratos e licitações publicados no Diário a partir de 2019 e os contratos do Portal de Compras (SIGA) a partir de 2011; contratos de municípios e da União não estão aqui.')));
?>
<h1 class="titulo">Empresas<?= $processo === '' ? ' <span class="apoio">(' . count($itens) . ')</span>' : ' por processo' ?></h1>
<section class="painel" aria-label="Buscar empresa">
  <?php if ($processo === '' && $f['fator'] === 'socio_mesmo_orgao'): ?>
    <p class="prosa">Quais contratadas do mesmo órgão têm sócio em comum? Confira na ficha quando o vínculo existiu e consulte as atas para saber se disputaram o mesmo item.</p>
  <?php elseif ($processo === ''): ?>
    <p class="apoio">O total da fila conta empresas com indícios. A busca também consulta o acervo fora da fila. Abra a ficha para conferir os motivos e as fontes.</p>
  <?php endif; ?>
  <?= pn_form_busca('e-termo', $processo !== '' ? $processo : $f['q']) ?>
  <details class="filtro-fila"<?= $f['nivel'] !== '' || $f['orgao'] !== '' || $f['fator'] !== '' ? ' open' : '' ?>>
    <summary>Filtrar a fila de risco</summary>
    <?= pn_form_filtros('/painel/empresas', $f, Empresas::PESOS, $orgaos, '', true) ?>
  </details>
  <?= $processo === '' ? pn_etiquetas('/painel/empresas', $f, Empresas::PESOS, $orgaos, count($itens)) : '' ?>
</section>
<?php if ($processo !== ''): ?>
<section class="painel" aria-label="Resultado do processo"><?= pn_resultado_processo(Empresas::porProcesso($processo), array_column($d['itens'], null, 'raiz')) ?></section>
<?php else: ?>
<section class="painel" aria-label="Fila de empresas">
<?= count($itens) ? pn_fila_empresas(array_slice($itens, ($pagina - 1) * PN_POR_PAGINA, PN_POR_PAGINA), ($pagina - 1) * PN_POR_PAGINA + 1, false, ['pagina' => $pagina] + array_filter($f, static fn ($valor) => $valor !== ''))
    : '<p>' . e($vazio) . '</p>' . pn_lista_sugestoes($sugestoes) ?>
<?= pn_paginacao('/painel/empresas', $f, $pagina, $paginas) ?>
</section>
<?php if ($acervo): ?>
<section class="painel" aria-labelledby="c-acervo"><h2 id="c-acervo">No acervo, sem indício na fila (<?= count($acervo) ?>)</h2>
  <p class="apoio">Empresas que aparecem nos contratos e licitações do acervo e não pontuam em nenhum fator. Para a triagem isso também é resposta: nada apareceu nas bases públicas do painel. Os filtros de nível, órgão e fator não se aplicam aqui.</p>
  <?= pn_lista_acervo($acervo) ?>
</section>
<?php endif; ?>
<?php if ($sancoes['linhas']): ?>
<section class="painel" aria-labelledby="c-sancoes"><h2 id="c-sancoes">Sanções de empresas fora do acervo (<?= $sancoes['total'] > 30 ? '30 de ' . $sancoes['total'] : $sancoes['total'] ?>)</h2>
  <p class="apoio">Empresas com sanção registrada no CEIS e no CNEP (CGU) ou no Portal de Compras do Estado, sem contrato no acervo do Diário nem do SIGA, e fora da fila. A sanção não diz que houve contratação com o Estado do RJ. Só pessoa jurídica.</p>
  <?= pn_lista_sancoes_fora($sancoes) ?>
</section>
<?php endif; endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Empresas';
require __DIR__ . '/_layout.php';
