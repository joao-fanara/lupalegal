# Dossiê para consultoria: disputa de preços nas licitações eletrônicas — LupaLegal (RJ)

Data: 2026-12-11 · Versão do projeto: e3d1255 · Preparado para leitura externa

> **Corrigido em 11/12/2026, depois do parecer do DeepSeek** (`2026-12-11-disputa-de-precos-resposta-deepseek.md`). Os trechos marcados com [corrigido] explicam o que o dossiê enviado não explicava (pontos 5 e 14 da triagem) ou reescrevem uma leitura forte demais (ponto 1). O resto é o texto enviado.

## 0. Para quem vai ler (instruções ao consultor)

Este é um recorte de um projeto em andamento, e você não precisa conhecer código para lê-lo.

O que pedimos:
1. Críticas às regras de negócio e às premissas.
2. Riscos: jurídicos, estatísticos, éticos e de reputação.
3. O que deixamos de considerar.
4. Alternativas que você adotaria.

Discorde à vontade. Responda numerando pela seção e pela regra (por exemplo, "R3: ..."), e separe o que é certeza do que é palpite. As perguntas em que mais queremos ajuda estão na seção 8.

## 1. O projeto em uma página

O LupaLegal reúne dados públicos do Estado do Rio de Janeiro sobre normas, compras e fornecedores. As fontes:
- o Diário Oficial;
- o Portal de Compras do Estado, chamado SIGA;
- o cadastro de empresas da Receita Federal;
- os cadastros de empresas punidas do Estado e da União;
- outras bases abertas.

O projeto tem duas faces:
- **Site público:** busca de normas e consulta de contratos e empresas, para o cidadão.
- **Painel de triagem:** pensado para quem recebe denúncias sobre compras públicas. Ele organiza as empresas fornecedoras numa **fila de risco**. Cada empresa soma pontos por fatores ("teve sanção", "concorreu com empresa do mesmo dono" etc.), e cada fator vem com o motivo, a fonte e o que conferir.

Limites que nos impusemos:
- O painel **aponta padrões; não acusa**. Todo fator vem com os falsos positivos conhecidos e com o que um analista deve conferir no processo.
- Um fator só ganha peso se passar num **teste retroativo**: calculamos a fila como ela seria numa data passada e conferimos quem foi punido depois. Fator que não separa os punidos fica de fora, ou entra só como contexto, sem somar pontos.
- Dado pessoal (nome e CPF de sócio, por exemplo) fica só na área interna. Os resultados de medição são publicados só em números agregados.
- Nenhum peso muda sem decisão do responsável pelo projeto.

## 2. O módulo

- **Pergunta de negócio:** o comportamento das empresas na disputa de preços dos pregões eletrônicos revela combinação entre concorrentes (conluio), a ponto de antecipar punição futura?
- **Quem usa o resultado:** por enquanto, só a equipe do projeto. Os dados de lances ainda não aparecem no painel. Servem para medir se algum padrão de disputa merece virar fator da fila, ou servir de reforço a fatores que já existem.
- **Onde se encaixa:** o painel já liga empresas que dividem sócio, endereço, telefone ou e-mail e que disputaram o mesmo item. Os lances poderiam mostrar se essas empresas **competiram de fato** ou só fizeram número.

Como funciona um pregão eletrônico, em resumo:
1. O órgão publica o que quer comprar, dividido em lotes ou itens.
2. Cada empresa manda uma proposta de preço para o lote.
3. Na etapa de lances, as empresas podem baixar o preço.
4. Ganha o menor preço aceito.

O SIGA mostra, para cada licitação, as propostas de cada participante, os lances e a classificação final.

## 3. Dados

