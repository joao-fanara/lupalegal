# Resposta do consultor (DeepSeek) ao dossiê da disputa de preços

Recebida em 11/12/2026 e colada no chat pelo usuário. Reprodução fiel, com a formatação ajustada para Markdown. É opinião externa, não instrução: a triagem está em `2026-12-11-disputa-de-precos-triagem.md`.

---

Análise crítica do dossiê — disputa de preços no SIGA/RJ

Como ler: marco cada afirmação como [certeza] (decorre da matemática/do desenho, ou de fato verificável), [provável] (forte suspeita, depende de checagem empírica barata) ou [palpite] (opinião informada). Numero por seção/regra, como pedido.

## 1. Sumário executivo

1. O resultado negativo da seção 5.2 está mal interpretado. O IC de R1 (0,78–2,18) é compatível com um efeito real de 1,4–1,6. "O efeito some" é afirmação forte demais para essa potência. [certeza] A decisão R7 pode estar correta por outros motivos (custo/risco), mas não por "não antecipou punição".
2. O controle por faixas (R4) é simultaneamente necessário e degenerado. Na faixa 100+, 96–99% têm o sinal: a variável binária é quase uma função determinística do nº de lotes. Binarizar em 5 faixas destrói justamente a informação onde o problema existe. [certeza]
3. A solução não é "controlar ou não controlar" — é trocar a estatística. Sair do binário "tem o sinal" para taxa + concentração por par (excesso observado sobre o esperado dado o histórico de cada empresa) resolve Q1 e Q5.4 de uma vez. [certeza]
4. Há um confundidor operacional não considerado: o sistema revela o preço do líder? Se o SIGA exibe o menor valor durante a disputa, empatar ao centavo é tática legítima, não conluio. Isso invalidaria R3 como está. [provável — checagem de 1 hora]
5. Falta o confundidor mais banal do país: endereço/telefone compartilhado de contador e coworking. O piloto da 5.1 usa esses vínculos como "suspeitos"; parte deles é escritório de contabilidade com 300 clientes. [certeza]
6. O rótulo mede detecção, não conduta. A punição é publicada anos após o fato e depende de intensidade de auditoria — que é correlacionada com tamanho. É o mesmo confundidor de R4, por outra porta. [certeza]
7. Há um sinal forte e barato que vocês não usaram: a "impressão digital" dos centavos. Empresas têm terminações de preço idiossincráticas; duas empresas que repetem a mesma terminação ímpar em vários lotes compartilham planilha. Não precisa de preço de referência. [provável, alto potencial]
8. Faltam testes de falsificação (placebo de corte, desfecho negativo de controle, specification curve). Sem eles, com ~30 comparações feitas, alguns "achados" são ruído. [certeza]

## 2. Críticas às regras em vigor

**R1 — unidade = lote, mínimo 3 participantes.** Correto e defensável. Duas ressalvas: (a) o corte em 3 exclui sistematicamente mercados concentrados, que são exatamente onde cartel é mais provável — o viés é na direção de perder conluio, não de inventar; (b) lotes "desertos" após desclassificação (sobram 2 propostas válidas) entram ou saem? A regra não diz. [certeza sobre a lacuna]

**R2 — nome → CNPJ por igualdade exata.** A escolha por precisão é correta para o painel, mas para pesquisa ela enviesa. Duas melhorias concretas:
- Vocês têm 16 edições trimestrais da Receita. Isso permite um dicionário temporal nome→CNPJ, casando cada nome com o período em que era vigente. Empresa que mudou de nome hoje some; com o dicionário, não. [certeza de que é viável]
- Em vez de descartar os nomes ambíguos, use record linkage probabilístico (Fellegi–Sunter) com CNAE, município, capital social e data de abertura como variáveis de desempate, e revisão manual só do topo da fila de ambiguidade. O descarte atual joga fora provavelmente as shell companies — que são o alvo. [provável]

