<?php
/**
 * ÁREA RESTRITA. Precisão medida de cada fator do score (RF-CGE-4): confirmados, rejeitados (falsos positivos) e inconclusivos pela
 * revisão humana, com n e intervalo de Wilson, por versão das regras. E o sorteio de amostra com semente fixa para a conferência.
 * Precisão é sobre fatores conferidos, não prova de irregularidade; nada aqui muda pontos nem fila. Sem dado pessoal.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();
$texto = static fn(string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? trim((string)$_GET[$k]) : '';
$pct = static fn(?float $v): string => $v === null ? '—' : number_format(round($v * 100), 0, ',', '.') . '%';
$faixa = static fn(?array $i): string => $i === null ? '—' : $pct($i[0]) . ' a ' . $pct($i[1]);
$linhas = Empresas::precisaoPorFator();

$f = ['alvo' => in_array($texto('alvo'), ['empresa', 'contrato'], true) ? $texto('alvo') : 'empresa', 'fator' => $texto('fator'),
    'n' => $texto('n') === '' ? 20 : max(1, min(50, (int)$texto('n'))), 'semente' => $texto('semente')];
$amostra = null;
$erro = '';
if ($f['fator'] !== '') {
    try {
        $amostra = Empresas::novaAmostra($f['alvo'], $f['fator'], $f['n'], $f['semente']);
    } catch (InvalidArgumentException $x) {
        $erro = $x->getMessage();
    }
}
$painelDe = ['empresa' => 'riscos', 'contrato' => 'contratos-risco'];
?>
<header class="cabeca"><h1>Precisão por fator</h1>
  <p class="apoio">Cada vez que alguém confere um fator nos documentos, o resultado entra aqui: <strong>confirmado</strong> (o fator se sustenta), <strong>falso positivo</strong> (rejeitado) ou <strong>inconclusivo</strong> (falta documento; <strong>não conta</strong> a favor nem contra a regra). Precisão = confirmados ÷ (confirmados + rejeitados), com o intervalo de confiança de Wilson a 95%. <strong>Uso interno.</strong></p>
  <p class="apoio">Esta é a precisão dos <strong>fatores conferidos</strong>, não prova de irregularidade de ninguém. <strong>A estimativa só vale para as conferências de amostra</strong> (sorteio abaixo): marcações avulsas são viesadas, porque só se marca o que chamou a atenção. Nada aqui muda pontos nem fila, e rever pesos exige precisão medida (RNF-CGE).</p>
</header>
<section aria-labelledby="pr-tabela"><h2 id="pr-tabela">Precisão por fator e por versão das regras</h2>
<?php if (!$linhas): ?>
  <p class="apoio">Nenhuma conferência registrada ainda. Sorteie uma amostra abaixo e confira os fatores nos <a href="/interno/?p=riscos">riscos das contratadas</a> ou nos <a href="/interno/?p=contratos-risco">riscos por contrato</a>.</p>
<?php else: ?>
  <div class="quadro tabela-rolante" tabindex="0" role="region" aria-label="Precisão por fator, tabela com rolagem horizontal">
  <table class="tabela-atos empresas-tabela"><caption class="oculto-visualmente">Precisão medida de cada fator, por versão das regras. As três últimas colunas usam só as conferências de amostra.</caption>
    <thead><tr><th scope="col">Alvo</th><th scope="col">Fator</th><th scope="col">Versão das regras</th><th scope="col">Confirmados</th><th scope="col">Rejeitados</th><th scope="col">Inconclusivos</th><th scope="col">n</th><th scope="col">Precisão</th><th scope="col">Intervalo (95%)</th><th scope="col">Amostra / avulsas</th><th scope="col">n só amostra</th><th scope="col">Precisão só amostra</th><th scope="col">Intervalo só amostra</th></tr></thead>
    <tbody>
<?php foreach ($linhas as $r): ?>
      <tr><td><?= $r['alvo'] === 'empresa' ? 'Empresa' : 'Contrato' ?></td><td><?= e($r['rotulo']) ?></td><td><?= e($r['versao']) ?></td>
        <td><?= (int)$r['confirmados'] ?></td><td><?= (int)$r['rejeitados'] ?></td><td><?= (int)$r['inconclusivos'] ?></td>
        <td><?= (int)$r['n'] ?><?= $r['n'] < 10 ? ' <span class="apoio">amostra pequena</span>' : '' ?></td><td><?= $pct($r['precisao']) ?></td><td><?= $faixa($r['intervalo']) ?></td>
        <td><?= (int)$r['de_amostra'] ?> / <?= (int)$r['avulsas'] ?></td>
        <td><?= (int)$r['amostra_n'] ?><?= $r['amostra_n'] < 10 ? ' <span class="apoio">amostra pequena</span>' : '' ?></td><td><?= $pct($r['amostra_precisao']) ?></td><td><?= $faixa($r['amostra_intervalo']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
<section aria-labelledby="pr-sorteio"><h2 id="pr-sorteio">Sortear amostra para conferir</h2>
  <p class="apoio">O sorteio ordena os casos em que o fator <strong>conta hoje</strong> por uma semente fixa, sem olhar a ordem da fila, e leva os primeiros. Quem já tem marcação ativa nesta versão das regras fica de fora. Com a mesma semente o sorteio se refaz igual, enquanto ninguém conferir nada.</p>
<?php if ($erro !== ''): ?><p class="aviso aviso--revogado" role="alert"><?= e($erro) ?></p><?php endif; ?>
  <form class="quadro quadro--filtros contratacoes-filtros" action="/interno/" method="get">
    <input type="hidden" name="p" value="precisao">
    <p class="campo"><label for="pr-alvo">Alvo</label><select id="pr-alvo" name="alvo"><option value="empresa">Empresa</option><option value="contrato"<?= $f['alvo'] === 'contrato' ? ' selected' : '' ?>>Contrato</option></select></p>
    <p class="campo"><label for="pr-fator">Fator (do alvo escolhido)</label><select id="pr-fator" name="fator"><option value="">Escolha</option>
      <optgroup label="Empresa">
<?php foreach (Empresas::PESOS as $k => [$pts, $nome]): ?><option value="<?= e($k) ?>"<?= $f['alvo'] === 'empresa' && $f['fator'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option><?php endforeach; ?>
      </optgroup><optgroup label="Contrato">
<?php foreach (Empresas::PESOS_CONTRATO as $k => [$pts, $nome]): ?><option value="<?= e($k) ?>"<?= $f['alvo'] === 'contrato' && $f['fator'] === $k ? ' selected' : '' ?>><?= e($nome) ?></option><?php endforeach; ?>
      </optgroup></select></p>
    <p class="campo"><label for="pr-n">Quantos (de 1 a 50)</label><input id="pr-n" type="number" name="n" min="1" max="50" value="<?= (int)$f['n'] ?>"></p>
    <p class="campo"><label for="pr-semente">Semente (opcional; 1 a 20 letras minúsculas e números)</label><input id="pr-semente" type="text" name="semente" maxlength="20" pattern="[a-z0-9]{1,20}" value="<?= e($f['semente']) ?>"></p>
    <div class="contratacoes-acoes"><button type="submit" class="botao-leve">Sortear</button> <a href="/interno/?p=precisao">Limpar</a></div>
  </form>
<?php if ($amostra !== null): ?>
  <div class="quadro">
    <p>Amostra <strong><?= e($amostra['id']) ?></strong>: <?= count($amostra['itens']) ?> de <?= (int)$amostra['populacao'] ?> casos a conferir. Semente usada: <strong><?= e($amostra['semente']) ?></strong>. <span class="apoio">Refaça o mesmo sorteio com esta semente.</span></p>
<?php if (!$amostra['itens']): ?>
    <p class="apoio">Nenhum caso a conferir com este fator.</p>
<?php else: ?>
    <ol>
<?php foreach ($amostra['itens'] as $i):
    $url = '/interno/?' . http_build_query(['p' => $painelDe[$f['alvo']], 'recorte' => $f['alvo'] === 'empresa' ? 'governo' : null, 'fator' => $f['fator'], 'q' => $i['q'], 'amostra' => $amostra['id']]); ?>
      <li><a href="<?= e($url) ?>"><?= e($i['rotulo']) ?></a></li>
<?php endforeach; ?>
    </ol>
    <p class="apoio">O link abre o caso no painel; as marcações feitas a partir dele levam o identificador da amostra.</p>
<?php endif; ?>
  </div>
<?php endif; ?>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Precisão por fator';
$larga = true;
require dirname(__DIR__) . '/layout.php';
