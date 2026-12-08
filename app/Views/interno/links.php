<?php
/**
 * ÁREA RESTRITA. Links do painel de monitoramento (/painel/): criar, listar, revogar e ver os acessos de cada um.
 * O link completo aparece UMA vez, logo depois de criado (vem da sessão e é apagado ao ser lido); o banco guarda só o hash.
 *
 * @var array $paineis
 * @var string $painel
 * @var string $csrf
 */
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/_falso-positivo.php';
$novo = $_SESSION['link_novo'] ?? null;
unset($_SESSION['link_novo']);
// O host do pedido, só se tiver cara de host (letras, dígitos, ponto, hífen e porta): é mostrado a quem está autenticado.
$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
$host = preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/D', $host) ? $host : 'doerj.rio';
$esquema = (!empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
// Com painel_url (ex.: https://lupalegal.rio), o link sai nesse endereço; sem ele, no host atual.
$base = rtrim(trim((string) config_valor('painel_url', '')), '/');
if ($base === '') { $base = $esquema . '://' . $host; }
$links = PainelAcesso::lista();
$ver = (int) ($_GET['acessos'] ?? 0);
$hora = static fn (?string $d): string => $d ? date('d/m/Y H:i', (int) strtotime($d)) : '—';
?>
<header class="cabeca"><h1>Links do painel</h1>
<?= fp_aviso((string) ($aviso ?? '')) ?>
  <p class="apoio">Cada link dá a UMA pessoa acesso ao <strong>LupaLegal.rio</strong> (<code>/painel/</code>) por 24, 48 ou 72 horas, ou por 30 dias (participantes do piloto: o link pode ser usado de novo até vencer, e a pessoa volta sem pedir outro). Quem tem o link vê tudo o que o portal sabe sobre as empresas, inclusive nome de sócio e CPF mascarado; pode marcar "em dúvida" e guardar a consulta à IA, mas não marca nem desfaz falso positivo. O link vale até expirar ou ser revogado; revogar vale na hora. O portal guarda só o hash: o link completo não pode ser recuperado depois.</p>
</header>
<?php if ($novo): ?>
<section class="quadro" aria-labelledby="ln-t"><h2 id="ln-t">Link criado para <?= e((string) $novo['nome']) ?></h2>
  <p class="aviso" role="note"><strong>Copie agora: ele não será mostrado de novo.</strong></p>
  <p class="campo"><label for="ln-url">Link de acesso</label>
    <input id="ln-url" type="text" readonly value="<?= e($base . '/painel/entrar/' . $novo['token']) ?>"></p>
  <p><button type="button" class="botao-copiar" data-copiar="<?= e($base . '/painel/entrar/' . $novo['token']) ?>" hidden>Copiar link</button></p>
</section>
<?php endif; ?>
<section class="quadro" aria-labelledby="lc-t"><h2 id="lc-t">Criar link</h2>
  <form method="post" action="/interno/?p=links">
    <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>"><input type="hidden" name="acao" value="criar_link">
    <p class="campo"><label for="lc-nome">Nome da pessoa</label><input id="lc-nome" type="text" name="nome" required maxlength="120"></p>
    <p class="campo"><label for="lc-inst">Instituição</label><input id="lc-inst" type="text" name="instituicao" required maxlength="160"></p>
    <p class="campo"><label for="lc-horas">Validade</label><select id="lc-horas" name="horas">
<?php foreach (PainelAcesso::HORAS as $h): ?><option value="<?= $h ?>"<?= $h === 48 ? ' selected' : '' ?>><?= e(PainelAcesso::rotuloHoras($h)) ?></option><?php endforeach; ?></select></p>
    <button type="submit" class="botao-leve">Criar link</button>
  </form>
</section>
<section aria-labelledby="ll-t"><h2 id="ll-t">Links <span class="apoio">(<?= count($links) ?>)</span></h2>
<?php if (!$links): ?>
  <p class="apoio">Nenhum link criado.</p>
<?php else: ?>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Links do painel, tabela com rolagem horizontal">
  <table class="tabela-atos"><caption class="oculto-visualmente">Links do painel, do mais novo ao mais antigo.</caption>
    <thead><tr><th scope="col">Pessoa</th><th scope="col">Criado</th><th scope="col">Expira</th><th scope="col">Situação</th><th scope="col">Acessos</th><th scope="col">Ações</th></tr></thead>
    <tbody>
<?php foreach ($links as $l): ?>
      <tr><td><strong><?= e((string) $l['nome']) ?></strong><br><span class="apoio"><?= e((string) $l['instituicao']) ?></span></td>
        <td><?= e($hora($l['criado'])) ?><br><span class="apoio">por <?= e((string) $l['criado_por']) ?></span></td>
        <td><?= e($hora($l['expira'])) ?></td>
        <td><span class="selo<?= $l['situacao'] === 'ativo' ? '' : ' selo--fraco' ?>"><?= e((string) $l['situacao']) ?></span><?php if ($l['revogado']): ?><br><span class="apoio"><?= e($hora($l['revogado'])) ?> por <?= e((string) $l['revogado_por']) ?></span><?php endif; ?></td>
        <td><?= (int) $l['paginas'] ?> página<?= (int) $l['paginas'] === 1 ? '' : 's' ?> vista<?= (int) $l['paginas'] === 1 ? '' : 's' ?><br><span class="apoio">primeiro: <?= e($hora($l['primeiro_acesso'])) ?><br>último: <?= e($hora($l['ultimo_acesso'])) ?></span>
          <br><a href="/interno/?p=links&amp;acessos=<?= (int) $l['id'] ?>#acessos">ver acessos</a></td>
        <td><?php if ($l['situacao'] === 'ativo'): ?>
          <form method="post" action="/interno/?p=links"><input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>"><input type="hidden" name="acao" value="revogar_link">
            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><button type="submit" class="botao-leve">Revogar</button></form>
<?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<?php if ($ver > 0): $acessos = PainelAcesso::acessos($ver); ?>
<section class="quadro" id="acessos" aria-labelledby="la-t"><h2 id="la-t">Acessos do link <?= $ver ?> <span class="apoio">(os 200 mais recentes)</span></h2>
<?php if (!$acessos): ?>
  <p class="apoio">Nenhum acesso registrado.</p>
<?php else: ?>
  <table class="tabela-atos"><caption class="oculto-visualmente">Páginas vistas com o link.</caption>
    <thead><tr><th scope="col">Quando</th><th scope="col">Página</th><th scope="col">IP (truncado)</th></tr></thead><tbody>
<?php foreach ($acessos as $a): ?>
      <tr><td><?= e($hora($a['quando'])) ?></td><td><?= e((string) $a['caminho']) ?></td><td><?= e((string) $a['ip']) ?></td></tr>
<?php endforeach; ?>
    </tbody></table>
<?php endif; ?>
</section>
<?php endif; ?>
<?php
$conteudo = ob_get_clean();
$titulo = 'Links do painel';
$larga = true;
require dirname(__DIR__) . '/layout.php';
