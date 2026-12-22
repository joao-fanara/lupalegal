# 10 · Fluxos: carteiras de fornecedores, ano contra ano

Código: `app/Fluxos.php`. Tela: `/painel/fluxos`. Comparação descritiva, fora do score.
Cada `[FLX-nn]` está no [catálogo](regras.json).

```mermaid
flowchart TD
    A(["Ano pedido"]) --> V{"Entre 2023 e o ano atual? [FLX-01]"}
    V -- não --> AT["usa o ano atual"]
    V -- sim --> OK["usa o ano pedido"]
    AT & OK --> PER{"É o ano atual?"}
    PER -- sim --> P1["Atual: 1º/jan até hoje<br/>Anterior: 1º/jan até o mesmo dia do ano anterior<br/>(29/02 vira 28/02)"]
    PER -- não --> P2["Atual e anterior: ano civil inteiro"]
    P1 & P2 --> B["Contratos do SIGA nos dois períodos com [FLX-02]:<br/>status Ativo ou Encerrado, valor maior que zero, unidade preenchida"]
    B --> T["Total por unidade e período: TODOS os fornecedores"]
    B --> F{"Natureza 2046, 2054 ou 2062 (S.A. aberta,<br/>S.A. fechada, Ltda.) e CNPJ de 14 posições? [FLX-03]"}
    F -- não --> X["não vira par (mas entra no total da unidade)"]
    F -- sim --> PAR["Par unidade + CNPJ: valor e nº de contratos por período"]
    PAR --> PC["Participação = valor do par / total da unidade no período [FLX-04]"]
    T --> PC
    PC --> G["Ganho = participação atual − anterior (pontos percentuais);<br/>sem um dos períodos, sem ganho"]
```
