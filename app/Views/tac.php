<?php
/**
 * Radar de TAC (/tac): os termos de ajustamento de conduta da SECTI e das vinculadas.
 *
 * O radar é SVG feito aqui, sem biblioteca. Cada ponto é um TAC (ou uma matéria nova
 * ainda não conferida). O setor é a entidade, o anel é a idade da publicação mais recente,
 * e a forma e a cor dizem a classe: círculo cheio para "parte", losango para
 * "cumprimento", círculo vazado pulsando para "a conferir". A forma repete a cor para
 * quem não distingue as cores; a tabela logo abaixo é a versão que não depende de ver.
 */
declare(strict_types=1);
ob_start();

$hoje = new DateTimeImmutable('today');
$materias = Tacs::materias();
$grupos = Tacs::grupos($materias, $hoje);
$conta = array_count_values(array_column($materias, 'classe'));
$descartadas = array_values(array_filter($materias, static fn ($m) => in_array($m['classe'], ['norma', 'fora'], true)));
$gconta = array_count_values(array_column($grupos, 'classe'));
$nome_ent = static fn (string $k): string => $k === 'outras' ? 'Outras' : (Acervo::ENTIDADES[$k] ?? strtoupper($k));
$nome_ato = static fn (array $t): string => $t['tipo'] ? $t['tipo'] . ' ' . $t['numero'] : (rotulo_legivel($t['rotulo']) ?: 'Matéria');
$n = count(Tacs::SETORES);
$na = count(Tacs::ANEIS);
?>
<header class="cabeca">
  <h1>Radar de TAC</h1>
  <p class="apoio">
    Os termos de ajustamento de conduta que envolvem a SECTI e as vinculadas, localizados no Diário
    desde 2008. Cada matéria encontrada pela busca foi lida e classificada. As que chegaram depois da
    última leitura aparecem como <strong>a conferir</strong>, no centro das atenções, até alguém lê-las.
  </p>
</header>

<section class="tac-radar" aria-labelledby="tac-radar-titulo">
  <h2 id="tac-radar-titulo" class="oculto-visualmente">Radar</h2>
  <div class="tac-radar__painel">
    <svg class="tac-radar__svg" viewBox="-1.32 -1.22 2.64 2.44" role="img"
         aria-label="Radar com <?= count($grupos) ?> TAC por entidade e idade. A mesma informação está na tabela abaixo.">
      <defs>
        <radialGradient id="tac-varredura-cor" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse">
          <stop offset="0" stop-color="#0bbbef" stop-opacity=".05"/>
          <stop offset="1" stop-color="#0bbbef" stop-opacity=".35"/>
        </radialGradient>
      </defs>
<?php for ($i = $na; $i >= 1; $i--): ?>
      <circle class="tac-radar__anel" r="<?= $i / $na ?>"/>
<?php endfor; ?>
<?php for ($s = 0; $s < $n; $s++): $a = $s / $n * 2 * M_PI - M_PI / 2; $am = ($s + .5) / $n * 2 * M_PI - M_PI / 2; ?>
      <line class="tac-radar__raio" x1="0" y1="0" x2="<?= round(cos($a), 4) ?>" y2="<?= round(sin($a), 4) ?>"/>
      <text class="tac-radar__setor" x="<?= round(1.12 * cos($am), 3) ?>" y="<?= round(1.12 * sin($am), 3) ?>"><?= e($nome_ent(Tacs::SETORES[$s])) ?></text>
<?php endfor; ?>
<?php foreach (Tacs::ANEIS as $i => [, $rot]): ?>
      <text class="tac-radar__idade" x="0.012" y="<?= round(-($i + .55) / $na, 3) ?>"><?= e($rot) ?></text>
<?php endforeach; ?>
      <path class="tac-radar__varredura" d="M0 0 L0 -1 A1 1 0 0 1 0.7071 -0.7071 Z" fill="url(#tac-varredura-cor)"/>
<?php foreach ($grupos as $i => $g): [$x, $y] = Tacs::posicao($g);
    $rotulo = ($g['nome'] ?: $nome_ato($g['materias'][0])) . ' — ' . Tacs::CLASSES[$g['classe']] . ', ' . $nome_ent($g['setor']) . ', ' . data_br($g['ultima']); ?>
      <a href="#tac-<?= $i ?>" class="tac-ponto tac-ponto--<?= $g['classe'] ?>">
        <title><?= e($rotulo) ?></title>
