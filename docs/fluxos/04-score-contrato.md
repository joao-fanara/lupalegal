# 04 · Score por contrato

Código: `Empresas::riscosContratos` (`app/Empresas.php`), pesos em `Empresas::PESOS_CONTRATO`, agrupamento em `Contratacoes::agruparContratos` (`app/Contratacoes.php`).
Telas: `/painel/contratos` (fila), `/painel/contrato?chave=...` (um contrato), `/painel` e `/painel/orgaos` (agregados por pasta).
Cada `[CON-nn]` está no [catálogo](regras.json).

## 4.1 Tabela dos fatores (`Empresas::PESOS_CONTRATO`)

| Fator | Peso | Grupo | Fonte declarada no código | Regras |
|---|---|---|---|---|
| `sancionada_na_assinatura` | +50 | — | SIGA, CGU, ALERJ (CADIM) e Diário | CON-06, CON-07, CAD-11 |
| `empresa_alto` | +0 | empresa | score por empresa | CON-08 |
| `empresa_medio` | +0 | empresa | score por empresa | CON-08 |
| `emergencial_irregular` | +25 | contratação | SIGA e Diário | CON-10..CON-14 |
| `dispensa_em_serie` | +25 | contratação | SIGA | CON-28 |
| `emergencial` | +15 | contratação | SIGA, contratos | CON-09 |
| `contratacao_direta` | +8 | contratação | SIGA, contratos | CON-09 |
| `aditivo_apos_fim` | +15 | — | Diário | CON-18 |
| `pago_acima` | +15 | — | SIGA e Diário | CON-19 |
| `vigencia_longa` | +8 | — | Diário | CON-13, CON-20 |
| `muitos_aditivos` | +8 | — | Diário | CON-21 |
| `prorrogacoes_curtas` | +10 | — | Diário | CON-31 |
| `rescindido` | +0 | — | Diário | CON-22 |
| `valor_alto` | +0 | valor | SIGA, contratos | CON-23 |
| `valor_medio` | +0 | valor | SIGA, contratos | CON-23 |
| `prazo_curto` | +15 | — | PNCP | CON-15..CON-17 |
| `concorrente_ligado_dono` | +25 | concorrente ligado | SIGA (participantes) e Receita | CON-33, CON-34 |
| `concorrente_ligado_contato` | +10 | concorrente ligado | SIGA (participantes) e Receita | CON-33, CON-34 |
| `proposta_unica` | +5 | — | SIGA (participantes) | CON-33, CON-35 |

Grupos (só o mais grave conta, [CON-24]): empresa (`empresa_alto` > `empresa_medio`); contratação (`emergencial_irregular` > `dispensa_em_serie` > `emergencial` > `contratacao_direta`); valor (`valor_alto` > `valor_medio`); concorrente ligado (`concorrente_ligado_dono` > `concorrente_ligado_contato`); aditivos (`prorrogacoes_curtas` > `muitos_aditivos`). Pontos: soma com teto 100; nível pela faixa dos pontos (50+ alto, 25+ médio) com a convergência do score por empresa: alto exige fatores de 2 das 3 perguntas ou uma violação objetiva (`sancionada_na_assinatura`, `emergencial_irregular`) [CON-25, EMP-38, EMP-39]. `valor_alto`, `valor_medio`, `empresa_alto`, `empresa_medio` e `rescindido` pesam 0: aparecem na ficha como contexto (decisões 3, 8 e 9, regras-fp-10). `sancionada_na_assinatura` pesa 50 e basta sozinha para o alto (regras-fp-11).

## 4.2 Montagem do contrato

