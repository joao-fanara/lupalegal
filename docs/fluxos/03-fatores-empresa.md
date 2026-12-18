# 03 · Fatores do score por empresa

Código: `app/Empresas.php` (`riscos`, `fatoresSiga`, `vinculosInterno`, `sucessao`, `servidoresEmpresas` e as funções puras citadas).
A chave da empresa é a **raiz do CNPJ** (8 primeiros dígitos). Cada `[EMP-nn]` está no [catálogo](regras.json).

## 3.1 Tabela dos fatores (`Empresas::PESOS`)

| Fator | Peso | Grupo | Fonte declarada no código | Regras |
|---|---|---|---|---|
| `sancao_vigente` | +30 | sanções | SIGA, CGU (CEIS e CNEP) e ALERJ (CADIM) | EMP-04, EMP-05, EMP-06, EMP-08, CAD-10 |
| `condenada_lei_12846` | +25 | sanções | CGU (CNEP) | EMP-07 |
| `sancao_outro_ente` | +15 | sanções | CGU (CEIS e CNEP) | EMP-04, EMP-05 |
| `sancao_anterior` | +10 | sanções | SIGA, CGU e ALERJ (CADIM) | EMP-04, EMP-08, CAD-10 |
| `socio_sancionado` | +20 | — | Receita (sócios) e CGU | EMP-09, EMP-10 |
| `sucede_sancionada` | +30 | sucessão | Receita, SIGA e ALERJ (CADIM) (sanções) | EMP-16, EMP-17, CAD-12 |
| `sucessao` | +0 | sucessão | Receita e Diário | EMP-16, EMP-17 |
| `servidor_mesmo` | +25 | servidor | Receita (sócios) e Diário (nomeações) | EMP-18, EMP-19 |
| `servidor` | +12 | servidor | Receita e Diário | EMP-18, EMP-19 |
| `ex_servidor` | +0 | servidor | Receita e Diário (exonerações) | EMP-18, EMP-19 |
| `socio_mesmo_orgao` | +15 | — | Receita (sócios) | EMP-14, EMP-15 |
| `contato_mesmo_orgao` | +8 | — | Receita (estabelecimentos e sócios) | EMP-14 |
| `recem_aberta` | +12 | — | Receita (abertura) e Diário | EMP-13 |
| `capital_irrisorio` | +10 | — | Receita (capital social) e SIGA, contratos | EMP-42 |
| `concorrente_ligado_dono` | +25 | concorrente ligado | SIGA (participantes das licitações) e Receita (sócios) | EMP-43, EMP-44 |
| `concorrente_ligado_contato` | +10 | concorrente ligado | SIGA (participantes das licitações) e Receita | EMP-43, EMP-44 |
| `situacao` | +15 | — | Receita (situação cadastral) | EMP-11, EMP-12 |
| `cnpj_divergente` | +0 | — | Diário e Receita | EMP-20 |
| `valor_alto` | +0 | valor | SIGA, contratos | EMP-21 |
| `valor_medio` | +0 | valor | SIGA, contratos | EMP-21 |
| `fracionamento` | +20 | — | SIGA, contratos | EMP-22, EMP-23, EMP-24, EMP-28, EMP-40 |
| `concentracao` | +10 | — | SIGA, contratos | EMP-22, EMP-25 |
| `escalada` | +10 | — | SIGA, contratos | EMP-22, EMP-26 |
| `heterogeneo` | +8 | — | Diário e SIGA | EMP-22, EMP-27, EMP-28 |
| `dispensa_em_serie` | +20 | — | SIGA | EMP-41 |

Os pesos são escolha do portal, não norma (comentário de `PESOS`). O teste `tests/test_fluxos.py` falha se um peso desta tabela divergir do código.

## 3.2 Sanções da própria empresa

