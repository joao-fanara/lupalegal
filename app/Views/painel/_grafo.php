<?php
/**
 * Grafo de relações da empresa (ficha do painel): SVG desenhado no servidor, layout radial determinístico, sem física, sem JavaScript
 * para desenhar, sem style="" nem script inline (a CSP bloqueia); forma e cor por classe, posição por atributo geométrico.
 *
 * Anéis: sócios (r 100) e vinculadas (r 205) na metade de cima; órgãos e sanções (r 295) na de baixo, cada tipo no seu setor.
 * Sócio que é o elo de uma vinculada vira sócio -> empresa e sócio -> vinculada. Nunca CPF: só o nome, que o painel já mostra.
 * Candidatos dos indícios de doação eleitoral (A, B e D), até 4, no anel r 205 de 405 a 470 graus (sócios e vinculadas encolhem para 250..400);
 * sem candidatos o desenho é o de sempre.
 */
declare(strict_types=1);

const PG_CX = 480, PG_CY = 260, PG_L = 960, PG_A = 600;
const PG_TIPOS = ['socio' => 'sócio em comum', 'sociedade' => 'sociedade', 'endereco' => 'mesmo endereço', 'telefone' => 'mesmo telefone', 'email' => 'mesmo e-mail'];

if (!function_exists('pn_grafo_empresa')) {
    /** Posições (x, y) de $n nós no setor $a0..$a1 (graus, a partir do topo, sentido horário) do raio $r. */
    function pn_grafo_pos(int $n, float $a0, float $a1, float $r): array
    {
        $saida = [];
        for ($i = 0; $i < $n; $i++) {
            $a = deg2rad($a0 + ($a1 - $a0) * ($i + .5) / max($n, 1));
            $saida[] = [round(PG_CX + $r * sin($a), 1), round(PG_CY - $r * cos($a), 1)];
        }
        return $saida;
    }

    /**
     * Posições de $n nós em coluna na metade de baixo ($lado 1 direita, -1 esquerda): y em passos iguais de $y0 a $y1 (no máximo 44 px), x no
     * círculo de raio $r e nunca a menos de 70 px do eixo. No setor em arco, os nós perto do eixo vertical ficavam lado a lado e os rótulos de
     * duas linhas se cobriam; em coluna, cada rótulo tem a sua faixa de altura e cresce para fora.
     */
    function pn_grafo_coluna(int $n, int $lado, float $y0, float $y1, float $r): array
    {
        $passo = $n > 1 ? min(44.0, ($y1 - $y0) / ($n - 1)) : 0.0;
        $saida = [];
        for ($i = 0; $i < $n; $i++) {
            $dy = $y0 + $passo * $i - PG_CY;
            $saida[] = [round(PG_CX + $lado * max(70.0, sqrt(max(0.0, $r * $r - $dy * $dy))), 1), round(PG_CY + $dy, 1)];
        }
        return $saida;
    }

    function pn_grafo_num(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }

    /** Forma do nó centrada em (x, y): alto triângulo, médio losango, baixo círculo; sem nível, círculo neutro. */
    function pn_grafo_forma(string $tipo, float $x, float $y, float $r, string $cls): string
    {
        $f = 'pn_grafo_num';
        $c = 'g-forma ' . $cls;
        if ($tipo === 'alto') { return '<polygon class="' . $c . '" points="' . $f($x) . ',' . $f($y - $r * 1.15) . ' ' . $f($x + $r * 1.1) . ',' . $f($y + $r * .85) . ' ' . $f($x - $r * 1.1) . ',' . $f($y + $r * .85) . '"/>'; }
        if ($tipo === 'sancao') { return '<polygon class="' . $c . '" points="' . $f($x - $r) . ',' . $f($y - $r * .8) . ' ' . $f($x + $r) . ',' . $f($y - $r * .8) . ' ' . $f($x) . ',' . $f($y + $r * 1.1) . '"/>'; }
        if ($tipo === 'medio') { return '<polygon class="' . $c . '" points="' . $f($x) . ',' . $f($y - $r * 1.2) . ' ' . $f($x + $r * 1.2) . ',' . $f($y) . ' ' . $f($x) . ',' . $f($y + $r * 1.2) . ' ' . $f($x - $r * 1.2) . ',' . $f($y) . '"/>'; }
        if ($tipo === 'candidato') { $a = $r * .87; return '<polygon class="' . $c . '" points="' . $f($x) . ',' . $f($y - $r) . ' ' . $f($x + $a) . ',' . $f($y - $r / 2) . ' ' . $f($x + $a) . ',' . $f($y + $r / 2) . ' ' . $f($x) . ',' . $f($y + $r) . ' ' . $f($x - $a) . ',' . $f($y + $r / 2) . ' ' . $f($x - $a) . ',' . $f($y - $r / 2) . '"/>'; }
        if ($tipo === 'orgao') { return '<rect class="' . $c . '" x="' . $f($x - $r) . '" y="' . $f($y - $r) . '" width="' . $f($r * 2) . '" height="' . $f($r * 2) . '"/>'; }
        if ($tipo === 'tomada') {
            $pts = [];
            for ($i = 0; $i < 5; $i++) {
                $a = deg2rad(-90 + $i * 72);
                $pts[] = $f($x + $r * cos($a)) . ',' . $f($y + $r * sin($a));
            }
            return '<polygon class="' . $c . '" points="' . implode(' ', $pts) . '"/>';
        }
        if ($tipo === 'beneficio') {
            return '<rect class="' . $c . '" x="' . $f($x - $r * 1.25) . '" y="' . $f($y - $r * .7)
                . '" width="' . $f($r * 2.5) . '" height="' . $f($r * 1.4) . '" rx="' . $f($r * .35) . '"/>';
        }
        return '<circle class="' . $c . '" cx="' . $f($x) . '" cy="' . $f($y) . '" r="' . $f($r) . '"/>';
    }

    function pn_grafo_corta(string $s, int $n): string
    {
        return mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n - 1)) . '…' : $s;
    }

    /** Rótulo ao lado do nó: para fora do centro; perto do eixo vertical, centrado acima ou abaixo. */
    function pn_grafo_rotulo(string $texto, float $x, float $y, float $r, int $linha = 0, bool $sub = false): string
    {
        $dx = $x - PG_CX;
        if (abs($dx) < 24) { $ancora = 'middle'; $tx = $x; $ty = $y + ($y < PG_CY ? -$r - 8 : $r + 18); }
        else { $ancora = $dx > 0 ? 'start' : 'end'; $tx = $x + ($dx > 0 ? $r + 7 : -$r - 7); $ty = $y + 5; }
        return '<text class="g-rot' . ($sub ? ' g-rot--sub' : '') . '" x="' . round($tx, 1) . '" y="' . round($ty + $linha, 1) . '" text-anchor="' . $ancora . '">' . e($texto) . '</text>';
    }

    /**
     * Um candidato por (ano, nome) a partir dos indícios com 'grafo' (A, B, D); mesma ordem dos indícios. Fundir A e B do mesmo candidato:
     * doadores e órgãos em união, pj se algum disse, valor o maior (o do A inclui o da empresa; o do B só os sócios). Chaves de doadores = nomePessoa.
     */
    function pn_grafo_candidatos(array $doacoes): array
    {
        $saida = [];
        foreach ($doacoes as $d) {
            $g = $d['grafo'] ?? null;
            if (!is_array($g) || !in_array($d['codigo'] ?? '', ['A', 'B', 'D'], true)) { continue; }
            $k = $g['ano'] . '|' . Empresas::nomePessoa((string) $g['candidato']);
            $c = $saida[$k] ?? ['nome' => (string) $g['candidato'], 'cargo' => (string) $g['cargo'], 'ano' => (int) $g['ano'], 'codigos' => [], 'doadores' => [], 'proprios' => [], 'pj' => false, 'valor' => 0.0, 'orgaos' => [], 'pastas' => []];
            $c['codigos'][$d['codigo']] = $d['codigo'];
            foreach ((array) $g['doadores'] as $nome) { $c[!empty($g['proprio']) ? 'proprios' : 'doadores'][Empresas::nomePessoa((string) $nome)] = (string) $nome; }
            $c['pj'] = $c['pj'] || !empty($g['pj']);
            $c['valor'] = max($c['valor'], (float) $g['valor']);
            $c['orgaos'] = array_values(array_unique(array_merge($c['orgaos'], array_map('strval', (array) $g['orgaos']))));
            $c['pastas'] = array_values(array_unique(array_merge($c['pastas'], array_map('strval', (array) $g['pastas']))));
            $saida[$k] = $c;
        }
        foreach ($saida as &$c) { ksort($c['codigos']); $c['codigos'] = array_values($c['codigos']); }
        return array_values($saida);
    }

    /** "3 vínculos, 1 sócio, 5 sanções, 6 órgãos" */
    function pn_grafo_resumo(int $vinc, int $soc, int $san, int $org): string
    {
        $p = static fn (int $n, string $um, string $mais): string => $n . ' ' . ($n === 1 ? $um : $mais);
        return $p($vinc, 'vínculo', 'vínculos') . ', ' . $p($soc, 'sócio', 'sócios') . ', ' . $p($san, 'sanção', 'sanções') . ', ' . $p($org, 'órgão', 'órgãos');
    }

    /** Atributos do nó para o arrasto (grafo.js): id único no SVG e o centro do nó. */
    function pn_grafo_no(string $id, float $x, float $y): string
    {
        return ' data-no="' . $id . '" data-x="' . pn_grafo_num($x) . '" data-y="' . pn_grafo_num($y) . '"';
    }

    /**
     * Estado do desenho em curso: caixas dos nós (centro e meia-largura) e dos rótulos de aresta já postos. pn_grafo_empresa zera a cada SVG.
     * Os rótulos só pedem posição livre aqui; nada disso vai para o HTML.
     */
    function &pn_grafo_estado(): array
    {
        static $e = ['nos' => [], 'rot' => []];
        return $e;
    }

    /** Caixa [x0, y0, x1, y1] do rótulo de aresta com texto $texto, centrado em x, linha de base y (fonte de 12 px, ~5.9 px por letra). */
    function pn_grafo_caixa(float $x, float $y, string $texto): array
    {
        $w = mb_strlen($texto) * 5.9 + 4;
        return [$x - $w / 2, $y - 13, $x + $w / 2, $y + 5];
    }

    /**
     * Posição t (0..1) ao longo da aresta onde o rótulo não bate em outro rótulo nem em nó: tenta o t pedido e depois alterna para os dois
     * lados em passos de .1, só entre .15 e .85. Sem lugar livre devolve null e o rótulo fica oculto (o tipo segue no <title> e na legenda).
     */
    function pn_grafo_livre(float $x1, float $y1, float $x2, float $y2, float $t, string $texto): ?float
    {
        $est = &pn_grafo_estado();
        $cand = [$t];
        foreach ([1, 2, 3, 4, 5, 6] as $k) { $cand[] = $t - $k * .1; $cand[] = $t + $k * .1; }
        foreach ($cand as $c) {
            if ($c < .15 || $c > .85) { continue; }
            $c = round($c, 2);
            $b = pn_grafo_caixa($x1 + ($x2 - $x1) * $c, $y1 + ($y2 - $y1) * $c - 4, $texto);
            $bate = false;
            foreach ($est['rot'] as $o) { if ($b[0] < $o[2] && $b[2] > $o[0] && $b[1] < $o[3] && $b[3] > $o[1]) { $bate = true; break; } }
            if (!$bate) { foreach ($est['nos'] as [$nx, $ny, $nr]) { if ($b[0] < $nx + $nr && $b[2] > $nx - $nr && $b[1] < $ny + $nr && $b[3] > $ny - $nr) { $bate = true; break; } } }
            if (!$bate) { $est['rot'][] = $b; return $c; }
        }
        return null;
    }

    /** Linha entre dois nós, com rótulo opcional (o nome inteiro do tipo vai em <title>). O rótulo desliza pela aresta até um ponto livre. */
    function pn_grafo_aresta(float $x1, float $y1, float $x2, float $y2, string $cls, string $rotulo = '', string $titulo = '', float $t = .5, int $max = 26, string $de = '', string $para = ''): string
    {
        $oculto = false;
        if ($rotulo !== '') {
            $texto = pn_grafo_corta($rotulo, $max);
            $livre = pn_grafo_livre($x1, $y1, $x2, $y2, $t, $texto);
            if ($livre === null) { $oculto = true; } else { $t = $livre; }
        }
        $h = '<g class="g-ar-g" data-de="' . $de . '" data-para="' . $para . '" data-t="' . $t . '"><line class="g-aresta ' . $cls . '" x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '"'
            . ($oculto || ($rotulo === '' && $titulo !== '') ? '><title>' . e($titulo !== '' ? $titulo : $rotulo) . '</title></line>' : '/>');
        if ($rotulo !== '') {
            $h .= '<text class="g-ar' . ($oculto ? ' g-ar--oculto' : '') . '" x="' . round($x1 + ($x2 - $x1) * $t, 1) . '" y="' . round($y1 + ($y2 - $y1) * $t - 4, 1) . '" text-anchor="middle">'
                . e($texto) . ($titulo !== '' ? '<title>' . e($titulo) . '</title>' : '') . '</text>';
        }
        return $h . '</g>';
    }

    /**
     * @param array $empresa   ['raiz', 'nome', 'nivel' (alto|medio|baixo|null)]
     * @param array $socios    linhas de empresa_socio (usa só nome e qualificação)
     * @param array $vinculos  os da ficha: 'outra' [raiz, nome], 'tipos', 'detalhes', 'comuns', 'sucessao'
     * @param array $sancoes   'tipo', 'vigente', 'orgao'
     * @param array $orgaos    chave do órgão => quantidade de contratos
     * @param string $prefixo  prefixo dos ids de título e descrição (um por cópia do SVG na página)
     * @param bool $arrastavel marca o SVG com data-arrastavel (grafo.js só mexe nos que têm)
     * @param array $doacoes   indícios de Empresas::doacoes() (cada um com 'grafo'); só A, B e D entram, um nó por candidato (ano e nome)
     * @param bool $arrastavel marca o SVG com data-arrastavel (grafo.js só mexe nos que têm)
     * @param array $tomadas   TomadasContas::daEmpresa(): matérias de tomada de contas que citam a empresa por CNPJ, no anel direito
     * @param array $beneficios BeneficiosFiscais::paraGrafo(): nós de benefício/incentivo, no anel de cima quando existem
     */
    function pn_grafo_empresa(array $empresa, array $socios, array $vinculos, array $sancoes, array $orgaos, string $prefixo = 'gm', array $doacoes = [], bool $arrastavel = false, array $tomadas = [], array $beneficios = []): string
    {
        $niveis = [];
        if ($vinculos) { foreach (Empresas::riscosEmCache()['itens'] as $i) { $niveis[(string) $i['raiz']] = (string) $i['nivel']; } }
        $nivelDe = static fn (?string $n): string => isset(PN_NIVEIS[(string) $n]) ? (string) $n : 'neutro';
        arsort($orgaos);
        $nS = count($socios); $nV = count($vinculos); $nSan = count($sancoes); $nO = count($orgaos);

        // Até 6 sócios, 8 vinculadas, 8 órgãos e 6 sanções; o excedente vira um nó "+N" que ocupa a última vaga do tipo.
        $corte = static fn (array $itens, int $max): array => count($itens) <= $max ? [$itens, []] : [array_slice($itens, 0, $max - 1), array_slice($itens, $max - 1)];
        [$socV, $socX] = $corte(array_values($socios), 6);
        [$vinV, $vinX] = $corte(array_values($vinculos), 8);
        [$orgV, $orgX] = $corte(array_keys($orgaos), 8);
        [$sanV, $sanX] = $corte(array_values($sancoes), 6);

        [$candV, $candX] = $corte(pn_grafo_candidatos($doacoes), 4);
        $nT = count($tomadas);
        [$tomV, $tomX] = $corte(array_values($tomadas), 4);
        $nB = count($beneficios);
        [$benV, $benX] = $corte(array_values($beneficios), 4);
        $posS = pn_grafo_pos(count($socV) + ($socX ? 1 : 0), 250, $candV ? 400 : 470, 100);   // com candidatos, sócios e vinculadas ficam do lado esquerdo e de cima: o rótulo do sócio não entra no setor dos candidatos
        $posV = pn_grafo_pos(count($vinV) + ($vinX ? 1 : 0), 250, $candV ? 400 : 470, 205);
        $posC = pn_grafo_pos(count($candV) + ($candX ? 1 : 0), 405, 470, 205);
        $posO = pn_grafo_coluna(count($orgV) + ($orgX ? 1 : 0), 1, PG_CY + 80, PG_CY + 300, 295);
        $posSan = pn_grafo_coluna(count($sanV) + ($sanX ? 1 : 0), -1, PG_CY + 80, PG_CY + 300, 295);
        $posT = pn_grafo_pos(count($tomV) + ($tomX ? 1 : 0), 0, 100, 250);
        $posB = pn_grafo_pos(count($benV) + ($benX ? 1 : 0), 270, 450, 345);

        // Nós ocupados (centro, meia-largura): os rótulos de aresta não pousam em cima deles.
        $est = &pn_grafo_estado();
        $est = ['nos' => [[PG_CX, PG_CY, 32]], 'rot' => []];
        foreach ([$posS, $posV, $posC, $posO, $posSan, $posT, $posB] as $anel) { foreach ($anel as [$px, $py]) { $est['nos'][] = [$px, $py, 13]; } }
        unset($est);

        $arestas = ''; $nos = '';
        $mais = static fn (string $id, string $titulo, string $forma, float $r, string $rotulo, float $x, float $y): string
            => '<g class="g-no g-no--mais"' . pn_grafo_no($id, $x, $y) . '><title>' . e($titulo) . '</title>' . pn_grafo_forma($forma, $x, $y, $r, 'g-mais') . pn_grafo_rotulo($rotulo, $x, $y, $r) . '</g>';

        // Sócios: o nó e a aresta até a empresa; guardamos a posição para o elo com as vinculadas.
        $posNomeSocio = []; $posSocioN = [];
        foreach ($socV as $i => $s) {
            [$x, $y] = $posS[$i];
            $nome = (string) $s['nome'];
            $posNomeSocio[mb_strtoupper($nome)] = [$x, $y, 's' . $i];
            $posSocioN[Empresas::nomePessoa($nome)] = [$x, $y, 's' . $i];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--socio', '', '', .5, 26, 'c', 's' . $i);
            $nos .= '<g class="g-no g-no--socio"' . pn_grafo_no('s' . $i, $x, $y) . '><title>' . e($nome . ' · sócio ou administrador' . (!empty($s['qualificacao']) ? ' (' . $s['qualificacao'] . ')' : '')) . '</title>'
                . pn_grafo_forma('socio', $x, $y, 9, 'g-socio') . pn_grafo_rotulo(pn_grafo_corta($nome, $candV ? 12 : 16), $x, $y, 9, $i % 2 ? 14 : 0) . '</g>';
        }
        if ($socX) {
            [$x, $y] = $posS[count($socV)];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'sx');
            $nos .= $mais('sx', 'Mais ' . count($socX) . ' sócios: ' . implode('; ', array_map(static fn ($s) => (string) $s['nome'], $socX)), 'socio', 11, '+' . count($socX) . ' sócios', $x, $y);
        }

        // Vinculadas: pelo sócio em comum quando o nome dele aparece nos detalhes; senão aresta direta com o tipo do vínculo.
        foreach ($vinV as $i => $v) {
            [$x, $y] = $posV[$i];
            $raiz = (string) $v['outra'][0];
            $nome = (string) $v['outra'][1];
            $nivel = $nivelDe($niveis[$raiz] ?? null);
            $tipos = array_map(static fn ($t) => PG_TIPOS[$t] ?? (string) $t, (array) $v['tipos']);
            if (!empty($v['sucessao'])) { $tipos[] = 'possível sucessora'; }
            $elos = [];
            if (in_array('socio', (array) $v['tipos'], true)) {
                $texto = mb_strtoupper(implode(' ', (array) $v['detalhes']));
                foreach ($posNomeSocio as $n => $p) { if (mb_strpos($texto, $n) !== false) { $elos[] = $p; } }
            }
            $outros = array_values(array_filter($tipos, static fn ($t) => $t !== 'sócio em comum' || !$elos));
            foreach ($elos as $p) { $arestas .= pn_grafo_aresta($p[0], $p[1], $x, $y, 'g-aresta--elo', '', 'Sócio em comum', .5, 26, $p[2], 'v' . $i); }
            if ($outros) { $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--vinc', '', ucfirst(implode('; ', $outros)), .3, 26, 'c', 'v' . $i); }   // .3: entre o centro e o anel dos sócios, não em cima de um sócio
            $nos .= '<a class="g-no g-no--vinc"' . pn_grafo_no('v' . $i, $x, $y) . ' href="/painel/empresa/' . e($raiz) . '"><title>' . e($nome . ' · ' . ucfirst(implode('; ', $tipos)) . ' · abrir a ficha') . '</title>'
                . pn_grafo_forma($nivel, $x, $y, 13, 'g-n-' . $nivel) . pn_grafo_rotulo(pn_grafo_corta($nome, 22), $x, $y, 13)
                . pn_grafo_rotulo(pn_grafo_corta(implode(' · ', $tipos), 34), $x, $y, 13, 16, true) . '</a>';
        }
        if ($vinX) {
            [$x, $y] = $posV[count($vinV)];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'vx');
            $nos .= $mais('vx', 'Mais ' . count($vinX) . ' vínculos: ' . implode('; ', array_map(static fn ($v) => (string) $v['outra'][1], $vinX)), 'neutro', 13, '+' . count($vinX) . ' vínculos', $x, $y);
        }

        $posOrg = [];
        $siglas = array_count_values(array_map(static fn ($k) => Empresas::sigla((string) $k), $orgV));   // sigla repetida no desenho: o nome no lugar
        foreach ($orgV as $i => $k) {
            [$x, $y] = $posO[$i];
            $posOrg[(string) $k] = [$x, $y, 'o' . $i];
            $sg = Empresas::sigla((string) $k);   // sigla vazia ou "?": o nome do órgão no lugar, nunca "?"
            // Sem sigla, ou sigla que se repete no desenho: o nome, sem o "Secretaria de Estado de" que todas as pastas têm.
            $sg = in_array($sg, ['', '?'], true) || ($siglas[$sg] ?? 0) > 1
                ? pn_grafo_corta((string) preg_replace('/^Secretaria de Estado (?:d[aeo]s? )?/iu', '', Empresas::rotuloOrgao((string) $k)), 16) : pn_grafo_corta($sg, 10);
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'o' . $i);
            $nos .= '<g class="g-no g-no--orgao"' . pn_grafo_no('o' . $i, $x, $y) . '><title>' . e(Empresas::rotuloOrgao((string) $k) . ' · ' . (int) $orgaos[$k] . ' contrato(s) ou ata(s)') . '</title>'
                . pn_grafo_forma('orgao', $x, $y, 9, 'g-orgao') . pn_grafo_rotulo($sg, $x, $y, 9)
                . pn_grafo_rotulo((int) $orgaos[$k] === 1 ? '1 contrato ou ata' : (int) $orgaos[$k] . ' contratos ou atas', $x, $y, 9, 16, true) . '</g>';
        }
        if ($orgX) {
            [$x, $y] = $posO[count($orgV)];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'ox');
            $nos .= $mais('ox', 'Mais ' . count($orgX) . ' órgãos: ' . implode('; ', array_map(static fn ($k) => Empresas::rotuloOrgao((string) $k), $orgX)), 'orgao', 11, '+' . count($orgX) . ' órgãos', $x, $y);
        }

        foreach ($sanV as $i => $s) {
            [$x, $y] = $posSan[$i];
            $vig = !empty($s['vigente']);
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'n' . $i);
            $nos .= '<g class="g-no g-no--sancao"' . pn_grafo_no('n' . $i, $x, $y) . '><title>' . e((string) $s['tipo'] . ' · ' . (string) $s['orgao'] . ($vig ? ' · vigente' : ' · não vigente')) . '</title>'
                . pn_grafo_forma('sancao', $x, $y, 11, 'g-sancao' . ($vig ? '' : ' g-sancao--passada')) . pn_grafo_rotulo(pn_grafo_corta((string) $s['tipo'], 18), $x, $y, 11)
                . pn_grafo_rotulo($vig ? 'vigente' : 'não vigente', $x, $y, 11, 16, true) . '</g>';
        }
        if ($sanX) {
            [$x, $y] = $posSan[count($sanV)];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'nx');
            $nos .= $mais('nx', 'Mais ' . count($sanX) . ' sanções: ' . implode('; ', array_map(static fn ($s) => (string) $s['tipo'] . ' (' . (string) $s['orgao'] . ')', $sanX)), 'sancao', 11, '+' . count($sanX) . ' sanções', $x, $y);
        }

        // Candidatos dos indícios de doação: nó, arestas tracejadas das doações (sócio ou empresa -> candidato) e, no A, candidato -> órgão.
        foreach ($candV as $i => $c) {
            [$x, $y] = $posC[$i];
            $fontes = count($c['doadores']) + ($c['pj'] ? 1 : 0);
            $v = $c['valor'] > 0 ? 'R$ ' . number_format($c['valor'], 2, ',', '.') : '';
            $suf = $v === '' ? '' : ($fontes === 1 ? ' ' . $v : ' (total ' . $v . ')');
            $sem = [];
            foreach ($c['proprios'] as $n => $nomeSoc) {
                $p = $posSocioN[$n] ?? [PG_CX, PG_CY, 'c'];
                $arestas .= pn_grafo_aresta($p[0], $p[1], $x, $y, 'g-aresta--doacao', 'é o sócio (eleito)', 'Sócio que é o candidato eleito: ' . $nomeSoc, .35, 34, $p[2], 'd' . $i);
            }
            foreach ($c['doadores'] as $n => $nomeSoc) {
                if (isset($posSocioN[$n])) { $arestas .= pn_grafo_aresta($posSocioN[$n][0], $posSocioN[$n][1], $x, $y, 'g-aresta--doacao', 'doou' . $suf, $nomeSoc . ' doou a ' . $c['nome'], .62, 34, $posSocioN[$n][2], 'd' . $i); }
                else { $sem[] = $nomeSoc; }
            }
            if ($sem) { $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--doacao', (count($sem) === 1 ? 'sócio doou' : 'sócios doaram') . $suf, implode('; ', $sem) . ' (sócios fora do desenho) doaram a ' . $c['nome'], .45, 34, 'c', 'd' . $i); }
            if ($c['pj']) { $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--doacao', 'a empresa doou' . $suf, 'A própria empresa doou a ' . $c['nome'], .72, 34, 'c', 'd' . $i); }
            $rotOrg = $c['pastas'] ? 'chefiou a pasta' : 'contrato no mandato'; $primeiro = true;
            foreach ($c['orgaos'] as $k) {
                if (!isset($posOrg[$k])) { continue; }
                $arestas .= pn_grafo_aresta($x, $y, $posOrg[$k][0], $posOrg[$k][1], 'g-aresta--doacao', $primeiro ? $rotOrg : '', $rotOrg . ': ' . Empresas::rotuloOrgao($k), .5, 34, 'd' . $i, $posOrg[$k][2]);
                $primeiro = false;
            }
            $nos .= '<g class="g-no g-no--candidato"' . pn_grafo_no('d' . $i, $x, $y) . '><title>' . e($c['nome'] . ' · ' . $c['cargo'] . ' ' . $c['ano'] . ' · indício ' . implode(', ', $c['codigos']) . ($v !== '' ? ' · ' . $v : '')) . '</title>'
                . pn_grafo_forma('candidato', $x, $y, 13, 'g-candidato') . pn_grafo_rotulo(pn_grafo_corta($c['nome'], 16), $x, $y, 13) . pn_grafo_rotulo(pn_grafo_corta('candidato a ' . mb_strtolower(mb_substr($c['cargo'], 0, 1)) . mb_substr($c['cargo'], 1) . ', ' . $c['ano'], 36), $x, $y, 13, 16, true) . '</g>';
        }
        if ($candX) {
            [$x, $y] = $posC[count($candV)];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'dx');
            $nos .= $mais('dx', 'Mais ' . count($candX) . ' candidatos: ' . implode('; ', array_map(static fn ($c) => $c['nome'] . ' (' . $c['ano'] . ')', $candX)), 'candidato', 13, '+' . count($candX) . ' candidatos', $x, $y);
        }

        // Tomadas de contas que citam a empresa (anel direito): nó com link para a publicação no Diário.
        foreach ($tomV as $i => $t) {
            [$x, $y] = $posT[$i];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 't' . $i);
            $rot = (string) ($t['no'] ?? 'Tomada de contas');
            $nos .= '<a class="g-no g-no--tomada"' . pn_grafo_no('t' . $i, $x, $y) . ' href="' . e(portal('/ato/' . rawurlencode((string) $t['id']))) . '">'
                . '<title>' . e($rot . ' · ' . data_br((string) $t['data_pub']) . ' · ' . (string) $t['orgao'] . ' · abrir a publicação no Diário') . '</title>'
                . pn_grafo_forma('tomada', $x, $y, 13, 'g-tomada')
                . pn_grafo_rotulo(pn_grafo_corta($rot, 14), $x, $y, 13)
                . pn_grafo_rotulo(data_br((string) $t['data_pub']), $x, $y, 13, 16, true) . '</a>';
        }
        if ($tomX) {
            [$x, $y] = $posT[count($tomV)];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--fina', '', '', .5, 26, 'c', 'tx');
            $nos .= $mais('tx', 'Mais ' . count($tomX) . ' tomadas de contas: ' . implode('; ', array_map(static fn ($t) => data_br((string) $t['data_pub']), $tomX)), 'tomada', 13, '+' . count($tomX) . ' tomadas', $x, $y);
        }

        // Benefícios fiscais e incentivos (SEFAZ-RJ e CODIN/CPPDE): anel externo na metade de cima, só quando há.
        foreach ($benV as $i => $b) {
            [$x, $y] = $posB[$i];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--beneficio', '', '', .5, 26, 'c', 'b' . $i);
            $titulo = (string) ($b['rotulo'] ?? 'Benefício fiscal') . ' · ' . (string) ($b['fonte'] ?? '')
                . (!empty($b['tipos']) ? ' · ' . $b['tipos'] : '')
                . (!empty($b['inicio']) ? ' · início ' . data_br((string) $b['inicio']) : '')
                . (!empty($b['fim']) ? ' · fim ' . data_br((string) $b['fim']) : '')
                . (!empty($b['processo']) ? ' · processo ' . $b['processo'] : '');
            if (!empty($b['incentivo_resultado'])) {
                $titulo .= ' · CPPDE: ' . $b['incentivo_resultado'];
                if (!empty($b['incentivo_publicacao'])) { $titulo .= ' em ' . data_br((string) $b['incentivo_publicacao']); }
                if (!empty($b['incentivo_renuncia'])) { $titulo .= ', renúncia estimada R$ ' . number_format((float) $b['incentivo_renuncia'], 2, ',', '.'); }
            }
            $nos .= '<g class="g-no g-no--beneficio"' . pn_grafo_no('b' . $i, $x, $y)
                . '><title>' . e($titulo) . '</title>'
                . pn_grafo_forma('beneficio', $x, $y, 13, 'g-beneficio')
                . pn_grafo_rotulo(pn_grafo_corta((string) ($b['rotulo'] ?? 'Benefício'), 22), $x, $y, 13)
                . pn_grafo_rotulo(($b['fonte'] ?? '') === 'SEFAZ-RJ' ? 'benefício · SEFAZ' : 'incentivo · CODIN', $x, $y, 13, 16, true) . '</g>';
        }
        if ($benX) {
            [$x, $y] = $posB[count($benV)];
            $arestas .= pn_grafo_aresta(PG_CX, PG_CY, $x, $y, 'g-aresta--beneficio', '', '', .5, 26, 'c', 'bx');
            $nos .= $mais('bx', 'Mais ' . count($benX) . ' benefícios ou incentivos: ' . implode('; ', array_map(static fn ($b) => (string) ($b['rotulo'] ?? ''), $benX)), 'beneficio', 13, '+' . count($benX) . ' benefícios', $x, $y);
        }

        $nCand = count($candV) + count($candX);
        $nivelEmp = $nivelDe($empresa['nivel'] ?? null);
        $nomeEmp = (string) $empresa['nome'];
        $centro = '<g class="g-no g-no--centro"' . pn_grafo_no('c', PG_CX, PG_CY) . '><title>' . e($nomeEmp) . '</title>' . pn_grafo_forma($nivelEmp, PG_CX, PG_CY, 30, 'g-n-' . $nivelEmp)
            . '<text class="g-rot g-rot--centro" x="' . PG_CX . '" y="' . (PG_CY + 56) . '" text-anchor="middle">' . e(pn_grafo_corta($nomeEmp, 30)) . '</text>'
            . ($nivelEmp === 'neutro' ? '' : '<text class="g-rot g-rot--sub" x="' . PG_CX . '" y="' . (PG_CY + 76) . '" text-anchor="middle">risco ' . mb_strtolower(PN_NIVEIS[$nivelEmp][0]) . '</text>') . '</g>';

        $corpo = $arestas . $nos . $centro;
        if ($nB > 0) {
            $corpo = '<g transform="translate(0,140)">' . $corpo . '</g>';
        }
        return '<svg class="grafo-svg" role="img" aria-labelledby="' . $prefixo . '-t ' . $prefixo . '-d" viewBox="0 0 ' . PG_L . ' ' . ($nB > 0 ? 800 : PG_A) . '" preserveAspectRatio="xMidYMid meet" focusable="false"' . ($arrastavel ? ' data-arrastavel' : '') . '>'
            . '<title id="' . $prefixo . '-t">Grafo de relações de ' . e($nomeEmp) . '</title>'
            . '<desc id="' . $prefixo . '-d">' . e(pn_grafo_resumo($nV, $nS, $nSan, $nO)) . '.' . ($nCand ? ' Candidatos com doação em indício: ' . $nCand . '.' : '')
            . ($nT ? ' Tomadas de contas que citam a empresa: ' . $nT . '.' : '')
            . ($nB ? ' Benefícios ou incentivos fiscais: ' . $nB . '.' : '')
            . ' As listas abaixo na página trazem o mesmo conteúdo em texto.</desc>'
            . $corpo . '</svg>';
    }

    /** A legenda, antes do desenho (ordem de leitura): formas e cores em texto, a cor sozinha não diz nada. Sem SVG, para não repetir ids. */
    function pn_grafo_legenda(bool $doacoes = false, bool $tomadas = false, bool $beneficios = false): string
    {
        return '<div class="grafo-legenda-grupos"><p class="grafo-legenda__titulo">Empresas — a forma indica o risco</p><ul class="grafo-legenda">'
            . '<li><span class="lg lg--alto" aria-hidden="true">▲</span> risco alto</li>'
            . '<li><span class="lg lg--medio" aria-hidden="true">◆</span> risco médio</li>'
            . '<li><span class="lg lg--baixo" aria-hidden="true">●</span> risco baixo</li>'
            . '</ul><p class="grafo-legenda__titulo">Outros elementos</p><ul class="grafo-legenda">'
            . '<li><span class="lg lg--socio" aria-hidden="true">○</span> sócio</li>'
            . '<li><span class="lg lg--orgao" aria-hidden="true">■</span> órgão contratante</li>'
            . '<li><span class="lg lg--sancao" aria-hidden="true">▼</span> sanção (tracejada: não vigente)</li>'
            . ($doacoes ? '<li><span class="lg lg--candidato" aria-hidden="true">⬢</span> candidato com doação em indício</li><li><span class="lg lg--candidato" aria-hidden="true">╌╌</span> doação eleitoral</li>' : '')
            . ($tomadas ? '<li><span class="lg lg--tomada" aria-hidden="true">⬠</span> tomada de contas que cita a empresa</li>' : '')
            . ($beneficios ? '<li><span class="lg lg--beneficio" aria-hidden="true">▬</span> benefício fiscal ou incentivo deferido (fonte na ficha)</li>' : '')
            . '<li>+N: mais itens do mesmo tipo, listados abaixo do desenho</li>'
            . '</ul></div>';
    }
}
