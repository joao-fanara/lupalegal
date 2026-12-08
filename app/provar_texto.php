<?php
/**
 * Prova as duas funções que arrumam texto para a tela.
 *
 *     php app/provar_texto.php
 *
 * São as únicas duas do portal que decidem alguma coisa sobre o conteúdo, e as
 * duas erram do mesmo jeito se erradas: em silêncio, deixando a página feia sem
 * nada estourar. Por isso a prova é aqui e não no olho.
 *
 * Nenhuma das duas toca o banco nem a rede, então este arquivo roda sozinho.
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$falhas = 0;

function checa(string $oque, mixed $obtido, mixed $esperado): void
{
    global $falhas;
    if ($obtido === $esperado) {
        echo "  ok    $oque\n";
        return;
    }
    $falhas++;
    echo "  FALHA $oque\n";
    echo "        esperado: " . var_export($esperado, true) . "\n";
    echo "        obtido:   " . var_export($obtido, true) . "\n";
}

echo "resumo()\n";

// O caso que motivou a função: o preâmbulo em caixa alta já está nas colunas de
// órgão e de espécie, e não pode gastar as duas linhas de resumo.
checa(
    'corta o preâmbulo em caixa alta',
    resumo("SECRETARIA DE ESTADO DE POLÍCIA MILITAR\nDIRETORIA GERAL DE SAÚDE\nDESPACHO DO ORDENADOR DE DESPESAS\nAUTORIZO a despesa referente à aquisição de material."),
    'AUTORIZO a despesa referente à aquisição de material.'
);

checa(
    'acento em caixa alta não conta como minúscula',
    resumo("EXTRATO DE TERMO ADITIVO\nINSTRUMENTO: Termo nº 1/2026."),
    'INSTRUMENTO: Termo nº 1/2026.'
);

// Matéria que é só tabela ou só nomes: sem esta saída, a linha ficaria vazia.
checa(
    'sem nenhuma minúscula, devolve o texto mesmo assim',
    resumo("UO SIGLA FR ORÇAMENTO\n06010 GSI 1.500.100"),
    'UO SIGLA FR ORÇAMENTO 06010 GSI 1.500.100'
);

checa('texto nulo vira string vazia', resumo(null), '');
checa('texto só de espaço vira string vazia', resumo("   \n  "), '');
checa(
    'corta na largura pedida',
    resumo("Uma frase bem mais comprida do que a largura pedida aqui.", 20),
    'Uma frase bem mais…'
);
checa(
    'espaço repetido vira um só',
    resumo("PORTARIA\nfoi   deferido   o   pedido"),
    'foi deferido o pedido'
);

echo "\nparagrafos()\n";

// A quebra de coluna do Diário cai no meio da frase. Só isso se junta.
checa(
    'junta a linha que começa em minúscula',
    paragrafos("AUTORIZO a despesa referente à\naquisição de material de consumo."),
    ['AUTORIZO a despesa referente à aquisição de material de consumo.']
);

checa(
    'não junta o que começa em maiúscula',
    paragrafos("Art. 1º - Fica instituído o programa.\nArt. 2º - Esta Resolução entra em vigor."),
    ['Art. 1º - Fica instituído o programa.', 'Art. 2º - Esta Resolução entra em vigor.']
);

checa(
    'não junta item de lista numerado',
    paragrafos("São beneficiários:\n1 - o servidor efetivo;\n2 - o pensionista."),
    ['São beneficiários:', '1 - o servidor efetivo;', '2 - o pensionista.']
);

checa('texto nulo não dá parágrafo nenhum', paragrafos(null), []);
checa('linha em branco não vira parágrafo', paragrafos("Primeira.\n\n\nSegunda."), ['Primeira.', 'Segunda.']);

echo "\norgao_curto()\n";

// O papel da sigla da UFF: o que distingue uma pasta da outra.
checa('tira "Secretaria de Estado de"', orgao_curto('Secretaria de Estado de Polícia Militar'), 'Polícia Militar');
checa('tira "Secretaria de Estado da"', orgao_curto('Secretaria de Estado da Casa Civil'), 'Casa Civil');
checa('tira "Secretaria de Estado do"', orgao_curto('Secretaria de Estado do Ambiente e Sustentabilidade'), 'Ambiente e Sustentabilidade');
checa('não mexe no que não é secretaria', orgao_curto('Controladoria Geral do Estado'), 'Controladoria Geral do Estado');
checa('caixa alta vira caixa normal', orgao_curto('ATOS DO PODER EXECUTIVO'), 'Atos do poder executivo');
checa('vazio vira travessão', orgao_curto(''), '—');

echo "\nrotulo_legivel()\n";

checa('fórmula vira caixa normal', rotulo_legivel('ATO DO SECRETÁRIO'), 'Ato do secretário');
checa('hífen não atrapalha', rotulo_legivel('DESPACHOS DO DIRETOR-GERAL'), 'Despachos do diretor-geral');
// Uma palavra fora da fórmula e o rótulo fica como o Diário publicou. Caixa
// baixa às cegas transformaria a sigla em "ccerj".
checa('sigla desconhecida preserva tudo', rotulo_legivel('DESPACHO DO PRESIDENTE DA CCERJ'), 'DESPACHO DO PRESIDENTE DA CCERJ');
checa('o que já tem minúscula fica', rotulo_legivel('Decisão proferida na Sessão'), 'Decisão proferida na Sessão');

echo "\njanela_paginas()\n";

checa('poucas páginas: todas', janela_paginas(2, 4), [1, 2, 3, 4]);
checa('no meio: pontas, vizinhas e reticências', janela_paginas(50, 2504), [1, null, 49, 50, 51, null, 2504]);
checa('na primeira', janela_paginas(1, 2504), [1, 2, null, 2504]);
checa('na última', janela_paginas(2504, 2504), [1, null, 2503, 2504]);
checa('uma página só', janela_paginas(1, 1), [1]);

echo "\nfiltros_da_busca()\n";

$f = filtros_da_busca(['q' => '  decreto ', 'natureza' => 'inventada', 'ano' => '2024',
    'orgao' => 'secti', 'dir' => 'asc', 'status' => 'Revogado']);
checa('apara o termo', $f['q'], 'decreto');
checa('natureza fora da lista vira vazio', $f['natureza'], '');
checa('ano de quatro algarismos fica', $f['ano'], '2024');
checa('órgão em forma de slug fica', $f['orgao'], 'secti');
checa('vigência conhecida fica', $f['status'], 'Revogado');
checa('direção conhecida fica', $f['dir'], 'asc');
$f = filtros_da_busca(['ano' => '24', 'orgao' => 'SECTI; DROP', 'q' => ['x']]);
checa('ano malformado vira vazio', $f['ano'], '');
checa('órgão fora da forma vira vazio', $f['orgao'], '');
checa('parâmetro em lista não quebra', $f['q'], '');
checa('filtro ausente vira vazio', $f['tipo'], '');

echo "\nperiodos_de_titulares()\n";

$p = periodos_de_titulares([
    ['2023-01-01', 'SECTI', 'Sergio Luiz Castro Azevedo Filho', 0],
    ['2023-02-01', 'SECTI', 'Sergio Luiz Costa Azevedo Filho', 0],
    ['2023-02-02', 'SECTI', 'Sergio Luiz Costa Azevedo Filho', 0],
    ['2023-03-01', 'SECTI', 'Mauro Azevedo Neto', 0],
    ['2026-08-03', null, null, 0],
    ['2026-08-04', null, null, 0],
    ['2026-08-05', null, null, 0],
    ['2026-08-06', null, null, 0],
    ['2026-09-01', null, null, 0],
]);
checa('três períodos', count($p), 3);
checa('erro de grafia do Diário não abre período', [$p[0]['inicio'], $p[0]['fim']], ['2023-01-01', '2023-02-02']);
checa('fica a última grafia, a retificada', $p[0]['titular'], 'Sergio Luiz Costa Azevedo Filho');
checa('troca de titular abre período', $p[1]['titular'], 'Mauro Azevedo Neto');
checa('capa sem a pasta vira lacuna explícita', [$p[2]['pasta'], $p[2]['inicio'], $p[2]['fim']], [null, '2026-08-03', '2026-09-01']);
$p = periodos_de_titulares([['2020-01-01', 'SECTI', 'Fulano', 0], ['2020-02-01', 'SECTI', 'Fulano', 1]]);
checa('interinidade abre período', count($p), 2);
$p = periodos_de_titulares([
    ['2019-11-01', 'SECTI', 'Fulano', 0], ['2019-11-04', null, null, 0], ['2019-11-05', 'SECTI', 'Fulano', 0],
]);
checa('capa isolada que não leu a pasta não abre lacuna', [count($p), $p[0]['fim']], [1, '2019-11-05']);
$p = periodos_de_titulares([
    ['2023-01-12', 'SECTI', 'Sergio Luiz Costa Azevedo Filho', 0],
    ['2023-01-13', 'SECTI', 'Mauro Azevedo Neto', 0],
    ['2023-01-16', 'SECTI', 'Sergio Luiz Costa Azevedo Filho', 0],
    ['2023-02-10', 'SECTI', 'Mauro Azevedo Neto', 0],
    ['2023-02-13', 'SECTI', 'Mauro Azevedo Neto', 0],
]);
checa('capa isolada com outro titular entra no período que a cerca', [count($p), $p[0]['inicio'], $p[0]['fim']], [2, '2023-01-12', '2023-01-16']);
checa('a troca real continua', [$p[1]['titular'], $p[1]['inicio']], ['Mauro Azevedo Neto', '2023-02-10']);
$p = periodos_de_titulares([
    ['2023-01-12', 'SECTI', 'Fulano', 0], ['2023-01-13', 'SECTI', 'Beltrano', 0], ['2023-01-16', 'SECTI', 'Ciclano', 0],
]);
checa('titulares diferentes dos dois lados não se juntam', count($p), 3);
$p = periodos_de_titulares([
    ['2023-01-01', 'SECTI', 'Sergio Luiz Castro Azevedo Filho', 0],
    ['2023-01-02', 'SECTI', 'Sergio Luiz Castro Azevedo Filho', 0],
    ['2023-01-03', 'SECTI', 'Sergio Luiz Castro Azevedo Filho', 0],
    ['2023-01-05', 'SECTI', 'Sergio Luiz Costa Azevedo Filho', 0],
]);
checa('a retificação vence a grafia mais frequente', [count($p), $p[0]['titular']], [1, 'Sergio Luiz Costa Azevedo Filho']);
$lacuna = array_map(static fn ($d) => ["2026-08-0$d", null, null, 0], range(3, 7));
$p = periodos_de_titulares(array_merge([['2026-07-31', 'SECTI', 'Fulana', 0]], $lacuna));
checa('cinco edições seguidas sem a pasta são lacuna', [count($p), $p[1]['pasta']], [2, null]);
checa('lacuna no fim não é período aberto', [$p[0]['aberto'], $p[1]['aberto']], [false, false]);
$p = periodos_de_titulares([
    ['2026-09-17', 'SECTI', 'Fulano', 0], ['2026-09-25', 'SECTI', 'Fulano', 0],
]);
checa('o período mais recente fica aberto: a última capa lida não é fim de mandato', $p[0]['aberto'], true);
$p = periodos_de_titulares([
    ['2023-01-01', 'SECTI', 'Fulano', 0], ['2023-03-01', 'SECTI', 'Beltrano', 0],
]);
checa('só o último abre; o anterior tem fim', [$p[0]['aberto'], $p[1]['aberto']], [false, true]);

echo "\nAcervo::ondeEntidade()\n";

// A lista da Casa Civil de 06/11/2026 nomeou dois superintendentes da SECTI e
// ficou `subcon`: o filtro "SECTI" tem de levar as subsecretarias.
[$sql] = Acervo::ondeEntidade('secti');
foreach (['secti', 'subsis', 'subcon', 'subinov'] as $sigla) {
    checa("SECTI inclui $sigla", str_contains($sql, "'$sigla'"), true);
}
checa('vinculada continua sozinha', Acervo::ondeEntidade('faperj'), ['a.entidade_sistema = :entidade', ['entidade' => 'faperj']]);
// A lista do Governador que nomeia a secretária fica "cecierj": com cargo, entra pela tabela ato_entidade_cargo.
[$sql, $par] = Acervo::ondeEntidade('secti', true);
checa('com cargo, a SECTI olha também ato_entidade_cargo', [str_contains($sql, 'ato_entidade_cargo'), $par], [true, ['entidade_cargo' => 'secti']]);
[$sql, $par] = Acervo::ondeEntidade('faperj', true);
checa('com cargo, vinculada usa dois parâmetros distintos', $par, ['entidade' => 'faperj', 'entidade_cargo' => 'faperj']);

echo "\nselo_de_vigencia()\n";

// "Vigente" era o valor padrão da coluna, e aparecia em 450 mil atos, inclusive
// despacho e extrato, que não têm vigência. O selo diz só o que se sabe.
$norma = ['tipo' => 'Decreto', 'numero' => '50.435'];
checa('revogada: o selo diz Revogado', selo_de_vigencia($norma + ['status' => 'Revogado'])['texto'], 'Revogado');
checa('alterada: o selo diz Alterado', selo_de_vigencia($norma + ['status' => 'Alterado'])['texto'], 'Alterado');
checa('norma sem relação não é "Vigente"',
    selo_de_vigencia($norma + ['status' => 'Ativo'])['texto'], 'Sem alteração registrada no acervo');
checa('despacho sem número não tem selo',
    selo_de_vigencia(['status' => 'Ativo', 'tipo' => null, 'numero' => null, 'rotulo' => 'DESPACHO']), null);
checa('tipo sem número não tem selo',
    selo_de_vigencia(['status' => 'Ativo', 'tipo' => 'Portaria', 'numero' => '']), null);
checa('revogação vale mesmo sem número',
    selo_de_vigencia(['status' => 'Revogado', 'tipo' => null, 'numero' => null])['texto'], 'Revogado');

echo "\n";
if ($falhas > 0) {
    echo "$falhas prova(s) reprovada(s).\n";
    exit(1);
}
echo "tudo passou\n";
