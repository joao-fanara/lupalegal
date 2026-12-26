<?php
/** Protótipo isolado. A seleção só pode ocorrer após controle de acesso do roteador. */
declare(strict_types=1);
final class AuditoriaGeracao
{
    private const MAX_BYTES = 32 * 1024 * 1024;
    private function __construct(private string $dir, public readonly ?string $id, private array $manifesto, private ?int $uid) {}
    private static function idValido(string $id): bool { return preg_match('/^[a-f0-9]{64}$/D', $id) === 1; }
    public static function caminhoValido(string $rel): bool
    {
        return in_array($rel, ['indice.json','desenhos.json','regras.json','cobertura.json','autenticacao.json','archify/painel-visao-geral.html','archify/painel-funcoes.html'], true)
            || preg_match('~^docs/(?:leia-me|[0-9]{2}-[a-z0-9-]{1,80})\.html$~D', $rel) === 1
            || preg_match('~^desenhos/[a-z0-9-]{1,80}\.svg$~D', $rel) === 1;
    }
    private static function diretorioReal(string $dir, ?int $uid = null, bool $selado = false): string
    {
        clearstatcache(true);
        $r = realpath($dir);
        if ($r === false || !is_dir($r) || is_link($dir) || ($uid !== null && $r !== $dir)) { throw new RuntimeException('Geração indisponível'); }
        if ($uid !== null) {
            $st = lstat($r);
            $mode = $selado ? 0500 : 0700;
            if (!$st || $st['uid'] !== $uid || ($st['mode'] & 0777) !== $mode) { throw new RuntimeException('Diretório não privado/selado'); }
        }
        return $r;
    }
    /** O UID é confiável/configurado, não vindo da sessão/pedido. Store privado e geração imutável são pré-condições. */
    private static function abrirRegular(string $dir, string $rel, int $max = self::MAX_BYTES, ?int $uid = null, bool $selado = false, int $tentativas = 1): array
    {
        for ($i=0; $i<$tentativas; $i++) {
            try {
                clearstatcache(true);
                $root = self::diretorioReal($dir, $uid, $selado);
                $path = $root . '/' . $rel;
                if ($uid !== null && dirname($path) !== $root) { self::diretorioReal(dirname($path), $uid, $selado); }
                if (realpath($path) !== $path || is_link($path) || !is_file($path)) { throw new RuntimeException('Arquivo indisponível'); }
                $fd = @fopen($path, 'rb');
                if ($fd === false) { throw new RuntimeException('Arquivo indisponível'); }
                try {
                    $stat = fstat($fd);
                    clearstatcache(true, $path);
                    $lst = @lstat($path);
                    if (!$stat || !$lst || ($stat['mode'] & 0170000) !== 0100000 || $stat['ino'] !== $lst['ino'] || $stat['dev'] !== $lst['dev']
                        || $stat['size'] < 0 || $stat['size'] > $max) { throw new RuntimeException('Arquivo indisponível'); }
                    if ($uid !== null && ($stat['uid'] !== $uid || $stat['nlink'] !== 1 || ($stat['mode'] & 0777) !== 0400)) { throw new RuntimeException('Arquivo não privado/selado'); }
                    return [$fd, (int) $stat['size']];
                } catch (Throwable $e) { fclose($fd); throw $e; }
            } catch (RuntimeException $e) {
                if ($i+1 >= $tentativas) { throw $e; }
                usleep(1000);
            }
        }
        throw new RuntimeException('Arquivo indisponível');
    }
    private static function pequeno(string $store, string $nome, int $max, int $uid): string
    {
        [$fd,$size]=self::abrirRegular($store,$nome,$max,$uid,false,3);
        try { $s=stream_get_contents($fd); if(!is_string($s)||strlen($s)!==$size) throw new RuntimeException('Leitura falhou'); return $s; }
        finally { fclose($fd); }
    }
    /** State é obrigatório, regular, protegido, monotônico (never -> activated, nunca volta).
     * Store/estado inacessível, pointer ausente após ativação ou formato inválido falham fechados.
     * Rollback usa current = flat, sem remover ponteiro nem state. */
    public static function atual(string $store, int $uid): ?string
    {
        $root=self::diretorioReal($store,$uid);
        $estado=self::pequeno($root,'state',10,$uid);
        clearstatcache(true);
        if ($estado==="never\n") {
            // Só nunca ativado possui current ausente. Store existente e privado já validados.
            if (@lstat($root.'/current')!==false) throw new RuntimeException('Estado inconsistente');
            return null;
        }
        if ($estado!=="activated\n") throw new RuntimeException('Estado inválido');
        $s=self::pequeno($root,'current',65,$uid);
        if ($s==="flat\n") return null;
        if (!preg_match('/^([a-f0-9]{64})\n$/D',$s,$m)) throw new RuntimeException('Ponteiro inválido');
        return $m[1];
    }
    /** ID ausente é 404 apenas após store/releases canônicos e privados verificados. */
    public static function existe(string $store, string $id, int $uid): bool
    {
        if (!self::idValido($id)) return false;
        $root=self::diretorioReal($store,$uid);
        $pai=self::diretorioReal($root.'/releases',$uid);
        clearstatcache(true);
        $path=$pai.'/'.$id;
        if (@lstat($path)===false) return false;
        self::diretorioReal($path,$uid,true);
        return true;
    }
    /** Flat preservado para todos os URLs legados. Geração explícita nunca cai para flat. */
    public static function abrir(string $flat, string $store, ?string $id, int $uid): self
    {
        if ($id === null) { return new self(self::diretorioReal($flat), null, [], null); }
        if (!self::idValido($id)) { throw new InvalidArgumentException('Geração inválida'); }
        $root = self::diretorioReal($store,$uid);
        self::diretorioReal($root.'/releases',$uid);
        $dir = $root . '/releases/' . $id;
        self::diretorioReal($dir,$uid,true);
        if (realpath($dir) !== $dir || is_link($dir)) { throw new RuntimeException('Geração indisponível'); }
        [$fd, $size] = self::abrirRegular($dir, 'manifesto.json', 65536,$uid,true);
        try { $raw = stream_get_contents($fd); } finally { fclose($fd); }
        if (!is_string($raw) || strlen($raw) !== $size || !hash_equals($id, hash('sha256', $raw))) { throw new RuntimeException('Manifesto inválido'); }
        $m = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($m) || ($m['schema'] ?? null) !== 1 || !is_array($m['arquivos'] ?? null)) { throw new RuntimeException('Manifesto inválido'); }
        foreach ($m['arquivos'] as $path => $v) {
            if (!is_string($path) || !self::caminhoValido($path) || !is_array($v) || !isset($v['sha256'],$v['bytes'])
                || !is_string($v['sha256']) || !self::idValido($v['sha256']) || !is_int($v['bytes']) || $v['bytes'] < 0 || $v['bytes'] > self::MAX_BYTES) { throw new RuntimeException('Manifesto inválido'); }
        }
        foreach (['indice.json','regras.json','cobertura.json','autenticacao.json','desenhos.json'] as $req) {
            if (!isset($m['arquivos'][$req])) { throw new RuntimeException('Manifesto incompleto'); }
        }
        return new self($dir, $id, $m['arquivos'], $uid);
    }
    /** Mesmo FD para hash, tamanho e leitura. Caller fecha. */
    public function abrirArquivo(string $rel): array
    {
        if (!self::caminhoValido($rel) || ($this->id !== null && !isset($this->manifesto[$rel]))) { throw new InvalidArgumentException('Arquivo inválido'); }
        [$fd, $size] = self::abrirRegular($this->dir,$rel,self::MAX_BYTES,$this->uid,$this->id!==null);
        try {
            if ($this->id !== null) {
                $v = $this->manifesto[$rel]; $h = hash_init('sha256');
                if ($size !== $v['bytes'] || hash_update_stream($h, $fd) !== $size || !hash_equals($v['sha256'], hash_final($h)) || !rewind($fd)) { throw new RuntimeException('Integridade inválida'); }
            }
            return [$fd, $size];
        } catch (Throwable $e) { fclose($fd); throw $e; }
    }
    public function ler(string $rel): string
    {
        [$fd,$size]=$this->abrirArquivo($rel);
        try { $s=stream_get_contents($fd); if (!is_string($s)||strlen($s)!==$size) throw new RuntimeException('Leitura falhou'); return $s; }
        finally { fclose($fd); }
    }
    public function url(string $sufixo = ''): string
    {
        return '/painel/auditoria' . ($this->id === null ? '' : '/g/' . $this->id) . $sufixo;
    }
    /** Reescreve só atributos reais de elementos e sufixos permitidos.
     * Exclusivo para fragmento HTML gerado/autenticado. Não usar nos downloads autenticados. */
    public function links(string $html): string
    {
        if ($this->id === null) return $html;
        if (!class_exists(DOMDocument::class)) throw new RuntimeException('Parser HTML indisponível');
        $dom=new DOMDocument('1.0','UTF-8');
        $anterior=libxml_use_internal_errors(true);
        try {
            if (!$dom->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>',LIBXML_NONET)) throw new RuntimeException('HTML inválido');
            $attrs=['a'=>'href','img'=>'src','form'=>'action'];
            foreach($attrs as $tag=>$attr) {
                foreach($dom->getElementsByTagName($tag) as $el) {
                    if(!$el->hasAttribute($attr)) continue;
                    $u=$el->getAttribute($attr);
                    $base='/painel/auditoria';
                    if(!str_starts_with($u,$base)) continue;
                    $suffix=substr($u,strlen($base));
                    $page=preg_match('~^(?:\?doc=[a-z0-9-]{1,80}(?:#[A-Za-z0-9_-]{1,100})?)?$~D',$suffix)===1;
                    $svg=preg_match('~^/desenho/[a-z0-9-]{1,80}\.svg$~D',$suffix)===1;
                    $asset=preg_match('~^/(?:(?:regras|cobertura|autenticacao)\.json|archify/(?:painel-visao-geral|painel-funcoes)\.html)$~D',$suffix)===1;
                    if(($tag==='a'&&($page||$svg||$asset))||($tag==='img'&&$svg)||($tag==='form'&&$suffix==='')) $el->setAttribute($attr,$this->url($suffix));
                }
            }
            $body=$dom->getElementsByTagName('body')->item(0);
            if (!$body) throw new RuntimeException('HTML inválido');
            $out=''; foreach($body->childNodes as $node) $out.=$dom->saveHTML($node);
            return $out;
        } finally {libxml_clear_errors();libxml_use_internal_errors($anterior);}
    }
}