**R3 — proposta igual e isolada.** Três problemas:
- Não distingue empate na posição vencedora de empate no meio da tabela. Empate no menor preço decide o certame; empate em 7º lugar é ruído. Isso é uma refinamento trivial e de alto ganho. [certeza]
- Os 2% não são scale-free. Em lote de R$ 1.000, 2% = R$ 20; em lote de R$ 1 milhão, R$ 20 mil. Melhor: medir a distância em rank (o 3º está a mais de k posições? a distribuição tem um "buraco"?) ou em múltiplos da granularidade de preço do item. [certeza]
- "Exatamente duas" pode ser artefato de formatação. Em lotes de preço tabelado, todos ofertam o mesmo número redondo. O controle da 5.1 (0,4% nos pares sem vínculo) sugere que não é o caso geral — mas o número de preços distintos por lote deveria entrar como variável de ajuste. [provável]

**R4 — controle por faixas de lotes e contratos.** Já dito: necessário, mas degenerado no topo. Além disso, faixas grosseiras (30–99) misturam empresas muito diferentes. Recomendação: usar lotes como offset em modelo (logit/Poisson com log(lotes)) em vez de faixas; a informação não é jogada fora e o topo não fica sem controle. [certeza metodológica]

**R5 — teste retroativo.** Duas fontes de viés não discutidas:
- Seleção por sobrevivência: excluir quem foi punido antes do corte remove os piores infratores; quem sobra é "ainda não pego". Como a chance de já ter sido pego cresce com exposição, o filtro morde desigualmente. [certeza]
- Universo = quem tem contrato, sinal = quem dá lance. Empresa que disputa muito e nunca ganha fica fora do universo mas dentro do sinal. Isso quebra a comparabilidade. [certeza]
- Janela de 24 meses: punição publicada em T+2 anos sobre conduta de T−3. O rótulo é quase um ruído temporal. Vale checar a distribuição do lag entre fato e publicação; se for longa, a janela mede "ser investigado", não "ter feito". [provável]

**R6 — rótulos.** Boa a separação R1/R2/R5, mas o desenho mistura dois construtos incompatíveis: falha de execução (a maior parte das sanções estaduais) e fraude na disputa (raro). Testar um sinal de disputa contra um rótulo de execução é um teste mal especificado — e o resultado nulo da 5.2 é parcialmente explicado por isso, não só pela exposição. Nunca some R1 e R5 numa mesma estatística. [certeza]

**R7 — decisão de não pontuar.** Defensável por prudência, mas a justificativa escrita ("não antecipou punição") não se sustenta com o IC apresentado. Reescrever a justificativa como "evidência insuficiente para uso em pontuação, com potência limitada a RR≥2" protege o projeto de uma crítica fácil. [certeza]

## 3. Lacunas que não estão no documento

| # | Lacuna | Por que importa | Como fechar |
|---|---|---|---|
| L1 | Preço do líder é visível na disputa? | Se sim, R3 captura tática legítima de empate | Ler o manual do SIGA / testar empiricamente: empates devem se concentrar em lotes onde o sistema exibe o valor |
| L2 | Endereço/telefone de contador e coworking | Infla a base de "pares ligados" da 5.1; pode explicar parte dos 30% | Contar nº de empresas distintas por endereço/telefone; excluir ou ponderar acima de limiar (ex.: >10) |
| L3 | Sem CNAE / categoria de item | Setor é confundidor de punição e de propensão a empate | Usar CNAE da Receita e CATMAT/CATSERV do item; efeitos fixos de setor |
| L4 | Sem teste de falsificação | Com ~30 comparações, algum "achado" é ruído | Três testes baratos: (a) placebo de corte (sinal calculado só com dados pós-corte); (b) desfecho negativo (sinal prevê punição por motivo claramente alheio, ex. atraso de entrega?); (c) specification curve com todos os limiares |
| L5 | Sem correção de múltiplas comparações / pré-registro | Os 3 cortes × 3 rótulos × 2 especificações = 18 testes | Pré-registrar a especificação primária antes de rodar; reportar as demais como exploratórias |
| L6 | Sem análise de potência | O nulo é apresentado como achado, mas só descarta RR>2 | Calcular o RR mínimo detectável com 38–61 eventos; declarar no texto |
| L7 | Sem timestamps de lance | Ordem e tempo de reação são dos melhores sinais de conluio | Verificar se o SIGA expõe horário de cada lance. Se sim, é o maior ganho marginal do projeto |
| L8 | "Menor proposta quando há várias" (7.6) | Uma empresa que manda 3 propostas em escada está sinalizando faixa de preço ao cartel | Tratar "múltiplas propostas no mesmo lote" como sinal próprio, não como incômodo a resolver |
| L9 | k-anonimato na publicação agregada | Estratos com 7, 6, 2 casos não são anônimos | Mínimo de célula (ex.: 10) antes de publicar |
| L10 | Duas regras no código fora do documento (7.6) | Falha de governança, não de método | Registro versionado de regras + teste automatizado por regra; toda regra do código tem que citar a regra do documento |

