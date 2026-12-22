<?php

/**
 * Front controller único. Todo o tráfego passa por aqui, via `.htaccess`.
 *
 * Roteamento por `match` e não por tabela de rotas: são poucos caminhos, e uma
 * camada de roteamento seria mais código do que o que ela organizaria.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$debug = (bool) config_valor('debug', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

cabecalhos_de_seguranca();

$caminho = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
if ($caminho === '') {
    $caminho = '/';
}

// Seção SECTI (04/12/2026): <prefixo>/<página> usa as mesmas rotas e views das páginas genéricas, com o recorte padrão 'sistema'.
// O prefixo é Acervo::SECAO_SECTI (/transparencia/secti). `$rota` é o caminho sem ele (…/secti/contratos -> /contratos); o prefixo
// sozinho é a página de histórico.
$secti = str_starts_with($caminho, Acervo::SECAO_SECTI . '/');
$rota = $secti ? substr($caminho, strlen(Acervo::SECAO_SECTI)) : $caminho;

$nivelBuffer = ob_get_level();
try {
    if ($caminho === '/api/v1/atos') {
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $r = Acervo::buscar(filtros_da_busca($_GET), $pagina);
        json([
            'total'      => $r['total'],
            'pagina'     => $pagina,
            'por_pagina' => Acervo::POR_PAGINA,
            'itens'      => array_map(
                static fn (array $a): array => $a + ['url' => '/ato/' . rawurlencode($a['id'])],
                $r['itens']
            ),
        ]);
    } elseif (str_starts_with($caminho, '/api/v1/atos/')) {
        $ato = Acervo::ato(rawurldecode(substr($caminho, strlen('/api/v1/atos/'))));
        $ato ? json(['ato' => $ato]) : json(['erro' => 'Esta matéria não está no acervo.'], 404);
    } elseif (str_starts_with($caminho, '/api/')) {
        json(['erro' => 'Endereço desconhecido. Ver /sobre.'], 404);
    } elseif ($caminho === '/') {
        ver('home');
    } elseif ($caminho === '/leis' || str_starts_with($caminho, '/leis/')) {
        require RAIZ . '/app/Leis.php';
        require RAIZ . '/app/LeisGrafo.php';
        $leis = Leis::catalogo();
        if ($caminho === '/leis') {
            $q = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 160)) : '';
            $tipo = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
            $tipo = in_array($tipo, ['ordinaria', 'complementar'], true) ? $tipo : '';
            $acervo = Leis::meta();
            $anos = array_keys($acervo['por_ano'] ?? []);
            rsort($anos);
            $ano = is_string($_GET['ano'] ?? null) ? $_GET['ano'] : '';
            $ano = in_array($ano, array_map('strval', $anos), true) ? $ano : '';
            $todos = Leis::buscar($leis, $q, $tipo, $ano);
            $total = count($todos);
            $porPagina = 50;
            $paginas = max(1, (int) ceil($total / $porPagina));
            $pagina = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);
            ver('leis', [
                'q' => $q, 'tipo' => $tipo, 'ano' => $ano, 'anos' => $anos,
                'acervo' => $acervo, 'total' => $total, 'pagina' => $pagina,
                'paginas' => $paginas, 'por_pagina' => $porPagina,
                'resultados' => array_slice($todos, ($pagina - 1) * $porPagina, $porPagina),
            ]);
        } elseif ($lei = $leis[substr($caminho, strlen('/leis/'))] ?? null) {
            ver('lei', ['lei' => Leis::carregar($lei), 'leis' => $leis]);
        } else {
            http_response_code(404);
            ver('erro', ['codigo' => 404, 'mensagem' => 'Esta lei não está no acervo piloto.']);
        }
    } elseif ($caminho === '/busca') {
        $filtros = filtros_da_busca($_GET);
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        if ($pagina > Acervo::MAX_PAGINAS) {
            http_response_code(404);
            ver('erro', ['codigo' => 404, 'mensagem' => 'A lista de resultados vai até a página ' . Acervo::MAX_PAGINAS
                . '. Para ver os atos mais antigos, inverta a ordem ou filtre por período, órgão ou tipo.']);
        } else {
        ver('busca', [
            'filtros'   => $filtros,
            'resultado' => Acervo::buscar($filtros, $pagina),
            'pagina'    => $pagina,
        ]);
        }
    } elseif (str_starts_with($caminho, '/ato/')) {
        $id = substr($caminho, strlen('/ato/'));
        $ato = Acervo::ato(rawurldecode($id));
        if (!$ato) {
            http_response_code(404);
            ver('erro', ['codigo' => 404, 'mensagem' => 'Esta matéria não está no acervo.']);
        } else {
            ver('ato', ['ato' => $ato]);
        }
    } elseif ($caminho === Acervo::SECAO_SECTI) {
        ver('secti');
    } elseif (($secti && $rota === '/ploa') || (!$secti && $caminho === '/ploa')) {
        require RAIZ . '/app/Ploa.php';
        ver($secti ? 'secti_ploa' : 'ploa', ['projeto' => Ploa::escolher($_GET['ano'] ?? null), 'anos' => array_keys(Ploa::anos())]);
    } elseif ($secti && $rota === '/historico') {
        ver('secti_historico', ['h' => Acervo::historicoSecti()]);
    } elseif ($caminho === '/secti' || str_starts_with($caminho, '/secti/')
        || (!$secti && (in_array($caminho, ['/acordos', '/creditos', '/tac', '/pessoal'], true) || str_starts_with($caminho, '/creditos/')))) {
        // Endereços antigos da SECTI (/secti, /secti/..., e as páginas que só existem para ela: /acordos, /creditos, /tac, /pessoal)
        // levam direto ao novo, com o resto do caminho e a query, sem cadeia de dois redirecionamentos.
        $consulta = $_SERVER['QUERY_STRING'] ?? '';
        $resto = str_starts_with($caminho, '/secti') ? substr($caminho, strlen('/secti')) : $caminho;
        header('Location: ' . Acervo::SECAO_SECTI . $resto . ($consulta !== '' ? '?' . $consulta : ''), true, 301);
    } elseif ($secti && $rota === '/pessoal') {
        // Data fora da forma ou inexistente vira a edição mais recente, como filtro inválido na busca.
        $pedida = is_string($_GET['data'] ?? null) ? $_GET['data'] : '';
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $pedida);
        ver('pessoal', ['data' => $d && $d->format('Y-m-d') === $pedida ? $pedida : Acervo::ultimaEdicao()]);
    } elseif ($secti && $rota === '/creditos') {
        require RAIZ . '/app/Credito.php';
        if (isset($_GET['exportar'])) {
            require RAIZ . '/app/CreditoExportacao.php';
            require RAIZ . '/app/Planilha.php';
            $tabela = $_GET['exportar'];
            $formato = $_GET['formato'] ?? 'csv';
            if (!is_string($tabela) || !in_array($tabela, CreditoExportacao::TABELAS, true)
                || !is_string($formato) || !in_array($formato, ['csv', 'xlsx'], true)) {
                http_response_code(400);
                header('Content-Type: text/plain; charset=utf-8');
                echo 'Escolha uma tabela e um formato de download válidos.';
                exit;
            }
            $dados = CreditoExportacao::tabela($tabela, $_GET);
            $agora = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
            $arquivo = $formato === 'xlsx' ? Planilha::xlsx($dados, $agora) : Planilha::csv($dados, $agora);
            header('Content-Type: ' . ($formato === 'xlsx'
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'text/csv; charset=utf-8'));
            header('Content-Disposition: attachment; filename="credito-' . $tabela . '-' . $agora->format('Ymd') . '.' . $formato . '"');
            header('Content-Length: ' . strlen($arquivo));
            header('Cache-Control: no-store');
            echo $arquivo;
            exit;
        }
        if (in_array($_GET['csv'] ?? '', ['decretos', 'linhas'], true)) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="credito-suplementar-' . $_GET['csv'] . '-' . date('Ymd') . '.csv"');
            echo Credito::csv($_GET['csv'], new DateTimeImmutable('now'));
            exit;
        }
        ver('creditos');
    } elseif ($secti && str_starts_with($rota, '/creditos/')) {
        require RAIZ . '/app/Credito.php';
        $d = Credito::decreto(rawurldecode(substr($rota, strlen('/creditos/'))));
        if (!$d) {
            http_response_code(404);
            ver('erro', ['codigo' => 404, 'mensagem' => 'Este decreto de crédito não está no acervo.']);
        } else {
            ver('credito', ['d' => $d]);
        }
    } elseif ($secti && $rota === '/acordos') {
        require RAIZ . '/app/Acordos.php';
        require RAIZ . '/app/Contratacoes.php';   // processoHtml (link do SEI); sem isto /acordos dava erro (25/11/2026)
        ver('acordos');
    } elseif ($rota === '/empresas' || (!$secti && str_starts_with($caminho, '/empresas/'))) {
        require RAIZ . '/app/Interno.php';   // cache das pastas (Empresas::linhasPastas)
        require RAIZ . '/app/Contratacoes.php';
        require RAIZ . '/app/Empresas.php';
        if ($rota === '/empresas') {
            ver('empresas', ['base' => $caminho, 'secti' => $secti]);
        } elseif ($e = Empresas::ficha(rawurldecode(substr($caminho, strlen('/empresas/'))), new DateTimeImmutable('today'))) {
            ver('empresa', ['e' => $e]);
        } else {
            http_response_code(404);
            ver('erro', ['codigo' => 404, 'mensagem' => 'Esta empresa não aparece nos contratos e licitações do acervo.']);
        }
    } elseif (in_array($rota, ['/contratos', '/licitacoes'], true)) {
        require RAIZ . '/app/Interno.php';   // cache das pastas (Empresas::linhasPastas)
        require RAIZ . '/app/Contratacoes.php';
        require RAIZ . '/app/Empresas.php';   // recorte por pasta e rótulo do órgão
        ver($rota === '/contratos' ? 'contratos' : 'licitacoes', ['base' => $caminho, 'secti' => $secti]);
    } elseif (($caminho === '/radar' || str_starts_with($caminho, '/radar/')) && config_valor('radar_url')) {
        // O radar mudou para o próprio domínio (config `radar_url`); os endereços antigos redirecionam.
        $consulta = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: ' . rtrim((string) config_valor('radar_url'), '/') . (substr($caminho, strlen('/radar')) ?: '/')
            . ($consulta !== '' ? '?' . $consulta : ''), true, 301);
    } elseif ($secti && $rota === '/tac') {
        require RAIZ . '/app/Tacs.php';
        ver('tac');
    } elseif ($rota === '/prazos') {
        require RAIZ . '/app/Interno.php';
        require RAIZ . '/app/Contratacoes.php';
        require RAIZ . '/app/Empresas.php';
        ver('prazos', ['base' => $caminho, 'secti' => $secti]);
    } elseif ($caminho === '/sobre') {
        ver('sobre');
    } else {
        // O Apache manda o 401 da pasta protegida para uma página de erro que não
        // existe como arquivo, e o .htaccess a entrega a este roteador. Sem
        // preservar o 401, a resposta virava 404 e o navegador nunca abria a janela
        // de usuário e senha (o WWW-Authenticate segue no cabeçalho).
        $protegida = ($_SERVER['REDIRECT_STATUS'] ?? '') === '401';
        http_response_code($protegida ? 401 : 404);
        ver('erro', $protegida
            ? ['codigo' => 401, 'mensagem' => 'Área restrita. Entre com o usuário e a senha da equipe.']
            : ['codigo' => 404, 'mensagem' => 'Página não encontrada.']);
    }
} catch (Throwable $erro) {
    error_log((string) $erro);
    // A view já tinha aberto o seu buffer: sem descartá-lo, a página de erro saía desenhada dentro da página (/acordos, 25/11/2026).
    while (ob_get_level() > $nivelBuffer) {
        ob_end_clean();
    }
    if (str_starts_with($caminho, '/api/')) {
        json(['erro' => $debug ? $erro->getMessage() : 'Algo falhou aqui do nosso lado.'], 500);
        exit;
    }
    http_response_code(500);
    // Em produção a mensagem do erro não vai para a tela: ela conta ao
    // visitante detalhes do servidor que não são da conta dele.
    ver('erro', [
        'codigo' => 500,
        'mensagem' => $debug ? $erro->getMessage() : 'Algo falhou aqui do nosso lado.',
    ]);
}
