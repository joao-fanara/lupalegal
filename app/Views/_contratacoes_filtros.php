<?php declare(strict_types=1); ?>
<?php $ativos = count(array_filter(array_intersect_key($f, array_flip(['q', 'tipo', 'situacao', 'fase', 'modalidade'])), static fn ($v) => $v !== '')); ?>
<details class="recolhe-filtros" open>
  <summary class="botao-leve"><svg class="icone" aria-hidden="true" focusable="false"><use href="#i-filtro"/></svg>Filtros<?php if ($ativos): ?> <span class="contador"><?= $ativos ?> <span class="oculto-visualmente">ativos</span></span><?php endif; ?></summary>
<form class="quadro quadro--filtros contratacoes-filtros" action="<?= e($rota) ?>" method="get">
  <p class="campo contratacoes-busca"><label for="contratacoes-q">Processo, número, partes ou objeto</label>
    <input id="contratacoes-q" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="200" placeholder="Ex.: SEI-260001/000001/2026"></p>
  <p class="campo"><label for="contratacoes-entidade">Entidade</label>
    <select id="contratacoes-entidade" name="recorte" data-aplica>
<?php foreach (Contratacoes::opcoesRecorte($secti ?? false) as $grupo=>$opcoes): if (!$opcoes) {continue;} ?>
      <optgroup label="<?= e($grupo) ?>">
<?php foreach ($opcoes as $k=>$nome): ?>
      <option value="<?= e($k) ?>"<?= $f['recorte'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
      </optgroup>
<?php endforeach; ?>
    </select></p>
<?php $ehContratos = str_ends_with($rota, '/contratos'); if ($ehContratos): ?>
  <p class="campo"><label for="contratacoes-tipo">Instrumento</label><select id="contratacoes-tipo" name="tipo" data-aplica>
    <option value="">Contratos e atas</option>
<?php foreach (['contrato'=>'Contratos','ata'=>'Atas de registro de preços'] as $k=>$nome): ?>
    <option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></select></p>
  <p class="campo"><label for="contratacoes-situacao">Vigência lida</label><select id="contratacoes-situacao" name="situacao" data-aplica>
    <option value="">Todas as situações</option>
<?php foreach (Contratacoes::SITUACOES as $k=>$nome): ?>
    <option value="<?= e($k) ?>"<?= $f['situacao'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></select></p>
<?php else: ?>
  <p class="campo"><label for="contratacoes-fase">Fase da publicação</label><select id="contratacoes-fase" name="fase" data-aplica>
    <option value="">Todas as fases</option>
<?php foreach (Contratacoes::FASES as $k=>$nome): ?>
    <option value="<?= e($k) ?>"<?= $f['fase'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></select></p>
  <p class="campo"><label for="contratacoes-modalidade">Modalidade identificada</label><select id="contratacoes-modalidade" name="modalidade" data-aplica>
    <option value="">Todas as modalidades</option>
<?php foreach (Contratacoes::MODALIDADES as $k=>$nome): ?>
    <option value="<?= e($k) ?>"<?= $f['modalidade'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?></select></p>
<?php endif; ?>
  <p class="campo"><label for="contratacoes-ano"><?= $ehContratos ? 'Ano do gráfico de vencimentos' : 'Ano de publicação' ?></label>
    <input id="contratacoes-ano" type="number" name="ano" min="2008" max="<?= (int)date('Y') + ($ehContratos ? 10 : 0) ?>" value="<?= $f['ano'] ?>" required></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Aplicar filtros</button>
    <a href="<?= e($rota) ?>">Limpar filtros</a></div>
</form>
</details>
