<?php

declare(strict_types=1);

$titulo = $lei['titulo'];
$descricao = mb_strimwidth($lei['ementa'] !== '' ? $lei['ementa'] : $titulo, 0, 155, '…', 'UTF-8');
$css_extra = '/assets/css/leis.css';
ob_start();
?>
<p class="voltar"><a href="/leis" data-voltar><span aria-hidden="true">←</span> Leis estaduais</a></p>
<h1><?= e($lei['titulo']) ?></h1>
<?php if ($lei['ementa'] !== ''): ?>
<p class="prosa"><?= e($lei['ementa']) ?></p>
<?php endif; ?>

<dl class="ficha">
  <dt>Publicação</dt>
  <dd><?= $lei['edicao'] ? data_br($lei['edicao']) : 'data não informada na planilha da SEPLAG' ?><?php if ($lei['pagina'] !== null): ?>, Parte I, página <?= (int) $lei['pagina'] ?><?php endif; ?></dd>
<?php if (!empty($lei['data_ato'])): ?>
  <dt>Data da lei</dt>
  <dd><?= data_br($lei['data_ato']) ?></dd>
<?php endif; ?>
  <dt>Identificador na Imprensa Oficial</dt>
  <dd><?= $lei['materia'] !== null && $lei['materia'] !== '' ? e((string) $lei['materia']) : 'não informado' ?></dd>
</dl>
<?php if (($lei['fonte'] ?? 'DOERJ') === 'SEPLAG'): ?>
<p class="prosa ressalva"><strong>Somente identificação.</strong> Esta lei está na planilha oficial da SEPLAG, mas o texto não está no acervo eletrônico: o Diário Oficial digital começa em 2008 e o acervo da ALERJ está inacessível. Confira a publicação oficial antes de usar o texto.</p>
<?php endif; ?>
<p class="prosa">
<?php if (!empty($lei['pdf'])): ?>
  <a href="<?= e($lei['pdf']) ?>">Abrir a edição do Diário Oficial</a>
<?php endif; ?>
<?php if (!empty($lei['alerj'])): ?>
  <?= !empty($lei['pdf']) ? ' · ' : '' ?><a href="<?= e($lei['alerj']) ?>">Consultar a ficha na ALERJ</a>
<?php endif; ?>
</p>
<?php if (!empty($lei['nota_republicacao'])): ?>
<p class="prosa"><strong>Republicação.</strong> <?= e($lei['nota_republicacao']) ?></p>
<?php endif; ?>
<?php if (count($lei['ocorrencias'] ?? []) > 1): ?>
<details class="relacoes-lei__publicacoes">
  <summary><?= count($lei['ocorrencias']) ?> publicações desta lei no Diário Oficial</summary>
  <ul>
<?php foreach ($lei['ocorrencias'] as $ocorrencia): ?>
    <li><?= data_br($ocorrencia['edicao'] ?? null) ?>, página <?= (int) ($ocorrencia['pagina'] ?? 0) ?>
      · identificador <?= e((string) ($ocorrencia['materia'] ?? '')) ?>
<?php if (!empty($ocorrencia['pdf'])): ?>
      · <a href="<?= e($ocorrencia['pdf']) ?>">abrir a edição</a>
<?php endif; ?>
    </li>
<?php endforeach; ?>
  </ul>
</details>
<?php endif; ?>

<?php
$leis ??= Leis::catalogo();
$grupos = Leis::relacoes($leis, $lei);
require __DIR__ . '/_lei_relacoes.php';
?>

<h2>Texto da publicação</h2>
<?php if (($lei['texto'] ?? '') === ''): ?>
<p class="prosa"><?= ($lei['fonte'] ?? 'DOERJ') === 'SEPLAG' ? 'A ficha traz a identificação e a ementa da planilha oficial; o texto integral não está disponível.' : 'Esta publicação não traz o texto da lei na extração disponível. Consulte a edição indicada acima.' ?></p>
<?php else: ?>
<p class="prosa ressalva">Texto extraído da edição indicada acima. Consulte as fontes para conferir a redação e alterações posteriores.</p>
<?php
$dispositivos = $lei['dispositivos'] ?? [];
$artigos = array_values(array_filter(
    $dispositivos, static fn (array $d): bool => ($d['tipo'] ?? '') === 'artigo'));
$bateRotulo = static function (string $texto, string $rotulo): bool {
    $padrao = '/^' . preg_quote($rotulo, '/') . '(?![0-9A-Za-zÀ-ÿ])/u';
    return (bool) preg_match($padrao, ltrim($texto));
};
$usados = [];
$proximo = 0;
?>
<?php if (count($artigos) > 3): ?>
<nav class="lei-artigos" aria-label="Artigos desta lei">
  <span class="apoio">Artigos:</span>
<?php foreach ($artigos as $artigo): ?>
  <a href="#<?= e($artigo['caminho']) ?>"><?= e($artigo['rotulo']) ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<?php if ($dispositivos === [] && ($lei['texto_chars'] ?? 0) > 0): ?>
<p class="prosa ressalva"><strong>Texto parcial.</strong> A extração recuperou o preâmbulo deste ato, mas não reconheceu artigos no trecho. Confira a edição indicada acima antes de usar o texto.</p>
<?php endif; ?>
<div class="texto">
<?php foreach (paragrafos($lei['texto']) as $indice => $paragrafo): ?>
<?php
$caminho = null;
while ($proximo < count($dispositivos)) {
    $unidade = $dispositivos[$proximo];
    if (!$bateRotulo($paragrafo, (string) $unidade['rotulo'])) {
        break;
    }
    $caminho = $unidade['caminho'];
    $proximo++;
    break;
}
if ($caminho !== null) {
    $base = $caminho;
    $repeticao = 2;
    while (isset($usados[$caminho])) {
        $caminho = $base . '-' . $repeticao;
        $repeticao++;
    }
    $usados[$caminho] = true;
}
?>
  <p<?= $caminho !== null ? ' id="' . e($caminho) . '"' : '' ?>><?= e($paragrafo) ?></p>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (($lei['veto'] ?? '') !== ''): ?>
<h2>Razões de veto publicadas na mesma edição</h2>
<div class="texto">
<?php foreach (paragrafos($lei['veto']) as $paragrafo): ?>
  <p><?= e($paragrafo) ?></p>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
require __DIR__ . '/layout.php';
