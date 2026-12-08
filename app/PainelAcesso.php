<?php

declare(strict_types=1);

/**
 * Acesso por link pessoal ao painel (/painel/, migração 046).
 *
 * O token tem 256 bits aleatórios e só aparece na chamada que o cria; o banco guarda o sha256. Quem tem o link vê o painel
 * até `expira` ou até alguém revogar. O painel relê a linha a cada pedido (`valido`), então revogar vale na hora.
 */
final class PainelAcesso
{
    /** Validades aceitas, em horas. 720 = 30 dias, para os participantes do piloto (decisão do usuário, 27/11/2026; docs/painel-piloto.md). */
    public const HORAS = [24, 48, 72, 720];

    /** Rótulo da validade para a tela: "48 horas", "30 dias". */
    public static function rotuloHoras(int $horas): string
    {
        return $horas % 24 === 0 && $horas > 72 ? ($horas / 24) . ' dias' : $horas . ' horas';
    }

    /** @return string o token (64 hex), mostrado UMA vez */
    public static function criar(string $nome, string $instituicao, int $horas, string $criadoPor): string
    {
        $nome = trim($nome);
        $instituicao = trim($instituicao);
        if ($nome === '' || mb_strlen($nome) > 120) { throw new InvalidArgumentException('Informe o nome (até 120 caracteres).'); }
        if ($instituicao === '' || mb_strlen($instituicao) > 160) { throw new InvalidArgumentException('Informe a instituição (até 160 caracteres).'); }
        if (!in_array($horas, self::HORAS, true)) { $horas = 48; }
        $token = bin2hex(random_bytes(32));
        Banco::pdo()->prepare('INSERT INTO painel_acesso (nome, instituicao, token_hash, criado, criado_por, expira) VALUES (?, ?, ?, NOW(), ?, DATE_ADD(NOW(), INTERVAL ? HOUR))')
            ->execute([$nome, $instituicao, hash('sha256', $token), mb_substr(trim($criadoPor), 0, 100), $horas]);
        return $token;
    }

    /** O acesso do token, se existir, não estiver expirado nem revogado; senão null (sem dizer o motivo). */
    public static function entrar(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/D', $token)) { return null; }
        $hash = hash('sha256', $token);
        $a = Banco::um('SELECT * FROM painel_acesso WHERE token_hash = ? AND revogado IS NULL AND expira > NOW()', [$hash]);
        return $a && hash_equals((string)$a['token_hash'], $hash) ? $a : null;
    }

    /** Relê o acesso a cada pedido: expirou ou foi revogado, null. */
    public static function valido(int $id): ?array
    {
        return $id > 0 ? Banco::um('SELECT * FROM painel_acesso WHERE id = ? AND revogado IS NULL AND expira > NOW()', [$id]) : null;
    }

    public static function revogar(int $id, string $quem): bool
    {
        $q = Banco::pdo()->prepare('UPDATE painel_acesso SET revogado = NOW(), revogado_por = ? WHERE id = ? AND revogado IS NULL');
        $q->execute([mb_substr(trim($quem), 0, 100), $id]);
        return $q->rowCount() === 1;
    }

    /** Todos os links, mais novos primeiro, sem o hash. `situacao`: ativo, expirado ou revogado. */
    public static function lista(): array
    {
        return Banco::todos('SELECT a.id, a.nome, a.instituicao, a.criado, a.criado_por, a.expira, a.revogado, a.revogado_por, a.primeiro_acesso, a.ultimo_acesso,'
            . " CASE WHEN a.revogado IS NOT NULL THEN 'revogado' WHEN a.expira <= NOW() THEN 'expirado' ELSE 'ativo' END AS situacao,"
            . ' (SELECT COUNT(*) FROM painel_acesso_log l WHERE l.acesso_id = a.id) AS paginas FROM painel_acesso a ORDER BY a.id DESC');
    }

    public static function acessos(int $id): array
    {
        return Banco::todos('SELECT quando, caminho, ip FROM painel_acesso_log WHERE acesso_id = ? ORDER BY id DESC LIMIT 200', [$id]);
    }

    /** IPv4 com o último octeto zerado; IPv6 só o /48. Endereço inválido, null. */
    public static function ipTruncado(string $ip): ?string
    {
        $bin = @inet_pton($ip);
        if ($bin === false) { return null; }
        if (strlen($bin) === 4) { return inet_ntop(substr($bin, 0, 3) . "\0"); }
        return inet_ntop(substr($bin, 0, 6) . str_repeat("\0", 10));
    }

    /**
     * Marca primeiro e último acesso e grava a página vista, no máximo 1 linha por minuto por acesso e caminho.
     * O $caminho nunca leva o token (quem chama passa só o caminho e a consulta sem `t` nem `q`).
     */
    public static function log(int $id, string $caminho, string $ip = '', string $agente = ''): void
    {
        $caminho = mb_substr($caminho, 0, 255);
        Banco::pdo()->prepare('UPDATE painel_acesso SET primeiro_acesso = COALESCE(primeiro_acesso, NOW()), ultimo_acesso = NOW() WHERE id = ?')->execute([$id]);
        if (Banco::valor('SELECT 1 FROM painel_acesso_log WHERE acesso_id = ? AND caminho = ? AND quando > DATE_SUB(NOW(), INTERVAL 1 MINUTE) LIMIT 1', [$id, $caminho])) { return; }
        Banco::pdo()->prepare('INSERT INTO painel_acesso_log (acesso_id, quando, caminho, ip, agente) VALUES (?, NOW(), ?, ?, ?)')
            ->execute([$id, $caminho, self::ipTruncado($ip), $agente === '' ? null : mb_substr($agente, 0, 160)]);
    }

    /** Autor gravado nas marcações feitas pelo link: "NOME (INSTITUIÇÃO) via link", em 100 caracteres sem perder o final. */
    public static function autor(array $acesso): string
    {
        return mb_substr($acesso['nome'] . ' (' . $acesso['instituicao'] . ')', 0, 91) . ' via link';
    }
}
