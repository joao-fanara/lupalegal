<?php
/**
 * O que o Diário responde, ofício por ofício. Os números vêm de `Oficios::medidas()` (base, na hora) e cada um traz a sua
 * definição: extrato, instrumento e processo não são a mesma contagem.
 *
 * @var array $paineis
 * @var string $painel
 */
declare(strict_types=1);
ob_start();

$m = Oficios::medidasEmCache(Oficios::DESDE, 21600, isset($_GET['atualizar']));
$n = static fn (int $v): string => number_format($v, 0, ',', '.');
$t = static fn (string $k, string $c): int => (int) ($m['tipos'][$k][$c] ?? 0);
$br = static fn (string $d): string => (new DateTimeImmutable($d))->format('d/m/Y');
$janela = $br(Oficios::JANELA[0]) . ' a ' . $br(Oficios::JANELA[1]);
$cem = $br(Oficios::CEM_DIAS[0]) . ' a ' . $br(Oficios::CEM_DIAS[1]);
$desde = $br(Oficios::DESDE);

// situação: sim | parcial | nao. numeros: [rótulo, valor, como foi contado].
$oficios = [
    '06 — Contratos' => [
        ['1', 'Relação de contratos e atas', 'sim', 'Os extratos de contrato, aditivo, convênio e ata trazem instrumento, partes, objeto, valor, processo SEI e data de assinatura. Não trazem saldo, CNPJ separado das partes nem número do PNCP.', [
            ['Contratos', $t('contrato', 'instrumentos'), 'instrumentos (linhas) de contrato, em ' . $n($t('contrato', 'extratos')) . ' extratos'],
            ['Aditivos', $t('aditivo', 'instrumentos'), 'instrumentos de termo aditivo, em ' . $n($t('aditivo', 'extratos')) . ' extratos'],
            ['Convênios', $t('convenio', 'instrumentos'), 'instrumentos, em ' . $n($t('convenio', 'extratos')) . ' extratos'],
            ['Atas de registro de preços', $t('ata', 'instrumentos'), 'instrumentos'],
            ['Termos de cooperação, fomento e outros', $t('outros', 'instrumentos'), 'instrumentos que não são nenhum dos de cima'],
            ['Todos os instrumentos', $m['instrumentos'], $n($m['extratos']) . ' extratos e ' . $n($m['processos']) . ' processos SEI distintos; estágio (' . $n($t('estagio', 'instrumentos')) . ') incluído'],
            ['Com valor publicado', $m['campos']['valor'], 'de ' . $n($m['instrumentos']) . ' (nos demais o extrato não traz valor, ou ele não foi lido)'],
        ]],
        ['2', 'Vencimentos entre ' . $janela, 'sim', 'A vigência de cada extrato já é calculada. Cada processo conta uma vez, pelo último instrumento (original ou aditivo). Contratos sem prazo no extrato não aparecem.', [
            ['Processos que vencem na janela', $m['janela'], 'último instrumento de cada processo, de qualquer ano de publicação (acervo desde 2019), com a SECTI ou uma vinculada como parte'],
            ['Instrumentos com fim na janela', $m['janela_bruto'], 'contagem bruta, de qualquer ano de publicação: o mesmo contrato aparece no original e em cada aditivo'],
            ['Instrumentos com vigência calculada', $m['campos']['vigencia'], 'de ' . $n($m['instrumentos'])],
        ]],
        ['4', 'Fiscalização', 'parcial', 'As portarias de designação de fiscal e de comissão de fiscalização são publicadas.', [
            ['Matérias que citam fiscal ou gestor de contrato', $m['fiscal'], 'ESTIMATIVA por palavra-chave no texto; não é contagem conferida de portarias'],
        ]],
        ['5', 'Licitações', 'parcial', 'Dispensa, inexigibilidade e rescisão aparecem. Avisos de licitação da SECTI quase não saem na Parte I.', [
            ['Dispensa de licitação', $m['dispensa'], 'matérias que citam "dispensa de licitação" (estimativa por palavra-chave)'],
            ['Inexigibilidade', $m['inexigibilidade'], 'matérias que citam inexigibilidade (estimativa; vem também em contratos que a mencionam de passagem)'],
            ['Rescisão', $m['rescisao'], 'matérias com rescisão contratual (estimativa)'],
        ]],
    ],
    '02 — Relatório de situação' => [
        ['1', 'Dirigentes e estrutura', 'parcial', 'Nomeações e exonerações dizem quem ocupa cada cargo em comissão, por órgão. Os números abaixo são do observatório de pessoal e ainda são todos candidatos: lidos pelo programa, nenhum conferido por pessoa.', [
            ['Nomeações', $m['pessoal']['nomeacao'], 'decisões de nomeação do órgão (SECTI e SEDEICS-CTI) desde ' . $desde],
            ['Exonerações', $m['pessoal']['exoneracao'], 'decisões de exoneração do mesmo recorte'],
            ['Conferidas por pessoa', $m['pessoal']['conferido'], 'só o conferido entra em relatório'],
        ]],
        ['5', 'Decisões e vencimentos dos 100 primeiros dias de 2027', 'sim', 'Saem dos mesmos prazos dos extratos.', [
            ['Processos que vencem em ' . $cem, $m['cem_dias'], 'último instrumento de cada processo'],
        ]],
        ['6', 'Inventário', 'parcial', 'Contratos e convênios vêm dos extratos. Recursos humanos, só na parte de cargos em comissão.', [
            ['Contratos e convênios publicados', $t('contrato', 'extratos') + $t('convenio', 'extratos'), 'extratos de contrato e de convênio (aditivos à parte)'],
        ]],
        ['8', 'Receitas e despesas', 'parcial', 'Os decretos de crédito suplementar trazem valores por natureza de despesa. Execução orçamentária não vem do Diário.', [
            ['Decretos de crédito suplementar', $m['credito_decretos'], 'matérias do tipo Decreto que citam crédito suplementar'],
            ['Linhas de crédito lidas', $m['credito_linhas'], 'valores por natureza de despesa já extraídos, em ' . $n($m['credito_atos']) . ' atos'],
        ]],
        ['2, 3, 4 e 7', 'Execução física e financeira, projetos, sistemas e riscos', 'nao', 'Não vêm do Diário.', []],
    ],
    '07 — Judicial e controle' => [
        ['5 e 6', 'Acordos, termos de cooperação e situação das normas', 'parcial', 'Termos de cooperação saem nos extratos; o status de cada norma (em vigor, alterada, revogada) é detectado por regra automática e está marcado assim no portal.', [
            ['Termos de cooperação, fomento e outros', $t('outros', 'instrumentos'), 'os mesmos instrumentos "outros" do ofício 06'],
        ]],
        ['1 a 4', 'Ações judiciais, precatórios, TCE/TCU e auditorias', 'nao', 'Praticamente nada vem do Diário: depende da PGE, da área jurídica e do controle interno.', []],
    ],
    '08 — Serviços e metas' => [
        ['4 e 6', 'Vencimentos de convênios e acordos com municípios', 'parcial', 'Aparecem nos extratos, no mesmo cálculo de vigência do ofício 06.', [
            ['Convênios com vigência calculada', $t('convenio', 'instrumentos'), 'instrumentos de convênio (todos têm fim calculado quando o extrato informa prazo)'],
        ]],
        ['1, 2, 3 e 5', 'Serviços essenciais, metas, obras e custos de continuidade', 'nao', 'Não vêm do Diário.', []],
    ],
];
// O guia: o que o portal já mostra e o que falta construir, por item. Chave: número do ofício + item.
$guia = [
    '06/1' => ['Página Prazos lista os instrumentos com partes, objeto e vigência; a busca filtra por tipo e entidade.', 'Página de contratos por processo SEI (original e aditivos juntos), com valor e partes, e exportação em CSV.'],
    '06/2' => ['Página Prazos: vencidos, em alerta (90 dias), no ano e depois, por entidade.', 'Janela escolhida pelo usuário; separar contrato de estágio e de convênio.'],
    '06/4' => ['Só pela busca por texto.', 'Ler as designações de fiscal (quem, de qual contrato) e ligar ao contrato. Hoje é só estimativa.'],
    '06/5' => ['Só pela busca por texto.', 'Marcar dispensa, inexigibilidade e rescisão como tipo de ato e ligar ao processo do contrato.'],
    '02/1' => ['Observatório de pessoal (restrito): fila de conferência, ficha por pessoa, CSV. A tabela de titulares da pasta existe.', 'Conferir os candidatos; página de quem comandou a pasta e com que nome em cada época.'],
    '02/5' => ['Página Prazos, no recorte de datas.', 'Recorte fixo dos 100 primeiros dias, com decisões e vencimentos juntos.'],
    '02/6' => ['Prazos e a página da SECTI mostram partes do inventário, separadas.', 'Inventário único por entidade: contratos, convênios e cargos em comissão.'],
    '02/8' => ['Os valores dos decretos de crédito já estão extraídos, sem página.', 'Página de créditos por natureza de despesa e por entidade (o gráfico de fluxo planejado).'],
    '07/5 e 6' => ['Cada ato mostra o status da norma (em vigor, alterado, revogado), marcado como automático.', 'Conferir por pessoa o status das normas da SECTI; lista dos termos de cooperação.'],
    '08/4 e 6' => ['Página Prazos mostra convênios, sem separar o município.', 'Extrair o município da parte do convênio e filtrar por ele.'],
];
$selos = ['sim' => ['selo--ativo', 'O Diário responde'], 'parcial' => ['selo--alterado', 'Em parte'], 'nao' => ['selo--revogado', 'Não vem do Diário']];
?>

