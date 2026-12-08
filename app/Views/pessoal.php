<?php
/**
 * Pessoal no Diário (/pessoal): para quem cuida do RH abrir de manhã e ver se a
 * edição trouxe matéria de pessoal da SECTI ou das vinculadas.
 *
 * @var string|null $data  a edição pedida, já validada pelo roteador; sem pedido, a mais recente
 */
declare(strict_types=1);
ob_start();

$ultima = Acervo::ultimaEdicao();
$dia = $data ? Acervo::pessoalDoDia($data) : ['grupos' => [], 'total' => 0, 'citam' => []];
$edicoes = $data ? Acervo::pessoalPorEdicao($data) : [];
$tem_edicao = isset($edicoes[$data]);
$hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
$semana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$dia_da_semana = static fn (string $iso): string => $semana[(int) (new DateTimeImmutable($iso))->format('w')];
$materias = static fn (int $n): string => $n === 1 ? '1 matéria' : $n . ' matérias';
$nome_ent = static fn (string $k): string => Acervo::ENTIDADES[$k] ?? strtoupper($k);
$nome_do = static fn (array $a): string => $a['tipo'] && $a['numero'] ? $a['tipo'] . ' nº ' . $a['numero']
    : (rotulo_legivel($a['rotulo']) ?: 'Matéria de ' . data_br($a['data_pub']));
$busca = static fn (array $f): string => '/busca?' . http_build_query($f);
$trinta_dias = $data ? (new DateTimeImmutable($data))->modify('-30 days')->format('Y-m-d') : '';

$cartao = static function (array $a, ?string $ent = null) use ($nome_do): void {
    $cargos = array_map(static fn (string $e): string => in_array($e, Acervo::SUBSECRETARIAS, true) ? 'secti' : $e,
        array_filter(explode(',', (string) ($a['cargos'] ?? ''))));
    ?>
    <li class="cartao-ato">
      <div class="cartao-ato__topo">
        <a class="cartao-ato__nome" href="/ato/<?= e(rawurlencode($a['id'])) ?>"><?= e($nome_do($a)) ?></a>
<?php if ($ent !== null && in_array($ent, $cargos, true)): ?>
        <span class="selo selo--cti" title="A leitura de pessoal achou nesta matéria a nomeação ou a exoneração de um cargo desta entidade">Nomeação ou exoneração</span>
<?php endif; ?>
      </div>
      <p class="cartao-ato__meta">
        <span><?= e(orgao_curto($a['unidade'] ?: $a['orgao'])) ?></span>
        <span><?= $a['pagina'] ? 'página ' . e($a['pagina']) : '' ?></span>
      </p>
      <p class="cartao-ato__ementa"><?= e($a['ementa'] ? (string) $a['ementa'] : resumo($a['inicio'] ?? '', 400)) ?></p>
<?php if (!empty($a['processo'])): ?>
      <p class="processo">Processo: <?= e($a['processo']) ?></p>
<?php endif; ?>
    </li>
<?php
};
?>
<header class="cabeca">
  <h1>Pessoal no Diário</h1>
  <p class="apoio">
    O que cada edição do Diário Oficial trouxe de pessoal da SECTI e das vinculadas: nomeação,
    exoneração, cessão, licença, aposentadoria, averbação e o resto que a classificação automática
    marca como pessoal. Entra também a matéria de outro órgão, como a lista do Governador, que nomeia
    ou exonera alguém num cargo do sistema.
  </p>
</header>

<?php if ($edicoes): ?>
<nav class="pessoal-edicoes" aria-label="Edições recentes do Diário">
  <ol>
<?php foreach ($edicoes as $d => $q): ?>
    <li><a href="<?= Acervo::SECAO_SECTI ?>/pessoal?data=<?= e($d) ?>"<?= $d === $data ? ' aria-current="page"' : '' ?>>
      <span class="pessoal-edicoes__dia"><?= e(mb_substr($dia_da_semana($d), 0, 3)) ?></span>
      <strong><?= e(substr(data_br($d), 0, 5)) ?></strong>
      <span class="pessoal-edicoes__n<?= $q ? '' : ' pessoal-edicoes__n--zero' ?>"><?= $q ?><span class="oculto-visualmente"> <?= $q === 1 ? 'matéria' : 'matérias' ?></span></span>
    </a></li>
<?php endforeach; ?>
  </ol>
  <form class="pessoal-data" action="<?= Acervo::SECAO_SECTI ?>/pessoal" method="get">
    <label for="pessoal-data">Outra data</label>
    <input id="pessoal-data" type="date" name="data" value="<?= e($data) ?>"<?= $ultima ? ' max="' . e($ultima) . '"' : '' ?> required>
    <button class="botao-leve" type="submit">Ver</button>
<?php if ($data !== $ultima): ?>
    <a class="botao-leve" href="<?= Acervo::SECAO_SECTI ?>/pessoal">Mais recente</a>
<?php endif; ?>
  </form>
</nav>
<?php endif; ?>

