<?php
/** Prova a lógica de app/Ploa.php sem banco: critério de nome, série entre anos e colunas. */
declare(strict_types=1);
require dirname(__DIR__) . '/app/Ploa.php';

$falhas = 0;
function validar(string $nome, bool $ok): void { global $falhas; if (!$ok) { $falhas++; } echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; }

// Critério do nome: só grafia não conta; troca de palavras conta.
validar('"de Cidades" e "das Cidades" são o mesmo nome', Ploa::mesmoNome('Secretaria de Estado de Cidades', 'Secretaria de Estado das Cidades'));
validar('acento, maiúsculas e pontuação não contam', Ploa::mesmoNome('Fundação Centro, Pesquisa', 'FUNDACAO CENTRO PESQUISA'));
validar('Administração Penitenciária e Polícia Penal são nomes diferentes', !Ploa::mesmoNome('Secretaria de Estado de Administração Penitenciária', 'Secretaria de Estado de Polícia Penal'));

$a = fn (string $c, string $n, int $t): array => ['codigo' => $c, 'nome' => $n, 'total' => $t];
$serie = Ploa::montarSerie([
    2024 => [$a('1', 'Cidades', 10), $a('2', 'Administração Penitenciária', 100), $a('3', 'Só no começo', 5)],
    2025 => [$a('1', 'das Cidades', 20), $a('2', 'Administração Penitenciária', 150), $a('3', 'Só no começo', 6)],
    2026 => [$a('1', 'das Cidades', 30), $a('2', 'Administração Penitenciária', 200)],
    2027 => [$a('1', 'das Cidades', 60), $a('2', 'Polícia Penal', 210), $a('4', 'Novo', 7)],
], 2027);
$por = array_column($serie, null, 'codigo');
validar('ordena pelo valor do ano escolhido, quem não existe nele por último', array_column($serie, 'codigo') === ['2', '1', '4', '3']);
validar('mudança só de grafia não mostra o nome antigo', $por['1']['nome'] === 'das Cidades');
validar('mudança de nome relevante mostra o nome antigo e o último ano com ele', $por['2']['nome'] === 'Polícia Penal (até 2026: Administração Penitenciária)');
validar('ano sem o item é null e o item que acabou fica com a variação até o último ano em que existe', $por['3']['valores'][2027] === null && $por['3']['primeiro'] === 2024 && $por['3']['ultimo'] === 2025 && round($por['3']['variacao'], 1) === 20.0);
validar('item que só existe num ano não tem variação', $por['4']['variacao'] === null && $por['4']['primeiro'] === 2027);
validar('variação do primeiro ao último ano em que existe', round($por['1']['variacao'], 1) === 500.0);

// Colunas: uma por item, com o valor em texto e o aria-label com todos os valores.
$svg = Ploa::colunas([['rotulo' => '2024', 'tesouro' => 3000000000, 'outras' => 1000000000], ['rotulo' => '2025', 'tesouro' => 6000000000, 'outras' => 0]], 'Totais: 2024, R$ 4,00 bi; 2025, R$ 6,00 bi.');
validar('colunas: duas colunas, valores em cima e rótulos embaixo, sem estilo em linha', substr_count($svg, 'class="ploa-t"') === 2 && str_contains($svg, 'R$ 4,00 bi') && str_contains($svg, '>2025<')
    && str_contains($svg, 'aria-label="Totais:') && !str_contains($svg, 'style='));

// Dados reais: os anos do repositório entram, e o arquivo -secti não é tomado por um ano.
$anos = array_keys(Ploa::anos());
$ordenados = $anos; sort($ordenados);
validar('os anos do repositório vêm ordenados, sem repetir e sem o ploa-AAAA-secti', $anos && $anos === $ordenados && !in_array(0, $anos, true) && count(Ploa::anos()) === count(glob(Ploa::pasta() . '/ploa-[0-9][0-9][0-9][0-9].json')));

// Etapas: proposta e aprovado pela Alerj, sem misturar com a proposta por órgão.
$et = Ploa::etapas(2027);
$prop = $et['etapas'][0] ?? null; $apr = $et['etapas'][1] ?? null;
validar('etapas de 2027: proposta igual ao total de ploa-2027.json, aprovado e déficits exatos', $prop && $apr && $prop['valores']['despesa'] === Ploa::anos()[2027]['total']
    && $apr['valores']['despesa'] === 138578707381 && $apr['valores']['receita_liquida'] === 126292656477
    && $apr['valores']['deficit'] === 12286050904 && $prop['valores']['deficit'] === 13980234238);
validar('diferença com sinal', $prop && $apr && Ploa::diferenca($prop['valores']['despesa'], $apr['valores']['despesa']) === '+R$ 206.117.933' && Ploa::diferenca(5, 3) === '−R$ 2' && Ploa::diferenca(3, 3) === 'R$ 0');
validar('sem anexo oficial, o aprovado não tem valor por órgão e não vira lei sancionada', $apr && $apr['orgaos'] === null && array_column($et['etapas'], 'id') === ['proposta', 'aprovada']);
validar('ano sem arquivo de etapas devolve null', Ploa::etapas(2026) === null);
$cru = json_decode((string) file_get_contents(Ploa::pasta() . '/ploa-2027-etapas.json'), true);
$errado = $cru; $errado['etapas'][1]['valores']['despesa']++;
validar('total que não fecha não é mostrado', Ploa::validarEtapas($errado) === null);
$comOrgaos = function (int $total, int $uo) use ($cru): ?array {
    $cru['etapas'][1]['orgaos'] = [['codigo' => '1', 'nome' => 'Órgão', 'total' => $total, 'uos' => [['codigo' => '11', 'nome' => 'UO', 'total' => $uo]]]];
    return Ploa::validarEtapas($cru)['etapas'][1]['orgaos'];
};
validar('detalhamento por órgão só passa se fecha com a despesa e com as UOs', $comOrgaos(138578707381, 138578707381) !== null && $comOrgaos(138578707380, 138578707380) === null && $comOrgaos(138578707381, 5) === null);
exit($falhas ? 1 : 0);
