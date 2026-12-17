<?php
/**
 * Prova dos caminhos de verificação de benefícios fiscais em MySQL descartável.
 *
 *     DOERJ_PORT=3307 php tests/provar_caminhos.php
 *
 * Cobre as regras determinísticas (contrato, sanção, grupo, tempo, município, licitação, valores e fontes),
 * a validação e o retorno estruturado, o roteiro e as travas de linguagem, acessibilidade e ausência de
 * efeito no score. Não usa dado pessoal real: os nomes e raízes são fictícios.
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed
{
    global $cfg;
    return $k === 'banco' ? $cfg : $padrao;
}
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/CaminhosBeneficios.php';

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void
{
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) {
        $falhas++;
    }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}
function lanca(string $nome, callable $fn): void
{
    try {
        $fn();
        checa($nome, false, true);
    } catch (InvalidArgumentException) {
        checa($nome, true, true);
    }
}
function textoProibido(string $texto): bool
{
    return (bool) preg_match('/(suspeit|fraude|corrup|il[ií]cit|crime|culpad|irregular)/iu', $texto);
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_caminhos_teste');
try {
    $pdo = Banco::pdo();
    $migracoes = glob(RAIZ . '/backend/db/[0-9]*.sql');
    sort($migracoes);
    foreach ($migracoes as $m) {
        $pdo->exec((string) file_get_contents($m));
    }

    $bf = $pdo->prepare('INSERT INTO beneficio_fiscal (chave,cnpj,raiz,nome,nome_chave,processo,legislacao,tipos,inicio,fim,status,presente,coletado_em,atualizado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,1,?,?)');
    $bf->execute(['bf-1', '30000001000100', '30000001', 'BENEFICIO SINTETICO UM', 'beneficiosinteticoum', 'SEI-1/2025', 'Lei nº 1/2025', 'Isenção', '2025-01-01', '2025-12-31', 'ENQUADRADO', '2026-12-15 10:00:00', '2026-12-15 10:00:00']);
    $bf->execute(['bf-2', '30000002000100', '30000002', 'BENEFICIO SINTETICO DOIS', 'beneficiosinteticodois', 'SEI-2/2025', 'Lei nº 1/2025', 'Isenção', '2025-01-01', '2025-12-31', 'ENQUADRADO', '2026-12-15 10:00:00', '2026-12-15 10:00:00']);
    $bf->execute(['bf-3', '30000003000100', '30000003', 'BENEFICIO SINTETICO TRES', 'beneficiosinteticotres', 'SEI-3/2025', 'Lei nº 1/2025', 'Isenção', '2025-01-01', '2025-12-31', 'ENQUADRADO', '2026-12-15 10:00:00', '2026-12-15 10:00:00']);
    $cp = $pdo->prepare('INSERT INTO beneficio_cppde (chave,planilha,linha,processo,empresa,empresa_chave,raiz,norma,resultado,municipio,renuncia,investimento,empregos,presente,coletado_em,atualizado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?)');
    $cp->execute(['cp-1', 'Teste', 2, 'SEI-1/2025', 'BENEFICIO SINTETICO UM', 'beneficiosinteticoum', '30000001', 'Lei nº 1/2025', 'Deferido', 'RIO DE JANEIRO', 1000, 500, 10, '2026-12-15 10:00:00', '2026-12-15 10:00:00']);
    $cp->execute(['cp-4', 'Teste', 3, 'SEI-4/2025', 'INCENTIVO SINTETICO QUATRO', 'incentivosinteticoquatro', '30000004', 'Lei nº 2/2025', 'Deferido', 'RIO DE JANEIRO', 900, null, null, '2026-12-15 10:00:00', '2026-12-15 10:00:00']);
    $pdo->exec("INSERT INTO empresa_vinculo (raiz_a,raiz_b,tipo,edicao) VALUES ('30000001','30000002','socio','2026-10')");
    $pdo->exec("INSERT INTO empresa_socio (raiz,nome,nome_normalizado,cpf_mascarado,qualificacao,entrada,edicao) VALUES ('30000001','SOCIO SINTETICO','socio sintetico','***123456**','Sócio','2024-12-15','2026-10')");
    $pdo->exec("INSERT INTO empresa_evento (raiz,tipo,data,edicao) VALUES ('30000001','socio_saida','2025-02-01','2026-10')");

    $sefaz = [
        ['inicio' => '2025-01-01', 'fim' => '2025-12-31', 'legislacao' => 'Lei nº 1/2025', 'tipos' => 'Isenção'],
        ['inicio' => '2024-01-01', 'fim' => null, 'legislacao' => 'Lei nº 0/2024', 'tipos' => 'Diferimento'],
    ];
    $cppde = [
        ['resultado' => 'Deferido', 'municipio' => 'RIO DE JANEIRO', 'renuncia' => 1000, 'investimento' => 500, 'empregos' => 10, 'processo' => 'SEI-1/2025', 'norma' => 'Lei nº 1/2025'],
    ];
    $beneficios = ['sefaz' => $sefaz, 'cppde' => $cppde];
    $contexto = [
        'contratos' => [['historico' => [['data_pub' => '2025-06-01', 'inicio' => '2025-06-01', 'assinatura' => '2025-05-30']], 'fim' => '2025-12-31']],
        'siga' => [['data_contratacao' => '2025-02-01', 'status' => 'Ativo']],
        'sancoes' => [['inicio' => '2025-03-01', 'fim' => '2025-04-01', 'tipo' => 'Suspensão', 'fonte' => 'Estado (SIGA)']],
        'licitacoes' => [['data_pub' => '2025-05-01', 'fase' => 'homologacao']],
        'cadastro' => ['abertura' => '2024-12-20', 'municipio_nome' => 'NITEROI'],
    ];
    $cartoes = CaminhosBeneficios::daEmpresa('30000001', $beneficios, $contexto);
    $ids = array_column($cartoes, 'id');
    checa('regras: contrato, sanção, grupo, tempo, município, licitação, valores e fontes aparecem', $ids,
        ['BEN-CON-01', 'BEN-SAN-01', 'BEN-GRU-01', 'BEN-TEM-01', 'BEN-GEO-01', 'BEN-LIC-01', 'BEN-VAL-01', 'BEN-FON-01']);
    $txt = json_encode($cartoes, JSON_UNESCAPED_UNICODE);
    $completos = true;
    foreach ($cartoes as $c) {
        if (empty($c['conferir']) || empty($c['limites']) || empty($c['fontes']) || empty($c['links'])) {
            $completos = false;
        }
    }
    checa('cartões: cada um traz o que conferir, limite, fonte e links', $completos
        && !str_contains((string) $txt, '***123456**') && !textoProibido((string) $txt), true);
    checa('cartões: a regra de contrato cita as duas fontes de contrato', str_contains((string) $cartoes[0]['porque'], 'Diário')
        && str_contains((string) $cartoes[0]['porque'], 'SIGA'), true);
    checa('cartões: o limite de cada trilha está presente', !empty($cartoes[0]['limites']) && !empty($cartoes[0]['fontes']), true);
    checa('cartões: empresa com benefício, mas sem cruzamento, não inventa caminho',
        CaminhosBeneficios::daEmpresa('30000003', ['sefaz' => [['inicio' => '2025-01-01', 'fim' => '2025-12-31']], 'cppde' => []], []), []);
    checa('cartões: empresa sem benefício e sem contexto devolve []', CaminhosBeneficios::daEmpresa('30000003', ['sefaz' => [], 'cppde' => []], []), []);

    $contrato = ['raiz' => '30000001', 'primeira' => '2025-06-01', 'fim' => '2025-12-31'];
    $cc = CaminhosBeneficios::doContrato($contrato, $beneficios);
    checa('contrato: benefício com período compatível gera um cartão', count($cc) === 1 && $cc[0]['id'] === 'BEN-CON-01'
        && str_contains((string) $cc[0]['porque'], 'coincide'), true);
    $cc4 = CaminhosBeneficios::doContrato(['raiz' => '30000004', 'primeira' => '2025-06-01', 'fim' => '2025-12-31'],
        ['sefaz' => [], 'cppde' => [['resultado' => 'Deferido', 'municipio' => 'RIO DE JANEIRO']]]);
    checa('contrato: CPPDE sem vigência é dito sem inventar data', count($cc4) === 1 && str_contains((string) $cc4[0]['porque'], 'não informa a vigência'), true);
    checa('contrato: empresa sem benefício não gera cartão', CaminhosBeneficios::doContrato($contrato, ['sefaz' => [], 'cppde' => []]), []);

    $trilhas = CaminhosBeneficios::trilhas();
    checa('biblioteca: nove trilhas cadastradas', count($trilhas), 9);
    checa('biblioteca: todas têm pergunta, passos, limite e fonte', count(array_filter($trilhas, static fn(array $t): bool => !empty($t['pergunta'])
        && !empty($t['passos']) && !empty($t['limites']) && !empty($t['fontes']))), 9);
    $txtBase = CaminhosBeneficios::textoRoteiro($cartoes, 'Empresa 30000001');
    checa('roteiro: leva os títulos, o limite e os links, sem nome de pessoa nem CPF', str_contains($txtBase, 'Caminhos de verificação')
        && str_contains($txtBase, $cartoes[0]['titulo']) && str_contains($txtBase, 'O que isso não prova')
        && !str_contains($txtBase, '***123456**') && !textoProibido($txtBase), true);
    $acusativos = array_filter($trilhas, static fn(array $t): bool => textoProibido(
        implode(' ', array_merge([$t['titulo'], $t['pergunta'], $t['resumo']], $t['passos'], [$t['limites'], $t['fontes']]))));
    checa('roteiro: texto não usa palavra de acusação', count($acusativos), 0);

    $base = CaminhosBeneficios::paraBase();
    checa('base: faixa tem caminhos gerais e não afirma um caso de empresa', count($base) === 6
        && in_array('BEN-CON-01', array_column($base, 'id'), true), true);

    checa('retorno: valida empresa, contrato, biblioteca e resposta', CaminhosBeneficios::validarRetorno(
        'BEN-CON-01', 'empresa', '30000001', 'ajudou', 7)['resposta'], 'ajudou');
    lanca('retorno: caminho inventado é recusado', static fn() => CaminhosBeneficios::validarRetorno('BEN-X', 'empresa', '30000001', 'ajudou', 7));
    lanca('retorno: alvo inventado é recusado', static fn() => CaminhosBeneficios::validarRetorno('BEN-CON-01', 'fora', '30000001', 'ajudou', 7));
    lanca('retorno: resposta inventada é recusada', static fn() => CaminhosBeneficios::validarRetorno('BEN-CON-01', 'empresa', '30000001', 'talvez', 7));
    lanca('retorno: raiz inválida é recusada', static fn() => CaminhosBeneficios::validarRetorno('BEN-CON-01', 'empresa', 'abc', 'ajudou', 7));
    lanca('retorno: trilha inválida na biblioteca é recusada', static fn() => CaminhosBeneficios::validarRetorno('BEN-CON-01', 'biblioteca', 'BEN-X', 'ajudou', 7));
    checa('retorno: tabela começa vazia', CaminhosBeneficios::feedbackResumo(), []);
    CaminhosBeneficios::registrarFeedback('BEN-CON-01', 'empresa', '30000001', 'ajudou', 7);
    CaminhosBeneficios::registrarFeedback('BEN-CON-01', 'empresa', '30000001', 'ajudou', 7);
    CaminhosBeneficios::registrarFeedback('BEN-CON-01', 'empresa', '30000001', 'nao_se_aplica', 7);
    $res = CaminhosBeneficios::feedbackResumo();
    checa('retorno: duplicata do mesmo acesso não duplica e resposta diferente conta', [$res['BEN-CON-01']['ajudou'] ?? 0,
        $res['BEN-CON-01']['nao_se_aplica'] ?? 0], [1, 1]);
    checa('retorno: recentes traz até o limite e os campos', count(CaminhosBeneficios::feedbackRecentes(1)), 1);
    checa('retorno: total de recentes', count(CaminhosBeneficios::feedbackRecentes(10)), 2);
    lanca('retorno: gravação recusa caminho inventado', static fn() => CaminhosBeneficios::registrarFeedback('BEN-X', 'empresa', '30000001', 'ajudou', 7));
    checa('retorno: recusa não grava', array_sum(CaminhosBeneficios::feedbackResumo()['BEN-CON-01'] ?? []), 2);

    $html = (string) file_get_contents(RAIZ . '/app/Views/painel/_caminhos.php');
    $js = (string) file_get_contents(RAIZ . '/public/assets/js/caminhos.js');
    $css = (string) file_get_contents(RAIZ . '/public/assets/css/painel.css');
    checa('acessibilidade: cada trilha é details/summary com título, pergunta e fallback aberto',
        str_contains($html, '<details class="caminho__abertura" open>') && str_contains($html, '<summary>')
        && str_contains($html, 'class="caminho__linha"') && str_contains($html, 'role="heading"')
        && str_contains($html, 'fieldset') && str_contains($html, 'legend'), true);
    checa('acessibilidade: lista compacta só com JS, âncora reabre a trilha e impressão abre todas',
        !str_contains($js, 'setInterval') && !str_contains($js, 'setTimeout')
        && str_contains($js, 'details.caminho__abertura') && str_contains($js, 'item.open = false')
        && str_contains($js, 'hashchange') && str_contains($js, 'beforeprint') && !str_contains($js, 'scrollBy'), true);
    checa('acessibilidade: impressão mostra as linhas e esconde só o retorno e o roteiro',
        str_contains($css, '@media print') && str_contains($css, '.caminho__abertura')
        && str_contains($css, '.caminho__retorno') && str_contains($css, '.caminhos__roteiro')
        && !str_contains($css, '.caminhos__lista--faixa'), true);
    checa('score: o módulo não altera Empresas nem pesos', !str_contains((string) file_get_contents(RAIZ . '/app/Empresas.php'), 'CaminhosBeneficios')
        && !str_contains((string) file_get_contents(RAIZ . '/app/CaminhosBeneficios.php'), 'PESOS'), true);
} finally {
    $adm->exec('DROP DATABASE IF EXISTS ' . $cfg['nome']);
}
echo $falhas === 0 ? "caminhos de verificação: tudo certo\n" : "caminhos de verificação: $falhas falha(s)\n";
exit($falhas === 0 ? 0 : 1);
