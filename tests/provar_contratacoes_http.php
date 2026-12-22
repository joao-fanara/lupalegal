<?php
/** Prova as rotas reais com o banco fictício de provar_contratacoes.php. */
declare(strict_types=1);
require __DIR__ . '/banco_teste.php';
$raiz = dirname(__DIR__);
$alvo = $raiz . '/tmp/contratacoes-http';
function copiar(string $origem, string $destino): void {
    if (!is_dir($destino)) { mkdir($destino,0777,true); }
    foreach (new DirectoryIterator($origem) as $i) {
        if ($i->isDot()) { continue; }
        $d = $destino.'/'.$i->getFilename();
        if ($i->isDir()) { copiar($i->getPathname(),$d); } else { copy($i->getPathname(),$d); }
    }
}
copiar($raiz.'/app',$alvo.'/app');
copiar($raiz.'/public',$alvo.'/public');
if (!is_dir($alvo.'/config')) { mkdir($alvo.'/config'); }
$cfg = ['banco'=>['host'=>getenv('DOERJ_HOST') ?: '127.0.0.1','porta'=>(int)(getenv('DOERJ_PORT') ?: 3307),
    'nome'=>banco_teste_ler('doerj_contratacoes_teste'),'usuario'=>getenv('DOERJ_USER') ?: 'root','senha'=>getenv('DOERJ_SENHA') ?: ''],
    'debug'=>true,'homologacao'=>true];
file_put_contents($alvo.'/config/config.php','<?php return '.var_export($cfg,true).';');
file_put_contents($alvo.'/router.php','<?php $p=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH); '
    .'$r=realpath(__DIR__."/public".$p); if($r && is_file($r) && str_starts_with($r,realpath(__DIR__."/public").DIRECTORY_SEPARATOR)){return false;} require __DIR__."/public/index.php";');
$s = stream_socket_server('tcp://127.0.0.1:0'); $endereco = stream_socket_get_name($s,false); fclose($s);
$proc = proc_open([PHP_BINARY,'-S',$endereco,'-t',$alvo.'/public',$alvo.'/router.php'],
    [0=>['pipe','r'],1=>['file',$alvo.'/servidor.log','a'],2=>['file',$alvo.'/servidor.log','a']],$pipes,$alvo);
