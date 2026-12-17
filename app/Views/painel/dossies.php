<?php
/**
 * Dossiês (RF-EVT-6): lista e leitura dos estudos de caso guardados no servidor, fora do git. Texto escrito com IA, ainda não revisado por pessoa.
 * Diretório ausente ou vazio: a página diz isso, sem erro. Slug fora do padrão ou sem arquivo: 404 do painel.
 * @var array $acesso
 * @var string|null $slug  slug do arquivo (de /painel/dossies/{slug}); null na lista
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once dirname(__DIR__, 2) . '/Dossies.php';
$slug ??= null;
$d = null;
if ($slug !== null) {
    $d = Dossies::ler((string) $slug);
    if ($d === null) {
        http_response_code(404);
        ver('painel/erro', ['acesso' => $acesso, 'caminho' => $caminho ?? '', 'mensagem' => 'Página não encontrada.', 'voltar' => ['/painel/dossies', 'Voltar aos dossiês']]);
        return;
    }
}
ob_start();
if ($d !== null): ?>
<p class="trilha"><a href="/painel/dossies">Dossiês</a></p>
<h1 class="titulo"><?= e($d['titulo']) ?></h1>
<div class="aviso" role="note"><p><strong><?= e(Dossies::AVISO) ?></strong></p></div>
<p class="apoio">Dossiê de <?= e(data_br($d['data'])) ?>. Os links levam às páginas do painel (empresa, órgão e evento).</p>
<article class="manual dossie"><?= $d['html'] ?></article>
<?php
    $titulo = $d['titulo'];
else:
    $lista = Dossies::listar();
?>
<h1 class="titulo">Dossiês</h1>
<div class="aviso" role="note"><p><strong>Texto escrito com IA a partir dos dados do Lupa, ainda não revisado por pessoa.</strong> Os dossiês são estudos de caso guardados no servidor, fora do repositório público; cada um traz a data dos dados em que se apoia.
  Pode conter erro: confira cada afirmação nas páginas do painel e nos documentos de origem. Indício para verificação, não acusação.</p></div>
<?php if (!$lista): ?>
<p>Nenhum dossiê neste servidor. Os dossiês ficam num diretório do servidor fora do código (chave <code>dossies_dir</code> da configuração); o diretório não existe ou não tem arquivos <code>.md</code>.</p>
<?php else: ?>
<div class="tabela-rolagem" tabindex="0" role="region" aria-label="Dossiês, tabela com rolagem horizontal"><table class="tabela">
  <caption>Dossiês disponíveis, do mais recente para o mais antigo</caption>
  <thead><tr><th scope="col">Dossiê</th><th scope="col">Data</th><th scope="col">Revisão</th></tr></thead>
  <tbody>
<?php foreach ($lista as $x): ?>
    <tr><th scope="row"><a href="/painel/dossies/<?= e($x['slug']) ?>"><?= e($x['titulo']) ?></a></th><td><?= e(data_br($x['data'])) ?></td><td><?= $x['revisado'] === null ? '<span class="selo">não revisado</span>' : 'revisado em ' . e(data_br($x['revisado'])) ?></td></tr>
<?php endforeach; ?>
  </tbody>
</table></div>
<?php endif;
    $titulo = 'Dossiês';
endif;
$conteudo = ob_get_clean();
require __DIR__ . '/_layout.php';
