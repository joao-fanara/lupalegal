<?php
final class PainelAcesso {
 public static function entrar($t):?array{return $t===str_repeat('a',64)?['id'=>1]:null;}
 public static function valido($id):?array{return $id===1&&!is_file(RAIZ.'/revoked')?['id'=>1]:null;}
 public static function log(...$args):void{file_put_contents(RAIZ.'/log.fixture',json_encode($args[1])."\n",FILE_APPEND);}
}
