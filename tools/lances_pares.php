<?php
/**
 * Proposta igual e isolada por par: os empates isolados se concentram em pares específicos, além do que explicam o lote e a empresa?
 * Desenho FECHADO (registrado antes de rodar): docs/fluxos/18-medicoes.md, "Proposta igual e isolada por par". Nada aqui muda esse desenho.
 *
 *     php tools/lances_pares.php > pares.json              # o pai roda um filho por parte (cada um dentro dos 120 s de CPU) e junta
 *     php tools/lances_pares.php --parte primaria          # especificação primária (2%, exatamente 2, qualquer), P1/F1/F2 com 2000 permutações
 *     php tools/lances_pares.php --parte grade --de 0 --ate 9    # especificações 0..19 da grade (a primária, índice 8, só roda em --parte primaria)
 *     php tools/lances_pares.php --parte f3 | s1 | s3 | s4       # F3; S1 centavos + S2 topo; S3 supressão; S4 metades no tempo
 *     php tools/lances_pares.php --punicao                       # SEGUNDO ESTÁGIO: o par em excesso antecipa punição? (um filho por corte; o pai junta e permuta)
 *     php tools/lances_pares.php --punicao --corte 2023-01-01    # só um corte (JSON interno do filho, com as tabelas por estrato; sem identificador)
 *
 *     php tools/lances_pares.php --desconto                      # DESFECHO CONTÍNUO: o par repetido paga menos desconto? (um processo só; JSON de agregados)
 *     php tools/lances_pares.php --orgaos                        # DESFECHO CONTÍNUO: o par repetido concentra vitórias por órgão? (um processo só; JSON de agregados)
 *     php tools/lances_pares.php --rodizio                       # RODÍZIO DENTRO DO ÓRGÃO: o par repetido se reveza nas vitórias? (um processo só; JSON de agregados)
 *     php tools/lances_pares.php --rodizio-forca                 # RODÍZIO COM FORÇA: o par repetido divide mais as vitórias que pares de força parecida? (um processo só; JSON de agregados)
 *
 * Roda no servidor (precisa do banco). Saída: JSON só de agregados; nenhuma raiz, CNPJ, nome ou id de licitação. Contagem de empresas ou de pares
 * de 1 a 4 sai como "<5" (lp_n). O tempo de CPU e o pico de memória de cada parte vão para o STDERR.
 *
 * Leituras do desenho onde a letra deixava margem (a mais literal foi a escolhida):
 *  - Estrato = empresa A x faixa de participantes distintos do lote (fornecedores distintos depois de LAN-02).
 *  - "Mesma permutação de X" em P1 e F1: o sorteio de quais lotes "têm B" é um só, aplicado às duas respostas (lp_perm, vários desfechos).
 *  - F2 só para as empresas focais de P1 (as que têm parceiro B), para comparar com as mesmas empresas.
 *  - Semente: mt_srand(20261211 + índice) uma vez por especificação; S1=+100, S3=+101, S4=+102, F3=+103.
 *  - F3, fração: parte dos lotes com empate em que ALGUM par empatado está entre os pares com 2 ou mais lotes de empate.
 *  - Histograma do excesso por par: todos os pares que estiveram juntos em algum lote com empate (E > 0).
 *  - S2: lotes de empate em que algum valor empatado é o 1º ou o 2º menor, sobre os lotes de empate da primária.
 *
 * Segundo estágio (--punicao), desenho em "Segundo estágio: o par em excesso antecipa punição?". Leituras onde a letra deixava margem:
 *  - mt_srand(20261211 + 200 + i): i é o índice do sorteio (0..1999), semeado a cada sorteio; o mesmo i semeia os quatro testes (primária, F1, F2, F3).
 *  - L* é a mediana verdadeira (média dos dois do meio se par) dos lotes juntos dos pares com 3 ou mais empates; "tem parceiro com >= L* lotes juntos" compara com o número possivelmente fracionário.
 *  - Lote de empate de um par conta uma vez por lote (um par repetido em dois valores do mesmo lote vale 1). "Lotes de empate da empresa" = lotes distintos com ela em algum par.
 *  - Datas: a data da licitação é comparada pelos 10 primeiros caracteres; antes de T é "< T"; F3 usa ">= T e <= fim da janela" (fim de rt_base).
 *  - Cobertas e lotes disputados por raiz vêm de TODOS os lotes com proposta antes de T (como rt_lances, sem o corte de 3 fornecedores); os pares vêm só dos lotes de 3 ou mais.
 *  - F2 não exclui quem já é par_repetido; F1 compara par_repetido nos estratos contratos x lotes x faixa de empate (100 chaves) entre quem tem >= 1 lote de empate.
 *  - Sanção estadual do parceiro: qualquer registro de siga_sancao com COALESCE(efetivacao, inicio) <= T (não só vigente); federal: sancao_federal 'J' com inicio <= T.
 *  - A regra de decisão do desenho é aplicada em código (campo 'regra_de_decisao'): apenas a leitura mecânica; quem escreve o parecer é a sessão principal.
 *
 * Desfecho contínuo (--desconto), desenho em "Desfecho contínuo: o par repetido paga menos desconto?". Leituras onde a letra deixava margem:
 *  - Lotes: o número de lotes e a mediana de participantes do estrato contam TODOS os lotes com proposta da licitação (de qualquer tamanho); os pares e as exposições vêm só dos lotes de 3 ou mais (LAN-01).
 *  - Mediana fracionária de participantes (3,5) cai na faixa de cima (4 a 5). Ano = abertura, ou publicação; sem nenhuma das duas, estrato "sd".
 *  - Filtro de status = 'Homologado' e critério = 'Menor Preço' no SQL (segue a collation do banco; valor não verificado contra a produção). Fora: estimado ou homologado <= 0, r > 1,5.
 *  - Par repetido: 2+ lotes DISTINTOS (lp_empate_contagens) de empate isolado da primária na metade 1; E1 é medida nas licitações da metade 2 com qualquer par repetido num lote de empate.
 *  - E2 (exploratória): todas as licitações (as duas metades), mas só srp = N como a primária; qualquer lote com empate isolado. F2: srp = S. srp nulo não entra em nenhum teste de srp.
 *  - F1: o placebo é medido nas mesmas licitações da primária (metade 2, srp = N); os controles não excluem as expostas à primária. Pares placebo: >= 5 lotes juntos na metade 1 (lp_juntos_filtro) e nenhum empate isolado na metade 1.
 *  - S2: modalidade com "preg" que não cita a Lei 14.133 (o JSON lista os rótulos casados). S1: r exatamente 1,0 fora.
 *  - Percentil = posto médio / N do estrato do próprio teste; permutação sorteia as expostas dentro do estrato, mt_srand(LP_SEMENTE + 300 + índice) uma vez por teste; desvio-padrão da diferença é o amostral (n-1).
 *  - Mediana de r e diferença de r bruto usam só os estratos informativos (com exposta e controle). Regra: sinal_de_preco / exposicao_nao_par / sem_efeito_detectavel / inconclusivo, só a leitura mecânica.
 * Desfecho contínuo (--orgaos), desenho em "Desfecho contínuo: o par repetido concentra vitórias por órgão?". Leituras onde a letra deixava margem:
 *  - Metade = crc32((string)id da licitação) % 2 === 1 ? 1 : 2, a mesma expressão do campo 'h' de lp_carregar. Par repetido e par placebo vêm só das propostas da metade 1 (como no --desconto); o desfecho, só de licitações da metade 2.
 *  - Empresas expostas, por raiz: E1 = membro de algum par repetido (2+ lotes distintos de empate isolado da primária); F1 = membro de algum par placebo (5+ lotes juntos, nenhum empate isolado) e NÃO membro de par repetido. S1 = E1 com limiar 3. Raiz sem proposta em siga_lance nunca é exposta (entra como controle).
 *  - Unidade nula, vazia ou só espaços: a licitação sai (de todas as contagens). "Licitações por metade" conta as licitações distintas de siga_participante com unidade, nas duas metades.
 *  - Participar = alguma linha da raiz na licitação; vencer = vencedor = 1 em algum item; cada licitação conta uma vez por empresa. Universo: 2+ órgãos de participação e 3+ licitações vencidas, ambos na metade 2.
 *  - D = HHI das vitórias - HHI das participações (contagens de licitações por unidade). F2 = a primária com o desfecho HHI das participações. S2 = parte das vitórias no órgão com mais vitórias. S3 = primária só com 5+ vitórias.
 *  - Estratos: faixa de vitórias (3-4, 5-9, 10-29, 30+) x faixa de órgãos de participação (2, 3-4, 5-9, 10+); S3 usa os mesmos. F1 e as outras exposições medem-se no mesmo universo da primária; os controles de F1 não excluem os expostos à primária (como no desconto).
 *  - Percentil, diferença ponderada, permutação, p unilateral, detectável (2,8 x DP amostral) e medianas: as funções lp_desc_*. Semente mt_srand(LP_SEMENTE + 400 + índice), uma vez por teste; ordem: primaria, F1, F2, S1, S2, S3.
 *  - Regra: a de lp_desc_regra, com o rótulo 'sinal_de_divisao_de_mercado' no lugar de 'sinal_de_preco' (só a leitura mecânica).
 * Rodízio (--rodizio), desenho em "Rodízio dentro do órgão: o par repetido se reveza nas vitórias?". Leituras onde a letra deixava margem:
 *  - A fórmula do desenho (E[R] = 1 + 2 nA nB / n; Var = 2 nA nB (2 nA nB - n) / (n^2 (n-1))) e o exemplo à mão (ABAB: Var = 0,5, z = 1,414) não coincidem: a fórmula dá Var = 2/3 e z = 1,2247 (as seis ordens possíveis de AABB têm 2, 3, 4, 3, 4, 2 corridas: variância 2/3). Vale a FÓRMULA (a de Wald-Wolfowitz); ABAB dá z = +1,2247 e AABB -1,2247.
 *  - Pares repetido e placebo: da metade 1 (propostas), como em lp_org_expostas; o placebo exclui qualquer par com empate isolado, então os dois grupos nunca se sobrepõem (a prova confere).
 *  - Data da sequência: COALESCE(abertura, publicacao) da licitação (a mesma 'quando' de lp_carregar); sem nenhuma das duas, a licitação vem antes das datadas, desempate pelo id (numérico).
 *  - Item disputado pelos dois = A e B com linha no mesmo (licitação, item); vencer o item = vencedor = 1 (os dois podem vencer o mesmo item: conta para os dois). A e B de um par = a ordem das raízes inteiras (menor = A); só a identidade importa.
 *  - Sequência = par x órgão (unidade, texto aparado); unidade nula/vazia tira a licitação de tudo. A estatística é a média dos z POR SEQUÊNCIA (pares com mais sequências pesam mais), como diz o desenho; a permutação sorteia pares com pelo menos uma observação válida DAQUELE teste.
 *  - Repartição e cobertura: células = faixas; diferença ponderada pelo nº de observações do grupo repetido na faixa NO sorteio (só faixas com os dois grupos); sorteio sem nenhuma faixa assim conta como diferença 0. media_* dos testes é a média (ou proporção) agrupada por observação.
 *  - Equilíbrio: sequências com n >= 3 (sem o mínimo de 4 nem o teste de corridas): sucesso = A e B vencem ao menos uma vez.
 *  - F2 (descritivo): pares fora de repetido e placebo, amostra determinística 1 em 50 por crc32 da chave do par (teto 1,5 milhão de pares guardados; o JSON diz); só unidades em que o par disputou juntos 4 ou mais licitações (A e B com linha nela, em qualquer item) e z válido (n >= 4 vitórias decididas).
 *  - Raiz de siga_participante sem proposta em siga_lance ganha um id local depois dos da carga (só entra nos pares comuns de F2). Os lotes de lp_carregar são liberados antes da leitura dos participantes.
 *  - Histograma: faixas fechadas à direita (<= -2; (-2,-1]; (-1,0]; (0,1]; (1,2]; > 2). Regra: com menos de 30 sequências válidas de pares repetidos, 'so_descricao'; senão a do desenho, só a leitura mecânica.
 * Rodízio com força (--rodizio-forca), desenho em "Divisão das vitórias com pares de força parecida". Estende o --rodizio (mesmos pares, placebo, leitura de participantes, sequência e permutação no nível do par). Leituras onde a letra deixava margem:
 *  - Força = licitações vencidas / disputadas na metade 1 (crc32 % 2 === 1), em siga_participante; unidade nula/vazia tira a licitação (como no rodízio); só se acumula a força das raízes com proposta em siga_lance (as únicas que formam par), sem guardar linhas. Mínimo de 5 disputadas; par com uma raiz sem o mínimo sai inteiro.
 *  - Razão = min/max (as duas 0: razão 1); comparações de faixa com tolerância de 1e-12 (0,8 exato cai em "0,8 ou mais"; força média 0,2 e 0,4 idem). Faixas fechadas à esquerda: [0;0,25) [0,25;0,5) [0,5;0,8) [0,8;1].
 *  - Equilíbrio: observação = sequência par x órgão (a do rodízio: só licitações em que A ou B venceu mais itens que o outro) com 3 ou mais licitações; sucesso = A e B aparecem ao menos uma vez cada. Estrato = faixa da razão x faixa da força média x faixa do tamanho da sequência (3; 4-5; 6-9; 10+).
 *  - Repartição: observação = licitação com 2+ itens disputados pelos dois; estrato = razão x força média x faixa de itens (2; 3-5; 6+). Estatística e permutação: as de lp_rod_stat e lp_rod_perm (pesos = obs repetidas no estrato, só estratos com os dois grupos; sorteio sem estrato assim conta 0). Semente mt_srand(LP_SEMENTE + 600 + índice), ordem primaria, reparticao.
 *  - Estratos usados = estratos com observações dos dois grupos no teste. "Empresas com força medida" = raízes de algum par (repetido ou placebo) com 5+ licitações disputadas na metade 1. A checagem por faixa da razão usa as observações da primária (equilíbrio) e, para cada grupo, n e proporção.
 *  - Regra (primária): divisao_alem_da_forca (dif >= 0,10 e p < 0,05); explicado_pela_forca (p >= 0,05 ou dif < 0,05); inconclusivo no resto; sem_dados sem estrato com os dois grupos.
 */

require_once __DIR__ . '/teste_retroativo.php';   // rt_centavos, rt_iguais_lote, rt_mh (o bloco CLI de lá só roda se for o script principal)

const LP_SEMENTE = 20261211;
const LP_PRIMARIA = 8;   // índice de (0.02, 2, 'qualquer') na grade: d=2 (x4) + k=2 (0) + pos=qualquer (0)

/** Contagem de entidades (empresas, pares): 1 a 4 vira "<5" (ponto 19 da triagem). Só para contagem de entidades; nunca para RR, p, fração ou lotes. */
function lp_n(int $n): int|string
{
    return $n >= 1 && $n <= 4 ? '<5' : $n;
}

/** As 20 especificações, na ordem d x k x posição. */
function lp_grade(): array
{
    $g = [];
    foreach ([0.005, 0.01, 0.02, 0.05, 'rel'] as $d) { foreach ([2, 3] as $k) { foreach (['qualquer', 'topo'] as $pos) { $g[] = ['d' => $d, 'k' => $k, 'pos' => $pos]; } } }
    return $g;
}

/** Faixa do lote: participantes distintos 3, 4-5, 6-9, 10+ (0..3). */
function lp_faixa(int $n): int
{
    return $n <= 3 ? 0 : ($n <= 5 ? 1 : ($n <= 9 ? 2 : 3));
}

/**
 * Carrega as propostas (e, se $lances, a fase de lances) numa estrutura compacta.
 * $propostas: iterável de ['id_lic','lote','fornecedor','raiz','valor','quando'] ORDENADO por id_lic, lote (fase proposta).
 * $lances: iterável de [id_lic, lote, raiz] (fase lance, raiz não nula), em qualquer ordem; só interessa o número de linhas por (lote, raiz), cortado em 2.
 * Lote = ['lic'=>int, 'h'=>1|2 (crc32 do id_lic), 'ht'=>0|1|2 (antes/depois de 2019; 0 = sem data), 'f'=>[fornecedor_local, raiz_int|0, centavos, ...]].
 */
