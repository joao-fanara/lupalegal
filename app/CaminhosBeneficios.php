<?php
declare(strict_types=1);

/**
 * Caminhos de verificação ligados aos benefícios fiscais (SEFAZ-RJ/BEFIS) e aos incentivos da CPPDE/CODIN.
 *
 * O painel oferece método e fontes; não afirma conduta, não classifica risco e não cria fator de score. Cada
 * cartão parte de um fato do registro, explicita uma pergunta, o que conferir e o que aquilo não prova. A
 * biblioteca de trilhas é texto revisado, e as regras são determinísticas, para poderem ser auditadas e testadas.
 */
final class CaminhosBeneficios
{
    public const RESPOSTAS = [
        'ajudou' => 'Ajudou a orientar',
        'nao_se_aplica' => 'Não se aplica',
        'ja_sabia' => 'Já sabia / já usava',
    ];
    public const ALVOS = ['empresa', 'contrato', 'base', 'biblioteca'];

    private const JANELA_SOCIETARIA = 180;
    private const JANELA_ABERTURA = 365;
    private const LIMITE_LIGACOES = 200;

    /** @return array<string,array<string,mixed>> */
    public static function trilhas(): array
    {
        return [
            'BEN-CON-01' => [
                'id' => 'BEN-CON-01',
                'titulo' => 'Benefício e contrato no mesmo período',
                'pergunta' => 'O contrato foi assinado ou publicado durante a fruição do benefício?',
                'resumo' => 'Compara o início e o fim do benefício da SEFAZ com as datas dos contratos e das licitações ligados à empresa.',
                'passos' => [
                    'Na ficha da empresa, etapa 03, veja a norma, o tipo de desoneração, o início e o fim do benefício.',
                    'Na ficha da empresa, etapa 06, ou na lista do SIGA, confira o objeto, o órgão, o processo e a data do contrato ou da ata.',
                    'Leia o processo no SEI e verifique se há previsão de contrapartida ou condição ligada ao incentivo.',
                ],
                'limites' => 'O painel não comprova que o contrato tenha relação com o benefício. A SEFAZ-RJ não informa valor de renúncia; a CPPDE informa uma estimativa hipotética em cinco anos e não traz a vigência do incentivo.',
                'fontes' => 'SEFAZ-RJ/BEFIS, Diário Oficial e SIGA; data da carga indicada na ficha.',
                'publico' => true,
            ],
            'BEN-SAN-01' => [
                'id' => 'BEN-SAN-01',
                'titulo' => 'Benefício e sanção no mesmo período',
                'pergunta' => 'Há sanção registrada cujo período coincide com a fruição do benefício?',
                'resumo' => 'Compara as datas das sanções do SIGA, CEIS/CNEP e TCE-RJ com o período do benefício da SEFAZ.',
                'passos' => [
                    'Na etapa 03, veja a sanção, o órgão, o alcance e as datas.',
                    'Compare com a norma e o período do benefício.',
                    'Confira no processo e na legislação se a sanção foi considerada ou se atinge o benefício.',
                ],
                'limites' => 'Sanção de outro ente ou esfera pode não alcançar o Estado; a existência de sanção não determina, por si, a perda do benefício.',
                'fontes' => 'SIGA, CEIS/CNEP, TCE-RJ e SEFAZ-RJ/BEFIS.',
                'publico' => true,
            ],
            'BEN-GRU-01' => [
                'id' => 'BEN-GRU-01',
                'titulo' => 'Outra raiz do grupo com benefício',
                'pergunta' => 'Outras empresas ligadas a esta por sócio, sociedade, endereço, telefone ou e-mail também têm benefício?',
                'resumo' => 'Cruza a base de vínculos com as duas bases de benefícios para localizar beneficiárias ligadas à mesma raiz.',
                'passos' => [
                    'Abra o grafo e a lista de vínculos desta ficha.',
                    'Confira as raízes com benefício listadas e abra cada ficha.',
                    'Compare contratos, sanções e datas do conjunto, sem tratar endereço ou telefone compartilhado como controle comum.',
                ],
                'limites' => 'Endereço, telefone ou e-mail em comum podem ser de contabilidade, escritório ou compartilhamento; vínculo detectado não é controle comum nem prova de conduta.',
                'fontes' => 'Empresa_vinculo, Diário Oficial, SIGA, SEFAZ-RJ/BEFIS e CPPDE/CODIN.',
                'publico' => true,
            ],
            'BEN-TEM-01' => [
                'id' => 'BEN-TEM-01',
                'titulo' => 'Mudança societária ou abertura perto do benefício',
                'pergunta' => 'A empresa foi aberta ou teve mudança societária perto do início do benefício ou do primeiro contrato?',
                'resumo' => 'Compara datas de abertura, entrada e saída de sócios e mudanças cadastrais com o início da fruição e o primeiro contrato.',
                'passos' => [
                    'Na etapa 05, veja a linha do tempo e a composição societária.',
                    'Compare as datas com o início do benefício, na etapa 03, e com o primeiro contrato, na etapa 06.',
                    'Confira os atos societários e o processo; a Receita não publica a data de saída de sócio, que é inferida entre edições.',
                ],
                'limites' => 'Coincidência de datas não é prova. A saída de sócio é inferida entre edições mensais, e a base pode ter defasagem.',
                'fontes' => 'Receita Federal (Empresas e Sócios), SEFAZ-RJ/BEFIS, Diário Oficial e SIGA.',
                'publico' => true,
            ],
            'BEN-GEO-01' => [
                'id' => 'BEN-GEO-01',
                'titulo' => 'Incentivo da CPPDE em município diferente da matriz',
                'pergunta' => 'O município do incentivo da CPPDE é o mesmo da matriz no cadastro da Receita?',
                'resumo' => 'Compara o município declarado nas deliberações da CPPDE com o município da matriz na base da Receita.',
                'passos' => [
                    'Na etapa 03, veja o município da CPPDE e o município da matriz.',
                    'Verifique se a empresa tem estabelecimento, investimento ou operação no município indicado.',
                    'Confira a publicação da CPPDE e os documentos do processo.',
                ],
                'limites' => 'O cadastro da Receita e o município declarado podem ter datas e escopos diferentes; a empresa pode atuar em vários municípios.',
                'fontes' => 'CPPDE/CODIN e Receita Federal (Empresas e Estabelecimentos).',
                'publico' => true,
            ],
            'BEN-LIC-01' => [
                'id' => 'BEN-LIC-01',
                'titulo' => 'Benefício e licitação no mesmo período',
                'pergunta' => 'Há publicação de licitação ligada à empresa durante a fruição do benefício?',
                'resumo' => 'Compara o período do benefício da SEFAZ com as publicações de licitação ligadas à raiz.',
                'passos' => [
                    'Na linha do tempo, identifique a licitação e a data de publicação.',
                    'Confira a modalidade, o resultado e a participação da empresa.',
                    'Leia o processo e verifique se o benefício é mencionado ou exigido.',
                ],
                'limites' => 'O Diário costuma publicar apenas a vencedora; a cobertura de participantes é parcial. O painel não afirma que o benefício influenciou a disputa.',
                'fontes' => 'Diário Oficial, SIGA e SEFAZ-RJ/BEFIS.',
                'publico' => true,
            ],
            'BEN-VAL-01' => [
                'id' => 'BEN-VAL-01',
                'titulo' => 'Renúncia e contrapartidas declaradas',
                'pergunta' => 'O que a CPPDE declara em renúncia, investimento e empregos, e como isso se compara ao porte e aos contratos?',
                'resumo' => 'Reúne os valores declarados na planilha da CPPDE para comparação com capital social, porte, município e contratos.',
                'passos' => [
                    'Na etapa 03, veja renúncia, investimento, empregos, clientes e município.',
                    'Compare com o porte, o capital social e os contratos da empresa.',
                    'Confira na publicação e no processo se as contrapartidas declaradas foram acompanhadas.',
                ],
                'limites' => 'A renúncia é uma estimativa hipotética em cinco anos, não o valor efetivamente deixado de arrecadar; investimento e empregos são declarados, não verificados pelo painel.',
                'fontes' => 'CPPDE/CODIN, Receita Federal, Diário Oficial e SIGA.',
                'publico' => true,
            ],
            'BEN-FON-01' => [
                'id' => 'BEN-FON-01',
                'titulo' => 'SEFAZ e CPPDE: a mesma empresa em duas fontes',
                'pergunta' => 'O processo, a norma e as datas das duas bases contam a mesma história?',
                'resumo' => 'Compara os registros da SEFAZ-RJ e da CPPDE/CODIN para a mesma raiz.',
                'passos' => [
                    'Na etapa 03, compare processo SEI, norma, tipo de desoneração, resultado e datas.',
                    'Verifique se o incentivo da CPPDE se refere ao mesmo processo ou a outro pedido.',
                    'Confira as publicações e a origem de cada registro.',
                ],
                'limites' => 'As bases têm objetos e datas diferentes; ausência em uma delas não é inconsistência automática. A CPPDE não traz a vigência do incentivo.',
                'fontes' => 'SEFAZ-RJ/BEFIS e CPPDE/CODIN.',
                'publico' => true,
            ],
            'BEN-RES-01' => [
                'id' => 'BEN-RES-01',
                'titulo' => 'Dados restritos: servidores e doações',
                'pergunta' => 'Sócios de beneficiárias aparecem como servidores ou como doadores eleitorais?',
                'resumo' => 'Caminho para a área interna, que cruza dados pessoais de sócios, servidores e doações.',
                'passos' => [
                    'Use apenas a área interna e as bases permitidas.',
                    'Confira homonímia, data, cargo e vínculo; nome igual não é a mesma pessoa.',
                    'Registre o contexto sem expor CPF e sem tratar a coincidência como conclusão.',
                ],
                'limites' => 'Dados pessoais de acesso restrito. A coincidência de nome ou de doação não prova relação com o benefício; a leitura exige conferência documental.',
                'fontes' => 'Receita Federal, base de servidores e TSE, na área interna.',
                'publico' => false,
            ],
            'BEN-DOA-01' => [
                'id' => 'BEN-DOA-01',
                'titulo' => 'Doação a eleito antes do benefício',
                'pergunta' => 'A empresa, ou sócio que já era sócio, doou a candidato eleito antes do pedido ou da fruição do benefício, durante o mandato?',
                'resumo' => 'Aponta onde conferir a ordem das datas entre a doação eleitoral e o benefício fiscal. Dado restrito.',
                'passos' => [
                    'Veja as doações eleitorais (#c-doacoes) e os benefícios fiscais (#c-ben) da empresa e compare as datas.',
                    'Confira no TSE e no processo SEI/CPPDE as datas, o papel do eleito na concessão (quem concede é o Executivo: CPPDE e SEFAZ) e as contrapartidas.',
                    'Abra as outras raízes do mesmo doador, quando o cartão as listar.',
                ],
                'limites' => 'Doação declarada à Justiça Eleitoral é permitida por si só. Empresas grandes doavam a muitos candidatos (2014, pessoa jurídica). Parlamentar em geral não concede benefício. O sócio pode ter saído da empresa, e a Receita não publica a saída. A coincidência de datas não prova relação entre a doação e o benefício.',
                'fontes' => 'TSE (prestação de contas e consulta de candidatos), SEFAZ-RJ/BEFIS, CPPDE/CODIN e Receita Federal.',
                'publico' => false,
            ],
        ];
    }

