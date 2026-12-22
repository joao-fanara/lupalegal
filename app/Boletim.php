<?php

declare(strict_types=1);

/**
 * Boletim diário dos contratos SIGA novos (RF-CGE-5, 17/12/2026). Só regras fixas, sem IA e sem e-mail.
 *
 * "Novo" é a primeira carga em que o código do contrato apareceu (siga_contrato_visto, migração 073), não a data de contratação:
 * a carga regrava siga_contrato inteira todo dia. Reaparição (sumiu de uma carga e voltou) fica separada e não gera sinal.
 * Sinal é pista para verificação, nunca acusação: cada um traz o fato, o número e a explicação legítima possível.
 *
 * `avaliar` é pura (sem banco). `gerar` lê o banco, avalia e só então grava com REPLACE em siga_boletim.
 */
final class Boletim
{
    /** Versão das regras; muda quando uma regra ou um limite mudar. Vai em siga_boletim.regras. */
    public const REGRAS = 'boletim-3';

    /**
     * Contrato visto pela primeira vez cuja data de contratação está a até 30 dias antes do dia do boletim, ou é nula/inválida, é "novo".
     * O resto é "entrada tardia": contrato antigo que só agora apareceu no arquivo aberto do SIGA (a carga de 18/12/2026 trouxe milhares
     * de 2012 a 2018). Entrada tardia é listada à parte e não entra nas regras.
     */
    public const DIAS_NOVO = 30;

    /** Contratação que não conta como nova: o mesmo critério de Empresas::sigaValido (cancelada ou rejeitada não é contratação). */
    public const STATUS_FORA = ['Cancelado', 'Rejeitado'];

    /** Concentração do dia: só vale com este número de contratos novos ou mais (poucos contratos concentram por acaso)... */
    public const CONCENTRACAO_MIN_CONTRATOS = 5;
    /** ...quando um fornecedor (raiz do CNPJ) soma esta parte do valor novo do dia ou mais... */
    public const CONCENTRACAO_PARTE = 0.5;
    /** ...e pelo menos este valor em reais (uma parcela alta de um dia pequeno não é sinal). */
    public const CONCENTRACAO_VALOR_MIN = 1000000.0;

    /** Repetição no mesmo dia: mesma raiz, mesma unidade e mesma data de contratação com este número de contratos novos ou mais. */
    public const REPETICAO_MIN_CONTRATOS = 3;

    /** Quantas entradas tardias a lista do boletim traz (as de maior valor). */
    public const TARDIOS_LISTA = 50;

    /** Quantos boletins a tela lista no histórico. */
    public const HISTORICO = 30;

    public const EXPLICA_CONCENTRACAO = 'Pode ser um órgão que concentra a compra do dia num contrato grande ou numa ata com vários itens; confira o objeto e a modalidade antes de concluir qualquer coisa.';
    public const EXPLICA_REPETICAO = 'Vários itens, lotes ou unidades de um mesmo certame podem gerar contratos separados no mesmo dia; com mais de um processo, confira se são compras independentes.';
    public const EXPLICA_MESMO_PROCESSO = 'mesmo processo, provável itens de um único certame';
    public const EXPLICA_PRECO = 'Confira a unidade de fornecimento antes de comparar: caixa contra unidade, ou embalagem diferente, explica muita diferença de preço.';

