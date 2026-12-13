# Dossiê para consultoria: sócios de empresa punida — LupaLegal (RJ)

Data: 2026-12-11 · Versão do projeto: 89d960e · Preparado para leitura externa

> **Segunda versão (11/12/2026, tarde).** Depois de dois pareceres externos sobre a primeira versão, rodamos o placebo de grupo, as variantes restritas pedidas pelos consultores e uma medição nova (quem entrou na punida depois da punição). Os resultados estão em 5.4. As seções 6, 7 e 8 foram atualizadas; os trechos novos estão marcados com [atualizado]. As seções 5.1 a 5.3 são as da primeira versão.

## 0. Para quem vai ler (instruções ao consultor)

Este é um recorte de um projeto em andamento, e você não precisa conhecer código para lê-lo.

O que pedimos:
1. Críticas às regras de negócio e às premissas.
2. Riscos: jurídicos, estatísticos, éticos e de reputação.
3. O que deixamos de considerar.
4. Alternativas que você adotaria.

Discorde à vontade. As perguntas em que mais queremos ajuda estão na seção 8.

Formato da resposta, nesta ordem:
1. **Sumário executivo:** de 5 a 8 pontos, o mais grave primeiro.
2. **Crítica por regra:** pela numeração do dossiê ("S4: ...").
3. **Lacunas:** o que não está no documento, numa tabela com lacuna, por que importa e como fechar.
4. **Respostas às perguntas da seção 8,** uma a uma. Diga o que faria **se só pudesse fazer uma coisa**.
5. **Ações priorizadas:** tabela com prioridade (P0 a P3), ação, custo estimado, impacto e o que resolve.
6. **Resumo final:** o que é certeza, o que é provável e o que é palpite.

Marque cada afirmação com um destes níveis:
- **[certeza]:** decorre da lógica, da matemática ou de fato verificável;
- **[provável]:** depende de uma checagem barata, e diga qual;
- **[palpite]:** opinião informada.

## 1. O projeto em uma página

O LupaLegal reúne dados públicos do Estado do Rio de Janeiro sobre normas, compras e fornecedores. As fontes são o Diário Oficial, o Portal de Compras do Estado (SIGA), o cadastro de empresas da Receita Federal, os cadastros de empresas punidas do Estado e da União, e outras bases abertas.

O projeto tem duas faces:
- **Site público:** busca de normas e consulta de contratos e empresas, para o cidadão.
- **Painel de triagem:** pensado para quem recebe denúncias sobre compras públicas. Ele ordena as empresas fornecedoras numa **fila de risco**. Cada empresa soma pontos por fatores ("teve sanção", "concorreu com empresa do mesmo dono" etc.), e cada fator vem com o motivo, a fonte e o que conferir no processo.

Limites que nos impusemos:
- O painel **aponta padrões; não acusa**. Todo fator vem com os falsos positivos conhecidos e com o que um analista deve conferir.
- Um fator só ganha peso se passar num **teste retroativo**: calculamos a fila como seria numa data passada (o corte) e conferimos quem foi punido depois. Fator que não separa os punidos fica de fora, ou entra só como contexto, sem somar pontos.
- Dado pessoal (nome e CPF de sócio) fica só na área interna. Os resultados de medição são publicados só em números agregados.
- Nenhum peso muda sem decisão do responsável pelo projeto.

## 2. O módulo

- **Pergunta de negócio:** a empresa que tem como sócio uma pessoa que também é ou foi sócia de **outra** empresa punida tende a ser punida depois?
- **Por que a pergunta existe:** quem decide numa empresa são os sócios. Quando uma empresa é punida e impedida de contratar, os mesmos donos podem continuar contratando por outra empresa, nova ou já existente. O nome e o CNPJ mudam; as pessoas, não. A ideia veio do responsável pelo projeto em 11/12/2026.
- **Quem usa o resultado:** a medição decide se um fator novo entra na fila de risco, com qual peso, ou se fica só como contexto na ficha da empresa. Por enquanto, nenhum peso foi mudado.
- **Onde se encaixa:** a fila já tem três fatores ligados a sócios e sucessão (regra S8). A medição desta seção testa uma versão mais ampla, baseada só na pessoa, sem exigir endereço em comum nem sequência de datas entre as empresas.