function lp_carregar(iterable $propostas, iterable $lances = [], array $cortes = []): array
{
    $lotes = []; $idx = []; $mapa = []; $linhas = 0; $nLic = 0; $licMapa = []; $cob = []; $vistos = [];
    $chave = null; $por = []; $meta = null; $nl = [];
    $fecha = static function () use (&$lotes, &$idx, &$por, &$meta, &$chave, &$cob, &$vistos, &$nl, $cortes) {
        if ($chave !== null) {
            $nl[$meta['lic']][] = count($por);   // participantes distintos de cada lote com proposta (qualquer tamanho), por licitação: o --desconto estratifica por eles   // lotes disputados por raiz antes de cada corte (todos os lotes, como rt_lances): $cob[corte][raiz int] = n
            foreach ($cortes as $t) { if ($meta['q'] !== '' && $meta['q'] < $t) { foreach ($vistos as $r => $_) { $cob[$t][$r] = ($cob[$t][$r] ?? 0) + 1; } } }
        }
        $vistos = [];
        if ($chave !== null && count($por) >= 3) {   // LAN-01: 3 ou mais fornecedores distintos
            $f = []; $i = 0;
            foreach ($por as [$r, $c]) { $f[] = $i++; $f[] = $r; $f[] = $c; }
            $idx[$chave] = count($lotes);
            $lotes[] = $meta + ['f' => $f];
        }
        $por = [];
    };
    foreach ($propostas as $l) {
        $linhas++;
        $k = $l['id_lic'] . '|' . $l['lote'];
        if ($k !== $chave) {
            $fecha(); $chave = $k;
            $q = $l['quando'] ?? null;
            $meta = ['lic' => ($licMapa[$l['id_lic']] ??= ++$nLic), 'q' => $q === null ? '' : substr((string)$q, 0, 10), 'h' => crc32((string)$l['id_lic']) % 2 === 1 ? 1 : 2,
                'ht' => $q === null || $q === '' ? 0 : (substr((string)$q, 0, 10) < '2019-01-01' ? 1 : 2)];
        }
        $raiz = $l['raiz'] === null || $l['raiz'] === '' ? 0 : ($mapa[(string)$l['raiz']] ??= count($mapa) + 1);
        if ($raiz) { $vistos[$raiz] = true; }
        $c = rt_centavos((string)$l['valor']);
        if (!isset($por[$l['fornecedor']]) || $c < $por[$l['fornecedor']][1]) { $por[$l['fornecedor']] = [$raiz, $c]; }   // LAN-02: repetido fica com o menor
    }
    $fecha();
    $crc = [];
    foreach ($mapa as $s => $i) { $crc[$i] = crc32($s); }   // só o desempate; a raiz em texto não sai daqui
    $lance = [];
    foreach ($lances as [$lic, $lote, $raiz]) {
        $k = $lic . '|' . $lote;
        if (!isset($idx[$k]) || !isset($mapa[(string)$raiz])) { continue; }
        $r = $mapa[(string)$raiz]; $li = $idx[$k];
        $lance[$li][$r] = min(2, ($lance[$li][$r] ?? 0) + 1);
    }
    $ativo = [];
    foreach ($lance as $li => $rs) { foreach ($rs as $n) { if ($n >= 2) { $ativo[$li] = true; break; } } }
    return ['lotes' => $lotes, 'crc' => $crc, 'lance' => $lance, 'ativo' => $ativo, 'linhas' => $linhas, 'raizes' => count($mapa), 'juntos' => [], 'mapa' => $mapa, 'cob' => $cob, 'licmapa' => $licMapa, 'nl' => $nl];
}

/** Valor com mediana dos intervalos entre valores distintos consecutivos (null se há menos de 3 valores distintos). */
function lp_mediana_intervalos(array $vals): ?float
{
    if (count($vals) < 3) { return null; }
    $iv = [];
    for ($i = 1; $i < count($vals); $i++) { $iv[] = $vals[$i] - $vals[$i - 1]; }
    sort($iv);
    $n = count($iv);
    return $n % 2 ? (float)$iv[intdiv($n, 2)] : ($iv[$n / 2 - 1] + $iv[$n / 2]) / 2;
}

/**
 * Pares de raízes (inteiros, a<b) empatados num lote para a especificação {d, k, pos}. $flat: [f, raiz|0, centavos, ...].
 * Valor v > 0 com exatamente 2 (k=2) ou 2 ou 3 (k=3) participantes, todos com raiz e raízes distintas, isolado dos outros valores.
 */
function lp_empates(array $flat, array $esp): array
{
    $por = [];
    for ($i = 0, $n = count($flat); $i < $n; $i += 3) { $por[$flat[$i + 2]][] = $flat[$i + 1]; }
    ksort($por);
    $vals = array_keys($por);
    $d = $esp['d']; $rel = $d === 'rel';
    $inv = $rel ? 0 : (int)round(1 / $d);   // 0.005->200, 0.01->100, 0.02->50, 0.05->20: |w-v|*inv <= v quebra, em inteiros
    $med = $rel ? lp_mediana_intervalos($vals) : null;
    if ($rel && $med === null) { return []; }
    $out = [];
    foreach ($vals as $pos => $v) {
        $rs = $por[$v]; $m = count($rs);
        if ($v <= 0 || $m < 2 || $m > $esp['k'] || ($esp['k'] === 2 && $m !== 2) || in_array(0, $rs, true) || count(array_unique($rs)) !== $m) { continue; }
        if ($esp['pos'] === 'topo' && $pos > 1) { continue; }
        if ($rel) {
            $dist = min($pos > 0 ? $v - $vals[$pos - 1] : PHP_INT_MAX, $pos < count($vals) - 1 ? $vals[$pos + 1] - $v : PHP_INT_MAX);
            if (!($dist > $med)) { continue; }
        } else {
            foreach ($vals as $w) { if ($w !== $v && abs($w - $v) * $inv <= $v) { continue 2; } }
        }
        sort($rs);
        for ($a = 0; $a < $m; $a++) { for ($b = $a + 1; $b < $m; $b++) { $out[] = [$rs[$a], $rs[$b]]; } }
    }
    return $out;
}

/** S1: pares de participantes com valores diferentes e a mesma terminação de centavos fora de ,00 e ,50 (raízes não nulas e distintas). */
function lp_empates_centavos(array $flat): array
{
    $t = [];
    for ($i = 0, $n = count($flat); $i < $n; $i += 3) {
        $c = $flat[$i + 2] % 100;
        if ($flat[$i + 1] !== 0 && $c !== 0 && $c !== 50) { $t[$c][] = [$flat[$i + 2], $flat[$i + 1]]; }
    }
    $out = [];
    foreach ($t as $g) {
        for ($a = 0, $m = count($g); $a < $m; $a++) {
            for ($b = $a + 1; $b < $m; $b++) {
                if ($g[$a][0] !== $g[$b][0] && $g[$a][1] !== $g[$b][1]) { $out[] = $g[$a][1] < $g[$b][1] ? [$g[$a][1], $g[$b][1]] : [$g[$b][1], $g[$a][1]]; }
            }
        }
    }
    return $out;
}

/** lote => lista de pares empatados, só dos lotes que têm algum. $esp: especificação da grade, ou ['centavos' => true]. */
function lp_pares_por_lote(array $d, array $esp, ?callable $filtro = null): array
{
    $emp = [];
    foreach ($d['lotes'] as $li => $l) {
        if ($filtro && !$filtro($l)) { continue; }
        $p = isset($esp['centavos']) ? lp_empates_centavos($l['f']) : lp_empates($l['f'], $esp);
        if ($p) { $emp[$li] = $p; }
    }
    return $emp;
}

/** Chave de par (a<b). */
function lp_chave(int $a, int $b): int
{
    return $a << 20 | $b;
}

/** chave do par => número de lotes de empate na metade 1 ($campo: 'h' ou 'ht'). */
function lp_contagem_pares(array $d, array $emp, string $campo): array
{
    $c = [];
    foreach ($emp as $li => $ps) { if ($d['lotes'][$li][$campo] === 1) { foreach ($ps as [$a, $b]) { $k = lp_chave($a, $b); $c[$k] = ($c[$k] ?? 0) + 1; } } }
    return $c;
}

/** a => b: o parceiro de A é quem mais empatou com A na metade 1 (mínimo 2 lotes; desempate: menor crc32 da raiz em texto). */
function lp_parceiros(array $d, array $cont): array
{
    $melhor = [];
    foreach ($cont as $k => $n) {
        if ($n < 2) { continue; }
        foreach ([[$k >> 20, $k & 0xFFFFF], [$k & 0xFFFFF, $k >> 20]] as [$a, $b]) {
            if (!isset($melhor[$a]) || $n > $melhor[$a][1] || ($n === $melhor[$a][1] && $d['crc'][$b] < $d['crc'][$melhor[$a][0]])) { $melhor[$a] = [$b, $n]; }
        }
    }
    return array_map(static fn($x) => $x[0], $melhor);
}

/** chave do par => lotes juntos na metade 1 (raízes distintas, não nulas), guardando só os com 5 ou mais. Guarda em $d['juntos'][$campo]. */
function lp_juntos(array &$d, string $campo): array
{
    if (isset($d['juntos'][$campo])) { return $d['juntos'][$campo]; }
    $c = [];
    foreach ($d['lotes'] as $l) {
        if ($l[$campo] !== 1) { continue; }
        $rs = [];
        for ($i = 1, $n = count($l['f']); $i < $n; $i += 3) { if ($l['f'][$i]) { $rs[$l['f'][$i]] = true; } }
        $rs = array_keys($rs); sort($rs);
        for ($a = 0, $m = count($rs); $a < $m; $a++) { for ($b = $a + 1; $b < $m; $b++) { $k = lp_chave($rs[$a], $rs[$b]); $c[$k] = ($c[$k] ?? 0) + 1; } }
    }
    return $d['juntos'][$campo] = array_filter($c, static fn($n) => $n >= 5);
}

/** a => b' (placebo): mais lotes juntos com A na metade 1 sem nenhum empate com A (na especificação), mínimo 5 lotes juntos; só para as empresas focais. */
function lp_placebos(array &$d, array $cont, array $foco, string $campo): array
{
    $melhor = [];
    foreach (lp_juntos($d, $campo) as $k => $n) {
        if (isset($cont[$k])) { continue; }
        foreach ([[$k >> 20, $k & 0xFFFFF], [$k & 0xFFFFF, $k >> 20]] as [$a, $b]) {
            if (!isset($foco[$a])) { continue; }
            if (!isset($melhor[$a]) || $n > $melhor[$a][1] || ($n === $melhor[$a][1] && $d['crc'][$b] < $d['crc'][$melhor[$a][0]])) { $melhor[$a] = [$b, $n]; }
        }
    }
    return array_map(static fn($x) => $x[0], $melhor);
}

/**
 * Estratos (A x faixa) na metade 2. $saida(li, A): máscara de desfechos (bits 0..) ou null para ignorar a observação.
 * Estrato = ['N', 'n1', 'masks' (observações com algum desfecho, em ordem), 'tot' (desfechos totais), 'a' (desfechos entre os expostos)].
 * Devolve [estratos, lotes distintos da metade 2 com observação].
 */
function lp_estratos(array $d, string $campo, array $parceiro, callable $saida, int $nout): array
{
    $est = []; $lotes2 = 0;
    foreach ($d['lotes'] as $li => $l) {
        if ($l[$campo] !== 2) { continue; }
        $rs = [];
        for ($i = 1, $n = count($l['f']); $i < $n; $i += 3) { if ($l['f'][$i]) { $rs[$l['f'][$i]] = true; } }
        $faixa = lp_faixa(intdiv(count($l['f']), 3)); $viu = false;
        foreach ($rs as $a => $_) {
            if (!isset($parceiro[$a])) { continue; }
            $mask = $saida($li, $a);
            if ($mask === null) { continue; }
            $viu = true;
            $e = &$est[$a * 4 + $faixa];
            $e ??= ['N' => 0, 'n1' => 0, 'masks' => [], 'tot' => array_fill(0, $nout, 0), 'a' => array_fill(0, $nout, 0)];
            $x = isset($rs[$parceiro[$a]]);
            $e['N']++; $e['n1'] += (int)$x;
            if ($mask) {
                $e['masks'][] = $mask;
                for ($k = 0; $k < $nout; $k++) { if ($mask >> $k & 1) { $e['tot'][$k]++; if ($x) { $e['a'][$k]++; } } }
            }
            unset($e);
        }
        if ($viu) { $lotes2++; }
    }
    return [$est, $lotes2];
}

/**
 * RR de Mantel-Haenszel (IC de Greenland-Robins) e p de permutação unilateral, para cada desfecho, com o MESMO sorteio de X em todos.
 * Dentro do estrato, sortear quais das N observações são "expostas" (n1 delas) só importa nas observações com desfecho: elas são sorteadas em sequência
 * sem reposição (distribuição idêntica a embaralhar X). p = (1 + #{RR_perm >= RR_obs}) / (1 + nperm). Estratos sem exposição, sem controle ou sem desfecho contribuem zero e saem.
 */
function lp_perm(array $estratos, int $nout, int $nperm, ?int $semente = null): array
{   // $semente: se dada, cada sorteio it é semeado com $semente + it (o segundo estágio); se null, vale a semente já posta por quem chama
    $inf = array_values(array_filter($estratos, static fn($e) => $e['n1'] > 0 && $e['n1'] < $e['N'] && $e['masks']));
    $res = [];
    for ($k = 0; $k < $nout; $k++) {
        $tab = [];
        foreach ($inf as $e) { $tab[] = [$e['a'][$k], $e['n1'], $e['tot'][$k] - $e['a'][$k], $e['N'] - $e['n1']]; }
        $mh = rt_mh($tab);
        $res[$k] = ['rr' => $mh['rr'], 'ic95' => $mh['ic95'], 'estratos' => count($inf), 'maior' => 0];
    }
    for ($it = 0; $it < $nperm; $it++) {
        if ($semente !== null) { mt_srand($semente + $it); }
        $R = $S = array_fill(0, $nout, 0.0);
        foreach ($inf as $e) {
            $N = $e['N']; $n1 = $e['n1']; $n0 = $N - $n1; $resto = $n1; $a = array_fill(0, $nout, 0);
            foreach ($e['masks'] as $j => $mask) {
                if ($resto > 0 && mt_rand(0, $N - $j - 1) < $resto) { $resto--; for ($k = 0; $k < $nout; $k++) { if ($mask >> $k & 1) { $a[$k]++; } } }
            }
            for ($k = 0; $k < $nout; $k++) { $R[$k] += $a[$k] * $n0 / $N; $S[$k] += ($e['tot'][$k] - $a[$k]) * $n1 / $N; }
        }
        for ($k = 0; $k < $nout; $k++) {
            if ($res[$k]['rr'] === null) { continue; }
            $rr = $S[$k] > 0 ? $R[$k] / $S[$k] : ($R[$k] > 0 ? INF : 0.0);
            if ($rr >= $res[$k]['rr'] * (1 - 1e-9)) { $res[$k]['maior']++; }
        }
    }
    foreach ($res as $k => $r) { $res[$k] = ['rr' => $r['rr'], 'ic95' => $r['ic95'], 'p' => $r['rr'] === null ? null : (1 + $r['maior']) / (1 + $nperm), 'estratos_informativos' => $r['estratos']]; }
    return $res;
}

/** lote => raiz => lista de parceiros de empate. */
function lp_emp_por_raiz(array $emp): array
{
    $m = [];
    foreach ($emp as $li => $ps) { foreach ($ps as [$a, $b]) { $m[$li][$a][] = $b; $m[$li][$b][] = $a; } }
    return $m;
}