    /**
     * @param list<array<string,mixed>> $novos       contratos novos do dia: codigo, contratacao, processo, unidade, fornecedor, cnpj, data_contratacao, valor_total
     *                                                (e, opcional, itens: 0 quando os itens do contrato ainda não foram carregados)
     * @param list<array<string,mixed>> $precos      linhas de preço já filtradas pelo critério Empresas::SIGA_ACIMA_MEDIANA: contratacao, id_item, descricao, qtde, vl_unit, mediana, razao, n_compras, excesso
     * @param list<array<string,mixed>> $reaparicoes contratos que voltaram depois de faltar em uma carga (listados à parte, sem sinais)
     * @return array<string,mixed>
     */
    public static function avaliar(array $novos, array $precos, array $reaparicoes = []): array
    {
        $total = 0.0;
        $porRaiz = [];
        $porGrupo = [];
        $porContratacao = [];
        $semItens = [];
        foreach ($novos as $c) {
            $valor = (float) ($c['valor_total'] ?? 0);
            $total += $valor;
            $raiz = self::raiz((string) ($c['cnpj'] ?? ''));
            if ($raiz !== '') {
                $porRaiz[$raiz]['nome'] ??= (string) ($c['fornecedor'] ?? '');
                $porRaiz[$raiz]['n'] = ($porRaiz[$raiz]['n'] ?? 0) + 1;
                $porRaiz[$raiz]['valor'] = ($porRaiz[$raiz]['valor'] ?? 0.0) + $valor;
                $g = $raiz . '|' . (string) ($c['unidade'] ?? '') . '|' . (string) ($c['data_contratacao'] ?? '');
                $porGrupo[$g]['raiz'] = $raiz;
                $porGrupo[$g]['nome'] ??= (string) ($c['fornecedor'] ?? '');
                $porGrupo[$g]['unidade'] = (string) ($c['unidade'] ?? '');
                $porGrupo[$g]['data'] = (string) ($c['data_contratacao'] ?? '');
                $porGrupo[$g]['valor'] = ($porGrupo[$g]['valor'] ?? 0.0) + $valor;
                $porGrupo[$g]['codigos'][] = (int) $c['codigo'];
                $proc = trim((string) ($c['processo'] ?? ''));
                if ($proc !== '') { $porGrupo[$g]['processos'][$proc] = true; }
            }
            $porContratacao[(string) ($c['contratacao'] ?? '')] ??= $c;
            if (array_key_exists('itens', $c) && (int) $c['itens'] === 0) { $semItens[] = (string) ($c['contratacao'] ?? $c['codigo']); }
        }

        $concentracao = [];
        if (count($novos) >= self::CONCENTRACAO_MIN_CONTRATOS && $total > 0) {
            foreach ($porRaiz as $raiz => $r) {
                if ($r['valor'] >= self::CONCENTRACAO_PARTE * $total && $r['valor'] >= self::CONCENTRACAO_VALOR_MIN) {
                    $concentracao[] = ['raiz' => (string) $raiz, 'fornecedor' => $r['nome'], 'contratos' => $r['n'], 'valor' => $r['valor'],
                        'parte' => round($r['valor'] / $total * 100, 1), 'total_dia' => $total, 'contratos_dia' => count($novos)];
                }
            }
            usort($concentracao, static fn (array $a, array $b): int => $b['valor'] <=> $a['valor']);
        }

        $sinais = [];
        $mesmoProcesso = [];
        foreach ($porGrupo as $g) {
            $n = count($g['codigos']);
            if ($n < self::REPETICAO_MIN_CONTRATOS) { continue; }
            $processos = count($g['processos'] ?? []);
            $linha = ['raiz' => $g['raiz'], 'fornecedor' => $g['nome'], 'unidade' => $g['unidade'], 'data' => $g['data'],
                'contratos' => $n, 'processos' => $processos, 'valor' => $g['valor'], 'codigos' => $g['codigos']];
            if ($processos >= 2) { $sinais[] = $linha; } else { $mesmoProcesso[] = $linha; }   // 0 ou 1 processo: não separa certames, só lista
        }
        usort($sinais, static fn (array $a, array $b): int => $b['contratos'] <=> $a['contratos']);

        $acima = [];
        foreach ($precos as $p) {
            $c = $porContratacao[(string) ($p['contratacao'] ?? '')] ?? null;
            if ($c === null) { continue; }
            $acima[] = ['codigo' => (int) $c['codigo'], 'contratacao' => (string) $p['contratacao'], 'raiz' => self::raiz((string) ($c['cnpj'] ?? '')),
                'fornecedor' => (string) ($c['fornecedor'] ?? ''), 'unidade' => (string) ($c['unidade'] ?? ''), 'id_item' => (int) ($p['id_item'] ?? 0),
                'descricao' => (string) ($p['descricao'] ?? ''), 'qtde' => (float) ($p['qtde'] ?? 0), 'vl_unit' => (float) ($p['vl_unit'] ?? 0),
                'mediana' => (float) ($p['mediana'] ?? 0), 'razao' => (float) ($p['razao'] ?? 0), 'n_compras' => (int) ($p['n_compras'] ?? 0),
                'excesso' => (float) ($p['excesso'] ?? 0)];
        }
        usort($acima, static fn (array $a, array $b): int => $b['excesso'] <=> $a['excesso']);

        $reap = [];
        foreach ($reaparicoes as $c) {
            $reap[] = ['codigo' => (int) $c['codigo'], 'contratacao' => (string) ($c['contratacao'] ?? ''), 'unidade' => (string) ($c['unidade'] ?? ''),
                'fornecedor' => (string) ($c['fornecedor'] ?? ''), 'raiz' => self::raiz((string) ($c['cnpj'] ?? '')), 'valor' => (float) ($c['valor_total'] ?? 0)];
        }

        return ['regras' => self::REGRAS, 'novos' => count($novos), 'valor_novo' => $total, 'concentracao' => $concentracao,
            'repeticao' => ['sinais' => $sinais, 'mesmo_processo' => $mesmoProcesso], 'precos' => $acima,
            'sem_itens' => array_values(array_unique($semItens)), 'reaparicoes' => $reap];
    }

