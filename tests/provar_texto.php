<?php
/**
 * Prova Texto::legivel, classeCaixa e exibir. Não toca banco nem rede.
 *
 *     php tests/provar_texto.php
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$falhas = 0;
function checa(string $oque, mixed $obtido, mixed $esperado): void
{
    global $falhas;
    if ($obtido === $esperado) { echo "ok $oque\n"; return; }
    $falhas++;
    echo "FALHA $oque\n  esperado: " . var_export($esperado, true) . "\n  obtido:   " . var_export($obtido, true) . "\n";
}

checa('tudo maiúsculo com siglas', Texto::legivel('AQUISICAO DE MATERIAL PARA A SES E A UERJ NO RJ LTDA'), 'Aquisicao de material para a SES e a UERJ no RJ LTDA');
checa('com S/A', Texto::legivel('CONTRATACAO DA EMPRESA XYZ S/A PARA OBRAS'), 'Contratacao da empresa XYZ S/A para obras');
checa('sigla de órgão com S/A e sem vogal', Texto::legivel('SERVICOS PRESTADOS PELA CEDAE S/A E PELO DETRAN'), 'Servicos prestados pela CEDAE S/A e pelo DETRAN');
checa('número romano', Texto::legivel('REFORMA DO BLOCO II DO HOSPITAL ESTADUAL'), 'Reforma do bloco II do hospital estadual');
checa('com acento', Texto::legivel('SECRETARIA DE ESTADO DE SAÚDE'), 'Secretaria de estado de saúde');
checa('token com dígito', Texto::legivel('PREGAO 12/2026 PARA AQUISICAO DE ITEM 4B'), 'Pregao 12/2026 para aquisicao de item 4B');
checa('palavra sem vogal fica', Texto::legivel('CONTRATO COM A SRL PARA SERVICOS GERAIS'), 'Contrato com a SRL para servicos gerais');
checa('inicial maiúscula depois de ponto', Texto::legivel('FORNECIMENTO DE GAZE. ENTREGA PARCELADA EM TRES LOTES'), 'Fornecimento de gaze. Entrega parcelada em tres lotes');
checa('caixa mista fica intacta', Texto::legivel('Aquisição de material de consumo para a SES'), 'Aquisição de material de consumo para a SES');
checa('string curta fica intacta', Texto::legivel('ABCD'), 'ABCD');
checa('string vazia', Texto::legivel(''), '');
checa('classeCaixa em caixa alta', Texto::classeCaixa('OFICINA DA SERRA COMERCIO LTDA'), ' caixa-alta');
checa('classeCaixa em caixa mista', Texto::classeCaixa('Oficina da Serra Comercio Ltda'), '');
checa('classeCaixa curta', Texto::classeCaixa('ABC'), '');
checa('exibir guarda o original em title', Texto::exibir('REFORMA DO BLOCO II & ANEXO'), '<span title="REFORMA DO BLOCO II &amp; ANEXO">Reforma do bloco II &amp; anexo</span>');
checa('exibir sem troca só escapa', Texto::exibir('Compra <1>'), 'Compra &lt;1&gt;');

echo $falhas === 0 ? "\ntudo ok\n" : "\n$falhas FALHA(s)\n";
exit($falhas === 0 ? 0 : 1);
