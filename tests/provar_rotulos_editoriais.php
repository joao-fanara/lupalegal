<?php
declare(strict_types=1);
require __DIR__ . '/../app/Dossies.php';
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ativo(string $p): string {return $p;}
function data_br(?string $s): string {return $s ?: '-';}
if (getenv('LUPA_TEMA_CLARO')==='1') $_COOKIE['painel_tema']='claro';
$acesso=['nome'=>'Teste','instituicao'=>'Base ficticia','expira'=>'2027-01-03 15:00:00'];
$caminho='/painel/dossies/xyz';$titulo='Dossie XYZ';
$texto=<<<'MD'
## Fornecedores e contratos
### Dados do exemplo
Um exemplo ficticio para avaliar a tipografia. **R$ 48 mil** de valor informado, sem conclusao de irregularidade.

| Fornecedor | UF | Aberta em | CNAE principal | Capital | Contratos XYZ | Valor | Modalidade |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Instituto XYZ ([raiz 00000000](/painel/empresa/00000000)) | RJ | 2009 | 8230-0/01, eventos | R$ 200 mil | 6 | R$ 48 mil | inexigibilidade |
| Empresa ABC | RJ | 2015 | 6201-5/01 | R$ 95 mil | 2 | R$ 12 mil | pregao |
MD;
$conteudo='<h1 class="titulo">Dossie XYZ</h1><article class="manual dossie">'.Dossies::markdown($texto).'</article><section class="painel"><h2>Ficha de exemplo</h2><h3>Identidade</h3><dl class="dados"><dt>UF</dt><dd>RJ</dd><dt>Capital</dt><dd>R$ 200 mil</dd></dl><span class="nivel nivel--alto">Alto</span> <span class="nivel nivel--medio">Medio</span> <span class="nivel nivel--baixo">Baixo</span><p><a href="#referencia">Fonte</a></p><div class="campo"><label for="exemplo">Filtro</label><input id="exemplo" value="XYZ"></div></section>';
require __DIR__.'/../app/Views/painel/_layout.php';