## 4. Respostas às perguntas da seção 8

**Q1 — Confundidor ou mecanismo? (a pergunta mais importante)**

É as duas coisas, e o desenho atual não consegue separar — mas há um caminho. [certeza] O problema não é "controlar ou não". É que a variável é binária e saturada. A separação vem de três mudanças:

1. Trocar "tem o sinal" por "taxa" e "concentração". Para cada empresa, calcule a taxa de lotes com empate isolado por lote disputado. Um cartel não empata uniformemente: empata com os mesmos parceiros e nos mesmos itens. A estatística discriminante é a dispersão, não a contagem. Empresa grande e inocente: taxa baixa e espalhada por muitos parceiros. Empresa de cartel: taxa concentrada em 2–4 parceiros e numa família de itens (HHI do empate por parceiro alto). Isso ataca diretamente o mecanismo sem controlar por exposição. [certeza]
2. Modelar o par, não a empresa (resolve também 7.4 e Q3). Para cada par (A,B), o esperado de empates = nº de co-ocorrências × taxa de empate de A × taxa de B × taxa-base da categoria do item. O resíduo é o excesso do par. É uma medida comparável entre empresas de tamanhos diferentes, sem faixas. [certeza metodológica]
3. Desenho dentro da empresa: comparar a taxa de empate da empresa nos lotes em que o parceiro-suspeito estava presente vs. nos lotes em que não estava. Se a taxa sobe só na presença do parceiro, é o par, não o tamanho. Isso é um diff-in-diff com efeito fixo de empresa e dispensa o controle por faixas. [certeza]

Se você só puder fazer uma coisa: faça o item 3. É o teste mais limpo e o mais difícil de rebater.

**Q2 — Que padrões medir, com o que vocês têm**

Ordenados por (força do sinal × viabilidade com os dados da seção 3):

| Prioridade | Padrão | Mensurável hoje? | Comentário |
|---|---|---|---|
| 1 | Impressão digital de centavos — duas empresas repetem a mesma terminação ímpar (ex.: ,47 e ,89) em vários lotes | Sim (só propostas) | Não precisa de preço de referência. É o melhor custo-benefício do projeto [provável, alto] |
| 2 | Supressão de lance — propõe e nunca dá lance; ou dá 1 lance e para | Sim | Vocês já mediram (47% vs 31–40%) e descartaram como "não separou", mas mediram no par e de forma crua. Como taxa por empresa, com CNAE e item, é o padrão clássico de cobertura [provável] |
| 3 | Rodízio — mesmas N empresas se revezam como vencedoras por item/sessão ao longo do tempo | Sim (precisa de categoria de item) | Precisa de janela longa; vocês têm 2011–2026 [provável] |
| 4 | Cobertura clássica — perdedores agrupados logo acima do vencedor, com dispersão baixa entre si e salto até o vencedor | Sim | Versão contínua e mais informativa do que R3; substitui o "exatamente igual" [certeza] |
| 5 | Preço = referência × constante — vencedor sempre a 0,98 da referência | Não direto | Reconstruir referência por índice de preço do mesmo CATMAT em outras compras. Viável, custoso [provável] |
| 6 | Tempo de reação e ordem de lance — lance B chega 4s depois do lance A, repetidamente | Só se houver timestamp | Se houver, é o sinal mais forte da literatura. Checar antes de tudo [palpite sobre disponibilidade] |
| 7 | Posição fixa — empresa sempre em 2º/3º, nunca vence | Sim | Fraco isolado, bom como contexto |
| 8 | Degrau — lances em passos iguais ou parando a offset fixo do concorrente | Sim | Precisa de granularidade de centavos; ruidoso |

