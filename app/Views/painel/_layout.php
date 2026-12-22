<?php
/**
 * Esqueleto do painel de monitoramento por link (tema "sala de controle", só aqui). Carrega só painel.css e copiar.js.
 * Nada de style="" (a CSP bloqueia); valor variável vai por classe.
 *
 * @var string $conteudo  já escapado pela view que chamou
 * @var string $titulo
 * @var array|null $acesso  a linha de painel_acesso; null só na página de erro
 * @var string $caminho
 */
declare(strict_types=1);

require_once __DIR__ . '/_pecas.php';

$caminho ??= '';
$claro = ($_COOKIE['painel_tema'] ?? '') === 'claro';   // só o valor exato; qualquer outro é o tema escuro (padrão)
$ativo = static fn (string $r): string => ($r === '/painel' ? $caminho === '/painel' : str_starts_with($caminho, $r)) ? ' aria-current="page"' : '';
$validade = !empty($acesso['expira']) ? date('d/m/Y H:i', (int) strtotime((string) $acesso['expira'])) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR"<?= $claro ? ' data-tema="claro"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title><?= e($titulo) ?> · LupaLegal.rio</title>
<link rel="icon" href="<?= e(ativo('/assets/painel/lupa.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(ativo('/assets/css/astryx-base.css')) ?>">
<link rel="stylesheet" href="<?= e(ativo('/assets/css/painel.css')) ?>">
<link rel="stylesheet" href="<?= e(ativo('/assets/css/tabela-cartoes.css')) ?>">
</head>
<body>
<a class="pular" href="#conteudo">Ir para o conteúdo</a>
<header class="cab">
<?php if ($acesso): ?>
  <?php
  // Quatro grupos, na ordem do trabalho: pesquisar, acompanhar, explorar e entender.
  // Todos os destinos existentes permanecem. O padrão de ativo é prefixo, menos a Visão geral,
  // que é exata: /painel/empresa/... acende Empresas, /painel/contrato acende Contratos.
  $grupos = [
      'Pesquisar' => [
          ['/painel/', 'Visão geral', '/painel'],
          ['/painel/empresas', 'Empresas', '/painel/empresa'],
          ['/painel/contratos', 'Contratos', '/painel/contrato'],
          ['/painel/alerj-contratos', 'Contratos da ALERJ', '/painel/alerj-contratos'],
          ['/painel/alerj-licitacoes', 'Licitações da ALERJ', '/painel/alerj-licitacoes'],
          ['/painel/sancionados', 'Sanções', '/painel/sancionados'],
          ['/painel/orgaos', 'Órgãos', '/painel/orgao'],
          ['/painel/mapa', 'Mapa', '/painel/mapa'],
      ],
      'Acompanhar' => [
          ['/painel/prazos', 'Prazos críticos', '/painel/prazos'],
          ['/painel/pncp', 'PNCP', '/painel/pncp'],
          ['/painel/boletim', 'Boletim SIGA', '/painel/boletim'],
          ['/painel/fluxos', 'Fluxos', '/painel/fluxos'],
          ['/painel/inexigibilidade-em-serie', 'Alertas de contratação', '/painel/inexigibilidade-em-serie'],
      ],
      'Explorar' => [
          ['/painel/beneficios', 'Benefícios fiscais', '/painel/beneficios'],
          ['/painel/emendas', 'Emendas', '/painel/emendas'],
          ['/painel/tomada-de-contas', 'Tomada de contas', '/painel/tomada-de-contas'],
          ['/painel/relatorios', 'Relatórios', '/painel/relatorios'],
          ['/painel/dossies', 'Dossiês', '/painel/dossies'],
      ],
      'Entender' => [
          ['/painel/como-funciona', 'Como funciona', '/painel/como-funciona'],
          ['/painel/manual', 'Manual', '/painel/manual'],
          ['/painel/auditoria', 'Auditoria', '/painel/auditoria'],
      ],
  ];
  $renderGrupos = static function (array $grupos, string $sufixo) use ($ativo): void {
      $i = 0;
      foreach ($grupos as $nome => $itens) {
          $id = 'cab-grupo-' . $sufixo . '-' . $i++;
          ?>
          <div class="cab__grupo<?= $nome === 'Entender' ? ' cab__grupo--ajuda' : '' ?>">
            <p class="cab__grupo-nome" id="<?= e($id) ?>"><?= e($nome) ?></p>
            <ul aria-labelledby="<?= e($id) ?>">
              <?php foreach ($itens as [$href, $rotulo, $padrao]): ?>
                <li data-icone="<?= e(basename($href)) ?>"><a href="<?= e($href) ?>"<?= $ativo($padrao) ?>><?= e($rotulo) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php
      }
  };
  ?>
  <div class="cab__topo">
    <a class="cab__marca" href="/painel/">
      <?php require __DIR__ . '/_marca.php'; ?>
    </a>
    <details class="cab__menu">
      <summary>Menu</summary>
      <nav aria-label="Painel">
        <?php $renderGrupos($grupos, 'm'); ?>
      </nav>
    </details>
    <p class="cab__acesso"><span class="cab__credencial"><strong>Acesso de <?= e((string) $acesso['nome']) ?> (<?= e((string) $acesso['instituicao']) ?>)</strong> <span>válido até <time datetime="<?= e((string) $acesso['expira']) ?>"><?= e($validade) ?></time></span></span>
    <a class="cab__tema" href="/painel/tema?<?= e(http_build_query(['para' => $claro ? 'escuro' : 'claro', 'volta' => pn_volta()])) ?>"><?= $claro ? 'Usar tema escuro' : 'Usar tema claro' ?></a></p>
  </div>
<?php else: ?>
  <div class="cab__topo"><span class="cab__marca">
    <?php require __DIR__ . '/_marca.php'; ?>
  </span></div>
<?php endif; ?>
  <p class="cab__aviso">Pesquisa e verificação documental. Indícios não provam irregularidade. Dados pessoais protegidos pela LGPD: uso restrito à fiscalização.</p>
<?php if ($acesso): ?>
  <div class="cab__linha">
    <nav class="cab__nav" aria-label="Painel">
      <?php $renderGrupos($grupos, 'd'); ?>
    </nav>
  </div>
<?php endif; ?>
</header>
<main id="conteudo" class="miolo">
<?= $conteudo ?>
</main>
<footer class="rodape-painel">
  <div class="miolo">
    <p>LupaLegal.rio · site independente, não oficial. Não é canal do Governo do Estado do Rio de Janeiro nem da Imprensa Oficial. Informação pública organizada para pesquisa e verificação; indícios não provam irregularidade, e a consulta não substitui a publicação oficial.</p>
<?php if ($acesso): ?>
    <p><a href="/painel/manual">Manual do painel</a> · <a href="/painel/como-funciona">Como funciona</a></p>
<?php endif; ?>
  </div>
</footer>
<script src="<?= e(ativo('/assets/js/copiar.js')) ?>" defer></script>
<?php foreach ($scripts ?? [] as $js): ?>
<script src="<?= e(ativo($js)) ?>" defer></script>
<?php endforeach; ?>
<script src="<?= e(ativo('/assets/js/tabela-cartoes.js')) ?>" defer></script>
</body>
</html>
