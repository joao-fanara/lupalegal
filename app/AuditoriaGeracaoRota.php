<?php
/** Adaptador apenas das novas rotas versionadas. Chamador DEVE ter verificado ACL real antes. */
declare(strict_types=1);
require_once __DIR__.'/AuditoriaGeracao.php';
final class AuditoriaGeracaoRota
{
    private static function headers(): void
    {
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
        header('Referrer-Policy: no-referrer');
    }
    private static function erro(int $status, string $metodo): never
    {
        self::headers(); http_response_code($status);
        if ($status===405) header('Allow: GET, HEAD');
        header('Content-Type: text/plain; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
        if ($metodo !== 'HEAD') echo $status === 404 ? 'Arquivo ou página não encontrado.' : ($status === 405 ? 'Método não permitido.' : 'Auditoria temporariamente indisponível.');
        exit;
    }
    private static function asset(string $suffix): ?array
    {
        if (preg_match('~^/desenho/([a-z0-9-]{1,80})\.svg$~D',$suffix,$m)) {
            return ['desenhos/'.$m[1].'.svg','image/svg+xml',"default-src 'none'; style-src 'unsafe-inline'"];
        }
        if (preg_match('~^/(regras|cobertura|autenticacao)\.json$~D',$suffix,$m)) {
            return [$m[1].'.json','application/json; charset=utf-8',"default-src 'none'"];
        }
        if (preg_match('~^/archify/(painel-visao-geral|painel-funcoes)\.html$~D',$suffix,$m)) {
            return ['archify/'.$m[1].'.html','text/html; charset=utf-8',"default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data: blob:; font-src data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'"];
        }
        return null;
    }
    /** Opção false: novas URLs 404 e legado não usa este adaptador. Render devolve HTML completo e registra página. */
    public static function atender(string $path,string $metodo,bool $habilitado,string $flat,string $store,?int $uid,callable $render): never
    {
        self::headers();
        if (!in_array($metodo,['GET','HEAD'],true)) self::erro(405,$metodo);
        if (!$habilitado) self::erro(404,$metodo);
        $atual=$path==='/painel/auditoria/atual'; $suffix=''; $asset=null;
        if (!$atual) {
            if (!preg_match('~^/painel/auditoria/g/([a-f0-9]{64})(/[^?]*)?$~D',$path,$m)) self::erro(404,$metodo);
            $id=$m[1];$suffix=$m[2]??'';
            if($suffix!=='' && ($asset=self::asset($suffix))===null) self::erro(404,$metodo);
        }
        if($uid===null || $uid<0) self::erro(503,$metodo);
        try {
            if($atual) {
                $id=AuditoriaGeracao::atual($store,$uid);
                $geracao=AuditoriaGeracao::abrir($flat,$store,$id,$uid);
                header('Location: '.$geracao->url(),true,302);exit;
            }
            // ID estrito já validado. Store canonical/integridade validados pelo helper; arquivo ausente = 404.
            clearstatcache(true);
            if(!AuditoriaGeracao::existe($store,$id,$uid)) self::erro(404,$metodo);
            $geracao=AuditoriaGeracao::abrir($flat,$store,$id,$uid);
            if($asset!==null) {
                [$rel,$mime,$csp]=$asset;
                try { [$fd,$size]=$geracao->abrirArquivo($rel); }
                catch(InvalidArgumentException) { self::erro(404,$metodo); }
                try {
                    header('Content-Type: '.$mime);header('Content-Security-Policy: '.$csp);
                    header('Content-Length: '.(string)$size);
                    if($metodo==='GET') fpassthru($fd);
                } finally { fclose($fd); }
                exit;
            }
            // HTML derivado da apresentação, não se anuncia hash do arquivo fonte.
            $body=$render($geracao);
            if(!is_string($body)) throw new RuntimeException('Render inválido');
            header('Content-Type: text/html; charset=utf-8');
            header('Content-Length: '.(string)strlen($body));
            if($metodo==='GET') echo $body;
            exit;
        } catch(Throwable $e) {
            // Não vazar mensagem interna, diretório, token nem conteúdo.
            self::erro(503,$metodo);
        }
    }
}
