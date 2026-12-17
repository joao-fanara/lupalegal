<?php
/**
 * ÁREA RESTRITA. Retornos estruturados dos caminhos de verificação de benefícios fiscais.
 *
 * O retorno é uma escolha fechada (ajudou, não se aplica, já sabia), sem texto livre e sem CPF. Serve para
 * revisar a utilidade e a clareza dos caminhos e para alimentar a revisão de falsos positivos do método.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
require_once dirname(__DIR__, 2) . '/CaminhosBeneficios.php';
$resumo = CaminhosBeneficios::feedbackResumo();
$recentes = CaminhosBeneficios::feedbackRecentes(100);
$tituloCaminho = static fn(string $id): string => (string) (CaminhosBeneficios::trilha($id)['titulo'] ?? $id);
$rotuloAlvo = static fn(string $alvo): string => ['empresa' => 'Empresa', 'contrato' => 'Contrato', 'base' => 'Base de benefícios', 'biblioteca' => 'Biblioteca de caminhos'][$alvo] ?? $alvo;
$total = 0;
foreach ($resumo as $porResposta) {
    $total += array_sum($porResposta);
}
?>
<h1 class="titulo">Retornos dos caminhos de verificação</h1>
<p class="apoio">Cada retorno é estruturado, sem texto livre, e não grava nome de pessoa nem CPF. Ele indica se o
caminho ajudou a orientar a conferência, se não se aplica ou se já era conhecido. Serve para revisar a clareza
das trilhas e para alimentar a revisão de falsos positivos; não é uma decisão sobre a empresa ou o contrato.</p>
<?php if ($total === 0): ?>
  <p>Nenhum retorno registrado até agora.</p>
<?php else: ?>
  <section aria-labelledby="rc-resumo"><h2 id="rc-resumo">Resumo por caminho <span class="apoio">(<?= (int) $total ?> retornos)</span></h2>
    <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Retornos por caminho, tabela com rolagem horizontal">
    <table class="tabela-atos empresas-tabela">
      <caption class="oculto-visualmente">Contagem de retornos por caminho e resposta.</caption>
      <thead><tr><th scope="col">Caminho</th><th scope="col">Ajudou</th><th scope="col">Não se aplica</th><th scope="col">Já sabia</th><th scope="col">Total</th></tr></thead>
      <tbody>
<?php foreach ($resumo as $caminho => $porResposta): ?>
        <tr><th scope="row"><?= e($tituloCaminho((string) $caminho)) ?> <span class="apoio">(<?= e((string) $caminho) ?>)</span></th>
          <td><?= (int) ($porResposta['ajudou'] ?? 0) ?></td>
          <td><?= (int) ($porResposta['nao_se_aplica'] ?? 0) ?></td>
          <td><?= (int) ($porResposta['ja_sabia'] ?? 0) ?></td>
          <td><strong><?= array_sum($porResposta) ?></strong></td></tr>
<?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
  <section aria-labelledby="rc-recentes"><h2 id="rc-recentes">Últimos retornos <span class="apoio">(<?= count($recentes) ?>)</span></h2>
    <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Últimos retornos, tabela com rolagem horizontal">
    <table class="tabela-atos empresas-tabela">
      <caption class="oculto-visualmente">Retornos mais recentes dos caminhos de verificação.</caption>
      <thead><tr><th scope="col">Data</th><th scope="col">Caminho</th><th scope="col">Alvo</th><th scope="col">Chave</th><th scope="col">Resposta</th></tr></thead>
      <tbody>
<?php foreach ($recentes as $r): ?>
        <tr><td><?= e(data_br((string) $r['criado'])) ?></td>
          <td><?= e($tituloCaminho((string) $r['caminho'])) ?></td>
          <td><?= e($rotuloAlvo((string) $r['alvo'])) ?></td>
          <td><?= e((string) ($r['chave'] ?: '—')) ?></td>
          <td><?= e(CaminhosBeneficios::RESPOSTAS[(string) $r['resposta']] ?? (string) $r['resposta']) ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Retornos dos caminhos';
$larga = true;
require dirname(__DIR__) . '/layout.php';