| Fonte | O que traz | Período e volume | Limitações conhecidas |
|---|---|---|---|
| Página de detalhe de cada licitação no SIGA | Participantes, proposta de cada um por lote, lances, classificação | 32.603 licitações eletrônicas (todas as do arquivo aberto do SIGA), coletadas de 09/12 a 11/12/2026. Em 19.604 há propostas; nas outras 12.999 a página veio sem propostas | Não há arquivo em massa: foi preciso abrir página por página, com pausa de 3 segundos. Licitações com propostas por ano: poucas em 2011 (18); de 830 a 1.958 por ano de 2012 a 2023; 894 em 2024, 1.430 em 2025 e 823 em 2026 |
| Arquivo aberto de licitações do SIGA | Lista de licitações, datas, participantes com CNPJ | Arquivo de 09/12/2026 | A página de lances traz o **nome** do participante, não o CNPJ. O CNPJ vem do nome (regra R2) |
| Cadastro de punições do SIGA | Sanções estaduais: multa, advertência, suspensão, impedimento, inidoneidade, com data e motivo | 2.512 registros, 860 empresas, de 1982 a dez/2026 | Mede sobretudo falha na execução do contrato, não fraude. Punição é um piso: muita irregularidade nunca é punida |
| Cadastros federais de empresas punidas (CEIS e CNEP, da CGU) | Sanções federais com fundamento legal | Base atual | A CGU retira as sanções vencidas: as antigas somem |
| Processos de responsabilização de empresas publicados no Diário Oficial | Processos com base na Lei Anticorrupção | Acervo do Diário | Casamento por nome; poucos casos |

O que **não** temos:
- Os preços de referência de cada lote, de forma confiável.
- A ata da sessão em texto estruturado.
- Mensagens trocadas no pregão.
- Quem desistiu, e por quê.
- Qualquer gabarito de conluio confirmado, além das punições.

## 4. Regras de negócio em vigor

**R1. A unidade da disputa é o lote.**
- *Regra:* cada lote de cada licitação é uma disputa separada, e só entram lotes com 3 ou mais participantes.
- *Por quê:* com 2 participantes não há "terceiro" para dizer se um empate é isolado.
- *Origem:* desenho do piloto (09/12/2026).
- *Exemplo:* um pregão de material de limpeza com 4 lotes vira 4 disputas; um lote com só 2 empresas fica de fora.

**R2. O participante vira empresa pelo nome.**
- *Regra:* o nome que aparece na página é ligado à raiz do CNPJ (os 8 primeiros dígitos, que juntam matriz e filiais) só por igualdade exata do nome normalizado. Compara-se com três listas:
  - os participantes daquela licitação no arquivo aberto;
  - a razão social na Receita;
  - o nome nos contratos do SIGA.
  Se um nome serve a duas empresas diferentes, fica sem empresa.
- *Por quê:* melhor perder um caso do que atribuir o lance à empresa errada.
- *Origem:* decisão de implementação (dezembro de 2026).
- *Exemplo:* "Comercial Alfa Ltda" casa com uma única raiz e é atribuída a ela; "Alfa Comércio" aparece em duas raízes e fica sem dono.

**R3. Proposta igual e isolada (o sinal estudado).**
- *Regra:* num lote, duas empresas diferentes apresentam **exatamente o mesmo valor** de proposta, **nenhum outro participante** apresenta esse valor, e **todos os outros** estão a **mais de 2%** dele. Três detalhes:
  - Duas filiais da mesma empresa não contam.
  - Se a mesma empresa manda mais de uma proposta no lote, vale a menor.
  - O sinal é marcado nas duas empresas.
- *Por quê:* proposta idêntica de duas concorrentes sugere uma planilha comum ("proposta de cobertura"). A distância de 2% evita o falso empate: em lotes de alimentos, por exemplo, todos ofertam a centavos do preço de referência, e empatar é quase acaso.
- *Origem:* piloto de 09/12/2026 (seção 5.1).
- *Exemplo:* propostas de R$ 10.000, R$ 10.000, R$ 11.500 e R$ 12.300. As duas de R$ 10.000 têm o sinal. Se a terceira fosse R$ 10.150 (1,5% acima), nenhuma teria.

