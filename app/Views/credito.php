<?php
/**
 * Um decreto de crédito: o que ele diz e o anexo discriminado, linha a linha.
 *
 * @var array $d o decreto (Credito::decreto)
 */
declare(strict_types=1);
ob_start();

$todas = ($_GET['todas'] ?? '') === '1';
$linhas = Credito::linhas((string) $d['ato_id'], $todas);
$t = Credito::totais((string) $d['ato_id']);
$brl = static fn (mixed $v): string => Credito::brl((float) $v);
$status = Credito::status((string) $d['ato_id']);
$conta = Credito::conferencia((string) $d['ato_id']);
$saldos = Credito::saldoPorUo((string) $d['ato_id']);
$ocr = Credito::leituraPorOcr((string) $d['ato_id']);
$declarado = $d['valor_declarado'] !== null ? (float) $d['valor_declarado'] : null;
$por_uo = [];
foreach ($linhas as $l) {
    $por_uo[$l['uo']][] = $l;
}
$sentido = ['acrescimo' => 'acréscimo', 'reducao' => 'redução'];
?>

<header class="cabeca">
  <p class="apoio"><a href="<?= Acervo::SECAO_SECTI ?>/creditos">← Crédito suplementar no sistema SECTI</a></p>
  <h1>Decreto nº <?= e($d['numero']) ?>, <?= e(data_br((string) $d['data_decreto'])) ?></h1>
  <p class="apoio"><?= e((string) $d['ementa']) ?> <a href="/ato/<?= e(rawurlencode((string) $d['ato_id'])) ?>">Ver o texto do ato</a></p>
</header>

<div class="quadro">
  <h2>O que o decreto diz</h2>
  <dl class="detalhes">
    <dt>Para quem</dt><dd><?= e($d['e_global'] ? 'Diversos órgãos e entidades (o detalhe por unidade está no anexo)' : (string) $d['beneficiario']) ?></dd>
    <dt>Valor declarado</dt><dd><?= $d['valor_declarado'] !== null ? e($brl($d['valor_declarado'])) : 'não lido' ?></dd>
<?php if ($d['valor_modalidades'] !== null): ?>
    <dt>Modalidades de aplicação alteradas</dt><dd><?= e($brl($d['valor_modalidades'])) ?> <small>(troca de modalidade, não é crédito novo)</small></dd>
<?php endif; ?>
<?php if ($d['altera_decreto']): ?>
    <dt>Altera o anexo do decreto</dt><dd>nº <?= e($d['altera_decreto']) ?></dd>
<?php endif; ?>
    <dt>Compensação</dt><dd><?= e((string) ($d['compensacao_fundamento'] ?: 'o decreto não cita o fundamento')) ?>
      <?php if ($d['compensacao_palavras']): ?><br><small>O decreto escreve: <?= e(str_replace('_', ' ', str_replace(',', ', ', (string) $d['compensacao_palavras']))) ?></small><?php endif; ?>
      <br><small>O que cada item significa está na lei citada; esta página não o traduz.</small></dd>
<?php if ($d['lei_orcamentaria']): ?>
    <dt>Lei orçamentária</dt><dd>Lei Estadual nº <?= e($d['lei_orcamentaria']) ?></dd>
<?php endif; ?>
<?php if ($d['processos']): ?>
    <dt>Processo(s) SEI</dt><dd><?= e(str_replace(',', ', ', (string) $d['processos'])) ?></dd>
<?php endif; ?>
  </dl>
</div>

<?php if ($conta): ?>
<div class="quadro">
  <h2>A conta: por que este anexo entra (ou não) nas somas do site</h2>
