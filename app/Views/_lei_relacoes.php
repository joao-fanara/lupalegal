<?php

declare(strict_types=1);

/**
 * Seção "Relações com outras leis" da ficha: o grafo e a lista equivalente.
 *
 * A lista não é um resumo do grafo: é a mesma informação em texto, com o artigo
 * e a publicação que sustentam cada vínculo, e é ela que garante leitura por
 * teclado e por leitor de tela. O grafo existe porque a direção ("esta lei
 * altera" e "esta lei foi alterada por") é mais fácil de ver do que de ler.
 *
 * @var array $lei
 * @var list<array> $grupos  saída de Leis::relacoes()
 */

$artigoDoAlvo = static fn (array $g): string =>
    in_array($g['alvo']['tipo'], ['decreto', 'decreto-lei'], true) ? 'o' : 'a';

$ancoraDoArtigo = static function (string $artigo) use ($lei): ?string {
    if (!preg_match('/(\d+)/', $artigo, $numero)) {
        return null;
    }
    foreach ($lei['dispositivos'] ?? [] as $dispositivo) {
        if (($dispositivo['tipo'] ?? '') === 'artigo'
            && preg_match('/^Art\.?\s*' . $numero[1] . '(?!\d)/u', (string) $dispositivo['rotulo'])) {
            return (string) $dispositivo['caminho'];
        }
    }
    return null;
};

$rotuloDoSentido = static function (array $g) use ($artigoDoAlvo): string {
    $artigo = $artigoDoAlvo($g);
    return match ($g['sentido']) {
        'altera' => 'Altera ' . $artigo,
        'revoga' => $g['dispositivos'] !== [] ? 'Revoga dispositivos d' . $artigo : 'Revoga ' . $artigo,
        'alterada_por' => 'Foi alterada pel' . $artigo,
        'revogada_por' => 'Foi revogada' . ($g['dispositivos'] !== [] ? ' em parte' : '') . ' pel' . $artigo,
    };
};
?>
<section class="relacoes-lei" aria-labelledby="relacoes-lei-titulo">
  <h2 id="relacoes-lei-titulo">Relações com outras leis</h2>
<?php if (!$grupos): ?>
<?php if (($lei['texto_chars'] ?? 0) === 0): ?>
  <p class="prosa">Esta lei está no acervo só por identificação. Sem o texto, o portal não afirma alterações nem revogações.</p>
<?php else: ?>
  <p class="prosa">O texto publicado desta lei não declara alteração nem revogação de outra norma. Outra lei pode tê-la alterado depois: <a href="/busca?q=<?= e(rawurlencode(Leis::rotulo($lei))) ?>">busque nos atos do Diário</a>.</p>
<?php endif; ?>
<?php else: ?>
  <p class="prosa">Relações lidas automaticamente do texto publicado. “Altera” e “revoga” partem desta lei; “foi alterada por” e “foi revogada por” apontam quem mexeu nela.</p>
  <div class="relacoes-lei__caixa">
    <div class="relacoes-lei__grafo"><?= LeisGrafo::svg($grupos, $lei) ?></div>
    <div class="relacoes-lei__lista">
      <ul>
<?php foreach ($grupos as $g): ?>
        <li class="relacoes-lei__item">
          <p class="relacoes-lei__frase"><strong><?= e($rotuloDoSentido($g)) ?></strong>
<?php if ($g['alvo']['id'] !== null): ?>
            <a href="/leis/<?= e((string) $g['alvo']['id']) ?>"><?= e($g['alvo']['rotulo']) ?></a>.
<?php else: ?>
            <span class="relacoes-lei__fora"><?= e($g['alvo']['rotulo']) ?></span> <span class="apoio">(fora do catálogo)</span>.
<?php endif; ?>
          </p>
<?php if ($g['dispositivos'] !== []): ?>
<?php if (count($g['dispositivos']) <= 3): ?>
          <p class="apoio relacoes-lei__dispositivos"><strong>Atinge:</strong> <?= e(implode('; ', $g['dispositivos'])) ?>.</p>
<?php else: ?>
          <details class="relacoes-lei__dispositivos">
            <summary><?= count($g['dispositivos']) ?> dispositivos atingidos</summary>
            <ul>
<?php foreach ($g['dispositivos'] as $dispositivo): ?>
              <li><?= e($dispositivo) ?></li>
<?php endforeach; ?>
            </ul>
          </details>
<?php endif; ?>
<?php endif; ?>
<?php if ($g['origem'] !== null): ?>
          <p class="apoio relacoes-lei__origem">
<?php if ($g['origem']['artigo'] === 'Ementa'): ?>
            Declarado na ementa: “<?= e($g['origem']['trecho']) ?>”.
<?php else: ?>
<?php $ancora = $ancoraDoArtigo($g['origem']['artigo']); ?>
            Declarado no <?php if ($ancora !== null): ?><a href="#<?= e($ancora) ?>"><?= e($g['origem']['artigo']) ?></a><?php else: ?><?= e($g['origem']['artigo']) ?><?php endif; ?>: “<?= e($g['origem']['trecho']) ?>”.
<?php endif; ?>
            Publicação: <a href="<?= e($g['publicacao']['pdf']) ?>">DOERJ de <?= data_br($g['publicacao']['edicao']) ?>, Parte I, p. <?= $g['publicacao']['pagina'] ?></a>.
          </p>
<?php endif; ?>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
  </div>
  <p class="apoio relacoes-lei__limite">Relação não é vigência: revogar um dispositivo não revoga a norma inteira, e uma alteração observada não fixa por si só a data de efeito. Confira a publicação de origem.</p>
<?php endif; ?>
</section>
