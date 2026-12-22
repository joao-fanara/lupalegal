<?php
/**
 * O observatório de nomeações e exonerações.
 *
 * Variáveis: $paineis, $painel, $quem, $csrf, $aviso (de public/interno/index.php).
 * Os números e a lista leem os mesmos filtros (`Pessoal::filtros`), e o CSV
 * também: o que se vê é o que se exporta.
 */
declare(strict_types=1);
ob_start();

$f = Pessoal::filtros($_GET);
$ind = Pessoal::indicadores($f);
$total = Pessoal::contar($f);
$por_pagina = 100;
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$linhas = Pessoal::listar($f, $por_pagina, ($pagina - 1) * $por_pagina);
$paginas = max(1, (int) ceil($total / $por_pagina));
// Período e órgão vazios também vão na URL: ausentes, voltariam aos padrões da página ("sem filtro" é uma escolha).
$volta = http_build_query(array_filter($f, static fn ($v, $k) => $v !== '' || in_array($k, ['de', 'ate', 'orgao'], true), ARRAY_FILTER_USE_BOTH));
$anexos = Pessoal::anexos($f);
$ind_anexo = Pessoal::indicadores_de_anexo($f);
$pp = max(1, (int) ($_GET['pp'] ?? 1));
$pessoas = Pessoal::pessoas($f, 50, ($pp - 1) * 50);
$paginas_pp = max(1, (int) ceil($pessoas['total'] / 50));
$aviso_texto = (string) ($_SESSION['aviso_texto'] ?? '');
unset($_SESSION['aviso_texto']);
$quantos = static fn (int $n): string => number_format($n, 0, ',', '.');
?>

<header class="cabeca">
  <h1>Observatório de pessoal</h1>
  <p class="apoio">
    Nomeações e exonerações publicadas no Diário Oficial do Poder Executivo. Cada linha é uma
    <strong>decisão</strong> lida do texto; só o que foi <strong>conferido</strong> por uma pessoa entra nos
    números. O texto vem de PDF sem valor legal: confira na edição oficial.
  </p>
</header>

<?php if ($aviso === 'ok'): ?>
<p class="aviso">Revisão gravada.</p>
<?php elseif ($aviso === 'conflito'): ?>
<p class="aviso aviso--revogado">Outra pessoa alterou esta decisão antes de você. Nada foi gravado; revise de novo.</p>
<?php elseif ($aviso === 'invalido'): ?>
<p class="aviso aviso--revogado">Não gravado: <?= e($aviso_texto ?: 'dados inválidos.') ?></p>
<?php endif; ?>

<form class="filtro-interno filtro-interno--grade" method="get" action="/interno/">
  <input type="hidden" name="p" value="pessoal">
  <label>De <input type="date" name="de" value="<?= e($f['de']) ?>"></label>
  <label>Até <input type="date" name="ate" value="<?= e($f['ate']) ?>"></label>
  <label>Tipo
    <select name="tipo">
      <option value="">Todos</option>
<?php foreach (Pessoal::TIPOS as $k => $nome): ?>
      <option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
    </select>
  </label>
  <label>Situação
    <select name="estado">
      <option value="todos"<?= $f['estado'] === 'todos' ? ' selected' : '' ?>>Todas</option>