```mermaid
flowchart TD
    I0(["Instrumentos do Diário: contratada com CNPJ<br/>escrito ou pela razão (exceto aproximada), com tipo [CON-01]"]) --> I1["Agrupa pela raiz do CNPJ"]
    I1 --> I2{"Instrumento sem número, com título de aditivo,<br/>apostila, termo de ou prorrogação, no processo<br/>de exatamente 1 contrato numerado da raiz? [CON-02]"}
    I2 -- sim --> I3["Junta ao contrato principal<br/>(herda número, tipo, processo, entidade)"]
    I2 -- não --> I5{"Sem número e sem principal único: o título (ou o objeto)<br/>cita 'contrato nº N/AAAA'? [CON-32]"}
    I5 -- sim --> I6["Recebe o número citado; se o processo tem esse contrato,<br/>herda também tipo, processo e entidade dele"]
    I5 -- não --> I4["Fica como está"]
    I6 --> K
    I3 --> K
    I4 --> K["Chave do contrato = entidade | processo | tipo | número<br/>sem processo ou número: ato:ID:ORDEM [CON-03]"]
    K --> H["Histórico do mais recente ao mais antigo;<br/>vigência = instrumento mais recente com fim lido"]
    H --> SI{"Situação [CON-04]"}
    SI -- "último instrumento com rescisão" --> R["rescindido"]
    SI -- "nenhum fim lido" --> SP["sem_prazo"]
    SI -- "fim antes de hoje" --> V["vencido"]
    SI -- "fim hoje ou depois" --> FU["futuro"]

    K --> SG["SIGA casado: mesmo processo (dígitos) e mesma raiz [CON-05]<br/>vale a linha de maior valor_total;<br/>emergencial e direta se qualquer linha for"]
    SG --> RG["Regime [CON-13]: texto do SIGA (14.133, 13.303, 8.666);<br/>sem ele, 1ª publicação antes de 2024-01-01 = 8.666,<br/>depois = 14.133 (presumido)"]
    K --> DB["Data base = assinatura do original;<br/>sem assinatura, a 1ª publicação"]
```

## 4.3 Fatores do contrato

