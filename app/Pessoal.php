<?php

declare(strict_types=1);

/** Duas revisões simultâneas da mesma decisão: a segunda chegou com versão velha. */
final class ConflitoDeVersao extends RuntimeException
{
}

/**
 * O observatório de nomeações e exonerações (área interna).
 *
 * Spec: docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md
 *
 * Os filtros, os indicadores, a lista e o CSV passam todos por `onde()`: é isso
 * que garante que os números da tela e os do arquivo são os mesmos. Indicador de
 * pessoas e de decisões são medidas diferentes e saem separados. Nada aqui
 * estima quadro ocupado: nomeações menos exonerações desde zero não é estoque.
 */
final class Pessoal
{
    public const TIPOS = ['nomeacao' => 'Nomeação', 'exoneracao' => 'Exoneração',
                          'sem_efeito' => 'Tornado sem efeito', 'retificacao' => 'Retificação'];
    public const ESTADOS = ['candidato' => 'Candidato', 'conferido' => 'Conferido',
                            'rejeitado' => 'Rejeitado', 'substituido' => 'Substituído'];
    /** Campos que o revisor pode corrigir. */
    public const EDITAVEIS = ['pessoa', 'pessoa_chave', 'id_funcional', 'cargo', 'simbolo', 'orgao_cargo', 'tipo'];
    public const PAPEIS = ['nomeacao' => 'Nomeação', 'exoneracao' => 'Exoneração',
                           'transferencia' => 'Transferência de ocupante', 'outro' => 'Outro'];
    /**
     * Quem a decisão identifica como pessoa: o código que o revisor definiu e, na falta
     * dele, o ID funcional (chave forte, publicada no próprio Diário). Nome sozinho não
     * identifica ninguém: homônimos e grafias diferentes.
     */
    private const IDENTIDADE = "COALESCE(d.pessoa_chave, CASE WHEN d.id_funcional IS NOT NULL THEN CONCAT('F', d.id_funcional) END)";

    /**
     * Filtros da URL, validados. Valor fora da lista vira vazio, como na busca.
     * Sem `estado` o padrão é `todos` (lista e CSV); os indicadores contam só o conferido, por conta própria.
     *
     * @return array{de:string,ate:string,tipo:string,estado:string,pessoa:string,orgao:string,simbolo:string}
     */
    /** Início do ano do observatório e o trecho do nome que reúne a SECTI e a SEDEICS-CTI (casa com LIKE). */
    public const DE_PADRAO = '2026-01-01';
    public const ORGAO_PADRAO = 'Ciência, Tecnologia e Inovação';

    /** Correções de grafia (chave já normalizada por `chaveOrgao`) que a regra geral não alcança. */
    private const ORGAO_ALIAS = [
        'habitacaoeinteressesocial' => 'habitacaodeinteressesocial', 'desenvolvimentoeconomica' => 'desenvolvimentoeconomico',
        'ambientesustentabilidade' => 'ambienteesustentabilidade', 'administracaopenitenciariaa' => 'administracaopenitenciaria',
        'transporteemobilidadeurbana' => 'transportesemobilidadeurbana', 'policiapena' => 'policiapenal',
        'estadodepoliciapenal' => 'policiapenal', 'fundacaouniversidade' => 'universidade',
        'desenvolvimentosocialedireitoshumanos' => 'desenvolvimentosocialededireitoshumanos',
        'departamentoestadualdetransito' => 'departamentodetransito',
        'departamentodetransportesrodoviario' => 'departamentodetransportesrodoviarios',
        'centrodetecnologiadeinformacaoecomunicacao' => 'centrodetecnologiadainformacaoecomunicacao',
        'fundacaoleaoxiiiflxiii' => 'fundacaoleaoxiii',
    ];

    /** Texto extraído com lixo (frase solta, uma palavra só): não vira opção do filtro. */
    private static function orgaoLixo(string $s): bool
    {
        return preg_match('/adotarão|deverão|\bpara (?:o|a) |e os membros|direito de|aplicativo|^empresa/iu', $s) === 1
            || mb_substr_count(trim($s), ' ') < 1;
    }

    /** Tira o que o PDF juntou depois do nome: sigla após hífen, parênteses, nº de processo, frase que continua. */
    private static function cortaOrgao(string $s): string
    {
        return preg_replace('/\s*(?:\(|\bsei\b|processo|nos autos|os seguintes|os ocupantes|no programa|departamento-geral|instituída|[-–]\s*[a-z_]*$|\d).*$/siu', '', $s);
    }