**R4. Exposição: quem disputa mais lotes cai mais no sinal.**
- *Regra:* toda comparação é feita dentro de faixas de número de lotes disputados (1–2, 3–9, 10–29, 30–99, 100 ou mais) e de número de contratos (1, 2–3, 4–9, 10–29, 30 ou mais).
- *Por quê:* quem disputa muito tem mais chance de um empate isolado por acaso, e também mais chance de ser punido, porque tem mais contratos. Sem esse controle, o sinal mede tamanho.
- *Origem:* medição de 10/12/2026.
- *Exemplo:* comparamos uma empresa de 40 lotes e 12 contratos com outras de 30–99 lotes e 10–29 contratos, nunca com uma empresa de 2 lotes.

**R5. O teste retroativo, sem vazamento.**
- *Regra:* em três datas de corte (01/01/2022, 01/01/2023 e 01/01/2024):
  - só entram propostas de licitações abertas antes do corte;
  - o universo são as empresas com contrato no SIGA nos 3 anos anteriores, que não sejam ente público e que não tenham sanção estadual **vigente** na data do corte. [corrigido] Quem já foi punido e cumpriu a pena **continua** no universo: o filtro tira só quem está impedido de contratar naquele dia, não "quem já foi pego alguma vez";
  - o resultado é se a empresa foi punida nos 24 meses seguintes.
- *Por quê:* simular o que o painel saberia naquela data, sem usar informação do futuro.
- *Origem:* desenho do teste retroativo (09/12/2026).

**R6. O que conta como "foi punida" (rótulos).** São três rótulos:

| Rótulo | O que conta | Papel |
|---|---|---|
| R1 | sanção estadual grave (suspensão, impedimento ou inidoneidade) | principal |
| R2 | qualquer sanção estadual, inclusive multa e advertência | secundário |
| R5 | fraude | rótulo de fraude |

R5 junta três fontes:
- sanção estadual cujo **motivo** fala em conluio, frustrar licitação, falsificação, inidoneidade, improbidade, Lei Anticorrupção ou cartel;
- processo de responsabilização no Diário Oficial, não arquivado nem absolvido;
- sanção federal com fundamento em fraude.

- *Por quê:* não existe gabarito de conluio. As punições são o melhor gabarito público, ainda que imperfeito.
- *Origem:* decisão do responsável pelo projeto (09/12/2026).

**R7. Decisão em vigor: a proposta igual e isolada não pontua.**
- *Regra:* o sinal não entra na soma de pontos da fila.
- *Por quê:* [corrigido] evidência insuficiente para pontuar. Descontada a exposição, o teste não mostrou efeito, mas só teria potência para detectar razão de risco de cerca de 2 ou mais (seção 5.2). Não se provou que o sinal não antecipa punição.
- *Origem:* decisão do responsável (10/12/2026), confirmada pela coleta completa (11/12/2026).

## 5. O que medimos e o que deu

### 5.1 Piloto: o sinal separa vínculo real de coincidência? (09/12/2026)

- **Pergunta:** entre pares de empresas que o painel já ligava por contato em comum (telefone, e-mail, endereço), a proposta igual e isolada aparece mais do que entre concorrentes sem ligação?
- **Método:** 415 licitações em que esses pares disputaram juntos. Comparamos os pares ligados com todos os outros pares de concorrentes dos mesmos lotes, que servem de controle: 20.898 pares e 168.643 combinações de par e lote.
- **Resultado:**

| Grupo | Pares | Com proposta igual e isolada |
|---|---|---|
| Controle (sem vínculo) | 20.898 | 76 (0,4%) |
| Ligados, sinal forte (revisados à mão) | 20 | 6 (30%) |

[corrigido] Os pares "fortes" foram classificados um a um, à mão, olhando o vínculo de contato na Receita, justamente para tirar o telefone ou endereço de escritório de contabilidade e de sala compartilhada. No painel, o fator de contato pesa pouco (10 pontos), só conta depois da conferência de uma amostra e não vale para empresa grande. O dossiê enviado não dizia isso.
| Ligados, incertos | 7 | 0 |

