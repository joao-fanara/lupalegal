<?php
/**
 * Auditoria das regras (/painel/auditoria): os fluxogramas, o catálogo de regras e a cobertura das telas, para quem precisa
 * conferir como o painel decide. Tudo vem de app/dados/auditoria, GERADO por tools/auditoria_painel.py a partir de docs/fluxos
 * (a fonte oficial). Nunca edite os arquivos gerados à mão. Leitura pura: nada aqui muda score, fila ou marcação.
 *
 * ?doc=leia-me (padrão), um documento NN-..., catalogo (com ?area= e ?q=), cobertura ou autenticacao.
 *
 * @var array $acesso
 * @var string $caminho
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';

$base = RAIZ . '/app/dados/auditoria';
$geracaoAuditoria ??= null; // somente roteador novo após ACL; legado continua flat.
$ler = static fn (string $rel): array => $geracaoAuditoria !== null
    ? json_decode($geracaoAuditoria->ler($rel), true, 512, JSON_THROW_ON_ERROR)
    : (is_file($base . '/' . $rel) ? (json_decode((string) file_get_contents($base . '/' . $rel), true) ?: []) : []);
$urlAuditoria = static fn (string $sufixo = ''): string => $geracaoAuditoria !== null ? $geracaoAuditoria->url($sufixo) : '/painel/auditoria' . $sufixo;
$indice = $ler('indice.json');
$regras = $ler('regras.json');
$cobertura = $ler('cobertura.json');
$ficha = $ler('autenticacao.json');
$titulos = array_column($indice, 'titulo', 'slug');
$texto = static fn (string $k, int $max): string => is_string($_GET[$k] ?? null) ? mb_substr(trim($_GET[$k]), 0, $max) : '';
$doc = $texto('doc', 80);
if (!isset($titulos[$doc]) && !in_array($doc, ['catalogo', 'cobertura', 'autenticacao'], true)) {
    $doc = 'leia-me';
}
// Rótulo de cada área do catálogo (regras.json, campo "area"), na ordem em que o leitor percorre o painel.
$areas = ['acesso' => 'Acesso e rotas', 'score-empresa' => 'Score por empresa', 'score-contrato' => 'Score por contrato', 'revisao' => 'Revisão humana',
    'orgaos' => 'Órgãos', 'prazos' => 'Prazos', 'sancionados' => 'Sancionados', 'pncp' => 'PNCP', 'fluxos' => 'Fluxos',
    'tomada-de-contas' => 'Tomada de contas', 'mapa' => 'Mapa', 'dados' => 'Cron', 'ficha-empresa' => 'Ficha da empresa', 'busca' => 'Busca',
    'pastas' => 'Pastas', 'coletores' => 'Coletores', 'lances' => 'Lances (medições)'];
$area = $texto('area', 40);
$area = isset($areas[$area]) ? $area : '';
$q = $texto('q', 80);
$link = static fn (string $d, array $extra = []): string => $urlAuditoria('?') . http_build_query(['doc' => $d] + $extra);
$atual = static fn (string $d): string => $doc === $d ? ' aria-current="page"' : '';
ob_start();
?>
<h1 class="titulo">Auditoria das regras</h1>
<p class="apoio">Como o painel decide, em fluxogramas tirados do código: quem entra na fila, que regra marca cada fator, quanto ele pesa
e o que tira um caso da conta. Cada regra tem um código (por exemplo <strong>EMP-23</strong>) que leva ao catálogo, com o arquivo e a linha
do código. Indícios para verificação, não prova de irregularidade.</p>
<?php if (!$indice): ?>
<p class="apoio">A auditoria ainda não foi gerada neste servidor.</p>
<?php else: ?>
<div class="auditoria">
  <nav class="auditoria__indice painel" aria-label="Documentos da auditoria">
    <h2>Documentos</h2>
    <ul class="auditoria__docs">
<?php foreach ($indice as $i): ?>
      <li><a href="<?= e($link($i['slug'])) ?>"<?= $atual($i['slug']) ?>><?= e($i['slug'] === 'leia-me' ? 'Como auditar' : (string) $i['titulo']) ?></a></li>
<?php endforeach; ?>
    </ul>
    <h2>Consultas</h2>
    <ul class="auditoria__docs">
      <li><a href="<?= e($link('catalogo')) ?>"<?= $atual('catalogo') ?>>Catálogo de regras (<?= count($regras) ?>)</a></li>
      <li><a href="<?= e($link('cobertura')) ?>"<?= $atual('cobertura') ?>>Cobertura das telas</a></li>
      <li><a href="<?= e($link('autenticacao')) ?>"<?= $atual('autenticacao') ?>>Autenticação da peça</a></li>
    </ul>
    <h2>Arquivos</h2>
    <ul class="auditoria__docs">
      <li><a href="<?= e($urlAuditoria('/regras.json')) ?>">regras.json</a> <span class="apoio">catálogo para outros sistemas</span></li>
      <li><a href="<?= e($urlAuditoria('/cobertura.json')) ?>">cobertura.json</a> <span class="apoio">classificação das telas</span></li>
      <li><a href="<?= e($urlAuditoria('/autenticacao.json')) ?>">autenticacao.json</a> <span class="apoio">ficha e SHA-256</span></li>
      <li><a href="<?= e($urlAuditoria('/archify/painel-visao-geral.html')) ?>" target="_blank" rel="noopener">Visão interativa</a> <span class="apoio">abre em outra aba</span></li>
    </ul>
  </nav>
  <div class="auditoria__corpo">
<?php if ($doc === 'catalogo'): ?>
<?php
    $busca = $q === '' ? '' : mb_strtolower(Empresas::semAcento($q));
    $lista = array_values(array_filter($regras, static fn (array $r): bool => ($area === '' || $r['area'] === $area)
        && ($busca === '' || str_contains(mb_strtolower(Empresas::semAcento($r['id'] . ' ' . $r['titulo'] . ' ' . $r['regra'] . ' ' . $r['efeito'] . ' ' . $r['arquivo'])), $busca))));
?>
    <section class="painel" aria-labelledby="a-cat">
      <h2 id="a-cat">Catálogo de regras</h2>
      <p class="apoio">Cada linha é uma regra do código. <strong>Onde no código</strong> traz o arquivo, a linha e a função; a linha é conferida
      por teste a cada mudança. O mesmo conteúdo está em <a href="<?= e($urlAuditoria('/regras.json')) ?>">regras.json</a>.</p>
      <form class="filtros filtros--auditoria" method="get" action="<?= e($urlAuditoria()) ?>">
        <input type="hidden" name="doc" value="catalogo">
        <p class="campo"><label for="a-area">Tema</label>
          <select id="a-area" name="area">
            <option value="">Todos</option>
<?php foreach ($areas as $k => $rotulo): ?>
            <option value="<?= e($k) ?>"<?= $area === $k ? ' selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach; ?>
          </select></p>
        <p class="campo"><label for="a-q">Procurar</label><input type="search" id="a-q" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="código, palavra ou arquivo"></p>
        <p class="campo"><button type="submit" class="botao">Filtrar</button></p>
      </form>
      <p class="apoio"><?= count($lista) ?> de <?= count($regras) ?> regras<?= $area !== '' || $q !== '' ? ' · <a href="' . e($link('catalogo')) . '">limpar</a>' : '' ?></p>
<?php if ($lista): ?>
      <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Catálogo de regras com rolagem horizontal">
      <table class="tabela tabela--regras">
        <thead><tr><th scope="col">Código</th><th scope="col">Regra</th><th scope="col">Efeito</th><th scope="col">Onde no código</th></tr></thead>
        <tbody>
<?php foreach ($lista as $r): ?>
          <tr id="<?= e((string) $r['id']) ?>">
            <th scope="row"><span class="regra-cod"><?= e((string) $r['id']) ?></span><br><small class="apoio"><?= e($areas[$r['area']] ?? (string) $r['area']) ?></small></th>
            <td><strong><?= e((string) $r['titulo']) ?></strong><br><?= e((string) $r['regra']) ?></td>
            <td><?= e((string) $r['efeito']) ?></td>
            <td><code><?= e((string) $r['arquivo']) ?>:<?= (int) $r['linha'] ?></code><?= $r['simbolo'] ? '<br><small class="apoio">função ' . e((string) $r['simbolo']) . '</small>' : '' ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
      </div>
<?php else: ?>
      <p>Nenhuma regra com este tema e esta palavra.</p>
<?php endif; ?>
    </section>
<?php elseif ($doc === 'cobertura'): ?>
    <section class="painel" aria-labelledby="a-cob">
      <h2 id="a-cob">Cobertura das telas</h2>
      <p class="apoio">Tudo o que as telas do painel chamam no código, com a regra que cobre cada chamada ou o motivo de ela só desenhar a tela.
      Um teste falha quando uma tela passa a chamar algo que não está aqui.</p>
<?php foreach (['chamadas' => 'Funções do código chamadas pelas telas', 'funcoes_das_telas' => 'Funções definidas nas próprias telas'] as $k => $rotulo): ?>
      <h3><?= e($rotulo) ?> (<?= count($cobertura[$k] ?? []) ?>)</h3>
      <div class="tabela-rolagem" tabindex="0" role="region" aria-label="<?= e($rotulo) ?> com rolagem horizontal">
      <table class="tabela">
        <thead><tr><th scope="col">Função</th><th scope="col">Classificação</th></tr></thead>
        <tbody>
<?php foreach ($cobertura[$k] ?? [] as $nome => $c): ?>
          <tr><th scope="row"><code><?= e((string) $nome) ?></code></th>
            <td><?php if (!empty($c['regras'])): ?>Regras: <?= implode(', ', array_map(static fn ($id): string => '<a href="' . e($link('catalogo')) . '#' . e((string) $id) . '">' . e((string) $id) . '</a>', $c['regras'])) ?><?php else: ?><span class="apoio">Só apresentação: <?= e((string) ($c['apresentacao'] ?? '')) ?></span><?php endif; ?></td></tr>
<?php endforeach; ?>
        </tbody>
      </table>
      </div>
<?php endforeach; ?>
    </section>
<?php elseif ($doc === 'autenticacao'): ?>
<?php
    $falta = static fn (?string $v, string $texto): string => $v === null || $v === '' ? '<strong>Não há.</strong> ' . e($texto) : e($v);
    $sha = static fn (string $h): string => '<code class="auditoria__hash">' . e($h) . '</code>';
?>
    <section class="manual auditoria__texto" aria-labelledby="a-aut">
      <h2 id="a-aut">Autenticação da peça</h2>
      <p class="aviso" role="note"><?= e((string) ($ficha['natureza'] ?? '')) ?></p>
      <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Dados da peça">
      <table class="tabela">
        <caption>O que é, quem responde e como conferir</caption>
        <tbody>
          <tr><th scope="row">Peça</th><td><?= e((string) ($ficha['peca'] ?? '')) ?></td></tr>
          <tr><th scope="row">Responsável</th><td><?= e((string) ($ficha['responsavel'] ?? '')) ?></td></tr>
          <tr><th scope="row">Metodologia</th><td><?= e((string) ($ficha['metodologia'] ?? '')) ?></td></tr>
          <tr><th scope="row">Ato de adoção</th><td><?= $falta($ficha['ato_de_adocao'] ?? null, 'Nenhum ato adota a metodologia até esta data.') ?></td></tr>
          <tr><th scope="row">Credenciamento de quem recebe o link</th><td><?= $falta($ficha['credenciamento_de_convidados'] ?? null, 'Os links são pessoais, temporários, revogáveis e registrados (manual, 2.3), mas não há norma de credenciamento.') ?></td></tr>
          <tr><th scope="row">Retenção das revisões e dos acessos</th><td><?= $falta($ficha['politica_de_retencao'] ?? null, 'Nada é apagado; não há prazo de guarda definido.') ?></td></tr>
          <tr><th scope="row">Código citado</th><td>commit <?= $sha((string) ($ficha['revisao_do_codigo'] ?? '')) ?></td></tr>
          <tr><th scope="row">Gerador dos diagramas interativos</th><td><?= e((string) ($ficha['gerador']['nome'] ?? '')) ?> <?= e((string) ($ficha['gerador']['versao'] ?? '')) ?> (<?= e((string) ($ficha['gerador']['origem'] ?? '')) ?>), por <code><?= e((string) ($ficha['gerador']['comando'] ?? '')) ?></code></td></tr>
          <tr><th scope="row">Gerado em</th><td><?= e((string) ($ficha['gerado_em'] ?? '')) ?></td></tr>
          <tr><th scope="row">Como conferir</th><td><?= e((string) ($ficha['como_conferir'] ?? '')) ?></td></tr>
        </tbody>
      </table>
      </div>
      <p><?= e((string) ($ficha['pendencias'] ?? '')) ?></p>
      <h3>SHA-256 dos arquivos servidos por esta tela</h3>
      <p class="apoio">Calculado com fim de linha LF. Os desenhos SVG entram pelo hash do texto Mermaid de origem, em <code>desenhos.json</code>.</p>
      <div class="tabela-rolagem" tabindex="0" role="region" aria-label="SHA-256 dos arquivos">
      <table class="tabela">
        <caption class="oculto-visualmente">Arquivo e SHA-256</caption>
        <thead><tr><th scope="col">Arquivo</th><th scope="col">SHA-256</th></tr></thead>
        <tbody>
<?php foreach (($ficha['publicados'] ?? []) as $nome => $hash): ?>
          <tr><td><code><?= e((string) $nome) ?></code></td><td><?= $sha((string) $hash) ?></td></tr>
<?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </section>
<?php else: ?>
<?php $arquivo = $base . '/docs/' . $doc . '.html'; ?>
    <article class="manual auditoria__texto">
      <h2><?= e($doc === 'leia-me' ? 'Como auditar' : (string) $titulos[$doc]) ?></h2>
      <?= $geracaoAuditoria !== null ? $geracaoAuditoria->links($geracaoAuditoria->ler('docs/' . $doc . '.html')) : (is_file($arquivo) ? (string) file_get_contents($arquivo) : '<p class="apoio">Documento ainda não gerado.</p>') ?>
    </article>
<?php endif; ?>
  </div>
</div>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Auditoria das regras';
require __DIR__ . '/_layout.php';