    public static function trilha(string $id): ?array
    {
        return self::trilhas()[$id] ?? null;
    }

    /** Cartões gerais da biblioteca para a base de benefícios, sem afirmar que algo se aplica a uma empresa. */
    public static function paraBase(): array
    {
        $ids = ['BEN-CON-01', 'BEN-SAN-01', 'BEN-GRU-01', 'BEN-TEM-01', 'BEN-GEO-01', 'BEN-LIC-01'];
        $saida = [];
        foreach ($ids as $id) {
            $t = self::trilha($id);
            if (!$t) {
                continue;
            }
            $saida[] = self::cartao($id, (string) $t['pergunta'], [
                ['Base de benefícios fiscais', '/painel/beneficios'],
            ], '', 'Pergunta');
        }
        return $saida;
    }

    /**
     * Cartões contextuais para uma raiz. $beneficios é o retorno de BeneficiosFiscais::daEmpresa.
     * $contexto aceita contratos, licitacoes, sancoes, siga e cadastro já carregados na ficha.
     */
    public static function daEmpresa(string $raiz, array $beneficios, array $contexto = []): array
    {
        if (!preg_match('/^[0-9A-Za-z]{8}$/D', $raiz)) {
            return [];
        }
        $sefaz = $beneficios['sefaz'] ?? [];
        $cppde = $beneficios['cppde'] ?? [];
        if (!$sefaz && !$cppde) {
            return [];
        }
        $saida = [];
        $periodos = self::periodosSefaz($sefaz);
        $contratos = self::intervalosContratos($contexto['contratos'] ?? [], $contexto['siga'] ?? []);
        $siga = !empty($contexto['siga']);

        $que = self::porqueContrato($periodos, $contratos);
        if ($que !== null) {
            $links = [['Benefícios fiscais', '#c-ben']];
            if (!empty($contexto['contratos'])) {
                $links[] = ['Contratos e atas', '#c-con'];
            }
            if ($siga) {
                $links[] = ['Contratos no SIGA', '#c-siga'];
            }
            $saida[] = self::cartao('BEN-CON-01', $que, $links);
        }

        $que = self::porqueSancao($periodos, $contexto['sancoes'] ?? []);
        if ($que !== null) {
            $saida[] = self::cartao('BEN-SAN-01', $que, [
                ['Sanções', '#c-san'], ['Benefícios fiscais', '#c-ben'],
            ]);
        }

        $ligacoes = self::ligacoesComBeneficio($raiz);
        if ($ligacoes) {
            $links = [['Grafo de relações', '#c-gra'], ['Vínculos', '#c-vin']];
            foreach (array_slice($ligacoes, 0, 5) as $outra) {
                $links[] = ['Raiz ' . $outra, '/painel/empresa/' . rawurlencode($outra)];
            }
            $porque = count($ligacoes) === 1
                ? 'A base de vínculos liga esta raiz a outra raiz com benefício cadastrado.'
                : 'A base de vínculos liga esta raiz a ' . count($ligacoes) . ' outras raízes com benefício cadastrado.';
            if (count($ligacoes) > 5) {
                $porque .= ' A lista de links mostra as 5 primeiras.';
            }
            $saida[] = self::cartao('BEN-GRU-01', $porque, $links);
        }

        $que = self::porqueTempo($raiz, $periodos, $contratos, $contexto['cadastro'] ?? []);
        if ($que !== null) {
            $saida[] = self::cartao('BEN-TEM-01', $que, [
                ['Linha do tempo societária', '#c-lt'], ['Sócios', '#c-soc'], ['Benefícios fiscais', '#c-ben'],
            ]);
        }

        $que = self::porqueMunicipio($cppde, $contexto['cadastro'] ?? []);
        if ($que !== null) {
            $saida[] = self::cartao('BEN-GEO-01', $que, [
                ['Benefícios fiscais', '#c-ben'], ['Receita', '#c-rec'],
            ]);
        }

        $que = self::porqueLicitacao($periodos, $contexto['licitacoes'] ?? []);
        if ($que !== null) {
            $links = [['Linha do tempo societária', '#c-lt']];
            if (!empty($contexto['contratos'])) {
                $links[] = ['Contratos e atas', '#c-con'];
            }
            $saida[] = self::cartao('BEN-LIC-01', $que, $links);
        }

        $que = self::porqueValores($cppde);
        if ($que !== null) {
            $saida[] = self::cartao('BEN-VAL-01', $que, [
                ['Benefícios fiscais', '#c-ben'], ['Receita', '#c-rec'],
            ]);
        }

        $doacao = self::doacaoDaEmpresa($raiz, $sefaz, $cppde);
        if ($doacao !== null) {
            $saida[] = $doacao;
        }

        if ($sefaz && $cppde) {
            $saida[] = self::cartao('BEN-FON-01',
                'A empresa aparece nas duas bases: ' . self::contagem(count($sefaz), 'registro', 'registros') . ' da SEFAZ e '
                . self::contagem(count($cppde), 'linha', 'linhas') . ' da CPPDE. Compare processo, norma, tipo, resultado e datas.',
                [['Benefícios fiscais', '#c-ben']]);
        }

        return $saida;
    }

