<?php
/** Banco MySQL de teste com nome próprio por execução, para duas provas simultâneas não se apagarem. */
declare(strict_types=1);

/** Cria `<base>_<8 hex>`; com $apagarAoSair, apaga ao fim do processo. Devolve o nome. */
function banco_teste_criar(PDO $adm, string $base, bool $apagarAoSair = true): string
{
    $nome = $base . '_' . bin2hex(random_bytes(4));
    $adm->exec("CREATE DATABASE $nome CHARACTER SET utf8mb4");
    if ($apagarAoSair) {
        register_shutdown_function(static function () use ($adm, $nome): void {
            try { $adm->exec("DROP DATABASE IF EXISTS $nome"); } catch (Throwable $e) { /* já não existe */ }
        });
    }
    return $nome;
}

function banco_teste_arquivo(string $base): string
{
    return dirname(__DIR__) . '/tmp/banco-' . $base . '.txt';
}

/** Produtor de cadeia: apaga o banco da execução anterior desta cópia e publica o novo nome. */
function banco_teste_publicar(PDO $adm, string $base, string $nome): void
{
    $arquivo = banco_teste_arquivo($base);
    $anterior = is_file($arquivo) ? trim((string) file_get_contents($arquivo)) : '';
    if ($anterior !== '' && $anterior !== $nome && preg_match('/^[a-z0-9_]+$/', $anterior)) {
        $adm->exec("DROP DATABASE IF EXISTS $anterior");
    }
    if (!is_dir(dirname($arquivo))) { mkdir(dirname($arquivo), 0777, true); }
    file_put_contents($arquivo, $nome);
}

/** Consumidor de cadeia: lê o nome publicado pelo produtor ou aborta com mensagem clara. */
function banco_teste_ler(string $base): string
{
    $arquivo = banco_teste_arquivo($base);
    $nome = is_file($arquivo) ? trim((string) file_get_contents($arquivo)) : '';
    if (!preg_match('/^[a-z0-9_]+$/', $nome)) {
        $produtor = $base === 'doerj_credito_teste' ? 'tests/provar_credito.php' : 'tests/provar_contratacoes.php';
        fwrite(STDERR, "banco de teste '$base' não publicado: rode antes $produtor\n");
        exit(1);
    }
    return $nome;
}
