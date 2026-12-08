<?php
/** Integração com esquema real, somente banco descartável local. */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
function config_valor(string $k, mixed $padrao = null): mixed { return $k === 'banco' ? ['host'=>'127.0.0.1','porta'=>3307,'nome'=>'doerj_fomento_teste','usuario'=>'root','senha'=>''] : $padrao; }
require RAIZ.'/app/Banco.php';
require RAIZ.'/app/Acervo.php';
require RAIZ.'/app/Fomento.php';
$falhas=0;
function checa(string $nome, mixed $valor, mixed $esperado): void { global $falhas; $ok=$valor===$esperado; $falhas+=(int)!$ok; echo ($ok?'ok ':'FALHA ').$nome."\n"; }
$adm=new PDO('mysql:host=127.0.0.1;port=3307','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$adm->exec('DROP DATABASE IF EXISTS doerj_fomento_teste');
$adm->exec('CREATE DATABASE doerj_fomento_teste CHARACTER SET utf8mb4');
foreach (glob(RAIZ.'/backend/db/[0-9]*.sql') as $arquivo) { Banco::pdo()->exec(file_get_contents($arquivo)); }
Banco::pdo()->beginTransaction();
for ($i=0;$i<23;$i++) {
    $id='fomento-'.$i;
    Banco::pdo()->prepare('INSERT INTO atos (id,data_pub,entidade_sistema,processo) VALUES (?, ?, ?, ?)')->execute([$id,$i===22?'2025-01-01':'2026-02-01',$i===21?'uerj':'faperj','SEI-260001/000001/2026']);
    Banco::pdo()->prepare('INSERT INTO ato_corpo (ato_id,texto) VALUES (?,?)')->execute([$id,'Pesquisa fictícia <script>alert(1)</script>']);
    Banco::pdo()->prepare('INSERT INTO ato_natureza (ato_id,natureza,origem) VALUES (?,?,?)')->execute([$id,$i===20?'pessoal':'fomento','regra']);
}
Banco::pdo()->commit();
$r=Fomento::buscar(Fomento::filtros([]));
checa('categoria fixa exclui pessoal', $r['total'],22);
checa('primeira página',count($r['itens']),20);
$segunda=Fomento::buscar(Fomento::filtros(['pagina'=>'2']));
checa('segunda página',count($segunda['itens']),2);
checa('paginação sem repetição',array_intersect(array_column($r['itens'],'id'),array_column($segunda['itens'],'id')),[]);
checa('entidade e ano combinam',Fomento::buscar(Fomento::filtros(['entidade'=>'faperj','ano'=>'2026']))['total'],20);
checa('busca textual real',Fomento::buscar(Fomento::filtros(['q'=>'Pesquisa','de'=>'2026-01-01','ate'=>'2026-12-31']))['total'],21);
checa('intervalo invertido não amplia consulta',Fomento::buscar(Fomento::filtros(['de'=>'2026-12-01','ate'=>'2026-01-01']))['total'],0);
$f=Fomento::filtros(['q'=>[],'entidade'=>[],'ano'=>[],'de'=>'2026-02-30','ate'=>[],'pagina'=>'999999999999999999999999','natureza'=>'pessoal']);
checa('entradas malformadas',[$f['q'],$f['entidade'],$f['ano'],$f['de'],$f['ate'],$f['pagina'],$f['natureza']],['','','','','',1,'fomento']);
checa('categoria injetada não troca recorte',Fomento::buscar($f)['total'],22);
checa('origem da classificação', $r['itens'][0]['origem_fomento'],'regra');
checa('link preserva filtros',Fomento::url(Fomento::filtros(['entidade'=>'uerj','ano'=>'2026','q'=>'Pesquisa']),2),'/fomento?q=Pesquisa&entidade=uerj&ano=2026&pagina=2');
exit($falhas?1:0);