## 3. Dados

| Fonte | O que traz | Período e volume | Limitações conhecidas |
|---|---|---|---|
| Quadro de sócios da Receita Federal, foto atual | Para cada empresa: nome do sócio, CPF mascarado (só 6 dos 11 dígitos aparecem), qualificação (sócio-administrador, sócio, diretor, procurador etc.) e data de entrada na sociedade | Foto de 2026; todas as empresas que contrataram com o Estado | Só mostra quem é sócio **hoje**. Quem saiu não aparece |
| Edições trimestrais guardadas do mesmo quadro | Entradas e saídas de sócios entre uma edição e a seguinte | 16 edições, de maio de 2023 a novembro de 2026 | Começam em maio de 2023. Sócio que saiu antes disso só aparece se ainda estiver numa das empresas |
| Contratos do SIGA | Contratos do Estado com cada empresa, com data | Arquivo aberto de 09/12/2026 | Define o universo e o volume de cada empresa |
| Cadastro de punições do SIGA | Sanções estaduais (multa, advertência, suspensão, impedimento, inidoneidade), com data e motivo | 2.512 registros, 860 empresas, de 1982 a dezembro de 2026 | Mede sobretudo falha na execução do contrato, não fraude. Punição é um piso: muita irregularidade nunca é punida |
| Cadastros federais de empresas punidas (CEIS e CNEP, da CGU) | Sanções federais com fundamento legal | Base atual | A CGU retira as sanções vencidas: as antigas somem |
| Processos de responsabilização no Diário Oficial | Processos pela Lei Anticorrupção | Acervo do Diário | Casamento por nome; poucos casos. Só entram no rótulo de fraude |

O que **não** temos:
- O histórico de sócios antes de maio de 2023, para quem já saiu das empresas.
- A pessoa por trás de um "laranja" (sócio que empresta o nome). O método enxerga o registro, não o dono real.
- Os atos da Junta Comercial (alterações contratuais, procurações).
- A decisão de cada sanção em texto completo: não sabemos, de modo estruturado, quando a punição de uma empresa foi **estendida** a outra do mesmo dono.

## 4. Regras de negócio em vigor

**S1. Quem é a pessoa.** Uma pessoa é o par **nome + CPF mascarado**, como a Receita publica. Só entram sócios pessoa física com CPF; sócio que é outra empresa fica de fora.
- *Por quê:* o nome sozinho gera homônimos. Com os 6 dígitos visíveis do CPF junto, duas pessoas diferentes coincidirem é muito improvável.
- *Origem:* decisão do responsável pelo projeto (11/12/2026). Sócio empresa fica de fora porque uma holding ou consorciada sócia de duas fornecedoras indica grupo empresarial declarado, não dono escondido. Esse critério já valia em outros fatores do painel.
- *Exemplo inventado:* "Maria Souza" com CPF mascarado terminando num bloco de dígitos é sócia da Alfa e da Beta. É a mesma pessoa nas duas. Outra "Maria Souza", com dígitos diferentes, não liga nada.

**S2. Universo medido (empresa A).** Empresas com contrato no SIGA nos 3 anos antes do corte, tirando entes públicos e quem tem sanção estadual **vigente** no corte.
- *Por quê:* a pergunta é sobre fornecedores ativos que ainda podem contratar.
- *Origem:* desenho padrão de todos os testes retroativos do projeto (09/12/2026).
- *Volume:* 3.565, 3.870 e 4.425 empresas nos cortes de 2022, 2023 e 2024.

