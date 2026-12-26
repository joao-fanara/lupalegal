<?php
/**
 * Um contrato do Diário com seus aditivos, em seis etapas narrativas: identidade, motivo da triagem,
 * fontes, custo, histórico de publicações e o que conferir. A ordem vem do HTML; o CSS só apresenta.
 *
 * @var array $acesso
 * @var string $csrf
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
require_once __DIR__ . '/_callouts.php';
require_once __DIR__ . '/_preco_medicamento.php';
require_once __DIR__ . '/_caminhos.php';
require_once dirname(__DIR__, 2) . '/BeneficiosFiscais.php';
$chave = is_string($_GET['chave'] ?? null) ? trim($_GET['chave']) : '';
$c = null;
$cacheC = Empresas::riscosContratosEmCache();
foreach ($cacheC['itens'] as $i) {
    if ($chave !== '' && $i['chave'] === $chave) { $c = $i; break; }
}
// Só com fator de contexto (valor, peso 0): fora da fila, mas a ficha abre e mostra o valor.
$c ??= $chave !== '' ? ($cacheC['contexto'][$chave] ?? null) : null;
// Link antigo (A9): a chave sem '#raiz' pode ser de mais de um fornecedor da mesma ata. Um só: abre; vários: página de escolha, sem abrir nenhum.
if (!$c && $chave !== '') {
    $candidatos = array_values(array_filter(array_merge($cacheC['itens'], array_values($cacheC['contexto'])), static fn ($i) => ($i['chave_contrato'] ?? null) === $chave));
    if (count($candidatos) === 1) { $c = $candidatos[0]; }
    elseif ($candidatos) {
        ob_start();
        ?>
<section class="painel painel--curto"><h1>Esta chave tem <?= count($candidatos) ?> fornecedores</h1>
  <p>O endereço usado identifica o contrato sem dizer o fornecedor, e a mesma ata tem mais de um. Escolha a ficha do fornecedor.</p>
  <table class="tabela"><caption class="oculto-visualmente">Fornecedores desta chave de contrato</caption>
    <thead><tr><th scope="col">Empresa</th><th scope="col">Raiz do CNPJ</th><th scope="col">Nível</th><th scope="col" class="num">Pontos</th></tr></thead>
    <tbody>
<?php foreach ($candidatos as $i): ?>
      <tr><th scope="row"><a href="/painel/contrato?<?= e(http_build_query(['chave' => (string) $i['chave']])) ?>"><?= e((string) $i['empresa']) ?></a></th>
        <td><?= e((string) $i['raiz']) ?></td><td><?= e((string) $i['nivel']) ?></td><td class="num"><?= (int) $i['pontos'] ?></td></tr>
<?php endforeach; ?>
    </tbody></table>
  <p><a href="/painel/contratos">← Contratos</a></p></section>
<?php
        $conteudo = ob_get_clean();
        $titulo = 'Escolha o fornecedor';
        require __DIR__ . '/_layout.php';
        return;
    }
}
if (!$c) {
    http_response_code(404);
    $mensagem = 'Este contrato não aparece no score por contrato.';
    require __DIR__ . '/erro.php';
    return;
}
if (($_GET['resumo'] ?? '') === '1') {   // RF-NAR-3: o resumo de uma página (GET, ou POST da decisão do analista, sem gravar nada)
    require __DIR__ . '/_contrato_resumo.php';
    return;
}
ob_start();
$soSiga = ($c['origem'] ?? 'diario') === 'siga';
$historico = $soSiga ? [] : pn_historico_contrato((string) $c['chave']);
$precoMed = ctype_digit((string) ($c['siga'] ?? '')) ? PrecoMedicamento::doContrato((int) $c['siga']) : [];   // contexto, fora do score
$calculado = Empresas::riscosContratosEmCache()['calculado'] ?? null;
// Conformidade do órgão no PNCP (art. 94): indicador do órgão, fora do score. O mais antigo dos registros do mesmo processo.
$pncp = array_values(array_filter(PncpPublicacao::doProcesso(preg_replace('/\D/', '', (string) $c['processo'])), static fn ($r) => $r['status'] !== null));
// Prefere o termo inicial; o processo pode ter tambem empenhos e termos de adesao.
$pncp1 = array_values(array_filter($pncp, static fn ($r) => $r['tipo'] === PncpPublicacao::TIPO))[0] ?? $pncp[0] ?? null;
?>
<div class="ficha-narrativa">
<nav class="trilha" aria-label="Voltar"><a href="<?= e(pn_volta_fila('/painel/contratos', (string) $c['chave'])) ?>">← Contratos</a></nav>
<?= pn_indice_etapas(['Identidade', 'Por que está na fila', 'O que as fontes mostram', 'Custo e comparação', 'O que mudou', 'O que conferir']) ?>

<section class="ficha-etapa ficha-etapa--identidade" id="etapa-01" data-etapa="1" aria-labelledby="ficha-etapa-01">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">01</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 01 · Identidade do contrato</p>
      <h1 class="titulo" id="ficha-etapa-01"><?= e(ucfirst((string) $c['tipo']) . ' ' . $c['numero']) ?></h1>
      <p class="apoio">Esta ficha reúne o que o painel sabe sobre este contrato e seus aditivos, para decidir o que conferir primeiro. O número, o processo e as datas devem ser conferidos na publicação oficial.</p>
    </div>
  </div>
  <?= pn_aviso_do_get() ?>
  <p class="ficha-cnpj"><a<?= Texto::classeCaixa((string) $c['empresa']) !== '' ? ' class="caixa-alta"' : '' ?> href="/painel/empresa/<?= e((string) $c['raiz']) ?>"><?= e((string) $c['empresa']) ?></a>
    <span class="apoio">CNPJ <?= e(Empresas::cnpjFormatado((string) $c['cnpj'])) ?></span>
    · <?= Texto::exibir((string) $c['orgao_nome']) ?><?= $soSiga ? ' <span class="selo">só no SIGA</span>' : '' ?></p>
  <p class="ficha-contrato__objeto"><strong>Objeto:</strong> <?= Texto::exibir((string) ($c['objeto'] ?: 'Objeto não lido no extrato')) ?></p>
  <p><strong>Processo:</strong> <?= Contratacoes::processoHtml($c['processo']) ?></p>
</section>

<section class="ficha-etapa" id="etapa-02" data-etapa="2" aria-labelledby="ficha-etapa-02">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">02</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 02</p>
      <h2 id="ficha-etapa-02">Por que este contrato está na fila?</h2>
      <p class="apoio">Esta seção explica a prioridade de conferência.</p>
    </div>
  </div>
<?php if (!empty($c['sancao_assinatura'])): ?>
  <?= pn_pergunta_triagem($c, $soSiga) ?>
<?php endif; ?>
  <section class="painel" aria-labelledby="k-fat">
    <h2 id="k-fat">Fatores</h2>
    <p class="ficha-contrato__pontos"><?= pn_pontos_ficha((int) $c['pontos'], (string) $c['nivel']) ?></p>
    <p class="apoio">O nível organiza a ordem de verificação; não é uma conclusão sobre o contrato. Cada fator traz o detalhe e a fonte.</p>
    <p class="apoio evidencia-ressalva">Indício para verificação, não prova de irregularidade.</p>
    <?= pn_fatores($c, 'contrato', (string) $c['chave'], $csrf, !empty($c['sancao_assinatura']) ? 'sancionada_na_assinatura' : '') ?>
    <?= pn_tres_perguntas($c, 'contrato', (bool) $precoMed) ?>
  </section>
<?php if (empty($c['sancao_assinatura'])): ?>
  <p class="nao-imprimir"><a class="botao" href="<?= e(pn_url_resumo_contrato((string) $c['chave'])) ?>">Resumo para outra pessoa (1 página)</a></p>
<?php endif; ?>
  <?= pn_botao_imprimir() ?>
<?php if ($calculado): ?><p class="so-impressao apoio">Pontuação calculada em <?= data_br($calculado) ?>.</p><?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-03" data-etapa="3" aria-labelledby="ficha-etapa-03">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">03</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 03</p>
      <h2 id="ficha-etapa-03">O que já foi encontrado nas fontes?</h2>
      <p class="apoio">Datas, situação e publicação no PNCP ajudam a confirmar, contextualizar ou afastar a hipótese. Confira cada uma na fonte indicada.</p>
    </div>
  </div>
  <section class="painel" aria-labelledby="k-dados"><h2 id="k-dados">Datas e vigência</h2>
    <dl class="dados">
<?php if ($soSiga): ?>
      <dt>Contratado</dt><dd>em <?= data_br($c['primeira']) ?> (data da contratação no SIGA)</dd>
<?php else: ?>
      <dt>Publicado</dt><dd>de <?= data_br($c['primeira']) ?> a <?= data_br($c['ultima']) ?> (<?= (int) $c['instrumentos'] ?> instrumento<?= (int) $c['instrumentos'] === 1 ? '' : 's' ?>)</dd>
<?php endif; ?>
      <dt>Fim da vigência</dt><dd><?= data_br($c['fim']) ?> · <?= e(Contratacoes::SITUACOES[$c['situacao']] ?? (string) $c['situacao']) ?></dd>
    </dl>
<?php if (empty($c['fim'])): ?>
    <?= pn_callout_investigar('vigencia') ?>
<?php endif; ?>
  </section>
<?php if ($pncp1): ?>
  <section class="painel" aria-labelledby="k-pncp"><h2 id="k-pncp">Publicação no PNCP (art. 94)</h2>
<?php if ($pncp1['status'] === 'inconsistente'): ?>
    <p class="aviso">No PNCP a publicação (<?= data_br($pncp1['publicacao']) ?>) é anterior à assinatura (<?= data_br($pncp1['assinatura']) ?>): dado inconsistente na origem. Indicador do órgão, fora do score.</p>
<?php elseif ($pncp1['status'] !== 'no_prazo'): ?>
    <p class="aviso">Publicado no PNCP <?= (int) $pncp1['dias'] ?> dias úteis depois da assinatura (art. 94 da Lei 14.133: contrato ineficaz até a publicação). Indicador do órgão, fora do score.<?= $pncp1['status'] === 'fora_se_direta' ? ' Dentro do prazo de 20 dias úteis da licitação; fora do de 10 da contratação direta.' : '' ?><?= $pncp1['link'] ? ' <a href="' . e($pncp1['link']) . '" rel="noopener noreferrer" target="_blank">Ver no PNCP</a>' : '' ?></p>
<?php else: ?>
    <p class="apoio">Publicado no PNCP em <?= data_br($pncp1['publicacao']) ?>.</p>
<?php endif; ?>
<?php if ($pncp1['status'] !== 'no_prazo'): ?>
    <?= pn_callout_investigar('pncp') ?>
<?php endif; ?>
  </section>
<?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-04" data-etapa="4" aria-labelledby="ficha-etapa-04">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">04</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 04</p>
      <h2 id="ficha-etapa-04">Quanto custou e como se compara?</h2>
      <p class="apoio">O valor vem do SIGA. A comparação de preço existe só para medicamentos e fica fora do score: ela não conclui que o preço seja abusivo.</p>
    </div>
  </div>
  <section class="painel" aria-labelledby="k-custo"><h2 id="k-custo">Valor e comparação</h2>
<?php if ($c['valor'] !== null): ?>
    <p><strong>Valor no SIGA:</strong> R$ <?= number_format((float) $c['valor'], 2, ',', '.') ?><?= $c['siga'] ? ' (SIGA ' . e((string) $c['siga']) . ')' : '' ?></p>
<?php else: ?>
    <p class="apoio">Valor não informado no SIGA para este contrato.</p>
<?php endif; ?>
<?php if (!$precoMed): ?>
    <p class="apoio">Sem comparação de preço para este objeto neste contrato. O score não compara preço; a pergunta sobre preço segue em aberto.</p>
<?php endif; ?>
  </section>
<?php if ($precoMed): ?>
  <section class="painel" aria-labelledby="k-preco-med"><h2 id="k-preco-med">Preço de medicamento</h2>
    <?= pn_preco_medicamento_nota() ?>
    <?= pn_preco_medicamento_tabela($precoMed, 'Medicamentos deste contrato do SIGA contra a mediana nacional e contra outros órgãos do Estado') ?>
    <?= pn_callout_investigar('preco') ?>
  </section>
<?php endif; ?>
</section>

<section class="ficha-etapa" id="etapa-05" data-etapa="1" aria-labelledby="ficha-etapa-05">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">05</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 05</p>
      <h2 id="ficha-etapa-05">O que mudou ao longo do tempo?</h2>
      <p class="apoio">Aditivos, apostilas e rescisões aparecem na ordem das publicações. A data de cada um está no Diário e deve ser conferida no extrato.</p>
    </div>
  </div>
  <section class="painel" aria-labelledby="k-his"><h2 id="k-his">Histórico de publicações</h2>
<?php if ($soSiga): ?>
    <p class="apoio">Só no SIGA: sem extrato no Diário. Sem o Diário não se veem aditivos, vigência somada nem rescisão; só os fatores que o SIGA permite calcular foram avaliados.</p>
<?php elseif ($historico): ?>
    <ol class="lista"><?php foreach ($historico as $h): ?><li><?= e($h['texto']) ?> <a class="apoio" href="<?= e(portal('/ato/' . rawurlencode($h['ato_id']))) ?>">Abrir a publicação no Diário</a></li><?php endforeach; ?></ol>
<?php else: ?>
    <p class="apoio">Sem histórico de instrumentos carregado.</p>
<?php endif; ?>
  </section>
</section>

<section class="ficha-etapa" id="etapa-06" data-etapa="2" aria-labelledby="ficha-etapa-06">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">06</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 06</p>
      <h2 id="ficha-etapa-06">O que conferir agora?</h2>
      <p class="apoio">A ficha aponta caminhos para a conferência documental e deixa claros os limites das bases.</p>
    </div>
  </div>
  <p class="apoio">Use este roteiro para transformar o sinal em uma solicitação de documentos. O roteiro não substitui a análise dos autos.</p>
  <?= pn_minutas('contrato', (string) $c['chave'], false) ?>
  <?php
  $beneficiosContrato = BeneficiosFiscais::daEmpresa((string) $c['raiz']);
  if ($beneficiosContrato['sefaz'] || $beneficiosContrato['cppde']) {
      $caminhosContrato = CaminhosBeneficios::doContrato($c, $beneficiosContrato);
      echo pn_caminhos_rail('k-caminhos', 'Caminhos de verificação a partir do benefício', $caminhosContrato, (string) $csrf,
          'contrato', (string) $c['chave'], 'Contrato ' . $c['tipo'] . ' ' . $c['numero'] . ' — ' . $c['empresa']);
  }
  ?>
  <section class="painel" aria-labelledby="k-nao"><h2 id="k-nao">O que esta ficha não mostra</h2>
    <p class="apoio"><?= e(pn_texto_nao_mostra()) ?></p>
    <p><strong>Para a triagem:</strong> nenhum indício nesta ficha significa que nada apareceu nas bases públicas consultadas para este contrato. A conferência ainda depende dos autos, da edição oficial e do processo correspondente. Passos comuns: abrir o processo no SEI; conferir a publicação no Diário; comparar o instrumento assinado com o extrato.</p>
  </section>
</section>
</div>
<?php
$conteudo = ob_get_clean();
$titulo = ucfirst((string) $c['tipo']) . ' ' . $c['numero'];
$scripts = ['/assets/js/caminhos.js'];
require __DIR__ . '/_layout.php';
