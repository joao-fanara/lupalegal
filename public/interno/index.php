<?php

/**
 * A porta da área interna.
 *
 * DOIS CADEADOS. O primeiro é do servidor: esta pasta é protegida pela
 * "Privacidade de diretório" do cPanel, que pede usuário e senha antes de o PHP
 * sequer rodar. O usuário e a senha são criados lá, pelo João, e não passam por
 * este código nem pelo repositório.
 *
 * O segundo é este arquivo, e ele falha fechado: sem o servidor dizer quem
 * entrou, a página responde 403. Se a proteção do cPanel sumir — alguém a
 * desmarca, uma publicação sobrescreve o `.htaccess` desta pasta —, a área fica
 * trancada, e não aberta.
 *
 * SÓ `REMOTE_USER`. Ela é preenchida pelo Apache depois de conferir a senha. Já
 * `PHP_AUTH_USER` vem do cabeçalho que o próprio visitante manda: numa pasta sem
 * proteção, qualquer um escreveria ali o nome que quisesse e entraria.
 *
 * As rotas vão pelo `?p=`, e não por caminho: um endereço como
 * `/interno/cem-dias` não existe como arquivo, e o `.htaccess` da raiz o mandaria
 * para o portal público. Pelo `?p=`, toda requisição da área cai neste arquivo,
 * dentro da pasta protegida.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Pessoal.php';
require RAIZ . '/app/Oficios.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/CaminhosBeneficios.php';
require RAIZ . '/app/PainelAcesso.php';

$debug = (bool) config_valor('debug', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

cabecalhos_de_seguranca();
// Página interna não fica guardada em computador compartilhado nem em proxy.
header('Cache-Control: no-store, private');

$quem = (string) ($_SERVER['REMOTE_USER'] ?? $_SERVER['REDIRECT_REMOTE_USER'] ?? '');

// Sem senha só na máquina de desenvolvimento, e só se o config local pedir.
// As duas condições juntas: a chave sozinha num servidor esquecido não abre nada.
// Três condições juntas: o ambiente declarado como desenvolvimento, a chave ligada E origem local. Atrás de
// proxy reverso, REMOTE_ADDR pode ser 127.0.0.1 para tráfego externo; só `ambiente` impede o desvio em produção.
$local = config_valor('ambiente', 'producao') === 'desenvolvimento'
    && (bool) config_valor('interno_local_sem_senha', false)
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

if ($quem === '' && !$local) {
    http_response_code(403);
    ver('interno/fechado');
    exit;
}

$paineis = [
    'cem-dias'  => '100 Dias',
    'regimento' => 'Regimento × Diário',
    'pessoal'   => 'Pessoal',
    'oficios'   => 'Ofícios',
    'empresas'  => 'Empresas e vínculos',
    'relatorio' => 'Relatório para a corregedoria',
    'servidores' => 'Servidores e empresas',
    'riscos'    => 'Risco das contratadas',
    'contratos-risco' => 'Risco por contrato',
    'falsos-positivos' => 'Falsos positivos',
    'precisao'  => 'Precisão por fator',
    'retornos-caminhos' => 'Retornos dos caminhos',
    'links'     => 'Links do painel',
];
// Painéis fora do menu: abrem pelo link do fator (Empresas::pacoteIa; o texto enviado à IA não tem nome de pessoa nem CPF).
$ocultos = ['consulta-ia' => 'Consulta à IA'];
$p = (string) ($_GET['p'] ?? 'cem-dias');
if ($p === 'prazos') {
    // Os prazos ficaram públicos; o endereço antigo continua levando até eles.
    header('Location: ' . Acervo::SECAO_SECTI . '/prazos', true, 301);
    exit;
}
if (!isset($paineis[$p]) && !isset($ocultos[$p])) {
    $p = 'cem-dias';
}

if (in_array($p, ['pessoal', 'riscos', 'contratos-risco', 'falsos-positivos', 'consulta-ia', 'retornos-caminhos', 'links'], true)) {
    // Sessão só aqui, e só para guardar o token CSRF das ações de revisão (pessoal) e de falso positivo (riscos).
    // Sem isto o PHP troca o Cache-Control da página por "no-store, no-cache, must-revalidate".
    session_cache_limiter('');
    session_name('doerj_interno');
    session_set_cookie_params(['path' => '/interno/', 'httponly' => true, 'samesite' => 'Strict',
                               'secure' => !empty($_SERVER['HTTPS'])]);
    ini_set('session.use_strict_mode', '1');
    session_start();
    // Sessão e token presos ao usuário que o servidor autenticou: se o usuário mudar, a sessão é refeita.
    if (($_SESSION['usuario'] ?? null) !== ($quem ?: 'local')) {
        session_regenerate_id(true);
        $_SESSION = ['usuario' => $quem ?: 'local'];
    }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $csrf = (string) $_SESSION['csrf'];
    $aviso = '';

    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
                http_response_code(403);
                exit('Pedido recusado.');
            }
            if ($p === 'links') {
                // Links do painel por convite (PainelAcesso): criar e revogar. Quem cria é o usuário autenticado. O token só existe
                // nesta resposta: vai para a sessão e a página o mostra UMA vez (o banco guarda só o hash).
                try {
                    if (($_POST['acao'] ?? '') === 'criar_link') {
                        $_SESSION['link_novo'] = ['nome' => trim((string) ($_POST['nome'] ?? '')),
                            'token' => PainelAcesso::criar((string) ($_POST['nome'] ?? ''), (string) ($_POST['instituicao'] ?? ''), (int) ($_POST['horas'] ?? 48), $quem ?: 'local')];
                    } elseif (($_POST['acao'] ?? '') === 'revogar_link') {
                        if (!PainelAcesso::revogar((int) ($_POST['id'] ?? 0), $quem ?: 'local')) {
                            throw new InvalidArgumentException('Link inexistente ou já revogado.');
                        }
                    } else {
                        throw new InvalidArgumentException('Ação desconhecida.');
                    }
                    $codigo = 'ok';
                } catch (InvalidArgumentException $erro) {
                    $codigo = 'invalido';
                    $_SESSION['aviso_texto'] = $erro->getMessage();
                }
                header('Location: /interno/?p=links&aviso=' . $codigo, true, 303);
                exit;
            }
            if ($p !== 'pessoal') {
                // Falso positivo, dúvida e parecer da IA (Empresas::marcarFalsoPositivo, marcarDuvida, decidirDuvida, guardarParecer,
                // revogarFalsoPositivo). Autor: o usuário autenticado, nunca um campo do formulário.
                try {
                    if (($_POST['acao'] ?? '') === 'falso_positivo') {
                        Empresas::marcarFalsoPositivo((string) ($_POST['alvo'] ?? ''), (string) ($_POST['chave'] ?? ''), (string) ($_POST['fator'] ?? ''),
                            (string) ($_POST['motivo'] ?? ''), $quem ?: 'local', (string) ($_POST['amostra'] ?? ''));
                    } elseif (($_POST['acao'] ?? '') === 'conferencia') {
                        // Confirmado ou inconclusivo (071): o fator continua no score. A amostra vem do ?amostra= da página de origem.
                        Empresas::marcarConferencia((string) ($_POST['alvo'] ?? ''), (string) ($_POST['chave'] ?? ''), (string) ($_POST['fator'] ?? ''),
                            (string) ($_POST['resultado'] ?? ''), (string) ($_POST['motivo'] ?? ''), $quem ?: 'local', (string) ($_POST['amostra'] ?? ''));
                    } elseif (($_POST['acao'] ?? '') === 'duvida') {
                        Empresas::marcarDuvida((string) ($_POST['alvo'] ?? ''), (string) ($_POST['chave'] ?? ''), (string) ($_POST['fator'] ?? ''),
                            (string) ($_POST['motivo'] ?? ''), $quem ?: 'local');
                    } elseif (($_POST['acao'] ?? '') === 'decidir_duvida') {
                        Empresas::decidirDuvida((int) ($_POST['id'] ?? 0), (string) ($_POST['decisao'] ?? ''), (string) ($_POST['motivo'] ?? ''), $quem ?: 'local', (string) ($_POST['amostra'] ?? ''));
                    } elseif (($_POST['acao'] ?? '') === 'parecer_ia') {
                        Empresas::guardarParecer((string) ($_POST['alvo'] ?? ''), (string) ($_POST['chave'] ?? ''), (string) ($_POST['fator'] ?? ''),
                            (string) ($_POST['ferramenta'] ?? ''), (string) ($_POST['parecer'] ?? ''), $quem ?: 'local', (string) ($_POST['motivo'] ?? ''));
                    } elseif (($_POST['acao'] ?? '') === 'revogar_fp') {
                        Empresas::revogarFalsoPositivo((int) ($_POST['id'] ?? 0), (string) ($_POST['motivo'] ?? ''), $quem ?: 'local');
                    } else {
                        throw new InvalidArgumentException('Ação desconhecida.');
                    }
                    $codigo = 'ok';
                } catch (InvalidArgumentException $erro) {
                    $codigo = 'invalido';
                    $_SESSION['aviso_texto'] = $erro->getMessage();
                }
                // Volta só para /interno/?..., com caracteres de query comuns; qualquer outra coisa cai no próprio painel.
                $volta = (string) ($_POST['volta'] ?? '');
                if (strlen($volta) > 2000 || !preg_match('~^/interno/\?[A-Za-z0-9_=&%.+\-\[\]]*$~D', $volta)) {
                    $volta = '/interno/?p=' . $p;
                }
                parse_str(substr($volta, strlen('/interno/?')), $destino);
                unset($destino['aviso'], $destino['csv']);
                $destino['p'] = $p;
                $destino['aviso'] = $codigo;
                header('Location: /interno/?' . http_build_query($destino), true, 303);
                exit;
            }
            parse_str((string) ($_POST['volta'] ?? ''), $volta);
            $campos = [];
            foreach (Pessoal::EDITAVEIS as $k) {
                if (isset($_POST[$k]) && is_string($_POST[$k])) {
                    $campos[$k] = $_POST[$k];
                }
            }
            try {
                // Autor: sempre o usuário que o servidor autenticou, nunca um campo do formulário.
                if (($_POST['acao'] ?? '') === 'papel_anexo') {
                    Pessoal::definir_papel_do_anexo((string) ($_POST['id_ioerj'] ?? ''), (string) ($_POST['anexo'] ?? ''),
                        (string) ($_POST['papel'] ?? ''), (int) ($_POST['versao'] ?? 0),
                        (string) ($_POST['justificativa'] ?? ''), $quem ?: 'local');
                } else {
                    Pessoal::revisar((int) ($_POST['id'] ?? 0), (string) ($_POST['acao'] ?? ''),
                        (int) ($_POST['versao'] ?? 0), (string) ($_POST['justificativa'] ?? ''), $quem ?: 'local', $campos);
                }
                $codigo = 'ok';
            } catch (ConflitoDeVersao) {
                $codigo = 'conflito';
            } catch (InvalidArgumentException $erro) {
                $codigo = 'invalido';
                $_SESSION['aviso_texto'] = $erro->getMessage();
            }
            $destino = array_merge(['p' => 'pessoal'], Pessoal::filtros($volta), ['aviso' => $codigo]);
            header('Location: /interno/?' . http_build_query(array_filter($destino, static fn ($v) => $v !== '')), true, 303);
            exit;
        }
        if ($p === 'pessoal' && isset($_GET['csv'])) {
            $nome = 'pessoal-' . date('Ymd-His') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nome . '"');
            // O ID funcional só vai no arquivo se pedido (com_id=1): o CSV sai do sistema.
            echo Pessoal::csv(Pessoal::filtros($_GET), new DateTimeImmutable('now'), ($_GET['com_id'] ?? '') === '1');
            exit;
        }
        $aviso = in_array($_GET['aviso'] ?? '', ['ok', 'conflito', 'invalido'], true) ? (string) $_GET['aviso'] : '';
    } catch (Throwable $erro) {
        error_log((string) $erro);
        http_response_code(500);
        ver('erro', ['codigo' => 500, 'mensagem' => 'Algo falhou aqui do nosso lado.']);
        exit;
    }
}

if ($p === 'empresas' && isset($_GET['csv'])) {
    // Tem nome de sócio e CPF mascarado: só sai daqui, atrás das duas trancas.
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="vinculos-empresas-' . date('Ymd-His') . '.csv"');
    echo Empresas::vinculosInternoCsv(Empresas::vinculosInterno($_GET));
    exit;
}

$nivelBuffer = ob_get_level();
try {
    ver('interno/' . ($p === 'pessoal' && isset($_GET['ficha']) ? 'pessoa' : $p), ['paineis' => $paineis, 'painel' => $p, 'quem' => $quem ?: 'local'] + (isset($csrf) ? ['csrf' => $csrf, 'aviso' => $aviso] : []));
} catch (Throwable $erro) {
    error_log((string) $erro);
    // A view já tinha aberto o seu buffer: sem descartá-lo, a página de erro saía desenhada dentro do painel (25/11/2026).
    while (ob_get_level() > $nivelBuffer) {
        ob_end_clean();
    }
    http_response_code(500);
    ver('erro', [
        'codigo' => 500,
        'mensagem' => $debug ? $erro->getMessage() : 'Algo falhou aqui do nosso lado.',
    ]);
}