/**
 * P1 e F1 (mesmo sorteio) e, se $placebo, F2, para os empates $emp. Devolve o resumo da especificação.
 */
function lp_teste_pares(array &$d, array $emp, string $campo, int $nperm, bool $placebo = true): array
{
    $cont = lp_contagem_pares($d, $emp, $campo);
    $parc = lp_parceiros($d, $cont);
    $er = lp_emp_por_raiz($emp);
    $saida = static function (int $li, int $a) use ($er, $parc): int {
        $p = $er[$li][$a] ?? null;
        if (!$p) { return 0; }
        $m = 1;
        foreach ($p as $b) { if ($b !== $parc[$a]) { $m |= 2; break; } }
        return $m;
    };
    [$est, $lotes2] = lp_estratos($d, $campo, $parc, $saida, 2);
    $r = lp_perm($est, 2, $nperm);
    $o = ['empresas_focais' => lp_n(count($parc)), 'lotes_metade2' => $lotes2, 'p1' => $r[0], 'f1' => $r[1]];
    if ($placebo) {
        $pl = lp_placebos($d, $cont, $parc, $campo);
        [$est2, $lotes2b] = lp_estratos($d, $campo, $pl, static fn(int $li, int $a): int => isset($er[$li][$a]) ? 1 : 0, 1);
        $o['f2'] = lp_perm($est2, 1, $nperm)[0] + ['empresas' => lp_n(count($pl)), 'lotes_metade2' => $lotes2b];
    }
    return $o;
}

/** Uma especificação da grade completa (P1, F1, F2). A semente é fixa por índice. */
function lp_especificacao(array &$d, int $idx, int $nperm, string $campo = 'h'): array
{
    $g = lp_grade()[$idx];
    mt_srand(LP_SEMENTE + $idx);
    $emp = lp_pares_por_lote($d, $g);
    return ['indice' => $idx, 'd' => $g['d'], 'k' => $g['k'], 'pos' => $g['pos'], 'lotes_com_empate' => count($emp), 'permutacoes' => $nperm] + lp_teste_pares($d, $emp, $campo, $nperm);
}

/** Percentil por posto mais próximo sobre uma lista ordenada. */
function lp_percentil(array $ordenada, float $q): float
{
    return (float)$ordenada[(int)round($q * (count($ordenada) - 1))];
}

/** Estatística de concentração: [pares com 2+ lotes, pares com 3+, fração dos lotes com empate em que algum par tem 2+]. $porLote: lote => lista de chaves de par. */
function lp_conc(array $porLote): array
{
    $c = [];
    foreach ($porLote as $ks) { foreach ($ks as $k) { $c[$k] = ($c[$k] ?? 0) + 1; } }
    $n2 = $n3 = 0;
    foreach ($c as $n) { if ($n >= 2) { $n2++; } if ($n >= 3) { $n3++; } }
    $nl = 0;
    foreach ($porLote as $ks) { foreach ($ks as $k) { if ($c[$k] >= 2) { $nl++; continue 2; } } }
    return [$n2, $n3, $porLote ? $nl / count($porLote) : 0.0, $c];
}

/** F3: concentração contra os nulos U (par uniforme entre os pares do lote) e, se $nulos contém 'P', P (peso w_i*w_j). */
function lp_f3(array $d, array $emp, int $nsim, array $nulos = ['U', 'P']): array
{
    $porLote = [];
    foreach ($emp as $li => $ps) { $porLote[$li] = array_map(static fn($p) => lp_chave($p[0], $p[1]), $ps); }
    [$o2, $o3, $of, $O] = lp_conc($porLote);
    $obs = ['pares_2mais' => lp_n($o2), 'pares_3mais' => lp_n($o3), 'fracao_lotes_em_pares_2mais' => $of];
    // raízes distintas por lote com empate, e os pares do lote
    $rs = []; $lotesDa = []; $empDa = [];
    foreach ($d['lotes'] as $li => $l) {
        $s = [];
        for ($i = 1, $n = count($l['f']); $i < $n; $i += 3) { if ($l['f'][$i]) { $s[$l['f'][$i]] = true; } }
        $s = array_keys($s); sort($s);
        foreach ($s as $r) { $lotesDa[$r] = ($lotesDa[$r] ?? 0) + 1; }
        if (isset($emp[$li])) { $rs[$li] = $s; foreach ($emp[$li] as [$a, $b]) { $empDa[$a][$li] = true; $empDa[$b][$li] = true; } }
    }
    $w = static fn(int $r): float => (count($empDa[$r] ?? []) + 0.5) / ($lotesDa[$r] + 1);
    $cum = [];   // nulo P: pesos acumulados dos pares de cada lote com empate
    if (in_array('P', $nulos, true)) {
        foreach ($rs as $li => $s) {
            $t = 0.0; $c = [];
            for ($a = 0, $m = count($s); $a < $m; $a++) { for ($b = $a + 1; $b < $m; $b++) { $t += $w($s[$a]) * $w($s[$b]); $c[] = $t; } }
            $cum[$li] = $c;
        }
    }
    $saida = ['observado' => $obs, 'simulacoes' => $nsim];
    foreach ($nulos as $nome) {
        $sim = [[], [], []];
        for ($it = 0; $it < $nsim; $it++) {
            $pl = [];
            foreach ($rs as $li => $s) {
                $m = count($s); $np = $m * ($m - 1) / 2; $ks = [];
                for ($j = count($emp[$li]); $j > 0; $j--) {
                    if ($nome === 'U') {
                        $a = mt_rand(0, $m - 1); $b = mt_rand(0, $m - 2); if ($b >= $a) { $b++; }
                        $ks[] = $a < $b ? lp_chave($s[$a], $s[$b]) : lp_chave($s[$b], $s[$a]);
                    } else {
                        $c = $cum[$li]; $u = mt_rand() / (mt_getrandmax() + 1) * $c[$np - 1];
                        $lo = 0; $hi = $np - 1;
                        while ($lo < $hi) { $mid = ($lo + $hi) >> 1; if ($c[$mid] > $u) { $hi = $mid; } else { $lo = $mid + 1; } }
                        // índice linear -> (a, b)
                        $a = 0; $resto = $lo;
                        while ($resto >= $m - 1 - $a) { $resto -= $m - 1 - $a; $a++; }
                        $ks[] = lp_chave($s[$a], $s[$a + 1 + $resto]);
                    }
                }
                $pl[$li] = $ks;
            }
            $r = lp_conc($pl);
            for ($i = 0; $i < 3; $i++) { $sim[$i][] = $r[$i]; }
        }
        $ob = [$o2, $o3, $of];
        foreach (['pares_2mais', 'pares_3mais', 'fracao_lotes_em_pares_2mais'] as $i => $campo) {
            $v = $sim[$i]; sort($v);
            $ge = count(array_filter($v, static fn($x) => $x >= $ob[$i] - 1e-12));
            $saida['nulo_' . $nome][$campo] = ['observado' => $campo === 'fracao_lotes_em_pares_2mais' ? $of : ($i === 0 ? lp_n($o2) : lp_n($o3)),
                'media' => array_sum($v) / count($v), 'p2_5' => lp_percentil($v, 0.025), 'p97_5' => lp_percentil($v, 0.975), 'p' => (1 + $ge) / ($nsim + 1)];
        }
    }
    // histograma do excesso por par sob U: O - E, E = soma nos lotes em que o par está junto de k_L / C(m_L, 2)
    $E = [];
    foreach ($rs as $li => $s) {
        $m = count($s); if ($m < 2) { continue; }
        $e = count($emp[$li]) / ($m * ($m - 1) / 2);
        for ($a = 0; $a < $m; $a++) { for ($b = $a + 1; $b < $m; $b++) { $k = lp_chave($s[$a], $s[$b]); $E[$k] = ($E[$k] ?? 0.0) + $e; } }
    }
    $h = ['menor_que_1' => 0, '1_a_2' => 0, '2_a_5' => 0, '5_ou_mais' => 0];
    foreach ($E as $k => $e) {
        $x = ($O[$k] ?? 0) - $e;
        $h[$x < 1 ? 'menor_que_1' : ($x < 2 ? '1_a_2' : ($x < 5 ? '2_a_5' : '5_ou_mais'))]++;
    }
    $saida['excesso_por_par_sob_U'] = array_map('lp_n', $h);
    return $saida;
}

/** Carrega os dados do banco (propostas sempre; fase de lances só se $comLances), sem buffer. */
function lp_carregar_banco(bool $comLances, array $cortes = []): array
{
    $pdo = Banco::pdo();
    $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
    $props = (function () use ($pdo) {
        $q = $pdo->query("SELECT l.id_lic, l.lote, l.fornecedor, l.raiz, l.valor, COALESCE(s.abertura, s.publicacao) AS quando FROM siga_lance l JOIN siga_licitacao s ON s.id = l.id_lic WHERE l.fase = 'proposta' ORDER BY l.id_lic, l.lote, l.ordem");
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) { yield $r; }
        $q->closeCursor();
    })();
    $lances = $comLances ? (function () use ($pdo) {
        $q = $pdo->query("SELECT id_lic, lote, raiz FROM siga_lance WHERE fase = 'lance' AND raiz IS NOT NULL");
        while ($r = $q->fetch(PDO::FETCH_NUM)) { yield $r; }
        $q->closeCursor();
    })() : [];
    return lp_carregar($props, $lances, $cortes);
}

function lp_contagens(array $d): array
{
    $c = ['linhas_proposta' => $d['linhas'], 'lotes_3mais' => count($d['lotes']), 'raizes' => $d['raizes'], 'lotes_metade1' => 0, 'lotes_metade2' => 0, 'lotes_tempo_antes_2019' => 0, 'lotes_tempo_depois' => 0, 'lotes_tempo_sem_data' => 0, 'lotes_etapa_lances_ativa' => count($d['ativo'])];
    foreach ($d['lotes'] as $l) { $c['lotes_metade' . $l['h']]++; $c[['lotes_tempo_sem_data', 'lotes_tempo_antes_2019', 'lotes_tempo_depois'][$l['ht']]]++; }
    return $c;
}

/** S2: dos lotes de empate da primária, a parte em que algum valor empatado é o 1º ou o 2º menor distinto. */
function lp_s2(array $d, array $empPrim): array
{
    $topo = lp_pares_por_lote($d, ['d' => 0.02, 'k' => 2, 'pos' => 'topo']);
    return ['lotes_com_empate' => count($empPrim), 'lotes_com_empate_no_topo' => count($topo), 'fracao' => $empPrim ? count($topo) / count($empPrim) : null,
        'pares_empatados' => array_sum(array_map('count', $empPrim)), 'pares_no_topo' => array_sum(array_map('count', $topo))];
}

/** S1: centavos. P1/F1 e F3 (só nulo U) com o evento de centavos, e a sobreposição com o empate isolado da primária. */
function lp_s1(array &$d, array $empPrim, int $nperm, int $nsim): array
{
    mt_srand(LP_SEMENTE + 100);
    $ev = lp_pares_por_lote($d, ['centavos' => true]);
    $o = ['lotes_com_evento' => count($ev)] + lp_teste_pares($d, $ev, 'h', $nperm, false);
    $o['f3'] = lp_f3($d, $ev, $nsim, ['U']);
    [, , , $C] = lp_conc(array_map(static fn($ps) => array_map(static fn($p) => lp_chave($p[0], $p[1]), $ps), $ev));
    $P = [];
    foreach ($empPrim as $ps) { foreach ($ps as [$a, $b]) { $P[lp_chave($a, $b)] = true; } }
    $dois = $comEmp = 0;
    foreach ($C as $k => $n) { if ($n >= 2) { $dois++; if (isset($P[$k])) { $comEmp++; } } }
    $o['sobreposicao'] = ['pares_2mais_mesma_terminacao' => lp_n($dois), 'destes_com_empate_isolado' => lp_n($comEmp)];
    return $o;
}

/** S3: supressão de lance, só nos lotes com etapa de lances ativa; parceiro = o de P1 da primária; também com o placebo F2. */
function lp_s3(array &$d, array $empPrim, int $nperm): array
{
    mt_srand(LP_SEMENTE + 101);
    $cont = lp_contagem_pares($d, $empPrim, 'h');
    $parc = lp_parceiros($d, $cont);
    $saida = static fn(int $li, int $a): ?int => isset($d['ativo'][$li]) ? (($d['lance'][$li][$a] ?? 0) < 2 ? 1 : 0) : null;
    [$est, $lotes2] = lp_estratos($d, 'h', $parc, $saida, 1);
    $pl = lp_placebos($d, $cont, $parc, 'h');
    [$est2, $lotes2b] = lp_estratos($d, 'h', $pl, $saida, 1);
    return ['empresas_focais' => lp_n(count($parc)), 'lotes_metade2_ativos' => $lotes2, 'p1' => lp_perm($est, 1, $nperm)[0],
        'f2' => lp_perm($est2, 1, $nperm)[0] + ['empresas' => lp_n(count($pl)), 'lotes_metade2_ativos' => $lotes2b]];
}

/** Executa uma parte e devolve o JSON parcial. */
function lp_parte(array &$d, string $parte, int $de = 0, int $ate = 19, int $permPrim = 2000, int $permOutras = 200): array
{
    $g = lp_grade();
    switch ($parte) {
        case 'primaria':
            return ['primaria' => lp_especificacao($d, LP_PRIMARIA, $permPrim)];
        case 'grade':
            $o = [];
            for ($i = max(0, $de); $i <= min(19, $ate); $i++) { if ($i !== LP_PRIMARIA) { $o[$i] = lp_especificacao($d, $i, $permOutras); } }
            return ['grade' => $o];
        case 'f3':
            mt_srand(LP_SEMENTE + 103);
            return ['f3' => lp_f3($d, lp_pares_por_lote($d, $g[LP_PRIMARIA]), 200)];
        case 's1':
            $emp = lp_pares_por_lote($d, $g[LP_PRIMARIA]);
            return ['s1' => lp_s1($d, $emp, $permPrim, 200), 's2' => lp_s2($d, $emp)];
        case 's3':
            return ['s3' => lp_s3($d, lp_pares_por_lote($d, $g[LP_PRIMARIA]), $permPrim)];
        case 's4':
            mt_srand(LP_SEMENTE + 102);
            return ['s4' => lp_teste_pares($d, lp_pares_por_lote($d, $g[LP_PRIMARIA]), 'ht', $permPrim)];
    }
    throw new InvalidArgumentException("parte desconhecida: $parte");
}

// ---------------------------------------------------------------------------------------------------------------------------------------------
// Segundo estágio (--punicao): o par em excesso antes do corte antecipa punição? Desenho: docs/fluxos/18-medicoes.md.
// Lógica pura (lotes sintéticos + universo + rótulos + faixas -> sinais e tabelas) separada do acesso ao banco (lp_punicao_banco).
// ---------------------------------------------------------------------------------------------------------------------------------------------

const LP_CORTES = ['2022-01-01', '2023-01-01', '2024-01-01'];
const LP_JANELA = 24;
const LP_ROTULOS = ['R1', 'R2', 'R5'];
const LP_FAIXAS_EMPATE = ['1', '2-4', '5-14', '15+'];

/** Faixa do número de lotes de empate da empresa (F1). */
function lp_faixa_empate(int $n): string
{
    return $n <= 1 ? '1' : ($n <= 4 ? '2-4' : ($n <= 14 ? '5-14' : '15+'));
}

/** Mediana (média dos dois do meio se o número é par); null se vazia. */
function lp_mediana(array $v): ?float
{
    if (!$v) { return null; }
    sort($v); $n = count($v);
    return $n % 2 ? (float)$v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2;
}

/** Efeito mínimo detectável de um RR: exp(2,8 x EP), EP = (ln sup - ln inf) / 3,92. Null sem IC. */
function lp_emd(array $ic): ?float
{
    [$lo, $hi] = $ic;
    return $lo === null || $hi === null || $lo <= 0 ? null : exp(2.8 * (log($hi) - log($lo)) / 3.92);
}