    /**
     * Separa os contratos vistos pela primeira vez no dia em novos (recentes) e entradas tardias, pela data de contratação.
     * @param list<array<string,mixed>> $primeiros
     * @return array{0:list<array<string,mixed>>,1:list<array<string,mixed>>} [novos, tardios]
     */
    public static function separarTardios(array $primeiros, string $dia): array
    {
        $corte = date('Y-m-d', strtotime($dia . ' -' . self::DIAS_NOVO . ' days'));
        $novos = [];
        $tardios = [];
        foreach ($primeiros as $c) {
            $d = (string) ($c['data_contratacao'] ?? '');
            $valida = preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $d, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
            if ($valida && substr($d, 0, 10) < $corte) { $tardios[] = $c; } else { $novos[] = $c; }
        }
        return [$novos, $tardios];
    }

    /**
     * Tira dos novos os contratos já cancelados ou rejeitados no SIGA (boletim-3): em 21/12/2026 um contrato cancelado, sem processo,
     * completou sozinho o mínimo da repetição. Ficam contados à parte, com os códigos, e fora das três regras.
     * @param list<array<string,mixed>> $novos
     * @return array{0:list<array<string,mixed>>,1:array{total:int,valor:float,codigos:list<int>}}
     */
    public static function separarCancelados(array $novos): array
    {
        $validos = [];
        $fora = ['total' => 0, 'valor' => 0.0, 'codigos' => []];
        foreach ($novos as $c) {
            if (!in_array($c['status'] ?? null, self::STATUS_FORA, true)) { $validos[] = $c; continue; }
            $fora['total']++;
            $fora['valor'] += (float) ($c['valor_total'] ?? 0);
            $fora['codigos'][] = (int) $c['codigo'];
        }
        return [$validos, $fora];
    }

