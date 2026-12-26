<?php
/** Apresentação documental: não calcula evidência nem cria fontes. Painel restrito. */
declare(strict_types=1);

function pn_evidencia_sinal(string $tipo): string
{
    $sinais = [
        'fato' => ['Fato observado', '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>'],
        'pista' => ['Pista', '<path d="M12 3 21 12 12 21 3 12Z"/><path d="M12 8v5m0 3v1"/>'],
        'anotacao' => ['Anotação', '<path d="M4 5h16v14H4zM7 9h10M7 13h6"/>'],
        'ausencia' => ['Sem achado no recorte', '<circle cx="12" cy="12" r="9"/><path d="M7 12h10"/>'],
        'proximo' => ['Próximo passo', '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>'],
    ];
    if (!isset($sinais[$tipo])) {
        return '';
    }
    [$nome, $desenho] = $sinais[$tipo];
    return '<span class="evidencia-sinal evidencia-sinal--' . e($tipo) . '">'
        . '<svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
        . $desenho . '</svg><span>' . e($nome) . '</span></span>';
}

function pn_evidencia_proximo(array $roteiro): string
{
    $campos = [1 => 'Documento a conferir.', 2 => 'Onde consultar.'];
    $linhas = '';
    foreach ($campos as $i => $rotulo) {
        $valor = $roteiro[$i] ?? null;
        if (is_string($valor) && trim($valor) !== '') {
            $linhas .= '<div><dt>' . e($rotulo) . '</dt><dd>' . e($valor) . '</dd></div>';
        }
    }
    $alternativa = $roteiro[0] ?? null;
    $explicacao = is_string($alternativa) && trim($alternativa) !== ''
        ? '<p><strong>Possível explicação a conferir.</strong> ' . e($alternativa) . '</p>' : '';
    if ($linhas === '' && $explicacao === '') {
        return '';
    }
    return '<div class="evidencia-proximo"><p class="evidencia-proximo__titulo">' . pn_evidencia_sinal('proximo') . '</p>'
        . ($linhas !== '' ? '<dl class="evidencia-proximo__dados">' . $linhas . '</dl>' : '') . $explicacao . '</div>';
}

function pn_evidencia_raridade(array $raridade): string
{
    [$n, $m, $pct] = $raridade;
    $pctTexto = e(number_format($pct, 1, ',', '.')) . '%';
    $universo = e(number_format($n, 0, ',', '.')) . ' de ' . e(number_format($m, 0, ',', '.')) . ' fornecedores';
    return '<div class="evidencia-raridade"><p class="evidencia-raridade__numero"><span class="apoio">Raridade</span><strong>'
        . ($m > 0 ? $pctTexto : 'Não aferível') . '</strong></p><p class="evidencia-raridade__recorte"><strong>' . $universo
        . '</strong> com contrato no SIGA desde 2019.</p><p class="evidencia-raridade__limite apoio">Frequência no recorte, não irregularidade.'
        . ($m <= 0 ? ' Denominador vazio: frequência não aferível. O percentual convencional da regra não é uma frequência medida.' : '') . '</p></div>';
}

function pn_evidencia_legenda(string $metodo, string $aviso, bool $completa = false): string
{
    return '<details class="evidencia-metodo"' . ($completa ? ' open' : '') . '><summary><svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10v2"/></svg> Entenda este sinal</summary>'
        . '<p>' . e($aviso) . '</p><p>' . pn_evidencia_sinal('pista') . ' Pistas de uma mesma família contam uma única família; '
        . pn_evidencia_sinal('anotacao') . ' não conta para convergência. A raridade mede frequência no recorte, não irregularidade. Um sinal pode ter explicação legítima.</p>'
        . '<p>' . e($metodo) . ' <a href="/painel/manual">Consulte o método no manual</a>.</p></details>';
}
