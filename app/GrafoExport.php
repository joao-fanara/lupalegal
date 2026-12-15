<?php
/**
 * Exportação do grafo de relações da empresa em formato de texto para outros programas.
 *
 * O grafo da ficha é um desenho; aqui ficam os mesmos nós e arestas em JSON e GraphML
 * (Gephi, Cytoscape, yEd, Graphviz via conversão). Diferente do desenho, a exportação
 * traz as listas completas, sem o corte de 6/8/4 nós e sem o nó "+N".
 *
 * LGPD: só o que a ficha já mostra. Nunca CPF, nunca o CPF mascarado; o nome do sócio
 * aparece porque é o elo da relação. A rota exige sessão do painel.
 */
declare(strict_types=1);

require_once __DIR__ . '/Empresas.php';                 // nomePessoa, sigla, rotuloOrgao
require_once __DIR__ . '/Views/painel/_grafo.php';      // PG_TIPOS, pn_grafo_candidatos

final class GrafoExport
{
    /** Modelo único: nós e arestas, sem coordenadas. */
    public static function modelo(array $empresa, array $socios, array $vinculos, array $sancoes, array $orgaos, array $doacoes, array $tomadas, array $beneficios = []): array
    {
        $nos = [];
        $arestas = [];
        $nivelDe = static fn (?string $n): ?string => defined('PN_NIVEIS') && isset(PN_NIVEIS[(string) $n]) ? (string) $n : null;
        $niveis = [];
        if ($vinculos) {
            foreach (Empresas::riscosEmCache()['itens'] as $i) {
                $niveis[(string) $i['raiz']] = (string) $i['nivel'];
            }
        }

        $idEmpresa = 'empresa-' . preg_replace('/\D/', '', (string) $empresa['raiz']);
        $nos[$idEmpresa] = [
            'id' => $idEmpresa, 'tipo' => 'empresa', 'rotulo' => (string) $empresa['nome'],
            'raiz' => (string) $empresa['raiz'], 'cnpj' => $empresa['cnpj'] ?? null,
            'nivel' => $nivelDe($empresa['nivel'] ?? null),
        ];

        $idSocio = [];
        foreach ($socios as $s) {
            $nome = (string) $s['nome'];
            $pessoa = Empresas::nomePessoa($nome);
            $id = 'socio-' . substr(sha1($pessoa), 0, 12);
            $idSocio[$pessoa] = $id;
            $nos[$id] = [
                'id' => $id, 'tipo' => 'socio', 'rotulo' => $nome,
                'qualificacao' => $s['qualificacao'] ?? null, 'entrada' => $s['entrada'] ?? null,
            ];
            $arestas[] = ['de' => $idEmpresa, 'para' => $id, 'tipo' => 'socio', 'rotulo' => 'sócio ou administrador'];
        }

        foreach ($vinculos as $v) {
            $outra = $v['outra'];
            $raizOutra = (string) $outra[0];
            $idOutra = 'empresa-' . preg_replace('/\D/', '', $raizOutra);
            $tipos = array_map(static fn ($t) => PG_TIPOS[$t] ?? (string) $t, (array) $v['tipos']);
            if (!empty($v['sucessao'])) {
                $tipos[] = 'possível sucessora';
            }
            $nos[$idOutra] = [
                'id' => $idOutra, 'tipo' => 'empresa_vinculada', 'rotulo' => (string) $outra[1],
                'raiz' => $raizOutra, 'nivel' => $nivelDe($niveis[$raizOutra] ?? null),
            ];
            $arestas[] = [
                'de' => $idEmpresa, 'para' => $idOutra, 'tipo' => 'vinculo',
                'rotulo' => implode('; ', $tipos),
                'comuns' => array_map([Empresas::class, 'sigla'], (array) ($v['comuns'] ?? [])),
            ];
            if (in_array('socio', (array) $v['tipos'], true)) {
                $texto = mb_strtoupper(implode(' ', (array) $v['detalhes']));
                foreach ($idSocio as $pessoa => $idS) {
                    if (mb_strpos($texto, $pessoa) !== false) {
                        $arestas[] = ['de' => $idS, 'para' => $idOutra, 'tipo' => 'socio_em_comum', 'rotulo' => 'sócio em comum'];
                    }
                }
            }
        }

        arsort($orgaos);
        foreach ($orgaos as $sigla => $n) {
            $idOrgao = 'orgao-' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $sigla);
            $nos[$idOrgao] = [
                'id' => $idOrgao, 'tipo' => 'orgao', 'rotulo' => Empresas::sigla((string) $sigla),
                'nome' => Empresas::rotuloOrgao((string) $sigla), 'contratos' => (int) $n,
            ];
            $arestas[] = ['de' => $idEmpresa, 'para' => $idOrgao, 'tipo' => 'contrato', 'rotulo' => $n . ' contrato(s) ou ata(s)'];
        }

