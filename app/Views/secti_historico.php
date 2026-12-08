<?php
/**
 * Lente 2: o histórico da SECTI e do seu sistema, desde 2019 (/transparencia/secti/historico).
 *
 * @var array $h  Acervo::historicoSecti()
 */
declare(strict_types=1);
ob_start();

$anos = range(2019, (int) date('Y'));
$n = static fn (int $x): string => number_format($x, 0, ',', '.');
$milhoes = static fn (float $v): string => 'R$ ' . number_format($v / 1e6, 1, ',', '.') . ' mi';
$tipos = [];
foreach ($h['normas'] as $porTipo) {
    foreach ($porTipo as $t => $q) {
        $tipos[$t] = ($tipos[$t] ?? 0) + $q;
    }
}
arsort($tipos);
$tipos = array_slice(array_keys($tipos), 0, 5);
// Os blocos que estavam na home e são da SECTI (04/12/2026): o sistema e o recorte de CT&I.
$panorama = Acervo::panorama();
$entidades = Acervo::porEntidade();
$fora = Acervo::foraDoSistema();
?>

<h1>A SECTI de 2019 a hoje</h1>

<p class="prosa">
  O que a Secretaria de Ciência, Tecnologia e Inovação e as suas vinculadas
  publicaram no Diário Oficial, ano a ano: quem esteve à frente da pasta, que
  normas saíram, quem foi nomeado e exonerado, e o que os decretos de crédito
  suplementar acrescentaram ao orçamento do sistema. Cada número leva à lista
  dos atos de onde saiu.
</p>

<h2>Quem esteve à frente da pasta</h2>
<p class="prosa apoio">
  Lido da capa de cada edição, que lista os titulares com o nome da pasta
  naquele dia. Quando a capa não lista uma pasta de ciência e tecnologia, o
  período aparece assim, em vez de ser costurado.
</p>
<ul class="linha-do-tempo">
<?php foreach ($h['periodos'] as $p): ?>
  <li>
<?php if (!empty($p['aberto'])): ?>
    <span class="linha-do-tempo__quando">desde <?= e(data_br($p['inicio'])) ?></span>
<?php else: ?>
    <span class="linha-do-tempo__quando"><?= e(data_br($p['inicio'])) ?><?= $p['inicio'] !== $p['fim'] ? ' a ' . e(data_br($p['fim'])) : '' ?></span>
<?php endif; ?>
<?php if ($p['pasta'] === null): ?>
    <span class="apoio">a capa do Diário não lista uma pasta de ciência e tecnologia</span>
<?php if ($p['inicio'] <= '2026-09-16' && $p['fim'] >= '2026-08-04'): ?>
    <p class="apoio">
      Nesse intervalo a SECTI deixou de existir como secretaria própria: o
      <a href="/ato/2026-08-06-decreto-50-413-2754544">Decreto nº 50.413</a>
      (DOERJ de 06/08/2026) a incorporou à Secretaria de Desenvolvimento
      Econômico, Indústria, Comércio e Serviços, que passou a se chamar
      SEDEICSCTI; o <a href="/ato/2026-08-27-decreto-50-447-2759567">Decreto nº 50.447</a>
      (27/08) rebatizou essa secretaria como Secretaria de Estado de
      Desenvolvimento Econômico; e o
      <a href="/ato/2026-09-16-decreto-50-472-2764009">Decreto nº 50.472</a>
      (16/09) criou de novo a SECTI, com titular nomeado no mesmo dia
      (<a href="/ato/2026-09-16-m2764016">nomeação</a>).
    </p>
<?php endif; ?>
<?php else: ?>
    <strong><?= e($p['titular']) ?></strong><?= $p['interino'] ? ' (interino)' : '' ?>
    <span class="apoio">— <?= e(mb_strtoupper(mb_substr($p['pasta'], 0, 1)) . mb_strtolower(mb_substr($p['pasta'], 1))) ?></span>
