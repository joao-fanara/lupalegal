# 02 · Score por empresa: da base à fila

Código: `Empresas::riscos` (`app/Empresas.php`), com pesos em `Empresas::PESOS`.
Telas: `/painel` (Visão geral), `/painel/empresas` (fila), `/painel/empresa/...` (ficha), `/painel/como-funciona`.
Os fatores, um a um, estão em [03-fatores-empresa](03-fatores-empresa.md). Cada `[EMP-nn]` está no [catálogo](regras.json) com arquivo e linha.

O score é **indício para priorizar verificação, nunca prova** (cabeçalho de `PESOS` e `AGENTS.md`, regra de falsos positivos).

## 2.1 Visão geral do cálculo

```mermaid
flowchart TD
    subgraph U["1. Universo da fila"]
        U1["Contratadas citadas no Diário com CNPJ<br/>escrito ou achado pela razão social<br/>(origem aproximada fica fora) [EMP-01]"]
        U2["Contratadas do SIGA sem contrato lido no Diário<br/>origem = siga [EMP-02]"]
    end

    subgraph F["2. Marcação dos fatores (ordem do código)"]
        F1["Sanções federais CEIS/CNEP [EMP-04..07]"]
        F2["Sócio sancionado [EMP-09]"]
        F3["Sanções do Estado - SIGA [EMP-08]"]
        F4["Receita: situação e abertura [EMP-11..13]"]
        F5["Vínculos entre contratadas e sucessão [EMP-14..17]"]
        F6["Sócio com nome de servidor [EMP-18]"]
        F7["CNPJ divergente [EMP-20]"]
        F8["Valor no SIGA [EMP-21]"]
        F9["Padrões de compra do SIGA [EMP-23..27]"]
        F1 --> F2 --> F3 --> F4 --> F5 --> F6 --> F7 --> F8 --> F9
    end

    U1 --> F1
    U2 --> F1
    NOTA["Cada fator guarda só o primeiro detalhe marcado<br/>e só para raiz que está no universo [EMP-03]"] -.-> F

    F9 --> E1{"Natureza jurídica começa por 1<br/>(administração pública)? [EMP-29]"}
    E1 -- sim --> FORA1["Sai da fila<br/>conta em excluidas_publicas"]
    E1 -- não --> E2{"Consórcio? natureza 2151, 1210, 1228<br/>ou nome começa por Consórcio [EMP-30]"}
    E2 -- sim --> E2A["Remove recem_aberta, sucessao<br/>e sucede_sancionada"]
    E2 -- não --> REV
    E2A --> REV["Aplica revisões dos analistas [EMP-31]<br/>falso positivo: fator sai da conta e aparece riscado<br/>dúvida: fator continua contando"]
    REV --> E3{"Sobrou fator ou há fator descartado? [EMP-32]"}
    E3 -- não --> FORA2["Não entra na fila"]
    E3 -- sim --> G["Só o mais grave de cada grupo [EMP-33]"]
    G --> PT["Pontos = soma dos pesos, teto 100 [EMP-34]"]
    PT --> NV{"Pontos [EMP-35]"}
    NV -- "50 ou mais" --> A["alto"]
    NV -- "25 a 49" --> M["médio"]
    NV -- "até 24" --> B["baixo"]
    A --> ORD["Fila: pontos decrescentes,<br/>empate pelo valor no SIGA [EMP-36]"]
    M --> ORD
    B --> ORD
```

## 2.2 Grupos: só o fator mais grave conta

Dentro de cada grupo vale o primeiro fator presente, na ordem abaixo; os outros do grupo não somam (`Empresas::fatoresQueContam`, [EMP-33]). Fatores fora de grupo somam sempre.

```mermaid
flowchart LR
    subgraph S["Sanções"]
        direction LR
        s1["sancao_vigente +30"] --> s2["condenada_lei_12846 +25"] --> s3["sancao_outro_ente +15"] --> s4["sancao_anterior +10"]
    end
    subgraph SU["Sucessão"]
        direction LR
        u1["sucede_sancionada +30"] --> u2["sucessao +15"]
    end
    subgraph SV["Sócio com nome de servidor"]
        direction LR
        v1["servidor_mesmo +25"] --> v2["servidor +12"] --> v3["ex_servidor +6"]
    end
    subgraph VA["Valor"]
        direction LR
        a1["valor_alto +10"] --> a2["valor_medio +5"]
    end
    subgraph L["Sem grupo: somam sempre"]
        direction TB
        l1["socio_sancionado +20"]
        l2["fracionamento +20"]
        l3["socio_mesmo_orgao +15"]
        l4["situacao +15"]
        l5["recem_aberta +12"]
        l6["concentracao +10"]
        l7["escalada +10"]
        l8["contato_mesmo_orgao +8"]
        l9["heterogeneo +8"]
        l10["cnpj_divergente +5"]
    end
```

Seta = ordem de gravidade: se o da esquerda existe, os da direita não contam.

## 2.3 Exemplo de conta

Uma empresa com `sancao_vigente` e `sancao_anterior`, `servidor` e `ex_servidor`, `recem_aberta` e `valor_medio`:

| Fator presente | Conta? | Pontos |
|---|---|---|
| `sancao_vigente` | sim (mais grave do grupo) | 30 |
| `sancao_anterior` | não (mesmo grupo) | 0 |
| `servidor` | sim | 12 |
| `ex_servidor` | não | 0 |
| `recem_aberta` | sim (sem grupo) | 12 |
| `valor_medio` | sim | 5 |
| **Total** | | **59 → alto** |

## 2.4 Quando o número muda

O resultado fica em cache e é recalculado quando muda qualquer item da versão [EMP-37]: a versão das regras (texto fixo no código), a edição da Receita, a data de extração do SIGA, o número de vínculos e de sócios, a tabela de pesos e as revisões (contagem, último id e última revogação). Marcar ou desfazer um falso positivo vale na hora.

Cada cálculo registra as datas das fontes usadas (`fontes`: edição da Receita, extração do SIGA e última edição do Diário).
