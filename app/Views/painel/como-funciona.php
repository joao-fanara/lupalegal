<?php
/**
 * Como o painel funciona, em linguagem simples: para que serve, glossário, as duas tabelas de pesos (geradas de Empresas::PESOS e
 * PESOS_CONTRATO, nunca copiadas à mão) e o que fazer com um caso. Os cortes de nível vêm de Empresas::nivelRisco (pn_limites).
 * @var array $acesso
 */
declare(strict_types=1);
require_once __DIR__ . '/_pecas.php';
ob_start();
$l = pn_limites();
$grupos = array_map(static fn (array $g): string => implode('; ', array_map(static fn (string $k): string => Empresas::PESOS_CONTRATO[$k][1], $g)), Empresas::GRUPOS_CONTRATO);
/** Tabela de pesos: Fator, Peso, Fonte. */
$tabela = static function (array $pesos, string $legenda, string $alvo): string {
    $h = '<div class="tabela-rolagem" tabindex="0" role="region" aria-label="' . e($legenda) . ', tabela com rolagem horizontal"><table class="tabela"><caption>' . e($legenda) . '</caption>'
        . '<thead><tr><th scope="col">Fator</th><th scope="col" class="num">Peso</th><th scope="col">Fonte</th><th scope="col">Fundamento</th></tr></thead><tbody>';
    foreach ($pesos as $k => [$peso, $rotulo, $fonte]) {
        $f = Empresas::fundamento($alvo, $k);
        $r = $f['referencias'][0] ?? null;
        $fund = !$f ? '—' : e(['lei' => 'Lei', 'jurisprudencia' => 'Jurisprudência', 'auditoria' => 'Auditoria', 'estudo' => 'Estudo', 'opiniao' => 'Opinião'][$f['evidencia']] ?? $f['evidencia'])
            . ($r ? ': ' . ($r['url'] ? '<a href="' . e($r['url']) . '" rel="noopener noreferrer" target="_blank">' . e($r['ref']) . '</a>' : e($r['ref'])) : '; critério deste portal');
        $h .= '<tr><th scope="row">' . e($rotulo) . '</th><td class="num">+' . (int) $peso . '</td><td>' . e($fonte) . '</td><td>' . $fund . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
};
?>
<h1 class="titulo">Como funciona</h1>
<p class="apoio">Esta página é o resumo. O <a href="/painel/manual">manual completo</a> explica as fontes, as regras e cada fator.</p>
<section class="painel" aria-labelledby="cf-serve"><h2 id="cf-serve">Para que serve</h2>
  <p class="prosa">O painel ajuda a decidir quais empresas e contratos do Estado do Rio de Janeiro merecem verificação humana primeiro. É uma triagem: ele ordena os casos pelo número de indícios encontrados nas fontes públicas. <strong>Ele não acusa ninguém.</strong> Um indício é um motivo para olhar com atenção, nunca uma prova de irregularidade.</p>
</section>
<section class="painel" aria-labelledby="cf-glos"><h2 id="cf-glos">Glossário</h2>
  <dl class="dados dados--glossario">
    <dt>Fator</dt><dd>Um fato observado nas fontes (por exemplo, uma sanção vigente), com um peso.</dd>
    <dt>Pontuação</dt><dd>A soma dos pesos dos fatores, de 0 a 100 (acima disso, fica em 100). Em cada grupo de fatores parecidos (sanção, sucessão, sócio com nome de servidor e valor), conta só o mais grave.</dd>
    <dt>Nível de risco</dt><dd><strong>Alto</strong> a partir de <?= $l['alto'] ?> pontos <strong>e</strong> com convergência (veja abaixo), <strong>médio</strong> de <?= $l['medio'] ?> a <?= $l['alto'] - 1 ?> pontos (ou a partir de <?= $l['alto'] ?> sem convergência) e <strong>baixo</strong> abaixo de <?= $l['medio'] ?>.</dd>
    <dt>As três perguntas</dt><dd>A. Deveria ter sido licitado? B. Quem está por trás? C. Concentrou ou cresceu demais? (na empresa: fatia grande ou crescente da unidade; no contrato: cresceu além do previsto). Cada fator responde a uma delas, ou a nenhuma (contexto, como o valor contratado, que não soma pontos). O preço é uma pergunta à parte, sem letra: <em><?= e(Empresas::PERGUNTA_PRECO) ?></em> O score não compara preço.</dd>
    <dt>Convergência</dt><dd>Sinais de pelo menos duas perguntas diferentes. Para ser alto, o score precisa dela, ou de uma violação objetiva (sanção vigente na empresa; sancionada na assinatura ou emergencial irregular no contrato).</dd>
    <dt>Indício</dt><dd>Um contrato com nível alto ou médio. É um motivo para olhar, não uma prova. As doações eleitorais têm indícios próprios (A, B e D), fora da pontuação: veja <a href="#cf-doa">Doações eleitorais</a>.</dd>
    <dt>Sanção</dt><dd>Penalidade registrada no SIGA (Portal de Compras do Estado) ou na CGU (cadastros CEIS e CNEP). É um dos fatores: pesa mais quando está vigente e alcança o Estado.</dd>
    <dt>Percentil</dt><dd>Na página de um órgão, a posição da pasta entre as pastas comparáveis: 100 é a maior exposição e 0, a menor.</dd>
  </dl>
</section>
<section class="painel" aria-labelledby="cf-pesos"><h2 id="cf-pesos">Os pesos</h2>
  <p class="apoio">Os pesos são escolhas deste portal, não norma, e a lista abaixo é a que o cálculo usa hoje.</p>
  <h3 class="subtitulo">Fatores das empresas</h3>
  <p class="apoio">Dentro de cada grupo (sanção, sucessão, sócio com nome de servidor, valor) conta só o fator mais grave. A pontuação vai até 100.</p>
  <?= $tabela(Empresas::PESOS, 'Fatores das empresas', 'empresa') ?>
  <h3 class="subtitulo">Fatores dos contratos</h3>
  <p class="apoio">Em cada grupo abaixo conta só o fator mais grave:</p>
  <ul class="lista lista--fina"><?php foreach ($grupos as $g): ?><li class="apoio"><?= e($g) ?></li><?php endforeach; ?></ul>
  <?= $tabela(Empresas::PESOS_CONTRATO, 'Fatores dos contratos', 'contrato') ?>
</section>
<section class="painel" aria-labelledby="cf-aval"><h2 id="cf-aval">Por que há mais empresas avaliadas do que listadas</h2>
  <p class="prosa">A lista só traz as empresas que têm ao menos um fator. As demais foram avaliadas e não apresentaram indício. Entes da administração pública ficam de fora.</p>
</section>
<section class="painel" aria-labelledby="cf-doa"><h2 id="cf-doa">Doações eleitorais (fora da pontuação)</h2>
  <p class="prosa">A ficha da empresa mostra as doações de campanha publicadas pelo TSE nas eleições gerais do Rio de Janeiro (2014, 2018, 2022 e 2026; governador, vice, senador, deputado federal e estadual) que se ligam à empresa ou a um sócio dela. <strong>Essas doações não entram na pontuação nem no nível de risco.</strong> Doar a campanha é legal para pessoa física. Os indícios abaixo apontam coincidências que merecem verificação, não irregularidade.</p>
  <h3 class="subtitulo">Como a doação é ligada ao sócio</h3>
  <ul class="lista lista--fina">
    <li class="apoio">Pelo nome e pelos 6 dígitos centrais do CPF, os que a Receita publica no quadro de sócios. Se o mesmo nome com os mesmos 6 dígitos corresponde a mais de um CPF no TSE, a doação é descartada. Ainda assim, homônimos são possíveis.</li>
    <li class="apoio">Só conta o sócio que <strong>já era sócio na data da doação</strong>. Quem entrou depois aparece na lista, mas não gera indício.</li>
    <li class="apoio">Até 2014 as empresas podiam doar. Essas doações são ligadas pela raiz do CNPJ. A partir de 2015 é proibido (STF, ADI 4650).</li>
    <li class="apoio">Entes públicos e consórcios não recebem indício.</li>
  </ul>
  <h3 class="subtitulo">Os indícios</h3>
  <dl class="dados dados--glossario">
    <dt>A · Doação a eleito, seguida de contrato</dt><dd>O sócio, ou a própria empresa até 2014, doou a um candidato que foi eleito, e a empresa tem contrato que começou no mandato dele. Para governador e vice, vale contrato com qualquer órgão do Executivo, da posse até a posse do sucessor: 1º de janeiro do ano seguinte até a eleição de 2022 e 6 de janeiro a partir da de 2026 (Emenda Constitucional 111/2021); os eleitos em 2022 ficam até 5 de janeiro de 2027. Para deputado ou senador, só vale contrato com a secretaria que ele chefiou depois de eleito, no período em que a chefiou. O titular é identificado pelo nome na capa do Diário. Para não marcar quem sempre contratou, o contrato só conta se for o <strong>primeiro da empresa com aquele órgão depois da doação</strong> ou uma <strong>contratação direta</strong> (dispensa, inexigibilidade ou emergencial no SIGA).</dd>
    <dt>B · Doação em bloco</dt><dd>Dois ou mais sócios doaram ao mesmo candidato na mesma eleição. Foi uma forma conhecida de contornar a proibição de doação por empresa. O indício avisa quando há sobrenome em comum, entre os doadores ou com o candidato, porque pode ser uma família que apoia o candidato.</dd>
    <dt>D · Parlamentar sócio de contratada</dt><dd>Um sócio foi eleito deputado estadual, deputado federal ou senador, e a empresa tem contrato que começou no mandato (de 1º de fevereiro do ano seguinte, por 4 anos, ou 8 no caso de senador). A Constituição (art. 54) proíbe o parlamentar de ser dono ou diretor de empresa que tenha contrato com o poder público, exceto contrato de cláusulas uniformes. Em 2026 o TSE não publica o CPF do candidato, então esse ano fica de fora do D.</dd>
  </dl>
  <h3 class="subtitulo">Dado pessoal</h3>
  <p class="apoio">O nome do doador, o CPF mascarado como a Receita publica, o candidato e o valor só aparecem aqui no painel e na área interna. A ficha pública diz no máximo “doação eleitoral de sócio detectada (ano)”. O CPF completo nunca é gravado. Uso restrito à fiscalização (LGPD).</p>
</section>
<section class="painel" aria-labelledby="cf-muda"><h2 id="cf-muda">Os números mudam</h2>
  <p class="prosa">Os resultados são recalculados nos dias úteis, depois da carga do Diário, do SIGA, da CGU e do PNCP. A base da Receita chega em outro ritmo: os sócios toda semana e o cadastro completo a cada nova edição; as doações do TSE, a cada eleição. A visão geral mostra a data de cada fonte. Para citar um número num documento, anote a data do cálculo mostrada na visão geral e confira na fonte original (o Diário e o processo no SEI). O PDF do Diário obtido por este portal não tem valor legal: vale a publicação oficial.</p>
</section>
<section class="painel" aria-labelledby="cf-caso"><h2 id="cf-caso">O que fazer com um caso</h2>
  <ol class="lista lista--passos">
    <li>Abra a ficha da empresa ou do contrato e leia cada fator, com o detalhe e a fonte.</li>
    <li>Abra a publicação no Diário e o processo no SEI para conferir.</li>
    <li>Se algo parecer errado, use “Marcar como em dúvida” e escreva o motivo. O fator continua contando; quem decide é a equipe da área interna.</li>
    <li>“Preparar consulta à IA” monta um texto de apoio, sem nomes de pessoas. A IA ajuda, não decide.</li>
    <li>Use “Imprimir esta ficha” para guardar o caso. A impressão leva o seu nome e a validade do acesso.</li>
  </ol>
</section>
<?php
$conteudo = ob_get_clean();
$titulo = 'Como funciona';
require __DIR__ . '/_layout.php';
