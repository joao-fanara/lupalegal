<?php

/**
 * Carrega configuração, abre o banco e define os ajudantes que todas as
 * páginas usam.
 *
 * Sem framework e sem autoload de pacote: são cinco arquivos, e uma camada de
 * carregamento aqui seria mais código para resolver um problema que não existe.
 */

declare(strict_types=1);

define('RAIZ', dirname(__DIR__));

require RAIZ . '/app/Banco.php';
require RAIZ . '/app/Acervo.php';
require RAIZ . '/app/Texto.php';

/** @return array<string,mixed> */
function config(): array
{
    static $config = null;
    if ($config === null) {
        $arquivo = RAIZ . '/config/config.php';
        if (!is_file($arquivo)) {
            http_response_code(500);
            exit('Falta config/config.php. Copie de config/config.exemplo.php.');
        }
        $config = require $arquivo;
    }
    return $config;
}

function config_valor(string $chave, mixed $padrao = null): mixed
{
    return config()[$chave] ?? $padrao;
}

/**
 * Endereço de uma página do portal público vista de qualquer host. No domínio próprio do painel (host de `painel_url`,
 * ex.: lupalegal.rio) o portal não é servido (.htaccess), e um link relativo como /empresas/... dava 404 do painel
 * (achado em 11/12/2026); ali o link sai absoluto, no endereço de `portal_url`. Em qualquer outro host, relativo.
 */
function portal(string $caminho): string
{
    $hostPainel = strtolower((string) parse_url((string) config_valor('painel_url', ''), PHP_URL_HOST));
    $hostPedido = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($hostPainel === '' || $hostPedido !== $hostPainel) {
        return $caminho;
    }
    return rtrim((string) config_valor('portal_url', 'https://doerj.rio'), '/') . $caminho;
}

/**
 * Escapa para HTML.
 *
 * O nome é curto porque aparece em toda interpolação de view, e função de
 * escape que dá trabalho de escrever é função que alguém esquece.
 */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Classe CSS de largura ou intensidade em passos de 5% (prefixo-0 a prefixo-20). A CSP do site (style-src 'self')
 * bloqueia style="" no HTML: barras e mapa de calor com style="--fatia: ..." saíam todos iguais (achado em 25/11/2026).
 */
function classe_passo(string $prefixo, float $pct): string
{
    return $prefixo . (int)round(max(0.0, min(100.0, $pct)) / 5);
}

/**
 * Os cabeçalhos de segurança de toda resposta em HTML.
 *
 * Numa função porque há duas portas de entrada — o portal público e a área
 * interna — e cabeçalho de segurança copiado em dois lugares é cabeçalho que
 * um dia difere do outro sem ninguém ver.
 */
function cabecalhos_de_seguranca(): void
{
    /*
     * Os cabeçalhos repetem o que o `.htaccess` já manda, e a repetição é
     * deliberada: de lá eles cobrem arquivo estático, que não passa pelo PHP;
     * daqui eles sobrevivem a um servidor sem `mod_headers` ou que ignore
     * `.htaccess`. Como os dois usam `set`, a resposta sai com um valor só.
     */
    header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    /*
     * Nada de terceiro é carregado: a fonte, o CSS e o script são servidos daqui.
     * Sem `font-src` de propósito — ele cai em `default-src 'self'`, e fonte de CDN
     * entregaria o endereço de rede de cada visitante a mais alguém.
     *
     * `script-src 'self'` e não mais `'none'`: há um script, e ele só faz o filtro
     * se aplicar ao ser escolhido, como no portal da UFF. Continua proibido script
     * embutido na página e script de fora. Sem ele, o botão Buscar faz o mesmo.
     */
    header(
        "Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
        . "style-src 'self'; script-src 'self'; base-uri 'none'; form-action 'self'; "
        . "frame-ancestors 'self'"
    );
    header('Content-Type: text/html; charset=utf-8');
}

/** 2026-09-22 vira 22/09/2026. */
function data_br(?string $iso): string
{
    if (!$iso) {
        return '—';
    }
    $d = DateTimeImmutable::createFromFormat('Y-m-d', substr($iso, 0, 10));
    return $d ? $d->format('d/m/Y') : $iso;
}