```mermaid
flowchart TD
    subgraph FED["CGU: sancao_federal, pessoa jurídica (lidas da mais recente para a mais antiga)"]
        A0(["Sanção federal da raiz"]) --> CN{"Cadastro = CNEP?<br/>[EMP-07]"}
        CN -- sim --> CN1["condenada_lei_12846 +25<br/>(PAR, Lei 12.846; não expira)"]
        A0 --> VG{"Vigente? [EMP-06]<br/>com fim: fim maior ou igual a hoje<br/>sem fim: categoria impedimento, proibição,<br/>inidoneidade ou suspensão"}
        VG -- não --> ANT1["sancao_anterior +10"]
        VG -- sim --> AL{"Alcança o Estado do RJ? [EMP-05]<br/>inidoneidade OU abrangência Todas as Esferas<br/>OU UF RJ e esfera estadual"}
        AL -- sim --> VIG1["sancao_vigente +30"]
        AL -- não --> OUT["sancao_outro_ente +15<br/>(Lei 14.133, art. 156, §§ 4º e 5º)"]
    end

    subgraph EST["Estado: siga_sancao (depois das federais)"]
        B0(["Sanção do SIGA da raiz"]) --> VS{"status = Vigente<br/>ou fim maior ou igual a hoje? [EMP-08]"}
        VS -- sim --> VIG2["sancao_vigente +30"]
        VS -- não --> ANT2["sancao_anterior +10"]
    end

    subgraph CAD["ALERJ: alerj_sancao, CADIM (depois do SIGA)"]
        C0(["Registro do CADIM da raiz, com início até T"]) --> CV{"Inidoneidade ou proibição<br/>e vigente? [CAD-10, CAD-15]"}
        CV -- sim --> VIG3["sancao_vigente +30"]
        CV -- não --> ANT3["sancao_anterior +10<br/>(suspensão, advertência, multa ou encerrado)"]
    end

    VIG1 & OUT & ANT1 & CN1 & VIG2 & ANT2 & VIG3 & ANT3 --> GR["Grupo das sanções: só o mais grave conta [EMP-33]"]
```

## 3.3 Sócio pessoa física sancionado

```mermaid
flowchart TD
    S0(["Sócio na base da Receita"]) --> M1{"Existe PF no CEIS/CNEP com<br/>o mesmo nome normalizado<br/>e o mesmo CPF mascarado (6 dígitos)?"}
    M1 -- não --> N["nada"]
    M1 -- sim --> Q{"Qualificação tem administrador, diretor,<br/>presidente, titular, empresário ou gerente?<br/>[EMP-10]"}
    Q -- "não (procurador, conselheiro,<br/>sócio simples, nulo)" --> N
    Q -- sim --> F["socio_sancionado +20 [EMP-09]<br/>(Lei 14.133, art. 160)"]
```

## 3.4 Receita: situação cadastral e abertura

```mermaid
flowchart TD
    R0(["Cadastro da raiz na Receita"]) --> NOME["Razão social da Receita substitui o nome do Diário"]
    R0 --> SIT{"Situação diferente de Ativa?"}
    SIT -- não --> X1["nada"]
    SIT -- sim --> REF["Referência = maior entre:<br/>última publicação no Diário,<br/>última contratação no SIGA,<br/>menor entre maior fim no SIGA e hoje [EMP-12]"]
    REF --> SC{"Sem data da situação, OU sem referência,<br/>OU data da situação até a referência? [EMP-11]"}
    SC -- não --> X2["nada: baixa depois do último ato<br/>com o Estado é fim normal da empresa"]
    SC -- sim --> F1["situacao +15"]

    R0 --> AB{"Abertura até a primeira publicação<br/>(ou 1ª contratação no SIGA)<br/>e menos de 365 dias antes dela? [EMP-13]"}
    AB -- não --> X3["nada (abertura depois do 1º ato não conta)"]
    AB -- sim --> F2["recem_aberta +12"]

    R0 --> CP{"Sociedade empresária (2xxx, sem cooperativa, consórcio,<br/>pública, mista e sociedades simples),<br/>capital > 0 e abaixo de 1% do maior contrato<br/>de R$ 1 milhão ou mais no SIGA? [EMP-42]"}
    CP -- não --> X4["nada (capital nulo ou zero é dado ausente)"]
    CP -- sim --> F3["capital_irrisorio +10"]

    R0 --> CL{"Venceu item de licitação do SIGA com resultado em que<br/>disputou o MESMO item com raiz ligada? [EMP-43]"}
    CL -- não --> X5["nada (a ligada que só perdeu não recebe)"]
    CL -- sim --> CLC{"Classe do vínculo [EMP-44]"}
    CLC -- "sócio dono nas duas ou sociedade" --> F4["concorrente_ligado_dono +25"]
    CLC -- "só endereço, telefone ou e-mail, sem S.A., estatal nem capital de R$ 100 mi ou mais" --> F5["concorrente_ligado_contato +10"]
```

## 3.5 Ligações entre contratadas (empresa_vinculo)

