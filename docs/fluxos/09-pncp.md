# 09 · Publicação de contratos no PNCP (art. 94 da Lei 14.133)

Código: `app/PncpPublicacao.php`. Telas: `/painel/pncp` (por unidade; `?unidade=` lista os atrasados) e o bloco PNCP de `/painel/contrato`.
**Indicador do órgão, fora do score**: a obrigação de publicar é do órgão, não da empresa [PNC-04].

```mermaid
flowchart TD
    L(["Contrato no PNCP"]) --> R{"Recorte da tela por unidade [PNC-02]:<br/>tipo 'Contrato (termo inicial)', assinatura desde 2024-01-01,<br/>com unidade"}
    R -- não --> X["fora da tela por unidade<br/>(o bloco do contrato mostra qualquer tipo do mesmo processo)"]
    R -- sim --> D{"Tem assinatura e publicação em data válida? [PNC-01]"}
    D -- não --> X2["sem status (não conta)"]
    D -- sim --> I{"Publicação antes da assinatura?"}
    I -- sim --> INC["inconsistente"]
    I -- não --> DU["Dias úteis da assinatura à publicação [CON-17]"]
    DU --> P{"Dias úteis"}
    P -- "até 10" --> NP["no_prazo"]
    P -- "11 a 20" --> FD["fora_se_direta<br/>(prazo de 10 na contratação direta,<br/>20 na licitação; o portal ainda não separa)"]
    P -- "mais de 20" --> FO["fora (em qualquer caso)"]
    NP & FD & FO & INC --> U["Por unidade: total, até 10, 11 a 20, mais de 20,<br/>inconsistentes e mediana dos dias"]
    U --> O["Ordem: mais de 20 decrescente, depois total [PNC-03]"]
    FO --> AT["Lista de atrasados da unidade:<br/>do mais atrasado ao menos, até 200"]
```