/** De lote => pares de empate: [chave do par => lotes distintos de empate, raiz => lotes distintos de empate]. */
function lp_empate_contagens(array $emp): array
{
    $cnt = $nEmp = [];
    foreach ($emp as $ps) {
        $ks = $rs = [];
        foreach ($ps as [$a, $b]) { $ks[lp_chave($a, $b)] = true; $rs[$a] = $rs[$b] = true; }
        foreach ($ks as $k => $_) { $cnt[$k] = ($cnt[$k] ?? 0) + 1; }
        foreach ($rs as $r => $_) { $nEmp[$r] = ($nEmp[$r] ?? 0) + 1; }
    }
    return [$cnt, $nEmp];
}

/**
 * chave do par => lotes em que os dois estão juntos (raízes distintas, não nulas), nos lotes que passam em $filtro; só os pares com 3 ou mais.
 * (L* nunca é menor que 3: cada par com 3 empates tem 3 lotes juntos. Ordenar uma lista de inteiros e contar as corridas gasta bem menos memória que um mapa de milhões de pares.)
 */
function lp_juntos_filtro(array $d, callable $filtro): array
{
    $ks = [];
    foreach ($d['lotes'] as $l) {
        if (!$filtro($l)) { continue; }
        $rs = [];
        for ($i = 1, $n = count($l['f']); $i < $n; $i += 3) { if ($l['f'][$i]) { $rs[$l['f'][$i]] = true; } }
        $rs = array_keys($rs); sort($rs);
        for ($a = 0, $m = count($rs); $a < $m; $a++) { for ($b = $a + 1; $b < $m; $b++) { $ks[] = lp_chave($rs[$a], $rs[$b]); } }
    }
    sort($ks);
    $c = []; $n = count($ks);
    for ($i = 0; $i < $n;) {
        $j = $i; while ($j + 1 < $n && $ks[$j + 1] === $ks[$i]) { $j++; }
        if ($j - $i >= 2) { $c[$ks[$i]] = $j - $i + 1; }
        $i = $j + 1;
    }
    return $c;
}

/**
 * Sinais de par de um corte, por raiz (inteiro de lp_carregar). $punidas: raiz int => true (sanção estadual ou federal até T).
 * Devolve ['sinais' => raiz => [nome => true], 'nEmp' => raiz => lotes de empate antes de T, 'L' => L* (float|null)].
 * Nomes: par_repetido (algum parceiro com >= 3 lotes de empate), par_repetido_2 (>= 2), par_placebo (F2), par_repetido_pos (F3: só lotes de T a $fim),
 * parceiro_punido (algum parceiro de par_repetido punido antes de T).
 */
function lp_sinais_par(array $d, string $corte, string $fim, array $punidas = []): array
{
    $esp = lp_grade()[LP_PRIMARIA];
    $antes = static fn(array $l): bool => $l['q'] !== '' && $l['q'] < $corte;
    $depois = static fn(array $l): bool => $l['q'] >= $corte && $l['q'] <= $fim;
    [$cnt, $nEmp] = lp_empate_contagens(lp_pares_por_lote($d, $esp, $antes));
    [$cntPos] = lp_empate_contagens(lp_pares_por_lote($d, $esp, $depois));
    $juntos = lp_juntos_filtro($d, $antes);
    $js = [];
    foreach ($cnt as $k => $n) { if ($n >= 3) { $js[] = $juntos[$k] ?? 0; } }
    $L = lp_mediana($js);   // ponytail: só os lotes juntos dos pares com 3+ empates; se não houver nenhum, F2 fica sem sinal
    $s = []; $viz = [];
    $marca = static function (int $k, string $nome) use (&$s): void { $s[$k >> 20][$nome] = true; $s[$k & 0xFFFFF][$nome] = true; };
    foreach ($cnt as $k => $n) {
        if ($n >= 2) { $marca($k, 'par_repetido_2'); }
        if ($n >= 3) { $marca($k, 'par_repetido'); $viz[$k >> 20][] = $k & 0xFFFFF; $viz[$k & 0xFFFFF][] = $k >> 20; }
    }
    foreach ($cntPos as $k => $n) { if ($n >= 3) { $marca($k, 'par_repetido_pos'); } }
    if ($L !== null) { foreach ($juntos as $k => $n) { if ($n >= $L && !isset($cnt[$k])) { $marca($k, 'par_placebo'); } } }
    foreach ($viz as $a => $bs) { foreach ($bs as $b) { if (isset($punidas[$b])) { $s[$a]['parceiro_punido'] = true; break; } } }
    return ['sinais' => $s, 'nEmp' => $nEmp, 'L' => $L];
}

/**
 * Um corte do segundo estágio, sem banco. $universo: raiz(texto) => true; $rotulos: R => raiz => 0/1; $faixaC: raiz => faixa de contratos;
 * $d vem de lp_carregar(..., cortes: [$corte]) (traz 'mapa' texto->int e 'cob'). Cobertas = raízes do universo com proposta antes de T.
 * Só agregados: tabelas por estrato (rt_estratificar) para cada modo: sinais (25 estratos), f1 (100), f3 (25). 'estratificado' tem o formato de rt_somar_estratos.
 */
function lp_punicao_corte(array $d, string $corte, string $fim, array $universo, array $rotulos, array $faixaC, array $punidas = []): array
{
    $s = lp_sinais_par($d, $corte, $fim, $punidas);
    $cobT = $d['cob'][$corte] ?? [];
    $fatSin = $fatF3 = $fatF1 = $vl = $v1 = [];
    foreach ($universo as $raiz => $_) {
        $i = $d['mapa'][(string)$raiz] ?? 0;
        if (!$i || empty($cobT[$i])) { continue; }
        $vl[$raiz] = $faixaC[$raiz] . '|' . rt_faixa_lotes($cobT[$i]);
        $fatSin[$raiz] = array_values(array_diff(array_keys($s['sinais'][$i] ?? []), ['par_repetido_pos']));
        $fatF3[$raiz] = isset($s['sinais'][$i]['par_repetido_pos']) ? ['par_repetido_pos'] : [];
        if (($s['nEmp'][$i] ?? 0) >= 1) { $v1[$raiz] = $vl[$raiz] . '|' . lp_faixa_empate($s['nEmp'][$i]); $fatF1[$raiz] = isset($s['sinais'][$i]['par_repetido']) ? ['par_repetido'] : []; }
    }
    $c25 = $c100 = [];
    foreach (RT_FAIXAS as $a) { foreach (RT_FAIXAS_LOTES as $b) { $c25[] = $a . '|' . $b; foreach (LP_FAIXAS_EMPATE as $e) { $c100[] = $a . '|' . $b . '|' . $e; } } }
    $out = ['corte' => $corte, 'fim' => $fim, 'cobertas' => count($vl), 'com_um_lote_de_empate' => count($v1), 'L_estrela' => $s['L'], 'com_sinal' => [], 'positivos' => [], 'estratificado' => []];
    foreach (['par_repetido', 'par_repetido_2', 'par_placebo', 'parceiro_punido'] as $n) { $out['com_sinal'][$n] = count(array_filter($fatSin, static fn($f) => in_array($n, $f, true))); }
    $out['com_sinal']['par_repetido_pos'] = count(array_filter($fatF3));
    foreach (LP_ROTULOS as $R) {
        $y = array_intersect_key($rotulos[$R], $vl);
        $out['positivos'][$R] = array_sum($y);
        $out['estratificado']['sinais'][$R] = rt_estratificar($fatSin, $y, $vl, $c25);
        $out['estratificado']['f3'][$R] = rt_estratificar($fatF3, $y, $vl, $c25);
        $out['estratificado']['f1'][$R] = rt_estratificar($fatF1, array_intersect_key($rotulos[$R], $v1), $v1, $c100);
    }
    return $out;
}

/** Estratos (formato de lp_perm, um desfecho) de um sinal, de todos os cortes: cada corte x faixa é um estrato. */
function lp_estratos_somados(array $cortes, string $modo, string $rot, string $sinal): array
{
    $est = [];
    foreach ($cortes as $c) {
        foreach ($c['estratificado'][$modo][$rot][$sinal]['faixas'] ?? [] as $t) {
            $tot = $t['com_pos'] + $t['sem_pos'];
            $est[] = ['N' => $t['com_n'] + $t['sem_n'], 'n1' => $t['com_n'], 'masks' => array_fill(0, $tot, 1), 'tot' => [$tot], 'a' => [$t['com_pos']]];
        }
    }
    return $est;
}

/** Empresas com o sinal e positivas entre elas ("<5" abaixo de 5), RR de MH, IC e efeito mínimo detectável. $entradas: lista de resultados de rt_estratificar do sinal. */
function lp_resumo(array $entradas, array $mh): array
{
    $n = $p = 0;
    foreach ($entradas as $e) { foreach ($e['faixas'] as $t) { $n += $t['com_n']; $p += $t['com_pos']; } }
    return ['empresas_com_sinal' => lp_n($n), 'positivas_entre_elas' => lp_n($p), 'rr' => $mh['rr'], 'ic95' => $mh['ic95'], 'emd' => lp_emd($mh['ic95'])];
}

/** A regra de decisão do desenho, só a leitura mecânica. $prim e $f2: resultados de lp_perm (rr, p). */
function lp_regra(array $prim, array $f2): array
{
    $c1 = $prim['rr'] !== null && $prim['rr'] > 1 && $prim['p'] < 0.05;
    $c2 = $f2['p'] === null && $f2['rr'] === null ? null : (($f2['p'] !== null && $f2['p'] >= 0.05) || ($f2['rr'] !== null && $prim['rr'] !== null && $f2['rr'] < $prim['rr'] / 2));
    $leitura = !$c1 ? 'evidencia_insuficiente' : ($c2 === null ? 'placebo_indeterminado' : ($c2 ? 'antecipa_punicao' : 'primaria_sem_separacao_do_placebo'));
    return ['condicao_1_rr_acima_de_1_e_p_abaixo_de_0_05' => $c1, 'condicao_2_placebo_p_0_05_ou_mais_ou_rr_menor_que_metade' => $c2, 'leitura' => $leitura,
        'emd_da_primaria' => $prim['ic95'] ? lp_emd($prim['ic95']) : null];
}

/** Junta os cortes (resultados de lp_punicao_corte): por corte e somado, RR de MH, permutações (primária, F1, F2, F3 em R1 somada) e a regra. Só agregados. */
function lp_punicao_publicar(array $cortes, int $nperm = 2000): array
{
    $soma = rt_somar_estratos($cortes);   // modo => R => sinal => mh (estratos = corte x faixa)
    $o = ['permutacoes' => $nperm, 'semente' => 'mt_srand(' . (LP_SEMENTE + 200) . ' + i) a cada sorteio i', 'cortes' => [], 'somado' => []];
    foreach ($cortes as $c) {
        $pc = ['corte' => $c['corte'], 'janela_fim' => $c['fim'], 'cobertas' => lp_n($c['cobertas']), 'com_um_lote_de_empate' => lp_n($c['com_um_lote_de_empate']), 'L_estrela' => $c['L_estrela'],
            'com_sinal' => array_map('lp_n', $c['com_sinal']), 'positivos_cobertas' => array_map('lp_n', $c['positivos']), 'resultado' => []];
        foreach ($c['estratificado'] as $modo => $porR) { foreach ($porR as $R => $porSinal) { foreach ($porSinal as $sinal => $e) { $pc['resultado'][$modo][$R][$sinal] = lp_resumo([$e], $e['mh']); } } }
        $o['cortes'][] = $pc;
    }
    foreach ($soma as $modo => $porR) {
        foreach ($porR as $R => $porSinal) {
            foreach ($porSinal as $sinal => $mh) {
                $o['somado'][$modo][$R][$sinal] = lp_resumo(array_filter(array_map(static fn($c) => $c['estratificado'][$modo][$R][$sinal] ?? null, $cortes)), $mh);
            }
        }
    }
    $perm = static fn(string $modo, string $sinal): array => lp_perm(lp_estratos_somados($cortes, $modo, 'R1', $sinal), 1, $nperm, LP_SEMENTE + 200)[0];
    $o['permutacao_R1_somada'] = ['primaria_par_repetido' => $perm('sinais', 'par_repetido'), 'f1_volume_de_empate' => $perm('f1', 'par_repetido'),
        'f2_par_placebo' => $perm('sinais', 'par_placebo'), 'f3_placebo_de_corte' => $perm('f3', 'par_repetido_pos')];
    foreach ($o['permutacao_R1_somada'] as $k => $r) { $o['permutacao_R1_somada'][$k]['emd'] = lp_emd($r['ic95']); }
    $o['regra_de_decisao'] = lp_regra($o['permutacao_R1_somada']['primaria_par_repetido'], $o['permutacao_R1_somada']['f2_par_placebo']);
    return rt_arredondar($o);
}

/** Um corte com dados do banco: universo e rótulos de rt_base, propostas antes de T, sanções (estadual e federal) até T dos parceiros. */
function lp_punicao_banco(string $corte): array
{
    $b = rt_base($corte, LP_JANELA);
    $universo = $b['universo']; $rotulos = array_intersect_key($b['rotulos'], array_flip(LP_ROTULOS)); $faixa = $b['faixa']; $fim = $b['fim'];
    unset($b);
    $d = lp_carregar_banco(false, [$corte]);
    $punidas = [];
    foreach (Banco::todos('SELECT DISTINCT LEFT(cnpj, 8) AS raiz FROM siga_sancao WHERE COALESCE(efetivacao, inicio) <= ?', [$corte]) as $x) { if (isset($d['mapa'][(string)$x['raiz']])) { $punidas[$d['mapa'][(string)$x['raiz']]] = true; } }
    foreach (Banco::todos("SELECT DISTINCT LEFT(cnpj, 8) AS raiz FROM sancao_federal WHERE tipo_pessoa = 'J' AND cnpj IS NOT NULL AND inicio <= ?", [$corte]) as $x) { if (isset($d['mapa'][(string)$x['raiz']])) { $punidas[$d['mapa'][(string)$x['raiz']]] = true; } }
    return lp_punicao_corte($d, $corte, $fim, $universo, $rotulos, $faixa, $punidas);
}

// ---------------------------------------------------------------------------------------------------------------------------------------------
// Desfecho contínuo (--desconto): o par repetido paga menos desconto? Desenho: docs/fluxos/18-medicoes.md,
// "Desfecho contínuo: o par repetido paga menos desconto? (desenho registrado em 11/12/2026, antes de rodar)". Lógica pura separada do banco.
// ---------------------------------------------------------------------------------------------------------------------------------------------

const LP_DESC_TESTES = ['primaria', 'F1', 'F2', 'S1', 'S2', 'E2'];   // a ordem dá o índice da semente: mt_srand(LP_SEMENTE + 300 + índice)
const LP_DESC_PLACEBO_MAX = 2000000;   // pares placebo guardados em memória; acima disso fica com os de mais lotes juntos e o JSON avisa

/** Faixa do número de lotes com proposta da licitação: 1; 2 a 5; 6 a 20; 21 ou mais (0..3). */
function lp_desc_faixa_lotes(int $n): int
{
    return $n <= 1 ? 0 : ($n <= 5 ? 1 : ($n <= 20 ? 2 : 3));
}

/** Faixa da mediana de participantes por lote: até 3; 4 a 5; 6 a 9; 10 ou mais (0..3). Mediana fracionária (3,5) cai na faixa de cima (4 a 5). */
function lp_desc_faixa_mediana(float $m): int
{
    return $m <= 3 ? 0 : ($m <= 5 ? 1 : ($m <= 9 ? 2 : 3));
}

