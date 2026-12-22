<?php
/** Auxiliar de provar_siga_foto.py: roda o detector de verdade (Empresas::fatoresSiga) no banco descartável e imprime [raiz, fator, detalhe] em JSON. */
declare(strict_types=1);
define('RAIZ', dirname(__DIR__));
ini_set('memory_limit', '1G');
[, $banco, $corte] = $argv;
if (!preg_match('/^doerj_siga_foto_teste_[0-9a-f]{8}$/D', $banco)) { fwrite(STDERR, "só roda em banco descartável de teste\n"); exit(1); }
$cfg = ['host' => getenv('DOERJ_HOST') ?: '127.0.0.1', 'porta' => (int) (getenv('DOERJ_PORT') ?: 3307), 'nome' => $banco,
    'usuario' => getenv('DOERJ_USER') ?: 'root', 'senha' => getenv('DOERJ_SENHA') ?: ''];
function config_valor(string $k, mixed $padrao = null): mixed { global $cfg; return $k === 'banco' ? $cfg : $padrao; }
foreach (['Banco', 'Acervo', 'Contratacoes', 'Empresas'] as $c) { require RAIZ . "/app/$c.php"; }
$r = Empresas::comCorte($corte, true, static fn () => Empresas::fatoresSiga());
echo json_encode(array_map(static fn (array $x): array => array_slice($x, 0, 3), $r), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
