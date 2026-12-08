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
exit($falhas ? 1 : 0);
