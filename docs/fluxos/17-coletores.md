# 17 · Coletores: as regras que decidem o que entra no score

Código: `tools/` (Python). A ordem do cron está em [13-dados](13-dados.md). Aqui ficam as regras **dentro** de cada coletor que mudam o resultado do painel: que CNPJ uma empresa recebe, quando duas empresas estão ligadas, qual é a vigência de um contrato, quem é "sócio que doou" e que decisão de pessoal conta.
Cada `[COL-nn]` está no [catálogo](regras.json).

## 17.1 Que CNPJ cada empresa do Diário recebe

A origem do CNPJ decide se a empresa entra no score: **aproximada fica fora** ([EMP-01], [CON-01]). Prioridade entre origens: `manual` > `siga` > `razao` = `confirmada` > `aproximada`.

```mermaid
flowchart TD
    X(["Extrato no Diário"]) --> T{"É contrato ou ata? (estágio e convênio fora;<br/>matéria da SECTI: PARTES não pode citar outro órgão) [COL-04]"}
    T -- não --> FORA["Não vira contrato"]
    T -- sim --> N["Nome da contratada lido de PARTES"]
    N --> C{"CNPJ válido (dígitos verificadores) [COL-01]<br/>nos 200 caracteres DEPOIS do nome? [COL-02]"}
    C -- não --> L{"O nome passa na limpeza? [COL-03]"}
    L -- não --> DESC["Linha descartada (lixo de leitura)"]
    L -- sim --> SEM["Empresa sem CNPJ"]
    C -- sim --> TX["CNPJ do texto (origem 'texto')"]
    TX --> DV{"O nome confere com algum titular conhecido<br/>do CNPJ (Receita ou SIGA)? [COL-12] [COL-13]"}
    DV -- "não, e há titular" --> DIV["CNPJ sai da empresa e vai para cnpj_divergente<br/>(fator cnpj_divergente na dona do CNPJ [EMP-20])"]
    DV -- "sim, ou sem titular conhecido" --> OK["Fica com o CNPJ do texto"]
    DIV --> SEM

    SEM --> SG{"SIGA [COL-10]: o processo tem um só fornecedor<br/>de nome parecido [COL-11]? senão, nome igual<br/>a fornecedor com um só CNPJ?"}
    SG -- sim --> OSG["origem 'siga'"]
    SG -- "não, e havia vínculo 'siga' antigo" --> OBS["O vínculo 'siga' antigo sai [COL-32]<br/>('manual' nunca é tocado)"]
    SG -- "não (ou 2 CNPJs)" --> RZ{"Razão social na Receita [COL-08]<br/>(computador do mantenedor)"}
    RZ -- "nome inteiro igual, ou sem ME/EPP" --> ORZ["origem 'razao'"]
    RZ -- "nome limpo ou mesmas palavras" --> OAP["origem 'aproximada'<br/>(fora do score)"]
    RZ -- "vários candidatos sem uma única<br/>matriz ativa, ou nenhum [COL-09]" --> NADA["continua sem CNPJ"]
    OAP --> CF{"Confirmação (cron, depois do SIGA):<br/>processo do nome com fornecedor da mesma raiz no SIGA,<br/>ou CNPJ da mesma raiz no texto da matéria [COL-14]"}
    CF -- sim --> OCF["origem 'confirmada' (entra no score)"]
    CF -- não --> OAP2["continua aproximada"]
    NADA --> P2{"2ª passada [COL-15]: o mesmo nome tem CNPJ escrito<br/>em outras publicações, todas da mesma raiz?"}
    P2 -- sim --> OCF
    P2 -- não --> P3{"3ª passada [COL-16]: uma raiz aparece no SIGA em 3+<br/>processos do nome, em mais da metade, sozinha no topo?"}
    P3 -- sim --> OCF
    OCF --> AB{"4ª passada (por último, depois do SIGA) [COL-33]: a 1ª publicação do nome<br/>é anterior à abertura da raiz ligada na Receita?"}
    AB -- sim --> DESF["O CNPJ do vínculo sai ('manual' nunca é tocado)"]
    AB -- "não, mesmo dia ou sem abertura" --> FICA["O vínculo fica"]
```