**S3. Empresa punida (empresa B).** Outra empresa, de qualquer época, com sanção estadual ou federal registrada **até o corte**. B não precisa ter contratado com o Estado nem estar no universo.
- *Por quê:* a punição federal também alcança o Estado, e a história dos donos pode vir de outras contratações.
- *Origem:* decisão de desenho, 11/12/2026.

**S4. Vínculo entre A e B.** A mesma pessoa (S1) entrou na sociedade de A e na de B até a data do corte. Vale a data de entrada da foto atual e as entradas registradas nas 16 edições guardadas.
- *Por quê:* usar só quem já estava nas empresas no corte evita usar informação do futuro.
- *O que a regra NÃO exige (achado ao preparar este dossiê):*
  - que a pessoa estivesse em B **quando** B foi punida;
  - que a pessoa ainda esteja em A ou em B no corte (quem saiu depois de maio de 2023 continua contando);
  - que as duas participações tenham se sobreposto no tempo.
- *Exemplo inventado:* a pessoa entrou na Beta em 2010 e saiu em 2012. A Beta foi suspensa em 2018. A pessoa entrou na Alfa em 2020. No corte de 2022, a Alfa tem o fator, embora a pessoa já não estivesse na Beta quando ela foi punida.

**S5. Quatro variantes do fator.**

| Variante | Condição a mais | Por quê |
|---|---|---|
| Sócio de punida | nenhuma (qualquer B) | o caso geral |
| Sócio de punida grave | B tem suspensão, impedimento ou inidoneidade estadual, ou qualquer sanção federal | punição grave é a que impede contratar e motiva trocar de CNPJ |
| Sócio administrador de punida | a pessoa tem poder de administração em A (sócio-administrador, administrador, diretor, presidente, titular, empresário, gerente) | é quem decide; a lei de licitações (Lei 14.133, art. 160) fala em administradores e sócios com poderes de administração |
| Sucessora por sócio | A foi aberta **depois** da primeira sanção de B | o desenho clássico: punida, os donos abrem outra empresa |

**S6. O que conta como "foi punida" (rótulos).** Janela de 24 meses depois do corte.

| Rótulo | O que conta | Papel |
|---|---|---|
| R1 | sanção estadual grave (suspensão, impedimento ou inidoneidade) | principal |
| R2 | qualquer sanção estadual, inclusive multa e advertência | secundário |
| R5 | fraude: sanção estadual cujo motivo fala em conluio, frustrar licitação, falsificação, inidoneidade, improbidade, Lei Anticorrupção ou cartel; processo de responsabilização no Diário, não arquivado nem absolvido; ou sanção federal com fundamento em fraude | rótulo de fraude |

- *Por quê:* não existe gabarito público de fraude. As punições são o melhor gabarito disponível, ainda que imperfeito.
- *Origem:* decisão do responsável pelo projeto (09/12/2026).

**S7. Controle de tamanho.** A comparação é feita dentro de faixas de número de contratos até o corte (1; 2 a 3; 4 a 9; 10 a 29; 30 ou mais) e combinada num número só (razão de risco de Mantel-Haenszel).
- *Por quê:* quem contrata mais é mais punido só por estar mais exposto.
- *Origem:* padrão do projeto desde 09/12/2026.

**S8. O que a fila já tem hoje sobre sócios e sucessão** (para o consultor saber o que já existe).

| Fator atual | Regra | Pontos |
|---|---|---|
| Sócio sancionado pessoalmente | a própria pessoa (nome + CPF mascarado) está no cadastro federal de punidos, e tem poder de administração na empresa | 20 |
| Possível sucessora de sancionada | duas empresas ligadas por sócio, por uma ser sócia da outra, ou por endereço; a nova aparece no Diário a partir de um ano antes da última publicação da antiga e continua depois dela; a antiga tem sanção estadual | 30 |
| Possível sucessão, sem sanção | a mesma regra, sem sanção da antiga | 0 (só contexto) |
| Dono em comum com outra contratada do mesmo órgão | sócio dono nas duas | 15 |