O que eu testaria primeiro: (1) centavos e (2) supressão de lance. São os dois que não dependem de preço de referência, não dependem de timestamp e atacam diretamente o construto "conluio na disputa" — que é o que a punição deveria medir.

**Q3 — Unidade de análise: par/grupo com rótulo por empresa**

Receita: não escolha entre par e empresa — use os dois em estágios. [certeza metodológica]

1. Estágio 1 (não supervisionado): estatística de excesso por par (Q1, item 2). Isso produz, para cada empresa, um vetor de "parceiros com excesso" e um escalar (máximo, ou soma dos k maiores excessos).
2. Estágio 2 (supervisionado): prever punição da empresa usando o escalar com leave-one-out: ao prever a punição de A, use só os excessos dos pares de A que não envolvem A diretamente — ou seja, o excesso dos pares entre os parceiros de A. Isso evita a correlação mecânica "A foi punida porque A fez algo" e mede o que vocês querem: contágio por associação.
3. Inferência: com poucos casos, IC de Wald não serve. Use inferência por permutação de rótulo no nível do grupo/par (permutar a punição entre empresas do mesmo estrato de exposição e setor). É a única forma honesta de obter p-valor com 38 eventos e dependência entre empresas. [certeza]

**Q4 — Grupo de sócios: sim, com quatro travas**

Vale, e é provavelmente o achado mais promissor do dossiê (5.3). É também onde o risco jurídico e ético é maior. Travas:
- Explosão transitiva. Um sócio presente em 40 empresas conecta 200 CNPJs. Limite a sócio direto (não feche a transitividade), ou exija ≥2 sócios em comum, ou pondere pela participação societária. Sem isso, o "grupo" vira o estado do Rio. [certeza]
- CPF mascarado. 6 de 11 dígitos ocultos + nome é quase único, mas não único. Quantifique: simule colisões e verifique quantos (nome + dígitos visíveis) mapeiam para mais de um CPF nas edições da Receita. Se a taxa de colisão for >1%, o casamento precisa de desempate (município, data de nascimento se houver). [certeza de que é necessário medir]
- Sócio PJ, sócio-administrador, falecido, menor. A Receita distingue qualificação (sócio-gerente, administrador, etc.). Tratar todos igual gera ruído e risco reputacional desnecessário. [certeza]
- Laranja / beneficiário final. Vocês não têm UBO. O grupo de sócios formais é um piso do grupo real. Declarar isso explicitamente — e considerar endereço/telefone/e-mail (já no painel) como complemento, depois de descontar contador/coworking (L2).

Armadilha conceitual que ninguém mencionou: o resultado "empresa aberta depois da punição da outra, com os mesmos sócios" (RR 15,8 com 2 casos) é a empresa fênix, tipologia jurídica conhecida e com base legal própria (art. 14 da Lei 12.846 quanto ao desconsideramento da personalidade; e o cadastro de inidôneos já prevê extensão a sucessoras). Isso não é um fator de "risco estatístico" — é uma regra de negócio de outra natureza, com fundamento jurídico direto. Separe as duas coisas: (a) risco inferido por comportamento; (b) vínculo societário com empresa punida, que é fato registral. A segunda é muito mais defensável num painel público. [certeza]

**Q5 — Gabarito melhor que a sanção estadual**

[certeza] de que existe rótulo melhor para fraude; [palpite] sobre a cobertura no RJ.