## 17.2 Vínculos entre empresas (Receita, computador do mantenedor)

```mermaid
flowchart TD
    U(["Raízes das contratadas do Diário e do SIGA, dos participantes<br/>de licitação e das empresas com benefício [COL-24]"]) --> K["Chaves de cada raiz, de todos os estabelecimentos [COL-21]:<br/>sócio (nome + CPF mascarado; PJ pela raiz)<br/>endereço = logradouro + número + complemento + CEP (sem número não conta)<br/>telefone = DDD + número (10+ dígitos, não todos iguais)<br/>e-mail"]
    K --> F{"Endereço, telefone ou e-mail presente em<br/>mais de 10 raízes na base inteira da Receita? [COL-22]"}
    F -- sim --> X["Não conta (contabilidade, coworking)"]
    F -- não --> P["Par entre duas raízes DIFERENTES<br/>que compartilham a chave"]
    K --> S{"Sócio PJ cuja raiz é outra contratada? [COL-23]"}
    S -- sim --> SO["Vínculo 'sociedade'"]
    P & SO --> DB["empresa_vinculo (só o tipo; o detalhe<br/>fica numa tabela da área restrita)"]
    DB --> USO["Usado em EMP-14..17 (score), FIC-12 (ficha), MAP-05 (mapa)"]
```

A partir de 15/12/2026 a lista inclui as raízes com benefício fiscal da SEFAZ-RJ e as linhas ligadas da CPPDE (19-beneficios). Elas entram no cadastro e no quadro societário; a ficha de uma empresa de benefício pode mostrar vínculos com contratadas. O score das contratadas e as regras de casamento não mudam pela simples inclusão na lista.

## 17.3 Vigência do contrato

```mermaid
flowchart TD
    E(["Campos do extrato"]) --> O{"O OBJETO fala de prorrogação,<br/>vigência ou prazo de execução? [COL-06]"}
    O -- não --> SO["O objeto não entra na leitura do prazo"]
    O -- sim --> CO["O objeto entra"]
    SO & CO --> D1{"Datas explícitas (de X a Y)? [COL-07]"}
    D1 -- sim --> F1["fim = Y (como: datas explícitas)"]
    D1 -- não --> D2{"Duração (N meses ou anos)?"}
    D2 -- não --> SEM["Vigência não lida (sem_prazo)"]
    D2 -- sim --> I{"Início"}
    I -- "data citada (a contar de...)" --> F2["fim = data + N"]
    I -- "a contar da publicação" --> F3["fim = publicação + N"]
    I -- "da assinatura" --> F4["fim = assinatura + N"]
    I -- "não diz" --> F5["fim = publicação + N<br/>(como: início presumido)"]
    E --> R{"Título ou objeto com rescisão ou resilição? [COL-05]"}
    R -- sim --> RS["rescisao = sim"]
```

Somar meses mantém o dia (12 meses a partir de 14/03/2026 terminam em 14/03/2027). A vigência alimenta prazos [PRZ-01], vigência longa [CON-20], aditivo após o fim [CON-18] e emergencial pelo Diário [CON-10].

## 17.4 Outras fontes

