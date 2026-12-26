<?php
/**
 * O cartão de evidência de uma empresa, com tudo o que o portal sabe (público e da área interna: sócios com CPF mascarado,
 * detalhe dos vínculos, servidores com nome igual). Só com sessão válida do painel; nada disto é público.
 *
 * @var array $acesso
 * @var string $csrf
 * @var string $chave  8 dígitos (raiz) ou 14 (CNPJ)
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_callouts.php';
require_once __DIR__ . '/_grafo.php';
require_once __DIR__ . '/_preco_medicamento.php';
require_once __DIR__ . '/_caminhos.php';
require_once dirname(__DIR__, 2) . '/GrafoExport.php';
$raiz = substr($chave, 0, 8);
$risco = null;
$calculado = Empresas::riscosEmCache()['calculado'] ?? null;
foreach (Empresas::riscosEmCache()['itens'] as $i) {
    if ((string) $i['raiz'] === $raiz) { $risco = $i; break; }
}
$cnpj = strlen($chave) === 14 ? $chave : ($risco['cnpj'] ?? (Empresas::empresasPorRaiz([$raiz])[$raiz]['cnpj'] ?? null));
$ficha = $cnpj ? Empresas::ficha((string) $cnpj, new DateTimeImmutable('today')) : null;
require_once dirname(__DIR__, 2) . '/BeneficiosFiscais.php';
$beneficios = BeneficiosFiscais::daEmpresa($raiz);
// Empresa que só consta no SIGA e não pontua em nenhum fator: nem a ficha do Diário nem a fila a conhecem. O CPF (11 dígitos) nunca entra.
$siga = !$ficha && !$risco ? (Banco::todos('SELECT MIN(fornecedor) AS nome, MIN(cnpj) AS cnpj FROM siga_contrato WHERE cnpj LIKE ? AND CHAR_LENGTH(cnpj) = 14', [$raiz . '%'])[0] ?? null) : null;
$soBeneficio = !$ficha && !$risco && empty($siga['nome']) && ($beneficios['sefaz'] || $beneficios['cppde']);
$emendas = Emendas::porRaiz($raiz);   // emendas impositivas da ALERJ: contexto, fora do score
// Entidade que só aparece nas emendas (a lista /painel/emendas liga a esta ficha): abre, sem contrato, licitação ou sanção lida.
$soEmenda = !$ficha && !$risco && empty($siga['nome']) && !$soBeneficio && $emendas;
$alerjContratos = AlerjContratos::porRaiz($raiz);   // contratos em vigor da ALERJ: contexto, fora do score
// Empresa que só aparece nos contratos da ALERJ (a lista /painel/alerj-contratos liga a esta ficha): abre, sem contrato do Executivo, licitação ou sanção lida.
$soAlerj = !$ficha && !$risco && empty($siga['nome']) && !$soBeneficio && !$soEmenda && $alerjContratos;
if (!$ficha && !$risco && empty($siga['nome']) && !$soBeneficio && !$soEmenda && !$soAlerj) {
    http_response_code(404);
    $mensagem = 'Esta empresa não aparece nos contratos e licitações do acervo (Diário a partir de 2019 e Portal de Compras, o SIGA, a partir de 2011) nem nas bases de benefícios fiscais e incentivos carregadas. Isso não quer dizer que ela nunca tenha contratado ou recebido benefício: confira o CNPJ ou busque pelo nome em Empresas.';
    require __DIR__ . '/erro.php';
    return;
}
$cnpj ??= $beneficios['sefaz'][0]['cnpj'] ?? $beneficios['cppde'][0]['cnpj'] ?? $siga['cnpj'] ?? $emendas[0]['cnpj'] ?? $alerjContratos[0]['cnpj'] ?? null;
$soSiga = !$soBeneficio && !$soEmenda && !$soAlerj && (($risco['origem'] ?? '') === 'siga' || !$ficha);
ob_start();
$nome = (string) ($ficha['nome'] ?? $risco['nome'] ?? $siga['nome'] ?? $beneficios['sefaz'][0]['nome']
    ?? $beneficios['cppde'][0]['empresa'] ?? $emendas[0]['beneficiario'] ?? $alerjContratos[0]['contratado'] ?? 'Empresa sem nome');
// Empresa só no SIGA não tem ficha do Diário, mas tem cadastro na Receita: sem isto o bloco da triagem dizia "sem cadastro" enquanto o
// fator recém-aberta citava a abertura (bateria 2, 28/11/2026).
$cad = $ficha['cadastro'] ?? Banco::um('SELECT * FROM empresa_receita WHERE raiz = ?', [$raiz]);
$socios = Banco::todos('SELECT nome, cpf_mascarado, qualificacao, entrada FROM empresa_socio WHERE raiz = ? ORDER BY nome', [$raiz]);
$vinculos = [];
$todosVinc = Interno::emCache('painel-vinculos-' . substr(sha1(Banco::valor('SELECT COUNT(*) FROM empresa_vinculo') . '-' . Banco::valor('SELECT COUNT(*) FROM empresa_socio')), 0, 10), static function (): array {
    $saida = [];
    foreach (Empresas::vinculosInterno(['recorte' => 'governo'])['todos'] as $v) {
        $saida[] = ['a' => [(string) $v['a']['raiz'], (string) $v['a']['nome']], 'b' => [(string) $v['b']['raiz'], (string) $v['b']['nome']],
            'tipos' => $v['tipos'], 'dono' => $v['dono'], 'comuns' => $v['comuns'], 'detalhes' => array_column($v['detalhes'], 'detalhe'),
            'sucessao' => $v['sucessao']['motivos'] ?? null];
    }
    return $saida;
});
foreach ($todosVinc as $v) {
    if ($v['a'][0] === $raiz) { $vinculos[] = $v + ['outra' => $v['b']]; }
    elseif ($v['b'][0] === $raiz) { $vinculos[] = $v + ['outra' => $v['a']]; }
}
usort($vinculos, static fn ($x, $y) => [$y['dono'], count($y['comuns'])] <=> [$x['dono'], count($x['comuns'])]);
$servidores = [];
foreach (['servidor_mesmo', 'servidor', 'ex_servidor'] as $k) {
    if (isset($risco['fatores'][$k])) { $servidores[] = [Empresas::PESOS[$k][1], $risco['fatores'][$k]]; }
}
$sancoes = $ficha['sancoes'] ?? Empresas::sancoesDe($raiz);
$tcerj = $ficha['tcerj'] ?? Empresas::votosTcerj($raiz);   // votos do TCE-RJ que citam o CNPJ: contexto, fora do score
if (!$tcerj['consulta']) { $tcerj['progresso'] = Empresas::progressoTcerj(); }   // [pesquisadas, universo], para explicar o "ainda não pesquisado"
$orgao = pn_orgao_citado();   // ?orgao=SIGLA: o órgão da denúncia; vem primeiro nos contratos e marca a sigla no bloco da triagem
$orgaosGrafo = array_count_values(array_column($ficha['contratos'] ?? [], 'entidade'));
$dc = Empresas::doacoes($raiz, true, $cad['natureza'] ?? null, $ficha['contratos'] ?? [], $nome);
$indDoacao = $dc['indicios'] ?? [];
$tomadas = TomadasContas::daEmpresa($raiz);

// Grafo em texto para outros programas: JSON ou GraphML. Exige a mesma sessão da ficha; não inclui CPF.
$grafoTipo = strtolower((string) ($_GET['grafo'] ?? ''));
if (in_array($grafoTipo, ['json', 'graphml'], true)) {
    $modelo = GrafoExport::modelo(
        ['raiz' => $raiz, 'nome' => $nome, 'nivel' => $risco['nivel'] ?? null, 'cnpj' => $cnpj],
        $socios, $vinculos, $sancoes, $orgaosGrafo, $indDoacao, $tomadas, $beneficios['grafo']
    );
    ob_end_clean();
    header('Cache-Control: no-store');
    $arquivo = 'grafo-' . preg_replace('/\D/', '', $raiz);
    if ($grafoTipo === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $arquivo . '.json"');
        echo GrafoExport::json($modelo);
    } else {
        header('Content-Type: application/graphml+xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $arquivo . '.graphml"');
        echo GrafoExport::graphml($modelo);
    }
    return;
}

$modoResumo = ($_GET['resumo'] ?? '') === '1';
$completa = ($_GET['completa'] ?? '') === '1';   // ficha sem recolher nada: é a versão que se imprime
$orgaosResumo = pn_orgaos_resumo($ficha, $raiz);
$sigaContratos = Banco::todos('SELECT codigo, unidade, status, data_contratacao, valor_total, processo FROM siga_contrato WHERE cnpj LIKE ? AND CHAR_LENGTH(cnpj) = 14 ORDER BY data_contratacao DESC LIMIT 100', [$raiz . '%']);
$nCitado = array_sum(array_map(static fn ($o) => pn_orgao_casa((string) $o['sigla'], $orgao) ? $o['n'] : 0, $orgaosResumo));
$valorSiga = $risco['valor'] ?? null; $nSiga = (int) ($risco['contratos_siga'] ?? 0);
if (!$risco || $valorSiga === null) {   // fora da fila (ou fila sem o total): soma dos contratos do SIGA com CNPJ de 14 dígitos
    $vs = Banco::todos('SELECT SUM(valor_total) AS v, COUNT(*) AS n FROM siga_contrato WHERE cnpj LIKE ? AND CHAR_LENGTH(cnpj) = 14', [$raiz . '%'])[0] ?? [];
    $valorSiga = isset($vs['v']) ? (float) $vs['v'] : null; $nSiga = (int) ($vs['n'] ?? 0);
}
$caso = null;   // leitura do caso (etapa 07): também alimenta a linha "Indícios" do bloco da triagem
try { $caso = Leitura::caso($raiz); } catch (Throwable $e) { error_log((string) $e); }
$triagem = ['cad' => $cad, 'sancoes' => $sancoes, 'tcerj' => $tcerj, 'orgaos' => $orgaosResumo, 'orgao' => $orgao, 'chave' => $chave, 'valor' => $valorSiga, 'n_siga' => $nSiga,
    'n_fatores' => count($risco['fatores'] ?? []), 'n_vinc' => count($vinculos), 'leitura' => $caso ? ['grau' => $caso['grau'], 'familias' => $caso['familias']] : null, 'links' => !$modoResumo];
$contratosDiario = $ficha['contratos'] ?? [];
if ($orgao !== '') {   // os do órgão citado primeiro (usort é estável: os demais ficam na ordem de antes); nada some da lista
    usort($contratosDiario, static fn ($a, $b) => pn_orgao_casa(pn_sigla_diario((string) $b['entidade']), $orgao) <=> pn_orgao_casa(pn_sigla_diario((string) $a['entidade']), $orgao));
    usort($sigaContratos, static fn ($a, $b) => pn_orgao_casa(pn_sigla_siga($b['unidade']), $orgao) <=> pn_orgao_casa(pn_sigla_siga($a['unidade']), $orgao));
}
if ($modoResumo) {
    $fontes = Empresas::riscosEmCache()['fontes'] ?? [];
    $consulta = 'Consultado por ' . $acesso['nome'] . ' (' . $acesso['instituicao'] . ') em ' . date('d/m/Y H:i') . '. Bases: Receita ' . ($fontes['Receita'] ?? '—')
        . ', SIGA de ' . data_br($fontes['SIGA'] ?? null) . ', Diário até ' . data_br($fontes['Diário'] ?? null) . '.';
    // Contratos do resumo: os do órgão citado (se houver) ou os 10 mais recentes, Diário e SIGA juntos, só com número, órgão, processo, valor e vigência.
    $lin = [];
    foreach ($contratosDiario as $c) {
        $sg = pn_sigla_diario((string) $c['entidade']);
        $lin[] = ['data' => (string) ($c['ultimo']['data_pub'] ?? ''), 'cit' => pn_orgao_casa($sg, $orgao), 'rot' => ($c['tipo'] === 'ata' ? 'Ata ' : 'Contrato ') . ($c['numero'] ?: 'sem número'), 'org' => $sg,
            'proc' => (string) ($c['processo'] ?: '—'), 'valor' => (string) (($c['ultimo']['valor'] ?? '') ?: 'valor não lido'),
            'vig' => ($c['fim'] ? 'fim ' . data_br($c['fim']) : (Contratacoes::SITUACOES[$c['situacao']] ?? (string) $c['situacao']))];
    }
    foreach ($sigaContratos as $c) {
        $sg = pn_sigla_siga($c['unidade']);
        $lin[] = ['data' => (string) $c['data_contratacao'], 'cit' => pn_orgao_casa($sg, $orgao), 'rot' => 'Contrato SIGA ' . $c['codigo'], 'org' => $sg ?: 'unidade não informada',
            'proc' => (string) ($c['processo'] ?: '—'), 'valor' => $c['valor_total'] !== null ? 'R$ ' . number_format((float) $c['valor_total'], 2, ',', '.') : 'valor não informado',
            'vig' => 'contratado em ' . data_br($c['data_contratacao']) . ($c['status'] ? ', ' . $c['status'] : '')];
    }
    usort($lin, static fn ($a, $b) => strcmp($b['data'], $a['data']));
    $escolhidos = $orgao !== '' ? array_values(array_filter($lin, static fn ($l) => $l['cit'])) : $lin;
    $mostrados = array_slice($escolhidos, 0, 10);
    $resto = count($escolhidos) - count($mostrados);
    $tituloLin = $orgao !== '' ? 'Contratos com ' . $orgao . ' (' . count($escolhidos) . ')' : 'Contratos mais recentes (' . count($mostrados) . ' de ' . count($lin) . ')';
    // O texto copiado vai para ofício e planilha, que não levam nome de pessoa física: só a instituição de quem consultou.
    $consultaTxt = 'Consultado pelo painel (' . $acesso['instituicao'] . ') em ' . date('d/m/Y H:i') . substr($consulta, (int) strpos($consulta, '. Bases:'));
    $txt = ['RESUMO DE TRIAGEM', $nome . ' - CNPJ ' . ($cnpj ? Empresas::cnpjFormatado((string) $cnpj) : 'raiz ' . $raiz), $consultaTxt, ''];
    foreach (pn_triagem_linhas($triagem) as [$rot, $plano]) { $txt[] = $rot . ': ' . $plano; }
    if ($orgao !== '') { $txt[] = pn_triagem_citado($triagem, $nCitado); }
    // RF-NAR-4: quais fatores motivaram a triagem, com o detalhe sem nome de pessoa física nem CPF (o resumo é copiado e impresso).
    $pesosEmp = Empresas::REVISAO_FATORES['empresa'];
    $porque = $risco ? pn_sem_pessoas(array_map('strval', $risco['fatores']), $raiz) : [];
    $respostas = $risco ? Empresas::perguntasDe($risco['fatores'], 'empresa') : [];
    if ($risco) {
        array_push($txt, '', 'Por que esta empresa está na fila (' . count($porque) . ($porque ? '):' : '): nenhum fator ativo'));
        foreach ($porque as $k => $det) { $txt[] = '- ' . $pesosEmp[$k][1] . ' (fonte: ' . $pesosEmp[$k][2] . '): ' . $det; }
        $txt[] = 'As três perguntas:';
        foreach (Empresas::PERGUNTAS_TEXTO['empresa'] as $letra => $pergunta) {
            $txt[] = '- ' . $letra . '. ' . $pergunta . ' ' . ($respostas[$letra] ? implode('; ', array_map(static fn ($k) => $pesosEmp[$k][1], $respostas[$letra])) : pn_sem_sinal());
        }
        $txt[] = '- Preço: ' . Empresas::PERGUNTA_PRECO . ' ' . Empresas::RESPOSTA_PRECO;
    }
    $txt[] = '';
    $txt[] = 'Sanções (' . count($sancoes) . ')' . ($sancoes ? ':' : ': nenhuma registrada');
    foreach ($sancoes as $s) {
        $txt[] = '- ' . $s['tipo'] . ($s['vigente'] ? ' (vigente)' : ' (' . $s['status'] . ')') . ' | ' . ($s['fonte'] ?? 'Estado (SIGA)') . ' | ' . $s['orgao'] . ' | ' . pn_intervalo_sancao($s['inicio'], $s['fim']);
    }
    $txt[] = '';
    $txt[] = $tituloLin . ($mostrados ? ':' : ': nenhum');
    foreach ($mostrados as $l) { $txt[] = '- ' . $l['rot'] . ' | ' . $l['org'] . ' | processo ' . $l['proc'] . ' | ' . $l['valor'] . ' | ' . $l['vig']; }
    if ($resto > 0) { $txt[] = '(mais ' . $resto . ' na ficha completa)'; }
    array_push($txt, '', 'O que esta ficha não mostra: autos do SEI, pagamentos (SIAFE-Rio), propostas perdedoras, contratos de municípios e da União.',
        'Para a triagem: nenhum indício quer dizer que nada apareceu nestas bases públicas, e não que não haja problema.', 'Indícios para verificação, não prova de irregularidade.');
    $fichaUrl = pn_url_ficha($chave, $orgao);
    ?>
<div class="resumo-pagina">
<nav class="trilha nao-imprimir" aria-label="Voltar"><a href="<?= e($fichaUrl) ?>">← Voltar à ficha completa</a></nav>
<h1 class="titulo">Resumo de triagem: <?= e($nome) ?></h1>
<p class="ficha-cnpj"><strong>CNPJ <?= $cnpj ? e(Empresas::cnpjFormatado((string) $cnpj)) : 'raiz ' . e($raiz) ?></strong></p>
<p class="apoio"><?= e($consulta) ?></p>
<?= pn_bloco_triagem($triagem, $nCitado) ?>
<?php if ($risco): ?>
<section class="painel" aria-labelledby="c-porque"><h2 id="c-porque">Por que esta empresa está na fila <span class="apoio">(<?= count($porque) ?>)</span></h2>
<?php if ($porque): ?>
  <ul class="lista lista--fina">
<?php foreach ($porque as $k => $det): ?>
    <li><strong><?= e($pesosEmp[$k][1]) ?></strong> <span class="apoio">[<?= e($pesosEmp[$k][2]) ?>]</span>: <?= e($det) ?></li>
<?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="apoio">Nenhum fator ativo.</p>
<?php endif; ?>
  <?= pn_tres_perguntas($risco, 'empresa') ?>
</section>
<?php endif; ?>
<section class="painel" aria-labelledby="c-san"><h2 id="c-san">Sanções <span class="apoio">(<?= count($sancoes) ?>)</span></h2>
<?php if ($sancoes): ?>
  <ul class="lista lista--fina">
<?php foreach ($sancoes as $s): ?>
    <li><strong><?= e((string) $s['tipo']) ?></strong> <?= $s['vigente'] ? '<span class="selo">vigente</span>' : '<span class="apoio">(' . e((string) $s['status']) . ')</span>' ?>
      <span class="apoio"><?= e((string) ($s['fonte'] ?? 'Estado (SIGA)')) ?> · <?= Texto::exibir((string) $s['orgao']) ?> · <?= e(pn_intervalo_sancao($s['inicio'], $s['fim'])) ?></span></li>
<?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="apoio">Nenhuma sanção registrada.</p>
<?php endif; ?>
</section>
<?= pn_tcerj_secao($tcerj, false, true) ?>
<section class="painel" aria-labelledby="c-con"><h2 id="c-con"><?= e($tituloLin) ?></h2>
<?php if ($mostrados): ?>
  <ul class="lista lista--fina">
<?php foreach ($mostrados as $l): ?>
    <li><strong><?= e($l['rot']) ?></strong> <span class="apoio">· <?= e($l['org']) ?> · processo <?= e($l['proc']) ?> · <?= e($l['valor']) ?> · <?= e($l['vig']) ?></span></li>
<?php endforeach; ?>
  </ul>
<?php if ($resto > 0): ?>
  <p class="apoio">Mais <?= $resto ?> na ficha completa.</p>
<?php endif; else: ?>
  <p class="apoio"><?= $orgao !== '' ? e('Nenhum contrato com ' . $orgao . ' nesta ficha.') : 'Nenhum contrato no acervo.' ?></p>
<?php endif; ?>
</section>
<section class="painel" aria-labelledby="c-nao"><h2 id="c-nao" tabindex="-1">O que esta ficha não mostra</h2>
  <p class="apoio"><?= e(pn_texto_nao_mostra()) ?></p>
  <p><strong>Para a triagem:</strong> nenhum indício nesta ficha quer dizer que nada apareceu nestas bases públicas, e não que não haja problema. Passos comuns: abrir no SEI o processo citado na denúncia; pedir ao denunciante o que as bases não trazem; conferir as certidões oficiais (CEIS, CNEP e regularidade fiscal) antes de concluir.</p>
</section>
<p class="aviso" role="note">Indícios para verificação, não prova de irregularidade.</p>
<section class="painel nao-imprimir" aria-labelledby="c-copia"><h2 id="c-copia">Copiar resumo</h2>
  <p class="campo"><label for="resumo-texto">Texto puro, para o ofício ou a planilha (sem nome de pessoa física)</label>
  <textarea readonly class="resumo__texto" id="resumo-texto" rows="14"><?= e(implode("\n", $txt)) ?></textarea></p>
  <p><button type="button" class="botao" data-copiar-de="resumo-texto" hidden>Copiar resumo</button></p>
</section>
<p class="nao-imprimir"><button type="button" class="botao" data-imprimir hidden>Imprimir</button> <a class="botao" href="<?= e($fichaUrl) ?>">Voltar à ficha completa</a></p>
</div>
<?php
    $conteudo = ob_get_clean();
    $titulo = 'Resumo de triagem: ' . $nome;
    require __DIR__ . '/_layout.php';
    return;
}
?>
<div class="ficha-narrativa">
<nav class="trilha" aria-label="Voltar"><a href="<?= e(pn_volta_fila('/painel/empresas', $raiz)) ?>">← Empresas</a></nav>
<?= pn_indice_etapas(['Identidade', 'Por que está na fila', 'O que as fontes mostram', 'Relações', 'Composição societária', 'Contratos', 'O que conferir']) ?>

<section class="ficha-etapa ficha-etapa--identidade" id="etapa-01" data-etapa="1" aria-labelledby="ficha-etapa-01">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">01</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 01 · Identidade da empresa</p>
      <h1 class="titulo<?= Texto::classeCaixa((string) $nome) ?>" id="ficha-etapa-01"><?= e($nome) ?></h1>
      <p class="apoio">Esta ficha reúne dados de fontes públicas para decidir o que conferir primeiro. O CNPJ, o nome e a origem do vínculo devem ser conferidos na fonte antes de qualquer conclusão.</p>
    </div>
  </div>
  <?= pn_aviso_do_get() ?>
  <p class="ficha-cnpj"><strong>CNPJ <?= $cnpj ? e(Empresas::cnpjFormatado((string) $cnpj)) : 'raiz ' . e($raiz) ?></strong>
  <?php if ($risco): ?> · <?= pn_pontos_ficha((int) $risco['pontos'], (string) $risco['nivel']) ?><?php endif; ?>
  <?php if ($ficha): ?> · <a href="<?= e(portal('/empresas/' . (string) $cnpj)) ?>">Ficha pública</a><?php endif; ?>
  <?php if ($soSiga): ?> · <span class="selo">só no SIGA</span> <span class="apoio">sem contrato lido no Diário; contratos do Portal de Compras abaixo</span><?php endif; ?>
  <?php if ($soBeneficio): ?> · <span class="selo">só nas bases de benefícios</span> <span class="apoio">sem contrato, licitação ou sanção lida no acervo; a ficha ainda é contexto para conferência</span><?php endif; ?>
  <?php if ($soEmenda): ?> · <span class="selo">só nas emendas da ALERJ</span> <span class="apoio">sem contrato, licitação ou sanção lida no acervo; receber emenda não é indício</span><?php endif; ?>
  <?php if ($soAlerj): ?> · <span class="selo">só nos contratos da ALERJ</span> <span class="apoio">sem contrato do Executivo, licitação ou sanção lida no acervo; contratar com a ALERJ não é indício</span><?php endif; ?></p>
  <?php if ($cad && preg_match('/\b(em recuperacao judicial|em liquidacao(?: extrajudicial)?|massa falida|falida)\b/', Empresas::semAcento((string) $cad['razao_social']), $situacaoNome)): ?>
  <p class="aviso" role="note"><span class="selo"><?= e(mb_strtoupper($situacaoNome[1])) ?></span> consta na razão social da Receita: <?= e((string) $cad['razao_social']) ?>. Não pontua no score; confira a situação nas certidões e no processo.</p>
  <?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-02" data-etapa="2" aria-labelledby="ficha-etapa-02">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">02</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 02</p>
      <h2 id="ficha-etapa-02">Por que esta empresa está na fila?</h2>
      <p class="apoio">O painel encontrou sinais para conferir. Esta seção explica a prioridade, não conclui o caso.</p>
    </div>
  </div>
  <?= pn_bloco_triagem($triagem, $nCitado) ?>
  <?php if ($sancoes): ?>
    <?= pn_callout_investigar('sancao') ?>
  <?php elseif (!empty($tcerj['votos'])): ?>
    <?= pn_callout_investigar('tce') ?>
  <?php endif; ?>
<?php // O corte de cada lista recolhida (10, ou todos os do órgão citado, se forem mais) vale aqui e nas seções abaixo; o botão de imprimir precisa saber se alguma recolhe.
$cortaDiario = max(10, count(array_filter($contratosDiario, static fn ($c) => pn_orgao_casa(pn_sigla_diario((string) $c['entidade']), $orgao))));
$cortaSiga = max(10, count(array_filter($sigaContratos, static fn ($c) => pn_orgao_casa(pn_sigla_siga($c['unidade']), $orgao))));
$lt = Empresas::linhaDoTempo($raiz, true, $ficha['contratos'] ?? [], $ficha['licitacoes'] ?? [], $sancoes);
$temResto = count($contratosDiario) > $cortaDiario || count($sigaContratos) > $cortaSiga || count($lt) > 10 || count($tcerj['votos']) > 5;
?>
  <section class="painel" aria-labelledby="c-fat"><h2 id="c-fat">Score e fatores</h2>
<?php if ($risco): ?>
    <p class="apoio">Cada fator traz o detalhe e a fonte. Dentro de cada grupo (sanção, sucessão, sócio servidor, valor) conta só o mais grave.</p>
    <p class="apoio evidencia-ressalva">Indício para verificação, não prova de irregularidade.</p>
    <?= pn_fatores($risco, 'empresa', $raiz, $csrf) ?>
    <?= pn_tres_perguntas($risco, 'empresa') ?>
<?php else: ?>
    <p>Nenhum indício encontrado: a empresa não pontua em nenhum fator.</p>
<?php endif; ?>
  </section>
  <p class="nao-imprimir"><a class="botao" href="<?= e(pn_url_ficha($chave, $orgao, true)) ?>">Resumo de triagem (1 página)</a></p>
<?php if ($temResto && !$completa): ?>
  <p class="nao-imprimir"><a class="botao" href="<?= e(pn_url_ficha($chave, $orgao, false, '', true)) ?>">Imprimir esta ficha</a> <span class="apoio">A impressão leva a ficha completa.</span></p>
  <p class="so-impressao apoio">Impresso em <?= date('d/m/Y H:i') ?>.</p>
<?php else: ?>
  <?= pn_botao_imprimir() ?>
<?php if ($completa): ?><p class="nao-imprimir apoio">Ficha completa, sem listas recolhidas. <a href="<?= e(pn_url_ficha($chave, $orgao)) ?>">Voltar à ficha recolhida</a></p><?php endif; ?>
<?php endif; ?>
<?php if (!empty($calculado)): ?><p class="so-impressao apoio">Pontuação calculada em <?= data_br($calculado) ?>.</p><?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-03" data-etapa="3" aria-labelledby="ficha-etapa-03">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">03</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 03</p>
      <h2 id="ficha-etapa-03">O que já foi encontrado nas fontes?</h2>
      <p class="apoio">Registros cadastrais e decisões que ajudam a confirmar, contextualizar ou afastar a hipótese.</p>
    </div>
  </div>
  <section class="painel" aria-labelledby="c-rec"><h2 id="c-rec">Receita</h2>
<?php if ($cad): ?>
    <dl class="dados">
      <dt>Razão social</dt><dd><?= e((string) ($cad['razao_social'] ?: $nome)) ?></dd>
      <dt>Situação</dt><dd><?= e((string) $cad['situacao']) ?><?= $cad['data_situacao'] ? ' desde ' . data_br($cad['data_situacao']) : '' ?></dd>
      <dt>Abertura</dt><dd><?= data_br($cad['abertura']) ?></dd>
      <dt>CNAE principal</dt><dd><?= e((string) ($cad['cnae'] ?: '—')) ?></dd>
      <dt>Matriz em</dt><dd><?= e((string) ($cad['uf'] ?: '—')) ?></dd>
      <dt>Edição da base</dt><dd><?= e((string) $cad['edicao']) ?></dd>
    </dl>
<?php else: ?>
    <p class="apoio">Sem cadastro da Receita carregado para esta raiz.</p>
<?php endif; ?>
  </section>
  <section class="painel" aria-labelledby="c-san"><h2 id="c-san">Sanções <span class="apoio">(<?= count($sancoes) ?>)</span></h2>
<?php if ($sancoes): ?>
  <ul class="lista">
<?php foreach ($sancoes as $s): ?>
    <li><strong><?= e((string) $s['tipo']) ?></strong> <?= $s['vigente'] ? '<span class="selo">vigente</span>' : '<span class="apoio">(' . e((string) $s['status']) . ')</span>' ?>
      <span class="apoio"><?= e((string) ($s['fonte'] ?? 'Estado (SIGA)')) ?> · <?= Texto::exibir((string) $s['orgao']) ?> · <?= $s['efetivacao'] ? 'aplicada em ' . data_br($s['efetivacao']) . ' · ' : '' ?><?= e(pn_intervalo_sancao($s['inicio'], $s['fim'])) ?></span>
      <span class="apoio"><?= e((string) $s['motivo']) ?> · <?= Contratacoes::processoHtml($s['processo'], '') ?></span></li>
<?php endforeach; ?>
  </ul>
  <p class="apoio">Impedimento e suspensão de outro ente (município, outro estado, União) valem, em regra, só para ele; a declaração de inidoneidade vale para toda a Administração.</p>
<?php else: ?>
  <p class="apoio">Nenhuma sanção registrada.</p>
<?php endif; ?>
  </section>
<?php if ($emendas): ?>
  <section class="painel" aria-labelledby="c-emd"><h2 id="c-emd">Emendas parlamentares (ALERJ) <span class="apoio">(<?= count($emendas) ?>)</span></h2>
    <p class="apoio"><?= e(Emendas::aviso((Emendas::carga()['data_extracao'] ?? null))) ?> Fora do score.</p>
    <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Emendas da ALERJ a esta entidade, tabela com rolagem horizontal">
    <table class="tabela">
      <caption class="oculto-visualmente">Emendas impositivas da ALERJ em que esta entidade consta como beneficiária.</caption>
      <thead><tr><th scope="col">Ano</th><th scope="col">Emenda</th><th scope="col">Autor</th><th scope="col" class="num">Valor</th><th scope="col">Objeto</th><th scope="col">Órgão executor</th><th scope="col" class="num">Empenhado</th><th scope="col" class="num">Pago</th><th scope="col">Categoria</th></tr></thead>
      <tbody>
<?php foreach ($emendas as $em): ?>
        <tr>
          <td><?= (int) $em['ano'] ?></td>
          <td><?= $em['numero'] !== null ? (int) $em['numero'] : '—' ?></td>
          <td><?= e((string) $em['autor']) ?></td>
          <td class="num">R$ <?= number_format((float) $em['valor'], 2, ',', '.') ?></td>
          <td><?= $em['objeto'] ? Texto::exibir((string) $em['objeto']) : '—' ?></td>
          <td><?= $em['orgao'] ? Texto::exibir((string) $em['orgao']) : '—' ?></td>
          <td class="num"><?= $em['empenhado'] !== null ? 'R$ ' . number_format((float) $em['empenhado'], 2, ',', '.') : '—' ?></td>
          <td class="num"><?= $em['pago'] !== null ? 'R$ ' . number_format((float) $em['pago'], 2, ',', '.') : '—' ?></td>
          <td><?= e((string) ($em['categoria'] ?: '—')) ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <p class="apoio"><a href="https://transparencia.alerj.rj.gov.br/section/report/121" rel="noopener">Consultar as emendas no portal de transparência da ALERJ</a>. Empenhado e pago são da emenda (execução do órgão), não do pagamento a esta entidade.</p>
  </section>
<?php endif; ?>
<?php if ($alerjContratos): ?>
  <section class="painel" aria-labelledby="c-alc"><h2 id="c-alc">Contratos com a ALERJ <span class="apoio">(<?= count($alerjContratos) ?>)</span></h2>
    <p class="apoio"><?= e(AlerjContratos::aviso((AlerjContratos::carga()['data_extracao'] ?? null))) ?> Fora do score.</p>
    <div class="tabela-rolagem" tabindex="0" role="region" aria-label="Contratos da ALERJ com esta empresa, tabela com rolagem horizontal">
    <table class="tabela">
      <caption class="oculto-visualmente">Contratos da ALERJ em que esta empresa consta como contratada.</caption>
      <thead><tr><th scope="col">Número</th><th scope="col" class="num">Valor</th><th scope="col">Objeto</th><th scope="col">Modalidade</th><th scope="col">Situação</th><th scope="col">Na página da ALERJ</th></tr></thead>
      <tbody>
<?php foreach ($alerjContratos as $ac): ?>
        <tr>
          <td><?= e((string) $ac['numero']) ?></td>
          <td class="num"><?= $ac['valor'] !== null ? 'R$ ' . number_format((float) $ac['valor'], 2, ',', '.') : '—' ?></td>
          <td><?= e((string) ($ac['objeto'] ?: '—')) ?></td>
          <td><?= e((string) ($ac['modalidade'] ?: '—')) ?></td>
          <td><?= e((string) ($ac['situacao'] ?: '—')) ?></td>
          <td><?= $ac['vigente'] ? 'ainda aparece' : 'não aparece mais (visto por último em ' . e(data_br((string) $ac['visto_ultimo'])) . ')' ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <p class="apoio"><a href="https://transparencia.alerj.rj.gov.br/orcamento-e-financas/contratos/dados" rel="noopener">Consultar os contratos no portal de transparência da ALERJ</a>. A página só mostra os contratos em vigor; "não aparece mais" quer dizer que saiu da lista, não que foi encerrado ou rescindido.</p>
  </section>
<?php endif; ?>
  <?php require __DIR__ . '/_beneficios.php'; ?>
  <?= pn_tcerj_secao($tcerj, $completa, false) ?>
  <?php if ($cap = Empresas::capacidadeDaRaiz($raiz)) { $idCap = 'c-cap'; require dirname(__DIR__) . '/_capacidade.php'; } ?>
  <?php $precoMed = PrecoMedicamento::daEmpresa($raiz); // contexto, fora do score
  if (!empty($precoMed['linhas'])): $pmr = $precoMed['resumo']; ?>
  <section class="painel" aria-labelledby="k-preco-med"><h2 id="k-preco-med">Preço de medicamento <span class="apoio">(<?= (int) $pmr['destoam'] ?>)</span></h2>
    <p><?= (int) $pmr['destoam'] ?> de <?= (int) $pmr['comparadas'] ?> compras de medicamento com comparação ficaram <?= e(number_format(PrecoMedicamento::RAZAO_MINIMA, 1, ',', '')) ?> vez ou mais acima da referência<?= (int) $pmr['destoam'] > count($precoMed['linhas']) ? ' (as ' . count($precoMed['linhas']) . ' de maior excesso estimado estão abaixo)' : '' ?>.</p>
    <?= pn_preco_medicamento_nota() ?>
    <?= pn_preco_medicamento_tabela($precoMed['linhas'], 'Compras de medicamento desta empresa acima da mediana nacional ou do menor preço de outro órgão do Estado', true) ?>
  </section>
  <?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-04" tabindex="-1" data-etapa="4" aria-labelledby="ficha-etapa-04">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">04</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 04</p>
      <h2 id="ficha-etapa-04">Que relações precisam de contexto?</h2>
      <p class="apoio">O grafo e as listas indicam o que comparar; documentação e processo decidem o significado.</p>
    </div>
  </div>
  <section class="painel painel--grafo" aria-labelledby="c-gra"><h2 id="c-gra">Grafo de relações</h2>
  <p class="apoio">O grafo organiza relações encontradas nas bases. Ele ajuda a escolher o que comparar, mas não prova controle comum, combinação ou fraude.</p>
<?php
$temCand = pn_grafo_candidatos($indDoacao) !== [];
$grafoDados = [['raiz' => $raiz, 'nome' => $nome, 'nivel' => $risco['nivel'] ?? null], $socios, $vinculos, $sancoes, $orgaosGrafo];
?>
<?php $nosGrafo = 1 + count($socios) + count($vinculos) + count($sancoes) + count($orgaosGrafo) + count(pn_grafo_candidatos($indDoacao)) + count($tomadas) + count($beneficios['grafo']);
$grafoVale = $nosGrafo > 2;   // com 1 ou 2 nós não há relação a mostrar: o grafo seria só espaço vazio ?>
<?php if ($grafoVale): ?>
<?= pn_grafo_legenda($temCand, $tomadas !== [], $beneficios['grafo'] !== []) ?>
<div class="grafo--mini"><?= pn_grafo_empresa(...$grafoDados, ...['gm', $indDoacao, false, $tomadas, $beneficios['grafo']]) ?></div>
<?= pn_callout_investigar('grafo') ?>
<?php else: ?>
    <p class="apoio">O grafo não é desenhado: com só <?= $nosGrafo ?> <?= $nosGrafo === 1 ? 'nó' : 'nós' ?> (a empresa<?= $nosGrafo === 2 ? ' e mais um registro' : '' ?>), não há relação para mostrar. Quando houver mais ligações nas bases, ele aparece aqui.</p>
<?php endif; ?>
<?php if ($tomadas): ?>
    <p class="grafo-tomadas apoio">Tomadas de contas que citam a empresa:</p>
    <ul class="lista lista--fina">
<?php foreach ($tomadas as $t): ?>
      <li><a href="<?= e(portal('/ato/' . rawurlencode((string) $t['id']))) ?>"><strong><?= e((string) $t['no']) ?></strong></a>
        <span class="apoio"><?= data_br((string) $t['data_pub']) ?> · <?= Texto::exibir((string) $t['orgao']) ?> · <a class="apoio" href="<?= e(portal('/ato/' . rawurlencode((string) $t['id']))) ?>">Abrir a publicação no Diário</a></span></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
    <p class="grafo-acoes"><?php if ($grafoVale): ?><button type="button" class="botao" data-abre="grafo-grande" hidden>Ampliar o grafo</button> <?php endif; ?><a class="apoio" href="?grafo=json" download>Baixar JSON</a> <a class="apoio" href="?grafo=graphml" download>GraphML</a></p>
    <p class="apoio">JSON e GraphML para outros programas: nós e arestas completos, sem CPF; requer sessão; uso restrito à fiscalização (LGPD).</p>
<?php if ($grafoVale): ?>
    <dialog class="grafo-dialogo" id="grafo-grande" aria-label="Grafo de relações ampliado">
      <div class="grafo-dialogo__topo"><h2>Grafo de relações de <?= e($nome) ?></h2><span class="grafo-dialogo__botoes"><button type="button" class="botao" data-reorganiza hidden>Reorganizar</button> <button type="button" class="botao" data-fecha>Fechar</button></span></div>
<?= pn_grafo_legenda($temCand, $tomadas !== [], $beneficios['grafo'] !== []) ?>
<div class="grafo--grande"><?= pn_grafo_empresa(...$grafoDados, ...['gg', $indDoacao, true, $tomadas, $beneficios['grafo']]) ?></div>
    </dialog>
<?php endif; ?>
  </section>
<?php if (!$vinculos): ?>
  <?= pn_vazio('c-vin', 'Vínculos com outras contratadas', 'Nenhum vínculo detectado', '<p class="apoio">Nenhum vínculo detectado nas bases: sócio ou administrador em comum, ligação societária, mesmo endereço, telefone ou e-mail. Essa ausência não encerra a verificação.</p>') ?>
<?php else: ?>
  <section class="painel" aria-labelledby="c-vin"><h2 id="c-vin">Vínculos com outras contratadas <span class="apoio">(<?= count($vinculos) ?>)</span></h2>
  <p class="apoio">Sócio ou administrador em comum, ligação societária, mesmo endereço, telefone ou e-mail. Indício para verificação: homônimos e endereços compartilhados acontecem. A pergunta documental é em qual processo, item, órgão e período as empresas participaram.</p>
  <ul class="lista">
<?php foreach ($vinculos as $v): ?>
    <li><a href="/painel/empresa/<?= e($v['outra'][0]) ?>"><strong><?= e($v['outra'][1]) ?></strong></a>
      <span class="apoio"><?= e(ucfirst(implode('; ', array_map(static fn ($t) => Empresas::VINCULOS[$t] ?? $t, $v['tipos'])))) ?><?= $v['comuns'] ? ' · também contratam com ' . e(implode(', ', array_map([Empresas::class, 'sigla'], $v['comuns']))) : '' ?><?= $v['sucessao'] ? ' · possível sucessão: ' . e(implode('; ', $v['sucessao'])) : '' ?></span>
<?php if ($v['detalhes']): ?>
      <ul class="lista lista--fina"><?php foreach ($v['detalhes'] as $dt): ?><li class="apoio"><?= e((string) $dt) ?></li><?php endforeach; ?></ul>
<?php endif; ?></li>
<?php endforeach; ?>
  </ul>
  </section>
<?php endif; ?>
<?php if ($servidores): ?>
  <section class="painel" aria-labelledby="c-srv"><h2 id="c-srv">Servidores com nome igual ao de sócio</h2>
  <p class="aviso" role="note">Nome igual não é a mesma pessoa: homônimos acontecem. Confira antes de qualquer conclusão.</p>
  <ul class="lista"><?php foreach ($servidores as [$rotulo, $detalhe]): ?><li><strong><?= e($rotulo) ?></strong>: <?= e((string) $detalhe) ?></li><?php endforeach; ?></ul>
  </section>
<?php endif; ?>
<?php $socSan = Empresas::sociosEmSancionadas($raiz); if ($socSan): ?>
  <section class="painel" aria-labelledby="c-socsan"><h2 id="c-socsan">Sócio em comum com empresa sancionada <span class="apoio">(<?= count($socSan) ?>)</span></h2>
  <p class="aviso" role="note">Sócio em comum não prova irregularidade. Para estender uma sanção a outra empresa, a Lei 14.133 exige comprovar o propósito de burlar a sanção (art. 14, § 1º) ou o abuso da personalidade jurídica, com contraditório e ampla defesa (art. 160).</p>
<?php
    $itemSocSan = static function (array $p): void { ?>
    <li><a href="/painel/empresa/<?= e((string) $p['b_raiz']) ?>"><strong><?= e((string) $p['b_nome']) ?></strong></a>
<?php foreach (Empresas::fraseSocioSancionada($p) as $linha): ?>
      <span class="apoio"><?= e($linha) ?></span>
<?php endforeach; ?>
    </li>
<?php };
    [$ssVis, $ssResto] = pn_dividir($socSan, $completa ? PHP_INT_MAX : 10); ?>
  <ul class="lista">
<?php foreach ($ssVis as $p) { $itemSocSan($p); } ?>
  </ul>
<?php if ($ssResto): ?>
  <details class="mais"><summary>Ver os outros <?= count($ssResto) ?></summary>
    <ul class="lista">
<?php foreach ($ssResto as $p) { $itemSocSan($p); } ?>
    </ul>
  </details>
<?php endif; ?>
  <p class="apoio">Fonte: quadro de sócios da Receita (foto atual e edições desde 05/2023; saídas anteriores não aparecem) e sanções do SIGA e do CEIS/CNEP. Mesma pessoa = nome e CPF mascarado (6 de 11 dígitos); homônimos são possíveis. Dado pessoal: uso restrito à fiscalização (LGPD). Fora do score.</p>
  </section>
<?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-05" data-etapa="1" aria-labelledby="ficha-etapa-05">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">05</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 05</p>
      <h2 id="ficha-etapa-05">Como a composição societária mudou?</h2>
      <p class="apoio">Sócios atuais, mudanças ao longo do tempo e doações aparecem juntos para contexto.</p>
    </div>
  </div>
<?php if (!$socios): ?>
  <?= pn_vazio('c-soc', 'Sócios', 'Nenhum sócio carregado para esta raiz', '<p class="apoio">Dado pessoal da base aberta da Receita, com CPF mascarado como ela publica. Uso restrito à fiscalização (LGPD). Nenhum sócio foi carregado para esta raiz; essa ausência não encerra a verificação.</p>') ?>
<?php else: ?>
  <section class="painel" aria-labelledby="c-soc"><h2 id="c-soc">Sócios <span class="apoio">(<?= count($socios) ?>)</span></h2>
    <p class="apoio">Dado pessoal da base aberta da Receita, com CPF mascarado como ela publica. Uso restrito à fiscalização (LGPD).</p>
    <ul class="lista">
<?php foreach ($socios as $s): ?>
      <li><strong><?= e((string) $s['nome']) ?></strong> <span class="apoio">CPF <?= e((string) ($s['cpf_mascarado'] ?: '—')) ?> · <?= e((string) ($s['qualificacao'] ?: 'qualificação não informada')) ?><?= $s['entrada'] ? ' · desde ' . data_br($s['entrada']) : '' ?></span></li>
<?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
<?php
$coinc = Empresas::coincidenciasTempo($lt, $cad['natureza'] ?? null);
$edicoesLt = Empresas::edicoesComparadas();
?>
  <section class="painel" aria-labelledby="c-lt"><h2 id="c-lt">Linha do tempo societária <span class="apoio">(<?= count($lt) ?>)</span></h2>
    <p class="apoio">Entradas e saídas de sócios e mudanças cadastrais vêm da comparação de edições mensais da base aberta da Receita, junto dos contratos, licitações e sanções do Estado. Dado pessoal: uso restrito à fiscalização (LGPD).</p>
<?php if ($coinc): ?>
    <div class="empresas-troca"><p class="aviso" role="note">Coincidência de datas não é prova; confira o contexto.</p>
      <ul class="lista"><?php foreach ($coinc as $c): ?><li><strong><?= e($c['texto']) ?></strong> <span class="apoio"><?= e(data_br($c['data'])) ?></span></li><?php endforeach; ?></ul></div>
<?php endif; ?>
    <p class="apoio"><?= $edicoesLt ?> <?= $edicoesLt === 1 ? 'edição da base foi comparada.' : 'edições da base foram comparadas.' ?><?= $edicoesLt === 1 ? ' Com uma edição só, saídas de sócios ainda não aparecem.' : '' ?></p>
<?php if ($lt): $compacto = false; [$ltVis, $ltResto] = pn_dividir($lt, $completa ? PHP_INT_MAX : 10); $lt = $ltVis; require __DIR__ . '/../_linha_tempo.php';
    if ($ltResto): $lt = $ltResto; ?>
    <details class="mais"><summary>Ver os outros <?= count($ltResto) ?></summary>
<?php require __DIR__ . '/../_linha_tempo.php'; ?>
    </details>
<?php endif; else: ?>
    <p class="apoio">Nenhum evento para esta raiz.</p>
<?php endif; ?>
  </section>
<?php if (!empty($dc['doacoes'])): ?>
  <section class="painel" aria-labelledby="c-doacoes"><h2 id="c-doacoes">Doações eleitorais (TSE) <span class="apoio">(<?= count($dc['doacoes']) ?>)</span></h2>
    <p class="apoio">Doações de campanha publicadas pelo TSE (eleições gerais do RJ) ligadas aos sócios da empresa pelo nome e pelos 6 dígitos do CPF mascarado; homônimos são possíveis. Dado pessoal: uso restrito à fiscalização (LGPD).</p>
<?php $compacto = false; require __DIR__ . '/../_doacoes.php'; ?>
  </section>
<?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-06" data-etapa="2" aria-labelledby="ficha-etapa-06">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">06</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 06</p>
      <h2 id="ficha-etapa-06">O que foi contratado?</h2>
      <p class="apoio">Leve a pergunta da triagem aos instrumentos e processos correspondentes.</p>
    </div>
  </div>
<?php if (!$contratosDiario): ?>
  <?= pn_vazio('c-con', 'Contratos e atas', 'Nenhum contrato ou ata no acervo', '<p class="apoio">Nenhum contrato ou ata no acervo do Diário (desde 2019). Essa ausência não encerra a verificação: confira também o SIGA, o PNCP e os autos.</p>') ?>
<?php else: ?>
  <section class="painel" aria-labelledby="c-con"><h2 id="c-con">Contratos e atas <span class="apoio">(<?= count($contratosDiario) ?>)</span></h2>
<?php
    $itemDiario = static function (array $c) use ($orgao): void { ?>
    <li>
      <p class="contratos-ficha__titulo"><strong><?= e(($c['tipo'] === 'ata' ? 'Ata ' : 'Contrato ') . ($c['numero'] ?: 'sem número lido')) ?></strong> <span class="apoio">· <?= Texto::exibir(Empresas::rotuloOrgao((string) $c['entidade'])) ?></span><?= pn_orgao_casa(pn_sigla_diario((string) $c['entidade']), $orgao) ? ' <span class="selo">órgão citado</span>' : '' ?></p>
      <p class="apoio"><?= e(Contratacoes::SITUACOES[$c['situacao']] ?? (string) $c['situacao']) ?><?= $c['fim'] ? ' · fim ' . data_br($c['fim']) : '' ?> · <?= e((string) ($c['ultimo']['valor'] ?: 'valor não lido')) ?></p>
      <p class="contratos-ficha__objeto"><?= Texto::exibir(mb_strimwidth((string) ($c['objeto'] ?: 'Objeto não lido no extrato'), 0, 220, '…')) ?></p>
      <p class="apoio"><?= Contratacoes::processoHtml($c['processo']) ?> · <a href="<?= e(portal('/ato/' . rawurlencode((string) $c['ultimo']['ato_id']))) ?>">Publicação no Diário</a></p>
    </li>
<?php };
    [$visiveis, $resto] = pn_dividir($contratosDiario, $completa ? PHP_INT_MAX : $cortaDiario); ?>
  <ul class="lista contratos-ficha">
<?php foreach ($visiveis as $c) { $itemDiario($c); } ?>
  </ul>
<?php if ($resto): ?>
  <details class="mais"><summary>Ver os outros <?= count($resto) ?></summary>
    <ul class="lista contratos-ficha">
<?php foreach ($resto as $c) { $itemDiario($c); } ?>
    </ul>
  </details>
<?php endif; ?>
  </section>
<?php endif; ?>
<?php if ($soSiga || $sigaContratos): ?>
  <section class="painel" aria-labelledby="c-siga"><h2 id="c-siga">Contratos no Portal de Compras (SIGA) <span class="apoio">(<?= count($sigaContratos) ?><?= count($sigaContratos) === 100 ? ' mais recentes' : '' ?>)</span></h2>
<?php if (!$soSiga): ?>
    <p class="apoio">Estes contratos vêm do Portal de Compras (SIGA), outra fonte além do Diário, e podem se sobrepor aos do Diário acima. Confira o órgão e o processo de cada um.</p>
<?php endif; ?>
<?php $itemSiga = static function (array $c) use ($orgao): void { ?>
    <li><strong>Contrato <?= e((string) $c['codigo']) ?></strong><?= pn_orgao_casa(pn_sigla_siga($c['unidade']), $orgao) ? ' <span class="selo">órgão citado</span>' : '' ?> <span class="apoio">· <?= e((string) ($c['unidade'] ?: 'unidade não informada')) ?> · <?= data_br($c['data_contratacao']) ?> · <?= e((string) ($c['status'] ?: 'situação não informada')) ?> · <?= $c['valor_total'] !== null ? 'R$ ' . number_format((float) $c['valor_total'], 2, ',', '.') : 'valor não informado' ?> · processo <?= e((string) ($c['processo'] ?: '—')) ?></span></li>
<?php };
[$visiveis, $resto] = pn_dividir($sigaContratos, $completa ? PHP_INT_MAX : $cortaSiga); ?>
  <ul class="lista">
<?php foreach ($visiveis as $c) { $itemSiga($c); } ?>
  </ul>
<?php if ($resto): ?>
  <details class="mais"><summary>Ver os outros <?= count($resto) ?></summary>
    <ul class="lista">
<?php foreach ($resto as $c) { $itemSiga($c); } ?>
    </ul>
  </details>
<?php endif; ?>
  </section>
<?php endif; ?>
<?php if ($inex = Empresas::inexigibilidades($raiz)) { $idInex = 'c-inex'; require dirname(__DIR__) . '/_inexigibilidade.php'; } ?>
<?php if ($fora = Empresas::foraDoRamo($raiz)) { $idFora = 'c-fora-ramo'; require dirname(__DIR__) . '/_fora_do_ramo.php'; } ?>
<?php if ($preco = Empresas::precosUnidade($raiz)) { $idPreco = 'c-preco-unidade'; require dirname(__DIR__) . '/_preco_unidade.php'; } ?>
</section>

<section class="ficha-etapa" id="etapa-07" data-etapa="3" aria-labelledby="ficha-etapa-07">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">07</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 07</p>
      <h2 id="ficha-etapa-07">O que conferir agora?</h2>
      <p class="apoio">A ficha aponta caminhos para a conferência documental e deixa claros os limites das bases.</p>
    </div>
  </div>
  <?php
  // Renderizar uma única vez; o atalho existe somente se a seção for efetivamente emitida.
  $minutasLeitura = '';
  if ($risco) {
      try { $minutasLeitura = pn_minutas('empresa', $raiz, true); } catch (Throwable $e) { error_log((string) $e); }
  }
  try { $leitura = $caso ?? Leitura::caso($raiz); $idLeitura = 'c-leitura'; $idRelacoesLeitura = 'etapa-04'; $idLimitesLeitura = 'c-nao'; $idMinutasLeitura = str_contains($minutasLeitura, 'id="minutas-t"') ? 'minutas-t' : null; require dirname(__DIR__) . '/_leitura_caso.php'; } catch (Throwable $e) { error_log((string) $e); }
  ?>
  <?php try { $eventosDoCatalogo = Eventos::doFornecedor(substr((string) $raiz, 0, 8)); $idEventos = 'c-eventos'; require dirname(__DIR__) . '/_eventos_do_catalogo.php'; } catch (Throwable $e) { error_log((string) $e); } ?>
  <?php if ($minutasLeitura !== '') { echo '<p class="apoio">Use este roteiro para transformar o sinal em uma solicitação de documentos. O roteiro não substitui a análise dos autos.</p>' . $minutasLeitura; } ?>
  <?php
  if ($beneficios['sefaz'] || $beneficios['cppde']) {
      $caminhosEmpresa = CaminhosBeneficios::daEmpresa($raiz, $beneficios, [
          'contratos' => $contratosDiario,
          'licitacoes' => $ficha['licitacoes'] ?? [],
          'sancoes' => $sancoes,
          'siga' => $sigaContratos,
          'cadastro' => $cad ?: [],
      ]);
      echo pn_caminhos_rail('c-caminhos', 'Caminhos de verificação a partir dos benefícios', $caminhosEmpresa, (string) $csrf, 'empresa', $raiz,
          'Empresa ' . $raiz . ($nome !== '' ? ' — ' . $nome : ''));
  }
  ?>
  <section class="painel" aria-labelledby="c-nao"><h2 id="c-nao" tabindex="-1">O que esta ficha não mostra</h2>
  <ul class="lista">
    <li>Os autos do processo no SEI (estudo técnico preliminar, pesquisa de preços, justificativa, parecer jurídico, atestos e medições). O número do processo de cada contrato leva à pesquisa pública do SEI.</li>
    <li>Empenhos e pagamentos (SIAFE-Rio): não são carregados aqui.</li>
    <li>As propostas das outras licitantes: o Diário, o SIGA e o PNCP publicam só a vencedora.</li>
    <li>Contratos com municípios e com a União, e contratos do Estado que não foram publicados no Diário (a partir de 2019) nem registrados no SIGA (a partir de 2011).</li>
    <li>Apurações em andamento na CGE, no TCE ou no Ministério Público, e denúncias anteriores.</li>
  </ul>
  <p><strong>Para a triagem:</strong> nenhum indício nesta ficha significa que nada apareceu nas bases públicas consultadas para este cadastro. A conferência ainda depende dos autos, das certidões oficiais e da edição oficial correspondente. Passos comuns: abrir no SEI o processo citado na denúncia; pedir ao denunciante o que as bases não trazem (número do processo, datas, valores); conferir as certidões oficiais (CEIS, CNEP e regularidade fiscal) antes de concluir.</p>
  </section>
</section>
</div>
<?php
$conteudo = ob_get_clean();
$scripts = ['/assets/js/dialogo.js', '/assets/js/grafo.js', '/assets/js/caminhos.js'];
$titulo = $nome;
require __DIR__ . '/_layout.php';