```mermaid
flowchart TD
    C(["Contrato montado (4.2)"])

    C --> S1{"Sanção impeditiva cobrindo a data base?<br/>início até a data base e fim depois dela ou sem fim [CON-06]<br/>SIGA: suspensão, impedimento ou inidoneidade;<br/>sem fim só se status Vigente [CON-07]<br/>CGU: só a que alcança o Estado [EMP-05];<br/>sem fim só categoria impeditiva"}
    S1 -- sim --> F1["sancionada_na_assinatura +50"]

    C --> E1{"Nível da empresa no score por empresa [CON-08]"}
    E1 -- alto --> F2["empresa_alto +0 (contexto)"]
    E1 -- médio --> F3["empresa_medio +0 (contexto)"]

    C --> G1{"Há SIGA casado?"}
    G1 -- sim --> G2{"Alguma linha marcada emergencial? [CON-09]"}
    G2 -- sim --> F4["emergencial +15"]
    G2 -- não --> G3{"Tipo de aquisição com dispensa,<br/>inexigibilidade ou Lei 13.979 [CON-29]?"}
    G3 -- sim --> F5["contratacao_direta +8"]
    F4 --> IR{"Emergencial irregular? ver 4.4 [CON-10]<br/>e a empresa não é ente público"}
    IR -- sim --> F6["emergencial_irregular +25"]
    G1 -- sim --> DS{"Alguma linha é elo de uma cadeia de 3 ou mais<br/>Dispensa - Especial com prazo total acima do legal?<br/>(EMP-41, sem ente público, empresa pública nem economia mista) [CON-28]"}
    DS -- sim --> F15["dispensa_em_serie +25"]

    C --> P1{"Compra do PNCP do mesmo processo<br/>com menos de 8 dias úteis de prazo<br/>(10 se todos os itens são serviço)<br/>e compatível com o contrato? ver 4.5 [CON-15]"}
    P1 -- sim --> F7["prazo_curto +15<br/>(vale a compatível de menor prazo)"]

    C --> A1{"Algum instrumento, que não seja rescisão,<br/>assinado (ou publicado, sem assinatura)<br/>mais de 30 dias depois do fim do instrumento imediatamente anterior<br/>(sem fim lido no anterior, não compara)? [CON-18]"}
    A1 -- sim --> F8["aditivo_apos_fim +15"]

    C --> PG{"SIGA casado, só o original no histórico<br/>e pago acima de 125% do valor total? [CON-19]"}
    PG -- sim --> F9["pago_acima +15"]

    C --> VL{"Início + 120 meses (14.133)<br/>ou + 60 meses (8.666 e 13.303)<br/>antes do maior fim do histórico? [CON-20]"}
    VL -- sim --> F10["vigencia_longa +8"]

    C --> MA{"5 ou mais instrumentos<br/>além do original? [CON-21]"}
    MA -- sim --> F11["muitos_aditivos +8"]

    C --> PC{"3 ou mais prorrogações seguidas,<br/>cada uma de 7 a 90 dias? [CON-31]"}
    PC -- sim --> F16["prorrogacoes_curtas +10"]

    C --> RS{"Situação = rescindido? [CON-22]"}
    RS -- sim --> F12["rescindido +0 (contexto)"]

    C --> VA{"Valor do SIGA casado [CON-23]"}
    VA -- "10 milhões ou mais" --> F13["valor_alto +0 (contexto)"]
    VA -- "1 milhão ou mais" --> F14["valor_medio +0 (contexto)"]

    C --> LC{"Processo do contrato casa com licitação do SIGA com resultado,<br/>em que a contratada venceu item? [CON-33]<br/>Sem licitação casada, nada abaixo é avaliado"}
    LC -- sim --> LD{"Disputou o mesmo item com raiz ligada? [CON-34]"}
    LD -- "dono ou sociedade" --> F17["concorrente_ligado_dono +25"]
    LD -- "só contato" --> F18["concorrente_ligado_contato +10"]
    LC -- sim --> LP{"Licitação competitiva (não dispensa) em que todo item<br/>vencido teve uma só raiz participando? [CON-35]"}
    LP -- sim --> F19["proposta_unica +5"]

    F1 & F2 & F3 & F4 & F5 & F6 & F7 & F8 & F9 & F10 & F11 & F12 & F13 & F14 & F15 & F16 & F17 & F18 & F19 --> REV["Revisões dos analistas para a chave do contrato,<br/>qualificada pela raiz do fornecedor [CON-37] [EMP-31]"]
    REV --> Z{"Sobrou fator ou há descartado?"}
    Z -- não --> FORA["Não entra na fila"]
    Z -- sim --> GR["Só o mais grave de cada grupo [CON-24]<br/>Pontos (teto 100) e nível com convergência [CON-25]"]
    GR --> Z0{"Zero pontos, sem descartado nem dúvida? [CON-27]"}
    Z0 -- sim --> CTX["Fora da fila: contexto<br/>(a ficha abre e mostra o valor)"]
    Z0 -- não --> ORD["Fila: pontos, depois valor do SIGA,<br/>depois última publicação [CON-26]"]
```

Chave do contrato [CON-37] (A9, 17/12/2026): `chave` = chave do agrupamento + `#` + raiz do fornecedor, e `chave_contrato` = a chave do agrupamento. A ata com vários fornecedores gera um item por raiz; a chave antiga, sem `#`, abre a ficha se só um item a tem e, senão, mostra a página de escolha. A página pública `/contratos` não muda.

Contrato que só existe no SIGA [CON-30] (`regras-fp-12`): processo e raiz do SIGA sem par em nenhum contrato do Diário entram na fila, com chave `siga:` e etiqueta "só no SIGA", só se tiverem `sancionada_na_assinatura` (data = data da contratação), `emergencial_irregular` ou `dispensa_em_serie`; os acompanhantes vêm junto (emergencial, contratacao_direta, valor, empresa_alto e empresa_medio) e nada que dependa do Diário (aditivo, pago, vigência, rescisão, prazo curto).

## 4.4 Emergencial irregular (calibragem 3)