<?php if ($data && $data === $ultima && $ultima < $hoje->format('Y-m-d') && (int) $hoje->format('N') <= 5): ?>
<p class="ressalva prosa">
  O Diário de hoje ainda não entrou: a carga roda nos dias úteis, por volta das 9h15. Abaixo está
  a edição mais recente, de <?= e(data_br($ultima)) ?>.
</p>
<?php endif; ?>

<?php if (!$data): ?>
<div class="vazio"><p class="vazio__titulo">Nenhuma edição do Diário foi carregada ainda.</p></div>
<?php elseif (!$tem_edicao): ?>
<div class="vazio">
  <p class="vazio__titulo">Não há Diário carregado de <?= e(data_br($data)) ?>, <?= e($dia_da_semana($data)) ?>.</p>
  <p class="vazio__dica">Sábado, domingo e feriado não têm edição. Escolha um dia na lista acima.</p>
</div>
<?php else: ?>
<h2 class="pessoal-titulo">Diário de <?= e($dia_da_semana($data)) ?>, <?= e(data_br($data)) ?>:
  <?= $dia['total'] ? e($materias($dia['total'])) : 'nenhuma matéria' ?> de pessoal do sistema</h2>

<?php if (!$dia['total']): ?>
<div class="vazio">
  <p class="vazio__titulo">A SECTI e as vinculadas não publicaram matéria de pessoal nesta edição.</p>
  <p class="vazio__dica">
    A classificação é automática e pode deixar passar alguma. Para conferir, veja
    <a href="<?= e($busca(['cti' => '1', 'de' => $data, 'ate' => $data])) ?>">tudo o que o sistema publicou no dia</a>.
  </p>
</div>
<?php else: ?>
<p class="etiquetas" aria-label="Ir para a entidade">
<?php foreach ($dia['grupos'] as $ent => $itens): ?>
  <a class="etiqueta" href="#pessoal-<?= e($ent) ?>"><?= e($nome_ent($ent)) ?> · <?= count($itens) ?></a>
<?php endforeach; ?>
</p>

<?php foreach ($dia['grupos'] as $ent => $itens): ?>
<section class="quadro pessoal-grupo" id="pessoal-<?= e($ent) ?>" aria-labelledby="pessoal-<?= e($ent) ?>-titulo">
  <h3 id="pessoal-<?= e($ent) ?>-titulo"><?= e($nome_ent($ent)) ?> <span class="apoio"><?= e($materias(count($itens))) ?></span></h3>
  <ol class="pessoal-lista">
<?php foreach ($itens as $a) { $cartao($a, $ent); } ?>
  </ol>
<?php if (isset(Acervo::ENTIDADES[$ent])): ?>
  <p class="apoio pessoal-mais"><a href="<?= e($busca(['natureza' => 'pessoal', 'entidade' => $ent, 'de' => $trinta_dias, 'ate' => $data])) ?>">Os 30 dias até esta edição<span class="oculto-visualmente">, <?= e($nome_ent($ent)) ?></span>, na busca <span aria-hidden="true">›</span></a></p>
<?php endif; ?>
</section>
<?php endforeach; ?>
<?php endif; ?>

<?php if ($dia['citam']): ?>
<section class="quadro pessoal-grupo" aria-labelledby="pessoal-citam-titulo">
  <h3 id="pessoal-citam-titulo">Outros órgãos que citam a SECTI <span class="apoio"><?= e($materias(count($dia['citam']))) ?></span></h3>
  <p class="apoio">
    Matérias de pessoal publicadas por órgão de fora do sistema que trazem o nome da SECTI. Pode ser
    a cessão de um servidor para a pasta, publicada por quem cede, ou só uma menção.
  </p>
  <ol class="pessoal-lista">
<?php foreach ($dia['citam'] as $a) { $cartao($a); } ?>
  </ol>
</section>
<?php endif; ?>
<?php endif; ?>

<details class="ressalva prosa pessoal-metodo">
  <summary>Como esta lista é montada</summary>
  <ul>
    <li><strong>"Pessoal" é classificação automática</strong>, feita por vocabulário (nomear, exonerar,
      aposentadoria, licença-prêmio, matrícula funcional, lotação...). Ela erra para os dois lados: pode trazer
      um ato que não é de RH e deixar passar um ato de RH escrito com outras palavras. Extratos de contrato,
      termo e ata ficam de fora: entravam pela nomeação do gestor e pela matrícula dos fiscais.</li>
    <li>A SECTI inclui as subsecretarias. Uma matéria aparece em cada entidade de que trata; o número de cada
      edição, na lista do alto, conta a matéria uma vez só.</li>
    <li>O selo <em>Nomeação ou exoneração</em> sai da leitura automática de pessoal, que acha o cargo nomeado
      ou exonerado e a entidade dele.</li>
    <li>O texto é o mesmo da busca do portal, com o ID funcional mascarado. Para uso que exija a publicação
      oficial, abra a matéria e siga para o Diário.</li>
  </ul>
</details>

<?php
$conteudo = ob_get_clean();
$titulo = 'Pessoal no Diário';
$descricao = 'Nomeações, exonerações, cessões, licenças e demais matérias de pessoal da SECTI-RJ e das vinculadas em cada edição do Diário Oficial.';
require __DIR__ . '/layout.php';