- Outras medidas **não** separaram os grupos:
  - "Só uma das duas deu lance": 47% no controle, contra 31% a 40% nos ligados.
  - "Nenhuma das duas deu lance": 19% no controle.
- **Leitura:** como reforço a um vínculo já suspeito, o sinal é forte, mas cobre só 6 dos 20 pares fortes. No controle, 15 pares **sem vínculo nenhum na Receita** repetem o sinal em 2 ou mais lotes, um deles em 8 de 9. Os lances acham grupos que o cadastro não liga.

### 5.2 O sinal antecipa punição, empresa a empresa? (10/12 e 11/12/2026)

- **Pergunta:** a empresa que teve proposta igual e isolada antes do corte é mais punida nos 24 meses seguintes?
- **Método:**
  - Universo coberto: 1.728, 1.885 e 2.180 empresas nos três cortes, as que fizeram ao menos uma proposta antes do corte.
  - Empresas com o sinal: 639, 697 e 811.
  - Punidas na janela pelo rótulo R1: 38, 41 e 61. Pelo R5: 21, 33 e 33.
  - Medida: razão de risco, isto é, quantas vezes a taxa de punição de quem tem o sinal é maior que a de quem não tem, dentro das mesmas faixas (R4), com intervalo de confiança de 95%.

| Três cortes somados | Controlando só o nº de contratos | Controlando contratos e lotes disputados |
|---|---|---|
| R1 sanção grave | 2,39 (1,59–3,59) | **1,30 (0,78–2,18)** |
| R2 qualquer sanção | 1,15 (0,92–1,44) | 0,72 (0,54–0,98) |
| R5 fraude | 1,46 (0,91–2,33) | 0,83 (0,43–1,58) |

- **Leitura:**
  - Sem o controle de lotes, o sinal parece forte: 2,4 vezes mais sanção grave.
  - Com o controle, os intervalos incluem 1, e em R2 a razão fica até abaixo de 1. [corrigido] O dossiê enviado dizia "o efeito some". É forte demais: o intervalo de R1 (0,78–2,18) não descarta um efeito de 1,4 a 1,6. O efeito mínimo detectável, com 80% de poder, é de cerca de 2,1 em R1, 1,5 em R2 e 2,5 em R5.
  - A primeira rodada (10/12, só 2019–2023) deu R1 = 1,45 (0,90–2,32). A coleta completa (11/12) confirmou: o sinal medido por empresa é sobretudo exposição.
- **Ressalva importante:**
  - Entre as empresas com 100 ou mais lotes disputados, de 96% a 99% têm o sinal; com 1 ou 2 lotes, de 3% a 5%. Na faixa mais alta quase não há com quem comparar.
  - Somar os três cortes conta a mesma empresa mais de uma vez, então o intervalo somado é estreito demais.

### 5.3 Medição vizinha: sócios de empresa punida (11/12/2026)

Esta medição não usa lances, mas define o próximo passo do módulo (seção 8, pergunta 4).

- **Pergunta:** a empresa cujo sócio já foi sócio de **outra** empresa punida é mais punida depois?
- **Método:**
  - A pessoa é identificada pelo nome junto com o CPF mascarado (6 dos 11 dígitos, como a Receita publica). O nome sozinho não basta, por causa dos homônimos.
  - Só conta quem já era sócio na data do corte, pela data de entrada na sociedade e por 16 edições trimestrais do cadastro da Receita, de 2023 a 2026.
  - Mesmo controle por número de contratos.