    public static function doContrato(array $contrato, array $beneficios): array
    {
        $sefaz = $beneficios['sefaz'] ?? [];
        $cppde = $beneficios['cppde'] ?? [];
        $raiz = (string) ($contrato['raiz'] ?? '');
        if (!$sefaz && !$cppde) {
            return [];
        }
        if (!preg_match('/^[0-9A-Za-z]{8}$/D', $raiz)) {
            return [];
        }
        $periodos = self::periodosSefaz($sefaz);
        $inicio = self::data($contrato['primeira'] ?? null);
        $fim = self::data($contrato['fim'] ?? null);
        $sobrepoe = false;
        foreach ($periodos as $p) {
            if ($inicio && self::sobrepoe($p['inicio'], $p['fim'], $inicio, $fim)) {
                $sobrepoe = true;
                break;
            }
        }
        if ($sobrepoe) {
            $porque = 'A empresa deste contrato tem ' . self::contagem(count($periodos), 'benefício', 'benefícios')
                . ' da SEFAZ com início informado; o período deste contrato coincide com a fruição.';
        } elseif ($periodos && $inicio) {
            $porque = 'A empresa deste contrato tem benefício da SEFAZ, mas os períodos informados não coincidem com este contrato; confira as datas na ficha da empresa.';
        } elseif ($periodos) {
            $porque = 'A empresa deste contrato tem benefício da SEFAZ, mas o painel não tem datas suficientes para comparar a vigência com este contrato.';
        } else {
            $porque = 'A empresa deste contrato tem incentivo da CPPDE; a planilha não informa a vigência, então a comparação de datas fica limitada à ficha da empresa.';
        }
        return [self::cartao('BEN-CON-01', $porque, [
            ['Ficha da empresa', '/painel/empresa/' . rawurlencode($raiz)],
            ['Benefícios fiscais da empresa', '/painel/empresa/' . rawurlencode($raiz) . '#c-ben'],
            ['Datas e vigência deste contrato', '#k-dados'],
        ])];
    }

