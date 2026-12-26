<?php

/**
 * A porta do painel de monitoramento por link pessoal (/painel/).
 *
 * Quem tem um link válido vê tudo o que o portal sabe sobre as empresas (público e da área interna), pode marcar "em dúvida"
 * e guardar a consulta à IA. NÃO pode marcar nem desfazer falso positivo nem decidir dúvida: isso muda o score para todos e
 * fica em /interno (Empresas::marcarFalsoPositivo, revogarFalsoPositivo e decidirDuvida nunca são chamadas daqui).
 *
 * Falha fechada: sem cookie de sessão, ou com sessão cujo acesso expirou ou foi revogado, a resposta é a mesma página 403, sem
 * dizer o motivo. O link (token) entra em /painel/entrar/TOKEN, vira sessão e some da barra de endereço (303 para /painel/).
 * A validade real é a do link, relida do banco a CADA pedido: revogar vale na hora.
 *
 * Roteamento: `public/.htaccess` manda /painel/... para este arquivo; o caminho vem de REQUEST_URI.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/BeneficiosFiscais.php';
require RAIZ . '/app/Boletim.php';
require RAIZ . '/app/CaminhosBeneficios.php';
require RAIZ . '/app/Mapa.php';
require RAIZ . '/app/PainelAcesso.php';
require RAIZ . '/app/PncpPublicacao.php';
require RAIZ . '/app/Prazos.php';
require RAIZ . '/app/Emendas.php';
require RAIZ . '/app/AlerjContratos.php';
require RAIZ . '/app/AlerjLicitacoes.php';
require RAIZ . '/app/Sancionados.php';
require RAIZ . '/app/TomadasContas.php';

$debug = (bool) config_valor('debug', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

cabecalhos_de_seguranca();
header('Referrer-Policy: no-referrer');          // o endereço do painel não vai a nenhum site de fora (o do SEI, por exemplo)
header('Cache-Control: no-store, private');

// Painel em domínio próprio (painel_url): o mesmo endereço em outro host é redirecionado, com caminho e consulta (inclusive o link
// /painel/entrar/TOKEN já entregue). O host é comparado sem porta e em minúsculas.
$painelUrl = trim((string) config_valor('painel_url', ''));
if ($painelUrl !== '') {
    $hostPedido = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $hostPainel = strtolower((string) parse_url($painelUrl, PHP_URL_HOST));
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if ($hostPainel !== '' && $hostPedido !== $hostPainel && str_starts_with($uri, '/') && !str_starts_with($uri, '//')) {
        header('Location: ' . rtrim($painelUrl, '/') . $uri, true, 301);
        exit;
    }
}

$https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

function painel_sessao(bool $https): void
{
    session_cache_limiter('');   // sem isto o PHP troca o Cache-Control por "no-store, no-cache, must-revalidate"
    session_name('doerj_painel');
    // Sem `lifetime`: o cookie fecha com o navegador. Path /painel/: não vai para o resto do portal nem para /interno.
    session_set_cookie_params(['lifetime' => 0, 'path' => '/painel/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function painel_negado(): never
{
    http_response_code(403);
    ver('painel/negado');
    exit;
}

/**
 * Destino da busca única da Visão geral: CNPJ ou raiz -> busca de empresas (q); número de processo -> processo; resto -> q.
 * Só decide o destino; a busca em si é a de /painel/empresas.
 */
function painel_destino_busca(string $termo): string
{
    $termo = mb_substr(trim($termo), 0, 120);
    if ($termo === '') {
        return '/painel/empresas';
    }
    $d = strlen((string) preg_replace('/\D/', '', $termo));
    $barra = str_contains($termo, '/');
    if ($d === 14 || ($d === 8 && !$barra)) {
        return '/painel/empresas?' . http_build_query(['q' => $termo]);
    }
    if ($barra || preg_match('/^\s*(?:SEI|E-)/iu', $termo) || $d >= 10) {
        return '/painel/empresas?' . http_build_query(['processo' => mb_substr($termo, 0, 60)]);
    }
    return '/painel/empresas?' . http_build_query(['q' => $termo]);
}

