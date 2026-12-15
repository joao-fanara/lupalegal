<?php
/**
 * Contrato fora do ramo principal (contexto, fora do score), da ficha do painel. Nunca na ficha pública.
 *
 * @var array $fora  Empresas::foraDoRamo()
 * @var string $idFora  id do título, para o aria-labelledby
 */
declare(strict_types=1);
$brl = static fn(float $v): string => 'R$ ' . number_format($v, 2, ',', '.');
?>
<section class="painel capacidade" aria-labelledby="<?= e($idFora) ?>"><h2 id="<?= e($idFora) ?>">Contrato fora do ramo principal <span class="apoio">(contexto, fora do score)</span></h2>
  <div class="aviso"><p>A atividade do contrato não é o ramo principal da empresa na Receita; está só entre as atividades secundárias. É contexto para verificação: não pontua e não é prova de irregularidade.</p></div>
  <div class="tabela-rolante" tabindex="0" role="region" aria-label="Tabela com rolagem horizontal"><table class="tabela-atos relatorio-tabela">
    <caption>Categorias de contrato desde 2021 com R$ 1 milhão ou mais e o ramo só em CNAE secundário</caption>
    <thead><tr><th scope="col">Categoria do objeto</th><th scope="col">Valor</th><th scope="col">Contratos</th><th scope="col">CNAE principal</th><th scope="col">CNAE secundário que cobre</th></tr></thead>
    <tbody>
<?php foreach ($fora as $f): ?>
      <tr><th scope="row"><?= e($f['categoria']) ?></th><td><?= e($brl((float)$f['valor'])) ?></td><td><?= (int)$f['contratos'] ?></td><td><?= e((string)($f['principal'] ?? '—')) ?></td><td><?= e($f['secundario']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="apoio">Fonte: Portal de Compras (SIGA) e cadastro da Receita (CNAE principal e secundários). A categoria sai de padrões de texto do objeto e pode errar.</p>
</section>