/** Fundamento de um fator do score, do catálogo de indícios (recolhido). O catálogo explica; não pontua. '' se o fator não tem item. */
function fundamento_html(string $alvo, string $fator): string
{
    $f = Empresas::fundamento($alvo, $fator);
    if (!$f) {
        return '';
    }
    $grau = ['lei' => 'lei', 'jurisprudencia' => 'jurisprudência', 'auditoria' => 'auditoria ou decisão de caso', 'estudo' => 'estudo empírico', 'opiniao' => 'opinião de especialista'];
    $val = ['forte' => 'forte', 'media' => 'média', 'fraca' => 'fraca', 'nenhuma' => 'nenhuma'];
    $refs = array_map(static fn (array $r): string => $r['url']
        ? '<a href="' . e($r['url']) . '" rel="noopener noreferrer" target="_blank">' . e($r['ref']) . '</a>' : e($r['ref']), $f['referencias']);
    $h = '<details class="fundamento"><summary>Fundamento</summary><p>Tipologia: ' . e($f['nome']) . '. Base: '
        . ($refs ? implode('; ', $refs) : 'nenhuma referência externa; critério deste portal') . '. Grau: ' . e($grau[$f['evidencia']] ?? $f['evidencia'])
        . '; validação empírica: ' . e($val[$f['validacao']] ?? $f['validacao']) . '.</p><p>Pode ser falso quando: '
        . implode('; ', array_map('e', $f['falsos_positivos'])) . '.</p>';
    return $h . ($f['nota'] ? '<p>' . e($f['nota']) . '</p>' : '') . '</details>';
}

/**
 * Monta uma URL preservando os filtros que já estavam valendo.
 *
 * Quem está filtrando por órgão e clica numa categoria espera continuar
 * filtrado por órgão. Sem isto, cada clique zera o que a pessoa montou.
 */
function url_com(array $mudancas, string $caminho = '/busca'): string
{
    $atual = $_GET;
    foreach ($mudancas as $chave => $valor) {
        if ($valor === null || $valor === '') {
            unset($atual[$chave]);
        } else {
            $atual[$chave] = $valor;
        }
    }
    unset($atual['pagina']);
    $query = http_build_query($atual);
    return $caminho . ($query ? '?' . $query : '');
}

/**
 * As primeiras linhas úteis de uma matéria, para quando o Diário não publicou
 * ementa — o caso de 83% delas.
 *
 * Toda matéria começa repetindo a hierarquia em caixa alta: SECRETARIA DE
 * ESTADO DE POLÍCIA MILITAR, DIRETORIA GERAL DE SAÚDE, DESPACHO DO ORDENADOR.
 * Isso já está nas colunas de órgão e de espécie, e se ficasse aqui gastaria as
 * duas linhas de resumo repetindo o que a pessoa acabou de ler. Então o corte é
 * nas linhas sem nenhuma letra minúscula, que é o que distingue o preâmbulo do
 * texto do ato.
 *
 * Quando a poda não deixa nenhuma minúscula — matéria que é só tabela, ou só
 * nomes em caixa alta — o texto volta inteiro: numa planilha de orçamento, o
 * cabeçalho da tabela é justamente o que explica as linhas de baixo.
 */
function resumo(?string $texto, int $largura = 190): string
{
    if ($texto === null || trim($texto) === '') {
        return '';
    }
    $corpo = preg_replace('/^(?:[^\p{Ll}\n]*\n)+/u', '', $texto) ?: '';
    // Sem nenhuma minúscula no que sobrou, a poda não achou texto de ato: é
    // tabela de anexo, lista de nomes, planilha de orçamento. Aí o corte só
    // esconderia o cabeçalho da tabela, que é a parte que explica o resto.
    if (!preg_match('/\p{Ll}/u', $corpo)) {
        $corpo = $texto;
    }
    $corpo = trim(preg_replace('/\s+/u', ' ', $corpo) ?? '');
    // mb_strimwidth cola a reticência onde a conta bateu, e quando isso cai num
    // espaço sai um " …" solto.
    return preg_replace('/\s+…$/u', '…', mb_strimwidth($corpo, 0, $largura, '…')) ?? '';
}

