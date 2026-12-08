<?php
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
$cfg=['host'=>'127.0.0.1','porta'=>3307,'nome'=>'doerj_processo_teste','usuario'=>'root','senha'=>''];
function config_valor(string $k, mixed $p=null): mixed { global $cfg; return $k==='banco'?$cfg:$p; }
require RAIZ.'/app/Banco.php';
require RAIZ.'/app/Acervo.php';
require RAIZ.'/app/Processo.php';
$falhas=0;
function checa(string $n, mixed $v, mixed $e): void { global $falhas; $ok=$v===$e; $falhas+=(int)!$ok; echo ($ok?'ok ':'FALHA ').$n.($ok?'':' '.var_export([$v,$e],true))."\n"; }
$adm=new PDO('mysql:host=127.0.0.1;port=3307','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_processo_teste');
$adm->exec('CREATE DATABASE doerj_processo_teste CHARACTER SET utf8mb4');
foreach (glob(RAIZ.'/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }
function ato(string $id,string $data,?string $proc,string $ent='secti'): void {
    Banco::pdo()->prepare('INSERT INTO atos (id,data_pub,processo,entidade_sistema,ementa) VALUES (?,?,?,?,?)')->execute([$id,$data,$proc,$ent,'=Objeto fictício <script>']);
}
$p='SEI-260001/000001/2024';
ato('antigo','2024-01-01',$p); ato('novo','2026-01-01','SEI260001/000001/2024');
ato('outra-entidade','2025-01-01',$p,'uerj'); ato('proximo','2026-01-01','SEI-260001/000011/2024');
ato('derivado','2025-06-01',null);
Banco::pdo()->prepare("INSERT INTO contratacao_instrumento (ato_id,ordem,tipo,processo) VALUES ('derivado',0,'contrato',?),('novo',0,'contrato',?)")->execute([$p,$p]);
Banco::pdo()->prepare("INSERT INTO licitacao_publicacao (ato_id,fase,processo) VALUES ('derivado','resultado',?)")->execute([$p]);
$f=Processo::filtros(['processo'=>$p]); $r=Processo::consultar($f);
checa('fontes deduplicadas e histórico entre anos',$r['total'],4);
checa('cronologia crescente',array_column($r['itens'],'id'),['antigo','outra-entidade','derivado','novo']);
checa('fontes de mesmo ato preservadas',$r['itens'][2]['fontes'],'contratação, licitação');
checa('entidade exata',Processo::consultar(Processo::filtros(['processo'=>$p,'entidade'=>'secti']))['total'],3);
checa('sem registro',Processo::consultar(Processo::filtros(['processo'=>'SEI-260001/999999/2024']))['total'],0);
foreach ([['processo'=>[$p]],['processo'=>'%'],['processo'=>'260001'],['processo'=>$p,'entidade'=>'inexistente']] as $entrada) { checa('entrada inválida rejeitada',Processo::filtros($entrada)['erro']!=='',true); }
ato('legado','2010-01-01','E-26/001/2010'); ato('legado-proximo','2010-01-01','E26/001/2010');
checa('legado preserva pontuação',Processo::consultar(Processo::filtros(['processo'=>'E-26/001/2010']))['total'],1);
for($i=0;$i<23;$i++) { ato('pagina-'.$i,'2026-02-01',$p); }
checa('paginação',count(Processo::consultar(Processo::filtros(['processo'=>$p,'pagina'=>2]))['itens']),7);
$stream=fopen('php://temp','w+'); Processo::exportarCsv($stream,$f); rewind($stream); $csv=stream_get_contents($stream); fclose($stream);
checa('CSV inclui todas páginas',substr_count($csv,"'=Objeto fictício"),27);
checa('CSV registra ressalva e geração',str_contains($csv,'gerado_em') && str_contains($csv,'não comprova'),true);
exit($falhas?1:0);