```mermaid
flowchart TD
    subgraph SIGA["SIGA (cron)"]
        s1["Só zip com as colunas esperadas e o mínimo de linhas:<br/>50.000 contratos, 500 sanções [COL-17]"] --> s2["Só contrato com CNPJ de 14 dígitos válido;<br/>pessoa física não entra [COL-18]"]
        s1 -. falha .-> s3["Mantém os dados anteriores"]
        s0["Download do SIGA falhou"] --> s4["Mantém os dados anteriores e ainda assim<br/>reconfere o CNPJ do texto com os titulares guardados [COL-31]"]
    end
    subgraph LAN["SIGA, propostas e lances (cron diário, 600 licitações)"]
        l1["Só licitação eletrônica sem coleta, com 'falha' ou coletada<br/>antes da homologação; mais recentes primeiro"] --> l2["Página de detalhe (sem CAPTCHA), 3 s entre páginas;<br/>só vale com 30 KB e os marcadores do layout [COL-34]"]
        l2 -- "sem propostas" --> l3["'sem_dados' (dispensa, formato antigo)"]
        l2 -- "página inválida (200 com erro)" --> l4["'falha': tenta de novo; não apaga o já coletado [COL-35]"]
        l2 -- "5 erros seguidos" --> l5["Para a rodada; as não tentadas não são marcadas [COL-35]"]
    end
    subgraph CGU["CGU (cron)"]
        g1["Só zip com cabeçalho e mínimo de linhas;<br/>CPF vira a máscara da Receita [COL-19]"]
    end
    subgraph PNCP["PNCP (cron)"]
        p1["Só JSON com dados, páginas e todos os registros<br/>prometidos; 4 s entre pedidos; 429: espera 60 s [COL-20]"] -. falha .-> p2["Mês que falha não grava nem apaga"]
    end
    subgraph REC["Receita, linha do tempo (mantenedor)"]
        r1["Saída de sócio inferida entre edições mensais;<br/>edição sem sócio da raiz é ignorada;<br/>sai e entra o mesmo CPF mascarado = correção [COL-25]"]
        r2["Troca de razão ou natureza só se mudarem<br/>letras ou números [COL-26]"]
    end
    subgraph TSE["TSE (mantenedor)"]
        t1["Doador = sócio quando 6 dígitos do meio do CPF<br/>+ nome normalizado batem; homônimo com 2+ CPFs sai;<br/>empresa doadora só até 2014 [COL-27]"] --> t2["Já era sócio? entrada até a data da doação = sim;<br/>depois = depois; sem data = incerto [COL-28]"]
    end
    subgraph PES["Pessoal (cron)"]
        q1["Conferência automática R1 a R4 [COL-29];<br/>o que não passa continua candidato"]
        q2["CPF e identidade mascarados antes de gravar [COL-30]"]
    end
```

**Lances do SIGA** (`tools/doerj_siga_lances.py`, migração 061, decisão do usuário de 09/12/2026). Fonte: a página de detalhe de cada licitação (`EditaisLicitacoes/detalhar.action`), sem login e sem CAPTCHA; o download dos anexos pede reCAPTCHA e não é usado. Não existe arquivo em massa. Guarda empresa, valor e ordem de cada proposta e lance por lote (`siga_lance`) e o controle por licitação (`siga_lance_coleta`); nome de pregoeiro e da equipe de apoio não é lido. A raiz do CNPJ só entra quando o nome normalizado é igual ao de um participante da mesma licitação (o banco guarda só o CNPJ do participante, então a razão da Receita e o nome dos contratos fazem o papel do nome; o zip do SIGA, que tem o nome, é usado na carga local). Frequência: 600 licitações por dia no cron (cerca de 30 min de relógio, parse de milissegundos, bem abaixo dos 120 s de CPU). Carga inicial das 32.603 eletrônicas (cerca de 27 h a 3 s por página) na máquina local, em partes e com retomada: `python tools/doerj_siga_lances.py --saida lances.jsonl --zip EDITAIS_E_LICITACOES.zip`; no servidor, `python tools/doerj_siga_lances.py --carregar-jsonl lances.jsonl`. O fator de score a partir dos lances ainda não existe (decisão pendente, ver [18-medicoes](18-medicoes.md)).