```mermaid
flowchart TD
    E0(["Contratação emergencial válida do SIGA"]) --> RG["Regime [CON-13]"]
    RG --> CH["Encadeia para trás [CON-11]: procura emergencial anterior<br/>da mesma raiz e mesma unidade, processo diferente,<br/>de 90 dias a 36 meses antes e com o mesmo objeto [CON-14];<br/>repete a partir dela"]
    CH --> C1{"Cadeia com 2 ou mais?"}
    C1 -- sim --> C2{"Da 1ª contratação da cadeia até o fim<br/>da atual (sem fim, a data dela)<br/>passa do prazo legal? [CON-12]"}
    C2 -- sim --> REC["recontratado pela mesma emergência<br/>(STF, ADI 6890)"]
    C1 -- não --> PZ
    C2 -- não --> PZ{"Início e fim no SIGA passam<br/>do prazo legal? [CON-12]"}
    PZ -- sim --> ACI["acima do prazo"]
    PZ -- não --> SD{"SIGA sem início ou fim?"}
    SD -- sim --> DI{"Vigência somada do Diário<br/>(início do original até o maior fim)<br/>passa do prazo legal?"}
    DI -- sim --> ACI
    DI -- não --> OK["não marca"]
    SD -- não --> OK
    REC --> PUB{"A empresa é ente público<br/>(natureza 1xxx)? [CON-10]"}
    ACI --> PUB
    PUB -- sim --> OK
    PUB -- não --> F["emergencial_irregular +25"]
```

Prazo legal [CON-12]: Lei 14.133 (art. 75, VIII) = 1 ano + 30 dias de tolerância; Lei 8.666 (art. 24, IV) e 13.303 = 180 dias + 30. Mesmo objeto [CON-14]: semelhança de Jaccard de 0,5 ou mais entre as palavras de 4 letras ou mais que não estão na lista de palavras genéricas.

## 4.5 Prazo de propostas no PNCP

```mermaid
flowchart TD
    P0(["Compra do PNCP com o mesmo processo (dígitos)"]) --> P1{"Tem encerramento e não está cancelada,<br/>revogada, anulada ou deserta?"}
    P1 -- não --> X["não mede"]
    P1 -- sim --> P2["Divulgação = menor entre publicação e abertura"]
    P2 --> P3{"Encerramento antes da divulgação?"}
    P3 -- sim --> X
    P3 -- não --> P4["Dias úteis depois da divulgação até o encerramento [CON-17]<br/>sem sábado, domingo e feriado nacional<br/>(20/11 desde 2024, Sexta-feira Santa, Corpus Christi);<br/>feriado estadual e ponto facultativo contam como úteis"]
    P4 --> P5{"Menos de 8 dias úteis?<br/>(Lei 14.133, art. 55, I, a;<br/>menos de 10 se natureza_itens = S, art. 55, II, a)"}
    P5 -- não --> X
    P5 -- sim --> P6{"Compatível com o contrato? [CON-16]"}
    P6 --> P7{"As duas têm categoria de objeto?"}
    P7 -- sim --> P8{"Mesma categoria?"}
    P8 -- sim --> OK["casa: objeto compatível"]
    P8 -- não --> X
    P7 -- "não (uma é genérica)" --> P9{"Valor homologado entre 0,5 e 2 vezes<br/>o valor do contrato no SIGA?"}
    P9 -- sim --> OK2["casa: valor compatível"]
    P9 -- não --> X
```

O PNCP não traz o CNPJ do fornecedor na compra; por isso o processo sozinho não basta e a compatibilidade é exigida.

## 4.6 Preço de medicamento na ficha do contrato (contexto, fora do score)

Quando o contrato tem código do SIGA (`siga_contrato.codigo`) e há itens de comprimido ou cápsula com comparação, a ficha (`/painel/contrato`) ganha, depois de "O contrato", a seção **Preço de medicamento** (`PrecoMedicamento::doContrato`, `app/Views/painel/_preco_medicamento.php`) [CON-36]. Cada linha traz o preço unitário pago, a **mediana nacional do Banco de Preços em Saúde** no mesmo ano (com o número de compras e a faixa p25 a p75; só vale com 5 ou mais compras, senão a célula diz "sem 5 compras no BPS"), o **menor preço pago por outro órgão do Estado** no mesmo ano e a razão pago / mediana. Nenhum peso, fator ou cache de score lê estes dados. A regra de casamento (princípio ativo, dose, forma estrita COMPRIMIDO ou CAPSULA, ano) e a carga estão em [17-coletores](17-coletores.md); a medição que motivou, em [18-medicoes](18-medicoes.md).
