<?php
/**
 * Peças do painel por link: filas, filtros, fatores com "marcar em dúvida" e consulta à IA. NÃO há aqui botão de falso positivo
 * nem de decidir dúvida: quem tem o link não decide o que muda o score de todos (isso é de /interno).
 * Os POSTs são tratados em public/painel/index.php (csrf da sessão do painel, autor = "NOME (INSTITUIÇÃO) via link", PRG).
 */
declare(strict_types=1);

const PN_POR_PAGINA = 30;
const PN_NIVEIS = ['alto' => ['Alto', '▲'], 'medio' => ['Médio', '◆'], 'baixo' => ['Baixo', '●']];

if (!function_exists('pn_nivel')) {
    /** O nível de risco: cor própria, forma e rótulo escrito (a cor sozinha não diz nada). */
    function pn_nivel(string $nivel): string
    {
        [$rotulo, $forma] = PN_NIVEIS[$nivel] ?? ['—', '·'];
        return '<span class="nivel nivel--' . e($nivel) . '"><span aria-hidden="true">' . $forma . '</span> ' . e($rotulo) . '</span>';
    }

    /**
     * Seção da ficha sem nenhum registro: uma linha só (título e resumo), com a explicação da ausência recolhida em details.
     * $corpoHtml já vem escapado. Funciona sem JavaScript.
     */
    function pn_vazio(string $id, string $titulo, string $resumo, string $corpoHtml): string
    {
        return '<section class="painel painel--vazio" aria-labelledby="' . e($id) . '"><h2 id="' . e($id) . '">' . e($titulo) . ' <span class="apoio">(0)</span></h2>'
            . '<details class="vazio"><summary>' . e($resumo) . '</summary>' . $corpoHtml . '</details></section>';
    }

    /** Índice das etapas no topo da ficha: links âncora para #etapa-NN, na ordem do HTML. @param list<string> $titulos */
    function pn_indice_etapas(array $titulos): string
    {
        $h = '<nav class="ficha-indice nao-imprimir" aria-label="Etapas desta ficha"><ol>';
        foreach (array_values($titulos) as $i => $t) {
            $h .= '<li><a href="#etapa-' . sprintf('%02d', $i + 1) . '">' . e($t) . '</a></li>';
        }
        return $h . '</ol></nav>';
    }

    /** Pontuação mínima de cada nível, lida de Empresas::nivelRisco (a fonte da verdade): ['alto' => 50, 'medio' => 25, 'baixo' => 0]. */
    function pn_limites(): array
    {
        static $l = null;
        if ($l === null) {
            $l = [];
            for ($p = 100; $p >= 0; $p--) { $l[Empresas::nivelRisco($p)] = $p; }   // descendo: fica a menor pontuação de cada nível
        }
        return $l;
    }

    /** O corte de um nível em palavras: "a partir de 50, com dois tipos de sinal ou violação objetiva", "de 25 a 49", "abaixo de 25". */
    function pn_corte(string $nivel): string
    {
        $l = pn_limites();
        return match ($nivel) {
            'alto' => 'a partir de ' . $l['alto'] . ', com dois tipos de sinal ou violação objetiva',
            'medio' => 'de ' . $l['medio'] . ' a ' . ($l['alto'] - 1),
            default => 'abaixo de ' . $l['medio'],
        };
    }

    /** Pontos na ficha: "83 de 100 pontos · ▲ Alto (a partir de 50)". Médio com pontuação na faixa alta: diz por que (falta o segundo tipo de sinal). */
    function pn_pontos_ficha(int $pontos, string $nivel): string
    {
        $corte = $nivel === 'medio' && Empresas::nivelRisco($pontos) === 'alto' ? 'pontuação na faixa alta, sem dois tipos de sinal' : pn_corte($nivel);
        return '<strong>' . $pontos . ' de 100 pontos</strong> ' . pn_nivel($nivel) . ' <span class="apoio">(' . e($corte) . ')</span>';
    }

    /** A ausência de fator é uma ausência nas bases consultadas, não uma conclusão sobre a empresa. */
    function pn_sem_sinal(): string
    {
        return 'Nenhum fator encontrado nesta pergunta. O painel não encontrou, nas bases consultadas, um sinal pertencente a este grupo. Essa ausência não encerra a verificação.';
    }

    /**
     * "As três perguntas": cada pergunta com os fatores que a respondem ou uma explicação explícita de ausência (lista semântica, sem JS).
     * Se a pontuação é de alto mas o nível ficou médio, diz por quê. $alvo: 'empresa' ou 'contrato'.
     */
    function pn_tres_perguntas(array $item, string $alvo, bool $medicamento = false): string
    {
        $pesos = Empresas::REVISAO_FATORES[$alvo];
        $resp = Empresas::perguntasDe($item['fatores'], $alvo);
        $h = '<h3 class="subtitulo">As três perguntas</h3><ul class="perguntas">';
        foreach (Empresas::PERGUNTAS_TEXTO[$alvo] as $letra => $pergunta) {
            $resposta = $resp[$letra]
                ? '<span class="pergunta__resposta">' . e(implode('; ', array_map(static fn ($k) => $pesos[$k][1], $resp[$letra]))) . '</span>'
                : '<span class="pergunta__resposta pergunta__vazio">' . e(pn_sem_sinal()) . '</span>';
            $h .= '<li><strong class="pergunta__titulo">' . $letra . '. ' . e($pergunta) . '</strong>' . $resposta . '</li>';
        }
        $h .= '</ul><p class="apoio pergunta__preco"><strong>Preço:</strong> ' . e(Empresas::PERGUNTA_PRECO) . ' ' . e(Empresas::RESPOSTA_PRECO)
            . ($medicamento ? ' Para medicamentos, veja a seção Preço de medicamento (contexto, fora do score).' : '') . '</p>';
        if (Empresas::nivelRisco((int) $item['pontos']) === 'alto' && $item['nivel'] === 'medio') {
            $h .= '<p class="apoio">A pontuação está na faixa alta, mas os sinais respondem a uma pergunta só: o nível fica médio até aparecer um segundo tipo de sinal.</p>';
        }
        return $h;
    }

    /** A nota nas filas: o número com "de 100 pontos" para leitor de tela (sem mudar o layout). */
    function pn_nota(int $pontos): string
    {
        return '<strong>' . $pontos . '<span class="oculto-visualmente"> de 100 pontos</span></strong>';
    }

    /** O histórico de instrumentos do contrato (mais antigo primeiro) com o ato do Diário de cada um. A chave é a do painel (base#raiz): ver Empresas::instrumentosDoContrato (instrumento sem fornecedor identificado fica). */
    function pn_historico_contrato(string $chave): array
    {
        return array_reverse(array_map(static fn ($h) => ['ato_id' => (string) $h['ato_id'], 'texto' => data_br($h['data_pub']) . ': ' . ($h['instrumento'] ?: 'instrumento sem título')], Empresas::instrumentosDoContrato($chave)));
    }

    /** Divide a lista em [visíveis, resto] para o `<details class="mais">`; com $visiveis maior que a lista, o resto é vazio. */
    function pn_dividir(array $itens, int $visiveis = 10): array
    {
        $itens = array_values($itens);
        return [array_slice($itens, 0, $visiveis), array_slice($itens, $visiveis)];
    }

    /** O botão de imprimir a ficha: nasce oculto e o copiar.js o revela (sem JavaScript não há o que ligar). */
    function pn_botao_imprimir(): string
    {
        return '<p class="nao-imprimir"><button type="button" class="botao" data-imprimir hidden>Imprimir esta ficha</button></p>'
            . '<p class="so-impressao apoio">Impresso em ' . date('d/m/Y H:i') . '.</p>';
    }

    function pn_aviso(string $aviso): string
    {
        $texto = (string) ($_SESSION['aviso_texto'] ?? '');
        unset($_SESSION['aviso_texto']);
        if ($aviso === 'ok') { return '<p class="aviso" role="status">Registro gravado.</p>'; }
        if ($aviso === 'invalido') { return '<p class="aviso aviso--erro" role="alert">Não gravado: ' . e($texto ?: 'dados inválidos.') . '</p>'; }
        return '';
    }

    function pn_aviso_do_get(): string
    {
        return pn_aviso(in_array($_GET['aviso'] ?? '', ['ok', 'invalido'], true) ? (string) $_GET['aviso'] : '');
    }

    /** O endereço atual sem o aviso, para voltar a ele depois do POST. */
    function pn_volta(): string
    {
        $q = $_GET;
        unset($q['aviso'], $q['t']);
        return (parse_url($_SERVER['REQUEST_URI'] ?? '/painel/', PHP_URL_PATH) ?: '/painel/') . ($q ? '?' . http_build_query($q) : '');
    }

    function pn_id(): string
    {
        static $n = 0;
        return 'pn' . ++$n;
    }

    function pn_link_ia(string $alvo, string $chave, string $fator): string
    {
        return ' <a class="apoio" href="/painel/consulta-ia?' . e(http_build_query(['alvo' => $alvo, 'chave' => $chave, 'fator' => $fator])) . '">Preparar consulta à IA</a>';
    }

    /** "Marcar como em dúvida": o fator CONTINUA contando nos pontos. */
    function pn_form_duvida(string $alvo, string $chave, string $fator, string $csrf): string
    {
        $id = pn_id();
        return '<details class="fp" id="duvida-' . e($fator) . '"' . (($_GET['duvida'] ?? null) === $fator ? ' open' : '') . '><summary>Marcar como em dúvida</summary>'
            . '<form method="post" action="/painel/">'
            . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="acao" value="duvida">'
            . '<input type="hidden" name="alvo" value="' . e($alvo) . '"><input type="hidden" name="chave" value="' . e($chave) . '">'
            . '<input type="hidden" name="fator" value="' . e($fator) . '"><input type="hidden" name="volta" value="' . e(pn_volta()) . '">'
            . '<p class="campo"><label for="' . $id . '">O que ficou em dúvida (de 15 a 1000 caracteres)</label>'
            . '<textarea id="' . $id . '" name="motivo" rows="3" required minlength="15" maxlength="1000"></textarea></p>'
            . '<p class="apoio">O fator continua contando nos pontos: dúvida não absolve. Quem decide é a equipe da área interna.</p>'
            . '<button type="submit" class="botao">Marcar como em dúvida</button></form></details>';
    }

    /** "Como verificar": as três linhas do roteiro do fator (sem JS e sem CSS: details e dl). */
    function pn_roteiro(string $alvo, string $fator, bool $aberto = false): string
    {
        $r = Empresas::ROTEIRO[$alvo][$fator] ?? null;
        if (!$r) { return ''; }
        return '<details class="roteiro"' . ($aberto ? ' open' : '') . '><summary>Como verificar</summary><dl>'
            . '<dt>Explicação legítima provável</dt><dd>' . e($r[0]) . '</dd><dt>O que resolve</dt><dd>' . e($r[1]) . '</dd><dt>Onde</dt><dd>' . e($r[2]) . '</dd></dl></details>';
    }

    /**
     * "Minutas para revisão": LAI, TCE-RJ e MP-RJ em textarea somente leitura (copiável sem JS). Nada é enviado.
     * $comLegenda: só onde a ficha já mostra nomes de sócios; a legenda pseudônimo => nome nunca entra na minuta.
     */
    function pn_minutas(string $alvo, string $chave, bool $comLegenda): string
    {
        try { $m = Empresas::minutas($alvo, $chave); } catch (InvalidArgumentException) { return ''; }
        $h = '<section class="painel" aria-labelledby="minutas-t"><h2 id="minutas-t" tabindex="-1">Minutas para revisão</h2>'
            . '<p class="apoio">Rascunhos para a pessoa revisar e copiar. O painel não envia nada. Indício para verificação, não acusação. Pessoas físicas aparecem como "Pessoa A", "Pessoa B"; CPF não entra.</p>';
        foreach (['lai' => 'Pedido de informação (LAI)', 'tce' => 'Representação ao TCE-RJ', 'mp' => 'Notícia de fato ao MP-RJ'] as $k => $titulo) {
            $id = pn_id();
            $h .= '<details class="minuta"><summary>' . e($titulo) . '</summary><p class="campo"><label for="' . $id . '">Texto da minuta: ' . e($titulo) . '</label>'
                . '<textarea id="' . $id . '" rows="18" readonly>' . e($m[$k]) . '</textarea></p></details>';
        }
        if ($comLegenda && $m['legenda']) {
            $h .= '<p class="apoio">Quem é quem (só nesta tela; não está nas minutas):</p><ul class="lista lista--fina">';
            foreach ($m['legenda'] as $pseudo => $nome) { $h .= '<li>' . e((string) $pseudo) . ': ' . e((string) $nome) . '</li>'; }
            $h .= '</ul>';
        }
        return $h . '</section>';
    }

    /**
     * Os fatores de um caso (empresa ou contrato): detalhe, fonte, "em dúvida" (selo, motivo, autor, data) ou o formulário
     * de dúvida, e a consulta à IA; depois os descartados como falso positivo, riscados, só leitura.
     * @param array $item  item de Empresas::riscos() (alvo empresa) ou riscosContratos() (alvo contrato)
     * @param string $abrir  fator cujo "Como verificar" já vem aberto (RF-NAR-2); nenhum por padrão
     */
    function pn_fatores(array $item, string $alvo, string $chave, string $csrf, string $abrir = ''): string
    {
        $pesos = Empresas::REVISAO_FATORES[$alvo];
        $h = '<ul class="fatores">';
        foreach ($item['fatores'] as $k => $detalhe) {
            $peso = $pesos[$k][0] > 0
                ? '+' . $pesos[$k][0]
                : (str_starts_with($pesos[$k][1], 'Contexto') ? '' : 'contexto, não soma pontos');
            $h .= '<li class="fator"><div class="fator__topo"><strong class="fator__nome">' . e($pesos[$k][1]) . '</strong>'
                . ($peso !== '' ? '<span class="fator__peso">' . e($peso) . '</span>' : '')
                . '<span class="fator__fonte">' . e($pesos[$k][2]) . '</span></div>'
                . '<p class="fator__detalhe">' . e((string) $detalhe) . '</p>';
            if (isset($item['em_duvida'][$k])) {
                $d = $item['em_duvida'][$k];
                $h .= '<p class="fator__duvida"><span class="selo">em dúvida</span> <span class="apoio">' . e((string) $d['motivo']) . ' — ' . e((string) $d['autor']) . ', ' . data_br($d['criado']) . '</span></p>';
            }
            $h .= '<div class="fator__acoes">' . fundamento_html($alvo, $k) . pn_roteiro($alvo, $k, $abrir === $k);
            if (!isset($item['em_duvida'][$k])) {
                $h .= pn_form_duvida($alvo, $chave, $k, $csrf);
            }
            $h .= pn_link_ia($alvo, $chave, $k) . '</div></li>';
        }
        foreach ($item['descartados'] ?? [] as $k => $d) {
            $h .= '<li class="fator fator--descartado"><del><strong>' . e($pesos[$k][1]) . '</strong>: ' . e((string) $d['detalhe']) . '</del> <span class="apoio">falso positivo: '
                . e((string) $d['motivo']) . ' — ' . e((string) $d['autor']) . ', ' . data_br($d['criado']) . '</span>' . pn_link_ia($alvo, $chave, $k) . '</li>';
        }
        return $h . '</ul>';
    }

    /** O que o painel não mostra de um caso (empresa ou contrato); o mesmo texto nos dois resumos. */
    function pn_texto_nao_mostra(): string
    {
        return 'Autos do processo no SEI; empenhos e pagamentos (SIAFE-Rio); propostas das outras licitantes; contratos com municípios e com a União; contratos fora do Diário (a partir de 2019) e do SIGA (a partir de 2011); apurações em andamento na CGE, no TCE ou no Ministério Público.';
    }

    /** O intervalo de uma sanção em palavras: "de X a Y", "a partir de X, sem data final", "até Y" ou "datas não informadas na fonte" (nunca "— a —"). */
    function pn_intervalo_sancao(?string $inicio, ?string $fim): string
    {
        if ($inicio && $fim) { return 'de ' . data_br($inicio) . ' a ' . data_br($fim); }
        if ($inicio) { return 'a partir de ' . data_br($inicio) . ', sem data final'; }
        if ($fim) { return 'até ' . data_br($fim); }
        return 'datas não informadas na fonte';
    }

    /**
     * Tira nomes de pessoa física e CPF de uma lista de textos do caso da empresa $raiz (sócios e nomes de vínculo viram "Pessoa A", "Pessoa B"...),
     * com o mesmo pseudônimo em todos os textos. Mantém as chaves. Para o resumo, que é copiado e impresso.
     * @param array<array-key,string> $textos
     * @return array<array-key,string>
     */
    function pn_sem_pessoas(array $textos, string $raiz): array
    {
        if (!$textos) { return []; }
        [$junto] = Empresas::pseudonimizar(implode("\n", $textos), Empresas::nomesDePessoas($raiz));
        $partes = explode("\n", $junto);
        return count($partes) === count($textos) ? array_combine(array_keys($textos), $partes) : array_map(static fn ($t) => '[texto omitido: não foi possível retirar os nomes]', $textos);
    }

    /** O endereço do resumo de um contrato (RF-NAR-3). */
    function pn_url_resumo_contrato(string $chave): string
    {
        return '/painel/contrato?' . http_build_query(['chave' => $chave, 'resumo' => '1']);
    }

    /** Os outros fatores do contrato, além do da pergunta, pelo nome. */
    function pn_outros_sinais(array $item, string $fator): array
    {
        $pesos = Empresas::REVISAO_FATORES['contrato'];
        return array_values(array_map(static fn ($k) => $pesos[$k][1], array_filter(array_keys($item['fatores']), static fn ($k) => $k !== $fator)));
    }

    /**
     * RF-NAR-1 e 2: a pergunta que abre a ficha do contrato com sanção na assinatura, as datas em ordem, o que pode mudar a leitura e o que pedir.
     * Só apresentação do dado `sancao_assinatura`; não muda pontos nem nível.
     */
    function pn_pergunta_triagem(array $c, bool $soSiga): string
    {
        $f = 'sancionada_na_assinatura';
        $l = Empresas::leituraSancaoAssinatura($c['sancao_assinatura']);
        $r = Empresas::ROTEIRO['contrato'][$f];
        $h = '<section class="painel pergunta-triagem" aria-labelledby="pergunta-t"><p class="rotulo">Contrato · triagem em aberto</p>'
            . '<h2 id="pergunta-t">A restrição alcançava a empresa na assinatura?</h2>'
            . '<p>' . e($l['frase']) . ' Falta conferir o ato que definiu os efeitos da restrição.</p>'
            . '<h3 class="subtitulo">O que o painel encontrou</h3><ol class="lista pergunta-datas">';
        foreach ($l['eventos'] as [$data, $rotulo, $nota, $usada]) {
            $h .= '<li><time datetime="' . e($data) . '">' . e(data_br($data)) . '</time> <strong>' . e($rotulo) . '</strong>'
                . ($usada ? ' <span class="selo">data usada pelo painel</span>' : '') . ' <span class="apoio">' . e($nota) . '</span></li>';
        }
        $h .= '</ol>' . ($l['outra_data'] !== null ? '<p>' . e($l['outra_data']) . '</p>' : '')
            . '<h3 class="subtitulo">O que pode mudar a leitura</h3><p>' . e($r[0]) . '.</p>'
            . '<p>O ato pode ter alcance diferente do indicado, ter sido suspenso ou envolver outro destinatário; a data usada pode pertencer a outro instrumento. Nenhuma dessas explicações foi confirmada.</p>'
            . '<h3 class="subtitulo">O que pedir primeiro</h3><p>' . e($r[1]) . '.</p><p><strong>Onde:</strong> ' . e($r[2]) . '.</p>'
            . '<p class="pergunta-acoes nao-imprimir"><a class="botao" href="' . ($soSiga ? '#k-dados' : '#k-his') . '">Conferir documentos</a> ';
        if (isset($c['em_duvida'][$f])) {
            $h .= '<span class="botao"><span class="selo">em dúvida</span> ' . e((string) $c['em_duvida'][$f]['motivo']) . '</span>';
        } else {
            $h .= '<a class="botao" href="' . e('/painel/contrato?' . http_build_query(['chave' => (string) $c['chave'], 'duvida' => $f]) . '#duvida-' . $f) . '">Registrar por que o sinal pode não se aplicar</a>';
        }
        $h .= '</p><p class="apoio">Registrar dúvida não tira o fator da pontuação; quem decide é a equipe.</p>';
        if ($outros = pn_outros_sinais($c, $f)) {
            $h .= '<p class="apoio">Outros sinais deste contrato, a conferir em separado: ' . e(implode('; ', $outros)) . '. Uma dúvida sobre um não confirma o outro.</p>';
        }
        return $h . '<p class="nao-imprimir"><a href="' . e(pn_url_resumo_contrato((string) $c['chave'])) . '">Resumo para outra pessoa (1 página)</a></p></section>';
    }

    /**
     * Os fatores de um item da fila como lista (um por li, na ordem do score, texto de cada um intacto).
     * Os de contexto ("Contexto, não soma pontos: ...") vão para um grupo à parte, com o rótulo uma vez só.
     */
    function pn_lista_fatores(array $item, array $pesos): string
    {
        $prefixo = 'Contexto, não soma pontos:';
        $soma = []; $contexto = [];
        foreach (array_keys($item['fatores']) as $k) {
            $n = (string) $pesos[$k][1];
            if (str_starts_with($n, $prefixo)) { $contexto[] = ltrim(substr($n, strlen($prefixo))); } else { $soma[] = $n; }
        }
        if (!$soma && !$contexto) { return '<span class="apoio">Nenhum fator ativo</span>'; }
        $lista = static fn (array $nomes): string => '<ul class="fila__fatores">' . implode('', array_map(static fn ($n) => '<li>' . e($n) . '</li>', $nomes)) . '</ul>';
        return ($soma ? $lista($soma) : '')
            . ($contexto ? '<div class="fila__contexto"><p class="apoio">' . e($prefixo) . '</p>' . $lista($contexto) . '</div>' : '');
    }

    /** Etiquetas dos fatores: no máximo 3 e "+N" (texto, não só cor). */
    function pn_chips(array $item, array $pesos): string
    {
        $nomes = array_map(static fn ($k) => $pesos[$k][1], array_keys($item['fatores']));
        if (!$nomes) { return '<span class="apoio">Nenhum fator ativo</span>'; }
        $h = '<span class="chips">';
        foreach (array_slice($nomes, 0, 3) as $n) { $h .= '<span class="chip">' . e($n) . '</span>'; }
        if (count($nomes) > 3) { $h .= '<span class="chip chip--mais">+' . (count($nomes) - 3) . '</span>'; }
        return $h . '</span>';
    }

    function pn_item_fila(string $chave): string
    {
        return 'item-' . substr(hash('sha256', $chave), 0, 16);
    }

    /** Nunca aceita uma URL de retorno. A própria lista revalida os valores dos filtros. */
    function pn_volta_fila(string $base, string $chave): string
    {
        $fila = $_GET['fila'] ?? null;
        if (!is_array($fila)) { return $base; }
        $f = [];
        foreach (['nivel', 'orgao', 'fator', 'q'] as $campo) {
            if (is_string($fila[$campo] ?? null)) { $f[$campo] = mb_substr($fila[$campo], 0, 120); }
        }
        $pagina = is_string($fila['pagina'] ?? null) ? max(1, (int) $fila['pagina']) : 1;
        return pn_url_lista($base, $f, [], $pagina) . '#' . pn_item_fila($chave);
    }

    /** $resumo: linha compacta da visão geral (posição, apoio curto, etiquetas); sem ele, a linha da lista completa. */
    function pn_fila_empresas(array $itens, int $primeiro = 1, bool $resumo = false, array $fila = []): string
    {
        $h = '<ol class="fila' . ($resumo ? ' fila--resumo' : '') . '" start="' . $primeiro . '">';
        foreach ($itens as $i => $e) {
            $siglas = e(implode(', ', array_map([Empresas::class, 'sigla'], array_slice($e['orgaos'], 0, 4))))
                . (($e['origem'] ?? 'diario') === 'siga' ? ($e['orgaos'] ? '' : e(implode('; ', $e['unidades_siga'] ?? []))) . ' <span class="selo">só no SIGA</span>' : '');
            $h .= '<li class="fila__item"' . ($fila ? ' id="' . pn_item_fila((string) $e['raiz']) . '"' : '') . '>' . ($resumo ? '<span class="fila__pos">' . ($primeiro + $i) . '</span>' : '')
                . '<div class="fila__corpo"><a class="fila__nome' . Texto::classeCaixa((string) $e['nome']) . '" href="/painel/empresa/' . e((string) $e['raiz']) . ($fila ? '?' . e(http_build_query(['fila' => $fila])) : '') . '">' . e((string) $e['nome']) . '</a>'
                . '<span class="apoio">' . e(Empresas::cnpjFormatado((string) $e['cnpj'])) . ' · ' . $siglas . '</span>'
                . ($resumo ? pn_chips($e, Empresas::PESOS) : pn_lista_fatores($e, Empresas::PESOS)) . '</div>'
                . '<div class="fila__nota">' . pn_nota((int) $e['pontos']) . ' ' . pn_nivel((string) $e['nivel']) . '</div></li>';
        }
        return $h . '</ol>';
    }

    function pn_fila_contratos(array $itens, int $primeiro = 1, bool $resumo = false, array $fila = []): string
    {
        $h = '<ol class="fila' . ($resumo ? ' fila--resumo' : '') . '" start="' . $primeiro . '">';
        foreach ($itens as $i => $c) {
            $h .= '<li class="fila__item"' . ($fila ? ' id="' . pn_item_fila((string) $c['chave']) . '"' : '') . '>' . ($resumo ? '<span class="fila__pos">' . ($primeiro + $i) . '</span>' : '')
                . '<div class="fila__corpo"><a class="fila__nome' . Texto::classeCaixa((string) $c['empresa']) . '" href="/painel/contrato?' . e(http_build_query(['chave' => $c['chave'], 'fila' => $fila])) . '">'
                . e(ucfirst((string) $c['tipo']) . ' ' . $c['numero']) . ' · ' . e((string) $c['empresa']) . '</a>'
                . '<span class="apoio">' . Texto::exibir((string) $c['orgao_nome']) . (($c['origem'] ?? 'diario') === 'siga' ? ' <span class="selo">só no SIGA</span>' : '') . ' · ' . Texto::exibir(mb_strimwidth((string) $c['objeto'], 0, $resumo ? 90 : 110, '…')) . '</span>'
                . ($resumo ? pn_chips($c, Empresas::PESOS_CONTRATO) : pn_lista_fatores($c, Empresas::PESOS_CONTRATO)) . '</div>'
                . '<div class="fila__nota">' . pn_nota((int) $c['pontos']) . ' ' . pn_nivel((string) $c['nivel']) . '</div></li>';
        }
        return $h . '</ol>';
    }

    /** Barras dos fatores mais frequentes (top 8): cada linha é o link que filtra, com o rótulo, a contagem e o trilho. $contagem: fator => n. */
    function pn_barras(array $contagem, array $pesos, string $base, array $extra = []): string
    {
        arsort($contagem);
        $max = max([1, ...array_values($contagem)]);
        $h = '<ol class="barras">';
        foreach (array_slice($contagem, 0, 8, true) as $k => $n) {
            $h .= '<li><a href="' . e($base . '?' . http_build_query($extra + ['fator' => $k])) . '">'
                . '<span class="barras__rotulo">' . e($pesos[$k][1]) . '</span>'
                . '<span class="barras__n">' . number_format((int) $n, 0, ',', '.') . '<span class="oculto-visualmente"> ocorrências</span></span>'
                . '<span class="trilho" aria-hidden="true"><span class="barra ' . classe_passo('fatia-', 100 * $n / $max) . '"></span></span>'
                . '</a></li>';
        }
        return $h . '</ol>';
    }

    /** Filtros da URL (nível, órgão, fator, texto, página) já validados. */
    function pn_filtros(array $pesos, array $orgaos): array
    {
        $t = static fn (string $k): string => isset($_GET[$k]) && is_scalar($_GET[$k]) ? trim((string) $_GET[$k]) : '';
        return ['nivel' => in_array($t('nivel'), ['alto', 'medio', 'baixo'], true) ? $t('nivel') : '',
            'orgao' => isset($orgaos[$t('orgao')]) ? $t('orgao') : '', 'fator' => isset($pesos[$t('fator')]) ? $t('fator') : '',
            'q' => mb_substr($t('q'), 0, 120), 'pagina' => max(1, (int) $t('pagina'))];
    }

    /** Formulário de filtros (GET). */
    function pn_form_filtros(string $acao, array $f, array $pesos, array $orgaos, string $rotuloBusca, bool $semBusca = false): string
    {
        // $semBusca: a busca fica fora (formulário próprio) e o termo atual segue num campo oculto.
        $h = '<form class="filtros' . ($semBusca ? ' filtros--fila' : '') . '" action="' . e($acao) . '" method="get">'
            . ($semBusca ? ($f['q'] !== '' ? '<input type="hidden" name="q" value="' . e($f['q']) . '">' : '')
                : '<p class="campo campo--busca"><label for="f-q">' . e($rotuloBusca) . '</label><input id="f-q" type="search" name="q" value="' . e($f['q']) . '" maxlength="120"></p>')
            . '<p class="campo"><label for="f-nivel">Nível</label><select id="f-nivel" name="nivel"><option value="">Todos</option>';
        foreach (PN_NIVEIS as $k => [$r]) { $h .= '<option value="' . $k . '"' . ($f['nivel'] === $k ? ' selected' : '') . '>' . $r . '</option>'; }
        $h .= '</select></p><p class="campo"><label for="f-orgao">Órgão</label><select id="f-orgao" name="orgao"><option value="">Todos</option>';
        foreach ($orgaos as $k => $n) { $h .= '<option value="' . e((string) $k) . '"' . ($f['orgao'] === (string) $k ? ' selected' : '') . '>' . e((string) $n) . '</option>'; }
        $h .= '</select></p><p class="campo"><label for="f-fator">Fator</label><select id="f-fator" name="fator"><option value="">Qualquer</option>';
        foreach ($pesos as $k => $p) { $h .= '<option value="' . e($k) . '"' . ($f['fator'] === $k ? ' selected' : '') . '>' . e($p[1]) . '</option>'; }
        return $h . '</select></p><p class="campo campo--acoes"><button type="submit" class="botao">Aplicar</button> <a href="' . e($acao) . '">Limpar</a></p></form>';
    }

    /** Endereço da lista com os filtros ativos (menos os de $sem e a página); $pagina > 1 acrescenta a página. */
    function pn_url_lista(string $base, array $f, array $sem = [], int $pagina = 1): string
    {
        $q = array_filter(array_diff_key($f, ['pagina' => 1] + array_flip($sem)), static fn ($v) => $v !== '');
        if ($pagina > 1) { $q['pagina'] = $pagina; }
        return $base . ($q ? '?' . http_build_query($q) : '');
    }

    /** Etiquetas dos filtros ativos, cada uma com o × que a remove (link GET, sem JavaScript), "Limpar todos" e o total. */
    function pn_etiquetas(string $base, array $f, array $pesos, array $orgaos, int $total): string
    {
        $itens = ['nivel' => ['Nível', PN_NIVEIS[$f['nivel']][0] ?? ''], 'orgao' => ['Órgão', $orgaos[$f['orgao']] ?? ''],
            'fator' => ['Fator', $pesos[$f['fator']][1] ?? ''], 'q' => ['Busca', $f['q'] === '' ? '' : '"' . $f['q'] . '"']];
        $h = '';
        foreach ($itens as $k => [$rotulo, $valor]) {
            if ($f[$k] === '') { continue; }
            $texto = $rotulo . ': ' . $valor;
            $h .= '<li class="etiqueta">' . e($texto) . ' <a href="' . e(pn_url_lista($base, $f, [$k])) . '"><span aria-hidden="true">×</span><span class="oculto-visualmente">Remover filtro ' . e($texto) . '</span></a></li>';
        }
        if ($h === '') { return ''; }
        return '<div class="filtros-ativos"><ul class="etiquetas" aria-label="Filtros ativos">' . $h . '</ul>'
            . '<p class="apoio"><a href="' . e($base) . '">Limpar todos</a> · ' . number_format($total, 0, ',', '.') . ' encontrados</p></div>';
    }

    /** Paginação (primeira, anterior, página, próxima, última e "ir para a página") preservando os filtros. */
    function pn_paginacao(string $base, array $f, int $pagina, int $paginas): string
    {
        if ($paginas <= 1) { return ''; }
        $url = static fn (int $p): string => pn_url_lista($base, $f, [], $p);
        $ir = '';
        foreach (array_filter(array_diff_key($f, ['pagina' => 1]), static fn ($v) => $v !== '') as $k => $v) {
            $ir .= '<input type="hidden" name="' . e((string) $k) . '" value="' . e((string) $v) . '">';
        }
        return '<nav class="paginacao" aria-label="Páginas">'
            . ($pagina > 1 ? '<a class="botao" href="' . e($url(1)) . '">Primeira</a><a class="botao" href="' . e($url($pagina - 1)) . '">Anterior</a>' : '')
            . '<span>Página ' . $pagina . ' de ' . $paginas . '</span>'
            . ($pagina < $paginas ? '<a class="botao" href="' . e($url($pagina + 1)) . '">Próxima</a><a class="botao" href="' . e($url($paginas)) . '">Última</a>' : '')
            . '<form class="paginacao__ir" action="' . e($base) . '" method="get">' . $ir
            . '<label for="pn-ir">Ir para a página</label> <input id="pn-ir" type="number" name="pagina" min="1" max="' . $paginas . '" value="' . $pagina . '" required> '
            . '<button type="submit" class="botao">Ir</button></form></nav>';
    }

    /** O número do processo da URL (?processo=), aparado e limitado a 60 caracteres. */
    function pn_processo(): string
    {
        return isset($_GET['processo']) && is_scalar($_GET['processo']) ? mb_substr(trim((string) $_GET['processo']), 0, 60) : '';
    }

    /** Formulário da busca única (/painel/busca decide se o termo é CNPJ, processo ou nome); $termo preenche o campo. */
    function pn_form_busca(string $id, string $termo = ''): string
    {
        return '<form class="filtros" action="/painel/busca" method="get">'
            . '<p class="campo campo--busca"><label for="' . e($id) . '">Empresa, CNPJ ou número do processo citado na denúncia</label>'
            . '<input type="search" name="termo" id="' . e($id) . '" value="' . e($termo) . '" maxlength="120" aria-describedby="' . e($id) . '-apoio"></p>'
            . '<p class="campo campo--acoes"><button type="submit" class="botao">Buscar</button></p></form>'
            . '<p class="apoio" id="' . e($id) . '-apoio">Exemplos: nome da empresa, 12.345.678/0001-90 ou SEI-150016/212531/2025. Busca no acervo todo, não só na fila.</p>';
    }

    /** Sigla do órgão citado (?orgao=): só [A-Za-z0-9-]{2,20}, comparada em maiúsculas; qualquer outra coisa é ignorada. */
    function pn_orgao_citado(): string
    {
        $o = isset($_GET['orgao']) && is_scalar($_GET['orgao']) ? trim((string) $_GET['orgao']) : '';
        return preg_match('/^[A-Za-z0-9-]{2,20}$/D', $o) ? strtoupper($o) : '';
    }

    /** Sigla com que o SIGA escreve a unidade ("SIGLA - NOME"), em maiúsculas; é a mesma regra que une as siglas no resumo de órgãos. */
    function pn_sigla_siga(?string $unidade): string
    {
        return strtoupper(trim(explode(' - ', (string) $unidade, 2)[0]));
    }

    /**
     * Órgãos que mudaram de nome ou que a denúncia escreve de outro jeito: sigla citada => sigla que a base usa hoje.
     * Só entram os pares que a bateria de denúncias reais (docs/triagem-bateria.md, rodadas 3 e 4) mostrou serem o mesmo órgão:
     * - SETRAM => SETRANS: a denúncia diz SETRAM; os contratos estão em "SETRANS - SECRETARIA DE ESTADO DE TRANSPORTES" no SIGA.
     *   Conferido em produção em 28/11/2026: o SIGA não tem unidade SETRAM, e o contrato do Consórcio Aero Angra, que a CGE atribui à SETRAM,
 *   está sob SETRANS.
 * - SECID NÃO é SEIOP: em produção o SIGA tem "SECID - SECRETARIA DE ESTADO DAS CIDADES" com 103 contratos (2022 a 2026). Unir os dois
 *   mostraria contratos de outro órgão (par retirado em 28/11/2026, antes de publicar).
     * - SEE => SEEDUC: o Diário gera SEE pelas iniciais; o SIGA diz "SEEDUC - SECRETARIA DE ESTADO DE EDUCAÇÃO". O nome por extenso já une os dois
     *   em pn_sigla_diario; a linha fica para a pasta do Diário cujo nome não case.
     * Não acrescente par sem evidência: unir dois órgãos diferentes inventa contrato.
     * @return array<string,string>
     */
    function pn_orgao_equivalencias(): array
    {
        return ['SETRAM' => 'SETRANS', 'SEE' => 'SEEDUC'];
    }

    /** A sigla da base (Diário ou SIGA) é o órgão citado? Igual, equivalente (renomeado) ou a citada seguida de hífen (PESAGRO => PESAGRO-RIO). */
    function pn_orgao_casa(string $siglaBase, string $citado): bool
    {
        if ($citado === '') { return false; }
        $base = strtoupper($siglaBase);
        foreach (array_unique([$citado, pn_orgao_equivalencias()[$citado] ?? $citado]) as $c) {
            if ($base === $c || str_starts_with($base, $c . '-')) { return true; }
        }
        return false;
    }

    /** Sigla do órgão do Diário no painel: a do SIGA quando o nome por extenso casa (SEE vira SEEDUC); senão a de sempre. Só o painel usa. */
    function pn_sigla_diario(?string $slug): string
    {
        return Empresas::siglaOficial((string) $slug);
    }

    /**
     * Órgãos contratantes da empresa, do Diário e do SIGA juntos, para achar de relance a sigla da denúncia. Une só pelo que a sigla já une.
     * @return list<array{sigla:string,n:int,nomes:array<string,int>}> do que mais contratou ao que menos
     */
    function pn_orgaos_resumo(?array $ficha, string $raiz): array
    {
        Empresas::pastas();   // sem isto o rótulo da pasta cai no slug cru
        $r = [];
        foreach ($ficha['entidades'] ?? [] as $slug => $n) {
            if (empty($n['contratos'])) { continue; }
            $sg = pn_sigla_diario((string) $slug);
            $r[$sg] ??= ['sigla' => $sg, 'n' => 0, 'nomes' => []];
            $r[$sg]['n'] += (int) $n['contratos'];
            $rot = Empresas::rotuloOrgao((string) $slug);
            $r[$sg]['nomes'][$rot] = ($r[$sg]['nomes'][$rot] ?? 0) + (int) $n['contratos'];
        }
        foreach (Banco::todos('SELECT unidade, COUNT(*) AS n FROM siga_contrato WHERE cnpj LIKE ? AND CHAR_LENGTH(cnpj) = 14 AND unidade IS NOT NULL GROUP BY unidade', [$raiz . '%']) as $u) {
            if (trim((string) $u['unidade']) === '') { continue; }
            [$sg, $nomeU] = array_pad(explode(' - ', (string) $u['unidade'], 2), 2, '');   // "SIGLA - NOME"
            $sg = strtoupper(trim($sg)); $nomeU = trim($nomeU);
            $r[$sg] ??= ['sigla' => $sg, 'n' => 0, 'nomes' => []];
            $r[$sg]['n'] += (int) $u['n'];
            if ($nomeU !== '') { $r[$sg]['nomes'][$nomeU] = ($r[$sg]['nomes'][$nomeU] ?? 0) + (int) $u['n']; }
        }
        usort($r, static fn ($x, $y) => [$y['n'], $x['sigla']] <=> [$x['n'], $y['sigla']]);
        return $r;
    }

    /** Endereço da ficha da empresa, com o órgão citado, o resumo ou a versão sem recolher (?completa=1) quando pedidos, e a âncora. */
    function pn_url_ficha(string $chave, string $orgao = '', bool $resumo = false, string $ancora = '', bool $completa = false): string
    {
        $q = array_filter(['orgao' => $orgao, 'resumo' => $resumo ? '1' : '', 'completa' => $completa ? '1' : ''], static fn ($v) => $v !== '');
        return '/painel/empresa/' . $chave . ($q ? '?' . http_build_query($q) : '') . ($ancora !== '' ? '#' . $ancora : '');
    }

    /**
     * As linhas do bloco "Para a triagem": [rótulo, texto simples, HTML]. Só fatos com fonte, sem pontos nem cor de nível.
     * O mesmo vetor serve ao bloco da ficha e ao texto do "Copiar resumo". Com $t['links'] falso (resumo) não há âncoras nem links.
     * @param array{cad:?array,sancoes:array,tcerj:array,orgaos:array,orgao:string,chave:string,valor:?float,n_siga:int,n_fatores:int,n_vinc:int,links:bool} $t
     */
    function pn_triagem_linhas(array $t): array
    {
        $pl = static fn (int $n, string $um, string $varios): string => $n . ' ' . ($n === 1 ? $um : $varios);
        $lk = static fn (string $txt, string $href): string => $t['links'] ? '<a href="' . e($href) . '">' . e($txt) . '</a>' : e($txt);
        $cad = $t['cad'];
        $rec = $cad ? trim((string) $cad['situacao']) . ($cad['data_situacao'] ? ' desde ' . data_br($cad['data_situacao']) : '') . ($cad['abertura'] ? '; abertura em ' . data_br($cad['abertura']) : '')
            : 'sem cadastro da Receita carregado';
        $vig = array_values(array_filter($t['sancoes'], static fn ($s) => !empty($s['vigente'])));
        $ant = count($t['sancoes']) - count($vig);
        if (!$t['sancoes']) {
            $sanTxt = 'nenhuma registrada (CEIS, CNEP e SIGA)'; $sanHtml = e($sanTxt);
        } else {
            $sanTxt = ($vig ? $pl(count($vig), 'vigente', 'vigentes') : 'nenhuma vigente') . ($ant ? '; ' . $pl($ant, 'anterior', 'anteriores') : '')
                . ($vig ? '; a primeira vigente: ' . $vig[0]['tipo'] . ' (' . ($vig[0]['orgao'] ?: 'órgão não informado') . ')' : '');
            $sanHtml = $lk($sanTxt, '#c-san');
        }
        $org = [];
        $orgHtml = [];
        foreach (array_slice($t['orgaos'], 0, 12) as $o) {
            $nomes = $o['nomes']; arsort($nomes); $nomeO = (string) array_key_first($nomes);
            $cit = pn_orgao_casa((string) $o['sigla'], $t['orgao']);
            $como = $cit && strtoupper((string) $o['sigla']) !== $t['orgao'] ? '(citado como ' . $t['orgao'] . ')' : '';   // prefixo ou órgão renomeado
            $org[] = $o['sigla'] . ($como !== '' ? ' ' . $como : '') . ' (' . $o['n'] . ')';
            $sg = '<strong>' . e($o['sigla']) . '</strong>';
            if ($t['links'] && preg_match('/^[A-Za-z0-9-]{2,20}$/D', $o['sigla'])) { $sg = '<a href="' . e(pn_url_ficha($t['chave'], $o['sigla'], false, 'c-con')) . '">' . $sg . '</a>'; }
            $orgHtml[] = '<span' . ($cit ? ' class="orgao-citado" aria-current="true"' : '') . '>' . $sg
                . ($nomeO !== '' && mb_strtolower($nomeO) !== mb_strtolower($o['sigla']) ? ' <span class="apoio">' . e($nomeO) . '</span>' : '') . ($como !== '' ? ' <span class="apoio">' . e($como) . '</span>' : '') . ' (' . $o['n'] . ')</span>';
        }
        $mais = count($t['orgaos']) - 12;
        $orgTxt = $org ? implode(', ', $org) . ($mais > 0 ? ' e mais ' . $mais : '') : 'nenhum contrato lido no Diário nem no SIGA';
        $orgH = $orgHtml ? implode(' · ', $orgHtml) . ($mais > 0 ? ' · <span class="apoio">e mais ' . $mais . '</span>' : '') : e($orgTxt);
        $val = $t['valor'] !== null && $t['n_siga'] > 0 ? 'R$ ' . number_format($t['valor'], 2, ',', '.') . ' em ' . $pl($t['n_siga'], 'contrato', 'contratos') . ' no SIGA' : 'sem valor no SIGA';
        $fat = $t['n_fatores'] ? $pl($t['n_fatores'], 'fator', 'fatores') : 'nenhum fator';
        $vin = $t['n_vinc'] ? $pl($t['n_vinc'], 'vínculo', 'vínculos') . ' com outras contratadas' : 'nenhum vínculo com outras contratadas';
        $ver = $t['links'] ? ' (ver)' : '';   // "(ver)" só onde há para onde ir
        $leit = $t['leitura'] ?? null;   // a leitura do caso (etapa 07) vê o que o score não vê: sem ela, "nenhum fator" contradiz um padrão
        $lt = $leit && in_array($leit['grau'], ['padrao', 'pista'], true)
            ? 'leitura do caso: ' . ($leit['grau'] === 'padrao' ? 'padrão' : 'pista') . ($leit['familias'] ? ' (' . implode(', ', $leit['familias']) . ')' : '') . ', ver etapa 07' : '';
        if ($lt !== '' && !$t['n_fatores']) { $fat = 'nenhum fator do score'; }
        $indHtml = ($t['n_fatores'] ? $lk($fat . $ver, '#c-fat') : e($fat)) . '; ' . ($t['n_vinc'] ? $lk($vin . $ver, '#c-vin') : e($vin));
        $indTxt = $fat . '; ' . $vin;
        if ($lt !== '') { $indTxt .= '; ' . $lt; $indHtml .= '; ' . ($t['links'] ? '<a href="#c-leitura">' . e($lt) . '</a>' : e($lt)); }
        [$tceTxt, $tceHtml] = pn_tcerj_linha($t);
        return [['Situação na Receita', $rec, e($rec)], ['Sanções', $sanTxt, $sanHtml], ['TCE-RJ', $tceTxt, $tceHtml], ['Órgãos contratantes', $orgTxt, $orgH],
            ['Valor contratado no Estado', $val, e($val)], ['Indícios', $indTxt, $indHtml]];
    }

    /** Medidas dos votos do TCE-RJ na ordem de exibição (a classificação é automática, pelo trecho do voto). */
    function pn_tcerj_medidas(): array
    {
        return ['pagamento' => 'Possível suspensão ou retenção de pagamento', 'debito' => 'Possível débito ou ressarcimento',
            'citacao' => 'Citada para defesa (apuração de débito)', 'multa' => 'Possível multa',
            'mencao' => 'Mencionada no documento', 'autora' => 'Empresa autora do pedido'];
    }

    /** Medidas que contam como "com medida" (contagem, resumo e linha copiada). */
    function pn_tcerj_com_medida(): array
    {
        return ['pagamento', 'debito', 'citacao', 'multa'];
    }

    /** Pagamento, débito, citação e multa primeiro, depois menção e autora; dentro de cada medida a ordem de entrada (já por data decrescente). */
    function pn_tcerj_ordenar(array $votos): array
    {
        $ordem = array_flip(array_keys(pn_tcerj_medidas()));
        usort($votos, static fn ($a, $b) => ($ordem[$a['medida']] ?? 9) <=> ($ordem[$b['medida']] ?? 9));   // usort é estável (PHP 8)
        return $votos;
    }

    /** Quantos votos citam o CNPJ e quantos têm medida (pagamento, débito, citação ou multa). */
    function pn_tcerj_contar(array $votos): array
    {
        return [count($votos), count(array_filter($votos, static fn ($v) => in_array($v['medida'], pn_tcerj_com_medida(), true)))];
    }

    /** A linha "TCE-RJ" do bloco da triagem: [texto puro, html]. Nunca diz "nenhuma decisão" sem consulta feita. */
    function pn_tcerj_linha(array $t): array
    {
        $tc = $t['tcerj'] ?? ['consulta' => null, 'votos' => []];
        $c = $tc['consulta'];
        [$n, $k] = pn_tcerj_contar($tc['votos']);
        $falhou = $c && $c['status'] === 'erro' ? '; última consulta falhou em ' . data_br($c['consultado_em']) . ', dados podem estar desatualizados' : '';
        $parcial = $c && $c['status'] === 'parcial' ? '; consulta parcial em ' . data_br($c['consultado_em']) . ', pode haver mais documentos' : '';
        if (!$c) { $txt = 'ainda não pesquisado no TCE-RJ (a busca é feita aos poucos; não significa que não haja processo)'; }
        elseif ($n > 0) {
            $procs = array_values(array_unique(array_map(static fn ($v) => (string) $v['processo'], array_filter($tc['votos'], static fn ($v) => in_array($v['medida'], pn_tcerj_com_medida(), true)))));
            $lista = implode(', ', array_slice($procs, 0, 5)) . (count($procs) > 5 ? ' e mais ' . (count($procs) - 5) : '');
            $txt = $n . ($n === 1 ? ' documento do TCE-RJ menciona' : ' documentos do TCE-RJ mencionam') . ' o CNPJ; '
                . ($k > 0 ? 'em ' . $k . ' a leitura automática indica possível medida (processos ' . $lista . '), a conferir no documento' : 'nenhum com medida identificada pela leitura automática')
                . $falhou . $parcial;
        }
        elseif ($falhou !== '' || $parcial !== '') { $txt = ltrim($falhou . $parcial, '; '); }
        else { $txt = 'nenhum voto cita o CNPJ'; }
        return [$txt, $t['links'] ? '<a href="#c-tce">' . e($txt) . '</a>' : e($txt)];
    }

    /** Link do PDF do voto no TCE-RJ ("indentificador" é como o site escreve). */
    function pn_tcerj_url(array $v): string
    {
        return 'https://www.tcerj.tc.br/documento-webapi-externo/api/documento/processo/' . (int) $v['numero'] . '/' . (int) $v['dv'] . '/' . (int) $v['ano']
            . '/indentificador/' . rawurlencode((string) $v['guid']);
    }

    function pn_tcerj_item(array $v): string
    {
        $dados = array_filter([(string) $v['orgao'], (string) $v['natureza'], $v['data'] ? data_br($v['data']) : '', trim((string) preg_replace('/\s*Relator:\s*\S+/', '', (string) $v['sessao'])),   // o relator vem à parte, logo depois
            !empty($v['relator']) ? 'relator ' . $v['relator'] : ''], static fn ($x) => $x !== '');
        return '<li><strong>' . e(pn_tcerj_medidas()[$v['medida']] ?? 'Mencionada no documento') . '</strong> <span class="apoio">' . e(implode(' · ', $dados)) . '</span>'
            . '<blockquote class="tcerj-trecho apoio">' . e((string) $v['trecho']) . '</blockquote>'
            . '<span class="apoio">Processo ' . e((string) $v['processo']) . ' · <a href="' . e(pn_tcerj_url($v)) . '">Voto (PDF)</a></span></li>';
    }

    /**
     * A seção "Decisões do TCE-RJ" da ficha. $resumo: só pagamento, débito e multa, até 5 (resumo de triagem). Sem resumo: tudo, com
     * os 5 primeiros visíveis e o resto recolhido, salvo na ficha completa. Contexto fora do score; a classificação é automática.
     */
    function pn_tcerj_secao(array $tc, bool $completa, bool $resumo): string
    {
        $c = $tc['consulta'];
        $votos = pn_tcerj_ordenar($tc['votos']);
        if ($resumo) { $votos = array_values(array_filter($votos, static fn ($v) => in_array($v['medida'], pn_tcerj_com_medida(), true))); }
        $quando = $c ? data_br($c['consultado_em']) : '';
        $h = '<section class="painel" aria-labelledby="c-tce"><h2 id="c-tce">Decisões do TCE-RJ' . ($c ? ' <span class="apoio">(' . count($votos) . ')</span>' : '') . '</h2>';
        if (!$c) {
            [$feitas, $univ] = $tc['progresso'] ?? [null, null];
            return $h . '<p class="apoio">O painel procura o CNPJ nos votos e decisões publicados pelo TCE-RJ, uma empresa por vez, num lote diário. Esta empresa ainda não foi pesquisada'
                . ($univ ? '; até agora ' . number_format($feitas, 0, ',', '.') . ' de ' . number_format($univ, 0, ',', '.') . ' empresas foram pesquisadas' : '')
                . '. Isso não significa que não haja processo. Enquanto isso, a consulta pode ser feita à mão no <a href="https://www.tcerj.tc.br">site do TCE-RJ</a> (pesquisa de processos).</p></section>';
        }
        if ($c['status'] === 'parcial') {
            $h .= '<p class="aviso" role="note">Consulta ao TCE-RJ incompleta em ' . e($quando) . ': pode haver mais documentos.</p>';
        }
        if ($c['status'] === 'erro') {
            $h .= '<p class="aviso" role="note">Última consulta ao TCE-RJ falhou em ' . e($quando) . '; os dados podem estar desatualizados.</p>';
        }
        if ($votos) {
            [$vis, $resto] = pn_dividir($votos, $resumo ? 5 : ($completa ? PHP_INT_MAX : 5));
            $h .= '<ul class="lista' . ($resumo ? ' lista--fina' : '') . '">' . implode('', array_map('pn_tcerj_item', $vis)) . '</ul>';
            if ($resto && !$resumo) {
                $h .= '<details class="mais"><summary>Ver os outros ' . count($resto) . '</summary><ul class="lista">' . implode('', array_map('pn_tcerj_item', $resto)) . '</ul></details>';
            } elseif ($resto) {
                $h .= '<p class="apoio">Mais ' . count($resto) . ' na ficha completa.</p>';
            }
        } elseif (in_array($c['status'], ['ok', 'parcial'], true)) {
            $h .= '<p class="apoio">' . ($resumo && $tc['votos']
                ? 'Nenhum documento do TCE-RJ com medida identificada pela leitura automática (' . count($tc['votos']) . ' mencionam o CNPJ; veja a ficha completa)'
                : 'Nenhum voto do TCE-RJ cita este CNPJ') . ' (consultado em ' . e($quando) . ').</p>';
        }
        return $h . '<p class="apoio">Classificação automática pelo trecho do voto: confira no PDF. Cautelar não é condenação; citação não é culpa. Fora do score. A ausência de medida do TCE-RJ não atesta regularidade: o Tribunal decide com seus próprios limites, e a decisão pode ser revista.</p>'
            . '<p class="apoio">Consultado no TCE-RJ em ' . e($quando) . '.</p></section>';
    }

    /** "Contratos com SIGLA: N" ou a frase de nenhum contrato; vazio sem órgão citado. */
    function pn_triagem_citado(array $t, int $n): string
    {
        if ($t['orgao'] === '') { return ''; }
        return $n > 0 ? 'Contratos com ' . $t['orgao'] . ': ' . $n : 'Nenhum contrato com ' . $t['orgao'] . ' nesta ficha (Diário desde 2019, SIGA desde 2011)';
    }

    /** O bloco "Para a triagem" da ficha. */
    function pn_bloco_triagem(array $t, int $nCitado): string
    {
        $h = '<section class="painel triagem" aria-labelledby="c-tri"><h2 id="c-tri">Para a triagem</h2>';
        if ($t['orgao'] !== '') {
            $h .= '<p class="triagem__citado"><strong>' . e(pn_triagem_citado($t, $nCitado)) . '</strong>'
                . ($t['links'] ? ' · <a href="' . e(pn_url_ficha($t['chave'], '', false, 'c-tri')) . '">limpar</a>' : '') . '</p>';
        }
        $h .= '<dl class="dados">';
        foreach (pn_triagem_linhas($t) as [$rot, , $html]) { $h .= '<dt>' . e($rot) . '</dt><dd>' . $html . '</dd>'; }
        return $h . '</dl><p class="apoio">Os volumes vêm de bases diferentes: o SIGA (Portal de Compras) cobre contratos desde 2011; o Diário cobre publicações desde 2019. Um mesmo contrato pode aparecer nas duas, e a contagem de contratos do SIGA não é a de publicações do Diário. Siglas do Diário e do SIGA podem ter grafias diferentes; o nome por extenso é que permite comparar.</p>'
            . '<p class="apoio">O que esta ficha não mostra: autos do SEI, pagamentos (SIAFE-Rio), propostas perdedoras, contratos de municípios e da União.'
            . ($t['links'] ? ' <a href="#c-nao">Ver detalhes</a>' : '') . '</p></section>';
    }

    /**
     * Empresas do acervo (Diário e SIGA) que casam com a busca e NÃO estão na fila: a fila descarta quem não tem fator.
     * Nome (3 caracteres ou mais) ou CNPJ (8 dígitos ou mais, vale a raiz). Só CNPJ de 14 dígitos do SIGA: CPF nunca sai daqui.
     * @param array<string,mixed> $naFila  raízes de TODOS os itens da fila (chaves)
     * @return list<array{nome:string,nn:string,cnpj:?string,raiz:?string,origem:string,n:int,ultima:?string,ente:bool}>
     */
    function pn_acervo(string $q, array $naFila): array
    {
        $dig = preg_replace('/\D/', '', $q);
        $porCnpj = strlen($dig) >= 8;
        if (!$porCnpj && mb_strlen($q) < 3) { return []; }
        // Palavras em qualquer ordem (Empresas::palavrasBusca): cada uma tem de aparecer no nome. A colação do banco ignora o acento.
        $nomes = [];
        foreach (Empresas::palavrasBusca($q) as $i => $w) { $nomes['n' . $i] = '%' . addcslashes($w, '%_\\') . '%'; }
        $ondeDiario = implode(' AND ', array_map(static fn ($k) => 'e.nome LIKE :' . $k, array_keys($nomes))) ?: '1 = 0';
        $ondeSiga = implode(' AND ', array_map(static fn ($k) => 'fornecedor LIKE :' . $k, array_keys($nomes))) ?: '1 = 0';
        $k = "COALESCE(LEFT(COALESCE(e.cnpj, r.cnpj), 8), CONCAT('n:', e.nome_normalizado))";
        // Mesmo casamento de Empresas::porProcesso: o CNPJ do texto, ou o da razão social (menos o aproximado).
        $diario = Banco::todos('SELECT ' . $k . ' AS k, MIN(e.nome) AS nome, MIN(e.nome_normalizado) AS nn, MIN(COALESCE(e.cnpj, r.cnpj)) AS cnpj,'
            . ' COUNT(DISTINCT e.ato_id) AS n, MAX(a.data_pub) AS ultima FROM contratacao_empresa e JOIN atos a ON a.id = e.ato_id'
            . " LEFT JOIN empresa_cnpj_razao r ON r.nome_normalizado = e.nome_normalizado AND e.cnpj IS NULL AND r.origem <> 'aproximada'"
            . ' WHERE ' . ($porCnpj ? '(e.cnpj LIKE :c1 OR r.cnpj LIKE :c2)' : $ondeDiario)
            . ' GROUP BY ' . $k . ' ORDER BY ultima DESC LIMIT 200',   // folga: as da fila saem depois e sobram até 30
            $porCnpj ? ['c1' => substr($dig, 0, 8) . '%', 'c2' => substr($dig, 0, 8) . '%'] : $nomes);
        $itens = [];
        $vistas = $naFila;
        // Quem tem o termo inteiro no nome vem primeiro (antes do corte de 30), depois quem só casa palavra por palavra.
        if (!$porCnpj) { $diario = Empresas::trechoPrimeiro($diario, $q, static fn ($l) => $l['nome']); }
        foreach ($diario as $l) {
            $raiz = $l['cnpj'] ? substr((string) $l['cnpj'], 0, 8) : null;
            if ($raiz !== null && isset($vistas[$raiz])) { continue; }
            if ($raiz !== null) { $vistas[$raiz] = 1; }
            $itens[] = ['nome' => (string) $l['nome'], 'nn' => (string) $l['nn'], 'cnpj' => $l['cnpj'] ?: null, 'raiz' => $raiz, 'origem' => 'Diário', 'n' => (int) $l['n'], 'ultima' => $l['ultima'], 'ente' => false];
            if (count($itens) >= 30) { break; }
        }
        $siga = Banco::todos('SELECT LEFT(cnpj, 8) AS raiz, MIN(fornecedor) AS nome, MIN(cnpj) AS cnpj, COUNT(*) AS n, MAX(data_contratacao) AS ultima FROM siga_contrato'
            . ' WHERE CHAR_LENGTH(cnpj) = 14 AND ' . ($porCnpj ? 'cnpj LIKE :c' : $ondeSiga)
            . ' GROUP BY LEFT(cnpj, 8) ORDER BY ultima DESC LIMIT 200', $porCnpj ? ['c' => substr($dig, 0, 8) . '%'] : $nomes);
        $doSiga = 0;
        if (!$porCnpj) { $siga = Empresas::trechoPrimeiro($siga, $q, static fn ($l) => $l['nome']); }
        foreach ($siga as $l) {
            if (isset($vistas[$l['raiz']]) || !preg_match('/^[A-Za-z0-9]{12}\d{2}$/D', (string) $l['cnpj']) || $doSiga >= 30) { continue; }
            $vistas[$l['raiz']] = 1;
            $doSiga++;
            $itens[] = ['nome' => (string) $l['nome'], 'nn' => '', 'cnpj' => (string) $l['cnpj'], 'raiz' => (string) $l['raiz'], 'origem' => 'só no SIGA', 'n' => (int) $l['n'], 'ultima' => $l['ultima'], 'ente' => false];
        }
        $raizes = array_values(array_filter(array_column($itens, 'raiz')));
        if ($raizes) {
            $entes = array_column(Banco::todos("SELECT raiz FROM empresa_receita WHERE natureza LIKE '1%' AND raiz IN (" . implode(',', array_fill(0, count($raizes), '?')) . ')', $raizes), 'raiz');
            foreach ($itens as &$i) { $i['ente'] = $i['raiz'] !== null && in_array($i['raiz'], $entes, true); }
            unset($i);
        }
        return $porCnpj ? $itens : Empresas::trechoPrimeiro($itens, $q, static fn ($i) => $i['nome']);
    }

    /**
     * Sanções de EMPRESAS (só CNPJ de 14 dígitos) que casam com a busca e cuja raiz não está na fila nem na lista do acervo: a empresa pode
     * ter sido punida sem nunca ter contrato lido no Diário nem no SIGA. CEIS e CNEP (sancao_federal, só tipo J) e SIGA (siga_sancao).
     * Pessoa física nunca entra: nem nome nem CPF. Nome com as mesmas palavras da busca do acervo; CNPJ vale a raiz (8 dígitos).
     * @param array<string,mixed> $fora  raízes a não repetir (fila e acervo), como chaves
     * @return array{linhas: list<array<string,mixed>>, total: int, mais: bool}
     */
    function pn_sancoes_fora(string $q, array $fora): array
    {
        $vazio = ['linhas' => [], 'total' => 0, 'mais' => false];
        $dig = preg_replace('/\D/', '', $q);
        $porCnpj = strlen($dig) >= 8;
        if (!$porCnpj && mb_strlen(trim($q)) < 3) { return $vazio; }
        $p = [];
        if ($porCnpj) { $onde = 'cnpj LIKE :r'; $p['r'] = substr($dig, 0, 8) . '%'; $ondeSiga = $onde; $pSiga = $p; }
        else {
            $a = $b = []; $pFed = $pSiga = [];
            foreach (Empresas::palavrasBusca($q) as $i => $w) {
                $a[] = 'nome_normalizado LIKE :n' . $i; $b[] = 'fornecedor LIKE :n' . $i;
                $pFed['n' . $i] = $pSiga['n' . $i] = '%' . addcslashes($w, '%_\\') . '%';
            }
            $onde = implode(' AND ', $a); $ondeSiga = implode(' AND ', $b); $p = $pFed;
        }
        $linhas = [];
        // CNPJ de 14 dígitos (CPF tem 11); 400 por fonte é folga para as raízes já listadas saírem e sobrarem 30.
        $cnpj14 = static fn ($c): bool => (bool) preg_match('/^[A-Za-z0-9]{12}\d{2}$/D', (string) $c);
        foreach (Banco::todos("SELECT * FROM sancao_federal WHERE tipo_pessoa = 'J' AND CHAR_LENGTH(cnpj) = 14 AND " . $onde . ' LIMIT 400', $p) as $s) {
            if (!$cnpj14($s['cnpj']) || isset($fora[substr((string) $s['cnpj'], 0, 8)])) { continue; }
            $f = Empresas::sancaoFederal($s);
            $linhas[] = ['nome' => (string) $s['nome'], 'cnpj' => (string) $s['cnpj'], 'fonte' => (string) $s['cadastro'], 'tipo' => (string) $f['tipo'], 'orgao' => (string) $f['orgao'],
                'inicio' => $s['inicio'], 'fim' => $s['fim'], 'vigente' => (bool) $f['vigente'], 'processo' => (string) $s['processo']];
        }
        foreach (Banco::todos('SELECT * FROM siga_sancao WHERE CHAR_LENGTH(cnpj) = 14 AND ' . $ondeSiga . ' LIMIT 400', $pSiga) as $s) {
            if (!$cnpj14($s['cnpj']) || isset($fora[substr((string) $s['cnpj'], 0, 8)])) { continue; }
            $linhas[] = ['nome' => (string) $s['fornecedor'], 'cnpj' => (string) $s['cnpj'], 'fonte' => 'Portal de Compras', 'tipo' => Empresas::tipoSancao((string) $s['enquadramento']),
                'orgao' => (string) $s['orgao'], 'inicio' => $s['inicio'] ?: $s['efetivacao'], 'fim' => $s['fim'], 'vigente' => Empresas::sancaoVigente($s), 'processo' => (string) $s['processo']];
        }
        // Vigentes primeiro, depois as mais recentes; o termo inteiro no nome antes de tudo (mesma regra da fila).
        usort($linhas, static fn ($x, $y) => [(int) $y['vigente'], (string) $y['inicio']] <=> [(int) $x['vigente'], (string) $x['inicio']]);
        if (!$porCnpj) { $linhas = Empresas::trechoPrimeiro($linhas, $q, static fn ($l) => $l['nome']); }
        return ['linhas' => array_slice($linhas, 0, 30), 'total' => count($linhas), 'mais' => count($linhas) > 30];
    }

    /** A seção "Sanções de empresas fora do acervo". */
    function pn_lista_sancoes_fora(array $r): string
    {
        $h = '<ul class="lista lista--blocos">';
        foreach ($r['linhas'] as $l) {
            $h .= '<li><strong>' . e($l['nome']) . '</strong> <span class="apoio">' . e(Empresas::cnpjFormatado($l['cnpj'])) . ' · ' . e($l['fonte']) . ' · ' . e($l['tipo'] ?: 'sanção')
                . ($l['orgao'] !== '' ? ' · ' . Texto::exibir((string) $l['orgao']) : '') . ' · ' . ($l['inicio'] ? 'de ' . e(data_br($l['inicio'])) : 'início não informado') . ($l['fim'] ? ' a ' . e(data_br($l['fim'])) : ', sem data de fim')
                . ($l['processo'] !== '' ? ' · processo ' . e($l['processo']) : '') . '</span> '
                . ($l['vigente'] ? '<span class="selo">vigente hoje</span>' : '<span class="apoio">não vigente hoje</span>') . '</li>';
        }
        return $h . '</ul>' . ($r['mais'] ? '<p class="apoio">Mostrando as 30 primeiras de ' . $r['total'] . ' sanções' . ($r['total'] >= 400 ? ' ou mais' : '') . '. Refine pelo nome completo ou pelo CNPJ.</p>' : '');
    }

    /**
     * "Você quis dizer": nomes do acervo parecidos com o termo, para quando a busca não achou nada. Cada palavra do termo tem de estar
     * no nome (como trecho) ou, com 5 letras ou mais, a menos de 3 edições de alguma palavra do nome; pelo menos uma tem de ser aproximada.
     * Os nomes distintos (Diário e SIGA) ficam em cache, que muda com a última edição, os contratos do SIGA e as empresas do Diário.
     * @return list<array{nome: string, cnpj: ?string, nn: string}>
     */
    function pn_sugestoes(string $q): array
    {
        $palavras = Empresas::palavrasBusca($q);
        if (!$palavras) { return []; }
        $chave = 'sugestoes-' . substr(sha1(Banco::valor("SELECT CONCAT(COUNT(*), '-', COALESCE(MAX(codigo), 0)) FROM siga_contrato") . '-' . Banco::valor('SELECT COUNT(*) FROM contratacao_empresa')), 0, 10);
        $nomes = Interno::emCache($chave, static function (): array {
            $dados = [];
            foreach (Banco::todos('SELECT nome_normalizado AS nn, MIN(nome) AS nome, MIN(LEFT(cnpj, 8)) AS raiz FROM contratacao_empresa GROUP BY nome_normalizado') as $l) {
                $dados[(string) $l['nn']] = [(string) $l['nome'], $l['raiz'] ?: null];
            }
            foreach (Banco::todos('SELECT nome_normalizado AS nn, MIN(fornecedor) AS nome, MIN(LEFT(cnpj, 8)) AS raiz FROM siga_contrato WHERE CHAR_LENGTH(cnpj) = 14 GROUP BY nome_normalizado') as $l) {
                $dados[(string) $l['nn']] ??= [(string) $l['nome'], (string) $l['raiz']];
            }
            return $dados;
        });
        $melhores = [];
        foreach ($nomes as $nn => [$nome, $raiz]) {
            $ws = preg_split('/\s+/u', Empresas::semAcento((string) $nn)) ?: [];
            $custo = 0; $aprox = false;
            foreach ($palavras as $p) {
                $melhor = null;
                foreach ($ws as $w) {
                    if (str_contains($w, $p)) { $melhor = 0; break; }
                    if (strlen($p) >= 5 && strlen($w) >= 4 && abs(strlen($w) - strlen($p)) <= 2) {
                        $d = levenshtein($p, $w);
                        if ($d <= 2 && ($melhor === null || $d < $melhor)) { $melhor = $d; }
                    }
                }
                if ($melhor === null) { continue 2; }
                $custo += $melhor; $aprox = $aprox || $melhor > 0;
            }
            if ($aprox) { $melhores[$nn] = [$custo, $nome, $raiz]; }
        }
        uasort($melhores, static fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $saida = []; $raizes = [];
        foreach ($melhores as $nn => [, $nome, $raiz]) {
            if ($raiz !== null && isset($raizes[$raiz])) { continue; }
            if ($raiz !== null) { $raizes[$raiz] = 1; }
            $saida[] = ['nome' => $nome, 'cnpj' => $raiz, 'nn' => (string) $nn];
            if (count($saida) >= 5) { break; }
        }
        return $saida;
    }

    function pn_lista_sugestoes(array $sugestoes): string
    {
        if (!$sugestoes) { return ''; }
        $h = '<p><strong>Você quis dizer:</strong></p><ul class="lista lista--blocos">';
        foreach ($sugestoes as $s) { $h .= '<li>' . pn_link_empresa($s['nome'], $s['cnpj'], $s['nn']) . '</li>'; }
        return $h . '</ul>';
    }

    /** Link do painel (com CNPJ) ou da ficha pública (sem: o painel só aceita dígitos). */
    function pn_link_empresa(string $nome, ?string $cnpj, string $nn): string
    {
        $href = $cnpj ? '/painel/empresa/' . rawurlencode(substr($cnpj, 0, 8)) : Empresas::endereco(['cnpj' => null, 'nome_normalizado' => $nn]);
        return '<a href="' . e($href) . '"><strong>' . e($nome) . '</strong></a>';
    }

    /** A lista "No acervo, sem indício na fila". */
    function pn_lista_acervo(array $itens): string
    {
        $h = '<ul class="lista lista--blocos">';
        foreach ($itens as $i) {
            $h .= '<li>' . pn_link_empresa($i['nome'], $i['cnpj'], $i['nn'])
                . ($i['ente'] ? ' <span class="selo">administração pública: fora da fila por regra</span>' : '')
                . ' <span class="apoio">' . ($i['cnpj'] ? e(Empresas::cnpjFormatado($i['cnpj'])) : 'sem CNPJ') . ' · ' . e($i['origem']) . ' · '
                . $i['n'] . ($i['origem'] === 'Diário' ? ($i['n'] === 1 ? ' publicação' : ' publicações') : ($i['n'] === 1 ? ' contrato' : ' contratos'))
                . ($i['ultima'] ? ' · última em ' . e(data_br($i['ultima'])) : '') . '</span></li>';
        }
        return $h . '</ul>';
    }

    /** O resultado da busca por processo (Empresas::porProcesso): Diário e SIGA, com o nível quando a raiz está na fila. */
    function pn_resultado_processo(array $r, array $filaPorRaiz): string
    {
        if ($r['curto']) { return '<p>Digite o número do processo com pelo menos 8 dígitos.</p>'; }
        $nivel = static fn (?string $cnpj): string => $cnpj && isset($filaPorRaiz[substr($cnpj, 0, 8)]) ? pn_nivel((string) $filaPorRaiz[substr($cnpj, 0, 8)]['nivel']) : '<span class="apoio">sem indício na fila</span>';
        $h = '<h2>Processo ' . Contratacoes::processoHtml($r['numero']) . '</h2>';
        if (!$r['diario'] && !$r['siga']) {
            return $h . '<p>Nenhuma empresa neste processo no Diário (contratos e licitações a partir de 2019) nem no SIGA.</p>';
        }
        if ($r['diario']) {
            $h .= '<h3>No Diário (' . count($r['diario']) . ')</h3><ul class="lista lista--blocos">';
            foreach ($r['diario'] as $x) {
                $h .= '<li>' . pn_link_empresa($x['nome'], $x['cnpj'], $x['nome_normalizado']) . ' <span class="apoio">' . e(implode(', ', $x['papeis'])) . ' · '
                    . ($x['cnpj'] ? e(Empresas::cnpjFormatado($x['cnpj'])) : 'sem CNPJ') . ' · <a href="' . e(portal('/ato/' . rawurlencode((string) $x['ato_id']))) . '">publicação de ' . e(data_br($x['data_pub'])) . '</a></span> '
                    . $nivel($x['cnpj']) . '</li>';
            }
            $h .= '</ul>';
        }
        if ($r['siga']) {
            $h .= '<h3>No Portal de Compras (SIGA) (' . count($r['siga']) . ')</h3><ul class="lista lista--blocos">';
            foreach ($r['siga'] as $x) {
                $h .= '<li>' . pn_link_empresa((string) $x['fornecedor'], $x['cnpj'], '') . ' <span class="apoio">' . e(Empresas::cnpjFormatado($x['cnpj'])) . '</span> ' . $nivel($x['cnpj']) . '</li>';
            }
            $h .= '</ul>';
        }
        return $h;
    }

    /** Texto sem acento, minúsculo, para a busca. */
    function pn_limpo(string $s): string
    {
        return Empresas::semAcento($s);
    }
}