Os pares vêm de `empresa_vinculo` (sócio, sociedade, endereço, telefone, e-mail), montados por `vinculosInterno` no recorte do governo inteiro.

```mermaid
flowchart TD
    P0(["Par de contratadas A e B com vínculo"]) --> DN{"Há sócio PF (com CPF) dono nas duas?<br/>todas as qualificações são sócio, titular<br/>ou empresário, nenhuma procurador<br/>ou representante [EMP-15]"}
    DN --> CO{"As duas contratam com<br/>o mesmo órgão?"}
    CO -- não --> SUC
    CO -- sim --> T{"Tipo da ligação [EMP-14]"}
    T -- "dono em comum" --> F1["socio_mesmo_orgao +15<br/>nas duas"]
    T -- "sociedade, endereço,<br/>telefone ou e-mail" --> F2["contato_mesmo_orgao +8<br/>nas duas"]
    T -- "só diretor ou conselheiro em comum" --> X1["nada (estrutura normal de S.A.)"]
    F1 --> SUC
    F2 --> SUC
    X1 --> SUC

    SUC{"Ligadas por endereço,<br/>ou por sócio dono nas duas? [EMP-16]"} -- não --> X2["sem sucessão"]
    SUC -- sim --> OR["Antiga = a que começou antes<br/>(início = abertura ou 1ª publicação)"]
    OR --> JN{"A nova aparece a partir de<br/>última publicação da antiga menos 365 dias<br/>E continua depois da última da antiga? [EMP-16]"}
    JN -- não --> X2
    JN -- sim --> SA{"A antiga tem sanção<br/>(Estado ou CGU)? [EMP-17]"}
    SA -- sim --> F3["sucede_sancionada +30<br/>na nova"]
    SA -- não --> F4["sucessao +0 (contexto)<br/>na nova"]
```

Na sucessão, os tipos que valem são os "efetivos" de `vinculosInterno`: `sociedade` nunca conta, e `socio` só conta quando há dono nas duas; sobra o endereço. Já para `contato_mesmo_orgao`, `sociedade` conta. A sucessão é avaliada em todos os pares, com ou sem órgão em comum.

## 3.6 Sócio com nome de servidor

```mermaid
flowchart TD
    D0(["Decisões de pessoal no Diário:<br/>nomeação ou exoneração, não rejeitadas"]) --> N2{"Nome com 2 palavras ou mais? [EMP-19]"}
    N2 -- não --> X["ignorado"]
    N2 -- sim --> UL["Situação pela ÚLTIMA decisão lida:<br/>nomeação = servidor, exoneração = ex-servidor"]
    UL --> IG{"Nome normalizado igual ao<br/>de um sócio de contratada?"}
    IG -- não --> X
    IG -- sim --> SI{"Situação"}
    SI -- "ex-servidor" --> F3["ex_servidor +0 (contexto)"]
    SI -- servidor --> MO{"O órgão do cargo é um dos órgãos<br/>com que a empresa contrata?"}
    MO -- sim --> F1["servidor_mesmo +25"]
    MO -- não --> F2["servidor +12"]
    F1 & F2 & F3 --> G["Grupo servidor: só o mais grave [EMP-18]"]
```

Nome igual é indício: homônimos existem. A área interna mostra quantos CPFs mascarados diferentes têm esse nome.

## 3.7 Padrões de compra no SIGA

Todas as contas usam só linhas válidas do SIGA: com data, com unidade e status diferente de Cancelado ou Rejeitado [EMP-22].