<?php endif; ?>
  </li>
<?php endforeach; ?>
</ul>

<h2>Normas da pasta</h2>
<p class="prosa apoio">Atos numerados publicados pela própria SECTI, pelo tipo.</p>
<div class="tabela-rolante">
<table class="tabela-atos tabela-simples">
  <thead><tr><th>Ano</th><?php foreach ($tipos as $t): ?><th><?= e($t) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
<?php foreach ($anos as $a): ?>
    <tr><td><?= $a ?></td>
<?php foreach ($tipos as $t): $q = $h['normas'][$a][$t] ?? 0; ?>
      <td><?php if ($q): ?><a href="<?= e(url_com(['entidade' => 'secti', 'ano' => $a, 'tipo' => $t], '/busca')) ?>"><?= $n($q) ?></a><?php else: ?>—<?php endif; ?></td>
<?php endforeach; ?>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>
</div>

<h2>Matérias de pessoal</h2>
<p class="prosa apoio">
  Quantas matérias classificadas como da SECTI trazem os verbos NOMEAR/NOMEIA ou
  EXONERAR/EXONERA no texto. <strong>Não é número de nomeações, de exonerações nem
  de pessoas</strong>: uma matéria reúne várias decisões, algumas de outros órgãos;
  decretos coletivos que usam outras formas (&ldquo;ficam nomeados&rdquo;,
  &ldquo;consideram-se exonerados&rdquo;) ou anexos nominais não entram.
  A relação nominal conferida, decisão por decisão, está no
  <a href="/interno/?p=pessoal">Observatório de pessoal — acesso restrito</a>.
</p>
<div class="tabela-rolante">
<table class="tabela-atos tabela-simples">
  <thead><tr><th>Ano</th><th>Matérias com NOMEAR</th><th>Matérias com EXONERAR</th></tr></thead>
  <tbody>
<?php foreach ($anos as $a): $x = $h['pessoal'][$a] ?? ['nomeia' => 0, 'exonera' => 0]; ?>
    <tr><td><?= $a ?></td>
      <td><a href="<?= e(url_com(['entidade' => 'secti', 'ano' => $a, 'q' => 'NOMEAR'], '/busca')) ?>"><?= $n($x['nomeia']) ?></a></td>
      <td><a href="<?= e(url_com(['entidade' => 'secti', 'ano' => $a, 'q' => 'EXONERAR'], '/busca')) ?>"><?= $n($x['exonera']) ?></a></td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>
</div>

<h2>O que cada parte do sistema publicou</h2>
<p class="prosa apoio">Matérias por ano, de todos os tipos.</p>
<div class="tabela-rolante">
<table class="tabela-atos tabela-simples">
  <thead><tr><th>Ano</th><?php foreach (Acervo::ENTIDADES as $e => $nome): ?><th><?= e($nome) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
<?php foreach ($anos as $a): ?>
    <tr><td><?= $a ?></td>
<?php foreach (Acervo::ENTIDADES as $e => $nome): $q = $h['vinculadas'][$a][$e] ?? 0; ?>
      <td><?php if ($q): ?><a href="<?= e(url_com(['entidade' => $e, 'ano' => $a], '/busca')) ?>"><?= $n($q) ?></a><?php else: ?>—<?php endif; ?></td>
<?php endforeach; ?>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>
</div>

<h2>Crédito suplementar para o sistema</h2>
<p class="prosa apoio"><strong><a href="<?= Acervo::SECAO_SECTI ?>/creditos">Ver a série histórica por unidade, os decretos e os anexos linha a linha →</a></strong></p>
<p class="prosa apoio">
  O que os decretos de crédito suplementar acrescentaram às unidades do
  sistema da SECTI (unidades orçamentárias 40), pela natureza da despesa.
  <strong>Não é o orçamento nem o gasto da pasta</strong>: é só o que foi
  reforçado ao longo do ano. Entra apenas o anexo cuja soma bate, ao centavo,
  com o total impresso no Diário — anexo publicado como imagem não é lido e
  fica de fora, e a última coluna diz quantos ficaram.
