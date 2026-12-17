<?php
/**
 * ÁREA RESTRITA. Registro de falsos positivos por caso (migração 044) e fila de dúvidas (045): tudo o que a área interna marcou
 * como fator que não se aplica a uma empresa ou a um contrato (ou como em dúvida), ativo ou desfeito. Nada aqui é apagado. Sem
 * CPF nem pessoa física. A fila de dúvidas é o filtro Decisão = em dúvida.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/_falso-positivo.php';
$texto = static fn(string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? trim((string)$_GET[$k]) : '';
$validos = Empresas::PESOS + Empresas::PESOS_CONTRATO;
$f = ['fator' => isset($validos[$texto('fator')]) ? $texto('fator') : '', 'situacao' => in_array($texto('situacao'), ['ativa', 'revogada'], true) ? $texto('situacao') : '',
    'decisao' => isset(Empresas::DECISOES[$texto('decisao')]) ? $texto('decisao') : ''];
$d = Empresas::falsosPositivos($f);
if (isset($_GET['csv'])) {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="falsos-positivos-' . date('Ymd') . '.csv"');
    echo Empresas::falsosPositivosCsv($d['itens']);
    exit;
}
$link = static fn(array $m): string => '/interno/?' . http_build_query(array_filter(['p' => 'falsos-positivos'] + array_merge($f, $m), static fn($v) => $v !== ''));
$nomeFator = static fn(string $k): string => (Empresas::PESOS[$k][1] ?? Empresas::PESOS_CONTRATO[$k][1] ?? $k);
$aviso = (string)($aviso ?? '');
$avisoTexto = (string)($_SESSION['aviso_texto'] ?? '');
unset($_SESSION['aviso_texto']);
?>
<header class="cabeca"><h1>Falsos positivos</h1>
<?php if ($aviso === 'ok'): ?><p class="aviso" role="status">Registro gravado.</p>
<?php elseif ($aviso === 'invalido'): ?><p class="aviso aviso--revogado" role="alert">Não gravado: <?= e($avisoTexto ?: 'dados inválidos.') ?></p><?php endif; ?>
  <p class="apoio">Fatores de risco que a área interna marcou como <strong>não se aplicam</strong> a uma empresa ou a um contrato, cada um com motivo, autor e data. O fator marcado deixa de contar nos pontos, mas continua riscado nos painéis de <a href="/interno/?p=riscos">risco das contratadas</a> e de <a href="/interno/?p=contratos-risco">risco por contrato</a>, onde também se desfaz a marcação. <strong>Uso interno.</strong> Nada é apagado: desfazer só registra quem desfez e por quê.</p>
  <p class="apoio"><strong>Em dúvida</strong> é o caso que ainda não se sabe: o fator continua contando nos pontos até alguém decidir, com motivo. A <a href="<?= e($link(['decisao' => 'duvida', 'situacao' => 'ativa', 'fator' => ''])) ?>">fila de dúvidas</a> tem <strong><?= (int)$d['duvidas_abertas'] ?></strong> aberta<?= $d['duvidas_abertas'] === 1 ? '' : 's' ?>. Nas linhas, "Preparar consulta à IA" monta um texto sem nome de pessoa nem CPF; <strong>a IA ajuda, a decisão é do analista</strong>.</p>
  <p class="apoio"><strong>Confirmado</strong> e <strong>inconclusivo</strong> são conferências nos documentos: o fator continua contando nos pontos. Elas e os falsos positivos medem a <a href="/interno/?p=precisao">precisão de cada fator</a>.</p>
  <p class="apoio">Quando o erro é da regra, e não de um caso, ele vai para o registro de falsos positivos do projeto, mantido junto do código; um fator com 3 ou mais marcações ativas é o sinal de que a regra pode estar errada e merece revisão lá.</p>
</header>
<section aria-labelledby="fp-resumo"><h2 id="fp-resumo">Marcações ativas por fator (falsos positivos)</h2>
<?php if (!$d['resumo']): ?>
  <p class="apoio">Nenhuma marcação ativa.</p>
<?php else: ?>
  <ul class="empresas-detalhe">
<?php foreach ($d['resumo'] as $r): ?>
    <li><?php if ($r['destaque']): ?><strong class="selo empresas-alerta empresas-alerta--socio">Regra a revisar</strong> <?php endif; ?>
      <a href="<?= e($link(['fator' => $r['fator'], 'situacao' => 'ativa'])) ?>"><?= e($r['rotulo']) ?></a>
      <span class="apoio">(<?= $r['alvo'] === 'empresa' ? 'empresa' : 'contrato' ?>)</span>: <strong><?= (int)$r['ativos'] ?></strong> <?= $r['ativos'] === 1 ? 'ativa' : 'ativas' ?></li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>
<form class="quadro quadro--filtros contratacoes-filtros" action="/interno/" method="get">
  <input type="hidden" name="p" value="falsos-positivos">
  <p class="campo"><label for="fp-fator">Fator</label><select id="fp-fator" name="fator"><option value="">Qualquer</option>
    <optgroup label="Empresa">
<?php foreach (Empresas::PESOS as $k => [$pts, $nome]): ?><option value="<?= e($k) ?>"<?= $f['fator'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option><?php endforeach; ?>
    </optgroup><optgroup label="Contrato">
<?php foreach (Empresas::PESOS_CONTRATO as $k => [$pts, $nome]): ?><option value="<?= e($k) ?>"<?= $f['fator'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option><?php endforeach; ?>
    </optgroup></select></p>
  <p class="campo"><label for="fp-decisao">Decisão</label><select id="fp-decisao" name="decisao"><option value="">Todas</option>
    <option value="falso_positivo"<?= $f['decisao'] === 'falso_positivo' ? ' selected' : '' ?>>Falso positivo</option><option value="duvida"<?= $f['decisao'] === 'duvida' ? ' selected' : '' ?>>Em dúvida</option>
    <option value="confirmado"<?= $f['decisao'] === 'confirmado' ? ' selected' : '' ?>>Confirmado</option><option value="inconclusivo"<?= $f['decisao'] === 'inconclusivo' ? ' selected' : '' ?>>Inconclusivo</option></select></p>
  <p class="campo"><label for="fp-situacao">Situação</label><select id="fp-situacao" name="situacao"><option value="">Todas</option>
    <option value="ativa"<?= $f['situacao'] === 'ativa' ? ' selected' : '' ?>>Ativa</option><option value="revogada"<?= $f['situacao'] === 'revogada' ? ' selected' : '' ?>>Desfeita</option></select></p>
  <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Aplicar</button> <a href="/interno/?p=falsos-positivos">Limpar</a>
    <a href="<?= e($link(['csv' => '1'])) ?>">Baixar CSV (<?= count($d['itens']) ?>)</a></div>
</form>
<section aria-labelledby="fp-lista"><h2 id="fp-lista">Registro <span class="apoio">(<?= count($d['itens']) ?> de <?= (int)$d['total'] ?>)</span></h2>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Falsos positivos, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Falsos positivos marcados, o mais recente primeiro.</caption>
    <thead><tr><th scope="col">Data</th><th scope="col">Alvo</th><th scope="col">Fator</th><th scope="col">Decisão</th><th scope="col">Motivo</th><th scope="col">Autor</th><th scope="col">Situação</th><th scope="col">Desfeito ou decidido</th></tr></thead>
    <tbody>
<?php foreach ($d['itens'] as $l): ?>
      <tr><td><?= data_br($l['criado']) ?></td>
        <td><?php if ($l['alvo'] === 'empresa' && !empty($l['empresa']['cnpj'])): ?><a href="<?= e(Empresas::endereco(['cnpj' => $l['empresa']['cnpj'], 'nome_normalizado' => ''])) ?>"><strong><?= e($l['rotulo_alvo']) ?></strong></a>
          <br><span class="apoio">empresa, raiz <?= e($l['chave']) ?></span>
          <?php elseif ($l['alvo'] === 'empresa'): ?><strong><?= e($l['rotulo_alvo']) ?></strong><br><span class="apoio">empresa, raiz <?= e($l['chave']) ?></span>
          <?php else: ?><strong><?= e($l['rotulo_alvo']) ?></strong><br><span class="apoio">contrato</span><?php endif; ?></td>
        <td><?= e($l['rotulo_fator']) ?><br><?= fp_ia($l['alvo'], $l['chave'], $l['fator']) ?></td>
        <td><?= e(ucfirst(Empresas::DECISOES[$l['decisao']] ?? $l['decisao'])) ?><?= $l['regra_versao'] ? '<br><span class="apoio">' . e((string)$l['regra_versao']) . ($l['amostra'] ? ', amostra ' . e((string)$l['amostra']) : '') . '</span>' : '' ?><?= $l['tem_parecer'] ? '<br><span class="apoio">com parecer da IA (' . e((string)$l['parecer_ferramenta']) . ', ' . data_br($l['parecer_em']) . ')</span>' : '' ?></td>
        <td><?= e($l['motivo']) ?></td>
        <td><?= e($l['autor']) ?></td>
        <td><?= $l['ativa'] ? ($l['decisao'] === 'duvida' ? 'Em aberto' : 'Ativa') : ($l['decisao'] === 'duvida' ? 'Decidida' : (in_array($l['decisao'], Empresas::CONFERENCIAS, true) ? 'Substituída' : 'Desfeita')) ?></td>
        <td><?php if (!$l['ativa']): ?><?= data_br($l['revogado']) ?> — <?= e((string)$l['revogado_por']) ?><br><span class="apoio"><?= e((string)$l['motivo_revogacao']) ?></span><?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$d['itens']): ?>
      <tr><td colspan="8">Nenhum registro com estes filtros.</td></tr>
<?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Falsos positivos';
$larga = true;
require dirname(__DIR__) . '/layout.php';