    /** @param list<array<string,mixed>> $tardios @return array{total:int,valor:float,por_ano:array<string,int>,lista:list<array<string,mixed>>} */
    public static function resumirTardios(array $tardios): array
    {
        $valor = 0.0;
        $porAno = [];
        foreach ($tardios as $c) {
            $valor += (float) ($c['valor_total'] ?? 0);
            $ano = substr((string) $c['data_contratacao'], 0, 4);
            $porAno[$ano] = ($porAno[$ano] ?? 0) + 1;
        }
        ksort($porAno);
        usort($tardios, static fn (array $a, array $b): int => (float) ($b['valor_total'] ?? 0) <=> (float) ($a['valor_total'] ?? 0));
        $lista = [];
        foreach (array_slice($tardios, 0, self::TARDIOS_LISTA) as $c) {
            $lista[] = ['codigo' => (int) $c['codigo'], 'contratacao' => (string) ($c['contratacao'] ?? ''), 'unidade' => (string) ($c['unidade'] ?? ''),
                'fornecedor' => (string) ($c['fornecedor'] ?? ''), 'cnpj' => (string) ($c['cnpj'] ?? ''), 'raiz' => self::raiz((string) ($c['cnpj'] ?? '')),
                'data_contratacao' => (string) $c['data_contratacao'], 'valor_total' => (float) ($c['valor_total'] ?? 0)];
        }
        return ['total' => count($tardios), 'valor' => $valor, 'por_ano' => $porAno, 'lista' => $lista];
    }

    /** Raiz do CNPJ (8 dígitos); vazio se o número não tem 8 dígitos. */
    private static function raiz(string $cnpj): string
    {
        $d = (string) preg_replace('/\D/', '', $cnpj);
        return strlen($d) >= 8 ? substr($d, 0, 8) : '';
    }

    /**
     * Dia da última carga dos contratos (siga_extracao.carregado_em), ou, sem esse registro, a maior ultima_carga; null se nunca houve
     * carga. Não pode ser só a ultima_carga: em dia de zip parado ninguém é marcado, e o boletim do dia ("sem extração nova") não sairia.
     */
    public static function diaPadrao(): ?string
    {
        $d = Banco::valor("SELECT DATE(carregado_em) FROM siga_extracao WHERE arquivo = 'CONTRATOS'")
            ?: Banco::valor('SELECT MAX(ultima_carga) FROM siga_contrato_visto');
        return $d ? (string) $d : null;
    }

    /**
     * Calcula o boletim do dia e grava em siga_boletim. Tudo é lido e avaliado antes do REPLACE: se algo falhar, a exceção sobe e o
     * boletim anterior do dia fica como estava. Dia sem contratos novos grava o boletim "nenhum contrato novo". Dia em que nenhum contrato
     * foi marcado na carga (o zip do SIGA não foi atualizado) grava "sem extração nova", sem avaliar regra nenhuma.
     * @return array<string,mixed> os dados gravados
     */
    public static function gerar(string $dia): array
    {
        if ((int) Banco::valor('SELECT COUNT(*) FROM siga_contrato_visto WHERE ultima_carga = ?', [$dia]) === 0) {
            $dados = ['regras' => self::REGRAS, 'dia' => $dia, 'sem_extracao_nova' => true,
                'extracao' => Banco::valor("SELECT data_extracao FROM siga_extracao WHERE arquivo = 'CONTRATOS'") ?: null,
                'novos' => 0, 'valor_novo' => 0.0, 'concentracao' => [], 'repeticao' => ['sinais' => [], 'mesmo_processo' => []], 'precos' => [],
                'sem_itens' => [], 'reaparicoes' => [], 'tardios' => self::resumirTardios([])];
            return self::gravar($dia, $dados);
        }
        $colunas = 'c.codigo, c.contratacao, c.processo, c.unidade, c.fornecedor, c.cnpj, c.data_contratacao, c.valor_total, c.status';
        [$novos, $tardios] = self::separarTardios(Banco::todos("SELECT $colunas, EXISTS(SELECT 1 FROM siga_item i WHERE i.contratacao = c.contratacao) AS itens"
            . ' FROM siga_contrato c JOIN siga_contrato_visto v ON v.codigo = c.codigo WHERE v.primeira_carga = ? ORDER BY c.codigo', [$dia]), $dia);
        [$novos, $cancelados] = self::separarCancelados($novos);
        $reaparicoes = Banco::todos("SELECT $colunas FROM siga_contrato c JOIN siga_contrato_visto v ON v.codigo = c.codigo WHERE v.reapareceu_em = ? ORDER BY c.codigo", [$dia]);
        // O mesmo critério do alerta "acima da mediana do Estado" (Empresas::SIGA_ACIMA_MEDIANA), restrito às contratações dos novos (recentes) do dia.
        $contratacoes = array_values(array_unique(array_map(static fn (array $c): string => (string) ($c['contratacao'] ?? ''), $novos)));
        $precos = $contratacoes ? Banco::todos('SELECT p.contratacao, i.id_item, i.descricao, i.qtde, p.vl_unit, p.mediana, p.n_compras, p.razao, p.excesso'
            . ' FROM siga_item_preco p JOIN siga_item i ON i.id = p.item_id'
            . ' WHERE p.contratacao IN (' . implode(',', array_fill(0, count($contratacoes), '?')) . ')'
            . ' AND ' . Empresas::SIGA_ACIMA_MEDIANA, $contratacoes) : [];
        $dados = self::avaliar($novos, $precos, $reaparicoes);
        $dados['dia'] = $dia;
        $dados['tardios'] = self::resumirTardios($tardios);
        $dados['cancelados'] = $cancelados;
        return self::gravar($dia, $dados);
    }