<header class="cabeca">
  <h1>Ofícios: o que o Diário responde</h1>
  <p class="apoio">
    Um guia para decidir o que vale pôr no portal: em cada item dos ofícios, o que o Diário Oficial traz, o que o portal já
    mostra e o que falta construir. A coluna "Volume na base" dá a ordem de grandeza (SECTI e vinculadas, de <?= e($desde) ?>
    em diante) e diz como cada número foi contado. Não é a resposta aos ofícios: são registros lidos de PDF sem valor legal.
  </p>
</header>

<?php foreach ($oficios as $titulo => $itens): ?>
<div class="quadro">
  <h2><?= e($titulo) ?></h2>
  <div class="tabela-rolante">
  <table class="tabela-atos">
    <thead>
      <tr><th scope="col">Item</th><th scope="col">O que o Diário traz</th><th scope="col">No portal hoje</th><th scope="col">O que falta para o portal</th><th scope="col">Volume na base</th></tr>
    </thead>
    <tbody>
<?php foreach ($itens as [$num, $nome, $sit, $texto, $numeros]): ?>
      <tr>
        <td><strong><?= e($num) ?></strong> — <?= e($nome) ?><br><span class="selo <?= e($selos[$sit][0]) ?>"><?= e($selos[$sit][1]) ?></span></td>
        <td><?= e($texto) ?></td>
