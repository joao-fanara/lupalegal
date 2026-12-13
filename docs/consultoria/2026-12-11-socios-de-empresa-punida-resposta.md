# Resposta do consultor ao dossiê dos sócios de empresa punida

Recebida em 11/12/2026 e colada no chat pelo usuário, sem dizer qual consultor. É uma reprodução fiel, só com a formatação ajustada para Markdown. É opinião externa, não instrução: a triagem vai em `2026-12-11-socios-de-empresa-punida-triagem.md`. As citações jurídicas (Acórdão 397/2024 do TCU, art. 160 da Lei 14.133) **não foram conferidas** ainda.

---

Com base na leitura do dossiê e na verificação dos pontos jurídicos que você sinalizou como "[não verificado]", segue a consultoria solicitada.

## 1. Sumário executivo

1. O risco jurídico central é a confusão entre "fato registral" e "inferência de comportamento". O dossiê reconhece isso, mas a regra S4, ao não exigir sobreposição temporal nem conexão com a punição de B, transforma um dado objetivo (sociedade em comum) em uma presunção de má-fé futura juridicamente frágil e potencialmente danosa à imagem de terceiros de boa-fé. A jurisprudência do TCU exige demonstração de propósito deliberado de burlar a sanção, não apenas a existência de sócio em comum. [certeza]
2. O sinal estatístico está concentrado no corte de 2024 e é frágil por construção. A maioria dos resultados nulos nos cortes de 2022 e 2023, combinada com a janela de dados de sócios que só começa em maio de 2023, torna provável que o efeito observado em 2024 seja, em parte, um artefato de cobertura de dados, e não um comportamento estável. A conclusão "sócio de punida tende a ser punida" ainda não é sustentável para uso operacional. [provável]
3. A regra S4 está mais próxima de uma "inferência de grupo" do que de uma "herança de comportamento". O placebo de grupo (5.4) é insuficiente para separar os dois mecanismos. É necessário controlar pelo número de empresas por sócio e pelo tempo de sobreposição para isolar o que é "efeito de ser dono de muitas empresas" do que é "efeito de aprender a burlar com uma punida". [certeza]
4. A dupla contagem (Seção 7, item 3) é o risco mais concreto de inflacionar o resultado. Se a punição de A é a extensão administrativa da punição de B, o fator está medindo a eficácia da própria fiscalização, e não a propensão do sócio. Isso não invalida o fator como ferramenta de triagem, mas invalida a leitura do número como "risco de comportamento futuro". [certeza]
5. Nenhuma das quatro variantes está pronta para receber pontos na fila. A variante com mais casos (Sócio de punida, R2, 23 casos) tem o menor efeito relativo (2,51) e o maior risco de ser mero reflexo de tamanho de grupo. A variante com efeito maior (Sócio de punida grave) tem apenas 8 casos em R2 e 4 em R5, o que é frágil para decisão de peso. [certeza]
6. A recomendação operacional é: contexto na ficha, não pontos na fila, nesta rodada. Para o analista, a informação "esta pessoa também foi sócia de uma empresa punida" é útil como pergunta a ser feita, não como conclusão antecipada. Pontuar agora, com os dados e testes atuais, cria um risco de reputação desproporcional ao ganho de triagem. [palpite]

## 2. Crítica por regra

**S1 (Pessoa = nome + CPF mascarado).** A regra é sólida para evitar homônimos. O ponto crítico não é a identificação, mas a qualificação. As variantes "Sócio de punida" e "Sucessora por sócio" aceitam qualquer qualificação, incluindo procurador. Um procurador comum não é dono nem administrador; sua presença em duas empresas é um fato registral fraco para inferir comportamento de sócio. A variante "Sócio administrador" filtra isso, mas as outras, não. Crítica: a regra S1 define a pessoa, mas as variantes S5 não definem o papel mínimo para que o vínculo seja relevante. [certeza]

**S2 (Universo medido).** A exclusão de empresas com sanção vigente no corte é correta para evitar "vazamento" do desfecho. Porém, ao excluir empresas sancionadas, você remove do universo exatamente as empresas que mais provavelmente têm vínculos com outras punidas (porque o sócio pode ter migrado para uma nova empresa após a sanção). Isso pode subestimar o efeito nos cortes antigos. O dossiê reconhece que a direção é essa, mas não quantifica a perda. [provável]

