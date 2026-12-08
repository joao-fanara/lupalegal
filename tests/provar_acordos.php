<?php
/** Prova consulta e rota /acordos em MySQL descartável; nunca usa config/config.php ou banco de produção. */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307),
    'nome' => 'doerj_acordos_teste', 'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
require RAIZ . '/app/Acordos.php';
$falhas = 0;
function checa(string $nome, bool $ok): void { global $falhas; if (!$ok) {$falhas++;} echo ($ok ? 'ok ' : 'FALHA ') . $nome . "\n"; }
$adm = new PDO(sprintf('mysql:host=%s;port=%d', $cfg['host'], $cfg['porta']), $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_acordos_teste');
$adm->exec('CREATE DATABASE doerj_acordos_teste CHARACTER SET utf8mb4');
foreach (glob(RAIZ . '/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }
function acordo(string $id, string $pub, string $entidade, string $parceiro, string $tipo, ?string $municipio, ?string $fim, string $fonte = 'extrato'): void {
    Banco::pdo()->prepare('INSERT INTO atos (id,data_pub,entidade_sistema) VALUES (?,?,?)')->execute([$id,$pub,$entidade]);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id,'Texto fictício']);
    Banco::pdo()->prepare('INSERT INTO acordo_instrumento (ato_id,ordem,fonte,tipo,instrumento,parceiro,tipo_parceiro,municipio,objeto,processo,fim)'
        . ' VALUES (?,0,?,?,?,?,?,?,?,?,?)')->execute([$id,$fonte,'acordo','Convênio <script>alert(1)</script>',$parceiro,$tipo,$municipio,'Objeto fictício','SEI-260006/000001/2026',$fim]);
}
acordo('extrato-marica', '2026-03-01', 'uerj', 'Município de Maricá', 'municipio', 'Maricá', '2029-01-01');
acordo('portaria-marica', '2026-10-01', 'uerj', 'Prefeitura Municipal de Maricá', 'municipio', 'Maricá', null, 'portaria');
acordo('faetec-mage', '2025-02-01', 'faetec', 'MUNICIPIO DE MAGÉ', 'municipio', 'Magé', '2025-12-31');
acordo('uenf-empresa', '2026-05-01', 'uenf', 'Empresa Fictícia Ltda', 'empresa', null, null);
$hoje = new DateTimeImmutable('2026-10-26');
$r = Acordos::consultar(Acordos::filtros([]), $hoje);
checa('padrão é o sistema inteiro e junta extrato e portaria do mesmo município', $r['total'] === 3);
checa('dois municípios contados', $r['resumo']['municipios'] === 2);
checa('término futuro só onde lido e não vencido', $r['resumo']['vigentes'] === 1);
checa('filtro de tipo', Acordos::consultar(Acordos::filtros(['tipo'=>'empresa']), $hoje)['total'] === 1);
checa('filtro de ano', Acordos::consultar(Acordos::filtros(['ano'=>'2025']), $hoje)['total'] === 1);
checa('busca sem acento acha município', Acordos::consultar(Acordos::filtros(['q'=>'marica']), $hoje)['total'] === 1);
checa('entidade isolada', Acordos::consultar(Acordos::filtros(['recorte'=>'faetec']), $hoje)['total'] === 1);
$f = Acordos::filtros(['recorte'=>['x'],'tipo'=>'<script>','ano'=>'2026 OR 1','pagina'=>'-3']);
checa('filtros malformados voltam ao padrão', [$f['recorte'],$f['tipo'],$f['ano'],$f['pagina']] === ['sistema','','',1]);

// Rota real, servidor embutido do PHP.
$alvo = RAIZ . '/tmp/acordos-http';
function copiar(string $origem, string $destino): void {
    if (!is_dir($destino)) { mkdir($destino,0777,true); }
    foreach (new DirectoryIterator($origem) as $i) {
        if ($i->isDot()) { continue; }
        $i->isDir() ? copiar($i->getPathname(),$destino.'/'.$i->getFilename()) : copy($i->getPathname(),$destino.'/'.$i->getFilename());
    }
}
copiar(RAIZ.'/app',$alvo.'/app');
copiar(RAIZ.'/public',$alvo.'/public');
@mkdir($alvo.'/config');
file_put_contents($alvo.'/config/config.php','<?php return '.var_export(['banco'=>$cfg,'debug'=>true,'homologacao'=>true],true).';');
file_put_contents($alvo.'/router.php','<?php $p=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH); '
    .'$r=realpath(__DIR__."/public".$p); if($r && is_file($r)){return false;} require __DIR__."/public/index.php";');
$s = stream_socket_server('tcp://127.0.0.1:0'); $endereco = stream_socket_get_name($s,false); fclose($s);
$proc = proc_open([PHP_BINARY,'-S',$endereco,'-t',$alvo.'/public',$alvo.'/router.php'],[0=>['pipe','r'],1=>['file',$alvo.'/servidor.log','a'],2=>['file',$alvo.'/servidor.log','a']],$pipes,$alvo);
try {
    for ($i=0;$i<50;$i++) { $c=@stream_socket_client('tcp://'.$endereco,$errno,$erro,.1); if ($c) {fclose($c);break;} usleep(50000); }
    $html = (string) file_get_contents('http://'.$endereco.'/transparencia/secti/acordos?q=Mar%C3%ADc%C3%A1',false,stream_context_create(['http'=>['ignore_errors'=>true,'timeout'=>30]]));
    $cab = implode("\n", $http_response_header ?? []);
    checa('rota responde 200', str_contains($cab,'200'));
    checa('mostra parceiro, fonte e link para o ato', str_contains($html,'Maricá') && str_contains($html,'Portaria de gestor') && str_contains($html,'/ato/'));
    checa('não injeta HTML do Diário', !str_contains($html,'<script>alert(1)'));
    checa('documento inteiro, sem erro PHP', str_contains($html,'</html>') && !str_contains($html,'Fatal error') && !str_contains($html,'Warning:'));
} finally { proc_terminate($proc); }
exit($falhas ? 1 : 0);