/**
 * O selo de vigência de um ato, ou `null` quando não há o que afirmar.
 *
 * `Ativo` é o valor padrão da coluna `status`, e não um fato: em 2026-10-03 eram
 * 450.151 dos 450.893 atos, e a tela mostrava "Vigente" em despacho e extrato,
 * que nem têm vigência. Aqui só se afirma o que há registro:
 *
 *  - Revogado / Alterado: veio de uma relação que o próprio acervo registrou;
 *  - norma (tem tipo e número) sem relação registrada: "sem alteração registrada
 *    no acervo", que diz o que se sabe e não promete que ela vale;
 *  - o resto (despacho, extrato, ato de pessoal): sem selo.
 *
 * @param array<string,mixed> $a
 * @return array{classe:string,texto:string,dica:string}|null
 */
function selo_de_vigencia(array $a): ?array
{
    $status = (string) ($a['status'] ?? '');
    if ($status === 'Revogado') {
        return ['classe' => 'selo--revogado', 'texto' => 'Revogado',
                'dica' => 'Um ato deste acervo revogou esta norma.'];
    }
    if ($status === 'Alterado') {
        return ['classe' => 'selo--alterado', 'texto' => 'Alterado',
                'dica' => 'Um ato deste acervo alterou esta norma.'];
    }
    $e_norma = trim((string) ($a['tipo'] ?? '')) !== '' && trim((string) ($a['numero'] ?? '')) !== '';
    if ($e_norma) {
        return ['classe' => 'selo--neutro', 'texto' => 'Sem alteração registrada no acervo',
                'dica' => 'O acervo começa em março de 2008 e a leitura das alterações é automática: '
                    . 'isto não garante que a norma esteja em vigor.'];
    }
    return null;
}

/**
 * O endereço de um arquivo de `public/` com a data dele no fim.
 *
 * Sem isto o navegador guarda o CSS antigo por conta própria e o junta com o
 * HTML novo: quando a lista mudou para o desenho da UFF, a própria conferência
 * mostrou a tabela nova com as larguras velhas. A data muda quando o arquivo
 * muda, e aí o endereço é outro.
 */
function ativo(string $caminho): string
{
    $arquivo = RAIZ . '/public' . $caminho;
    return $caminho . '?v=' . (is_file($arquivo) ? filemtime($arquivo) : 0);
}

/**
 * O órgão em poucas palavras, para a coluna estreita da tabela.
 *
 * No portal da UFF essa coluna mostra a sigla: PROGEPE, PROPPI. O Diário não
 * publica sigla, publica o nome inteiro, e "Secretaria de Estado de Polícia
 * Militar" quebrava em quatro linhas. Tirar "Secretaria de Estado de" deixa o
 * que distingue uma pasta da outra — Polícia Militar, Saúde, Casa Civil —, e o
 * nome completo continua no `title` da célula e na ficha do ato.
 */
function orgao_curto(?string $orgao): string
{
    $o = trim((string) $orgao);
    if ($o === '') {
        return '—';
    }
    $o = preg_replace('/^Secretaria de Estado d[aeo]s?\s+/iu', '', $o) ?? $o;
    // "ATOS DO PODER EXECUTIVO" vem em caixa alta: são os atos do governador.
    if (!preg_match('/\p{Ll}/u', $o)) {
        $o = mb_strtolower($o);
    }
    return mb_strtoupper(mb_substr($o, 0, 1)) . mb_substr($o, 1);
}

/**
 * As páginas que a paginação mostra: a primeira, a última e as vizinhas da
 * atual, com reticência no buraco — como no portal da UFF. Com 2.504 páginas,
 * "Anterior" e "Próxima" sozinhos não levam ninguém ao fim da lista.
 *
 * @return array<int,int|null> `null` marca a reticência
 */
function janela_paginas(int $atual, int $total): array
{
    $janela = [];
    for ($n = 1; $n <= $total; $n++) {
        if ($n === 1 || $n === $total || abs($n - $atual) <= 1) {
            $janela[] = $n;
        } elseif (end($janela) !== null) {
            $janela[] = null;
        }
    }
    return $janela;
}

