<?php
/** Orientações contextuais editoriais, sem cálculo de risco, acesso a dados, API ou IA. */
declare(strict_types=1);

function pn_callout_investigar(string $tipo): string
{
    // Um catálogo fechado. Só emitimos orientações quando a view já exibe o respectivo contexto.
    $guias = [
        'sancao' => ['Confira a vigência da sanção', 'Confira o período de efeito da sanção. Se houver contrato, compare com a data de assinatura.', 'Abra o registro oficial, confira o CNPJ completo, as datas e o alcance da medida. Uma sanção posterior ou de alcance distinto pode não se aplicar ao contrato.', '#c-san', 'Ver sanções'],
        'tce' => ['Leia o inteiro teor da decisão', 'Identifique se a empresa é citada, parte do processo ou destinatária de uma medida.', 'Confira o dispositivo, a data e a situação do processo. Uma menção no voto não equivale a uma sanção.', '#c-tce', 'Ver decisões'],
        'grafo' => ['Escolha uma relação e confira a origem', 'Comece pelo tipo de vínculo e confronte a fonte, o identificador e a data.', 'Um endereço ou contato compartilhado pode ter explicação legítima. O quadro societário atual não demonstra, sozinho, vínculo vigente na data de uma contratação.', null, null],
        'vigencia' => ['Reconstrua o período do contrato', 'Abra o instrumento original e os aditivos. Separe assinatura, publicação e início ou fim da vigência.', 'Compare as cláusulas de vigência e a sequência das retificações. Registre a data exata que a fonte comprovar; não deduza uma data ausente.', '#etapa-06', 'Ver roteiro'],
        'pncp' => ['Compare as versões da publicação', 'Confronte as datas do instrumento assinado e da publicação no PNCP.', 'Confira modalidade, retificações, data e número de controle. Uma divergência cadastral pode ser corrigida na origem; preserve a versão observada.', null, null],
        'preco' => ['Verifique se os preços são comparáveis', 'Confira unidade de medida, quantidade, especificação, data e condições de fornecimento.', 'Consulte o termo de referência e a pesquisa de preços antes de comparar valores. Medicamentos com concentração ou embalagem diferente não são equivalentes.', '#etapa-06', 'Ver roteiro'],
        'radar_sancao' => ['Aprofunde o eixo de sanções', 'Abra os contratos com sanção na assinatura e compare CNPJ, vigência e alcance da medida.', 'O radar mostra posição relativa entre órgãos comparáveis. Verifique cada documento e considere a quantidade de contratos do período.', null, null],
        'radar_indicio' => ['Aprofunde os fatores documentais', 'Veja os contratos com indícios e identifique quais fatores são mais frequentes no recorte.', 'Confira os documentos que sustentam os fatores. A posição relativa no radar não é uma conclusão sobre a gestão do órgão.', null, null],
        'radar_direta' => ['Aprofunde as contratações diretas', 'Examine uma amostra das dispensas e inexigibilidades e confira a justificativa da modalidade.', 'Consulte o processo, o objeto e o fundamento legal em vigor na data. A modalidade, isoladamente, não comprova irregularidade.', null, null],
        'radar_prazo' => ['Aprofunde os prazos curtos', 'Compare a vigência, a data de assinatura e o objeto dos contratos destacados.', 'Verifique o instrumento e os aditivos; objetos diferentes podem ter prazos próprios. Não trate publicação como início da vigência.', null, null],
        'radar_top5' => ['Aprofunde a concentração de fornecedores', 'Examine quais objetos e modalidades explicam a participação dos maiores fornecedores.', 'Compare contratos semelhantes, períodos e competição documentada. A concentração pode decorrer da estrutura do mercado ou de compras recorrentes.', null, null],
        'radar_empate' => ['Compare os eixos em destaque', 'Escolha um eixo com registros para conferir e abra os documentos correspondentes.', 'O percentil mede posição relativa, não probabilidade de irregularidade. Considere a base de comparação e a natureza dos contratos.', null, null],
    ];
    if (!isset($guias[$tipo])) { return ''; }
    [$titulo, $acao, $detalhe, $href, $rotulo] = $guias[$tipo];
    return '<aside class="callout-investigar" data-callout="' . e($tipo) . '" aria-label="Próximo passo de verificação">'
        . '<div class="callout-investigar__cabeca"><span class="callout-investigar__icone"><svg aria-hidden="true" focusable="false" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 1.5v2m0 17v2m10.5-10.5h-2m-17 0h-2M15.8 8.2l-2.4 5.2-5.2 2.4 2.4-5.2z"/><circle cx="12" cy="12" r=".8" fill="currentColor" stroke="none"/></svg></span>'
        . '<div class="callout-investigar__corpo"><p class="callout-investigar__sobretitulo">Próximo passo</p>'
        . '<p class="callout-investigar__titulo"><strong>' . e($titulo) . '</strong></p></div></div>'
        . '<p class="callout-investigar__acao">' . e($acao) . '</p>'
        . '<div class="callout-investigar__acoes"><details class="callout-investigar__detalhe"><summary>Como conferir <span class="callout-investigar__chevron" aria-hidden="true"></span></summary><p>' . e($detalhe) . '</p></details>'
        . ($href !== null ? '<a class="callout-investigar__link" href="' . e($href) . '">' . e($rotulo) . '<span aria-hidden="true"> →</span></a>' : '')
        . '</div></aside>';
}

/** Escolha editorial entre eixos exibidos, não nova pontuação; não se usa percentil de amostra pequena. */
function pn_callout_radar(array $eixos): string
{
    $permitidos = ['sancao','indicio','direta','prazo','top5'];
    $postos = [];
    foreach ($permitidos as $k) {
        $v = $eixos[$k] ?? null;
        if (is_array($v) && is_numeric($v['pct'] ?? null) && is_numeric($v['n'] ?? null)
            && (float) $v['pct'] > 0 && (float) $v['pct'] <= 100 && (float) $v['n'] > 0) {
            $postos[$k] = (float) $v['pct'];
        }
    }
    if (!$postos) { return ''; }
    $max = max($postos);
    $lideres = array_keys(array_filter($postos, static fn (float $p): bool => $p === $max));
    return pn_callout_investigar(count($lideres) === 1 ? 'radar_' . $lideres[0] : 'radar_empate');
}