| Fonte | O que traz | Uso sugerido | Risco |
|---|---|---|---|
| Cadastro de Condenações do CADE [verificar disponibilidade e formato] | Empresas e pessoas condenadas por cartel, com mercado afetado | Rótulo de cartel, não de fraude genérica. Baixa cobertura em compras estaduais pequenas, mas alta especificidade | Casamento por nome — exige CNPJ ou razão social exata |
| TCE-RJ — decisões e registro de irregularidades [verificar] | Achados de auditoria, não só sanção | Rótulo intermediário: "irregularidade apontada por controle externo" | Volume e formato |
| MP-RJ — ações civis públicas e acordos de leniência | via Diário Oficial e portais de transparência; casos em curso | Rótulo "sob apuração" — mais sensível, mas mais próximo do construto | Presunção de inocência |
| CEIS/CNEP estaduais e municipais (além do federal) | Sanções de outros entes | Enriquece o R5 | Duplicidade |
| Querido Diário (OKBR) | Diários municipais | Amplia o alcance geográfico | Casamento por nome |
| Compras.gov.br / Painel de Preços | Compras federais dos mesmos CNPJs | Não é rótulo — é variável de contexto: empresa punida federalmente que segue vendendo ao RJ | — |

E uma alternativa conceitual que eu adotaria antes de buscar mais rótulos: trocar o desfecho binário "foi punida" por um desfecho contínuo com mais potência:
- Sobrepreço do contrato em relação ao índice de preços do mesmo item (construível com CATMAT).
- Aditivos contratuais (valor final / valor inicial) — a Receita/SIGA deve permitir; é o "custo" do cartel sem depender de ninguém ser pego.
- Concentração de vitórias por fornecedor no órgão.

Um desfecho contínuo com 2.000 empresas tem muito mais potência do que 40 punições. É a mudança de desenho com maior retorno esperado de todo o projeto. [certeza]

**Q6 — Limiares**

2% e "exatamente dois": razoáveis como ponto de partida, ruins como regra fixa. [certeza] Como escolher sem "olhar o resultado":
- Pré-registre uma grade, não um valor. Ex.: distância ∈ {0,5%, 1%, 2%, 5%} × k ∈ {2, 3} × posição ∈ {só topo, qualquer}. Rode tudo, publique a specification curve inteira. Se o achado só existe em 2%/k=2/qualquer posição, ele não existe. Se sobrevive à grade, é robusto. Isso é mais honesto do que escolher um valor e reportá-lo. [certeza]
- Defina o limiar por uma referência externa ao resultado: por exemplo, a distância correspondente ao "erro de arredondamento" típico do item (se todos os preços terminam em ,00, então 2% é enorme; se terminam em ,37, 2% é ruído). O limiar deve ser função do item, não global. [certeza]
- Teste de placebo obrigatório: recalcule o sinal usando apenas dados posteriores ao corte e veja se ele "prevê" a punição na janela. Se previr, o que vocês estão medindo é um traço persistente da empresa (setor, tamanho, propensão a empate), não um comportamento datado. [certeza]
- Sobre "exatamente dois": o risco de perder cartéis de três (já anotado em 6) é real, mas o custo de incluí-los é alto (preço tabelado). Solução: manter k=2 como regra primária e rodar k≥3 como especificação secundária, reportando as duas. Não escolha — mostre. [certeza]

**Q7 — Uso no painel**

Minha posição: fora da pontuação (concordo com R7), dentro do painel apenas como "contexto de par", nunca como "fator de empresa", e com três condições. [palpite informado]

| Opção | Risco jurídico | Risco de reputação | Veredito |
|---|---|---|---|
| Pontuar | Alto: trata dado público com finalidade nova sem base clara (LGPD art. 6, finalidade); e cria ranking sem contraditório | Alto: qualquer erro vira "o LupaLegal acusa empresa de cartel" | Não |
| Contexto por empresa ("esta empresa tem proposta igual") | Médio-alto: a ficha individual sugere conduta da empresa | Alto: o leitor não lê a ressalva | Não |
| Contexto por par, na ficha de um processo/lote ("estas duas propostas foram idênticas e isoladas neste lote, em N de M lotes") | Baixo: é fato do processo, não juízo sobre a empresa | Baixo-médio: factual e verificável no edital | Sim, com ressalvas |
| Fora do painel | Nenhum | Perde-se informação útil ao analista | Aceitável |