/** Percentil de cada valor dentro da lista: posto médio (empates no posto médio) dividido por N, na ordem original. */
function lp_desc_percentis(array $r): array
{
    $n = count($r);
    $ord = array_keys($r);
    usort($ord, static fn($a, $b) => $r[$a] <=> $r[$b]);
    $p = [];
    for ($i = 0; $i < $n;) {
        $j = $i; while ($j + 1 < $n && $r[$ord[$j + 1]] == $r[$ord[$i]]) { $j++; }
        $posto = ($i + 1 + $j + 1) / 2;
        for ($k = $i; $k <= $j; $k++) { $p[$ord[$k]] = (float)($posto / $n); }
        $i = $j + 1;
    }
    ksort($p);
    return array_values($p);
}

/** $obs: lista de [chave do estrato, r, exposta (bool)]. Estratos ['p' => percentis, 'r' => r, 'e' => bool[]]; os sem exposta ou sem controle saem. */
function lp_desc_montar(array $obs): array
{
    $g = [];
    foreach ($obs as [$k, $r, $x]) { $g[$k]['r'][] = $r; $g[$k]['e'][] = (bool)$x; }
    $est = [];
    foreach ($g as $e) {
        $n1 = count(array_filter($e['e']));
        if ($n1 === 0 || $n1 === count($e['e'])) { continue; }
        $e['p'] = lp_desc_percentis($e['r']);
        $est[] = $e;
    }
    return $est;
}

/** Diferença média (expostas menos controles) do campo 'p' ou 'r', ponderada pelo número de expostas do estrato; null sem estrato. */
function lp_desc_dif(array $est, string $campo = 'p'): ?float
{
    $s = $w = 0.0;
    foreach ($est as $e) {
        $a = $b = $n1 = $n0 = 0;
        foreach ($e[$campo] as $i => $v) { if ($e['e'][$i]) { $a += $v; $n1++; } else { $b += $v; $n0++; } }
        $s += $n1 * ($a / $n1 - $b / $n0); $w += $n1;
    }
    return $w > 0 ? $s / $w : null;
}

/**
 * Permutação dentro do estrato (sorteia de novo quais são as expostas, mantendo o número). Semeia uma vez com $semente.
 * p unilateral = (1 + sorteios com diferença >= a observada) / (1 + nperm); detectável = 2,8 x desvio-padrão (amostral) da diferença nos sorteios.
 */
function lp_desc_perm(array $est, int $nperm, int $semente): array
{
    $obs = lp_desc_dif($est);
    if ($obs === null) { return ['dif' => null, 'p' => null, 'detectavel' => null]; }
    $E = []; $w = 0;
    foreach ($est as $e) {
        $n1 = count(array_filter($e['e']));
        $E[] = ['p' => $e['p'], 'n1' => $n1, 'N' => count($e['p']), 'T' => array_sum($e['p'])];
        $w += $n1;
    }
    mt_srand($semente);
    $maior = 0; $soma = $quad = 0.0;
    for ($it = 0; $it < $nperm; $it++) {
        $s = 0.0;
        foreach ($E as &$e) {
            $P = &$e['p']; $N = $e['N']; $n1 = $e['n1']; $x = 0.0;
            for ($k = 0; $k < $n1; $k++) { $j = mt_rand($k, $N - 1); $t = $P[$k]; $P[$k] = $P[$j]; $P[$j] = $t; $x += $P[$k]; }
            $s += $n1 * ($x / $n1 - ($e['T'] - $x) / ($N - $n1));
            unset($P);
        }
        unset($e);
        $s /= $w; $soma += $s; $quad += $s * $s;
        if ($s >= $obs - 1e-12) { $maior++; }
    }
    $sd = $nperm > 1 ? sqrt(max(0.0, ($quad - $soma * $soma / $nperm) / ($nperm - 1))) : null;
    return ['dif' => $obs, 'p' => (1 + $maior) / (1 + $nperm), 'detectavel' => $sd === null ? null : 2.8 * $sd];
}

/** Um teste: $obs como em lp_desc_montar. Agregados apenas; contagens de 1 a 4 saem "<5". */
function lp_desc_teste(array $obs, int $nperm, int $semente): array
{
    $est = lp_desc_montar($obs);
    $re = $rc = []; $n1 = $n0 = 0;
    foreach ($est as $e) { foreach ($e['r'] as $i => $r) { if ($e['e'][$i]) { $re[] = $r; $n1++; } else { $rc[] = $r; $n0++; } } }
    return ['n_expostas' => lp_n($n1), 'n_controles' => lp_n($n0), 'estratos_usados' => lp_n(count($est))]
        + lp_desc_perm($est, $nperm, $semente)
        + ['mediana_r_expostas' => lp_mediana($re), 'mediana_r_controles' => lp_mediana($rc), 'dif_r_ponderada' => lp_desc_dif($est, 'r')];
}

/**
 * Exposições por licitação (id local de lp_carregar). E1: licitação da metade 2 com lote de empate isolado (primária) de um par repetido
 * (2 ou mais lotes DISTINTOS de empate isolado na metade 1). E2: qualquer licitação com lote de empate isolado. F1: licitação da metade 2 em que
 * aparecem as duas raízes de um par que esteve junto em 5 ou mais lotes da metade 1 sem nenhum empate isolado entre si na metade 1.
 */
function lp_desc_exposicoes(array $d): array
{
    $emp = lp_pares_por_lote($d, lp_grade()[LP_PRIMARIA]);
    $emp1 = array_filter($emp, static fn($li) => $d['lotes'][$li]['h'] === 1, ARRAY_FILTER_USE_KEY);
    [$cnt1] = lp_empate_contagens($emp1);
    $rep = [];
    foreach ($cnt1 as $k => $n) { if ($n >= 2) { $rep[$k] = true; } }
    $E1 = $E2 = $F1 = [];
    foreach ($emp as $li => $ps) {
        $lic = $d['lotes'][$li]['lic'];
        $E2[$lic] = true;
        if ($d['lotes'][$li]['h'] !== 2) { continue; }
        foreach ($ps as [$a, $b]) { if (isset($rep[lp_chave($a, $b)])) { $E1[$lic] = true; break; } }
    }
    $pl = [];
    foreach (lp_juntos_filtro($d, static fn($l) => $l['h'] === 1) as $k => $n) { if ($n >= 5 && !isset($cnt1[$k])) { $pl[$k] = $n; } }
    $cortado = count($pl) > LP_DESC_PLACEBO_MAX;
    if ($cortado) { arsort($pl); $pl = array_slice($pl, 0, LP_DESC_PLACEBO_MAX, true); }
    foreach ($d['lotes'] as $l) {
        if ($l['h'] !== 2 || isset($F1[$l['lic']])) { continue; }
        $rs = [];
        for ($i = 1, $n = count($l['f']); $i < $n; $i += 3) { if ($l['f'][$i]) { $rs[$l['f'][$i]] = true; } }
        $rs = array_keys($rs); sort($rs);
        for ($a = 0, $m = count($rs); $a < $m; $a++) { for ($b = $a + 1; $b < $m; $b++) { if (isset($pl[lp_chave($rs[$a], $rs[$b])])) { $F1[$l['lic']] = true; continue 3; } } }
    }
    return ['E1' => $E1, 'E2' => $E2, 'F1' => $F1, 'pares_repetidos' => count($rep), 'pares_placebo' => count($pl), 'placebo_cortado' => $cortado];
}

/** Pregão da Lei 8.666 (leitura: modalidade com "preg" que não cita a Lei 14.133). */
function lp_desc_pregao_8666(?string $mod): bool
{
    $m = mb_strtolower((string)$mod);
    return str_contains($m, 'preg') && !str_contains($m, '14.133') && !str_contains($m, '14133');
}

/**
 * Registros da licitação para o teste. $lics: linhas de siga_licitacao já filtradas (Homologado, Menor Preço) com id, srp, valor_estimado, valor_homologado,
 * abertura, publicacao, modalidade. $d de lp_carregar (traz licmapa e nl). Fora: sem proposta em siga_lance, estimado ou homologado <= 0, r acima de 1,5.
 */
function lp_desc_universo(array $d, array $lics, array $ex): array
{
    $u = [];
    foreach ($lics as $x) {
        $li = $d['licmapa'][(string)$x['id']] ?? null;
        $est = (float)$x['valor_estimado']; $hom = (float)$x['valor_homologado'];
        if ($li === null || $est <= 0 || $hom <= 0) { continue; }
        $r = $hom / $est;
        if ($r > 1.5) { continue; }
        $q = (string)($x['abertura'] ?: ($x['publicacao'] ?? ''));
        $nl = $d['nl'][$li];
        $u[] = ['h' => crc32((string)$x['id']) % 2 === 1 ? 1 : 2, 'srp' => (string)$x['srp'], 'r' => $r, 'mod' => (string)$x['modalidade'],
            'e' => ($q === '' ? 'sd' : substr($q, 0, 4)) . '|' . lp_desc_faixa_lotes(count($nl)) . '|' . lp_desc_faixa_mediana((float)lp_mediana($nl)),
            'E1' => isset($ex['E1'][$li]), 'E2' => isset($ex['E2'][$li]), 'F1' => isset($ex['F1'][$li])];
    }
    return $u;
}

/** A regra de decisão do desenho, só a leitura mecânica. $prim e $f1: saídas de lp_desc_teste (dif, p). */
function lp_desc_regra(array $prim, array $f1): array
{
    if ($prim['p'] === null) { return ['leitura' => 'sem_dados', 'detectavel_da_primaria' => null]; }
    $sig = $prim['p'] < 0.05;
    $f1p = $f1['p'] ?? null; $f1d = $f1['dif'] ?? null;
    $preco = $sig && $prim['dif'] >= 0.05 && ($f1p === null || $f1p >= 0.05 || $f1d < $prim['dif'] / 2);
    $exposicao = $sig && $f1p !== null && $f1p < 0.05 && $f1d >= $prim['dif'];
    return ['leitura' => $preco ? 'sinal_de_preco' : ($exposicao ? 'exposicao_nao_par' : (!$sig ? 'sem_efeito_detectavel' : 'inconclusivo')),
        'detectavel_da_primaria' => $prim['detectavel']];
}

/** Tudo sem banco: $d (lp_carregar) e $lics -> JSON de agregados. */
function lp_desc_medir(array $d, array $lics, int $nperm = 2000): array
{
    $ex = lp_desc_exposicoes($d);
    $u = lp_desc_universo($d, $lics, $ex);
    $obs = static function (callable $filtro, string $exp) use ($u): array {
        $o = [];
        foreach ($u as $x) { if ($filtro($x)) { $o[] = [$x['e'], $x['r'], $x[$exp]]; } }
        return $o;
    };
    $n2 = static fn(callable $f): int => count(array_filter($u, $f));
    $m2N = static fn($x) => $x['h'] === 2 && $x['srp'] === 'N';
    $def = [
        'primaria' => [$m2N, 'E1'],
        'F1' => [$m2N, 'F1'],
        'F2' => [static fn($x) => $x['h'] === 2 && $x['srp'] === 'S', 'E1'],
        'S1' => [static fn($x) => $m2N($x) && $x['r'] !== 1.0, 'E1'],
        'S2' => [static fn($x) => $m2N($x) && lp_desc_pregao_8666($x['mod']), 'E1'],
        'E2' => [static fn($x) => $x['srp'] === 'N', 'E2'],
    ];
    $t = [];
    foreach (LP_DESC_TESTES as $i => $nome) { $t[$nome] = lp_desc_teste($obs($def[$nome][0], $def[$nome][1]), $nperm, LP_SEMENTE + 300 + $i); }
    $mods = [];
    foreach ($u as $x) { if ($x['h'] === 2 && $x['srp'] === 'N' && lp_desc_pregao_8666($x['mod'])) { $mods[$x['mod']] = ($mods[$x['mod']] ?? 0) + 1; } }
    return rt_arredondar(['permutacoes' => $nperm, 'semente' => 'mt_srand(' . LP_SEMENTE . ' + 300 + índice do teste), uma vez por teste; ordem: ' . implode(', ', LP_DESC_TESTES),
        'contagens' => ['licitacoes_universo' => lp_n(count($u)), 'metade1' => lp_n($n2(static fn($x) => $x['h'] === 1)), 'metade2' => lp_n($n2(static fn($x) => $x['h'] === 2)),
            'metade2_srp_N' => lp_n($n2($m2N)), 'metade2_srp_S' => lp_n($n2(static fn($x) => $x['h'] === 2 && $x['srp'] === 'S')),
            'expostas_E1_metade2_srp_N' => lp_n($n2(static fn($x) => $m2N($x) && $x['E1'])), 'expostas_E1_metade2_srp_S' => lp_n($n2(static fn($x) => $x['h'] === 2 && $x['srp'] === 'S' && $x['E1'])),
            'expostas_F1_metade2_srp_N' => lp_n($n2(static fn($x) => $m2N($x) && $x['F1'])), 'expostas_E2_srp_N' => lp_n($n2(static fn($x) => $x['srp'] === 'N' && $x['E2'])),
            'pares_repetidos' => lp_n($ex['pares_repetidos']), 'pares_placebo' => lp_n($ex['pares_placebo']), 'placebo_cortado_por_memoria' => $ex['placebo_cortado'],
            'modalidades_casadas_em_S2' => array_map('lp_n', $mods)],
        'testes' => $t, 'regra_de_decisao' => lp_desc_regra($t['primaria'], $t['F1'])]);
}

/** Licitações do banco que entram no universo (Homologado, Menor Preço; a comparação segue a collation do banco). */
function lp_desc_banco(): array
{
    $d = lp_carregar_banco(false);
    $lics = Banco::todos("SELECT id, srp, valor_estimado, valor_homologado, abertura, publicacao, modalidade FROM siga_licitacao WHERE status = 'Homologado' AND criterio = 'Menor Preço' AND valor_estimado > 0 AND valor_homologado > 0");
    return [$d, $lics];
}

// ---------------------------------------------------------------------------------------------------------------------------------------------
// Desfecho contínuo (--orgaos): o par repetido concentra vitórias por órgão? Desenho: docs/fluxos/18-medicoes.md,
// "Desfecho contínuo: o par repetido concentra vitórias por órgão? (desenho registrado em 11/12/2026, antes de rodar)". Reaproveita o motor do --desconto.
// ---------------------------------------------------------------------------------------------------------------------------------------------

const LP_ORG_TESTES = ['primaria', 'F1', 'F2', 'S1', 'S2', 'S3'];   // a ordem dá o índice da semente: mt_srand(LP_SEMENTE + 400 + índice)

/** HHI de uma lista de contagens por órgão: soma dos quadrados das partes (1/n a 1); 0 se vazia. */
function lp_org_hhi(array $contagens): float
{
    $t = array_sum($contagens);
    if ($t <= 0) { return 0.0; }
    $s = 0.0;
    foreach ($contagens as $n) { $s += ($n / $t) ** 2; }
    return $s;
}

/** Faixa de vitórias na metade 2: 3-4, 5-9, 10-29, 30+ (0..3). */
function lp_org_faixa_vitorias(int $n): int
{
    return $n <= 4 ? 0 : ($n <= 9 ? 1 : ($n <= 29 ? 2 : 3));
}

/** Faixa de órgãos de participação: 2, 3-4, 5-9, 10+ (0..3). */
function lp_org_faixa_orgaos(int $n): int
{
    return $n <= 2 ? 0 : ($n <= 4 ? 1 : ($n <= 9 ? 2 : 3));
}

/**
 * Participações e vitórias por órgão de cada empresa, só com licitações da $metade (crc32 do id, como o campo 'h' de lp_carregar). $linhas: iterável de
 * [id_licitacao, raiz (texto), vencedor (0|1), unidade]. Cada licitação conta uma vez por empresa (vários itens, várias linhas); vencer = vencedor em algum item.
 * Unidade nula ou vazia: a licitação sai. Universo: participou em 2 ou mais órgãos e venceu 3 ou mais licitações.
 * Devolve ['u' => raiz => ['D','HP','topo','nv','no'], 'lics' => [1 => n, 2 => n]] (licitações distintas por metade, com unidade).
 */