    /** @param array<string,mixed> $dados @return array<string,mixed> */
    private static function gravar(string $dia, array $dados): array
    {
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        Banco::pdo()->prepare('REPLACE INTO siga_boletim (dia, gerado_em, regras, dados) VALUES (?, ?, ?, ?)')
            ->execute([$dia, date('Y-m-d H:i:s'), self::REGRAS, $json]);
        return $dados;
    }

    /** @return array{dia:string,gerado_em:string,regras:string,dados:array<string,mixed>}|null */
    public static function ler(string $dia): ?array
    {
        $l = Banco::um('SELECT dia, gerado_em, regras, dados FROM siga_boletim WHERE dia = ?', [$dia]);
        if ($l === null) { return null; }
        $dados = json_decode((string) $l['dados'], true);
        return is_array($dados) ? ['dia' => (string) $l['dia'], 'gerado_em' => (string) $l['gerado_em'], 'regras' => (string) $l['regras'], 'dados' => $dados] : null;
    }

    /** Dia pedido (AAAA-MM-DD, real e existente em siga_boletim) ou o boletim mais recente; null se não há nenhum. */
    public static function diaEscolhido(?string $pedido): ?string
    {
        if ($pedido !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $pedido) === 1 && Banco::valor('SELECT 1 FROM siga_boletim WHERE dia = ?', [$pedido])) { return $pedido; }
        $d = Banco::valor('SELECT MAX(dia) FROM siga_boletim');
        return $d ? (string) $d : null;
    }

    /** @return list<array{dia:string,novos:int,sinais:int,sem_extracao_nova:bool}> os últimos boletins, do mais recente ao mais antigo */
    public static function historico(int $n = self::HISTORICO): array
    {
        $saida = [];
        foreach (Banco::todos('SELECT dia, dados FROM siga_boletim ORDER BY dia DESC LIMIT ' . max(1, $n)) as $l) {
            $d = json_decode((string) $l['dados'], true) ?: [];
            $saida[] = ['dia' => (string) $l['dia'], 'novos' => (int) ($d['novos'] ?? 0), 'sinais' => self::contarSinais($d), 'sem_extracao_nova' => !empty($d['sem_extracao_nova'])];
        }
        return $saida;
    }

    /** Quantos sinais o boletim traz (concentração, repetição com 2 ou mais processos e preço); o que só é listado não conta. */
    public static function contarSinais(array $d): int
    {
        return count($d['concentracao'] ?? []) + count($d['repeticao']['sinais'] ?? []) + count($d['precos'] ?? []);
    }
}