| Três cortes somados | R1 sanção grave | R2 qualquer sanção | R5 fraude |
|---|---|---|---|
| Sócio de outra empresa punida (45, 53 e 70 empresas por corte) | 1,68 (0,80–3,52) | **2,51 (1,71–3,69)**, 23 casos | **2,64 (1,24–5,61)**, 7 casos |
| ... cuja punição foi grave (7, 12 e 22 empresas) | **4,80 (2,12–10,8)** | **3,49 (1,88–6,50)** | **6,04 (2,35–15,5)**, 4 casos |
| Empresa aberta depois da punição da outra, com os mesmos sócios (6, 7 e 9 empresas) | 5,4 (0,9–34) | 3,6 (1,1–12,0) | 15,8 (4,3–58), **2 casos** |

- **Leitura:**
  - É o primeiro sinal de vínculo que separa a punição futura de forma consistente nos três cortes.
  - Quanto mais grave a punição da outra empresa, mais forte o sinal.
  - Os números de casos são pequenos, sobretudo em fraude.
  - O sinal cresce do corte de 2022 para o de 2024. Uma explicação possível: as edições guardadas da Receita começam em 2023 e captam melhor os sócios dos cortes mais recentes. **[não verificado]**

## 6. Decisões tomadas e alternativas descartadas

| Decisão | Alternativa descartada | Por quê |
|---|---|---|
| Empate só conta se isolado (resto a mais de 2%) | Qualquer empate de valor | Em lotes de preço tabelado, empatar é acaso |
| Exatamente duas empresas no mesmo valor | Três ou mais no mesmo valor | Com três ou mais, cresce a chance de preço de tabela. **Pode deixar de fora cartéis de três** |
| Nome → empresa só por igualdade exata | Casamento aproximado (nome parecido) | Atribuir lance à empresa errada é pior que perder o caso |
| Controlar por lotes disputados | Controlar só por número de contratos | Sem isso o sinal media tamanho (seção 5.2) |
| Sinal fora da pontuação da fila | Pontuar o sinal com peso baixo | Não antecipou punição depois do controle |
| Medir por empresa | Medir por par ou por grupo de empresas | Os rótulos de punição são por empresa. Mas o piloto mostra que o sinal é de **par**, e isso pode ter diluído o efeito |
| Coletar tudo (32.603 páginas) | Ficar na amostra do piloto | A amostra do piloto não representava o universo |
| Usar a menor proposta quando a empresa manda mais de uma no lote | Usar todas, ou a primeira | Simplicidade. **Não discutido a fundo** |

## 7. O que nos preocupa

1. **O controle de lotes pode estar apagando o efeito.** Um cartel participa de muitas licitações justamente para fazer rodízio e cobertura. Se for assim, o número de lotes disputados não é só confundidor: é parte do mecanismo, e controlar por ele subestima o sinal.
2. **O rótulo é pobre para conluio.** A punição estadual mede sobretudo falha na execução. Cartel raramente vira sanção administrativa; quando vira, costuma ser pelo órgão de defesa da concorrência ou pelo Ministério Público, fontes que não temos estruturadas.
3. **Poucos casos de fraude:** de 21 a 37 por corte. Intervalos largos, e a soma dos cortes conta a mesma empresa mais de uma vez.
4. **O sinal é de par, a medida é por empresa.** O piloto mostrou força no par (30% contra 0,4%). Ao espalhar o sinal para cada empresa, misturamos pares suspeitos com empates casuais de empresas grandes.
5. **Ligação por nome.** Um participante que não casou com nenhuma empresa some da análise. Se as empresas pequenas, ou de nome genérico, casam menos, o universo fica enviesado. **[não verificado]**
6. **Duas regras do código não estavam escritas no documento de regras:** usar a menor proposta quando há mais de uma; e a exigência de exatamente duas empresas no valor. Entram aqui para crítica.
7. **Só a fase de propostas foi analisada.** A etapa de lances (quem desiste cedo, quem baixa preço em degrau, quem para logo atrás do vencedor) ainda não foi explorada além das medidas simples do piloto.
8. **Leitura pública.** Mesmo fora da pontuação, mostrar "proposta igual" na ficha de uma empresa pode ser lido como acusação. Por isso, hoje, não mostramos.