- Na fila, sucessão com e sem sanção formam um grupo: só o mais grave conta.
- O fator medido neste dossiê **ainda não está na fila**.

## 5. O que medimos e o que deu

### 5.1 Resultado com os três cortes somados (11/12/2026)

Cortes em 1º/1/2022, 1º/1/2023 e 1º/1/2024; janela de 24 meses depois de cada um. Universo e controle como em S2 e S7. Razão de risco: quantas vezes a taxa de punição de quem tem o fator é maior que a de quem não tem, entre empresas de tamanho parecido. Vale 1 quando não há diferença.

| Variante (empresas com o fator, por corte) | R1 sanção grave | R2 qualquer sanção | R5 fraude |
|---|---|---|---|
| Sócio de punida (45 / 53 / 70) | 1,68 (0,80–3,52); 7 casos | **2,51 (1,71–3,69); 23 casos** | **2,64 (1,24–5,61); 7 casos** |
| Sócio de punida grave (7 / 12 / 22) | **4,80 (2,12–10,8); 5 casos** | **3,49 (1,88–6,50); 8 casos** | **6,04 (2,35–15,5); 4 casos** |
| Sócio administrador de punida (34 / 40 / 60) | 1,48 (0,62–3,55); 5 casos | **2,27 (1,45–3,55); 17 casos** | **2,79 (1,24–6,28); 6 casos** |
| Sucessora por sócio (6 / 7 / 9) | 5,41 (0,86–33,8); 1 caso | 3,56 (1,06–12,0); 2 casos | 15,8 (4,3–58,0); 2 casos |

"Casos" são empresas com o fator punidas na janela, somadas nos três cortes. A mesma empresa pode contar em mais de um corte, então os intervalos somados são estreitos demais.

### 5.2 O mesmo resultado, corte a corte

| Corte | Sócio de punida, R2 | Sócio de punida, R5 | Sócio de punida grave, R1 | Sucessora, R5 |
|---|---|---|---|---|
| 2022 | 1,98 (0,87–4,49); 5 de 45 | sem caso (0 de 45) | sem caso (0 de 7) | sem caso (0 de 6) |
| 2023 | 1,97 (0,92–4,23); 6 de 53 | 1,86 (0,46–7,53); 2 de 53 | 2,91 (0,46–18,5); 1 de 12 | sem caso (0 de 7) |
| 2024 | **3,35 (1,97–5,69); 12 de 70** | **6,25 (2,48–15,7); 5 de 70** | **7,50 (3,12–18,1); 4 de 22** | **30,7 (9,1–104); 2 de 9** |

**A maior parte do sinal vem do corte de 2024.** Em 2022 e 2023 a direção é a mesma (razões acima de 1), mas nenhum intervalo exclui 1.

Duas explicações possíveis, ainda não separadas:
- **Dado mais completo:** as edições guardadas da Receita começam em maio de 2023. Para o corte de 2024 elas captam sócios que saíram entre maio de 2023 e o corte; para os cortes antigos, não. Se for isso, o efeito real nos cortes antigos está subestimado. **[não verificado]**
- **Mudança real ou acaso:** mais sanções graves recentes, mudança de prática do Estado, ou flutuação com poucos casos. **[não verificado]**

### 5.3 O que este teste conseguiria ver

Menor razão de risco que o teste detectaria com 80% de probabilidade, para cada combinação, nos três cortes somados. É uma conta aproximada, que trata o número de punidas como Poisson e usa a taxa de quem não tem o fator, faixa a faixa.

| Variante | Empresas com o fator (somadas) | R1 | R2 | R5 |
|---|---|---|---|---|
| Sócio de punida | 168 | 3,0 | 2,2 | 3,4 |
| Sócio de punida grave | 41 | 5,3 | 4,0 | 8,3 |
| Sócio administrador de punida | 134 | 3,0 | 2,3 | 3,7 |
| Sucessora por sócio | 22 | 16 | 7,6 | 24 |