<?php if ($g['classe'] === 'cumprimento'): ?>
        <rect x="<?= $x - .026 ?>" y="<?= $y - .026 ?>" width=".052" height=".052" transform="rotate(45 <?= $x ?> <?= $y ?>)"/>
<?php else: ?>
        <circle cx="<?= $x ?>" cy="<?= $y ?>" r=".032"/>
<?php endif; ?>
      </a>
<?php endforeach; ?>
    </svg>
  </div>
  <div class="tac-radar__lado">
    <dl class="tac-radar__numeros">
      <div class="tac-n tac-n--parte"><dt>TAC em que o sistema é parte</dt><dd><?= $gconta['parte'] ?? 0 ?></dd></div>
      <div class="tac-n tac-n--cumprimento"><dt>TAC cumpridos por ato do sistema</dt><dd><?= $gconta['cumprimento'] ?? 0 ?></dd></div>
      <div class="tac-n tac-n--conferir"><dt>Matérias novas a conferir</dt><dd><?= $conta['conferir'] ?? 0 ?></dd></div>
    </dl>
    <p class="apoio">
      <?= number_format(count($materias), 0, ',', '.') ?> matérias do sistema citam um TAC.
      <?= number_format(count($descartadas), 0, ',', '.') ?> foram lidas e descartadas, por serem regra geral
      ou TAC de outro órgão: estão no fim da página, com o motivo.
    </p>
    <p class="apoio">
      O prazo de um TAC está no próprio termo, que o Diário em geral não publica. Abra a matéria,
      veja a data de assinatura e conte o prazo a partir dela.
    </p>
  </div>
</section>

<section aria-labelledby="tac-lista-titulo">
  <h2 id="tac-lista-titulo">Os TAC no radar</h2>
  <div class="tabela-rolante">
  <table class="tabela-atos tac-tabela">
    <thead><tr><th scope="col">Situação</th><th scope="col">Entidade</th><th scope="col">TAC</th><th scope="col">Matérias no Diário</th></tr></thead>
    <tbody>
<?php foreach ($grupos as $i => $g): ?>
      <tr id="tac-<?= $i ?>">
        <td><span class="tac-selo tac-selo--<?= $g['classe'] ?>"><?= e(Tacs::CLASSES[$g['classe']]) ?></span></td>
        <td><?= e($nome_ent($g['entidade'] ?: 'outras')) ?></td>
        <td><?= e($g['nome'] ?: '—') ?><?php if ($g['classe'] === 'conferir'): ?><br><span class="apoio"><?= e(mb_substr(trim((string) $g['materias'][0]['trecho']), 0, 220)) ?>…</span><?php endif; ?></td>
        <td><ul class="tac-materias">
<?php foreach ($g['materias'] as $m): ?>
          <li><strong><?= data_br($m['data_pub']) ?></strong> <a href="/ato/<?= e(rawurlencode($m['id'])) ?>"><?= e($nome_ato($m)) ?></a> <span class="apoio"><?= e(orgao_curto($m['orgao'])) ?></span></li>
<?php endforeach; ?>
        </ul></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>

<details class="tac-descartadas">
  <summary>As <?= count($descartadas) ?> matérias lidas e descartadas, com o motivo</summary>
  <p class="apoio">Fica aqui para quem quiser conferir a leitura. Se alguma delas for um TAC do sistema, a curadoria está errada: avise.</p>
  <ul class="tac-materias">
<?php foreach ($descartadas as $m): ?>
    <li><strong><?= data_br($m['data_pub']) ?></strong> <a href="/ato/<?= e(rawurlencode($m['id'])) ?>"><?= e($nome_ato($m)) ?></a>
      <span class="apoio"><?= e(orgao_curto($m['orgao'])) ?> · <?= e(Tacs::CLASSES[$m['classe']]) ?>: <?= e($m['motivo']) ?></span></li>
<?php endforeach; ?>
  </ul>
</details>
<?php
$conteudo = ob_get_clean();
$titulo = 'Radar de TAC';
$descricao = 'Os termos de ajustamento de conduta da SECTI-RJ e das vinculadas publicados no Diário Oficial, conferidos um a um.';
$larga = true;
require __DIR__ . '/layout.php';
