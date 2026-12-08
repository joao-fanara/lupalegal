<?php
/**
 * Doações eleitorais (TSE) de uma contratada, só para a área restrita (painel e /interno). Tem DADO PESSOAL (nome do sócio, CPF mascarado).
 *
 * @var array $dc        saída de Empresas::doacoes($raiz, true, ...) (não vazia)
 * @var bool  $compacto  lista fina (relatório), em vez da lista do painel
 */
declare(strict_types=1);
$era = ['sim' => 'já era sócio', 'depois' => 'virou sócio depois', 'incerto' => 'data de entrada desconhecida'];
$rotuloDoacao = static function (array $d) use ($era): string {
    $cand = trim((string)$d['candidato_nome'] . ($d['candidato_cargo'] ? ' (' . mb_strtolower((string)$d['candidato_cargo']) . ($d['partido'] ? ', ' . $d['partido'] : '') . ')' : ''));
    $eleito = $d['situacao'] ? mb_strtolower((string)$d['situacao']) : ($d['eleito'] === null ? '' : ((int)$d['eleito'] === 1 ? 'eleito' : 'não eleito'));
    $quando = $d['data'] ? data_br((string)$d['data']) : 'sem data';
    if ($d['tipo'] === 'candidato') {
        return $d['doador_nome'] . ' (CPF ' . ($d['cpf_mascarado'] ?: '—') . ') foi candidato em ' . $d['ano'] . ' a ' . mb_strtolower((string)$d['candidato_cargo']) . ' e consta como sócio da empresa · '
            . $era[$d['era_socio']] . ($eleito ? ' · ' . $eleito : '') . ' · eleição em ' . $quando;
    }
    if ($d['tipo'] === 'pj') {
        return 'A própria empresa doou em ' . $d['ano'] . ' a ' . $cand . ' · ' . ($d['origem'] === 'originaria' ? 'doador originário (via partido ou comitê)' : 'doação direta')
            . ($eleito ? ' · ' . $eleito : '') . ' · ' . $quando . ($d['valor'] !== null ? ' · R$ ' . number_format((float)$d['valor'], 2, ',', '.') : '');
    }
    return $d['doador_nome'] . ' (CPF ' . ($d['cpf_mascarado'] ?: '—') . ($d['qualificacao'] ? ', ' . $d['qualificacao'] : '') . ') doou em ' . $d['ano'] . ' a ' . $cand . ' · ' . $era[$d['era_socio']]
        . ($d['origem'] === 'originaria' ? ' · doador originário (via partido ou comitê)' : '') . ($eleito ? ' · ' . $eleito : '') . ' · ' . $quando
        . ($d['valor'] !== null ? ' · R$ ' . number_format((float)$d['valor'], 2, ',', '.') : '');
};
?>
<?php if ($dc['indicios']): ?>
  <div class="empresas-troca"><p class="aviso" role="note">Indício para verificação, não prova; fora do score.</p>
    <ul class="lista"><?php foreach ($dc['indicios'] as $i): ?><li><strong><?= e($i['codigo']) ?></strong> · <?= e($i['texto']) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<ul class="<?= ($compacto ?? false) ? 'empresas-detalhe' : 'lista' ?>">
<?php foreach ($dc['doacoes'] as $d): ?>
  <li><?= e($rotuloDoacao($d)) ?></li>
<?php endforeach; ?>
</ul>