Leitura:
- A variante "sucessora" só detectaria efeitos enormes. O 15,8 em fraude vem de 2 empresas: mostra a direção, não o tamanho.

### 5.4 Segunda rodada: placebo, variantes e adquirentes [atualizado]

Cada teste abaixo teve o desenho, a medida principal e a regra de decisão registrados **antes** de rodar. Todos usam a comparação "G": só empresas que têm grupo (alguma outra empresa ligada pela mesma pessoa), dentro de faixas de número de contratos **e** de tamanho do grupo (1; 2 a 4; 5 ou mais outras empresas). Rótulo principal: R2. Três cortes somados.

**Placebo de grupo.** Ter outras empresas ligadas, nenhuma punida, contra não ter grupo: **1,05 (0,82–1,34)**, com 1.940 empresas somadas; o teste veria um efeito de 1,4. Ter uma punida no grupo, comparando empresas com grupo de tamanho parecido: **2,52 (1,62–3,93)**, 23 casos. Ter várias empresas não aumenta a punição; o sinal vem de a outra empresa ser punida.

**Variantes restritas** (pedidas pelos consultores):

| Variante | Empresas somadas | R2 | R1 |
|---|---|---|---|
| V1: a pessoa estava em B na data da punição, e não saiu de A até o corte | 111 | 2,31 (1,31–4,07); 14 casos | 1,56 (0,49–4,99) |
| V3: a pessoa é dona (sócia, titular ou empresária) em A e em B | 107 | 3,28 (2,03–5,29); 17 casos | 2,71 (1,12–6,59) |
| **V5, principal: V1 e V3 na mesma pessoa e na mesma B, sem extensão pelo mesmo processo** | 73 | **2,23 (1,14–4,35); 8 casos**; detectável 3,2 | 1,26 (0,32–4,98) |

- Pela regra fixada antes, o sinal **sobrevive à restrição**. Por corte, a V5 dá 1,06, 1,83 e 3,19: continua concentrada em 2024.
- **Extensão pelo mesmo processo:** nenhuma empresa saiu. Nenhuma sanção de A na janela tem o número de processo de uma sanção de B. Uma revisão manual das 23 punições do resultado principal confirmou: nenhum motivo fala em extensão, sócio ou burla, e 10 de 15 empresas só levaram advertência ou multa.
- **Só sanção estadual em B** deu o mesmo que a original: toda B ligada já tinha sanção estadual.
- **Sanção federal grave só por categoria** (impedimento, proibição, inidoneidade, suspensão) não mudou nenhum número.
- **Cobertura:** 50, 64 e 82 ligações por corte; só 8, todas no corte de 2024, dependem de saída registrada.

**Adquirentes.** A pessoa entrou em B **depois** da primeira punição de B. São 24, 30 e 36 empresas por corte, quase metade das ligações. "Só adquirente" (sem nenhuma ligação V1) contra R2: **2,27 (1,24–4,16)**, 9 casos; em R1, 3,24 (1,13–9,31), 4 casos; em fraude, 2 casos. Pela regra fixada antes, **também é sinal**. Por corte: 2,94, 2,38 e 1,79, com 3 casos em cada. É o desenho oposto ao da V1, que cresce para 2024. Como o adquirente só depende da data de entrada, que sempre existe, isso sugere que a concentração da V1 em 2024 vem, ao menos em parte, das saídas que só conhecemos a partir de 09/2023.

**Comparações:** 15 na tabela das variantes, 9 na dos adquirentes, cada rodada com uma principal escolhida antes. A soma dos cortes conta a mesma empresa mais de uma vez (intervalos estreitos demais).

**Regra de peso proposta por um consultor** (R2 ≥ 2,5, limite inferior > 1,5, placebo ≤ 1,2, controle de grupo que não corte o efeito à metade): a V5 não passa (2,23; 1,14). A V3 passaria (3,28; 2,03), mas não era a principal. **Nenhum peso mudou.**

## 6. Decisões tomadas e alternativas descartadas