**Preço de medicamento** (`tools/doerj_preco_medicamento.py`, migração 059, pedido do usuário de 09/12/2026). Contexto das fichas do contrato e da empresa, **fora do score**. Fontes: `ITENS_CONTRATOS.CSV` e `CONTRATOS.CSV` de dentro do `CONTRATOS.zip` do SIGA (subelemento 33903007) e as bases anuais compiladas do Banco de Preços em Saúde (xlsx do gov.br; só biblioteca padrão, o servidor não tem openpyxl). Regra, a do piloto de [18-medicoes](18-medicoes.md): forma exatamente COMPRIMIDO ou CAPSULA; chave = princípio ativo normalizado (sem acento, parênteses, sal, base e preposições, palavras ordenadas) + dose (G vira MG; a vírgula decimal da dose é lida inteira) + forma, no mesmo ano (BPS: ano da compra; SIGA: ano da Data Contratação); no BPS só vale descrição que case inteira com `<nome>, DOSAGEM|CONCENTRACAO: <n> <MG|G|MCG|UI>` e a compra repetida (mesma instituição, preço, quantidade e data) conta uma vez. Referência nacional: mediana com 5 ou mais compras. Referência do Estado: menor preço > 0 das OUTRAS contratações do SIGA na mesma chave e ano. Fica a linha com `bps_n >= 5` ou ao menos uma outra contratação do Estado. **200 não é sucesso:** o zip do SIGA e cada xlsx são conferidos (assinatura, cabeçalho, mínimo de linhas); base do BPS que falha vai para o aviso e a carga segue com as outras, mas sem nenhuma base, ou com o SIGA inválido, a tabela não é trocada (troca atômica por `preco_medicamento_novo`). As bases de 2019, 2020 e 2021 têm outro cabeçalho e hoje caem no aviso; só 2022 e 2023–2024 entram. `--medir` repete o cálculo sem banco e imprime os agregados. Ainda não está no cron.

**Responsabilização de empresas, para o rótulo de fraude R5** (`tools/doerj_responsabilizacao.py`, migração 062, decisão do usuário de 09/12/2026; fontes em [fontes-rotulo-fraude](../indicios/fontes-rotulo-fraude.md)). Uma carga no cron, depois da CGU: os atos do Diário (todos os dias). Não entra no score: alimenta só o teste retroativo (`tools/teste_retroativo.php`, rótulo R5). O CGU-PJ (`CGUPJ.csv`) foi descartado em 09/12/2026: a coluna `Entidade` é o órgão público que conduz o processo, não a empresa investigada, e o arquivo não identifica a empresa (a carga casou 927 linhas com 12 raízes, todas de órgãos); a migração 063 apagou essas linhas.

```mermaid
flowchart TD
    DI["Atos do Diário com<br/>'processo administrativo de responsabilização'"] --> CN{"CNPJ de dígitos válidos no texto? [COL-37]"}
    CN -- sim --> RD["Uma linha por CNPJ; fase por palavras;<br/>data = publicação do ato"]
    CN -- não --> SD["Não grava raiz (contado e informado)"]
    RD --> R5["Teste retroativo, rótulo R5: evento na janela (T, T+24m]"]
    SS["Sanção estadual (SIGA): só o MOTIVO conta, não o enquadramento"] --> R5
    SF["Sanção federal (CEIS e CNEP): só o dispositivo legal de fraude [COL-39]"] --> R5
    R5 --> EX{"Motivo 'Falha ou fraude na execução do contrato'<br/>ou processo arquivado/absolvido? [COL-38]"}
    EX -- sim --> FR["Fora do R5 (o motivo misto conta só no R5b)"]
    EX -- não --> DENT["Positivo do R5"]
```

Só empresa: nome de pessoa física nunca é gravado (do Diário só vai o nome com forma de razão social, ao lado do CNPJ).

## 17.5 Pontos para o auditor

- **Fator de servidor usa decisões ainda não conferidas.** O score lê as decisões de pessoal com estado diferente de "rejeitado" [EMP-19], o que inclui as que continuam **candidatas** por não passarem em R1 a R4 [COL-29].
- **CNPJ aproximado entra na ficha e não no score.** Ver [FIC-03] e [EMP-01].
- **Parte das cargas é manual.** Razão social, vínculos, linha do tempo e TSE rodam no computador do mantenedor; a data de cada base aparece no painel (`fontes`).