    /** Chave de agrupamento do órgão: sem acento, caixa, espaços quebrados, sigla, "do Estado do Rio de Janeiro" e artigo. */
    private static function chaveOrgao(string $s): string
    {
        $s = mb_strtolower(trim($s));
        // Corta o que vem depois do nome: sigla após hífen, parênteses, número de processo, frase que continua.
        $s = self::cortaOrgao($s);
        $s = strtr($s, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
        $k = preg_replace('/[^a-z]/', '', $s);
        do {
            $antes = $k;
            foreach (['dogovernodoestadodoriodejaneiro', 'dogovernoestadodoriodejaneiro', 'doestadodoriodejaneiro', 'doestadodoriojaneiro', 'dogoverno', 'doriodejaneiro', 'doestado'] as $suf) {
                if (str_ends_with($k, $suf) && strlen($k) > strlen($suf) + 6) {
                    $k = substr($k, 0, -strlen($suf));
                }
            }
        } while ($k !== $antes);
        $k = preg_replace('/^secretariadeestado(?:das|dos|da|do|de)?/', '', $k);
        return self::ORGAO_ALIAS[$k] ?? $k;
    }

    /**
     * Órgãos do cargo reunidos por nome: grafias, siglas e erros de extração do mesmo órgão viram uma opção só.
     * O nome mostrado é a grafia mais frequente.
     *
     * @return array<string,array{n:int,variantes:list<string>}> nome mostrado => total e grafias originais
     */
    public static function orgaos(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $linhas = Banco::todos("SELECT orgao_cargo AS o, COUNT(*) AS n FROM pessoal_decisao WHERE orgao_cargo IS NOT NULL AND orgao_cargo <> '' GROUP BY orgao_cargo");
        $grupos = [];
        foreach ($linhas as $l) {
            if (!self::orgaoLixo($l['o'])) {
                $grupos[self::chaveOrgao($l['o'])][] = ['o' => $l['o'], 'n' => (int) $l['n']];
            }
        }
        $total = static fn (array $g): int => array_sum(array_column($g, 'n'));
        // Nome truncado pelo PDF ("Escola Téc"): entra no grupo maior que começa com ele.
        foreach (array_keys($grupos) as $k) {
            if (strlen($k) < 15 || !isset($grupos[$k])) {
                continue;
            }
            $alvo = null;
            foreach ($grupos as $j => $g) {
                if ($j !== $k && str_starts_with((string) $j, $k) && $total($g) > $total($grupos[$k]) && ($alvo === null || $total($g) > $total($grupos[$alvo]))) {
                    $alvo = $j;
                }
            }
            if ($alvo !== null) {
                $grupos[$alvo] = array_merge($grupos[$alvo], $grupos[$k]);
                unset($grupos[$k]);
            }
        }
        $saida = [];
        foreach ($grupos as $g) {
            usort($g, static fn ($a, $b) => [$b['n'], mb_strlen($b['o'])] <=> [$a['n'], mb_strlen($a['o'])]);
            // Nome mostrado: a grafia mais frequente, sem o rabo que o PDF juntou e sem caixa alta.
            $nome = trim(self::cortaOrgao($g[0]['o']), " -–.,");
            if ($nome === mb_strtoupper($nome)) {
                $nome = str_replace([' De ', ' Do ', ' Da ', ' E ', ' Dos ', ' Das '], [' de ', ' do ', ' da ', ' e ', ' dos ', ' das '], mb_convert_case($nome, MB_CASE_TITLE));
            }
            $saida[$nome] = ['n' => $total($g), 'variantes' => array_column($g, 'o')];
        }
        uksort($saida, static fn ($a, $b) => strcmp(self::chaveOrgao($a), self::chaveOrgao($b)));
        return $cache = $saida;
    }

    public static function filtros(array $get): array
    {
        $t = static fn (string $k): string => is_string($get[$k] ?? null) ? trim($get[$k]) : '';
        // Padrões do observatório da SECTI, só quando o campo nem veio na URL: enviar o campo vazio é pedir "sem filtro".
        $padrao = static fn (string $k, string $v): string => array_key_exists($k, $get) ? $t($k) : $v;
        $hoje = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
        $f = ['de' => $padrao('de', self::DE_PADRAO), 'ate' => $padrao('ate', $hoje), 'tipo' => $t('tipo'), 'estado' => $t('estado'),
              'pessoa' => mb_substr($t('pessoa'), 0, 100), 'orgao' => mb_substr($padrao('orgao', self::ORGAO_PADRAO), 0, 100),
              'simbolo' => mb_substr($t('simbolo'), 0, 20)];
        foreach (['de', 'ate'] as $k) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k])) {
                $f[$k] = '';
            }
        }
        if (!isset(self::TIPOS[$f['tipo']])) {
            $f['tipo'] = '';
        }
        if (!isset(self::ESTADOS[$f['estado']]) && $f['estado'] !== 'todos') {
            $f['estado'] = 'todos';
        }
        return $f;
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private static function onde(array $f, bool $com_estado = true): array
    {
        $c = ['1=1'];
        $p = [];
        if ($f['de'] !== '') {
            $c[] = 'd.data_pub >= :de';
            $p['de'] = $f['de'];
        }
        if ($f['ate'] !== '') {
            $c[] = 'd.data_pub <= :ate';
            $p['ate'] = $f['ate'];
        }
        if ($f['tipo'] !== '') {
            $c[] = 'd.tipo = :tipo';
            $p['tipo'] = $f['tipo'];
        }
        if ($com_estado && $f['estado'] !== 'todos') {
            $c[] = 'd.estado = :estado';
            $p['estado'] = $f['estado'];
        }
        // Órgão escolhido na lista: vale todas as grafias que ele reúne. Texto livre (ou o padrão da SECTI) segue por LIKE.
        $grupo = $f['orgao'] !== '' ? (self::orgaos()[$f['orgao']]['variantes'] ?? null) : null;
        if ($grupo !== null) {
            $marcas = [];
            foreach ($grupo as $i => $v) {
                $marcas[] = ":og$i";
                $p["og$i"] = $v;
            }
            $c[] = 'd.orgao_cargo IN (' . implode(',', $marcas) . ')';
        }
        foreach (['pessoa' => 'd.pessoa', 'orgao' => 'd.orgao_cargo', 'simbolo' => 'd.simbolo'] as $k => $col) {
            if ($f[$k] !== '' && !($k === 'orgao' && $grupo !== null)) {
                // LIKE com os curingas do próprio visitante neutralizados.
                $c[] = "$col LIKE :$k";
                $p[$k] = '%' . addcslashes($f[$k], '%_\\') . '%';
            }
        }
        return [implode(' AND ', $c), $p];
    }

    /**
     * Os números do período filtrado. Decisões e pessoas são medidas distintas:
     * pessoa distinta só conta com `pessoa_chave`; as conferidas sem chave são
     * mostradas à parte, e não somadas.
     *
     * @return array<string,mixed>
     */
    public static function indicadores(array $f): array
    {
        [$onde, $p] = self::onde(['estado' => 'conferido'] + $f);
        $por_tipo = Banco::todos(
            "SELECT d.tipo, COUNT(*) n FROM pessoal_decisao d WHERE $onde GROUP BY d.tipo",
            $p
        );
        $pessoas = Banco::um(
            'SELECT COUNT(DISTINCT ' . self::IDENTIDADE . ') distintas,'
            . ' SUM(' . self::IDENTIDADE . " IS NULL) sem_identidade FROM pessoal_decisao d WHERE $onde",
            $p
        );
        // Cobertura: o que ainda falta conferir no mesmo recorte (sem o estado).
        [$onde_todos, $p_todos] = self::onde($f, false);
        $estados = Banco::todos(
            "SELECT d.estado, COUNT(*) n FROM pessoal_decisao d WHERE $onde_todos GROUP BY d.estado",
            $p_todos
        );
        $datas = Banco::um('SELECT MIN(data_pub) de, MAX(data_pub) ate, COUNT(*) total FROM pessoal_decisao');
        return [
            'conferidas_por_tipo' => array_column($por_tipo, 'n', 'tipo'),
            'conferidas' => (int) array_sum(array_column($por_tipo, 'n')),
            'pessoas_distintas' => (int) ($pessoas['distintas'] ?? 0),
            'sem_identidade' => (int) ($pessoas['sem_identidade'] ?? 0),
            'por_estado' => array_map('intval', array_column($estados, 'n', 'estado')),
            'cobertura' => $datas,
        ];
    }

    public static function contar(array $f): int
    {
        [$onde, $p] = self::onde($f);
        return (int) Banco::valor("SELECT COUNT(*) FROM pessoal_decisao d WHERE $onde", $p);
    }

    /** @return array<int,array<string,mixed>> */
    public static function listar(array $f, int $limite = 100, int $deslocamento = 0): array
    {
        [$onde, $p] = self::onde($f);
        return Banco::todos(
            "SELECT d.* FROM pessoal_decisao d WHERE $onde"
            . ' ORDER BY d.data_pub DESC, d.id LIMIT ' . max(1, min(500, $limite))
            . ' OFFSET ' . max(0, $deslocamento),
            $p
        );
    }

    /**
     * Conferir, rejeitar ou corrigir uma decisão. Uma transação: lê com trava,
     * confere a versão, grava e audita. Quem chegou com versão velha recebe
     * `ConflitoDeVersao` e nada é gravado.
     *
     * @param array<string,?string> $campos novos valores dos campos de `EDITAVEIS`
     * @return int a versão nova
     */
    public static function revisar(int $id, string $acao, int $versao, string $justificativa,
                                   string $autor, array $campos = []): int
    {
        if (!in_array($acao, ['conferir', 'rejeitar', 'corrigir'], true)) {
            throw new InvalidArgumentException('Ação desconhecida.');
        }
        $justificativa = trim($justificativa);
        if (mb_strlen($justificativa) < 3) {
            throw new InvalidArgumentException('Toda alteração pede justificativa.');
        }
        if (trim($autor) === '') {
            throw new InvalidArgumentException('Sem identidade do revisor.');
        }

        $pdo = Banco::pdo();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT * FROM pessoal_decisao WHERE id = :id FOR UPDATE');
            $q->execute(['id' => $id]);
            $antes = $q->fetch();
            if (!$antes) {
                throw new InvalidArgumentException('Decisão inexistente.');
            }
            if ((int) $antes['versao'] !== $versao) {
                throw new ConflitoDeVersao('Outra pessoa alterou esta decisão. Recarregue a página.');
            }

            $depois = $antes;
            if ($acao !== 'rejeitar') {
                foreach (self::EDITAVEIS as $k) {
                    if (array_key_exists($k, $campos)) {
                        $v = $campos[$k] === null ? '' : trim((string) $campos[$k]);
                        $depois[$k] = $v === '' ? null : $v;
                    }
                }
                if (!isset(self::TIPOS[(string) $depois['tipo']])) {
                    throw new InvalidArgumentException('Tipo inválido.');
                }
                // Pessoa resolvida pelo revisor encerra a pendência de nome.
                if ($depois['pessoa'] !== null && $depois['pendencia'] === 'pessoa') {
                    $depois['pendencia'] = null;
                }
            }

            if ($acao === 'conferir') {
                // Campos essenciais e fonte verificável; ausente continua ausente.
                foreach (['pessoa', 'cargo', 'orgao_cargo'] as $k) {
                    if ($depois[$k] === null) {
                        throw new InvalidArgumentException("Falta $k: preencha ou rejeite.");
                    }
                }
                if ($depois['pendencia'] !== null) {
                    throw new InvalidArgumentException('Há pendência (' . $depois['pendencia'] . ') em aberto.');
                }
                if ($antes['estado'] !== 'candidato') {
                    throw new InvalidArgumentException('Só candidato pode ser conferido.');
                }
                $depois['estado'] = 'conferido';
            } elseif ($acao === 'rejeitar') {
                $depois['estado'] = 'rejeitado';
            } elseif ($antes['estado'] === 'conferido') {
                // Corrigir algo já conferido desfaz a conferência: nova revisão.
                $depois['estado'] = 'candidato';
            }
            $depois['versao'] = $versao + 1;

            $campos_alterados = array_values(array_filter(
                array_merge(self::EDITAVEIS, ['estado', 'pendencia']),
                static fn ($k) => $antes[$k] !== $depois[$k]
            ));

            $up = $pdo->prepare(
                'UPDATE pessoal_decisao SET pessoa = :pessoa, pessoa_chave = :pessoa_chave,'
                . ' id_funcional = :id_funcional, cargo = :cargo,'
                . ' simbolo = :simbolo, orgao_cargo = :orgao_cargo, tipo = :tipo, pendencia = :pendencia,'
                . ' estado = :estado, versao = versao + 1 WHERE id = :id AND versao = :versao'
            );
            $up->execute([
                'pessoa' => $depois['pessoa'], 'pessoa_chave' => $depois['pessoa_chave'],
                'id_funcional' => $depois['id_funcional'],
                'cargo' => $depois['cargo'], 'simbolo' => $depois['simbolo'],
                'orgao_cargo' => $depois['orgao_cargo'], 'tipo' => $depois['tipo'],
                'pendencia' => $depois['pendencia'], 'estado' => $depois['estado'],
                'id' => $id, 'versao' => $versao,
            ]);
            if ($up->rowCount() !== 1) {
                throw new ConflitoDeVersao('Outra pessoa alterou esta decisão. Recarregue a página.');
            }

            $pega = static fn (array $linha) => json_encode(
                array_intersect_key($linha, array_flip($campos_alterados)),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
            $pdo->prepare(
                'INSERT INTO pessoal_auditoria (decisao_id, autor, acao, justificativa, anterior, novo, versao_nova)'
                . ' VALUES (:d, :a, :acao, :j, :ant, :nov, :v)'
            )->execute([
                'd' => $id, 'a' => mb_substr($autor, 0, 100), 'acao' => $acao, 'j' => $justificativa,
                'ant' => $pega($antes), 'nov' => $pega($depois), 'v' => $versao + 1,
            ]);
            $pdo->commit();
            return $versao + 1;
        } catch (Throwable $erro) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $erro;
        }
    }

    /**
     * Os anexos com linhas nominais, um por (matéria, anexo), com quantas linhas têm e o
     * papel que um revisor definiu (nulo = indefinido, e as linhas não contam em total nenhum).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function anexos(array $f): array
    {
        [$onde, $p] = self::onde_anexo($f);
        return Banco::todos(
            'SELECT l.id_ioerj, l.anexo, MIN(l.data_pub) data_pub, MIN(l.pagina_materia) pagina_materia,'
            . ' COUNT(*) linhas, COUNT(DISTINCT l.id_funcional) pessoas, p.papel, p.versao, p.autor, p.justificativa'
            . ' FROM pessoal_anexo_linha l LEFT JOIN pessoal_anexo_papel p'
            . '   ON p.id_ioerj = l.id_ioerj AND p.anexo = l.anexo'
            . " WHERE $onde GROUP BY l.id_ioerj, l.anexo, p.papel, p.versao, p.autor, p.justificativa"
            . ' ORDER BY MIN(l.data_pub) DESC, l.id_ioerj, l.anexo',
            $p
        );
    }

    /** @return array<int,array<string,mixed>> as linhas de um anexo, no máximo $limite */
    public static function linhas_do_anexo(string $id_ioerj, string $anexo, int $limite = 300): array
    {
        return Banco::todos(
            'SELECT pessoa, id_funcional, cargo, simbolo FROM pessoal_anexo_linha'
            . ' WHERE id_ioerj = :i AND anexo = :a ORDER BY ordem LIMIT ' . max(1, min(1000, $limite)),
            ['i' => $id_ioerj, 'a' => $anexo]
        );
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private static function onde_anexo(array $f): array
    {
        $c = ['1=1'];
        $p = [];
        foreach (['de' => 'l.data_pub >= :de', 'ate' => 'l.data_pub <= :ate'] as $k => $cond) {
            if ($f[$k] !== '') {
                $c[] = $cond;
                $p[$k] = $f[$k];
            }
        }
        if ($f['pessoa'] !== '') {
            $c[] = 'l.pessoa LIKE :pessoa';
            $p['pessoa'] = '%' . addcslashes($f['pessoa'], '%_\\') . '%';
        }
        return [implode(' AND ', $c), $p];
    }

    /**
     * Define o que as linhas de um anexo significam. Uma transação: lê com trava, confere a
     * versão (0 = ainda sem papel), grava e deixa o histórico. Quem chegar com versão velha
     * recebe `ConflitoDeVersao` e nada é gravado.
     *
     * @return int a versão nova
     */
    public static function definir_papel_do_anexo(string $id_ioerj, string $anexo, string $papel,
                                                  int $versao, string $justificativa, string $autor): int
    {
        if (!isset(self::PAPEIS[$papel])) {
            throw new InvalidArgumentException('Papel inválido.');
        }
        $justificativa = trim($justificativa);
        if (mb_strlen($justificativa) < 3) {
            throw new InvalidArgumentException('Toda alteração pede justificativa (cite o artigo do decreto).');
        }
        if (trim($autor) === '') {
            throw new InvalidArgumentException('Sem identidade do revisor.');
        }
        $pdo = Banco::pdo();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT COUNT(*) FROM pessoal_anexo_linha WHERE id_ioerj = :i AND anexo = :a');
            $q->execute(['i' => $id_ioerj, 'a' => $anexo]);
            if ((int) $q->fetchColumn() === 0) {
                throw new InvalidArgumentException('Anexo inexistente.');
            }
            $q = $pdo->prepare('SELECT papel, versao FROM pessoal_anexo_papel WHERE id_ioerj = :i AND anexo = :a FOR UPDATE');
            $q->execute(['i' => $id_ioerj, 'a' => $anexo]);
            $atual = $q->fetch();
            if ((int) ($atual['versao'] ?? 0) !== $versao) {
                throw new ConflitoDeVersao('Outra pessoa alterou este anexo. Recarregue a página.');
            }
            if ($atual) {
                $pdo->prepare('UPDATE pessoal_anexo_papel SET papel = :p, autor = :au, justificativa = :j,'
                    . ' versao = versao + 1 WHERE id_ioerj = :i AND anexo = :a AND versao = :v')
                    ->execute(['p' => $papel, 'au' => mb_substr($autor, 0, 100), 'j' => $justificativa,
                               'i' => $id_ioerj, 'a' => $anexo, 'v' => $versao]);
            } else {
                $pdo->prepare('INSERT INTO pessoal_anexo_papel (id_ioerj, anexo, papel, autor, justificativa)'
                    . ' VALUES (:i, :a, :p, :au, :j)')
                    ->execute(['i' => $id_ioerj, 'a' => $anexo, 'p' => $papel,
                               'au' => mb_substr($autor, 0, 100), 'j' => $justificativa]);
            }
            $pdo->prepare('INSERT INTO pessoal_anexo_papel_hist (id_ioerj, anexo, autor, papel_antes, papel_depois,'
                . ' justificativa, versao_nova) VALUES (:i, :a, :au, :ant, :dep, :j, :v)')
                ->execute(['i' => $id_ioerj, 'a' => $anexo, 'au' => mb_substr($autor, 0, 100),
                           'ant' => $atual['papel'] ?? null, 'dep' => $papel, 'j' => $justificativa, 'v' => $versao + 1]);
            $pdo->commit();
            return $versao + 1;
        } catch (Throwable $erro) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $erro;
        }
    }

    /**
     * Linhas e pessoas de anexo por papel DEFINIDO. Anexo sem papel aparece à parte, como
     * pendência, e nunca é somado a nenhum tipo.
     *
     * @return array{por_papel:array<string,array{linhas:int,pessoas:int}>,sem_papel:array{anexos:int,linhas:int}}
     */
    public static function indicadores_de_anexo(array $f): array
    {
        [$onde, $p] = self::onde_anexo($f);
        $def = Banco::todos(
            'SELECT p.papel, COUNT(*) linhas, COUNT(DISTINCT l.id_funcional) pessoas'
            . ' FROM pessoal_anexo_linha l JOIN pessoal_anexo_papel p ON p.id_ioerj = l.id_ioerj AND p.anexo = l.anexo'
            . " WHERE $onde GROUP BY p.papel",
            $p
        );
        $sem = Banco::um(
            'SELECT COUNT(DISTINCT l.id_ioerj, l.anexo) anexos, COUNT(*) linhas'
            . ' FROM pessoal_anexo_linha l LEFT JOIN pessoal_anexo_papel p ON p.id_ioerj = l.id_ioerj AND p.anexo = l.anexo'
            . " WHERE p.papel IS NULL AND $onde",
            $p
        );
        $por = [];
        foreach ($def as $l) {
            $por[$l['papel']] = ['linhas' => (int) $l['linhas'], 'pessoas' => (int) $l['pessoas']];
        }
        return ['por_papel' => $por, 'sem_papel' => ['anexos' => (int) ($sem['anexos'] ?? 0), 'linhas' => (int) ($sem['linhas'] ?? 0)]];
    }

    /**
     * Chave da pessoa nas listas: o ID funcional ("F123"; é o que as linhas de anexo também trazem), senão o código do
     * revisor, senão o nome ("N:FULANO"). Pela última, homônimos viram a mesma pessoa; a tela diz isso.
     */
    private const CHAVE_PESSOA = "COALESCE(CASE WHEN d.id_funcional IS NOT NULL THEN CONCAT('F', d.id_funcional) END, d.pessoa_chave, CONCAT('N:', d.pessoa))";

    /**
     * As pessoas do recorte, com quantas nomeações e exonerações cada uma tem, juntando decisões individuais e linhas de
     * anexo. Candidatas e conferidas entram (a coluna `conferidas` diz quantas passaram pela revisão), rejeitadas e
     * substituídas não: o filtro de situação do painel não vale aqui, porque o detalhe é para quem está conferindo.
     *
     * @return array{total:int,linhas:array<int,array<string,mixed>>}
     */
    public static function pessoas(array $f, int $limite = 50, int $deslocamento = 0): array
    {
        [$onde, $p] = self::onde($f, false);
        $por = [];
        foreach (Banco::todos(
            'SELECT ' . self::CHAVE_PESSOA . ' AS ref, MAX(d.pessoa) AS nome, MAX(d.id_funcional) AS id_funcional,'
            . " SUM(d.tipo = 'nomeacao') AS nomeacoes, SUM(d.tipo = 'exoneracao') AS exoneracoes,"
            . " SUM(d.estado = 'conferido') AS conferidas, COUNT(*) AS decisoes,"
            . ' MIN(d.data_pub) AS primeira, MAX(d.data_pub) AS ultima'
            . " FROM pessoal_decisao d WHERE $onde AND d.pessoa IS NOT NULL AND d.estado IN ('candidato', 'conferido') GROUP BY ref",
            $p
        ) as $l) {
            $por[$l['ref']] = $l + ['chave' => $l['ref'], 'anexos' => 0];
        }
        [$onde_a, $p_a] = self::onde_anexo($f);
        foreach (Banco::todos(
            "SELECT IF(l.id_funcional IS NOT NULL, CONCAT('F', l.id_funcional), CONCAT('N:', l.pessoa)) AS ref,"
            . ' MAX(l.pessoa) AS nome, MAX(l.id_funcional) AS id_funcional, COUNT(*) AS anexos,'
            . ' MIN(l.data_pub) AS primeira, MAX(l.data_pub) AS ultima'
            . " FROM pessoal_anexo_linha l WHERE $onde_a GROUP BY ref",
            $p_a
        ) as $l) {
            $k = $l['ref'];
            if (isset($por[$k])) {
                $por[$k]['anexos'] = (int) $l['anexos'];
                $por[$k]['primeira'] = min($por[$k]['primeira'], $l['primeira']);
                $por[$k]['ultima'] = max($por[$k]['ultima'], $l['ultima']);
            } else {
                $por[$k] = $l + ['chave' => $k, 'nomeacoes' => 0, 'exoneracoes' => 0, 'conferidas' => 0, 'decisoes' => 0];
            }
        }
        uasort($por, static fn ($a, $b) => [$b['ultima'], $a['nome']] <=> [$a['ultima'], $b['nome']]);
        return ['total' => count($por), 'linhas' => array_slice(array_values($por), max(0, $deslocamento), max(1, min(200, $limite)))];
    }

    /** Onde e como a chave de uma pessoa filtra decisões (`d`) e linhas de anexo (`l`). @return array{0:string,1:string,2:array} */
    private static function filtro_da_chave(string $chave): array
    {
        if (preg_match('/^F(\d{4,20})$/', $chave, $m)) {
            return ['d.id_funcional = :c', 'l.id_funcional = :c', ['c' => $m[1]]];
        }
        if (str_starts_with($chave, 'N:')) {
            return ['d.pessoa = :c AND d.pessoa_chave IS NULL AND d.id_funcional IS NULL',
                    'l.pessoa = :c AND l.id_funcional IS NULL', ['c' => substr($chave, 2)]];
        }
        return ['d.pessoa_chave = :c AND d.id_funcional IS NULL', '0 = 1', ['c' => $chave]];
    }

    /** Endereço do PDF do Diário abrindo na página em que a matéria começa (a página exata da decisão ainda não é guardada). */
    public static function url_fonte(?string $url_pdf, mixed $pagina): ?string
    {
        // Só o domínio do IOERJ, por HTTPS: o valor vem do banco, mas um registro adulterado não pode levar o revisor a outro site.
        $partes = $url_pdf === null ? false : parse_url($url_pdf);
        if (!$partes || ($partes['scheme'] ?? '') !== 'https' || !in_array(strtolower($partes['host'] ?? ''), ['www.ioerj.com.br', 'ioerj.com.br'], true)) {
            return null;
        }
        $n = (int) $pagina;
        return $n > 0 ? $url_pdf . '#page=' . $n : $url_pdf;
    }

    /**
     * Tudo o que há sobre uma pessoa: decisões, linhas de anexo e os retornos (exonerada e depois nomeada de novo).
     * Exoneração e nomeação no mesmo dia são movimento, não retorno (o retorno exige data posterior).
     *
     * @return array<string,mixed>|null null se a chave não casa com ninguém
     */
    public static function pessoa(string $chave): ?array
    {
        [$wd, $wl, $p] = self::filtro_da_chave($chave);
        $ordem = ' ORDER BY (CAST(a.pagina AS UNSIGNED) = %1$s.pagina_materia) DESC, a.id LIMIT 1';
        $ato = '(SELECT a.id FROM atos a WHERE a.id_ioerj = %1$s.id_ioerj AND a.data_pub = %1$s.data_pub' . $ordem . ') AS ato_id,'
            . ' (SELECT e.url_pdf FROM atos a JOIN edicoes e ON e.id = a.edicao_id WHERE a.id_ioerj = %1$s.id_ioerj'
            . ' AND a.data_pub = %1$s.data_pub' . $ordem . ') AS url_pdf';
        $decisoes = Banco::todos('SELECT d.*, ' . sprintf($ato, 'd') . " FROM pessoal_decisao d WHERE $wd ORDER BY d.data_pub, d.id", $p);
        $anexos = Banco::todos(
            'SELECT l.*, pa.papel, ' . sprintf($ato, 'l') . ' FROM pessoal_anexo_linha l'
            . ' LEFT JOIN pessoal_anexo_papel pa ON pa.id_ioerj = l.id_ioerj AND pa.anexo = l.anexo'
            . " WHERE $wl ORDER BY l.data_pub, l.id",
            str_contains($wl, ':c') ? $p : []
        );
        if (!$decisoes && !$anexos) {
            return null;
        }
        // Entradas e saídas de verdade: decisão rejeitada ou substituída não conta. `transferencia` NÃO exclui: o parser
        // liga o sinal quando o trecho cita "transferência", e o caso comum é "em vaga resultante da transferência
        // estabelecida pelo Decreto" (a vaga foi transferida; a pessoa é nomeada de verdade). Medido: 17 de 300.
        $eventos = [];
        foreach ($decisoes as $d) {
            if (in_array($d['estado'], ['rejeitado', 'substituido'], true)) {
                continue;
            }
            $k = ['nomeacao' => 'entrada', 'exoneracao' => 'saida'][$d['tipo']] ?? null;
            if ($k !== null) {
                $eventos[] = ['data' => $d['data_pub'], 'k' => $k, 'cargo' => $d['cargo'], 'orgao' => $d['orgao_cargo'],
                              'conferido' => $d['estado'] === 'conferido'];
            }
        }
        foreach ($anexos as $a) {
            $k = ['nomeacao' => 'entrada', 'exoneracao' => 'saida'][$a['papel']] ?? null;
            if ($k !== null) {
                $eventos[] = ['data' => $a['data_pub'], 'k' => $k, 'cargo' => $a['cargo'], 'orgao' => null, 'conferido' => true];
            }
        }
        usort($eventos, static fn ($x, $y) => $x['data'] <=> $y['data']);
        // Retorno = uma saída e a próxima entrada em data posterior (mesmo dia é movimentação, não retorno).
        $retornos = [];
        $aberta = null;
        foreach ($eventos as $e) {
            if ($e['k'] === 'saida') {
                $aberta = $e;
            } elseif ($aberta !== null && $e['data'] > $aberta['data']) {
                $dias = (int) (new DateTimeImmutable($aberta['data']))->diff(new DateTimeImmutable($e['data']))->format('%a');
                $retornos[] = ['saida' => $aberta, 'volta' => $e, 'dias' => $dias];
                $aberta = null;
            }
        }
        $nome = $decisoes[0]['pessoa'] ?? $anexos[0]['pessoa'];
        $idf = null;
        foreach (array_merge($decisoes, $anexos) as $x) {
            $idf ??= $x['id_funcional'] ?: null;
        }
        return ['chave' => $chave, 'nome' => $nome, 'id_funcional' => $idf, 'decisoes' => $decisoes,
                'anexos' => $anexos, 'retornos' => $retornos, 'por_nome' => str_starts_with($chave, 'N:')];
    }

    /** @return array<int,array<string,mixed>> o histórico de uma decisão, do mais novo ao mais antigo */
    public static function historico(int $id): array
    {
        return Banco::todos(
            'SELECT * FROM pessoal_auditoria WHERE decisao_id = :id ORDER BY id DESC',
            ['id' => $id]
        );
    }

    /** Célula de CSV que uma planilha não possa executar como fórmula. */
    private static function celula(mixed $v): string
    {
        $s = (string) $v;
        return $s !== '' && strpos("=+-@\t\r", $s[0]) !== false ? "'" . $s : $s;
    }

    /**
     * O CSV com os mesmos filtros da tela, a data de geração e a fonte de cada
     * linha. As duas primeiras linhas, iniciadas por `#`, dizem quando e o quê.
     */
    public static function csv(array $f, DateTimeImmutable $agora, bool $com_id = false): string
    {
        [$onde, $p] = self::onde($f);
        $linhas = Banco::todos(
            'SELECT d.id, d.data_pub, d.id_ioerj, d.tipo, d.pessoa, d.pessoa_chave, d.id_funcional, d.cargo, d.simbolo,'
            . ' d.orgao_publica, d.orgao_cargo, d.transferencia, d.estado, d.pagina_materia,'
            . ' (SELECT e.url_pdf FROM atos a JOIN edicoes e ON e.id = a.edicao_id'
            . '   WHERE a.id_ioerj = d.id_ioerj AND a.data_pub = d.data_pub'
            . '   ORDER BY (CAST(a.pagina AS UNSIGNED) = d.pagina_materia) DESC, a.id LIMIT 1) AS url_fonte,'
            . ' d.evidencia'
            . " FROM pessoal_decisao d WHERE $onde ORDER BY d.data_pub, d.id",
            $p
        );
        $h = fopen('php://temp', 'w+');
        fwrite($h, '# Observatório de pessoal — gerado em ' . $agora->format('Y-m-d H:i:s P') . "\n");
        fwrite($h, '# Filtros: ' . http_build_query(array_filter($f, static fn ($v) => $v !== '')) . "\n");
        fwrite($h, '# Texto extraído de PDF sem valor legal; confira na edição oficial.' . "\n");
        $cab = ['id', 'data_pub', 'id_ioerj', 'tipo', 'pessoa', 'pessoa_chave', 'cargo', 'simbolo',
                'orgao_publica', 'orgao_cargo', 'transferencia', 'estado', 'pagina_materia', 'url_fonte', 'evidencia'];
        // O ID funcional só sai se pedido: o arquivo sai do sistema e circula.
        if (!$com_id) {
            $cab = array_values(array_diff($cab, ['id_funcional']));
        } else {
            array_splice($cab, array_search('pessoa_chave', $cab, true) + 1, 0, ['id_funcional']);
        }
        fputcsv($h, $cab, ',', '"', '');
        foreach ($linhas as $l) {
            // Rede de segurança (A1): sem `com_id`, número isolado de 6 a 9 dígitos na evidência sai como [ID omitido].
            // Número de processo (com barras) fica.
            if (!$com_id) {
                // Todas as colunas de texto livre, não só a evidência: o ID pode chegar ao cargo ou ao órgão por erro de leitura.
                foreach (['evidencia', 'cargo', 'orgao_publica', 'orgao_cargo'] as $col) {
                    $l[$col] = (string) preg_replace('/(?<![\d\/.,-])\d{6,9}(?:\s*[-\/]\s*\d{1,2})?(?![\d\/]|,\d|\.\d)/u', '[ID omitido]', (string) ($l[$col] ?? ''));
                }
            }
            fputcsv($h, array_map([self::class, 'celula'], array_map(static fn ($k) => $l[$k], $cab)), ',', '"', '');
        }
        rewind($h);
        return (string) stream_get_contents($h);
    }
}