| Decisão | Alternativa descartada | Por quê |
|---|---|---|
| Pessoa = nome + CPF mascarado | Só o nome | Homônimo é comum; com os dígitos do CPF, o falso positivo é praticamente nulo |
| Só sócio pessoa física | Incluir sócio empresa | Empresa sócia de duas fornecedoras é grupo declarado (holding, consórcio), não dono escondido |
| Contar só quem entrou até o corte | Usar o quadro de sócios de hoje, sem data | Evita usar o futuro. Custa perder quem saiu antes de maio de 2023 |
| Punição de B de qualquer época | Só punições recentes | Simplicidade na primeira rodada. **Não discutido a fundo** |
| Não exigir sobreposição no tempo (S4) | Exigir que a pessoa estivesse em B na punição | [atualizado] Medido nas duas formas (5.4). A restrita (V5) mantém o sinal |
| Controlar por número de contratos | Controlar também pelo tamanho do grupo | [atualizado] Feito no teste G (5.4); o efeito não caiu |
| Nenhum peso mudado | Pôr "sócio de punida grave" na fila já | Poucos casos, sinal concentrado em um corte. [atualizado] Continua assim depois da segunda rodada |

## 7. O que nos preocupa

**Fato registral ou risco estatístico.** "Esta pessoa é sócia de A e foi sócia de B, que foi suspensa em tal data" é **fato registral**: está em registros públicos e qualquer um confere. "Por isso A tende a ser punida" é **risco estatístico**, sustentado pela medição. A defesa jurídica é diferente: o fato registral se mostra; o risco estatístico depende do teste retroativo e das suas fraquezas.

Vieses óbvios, o que já fazemos contra cada um e o que falta:

| Viés | O que já fazemos | O que falta |
|---|---|---|
| Tamanho da empresa (exposição) | Comparação dentro de faixas de número de contratos (S7) | Nada a mais |
| Tamanho do grupo: quem tem muitas empresas tem mais chance de ter uma punida, e o grupo grande contrata mais | [atualizado] Placebo de grupo e comparação por tamanho do grupo (5.4): placebo 1,05 | Nada |
| Homônimo | Nome + CPF mascarado (S1) | Nada; o risco residual é muito baixo [provável] |
| Contador ou procurador em comum | [atualizado] Conferido na base: o quadro de sócios não traz procurador. Diretor e conselheiro sem participação existem (cerca de 3.200 linhas); a V3 os tira | Nada |
| Vazamento (usar o futuro) | Só sanções e entradas até o corte; universo sem sanção vigente | O quadro de sócios atual é uma foto de hoje: empresa que fechou e saiu da base pode ter sumido de forma desigual [não verificado] |
| Quem fica fora do universo | Entes públicos e sancionados vigentes saem, de propósito. [atualizado] Por sanção sem data de fim saíram 0, 1 e 0 empresas | Sócio que saiu antes de 09/2023 não aparece (as saídas só são conhecidas a partir daí). O adquirente, que não depende de saída, não se concentra em 2024 (5.4) |

Outras preocupações:

