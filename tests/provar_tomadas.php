<?php
/**
 * Prova as funções puras de app/TomadasContas.php (classificação e trecho), sem banco.
 * A classificação é heurística; os casos abaixo são os padrões reais do Diário (2026).
 *
 *     php tests/provar_tomadas.php
 */
declare(strict_types=1);
require dirname(__DIR__) . '/app/Empresas.php';
require dirname(__DIR__) . '/app/TomadasContas.php';

$falhas = 0;
$checa = static function (string $nome, bool $ok) use (&$falhas): void { if (!$ok) { $falhas++; } echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; };

$casos = [
    ['INSTAURA tomada de contas para apuração dos fatos, identificação dos responsáveis e quantificação de um possível dano ao erário. (TITC nº 01/2026)', 'instauracao', 'TITC da auditoria é instauração'],
    ['INSTAURA TOMADA DE CONTAS ESPECIAL, DESIGNA COMISSÃO PARA CONDUÇÃO E DÁ OUTRAS PROVIDÊNCIAS.', 'especial', 'especial vence instauração'],
    ['DISPÕE SOBRE A FORMAÇÃO DE COMISSÃO PERMANENTE DE TOMADA DE CONTAS E DÁ OUTRAS PROVIDÊNCIAS.', 'comissao', 'formação de comissão permanente'],
    ['REVOGA A RESOLUÇÃO QUE MENCIONA. Art. 1º - Revogar a Resolução SES nº 2.627 ... que instaura a Tomada de Contas.', 'revogacao', 'revogação de resolução'],
    ['AVISO. A Comissão de Tomada de Contas da SES notifica a OSS Instituto Unir Saúde, CNPJ 07.554.156/0001-63.', 'aviso', 'aviso que notifica'],
    ['DESCENTRALIZA A EXECUÇÃO DE CRÉDITO ... solicitar à Unidade Descentralizada que instaure a tomada de contas, quando cabível.', 'contexto', 'competência em descentralização'],
    ['RESOLUÇÃO SES Nº 3932 DE 21 DE JANEIRO DE 2026 INSTAURA TOMADA DE CONTAS.', 'instauracao', 'instauração simples'],
    ['APROVA O REGIMENTO INTERNO DA SECRETARIA ... Art. X - propor instauração de tomada de contas.', 'contexto', 'competência em regimento'],
    ['ALTERA A RESOLUÇÃO SES 3080 ... Art. 1º - Instaurar Tomada de Contas para apurar os fatos.', 'revogacao', 'alteração de resolução'],
    ['PORTARIA CECIERJ Nº 712 ... INSTAURA TOMADA DE CONTAS, A FIM DE APURAR RESPONSABILIDADES E POSSÍVEIS DANOS AO ERÁRIO.', 'instauracao', 'instauração com designação de comissão não vira comissão'],
];
foreach ($casos as [$texto, $esperado, $rotulo]) {
    $checa('classificar: ' . $rotulo, TomadasContas::classificar($texto) === $esperado);
}

$checa('CATEGORIAS tem rótulo para todas as categorias da classificação', (static function (): bool {
    foreach (['especial', 'instauracao', 'comissao', 'revogacao', 'aviso', 'contexto'] as $c) {
        if (!isset(TomadasContas::CATEGORIAS[$c]) || !isset(TomadasContas::NO_GRAFO[$c])) { return false; }
    }
    return true;
})());

$t = TomadasContas::trecho('INSTAURA tomada de contas para apuração dos fatos, identificação dos responsáveis e quantificação de um possível dano ao erário.');
$checa('trecho devolve a menção e o contexto', str_contains($t, 'tomada de contas') && str_contains($t, 'INSTAURA'));
$checa('trecho sem menção cai no começo do texto', str_starts_with(TomadasContas::trecho('Um texto sem a expressão, apenas para teste.'), 'Um texto'));

// A posição da menção é contada em caracteres: letras acentuadas antes dela não podem empurrar o recorte para depois do termo.
$rotuloAcentos = str_repeat('ATRIBUIÇÕES DA COMISSÃO DE LICITAÇÃO E FISCALIZAÇÃO; ', 20);
$cauda = ' para apuração dos fatos.' . str_repeat(' Disposições finais e transitórias.', 20);
$t = TomadasContas::trecho($rotuloAcentos . 'INSTAURA TOMADA DE CONTAS' . $cauda);
$checa('trecho mostra a menção depois de muitas letras acentuadas', str_contains($t, 'INSTAURA TOMADA DE CONTAS'));
$checa('trecho com acentos mantém reticências e limite', str_starts_with($t, '…') && str_ends_with($t, '…') && mb_strlen($t) <= 342);
$t = TomadasContas::trecho($rotuloAcentos . 'instaura tomada de contas.');
$checa('trecho não sai vazio quando a menção fecha um texto com acentos', str_contains($t, 'instaura tomada de contas.') && !str_ends_with($t, '…'));
$semAcento = str_repeat('Texto comum sem sinal algum. ', 20) . 'Instaura tomadas de contas' . str_repeat(' fim', 200);
$checa('trecho sem acentos continua com 60 caracteres antes da menção', mb_strpos(TomadasContas::trecho($semAcento), 'tomadas de contas') === 61);

// Cabeçalhos que o extrator antigo leu como órgão (2008–2010): fora do filtro e do rótulo.
foreach ([
    '19 D.O. Ano XXXV - No- 084 - Parte I DIÁRIO OFICIAL Rio de Janeiro, sexta-feira - 15 de maio de 2009 do Estado do Rio de Janeiro',
    'D.O. 23 Ano XXXVI - No- 048 - Parte I DIÁRIO OFICIAL do Estado do Rio de Janeiro, terça-feira - 16 de março de 2010',
    'ATOS DO PODER EXECUTIVO', 'Atos do Governador', 'Atos do Interventor', 'do Estado do Rio de Janeiro', '',
] as $ruido) {
    $checa('orgaoRuido: ' . ($ruido === '' ? '(vazio)' : mb_substr($ruido, 0, 32)), TomadasContas::orgaoRuido($ruido));
}
foreach (['Controladoria Geral do Estado', 'Secretaria de Estado de Saúde', 'Fundação Departamento de Estradas de Rodagem'] as $real) {
    $checa('orgaoRuido: mantém ' . $real, !TomadasContas::orgaoRuido($real));
}

echo "\nFalhas: $falhas\n";
exit($falhas === 0 ? 0 : 1);
