<?php
/**
 * Ficha de uma pessoa no observatório: tudo o que o banco tem sobre ela, em ordem de data.
 *
 * Variáveis: $paineis, $painel, $quem (de public/interno/index.php). A chave vem de ?ficha=.
 * Área restrita (DP-20): mostra o ID funcional. Nada daqui vai para as páginas públicas.
 */
declare(strict_types=1);
ob_start();

$ficha = Pessoal::pessoa(is_string($_GET['ficha'] ?? null) ? $_GET['ficha'] : '');
$volta = '/interno/?p=pessoal';
?>

<p class="apoio"><a href="<?= e($volta) ?>">&larr; Observatório de pessoal</a></p>

<?php if ($ficha === null): http_response_code(404); ?>
<header class="cabeca"><h1>Pessoa não encontrada</h1></header>
<p class="vazio__titulo">Nenhuma decisão ou linha de anexo com esta identificação.</p>
<?php else:
    $linha = [];
    foreach ($ficha['decisoes'] as $d) {
        $linha[] = ['data' => $d['data_pub'], 'origem' => 'Decisão', 'o_que' => (Pessoal::TIPOS[$d['tipo']] ?? $d['tipo'])
            . ($d['transferencia'] ? ' (cita transferência)' : ''), 'cargo' => trim((string) $d['cargo'] . ' ' . (string) $d['simbolo']),
            'orgao' => (string) $d['orgao_cargo'], 'situacao' => Pessoal::ESTADOS[$d['estado']] ?? $d['estado'],
            'ato_id' => $d['ato_id'], 'fonte' => Pessoal::url_fonte($d['url_pdf'], $d['pagina_materia']),
            'materia' => $d['id_ioerj'], 'evidencia' => $d['evidencia'], 'publica' => (string) $d['orgao_publica']];
    }
    foreach ($ficha['anexos'] as $a) {
        $linha[] = ['data' => $a['data_pub'], 'origem' => 'Anexo ' . $a['anexo'],
            'o_que' => $a['papel'] !== null ? (Pessoal::PAPEIS[$a['papel']] ?? $a['papel']) : 'papel do anexo ainda indefinido',
            'cargo' => trim((string) $a['cargo'] . ' ' . (string) $a['simbolo']), 'orgao' => '',
            'situacao' => $a['papel'] !== null ? 'Papel definido' : 'Sem papel', 'ato_id' => $a['ato_id'],
            'fonte' => Pessoal::url_fonte($a['url_pdf'], $a['pagina_materia']), 'materia' => $a['id_ioerj'],
            'evidencia' => null, 'publica' => ''];
    }
    usort($linha, static fn ($x, $y) => $x['data'] <=> $y['data']);
    $conta = static fn (string $t): int => count(array_filter($ficha['decisoes'], static fn ($d) => $d['tipo'] === $t
        && !in_array($d['estado'], ['rejeitado', 'substituido'], true)));
?>
<header class="cabeca">
  <h1><?= e($ficha['nome']) ?></h1>
  <p class="apoio">
<?php if ($ficha['id_funcional']): ?>
    ID funcional <strong><?= e($ficha['id_funcional']) ?></strong>.
<?php endif; ?>
<?php if ($ficha['por_nome']): ?>
    Sem ID funcional nem código de identidade: esta ficha reúne tudo o que tem <strong>o mesmo nome</strong>, e
    homônimos podem estar misturados.
<?php endif; ?>
    Decisões lidas automaticamente do PDF, sem valor legal; as que não estão em &ldquo;Conferido&rdquo; ainda não passaram por revisão.
  </p>
</header>

<div class="numeros-prazo">
  <p class="numero-prazo"><strong><?= $conta('nomeacao') ?></strong><span>nomeações</span></p>
  <p class="numero-prazo"><strong><?= $conta('exoneracao') ?></strong><span>exonerações</span></p>
  <p class="numero-prazo"><strong><?= count($ficha['anexos']) ?></strong><span>linhas de anexo</span></p>
  <p class="numero-prazo"><strong><?= count($ficha['retornos']) ?></strong><span>retornos (exonerada e nomeada depois)</span></p>
</div>

<?php if ($ficha['retornos']): ?>
<h2>Retornos</h2>
<p class="apoio">Saída seguida de nova entrada em data posterior. Decisão rejeitada ou substituída não conta; no mesmo dia é movimentação.</p>
<div class="tabela-rolante">
<table class="tabela-atos">
  <thead><tr><th scope="col">Saiu em</th><th scope="col">Do cargo</th><th scope="col">Voltou em</th><th scope="col">Para o cargo</th><th scope="col">Intervalo</th></tr></thead>
  <tbody>
<?php foreach ($ficha['retornos'] as $r): ?>
    <tr>
      <td><?= e(data_br($r['saida']['data'])) ?></td>
      <td><?= e(trim((string) $r['saida']['cargo'] . ' ' . (string) $r['saida']['orgao'])) ?></td>
      <td><?= e(data_br($r['volta']['data'])) ?></td>
      <td><?= e(trim((string) $r['volta']['cargo'] . ' ' . (string) $r['volta']['orgao'])) ?></td>
      <td><?= (int) $r['dias'] ?> dia<?= $r['dias'] === 1 ? '' : 's' ?><?= ($r['saida']['conferido'] && $r['volta']['conferido']) ? '' : ' (inclui decisão não conferida)' ?></td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>

<h2>Linha do tempo</h2>
<div class="tabela-rolante">
<table class="tabela-atos">
  <thead>
    <tr><th scope="col">Publicação</th><th scope="col">Origem</th><th scope="col">O quê</th><th scope="col">Cargo</th>
      <th scope="col">Órgão do cargo</th><th scope="col">Situação</th><th scope="col">Fonte</th></tr>
  </thead>
  <tbody>
<?php foreach ($linha as $x): ?>
    <tr>
      <td><?= e(data_br($x['data'])) ?></td>
      <td><?= e($x['origem']) ?></td>
      <td><?= e($x['o_que']) ?></td>
      <td><?= e($x['cargo']) ?></td>
      <td><?= e($x['orgao']) ?></td>
      <td><?= e($x['situacao']) ?></td>
      <td>
<?php if ($x['ato_id']): ?>
        <a href="/ato/<?= e(rawurlencode((string) $x['ato_id'])) ?>">Ato no portal</a>
<?php endif; ?>
<?php if ($x['fonte']): ?>
        <a href="<?= e($x['fonte']) ?>" rel="noopener noreferrer" target="_blank">Diário (PDF)</a>
<?php endif; ?>
<?php if ($x['evidencia'] !== null): ?>
        <details>
          <summary>Trecho lido</summary>
          <p class="ementa"><?= e($x['evidencia']) ?></p>
          <p class="apoio">Matéria <?= e((string) $x['materia']) ?><?= $x['publica'] !== '' ? '; publicado por ' . e($x['publica']) : '' ?>.</p>
        </details>
<?php endif; ?>
      </td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = $ficha === null ? 'Pessoa não encontrada' : 'Ficha: ' . $ficha['nome'];
require dirname(__DIR__) . '/layout.php';