```mermaid
flowchart TD
    subgraph FR["Fracionamento [EMP-23]"]
        f0(["Contratações da raiz"]) --> f1{"Tipo = Pequenas Compras, Dispensa de Licitação<br/>ou Eletrônico de Dispensa; não emergencial;<br/>regime diferente de 13.303?"}
        f1 -- não --> fx["fora"]
        f1 -- sim --> f2["Ramo pelo objeto [EMP-28]: sem categoria (genérico) fica fora<br/>Limite pelo regime, ano e ramo (obras ou compras) [EMP-24]:<br/>ano sem limite conhecido fica fora (não avaliável)"]
        f2 --> f3{"Valor abaixo do limite?<br/>(igual ao teto não é candidata)"}
        f3 -- não --> fx
        f3 -- sim --> f4["Agrupa por raiz, unidade, ano,<br/>regime, ramo e limite; soma em centavos"]
        f4 --> f5{"3 ou mais no grupo E soma igual ou acima do limite?"}
        f5 -- sim --> f6["fracionamento +20<br/>(detalhe do grupo de maior soma: ramo,<br/>maior parcela em % do limite, dias entre a primeira e a última)"]
        f5 -- não --> f7{"Raízes ligadas por dono em comum [EMP-40]<br/>somam 3 ou mais, soma igual ou acima do limite?"}
        f7 -- sim --> f8["fracionamento +20 em cada raiz do grupo<br/>('junto com ... (dono em comum)')"]
        f7 -- não --> fx
    end

    subgraph CC["Concentração [EMP-25]"]
        c0(["Unidade e ano, sem inexigibilidade"]) --> c1{"Total de R$ 5 milhões ou mais,<br/>10 contratos ou mais<br/>e 3 fornecedores ou mais?"}
        c1 -- não --> cx["fora"]
        c1 -- sim --> c2{"A raiz tem 50% ou mais do total?"}
        c2 -- sim --> c3["concentracao +10"]
        c2 -- não --> cx
    end

    subgraph ES["Escalada [EMP-26]"]
        e0(["Contratações da raiz na unidade,<br/>em ordem de data"]) --> e1{"A primeira vale de R$ 1 a R$ 100 mil?"}
        e1 -- não --> ex["fora"]
        e1 -- sim --> e2{"Depois dela, em outro dia e em até 24 meses,<br/>uma de R$ 1 milhão ou mais<br/>e 20 vezes maior ou mais?"}
        e2 -- sim --> e3["escalada +10"]
        e2 -- não --> ex
    end

    subgraph HE["Fornecedor heterogêneo [EMP-27]"]
        h0(["Contratos da raiz (SIGA + Diário),<br/>com categoria de objeto [EMP-28]"]) --> h1{"20 ou mais contratos, em 5 ou mais<br/>categorias, nenhuma com 70% ou mais?"}
        h1 -- sim --> h2["heterogeneo +8"]
        h1 -- não --> hx["fora"]
    end

    subgraph VL["Valor [EMP-21]"]
        v0(["Soma de valor_total no SIGA"]) --> v1{"10 milhões ou mais?"}
        v1 -- sim --> v2["valor_alto +0 (contexto)"]
        v1 -- não --> v3{"1 milhão ou mais?"}
        v3 -- sim --> v4["valor_medio +0 (contexto)"]
        v3 -- não --> vx["fora"]
    end
```

### Limites de dispensa por valor (`Empresas::limiteDispensa`, [EMP-24])

| Regime | Período | Compras e serviços | Obras e engenharia |
|---|---|---|---|
| Lei 8.666 | até 18/07/2018 | R$ 8.000,00 | R$ 15.000,00 |
| Lei 8.666 | desde 19/07/2018 | R$ 17.600,00 | R$ 33.000,00 |
| Lei 14.133 | até 2022 | R$ 50.000,00 | R$ 100.000,00 |
| Lei 14.133 | 2023 | R$ 57.208,33 | R$ 114.416,65 |
| Lei 14.133 | 2024 | R$ 59.906,02 | R$ 119.812,02 |
| Lei 14.133 | 2025 | R$ 62.725,59 | R$ 125.451,15 |
| Lei 14.133 | 2026 | R$ 65.492,11 | R$ 130.984,20 |
| Lei 14.133 | depois de 2026 | sem limite conhecido (não avaliável) | sem limite conhecido (não avaliável) |

## 3.8 CNPJ divergente

```mermaid
flowchart LR
    a(["Publicação com CNPJ da raiz<br/>e nome de outra empresa"]) --> b["cnpj_divergente +0 (contexto) [EMP-20]"]
```

## 3.9 Categoria do objeto (usada em fracionamento, heterogêneo, prazos e PNCP)

```mermaid
flowchart TD
    o0(["Texto do objeto"]) --> o1["Sem acento, minúsculas, só letras e números;<br/>remove 'mao de obra' (terceirização não é obra) [EMP-28]"]
    o1 --> o2{"Algum radical da categoria aparece no<br/>início de uma palavra? Testa na ordem:<br/>saúde, alimentação, limpeza, obras, informática,<br/>veículos, segurança, eventos, capacitação,<br/>escritório, predial, comunicação, mobiliário, vestuário"}
    o2 -- "sim (a primeira)" --> o3["essa categoria"]
    o2 -- não --> o4["null (genérico)"]
```