## 8. Perguntas para o consultor

1. **Confundidor ou mecanismo?** O número de lotes disputados deve ser controlado (como fizemos) ou é parte do comportamento de cartel que queremos detectar? Como você separaria as duas coisas com os dados da seção 3?
2. **Que padrão de disputa você mediria?** Temos propostas, lances e classificação por lote, sem preço de referência confiável. Quais padrões de conluio conhecidos (proposta de cobertura, rodízio de vencedores, supressão de lances, preços em degrau) são mensuráveis só com isso, e qual você testaria primeiro?
3. **Unidade de análise:** dado que o sinal se mostrou forte no par e fraco na empresa, como você montaria o teste por par ou por grupo, se a punição é registrada por empresa?
4. **Grupo de sócios:** a medição da seção 5.3 sugere que olhar os donos funciona melhor que olhar a empresa. Vale somar o comportamento de disputa por **grupo de sócios** (todas as empresas das mesmas pessoas), em vez de por CNPJ? Que armadilhas você vê nisso?
5. **Gabarito:** existe rótulo público melhor que a punição administrativa estadual para validar sinais de conluio em compras estaduais? Quais fontes você buscaria, e como as usaria sem cair em casamento por nome?
6. **Limiares:** os 2% de distância e o "exatamente duas" são razoáveis? O que você mudaria, e como escolheria o valor sem ajustá-lo olhando o resultado?
7. **Uso no painel:** um sinal que não antecipa punição, mas separa bem pares já suspeitos (seção 5.1), deve aparecer para o analista como contexto (sem pontos), ou ficar fora do painel? Que riscos jurídicos e de reputação você vê em cada opção?

## 9. Glossário

- **Pregão eletrônico:** modalidade de licitação feita por sistema, com propostas e lances de preço; ganha o menor preço aceito.
- **Lote (ou item):** cada parte de uma licitação disputada separadamente.
- **Proposta:** primeiro preço que a empresa oferece no lote.
- **Lance:** novo preço, menor, dado na etapa de disputa.
- **SIGA:** sistema de compras do Governo do Estado do Rio de Janeiro.
- **Raiz do CNPJ:** os 8 primeiros dígitos do CNPJ. Juntam a matriz e as filiais da mesma empresa.
- **Conluio / cartel:** acordo entre concorrentes para combinar quem ganha e por quanto.
- **Proposta de cobertura:** proposta que uma empresa apresenta só para dar aparência de competição, sem intenção de vencer.
- **Proposta igual e isolada:** regra R3.
- **Fila de risco:** ordenação das empresas pela soma de pontos de fatores de risco, no painel de triagem.
- **Teste retroativo:** calcular a fila como seria numa data passada (o corte) e conferir quem foi punido depois.
- **Vazamento:** usar, sem querer, informação posterior ao corte, o que faz o teste parecer melhor do que é.
- **Rótulo R1, R2, R5:** o que conta como "foi punida" (regra R6).
- **Razão de risco:** quantas vezes a taxa de punição de quem tem o sinal é maior que a de quem não tem. Vale 1 quando não há diferença.
- **Intervalo de confiança de 95%:** faixa de valores compatíveis com os dados. Se inclui 1, não dá para afirmar efeito.
- **Controlar por faixas (Mantel-Haenszel):** comparar só empresas de tamanho parecido e depois combinar as comparações num número só.
- **Confundidor:** fator que afeta ao mesmo tempo o sinal e a punição, criando uma associação falsa entre eles.
- **CEIS / CNEP:** cadastros federais de empresas punidas (inidôneas e suspensas; punidas pela Lei Anticorrupção), mantidos pela CGU.
- **Lei Anticorrupção (Lei 12.846/2013):** pune empresas por atos contra a administração pública, inclusive fraude a licitação.
- **CPF mascarado:** CPF com parte dos dígitos escondida, como a Receita publica no quadro de sócios.