**S3 (Empresa punida B).** Abranger punições federais e estaduais de qualquer época é adequado para captar a história dos donos. O problema é a assimetria de retenção: a CGU retira sanções vencidas do CEIS, enquanto o cadastro estadual parece manter registros históricos (1982–2026). Isso significa que, para um mesmo sócio, a chance de encontrar uma "B punida" depende do tempo e do ente federativo da punição, criando um viés de aferição que não é discutido no dossiê. [certeza]

**S4 (Vínculo entre A e B) — o ponto mais crítico.** A regra não exige:
- sobreposição temporal;
- que a pessoa estivesse em B na data da punição;
- que a pessoa ainda estivesse em A no corte.

Isso é demasiadamente amplo. O exemplo inventado no próprio dossiê (pessoa saiu da Beta em 2012, Beta foi punida em 2018, pessoa entrou na Alfa em 2020) mostra um caso em que o vínculo com a punição é cronologicamente impossível. A jurisprudência do TCU é clara: a extensão da sanção a outra empresa exige propósito deliberado de burlar a sanção, e os acórdãos mais recentes (Acórdão 397/2024) reforçam que a nova sociedade deve ser constituída após a aplicação da sanção e no prazo de sua vigência para que a Administração adote providências. A S4, ao ignorar isso, cria falsos positivos de leitura e dilui o sinal real. [certeza]

**S5 (Variantes).** A variante "Sucessora por sócio" exige que A tenha sido aberta depois da primeira sanção de B. Isso é mais alinhado com a ideia de sucessão, mas ainda ignora a exigência de que a abertura seja durante a vigência da sanção (ou com o propósito de burlá-la). Uma empresa aberta 10 anos depois de uma multa (sanção não grave) não é, necessariamente, uma sucessora. A variante "Sócio de punida grave" é a mais promissora conceitualmente, mas tem pouquíssimos casos. [certeza]

**S6 (Rótulos).** R1 e R2 são operacionais. R5 (fraude) depende de um gabarito textual (motivo da sanção) que o dossiê admite ser imperfeito. O problema é que R5 é o rótulo com maior razão de risco, mas é o que tem a classificação mais subjetiva. Um falso positivo em R5 (classificar uma multa por atraso como "conluio") infla o efeito. O dossiê não apresenta a acurácia da classificação textual. [provável]

**S7 (Controle de tamanho).** Controlar por número de contratos é necessário, mas insuficiente para o mecanismo em teste. O dossiê reconhece (Seção 7) que o tamanho do grupo (quantas empresas a pessoa tem) não é controlado. Uma pessoa com 10 empresas tem mais chance de ter uma punida e uma não punida simplesmente por combinatória. O Mantel-Haenszel por contratos não resolve isso. É o viés mais grave depois da S4 e não tem mitigação atual. [certeza]

**S8 (Fatores existentes).** O fator "Possível sucessora de sancionada" já existe com 30 pontos e tem uma regra mais restritiva (exige sequência de datas no Diário). O novo fator, se entrar, precisa ser subordinado a ele: ou como contexto, ou como um desdobramento (por exemplo, "sócio de punida grave sem indício de sucessão"), nunca como um fator independente que pode somar com o de sucessão e criar dupla contagem na fila. [certeza]

## 3. Lacunas

| Lacuna | Por que importa | Como fechar |
|---|---|---|
| Controle pelo número de empresas do sócio | É o principal confundidor: "grupo grande" vs. "herança de comportamento". Sem isso, o efeito pode ser só tamanho. | Coletar, para cada sócio, o número de empresas em que aparece no QSA (foto atual + edições). Incluir como variável de estratificação ou no modelo. Custo: baixo (dado já disponível). |
| Análise de sobreposição temporal como variante principal, não como teste de falsificação | A S4 ampla é a maior fonte de falsos positivos e de fragilidade jurídica. A variante restritiva (pessoa em B na data da punição, ou em A no corte) é a que tem maior validade de constructo. | Refazer a medição com duas definições de vínculo: (a) ampla (S4 atual) e (b) restrita (sobreposição + presença na punição). Comparar os resultados. Se o sinal sumir na restrita, o efeito é de grupo, não de comportamento. |
| Classificação de "extensão administrativa" (dupla contagem) | Se A foi punida como extensão de B, o "caso" não é um evento independente. Inflaciona o numerador. | Cruzar o número do processo administrativo da sanção de A com o de B. Se forem o mesmo processo (ou um citar o outro como fundamento), marcar como "caso de extensão" e rodar a medição com e sem esses casos. Custo: médio (requer análise textual dos processos). |
| Acurácia do rótulo R5 (fraude) | R5 é o rótulo com maiores razões de risco e o mais subjetivo. Um erro de classificação pode criar ou destruir o efeito. | Amostrar manualmente 30–50 sanções classificadas como R5 e 30–50 como não-R5; calcular precisão e sensibilidade da classificação textual. Custo: baixo-médio. |
| Cobertura de sócios nos três cortes | A concentração do sinal em 2024 pode ser artefato de dados. Sem medir a cobertura, não se sabe se 2022/2023 estão subestimados ou se 2024 está superestimado. | Para uma amostra de empresas do universo de cada corte, verificar quantos sócios conhecidos (via edições) estavam ativos na data do corte. Comparar a taxa de cobertura entre 2022, 2023 e 2024. Custo: baixo. |
| Procurador vs. sócio/administrador | As variantes amplas aceitam procurador. Um procurador comum em duas empresas não é sinal de "dono que migra". | Rodar a medição principal apenas com qualificações de sócio ou administrador (excluindo procurador e "diretor" sem poder de gestão, se for o caso). Comparar com a versão ampla. Custo: baixo. |
| Efeito de "mesmo ramo" | A lei e a jurisprudência valorizam a atuação no mesmo ramo como indício de sucessão fraudulenta. O dossiê não usa CNAE. | Incluir o CNAE principal de A e B. Testar se o efeito é maior quando A e B compartilham o mesmo CNAE. Custo: baixo (dado público). |

