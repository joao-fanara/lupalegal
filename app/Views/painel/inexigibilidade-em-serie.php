<?php
/**
 * Alertas de contratação do painel: (1) inexigibilidade em série (RF-INX-2) e (2) contrato fora do ramo principal (RF-INX-4) e (3) preço por unidade (RF-PU-4).
 * Contexto para verificação, fora do score; nunca na ficha pública.
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$atualizar = isset($_GET['atualizar']);
$lista = Empresas::inexigibilidadesEmSerie($atualizar);
$fora = Empresas::foraDoRamoLista($atualizar);
$pu = Empresas::precosUnidadeLista($atualizar);
$todosCasos = Leitura::casosComPadrao();
$casos = array_values(array_filter($todosCasos, static fn (array $c): bool => $c['padrao_ate'] === null));
$encerrados = array_values(array_filter($todosCasos, static fn (array $c): bool => $c['padrao_ate'] !== null));
$todosOrgaos = Leitura::orgaosComPadrao();
$orgaos = array_values(array_filter($todosOrgaos, static fn (array $o): bool => $o['vigente']));
$orgaosEncerrados = array_values(array_filter($todosOrgaos, static fn (array $o): bool => !$o['vigente']));
$eventos = Eventos::lista();
$brl = static fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
$qtd = static fn (array $l, bool $plural = true): string => number_format((int) $l['quantidade'], 0, ',', '.') . ' ' . ($l['fonte'] === 'siga' ? $l['unidade'] . ' (item ' . $l['id_item'] . ')' : Empresas::rotuloUnidade($l['unidade'], $plural));
$ver = static fn (array $l): string => $l['fonte'] === 'siga' ? 'SIGA, contratação ' . e((string) $l['processo'])
    : '<a href="' . e(portal('/ato/' . rawurlencode((string) $l['ato_id']))) . '">Abrir no Diário</a> (' . ($l['fonte'] === 'extrato' ? 'extrato' : 'despacho') . ')';
?>
<h1 class="titulo">Alertas de contratação</h1>
<div class="aviso" role="note"><p><strong>Indício para verificação, não prova.</strong> Nada aqui entra no score. Inexigibilidade é legal quando a
  competição é inviável, e uma empresa pode ter mais de uma atividade; confira o processo e a justificativa antes de qualquer conclusão.
  Fonte: Portal de Compras (SIGA), Receita e Diário Oficial.</p></div>
<nav aria-label="Nesta página"><ul><li><a href="#casos">Padrão vigente (<?= count($casos) ?>)</a></li><li><a href="#encerrados">Padrão encerrado (<?= count($encerrados) ?>)</a></li><li><a href="#orgaos">Órgãos com padrão (<?= count($orgaos) ?><?= $orgaosEncerrados ? ', mais ' . count($orgaosEncerrados) . ' que já foram' : '' ?>)</a></li><li><a href="#eventos">Eventos (<?= count($eventos['vigentes']) ?> vigentes, <?= count($eventos['encerrados']) ?> encerrados, <?= count($eventos['vigentes']) + count($eventos['encerrados']) + count($eventos['outros']) ?> no catálogo)</a></li><li><a href="#serie">Inexigibilidade em série (<?= count($lista) ?>)</a></li><li><a href="#fora-do-ramo">Contrato fora do ramo principal (<?= count($fora) ?>)</a></li><li><a href="#preco-unidade">Preço por unidade (<?= count($pu['saltos']) ?> saltos, <?= count($pu['iguais']) ?> preços iguais, <?= count($pu['acima_mediana'] ?? []) ?> acima da mediana)</a></li></ul></nav>
<section class="painel" aria-labelledby="casos">
<h2 id="casos">Padrão vigente <span class="apoio">(<?= count($casos) ?>)</span></h2>
<p class="prosa"><?= e(Leitura::PADRAO_EMPRESA) ?> Do mais recente para o mais antigo. <strong>Indício para verificação, não acusação:</strong> a ficha da empresa mostra cada fato, o quanto ele é raro e o documento que decide.
  Os relatórios semanal e mensal estão em <a href="/painel/relatorios">Relatórios</a>.</p>
<p class="apoio">Pela regra: pistas raras (10% ou menos dos fornecedores privados com contrato desde 2019) de três ou mais famílias (preço, modalidade, cadastro, rede, tempo e contradição), cada uma valendo até 24 meses depois da última evidência.</p>
<?php if (!$casos): ?>
  <p>Nenhum caso com padrão vigente no histórico gravado.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Casos com padrão vigente, do que virou padrão há menos tempo para o mais antigo</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Raiz do CNPJ</th><th scope="col">Famílias com pista</th><th scope="col">Padrão desde</th></tr></thead>
    <tbody>
<?php foreach ($casos as $c): ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($c['raiz'])) ?>"><?= e($c['nome'] !== '' ? $c['nome'] : $c['raiz']) ?></a></th>
        <td><?= e($c['raiz']) ?></td><td><?= e(implode(', ', $c['familias'])) ?></td><td><?= e(data_br($c['padrao_desde'])) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<section class="painel" aria-labelledby="encerrados">
<h2 id="encerrados">Padrão encerrado <span class="apoio">(<?= count($encerrados) ?>)</span></h2>
<p class="prosa">Casos em que três ou mais famílias convergiram no passado e hoje já não valem (cada pista vale até 24 meses depois da última evidência). Ficam aqui para consulta, do que se encerrou há menos tempo para o mais antigo; não entram na fila de prioridade nem no lote da IA.</p>
<?php if (!$encerrados): ?>
  <p>Nenhum caso com padrão encerrado no histórico gravado.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Casos com padrão encerrado, do que se encerrou há menos tempo para o mais antigo</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Raiz do CNPJ</th><th scope="col">Famílias com pista</th><th scope="col">Padrão de</th><th scope="col">até</th></tr></thead>
    <tbody>
<?php foreach ($encerrados as $c): ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($c['raiz'])) ?>"><?= e($c['nome'] !== '' ? $c['nome'] : $c['raiz']) ?></a></th>
        <td><?= e($c['raiz']) ?></td><td><?= e(implode(', ', $c['familias'])) ?></td><td><?= e(data_br($c['padrao_desde'])) ?></td><td><?= e(data_br($c['padrao_ate'])) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<section class="painel" aria-labelledby="orgaos">
<h2 id="orgaos">Órgãos com padrão <span class="apoio">(<?= count($orgaos) ?>)</span></h2>
<p class="prosa"><?= e(Leitura::PADRAO_ORGAO) ?> <strong>Indício para verificação, não acusação:</strong> a página do órgão mostra cada fato, o quanto ele é raro entre as unidades e o documento que decide.</p>
<p class="apoio">Pela regra: unidades do SIGA com R$ 10 milhões ou mais em contratos com fornecedor privado nos últimos 24 meses e pistas de três ou mais famílias (concentração do valor, modalidade, fornecedores em padrão e categoria de objeto atípica), cada pista entre as 10% de unidades mais altas.</p>
<?php if (!$todosOrgaos): ?>
  <p>Nenhum órgão com padrão no histórico gravado.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Órgãos com padrão, do que virou padrão há menos tempo para o mais antigo</caption>
    <thead><tr><th scope="col">Unidade</th><th scope="col">Famílias com pista</th><th scope="col">Padrão desde</th></tr></thead>
    <tbody>
<?php foreach ($todosOrgaos as $o): ?>
      <tr><th scope="row"><a href="/painel/orgao/<?= e(rawurlencode(strtolower($o['sigla']))) ?>"><?= e($o['sigla'] . ($o['nome'] !== '' ? ' - ' . $o['nome'] : '')) ?></a></th>
        <td><?= e(implode(', ', $o['familias'])) ?></td><td><?= $o['vigente'] ? e(data_br($o['padrao_desde'])) : 'Foi padrão desde ' . e(data_br($o['padrao_desde'])) . '; hoje não é' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<section class="painel" aria-labelledby="eventos">
<h2 id="eventos">Eventos <span class="apoio">(<?= count($eventos['vigentes']) ?> vigentes, <?= count($eventos['encerrados']) ?> encerrados)</span></h2>
<p class="prosa"><?= e(Eventos::PADRAO_EVENTO) ?> <strong>Indício para verificação, não acusação:</strong> a página do evento mostra cada fato, o documento que decide e uma minuta de pedido de informação por unidade.</p>
<p class="apoio">Pela regra: evento do catálogo (confirmado por pessoa), edição por ano de contratação, cinco sinais (compra dispersa, modalidade, preço, fornecedores, exclusividade) e pistas de três ou mais famílias na mesma edição. O corte dos 10% mais altos só vale com <?= (int) $eventos['minimo'] ?> edições ou mais no catálogo; hoje há <?= (int) $eventos['n_edicoes'] ?>.</p>
<?php
$tabelaEventos = static function (string $legenda, array $linhas, string $vazio): void {
    if (!$linhas) { echo '<p>' . e($vazio) . '</p>'; return; }
    echo '<div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela"><caption>' . e($legenda) . '</caption>'
        . '<thead><tr><th scope="col">Evento</th><th scope="col">Edições com contrato</th><th scope="col">Edição mais recente</th><th scope="col">Grau</th><th scope="col">Famílias com pista</th><th scope="col">Padrão em</th></tr></thead><tbody>';
    foreach ($linhas as $x) {
        echo '<tr><th scope="row"><a href="/painel/evento/' . e(rawurlencode($x['id'])) . '">' . e($x['nome']) . '</a></th><td>' . (int) $x['edicoes'] . '</td><td>' . ($x['ultima'] !== null ? (int) $x['ultima'] : '—') . '</td>'
            . '<td>' . e(['padrao' => 'padrão', 'pista' => 'pista', 'anotacao' => 'anotação', 'nenhum' => 'nenhum achado'][$x['grau']] ?? $x['grau']) . '</td><td>' . e(implode(', ', $x['familias'])) . '</td><td>' . e(implode(', ', $x['padrao_anos'])) . '</td></tr>';
    }
    echo '</tbody></table></div>';
};
$porque = $eventos['calculado'] ? 'Nenhum evento do catálogo tem pistas de três famílias na edição mais recente.' : 'Nenhum evento pode estar em padrão ainda: o catálogo tem ' . (int) $eventos['n_edicoes'] . ' edições com contrato, menos que as ' . (int) $eventos['minimo'] . ' que o corte dos 10% exige, e até lá todo achado de evento é anotação.';
$porqueEnc = $eventos['calculado'] ? 'Nenhum evento do catálogo teve padrão numa edição anterior.' : 'Nenhum evento teve padrão encerrado: com o catálogo abaixo de ' . (int) $eventos['minimo'] . ' edições, todo achado é anotação.';
?>
<h3>Padrão vigente (<?= count($eventos['vigentes']) ?>)</h3>
<?php $tabelaEventos('Eventos com padrão vigente, na edição mais recente', $eventos['vigentes'], $porque); ?>
<h3>Padrão encerrado (<?= count($eventos['encerrados']) ?>)</h3>
<?php $tabelaEventos('Eventos com padrão encerrado, numa edição anterior', $eventos['encerrados'], $porqueEnc); ?>
<h3>Demais eventos do catálogo (<?= count($eventos['outros']) ?>)</h3>
<?php $tabelaEventos('Eventos do catálogo sem padrão', $eventos['outros'], 'Todos os eventos do catálogo estão nas listas acima.'); ?>
</section>
<section class="painel" aria-labelledby="serie">
<h2 id="serie">Inexigibilidade em série <span class="apoio">(<?= count($lista) ?>)</span></h2>
<p class="prosa">Empresas contratadas por inexigibilidade (SIGA) por duas ou mais unidades do Estado em uma janela de até 180 dias,
  somando R$ 5 milhões ou mais. Ficam de fora os entes públicos e as atividades em que isso é rotina (concessionárias, correios,
  bancos, administração pública). Os reforços são sinais de contexto, como CNAE de eventos, objeto de curso ou evento, sede fora do
  Rio, capital baixo diante do maior contrato e ramo do contrato só em CNAE secundário.</p>
<?php if (!$lista): ?>
  <p>Nenhuma empresa com inexigibilidade em série nos dados carregados.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Empresas com inexigibilidade em série, por valor na janela, do maior para o menor</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Unidades</th><th scope="col">Contratos</th><th scope="col">Valor na janela</th><th scope="col">Período</th><th scope="col">Reforços</th><th scope="col">Apurações no Diário</th></tr></thead>
    <tbody>
<?php foreach ($lista as $i): $s = $i['serie']; ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($i['raiz'])) ?>"><?= e($i['nome'] !== '' ? $i['nome'] : $i['raiz']) ?></a></th>
        <td><?= (int) $s['unidades'] ?></td><td><?= (int) $s['contratos'] ?></td><td><?= e($brl((float) $s['valor'])) ?></td>
        <td><?= e(data_br($s['de'])) ?> a <?= e(data_br($s['ate'])) ?></td>
        <td><?= $i['reforcos'] ? e(implode('; ', $i['reforcos'])) : '<span class="apoio">nenhum</span>' ?></td>
        <td><?= (int) $i['apuracoes'] ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<section class="painel" aria-labelledby="fora-do-ramo">
<h2 id="fora-do-ramo">Contrato fora do ramo principal <span class="apoio">(<?= count($fora) ?>)</span></h2>
<p class="prosa">Sociedades empresárias com R$ 1 milhão ou mais, desde 2021, numa categoria de objeto (curso, castração, evento, vigilância, refeição,
  limpeza, obra, locação de veículos, software) cujo ramo não é o CNAE principal da empresa na Receita, mas aparece só entre os CNAEs secundários.
  Quando nenhum CNAE cobre o objeto, o caso fica de fora: é outro sinal, ainda com muito ruído. A categoria vem de padrões de texto do objeto.</p>
<?php if (!$fora): ?>
  <p>Nenhuma empresa com contrato fora do ramo principal nos dados carregados.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Contratos fora do ramo principal, por valor, do maior para o menor</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Categoria do objeto</th><th scope="col">Valor</th><th scope="col">Contratos</th><th scope="col">Modalidades</th><th scope="col">CNAE principal</th><th scope="col">CNAE secundário que cobre</th></tr></thead>
    <tbody>
<?php foreach ($fora as $f): ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($f['raiz'])) ?>"><?= e($f['nome'] !== '' ? $f['nome'] : $f['raiz']) ?></a></th>
        <td><?= e($f['categoria']) ?></td><td><?= e($brl((float) $f['valor'])) ?></td><td><?= (int) $f['contratos'] ?></td>
        <td><?php $m = []; foreach ($f['modalidades'] as $t => $n) { $m[] = ($t !== '' ? $t : 'sem modalidade') . ' (' . (int) $n . ')'; } echo e(implode('; ', $m)); ?></td>
        <td><?= e((string) ($f['principal'] ?? '—')) ?></td><td><?= e($f['secundario']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<section class="painel" aria-labelledby="preco-unidade">
<h2 id="preco-unidade">Preço por unidade <span class="apoio">(<?= count($pu['saltos']) ?> saltos, <?= count($pu['iguais']) ?> preços iguais)</span></h2>
<p class="prosa">Despachos de dispensa e inexigibilidade que informam a quantidade comprada (vagas, inscrições, licenças e similares) e o valor.
  O preço por unidade é o valor dividido pela quantidade. <strong>É indício, não acusação:</strong> o preço sai do texto do despacho por
  padrões de texto, o que for ambíguo fica de fora, e objetos diferentes (curso presencial, pacote, ferramenta) têm preços diferentes.
  Confira o despacho antes de qualquer conclusão. A fonte principal são os itens dos contratos do SIGA (quantidade e valor unitário do contrato, com o código do
  item do catálogo); o Diário entra para o que não está no SIGA, e o mesmo contrato conta uma vez.</p>
<h3>Salto de preço do mesmo fornecedor</h3>
<p class="prosa">Compra de R$ 1 milhão ou mais, de 100 unidades ou mais, com preço por unidade 2 vezes ou mais o menor preço anterior da mesma empresa, no mesmo item do SIGA (ou, no Diário, na mesma unidade), em até 365 dias. Só fornecedor privado (natureza jurídica 2xxx, sem empresa pública nem economia mista). Ordem: excesso, a diferença para o preço anterior vezes a quantidade.</p>
<?php if (!$pu['saltos']): ?>
  <p>Nenhum salto nos dados carregados.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Saltos de preço por unidade, do maior excesso para o menor</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Data</th><th scope="col">Órgão</th><th scope="col">Quantidade</th><th scope="col">Valor</th><th scope="col">Preço anterior</th><th scope="col">Preço por unidade</th><th scope="col">Vezes</th><th scope="col">Publicação</th></tr></thead>
    <tbody>
<?php foreach ($pu['saltos'] as $l): ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($l['raiz'])) ?>"><?= e($l['nome'] !== '' ? $l['nome'] : $l['raiz']) ?></a></th>
        <td><?= e(data_br($l['data'])) ?></td><td><?= Texto::exibir((string) ($l['orgao'] ?? '')) ?></td>
        <td><?= e($qtd($l, (int) $l['quantidade'] !== 1)) ?></td>
        <td><?= e($brl((float) $l['valor'])) ?></td><td><?= e($brl((float) $l['anterior'])) ?></td><td><?= e($brl((float) $l['preco'])) ?></td>
        <td><?= e(number_format((float) $l['vezes'], 1, ',', '.')) ?></td>
        <td><?= $ver($l) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
<h3>Mesmo preço em fornecedores diferentes</h3>
<p class="prosa">Duas ou mais empresas (raízes de CNPJ diferentes) com o mesmo preço por unidade, ao centavo, em compras de 100 unidades ou mais (mesmo item do SIGA, ou mesma unidade no Diário), só fornecedores privados, pelo maior valor do grupo.</p>
<?php if (!$pu['iguais']): ?>
  <p>Nenhum preço igual nos dados carregados.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Despachos de fornecedores diferentes com o mesmo preço por unidade</caption>
    <thead><tr><th scope="col">Preço por unidade</th><th scope="col">Empresa</th><th scope="col">Data</th><th scope="col">Órgão</th><th scope="col">Quantidade</th><th scope="col">Valor</th><th scope="col">Publicação</th></tr></thead>
    <tbody>
<?php foreach ($pu['iguais'] as $grupo): foreach ($grupo as $l): ?>
      <tr><th scope="row"><?= e($brl((float) $l['preco'])) ?> por <?= e($l['fonte'] === 'siga' ? 'unidade do item ' . $l['id_item'] : Empresas::rotuloUnidade($l['unidade'])) ?></th>
        <td><a href="/painel/empresa/<?= e(rawurlencode($l['raiz'])) ?>"><?= e($l['nome'] !== '' ? $l['nome'] : $l['raiz']) ?></a></td>
        <td><?= e(data_br($l['data'])) ?></td><td><?= Texto::exibir((string) ($l['orgao'] ?? '')) ?></td>
        <td><?= e($qtd($l)) ?></td>
        <td><?= e($brl((float) $l['valor'])) ?></td>
        <td><?= $ver($l) ?></td></tr>
<?php endforeach; endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
<h3>Acima da mediana do Estado</h3>
<p class="prosa">Itens do catálogo do SIGA com 5 ou mais compras no ano em que uma compra pagou 3 vezes ou mais a mediana do Estado, com excesso (diferença para a mediana vezes a quantidade) de R$ 1 milhão ou mais.
  Ficam de fora os preços a 10, 100 ou 1.000 vezes a mediana, que costumam ser caixa contra unidade. Os 50 maiores excessos.</p>
<?php if (empty($pu['acima_mediana'])): ?>
  <p>Nenhum item acima da mediana nos dados carregados.</p>
<?php else: ?>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Itens do SIGA pagos acima da mediana do Estado, do maior excesso para o menor</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Item</th><th scope="col">Data</th><th scope="col">Órgão</th><th scope="col">Quantidade</th><th scope="col">Preço pago</th><th scope="col">Mediana</th><th scope="col">Vezes a mediana</th><th scope="col">Excesso</th></tr></thead>
    <tbody>
<?php foreach ($pu['acima_mediana'] as $l): ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($l['raiz'])) ?>"><?= e($l['nome'] !== '' ? $l['nome'] : $l['raiz']) ?></a></th>
        <td><?= (int) $l['id_item'] ?>: <?= e(mb_substr((string) $l['descricao'], 0, 100)) ?></td><td><?= e(data_br($l['data'])) ?></td><td><?= Texto::exibir((string) ($l['orgao'] ?? '')) ?></td>
        <td><?= e(number_format((float) $l['quantidade'], 0, ',', '.')) ?></td><td><?= e($brl((float) $l['preco'])) ?></td><td><?= e($brl((float) $l['mediana'])) ?></td>
        <td><?= e(number_format((float) $l['razao'], 1, ',', '.')) ?></td><td><?= e($brl((float) $l['excesso'])) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
<h3>Maiores preços por unidade</h3>
<p class="prosa">Os 30 maiores preços por unidade nos despachos e extratos do Diário de 100 unidades ou mais, por unidade, com a mediana de todos eles como referência.</p>
<?php if (!$pu['maiores']): ?>
  <p>Nenhum despacho com quantidade de 100 unidades ou mais nos dados carregados.</p>
<?php else: foreach ($pu['maiores'] as $un => $m): ?>
  <h4><?= e(ucfirst(Empresas::rotuloUnidade((string) $un, true))) ?> <span class="apoio">(mediana <?= e($brl((float) $m['mediana'])) ?> por <?= e(Empresas::rotuloUnidade((string) $un)) ?>, <?= (int) $m['n'] ?> despachos)</span></h4>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Maiores preços por <?= e(Empresas::rotuloUnidade((string) $un)) ?>, do maior para o menor</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Data</th><th scope="col">Órgão</th><th scope="col">Quantidade</th><th scope="col">Valor</th><th scope="col">Preço por unidade</th><th scope="col">Publicação</th></tr></thead>
    <tbody>
<?php foreach ($m['linhas'] as $l): ?>
      <tr><th scope="row"><a href="/painel/empresa/<?= e(rawurlencode($l['raiz'])) ?>"><?= e($l['nome'] !== '' ? $l['nome'] : $l['raiz']) ?></a></th>
        <td><?= e(data_br($l['data'])) ?></td><td><?= Texto::exibir((string) ($l['orgao'] ?? '')) ?></td>
        <td><?= e(number_format((int) $l['quantidade'], 0, ',', '.')) ?></td>
        <td><?= e($brl((float) $l['valor'])) ?></td><td><?= e($brl((float) $l['preco'])) ?></td>
        <td><?= $ver($l) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endforeach; endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Alertas de contratação';
require __DIR__ . '/_layout.php';