/**
 * Palavras que só aparecem em rótulo de fórmula: "ATO DO SECRETÁRIO",
 * "EXTRATO DE TERMO ADITIVO". Tiradas das 90 mais frequentes dos 1.451 rótulos
 * do acervo, que cobrem a grande maioria das matérias.
 */
const PALAVRAS_DE_ROTULO = [
    'ADITIVO', 'ADITIVOS', 'APOSTILA', 'APOSTILAS', 'ASSISTENTE', 'ATA', 'ATAS',
    'ATO', 'ATOS', 'AVISO', 'AVISOS', 'CHEFE', 'COMANDANTE', 'COMUNICADO',
    'COMUNICADOS', 'CONSELHEIRA', 'CONSELHEIRO', 'CONSELHO', 'CONTRATUAIS',
    'CONTRATUAL', 'CONTROLADOR', 'CONTROLADORA', 'CONVOCAÇÃO', 'COORDENADOR',
    'COORDENADORA', 'CORREGEDOR', 'CORREGEDORA', 'DA', 'DAS', 'DE', 'DECRETO',
    'DELIBERAÇÃO', 'DESPACHO', 'DESPACHOS', 'DESPESA', 'DESPESAS', 'DIRETOR',
    'DIRETORA', 'DIRETORIA', 'DO', 'DOS', 'E', 'EDITAL', 'EDITAIS', 'EM',
    'ERRATA', 'EXECUTIVA', 'EXECUTIVO', 'EXERCÍCIO', 'EXTRATO', 'EXTRATOS',
    'GABINETE', 'GERAL', 'GERENTE', 'GOVERNADOR', 'INSTRUMENTO', 'INSTRUMENTOS',
    'INSTÂNCIA', 'INTERINA', 'INTERINO', 'JURÍDICA', 'NA', 'NO', 'ORDEM',
    'ORDENADOR', 'ORDENADORA', 'PORTARIA', 'PREÇOS', 'PRESIDENTE', 'PRESIDENTES',
    'PRIMEIRA', 'PROCURADOR', 'PROCURADORA', 'REGIONAL', 'REGISTRO', 'REITOR',
    'REITORA', 'RESOLUÇÃO', 'RESULTADO', 'RETIFICAÇÃO', 'SECRETÁRIA',
    'SECRETÁRIO', 'SECRETÁRIOS', 'SECUNDÁRIO', 'SERVIÇO', 'SUBCORREGEDOR',
    'SUBSECRETÁRIA', 'SUBSECRETÁRIO', 'SUPERINTENDENTE', 'TERMO', 'TERMOS', 'VICE',
];

/**
 * O rótulo do Diário em caixa normal, quando dá para fazer isso sem estragar.
 *
 * O Diário abre cada matéria em caixa alta, e vinte linhas de "ATO DO
 * SECRETÁRIO" numa tabela gritam. Mas caixa baixa às cegas estraga sigla —
 * "DESPACHO DO PRESIDENTE DA CCERJ" viraria "da ccerj". Então só muda o rótulo
 * cujas palavras são **todas** de fórmula; o que tiver qualquer outra palavra
 * fica exatamente como foi publicado.
 */
