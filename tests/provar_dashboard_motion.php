<?php
/**
 * Renderiza as views REAIS do painel com dados inteiramente fictícios, sem configuração ou banco.
 * Uso: php tests/provar_dashboard_motion.php geral|orgao|pequena|vazia [raiz do checkout]
 */
declare(strict_types=1);
$modo = $argv[1] ?? 'geral';
$raiz = $argv[2] ?? dirname(__DIR__);
final class Empresas {
    const EIXOS_ORGAO = [
        'sancao'=>['Sanção na assinatura','Sanção',[]],
        'indicio'=>['Empresa com indício','Indício',[]],
        'direta'=>['Contratação direta','Direta',[]],
        'prazo'=>['Prazo curto','Prazo',[]],
        'top5'=>['Concentração','Concentração',null]
    ];
    const PESOS_CONTRATO = ['ficticio'=>[0,'Sinal documental fictício'],'prazo'=>[0,'Prazo a conferir']];
    static function riscosEmCache(): array { return ['total'=>248,'itens'=>[],'fontes'=>['Receita'=>'Fictícia','SIGA'=>'2026-12-20','Diário'=>'2026-12-20'],'calculado'=>'2026-12-20']; }
    static function riscosContratosEmCache(): array { return ['total'=>248,'itens'=>[],'por_orgao'=>['xyz'=>['nome'=>'Órgão XYZ','n_fornecedores'=>0,'fornecedores'=>[],'fator'=>['ficticio'=>18,'prazo'=>12]]]]; }
    static function periodosOrgao($p): array { return ['todos']; }
    static function soPastas($p): array { return [$p]; }
    static function siglaOficial($s): string { return 'XYZ'; }
    static function exposicaoOrgaos($p,$min,$periodo): array {
        $mode=$GLOBALS['modo'];$pc=[72,57,86,38,62];
        $e=[];$med=[];foreach(array_keys(self::EIXOS_ORGAO) as $i=>$k){$e[$k]=['n'=>10+$i,'prop'=>(10+$i)/248,'pct'=>$pc[$i]];$med[$k]=['pct'=>50,'prop'=>.2];}
        $pasta=['nome'=>'Órgão XYZ','avaliados'=>248,'com_indicio'=>37,'pequena'=>$mode==='pequena','eixos'=>$e];
        return ['pastas'=>$mode==='vazia'?[]:['xyz'=>$pasta],'medianas'=>$med,'minimo'=>30,'n_grandes'=>5];
    }
}
final class Banco { static function um(string $q): array { return ['total'=>0]; } }
final class Leitura { static function orgaoCaso(string $p): ?array {return null;} static function orgaoPorChave(string $p): ?array {return null;} }
final class Texto { static function exibir(string $p): string { return e($p); } }
function e(?string $s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function ativo(string $p): string { return $p; }
function data_br(?string $iso): string {return $iso ?: '-';}
function classe_passo(string $p,float $pct): string {return $p.(int)round(max(0.0,min(100.0,$pct))/5);}
$acesso=['nome'=>'Teste','instituicao'=>'Base fictícia','expira'=>'2026-12-30 15:00:00'];
$csrf='ficticio';$chave='xyz';$caminho=$modo==='geral'?'/painel':'/painel/orgao/xyz';
$_SERVER['REQUEST_URI']=$caminho;
if (getenv('LUPA_TEMA_CLARO')==='1') $_COOKIE['painel_tema']='claro';
require $raiz.'/app/Views/painel/'.($modo==='geral'?'geral':'orgao').'.php';
