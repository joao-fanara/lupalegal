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

O resumo da tela (empresas, quantas alcançam, quantas têm contrato durante a sanção, valor) é calculado antes do filtro. Cada registro federal é identificado pela chave primária do registro importado; CEIS e CNEP podem ter processo e início coincidentes, e a soma dos contratos não é duplicada. Registros distintos não comprovam penalidades jurídicas distintas.

Cada contrato é contado uma vez. Se houver múltiplas relações com sanções que alcançam o Estado, a evidência de assinatura durante uma sanção tem precedência; sem ela, depois precede antes, e indefinido fica por último. O fluxograma simplifica os caminhos mais usuais de contratos já assinados. Os limites do intervalo são inclusivos; fim ausente não é fim inválido. Data civil inválida, falta de data de contrato ou início e intervalo invertido ficam indefinidos. A situação "posterior" no filtro significa assinatura durante uma sanção que alcança o Estado, não irregularidade comprovada. Confira a fonte original. A lista considera sanções atualmente vigentes; a data de contratação é comparada ao intervalo da sanção. A leitura do CADIM ([24](24-cadim.md)) permanece independente.

Histórico: até 22/12/2026 o filtro procurava contrato depois do fim e dava sempre zero.