function lp_org_empresas(iterable $linhas, int $metade = 2): array
{
    $a = []; $lh = [];
    foreach ($linhas as [$lic, $raiz, $venc, $un]) {
        $un = trim((string)$un);
        if ($un === '') { continue; }
        $h = crc32((string)$lic) % 2 === 1 ? 1 : 2;
        $lh[$lic] = $h;
        if ($h !== $metade) { continue; }
        $r = (string)$raiz;
        $a[$r][$lic] = [$un, ($a[$r][$lic][1] ?? false) || (int)$venc === 1];
    }
    $u = [];
    foreach ($a as $r => $ls) {
        $p = $v = [];
        foreach ($ls as [$un, $w]) { $p[$un] = ($p[$un] ?? 0) + 1; if ($w) { $v[$un] = ($v[$un] ?? 0) + 1; } }
        $nv = array_sum($v);
        if (count($p) < 2 || $nv < 3) { continue; }
        $hp = lp_org_hhi($p);
        $u[(string)$r] = ['D' => lp_org_hhi($v) - $hp, 'HP' => $hp, 'topo' => (float)(max($v) / $nv), 'nv' => $nv, 'no' => count($p)];
    }
    $c = [1 => 0, 2 => 0];
    foreach ($lh as $h) { $c[$h]++; }
    return ['u' => $u, 'lics' => $c];
}

/**
 * Empresas (raiz int de lp_carregar) expostas, escolhidas só com as propostas da metade 1. E[L]: membro de par com L ou mais lotes de empate isolado (primária);
 * L = 2 é a exposição primária, L = 3 a S1. F1: membro de par com 5 ou mais lotes juntos sem nenhum empate isolado entre si, e que NÃO está em E[2].
 */
function lp_org_expostas(array $d): array
{
    $emp = lp_pares_por_lote($d, lp_grade()[LP_PRIMARIA], static fn($l) => $l['h'] === 1);
    [$cnt1] = lp_empate_contagens($emp);
    $E = [2 => [], 3 => []]; $nrep = [2 => 0, 3 => 0];
    foreach ($cnt1 as $k => $n) { foreach ([2, 3] as $L) { if ($n >= $L) { $E[$L][$k >> 20] = true; $E[$L][$k & 0xFFFFF] = true; $nrep[$L]++; } } }
    $pl = [];
    foreach (lp_juntos_filtro($d, static fn($l) => $l['h'] === 1) as $k => $n) { if ($n >= 5 && !isset($cnt1[$k])) { $pl[$k] = $n; } }
    $cortado = count($pl) > LP_DESC_PLACEBO_MAX;
    if ($cortado) { arsort($pl); $pl = array_slice($pl, 0, LP_DESC_PLACEBO_MAX, true); }
    $F1 = [];
    foreach ($pl as $k => $_) { foreach ([$k >> 20, $k & 0xFFFFF] as $r) { if (!isset($E[2][$r])) { $F1[$r] = true; } } }
    return ['E1' => $E[2], 'E1_3' => $E[3], 'F1' => $F1, 'pares_repetidos' => $nrep[2], 'pares_repetidos_3' => $nrep[3], 'pares_placebo' => count($pl), 'placebo_cortado' => $cortado];
}

/** Um teste: $obs = lista de [estrato, desfecho, exposta]. Agregados apenas; contagens de 1 a 4 saem "<5". */
function lp_org_teste(array $obs, int $nperm, int $semente): array
{
    $est = lp_desc_montar($obs);
    $re = $rc = []; $n1 = $n0 = 0;
    foreach ($est as $e) { foreach ($e['r'] as $i => $v) { if ($e['e'][$i]) { $re[] = $v; $n1++; } else { $rc[] = $v; $n0++; } } }
    $p = lp_desc_perm($est, $nperm, $semente);
    return ['n_expostas' => lp_n($n1), 'n_controles' => lp_n($n0), 'estratos_usados' => lp_n(count($est)), 'dif' => $p['dif'], 'p' => $p['p'], 'detectavel' => $p['detectavel'],
        'mediana_expostas' => lp_mediana($re), 'mediana_controles' => lp_mediana($rc)];
}

/** A regra de decisão do desenho (a mesma lógica do desconto), com o rótulo de divisão de mercado. */
function lp_org_regra(array $prim, array $f1): array
{
    $r = lp_desc_regra($prim, $f1);
    if ($r['leitura'] === 'sinal_de_preco') { $r['leitura'] = 'sinal_de_divisao_de_mercado'; }
    return $r;
}

/** Tudo sem banco: $d (lp_carregar) e $linhas de participante -> JSON de agregados. */
function lp_org_medir(array $d, iterable $linhas, int $nperm = 2000): array
{
    $ex = lp_org_expostas($d);
    $pe = lp_org_empresas($linhas);
    $u = [];
    foreach ($pe['u'] as $raiz => $x) {
        $i = $d['mapa'][(string)$raiz] ?? 0;   // empresa sem proposta em siga_lance nunca é exposta: fica entre os controles
        $u[] = $x + ['e' => lp_org_faixa_vitorias($x['nv']) . '|' . lp_org_faixa_orgaos($x['no']),
            'E1' => $i > 0 && isset($ex['E1'][$i]), 'E1_3' => $i > 0 && isset($ex['E1_3'][$i]), 'F1' => $i > 0 && isset($ex['F1'][$i])];
    }
    $def = [   // nome => [filtro, exposição, desfecho]
        'primaria' => [static fn($x) => true, 'E1', 'D'],
        'F1' => [static fn($x) => true, 'F1', 'D'],
        'F2' => [static fn($x) => true, 'E1', 'HP'],
        'S1' => [static fn($x) => true, 'E1_3', 'D'],
        'S2' => [static fn($x) => true, 'E1', 'topo'],
        'S3' => [static fn($x) => $x['nv'] >= 5, 'E1', 'D'],
    ];
    $t = [];
    foreach (LP_ORG_TESTES as $i => $nome) {
        [$f, $exp, $des] = $def[$nome];
        $obs = [];
        foreach ($u as $x) { if ($f($x)) { $obs[] = [$x['e'], $x[$des], $x[$exp]]; } }
        $t[$nome] = lp_org_teste($obs, $nperm, LP_SEMENTE + 400 + $i);
    }
    $c = static fn(string $k): int => count(array_filter($u, static fn($x) => $x[$k]));
    return rt_arredondar(['permutacoes' => $nperm, 'semente' => 'mt_srand(' . LP_SEMENTE . ' + 400 + índice do teste), uma vez por teste; ordem: ' . implode(', ', LP_ORG_TESTES),
        'contagens' => ['licitacoes_participante_metade1' => lp_n($pe['lics'][1]), 'licitacoes_participante_metade2' => lp_n($pe['lics'][2]), 'empresas_no_universo' => lp_n(count($u)),
            'expostas_E1' => lp_n($c('E1')), 'expostas_F1' => lp_n($c('F1')), 'expostas_S1_limiar3' => lp_n($c('E1_3')), 'empresas_S3_5mais_vitorias' => lp_n(count(array_filter($u, static fn($x) => $x['nv'] >= 5))),
            'pares_repetidos' => lp_n($ex['pares_repetidos']), 'pares_repetidos_limiar3' => lp_n($ex['pares_repetidos_3']), 'pares_placebo' => lp_n($ex['pares_placebo']), 'placebo_cortado_por_memoria' => $ex['placebo_cortado']],
        'testes' => $t, 'regra_de_decisao' => lp_org_regra($t['primaria'], $t['F1'])]);
}

/** Propostas (metade 1, via lp_carregar_banco) e, em fluxo, as linhas de participante com a unidade da licitação. */
function lp_org_banco(): array
{
    $d = lp_carregar_banco(false);
    $pdo = Banco::pdo();
    $linhas = (function () use ($pdo) {
        $q = $pdo->query('SELECT p.id_licitacao, p.raiz, p.vencedor, s.unidade FROM siga_participante p JOIN siga_licitacao s ON s.id = p.id_licitacao');
        while ($r = $q->fetch(PDO::FETCH_NUM)) { yield $r; }
        $q->closeCursor();
    })();
    return [$d, $linhas];
}

// ---------------------------------------------------------------------------------------------------------------------------------------------
// Rodízio dentro do órgão (--rodizio): o par repetido se reveza nas vitórias? Desenho: docs/fluxos/18-medicoes.md,
// "Rodízio dentro do órgão: o par repetido se reveza nas vitórias? (desenho registrado em 11/12/2026, antes de rodar)". Lógica pura separada do banco.
// ---------------------------------------------------------------------------------------------------------------------------------------------

const LP_ROD_TESTES = ['primaria', 'F1', 'equilibrio', 'reparticao', 'cobertura'];   // a ordem dá o índice da semente: mt_srand(LP_SEMENTE + 500 + índice)
const LP_ROD_MIN_SEQ = 30;          // abaixo disso (sequências válidas de pares repetidos) o resultado sai só como descrição
const LP_ROD_F2_AMOSTRA = 50;       // F2: só pares comuns com crc32(chave do par) % 50 === 0 (amostra determinística, para caber em 512 MB)
const LP_ROD_F2_MAX = 1500000;      // teto de pares comuns guardados; acima disso o JSON avisa

/** z de corridas (Wald-Wolfowitz) de uma sequência de marcas 1 (A) e 2 (B), na ordem dada. Null se n < 4, falta A ou B, ou a variância é zero. */
function lp_rod_z(array $marcas): ?float
{
    $n = count($marcas);
    if ($n < 4) { return null; }
    $nA = 0; $r = 1; $ant = null;
    foreach ($marcas as $m) { if ($m === 1) { $nA++; } if ($ant !== null && $m !== $ant) { $r++; } $ant = $m; }
    $nB = $n - $nA;
    if ($nA < 1 || $nB < 1) { return null; }
    $e = 1 + 2 * $nA * $nB / $n;
    $v = 2 * $nA * $nB * (2 * $nA * $nB - $n) / ($n * $n * ($n - 1));
    return $v > 1e-12 ? ($r - $e) / sqrt($v) : null;
}