    public static function textoRoteiro(array $caminhos, string $contexto): string
    {
        $linhas = [
            'Caminhos de verificação — ' . $contexto,
            'Gerado em ' . date('d/m/Y') . ' pelo LupaLegal.rio. É um roteiro de conferência, não uma conclusão.',
            '',
        ];
        foreach (array_values($caminhos) as $n => $c) {
            $linhas[] = ($n + 1) . '. ' . (string) ($c['titulo'] ?? '');
            $linhas[] = '   ' . (string) ($c['rotulo_fato'] ?? 'Por que aparece') . ': ' . (string) ($c['porque'] ?? '');
            if (!empty($c['conferir']) && is_array($c['conferir'])) {
                $linhas[] = '   O que conferir:';
                foreach ($c['conferir'] as $passo) {
                    $linhas[] = '   - ' . (string) $passo;
                }
            }
            $linhas[] = '   O que isso não prova: ' . (string) ($c['limites'] ?? '');
            $linhas[] = '   Fontes: ' . (string) ($c['fontes'] ?? '');
            if (!empty($c['links']) && is_array($c['links'])) {
                $ls = [];
                foreach ($c['links'] as $l) {
                    $ls[] = (string) ($l[0] ?? '') . ' (' . (string) ($l[1] ?? '') . ')';
                }
                $linhas[] = '   Onde continuar: ' . implode('; ', $ls);
            }
            $linhas[] = '';
        }
        return implode("\n", $linhas);
    }

    /**
     * @return array{caminho:string,alvo:string,chave:string,resposta:string,acesso_id:int}
     * @throws InvalidArgumentException
     */
    public static function validarRetorno(string $caminho, string $alvo, string $chave, string $resposta, int $acessoId): array
    {
        if (!isset(self::trilhas()[$caminho])) {
            throw new InvalidArgumentException('Caminho de verificação desconhecido.');
        }
        if (!in_array($alvo, self::ALVOS, true)) {
            throw new InvalidArgumentException('Alvo do retorno inválido.');
        }
        if (!isset(self::RESPOSTAS[$resposta])) {
            throw new InvalidArgumentException('Resposta do retorno inválida.');
        }
        if ($acessoId <= 0) {
            throw new InvalidArgumentException('Sessão do painel inválida.');
        }
        $chave = trim($chave);
        if (strlen($chave) > 120) {
            throw new InvalidArgumentException('Chave do retorno longa demais.');
        }
        if ($alvo === 'empresa' && !preg_match('/^[0-9A-Za-z]{8}$/D', $chave)) {
            throw new InvalidArgumentException('Raiz da empresa inválida para o retorno.');
        }
        if ($alvo === 'contrato') {
            if ($chave === '' || !preg_match('/^[^\x00-\x1F\x7F<>]{1,120}$/u', $chave)) {
                throw new InvalidArgumentException('Chave do contrato inválida para o retorno.');
            }
        }
        if ($alvo === 'biblioteca' && !isset(self::trilhas()[$chave])) {
            throw new InvalidArgumentException('Trilha inválida para o retorno.');
        }
        if ($alvo === 'base' && $chave !== '') {
            throw new InvalidArgumentException('A base não deve receber chave de entidade.');
        }
        return ['caminho' => $caminho, 'alvo' => $alvo, 'chave' => $chave, 'resposta' => $resposta, 'acesso_id' => $acessoId];
    }

    public static function registrarFeedback(string $caminho, string $alvo, string $chave, string $resposta, int $acessoId): void
    {
        $r = self::validarRetorno($caminho, $alvo, $chave, $resposta, $acessoId);
        Banco::pdo()->prepare(
            'INSERT INTO caminho_feedback (caminho, alvo, chave, resposta, acesso_id, criado) VALUES (?, ?, ?, ?, ?, NOW())'
            . ' ON DUPLICATE KEY UPDATE criado = NOW()'
        )->execute([$r['caminho'], $r['alvo'], $r['chave'], $r['resposta'], $r['acesso_id']]);
    }