</p>
<div class="tabela-rolante">
<table class="tabela-atos tabela-simples">
  <thead><tr><th>Ano</th><?php foreach (Acervo::GRUPOS_DESPESA as $nome): ?><th><?= e($nome) ?></th><?php endforeach; ?><th>Anexos lidos</th></tr></thead>
  <tbody>
<?php foreach ($anos as $a): $c = $h['cobertura'][$a] ?? ['anexos' => 0, 'ok' => 0]; ?>
    <tr><td><?= $a ?></td>
<?php foreach (Acervo::GRUPOS_DESPESA as $g => $nome): $v = $h['dinheiro'][$a][$g]['acrescimo'] ?? 0.0; ?>
      <td><?= $v ? e($milhoes($v)) : '—' ?></td>
<?php endforeach; ?>
      <td><?= $c['ok'] ?> de <?= $c['anexos'] ?></td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>
</div>

<div class="secao-titulo">
  <h2>O sistema da SECTI</h2>
  <p>As vinculadas publicam sob o nome da secretaria; aqui cada uma tem o seu espaço.</p>
</div>
<ul class="lista">
<?php foreach ($entidades as $linha): ?>
  <li><a href="<?= e(url_com(['entidade' => $linha['entidade_sistema']], '/busca')) ?>">
    <?= e(Acervo::ENTIDADES[$linha['entidade_sistema']] ?? $linha['entidade_sistema']) ?>
    <span class="lista__n"><?= $n((int) $linha['atos']) ?></span></a></li>
<?php endforeach; ?>
</ul>

<div class="secao-titulo">
  <h2>Ciência, tecnologia e inovação</h2>
  <p><strong><?= $n((int) ($panorama['cti'] ?? 0)) ?></strong> matérias entraram no recorte de CT&amp;I. O vocabulário
    que define esse recorte sai do regimento interno da SECTI e da Lei estadual nº 9.809/2022 — não foi inventado aqui.</p>
</div>
<div class="grade-2">
  <section class="quadro" aria-labelledby="t-fora">
    <div class="quadro__cabeca"><div><h3 id="t-fora">CT&amp;I nas outras pastas</h3><p>Ciência e inovação não acontecem só na SECTI. Os órgãos que decidiram sobre o tema e que hoje ninguém vê juntos.</p></div><a href="<?= e(url_com(['cti' => 1], '/busca')) ?>">Todo o recorte <span aria-hidden="true">→</span></a></div>
    <ul class="lista">
<?php foreach (array_slice($fora, 0, 8) as $linha): ?>
      <li><a href="<?= e(url_com(['q' => $linha['orgao'], 'cti' => 1], '/busca')) ?>">
        <?= e($linha['orgao'] ?: 'sem órgão identificado') ?>
        <span class="lista__n"><?= $n((int) $linha['atos']) ?></span></a></li>
<?php endforeach; ?>
    </ul>
  </section>

  <section class="quadro" aria-labelledby="t-ramo">
    <div class="quadro__cabeca"><div><h3 id="t-ramo">Por ramo</h3><p>Os três ramos são as três subsecretarias da SECTI. Só matérias com conteúdo temático recebem ramo.</p></div></div>
    <ul class="lista">
<?php foreach (Acervo::RAMOS as $chave => $nome): ?>
      <li><a href="<?= e(url_com(['ramo' => $chave], '/busca')) ?>"><?= e($nome) ?><span class="lista__n" aria-hidden="true">→</span></a></li>
<?php endforeach; ?>
    </ul>
  </section>
</div>

<?php
$conteudo = ob_get_clean();
$titulo = 'A SECTI de 2019 a hoje';
$descricao = 'Titulares, normas, nomeações, vinculadas e crédito suplementar da SECTI-RJ desde 2019.';
require __DIR__ . '/layout.php';
