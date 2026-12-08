<?php
/**
 * Página inicial da seção SECTI (/transparencia/secti): a busca restrita ao sistema e um cartão por módulo.
 *
 * Site independente: a página não se apresenta como da SECTI (a faixa de "não oficial" do layout continua).
 * O histórico desde 2019, que era esta página, está em /transparencia/secti/historico.
 */
declare(strict_types=1);
ob_start();

$icone = static fn (string $nome): string =>
    '<svg class="icone" aria-hidden="true" focusable="false"><use href="#i-' . $nome . '"/></svg>';
$n = static fn (int $x): string => number_format($x, 0, ',', '.');
// Só duas contagens, baratas (uma varredura por índice cada): instrumentos e publicações de licitação lidos do sistema da SECTI.
$instrumentos = (int) Banco::valor('SELECT COUNT(*) FROM contratacao_instrumento i JOIN atos a ON a.id = i.ato_id WHERE a.entidade_sistema IS NOT NULL');
$publicacoes = (int) Banco::valor('SELECT COUNT(*) FROM licitacao_publicacao l JOIN atos a ON a.id = l.ato_id WHERE a.entidade_sistema IS NOT NULL');
$S = Acervo::SECAO_SECTI;
$modulos = [
    [$S . '/contratos', 'contrato', 'Contratos', 'Contratos, atas e aditivos, com objeto, partes e última vigência lida.', $n($instrumentos) . ' instrumentos lidos'],
    [$S . '/licitacoes', 'edital', 'Licitações', 'Editais, avisos, resultados e contratações diretas, reunidos pelo processo.', $n($publicacoes) . ' publicações lidas'],
    [$S . '/empresas', 'empresa', 'Empresas', 'As empresas nomeadas nos contratos e licitações, com tudo o que o Diário publicou sobre cada uma.', null],
    [$S . '/prazos', 'calendario', 'Prazos e compromissos', 'O que vence e quando, para nada acabar sem aviso.', null],
    [$S . '/acordos', 'maos', 'Acordos e convênios', 'Convênios, cooperações e protocolos, por instituição parceira.', null],
    [$S . '/creditos', 'moedas', 'Crédito suplementar', 'O que cada decreto acrescentou ao orçamento, por unidade e tipo de despesa.', null],
    [$S . '/tac', 'radar', 'Radar de TAC', 'Termos de ajustamento de conduta localizados no Diário, lidos e classificados.', null],
    [$S . '/pessoal', 'pessoas', 'Pessoal no Diário', 'Nomeações, exonerações e demais atos de pessoal, edição a edição.', null],
    [$S . '/ploa', 'moedas', 'PLOA', 'O que o projeto de lei orçamentária prevê para a SECTI e as unidades, a função Ciência e Tecnologia e o mínimo da FAPERJ.', null],
    [$S . '/historico', 'predio', 'Histórico desde 2019', 'Quem esteve à frente da pasta, as normas, as nomeações e o crédito suplementar, ano a ano.', null],
];
?>
<section class="abertura" aria-labelledby="titulo-secti">
  <span class="sobrelinha">Diário Oficial do RJ · SECTI e vinculadas</span>
  <h1 id="titulo-secti">Transparência da SECTI</h1>
  <p>
    Reúne o que a Secretaria de Ciência, Tecnologia e Inovação e as vinculadas
    (FAPERJ, UERJ, UENF, CECIERJ, FAETEC, FATEC e FUNCIERJ) publicaram no Diário Oficial.
  </p>
  <form class="busca-heroi" action="/busca" method="get" role="search">
    <input type="hidden" name="cti" value="1">
    <label for="q-secti"><?= $icone('lupa') ?><span class="oculto-visualmente">Buscar no que o sistema da SECTI publicou</span></label>
    <input type="search" id="q-secti" name="q" autocomplete="off"
           placeholder="Número do ato, assunto ou processo SEI, só no sistema da SECTI">
    <button type="submit" class="botao">Buscar<?= $icone('seta') ?></button>
  </form>
</section>

<div class="secao-titulo">
  <h2>Módulos</h2>
  <p>Cada módulo é a mesma consulta do portal, já recortada na SECTI e nas vinculadas.</p>
</div>
<ul class="atalhos">
<?php foreach ($modulos as [$href, $ic, $nome, $texto, $numero]): ?>
  <li><a class="quadro atalho" href="<?= e($href) ?>">
    <span class="atalho__icone"><?= $icone($ic) ?></span>
    <h3><?= e($nome) ?></h3>
    <p><?= e($texto) ?></p>
<?php if ($numero): ?>
    <p class="apoio"><?= e($numero) ?></p>
<?php endif; ?>
    <span class="atalho__ir">Abrir <span aria-hidden="true">→</span></span>
  </a></li>
<?php endforeach; ?>
</ul>

<?php
$conteudo = ob_get_clean();
$titulo = 'Transparência da SECTI';
$larga = true;
$descricao = 'O que a SECTI-RJ e as vinculadas publicaram no Diário Oficial: contratos, licitações, acordos, crédito suplementar, TAC e pessoal.';
require __DIR__ . '/layout.php';