$falhas = 0;
function e_(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function validar(string $nome, bool $ok): void { global $falhas; if (!$ok) {$falhas++;} echo ($ok?'ok ':'FALHA ').$nome."\n"; }
function semSeguir(string $url): array {   // resposta crua, sem seguir o redirecionamento: [status, Location]
    @file_get_contents($url,false,stream_context_create(['http'=>['ignore_errors'=>true,'timeout'=>30,'follow_location'=>0]]));
    $h = $http_response_header ?? [];
    $local = '';
    foreach ($h as $linha) { if (stripos($linha,'Location:') === 0) { $local = trim(substr($linha,9)); } }
    return [(int)substr($h[0] ?? '',9,3), $local];
}
function menuAtual(string $html): array {   // os itens do menu lateral que levam aria-current
    preg_match('~aria-label="Navegação principal">(.*?)</nav>~s',$html,$m);
    preg_match_all('~<a href="([^"]+)" aria-current="page"~',$m[1] ?? '',$a);
    return $a[1];
}
function obter(string $url): array {
    $html = file_get_contents($url,false,stream_context_create(['http'=>['ignore_errors'=>true,'timeout'=>30]]));
    return [(string)$html,implode("\n",$http_response_header ?? [])];
}
try {
    for ($i=0;$i<50;$i++) { $s=@stream_socket_client('tcp://'.$endereco,$errno,$erro,.1); if ($s) {fclose($s);break;} usleep(50000); }
    foreach (['contratos','licitacoes'] as $rota) {
        [$html,$headers] = obter('http://'.$endereco.'/'.$rota.'?ano=2026');
        validar($rota.' responde 200', str_contains($headers,'200 OK'));
        validar($rota.' gráfico acessível e tabela alternativa', str_contains($html,'role="img"') && str_contains($html,'Dados do gráfico'));
        validar($rota.' fonte e fase automática visíveis', str_contains($html,'/ato/') && str_contains($html,'automática'));
        validar($rota.' não injeta HTML do Diário', !str_contains($html,'<script>alert(1)') && !str_contains($html,'<img src=x'));
        validar($rota.' preserva documento HTML sem erros PHP', str_contains($html,'</html>') && !str_contains($html,'Fatal error') && !str_contains($html,'Warning:'));
        [$html,$headers] = obter('http://'.$endereco.'/'.$rota.'?recorte[]=uerj&ano[]=2026&fase[]=homologacao&q[]=x');
        validar($rota.' entrada malformada não derruba rota',str_contains($headers,'200 OK') && !str_contains($html,'Warning:'));
    }
    [$html] = obter('http://'.$endereco.'/licitacoes?ano=2026&fase=abertura');
    validar('fase encontra edital e preserva homologação no histórico', str_contains($html,'/ato/edital') && str_contains($html,'/ato/homologacao') && !str_contains($html,'/ato/dispensa'));
    [$html] = obter('http://'.$endereco.'/licitacoes?ano=2026&pagina=2');
    validar('paginação conserva ano e recorte', str_contains($html,'pagina=1') && str_contains($html,'ano=2026') && str_contains($html,'Página 2 de 2'));
    [$html] = obter('http://'.$endereco.'/contratos?q=impossivelxyz');
    validar('estado vazio orienta remoção de filtros',str_contains($html,'Nenhum contrato') && str_contains($html,'Limpar filtros'));
    [$html,$headers] = obter('http://'.$endereco.'/empresas?recorte=secti');
    validar('empresas responde 200 com link da ficha', str_contains($headers,'200 OK') && str_contains($html,'/empresas/29962016000167') && str_contains($html,'Empresas com mais contratos'));
    // A CSP (style-src 'self') bloqueia style="": largura das barras e cor do mapa vão por classe (achado em 25/11/2026).
    validar('empresas com um órgão: só as barras, por classe e sem style', !str_contains($html,'style="') && preg_match('/empresas-barra fatia-\d+/', $html) && !str_contains($html,'class="calor-') && !str_contains($html,'Empresas e órgãos contratantes'));
    validar('empresas escapa nome lido do Diário', !str_contains($html,'<b>X</b>') && str_contains($html,'&lt;b&gt;X&lt;/b&gt;'));
    validar('empresas sem erros PHP', str_contains($html,'</html>') && !str_contains($html,'Warning:') && !str_contains($html,'Fatal error'));
    [$html,$headers] = obter('http://'.$endereco.'/empresas?processo='.urlencode('SEI-260001/000303/2026'));
    validar('empresas?processo lista Diário e SIGA com link do SEI e sem CPF', str_contains($headers,'200 OK') && str_contains($html,'Empresas no processo SEI-260001/000303/2026') && str_contains($html,'Pesquisar no SEI') && str_contains($html,'No Diário') && str_contains($html,'No SIGA') && str_contains($html,'29.962.016/0002-48') && !str_contains($html,'***') && !str_contains($html,'style="'));
    [$html] = obter('http://'.$endereco.'/empresas?processo=123');
    validar('empresas?processo curto pede o número completo', str_contains($html,'Informe o número completo do processo'));
    [$html] = obter('http://'.$endereco.'/empresas?processo=99999999');
    validar('empresas?processo sem resultado avisa e oferece o SEI', str_contains($html,'Nenhuma empresa encontrada neste processo'));
    [$html] = obter('http://'.$endereco.'/empresas?processo[]=x');
    validar('empresas?processo malformado não derruba', !str_contains($html,'Warning:') && str_contains($html,'</html>'));
    [$html] = obter('http://'.$endereco.'/empresas?recorte=governo');
    validar('empresas com 2+ órgãos: só o mapa de calor com Total, por classe e sem barras', !str_contains($html,'style="') && preg_match('/class="calor-\d+/', $html) && str_contains($html,'<th scope="col">Total</th>') && !str_contains($html,'empresas-barra ') && !str_contains($html,'Empresas com mais contratos'));
    [$html,$headers] = obter('http://'.$endereco.'/empresas?recorte[]=x&ano[]=1&cnpj[]=com&q[]=x');
    validar('empresas entrada malformada não derruba rota', str_contains($headers,'200 OK') && !str_contains($html,'Warning:'));
    [$html,$headers] = obter('http://'.$endereco.'/empresas/29962016000167');
    validar('ficha responde 200 com Gantt acessível e linha do tempo', str_contains($headers,'200 OK') && str_contains($html,'role="img"') && str_contains($html,'Dados do gráfico') && str_contains($html,'Linha do tempo'));
    validar('ficha pública: linha do tempo cadastral sem nome de sócio nem CPF', str_contains($html,'Linha do tempo cadastral') && str_contains($html,'Mudança no quadro societário detectada')
        && str_contains($html,'Saída do quadro societário detectada') && str_contains($html,'Sede mudou de NITEROI para RIO DE JANEIRO')
        && !str_contains($html,'BELTRANO') && !str_contains($html,'CICLANA') && !str_contains($html,'777888') && !str_contains($html,'Sócio-Administrador'));
    validar('ficha pública: só as frases de doação eleitoral, sem nome, CPF, candidato, partido nem valor', str_contains($html,'Doação eleitoral de sócio detectada (2022)') && str_contains($html,'Doação eleitoral da empresa detectada (2014)')
        && str_contains($html,'Sócio que foi candidato a cargo eletivo detectado (2022)') && !str_contains($html,'DOADORA HTTP') && !str_contains($html,'DOADOR HTTP') && !str_contains($html,'POLITICO SOCIO') && !str_contains($html,'CANDIDATO HTTP')
        && !str_contains($html,'CANDIDATO PJ') && !str_contains($html,'515151') && !str_contains($html,'414141') && !str_contains($html,'4.321') && !str_contains($html,'9.999') && !str_contains($html,'PTT') && !str_contains($html,'style="'));
    validar('ficha diz a origem do CNPJ', str_contains($html,'29.962.016/0001-67') && str_contains($html,'CNPJ escrito na publicação'));
    [$html,$headers] = obter('http://'.$endereco.'/empresas?recorte=governo');
    validar('todo o governo responde com a outra pasta no filtro e no mapa', str_contains($headers,'200 OK') && str_contains($html,'GAMA LTDA')
        && str_contains($html,'value="pasta:secretaria-de-estado-de-saude"') && str_contains($html,'>SES</abbr>'));
    [$html,$headers] = obter('http://'.$endereco.'/empresas/29962016000167');
    validar('ficha mostra selos, rede acessível e lista dos vínculos', str_contains($html,'Indícios para verificação') && str_contains($html,'Vínculos detectados')
        && str_contains($html,'Rede de vínculos com 1 contratada.') && str_contains($html,'Sócio ou administrador em comum; mesmo telefone'));
    [$html] = obter('http://'.$endereco.'/empresas?recorte=secti');
    validar('lista marca empresa com vínculo', str_contains($html,'vínculo detectado'));
    validar('lista pede conferência do CNPJ aproximado', str_contains($html,'nome aproximado: confira'));
    [$html] = obter('http://'.$endereco.'/empresas?recorte=governo');
    validar('lista marca sanção vigente', str_contains($html,'sanção vigente'));
    [$html] = obter('http://'.$endereco.'/empresas/39726824000189');
    validar('ficha mostra a seção de sanções, com a fonte', str_contains($html,'id="empresa-sancoes">Sanções') && str_contains($html,'Impedimento') && str_contains($html,'Estado (SIGA)') && str_contains($html,'CEIS e CNEP'));
    [$html] = obter('http://'.$endereco.'/empresas/29962016000167');
    validar('ficha pública não mostra nome de sócio nem CPF', !str_contains($html,'FULANA') && !str_contains($html,'***123456**'));
    validar('ficha pública mostra a troca de nome', str_contains($html,'Nomes com este CNPJ') && str_contains($html,'OMEGA DIGITAL LTDA'));
    [$html,$headers] = obter('http://'.$endereco.'/interno/index.php?p=empresas');
    validar('painel interno de vínculos fechado sem senha', str_contains($headers,'403') && !str_contains($html,'FULANA'));
    [$html,$headers] = obter('http://'.$endereco.'/interno/index.php?p=empresas&csv=1');
    validar('CSV interno de vínculos fechado sem senha', str_contains($headers,'403') && !str_contains($html,'FULANA'));
    [$html,$headers] = obter('http://'.$endereco.'/interno/index.php?p=relatorio&modo=grupo&cnpj=29962016000167');
    validar('relatório da corregedoria fechado sem senha', str_contains($headers,'403') && !str_contains($html,'FULANA'));
    [$html] = obter('http://'.$endereco.'/empresas/n-padaria-bom-pao-ltda');
    validar('ficha avisa CNPJ publicado de outra empresa', str_contains($html,'CNPJ publicado que não é desta empresa') && str_contains($html,'29.962.016/0001-67'));
    [$html] = obter('http://'.$endereco.'/empresas/29962016000167');
    validar('titular vê os outros nomes publicados com o seu CNPJ', str_contains($html,'aparece no Diário com o nome de outras empresas') && str_contains($html,'PADARIA BOM PAO LTDA'));
    [$html,$headers] = obter('http://'.$endereco.'/interno/index.php?p=servidores');
    validar('painel de servidores fechado sem senha', str_contains($headers,'403') && !str_contains($html,'FULANA') && !str_contains($html,'Fulana'));
    [$html] = obter('http://'.$endereco.'/contratos?ano=2026');
    validar('processo do SEI com link da pesquisa pública e botão de copiar', str_contains($html,'sei.rj.gov.br/sei/modulos/pesquisa') && str_contains($html,'data-copiar="SEI-260001/000001/2024"'));
    [$html,$headers] = obter('http://'.$endereco.'/interno/index.php?p=riscos');
    validar('painel de risco fechado sem senha', str_contains($headers,'403') && !str_contains($html,'GAMA'));
    // Todas as rotas públicas abrem sem erro (25/11/2026: /acordos quebrou porque a rota não carregava Contratacoes).
    foreach (['/', '/transparencia/secti/acordos', '/contratos', '/licitacoes', '/empresas', '/empresas?recorte=governo', '/empresas/29962016000167', '/prazos',
              '/transparencia/secti/creditos', '/transparencia/secti', '/transparencia/secti/pessoal', '/transparencia/secti/historico', '/busca', '/busca?q=contrato', '/transparencia/secti/tac', '/sobre',
              '/transparencia/secti/contratos', '/transparencia/secti/licitacoes', '/transparencia/secti/empresas', '/transparencia/secti/prazos', '/prazos?recorte=governo',
              '/prazos?recorte=pasta:secretaria-de-estado-de-saude', '/contratos?recorte=pasta:secretaria-de-estado-de-saude',
              '/licitacoes?recorte=pasta:secretaria-de-estado-de-saude', '/acordos', '/creditos', '/pessoal', '/tac'] as $rota) {
        [$html,$headers] = obter('http://'.$endereco.$rota);
        validar('rota pública '.$rota.' sem erro', str_contains($headers,' 200 ') && !str_contains($html,'Deu errado') && !preg_match('/(Warning|Fatal error|Deprecated|Notice):/', $html));
    }
    // Genérico (governo inteiro) e seção SECTI (04/12/2026).
    [$status,$local] = semSeguir('http://'.$endereco.'/acordos?x=1');
    validar('/acordos?x=1 redireciona 301 para /transparencia/secti/acordos?x=1', $status === 301 && $local === '/transparencia/secti/acordos?x=1');
    [$status,$local] = semSeguir('http://'.$endereco.'/creditos/2026-01-01-decreto-1-123');
    validar('/creditos/ID redireciona 301 para /transparencia/secti/creditos/ID', $status === 301 && $local === '/transparencia/secti/creditos/2026-01-01-decreto-1-123');
    [$status,$local] = semSeguir('http://'.$endereco.'/creditos?csv=decretos');
    validar('/creditos?csv= mantém a query no 301', $status === 301 && $local === '/transparencia/secti/creditos?csv=decretos');
    foreach (['/tac','/pessoal?data=2026-11-24'] as $r) {
        [$status,$local] = semSeguir('http://'.$endereco.$r);
        validar($r.' redireciona 301 para /transparencia/secti'.$r, $status === 301 && $local === '/transparencia/secti'.$r);
    }
    foreach (['/secti' => '/transparencia/secti', '/secti/contratos?recorte=uerj&pagina=2' => '/transparencia/secti/contratos?recorte=uerj&pagina=2',
              '/secti/creditos/abc?x=1' => '/transparencia/secti/creditos/abc?x=1'] as $velho => $novo) {
        [$status,$local] = semSeguir('http://'.$endereco.$velho);
        validar($velho.' redireciona 301 direto para '.$novo, $status === 301 && $local === $novo);
    }
    [$status] = semSeguir('http://'.$endereco.'/sectifoo');
    validar('/sectifoo não é tomado por /secti', $status === 404);
    [$status] = semSeguir('http://'.$endereco.'/transparencia/secti/empresas/29962016000167');
    validar('a ficha de empresa não tem versão /transparencia/secti', $status === 404);
    [$status] = semSeguir('http://'.$endereco.'/transparencia/secti/inexistente');
    validar('endereço desconhecido em /transparencia/secti dá 404', $status === 404);
    [$html] = obter('http://'.$endereco.'/transparencia/secti/contratos');
    validar('/transparencia/secti/contratos sai com recorte padrão sistema, sem a opção governo', str_contains($html,'<option value="sistema" selected>') && !str_contains($html,'value="governo"') && !str_contains($html,'value="pasta:'));
    [$html] = obter('http://'.$endereco.'/contratos');
    validar('/contratos sai com recorte padrão governo e traz as pastas', str_contains($html,'<option value="governo" selected>') && str_contains($html,'value="pasta:secretaria-de-estado-de-saude"'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/contratos?recorte=governo');
    validar('/transparencia/secti/contratos recusa governo e volta a sistema', str_contains($html,'<option value="sistema" selected>'));
    [$html] = obter('http://'.$endereco.'/contratos?recorte=pasta:secretaria-de-estado-de-saude');
    validar('/contratos por pasta lista só o contrato da pasta, com o nome dela', str_contains($html,'Contrato 9/2026') && !str_contains($html,'Contrato 1/2024') && str_contains($html,'SECRETARIA DE ESTADO DE SAÚDE'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/licitacoes?ano=2026');
    validar('/transparencia/secti/licitacoes tem links e filtro na seção', str_contains($html,'href="/transparencia/secti/contratos?') && str_contains($html,'action="/transparencia/secti/licitacoes"'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/licitacoes?ano=2026&pagina=2');
    validar('paginação de /transparencia/secti/licitacoes fica no caminho da seção', str_contains($html,'href="/transparencia/secti/licitacoes?') && !str_contains($html,'href="/licitacoes?'));
    [$html] = obter('http://'.$endereco.'/licitacoes?ano=2026&pagina=2');
    validar('paginação de /licitacoes fica no caminho genérico', str_contains($html,'href="/licitacoes?') && !str_contains($html,'href="/transparencia/secti/licitacoes?'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/empresas');
    validar('/transparencia/secti/empresas padrão sistema e links na seção', str_contains($html,'<option value="sistema" selected>') && str_contains($html,'href="/transparencia/secti/contratos?') && str_contains($html,'action="/transparencia/secti/empresas"'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/prazos');
    validar('/transparencia/secti/prazos: padrão sistema, ação na seção, faixa do Radar de TAC', str_contains($html,'<option value="sistema" selected>') && str_contains($html,'action="/transparencia/secti/prazos"') && str_contains($html,'href="/transparencia/secti/tac"') && str_contains($html,'<option value="cti"'));
    [$html] = obter('http://'.$endereco.'/prazos');
    validar('/prazos: padrão governo, pastas no filtro, sem a faixa de TAC', str_contains($html,'<option value="governo" selected>') && str_contains($html,'value="pasta:secretaria-de-estado-de-saude"') && !str_contains($html,'tac-faixa') && str_contains($html,'action="/prazos"'));
    foreach (['/transparencia/secti' => ['/transparencia/secti'], '/transparencia/secti/contratos' => ['/transparencia/secti'], '/contratos' => ['/contratos'], '/transparencia/secti/creditos' => ['/transparencia/secti'],
              '/empresas/29962016000167' => ['/empresas'], '/' => ['/'], '/prazos' => ['/prazos'], '/transparencia/secti/prazos' => ['/transparencia/secti'],
              '/transparencia/secti/ploa' => ['/transparencia/secti'], '/ploa' => ['/ploa'], '/transparencia/secti/historico' => ['/transparencia/secti']] as $r => $esperado) {
        [$html] = obter('http://'.$endereco.$r);
        validar('exatamente um aria-current no menu em '.$r.' ('.implode(',',menuAtual($html)).')', menuAtual($html) === $esperado);
    }
    [$html] = obter('http://'.$endereco.'/transparencia/secti/contratos');
    validar('a trilha das subpáginas é DOERJ fácil, Pasta, SECTI (com link) e o título', str_contains($html,'<li><a href="/">DOERJ fácil</a></li>') && str_contains($html,'<li>Pasta</li>') && str_contains($html,'<li><a href="/transparencia/secti">SECTI</a></li>'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti');
    validar('na própria seção a trilha termina em SECTI, sem link', str_contains($html,'<li>Pasta</li>') && str_contains($html,'<li><span aria-current="page">SECTI</span></li>'));
    validar('o menu lateral só tem o item SECTI no grupo Pasta, sem os módulos', str_contains($html,'menu__grupo">Pasta<') && !preg_match('~<nav class="menu".*href="/transparencia/secti/contratos".*</nav>~s',$html));
    [$html] = obter('http://'.$endereco.'/');
    validar('a home não tem o bloco "O sistema da SECTI" nem a seção de CT&I, e leva a /transparencia/secti', !str_contains($html,'O sistema da SECTI') && !str_contains($html,'CT&amp;I nas outras pastas') && str_contains($html,'class="quadro atalho" href="/transparencia/secti"')
        && str_contains($html,'class="quadro atalho" href="/licitacoes"') && !str_contains($html,'class="quadro atalho" href="/acordos"') && !str_contains($html,'class="quadro atalho" href="/creditos"'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti');
    $grade = true;
    foreach (['contratos','licitacoes','empresas','prazos','acordos','creditos','tac','pessoal','ploa','historico'] as $p) { $grade = $grade && str_contains($html,'class="quadro atalho" href="/transparencia/secti/'.$p.'"'); }
    validar('/transparencia/secti: busca grande para /busca só no sistema SECTI (cti=1) e os 10 cartões de módulo', $grade
        && preg_match('~<form class="busca-heroi" action="/busca" method="get" role="search">\s*<input type="hidden" name="cti" value="1">~', $html) === 1
        && str_contains($html,'Transparência da SECTI') && !str_contains($html,'O sistema da SECTI'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/historico');
    validar('/transparencia/secti/historico tem o histórico e os blocos que saíram da home', str_contains($html,'O sistema da SECTI') && str_contains($html,'CT&amp;I nas outras pastas') && str_contains($html,'Por ramo') && str_contains($html,'Quem esteve à frente da pasta'));
    validar('menu em /transparencia/secti/historico tem um aria-current só', menuAtual($html) === ['/transparencia/secti']);
    // PLOA: sem banco, lê app/dados (aqui, os anos reais 2024 a 2027 copiados para tmp). Um ano só: movemos os outros na cópia de teste.
    $dados27 = json_decode(file_get_contents($raiz.'/app/dados/ploa-2027.json'), true);
    $uosSecti = array_values(array_filter($dados27['orgaos'], fn($o)=>$o['codigo']==='40000'))[0]['uos'];
    $pasta = $alvo.'/app/dados';
    [$html,$headers] = obter('http://'.$endereco.'/ploa');
    validar('/ploa: 200, título, aviso de projeto de lei, fonte, total formatado e tabela com os poderes', str_contains($headers,'200') && str_contains($html,'PLOA 2027: quanto cada pasta deve receber')
        && str_contains($html,'Isto é um projeto de lei') && str_contains($html,e_($dados27['fonte'])) && str_contains($html,'R$ 138.372.589.448') && str_contains($html,'<table class="tabela-atos ploa-tabela">')
        && str_contains($html,'Poder Executivo') && str_contains($html,'Reserva de Contingência') && substr_count($html,'<details class="ploa-uos">') >= 30);
    validar('/ploa: nota nos três órgãos em que as UOs passam do total, e menu com um aria-current em /ploa', substr_count($html,'A soma das unidades passa do total do órgão') === 3 && menuAtual($html) === ['/ploa']
        && str_contains($html,'menu__grupo">Orçamento<') && !preg_match('/\sstyle\s*=/i',$html));
    validar('/ploa: comparativo proposta x aprovado, situação, fontes clicáveis e aviso de que por órgão ainda é a proposta', str_contains($html,'id="t-ploa-etapas"')
        && str_contains($html,'R$ 138.578.707.381') && str_contains($html,'+R$ 206.117.933') && str_contains($html,'R$ 12.286.050.904') && str_contains($html,'aguardando sanção')
        && str_contains($html,'ainda são os da proposta') && str_contains($html,'href="https://www.alerj.rj.gov.br/Visualizar/Noticia/89509"') && !str_contains($html,'pode mudar na votação'));
    validar('/ploa com quatro anos: seletor com 2027 marcado, comparativo 2026 x 2027 com variação', str_contains($html,'<option value="2027" selected>') && str_contains($html,'<option value="2024">')
        && str_contains($html,'PLOA 2026 e PLOA 2027, por órgão') && str_contains($html,'ploa-comparativo'));
    validar('/ploa: série histórica com o total dos 4 anos, nota de valores nominais e colunas em SVG', str_contains($html,'id="t-ploa-serie"') && str_contains($html,'Série histórica: PLOA 2024 a 2027') && str_contains($html,'Valores nominais, sem correção pela inflação')
        && str_contains($html,'class="ploa-colunas"') && str_contains($html,'R$ 113,09 bi') && str_contains($html,'R$ 122,18 bi') && str_contains($html,'R$ 126,57 bi') && str_contains($html,'R$ 138,37 bi')
        && preg_match('~<thead><tr><th scope="col">Órgão</th>\s*<th[^>]*>2024</th>\s*<th[^>]*>2025</th>\s*<th[^>]*>2026</th>\s*<th[^>]*>2027</th>~', $html) === 1);
    validar('/ploa: órgão que não existe em 2027 (60000) mostra "—" e a legenda "não existia neste projeto"; Cidades sem nome antigo; Polícia Penal com o nome antigo',
        preg_match('~Intergeracional de Juventude e Envelhecimento</th>.*?title="não existia neste projeto".*?</tr>~s', $html) === 1
        && str_contains($html,'Polícia Penal (até 2026: Secretaria de Estado de Administração Penitenciária)') && !str_contains($html,'Cidades (até'));
    validar('/ploa: nota da reserva de 2024 só aparece em 2024', !str_contains($html,'Fundo Soberano'));
    [$html] = obter('http://'.$endereco.'/ploa?ano=2024');
    validar('/ploa?ano=2024: sem comparativo anterior x atual, com a série e a nota do Fundo Soberano', str_contains($html,'PLOA 2024: quanto cada pasta deve receber') && !str_contains($html,'t-ploa-comp') && !str_contains($html,'ploa-comparativo')
        && str_contains($html,'id="t-ploa-serie"') && str_contains($html,'Em 2024, R$ 234.458.545 da reserva ficam a cargo do Fundo Soberano'));
    [$html] = obter('http://'.$endereco.'/ploa?ano=2025');
    validar('/ploa?ano=2025: comparativo contra 2024', str_contains($html,'PLOA 2024 e PLOA 2025, por órgão') && str_contains($html,'ploa-comparativo'));
    [$html] = obter('http://'.$endereco.'/ploa?ano=2026');
    validar('/ploa?ano=2026: aviso e página como antes, sem o comparativo de etapas', str_contains($html,'O PLOA 2026 foi enviado') && str_contains($html,'pode mudar na votação') && !str_contains($html,'t-ploa-etapas"') && str_contains($html,'Total do projeto'));
    [$html] = obter('http://'.$endereco.'/ploa?ano=abc');
    validar('/ploa com ano inválido cai no mais recente', str_contains($html,'PLOA 2027: quanto'));
    [$html,$headers] = obter('http://'.$endereco.'/transparencia/secti/ploa');
    $ufaltam = array_filter(array_column($uosSecti,'nome'), fn($nm)=>!str_contains($html,e_($nm)));
    validar('/transparencia/secti/ploa: 200, as 9 UOs, total do órgão, função 19 e mínimo da FAPERJ', str_contains($headers,'200') && count($uosSecti) === 9 && !$ufaltam && str_contains($html,'R$ 6.783.141.451')
        && str_contains($html,'Função 19 – Ciência e Tecnologia') && str_contains($html,'R$ 1.182.896.320') && str_contains($html,'R$ 991.988.341') && str_contains($html,'R$ 760.417.868')
        && str_contains($html,'R$ 770.021.868') && !str_contains($html,'Atenção: a soma das unidades não bate'));
    validar('/transparencia/secti/ploa: situação do aprovado, aviso da proposta e link para o comparativo do Estado', str_contains($html,'aguardando sanção') && str_contains($html,'ainda são os da proposta')
        && str_contains($html,'href="/ploa?ano=2027#t-ploa-etapas"') && !str_contains($html,'pode mudar na votação') && !str_contains($html,'138.578.707.381'));
    validar('/transparencia/secti/ploa: comparativo, série do órgão por ano (colunas) e das UOs, com as notas dos dados', str_contains($html,'PLOA 2026 e PLOA 2027') && str_contains($html,'SECTI (órgão todo)')
        && str_contains($html,'Série histórica: PLOA 2024 a 2027') && str_contains($html,'class="ploa-colunas"') && str_contains($html,'R$ 4,23 bi') && str_contains($html,'R$ 4,50 bi') && str_contains($html,'R$ 4,74 bi')
        && str_contains($html,'(40401) aparece só nos projetos de 2024 e 2025') && str_contains($html,'(40670) aparece só no projeto de 2027')
        && preg_match('~\(40610\) vai de R\$ 2,5 mi em 2024 para R\$ 191,4 mi em 2025~', $html) === 1 && str_contains($html,'action="/transparencia/secti/ploa"')
        && preg_match('~não existia neste projeto~', $html) === 1);
    validar('/transparencia/secti/ploa: sem causas inventadas e sem bloco vazio (nenhum "—" sem legenda)', substr_count($html,'title="não existia neste projeto"') === substr_count($html,'não existia neste projeto</span>'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/ploa?ano=2024');
    validar('/transparencia/secti/ploa?ano=2024: série e UOs de 2024, sem função 19 (só existe em 2027) e sem comparativo anterior x atual', str_contains($html,'PLOA 2024: o que está previsto para a SECTI') && str_contains($html,'R$ 4.225.495.403')
        && str_contains($html,'id="t-ploa-serie"') && !str_contains($html,'t-ploa-f19') && !str_contains($html,'t-ploa-faperj') && !str_contains($html,'id="t-ploa-comp"'));
    [$html] = obter('http://'.$endereco.'/transparencia/secti/ploa?ano=2025');
    validar('/transparencia/secti/ploa?ano=2025: comparativo 2024 x 2025 e sem função 19', str_contains($html,'PLOA 2024 e PLOA 2025') && !str_contains($html,'t-ploa-f19'));
    // Com um ano só (os outros movidos na cópia de teste): sem seletor, sem comparativo e sem série, nas duas páginas.
    $movidos = [];
    foreach (['2024','2025','2026'] as $a) { rename($pasta.'/ploa-'.$a.'.json', $pasta.'/ploa-'.$a.'.json.off'); $movidos[] = $a; }
    try {
        foreach (['/ploa', '/transparencia/secti/ploa'] as $r) {
            [$html,$headers] = obter('http://'.$endereco.$r);
            validar($r.' com um ano só: 200, sem seletor, sem comparativo e sem série', str_contains($headers,'200') && str_contains($html,'PLOA 2027') && !str_contains($html,'name="ano"') && !str_contains($html,'ploa-comparativo')
                && !str_contains($html,'t-ploa-comp') && !str_contains($html,'t-ploa-serie') && !str_contains($html,'ploa-colunas'));
        }
    } finally { foreach ($movidos as $a) { rename($pasta.'/ploa-'.$a.'.json.off', $pasta.'/ploa-'.$a.'.json'); } }
    [$html,$headers] = obter('http://'.$endereco.'/empresas/n-nao-existe');
    validar('empresa desconhecida dá 404', str_contains($headers,'404'));
} finally { proc_terminate($proc); proc_close($proc); }
exit($falhas ? 1 : 0);