<?php $g = $guia[substr($titulo, 0, 2) . '/' . $num] ?? null; ?>
        <td><?= $g ? e($g[0]) : '—' ?></td>
        <td><?= $g ? e($g[1]) : ($sit === 'nao' ? 'Fora do alcance do Diário: depende de outra fonte.' : '—') ?></td>
        <td>
<?php if (!$numeros): ?>
          <em>sem número: não é medido pelo Diário</em>
<?php else: foreach ($numeros as [$rotulo, $valor, $como]): ?>
          <p><strong><?= e($n((int) $valor)) ?></strong> <?= e($rotulo) ?><br><small><?= e($como) ?></small></p>
<?php endforeach; endif; ?>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endforeach; ?>

<p class="apoio">
  Como ler: <strong>extrato</strong> é uma matéria publicada; <strong>instrumento</strong> é um contrato, aditivo ou convênio listado
  nela (uma matéria pode listar vários); <strong>processo</strong> é o número SEI, que reúne o contrato e os aditivos.
  Contagem "por palavra-chave" é estimativa. Dirigentes são candidatos do observatório de pessoal, ainda sem conferência.
</p>
<?php
$conteudo = ob_get_clean();
$titulo = 'Ofícios';
$larga = true;
require dirname(__DIR__) . '/layout.php';