<?php if ($ocr['ocr'] > 0): ?>
  <p class="aviso-ocr"><strong>Parte deste anexo é uma imagem no PDF.</strong> <?= e((string) $ocr['ocr']) ?> linha(s), na(s) página(s) <?= e(implode(', ', array_map('strval', $ocr['paginas']))) ?>, foram lidas por
    reconhecimento óptico de caracteres (OCR), que às vezes erra um dígito. Por isso o anexo só entra nas contas porque a soma <strong>de todas as linhas, lidas do texto e da imagem juntas,</strong>
    bateu ao centavo com o total que o anexo imprime em texto.<?php if ($ocr['corrigidas'] > 0): ?> Em <?= e((string) $ocr['corrigidas']) ?> linha(s) o OCR trocou um dígito por outro parecido (por exemplo 6 por 8); a troca foi aceita porque era a única que fechava a soma. Essas linhas estão marcadas na tabela.<?php endif; ?>
    Confira as páginas indicadas no Diário.</p>
<?php endif; ?>
  <p class="apoio">O site só soma um anexo quando três números coincidem: o valor que o <strong>decreto declara</strong> no texto, o <strong>total que o anexo imprime</strong> e a
    <strong>soma das linhas</strong> que o programa leu. Num crédito por remanejamento, o que se acrescenta é igual ao que se reduz, então acréscimo e redução também têm de fechar entre si.
    Abaixo está a conta de cada anexo de crédito deste decreto, para você conferir à mão.</p>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead><tr><th scope="col">Anexo</th><th scope="col">Linhas (págs.)</th><th scope="col" class="col-numero">Total impresso no anexo</th><th scope="col" class="col-numero">Acréscimo somado</th><th scope="col" class="col-numero">Redução somada</th>
      <th scope="col" class="col-numero">Acréscimo − redução</th></tr></thead>
    <tbody>
<?php $soma_acr = 0.0; foreach ($conta as $c): $soma_acr += $c['acrescimo']; $dif = round($c['acrescimo'] - $c['reducao'], 2); ?>
      <tr><td><?= e((string) $c['anexo']) ?></td><td><?= e((string) $c['linhas']) ?> (<?= e($c['paginas']) ?>)</td>
        <td class="col-numero"><?= $c['impresso_acr'] !== null ? e($brl($c['impresso_acr'])) . ($c['impresso_red'] !== null && abs($c['impresso_red'] - $c['impresso_acr']) >= 0.005 ? '<br><small>redução: ' . e($brl($c['impresso_red'])) . '</small>' : '') : '<small>não guardado</small>' ?></td>
        <td class="col-numero"><?= e($brl($c['acrescimo'])) ?></td>
        <td class="col-numero"><?= e($brl($c['reducao'])) ?></td>
        <td class="col-numero"><?= abs($dif) < 0.005 ? '<span class="selo selo--ativo">fecha</span>' : '<strong>' . ($dif > 0 ? '+ ' : '− ') . e($brl(abs($dif))) . '</strong>' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php if ($declarado !== null): $dd = round($soma_acr - $declarado, 2); ?>
  <p>Valor declarado no decreto: <strong><?= e($brl($declarado)) ?></strong>. Acréscimo somado dos anexos de crédito: <strong><?= e($brl($soma_acr)) ?></strong>.
<?php if (abs($dd) < 0.005): ?>
    <span class="selo selo--ativo">bate ao centavo</span>
<?php else: ?>
    Diferença: <strong><?= $dd > 0 ? '+ ' : '− ' ?><?= e($brl(abs($dd))) ?></strong>.
<?php endif; ?>
  </p>
<?php endif; ?>
<?php if ($declarado !== null && ($rep = Credito::repetidas(Credito::linhasDeCredito((string) $d['ato_id']), round($soma_acr - $declarado, 2)))): ?>
  <h3>Onde está o excesso sobre o valor declarado</h3>
  <p>O acréscimo lido passa do declarado em <?= e($brl($soma_acr - $declarado)) ?>. Esse valor é exatamente a soma de <strong><?= count($rep) ?> linha(s) de acréscimo que se repetem</strong>
    (mesmo programa, natureza, fonte e valor, uma segunda vez). Sem as repetições a conta bate com o decreto. Pode ser um bloco que o Diário publicou duas vezes ou uma
    leitura em duplicidade: abra a edição de <?= e(data_br((string) $d['data_pub'])) ?> nas páginas abaixo para decidir.</p>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead><tr><th scope="col">Programa de trabalho</th><th scope="col">Natureza</th><th scope="col">Fonte</th><th scope="col" class="col-numero">Valor</th><th scope="col">Pág. da repetição</th></tr></thead>
    <tbody>
