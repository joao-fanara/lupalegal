# 08 · Fornecedores sancionados

Código: `Sancionados::lista` (`app/Sancionados.php`). Tela: `/painel/sancionados?filtro=todos|alcanca|posterior`.
**Leitura pura**: não cria fator nem muda score [SAN-06]. Usa a mesma regra de alcance da ficha ([EMP-05]) para não haver duas verdades sobre a mesma sanção.

```mermaid
flowchart TD
    S(["Sanção federal de pessoa jurídica (CEIS/CNEP)"]) --> V{"Vigente? [SAN-01]<br/>fim hoje ou depois, OU sem fim com categoria<br/>impedimento, proibição, inidoneidade ou suspensão"}
    V -- não --> X["fora"]
    V -- sim --> C{"Há contrato no SIGA com o mesmo CNPJ,<br/>com data e não cancelado ou rejeitado? [SAN-02]"}
    C -- não --> X
    C -- sim --> AG["Agrupa por CNPJ: soma o valor dos contratos distintos<br/>(processo, data, valor) e lista as unidades"]
    AG --> AL{"A sanção alcança o Estado do RJ? [SAN-03]"}
    AL -- não --> NA["alcanca = não"]
    AL -- sim --> SA["alcanca = sim"]
    SA --> PO{"Período do contrato diante da sanção? [SAN-04]"}
    PO -- antes --> PN["contrato anterior ao início"]
    PO -- durante --> PS["posterior = sim; assinado do início em diante"]
    PO -- indefinido --> PI["data ausente ou inválida"]
    NA & PS & PN & PI --> ORD["Ordena por valor decrescente; até 300 empresas [SAN-05]"]
    ORD --> FI{"filtro"}
    FI -- todos --> T["todas"]
    FI -- alcanca --> T2["só alcanca = sim"]
    FI -- posterior --> T3["só posterior = sim"]
```

O resumo da tela (empresas, quantas alcançam, quantas têm contrato durante a sanção, valor) é calculado antes do filtro. Cada contrato é contado uma vez, no período mais avançado entre indefinido, antes e durante. "Posterior" é o contrato assinado do início da sanção em diante. A lista só tem sanção vigente, então ele cai sempre durante ela. Até 22/12/2026 o filtro procurava contrato depois do fim e dava sempre zero. É a mesma leitura do filtro do CADIM ([24](24-cadim.md)).
