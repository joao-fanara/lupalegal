<?php
declare(strict_types=1);
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ativo(string $p): string {return $p;}
function data_br(?string $s): string {return $s ?: '-';}
final class AlerjLicitacoes {
    const FILTROS=['abertas','ativas','suspensas','todas'];
    const MODALIDADES=['E'=>['Pregao eletronico']];
    static function aviso($c){return 'Base inteiramente ficticia de teste.';}
    static function lista($f){return ['linhas'=>[['sessao'=>'2027-01-04 18:00:00','titulo'=>'Licitacao XYZ 001','processo'=>'XYZ/2027','na_pagina'=>true,'letra'=>'E','modalidade'=>'Pregao eletronico','situacao'=>'Ativa','objeto'=>'Objeto ficticio','valor'=>12345.67,'documentos'=>[]]],'resumo'=>['carregada'=>true,'carga'=>null,'total'=>8,'abertas'=>1,'valor_abertas'=>12345.67,'por_modalidade'=>['E'=>8],'cobertura'=>'Exemplo sem dados reais.']];}
}
if (getenv('LUPA_TEMA_CLARO')==='1') $_COOKIE['painel_tema']='claro';
$modo=$argv[1]??'alerj';$acesso=['nome'=>'Teste','instituicao'=>'Base ficticia','expira'=>'2027-01-03 15:00:00'];
$caminho='/painel/alerj-licitacoes';$titulo='Controles ficticios';
if ($modo==='alerj') {$_GET['f']=$argv[2]??'abertas';require __DIR__.'/../app/Views/painel/alerj-licitacoes.php';return;}
$grupos=[
 ['Camadas do mapa',['Orgaos','Fornecedores','Contratos','Vinculos','Dados de referencia']],
 ['Periodo',['Todos os anos','2026','2025','2024','2023']],
 ['ALERJ contratos',['Todos','Vigentes','Fim de vigencia ja alcancado','Sem data de fim']],
 ['Bases de beneficios',['Beneficios em vigor (100)','Beneficios fiscais (1.500)','Concessoes registradas (240)']],
 ['Emendas',['Todas','Executadas','Nao executadas']],
 ['Ordenar a lista',['Ordenar por volume','Ordenar por concentracao de fornecedores','Ordenar por contratacao direta','Ordenar por sancoes']],
 ['Sancoes',['Todas','Vigentes','Com efeito sobre o RJ','Contratos posteriores']],
 ['CADIM',['Todos','Ativos','Inativos']],
];
ob_start(); ?><h1 class="titulo">Controles ficticios</h1><?php foreach ($grupos as [$nome,$itens]): ?><section class="painel"><h2><?=e($nome)?></h2><nav class="abas" aria-label="<?=e($nome)?>"><?php foreach ($itens as $i=>$item): ?><a href="?op=<?= $i ?>"<?= $i===0?' aria-current="page"':'' ?>><?=e($item)?></a><?php endforeach; ?></nav></section><?php endforeach; ?><section class="painel"><form class="filtros"><p class="campo campo--acoes"><button type="submit" class="botao">Aplicar filtros</button><a href="#limpar">Limpar</a></p></form><p><button class="botao-copiar" type="button">Copiar n.</button><a class="botao" href="#voltar">Voltar</a> <button class="botao" hidden>Oculto</button></p></section><?php $conteudo=ob_get_clean();require __DIR__.'/../app/Views/painel/_layout.php';
