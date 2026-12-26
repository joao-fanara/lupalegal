<?php
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
function config_valor($k,$default){
 if($k==='auditoria_geracoes_habilitada')return is_file(RAIZ.'/enabled');
 if($k==='auditoria_geracoes_uid')return fileowner(RAIZ.'/app/dados/auditoria-geracoes');
 return $default;
}
function cabecalhos_de_seguranca():void {
 header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');header('X-Content-Type-Options: nosniff');
 header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");
 header('Content-Type: text/html; charset=utf-8');
}
function e(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function ver(string $view,array $dados=[]):void{extract($dados,EXTR_SKIP);if($view==='painel/auditoria'){require RAIZ.'/app/Views/painel/auditoria.php';}else{echo 'fixture negado';}}