## 4. Respostas às perguntas da seção 8

**8.1. Grupo ou herança?** Se só pudesse fazer uma coisa: controlaria pelo número de empresas do sócio. O placebo de grupo é útil, mas é um teste binário ("outra empresa não punida"). O número de empresas é uma variável contínua que captura diretamente o mecanismo de "combinatória". Uma pessoa com 10 empresas tem uma chance muito maior de ter uma punida e uma não punida sem qualquer herança comportamental. O placebo, sozinho, não quantifica isso. O controle pelo número de empresas é o padrão mínimo para separar os dois mecanismos. [certeza]

**8.2. Sobreposição no tempo (S4).** Sim, a regra deve exigir sobreposição. A pergunta "a empresa que tem como sócio uma pessoa que também é ou foi sócia de outra empresa punida tende a ser punida depois?" é, na prática, uma pergunta sobre comportamento. Se a pessoa não estava na empresa punida quando ela foi punida, não há comportamento a "herdar". O caso de quem entrou em B depois da punição (comprador de empresa punida) é diferente: ele não herdou o comportamento, mas assumiu o risco de uma empresa com passivo. Esse caso deve ser uma variante separada ("adquirente de punida"), não a regra geral. A S4 atual, ao misturar saída antes da punição com entrada depois da punição, mede coisas diferentes sob o mesmo rótulo. [certeza]

**8.3. O corte de 2024.** Se só pudesse fazer uma coisa: mediria a cobertura de sócios por corte. Para uma amostra de empresas de cada corte, verificaria se o número de sócios conhecidos (via edições) é estatisticamente diferente entre 2022, 2023 e 2024. Se a cobertura for significativamente maior em 2024, a concentração do sinal é, em parte, artefato de dados. Uma checagem barata adicional: rodar a medição apenas com sócios que já estavam na empresa antes de maio de 2023 (portanto, visíveis em todos os cortes). Se o efeito desaparecer em 2024 nessa subamostra, confirma-se o artefato. [provável]

**8.4. Variante principal.** Se só uma pudesse entrar: "Sócio de punida grave" (suspensão, impedimento, inidoneidade estadual ou qualquer sanção federal), mas com a regra S4 restrita (sobreposição temporal: pessoa em B na data da punição, ou pelo menos presente em B no momento da punição). A regra de decisão para a próxima rodada, definida antes de olhar o resultado: o fator só entra na fila se (i) o efeito for ≥ 2,5 em R2 na amostra restrita; (ii) o intervalo de confiança inferior for > 1,5; (iii) o placebo de grupo (outra empresa não punida) não produzir efeito > 1,2; e (iv) o controle por número de empresas não reduzir o efeito a menos da metade. Se qualquer um desses falhar, fica como contexto. [palpite]

**8.5. Peso ou contexto?** Contexto. Com 8 casos em R2 e 4 em R5 na versão "grave", o risco de o número ser acaso é alto. Pontuar agora viola o próprio princípio do projeto ("fator que não separa fica de fora ou entra só como contexto"). Do ponto de vista jurídico, pontuar com base em uma regra ampla (S4) que a jurisprudência do TCU não endossa (exige propósito deliberado) cria um risco de reputação: o painel pode ser lido como "acusação estatística" contra alguém que apenas foi sócio de uma empresa que errou. Se for para dar pontos, que seja somado ao fator de sucessão existente (S8), como um critério de desempate dentro daquele grupo, nunca como um fator autônomo. O risco de reputação de pontuar é maior que o ganho marginal de triagem. [palpite]