1. **Concentração no corte de 2024.** Ver 5.2. [atualizado] Continua na V5; o adquirente mostra o padrão oposto (5.4), o que aponta para cobertura de saídas, sem provar.
2. **A regra S4 é mais ampla que a ideia.** [atualizado] A versão restrita (V5) foi medida e mantém o sinal; a ampla continua sendo a da primeira rodada.
3. **A mesma decisão pode contar duas vezes.** A lei permite estender a punição à empresa usada para burlá-la (Lei 14.133, art. 14, § 1º, conferido) e, por desconsideração, a administradores, sucessora e empresa do mesmo ramo (art. 160, conferido). Os dois exigem prova do propósito ou do abuso: sócio em comum, sozinho, não basta para o Estado estender a sanção. [atualizado] Nos dados, nenhuma extensão pelo mesmo processo (5.4).
4. **Laranjas escapam.** Quem quer esconder o vínculo põe outra pessoa no quadro de sócios. O método só pega quem não se escondeu. O resultado vale para o caso "descuidado", que pode ser diferente do caso mais grave.
5. **Poucos casos.** De 4 a 23 casos por combinação. Intervalos largos, e a soma dos cortes conta a mesma empresa mais de uma vez.
6. **Muitas comparações.** A primeira rodada teve 48 resultados sem principal. [atualizado] A segunda escolheu a principal antes de cada teste.
8. [atualizado] **O adquirente é ambíguo.** Pode ser quem comprou a empresa, quem entra para continuar a operação com outro dono no papel, ou alguém sem relação com a punição. Os dados não separam esses casos.
7. **Leitura pública e dado pessoal.** O fator expõe uma pessoa física (o sócio). No painel interno isso é aceitável: o analista precisa ver quem é. Fora dele, não. Mesmo internamente, "sócio de punida" pode ser lido como acusação contra quem só foi sócio de uma empresa que errou.

## 8. Perguntas para o consultor [atualizado]

1. **Adquirente:** quem entrou numa empresa já punida também antecipa punição da outra empresa (5.4). Como você leria isso: compra de empresa com passivo, continuação da operação por outro nome no papel, ou outra coisa? Que dado público você usaria para separar esses casos?
2. **V3 contra V5:** "dono nas duas" foi a variante mais forte (3,28), mas não era a principal; a principal (V5) deu 2,23. Para a próxima rodada, você fixaria a V3 como principal, ou isso é escolher depois de ver?
3. **Peso ou contexto:** com o placebo em 1, o efeito resistindo às restrições e nenhuma extensão administrativa, mas só 8 a 23 casos e concentração em 2024, você daria pontos, somaria ao fator de sucessora existente (S8) ou mostraria só como contexto?
4. **Como mostrar ao analista:** que informação mínima a ficha deve trazer (datas de entrada e saída diante da data da punição, qualificação, mesmo processo) para que "sócio de punida" e "entrou na punida depois da punição" sejam lidos como fato registral e não como acusação?
5. **Concentração em 2024:** com o adquirente mostrando o padrão oposto, que outra checagem separaria cobertura de dado de mudança real?

## 9. Glossário

- **Quadro de sócios (QSA):** lista de sócios e administradores de uma empresa no cadastro da Receita Federal, com qualificação e data de entrada.
- **CPF mascarado:** CPF com parte dos dígitos escondida, como a Receita publica no quadro de sócios (6 dos 11 aparecem).
- **Laranja:** pessoa que empresta o nome para figurar como sócia no lugar do dono real.
- **CEIS / CNEP:** cadastros federais de empresas punidas (inidôneas e suspensas; punidas pela Lei Anticorrupção), mantidos pela CGU.
- **Lei 14.133/2021:** lei de licitações e contratos. Prevê estender sanções a administradores e a empresa usada para burlar a punição.
- **Teste retroativo:** calcular a fila como seria numa data passada (o corte) e conferir quem foi punido depois.
- **Vazamento:** usar, sem querer, informação posterior ao corte, o que faz o teste parecer melhor do que é.
- **Rótulo R1, R2, R5:** o que conta como "foi punida" (regra S6).
- **Razão de risco:** quantas vezes a taxa de punição de quem tem o fator é maior que a de quem não tem. Vale 1 quando não há diferença.
- **Intervalo de confiança de 95%:** faixa de valores compatíveis com os dados. Se inclui 1, não dá para afirmar efeito.
- **Mantel-Haenszel:** forma de comparar só empresas de tamanho parecido e combinar as comparações num número só.
- **Menor efeito detectável:** o menor efeito que o teste veria na maioria das vezes, dado o número de casos. Abaixo dele, um resultado nulo não diz nada.
- **Teste de falsificação (placebo):** versão do teste em que o efeito **não** deveria aparecer. Se aparece, o sinal original provavelmente mede outra coisa.