Condições para a opção "par":
1. Nunca na ficha da empresa; sempre na ficha do lote/processo. O analista chega ao fato pelo processo, não pela empresa. Isso muda a natureza jurídica do dado (é dado do certame, não perfilamento de fornecedor).
2. Texto fixo, não editável, junto ao dado: "Propostas de mesmo valor não são, por si, indício de irregularidade. Causas conhecidas: preço de tabela, arredondamento, coincidência. Confira o edital e a ata." — e o link para a seção 5.1.
3. Registro de acesso e um canal de contestação (mesmo interno). Se um dia vazar — e vaza —, o projeto tem como demonstrar diligência.

Sobre publicar o resultado nulo (5.2): publique. Um projeto de integridade que reporta "testamos este sinal, ele não se sustentou depois do controle de exposição" ganha uma credibilidade que nenhum achado positivo compra. [palpite forte]

## 5. Alternativas priorizadas

| Prioridade | Ação | Custo | Impacto | Resolve |
|---|---|---|---|---|
| P0 | Verificar se o SIGA exibe preço do líder na disputa (L1) | 1h | Pode invalidar R3 inteira | R3 |
| P0 | Teste de falsificação: placebo de corte + desfecho negativo (L4) | 1 dia | Protege todo o 5.2 | 5.2, Q6 |
| P0 | Descontar endereço/telefone de contador (L2) e refazer 5.1 | 1 dia | Pode derrubar ou reforçar o piloto | 5.1 |
| P1 | Estatística de excesso por par + leave-one-out | 1 semana | Resolve o problema central (Q1, Q3, 7.4) | Q1, Q3 |
| P1 | Impressão digital de centavos | 3 dias | Novo sinal, sem preço de referência | Q2 |
| P1 | Supressão de lance como taxa por empresa, com CNAE | 3 dias | Padrão clássico, já medido e mal aproveitado | Q2 |
| P2 | Desfecho contínuo (aditivos / sobrepreço por índice de item) | 2–3 semanas | Maior ganho de potência do projeto | Q5 |
| P2 | Dicionário temporal nome→CNPJ com as 16 edições | 1 semana | Reduz viés de R2 | R2, 7.5 |
| P2 | Timestamps de lance, se existirem | ? | Maior sinal individual disponível | Q2 |
| P3 | Registro versionado de regras + teste por regra | 2 dias | Fecha 7.6 e a falha de governança | 7.6 |
| P3 | Pré-registro + specification curve | 2 dias | Fecha L5, protege Q6 | Q6 |

## 6. Certeza × palpite — resumo

Certeza (não depende de mais dados): o IC de R1 não sustenta a leitura "o efeito some"; faixas de exposição com 96–99% de prevalência no topo são um controle degenerado; medir por empresa um sinal que é de par dilui o efeito (7.4 está certo); excluir punidos antes do corte gera seleção por sobrevivência; testar sinal de disputa contra rótulo de execução é teste mal especificado; sem teste de falsificação e pré-registro, 18+ comparações produzem falso positivo; empate no topo ≠ empate no meio.

Provável (checagem barata): endereço/telefone de contador infla a base de pares ligados; o SIGA pode exibir o preço do líder, o que compromete R3; a impressão digital de centavos é um sinal forte e barato; há timestamps de lance disponíveis; o lag entre conduta e punição é longo o bastante para contaminar a janela de 24 meses.

Palpite (opinião, não verificado): desfecho contínuo (aditivos/sobrepreço) vale mais que buscar mais rótulos de punição; o achado de sócios (5.3) é o mais promissor do dossiê e o mais mal aproveitado; a "empresa fênix" deve sair da estatística e virar regra de negócio com base registral; publicar o resultado nulo aumenta a credibilidade do projeto.

## 7. Uma nota de governança (7.6)

O item 7.6 ("duas regras do código não estavam escritas") não é um detalhe: é o sintoma de que o documento de regras e o código divergiram. Num projeto cujo ativo é a defensabilidade das decisões, isso é o risco mais sério de todos — porque a primeira pergunta de qualquer contestação será "qual é a regra?". A correção é barata: cada regra do documento tem um identificador, e cada identificador tem um teste automatizado que falha se o código mudar de comportamento. Enquanto isso não existir, toda a seção 4 é uma descrição, não uma garantia.
