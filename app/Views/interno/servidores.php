<?php
/**
 * ÁREA RESTRITA. Servidores e ex-servidores (acervo de pessoal do Diário) com nome igual ao de sócio de contratada.
 * Tem nome de pessoa e CPF mascarado: não sai da área interna (decisão do usuário de 25/11/2026).
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
$d = Empresas::servidoresEmpresas();
$r = $d['resumo'];
$pct = static fn(int $a, int $b): string => $b ? number_format(100 * $a / $b, 1, ',', '.') . '%' : '—';
$n = static fn(int $v): string => number_format($v, 0, ',', '.');
$max = max([1, ...array_map(static fn($o) => $o['total'] ? 100 * ($o['servidores_com'] + $o['ex_com']) / $o['total'] : 0, $d['orgaos'])]);
?>
<header class="cabeca"><h1>Servidores e empresas contratadas</h1>
  <p class="apoio">Pessoas nomeadas ou exoneradas no Diário <?= $d['periodo'] && $d['periodo']['de'] ? 'de ' . data_br($d['periodo']['de']) . ' a ' . data_br($d['periodo']['ate']) : '' ?> cujo nome completo é igual ao de um sócio de empresa que aparece nos contratos ou licitações do Estado (base da Receita, edição <?= e((string)($d['edicao'] ?: '—')) ?>). <strong>Uso interno:</strong> tem nome de pessoa e CPF mascarado. Nome igual é indício para verificação, não prova: homônimos existem.</p>
</header>
<form class="quadro quadro--filtros contratacoes-filtros" action="/interno/" method="get" role="search">
  <input type="hidden" name="p" value="servidores">
  <p class="campo contratacoes-busca"><label for="srv-socio">Buscar sócio pelo nome</label>
    <input id="srv-socio" type="search" name="socio" value="<?= e((string)($_GET['socio'] ?? '')) ?>" minlength="6" maxlength="120" placeholder="Nome e sobrenome"></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Buscar</button></div>
</form>
<?php if (isset($_GET['socio']) && is_string($_GET['socio']) && trim($_GET['socio']) !== ''): $b = Empresas::buscarSocio($_GET['socio']); ?>
<section aria-labelledby="srv-busca" class="quadro empresas-figura"><h2 id="srv-busca">Sócios com “<?= e($b['termo']) ?>”</h2>
<?php if ($b['curto']): ?><p>Digite nome e sobrenome (ao menos 6 letras).</p>
<?php elseif (!$b['pessoas']): ?><p>Nenhum sócio de contratada com esse nome.</p>
<?php else: ?>
  <ol class="empresas-vinculos">
<?php foreach ($b['pessoas'] as $p): ?>
    <li><strong><?= e($p['nome']) ?></strong> <span class="apoio">CPF <?= e((string)$p['cpf_mascarado']) ?><?= $p['homonimos'] > 1 ? ' — há ' . $p['homonimos'] . ' sócios com este nome e CPFs diferentes' : '' ?></span>
      <ul class="empresas-detalhe">
<?php foreach ($p['empresas'] as $l): ?>
        <li><?php if ($l['cnpj']): ?><a href="<?= e(Empresas::endereco(['cnpj' => $l['cnpj'], 'nome_normalizado' => ''])) ?>"><?= e((string)$l['empresa']) ?></a> (<?= e(Empresas::cnpjFormatado($l['cnpj'])) ?>)<?php else: ?>raiz <?= e($l['raiz']) ?><?php endif; ?>: <?= e((string)$l['qualificacao']) ?><?= $l['entrada'] ? ' desde ' . data_br($l['entrada']) : '' ?><?= $l['orgaos'] ? '; contrata com ' . e(implode(', ', array_map([Empresas::class, 'sigla'], array_slice($l['orgaos'], 0, 5)))) . ' (' . $l['publicacoes'] . ' publicações)' : '' ?></li>
<?php endforeach; ?>
      </ul>
<?php if ($p['estado']): ?>
      <p><strong>Vínculo com o Estado (mesmo nome no Diário):</strong></p>
      <ul class="empresas-detalhe"><?php foreach ($p['estado'] as $dd): ?><li><?= data_br($dd['data_pub']) ?>: <?= $dd['tipo'] === 'nomeacao' ? 'nomeação' : 'exoneração' ?> — <?= e((string)$dd['cargo']) ?>, <?= e((string)$dd['orgao_cargo']) ?></li><?php endforeach; ?></ul>
<?php else: ?>
      <p class="apoio">Sem nomeação ou exoneração com este nome no acervo de pessoal (<?= $d['periodo'] && $d['periodo']['de'] ? data_br($d['periodo']['de']) . ' a ' . data_br($d['periodo']['ate']) : 'período lido' ?>).</p>
<?php endif; ?>
<?php if (!empty($p['sancoes'])): ?>
      <p><strong>Sancionado nos cadastros federais (mesmo nome e mesmo CPF mascarado no CEIS ou CNEP):</strong></p>
      <ul class="empresas-detalhe"><?php foreach ($p['sancoes'] as $s): ?><li><?= e($s['tipo']) ?><?= $s['vigente'] ? ' (vigente)' : '' ?>, <?= e($s['fonte']) ?>, <?= e((string)$s['orgao']) ?><?= $s['inicio'] || $s['fim'] ? ', ' . data_br($s['inicio']) . ' a ' . data_br($s['fim']) : '' ?></li><?php endforeach; ?></ul>
<?php endif; ?></li>
<?php endforeach; ?>
  </ol>
<?php endif; ?>
  <p class="apoio">Nome igual não prova que é a mesma pessoa: confira o CPF mascarado e o cargo antes de qualquer conclusão.</p>
</section>
<?php endif; ?>
<?php if (!$d['edicao']): ?>
<div class="quadro vazio"><p>O quadro societário das contratadas ainda não foi carregado (tools/doerj_socios.py).</p></div>
<?php else: ?>
<div class="numeros-prazo contratacoes-numeros">
  <div class="numero-prazo"><strong><?= $pct($r['servidor']['com'], $r['servidor']['total']) ?></strong><span>dos <?= $n($r['servidor']['total']) ?> servidores (última decisão: nomeação) são sócios de contratada (<?= $n($r['servidor']['com']) ?>)</span></div>
  <div class="numero-prazo"><strong><?= $pct($r['ex-servidor']['com'], $r['ex-servidor']['total']) ?></strong><span>dos <?= $n($r['ex-servidor']['total']) ?> ex-servidores (última decisão: exoneração) são sócios de contratada (<?= $n($r['ex-servidor']['com']) ?>)</span></div>
  <div class="numero-prazo"><strong><?= $n($r['servidor']['mesmo']) ?></strong><span>servidores sócios de empresa que contrata com o mesmo órgão do cargo</span></div>
  <div class="numero-prazo"><strong><?= $n($r['ex-servidor']['mesmo']) ?></strong><span>ex-servidores sócios de empresa que contrata com o órgão do cargo que ocupavam</span></div>
</div>
<div class="empresas-graficos">
<figure class="quadro empresas-figura">
  <figcaption><strong>Servidores e ex-servidores com empresa contratada</strong> <span class="apoio">Percentual de cada grupo.</span></figcaption>
  <ol class="empresas-barras">
<?php foreach (['servidor' => 'Servidores', 'ex-servidor' => 'Ex-servidores'] as $k => $rot): $v = $r[$k]['total'] ? 100 * $r[$k]['com'] / $r[$k]['total'] : 0; ?>
    <li><span><?= e($rot) ?></span><span class="empresas-barra <?= classe_passo('fatia-', $v * 10) ?>"><span class="oculto-visualmente">: </span><?= $pct($r[$k]['com'], $r[$k]['total']) ?> (<?= $n($r[$k]['com']) ?> de <?= $n($r[$k]['total']) ?>)</span></li>
<?php endforeach; ?>
  </ol>
  <p class="apoio">Escala da barra ampliada 10 vezes para caber percentuais pequenos; o número é o valor real.</p>
</figure>
<figure class="quadro empresas-figura">
  <figcaption><strong>Por órgão do cargo</strong> <span class="apoio">Órgãos com 20 ou mais pessoas no acervo, maior percentual primeiro.</span></figcaption>
  <ol class="empresas-barras">
<?php foreach ($d['orgaos'] as $o): $v = 100 * ($o['servidores_com'] + $o['ex_com']) / $o['total']; ?>
    <li><span><?= e($o['orgao']) ?></span><span class="empresas-barra <?= classe_passo('fatia-', 100 * $v / $max) ?>"><span class="oculto-visualmente">: </span><?= $pct($o['servidores_com'] + $o['ex_com'], $o['total']) ?> · <?= $o['servidores_com'] ?> serv. e <?= $o['ex_com'] ?> ex de <?= $n($o['total']) ?></span></li>
<?php endforeach; ?>
  </ol>
</figure>
</div>
<section aria-labelledby="srv-lista"><h2 id="srv-lista">Pessoas <span class="apoio">(<?= count($d['itens']) ?>; primeiro as que contratam com o mesmo órgão)</span></h2>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Servidores com empresa contratada, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Servidores e ex-servidores com nome igual ao de sócio de contratada.</caption>
    <thead><tr><th scope="col">Pessoa</th><th scope="col">Situação e cargo</th><th scope="col">Empresa e participação</th><th scope="col">Homônimos</th></tr></thead>
    <tbody>
<?php foreach ($d['itens'] as $p): ?>
      <tr><td><strong><?= e($p['nome']) ?></strong><?php if ($p['mesmo_orgao']): ?><br><span class="selo empresas-alerta empresas-alerta--socio">mesmo órgão</span><?php endif; ?></td>
        <td><?= e($p['situacao'] === 'servidor' ? 'Servidor (nomeação)' : 'Ex-servidor (exoneração)') ?> em <?= data_br($p['data']) ?><br><span class="apoio"><?= e((string)$p['cargo']) ?> — <?= e((string)$p['orgao']) ?></span></td>
        <td><ul class="empresas-detalhe"><?php foreach ($p['empresas'] as $l): ?><li><a href="<?= e(Empresas::endereco(['cnpj' => $l['cnpj'], 'nome_normalizado' => ''])) ?>"><?= e($l['empresa']) ?></a> <span class="apoio">(<?= e(Empresas::cnpjFormatado($l['cnpj'])) ?>)</span>: <?= e((string)$l['qualificacao']) ?><?= $l['entrada'] ? ' desde ' . data_br($l['entrada']) : '' ?>, CPF <?= e((string)$l['cpf_mascarado']) ?>; contrata com <?= e(implode(', ', array_map([Empresas::class, 'sigla'], array_slice($l['orgaos'], 0, 4)))) ?><?= $l['mesmo_orgao'] ? ' <strong>(mesmo órgão do cargo)</strong>' : '' ?></li><?php endforeach; ?></ul></td>
        <td><?= $p['cpfs_com_esse_nome'] > 1 ? '<strong>' . $p['cpfs_com_esse_nome'] . ' CPFs diferentes</strong> com esse nome entre os sócios' : 'um só CPF com esse nome entre os sócios' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<details class="ressalva prosa"><summary>Como o cruzamento é feito e o que ele não diz</summary>
  <p>Servidores: pessoas nomeadas ou exoneradas para cargos em comissão nas matérias do Diário lidas pelo acervo de pessoal, no período indicado. Não inclui quem nunca teve nomeação publicada nesse período (boa parte dos efetivos). Situação pela última decisão lida: nomeação = servidor; exoneração = ex-servidor.</p>
  <p>Sócios: quadro societário de hoje na base aberta da Receita, só pessoas físicas, das empresas com CNPJ identificado nos contratos e licitações. O cruzamento é pelo nome completo, sem acento e pontuação, porque o acervo de pessoal não tem CPF e a Receita publica o CPF mascarado. Por isso a coluna de homônimos: mais de um CPF com o mesmo nome entre os sócios indica que pode ser outra pessoa.</p>
  <p>"Mesmo órgão" compara o nome do órgão do cargo com os órgãos com que a empresa contrata; pode falhar quando o Diário escreve o órgão de outro jeito. A legislação sobre participação de servidor em empresa contratada varia com o cargo e com a função na sociedade (sócio, administrador): o painel aponta o que verificar, não conclui.</p>
</details>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Servidores e empresas';
$larga = true;
require dirname(__DIR__) . '/layout.php';
