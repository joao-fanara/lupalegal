<?php

/**
 * Licitações da ALERJ (alerj_licitacao, tools/doerj_alerj_licitacoes.py): os editais do Sistema de Controle de Licitações.
 *
 * Lista de acompanhamento: objeto, data da sessão, valor estimado e documentos. A página não traz vencedor nem CNPJ, então não há ligação com
 * as empresas, com o score nem com a ficha. Leitura pura. A página só deixa ler as 20 primeiras de cada modalidade; o Lupa guarda o que já viu.
 */
declare(strict_types=1);

final class AlerjLicitacoes
{
    public const FILTROS = ['abertas', 'ativas', 'suspensas', 'todas'];

    public const URL_ARQUIVO = 'https://transparencia.alerj.rj.gov.br/licitacoes/scl/arquivos/';

    /**
     * Letra que a ALERJ mostra => [nome provável, prefixo observado nos documentos]. INFERÊNCIA: a página não diz o que a letra quer dizer;
     * o nome vem do prefixo dos arquivos (CV, PE, CP/CC, PP, TP). L não tem prefixo conclusivo (traz termos de referência).
     */
    public const MODALIDADES = [
        'C' => ['Convite', 'CV'],
        'E' => ['Pregão eletrônico', 'PE'],
        'L' => ['Não identificada', 'sem prefixo (termos de referência)'],
        'O' => ['Chamamento público', 'sem prefixo (arquivo "Chamamento")'],
        'P' => ['Concorrência', 'CP, CC'],
        'R' => ['Pregão presencial', 'PP'],
        'T' => ['Tomada de preços', 'TP'],
    ];

    /** Aviso da tela. $carga: data (AAAA-MM-DD) da última carga, ou null. */
    public static function aviso(?string $carga): string
    {
        return 'Licitações publicadas pela ALERJ no Sistema de Controle de Licitações, lidas em ' . ($carga ? date('d/m/Y', (int) strtotime($carga)) : 'data não carregada')
            . '. A página só deixa ler as 20 primeiras de cada modalidade (a paginação do site responde com erro); o Lupa guarda o que já viu.'
            . ' Não traz vencedor nem CNPJ: é acompanhamento, sem ligação com as empresas nem com o score.'
            . ' O nome da modalidade é inferido do prefixo dos documentos.';
    }

    /** Última carga: ['data_extracao' => 'AAAA-MM-DD', 'linhas' => n, 'carregado_em' => ...] ou null. */
    public static function carga(): ?array
    {
        return self::tolerante(static fn (): ?array => Banco::um("SELECT data_extracao, linhas, carregado_em FROM siga_extracao WHERE arquivo = 'ALERJ-LICITACOES'"), null);
    }

    /**
     * @param string  $filtro abertas|ativas|suspensas|todas (qualquer outro vale "abertas")
     * @param ?string $hoje   AAAA-MM-DD, para o teste; sem ele, a data do servidor
     * @return array{linhas:list<array<string,mixed>>,resumo:array<string,mixed>}
     */
    public static function lista(string $filtro = 'abertas', ?string $hoje = null): array
    {
        $vazio = ['linhas' => [], 'resumo' => ['total' => 0, 'abertas' => 0, 'valor_abertas' => 0.0, 'por_modalidade' => [], 'carga' => null,
            'cobertura' => self::COBERTURA, 'carregada' => false]];
        return self::tolerante(static fn (): array => self::montar($filtro, $hoje ?? date('Y-m-d')), $vazio);
    }

    private const COBERTURA = 'Só as 20 primeiras de cada modalidade; o que a página deixou de mostrar fica guardado.';

    private static function montar(string $filtro, string $hoje): array
    {
        $ultimo = (string) (Banco::um('SELECT MAX(visto_ultimo) AS d FROM alerj_licitacao')['d'] ?? '');
        $todas = [];
        foreach (Banco::todos('SELECT * FROM alerj_licitacao ORDER BY sessao DESC, id_scl DESC') as $r) {
            $letra = (string) $r['modalidade'];
            $docs = [];
            foreach ((array) json_decode((string) ($r['documentos'] ?? '[]'), true) as $d) {
                if (is_array($d) && isset($d['arquivo'])) {
                    $docs[] = ['arquivo' => (int) $d['arquivo'], 'nome' => (string) ($d['nome'] ?? ''), 'url' => self::URL_ARQUIVO . (int) $d['arquivo']];
                }
            }
            $todas[] = [
                'id' => (int) $r['id_scl'], 'letra' => $letra, 'modalidade' => self::MODALIDADES[$letra][0] ?? 'Não identificada',
                'situacao' => (string) $r['situacao'], 'titulo' => (string) $r['titulo'], 'processo' => $r['processo'],
                'sessao' => $r['sessao'], 'objeto' => (string) ($r['objeto'] ?? ''),
                'valor' => $r['valor_estimado'] === null ? null : (float) $r['valor_estimado'], 'documentos' => $docs,
                'na_pagina' => (string) $r['visto_ultimo'] === $ultimo,
            ];
        }
        $aberta = static fn (array $l): bool => $l['situacao'] === 'Ativa' && $l['sessao'] !== null && substr((string) $l['sessao'], 0, 10) >= $hoje;
        $abertas = array_filter($todas, $aberta);
        $porModalidade = [];
        foreach ($todas as $l) {
            $porModalidade[$l['letra']] = ($porModalidade[$l['letra']] ?? 0) + 1;
        }
        ksort($porModalidade);
        $carga = self::carga();
        $resumo = ['total' => count($todas), 'abertas' => count($abertas), 'valor_abertas' => (float) array_sum(array_column($abertas, 'valor')),
            'por_modalidade' => $porModalidade, 'carga' => $carga['data_extracao'] ?? null, 'cobertura' => self::COBERTURA, 'carregada' => $todas !== []];
        $linhas = match ($filtro) {
            'ativas' => array_filter($todas, static fn (array $l): bool => $l['situacao'] === 'Ativa'),
            'suspensas' => array_filter($todas, static fn (array $l): bool => in_array($l['situacao'], ['Suspensa', 'Cancelada'], true)),
            'todas' => $todas,
            default => array_reverse(array_values($abertas)),   // as sessões mais próximas primeiro
        };
        return ['linhas' => array_values($linhas), 'resumo' => $resumo];
    }

    /** Sem a migração 079 (tabela inexistente) devolve o padrão, sem quebrar a tela; qualquer outro erro do banco continua aparecendo. */
    private static function tolerante(callable $f, mixed $padrao): mixed
    {
        try {
            return $f();
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            return $padrao;
        }
    }
}