        foreach ($sancoes as $s) {
            $idSancao = 'sancao-' . substr(sha1(implode('|', [
                (string) ($s['tipo'] ?? ''), (string) ($s['orgao'] ?? ''), (string) ($s['inicio'] ?? ''), (string) ($s['processo'] ?? ''),
            ])), 0, 12);
            $nos[$idSancao] = [
                'id' => $idSancao, 'tipo' => 'sancao', 'rotulo' => (string) ($s['tipo'] ?? 'sanção'),
                'orgao' => $s['orgao'] ?? null, 'vigente' => !empty($s['vigente']),
                'inicio' => $s['inicio'] ?? null, 'fim' => $s['fim'] ?? null,
                'processo' => $s['processo'] ?? null, 'fonte' => $s['fonte'] ?? null,
            ];
            $arestas[] = ['de' => $idEmpresa, 'para' => $idSancao, 'tipo' => 'sancao', 'rotulo' => !empty($s['vigente']) ? 'vigente' : 'não vigente'];
        }

        foreach (pn_grafo_candidatos($doacoes) as $c) {
            $idCand = 'candidato-' . substr(sha1($c['ano'] . '|' . Empresas::nomePessoa($c['nome'])), 0, 12);
            $nos[$idCand] = [
                'id' => $idCand, 'tipo' => 'candidato', 'rotulo' => $c['nome'],
                'cargo' => $c['cargo'], 'ano' => $c['ano'], 'codigos' => $c['codigos'], 'valor' => $c['valor'],
            ];
            foreach ($c['proprios'] as $pessoa => $nome) {
                if (isset($idSocio[$pessoa])) {
                    $arestas[] = ['de' => $idSocio[$pessoa], 'para' => $idCand, 'tipo' => 'doacao', 'rotulo' => 'é o sócio (eleito)'];
                }
            }
            $fora = [];
            foreach ($c['doadores'] as $pessoa => $nome) {
                if (isset($idSocio[$pessoa])) {
                    $arestas[] = ['de' => $idSocio[$pessoa], 'para' => $idCand, 'tipo' => 'doacao', 'rotulo' => 'doou'];
                } else {
                    $fora[] = $nome;
                }
            }
            if ($fora) {
                $arestas[] = ['de' => $idEmpresa, 'para' => $idCand, 'tipo' => 'doacao', 'rotulo' => 'sócio doou', 'detalhe' => implode('; ', $fora)];
            }
            if ($c['pj']) {
                $arestas[] = ['de' => $idEmpresa, 'para' => $idCand, 'tipo' => 'doacao', 'rotulo' => 'a empresa doou'];
            }
            foreach ($c['orgaos'] as $sigla) {
                $idOrgao = 'orgao-' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $sigla);
                if (isset($nos[$idOrgao])) {
                    $arestas[] = ['de' => $idCand, 'para' => $idOrgao, 'tipo' => 'mandato', 'rotulo' => $c['pastas'] ? 'chefiou a pasta' : 'contrato no mandato'];
                }
            }
        }

        foreach ($tomadas as $t) {
            $idTom = 'tomada-' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $t['id']);
            $nos[$idTom] = [
                'id' => $idTom, 'tipo' => 'tomada_contas', 'rotulo' => (string) ($t['no'] ?? 'Tomada de contas'),
                'data' => $t['data_pub'] ?? null, 'orgao' => $t['orgao'] ?? null,
                'url' => portal('/ato/' . rawurlencode((string) $t['id'])),
            ];
            $arestas[] = ['de' => $idEmpresa, 'para' => $idTom, 'tipo' => 'tomada_contas', 'rotulo' => 'cita a empresa'];
        }

        foreach ($beneficios as $b) {
            $idBen = (string) ($b['id'] ?? '');
            if ($idBen === '') {
                $idBen = 'beneficio-' . substr(sha1((string) ($b['chave'] ?? '')), 0, 12);
            }
            $nos[$idBen] = [
                'id' => $idBen, 'tipo' => 'beneficio_fiscal', 'rotulo' => (string) ($b['rotulo'] ?? 'Benefício fiscal'),
                'fonte' => $b['fonte'] ?? null, 'norma' => $b['norma'] ?? null, 'tipos' => $b['tipos'] ?? null,
                'inicio' => $b['inicio'] ?? null, 'fim' => $b['fim'] ?? null, 'processo' => $b['processo'] ?? null,
                'cnpj' => $b['cnpj'] ?? null, 'situacao' => $b['situacao'] ?? null,
                'incentivo_resultado' => $b['incentivo_resultado'] ?? null,
                'incentivo_publicacao' => $b['incentivo_publicacao'] ?? null,
                'incentivo_renuncia' => $b['incentivo_renuncia'] ?? null,
                'incentivo_investimento' => $b['incentivo_investimento'] ?? null,
                'incentivo_empregos' => $b['incentivo_empregos'] ?? null,
            ];
            $rotulo = ($b['fonte'] ?? '') === 'CODIN/CPPDE'
                ? 'pedido de incentivo deferido (CPPDE)'
                : (!empty($b['incentivo_resultado']) ? 'benefício fiscal de ICMS e incentivo CPPDE' : 'benefício fiscal de ICMS');
            $arestas[] = ['de' => $idEmpresa, 'para' => $idBen, 'tipo' => 'beneficio_fiscal', 'rotulo' => $rotulo];
        }

        return [
            'formato' => 'lupalegal.grafo/1',
            'gerado_em' => date('c'),
            'empresa' => [
                'raiz' => (string) $empresa['raiz'], 'nome' => (string) $empresa['nome'],
                'cnpj' => $empresa['cnpj'] ?? null, 'nivel' => $nivelDe($empresa['nivel'] ?? null),
            ],
            'nos' => array_values($nos),
            'arestas' => $arestas,
            'fontes' => ['Receita (sócios e endereço)', 'Portal de Compras SIGA (contratos e sanções)',
                'Diário Oficial (contratos e atos)', 'CGU CEIS/CNEP (sanções)', 'TSE (doações)',
                'SEFAZ-RJ BEFIS (benefícios fiscais de ICMS)', 'CODIN CPPDE (pedidos e decisões de incentivo)'],
            'aviso' => 'Relações para verificação; não prova de irregularidade. Dados pessoais restritos à fiscalização (LGPD); sem CPF.',
        ];
    }

    public static function json(array $modelo): string
    {
        return json_encode($modelo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }

    public static function graphml(array $modelo): string
    {
        $h = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<graphml xmlns="http://graphml.graphdrawing.org/xmlns" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"'
            . ' xsi:schemaLocation="http://graphml.graphdrawing.org/xmlns http://graphml.graphdrawing.org/xmlns/1.0/graphml.xsd">' . "\n";
        foreach (['rotulo', 'tipo', 'nivel', 'orgao', 'qualificacao', 'entrada', 'cargo', 'ano', 'data', 'url', 'contratos', 'vigente',
            'fonte', 'norma', 'tipos', 'inicio', 'fim', 'processo', 'situacao', 'cnpj', 'incentivo_resultado',
            'incentivo_publicacao', 'incentivo_renuncia', 'incentivo_investimento', 'incentivo_empregos'] as $k) {
            $h .= '  <key id="n-' . $k . '" for="node" attr.name="' . $k . '" attr.type="string"/>' . "\n";
        }
        $h .= '  <key id="e-relacao" for="edge" attr.name="relacao" attr.type="string"/>' . "\n"
            . '  <key id="e-tipo" for="edge" attr.name="tipo" attr.type="string"/>' . "\n"
            . '  <graph id="grafo" edgedefault="directed">' . "\n";
        foreach ($modelo['nos'] as $no) {
            $h .= '    <node id="' . e((string) $no['id']) . '">' . "\n";
            foreach ($no as $k => $v) {
                if ($k === 'id' || $v === null || $v === '') {
                    continue;
                }
                $h .= '      <data key="n-' . e($k) . '">' . e(is_array($v) ? implode(', ', $v) : (is_bool($v) ? ($v ? 'sim' : 'não') : (string) $v)) . '</data>' . "\n";
            }
            $h .= '    </node>' . "\n";
        }
        foreach ($modelo['arestas'] as $i => $a) {
            $h .= '    <edge id="a' . ($i + 1) . '" source="' . e((string) $a['de']) . '" target="' . e((string) $a['para']) . '">' . "\n"
                . '      <data key="e-relacao">' . e((string) ($a['rotulo'] ?? '')) . '</data>' . "\n"
                . '      <data key="e-tipo">' . e((string) ($a['tipo'] ?? '')) . '</data>' . "\n"
                . '    </edge>' . "\n";
        }
        return $h . '  </graph>' . "\n" . '</graphml>' . "\n";
    }
}