/** Marcas de uma sequência. $ents: inteiros licitação*4+marca. Ordem por data de abertura (ou, com $crc, por crc32 do id), desempate pelo id. */
function lp_rod_marcas(array $ents, array $q, bool $crc = false): array
{
    $ch = [];
    foreach ($ents as $e) { $lic = $e >> 2; $ch[] = [$crc ? crc32((string)$lic) : (string)($q[$lic] ?? ''), $lic, $e & 3]; }
    usort($ch, static fn($a, $b) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
    return array_column($ch, 2);
}

/** Faixa de itens disputados pelos dois: 2; 3-5; 6+ (0..2). */
function lp_rod_faixa_itens(int $n): int
{
    return $n <= 2 ? 0 : ($n <= 5 ? 1 : 2);
}

/** Faixa de participantes do item: 2; 3; 4-5; 6-9; 10+ (0..4). */
function lp_rod_faixa_part(int $n): int
{
    return $n <= 2 ? 0 : ($n === 3 ? 1 : ($n <= 5 ? 2 : ($n <= 9 ? 3 : 4)));
}

/** Estatística: média ponderada, por célula, de (média do grupo 1 - média do grupo 0); peso = N do grupo 1 na célula; só células com os dois grupos. */
function lp_rod_stat(array $N1, array $S1, array $N0, array $S0): ?float
{
    $w = 0; $s = 0.0;
    foreach ($N1 as $c => $n1) { $n0 = $N0[$c]; if ($n1 > 0 && $n0 > 0) { $s += $n1 * ($S1[$c] / $n1 - $S0[$c] / $n0); $w += $n1; } }
    return $w > 0 ? $s / $w : null;
}

/**
 * Permutação no nível do par. $pares: lista de ['r' => repetido?, 'c' => [célula => [n, soma]]]. Sorteia de novo quais pares são repetidos (mesmo número),
 * todas as células do par mudam juntas. p unilateral (1 + #>= obs) / (1 + nperm); detectável = 2,8 x DP amostral dos sorteios. $guardar devolve os sorteios (prova).
 */
function lp_rod_perm(array $pares, int $nc, int $nperm, int $semente, bool $guardar = false): array
{
    $P = count($pares); $nrep = 0; $N = $S = $N1 = $S1 = [];
    for ($c = 0; $c < $nc; $c++) { $N[$c] = $S[$c] = $N1[$c] = $S1[$c] = 0; }
    $pn = $ps = [];
    foreach ($pares as $i => $p) {
        for ($c = 0; $c < $nc; $c++) {
            $n = $p['c'][$c][0] ?? 0; $s = $p['c'][$c][1] ?? 0; $pn[$i][$c] = $n; $ps[$i][$c] = $s; $N[$c] += $n; $S[$c] += $s;
            if ($p['r']) { $N1[$c] += $n; $S1[$c] += $s; }
        }
        if ($p['r']) { $nrep++; }
    }
    $z = ['dif' => null, 'p' => null, 'detectavel' => null];
    $obs = $nrep > 0 && $nrep < $P ? lp_rod_stat($N1, $S1, array_map(fn($a, $b) => $a - $b, $N, $N1), array_map(fn($a, $b) => $a - $b, $S, $S1)) : null;
    if ($obs === null) { return $z + ($guardar ? ['sorteios' => []] : []); }
    $idx = range(0, $P - 1); $maior = 0; $soma = $quad = 0.0; $g = [];
    mt_srand($semente);
    for ($it = 0; $it < $nperm; $it++) {
        for ($k = 0; $k < $nrep; $k++) { $j = mt_rand($k, $P - 1); $t = $idx[$k]; $idx[$k] = $idx[$j]; $idx[$j] = $t; }
        $a = $b = [];
        for ($c = 0; $c < $nc; $c++) { $a[$c] = $b[$c] = 0; }
        for ($k = 0; $k < $nrep; $k++) { for ($c = 0; $c < $nc; $c++) { $a[$c] += $pn[$idx[$k]][$c]; $b[$c] += $ps[$idx[$k]][$c]; } }
        $s = lp_rod_stat($a, $b, array_map(fn($x, $y) => $x - $y, $N, $a), array_map(fn($x, $y) => $x - $y, $S, $b)) ?? 0.0;   // sorteio sem célula com os dois grupos: 0
        $soma += $s; $quad += $s * $s;
        if ($s >= $obs - 1e-12) { $maior++; }
        if ($guardar) { $g[] = $s; }
    }
    $sd = $nperm > 1 ? sqrt(max(0.0, ($quad - $soma * $soma / $nperm) / ($nperm - 1))) : null;
    return ['dif' => $obs, 'p' => (1 + $maior) / (1 + $nperm), 'detectavel' => $sd === null ? null : 2.8 * $sd] + ($guardar ? ['sorteios' => $g] : []);
}

/** Um teste: pares (como em lp_rod_perm) -> agregados; contagens de 1 a 4 saem "<5". */
function lp_rod_teste(array $pares, int $nc, int $nperm, int $semente): array
{
    $np = [0 => 0, 1 => 0]; $no = [0 => 0, 1 => 0]; $so = [0 => 0, 1 => 0];
    foreach ($pares as $p) { $g = $p['r'] ? 1 : 0; $np[$g]++; foreach ($p['c'] as [$n, $s]) { $no[$g] += $n; $so[$g] += $s; } }
    return ['n_pares_repetidos' => lp_n($np[1]), 'n_pares_placebo' => lp_n($np[0]), 'n_obs_repetidos' => lp_n($no[1]), 'n_obs_placebo' => lp_n($no[0]),
        'media_repetidos' => $no[1] ? $so[1] / $no[1] : null, 'media_placebo' => $no[0] ? $so[0] / $no[0] : null] + lp_rod_perm($pares, $nc, $nperm, $semente);
}

/** A regra de decisão do desenho, só a leitura mecânica. $nseq: sequências válidas de pares repetidos (número exato). */
function lp_rod_regra(array $prim, array $f1, int $nseq): array
{
    if ($nseq < LP_ROD_MIN_SEQ) { return ['leitura' => 'so_descricao', 'detectavel_da_primaria' => $prim['detectavel']]; }
    if ($prim['p'] === null) { return ['leitura' => 'sem_dados', 'detectavel_da_primaria' => null]; }
    $f1d = $f1['dif'] ?? 0.0;
    $sinal = $prim['p'] < 0.05 && $prim['dif'] >= 0.3 && $f1d < $prim['dif'] / 2;
    return ['leitura' => $sinal ? 'sinal_de_rodizio' : ($prim['p'] >= 0.05 ? 'sem_efeito_detectavel' : 'inconclusivo'), 'detectavel_da_primaria' => $prim['detectavel']];
}

/**
 * Pares repetidos e placebo, só com as propostas da metade 1 (como lp_org_expostas, mas o que interessa são os pares).
 * Devolve ['tipo' => chave do par => 1 repetido | 2 placebo, 'mapa' => raiz texto => int, ...]. Repetido e placebo nunca se sobrepõem (placebo exclui qualquer empate isolado).
 */
function lp_rod_pares(array $d): array
{
    $emp = lp_pares_por_lote($d, lp_grade()[LP_PRIMARIA], static fn($l) => $l['h'] === 1);
    [$cnt1] = lp_empate_contagens($emp);
    $rep = [];
    foreach ($cnt1 as $k => $n) { if ($n >= 2) { $rep[$k] = true; } }
    $pl = [];
    foreach (lp_juntos_filtro($d, static fn($l) => $l['h'] === 1) as $k => $n) { if ($n >= 5 && !isset($cnt1[$k])) { $pl[$k] = $n; } }
    $cortado = count($pl) > LP_DESC_PLACEBO_MAX;
    if ($cortado) { arsort($pl); $pl = array_slice($pl, 0, LP_DESC_PLACEBO_MAX, true); }
    $sobrepostos = count(array_intersect_key($rep, $pl));
    $tipo = [];
    foreach ($pl as $k => $_) { $tipo[$k] = 2; }
    foreach ($rep as $k => $_) { $tipo[$k] = 1; }
    return ['tipo' => $tipo, 'mapa' => $d['mapa'], 'n_repetidos' => count($rep), 'n_placebo' => count($pl), 'sobrepostos' => $sobrepostos, 'placebo_cortado' => $cortado];
}

/** Processa uma licitação da metade 2: $itens = item => [raiz int => venceu]. Acumula, por par de interesse, sequência, repartição e cobertura. */
function lp_rod_licitacao(array &$S, int $lic, string $un, string $q, array $itens): void
{
    $porR = [];
    foreach ($itens as $it => $rs) { foreach ($rs as $rid => $v) { $porR[$rid][$it] = $v; } }
    $ids = array_keys($porR); sort($ids); $m = count($ids);
    $uid = $S['un'][$un] ??= count($S['un']);
    for ($a = 0; $a < $m - 1; $a++) {
        for ($b = $a + 1; $b < $m; $b++) {
            $k = lp_chave($ids[$a], $ids[$b]);
            $t = $S['tipo'][$k] ?? 0;
            if (!$t) {
                if ($S['sem_f2'] || crc32((string)$k) % LP_ROD_F2_AMOSTRA !== 0) { continue; }
                if (!isset($S['pares'][$k]) && $S['ncom'] >= LP_ROD_F2_MAX) { $S['cheio'] = true; continue; }
                $t = 3;
            }
            if (!isset($S['pares'][$k])) { $S['pares'][$k] = ['t' => $t, 'u' => [], 'd' => [], 'rep' => [], 'cob' => []]; if ($t === 3) { $S['ncom']++; } }
            $P = &$S['pares'][$k];
            $ia = $porR[$ids[$a]]; $ib = $porR[$ids[$b]];
            $menor = count($ia) <= count($ib) ? $ia : $ib;
            $nj = 0; $vA = $vB = 0;
            foreach ($menor as $it => $_) {
                if (!isset($ia[$it], $ib[$it])) { continue; }
                $nj++; if ($ia[$it]) { $vA++; } if ($ib[$it]) { $vB++; }
                if ($t !== 3) {
                    $c = lp_rod_faixa_part(count($itens[$it]));
                    $P['cob'][$c][0] = ($P['cob'][$c][0] ?? 0) + 1;
                    $P['cob'][$c][1] = ($P['cob'][$c][1] ?? 0) + ($ia[$it] || $ib[$it] ? 1 : 0);
                }
            }
            if ($t === 3) { $P['d'][$uid] = ($P['d'][$uid] ?? 0) + 1; }
            elseif ($nj >= 2) {
                $c = lp_rod_faixa_itens($nj);
                $P['rep'][$c][0] = ($P['rep'][$c][0] ?? 0) + 1;
                $P['rep'][$c][1] = ($P['rep'][$c][1] ?? 0) + ($vA >= 1 && $vB >= 1 ? 1 : 0);
            }
            if ($vA + $vB >= 1 && $vA !== $vB) { $P['u'][$uid][] = $lic * 4 + ($vA > $vB ? 1 : 2); $S['q'][$lic] = $q; }
            unset($P);
        }
    }
}

/**
 * Lê as linhas de participante [id_licitacao, id_item, raiz, vencedor, unidade, abertura] AGRUPADAS por licitação (o SQL ordena) e acumula só a metade 2.
 * Unidade nula, vazia ou só espaços: a licitação sai. Raiz sem proposta em siga_lance ganha id local depois dos da carga (serve só aos pares comuns de F2).
 */
function lp_rod_coletar(array $ex, iterable $linhas, bool $forca = false): array
{
    $S = ['tipo' => $ex['tipo'], 'pares' => [], 'un' => [], 'q' => [], 'ncom' => 0, 'cheio' => false, 'nlic' => 0, 'sem_f2' => $forca, 'forca' => []];
    $mapa = $ex['mapa']; $prox = count($mapa) + 1;
    $cur = null; $itens = []; $un = ''; $q = '';
    $cur1 = null; $v1 = [];   // só com $forca: licitação corrente da metade 1 e raiz => venceu (força = vencidas / disputadas, cada licitação uma vez; só raízes com proposta, as únicas que formam par)
    $fecha1 = static function () use (&$S, &$v1) { foreach ($v1 as $rid => $v) { $S['forca'][$rid][0] = ($S['forca'][$rid][0] ?? 0) + 1; $S['forca'][$rid][1] = ($S['forca'][$rid][1] ?? 0) + ($v ? 1 : 0); } $v1 = []; };
    foreach ($linhas as [$lic, $item, $raiz, $venc, $unidade, $quando]) {
        $u = trim((string)$unidade);
        if ($u === '') { continue; }
        if (crc32((string)$lic) % 2 === 1) {
            if (!$forca) { continue; }
            if ((string)$lic !== $cur1) { $fecha1(); $cur1 = (string)$lic; }
            $rid = $mapa[(string)$raiz] ?? 0;
            if ($rid) { $v1[$rid] = ($v1[$rid] ?? false) || (int)$venc === 1; }
            continue;
        }
        if ((string)$lic !== $cur) {
            if ($cur !== null) { lp_rod_licitacao($S, (int)$cur, $un, $q, $itens); }
            $cur = (string)$lic; $itens = []; $un = $u; $q = (string)$quando; $S['nlic']++;
        }
        $rs = (string)$raiz;
        if (!isset($mapa[$rs])) { $mapa[$rs] = $prox <= 0xFFFFF ? $prox++ : 0; }
        $rid = $mapa[$rs];
        if ($rid === 0) { continue; }
        $itens[$item][$rid] = ($itens[$item][$rid] ?? false) || (int)$venc === 1;
    }
    if ($cur !== null) { lp_rod_licitacao($S, (int)$cur, $un, $q, $itens); }
    $fecha1();
    return $S;
}

/** Faixa do z para o histograma: <= -2, -2..-1, -1..0, 0..1, 1..2, > 2 (0..5). */
function lp_rod_faixa_z(float $z): int
{
    return $z <= -2 ? 0 : ($z <= -1 ? 1 : ($z <= 0 ? 2 : ($z <= 1 ? 3 : ($z <= 2 ? 4 : 5))));
}

/** Do acumulado de lp_rod_coletar para o JSON de agregados (os testes, F2, histograma, regra). */
function lp_rod_resumo(array $S, array $ex, int $nperm = 2000): array
{
    $pa = ['primaria' => [], 'F1' => [], 'equilibrio' => [], 'reparticao' => [], 'cobertura' => []];
    $nseq = [1 => 0, 2 => 0]; $comJunto = [1 => 0, 2 => 0]; $hist = [1 => array_fill(0, 6, 0), 2 => array_fill(0, 6, 0)];
    $f2p = $f2s = 0; $f2z = 0.0; $f2amostrados = 0;
    foreach ($S['pares'] as $P) {
        $g = $P['t'];
        if ($g === 3) {
            $f2amostrados++; $ok = false;
            foreach ($P['u'] as $uid => $ents) {
                if (($P['d'][$uid] ?? 0) < 4) { continue; }
                $z = lp_rod_z(lp_rod_marcas($ents, $S['q']));
                if ($z !== null) { $f2s++; $f2z += $z; $ok = true; }
            }
            if ($ok) { $f2p++; }
            continue;
        }
        $comJunto[$g]++;
        $r = $g === 1;
        $c = ['primaria' => [0, 0.0], 'F1' => [0, 0.0], 'equilibrio' => [0, 0]];
        foreach ($P['u'] as $ents) {
            $z = lp_rod_z(lp_rod_marcas($ents, $S['q']));
            if ($z !== null) { $c['primaria'][0]++; $c['primaria'][1] += $z; $nseq[$g]++; $hist[$g][lp_rod_faixa_z($z)]++; }
            $z1 = lp_rod_z(lp_rod_marcas($ents, $S['q'], true));
            if ($z1 !== null) { $c['F1'][0]++; $c['F1'][1] += $z1; }
            if (count($ents) >= 3) {
                $nA = count(array_filter($ents, static fn($e) => ($e & 3) === 1));
                $c['equilibrio'][0]++; $c['equilibrio'][1] += $nA >= 1 && $nA < count($ents) ? 1 : 0;
            }
        }
        foreach (['primaria', 'F1', 'equilibrio'] as $nome) { if ($c[$nome][0] > 0) { $pa[$nome][] = ['r' => $r, 'c' => [0 => $c[$nome]]]; } }
        if ($P['rep']) { $pa['reparticao'][] = ['r' => $r, 'c' => $P['rep']]; }
        if ($P['cob']) { $pa['cobertura'][] = ['r' => $r, 'c' => $P['cob']]; }
    }
    $nc = ['primaria' => 1, 'F1' => 1, 'equilibrio' => 1, 'reparticao' => 3, 'cobertura' => 5];
    $t = [];
    foreach (LP_ROD_TESTES as $i => $nome) { $t[$nome] = lp_rod_teste($pa[$nome], $nc[$nome], $nperm, LP_SEMENTE + 500 + $i); }
    $hs = static fn(array $h): array => array_map('lp_n', array_combine(['<=-2', '-2..-1', '-1..0', '0..1', '1..2', '>2'], $h));
    return rt_arredondar(['permutacoes' => $nperm, 'semente' => 'mt_srand(' . LP_SEMENTE . ' + 500 + índice do teste), uma vez por teste; ordem: ' . implode(', ', LP_ROD_TESTES),
        'contagens' => ['licitacoes_metade2' => lp_n($S['nlic']), 'pares_repetidos' => lp_n($ex['n_repetidos']), 'pares_placebo' => lp_n($ex['n_placebo']), 'placebo_cortado_por_memoria' => $ex['placebo_cortado'],
            'pares_repetidos_com_licitacao_junta_metade2' => lp_n($comJunto[1]), 'pares_placebo_com_licitacao_junta_metade2' => lp_n($comJunto[2]),
            'sequencias_validas_repetidos' => lp_n($nseq[1]), 'sequencias_validas_placebo' => lp_n($nseq[2]), 'pares_comuns_amostrados' => lp_n($f2amostrados), 'pares_comuns_cheio_por_memoria' => $S['cheio']],
        'testes' => $t,
        'F2_descritivo' => ['amostra' => '1 em ' . LP_ROD_F2_AMOSTRA . ' (crc32 da chave do par), teto ' . LP_ROD_F2_MAX . ' pares', 'n_pares' => lp_n($f2p), 'n_sequencias' => lp_n($f2s), 'media_z' => $f2s ? $f2z / $f2s : null],
        'histograma_z' => ['repetidos' => $hs($hist[1]), 'placebo' => $hs($hist[2])],
        'regra_de_decisao' => lp_rod_regra($t['primaria'], $t['F1'], $nseq[1])]);
}

/** Tudo sem banco: $d (lp_carregar) e $linhas de participante -> JSON de agregados. */
function lp_rod_medir(array $d, iterable $linhas, int $nperm = 2000): array
{
    $ex = lp_rod_pares($d);
    return lp_rod_resumo(lp_rod_coletar($ex, $linhas), $ex, $nperm);
}

/** Linhas de participante em fluxo, ordenadas por licitação e item (índice da chave primária), com a abertura da licitação. */
function lp_rod_linhas(): iterable
{
    $q = Banco::pdo()->query('SELECT p.id_licitacao, p.id_item, p.raiz, p.vencedor, s.unidade, COALESCE(s.abertura, s.publicacao) FROM siga_participante p JOIN siga_licitacao s ON s.id = p.id_licitacao ORDER BY p.id_licitacao, p.id_item');
    while ($r = $q->fetch(PDO::FETCH_NUM)) { yield $r; }
    $q->closeCursor();
}

// ---------------------------------------------------------------------------------------------------------------------------------------------
// Divisão das vitórias com pares de força parecida (--rodizio-forca). Desenho: docs/fluxos/18-medicoes.md,
// "Divisão das vitórias com pares de força parecida (desenho registrado em 11/12/2026, antes de rodar)". Estende o --rodizio; lógica pura separada do banco.
// ---------------------------------------------------------------------------------------------------------------------------------------------

const LP_RF_TESTES = ['primaria', 'reparticao'];   // a ordem dá o índice da semente: mt_srand(LP_SEMENTE + 600 + índice)
const LP_RF_MIN_DISP = 5;                          // mínimo de licitações disputadas na metade 1 para a força valer

/** Força por raiz: ['forca' => rid => [disputadas, vencidas]] -> rid => taxa, só quem tem o mínimo de disputadas. */
function lp_rf_taxas(array $forca): array
{
    $t = [];
    foreach ($forca as $rid => [$d, $v]) { if ($d >= LP_RF_MIN_DISP) { $t[$rid] = $v / $d + 0.0; } }
    return $t;
}

/** Razão de força = menor / maior (0 a 1); as duas 0 dão 1. */
function lp_rf_razao(float $a, float $b): float
{
    $mx = max($a, $b);
    return $mx <= 0.0 ? 1.0 : min($a, $b) / $mx;
}

/** Faixa da razão: < 0,25; 0,25-0,5; 0,5-0,8; >= 0,8 (0..3). */
function lp_rf_faixa_razao(float $r): int
{
    return $r < 0.25 - 1e-12 ? 0 : ($r < 0.5 - 1e-12 ? 1 : ($r < 0.8 - 1e-12 ? 2 : 3));
}

/** Faixa da força média do par: < 0,2; 0,2-0,4; >= 0,4 (0..2). */
function lp_rf_faixa_media(float $m): int
{
    return $m < 0.2 - 1e-12 ? 0 : ($m < 0.4 - 1e-12 ? 1 : 2);
}

/** Faixa do tamanho da sequência (n >= 3): 3; 4-5; 6-9; 10+ (0..3). */
function lp_rf_faixa_seq(int $n): int
{
    return $n <= 3 ? 0 : ($n <= 5 ? 1 : ($n <= 9 ? 2 : 3));
}

/** Faixas de um par: [faixa da razão, faixa da força média]. */
function lp_rf_faixas_par(float $fa, float $fb): array
{
    return [lp_rf_faixa_razao(lp_rf_razao($fa, $fb)), lp_rf_faixa_media(($fa + $fb) / 2)];
}

/**
 * Células de um par ('u' = sequências por órgão, 'rep' = repartição por faixa de itens, como em lp_rod_licitacao).
 * Equilíbrio: célula (razão*3 + média)*4 + faixa da sequência; repartição: (razão*3 + média)*3 + faixa de itens. Cada célula = [n, sucessos].
 */
function lp_rf_celulas(array $P, int $fr, int $fm): array
{
    $eq = []; $rp = [];
    foreach ($P['u'] as $ents) {
        $n = count($ents);
        if ($n < 3) { continue; }
        $nA = 0;
        foreach ($ents as $e) { if (($e & 3) === 1) { $nA++; } }
        $c = ($fr * 3 + $fm) * 4 + lp_rf_faixa_seq($n);
        $eq[$c][0] = ($eq[$c][0] ?? 0) + 1;
        $eq[$c][1] = ($eq[$c][1] ?? 0) + ($nA >= 1 && $nA < $n ? 1 : 0);
    }
    foreach ($P['rep'] as $fi => $x) { $rp[($fr * 3 + $fm) * 3 + $fi] = $x; }
    return [$eq, $rp];
}

/** Um teste: pares ['r', 'c' => células] -> agregados do desenho. Contagens de 1 a 4 saem "<5". */
function lp_rf_teste(array $pares, int $nc, int $nperm, int $semente): array
{
    $np = [0, 0]; $no = [0, 0]; $so = [0, 0]; $N = [0 => array_fill(0, $nc, 0), 1 => array_fill(0, $nc, 0)];
    foreach ($pares as $p) {
        $g = $p['r'] ? 1 : 0; $np[$g]++;
        foreach ($p['c'] as $c => [$n, $s]) { $no[$g] += $n; $so[$g] += $s; $N[$g][$c] += $n; }
    }
    $usados = 0;
    for ($c = 0; $c < $nc; $c++) { if ($N[0][$c] > 0 && $N[1][$c] > 0) { $usados++; } }
    return ['n_pares_repetidos' => lp_n($np[1]), 'n_pares_placebo' => lp_n($np[0]), 'n_obs_repetidos' => lp_n($no[1]), 'n_obs_placebo' => lp_n($no[0]),
        'prop_bruta_repetidos' => $no[1] ? $so[1] / $no[1] : null, 'prop_bruta_placebo' => $no[0] ? $so[0] / $no[0] : null, 'estratos_usados' => $usados]
        + lp_rod_perm($pares, $nc, $nperm, $semente);
}

/** Regra de decisão da primária, só a leitura mecânica. */
function lp_rf_regra(array $prim): array
{
    if ($prim['dif'] === null || $prim['p'] === null) { return ['leitura' => 'sem_dados', 'detectavel_da_primaria' => null]; }
    $l = $prim['dif'] >= 0.10 - 1e-12 && $prim['p'] < 0.05 ? 'divisao_alem_da_forca'
        : ($prim['p'] >= 0.05 || $prim['dif'] < 0.05 - 1e-12 ? 'explicado_pela_forca' : 'inconclusivo');
    return ['leitura' => $l, 'detectavel_da_primaria' => $prim['detectavel']];
}

/** Do acumulado de lp_rod_coletar(..., true) para o JSON de agregados. */
function lp_rf_resumo(array $S, array $ex, int $nperm = 2000): array
{
    $tx = lp_rf_taxas($S['forca']);
    $comForca = [1 => 0, 2 => 0]; $emp = [];
    foreach ($ex['tipo'] as $k => $g) {
        $a = $k >> 20; $b = $k & 0xFFFFF;
        if (isset($tx[$a], $tx[$b])) { $comForca[$g]++; $emp[$a] = $emp[$b] = true; }
    }
    $pa = ['primaria' => [], 'reparticao' => []]; $chk = [1 => array_fill(0, 4, [0, 0]), 2 => array_fill(0, 4, [0, 0])];
    foreach ($S['pares'] as $k => $P) {
        $g = $P['t']; $a = $k >> 20; $b = $k & 0xFFFFF;
        if ($g === 3 || !isset($tx[$a], $tx[$b])) { continue; }
        [$fr, $fm] = lp_rf_faixas_par($tx[$a], $tx[$b]);
        [$eq, $rp] = lp_rf_celulas($P, $fr, $fm);
        if ($eq) {
            $pa['primaria'][] = ['r' => $g === 1, 'c' => $eq];
            foreach ($eq as [$n, $s]) { $chk[$g][$fr][0] += $n; $chk[$g][$fr][1] += $s; }
        }
        if ($rp) { $pa['reparticao'][] = ['r' => $g === 1, 'c' => $rp]; }
    }
    $nc = ['primaria' => 48, 'reparticao' => 36];
    $t = [];
    foreach (LP_RF_TESTES as $i => $nome) { $t[$nome] = lp_rf_teste($pa[$nome], $nc[$nome], $nperm, LP_SEMENTE + 600 + $i); }
    $nomes = ['razao<0,25', 'razao 0,25-0,5', 'razao 0,5-0,8', 'razao>=0,8'];
    $faixas = [];
    foreach ($nomes as $f => $nome) {
        $faixas[$nome] = ['placebo' => ['n_obs' => lp_n($chk[2][$f][0]), 'prop_equilibrio' => $chk[2][$f][0] ? $chk[2][$f][1] / $chk[2][$f][0] : null],
            'repetidos' => ['n_obs' => lp_n($chk[1][$f][0]), 'prop_equilibrio' => $chk[1][$f][0] ? $chk[1][$f][1] / $chk[1][$f][0] : null]];
    }
    return rt_arredondar(['permutacoes' => $nperm, 'semente' => 'mt_srand(' . LP_SEMENTE . ' + 600 + índice do teste), uma vez por teste; ordem: ' . implode(', ', LP_RF_TESTES),
        'contagens' => ['licitacoes_metade2' => lp_n($S['nlic']), 'empresas_com_forca_medida' => lp_n(count($emp)), 'pares_repetidos' => lp_n($ex['n_repetidos']), 'pares_placebo' => lp_n($ex['n_placebo']),
            'pares_repetidos_com_forca' => lp_n($comForca[1]), 'pares_placebo_com_forca' => lp_n($comForca[2]), 'placebo_cortado_por_memoria' => $ex['placebo_cortado'],
            'obs_primaria_repetidos' => $t['primaria']['n_obs_repetidos'], 'obs_primaria_placebo' => $t['primaria']['n_obs_placebo'],
            'obs_reparticao_repetidos' => $t['reparticao']['n_obs_repetidos'], 'obs_reparticao_placebo' => $t['reparticao']['n_obs_placebo']],
        'testes' => $t,
        'checagem_da_forca_por_faixa_da_razao' => $faixas,
        'regra_de_decisao' => lp_rf_regra($t['primaria'])]);
}

/** Tudo sem banco: $d (lp_carregar) e $linhas de participante -> JSON de agregados. */
function lp_rf_medir(array $d, iterable $linhas, int $nperm = 2000): array
{
    $ex = lp_rod_pares($d);
    return lp_rf_resumo(lp_rod_coletar($ex, $linhas, true), $ex, $nperm);
}

/** Segundos de CPU (usuário + sistema) deste processo. */
function lp_cpu(): float
{
    $r = getrusage();
    return $r['ru_utime.tv_sec'] + $r['ru_utime.tv_usec'] / 1e6 + $r['ru_stime.tv_sec'] + $r['ru_stime.tv_usec'] / 1e6;
}

const LP_PARTES = [['primaria'], ['grade', '--de', '0', '--ate', '9'], ['grade', '--de', '10', '--ate', '19'], ['f3'], ['s1'], ['s3'], ['s4']];

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $o = getopt('', ['parte:', 'de:', 'ate:', 'punicao', 'corte:', 'desconto', 'orgaos', 'rodizio', 'rodizio-forca']);
    if (isset($o['desconto'])) {   // desfecho contínuo: um processo só (carga + exposições + 6 testes x 2000 permutações); CPU e pico no STDERR
        require dirname(__DIR__) . '/app/bootstrap.php';
        $t0 = lp_cpu();
        [$d, $lics] = lp_desc_banco();
        fwrite(STDERR, sprintf("[desconto] carga: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        if (count($d['lotes']) < 1 || count($lics) < 1) { fwrite(STDERR, "dados insuficientes (lotes ou licitações vazios); nada impresso\n"); exit(1); }   // 200 não é sucesso
        $j = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Desfecho contínuo: o par repetido paga menos desconto?, desenho registrado em 11/12/2026)'] + lp_desc_medir($d, $lics);
        fwrite(STDERR, sprintf("[desconto] total: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        echo json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    if (isset($o['orgaos'])) {   // desfecho contínuo (órgãos): um processo só; CPU e pico no STDERR
        require dirname(__DIR__) . '/app/bootstrap.php';
        $t0 = lp_cpu();
        [$d, $linhas] = lp_org_banco();
        fwrite(STDERR, sprintf("[orgaos] carga das propostas: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        $j = lp_org_medir($d, $linhas);
        if (count($d['lotes']) < 1 || ($j['contagens']['empresas_no_universo'] ?? 0) === 0) { fwrite(STDERR, "dados insuficientes (lotes ou empresas do universo vazios); nada impresso\n"); exit(1); }   // 200 não é sucesso
        $j = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Desfecho contínuo: o par repetido concentra vitórias por órgão?, desenho registrado em 11/12/2026)'] + $j;
        fwrite(STDERR, sprintf("[orgaos] total: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        echo json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    if (isset($o['rodizio-forca'])) {   // rodízio com força: um processo só; CPU e pico no STDERR
        require dirname(__DIR__) . '/app/bootstrap.php';
        $t0 = lp_cpu();
        $d = lp_carregar_banco(false);
        $ex = lp_rod_pares($d);
        $nlotes = count($d['lotes']); unset($d);   // libera os lotes antes de ler os participantes
        fwrite(STDERR, sprintf("[rodizio-forca] carga e pares: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        $S = lp_rod_coletar($ex, lp_rod_linhas(), true);
        fwrite(STDERR, sprintf("[rodizio-forca] participantes: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        if ($nlotes < 1 || $S['nlic'] < 1 || !$S['pares'] || !$S['forca']) { fwrite(STDERR, "dados insuficientes (lotes, licitações da metade 2, pares ou força vazios); nada impresso\n"); exit(1); }   // 200 não é sucesso
        $j = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Divisão das vitórias com pares de força parecida, desenho registrado em 11/12/2026)'] + lp_rf_resumo($S, $ex);
        fwrite(STDERR, sprintf("[rodizio-forca] total: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        echo json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    if (isset($o['rodizio'])) {   // rodízio dentro do órgão: um processo só; CPU e pico no STDERR
        require dirname(__DIR__) . '/app/bootstrap.php';
        $t0 = lp_cpu();
        $d = lp_carregar_banco(false);
        $ex = lp_rod_pares($d);
        $nlotes = count($d['lotes']); unset($d);   // libera os lotes antes de ler os participantes
        fwrite(STDERR, sprintf("[rodizio] carga e pares: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        $S = lp_rod_coletar($ex, lp_rod_linhas());
        fwrite(STDERR, sprintf("[rodizio] participantes: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        if ($nlotes < 1 || $S['nlic'] < 1 || !$S['pares']) { fwrite(STDERR, "dados insuficientes (lotes, licitações da metade 2 ou pares vazios); nada impresso\n"); exit(1); }   // 200 não é sucesso
        $j = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Rodízio dentro do órgão: o par repetido se reveza nas vitórias?, desenho registrado em 11/12/2026)'] + lp_rod_resumo($S, $ex);
        fwrite(STDERR, sprintf("[rodizio] total: %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        echo json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    if (isset($o['punicao'])) {   // segundo estágio: sem --corte é o pai (um filho por corte); com --corte é o filho (JSON interno: tabelas por estrato, contagens exatas, sem identificador; não publicar)
        $t0 = lp_cpu();
        if (isset($o['corte'])) {
            if (!in_array($o['corte'], LP_CORTES, true)) { fwrite(STDERR, "corte desconhecido\n"); exit(2); }
            $app = dirname(__DIR__) . '/app/';
            require $app . 'bootstrap.php';
            foreach (['Interno', 'Contratacoes', 'Empresas', 'Mapa', 'PainelAcesso', 'PncpPublicacao', 'Prazos', 'Sancionados', 'TomadasContas'] as $m) {   // o que rt_base precisa (a lista do bloco CLI de teste_retroativo.php)
                if (is_file($app . $m . '.php')) { require_once $app . $m . '.php'; }
            }
            $j = lp_punicao_banco((string)$o['corte']);
            fwrite(STDERR, sprintf("[punicao %s] %.1f s de CPU, pico %.0f MB\n", $o['corte'], lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
            echo json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
            exit(0);
        }
        $cs = [];
        foreach (LP_CORTES as $c) {
            $proc = proc_open([PHP_BINARY, __FILE__, '--punicao', '--corte', $c], [1 => ['pipe', 'w'], 2 => STDERR], $pipes);
            if (!is_resource($proc)) { fwrite(STDERR, "não abriu o processo do corte $c\n"); exit(1); }
            $txt = stream_get_contents($pipes[1]);
            // 200 não é sucesso: o filho tem de devolver o JSON esperado e com empresas cobertas; senão, nada é impresso e os dados anteriores ficam
            if (proc_close($proc) !== 0 || !($j = json_decode($txt, true)) || !isset($j['estratificado']) || ($j['cobertas'] ?? 0) < 1) { fwrite(STDERR, "o corte $c falhou\n"); exit(1); }
            $cs[] = $j;
        }
        $json = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Segundo estágio: o par em excesso antecipa punição?, desenho registrado em 11/12/2026)', 'janela_meses' => LP_JANELA] + lp_punicao_publicar($cs);
        fwrite(STDERR, sprintf("[punicao pai] %.1f s de CPU, pico %.0f MB\n", lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        echo json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    if (isset($o['parte'])) {
        $app = dirname(__DIR__) . '/app/';
        require $app . 'bootstrap.php';
        $t0 = lp_cpu();
        $parte = (string)$o['parte'];
        $d = lp_carregar_banco($parte === 's3');
        fwrite(STDERR, sprintf("[%s] carga: %.1f s de CPU, pico %.0f MB\n", $parte, lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        $j = lp_parte($d, $parte, (int)($o['de'] ?? 0), (int)($o['ate'] ?? 19)) + ['contagens' => lp_contagens($d)];
        fwrite(STDERR, sprintf("[%s%s] total: %.1f s de CPU, pico %.0f MB\n", $parte, isset($o['de']) ? " {$o['de']}-{$o['ate']}" : '', lp_cpu() - $t0, memory_get_peak_usage(true) / 1048576));
        echo json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }
    $saida = ['gerado_em' => date('c'), 'desenho' => 'docs/fluxos/18-medicoes.md (Proposta igual e isolada por par, desenho registrado em 11/12/2026)', 'grade' => []];
    foreach (LP_PARTES as $args) {
        $proc = proc_open(array_merge([PHP_BINARY, __FILE__, '--parte'], $args), [1 => ['pipe', 'w'], 2 => STDERR], $pipes);
        if (!is_resource($proc)) { fwrite(STDERR, "não abriu o processo de {$args[0]}\n"); exit(1); }
        $txt = stream_get_contents($pipes[1]);
        if (proc_close($proc) !== 0 || !($j = json_decode($txt, true))) { fwrite(STDERR, "a parte {$args[0]} falhou\n"); exit(1); }
        $saida['contagens'] ??= $j['contagens'];
        unset($j['contagens']);
        foreach ($j as $k => $v) { if ($k === 'grade') { $saida['grade'] += $v; } elseif ($k === 'primaria') { $saida['grade'][LP_PRIMARIA] = $v; $saida['primaria'] = $v; } else { $saida[$k] = $v; } }
    }
    ksort($saida['grade']);
    $saida['grade'] = array_values($saida['grade']);
    echo json_encode($saida, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
}