/**
 * Arquivo da tela de auditoria (app/dados/auditoria, gerado por tools/auditoria_painel.py), servido só a quem tem sessão
 * do painel. O nome vem de uma lista fechada (expressão da rota); nada do pedido vira caminho. Cada tipo sai com a sua CSP:
 * o SVG não roda script, e as duas páginas do archify só rodam o próprio script embutido, sem acesso à rede nem a formulário.
 */
function painel_auditoria_arquivo(string $relativo, string $tipo, string $csp): never
{
    $arquivo = RAIZ . '/app/dados/auditoria/' . $relativo;
    if (!is_file($arquivo)) {
        http_response_code(404);
        exit('Arquivo não encontrado.');
    }
    header('Content-Type: ' . $tipo);
    header('Content-Security-Policy: ' . $csp);
    header('Content-Length: ' . (string) filesize($arquivo));
    readfile($arquivo);
    exit;
}

$caminho = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/painel/', PHP_URL_PATH) ?: '/painel', '/');
if ($caminho === '/painel/index.php') {
    $caminho = '/painel';
}
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$agente = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

$nivelBuffer = ob_get_level();
try {
    // 0. Fora de /painel (só chega aqui pelo lupalegal.rio, ver .htaccess): "/" é a tela de entrada, sem sessão e sem banco;
    // o resto é 404. Nada do portal público é servido ali.
    if ($caminho !== '/painel' && !str_starts_with($caminho, '/painel/')) {
        if ($caminho === '' && ($metodo === 'GET' || $metodo === 'HEAD')) {
            ver('painel/entrada');
        } else {
            http_response_code(404);
            ver('painel/erro', ['acesso' => null, 'mensagem' => 'Página não encontrada.', 'voltar' => ['/', 'Ir para a entrada']]);
        }
        exit;
    }

    // 1. Entrada pelo link: valida, abre a sessão e tira o token da barra de endereço. Aceita GET (/painel/entrar/TOKEN) e POST
    // do formulário da tela de entrada (campo `codigo`: o link inteiro colado ou só o código; vale o primeiro [0-9a-f]{64}).
    if (preg_match('~^/painel/entrar(?:/([^/]*))?$~D', $caminho, $m)) {
        $token = $m[1] ?? (is_string($_GET['t'] ?? null) ? $_GET['t'] : '');
        $a = $metodo === 'GET' ? PainelAcesso::entrar($token) : null;
        if ($a === null && $metodo === 'POST') {
            // Origin, quando vem, tem de ser o próprio site (esquema + host do pedido); a barreira de CSRF desta tela sem sessão.
            $origem = $_SERVER['HTTP_ORIGIN'] ?? null;
            $proprio = ($https ? 'https' : 'http') . '://' . (string) ($_SERVER['HTTP_HOST'] ?? '');
            $codigo = is_string($_POST['codigo'] ?? null) ? mb_substr($_POST['codigo'], 0, 2000) : '';
            if (($origem === null || strtolower((string) $origem) === strtolower($proprio)) && preg_match('/[0-9a-f]{64}/i', $codigo, $c)) {
                $a = PainelAcesso::entrar(strtolower($c[0]));
            }
        }
        if (!$a) {
            painel_negado();
        }
        painel_sessao($https);
        session_regenerate_id(true);
        $_SESSION = ['acesso' => (int) $a['id'], 'csrf' => bin2hex(random_bytes(32))];
        PainelAcesso::log((int) $a['id'], '/painel/entrar', $ip, $agente);   // o caminho gravado não leva o token
        header('Location: /painel/', true, 303);
        exit;
    }

    // 2. Todo o resto exige sessão cujo acesso continue válido no banco.
    if (!isset($_COOKIE['doerj_painel']) || !is_string($_COOKIE['doerj_painel'])) {
        painel_negado();
    }
    painel_sessao($https);
    $acesso = PainelAcesso::valido((int) ($_SESSION['acesso'] ?? 0));
    if (!$acesso) {
        $_SESSION = [];
        painel_negado();
    }
    $csrf = (string) ($_SESSION['csrf'] ?? '');
    if (!preg_match('/^[0-9a-f]{64}$/D', $csrf)) {
        painel_negado();
    }

    // Auditoria imutável experimental: caminho novo, somente após ACL/CSRF válidos, antes de qualquer ação POST.
    if ($caminho === '/painel/auditoria/atual' || $caminho === '/painel/auditoria/g' || str_starts_with($caminho, '/painel/auditoria/g/')) {
        require_once RAIZ . '/app/AuditoriaGeracaoRota.php';
        $uidAuditoria = config_valor('auditoria_geracoes_uid', null);
        AuditoriaGeracaoRota::atender($caminho, $metodo, config_valor('auditoria_geracoes_habilitada', false) === true,
            RAIZ . '/app/dados/auditoria', RAIZ . '/app/dados/auditoria-geracoes',
            is_int($uidAuditoria) ? $uidAuditoria : null,
            static function (AuditoriaGeracao $geracao) use ($acesso, $csrf, $caminho, $ip, $agente): string {
                // Apenas seletores públicos do catálogo no log, nunca termo q, token ou processo.
                $reg = [];
                foreach (['doc', 'area'] as $k) {
                    if (is_string($_GET[$k] ?? null) && preg_match('/^[a-z0-9-]{1,80}$/D', $_GET[$k])) $reg[$k] = $_GET[$k];
                }
                PainelAcesso::log((int) $acesso['id'], $caminho . ($reg ? '?' . http_build_query($reg) : ''), $ip, $agente);
                $nivel = ob_get_level(); ob_start();
                try {
                    ver('painel/auditoria', ['acesso'=>$acesso,'csrf'=>$csrf,'caminho'=>$caminho,'geracaoAuditoria'=>$geracao]);
                    return (string) ob_get_clean();
                } catch (Throwable $e) {
                    while(ob_get_level()>$nivel) ob_end_clean();
                    throw $e;
                }
            });
    }

    // 3. POST: só "em dúvida" e parecer da IA, com csrf da sessão do painel. Falso positivo e decisão: recusados.
    if ($metodo === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
            http_response_code(403);
            exit('Pedido recusado.');
        }
        $campo = static fn (string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        $acao = $campo('acao');
        // RF-NAR-3: a decisão do analista no resumo do contrato volta na mesma página e NÃO é gravada (sem banco, sem sessão, sem log do conteúdo).
        if ($acao === 'decisao_resumo' && $caminho === '/painel/contrato' && ($_GET['resumo'] ?? '') === '1') {
            $reg = $_GET;
            unset($reg['t'], $reg['aviso']);
            PainelAcesso::log((int) $acesso['id'], $caminho . ($reg ? '?' . http_build_query($reg) : ''), $ip, $agente);
            ver('painel/contrato', ['acesso' => $acesso, 'csrf' => $csrf, 'caminho' => $caminho]);
            exit;
        }
        if (!in_array($acao, ['duvida', 'parecer_ia', 'caminho_feedback'], true)) {
            http_response_code(403);
            exit('Este link não permite essa ação.');
        }
        $autor = PainelAcesso::autor($acesso);   // nunca um campo do formulário
        try {
            if ($acao === 'caminho_feedback') {
                CaminhosBeneficios::registrarFeedback($campo('caminho'), $campo('alvo'), $campo('chave'), $campo('resposta'), (int) $acesso['id']);
            } elseif ($acao === 'duvida') {
                Empresas::marcarDuvida($campo('alvo'), $campo('chave'), $campo('fator'), $campo('motivo'), $autor);
            } else {
                Empresas::guardarParecer($campo('alvo'), $campo('chave'), $campo('fator'), $campo('ferramenta'), $campo('parecer'), $autor, $campo('motivo'));
            }
            $codigo = 'ok';
        } catch (InvalidArgumentException $erro) {
            $codigo = 'invalido';
            $_SESSION['aviso_texto'] = $erro->getMessage();
        }
        // Volta só para dentro de /painel/ (caminho e consulta de caracteres comuns); qualquer outra coisa cai em /painel/.
        $volta = $campo('volta');
        $destino = '/painel/';
        $consulta = [];
        if (strlen($volta) <= 2000 && preg_match('~^(/painel(?:/[A-Za-z0-9_.%-]*)*)(?:\?([A-Za-z0-9_=&%.+\-\[\]]*))?$~D', $volta, $v)) {
            $destino = $v[1];
            parse_str($v[2] ?? '', $consulta);
        }
        unset($consulta['aviso'], $consulta['t']);
        $consulta['aviso'] = $codigo;
        header('Location: ' . $destino . '?' . http_build_query($consulta), true, 303);
        exit;
    }
    if ($metodo !== 'GET' && $metodo !== 'HEAD') {
        http_response_code(405);
        exit('Método não permitido.');
    }

    // Escolha do tema (claro/escuro): só grava o cookie `painel_tema` e volta para dentro de /painel. Sem JavaScript.
    if ($caminho === '/painel/tema') {
        $para = $_GET['para'] ?? '';
        $volta = is_string($_GET['volta'] ?? null) ? $_GET['volta'] : '';
        if (!in_array($para, ['claro', 'escuro'], true)) {
            http_response_code(400);
            exit('Tema inválido.');
        }
        $destino = '/painel/';
        if (strlen($volta) <= 2000 && !str_contains($volta, '//') && !str_contains($volta, '..')
            && preg_match('~^/painel(?:/[A-Za-z0-9_.%-]*)*(?:\?[A-Za-z0-9_=&%.+\-\[\]]*)?$~D', $volta)) {
            $destino = $volta;
        }
        setcookie('painel_tema', (string) $para, ['expires' => time() + 31536000, 'path' => '/painel', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
        header('Location: ' . $destino, true, 303);
        exit;
    }

    // Busca única da Visão geral: decide o destino e responde 303 para a busca de Empresas. Antes do log: o termo não é gravado.
    if ($caminho === '/painel/busca') {
        header('Location: ' . painel_destino_busca(is_string($_GET['termo'] ?? null) ? $_GET['termo'] : ''), true, 303);
        exit;
    }

    // Arquivos da auditoria (desenhos, catálogo, cobertura e páginas do archify): fora do log, como o tema; a página da auditoria entra.
    if (preg_match('~^/painel/auditoria/desenho/([a-z0-9-]{1,80})\.svg$~D', $caminho, $m)) {
        painel_auditoria_arquivo('desenhos/' . $m[1] . '.svg', 'image/svg+xml', "default-src 'none'; style-src 'unsafe-inline'");
    }
    if (preg_match('~^/painel/auditoria/(regras|cobertura|autenticacao)\.json$~D', $caminho, $m)) {
        painel_auditoria_arquivo($m[1] . '.json', 'application/json; charset=utf-8', "default-src 'none'");
    }
    if (preg_match('~^/painel/auditoria/archify/(painel-visao-geral|painel-funcoes)\.html$~D', $caminho, $m)) {
        painel_auditoria_arquivo('archify/' . $m[1] . '.html', 'text/html; charset=utf-8', "default-src 'none'; script-src 'unsafe-inline'; "
            . "style-src 'unsafe-inline'; img-src data: blob:; font-src data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    }

    // 4. Registro da página vista (sem `t`, `q` nem `processo`: termos de busca não vão para o log; podem ter nome de pessoa).
    $reg = $_GET;
    unset($reg['t'], $reg['q'], $reg['processo'], $reg['aviso']);
    PainelAcesso::log((int) $acesso['id'], $caminho . ($reg ? '?' . http_build_query($reg) : ''), $ip, $agente);

    $dados = ['acesso' => $acesso, 'csrf' => $csrf, 'caminho' => $caminho];
    if ($caminho === '/painel') {
        ver('painel/geral', $dados);
    } elseif ($caminho === '/painel/empresas') {
        ver('painel/empresas', $dados);
    } elseif ($caminho === '/painel/fluxos') {
        ver('painel/fluxos', $dados);
    } elseif ($caminho === '/painel/orgaos') {
        ver('painel/orgaos', $dados);
    } elseif (preg_match('~^/painel/orgao/([a-z0-9-]{1,200})$~D', $caminho, $m)) {
        ver('painel/orgao', $dados + ['chave' => $m[1]]);
    } elseif (preg_match('~^/painel/evento/([a-z0-9-]{1,80})$~D', $caminho, $m)) {
        ver('painel/evento', $dados + ['chave' => $m[1]]);
    } elseif ($caminho === '/painel/dossies') {
        ver('painel/dossies', $dados);
    } elseif (preg_match('~^/painel/dossies/([a-z0-9-]{1,120})$~D', $caminho, $m)) {
        ver('painel/dossies', $dados + ['slug' => $m[1]]);
    } elseif ($caminho === '/painel/contratos') {
        ver('painel/contratos', $dados);
    } elseif ($caminho === '/painel/boletim') {
        ver('painel/boletim', $dados);
    } elseif ($caminho === '/painel/prazos') {
        ver('painel/prazos', $dados);
    } elseif (preg_match('~^/painel/empresa/([A-Za-z0-9]{8}|[A-Za-z0-9]{12}\d{2})$~D', $caminho, $m)) {
        ver('painel/empresa', $dados + ['chave' => strtoupper($m[1])]);
    } elseif ($caminho === '/painel/contrato') {
        ver('painel/contrato', $dados);
    } elseif ($caminho === '/painel/pncp') {
        ver('painel/pncp', $dados);
    } elseif ($caminho === '/painel/mapa') {
        ver('painel/mapa', $dados);
    } elseif ($caminho === '/painel/como-funciona') {
        ver('painel/como-funciona', $dados);
    } elseif ($caminho === '/painel/sancionados') {
        ver('painel/sancionados', $dados);
    } elseif ($caminho === '/painel/emendas') {
        ver('painel/emendas', $dados);
    } elseif ($caminho === '/painel/alerj-contratos') {
        ver('painel/alerj-contratos', $dados);
    } elseif ($caminho === '/painel/alerj-licitacoes') {
        ver('painel/alerj-licitacoes', $dados);
    } elseif ($caminho === '/painel/tomada-de-contas') {
        ver('painel/tomada-de-contas', $dados);
    } elseif ($caminho === '/painel/inexigibilidade-em-serie') {
        ver('painel/inexigibilidade-em-serie', $dados);
    } elseif ($caminho === '/painel/relatorios') {
        $jsonRel = ($_GET['json'] ?? '') === '1' && is_string($_GET['r'] ?? null) ? Leitura::lerRelatorio((string) $_GET['r']) : null;
        if ($jsonRel !== null) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode($jsonRel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        }
        ver('painel/relatorios', $dados);
    } elseif ($caminho === '/painel/tcerj') {
        ver('painel/tcerj', $dados);
    } elseif ($caminho === '/painel/beneficios') {
        ver('painel/beneficios', $dados);
    } elseif ($caminho === '/painel/caminhos') {
        ver('painel/caminhos', $dados);
    } elseif ($caminho === '/painel/manual') {
        ver('painel/manual', $dados);
    } elseif ($caminho === '/painel/consulta-ia') {
        ver('painel/consulta-ia', $dados);
    } elseif ($caminho === '/painel/auditoria') {
        ver('painel/auditoria', $dados);
    } else {
        http_response_code(404);
        ver('painel/erro', $dados + ['mensagem' => 'Página não encontrada.']);
    }
} catch (Throwable $erro) {
    error_log((string) $erro);
    while (ob_get_level() > $nivelBuffer) {
        ob_end_clean();
    }
    http_response_code(500);
    ver('painel/erro', ['acesso' => $acesso ?? null, 'mensagem' => $debug ? $erro->getMessage() : 'Algo falhou aqui do nosso lado.']);
}
