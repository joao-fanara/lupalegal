# 06 · Órgãos: exposição das pastas a fornecedores com indício

Código: `Empresas::riscosContratos` (contadores por pasta) e `Empresas::exposicaoOrgaos` (`app/Empresas.php`).
Telas: `/painel/orgaos`, `/painel/orgao/{slug}`, bloco da Visão geral (`/painel`).
O indicador **mede exposição, não avalia o órgão** (comentário de `exposicaoOrgaos`). Cada `[ORG-nn]` está no [catálogo](regras.json).

## 6.1 Contagem por pasta

```mermaid
flowchart TD
    C(["Cada contrato avaliado no score por contrato (04)"]) --> P["Pasta canônica da entidade (Empresas::canonico)"]
    C --> BL{"Data para o período: assinatura do original,<br/>mas se a assinatura vier depois da 1ª publicação,<br/>vale a publicação [ORG-04]"}
    BL --> B2{"Ano de 2007 em diante?"}
    B2 -- sim --> B3["Bloco de 4 anos: 2007-2010, 2011-2014,<br/>2015-2018, 2019-2022, 2023-2026..."]
    B2 -- não --> B4["Só no período 'todos'"]
    P --> CNT["Em 'todos' e no bloco:<br/>avaliados +1; fornecedor (raiz) +1"]
    B3 --> CNT
    B4 --> CNT
    CNT --> FT{"O contrato tem fatores que contam?"}
    FT -- sim --> FC["Cada fator: +1 no contador da pasta"]
    FT --> NV{"Nível alto ou médio? [ORG-05]"}
    NV -- sim --> CI["com_indicio +1"]
```

## 6.2 Eixos e percentis

```mermaid
flowchart TD
    A(["Pasta no período escolhido"]) --> Z{"Avaliados maior que zero?"}
    Z -- não --> X["fora"]
    Z -- sim --> E["Cinco eixos [ORG-01] = contratos do eixo / avaliados<br/>sanção: sancionada_na_assinatura<br/>indício: empresa_alto + empresa_medio<br/>direta: contratacao_direta + emergencial + emergencial_irregular<br/>prazo: prazo_curto<br/>top5: contratos dos 5 maiores fornecedores"]
    E --> PQ{"Menos de 30 contratos avaliados? [ORG-03]"}
    PQ -- sim --> PE["Pasta pequena: sem percentil"]
    PQ -- não --> PC["Percentil entre as pastas grandes [ORG-02]:<br/>100 × (quantas têm proporção menor) / (n − 1)<br/>empate fica no percentil mais baixo;<br/>com uma só pasta grande, 0"]
    PC --> MD["Mediana da proporção e do percentil por eixo"]
```

Observação para auditoria: o eixo "indício" soma `empresa_alto` e `empresa_medio`, mas como os dois são do mesmo grupo, um contrato conta no máximo uma vez nesse eixo; já o eixo "direta" soma três fatores do mesmo grupo, também no máximo um por contrato ([CON-24]).
