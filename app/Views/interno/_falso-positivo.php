<?php
/**
 * ÁREA RESTRITA. Peças do registro de falsos positivos (migração 044) e do fluxo "em dúvida" (045) usadas por riscos.php e
 * contratos-risco.php: os formulários "Marcar como falso positivo" e "Marcar como em dúvida", o fator descartado (riscado, com
 * motivo, autor e data), o fator em dúvida (com o "Decidir"), o link da consulta à IA e o aviso do POST. A IA ajuda, não decide.
 * Os POSTs são tratados em public/interno/index.php (csrf, autor = usuário autenticado, PRG).
 */
declare(strict_types=1);

if (!function_exists('fp_aviso')) {
    /** Aviso de sucesso ou de erro depois do POST (PRG). */
    function fp_aviso(string $aviso): string
    {
        $texto = (string)($_SESSION['aviso_texto'] ?? '');
        unset($_SESSION['aviso_texto']);
        if ($aviso === 'ok') { return '<p class="aviso" role="status">Registro gravado.</p>'; }
        if ($aviso === 'invalido') { return '<p class="aviso aviso--revogado" role="alert">Não gravado: ' . e($texto ?: 'dados inválidos.') . '</p>'; }
        return '';
    }

    /** O endereço do painel com os filtros atuais, para voltar a ele depois do POST. */
    function fp_volta(): string
    {
        return '/interno/?' . http_build_query(array_diff_key($_GET, ['aviso' => 1]));
    }

    function fp_id(): string
    {
        static $n = 0;
        return 'fp' . ++$n;
    }

    /** "Marcar como falso positivo" de um fator de um alvo (empresa: raiz do CNPJ; contrato: chave estável). */
    function fp_marcar(string $painel, string $alvo, string $chave, string $fator, string $csrf): string
    {
        $id = fp_id();
        return '<details class="fp"><summary>Marcar como falso positivo</summary>'
            . '<form method="post" action="/interno/?p=' . e($painel) . '">'
            . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="acao" value="falso_positivo">'
            . '<input type="hidden" name="alvo" value="' . e($alvo) . '"><input type="hidden" name="chave" value="' . e($chave) . '">'
            . '<input type="hidden" name="fator" value="' . e($fator) . '"><input type="hidden" name="volta" value="' . e(fp_volta()) . '">'
            . '<p class="campo"><label for="' . $id . '">Motivo (de 15 a 1000 caracteres)</label>'
            . '<textarea id="' . $id . '" name="motivo" rows="3" required minlength="15" maxlength="1000"></textarea></p>'
            . '<button type="submit" class="botao-leve">Marcar</button></form></details>';
    }

    /** "Marcar como em dúvida": o mesmo formulário; o fator CONTINUA contando nos pontos até alguém decidir. */
    function fp_duvida(string $painel, string $alvo, string $chave, string $fator, string $csrf): string
    {
        $id = fp_id();
        return '<details class="fp"><summary>Marcar como em dúvida</summary>'
            . '<form method="post" action="/interno/?p=' . e($painel) . '">'
            . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="acao" value="duvida">'
            . '<input type="hidden" name="alvo" value="' . e($alvo) . '"><input type="hidden" name="chave" value="' . e($chave) . '">'
            . '<input type="hidden" name="fator" value="' . e($fator) . '"><input type="hidden" name="volta" value="' . e(fp_volta()) . '">'
            . '<p class="campo"><label for="' . $id . '">O que ficou em dúvida (de 15 a 1000 caracteres)</label>'
            . '<textarea id="' . $id . '" name="motivo" rows="3" required minlength="15" maxlength="1000"></textarea></p>'
            . '<p class="apoio">O fator continua contando nos pontos: dúvida não absolve.</p>'
            . '<button type="submit" class="botao-leve">Marcar como em dúvida</button></form></details>';
    }

    /** Link para preparar a consulta à IA sobre este fator deste alvo (texto sem nome de pessoa nem CPF). */
    function fp_ia(string $alvo, string $chave, string $fator): string
    {
        return ' <a class="apoio" href="/interno/?' . e(http_build_query(['p' => 'consulta-ia', 'alvo' => $alvo, 'chave' => $chave, 'fator' => $fator])) . '">Preparar consulta à IA</a>';
    }

    /** O que se faz com um fator que conta: marcar falso positivo, marcar em dúvida, consultar a IA. */
    function fp_acoes(string $painel, string $alvo, string $chave, string $fator, string $csrf): string
    {
        return fp_marcar($painel, $alvo, $chave, $fator, $csrf) . fp_duvida($painel, $alvo, $chave, $fator, $csrf) . fp_ia($alvo, $chave, $fator);
    }

    /** Fator em dúvida: selo, motivo, autor e data, o "Decidir" (falso positivo ou manter, com motivo) e a consulta à IA. $d: Empresas::descartar, 2º retorno. */
    function fp_em_duvida(string $painel, string $alvo, string $chave, string $fator, array $d, string $csrf): string
    {
        $id = fp_id();
        return '<span class="selo empresas-alerta">em dúvida</span> <span class="apoio">' . e($d['motivo']) . ' — ' . e($d['autor']) . ', ' . data_br($d['criado']) . '</span>'
            . '<details class="fp"><summary>Decidir</summary>'
            . '<form method="post" action="/interno/?p=' . e($painel) . '">'
            . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="acao" value="decidir_duvida">'
            . '<input type="hidden" name="id" value="' . (int)$d['id'] . '"><input type="hidden" name="volta" value="' . e(fp_volta()) . '">'
            . '<p class="campo"><input id="' . $id . 'a" type="radio" name="decisao" value="falso_positivo" required> <label for="' . $id . 'a">É falso positivo (o fator deixa de contar)</label><br>'
            . '<input id="' . $id . 'b" type="radio" name="decisao" value="manter"> <label for="' . $id . 'b">Manter o fator (a dúvida se encerra)</label></p>'
            . '<p class="campo"><label for="' . $id . '">Motivo da decisão (de 15 a 1000 caracteres)</label>'
            . '<textarea id="' . $id . '" name="motivo" rows="3" required minlength="15" maxlength="1000"></textarea></p>'
            . '<button type="submit" class="botao-leve">Decidir</button></form></details>' . fp_ia($alvo, $chave, $fator);
    }

    /** Fator descartado: riscado, com motivo, autor e data, e o "Desfazer". $d: retorno de Empresas::descartar. Com alvo, chave e fator, traz o link da IA. */
    function fp_descartado(string $painel, string $nome, array $d, string $csrf, string $alvo = '', string $chave = '', string $fator = ''): string
    {
        $id = fp_id();
        return '<del><strong>' . e($nome) . '</strong>: ' . e((string)$d['detalhe']) . '</del> '
            . '<span class="apoio">falso positivo: ' . e($d['motivo']) . ' — ' . e($d['autor']) . ', ' . data_br($d['criado']) . '</span>'
            . ($alvo !== '' ? fp_ia($alvo, $chave, $fator) : '')
            . '<details class="fp"><summary>Desfazer</summary>'
            . '<form method="post" action="/interno/?p=' . e($painel) . '">'
            . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="acao" value="revogar_fp">'
            . '<input type="hidden" name="id" value="' . (int)$d['id'] . '"><input type="hidden" name="volta" value="' . e(fp_volta()) . '">'
            . '<p class="campo"><label for="' . $id . '">Motivo de desfazer (de 15 a 1000 caracteres)</label>'
            . '<textarea id="' . $id . '" name="motivo" rows="3" required minlength="15" maxlength="1000"></textarea></p>'
            . '<button type="submit" class="botao-leve">Desfazer</button></form></details>';
    }
}