    /** @return array<string,array<string,int>> */
    public static function feedbackResumo(): array
    {
        try {
            $linhas = Banco::todos('SELECT caminho, resposta, COUNT(*) AS n FROM caminho_feedback GROUP BY caminho, resposta ORDER BY caminho, resposta');
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            return [];
        }
        $saida = [];
        foreach ($linhas as $l) {
            $saida[(string) $l['caminho']][(string) $l['resposta']] = (int) $l['n'];
        }
        return $saida;
    }

    /** @return array<int,array<string,string>> */
    public static function feedbackRecentes(int $limite = 50): array
    {
        $limite = max(1, min(200, $limite));
        try {
            return Banco::todos('SELECT criado, caminho, alvo, chave, resposta FROM caminho_feedback ORDER BY id DESC LIMIT ' . $limite);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            return [];
        }
    }

    /** @return array<int,array{inicio:string,fim:?string}> */
    private static function periodosSefaz(array $sefaz): array
    {
        $saida = [];
        foreach ($sefaz as $s) {
            $inicio = self::data($s['inicio'] ?? null);
            if ($inicio === null) {
                continue;
            }
            $saida[] = ['inicio' => $inicio, 'fim' => self::data($s['fim'] ?? null)];
        }
        return $saida;
    }

    /** @return array<int,array{inicio:string,fim:?string,fonte:string}> */
    private static function intervalosContratos(array $contratos, array $siga): array
    {
        $saida = [];
        foreach ($contratos as $c) {
            $inicio = self::data(Empresas::dataInicioContrato(is_array($c) ? $c : []));
            if ($inicio === null) {
                continue;
            }
            $saida[] = ['inicio' => $inicio, 'fim' => self::data($c['fim'] ?? null), 'fonte' => 'Diário'];
        }
        foreach ($siga as $s) {
            $inicio = self::data($s['data_contratacao'] ?? null);
            if ($inicio === null) {
                continue;
            }
            $saida[] = ['inicio' => $inicio, 'fim' => null, 'fonte' => 'SIGA'];
        }
        return $saida;
    }