<?php foreach (Pessoal::ESTADOS as $k => $nome): ?>
      <option value="<?= e($k) ?>"<?= $f['estado'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
    </select>
  </label>
  <label>Pessoa <input type="text" name="pessoa" value="<?= e($f['pessoa']) ?>"></label>
  <label class="filtro-largo">Órgão do cargo
    <select name="orgao">
      <option value="">Todos</option>
<?php
// O padrão (trecho que reúne SECTI e SEDEICS-CTI) e um valor vindo da URL entram como opção, mesmo fora da lista.
$lista_orgaos = Pessoal::orgaos();
$fora_da_lista = $f['orgao'] !== '' && $f['orgao'] !== Pessoal::ORGAO_PADRAO && !isset($lista_orgaos[$f['orgao']]);
?>
      <option value="<?= e(Pessoal::ORGAO_PADRAO) ?>"<?= $f['orgao'] === Pessoal::ORGAO_PADRAO ? ' selected' : '' ?>>SECTI e SEDEICS-CTI (Ciência, Tecnologia e Inovação)</option>
<?php if ($fora_da_lista): ?>
      <option value="<?= e($f['orgao']) ?>" selected><?= e($f['orgao']) ?></option>
<?php endif; ?>
      <optgroup label="Todos os órgãos (decisões)">
<?php foreach ($lista_orgaos as $nome => $o): ?>
        <option value="<?= e($nome) ?>"<?= $f['orgao'] === $nome ? ' selected' : '' ?>><?= e($nome) ?> (<?= $o['n'] ?>)</option>
<?php endforeach; ?>
      </optgroup>
    </select>
  </label>
  <label>Símbolo <input type="text" name="simbolo" value="<?= e($f['simbolo']) ?>"></label>
  <div class="filtro-acoes">
    <button type="submit">Filtrar</button>
    <a href="/interno/?p=pessoal&amp;estado=candidato">Fila de conferência</a>
    <a href="/interno/?p=pessoal&amp;csv=1&amp;<?= e($volta) ?>">Baixar CSV</a>
    <a href="/interno/?p=pessoal&amp;csv=1&amp;com_id=1&amp;<?= e($volta) ?>">CSV com ID funcional</a>
  </div>
</form>

<div class="numeros-prazo">
  <p class="numero-prazo"><strong><?= $quantos($ind['conferidas']) ?></strong><span>decisões conferidas</span></p>
<?php foreach (Pessoal::TIPOS as $k => $nome): if (!empty($ind['conferidas_por_tipo'][$k])): ?>
  <p class="numero-prazo"><strong><?= $quantos((int) $ind['conferidas_por_tipo'][$k]) ?></strong><span><?= e(mb_strtolower($nome)) ?></span></p>
<?php endif; endforeach; ?>
  <p class="numero-prazo"><strong><?= $quantos($ind['pessoas_distintas']) ?></strong><span>pessoas distintas confirmadas</span></p>
  <p class="numero-prazo<?= $ind['sem_identidade'] ? ' numero-prazo--alerta' : '' ?>">
    <strong><?= $quantos($ind['sem_identidade']) ?></strong><span>conferidas sem identidade confirmada</span>
  </p>
  <p class="numero-prazo numero-prazo--alerta">
    <strong><?= $quantos((int) ($ind['por_estado']['candidato'] ?? 0)) ?></strong><span>candidatas a conferir</span>
  </p>
</div>
<p class="apoio">
  Cobertura importada: <?= e(data_br($ind['cobertura']['de'] ?? null)) ?> a <?= e(data_br($ind['cobertura']['ate'] ?? null)) ?>
  (<?= $quantos((int) ($ind['cobertura']['total'] ?? 0)) ?> decisões no banco, de qualquer situação).
  Decisões e pessoas são medidas diferentes; os números não estimam quadro ocupado nem redução de pessoal.
</p>

<h2>Pessoas</h2>
<p class="apoio">
  Quem aparece em decisões ou anexos neste recorte (de qualquer situação; a coluna &ldquo;Conferidas&rdquo; diz quantas
  decisões já foram revisadas). Clique no nome para ver a ficha completa, com datas, cargos, retornos e links para os atos.
</p>
<div class="quadro">
<?php if (!$pessoas['linhas']): ?>
  <p class="vazio__titulo">Nenhuma pessoa neste recorte.</p>
<?php else: ?>
  <p class="apoio"><?= $quantos($pessoas['total']) ?> pessoas; página <?= $pp ?> de <?= $paginas_pp ?>.</p>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead><tr><th scope="col">Pessoa</th><th scope="col">ID funcional</th><th scope="col">Nomeações</th><th scope="col">Exonerações</th>
      <th scope="col">Anexos</th><th scope="col">Conferidas</th><th scope="col">Primeira</th><th scope="col">Última</th></tr></thead>
    <tbody>
<?php foreach ($pessoas['linhas'] as $x): ?>
      <tr>
        <td><a href="/interno/?p=pessoal&amp;ficha=<?= e(rawurlencode((string) $x['chave'])) ?>"><?= e((string) $x['nome']) ?></a></td>
        <td><?= e((string) $x['id_funcional']) ?></td>
        <td><?= $quantos((int) $x['nomeacoes']) ?></td>
        <td><?= $quantos((int) $x['exoneracoes']) ?></td>
        <td><?= $quantos((int) $x['anexos']) ?></td>
        <td><?= $quantos((int) $x['conferidas']) ?> de <?= $quantos((int) $x['decisoes']) ?></td>
        <td><?= e(data_br($x['primeira'])) ?></td>
        <td><?= e(data_br($x['ultima'])) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php if ($paginas_pp > 1): ?>
  <p class="apoio">
<?php if ($pp > 1): ?><a href="/interno/?p=pessoal&amp;<?= e($volta) ?>&amp;pp=<?= $pp - 1 ?>">Anterior</a> <?php endif; ?>
<?php if ($pp < $paginas_pp): ?><a href="/interno/?p=pessoal&amp;<?= e($volta) ?>&amp;pp=<?= $pp + 1 ?>">Próxima</a><?php endif; ?>
  </p>
<?php endif; ?>
<?php endif; ?>
</div>

<h2>Decisões</h2>
<div class="quadro">
<?php if (!$linhas): ?>
  <p class="vazio__titulo">Nenhuma decisão neste recorte.</p>
<?php else: ?>
  <p class="apoio"><?= $quantos($total) ?> decisões; página <?= $pagina ?> de <?= $paginas ?>.</p>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead>
      <tr>
        <th scope="col">Publicação</th><th scope="col">Tipo</th><th scope="col">Pessoa</th>
        <th scope="col">Cargo</th><th scope="col">Órgão do cargo</th><th scope="col">Situação</th><th scope="col">Revisão</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($linhas as $l): ?>
      <tr>
        <td><?= e(data_br($l['data_pub'])) ?></td>
        <td><?= e(Pessoal::TIPOS[$l['tipo']] ?? $l['tipo']) ?><?= $l['transferencia'] ? ' (cita transferência)' : '' ?></td>
        <td><?= $l['pessoa'] !== null ? e($l['pessoa']) : '<em>sem pessoa' . ($l['pendencia'] === 'anexo' ? ' — ler o anexo' : '') . '</em>' ?></td>
        <td><?= e(trim((string) $l['cargo'] . ' ' . (string) $l['simbolo'])) ?></td>
        <td><?= e((string) $l['orgao_cargo']) ?></td>
        <td><?= e(Pessoal::ESTADOS[$l['estado']] ?? $l['estado']) ?></td>
        <td>
          <details>
            <summary>Evidência e revisão</summary>
            <p class="ementa"><?= e($l['evidencia']) ?></p>
            <p class="apoio">Matéria <?= e($l['id_ioerj']) ?>, a partir da página <?= e((string) $l['pagina_materia']) ?>;
              publicado por <?= e((string) $l['orgao_publica']) ?>.</p>
<?php if (in_array($l['estado'], ['candidato', 'conferido'], true)): ?>
            <form method="post" action="/interno/?p=pessoal">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
              <input type="hidden" name="versao" value="<?= (int) $l['versao'] ?>">
              <input type="hidden" name="volta" value="<?= e($volta) ?>">
              <label>Pessoa <input type="text" name="pessoa" value="<?= e((string) $l['pessoa']) ?>"></label>
              <label>Identidade (código interno) <input type="text" name="pessoa_chave" value="<?= e((string) $l['pessoa_chave']) ?>"></label>
              <label>Cargo <input type="text" name="cargo" value="<?= e((string) $l['cargo']) ?>"></label>
              <label>Símbolo <input type="text" name="simbolo" value="<?= e((string) $l['simbolo']) ?>"></label>
              <label>Órgão do cargo <input type="text" name="orgao_cargo" value="<?= e((string) $l['orgao_cargo']) ?>"></label>
              <label>Tipo
                <select name="tipo">
<?php foreach (Pessoal::TIPOS as $k => $nome): ?>
                  <option value="<?= e($k) ?>"<?= $l['tipo'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
                </select>
              </label>
              <label>Justificativa (obrigatória) <input type="text" name="justificativa" required minlength="3"></label>
<?php if ($l['estado'] === 'candidato'): ?>
              <button type="submit" name="acao" value="conferir">Conferir</button>
<?php endif; ?>
              <button type="submit" name="acao" value="corrigir">Salvar correção</button>
              <button type="submit" name="acao" value="rejeitar">Rejeitar</button>
            </form>
<?php endif; ?>
<?php if ((int) ($_GET['hist'] ?? 0) === (int) $l['id']): foreach (Pessoal::historico((int) $l['id']) as $h): ?>
            <p class="apoio"><?= e($h['criado_em']) ?> — <?= e($h['autor']) ?> — <?= e($h['acao']) ?>: <?= e($h['justificativa']) ?></p>
<?php endforeach; else: ?>
            <p class="apoio"><a href="/interno/?p=pessoal&amp;<?= e($volta) ?>&amp;hist=<?= (int) $l['id'] ?>">Ver histórico</a></p>
<?php endif; ?>
          </details>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php if ($paginas > 1): ?>
  <p class="apoio">
<?php if ($pagina > 1): ?><a href="/interno/?p=pessoal&amp;<?= e($volta) ?>&amp;pagina=<?= $pagina - 1 ?>">Anterior</a> <?php endif; ?>
<?php if ($pagina < $paginas): ?><a href="/interno/?p=pessoal&amp;<?= e($volta) ?>&amp;pagina=<?= $pagina + 1 ?>">Próxima</a><?php endif; ?>
  </p>
<?php endif; ?>
<?php endif; ?>
</div>

<h2>Anexos de decretos</h2>
<p class="apoio">
  Servidores que constam das tabelas de anexo. <strong>O papel é de quem lê o artigo do decreto</strong>
  (ex.: &ldquo;ficam transferidos os cargos vagos e ocupados, conforme Anexo III&rdquo; é transferência de
  ocupante, e não nomeação nem exoneração). Anexo sem papel definido não entra em nenhum total.
</p>
<div class="numeros-prazo">
<?php foreach ($ind_anexo['por_papel'] as $papel => $x): ?>
  <p class="numero-prazo"><strong><?= $quantos($x['linhas']) ?></strong><span>linhas, <?= e(mb_strtolower(Pessoal::PAPEIS[$papel] ?? $papel)) ?> (<?= $quantos($x['pessoas']) ?> IDs distintos)</span></p>
<?php endforeach; ?>
  <p class="numero-prazo numero-prazo--alerta">
    <strong><?= $quantos($ind_anexo['sem_papel']['linhas']) ?></strong>
    <span>linhas em <?= $quantos($ind_anexo['sem_papel']['anexos']) ?> anexos sem papel definido</span>
  </p>
</div>
<div class="quadro">
<?php if (!$anexos): ?>
  <p class="vazio__titulo">Nenhum anexo com linhas neste recorte.</p>
<?php else: ?>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead><tr><th scope="col">Publicação</th><th scope="col">Matéria</th><th scope="col">Anexo</th>
      <th scope="col">Linhas</th><th scope="col">Papel</th><th scope="col">Definir e conferir</th></tr></thead>
    <tbody>
<?php foreach ($anexos as $a): ?>
      <tr>
        <td><?= e(data_br($a['data_pub'])) ?></td>
        <td><?= e($a['id_ioerj']) ?>, a partir da p. <?= e((string) $a['pagina_materia']) ?></td>
        <td><?= e($a['anexo']) ?></td>
        <td><?= $quantos((int) $a['linhas']) ?> (<?= $quantos((int) $a['pessoas']) ?> IDs)</td>
        <td><?= $a['papel'] !== null ? e(Pessoal::PAPEIS[$a['papel']] ?? $a['papel']) : '<em>sem papel</em>' ?></td>
        <td>
          <details>
            <summary>Papel e linhas</summary>
            <form method="post" action="/interno/?p=pessoal">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="acao" value="papel_anexo">
              <input type="hidden" name="id_ioerj" value="<?= e($a['id_ioerj']) ?>">
              <input type="hidden" name="anexo" value="<?= e($a['anexo']) ?>">
              <input type="hidden" name="versao" value="<?= (int) $a['versao'] ?>">
              <input type="hidden" name="volta" value="<?= e($volta) ?>">
              <label>Papel
                <select name="papel">
<?php foreach (Pessoal::PAPEIS as $k => $nome): ?>
                  <option value="<?= e($k) ?>"<?= $a['papel'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
                </select>
              </label>
              <label>Justificativa (cite o artigo) <input type="text" name="justificativa" required minlength="3"></label>
              <button type="submit">Definir papel</button>
            </form>
<?php if ($a['autor'] !== null): ?>
            <p class="apoio">Definido por <?= e($a['autor']) ?>: <?= e((string) $a['justificativa']) ?></p>
<?php endif; ?>
            <ol class="lista-simples">
<?php foreach (Pessoal::linhas_do_anexo($a['id_ioerj'], $a['anexo']) as $l): ?>
              <li><?= e($l['pessoa']) ?> — ID <?= e((string) $l['id_funcional']) ?> — <?= e(trim((string) $l['cargo'] . ' ' . (string) $l['simbolo'])) ?></li>
<?php endforeach; ?>
            </ol>
          </details>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>
<?php
$conteudo = ob_get_clean();
$titulo = 'Observatório de pessoal';
require dirname(__DIR__) . '/layout.php';
