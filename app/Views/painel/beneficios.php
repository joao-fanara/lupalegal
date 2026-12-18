<?php
/**
 * Base consultável de benefícios fiscais de ICMS (SEFAZ-RJ) e incentivos da CPPDE (CODIN).
 *
 * Leitura pura: não altera score, pesos, fatores ou limiares. As duas fontes são públicas; a ligação da
 * planilha da CODIN com a raiz do CNPJ está marcada em cada linha e explicada na ficha.
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_caminhos.php';

$f = BeneficiosFiscais::filtros($_GET);
$d = BeneficiosFiscais::listar($f);
$totais = BeneficiosFiscais::totais();
$base = $f['base'];
$rotulos = [
    'sefaz' => 'Benefícios fiscais de ICMS (SEFAZ-RJ)',
    'cppde' => 'Pedidos e decisões de incentivo (CODIN/CPPDE)',
];
$baseUrl = '/painel/beneficios';
$url = static function (string $b, string $q = '', string $doacao = '') use ($baseUrl): string {
    $consulta = array_filter(['base' => $b, 'q' => $q, 'doacao' => $doacao], static fn (string $v): bool => $v !== '');
    return $baseUrl . ($consulta ? '?' . http_build_query($consulta) : '');
};
$data = static fn (?string $v): string => $v ? date('d/m/Y', (int) strtotime($v)) : '—';
ob_start();
?>
<h1 class="titulo">Benefícios fiscais e incentivos</h1>
<p class="apoio">Duas bases públicas de pessoa jurídica: os benefícios fiscais tributários de ICMS de caráter não geral
da SEFAZ-RJ e as deliberações da CPPDE (CODIN) sobre pedidos de incentivo. Receber benefício ou incentivo não é, por
si, indício de irregularidade; a lista serve para localizar a empresa e conferir o processo. A planilha da CODIN
não traz CNPJ, então cada linha dela mostra como foi ligada à raiz do CNPJ.</p>

<section class="painel" aria-labelledby="b-base">
  <h2 id="b-base">Escolha a base</h2>
  <nav class="abas" aria-label="Bases de benefícios">
<?php foreach ($rotulos as $k => $r): ?>
    <a href="<?= e($url($k, $f['q'], $f['doacao'])) ?>"<?= $base === $k ? ' aria-current="page"' : '' ?>><?= e($r) ?> (<?= number_format($totais[$k] ?? 0, 0, ',', '.') ?>)</a>
<?php endforeach; ?>
  </nav>
  <form class="filtros" action="<?= e($baseUrl) ?>" method="get">
    <input type="hidden" name="base" value="<?= e($base) ?>">
    <label for="b-q">Buscar por empresa, CNPJ, norma ou processo</label>
    <input id="b-q" name="q" type="search" value="<?= e($f['q']) ?>" maxlength="200" placeholder="Ex.: empresa, CNPJ, lei ou SEI">
    <p><input id="b-doacao" name="doacao" type="checkbox" value="1"<?= $f['doacao'] === '1' ? ' checked' : '' ?>>
    <label for="b-doacao">Só empresas com doação a eleito antes do benefício (dado restrito)</label></p>
    <button type="submit" class="botao">Buscar</button>
    <?php if ($f['q'] !== '' || $f['doacao'] === '1'): ?><a class="botao" href="<?= e($url($base)) ?>">Limpar</a><?php endif; ?>
  </form>
  <p class="apoio"><?= e($rotulos[$base]) ?>: <?= number_format($d['total'], 0, ',', '.') ?> <?= $d['total'] === 1 ? 'registro' : 'registros' ?><?= $f['q'] !== '' ? ' encontrados para “' . e($f['q']) . '”' : '' ?><?= $f['doacao'] === '1' ? ', com o recorte de doação a eleito antes do benefício ligado' : '' ?>.</p>
<?php if ($f['doacao'] === '1'): ?>
  <p class="apoio" role="note">Recorte de uso restrito: aponta onde conferir a ordem das datas entre a doação eleitoral e o benefício, não conduta de ninguém. Veja o caminho BEN-DOA-01 em <a href="/painel/caminhos#BEN-DOA-01">Caminhos de verificação</a>.</p>
<?php endif; ?>
</section>

<?php $caminhosBase = CaminhosBeneficios::paraBase(); ?>
<?= pn_caminhos_rail('b-caminhos', 'Caminhos de verificação a partir desta base', $caminhosBase, (string) ($csrf ?? ''), 'base', '', 'Base de benefícios fiscais e incentivos') ?>

<section class="painel" aria-labelledby="b-lista">
  <h2 id="b-lista"><?= e($rotulos[$base]) ?></h2>
<?php if (!$d['itens']): ?>
  <p>Nenhum registro neste recorte. A base pode estar sem carga; confira a data da última coleta na ficha de uma empresa antes de concluir qualquer coisa.</p>
<?php elseif ($base === 'sefaz'): ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Benefícios fiscais de ICMS, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Benefícios fiscais tributários de ICMS de caráter não geral, da consulta pública da SEFAZ-RJ.</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">CNPJ</th><th scope="col">Norma</th><th scope="col">Benefício</th><th scope="col">Início</th><th scope="col">Fim</th><th scope="col">Processo</th></tr></thead>
    <tbody>
<?php foreach ($d['itens'] as $r): ?>
      <tr>
        <td><?php if ($r['raiz']): ?><a href="/painel/empresa/<?= e((string) $r['raiz']) ?>"><?= e((string) $r['nome']) ?></a><?php else: ?><?= e((string) $r['nome']) ?><?php endif; ?></td>
        <td><?= e(Empresas::cnpjFormatado((string) $r['cnpj'])) ?></td>
        <td><?= e((string) ($r['legislacao'] ?: '—')) ?></td>
        <td><?= e((string) ($r['tipos'] ?: 'tipo não informado')) ?></td>
        <td><?= e($data($r['inicio'] ?? null)) ?></td>
        <td><?= e($data($r['fim'] ?? null)) ?></td>
        <td><?= $r['processo'] ? Contratacoes::processoHtml((string) $r['processo'], '') : '—' ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php else: ?>
  <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Pedidos e decisões da CPPDE, tabela com rolagem horizontal">
  <table class="tabela">
    <caption class="oculto-visualmente">Resultados das deliberações da CPPDE (CODIN) ligados a empresas.</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Norma</th><th scope="col">Resultado</th><th scope="col">Publicação</th><th scope="col">Renúncia estimada (5 anos)</th><th scope="col">Investimento</th><th scope="col">Empregos</th><th scope="col">Processo</th><th scope="col">Ligação com a empresa</th></tr></thead>
    <tbody>
<?php foreach ($d['itens'] as $r): ?>
      <tr>
        <td><?php if ($r['raiz']): ?><a href="/painel/empresa/<?= e((string) $r['raiz']) ?>"><?= e((string) $r['empresa']) ?></a><?php else: ?><?= e((string) $r['empresa']) ?><?php endif; ?></td>
        <td><?= e((string) ($r['norma'] ?: '—')) ?></td>
        <td><?= e((string) ($r['resultado'] ?: 'não informado')) ?></td>
        <td><?= e($r['publicacao_texto'] ?: $data($r['publicacao_mais_recente'] ?? null)) ?></td>
        <td><?= e(BeneficiosFiscais::dinheiro($r['renuncia'] ?? null, $r['renuncia_texto'] ?? null)) ?></td>
        <td><?= e(BeneficiosFiscais::dinheiro($r['investimento'] ?? null, $r['investimento_texto'] ?? null)) ?></td>
        <td><?= e(BeneficiosFiscais::quantidade($r['empregos'] ?? null, $r['empregos_texto'] ?? null)) ?></td>
        <td><?= $r['processo'] ? Contratacoes::processoHtml((string) $r['processo'], '') : '—' ?></td>
        <td><?= e(BeneficiosFiscais::LIGACOES[(string) ($r['cnpj_origem'] ?? '')] ?? 'sem ligação única com a raiz do CNPJ') ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
  <?= pn_paginacao($baseUrl, $f, $d['pagina'], $d['paginas']) ?>
  <p class="apoio">A SEFAZ-RJ publica a situação atual dos benefícios de caráter não geral; a planilha da CODIN é uma
  fotografia das deliberações. A renúncia é estimativa da própria planilha, não valor efetivamente deixado de
  arrecadar. Linhas da CODIN sem ligação unívoca com uma raiz ficam sem link para a ficha, mas continuam na lista.</p>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Benefícios fiscais e incentivos';
$scripts = ['/assets/js/caminhos.js'];
require __DIR__ . '/_layout.php';