    private static function data(mixed $v): ?string
    {
        if (!is_string($v) || trim($v) === '') {
            return null;
        }
        $d = substr(trim($v), 0, 10);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $d) ? $d : null;
    }

    private static function sobrepoe(string $iniA, ?string $fimA, string $iniB, ?string $fimB): bool
    {
        return ($fimA === null || $iniB <= $fimA) && ($fimB === null || $iniA <= $fimB);
    }

    private static function porqueContrato(array $periodos, array $contratos): ?string
    {
        $atingidos = [];
        $beneficios = [];
        foreach ($contratos as $i => $c) {
            foreach ($periodos as $j => $p) {
                if (self::sobrepoe($p['inicio'], $p['fim'], $c['inicio'], $c['fim'])) {
                    $atingidos[$i] = $c;
                    $beneficios[$j] = true;
                    break;
                }
            }
        }
        if (!$atingidos || !$beneficios) {
            return null;
        }
        $diario = count(array_filter($atingidos, static fn(array $c): bool => $c['fonte'] === 'Diário'));
        $siga = count($atingidos) - $diario;
        $partes = [];
        if ($diario) {
            $partes[] = $diario . ' do Diário';
        }
        if ($siga) {
            $partes[] = $siga . ' do SIGA';
        }
        return 'Há ' . implode(' e ', $partes) . ' com data compatível com o período de '
            . self::contagem(count($beneficios), 'benefício', 'benefícios') . ' da SEFAZ com início informado.';
    }

    private static function porqueSancao(array $periodos, array $sancoes): ?string
    {
        $atingidas = [];
        $beneficios = [];
        foreach ($sancoes as $i => $s) {
            $inicio = self::data($s['inicio'] ?? null);
            if ($inicio === null) {
                continue;
            }
            foreach ($periodos as $j => $p) {
                if (self::sobrepoe($p['inicio'], $p['fim'], $inicio, self::data($s['fim'] ?? null))) {
                    $atingidas[$i] = $s;
                    $beneficios[$j] = true;
                    break;
                }
            }
        }
        if (!$atingidas || !$beneficios) {
            return null;
        }
        $n = count($atingidas);
        return 'Há ' . $n . ($n === 1 ? ' sanção registrada' : ' sanções registradas')
            . ' com período compatível com a fruição de '
            . self::contagem(count($beneficios), 'benefício', 'benefícios') . ' da SEFAZ.';
    }

    private static function porqueTempo(string $raiz, array $periodos, array $contratos, array $cadastro): ?string
    {
        $referencias = [];
        foreach ($periodos as $p) {
            $referencias[] = [$p['inicio'], self::JANELA_SOCIETARIA, 'benefício'];
        }
        if ($contratos) {
            $primeiro = min(array_column($contratos, 'inicio'));
            $referencias[] = [$primeiro, self::JANELA_SOCIETARIA, 'primeiro contrato'];
        }
        if (!$referencias) {
            return null;
        }
        try {
            $eventos = Banco::todos("SELECT tipo, data, data_min FROM empresa_evento WHERE raiz = :r AND tipo IN ('socio_entrada','socio_saida','situacao','sede','natureza','razao')", ['r' => $raiz]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            $eventos = [];
        }
        try {
            $entradas = Banco::todos('SELECT DISTINCT entrada FROM empresa_socio WHERE raiz = :r AND entrada IS NOT NULL', ['r' => $raiz]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            $entradas = [];
        }
        $achados = [];
        foreach ($eventos as $ev) {
            $d = self::data($ev['data'] ?? null) ?? self::data($ev['data_min'] ?? null);
            if ($d !== null) {
                $achados['e:' . $ev['tipo'] . ':' . $d] = $d;
            }
        }
        foreach ($entradas as $ev) {
            $d = self::data($ev['entrada'] ?? null);
            if ($d !== null) {
                $achados['s:' . $d] = $d;
            }
        }
        $eventosPerto = [];
        foreach ($achados as $chave => $d) {
            foreach ($referencias as [$ref, $janela, $rotulo]) {
                if (abs(self::dias($d, $ref)) <= $janela) {
                    $eventosPerto[$chave] = true;
                    break;
                }
            }
        }
        $achou = $eventosPerto !== [];
        $abertura = self::data($cadastro['abertura'] ?? null);
        $abriuPerto = false;
        if ($abertura !== null) {
            foreach ($referencias as [$ref, $janela, $rotulo]) {
                if (abs(self::dias($abertura, $ref)) <= self::JANELA_ABERTURA) {
                    $abriuPerto = true;
                    break;
                }
            }
        }
        if (!$achou && !$abriuPerto) {
            return null;
        }
        if ($achou) {
            $frase = 'Há ' . self::contagem(count($eventosPerto), 'evento societário ou cadastral', 'eventos societários ou cadastrais')
                . ' a até ' . self::JANELA_SOCIETARIA . ' dias do início do benefício ou do primeiro contrato';
            if ($abriuPerto) {
                $frase .= '; a empresa foi aberta a até ' . self::JANELA_ABERTURA . ' dias do início do benefício ou do primeiro contrato';
            }
        } elseif ($abriuPerto) {
            $frase = 'A empresa foi aberta a até ' . self::JANELA_ABERTURA . ' dias do início do benefício ou do primeiro contrato';
        } else {
            return null;
        }
        return $frase . '. Confira as datas na linha do tempo e no processo.';
    }

    private static function dias(string $a, string $b): int
    {
        $da = DateTimeImmutable::createFromFormat('!Y-m-d', $a);
        $db = DateTimeImmutable::createFromFormat('!Y-m-d', $b);
        if (!$da || !$db) {
            return 999999;
        }
        return (int) round(($da->getTimestamp() - $db->getTimestamp()) / 86400);
    }

    private static function porqueMunicipio(array $cppde, array $cadastro): ?string
    {
        $matriz = self::normaliza($cadastro['municipio_nome'] ?? '');
        if ($matriz === '') {
            return null;
        }
        $municipios = [];
        foreach ($cppde as $c) {
            if (mb_strtolower(trim((string) ($c['resultado'] ?? ''))) !== 'deferido') {
                continue;
            }
            $m = trim((string) ($c['municipio'] ?? ''));
            if ($m !== '' && self::normaliza($m) !== $matriz) {
                $municipios[self::normaliza($m)] = $m;
            }
        }
        if (!$municipios) {
            return null;
        }
        $nomes = array_values($municipios);
        $lista = implode(', ', array_slice($nomes, 0, 3));
        if (count($nomes) > 3) {
            $lista .= ' e outros';
        }
        return 'A planilha da CPPDE indica incentivo em ' . $lista . '; o cadastro da Receita aponta a matriz em '
            . (string) $cadastro['municipio_nome'] . '.';
    }

    private static function porqueLicitacao(array $periodos, array $licitacoes): ?string
    {
        $n = 0;
        $beneficios = [];
        foreach ($licitacoes as $l) {
            $d = self::data($l['data_pub'] ?? null);
            if ($d === null) {
                continue;
            }
            foreach ($periodos as $j => $p) {
                if ($d >= $p['inicio'] && ($p['fim'] === null || $d <= $p['fim'])) {
                    $n++;
                    $beneficios[$j] = true;
                    break;
                }
            }
        }
        if ($n === 0 || !$beneficios) {
            return null;
        }
        return 'Há ' . $n . ($n === 1 ? ' publicação de licitação ligada' : ' publicações de licitação ligadas')
            . ' à empresa com data dentro do período de '
            . self::contagem(count($beneficios), 'benefício', 'benefícios') . ' da SEFAZ.';
    }

    private static function porqueValores(array $cppde): ?string
    {
        $n = 0;
        foreach ($cppde as $c) {
            if (($c['renuncia'] ?? null) !== null || ($c['investimento'] ?? null) !== null || ($c['empregos'] ?? null) !== null) {
                $n++;
            }
        }
        return $n === 0 ? null : 'A CPPDE registra renúncia, investimento ou empregos em '
            . self::contagem($n, 'linha', 'linhas') . '. Compare os valores declarados com o porte, o capital social e os contratos.';
    }

    /** @return array<int,string> */
    private static function ligacoesComBeneficio(string $raiz): array
    {
        $linhas = Banco::todos(
            'SELECT DISTINCT v.outra FROM ('
            . 'SELECT IF(raiz_a = :r1, raiz_b, raiz_a) AS outra FROM empresa_vinculo WHERE raiz_a = :r2 OR raiz_b = :r3'
            . ') v WHERE v.outra <> :r4 AND ('
            . 'EXISTS (SELECT 1 FROM beneficio_fiscal bf WHERE bf.raiz = v.outra AND bf.presente = 1)'
            . ' OR EXISTS (SELECT 1 FROM beneficio_cppde bc WHERE bc.raiz = v.outra AND bc.presente = 1)'
            . ') ORDER BY v.outra LIMIT ' . self::LIMITE_LIGACOES,
            ['r1' => $raiz, 'r2' => $raiz, 'r3' => $raiz, 'r4' => $raiz]
        );
        return array_values(array_map(static fn(array $l): string => (string) $l['outra'], $linhas));
    }

    /**
     * Data de referência R do benefício: a mais antiga entre o início de fruição da SEFAZ e o protocolo da CPPDE deferida.
     * Puro. @return array{0:string,1:string}|null [data AAAA-MM-DD, origem em texto]
     */
    public static function referenciaBeneficio(array $sefaz, array $cppde): ?array
    {
        $r = null;
        foreach ($sefaz as $s) {
            $d = self::data($s['inicio'] ?? null);
            if ($d !== null && ($r === null || $d < $r[0])) {
                $r = [$d, 'início de fruição na SEFAZ'];
            }
        }
        foreach ($cppde as $c) {
            $d = self::data($c['data_protocolo'] ?? null);
            if ($d !== null && mb_strtolower(trim((string) ($c['resultado'] ?? ''))) === 'deferido' && ($r === null || $d < $r[0])) {
                $r = [$d, 'protocolo deferido na CPPDE'];
            }
        }
        return $r;
    }

    /**
     * T26 (fora do score). Doações a candidato ELEITO, de pj, de sócio que já era sócio (era_socio 'sim') ou o próprio eleito sócio
     * ('candidato'), feitas até a data R do benefício, com R dentro do mandato do eleito. Data de doação ausente vale 1º/out do ano da
     * eleição; 'candidato' ignora a data da doação. Puro: $doacoes são linhas de empresa_doacao; $entradasSocios, datas de entrada.
     * @return array{r:string,grupos:array<int,array{ano:int,cargo:string,tipo:string,n:int}>,c1:bool,socios:array<int,array<string,mixed>>}|null
     */
    public static function avaliarDoacao(array $doacoes, ?string $r, array $entradasSocios): ?array
    {
        if ($r === null) {
            return null;
        }
        $grupos = [];
        $socios = [];
        foreach ($doacoes as $d) {
            $tipo = (string) ($d['tipo'] ?? '');
            $ano = (int) ($d['ano'] ?? 0);
            if ((int) ($d['eleito'] ?? 0) !== 1 || !($tipo === 'pj' || $tipo === 'candidato' || ($tipo === 'socio' && ($d['era_socio'] ?? '') === 'sim'))) {
                continue;
            }
            $m = Empresas::mandatoEleito((string) ($d['candidato_cargo'] ?? ''), $ano);
            if ($m === null || $r < $m[0] || $r > $m[1]) {
                continue;
            }
            if ($tipo !== 'candidato' && (self::data($d['data'] ?? null) ?? $ano . '-10-01') > $r) {
                continue;
            }
            $cargo = mb_strtolower(trim((string) $d['candidato_cargo']));
            $k = $ano . '|' . $cargo . '|' . $tipo;
            $grupos[$k] = ['ano' => $ano, 'cargo' => $cargo, 'tipo' => $tipo, 'n' => ($grupos[$k]['n'] ?? 0) + 1];
            if ($tipo === 'socio') {
                $socios[] = $d;
            }
        }
        if (!$grupos) {
            return null;
        }
        ksort($grupos);
        $c1 = false;
        foreach ($grupos as $g) {
            foreach ($entradasSocios as $e) {
                $e = self::data($e);
                if ($e !== null && $e >= $g['ano'] . '-10-01' && $e <= $r) {
                    $c1 = true;
                }
            }
        }
        return ['r' => $r, 'grupos' => array_values($grupos), 'c1' => $c1, 'socios' => $socios];
    }

    /** Texto do cartão BEN-DOA-01: só ano, cargo e tipo, nunca nome de pessoa, de candidato ou CPF. Puro. */
    public static function porqueDoacao(array $av, string $origem, int $outras = 0): string
    {
        $partes = [];
        foreach ($av['grupos'] as $g) {
            $mais = $g['n'] > 1 ? ' (' . $g['n'] . ' registros)' : '';
            $partes[] = $g['tipo'] === 'candidato'
                ? 'Em ' . $g['ano'] . ', candidato eleito a ' . $g['cargo'] . ' consta como sócio da empresa' . $mais
                : 'Em ' . $g['ano'] . ', ' . ($g['tipo'] === 'pj' ? 'a própria empresa' : 'sócio que já era sócio') . ' doou a candidato eleito a ' . $g['cargo'] . $mais;
        }
        $t = implode('; ', $partes) . '; o benefício começou em ' . date('d/m/Y', (int) strtotime($av['r'])) . ' (' . $origem . '), dentro do mandato.';
        if ($av['c1']) {
            $t .= ' Um sócio entrou entre a eleição e o benefício.';
        }
        if ($outras > 0) {
            $t .= ' O mesmo doador aparece em ' . self::contagem($outras, 'outra raiz', 'outras raízes') . ' com benefício.';
        }
        return $t;
    }

    /** Cartão BEN-DOA-01 da ficha, ou null. Tabela ausente (42S02): sem cartão. @return array<string,mixed>|null */
    private static function doacaoDaEmpresa(string $raiz, array $sefaz, array $cppde): ?array
    {
        $ref = self::referenciaBeneficio($sefaz, $cppde);
        if ($ref === null) {
            return null;
        }
        try {
            $doacoes = Banco::todos('SELECT ano, tipo, era_socio, candidato_cargo, candidato_nome, eleito, data, doador_nome, cpf_mascarado'
                . ' FROM empresa_doacao WHERE raiz = :r AND eleito = 1', ['r' => $raiz]);
            if (!$doacoes) {
                return null;
            }
            $entradas = array_column(Banco::todos('SELECT entrada FROM empresa_socio WHERE raiz = :r AND entrada IS NOT NULL', ['r' => $raiz]), 'entrada');
            $av = self::avaliarDoacao($doacoes, $ref[0], $entradas);
            if ($av === null) {
                return null;
            }
            $outras = [];
            foreach ($av['socios'] as $s) {
                if ((string) $s['doador_nome'] === '' || (string) $s['cpf_mascarado'] === '' || (string) $s['candidato_nome'] === '') {
                    continue;
                }
                foreach (Banco::todos(
                    'SELECT DISTINCT d.raiz FROM empresa_doacao d WHERE d.raiz <> :r AND d.doador_nome = :n AND d.cpf_mascarado = :c'
                    . ' AND d.ano = :a AND d.candidato_nome = :cn AND (EXISTS (SELECT 1 FROM beneficio_fiscal bf WHERE bf.raiz = d.raiz AND bf.presente = 1)'
                    . " OR EXISTS (SELECT 1 FROM beneficio_cppde bc WHERE bc.raiz = d.raiz AND bc.presente = 1 AND LOWER(TRIM(bc.resultado)) = 'deferido'))"
                    . ' ORDER BY d.raiz LIMIT ' . self::LIMITE_LIGACOES,
                    ['r' => $raiz, 'n' => $s['doador_nome'], 'c' => $s['cpf_mascarado'], 'a' => (int) $s['ano'], 'cn' => $s['candidato_nome']]
                ) as $o) {
                    $outras[(string) $o['raiz']] = true;
                }
            }
            $outras = array_map('strval', array_keys($outras));
            sort($outras, SORT_STRING);
        } catch (Throwable $e) {
            if (!($e instanceof PDOException && $e->getCode() === '42S02')) {
                error_log((string) $e);
            }
            return null;
        }
        $links = [['Doações eleitorais', '#c-doacoes'], ['Benefícios fiscais', '#c-ben'], ['Sócios', '#c-soc']];
        foreach (array_slice($outras, 0, 5) as $o) {
            $links[] = ['Raiz ' . $o, '/painel/empresa/' . rawurlencode($o)];
        }
        $c = self::cartao('BEN-DOA-01', self::porqueDoacao($av, $ref[1], count($outras)), $links);
        if ($c !== null) {
            $c['restrito'] = true;
        }
        return $c;
    }

    /**
     * Raízes com benefício presente que disparam o gatilho da T26 (mesma lógica pura do cartão), para o filtro de /painel/beneficios.
     * Tabela ausente: []. @return array<int,string>
     */
    public static function raizesComDoacao(): array
    {
        try {
            $linhas = Banco::todos('SELECT raiz, ano, tipo, era_socio, candidato_cargo, eleito, data FROM empresa_doacao WHERE eleito = 1'
                . " AND (tipo IN ('pj', 'candidato') OR era_socio = 'sim') AND raiz IN ("
                . 'SELECT raiz FROM beneficio_fiscal WHERE presente = 1 UNION SELECT raiz FROM beneficio_cppde WHERE presente = 1)');
            if (!$linhas) {
                return [];
            }
            $por = [];
            foreach ($linhas as $l) {
                $por[(string) $l['raiz']][] = $l;
            }
            $in = implode(',', array_fill(0, count($por), '?'));
            $raizes = array_map('strval', array_keys($por));
            $ben = [];
            foreach (Banco::todos("SELECT raiz, inicio FROM beneficio_fiscal WHERE presente = 1 AND raiz IN ($in)", $raizes) as $l) {
                $ben[(string) $l['raiz']]['sefaz'][] = $l;
            }
            foreach (Banco::todos("SELECT raiz, data_protocolo, resultado FROM beneficio_cppde WHERE presente = 1 AND raiz IN ($in)", $raizes) as $l) {
                $ben[(string) $l['raiz']]['cppde'][] = $l;
            }
            $ent = [];
            foreach (Banco::todos("SELECT raiz, entrada FROM empresa_socio WHERE entrada IS NOT NULL AND raiz IN ($in)", $raizes) as $l) {
                $ent[(string) $l['raiz']][] = $l['entrada'];
            }
        } catch (Throwable $e) {
            if (!($e instanceof PDOException && $e->getCode() === '42S02')) {
                error_log((string) $e);
            }
            return [];
        }
        $saida = [];
        foreach ($por as $raiz => $doacoes) {
            $raiz = (string) $raiz;
            $ref = self::referenciaBeneficio($ben[$raiz]['sefaz'] ?? [], $ben[$raiz]['cppde'] ?? []);
            if (self::avaliarDoacao($doacoes, $ref[0] ?? null, $ent[$raiz] ?? []) !== null) {
                $saida[] = $raiz;
            }
        }
        sort($saida, SORT_STRING);
        return $saida;
    }

    private static function normaliza(string $s): string
    {
        return trim((string) preg_replace('/\s+/', ' ', Empresas::semAcento(trim($s))));
    }

    private static function contagem(int $n, string $singular, string $plural): string
    {
        return $n . ' ' . ($n === 1 ? $singular : $plural);
    }

    /** @return array<string,mixed>|null */
    private static function cartao(string $id, string $porque, array $links = [], string $resumo = '', string $rotuloFato = 'Por que aparece'): ?array
    {
        $t = self::trilha($id);
        if (!$t) {
            return null;
        }
        $tem = false;
        foreach ($links as $l) {
            if (($l[1] ?? '') === '/painel/caminhos#' . $id) {
                $tem = true;
                break;
            }
        }
        if (!$tem) {
            $links[] = ['Trilha completa', '/painel/caminhos#' . $id];
        }
        return [
            'id' => $id,
            'titulo' => $t['titulo'],
            'rotulo_fato' => $rotuloFato,
            'porque' => $porque,
            'resumo' => $resumo,
            'conferir' => $t['passos'],
            'limites' => $t['limites'],
            'fontes' => $t['fontes'],
            'links' => $links,
        ];
    }
}
