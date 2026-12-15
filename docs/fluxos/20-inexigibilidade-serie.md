# 20 · Alertas de contratação: inexigibilidade em série e contrato fora do ramo

Código: `app/Empresas.php` (`inexigibilidades`, `serieInexigibilidade`, `rotinaInexigibilidade`, `reforcosInexigibilidade`, `inexigibilidadesEmSerie`, `categoriaRamoObjeto`, `ramoForaDoPrincipal`, `foraDoRamo`, `foraDoRamoLista`). Tela: `/painel/inexigibilidade-em-serie` (menu "Alertas de contratação", duas seções); o alerta também aparece na ficha da empresa ([14](14-ficha-empresa.md)).
É **contexto para verificação, fora do score**: não pontua e não é prova de irregularidade. Nunca vai à ficha pública nem ao site público.
Cada `[INX-nn]` está no [catálogo](regras.json).

```mermaid
flowchart TD
    C(["Contratos por inexigibilidade da raiz no SIGA<br/>(linhas válidas: com data e unidade, sem cancelado ou rejeitado)"]) --> R{"Ente público ou atividade de rotina?<br/>(natureza 1xxx, 2011, 2038; CNAE 35, 36, 37, 38, 53, 61, 64, 65, 66, 84) [INX-02]"}
    R -- sim --> X["Sem série"]
    R -- não --> J["Para cada contrato como início, janela de 180 dias (inclusive);<br/>vale a de mais unidades distintas, empate pelo maior valor [INX-01]"]
    J --> M{"2 unidades ou mais<br/>e R$ 5 milhões ou mais na janela?"}
    M -- não --> X
    M -- sim --> S["Série: unidades, contratos, valor e período"]
    S --> F["Reforços [INX-03]: CNAE de eventos, objeto de curso ou vaga,<br/>objeto de evento ou patrocínio, sede fora do RJ,<br/>capital abaixo de 5% do maior contrato"]
    S --> L["Lista /painel/inexigibilidade-em-serie [INX-04]:<br/>por valor da janela, com as apurações no Diário"]
    S --> A["Alerta na ficha do painel, antes da tabela de unidades [FIC-24]"]
```

## Contrato fora do ramo principal (RF-INX-4)

```mermaid
flowchart TD
    K(["Contratos do SIGA desde 2021 de sociedade empresária (natureza 2xxx)"]) --> K1["Categoria do objeto: a primeira de 9 padrões<br/>que casa e não é excluída [INX-05]"]
    K1 --> K2{"Soma da categoria de R$ 1 milhão ou mais? [INX-07]"}
    K2 -- não --> KX["Sem alerta"]
    K2 -- sim --> K3{"Divisão do CNAE principal compatível com a categoria? [INX-06]"}
    K3 -- sim --> KX
    K3 -- não --> K4{"Algum CNAE secundário compatível?"}
    K4 -- não --> KY["Fora: outro sinal, ainda com ruído"]
    K4 -- sim --> K5["Alerta: categoria, valor, contratos,<br/>CNAE principal e o secundário que cobre"]
    K5 --> K6["Bloco na ficha do painel e lista por valor [INX-08];<br/>reforço da série [INX-03]"]
```