<?php foreach ($rep as $l): ?>
      <tr><td><code><?= e((string) $l['programa']) ?></code></td><td><?= e((string) $l['natureza']) ?></td><td><?= e((string) $l['fonte']) ?></td>
        <td class="col-numero"><?= e($brl($l['valor'])) ?></td><td><?= e((string) $l['pagina']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
<?php foreach ($conta as $c): if ($c['explicacao']): $x = $c['explicacao']; $pags = array_unique(array_column($x['linhas'], 'pagina')); ?>
  <h3>Onde está a diferença do anexo <?= e((string) $c['anexo']) ?></h3>
  <p>A diferença é exatamente a soma de <strong><?= count($x['linhas']) ?> linha(s) seguida(s) de <?= $x['sentido'] === 'reducao' ? 'redução' : 'acréscimo' ?></strong>
    (<?= e($brl($x['valor'])) ?>, página <?= e(implode(', ', array_map('strval', $pags))) ?>). Tirando essas linhas, acréscimo e redução fecham. Ou seja, elas aparecem
    <?= $x['sentido'] === 'reducao' ? 'sem linha de acréscimo correspondente' : 'sem linha de redução correspondente' ?> no texto do PDF.</p>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead><tr><th scope="col">Programa de trabalho</th><th scope="col">Natureza</th><th scope="col">Fonte</th><th scope="col" class="col-numero">Valor</th><th scope="col">Pág.</th></tr></thead>
    <tbody>
<?php foreach ($x['linhas'] as $l): ?>
      <tr><td><code><?= e((string) $l['programa']) ?></code></td><td><?= e((string) $l['natureza']) ?></td><td><?= e((string) $l['fonte']) ?></td>
        <td class="col-numero"><?= e($brl($l['valor'])) ?></td><td><?= e((string) $l['pagina']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="apoio">Isto é uma conta, não um diagnóstico. A linha par pode não ter sido publicada, ou o programa pode não ter conseguido lê-la. Para decidir, abra a edição de
    <?= e(data_br((string) $d['data_pub'])) ?> do Diário nas páginas indicadas.</p>
<?php elseif (abs($c['acrescimo'] - $c['reducao']) >= 0.005): ?>
  <h3>Onde está a diferença do anexo <?= e((string) $c['anexo']) ?></h3>
  <p>Nenhuma sequência de linhas explica a diferença sozinha. Pode haver mais de uma linha faltando ou lida errada. Confira esse anexo no Diário.</p>
<?php endif; endforeach; ?>
</div>
<?php endif; ?>

<?php if ($saldos): ?>
<div class="quadro">
  <h2>Quem recebeu e quem cedeu neste decreto</h2>
  <p class="apoio">O anexo de um decreto de crédito lista, órgão por órgão, o que <strong>aumenta</strong> (acréscimo) e o que <strong>diminui</strong> (redução). O <strong>saldo</strong> é acréscimo menos
    redução. Barra <span class="marca-saldo marca-saldo--ganho">verde</span>: o órgão ficou com mais dotação do que tinha. Barra <span class="marca-saldo marca-saldo--cedeu">laranja</span>: cedeu mais do que recebeu.
    Os órgãos do sistema SECTI estão em negrito. Passe o mouse (ou use o teclado) numa barra para ver os números. Nomes dos órgãos: como o Diário os imprime no texto do decreto.</p>
<?php
    $W = 1240; $rot = 420; $gl = $rot; $plot = 560; $h_lin = 30; $topo = 8;
    $max = max(1.0, ...array_map(static fn (array $o): float => abs($o['saldo']), $saldos));
    $linhas_svg = [];
    foreach ($saldos as $i => $o) {
        $y = $topo + $i * $h_lin;
        $nome = $o['nome'] ?? ('Órgão ' . $o['uo']);
        $curto = mb_strlen($nome) > 54 ? mb_substr($nome, 0, 53) . '…' : $nome;
        $dica = [$nome . ' (UO ' . $o['uo'] . ')', 'Acréscimo: ' . $brl($o['acr']), 'Redução: ' . $brl($o['red']),
                 'Saldo: ' . ($o['saldo'] >= 0 ? '+ ' : '− ') . $brl(abs($o['saldo']))];
        $larg = round($plot * abs($o['saldo']) / $max, 1);
        $linhas_svg[] = '<g class="coluna" tabindex="0" data-dica="' . e(implode("
", $dica)) . '" aria-label="' . e(implode('. ', $dica)) . '">'
            . '<rect class="coluna__fundo" x="0" y="' . $y . '" width="' . $W . '" height="' . $h_lin . '"/>'
            . '<text class="eixo eixo--acao' . ($o['sistema'] ? ' eixo--sistema' : '') . '" x="' . ($rot - 10) . '" y="' . ($y + 19) . '" text-anchor="end">' . e($curto) . '</text>'
            . '<rect class="' . ($o['saldo'] >= 0 ? 'saldo-ganho' : 'saldo-cedeu') . '" x="' . $gl . '" y="' . ($y + 7) . '" width="' . max(1.0, $larg) . '" height="16"/>'
            . '<text class="eixo eixo--valor" x="' . ($gl + max(1.0, $larg) + 6) . '" y="' . ($y + 19) . '">' . ($o['saldo'] >= 0 ? '+ ' : '− ') . e(preg_replace('/^R\$ /', '', Credito::brl(abs($o['saldo']), true))) . '</text>'
            . '</g>';
    }
    $H = $topo * 2 + count($saldos) * $h_lin;
?>
  <div class="grafico-credito__rolante"><svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="grafico-credito__svg grafico-acoes grafico-saldos" role="img" aria-label="Saldo de cada órgão neste decreto">
    <?= implode('', $linhas_svg) ?></svg></div>
  <details>
    <summary>Ver em tabela</summary>
    <div class="tabela-rolante">
    <table class="tabela-atos">
      <thead><tr><th scope="col">Órgão</th><th scope="col">UO</th><th scope="col" class="col-numero">Acréscimo</th><th scope="col" class="col-numero">Redução</th><th scope="col" class="col-numero">Saldo</th></tr></thead>
      <tbody>
<?php foreach ($saldos as $o): ?>
        <tr><td><?= $o['sistema'] ? '<strong>' . e((string) $o['nome']) . '</strong>' : e((string) ($o['nome'] ?? 'nome não lido')) ?></td><td><?= e($o['uo']) ?></td>
          <td class="col-numero"><?= e($brl($o['acr'])) ?></td><td class="col-numero"><?= e($brl($o['red'])) ?></td>
          <td class="col-numero"><?= $o['saldo'] >= 0 ? '+ ' : '− ' ?><?= e($brl(abs($o['saldo']))) ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </details>
</div>
<script src="<?= e(ativo('/assets/js/grafico.js')) ?>" defer></script>
<?php endif; ?>

<div class="quadro">
  <h2>O anexo, linha a linha</h2>
<?php if ($t['linhas'] === 0): ?>
  <p class="vazio__titulo">Anexo não lido.</p>
  <p class="apoio">O anexo deste decreto não foi lido (publicado como imagem, em outro layout, ou sem tabela). O valor acima é o que o decreto declara.</p>
<?php else: ?>
  <p class="apoio">
    Anexo inteiro (todas as unidades): acréscimo lido <strong><?= e($brl($t['acrescimo'])) ?></strong>, redução lida <strong><?= e($brl($t['reducao'])) ?></strong>.
<?php if ($status === 'verificado'): ?>
    <span class="selo selo--ativo">verificado</span> O anexo de crédito fechou com o total impresso no Diário e a soma bate com o valor declarado no decreto.
<?php elseif ($status === 'divergente'): ?>
    <span class="selo selo--alterado">soma difere do declarado</span> O anexo fechou com o total que ele mesmo imprime, mas o acréscimo somado (<?= e($brl($t['acrescimo'])) ?>) difere do valor
    declarado no decreto (<?= $d['valor_declarado'] !== null ? e($brl($d['valor_declarado'])) : 'não lido' ?>). Estas linhas <strong>não entram em nenhuma conta</strong> do site; confira no Diário
    (pode haver outro anexo ou valor republicado).
<?php elseif ($status === 'nao_fechou'): ?>
    <span class="selo selo--alterado">lido, mas não fechou</span> O anexo de crédito foi lido, mas as linhas somadas não fecham com o total que o próprio anexo imprime
    (acréscimo e redução ficam diferentes). Por isso estas linhas <strong>não entram em nenhuma conta</strong> do site. A conta acima mostra onde está a diferença.
<?php elseif ($status === 'so_modalidades'): ?>
    <span class="selo selo--revogado">só modalidades lidas</span> Só o anexo de alteração de modalidade de aplicação foi lido; o anexo do crédito, não. Sem detalhe de crédito por unidade.
<?php else: ?>
    <span class="selo selo--revogado">não verificado</span> A soma das linhas não bateu com o total impresso: estas linhas <strong>não entram em nenhuma conta</strong> do site.
<?php endif; ?>
    <?php if ($todas): ?> Mostrando todas as unidades. <a href="?">Só o sistema SECTI</a>.
    <?php else: ?> Mostrando só as unidades do sistema. <a href="?todas=1">Ver o anexo inteiro</a>.<?php endif; ?>
  </p>
<?php if (!$linhas): ?>
  <p class="vazio__titulo">Este anexo não tem linha do sistema SECTI.</p>
<?php endif; ?>
<?php foreach ($por_uo as $uo => $ls): ?>
  <h3><?= e(Credito::UOS[$uo] ?? 'Unidade') ?> <small>UO <?= e((string) $uo) ?></small></h3>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead><tr><th scope="col">Programa de trabalho</th><th scope="col">Natureza</th><th scope="col">Tipo de despesa</th><th scope="col">Fonte</th>
      <th scope="col">Sentido</th><th scope="col" class="col-numero">Valor</th><th scope="col">Pág.</th></tr></thead>
    <tbody>
<?php foreach ($ls as $l): ?>
      <tr><td><?= $l['programa_nome'] ? e((string) $l['programa_nome']) . '<br>' : '' ?><code><?= e($l['programa']) ?></code></td><td><?= e($l['natureza']) ?></td><td><?= e(Credito::GRUPOS[$l['grupo']] ?? $l['grupo']) ?></td>
        <td><?= e((string) $l['fonte']) ?></td>
        <td><?= e($sentido[$l['sentido']] ?? $l['sentido']) ?><?= ($l['leitura'] ?? 'texto') === 'ocr_corrigida' ? ' <small>(OCR, dígito corrigido)</small>' : (($l['leitura'] ?? 'texto') === 'ocr' ? ' <small>(OCR)</small>' : '') ?><?= $l['tipo'] !== 'credito' ? ' <small>(' . e($l['tipo']) . ')</small>' : '' ?></td>
        <td class="col-numero"><?= e($brl($l['valor'])) ?></td><td><?= e((string) $l['pagina']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<?php
$conteudo = ob_get_clean();
$titulo = 'Decreto ' . $d['numero'] . ': crédito suplementar';
$larga = true;
require __DIR__ . '/layout.php';