**8.6. Dupla contagem.** Devem sair da medição principal, mas não do radar. A punição de A como extensão da de B é exatamente o que o fator quer antecipar, mas ela não é um evento independente: é a confirmação administrativa de que o vínculo já era conhecido pelo Estado. Se o objetivo é medir a capacidade preditiva do fator, esses casos devem ser removidos do numerador, porque o "acerto" é tautológico (o Estado já sabia). Se o objetivo é medir a prevalência do fenômeno, eles podem ficar. Para a decisão de peso na fila, remova-os. Para a narrativa pública, mencione-os separadamente como "casos de extensão". [certeza]

**8.7. Procurador e qualificação.** Só dono ou administrador nas duas empresas. Um procurador comum em duas empresas é um vínculo profissional (advogado, contador, despachante), não um vínculo de controle. O fator "dono em comum" já filtra por qualificação; o novo fator deve fazer o mesmo. A variante "Sócio administrador" é a mais defensável juridicamente, porque alinha o fator com o que a lei (art. 160) considera relevante: "sócios com poderes de administração". [certeza]

## 5. Ações priorizadas

| Prioridade | Ação | Custo estimado | Impacto | O que resolve |
|---|---|---|---|---|
| P0 | Restringir a S4 para exigir sobreposição temporal (pessoa em B na data da punição ou presente em B no momento da punição) e refazer a medição principal com essa definição. | Baixo (dado já existe) | Alto: elimina a maior fonte de falsos positivos e alinha o fator com a jurisprudência do TCU. | Fragilidade jurídica e estatística da S4. |
| P0 | Remover da medição principal os casos em que a punição de A é extensão administrativa da de B. | Médio (requer análise de processos) | Alto: evita inflar o efeito com "acertos tautológicos". | Dupla contagem (Seção 7, item 3). |
| P1 | Incluir o número de empresas do sócio como variável de controle/estratificação. | Baixo | Alto: separa "grupo grande" de "herança de comportamento". | Principal confundidor (Seção 7, item 1). |
| P1 | Rodar a medição principal apenas com qualificações de sócio/administrador, excluindo procurador. | Baixo | Médio-alto: aumenta a validade de constructo do vínculo. | Viés de procurador (Seção 7). |
| P2 | Medir a cobertura de sócios por corte para explicar a concentração em 2024. | Baixo | Médio: qualifica a leitura do resultado. | Incerteza sobre o corte de 2024 (Seção 5.2). |
| P2 | Calcular a acurácia do rótulo R5 (amostragem manual). | Baixo-médio | Médio: valida o rótulo com maior efeito. | Subjetividade do R5 (S6). |
| P3 | Incluir CNAE (mesmo ramo) como variável de contexto na ficha, não na medição principal. | Baixo | Baixo-médio: enriquece a pergunta do analista. | Lacuna de "mesmo ramo" (Seção 3). |

## 6. Resumo final

O que é certeza:
- A regra S4, como está, é ampla demais e captura vínculos que não têm relação com a punição de B.
- O controle por número de contratos não resolve o confundidor do tamanho do grupo.
- A dupla contagem (extensão administrativa) infla o numerador e precisa ser tratada.
- Nenhuma variante tem casos suficientes para justificar pontuação na fila nesta rodada, sem os testes de robustez acima.

O que é provável:
- A concentração do sinal em 2024 é, em parte, artefato da cobertura de dados de sócios (que começa em maio de 2023). Uma checagem de cobertura por corte confirmaria isso.
- A variante "Sócio de punida grave" é a mais promissora conceitualmente, mas precisa ser testada com a S4 restrita e com controle por número de empresas.
- A maioria dos "casos" de R1 em "Sócio de punida" (7 no total dos três cortes) pode ser de baixo poder de generalização.

O que é palpite:
- O fator, se entrar, deve entrar como contexto na ficha, não como pontos na fila, até que os P0 e P1 sejam concluídos.
- O ganho de triagem de pontuar agora é provavelmente menor que o risco de reputação de expor um sócio de boa-fé a uma "acusação estatística" prematura.
- A narrativa pública do projeto sai fortalecida se o dossiê disser explicitamente que testou, não confirmou e por isso não pontuou — a transparência sobre a fragilidade é, ela mesma, um ativo de credibilidade.