function rotulo_legivel(?string $rotulo): string
{
    $r = trim((string) $rotulo);
    if ($r === '' || preg_match('/\p{Ll}/u', $r)) {
        return $r;
    }
    $palavras = preg_split('/[\s\-\/]+/u', $r, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (array_diff($palavras, PALAVRAS_DE_ROTULO)) {
        return $r;
    }
    $r = mb_strtolower($r);
    return mb_strtoupper(mb_substr($r, 0, 1)) . mb_substr($r, 1);
}

/**
 * Remonta os parágrafos do texto publicado, para leitura em tela.
 *
 * O Diário é composto em coluna de pouco mais de sete centímetros, e quebra a
 * linha onde a coluna acaba — no meio da frase, quase sempre. Reproduzir essas
 * quebras numa tela larga dá um texto em serrote, que foi como este portal
 * nasceu e não servia para ler.
 *
 * **A junção acontece só aqui, na exibição.** O texto guardado continua fiel ao
 * que o PDF traz: é dele que sai a busca, e é ele que alguém confere contra a
 * fonte. Se esta regra errar, o que se perde é a aparência de uma página, e não
 * o acervo.
 *
 * A regra é conservadora de propósito: só junta quando a linha seguinte
 * **começa em minúscula**, que é sinal inequívoco de frase interrompida.
 * Cabeçalho, artigo, assinatura e item de lista começam em maiúscula ou em
 * número, e ficam onde estão.
 *
 * @return array<int,string>
 */
function paragrafos(?string $texto): array
{
    if (!$texto) {
        return [];
    }

    $saida = [];
    foreach (preg_split('/\R/u', $texto) as $linha) {
        $linha = trim($linha);
        if ($linha === '') {
            continue;
        }

        $anterior = $saida ? $saida[count($saida) - 1] : null;
        $fechou = $anterior !== null && preg_match('/[.:;!?]$/u', $anterior);

        // Palavra de ligação no fim da linha: a frase está no meio, e o que vem
        // a seguir continua dela mesmo em caixa alta. É o caso do Diário
        // escrever "FAPERJ VINCULADA À" e seguir com "SECRETARIA DE ESTADO..."
        // na linha de baixo — sem isto, as duas ficariam separadas.
        $pendurada = $anterior !== null && preg_match(
            '/\b(a|à|às|ao|aos|o|os|as|de|da|do|das|dos|e|em|no|na|nos|nas|'
            . 'para|por|pelo|pela|com|que|ou|um|uma|seu|sua|este|esta|entre|'
            . 'sobre|sob)$/ui',
            $anterior
        );

        $continua = $anterior !== null && !$fechou && (
            // Começa em minúscula: sinal inequívoco de frase interrompida.
            preg_match('/^\p{Ll}/u', $linha) || $pendurada
        );

        if ($continua) {
            $saida[count($saida) - 1] = $anterior . ' ' . $linha;
        } else {
            $saida[] = $linha;
        }
    }
    return $saida;
}

/**
 * Os filtros da busca, vindos da URL, prontos para `Acervo::buscar()`.
 *
 * O portal e a API leem a mesma URL do mesmo jeito. Filtro que não é de uma
 * lista conhecida vira vazio. Não é sobre injeção — a consulta é parametrizada
 * —, é sobre não devolver zero resultado por causa de um valor que nunca
 * existiu.
 *
 * @return array<string,string>
 */
function filtros_da_busca(array $get): array
{
    $texto = static fn (string $k): string => is_string($get[$k] ?? null) ? trim($get[$k]) : '';
    $f = [];
    foreach (['q', 'natureza', 'ramo', 'entidade', 'tipo', 'cti', 'tac', 'status',
              'de', 'ate', 'ano', 'orgao', 'ordem', 'dir'] as $k) {
        $f[$k] = $texto($k);
    }
    $vigencias = ['Ativo' => 1, 'Alterado' => 1, 'Revogado' => 1];
    foreach (['natureza' => Acervo::NATUREZAS, 'ramo' => Acervo::RAMOS,
              'entidade' => Acervo::ENTIDADES, 'ordem' => Acervo::ORDENS,
              'status' => $vigencias, 'dir' => ['asc' => 1, 'desc' => 1]]
             as $chave => $validos) {
        if ($f[$chave] !== '' && !isset($validos[$f[$chave]])) {
            $f[$chave] = '';
        }
    }
    // Estes dois não vêm de lista fixa, então a regra é de forma.
    if (!preg_match('/^\d{4}$/', $f['ano'])) {
        $f['ano'] = '';
    }
    if (!preg_match('/^[a-z0-9-]{1,190}$/', $f['orgao'])) {
        $f['orgao'] = '';
    }
    return $f;
}

/**
 * Resposta da API. Aberta a qualquer origem porque é só leitura de dado
 * público; e o aviso de valor legal vai em toda resposta, como vai em toda
 * página — quem consome a API também é quem pode tomar o texto por oficial.
 */
function json(array $dados, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    echo json_encode(
        ['aviso' => 'Texto extraído automaticamente de PDF que o IOERJ marca como sem valor legal.'
            . ' Não é a publicação oficial.'] + $dados,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
}

/**
 * Junta os dias lidos nas capas em períodos: quem esteve à frente da pasta, de
 * quando a quando.
 *
 * Cada dia é [data, pasta|null, titular|null, interino]. Pasta nula é capa que
 * não listou a pasta — vira período também, para a lacuna aparecer em vez de
 * ser costurada. Grafias quase iguais do mesmo nome (o Diário já escreveu
 * "Castro" por "Costa") não abrem período novo; fica a última.
 *
 * O último período com titular sai `aberto`: o "fim" dele é só a capa mais
 * recente que foi lida, não o fim do mandato, e a tela não pode mostrá-lo como
 * se fosse (em 17/11/2026 a página dizia que o secretário saíra em 25/09,
 * quando as capas é que tinham parado de ser lidas).
 *
 * @param list<array{0:string,1:?string,2:?string,3:int|bool}> $dias
 * @return list<array{inicio:string,fim:string,pasta:?string,titular:?string,interino:bool,aberto:bool}>
 */
function periodos_de_titulares(array $dias): array
{
    $mesmo = static function (?string $a, ?string $b): bool {
        if ($a === null || $b === null) {
            return $a === $b;
        }
        similar_text(mb_strtolower($a), mb_strtolower($b), $pct);
        return $pct >= 90;
    };
    // Capa sem a pasta em menos de cinco edições seguidas é leitura que
    // falhou, não pasta que sumiu: essas edições saem antes de juntar.
    $filtrados = [];
    for ($i = 0, $total = count($dias); $i < $total; $i++) {
        if ($dias[$i][1] !== null) {
            $filtrados[] = $dias[$i];
            continue;
        }
        $j = $i;
        while ($j < $total && $dias[$j][1] === null) {
            $j++;
        }
        if ($j - $i >= 5) {
            array_push($filtrados, ...array_slice($dias, $i, $j - $i));
        }
        $i = $j - 1;
    }

    $saida = [];
    foreach ($filtrados as [$data, $pasta, $titular, $interino]) {
        $n = count($saida) - 1;
        if ($n >= 0 && $saida[$n]['pasta'] === $pasta && $saida[$n]['interino'] === (bool) $interino
            && $mesmo($saida[$n]['titular'], $titular)) {
            $saida[$n]['fim'] = $data;
            $saida[$n]['ultima'] = $titular;
            continue;
        }
        $saida[] = ['inicio' => $data, 'fim' => $data, 'pasta' => $pasta, 'titular' => $titular,
                    'interino' => (bool) $interino, 'ultima' => $titular];
    }
    // Vale a última grafia do período: o Diário corrige o nome para a frente (a
    // apostila de 02/01/2023 retificou "Castro" para "Costa"), e a mais
    // frequente seria a errada.
    foreach ($saida as &$p) {
        $p['titular'] = $p['ultima'];
        unset($p['ultima']);
    }
    unset($p);
    // Um período de uma data só, entre dois do mesmo titular, é a capa de uma
    // edição isolada que destoou (o suplemento de 13/01/2023 já trazia o
    // secretário seguinte, três semanas antes do decreto). Não é troca de
    // titular: entra no período que o cerca.
    for ($i = 1; $i < count($saida) - 1; $i++) {
        [$antes, $meio, $depois] = [$saida[$i - 1], $saida[$i], $saida[$i + 1]];
        if ($meio['inicio'] === $meio['fim'] && $meio['pasta'] !== null && $meio['pasta'] === $antes['pasta']
            && $antes['pasta'] === $depois['pasta'] && $antes['interino'] === $depois['interino']
            && $antes['titular'] !== null && $mesmo($antes['titular'], $depois['titular'])) {
            $saida[$i - 1]['fim'] = $depois['fim'];
            array_splice($saida, $i, 2);
            $i--;
        }
    }
    foreach ($saida as $i => $p) {
        $saida[$i]['aberto'] = $i === array_key_last($saida) && $p['pasta'] !== null;
    }
    return $saida;
}

function ver(string $view, array $dados = []): void
{
    extract($dados, EXTR_SKIP);
    require RAIZ . '/app/Views/' . $view . '.php';
}
