<?php
/**
 * Prova dos Prazos críticos do painel, em MySQL descartável.
 *
 *     DOERJ_PORT=3307 php tests/provar_prazos.php
 *
 * Cobre as regras puras (serviço continuado, obra, inversão de data), a janela de 90 dias, o resumo, os filtros, a
 * ordenação, a origem e as datas das fontes. Não usa config/config.php nem banco de produção.
 */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
require __DIR__ . '/banco_teste.php';
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => '', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
if (!function_exists('data_br')) {
    function data_br(?string $iso): string {
        if (!$iso) { return '—'; }
        $d = DateTimeImmutable::createFromFormat('Y-m-d', substr($iso, 0, 10));
        return $d ? $d->format('d/m/Y') : $iso;
    }
}
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
require RAIZ . '/app/Contratacoes.php';
require RAIZ . '/app/Empresas.php';
require RAIZ . '/app/PncpPublicacao.php';
require RAIZ . '/app/Interno.php';
require RAIZ . '/app/Prazos.php';

$falhas = 0;
function checa(string $nome, mixed $valor, mixed $esperado): void {
    global $falhas;
    $ok = $valor === $esperado;
    if (!$ok) { $falhas++; }
    echo ($ok ? 'ok ' : 'FALHA ') . $nome . ($ok ? '' : ' ' . var_export([$valor, $esperado], true)) . "\n";
}

$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$cfg['nome'] = banco_teste_criar($adm, 'doerj_prazos_teste');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }

function ato(string $id, string $pub, ?string $entidade = 'secti', ?string $slug = null, ?string $orgao = null): void {
    Banco::pdo()->prepare('INSERT INTO atos (id,data_pub,entidade_sistema,orgao_slug,orgao) VALUES (?,?,?,?,?)')->execute([$id, $pub, $entidade, $slug, $orgao]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id, 'Texto fictício']);
}
function inst(string $id, string $numero, ?string $processo, ?string $assinatura, ?string $inicio, ?string $fim, string $objeto, int $rescisao = 0, string $tipo = 'contrato'): void {
    Banco::pdo()->prepare('INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,numero,instrumento,partes,objeto,valor,processo,assinatura,inicio,fim,como,rescisao)'
        . ' VALUES (?,0,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$id, $tipo, $numero, 'Contrato nº ' . $numero, 'SECTI e Empresa Fictícia', $objeto, 'R$ 10,00', $processo, $assinatura, $inicio, $fim, 'datas explícitas', $rescisao]);
}

// Uma edição só para a data do Diário; e uma extração de SIGA, uma coleta do PNCP e uma edição da Receita.
Banco::pdo()->exec("INSERT INTO edicoes (data_pub,caderno,caderno_slug,guid,url_pdf) VALUES ('2026-12-03','Parte I','parte-i','00000000-0000-0000-0000-000000000001','https://exemplo.invalid/edicao.pdf')");
Banco::pdo()->exec("INSERT INTO siga_extracao (arquivo,data_extracao,linhas,carregado_em) VALUES ('CONTRATOS.zip','2026-12-02',10,'2026-12-02 10:00:00')");
Banco::pdo()->exec("INSERT INTO empresa_receita (raiz,edicao,situacao) VALUES ('12345678','2026-11','Ativa')");
Banco::pdo()->exec("INSERT INTO pncp_contrato (numero_controle,tipo,processo,processo_digitos,unidade_nome,fornecedor_nome,objeto,assinatura,publicacao,coletado) VALUES "
    . "('42498600000171-2-1/2026','" . PncpPublicacao::TIPO . "','SEI-1','1','SECTI','Empresa Fictícia','Objeto fictício','2026-01-10','2026-01-05 09:00:00','2026-12-02 09:00:00'),"
    . "('42498600000171-2-2/2026','" . PncpPublicacao::TIPO . "','SEI-2','2','SECTI','Empresa Fictícia','Outro objeto','2026-01-10','2026-01-15 09:00:00','2026-12-02 09:00:00')");

// a1: serviço continuado, 17 dias. a2: obra, 60 dias. a3: serviço contínuo, vencido há 32. a4: sem prazo.
// a5: obra com fim anterior à assinatura e fora da janela (367 dias). a6: serviço contínuo, 22 dias. a7: rescindido.
// a8: pasta fora da SECTI (Saúde), 12 dias, para provar o filtro por pasta e o "Todas".
ato('a1', '2025-01-01'); inst('a1', '1/2026', 'SEI-1', '2025-01-01', '2025-01-01', '2026-12-20', 'Prestação de serviços continuados de limpeza');
ato('a2', '2025-06-01'); inst('a2', '2/2026', 'SEI-2', '2025-06-01', '2025-06-01', '2027-02-01', 'Obra de reforma da unidade');
ato('a3', '2025-01-01'); inst('a3', '3/2026', 'SEI-3', '2025-01-01', '2025-01-01', '2026-11-01', 'Serviços contínuos de vigilância');
ato('a4', '2026-01-01'); inst('a4', '4/2026', 'SEI-4', '2026-01-01', '2026-01-01', null, 'Compra de material de escritório');
ato('a5', '2026-01-10'); inst('a5', '5/2026', 'SEI-5', '2026-01-10', '2026-01-10', '2025-12-01', 'Obra de drenagem');
ato('a6', '2026-01-15'); inst('a6', '6/2026', 'SEI-6', '2026-01-15', '2026-01-15', '2026-12-25', 'Serviço contínuo de manutenção');
ato('a7', '2026-03-01'); inst('a7', '7/2026', 'SEI-7', '2026-01-01', '2026-01-01', '2026-12-01', 'Serviço de limpeza', 1);
ato('a8', '2026-01-20', null, 'secretaria-de-estado-de-saude', 'SECRETARIA DE ESTADO DE SAÚDE');
inst('a8', '8/2026', 'SEI-8', '2026-01-20', '2026-01-20', '2026-12-15', 'Serviços continuados de limpeza hospitalar');
Banco::pdo()->prepare('INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj,origem_cnpj) VALUES (?,?,0,?,?,?,?,?)')
    ->execute(['a8', 'instrumento', 'contratada', 'SAÚDE LTDA', 'saude ltda', '11222333000181', 'texto']);

$hoje = new DateTimeImmutable('2026-12-03');

// Regras puras.
checa('serviço continuado: "serviços continuados"', Prazos::servicoContinuado('Prestação de serviços continuados de limpeza'), true);
checa('serviço continuado: "serviço de natureza contínua"', Prazos::servicoContinuado('Serviço de natureza contínua'), true);
checa('serviço continuado: "execução continuada"', Prazos::servicoContinuado('Execução continuada do objeto'), true);
checa('serviço continuado: obra não é serviço', Prazos::servicoContinuado('Obra de reforma'), false);
checa('serviço continuado: manutenção predial sem "contínuo" não entra', Prazos::servicoContinuado('Serviços de manutenção predial'), false);
checa('serviço continuado: nulo não entra', Prazos::servicoContinuado(null), false);
checa('inconsistência: fim antes da assinatura', Prazos::inconsistenciaDatas(['fim' => '2025-12-01', 'vigencia' => ['assinatura' => '2026-01-10', 'inicio' => '2026-01-10']]), 'fim anterior à assinatura (10/01/2026)');
checa('inconsistência: fim antes do início', Prazos::inconsistenciaDatas(['fim' => '2025-12-01', 'vigencia' => ['assinatura' => '2025-01-01', 'inicio' => '2026-01-10']]), 'fim anterior ao início (10/01/2026)');
checa('inconsistência: datas coerentes não acusam', Prazos::inconsistenciaDatas(['fim' => '2026-12-01', 'vigencia' => ['assinatura' => '2026-01-01', 'inicio' => '2026-01-01']]), null);
checa('inconsistência: sem fim não acusa', Prazos::inconsistenciaDatas(['fim' => null, 'vigencia' => ['assinatura' => '2026-01-01']]), null);

$d = Prazos::calcular('sistema', $hoje);
$r = $d['resumo'];
checa('sistema: sete itens (a8 fica fora)', count($d['itens']), 7);
checa('sistema: total sem rescindido', $r['total'], 6);
checa('sistema: rescindido separado', $r['rescindidos'], 1);
checa('sistema: vencidos nos últimos 90 dias', $r['vencidos90'], 1);
checa('sistema: até 30 dias', $r['ate30'], 2);
checa('sistema: até 60 dias (cumulativo)', $r['ate60'], 3);
checa('sistema: até 90 dias (cumulativo)', $r['ate90'], 3);
checa('sistema: sem prazo', $r['sem_prazo'], 1);
checa('sistema: serviços continuados na janela', $r['continuados90'], 3);
checa('sistema: obras na janela', $r['obras90'], 1);
checa('sistema: datas invertidas', $r['inconsistentes'], 1);
checa('PNCP: publicações antes da assinatura', $d['pncp_total'], 1);
checa('PNCP: lista traz o registro inconsistente', count($d['pncp_inconsistentes']), 1);
checa('fontes: Diário', $d['fontes']['diario'], '2026-12-03');
checa('fontes: SIGA', $d['fontes']['siga'], '2026-12-02');
checa('fontes: PNCP', $d['fontes']['pncp'], '2026-12-02 09:00:00');
checa('fontes: Receita', $d['fontes']['receita'], '2026-11');

$todas = Prazos::calcular('', $hoje);
$rt = $todas['resumo'];
checa('todas as pastas: a8 entra (oito itens)', count($todas['itens']), 8);
checa('todas as pastas: total sem rescindido', $rt['total'], 7);
checa('todas as pastas: até 30 dias inclui a Saúde', $rt['ate30'], 3);
checa('todas as pastas: até 60 dias', $rt['ate60'], 4);
checa('todas as pastas: até 90 dias', $rt['ate90'], 4);
checa('todas as pastas: serviços continuados', $rt['continuados90'], 4);
checa('todas as pastas: obras', $rt['obras90'], 1);
checa('todas as pastas: datas invertidas', $rt['inconsistentes'], 1);
$saude = Prazos::calcular('secretaria-de-estado-de-saude', $hoje);
checa('pasta Saúde: só o contrato a8', array_column($saude['itens'], 'numero'), ['8/2026']);
checa('pasta Saúde: até 30 dias', $saude['resumo']['ate30'], 1);
checa('pasta Saúde: serviço continuado', $saude['resumo']['continuados90'], 1);
$op = Prazos::opcoesPastas();
checa('opções: todas, sistema, secti e a pasta Saúde', [$op[''] ?? null, $op['sistema'] ?? null, $op['secti'] ?? null, isset($op['secretaria-de-estado-de-saude'])], ['Todas as pastas', 'SECTI e vinculadas', 'SECTI', true]);
checa('opções: vinculada UERJ presente', $op['uerj'] ?? null, 'UERJ');

// Filtros e ordenação sobre todas as pastas.
$f = Prazos::filtros([]);
checa('filtros: padrão é 90 e todas as pastas', [$f['janela'], $f['pasta']], ['90', '']);
checa('filtros: pasta inválida cai em todas', Prazos::filtros(['pasta' => 'nao-existe'])['pasta'], '');
checa('filtros: pasta Saúde aceita', Prazos::filtros(['pasta' => 'secretaria-de-estado-de-saude'])['pasta'], 'secretaria-de-estado-de-saude');
$lista = Prazos::filtrar($todas['itens'], $f);
checa('filtro 90: vencido recente, 12, 17, 22 e 60 dias', array_column($lista['itens'], 'numero'), ['3/2026', '8/2026', '1/2026', '6/2026', '2/2026']);
checa('filtro 30: três itens', Prazos::filtrar($todas['itens'], Prazos::filtros(['janela' => '30']))['total'], 3);
checa('filtro 60: quatro itens', Prazos::filtrar($todas['itens'], Prazos::filtros(['janela' => '60']))['total'], 4);
checa('filtro vencidos: só o recente', Prazos::filtrar($todas['itens'], Prazos::filtros(['janela' => 'vencidos']))['total'], 1);
checa('filtro sem prazo: um item', Prazos::filtrar($todas['itens'], Prazos::filtros(['janela' => 'sem']))['total'], 1);
checa('filtro serviço continuado: quatro itens', Prazos::filtrar($todas['itens'], Prazos::filtros(['continuado' => '1']))['total'], 4);
checa('filtro obra: a obra de 60 dias', Prazos::filtrar($todas['itens'], Prazos::filtros(['obra' => '1']))['total'], 1);
checa('busca por objeto sem acento: limpeza em duas pastas', Prazos::filtrar($todas['itens'], Prazos::filtros(['q' => 'limpeza']))['total'], 2);
checa('busca por processo antigo fora da janela', Prazos::filtrar($todas['itens'], Prazos::filtros(['q' => 'SEI-5']))['total'], 0);

// Gráfico mensal: cinco itens no filtro padrão (a5 antigo, a4 sem data e a7 rescindido ficam fora).
$selecionados = Prazos::selecionar($todas['itens'], Prazos::filtros([]));
$pm = Prazos::porMes($selecionados, $hoje);
checa('gráfico: total de vencimentos', $pm['total'], 5);
checa('gráfico: fora do período', $pm['fora'], 0);
checa('gráfico: máximo de uma barra', $pm['max'], 3);
checa('gráfico: dezembro tem três', $pm['meses'][2]['total'] ?? null, 3);
checa('gráfico: fevereiro tem um', $pm['meses'][4]['total'] ?? null, 1);

// URL dos filtros.
$base = Prazos::filtros([]);
checa('URL padrão', Prazos::url($base), '/painel/prazos');
checa('URL da janela de 30', Prazos::url($base, ['janela' => '30']), '/painel/prazos?janela=30');
checa('URL da pasta SECTI', Prazos::url($base, ['pasta' => 'secti']), '/painel/prazos?pasta=secti');
checa('URL do atualizar', Prazos::url($base, ['atualizar' => 1]), '/painel/prazos?atualizar=1');
checa('URL da busca', Prazos::url($base, ['q' => 'limpeza']), '/painel/prazos?q=limpeza');

// Cache do dia: o mesmo cálculo, e o `?atualizar=1` não quebra.
// dados() usa o dia real (o cache é do dia): a prova compara com o cálculo do mesmo dia, e não com contagens que vencem
// com o calendário (em 16/12/2026 o a8, que vence em 15/12, saiu da janela e a contagem fixa quebrou o CI).
$diaReal = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
$dc = Prazos::dados('sistema', true);
checa('dados: sistema igual ao cálculo do dia', $dc['resumo']['ate30'], Prazos::calcular('sistema', $diaReal)['resumo']['ate30']);
checa('dados: calculado preenchido', preg_match('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}$/', $dc['calculado']), 1);
$dt = Prazos::dados('', true);
checa('dados: todas as pastas igual ao cálculo do dia', $dt['resumo']['ate30'], Prazos::calcular('', $diaReal)['resumo']['ate30']);
checa('dados: todas as pastas tem ao menos as do sistema', $dt['resumo']['ate30'] >= $dc['resumo']['ate30'], true);

// Relatório de auditoria de 07/12/2026.
// a9: contrato com fim em 20 dias e aditivo publicado depois que prorroga para 180 dias: não vence, sai da tela.
// a10: fim em 20 dias e início depois do fim: só inconsistência, não entra em "até 30 dias" nem na lista da janela.
$antes = Prazos::calcular('sistema', $hoje)['resumo'];
ato('a9', '2025-12-23'); inst('a9', '9/2026', 'SEI-9', '2025-12-23', '2025-12-23', '2026-12-23', 'Serviço de copa');
ato('a9b', '2026-11-20'); inst('a9b', '9/2026', 'SEI-9', '2026-11-20', '2026-12-24', '2027-06-01', '1º Termo Aditivo ao Contrato nº 9/2026');
ato('a10', '2026-11-01'); inst('a10', '10/2026', 'SEI-10', '2027-01-05', '2027-01-05', '2026-12-23', 'Serviço de jardinagem');
$depois = Prazos::calcular('sistema', $hoje);
checa('aditivo que prorroga para fora da janela: o contrato não aparece vencendo', in_array('9/2026', array_column($depois['itens'], 'numero'), true), false);
checa('data inconsistente: conta só como inconsistência, não em até 30 dias',
    [$depois['resumo']['inconsistentes'] - $antes['inconsistentes'], $depois['resumo']['ate30'] - $antes['ate30'], $depois['resumo']['total'] - $antes['total']], [1, 0, 1]);
checa('data inconsistente: fica fora das faixas da lista',
    [in_array('10/2026', array_column(Prazos::selecionar($depois['itens'], Prazos::filtros(['janela' => '30'])), 'numero'), true),
     in_array('10/2026', array_column($depois['inconsistencias'], 'numero'), true)], [false, true]);
// Cache: carga nova do PNCP no mesmo dia muda a chave; a gravação apaga a versão anterior da mesma pasta e não toca nas outras.
$pastaCache = is_dir(dirname(RAIZ) . '/doerj-var') ? dirname(RAIZ) . '/doerj-var/cache' : sys_get_temp_dir() . '/doerj-cache';
Prazos::dados('sistema', true);
Prazos::dados('', true);
$v1 = glob($pastaCache . '/interno-prazos-sistema-*.json');
Banco::pdo()->exec("UPDATE pncp_contrato SET coletado = '2026-12-03 18:00:00'");
Prazos::dados('sistema');
$v2 = glob($pastaCache . '/interno-prazos-sistema-*.json');
checa('cache: carga nova do PNCP gera outra versão e apaga a anterior', [count($v1), count($v2), $v1 !== $v2], [1, 1, true]);
checa('cache: a limpeza de uma pasta não apaga a de outra', count(glob($pastaCache . '/interno-prazos-todas-*.json')), 1);

// A9 (17/12/2026): ata com dois fornecedores no mesmo processo e número; processo com um só fornecedor e aditivo sem fornecedor.
$ataPrazo = static function (string $id, string $pub, string $num, string $proc, string $fim, string $nome, ?string $cnpj): void {
    ato($id, $pub, null, 'secretaria-de-estado-de-saude', 'SECRETARIA DE ESTADO DE SAÚDE');
    inst($id, $num, $proc, null, null, $fim, 'Objeto fictício da ata');
    Banco::pdo()->prepare("INSERT INTO ato_prazo (ato_id,ordem,instrumento,partes,objeto,valor,processo,fim,como) VALUES (?,0,?,?,?,NULL,?,?,'datas explícitas')")
        ->execute([$id, 'Ata nº ' . $num, $nome === '' ? 'Pasta Fictícia' : 'Pasta Fictícia e ' . $nome, 'Objeto fictício da ata', $proc, $fim]);
    if ($nome !== '') {
        Banco::pdo()->prepare("INSERT INTO contratacao_empresa (ato_id,fonte,ordem,papel,nome,nome_normalizado,cnpj) VALUES (?,'instrumento',0,'contratada',?,?,?)")
            ->execute([$id, $nome, strtolower($nome), $cnpj]);
    }
};
$pAta = 'SEI-990009/000001/2026';
$pUni = 'SEI-990009/000002/2026';
$ataPrazo('pz-adit', '2026-06-01', '70/2026', $pAta, '2026-12-20', '', null);   // aditivo sem fornecedor, mais antigo
$ataPrazo('pz-a', '2026-10-01', '70/2026', $pAta, '2027-01-10', 'Empresa A', '11111111000191');
$ataPrazo('pz-b', '2026-10-02', '70/2026', $pAta, '2027-01-20', 'Empresa B', '22222222000191');
$ataPrazo('pz-c', '2026-05-01', '71/2026', $pUni, '2026-12-10', 'Empresa A', '11111111000191');
$ataPrazo('pz-c-adit', '2026-08-01', '71/2026', $pUni, '2027-01-05', '', null);   // aditivo sem fornecedor, mais novo: prorroga
$painelAta = array_values(array_filter(Prazos::calcular('', $hoje)['itens'], static fn ($i) => in_array($i['processo'], [$pAta, $pUni], true)));
$resumoAta = array_map(static fn ($i) => [$i['numero'], str_contains($i['chave'], '#') ? substr($i['chave'], strrpos($i['chave'], '#') + 1) : '-', $i['fim']], $painelAta);
sort($resumoAta);
checa('painel A9: a ata com dois fornecedores dá um contrato por fornecedor; o de um fornecedor, um só, com o fim do aditivo',
    $resumoAta, [['70/2026', '11111111', '2027-01-10'], ['70/2026', '22222222', '2027-01-20'], ['71/2026', '-', '2027-01-05']]);
$publico = array_values(array_filter(Interno::prazos('2026-09-04', '2027-03-03', 'governo'), static fn ($l) => in_array($l['processo'], [$pAta, $pUni], true)));
$resumoPub = array_column($publico, 'ato_id');
sort($resumoPub);
checa('público A9: o último prazo de cada fornecedor da ata; no processo de um fornecedor, só o aditivo mais novo', $resumoPub, ['pz-a', 'pz-b', 'pz-c-adit']);
echo "\n" . ($falhas === 0 ? 'TUDO OK' : $falhas . ' FALHA(S)') . "\n";
exit($falhas === 0 ? 0 : 1);
